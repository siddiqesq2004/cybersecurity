<?php
require_once __DIR__ . '/includes/layout.php';
require_login();

$kinds = [
    'validated' => ['Validated', 'Confirmed threats become patterns the retrieval agent can cite in future hunts'],
    'rejected' => ['Rejected', 'False alarms are kept so the same harmless activity is not raised again'],
    'uncertain' => ['Conflicting', 'Split agent judgments wait for contradiction-guided refinement'],
];
$k = isset($kinds[$_GET['kind'] ?? '']) ? $_GET['kind'] : 'validated';
$totals = q('SELECT kind, COUNT(*) c FROM memory GROUP BY kind')->fetchAll(PDO::FETCH_KEY_PAIR);
$reuse = q('SELECT kind, SUM(reuse_count) s FROM memory GROUP BY kind')->fetchAll(PDO::FETCH_KEY_PAIR);
$rows = q('SELECT * FROM memory WHERE kind = ? ORDER BY created_at DESC, id DESC', [$k])->fetchAll();

page_start('Investigation memory', 'memory.php');
?>
<main class="page">
  <div class="page-head">
    <div>
      <h1>Investigation memory</h1>
      <p>Every outcome is kept, including rejected and conflicting ones, and turned into reusable behavioral knowledge. The retrieval agent searches this memory at the start of every investigation.</p>
    </div>
  </div>
  <div class="stats" style="grid-template-columns:repeat(3,minmax(0,1fr))">
    <?php foreach ($kinds as $key => [$label, $_]): ?>
      <section class="card stat"><div class="label"><span class="dot <?= $key ?>" style="margin-right:8px"></span><?= $label ?> experience</div><div class="figure"><?= (int) ($totals[$key] ?? 0) ?></div><div class="delta">Reused <?= (int) ($reuse[$key] ?? 0) ?> times in later investigations</div></section>
    <?php endforeach; ?>
  </div>
  <div class="tabs" style="margin-bottom:8px">
    <?php foreach ($kinds as $key => [$label, $_]): ?><a class="<?= $k === $key ? 'on' : '' ?>" href="?kind=<?= $key ?>"><span class="dot <?= $key ?>"></span><?= $label ?></a><?php endforeach; ?>
  </div>
  <p class="small muted" style="margin:0 0 16px 4px"><?= h($kinds[$k][1]) ?></p>
  <section class="card">
    <?php if (!$rows): ?><div class="empty">Nothing stored here yet</div><?php else: ?>
    <table class="table">
      <thead><tr><th>Case</th><th>Outcome</th><th>Behavioral pattern kept</th><th>Entity</th><th>Stored</th><th class="r">Reused</th></tr></thead>
      <tbody>
      <?php foreach ($rows as $m): ?>
        <tr <?= $m['investigation_id'] ? 'class="link" onclick="location=\'investigation.php?id=' . (int) $m['investigation_id'] . '\'"' : '' ?>>
          <td class="mono"><?= h($m['code']) ?></td>
          <td class="primary"><?= h($m['title']) ?></td>
          <td style="max-width:420px"><?= h(mb_strimwidth($m['pattern'], 0, 160, '…')) ?></td>
          <td class="mono"><?= h($m['entity']) ?></td>
          <td class="mono"><?= h(date('M j', strtotime($m['created_at']))) ?></td>
          <td class="r mono num"><?= $m['reuse_count'] ? (int) $m['reuse_count'] . '×' : '<span class="muted">new</span>' ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </section>
  <p class="small muted" style="margin-top:12px">Cases without a link were imported from earlier hunts when the console was set up.</p>
</main>
<?php page_end(); ?>
