<?php
/* Shared profile page. Admin & teacher can edit their name/email/phone; students view only. Everyone can change password. */
function render_profile(array $me) {
    $u = q_one("SELECT * FROM users WHERE id=?", [$me['id']]);
    $extra = null;
    if ($me['role'] === 'teacher') $extra = q_one("SELECT employee_id, phone, department FROM teachers WHERE user_id=?", [$me['id']]);
    if ($me['role'] === 'student') $extra = q_one("SELECT st.enrollment_no, st.phone, c.name AS course, sem.semester_no, d.name AS division
        FROM students st JOIN semesters sem ON sem.id=st.semester_id JOIN courses c ON c.id=sem.course_id JOIN divisions d ON d.id=st.division_id WHERE st.user_id=?", [$me['id']]);

    if (is_post() && $me['role'] !== 'student') {
        csrf_check();
        $email = strtolower(post('email'));
        if (post('full_name') === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) flash('danger', 'Enter your name and a valid email.');
        else {
            try {
                q("UPDATE users SET full_name=?, email=? WHERE id=?", [post('full_name'), $email, $me['id']]);
                if ($me['role'] === 'teacher') q("UPDATE teachers SET phone=? WHERE user_id=?", [post('phone', 20) ?: null, $me['id']]);
                $_SESSION['user']['name'] = post('full_name');
                log_activity('profile_updated', 'Profile details changed'); flash('success', 'Profile updated.');
            } catch (PDOException $ex) { flash('danger', 'That email is already used by another account.'); }
        }
        redirect($me['role'] . '/profile.php');
    }
    $ro = $me['role'] === 'student';
    ?>
    <div class="row g-3">
      <div class="col-lg-7"><div class="card"><div class="card-header">Personal details</div>
        <form method="post" class="card-body row g-3"><?= csrf_field() ?>
          <div class="col-md-6"><label class="form-label">Full name</label><input class="form-control" name="full_name" value="<?= e($u['full_name']) ?>" <?= $ro ? 'readonly' : 'required' ?>></div>
          <div class="col-md-6"><label class="form-label">Username</label><input class="form-control" value="<?= e($u['username']) ?>" readonly></div>
          <div class="col-md-6"><label class="form-label">Email</label><input class="form-control" type="email" name="email" value="<?= e($u['email']) ?>" <?= $ro ? 'readonly' : 'required' ?>></div>
          <div class="col-md-6"><label class="form-label">Role</label><input class="form-control text-capitalize" value="<?= e($u['role']) ?>" readonly></div>
          <?php if ($extra): foreach ($extra as $k => $v): if ($k === 'phone') { ?>
            <div class="col-md-6"><label class="form-label">Phone</label><input class="form-control" name="phone" value="<?= e($v) ?>" <?= $ro ? 'readonly' : '' ?>></div>
          <?php } else { ?>
            <div class="col-md-6"><label class="form-label"><?= e(ucwords(str_replace('_', ' ', $k))) ?></label><input class="form-control" value="<?= e($v) ?>" readonly></div>
          <?php } endforeach; endif; ?>
          <div class="col-12 small text-body-secondary">Last sign-in: <?= $u['last_login'] ? e(date('d M Y, h:i A', strtotime($u['last_login']))) : '–' ?><?= $ro ? ' · Ask the administrator to correct any detail.' : '' ?></div>
          <?php if (!$ro): ?><div class="col-12"><button class="btn btn-primary">Save profile</button></div><?php endif; ?>
        </form></div></div>
      <div class="col-lg-5"><div class="card"><div class="card-header">Security</div><div class="card-body">
        <p class="text-body-secondary">Use a strong password you don't use elsewhere.</p>
        <a class="btn btn-outline-primary" href="<?= url('change_password.php') ?>"><i class="bi bi-key me-1"></i>Change password</a></div></div></div>
    </div>
    <?php
}
