<?php
require_once __DIR__ . '/../includes/layout.php';
$me = require_role('admin');
$c = [
  'students' => q_val("SELECT COUNT(*) FROM students st JOIN users u ON u.id=st.user_id WHERE u.is_active=1"),
  'teachers' => q_val("SELECT COUNT(*) FROM teachers t JOIN users u ON u.id=t.user_id WHERE u.is_active=1"),
  'subjects' => q_val("SELECT COUNT(*) FROM subjects WHERE is_active=1"),
  'today'    => q_val("SELECT COUNT(*) FROM attendance_sessions WHERE class_date=CURDATE()"),
];
$tot = q_one("SELECT COUNT(a.id) AS t, COALESCE(SUM(a.status='present'),0) AS p FROM attendance a JOIN attendance_sessions s ON s.id=a.session_id AND s.status='closed'");
$overall = pct($tot['p'], $tot['t']);
$days = q_all("SELECT s.class_date d, SUM(a.status='present') p, SUM(a.status='absent') ab FROM attendance a JOIN attendance_sessions s ON s.id=a.session_id AND s.status='closed'
               WHERE s.class_date >= CURDATE() - INTERVAL 6 DAY GROUP BY s.class_date ORDER BY s.class_date");
$methods = q_all("SELECT s.method, COUNT(DISTINCT s.id) n FROM attendance_sessions s WHERE s.status='closed' GROUP BY s.method");
$low = q_all("SELECT st.enrollment_no, u.full_name, COUNT(a.id) t, SUM(a.status='present') p FROM attendance a JOIN attendance_sessions s ON s.id=a.session_id AND s.status='closed'
              JOIN students st ON st.id=a.student_id JOIN users u ON u.id=st.user_id WHERE u.is_active=1 GROUP BY st.id HAVING SUM(a.status='present')*100/COUNT(a.id) < ? ORDER BY SUM(a.status='present')/COUNT(a.id) LIMIT 6", [MIN_ATTENDANCE]);
$recent = q_all("SELECT l.*, u.username FROM activity_logs l LEFT JOIN users u ON u.id=l.user_id ORDER BY l.id DESC LIMIT 6");
page_start('Admin dashboard'); ?>

<div class="hero-banner mb-3 anim-up">
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
    <div>
      <div class="hero-eyebrow"><i class="bi bi-stars"></i> Campus Control Center</div>
      <h3 class="fw-bold mb-1"><?= e(sams_greeting()) ?>, <?= e($me['name']) ?></h3>
      <p class="mb-0 text-white-50 small">Monitor live attendance ratios, spot below-<?= MIN_ATTENDANCE ?>% students early, and manage academics from one place.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
      <a class="btn btn-sm btn-light" href="<?= url('admin/students.php') ?>"><i class="bi bi-mortarboard me-1"></i>Students</a>
      <a class="btn btn-sm btn-light" href="<?= url('admin/reports.php') ?>"><i class="bi bi-bar-chart-line me-1"></i>Reports</a>
      <a class="btn btn-sm btn-primary border-0" href="<?= url('admin/logs.php') ?>"><i class="bi bi-clock-history me-1"></i>Activity logs</a>
    </div>
  </div>
</div>

<div class="row g-3 mb-3">
  <?php
  $cards = [
    ['bi-mortarboard', $c['students'], 'Active students', '', true],
    ['bi-person-workspace', $c['teachers'], 'Active teachers', 'violet', true],
    ['bi-journal-text', $c['subjects'], 'Active subjects', 'amber', true],
    ['bi-calendar-check', $c['today'], 'Classes today', 'teal', true],
    ['bi-percent', $tot['t'] ? $overall . '%' : '–', 'Overall attendance', 'teal', false],
  ];
  foreach ($cards as $__v): list($ic, $n, $l, $cl, $isInt) = $__v; ?>
  <div class="col-6 col-xl"><div class="card stat <?= $cl ?> h-100"><div class="ico"><i class="bi <?= $ic ?>"></i></div><div><div class="num" <?= $isInt ? 'data-count="' . (int)$n . '"' : '' ?>><?= e($n) ?></div><div class="lbl"><?= $l ?></div></div></div></div>
  <?php endforeach; ?>
</div>

<div class="row g-3 mb-3">
  <div class="col-lg-8"><div class="card h-100"><div class="card-header d-flex justify-content-between align-items-center"><span>Last 7 days attendance</span><span class="badge badge-soft-teal">Present vs Absent</span></div><div class="card-body"><canvas id="weekChart" height="110"></canvas></div></div></div>
  <div class="col-lg-4"><div class="card h-100"><div class="card-header d-flex justify-content-between align-items-center"><span>Manual vs QR classes</span><span class="badge badge-soft-indigo">Closed sessions</span></div><div class="card-body d-flex align-items-center justify-content-center"><div style="max-width:240px;width:100%"><canvas id="methodChart"></canvas></div></div></div></div>
</div>

<div class="row g-3">
  <div class="col-lg-6"><div class="card h-100"><div class="card-header d-flex justify-content-between align-items-center"><span>Students below <?= MIN_ATTENDANCE ?>%</span><a class="small text-decoration-none fw-semibold" href="<?= url('admin/reports.php?type=student') ?>">Full report <i class="bi bi-arrow-right"></i></a></div><div class="table-responsive"><table class="table mb-0 align-middle">
    <tbody><?php foreach ($low as $l): $p = pct($l['p'], $l['t']); ?>
      <tr>
        <td><b><?= e($l['enrollment_no']) ?></b> <span class="text-body-secondary"><?= e($l['full_name']) ?></span>
          <div class="mt-1" style="max-width:220px"><?= progress_bar($p, (int)$l['t']) ?></div>
        </td>
        <td class="text-end text-nowrap"><span class="small text-body-secondary me-2"><?= (int)$l['p'] ?>/<?= (int)$l['t'] ?></span><?= pct_badge($p, (int)$l['t']) ?></td>
      </tr>
    <?php endforeach;
    if (!$low): ?><tr><td><div class="empty"><i class="bi bi-emoji-smile"></i>Nobody is below the <?= MIN_ATTENDANCE ?>% limit.</div></td></tr><?php endif; ?></tbody></table></div></div></div>
  <div class="col-lg-6"><div class="card h-100"><div class="card-header d-flex justify-content-between align-items-center"><span>Recent activity</span><a class="small text-decoration-none fw-semibold" href="<?= url('admin/logs.php') ?>">View all <i class="bi bi-arrow-right"></i></a></div><div class="table-responsive"><table class="table mb-0 small align-middle">
    <tbody><?php foreach ($recent as $l): ?>
      <tr>
        <td style="width:24px"><span class="feed-dot"></span></td>
        <td class="text-nowrap text-body-secondary"><?= e(date('d M, h:i A', strtotime($l['created_at']))) ?></td>
        <td><b><?= e((isset($l['username']) ? $l['username'] : '–')) ?></b></td>
        <td><span class="badge text-bg-light border"><?= e($l['action']) ?></span></td>
      </tr>
    <?php endforeach;
    if (!$recent): ?><tr><td colspan="4"><div class="empty"><i class="bi bi-clock-history"></i>No recent activity yet.</div></td></tr><?php endif; ?></tbody></table></div></div></div>
</div>
<?php
$dl = array(); $dp = array(); $da = array();
foreach ($days as $d) { $dl[] = date('D d', strtotime($d['d'])); $dp[] = (int)$d['p']; $da[] = (int)$d['ab']; }
$ml = array(); $mv = array();
foreach ($methods as $m) { $ml[] = ($m['method'] === 'qr') ? 'QR code' : 'Manual'; $mv[] = (int)$m['n']; }
$dl = json_encode($dl); $dp = json_encode($dp); $da = json_encode($da); $ml = json_encode($ml); $mv = json_encode($mv);
page_end("<script>
(function(){
  const t = window.samsChartTheme ? window.samsChartTheme() : {text:'#64748b',grid:'rgba(15,23,42,.06)',present:'#0d9488',absent:'#6366f1',manual:'#4f46e5',qr:'#0d9488'};
  new Chart(document.getElementById('weekChart'),{
    type:'bar',
    data:{labels:$dl,datasets:[
      {label:'Present',data:$dp,backgroundColor:t.present,borderRadius:7,barPercentage:0.72},
      {label:'Absent',data:$da,backgroundColor:t.absent,borderRadius:7,barPercentage:0.72}
    ]},
    options:{
      responsive:true,
      plugins:{legend:{labels:{color:t.text,usePointStyle:true,pointStyle:'circle'}}},
      scales:{
        x:{ticks:{color:t.text},grid:{display:false}},
        y:{beginAtZero:true,ticks:{precision:0,color:t.text},grid:{color:t.grid}}
      }
    }
  });
  new Chart(document.getElementById('methodChart'),{
    type:'doughnut',
    data:{labels:$ml,datasets:[{data:$mv,backgroundColor:[t.manual,t.qr],borderWidth:0,hoverOffset:6}]},
    options:{cutout:'66%',plugins:{legend:{position:'bottom',labels:{color:t.text,usePointStyle:true,pointStyle:'circle',padding:16}}}}
  });
})();
</script>"); ?>
