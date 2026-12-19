<?php

declare(strict_types=1);

namespace SyncViet;

final class Industries
{
    private static bool $schemaEnsured = false;

    /** @var list<array<string, mixed>>|null */
    private static ?array $cache = null;

    public static function resetCache(): void
    {
        self::$cache = null;
    }

    public static function resetSchemaFlag(): void
    {
        self::$schemaEnsured = false;
        self::$cache = null;
    }

    /**
     * Default industry seed list derived from the 30 SyncViet showcase niches (SV001 – SV030).
     *
     * @return list<array{slug: string, name: string, sort_order: int}>
     */
    public static function defaultSeeds(): array
    {
        return [
            ['slug' => 'spa-tham-my', 'name' => 'Spa, Thẩm mỹ & Mỹ phẩm', 'sort_order' => 1],
            ['slug' => 'nha-khoa-y-te', 'name' => 'Nha khoa & Phòng khám', 'sort_order' => 2],
            ['slug' => 'bat-dong-san', 'name' => 'Bất động sản', 'sort_order' => 3],
            ['slug' => 'noi-that-xay-dung', 'name' => 'Nội thất & Xây dựng', 'sort_order' => 4],
            ['slug' => 'giao-duc-du-hoc', 'name' => 'Giáo dục & Du học', 'sort_order' => 5],
            ['slug' => 'nha-hang-am-thuc', 'name' => 'Nhà hàng, Ẩm thực & Nông sản', 'sort_order' => 6],
            ['slug' => 'cong-nghe-ai-agency', 'name' => 'Công nghệ, AI & Agency', 'sort_order' => 7],
            ['slug' => 'dien-lanh-ve-sinh', 'name' => 'Điện lạnh & Vệ sinh', 'sort_order' => 8],
            ['slug' => 'du-lich-nghi-duong', 'name' => 'Du lịch & Nghỉ dưỡng', 'sort_order' => 9],
            ['slug' => 'o-to-thue-xe', 'name' => 'Ô tô & Thuê xe', 'sort_order' => 10],
            ['slug' => 'thoi-trang-trang-suc', 'name' => 'Thời trang & Trang sức', 'sort_order' => 11],
            ['slug' => 'gym-the-hinh', 'name' => 'Gym & Thể hình', 'sort_order' => 12],
            ['slug' => 'cuoi-hoi-su-kien', 'name' => 'Cưới hỏi & Sự kiện', 'sort_order' => 13],
            ['slug' => 'van-chuyen-logistics', 'name' => 'Vận chuyển & Logistics', 'sort_order' => 14],
            ['slug' => 'thu-cung', 'name' => 'Thú cưng & Pet Spa', 'sort_order' => 15],
            ['slug' => 'nha-thong-minh-dien-mat-troi', 'name' => 'Nhà thông minh & Điện mặt trời', 'sort_order' => 16],
            ['slug' => 'phap-ly-tai-chinh', 'name' => 'Pháp lý, Kế toán & Bảo hiểm', 'sort_order' => 17],
        ];
    }

    /**
     * Idempotently ensure the `industries` table and `demos.industry_slug` column exist,
     * seeding the initial 17 industries once on first run.
     */
    public static function ensureSchema(bool $force = false): void
    {
        if (self::$schemaEnsured && ! $force) {
            return;
        }

        $flagPath = Performance::cacheDir().'/industries_schema_v1.flag';
        if (! $force && is_file($flagPath)) {
            self::$schemaEnsured = true;

            return;
        }

        $pdo = Database::ensureConnected();
        $isSqlite = Database::driver() === 'sqlite';
        $idCol = $isSqlite
            ? 'INTEGER PRIMARY KEY AUTOINCREMENT'
            : 'BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY';
        $engine = $isSqlite ? '' : ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS industries (
                id {$idCol},
                name VARCHAR(120) NOT NULL,
                slug VARCHAR(120) NOT NULL UNIQUE,
                sort_order INT NOT NULL DEFAULT 0,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL
            ){$engine}
        ");

        // Ensure demos.industry_slug column exists (defaults to NULL = chưa chọn ngành nghề)
        $hasCol = false;
        if ($isSqlite) {
            $cols = $pdo->query('PRAGMA table_info(demos)')->fetchAll();
            foreach ($cols as $col) {
                if (($col['name'] ?? '') === 'industry_slug') {
                    $hasCol = true;
                    break;
                }
            }
        } else {
            $stmt = $pdo->query("SHOW COLUMNS FROM demos LIKE 'industry_slug'");
            $hasCol = $stmt !== false && $stmt->fetch() !== false;
        }

        if (! $hasCol) {
            $pdo->exec('ALTER TABLE demos ADD COLUMN industry_slug VARCHAR(120) NULL DEFAULT NULL');
        }

        // Seed default industries once if table is empty and not previously seeded
        $seededFlag = Settings::get('industries_seeded', '');
        if ($seededFlag !== '1') {
            $count = (int) $pdo->query('SELECT COUNT(*) FROM industries')->fetchColumn();
            if ($count === 0) {
                $now = date('Y-m-d H:i:s');
                $ins = $pdo->prepare(
                    $isSqlite
                        ? 'INSERT OR IGNORE INTO industries (name, slug, sort_order, is_active, created_at, updated_at) VALUES (?, ?, ?, 1, ?, ?)'
                        : 'INSERT IGNORE INTO industries (name, slug, sort_order, is_active, created_at, updated_at) VALUES (?, ?, ?, 1, ?, ?)'
                );
                foreach (self::defaultSeeds() as $seed) {
                    $ins->execute([$seed['name'], $seed['slug'], $seed['sort_order'], $now, $now]);
                }
            }
            Settings::setMany(['industries_seeded' => '1']);
        }

        @file_put_contents($flagPath, date('c'), LOCK_EX);
        self::$schemaEnsured = true;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function all(bool $onlyActive = false): array
    {
        self::ensureSchema();
        if (self::$cache === null) {
            self::$cache = Performance::remember('industries_all', 600, static function (): array {
                $pdo = Database::pdo();

                return $pdo->query('SELECT * FROM industries ORDER BY sort_order ASC, name ASC, id ASC')->fetchAll();
            });
        }
        if (! $onlyActive) {
            return self::$cache;
        }

        return array_values(array_filter(self::$cache, static fn (array $r): bool => ! empty($r['is_active'])));
    }

    /**
     * @return array<string, string> slug => name
     */
    public static function map(bool $onlyActive = false): array
    {
        $out = [];
        foreach (self::all($onlyActive) as $row) {
            $slug = (string) ($row['slug'] ?? '');
            if ($slug !== '') {
                $out[$slug] = (string) ($row['name'] ?? $slug);
            }
        }

        return $out;
    }

    public static function label(?string $slug): string
    {
        $clean = trim((string) ($slug ?? ''));
        if ($clean === '') {
            return '';
        }
        $map = self::map(false);

        return $map[$clean] ?? '';
    }

    public static function exists(?string $slug): bool
    {
        $clean = trim((string) ($slug ?? ''));
        if ($clean === '') {
            return false;
        }

        return array_key_exists($clean, self::map(false));
    }
}
