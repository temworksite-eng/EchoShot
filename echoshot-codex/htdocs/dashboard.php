<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
require __DIR__ . '/includes/bookings.php';
require __DIR__ . '/includes/booking-card.php';
$user = require_role('dashboard');
$view = scalar_string($_GET['view'] ?? null);
$allowed = $user['role'] === 'admin' ? ['bookings','requests','schedule','users'] : ['bookings','requests','schedule'];
$view = in_array($view, $allowed, true) ? $view : 'bookings';
$titles = ['bookings'=>'Bookings','requests'=>'Customer requests','schedule'=>'Availability','users'=>'User management'];
$descriptions = ['bookings'=>'Review requests and track confirmed events.','requests'=>'Review changes and cancellations.','schedule'=>'Upcoming bookings and blocked time in Philippine time.','users'=>'Manage account access and roles.'];
$q = substr(trim(scalar_string($_GET['q'] ?? null)),0,100);
$reference = $view === 'bookings' ? scalar_string($_GET['reference'] ?? null) : '';
if (!preg_match('/^ESH-[A-F0-9]{12}$/D', $reference)) $reference = '';
$requestId = $view === 'requests' ? notification_record_id($_GET['request_id'] ?? null) : null;
$date = scalar_string($_GET['date'] ?? null);
if (!valid_event_date($date)) $date = '';
$status = scalar_string($_GET['status'] ?? null);
$counts = booking_status_counts(null);
$requestCount = pending_booking_request_count();
$rows = []; $total = 0; $page = 1;
if ($view === 'bookings') {
    $where='1=1';$values=[];
    if($reference!==''){$where.=' AND reference=?';$values[]=$reference;}
    if(isset(BOOKING_STATUSES[$status])){$where.=' AND status=?';$values[]=$status;} else $status='';
    if($q!==''){$where.=' AND (reference LIKE ? OR full_name LIKE ? OR venue LIKE ?)';array_push($values,"%$q%","%$q%","%$q%");}
    if($date!==''){$where.=' AND event_date=?';$values[]=$date;}
    $total=(int)query('SELECT COUNT(*) FROM bookings WHERE '.$where,$values)->fetchColumn();
    $page=max(1,min(max(1,(int)ceil($total/20)),(int)($_GET['page']??1)));
    $rows=query('SELECT * FROM bookings WHERE '.$where.' ORDER BY created_at DESC, reference DESC LIMIT 20 OFFSET '.(($page-1)*20),$values)->fetchAll();
} elseif ($view === 'requests') {
    $status=in_array($status,['pending','approved','rejected'],true)?$status:'pending';
    $where=$requestId === null ? 'r.status=?' : 'r.id=CAST(? AS UNSIGNED)';
    $values=[$requestId ?? $status];
    if($q!==''){$where.=' AND (r.booking_reference LIKE ? OR b.full_name LIKE ?)';array_push($values,"%$q%","%$q%");}
    $total=(int)query('SELECT COUNT(*) FROM booking_requests r JOIN bookings b ON b.reference=r.booking_reference WHERE '.$where,$values)->fetchColumn();
    $page=max(1,min(max(1,(int)ceil($total/20)),(int)($_GET['page']??1)));
    $rows=query('SELECT r.*,b.full_name,b.event_type,b.event_date,b.start_minute,b.hours,b.status AS booking_status,b.venue FROM booking_requests r JOIN bookings b ON b.reference=r.booking_reference WHERE '.$where.' ORDER BY r.created_at DESC,r.id DESC LIMIT 20 OFFSET '.(($page-1)*20),$values)->fetchAll();
    if ($requestId !== null) $status = $rows[0]['status'] ?? $status;
} elseif ($view === 'schedule') {
    $date=$date ?: date('Y-m-d');
    $blocks=query('SELECT * FROM availability_blocks WHERE removed_at IS NULL AND event_date >= ? ORDER BY event_date,start_minute,id LIMIT 100',[$date])->fetchAll();
    $scheduled=query("SELECT * FROM bookings WHERE event_date >= ? AND status IN ('pending','confirmed') ORDER BY event_date,start_minute LIMIT 100",[$date])->fetchAll();
} else {
    $where='1=1';$values=[];
    if($q!==''){$where.=' AND (display_name LIKE ? OR email LIKE ?)';array_push($values,"%$q%","%$q%");}
    $total=(int)query('SELECT COUNT(*) FROM accounts WHERE '.$where,$values)->fetchColumn();
    $page=max(1,min(max(1,(int)ceil($total/30)),(int)($_GET['page']??1)));
    $rows=query("SELECT id,provider,display_name,email,role FROM accounts WHERE ".$where." ORDER BY FIELD(role,'admin','staff','customer'),display_name,id LIMIT 30 OFFSET ".(($page-1)*30),$values)->fetchAll();
}
page_start($titles[$view], 'portal-page dashboard-page');
account_header($user);
?>
<div class="portal-shell"><?php workspace_nav($user,$view); ?><main class="workspace-main" id="main" tabindex="-1">
<header class="page-heading workspace-heading">
  <h1><?= h($titles[$view]) ?></h1>
  <p><?= h($descriptions[$view]) ?></p>
</header>
<?php show_flash(); ?>
<?php if ($view === 'bookings'): ?>
<div class="stat-grid workspace-stats">
  <div class="stat-card"><span>Pending</span><strong><?= $counts['pending'] ?? 0 ?></strong></div>
  <div class="stat-card"><span>Confirmed</span><strong><?= $counts['confirmed'] ?? 0 ?></strong></div>
  <a class="stat-card stat-card-link" href="dashboard?view=requests"><span>To review</span><strong><?= $requestCount ?></strong></a>
</div>
<details class="panel workspace-filters">
  <summary><?= icon('search') ?> Filter bookings<?php if ($reference !== '' || $q !== '' || $date || $status): ?> <span class="filter-active">Active</span><?php endif; ?></summary>
  <form class="filter-bar" action="dashboard">
    <input type="hidden" name="view" value="bookings">
    <label>Search bookings <input name="q" value="<?= h($q ?: $reference) ?>" maxlength="100" placeholder="Reference, customer, or venue"></label>
    <label>Status <select name="status"><option value="">All statuses</option><?php foreach(BOOKING_STATUSES as $value=>$label): ?><option value="<?= h($value) ?>" <?= $status===$value?'selected':'' ?>><?= h($label) ?></option><?php endforeach; ?></select></label>
    <label>Event date <input type="date" name="date" value="<?= h($date) ?>"></label>
    <button class="button button-outline" type="submit">Apply filters</button>
    <?php if ($reference !== '' || $q !== '' || $date || $status): ?><a class="text-link" href="dashboard">Clear</a><?php endif; ?>
  </form>
</details>
<div class="list-heading"><h2>Booking requests</h2><span class="muted"><?= $total ?> results</span></div><section class="record-list" aria-label="Booking requests"><?php foreach($rows as $booking) booking_card($booking,$user); ?><?php if(!$rows): ?><div class="panel empty-state"><?= icon('calendar') ?><h2>No bookings in this view.</h2><p>New requests appear here when customers submit them.</p></div><?php endif; ?></section>

<?php elseif ($view === 'requests'): ?>
<details class="panel workspace-filters">
  <summary><?= icon('search') ?> Filter requests<?php if ($requestId !== null || $q !== '' || $status !== 'pending'): ?> <span class="filter-active">Active</span><?php endif; ?></summary>
  <form class="filter-bar" action="dashboard">
    <input type="hidden" name="view" value="requests">
    <label>Search requests <input name="q" value="<?= h($q) ?>" maxlength="100" placeholder="Booking reference or customer"></label>
    <label>Review status <select name="status"><?php foreach(['pending'=>'Waiting for review','approved'=>'Approved','rejected'=>'Rejected'] as $value=>$label): ?><option value="<?= h($value) ?>" <?= $status===$value?'selected':'' ?>><?= h($label) ?></option><?php endforeach; ?></select></label>
    <button class="button button-outline" type="submit">Find requests</button>
    <?php if ($requestId !== null): ?><a class="text-link" href="dashboard?view=requests">Clear</a><?php endif; ?>
  </form>
</details>
<div class="list-heading"><h2>Request list</h2><span class="muted"><?= $total ?> <?= $total === 1 ? 'request' : 'requests' ?></span></div>
<section class="record-list" aria-label="Customer change and cancellation requests">
<?php foreach($rows as $request): $details=json_decode($request['requested_data']??'null',true); ?>
<article class="panel request-record" id="request-<?= h($request['id']) ?>">
  <header class="record-header"><div><h2><?= $request['kind']==='cancel'?'Cancellation request':'Change request' ?></h2><p class="record-reference"><?= h($request['booking_reference']) ?></p></div><span class="pill status-<?= h($request['status']) ?>"><?= h(ucfirst($request['status'])) ?></span></header>
  <div class="record-summary">
    <p><?= icon('user') ?> <span><strong><?= h($request['full_name']) ?></strong> · <?= h($request['event_type']) ?></span></p>
    <p><?= icon('calendar') ?> <span>Current booking · <?= h(booking_schedule($request)) ?> · <?= h(BOOKING_STATUSES[$request['booking_status']]) ?></span></p>
  </div>
  <div class="request-reason"><span class="field-hint">Customer’s reason</span><p><?= h($request['reason']) ?></p></div>
  <?php if($request['kind']==='change'&&is_array($details)): ?><details class="record-expand"><summary>Requested event details</summary><dl class="record-details"><?php foreach(['event_type'=>'Occasion','event_date'=>'Date','start_minute'=>'Start time','hours'=>'Duration (hours)','venue'=>'Venue','full_name'=>'Contact name','phone'=>'Mobile number','custom_details'=>'Setup request','notes'=>'Event notes'] as $key=>$label): if(!isset($details[$key])||$details[$key]==='')continue;$value=$key==='start_minute'?time_input((int)$details[$key]):$details[$key]; ?><div><dt><?= h($label) ?></dt><dd><?= h((string)$value) ?></dd></div><?php endforeach; ?></dl></details><?php endif; ?>
  <?php if ($request['status'] === 'pending'): ?>
  <details class="portal-action review-actions">
    <summary>Review request</summary>
    <form class="request-review-form" action="booking-action" method="post">
      <?php csrf_field(); ?>
      <input type="hidden" name="intent" value="review_request">
      <input type="hidden" name="request_id" value="<?= h($request['id']) ?>">
      <input type="hidden" name="request_revision" value="<?= h($request['revision']) ?>">
      <label>Review note <span class="optional">Optional</span><textarea name="review_note" maxlength="400" rows="2" placeholder="A short explanation for the customer"></textarea></label>
      <p class="field-hint">Approval updates the booking after checking its status and schedule.</p>
      <div class="actions"><button class="button button-primary" name="decision" value="approve"><?= $request['kind']==='cancel'?'Approve cancellation':'Approve change' ?></button><button class="button button-outline" name="decision" value="reject">Reject request</button></div>
    </form>
  </details>
  <?php elseif ($request['review_note']): ?><p class="notice">Review note: <?= h($request['review_note']) ?></p><?php endif; ?>
</article><?php endforeach; ?>
<?php if(!$rows): ?><div class="panel empty-state"><?= icon('check') ?><h2>No requests in this view.</h2><p>Customer change and cancellation requests will appear here for review.</p></div><?php endif; ?>
</section>

<?php elseif ($view === 'schedule'): ?>
<div class="schedule-controls">
  <details class="panel workspace-filters" data-details-group="schedule-controls">
    <summary><?= icon('calendar') ?> From <?= h((new DateTimeImmutable($date))->format('M j, Y')) ?></summary>
    <form class="filter-bar" action="dashboard">
      <input type="hidden" name="view" value="schedule">
      <label>Show schedule from <input type="date" name="date" value="<?= h($date) ?>" required></label>
      <button class="button button-outline">View schedule</button>
      <span class="field-hint">Up to 100 upcoming periods per list.</span>
    </form>
  </details>
  <?php if ($user['role'] === 'admin'): ?>
  <details class="panel workspace-filters schedule-create" data-details-group="schedule-controls">
    <summary><?= icon('plus') ?> Block time</summary>
    <form action="availability-action" method="post">
      <?php csrf_field(); ?>
      <input type="hidden" name="intent" value="create">
      <div class="field-grid">
        <label>Date <input type="date" name="date" min="<?= date('Y-m-d') ?>" value="<?= h($date) ?>" required></label>
        <label class="checkbox-label"><input type="checkbox" name="all_day" value="1"> Entire day</label>
        <label>From <input name="start_time" type="time" value="09:00" required></label>
        <label>Until <input name="end_time" type="time" value="22:00" required></label>
        <label class="wide">Reason <input name="reason" maxlength="200" required placeholder="e.g. Booth maintenance"></label>
      </div>
      <button class="button button-primary">Add unavailable period</button>
    </form>
  </details>
  <?php endif; ?>
</div>
<div class="schedule-columns"><section><div class="list-heading"><h2>Unavailable periods</h2><span class="muted"><?= count($blocks) ?></span></div><div class="record-list"><?php foreach($blocks as $block):$allDay=(int)$block['start_minute']===0&&(int)$block['end_minute']===1440; ?><article class="panel availability-record"><header class="record-header"><h3><?= h((new DateTimeImmutable($block['event_date']))->format('D, M j, Y')) ?></h3><span class="pill status-blocked">Unavailable</span></header><div class="record-summary"><p><?= icon('clock') ?> <span><?= $allDay?'Entire day':h(time_input((int)$block['start_minute']).' – '.time_input((int)$block['end_minute'])) ?></span></p><p><?= h($block['reason']) ?></p></div>
<?php if($user['role']==='admin'): ?><div class="period-actions"><details class="portal-action"><summary>Edit period</summary><form action="availability-action" method="post"><?php csrf_field(); ?><input type="hidden" name="intent" value="update"><input type="hidden" name="id" value="<?= h($block['id']) ?>"><input type="hidden" name="revision" value="<?= h($block['revision']) ?>"><div class="field-grid"><label>Date <input type="date" name="date" value="<?= h($block['event_date']) ?>" required></label><label class="checkbox-label"><input type="checkbox" name="all_day" value="1" <?= $allDay?'checked':'' ?>> Entire day</label><label>From <input type="time" name="start_time" value="<?= time_input((int)$block['start_minute']) ?>" required></label><label>Until <input type="time" name="end_time" value="<?= $allDay?'23:59':time_input((int)$block['end_minute']) ?>" required></label><label class="wide">Reason <input name="reason" value="<?= h($block['reason']) ?>" maxlength="200" required></label></div><button class="button button-outline">Save period</button></form></details><form class="record-actions" action="availability-action" method="post" data-confirm="Remove this unavailable period? This time may become available for new requests."><?php csrf_field(); ?><input type="hidden" name="intent" value="remove"><input type="hidden" name="id" value="<?= h($block['id']) ?>"><input type="hidden" name="revision" value="<?= h($block['revision']) ?>"><button class="button button-quiet">Remove period</button></form></div><?php endif; ?>
</article><?php endforeach; ?><?php if(!$blocks): ?><div class="panel empty-state"><p>No unavailable periods from this date.</p></div><?php endif; ?></div></section>
<section><div class="list-heading"><h2>Upcoming bookings</h2><span class="muted"><?= count($scheduled) ?></span></div><div class="record-list"><?php foreach($scheduled as $booking): ?><article class="panel schedule-booking"><header class="record-header"><div><h3><?= h($booking['event_type']) ?></h3><p class="record-reference"><?= h($booking['reference']) ?></p></div><span class="pill status-<?= h($booking['status']) ?>"><?= h(BOOKING_STATUSES[$booking['status']]) ?></span></header><div class="record-summary"><p><?= icon('calendar') ?> <?= h(booking_schedule($booking)) ?></p><p><?= icon('pin') ?> <?= h($booking['venue']) ?></p></div><a class="text-link" href="dashboard?view=bookings&amp;q=<?= rawurlencode($booking['reference']) ?>">View booking</a></article><?php endforeach; ?><?php if(!$scheduled): ?><div class="panel empty-state"><p>No upcoming booked times from this date.</p></div><?php endif; ?></div></section></div>

<?php else: ?>
<details class="panel workspace-filters">
  <summary><?= icon('search') ?> Find an account<?php if ($q !== ''): ?> <span class="filter-active">Active</span><?php endif; ?></summary>
  <form class="filter-bar" action="dashboard">
    <input type="hidden" name="view" value="users">
    <label>Account <input name="q" value="<?= h($q) ?>" maxlength="100" placeholder="Name or email"></label>
    <button class="button button-outline">Find account</button>
    <?php if ($q !== ''): ?><a class="text-link" href="dashboard?view=users">Clear</a><?php endif; ?>
  </form>
</details>
<div class="list-heading"><h2>Registered accounts</h2><span class="muted"><?= $total ?> accounts</span></div><section class="record-list"><?php foreach($rows as $account):$self=(int)$account['id']===(int)$user['id']; ?><article class="panel user-record"><div class="user-identity"><span class="user-avatar" aria-hidden="true"><?= h(strtoupper(substr($account['display_name'],0,1))) ?></span><div><h2><?= h($account['display_name']) ?></h2><p class="muted"><?= h($account['email']?:'No email shared') ?></p><span class="pill role-<?= h($account['role']) ?>"><?= $self?'Your administrator account':h(ucfirst($account['role'])) ?></span></div></div><form class="user-role-form" action="role-action" method="post"><?php csrf_field(); ?><input type="hidden" name="account_id" value="<?= h($account['id']) ?>"><label for="role-<?= h($account['id']) ?>">Account role</label><div><select name="role" id="role-<?= h($account['id']) ?>" <?= $self?'disabled':'' ?>><?php foreach(['customer'=>'Customer','staff'=>'Staff','admin'=>'Administrator'] as $value=>$label): ?><option value="<?= h($value) ?>" <?= $account['role']===$value?'selected':'' ?>><?= h($label) ?></option><?php endforeach; ?></select><button class="button button-outline" <?= $self?'disabled':'' ?>>Save role</button></div><?php if($self): ?><span class="field-hint">Your own administrator role is protected.</span><?php endif; ?></form></article><?php endforeach; ?><?php if(!$rows): ?><div class="panel empty-state"><h2>No matching accounts.</h2><p>Try another name or email address.</p></div><?php endif; ?></section>
<?php endif; ?>
<?php $perPage=$view==='users'?30:20;if($view!=='schedule'&&$total>$perPage): ?><nav class="pagination" aria-label="Result pages"><?php if($page>1): ?><a class="button button-outline" href="?<?= h(http_build_query(['view'=>$view,'q'=>$q,'status'=>$status,'date'=>$date,'page'=>$page-1])) ?>">Previous</a><?php endif; ?><span>Page <?= $page ?> of <?= (int)ceil($total/$perPage) ?></span><?php if($page*$perPage<$total): ?><a class="button button-outline" href="?<?= h(http_build_query(['view'=>$view,'q'=>$q,'status'=>$status,'date'=>$date,'page'=>$page+1])) ?>">Next</a><?php endif; ?></nav><?php endif; ?>
</main></div>
<?php site_footer($user); ?>
</body></html>
