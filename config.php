<?php
// ---------------------------------------------------------------
// ZeroHunt configuration. Change these values if your setup differs.
// ---------------------------------------------------------------

// MySQL (XAMPP default: user "root" with an empty password)
define('DB_HOST', '127.0.0.1');
define('DB_PORT', 3306);
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', getenv('ZEROHUNT_DB') ?: 'zerohunt');  // database is created automatically

// Ollama: the local LLM runtime (https://ollama.com)
define('OLLAMA_URL', 'http://127.0.0.1:11434');
define('LLM_MODEL', 'llama3.2:3b');          // or 'llama3.1:8b' on a 16 GB+ laptop
define('EMBED_MODEL', 'nomic-embed-text');   // embedding model used for RAG
define('LLM_TIMEOUT', 180);                  // seconds per agent call

// If Ollama is not running, the app still works: agents use the built-in
// rule-based reasoner and RAG uses hashed keyword vectors. The screen always
// shows which mode is active.
define('APP_NAME', 'ZeroHunt');
