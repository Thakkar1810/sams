<?php
/* SAMS environment check – open http://localhost/sams/check.php once to see if the PC is ready.
   (You can delete this file afterwards.) */
require_once dirname(__FILE__) . '/config/config.php';
$rows = array();
$rows[] = array('PHP version (needs 5.4 or newer)', PHP_VERSION, version_compare(PHP_VERSION, '5.4.0', '>='));
$rows[] = array('PDO extension', extension_loaded('pdo') ? 'enabled' : 'MISSING', extension_loaded('pdo'));
$rows[] = array('pdo_mysql extension', extension_loaded('pdo_mysql') ? 'enabled' : 'MISSING – WAMP menu > PHP > PHP extensions > tick php_pdo_mysql', extension_loaded('pdo_mysql'));
$rows[] = array('openssl extension (secure random)', extension_loaded('openssl') ? 'enabled' : 'missing (SAMS will use a weaker fallback)', true);
$rows[] = array('mbstring extension', extension_loaded('mbstring') ? 'enabled' : 'missing (SAMS has a fallback)', true);
$rows[] = array('Detected URL folder', BASE_URL ? BASE_URL : '/', true);
$dbMsg = ''; $dbOk = false;
if (extension_loaded('pdo_mysql')) {
    try {
        $p = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8', DB_USER, DB_PASS);
        $n = $p->query("SELECT COUNT(*) FROM users")->fetchColumn();
        $dbMsg = 'connected, ' . $n . ' user(s) found'; $dbOk = true;
    } catch (Exception $e) {
        $dbMsg = 'FAILED: ' . $e->getMessage() . ' – start MySQL, then import sql/sams.sql in phpMyAdmin';
    }
}
$rows[] = array('Database ' . DB_NAME, $dbMsg ? $dbMsg : 'not tested', $dbOk);
?><!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>SAMS · Environment Check</title>
<link rel="icon" type="image/svg+xml" href="<?= htmlspecialchars(BASE_URL . '/assets/img/icon.svg') ?>">
<script>(function(){var t=localStorage.getItem("sams-theme");if(t!=="dark"&&t!=="light"){t=(window.matchMedia&&window.matchMedia("(prefers-color-scheme: dark)").matches)?"dark":"light";}document.documentElement.setAttribute("data-bs-theme",t);})();</script>
<style>
  :root{--bg:#f3f6fb;--card:#fff;--border:#e2e8f0;--ink:#0f172a;--muted:#64748b;--accent:#4f46e5;--ok-bg:#ccfbf1;--ok:#0f766e;--no-bg:#ffe4e6;--no:#be123c}
  [data-bs-theme="dark"]{--bg:#080c14;--card:#0f172a;--border:#1e293b;--ink:#f1f5f9;--muted:#94a3b8;--accent:#818cf8;--ok-bg:rgba(20,184,166,.18);--ok:#5eead4;--no-bg:rgba(244,63,94,.18);--no:#fda4af}
  body{font-family:'Segoe UI',system-ui,sans-serif;margin:0;padding:40px 16px;background:var(--bg);color:var(--ink)}
  .wrap{max-width:760px;margin:auto;background:var(--card);border:1px solid var(--border);border-radius:18px;padding:28px;box-shadow:0 12px 30px rgba(15,23,42,.08)}
  h2{margin:0 0 6px;font-size:1.35rem}p.sub{margin:0 0 20px;color:var(--muted);font-size:.9rem}
  table{width:100%;border-collapse:collapse}td{padding:11px 12px;border-bottom:1px solid var(--border);font-size:.92rem}
  tr:last-child td{border-bottom:none}
  .pill{display:inline-block;padding:3px 10px;border-radius:999px;font-weight:700;font-size:.78rem}
  .ok{background:var(--ok-bg);color:var(--ok)}.no{background:var(--no-bg);color:var(--no)}
  .btn{display:inline-block;margin-top:20px;padding:10px 18px;border-radius:10px;background:linear-gradient(135deg,#4f46e5,#6366f1);color:#fff;text-decoration:none;font-weight:600;font-size:.92rem}
</style></head><body>
<div class="wrap">
  <h2>SAMS – Environment Check</h2>
  <p class="sub">Verifies PHP extensions, URL base detection, and MySQL database connectivity.</p>
  <table>
  <?php foreach ($rows as $r): ?><tr><td><b><?php echo htmlspecialchars($r[0]); ?></b></td><td style="color:var(--muted)"><?php echo htmlspecialchars($r[1]); ?></td><td style="text-align:right"><span class="pill <?php echo $r[2] ? 'ok' : 'no'; ?>"><?php echo $r[2] ? 'OK' : 'FIX'; ?></span></td></tr><?php endforeach; ?>
  </table>
  <a class="btn" href="index.php">Open SAMS Sign In →</a>
</div></body></html>
