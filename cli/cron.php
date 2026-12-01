<?php
declare(strict_types=1);

/**
 * Scheduled maintenance. Run every 15–60 minutes from cPanel → Cron Jobs:
 *   /usr/local/bin/php /home/USERNAME/wellness_app/cli/cron.php >/dev/null 2>&1
 *
 * - Sends appointment reminders (Settings → Booking rules → reminder hours)
 * - Marks past events as completed
 * - Cancels abandoned online checkouts after 25 hours
 * - Purges expired rate-limit rows, used password-reset tokens and old notification logs
 */
if (PHP_SAPI !== 'cli') {
    exit('CLI only');
}
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Database;
use App\Core\Logger;
use App\Core\RateLimiter;
use App\Services\BookingService;

$lockFile = APP_ROOT . '/storage/cache/cron.lock';
$fh = fopen($lockFile, 'c');
if (!$fh || !flock($fh, LOCK_EX | LOCK_NB)) {
    exit(0); // previous run still going
}

$reminders = (new BookingService())->sendReminders();
$events = Database::query("UPDATE events SET status = 'completed' WHERE status = 'published' AND ends_at < NOW()")->rowCount();
RateLimiter::purgeExpired();
Database::query('DELETE FROM password_reset_tokens WHERE expires_at < DATE_SUB(NOW(), INTERVAL 7 DAY)');
Database::query('DELETE FROM notification_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL 18 MONTH)');
// Checkouts the client never completed (Stripe sessions expire after 24 hours).
$abandoned = Database::query("UPDATE payments SET status = 'cancelled' WHERE status = 'pending' AND created_at < DATE_SUB(NOW(), INTERVAL 25 HOUR)")->rowCount();

$msg = "cron: reminders=$reminders events_completed=$events abandoned_checkouts=$abandoned";
Logger::info($msg);
echo $msg . PHP_EOL;
flock($fh, LOCK_UN);
