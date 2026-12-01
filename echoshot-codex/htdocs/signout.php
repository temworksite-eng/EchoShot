<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/web-push.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !valid_csrf($_POST['csrf'] ?? null)) {
    http_response_code(403);
    exit('Invalid sign-out request.');
}
push_revoke_device();
$_SESSION = [];
$params = session_get_cookie_params();
setcookie(session_name(), '', [
    'expires' => time() - 3600,
    'path' => $params['path'],
    'secure' => $params['secure'],
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_destroy();
go('login');
