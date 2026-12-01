<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/bookings.php';

$user=current_user();
if (!$user) go('login');
if ($_SERVER['REQUEST_METHOD']!=='POST' || !valid_csrf($_POST['csrf']??null)) {
    http_response_code(403);
    exit('Your session changed. Reload the page and try again.');
}
try { flash(change_booking($user,$_POST)); }
catch (BookingError $error) { flash($error->getMessage(),true); }
catch (Throwable $error) {
    error_log('EchoShot booking action error: '.get_class($error).' at line '.$error->getLine());
    flash('The booking action could not be saved. Please reload and try again.',true);
}
go(manager($user) && ($_POST['intent']??'')==='review_request' ? 'dashboard?view=requests' : account_path($user));
