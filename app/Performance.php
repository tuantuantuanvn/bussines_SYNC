<?php

declare(strict_types=1);

namespace SyncViet;

final class Performance
{
    private static bool $schemaCheckedInRequest = false;

    private const SCHEMA_FLAG = 'schema_opt_v3.flag';

    private const VIEW_FLUSH_INTERVAL = 60;

    public static function cacheDir(): string
    {
        $dir = SYNCVIET_ROOT.'/storage/cache';
        if (! is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        return $dir;
    }

    public static function resetFlags(): void
    {
        self::$schemaCheckedInRequest = false;
    }

    /**
     * One-time idempotent performance schema migration:
     * - Ensures Industries schema once (so public pages never run DDL)
     * - Adds indexed `demos.price_amount` numeric column and backfills from `price_label`
     * - Creates composite SQL indexes on `demos`, `posts`, `leads` for 1,000+ template scale
     *
     * Fast-paths in < 0.05ms with ZERO DB queries once the filesystem flag is written.
     */
    public static function ensureOptimizedSchema(bool $force = false): void
    {
        if (self::$schemaCheckedInRequest && ! $force) {
            return;
        }

        $flagPath = self::cacheDir().'/'.self::SCHEMA_FLAG;
        if (! $force && is_file($flagPath)) {
            self::$schemaCheckedInRequest = true;

            return;
        }

        Industries::ensureSchema();
        $pdo = Database::ensureConnected();
        $isSqlite = Database::driver() === 'sqlite';

        // 1. Add demos.price_amount column for pure-SQL price filtering & sorting
        $hasPriceAmt = false;
        if ($isSqlite) {
            foreach ($pdo->query('PRAGMA table_info(demos)')->fetchAll() as $col) {
                if (($col['name'] ?? '') === 'price_amount') {
                    $hasPriceAmt = true;
                    break;
                }
            }
        } else {
            $stmt = $pdo->query("SHOW COLUMNS FROM demos LIKE 'price_amount'");
            $hasPriceAmt = $stmt !== false && $stmt->fetch() !== false;
        }

        if (! $hasPriceAmt) {
            $pdo->exec('ALTER TABLE demos ADD COLUMN price_amount BIGINT NULL DEFAULT NULL');
        }

        // Backfill price_amount for existing rows that have a numeric price_label
        $rows = $pdo->query("SELECT id, price_label FROM demos WHERE price_amount IS NULL AND price_label IS NOT NULL AND price_label != ''")->fetchAll();
        if ($rows !== []) {
            $upd = $pdo->prepare('UPDATE demos SET price_amount = ? WHERE id = ?');
            foreach ($rows as $r) {
                $amt = Helpers::extractPriceAmount((string) ($r['price_label'] ?? ''));
                if ($amt !== null) {
                    $upd->execute([$amt, (int) $r['id']]);
                }
            }
        }

        // 2. Create composite SQL indexes idempotently
        $indexes = [
            ['demos', 'idx_demos_pub_sort', 'is_published, is_featured, sort_order, id'],
            ['demos', 'idx_demos_pub_cat', 'is_published, category'],
            ['demos', 'idx_demos_pub_ind', 'is_published, industry_slug'],
            ['demos', 'idx_demos_pub_price', 'is_published, price_amount'],
            ['posts', 'idx_posts_pub_date', 'is_published, published_at, id'],
            ['posts', 'idx_posts_pub_cat', 'is_published, category'],
            ['posts', 'idx_posts_sched', 'is_published, scheduled_at'],
            ['leads', 'idx_leads_status', 'status, id'],
        ];

        foreach ($indexes as [$table, $idxName, $cols]) {
            try {
                if ($isSqlite) {
                    $pdo->exec("CREATE INDEX IF NOT EXISTS {$idxName} ON {$table} ({$cols})");
                } else {
                    $chk = $pdo->prepare("SHOW INDEX FROM {$table} WHERE Key_name = ?");
                    $chk->execute([$idxName]);
                    if ($chk->fetch() === false) {
                        $pdo->exec("CREATE INDEX {$idxName} ON {$table} ({$cols})");
                    }
                }
            } catch (\Throwable) {
                // Non-fatal: never break site rendering if shared DB lacks index permission
            }
        }

        @file_put_contents($flagPath, date('c'), LOCK_EX);
        self::$schemaCheckedInRequest = true;
    }

    /**
     * Lightweight JSON file cache for read-heavy aggregates (category counts, industry counts, sitemap).
     *
     * @template T
     * @param  callable(): T  $resolver
     * @return T
     */
    public static function remember(string $key, int $ttlSeconds, callable $resolver): mixed
    {
        $safeKey = preg_replace('/[^a-zA-Z0-9_-]/', '_', $key) ?: 'cache';
        $path = self::cacheDir().'/cache_'.$safeKey.'.json';

        if (is_file($path)) {
            $mtime = @filemtime($path);
            if ($mtime !== false && (time() - $mtime) < $ttlSeconds) {
                $raw = @file_get_contents($path);
                if (is_string($raw) && $raw !== '') {
                    $decoded = json_decode($raw, true);
                    if (is_array($decoded) && array_key_exists('v', $decoded)) {
                        return $decoded['v'];
                    }
                }
            }
        }

        $value = $resolver();
        $payload = json_encode(['v' => $value], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if (is_string($payload)) {
            $tmp = $path.'.'.bin2hex(random_bytes(4)).'.tmp';
            if (@file_put_contents($tmp, $payload, LOCK_EX) !== false) {
                @rename($tmp, $path);
            }
        }

        return $value;
    }

    /**
     * Purge all cached JSON aggregates & notify LiteSpeed Web Server to purge cached public pages.
     */
    public static function flushPublicCache(): void
    {
        foreach (glob(self::cacheDir().'/cache_*.json') ?: [] as $file) {
            @unlink($file);
        }
        Industries::resetCache();
        if (PHP_SAPI !== 'cli' && ! headers_sent()) {
            header('X-LiteSpeed-Purge: *');
        }
    }

    /**
     * Emit LiteSpeed full-page cache headers for anonymous read-only public requests,
     * while strictly bypassing cache for logged-in admins or visitors with an active session cookie.
     */
    public static function emitPublicCacheHeaders(int $maxAgeSeconds = 180): void
    {
        if (PHP_SAPI === 'cli' || headers_sent()) {
            return;
        }
        $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        $hasSession = session_status() === PHP_SESSION_ACTIVE || ! empty($_COOKIE['syncviet_agency_sid']);

        if ($method === 'GET' && ! $hasSession && $maxAgeSeconds > 0) {
            header('X-LiteSpeed-Cache-Control: public, max-age='.$maxAgeSeconds);
            header('Cache-Control: public, max-age=30, s-maxage='.$maxAgeSeconds);
        } else {
            header('X-LiteSpeed-Cache-Control: no-cache');
            header('Cache-Control: no-store, private');
        }
    }

    /**
     * Lock-free file-buffered view counter (avoids InnoDB Row Lock contention under traffic bursts).
     */
    public static function recordView(string $entity, int $id): void
    {
        if ($id <= 0 || ! in_array($entity, ['demo', 'post'], true)) {
            return;
        }

        $prefix = $entity === 'demo' ? 'd' : 'p';
        $bufPath = self::cacheDir().'/views_buffer.log';
        @file_put_contents($bufPath, $prefix.':'.$id."\n", FILE_APPEND | LOCK_EX);

        $flushFlag = self::cacheDir().'/views_last_flush.flag';
        $lastFlush = is_file($flushFlag) ? (int) @filemtime($flushFlag) : 0;
        $bufSize = is_file($bufPath) ? (int) @filesize($bufPath) : 0;

        if ((time() - $lastFlush) >= self::VIEW_FLUSH_INTERVAL || $bufSize >= 4096) {
            self::flushBufferedViews();
        }
    }

    /**
     * Batch-flush buffered view increments to MySQL/SQLite atomically.
     *
     * @return array{demos: int, posts: int}
     */
    public static function flushBufferedViews(): array
    {
        $dir = self::cacheDir();
        $bufPath = $dir.'/views_buffer.log';
        $flushFlag = $dir.'/views_last_flush.flag';
        @file_put_contents($flushFlag, (string) time(), LOCK_EX);

        if (! is_file($bufPath) || (int) @filesize($bufPath) === 0) {
            return ['demos' => 0, 'posts' => 0];
        }

        $tmpPath = $dir.'/views_flush_'.bin2hex(random_bytes(4)).'.tmp';
        if (! @rename($bufPath, $tmpPath)) {
            return ['demos' => 0, 'posts' => 0];
        }

        $demoCounts = [];
        $postCounts = [];
        $lines = @file($tmpPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
        @unlink($tmpPath);

        foreach ($lines as $line) {
            if (preg_match('/^([dp]):(\d+)$/', trim($line), $m)) {
                $id = (int) $m[2];
                if ($m[1] === 'd') {
                    $demoCounts[$id] = ($demoCounts[$id] ?? 0) + 1;
                } else {
                    $postCounts[$id] = ($postCounts[$id] ?? 0) + 1;
                }
            }
        }

        if ($demoCounts === [] && $postCounts === []) {
            return ['demos' => 0, 'posts' => 0];
        }

        $pdo = Database::ensureConnected();
        $startedTx = false;
        try {
            if (! $pdo->inTransaction()) {
                $pdo->beginTransaction();
                $startedTx = true;
            }
            if ($demoCounts !== []) {
                $stmtD = $pdo->prepare('UPDATE demos SET views_count = views_count + ? WHERE id = ?');
                foreach ($demoCounts as $id => $inc) {
                    $stmtD->execute([$inc, $id]);
                }
            }
            if ($postCounts !== []) {
                $stmtP = $pdo->prepare('UPDATE posts SET views_count = views_count + ? WHERE id = ?');
                foreach ($postCounts as $id => $inc) {
                    $stmtP->execute([$inc, $id]);
                }
            }
            if ($startedTx) {
                $pdo->commit();
            }
        } catch (\Throwable) {
            if ($startedTx && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
        }

        return [
            'demos' => array_sum($demoCounts),
            'posts' => array_sum($postCounts),
        ];
    }

    /**
     * Build a compact windowed pagination sequence (e.g. [1, '...', 4, 5, 6, '...', 84])
     * so pagination stays crisp on mobile even with 1,000+ templates.
     *
     * @return list<int|string>
     */
    public static function paginationWindow(int $currentPage, int $lastPage, int $neighbors = 2): array
    {
        if ($lastPage <= 1) {
            return [1];
        }
        if ($lastPage <= 7) {
            return range(1, $lastPage);
        }

        $pages = [1];
        $start = max(2, $currentPage - $neighbors);
        $end = min($lastPage - 1, $currentPage + $neighbors);

        if ($start > 2) {
            $pages[] = '...';
        }
        for ($i = $start; $i <= $end; $i++) {
            $pages[] = $i;
        }
        if ($end < $lastPage - 1) {
            $pages[] = '...';
        }
        $pages[] = $lastPage;

        return $pages;
    }
}
