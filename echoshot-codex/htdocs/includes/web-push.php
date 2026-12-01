<?php
declare(strict_types=1);

function push_key_path(): string
{
    return dirname(__DIR__, 2) . '/var/web-push-keys.json';
}

function push_auth(): ?array
{
    static $loaded = false, $auth = null;
    if ($loaded) return $auth;
    $loaded = true;
    $path = push_key_path();
    $file = is_file($path) ? json_decode((string) file_get_contents($path), true) : [];
    $public = getenv('ECHOSHOT_VAPID_PUBLIC') ?: ($file['publicKey'] ?? '');
    $private = getenv('ECHOSHOT_VAPID_PRIVATE') ?: ($file['privateKey'] ?? '');
    $subject = getenv('ECHOSHOT_VAPID_SUBJECT') ?: ($file['subject'] ?? '');
    if (push_key($public, 65) && push_key($private, 32) && is_string($subject) &&
        (str_starts_with($subject, 'mailto:') || str_starts_with($subject, 'https://'))) {
        $auth = ['subject' => $subject, 'publicKey' => $public, 'privateKey' => $private];
    }
    return $auth;
}

function push_key(mixed $value, int $size): bool
{
    if (!is_string($value) || !preg_match('/^[A-Za-z0-9_-]+$/D', $value)) return false;
    $decoded = base64_decode(strtr($value, '-_', '+/'), true);
    return $decoded !== false && strlen($decoded) === $size && ($size !== 65 || $decoded[0] === "\x04");
}

function push_endpoint_allowed(mixed $endpoint): bool
{
    if (!is_string($endpoint) || strlen($endpoint) > 2048 || !preg_match('/^[\x21-\x7e]+$/D', $endpoint) ||
        str_contains($endpoint, "\\") || !filter_var($endpoint, FILTER_VALIDATE_URL)) {
        return false;
    }
    $parts = parse_url($endpoint);
    if (!$parts || ($parts['scheme'] ?? '') !== 'https' || isset($parts['user']) || isset($parts['pass']) ||
        isset($parts['fragment']) || ($parts['port'] ?? 443) !== 443 || empty($parts['path'])) {
        return false;
    }
    $host = strtolower($parts['host'] ?? '');
    if ($host === 'fcm.googleapis.com') return str_starts_with($parts['path'], '/fcm/send/');
    if ($host === 'updates.push.services.mozilla.com') {
        return str_starts_with($parts['path'], '/wpush/') || str_starts_with($parts['path'], '/push/');
    }
    return preg_match('/^[a-z0-9-]+\.(?:push\.apple\.com|notify\.windows\.com)$/D', $host) === 1;
}

function push_device_hash(bool $create = false): ?string
{
    $cookie = $_COOKIE['echoshot_push_device'] ?? '';
    if (!is_string($cookie) || !preg_match('/^[a-f0-9]{64}$/D', $cookie)) {
        if (!$create) return null;
        $cookie = bin2hex(random_bytes(32));
        $params = session_get_cookie_params();
        setcookie('echoshot_push_device', $cookie, [
            'expires' => time() + 365 * 86400,
            'path' => $params['path'], 'secure' => $params['secure'],
            'httponly' => true, 'samesite' => 'Lax',
        ]);
    }
    return hash('sha256', $cookie);
}

function push_revoke_device(?array $keep = null): void
{
    $device = push_device_hash();
    if ($device === null) return;
    try {
        if ($keep) {
            query('DELETE FROM push_subscriptions WHERE device_hash=? AND (account_id<>? OR role<>?)',
                [$device, $keep['id'], $keep['role']]);
        } else {
            query('DELETE FROM push_subscriptions WHERE device_hash=?', [$device]);
        }
    } catch (PDOException $error) {
        error_log('EchoShot could not revoke browser alerts (' . $error->getCode() . ').');
    }
}

function push_queue_event(string $id, string $reference, string $type): void
{
    $auth = push_auth();
    if (!$auth) return;
    $customer = in_array($type, ['status_changed','request_approved','request_rejected'], true);
    if (!$customer && !in_array($type, ['booking_submitted','request_submitted'], true)) return;
    $audience = $customer ? "s.role = 'customer' AND s.account_id = b.owner_id" : "s.role IN ('staff','admin')";
    query(
        'INSERT INTO push_deliveries (event_id, subscription_id)
         SELECT ?,s.id FROM push_subscriptions s JOIN accounts a ON a.id=s.account_id AND a.role=s.role
         JOIN bookings b ON b.reference=?
         WHERE s.vapid_tag=? AND ' . $audience,
        [$id, $reference, hash('sha256', $auth['publicKey'])]
    );
}
