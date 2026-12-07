<?php
// Runs one agent step and returns its rendered HTML.
require_once __DIR__ . '/../includes/render.php';
header('Content-Type: application/json');
if (empty($_SESSION['user'])) { http_response_code(401); echo json_encode(['error' => 'Sign in first']); exit; }
set_time_limit(600);
llm_ready();            // refresh the cached Ollama status
session_write_close();  // release the session so other pages stay responsive while the LLM works

$id = (int) ($_POST['id'] ?? 0);
$n = (int) ($_POST['step'] ?? 0);
try {
    if ($n < 1 || $n > 6) throw new InvalidArgumentException('Bad step');
    if (($_POST['reset'] ?? '') === '1') reset_investigation($id);
    $prev = load_steps($id);
    for ($i = 1; $i < $n; $i++) if (!isset($prev[$i])) throw new RuntimeException("Step $i has not run yet");
    $step = run_step($id, $n);
    $inv = q('SELECT * FROM investigations WHERE id = ?', [$id])->fetch();
    echo json_encode(['ok' => true, 'step' => $n, 'html' => render_step($step, $inv), 'mode' => $step['mode']]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}
