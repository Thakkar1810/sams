<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
$done = false;
if (is_post()) {
    csrf_check();
    $login = post('username');
    $u = q_one("SELECT id FROM users WHERE username=? OR email=?", [$login, $login]);
    // Same message either way, so nobody can test which usernames exist.
    log_activity('password_reset_requested', "Reset requested for: $login", $u ? (int)$u['id'] : null);
    $done = true;
}
?><!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Forgot password · SAMS</title>
<link rel="icon" type="image/svg+xml" href="<?= url('assets/img/icon.svg') ?>">
<link rel="alternate icon" href="<?= url('assets/img/icon.png') ?>">
<script>(function(){var t=localStorage.getItem("sams-theme");if(t!=="dark"&&t!=="light"){t=(window.matchMedia&&window.matchMedia("(prefers-color-scheme: dark)").matches)?"dark":"light";}document.documentElement.setAttribute("data-bs-theme",t);})();</script>
<link href="<?= url('assets/vendor/bootstrap.min.css') ?>" rel="stylesheet">
<link href="<?= url('assets/vendor/bootstrap-icons.min.css') ?>" rel="stylesheet">
<link href="<?= url('assets/css/style.css') ?>" rel="stylesheet"></head>
<body class="app-body">
<button type="button" id="themeBtn" class="theme-toggle-btn" style="position:fixed;top:16px;right:16px;z-index:20" title="Light / dark mode"><i class="bi bi-moon-stars-fill"></i><span class="d-none d-sm-inline">Dark</span></button>
<div class="auth-center-wrap">
  <div class="auth-card anim-up">
    <div class="text-center mb-4">
      <img src="<?= url('assets/img/logo-light.svg') ?>" alt="SAMS" class="logo-for-light img-fluid" style="max-width:230px">
      <img src="<?= url('assets/img/logo-dark.svg') ?>" alt="SAMS" class="logo-for-dark img-fluid" style="max-width:230px">
    </div>
    <h4 class="fw-bold mb-1">Forgot your password?</h4>
    <?php if ($done): ?>
      <div class="alert alert-success mt-3 d-flex gap-2 align-items-start"><i class="bi bi-check-circle-fill mt-1"></i><div>Request recorded. If this account exists, the administrator will see it in the activity log and issue a new temporary password.</div></div>
    <?php else: ?>
      <p class="text-body-secondary small mb-3">Enter your username or email. For security, only an administrator can reset passwords in SAMS.</p>
      <form method="post"><?= csrf_field() ?>
        <div class="input-group input-group-lg mb-3">
          <span class="input-group-text bg-transparent"><i class="bi bi-person text-body-secondary"></i></span>
          <input class="form-control" name="username" placeholder="Username or email" required autofocus>
        </div>
        <button class="btn btn-primary btn-lg w-100"><i class="bi bi-send me-2"></i>Send reset request</button>
      </form>
    <?php endif; ?>
    <div class="text-center mt-4"><a class="small fw-semibold text-decoration-none" href="<?= url('index.php') ?>"><i class="bi bi-arrow-left me-1"></i>Back to sign in</a></div>
  </div>
</div>
<script src="<?= url('assets/vendor/bootstrap.bundle.min.js') ?>"></script>
<script src="<?= url('assets/js/app.js') ?>"></script></body></html>
