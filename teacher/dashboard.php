<?php
require_once __DIR__ . '/../includes/layout.php';
$me = require_role('teacher'); $tid = $me['pid'];
$assign = teacher_assignments($tid);
$today = q_all("SELECT ses.*, s.name AS subject, d.name AS division,
                (SELECT COUNT(*) FROM attendance a WHERE a.session_id=ses.id AND a.status='present') AS present,
                (SELECT COUNT(*) FROM attendance a WHERE a.session_id=ses.id) AS total
                FROM attendance_sessions ses JOIN subjects s ON s.id=ses.subject_id LEFT JOIN divisions d ON d.id=ses.division_id
                WHERE ses.teacher_id=? AND ses.class_date=CURDATE() ORDER BY ses.id DESC", [$tid]);
$open = q_one("SELECT ses.id, s.name FROM attendance_sessions ses JOIN subjects s ON s.id=ses.subject_id WHERE ses.teacher_id=? AND ses.status='open' ORDER BY ses.id DESC LIMIT 1", [$tid]);
$summary = q_all("SELECT ses.subject_id, ses.division_id, COUNT(DISTINCT ses.id) AS classes, COUNT(a.id) AS total, COALESCE(SUM(a.status='present'),0) AS present
                  FROM attendance_sessions ses LEFT JOIN attendance a ON a.session_id=ses.id WHERE ses.teacher_id=? AND ses.status='closed' GROUP BY ses.subject_id, ses.division_id", [$tid]);
$sum = []; foreach ($summary as $s) $sum[$s['subject_id'] . '-' . (int)$s['division_id']] = $s;
page_start('Teacher dashboard'); ?>

<div class="hero-banner mb-3 anim-up">
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
    <div>
      <div class="hero-eyebrow"><i class="bi bi-person-workspace"></i> Faculty Workspace</div>
      <h3 class="fw-bold mb-1"><?= e(sams_greeting()) ?>, <?= e($me['name']) ?></h3>
      <p class="mb-0 text-white-50 small">Launch a rotating QR attendance session or record manual roll call for your assigned classes.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
      <?php if ($open): ?>
        <a class="btn btn-warning fw-bold" href="<?= url('teacher/qr.php') ?>"><i class="bi bi-broadcast me-1"></i>Resume Live QR (<?= e($open['name']) ?>)</a>
      <?php else: ?>
        <a class="btn btn-light" href="<?= url('teacher/manual.php') ?>"><i class="bi bi-ui-checks me-1"></i>Take manual attendance</a>
        <a class="btn btn-primary border-0" href="<?= url('teacher/qr.php') ?>"><i class="bi bi-qr-code me-1"></i>Start QR session</a>
      <?php endif; ?>
    </div>
  </div>
</div>

<div class="row g-3 mb-3">
  <div class="col-6 col-lg-3"><div class="card stat h-100"><div class="ico"><i class="bi bi-journal-text"></i></div><div><div class="num" data-count="<?= count($assign) ?>"><?= count($assign) ?></div><div class="lbl">Assigned classes</div></div></div></div>
  <div class="col-6 col-lg-3"><div class="card stat teal h-100"><div class="ico"><i class="bi bi-calendar-check"></i></div><div><div class="num" data-count="<?= count($today) ?>"><?= count($today) ?></div><div class="lbl">Sessions today</div></div></div></div>
  <div class="col-12 col-lg-6">
    <?php if ($open): ?>
      <div class="alert alert-warning mb-0 h-100 d-flex align-items-center justify-content-between rounded-4">
        <div class="d-flex align-items-center gap-2"><span class="live-pill"><span class="live-dot"></span>LIVE</span><span>QR session open for <b><?= e($open['name']) ?></b></span></div>
        <a class="btn btn-sm btn-warning fw-bold" href="<?= url('teacher/qr.php') ?>">Resume</a>
      </div>
    <?php else: ?>
      <div class="card h-100"><div class="card-body d-flex gap-2 align-items-center justify-content-between flex-wrap">
        <div><div class="fw-bold">Quick Attendance</div><div class="small text-body-secondary">Choose a mode to begin marking today's class.</div></div>
        <div class="d-flex gap-2 flex-wrap">
          <a class="btn btn-primary btn-sm" href="<?= url('teacher/manual.php') ?>"><i class="bi bi-ui-checks me-1"></i>Manual</a>
          <a class="btn btn-outline-primary btn-sm" href="<?= url('teacher/qr.php') ?>"><i class="bi bi-qr-code me-1"></i>QR Code</a>
        </div>
      </div></div>
    <?php endif; ?>
  </div>
</div>

<div class="row g-3">
  <div class="col-lg-7"><div class="card h-100"><div class="card-header">My subjects &amp; classes</div><div class="table-responsive"><table class="table align-middle mb-0">
    <thead><tr><th>Subject</th><th>Class</th><th>Div</th><th>Held</th><th>Avg. attendance</th><th></th></tr></thead><tbody>
    <?php foreach ($assign as $a): $sk = $a['subject_id'] . '-' . (int)$a['division_id']; $s = isset($sum[$sk]) ? $sum[$sk] : null; $p = $s ? pct($s['present'], $s['total']) : 0; $tot = (int)(isset($s['total']) ? $s['total'] : 0); ?>
      <tr><td><b><?= e($a['subject']) ?></b></td><td><?= e($a['course']) ?> Sem <?= (int)$a['semester_no'] ?></td><td><?= e((isset($a['division']) ? $a['division'] : 'All')) ?></td><td><?= (int)((isset($s['classes']) ? $s['classes'] : 0)) ?></td>
      <td style="min-width:130px"><?= pct_badge($p, $tot) ?><div class="mt-1"><?= progress_bar($p, $tot) ?></div></td>
      <td class="text-end text-nowrap"><a class="btn btn-sm btn-outline-primary" href="<?= url('teacher/manual.php?ts=' . $a['id']) ?>" title="Manual attendance"><i class="bi bi-ui-checks"></i></a> <a class="btn btn-sm btn-outline-primary" href="<?= url('teacher/qr.php?ts=' . $a['id']) ?>" title="QR attendance"><i class="bi bi-qr-code"></i></a></td></tr>
    <?php endforeach; if (!$assign): ?><tr><td colspan="6"><div class="empty"><i class="bi bi-journal-x"></i>No subjects assigned yet. Ask the administrator to assign your subjects.</div></td></tr><?php endif; ?>
    </tbody></table></div></div></div>
  <div class="col-lg-5"><div class="card h-100"><div class="card-header">Today's classes</div><div class="list-group list-group-flush">
    <?php foreach ($today as $t): ?><a class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-3" href="<?= url('teacher/records.php?session=' . $t['id']) ?>">
      <span><b><?= e($t['subject']) ?></b><br><span class="small text-body-secondary"><?= e($t['session_label']) ?> · Div <?= e((isset($t['division']) ? $t['division'] : 'All')) ?> · <?= $t['method'] === 'qr' ? 'QR' : 'Manual' ?></span></span>
      <span class="badge text-bg-<?= $t['status'] === 'open' ? 'warning' : 'success' ?>"><?= (int)$t['present'] ?>/<?= (int)$t['total'] ?><?= $t['status'] === 'open' ? ' · live' : '' ?></span></a>
    <?php endforeach; if (!$today): ?><div class="empty"><i class="bi bi-calendar-x"></i>No attendance taken today yet.</div><?php endif; ?>
  </div></div></div>
</div>
<?php page_end(); ?>
