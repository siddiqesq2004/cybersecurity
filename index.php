<?php
require_once __DIR__ . '/includes/layout.php';

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $u = q('SELECT * FROM users WHERE username = ?', [trim($_POST['username'] ?? '')])->fetch();
    if ($u && password_verify($_POST['password'] ?? '', $u['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user'] = ['id' => $u['id'], 'username' => $u['username'], 'full_name' => $u['full_name']];
        header('Location: dashboard.php');
        exit;
    }
    $error = 'Wrong username or password';
} else {
    db(); // first visit creates the database
}
if (!empty($_SESSION['user'])) { header('Location: dashboard.php'); exit; }
?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Sign in · <?= APP_NAME ?></title>
<link rel="icon" href="assets/favicon.svg" type="image/svg+xml">
<link rel="stylesheet" href="assets/css/app.css">
</head>
<body>
<main class="login">
  <section class="login-art">
    <div class="brand"><span class="brand-mark"><?= icon('radar', 14) ?></span><span class="brand-name"><?= APP_NAME ?></span></div>
    <div>
      <h1>Find the attacks no signature has seen yet</h1>
      <p>AI agents turn network, endpoint, login and process evidence into a hypothesis, argue against it, and remember every outcome so the next hunt starts smarter.</p>
      <div class="login-loop">
        <span class="s">Fuse evidence</span><span class="muted">→</span>
        <span class="s">Agents investigate</span><span class="muted">→</span>
        <span class="s">Challenge</span><span class="muted">→</span>
        <span class="s">Verdict</span><span class="muted">→</span>
        <span class="s">Learn</span>
      </div>
    </div>
    <p class="small muted">Multi-agent retrieval-augmented threat hunting framework for zero-day attack detection using large language models</p>
  </section>
  <section class="login-form">
    <form method="post" autocomplete="off">
      <div>
        <h2>Sign in</h2>
        <p class="sec" style="margin-top:8px">Security analyst console</p>
      </div>
      <?php if ($error): ?><div class="notice err"><?= h($error) ?></div><?php endif; ?>
      <div class="field"><label for="u">Username</label><input class="input" id="u" name="username" required autofocus></div>
      <div class="field"><label for="p">Password</label><input class="input" id="p" name="password" type="password" required></div>
      <button class="btn primary" type="submit" style="height:40px">Sign in</button>
      <p class="small muted">Demo account details are in the README</p>
    </form>
  </section>
</main>
</body>
</html>
