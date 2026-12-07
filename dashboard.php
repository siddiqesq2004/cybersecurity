<?php
require_once __DIR__ . '/includes/layout.php';
require_login();

$total = (int) q('SELECT COUNT(*) FROM investigations')->fetchColumn();
$done = q("SELECT verdict, COUNT(*) c FROM investigations WHERE status='done' GROUP BY verdict")->fetchAll(PDO::FETCH_KEY_PAIR);
$novel = (int) ($done['novel'] ?? 0);
$known = (int) ($done['known'] ?? 0);
$rejected = (int) ($done['rejected'] ?? 0);
$uncertain = (int) ($done['uncertain'] ?? 0);
$suppressed = (int) q("SELECT COUNT(*) FROM agent_steps WHERE step_no = 6 AND extra LIKE '%\"suppressed\":true%'")->fetchColumn();
$memCount = (int) q('SELECT COUNT(*) FROM memory')->fetchColumn();
$memNew = (int) q('SELECT COUNT(*) FROM memory WHERE investigation_id IS NOT NULL')->fetchColumn();
$evCount = (int) q('SELECT COUNT(*) FROM evidence')->fetchColumn();
$challenged = (int) q("SELECT COUNT(*) FROM agent_steps WHERE step_no = 5")->fetchColumn();
$reweighted = (int) q('SELECT COUNT(*) FROM knowledge WHERE weight <> 0.50')->fetchColumn();
$recent = q('SELECT * FROM investigations ORDER BY id DESC LIMIT 6')->fetchAll();
$alerts = q('SELECT * FROM alerts ORDER BY id DESC LIMIT 6')->fetchAll();

// Current risk: recent verdicts weighted by severity and confidence.
$rows = q("SELECT verdict, confidence FROM investigations WHERE status='done' ORDER BY id DESC LIMIT 10")->fetchAll();
$sev = ['novel' => 1.0, 'known' => 0.85, 'uncertain' => 0.55, 'rejected' => 0.08];
$risk = $rows ? round(array_sum(array_map(fn($r) => $sev[$r['verdict']] * $r['confidence'] * 100, $rows)) / count($rows), 1) : 0;
$riskLevel = $risk >= 60 ? 'High risk' : ($risk >= 30 ? 'Moderate risk' : ($rows ? 'Low risk' : 'No data yet'));

function gauge_svg(float $v): string {
    $r = 70; $cx = 90; $cy = 86;
    $a = M_PI * (1 - min(100, max(0, $v)) / 100);
    $x = $cx + $r * cos($a); $y = $cy - $r * sin($a);
    $color = $v >= 60 ? 'var(--neg)' : ($v >= 30 ? 'var(--accent)' : 'var(--pos)');
    $bg = "M " . ($cx - $r) . " $cy A $r $r 0 0 1 " . ($cx + $r) . " $cy";
    $fg = $v > 0 ? "M " . ($cx - $r) . " $cy A $r $r 0 0 1 " . round($x, 2) . " " . round($y, 2) : '';
    return '<svg viewBox="0 0 180 100" width="200" aria-hidden="true"><path d="' . $bg . '" fill="none" stroke="#232325" stroke-width="12" stroke-linecap="round"/>'
        . ($fg ? '<path d="' . $fg . '" fill="none" stroke="' . $color . '" stroke-width="12" stroke-linecap="round"/>' : '') . '</svg>';
}

page_start(date('F j, Y'), 'dashboard.php', [['Overview', null]]);
?>
<main class="page">
  <div class="page-head">
    <div>
      <h1><?= date('F j, Y') ?></h1>
      <p>Agents turn fused evidence into hypotheses, challenge them, and store every outcome so the next hunt starts with more context.</p>
    </div>
    <div class="actions"><a class="btn primary" href="new.php"><?= icon('plus') ?>New investigation</a></div>
  </div>

  <div class="stats">
    <section class="card stat"><div class="label">Investigations</div><div class="figure"><?= $total ?></div><div class="delta"><?= $novel + $known ?> confirmed threats · <?= $uncertain ?> uncertain</div></section>
    <section class="card stat"><div class="label">Novel behaviors (possible zero-day)</div><div class="figure"><?= $novel ?></div><div class="delta">No signature or memory match</div></section>
    <section class="card stat"><div class="label">False alarms rejected</div><div class="figure"><?= $rejected ?></div><div class="delta"><?= $suppressed ?> suppressed by investigation memory</div></section>
    <section class="card stat"><div class="label">Investigation memory</div><div class="figure"><?= $memCount ?></div><div class="delta"><?= $memNew ?> added from this console</div></section>
  </div>

  <div class="grid-main">
    <section class="card">
      <header class="card-head"><h2>Recent investigations</h2><a class="meta" href="investigations.php">View all</a></header>
      <?php if (!$recent): ?>
        <div class="empty">
          <p>No investigations yet. Start with one of the sample datasets.</p>
          <a class="btn primary" href="new.php"><?= icon('plus') ?>New investigation</a>
        </div>
      <?php else: ?>
      <table class="table">
        <thead><tr><th>Case</th><th>Investigation</th><th>Entity</th><th>Verdict</th><th class="r">Confidence</th></tr></thead>
        <tbody>
        <?php foreach ($recent as $i): ?>
          <tr class="link" onclick="location='investigation.php?id=<?= (int) $i['id'] ?>'">
            <td class="mono"><?= h($i['code']) ?></td>
            <td class="primary"><?= h($i['title']) ?></td>
            <td class="mono"><?= h($i['entity']) ?></td>
            <td><?= status_html($i['verdict'], $i['status']) ?></td>
            <td class="r mono num"><?= $i['confidence'] !== null ? number_format((float) $i['confidence'], 2) : '—' ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      <?php endif; ?>
    </section>

    <div class="stack">
      <section class="card">
        <header class="card-head"><h2>Current risk</h2><span class="meta">last 10 cases</span></header>
        <div class="card-body gauge">
          <?= gauge_svg($risk) ?>
          <div class="val"><?= number_format($risk, 1) ?></div>
          <div class="lbl"><?= h($riskLevel) ?></div>
        </div>
      </section>
      <section class="card">
        <header class="card-head"><h2>Alerts</h2><span class="meta">latest</span></header>
        <ul class="alerts">
          <?php foreach ($alerts as $a): ?>
            <li><span class="dot <?= h($a['level']) ?>"></span><span><?= $a['link'] ? '<a href="' . h($a['link']) . '">' . h($a['message']) . '</a>' : h($a['message']) ?></span><span class="time"><?= ago($a['created_at']) ?></span></li>
          <?php endforeach; ?>
        </ul>
      </section>
    </div>
  </div>

  <section class="card">
    <header class="card-head"><h2>How the hunt learns</h2><span class="meta">continuous cycle</span></header>
    <div class="grid-3" style="grid-template-columns:repeat(5,minmax(0,1fr));gap:0">
      <?php foreach ([
        ['Detect', $evCount, 'events fused into timelines'],
        ['Investigate', $total, 'hypotheses assembled by agents'],
        ['Challenge', $challenged, 'hypotheses argued against'],
        ['Learn', $memCount, 'outcomes kept in memory'],
        ['Refine', $reweighted, 'knowledge patterns reweighted'],
      ] as $k => [$label, $v, $d]): ?>
        <div style="padding:16px 20px;<?= $k < 4 ? 'border-right:1px solid var(--line)' : '' ?>">
          <div class="small muted"><span class="mono"><?= sprintf('%02d', $k + 1) ?></span> <?= $label ?></div>
          <div style="font-size:20px;font-weight:500;margin-top:8px" class="num"><?= number_format($v) ?></div>
          <div class="small muted" style="margin-top:4px"><?= $d ?></div>
        </div>
      <?php endforeach; ?>
    </div>
  </section>
</main>
<?php page_end(); ?>
