<?php
declare(strict_types=1);

$config = require __DIR__ . '/config.example.php';
if (is_file(__DIR__ . '/config.local.php')) {
    $config = array_replace($config, require __DIR__ . '/config.local.php');
}
// Environment overrides support local containers and disposable test databases.
foreach (['url'=>'ECHOSHOT_URL','db_host'=>'ECHOSHOT_DB_HOST','db_port'=>'ECHOSHOT_DB_PORT',
    'db_name'=>'ECHOSHOT_DB_NAME','db_user'=>'ECHOSHOT_DB_USER','db_password'=>'ECHOSHOT_DB_PASSWORD'] as $key=>$environment) {
    $value = getenv($environment);
    if ($value !== false) $config[$key] = $key === 'db_port' ? (int)$value : $value;
}
date_default_timezone_set('Asia/Manila');
header('Cache-Control: private, no-store');
header('Referrer-Policy: no-referrer');
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex, nofollow');
header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self' data:; font-src 'self'; connect-src 'self'; form-action 'self' https://accounts.google.com https://www.facebook.com; frame-ancestors 'none'; base-uri 'self'; object-src 'none'");
header('X-Frame-Options: DENY');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');

if (PHP_SAPI !== 'cli') {
session_name('echoshot_local');
session_start([
    'use_strict_mode' => 1,
    'use_only_cookies' => 1,
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
    'cookie_secure' => parse_url($config['url'], PHP_URL_SCHEME) === 'https',
    'cookie_path' => rtrim(parse_url($config['url'], PHP_URL_PATH) ?: '', '/') . '/',
]);
} else {
    $_SESSION = $_SESSION ?? [];
}

function h(string|int|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function asset_url(string $path): string
{
    static $directory;
    $release = __DIR__ . '/asset-release.php';
    $directory ??= is_file($release) ? require $release : 'assets';
    return $directory . '/' . $path;
}

function go(string $path): never
{
    header('Location: ' . $path, true, 303);
    exit;
}

function scalar_string(mixed $value): string
{
    return is_string($value) ? $value : '';
}

function db(bool $reconnect = false): PDO
{
    global $config;
    static $pdo;
    if ($reconnect) $pdo = null;
    if ($pdo) return $pdo;
    $pdo = new PDO(
        sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $config['db_host'], $config['db_port'], $config['db_name']),
        $config['db_user'],
        $config['db_password'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]
    );
    $pdo->exec("SET time_zone = '+08:00'");
    return $pdo;
}

function query(string $sql, array $values = []): PDOStatement
{
    $statement = db()->prepare($sql);
    $statement->execute($values);
    return $statement;
}

function csrf(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function valid_csrf(mixed $token): bool
{
    return is_string($token) && hash_equals(csrf(), $token);
}

function csrf_field(): void
{
    echo '<input type="hidden" name="csrf" value="' . h(csrf()) . '">';
}

function flash(string $message, bool $error = false): void
{
    $_SESSION['flash'] = ['message' => $message, 'error' => $error];
}

function take_flash(): ?array
{
    $message = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $message;
}

function current_user(): ?array
{
    $id = $_SESSION['user_id'] ?? null;
    if (!$id) {
        return null;
    }
    $user = query('SELECT id, role, display_name FROM accounts WHERE id = ?', [$id])->fetch();
    return $user ?: null;
}

function account_path(array $user): string
{
    return $user['role'] === 'customer' ? 'customer' : 'dashboard';
}

function start_account_session(array $user): void
{
    require_once __DIR__ . '/web-push.php';
    push_revoke_device($user);
    $notification = $_SESSION['notification_return'] ?? null;
    session_regenerate_id(true);
    $_SESSION = ['user_id' => (int) $user['id']];
    if ($notification !== null) $_SESSION['notification_return'] = $notification;
}

function post_auth_path(array $user, bool $book = false): string
{
    $notification = $_SESSION['notification_return'] ?? null;
    unset($_SESSION['notification_return']);
    if ($notification === 'history') return 'notifications';
    if (is_string($notification) && preg_match('/^[1-9][0-9]{0,19}$/D', $notification)) {
        $_SESSION['notification_open_authorized'] = $notification;
        return 'notifications-open?event=' . $notification;
    }
    return $book && $user['role'] === 'customer' ? './#booking' : account_path($user);
}

function require_role(string $page): array
{
    $user = current_user();
    if (!$user) {
        go('login');
    }
    if (account_path($user) !== $page) {
        go(account_path($user));
    }
    return $user;
}

function provider_ready(string $provider): bool
{
    global $config;
    return match ($provider) {
        'google' => $config['google_client_id'] !== '' && $config['google_client_secret'] !== '',
        'facebook' => $config['facebook_app_id'] !== '' && $config['facebook_app_secret'] !== ''
            && preg_match('/^v\d+\.\d+$/D', $config['facebook_graph_version']) === 1,
        default => false,
    };
}

set_exception_handler(function (Throwable $error): void {
    error_log('EchoShot error: ' . get_class($error) . ' in ' . basename($error->getFile()) . ':' . $error->getLine());
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, "EchoShot could not complete the command. Check the local configuration and runtime logs.\n");
        exit(1);
    }
    http_response_code(500);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>EchoShot | Please try again</title><link rel="stylesheet" href="' . h(asset_url('site.css')) . '"><main class="wrap section" id="main"><div class="panel empty-state"><h1>Something needs a moment.</h1><p>We could not load this page. Please try again later. If you were sending a request, check My bookings before submitting again.</p><a class="button button-primary" href="./">Return to EchoShot</a></div></main></html>';
});
