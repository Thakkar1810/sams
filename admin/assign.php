<?php
require_once __DIR__ . '/../includes/layout.php';
$me = require_role('admin');

if (is_post()) {
    csrf_check();
    try {
        if (post('action') === 'add') {
            $div = (int)post('division_id'); $t = (int)post('teacher_id'); $s = (int)post('subject_id');
            if (q_val("SELECT 1 FROM teacher_subjects WHERE teacher_id=? AND subject_id=? AND division_id=?", [$t, $s, $div]))
                throw new RuntimeException('This teacher already has that subject and division.');
            q("INSERT INTO teacher_subjects (teacher_id,subject_id,division_id) VALUES (?,?,?)", [$t, $s, $div]);
            log_activity('subject_assigned', "Teacher #$t → subject #$s"); flash('success', 'Subject assigned.');
        } elseif (post('action') === 'remove') {
            q("DELETE FROM teacher_subjects WHERE id=?", [(int)post('id')]);
            log_activity('subject_unassigned', 'Assignment #' . (int)post('id')); flash('success', 'Assignment removed.');
        }
    } catch (PDOException $ex) { flash('danger', 'Could not save. Remove related attendance sessions first or deactivate instead.'); }
    catch (RuntimeException $ex) { flash('danger', $ex->getMessage()); }
    redirect('admin/assign.php');
}
$teachers = q_all("SELECT t.id, u.full_name FROM teachers t JOIN users u ON u.id=t.user_id WHERE u.is_active=1 ORDER BY u.full_name");
$subjects = q_all("SELECT s.id, s.name, s.code, sem.semester_no, c.code AS course FROM subjects s JOIN semesters sem ON sem.id=s.semester_id JOIN courses c ON c.id=sem.course_id WHERE s.is_active=1 ORDER BY c.code, sem.semester_no, s.name");
$divs = division_options();
$rows = q_all("SELECT ts.id, u.full_name, s.name AS subject, s.code, sem.semester_no, c.code AS course, d.name AS division
               FROM teacher_subjects ts JOIN teachers t ON t.id=ts.teacher_id JOIN users u ON u.id=t.user_id
               JOIN subjects s ON s.id=ts.subject_id JOIN semesters sem ON sem.id=s.semester_id JOIN courses c ON c.id=sem.course_id
               LEFT JOIN divisions d ON d.id=ts.division_id ORDER BY u.full_name, c.code, sem.semester_no");
page_start('Assign subjects'); ?>
<div class="row g-3">
  <div class="col-lg-4"><div class="card"><div class="card-header">New assignment</div>
    <form method="post" class="card-body"><?= csrf_field() ?><input type="hidden" name="action" value="add">
      <div class="mb-2"><label class="form-label">Teacher</label><select name="teacher_id" class="form-select" required><option value="">Select…</option><?php foreach ($teachers as $t): ?><option value="<?= $t['id'] ?>"><?= e($t['full_name']) ?></option><?php endforeach; ?></select></div>
      <div class="mb-2"><label class="form-label">Subject</label><select name="subject_id" class="form-select" required><option value="">Select…</option><?php foreach ($subjects as $s): ?><option value="<?= $s['id'] ?>"><?= e("{$s['course']} Sem {$s['semester_no']} – {$s['name']}") ?></option><?php endforeach; ?></select></div>
      <div class="mb-3"><label class="form-label">Division</label><select name="division_id" class="form-select"><option value="">All divisions</option><?php foreach ($divs as $d): ?><option value="<?= $d['id'] ?>">Division <?= e($d['name']) ?></option><?php endforeach; ?></select></div>
      <button class="btn btn-primary w-100">Assign</button></form></div></div>
  <div class="col-lg-8"><div class="card"><div class="p-2"><input class="form-control" placeholder="Search assignments…" data-filter="#tbl"></div><div class="table-responsive"><table class="table align-middle mb-0" id="tbl">
    <thead><tr><th>Teacher</th><th>Subject</th><th>Class</th><th>Division</th><th></th></tr></thead><tbody>
    <?php foreach ($rows as $r): ?><tr><td><?= e($r['full_name']) ?></td><td><?= e($r['subject']) ?> <span class="text-body-secondary small"><?= e($r['code']) ?></span></td><td><?= e($r['course']) ?> Sem <?= (int)$r['semester_no'] ?></td><td><?= e((isset($r['division']) ? $r['division'] : 'All')) ?></td>
      <td class="text-end"><form method="post" data-confirm="Remove this assignment?"><?= csrf_field() ?><input type="hidden" name="action" value="remove"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn btn-sm btn-outline-danger"><i class="bi bi-x-lg"></i></button></form></td></tr><?php endforeach;
    if (!$rows): ?><tr><td colspan="5"><div class="empty"><i class="bi bi-diagram-3"></i>No assignments yet.</div></td></tr><?php endif; ?>
    </tbody></table></div></div></div>
</div>
<?php page_end(); ?>
