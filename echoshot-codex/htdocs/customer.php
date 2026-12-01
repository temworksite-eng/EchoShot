<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
require __DIR__ . '/includes/bookings.php';
require __DIR__ . '/includes/booking-card.php';
$user = require_role('customer');
$reference = strtoupper(substr(trim(scalar_string($_GET['reference'] ?? null)), 0, 24));
$requestId = $reference === '' ? null : notification_record_id($_GET['request_id'] ?? null);
$status = scalar_string($_GET['status'] ?? null);
$filter = isset(BOOKING_STATUSES[$status]) ? $status : '';
$where = 'owner_id = ?'; $values = [$user['id']];
if ($reference !== '') { $where .= ' AND reference = ?'; $values[] = $reference; }
if ($filter !== '') { $where .= ' AND status = ?'; $values[] = $filter; }
$total = (int) query('SELECT COUNT(*) FROM bookings WHERE ' . $where, $values)->fetchColumn();
$page = max(1, min(max(1, (int) ceil($total / 20)), (int) ($_GET['page'] ?? 1)));
$bookings = query('SELECT * FROM bookings WHERE ' . $where . ' ORDER BY created_at DESC, reference DESC LIMIT 20 OFFSET ' . (($page - 1) * 20), $values)->fetchAll();
$counts = booking_status_counts($user['id']);
page_start('My bookings', 'portal-page customer-page');
account_header($user);
?>
<div class="portal-shell"><?php workspace_nav($user, 'bookings'); ?>
<main class="workspace-main" id="main" tabindex="-1">
<header class="page-heading customer-heading">
  <h1>My bookings</h1>
  <p>Track your requests and upcoming events.</p>
  <a class="button button-primary" href="./#booking"><?= icon('plus') ?> New booking</a>
</header>
<?php show_flash(); ?>
<dl class="stat-grid customer-stats">
  <div class="stat-card"><dt>Requests</dt><dd><?= array_sum($counts) ?></dd></div>
  <div class="stat-card"><dt>Pending</dt><dd><?= $counts['pending'] ?? 0 ?></dd></div>
  <div class="stat-card"><dt>Confirmed</dt><dd><?= $counts['confirmed'] ?? 0 ?></dd></div>
</dl>
<details class="panel customer-filters">
  <summary><?= icon('search') ?> Filter bookings<?php if ($reference || $filter): ?> <span class="filter-active">Active</span><?php endif; ?></summary>
  <form class="filter-bar" action="customer"><label>Booking reference <input name="reference" maxlength="24" placeholder="ESH-…" value="<?= h($reference) ?>"></label><label>Status <select name="status"><option value="">All statuses</option><?php foreach (BOOKING_STATUSES as $value => $label): ?><option value="<?= h($value) ?>" <?= $filter === $value ? 'selected' : '' ?>><?= h($label) ?></option><?php endforeach; ?></select></label><button class="button button-outline" type="submit">Find bookings</button><?php if ($reference !== '' || $filter !== ''): ?><a class="text-link" href="customer">Clear</a><?php endif; ?></form>
</details>
<div class="list-heading"><h2><?= $reference || $filter ? 'Matching bookings' : 'Your event requests' ?></h2><span class="muted"><?= $total ?> <?= $total === 1 ? 'request' : 'requests' ?></span></div>
<section class="record-list" aria-label="Your booking requests">
<?php foreach ($bookings as $booking) booking_card($booking, $user, $requestId); ?>
<?php if (!$bookings): ?><div class="panel empty-state"><?= icon('calendar') ?><h2><?= $reference || $filter ? 'No matching bookings' : 'No bookings yet' ?></h2><p><?= $reference || $filter ? 'Check the reference or clear the filters to see your requests.' : 'Your requests and their status will appear here.' ?></p><a class="button button-<?= $reference || $filter ? 'outline' : 'primary' ?>" href="<?= $reference || $filter ? 'customer' : './#booking' ?>"><?= $reference || $filter ? 'Show all bookings' : 'Plan your first event' ?></a></div><?php endif; ?>
</section>
<?php if ($total > 20): ?><nav class="pagination" aria-label="Booking pages"><?php if ($page > 1): ?><a class="button button-outline" href="?<?= h(http_build_query(['reference'=>$reference,'status'=>$filter,'page'=>$page-1])) ?>">Previous</a><?php endif; ?><span>Page <?= $page ?> of <?= (int) ceil($total/20) ?></span><?php if ($page*20 < $total): ?><a class="button button-outline" href="?<?= h(http_build_query(['reference'=>$reference,'status'=>$filter,'page'=>$page+1])) ?>">Next</a><?php endif; ?></nav><?php endif; ?>
</main></div>
<?php site_footer($user); ?>
<script type="module" src="<?= h(asset_url('booking-editor.js')) ?>"></script>
</body></html>
