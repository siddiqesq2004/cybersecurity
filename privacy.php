<?php
require_once __DIR__ . '/includes/layout.php';
require_login();
$recent = q('SELECT * FROM pii_scans ORDER BY id DESC LIMIT 6')->fetchAll();
$sample = "Employee: John Doe\nEmail: john.doe@example.com\nPhone: +91 98765 43210\nSSN: 123-45-6789\nPAN: ABCDE1234F\nAadhaar: 2345 6789 0123\nAddress: 221 Baker Street\nIP Address: 192.168.1.45";

page_start('Privacy scanner', 'privacy.php');
?>
<main class="page">
  <div class="page-head">
    <div>
      <h1>Privacy scanner</h1>
      <p>Finds personal data (PII) in text and images, redacts it before it is stored or shared, and checks whether an email address appears in known breaches. Leaked personal data and exposed accounts feed the hunt as threat intelligence.</p>
    </div>
  </div>

  <div class="grid-2" style="margin-bottom:16px">
    <section class="card">
      <header class="card-head"><h2>Text scanner</h2><span class="meta">detect and redact</span></header>
      <div class="card-body stack">
        <textarea class="input" id="pii-text" placeholder="Paste text that may contain personal data"><?= h($sample) ?></textarea>
        <button class="btn primary" id="pii-text-btn" type="button">Scan and redact</button>
        <div id="pii-text-out"></div>
      </div>
    </section>

    <section class="card">
      <header class="card-head"><h2>Image scanner</h2><span class="meta">OCR · JPG, PNG</span></header>
      <div class="card-body stack">
        <label class="drop" data-drop>
          <?= icon('image', 20) ?>
          <b data-drop-label>Upload an image of a form or document</b>
          <span class="small">Text is read with OCR, then scanned for personal data</span>
          <input type="file" id="pii-img" accept="image/png,image/jpeg">
        </label>
        <button class="btn primary" id="pii-img-btn" type="button" disabled>Scan image</button>
        <div id="pii-img-out"></div>
      </div>
    </section>
  </div>

  <div class="grid-main">
    <section class="card">
      <header class="card-head"><h2>Breach monitor</h2><span class="meta">sample breach list</span></header>
      <div class="card-body stack">
        <form id="breach-form" style="display:flex;gap:8px">
          <input class="input" type="email" id="breach-email" placeholder="Email address" value="john.doe@example.com" required>
          <button class="btn primary" type="submit">Check exposure</button>
        </form>
        <div id="breach-out"></div>
      </div>
    </section>
    <section class="card">
      <header class="card-head"><h2>Recent scans</h2></header>
      <?php if (!$recent): ?><div class="empty">No scans yet</div><?php else: ?>
      <table class="table">
        <thead><tr><th>Type</th><th class="r">Found</th><th class="r">Risk</th><th class="r">When</th></tr></thead>
        <tbody><?php foreach ($recent as $r): ?><tr><td><?= $r['kind'] === 'image' ? h($r['file_name'] ?: 'Image') : 'Text' ?></td><td class="r mono num"><?= (int) $r['found_count'] ?></td><td class="r mono num"><?= number_format((float) $r['risk_score'], 1) ?></td><td class="r mono small"><?= ago($r['created_at']) ?></td></tr><?php endforeach; ?></tbody>
      </table>
      <?php endif; ?>
    </section>
  </div>
</main>
<?php page_end(['https://cdn.jsdelivr.net/npm/tesseract.js@5/dist/tesseract.min.js', 'assets/js/privacy.js']); ?>
