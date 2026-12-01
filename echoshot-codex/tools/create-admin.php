<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') { http_response_code(404); exit; }
require dirname(__DIR__).'/htdocs/includes/bootstrap.php';
require dirname(__DIR__).'/htdocs/includes/auth.php';

function read_admin_input(string $prompt, bool $secret=false): string
{
    fwrite(STDOUT,$prompt);
    $hide=$secret && DIRECTORY_SEPARATOR==='/' && function_exists('stream_isatty') && stream_isatty(STDIN) && function_exists('shell_exec');
    if ($hide) shell_exec('stty -echo');
    try {
        $line=fgets(STDIN);
        if ($line===false) throw new RuntimeException('Input ended.');
        return rtrim($line,"\r\n");
    } finally {
        if ($hide) { shell_exec('stty echo'); fwrite(STDOUT,"\n"); }
    }
}
try {
    if (query("SELECT 1 FROM accounts WHERE role='admin' LIMIT 1")->fetchColumn()) {
        fwrite(STDERR,"An administrator already exists. Use that account's User Management screen.\n");
        exit(1);
    }
    fwrite(STDOUT,"Create the first EchoShot administrator. No password is supplied by the project.\n");
    $name=read_admin_input('Display name: ');
    $email=normalized_email(read_admin_input('Email: '));
    $password=validate_local_password(read_admin_input('Password (at least 12 characters): ',true));
    $confirm=read_admin_input('Repeat password: ',true);
    if (!hash_equals($password,$confirm)) throw new AuthError('The passwords do not match.',400);
    $pdo=db();
    $adminLock='echoshot_admin_'.substr(hash('sha256',(string)$config['db_name']),0,40);
    if ((int)query('SELECT GET_LOCK(?,10)',[$adminLock])->fetchColumn()!==1) {
        throw new AuthError('Another administrator setup is running. Try again shortly.',409);
    }
    $pdo->beginTransaction();
    // The advisory lock serializes first-admin setup regardless of transaction isolation.
    if (query("SELECT id FROM accounts WHERE role='admin' FOR UPDATE")->fetchColumn()) {
        throw new AuthError('An administrator was created by another session. Sign in with that account.',409);
    }
    local_account_create($name,$email,$password,'admin');
    $pdo->commit();
    query('SELECT RELEASE_LOCK(?)',[$adminLock]);
    unset($adminLock);
    unset($password,$confirm);
    fwrite(STDOUT,"Administrator created. Sign in with the chosen email and password.\n");
    exit(0);
} catch (AuthError $error) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    if (isset($adminLock)) {
        try { query('SELECT RELEASE_LOCK(?)',[$adminLock]); } catch (Throwable $ignored) {}
    }
    fwrite(STDERR,$error->getMessage()."\n"); exit(1);
} catch (Throwable $error) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    if (isset($adminLock)) {
        try { query('SELECT RELEASE_LOCK(?)',[$adminLock]); } catch (Throwable $ignored) {}
    }
    fwrite(STDERR,"Administrator setup failed. Check the database configuration and run the migration first.\n"); exit(1);
}
