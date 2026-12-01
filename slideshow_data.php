<?php
require_once __DIR__ . '/includes/app.php';
session_write_close();
$s = settings();
$rows = db()->query("SELECT id, stored_filename FROM photos WHERE approval_status='approved' ORDER BY id ASC LIMIT 500")->fetchAll();
$photos = [];
foreach ($rows as $r) { $photos[] = ['id' => (int)$r['id'], 'url' => photo_url($r['stored_filename'])]; }
header('Content-Type: application/json');
header('Cache-Control: no-store');
echo json_encode([
    'settings' => [
        'photo_duration' => (int)$s['photo_duration'],
        'transition_type' => $s['transition_type'] === 'zoom' ? 'zoom' : 'fade',
        'autoplay' => (int)$s['autoplay'],
    ],
    'photos' => $photos,
]);
