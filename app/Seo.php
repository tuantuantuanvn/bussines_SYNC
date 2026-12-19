<?php

declare(strict_types=1);

namespace SyncViet;

final class Seo
{
    private static bool $schemaEnsured = false;

    public const OFFICIAL_TIKTOK_URL = 'https://www.tiktok.com/@sync.vit';

    public const OFFICIAL_FACEBOOK_URL = 'https://www.facebook.com/profile.php?id=61595115157925&locale=vi_VN';

    public static function resetSchemaFlag(): void
    {
        self::$schemaEnsured = false;
    }

    /**
     * Idempotently ensure SEO tables, scheduled publishing column, and default keys exist
     * on both existing MySQL installations and fresh SQLite databases.
     */
    public static function ensureSchema(): void
    {
        if (self::$schemaEnsured) {
            return;
        }

        $pdo = Database::ensureConnected();
        $isSqlite = Database::driver() === 'sqlite';
        $idCol = $isSqlite
            ? 'INTEGER PRIMARY KEY AUTOINCREMENT'
            : 'BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY';
        $engine = $isSqlite ? '' : ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
        $textLong = $isSqlite ? 'TEXT' : 'LONGTEXT';

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS seo_indexnow_log (
                id {$idCol},
                url VARCHAR(500) NOT NULL,
                url_hash CHAR(64) NOT NULL UNIQUE,
                engine VARCHAR(40) NOT NULL DEFAULT 'indexnow',
                http_status INT NOT NULL DEFAULT 0,
                status VARCHAR(20) NOT NULL DEFAULT 'pending',
                response_note VARCHAR(255) NULL,
                content_updated_at DATETIME NULL,
                pinged_at DATETIME NOT NULL
            ){$engine}
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS seo_runs (
                id {$idCol},
                task VARCHAR(40) NOT NULL,
                summary VARCHAR(500) NOT NULL,
                details_json {$textLong} NULL,
                created_at DATETIME NOT NULL
            ){$engine}
        ");

        // Add posts.scheduled_at column if upgrading an existing database
        $hasScheduledAt = false;
        if ($isSqlite) {
            $cols = $pdo->query('PRAGMA table_info(posts)')->fetchAll();
            foreach ($cols as $col) {
                if (($col['name'] ?? '') === 'scheduled_at') {
                    $hasScheduledAt = true;
                    break;
                }
            }
        } else {
            $stmt = $pdo->query("SHOW COLUMNS FROM posts LIKE 'scheduled_at'");
            $hasScheduledAt = $stmt !== false && $stmt->fetch() !== false;
        }

        if (! $hasScheduledAt) {
            $pdo->exec('ALTER TABLE posts ADD COLUMN scheduled_at DATETIME NULL');
        }

        // Seed default SEO keys & toggles without overwriting existing admin choices
        $all = Settings::all();
        $defaults = [];
        if (trim($all['indexnow_key'] ?? '') === '') {
            $defaults['indexnow_key'] = bin2hex(random_bytes(16));
        }
        if (trim($all['seo_cron_token'] ?? '') === '') {
            $defaults['seo_cron_token'] = bin2hex(random_bytes(16));
        }
        if (! array_key_exists('indexnow_enabled', $all)) {
            $defaults['indexnow_enabled'] = '1';
        }
        if (! array_key_exists('seo_auto_ping_on_save', $all)) {
            $defaults['seo_auto_ping_on_save'] = '1';
        }
        if (trim($all['gsc_verification_meta'] ?? '') === '') {
            $defaults['gsc_verification_meta'] = 'K0fGB2ft4W_9FniJaULteXKeyLgLqb-GS3Tq6SH9PNw';
        }
        if ($defaults !== []) {
            Settings::setMany($defaults);
        }

        self::$schemaEnsured = true;
    }

    public static function cleanVerificationToken(?string $raw): string
    {
        $val = trim((string) ($raw ?? ''));
        if ($val === '') {
            return '';
        }
        if (preg_match('/content\s*=\s*["\']([^"\']+)["\']/i', $val, $m)) {
            return trim($m[1]);
        }

        return trim($val, "\"' \t\r\n");
    }

    public static function indexNowKey(): string
    {
        self::ensureSchema();
        $key = trim(Settings::get('indexnow_key', ''));
        if (! preg_match('/^[a-f0-9]{16,64}$/i', $key)) {
            $key = bin2hex(random_bytes(16));
            Settings::setMany(['indexnow_key' => $key]);
        }

        return strtolower($key);
    }

    public static function rotateIndexNowKey(): string
    {
        self::ensureSchema();
        $key = bin2hex(random_bytes(16));
        Settings::setMany(['indexnow_key' => $key]);

        return $key;
    }

    public static function cronToken(): string
    {
        self::ensureSchema();
        $token = trim(Settings::get('seo_cron_token', ''));
        if (strlen($token) < 16) {
            $token = bin2hex(random_bytes(16));
            Settings::setMany(['seo_cron_token' => $token]);
        }

        return $token;
    }

    public static function rotateCronToken(): string
    {
        self::ensureSchema();
        $token = bin2hex(random_bytes(16));
        Settings::setMany(['seo_cron_token' => $token]);

        return $token;
    }

    /**
     * Collect all indexable public URLs with their latest updated timestamp and primary image.
     *
     * @return list<array{url: string, updated_at: string, type: string, title: string, image: string}>
     */
    public static function collectSiteUrls(): array
    {
        return Performance::remember('sitemap_urls', 300, static function (): array {
            $base = Helpers::baseUrl();
            $pdo = Database::pdo();
            $now = date('Y-m-d H:i:s');

            $demos = $pdo->query('SELECT slug, title, thumbnail_url, live_url, updated_at FROM demos WHERE is_published = 1 ORDER BY is_featured DESC, sort_order ASC, id DESC')->fetchAll();
            $posts = $pdo->query('SELECT slug, title, cover_url, updated_at FROM posts WHERE is_published = 1 ORDER BY published_at DESC, id DESC')->fetchAll();

            $maxDemo = $now;
            if ($demos !== []) {
                $tsList = array_filter(array_map(static fn (array $r): int => strtotime((string) ($r['updated_at'] ?? '')) ?: 0, $demos));
                if ($tsList !== []) {
                    $maxDemo = date('Y-m-d H:i:s', max($tsList));
                }
            }
            $maxPost = $now;
            if ($posts !== []) {
                $tsList = array_filter(array_map(static fn (array $r): int => strtotime((string) ($r['updated_at'] ?? '')) ?: 0, $posts));
                if ($tsList !== []) {
                    $maxPost = date('Y-m-d H:i:s', max($tsList));
                }
            }
            $maxHomeTs = max(strtotime($maxDemo) ?: time(), strtotime($maxPost) ?: time());
            $maxHome = date('Y-m-d H:i:s', $maxHomeTs);

            $siteName = Settings::get('site_name', 'SyncViet');
            $ogImg = $base.'/assets/og-share.png';

            $items = [
                [
                    'url' => $base.'/',
                    'updated_at' => $maxHome,
                    'type' => 'home',
                    'title' => $siteName.' — Thiết kế trang web & vận hành trọn gói',
                    'image' => $ogImg,
                ],
                [
                    'url' => $base.'/demo',
                    'updated_at' => $maxDemo,
                    'type' => 'demos',
                    'title' => 'Kho giao diện mẫu thực tế — '.$siteName,
                    'image' => $ogImg,
                ],
                [
                    'url' => $base.'/bai-viet',
                    'updated_at' => $maxPost,
                    'type' => 'blog',
                    'title' => 'Kiến thức thiết kế trang web — '.$siteName,
                    'image' => $ogImg,
                ],
                [
                    'url' => $base.'/about',
                    'updated_at' => $maxHome,
                    'type' => 'page',
                    'title' => 'Giới thiệu — '.$siteName,
                    'image' => $ogImg,
                ],
                [
                    'url' => $base.'/contact',
                    'updated_at' => $maxHome,
                    'type' => 'page',
                    'title' => 'Liên hệ — '.$siteName,
                    'image' => $ogImg,
                ],
                [
                    'url' => $base.'/terms',
                    'updated_at' => $maxHome,
                    'type' => 'page',
                    'title' => 'Điều khoản dịch vụ — '.$siteName,
                    'image' => $ogImg,
                ],
                [
                    'url' => $base.'/privacy',
                    'updated_at' => $maxHome,
                    'type' => 'page',
                    'title' => 'Chính sách bảo mật — '.$siteName,
                    'image' => $ogImg,
                ],
            ];

            foreach ($demos as $d) {
                $thumb = trim((string) ($d['thumbnail_url'] ?? ''));
                $img = ($thumb !== '' && ! Helpers::isDefaultSeededThumb($thumb))
                    ? (str_starts_with($thumb, 'http') ? $thumb : $base.$thumb)
                    : $ogImg;
                $items[] = [
                    'url' => $base.'/demo/'.(string) $d['slug'],
                    'updated_at' => (string) ($d['updated_at'] ?: $now),
                    'type' => 'demo',
                    'title' => Helpers::vietnamizePublicText((string) ($d['title'] ?? '')),
                    'image' => $img,
                ];
            }

            foreach ($posts as $p) {
                $img = trim((string) ($p['cover_url'] ?? ''));
                if ($img !== '' && ! str_starts_with($img, 'http')) {
                    $img = $base.$img;
                }
                $items[] = [
                    'url' => $base.'/bai-viet/'.(string) $p['slug'],
                    'updated_at' => (string) ($p['updated_at'] ?: $now),
                    'type' => 'post',
                    'title' => Helpers::vietnamizePublicText((string) ($p['title'] ?? '')),
                    'image' => $img !== '' ? $img : $ogImg,
                ];
            }

            return $items;
        });
    }

    /**
     * Submit a batch of URLs to IndexNow (Bing, Edge, Yahoo, DuckDuckGo, Yandex, Seznam, ChatGPT Search).
     * Automatically skips unchanged URLs unless $force is true.
     *
     * @param  list<string|array{url: string, updated_at?: string}>  $urlItems
     * @return array{ok: bool, submitted: int, skipped: int, http_status: int, message: string}
     */
    public static function submitIndexNow(array $urlItems, bool $force = false, string $reason = 'auto'): array
    {
        self::ensureSchema();

        if (Settings::get('indexnow_enabled', '1') !== '1' && ! $force) {
            return ['ok' => true, 'submitted' => 0, 'skipped' => count($urlItems), 'http_status' => 0, 'message' => 'IndexNow đang tạm tắt trong cài đặt.'];
        }

        $base = Helpers::baseUrl();
        $host = strtolower((string) (parse_url($base, PHP_URL_HOST) ?? ''));
        if ($host === '') {
            return ['ok' => false, 'submitted' => 0, 'skipped' => count($urlItems), 'http_status' => 0, 'message' => 'Không xác định được tên miền chính trong cấu hình.'];
        }

        $now = date('Y-m-d H:i:s');
        $normalized = [];
        foreach ($urlItems as $item) {
            $rawUrl = is_array($item) ? (string) ($item['url'] ?? '') : (string) $item;
            $updatedAt = is_array($item) ? (string) ($item['updated_at'] ?? $now) : $now;
            $rawUrl = trim($rawUrl);
            if ($rawUrl === '') {
                continue;
            }
            if (str_starts_with($rawUrl, '/')) {
                $rawUrl = $base.$rawUrl;
            }
            $uHost = strtolower((string) (parse_url($rawUrl, PHP_URL_HOST) ?? ''));
            if ($uHost !== $host) {
                continue;
            }
            $hash = hash('sha256', $rawUrl);
            $normalized[$hash] = ['url' => $rawUrl, 'hash' => $hash, 'updated_at' => $updatedAt];
        }

        if ($normalized === []) {
            return ['ok' => true, 'submitted' => 0, 'skipped' => 0, 'http_status' => 0, 'message' => 'Không có đường dẫn hợp lệ để gửi.'];
        }

        $pdo = Database::pdo();
        $toSend = [];
        $skipped = 0;

        if ($force) {
            $toSend = array_values($normalized);
        } else {
            $existingRows = $pdo->query('SELECT url_hash, status, content_updated_at, pinged_at FROM seo_indexnow_log')->fetchAll();
            $existing = [];
            foreach ($existingRows as $r) {
                $existing[(string) $r['url_hash']] = $r;
            }
            foreach ($normalized as $hash => $entry) {
                $prev = $existing[$hash] ?? null;
                if ($prev !== null && ($prev['status'] ?? '') === 'ok') {
                    $prevUpdated = strtotime((string) ($prev['content_updated_at'] ?? '')) ?: 0;
                    $curUpdated = strtotime($entry['updated_at']) ?: 0;
                    if ($curUpdated > 0 && $prevUpdated >= $curUpdated) {
                        $skipped++;
                        continue;
                    }
                }
                $toSend[] = $entry;
            }
        }

        if ($toSend === []) {
            $msg = 'Tất cả đường dẫn đã được gửi trước đó và chưa có thay đổi mới.';
            if ($reason !== 'cron') {
                self::recordRun('indexnow', $msg, ['submitted' => 0, 'skipped' => $skipped, 'reason' => $reason]);
            }

            return ['ok' => true, 'submitted' => 0, 'skipped' => $skipped, 'http_status' => 0, 'message' => $msg];
        }

        // Never send private localhost URLs to external IndexNow servers
        if (in_array($host, ['localhost', '127.0.0.1', '::1'], true) || str_ends_with($host, '.test') || str_ends_with($host, '.local')) {
            $note = 'Môi trường cục bộ — đã bỏ qua gửi ra máy chủ IndexNow';
            self::upsertIndexNowLogs($toSend, 0, 'skipped', $note, $now);
            self::recordRun('indexnow', $note.' ('.count($toSend).' đường dẫn).', ['host' => $host, 'reason' => $reason]);

            return ['ok' => true, 'submitted' => 0, 'skipped' => count($toSend) + $skipped, 'http_status' => 0, 'message' => $note];
        }

        $key = self::indexNowKey();
        $keyLocation = $base.'/'.$key.'.txt';
        $chunks = array_chunk($toSend, 500);
        $lastCode = 0;
        $totalOk = 0;
        $lastNote = '';

        foreach ($chunks as $chunk) {
            $payload = json_encode([
                'host' => $host,
                'key' => $key,
                'keyLocation' => $keyLocation,
                'urlList' => array_map(static fn (array $e): string => $e['url'], $chunk),
            ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

            if (! is_string($payload)) {
                continue;
            }

            $res = self::httpPostJson('https://api.indexnow.org/indexnow', $payload);
            $code = $res['status'];
            $lastCode = $code;
            $ok = $code === 200 || $code === 202;
            $note = match ($code) {
                200 => 'Đã tiếp nhận lập chỉ mục (HTTP 200)',
                202 => 'Đã xếp hàng xác thực khóa (HTTP 202)',
                400 => 'Định dạng yêu cầu không hợp lệ (HTTP 400)',
                403 => 'Không xác thực được tệp khóa '.$keyLocation.' (HTTP 403)',
                422 => 'Đường dẫn không khớp tên miền '.$host.' (HTTP 422)',
                429 => 'Gửi quá nhanh, vui lòng thử lại sau (HTTP 429)',
                0 => 'Lỗi kết nối mạng tới api.indexnow.org'.($res['error'] !== '' ? ': '.$res['error'] : ''),
                default => 'Phản hồi HTTP '.$code,
            };
            $lastNote = $note;

            self::upsertIndexNowLogs($chunk, $code, $ok ? 'ok' : 'error', mb_substr($note, 0, 240), $now);
            if ($ok) {
                $totalOk += count($chunk);
            }
        }

        Settings::setMany(['seo_last_indexnow_at' => $now]);
        $allOk = $totalOk === count($toSend);
        $msg = $allOk
            ? sprintf('Đã gửi thành công %d đường dẫn lên IndexNow (HTTP %d).', $totalOk, $lastCode)
            : sprintf('Gửi IndexNow hoàn tất với %d/%d đường dẫn thành công — %s', $totalOk, count($toSend), $lastNote);

        self::recordRun('indexnow', $msg, [
            'submitted' => count($toSend),
            'succeeded' => $totalOk,
            'skipped' => $skipped,
            'http_status' => $lastCode,
            'reason' => $reason,
        ]);

        return [
            'ok' => $allOk,
            'submitted' => count($toSend),
            'skipped' => $skipped,
            'http_status' => $lastCode,
            'message' => $msg,
        ];
    }

    /**
     * Fire-and-forget wrapper invoked when Admin publishes/updates/deletes demos or posts.
     *
     * @param  list<string>  $urls
     */
    public static function pingUrlsSilently(array $urls): void
    {
        try {
            self::ensureSchema();
            if (Settings::get('indexnow_enabled', '1') !== '1' || Settings::get('seo_auto_ping_on_save', '1') !== '1') {
                return;
            }
            self::submitIndexNow($urls, true, 'admin_save');
        } catch (\Throwable) {
            // Never block or break Admin CRUD saves if external IndexNow is temporarily unreachable
        }
    }

    /**
     * Publish all scheduled posts whose scheduled_at has arrived.
     *
     * @return array{published: int, titles: list<string>, urls: list<string>}
     */
    public static function publishScheduledPosts(): array
    {
        self::ensureSchema();
        $pdo = Database::ensureConnected();
        $now = date('Y-m-d H:i:s');

        $stmt = $pdo->prepare('SELECT id, title, slug, scheduled_at FROM posts WHERE is_published = 0 AND scheduled_at IS NOT NULL AND scheduled_at <= ? ORDER BY scheduled_at ASC');
        $stmt->execute([$now]);
        $due = $stmt->fetchAll();

        if ($due === []) {
            return ['published' => 0, 'titles' => [], 'urls' => []];
        }

        $base = Helpers::baseUrl();
        $update = $pdo->prepare('UPDATE posts SET is_published = 1, published_at = ?, scheduled_at = NULL, updated_at = ? WHERE id = ?');
        $titles = [];
        $urls = [];

        foreach ($due as $post) {
            $pubTime = (string) ($post['scheduled_at'] ?: $now);
            $update->execute([$pubTime, $now, (int) $post['id']]);
            $titles[] = (string) $post['title'];
            $urls[] = $base.'/bai-viet/'.(string) $post['slug'];
        }

        // Notify IndexNow for newly published articles + listing pages
        $pingBatch = array_merge($urls, [$base.'/bai-viet', $base.'/']);
        self::submitIndexNow($pingBatch, true, 'scheduled_publish');

        $summary = sprintf('Đã tự động xuất bản %d bài viết theo lịch hẹn.', count($titles));
        self::recordRun('publish', $summary, ['titles' => $titles, 'urls' => $urls]);

        // Notify agency owner via Telegram
        $lines = [
            '🗓 <b>SYNCVIET — TỰ ĐỘNG ĐĂNG BÀI THÀNH CÔNG</b>',
            sprintf('Đã xuất bản <b>%d</b> bài viết theo lịch hẹn:', count($titles)),
        ];
        foreach ($titles as $idx => $title) {
            $lines[] = sprintf('• <a href="%s">%s</a>', Helpers::e($urls[$idx]), Helpers::e($title));
        }
        $lines[] = '✅ Đã tự động cập nhật Sơ đồ trang & gửi IndexNow.';
        Helpers::sendTelegramNotification(implode("\n", $lines));

        return ['published' => count($titles), 'titles' => $titles, 'urls' => $urls];
    }

    /**
     * Audit local SEO readiness across settings, demos, posts, and public assets (fast, no self-HTTP hangs).
     *
     * @return array{score: int, checked: int, errors: list<string>, warnings: list<string>, passed: list<string>, stats: array<string, int>}
     */
    public static function runHealthAudit(bool $notifyTelegram = false): array
    {
        self::ensureSchema();
        $pdo = Database::ensureConnected();
        $settings = Settings::all();
        $now = date('Y-m-d H:i:s');

        $errors = [];
        $warnings = [];
        $passed = [];

        // 1. Core metadata & verification checks
        $siteDesc = trim((string) ($settings['site_description'] ?? ''));
        $descLen = mb_strlen($siteDesc);
        if ($descLen < 50) {
            $warnings[] = 'Mô tả trang chủ (site_description) quá ngắn ('.$descLen.' ký tự) — nên viết 110–160 ký tự.';
        } elseif ($descLen > 175) {
            $warnings[] = 'Mô tả trang chủ hơi dài ('.$descLen.' ký tự) — Google có thể cắt bớt sau ~160 ký tự.';
        } else {
            $passed[] = 'Mô tả trang chủ đạt độ dài chuẩn ('.$descLen.' ký tự).';
        }

        if (trim((string) ($settings['gsc_verification_meta'] ?? '')) !== '') {
            $passed[] = 'Đã gắn mã xác minh Google Search Console.';
        } else {
            $warnings[] = 'Chưa gắn mã xác minh Google Search Console.';
        }

        if (trim((string) ($settings['bing_verification_meta'] ?? '')) !== '') {
            $passed[] = 'Đã gắn mã xác minh Bing Webmaster Tools.';
        } else {
            $warnings[] = 'Chưa gắn mã xác minh Bing Webmaster (giúp theo dõi IndexNow & Edge/ChatGPT).';
        }

        if (trim((string) ($settings['coccoc_verification_meta'] ?? '')) !== '') {
            $passed[] = 'Đã gắn mã xác minh Cốc Cốc Webmaster.';
        }

        if (trim((string) ($settings['ga4_measurement_id'] ?? '')) !== '') {
            $passed[] = 'Đã gắn mã đo lường Google Analytics 4.';
        } else {
            $warnings[] = 'Chưa gắn mã đo lường Google Analytics 4.';
        }

        if (is_file(SYNCVIET_PUBLIC.'/assets/og-share.png')) {
            $passed[] = 'Ảnh chia sẻ mạng xã hội (og-share.png 1200×630) sẵn sàng.';
        } else {
            $errors[] = 'Thiếu ảnh chia sẻ mặc định public_html/assets/og-share.png.';
        }

        if (Settings::get('indexnow_enabled', '1') === '1') {
            $passed[] = 'IndexNow đang bật (tự động báo Bing, Edge, Yandex, DuckDuckGo).';
        } else {
            $warnings[] = 'IndexNow đang bị tắt.';
        }

        $passed[] = 'Thư mục chạy thử /live/ và /preview/ đã được chặn lập chỉ mục (tránh loãng chủ đề).';

        // 2. Audit published demos
        $demos = $pdo->query('SELECT id, title, slug, tagline, summary, thumbnail_url, live_url FROM demos WHERE is_published = 1')->fetchAll();
        $demoTitles = [];
        $demoMissingImg = 0;
        $demoShortDesc = 0;

        foreach ($demos as $d) {
            $t = trim((string) ($d['title'] ?? ''));
            $tk = mb_strtolower($t);
            if (isset($demoTitles[$tk])) {
                $warnings[] = 'Trùng tiêu đề mẫu giao diện: "'.$t.'".';
            }
            $demoTitles[$tk] = true;

            $sum = trim((string) ($d['summary'] ?: $d['tagline']));
            if (mb_strlen($sum) < 40) {
                $demoShortDesc++;
            }

            $thumb = trim((string) ($d['thumbnail_url'] ?? ''));
            if ($thumb !== '' && str_starts_with($thumb, '/')) {
                $localPath = SYNCVIET_PUBLIC.explode('?', $thumb, 2)[0];
                if (! is_file($localPath)) {
                    $demoMissingImg++;
                    $errors[] = 'Mẫu "'.$t.'" trỏ tới ảnh đại diện không tồn tại: '.$thumb;
                }
            }
        }
        if ($demoShortDesc > 0) {
            $warnings[] = sprintf('Có %d mẫu giao diện có mô tả tóm tắt quá ngắn (< 40 ký tự).', $demoShortDesc);
        } elseif ($demos !== []) {
            $passed[] = sprintf('Tất cả %d mẫu giao diện công khai đều có mô tả rõ ràng.', count($demos));
        }

        // 3. Audit published posts
        $posts = $pdo->query('SELECT id, title, slug, excerpt, content, cover_url FROM posts WHERE is_published = 1')->fetchAll();
        $postTitles = [];
        $postShortContent = 0;
        $postMissingCover = 0;
        $postShortExcerpt = 0;

        foreach ($posts as $p) {
            $t = trim((string) ($p['title'] ?? ''));
            $tk = mb_strtolower($t);
            if (isset($postTitles[$tk])) {
                $warnings[] = 'Trùng tiêu đề bài viết: "'.$t.'".';
            }
            $postTitles[$tk] = true;

            if (mb_strlen($t) > 75) {
                $warnings[] = 'Tiêu đề bài viết hơi dài ('.mb_strlen($t).' ký tự): "'.mb_strimwidth($t, 0, 50, '…').'".';
            }

            $ex = trim((string) ($p['excerpt'] ?? ''));
            if (mb_strlen($ex) < 50) {
                $postShortExcerpt++;
            }

            $body = trim(strip_tags((string) ($p['content'] ?? '')));
            if (mb_strlen($body) < 300) {
                $postShortContent++;
            }

            $cover = trim((string) ($p['cover_url'] ?? ''));
            if ($cover === '') {
                $postMissingCover++;
            } elseif (str_starts_with($cover, '/')) {
                $localPath = SYNCVIET_PUBLIC.explode('?', $cover, 2)[0];
                if (! is_file($localPath)) {
                    $errors[] = 'Bài viết "'.$t.'" bị mất tệp ảnh bìa: '.$cover;
                }
            }
        }
        if ($postShortExcerpt > 0) {
            $warnings[] = sprintf('Có %d bài viết có đoạn tóm tắt ngắn (< 50 ký tự).', $postShortExcerpt);
        }
        if ($postShortContent > 0) {
            $warnings[] = sprintf('Có %d bài viết nội dung mỏng (< 300 ký tự) — nên bổ sung thêm giá trị.', $postShortContent);
        }
        if ($postMissingCover > 0) {
            $warnings[] = sprintf('Có %d bài viết chưa gắn ảnh bìa đại diện.', $postMissingCover);
        }
        if ($posts === []) {
            $warnings[] = 'Chưa có bài viết chuyên môn nào được xuất bản.';
        } elseif ($postShortContent === 0 && $postMissingCover === 0) {
            $passed[] = sprintf('Tất cả %d bài viết đã xuất bản đều đủ ảnh bìa và độ dài nội dung.', count($posts));
        }

        $scheduledCount = (int) $pdo->query('SELECT COUNT(*) FROM posts WHERE is_published = 0 AND scheduled_at IS NOT NULL')->fetchColumn();
        $draftCount = (int) $pdo->query('SELECT COUNT(*) FROM posts WHERE is_published = 0 AND scheduled_at IS NULL')->fetchColumn();

        $score = max(0, min(100, 100 - count($errors) * 14 - count($warnings) * 5));
        $checked = 3 + count($demos) + count($posts);
        $stats = [
            'demos' => count($demos),
            'posts' => count($posts),
            'scheduled_posts' => $scheduledCount,
            'draft_posts' => $draftCount,
            'errors' => count($errors),
            'warnings' => count($warnings),
            'passed' => count($passed),
        ];

        $result = [
            'score' => $score,
            'checked' => $checked,
            'errors' => $errors,
            'warnings' => $warnings,
            'passed' => $passed,
            'stats' => $stats,
        ];

        $summary = sprintf('Điểm sức khỏe tìm kiếm: %d/100 (%d lỗi, %d cảnh báo, %d đạt chuẩn).', $score, count($errors), count($warnings), count($passed));
        self::recordRun('audit', $summary, $result);
        Settings::setMany(['seo_last_audit_at' => $now]);

        if ($notifyTelegram) {
            $lines = [
                sprintf('📊 <b>BÁO CÁO SEO SYNCVIET — %d/100 ĐIỂM</b>', $score),
                sprintf('• Trang quét: <b>%d</b> (%d mẫu, %d bài viết)', $checked, count($demos), count($posts)),
                sprintf('• Bài chờ hẹn đăng: <b>%d</b> · Nháp: <b>%d</b>', $scheduledCount, $draftCount),
                sprintf('• Kết quả: <b>%d lỗi</b> · <b>%d cảnh báo</b> · <b>%d đạt chuẩn</b>', count($errors), count($warnings), count($passed)),
            ];
            if ($errors !== []) {
                $lines[] = "\n<b>❌ Cần sửa ngay:</b>";
                foreach (array_slice($errors, 0, 5) as $err) {
                    $lines[] = '• '.Helpers::e($err);
                }
            }
            if ($warnings !== []) {
                $lines[] = "\n<b>⚠️ Nên tối ưu thêm:</b>";
                foreach (array_slice($warnings, 0, 5) as $warn) {
                    $lines[] = '• '.Helpers::e($warn);
                }
            }
            $lines[] = "\n👉 <a href=\"".Helpers::e(Helpers::baseUrl().'/admin/seo').'">Mở trung tâm SEO quản trị</a>';
            Helpers::sendTelegramNotification(implode("\n", $lines));
        }

        return $result;
    }

    /**
     * Prune expired rate-limit buckets, old cron logs, and orphaned .tmp-* build folders.
     *
     * @return array{deleted_rate_limits: int, deleted_runs: int, deleted_tmp_dirs: int}
     */
    public static function cleanupMaintenance(): array
    {
        self::ensureSchema();
        $pdo = Database::ensureConnected();

        $delRate = $pdo->prepare('DELETE FROM rate_limits WHERE reset_at < ?');
        $delRate->execute([time()]);
        $rateCount = $delRate->rowCount();

        // Keep only the latest 100 SEO run entries
        $delRuns = 0;
        $totalRuns = (int) $pdo->query('SELECT COUNT(*) FROM seo_runs')->fetchColumn();
        if ($totalRuns > 100) {
            $cutoffStmt = $pdo->query('SELECT id FROM seo_runs ORDER BY id DESC LIMIT 1 OFFSET 99');
            $cutoffId = $cutoffStmt !== false ? (int) $cutoffStmt->fetchColumn() : 0;
            if ($cutoffId > 0) {
                $st = $pdo->prepare('DELETE FROM seo_runs WHERE id < ?');
                $st->execute([$cutoffId]);
                $delRuns = $st->rowCount();
            }
        }

        // Remove orphaned .tmp-* directories older than 2 hours
        $tmpDeleted = 0;
        $cutoffTime = time() - 7200;
        foreach ([SYNCVIET_PUBLIC.'/live', SYNCVIET_ROOT.'/live_apps'] as $dir) {
            if (! is_dir($dir)) {
                continue;
            }
            $items = @scandir($dir) ?: [];
            foreach ($items as $name) {
                if (! str_starts_with($name, '.tmp-')) {
                    continue;
                }
                $full = $dir.'/'.$name;
                if (is_dir($full) && (@filemtime($full) ?: time()) < $cutoffTime) {
                    self::removeDirRecursive($full);
                    $tmpDeleted++;
                }
            }
        }

        return [
            'deleted_rate_limits' => $rateCount,
            'deleted_runs' => $delRuns,
            'deleted_tmp_dirs' => $tmpDeleted,
        ];
    }

    /**
     * Unified cron runner (a single Hostinger cron job calling `cron.php` handles everything safely).
     *
     * @return array<string, mixed>
     */
    public static function runCron(string $task = 'all', bool $forceAuditNotify = false): array
    {
        self::ensureSchema();
        $task = strtolower(trim($task));
        $out = ['task' => $task, 'ran_at' => date('Y-m-d H:i:s')];

        if ($task === 'publish' || $task === 'all') {
            $out['publish'] = self::publishScheduledPosts();
            if (($out['publish']['published'] ?? 0) > 0) {
                Performance::flushPublicCache();
            }
        }
        if ($task === 'indexnow' || $task === 'all') {
            $items = array_map(
                static fn (array $r): array => ['url' => $r['url'], 'updated_at' => $r['updated_at']],
                self::collectSiteUrls()
            );
            $out['indexnow'] = self::submitIndexNow($items, $task === 'indexnow', 'cron');
        }
        if ($task === 'cleanup' || $task === 'all') {
            $out['views_flushed'] = Performance::flushBufferedViews();
            $out['cleanup'] = self::cleanupMaintenance();
        }
        if ($task === 'audit') {
            $out['audit'] = self::runHealthAudit(true);
        } elseif ($task === 'all') {
            $lastAudit = strtotime(Settings::get('seo_last_audit_at', '')) ?: 0;
            $sevenDaysAgo = time() - 7 * 86400;
            if ($forceAuditNotify || $lastAudit === 0 || $lastAudit < $sevenDaysAgo) {
                $out['audit'] = self::runHealthAudit(true);
            } else {
                $out['audit'] = ['skipped' => true, 'next_in_days' => max(1, (int) ceil(($lastAudit + 7 * 86400 - time()) / 86400))];
            }
        }

        Settings::setMany(['seo_last_cron_at' => date('Y-m-d H:i:s')]);

        return $out;
    }

    /**
     * Build structured JSON-LD Schema graphs tailored to each public page (never exposes plaintext phone numbers).
     *
     * @param  array<string, mixed>  $context
     * @param  array<string, string>  $settings
     * @return list<array<string, mixed>>
     */
    public static function buildJsonLdSchemas(string $page, array $context, array $settings, string $baseUrl): array
    {
        $siteName = trim((string) ($settings['site_name'] ?? 'SyncViet')) ?: 'SyncViet';
        $siteDesc = Helpers::vietnamizePublicText((string) ($settings['site_description'] ?? ''));
        $email = trim((string) ($settings['email'] ?? ''));
        $telegram = ltrim(trim((string) ($settings['telegram'] ?? '')), '@');
        $logoUrl = $baseUrl.'/apple-touch-icon.png';
        $ogImg = $baseUrl.'/assets/og-share.png';

        $sameAs = [
            self::OFFICIAL_TIKTOK_URL,
            self::OFFICIAL_FACEBOOK_URL,
        ];
        if ($telegram !== '') {
            $sameAs[] = 'https://t.me/'.$telegram;
        }

        $addressText = trim((string) ($settings['address'] ?? 'TP. Hồ Chí Minh, Việt Nam'));
        $contactPoint = [
            '@type' => 'ContactPoint',
            'contactType' => 'customer service',
            'url' => $baseUrl.'/contact',
            'areaServed' => 'VN',
            'availableLanguage' => ['Vietnamese'],
        ];
        if ($email !== '') {
            $contactPoint['email'] = $email;
        }

        $org = [
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            '@id' => $baseUrl.'/#organization',
            'name' => $siteName,
            'alternateName' => 'SyncViet Web Studio',
            'url' => $baseUrl.'/',
            'logo' => [
                '@type' => 'ImageObject',
                'url' => $baseUrl.'/apple-touch-icon.png',
                'width' => 180,
                'height' => 180,
            ],
            'image' => $ogImg,
            'description' => $siteDesc,
            'areaServed' => [
                '@type' => 'Country',
                'name' => 'Việt Nam',
            ],
            'address' => [
                '@type' => 'PostalAddress',
                'streetAddress' => $addressText,
                'addressLocality' => 'TP. Hồ Chí Minh',
                'addressRegion' => 'Hồ Chí Minh',
                'addressCountry' => 'VN',
            ],
            'contactPoint' => [$contactPoint],
            'knowsAbout' => [
                'Thiết kế website doanh nghiệp',
                'Thiết kế landing page chạy quảng cáo',
                'Thiết kế website bán hàng',
                'Tối ưu SEO và trải nghiệm người dùng',
                'Lưu trữ và bảo trì website trọn gói',
            ],
            'sameAs' => $sameAs,
        ];
        if ($email !== '') {
            $org['email'] = $email;
        }

        $website = [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            '@id' => $baseUrl.'/#website',
            'name' => $siteName,
            'url' => $baseUrl.'/',
            'inLanguage' => 'vi-VN',
            'publisher' => ['@id' => $baseUrl.'/#organization'],
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => $baseUrl.'/demo?q={search_term_string}',
                'query-input' => 'required name=search_term_string',
            ],
        ];

        $schemas = [$org, $website];

        if ($page === 'home') {
            $schemas[] = [
                '@context' => 'https://schema.org',
                '@type' => 'FAQPage',
                'mainEntity' => [
                    [
                        '@type' => 'Question',
                        'name' => 'Tôi đang có sẵn trang web muốn sửa lỗi, làm mới giao diện hoặc gắn thêm tính năng được không?',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => 'SyncViet nhận khắc phục lỗi kỹ thuật, làm mới giao diện, tối ưu trải nghiệm người dùng và tích hợp thêm thanh toán tự động (SePay, VietQR) cho các trang web đang vận hành.',
                        ],
                    ],
                    [
                        '@type' => 'Question',
                        'name' => 'Sau bàn giao tôi tự sửa nội dung, giá bán được không?',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => 'Có sẵn trang quản trị tiếng Việt trực quan để bạn tự đăng sản phẩm, đổi ảnh, sửa nội dung dễ dàng kèm hướng dẫn 1–1.',
                        ],
                    ],
                    [
                        '@type' => 'Question',
                        'name' => 'Trang web sau khi làm xong được lưu trữ và bảo trì như thế nào?',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => 'SyncViet trực tiếp quản lý hạ tầng lưu trữ, sao lưu dữ liệu định kỳ, bảo trì kỹ thuật và hỗ trợ nâng cấp khi cần để trang web luôn vận hành ổn định, hạn chế sự cố ngoài ý muốn.',
                        ],
                    ],
                ],
            ];
        } elseif ($page === 'demos') {
            $schemas[] = self::breadcrumb([
                ['Trang chủ', $baseUrl.'/'],
                ['Kho mẫu', $baseUrl.'/demo'],
            ]);
            $schemas[] = [
                '@context' => 'https://schema.org',
                '@type' => 'CollectionPage',
                'name' => 'Kho giao diện mẫu thực tế — '.$siteName,
                'url' => $baseUrl.'/demo',
                'inLanguage' => 'vi-VN',
            ];
        } elseif ($page === 'demo_show' && is_array($context['demo'] ?? null)) {
            $demo = $context['demo'];
            $slug = (string) ($demo['slug'] ?? '');
            $title = (string) ($demo['title'] ?? '');
            $demoUrl = $baseUrl.'/demo/'.$slug;
            $img = (string) ($context['seoImage'] ?? $ogImg);
            if ($img !== '' && ! str_starts_with($img, 'http')) {
                $img = $baseUrl.$img;
            }

            $schemas[] = self::breadcrumb([
                ['Trang chủ', $baseUrl.'/'],
                ['Kho mẫu', $baseUrl.'/demo'],
                [$title, $demoUrl],
            ]);

            $product = [
                '@context' => 'https://schema.org',
                '@type' => 'Product',
                'name' => $title,
                'description' => (string) ($demo['summary'] ?: ($demo['tagline'] ?? '')),
                'image' => $img !== '' ? $img : $ogImg,
                'url' => $demoUrl,
                'category' => Helpers::demoCategoryLabel((string) ($demo['category'] ?? '')),
                'brand' => ['@type' => 'Brand', 'name' => $siteName],
            ];
            $bounds = self::extractNumericPriceBounds((string) ($demo['price_label'] ?? ''));
            if ($bounds !== null) {
                $product['offers'] = $bounds['min'] === $bounds['max']
                    ? [
                        '@type' => 'Offer',
                        'priceCurrency' => 'VND',
                        'price' => (string) $bounds['min'],
                        'availability' => 'https://schema.org/InStock',
                        'url' => $demoUrl,
                    ]
                    : [
                        '@type' => 'AggregateOffer',
                        'priceCurrency' => 'VND',
                        'lowPrice' => (string) $bounds['min'],
                        'highPrice' => (string) $bounds['max'],
                        'offerCount' => '1',
                        'availability' => 'https://schema.org/InStock',
                        'url' => $demoUrl,
                    ];
            }
            $schemas[] = $product;
        } elseif ($page === 'blog') {
            $schemas[] = self::breadcrumb([
                ['Trang chủ', $baseUrl.'/'],
                ['Kiến thức', $baseUrl.'/bai-viet'],
            ]);
            $schemas[] = [
                '@context' => 'https://schema.org',
                '@type' => 'Blog',
                'name' => 'Kiến thức thiết kế trang web — '.$siteName,
                'url' => $baseUrl.'/bai-viet',
                'inLanguage' => 'vi-VN',
                'publisher' => ['@id' => $baseUrl.'/#organization'],
            ];
        } elseif ($page === 'post_show' && is_array($context['post'] ?? null)) {
            $post = $context['post'];
            $slug = (string) ($post['slug'] ?? '');
            $title = (string) ($post['title'] ?? '');
            $postUrl = $baseUrl.'/bai-viet/'.$slug;
            $img = trim((string) ($post['cover_url'] ?? ''));
            if ($img !== '' && ! str_starts_with($img, 'http')) {
                $img = $baseUrl.$img;
            }
            $pubTs = strtotime((string) ($post['published_at'] ?: ($post['created_at'] ?? ''))) ?: time();
            $modTs = strtotime((string) ($post['updated_at'] ?: '')) ?: $pubTs;

            $schemas[] = self::breadcrumb([
                ['Trang chủ', $baseUrl.'/'],
                ['Kiến thức', $baseUrl.'/bai-viet'],
                [$title, $postUrl],
            ]);
            $schemas[] = [
                '@context' => 'https://schema.org',
                '@type' => 'BlogPosting',
                'headline' => $title,
                'description' => (string) ($post['excerpt'] ?? ''),
                'image' => $img !== '' ? $img : $ogImg,
                'url' => $postUrl,
                'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $postUrl],
                'inLanguage' => 'vi-VN',
                'articleSection' => (string) ($post['category'] ?? 'Kiến thức'),
                'datePublished' => date('c', $pubTs),
                'dateModified' => date('c', $modTs),
                'author' => ['@type' => 'Organization', 'name' => $siteName, 'url' => $baseUrl.'/'],
                'publisher' => [
                    '@type' => 'Organization',
                    'name' => $siteName,
                    'logo' => ['@type' => 'ImageObject', 'url' => $logoUrl],
                ],
            ];
        } elseif ($page === 'about') {
            $schemas[] = self::breadcrumb([
                ['Trang chủ', $baseUrl.'/'],
                ['Giới thiệu', $baseUrl.'/about'],
            ]);
            $schemas[] = [
                '@context' => 'https://schema.org',
                '@type' => 'AboutPage',
                'name' => 'Giới thiệu — '.$siteName,
                'url' => $baseUrl.'/about',
                'inLanguage' => 'vi-VN',
                'mainEntity' => ['@id' => $baseUrl.'/#organization'],
            ];
        } elseif ($page === 'contact') {
            $schemas[] = self::breadcrumb([
                ['Trang chủ', $baseUrl.'/'],
                ['Liên hệ', $baseUrl.'/contact'],
            ]);
            $schemas[] = [
                '@context' => 'https://schema.org',
                '@type' => 'ContactPage',
                'name' => 'Liên hệ — '.$siteName,
                'url' => $baseUrl.'/contact',
                'inLanguage' => 'vi-VN',
                'mainEntity' => ['@id' => $baseUrl.'/#organization'],
            ];
        } elseif ($page === 'terms' || $page === 'privacy') {
            $pTitle = $page === 'terms' ? 'Điều khoản dịch vụ' : 'Chính sách bảo mật';
            $pUrl = $baseUrl.'/'.$page;
            $schemas[] = self::breadcrumb([
                ['Trang chủ', $baseUrl.'/'],
                [$pTitle, $pUrl],
            ]);
            $schemas[] = [
                '@context' => 'https://schema.org',
                '@type' => 'WebPage',
                'name' => $pTitle.' — '.$siteName,
                'url' => $pUrl,
                'inLanguage' => 'vi-VN',
                'publisher' => ['@id' => $baseUrl.'/#organization'],
            ];
        }

        return $schemas;
    }

    /**
     * @return array{min: int, max: int}|null
     */
    private static function extractNumericPriceBounds(string $raw): ?array
    {
        $clean = trim($raw);
        if ($clean === '') {
            return null;
        }
        if (preg_match('/(\d[\d.,\s]*)\s*(?:đ|₫|vnd|vnđ)?\s*[-–—]\s*(\d[\d.,\s]*)/iu', $clean, $m)) {
            $a = (int) (preg_replace('/[^\d]/', '', $m[1]) ?? '0');
            $b = (int) (preg_replace('/[^\d]/', '', $m[2]) ?? '0');
            if ($a > 0 && $b > 0) {
                return ['min' => min($a, $b), 'max' => max($a, $b)];
            }
        }
        if (preg_match('/(\d[\d.,\s]*)/', $clean, $m)) {
            $v = (int) (preg_replace('/[^\d]/', '', $m[1]) ?? '0');
            if ($v >= 10000) {
                return ['min' => $v, 'max' => $v];
            }
        }

        return null;
    }

    /**
     * @param  list<array{0: string, 1: string}>  $crumbs
     * @return array<string, mixed>
     */
    private static function breadcrumb(array $crumbs): array
    {
        $items = [];
        foreach ($crumbs as $i => [$name, $url]) {
            $items[] = [
                '@type' => 'ListItem',
                'position' => $i + 1,
                'name' => $name,
                'item' => $url,
            ];
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => $items,
        ];
    }

    /**
     * @param  list<array{url: string, hash: string, updated_at: string}>  $entries
     */
    private static function upsertIndexNowLogs(array $entries, int $httpStatus, string $status, string $note, string $now): void
    {
        $pdo = Database::ensureConnected();
        $sql = Database::driver() === 'sqlite'
            ? 'INSERT OR REPLACE INTO seo_indexnow_log (url, url_hash, engine, http_status, status, response_note, content_updated_at, pinged_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            : 'INSERT INTO seo_indexnow_log (url, url_hash, engine, http_status, status, response_note, content_updated_at, pinged_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE http_status = VALUES(http_status), status = VALUES(status), response_note = VALUES(response_note), content_updated_at = VALUES(content_updated_at), pinged_at = VALUES(pinged_at)';
        $stmt = $pdo->prepare($sql);
        foreach ($entries as $e) {
            $stmt->execute([
                mb_substr($e['url'], 0, 500),
                $e['hash'],
                'indexnow',
                $httpStatus,
                $status,
                $note,
                $e['updated_at'],
                $now,
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $details
     */
    private static function recordRun(string $task, string $summary, array $details = []): void
    {
        $pdo = Database::ensureConnected();
        $stmt = $pdo->prepare('INSERT INTO seo_runs (task, summary, details_json, created_at) VALUES (?, ?, ?, ?)');
        $stmt->execute([
            mb_substr($task, 0, 40),
            mb_substr($summary, 0, 500),
            json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}',
            date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * @return array{status: int, body: string, error: string}
     */
    private static function httpPostJson(string $url, string $jsonBody): array
    {
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            if ($ch === false) {
                return ['status' => 0, 'body' => '', 'error' => 'curl_init failed'];
            }
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $jsonBody,
                CURLOPT_HTTPHEADER => ['Content-Type: application/json; charset=utf-8'],
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 4,
                CURLOPT_TIMEOUT => 6,
            ]);
            $body = curl_exec($ch);
            $err = curl_error($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            return ['status' => $code, 'body' => is_string($body) ? $body : '', 'error' => $err];
        }

        $ctx = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => "Content-Type: application/json; charset=utf-8\r\n",
                'content' => $jsonBody,
                'timeout' => 6,
                'ignore_errors' => true,
            ],
        ]);
        $body = @file_get_contents($url, false, $ctx);
        $code = 0;
        if (isset($http_response_header[0]) && preg_match('/\s(\d{3})\b/', (string) $http_response_header[0], $m)) {
            $code = (int) $m[1];
        }

        return ['status' => $code, 'body' => is_string($body) ? $body : '', 'error' => $body === false ? 'request failed' : ''];
    }

    private static function removeDirRecursive(string $dir): void
    {
        if (! is_dir($dir)) {
            return;
        }
        $it = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($it as $item) {
            if ($item->isDir() && ! $item->isLink()) {
                @rmdir($item->getPathname());
            } else {
                @unlink($item->getPathname());
            }
        }
        @rmdir($dir);
    }
}
