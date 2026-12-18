<?php
require_once __DIR__ . '/includes/auth.php';
remember_try();
if (current_user()) redirect(dashboard_for(current_user()['role']));

$error = '';
if (is_post()) {
    csrf_check();
    $now = time();
    if (((isset($_SESSION['lock_until']) ? $_SESSION['lock_until'] : 0)) > $now) {
        $error = 'Too many failed attempts. Please wait ' . ($_SESSION['lock_until'] - $now) . ' seconds.';
    } else {
        $role = (isset($_POST['role']) ? $_POST['role'] : '');
        $login = trim((isset($_POST['username']) ? $_POST['username'] : ''));
        $pass = (isset($_POST['password']) ? $_POST['password'] : '');
        $u = q_one("SELECT * FROM users WHERE username=? OR email=?", [$login, $login]);
        $ok = $u && in_array($role, ['admin', 'teacher', 'student'], true) && $pass !== '' && $pass === $u['password_hash'];   // plain-text password, strict comparison
        if ($ok && $u['role'] !== $role) { $ok = false; log_activity('login_failed', "Wrong role selected for $login", (int)$u['id']); }
        if ($ok && !$u['is_active']) { $ok = false; $error = 'This account is inactive. Please contact the administrator.'; }
        if ($ok) {
            unset($_SESSION['fails'], $_SESSION['lock_until']);
            login_user($u);
            if (!empty($_POST['remember'])) remember_issue((int)$u['id']);
            redirect($_SESSION['must_change'] ? 'change_password.php' : dashboard_for($u['role']));
        }
        $_SESSION['fails'] = ((isset($_SESSION['fails']) ? $_SESSION['fails'] : 0)) + 1;
        if ($_SESSION['fails'] >= 5) { $_SESSION['lock_until'] = $now + 60; $_SESSION['fails'] = 0; }
        if (!$error) $error = 'Invalid username, password or role. Check your details and try again.';
        if (!$u) log_activity('login_failed', "Unknown user $login", null);
    }
}
$sel = (isset($_POST['role']) ? $_POST['role'] : 'student');
?><!DOCTYPE html>
<html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Sign in · SAMS</title>
<link rel="icon" type="image/svg+xml" href="<?= url('assets/img/icon.svg') ?>">
<link rel="alternate icon" href="<?= url('assets/img/icon.png') ?>">
<script>(function(){var t=localStorage.getItem("sams-theme");if(t!=="dark"&&t!=="light"){t=(window.matchMedia&&window.matchMedia("(prefers-color-scheme: dark)").matches)?"dark":"light";}document.documentElement.setAttribute("data-bs-theme",t);})();</script>
<link href="<?= url('assets/vendor/bootstrap.min.css') ?>" rel="stylesheet">
<link href="<?= url('assets/vendor/bootstrap-icons.min.css') ?>" rel="stylesheet">
<link href="<?= url('assets/css/style.css') ?>" rel="stylesheet">
</head><body>
<button type="button" id="themeBtn" class="theme-toggle-btn" style="position:fixed;top:16px;right:16px;z-index:30" title="Light / dark mode"><i class="bi bi-moon-stars-fill"></i><span class="d-none d-sm-inline">Dark</span></button>
<div class="login-wrap">
  <div class="login-art">
    <div class="login-art-inner">
      <div class="login-brand-bar">
        <img src="<?= url('assets/img/logo-dark.svg') ?>" alt="SAMS – Smart Attendance System. Precision in Every Presence.">
      </div>

      <!-- Creative Interactive Live Session Preview Card -->
      <div class="preview-glass">
        <div class="d-flex align-items-center justify-content-between mb-3">
          <span class="live-pill"><span class="live-dot"></span>Live QR Attendance</span>
          <span class="small text-white-50"><i class="bi bi-shield-check text-info me-1"></i>SHA-256 Rotating</span>
        </div>
        <div class="d-flex align-items-center gap-3">
          <div class="preview-qr-mini" aria-hidden="true">
            <span></span><span class="dim"></span><span></span>
            <span class="dim"></span><span class="accent"></span><span class="dim"></span>
            <span></span><span class="dim"></span><span class="accent"></span>
            <div class="preview-scan-line"></div>
          </div>
          <div class="flex-grow-1">
            <div class="fw-bold text-white mb-1">Instant Classroom Verification</div>
            <div class="small text-white-50 mb-2">Codes auto-rotate every 30s to prevent proxy scans.</div>
            <div class="d-flex align-items-center gap-2">
              <div class="progress flex-grow-1" style="height:6px;background:rgba(255,255,255,.15);border:none"><div class="progress-bar" style="width:94%;background:linear-gradient(90deg,#6366f1,#2dd4bf)"></div></div>
              <span class="small fw-bold" style="color:#5eead4">94.2%</span>
            </div>
          </div>
        </div>
      </div>

      <div class="feature-pills">
        <div class="feature-pill">
          <span class="f-ico"><i class="bi bi-ui-checks"></i></span>
          <div><div class="fw-semibold text-white">One-Click Manual Roll Call</div><div class="small text-white-50">Audit-logged edits with mandatory change reasons</div></div>
        </div>
        <div class="feature-pill">
          <span class="f-ico"><i class="bi bi-qr-code-scan"></i></span>
          <div><div class="fw-semibold text-white">Phone Camera &amp; Upload Scan</div><div class="small text-white-50">Seamless attendance marking from any student device</div></div>
        </div>
        <div class="feature-pill">
          <span class="f-ico"><i class="bi bi-graph-up-arrow"></i></span>
          <div><div class="fw-semibold text-white">Smart 75% Threshold Alerts</div><div class="small text-white-50">Live subject insights, CSV exports &amp; printable PDFs</div></div>
        </div>
      </div>
    </div>
  </div>

  <div class="login-form">
    <div class="box anim-up">
      <div class="d-lg-none text-center mb-3">
        <img src="<?= url('assets/img/logo-light.svg') ?>" alt="SAMS" class="logo-for-light img-fluid" style="max-width:250px">
        <img src="<?= url('assets/img/logo-dark.svg') ?>" alt="SAMS" class="logo-for-dark img-fluid" style="max-width:250px">
      </div>
      <div class="mb-4">
        <span class="badge badge-soft-indigo rounded-pill px-3 py-1 mb-2">Campus Portal</span>
        <h2 class="fw-bold mb-1">Welcome back</h2>
        <p class="text-body-secondary mb-0 small">Select your role and sign in to continue to SAMS.</p>
      </div>
      <?php render_flash(); if ($error): ?><div class="alert alert-danger py-2 d-flex align-items-center gap-2"><i class="bi bi-exclamation-octagon-fill"></i><span><?= e($error) ?></span></div><?php endif; ?>
      <form method="post" autocomplete="off">
        <?= csrf_field() ?>
        <label class="form-label small fw-semibold text-body-secondary">Sign in as</label>
        <div class="role-pick mb-3">
          <?php foreach (['admin' => ['bi-shield-lock', 'Admin'], 'teacher' => ['bi-person-workspace', 'Teacher'], 'student' => ['bi-mortarboard', 'Student']] as $k => $__v): $ic = $__v[0]; $lb = $__v[1]; ?>
            <div><input type="radio" name="role" id="r_<?= $k ?>" value="<?= $k ?>" <?= $sel === $k ? 'checked' : '' ?>><label for="r_<?= $k ?>"><i class="bi <?= $ic ?>"></i><?= $lb ?></label></div>
          <?php endforeach; ?>
        </div>
        <div class="mb-3">
          <label class="form-label small fw-semibold" for="username">Username or email</label>
          <div class="input-group input-group-lg">
            <span class="input-group-text bg-transparent"><i class="bi bi-person text-body-secondary"></i></span>
            <input class="form-control" id="username" name="username" placeholder="e.g. admin, teacher01, bca5a01" required value="<?= e((isset($_POST['username']) ? $_POST['username'] : '')) ?>" autofocus>
          </div>
        </div>
        <div class="mb-3">
          <label class="form-label small fw-semibold" for="password">Password</label>
          <div class="input-group input-group-lg">
            <span class="input-group-text bg-transparent"><i class="bi bi-lock text-body-secondary"></i></span>
            <input class="form-control" type="password" id="password" name="password" placeholder="Enter your password" required>
            <button class="btn btn-outline-secondary" type="button" data-toggle-pw="#password" aria-label="Show or hide password"><i class="bi bi-eye"></i></button>
          </div>
        </div>
        <div class="d-flex justify-content-between align-items-center mb-4">
          <div class="form-check"><input class="form-check-input" type="checkbox" name="remember" id="remember"><label class="form-check-label small" for="remember">Keep me signed in</label></div>
          <a href="<?= url('forgot_password.php') ?>" class="small fw-semibold text-decoration-none">Forgot password?</a>
        </div>
        <button class="btn btn-primary btn-lg w-100" type="submit"><i class="bi bi-box-arrow-in-right me-2"></i>Sign in to dashboard</button>
      </form>
      <p class="text-center text-body-secondary small mt-4 mb-0">Accounts are provisioned by your college administrator.</p>
    </div>
  </div>
</div>
<script src="<?= url('assets/vendor/bootstrap.bundle.min.js') ?>"></script>
<script src="<?= url('assets/js/app.js') ?>"></script>
</body></html>
