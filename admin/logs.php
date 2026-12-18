<?php
require_once __DIR__ . '/../includes/layout.php';
$me = require_role('admin');
$act = q_all("SELECT l.*, u.username, u.role FROM activity_logs l LEFT JOIN users u ON u.id=l.user_id ORDER BY l.id DESC LIMIT 300");
$aud = q_all("SELECT l.*, cu.full_name AS by_name, su.full_name AS student, st.enrollment_no, s.name AS subject, ses.class_date
              FROM attendance_logs l JOIN users cu ON cu.id=l.changed_by JOIN students st ON st.id=l.student_id JOIN users su ON su.id=st.user_id
              JOIN attendance_sessions ses ON ses.id=l.session_id JOIN subjects s ON s.id=ses.subject_id ORDER BY l.id DESC LIMIT 300");
page_start('Activity logs'); ?>
<ul class="nav nav-pills mb-3 gap-1"><li class="nav-item"><button class="nav-link active" data-bs-toggle="pill" data-bs-target="#a">System activity</button></li>
<li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#b">Attendance edits</button></li></ul>
<div class="tab-content">
<div class="tab-pane fade show active" id="a"><div class="card"><div class="p-2"><input class="form-control" placeholder="Search activity…" data-filter="#t1"></div><div class="table-responsive"><table class="table table-sm align-middle mb-0" id="t1">
  <thead><tr><th>Time</th><th>User</th><th>Action</th><th>Details</th><th>IP</th></tr></thead><tbody>
  <?php foreach ($act as $l): ?><tr><td class="text-nowrap"><?= e(date('d M Y, h:i A', strtotime($l['created_at']))) ?></td><td><?= e((isset($l['username']) ? $l['username'] : '–')) ?> <span class="text-body-secondary small"><?= e((isset($l['role']) ? $l['role'] : '')) ?></span></td><td><span class="badge text-bg-light border"><?= e($l['action']) ?></span></td><td><?= e($l['details']) ?></td><td class="small"><?= e($l['ip_address']) ?></td></tr><?php endforeach; ?>
  </tbody></table></div></div></div>
<div class="tab-pane fade" id="b"><div class="card"><div class="table-responsive"><table class="table table-sm align-middle mb-0">
  <thead><tr><th>Time</th><th>Class</th><th>Student</th><th>Change</th><th>Reason</th><th>Edited by</th></tr></thead><tbody>
  <?php foreach ($aud as $l): ?><tr><td class="text-nowrap"><?= e(date('d M Y, h:i A', strtotime($l['changed_at']))) ?></td><td><?= e($l['subject']) ?> · <?= e(date('d M', strtotime($l['class_date']))) ?></td><td><?= e($l['enrollment_no']) ?> · <?= e($l['student']) ?></td><td><?= e(ucfirst((isset($l['old_status']) ? $l['old_status'] : 'new'))) ?> → <b><?= e(ucfirst($l['new_status'])) ?></b></td><td><?= e($l['reason']) ?></td><td><?= e($l['by_name']) ?></td></tr><?php endforeach;
  if (!$aud): ?><tr><td colspan="6" class="text-center text-body-secondary py-4">No attendance edits yet.</td></tr><?php endif; ?></tbody></table></div></div></div>
</div>
<?php page_end(); ?>
