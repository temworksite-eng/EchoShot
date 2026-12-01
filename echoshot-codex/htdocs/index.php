<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
require __DIR__ . '/includes/bookings.php';
require __DIR__ . '/includes/hero-overview.php';
$user = current_user();
$home = homepage_copy(site_settings('homepage')['values']);
$photos = site_photos();
[$heroLead, $heroAccent, $heroDescription, $heroActions] = match ($user['role'] ?? null) {
    'customer' => [
        'Your events,', 'in view.',
        'Start a booking or check the status of an event you’ve requested.',
        [
            ['New booking', '#booking', 'plus'],
            ['My bookings', account_path($user), null],
        ],
    ],
    'staff' => [
        'Review.', 'Confirm.',
        'Review booking requests and respond to changes or cancellations.',
        [
            ['Review bookings', 'dashboard?status=pending', 'inbox'],
            ['Customer requests', 'dashboard?view=requests', null],
        ],
    ],
    'admin' => [
        'Manage', 'EchoShot.',
        'Manage account access and keep the booking calendar up to date.',
        [
            ['Manage users', 'dashboard?view=users', 'users'],
            ['Availability', 'dashboard?view=schedule', null],
        ],
    ],
    default => [
        $home['hero_lead'], $home['hero_accent'],
        $home['hero_description'],
        [
            [$home['hero_booking'], '#booking', 'calendar'],
            [$home['hero_services'], '#services', null],
        ],
    ],
};
$rules = scheduling_rules();
$pricing = site_settings('pricing');
$rates = array_filter($pricing['values'], static fn(array $package): bool => $package['published']);
$loopbackAddresses = ['localhost', '127.0.0.1', '::1', '[::1]'];
if ($pricing['revision'] === 0 && in_array(parse_url($config['url'], PHP_URL_HOST), $loopbackAddresses, true)
    && in_array($_SERVER['REMOTE_ADDR'] ?? '', $loopbackAddresses, true)) {
    $sampleInclusions = [
        'essentials' => ['On-site booth and attendant', 'Instant photo strips', 'One custom print layout'],
        'celebration' => ['Everything in The Essentials', 'Themed backdrop and props', 'Digital copies'],
        'full-frame' => ['Everything in Celebration', 'Two custom print layouts', 'Extended booth coverage'],
    ];
    $prices = $config['local_draft_event_prices'];
    if (is_array($prices)) {
        foreach ($prices as $packageId => $price) {
            if (isset($sampleInclusions[$packageId], PACKAGES[$packageId][1]) && is_int($price) && $price > 0) {
                $rates[$packageId] = ['price_cents' => $price * 100, 'inclusions' => $sampleInclusions[$packageId]];
            }
        }
    }
}
page_start('Photobooth bookings for your next celebration', 'public-page');
public_header($user);
?>
<main id="main" tabindex="-1">
<section class="hero" id="home" aria-labelledby="hero-title"><div class="wrap hero-grid">
<div class="hero-copy">
  <h1 id="hero-title"><?= h($heroLead) ?> <em><?= h($heroAccent) ?></em></h1>
  <p class="hero-description"><?= h($heroDescription) ?></p>
  <div class="actions">
    <?php foreach ($heroActions as $index => [$label, $href, $symbol]): ?>
    <a class="button button-<?= $index === 0 ? 'primary' : 'outline' ?>" href="<?= h($href) ?>"><?php if ($symbol): ?><?= icon($symbol) ?> <?php endif; ?><?= h($label) ?></a>
    <?php endforeach; ?>
  </div>
</div>
<?php hero_overview($user); ?>
<div class="hero-media" data-hero-media>
  <div class="hero-photo">
    <img src="<?= h($photos['hero']['src']) ?>" alt="" width="<?= $photos['hero']['width'] ?>" height="<?= $photos['hero']['height'] ?>" fetchpriority="high">
    <?php if (!$photos['hero']['uploaded']): ?>
    <video class="hero-video" data-src="<?= h(asset_url('images/photobooth-demo-loop.mp4')) ?>" muted loop playsinline preload="none" aria-hidden="true" disablepictureinpicture disableremoteplayback></video>
    <?php endif; ?>
  </div>
</div>
</div>
</section>
<section class="event-carousel" aria-label="Events we cover" aria-describedby="event-carousel-help" data-event-carousel>
  <p class="sr-only" id="event-carousel-help" hidden>Tap the carousel or press Space to pause or resume movement.</p>
  <div class="event-carousel-window">
    <div class="event-carousel-track">
      <ul class="event-carousel-list">
        <li><?= icon('camera') ?> <?= h($home['event_weddings']) ?></li>
        <li><?= icon('sparkles') ?> <?= h($home['event_birthdays']) ?></li>
        <li><?= icon('calendar') ?> <?= h($home['event_schools']) ?></li>
        <li><?= icon('users') ?> <?= h($home['event_companies']) ?></li>
      </ul>
    </div>
  </div>
  <p class="sr-only" role="status"></p>
</section>

<section class="section wrap" id="services" aria-labelledby="services-title">
<header class="section-head"><h2 id="services-title"><?= h($home['services_title']) ?></h2><p><?= h($home['services_intro']) ?></p></header>
<div class="service-grid">
<?php foreach (['sessions', 'layouts'] as $slot): $photo = $photos[$slot]; ?>
<article class="service-card">
  <div class="service-image"><img src="<?= h($photo['src']) ?>" alt="<?= h($photo['alt']) ?>" width="<?= $photo['width'] ?>" height="<?= $photo['height'] ?>" loading="lazy"></div>
  <div class="service-body"><h3><?= h($home[$slot . '_title']) ?></h3><p><?= h($home[$slot . '_intro']) ?></p><a class="text-link" href="#booking"><?= h($home[$slot . '_action']) ?></a></div>
</article>
<?php endforeach; ?>
<article class="service-card service-card-feature"><div class="service-body"><h3><?= h($home['custom_title']) ?></h3><p><?= h($home['custom_intro']) ?></p><a class="button button-secondary" href="#booking"><?= h($home['custom_action']) ?></a></div></article>
</div>
<?php if ($rates): ?>
<section class="event-pricing" aria-labelledby="event-pricing-title">
  <header class="section-head">
    <h3 id="event-pricing-title">Event pricing</h3>
    <p>Compare booth times and package rates. EchoShot will confirm your setup and final price during review.</p>
  </header>
  <div class="rate-list">
    <?php foreach ($rates as $packageId => $rate): [$name, $hours] = PACKAGES[$packageId]; ?>
    <article class="rate-card">
      <h4><?= h($name) ?></h4>
      <p class="rate-meta"><strong>₱<?= h(display_package_price($rate['price_cents'])) ?></strong><span><?= h($hours) ?> hours</span></p>
      <?php if ($rate['inclusions']): ?>
      <ul aria-label="<?= h($name) ?> inclusions">
        <?php foreach ($rate['inclusions'] as $item): ?>
        <li><?= icon('check') ?> <?= h($item) ?></li>
        <?php endforeach; ?>
      </ul>
      <?php endif; ?>
    </article>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>
</section>

<section class="section process-section" id="how-it-works" aria-labelledby="process-title"><div class="wrap">
<header class="section-head"><h2 id="process-title"><?= h($home['process_title']) ?></h2><p><?= h($home['process_intro']) ?></p></header>
<div class="process-grid">
<?php foreach (['first' => 'sparkles', 'second' => 'calendar', 'third' => 'check'] as $step => $symbol): ?>
  <article class="process-card"><span class="process-icon"><?= icon($symbol) ?></span><h3><?= h($home["process_{$step}_title"]) ?></h3><p><?= h($home["process_{$step}_intro"]) ?></p></article>
<?php endforeach; ?>
</div>
</div></section>

<section class="section wrap" id="booking" aria-labelledby="booking-title">
<header class="section-head"><h2 id="booking-title" tabindex="-1"><?= h($home['booking_title']) ?></h2><p><?= h($home['booking_intro']) ?></p></header>
<?php if (!$user): ?>
<div class="panel booking-access">
  <span class="booking-accent-icon"><?= icon('calendar') ?></span>
  <div><h3><?= h($home['booking_access_title']) ?></h3><p><?= h($home['booking_access_intro']) ?></p></div>
  <div class="actions"><a class="button button-primary" href="login?mode=register&amp;book=1">Create account</a><a class="button button-outline" href="login?book=1">Sign in</a></div>
</div>
<?php elseif ($user['role'] !== 'customer'): ?>
<div class="panel guest-panel"><h3>Welcome back, <?= h($user['display_name']) ?>.</h3><p>Customer requests and the booking schedule are in your workspace.</p><a class="button button-primary" href="dashboard">Open workspace</a></div>
<?php else: ?>
<div class="booking-layout booking-wizard">
<div class="panel booking-main booking-card">
<ol class="stepper" aria-label="Booking steps">
  <li><button type="button" data-go-step="1" aria-current="step"><span>1</span> Event</button></li>
  <li><button type="button" data-go-step="2" disabled><span>2</span> Date</button></li>
  <li><button type="button" data-go-step="3" disabled><span>3</span> Review</button></li>
</ol>
<form id="booking-form" method="post" action="booking-api" data-opening-minute="<?= (int) $rules['opening_minute'] ?>" data-closing-minute="<?= (int) $rules['closing_minute'] ?>" data-min-hours="<?= (int) $rules['min_hours'] ?>" data-max-hours="<?= (int) $rules['max_hours'] ?>" data-setup-buffer-minutes="<?= (int) $rules['setup_buffer_minutes'] ?>" data-teardown-buffer-minutes="<?= (int) $rules['teardown_buffer_minutes'] ?>">
<input type="hidden" name="packageId" value="custom">
<section class="stage" data-stage="1" aria-labelledby="stage-1-title"><h3 id="stage-1-title" tabindex="-1">Your event</h3><div class="field-grid">
<label>Occasion <select name="eventType" required><option value="">Select</option><?php foreach (EVENT_TYPES as $type): ?><option><?= h($type) ?></option><?php endforeach; ?></select></label>
<label>Booth time <select name="duration" required><?php for ($h = $rules['min_hours']; $h <= $rules['max_hours']; $h++): ?><option value="<?= (int) $h ?>" <?= $h === 2 ? 'selected' : '' ?>><?= (int) $h ?> <?= $h === 1 ? 'hour' : 'hours' ?></option><?php endfor; ?></select></label>
<label class="wide">Photo setup or package <textarea name="customDetails" rows="2" maxlength="400" required placeholder="Describe your setup, print layout, or theme."></textarea><span class="field-hint">Quote confirmed during review.</span></label>
</div></section>
<section class="stage" data-stage="2" hidden aria-labelledby="stage-2-title"><h3 id="stage-2-title" tabindex="-1">Date and venue</h3><p class="muted">Times are in Philippine time.</p><div class="field-grid">
<label>Event date <input type="date" name="eventDate" min="<?= date('Y-m-d') ?>" required></label>
<label>Start time <input type="time" name="startTime" min="<?= time_input($rules['opening_minute'] + $rules['setup_buffer_minutes']) ?>" max="<?= time_input($rules['closing_minute'] - $rules['min_hours'] * 60 - $rules['teardown_buffer_minutes']) ?>" required></label>
<label class="wide">Venue or event location <input name="venue" maxlength="120" required placeholder="Venue name and location" autocomplete="street-address"></label>
<div class="field-readout wide"><span>End time</span><strong id="end-time">Choose a start time</strong></div>
</div><div class="availability" id="availability" data-state="unchecked" role="status" aria-live="polite">Choose a date and start time to check the schedule.</div></section>
<section class="stage" data-stage="3" hidden aria-labelledby="stage-3-title"><h3 id="stage-3-title" tabindex="-1">Review and send</h3><div class="review" id="review-details"></div><div class="field-grid">
<label>Your full name <input name="fullName" autocomplete="name" maxlength="100" value="<?= h($user['display_name']) ?>" required></label>
<label>Mobile number <input name="phone" type="tel" autocomplete="tel" inputmode="tel" maxlength="24" required></label>
<label class="wide">Event notes <span class="optional">Optional</span><textarea name="notes" rows="2" maxlength="400" placeholder="Venue instructions or other details"></textarea></label>
</div><p class="notice">Your request starts as <strong>Pending review</strong>. EchoShot confirms your quote and booking after review.</p><p class="field-hint">You and authorized EchoShot staff can view your contact details.</p></section>
<p class="form-error" id="form-error" role="alert" hidden></p><div class="wizard-actions"><button class="button button-outline" id="wizard-back" type="button" hidden>Back</button><button class="button button-primary" id="wizard-next" type="submit">Continue to date &amp; venue</button></div>
</form>
<section class="confirmation" id="confirmation" hidden><span class="result-icon"><?= icon('check') ?></span><h3 tabindex="-1">Request sent</h3><p>EchoShot will review your event details. Follow the status in My bookings.</p><div class="reference"><span>Your booking reference</span><strong id="confirmation-code"></strong></div><div class="actions"><a class="button button-primary" id="confirmation-track" href="customer">View this booking</a><button class="button button-outline" id="new-request" type="button">Request another event</button></div></section>
</div>
<details class="booking-sidebar booking-overview" data-booking-overview>
  <summary><span class="booking-accent-icon"><?= icon('calendar') ?></span> Event summary</summary>
  <div class="booking-overview-body">
    <dl id="booking-summary" class="booking-summary"></dl>
    <p class="summary-note">Availability is checked again when you send your request.</p>
  </div>
</details>
</div>
<?php endif; ?>
</section>
<section class="section wrap faq-section" id="faq" aria-labelledby="faq-title"><header class="section-head"><h2 id="faq-title"><?= h($home['faq_title']) ?></h2></header><div class="faq-list">
<?php for ($number = 1; $number <= 4; $number++): ?>
  <details><summary><?= h($home['faq_' . $number . '_q']) ?></summary><p><?= h($home['faq_' . $number . '_a']) ?></p></details>
<?php endfor; ?>
</div></section>
</main>
<?php site_footer($user, homepage: true); ?>
<script type="module" src="<?= h(asset_url('app.js')) ?>"></script>
<noscript><p class="noscript">JavaScript is needed to check availability and submit the booking form. Account and booking-history pages remain available.</p></noscript>
</body></html>
