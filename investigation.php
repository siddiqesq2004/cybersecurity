<?php
require_once __DIR__ . '/includes/render.php';
require_login();

$id = (int) ($_GET['id'] ?? 0);
$inv = q('SELECT * FROM investigations WHERE id = ?', [$id])->fetch();
if (!$inv) { header('Location: investigations.php'); exit; }
$ev = load_evidence($id);
$steps = load_steps($id);
$sources = count(array_unique(array_column($ev, 'source')));
$doneCount = count($steps);

page_start($inv['code'], 'investigations.php', [['Investigations', 'investigations.php'], [$inv['code'], null]]);
?>
<main class="page" id="inv" data-id="<?= $id ?>" data-done="<?= $doneCount ?>" data-autorun="<?= !empty($_GET['autorun']) && $doneCount < 6 ? 1 : 0 ?>" data-engine="<?= h(llm_mode_label()) ?>">
  <div class="page-head">
    <div>
      <h1><?= h($inv['title']) ?></h1>
      <p><span class="mono"><?= h($inv['code']) ?></span> · <?= h($inv['entity']) ?> · <?= count($ev) ?> exhibits fused from <?= $sources ?> source<?= $sources === 1 ? '' : 's' ?> · <?= h($inv['dataset']) ?></p>
    </div>
    <div class="actions">
      <a class="btn" href="evidence.php?id=<?= $id ?>"><?= icon('evidence') ?>Evidence</a>
      <button class="btn primary" id="run-btn" type="button"><?= $doneCount === 6 ? icon('reset') . 'Run again' : icon('play') . ($doneCount ? 'Continue' : 'Run investigation') ?></button>
    </div>
  </div>

  <ol class="stepper" id="stepper">
    <?php foreach (STEPS as $n => $label): ?>
      <li class="<?= isset($steps[$n]) ? 'done' : ($n === $doneCount + 1 ? 'now' : '') ?>"><span class="mono"><?= sprintf('%02d', $n) ?></span><?= h($label) ?></li>
    <?php endforeach; ?>
  </ol>

  <div class="inv">
    <div class="trace" id="trace">
      <?php foreach (STEPS as $n => $_) echo isset($steps[$n]) ? render_step($steps[$n], $inv) : render_pending($n); ?>
    </div>

    <aside class="card exhibits">
      <header class="card-head"><h2>Exhibits</h2><span class="meta">fused timeline</span></header>
      <div class="ex-list" id="ex-list">
        <?php foreach ($ev as $e): ?>
          <button type="button" class="ex" data-ex="<?= h($e['ev_code']) ?>">
            <span class="ex-rail"></span>
            <span class="ex-top"><span class="ev"><?= h($e['ev_code']) ?></span><span class="mono muted"><?= h(substr($e['ts'], 11)) ?></span><span class="muted" style="margin-left:auto"><?= h($e['source']) ?></span></span>
            <span class="ex-sum"><?= h($e['event']) ?></span>
            <span class="ex-detail"><?= h($e['detail']) ?><br><span class="muted">host <?= h($e['host']) ?> · user <?= h($e['user_name']) ?><?= $e['linked'] ? ' · linked ' . h(implode(', ', $e['linked'])) : '' ?></span></span>
          </button>
        <?php endforeach; ?>
      </div>
    </aside>
  </div>
</main>
<?php page_end(['assets/js/investigation.js']); ?>
