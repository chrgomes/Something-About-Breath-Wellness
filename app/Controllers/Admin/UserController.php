<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Database;
use App\Core\HttpException;
use App\Core\Session;
use App\Core\Validator;

final class UserController extends AdminController
{
    public function index(): void
    {
        $this->render('users/index', ['pageTitle' => 'Admin users', 'rows' => Database::fetchAll('SELECT id, name, email, role, is_active, last_login_at, created_at FROM admin_users ORDER BY FIELD(role, "owner", "admin", "editor"), name')]);
    }

    public function create(): void
    {
        $this->render('users/form', ['pageTitle' => 'New admin user', 'user' => ['id' => null, 'name' => old('name'), 'email' => old('email'), 'role' => old('role', 'admin'), 'is_active' => 1]]);
    }

    public function edit(string $id): void
    {
        $user = Database::fetch('SELECT id, name, email, role, is_active FROM admin_users WHERE id = ?', [(int) $id]) ?? throw new HttpException(404);
        $this->render('users/form', ['pageTitle' => 'Edit admin user', 'user' => $user]);
    }

    public function store(): void
    {
        $in = $this->request->all();
        $errors = Validator::make($in, ['name' => 'required|max:120', 'email' => 'required|email', 'role' => 'required|in:owner,admin,editor', 'password' => 'required']);
        if (!$errors && ($p = Auth::passwordProblem((string) $in['password']))) {
            $errors['password'] = $p;
        }
        $email = mb_strtolower(trim((string) ($in['email'] ?? '')));
        if (!$errors && Database::value('SELECT 1 FROM admin_users WHERE email = ?', [$email])) {
            $errors['email'] = 'An admin with this email already exists.';
        }
        if ($errors) {
            Session::flash('errors', $errors);
            Session::flash('old', array_diff_key($in, ['password' => 1]));
            redirect('/admin/users/create');
        }
        Database::insert('admin_users', ['name' => trim($in['name']), 'email' => $email, 'role' => $in['role'], 'password_hash' => password_hash($in['password'], PASSWORD_DEFAULT)]);
        $this->flash('Admin user created. Share the password with them securely and ask them to change it from “My account”.');
        redirect('/admin/users');
    }

    public function update(string $id): void
    {
        $user = Database::fetch('SELECT * FROM admin_users WHERE id = ?', [(int) $id]) ?? throw new HttpException(404);
        $in = $this->request->all();
        $errors = Validator::make($in, ['name' => 'required|max:120', 'email' => 'required|email', 'role' => 'required|in:owner,admin,editor']);
        $email = mb_strtolower(trim((string) ($in['email'] ?? '')));
        if (!$errors && Database::value('SELECT 1 FROM admin_users WHERE email = ? AND id <> ?', [$email, $user['id']])) {
            $errors['email'] = 'An admin with this email already exists.';
        }
        $active = $this->request->bool('is_active') ? 1 : 0;
        $owners = (int) Database::value("SELECT COUNT(*) FROM admin_users WHERE role = 'owner' AND is_active = 1 AND id <> ?", [$user['id']]);
        if ($user['role'] === 'owner' && ($in['role'] !== 'owner' || !$active) && $owners === 0) {
            $errors['role'] = 'There must always be at least one active owner.';
        }
        if (!empty($in['password']) && ($p = Auth::passwordProblem((string) $in['password']))) {
            $errors['password'] = $p;
        }
        if ($errors) {
            Session::flash('errors', $errors);
            redirect('/admin/users/' . $user['id'] . '/edit');
        }
        $data = ['name' => trim($in['name']), 'email' => $email, 'role' => $in['role'], 'is_active' => $active];
        if (!empty($in['password'])) {
            $data['password_hash'] = password_hash($in['password'], PASSWORD_DEFAULT);
        }
        Database::update('admin_users', $data, ['id' => $user['id']]);
        $this->flash('Admin user saved.');
        redirect('/admin/users');
    }

    public function account(): void
    {
        $this->render('users/account', ['pageTitle' => 'My account']);
    }

    public function updateAccount(): void
    {
        $me = Database::fetch('SELECT * FROM admin_users WHERE id = ?', [Auth::id()]);
        $in = $this->request->all();
        $errors = [];
        if (!password_verify((string) ($in['current_password'] ?? ''), $me['password_hash'])) {
            $errors['current_password'] = 'Your current password is not correct.';
        } elseif ($p = Auth::passwordProblem((string) ($in['password'] ?? ''))) {
            $errors['password'] = $p;
        } elseif (($in['password'] ?? '') !== ($in['password_confirmation'] ?? null)) {
            $errors['password_confirmation'] = 'The passwords do not match.';
        }
        if ($errors) {
            Session::flash('errors', $errors);
            redirect('/admin/account');
        }
        $hash = password_hash($in['password'], PASSWORD_DEFAULT);
        Database::update('admin_users', ['password_hash' => $hash], ['id' => $me['id']]);
        Session::set('admin_pw_marker', substr($hash, -16)); // keep this session; others are signed out
        Session::regenerate();
        $this->flash('Password changed. Other signed-in sessions have been signed out.');
        redirect('/admin/account');
    }
}
