<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';

function menu_for($role) {
    $m = [
        'admin' => [
            ['dashboard.php', 'bi-grid-1x2', 'Dashboard'], ['teachers.php', 'bi-person-workspace', 'Teachers'],
            ['students.php', 'bi-mortarboard', 'Students'], ['academics.php', 'bi-journal-bookmark', 'Academics'],
            ['assign.php', 'bi-diagram-3', 'Assign subjects'], ['attendance.php', 'bi-calendar2-check', 'Attendance records'],
            ['reports.php', 'bi-bar-chart-line', 'Reports'], ['logs.php', 'bi-clock-history', 'Activity logs'],
            ['profile.php', 'bi-person-circle', 'My profile'],
        ],
        'teacher' => [
            ['dashboard.php', 'bi-grid-1x2', 'Dashboard'], ['manual.php', 'bi-ui-checks', 'Manual attendance'],
            ['qr.php', 'bi-qr-code', 'QR attendance'], ['records.php', 'bi-calendar2-check', 'Attendance records'],
            ['students.php', 'bi-people', 'Student lists'], ['reports.php', 'bi-bar-chart-line', 'Reports'],
            ['profile.php', 'bi-person-circle', 'My profile'],
        ],
        'student' => [
            ['dashboard.php', 'bi-grid-1x2', 'Dashboard'], ['scan.php', 'bi-qr-code-scan', 'Scan QR attendance'],
            ['attendance.php', 'bi-calendar2-check', 'My attendance'], ['profile.php', 'bi-person-circle', 'My profile'],
        ],
    ];
    return $m[$role];
}

function sams_greeting() {
    $h = (int)date('G');
    if ($h < 12) return 'Good morning';
    if ($h < 17) return 'Good afternoon';
    return 'Good evening';
}

function sams_theme_head_script() {
    return '<script>(function(){var t=localStorage.getItem("sams-theme");if(t!=="dark"&&t!=="light"){t=(window.matchMedia&&window.matchMedia("(prefers-color-scheme: dark)").matches)?"dark":"light";}document.documentElement.setAttribute("data-bs-theme",t);})();</script>';
}

function sams_brand_logo_html($maxWidth = '240px') {
    $w = e($maxWidth);
    return '<img src="' . url('assets/img/logo-light.svg') . '" alt="SAMS – Smart Attendance System" class="logo-for-light img-fluid" style="max-width:' . $w . '">'
         . '<img src="' . url('assets/img/logo-dark.svg') . '" alt="SAMS – Smart Attendance System" class="logo-for-dark img-fluid" style="max-width:' . $w . '">';
}

function page_start($title) {
    $u = current_user();
    auto_close_expired();
    $here = basename($_SERVER['SCRIPT_NAME']);
    $roleLabels = ['admin' => 'Administrator', 'teacher' => 'Faculty Portal', 'student' => 'Student Portal'];
    $roleLabel = isset($roleLabels[$u['role']]) ? $roleLabels[$u['role']] : ucfirst($u['role']);
    ?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> · <?= APP_NAME ?></title>
<link rel="icon" type="image/svg+xml" href="<?= url('assets/img/icon.svg') ?>">
<link rel="alternate icon" href="<?= url('assets/img/icon.png') ?>">
<?= sams_theme_head_script() ?>
<link href="<?= url('assets/vendor/bootstrap.min.css') ?>" rel="stylesheet">
<link href="<?= url('assets/vendor/bootstrap-icons.min.css') ?>" rel="stylesheet">
<link href="<?= url('assets/css/style.css') ?>" rel="stylesheet">
</head>
<body class="app-body" data-base="<?= e(BASE_URL) ?>" data-csrf="<?= e(csrf_token()) ?>">
<aside class="sidebar" id="sidebar">
  <a class="brand" href="<?= url(dashboard_for($u['role'])) ?>">
    <img src="<?= url('assets/img/icon.svg') ?>" alt="SAMS emblem">
    <span><b>SAMS<span class="brand-dot"></span></b><small>Smart Attendance System</small></span>
  </a>
  <div class="sidebar-role-pill"><span class="pulse-dot"></span><?= e($roleLabel) ?></div>
  <nav class="nav flex-column">
    <?php foreach (menu_for($u['role']) as $__m): $file = $__m[0]; $icon = $__m[1]; $label = $__m[2]; ?>
      <a class="nav-link <?= $here === $file ? 'active' : '' ?>" href="<?= url($u['role'] . '/' . $file) ?>"><i class="bi <?= $icon ?>"></i><span><?= e($label) ?></span></a>
    <?php endforeach; ?>
  </nav>
  <div class="sidebar-foot">
    <span><i>“<?= e(TAGLINE) ?>”</i></span>
    <span class="opacity-75">v2.0</span>
  </div>
</aside>
<div class="sidebar-backdrop" id="backdrop"></div>
<main class="main">
  <header class="topbar">
    <button class="btn btn-sm btn-soft d-lg-none" id="menuBtn" aria-label="Menu"><i class="bi bi-list fs-5"></i></button>
    <div class="page-title-wrap">
      <h1 class="page-title"><?= e($title) ?></h1>
      <div class="page-subtitle d-none d-md-block"><?= e(date('l, d M Y')) ?> · <?= e($roleLabel) ?></div>
    </div>
    <div class="ms-auto d-flex align-items-center gap-2">
      <button type="button" class="theme-toggle-btn" id="themeBtn" title="Toggle dark mode"><i class="bi bi-moon-stars-fill"></i><span class="d-none d-sm-inline">Dark</span></button>
      <div class="dropdown">
        <button class="user-pill-btn dropdown-toggle" data-bs-toggle="dropdown" type="button">
          <span class="avatar"><?= e(strtoupper(mb_substr($u['name'], 0, 1))) ?></span>
          <span class="d-none d-sm-inline"><?= e($u['name']) ?></span>
        </button>
        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
          <li><span class="dropdown-item-text small text-body-secondary text-capitalize"><?= e($u['role']) ?> · <?= e($u['username']) ?></span></li>
          <li><a class="dropdown-item" href="<?= url($u['role'] . '/profile.php') ?>"><i class="bi bi-person me-2"></i>My profile</a></li>
          <li><a class="dropdown-item" href="<?= url('change_password.php') ?>"><i class="bi bi-key me-2"></i>Change password</a></li>
          <li><hr class="dropdown-divider"></li>
          <li><a class="dropdown-item text-danger" href="<?= url('logout.php') ?>"><i class="bi bi-box-arrow-right me-2"></i>Sign out</a></li>
        </ul>
      </div>
    </div>
  </header>
  <section class="content">
    <?php render_flash();
}

function page_end($extra_js = '') { ?>
  </section>
</main>
<div class="modal fade" id="confirmModal" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><div class="modal-content">
  <div class="modal-header"><h5 class="modal-title">Please confirm</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body" id="confirmText"></div>
  <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button type="button" class="btn btn-primary" id="confirmOk">Yes, continue</button></div>
</div></div></div>
<script src="<?= url('assets/vendor/bootstrap.bundle.min.js') ?>"></script>
<script src="<?= url('assets/vendor/chart.umd.js') ?>"></script>
<script src="<?= url('assets/js/app.js') ?>"></script>
<?= $extra_js ?>
</body></html>
<?php }

/** Small helper: coloured percentage badge */
function pct_badge($p, $total) {
    return '<span class="badge text-bg-' . pct_class($p, $total) . '">' . ($total ? $p . '%' : '–') . '</span>';
}
function progress_bar($p, $total) {
    $c = pct_class($p, $total);
    return '<div class="progress" style="height:8px"><div class="progress-bar bg-' . $c . '" style="width:' . min(100, $p) . '%"></div></div>';
}
