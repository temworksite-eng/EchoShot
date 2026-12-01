<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/oauth.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !valid_csrf($_POST['csrf'] ?? null)) {
    http_response_code(403);
    exit('Invalid sign-in request.');
}
if ($user = current_user()) {
    go(account_path($user));
}
$provider = scalar_string($_POST['provider'] ?? null);
if (!provider_ready($provider)) {
    flash('This sign-in option is waiting for app credentials.', true);
    go('login');
}

$state = bin2hex(random_bytes(32));
$verifier = bin2hex(random_bytes(32));
$_SESSION['oauth'][$provider] = [
    'state' => $state,
    'verifier' => $verifier,
    'expires' => time() + 600,
    'book' => ($_POST['book'] ?? '') === '1',
];
$params = ['redirect_uri' => oauth_uri($provider), 'response_type' => 'code', 'state' => $state];
if ($provider === 'google') {
    go(oauth_query('https://accounts.google.com/o/oauth2/v2/auth', $params + [
        'client_id' => $config['google_client_id'],
        'scope' => 'openid email profile',
        'code_challenge' => google_challenge($verifier),
        'code_challenge_method' => 'S256',
        'prompt' => 'select_account',
    ]));
}
go(oauth_query('https://www.facebook.com/' . $config['facebook_graph_version'] . '/dialog/oauth', $params + [
    'client_id' => $config['facebook_app_id'],
    'scope' => 'public_profile,email',
]));
