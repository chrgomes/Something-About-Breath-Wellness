<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Database;
use App\Core\Session;
use App\Core\Validator;
use App\Services\AvailabilityService;
use DateTimeImmutable;

final class AvailabilityController extends AdminController
{
    public function index(): void
    {
        $previewDate = (string) $this->request->query('preview', date('Y-m-d', strtotime('+1 day')));
        if (!DateTimeImmutable::createFromFormat('!Y-m-d', $previewDate)) {
            $previewDate = date('Y-m-d', strtotime('+1 day'));
        }
        $previewLoc = $this->request->query('preview_location') !== null && $this->request->query('preview_location') !== '' ? (int) $this->request->query('preview_location') : null;
        $windows = (new AvailabilityService())->workingWindows(new DateTimeImmutable($previewDate), $previewLoc);

        $this->render('availability/index', [
            'pageTitle' => 'Availability',
            'rules' => Database::fetchAll('SELECT r.*, l.name AS location_name FROM availability_rules r LEFT JOIN locations l ON l.id = r.location_id ORDER BY r.weekday, r.start_time'),
            'exceptions' => Database::fetchAll('SELECT x.*, l.name AS location_name FROM availability_exceptions x LEFT JOIN locations l ON l.id = x.location_id WHERE x.end_date >= CURDATE() ORDER BY x.start_date, x.start_time'),
            'pastCount' => (int) Database::value('SELECT COUNT(*) FROM availability_exceptions WHERE end_date < CURDATE()'),
            'studios' => Database::fetchAll("SELECT id, name FROM locations WHERE type = 'studio' ORDER BY name"),
            'locations' => Database::fetchAll('SELECT id, name, type FROM locations ORDER BY type, name'),
            'previewDate' => $previewDate,
            'previewLoc' => $previewLoc,
            'windows' => $windows,
        ]);
    }

    public function addRule(): void
    {
        $in = $this->request->all();
        $days = array_values(array_intersect(['1', '2', '3', '4', '5', '6', '7'], array_map('strval', (array) ($in['weekdays'] ?? []))));
        $errors = Validator::make($in, ['start_time' => 'required|time', 'end_time' => 'required|time', 'location_id' => 'nullable|int'], ['start_time' => 'Start', 'end_time' => 'End']);
        if (!$days) {
            $errors['weekdays'] = 'Choose at least one day.';
        }
        if (!$errors && $in['end_time'] <= $in['start_time']) {
            $errors['end_time'] = 'End must be after start.';
        }
        if ($errors) {
            Session::flash('errors', $errors);
            Session::flash('old', $in);
            redirect('/admin/availability#hours');
        }
        $loc = !empty($in['location_id']) ? (int) $in['location_id'] : null;
        foreach ($days as $d) {
            Database::insert('availability_rules', ['weekday' => (int) $d, 'start_time' => $in['start_time'], 'end_time' => $in['end_time'], 'location_id' => $loc]);
        }
        $this->flash('Working hours added.');
        redirect('/admin/availability#hours');
    }

    public function deleteRule(string $id): void
    {
        Database::delete('availability_rules', ['id' => (int) $id]);
        $this->flash('Working hours removed.');
        redirect('/admin/availability#hours');
    }

    public function addException(): void
    {
        $in = $this->request->all();
        $errors = Validator::make($in, [
            'kind' => 'required|in:unavailable,available',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date',
            'start_time' => 'nullable|time',
            'end_time' => 'nullable|time',
            'label' => 'nullable|max:150',
            'location_id' => 'nullable|int',
        ], ['start_date' => 'From date', 'end_date' => 'To date']);
        $end = ($in['end_date'] ?? '') ?: ($in['start_date'] ?? '');
        $st = ($in['start_time'] ?? '') ?: null;
        $et = ($in['end_time'] ?? '') ?: null;
        if (!$errors && $end < $in['start_date']) {
            $errors['end_date'] = 'The end date must be on or after the start date.';
        }
        if (!$errors && (($st === null) !== ($et === null))) {
            $errors['end_time'] = 'Enter both a start and end time, or leave both empty for whole days.';
        }
        if (!$errors && $st && $et <= $st) {
            $errors['end_time'] = 'End must be after start.';
        }
        if (!$errors && $in['kind'] === 'available' && !$st) {
            $errors['start_time'] = 'Extra hours need a start and end time.';
        }
        if ($errors) {
            Session::flash('errors', $errors);
            Session::flash('old', $in);
            redirect('/admin/availability#exceptions');
        }
        Database::insert('availability_exceptions', [
            'kind' => $in['kind'], 'label' => trim((string) ($in['label'] ?? '')) ?: null,
            'start_date' => $in['start_date'], 'end_date' => $end, 'start_time' => $st, 'end_time' => $et,
            'location_id' => !empty($in['location_id']) ? (int) $in['location_id'] : null,
        ]);
        $clash = (int) Database::value(
            "SELECT COUNT(*) FROM bookings WHERE status IN ('confirmed','pending','reschedule_requested') AND DATE(starts_at) BETWEEN ? AND ?",
            [$in['start_date'], $end]
        );
        $this->flash($in['kind'] === 'unavailable' && $clash
            ? "Saved. Note: {$clash} active booking(s) already fall on these dates — review them in the calendar."
            : 'Saved.');
        redirect('/admin/availability#exceptions');
    }

    public function deleteException(string $id): void
    {
        Database::delete('availability_exceptions', ['id' => (int) $id]);
        $this->flash('Removed.');
        redirect('/admin/availability#exceptions');
    }
}
