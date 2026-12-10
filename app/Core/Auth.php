<?php
declare(strict_types=1);

namespace App\Core;

final class Auth
{
    private static ?array $user = null;
    private static ?array $permissions = null;

    public const MAX_ATTEMPTS = 5;
    public const LOCK_MINUTES = 15;

    public static function hash(string $password): string
    {
        return password_hash($password, PASSWORD_ARGON2ID, [
            'memory_cost' => 65536,
            'time_cost' => 4,
            'threads' => 1,
        ]);
    }

    public static function passwordIsStrong(string $p): bool
    {
        return strlen($p) >= 10 && preg_match('/[A-Z]/', $p) && preg_match('/[a-z]/', $p) && preg_match('/\d/', $p);
    }

    /**
     * @return array{ok:bool, error?:string}
     */
    public static function attempt(string $email, string $password, string $ip): array
    {
        $email = mb_strtolower(trim($email));
        if (self::tooManyAttempts($email, $ip)) {
            return ['ok' => false, 'error' => 'Trop de tentatives. Réessayez dans ' . self::LOCK_MINUTES . ' minutes.'];
        }
        $user = Database::one('SELECT id, password_hash, status FROM users WHERE email = ?', [$email]);
        // Always verify a hash to keep timing constant when the account does not exist.
        static $dummy = null;
        $dummy ??= self::hash(bin2hex(random_bytes(8)));
        $hash = $user['password_hash'] ?? $dummy;
        $valid = password_verify($password, $hash);
        Database::insert('login_attempts', [
            'email' => $email,
            'ip_address' => $ip,
            'succeeded' => $valid && $user ? 1 : 0,
            'attempted_at' => now(),
        ]);
        if (!$user || !$valid) {
            return ['ok' => false, 'error' => 'Identifiants incorrects.'];
        }
        if ($user['status'] !== 'active') {
            return ['ok' => false, 'error' => 'Ce compte est suspendu. Contactez le secrétariat académique.'];
        }
        if (password_needs_rehash($user['password_hash'], PASSWORD_ARGON2ID, ['memory_cost' => 65536, 'time_cost' => 4, 'threads' => 1])) {
            Database::update('users', ['password_hash' => self::hash($password)], 'id = :id', ['id' => $user['id']]);
        }
        self::login((int) $user['id']);
        return ['ok' => true];
    }

    public static function tooManyAttempts(string $email, string $ip): bool
    {
        $since = gmdate('Y-m-d H:i:s', time() - self::LOCK_MINUTES * 60);
        $count = (int) Database::value(
            'SELECT COUNT(*) FROM login_attempts WHERE succeeded = 0 AND attempted_at > ? AND (email = ? OR ip_address = ?)',
            [$since, $email, $ip]
        );
        return $count >= self::MAX_ATTEMPTS;
    }

    public static function login(int $userId): void
    {
        Session::regenerate();
        Session::put('uid', $userId);
        Session::put('_fp', self::fingerprint());
        Database::update('users', ['last_login_at' => now()], 'id = :id', ['id' => $userId]);
        self::$user = null;
        self::$permissions = null;
        Audit::log('auth.login', 'user', $userId);
    }

    public static function logout(): void
    {
        if (self::check()) {
            Audit::log('auth.logout', 'user', self::id());
        }
        self::$user = null;
        self::$permissions = null;
        Session::destroy();
    }

    private static function fingerprint(): string
    {
        return hash('sha256', ($_SERVER['HTTP_USER_AGENT'] ?? 'cli'));
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function id(): ?int
    {
        return self::user()['id'] ?? null;
    }

    public static function user(): ?array
    {
        if (self::$user !== null) {
            return self::$user;
        }
        $uid = $_SESSION['uid'] ?? null;
        if (!$uid) {
            return null;
        }
        if (($_SESSION['_fp'] ?? '') !== self::fingerprint()) {
            Session::destroy();
            return null;
        }
        $u = Database::one(
            'SELECT u.id, u.email, u.first_name, u.last_name, u.phone, u.status, u.role_id, u.is_demo, r.slug AS role_slug, r.name AS role_name
             FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = ? AND u.status = "active"',
            [$uid]
        );
        self::$user = $u ?: null;
        return self::$user;
    }

    /** For CLI / tests. */
    public static function actAs(?int $userId): void
    {
        self::$user = null;
        self::$permissions = null;
        if ($userId === null) {
            unset($_SESSION['uid']);
            return;
        }
        $_SESSION['uid'] = $userId;
        $_SESSION['_fp'] = self::fingerprint();
    }

    public static function permissions(): array
    {
        if (self::$permissions !== null) {
            return self::$permissions;
        }
        $u = self::user();
        if (!$u) {
            return self::$permissions = [];
        }
        $rows = Database::all(
            'SELECT p.slug FROM permissions p JOIN role_permissions rp ON rp.permission_id = p.id WHERE rp.role_id = ?',
            [$u['role_id']]
        );
        return self::$permissions = array_column($rows, 'slug');
    }

    public static function can(string $permission): bool
    {
        $u = self::user();
        if (!$u) {
            return false;
        }
        if ($u['role_slug'] === 'super_admin') {
            return true;
        }
        return in_array($permission, self::permissions(), true);
    }

    public static function homePath(): string
    {
        $u = self::user();
        return $u && $u['role_slug'] !== 'student' ? '/admin' : '/espace';
    }
}
