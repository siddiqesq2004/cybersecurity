<?php
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/cases.php';
require_login();

$samples = sample_datasets();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!empty($_POST['sample'])) {
        $pick = array_values(array_filter($samples, fn($s) => $s['file'] === $_POST['sample']))[0] ?? null;
        if ($pick) {
            [$id, $errors] = create_investigation_from_csv(__DIR__ . '/data/samples/' . $pick['file'], $pick['file'], $pick['title']);
            if ($id) { header("Location: investigation.php?id=$id&autorun=1"); exit; }
        }
    } elseif (!empty($_FILES['csv']['tmp_name']) && is_uploaded_file($_FILES['csv']['tmp_name'])) {
        $name = basename($_FILES['csv']['name']);
        if (!preg_match('/\.csv$/i', $name)) {
            $errors[] = 'Please upload a .csv file';
        } elseif ($_FILES['csv']['size'] > 2 * 1024 * 1024) {
            $errors[] = 'File is larger than 2 MB';
        } else {
            $title = trim($_POST['title'] ?? '') ?: null;
            [$id, $errors] = create_investigation_from_csv($_FILES['csv']['tmp_name'], $name, $title);
            if ($id) { header("Location: investigation.php?id=$id&autorun=1"); exit; }
        }
    } else {
        $errors[] = 'Choose a sample dataset or upload a CSV file';
    }
}

page_start('New investigation', 'new.php');
?>
<main class="page">
  <div class="page-head">
    <div>
      <h1>New investigation</h1>
      <p>Pick a sample evidence set or upload your own log file. Evidence is fused into one timeline, then the agents investigate it step by step.</p>
    </div>
  </div>
  <?php foreach ($errors as $e): ?><div class="notice err" style="margin-bottom:16px"><?= h($e) ?></div><?php endforeach; ?>

  <h2 style="font-size:14px;font-weight:500;margin-bottom:12px">Sample evidence sets</h2>
  <div class="samples" style="margin-bottom:32px">
    <?php foreach ($samples as $i => $s): ?>
      <form method="post" class="card sample">
        <span class="num-badge">Sample <?= sprintf('%02d', $i + 1) ?> · <?= h($s['entity']) ?></span>
        <h3><?= h($s['title']) ?></h3>
        <p><?= h($s['story']) ?></p>
        <span class="expect">Expected: <?= h($s['expect']) ?></span>
        <input type="hidden" name="sample" value="<?= h($s['file']) ?>">
        <div style="display:flex;gap:8px;margin-top:8px">
          <button class="btn primary small" type="submit"><?= icon('play', 14) ?>Investigate</button>
          <a class="btn small" href="data/samples/<?= h($s['file']) ?>" download>CSV</a>
        </div>
      </form>
    <?php endforeach; ?>
  </div>

  <div class="grid-2">
    <form method="post" enctype="multipart/form-data" class="card">
      <header class="card-head"><h2>Upload evidence</h2><span class="meta">CSV · up to 200 events</span></header>
      <div class="card-body stack">
        <div class="field"><label for="title">Investigation title (optional)</label><input class="input" id="title" name="title" placeholder="For example: Suspicious logons on HR server"></div>
        <label class="drop" data-drop>
          <?= icon('upload', 20) ?>
          <b data-drop-label>Choose a CSV file or drop it here</b>
          <span class="small">Network, endpoint, authentication, process or threat intel events</span>
          <input type="file" name="csv" accept=".csv,text/csv" required>
        </label>
        <button class="btn primary" type="submit"><?= icon('play', 14) ?>Fuse evidence and investigate</button>
      </div>
    </form>

    <section class="card">
      <header class="card-head"><h2>CSV format</h2></header>
      <div class="card-body stack">
        <p class="sec">One row per event with these six columns. Rows can be in any order; fusion sorts and links them.</p>
        <div class="redacted">timestamp,source,host,user,event,detail
2026-12-07 04:12:09,endpoint,FIN-WS-114,SYSTEM,Unsigned module loaded,"Path C:\ProgramData\..."</div>
        <dl class="kv">
          <dt>source</dt><dd>network, endpoint, auth, process or threat_intel</dd>
          <dt>timestamp</dt><dd>Any date format PHP can read, for example 2026-12-07 04:12:09</dd>
          <dt>Real datasets</dt><dd>Export rows from CICIDS2017, UNSW-NB15 or the LANL cyber events data into these columns</dd>
        </dl>
      </div>
    </section>
  </div>
</main>
<?php page_end(); ?>
