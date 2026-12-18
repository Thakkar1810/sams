<?php
require_once __DIR__ . '/../includes/layout.php';
$me = require_role('student'); $sid = $me['pid'];
$view = in_array(get('view'), ['subject', 'daily', 'monthly', 'history'], true) ? get('view') : 'subject';
$date = valid_date(get('date')) ? get('date') : date('Y-m-d');
$month = preg_match('/^\d{4}-\d{2}$/', get('month')) ? get('month') : date('Y-m');
$base = "SELECT a.status, a.method, a.marked_at, ses.class_date, ses.session_label, s.name AS subject
         FROM attendance a JOIN attendance_sessions ses ON ses.id=a.session_id AND ses.status='closed' JOIN subjects s ON s.id=ses.subject_id WHERE a.student_id=?";
$subjects = student_subject_stats($sid); $o = student_overall($subjects);
page_start('My attendance'); ?>
<ul class="nav nav-pills mb-3 gap-1 flex-wrap">
  <?php foreach (['subject' => 'Subject-wise', 'daily' => 'Daily', 'monthly' => 'Monthly', 'history' => 'History'] as $k => $l): ?><li class="nav-item"><a class="nav-link <?= $view === $k ? 'active' : '' ?>" href="?view=<?= $k ?>"><?= $l ?></a></li><?php endforeach; ?>
</ul>
<?php if ($view === 'subject'): ?>
<div class="card"><div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Subject</th><th>Classes</th><th>Present</th><th>Absent</th><th style="min-width:180px">Attendance</th></tr></thead><tbody>
<?php foreach ($subjects as $s): $p = pct($s['present'], $s['total']); ?><tr><td><b><?= e($s['name']) ?></b></td><td><?= (int)$s['total'] ?></td><td><?= (int)$s['present'] ?></td><td><?= (int)($s['total'] - $s['present']) ?></td><td><?= pct_badge($p, (int)$s['total']) ?><?= progress_bar($p, (int)$s['total']) ?></td></tr><?php endforeach; ?>
<tr class="table-active"><td><b>Overall</b></td><td><b><?= $o['total'] ?></b></td><td><b><?= $o['present'] ?></b></td><td><b><?= $o['absent'] ?></b></td><td><?= pct_badge($o['pct'], $o['total']) ?></td></tr></tbody></table></div></div>
<?php elseif ($view === 'daily'): $rows = q_all($base . " AND ses.class_date=? ORDER BY ses.id", [$sid, $date]); ?>
<form class="d-flex gap-2 mb-3" method="get"><input type="hidden" name="view" value="daily"><input type="date" name="date" class="form-control w-auto" value="<?= e($date) ?>" max="<?= date('Y-m-d') ?>"><button class="btn btn-primary">Show</button></form>
<div class="card"><div class="table-responsive"><table class="table mb-0"><thead><tr><th>Subject</th><th>Session</th><th>Status</th><th>Marked via</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td><?= e($r['subject']) ?></td><td><?= e($r['session_label']) ?></td><td><span class="badge text-bg-<?= $r['status'] === 'present' ? 'success' : 'danger' ?>"><?= e(ucfirst($r['status'])) ?></span></td><td><?= $r['method'] === 'qr' ? 'QR code' : 'Teacher' ?></td></tr><?php endforeach;
if (!$rows): ?><tr><td colspan="4"><div class="empty"><i class="bi bi-calendar-x"></i>No classes recorded on this day.</div></td></tr><?php endif; ?></tbody></table></div></div>
<?php elseif ($view === 'monthly'): $rows = q_all($base . " AND DATE_FORMAT(ses.class_date,'%Y-%m')=? ORDER BY ses.class_date, ses.id", [$sid, $month]);
  $mp = count(array_filter($rows, 'sams_is_present')); ?>
<form class="d-flex gap-2 mb-3" method="get"><input type="hidden" name="view" value="monthly"><input type="month" name="month" class="form-control w-auto" value="<?= e($month) ?>"><button class="btn btn-primary">Show</button></form>
<div class="row g-3 mb-3"><div class="col-4"><div class="card stat"><div><div class="num"><?= count($rows) ?></div><div class="lbl">Classes</div></div></div></div><div class="col-4"><div class="card stat teal"><div><div class="num"><?= $mp ?></div><div class="lbl">Present</div></div></div></div><div class="col-4"><div class="card stat"><div><div class="num"><?= count($rows) ? pct($mp, count($rows)) . '%' : '–' ?></div><div class="lbl">This month</div></div></div></div></div>
<div class="card"><div class="table-responsive"><table class="table mb-0"><thead><tr><th>Date</th><th>Subject</th><th>Session</th><th>Status</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td><?= e(date('D, d M', strtotime($r['class_date']))) ?></td><td><?= e($r['subject']) ?></td><td><?= e($r['session_label']) ?></td><td><span class="badge text-bg-<?= $r['status'] === 'present' ? 'success' : 'danger' ?>"><?= e(ucfirst($r['status'])) ?></span></td></tr><?php endforeach;
if (!$rows): ?><tr><td colspan="4"><div class="empty"><i class="bi bi-calendar-x"></i>No classes recorded this month.</div></td></tr><?php endif; ?></tbody></table></div></div>
<?php else: $rows = q_all($base . " ORDER BY ses.class_date DESC, ses.id DESC LIMIT 500", [$sid]); ?>
<div class="card"><div class="p-2"><input class="form-control" placeholder="Search history…" data-filter="#tbl"></div><div class="table-responsive"><table class="table mb-0" id="tbl"><thead><tr><th>Date</th><th>Subject</th><th>Session</th><th>Status</th><th>Marked via</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td><?= e(date('d M Y', strtotime($r['class_date']))) ?></td><td><?= e($r['subject']) ?></td><td><?= e($r['session_label']) ?></td><td><span class="badge text-bg-<?= $r['status'] === 'present' ? 'success' : 'danger' ?>"><?= e(ucfirst($r['status'])) ?></span></td><td><?= $r['method'] === 'qr' ? 'QR code' : 'Teacher' ?></td></tr><?php endforeach;
if (!$rows): ?><tr><td colspan="5"><div class="empty"><i class="bi bi-clock-history"></i>Your attendance history will appear here.</div></td></tr><?php endif; ?></tbody></table></div></div>
<?php endif; page_end(); ?>
