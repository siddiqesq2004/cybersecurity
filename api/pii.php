<?php
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/pii.php';
header('Content-Type: application/json');
if (empty($_SESSION['user'])) { http_response_code(401); echo json_encode(['ok' => false, 'error' => 'Sign in first']); exit; }

$text = (string) ($_POST['text'] ?? '');
if (trim($text) === '') { echo json_encode(['ok' => false, 'error' => 'No text to scan']); exit; }
$kind = ($_POST['kind'] ?? 'text') === 'image' ? 'image' : 'text';
$r = scan_pii(mb_substr($text, 0, 20000));
q('INSERT INTO pii_scans (kind, file_name, findings, found_count, risk_score) VALUES (?,?,?,?,?)',
    [$kind, $kind === 'image' ? basename((string) ($_POST['file_name'] ?? '')) : null, json_encode(array_column($r['findings'], 'label')), count($r['findings']), $r['risk']]);
if ($r['level'] === 'High') {
    q('INSERT INTO alerts (level, message, link) VALUES (?,?,?)', ['medium', 'High-risk personal data found in a ' . $kind . ' scan', 'privacy.php']);
}
echo json_encode(['ok' => true] + $r);
