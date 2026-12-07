<?php
// Shared page layout, helpers and icons.
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/llm.php';

function h($s): string { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }

function require_login(): void {
    if (empty($_SESSION['user'])) { header('Location: index.php'); exit; }
}

const ICONS = [
    'grid' => '<rect width="7" height="7" x="3" y="3" rx="1"/><rect width="7" height="7" x="14" y="3" rx="1"/><rect width="7" height="7" x="14" y="14" rx="1"/><rect width="7" height="7" x="3" y="14" rx="1"/>',
    'plus' => '<path d="M5 12h14"/><path d="M12 5v14"/>',
    'list' => '<path d="M3 12h.01"/><path d="M3 18h.01"/><path d="M3 6h.01"/><path d="M8 12h13"/><path d="M8 18h13"/><path d="M8 6h13"/>',
    'evidence' => '<circle cx="12" cy="4.5" r="2.5"/><path d="m10.2 6.3-3.9 3.9"/><circle cx="4.5" cy="12" r="2.5"/><path d="M7 12h10"/><circle cx="19.5" cy="12" r="2.5"/><path d="m13.8 17.7 3.9-3.9"/><circle cx="12" cy="19.5" r="2.5"/>',
    'archive' => '<rect width="20" height="5" x="2" y="3" rx="1"/><path d="M4 8v11a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8"/><path d="M10 12h4"/>',
    'trend' => '<polyline points="22 7 13.5 15.5 8.5 10.5 2 17"/><polyline points="16 7 22 7 22 13"/>',
    'compare' => '<circle cx="18" cy="18" r="3"/><circle cx="6" cy="6" r="3"/><path d="M13 6h3a2 2 0 0 1 2 2v7"/><path d="M11 18H8a2 2 0 0 1-2-2V9"/>',
    'book' => '<path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>',
    'shield' => '<path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/>',
    'server' => '<rect width="20" height="8" x="2" y="2" rx="2"/><rect width="20" height="8" x="2" y="14" rx="2"/><path d="M6 6h.01"/><path d="M6 18h.01"/>',
    'radar' => '<path d="M19.07 4.93A10 10 0 0 0 6.99 3.34"/><path d="M4 6h.01"/><path d="M2.29 9.62A10 10 0 1 0 21.31 8.35"/><path d="M16.24 7.76A6 6 0 1 0 8.23 16.67"/><path d="M12 18h.01"/><path d="M17.99 11.66A6 6 0 0 1 15.77 16.67"/><circle cx="12" cy="12" r="2"/><path d="m13.41 10.59 5.66-5.66"/>',
    'play' => '<polygon points="6 3 20 12 6 21 6 3"/>',
    'reset' => '<path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/>',
    'upload' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" x2="12" y1="3" y2="15"/>',
    'check' => '<path d="M20 6 9 17l-5-5"/>',
    'x' => '<path d="M18 6 6 18"/><path d="m6 6 12 12"/>',
    'arrow' => '<path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>',
    'corner' => '<polyline points="15 10 20 15 15 20"/><path d="M4 4v7a4 4 0 0 0 4 4h12"/>',
    'image' => '<rect width="18" height="18" x="3" y="3" rx="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.09-3.09a2 2 0 0 0-2.82 0L6 21"/>',
    'file' => '<path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="M16 13H8"/><path d="M16 17H8"/>',
    'mail' => '<rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>',
];

function icon(string $name, int $size = 16): string {
    return '<svg class="icon" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" aria-hidden="true">' . (ICONS[$name] ?? '') . '</svg>';
}

const VERDICT_LABEL = ['novel' => 'Novel behavior', 'known' => 'Known technique', 'rejected' => 'Rejected', 'uncertain' => 'Uncertain'];

function status_html(?string $verdict, string $status = 'done'): string {
    if (!$verdict) {
        $label = $status === 'running' ? 'In progress' : 'Not started';
        return '<span class="status"><span class="dot running"></span>' . $label . '</span>';
    }
    return '<span class="status"><span class="dot ' . h($verdict) . '"></span>' . h(VERDICT_LABEL[$verdict]) . '</span>';
}

function ev_chip(string $code): string {
    return '<button type="button" class="ev" data-ev="' . h($code) . '">' . h($code) . '</button>';
}

function ago(string $ts): string {
    $d = time() - strtotime($ts);
    if ($d < 60) return 'just now';
    if ($d < 3600) return floor($d / 60) . ' min ago';
    if ($d < 86400) return floor($d / 3600) . ' h ago';
    return floor($d / 86400) . ' d ago';
}

function page_start(string $title, string $active, array $crumbs = []): void {
    require_login();
    $counts = [
        'inv' => (int) q("SELECT COUNT(*) FROM investigations")->fetchColumn(),
        'mem' => (int) q("SELECT COUNT(*) FROM memory")->fetchColumn(),
        'unc' => (int) q("SELECT COUNT(*) FROM investigations WHERE verdict = 'uncertain' AND resolved_note IS NULL")->fetchColumn(),
    ];
    $llmOn = llm_ready();
    $nav = [
        'Hunt' => [
            ['dashboard.php', 'grid', 'Overview', null],
            ['new.php', 'plus', 'New investigation', null],
            ['investigations.php', 'list', 'Investigations', $counts['inv']],
            ['evidence.php', 'evidence', 'Evidence fusion', null],
        ],
        'Learning' => [
            ['memory.php', 'archive', 'Investigation memory', $counts['mem']],
            ['trajectories.php', 'trend', 'Novelty trajectories', null],
            ['contradictions.php', 'compare', 'Contradictions', $counts['unc'] ?: null],
            ['knowledge.php', 'book', 'Knowledge base', null],
        ],
        'Privacy' => [
            ['privacy.php', 'shield', 'Privacy scanner', null],
        ],
        'System' => [
            ['system.php', 'server', 'System status', null],
        ],
    ];
    ?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($title) ?> · <?= APP_NAME ?></title>
<link rel="icon" href="assets/favicon.svg" type="image/svg+xml">
<link rel="stylesheet" href="assets/css/app.css">
</head>
<body>
<div class="shell">
  <aside class="sidebar">
    <a class="brand" href="dashboard.php"><span class="brand-mark"><?= icon('radar', 14) ?></span><span class="brand-name"><?= APP_NAME ?></span></a>
    <p class="brand-sub">Multi-agent retrieval-augmented threat hunting for zero-day detection</p>
    <?php foreach ($nav as $group => $items): ?>
      <div class="nav-label"><?= h($group) ?></div>
      <nav class="nav">
        <?php foreach ($items as [$href, $ic, $label, $count]): ?>
          <a href="<?= $href ?>" class="<?= $active === $href ? 'active' : '' ?>"><?= icon($ic) ?><?= h($label) ?><?php if ($count !== null): ?><span class="count"><?= (int) $count ?></span><?php endif; ?></a>
        <?php endforeach; ?>
      </nav>
    <?php endforeach; ?>
    <div class="sidebar-foot">
      <b>Detect → investigate → learn → refine</b><br>Every outcome makes the next hunt better
    </div>
  </aside>
  <div class="main">
    <header class="topbar">
      <nav class="crumbs"><?php if ($crumbs): foreach ($crumbs as $i => [$label, $href]): ?><?= $i ? '<span>/</span>' : '' ?><?= $href ? '<a href="' . h($href) . '">' . h($label) . '</a>' : '<b>' . h($label) . '</b>' ?><?php endforeach; else: ?><b><?= h($title) ?></b><?php endif; ?></nav>
      <div class="spacer"></div>
      <a class="mode" href="system.php" title="LLM engine"><span class="dot <?= $llmOn ? 'ok' : 'medium' ?>"></span><?= h($llmOn ? LLM_MODEL . ' · Ollama' : 'Built-in reasoner') ?></a>
      <span class="user-chip"><?= h($_SESSION['user']['full_name']) ?> <a href="logout.php">Sign out</a></span>
    </header>
<?php
}

function page_end(array $scripts = []): void {
    ?>
  </div>
</div>
<script src="assets/js/app.js"></script>
<?php foreach ($scripts as $s): ?><script src="<?= h($s) ?>"></script><?php endforeach; ?>
</body>
</html>
<?php
}
