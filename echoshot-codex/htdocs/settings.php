<?php
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
require __DIR__ . '/includes/bookings.php';

$user = current_user();
if (!$user) go('login');
if ($user['role'] !== 'admin') {
    http_response_code(403);
    exit('Only administrators can manage site settings.');
}

$sections = ['homepage' => 'Homepage text', 'photos' => 'Photos', 'pricing' => 'Package prices', 'rules' => 'Booking rules'];
$section = scalar_string($_GET['section'] ?? null);
if (!isset($sections[$section])) $section = 'homepage';
$url = 'settings?section=' . $section;
$method = $_SERVER['REQUEST_METHOD'];
if ($method !== 'GET' && $method !== 'POST') {
    header('Allow: GET, POST');
    http_response_code(405);
    exit;
}
$error = '';
$formValues = [];
if ($method === 'POST') {
    if (!valid_csrf($_POST['csrf'] ?? null)) {
        http_response_code(403);
        exit('Your session changed. Reload Settings and try again.');
    }
    try {
        $revision = settings_revision($_POST['revision'] ?? null);
        $input = is_array($_POST['values'] ?? null) ? $_POST['values'] : [];
        if ($section === 'photos') {
            $photoFile = is_array($_FILES['photo'] ?? null) ? $_FILES['photo'] : [];
            save_site_photo(scalar_string($_POST['slot'] ?? null), $_POST, $photoFile, $revision);
        } else {
            $values = match ($section) {
                'homepage' => validate_homepage_settings($input),
                'pricing' => validate_package_settings($input),
                'rules' => validate_booking_rules($input),
            };
            save_site_settings($section, $values, $revision);
        }
        flash($sections[$section] . ' saved.');
        go($url);
    } catch (SiteSettingsError $exception) {
        $conflict = $exception->getCode() === 409;
        http_response_code($conflict ? 409 : 422);
        $error = $exception->getMessage();
        if (!$conflict) $formValues = $input ?? [];
    }
}

$state = $section === 'photos' ? null : site_settings($section);
page_start('Settings', 'portal-page dashboard-page settings-page');
account_header($user);
?>
<div class="portal-shell">
<?php workspace_nav($user, 'settings'); ?>
<main class="workspace-main" id="main" tabindex="-1">
  <header class="page-heading workspace-heading">
    <h1>Settings</h1>
    <p>Manage what customers see and when they can book.</p>
  </header>
  <?php show_flash(); ?>
  <?php if ($error !== ''): ?><p class="form-error" role="alert"><?= h($error) ?></p><?php endif; ?>
  <nav class="settings-tabs" aria-label="Settings">
    <?php foreach ($sections as $key => $title): ?>
      <a href="settings?section=<?= h($key) ?>"<?= $key === $section ? ' aria-current="page"' : '' ?>><?= h($title) ?></a>
    <?php endforeach; ?>
  </nav>

<?php if ($section === 'homepage'):
    $copy = homepage_copy($state['values']);
?>
<form class="settings-form" action="<?= h($url) ?>" method="post" novalidate>
  <?php csrf_field(); ?>
  <input type="hidden" name="revision" value="<?= $state['revision'] ?>">
  <div class="settings-intro">
    <h2>Homepage text</h2>
    <a class="text-link" href="./">View homepage</a>
  </div>
  <?php foreach (homepage_fields() as $group => $fields): ?>
    <details class="panel settings-group"<?= $group === 'Visitor hero' || $error !== '' ? ' open' : '' ?>>
      <summary><?= h($group) ?></summary>
      <div class="field-grid">
      <?php foreach ($fields as $key => [$label, , $max]):
          $value = scalar_string($formValues[$key] ?? $copy[$key]);
      ?>
        <label<?= $max > 140 ? ' class="wide"' : '' ?>><?= h($label) ?>
          <?php if ($max > 140): ?>
            <textarea name="values[<?= h($key) ?>]" maxlength="<?= $max ?>" rows="2" required><?= h($value) ?></textarea>
          <?php else: ?>
            <input name="values[<?= h($key) ?>]" maxlength="<?= $max ?>" value="<?= h($value) ?>" required>
          <?php endif; ?>
        </label>
      <?php endforeach; ?>
      </div>
    </details>
  <?php endforeach; ?>
  <div class="settings-actions"><button class="button button-primary">Save homepage text</button></div>
</form>
<?php elseif ($section === 'photos'): ?>
  <div class="settings-intro"><h2>Homepage photos</h2><p>Use JPG, PNG, or WebP up to 1 MB per photo.</p></div>
  <div class="settings-photo-list">
    <?php foreach (site_photos() as $slot => $photo): ?>
      <form class="panel settings-photo" method="post" action="<?= h($url) ?>" enctype="multipart/form-data">
        <?php csrf_field(); ?>
        <input type="hidden" name="slot" value="<?= h($slot) ?>">
        <input type="hidden" name="revision" value="<?= $photo['revision'] ?>">
        <input type="hidden" name="MAX_FILE_SIZE" value="<?= SITE_PHOTO_MAX_BYTES ?>">
        <img class="settings-photo-preview" src="<?= h($photo['src']) ?>" width="<?= $photo['width'] ?>" height="<?= $photo['height'] ?>" alt="<?= h($photo['alt']) ?>">
        <div class="settings-photo-fields">
          <h3><?= h($photo['label']) ?></h3>
          <?php if ($slot === 'hero'): ?><p class="field-hint">Uploading a hero photo replaces the video with a still image. Restore the default to bring the video back.</p><?php endif; ?>
          <label><?= $photo['uploaded'] ? 'Replace photo' : 'Choose photo' ?>
            <input type="file" name="photo" accept="image/jpeg,image/png,image/webp">
          </label>
          <?php if ($slot !== 'hero'): ?>
            <label>Photo description for accessibility
              <input name="alt_text" maxlength="200" value="<?= h($photo['uploaded'] ? $photo['alt'] : '') ?>" placeholder="Describe what appears in the photo">
            </label>
          <?php endif; ?>
          <div class="actions">
            <button class="button button-primary" name="photo_action" value="save">Save photo</button>
            <?php if ($photo['uploaded']): ?><button class="button button-outline" name="photo_action" value="restore">Restore default</button><?php endif; ?>
          </div>
        </div>
      </form>
    <?php endforeach; ?>
  </div>
<?php elseif ($section === 'pricing'): ?>
  <form class="settings-form" action="<?= h($url) ?>" method="post">
    <?php csrf_field(); ?>
    <input type="hidden" name="revision" value="<?= $state['revision'] ?>">
    <div class="settings-intro"><h2>Package prices</h2><p>Publish the packages you want to show. Customers still submit a quote request for review.</p></div>
    <?php foreach (PACKAGES as $id => [$label, $hours]):
        if ($hours === null) continue;
        $saved = $state['values'][$id] ?? [];
        $posted = is_array($formValues[$id] ?? null) ? $formValues[$id] : null;
        $price = $posted === null ? (isset($saved['price_cents']) ? display_package_price($saved['price_cents'], '') : '') : scalar_string($posted['price'] ?? null);
        $inclusions = $posted === null ? implode("\n", $saved['inclusions'] ?? []) : scalar_string($posted['inclusions'] ?? null);
        $published = $posted === null ? ($saved['published'] ?? false) : (($posted['published'] ?? '') === '1');
    ?>
      <section class="panel settings-card">
        <h3><?= h($label) ?> <span class="field-hint"><?= $hours ?> hours</span></h3>
        <div class="field-grid">
          <label>Price in pesos <input type="number" inputmode="decimal" name="values[<?= h($id) ?>][price]" min="0.01" max="9999999.99" step="0.01" value="<?= h($price) ?>"></label>
          <label class="checkbox-label"><input type="checkbox" name="values[<?= h($id) ?>][published]" value="1"<?= $published ? ' checked' : '' ?>> Show on homepage</label>
          <label class="wide">What’s included <span class="field-hint">One item per line</span>
            <textarea name="values[<?= h($id) ?>][inclusions]" maxlength="700" rows="3"><?= h($inclusions) ?></textarea>
          </label>
        </div>
      </section>
    <?php endforeach; ?>
    <div class="settings-actions"><button class="button button-primary">Save package prices</button></div>
  </form>
<?php else:
    $rules = scheduling_rules();
    $inputs = array_replace($rules, ['opening_time' => time_input($rules['opening_minute']),
        'closing_time' => time_input($rules['closing_minute'] % 1440),
        'hold_pending' => in_array('pending', $rules['blocking_statuses'], true) ? '1' : '']);
    if ($formValues) $inputs = array_replace($inputs, ['hold_pending' => ''], $formValues);
?>
  <form class="settings-form" action="<?= h($url) ?>" method="post">
    <?php csrf_field(); ?>
    <input type="hidden" name="revision" value="<?= $state['revision'] ?>">
    <div class="settings-intro"><h2>Booking rules</h2><p>Times are in Philippine time. Changes apply to new bookings and reschedule requests.</p></div>
    <section class="panel settings-card">
      <div class="field-grid">
        <label>Opening time <input type="time" name="values[opening_time]" value="<?= h($inputs['opening_time']) ?>" required></label>
        <label>Closing time <input type="time" name="values[closing_time]" value="<?= h($inputs['closing_time']) ?>" required><span class="field-hint">00:00 means midnight at the end of the day.</span></label>
        <?php foreach ([
            'min_hours' => ['Minimum booth time in hours', 1, 24],
            'max_hours' => ['Maximum booth time in hours', 1, 24],
            'setup_buffer_minutes' => ['Setup time in minutes', 0, 720],
            'teardown_buffer_minutes' => ['Pack-up time in minutes', 0, 720],
        ] as $key => [$label, $min, $max]): ?>
          <label><?= h($label) ?><input type="number" name="values[<?= h($key) ?>]" min="<?= $min ?>" max="<?= $max ?>" step="1" value="<?= h(is_scalar($inputs[$key]) ? (string) $inputs[$key] : '') ?>" required></label>
        <?php endforeach; ?>
        <label class="checkbox-label wide"><input type="checkbox" name="values[hold_pending]" value="1"<?= $inputs['hold_pending'] === '1' ? ' checked' : '' ?>> Hold time for pending bookings</label>
      </div>
    </section>
    <div class="settings-actions"><button class="button button-primary">Save booking rules</button></div>
  </form>
<?php endif; ?>
</main>
</div>
<?php site_footer($user); ?>
</body></html>
