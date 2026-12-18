<?php
/* Shared business logic used by Admin, Teacher and Student pages. */

function pct($present, $total) { return $total > 0 ? round($present * 100 / $total, 1) : 0.0; }
function pct_class($p, $total = 1) { return $total == 0 ? 'secondary' : ($p >= MIN_ATTENDANCE ? 'success' : ($p >= 60 ? 'warning' : 'danger')); }

function gen_password() {
    $sets = ['ABCDEFGHJKLMNPQRSTUVWXYZ', 'abcdefghijkmnpqrstuvwxyz', '23456789', '@#$%'];
    $pw = '';
    foreach ($sets as $s) $pw .= $s[random_int(0, strlen($s) - 1)];
    $all = implode('', $sets);
    for ($i = 0; $i < 6; $i++) $pw .= $all[random_int(0, strlen($all) - 1)];
    return str_shuffle($pw);
}

function password_error($p) {
    if (strlen($p) < 8) return 'Password must be at least 8 characters.';
    if (!preg_match('/[A-Z]/', $p) || !preg_match('/[a-z]/', $p) || !preg_match('/\d/', $p))
        return 'Password needs an uppercase letter, a lowercase letter and a number.';
    return null;
}

function unique_username($base) {
    $base = preg_replace('/[^a-z0-9]/', '', strtolower($base)) ?: 'user';
    $u = $base;
    while (q_val("SELECT 1 FROM users WHERE username=?", [$u])) $u = $base . random_int(100, 999);
    return $u;
}

/** Sanitised text input */
function post($k, $max = 120) { return mb_substr(trim((string)((isset($_POST[$k]) ? $_POST[$k] : ''))), 0, $max); }
function get($k, $max = 120) { return mb_substr(trim((string)((isset($_GET[$k]) ? $_GET[$k] : ''))), 0, $max); }
function valid_date($d) { $x = DateTime::createFromFormat('Y-m-d', $d); return $x && $x->format('Y-m-d') === $d; }

/* ---------- academic lookups ---------- */
function semester_options() {
    return q_all("SELECT sem.id, CONCAT(c.code,' – Semester ',sem.semester_no) AS label FROM semesters sem JOIN courses c ON c.id=sem.course_id WHERE c.is_active=1 ORDER BY c.code, sem.semester_no");
}
function division_options() { return q_all("SELECT id, name FROM divisions ORDER BY name"); }

function teacher_assignments($teacher_id) {
    return q_all("SELECT ts.id, ts.subject_id, ts.division_id, s.name AS subject, s.code, c.code AS course, sem.semester_no, d.name AS division
                  FROM teacher_subjects ts
                  JOIN subjects s ON s.id=ts.subject_id AND s.is_active=1
                  JOIN semesters sem ON sem.id=s.semester_id JOIN courses c ON c.id=sem.course_id
                  LEFT JOIN divisions d ON d.id=ts.division_id
                  WHERE ts.teacher_id=? ORDER BY c.code, sem.semester_no, s.name", [$teacher_id]);
}
function assignment_label(array $a) {
    return "{$a['course']} Sem {$a['semester_no']} – {$a['subject']} (" . ((isset($a['division']) ? $a['division'] : 'All divisions')) . ')';
}
function teacher_assignment($teacher_id, $ts_id) {
    foreach (teacher_assignments($teacher_id) as $a) if ((int)$a['id'] === $ts_id) return $a;
    return null;
}

/** Students eligible for a subject (same semester, active, matching division). */
function eligible_students($subject_id, $division_id) {
    $sql = "SELECT st.id, st.enrollment_no, u.full_name, d.name AS division
            FROM students st JOIN users u ON u.id=st.user_id JOIN divisions d ON d.id=st.division_id
            JOIN subjects s ON s.semester_id=st.semester_id
            WHERE s.id=? AND u.is_active=1";
    $p = [$subject_id];
    if ($division_id) { $sql .= " AND st.division_id=?"; $p[] = $division_id; }
    return q_all($sql . " ORDER BY st.enrollment_no", $p);
}
function is_eligible($student_id, $subject_id, $division_id) {
    foreach (eligible_students($subject_id, $division_id) as $s) if ((int)$s['id'] === $student_id) return true;
    return false;
}

/** Close a session; every eligible student without a record becomes Absent. */
function close_session($sid) {
    $s = q_one("SELECT * FROM attendance_sessions WHERE id=?", [$sid]);
    if (!$s || $s['status'] === 'closed') return;
    $pdo = db(); $pdo->beginTransaction();
    try {
        foreach (eligible_students((int)$s['subject_id'], (int)$s['division_id']) as $st) {
            q("INSERT IGNORE INTO attendance (session_id,student_id,status,method,marked_at) VALUES (?,?, 'absent', ?, NOW())",
              [$sid, $st['id'], $s['method']]);
        }
        q("UPDATE attendance_sessions SET status='closed', closed_at=NOW(), token_hash=NULL, token_expires_at=NULL WHERE id=?", [$sid]);
        $pdo->commit();
    } catch (Exception $e) { $pdo->rollBack(); throw $e; }
}
function auto_close_expired() {
    foreach (q_all("SELECT id FROM attendance_sessions WHERE status='open' AND ends_at IS NOT NULL AND ends_at < NOW()") as $r) close_session((int)$r['id']);
}

/* ---------- student statistics ---------- */
function student_subject_stats($student_id) {
    return q_all("SELECT sub.id, sub.name, sub.code, COUNT(a.id) AS total, COALESCE(SUM(a.status='present'),0) AS present
                  FROM students st JOIN subjects sub ON sub.semester_id=st.semester_id AND sub.is_active=1
                  LEFT JOIN attendance_sessions ses ON ses.subject_id=sub.id AND ses.status='closed'
                  LEFT JOIN attendance a ON a.session_id=ses.id AND a.student_id=st.id
                  WHERE st.id=? GROUP BY sub.id, sub.name, sub.code ORDER BY sub.name", [$student_id]);
}
function student_overall(array $subjects) {
    $t = array_sum(array_column($subjects, 'total')); $p = array_sum(array_column($subjects, 'present'));
    return ['total' => (int)$t, 'present' => (int)$p, 'absent' => (int)($t - $p), 'pct' => pct($p, $t)];
}

/* small named callbacks (PHP 5.4 has no arrow functions) */
function sams_is_present($row) { return $row['status'] === 'present'; }
function sams_is_low($s) { return $s['total'] > 0 && pct($s['present'], $s['total']) < MIN_ATTENDANCE; }
function sams_scan_rows($rows) {
    $out = array();
    foreach ($rows as $r) $out[] = array('enr' => $r['enrollment_no'], 'name' => $r['full_name'], 'time' => date('h:i:s A', strtotime($r['marked_at'])));
    return $out;
}
