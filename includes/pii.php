<?php
// PII detection and redaction (privacy scanner), plus a local breach-exposure check.

const PII_TYPES = [
    // type => [label, regex, risk weight]
    'email'   => ['Email address', '/[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}/', 6],
    'card'    => ['Payment card number', '/\b(?:\d[ -]?){12,15}\d\b/', 20],
    'aadhaar' => ['Aadhaar number', '/\b[2-9]\d{3}[\s-]?\d{4}[\s-]?\d{4}\b/', 18],
    'pan'     => ['PAN card number', '/\b[A-Z]{5}\d{4}[A-Z]\b/', 14],
    'ssn'     => ['US SSN', '/\b\d{3}-\d{2}-\d{4}\b/', 18],
    'passport'=> ['Passport number', '/\b[A-PR-WY][1-9]\d\s?\d{4}[1-9]\b/', 14],
    'dob'     => ['Date of birth', '/\b(?:DOB|Date of Birth|Born)\s*[:\-]?\s*\d{1,2}[\/.-]\d{1,2}[\/.-]\d{2,4}\b/i', 8],
    'ip'      => ['IP address', '/\b(?:(?:25[0-5]|2[0-4]\d|1?\d?\d)\.){3}(?:25[0-5]|2[0-4]\d|1?\d?\d)\b/', 4],
    'phone'   => ['Phone number', '/(?<![\w-])(?:\+\d{1,3}[\s-]?)?(?:\(?\d{2,5}\)?[\s-]?)(?:\d[\s-]?){5,8}\d(?![\w-])/', 6],
];

function luhn_ok(string $digits): bool {
    $digits = preg_replace('/\D/', '', $digits);
    if (strlen($digits) < 13) return false;
    $sum = 0; $alt = false;
    for ($i = strlen($digits) - 1; $i >= 0; $i--) {
        $n = (int) $digits[$i];
        if ($alt) { $n *= 2; if ($n > 9) $n -= 9; }
        $sum += $n; $alt = !$alt;
    }
    return $sum % 10 === 0;
}

/** Returns ['redacted' => string, 'findings' => [...], 'risk' => float, 'level' => string] */
function scan_pii(string $text): array {
    $findings = [];
    $taken = []; // character ranges already matched, so one value is not counted twice
    foreach (PII_TYPES as $type => [$label, $re, $w]) {
        if (!preg_match_all($re, $text, $m, PREG_OFFSET_CAPTURE)) continue;
        foreach ($m[0] as [$val, $off]) {
            $end = $off + strlen($val);
            foreach ($taken as [$s, $e]) if ($off < $e && $end > $s) continue 2;
            if ($type === 'card' && !luhn_ok($val)) continue;
            if ($type === 'phone' && strlen(preg_replace('/\D/', '', $val)) < 10) continue;
            $taken[] = [$off, $end];
            $findings[] = ['type' => $type, 'label' => $label, 'value' => $val, 'masked' => mask_value($val), 'offset' => $off, 'length' => strlen($val), 'weight' => $w];
        }
    }
    usort($findings, fn($a, $b) => $b['offset'] <=> $a['offset']);
    $redacted = $text;
    foreach ($findings as $f) {
        $redacted = substr_replace($redacted, '[REDACTED_' . strtoupper($f['type']) . ']', $f['offset'], $f['length']);
    }
    usort($findings, fn($a, $b) => $a['offset'] <=> $b['offset']);
    $types = array_unique(array_column($findings, 'type'));
    $risk = min(100, array_sum(array_column($findings, 'weight')) + 4 * count($types));
    $level = $risk >= 60 ? 'High' : ($risk >= 25 ? 'Medium' : ($risk > 0 ? 'Low' : 'None'));
    foreach ($findings as &$f) unset($f['offset'], $f['length'], $f['value']);
    return ['redacted' => $redacted, 'findings' => $findings, 'risk' => round($risk, 2), 'level' => $level];
}

function mask_value(string $v): string {
    $len = mb_strlen($v);
    if ($len <= 4) return str_repeat('•', $len);
    return mb_substr($v, 0, 2) . str_repeat('•', max(3, $len - 4)) . mb_substr($v, -2);
}

/** Check an email against the local sample breach list (data/breaches.json). */
function breach_check(string $email): array {
    $email = strtolower(trim($email));
    $db = json_decode(file_get_contents(__DIR__ . '/../data/breaches.json'), true);
    $hits = [];
    foreach ($db['breaches'] as $b) {
        if (in_array($email, array_map('strtolower', $b['emails']), true)) {
            $hits[] = ['name' => $b['name'], 'date' => $b['date'], 'data' => $b['data']];
        }
    }
    $score = min(100, count($hits) * 30 + array_sum(array_map(fn($h) => in_array('Passwords', $h['data']) ? 15 : 0, $hits)));
    return ['email' => $email, 'breaches' => $hits, 'exposure' => $score];
}
