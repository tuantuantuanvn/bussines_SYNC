<?php

declare(strict_types=1);

namespace SyncViet;

final class TwoFactor
{
    private static bool $schemaEnsured = false;

    private const BASE32_ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    private const RECOVERY_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public static function resetSchemaFlag(): void
    {
        self::$schemaEnsured = false;
    }

    /**
     * Idempotently ensure 2FA columns exist on `admins` (called ONLY on admin/login flows, never on public pages).
     */
    public static function ensureSchema(): void
    {
        if (self::$schemaEnsured) {
            return;
        }

        $pdo = Database::ensureConnected();
        $isSqlite = Database::driver() === 'sqlite';

        $existing = [];
        if ($isSqlite) {
            foreach ($pdo->query('PRAGMA table_info(admins)')->fetchAll() as $col) {
                $existing[(string) ($col['name'] ?? '')] = true;
            }
        } else {
            $stmt = $pdo->query('SHOW COLUMNS FROM admins');
            if ($stmt !== false) {
                foreach ($stmt->fetchAll() as $col) {
                    $existing[(string) ($col['Field'] ?? '')] = true;
                }
            }
        }

        $additions = [
            'totp_secret' => 'ALTER TABLE admins ADD COLUMN totp_secret VARCHAR(128) NULL DEFAULT NULL',
            'totp_enabled' => 'ALTER TABLE admins ADD COLUMN totp_enabled TINYINT(1) NOT NULL DEFAULT 0',
            'totp_recovery_json' => 'ALTER TABLE admins ADD COLUMN totp_recovery_json TEXT NULL',
            'totp_last_step' => 'ALTER TABLE admins ADD COLUMN totp_last_step BIGINT NULL DEFAULT NULL',
        ];

        foreach ($additions as $colName => $sql) {
            if (! isset($existing[$colName])) {
                $pdo->exec($sql);
            }
        }

        self::$schemaEnsured = true;
    }

    /**
     * Generate a cryptographically secure 160-bit Base32 TOTP secret (32 Base32 chars).
     */
    public static function generateSecret(int $numBytes = 20): string
    {
        return self::base32Encode(random_bytes($numBytes));
    }

    public static function formatSecretForHuman(string $secret): string
    {
        $clean = strtoupper(preg_replace('/[^A-Z2-7]/', '', $secret) ?? '');

        return trim(chunk_split($clean, 4, ' '));
    }

    public static function otpAuthUri(string $issuer, string $accountEmail, string $secret): string
    {
        $cleanIssuer = preg_replace('/[:\r\n]/', '', trim($issuer)) ?: 'SyncViet';
        $cleanAccount = trim($accountEmail);
        $label = rawurlencode($cleanIssuer).':'.rawurlencode($cleanAccount);

        return sprintf(
            'otpauth://totp/%s?secret=%s&issuer=%s&algorithm=SHA1&digits=6&period=30',
            $label,
            rawurlencode(strtoupper(trim($secret))),
            rawurlencode($cleanIssuer)
        );
    }

    /**
     * Compute a 6-digit RFC 6238 TOTP code for a given 30-second time step.
     */
    public static function codeAtStep(string $base32Secret, int $timeStep): string
    {
        $key = self::base32Decode($base32Secret);
        if ($key === '') {
            return '';
        }

        $high = ($timeStep >> 32) & 0xFFFFFFFF;
        $low = $timeStep & 0xFFFFFFFF;
        $counter = pack('NN', $high, $low);
        $hmac = hash_hmac('sha1', $counter, $key, true);
        $offset = ord($hmac[19]) & 0x0F;
        $binary = (
            ((ord($hmac[$offset]) & 0x7F) << 24) |
            ((ord($hmac[$offset + 1]) & 0xFF) << 16) |
            ((ord($hmac[$offset + 2]) & 0xFF) << 8) |
            (ord($hmac[$offset + 3]) & 0xFF)
        );

        return str_pad((string) ($binary % 1000000), 6, '0', STR_PAD_LEFT);
    }

    /**
     * Verify a 6-digit TOTP code with ±1 window (90s clock tolerance) and anti-replay protection.
     * Returns the matched time step on success, or null on failure.
     */
    public static function verifyCode(string $base32Secret, string $inputCode, ?int $lastUsedStep = null, int $window = 1, ?int $nowTs = null): ?int
    {
        $digits = preg_replace('/\D/', '', trim($inputCode)) ?? '';
        if (strlen($digits) !== 6) {
            return null;
        }

        $currentStep = intdiv($nowTs ?? time(), 30);
        for ($delta = -$window; $delta <= $window; $delta++) {
            $step = $currentStep + $delta;
            if ($lastUsedStep !== null && $step <= $lastUsedStep) {
                continue;
            }
            $expected = self::codeAtStep($base32Secret, $step);
            if ($expected !== '' && hash_equals($expected, $digits)) {
                return $step;
            }
        }

        return null;
    }

    /**
     * Generate one-time recovery codes (returned in plaintext once + hashed for DB storage).
     *
     * @return array{plain: list<string>, hashes: list<string>}
     */
    public static function generateRecoveryCodes(int $count = 8): array
    {
        $alpha = self::RECOVERY_ALPHABET;
        $alphaLen = strlen($alpha);
        $plain = [];
        $hashes = [];

        for ($i = 0; $i < $count; $i++) {
            $raw = '';
            for ($j = 0; $j < 8; $j++) {
                $raw .= $alpha[random_int(0, $alphaLen - 1)];
            }
            $formatted = substr($raw, 0, 4).'-'.substr($raw, 4, 4);
            $plain[] = $formatted;
            $hashes[] = password_hash($raw, PASSWORD_BCRYPT);
        }

        return ['plain' => $plain, 'hashes' => $hashes];
    }

    /**
     * Verify a recovery code against stored hashes. Returns the remaining hashes array if matched, or null.
     *
     * @param  list<string>  $storedHashes
     * @return list<string>|null
     */
    public static function consumeRecoveryCode(array $storedHashes, string $input): ?array
    {
        $normalized = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', trim($input)) ?? '');
        if (strlen($normalized) !== 8) {
            return null;
        }

        foreach ($storedHashes as $idx => $hash) {
            if (is_string($hash) && $hash !== '' && password_verify($normalized, $hash)) {
                unset($storedHashes[$idx]);

                return array_values($storedHashes);
            }
        }

        return null;
    }

    public static function base32Encode(string $binary): string
    {
        if ($binary === '') {
            return '';
        }
        $bits = '';
        $len = strlen($binary);
        for ($i = 0; $i < $len; $i++) {
            $bits .= str_pad(decbin(ord($binary[$i])), 8, '0', STR_PAD_LEFT);
        }

        $out = '';
        foreach (str_split($bits, 5) as $chunk) {
            $chunk = str_pad($chunk, 5, '0', STR_PAD_RIGHT);
            $out .= self::BASE32_ALPHABET[bindec($chunk)];
        }

        return $out;
    }

    public static function base32Decode(string $base32): string
    {
        $clean = strtoupper(preg_replace('/[^A-Z2-7]/', '', $base32) ?? '');
        if ($clean === '') {
            return '';
        }

        $bits = '';
        $len = strlen($clean);
        for ($i = 0; $i < $len; $i++) {
            $pos = strpos(self::BASE32_ALPHABET, $clean[$i]);
            if ($pos === false) {
                return '';
            }
            $bits .= str_pad(decbin($pos), 5, '0', STR_PAD_LEFT);
        }

        $out = '';
        foreach (str_split($bits, 8) as $byte) {
            if (strlen($byte) === 8) {
                $out .= chr(bindec($byte));
            }
        }

        return $out;
    }
}
