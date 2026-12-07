<?php
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/rag.php';
require_login();

$query = trim($_GET['q'] ?? '');
$kbHits = $memHits = [];
$t = 0;
if ($query !== '') {
    $t0 = microtime(true);
    $kbHits = search_knowledge($query, 5);
    $memHits = search_memory($query, 3);
    $t = (int) ((microtime(true) - $t0) * 1000);
}
$kb = q('SELECT ref, name, tactic, weight FROM knowledge ORDER BY ABS(weight - 0.5) DESC, ref')->fetchAll();

page_start('Knowledge base', 'knowledge.php');
?>
<main class="page">
  <div class="page-head">
    <div>
      <h1>Knowledge base and retrieval</h1>
      <p>MITRE ATT&amp;CK techniques and past investigations are stored as vectors. The retrieval agent searches them before the LLM reasons, and pattern weights change as investigations confirm or reject them.</p>
    </div>
  </div>

  <section class="card" style="margin-bottom:16px">
    <header class="card-head"><h2>Try a retrieval</h2><span class="meta"><?= h(embed_model_name()) ?></span></header>
    <div class="card-body stack">
      <form method="get" style="display:flex;gap:8px">
        <input class="input" name="q" value="<?= h($query) ?>" placeholder="For example: rundll32 loads unsigned dll then reads lsass">
        <button class="btn primary" type="submit">Search</button>
      </form>
      <?php if ($query !== ''): ?>
        <div class="grid-2">
          <div>
            <div class="small muted">Knowledge base · top 5</div>
            <div class="kb-list"><?php foreach ($kbHits as $k): ?><div class="kb-row"><span class="mono muted"><?= h($k['ref']) ?></span><span><?= h($k['name']) ?> <span class="muted small">· <?= h($k['tactic']) ?></span></span><span class="mono num"><?= number_format($k['score'], 2) ?></span></div><?php endforeach; ?></div>
          </div>
          <div>
            <div class="small muted">Investigation memory · top 3</div>
            <div class="kb-list"><?php foreach ($memHits as $m): ?><div class="kb-row" style="grid-template-columns:76px 1fr auto"><span class="mono muted"><?= h($m['code']) ?></span><span><span class="dot <?= h($m['kind']) ?>" style="margin-right:6px"></span><?= h($m['title']) ?></span><span class="mono num"><?= number_format($m['similarity'], 2) ?></span></div><?php endforeach; ?></div>
          </div>
        </div>
        <p class="small muted">Query embedded and compared with cosine similarity in <?= $t ?> ms. Knowledge ranking = similarity adjusted by learned pattern weight.</p>
      <?php endif; ?>
    </div>
  </section>

  <section class="card">
    <header class="card-head"><h2>Techniques and learned weights</h2><span class="meta"><?= count($kb) ?> techniques · default weight 0.50</span></header>
    <table class="table">
      <thead><tr><th>Technique</th><th>Name</th><th>Tactic</th><th class="r">Weight</th><th style="width:180px"></th></tr></thead>
      <tbody>
      <?php foreach ($kb as $k): $w = (float) $k['weight']; ?>
        <tr>
          <td class="mono"><?= h($k['ref']) ?></td>
          <td class="primary"><?= h($k['name']) ?></td>
          <td><?= h($k['tactic']) ?></td>
          <td class="r mono num" style="color:<?= $w > 0.5 ? 'var(--pos)' : ($w < 0.5 ? 'var(--text-3)' : 'var(--text-2)') ?>"><?= number_format($w, 2) ?></td>
          <td><div class="track"><div class="fill <?= $w > 0.5 ? 'hl' : '' ?>" style="width:<?= $w * 100 ?>%"></div></div></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </section>
</main>
<?php page_end(); ?>
