<?php
require_once __DIR__ . '/includes/layout.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['delete'])) {
    $id = (int) $_POST['delete'];
    $code = q('SELECT code FROM investigations WHERE id = ?', [$id])->fetchColumn();
    q('DELETE FROM memory WHERE investigation_id = ?', [$id]);
    if ($code) q('DELETE FROM novelty_history WHERE code = ?', [$code]);
    q('DELETE FROM investigations WHERE id = ?', [$id]);
    header('Location: investigations.php');
    exit;
}

$filter = $_GET['v'] ?? 'all';
$all = q('SELECT i.*, (SELECT COUNT(*) FROM evidence e WHERE e.investigation_id = i.id) ev FROM investigations i ORDER BY i.id DESC')->fetchAll();
$rows = array_filter($all, fn($i) => $filter === 'all' || $i['verdict'] === $filter);
$count = fn($v) => count(array_filter($all, fn($i) => $i['verdict'] === $v));

page_start('Investigations', 'investigations.php');
?>
<main class="page">
  <div class="page-head">
    <div>
      <h1>Investigations</h1>
      <p>Each case is one hypothesis assembled from fused evidence, challenged by an adversarial agent and verified before a verdict.</p>
    </div>
    <div class="actions"><a class="btn primary" href="new.php"><?= icon('plus') ?>New investigation</a></div>
  </div>
  <div class="tabs" style="margin-bottom:16px">
    <a class="<?= $filter === 'all' ? 'on' : '' ?>" href="?v=all">All <span class="c"><?= count($all) ?></span></a>
    <?php foreach (VERDICT_LABEL as $k => $label): ?>
      <a class="<?= $filter === $k ? 'on' : '' ?>" href="?v=<?= $k ?>"><span class="dot <?= $k ?>"></span><?= $label ?> <span class="c"><?= $count($k) ?></span></a>
    <?php endforeach; ?>
  </div>
  <section class="card">
    <?php if (!$rows): ?>
      <div class="empty"><p>No investigations here yet.</p><a class="btn primary" href="new.php"><?= icon('plus') ?>New investigation</a></div>
    <?php else: ?>
    <table class="table">
      <thead><tr><th>Case</th><th>Investigation</th><th>Entity</th><th>Started</th><th>Verdict</th><th class="r">Exhibits</th><th class="r">Confidence</th><th class="r">Novelty</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($rows as $i): ?>
        <tr class="link" onclick="location='investigation.php?id=<?= (int) $i['id'] ?>'">
          <td class="mono"><?= h($i['code']) ?></td>
          <td class="primary"><?= h($i['title']) ?></td>
          <td class="mono"><?= h($i['entity']) ?></td>
          <td class="mono"><?= h(date('M j, H:i', strtotime($i['created_at']))) ?></td>
          <td><?= status_html($i['verdict'], $i['status']) ?></td>
          <td class="r mono num"><?= (int) $i['ev'] ?></td>
          <td class="r mono num"><?= $i['confidence'] !== null ? number_format((float) $i['confidence'], 2) : '—' ?></td>
          <td class="r mono num"><?= $i['novelty'] !== null ? number_format((float) $i['novelty'], 2) : '—' ?></td>
          <td class="r" onclick="event.stopPropagation()"><form method="post" onsubmit="return confirm('Delete <?= h($i['code']) ?> and its memory entry?')"><input type="hidden" name="delete" value="<?= (int) $i['id'] ?>"><button class="btn small danger" type="submit">Delete</button></form></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </section>
</main>
<?php page_end(); ?>
