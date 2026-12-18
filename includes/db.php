<?php
require_once __DIR__ . '/../config/config.php';

function db() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
            $pdo->exec("SET time_zone = '" . date('P') . "'");
        } catch (PDOException $e) {
            http_response_code(500);
            die('<h3>Database connection failed.</h3><p>Start MySQL in XAMPP, import <code>sql/sams.sql</code> and check <code>config/config.php</code>.</p>');
        }
    }
    return $pdo;
}

function q($sql, array $params = []) {
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}
function q_all($sql, array $params = []) { return q($sql, $params)->fetchAll(); }
function q_one($sql, array $params = []) { $r = q($sql, $params)->fetch(); return $r ?: null; }
function q_val($sql, array $params = []) { $v = q($sql, $params)->fetchColumn(); return $v === false ? null : $v; }
