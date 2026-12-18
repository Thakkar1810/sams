<?php
require_once __DIR__ . '/../includes/layout.php';
$me = require_role('admin');

if (is_post()) {
    csrf_check();
    $act = post('action'); $id = (int)post('id');
    try {
        switch ($act) {
            case 'course_add':  q("INSERT INTO courses (name,code) VALUES (?,?)", [post('name'), strtoupper(post('code', 20))]); break;
            case 'course_edit': q("UPDATE courses SET name=?, code=? WHERE id=?", [post('name'), strtoupper(post('code', 20)), $id]); break;
            case 'course_toggle': q("UPDATE courses SET is_active=1-is_active WHERE id=?", [$id]); break;
            case 'course_del':  q("DELETE FROM courses WHERE id=?", [$id]); break;
            case 'sem_add':     q("INSERT INTO semesters (course_id,semester_no) VALUES (?,?)", [(int)post('course_id'), (int)post('semester_no')]); break;
            case 'sem_del':     q("DELETE FROM semesters WHERE id=?", [$id]); break;
            case 'div_add':     q("INSERT INTO divisions (name) VALUES (?)", [strtoupper(post('name', 20))]); break;
            case 'div_del':     q("DELETE FROM divisions WHERE id=?", [$id]); break;
            case 'sub_add':     q("INSERT INTO subjects (semester_id,name,code) VALUES (?,?,?)", [(int)post('semester_id'), post('name'), strtoupper(post('code', 30))]); break;
            case 'sub_edit':    q("UPDATE subjects SET name=?, code=?, semester_id=? WHERE id=?", [post('name'), strtoupper(post('code', 30)), (int)post('semester_id'), $id]); break;
            case 'sub_toggle':  q("UPDATE subjects SET is_active=1-is_active WHERE id=?", [$id]); break;
            case 'sub_del':     q("DELETE FROM subjects WHERE id=?", [$id]); break;
        }
        log_activity('academics_' . $act, 'ID ' . $id . ' ' . post('name'));
        flash('success', 'Saved.');
    } catch (PDOException $ex) {
        flash('danger', $ex->getCode() == 23000
            ? 'That value already exists, or the item is in use and cannot be deleted. Deactivate it instead.' : 'Database error. Please try again.');
    }
    redirect('admin/academics.php');
}

$courses = q_all("SELECT * FROM courses ORDER BY code");
$sems = q_all("SELECT sem.id, sem.semester_no, c.code FROM semesters sem JOIN courses c ON c.id=sem.course_id ORDER BY c.code, sem.semester_no");
$divs = division_options();
$subs = q_all("SELECT s.*, sem.semester_no, c.code AS course FROM subjects s JOIN semesters sem ON sem.id=s.semester_id JOIN courses c ON c.id=sem.course_id ORDER BY c.code, sem.semester_no, s.name");
$semOpts = semester_options();

function mini_form($act, $id, $text, $confirm, $cls = 'danger', $icon = 'trash') {
    echo '<form method="post" class="d-inline" data-confirm="' . e($confirm) . '">' . csrf_field()
       . '<input type="hidden" name="action" value="' . $act . '"><input type="hidden" name="id" value="' . $id . '">'
       . '<button class="btn btn-sm btn-outline-' . $cls . '" title="' . e($text) . '"><i class="bi bi-' . $icon . '"></i></button></form> ';
}
page_start('Academic setup'); ?>
<ul class="nav nav-pills mb-3 gap-1" role="tablist">
  <?php foreach (['courses' => 'Courses', 'semesters' => 'Semesters', 'divisions' => 'Divisions', 'subjects' => 'Subjects'] as $k => $l): ?>
    <li class="nav-item"><button class="nav-link <?= $k === 'courses' ? 'active' : '' ?>" data-bs-toggle="pill" data-bs-target="#t-<?= $k ?>"><?= $l ?></button></li>
  <?php endforeach; ?>
</ul>
<div class="tab-content">
<div class="tab-pane fade show active" id="t-courses"><div class="row g-3">
  <div class="col-lg-4"><div class="card"><div class="card-header">Add course</div><form method="post" class="card-body"><?= csrf_field() ?><input type="hidden" name="action" value="course_add">
    <div class="mb-2"><label class="form-label">Course name</label><input class="form-control" name="name" required placeholder="Bachelor of Computer Applications"></div>
    <div class="mb-3"><label class="form-label">Code</label><input class="form-control" name="code" required placeholder="BCA"></div><button class="btn btn-primary">Add course</button></form></div></div>
  <div class="col-lg-8"><div class="card"><div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Code</th><th>Name</th><th>Status</th><th class="text-end">Actions</th></tr></thead><tbody>
  <?php foreach ($courses as $c): ?><tr><td><b><?= e($c['code']) ?></b></td><td><?= e($c['name']) ?></td><td><span class="badge text-bg-<?= $c['is_active'] ? 'success' : 'secondary' ?>"><?= $c['is_active'] ? 'Active' : 'Inactive' ?></span></td>
    <td class="text-end text-nowrap"><button class="btn btn-sm btn-outline-primary" data-edit="#courseEdit" data-id="<?= $c['id'] ?>" data-name="<?= e($c['name']) ?>" data-code="<?= e($c['code']) ?>"><i class="bi bi-pencil"></i></button>
    <?php mini_form('course_toggle', $c['id'], 'Toggle', 'Change active status of ' . $c['code'] . '?', 'secondary', 'toggle-on'); mini_form('course_del', $c['id'], 'Delete', 'Delete ' . $c['code'] . '? Only possible if nothing uses it.'); ?></td></tr><?php endforeach; ?>
  </tbody></table></div></div></div></div></div>

<div class="tab-pane fade" id="t-semesters"><div class="row g-3">
  <div class="col-lg-4"><div class="card"><div class="card-header">Add semester</div><form method="post" class="card-body"><?= csrf_field() ?><input type="hidden" name="action" value="sem_add">
    <div class="mb-2"><label class="form-label">Course</label><select class="form-select" name="course_id" required><?php foreach ($courses as $c): ?><option value="<?= $c['id'] ?>"><?= e($c['code']) ?></option><?php endforeach; ?></select></div>
    <div class="mb-3"><label class="form-label">Semester number</label><input type="number" min="1" max="12" class="form-control" name="semester_no" required></div><button class="btn btn-primary">Add semester</button></form></div></div>
  <div class="col-lg-8"><div class="card"><div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Course</th><th>Semester</th><th class="text-end">Actions</th></tr></thead><tbody>
  <?php foreach ($sems as $s): ?><tr><td><?= e($s['code']) ?></td><td>Semester <?= (int)$s['semester_no'] ?></td><td class="text-end"><?php mini_form('sem_del', $s['id'], 'Delete', 'Delete this semester?'); ?></td></tr><?php endforeach; ?>
  </tbody></table></div></div></div></div></div>

<div class="tab-pane fade" id="t-divisions"><div class="row g-3">
  <div class="col-lg-4"><div class="card"><div class="card-header">Add division</div><form method="post" class="card-body"><?= csrf_field() ?><input type="hidden" name="action" value="div_add">
    <div class="mb-3"><label class="form-label">Division name</label><input class="form-control" name="name" required placeholder="C"></div><button class="btn btn-primary">Add division</button></form></div></div>
  <div class="col-lg-8"><div class="card"><div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Division</th><th class="text-end">Actions</th></tr></thead><tbody>
  <?php foreach ($divs as $d): ?><tr><td><?= e($d['name']) ?></td><td class="text-end"><?php mini_form('div_del', $d['id'], 'Delete', 'Delete division ' . $d['name'] . '?'); ?></td></tr><?php endforeach; ?>
  </tbody></table></div></div></div></div></div>

<div class="tab-pane fade" id="t-subjects"><div class="row g-3">
  <div class="col-lg-4"><div class="card"><div class="card-header">Add subject</div><form method="post" class="card-body"><?= csrf_field() ?><input type="hidden" name="action" value="sub_add">
    <div class="mb-2"><label class="form-label">Course &amp; semester</label><select class="form-select" name="semester_id" required><?php foreach ($semOpts as $s): ?><option value="<?= $s['id'] ?>"><?= e($s['label']) ?></option><?php endforeach; ?></select></div>
    <div class="mb-2"><label class="form-label">Subject name</label><input class="form-control" name="name" required></div>
    <div class="mb-3"><label class="form-label">Subject code</label><input class="form-control" name="code" required placeholder="101030503"></div><button class="btn btn-primary">Add subject</button></form></div></div>
  <div class="col-lg-8"><div class="card"><div class="p-2"><input class="form-control" placeholder="Search subjects…" data-filter="#subTbl"></div><div class="table-responsive"><table class="table align-middle mb-0" id="subTbl"><thead><tr><th>Code</th><th>Subject</th><th>Class</th><th>Status</th><th class="text-end">Actions</th></tr></thead><tbody>
  <?php foreach ($subs as $s): ?><tr><td><?= e($s['code']) ?></td><td><?= e($s['name']) ?></td><td><?= e($s['course']) ?> Sem <?= (int)$s['semester_no'] ?></td>
    <td><span class="badge text-bg-<?= $s['is_active'] ? 'success' : 'secondary' ?>"><?= $s['is_active'] ? 'Active' : 'Inactive' ?></span></td>
    <td class="text-end text-nowrap"><button class="btn btn-sm btn-outline-primary" data-edit="#subEdit" data-id="<?= $s['id'] ?>" data-name="<?= e($s['name']) ?>" data-code="<?= e($s['code']) ?>" data-semester_id="<?= $s['semester_id'] ?>"><i class="bi bi-pencil"></i></button>
    <?php mini_form('sub_toggle', $s['id'], 'Toggle', 'Change active status of ' . $s['name'] . '?', 'secondary', 'toggle-on'); mini_form('sub_del', $s['id'], 'Delete', 'Delete ' . $s['name'] . '? Only possible if nothing uses it.'); ?></td></tr><?php endforeach; ?>
  </tbody></table></div></div></div></div></div>
</div>

<div class="modal fade" id="courseEdit" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><form method="post" class="modal-content"><?= csrf_field() ?><input type="hidden" name="action" value="course_edit"><input type="hidden" name="id">
  <div class="modal-header"><h5 class="modal-title">Edit course</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body"><label class="form-label">Name</label><input class="form-control mb-2" name="name" required><label class="form-label">Code</label><input class="form-control" name="code" required></div>
  <div class="modal-footer"><button class="btn btn-primary">Save</button></div></form></div></div>
<div class="modal fade" id="subEdit" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><form method="post" class="modal-content"><?= csrf_field() ?><input type="hidden" name="action" value="sub_edit"><input type="hidden" name="id">
  <div class="modal-header"><h5 class="modal-title">Edit subject</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body"><label class="form-label">Course &amp; semester</label><select class="form-select mb-2" name="semester_id"><?php foreach ($semOpts as $s): ?><option value="<?= $s['id'] ?>"><?= e($s['label']) ?></option><?php endforeach; ?></select>
    <label class="form-label">Name</label><input class="form-control mb-2" name="name" required><label class="form-label">Code</label><input class="form-control" name="code" required></div>
  <div class="modal-footer"><button class="btn btn-primary">Save</button></div></form></div></div>
<?php page_end(); ?>
