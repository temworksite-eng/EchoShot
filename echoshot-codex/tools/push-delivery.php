<?php
declare(strict_types=1);

use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;

function deliver_queued_push(WebPush $sender, string $vapidTag): int
{
    $lock = 'echoshot_push_' . substr(hash('sha256', (string) db()->query('SELECT DATABASE()')->fetchColumn()), 0, 40);
    if ((int) query('SELECT GET_LOCK(?,0)', [$lock])->fetchColumn() !== 1) return 0;
    try {
        query('DELETE d FROM push_deliveries d JOIN booking_events e ON e.id=d.event_id
               WHERE e.created_at < CURRENT_TIMESTAMP - INTERVAL 1 DAY');
        $jobs = query('SELECT event_id,subscription_id FROM push_deliveries WHERE available_at<=CURRENT_TIMESTAMP
                       ORDER BY available_at,event_id,subscription_id LIMIT 20')->fetchAll();
        foreach ($jobs as $job) {
            $key = [$job['event_id'], $job['subscription_id']];
            $job = query(
                "SELECT d.attempts, e.event_type, s.endpoint, s.p256dh, s.auth_secret
                 FROM push_deliveries d JOIN booking_events e ON e.id=d.event_id
                 JOIN bookings b ON b.reference=e.booking_reference
                 JOIN push_subscriptions s ON s.id=d.subscription_id AND s.vapid_tag=?
                 JOIN accounts a ON a.id=s.account_id AND a.role=s.role
                 WHERE d.event_id=? AND d.subscription_id=? AND
                    ((s.role IN ('admin','staff') AND e.event_type IN ('booking_submitted','request_submitted')) OR
                     (s.role='customer' AND s.account_id=b.owner_id AND
                      e.event_type IN ('status_changed','request_approved','request_rejected')))",
                [$vapidTag, ...$key]
            )->fetch();
            $finished = !$job || !push_endpoint_allowed($job['endpoint']);
            if (!$finished) {
                $httpStatus = null;
                try {
                    $subscription = Subscription::create([
                        'endpoint'=>$job['endpoint'], 'publicKey'=>$job['p256dh'],
                        'authToken'=>$job['auth_secret'], 'contentEncoding'=>'aes128gcm',
                    ]);
                    $payload = json_encode(['event'=>(string) $key[0], 'type'=>$job['event_type']], JSON_THROW_ON_ERROR);
                    $report = $sender->sendOneNotification($subscription, $payload, ['topic'=>'echoshot-' . $key[0]]);
                    $httpStatus = $report->getResponse()?->getStatusCode();
                    if ($report->isSubscriptionExpired()) {
                        query('DELETE FROM push_subscriptions WHERE id=?', [$key[1]]);
                        continue;
                    }
                    $finished = $report->isSuccess() || ($httpStatus !== null && $httpStatus < 500 &&
                        !in_array($httpStatus, [408,425,429], true));
                } catch (Throwable $error) {
                    // The next attempt can recover a transient transport failure.
                }
                if (!$finished || ($httpStatus !== null && $httpStatus >= 300)) {
                    error_log('EchoShot Web Push delivery failed' . ($httpStatus ? ' (HTTP ' . $httpStatus . ')' : '') . '.');
                }
            }
            if ($finished || $job['attempts'] >= 8) {
                query('DELETE FROM push_deliveries WHERE event_id=? AND subscription_id=?', $key);
            } else {
                $delay = min(3600, 30 * (2 ** (int) $job['attempts']));
                query('UPDATE push_deliveries SET attempts=attempts+1,available_at=TIMESTAMPADD(SECOND,?,CURRENT_TIMESTAMP)
                       WHERE event_id=? AND subscription_id=?', [$delay, ...$key]);
            }
        }
        return count($jobs);
    } finally {
        query('SELECT RELEASE_LOCK(?)', [$lock]);
    }
}
