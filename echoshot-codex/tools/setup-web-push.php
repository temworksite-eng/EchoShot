<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/htdocs/includes/web-push.php';
require dirname(__DIR__) . '/vendor/autoload.php';

$path = push_key_path();
if (is_file($path)) {
    fwrite(STDOUT, "Existing Web Push keys preserved.\n");
    exit;
}
$subject = $argv[1] ?? 'mailto:local-dev@echoshot.test';
if (!(str_starts_with($subject, 'mailto:') || str_starts_with($subject, 'https://'))) {
    fwrite(STDERR, "Provide a mailto: or HTTPS contact for the application server.\n");
    exit(1);
}
try {
    $keys = Minishlink\WebPush\VAPID::createVapidKeys() + ['subject'=>$subject];
    if (!is_dir(dirname($path)) && !mkdir(dirname($path), 0700, true) && !is_dir(dirname($path))) {
        throw new RuntimeException('Could not create the private runtime directory.');
    }
    umask(0077);
    $file = fopen($path, 'x');
    if (!$file) throw new RuntimeException('Could not create the private Web Push key file.');
    fwrite($file, json_encode($keys, JSON_THROW_ON_ERROR));
    fclose($file);
    fwrite(STDOUT, "Web Push keys generated outside the web root.\n");
} catch (Throwable $error) {
    fwrite(STDERR, "Key generation failed. Check the PHP OpenSSL configuration and private directory permissions.\n");
    exit(1);
}
