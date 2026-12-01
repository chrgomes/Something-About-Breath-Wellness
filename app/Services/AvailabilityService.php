<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use DateInterval;
use DateTimeImmutable;

/**
 * Works out which start times can be requested, and detects conflicts.
 *
 * Rules, in order:
 *  1. Working windows for the date come from availability_rules (weekly hours).
 *     If a studio has its own rules, only those apply to sessions at that studio.
 *  2. availability_exceptions add hours (kind=available) or remove them (kind=unavailable: days off,
 *     vacations, holidays, blocked times). Exceptions without times cover the whole day.
 *  3. A start time is offered when the whole session fits inside a window, respects the minimum notice
 *     and the booking window, and does not overlap busy time.
 *  4. Busy time = confirmed and reschedule-requested bookings, pending requests when
 *     "pending requests hold their slot" is on, and published events — each padded by the
 *     session buffer, or the travel buffer when either session is in-home.
 *  5. The daily maximum counts confirmed + pending (if holding) bookings.
 */
final class AvailabilityService
{
    private DateTimeImmutable $now;

    public function __construct(?DateTimeImmutable $now = null)
    {
        $this->now = $now ?? new DateTimeImmutable('now');
    }

    /** @return string[] start times "H:i" available on $date */
    public function slotsForDate(array $service, string $locationType, ?int $locationId, string $date, ?int $ignoreBookingId = null): array
    {
        $duration = (int) $service['duration_minutes'];
        $day = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if (!$day || $duration <= 0) {
            return [];
        }
        if (!$this->withinBookingWindow($day)) {
            return [];
        }

        $windows = $this->workingWindows($day, $locationId);
        if (!$windows) {
            return [];
        }

        $busy = $this->busyIntervals($day, $locationType, $ignoreBookingId, true);
        if ($this->dailyLimitReached($day, $ignoreBookingId)) {
            return [];
        }

        $interval = max(5, Settings::int('booking_slot_interval') ?: 30);
        $earliest = $this->now->add(new DateInterval('PT' . max(0, Settings::int('booking_min_notice_hours')) . 'H'));
        $slots = [];

        foreach ($windows as [$wStart, $wEnd]) {
            // Align the first start to the interval grid from midnight.
            $minutes = (int) $wStart->format('H') * 60 + (int) $wStart->format('i');
            $aligned = (int) (ceil($minutes / $interval) * $interval);
            $start = $day->setTime(intdiv($aligned, 60), $aligned % 60);
            while (true) {
                $end = $start->add(new DateInterval('PT' . $duration . 'M'));
                if ($end > $wEnd) {
                    break;
                }
                if ($start >= $earliest && !$this->overlapsAny($start, $end, $busy)) {
                    $slots[$start->format('H:i')] = true;
                }
                $start = $start->add(new DateInterval('PT' . $interval . 'M'));
            }
        }
        $slots = array_keys($slots);
        sort($slots);
        return $slots;
    }

    /** @return string[] dates "Y-m-d" between $from and $to (inclusive) with at least one slot */
    public function availableDates(array $service, string $locationType, ?int $locationId, string $from, string $to): array
    {
        $dates = [];
        $d = DateTimeImmutable::createFromFormat('!Y-m-d', $from);
        $end = DateTimeImmutable::createFromFormat('!Y-m-d', $to);
        if (!$d || !$end) {
            return [];
        }
        $guard = 0;
        while ($d <= $end && $guard++ < 93) {
            if ($this->slotsForDate($service, $locationType, $locationId, $d->format('Y-m-d'))) {
                $dates[] = $d->format('Y-m-d');
            }
            $d = $d->modify('+1 day');
        }
        return $dates;
    }

    /** Is this exact start time still bookable by a client? Returns null when OK, or a reason. */
    public function checkClientSlot(array $service, string $locationType, ?int $locationId, DateTimeImmutable $start): ?string
    {
        $slots = $this->slotsForDate($service, $locationType, $locationId, $start->format('Y-m-d'));
        return in_array($start->format('H:i'), $slots, true)
            ? null
            : 'Sorry — that time is no longer available. Please choose another time.';
    }

    /**
     * Conflicts that must block the practitioner from confirming/rescheduling a booking.
     * Only firm commitments count (confirmed / reschedule-requested bookings and events); pending
     * requests do not, so the practitioner can choose which of several requests to accept.
     * @return array<int, array{type:string,label:string,starts_at:string}>
     */
    public function firmConflicts(DateTimeImmutable $start, DateTimeImmutable $end, string $locationType, ?int $ignoreBookingId = null): array
    {
        $buffer = Settings::int('booking_buffer_minutes');
        $travel = Settings::int('booking_travel_buffer_minutes');
        $pad = max($buffer, $locationType === 'in_home' ? $travel : 0, $travel);
        $from = $start->modify("-{$pad} minutes")->modify('-1 day')->format('Y-m-d H:i:s');
        $to = $end->modify("+{$pad} minutes")->modify('+1 day')->format('Y-m-d H:i:s');

        $rows = Database::fetchAll(
            "SELECT id, reference, service_name, starts_at, ends_at, location_type FROM bookings
             WHERE status IN ('confirmed','reschedule_requested') AND starts_at < ? AND ends_at > ?" . ($ignoreBookingId ? ' AND id <> ' . (int) $ignoreBookingId : ''),
            [$to, $from]
        );
        $conflicts = [];
        foreach ($rows as $r) {
            $p = $this->padFor($locationType, $r['location_type'], $buffer, $travel);
            $bs = new DateTimeImmutable($r['starts_at']);
            $be = new DateTimeImmutable($r['ends_at']);
            if ($start < $be->modify("+{$p} minutes") && $end > $bs->modify("-{$p} minutes")) {
                $conflicts[] = ['type' => 'booking', 'label' => $r['reference'] . ' · ' . $r['service_name'], 'starts_at' => $r['starts_at']];
            }
        }
        foreach ($this->eventRows($from, $to) as $ev) {
            $es = new DateTimeImmutable($ev['starts_at']);
            $ee = new DateTimeImmutable($ev['ends_at']);
            if ($start < $ee->modify("+{$buffer} minutes") && $end > $es->modify("-{$buffer} minutes")) {
                $conflicts[] = ['type' => 'event', 'label' => 'Event: ' . $ev['title'], 'starts_at' => $ev['starts_at']];
            }
        }
        return $conflicts;
    }

    // ------------------------------------------------------------------

    private function withinBookingWindow(DateTimeImmutable $day): bool
    {
        $today = $this->now->setTime(0, 0);
        $maxDays = max(1, Settings::int('booking_max_advance_days'));
        return $day >= $today && $day <= $today->modify("+{$maxDays} days");
    }

    /** @return array<int, array{0:DateTimeImmutable,1:DateTimeImmutable}> merged, sorted windows */
    public function workingWindows(DateTimeImmutable $day, ?int $locationId): array
    {
        $weekday = (int) $day->format('N');
        $date = $day->format('Y-m-d');

        $useLocationRules = $locationId !== null
            && (int) Database::value('SELECT COUNT(*) FROM availability_rules WHERE is_active = 1 AND location_id = ?', [$locationId]) > 0;

        $rules = $useLocationRules
            ? Database::fetchAll('SELECT start_time, end_time FROM availability_rules WHERE is_active = 1 AND weekday = ? AND location_id = ?', [$weekday, $locationId])
            : Database::fetchAll('SELECT start_time, end_time FROM availability_rules WHERE is_active = 1 AND weekday = ? AND location_id IS NULL', [$weekday]);

        $windows = [];
        foreach ($rules as $r) {
            $windows[] = [$this->at($day, $r['start_time']), $this->at($day, $r['end_time'])];
        }

        $exceptions = Database::fetchAll(
            'SELECT kind, start_time, end_time FROM availability_exceptions
             WHERE start_date <= ? AND end_date >= ? AND (location_id IS NULL OR location_id <=> ?)
             ORDER BY kind ASC',
            [$date, $date, $locationId]
        );
        // Add extra hours first...
        foreach ($exceptions as $x) {
            if ($x['kind'] === 'available' && $x['start_time'] && $x['end_time']) {
                $windows[] = [$this->at($day, $x['start_time']), $this->at($day, $x['end_time'])];
            }
        }
        $windows = $this->merge($windows);
        // ...then remove unavailable time.
        foreach ($exceptions as $x) {
            if ($x['kind'] !== 'unavailable') {
                continue;
            }
            if (!$x['start_time'] || !$x['end_time']) {
                return [];
            }
            $windows = $this->subtract($windows, $this->at($day, $x['start_time']), $this->at($day, $x['end_time']));
        }
        return $windows;
    }

    /** @return array<int, array{0:DateTimeImmutable,1:DateTimeImmutable}> padded busy intervals */
    private function busyIntervals(DateTimeImmutable $day, string $locationType, ?int $ignoreBookingId, bool $includePending): array
    {
        $buffer = Settings::int('booking_buffer_minutes');
        $travel = Settings::int('booking_travel_buffer_minutes');
        $statuses = "'confirmed','reschedule_requested'" . ($includePending && Settings::bool('booking_pending_holds_slot') ? ",'pending'" : '');
        $from = $day->modify('-1 day')->format('Y-m-d H:i:s');
        $to = $day->modify('+2 days')->format('Y-m-d H:i:s');

        $sql = "SELECT id, starts_at, ends_at, location_type FROM bookings WHERE status IN ($statuses) AND starts_at < ? AND ends_at > ?";
        $params = [$to, $from];
        if ($ignoreBookingId) {
            $sql .= ' AND id <> ?';
            $params[] = $ignoreBookingId;
        }
        $busy = [];
        foreach (Database::fetchAll($sql, $params) as $b) {
            $pad = $this->padFor($locationType, $b['location_type'], $buffer, $travel);
            $busy[] = [
                (new DateTimeImmutable($b['starts_at']))->modify("-{$pad} minutes"),
                (new DateTimeImmutable($b['ends_at']))->modify("+{$pad} minutes"),
            ];
        }
        foreach ($this->eventRows($from, $to) as $ev) {
            $pad = $locationType === 'in_home' ? max($buffer, $travel) : $buffer;
            $busy[] = [
                (new DateTimeImmutable($ev['starts_at']))->modify("-{$pad} minutes"),
                (new DateTimeImmutable($ev['ends_at']))->modify("+{$pad} minutes"),
            ];
        }
        return $busy;
    }

    private function eventRows(string $from, string $to): array
    {
        return Database::fetchAll(
            "SELECT title, starts_at, ends_at FROM events WHERE status = 'published' AND starts_at < ? AND ends_at > ?",
            [$to, $from]
        );
    }

    private function padFor(string $newType, string $existingType, int $buffer, int $travel): int
    {
        return ($newType === 'in_home' || $existingType === 'in_home') ? max($buffer, $travel) : $buffer;
    }

    private function dailyLimitReached(DateTimeImmutable $day, ?int $ignoreBookingId): bool
    {
        $max = Settings::int('booking_max_per_day');
        if ($max <= 0) {
            return false;
        }
        $statuses = "'confirmed','reschedule_requested'" . (Settings::bool('booking_pending_holds_slot') ? ",'pending'" : '');
        $count = (int) Database::value(
            "SELECT COUNT(*) FROM bookings WHERE status IN ($statuses) AND DATE(starts_at) = ?" . ($ignoreBookingId ? ' AND id <> ' . (int) $ignoreBookingId : ''),
            [$day->format('Y-m-d')]
        );
        return $count >= $max;
    }

    private function overlapsAny(DateTimeImmutable $s, DateTimeImmutable $e, array $busy): bool
    {
        foreach ($busy as [$bs, $be]) {
            if ($s < $be && $e > $bs) {
                return true;
            }
        }
        return false;
    }

    private function at(DateTimeImmutable $day, string $time): DateTimeImmutable
    {
        [$h, $m] = array_map('intval', explode(':', $time));
        return $h >= 24 ? $day->modify('+1 day')->setTime(0, 0) : $day->setTime($h, $m);
    }

    private function merge(array $windows): array
    {
        usort($windows, static fn ($a, $b) => $a[0] <=> $b[0]);
        $out = [];
        foreach ($windows as $w) {
            if ($w[1] <= $w[0]) {
                continue;
            }
            $last = count($out) - 1;
            if ($last >= 0 && $w[0] <= $out[$last][1]) {
                $out[$last][1] = max($out[$last][1], $w[1]);
            } else {
                $out[] = $w;
            }
        }
        return $out;
    }

    private function subtract(array $windows, DateTimeImmutable $bs, DateTimeImmutable $be): array
    {
        $out = [];
        foreach ($windows as [$ws, $we]) {
            if ($be <= $ws || $bs >= $we) {
                $out[] = [$ws, $we];
                continue;
            }
            if ($bs > $ws) {
                $out[] = [$ws, $bs];
            }
            if ($be < $we) {
                $out[] = [$be, $we];
            }
        }
        return $out;
    }
}
