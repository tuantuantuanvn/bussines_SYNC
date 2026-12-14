<?php

declare(strict_types=1);

namespace SyncViet;

final class Settings
{
    /** @var array<string, string>|null */
    private static ?array $cache = null;

    /**
     * @return array<string, string>
     */
    public static function all(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }

        $rows = Database::pdo()->query('SELECT `key`, `value` FROM settings')->fetchAll();
        $map = [];
        foreach ($rows as $row) {
            $map[(string) $row['key']] = (string) ($row['value'] ?? '');
        }
        self::$cache = $map;

        return $map;
    }

    public static function get(string $key, string $default = ''): string
    {
        $all = self::all();

        return $all[$key] ?? $default;
    }

    /**
     * @param  array<string, string>  $pairs
     */
    public static function setMany(array $pairs): void
    {
        $pdo = Database::pdo();
        $now = date('Y-m-d H:i:s');
        $sql = Database::driver() === 'sqlite'
            ? 'INSERT OR REPLACE INTO settings (`key`, `value`, updated_at) VALUES (?, ?, ?)'
            : 'INSERT INTO settings (`key`, `value`, updated_at) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`), updated_at = VALUES(updated_at)';

        $stmt = $pdo->prepare($sql);
        foreach ($pairs as $k => $v) {
            $stmt->execute([$k, $v, $now]);
        }

        self::$cache = null;
    }
}
