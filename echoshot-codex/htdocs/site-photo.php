<?php
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/site-settings.php';
session_write_close();
header_remove('Set-Cookie');

$method = $_SERVER['REQUEST_METHOD'];
if ($method !== 'GET' && $method !== 'HEAD') {
    header('Allow: GET, HEAD');
    http_response_code(405);
    exit;
}
$slot = scalar_string($_GET['slot'] ?? null);
$hash = scalar_string($_GET['v'] ?? null);
if (!isset(site_photo_slots()[$slot]) || !preg_match('/^[a-f0-9]{64}$/D', $hash)) {
    http_response_code(404);
    exit;
}
$photo = query('SELECT media_type, image_data FROM site_photos WHERE slot = ? AND image_hash = ?', [$slot, $hash])->fetch();
if (!$photo || !in_array($photo['media_type'], SITE_PHOTO_TYPES, true)) {
    http_response_code(404);
    exit;
}
header('Content-Type: ' . $photo['media_type']);
header('Content-Length: ' . strlen($photo['image_data']));
header('Cache-Control: public, max-age=3600');
if ($method === 'GET') echo $photo['image_data'];
