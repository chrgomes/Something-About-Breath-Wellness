<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Admin authentication.
 * Roles (lowest to highest): editor < admin < owner.
 *  - editor: website content, testimonials, FAQs, blog, media, inquiries
 *  - admin:  everything an editor can do + bookings, clients, services, availability, events, reports
 *  - owner:  everything + settings, email templates and admin users
 */
final class Auth
{
    public const ROLES = ['editor' => 1, 'admin' => 2, 'owner' => 3];

    private static ?array $user = null;

    /** @return array{ok:bool, error?:string} */
    public static function attempt(string $email, string $password, string $ip): array
    {
        $email = mb_strtolower(trim($email));
        $max = (int) Config::get('security.login_max_attempts', 5);
        $window = (int) Config::get('security.login_window_minutes', 15) * 60;
        $keys = ['login:' . hash('sha256', $email . '|' . $ip), 'login-ip:' . hash('sha256', $ip)];

        if (RateLimiter::tooMany($keys[0], $max) || RateLimiter::tooMany($keys[1], $max * 4)) {
            return ['ok' => false, 'error' => 'Too many sign-in attempts. Please wait ' . (int) ($window / 60) . ' minutes and try again.'];
        }

        $user = Database::fetch('SELECT * FROM admin_users WHERE email = ? LIMIT 1', [$email]);
        // Always run password_verify to keep response time similar for unknown emails.
        $hash = $user['password_hash'] ?? '$2y$12$abcdefghijklmnopqrstuuS2n3Hn6V8nH6K4qXkP0lQyHq9cS1cZ.';
        $valid = password_verify($password, $hash);

        if (!$user || !$valid || !(int) $user['is_active']) {
            RateLimiter::hit($keys[0], $window);
            RateLimiter::hit($keys[1], $window);
            Logger::warning('Failed admin sign-in', ['email_hash' => substr(hash('sha256', $email), 0, 12), 'ip_hash' => ip_hash($ip)]);
            return ['ok' => false, 'error' => 'That email and password combination was not recognised.'];
        }

        RateLimiter::clear($keys[0]);

        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            Database::update('admin_users', ['password_hash' => password_hash($password, PASSWORD_DEFAULT)], ['id' => $user['id']]);
        }

        Session::regenerate();
        Session::set('admin_id', (int) $user['id']);
        Session::set('admin_last_seen', time());
        Session::set('admin_pw_marker', substr($user['password_hash'], -16));
        unset($_SESSION['_csrf']); // new token after privilege change
        Database::update('admin_users', ['last_login_at' => date('Y-m-d H:i:s')], ['id' => $user['id']]);
        self::$user = null;
        return ['ok' => true];
    }

    public static function user(): ?array
    {
        if (self::$user !== null) {
            return self::$user;
        }
        $id = Session::get('admin_id');
        if (!$id) {
            return null;
        }
        $idle = (int) Config::get('security.session_idle_minutes', 60) * 60;
        if (time() - (int) Session::get('admin_last_seen', 0) > $idle) {
            self::logout();
            Session::flash('status', 'You were signed out after a period of inactivity.');
            return null;
        }
        $user = Database::fetch('SELECT id, name, email, role, is_active, password_hash FROM admin_users WHERE id = ?', [$id]);
        // Sign out if the account was disabled or its password changed elsewhere.
        if (!$user || !(int) $user['is_active'] || substr($user['password_hash'], -16) !== Session::get('admin_pw_marker')) {
            self::logout();
            return null;
        }
        unset($user['password_hash']);
        Session::set('admin_last_seen', time());
        return self::$user = $user;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function id(): ?int
    {
        return self::user()['id'] ?? null;
    }

    public static function hasRole(string $minimum): bool
    {
        $role = self::user()['role'] ?? null;
        return $role !== null && (self::ROLES[$role] ?? 0) >= (self::ROLES[$minimum] ?? 99);
    }

    public static function logout(): void
    {
        self::$user = null;
        Session::forget('admin_id');
        Session::forget('admin_last_seen');
        Session::forget('admin_pw_marker');
        Session::regenerate();
        unset($_SESSION['_csrf']);
    }

    /** Password policy for admin accounts. Returns an error message or null. */
    public static function passwordProblem(string $password): ?string
    {
        if (mb_strlen($password) < 12) {
            return 'Use at least 12 characters.';
        }
        if (!preg_match('/[a-z]/i', $password) || !preg_match('/[^a-z]/i', $password)) {
            return 'Mix letters with numbers or symbols.';
        }
        return null;
    }
}
