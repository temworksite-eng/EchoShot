<?php
declare(strict_types=1);

require_once __DIR__ . '/notifications.php';

const ACCOUNT_ROLE_LABELS = ['customer' => 'Customer', 'staff' => 'Staff', 'admin' => 'Administrator'];

function icon(string $name): string
{
    $paths = [
        'camera' => '<path d="M4 7h4l2-3h4l2 3h4a1 1 0 0 1 1 1v11a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V8a1 1 0 0 1 1-1Z"/><circle cx="12" cy="13" r="3.5"/>',
        'menu' => '<path d="M4 6h16M4 12h16M4 18h16"/>',
        'close' => '<path d="m6 6 12 12M18 6 6 18"/>',
        'calendar' => '<rect x="3" y="5" width="18" height="16" rx="3"/><path d="M8 3v4m8-4v4M3 10h18m-13 5h2m4 0h2m-8 3h2"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'check' => '<path d="m5 12 4 4L19 6"/>',
        'pin' => '<path d="M19 10c0 5-7 11-7 11S5 15 5 10a7 7 0 0 1 14 0Z"/><circle cx="12" cy="10" r="2.5"/>',
        'location' => '<path d="M19 10c0 5-7 11-7 11S5 15 5 10a7 7 0 0 1 14 0Z"/><circle cx="12" cy="10" r="2.5"/>',
        'spark' => '<path d="M12 3c0 5-4 9-9 9 5 0 9 4 9 9 0-5 4-9 9-9-5 0-9-4-9-9Z"/>',
        'sparkles' => '<path d="M10 3c0 4-3 7-7 7 4 0 7 3 7 7 0-4 3-7 7-7-4 0-7-3-7-7Zm8 12v6m-3-3h6"/>',
        'image' => '<rect x="3" y="3" width="18" height="18" rx="3"/><circle cx="8" cy="8" r="1.5"/><path d="m21 15-5-5L5 21"/>',
        'package' => '<path d="m12 3 9 5-9 5-9-5 9-5ZM3 8v9l9 5 9-5V8M12 13v9M8 5l9 5"/>',
        'home' => '<path d="m3 10 9-7 9 7M5 9v12h14V9M9 21v-7h6v7"/>',
        'grid' => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
        'users' => '<circle cx="9" cy="7" r="3"/><path d="M3 21v-3a6 6 0 0 1 12 0v3M16 4a3 3 0 0 1 0 6m3 11v-3a6 6 0 0 0-2-4.5"/>',
        'user' => '<circle cx="12" cy="7" r="4"/><path d="M4 21v-2a8 8 0 0 1 16 0v2"/>',
        'bell' => '<path d="M18 8a6 6 0 0 0-12 0c0 7-2 7-2 9h16c0-2-2-2-2-9m-8 12a2 2 0 0 0 4 0"/>',
        'inbox' => '<path d="m3 13 3-9h12l3 9v7H3v-7Z"/><path d="M3 13h5l2 3h4l2-3h5"/>',
        'logout' => '<path d="M9 4H4v16h5M10 12h11m-4-4 4 4-4 4"/>',
        'lock' => '<rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3m-4 5v2"/>',
        'mail' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
        'phone' => '<path d="m7 3 3 5-3 2a15 15 0 0 0 7 7l2-3 5 3-1 4C10 22 2 14 3 4l4-1Z"/>',
        'chevron' => '<path d="m6 9 6 6 6-6"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'edit' => '<path d="m16 3 5 5L9 20l-6 1 1-6L16 3ZM13 6l5 5"/>',
        'trash' => '<path d="M3 6h18M9 6V3h6v3M5 6l1 15h12l1-15M10 10v7m4-7v7"/>',
        'search' => '<circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 5 5"/>',
        'shield' => '<path d="m12 3 8 3v6c0 5-8 9-8 9S4 17 4 12V6l8-3Z"/><path d="m8 12 3 3 5-6"/>',
        'info' => '<circle cx="12" cy="12" r="9"/><path d="M12 11v6m0-10h.01"/>',
        'ticket' => '<path d="M3 6h18v4a2 2 0 0 0 0 4v4H3v-4a2 2 0 0 0 0-4V6Zm12 0v2m0 3v2m0 3v2"/>',
        'file' => '<path d="M14 3H5v18h14V8l-5-5ZM14 3v6h5M8 13h8m-8 4h5"/>',
    ];
    return '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . ($paths[$name] ?? $paths['camera']) . '</svg>';
}

function page_start(string $title, string $bodyClass = ''): void
{
    ?>
    <!doctype html>
    <html lang="en">
    <head>
      <meta charset="utf-8">
      <meta name="viewport" content="width=device-width, initial-scale=1">
      <meta name="echoshot-csrf" content="<?= h(csrf()) ?>">
      <meta name="description" content="Explore EchoShot mobile photobooth services, request an event booking, and manage your booking details.">
      <meta name="robots" content="noindex, nofollow">
      <meta name="theme-color" content="#101a2e">
      <title>EchoShot | <?= h($title) ?></title>
      <link rel="icon" href="<?= h(asset_url('mark.svg')) ?>" type="image/svg+xml">
      <link rel="preload" href="<?= h(asset_url('fonts/montserrat.woff2')) ?>" as="font" type="font/woff2" crossorigin>
      <link rel="preload" href="<?= h(asset_url('fonts/bebas-neue.woff2')) ?>" as="font" type="font/woff2" crossorigin>
      <link rel="stylesheet" href="<?= h(asset_url('site.css')) ?>">
      <script src="<?= h(asset_url('site.js')) ?>" defer></script>
    </head>
    <body id="top" class="<?= h($bodyClass) ?>">
    <a class="skip-link" href="#main">Skip to content</a>
    <?php
}

function brand(): void
{
    ?>
    <a class="brand" href="./" aria-label="EchoShot home">
      <span class="brand-mark"><img src="<?= h(asset_url('mark.svg')) ?>" alt="" width="40" height="40"></span>
      <span class="brand-wordmark"><strong>Echo<span>Shot</span></strong><small>MOBILE PHOTOBOOTH</small></span>
    </a>
    <?php
}

function homepage_shortcuts(?array $user): ?array
{
    return match ($user['role'] ?? null) {
        'customer' => [
            'links' => [
                ['My bookings', account_path($user)],
                ['Services', './#services'],
                ['FAQs', './#faq'],
            ],
            'action' => ['New booking', './#booking'],
        ],
        'staff', 'admin' => [
            'links' => [
                ['Bookings', 'dashboard?view=bookings'],
                ['Requests', 'dashboard?view=requests'],
                ['Availability', 'dashboard?view=schedule'],
            ],
            'action' => $user['role'] === 'admin'
                ? ['Manage users', 'dashboard?view=users']
                : ['Review bookings', 'dashboard?status=pending'],
        ],
        default => null,
    };
}

function public_header(?array $user): void
{
    $shortcuts = homepage_shortcuts($user);
    $links = $shortcuts['links'] ?? [
        ['Services', './#services'],
        ['How it works', './#how-it-works'],
        ['My account', 'login'],
    ];
    [$actionLabel, $actionLink] = $shortcuts['action'] ?? ['Request a booking', './#booking'];
    ?>
    <header class="site-header<?= $user ? ' site-header-signed-in' : '' ?>">
      <div class="wrap nav-shell">
        <?php brand(); ?>
        <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="nav-links" aria-label="Open navigation" data-nav-toggle><?= icon($user ? 'menu' : 'user') ?></button>
        <nav id="nav-links" class="site-navigation" aria-label="Main navigation" data-nav-menu>
          <a href="./#home">Home</a>
          <?php foreach ($links as [$label, $href]): ?>
          <a href="<?= h($href) ?>"><?= h($label) ?></a>
          <?php endforeach; ?>
          <a class="button button-primary nav-cta" href="<?= h($actionLink) ?>"><?= h($actionLabel) ?></a>
        </nav>
        <?php if ($user): ?>
        <?php notification_bell($user); account_menu($user); ?>
        <?php endif; ?>
      </div>
    </header>
    <?php
}

function account_menu(array $user): void
{
    ?>
    <details class="home-account" data-header-disclosure>
      <summary class="home-account-trigger" aria-label="<?= h($user['display_name']) ?> account menu">
        <span class="account-avatar"><?= icon('user') ?></span>
        <span class="home-account-name"><?= h($user['display_name']) ?></span>
        <?= icon('chevron') ?>
      </summary>
      <div class="home-account-panel">
        <div class="home-account-identity">
          <strong><?= h($user['display_name']) ?></strong>
          <span><?= h(ACCOUNT_ROLE_LABELS[$user['role']] ?? 'Account') ?></span>
        </div>
        <a class="home-account-action" href="<?= h(account_path($user)) ?>"><?= icon('grid') ?> <?= $user['role'] === 'customer' ? 'My bookings' : 'Dashboard' ?></a>
        <form action="signout" method="post">
          <?php csrf_field(); ?>
          <button class="home-account-action" type="submit"><?= icon('logout') ?> Sign out</button>
        </form>
      </div>
    </details>
    <?php
}

function account_header(array $user, bool $onAccountPage = true): void
{
    $path = account_path($user);
    ?>
    <header class="portal-header site-header-signed-in">
      <div class="wrap portal-nav nav-shell">
        <?php brand(); ?>
        <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="account-navigation" aria-label="Open navigation" data-nav-toggle><?= icon('menu') ?></button>
        <nav id="account-navigation" class="account-navigation" aria-label="Account navigation" data-nav-menu>
          <a href="./">Home</a>
          <a href="<?= h($path) ?>"<?= $onAccountPage ? ' aria-current="page"' : '' ?>><?= $user['role'] === 'customer' ? 'My bookings' : 'Dashboard' ?></a>
        </nav>
        <?php notification_bell($user); account_menu($user); ?>
      </div>
    </header>
    <?php
}

function workspace_nav(array $user, string $active): void
{
    $customer = $user['role'] === 'customer';
    $links = $customer ? [
        ['bookings', 'customer', 'calendar', 'My bookings'],
        ['new', './#booking', 'plus', 'New booking'],
    ] : [
        ['bookings', 'dashboard?view=bookings', 'calendar', 'Bookings'],
        ['requests', 'dashboard?view=requests', 'inbox', 'Requests'],
        ['schedule', 'dashboard?view=schedule', 'clock', 'Availability'],
    ];
    if ($user['role'] === 'admin') {
        $links[] = ['users', 'dashboard?view=users', 'users', 'Users'];
        $links[] = ['settings', 'settings', 'edit', 'Settings'];
    }
    ?>
    <aside class="workspace-sidebar" aria-label="Workspace">
      <div class="sidebar-heading"><span class="workspace-label"><?= $customer ? 'YOUR ACCOUNT' : 'WORKSPACE' ?></span><span class="workspace-role"><?= h(ACCOUNT_ROLE_LABELS[$user['role']] ?? 'Account') ?></span></div>
      <nav class="workspace-navigation" aria-label="Workspace navigation">
        <?php foreach ($links as [$key, $href, $symbol, $label]): ?>
          <a href="<?= h($href) ?>" <?= $active === $key ? 'aria-current="page"' : '' ?>><?= icon($symbol) ?><span><?= h($label) ?></span></a>
        <?php endforeach; ?>
      </nav>
      <div class="sidebar-footer"><a href="./"><?= icon('home') ?><span>Back to website</span></a></div>
    </aside>
    <?php
}

function site_footer(?array $user = null, bool $homepage = false): void
{
    $shortcuts = $homepage ? homepage_shortcuts($user) : null;
    if ($shortcuts) {
        $links = $shortcuts['links'];
        [$actionLabel, $actionLink] = $shortcuts['action'];
    } else {
        $accountLink = $user ? account_path($user) : 'login';
        $manager = $user && $user['role'] !== 'customer';
        $links = [
            ['Services', './#services'],
            ['How it works', './#how-it-works'],
            ['FAQs', './#faq'],
        ];
        if (!$manager) {
            $links[] = [$user ? 'My bookings' : 'My account', $accountLink];
        }
        [$actionLabel, $actionLink] = $manager
            ? ['Open workspace', $accountLink]
            : ['Plan your event', './#booking'];
    }
    ?>
    <footer class="site-footer">
      <div class="wrap footer-main">
        <div class="footer-brand"><?php brand(); ?></div>
        <nav aria-label="Footer navigation">
          <?php foreach ($links as [$label, $href]): ?>
          <a href="<?= h($href) ?>"><?= h($label) ?></a>
          <?php endforeach; ?>
        </nav>
        <a class="button button-primary footer-action" href="<?= h($actionLink) ?>"><?= h($actionLabel) ?></a>
      </div>
      <div class="wrap footer-bottom">
        <small>© <?= h(date('Y')) ?> EchoShot</small>
        <a href="#top">Back to top <span aria-hidden="true">↑</span></a>
      </div>
    </footer>
    <?php
}

function show_flash(): void
{
    $flash = take_flash();
    if ($flash) {
        ?>
        <p class="<?= !empty($flash['error']) ? 'form-error' : 'notice' ?>" role="<?= !empty($flash['error']) ? 'alert' : 'status' ?>"><?= h($flash['message']) ?></p>
        <?php
    }
}
