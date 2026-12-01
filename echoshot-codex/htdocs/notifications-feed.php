<?php
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/bookings.php';
require __DIR__ . '/includes/layout.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    http_response_code(405);
    exit;
}

try {
    $user = current_user();
} catch (PDOException $error) {
    error_log('EchoShot could not authenticate the notification feed (' . $error->getCode() . ').');
    http_response_code(503);
    exit;
} finally {
    session_write_close();
}
if (!$user || scalar_string($_GET['account'] ?? null) !== notification_identity($user)) {
    http_response_code(401);
    exit;
}

$snapshot = notification_snapshot($user);
if ($snapshot === null) {
    http_response_code(503);
    exit;
}

header('Content-Type: text/html; charset=UTF-8');
notification_list($snapshot);
