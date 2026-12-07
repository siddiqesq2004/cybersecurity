<?php
// Security evidence fusion: normalization, contextual tagging, temporal alignment, behavioral linking.
require_once __DIR__ . '/db.php';

const SOURCES = [
    'network' => 'Network', 'net' => 'Network', 'flow' => 'Network', 'dns' => 'Network',
    'endpoint' => 'Endpoint', 'edr' => 'Endpoint', 'host' => 'Endpoint',
    'auth' => 'Authentication', 'authentication' => 'Authentication', 'login' => 'Authentication',
    'process' => 'Process', 'proc' => 'Process',
    'threat_intel' => 'Threat intel', 'ti' => 'Threat intel', 'intel' => 'Threat intel', 'threat intel' => 'Threat intel',
];

// Behavioral indicators detected in event text. Weight > 0 suggests malicious, < 0 suggests benign.
const INDICATORS = [
    'unsigned_module'  => ['/unsigned (module|dll)/i', 0.12, 'Unsigned module loaded'],
    'not_in_release'   => ['/not in (the )?vendor release|not in (the )?published/i', 0.08, 'Hash not in vendor release'],
    'lolbin'           => ['/rundll32|regsvr32|mshta/i', 0.08, 'System binary used as proxy'],
    'cred_access'      => ['/lsass/i', 0.15, 'Credential memory access'],
    'lateral'          => ['/network logons?|logons? to \d+ hosts/i', 0.08, 'Logons to several hosts'],
    'outside_window'   => ['/outside the/i', 0.06, 'Outside normal time window'],
    'dns_tunnel'       => ['/TXT quer/i', 0.10, 'DNS TXT beaconing'],
    'high_entropy'     => ['/entropy/i', 0.04, 'High-entropy names'],
    'new_domain'       => ['/registered \d+ days? ago|newly registered/i', 0.06, 'Newly registered domain'],
    'exfil'            => ['/outbound|first connection between/i', 0.06, 'Unusual outbound connection'],
    'db_access'        => ['/database|1433/i', 0.04, 'Database access'],
    'auth_fail'        => ['/failed (vpn )?logon/i', 0.10, 'Many failed logons'],
    'mass_users'       => ['/\d{2,} different usernames/i', 0.10, 'Many usernames tried'],
    'success_after_fail' => ['/succeeded .* after \d+ failed/i', 0.10, 'Success after failures'],
    'ti_match'         => ['/matched known|listed in \d+ threat/i', 0.15, 'Threat intelligence match'],
    'ti_nomatch'       => ['/no match/i', 0.0, 'No threat intelligence match'],
    'download_cradle'  => ['/IEX|DownloadString|Invoke-WebRequest/i', 0.20, 'PowerShell download cradle'],
    'ps_flags'         => ['/-nop\b|-enc\b|-w hidden/i', 0.08, 'Suspicious PowerShell flags'],
    'rdp'              => ['/\bRDP\b/i', 0.04, 'RDP connection'],
    'in_window'        => ['/inside the|scheduled nightly|scheduled weekly/i', -0.20, 'Inside expected time window'],
    'known_tool'       => ['/veeam|intune|nessus|signed by tenant/i', -0.20, 'Approved management tool'],
    'repo_match'       => ['/team repository|build script/i', -0.05, 'Matches team repository'],
    'baseline_same'    => ['/same volume as previous/i', -0.15, 'Same as previous baseline'],
];

function detect_tags(string $text): array {
    $tags = [];
    foreach (INDICATORS as $tag => [$re]) {
        if (preg_match($re, $text)) $tags[] = $tag;
    }
    return $tags;
}

/** Parse an uploaded CSV into normalized rows. Returns [rows, errors]. */
function parse_evidence_csv(string $path): array {
    $fh = fopen($path, 'r');
    if (!$fh) return [[], ['Cannot read file']];
    $header = fgetcsv($fh, 0, ',', '"', '');
    $need = ['timestamp', 'source', 'host', 'user', 'event', 'detail'];
    $header = array_map(fn($h) => strtolower(trim((string) $h, " \t\n\r\0\x0B\xEF\xBB\xBF")), $header ?: []);
    $missing = array_diff($need, $header);
    if ($missing) return [[], ['Missing columns: ' . implode(', ', $missing) . '. Required: ' . implode(', ', $need)]];
    $idx = array_flip($header);
    $rows = [];
    $errors = [];
    $line = 1;
    while (($r = fgetcsv($fh, 0, ',', '"', '')) !== false) {
        $line++;
        if (count(array_filter($r, fn($x) => trim((string) $x) !== '')) === 0) continue;
        $ts = strtotime($r[$idx['timestamp']] ?? '');
        if (!$ts) { $errors[] = "Line $line: bad timestamp"; continue; }
        $srcKey = strtolower(trim($r[$idx['source']] ?? ''));
        $rows[] = [
            'ts' => date('Y-m-d H:i:s', $ts),
            'source' => SOURCES[$srcKey] ?? ucfirst($srcKey ?: 'Unknown'),
            'host' => trim($r[$idx['host']] ?? '') ?: 'unknown',
            'user_name' => trim($r[$idx['user']] ?? '') ?: 'unknown',
            'event' => mb_substr(trim($r[$idx['event']] ?? ''), 0, 250),
            'detail' => trim($r[$idx['detail']] ?? ''),
        ];
        if (count($rows) >= 200) { $errors[] = 'Only the first 200 events were imported'; break; }
    }
    fclose($fh);
    return [$rows, $errors];
}

/** Store fused evidence for an investigation: sort, tag, assign exhibit codes, link related events. */
function fuse_and_store(int $investigationId, array $rows): void {
    usort($rows, fn($a, $b) => strcmp($a['ts'], $b['ts']));
    $base = 2000 + $investigationId * 100;
    foreach ($rows as $i => &$r) {
        $r['ev_code'] = 'EV-' . ($base + $i + 1);
        $r['tags'] = detect_tags($r['event'] . ' ' . $r['detail']);
    }
    unset($r);
    // Behavioral linking: same host within 5 minutes, or same non-system user.
    foreach ($rows as $i => &$r) {
        $links = [];
        foreach ($rows as $j => $o) {
            if ($i === $j) continue;
            $close = abs(strtotime($r['ts']) - strtotime($o['ts'])) <= 300 && $r['host'] === $o['host'];
            $sameUser = $r['user_name'] === $o['user_name'] && !in_array(strtolower($r['user_name']), ['system', 'unknown', 'multiple']);
            if (($close && abs($i - $j) === 1) || ($sameUser && $o['user_name'] !== '')) $links[] = $o['ev_code'];
        }
        $r['linked'] = array_slice(array_unique($links), 0, 3);
    }
    unset($r);
    $ins = db()->prepare('INSERT INTO evidence (investigation_id, ev_code, ts, source, host, user_name, event, detail, tags, linked) VALUES (?,?,?,?,?,?,?,?,?,?)');
    foreach ($rows as $r) {
        $ins->execute([$investigationId, $r['ev_code'], $r['ts'], $r['source'], $r['host'], $r['user_name'], $r['event'], $r['detail'], implode(',', $r['tags']), implode(',', $r['linked'])]);
    }
}

function load_evidence(int $investigationId): array {
    $rows = q('SELECT * FROM evidence WHERE investigation_id = ? ORDER BY ts, id', [$investigationId])->fetchAll();
    foreach ($rows as &$r) {
        $r['tags'] = $r['tags'] === '' ? [] : explode(',', $r['tags']);
        $r['linked'] = $r['linked'] === '' ? [] : explode(',', $r['linked']);
    }
    return $rows;
}

function evidence_tags(array $evidence): array {
    $all = [];
    foreach ($evidence as $e) foreach ($e['tags'] as $t) $all[$t][] = $e['ev_code'];
    return $all; // tag => [ev codes]
}

function main_entity(array $rows): string {
    $count = [];
    foreach ($rows as $r) $count[$r['host']] = ($count[$r['host']] ?? 0) + 1;
    arsort($count);
    return (string) array_key_first($count);
}
