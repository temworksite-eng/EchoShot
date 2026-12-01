<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !valid_csrf($_POST['csrf']??null)) {
    http_response_code(403);
    exit('Your session changed. Reload the sign-in page and try again.');
}
$intent=scalar_string($_POST['intent']??null);
$user = current_user();
if ($intent === 'set-password' || $intent === 'skip-password') {
    if (!$user) go('login');
    $setup = oauth_password_setup($user);
    if (!$setup) go(post_auth_path($user));
    if ($intent === 'set-password') {
        try {
            set_oauth_password($user, $_POST);
            flash('Your EchoShot password is ready.');
        } catch (AuthError $error) {
            flash($error->getMessage(), true);
            go('login?mode=password');
        } catch (Throwable $error) {
            error_log('EchoShot password setup error: '.get_class($error).' at line '.$error->getLine());
            flash('Your password could not be saved. Try again or skip this step.', true);
            go('login?mode=password');
        }
    }
    unset($_SESSION['oauth_password_setup']);
    go(post_auth_path($user, $setup['book']));
}
if ($user) go(post_auth_path($user));
$book=($_POST['book']??'')==='1';
$back='login?mode='.($intent==='register'?'register':'login').($book?'&book=1':'');
try {
    $user=match($intent) {
        'login'=>local_authenticate($_POST),
        'register'=>local_register($_POST),
        default=>throw new AuthError('Choose a valid sign-in action.',400),
    };
    start_local_session($user);
    flash($intent==='register'?'Your account is ready.':'Welcome back.');
    go(post_auth_path($user, $book));
} catch (AuthError $error) {
    flash($error->getMessage(),true);
    $_SESSION['auth_email']=substr(trim(scalar_string($_POST['email']??null)),0,254);
    $_SESSION['auth_name']=substr(trim(scalar_string($_POST['display_name']??null)),0,400);
    go($back);
} catch (Throwable $error) {
    error_log('EchoShot local sign-in error: '.get_class($error).' at line '.$error->getLine());
    flash('Sign-in could not finish. Please try again later.',true);
    go($back);
}
