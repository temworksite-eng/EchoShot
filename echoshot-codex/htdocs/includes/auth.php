<?php
declare(strict_types=1);

final class AuthError extends RuntimeException {}

function normalized_email(mixed $value): string
{
    $email = strtolower(trim(scalar_string($value)));
    if ($email === '' || strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new AuthError('Enter a valid email address.', 400);
    }
    return $email;
}

function local_auth_enabled(): bool
{
    global $config;
    return ($config['local_auth_enabled'] ?? true) === true;
}

function oauth_password_setup(?array $user): ?array
{
    $setup = $_SESSION['oauth_password_setup'] ?? null;
    if (!local_auth_enabled() || !$setup || !$user || $setup['user_id'] !== (int)$user['id'] || $setup['expires'] < time()) {
        unset($_SESSION['oauth_password_setup']);
        return null;
    }
    return $setup;
}

function offer_oauth_password(array $user, bool $book): bool
{
    if (!local_auth_enabled() || !$user['email'] || isset($_SESSION['notification_return'])) return false;
    $email = normalized_email($user['email']);
    $loginKey = hash('sha256', $email);
    if (query('SELECT 1 FROM accounts WHERE login_email_key = ? OR (id = ? AND password_hash IS NOT NULL)',
        [$loginKey, $user['id']])->fetchColumn()) return false;

    $_SESSION['oauth_password_setup'] = [
        'user_id' => (int)$user['id'],
        'email' => $email,
        'book' => $book,
        'expires' => time() + 600,
    ];
    return true;
}

function set_oauth_password(array $user, array $input): void
{
    $setup = oauth_password_setup($user);
    if (!$setup) throw new AuthError('Sign in with Google or Facebook again to set an EchoShot password.', 403);
    $password = confirmed_local_password($input);
    $loginKey = hash('sha256', $setup['email']);
    try {
        $updated = query("UPDATE accounts SET login_email_key = ?, password_hash = ?
            WHERE id = ? AND provider IN ('google', 'facebook') AND login_email_key IS NULL AND password_hash IS NULL",
            [$loginKey, password_hash($password, PASSWORD_DEFAULT), $user['id']])->rowCount();
    } catch (PDOException $error) {
        if (($error->errorInfo[1] ?? null) === 1062) {
            throw new AuthError('This email is already used for EchoShot password sign-in. You can continue with your social account.', 409);
        }
        throw $error;
    }
    if ($updated !== 1) throw new AuthError('An EchoShot password could not be added. You can continue with your social account.', 409);
    unset($_SESSION['oauth_password_setup']);
}

/** Count attempts atomically by IP, normalized email, and email/IP pair. */
function consume_auth_limits(string $email): void
{
    global $config;
    $ip = scalar_string($_SERVER['REMOTE_ADDR'] ?? null);
    if (!filter_var($ip, FILTER_VALIDATE_IP)) $ip = 'unknown';
    $window = (int)($config['auth_rate_window_seconds'] ?? 900);
    $window = max(60, min($window, 86400));
    $now = time();
    $limits = [
        'ip:' . $ip => max(1, (int)($config['auth_rate_ip_attempts'] ?? 60)),
        'email:' . $email => max(1, (int)($config['auth_rate_email_attempts'] ?? 20)),
        'pair:' . $ip . '|' . $email => max(1, (int)($config['auth_rate_pair_attempts'] ?? 10)),
    ];
    $buckets = [];
    foreach ($limits as $key => $limit) $buckets[hash('sha256', $key)] = $limit;
    ksort($buckets, SORT_STRING);
    $pdo = db();
    $pdo->beginTransaction();
    try {
        foreach ($buckets as $key => $limit) {
            query('INSERT INTO auth_rate_limits (bucket_key,window_start,attempts,expires_at)
                VALUES (?,?,0,?) ON DUPLICATE KEY UPDATE bucket_key=VALUES(bucket_key)', [$key,$now,$now+$window]);
            $row = query('SELECT window_start,attempts FROM auth_rate_limits WHERE bucket_key=? FOR UPDATE',[$key])->fetch();
            $reset = (int)$row['window_start'] + $window <= $now;
            $attempts = $reset ? 0 : (int)$row['attempts'];
            if ($attempts >= $limit) throw new AuthError('Too many sign-in attempts. Please wait a while before trying again.',429);
            query('UPDATE auth_rate_limits SET attempts=?,window_start=?,expires_at=? WHERE bucket_key=?',
                [$attempts+1,$reset?$now:(int)$row['window_start'],($reset?$now:(int)$row['window_start'])+$window,$key]);
        }
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $error;
    }
    // Bounded cleanup; rate buckets never contain raw email addresses or IPs.
    query('DELETE FROM auth_rate_limits WHERE expires_at < ? LIMIT 100',[$now-86400]);
}

function validate_local_password(mixed $value): string
{
    $password = scalar_string($value);
    $length = iconv_strlen($password,'UTF-8');
    // PASSWORD_DEFAULT currently supports bcrypt; enforce its byte limit without truncation.
    if ($length === false || $length < 12 || strlen($password) > 72 || str_contains($password,"\0")) {
        throw new AuthError('Use a password with at least 12 characters and no more than 72 bytes.',400);
    }
    return $password;
}

function confirmed_local_password(array $input): string
{
    $password = validate_local_password($input['password'] ?? null);
    if (!hash_equals($password, scalar_string($input['password_confirm'] ?? null))) {
        throw new AuthError('The passwords do not match.', 400);
    }
    return $password;
}

function local_account_create(string $displayName, string $email, string $password, string $role='customer'): array
{
    if (!in_array($role,['customer','staff','admin'],true)) throw new AuthError('The account role is invalid.',400);
    $displayName = trim($displayName);
    $length = iconv_strlen($displayName,'UTF-8');
    if ($length === false || $length < 1 || $length > 100 || str_contains($displayName,"\0")) {
        throw new AuthError('Enter a name with 1 to 100 characters.',400);
    }
    $email = normalized_email($email);
    $password = validate_local_password($password);
    $hash = password_hash($password,PASSWORD_DEFAULT);
    $loginKey = hash('sha256', $email);
    try {
        query("INSERT INTO accounts (provider,provider_subject,display_name,email,role,password_hash,login_email_key)
            VALUES ('local',?,?,?,?,?,?)",[$loginKey,$displayName,$email,$role,$hash,$loginKey]);
    } catch (PDOException $error) {
        if ($error->getCode()==='23000') {
            throw new AuthError('This account could not be created. Try signing in if you already have an account.',409);
        }
        throw $error;
    }
    return ['id'=>(int)db()->lastInsertId(),'role'=>$role,'display_name'=>$displayName,'email'=>$email];
}

function local_register(array $input): array
{
    if (!local_auth_enabled()) throw new AuthError('Email sign-in is currently unavailable.',503);
    $email = normalized_email($input['email']??null);
    consume_auth_limits($email);
    $password = confirmed_local_password($input);
    return local_account_create(scalar_string($input['display_name']??null),$email,$password,'customer');
}

function local_authenticate(array $input): array
{
    if (!local_auth_enabled()) throw new AuthError('Email sign-in is currently unavailable.',503);
    $email = normalized_email($input['email']??null);
    consume_auth_limits($email);
    $password = scalar_string($input['password']??null);
    $account = query('SELECT id,role,display_name,email,password_hash FROM accounts WHERE login_email_key = ?',
        [hash('sha256',$email)])->fetch();
    // A valid non-secret dummy hash keeps an absent account on the password verification path.
    $hash = $account && is_string($account['password_hash']) ? $account['password_hash']
        : '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';
    $valid = strlen($password) <= 72 && !str_contains($password,"\0") && password_verify($password,$hash);
    if (!$account || !is_string($account['password_hash']) || !$valid) throw new AuthError('The email or password is incorrect.',401);
    if (password_needs_rehash($hash,PASSWORD_DEFAULT)) {
        query('UPDATE accounts SET password_hash=? WHERE id=?',[password_hash($password,PASSWORD_DEFAULT),$account['id']]);
    }
    unset($account['password_hash']);
    return $account;
}

function start_local_session(array $user): void
{
    start_account_session($user);
}
