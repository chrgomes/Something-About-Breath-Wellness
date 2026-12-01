<?php
declare(strict_types=1);

/**
 * Test suite (no Composer needed). Uses a SEPARATE database, which is wiped and rebuilt.
 *
 *   php tests/run.php                 # uses database "<db.name>_test" (e.g. wellness_test)
 *   TEST_DB=other_db php tests/run.php
 *
 * Requires config/config.php with credentials that can access the test database.
 */
if (PHP_SAPI !== 'cli') {
    exit('CLI only');
}
define('APP_ROOT', dirname(__DIR__));

$base = require APP_ROOT . '/config/config.php';
$base['db']['name'] = getenv('TEST_DB') ?: $base['db']['name'] . '_test';
$base['mail']['driver'] = 'log';
$base['app']['url'] = 'http://test.local';
$base['app']['secret'] = str_repeat('ab', 32);
$tmp = APP_ROOT . '/storage/cache/test-config.php';
file_put_contents($tmp, '<?php return ' . var_export($base, true) . ';');
putenv('WELLNESS_CONFIG=' . $tmp);
require APP_ROOT . '/app/bootstrap.php';
restore_exception_handler();

use App\Core\Database;
use App\Core\HtmlSanitizer;
use App\Core\RateLimiter;
use App\Core\Validator;
use App\Services\AvailabilityService;
use App\Services\BookingService;
use App\Services\EventService;
use App\Services\Migrator;
use App\Services\Settings;

// ---------------------------------------------------------------- tiny harness
$passed = 0;
$failed = [];
function test(string $name, callable $fn): void
{
    global $passed, $failed;
    try {
        $fn();
        $passed++;
        echo "  \033[32m✓\033[0m $name\n";
    } catch (Throwable $e) {
        $failed[] = $name;
        echo "  \033[31m✗ $name\033[0m\n    " . $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ")\n";
    }
}
function ok(bool $cond, string $msg = 'assertion failed'): void
{
    if (!$cond) {
        throw new RuntimeException($msg);
    }
}
function eq(mixed $expected, mixed $actual, string $msg = ''): void
{
    if ($expected !== $actual) {
        throw new RuntimeException(($msg ? "$msg: " : '') . 'expected ' . var_export($expected, true) . ', got ' . var_export($actual, true));
    }
}

// ---------------------------------------------------------------- fresh database
$pdo = Database::pdo();
$pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
foreach ($pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $t) {
    $pdo->exec("DROP TABLE `$t`");
}
$pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
Migrator::run();
Database::insert('admin_users', ['name' => 'Tester', 'email' => 'admin@test.local', 'password_hash' => password_hash('x', PASSWORD_DEFAULT), 'role' => 'owner']);

// Deterministic rules for the tests.
Database::query('DELETE FROM availability_rules');
foreach (range(1, 7) as $d) {
    Database::insert('availability_rules', ['weekday' => $d, 'start_time' => '09:00:00', 'end_time' => '17:00:00']);
}
foreach (['booking_min_notice_hours' => '0', 'booking_max_advance_days' => '90', 'booking_slot_interval' => '60', 'booking_buffer_minutes' => '0',
          'booking_travel_buffer_minutes' => '60', 'booking_max_per_day' => '0', 'booking_pending_holds_slot' => '1', 'in_home_postal_prefixes' => '', 'in_home_min_minutes' => '0'] as $k => $v) {
    Settings::set($k, $v);
}
$day = (new DateTimeImmutable('today'))->modify('+10 days')->format('Y-m-d');
$service = Database::fetch('SELECT * FROM services WHERE slug = ?', ['private-yoga']); // 60 min, studio + in-home + outdoor
$av = new AvailabilityService();

$request = static fn (array $over = []) => array_merge([
    'service_id' => $service['id'], 'session_type' => 'individual', 'participants' => 1,
    'location_type' => 'studio', 'location_id' => 1, 'date' => $day, 'time' => '10:00',
    'first_name' => 'Test', 'last_name' => 'Client', 'email' => 'client' . random_int(1, 1000000) . '@example.org', 'phone' => '416 555 0100',
    'accept_policies' => '1',
], $over);

echo "\nValidation & security\n";
test('validator: required, email, ranges, NZ postcodes', function () {
    ok(isset(Validator::make(['p' => 'M4K 1A1'], ['p' => 'postal'])['p']), 'non-NZ postcode rejected');
    $e = Validator::make(['a' => '', 'b' => 'nope', 'c' => '5', 'd' => 'x'], ['a' => 'required', 'b' => 'email', 'c' => 'int|minval:1|maxval:4', 'd' => 'in:y,z']);
    eq(['a', 'b', 'c', 'd'], array_keys($e));
    eq([], Validator::make(['p' => '1010', 't' => '09:30', 'm' => '85.50'], ['p' => 'postal', 't' => 'time', 'm' => 'money']));
});
test('sanitizer strips scripts, handlers and javascript: links', function () {
    $out = HtmlSanitizer::clean('<p onclick="x()">Hi<script>alert(1)</script><a href="javascript:alert(1)">l</a><img src=x onerror=alert(1)></p><iframe src="//e"></iframe>');
    ok(!str_contains($out, 'script') && !str_contains($out, 'onclick') && !str_contains($out, 'javascript') && !str_contains($out, 'onerror') && !str_contains($out, 'iframe'), $out);
    ok(str_contains($out, '<p>Hi'), $out);
});
test('sanitizer keeps allowed formatting', function () {
    $out = HtmlSanitizer::clean('<h2>T</h2><ul><li><strong>a</strong></li></ul><a href="/book">b</a>');
    eq('<h2>T</h2><ul><li><strong>a</strong></li></ul><a href="/book">b</a>', $out);
});
test('escape helper', fn () => eq('&lt;b&gt;&quot;x&quot;', e('<b>"x"')));
test('SQL splitter respects quotes and comments', function () {
    eq(2, count(Migrator::split("INSERT INTO t VALUES ('a;b'); -- c;\nSELECT 'it''s';")));
});
test('rate limiter blocks after the limit', function () {
    $k = 'test:' . uniqid();
    ok(RateLimiter::attempt($k, 2, 60) && RateLimiter::attempt($k, 2, 60));
    ok(!RateLimiter::attempt($k, 2, 60));
});

echo "\nAvailability\n";
test('working hours produce hourly slots', function () use ($av, $service, $day) {
    eq(['09:00', '10:00', '11:00', '12:00', '13:00', '14:00', '15:00', '16:00'], $av->slotsForDate($service, 'studio', 1, $day));
});
test('whole-day exception blocks the day', function () use ($av, $service, $day) {
    $id = Database::insert('availability_exceptions', ['kind' => 'unavailable', 'start_date' => $day, 'end_date' => $day, 'label' => 'Holiday']);
    eq([], $av->slotsForDate($service, 'studio', 1, $day));
    Database::delete('availability_exceptions', ['id' => $id]);
});
test('partial blocked time removes overlapping slots', function () use ($av, $service, $day) {
    $id = Database::insert('availability_exceptions', ['kind' => 'unavailable', 'start_date' => $day, 'end_date' => $day, 'start_time' => '12:00', 'end_time' => '14:00']);
    $slots = $av->slotsForDate($service, 'studio', 1, $day);
    ok(!in_array('12:00', $slots, true) && !in_array('13:00', $slots, true) && in_array('11:00', $slots, true) && in_array('14:00', $slots, true));
    Database::delete('availability_exceptions', ['id' => $id]);
});
test('extra hours add evening slots', function () use ($av, $service, $day) {
    $id = Database::insert('availability_exceptions', ['kind' => 'available', 'start_date' => $day, 'end_date' => $day, 'start_time' => '18:00', 'end_time' => '20:00']);
    ok(in_array('19:00', $av->slotsForDate($service, 'studio', 1, $day), true));
    Database::delete('availability_exceptions', ['id' => $id]);
});
test('studio-specific hours override general hours for that studio', function () use ($av, $service, $day) {
    $wd = (int) (new DateTimeImmutable($day))->format('N');
    $id = Database::insert('availability_rules', ['weekday' => $wd, 'start_time' => '13:00', 'end_time' => '15:00', 'location_id' => 1]);
    eq(['13:00', '14:00'], $av->slotsForDate($service, 'studio', 1, $day));
    eq(8, count($av->slotsForDate($service, 'in_home', null, $day)), 'in-home unaffected');
    Database::delete('availability_rules', ['id' => $id]);
});
test('minimum notice and booking window are enforced', function () use ($service) {
    Settings::set('booking_min_notice_hours', '48');
    eq([], (new AvailabilityService())->slotsForDate($service, 'studio', 1, (new DateTimeImmutable('tomorrow'))->format('Y-m-d')));
    Settings::set('booking_min_notice_hours', '0');
    eq([], (new AvailabilityService())->slotsForDate($service, 'studio', 1, (new DateTimeImmutable('today'))->modify('+200 days')->format('Y-m-d')));
    eq([], (new AvailabilityService())->slotsForDate($service, 'studio', 1, (new DateTimeImmutable('yesterday'))->format('Y-m-d')));
});
test('published events block practitioner time', function () use ($av, $service, $day) {
    $id = Database::insert('events', ['title' => 'T', 'slug' => 'test-ev-' . uniqid(), 'starts_at' => "$day 09:00:00", 'ends_at' => "$day 11:00:00", 'status' => 'published', 'capacity' => 5]);
    $slots = $av->slotsForDate($service, 'studio', 1, $day);
    ok(!in_array('09:00', $slots, true) && !in_array('10:00', $slots, true) && in_array('11:00', $slots, true), implode(',', $slots));
    Database::delete('events', ['id' => $id]);
});

echo "\nBooking workflow\n";
$svc = new BookingService();
$first = null;
test('valid request creates a pending booking + emails', function () use ($svc, $request, &$first) {
    $before = (int) Database::value('SELECT COUNT(*) FROM notification_logs');
    $r = $svc->create($request(), '127.0.0.1');
    ok($r['ok'], json_encode($r));
    $first = $r['booking'];
    eq('pending', $first['status']);
    ok((bool) preg_match('/^BK-[A-Z0-9]{6}$/', $first['reference']));
    eq($before + 2, (int) Database::value('SELECT COUNT(*) FROM notification_logs'), 'client + admin email');
    eq(9500, (int) $first['price_cents']);
});
test('pending request holds its slot (double-booking prevented)', function () use ($svc, $request) {
    $r = $svc->create($request(), '127.0.0.1');
    ok(!$r['ok'] && isset($r['errors']['time']));
});
test('when pending does not hold, a second request is allowed but cannot both be confirmed', function () use ($svc, $request, &$first) {
    Settings::set('booking_pending_holds_slot', '0');
    $r = $svc->create($request(), '127.0.0.1');
    ok($r['ok'], json_encode($r));
    eq(true, $svc->adminAction((int) $first['id'], 'confirm', [], 1)['ok']);
    $second = $svc->adminAction((int) $r['booking']['id'], 'confirm', [], 1);
    ok(!$second['ok'] && str_contains($second['error'], 'conflicts'), json_encode($second));
    $svc->adminAction((int) $r['booking']['id'], 'decline', ['comment' => 'Taken'], 1);
    Settings::set('booking_pending_holds_slot', '1');
});
test('confirmed in-home booking applies the travel buffer', function () use ($svc, $request, $service, $day) {
    $r = $svc->create($request(['location_type' => 'in_home', 'location_id' => null, 'time' => '14:00', 'address_line' => '1 Main St', 'city' => 'Auckland', 'postal_code' => '1010']), '127.0.0.1');
    ok($r['ok'], json_encode($r));
    $slots = (new AvailabilityService())->slotsForDate($service, 'studio', 1, $day);
    ok(!in_array('13:00', $slots, true) && !in_array('15:00', $slots, true) && in_array('16:00', $slots, true), implode(',', $slots));
    eq(0, (int) $r['booking']['travel_fee_cents'] === 0 ? 0 : 1);
});
test('in-home requires an address and respects postal prefixes', function () use ($svc, $request) {
    $r = $svc->create($request(['location_type' => 'in_home', 'location_id' => null, 'time' => '16:00']), '127.0.0.1');
    ok(isset($r['errors']['address_line']));
    Settings::set('in_home_postal_prefixes', '06, 08');
    $r = $svc->create($request(['location_type' => 'in_home', 'location_id' => null, 'time' => '16:00', 'address_line' => '1 Main', 'city' => 'T', 'postal_code' => '1010']), '127.0.0.1');
    ok(isset($r['errors']['postal_code']));
    Settings::set('in_home_postal_prefixes', '');
});
test('session type, participants and location rules are validated', function () use ($svc, $request) {
    ok(isset($svc->create($request(['session_type' => 'corporate']), '1')['errors']['session_type']));
    ok(isset($svc->create($request(['location_type' => 'studio', 'location_id' => 999]), '1')['errors']['location_id']));
    $g = Database::fetch("SELECT id FROM services WHERE slug = 'group-breathwork'");
    $r = $svc->create($request(['service_id' => $g['id'], 'session_type' => 'small_group', 'participants' => 2, 'location_type' => 'outdoor', 'location_id' => 2, 'time' => '16:00']), '1');
    ok(isset($r['errors']['participants']), 'below minimum of 3');
    ok(isset($svc->create($request(['accept_policies' => '']), '1')['errors']['accept_policies']));
});
test('per-person pricing multiplies by participants', function () use ($svc, $request) {
    $g = Database::fetch("SELECT id FROM services WHERE slug = 'group-breathwork'");
    $r = $svc->create($request(['service_id' => $g['id'], 'session_type' => 'small_group', 'participants' => 4, 'location_type' => 'outdoor', 'location_id' => 2, 'time' => '16:00']), '1');
    ok($r['ok'], json_encode($r));
    eq(16000, (int) $r['booking']['price_cents']);
});
test('manage link token verifies, wrong token fails', function () use (&$first) {
    $tok = BookingService::tokenFor($first['reference']);
    ok(BookingService::findByToken($first['reference'], $tok) !== null);
    ok(BookingService::findByToken($first['reference'], str_repeat('0', 48)) === null);
});
test('propose new time → client accepts → confirmed at new time', function () use ($svc, $day, &$first) {
    $r = $svc->adminAction((int) $first['id'], 'propose', ['date' => $day, 'time' => '11:00'], 1);
    ok($r['ok'], json_encode($r));
    $b = BookingService::find((int) $first['id']);
    eq('reschedule_requested', $b['status']);
    ok($svc->clientAction($b, 'accept', [])['ok']);
    $b = BookingService::find((int) $first['id']);
    eq('confirmed', $b['status']);
    eq("$day 11:00:00", $b['starts_at']);
});
test('client cancellation respects the cut-off', function () use (&$first) {
    $b = BookingService::find((int) $first['id']);
    ok(BookingService::clientCanCancel($b), '10 days out');
    Settings::set('booking_client_cancel_hours', (string) (24 * 30));
    ok(!BookingService::clientCanCancel($b), 'inside cut-off');
    Settings::set('booking_client_cancel_hours', '24');
    ok((new BookingService())->clientAction($b, 'cancel', ['reason' => 'Sick'])['ok']);
    eq('cancelled', BookingService::find((int) $first['id'])['status']);
});
test('invalid transitions are refused and history is recorded', function () use ($svc, &$first) {
    ok(!$svc->adminAction((int) $first['id'], 'confirm', [], 1)['ok'], 'cannot confirm a cancelled booking');
    ok((int) Database::value('SELECT COUNT(*) FROM booking_status_history WHERE booking_id = ?', [$first['id']]) >= 4);
});
test('reminders are sent once for confirmed bookings in the window', function () use ($svc, $request) {
    Settings::set('booking_reminder_hours', '24');
    $soon = (new DateTimeImmutable('+20 hours'));
    $r = $svc->create($request(['date' => $soon->format('Y-m-d'), 'time' => '09:00']), '1');
    if (!$r['ok']) { // fallback when +20h lands outside working hours: insert directly
        $id = Database::insert('bookings', ['reference' => 'BK-REMIND', 'client_id' => 1, 'service_name' => 'X', 'session_type' => 'individual', 'location_type' => 'studio',
            'starts_at' => $soon->format('Y-m-d H:i:s'), 'ends_at' => $soon->modify('+1 hour')->format('Y-m-d H:i:s'), 'status' => 'confirmed', 'pricing_type' => 'fixed',
            'manage_token_hash' => str_repeat('a', 64), 'policies_accepted_at' => date('Y-m-d H:i:s')]);
    } else {
        $id = (int) $r['booking']['id'];
        Database::update('bookings', ['status' => 'confirmed', 'starts_at' => $soon->format('Y-m-d H:i:s'), 'ends_at' => $soon->modify('+1 hour')->format('Y-m-d H:i:s')], ['id' => $id]);
    }
    ok($svc->sendReminders() >= 1);
    eq(0, $svc->sendReminders(), 'not sent twice');
});

echo "\nEvents\n";
test('registration respects capacity and falls back to the waiting list', function () use ($day) {
    $id = Database::insert('events', ['title' => 'Workshop', 'slug' => 'ws-' . uniqid(), 'starts_at' => "$day 18:00:00", 'ends_at' => "$day 19:00:00", 'status' => 'published', 'capacity' => 3, 'max_per_registration' => 4, 'waitlist_enabled' => 1]);
    $ev = EventService::find($id);
    $svc = new EventService();
    $p = fn ($email, $n) => ['first_name' => 'A', 'last_name' => 'B', 'email' => $email, 'participants' => $n, 'accept_policies' => '1'];
    eq('registered', $svc->register($ev, $p('e1@example.org', 2))['status']);
    eq('waitlisted', $svc->register($ev, $p('e2@example.org', 2))['status']);
    eq('registered', $svc->register($ev, $p('e3@example.org', 1))['status']);
    eq(3, EventService::spotsTaken($id));
    ok(!$svc->register($ev, $p('e3@example.org', 1))['ok'], 'duplicate blocked');
    Database::update('events', ['waitlist_enabled' => 0], ['id' => $id]);
    ok(!(new EventService())->register(EventService::find($id), $p('e4@example.org', 1))['ok'], 'full without waitlist');
});
test('closed registration is refused', function () use ($day) {
    $id = Database::insert('events', ['title' => 'Closed', 'slug' => 'cl-' . uniqid(), 'starts_at' => "$day 18:00:00", 'ends_at' => "$day 19:00:00", 'status' => 'published', 'capacity' => 3, 'registration_open' => 0]);
    ok(!(new EventService())->register(EventService::find($id), ['first_name' => 'A', 'last_name' => 'B', 'email' => 'z@example.org', 'participants' => 1, 'accept_policies' => '1'])['ok']);
});

@unlink($tmp);
echo "\n" . ($failed ? "\033[31m" . count($failed) . " failed\033[0m, " : '') . "$passed passed\n";
exit($failed ? 1 : 0);
