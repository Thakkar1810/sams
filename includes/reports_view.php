<?php
/* Reports for admin and teacher. $teacher_id limits a teacher to their own subjects. */
function report_types() {
    return array(
    'daily' => 'Daily attendance', 'monthly' => 'Monthly attendance', 'student' => 'Student-wise',
    'subject' => 'Subject-wise', 'course' => 'Course-wise', 'method' => 'Manual vs QR',
);
}

function report_data($type, array $f, $teacher_id) {
    $where = " WHERE 1=1"; $p = [];
    if ($teacher_id) { $where .= " AND ses.subject_id IN (SELECT subject_id FROM teacher_subjects WHERE teacher_id=?)"; $p[] = $teacher_id; }
    if ($f['course']) { $where .= " AND c.id=?"; $p[] = $f['course']; }
    if ($f['semester']) { $where .= " AND sem.semester_no=?"; $p[] = $f['semester']; }
    if ($f['subject']) { $where .= " AND sub.id=?"; $p[] = $f['subject']; }
    if ($f['q'] !== '') { $where .= " AND (st.enrollment_no LIKE ? OR u.full_name LIKE ?)"; $p[] = "%{$f['q']}%"; $p[] = "%{$f['q']}%"; }
    if (valid_date($f['from'])) { $where .= " AND ses.class_date>=?"; $p[] = $f['from']; }
    if (valid_date($f['to'])) { $where .= " AND ses.class_date<=?"; $p[] = $f['to']; }

    // "stu_sem" joins the semester of the SUBJECT (class taught), which is what reports are about.
    $from = " FROM attendance a JOIN attendance_sessions ses ON ses.id=a.session_id AND ses.status='closed'
              JOIN students st ON st.id=a.student_id JOIN users u ON u.id=st.user_id
              JOIN subjects sub ON sub.id=ses.subject_id JOIN semesters sem ON sem.id=sub.semester_id JOIN courses c ON c.id=sem.course_id";
    $cnt = "COUNT(a.id) AS total, SUM(a.status='present') AS present, SUM(a.status='absent') AS absent";
    switch ($type) {
        case 'monthly':
            $h = ['Month', 'Classes', 'Records', 'Present', 'Absent', '%'];
            $sql = "SELECT DATE_FORMAT(ses.class_date,'%Y-%m') AS k, COUNT(DISTINCT ses.id) AS sessions, $cnt $from $where GROUP BY k ORDER BY k DESC"; break;
        case 'student':
            $h = ['Enrollment', 'Student', 'Class', 'Total', 'Present', 'Absent', '%'];
            $sql = "SELECT st.enrollment_no AS k, u.full_name AS name, CONCAT(c.code,' Sem ',sem.semester_no) AS cls, $cnt $from $where GROUP BY st.id, c.code, sem.semester_no ORDER BY st.enrollment_no"; break;
        case 'subject':
            $h = ['Subject', 'Class', 'Classes held', 'Records', 'Present', 'Absent', '%'];
            $sql = "SELECT sub.name AS k, CONCAT(c.code,' Sem ',sem.semester_no) AS cls, COUNT(DISTINCT ses.id) AS sessions, $cnt $from $where GROUP BY sub.id ORDER BY c.code, sem.semester_no, sub.name"; break;
        case 'course':
            $h = ['Course', 'Students', 'Records', 'Present', 'Absent', '%'];
            $sql = "SELECT c.name AS k, COUNT(DISTINCT st.id) AS students, $cnt $from $where GROUP BY c.id ORDER BY c.name"; break;
        case 'method':
            $h = ['Method', 'Classes', 'Records', 'Present', 'Absent', '%'];
            $sql = "SELECT IF(ses.method='qr','QR code','Manual') AS k, COUNT(DISTINCT ses.id) AS sessions, $cnt $from $where GROUP BY ses.method"; break;
        default:
            $h = ['Date', 'Classes', 'Records', 'Present', 'Absent', '%'];
            $sql = "SELECT ses.class_date AS k, COUNT(DISTINCT ses.id) AS sessions, $cnt $from $where GROUP BY ses.class_date ORDER BY ses.class_date DESC";
    }
    $out = [];
    foreach (q_all($sql . " LIMIT 2000", $p) as $r) {
        $pr = (int)$r['present']; $t = (int)$r['total'];
        $k = $type === 'daily' ? date('d M Y', strtotime($r['k'])) : ($type === 'monthly' ? date('F Y', strtotime($r['k'] . '-01')) : $r['k']);
        if ($type === 'student') $row = array($k, $r['name'], $r['cls'], $t, $pr, (int)$r['absent'], pct($pr, $t) . '%');
        elseif ($type === 'subject') $row = array($k, $r['cls'], (int)$r['sessions'], $t, $pr, (int)$r['absent'], pct($pr, $t) . '%');
        elseif ($type === 'course') $row = array($k, (int)$r['students'], $t, $pr, (int)$r['absent'], pct($pr, $t) . '%');
        else $row = array($k, (int)$r['sessions'], $t, $pr, (int)$r['absent'], pct($pr, $t) . '%');
        $out[] = $row;
    }
    return [$h, $out];
}

function render_reports(array $me, $teacher_id) {
    $self = $me['role'] . '/reports.php';
    $type = array_key_exists(get('type'), report_types()) ? get('type') : 'daily';
    $f = ['course' => (int)get('course'), 'semester' => (int)get('semester'), 'subject' => (int)get('subject'),
          'q' => get('q'), 'from' => get('from'), 'to' => get('to')];
    $__rd = report_data($type, $f, $teacher_id); $head = $__rd[0]; $rows = $__rd[1];

    if (get('export') === 'csv') {
        log_activity('report_export', report_types()[$type] . ' CSV');
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="sams_' . $type . '_report_' . date('Ymd') . '.csv"');
        $o = fopen('php://output', 'w'); fwrite($o, "\xEF\xBB\xBF");
        fputcsv($o, $head); foreach ($rows as $r) fputcsv($o, $r); fclose($o); exit;
    }
    $courses = q_all("SELECT id, code FROM courses ORDER BY code");
    $subjects = q_all("SELECT DISTINCT s.id, s.name FROM subjects s " . ($teacher_id ? "JOIN teacher_subjects ts ON ts.subject_id=s.id AND ts.teacher_id=" . (int)$teacher_id : '') . " ORDER BY s.name");
    $qs = http_build_query(array_filter(['type' => $type] + $f));
    ?>
    <div class="no-print">
    <ul class="nav nav-pills mb-3 flex-wrap gap-1">
      <?php foreach (report_types() as $k => $l): ?><li class="nav-item"><a class="nav-link <?= $k === $type ? 'active' : '' ?>" href="<?= url($self) ?>?type=<?= $k ?>"><?= $l ?></a></li><?php endforeach; ?>
    </ul>
    <form class="card card-body mb-3" method="get"><input type="hidden" name="type" value="<?= e($type) ?>">
      <div class="row g-2">
        <div class="col-md-3"><input class="form-control" name="q" value="<?= e($f['q']) ?>" placeholder="Enrollment no. or student name"></div>
        <div class="col-6 col-md-2"><select name="course" class="form-select"><option value="">All courses</option><?php foreach ($courses as $c): ?><option value="<?= $c['id'] ?>" <?= $f['course'] == $c['id'] ? 'selected' : '' ?>><?= e($c['code']) ?></option><?php endforeach; ?></select></div>
        <div class="col-6 col-md-2"><select name="semester" class="form-select"><option value="">All semesters</option><?php for ($i = 1; $i <= 8; $i++): ?><option value="<?= $i ?>" <?= $f['semester'] == $i ? 'selected' : '' ?>>Semester <?= $i ?></option><?php endfor; ?></select></div>
        <div class="col-md-3"><select name="subject" class="form-select"><option value="">All subjects</option><?php foreach ($subjects as $s): ?><option value="<?= $s['id'] ?>" <?= $f['subject'] == $s['id'] ? 'selected' : '' ?>><?= e($s['name']) ?></option><?php endforeach; ?></select></div>
        <div class="col-6 col-md-3"><input type="date" name="from" class="form-control" value="<?= e($f['from']) ?>" title="From date"></div>
        <div class="col-6 col-md-3"><input type="date" name="to" class="form-control" value="<?= e($f['to']) ?>" title="To date"></div>
        <div class="col-md-6 d-flex gap-2 flex-wrap">
          <button class="btn btn-primary"><i class="bi bi-funnel me-1"></i>Apply</button>
          <a class="btn btn-light border" href="<?= url($self) ?>?type=<?= e($type) ?>">Reset</a>
          <a class="btn btn-outline-primary ms-md-auto" href="<?= url($self) ?>?<?= e($qs) ?>&export=csv"><i class="bi bi-filetype-csv me-1"></i>CSV</a>
          <button type="button" class="btn btn-outline-primary" onclick="window.print()"><i class="bi bi-file-earmark-pdf me-1"></i>PDF</button>
        </div>
      </div>
    </form></div>
    <div class="card"><div class="card-header d-flex justify-content-between"><span><?= e(report_types()[$type]) ?> report</span><span class="small text-body-secondary d-none d-print-block">Generated <?= date('d M Y, h:i A') ?> · SAMS</span></div>
    <div class="table-responsive"><table class="table table-hover mb-0"><thead><tr><?php foreach ($head as $h): ?><th><?= e($h) ?></th><?php endforeach; ?></tr></thead><tbody>
      <?php foreach ($rows as $r): ?><tr><?php foreach ($r as $i => $c): $last = $i === count($r) - 1; ?>
        <td><?php if ($last) { $n = (float)$c; echo '<span class="badge text-bg-' . pct_class($n) . '">' . e($c) . '</span>'; } else echo e($c); ?></td><?php endforeach; ?></tr>
      <?php endforeach; if (!$rows): ?><tr><td colspan="<?= count($head) ?>"><div class="empty"><i class="bi bi-bar-chart"></i>No attendance data for these filters yet.</div></td></tr><?php endif; ?>
    </tbody></table></div></div>
    <p class="small text-body-secondary mt-2 no-print">Only closed sessions are counted. To save as PDF, click PDF and choose “Save as PDF” in the print dialog.</p>
    <?php
}
