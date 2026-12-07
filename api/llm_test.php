<?php
require_once __DIR__ . '/../includes/layout.php';
header('Content-Type: application/json');
if (empty($_SESSION['user'])) { http_response_code(401); echo json_encode(['ok' => false, 'error' => 'Sign in first']); exit; }

$r = llm_chat('You are a security analyst assistant. Answer in two short sentences.', 'What is a zero-day attack, and why do signature-based tools miss it?', false);
echo json_encode($r ? ['ok' => true, 'answer' => $r['text'], 'ms' => $r['ms'], 'model' => LLM_MODEL] : ['ok' => false, 'error' => 'The model did not answer. Check that Ollama is running and ' . LLM_MODEL . ' is pulled.']);
