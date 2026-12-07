<?php
// LLM and embedding access through Ollama (local), with offline fallbacks.
require_once __DIR__ . '/../config.php';

function http_json(string $method, string $path, ?array $body, int $timeout): ?array {
    $ch = curl_init(rtrim(OLLAMA_URL, '/') . $path);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_CONNECTTIMEOUT => 2,
        CURLOPT_TIMEOUT => $timeout,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
    ]);
    if ($body !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
    $res = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($res === false || $code >= 400) return null;
    $data = json_decode($res, true);
    return is_array($data) ? $data : null;
}

// Which models are installed in Ollama (null if Ollama is not running).
function ollama_models(): ?array {
    static $cache = 'unset';
    if ($cache !== 'unset') return $cache;
    // Remember the result for 15 seconds so each agent step does not wait on a closed port.
    $fresh = session_status() === PHP_SESSION_ACTIVE && isset($_SESSION['ollama_check']) && time() - $_SESSION['ollama_check'][0] < 15;
    if ($fresh) return $cache = $_SESSION['ollama_check'][1];
    $tags = http_json('GET', '/api/tags', null, 3);
    $cache = $tags === null ? null : array_map(fn($m) => $m['name'], $tags['models'] ?? []);
    if (session_status() === PHP_SESSION_ACTIVE) $_SESSION['ollama_check'] = [time(), $cache];
    return $cache;
}

function model_installed(string $model): bool {
    $models = ollama_models();
    if ($models === null) return false;
    foreach ($models as $m) {
        if ($m === $model || $m === $model . ':latest' || preg_replace('/:latest$/', '', $m) === $model) return true;
    }
    return false;
}

function llm_ready(): bool { return model_installed(LLM_MODEL); }
function embed_ready(): bool { return model_installed(EMBED_MODEL); }

function llm_mode_label(): string {
    return llm_ready() ? LLM_MODEL . ' via Ollama' : 'Built-in reasoner (Ollama offline)';
}

/**
 * Ask the LLM. Returns ['text' => string, 'json' => ?array, 'ms' => int] or null on failure.
 */
function llm_chat(string $system, string $user, bool $wantJson = true): ?array {
    if (!llm_ready()) return null;
    $t = microtime(true);
    $body = [
        'model' => LLM_MODEL,
        'stream' => false,
        'messages' => [
            ['role' => 'system', 'content' => $system],
            ['role' => 'user', 'content' => $user],
        ],
        'options' => ['temperature' => 0.2],
    ];
    if ($wantJson) $body['format'] = 'json';
    $res = http_json('POST', '/api/chat', $body, LLM_TIMEOUT);
    if (!$res || !isset($res['message']['content'])) return null;
    $text = trim($res['message']['content']);
    $json = $wantJson ? json_decode($text, true) : null;
    return ['text' => $text, 'json' => is_array($json) ? $json : null, 'ms' => (int) ((microtime(true) - $t) * 1000)];
}

// ---------------- Embeddings ----------------

function embed_model_name(): string {
    return embed_ready() ? EMBED_MODEL : 'hashed-keywords-512';
}

function embed(string $text): array {
    if (embed_ready()) {
        $res = http_json('POST', '/api/embed', ['model' => EMBED_MODEL, 'input' => $text], 60);
        if ($res && !empty($res['embeddings'][0])) return normalize($res['embeddings'][0]);
    }
    return hashed_vector($text);
}

// Offline embedding: hashed bag of words and word pairs (feature hashing).
function hashed_vector(string $text, int $dims = 512): array {
    $stop = array_flip(['the','a','an','of','to','in','on','by','and','or','for','from','with','at','is','was','be','as','its','it','this','that','after','into','over','than','then']);
    $words = preg_split('/[^a-z0-9.#]+/', strtolower($text), -1, PREG_SPLIT_NO_EMPTY);
    $words = array_values(array_filter($words, fn($w) => !isset($stop[$w]) && strlen($w) > 1));
    $v = array_fill(0, $dims, 0.0);
    foreach ($words as $i => $w) {
        $v[crc32($w) % $dims] += 1.0;
        if ($i > 0) $v[crc32($words[$i - 1] . ' ' . $w) % $dims] += 0.5;
    }
    return normalize($v);
}

function normalize(array $v): array {
    $n = sqrt(array_sum(array_map(fn($x) => $x * $x, $v)));
    return $n > 0 ? array_map(fn($x) => round($x / $n, 6), $v) : $v;
}

function cosine(array $a, array $b): float {
    $n = min(count($a), count($b));
    $s = 0.0;
    for ($i = 0; $i < $n; $i++) $s += $a[$i] * $b[$i];
    return $s;
}

// Similarity above which two cases count as "the same behavior".
function same_behavior_threshold(): float {
    return embed_model_name() === EMBED_MODEL ? 0.78 : 0.45;
}
