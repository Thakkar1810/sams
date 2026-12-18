<?php
require_once __DIR__ . '/../includes/layout.php';
$me = require_role('teacher'); $tid = $me['pid'];
$assign = teacher_assignments($tid);
$ts = (int)get('ts'); $a = $ts ? teacher_assignment($tid, $ts) : null;
$rows = [];
if ($a) {
    $div = (int)$a['division_id'];
    $rows = q_all("SELECT st.id, st.enrollment_no, u.full_name, d.name AS division, COUNT(x.id) AS total, COALESCE(SUM(x.status='present'),0) AS present
                   FROM students st JOIN users u ON u.id=st.user_id JOIN divisions d ON d.id=st.division_id
                   JOIN subjects s ON s.semester_id=st.semester_id
                   LEFT JOIN (SELECT a.id, a.student_id, a.status, ses.subject_id FROM attendance a JOIN attendance_sessions ses ON ses.id=a.session_id AND ses.status='closed') x ON x.student_id=st.id AND x.subject_id=s.id
                   WHERE s.id=? AND u.is_active=1" . ($div ? " AND st.division_id=" . $div : '') . " GROUP BY st.id ORDER BY st.enrollment_no", [$a['subject_id']]);
}
page_start('Student lists'); ?>
<form method="get" class="card card-body mb-3"><div class="row g-2"><div class="col-md-9"><select name="ts" class="form-select" onchange="this.form.submit()"><option value="">Select a class…</option>
  <?php foreach ($assign as $x): ?><option value="<?= $x['id'] ?>" <?= $ts == $x['id'] ? 'selected' : '' ?>><?= e(assignment_label($x)) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-3"><input class="form-control" placeholder="Search…" data-filter="#tbl"></div></div></form>
<?php if ($a): ?><div class="card"><div class="table-responsive"><table class="table align-middle mb-0" id="tbl"><thead><tr><th>Enrollment</th><th>Student</th><th>Div</th><th>Present / Classes</th><th style="min-width:150px">Attendance</th></tr></thead><tbody>
<?php foreach ($rows as $r): $p = pct($r['present'], $r['total']); ?><tr><td><?= e($r['enrollment_no']) ?></td><td><?= e($r['full_name']) ?></td><td><?= e($r['division']) ?></td><td><?= (int)$r['present'] ?> / <?= (int)$r['total'] ?></td><td><?= pct_badge($p, (int)$r['total']) ?><?= progress_bar($p, (int)$r['total']) ?></td></tr><?php endforeach;
if (!$rows): ?><tr><td colspan="5"><div class="empty"><i class="bi bi-people"></i>No students in this class.</div></td></tr><?php endif; ?></tbody></table></div></div>
<?php else: ?><div class="card"><div class="empty"><i class="bi bi-people"></i>Pick one of your classes to see its students.</div></div><?php endif; page_end(); ?>
