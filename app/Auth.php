<?php

declare(strict_types=1);

namespace SyncViet;

final class Auth
{
    public static function check(): bool
    {
        return isset($_SESSION['admin_id']) && is_int($_SESSION['admin_id']) && $_SESSION['admin_id'] > 0;
    }

    /**
     * @return array{id: int, name: string, email: string}|null
     */
    public static function user(): ?array
    {
        if (! self::check()) {
            return null;
        }

        $stmt = Database::pdo()->prepare('SELECT id, name, email FROM admins WHERE id = ? LIMIT 1');
        $stmt->execute([(int) $_SESSION['admin_id']]);
        $row = $stmt->fetch();

        if (! $row) {
            self::logout();

            return null;
        }

        return [
            'id' => (int) $row['id'],
            'name' => (string) $row['name'],
            'email' => (string) $row['email'],
        ];
    }

    public static function requireAdmin(): array
    {
        $user = self::user();
        if ($user === null) {
            Helpers::flash('error', 'Vui lòng đăng nhập để truy cập trang quản trị.');
            Helpers::redirect('/admin/login');
        }

        return $user;
    }

    public static function attempt(string $email, string $password): bool
    {
        $stmt = Database::pdo()->prepare('SELECT id, name, email, password_hash FROM admins WHERE email = ? LIMIT 1');
        $stmt->execute([strtolower(trim($email))]);
        $row = $stmt->fetch();

        if (! $row || ! password_verify($password, (string) $row['password_hash'])) {
            return false;
        }

        session_regenerate_id(true);
        $_SESSION['admin_id'] = (int) $row['id'];

        return true;
    }

    public static function logout(): void
    {
        unset($_SESSION['admin_id']);
        session_regenerate_id(true);
    }

    public static function updatePassword(int $adminId, string $newPassword): void
    {
        $algo = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT;
        $hash = password_hash($newPassword, $algo);
        Database::pdo()
            ->prepare('UPDATE admins SET password_hash = ?, updated_at = ? WHERE id = ?')
            ->execute([$hash, date('Y-m-d H:i:s'), $adminId]);
    }
}
