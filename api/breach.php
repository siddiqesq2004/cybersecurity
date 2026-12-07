<?php
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/pii.php';
header('Content-Type: application/json');
if (empty($_SESSION['user'])) { http_response_code(401); echo json_encode(['ok' => false, 'error' => 'Sign in first']); exit; }

$email = trim((string) ($_POST['email'] ?? ''));
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { echo json_encode(['ok' => false, 'error' => 'Enter a valid email address']); exit; }
echo json_encode(['ok' => true] + breach_check($email));
