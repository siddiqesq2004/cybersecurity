<?php
require_once __DIR__ . '/includes/layout.php';
require_login();

const NOVEL_AT = 0.60;
$hist = q('SELECT entity, code, score, created_at FROM novelty_history ORDER BY created_at, id')->fetchAll();
$series = [];
foreach ($hist as $r) $series[$r['entity']][] = $r;
foreach ($series as $e => $pts) $series[$e] = array_slice($pts, -11);
$latest = [];
foreach ($series as $e => $pts) {
    $last = end($pts);
    $prev = count($pts) > 1 ? $pts[count($pts) - 2]['score'] : null;
    $latest[] = ['entity' => $e, 'score' => (float) $last['score'], 'change' => $prev === null ? null : (float) $last['score'] - (float) $prev, 'n' => count($pts)];
}
usort($latest, fn($a, $b) => $b['score'] <=> $a['score']);
$focus = $_GET['e'] ?? ($latest[0]['entity'] ?? '');

function traj_svg(array $series, string $focus): string {
    $W = 760; $H = 320; $L = 40; $R = 104; $T = 16; $B = 32;
    $n = max(array_map('count', $series) ?: [2]);
    $n = max($n, 2);
    $x = fn($i, $len) => $L + (($i + ($n - $len)) / ($n - 1)) * ($W - $L - $R);
    $y = fn($v) => $T + (1 - $v) * ($H - $T - $B);
    $o = '<svg class="chart" viewBox="0 0 ' . $W . ' ' . $H . '" width="100%" role="img" aria-label="Novelty score per investigation">';
    $o .= '<g class="grid">';
    foreach ([0, .25, .5, .75, 1] as $t) $o .= '<line x1="' . $L . '" x2="' . ($W - $R) . '" y1="' . $y($t) . '" y2="' . $y($t) . '"/><text x="' . ($L - 8) . '" y="' . ($y($t) + 4) . '" text-anchor="end">' . number_format($t, 2) . '</text>';
    $o .= '</g>';
    $o .= '<rect x="' . $L . '" y="' . $y(0.3) . '" width="' . ($W - $L - $R) . '" height="' . ($y(0.1) - $y(0.3)) . '" fill="rgba(237,237,237,0.04)"/>';
    $o .= '<text x="' . ($L + 8) . '" y="' . ($y(0.3) + 14) . '">Accepted baseline</text>';
    $o .= '<line x1="' . $L . '" x2="' . ($W - $R) . '" y1="' . $y(NOVEL_AT) . '" y2="' . $y(NOVEL_AT) . '" stroke="var(--neg)" stroke-opacity=".6" stroke-dasharray="4 4"/>';
    $o .= '<text x="' . ($L + 8) . '" y="' . ($y(NOVEL_AT) - 6) . '" style="fill:var(--neg)">Novel at ' . NOVEL_AT . '</text>';
    for ($i = 0; $i < $n; $i++) $o .= '<text x="' . $x($i, $n) . '" y="' . ($H - 10) . '" text-anchor="middle">' . ($i === $n - 1 ? 'latest' : '−' . ($n - 1 - $i)) . '</text>';
    uksort($series, fn($a, $b) => ($a === $focus) <=> ($b === $focus));
    foreach ($series as $e => $pts) {
        $on = $e === $focus;
        $len = count($pts);
        $coords = [];
        foreach ($pts as $i => $p) $coords[] = [round($x($i, $len), 1), round($y((float) $p['score']), 1)];
        $d = 'M' . implode(' L', array_map(fn($c) => $c[0] . ',' . $c[1], $coords));
        $o .= '<path d="' . $d . '" fill="none" stroke="' . ($on ? 'var(--accent)' : '#5d5d63') . '" stroke-width="' . ($on ? 2 : 1.5) . '" stroke-linejoin="round"/>';
        if ($on) foreach ($coords as $i => $c) $o .= '<circle cx="' . $c[0] . '" cy="' . $c[1] . '" r="3" fill="var(--card)" stroke="var(--accent)" stroke-width="1.5"><title>' . h($pts[$i]['code'] . ': ' . $pts[$i]['score']) . '</title></circle>';
        $last = end($coords);
        $o .= '<text x="' . ($last[0] + 8) . '" y="' . ($last[1] + 4) . '" style="fill:' . ($on ? 'var(--text)' : 'var(--text-3)') . '">' . h($e) . '</text>';
    }
    return $o . '</svg>';
}

page_start('Novelty trajectories', 'trajectories.php');
?>
<main class="page">
  <div class="page-head">
    <div>
      <h1>Behavioral novelty trajectories</h1>
      <p>Novelty is tracked across successive investigations of the same host or account, so behavior that drifts slowly away from the accepted baseline is caught before any single event looks alarming.</p>
    </div>
  </div>
  <div class="grid-main">
    <section class="card">
      <header class="card-head">
        <h2>Novelty score per investigation</h2>
        <div class="tabs" style="margin-left:auto">
          <?php foreach (array_slice($latest, 0, 5) as $l): ?><a class="<?= $focus === $l['entity'] ? 'on' : '' ?>" href="?e=<?= urlencode($l['entity']) ?>"><span class="mono small"><?= h($l['entity']) ?></span></a><?php endforeach; ?>
        </div>
      </header>
      <div style="padding:16px 20px 20px"><?= $series ? traj_svg(array_intersect_key($series, array_flip(array_slice(array_column($latest, 'entity'), 0, 5))), $focus) : '<div class="empty">No history yet</div>' ?></div>
    </section>
    <section class="card">
      <header class="card-head"><h2>Latest score by entity</h2><span class="meta">vs previous case</span></header>
      <div class="card-body barlist">
        <?php foreach ($latest as $l): ?>
          <div class="row">
            <a class="mono" href="?e=<?= urlencode($l['entity']) ?>"><?= h($l['entity']) ?></a>
            <span class="mono num small"><?= number_format($l['score'], 2) ?></span>
            <div class="track"><div class="fill <?= $l['score'] >= NOVEL_AT ? 'neg' : ($l['entity'] === $focus ? 'hl' : '') ?>" style="width:<?= $l['score'] * 100 ?>%"></div></div>
            <span class="small muted" style="grid-column:1/-1"><?= $l['change'] === null ? 'first case' : (($l['change'] >= 0 ? '+' : '−') . number_format(abs($l['change']), 2) . ' vs previous case') ?> · <?= $l['n'] ?> cases</span>
          </div>
        <?php endforeach; ?>
      </div>
    </section>
  </div>
  <section class="card">
    <header class="card-head"><h2>How the score moves</h2></header>
    <div class="card-body grid-2" style="gap:24px">
      <p class="sec">Each finished investigation adds a point for its main host or account. The score rises with indicators that have no match in threat intelligence or memory, and falls when retrieval finds the behavior in validated or rejected experience.</p>
      <p class="sec">A steady climb across several cases is the warning sign. In the sample data, FIN-WS-114 stays inside the baseline for several cases and then rises step by step, until the side-loading investigation crosses the novelty line.</p>
    </div>
  </section>
</main>
<?php page_end(); ?>
