<?php
if (PHP_VERSION_ID < 70300) {
    die('Memora needs PHP 7.3 or newer. Please select a newer PHP version in WAMP.');
}
require_once __DIR__ . '/../config.php';

date_default_timezone_set(TIMEZONE);
error_reporting(E_ALL);
ini_set('display_errors', DEBUG ? '1' : '0');

define('ROOT', dirname(__DIR__));
define('UPLOAD_DIR', ROOT . '/uploads');
if (!is_dir(UPLOAD_DIR)) { @mkdir(UPLOAD_DIR, 0775, true); }

ini_set('session.cookie_httponly', '1');
ini_set('session.use_strict_mode', '1');
session_name('memora_sess');
session_start();

/* ---------- small helpers ---------- */
function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

function redirect($to) { header('Location: ' . $to); exit; }

function fatal_page($msg, $code = 500) {
    http_response_code($code);
    echo '<!doctype html><meta charset="utf-8"><title>Memora</title>'
       . '<body style="font-family:system-ui,sans-serif;background:#071a21;color:#e8f6f4;display:grid;place-items:center;min-height:100vh;margin:0">'
       . '<div style="max-width:560px;padding:28px;background:#0c2a33;border-radius:14px;border:1px solid #1d4a55">'
       . '<h2 style="margin-top:0;color:#f59e0b">Memora</h2><p style="line-height:1.6">' . $msg . '</p></div></body>';
    exit;
}

function flash($type, $msg) { $_SESSION['flash'][] = [$type, $msg]; }
function take_flashes() { $f = isset($_SESSION['flash']) ? $_SESSION['flash'] : []; unset($_SESSION['flash']); return $f; }

function csrf_token() {
    if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(24)); }
    return $_SESSION['csrf'];
}
function csrf_field() { return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'; }
function csrf_check() {
    $sent = isset($_POST['csrf']) ? (string)$_POST['csrf'] : '';
    if (!hash_equals(csrf_token(), $sent)) {
        fatal_page('Your session expired. Please go back, refresh the page and try again.', 400);
    }
}

function ini_bytes($v) {
    $v = trim((string)$v);
    if ($v === '') { return 0; }
    $n = (float)$v;
    switch (strtolower(substr($v, -1))) {
        case 'g': $n *= 1024;
        case 'm': $n *= 1024;
        case 'k': $n *= 1024;
    }
    return (int)$n;
}

/* ---------- database (auto-creates DB + tables on first run) ---------- */
function db() {
    static $pdo = null;
    if ($pdo) { return $pdo; }
    try {
        $pdo = new PDO('mysql:host=' . DB_HOST . ';charset=utf8mb4', DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    } catch (PDOException $ex) {
        fatal_page('Cannot connect to MySQL.<br><br>1) Make sure the WAMP icon is <b>green</b> (MySQL running).<br>'
            . '2) Check <code>DB_USER</code> / <code>DB_PASS</code> in <code>config.php</code>.'
            . (DEBUG ? '<br><br><small>' . e($ex->getMessage()) . '</small>' : ''));
    }
    try {
        $pdo->exec('CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        $pdo->exec('USE `' . DB_NAME . '`');
        install_schema($pdo);
    } catch (PDOException $ex) {
        fatal_page('Database setup failed. Check that the MySQL user in <code>config.php</code> can create databases.'
            . (DEBUG ? '<br><br><small>' . e($ex->getMessage()) . '</small>' : ''));
    }
    return $pdo;
}

function install_schema($pdo) {
    $have = $pdo->query("SHOW TABLES LIKE 'admins'")->fetch();
    if (!$have) {
        $sql = [
          "CREATE TABLE IF NOT EXISTS visitors(
             id INT AUTO_INCREMENT PRIMARY KEY, full_name VARCHAR(120) NOT NULL, email VARCHAR(190) NULL,
             phone VARCHAR(30) NULL, visitor_token_hash CHAR(64) NOT NULL UNIQUE,
             created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX(full_name)) ENGINE=InnoDB",
          "CREATE TABLE IF NOT EXISTS consents(
             id INT AUTO_INCREMENT PRIMARY KEY, visitor_id INT NOT NULL, consent_text_version VARCHAR(20) NOT NULL,
             consent_status TINYINT(1) NOT NULL, consented_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, ip_address VARCHAR(45) NULL,
             FOREIGN KEY(visitor_id) REFERENCES visitors(id) ON DELETE CASCADE) ENGINE=InnoDB",
          "CREATE TABLE IF NOT EXISTS photos(
             id INT AUTO_INCREMENT PRIMARY KEY, visitor_id INT NOT NULL, consent_id INT NULL,
             original_filename VARCHAR(255) NULL, stored_filename VARCHAR(60) NOT NULL UNIQUE,
             mime_type VARCHAR(40) NULL, file_size INT NULL, width INT NULL, height INT NULL,
             approval_status ENUM('pending','approved','hidden') NOT NULL DEFAULT 'approved',
             uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
             FOREIGN KEY(visitor_id) REFERENCES visitors(id) ON DELETE CASCADE,
             FOREIGN KEY(consent_id) REFERENCES consents(id) ON DELETE SET NULL,
             INDEX(approval_status), INDEX(uploaded_at)) ENGINE=InnoDB",
          "CREATE TABLE IF NOT EXISTS admins(
             id INT AUTO_INCREMENT PRIMARY KEY, username VARCHAR(60) NOT NULL UNIQUE,
             password_hash VARCHAR(255) NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB",
          "CREATE TABLE IF NOT EXISTS slideshow_settings(
             id INT PRIMARY KEY, photo_duration INT NOT NULL DEFAULT 8, transition_type VARCHAR(20) NOT NULL DEFAULT 'fade',
             autoplay TINYINT(1) NOT NULL DEFAULT 1, require_approval TINYINT(1) NOT NULL DEFAULT 0) ENGINE=InnoDB",
        ];
        foreach ($sql as $q) { $pdo->exec($q); }
    }
    $pdo->exec('INSERT IGNORE INTO slideshow_settings(id) VALUES(1)');
    if (!$pdo->query('SELECT id FROM admins LIMIT 1')->fetch()) {
        $st = $pdo->prepare('INSERT INTO admins(username,password_hash) VALUES(?,?)');
        $st->execute([ADMIN_USER, password_hash(ADMIN_PASS, PASSWORD_DEFAULT)]);
    }
}

function settings() {
    $s = db()->query('SELECT * FROM slideshow_settings WHERE id=1')->fetch();
    return $s ? $s : ['photo_duration' => 8, 'transition_type' => 'fade', 'autoplay' => 1, 'require_approval' => 0];
}

/* ---------- visitors (cookie token, only its SHA-256 is stored) ---------- */
function current_visitor() {
    static $v = false;
    if ($v !== false) { return $v; }
    $v = null;
    $t = isset($_COOKIE['vt']) ? (string)$_COOKIE['vt'] : '';
    if (preg_match('/^[a-f0-9]{64}$/', $t)) {
        $st = db()->prepare('SELECT id, full_name, created_at FROM visitors WHERE visitor_token_hash=?');
        $st->execute([hash('sha256', $t)]);
        $row = $st->fetch();
        $v = $row ? $row : null;
    }
    return $v;
}

function is_admin() { return !empty($_SESSION['admin_id']); }

/* ---------- photo storage ---------- */
function photo_url($file) { return 'media.php?f=' . rawurlencode($file); }

function reencode_image($src, $dest, $type) {
    @ini_set('memory_limit', '512M');
    $img = null;
    if ($type === IMAGETYPE_JPEG && function_exists('imagecreatefromjpeg')) { $img = @imagecreatefromjpeg($src); }
    elseif ($type === IMAGETYPE_PNG && function_exists('imagecreatefrompng')) { $img = @imagecreatefrompng($src); }
    elseif (defined('IMAGETYPE_WEBP') && $type === IMAGETYPE_WEBP && function_exists('imagecreatefromwebp')) { $img = @imagecreatefromwebp($src); }
    if (!$img) { return false; }

    if ($type === IMAGETYPE_JPEG && function_exists('exif_read_data') && function_exists('imagerotate')) {
        $ex = @exif_read_data($src);
        $o = (is_array($ex) && isset($ex['Orientation'])) ? (int)$ex['Orientation'] : 1;
        $deg = [3 => 180, 6 => -90, 8 => 90];
        if (isset($deg[$o])) {
            $r = imagerotate($img, $deg[$o], 0);
            if ($r) { imagedestroy($img); $img = $r; }
        }
    }
    $w = imagesx($img); $h = imagesy($img); $max = 2560;
    if (max($w, $h) > $max && function_exists('imagescale')) {
        $s = $max / max($w, $h);
        $n = imagescale($img, (int)round($w * $s), (int)round($h * $s));
        if ($n) { imagedestroy($img); $img = $n; }
    }
    $ok = false;
    if ($type === IMAGETYPE_JPEG) { $ok = imagejpeg($img, $dest, 88); }
    elseif ($type === IMAGETYPE_PNG) { imagealphablending($img, false); imagesavealpha($img, true); $ok = imagepng($img, $dest, 6); }
    else { imagealphablending($img, false); imagesavealpha($img, true); $ok = function_exists('imagewebp') && imagewebp($img, $dest, 85); }
    imagedestroy($img);
    if (!$ok && file_exists($dest)) { @unlink($dest); }
    return $ok;
}

/* Validates by real image content (not the file name), re-encodes it (removes EXIF/GPS), stores under a random name. */
function save_uploaded_image($tmp) {
    $info = @getimagesize($tmp);
    if (!$info) { throw new RuntimeException('This file is not a valid image.'); }
    $types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png'];
    if (defined('IMAGETYPE_WEBP')) { $types[IMAGETYPE_WEBP] = 'webp'; }
    if (!isset($types[$info[2]])) { throw new RuntimeException('Only JPG, PNG and WEBP photos are allowed.'); }
    if ($info[0] * $info[1] > 60000000) { throw new RuntimeException('Image dimensions are too large.'); }

    $name = bin2hex(random_bytes(20)) . '.' . $types[$info[2]];
    $dest = UPLOAD_DIR . '/' . $name;
    if (!reencode_image($tmp, $dest, $info[2])) {
        if (!move_uploaded_file($tmp, $dest)) { throw new RuntimeException('Could not save the file on the server.'); }
    }
    $d = @getimagesize($dest);
    return [
        'stored' => $name, 'mime' => image_type_to_mime_type($info[2]), 'size' => (int)filesize($dest),
        'w' => $d ? $d[0] : $info[0], 'h' => $d ? $d[1] : $info[1],
    ];
}

function delete_photo($id, $onlyVisitorId = null) {
    $sql = 'SELECT id, stored_filename FROM photos WHERE id=?';
    $args = [$id];
    if ($onlyVisitorId !== null) { $sql .= ' AND visitor_id=?'; $args[] = $onlyVisitorId; }
    $st = db()->prepare($sql); $st->execute($args);
    $row = $st->fetch();
    if (!$row) { return false; }
    db()->prepare('DELETE FROM photos WHERE id=?')->execute([$row['id']]);
    $path = UPLOAD_DIR . '/' . basename($row['stored_filename']);
    if (is_file($path)) { @unlink($path); }
    return true;
}

function upload_limit_bytes() {
    $a = MAX_FILE_MB * 1048576;
    $b = ini_bytes(ini_get('upload_max_filesize'));
    return $b > 0 ? min($a, $b) : $a;
}
