<?php
declare(strict_types=1);
/*
 * Real MySQL integration tests. Existing databases are refused.
 * ECHOSHOT_TEST_DB=echoshot_test_<unique> php tests/backend-smoke.php
 * Optional overrides: ECHOSHOT_TEST_DB_HOST/PORT/USER/PASSWORD.
 * The newly created disposable database is dropped on exit.
 */
if (PHP_SAPI!=='cli') { http_response_code(404); exit; }
$name=getenv('ECHOSHOT_TEST_DB')?:'';
if (!preg_match('/^echoshot_test_[a-z0-9_]{1,40}$/D',$name)) {
    fwrite(STDERR,"NOT RUN: Set ECHOSHOT_TEST_DB to a fresh disposable name beginning echoshot_test_.\n"); exit(2);
}
if (!extension_loaded('pdo_mysql') || !extension_loaded('iconv')) {
    fwrite(STDERR,"NOT RUN: PHP requires pdo_mysql and iconv.\n"); exit(2);
}
require dirname(__DIR__).'/htdocs/includes/bootstrap.php';
require dirname(__DIR__).'/htdocs/includes/bookings.php';
require dirname(__DIR__).'/htdocs/includes/auth.php';
require dirname(__DIR__).'/htdocs/includes/notifications.php';
require dirname(__DIR__).'/tools/schema.php';
$checks=0; $created=false; $server=null; $exitCode=0;
function check(bool $ok,string $label): void {
    global $checks;
    if (!$ok) throw new RuntimeException('Check failed: '.$label);
    $checks++; fwrite(STDOUT,"PASS ".$label."\n");
}
function rejects(callable $fn,string $type,int $code,string $label): void {
    try { $fn(); } catch (Throwable $e) { check($e instanceof $type && $e->getCode()===$code,$label); return; }
    throw new RuntimeException('Expected rejection: '.$label);
}
function fetched(string $ref): array { return query('SELECT * FROM bookings WHERE reference=?',[$ref])->fetch(); }
function pending_request(string $ref): array {
    return query("SELECT * FROM booking_requests WHERE booking_reference=? AND status='pending' ORDER BY id DESC LIMIT 1",[$ref])->fetch();
}
function push_audience(string $event): array {
    return query('SELECT s.role FROM push_deliveries d JOIN push_subscriptions s ON s.id=d.subscription_id
                  WHERE d.event_id=? ORDER BY s.role',[$event])->fetchAll(PDO::FETCH_COLUMN);
}
try {
    foreach (['host','port','user','password'] as $key) {
        $v=getenv('ECHOSHOT_TEST_DB_'.strtoupper($key));
        if ($v!==false) $config['db_'.$key]=$key==='port'?(int)$v:$v;
    }
    $server=new PDO(sprintf('mysql:host=%s;port=%d;charset=utf8mb4',$config['db_host'],$config['db_port']),
        $config['db_user'],$config['db_password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    $exists=$server->prepare('SELECT 1 FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME=?');
    $exists->execute([$name]);
    if ($exists->fetchColumn()) throw new RuntimeException('Refusing an existing database. Choose a fresh test name.');
    // The database identifier is restricted by the exact allowlist regex above.
    $server->exec('CREATE DATABASE '.$name.' CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    $created=true; $config['db_name']=$name; $pdo=db();
    // Exercise the additive migration against the original OAuth-only account table.
    $pdo->exec("CREATE TABLE accounts (
      id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
      provider ENUM('google','facebook') NOT NULL,
      provider_subject VARCHAR(191) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
      display_name VARCHAR(191) NOT NULL,email VARCHAR(254) NULL,
      role ENUM('customer','staff','admin') NOT NULL DEFAULT 'customer',
      UNIQUE KEY account_identity(provider,provider_subject)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    query("INSERT INTO accounts(provider,provider_subject,display_name,role) VALUES('google','existing-subject','Existing account','customer')");
    apply_echoshot_schema($pdo,dirname(__DIR__));
    check(query("SELECT display_name FROM accounts WHERE provider='google' AND provider_subject='existing-subject'")->fetchColumn()==='Existing account',
        'migration preserves an existing OAuth identity');
    $password='Test-'.bin2hex(random_bytes(12));
    $customer=local_register(['display_name'=>'Test Customer','email'=>'customer@example.test','password'=>$password,'password_confirm'=>$password]);
    $other=local_account_create('Other Customer','other@example.test',$password);
    $admin=local_account_create('Test Administrator','admin@example.test',$password,'admin');
    $staff=local_account_create('Test Staff','staff@example.test',$password,'staff');
    $encode=fn(string $value): string => rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    putenv('ECHOSHOT_VAPID_PUBLIC='.$encode("\x04".random_bytes(64)));
    putenv('ECHOSHOT_VAPID_PRIVATE='.$encode(random_bytes(32)));
    putenv('ECHOSHOT_VAPID_SUBJECT=mailto:push-test@example.test');
    $vapidTag=hash('sha256',push_auth()['publicKey']);
    foreach ([$customer,$other,$staff,$admin] as $recipient) {
        $endpoint='https://fcm.googleapis.com/fcm/send/test-'.$recipient['id'];
        query('INSERT INTO push_subscriptions (account_id,role,device_hash,endpoint_hash,endpoint,p256dh,auth_secret,vapid_tag)
               VALUES (?,?,?,?,?,?,?,?)',[$recipient['id'],$recipient['role'],bin2hex(random_bytes(32)),
                   hash('sha256',$endpoint),$endpoint,$encode("\x04".random_bytes(64)),$encode(random_bytes(16)),$vapidTag]);
    }
    check(push_endpoint_allowed('https://fcm.googleapis.com/fcm/send/test') &&
        !push_endpoint_allowed('https://fcm.googleapis.com@127.0.0.1/fcm/send/test') &&
        !push_endpoint_allowed('https://fcm.googleapis.com.evil.example/fcm/send/test') &&
        !push_endpoint_allowed('https://fcm.googleapis.com:8443/fcm/send/test'),
        'Web Push destination is restricted to a supported HTTPS push service');
    check($customer['role']==='customer','public registration cannot select a privileged role');
    $hash=query('SELECT password_hash FROM accounts WHERE id=?',[$customer['id']])->fetchColumn();
    check($hash!==$password && password_verify($password,$hash),'password is stored as a valid hash');
    check((int)local_authenticate(['email'=>'CUSTOMER@EXAMPLE.TEST','password'=>$password])['id']===(int)$customer['id'],'normalized email signs in');
    rejects(fn()=>local_authenticate(['email'=>'customer@example.test','password'=>'Incorrect-password']),AuthError::class,401,'incorrect password rejected');
    rejects(fn()=>local_register(['display_name'=>'Duplicate','email'=>'CUSTOMER@example.test','password'=>$password,'password_confirm'=>$password]),
        AuthError::class,409,'duplicate local identity rejected');
    $count=(int)query('SELECT COUNT(*) FROM accounts')->fetchColumn();
    query('UPDATE accounts SET login_email_key = NULL WHERE id = ?', [$other['id']]);
    apply_echoshot_schema($pdo,dirname(__DIR__));
    check((int)query('SELECT COUNT(*) FROM accounts')->fetchColumn()===$count,'repeated migration preserves records');
    check((int)local_authenticate(['email'=>$other['email'],'password'=>$password])['id']===$other['id'],
        'migration backfills password login for a preexisting local account');
    foreach (['google', 'facebook'] as $provider) {
        $email = $provider . '@example.test';
        query("INSERT INTO accounts (provider, provider_subject, display_name, email) VALUES (?, ?, 'Social customer', ?)",
            [$provider, 'subject-' . $provider, $email]);
        $social = ['id' => (int)db()->lastInsertId(), 'email' => $email];
        $credentials = ['email' => 'ignored@example.test', 'password' => $password, 'password_confirm' => $password];
        rejects(fn()=>set_oauth_password($social, $credentials),AuthError::class,403,'password setup requires a recent social sign-in');
        check(offer_oauth_password($social, true) && oauth_password_setup($social)['book'] === true,
            'recent ' . $provider . ' sign-in offers password setup and preserves booking return');
        rejects(fn()=>set_oauth_password($social, array_replace($credentials, ['password_confirm' => 'different-password'])),
            AuthError::class,400,'password setup validates confirmation');
        set_oauth_password($social, $credentials);
        check((int)local_authenticate(['email'=>$email,'password'=>$password])['id']===$social['id'] && !offer_oauth_password($social, false),
            $provider . ' and email password sign-in use the same account');
        rejects(fn()=>local_register(['display_name'=>'Duplicate','email'=>$email,'password'=>$password,'password_confirm'=>$password]),
            AuthError::class,409,'local registration preserves the existing social password login');
    }
    query("INSERT INTO accounts (provider, provider_subject, display_name, email) VALUES ('facebook', 'shared-email', 'Other social account', ?)",
        [$admin['email']]);
    $shared = ['id' => (int)db()->lastInsertId(), 'email' => $admin['email']];
    check(!offer_oauth_password($shared, false) && !offer_oauth_password(array_replace($shared, ['email'=>null]), false)
        && (int)local_authenticate(['email'=>$admin['email'],'password'=>$password])['id']===$admin['id'],
        'shared or missing provider email does not take over an existing login');
    $raceEmail = 'race@example.test';
    query("UPDATE accounts SET email = ? WHERE id = ?", [$raceEmail, $shared['id']]);
    $shared['email'] = $raceEmail;
    check(offer_oauth_password($shared, false), 'password enrollment can begin for an unused email');
    $winner = local_account_create('Local customer', $raceEmail, $password);
    rejects(fn()=>set_oauth_password($shared, $credentials),AuthError::class,409,'concurrent local registration keeps its password login');
    check((int)local_authenticate(['email'=>$raceEmail,'password'=>$password])['id']===$winner['id'],
        'a rejected password setup preserves the other account');
    unset($_SESSION['oauth_password_setup']);
    $_SESSION['user_id']=$customer['id'];
    $day=(new DateTimeImmutable('+10 days'))->format('Y-m-d');
    $next=(new DateTimeImmutable('+11 days'))->format('Y-m-d');
    $input=['packageId'=>'custom','eventType'=>'Wedding','date'=>$day,'time'=>'12:00','hours'=>2,
        'venue'=>'Test Venue','fullName'=>'Test Customer','phone'=>'09170000000',
        'notes'=>'Preserve this note','customDetails'=>'Please quote a two-hour booth.'];
    $ref=create_booking($customer,$input);
    check(fetched($ref)['status']==='pending','valid booking saved as pending');
    $pendingNotices=notification_items($staff);
    check(count($pendingNotices)===1 && $pendingNotices[0]['reference']===$ref && $pendingNotices[0]['event_type']==='booking_submitted',
        'new booking appears in the staff notification history');
    check(notification_items($customer)===[],'a newly submitted booking does not notify its own customer');
    $submitted=(string)query("SELECT id FROM booking_events WHERE booking_reference=? AND event_type='booking_submitted'",[$ref])->fetchColumn();
    check(push_audience($submitted)===['staff','admin'],'new booking queues one push per subscribed manager device');
    check(notification_event_destination($staff,$submitted)==="dashboard?view=bookings&reference=$ref#booking-$ref" &&
        notification_event_destination($customer,$submitted)===null,'new booking alert opens the exact authorized dashboard record');
    notification_mark_read($staff, [$submitted]);
    notification_mark_read($staff, [$submitted]);
    check(notification_counts($staff)===['total'=>1,'unread'=>0] &&
        notification_counts($admin)===['total'=>1,'unread'=>1] && notification_items($staff,true)===[],
        'reading a notification is idempotent and affects only the signed-in account');
    notification_mark_unread($staff, $submitted);
    notification_mark_unread($staff, $submitted);
    check(notification_counts($staff)===['total'=>1,'unread'=>1] &&
        array_column(notification_items($staff,true), 'event_type')===['booking_submitted'],
        'mark unread restores the event to the filter and is safe to retry');
    notification_mark_read($staff, [$submitted]);
    rejects(fn()=>create_booking($customer,$input),BookingError::class,409,'overlapping reservation rejected');
    rejects(fn()=>create_booking($customer,[...$input,'packageId'=>'essentials']),BookingError::class,400,'unpublished package rejected');
    rejects(fn()=>create_booking($staff,[...$input,'time'=>'16:00']),BookingError::class,403,'staff cannot submit as customer');
    rejects(fn()=>create_booking($customer,[...$input,'venue'=>'']),BookingError::class,400,'missing required field rejected server-side');
    rejects(fn()=>accessible_booking($ref,$other),BookingError::class,404,'other customer cannot view this booking');
    check(availability_result($day,'14:00',1)['code']==='ok','adjacent non-overlap available with zero buffers');
    manage_availability($admin,['intent'=>'create','date'=>$day,'start_time'=>'16:00','end_time'=>'18:00','reason'=>'Maintenance']);
    $block=query('SELECT * FROM availability_blocks ORDER BY id DESC LIMIT 1')->fetch();
    check(availability_result($day,'16:00',1)['code']==='conflict','owner unavailable period blocks requests');
    rejects(fn()=>manage_availability($staff,['intent'=>'remove','id'=>$block['id'],'revision'=>0]),BookingError::class,403,'staff cannot alter availability');
    rejects(fn()=>manage_availability($admin,['intent'=>'create','date'=>$day,'start_time'=>'11:00','end_time'=>'13:00','reason'=>'Overlap']),
        BookingError::class,409,'unavailable period cannot silently override active booking');
    manage_availability($admin,['intent'=>'update','id'=>$block['id'],'revision'=>0,'date'=>$day,'start_time'=>'17:00','end_time'=>'19:00','reason'=>'Revised']);
    check(availability_result($day,'16:00',1)['code']==='ok','updated unavailable period releases previous interval');
    rejects(fn()=>manage_availability($admin,['intent'=>'remove','id'=>$block['id'],'revision'=>0]),BookingError::class,409,'stale availability update rejected');
    manage_availability($admin,['intent'=>'remove','id'=>$block['id'],'revision'=>1]);
    check(availability_result($day,'17:00',1)['code']==='ok','removed unavailable period releases interval');
    $change=[...$input,'intent'=>'request_change','reference'=>$ref,'revision'=>0,'date'=>$next,'reason'=>'Venue date changed.'];
    submit_booking_request($customer,$change); $request=pending_request($ref);
    check(fetched($ref)['event_date']===$day,'change submission preserves original booking');
    check(in_array('request_submitted',array_column(notification_items($admin),'event_type'),true),
        'pending change appears in the admin notification history');
    $requested=(string)query("SELECT id FROM booking_events WHERE booking_reference=? AND event_type='request_submitted'",[$ref])->fetchColumn();
    check(push_audience($requested)===['staff','admin'] &&
        notification_event_destination($admin,$requested)==='dashboard?view=requests&request_id='.$request['id'].'#request-'.$request['id'],
        'new change alert queues for managers and opens the exact request');
    rejects(fn()=>submit_booking_request($customer,$change),BookingError::class,409,'duplicate pending change request rejected');
    rejects(fn()=>review_booking_request($other,['request_id'=>$request['id'],'request_revision'=>0,'decision'=>'approve']),BookingError::class,403,'customer cannot approve request');
    review_booking_request($staff,['request_id'=>$request['id'],'request_revision'=>0,'decision'=>'approve','review_note'=>'Available.']);
    check(fetched($ref)['event_date']===$next && (int)fetched($ref)['revision']===1,'authorized approval applies requested schedule');
    check(in_array('request_submitted',array_column(notification_items($staff),'event_type'),true) &&
        array_column(notification_items($customer),'event_type')===['request_approved'],
        'approval keeps the original manager notice and adds a customer update');
    check(notification_items($other)===[],'customer feed excludes updates for bookings owned by other accounts');
    $approved=(string)query("SELECT id FROM booking_events WHERE booking_reference=? AND event_type='request_approved'",[$ref])->fetchColumn();
    check(push_audience($approved)===['customer'] &&
        notification_event_destination($customer,$approved)==="customer?reference=$ref&request_id=".$request['id'].'#request-'.$request['id'] &&
        notification_event_destination($other,$approved)===null,
        'review alerts only reach the owner and open the exact request');
    notification_mark_read($other, [$approved]);
    check(!query('SELECT 1 FROM notification_reads WHERE account_id=? AND event_id=?', [$other['id'],$approved])->fetchColumn(),
        'marking an event outside the account scope creates no read record');
    notification_mark_read($customer, [$approved]);
    notification_mark_unread($other, $approved);
    check(notification_counts($customer)['unread']===0 && notification_counts($other)['total']===0,
        'another customer cannot undo the owner’s read status');
    notification_mark_unread($customer, $approved);
    notification_mark_read($admin);
    check(notification_counts($admin)===['total'=>2,'unread'=>0] &&
        notification_counts($staff)===['total'=>2,'unread'=>1] && notification_counts($customer)===['total'=>1,'unread'=>1],
        'mark all only affects notifications in that account’s scope');
    query('UPDATE booking_events SET detail_json=? WHERE id=?',
        [json_encode(['request_kind'=>'change','reason'=>$change['reason']], JSON_THROW_ON_ERROR),$requested]);
    check(notification_event_destination($staff,$requested)==='dashboard?view=requests&request_id='.$request['id'].'#request-'.$request['id'],
        'legacy request alert without an embedded ID resolves the original reviewed request');
    check(notification_is_unread($staff, $requested),'unread staff request appears in the bell');
    $deleted = notification_dismiss($staff, $requested);
    $duplicate = notification_dismiss($staff, $requested);
    check($deleted !== null && $duplicate === null && notification_counts($staff)===['total'=>1,'unread'=>0] &&
        notification_counts($admin)===['total'=>2,'unread'=>0],
        'deleting an unread alert removes it for exactly one account and is safe to retry');
    notification_mark_read($staff, [$requested]);
    notification_mark_unread($staff, $requested);
    check(!notification_is_unread($staff, $requested) && notification_event_destination($staff, $requested)!==null,
        'opening a deleted alert can still reach the exact request without restoring the alert');
    notification_mark_unread($admin, $requested);
    $cleared = notification_dismiss($admin);
    check($cleared !== null && notification_counts($admin)===['total'=>1,'unread'=>1] &&
        array_column(notification_items($admin), 'event_type')===['request_submitted'],
        'clearing read alerts removes all read alerts and preserves an unread request');
    notification_dismiss($other, $approved);
    check(!query('SELECT 1 FROM notification_dismissals WHERE account_id=? AND event_id=?', [$other['id'],$approved])->fetchColumn() &&
        notification_is_unread($customer, $approved), 'a different customer cannot delete the owner’s alert');
    check(notification_restore($admin, $deleted)===0 && notification_restore($staff, $deleted)===1 &&
        notification_is_unread($staff, $requested), 'undo restores an unread alert for its account and restores the badge count');
    $newDeletion = notification_dismiss($staff, $requested);
    check($newDeletion !== null && $newDeletion !== $deleted && notification_restore($staff, $deleted)===0 &&
        !notification_is_unread($staff, $requested), 'replaying an old undo cannot restore a later deletion');
    notification_mark_unread($admin, $submitted);
    check(notification_restore($admin, $cleared)===1 && notification_restore($admin, $cleared)===0 &&
        notification_counts($admin)===['total'=>2,'unread'=>1] && !notification_is_unread($staff, $requested),
        'undo clear restores the read alert and leaves unrelated deletions in place');
    check(fetched($ref)['notes']==='Preserve this note','unrelated note preserved');
    rejects(fn()=>review_booking_request($admin,['request_id'=>$request['id'],'request_revision'=>0,'decision'=>'approve']),BookingError::class,409,'double review rejected');
    change_booking($admin,['intent'=>'status','reference'=>$ref,'revision'=>1,'status'=>'confirmed']);
    check(fetched($ref)['status']==='confirmed','owner can confirm pending booking');
    rejects(fn()=>change_booking($admin,['intent'=>'status','reference'=>$ref,'revision'=>1,'status'=>'completed']),BookingError::class,409,'stale status revision rejected');
    submit_booking_request($customer,['intent'=>'request_cancel','reference'=>$ref,'revision'=>2,'reason'=>'Event cancelled.']);
    $cancel=pending_request($ref);
    check(fetched($ref)['status']==='confirmed','cancellation submission keeps confirmed reservation');
    review_booking_request($admin,['request_id'=>$cancel['id'],'request_revision'=>0,'decision'=>'reject']);
    check(fetched($ref)['status']==='confirmed','rejected cancellation preserves reservation');
    submit_booking_request($customer,[...$input,'intent'=>'request_change','reference'=>$ref,'revision'=>2,'date'=>$next,'time'=>'15:00','reason'=>'Change time.']);
    $stale=pending_request($ref);
    change_booking($admin,['intent'=>'status','reference'=>$ref,'revision'=>2,'status'=>'completed']);
    rejects(fn()=>review_booking_request($admin,['request_id'=>$stale['id'],'request_revision'=>0,'decision'=>'approve']),BookingError::class,409,'stale request cannot override newer booking');
    review_booking_request($admin,['request_id'=>$stale['id'],'request_revision'=>0,'decision'=>'reject']);
    check(fetched($ref)['status']==='completed','stale rejection preserves newer state');
    check(count(booking_history_for($ref))>=6,'booking and request history retained');
    $_SESSION['user_id']=$other['id'];
    rejects(fn()=>booking_requests_for($ref),BookingError::class,404,'request history protected from another customer');
    rejects(fn()=>booking_history_for($ref),BookingError::class,404,'booking history protected from another customer');
    $_SESSION['user_id']=$customer['id'];
    $ref2=create_booking($customer,[...$input,'time'=>'10:00','hours'=>1]);
    submit_booking_request($customer,[...$input,'intent'=>'request_change','reference'=>$ref2,'revision'=>0,'time'=>'14:00','hours'=>1,'reason'=>'Move later.']);
    $late=pending_request($ref2);
    manage_availability($admin,['intent'=>'create','date'=>$day,'start_time'=>'14:00','end_time'=>'15:00','reason'=>'Unavailable']);
    rejects(fn()=>review_booking_request($admin,['request_id'=>$late['id'],'request_revision'=>0,'decision'=>'approve']),BookingError::class,409,'approval rechecks current conflicts');
    check((int)fetched($ref2)['start_minute']===600,'conflicting approval preserves original time');
    review_booking_request($admin,['request_id'=>$late['id'],'request_revision'=>0,'decision'=>'reject']);
    submit_booking_request($customer,['intent'=>'request_cancel','reference'=>$ref2,'revision'=>0,'reason'=>'Cancel this request.']);
    $cancel2=pending_request($ref2);
    review_booking_request($staff,['request_id'=>$cancel2['id'],'request_revision'=>0,'decision'=>'approve']);
    check(fetched($ref2)['status']==='cancelled','approved cancellation changes status');
    $legacyRef='ESH-'.strtoupper(bin2hex(random_bytes(6)));
    query("INSERT INTO bookings (reference,owner_id,package_id,event_date,start_minute,hours,event_type,venue,full_name,phone,notes,custom_details)
        VALUES (?,?,'essentials',?,960,2,'Wedding','Legacy hall','Test Customer','09170000000','Legacy notes','')",
        [$legacyRef,$customer['id'],$day]);
    submit_booking_request($customer,[...$input,'intent'=>'request_change','reference'=>$legacyRef,'revision'=>0,
        'date'=>$next,'time'=>'16:00','hours'=>5,'notes'=>'Legacy notes','reason'=>'Move the legacy reservation.']);
    $legacyRequest=pending_request($legacyRef);
    $legacyProposal=json_decode($legacyRequest['requested_data'],true,32,JSON_THROW_ON_ERROR);
    check($legacyProposal['package_id']==='essentials' && $legacyProposal['hours']===2,
        'change requests use the existing legacy package and duration');
    $mismatchedPackage=[...$legacyProposal,'package_id'=>'full-frame'];
    query('UPDATE booking_requests SET requested_data=? WHERE id=?',
        [json_encode($mismatchedPackage,JSON_THROW_ON_ERROR),$legacyRequest['id']]);
    rejects(fn()=>review_booking_request($staff,['request_id'=>$legacyRequest['id'],'request_revision'=>0,'decision'=>'approve']),
        BookingError::class,409,'approval rejects a stored change to the original package');
    query('UPDATE booking_requests SET requested_data=? WHERE id=?',[$legacyRequest['requested_data'],$legacyRequest['id']]);
    review_booking_request($staff,['request_id'=>$legacyRequest['id'],'request_revision'=>0,'decision'=>'approve']);
    $legacyBooking=fetched($legacyRef);
    check($legacyBooking['package_id']==='essentials' && (int)$legacyBooking['hours']===2 && $legacyBooking['event_date']===$next,
        'legacy reschedule preserves package and duration on approval');
    query('DELETE FROM auth_rate_limits');
    $config['auth_rate_pair_attempts']=2; $_SERVER['REMOTE_ADDR']='127.0.0.2';
    rejects(fn()=>local_authenticate(['email'=>'unknown@example.test','password'=>'wrong']),AuthError::class,401,'unknown account rejected once');
    rejects(fn()=>local_authenticate(['email'=>'unknown@example.test','password'=>'wrong']),AuthError::class,401,'unknown account rejected twice');
    rejects(fn()=>local_authenticate(['email'=>'unknown@example.test','password'=>'wrong']),AuthError::class,429,'database-backed rate limit enforced');
    check(valid_csrf(csrf()) && !valid_csrf('wrong-token'),'CSRF token validation');
    $copy = homepage_copy([]);
    $copy['hero_lead'] = 'Test event';
    save_site_settings('homepage', validate_homepage_settings($copy), 0);
    check(homepage_copy(site_settings('homepage')['values'])['hero_lead'] === 'Test event',
        'homepage text is read from saved settings');
    rejects(fn() => save_site_settings('homepage', $copy, 0), SiteSettingsError::class, 409,
        'a stale settings form cannot overwrite a newer save');
    $prices = validate_package_settings(['essentials' => ['price' => '2599.50', 'published' => '1', 'inclusions' => "Printed strips\nBooth attendant"]]);
    save_site_settings('pricing', $prices, 0);
    $rate = site_settings('pricing')['values']['essentials'];
    check($rate['published'] && display_package_price($rate['price_cents']) === '2,599.50' && count($rate['inclusions']) === 2,
        'published prices preserve centavos and inclusion lines');
    rejects(fn() => validate_package_settings(['essentials' => ['published' => '1']]), SiteSettingsError::class, 0,
        'an unpriced package cannot be published');
    $rulesInput = ['opening_time' => '12:00', 'closing_time' => '18:00', 'min_hours' => '2', 'max_hours' => '3',
        'setup_buffer_minutes' => '30', 'teardown_buffer_minutes' => '15'];
    rejects(fn() => validate_booking_rules([...$rulesInput, 'max_hours' => '6']), SiteSettingsError::class, 0,
        'booking rule limits account for the daily window and buffers');
    save_site_settings('rules', validate_booking_rules($rulesInput), 0);
    check(scheduling_rules()['blocking_statuses'] === ['confirmed'] && slot_validation($next, '12:15', 2)['code'] === 'hours'
        && slot_validation($next, '12:30', 2)['code'] === 'ok', 'slot validation uses the saved booking rules');
    rejects(fn() => create_booking($customer, [...$input, 'time' => '11:30']), BookingError::class, 400,
        'saving new bookings uses the updated rules');
    check(fetched($legacyRef) === $legacyBooking, 'settings changes preserve existing booking records');
    [$photoType, , , $photoWidth] = validate_site_photo(file_get_contents(dirname(__DIR__) . '/htdocs/assets/images/photobooth-demo-poster.webp'));
    check($photoType === 'image/webp' && $photoWidth === 1440 && !site_photos()['hero']['uploaded'],
        'photo validation accepts the supported formats and the default hero remains active');
    rejects(fn() => validate_site_photo('<svg xmlns="http://www.w3.org/2000/svg"></svg>'), SiteSettingsError::class, 0,
        'image validation rejects SVG and other active formats');
    fwrite(STDOUT,"SUCCESS: ".$checks." real MySQL-backed checks passed.\n");
} catch (Throwable $error) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    $safe=$error instanceof RuntimeException && !$error instanceof PDOException?$error->getMessage():'Database or runtime operation failed.';
    fwrite(STDERR,"FAILED: ".$safe."\n"); $exitCode=1;
} finally {
    if ($created && $server) {
        try { $server->exec('DROP DATABASE '.$name); }
        catch (Throwable $error) { fwrite(STDERR,"Disposable database cleanup failed. Remove it manually.\n"); $exitCode=1; }
    }
}
exit($exitCode);
