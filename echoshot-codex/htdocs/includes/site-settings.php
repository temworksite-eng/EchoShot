<?php
declare(strict_types=1);

final class SiteSettingsError extends RuntimeException {}

function site_settings(string $section): array
{
    $row = query('SELECT settings_json, revision FROM site_settings WHERE section = ?', [$section])->fetch();
    if (!$row) {
        throw new RuntimeException('A site settings section is missing.');
    }
    return ['values' => json_decode($row['settings_json'], true, flags: JSON_THROW_ON_ERROR), 'revision' => (int) $row['revision']];
}

function save_site_settings(string $section, array $values, int $revision): void
{
    $result = query('UPDATE site_settings SET settings_json = ?, revision = revision + 1 WHERE section = ? AND revision = ?',
        [json_encode($values, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), $section, $revision]);
    if ($result->rowCount() !== 1) {
        throw new SiteSettingsError('Someone saved changes to this section while you were editing. Review the latest values and try again.', 409);
    }
}

function settings_revision(mixed $value): int
{
    $revision = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 4294967295]]);
    if ($revision === false) {
        throw new SiteSettingsError('Reload Settings and try again.', 409);
    }
    return $revision;
}

function settings_text(mixed $value, string $label, int $max, bool $required = true): string
{
    $text = trim(scalar_string($value));
    $length = iconv_strlen($text, 'UTF-8');
    if ($length === false || str_contains($text, "\0") || $length > $max || ($required && $text === '')) {
        $requirement = $required ? "must contain 1 to $max characters." : "must contain at most $max characters.";
        throw new SiteSettingsError("$label $requirement");
    }
    return $text;
}

function homepage_fields(): array
{
    return [
        'Visitor hero' => [
            'hero_lead' => ['Headline', 'Your event,', 42],
            'hero_accent' => ['Highlighted headline text', 'in focus.', 32],
            'hero_description' => ['Intro', 'A mobile photobooth for the people and moments worth bringing together.', 200],
            'hero_booking' => ['Booking button', 'Plan your event', 28],
            'hero_services' => ['Services button', 'Explore services', 28],
        ],
        'Event carousel' => [
            'event_weddings' => ['Weddings', 'Weddings', 30],
            'event_birthdays' => ['Birthdays', 'Birthdays & debuts', 30],
            'event_schools' => ['Schools', 'School events', 30],
            'event_companies' => ['Companies', 'Company celebrations', 30],
        ],
        'Services' => [
            'services_title' => ['Section heading', 'The photobooth', 42],
            'services_intro' => ['Section intro', 'Choose the occasion and share the photo setup and layout you have in mind.', 240],
            'sessions_title' => ['Sessions heading', 'Photobooth sessions', 34],
            'sessions_intro' => ['Sessions description', 'Give your guests a place to get in the frame. Choose the date, venue and booth time that suit your event.', 280],
            'sessions_action' => ['Sessions link', 'Request a setup', 30],
            'layouts_title' => ['Layouts heading', 'Photo layouts', 34],
            'layouts_intro' => ['Layouts description', 'Share your theme and preferred photo layout. EchoShot will review the print options with you.', 280],
            'layouts_action' => ['Layouts link', 'Share your theme', 30],
            'custom_title' => ['Custom requests heading', 'Custom requests', 34],
            'custom_intro' => ['Custom requests description', 'Tell us what you have in mind and we’ll work through the setup, inclusions and price with you.', 280],
            'custom_action' => ['Custom requests link', 'Ask for a quote', 30],
        ],
        'How it works' => [
            'process_title' => ['Section heading', 'How it works', 42],
            'process_intro' => ['Section intro', 'Send an event request and follow its progress in your account.', 240],
            'process_first_title' => ['First step heading', 'Tell us your idea', 38],
            'process_first_intro' => ['First step description', 'Choose the occasion and describe the setup you have in mind.', 240],
            'process_second_title' => ['Second step heading', 'Check your schedule', 38],
            'process_second_intro' => ['Second step description', 'Add the date, time, duration, and venue. Availability is checked against the booking schedule.', 240],
            'process_third_title' => ['Third step heading', 'Follow the update', 38],
            'process_third_intro' => ['Third step description', 'Send your request and keep your reference. EchoShot reviews the details before confirming.', 240],
        ],
        'Booking introduction' => [
            'booking_title' => ['Section heading', 'Plan your event', 42],
            'booking_intro' => ['Section intro', 'Send a request for your date and setup. EchoShot will review the details before confirming.', 240],
            'booking_access_title' => ['Visitor panel heading', 'Start your booking', 42],
            'booking_access_intro' => ['Visitor panel description', 'Sign in to send and track your request.', 200],
        ],
        'Frequently asked questions' => [
            'faq_title' => ['Section heading', 'Common questions', 42],
            'faq_1_q' => ['Question 1', 'Is my booking confirmed when I send a request?', 140],
            'faq_1_a' => ['Answer 1', 'Your request starts as Pending review. EchoShot must approve it before its status becomes Confirmed. Check My bookings for the current status.', 500],
            'faq_2_q' => ['Question 2', 'How do I know the package price?', 140],
            'faq_2_a' => ['Answer 2', 'Describe your event and the photo setup you need. EchoShot confirms the inclusions and price during the review. No payment is collected on this website.', 500],
            'faq_3_q' => ['Question 3', 'Can I change or cancel my request?', 140],
            'faq_3_a' => ['Answer 3', 'Open a pending or confirmed booking in My bookings and submit a change or cancellation request. The existing booking stays in place while EchoShot reviews it.', 500],
            'faq_4_q' => ['Question 4', 'Where can I find my booking?', 140],
            'faq_4_a' => ['Answer 4', 'Sign in to My bookings. You can search by the reference shown after submission and view the updates associated with your account.', 500],
        ],
    ];
}

function homepage_copy(array $saved): array
{
    $defaults = array_map(static fn(array $definition): string => $definition[1], array_merge(...array_values(homepage_fields())));
    return array_replace($defaults, array_intersect_key($saved, $defaults));
}

function validate_homepage_settings(array $input): array
{
    $values = [];
    foreach (homepage_fields() as $fields) {
        foreach ($fields as $key => [$label, , $max]) {
            $values[$key] = settings_text($input[$key] ?? null, $label, $max);
        }
    }
    return $values;
}

function validate_package_settings(array $input): array
{
    $values = [];
    foreach (PACKAGES as $id => [$label, $hours]) {
        if ($hours === null) continue;
        $package = is_array($input[$id] ?? null) ? $input[$id] : [];
        $price = trim(scalar_string($package['price'] ?? null));
        $published = ($package['published'] ?? '') === '1';
        $cents = null;
        if ($price !== '') {
            if (!preg_match('/^([0-9]{1,7})(?:\.([0-9]{1,2}))?$/D', $price, $parts)) {
                throw new SiteSettingsError("$label needs a price in pesos with up to two decimal places.");
            }
            $cents = (int) $parts[1] * 100 + (int) str_pad($parts[2] ?? '', 2, '0');
            if ($cents === 0) throw new SiteSettingsError("$label needs a price greater than zero.");
        }
        if ($published && $cents === null) throw new SiteSettingsError("Enter a price before showing $label on the homepage.");
        $inclusions = settings_text($package['inclusions'] ?? '', "$label inclusions", 700, false);
        $values[$id] = ['price_cents' => $cents, 'published' => $published,
            'inclusions' => array_values(array_filter(array_map('trim', preg_split('/\R/u', $inclusions)), static fn(string $line): bool => $line !== ''))];
    }
    return $values;
}

function display_package_price(int $cents, string $thousands = ','): string
{
    return number_format($cents / 100, $cents % 100 === 0 ? 0 : 2, '.', $thousands);
}

function validate_booking_rules(array $input): array
{
    $open = scalar_string($input['opening_time'] ?? null);
    $close = scalar_string($input['closing_time'] ?? null);
    $clock = '/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D';
    if (!preg_match($clock, $open) || !preg_match($clock, $close)) {
        throw new SiteSettingsError('Enter the opening and closing times.');
    }
    $minutes = start_minute($open);
    $closing = $close === '00:00' ? 1440 : start_minute($close);
    $limits = ['min_hours' => [1, 24, 'Minimum booth time'], 'max_hours' => [1, 24, 'Maximum booth time'],
        'setup_buffer_minutes' => [0, 720, 'Setup time'], 'teardown_buffer_minutes' => [0, 720, 'Pack-up time']];
    $rules = ['opening_minute' => $minutes, 'closing_minute' => $closing];
    foreach ($limits as $key => [$min, $max, $label]) {
        $value = filter_var($input[$key] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $max]]);
        if ($value === false) throw new SiteSettingsError("$label must be a whole number from $min to $max.");
        $rules[$key] = $value;
    }
    if ($closing <= $minutes || $rules['max_hours'] < $rules['min_hours']) {
        throw new SiteSettingsError('Closing must follow opening, and maximum booth time must be at least the minimum.');
    }
    if ($rules['max_hours'] * 60 + $rules['setup_buffer_minutes'] + $rules['teardown_buffer_minutes'] > $closing - $minutes) {
        throw new SiteSettingsError('Maximum booth time, setup, and pack-up must fit inside the booking window.');
    }
    $rules['blocking_statuses'] = ($input['hold_pending'] ?? '') === '1' ? ['pending', 'confirmed'] : ['confirmed'];
    return $rules;
}

const SITE_PHOTO_MAX_BYTES = 1048576;
const SITE_PHOTO_TYPES = [IMAGETYPE_JPEG => 'image/jpeg', IMAGETYPE_PNG => 'image/png', IMAGETYPE_WEBP => 'image/webp'];

function site_photo_slots(): array
{
    return [
        'hero' => ['Hero background', 'images/photobooth-thibault-copleux.webp', '', 1796, 1200],
        'sessions' => ['Photobooth sessions', 'images/photobooth-event-yanhao-fang.webp', 'Guests using a ring-lit photo booth at an event', 1560, 1040],
        'layouts' => ['Photo layouts', 'images/photobooth-strips-crystal-wen.webp', 'A hand holding three black-and-white photo booth strips', 1360, 1020],
    ];
}

function site_photos(): array
{
    $rows = query('SELECT slot, image_hash, width, height, alt_text, revision FROM site_photos')->fetchAll(PDO::FETCH_ASSOC | PDO::FETCH_UNIQUE);
    $photos = [];
    foreach (site_photo_slots() as $slot => [$label, $asset, $alt, $width, $height]) {
        $row = $rows[$slot] ?? [];
        $uploaded = isset($row['image_hash']);
        $photos[$slot] = ['label' => $label, 'uploaded' => $uploaded, 'revision' => (int) ($row['revision'] ?? 0),
            'src' => $uploaded ? 'site-photo?' . http_build_query(['slot' => $slot, 'v' => $row['image_hash']]) : asset_url($asset),
            'alt' => $uploaded ? $row['alt_text'] : $alt, 'width' => $uploaded ? (int) $row['width'] : $width,
            'height' => $uploaded ? (int) $row['height'] : $height];
    }
    return $photos;
}

function validate_site_photo(string $bytes): array
{
    if ($bytes === '' || strlen($bytes) > SITE_PHOTO_MAX_BYTES) {
        throw new SiteSettingsError('Choose a photo up to 1 MB.');
    }
    $size = @getimagesizefromstring($bytes);
    $mime = (new finfo(FILEINFO_MIME_TYPE))->buffer($bytes);
    if (!$size || ($type = SITE_PHOTO_TYPES[$size[2]] ?? null) === null || $type !== $mime
        || min($size[0], $size[1]) < 1 || max($size[0], $size[1]) > 6000) {
        throw new SiteSettingsError('Choose a valid JPG, PNG, or WebP photo up to 6000 pixels on each side.');
    }
    return [$type, $bytes, hash('sha256', $bytes), $size[0], $size[1]];
}

function save_site_photo(string $slot, array $input, array $file, int $revision): void
{
    if (!isset(site_photo_slots()[$slot])) throw new SiteSettingsError('Choose a homepage photo slot.');
    if (($input['photo_action'] ?? '') === 'restore') {
        $result = query("UPDATE site_photos SET media_type = NULL, image_data = NULL, image_hash = NULL,
            width = NULL, height = NULL, alt_text = '', revision = revision + 1 WHERE slot = ? AND revision = ?", [$slot, $revision]);
    } else {
        $upload = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        $alt = $slot === 'hero' ? '' : settings_text($input['alt_text'] ?? null, 'Photo description', 200);
        if ($upload === UPLOAD_ERR_NO_FILE) {
            $result = query('UPDATE site_photos SET alt_text = ?, revision = revision + 1 WHERE slot = ? AND revision = ? AND image_hash IS NOT NULL',
                [$alt, $slot, $revision]);
            if (!$result->rowCount() && !site_photos()[$slot]['uploaded']) throw new SiteSettingsError('Choose a photo to upload.');
        } else {
            $tmp = scalar_string($file['tmp_name'] ?? null);
            if ($upload !== UPLOAD_ERR_OK || ($file['size'] ?? 0) > SITE_PHOTO_MAX_BYTES || !is_uploaded_file($tmp)) {
                throw new SiteSettingsError('The photo could not be uploaded. Choose a JPG, PNG, or WebP up to 1 MB.');
            }
            $bytes = file_get_contents($tmp, false, null, 0, SITE_PHOTO_MAX_BYTES + 1);
            [$type, $data, $hash, $width, $height] = validate_site_photo($bytes ?: '');
            $result = db()->prepare('UPDATE site_photos SET media_type = ?, image_data = ?, image_hash = ?, width = ?,
                height = ?, alt_text = ?, revision = revision + 1 WHERE slot = ? AND revision = ?');
            // Bind as binary data so UTF-8 connection encoding never interprets the photo.
            $result->bindValue(2, $data, PDO::PARAM_LOB);
            foreach ([1 => $type, 3 => $hash, 4 => $width, 5 => $height, 6 => $alt, 7 => $slot, 8 => $revision] as $index => $value) {
                $result->bindValue($index, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
            }
            $result->execute();
        }
    }
    if ($result->rowCount() !== 1) throw new SiteSettingsError('This photo changed while you were editing. Review the latest photo and try again.', 409);
}
