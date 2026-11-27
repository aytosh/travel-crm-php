<?php

class Auth
{
    public static function attempt(string $login, string $password): ?string
    {
        $user = Database::fetch(
            'SELECT * FROM users WHERE login = ? LIMIT 1',
            [$login]
        );
        if (!$user) {
            return 'Неверный логин или пароль';
        }
        if (!(int) $user['active']) {
            return 'Аккаунт заблокирован';
        }
        if (!password_verify($password, $user['password_hash'])) {
            return 'Неверный логин или пароль';
        }
        $_SESSION['user_id'] = $user['id'];
        Database::exec(
            'INSERT INTO audit_logs (user_id, action, entity, entity_id) VALUES (?, ?, ?, ?)',
            [$user['id'], 'login', 'User', $user['id']]
        );
        return null;
    }

    public static function logout(): void
    {
        unset($_SESSION['user_id']);
    }

    public static function user(): ?array
    {
        if (empty($_SESSION['user_id'])) {
            return null;
        }
        static $cached = null;
        static $cachedId = null;
        if ($cached !== null && $cachedId === $_SESSION['user_id']) {
            return $cached;
        }
        $user = Database::fetch(
            'SELECT id, login, full_name, role, active FROM users WHERE id = ?',
            [$_SESSION['user_id']]
        );
        if (!$user || !(int) $user['active']) {
            self::logout();
            return null;
        }
        $cached = $user;
        $cachedId = $user['id'];
        return $user;
    }

    public static function requireUser(): array
    {
        $user = self::user();
        if (!$user) {
            redirect('/login');
        }
        return $user;
    }

    public static function requireOwner(): array
    {
        $user = self::requireUser();
        if ($user['role'] !== 'owner') {
            redirect('/');
        }
        return $user;
    }

    public static function isOwner(?array $user = null): bool
    {
        $user = $user ?? self::user();
        return ($user['role'] ?? '') === 'owner';
    }
}
