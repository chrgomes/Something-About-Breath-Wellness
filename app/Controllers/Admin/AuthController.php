<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Logger;
use App\Core\RateLimiter;
use App\Core\Session;
use App\Services\Mailer;
use App\Services\Notifier;

final class AuthController extends Controller
{
    public function loginForm(): void
    {
        header('Cache-Control: no-store');
        $this->view('admin/auth/login', ['pageTitle' => 'Sign in'], 'layouts/minimal');
    }

    public function login(): void
    {
        $email = $this->request->str('email');
        $result = Auth::attempt($email, (string) $this->request->input('password', ''), $this->request->ip());
        if (!$result['ok']) {
            Session::flash('error', $result['error']);
            Session::flash('old', ['email' => $email]);
            redirect('/admin/login');
        }
        $intended = (string) Session::pull('intended', '/admin');
        redirect(str_starts_with($intended, '/admin') ? $intended : '/admin');
    }

    public function logout(): void
    {
        Auth::logout();
        Session::destroy();
        Session::start($this->request->isSecure());
        Session::flash('status', 'You have been signed out.');
        redirect('/admin/login');
    }

    public function forgotForm(): void
    {
        $this->view('admin/auth/forgot', ['pageTitle' => 'Reset password'], 'layouts/minimal');
    }

    public function forgot(): void
    {
        $email = mb_strtolower($this->request->str('email'));
        $ip = $this->request->ip();
        // Same response whether or not the account exists (no account enumeration).
        $message = 'If that email belongs to an admin account, a reset link is on its way. It expires in 60 minutes.';
        if (!RateLimiter::attempt('reset:' . ip_hash($ip), 5, 3600) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Session::flash('status', $message);
            redirect('/admin/forgot-password');
        }
        $user = Database::fetch('SELECT id, name, email FROM admin_users WHERE email = ? AND is_active = 1', [$email]);
        if ($user) {
            $token = bin2hex(random_bytes(32));
            Database::query('UPDATE password_reset_tokens SET used_at = NOW() WHERE admin_user_id = ? AND used_at IS NULL', [$user['id']]);
            Database::insert('password_reset_tokens', [
                'admin_user_id' => $user['id'],
                'token_hash' => hash('sha256', $token),
                'expires_at' => date('Y-m-d H:i:s', time() + 3600),
            ]);
            $url = absolute_url('/admin/reset-password/' . $token);
            $vars = Notifier::globalVars();
            $html = '<p>Hi ' . e($user['name']) . ',</p><p>Someone (hopefully you) asked to reset the password for your ' . e($vars['business_name']) . ' admin account.</p>'
                . '<p><a href="' . e($url) . '">Choose a new password</a></p><p>This link expires in 60 minutes. If you did not ask for this, you can ignore this email.</p>';
            try {
                (new Mailer())->send($user['email'], 'Reset your admin password', $html, "Reset your password: $url\n\nThis link expires in 60 minutes.");
            } catch (\Throwable $e) {
                Logger::error('Password reset email failed', ['error' => $e->getMessage()]);
            }
        }
        Session::flash('status', $message);
        redirect('/admin/forgot-password');
    }

    public function resetForm(string $token): void
    {
        $row = $this->tokenRow($token);
        $this->view('admin/auth/reset', ['pageTitle' => 'Choose a new password', 'token' => $token, 'valid' => (bool) $row], 'layouts/minimal');
    }

    public function reset(string $token): void
    {
        $row = $this->tokenRow($token);
        if (!$row) {
            Session::flash('error', 'This reset link is invalid or has expired.');
            redirect('/admin/forgot-password');
        }
        $password = (string) $this->request->input('password', '');
        if ($problem = Auth::passwordProblem($password)) {
            Session::flash('error', $problem);
            redirect('/admin/reset-password/' . $token);
        }
        if ($password !== $this->request->input('password_confirmation')) {
            Session::flash('error', 'The passwords do not match.');
            redirect('/admin/reset-password/' . $token);
        }
        Database::transaction(function () use ($row, $password) {
            Database::update('admin_users', ['password_hash' => password_hash($password, PASSWORD_DEFAULT)], ['id' => $row['admin_user_id']]);
            Database::update('password_reset_tokens', ['used_at' => date('Y-m-d H:i:s')], ['id' => $row['id']]);
        });
        Session::flash('status', 'Your password has been changed. Please sign in.');
        redirect('/admin/login');
    }

    private function tokenRow(string $token): ?array
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }
        return Database::fetch(
            'SELECT * FROM password_reset_tokens WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW()',
            [hash('sha256', $token)]
        );
    }
}
