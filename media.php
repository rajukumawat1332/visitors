<?php
/* Serves a photo only if it is approved, belongs to the current visitor, or the admin is logged in. */
require_once __DIR__ . '/includes/app.php';
$f = isset($_GET['f']) ? (string)$_GET['f'] : '';
if (!preg_match('/^[a-f0-9]{40}\.(jpg|png|webp)$/', $f)) { http_response_code(404); exit('Not found'); }

$st = db()->prepare('SELECT approval_status, visitor_id FROM photos WHERE stored_filename=?');
$st->execute([$f]);
$row = $st->fetch();
$me = current_visitor();
$allowed = $row && ($row['approval_status'] === 'approved' || is_admin() || ($me && (int)$me['id'] === (int)$row['visitor_id']));
$path = UPLOAD_DIR . '/' . $f;
if (!$allowed || !is_file($path)) { http_response_code(404); exit('Not found'); }

session_write_close();
$ext = substr($f, strrpos($f, '.') + 1);
$mime = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'][$ext];
header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($path));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=300');
readfile($path);
