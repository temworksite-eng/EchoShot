<?php
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/web-push.php';

function push_response(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($data, JSON_THROW_ON_ERROR);
    exit;
}

try {
    $user = current_user();
    if (!$user) push_response(['error'=>'Sign in to manage browser alerts.'], 401);
    $auth = push_auth();
    if (!$auth) push_response(['error'=>'Browser alerts are unavailable.'], 503);
    $vapidTag = hash('sha256', $auth['publicKey']);
    $device = push_device_hash();

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $endpointHash = $device ? query(
            'SELECT endpoint_hash FROM push_subscriptions WHERE device_hash=? AND account_id=? AND role=? AND vapid_tag=?',
            [$device, $user['id'], $user['role'], $vapidTag]
        )->fetchColumn() : false;
        push_response(['endpointHash'=>$endpointHash ?: null]);
    }
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Allow: GET, POST');
        push_response(['error'=>'Unsupported request method.'], 405);
    }
    if (!valid_csrf($_SERVER['HTTP_X_ECHOSHOT_CSRF'] ?? null)) {
        push_response(['error'=>'Your session changed. Sign in again.'], 403);
    }
    $raw = file_get_contents('php://input', false, null, 0, 8193);
    $input = is_string($raw) && strlen($raw) <= 8192 ? json_decode($raw, true) : null;
    if (($input['action'] ?? null) === 'disable') {
        if ($device) query('DELETE FROM push_subscriptions WHERE device_hash=? AND account_id=?', [$device, $user['id']]);
        push_response(['enabled'=>false]);
    }
    $endpoint = $input['subscription']['endpoint'] ?? null;
    $public = $input['subscription']['keys']['p256dh'] ?? null;
    $secret = $input['subscription']['keys']['auth'] ?? null;
    if (($input['action'] ?? null) !== 'enable' || !push_endpoint_allowed($endpoint) ||
        !push_key($public, 65) || !push_key($secret, 16)) {
        push_response(['error'=>'This browser subscription could not be registered.'], 422);
    }
    $device = push_device_hash(true);
    $endpointHash = hash('sha256', $endpoint);
    $pdo = db();
    $pdo->beginTransaction();
    $previous = query('SELECT * FROM push_subscriptions WHERE endpoint_hash=? FOR UPDATE', [$endpointHash])->fetch();
    if ($previous && $previous['device_hash'] !== $device &&
        (!hash_equals($previous['p256dh'], $public) || !hash_equals($previous['auth_secret'], $secret))) {
        $pdo->rollBack();
        push_response(['error'=>'This browser subscription could not be verified.'], 409);
    }
    if (!$previous || $previous['device_hash'] !== $device || (string) $previous['account_id'] !== (string) $user['id'] ||
        $previous['role'] !== $user['role'] || $previous['vapid_tag'] !== $vapidTag ||
        $previous['p256dh'] !== $public || $previous['auth_secret'] !== $secret) {
        query('DELETE FROM push_subscriptions WHERE device_hash=? OR endpoint_hash=?', [$device, $endpointHash]);
        query('INSERT INTO push_subscriptions (account_id,role,device_hash,endpoint_hash,endpoint,p256dh,auth_secret,vapid_tag)
               VALUES (?,?,?,?,?,?,?,?)', [$user['id'],$user['role'],$device,$endpointHash,$endpoint,$public,$secret,$vapidTag]);
    }
    $pdo->commit();
    push_response(['enabled'=>true]);
} catch (PDOException $error) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    error_log('EchoShot could not manage a browser subscription (' . $error->getCode() . ').');
    push_response(['error'=>'Browser alert settings are temporarily unavailable.'], 503);
}
