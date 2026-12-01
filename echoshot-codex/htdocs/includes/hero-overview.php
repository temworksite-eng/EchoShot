<?php
declare(strict_types=1);

function hero_overview(?array $user): void
{
    $role = $user['role'] ?? 'guest';
    [$title, $symbol, $linkText, $linkHref] = match ($role) {
        'customer' => ['Your bookings', 'calendar', 'My bookings', account_path($user)],
        'staff' => ['Staff overview', 'inbox', 'Workspace', account_path($user)],
        'admin' => ['Admin overview', 'shield', 'Workspace', account_path($user)],
        default => ['Booking overview', 'camera', 'Sign in', 'login'],
    };

    $metrics = [];
    $booking = null;
    $note = 'EchoShot confirms your date after reviewing your request.';
    $noteLink = null;
    try {
        if ($role === 'customer') {
            $ownerId = $user['id'];
            $counts = booking_status_counts($ownerId);
            $metrics = [
                ['Requests', array_sum($counts), 'customer'],
                ['Pending', $counts['pending'] ?? 0, 'customer?status=pending'],
                ['Confirmed', $counts['confirmed'] ?? 0, 'customer?status=confirmed'],
            ];
            $booking = query(
                'SELECT reference, event_type, event_date, status FROM bookings WHERE owner_id = ?
                 ORDER BY created_at DESC, reference DESC LIMIT 1',
                [$ownerId]
            )->fetch() ?: null;
            $note = 'Your booking updates will appear here.';
            $noteLink = ['Plan your first event', '#booking'];
        } elseif ($user && manager($user)) {
            $counts = booking_status_counts(null);
            $metrics = [
                ['Pending bookings', $counts['pending'] ?? 0, 'dashboard?status=pending'],
                ['Customer requests', pending_booking_request_count(), 'dashboard?view=requests'],
            ];
            if ($role === 'admin') {
                $metrics[] = ['Accounts', (int) query('SELECT COUNT(*) FROM accounts')->fetchColumn(), 'dashboard?view=users'];
                $note = 'Manage the schedule and blocked times.';
            } else {
                $metrics[] = ['Confirmed', $counts['confirmed'] ?? 0, 'dashboard?status=confirmed'];
                $now = new DateTimeImmutable();
                $today = $now->format('Y-m-d');
                $minute = start_minute($now->format('H:i'));
                $booking = query(
                    "SELECT reference, event_type, event_date, start_minute, status FROM bookings WHERE status = 'confirmed'
                     AND (event_date > ? OR (event_date = ? AND start_minute >= ?))
                     ORDER BY event_date, start_minute, reference LIMIT 1",
                    [$today, $today, $minute]
                )->fetch() ?: null;
                $note = 'No upcoming confirmed events.';
            }
            $noteLink = ['View availability', 'dashboard?view=schedule'];
        }
    } catch (PDOException $error) {
        error_log('EchoShot could not load homepage booking overview (' . $error->getCode() . ').');
        $metrics = [];
        $booking = null;
        $note = 'Booking information is temporarily unavailable.';
        $noteLink = null;
    }
    ?>
    <aside class="hero-overview" aria-labelledby="hero-overview-title">
      <header class="hero-overview-header">
        <span class="hero-overview-icon"><?= icon($symbol) ?></span>
        <h2 id="hero-overview-title"><?= h($title) ?></h2>
        <a class="hero-overview-link" href="<?= h($linkHref) ?>"><?= h($linkText) ?> <span aria-hidden="true">→</span></a>
      </header>

      <?php if ($role === 'guest'): ?>
      <ol class="hero-overview-tiles" aria-label="Booking steps" role="list">
        <li><?= icon('calendar') ?> <span>Request a date</span></li>
        <li><?= icon('inbox') ?> <span>EchoShot reviews</span></li>
        <li><?= icon('check') ?> <span>Track updates</span></li>
      </ol>
      <?php elseif ($metrics): ?>
      <ul class="hero-overview-tiles hero-overview-metrics" aria-label="<?= h($title) ?> totals" role="list">
        <?php foreach ($metrics as [$label, $count, $href]): ?>
        <li><a href="<?= h($href) ?>"><strong><?= h(number_format($count)) ?></strong><span><?= h($label) ?></span></a></li>
        <?php endforeach; ?>
      </ul>
      <?php endif; ?>

      <div class="hero-overview-detail">
        <?php if ($booking):
            $reference = rawurlencode($booking['reference']);
            $bookingHref = $role === 'customer' ? 'customer?reference=' . $reference : 'dashboard?q=' . $reference;
            $status = $booking['status'];
            $eventDate = new DateTimeImmutable($booking['event_date']);
            $dateLabel = $eventDate->format('M j, Y');
            if ($role === 'staff') {
                $start = (int) $booking['start_minute'];
                $dateLabel .= ' · ' . $eventDate->setTime(intdiv($start, 60), $start % 60)->format('g:i A');
            }
        ?>
        <div class="hero-overview-record">
          <span class="hero-overview-record-label"><?= $role === 'customer' ? 'Latest request' : 'Next confirmed event' ?></span>
          <a href="<?= h($bookingHref) ?>"><?= h($booking['event_type']) ?> · <?= h($dateLabel) ?></a>
          <span class="pill status-<?= h($status) ?>"><?= h(BOOKING_STATUSES[$status] ?? $status) ?></span>
        </div>
        <?php else: ?>
        <p><?= h($note) ?></p>
        <?php if ($noteLink): ?><a class="hero-overview-link" href="<?= h($noteLink[1]) ?>"><?= h($noteLink[0]) ?> <span aria-hidden="true">→</span></a><?php endif; ?>
        <?php endif; ?>
      </div>
    </aside>
    <?php
}
