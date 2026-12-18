<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
$me = require_role('teacher'); $tid = $me['pid'];
if (!is_post()) json_out(['ok' => false, 'message' => 'POST required.']);
csrf_check();
auto_close_expired();
$act = post('action');

function own_session($tid, $sid) { return q_one("SELECT * FROM attendance_sessions WHERE id=? AND teacher_id=? AND method='qr'", [$sid, $tid]); }
function new_token($sid, $interval) {
    $token = bin2hex(random_bytes(24));
    $exp = date('Y-m-d H:i:s', time() + $interval + 3);          // +3 s allowance for phone/network delay
    q("UPDATE attendance_sessions SET token_hash=?, token_expires_at=? WHERE id=? AND status='open'", [hash('sha256', $token), $exp, $sid]);
    return ['token' => $token, 'expires_in' => $interval];
}

try {
    if ($act === 'start') {
        $a = teacher_assignment($tid, (int)post('ts'));
        $date = post('class_date'); $label = post('session_label', 60);
        $interval = max(10, min(120, (int)post('interval') ?: QR_DEFAULT_INTERVAL));
        $minutes = max(1, min(180, (int)post('duration') ?: QR_DEFAULT_DURATION));
        if (!$a || !valid_date($date) || $date > date('Y-m-d') || $label === '') json_out(['ok' => false, 'message' => 'Choose a subject, a valid date and a session name.']);
        if (q_val("SELECT 1 FROM attendance_sessions WHERE teacher_id=? AND status='open'", [$tid])) json_out(['ok' => false, 'message' => 'You already have an open QR session. Close it first.']);
        $div = (int)$a['division_id'];
        if (q_val("SELECT 1 FROM attendance_sessions WHERE subject_id=? AND class_date=? AND session_label=? AND division_id=?", [$a['subject_id'], $date, $label, $div]))
            json_out(['ok' => false, 'message' => 'Attendance for this subject, date and session already exists. Use a different session name or edit it from Records.']);
        q("INSERT INTO attendance_sessions (subject_id,teacher_id,division_id,class_date,session_label,method,qr_interval,ends_at,status)
           VALUES (?,?,?,?,?,'qr',?,?, 'open')", [$a['subject_id'], $tid, $div, $date, $label, $interval, date('Y-m-d H:i:s', time() + $minutes * 60)]);
        $sid = (int)db()->lastInsertId();
        log_activity('qr_session_started', "{$a['subject']} · $date · $label");
        json_out(['ok' => true, 'session_id' => $sid]);
    }
    $sid = (int)post('session_id'); $s = own_session($tid, $sid);
    if (!$s) json_out(['ok' => false, 'message' => 'Session not found.']);

    if ($act === 'refresh') {
        if ($s['status'] !== 'open') json_out(['ok' => false, 'closed' => true, 'message' => 'Session closed.']);
        json_out(['ok' => true] + new_token($sid, (int)$s['qr_interval']) + ['session_id' => $sid]);
    }
    if ($act === 'close') {
        close_session($sid); log_activity('qr_session_closed', "Session #$sid");
        json_out(['ok' => true]);
    }
    if ($act === 'status') {
        $rows = q_all("SELECT st.enrollment_no, u.full_name, a.marked_at FROM attendance a JOIN students st ON st.id=a.student_id JOIN users u ON u.id=st.user_id
                       WHERE a.session_id=? AND a.status='present' ORDER BY a.marked_at DESC", [$sid]);
        $total = count(eligible_students((int)$s['subject_id'], (int)$s['division_id']));
        $seconds = $s['ends_at'] ? max(0, strtotime($s['ends_at']) - time()) : 0;
        json_out(['ok' => true, 'status' => $s['status'], 'present' => count($rows), 'total' => $total, 'seconds_left' => $seconds,
                  'students' => sams_scan_rows(array_slice($rows, 0, 50))]);
    }
    json_out(['ok' => false, 'message' => 'Unknown action.']);
} catch (Exception $e) {
    json_out(['ok' => false, 'message' => 'Server error. Please try again.']);
}
