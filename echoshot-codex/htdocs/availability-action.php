<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/bookings.php';

$user=current_user();
if (!$user) go('login');
if ($user['role']!=='admin' || $_SERVER['REQUEST_METHOD']!=='POST' || !valid_csrf($_POST['csrf']??null)) {
    http_response_code(403);
    exit('This availability action is not authorized.');
}
try { flash(manage_availability($user,$_POST)); }
catch (BookingError $error) { flash($error->getMessage(),true); }
catch (Throwable $error) {
    error_log('EchoShot availability error: '.get_class($error).' at line '.$error->getLine());
    flash('The unavailable period could not be saved. Please try again.',true);
}
go('dashboard?view=schedule');
