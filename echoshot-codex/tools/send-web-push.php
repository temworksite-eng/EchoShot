<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/htdocs/includes/bootstrap.php';
require dirname(__DIR__) . '/htdocs/includes/web-push.php';
require dirname(__DIR__) . '/vendor/autoload.php';
require __DIR__ . '/push-delivery.php';

$auth = push_auth();
if (!$auth) {
    fwrite(STDERR, "Set up the Web Push keys before starting delivery.\n");
    exit(1);
}
$watch = in_array('--watch', $argv, true);
try {
    $sender = new Minishlink\WebPush\WebPush(['VAPID'=>$auth], ['TTL'=>86400], 10, [
        'allow_redirects'=>false, 'connect_timeout'=>5,
    ]);
    $sender->setReuseVAPIDHeaders(true);
    $tag = hash('sha256', $auth['publicKey']);
    $reconnect = false;
    do {
        try {
            if ($reconnect) db(true);
            $count = deliver_queued_push($sender, $tag);
            $reconnect = false;
        } catch (PDOException $error) {
            if (!$watch) throw $error;
            if (!$reconnect) error_log('EchoShot Web Push delivery is waiting for the database.');
            $reconnect = true;
            $count = 0;
            sleep(8);
            continue;
        }
        if (!$watch) fwrite(STDOUT, "Processed $count Web Push deliveries.\n");
        if ($watch && $count < 20) sleep(2);
    } while ($watch || $count === 20);
} catch (Throwable $error) {
    fwrite(STDERR, "Web Push delivery stopped. Check the database, migration, and PHP runtime.\n");
    exit(1);
}
