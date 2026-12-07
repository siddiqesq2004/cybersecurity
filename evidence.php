<?php
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/fusion.php';
require_login();

$cases = q('SELECT id, code, title, entity FROM investigations ORDER BY id DESC')->fetchAll();
$id = (int) ($_GET['id'] ?? ($cases[0]['id'] ?? 0));
$inv = $id ? q('SELECT * FROM investigations WHERE id = ?', [$id])->fetch() : null;
$ev = $inv ? load_evidence($id) : [];
$src = $_GET['source'] ?? 'All';
$shown = array_values(array_filter($ev, fn($e) => $src === 'All' || $e['source'] === $src));
$sel = $_GET['ev'] ?? ($ev[0]['ev_code'] ?? null);
$cur = null;
foreach ($ev as $e) if ($e['ev_code'] === $sel) $cur = $e;
$sources = array_unique(array_column($ev, 'source'));
$tagged = count(array_filter($ev, fn($e) => $e['tags']));
$links = array_sum(array_map(fn($e) => count($e['linked']), $ev));
$span = $ev ? strtotime(end($ev)['ts']) - strtotime($ev[0]['ts']) : 0;

page_start('Evidence fusion', 'evidence.php');
?>
<main class="page">
  <div class="page-head">
    <div>
      <h1>Evidence fusion</h1>
      <p>Network, endpoint, authentication, process and threat intelligence records are normalized, put in time order and linked into behavioral chains before any agent reasons over them.</p>
    </div>
    <?php if ($cases): ?>
    <form class="actions" method="get">
      <select class="input" name="id" onchange="this.form.submit()" style="width:320px">
        <?php foreach ($cases as $c): ?><option value="<?= (int) $c['id'] ?>" <?= (int) $c['id'] === $id ? 'selected' : '' ?>><?= h($c['code'] . ' · ' . $c['title']) ?></option><?php endforeach; ?>
      </select>
    </form>
    <?php endif; ?>
  </div>

  <?php if (!$inv): ?>
    <section class="card"><div class="empty"><p>No evidence yet. Start an investigation to fuse a dataset.</p><a class="btn primary" href="new.php"><?= icon('plus') ?>New investigation</a></div></section>
  <?php else: ?>
  <section class="card" style="margin-bottom:16px">
    <div style="display:grid;grid-template-columns:repeat(4,minmax(0,1fr))">
      <?php foreach ([
        ['Normalization', count($ev), 'events mapped to one schema from ' . count($sources) . ' sources'],
        ['Contextualization', $tagged, 'events tagged with behavioral indicators'],
        ['Temporal alignment', human_span_s($span), 'from first to last event, sorted by time'],
        ['Behavioral linking', $links, 'links by host, user and timing'],
      ] as $k => [$label, $v, $d]): ?>
        <div style="padding:16px 20px;<?= $k < 3 ? 'border-right:1px solid var(--line)' : '' ?>">
          <div class="small muted"><span class="mono"><?= sprintf('%02d', $k + 1) ?></span> <?= $label ?></div>
          <div style="font-size:20px;font-weight:500;margin-top:8px" class="num"><?= h($v) ?></div>
          <div class="small muted" style="margin-top:4px"><?= h($d) ?></div>
        </div>
      <?php endforeach; ?>
    </div>
  </section>

  <div class="tabs" style="margin-bottom:16px">
    <?php foreach (array_merge(['All'], $sources) as $s): ?>
      <a class="<?= $src === $s ? 'on' : '' ?>" href="?id=<?= $id ?>&source=<?= urlencode($s) ?>"><?= h($s) ?></a>
    <?php endforeach; ?>
  </div>

  <div class="grid-main">
    <section class="card">
      <header class="card-head"><h2>Fused timeline</h2><span class="meta"><?= h($inv['code']) ?> · <a href="investigation.php?id=<?= $id ?>">open investigation</a></span></header>
      <table class="table">
        <thead><tr><th>Time</th><th>Exhibit</th><th>Source</th><th>Observation</th><th class="r">Links</th></tr></thead>
        <tbody>
        <?php foreach ($shown as $e): ?>
          <tr class="link <?= $e['ev_code'] === $sel ? 'sel' : '' ?>" onclick="location='?id=<?= $id ?>&source=<?= urlencode($src) ?>&ev=<?= h($e['ev_code']) ?>'">
            <td class="mono"><?= h(substr($e['ts'], 11)) ?></td>
            <td><span class="ev"><?= h($e['ev_code']) ?></span></td>
            <td><?= h($e['source']) ?></td>
            <td class="primary"><?= h($e['event']) ?></td>
            <td class="r mono num"><?= count($e['linked']) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </section>

    <?php if ($cur): ?>
    <section class="card">
      <header class="card-head"><h2 class="mono"><?= h($cur['ev_code']) ?></h2><span class="meta"><?= h($cur['source']) ?></span></header>
      <div class="card-body stack">
        <p style="font-size:15px;line-height:22px"><?= h($cur['event']) ?></p>
        <p class="mono sec small" style="line-height:18px"><?= h($cur['detail']) ?></p>
        <div>
          <div class="small muted">Behaviorally linked to</div>
          <div class="refs"><?php foreach ($cur['linked'] as $l): ?><a class="ev" href="?id=<?= $id ?>&ev=<?= h($l) ?>"><?= h($l) ?></a><?php endforeach; ?><?= $cur['linked'] ? '' : '<span class="small muted">No linked events</span>' ?></div>
        </div>
        <div>
          <div class="small muted" style="margin-bottom:8px">Indicators detected</div>
          <div class="refs" style="margin-top:0"><?php foreach ($cur['tags'] as $t): ?><span class="tag"><?= h(INDICATORS[$t][2] ?? $t) ?></span><?php endforeach; ?><?= $cur['tags'] ? '' : '<span class="small muted">None</span>' ?></div>
        </div>
        <dl class="kv">
          <dt>timestamp</dt><dd class="mono"><?= h($cur['ts']) ?></dd>
          <dt>host</dt><dd class="mono"><?= h($cur['host']) ?></dd>
          <dt>user</dt><dd class="mono"><?= h($cur['user_name']) ?></dd>
          <dt>source</dt><dd class="mono"><?= h(strtolower(str_replace(' ', '_', $cur['source']))) ?></dd>
        </dl>
      </div>
    </section>
    <?php endif; ?>
  </div>
  <?php endif; ?>
</main>
<?php
function human_span_s(int $s): string { return $s < 60 ? "$s s" : ($s < 3600 ? round($s / 60) . ' min' : round($s / 3600, 1) . ' h'); }
page_end();
