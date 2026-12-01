<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\HttpException;
use App\Core\RateLimiter;
use App\Core\Session;
use App\Services\Payments\PaymentService;

/** Return/cancel pages for hosted checkouts, and provider webhooks. */
final class PaymentController extends Controller
{
    public function return(string $provider): void
    {
        if (!in_array($provider, ['stripe', 'paypal'], true)) {
            throw new HttpException(404);
        }
        if (!RateLimiter::attempt('payreturn:' . ip_hash($this->request->ip()), 30, 600)) {
            throw new HttpException(429);
        }
        $result = (new PaymentService())->handleReturn(
            $provider,
            (int) $this->request->query('p', 0),
            (string) $this->request->query('s', ''),
            $_GET
        );
        Session::flash($result['ok'] ? 'status' : 'error', $result['message']);
        redirect($result['redirect']);
    }

    public function cancel(): void
    {
        $to = (new PaymentService())->handleCancel((int) $this->request->query('p', 0), (string) $this->request->query('s', ''));
        Session::flash('error', 'Payment cancelled — you have not been charged.');
        redirect($to);
    }

    /** Stripe / PayPal server-to-server notifications. Authenticity is checked by signature verification. */
    public function webhook(string $provider): void
    {
        if (!in_array($provider, ['stripe', 'paypal'], true)) {
            throw new HttpException(404);
        }
        $payload = (string) file_get_contents('php://input');
        if ($payload === '' || strlen($payload) > 512 * 1024) {
            http_response_code(400);
            return;
        }
        $headers = [];
        foreach ($_SERVER as $k => $v) {
            if (str_starts_with($k, 'HTTP_')) {
                $headers[strtolower(str_replace('_', '-', substr($k, 5)))] = (string) $v;
            }
        }
        $status = (new PaymentService())->handleWebhook($provider, $payload, $headers);
        http_response_code($status);
        header('Content-Type: application/json');
        echo json_encode(['received' => $status < 300]);
    }
}
