<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

function oauth_uri(string $provider): string
{
    global $config;
    return rtrim($config['url'], '/') . '/oauth-' . $provider . '.php';
}

function oauth_query(string $url, array $parameters): string
{
    return $url . '?' . http_build_query($parameters, '', '&', PHP_QUERY_RFC3986);
}

function google_challenge(string $verifier): string
{
    return rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');
}

function facebook_graph(): string
{
    global $config;
    return 'https://graph.facebook.com/' . $config['facebook_graph_version'];
}

function provider_json(string $url, ?array $form = null, ?string $token = null): array
{
    $request = curl_init($url);
    $headers = ['Accept: application/json'];
    if ($token !== null) {
        $headers[] = 'Authorization: Bearer ' . $token;
    }
    curl_setopt_array($request, [
        CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 7,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_HTTPHEADER => $headers,
    ]);
    if ($form !== null) {
        curl_setopt($request, CURLOPT_POST, true);
        curl_setopt($request, CURLOPT_POSTFIELDS, http_build_query($form, '', '&', PHP_QUERY_RFC3986));
    }
    $body = curl_exec($request);
    $status = curl_getinfo($request, CURLINFO_RESPONSE_CODE);
    curl_close($request);
    if (!is_string($body) || $status !== 200) {
        throw new RuntimeException('Provider request failed.');
    }
    $data = json_decode($body, true, 32, JSON_THROW_ON_ERROR);
    if (!is_array($data)) {
        throw new RuntimeException('Provider response was invalid.');
    }
    return $data;
}

function google_profile(string $code, string $verifier): array
{
    global $config;
    $token = provider_json('https://oauth2.googleapis.com/token', [
        'grant_type' => 'authorization_code',
        'code' => $code,
        'client_id' => $config['google_client_id'],
        'client_secret' => $config['google_client_secret'],
        'redirect_uri' => oauth_uri('google'),
        'code_verifier' => $verifier,
    ]);
    $access = scalar_string($token['access_token'] ?? null);
    if ($access === '') {
        throw new RuntimeException('Google access token was missing.');
    }
    $profile = provider_json('https://openidconnect.googleapis.com/v1/userinfo', null, $access);
    return [
        'subject' => scalar_string($profile['sub'] ?? null),
        'name' => scalar_string($profile['name'] ?? null),
        'email' => ($profile['email_verified'] ?? false) === true ? ($profile['email'] ?? null) : null,
    ];
}

function facebook_profile(string $code): array
{
    global $config;
    $token = provider_json(oauth_query(facebook_graph() . '/oauth/access_token', [
        'code' => $code,
        'client_id' => $config['facebook_app_id'],
        'client_secret' => $config['facebook_app_secret'],
        'redirect_uri' => oauth_uri('facebook'),
    ]));
    $access = scalar_string($token['access_token'] ?? null);
    if ($access === '') {
        throw new RuntimeException('Facebook access token was missing.');
    }
    $debug = provider_json(oauth_query(facebook_graph() . '/debug_token', ['input_token' => $access]), null,
        $config['facebook_app_id'] . '|' . $config['facebook_app_secret'])['data'] ?? [];
    if (($debug['is_valid'] ?? false) !== true || ($debug['app_id'] ?? '') !== $config['facebook_app_id']) {
        throw new RuntimeException('Facebook access token was invalid.');
    }
    $profile = provider_json(oauth_query(facebook_graph() . '/me', [
        'fields' => 'id,name,email',
        'appsecret_proof' => hash_hmac('sha256', $access, $config['facebook_app_secret']),
    ]), null, $access);
    $subject = scalar_string($profile['id'] ?? null);
    if ($subject === '' || $subject !== ($debug['user_id'] ?? null)) {
        throw new RuntimeException('Facebook profile did not match the token.');
    }
    return ['subject' => $subject, 'name' => scalar_string($profile['name'] ?? null), 'email' => $profile['email'] ?? null];
}

function sign_in(string $provider, array $profile): array
{
    $subject = $profile['subject'];
    if (!preg_match('/^[A-Za-z0-9._-]{1,191}$/D', $subject)) {
        throw new RuntimeException('Account identifier was invalid.');
    }
    $name = iconv_substr(trim($profile['name']), 0, 191, 'UTF-8') ?: 'EchoShot customer';
    $email = scalar_string($profile['email']);
    $email = strlen($email) <= 254 && filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : null;
    query(
        'INSERT INTO accounts (provider, provider_subject, display_name, email) VALUES (?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE display_name = VALUES(display_name), email = VALUES(email)',
        [$provider, $subject, $name, $email]
    );
    $user = query('SELECT id, role, email FROM accounts WHERE provider = ? AND provider_subject = ?', [$provider, $subject])->fetch();
    start_account_session($user);
    return $user;
}

function complete_oauth(string $provider): never
{
    $pending = $_SESSION['oauth'][$provider] ?? null;
    unset($_SESSION['oauth'][$provider]);
    $state = scalar_string($_GET['state'] ?? null);
    if (!$pending || $pending['expires'] < time() || !hash_equals($pending['state'], $state) || !provider_ready($provider)) {
        flash('This sign-in attempt expired or could not be verified. Please start again.', true);
        go('login');
    }

    $code = scalar_string($_GET['code'] ?? null);
    $back = 'login' . ($pending['book'] ? '?book=1' : '');
    if ($code === '' || isset($_GET['error'])) {
        flash('Sign-in was cancelled or declined. You can try again.', true);
        go($back);
    }
    try {
        $profile = $provider === 'google' ? google_profile($code, $pending['verifier']) : facebook_profile($code);
        $user = sign_in($provider, $profile);
    } catch (Throwable $error) {
        error_log('EchoShot ' . $provider . ' sign-in error: ' . get_class($error) . ' in ' . basename($error->getFile()) . ':' . $error->getLine());
        flash('Sign-in could not finish. Check the provider configuration and database, then try again.', true);
        go($back);
    }
    if (offer_oauth_password($user, $pending['book'])) go('login?mode=password');
    go(post_auth_path($user, $pending['book']));
}
