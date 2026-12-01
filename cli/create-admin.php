<?php
declare(strict_types=1);

/**
 * Create (or reset the password of) an admin account.
 *   php cli/create-admin.php owner@example.com "Full Name" [owner|admin|editor]
 * You will be prompted for the password (not echoed, not stored in shell history).
 */
if (PHP_SAPI !== 'cli') {
    exit('CLI only');
}
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Auth;
use App\Core\Database;

[$script, $email, $name, $role] = array_pad($argv, 4, null);
$role ??= 'owner';
if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL) || !$name || !isset(Auth::ROLES[$role])) {
    fwrite(STDERR, "Usage: php cli/create-admin.php email \"Full Name\" [owner|admin|editor]\n");
    exit(1);
}

$password = getenv('ADMIN_PASSWORD') ?: null;
if ($password === null) {
    echo 'Password (min 12 characters): ';
    if (DIRECTORY_SEPARATOR === '/') {
        system('stty -echo');
    }
    $password = trim((string) fgets(STDIN));
    if (DIRECTORY_SEPARATOR === '/') {
        system('stty echo');
    }
    echo PHP_EOL;
}
if ($problem = Auth::passwordProblem($password)) {
    fwrite(STDERR, "Password rejected: $problem\n");
    exit(1);
}

$email = mb_strtolower($email);
$hash = password_hash($password, PASSWORD_DEFAULT);
$existing = Database::fetch('SELECT id FROM admin_users WHERE email = ?', [$email]);
if ($existing) {
    Database::update('admin_users', ['password_hash' => $hash, 'name' => $name, 'role' => $role, 'is_active' => 1], ['id' => $existing['id']]);
    echo "Updated $email ($role).\n";
} else {
    Database::insert('admin_users', ['email' => $email, 'name' => $name, 'password_hash' => $hash, 'role' => $role]);
    echo "Created $email ($role).\n";
}
