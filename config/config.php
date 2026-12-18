<?php
/* SAMS configuration – change DB details here if your MySQL setup is different.
   Works with WampServer 2.4 (Apache 2.4, PHP 5.4, MySQL 5.6) and newer. */
require_once dirname(__FILE__) . '/../includes/compat.php';

define('DB_HOST', 'localhost');
define('DB_NAME', 'sams_db');
define('DB_USER', 'root');
define('DB_PASS', '');          // WAMP/XAMPP default is an empty password

define('APP_NAME', 'SAMS');
define('APP_FULL', 'Smart Attendance Management System');
define('TAGLINE',  'Precision in Every Presence.');

define('MIN_ATTENDANCE', 75);          // warning threshold (%)
define('QR_DEFAULT_INTERVAL', 30);     // seconds a QR code stays valid before it rotates
define('QR_DEFAULT_DURATION', 10);     // default minutes an attendance session stays open

date_default_timezone_set('Asia/Kolkata');

// Auto-detect the URL folder (e.g. /sams) so the project works from any folder name inside www.
$__rootRaw = isset($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
$__root = $__rootRaw ? str_replace('\\', '/', $__rootRaw) : '';
$__app  = str_replace('\\', '/', realpath(dirname(__FILE__) . '/..'));
if ($__root !== '' && stripos($__app, $__root) === 0) {
    define('BASE_URL', rtrim(substr($__app, strlen($__root)), '/'));
} else {
    define('BASE_URL', '/sams');
}
