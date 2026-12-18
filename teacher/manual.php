<?php
require_once __DIR__ . '/../includes/layout.php';
$me = require_role('teacher'); $tid = $me['pid'];
$assign = teacher_assignments($tid);

// ---------- save ----------
if (is_post()) {
    csrf_check();
    $ts = (int)post('ts'); $date = post('class_date'); $label = post('session_label', 60);
    $a = teacher_assignment($tid, $ts);
    $back = 'teacher/manual.php?' . http_build_query(['ts' => $ts, 'class_date' => $date, 'session_label' => $label]);
    if (!$a || !valid_date($date) || $date > date('Y-m-d') || $label === '') { flash('danger', 'Choose a subject, a valid (not future) date and a session name.'); redirect($back); }
    $div = (int)$a['division_id'];
    $ses = q_one("SELECT * FROM attendance_sessions WHERE subject_id=? AND class_date=? AND session_label=? AND division_id=?", [$a['subject_id'], $date, $label, $div]);
    if ($ses && $ses['status'] === 'open') { flash('warning', 'A QR session is still open for this class. Close it first.'); redirect($back); }
    $students = eligible_students((int)$a['subject_id'], $div);
    $status = (isset($_POST['status']) ? $_POST['status'] : []);
    $reason = post('reason', 255);
    $pdo = db(); $pdo->beginTransaction();
    try {
        if (!$ses) {
            q("INSERT INTO attendance_sessions (subject_id,teacher_id,division_id,class_date,session_label,method,status,closed_at) VALUES (?,?,?,?,?,'manual','closed',NOW())",
              [$a['subject_id'], $tid, $div, $date, $label]);
            $sid = (int)$pdo->lastInsertId();
        } else $sid = (int)$ses['id'];
        $existing = []; foreach (q_all("SELECT student_id, status FROM attendance WHERE session_id=?", [$sid]) as $r) $existing[$r['student_id']] = $r['status'];
        $changes = 0;
        foreach ($students as $st) {
            $new = (isset($status[$st['id']]) && $status[$st['id']] === 'present') ? 'present' : 'absent';
            if (!isset($existing[$st['id']])) {
                q("INSERT INTO attendance (session_id,student_id,status,method,marked_by) VALUES (?,?,?,'manual',?)", [$sid, $st['id'], $new, $me['id']]);
            } elseif ($existing[$st['id']] !== $new) {
                if ($reason === '') throw new RuntimeException('This class already has attendance. Enter a reason to change it.');
                q("UPDATE attendance SET status=?, marked_by=?, marked_at=NOW() WHERE session_id=? AND student_id=?", [$new, $me['id'], $sid, $st['id']]);
                q("INSERT INTO attendance_logs (session_id,student_id,old_status,new_status,reason,changed_by) VALUES (?,?,?,?,?,?)", [$sid, $st['id'], $existing[$st['id']], $new, $reason, $me['id']]);
                $changes++;
            }
        }
        $pdo->commit();
        log_activity($ses ? 'attendance_edited' : 'attendance_marked', "Manual · {$a['subject']} · $date · $label" . ($changes ? " · $changes edit(s): $reason" : ''));
        flash('success', $ses ? 'Attendance updated and the changes were logged.' : 'Attendance saved.');
        redirect('teacher/records.php?session=' . $sid);
    } catch (RuntimeException $ex) { $pdo->rollBack(); flash('danger', $ex->getMessage()); redirect($back);
    } catch (Exception $ex) { $pdo->rollBack(); flash('danger', 'Could not save attendance. Please try again.'); redirect($back); }
}

// ---------- load ----------
$ts = (int)get('ts'); $date = get('class_date') ?: date('Y-m-d'); $label = get('session_label', 60);
$a = $ts ? teacher_assignment($tid, $ts) : null;
$students = []; $existing = []; $ses = null;
if ($a && valid_date($date) && $label !== '') {
    $div = (int)$a['division_id'];
    $students = eligible_students((int)$a['subject_id'], $div);
    $ses = q_one("SELECT * FROM attendance_sessions WHERE subject_id=? AND class_date=? AND session_label=? AND division_id=?", [$a['subject_id'], $date, $label, $div]);
    if ($ses) foreach (q_all("SELECT student_id, status FROM attendance WHERE session_id=?", [$ses['id']]) as $r) $existing[$r['student_id']] = $r['status'];
}
page_start('Manual attendance'); ?>
<form method="get" class="card card-body mb-3"><div class="row g-2 align-items-end">
  <div class="col-lg-5"><label class="form-label">Course, semester &amp; subject</label><select name="ts" class="form-select" required><option value="">Select…</option>
    <?php foreach ($assign as $x): ?><option value="<?= $x['id'] ?>" <?= $ts == $x['id'] ? 'selected' : '' ?>><?= e(assignment_label($x)) ?></option><?php endforeach; ?></select></div>
  <div class="col-6 col-lg-2"><label class="form-label">Class date</label><input type="date" name="class_date" class="form-control" max="<?= date('Y-m-d') ?>" value="<?= e($date) ?>" required></div>
  <div class="col-6 col-lg-3"><label class="form-label">Session</label><input name="session_label" class="form-control" list="sess" value="<?= e($label) ?>" placeholder="e.g. Lecture 1" required>
    <datalist id="sess"><option>Lecture 1</option><option>Lecture 2</option><option>Lecture 3</option><option>Lecture 4</option><option>Practical</option></datalist></div>
  <div class="col-lg-2"><button class="btn btn-primary w-100"><i class="bi bi-people me-1"></i>Load students</button></div>
</div></form>

<?php if ($a && $label !== ''): ?>
<?php if ($ses && $ses['status'] === 'open'): ?><div class="alert alert-warning">A QR session is open for this class. Close it on the QR page before editing here.</div>
<?php elseif (!$students): ?><div class="card"><div class="empty"><i class="bi bi-people"></i>No active students found for this class.</div></div>
<?php else: ?>
<form method="post"><?= csrf_field() ?>
  <input type="hidden" name="ts" value="<?= $ts ?>"><input type="hidden" name="class_date" value="<?= e($date) ?>"><input type="hidden" name="session_label" value="<?= e($label) ?>">
  <div class="card mb-3">
    <div class="card-header d-flex flex-wrap gap-2 justify-content-between align-items-center">
      <span><b><?= e($a['subject']) ?></b> · <?= e(date('d M Y', strtotime($date))) ?> · <?= e($label) ?> <?= $ses ? '<span class="badge text-bg-info ms-1">Already taken – editing</span>' : '' ?></span>
      <div class="d-flex gap-2 align-items-center flex-wrap">
        <span class="badge badge-soft-teal" id="counter"></span>
        <button type="button" class="btn btn-sm btn-outline-success" id="allP">Mark all present</button>
        <button type="button" class="btn btn-sm btn-outline-secondary" id="allA">Mark all absent</button>
      </div>
    </div>
    <div class="progress rounded-0 border-0" style="height:4px"><div class="progress-bar bg-success" id="attBar" style="width:100%"></div></div>
    <div class="p-2 border-bottom"><input class="form-control" placeholder="Search student by name or enrollment…" data-filter="#stuTbl"></div>
    <div class="table-responsive"><table class="table table-hover align-middle mb-0" id="stuTbl"><thead><tr><th>Enrollment</th><th>Student</th><th>Div</th><th style="width:220px">Attendance</th></tr></thead><tbody>
    <?php foreach ($students as $s): $cur = isset($existing[$s['id']]) ? $existing[$s['id']] : ($ses ? 'absent' : 'present'); ?>
      <tr><td><b><?= e($s['enrollment_no']) ?></b></td><td><?= e($s['full_name']) ?></td><td><?= e($s['division']) ?></td>
      <td><div class="btn-group att-radio" role="group">
        <input type="radio" class="btn-check att" name="status[<?= $s['id'] ?>]" id="p<?= $s['id'] ?>" value="present" <?= $cur === 'present' ? 'checked' : '' ?>><label class="btn btn-sm btn-outline-success" for="p<?= $s['id'] ?>">Present</label>
        <input type="radio" class="btn-check att" name="status[<?= $s['id'] ?>]" id="a<?= $s['id'] ?>" value="absent" <?= $cur === 'absent' ? 'checked' : '' ?>><label class="btn btn-sm btn-outline-danger" for="a<?= $s['id'] ?>">Absent</label></div></td></tr>
    <?php endforeach; ?></tbody></table></div>
  </div>
  <?php if ($ses): ?><div class="card card-body mb-3"><label class="form-label">Reason for changing existing attendance <span class="text-danger">*</span></label><input class="form-control" name="reason" maxlength="255" placeholder="Required only if you change a status"></div><?php endif; ?>
  <button class="btn btn-primary btn-lg"><i class="bi bi-save me-1"></i><?= $ses ? 'Update attendance' : 'Save attendance' ?></button>
</form>
<?php endif; endif;
page_end("<script>
const upd=()=>{const p=document.querySelectorAll('.att[value=present]:checked').length,t=document.querySelectorAll('.att[value=present]').length;const pct=t?Math.round(p*100/t):0;const c=document.getElementById('counter');if(c)c.textContent=p+' present · '+(t-p)+' absent ('+pct+'%)';const b=document.getElementById('attBar');if(b)b.style.width=pct+'%';};
document.getElementById('allP')?.addEventListener('click',()=>{document.querySelectorAll('.att[value=present]').forEach(r=>r.checked=true);upd();});
document.getElementById('allA')?.addEventListener('click',()=>{document.querySelectorAll('.att[value=absent]').forEach(r=>r.checked=true);upd();});
document.querySelectorAll('.att').forEach(r=>r.addEventListener('change',upd));upd();
</script>"); ?>
