<?php
/* Compatibility helpers so SAMS runs on old servers (WampServer 2.4: PHP 5.4, MySQL 5.6)
   as well as on newer PHP versions. Each function is only defined if PHP does not already have it. */

if (!function_exists('hash_equals')) {
    function hash_equals($a, $b) {
        $a = (string)$a; $b = (string)$b;
        if (strlen($a) !== strlen($b)) return false;
        $r = 0;
        for ($i = 0; $i < strlen($a); $i++) $r |= ord($a[$i]) ^ ord($b[$i]);
        return $r === 0;
    }
}

if (!function_exists('random_bytes')) {
    function random_bytes($n) {
        $n = (int)$n; $b = '';
        if (function_exists('openssl_random_pseudo_bytes')) {
            $b = openssl_random_pseudo_bytes($n);
        }
        if (strlen($b) < $n && function_exists('mcrypt_create_iv')) {
            $b = mcrypt_create_iv($n, MCRYPT_DEV_URANDOM);
        }
        while (strlen($b) < $n) $b .= chr(mt_rand(0, 255));   // last-resort fallback
        return substr($b, 0, $n);
    }
}

if (!function_exists('random_int')) {
    function random_int($min, $max) {
        $range = $max - $min + 1;
        $bytes = random_bytes(3);          // 24 bits: safe even on 32-bit PHP
        $n = hexdec(bin2hex($bytes));
        return $min + ($n % $range);
    }
}

if (!function_exists('password_hash')) {
    define('PASSWORD_DEFAULT', 1);
    define('PASSWORD_BCRYPT', 1);
    /* Produces the same $2y$ bcrypt format as PHP 5.5+ password_hash(), so hashes work on any PHP version. */
    function password_hash($password, $algo = 1, $options = array()) {
        $cost = isset($options['cost']) ? (int)$options['cost'] : 10;
        $chars = './ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
        $raw = random_bytes(22); $salt = '';
        for ($i = 0; $i < 22; $i++) $salt .= $chars[ord($raw[$i]) & 63];
        $hash = crypt($password, sprintf('$2y$%02d$%s', $cost, $salt));
        return (is_string($hash) && strlen($hash) === 60) ? $hash : false;
    }
    function password_verify($password, $hash) {
        $h = crypt($password, $hash);
        return is_string($h) && strlen($h) === strlen($hash) && hash_equals($hash, $h);
    }
}

if (!function_exists('array_column')) {
    function array_column($input, $column) {
        $out = array();
        foreach ($input as $row) if (isset($row[$column])) $out[] = $row[$column];
        return $out;
    }
}

if (!function_exists('mb_substr')) {
    function mb_substr($s, $start, $len = null, $enc = null) {
        if (function_exists('iconv_substr')) return iconv_substr($s, $start, $len === null ? 9999 : $len, 'UTF-8');
        return $len === null ? substr($s, $start) : substr($s, $start, $len);
    }
}
