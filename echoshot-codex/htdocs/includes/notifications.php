<?php
declare(strict_types=1);

const NOTIFICATION_LIMIT = 6;

function notification_record_id(mixed $id): ?string
{
    if (!is_string($id) && !is_int($id)) return null;
    $id = (string) $id;
    return preg_match('/^[1-9][0-9]{0,19}$/D', $id) &&
        (strlen($id) < 20 || strcmp($id, '18446744073709551615') <= 0) ? $id : null;
}

function notification_booking_link(string $reference, bool $manager): string
{
    $reference = rawurlencode($reference);
    return ($manager ? 'dashboard?view=bookings&reference=' : 'customer?reference=')
        . $reference . '#booking-' . $reference;
}

function notification_request_link(string $requestId, ?string $reference = null): string
{
    $path = $reference === null
        ? 'dashboard?view=requests&request_id='
        : 'customer?reference=' . rawurlencode($reference) . '&request_id=';
    return $path . $requestId . '#request-' . $requestId;
}

function notification_event_destination(array $user, string $eventId): ?string
{
    $isManager = manager($user);
    [$scope, $params] = notification_scope($user);
    $event = query(
        'SELECT e.booking_reference,e.event_type,e.detail_json,e.actor_id,e.created_at
         FROM booking_events e JOIN bookings b ON b.reference=e.booking_reference
         WHERE e.id=CAST(? AS UNSIGNED) AND ' . $scope,
        [$eventId, ...$params]
    )->fetch();
    if (!$event) return null;
    $reference = $event['booking_reference'];
    $type = $event['event_type'];
    if ($type === ($isManager ? 'booking_submitted' : 'status_changed')) {
        return notification_booking_link($reference, $isManager);
    }
    $details = json_decode($event['detail_json'] ?? '', true);
    $requestId = notification_record_id($details['request_id'] ?? null);
    if ($isManager && $requestId === null && isset($details['request_kind'], $details['reason'])) {
        // Early request events did not store the request ID. Use only an unambiguous match.
        $matches = query(
            'SELECT id FROM booking_requests WHERE booking_reference=? AND customer_id=? AND kind=?
             AND BINARY reason=? AND created_at BETWEEN TIMESTAMPADD(SECOND,-5,?) AND ? LIMIT 2',
            [$reference, $event['actor_id'], $details['request_kind'], $details['reason'],
             $event['created_at'], $event['created_at']]
        )->fetchAll(PDO::FETCH_COLUMN);
        if (count($matches) === 1) $requestId = (string) $matches[0];
    }
    if ($requestId === null || !query(
        'SELECT 1 FROM booking_requests WHERE id=CAST(? AS UNSIGNED) AND booking_reference=?',
        [$requestId, $reference]
    )->fetchColumn()) return notification_booking_link($reference, $isManager);
    return notification_request_link($requestId, $isManager ? null : $reference);
}

function notification_identity(array $user): string
{
    return $user['role'] . ':' . $user['id'];
}

function notification_scope(array $user): array
{
    if (manager($user)) {
        return ["e.event_type IN ('booking_submitted', 'request_submitted')", []];
    }
    if ($user['role'] === 'customer') {
        return ["b.owner_id = ? AND e.event_type IN ('status_changed', 'request_approved', 'request_rejected')", [$user['id']]];
    }
    return ['1=0', []];
}

function notification_read_source(array $user): array
{
    [$scope, $params] = notification_scope($user);
    return [
        ' FROM booking_events e JOIN bookings b ON b.reference=e.booking_reference
          LEFT JOIN notification_reads r ON r.event_id=e.id AND r.account_id=?
          LEFT JOIN notification_dismissals d ON d.event_id=e.id AND d.account_id=?
          WHERE d.event_id IS NULL AND ' . $scope,
        [$user['id'], $user['id'], ...$params],
    ];
}

function notification_counts(array $user): array
{
    [$source, $params] = notification_read_source($user);
    $counts = query('SELECT COUNT(*) AS total, COUNT(*) - COUNT(r.event_id) AS unread' . $source, $params)->fetch();
    return ['total'=>(int) $counts['total'], 'unread'=>(int) $counts['unread']];
}

function notification_items(array $user, bool $unreadOnly = false, int $limit = NOTIFICATION_LIMIT, int $offset = 0): array
{
    [$source, $params] = notification_read_source($user);
    return query(
        'SELECT e.id,e.booking_reference AS reference,e.event_type,e.new_status,e.description,e.detail_json,e.created_at,r.read_at' .
        $source . ($unreadOnly ? ' AND r.event_id IS NULL' : '') .
        ' ORDER BY e.created_at DESC,e.id DESC LIMIT ' . $limit . ' OFFSET ' . $offset,
        $params
    )->fetchAll();
}

function notification_mark_read(array $user, ?array $ids = null): void
{
    if ($ids === []) return;
    [$source, $params] = notification_read_source($user);
    $filter = $ids === null ? '' : ' AND e.id IN (' . implode(',', array_fill(0, count($ids), 'CAST(? AS UNSIGNED)')) . ')';
    query(
        'INSERT INTO notification_reads (account_id,event_id)
         SELECT ?,e.id' . $source . ' AND r.event_id IS NULL' . $filter .
        ' ON DUPLICATE KEY UPDATE read_at=notification_reads.read_at',
        [$user['id'], ...$params, ...($ids ?? [])]
    );
}

function notification_mark_unread(array $user, string $id): void
{
    [$scope, $params] = notification_scope($user);
    query(
        'DELETE r FROM notification_reads r JOIN booking_events e ON e.id=r.event_id
         JOIN bookings b ON b.reference=e.booking_reference
         LEFT JOIN notification_dismissals d ON d.event_id=r.event_id AND d.account_id=r.account_id
         WHERE r.account_id=? AND e.id=CAST(? AS UNSIGNED) AND d.event_id IS NULL AND ' . $scope,
        [$user['id'], $id, ...$params]
    );
}

function notification_dismiss(array $user, ?string $id = null): ?string
{
    [$source, $params] = notification_read_source($user);
    $filter = $id === null ? ' AND r.event_id IS NOT NULL' : ' AND e.id=CAST(? AS UNSIGNED)';
    $token = bin2hex(random_bytes(16));
    $result = query(
        'INSERT INTO notification_dismissals (account_id,event_id,undo_token)
         SELECT ?,e.id,?' . $source . $filter . ' ON DUPLICATE KEY UPDATE event_id=notification_dismissals.event_id',
        [$user['id'], $token, ...$params, ...($id === null ? [] : [$id])]
    );
    return $result->rowCount() > 0 ? $token : null;
}

function notification_restore(array $user, string $token): int
{
    [$scope, $params] = notification_scope($user);
    return query(
        'DELETE d FROM notification_dismissals d JOIN booking_events e ON e.id=d.event_id
         JOIN bookings b ON b.reference=e.booking_reference WHERE d.account_id=? AND d.undo_token=? AND ' . $scope,
        [$user['id'], $token, ...$params]
    )->rowCount();
}

function notification_is_unread(array $user, string $id): bool
{
    [$source, $params] = notification_read_source($user);
    return (bool) query('SELECT 1' . $source . ' AND r.event_id IS NULL AND e.id=CAST(? AS UNSIGNED)',
        [...$params, $id])->fetchColumn();
}

function notification_snapshot(array $user): ?array
{
    try {
        return ['items'=>notification_items($user), 'unread'=>notification_counts($user)['unread']];
    } catch (PDOException $error) {
        error_log('EchoShot could not load notifications (' . $error->getCode() . ').');
        return null;
    }
}

function notification_badge(int $count): array
{
    $badge = $count > 99 ? '99+' : (string) $count;
    $summary = $count === 1 ? '1 unread notification' : "$count unread notifications";
    return [$badge, $count ? ', ' . $summary : ''];
}

function notification_entry(array $item): array
{
    $details = json_decode($item['detail_json'] ?? '', true);
    [$title, $symbol] = match ($item['event_type']) {
        'booking_submitted' => ['New booking request', 'calendar'],
        'request_submitted' => ($details['request_kind'] ?? '') === 'cancel'
            ? ['Cancellation requested', 'clock'] : ['Change requested', 'edit'],
        'status_changed' => ['Booking ' . strtolower(BOOKING_STATUSES[$item['new_status']] ?? 'updated'), 'calendar'],
        'request_approved' => [rtrim($item['description'], '.'), 'check'],
        default => [rtrim($item['description'], '.'), 'info'],
    };
    return [$title, $symbol, new DateTimeImmutable($item['created_at']), 'notifications-open?event=' . $item['id']];
}

function notification_list(?array $snapshot): void
{
    $items = $snapshot['items'] ?? [];
    $count = $snapshot['unread'] ?? 0;
    [$badge, $summary] = notification_badge($count);
    ?>
      <div data-notification-list data-badge="<?= h($badge) ?>" data-badge-label="<?= h($summary) ?>"<?= $snapshot === null ? ' data-unavailable' : '' ?>>
        <?php if ($items): ?>
        <ul class="home-notifications-list" role="list">
          <?php foreach ($items as $item):
              [$title, $symbol, $time, $target] = notification_entry($item);
          ?>
          <li data-notification-id="<?= h($item['id']) ?>"<?= $item['read_at'] === null ? ' class="is-unread"' : '' ?>>
            <a href="<?= h($target) ?>"<?= $item['read_at'] === null ? ' data-notification-open-link' : '' ?>>
              <span class="home-notifications-icon"><?= icon($symbol) ?></span>
              <span class="home-notifications-content"><strong><?= h($title) ?><?php if ($item['read_at'] === null): ?> <span class="sr-only">Unread</span><?php endif; ?></strong>
                <span><?= h($item['reference']) ?> <span aria-hidden="true">·</span> <time datetime="<?= h($time->format(DATE_ATOM)) ?>"><?= h($time->format('M j, g:i A')) ?></time></span>
              </span>
              <?= icon('chevron') ?>
            </a>
          </li>
          <?php endforeach; ?>
        </ul>
        <?php else: ?>
        <p class="home-notifications-empty"><?= $snapshot === null ? 'Notifications are temporarily unavailable.' : 'No notifications yet.' ?></p>
        <?php endif; ?>
      </div>
    <?php
}

function notification_bell(array $user): void
{
    $isManager = manager($user);
    $snapshot = notification_snapshot($user);
    $count = $snapshot['unread'] ?? 0;
    [$badge, $summary] = notification_badge($count);
    ?>
    <details class="home-notifications" data-header-disclosure data-notifications
      data-account="<?= h(notification_identity($user)) ?>" data-push-key="<?= h(push_auth()['publicKey'] ?? '') ?>">
      <summary class="home-notifications-trigger" aria-controls="home-notifications-panel">
        <?= icon('bell') ?><span class="sr-only">Notifications<span data-notification-summary><?= h($summary) ?></span></span>
        <span class="home-notifications-badge" data-notification-badge aria-hidden="true"<?= $count ? '' : ' hidden' ?>><?= h($badge) ?></span>
      </summary>
      <section class="home-notifications-panel" id="home-notifications-panel" aria-labelledby="home-notifications-title">
        <div class="home-notifications-heading">
          <h2 id="home-notifications-title">Notifications</h2>
          <p><?= $isManager ? 'Recent booking and request activity' : 'Recent booking updates' ?></p>
        </div>
        <?php notification_list($snapshot); ?>
        <p class="home-notifications-empty" data-notification-status role="status" hidden></p>
        <div class="home-notifications-links">
          <?php if ($isManager): ?>
          <a href="dashboard?status=pending">Pending bookings</a>
          <a href="dashboard?view=requests">Customer requests</a>
          <?php else: ?>
          <a href="customer">My bookings</a>
          <?php endif; ?>
        </div>
        <a class="notification-view-all" href="notifications">View all notifications <?= icon('chevron') ?></a>
        <div class="home-notifications-preferences" data-notification-preferences hidden>
          <button class="text-button" type="button" data-browser-alerts aria-pressed="false">Browser alerts</button>
          <p data-browser-alerts-status role="status"></p>
        </div>
      </section>
    </details>
    <script src="<?= h(asset_url('notifications.js')) ?>" defer></script>
    <?php
}
