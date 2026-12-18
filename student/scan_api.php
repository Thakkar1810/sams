<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
$me = require_role('student');
if (!is_post()) json_out(['ok' => false, 'message' => 'POST required.']);
csrf_check();

$fail = function ($m, $why = '') use ($me) {
    if ($why) log_activity('qr_scan_rejected', $why);
    json_out(['ok' => false, 'message' => $m]);
};
try {
    auto_close_expired();
    $data = json_decode(post('payload', 500), true);
    if (!is_array($data) || !isset($data['s'], $data['t']) || !is_string($data['t']) || !ctype_xdigit($data['t'])) $fail('This is not a SAMS attendance QR code.', 'Malformed QR payload');
    $sid = (int)$data['s'];
    $ses = q_one("SELECT ses.*, s.name AS subject FROM attendance_sessions ses JOIN subjects s ON s.id=ses.subject_id WHERE ses.id=?", [$sid]);
    if (!$ses || $ses['method'] !== 'qr' || $ses['status'] !== 'open') $fail('This attendance session is closed or invalid.');
    if ($ses['ends_at'] && strtotime($ses['ends_at']) < time()) $fail('This attendance session has ended.');
    if (!$ses['token_hash'] || !$ses['token_expires_at'] || strtotime($ses['token_expires_at']) < time()) $fail('This QR code has expired. Scan the new code on the screen.');
    if (!hash_equals($ses['token_hash'], hash('sha256', $data['t']))) $fail('This QR code is no longer valid. Scan the latest code on the screen.', "Invalid token for session #$sid");
    if (!is_eligible((int)$me['pid'], (int)$ses['subject_id'], $ses['division_id'] ? (int)$ses['division_id'] : null)) $fail('You are not enrolled in this class, so attendance cannot be marked.', "Ineligible student for session #$sid");
    try {
        q("INSERT INTO attendance (session_id,student_id,status,method,marked_by) VALUES (?,?, 'present','qr',?)", [$sid, $me['pid'], $me['id']]);
    } catch (PDOException $e) {
        if ($e->getCode() == 23000) $fail('Your attendance is already marked for this class.');
        throw $e;
    }
    log_activity('qr_attendance', "Marked present · {$ses['subject']} · session #$sid");
    json_out(['ok' => true, 'message' => 'Attendance marked.', 'subject' => $ses['subject'], 'session' => $ses['session_label'], 'time' => date('d M Y, h:i:s A')]);
} catch (Exception $e) {
    json_out(['ok' => false, 'message' => 'Something went wrong. Please try again.']);
}
