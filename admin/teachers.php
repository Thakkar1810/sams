<?php
require_once __DIR__ . '/../includes/layout.php';
$me = require_role('admin');

if (is_post()) {
    csrf_check();
    $act = post('action');
    try {
        if ($act === 'add') {
            $name = post('full_name'); $email = strtolower(post('email')); $emp = post('employee_id', 30);
            if ($name === '' || $emp === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) throw new RuntimeException('Enter a name, employee ID and a valid email.');
            $username = unique_username(strtok($name, ' ')); $temp = gen_password();
            $pdo = db(); $pdo->beginTransaction();
            q("INSERT INTO users (username,email,password_hash,role,full_name,must_change_password) VALUES (?,?,?,'teacher',?,1)",
              [$username, $email, $temp, $name]);
            q("INSERT INTO teachers (user_id,employee_id,phone,department) VALUES (?,?,?,?)",
              [$pdo->lastInsertId(), $emp, post('phone', 20) ?: null, post('department') ?: null]);
            $pdo->commit();
            log_activity('teacher_created', "$name ($username)");
            flash('success', "Teacher created. Username: $username  |  Temporary password: $temp  (shown only once – note it down)");
        } elseif ($act === 'edit') {
            $id = (int)post('id'); $email = strtolower(post('email'));
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || post('full_name') === '') throw new RuntimeException('Enter a name and a valid email.');
            $t = q_one("SELECT user_id FROM teachers WHERE id=?", [$id]);
            q("UPDATE users SET full_name=?, email=? WHERE id=?", [post('full_name'), $email, $t['user_id']]);
            q("UPDATE teachers SET employee_id=?, phone=?, department=? WHERE id=?", [post('employee_id', 30), post('phone', 20) ?: null, post('department') ?: null, $id]);
            log_activity('teacher_updated', "Teacher #$id"); flash('success', 'Teacher details updated.');
        } elseif ($act === 'toggle') {
            $t = q_one("SELECT user_id FROM teachers WHERE id=?", [(int)post('id')]);
            q("UPDATE users SET is_active = 1 - is_active WHERE id=?", [$t['user_id']]);
            log_activity('teacher_status_changed', "User #{$t['user_id']}"); flash('success', 'Account status changed.');
        } elseif ($act === 'reset') {
            $t = q_one("SELECT user_id FROM teachers WHERE id=?", [(int)post('id')]); $temp = gen_password();
            q("UPDATE users SET password_hash=?, must_change_password=1 WHERE id=?", [$temp, $t['user_id']]);
            $un = q_val("SELECT username FROM users WHERE id=?", [$t['user_id']]);
            log_activity('password_reset', "Reset password for $un");
            flash('success', "Password reset. Username: $un  |  Temporary password: $temp  (shown only once)");
        }
    } catch (PDOException $ex) {
        if (db()->inTransaction()) db()->rollBack();
        flash('danger', $ex->getCode() == 23000 ? 'That email or employee ID is already in use.' : 'Database error. Please try again.');
    } catch (RuntimeException $ex) { flash('danger', $ex->getMessage()); }
    redirect('admin/teachers.php');
}

$rows = q_all("SELECT t.id, t.employee_id, t.phone, t.department, u.full_name, u.username, u.email, u.is_active, u.last_login,
               (SELECT COUNT(*) FROM teacher_subjects ts WHERE ts.teacher_id=t.id) AS subjects
               FROM teachers t JOIN users u ON u.id=t.user_id ORDER BY u.full_name");
page_start('Teachers'); ?>
<div class="d-flex flex-wrap gap-2 justify-content-between mb-3">
  <input class="form-control" style="max-width:320px" placeholder="Search teachers…" data-filter="#tbl">
  <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal"><i class="bi bi-plus-lg me-1"></i>Add teacher</button>
</div>
<div class="card"><div class="table-responsive">
<table class="table table-hover align-middle mb-0" id="tbl">
  <thead><tr><th>Name</th><th>Username</th><th>Employee ID</th><th>Department</th><th>Subjects</th><th>Last login</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><b><?= e($r['full_name']) ?></b><div class="small text-body-secondary"><?= e($r['email']) ?><?= $r['phone'] ? ' · ' . e($r['phone']) : '' ?></div></td>
      <td><?= e($r['username']) ?></td><td><?= e($r['employee_id']) ?></td><td><?= e((isset($r['department']) ? $r['department'] : '–')) ?></td>
      <td><?= (int)$r['subjects'] ?></td><td class="small"><?= $r['last_login'] ? e(date('d M Y, h:i A', strtotime($r['last_login']))) : 'Never' ?></td>
      <td><span class="badge text-bg-<?= $r['is_active'] ? 'success' : 'secondary' ?>"><?= $r['is_active'] ? 'Active' : 'Inactive' ?></span></td>
      <td class="text-end text-nowrap">
        <button class="btn btn-sm btn-outline-primary" data-edit="#editModal" data-id="<?= $r['id'] ?>" data-full_name="<?= e($r['full_name']) ?>" data-email="<?= e($r['email']) ?>" data-employee_id="<?= e($r['employee_id']) ?>" data-phone="<?= e($r['phone']) ?>" data-department="<?= e($r['department']) ?>" title="View / edit"><i class="bi bi-pencil-square"></i></button>
        <form method="post" class="d-inline" data-confirm="Generate a new temporary password for <?= e($r['full_name']) ?>?"><?= csrf_field() ?><input type="hidden" name="action" value="reset"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn btn-sm btn-outline-secondary" title="Reset password"><i class="bi bi-key"></i></button></form>
        <form method="post" class="d-inline" data-confirm="<?= $r['is_active'] ? 'Deactivate' : 'Activate' ?> <?= e($r['full_name']) ?>? Attendance history is always kept."><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn btn-sm btn-outline-<?= $r['is_active'] ? 'danger' : 'success' ?>" title="<?= $r['is_active'] ? 'Deactivate' : 'Activate' ?>"><i class="bi bi-<?= $r['is_active'] ? 'person-dash' : 'person-check' ?>"></i></button></form>
      </td>
    </tr>
  <?php endforeach; if (!$rows): ?><tr><td colspan="8"><div class="empty"><i class="bi bi-person-workspace"></i>No teachers yet. Add the first one.</div></td></tr><?php endif; ?>
  </tbody>
</table></div></div>

<?php foreach (['addModal' => ['add', 'Add teacher'], 'editModal' => ['edit', 'Teacher details']] as $mid => $__v): $act = $__v[0]; $ttl = $__v[1]; ?>
<div class="modal fade" id="<?= $mid ?>" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><form method="post" class="modal-content">
  <?= csrf_field() ?><input type="hidden" name="action" value="<?= $act ?>"><input type="hidden" name="id">
  <div class="modal-header"><h5 class="modal-title"><?= $ttl ?></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body row g-3">
    <div class="col-12"><label class="form-label">Full name</label><input class="form-control" name="full_name" required></div>
    <div class="col-md-6"><label class="form-label">Email</label><input type="email" class="form-control" name="email" required></div>
    <div class="col-md-6"><label class="form-label">Employee ID</label><input class="form-control" name="employee_id" required></div>
    <div class="col-md-6"><label class="form-label">Phone</label><input class="form-control" name="phone"></div>
    <div class="col-md-6"><label class="form-label">Department</label><input class="form-control" name="department"></div>
    <?php if ($act === 'add'): ?><div class="col-12 small text-body-secondary">A username and temporary password are generated automatically. The teacher must change it at first login.</div><?php endif; ?>
  </div>
  <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary"><?= $act === 'add' ? 'Create account' : 'Save changes' ?></button></div>
</form></div></div>
<?php endforeach; page_end(); ?>
