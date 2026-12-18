<?php
require_once __DIR__ . '/includes/layout.php';
$u = require_role('*');
$forced = !empty($_SESSION['must_change']);
$err = '';
if (is_post()) {
    csrf_check();
    $cur = (isset($_POST['current']) ? $_POST['current'] : ''); $new = (isset($_POST['new']) ? $_POST['new'] : ''); $conf = (isset($_POST['confirm']) ? $_POST['confirm'] : '');
    $hash = q_val("SELECT password_hash FROM users WHERE id=?", [$u['id']]);
    if ($cur === '' || $cur !== $hash) $err = 'Your current password is incorrect.';
    elseif ($new !== $conf) $err = 'The new passwords do not match.';
    elseif ($new === $cur) $err = 'Choose a password different from the current one.';
    elseif ($e1 = password_error($new)) $err = $e1;
    else {
        q("UPDATE users SET password_hash=?, must_change_password=0 WHERE id=?", [$new, $u['id']]);
        $_SESSION['must_change'] = 0;
        log_activity('password_changed', 'User changed own password');
        flash('success', 'Password updated.');
        redirect(dashboard_for($u['role']));
    }
}
?><!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Change password · SAMS</title>
<link rel="icon" type="image/svg+xml" href="<?= url('assets/img/icon.svg') ?>">
<link rel="alternate icon" href="<?= url('assets/img/icon.png') ?>">
<?= sams_theme_head_script() ?>
<link href="<?= url('assets/vendor/bootstrap.min.css') ?>" rel="stylesheet">
<link href="<?= url('assets/vendor/bootstrap-icons.min.css') ?>" rel="stylesheet">
<link href="<?= url('assets/css/style.css') ?>" rel="stylesheet"></head>
<body class="app-body">
<button type="button" id="themeBtn" class="theme-toggle-btn" style="position:fixed;top:16px;right:16px;z-index:20" title="Light / dark mode"><i class="bi bi-moon-stars-fill"></i><span class="d-none d-sm-inline">Dark</span></button>
<div class="auth-center-wrap">
  <div class="auth-card anim-up">
    <div class="text-center mb-3"><?= sams_brand_logo_html('220px') ?></div>
    <h4 class="fw-bold mb-1">Change your password</h4>
    <p class="text-body-secondary small mb-3">Signed in as <b><?= e($u['username']) ?></b></p>
    <?php if ($forced): ?><div class="alert alert-info py-2 small"><i class="bi bi-shield-exclamation me-1"></i>For your security, set a new password before continuing.</div><?php endif; ?>
    <?php if ($err): ?><div class="alert alert-danger py-2 small"><?= e($err) ?></div><?php endif; ?>
    <form method="post"><?= csrf_field() ?>
      <div class="mb-3">
        <label class="form-label small fw-semibold" for="pwCur">Current (temporary) password</label>
        <div class="input-group">
          <input type="password" id="pwCur" name="current" class="form-control" required>
          <button class="btn btn-outline-secondary" type="button" data-toggle-pw="#pwCur" aria-label="Show current password"><i class="bi bi-eye"></i></button>
        </div>
      </div>
      <div class="mb-3">
        <label class="form-label small fw-semibold" for="pwNew">New password</label>
        <div class="input-group">
          <input type="password" id="pwNew" name="new" class="form-control" required minlength="8">
          <button class="btn btn-outline-secondary" type="button" data-toggle-pw="#pwNew" aria-label="Show new password"><i class="bi bi-eye"></i></button>
        </div>
        <div class="d-flex flex-wrap gap-2 mt-2 small" id="pwRules">
          <span class="badge text-bg-light border" data-rule="len"><i class="bi bi-circle me-1"></i>8+ chars</span>
          <span class="badge text-bg-light border" data-rule="case"><i class="bi bi-circle me-1"></i>Upper &amp; lower</span>
          <span class="badge text-bg-light border" data-rule="num"><i class="bi bi-circle me-1"></i>Number</span>
        </div>
      </div>
      <div class="mb-4">
        <label class="form-label small fw-semibold" for="pwConf">Confirm new password</label>
        <div class="input-group">
          <input type="password" id="pwConf" name="confirm" class="form-control" required>
          <button class="btn btn-outline-secondary" type="button" data-toggle-pw="#pwConf" aria-label="Show confirm password"><i class="bi bi-eye"></i></button>
        </div>
        <div class="small mt-1 d-none" id="pwMatch"></div>
      </div>
      <button class="btn btn-primary btn-lg w-100"><i class="bi bi-check2-circle me-1"></i>Save new password</button>
    </form>
    <div class="d-flex justify-content-between mt-3 small">
      <?php if (!$forced): ?><a class="text-decoration-none" href="<?= url(dashboard_for($u['role'])) ?>"><i class="bi bi-arrow-left me-1"></i>Cancel</a><?php else: ?><span></span><?php endif; ?>
      <a class="text-danger text-decoration-none" href="<?= url('logout.php') ?>">Sign out</a>
    </div>
  </div>
</div>
<script src="<?= url('assets/vendor/bootstrap.bundle.min.js') ?>"></script>
<script src="<?= url('assets/js/app.js') ?>"></script>
<script>
(function(){
  const n = document.getElementById('pwNew'), c = document.getElementById('pwConf'), m = document.getElementById('pwMatch');
  const setBadge = (sel, ok) => {
    const el = document.querySelector('[data-rule="' + sel + '"]');
    if (!el) return;
    el.className = 'badge ' + (ok ? 'text-bg-success' : 'text-bg-light border');
    el.querySelector('i').className = 'bi ' + (ok ? 'bi-check-circle-fill' : 'bi-circle') + ' me-1';
  };
  const check = () => {
    const v = n.value;
    setBadge('len', v.length >= 8);
    setBadge('case', /[A-Z]/.test(v) && /[a-z]/.test(v));
    setBadge('num', /\d/.test(v));
    if (c.value) {
      m.classList.remove('d-none');
      const eq = c.value === v;
      m.className = 'small mt-1 ' + (eq ? 'text-success' : 'text-danger');
      m.innerHTML = eq ? '<i class="bi bi-check-lg me-1"></i>Passwords match' : '<i class="bi bi-x-lg me-1"></i>Passwords do not match';
    } else { m.classList.add('d-none'); }
  };
  n.addEventListener('input', check);
  c.addEventListener('input', check);
})();
</script>
</body></html>
