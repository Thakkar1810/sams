<?php
require_once __DIR__ . '/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_name('SAMSSESSID');
    session_set_cookie_params(0, '/', '', !empty($_SERVER['HTTPS']), true);
    session_start();
}

/* ---------- small helpers ---------- */
function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function url($p = '') { return BASE_URL . '/' . ltrim($p, '/'); }
function redirect($p) { header('Location: ' . url($p)); exit; }
function is_post() { return $_SERVER['REQUEST_METHOD'] === 'POST'; }
function client_ip() { return (isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : ''); }

function flash($type, $msg) { $_SESSION['flash'][] = [$type, $msg]; }
function render_flash() {
    $__fl = isset($_SESSION['flash']) ? $_SESSION['flash'] : array();
    foreach ($__fl as $__f) {
        $t = $__f[0]; $m = $__f[1];
        echo '<div class="alert alert-' . e($t) . ' alert-dismissible fade show" role="alert">' . e($m)
           . '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
    }
    unset($_SESSION['flash']);
}

/* ---------- CSRF ---------- */
function csrf_token() {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field() { return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'; }
function csrf_check() {
    $sent = isset($_POST['csrf']) ? $_POST['csrf'] : (isset($_SERVER['HTTP_X_CSRF_TOKEN']) ? $_SERVER['HTTP_X_CSRF_TOKEN'] : '');
    if (!hash_equals(csrf_token(), (string)$sent)) {
        http_response_code(419);
        if (isset($_SERVER['HTTP_X_CSRF_TOKEN'])) json_out(['ok' => false, 'message' => 'Session expired. Refresh the page.']);
        die('Invalid or expired form token. Go back, refresh the page and try again.');
    }
}
function json_out(array $d) { header('Content-Type: application/json'); echo json_encode($d); exit; }

/* ---------- activity log ---------- */
function log_activity($action, $details = '', $uid = null) {
    if ($uid === null) $uid = isset($_SESSION['user']['id']) ? $_SESSION['user']['id'] : null;
    q("INSERT INTO activity_logs (user_id, action, details, ip_address) VALUES (?,?,?,?)",
      [$uid, $action, mb_substr($details, 0, 250), client_ip()]);
}

/* ---------- login / logout ---------- */
function login_user(array $u) {
    session_regenerate_id(true);
    $pid = null;
    if ($u['role'] === 'teacher') $pid = q_val("SELECT id FROM teachers WHERE user_id=?", [$u['id']]);
    if ($u['role'] === 'student') $pid = q_val("SELECT id FROM students WHERE user_id=?", [$u['id']]);
    $_SESSION['user'] = ['id' => (int)$u['id'], 'role' => $u['role'], 'name' => $u['full_name'],
                         'username' => $u['username'], 'pid' => $pid ? (int)$pid : null];
    $_SESSION['must_change'] = (int)$u['must_change_password'];
    q("UPDATE users SET last_login=NOW() WHERE id=?", [$u['id']]);
    log_activity('login', 'Signed in as ' . $u['role'], (int)$u['id']);
}

function remember_issue($uid) {
    $sel = bin2hex(random_bytes(9)); $val = bin2hex(random_bytes(32));
    q("INSERT INTO remember_tokens (user_id,selector,validator_hash,expires_at) VALUES (?,?,?,?)",
      [$uid, $sel, hash('sha256', $val), date('Y-m-d H:i:s', time() + 30 * 86400)]);
    setcookie('sams_rm', "$sel:$val", time() + 30 * 86400, '/', '', !empty($_SERVER['HTTPS']), true);
}

function remember_try() {
    if (!empty($_SESSION['user']) || empty($_COOKIE['sams_rm'])) return;
    $__c = array_pad(explode(':', $_COOKIE['sams_rm'], 2), 2, ''); $sel = $__c[0]; $val = $__c[1];
    $r = q_one("SELECT t.*, u.* , t.id AS token_id FROM remember_tokens t JOIN users u ON u.id=t.user_id
                WHERE t.selector=? AND t.expires_at>NOW() AND u.is_active=1", [$sel]);
    if ($r && hash_equals($r['validator_hash'], hash('sha256', $val))) {
        $r['id'] = $r['user_id'];
        login_user($r);
    } else {
        setcookie('sams_rm', '', time() - 3600, '/');
    }
}

function logout_user() {
    if (!empty($_COOKIE['sams_rm'])) {
        $sel = explode(':', $_COOKIE['sams_rm'])[0];
        q("DELETE FROM remember_tokens WHERE selector=?", [$sel]);
        setcookie('sams_rm', '', time() - 3600, '/');
    }
    if (!empty($_SESSION['user'])) log_activity('logout');
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

function current_user() { return (isset($_SESSION['user']) ? $_SESSION['user'] : null); }
function dashboard_for($role) { return $role . '/dashboard.php'; }

/** Guard for every protected page. */
function require_role($role) {
    remember_try();
    $u = current_user();
    if (!$u) redirect('index.php');

    // Re-check the account on every request so deactivation takes effect immediately.
    $row = q_one("SELECT is_active, must_change_password FROM users WHERE id=?", [$u['id']]);
    if (!$row || !$row['is_active']) { logout_user(); session_start(); flash('warning', 'Your account is inactive. Contact the administrator.'); redirect('index.php'); }
    $_SESSION['must_change'] = (int)$row['must_change_password'];

    if ($_SESSION['must_change'] && basename($_SERVER['SCRIPT_NAME']) !== 'change_password.php') redirect('change_password.php');

    if ($role !== '*' && $u['role'] !== $role) {
        log_activity('unauthorized_access', 'Tried to open ' . $_SERVER['SCRIPT_NAME']);
        http_response_code(403);
        die('<div style="font-family:sans-serif;text-align:center;margin-top:15vh"><h2>403 – Access denied</h2><p>You do not have permission to view this page.</p><a href="' . e(url(dashboard_for($u['role']))) . '">Back to my dashboard</a></div>');
    }
    return $u;
}
