<?php
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/agents.php';
require_login();

// Analyst resolution: the uncertain case becomes validated or rejected experience.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) $_POST['id'];
    $outcome = $_POST['outcome'] === 'malicious' ? 'validated' : 'rejected';
    $note = trim($_POST['note'] ?? '') ?: ($outcome === 'validated' ? 'Confirmed malicious by analyst' : 'Confirmed benign by analyst');
    q('UPDATE investigations SET resolved_note = ?, verdict = ? WHERE id = ?', [$note, $outcome === 'validated' ? 'known' : 'rejected', $id]);
    q('UPDATE memory SET kind = ? WHERE investigation_id = ?', [$outcome, $id]);
    $code = q('SELECT code FROM investigations WHERE id = ?', [$id])->fetchColumn();
    q('INSERT INTO alerts (level, message, link) VALUES (?,?,?)', ['info', "$code resolved as " . ($outcome === 'validated' ? 'malicious' : 'benign') . ', memory updated', "investigation.php?id=$id"]);
    header("Location: contradictions.php?id=$id");
    exit;
}

$cases = q("SELECT * FROM investigations WHERE status='done' AND (verdict = 'uncertain' OR resolved_note IS NOT NULL) ORDER BY resolved_note IS NOT NULL, id DESC")->fetchAll();
$id = (int) ($_GET['id'] ?? ($cases[0]['id'] ?? 0));
$cur = null;
foreach ($cases as $c) if ((int) $c['id'] === $id) $cur = $c;
$steps = $cur ? load_steps($id) : [];
$x = $steps[6]['extra'] ?? null;
$votes = $x['votes'] ?? [];
$sum = fn($call) => array_sum(array_map(fn($v) => $v['weight'], array_filter($votes, fn($v) => $v['call'] === $call)));
$mal = $sum('malicious'); $ben = $sum('benign'); $abs = $sum('abstain');
$tot = ($mal + $ben + $abs) ?: 1;

page_start('Contradictions', 'contradictions.php');
?>
<main class="page">
  <div class="page-head">
    <div>
      <h1>Contradiction-guided refinement</h1>
      <p>When agents disagree, the conflict decides what to check next. The analyst resolves it, and the case goes back into memory as validated or rejected experience.</p>
    </div>
  </div>
  <?php if (!$cases): ?>
    <section class="card"><div class="empty"><p>No uncertain investigations. Run sample 05 (developer laptop PowerShell) to see one.</p><a class="btn primary" href="new.php"><?= icon('plus') ?>New investigation</a></div></section>
  <?php else: ?>
  <div style="display:grid;grid-template-columns:340px minmax(0,1fr);gap:16px;align-items:start">
    <section class="card">
      <header class="card-head"><h2>Uncertain judgments</h2><span class="meta"><?= count(array_filter($cases, fn($c) => !$c['resolved_note'])) ?> open</span></header>
      <div style="padding:8px;display:flex;flex-direction:column;gap:2px">
        <?php foreach ($cases as $c): ?>
          <a href="?id=<?= (int) $c['id'] ?>" class="ex <?= (int) $c['id'] === $id ? 'sel' : '' ?>" style="padding:12px">
            <span class="mono small muted"><?= h($c['code']) ?></span>
            <span class="ex-sum"><?= h($c['title']) ?></span>
            <?= $c['resolved_note'] ? '<span class="status"><span class="dot ' . h($c['verdict']) . '"></span>Resolved · ' . ($c['verdict'] === 'rejected' ? 'benign' : 'malicious') . '</span>' : '<span class="status"><span class="dot uncertain"></span>Open</span>' ?>
          </a>
        <?php endforeach; ?>
      </div>
    </section>

    <?php if ($cur && $x): ?>
    <div class="stack">
      <section class="card">
        <header class="card-head"><h2><?= h($cur['title']) ?></h2><span class="meta"><a href="investigation.php?id=<?= $id ?>"><?= h($cur['code']) ?></a></span></header>
        <div class="card-body">
          <p class="sec"><?= h($steps[4]['output'] ?? '') ?></p>
          <div class="split-bar"><div class="m" style="width:<?= $mal / $tot * 100 ?>%"></div><div class="a" style="width:<?= $abs / $tot * 100 ?>%"></div><div class="b" style="width:<?= $ben / $tot * 100 ?>%"></div></div>
          <div class="legend" style="justify-content:space-between"><span>Malicious <span class="mono num"><?= number_format($mal, 2) ?></span></span><span>Abstain <span class="mono num"><?= number_format($abs, 2) ?></span></span><span>Benign <span class="mono num"><?= number_format($ben, 2) ?></span></span></div>
        </div>
      </section>
      <section class="card">
        <header class="card-head"><h2>Agent judgments</h2></header>
        <table class="table">
          <thead><tr><th>Agent</th><th>Call</th><th>Reason</th><th class="r">Weight</th></tr></thead>
          <tbody>
          <?php foreach ($votes as $v): $c = ['malicious' => 'novel', 'benign' => 'validated', 'abstain' => 'rejected'][$v['call']]; ?>
            <tr><td class="primary"><?= h($v['agent']) ?></td><td><span class="status"><span class="dot <?= $c ?>"></span><?= ucfirst($v['call']) ?></span></td><td><?= h($v['reason']) ?></td><td class="r mono num"><?= number_format($v['weight'], 2) ?></td></tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </section>
      <section class="card">
        <header class="card-head"><h2><?= $cur['resolved_note'] ? 'Resolution' : 'Next refinement step' ?></h2></header>
        <div class="card-body stack">
          <?php if ($cur['resolved_note']): ?>
            <p><?= h($cur['resolved_note']) ?></p>
            <p class="small muted">Memory updated: this pattern is now <?= $cur['verdict'] === 'rejected' ? 'rejected' : 'validated' ?> experience and will guide the next similar case.</p>
          <?php else: ?>
            <p class="sec">Benign explanations still holding: <?php $held = array_filter($steps[5]['extra']['challenges'] ?? [], fn($c) => $c['holds']); echo h(implode(' · ', array_map(fn($c) => $c['claim'], $held)) ?: 'none'); ?></p>
            <p class="sec">Check those facts (for example who committed the script, or the vendor certificate), then record the outcome.</p>
            <form method="post" class="stack">
              <input type="hidden" name="id" value="<?= $id ?>">
              <div class="field"><label for="note">Analyst note</label><input class="input" id="note" name="note" placeholder="For example: script committed by the build team, hash verified"></div>
              <div style="display:flex;gap:8px">
                <button class="btn" name="outcome" value="benign" type="submit">Resolve as benign</button>
                <button class="btn primary" name="outcome" value="malicious" type="submit">Resolve as malicious</button>
              </div>
            </form>
          <?php endif; ?>
        </div>
      </section>
    </div>
    <?php endif; ?>
  </div>
  <?php endif; ?>
</main>
<?php page_end(); ?>
