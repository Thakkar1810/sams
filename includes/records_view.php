<?php
/* Attendance records list + edit screen. Used by admin/attendance.php and teacher/records.php.
   $teacher_id = null for admin (sees everything), or the teacher's id (sees only own subjects). */
function render_records(array $me, $teacher_id) {
    $self = $me['role'] . '/' . basename($_SERVER['SCRIPT_NAME']);
    $scope = $teacher_id ? " AND ses.subject_id IN (SELECT subject_id FROM teacher_subjects WHERE teacher_id=" . (int)$teacher_id . ")" : '';
    $sid = (int)((isset($_GET['session']) ? $_GET['session'] : 0));

    // ---- save edits ----
    if (is_post()) {
        csrf_check();
        $sid = (int)post('session_id');
        $ses = q_one("SELECT ses.* FROM attendance_sessions ses WHERE ses.id=? $scope", [$sid]);
        if (!$ses) { flash('danger', 'Session not found or not allowed.'); redirect($self); }
        if ($ses['status'] !== 'closed') { flash('warning', 'Close the QR session before editing its attendance.'); redirect("$self?session=$sid"); }
        $reason = post('reason', 255);
        $rows = q_all("SELECT student_id, status FROM attendance WHERE session_id=?", [$sid]);
        $changes = [];
        foreach ($rows as $r) {
            $new = isset($_POST['status'][$r['student_id']]) ? $_POST['status'][$r['student_id']] : $r['status'];
            if (in_array($new, ['present', 'absent'], true) && $new !== $r['status']) $changes[$r['student_id']] = [$r['status'], $new];
        }
        if (!$changes) { flash('info', 'No changes to save.'); redirect("$self?session=$sid"); }
        if ($reason === '') { flash('danger', 'A reason is required when editing attendance.'); redirect("$self?session=$sid"); }
        $pdo = db(); $pdo->beginTransaction();
        foreach ($changes as $stu => $__c) {
            $old = $__c[0]; $new = $__c[1];
            q("UPDATE attendance SET status=?, marked_by=?, marked_at=NOW() WHERE session_id=? AND student_id=?", [$new, $me['id'], $sid, $stu]);
            q("INSERT INTO attendance_logs (session_id,student_id,old_status,new_status,reason,changed_by) VALUES (?,?,?,?,?,?)", [$sid, $stu, $old, $new, $reason, $me['id']]);
        }
        $pdo->commit();
        log_activity('attendance_edited', count($changes) . " change(s) in session #$sid: $reason");
        flash('success', count($changes) . ' record(s) updated and logged.');
        redirect("$self?session=$sid");
    }

    // ---- single session screen ----
    if ($sid) {
        $ses = q_one("SELECT ses.*, s.name AS subject, d.name AS division, u.full_name AS teacher FROM attendance_sessions ses
                      JOIN subjects s ON s.id=ses.subject_id JOIN teachers t ON t.id=ses.teacher_id JOIN users u ON u.id=t.user_id
                      LEFT JOIN divisions d ON d.id=ses.division_id WHERE ses.id=? $scope", [$sid]);
        if (!$ses) { flash('danger', 'Session not found.'); redirect($self); }
        $att = q_all("SELECT a.*, st.enrollment_no, u.full_name FROM attendance a JOIN students st ON st.id=a.student_id JOIN users u ON u.id=st.user_id
                      WHERE a.session_id=? ORDER BY st.enrollment_no", [$sid]);
        $logs = q_all("SELECT l.*, u.full_name AS by_name, su.full_name AS student, st.enrollment_no FROM attendance_logs l
                       JOIN users u ON u.id=l.changed_by JOIN students st ON st.id=l.student_id JOIN users su ON su.id=st.user_id
                       WHERE l.session_id=? ORDER BY l.changed_at DESC", [$sid]);
        $present = count(array_filter($att, 'sams_is_present'));
        $locked = $ses['status'] !== 'closed';
        ?>
        <a href="<?= url($self) ?>" class="btn btn-sm btn-light mb-3"><i class="bi bi-arrow-left"></i> All sessions</a>
        <div class="card mb-3"><div class="card-body d-flex flex-wrap gap-4 align-items-center">
          <div><div class="text-body-secondary small">Subject</div><b><?= e($ses['subject']) ?></b></div>
          <div><div class="text-body-secondary small">Date &amp; session</div><b><?= e(date('d M Y', strtotime($ses['class_date']))) ?> · <?= e($ses['session_label']) ?></b></div>
          <div><div class="text-body-secondary small">Division</div><b><?= e((isset($ses['division']) ? $ses['division'] : 'All')) ?></b></div>
          <div><div class="text-body-secondary small">Method</div><span class="badge text-bg-<?= $ses['method'] === 'qr' ? 'info' : 'secondary' ?>"><?= $ses['method'] === 'qr' ? 'QR code' : 'Manual' ?></span></div>
          <div><div class="text-body-secondary small">Present</div><b><?= $present ?> / <?= count($att) ?></b></div>
        </div></div>
        <?php if ($locked): ?><div class="alert alert-warning">This QR session is still open. Close it from the QR attendance page before editing.</div><?php endif; ?>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="session_id" value="<?= $sid ?>">
        <div class="card mb-3"><div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Enrollment</th><th>Student</th><th>Marked</th><th style="width:220px">Status</th></tr></thead><tbody>
        <?php foreach ($att as $a): ?><tr><td><?= e($a['enrollment_no']) ?></td><td><?= e($a['full_name']) ?></td>
          <td class="small text-body-secondary"><?= e(date('d M, h:i A', strtotime($a['marked_at']))) ?> · <?= e($a['method']) ?></td>
          <td><select name="status[<?= $a['student_id'] ?>]" class="form-select form-select-sm" <?= $locked ? 'disabled' : '' ?>>
            <option value="present" <?= $a['status'] === 'present' ? 'selected' : '' ?>>Present</option><option value="absent" <?= $a['status'] === 'absent' ? 'selected' : '' ?>>Absent</option></select></td></tr>
        <?php endforeach; if (!$att): ?><tr><td colspan="4"><div class="empty">No attendance rows in this session.</div></td></tr><?php endif; ?></tbody></table></div></div>
        <?php if (!$locked && $att): ?><div class="card mb-3"><div class="card-body row g-2 align-items-end">
          <div class="col-md-9"><label class="form-label">Reason for the change <span class="text-danger">*</span></label><input name="reason" class="form-control" maxlength="255" placeholder="e.g. Student arrived late, marked wrongly"></div>
          <div class="col-md-3"><button class="btn btn-primary w-100"><i class="bi bi-save me-1"></i>Save changes</button></div></div></div><?php endif; ?>
        </form>
        <div class="card"><div class="card-header">Edit history (audit log)</div><div class="table-responsive"><table class="table mb-0 small"><thead><tr><th>When</th><th>Student</th><th>Change</th><th>Reason</th><th>By</th></tr></thead><tbody>
        <?php foreach ($logs as $l): ?><tr><td><?= e(date('d M Y, h:i A', strtotime($l['changed_at']))) ?></td><td><?= e($l['enrollment_no']) ?> · <?= e($l['student']) ?></td>
          <td><?= e(ucfirst((isset($l['old_status']) ? $l['old_status'] : 'new'))) ?> → <b><?= e(ucfirst($l['new_status'])) ?></b></td><td><?= e($l['reason']) ?></td><td><?= e($l['by_name']) ?></td></tr>
        <?php endforeach; if (!$logs): ?><tr><td colspan="5" class="text-center text-body-secondary py-3">No edits yet.</td></tr><?php endif; ?></tbody></table></div></div>
        <?php return;
    }

    // ---- list of sessions ----
    $fs = (int)get('subject'); $from = get('from'); $to = get('to');
    $sql = "SELECT ses.*, s.name AS subject, d.name AS division, u.full_name AS teacher,
            (SELECT COUNT(*) FROM attendance a WHERE a.session_id=ses.id AND a.status='present') AS present,
            (SELECT COUNT(*) FROM attendance a WHERE a.session_id=ses.id) AS total
            FROM attendance_sessions ses JOIN subjects s ON s.id=ses.subject_id JOIN teachers t ON t.id=ses.teacher_id JOIN users u ON u.id=t.user_id
            LEFT JOIN divisions d ON d.id=ses.division_id WHERE 1=1 $scope";
    $p = [];
    if ($fs) { $sql .= " AND ses.subject_id=?"; $p[] = $fs; }
    if (valid_date($from)) { $sql .= " AND ses.class_date>=?"; $p[] = $from; }
    if (valid_date($to)) { $sql .= " AND ses.class_date<=?"; $p[] = $to; }
    $sessions = q_all($sql . " ORDER BY ses.class_date DESC, ses.id DESC LIMIT 300", $p);
    $subjects = q_all("SELECT DISTINCT s.id, s.name FROM subjects s " . ($teacher_id ? "JOIN teacher_subjects ts ON ts.subject_id=s.id AND ts.teacher_id=" . (int)$teacher_id : '') . " ORDER BY s.name");
    ?>
    <form class="row g-2 mb-3" method="get">
      <div class="col-md-4"><select name="subject" class="form-select"><option value="">All subjects</option><?php foreach ($subjects as $s): ?><option value="<?= $s['id'] ?>" <?= $fs == $s['id'] ? 'selected' : '' ?>><?= e($s['name']) ?></option><?php endforeach; ?></select></div>
      <div class="col-6 col-md-2"><input type="date" name="from" class="form-control" value="<?= e($from) ?>" title="From"></div>
      <div class="col-6 col-md-2"><input type="date" name="to" class="form-control" value="<?= e($to) ?>" title="To"></div>
      <div class="col-md-2"><button class="btn btn-primary w-100"><i class="bi bi-funnel me-1"></i>Filter</button></div>
    </form>
    <div class="card"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
      <thead><tr><th>Date</th><th>Subject</th><th>Session</th><th>Division</th><th>Method</th><th>Present</th><th>Status</th><?php if (!$teacher_id): ?><th>Teacher</th><?php endif; ?><th></th></tr></thead><tbody>
      <?php foreach ($sessions as $s): ?><tr><td><?= e(date('d M Y', strtotime($s['class_date']))) ?></td><td><?= e($s['subject']) ?></td><td><?= e($s['session_label']) ?></td><td><?= e((isset($s['division']) ? $s['division'] : 'All')) ?></td>
        <td><span class="badge text-bg-<?= $s['method'] === 'qr' ? 'info' : 'secondary' ?>"><?= $s['method'] === 'qr' ? 'QR' : 'Manual' ?></span></td>
        <td><?= (int)$s['present'] ?>/<?= (int)$s['total'] ?></td><td><span class="badge text-bg-<?= $s['status'] === 'open' ? 'warning' : 'light border' ?>"><?= e(ucfirst($s['status'])) ?></span></td>
        <?php if (!$teacher_id): ?><td class="small"><?= e($s['teacher']) ?></td><?php endif; ?>
        <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="<?= url($self) ?>?session=<?= $s['id'] ?>">Open</a></td></tr>
      <?php endforeach; if (!$sessions): ?><tr><td colspan="9"><div class="empty"><i class="bi bi-calendar2-x"></i>No attendance sessions match.</div></td></tr><?php endif; ?></tbody></table></div></div>
    <?php
}
