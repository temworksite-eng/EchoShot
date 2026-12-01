<?php
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/bookings.php';
require __DIR__ . '/includes/layout.php';

$method = $_SERVER['REQUEST_METHOD'];
if ($method !== 'GET' && $method !== 'POST') {
    header('Allow: GET, POST');
    http_response_code(405);
    exit;
}
$event = notification_record_id($_GET['event'] ?? null);
if ($event === null) {
    http_response_code(404);
    exit('This notification is unavailable.');
}
$user = current_user();
if (!$user) {
    if ($method === 'POST') {
        http_response_code(401);
        exit;
    }
    $_SESSION['notification_return'] = $event;
    go('login');
}
if ($method === 'POST' && !valid_csrf($_POST['csrf'] ?? null)) {
    http_response_code(403);
    exit('Your session changed. Reload the notification and try again.');
}
$destination = notification_event_destination($user, $event);
if ($destination === null) {
    http_response_code(404);
    exit('This notification is unavailable for your account.');
}

// Fetch the current record even when the browser is already on its anchor.
[$recordUrl, $recordAnchor] = explode('#', $destination, 2);
$destination = $recordUrl . '&opened=' . bin2hex(random_bytes(8)) . '#' . $recordAnchor;

if ($method === 'POST') {
    try {
        notification_mark_read($user, [$event]);
    } catch (PDOException $error) {
        error_log('EchoShot could not mark an opened notification as read (' . $error->getCode() . ').');
        http_response_code(503);
        exit('The read status could not be saved. Open the notification again to retry.');
    }
    if (($_SERVER['HTTP_ACCEPT'] ?? '') === 'application/json') {
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['destination'=>$destination], JSON_THROW_ON_ERROR);
        exit;
    }
    go($destination);
}
$afterSignIn = ($_SESSION['notification_open_authorized'] ?? null) === $event;
if ($afterSignIn) unset($_SESSION['notification_open_authorized']);
if (!notification_is_unread($user, $event)) {
    go($destination);
}

// A cross-site navigation can display the confirmation, but cannot auto-submit it.
$autoOpen = $afterSignIn || in_array($_SERVER['HTTP_SEC_FETCH_SITE'] ?? '', ['same-origin', 'none'], true);
page_start('Open notification');
?>
<main class="wrap notification-inbox" id="main" tabindex="-1">
  <section class="panel empty-state notification-inbox-empty">
    <?= icon('bell') ?>
    <h1>Open notification</h1>
    <form method="post" action="<?= h('notifications-open?event=' . $event) ?>" data-notification-open
      data-account="<?= h(notification_identity($user)) ?>"<?= $autoOpen ? ' data-auto-open' : '' ?>>
      <?php csrf_field(); ?>
      <button class="button button-primary" type="submit">Open booking or request</button>
    </form>
    <p class="form-error" role="alert" data-notification-open-error hidden>We couldn’t save your read status. Try again or open the record directly.</p>
    <a class="text-link" href="<?= h($destination) ?>" data-notification-open-direct hidden>Open the record</a>
  </section>
</main>
<script src="<?= h(asset_url('notifications.js')) ?>" defer></script>
</body></html>
