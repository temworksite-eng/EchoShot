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
$user = current_user();
if (!$user) {
    if ($method === 'POST') {
        http_response_code(401);
        exit;
    }
    $_SESSION['notification_return'] = 'history';
    go('login');
}
$unreadOnly = ($_GET['filter'] ?? null) === 'unread';
$path = $unreadOnly ? 'notifications?filter=unread' : 'notifications';
$page = max(1, (int) filter_var($_GET['page'] ?? null, FILTER_VALIDATE_INT));

if ($method === 'POST') {
    if (!valid_csrf($_POST['csrf'] ?? null)) {
        http_response_code(403);
        exit('Your session changed. Reload notifications and try again.');
    }
    $action = $_POST['action'] ?? null;
    $id = notification_record_id($_POST['event'] ?? null);
    $undoToken = scalar_string($_POST['undo_token'] ?? null);
    $legacyIds = $_POST['events'] ?? null;
    if ($action === 'import' && $user['role'] === 'customer' && is_array($legacyIds) && count($legacyIds) <= 24) {
        try {
            $ids = array_values(array_unique(array_filter(array_map('notification_record_id', $legacyIds))));
            notification_mark_read($user, $ids);
            http_response_code(204);
        } catch (PDOException $error) {
            error_log('EchoShot could not import notification state (' . $error->getCode() . ').');
            http_response_code(503);
        }
        exit;
    }
    $validUndo = $action === 'undo' && preg_match('/^[a-f0-9]{32}$/D', $undoToken);
    if (!$validUndo && !in_array($action, ['all', 'clear-read'], true) &&
        !(in_array($action, ['one', 'unread', 'delete'], true) && $id !== null)) {
        http_response_code(400);
        exit('Choose a notification to update.');
    }
    try {
        if ($action === 'undo') {
            $restored = notification_restore($user, $undoToken);
            if (($_SESSION['notification_undo']['token'] ?? null) === $undoToken) {
                unset($_SESSION['notification_undo']);
            }
            flash(match ($restored) {
                0 => 'Nothing to restore.',
                1 => 'Notification restored.',
                default => 'Notifications restored.',
            });
        } elseif ($action === 'delete' || $action === 'clear-read') {
            $token = notification_dismiss($user, $action === 'delete' ? $id : null);
            if ($token !== null) {
                $_SESSION['notification_undo'] = [
                    'account'=>notification_identity($user),
                    'token'=>$token,
                    'message'=>$action === 'delete' ? 'Notification deleted.' : 'Read notifications cleared.',
                ];
            } else {
                flash($action === 'delete' ? 'That notification is unavailable.' : 'No read notifications to clear.');
            }
        } elseif ($action === 'unread') {
            notification_mark_unread($user, $id);
            flash('Notification marked as unread.');
        } else {
            notification_mark_read($user, $action === 'all' ? null : [$id]);
            flash($action === 'all' ? 'All notifications marked as read.' : 'Notification marked as read.');
        }
    } catch (PDOException $error) {
        error_log('EchoShot could not save notification state (' . $error->getCode() . ').');
        flash('We couldn’t update the notifications. Try again.', true);
    }
    go($path . ($page > 1 ? ($unreadOnly ? '&' : '?') . 'page=' . $page : ''));
}

$pageSize = 20;
$counts = ['total'=>0, 'unread'=>0];
$items = [];
$lastPage = 1;
$unavailable = false;
try {
    $counts = notification_counts($user);
    $lastPage = max(1, (int) ceil($counts[$unreadOnly ? 'unread' : 'total'] / $pageSize));
    $page = min($page, $lastPage);
    $items = notification_items($user, $unreadOnly, $pageSize, ($page - 1) * $pageSize);
} catch (PDOException $error) {
    error_log('EchoShot could not load notification history (' . $error->getCode() . ').');
    $unavailable = true;
}
$pagePrefix = $path . ($unreadOnly ? '&' : '?') . 'page=';
$formPath = $page > 1 ? $pagePrefix . $page : $path;
$undo = $_SESSION['notification_undo'] ?? null;
page_start('Notifications', 'portal-page notifications-page');
account_header($user, false);
?>
<main class="wrap notification-inbox" id="main" tabindex="-1" data-notification-history>
  <header class="notification-inbox-heading">
    <span class="notification-inbox-mark"><?= icon('bell') ?></span>
    <div>
      <h1>Notifications</h1>
      <p><?= manager($user) ? 'Booking and customer request activity' : 'Updates on your bookings and requests' ?></p>
    </div>
  </header>
  <?php show_flash(); ?>
  <?php if (($undo['account'] ?? null) === notification_identity($user)): ?>
  <div class="notification-undo">
    <p id="notification-undo-message" role="status"><?= h($undo['message']) ?></p>
    <form method="post" action="<?= h($formPath) ?>" data-notification-action>
      <?php csrf_field(); ?>
      <input type="hidden" name="undo_token" value="<?= h($undo['token']) ?>">
      <button class="text-button" name="action" value="undo" type="submit" aria-describedby="notification-undo-message">Undo</button>
    </form>
  </div>
  <?php endif; ?>
  <p class="form-error" role="alert" data-notification-save-error hidden>We couldn’t update the notifications. Try again.</p>
  <div class="notification-inbox-tools">
    <nav class="notification-filters" aria-label="Filter notifications">
      <a href="notifications"<?= !$unreadOnly ? ' aria-current="page"' : '' ?>>All</a>
      <a href="notifications?filter=unread"<?= $unreadOnly ? ' aria-current="page"' : '' ?>>Unread
        <?php if ($counts['unread'] > 0): ?><span><?= h(number_format($counts['unread'])) ?></span><?php endif; ?>
      </a>
    </nav>
    <?php if (!$unavailable && $counts['total'] > 0): ?>
    <form class="notification-bulk-actions" method="post" action="<?= h($formPath) ?>" data-notification-action>
      <?php csrf_field(); ?>
      <?php if ($counts['unread'] > 0): ?>
      <button class="button button-outline notification-mark-all" name="action" value="all" type="submit">Mark all as read</button>
      <?php endif; ?>
      <?php if ($counts['total'] > $counts['unread']): ?>
      <button class="button button-outline notification-clear-read" name="action" value="clear-read" type="submit">Clear read notifications</button>
      <?php endif; ?>
    </form>
    <?php endif; ?>
  </div>

  <?php if ($items): ?>
  <ul class="panel notification-history-list" role="list" aria-label="Notification history">
    <?php foreach ($items as $item):
        [$title, $symbol, $time, $href] = notification_entry($item);
        $isUnread = $item['read_at'] === null;
        $markLabel = $isUnread ? 'Mark as read' : 'Mark as unread';
        $rowId = 'notification-' . $item['id'];
    ?>
      <li data-history-event="<?= h($item['id']) ?>"<?= $isUnread ? ' class="is-unread"' : '' ?>>
        <a class="notification-history-link" href="<?= h($href) ?>"<?= $isUnread ? ' data-notification-open-link' : '' ?>>
          <span class="home-notifications-icon"><?= icon($symbol) ?></span>
          <span class="notification-history-content">
            <strong id="<?= h($rowId) ?>"><?= h($title) ?> <span class="sr-only"><?= $isUnread ? 'Unread' : 'Read' ?></span></strong>
            <span class="notification-history-meta">
              <span><?= h($item['reference']) ?></span>
              <time datetime="<?= h($time->format(DATE_ATOM)) ?>"><?= h($time->format('M j, Y · g:i A')) ?></time>
            </span>
          </span>
        </a>
        <form class="notification-row-actions" method="post" action="<?= h($formPath) ?>" data-notification-action>
          <?php csrf_field(); ?>
          <input type="hidden" name="event" value="<?= h($item['id']) ?>">
          <button class="text-button notification-mark-one" name="action" value="<?= $isUnread ? 'one' : 'unread' ?>"
            type="submit" aria-describedby="<?= h($rowId) ?>" title="<?= h($markLabel) ?>">
            <?= icon($isUnread ? 'check' : 'mail') ?><span><?= h($markLabel) ?></span>
          </button>
          <button class="notification-delete" name="action" value="delete" type="submit" aria-label="Delete notification"
            aria-describedby="<?= h($rowId) ?>" title="Delete notification"><?= icon('trash') ?></button>
        </form>
      </li>
    <?php endforeach; ?>
  </ul>
  <?php else: ?>
  <div class="panel empty-state notification-inbox-empty">
    <?= icon($unavailable ? 'info' : ($unreadOnly ? 'check' : 'bell')) ?>
    <h2><?= $unavailable ? 'Notifications are unavailable' : ($unreadOnly ? 'You’re all caught up' : 'No notifications yet') ?></h2>
    <?php if ($unavailable): ?>
    <a class="button button-outline" href="<?= h($formPath) ?>">Try again</a>
    <?php elseif ($unreadOnly && $counts['total'] > 0): ?>
    <a class="button button-outline" href="notifications">View notification history</a>
    <?php endif; ?>
  </div>
  <?php endif; ?>

  <?php if ($lastPage > 1 && !$unavailable): ?>
  <nav class="pagination" aria-label="Notification pages">
    <?php if ($page > 1): ?><a class="button button-outline" href="<?= h($pagePrefix . ($page - 1)) ?>">Previous</a><?php endif; ?>
    <span>Page <?= h($page) ?> of <?= h($lastPage) ?></span>
    <?php if ($page < $lastPage): ?><a class="button button-outline" href="<?= h($pagePrefix . ($page + 1)) ?>">Next</a><?php endif; ?>
  </nav>
  <?php endif; ?>
</main>
<?php site_footer($user); ?>
</body></html>
