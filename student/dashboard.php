<?php
require_once __DIR__ . '/../includes/layout.php';
$me = require_role('student'); $sid = $me['pid'];
$subjects = student_subject_stats($sid); $o = student_overall($subjects);
$recent = q_all("SELECT a.status, a.method, a.marked_at, ses.class_date, ses.session_label, s.name AS subject FROM attendance a JOIN attendance_sessions ses ON ses.id=a.session_id AND ses.status='closed'
                 JOIN subjects s ON s.id=ses.subject_id WHERE a.student_id=? ORDER BY ses.class_date DESC, a.id DESC LIMIT 6", [$sid]);
$low = array_filter($subjects, 'sams_is_low');

$targetMsg = '';
if ($o['total'] > 0 && MIN_ATTENDANCE > 0 && MIN_ATTENDANCE < 100) {
    $r = MIN_ATTENDANCE / 100;
    if ($o['pct'] < MIN_ATTENDANCE) {
        $need = max(1, (int)ceil((($r * $o['total']) - $o['present']) / (1 - $r)));
        $targetMsg = 'Attend the next <b>' . $need . '</b> class' . ($need > 1 ? 'es' : '') . ' in a row to reach ' . MIN_ATTENDANCE . '%.';
    } else {
        $buf = max(0, (int)floor(($o['present'] / $r) - $o['total']));
        $targetMsg = $buf > 0
            ? 'Safe zone: you have a <b>' . $buf . '</b>-class buffer above ' . MIN_ATTENDANCE . '%.'
            : 'On track at ' . $o['pct'] . '% — attend your next class to build a buffer.';
    }
}
page_start('My dashboard'); ?>

<div class="hero-banner mb-3 anim-up">
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
    <div>
      <div class="hero-eyebrow"><i class="bi bi-mortarboard"></i> Student Portal</div>
      <h3 class="fw-bold mb-1"><?= e(sams_greeting()) ?>, <?= e($me['name']) ?></h3>
      <p class="mb-0 text-white-50 small"><?= $targetMsg ? $targetMsg : 'Track your subject-wise attendance and scan live classroom QR codes.' ?></p>
    </div>
    <div class="d-flex flex-wrap gap-2">
      <a href="<?= url('student/scan.php') ?>" class="btn btn-light"><i class="bi bi-qr-code-scan me-1"></i>Scan QR attendance</a>
      <a href="<?= url('student/attendance.php') ?>" class="btn btn-primary border-0"><i class="bi bi-calendar2-check me-1"></i>Full breakdown</a>
    </div>
  </div>
</div>

<?php if ($o['total'] && $o['pct'] < MIN_ATTENDANCE): ?><div class="alert alert-danger d-flex gap-2 align-items-center"><i class="bi bi-exclamation-triangle-fill"></i><div><b>Your overall attendance is <?= $o['pct'] ?>%</b> – below the required <?= MIN_ATTENDANCE ?>%. <?= $targetMsg ?></div></div>
<?php elseif ($low): ?><div class="alert alert-warning d-flex gap-2 align-items-center"><i class="bi bi-exclamation-circle-fill"></i><div>Low attendance in: <b><?= e(implode(', ', array_column($low, 'name'))) ?></b> (below <?= MIN_ATTENDANCE ?>%).</div></div><?php endif; ?>

<div class="row g-3 mb-3">
  <div class="col-md-4"><div class="card h-100"><div class="card-body d-flex flex-column align-items-center justify-content-center py-4">
    <div class="pct-ring" style="--p:<?= $o['pct'] ?>;--c:var(--bs-<?= pct_class($o['pct'], $o['total']) ?>)"><div><div><b><?= $o['total'] ? $o['pct'] . '%' : '–' ?></b><div class="small text-body-secondary">overall</div></div></div></div>
    <?php if ($targetMsg): ?><div class="small text-center text-body-secondary mt-3 px-2"><?= $targetMsg ?></div><?php endif; ?>
    <a href="<?= url('student/scan.php') ?>" class="btn btn-primary mt-3 w-100"><i class="bi bi-qr-code-scan me-1"></i>Scan QR attendance</a>
  </div></div></div>
  <div class="col-md-8"><div class="row g-3 h-100">
    <div class="col-4"><div class="card stat h-100"><div class="ico"><i class="bi bi-calendar3"></i></div><div><div class="num" data-count="<?= $o['total'] ?>"><?= $o['total'] ?></div><div class="lbl">Classes conducted</div></div></div></div>
    <div class="col-4"><div class="card stat teal h-100"><div class="ico"><i class="bi bi-check2-circle"></i></div><div><div class="num" data-count="<?= $o['present'] ?>"><?= $o['present'] ?></div><div class="lbl">Present</div></div></div></div>
    <div class="col-4"><div class="card stat rose h-100"><div class="ico"><i class="bi bi-x-circle"></i></div><div><div class="num" data-count="<?= $o['absent'] ?>"><?= $o['absent'] ?></div><div class="lbl">Absent</div></div></div></div>
    <div class="col-12"><div class="card"><div class="card-header d-flex justify-content-between align-items-center"><span>Recent classes</span><a class="small text-decoration-none fw-semibold" href="<?= url('student/attendance.php?view=history') ?>">History <i class="bi bi-arrow-right"></i></a></div><div class="table-responsive"><table class="table table-sm align-middle mb-0"><tbody>
      <?php foreach ($recent as $r): ?><tr><td><?= e(date('d M', strtotime($r['class_date']))) ?></td><td><b><?= e($r['subject']) ?></b> <span class="text-body-secondary small"><?= e($r['session_label']) ?></span></td><td class="text-end"><span class="badge text-bg-<?= $r['status'] === 'present' ? 'success' : 'danger' ?>"><?= e(ucfirst($r['status'])) ?></span></td></tr><?php endforeach;
      if (!$recent): ?><tr><td class="text-center text-body-secondary py-3">No attendance recorded yet.</td></tr><?php endif; ?></tbody></table></div></div></div>
  </div></div>
</div>

<div class="card"><div class="card-header">Subject-wise attendance</div><div class="card-body"><div class="row g-3">
  <?php foreach ($subjects as $s): $p = pct($s['present'], $s['total']); ?>
  <div class="col-md-6">
    <div class="p-3 rounded-3 border" style="background:var(--sams-surface-2)">
      <div class="d-flex justify-content-between align-items-center mb-2">
        <b><?= e($s['name']) ?></b>
        <span class="text-nowrap small text-body-secondary"><?= (int)$s['present'] ?>/<?= (int)$s['total'] ?> · <?= pct_badge($p, (int)$s['total']) ?></span>
      </div>
      <?= progress_bar($p, (int)$s['total']) ?>
      <?php if ($s['total'] && $p < MIN_ATTENDANCE): ?><div class="small text-danger mt-1"><i class="bi bi-exclamation-triangle me-1"></i>Below <?= MIN_ATTENDANCE ?>%</div><?php endif; ?>
    </div>
  </div>
  <?php endforeach; if (!$subjects): ?><div class="empty"><i class="bi bi-journal-x"></i>No subjects are set up for your semester yet.</div><?php endif; ?>
</div></div></div>
<?php page_end(); ?>
