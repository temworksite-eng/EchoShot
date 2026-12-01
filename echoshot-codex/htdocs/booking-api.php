<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/bookings.php';

function respond(array $data, int $status=200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
    exit;
}
try {
    if ($_SERVER['REQUEST_METHOD']==='GET') {
        // A conflict result contains no customer details or booking identifiers.
        $date=scalar_string($_GET['date']??null);
        $time=scalar_string($_GET['time']??null);
        $hours=(int)filter_var($_GET['hours']??null,FILTER_VALIDATE_INT);
        respond(availability_result($date,$time,$hours));
    }
    if ($_SERVER['REQUEST_METHOD']!=='POST') {
        header('Allow: GET, POST');
        respond(['error'=>'This request method is unavailable.'],405);
    }
    $user=current_user();
    if (!$user || $user['role']!=='customer') respond(['error'=>'Sign in as a customer to request a booking.'],403);
    if (!valid_csrf($_SERVER['HTTP_X_ECHOSHOT_CSRF']??null)) {
        respond(['error'=>'Your session changed. Reload the page and try again.'],403);
    }
    $raw=file_get_contents('php://input',false,null,0,8193);
    if (!is_string($raw) || strlen($raw)>8192) respond(['error'=>'The booking details are too long.'],413);
    $data=json_decode($raw,true);
    if (!is_array($data) || json_last_error()!==JSON_ERROR_NONE) respond(['error'=>'Invalid booking details.'],400);
    respond(['reference'=>create_booking($user,$data)],201);
} catch (BookingError $error) {
    respond(['error'=>$error->getMessage()],$error->getCode() ?: 400);
} catch (Throwable $error) {
    error_log('EchoShot booking API error: '.get_class($error).' at line '.$error->getLine());
    respond(['error'=>'The booking service is temporarily unavailable. Please try again later.'],500);
}
