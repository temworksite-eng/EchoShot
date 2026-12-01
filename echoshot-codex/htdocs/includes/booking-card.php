<?php
declare(strict_types=1);

function booking_action_fields(array $booking, string $intent): void
{
    csrf_field();
    echo '<input type="hidden" name="reference" value="' . h($booking['reference']) . '">';
    echo '<input type="hidden" name="revision" value="' . h($booking['revision']) . '">';
    echo '<input type="hidden" name="intent" value="' . h($intent) . '">';
}

function booking_schedule(array $booking): string
{
    $date = new DateTimeImmutable($booking['event_date']);
    $start = (int) $booking['start_minute'];
    $end = $start + (int) $booking['hours'] * 60;
    return $date->format('D, M j, Y') . ' · '
        . $date->setTime(intdiv($start, 60), $start % 60)->format('g:i A') . ' – '
        . $date->setTime(intdiv($end, 60), $end % 60)->format('g:i A');
}

function booking_card(array $booking, array $user, ?string $requestId = null): void
{
    $status = $booking['status'];
    $customer = $user['role'] === 'customer';
    $actions = status_actions($user['role'], $status);
    $requests = booking_requests_for($booking['reference']);
    $openRequest = $requestId !== null && in_array($requestId, array_map('strval', array_column($requests, 'id')), true);
    $history = booking_history_for($booking['reference']);
    $pendingRequests = array_filter($requests, fn ($r) => $r['status'] === 'pending');
    $details = [
        'Setup request' => $booking['custom_details'],
        'Package record' => PACKAGES[$booking['package_id']][0] ?? $booking['package_id'],
        'Contact name' => $booking['full_name'], 'Mobile number' => $booking['phone'],
        'Event notes' => $booking['notes'],
    ];
    ?>
    <article class="panel booking-record" id="booking-<?= h($booking['reference']) ?>">
      <header class="record-header"><div><h2><?= h($booking['event_type']) ?></h2><p class="record-reference"><?= h($booking['reference']) ?></p></div><span class="pill status-<?= h($status) ?>"><?= h(BOOKING_STATUSES[$status]) ?></span></header>
      <div class="record-summary"><p><?= icon('calendar') ?> <?= h(booking_schedule($booking)) ?></p><p><?= icon('pin') ?> <?= h($booking['venue']) ?></p></div>
      <?php if ($pendingRequests): ?><p class="notice">A <?= h(reset($pendingRequests)['kind'] === 'cancel' ? 'cancellation' : 'change') ?> request is waiting for review. The current booking remains in place.</p><?php endif; ?>
      <details class="record-expand"<?= $openRequest ? ' open' : '' ?>><summary>Booking details and updates</summary>
        <dl class="record-details"><?php foreach ($details as $label => $value): if ($value === '') continue; ?><div><dt><?= h($label) ?></dt><dd><?= h($value) ?></dd></div><?php endforeach; ?></dl>
        <?php if ($requests): ?><h3>Change and cancellation requests</h3><div class="request-history"><?php foreach ($requests as $request): ?><div class="request-history-item" id="request-<?= h($request['id']) ?>"><div><strong><?= $request['kind'] === 'cancel' ? 'Cancellation request' : 'Change request' ?></strong><span class="pill status-<?= h($request['status']) ?>"><?= h(ucfirst($request['status'])) ?></span></div><p><?= h($request['reason']) ?></p><?php if ($request['review_note']): ?><p class="muted">Review note: <?= h($request['review_note']) ?></p><?php endif; ?><span class="field-hint"><?= h((new DateTimeImmutable($request['created_at']))->format('M j, Y · g:i A')) ?></span></div><?php endforeach; ?></div><?php endif; ?>
        <?php if ($history): ?><h3>Booking history</h3><ol class="history-list"><?php foreach ($history as $event): ?><li><p><?= h($event['description']) ?></p><span class="field-hint"><?= h((new DateTimeImmutable($event['created_at']))->format('M j, Y · g:i A')) ?></span></li><?php endforeach; ?></ol><?php else: ?><p class="field-hint">Updates recorded from this version onward appear here. Earlier history is not reconstructed.</p><?php endif; ?>
      </details>
      <?php if ($customer && in_array($status, ['pending', 'confirmed'], true) && !$pendingRequests): ?>
      <div class="record-actions">
        <details class="portal-action" data-details-group="actions-<?= h($booking['reference']) ?>"><summary>Request change</summary><p class="muted">The current booking stays unchanged until EchoShot reviews this request.</p><?php booking_editor($booking); ?></details>
        <details class="portal-action" data-details-group="actions-<?= h($booking['reference']) ?>"><summary>Request cancellation</summary><form action="booking-action" method="post"><?php booking_action_fields($booking, 'request_cancel'); ?><label>Reason for cancelling <textarea name="reason" rows="3" maxlength="400" required></textarea></label><p class="field-hint">This sends a request for review. Your booking and its time slot stay in place until approved.</p><button class="button button-outline" type="submit">Send cancellation request</button></form></details>
      </div>
      <?php elseif (!$customer && $actions): ?>
      <form class="actions record-actions" action="booking-action" method="post"><?php booking_action_fields($booking, 'status'); ?><?php foreach ($actions as $value => $label): ?><button class="button button-<?= $value === array_key_first($actions) ? 'primary' : 'outline' ?>" name="status" value="<?= h($value) ?>"><?= h($label) ?></button><?php endforeach; ?></form>
      <?php endif; ?>
    </article>
    <?php
}

function booking_editor(array $booking): void
{
    $rules = scheduling_rules();
    $package = $booking['package_id'];
    $fixedHours = PACKAGES[$package][1] ?? null;
    ?>
    <form action="booking-action" method="post" class="portal-edit">
      <?php booking_action_fields($booking, 'request_change'); ?>
      <input type="hidden" name="packageId" value="<?= h($package) ?>">
      <div class="field-grid">
        <label>Occasion <select name="eventType" required><?php foreach (EVENT_TYPES as $type): ?><option <?= $type === $booking['event_type'] ? 'selected' : '' ?>><?= h($type) ?></option><?php endforeach; ?></select></label>
        <?php if ($fixedHours !== null): ?><label>Existing package <input value="<?= h(PACKAGES[$package][0]) ?> · <?= (int) $fixedHours ?> hours" readonly><input type="hidden" name="hours" value="<?= (int) $fixedHours ?>"><span class="field-hint">This request keeps your existing package.</span></label><?php else: ?><label>Requested duration <select name="hours" required><?php for ($hours = $rules['min_hours']; $hours <= $rules['max_hours']; $hours++): ?><option value="<?= (int) $hours ?>" <?= $hours === (int) $booking['hours'] ? 'selected' : '' ?>><?= (int) $hours ?> <?= $hours === 1 ? 'hour' : 'hours' ?></option><?php endfor; ?></select></label><?php endif; ?>
        <label>Event date <input name="date" type="date" min="<?= date('Y-m-d') ?>" value="<?= h($booking['event_date']) ?>" required></label>
        <label>Start time <input name="time" type="time" min="<?= time_input($rules['opening_minute'] + $rules['setup_buffer_minutes']) ?>" value="<?= time_input((int) $booking['start_minute']) ?>" required></label>
        <label class="wide">Venue or location <input name="venue" value="<?= h($booking['venue']) ?>" maxlength="120" required></label>
        <label>Full name <input name="fullName" value="<?= h($booking['full_name']) ?>" maxlength="100" required></label>
        <label>Mobile number <input name="phone" type="tel" value="<?= h($booking['phone']) ?>" maxlength="24" required></label>
        <?php if ($package === 'custom'): ?><label class="wide" data-custom-details>Your photo setup request <textarea name="customDetails" maxlength="400" rows="3" required><?= h($booking['custom_details']) ?></textarea></label><?php endif; ?>
        <label class="wide">Event notes <textarea name="notes" maxlength="400" rows="2"><?= h($booking['notes']) ?></textarea></label>
        <label class="wide">What changed, and why? <textarea name="reason" maxlength="400" rows="3" required></textarea></label>
      </div><button class="button button-primary" type="submit">Send change request</button>
    </form>
    <?php
}
