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

    /**
     * @return array{id: int, name: string, email: string}
     */
    public static function requireAdmin(): array
    {
        $user = self::user();
        if ($user === null) {
            Helpers::flash('error', 'Vui lòng đăng nhập để truy cập trang quản trị.');
            Helpers::redirect('/admin/login');
        }

        return $user;
    }

    /**
     * Verify email + password and return full admin auth row without finalizing session yet (for 2FA flow).
     *
     * @return array{id: int, name: string, email: string, totp_enabled: bool, totp_secret: string, totp_last_step: int|null, recovery_hashes: list<string>}|null
     */
    public static function verifyCredentials(string $email, string $password): ?array
    {
        TwoFactor::ensureSchema();
        $stmt = Database::pdo()->prepare('SELECT id, name, email, password_hash, totp_enabled, totp_secret, totp_last_step, totp_recovery_json FROM admins WHERE email = ? LIMIT 1');
        $stmt->execute([strtolower(trim($email))]);
        $row = $stmt->fetch();

        if (! $row || ! password_verify($password, (string) $row['password_hash'])) {
            return null;
        }

        $hashes = json_decode((string) ($row['totp_recovery_json'] ?? '[]'), true);
        if (! is_array($hashes)) {
            $hashes = [];
        }

        return [
            'id' => (int) $row['id'],
            'name' => (string) $row['name'],
            'email' => (string) $row['email'],
            'totp_enabled' => ! empty($row['totp_enabled']) && trim((string) ($row['totp_secret'] ?? '')) !== '',
            'totp_secret' => trim((string) ($row['totp_secret'] ?? '')),
            'totp_last_step' => $row['totp_last_step'] !== null ? (int) $row['totp_last_step'] : null,
            'recovery_hashes' => array_values(array_filter($hashes, 'is_string')),
        ];
    }

    public static function completeLogin(int $adminId): void
    {
        unset($_SESSION['admin_2fa_pending'], $_SESSION['_pending_totp_secret']);
        session_regenerate_id(true);
        $_SESSION['admin_id'] = $adminId;
    }

    public static function attempt(string $email, string $password): bool
    {
        $row = self::verifyCredentials($email, $password);
        if ($row === null) {
            return false;
        }
        self::completeLogin($row['id']);

        return true;
    }

    public static function verifyPasswordById(int $adminId, string $password): bool
    {
        $stmt = Database::pdo()->prepare('SELECT password_hash FROM admins WHERE id = ? LIMIT 1');
        $stmt->execute([$adminId]);
        $hash = (string) ($stmt->fetchColumn() ?: '');

        return $hash !== '' && password_verify($password, $hash);
    }

    /**
     * @return array{enabled: bool, secret: string, last_step: int|null, recovery_count: int, recovery_hashes: list<string>}
     */
    public static function twoFactorState(int $adminId): array
    {
        TwoFactor::ensureSchema();
        $stmt = Database::pdo()->prepare('SELECT totp_enabled, totp_secret, totp_last_step, totp_recovery_json FROM admins WHERE id = ? LIMIT 1');
        $stmt->execute([$adminId]);
        $row = $stmt->fetch() ?: [];
        $hashes = json_decode((string) ($row['totp_recovery_json'] ?? '[]'), true);
        if (! is_array($hashes)) {
            $hashes = [];
        }
        $cleanHashes = array_values(array_filter($hashes, 'is_string'));
        $secret = trim((string) ($row['totp_secret'] ?? ''));

        return [
            'enabled' => ! empty($row['totp_enabled']) && $secret !== '',
            'secret' => $secret,
            'last_step' => isset($row['totp_last_step']) && $row['totp_last_step'] !== null ? (int) $row['totp_last_step'] : null,
            'recovery_count' => count($cleanHashes),
            'recovery_hashes' => $cleanHashes,
        ];
    }

    /**
     * @param  list<string>  $recoveryHashes
     */
    public static function enableTwoFactor(int $adminId, string $secret, array $recoveryHashes, int $usedStep): void
    {
        TwoFactor::ensureSchema();
        Database::ensureConnected()->prepare('
            UPDATE admins
            SET totp_secret = ?, totp_enabled = 1, totp_recovery_json = ?, totp_last_step = ?, updated_at = ?
            WHERE id = ?
        ')->execute([
            strtoupper(trim($secret)),
            json_encode(array_values($recoveryHashes)),
            $usedStep,
            date('Y-m-d H:i:s'),
            $adminId,
        ]);
    }

    public static function updateTotpLastStep(int $adminId, int $step): void
    {
        TwoFactor::ensureSchema();
        Database::ensureConnected()->prepare('UPDATE admins SET totp_last_step = ?, updated_at = ? WHERE id = ?')
            ->execute([$step, date('Y-m-d H:i:s'), $adminId]);
    }

    /**
     * @param  list<string>  $remainingHashes
     */
    public static function updateRecoveryHashes(int $adminId, array $remainingHashes): void
    {
        TwoFactor::ensureSchema();
        Database::ensureConnected()->prepare('UPDATE admins SET totp_recovery_json = ?, updated_at = ? WHERE id = ?')
            ->execute([json_encode(array_values($remainingHashes)), date('Y-m-d H:i:s'), $adminId]);
    }

    public static function disableTwoFactor(int $adminId): void
    {
        TwoFactor::ensureSchema();
        Database::ensureConnected()->prepare('
            UPDATE admins
            SET totp_secret = NULL, totp_enabled = 0, totp_recovery_json = NULL, totp_last_step = NULL, updated_at = ?
            WHERE id = ?
        ')->execute([date('Y-m-d H:i:s'), $adminId]);
    }

    public static function logout(): void
    {
        unset($_SESSION['admin_id'], $_SESSION['admin_2fa_pending'], $_SESSION['_pending_totp_secret']);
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
