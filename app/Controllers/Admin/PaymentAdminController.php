<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Database;
use App\Core\HttpException;
use App\Core\Paginator;
use App\Services\Payments\PaymentService;

final class PaymentAdminController extends AdminController
{
    private const STATUSES = ['pending', 'succeeded', 'failed', 'cancelled', 'refunded', 'partially_refunded'];

    public function index(): void
    {
        [$where, $params, $f] = $this->filters();
        $total = (int) Database::value("SELECT COUNT(*) FROM payments p WHERE $where", $params);
        $pager = Paginator::fromRequest($total, $this->request, 40);
        $rows = Database::fetchAll(
            "SELECT p.*, b.reference AS booking_ref, b.service_name, r.reference AS reg_ref, e.title AS event_title, e.id AS event_id,
                    COALESCE(cb.first_name, cr.first_name) AS first_name, COALESCE(cb.last_name, cr.last_name) AS last_name
             FROM payments p
             LEFT JOIN bookings b ON b.id = p.booking_id LEFT JOIN clients cb ON cb.id = b.client_id
             LEFT JOIN event_registrations r ON r.id = p.event_registration_id LEFT JOIN clients cr ON cr.id = r.client_id
             LEFT JOIN events e ON e.id = r.event_id
             WHERE $where ORDER BY p.created_at DESC" . $pager->limitSql(),
            $params
        );
        $sum = Database::fetch(
            "SELECT COALESCE(SUM(CASE WHEN status IN ('succeeded','partially_refunded','refunded') THEN amount_cents END),0) AS received,
                    COALESCE(SUM(refunded_cents),0) AS refunded FROM payments p WHERE $where",
            $params
        );
        $svc = new PaymentService();
        $this->render('payments/index', [
            'pageTitle' => 'Payments',
            'rows' => $rows, 'pager' => $pager, 'total' => $total, 'f' => $f, 'sum' => $sum,
            'statuses' => self::STATUSES,
            'enabled' => PaymentService::enabled(),
            'active' => array_map(static fn ($g) => $g->label() . ($g->mode() === 'test' ? ' (test mode)' : ''), $svc->activeGateways()),
        ]);
    }

    public function export(): void
    {
        [$where, $params] = $this->filters();
        $rows = Database::fetchAll(
            "SELECT p.*, b.reference AS booking_ref, b.service_name, r.reference AS reg_ref, e.title AS event_title
             FROM payments p LEFT JOIN bookings b ON b.id = p.booking_id
             LEFT JOIN event_registrations r ON r.id = p.event_registration_id LEFT JOIN events e ON e.id = r.event_id
             WHERE $where ORDER BY p.created_at",
            $params
        );
        $this->csv('payments-' . date('Y-m-d') . '.csv',
            ['Date', 'Paid at', 'For', 'Reference', 'Method', 'Kind', 'Status', 'Amount (NZD)', 'Refunded (NZD)', 'Provider reference', 'Provider payment ID', 'Payer email', 'Note'],
            array_map(static fn ($p) => [
                $p['created_at'], $p['paid_at'], $p['booking_ref'] ? $p['service_name'] : $p['event_title'], $p['booking_ref'] ?: $p['reg_ref'],
                PaymentService::methodLabel($p['provider']), $p['kind'], $p['status'], cents_to_dollars((int) $p['amount_cents']), cents_to_dollars((int) $p['refunded_cents']),
                $p['provider_reference'], $p['provider_payment_id'], $p['payer_email'], $p['note'],
            ], $rows)
        );
    }

    public function record(): void
    {
        [$type, $id] = $this->target();
        $res = (new PaymentService())->recordManual($type, $id, (int) dollars_to_cents($this->request->str('amount')), $this->request->str('method'), $this->request->str('note'), Auth::id());
        $this->flash($res['ok'] ? $res['message'] : $res['error'], $res['ok'] ? 'status' : 'error');
        $this->back('/admin/payments');
    }

    public function request(): void
    {
        [$type, $id] = $this->target();
        $res = (new PaymentService())->sendPaymentRequest($type, $id);
        $this->flash($res['ok'] ? $res['message'] : $res['error'], $res['ok'] ? 'status' : 'error');
        $this->back('/admin/payments');
    }

    /** Set (or clear) the amount owed for a booking, e.g. for a custom quote or a discount. */
    public function amount(): void
    {
        [$type, $id] = $this->target();
        if ($type !== 'booking') {
            throw new HttpException(400);
        }
        $raw = $this->request->str('amount');
        if ($raw !== '' && !preg_match('/^\d{1,6}(\.\d{1,2})?$/', $raw)) {
            $this->flash('Enter an amount like 120 or 120.00.', 'error');
            $this->back('/admin/bookings/' . $id);
        }
        Database::update('bookings', ['amount_due_cents' => $raw === '' ? null : dollars_to_cents($raw)], ['id' => $id]);
        PaymentService::recompute('booking', $id);
        $this->flash($raw === '' ? 'Amount reset to the price estimate.' : 'Amount owed set to ' . money((int) dollars_to_cents($raw)) . '.');
        $this->back('/admin/bookings/' . $id);
    }

    public function refund(string $id): void
    {
        $amount = (int) dollars_to_cents($this->request->str('amount'));
        $res = (new PaymentService())->refund((int) $id, $amount, $this->request->str('reason'), Auth::id(), $this->request->bool('notify'));
        $this->flash($res['ok'] ? $res['message'] : $res['error'], $res['ok'] ? 'status' : 'error');
        $this->back('/admin/payments');
    }

    /** @return array{0:string,1:int} */
    private function target(): array
    {
        $type = $this->request->str('type');
        $id = $this->request->int('id');
        if (!in_array($type, PaymentService::TYPES, true) || $id <= 0 || !PaymentService::payable($type, $id)) {
            throw new HttpException(404);
        }
        return [$type, $id];
    }

    /** @return array{0:string,1:array,2:array} */
    private function filters(): array
    {
        $f = [
            'status' => (string) $this->request->query('status', ''),
            'provider' => (string) $this->request->query('provider', ''),
            'from' => (string) $this->request->query('from', ''),
            'to' => (string) $this->request->query('to', ''),
            'q' => trim((string) $this->request->query('q', '')),
        ];
        $where = ['1=1'];
        $params = [];
        if (in_array($f['status'], self::STATUSES, true)) {
            $where[] = 'p.status = :st';
            $params['st'] = $f['status'];
        } elseif ($f['status'] === '') {
            $where[] = "p.status <> 'cancelled'"; // abandoned checkouts are hidden by default
        }
        if (in_array($f['provider'], ['stripe', 'paypal', 'cash', 'bank_transfer', 'eftpos', 'other'], true)) {
            $where[] = 'p.provider = :pr';
            $params['pr'] = $f['provider'];
        }
        if (\DateTimeImmutable::createFromFormat('!Y-m-d', $f['from'])) {
            $where[] = 'p.created_at >= :fr';
            $params['fr'] = $f['from'];
        }
        if (\DateTimeImmutable::createFromFormat('!Y-m-d', $f['to'])) {
            $where[] = 'p.created_at < DATE_ADD(:to, INTERVAL 1 DAY)';
            $params['to'] = $f['to'];
        }
        if ($f['q'] !== '') {
            $where[] = '(p.provider_reference LIKE :q1 OR p.provider_payment_id LIKE :q2 OR p.payer_email LIKE :q3
                        OR p.booking_id IN (SELECT id FROM bookings WHERE reference LIKE :q4)
                        OR p.event_registration_id IN (SELECT id FROM event_registrations WHERE reference LIKE :q5))';
            foreach (['q1', 'q2', 'q3', 'q4', 'q5'] as $k) {
                $params[$k] = '%' . $f['q'] . '%';
            }
        }
        return [implode(' AND ', $where), $params, $f];
    }
}
