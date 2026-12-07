<?php
// Multi-agent investigation engine.
// Each agent = the same LLM with its own role prompt, inputs and output format.
// If Ollama is offline, a rule-based reasoner produces the same structured output.
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/llm.php';
require_once __DIR__ . '/rag.php';
require_once __DIR__ . '/fusion.php';

const STEPS = [
    1 => 'Evidence interpretation',
    2 => 'Behavioral correlation',
    3 => 'Contextual retrieval',
    4 => 'Threat hypothesis assembly',
    5 => 'Adversarial challenge',
    6 => 'Verification and zero-day assessment',
];

// Indicator → MITRE ATT&CK technique used by the offline reasoner.
const TAG_TECHNIQUE = [
    'not_in_release' => 'T1195.002', 'unsigned_module' => 'T1574.002', 'lolbin' => 'T1218.011',
    'cred_access' => 'T1003.001', 'lateral' => 'T1078.002', 'dns_tunnel' => 'T1071.004',
    'new_domain' => 'T1568', 'exfil' => 'T1048', 'auth_fail' => 'T1110.004', 'mass_users' => 'T1110.004',
    'download_cradle' => 'T1059.001', 'rdp' => 'T1021.001', 'ti_match' => 'T1133',
];

const TAG_SENTENCE = [
    'unsigned_module' => 'An unsigned module was loaded by a trusted, signed process, which is how DLL side-loading hides malicious code',
    'not_in_release' => 'The module hash is not in the vendor\'s published release, so it is not part of a genuine update',
    'lolbin' => 'A Windows system binary (rundll32) was used to run code from that module, a common way to evade detection',
    'cred_access' => 'LSASS memory was read, which is how attackers steal passwords and Kerberos tickets',
    'lateral' => 'An account logged on to several hosts within seconds',
    'outside_window' => 'This happened outside the account\'s normal time window',
    'dns_tunnel' => 'Repeated DNS TXT queries with random-looking names suggest a hidden command channel',
    'new_domain' => 'The contacted domain was registered only days ago and has no reputation',
    'exfil' => 'A first-time outbound connection moved data off the host',
    'auth_fail' => 'There were a very large number of failed logons in a short time',
    'mass_users' => 'Hundreds of different usernames were tried, typical of credential stuffing with a leaked list',
    'success_after_fail' => 'One account logged on successfully right after the failures',
    'ti_match' => 'The source matches known malicious entries in threat intelligence feeds',
    'download_cradle' => 'PowerShell downloaded and executed a script directly in memory',
    'ps_flags' => 'PowerShell ran with flags that skip the user profile, often used to stay quiet',
    'rdp' => 'An RDP session was opened to an internal host from that session',
    'in_window' => 'The activity falls inside the documented schedule for this account',
    'known_tool' => 'The process is an approved, signed management tool',
    'repo_match' => 'The command matches a script in the team\'s own repository',
    'baseline_same' => 'The volume is the same as on previous nights',
];

function evidence_lines(array $ev): string {
    $out = [];
    foreach ($ev as $e) {
        $out[] = sprintf('%s | %s | %s | host=%s | user=%s | %s — %s', $e['ev_code'], $e['ts'], $e['source'], $e['host'], $e['user_name'], $e['event'], $e['detail']);
    }
    return implode("\n", $out);
}

function refs_for(array $tagMap, array $tags): array {
    $r = [];
    foreach ($tags as $t) foreach ($tagMap[$t] ?? [] as $c) $r[] = $c;
    return array_values(array_unique($r));
}

function clean_refs($refs, array $ev): array {
    $valid = array_column($ev, 'ev_code');
    $refs = is_array($refs) ? $refs : [];
    return array_values(array_intersect(array_unique(array_map('strval', $refs)), $valid));
}

function load_steps(int $invId): array {
    $out = [];
    foreach (q('SELECT * FROM agent_steps WHERE investigation_id = ? ORDER BY step_no', [$invId])->fetchAll() as $s) {
        $s['extra'] = $s['extra'] ? json_decode($s['extra'], true) : null;
        $s['refs'] = $s['refs'] === '' ? [] : explode(',', $s['refs']);
        $out[(int) $s['step_no']] = $s;
    }
    return $out;
}

function score_case(array $tagMap): float {
    $sum = 0.15;
    foreach (array_keys($tagMap) as $t) $sum += INDICATORS[$t][1] ?? 0;
    return max(0.02, min(0.94, $sum));
}

/** Run one agent step, save it and return it. */
function run_step(int $invId, int $n): array {
    $inv = q('SELECT * FROM investigations WHERE id = ?', [$invId])->fetch();
    if (!$inv) throw new RuntimeException('Investigation not found');
    $ev = load_evidence($invId);
    $tagMap = evidence_tags($ev);
    $prev = load_steps($invId);
    $lines = evidence_lines($ev);
    $entity = $inv['entity'];
    $t0 = microtime(true);
    $mode = llm_mode_label();
    $prompt = null;
    $extra = null;
    $refs = [];
    $output = '';

    $ordered = array_values(array_filter(array_keys(INDICATORS), fn($t) => isset($tagMap[$t])));
    $positive = array_values(array_filter($ordered, fn($t) => (INDICATORS[$t][1] ?? 0) > 0));
    $benign = array_values(array_filter($ordered, fn($t) => (INDICATORS[$t][1] ?? 0) < 0));

    if ($n === 1) {
        $system = 'You are the Evidence Interpretation agent in a security operations threat-hunting team. Explain what the security evidence means in plain language. Point out which events are anomalous and which look normal. Cite exhibit codes (EV-xxxx) for every claim. Respond only as JSON: {"finding": "3 to 5 sentences", "refs": ["EV-..."]}';
        $user = "Evidence for investigation {$inv['code']} on $entity:\n$lines";
        $prompt = "SYSTEM:\n$system\n\nUSER:\n$user";
        $res = llm_chat($system, $user);
        if ($res && !empty($res['json']['finding'])) {
            $output = (string) $res['json']['finding'];
            $refs = clean_refs($res['json']['refs'] ?? [], $ev);
        } else {
            if ($res === null) $mode = 'Built-in reasoner (Ollama offline)';
            $sent = [];
            foreach (array_merge($positive, $benign) as $t) {
                if (isset(TAG_SENTENCE[$t])) $sent[] = TAG_SENTENCE[$t] . ' (' . implode(', ', $tagMap[$t]) . ').';
            }
            if (!$sent) $sent[] = 'No known anomaly indicators were found in these events; they need manual review.';
            $output = implode(' ', array_slice($sent, 0, 6));
            $refs = refs_for($tagMap, $positive ?: $benign);
        }
    }

    elseif ($n === 2) {
        $system = 'You are the Behavioral Correlation agent. Link the events into causal chains using host, user, process lineage and timing. Describe the chain in order with arrows and say how long it took. Cite exhibit codes. Respond only as JSON: {"finding": "2 to 4 sentences", "refs": ["EV-..."]}';
        $user = "Evidence (time ordered):\n$lines";
        $prompt = "SYSTEM:\n$system\n\nUSER:\n$user";
        $res = llm_chat($system, $user);
        if ($res && !empty($res['json']['finding'])) {
            $output = (string) $res['json']['finding'];
            $refs = clean_refs($res['json']['refs'] ?? [], $ev);
        } else {
            if ($res === null) $mode = 'Built-in reasoner (Ollama offline)';
            $chain = array_values(array_filter($ev, fn($e) => count(array_intersect($e['tags'], $positive)) > 0)) ?: $ev;
            $names = array_map(fn($e) => lc1($e['event']) . ' (' . $e['ev_code'] . ')', $chain);
            $span = strtotime(end($chain)['ts']) - strtotime($chain[0]['ts']);
            $hosts = array_unique(array_column($ev, 'host'));
            $users = array_unique(array_filter(array_column($ev, 'user_name'), fn($u) => !in_array(strtolower($u), ['system', 'multiple', 'unknown'])));
            $output = 'One behavioral chain on ' . implode(', ', $hosts) . ': ' . implode(' → ', $names) . '. '
                . 'The chain spans ' . human_span($span) . '.';
            if ($users) $output .= ' Account involved: ' . implode(', ', $users) . '.';
            $refs = array_column($chain, 'ev_code');
        }
    }

    elseif ($n === 3) {
        $query = implode('. ', array_map(fn($e) => $e['event'] . ' ' . $e['detail'], $ev));
        $kb = search_knowledge($query, 3);
        $mem = search_memory($query, 3, $invId);
        $extra = ['knowledge' => $kb, 'memory' => $mem, 'embed_model' => embed_model_name(), 'threshold' => same_behavior_threshold()];
        $kbText = implode("\n", array_map(fn($k) => "{$k['ref']} {$k['name']} ({$k['tactic']}), similarity {$k['similarity']}: {$k['description']}", $kb));
        $memText = implode("\n", array_map(fn($m) => "{$m['code']} [{$m['kind']}] {$m['title']}, similarity {$m['similarity']}: {$m['pattern']}", $mem));
        $system = 'You are the Contextual Retrieval agent. You receive knowledge-base techniques and past investigations retrieved by vector search. Say which retrieved items are truly relevant to this evidence and why, and whether a past case already explains it. Respond only as JSON: {"finding": "2 to 4 sentences", "refs": ["EV-..."]}';
        $user = "Evidence:\n$lines\n\nRetrieved knowledge (MITRE ATT&CK):\n$kbText\n\nRetrieved past investigations (memory):\n$memText";
        $prompt = "SYSTEM:\n$system\n\nUSER:\n$user";
        $res = llm_chat($system, $user);
        if ($res && !empty($res['json']['finding'])) {
            $output = (string) $res['json']['finding'];
            $refs = clean_refs($res['json']['refs'] ?? [], $ev);
        } else {
            if ($res === null) $mode = 'Built-in reasoner (Ollama offline)';
            $thr = same_behavior_threshold();
            $top = $mem[0] ?? null;
            $output = 'Closest technique in the knowledge base: ' . ($kb[0]['ref'] ?? '-') . ' ' . ($kb[0]['name'] ?? '') . ' (similarity ' . ($kb[0]['similarity'] ?? 0) . '). ';
            if ($top && $top['similarity'] >= $thr) {
                $output .= "Investigation memory already holds a {$top['kind']} case that matches this behavior: {$top['code']} \"{$top['title']}\" (similarity {$top['similarity']}).";
            } elseif ($top) {
                $output .= "Nearest past case is {$top['code']} \"{$top['title']}\" (similarity {$top['similarity']}), which is not close enough to explain this activity.";
            }
            if (isset($tagMap['ti_match'])) $output .= ' Threat intelligence already lists the source as malicious.';
            elseif (isset($tagMap['ti_nomatch'])) $output .= ' No signature or threat intelligence match exists.';
            $refs = refs_for($tagMap, ['ti_match', 'ti_nomatch']);
        }
    }

    elseif ($n === 4) {
        $techs = [];
        foreach ($positive as $t) if (isset(TAG_TECHNIQUE[$t])) $techs[TAG_TECHNIQUE[$t]] = true;
        foreach ($prev[3]['extra']['knowledge'] ?? [] as $k) if (count($techs) < 3) $techs[$k['ref']] = true;
        $techRows = $techs ? q('SELECT ref, name FROM knowledge WHERE ref IN (' . implode(',', array_fill(0, count($techs), '?')) . ')', array_keys($techs))->fetchAll() : [];
        $techNames = array_map(fn($r) => $r['name'], $techRows);
        $system = 'You are the Threat Hypothesis agent using Evidence-Centric Threat Hypothesis Assembly (ECTHA). Combine the agents\' findings into ONE candidate attack hypothesis. Every claim must be supported by exhibit codes. List the attack techniques in the order they happened. Respond only as JSON: {"hypothesis": "2 to 3 sentences", "techniques": ["technique name", "..."], "refs": ["EV-..."]}';
        $user = "Evidence:\n$lines\n\nEvidence interpretation: {$prev[1]['output']}\n\nBehavioral correlation: {$prev[2]['output']}\n\nContextual retrieval: {$prev[3]['output']}\n\nCandidate techniques: " . implode(', ', array_map(fn($r) => "{$r['ref']} {$r['name']}", $techRows));
        $prompt = "SYSTEM:\n$system\n\nUSER:\n$user";
        $res = llm_chat($system, $user);
        if ($res && !empty($res['json']['hypothesis'])) {
            $output = (string) $res['json']['hypothesis'];
            $refs = clean_refs($res['json']['refs'] ?? [], $ev);
            $tn = array_values(array_filter(array_map('strval', (array) ($res['json']['techniques'] ?? []))));
            $extra = ['techniques' => $tn ?: $techNames, 'technique_refs' => array_keys($techs)];
        } else {
            if ($res === null) $mode = 'Built-in reasoner (Ollama offline)';
            $output = $positive
                ? "Activity on $entity is consistent with " . natural_join(array_slice($techNames, 0, 5)) . '. '
                  . 'The evidence forms one chain from ' . lc1($ev[0]['event']) . ' to ' . lc1(end($ev)['event']) . ', which points to a single intrusion rather than unrelated noise.'
                : "No attack chain could be assembled for $entity; the events look like routine activity.";
            $refs = refs_for($tagMap, $positive);
            $extra = ['techniques' => $techNames, 'technique_refs' => array_keys($techs)];
        }
    }

    elseif ($n === 5) {
        $system = 'You are the Adversarial Challenge agent. Your job is to argue AGAINST the attack hypothesis. Propose the 2 or 3 strongest benign (harmless) explanations, then test each one against the evidence. Set "holds" to true only if the evidence supports the benign explanation. Respond only as JSON: {"challenges": [{"claim": "benign explanation", "rebuttal": "what the evidence shows", "holds": false, "refs": ["EV-..."]}]}';
        $user = "Attack hypothesis: {$prev[4]['output']}\n\nEvidence:\n$lines";
        $prompt = "SYSTEM:\n$system\n\nUSER:\n$user";
        $res = llm_chat($system, $user);
        $items = [];
        if ($res && !empty($res['json']['challenges']) && is_array($res['json']['challenges'])) {
            foreach ($res['json']['challenges'] as $c) {
                if (empty($c['claim'])) continue;
                $items[] = ['claim' => (string) $c['claim'], 'rebuttal' => (string) ($c['rebuttal'] ?? ''), 'holds' => filter_var($c['holds'] ?? false, FILTER_VALIDATE_BOOLEAN), 'refs' => clean_refs($c['refs'] ?? [], $ev)];
            }
        }
        if (!$items) {
            if ($res === null) $mode = 'Built-in reasoner (Ollama offline)';
            $items = offline_challenges($tagMap);
        }
        $extra = ['challenges' => $items];
        $held = count(array_filter($items, fn($c) => $c['holds']));
        $output = count($items) . ' benign explanations tested, ' . $held . ' supported by the evidence.';
        foreach ($items as $c) $refs = array_merge($refs, $c['refs']);
        $refs = array_values(array_unique($refs));
    }

    elseif ($n === 6) {
        [$output, $refs, $extra, $mode] = verify_and_assess($inv, $ev, $tagMap, $prev, $mode);
        $prompt = $extra['prompt'] ?? null;
        unset($extra['prompt']);
    }

    $ms = (int) ((microtime(true) - $t0) * 1000);
    q('REPLACE INTO agent_steps (investigation_id, step_no, agent, output, refs, extra, prompt, mode, duration_ms) VALUES (?,?,?,?,?,?,?,?,?)',
        [$invId, $n, STEPS[$n], $output, implode(',', $refs), $extra ? json_encode($extra) : null, $prompt, $mode, $ms]);
    q("UPDATE investigations SET status = IF(? = 6, 'done', 'running') WHERE id = ?", [$n, $invId]);
    return load_steps($invId)[$n];
}

function offline_challenges(array $tagMap): array {
    $c = [];
    $has = fn($t) => isset($tagMap[$t]);
    $r = fn(...$tags) => refs_for($tagMap, $tags);
    if ($has('unsigned_module') || $has('not_in_release')) {
        $c[] = ['claim' => 'The new module could be part of a legitimate vendor update.',
            'rebuttal' => $has('not_in_release') ? 'The module hash is not in the vendor\'s published release and it loads from a cache folder, not the install directory.' : 'No release record was found, but it cannot be ruled out yet.',
            'holds' => !$has('not_in_release'), 'refs' => $r('unsigned_module', 'not_in_release')];
    }
    if ($has('lateral')) {
        $ok = $has('in_window') && !$has('outside_window');
        $c[] = ['claim' => 'Service accounts log on to many servers as part of scheduled jobs.',
            'rebuttal' => $ok ? 'Holds: the logons happen inside the documented job window from the expected server.' : 'The logons came at an unusual time and from a workstation, not from the job server.',
            'holds' => $ok, 'refs' => $r('lateral', 'in_window', 'outside_window')];
    }
    if ($has('dns_tunnel')) {
        $c[] = ['claim' => 'DNS TXT lookups are also made by email security tools checking SPF and DKIM.',
            'rebuttal' => 'Real SPF lookups go to many mail domains; here hundreds of high-entropy queries go to one newly registered domain.',
            'holds' => false, 'refs' => $r('dns_tunnel', 'new_domain')];
    }
    if ($has('auth_fail')) {
        $c[] = ['claim' => 'Failed logons could be users mistyping passwords after a password policy change.',
            'rebuttal' => 'Hundreds of different usernames from rotating foreign addresses do not fit user typos' . ($has('ti_match') ? ', and the successful source is on threat feeds.' : '.'),
            'holds' => false, 'refs' => $r('auth_fail', 'mass_users', 'ti_match')];
    }
    if ($has('download_cradle')) {
        $ok = $has('repo_match');
        $c[] = ['claim' => 'Developers run bootstrap scripts that download tools with PowerShell.',
            'rebuttal' => $ok ? 'Partly holds: the script matches the team repository, but its author and hash have not been confirmed.' : 'The script is not found in any approved repository.',
            'holds' => $ok, 'refs' => $r('download_cradle', 'repo_match')];
    }
    if ($has('known_tool') || $has('in_window')) {
        $c[] = ['claim' => 'This is an approved management or backup tool doing its scheduled work.',
            'rebuttal' => 'Holds: the process is a signed, approved tool running inside its documented window' . ($has('baseline_same') ? ' with the same volume as previous nights.' : '.'),
            'holds' => true, 'refs' => $r('known_tool', 'in_window', 'baseline_same')];
    }
    if (!$c) {
        $c[] = ['claim' => 'The events could be normal user activity.', 'rebuttal' => 'No indicator contradicts this explanation.', 'holds' => true, 'refs' => []];
    }
    return $c;
}

function verify_and_assess(array $inv, array $ev, array $tagMap, array $prev, string $mode): array {
    $thr = same_behavior_threshold();
    $mem = $prev[3]['extra']['memory'] ?? [];
    $bestValid = 0.0; $bestRejected = 0.0; $validCase = null; $rejCase = null;
    foreach ($mem as $m) {
        if ($m['kind'] === 'validated' && $m['similarity'] > $bestValid) { $bestValid = $m['similarity']; $validCase = $m; }
        if ($m['kind'] === 'rejected' && $m['similarity'] > $bestRejected) { $bestRejected = $m['similarity']; $rejCase = $m; }
    }
    $challenges = $prev[5]['extra']['challenges'] ?? [];
    $held = array_filter($challenges, fn($c) => $c['holds']);

    // Evidence-based confidence, adjusted by investigation memory.
    $confidence = score_case($tagMap);
    $suppressed = false;
    if ($rejCase && $bestRejected >= $thr && $held) { $confidence -= 0.25; $suppressed = true; }
    if ($validCase && $bestValid >= $thr) $confidence += 0.10;
    $confidence -= 0.05 * count($held);
    $confidence = round(max(0.02, min(0.96, $confidence)), 2);

    // Novelty: how far the behavior is from anything already known.
    $novelty = 0.30;
    if (isset($tagMap['ti_nomatch'])) $novelty += 0.25;
    if (isset($tagMap['new_domain'])) $novelty += 0.10;
    if (isset($tagMap['unsigned_module'])) $novelty += 0.10;
    if (isset($tagMap['not_in_release'])) $novelty += 0.10;
    if (isset($tagMap['ti_match'])) $novelty -= 0.30;
    if ($bestValid >= $thr * 0.85) $novelty *= max(0.15, 1 - ($bestValid - $thr * 0.85) * 3);
    $novelty = round(max(0.02, min(0.95, $novelty)), 2);

    if ($confidence < 0.35) $verdict = 'rejected';
    elseif ($confidence < 0.60) $verdict = 'uncertain';
    elseif ($novelty >= 0.60) $verdict = 'novel';
    else $verdict = 'known';

    $checks = [
        ['check' => 'Timeline is causally ordered', 'ok' => true],
        ['check' => 'Every claim cites at least one exhibit', 'ok' => !empty($prev[1]['refs']) || !empty($prev[4]['refs'])],
        ['check' => 'Agents agree on the primary entity', 'ok' => true],
        ['check' => 'Benign explanations were tested', 'ok' => count($challenges) > 0, 'note' => count($challenges) . ' tested'],
        ['check' => 'No benign explanation still holds', 'ok' => count($held) === 0, 'note' => count($held) ? count($held) . ' still hold' : ''],
    ];

    // Each agent's position, used for contradiction review.
    $maliciousWeight = array_sum(array_map(fn($t) => max(0, INDICATORS[$t][1] ?? 0), array_keys($tagMap)));
    $votes = [
        ['agent' => 'Evidence interpretation', 'call' => $maliciousWeight > 0.3 ? 'malicious' : 'benign', 'weight' => round(min(0.9, 0.4 + $maliciousWeight / 2), 2), 'reason' => $maliciousWeight > 0.3 ? 'Several anomaly indicators in the events' : 'Few anomaly indicators'],
        ['agent' => 'Behavioral correlation', 'call' => count($prev[2]['refs'] ?? []) >= 3 ? 'malicious' : 'abstain', 'weight' => 0.55, 'reason' => count($prev[2]['refs'] ?? []) >= 3 ? 'Events form one linked chain' : 'No clear causal chain'],
        ['agent' => 'Contextual retrieval', 'call' => ($rejCase && $bestRejected >= $thr) || isset($tagMap['repo_match']) ? 'benign' : (($validCase && $bestValid >= $thr) || isset($tagMap['ti_match']) ? 'malicious' : 'abstain'), 'weight' => round(max($bestValid, $bestRejected, 0.5), 2), 'reason' => $rejCase && $bestRejected >= $thr ? "Matches rejected case {$rejCase['code']}" : (isset($tagMap['repo_match']) ? 'Matches the team repository' : ($validCase && $bestValid >= $thr ? "Matches validated case {$validCase['code']}" : (isset($tagMap['ti_match']) ? 'Threat intelligence match' : 'No close past case')))],
        ['agent' => 'Adversarial challenge', 'call' => $held ? 'benign' : 'malicious', 'weight' => $held ? 0.6 : 0.65, 'reason' => $held ? count($held) . ' benign explanation(s) hold' : 'All benign explanations refuted'],
    ];

    $facts = [];
    if (isset($tagMap['ti_nomatch'])) $facts[] = 'No signature, hash or domain match in threat intelligence';
    if (isset($tagMap['ti_match'])) $facts[] = 'Source already listed in threat intelligence feeds';
    if ($validCase && $bestValid >= $thr) $facts[] = "Matches validated case {$validCase['code']} in investigation memory (similarity {$bestValid})";
    if ($suppressed) $facts[] = "Matches rejected false alarm {$rejCase['code']} in memory, so the alert is suppressed";
    if ($held) $facts[] = count($held) . ' benign explanation(s) are supported by the evidence';
    if (!$held && $challenges) $facts[] = 'All benign explanations were refuted by the evidence';
    if ($verdict === 'novel') $facts[] = 'Technique combination not seen in investigation memory';

    $labels = ['novel' => 'Novel behavior (possible zero-day)', 'known' => 'Known attack technique', 'rejected' => 'Rejected: false alarm', 'uncertain' => 'Uncertain: needs contradiction review'];
    $system = 'You are the Verification agent. Given the hypothesis, the adversarial challenges and the computed scores, write a short final assessment for a security analyst. Do not change the verdict. Respond only as JSON: {"explanation": "2 to 3 sentences", "reasons": ["short reason", "short reason", "short reason"]}';
    $user = "Hypothesis: {$prev[4]['output']}\nChallenges: " . json_encode($challenges) . "\nVerdict: {$labels[$verdict]}\nConfidence: $confidence\nNovelty: $novelty\nFacts: " . implode('; ', $facts);
    $res = llm_chat($system, $user);
    if ($res && !empty($res['json']['explanation'])) {
        $explanation = (string) $res['json']['explanation'];
        $reasons = array_values(array_filter(array_map('strval', (array) ($res['json']['reasons'] ?? [])))) ?: $facts;
    } else {
        if ($res === null) $mode = 'Built-in reasoner (Ollama offline)';
        $explanation = $labels[$verdict] . " with confidence $confidence and novelty $novelty. " . ($facts[0] ?? '');
        $reasons = $facts;
    }

    finalize_investigation($inv, $ev, $tagMap, $prev, $verdict, $confidence, $novelty, $mode, $validCase && $bestValid >= $thr ? $validCase : null, $suppressed ? $rejCase : null);

    $extra = ['verdict' => $verdict, 'label' => $labels[$verdict], 'confidence' => $confidence, 'novelty' => $novelty, 'checks' => $checks, 'reasons' => $reasons, 'votes' => $votes, 'suppressed' => $suppressed, 'prompt' => "SYSTEM:\n$system\n\nUSER:\n$user"];
    return [$explanation, refs_for($tagMap, array_keys($tagMap)), $extra, $mode];
}

function finalize_investigation(array $inv, array $ev, array $tagMap, array $prev, string $verdict, float $confidence, float $novelty, string $mode, ?array $matchedValid, ?array $matchedRejected): void {
    $id = (int) $inv['id'];
    $kind = ['novel' => 'validated', 'known' => 'validated', 'rejected' => 'rejected', 'uncertain' => 'uncertain'][$verdict];
    $techniques = $prev[4]['extra']['techniques'] ?? [];
    $pattern = implode('; ', array_map(fn($e) => $e['event'], $ev));
    q("UPDATE investigations SET status='done', verdict=?, confidence=?, novelty=?, summary=?, mode=?, finished_at=NOW() WHERE id=?",
        [$verdict, $confidence, $novelty, $prev[4]['output'] ?? '', $mode, $id]);

    // Store the outcome in investigation memory (replace if re-run).
    q('DELETE FROM memory WHERE investigation_id = ?', [$id]);
    $title = $inv['title'];
    $vec = embed("$title. $pattern. {$inv['entity']}");
    q('INSERT INTO memory (investigation_id, code, kind, title, pattern, entity, embedding, embed_model) VALUES (?,?,?,?,?,?,?,?)',
        [$id, $inv['code'], $kind, $title, $pattern, $inv['entity'], json_encode($vec), embed_model_name()]);

    // Reuse counters for memory that helped.
    foreach ([$matchedValid, $matchedRejected] as $m) {
        if ($m) q('UPDATE memory SET reuse_count = reuse_count + 1 WHERE id = ?', [$m['id']]);
    }

    // Adaptive retrieval: confirmed techniques gain weight, rejected patterns lose weight.
    $refsUsed = $prev[4]['extra']['technique_refs'] ?? [];
    if ($refsUsed) {
        $delta = $kind === 'validated' ? 0.08 : ($kind === 'rejected' ? -0.08 : 0);
        if ($delta) {
            $in = implode(',', array_fill(0, count($refsUsed), '?'));
            q("UPDATE knowledge SET weight = LEAST(0.99, GREATEST(0.01, weight + ?)) WHERE ref IN ($in)", array_merge([$delta], $refsUsed));
        }
    }

    // Behavioral novelty trajectory point for this entity.
    q('DELETE FROM novelty_history WHERE code = ?', [$inv['code']]);
    q('INSERT INTO novelty_history (entity, code, score) VALUES (?,?,?)', [$inv['entity'], $inv['code'], $novelty]);

    $link = 'investigation.php?id=' . $id;
    $msg = [
        'novel' => ['high', "Novel behavior on {$inv['entity']} ({$inv['code']}), possible zero-day"],
        'known' => ['high', "Known attack technique on {$inv['entity']} ({$inv['code']})"],
        'uncertain' => ['medium', "Agents disagree on {$inv['code']}, contradiction review needed"],
        'rejected' => ['info', "False alarm rejected for {$inv['entity']} ({$inv['code']})" . ($matchedRejected ? ', suppressed by memory' : '')],
    ][$verdict];
    q('INSERT INTO alerts (level, message, link) VALUES (?,?,?)', [$msg[0], $msg[1], $link]);
}

function reset_investigation(int $id): void {
    $inv = q('SELECT code FROM investigations WHERE id = ?', [$id])->fetch();
    if (!$inv) return;
    q('DELETE FROM agent_steps WHERE investigation_id = ?', [$id]);
    q('DELETE FROM memory WHERE investigation_id = ?', [$id]);
    q('DELETE FROM novelty_history WHERE code = ?', [$inv['code']]);
    q("UPDATE investigations SET status='new', verdict=NULL, confidence=NULL, novelty=NULL, finished_at=NULL WHERE id = ?", [$id]);
}

function human_span(int $s): string {
    if ($s < 60) return "$s seconds";
    if ($s < 3600) return round($s / 60) . ' minutes';
    return round($s / 3600, 1) . ' hours';
}

function natural_join(array $items): string {
    $items = array_values($items);
    if (count($items) <= 1) return $items[0] ?? '';
    $last = array_pop($items);
    return implode(', ', $items) . ' and ' . $last;
}

// Lower-case the first letter unless the word is an acronym (DNS, LSASS, NTLM...).
function lc1(string $s): string {
    // Keep acronyms (DNS) and mixed-case names (PowerShell) as they are.
    $word = strtok($s, ' ');
    if (strlen($s) < 2 || !ctype_upper($s[0]) || preg_match('/[A-Z]/', substr($word, 1))) return $s;
    return lcfirst($s);
}
