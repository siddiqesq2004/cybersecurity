<?php
require_once __DIR__ . '/includes/layout.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'reset') {
    db()->exec('DROP DATABASE `' . DB_NAME . '`');
    session_destroy();
    header('Location: index.php');
    exit;
}

$models = ollama_models();
$llmOk = llm_ready();
$embOk = embed_ready();
$counts = [
    'Investigations' => q('SELECT COUNT(*) FROM investigations')->fetchColumn(),
    'Evidence events' => q('SELECT COUNT(*) FROM evidence')->fetchColumn(),
    'Agent steps' => q('SELECT COUNT(*) FROM agent_steps')->fetchColumn(),
    'Knowledge techniques' => q('SELECT COUNT(*) FROM knowledge')->fetchColumn(),
    'Memory entries' => q('SELECT COUNT(*) FROM memory')->fetchColumn(),
];
function row($label, $ok, $value) {
    return '<li style="display:grid;grid-template-columns:24px 200px 1fr;gap:8px;align-items:center;padding:12px 20px;border-bottom:1px solid var(--line)"><span class="dot ' . ($ok ? 'ok' : 'medium') . '"></span><span class="sec">' . h($label) . '</span><span>' . $value . '</span></li>';
}

page_start('System status', 'system.php');
?>
<main class="page">
  <div class="page-head">
    <div>
      <h1>System status</h1>
      <p>Shows which AI engine the agents are using right now. With Ollama running, every agent step is answered by the local LLM. Without it, the built-in rule-based reasoner keeps the demo working.</p>
    </div>
  </div>
  <div class="grid-main">
    <section class="card">
      <header class="card-head"><h2>Components</h2></header>
      <ul style="list-style:none;margin:0;padding:0">
        <?= row('PHP', true, 'PHP ' . PHP_VERSION) ?>
        <?= row('Database', true, 'MySQL / MariaDB · database <span class="mono">' . DB_NAME . '</span>') ?>
        <?= row('Ollama', $models !== null, $models === null ? 'Not running at <span class="mono">' . h(OLLAMA_URL) . '</span>. Install from ollama.com and start it.' : 'Running at <span class="mono">' . h(OLLAMA_URL) . '</span>') ?>
        <?= row('LLM model', $llmOk, '<span class="mono">' . h(LLM_MODEL) . '</span> ' . ($llmOk ? 'installed' : '· not installed. Run <span class="mono">ollama pull ' . h(LLM_MODEL) . '</span>')) ?>
        <?= row('Embedding model', $embOk, '<span class="mono">' . h(EMBED_MODEL) . '</span> ' . ($embOk ? 'installed' : '· not installed. Run <span class="mono">ollama pull ' . h(EMBED_MODEL) . '</span>')) ?>
        <?= row('Agents use', $llmOk, h(llm_mode_label())) ?>
        <?= row('Retrieval uses', $embOk, '<span class="mono">' . h(embed_model_name()) . '</span> vectors') ?>
        <?= row('Installed models', $models !== null, $models ? '<span class="mono small">' . h(implode(', ', $models)) . '</span>' : '<span class="muted">none</span>') ?>
      </ul>
    </section>
    <div class="stack">
      <section class="card">
        <header class="card-head"><h2>Test the LLM</h2></header>
        <div class="card-body stack">
          <p class="sec small">Sends one question to the local model and shows the answer and response time.</p>
          <button class="btn primary" id="llm-test" type="button" <?= $llmOk ? '' : 'disabled' ?>>Ask the LLM</button>
          <div id="llm-out"></div>
        </div>
      </section>
      <section class="card">
        <header class="card-head"><h2>Data</h2></header>
        <div class="card-body stack">
          <dl class="kv"><?php foreach ($counts as $k => $v): ?><dt><?= h($k) ?></dt><dd class="mono num"><?= (int) $v ?></dd><?php endforeach; ?></dl>
          <form method="post" onsubmit="return confirm('Delete all investigations and reset the demo data?')">
            <input type="hidden" name="action" value="reset">
            <button class="btn danger" type="submit"><?= icon('reset') ?>Reset demo data</button>
          </form>
          <p class="small muted">Use before a presentation to start from a clean state. You will be signed out.</p>
        </div>
      </section>
    </div>
  </div>
</main>
<script>
document.getElementById('llm-test').addEventListener('click', async (e) => {
  const out = document.getElementById('llm-out');
  e.target.disabled = true;
  out.innerHTML = '<div class="thinking"><span class="spin"></span>Waiting for the model…</div>';
  const r = await (await fetch('api/llm_test.php', { method: 'POST' })).json();
  out.innerHTML = r.ok
    ? `<div class="redacted" style="font-family:var(--sans)">${r.answer.replace(/</g, '&lt;')}</div><p class="small muted" style="margin-top:8px">${r.model} · ${(r.ms / 1000).toFixed(1)} s</p>`
    : `<div class="notice err">${r.error}</div>`;
  e.target.disabled = false;
});
</script>
<?php page_end(); ?>
