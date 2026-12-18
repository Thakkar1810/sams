<?php
require_once __DIR__ . '/../includes/layout.php';
$me = require_role('admin');

if (is_post()) {
    csrf_check();
    $act = post('action');
    try {
        if ($act === 'add') {
            $name = post('full_name'); $email = strtolower(post('email')); $enr = strtoupper(post('enrollment_no', 30));
            if ($name === '' || $enr === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || !(int)post('semester_id') || !(int)post('division_id'))
                throw new RuntimeException('Fill in name, enrollment number, valid email, semester and division.');
            $username = unique_username($enr); $temp = gen_password();
            $pdo = db(); $pdo->beginTransaction();
            q("INSERT INTO users (username,email,password_hash,role,full_name,must_change_password) VALUES (?,?,?,'student',?,1)",
              [$username, $email, $temp, $name]);
            q("INSERT INTO students (user_id,enrollment_no,semester_id,division_id,phone) VALUES (?,?,?,?,?)",
              [$pdo->lastInsertId(), $enr, (int)post('semester_id'), (int)post('division_id'), post('phone', 20) ?: null]);
            $pdo->commit();
            log_activity('student_created', "$name ($enr)");
            flash('success', "Student created. Username: $username  |  Temporary password: $temp  (shown only once – note it down)");
        } elseif ($act === 'edit') {
            $id = (int)post('id'); $email = strtolower(post('email'));
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || post('full_name') === '') throw new RuntimeException('Enter a name and a valid email.');
            $s = q_one("SELECT user_id FROM students WHERE id=?", [$id]);
            q("UPDATE users SET full_name=?, email=? WHERE id=?", [post('full_name'), $email, $s['user_id']]);
            q("UPDATE students SET enrollment_no=?, semester_id=?, division_id=?, phone=? WHERE id=?",
              [strtoupper(post('enrollment_no', 30)), (int)post('semester_id'), (int)post('division_id'), post('phone', 20) ?: null, $id]);
            log_activity('student_updated', "Student #$id"); flash('success', 'Student details updated.');
        } elseif ($act === 'toggle') {
            $s = q_one("SELECT user_id FROM students WHERE id=?", [(int)post('id')]);
            q("UPDATE users SET is_active = 1 - is_active WHERE id=?", [$s['user_id']]);
            log_activity('student_status_changed', "User #{$s['user_id']}"); flash('success', 'Account status changed.');
        } elseif ($act === 'reset') {
            $s = q_one("SELECT user_id FROM students WHERE id=?", [(int)post('id')]); $temp = gen_password();
            q("UPDATE users SET password_hash=?, must_change_password=1 WHERE id=?", [$temp, $s['user_id']]);
            $un = q_val("SELECT username FROM users WHERE id=?", [$s['user_id']]);
            log_activity('password_reset', "Reset password for $un");
            flash('success', "Password reset. Username: $un  |  Temporary password: $temp  (shown only once)");
        }
    } catch (PDOException $ex) {
        if (db()->inTransaction()) db()->rollBack();
        flash('danger', $ex->getCode() == 23000 ? 'That email or enrollment number is already in use.' : 'Database error. Please try again.');
    } catch (RuntimeException $ex) { flash('danger', $ex->getMessage()); }
    redirect('admin/students.php?' . http_build_query(array_filter(['semester' => get('semester'), 'division' => get('division')])));
}

$fs = (int)get('semester'); $fd = (int)get('division');
$sql = "SELECT st.id, st.enrollment_no, st.phone, st.semester_id, st.division_id, u.full_name, u.username, u.email, u.is_active,
        c.code AS course, sem.semester_no, d.name AS division
        FROM students st JOIN users u ON u.id=st.user_id JOIN semesters sem ON sem.id=st.semester_id
        JOIN courses c ON c.id=sem.course_id JOIN divisions d ON d.id=st.division_id WHERE 1=1";
$p = [];
if ($fs) { $sql .= " AND st.semester_id=?"; $p[] = $fs; }
if ($fd) { $sql .= " AND st.division_id=?"; $p[] = $fd; }
$rows = q_all($sql . " ORDER BY c.code, sem.semester_no, st.enrollment_no", $p);
$sems = semester_options(); $divs = division_options();
page_start('Students'); ?>
<div class="d-flex flex-wrap gap-2 justify-content-between mb-3">
  <form class="d-flex flex-wrap gap-2" method="get">
    <input class="form-control" style="max-width:240px" placeholder="Search name / enrollment…" data-filter="#tbl">
    <select name="semester" class="form-select w-auto" onchange="this.form.submit()"><option value="">All semesters</option><?php foreach ($sems as $s): ?><option value="<?= $s['id'] ?>" <?= $fs == $s['id'] ? 'selected' : '' ?>><?= e($s['label']) ?></option><?php endforeach; ?></select>
    <select name="division" class="form-select w-auto" onchange="this.form.submit()"><option value="">All divisions</option><?php foreach ($divs as $d): ?><option value="<?= $d['id'] ?>" <?= $fd == $d['id'] ? 'selected' : '' ?>><?= e($d['name']) ?></option><?php endforeach; ?></select>
  </form>
  <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal"><i class="bi bi-plus-lg me-1"></i>Add student</button>
</div>
<div class="card"><div class="table-responsive">
<table class="table table-hover align-middle mb-0" id="tbl">
  <thead><tr><th>Enrollment</th><th>Name</th><th>Username</th><th>Class</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><b><?= e($r['enrollment_no']) ?></b></td>
      <td><?= e($r['full_name']) ?><div class="small text-body-secondary"><?= e($r['email']) ?><?= $r['phone'] ? ' · ' . e($r['phone']) : '' ?></div></td>
      <td><?= e($r['username']) ?></td><td><?= e($r['course']) ?> Sem <?= (int)$r['semester_no'] ?> · Div <?= e($r['division']) ?></td>
      <td><span class="badge text-bg-<?= $r['is_active'] ? 'success' : 'secondary' ?>"><?= $r['is_active'] ? 'Active' : 'Inactive' ?></span></td>
      <td class="text-end text-nowrap">
        <button class="btn btn-sm btn-outline-primary" data-edit="#editModal" data-id="<?= $r['id'] ?>" data-full_name="<?= e($r['full_name']) ?>" data-email="<?= e($r['email']) ?>" data-enrollment_no="<?= e($r['enrollment_no']) ?>" data-phone="<?= e($r['phone']) ?>" data-semester_id="<?= $r['semester_id'] ?>" data-division_id="<?= $r['division_id'] ?>" title="View / edit"><i class="bi bi-pencil-square"></i></button>
        <form method="post" class="d-inline" data-confirm="Generate a new temporary password for <?= e($r['full_name']) ?>?"><?= csrf_field() ?><input type="hidden" name="action" value="reset"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn btn-sm btn-outline-secondary" title="Reset password"><i class="bi bi-key"></i></button></form>
        <form method="post" class="d-inline" data-confirm="<?= $r['is_active'] ? 'Deactivate' : 'Activate' ?> <?= e($r['full_name']) ?>? Attendance history is always kept."><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn btn-sm btn-outline-<?= $r['is_active'] ? 'danger' : 'success' ?>" title="<?= $r['is_active'] ? 'Deactivate' : 'Activate' ?>"><i class="bi bi-<?= $r['is_active'] ? 'person-dash' : 'person-check' ?>"></i></button></form>
      </td>
    </tr>
  <?php endforeach; if (!$rows): ?><tr><td colspan="6"><div class="empty"><i class="bi bi-mortarboard"></i>No students found.</div></td></tr><?php endif; ?>
  </tbody>
</table></div></div>

<?php foreach (['addModal' => ['add', 'Add student'], 'editModal' => ['edit', 'Student details']] as $mid => $__v): $act = $__v[0]; $ttl = $__v[1]; ?>
<div class="modal fade" id="<?= $mid ?>" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><form method="post" class="modal-content">
  <?= csrf_field() ?><input type="hidden" name="action" value="<?= $act ?>"><input type="hidden" name="id">
  <div class="modal-header"><h5 class="modal-title"><?= $ttl ?></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body row g-3">
    <div class="col-12"><label class="form-label">Full name</label><input class="form-control" name="full_name" required></div>
    <div class="col-md-6"><label class="form-label">Enrollment number</label><input class="form-control" name="enrollment_no" required></div>
    <div class="col-md-6"><label class="form-label">Email</label><input type="email" class="form-control" name="email" required></div>
    <div class="col-md-6"><label class="form-label">Course &amp; semester</label><select class="form-select" name="semester_id" required><option value="">Select…</option><?php foreach ($sems as $s): ?><option value="<?= $s['id'] ?>"><?= e($s['label']) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-3"><label class="form-label">Division</label><select class="form-select" name="division_id" required><option value="">…</option><?php foreach ($divs as $d): ?><option value="<?= $d['id'] ?>"><?= e($d['name']) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-3"><label class="form-label">Phone</label><input class="form-control" name="phone"></div>
    <?php if ($act === 'add'): ?><div class="col-12 small text-body-secondary">The enrollment number becomes the username. A temporary password is generated and must be changed at first login.</div><?php endif; ?>
  </div>
  <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary"><?= $act === 'add' ? 'Create account' : 'Save changes' ?></button></div>
</form></div></div>
<?php endforeach; page_end(); ?>
