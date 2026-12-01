<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Config;
use App\Core\Controller;
use App\Core\Database;
use App\Core\HttpException;
use App\Core\RateLimiter;
use App\Core\Session;

/**
 * One-time web setup for hosts without SSH: creates the first owner account.
 * Requires app.setup_key from config/config.php, and is permanently disabled once any admin exists.
 */
final class SetupController extends Controller
{
    public function show(): void
    {
        $this->guard();
        $this->view('public/setup', ['pageTitle' => 'Set up your admin account'], 'layouts/minimal');
    }

    public function store(): void
    {
        $this->guard();
        if (!RateLimiter::attempt('setup:' . ip_hash($this->request->ip()), 10, 3600)) {
            throw new HttpException(429);
        }
        $in = $this->request->all();
        if (!hash_equals((string) Config::get('app.setup_key'), (string) ($in['setup_key'] ?? ''))) {
            Session::flash('errors', ['setup_key' => 'The setup key does not match config/config.php.']);
            Session::flash('old', $in);
            redirect('/setup');
        }
        $data = $this->validate($in, ['name' => 'required|max:120', 'email' => 'required|email', 'password' => 'required|max:200']);
        if ($problem = Auth::passwordProblem((string) $data['password'])) {
            Session::flash('errors', ['password' => $problem]);
            Session::flash('old', $in);
            redirect('/setup');
        }
        if ($data['password'] !== ($in['password_confirmation'] ?? null)) {
            Session::flash('errors', ['password_confirmation' => 'The passwords do not match.']);
            Session::flash('old', $in);
            redirect('/setup');
        }
        Database::insert('admin_users', [
            'name' => trim($data['name']),
            'email' => mb_strtolower(trim($data['email'])),
            'password_hash' => password_hash($data['password'], PASSWORD_DEFAULT),
            'role' => 'owner',
        ]);
        Session::flash('status', 'Your account is ready. Please sign in — and remove setup_key from config/config.php.');
        redirect('/admin/login');
    }

    private function guard(): void
    {
        if ((string) Config::get('app.setup_key') === '' || (int) Database::value('SELECT COUNT(*) FROM admin_users') > 0) {
            throw new HttpException(404);
        }
    }
}
