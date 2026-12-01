<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/web-push.php';

final class RoleError extends RuntimeException
{
}

$user = current_user();
if (!$user) {
    go('login');
}
if ($user['role'] !== 'admin') {
    http_response_code(403);
    exit('Only an administrator can change account roles.');
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !valid_csrf($_POST['csrf'] ?? null)) {
    http_response_code(403);
    exit('Invalid role request.');
}

$accountId = filter_var($_POST['account_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$role = scalar_string($_POST['role'] ?? null);
$roles = ['customer', 'staff', 'admin'];

if ($accountId === false || !in_array($role, $roles, true)) {
    flash('Choose a valid account and role.', true);
    go('dashboard?view=users');
}

$pdo = db();
$pdo->beginTransaction();
try {
    $account = query('SELECT id, display_name, role FROM accounts WHERE id = ? FOR UPDATE', [$accountId])->fetch();
    if (!$account) {
        throw new RoleError('That account could not be found.');
    }
    if ((int) $account['id'] === (int) $user['id'] && $role !== 'admin') {
        throw new RoleError('Your own administrator role is protected. Ask another administrator if it must be changed.');
    }
    if ($account['role'] === 'admin' && $role !== 'admin') {
        $administrators = query("SELECT id FROM accounts WHERE role = 'admin' FOR UPDATE")->fetchAll();
        if (count($administrators) <= 1) {
            throw new RoleError('The final administrator cannot be demoted.');
        }
    }

    query('UPDATE accounts SET role = ? WHERE id = ?', [$role, $accountId]);
    if ($account['role'] !== $role && push_auth()) {
        query('DELETE FROM push_subscriptions WHERE account_id=?', [$accountId]);
    }
    $pdo->commit();
    flash($account['display_name'] . ' is now assigned the ' . ucfirst($role) . ' role.');
} catch (RoleError $error) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    flash($error->getMessage(), true);
} catch (Throwable $error) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    throw $error;
}

go('dashboard?view=users');
