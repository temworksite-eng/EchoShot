<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/bookings.php';
$user = current_user();
$mode = scalar_string($_GET['mode'] ?? null);
$setup = $mode === 'password' ? oauth_password_setup($user) : null;
if ($user && !$setup) go(post_auth_path($user));
if (!$user && $mode === 'password') go('login');
$local = local_auth_enabled();
$register = $local && $mode === 'register';
$book = scalar_string($_GET['book'] ?? null) === '1';
$email = scalar_string($_SESSION['auth_email'] ?? null);
$name = scalar_string($_SESSION['auth_name'] ?? null);
unset($_SESSION['auth_email'], $_SESSION['auth_name']);
$title = $setup ? 'Add an EchoShot password' : ($register ? 'Create account' : 'Sign in');
page_start($title, 'auth-page');
public_header($user);
?>
<main class="account-page" id="main" tabindex="-1">
  <div class="account-layout auth-shell">
    <div class="account-visual">
      <img src="<?= h(asset_url('images/celebration-daniel-hobiera.webp')) ?>" alt="Wedding guests celebrating together" width="1800" height="1193">
      <p class="account-photo-title">Your event, in focus.</p>
    </div>
    <section class="account-card" aria-labelledby="account-title">
      <?php if ($local && !$setup): ?>
      <nav class="auth-tabs" aria-label="Account options">
        <a href="login<?= $book ? '?book=1' : '' ?>" <?= !$register ? 'aria-current="page"' : '' ?>>Sign in</a>
        <a href="login?mode=register<?= $book ? '&amp;book=1' : '' ?>" <?= $register ? 'aria-current="page"' : '' ?>>Create account</a>
      </nav>
      <?php endif; ?>
      <header class="auth-heading">
        <h1 id="account-title"><?= h($title) ?></h1>
        <?php if ($setup): ?>
        <p class="muted">Set a password to sign in with email next time.</p>
        <?php else: ?>
        <p class="muted"><?= $book ? 'Continue your booking request.' : ($register ? 'Request and track bookings.' : 'View your bookings and updates.') ?></p>
        <?php endif; ?>
      </header>
      <?php show_flash(); ?>
      <?php if ($setup): ?>
      <form class="auth-form" action="auth-action" method="post">
        <?php csrf_field(); ?>
        <div class="auth-fields">
          <label>Email address <input type="email" name="email" autocomplete="username" value="<?= h($setup['email']) ?>" readonly></label>
          <label>New EchoShot password <input type="password" name="password" autocomplete="new-password" minlength="12" maxlength="72" aria-describedby="password-hint" required></label>
          <span class="field-hint" id="password-hint">Use at least 12 characters and choose a password unique to EchoShot.</span>
          <label>Confirm EchoShot password <input type="password" name="password_confirm" autocomplete="new-password" minlength="12" maxlength="72" required></label>
        </div>
        <button class="button button-primary" type="submit" name="intent" value="set-password">Save password</button>
      </form>
      <form class="auth-skip" action="auth-action" method="post">
        <?php csrf_field(); ?>
        <button class="button button-quiet" type="submit" name="intent" value="skip-password">Skip for now</button>
      </form>
      <?php else: ?>
      <?php if ($local): ?>
      <form class="auth-form<?= $register ? ' auth-registration' : '' ?>" action="auth-action" method="post">
        <?php csrf_field(); ?>
        <input type="hidden" name="intent" value="<?= $register ? 'register' : 'login' ?>">
        <input type="hidden" name="book" value="<?= $book ? '1' : '0' ?>">
        <div class="auth-fields">
          <?php if ($register): ?><label>Full name <input name="display_name" autocomplete="name" maxlength="100" value="<?= h($name) ?>" required></label><?php endif; ?>
          <label>Email address <input type="email" name="email" autocomplete="username" maxlength="254" value="<?= h($email) ?>" required></label>
          <div>
            <label>EchoShot password <input type="password" name="password" autocomplete="<?= $register ? 'new-password' : 'current-password' ?>" <?= $register ? 'minlength="12" aria-describedby="password-hint"' : '' ?> maxlength="72" required></label>
            <?php if ($register): ?><span class="field-hint" id="password-hint">At least 12 characters.</span><?php endif; ?>
          </div>
          <?php if ($register): ?><label>Confirm password <input type="password" name="password_confirm" autocomplete="new-password" minlength="12" maxlength="72" required></label><?php endif; ?>
        </div>
        <button class="button button-primary" type="submit"><?= $register ? 'Create my account' : 'Sign in' ?></button>
      </form>
      <?php endif; ?>
      <?php if (provider_ready('google') || provider_ready('facebook')): ?>
      <div class="auth-divider"><span><?= $local ? 'Or continue with' : 'Continue with' ?></span></div>
      <div class="provider-actions">
        <?php foreach (['google' => 'Google', 'facebook' => 'Facebook'] as $provider => $label): if (!provider_ready($provider)) continue; ?>
        <form action="oauth-start" method="post">
          <?php csrf_field(); ?>
          <input type="hidden" name="provider" value="<?= h($provider) ?>">
          <input type="hidden" name="book" value="<?= $book ? '1' : '0' ?>">
          <button class="button provider-button provider-<?= h($provider) ?>" type="submit">
            <img src="<?= h(asset_url('images/sign-in-' . $provider . '.png')) ?>" alt="" width="20" height="20">
            <?= $register ? 'Sign up with' : 'Sign in with' ?> <?= h($label) ?>
          </button>
        </form>
        <?php endforeach; ?>
      </div>
      <?php elseif (!$local): ?><p class="notice">Account access is currently unavailable. Please contact EchoShot to ask about your event.</p><?php endif; ?>
      <?php endif; ?>
    </section>
  </div>
</main>
<?php site_footer($user); ?>
</body></html>
