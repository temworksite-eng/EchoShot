<?php
declare(strict_types=1);

require_once __DIR__ . '/web-push.php';
require_once __DIR__ . '/site-settings.php';

// Existing package identifiers are preserved for historical records.
const PACKAGES = [
    'essentials' => ['The Essentials', 2], 'celebration' => ['Celebration', 3],
    'full-frame' => ['Full Frame', 4], 'custom' => ['Custom request', null],
];
const EVENT_TYPES = ['Wedding', 'Birthday / Debut', 'School event', 'Corporate event', 'Other celebration'];
const BOOKING_STATUSES = [
    'pending' => 'Pending review', 'confirmed' => 'Confirmed', 'declined' => 'Rejected',
    'cancelled' => 'Cancelled', 'completed' => 'Completed',
];
final class BookingError extends RuntimeException {}

function time_input(int $minutes): string { return sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60); }
function start_minute(string $time): int { return (int) substr($time, 0, 2) * 60 + (int) substr($time, 3, 2); }

function scheduling_rules(): array
{
    $saved = site_settings('rules')['values'];
    if ($saved !== []) return $saved;

    global $config;
    $read = static function (string $key, int $default, int $min, int $max) use ($config): int {
        $value = filter_var($config[$key] ?? $default, FILTER_VALIDATE_INT);
        return $value !== false && $value >= $min && $value <= $max ? $value : $default;
    };
    $open = $read('booking_open_minute', 540, 0, 1439);
    $close = $read('booking_close_minute', 1320, 1, 1440);
    $min = $read('booking_min_hours', 1, 1, 24);
    $max = $read('booking_max_hours', 5, 1, 24);
    $statuses = $config['booking_blocking_statuses'] ?? ['pending', 'confirmed'];
    if ($close <= $open || $max < $min || !is_array($statuses) || !$statuses
        || array_diff($statuses, array_keys(BOOKING_STATUSES))) {
        throw new BookingError('The booking schedule is not ready. Please contact the site owner.', 503);
    }
    return [
        'opening_minute' => $open, 'closing_minute' => $close, 'min_hours' => $min, 'max_hours' => $max,
        'setup_buffer_minutes' => $read('booking_setup_buffer_minutes', 0, 0, 720),
        'teardown_buffer_minutes' => $read('booking_teardown_buffer_minutes', 0, 0, 720),
        'blocking_statuses' => array_values(array_unique($statuses)),
    ];
}

function valid_event_date(string $date): bool
{
    return preg_match('/^([0-9]{4})-([0-9]{2})-([0-9]{2})$/D', $date, $parts) === 1
        && (int) $parts[1] >= 1000 && checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]);
}

function slot_validation(string $date, string $time, int $hours): array
{
    if ($date === '' || $time === '') return ['code' => 'missing', 'text' => 'Choose an event date and start time.'];
    if (!valid_event_date($date)) return ['code' => 'date', 'text' => 'Enter a valid event date.'];
    $r = scheduling_rules();
    if (!preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D', $time) || $hours < $r['min_hours'] || $hours > $r['max_hours']) {
        return ['code' => 'time', 'text' => 'Choose a valid start time and service duration.'];
    }
    if ($date . ' ' . $time <= date('Y-m-d H:i')) return ['code' => 'past', 'text' => 'Choose a start time in the future.'];
    $start = start_minute($time);
    if ($start - $r['setup_buffer_minutes'] < $r['opening_minute']
        || $start + $hours * 60 + $r['teardown_buffer_minutes'] > $r['closing_minute']) {
        return ['code' => 'hours', 'text' => 'Choose a time and duration that fit the available booking window.'];
    }
    return ['code' => 'ok', 'text' => 'No schedule conflict was found. Your request will still need review.'];
}

function slot_taken(string $date, int $start, int $hours, string $except = ''): bool
{
    $r = scheduling_rules();
    $before = $r['setup_buffer_minutes']; $after = $r['teardown_buffer_minutes'];
    $end = $start + $hours * 60;
    $marks = implode(', ', array_fill(0, count($r['blocking_statuses']), '?'));
    if (query("SELECT 1 FROM bookings WHERE event_date = ? AND status IN ($marks) AND reference <> ?
        AND CAST(start_minute AS SIGNED) - ? < ? AND start_minute + hours * 60 + ? > ? LIMIT 1",
        [$date, ...$r['blocking_statuses'], $except, $before, $end + $after, $after, $start - $before])->fetchColumn()) return true;
    return (bool) query('SELECT 1 FROM availability_blocks WHERE event_date = ? AND removed_at IS NULL
        AND start_minute < ? AND end_minute > ? LIMIT 1', [$date, $end + $after, $start - $before])->fetchColumn();
}

function availability_result(string $date, string $time, int $hours, string $exceptReference = ''): array
{
    $result = slot_validation($date, $time, $hours);
    if ($result['code'] === 'ok' && slot_taken($date, start_minute($time), $hours, $exceptReference)) {
        return ['code' => 'conflict', 'text' => 'That time is unavailable. Choose another date or time.'];
    }
    return $result;
}

function lock_booking_date(string $date): void
{
    // All operations that reserve or release a period share this transaction mutex.
    query('INSERT INTO booking_calendar (event_date) VALUES (?) ON DUPLICATE KEY UPDATE event_date = VALUES(event_date)', [$date]);
}
function lock_booking_dates(array $dates): void
{
    $dates = array_values(array_unique($dates)); sort($dates, SORT_STRING);
    foreach ($dates as $date) lock_booking_date($date);
}

function field(array $input, string $key, int $limit, bool $required = true): string
{
    $labels = ['packageId'=>'Package','eventType'=>'Event type','date'=>'Event date','time'=>'Start time',
        'phone'=>'Mobile number','venue'=>'Venue','fullName'=>'Full name','notes'=>'Event notes',
        'customDetails'=>'Service details','reason'=>'Request reason','review_note'=>'Review note'];
    $label = $labels[$key] ?? ucfirst(str_replace('_', ' ', $key));
    $value = trim(scalar_string($input[$key] ?? null));
    $length = iconv_strlen($value, 'UTF-8');
    if ($length === false || str_contains($value, "\0")) throw new BookingError($label . ' contains invalid text.', 400);
    if ($required && $value === '') throw new BookingError($label . ' is required.', 400);
    if ($length > $limit) throw new BookingError($label . ' must be ' . $limit . ' characters or fewer.', 400);
    return $value;
}

function booking_fields(array $input): array
{
    $package = field($input, 'packageId', 20); $type = field($input, 'eventType', 30);
    if (!isset(PACKAGES[$package]) || !in_array($type, EVENT_TYPES, true)) throw new BookingError('Choose a valid service request and event type.', 400);
    $date = field($input, 'date', 10); $time = field($input, 'time', 5);
    $hours = PACKAGES[$package][1] ?? (int) filter_var($input['hours'] ?? null, FILTER_VALIDATE_INT);
    $slot = slot_validation($date, $time, $hours);
    if ($slot['code'] !== 'ok') throw new BookingError($slot['text'], 400);
    $phone = field($input, 'phone', 24); $digits = preg_replace('/[^0-9]/', '', $phone);
    if (!preg_match('/^\+?[0-9\s().-]+$/D', $phone) || strlen($digits) < 10 || strlen($digits) > 15) {
        throw new BookingError('Enter a mobile number with 10 to 15 digits.', 400);
    }
    return ['package_id'=>$package, 'event_date'=>$date, 'start_minute'=>start_minute($time), 'hours'=>$hours,
        'event_type'=>$type, 'venue'=>field($input,'venue',120), 'full_name'=>field($input,'fullName',100),
        'phone'=>$phone, 'notes'=>field($input,'notes',400,false),
        'custom_details'=>$package === 'custom' ? field($input,'customDetails',400) : ''];
}

function booking_input_from_details(array $d): array
{
    return ['packageId'=>$d['package_id']??'', 'eventType'=>$d['event_type']??'', 'date'=>$d['event_date']??'',
        'time'=>time_input((int)($d['start_minute']??-1)), 'hours'=>$d['hours']??0, 'venue'=>$d['venue']??'',
        'fullName'=>$d['full_name']??'', 'phone'=>$d['phone']??'', 'notes'=>$d['notes']??'', 'customDetails'=>$d['custom_details']??''];
}

function with_booking_transaction(callable $work): mixed
{
    $pdo = db(); $pdo->beginTransaction();
    try {
        // A settings save must wait until the transaction has applied the rules it read.
        query("SELECT revision FROM site_settings WHERE section = 'rules' LOCK IN SHARE MODE")->fetchColumn();
        $result = $work();
        $pdo->commit();
        return $result;
    }
    catch (Throwable $error) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $error; }
}

function booking_event(string $reference, array $user, string $type, string $description,
    ?string $oldStatus=null, ?string $newStatus=null, ?array $details=null): void
{
    query('INSERT INTO booking_events
        (booking_reference,actor_id,actor_role,event_type,description,old_status,new_status,detail_json)
        VALUES (?,?,?,?,?,?,?,?)', [$reference,$user['id'],$user['role'],$type,$description,$oldStatus,$newStatus,
            $details===null ? null : json_encode($details, JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)]);
    push_queue_event(db()->lastInsertId(), $reference, $type);
}

function manager(array $user): bool { return in_array($user['role']??'', ['admin','staff'], true); }

function booking_status_counts(int|string|null $ownerId): array
{
    $sql = 'SELECT status, COUNT(*) FROM bookings';
    $values = [];
    if ($ownerId !== null) {
        $sql .= ' WHERE owner_id = ?';
        $values[] = $ownerId;
    }
    return array_map('intval', query($sql . ' GROUP BY status', $values)->fetchAll(PDO::FETCH_KEY_PAIR));
}

function pending_booking_request_count(): int
{
    return (int) query("SELECT COUNT(*) FROM booking_requests WHERE status = 'pending'")->fetchColumn();
}

function accessible_booking(string $reference, ?array $user=null): array
{
    $user ??= current_user();
    if (!$user) throw new BookingError('Sign in to view this booking.',403);
    $booking = manager($user) ? query('SELECT * FROM bookings WHERE reference = ?',[$reference])->fetch()
        : query('SELECT * FROM bookings WHERE reference = ? AND owner_id = ?',[$reference,$user['id']])->fetch();
    if (!$booking) throw new BookingError('Booking not found in your account.',404);
    return $booking;
}

function create_booking(array $user, array $input): string
{
    global $config;
    if (($user['role']??'') !== 'customer') throw new BookingError('Only customer accounts can submit booking requests.',403);
    $published = $config['published_package_ids'] ?? ['custom'];
    if (!is_array($published) || !in_array(scalar_string($input['packageId']??null),$published,true)) {
        throw new BookingError('This package is not currently published. Submit a custom service request.',400);
    }
    return with_booking_transaction(function() use($user,$input): string {
        $details = booking_fields($input);
        lock_booking_date($details['event_date']);
        if (slot_taken($details['event_date'],$details['start_minute'],$details['hours'])) {
            throw new BookingError('That time is unavailable. Choose a different date or time.',409);
        }
        $reference='ESH-'.strtoupper(bin2hex(random_bytes(6)));
        $columns=implode(', ',array_keys($details)); $marks=implode(', ',array_fill(0,count($details),'?'));
        query("INSERT INTO bookings (reference,owner_id,$columns) VALUES (?,?,$marks)",[$reference,$user['id'],...array_values($details)]);
        booking_event($reference,$user,'booking_submitted','Booking request submitted for review.',null,'pending');
        return $reference;
    });
}

function status_actions(string $role, string $status): array
{
    if ($status==='pending' && in_array($role,['staff','admin'],true)) return ['confirmed'=>'Confirm','declined'=>'Reject'];
    if ($status==='confirmed' && $role==='admin') return ['completed'=>'Mark completed','cancelled'=>'Cancel booking'];
    return [];
}

function reference_and_revision(array $input): array
{
    $ref=scalar_string($input['reference']??null);
    $revision=filter_var($input['revision']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
    if (!preg_match('/^ESH-[A-F0-9]{12}$/D',$ref) || $revision===false) throw new BookingError('Reload the page and try again.',400);
    return [$ref,$revision];
}

function submit_booking_request(array $user, array $input): string
{
    if (($user['role']??'')!=='customer') throw new BookingError('Only customers can submit a change or cancellation request.',403);
    [$ref,$revision]=reference_and_revision($input);
    $kind=match(scalar_string($input['intent']??null)) {
        'request_change','edit'=>'change', 'request_cancel','remove'=>'cancel',
        default=>throw new BookingError('This request type is unavailable.',400),
    };
    $reason=field($input,'reason',1000);
    return with_booking_transaction(function() use($user,$ref,$revision,$kind,$reason,$input): string {
        $b=query('SELECT * FROM bookings WHERE reference = ? AND owner_id = ? FOR UPDATE',[$ref,$user['id']])->fetch();
        if (!$b) throw new BookingError('Booking not found in your account.',404);
        if ((int)$b['revision']!==$revision) throw new BookingError('This booking changed. Reload its latest details before sending a request.',409);
        if (!in_array($b['status'],['pending','confirmed'],true)) throw new BookingError('This booking is closed and cannot receive new requests.',409);
        $details=$kind==='change' ? booking_fields([...$input,'packageId'=>$b['package_id']]) : null;
        if (query("SELECT 1 FROM booking_requests WHERE booking_reference = ? AND status = 'pending' LIMIT 1",[$ref])->fetchColumn()) {
            throw new BookingError('A request is already awaiting review for this booking.',409);
        }
        query('INSERT INTO booking_requests (booking_reference,customer_id,kind,requested_data,reason,booking_revision)
            VALUES (?,?,?,?,?,?)',[$ref,$user['id'],$kind,$details===null?null:json_encode($details,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),$reason,$revision]);
        $requestId = db()->lastInsertId();
        booking_event($ref,$user,'request_submitted',
            $kind==='change'?'Customer submitted a change request.':'Customer submitted a cancellation request.',
            $b['status'],$b['status'],['request_id'=>$requestId,'request_kind'=>$kind,'reason'=>$reason]);
        return 'Your '.($kind==='change'?'change':'cancellation').' request was sent for review. Your current booking has not changed.';
    });
}

function review_booking_request(array $user, array $input): string
{
    if (!manager($user)) throw new BookingError('Only authorized staff can review this request.',403);
    $id=filter_var($input['request_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
    $revision=filter_var($input['request_revision']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
    $decision=scalar_string($input['decision']??null); $note=field($input,'review_note',1000,false);
    if ($id===false || $revision===false || !in_array($decision,['approve','reject'],true)) {
        throw new BookingError('Reload the request and choose a valid review decision.',400);
    }
    $hint=query('SELECT r.booking_reference,r.requested_data,b.event_date FROM booking_requests r
        JOIN bookings b ON b.reference=r.booking_reference WHERE r.id=?',[$id])->fetch();
    if (!$hint) throw new BookingError('Request not found.',404);
    $proposed=$hint['requested_data']===null?null:json_decode($hint['requested_data'],true,32,JSON_THROW_ON_ERROR);
    $dates=[$hint['event_date']];
    if (is_array($proposed) && isset($proposed['event_date'])) $dates[]=$proposed['event_date'];
    return with_booking_transaction(function() use($user,$id,$revision,$decision,$note,$hint,$dates): string {
        lock_booking_dates($dates);
        $b=query('SELECT * FROM bookings WHERE reference=? FOR UPDATE',[$hint['booking_reference']])->fetch();
        $r=query('SELECT * FROM booking_requests WHERE id=? FOR UPDATE',[$id])->fetch();
        if (!$b || !$r || $r['status']!=='pending' || (int)$r['revision']!==$revision) {
            throw new BookingError('This request was already reviewed or changed. Reload the page.',409);
        }
        $old=$b['status']; $new=$old;
        if ($decision==='approve') {
            if ((int)$r['booking_revision']!==(int)$b['revision'] || !in_array($b['status'],['pending','confirmed'],true)
                || $b['event_date']!==$hint['event_date']) {
                throw new BookingError('The booking changed after this request. Reject this outdated request and ask the customer to submit a new one.',409);
            }
            if ($r['kind']==='cancel') {
                $new='cancelled';
                query('UPDATE bookings SET status=?,revision=revision+1 WHERE reference=?',[$new,$b['reference']]);
            } else {
                $stored=json_decode($r['requested_data'],true,32,JSON_THROW_ON_ERROR);
                if (!is_array($stored)) throw new BookingError('The requested details are invalid. Ask the customer to resubmit.',400);
                if (($stored['package_id']??null)!==$b['package_id']) {
                    throw new BookingError('The request changes the original package. Reject it and ask the customer to submit a new request.',409);
                }
                $d=booking_fields(booking_input_from_details($stored));
                if (slot_taken($d['event_date'],$d['start_minute'],$d['hours'],$b['reference'])) {
                    throw new BookingError('The requested schedule is no longer available. The original booking has been preserved.',409);
                }
                $set=implode(', ',array_map(fn($key)=>$key.' = ?',array_keys($d)));
                query("UPDATE bookings SET $set,revision=revision+1 WHERE reference=?",[...array_values($d),$b['reference']]);
            }
        }
        $status=$decision==='approve'?'approved':'rejected';
        query('UPDATE booking_requests SET status=?,revision=revision+1,review_note=?,reviewed_by=?,reviewed_at=CURRENT_TIMESTAMP WHERE id=?',
            [$status,$note,$user['id'],$id]);
        booking_event($b['reference'],$user,'request_'.$status,
            ucfirst($r['kind']==='change'?'Change':'Cancellation').' request '.$status.'.',$old,$new,['request_id'=>$id,'review_note'=>$note]);
        return 'The request was '.$status.'.';
    });
}

function change_booking(array $user, array $input): string
{
    $intent=scalar_string($input['intent']??null);
    if (in_array($intent,['request_change','request_cancel','edit','remove'],true)) return submit_booking_request($user,$input);
    if ($intent==='review_request') return review_booking_request($user,$input);
    if ($intent!=='status' || !manager($user)) throw new BookingError('This action is unavailable for your account.',403);
    [$ref,$revision]=reference_and_revision($input);
    $hint=query('SELECT event_date FROM bookings WHERE reference=?',[$ref])->fetch();
    if (!$hint) throw new BookingError('Booking not found.',404);
    return with_booking_transaction(function() use($user,$input,$ref,$revision,$hint): string {
        lock_booking_date($hint['event_date']);
        $b=query('SELECT * FROM bookings WHERE reference=? FOR UPDATE',[$ref])->fetch();
        if (!$b || (int)$b['revision']!==$revision || $b['event_date']!==$hint['event_date']) {
            throw new BookingError('This booking changed. Reload the page before updating its status.',409);
        }
        $status=scalar_string($input['status']??null);
        if (!isset(status_actions($user['role'],$b['status'])[$status])) {
            throw new BookingError('This status change is unavailable for your role or this booking.',403);
        }
        if ($status==='confirmed' && slot_taken($b['event_date'],(int)$b['start_minute'],(int)$b['hours'],$ref)) {
            throw new BookingError('This schedule now conflicts with another reservation or unavailable period.',409);
        }
        query('UPDATE bookings SET status=?,revision=revision+1 WHERE reference=?',[$status,$ref]);
        booking_event($ref,$user,'status_changed','Booking status changed to '.BOOKING_STATUSES[$status].'.',$b['status'],$status);
        return 'Booking status updated to '.BOOKING_STATUSES[$status].'.';
    });
}

function booking_requests_for(string $reference): array
{
    accessible_booking($reference);
    $rows=query('SELECT r.*,a.display_name AS reviewer_name FROM booking_requests r
        LEFT JOIN accounts a ON a.id=r.reviewed_by WHERE r.booking_reference=? ORDER BY r.created_at DESC,r.id DESC',[$reference])->fetchAll();
    foreach ($rows as &$r) $r['requested_details']=$r['requested_data']===null?null:json_decode($r['requested_data'],true,32,JSON_THROW_ON_ERROR);
    unset($r); return $rows;
}

function booking_history_for(string $reference): array
{
    accessible_booking($reference);
    return query('SELECT e.*,a.display_name AS actor_name FROM booking_events e LEFT JOIN accounts a ON a.id=e.actor_id
        WHERE e.booking_reference=? ORDER BY e.created_at DESC,e.id DESC',[$reference])->fetchAll();
}

function availability_fields(array $input): array
{
    $date=field($input,'date',10);
    if (!valid_event_date($date)) throw new BookingError('Choose a valid unavailable date.',400);
    if (($input['all_day']??'')==='1') { $start=0; $end=1440; }
    else {
        $st=field($input,'start_time',5); $et=field($input,'end_time',5);
        if (!preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D',$st)
            || (!preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D',$et) && $et!=='24:00')) {
            throw new BookingError('Enter valid start and end times for the unavailable period.',400);
        }
        $start=start_minute($st); $end=start_minute($et);
    }
    if ($end<=$start) throw new BookingError('The unavailable period must end after it starts on the same date.',400);
    return ['event_date'=>$date,'start_minute'=>$start,'end_minute'=>$end,'reason'=>field($input,'reason',200)];
}

function manage_availability(array $user, array $input): string
{
    if (($user['role']??'')!=='admin') throw new BookingError('Only the administrator can change unavailable periods.',403);
    $intent=scalar_string($input['intent']??null);
    if (!in_array($intent,['create','update','remove'],true)) throw new BookingError('Choose a valid availability action.',400);
    $id=$intent==='create'?null:filter_var($input['id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
    $revision=$intent==='create'?null:filter_var($input['revision']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
    if ($id===false || $revision===false) throw new BookingError('Reload the unavailable period and try again.',400);
    $d=$intent==='remove'?null:availability_fields($input);
    $hint=$id===null?null:query('SELECT event_date FROM availability_blocks WHERE id=? AND removed_at IS NULL',[$id])->fetch();
    if ($id!==null && !$hint) throw new BookingError('Unavailable period not found.',404);
    $dates=$d?[$d['event_date']]:[]; if ($hint) $dates[]=$hint['event_date'];
    return with_booking_transaction(function() use($user,$intent,$id,$revision,$d,$hint,$dates): string {
        lock_booking_dates($dates);
        if ($id!==null) {
            $row=query('SELECT * FROM availability_blocks WHERE id=? AND removed_at IS NULL FOR UPDATE',[$id])->fetch();
            if (!$row || (int)$row['revision']!==$revision || $row['event_date']!==$hint['event_date']) {
                throw new BookingError('This unavailable period changed. Reload it before editing.',409);
            }
        }
        if ($d) {
            $r=scheduling_rules(); $marks=implode(', ',array_fill(0,count($r['blocking_statuses']),'?'));
            if (query("SELECT 1 FROM bookings WHERE event_date=? AND status IN ($marks)
                AND CAST(start_minute AS SIGNED) - ? < ? AND start_minute + hours*60 + ? > ? LIMIT 1",
                [$d['event_date'],...$r['blocking_statuses'],$r['setup_buffer_minutes'],$d['end_minute'],$r['teardown_buffer_minutes'],$d['start_minute']])->fetchColumn()) {
                throw new BookingError('This period overlaps an active booking. Resolve that booking first; it has not been cancelled.',409);
            }
        }
        if ($intent==='create') {
            query('INSERT INTO availability_blocks (event_date,start_minute,end_minute,reason,created_by) VALUES (?,?,?,?,?)',
                [$d['event_date'],$d['start_minute'],$d['end_minute'],$d['reason'],$user['id']]);
            return 'Unavailable period added.';
        }
        if ($intent==='remove') {
            query('UPDATE availability_blocks SET removed_at=CURRENT_TIMESTAMP,revision=revision+1 WHERE id=?',[$id]);
            return 'Unavailable period removed.';
        }
        query('UPDATE availability_blocks SET event_date=?,start_minute=?,end_minute=?,reason=?,revision=revision+1 WHERE id=?',
            [$d['event_date'],$d['start_minute'],$d['end_minute'],$d['reason'],$id]);
        return 'Unavailable period updated.';
    });
}
