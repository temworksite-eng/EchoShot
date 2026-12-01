<?php
declare(strict_types=1);

// Route the built-in PHP server like the hosted Apache site.
$uri = $_SERVER['REQUEST_URI'];
$path = rawurldecode((string) parse_url($uri, PHP_URL_PATH));
$root = dirname(__DIR__) . '/htdocs';
$routes = 'login|customer|dashboard|settings|notifications(?:-open|-feed)?|signout|auth-action|availability-action|booking-action|booking-api|oauth-start|push-subscription|role-action|site-photo';

if (in_array($_SERVER['REQUEST_METHOD'], ['GET', 'HEAD'], true)) {
    if (preg_match('~^/(index|login|customer|dashboard|settings|notifications(?:-open|-feed)?|booking-api|site-photo)\.php$~D', $path, $page)) {
        $query = parse_url($uri, PHP_URL_QUERY);
        header('Location: /' . ($page[1] === 'index' ? '' : $page[1]) . ($query !== null ? '?' . $query : ''), true, 302);
        return true;
    }
}

if ($path === '/') {
    require $root . '/index.php';
} elseif (preg_match('~^/(' . $routes . ')(?:\.php)?$~D', $path, $page)) {
    require $root . '/' . $page[1] . '.php';
} elseif ($path === '/oauth-google.php' || $path === '/oauth-facebook.php') {
    require $root . $path;
} elseif (preg_match('~^/(?:assets(?:/[a-zA-Z0-9_-][a-zA-Z0-9_.-]*)+|notification-worker\.js)$~D', $path)
    && !preg_match('/\.(?:php|md|markdown|sql|zip|bak)$/iD', $path)
    && is_file($root . $path)) {
    return false;
} else {
    http_response_code(404);
    echo 'Page not found.';
}
