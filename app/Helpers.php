<?php

declare(strict_types=1);

namespace SyncViet;

final class Helpers
{
    public static function e(?string $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function csrfToken(): string
    {
        if (PHP_SAPI !== 'cli' && session_status() !== PHP_SESSION_ACTIVE) {
            return '';
        }
        if (empty($_SESSION['_csrf_token']) || ! is_string($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['_csrf_token'];
    }

    public static function verifyCsrf(?string $token): bool
    {
        $sessionToken = $_SESSION['_csrf_token'] ?? '';
        if (! is_string($sessionToken) || $sessionToken === '' || ! is_string($token) || $token === '') {
            return false;
        }

        return hash_equals($sessionToken, $token);
    }

    public static function flash(string $type, string $message): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE && ! headers_sent()) {
            @session_start();
        }
        $_SESSION['_flash'] = [
            'type' => $type,
            'message' => $message,
        ];
    }

    /**
     * @return array{type: string, message: string}|null
     */
    public static function pullFlash(): ?array
    {
        $flash = $_SESSION['_flash'] ?? null;
        unset($_SESSION['_flash']);

        return is_array($flash) ? $flash : null;
    }

    public static function redirect(string $path, int $status = 302): never
    {
        header('Location: '.$path, true, $status);
        exit;
    }

    public static function clientIp(): string
    {
        // Always trust REMOTE_ADDR directly so attackers cannot spoof CF-Connecting-IP / X-Forwarded-For to bypass rate limits.
        // Only honor CF-Connecting-IP when explicitly enabled in config.php (`trust_cloudflare => true`).
        $config = $GLOBALS['SYNCVIET_CONFIG'] ?? [];
        if (! empty($config['trust_cloudflare'])) {
            $cfIp = $_SERVER['HTTP_CF_CONNECTING_IP'] ?? '';
            if (is_string($cfIp) && filter_var($cfIp, FILTER_VALIDATE_IP)) {
                return $cfIp;
            }
        }

        $remote = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

        return is_string($remote) && filter_var($remote, FILTER_VALIDATE_IP) ? $remote : '127.0.0.1';
    }

    public static function safeInternalReturnUrl(?string $url, string $fallback = '/#bao-gia'): string
    {
        $clean = trim((string) ($url ?? ''));
        if (
            $clean === ''
            || ! str_starts_with($clean, '/')
            || str_starts_with($clean, '//')
            || str_contains($clean, '\\')
            || preg_match('/[\r\n]/', $clean)
        ) {
            return $fallback;
        }

        return $clean;
    }

    public static function hitRateLimit(string $bucketKey, int $maxHits, int $windowSeconds): bool
    {
        $pdo = Database::pdo();
        $now = time();
        $key = hash('sha256', $bucketKey);

        $stmt = $pdo->prepare('SELECT hits, reset_at FROM rate_limits WHERE bucket_key = ?');
        $stmt->execute([$key]);
        $row = $stmt->fetch();

        if (! $row || (int) $row['reset_at'] <= $now) {
            $upsert = Database::driver() === 'sqlite'
                ? 'INSERT OR REPLACE INTO rate_limits (bucket_key, hits, reset_at) VALUES (?, 1, ?)'
                : 'INSERT INTO rate_limits (bucket_key, hits, reset_at) VALUES (?, 1, ?) ON DUPLICATE KEY UPDATE hits = 1, reset_at = VALUES(reset_at)';
            $pdo->prepare($upsert)->execute([$key, $now + $windowSeconds]);

            return true;
        }

        $hits = (int) $row['hits'];
        if ($hits >= $maxHits) {
            return false;
        }

        $pdo->prepare('UPDATE rate_limits SET hits = hits + 1 WHERE bucket_key = ?')->execute([$key]);

        return true;
    }

    public static function slugify(string $text): string
    {
        $text = trim($text);
        $vietnamese = [
            'à' => 'a', 'á' => 'a', 'ạ' => 'a', 'ả' => 'a', 'ã' => 'a',
            'â' => 'a', 'ầ' => 'a', 'ấ' => 'a', 'ậ' => 'a', 'ẩ' => 'a', 'ẫ' => 'a',
            'ă' => 'a', 'ằ' => 'a', 'ắ' => 'a', 'ặ' => 'a', 'ẳ' => 'a', 'ẵ' => 'a',
            'è' => 'e', 'é' => 'e', 'ẹ' => 'e', 'ẻ' => 'e', 'ẽ' => 'e',
            'ê' => 'e', 'ề' => 'e', 'ế' => 'e', 'ệ' => 'e', 'ể' => 'e', 'ễ' => 'e',
            'ì' => 'i', 'í' => 'i', 'ị' => 'i', 'ỉ' => 'i', 'ĩ' => 'i',
            'ò' => 'o', 'ó' => 'o', 'ọ' => 'o', 'ỏ' => 'o', 'õ' => 'o',
            'ô' => 'o', 'ồ' => 'o', 'ố' => 'o', 'ộ' => 'o', 'ổ' => 'o', 'ỗ' => 'o',
            'ơ' => 'o', 'ờ' => 'o', 'ớ' => 'o', 'ợ' => 'o', 'ở' => 'o', 'ỡ' => 'o',
            'ù' => 'u', 'ú' => 'u', 'ụ' => 'u', 'ủ' => 'u', 'ũ' => 'u',
            'ư' => 'u', 'ừ' => 'u', 'ứ' => 'u', 'ự' => 'u', 'ử' => 'u', 'ữ' => 'u',
            'ỳ' => 'y', 'ý' => 'y', 'ỵ' => 'y', 'ỷ' => 'y', 'ỹ' => 'y',
            'đ' => 'd',
            'À' => 'a', 'Á' => 'a', 'Ạ' => 'a', 'Ả' => 'a', 'Ã' => 'a',
            'Â' => 'a', 'Ầ' => 'a', 'Ấ' => 'a', 'Ậ' => 'a', 'Ẩ' => 'a', 'Ẫ' => 'a',
            'Ă' => 'a', 'Ằ' => 'a', 'Ắ' => 'a', 'Ặ' => 'a', 'Ẳ' => 'a', 'Ẵ' => 'a',
            'È' => 'e', 'É' => 'e', 'Ẹ' => 'e', 'Ẻ' => 'e', 'Ẽ' => 'e',
            'Ê' => 'e', 'Ề' => 'e', 'Ế' => 'e', 'Ệ' => 'e', 'Ể' => 'e', 'Ễ' => 'e',
            'Ì' => 'i', 'Í' => 'i', 'Ị' => 'i', 'Ỉ' => 'i', 'Ĩ' => 'i',
            'Ò' => 'o', 'Ó' => 'o', 'Ọ' => 'o', 'Ỏ' => 'o', 'Õ' => 'o',
            'Ô' => 'o', 'Ồ' => 'o', 'Ố' => 'o', 'Ộ' => 'o', 'Ổ' => 'o', 'Ỗ' => 'o',
            'Ơ' => 'o', 'Ờ' => 'o', 'Ớ' => 'o', 'Ợ' => 'o', 'Ở' => 'o', 'Ỡ' => 'o',
            'Ù' => 'u', 'Ú' => 'u', 'Ụ' => 'u', 'Ủ' => 'u', 'Ũ' => 'u',
            'Ư' => 'u', 'Ừ' => 'u', 'Ứ' => 'u', 'Ự' => 'u', 'Ử' => 'u', 'Ữ' => 'u',
            'Ỳ' => 'y', 'Ý' => 'y', 'Ỵ' => 'y', 'Ỷ' => 'y', 'Ỹ' => 'y',
            'Đ' => 'd',
        ];
        $text = strtr($text, $vietnamese);
        $text = strtolower($text);
        $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
        $text = trim($text, '-');

        return $text !== '' ? $text : 'item-'.bin2hex(random_bytes(3));
    }

    public static function uniqueSlug(string $table, string $baseSlug, ?int $ignoreId = null): string
    {
        $allowedTables = ['demos', 'posts', 'industries'];
        if (! in_array($table, $allowedTables, true)) {
            return $baseSlug;
        }

        $pdo = Database::pdo();
        $slug = self::slugify($baseSlug);
        $candidate = $slug;
        $counter = 2;

        while (true) {
            if ($ignoreId !== null) {
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM {$table} WHERE slug = ? AND id != ?");
                $stmt->execute([$candidate, $ignoreId]);
            } else {
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM {$table} WHERE slug = ?");
                $stmt->execute([$candidate]);
            }

            if ((int) $stmt->fetchColumn() === 0) {
                return $candidate;
            }

            $candidate = $slug.'-'.$counter;
            $counter++;
        }
    }

    /**
     * @return array<string, string>
     */
    public static function demoCategories(): array
    {
        return [
            'landing' => 'Trang đích quảng cáo',
            'ecommerce' => 'Trang bán hàng',
            'corporate' => 'Trang doanh nghiệp',
            'saas' => 'Hệ thống quản lý',
        ];
    }

    public static function demoCategoryLabel(string $code): string
    {
        $map = self::demoCategories();

        return $map[$code] ?? 'Giao diện mẫu';
    }

    /**
     * @return array<string, array{label: string, badge: string}>
     */
    public static function leadStatuses(): array
    {
        return [
            'new' => ['label' => 'Mới nhận', 'badge' => 'bg-indigo-50 text-indigo-700 border-indigo-200'],
            'contacted' => ['label' => 'Đang tư vấn', 'badge' => 'bg-amber-50 text-amber-700 border-amber-200'],
            'won' => ['label' => 'Đã chốt đơn', 'badge' => 'bg-emerald-50 text-emerald-700 border-emerald-200'],
            'cancelled' => ['label' => 'Đã hủy / Rác', 'badge' => 'bg-slate-100 text-slate-600 border-slate-200'],
        ];
    }

    /**
     * Validate and re-encode an uploaded image safely into public_html/uploads/{folder}/
     *
     * @param  array<string, mixed>  $file
     * @return array{ok: bool, url?: string, error?: string}
     */
    public static function saveUploadedImage(array $file, string $folder = 'demos'): array
    {
        $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($error !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'error' => 'Tải ảnh thất bại. Vui lòng thử lại.'];
        }

        $tmpPath = (string) ($file['tmp_name'] ?? '');
        $size = (int) ($file['size'] ?? 0);
        if ($tmpPath === '' || ! is_uploaded_file($tmpPath)) {
            return ['ok' => false, 'error' => 'Tệp tải lên không hợp lệ.'];
        }

        if ($size <= 0 || $size > 5 * 1024 * 1024) {
            return ['ok' => false, 'error' => 'Kích thước ảnh phải nhỏ hơn 5 MB.'];
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($tmpPath);
        $allowedMimes = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ];
        if (! isset($allowedMimes[$mime])) {
            return ['ok' => false, 'error' => 'Chỉ chấp nhận ảnh định dạng JPG, PNG hoặc WebP.'];
        }

        $info = @getimagesize($tmpPath);
        if ($info === false) {
            return ['ok' => false, 'error' => 'Tệp không phải hình ảnh hợp lệ.'];
        }

        $width = (int) ($info[0] ?? 0);
        $height = (int) ($info[1] ?? 0);
        if ($width < 10 || $height < 10 || ($width * $height) > 16_000_000) {
            return ['ok' => false, 'error' => 'Độ phân giải ảnh vượt quá giới hạn an toàn (16 MP).'];
        }

        $safeFolder = preg_replace('/[^a-z0-9_-]/i', '', $folder) ?: 'demos';
        $uploadDir = dirname(__DIR__).'/public_html/uploads/'.$safeFolder;
        if (! is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $filenameBase = date('YmdHis').'-'.bin2hex(random_bytes(6));

        // Re-encode through GD to strip EXIF & guarantee clean pixels
        $src = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($tmpPath),
            'image/png' => @imagecreatefrompng($tmpPath),
            'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($tmpPath) : false,
            default => false,
        };

        if ($src !== false) {
            $maxWidth = 1600;
            $target = $src;
            if ($width > $maxWidth) {
                $newW = $maxWidth;
                $newH = max(1, (int) round(($height * $maxWidth) / $width));
                $resized = imagecreatetruecolor($newW, $newH);
                if ($resized !== false) {
                    imagealphablending($resized, false);
                    imagesavealpha($resized, true);
                    imagecopyresampled($resized, $src, 0, 0, 0, 0, $newW, $newH, $width, $height);
                    imagedestroy($src);
                    $target = $resized;
                }
            }

            if (function_exists('imagewebp')) {
                imagepalettetotruecolor($target);
                imagealphablending($target, true);
                imagesavealpha($target, true);
                $destName = $filenameBase.'.webp';
                $destPath = $uploadDir.'/'.$destName;
                $saved = @imagewebp($target, $destPath, 86);
                imagedestroy($target);
                if ($saved) {
                    return ['ok' => true, 'url' => '/uploads/'.$safeFolder.'/'.$destName];
                }
            } else {
                $destName = $filenameBase.'.jpg';
                $destPath = $uploadDir.'/'.$destName;
                $saved = @imagejpeg($target, $destPath, 88);
                imagedestroy($target);
                if ($saved) {
                    return ['ok' => true, 'url' => '/uploads/'.$safeFolder.'/'.$destName];
                }
            }
        }

        // Fallback direct move if GD failed on unusual image
        $ext = $allowedMimes[$mime];
        $destName = $filenameBase.'.'.$ext;
        $destPath = $uploadDir.'/'.$destName;
        if (! move_uploaded_file($tmpPath, $destPath)) {
            return ['ok' => false, 'error' => 'Không thể lưu ảnh tải lên.'];
        }

        return ['ok' => true, 'url' => '/uploads/'.$safeFolder.'/'.$destName];
    }

    public static function sendTelegramNotification(string $text): bool
    {
        $token = trim(Settings::get('telegram_bot_token', ''));
        $chatId = trim(Settings::get('telegram_chat_id', ''));

        if ($token === '' || $chatId === '') {
            return false;
        }

        $url = 'https://api.telegram.org/bot'.rawurlencode($token).'/sendMessage';
        $payload = http_build_query([
            'chat_id' => $chatId,
            'text' => $text,
            'parse_mode' => 'HTML',
            'disable_web_page_preview' => 'true',
        ]);

        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            if ($ch === false) {
                return false;
            }
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $payload,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 5,
                CURLOPT_CONNECTTIMEOUT => 3,
            ]);
            $res = curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            return $res !== false && $code >= 200 && $code < 300;
        }

        $ctx = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
                'content' => $payload,
                'timeout' => 5,
            ],
        ]);
        $res = @file_get_contents($url, false, $ctx);

        return $res !== false;
    }

    public static function baseUrl(): string
    {
        $config = $GLOBALS['SYNCVIET_CONFIG'] ?? [];
        $configured = rtrim((string) ($config['app_url'] ?? ''), '/');
        if ($configured !== '') {
            return $configured;
        }

        $scheme = (! empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
            ? 'https'
            : 'http';
        $host = (string) ($_SERVER['HTTP_HOST'] ?? 'syncviet.com');

        return $scheme.'://'.$host;
    }

    // ---------- Live demo packages (universal multi-language / multi-framework) ----------

    private const DEMO_MAX_ZIP = 150 * 1024 * 1024;       // 150 MB zip
    private const DEMO_MAX_UNPACKED = 500 * 1024 * 1024;  // 500 MB extracted
    private const DEMO_MAX_FILES = 35000;
    private const DEMO_SKIP_SEGMENTS = ['node_modules', '.git', '__MACOSX', '.idea', '.vscode', '.next', '.nuxt', '__pycache__', '.venv', 'venv'];
    private const DEFAULT_SEEDED_THUMBS = [
        '/assets/demos/demo-ecommerce.png',
        '/assets/demos/demo-landing.png',
        '/assets/demos/demo-realestate.png',
        '/assets/demos/demo-corporate.png',
        '/assets/demos/demo-saas.png',
        '/assets/demos/demo-booking.png',
    ];

    public static function isDefaultSeededThumb(?string $url): bool
    {
        $clean = trim((string) ($url ?? ''));
        if ($clean === '') {
            return true;
        }
        $base = explode('?', $clean, 2)[0];

        return in_array($base, self::DEFAULT_SEEDED_THUMBS, true)
            || str_starts_with($base, '/uploads/demos/auto-');
    }

    /**
     * Resolve thumbnail display strategy for a demo:
     * - If Admin manually uploaded or entered a custom image -> `auto_live = false`, display Admin's image
     * - Else if demo has an uploaded `/live/<slug>/` package -> `auto_live = true`, render live 1440x900 preview
     * - Else -> fall back to category/seeded illustration
     *
     * @param  array<string, mixed>  $demo
     * @return array{auto_live: bool, live_url: string, img: string, og_img: string, has_custom_thumb: bool}
     */
    public static function fallbackThumbForCategory(string $cat): string
    {
        $catFallbacks = [
            'ecommerce' => '/assets/demos/demo-ecommerce.png?v=5',
            'landing' => '/assets/demos/demo-landing.png?v=5',
            'corporate' => '/assets/demos/demo-corporate.png?v=5',
            'saas' => '/assets/demos/demo-saas.png?v=5',
        ];

        return $catFallbacks[$cat] ?? '/assets/demos/demo-corporate.png?v=5';
    }

    public static function demoMedia(array $demo): array
    {
        $rawThumb = trim((string) ($demo['thumbnail_url'] ?? ''));
        $liveUrl = self::sanitizeUrl((string) ($demo['live_url'] ?? ''));
        $slug = (string) ($demo['slug'] ?? '');
        $cat = (string) ($demo['category'] ?? 'corporate');
        $fallbackImg = self::fallbackThumbForCategory($cat);

        $formatAsset = static function (string $u): string {
            if (str_starts_with($u, '/assets/demos/')) {
                return explode('?', $u, 2)[0].'?v=5';
            }

            return $u;
        };

        // Guard against missing local thumbnails only when public uploads dir is reachable
        if ($rawThumb !== '' && str_starts_with($rawThumb, '/uploads/')) {
            $thumbPath = rawurldecode(explode('?', $rawThumb, 2)[0]);
            if (is_dir(SYNCVIET_PUBLIC.'/uploads') && ! is_file(SYNCVIET_PUBLIC.$thumbPath)) {
                $rawThumb = '';
            }
        }

        $hasLocalLive = str_starts_with($liveUrl, '/live/');
        $hasCustomThumb = $rawThumb !== '' && (! $hasLocalLive || ! self::isDefaultSeededThumb($rawThumb));

        if ($hasCustomThumb) {
            $img = $formatAsset($rawThumb);

            return [
                'auto_live' => false,
                'live_url' => $liveUrl,
                'img' => $img,
                'og_img' => $img,
                'fallback' => $fallbackImg,
                'has_custom_thumb' => true,
            ];
        }

        if ($hasLocalLive) {
            $autoPath = $slug !== '' ? SYNCVIET_PUBLIC.'/uploads/demos/auto-'.$slug.'.webp' : '';
            $ogImg = ($autoPath !== '' && is_file($autoPath))
                ? '/uploads/demos/auto-'.$slug.'.webp?t='.(int) @filemtime($autoPath)
                : $fallbackImg;

            return [
                'auto_live' => true,
                'live_url' => $liveUrl,
                'img' => $ogImg,
                'og_img' => $ogImg,
                'fallback' => $fallbackImg,
                'has_custom_thumb' => false,
            ];
        }

        $img = $rawThumb !== '' ? $formatAsset($rawThumb) : $fallbackImg;

        return [
            'auto_live' => false,
            'live_url' => $liveUrl,
            'img' => $img,
            'og_img' => $img,
            'fallback' => $fallbackImg,
            'has_custom_thumb' => $rawThumb !== '' && ! self::isDefaultSeededThumb($rawThumb),
        ];
    }

    public static function renderLiveShot(string $liveUrl, bool $eager = false, string $fallbackImg = ''): string
    {
        $srcAttr = self::e($liveUrl);
        $eagerAttr = $eager ? ' data-eager="1"' : '';
        $fbAttr = $fallbackImg !== '' ? ' data-fallback-img="'.self::e($fallbackImg).'"' : '';

        return '<div class="sv-live-shot" data-live-src="'.$srcAttr.'"'.$eagerAttr.$fbAttr.' aria-hidden="true">'
            .'<iframe title="Xem trước giao diện" tabindex="-1" scrolling="no" sandbox="allow-scripts allow-same-origin"></iframe>'
            .'</div>';
    }

    public static function liveDemoDir(string $slug): string
    {
        return SYNCVIET_PUBLIC.'/live/'.$slug;
    }

    public static function liveAppDir(string $slug): string
    {
        return SYNCVIET_ROOT.'/live_apps/'.$slug;
    }

    /**
     * Self-heal DB `live_url` if a compiled/unpacked demo already exists on disk at `/live/<slug>/`
     * (e.g. if an earlier build succeeded on disk before an idle MySQL connection timed out).
     *
     * @param  array<string, mixed>  $demo
     */
    public static function syncInstalledLiveDemo(array &$demo): void
    {
        if (trim((string) ($demo['live_url'] ?? '')) !== '') {
            return;
        }
        $slug = (string) ($demo['slug'] ?? '');
        if ($slug === '' || ! preg_match('/^[a-z0-9-]+$/', $slug)) {
            return;
        }
        $dir = self::liveDemoDir($slug);
        if (is_file($dir.'/index.html') || is_file($dir.'/index.htm') || is_file($dir.'/index.php')) {
            $demo['live_url'] = '/live/'.$slug.'/';
            if (! empty($demo['id'])) {
                try {
                    Database::ensureConnected()
                        ->prepare("UPDATE demos SET live_url = ? WHERE id = ? AND (live_url IS NULL OR live_url = '')")
                        ->execute([$demo['live_url'], (int) $demo['id']]);
                } catch (\Throwable) {
                }
            }
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $demos
     */
    public static function syncInstalledLiveDemos(array &$demos): void
    {
        foreach ($demos as &$d) {
            if (is_array($d)) {
                self::syncInstalledLiveDemo($d);
            }
        }
        unset($d);
    }

    private static function normPath(string $p): string
    {
        return str_replace('\\', '/', $p);
    }

    private static function rcopyDir(string $src, string $dst): int
    {
        if (! is_dir($src)) {
            return 0;
        }
        @mkdir($dst, 0755, true);
        $count = 0;
        $it = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($src, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::SELF_FIRST
        );
        foreach ($it as $item) {
            $rel = ltrim(str_replace('\\', '/', substr($item->getPathname(), strlen($src))), '/');
            $target = $dst.'/'.$rel;
            if ($item->isDir()) {
                @mkdir($target, 0755, true);
            } elseif ($item->isFile()) {
                @mkdir(dirname($target), 0755, true);
                if (@copy($item->getPathname(), $target)) {
                    @chmod($target, 0644);
                    $count++;
                }
            }
        }

        return $count;
    }

    private static function rrmdir(string $dir): void
    {
        if (! is_dir($dir)) {
            return;
        }
        $it = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($it as $f) {
            $path = $f->getPathname();
            if ($f->isDir() && ! $f->isLink()) {
                if (! @rmdir($path)) {
                    @chmod($path, 0777);
                    @rmdir($path);
                }
            } else {
                if (! @unlink($path)) {
                    @chmod($path, 0777);
                    @unlink($path);
                }
            }
        }
        if (! @rmdir($dir)) {
            @chmod($dir, 0777);
            @rmdir($dir);
        }
    }

    public static function extractLiveSlug(string $liveUrl): string
    {
        $path = explode('?', trim($liveUrl), 2)[0];
        if (! str_starts_with($path, '/live/')) {
            return '';
        }
        $rest = trim(substr($path, strlen('/live/')), '/');
        $first = explode('/', $rest, 2)[0];

        return preg_match('/^[a-z0-9-]+$/', $first) ? $first : '';
    }

    /**
     * Build a globally unique versioned folder slug under /live/ for each uploaded package
     * (e.g. "lumi-beauty-v6b264e12a3f9") so browsers, LiteSpeed, CDNs, and screenshot services
     * can NEVER serve stale HTML, CSS, JS, or assets from a previously uploaded .zip.
     */
    public static function makeVersionedLiveSlug(string $demoSlug): string
    {
        $base = preg_replace('/[^a-z0-9-]+/', '-', strtolower(trim($demoSlug))) ?? '';
        $base = trim((string) preg_replace('/-+/', '-', $base), '-');
        if ($base === '') {
            $base = 'demo';
        }
        $base = rtrim(substr($base, 0, 160), '-');
        if ($base === '') {
            $base = 'demo';
        }
        $ver = dechex(time()).bin2hex(random_bytes(2));

        return $base.'-v'.$ver;
    }

    public static function removeDemoPackage(string $slug, bool $keepAutoCover = false): void
    {
        if ($slug !== '' && preg_match('/^[a-z0-9-]+$/', $slug)) {
            self::rrmdir(self::liveDemoDir($slug));
            self::rrmdir(self::liveAppDir($slug));
            if (! $keepAutoCover) {
                @unlink(SYNCVIET_PUBLIC.'/uploads/demos/auto-'.$slug.'.webp');
            }
            foreach (glob(SYNCVIET_PUBLIC.'/uploads/demos/snap-'.$slug.'-*') ?: [] as $oldSnap) {
                @unlink($oldSnap);
            }
        }
    }

    /**
     * Remove both legacy (/live/<slug>) and all versioned (/live/<slug>-v<hex>) packages for a demo slug,
     * optionally preserving one newly installed live folder ($keepLiveSlug).
     */
    public static function removeDemoPackagesForSlug(string $demoSlug, ?string $keepLiveSlug = null): void
    {
        $clean = trim($demoSlug);
        if ($clean === '' || ! preg_match('/^[a-z0-9-]+$/', $clean)) {
            return;
        }
        if ($keepLiveSlug === null || $keepLiveSlug !== $clean) {
            self::removeDemoPackage($clean, $keepLiveSlug !== null);
        }

        $prefix = rtrim(substr($clean, 0, 160), '-');
        if ($prefix === '') {
            return;
        }
        $pattern = '/^'.preg_quote($prefix, '/').'-v[0-9a-f]{6,16}$/';
        foreach ([SYNCVIET_PUBLIC.'/live', SYNCVIET_ROOT.'/live_apps'] as $rootDir) {
            if (! is_dir($rootDir)) {
                continue;
            }
            foreach (glob($rootDir.'/'.$prefix.'-v*') ?: [] as $candidate) {
                $name = basename($candidate);
                if ($keepLiveSlug !== null && $name === $keepLiveSlug) {
                    continue;
                }
                if (preg_match($pattern, $name)) {
                    self::rrmdir($candidate);
                }
            }
        }
    }

    public static function renameDemoPackage(string $oldSlug, string $newSlug): void
    {
        if ($oldSlug === $newSlug || ! preg_match('/^[a-z0-9-]+$/', $oldSlug.$newSlug)) {
            return;
        }
        $from = self::liveDemoDir($oldSlug);
        $to = self::liveDemoDir($newSlug);
        if (is_dir($from) && ! is_dir($to)) {
            @rename($from, $to);
            $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($to, \FilesystemIterator::SKIP_DOTS));
            foreach ($it as $f) {
                if (! $f->isFile() || $f->getSize() > 4 * 1024 * 1024) {
                    continue;
                }
                $ext = strtolower($f->getExtension());
                if (in_array($ext, ['html', 'htm', 'css', 'js', 'mjs', 'php'], true) || $f->getFilename() === '.htaccess') {
                    $c = (string) file_get_contents($f->getPathname());
                    if (str_contains($c, '/live/'.$oldSlug.'/')) {
                        file_put_contents($f->getPathname(), str_replace('/live/'.$oldSlug.'/', '/live/'.$newSlug.'/', $c));
                    }
                }
            }
        }
        $appFrom = self::liveAppDir($oldSlug);
        $appTo = self::liveAppDir($newSlug);
        if (is_dir($appFrom) && ! is_dir($appTo)) {
            @rename($appFrom, $appTo);
            $entry = $to.'/index.php';
            if (is_file($entry)) {
                $code = (string) file_get_contents($entry);
                $patched = str_replace(self::normPath($appFrom), self::normPath($appTo), $code);
                $patched = str_replace('/live/'.$oldSlug.'/', '/live/'.$newSlug.'/', $patched);
                file_put_contents($entry, $patched);
            }
            $ht = $to.'/.htaccess';
            if (is_file($ht)) {
                $htCode = (string) file_get_contents($ht);
                file_put_contents($ht, str_replace('/live/'.$oldSlug.'/', '/live/'.$newSlug.'/', $htCode));
            }
        }
    }

    private static function rewriteExtractedSubfolderPaths(string $pubDir, string $baseHref): void
    {
        if (! is_dir($pubDir)) {
            return;
        }

        $shouldPrefixPath = static function (string $rawRel) use ($pubDir, $baseHref): bool {
            if ($rawRel === '') {
                return true; // root "/" link -> "/live/<slug>/"
            }
            if (str_starts_with('/'.$rawRel, $baseHref)) {
                return false;
            }
            $clean = explode('?', explode('#', $rawRel, 2)[0], 2)[0];
            $clean = trim($clean, '/');
            if ($clean === '') {
                return true;
            }
            $firstSeg = explode('/', $clean, 2)[0];

            return $firstSeg !== '' && (
                file_exists($pubDir.'/'.$firstSeg)
                || file_exists($pubDir.'/'.$firstSeg.'.html')
                || file_exists($pubDir.'/'.$clean)
                || file_exists($pubDir.'/'.$clean.'.html')
            );
        };

        $it = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($pubDir, \FilesystemIterator::SKIP_DOTS)
        );

        $assetDirs = [];
        foreach (['_astro', 'assets', '_next', 'static', 'build', 'chunks'] as $ad) {
            if (is_dir($pubDir.'/'.$ad)) {
                $assetDirs[] = preg_quote($ad, '#');
            }
        }
        $assetDirRegex = $assetDirs !== [] ? implode('|', $assetDirs) : '';

        foreach ($it as $f) {
            if (! $f->isFile() || $f->getSize() > 4 * 1024 * 1024) {
                continue;
            }
            $ext = strtolower($f->getExtension());
            $path = $f->getPathname();

            if ($ext === 'html' || $ext === 'htm') {
                $html = (string) file_get_contents($path);
                if ($html === '') {
                    continue;
                }

                // 1) Rewrite src, href, poster, action="/..."
                $patched = preg_replace_callback(
                    '#(\b(?:src|href|poster|action)\s*=\s*["\'])/(?!/)([^"\']*)(["\'])#i',
                    static function (array $m) use ($baseHref, $shouldPrefixPath): string {
                        if ($shouldPrefixPath($m[2])) {
                            return $m[1].$baseHref.$m[2].$m[3];
                        }

                        return $m[0];
                    },
                    $html
                ) ?? $html;

                // 2) Rewrite srcset="/_astro/a.webp 1x, /_astro/b.webp 2x"
                $patched = preg_replace_callback(
                    '#(\b(?:srcset|imagesrcset)\s*=\s*["\'])([^"\']+)(["\'])#i',
                    static function (array $m) use ($baseHref, $shouldPrefixPath): string {
                        $parts = explode(',', $m[2]);
                        $changed = false;
                        foreach ($parts as &$part) {
                            $trimmed = trim($part);
                            if ($trimmed === '' || $trimmed[0] !== '/' || str_starts_with($trimmed, '//')) {
                                continue;
                            }
                            $tokens = preg_split('/\s+/', $trimmed, 2) ?: [$trimmed];
                            $urlPart = ltrim($tokens[0], '/');
                            if ($shouldPrefixPath($urlPart)) {
                                $part = $baseHref.$urlPart.(isset($tokens[1]) ? ' '.$tokens[1] : '');
                                $changed = true;
                            }
                        }
                        unset($part);

                        return $changed ? $m[1].implode(', ', $parts).$m[3] : $m[0];
                    },
                    $patched
                ) ?? $patched;

                // 3) Rewrite inline style url(/...)
                $patched = preg_replace_callback(
                    '#url\(\s*(["\']?)/(?!/)([^)"\']+)\1\s*\)#i',
                    static function (array $m) use ($baseHref, $shouldPrefixPath): string {
                        return $shouldPrefixPath($m[2]) ? 'url('.$m[1].$baseHref.$m[2].$m[1].')' : $m[0];
                    },
                    $patched
                ) ?? $patched;

                if ($patched !== $html) {
                    file_put_contents($path, $patched);
                }
            } elseif ($ext === 'css') {
                $css = (string) file_get_contents($path);
                if ($css === '') {
                    continue;
                }
                $patched = preg_replace_callback(
                    '#url\(\s*(["\']?)/(?!/)([^)"\']+)\1\s*\)#i',
                    static function (array $m) use ($baseHref, $shouldPrefixPath): string {
                        return $shouldPrefixPath($m[2]) ? 'url('.$m[1].$baseHref.$m[2].$m[1].')' : $m[0];
                    },
                    $css
                ) ?? $css;
                if ($patched !== $css) {
                    file_put_contents($path, $patched);
                }
            } elseif (($ext === 'js' || $ext === 'mjs') && $assetDirRegex !== '') {
                $js = (string) file_get_contents($path);
                if ($js === '') {
                    continue;
                }
                $patched = preg_replace(
                    '#(["\'`])/('.$assetDirRegex.')/#',
                    '$1'.$baseHref.'$2/',
                    $js
                ) ?? $js;
                if ($patched !== $js) {
                    file_put_contents($path, $patched);
                }
            }
        }
    }

    /** @var array<string, array{path_prefix: string, node_options: string, cli_flags: string}> */
    private static array $nodeRuntimeCache = [];

    /**
     * Locate all available Node.js + npm toolchains across Hostinger CloudLinux (/opt/alt/alt-nodejs*), NVM, Linux, and Windows.
     * Prioritizes LTS releases (Node 22 -> 20 -> 24 -> 18) for maximum stability under CloudLinux LVE memory/thread limits.
     *
     * @return list<array{node: string, npm: string, bin_dir: string, label: string}>
     */
    private static function detectNodeToolchains(): array
    {
        $isWin = DIRECTORY_SEPARATOR === '\\';
        $candidates = [];

        $rankVersionDir = static function (array $dirs): array {
            $priority = [22 => 10, 20 => 20, 24 => 30, 18 => 40, 16 => 50];
            usort($dirs, static function (string $a, string $b) use ($priority): int {
                $va = preg_match('/(?:alt-nodejs|\/v)(\d+)/i', $a, $ma) ? (int) $ma[1] : 0;
                $vb = preg_match('/(?:alt-nodejs|\/v)(\d+)/i', $b, $mb) ? (int) $mb[1] : 0;
                $pa = $priority[$va] ?? (100 - min($va, 99));
                $pb = $priority[$vb] ?? (100 - min($vb, 99));

                return $pa !== $pb ? ($pa <=> $pb) : strnatcasecmp($b, $a);
            });

            return $dirs;
        };

        if ($isWin) {
            $pf = getenv('ProgramFiles') ?: 'C:\\Program Files';
            $candidates[] = $pf.'\\nodejs';
            $appdata = getenv('APPDATA');
            if (is_string($appdata) && $appdata !== '') {
                foreach ($rankVersionDir(glob($appdata.'\\nvm\\v*') ?: []) as $d) {
                    $candidates[] = $d;
                }
            }
        } else {
            // Hostinger CloudLinux Node.js Selector packages (prefer LTS Node 22 -> 20 -> 24 -> 18)
            $altDirs = $rankVersionDir(glob('/opt/alt/alt-nodejs*/root/usr/bin') ?: []);
            foreach ($altDirs as $d) {
                $candidates[] = $d;
            }
            $home = getenv('HOME') ?: (function_exists('posix_getpwuid') && function_exists('posix_geteuid') ? ((posix_getpwuid(posix_geteuid())['dir'] ?? '')) : '');
            if ($home !== '') {
                $nvmDirs = $rankVersionDir(glob($home.'/.nvm/versions/node/v*/bin') ?: []);
                foreach ($nvmDirs as $d) {
                    $candidates[] = $d;
                }
            }
            $candidates[] = '/usr/local/bin';
            $candidates[] = '/usr/bin';
        }

        $pathEnv = getenv('PATH') ?: '';
        foreach (explode(PATH_SEPARATOR, $pathEnv) as $p) {
            $p = trim($p);
            if ($p !== '') {
                $candidates[] = $p;
            }
        }

        $found = [];
        $seen = [];
        foreach ($candidates as $dir) {
            $nodeBin = $dir.DIRECTORY_SEPARATOR.($isWin ? 'node.exe' : 'node');
            $npmBin = $dir.DIRECTORY_SEPARATOR.($isWin ? 'npm.cmd' : 'npm');
            if (is_file($nodeBin) && is_file($npmBin)) {
                $realKey = strtolower((string) (@realpath($nodeBin) ?: $nodeBin));
                if (isset($seen[$realKey])) {
                    continue;
                }
                $seen[$realKey] = true;
                $label = preg_match('/alt-nodejs(\d+)/i', $dir, $m) ? 'alt-nodejs'.$m[1] : basename(dirname($dir)).'/'.basename($dir);
                $found[] = ['node' => $nodeBin, 'npm' => $npmBin, 'bin_dir' => $dir, 'label' => $label];
            }
        }

        return $found;
    }

    private static function canRunShellProcess(): bool
    {
        if (! function_exists('proc_open')) {
            return false;
        }
        $disabled = array_map('trim', explode(',', strtolower((string) ini_get('disable_functions'))));

        return ! in_array('proc_open', $disabled, true);
    }

    /**
     * Quick raw command runner used only to probe Node CLI capabilities safely.
     *
     * @param  array<string, string>|null  $env
     * @return array{0: int, 1: string}
     */
    private static function execRawProcess(string $cmd, string $cwd, ?array $env = null): array
    {
        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];
        $proc = @proc_open($cmd, $descriptors, $pipes, $cwd, $env);
        if (! is_resource($proc)) {
            return [1, 'proc_open failed'];
        }
        fclose($pipes[0]);
        $stdout = (string) stream_get_contents($pipes[1]);
        $stderr = (string) stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $code = proc_close($proc);

        return [$code, trim($stdout."\n".$stderr)];
    }

    /**
     * Prepare CloudLinux-safe preload script, NODE_OPTIONS, and V8 Wasm memory/thread wrapper shim for a Node toolchain.
     *
     * @param  array{node: string, npm: string, bin_dir: string, label: string}  $tool
     * @return array{path_prefix: string, node_options: string, cli_flags: string}
     */
    private static function prepareCloudLinuxNodeRuntime(array $tool): array
    {
        $cacheKey = $tool['node'];
        if (isset(self::$nodeRuntimeCache[$cacheKey])) {
            return self::$nodeRuntimeCache[$cacheKey];
        }

        $cacheRoot = SYNCVIET_ROOT.'/storage/npm_cache';
        if (! is_dir($cacheRoot)) {
            @mkdir($cacheRoot, 0755, true);
        }

        // Preload script forces os.cpus() -> 1 CPU and os.availableParallelism() -> 1 (including ESM named imports!)
        // Prevents Vite/Astro/Rollup/Terser/Tailwind/Next from spawning 64-128 workers on many-core CloudLinux servers.
        $preloadFile = $cacheRoot.'/cloudlinux-preload.cjs';
        $preloadCode = <<<'JS'
'use strict';
try {
  const os = require('os');
  const Module = require('module');
  const origCpus = os.cpus.bind(os);
  os.cpus = function () {
    const list = origCpus();
    if (Array.isArray(list) && list.length > 0) return [list[0]];
    return [{ model: 'CPU', speed: 2400, times: { user: 0, nice: 0, sys: 0, idle: 0, irq: 0 } }];
  };
  if (typeof os.availableParallelism === 'function') {
    os.availableParallelism = function () { return 1; };
  }
  if (typeof Module.syncBuiltinESMExports === 'function') {
    Module.syncBuiltinESMExports();
  }
} catch (_) {}
JS;
        if (! is_file($preloadFile) || (string) @file_get_contents($preloadFile) !== $preloadCode) {
            @file_put_contents($preloadFile, $preloadCode);
        }

        // Probe supported NODE_OPTIONS flags on this specific Node binary
        [, $helpOut] = self::execRawProcess(escapeshellarg($tool['node']).' --help', $cacheRoot);
        $opts = [];
        if (is_file($preloadFile)) {
            // Forward slashes required so Node's NODE_OPTIONS parser doesn't strip Windows backslashes
            $opts[] = '--require="'.self::normPath($preloadFile).'"';
        }
        $opts[] = '--max-old-space-size=512';
        if (str_contains($helpOut, '--v8-pool-size')) {
            $opts[] = '--v8-pool-size=1';
        }
        // Crucial on CloudLinux RLIMIT_AS: disables V8's 10 GB virtual memory guard cage per WebAssembly instance!
        if (str_contains($helpOut, '--disable-wasm-trap-handler')) {
            $opts[] = '--disable-wasm-trap-handler';
        }
        if (str_contains($helpOut, '--disable-sigusr1')) {
            $opts[] = '--disable-sigusr1';
        }
        $nodeOptions = implode(' ', $opts);

        // Probe CLI-only V8 flags to shrink Wasm JIT code reservation (from 1024 MB -> 64 MB) and Wasm compilation threads (128 -> 1)
        $cliFlags = '';
        $candidateFlagSets = [
            '--wasm-num-compilation-tasks=1 --wasm-max-code-space-size-mb=64 --wasm-max-committed-code-mb=128 --wasm-enforce-bounds-checks',
            '--wasm-num-compilation-tasks=1 --wasm-enforce-bounds-checks',
        ];
        foreach ($candidateFlagSets as $flagSet) {
            [$testCode] = self::execRawProcess(escapeshellarg($tool['node']).' '.$flagSet.' -e "1"', $cacheRoot);
            if ($testCode === 0) {
                $cliFlags = $flagSet;
                break;
            }
        }

        $pathPrefix = $tool['bin_dir'];
        if (DIRECTORY_SEPARATOR !== '\\' && $cliFlags !== '') {
            $shimDir = $cacheRoot.'/bin_'.substr(md5($tool['node'].'|'.$cliFlags), 0, 8);
            if (! is_dir($shimDir)) {
                @mkdir($shimDir, 0755, true);
            }
            $shimNode = $shimDir.'/node';
            $shimScript = "#!/bin/sh\nexec ".escapeshellarg($tool['node']).' '.$cliFlags." \"\$@\"\n";
            if (! is_file($shimNode) || (string) @file_get_contents($shimNode) !== $shimScript) {
                @file_put_contents($shimNode, $shimScript);
                @chmod($shimNode, 0755);
            }
            [$shimTestCode] = self::execRawProcess(escapeshellarg($shimNode).' -e "1"', $cacheRoot);
            if ($shimTestCode === 0) {
                $pathPrefix = $shimDir.PATH_SEPARATOR.$tool['bin_dir'];
            }
        }

        return self::$nodeRuntimeCache[$cacheKey] = [
            'path_prefix' => $pathPrefix,
            'node_options' => $nodeOptions,
            'cli_flags' => $cliFlags,
        ];
    }

    /**
     * Run a shell command with CloudLinux-safe virtual memory & thread limits and return [exitCode, output].
     *
     * @param  array{node: string, npm: string, bin_dir: string, label: string}  $tool
     * @return array{0: int, 1: string}
     */
    private static function runBuildCommand(string $cmd, string $cwd, array $tool): array
    {
        $cacheRoot = SYNCVIET_ROOT.'/storage/npm_cache';
        if (! is_dir($cacheRoot)) {
            @mkdir($cacheRoot, 0755, true);
        }

        $runtime = self::prepareCloudLinuxNodeRuntime($tool);

        $env = [];
        foreach ($_ENV as $k => $v) {
            if (is_string($k) && is_scalar($v)) {
                $env[$k] = (string) $v;
            }
        }
        foreach (['SystemRoot', 'COMSPEC', 'PATHEXT', 'WINDIR', 'TEMP', 'TMP', 'USERPROFILE', 'APPDATA', 'LOCALAPPDATA', 'PATH'] as $winKey) {
            $val = getenv($winKey);
            if (is_string($val) && $val !== '') {
                $env[$winKey] = $val;
            }
        }

        $origPath = $env['PATH'] ?? (getenv('PATH') ?: '/usr/local/bin:/usr/bin:/bin');
        $env['PATH'] = $runtime['path_prefix'].PATH_SEPARATOR.$origPath;
        $env['HOME'] = $cacheRoot;
        $env['npm_config_cache'] = $cacheRoot.'/_npm';
        $env['npm_config_update_notifier'] = 'false';
        $env['npm_config_fund'] = 'false';
        $env['npm_config_audit'] = 'false';
        $env['npm_config_jobs'] = '2';
        $env['npm_config_maxsockets'] = '12';
        $env['npm_config_progress'] = 'false';
        $env['npm_config_loglevel'] = 'error';
        // CloudLinux LVE safe virtual-memory & concurrency limits:
        // MALLOC_ARENA_MAX=2 prevents glibc from reserving 8*CPU_CORES*64MB (>4 GB) virtual address space on 64/128-core hosts!
        $env['MALLOC_ARENA_MAX'] = '2';
        $env['UV_THREADPOOL_SIZE'] = '1';
        $env['GOMAXPROCS'] = '1';
        $env['GOMEMLIMIT'] = '256MiB';
        $env['RAYON_NUM_THREADS'] = '1';
        $env['TOKIO_WORKER_THREADS'] = '1';
        $env['SHARP_CONCURRENCY'] = '1';
        $env['VIPS_CONCURRENCY'] = '1';
        $env['OMP_NUM_THREADS'] = '1';
        $env['NODE_OPTIONS'] = $runtime['node_options'];
        $env['CI'] = '1';
        $env['ASTRO_TELEMETRY_DISABLED'] = '1';
        $env['NEXT_TELEMETRY_DISABLED'] = '1';
        $env['NUXT_TELEMETRY_DISABLED'] = '1';
        $env['DISABLE_OPENCOLLECTIVE'] = '1';
        $env['ADBLOCK'] = '1';

        return self::execRawProcess($cmd, $cwd, $env);
    }

    private static function resolveNodeBinScript(string $workDir, string $pkgName, string $binName): ?string
    {
        $pkgFile = $workDir.'/node_modules/'.$pkgName.'/package.json';
        if (! is_file($pkgFile)) {
            return null;
        }
        $meta = json_decode((string) file_get_contents($pkgFile), true);
        if (! is_array($meta) || empty($meta['bin'])) {
            return null;
        }
        $rel = is_string($meta['bin'])
            ? $meta['bin']
            : (is_array($meta['bin']) && isset($meta['bin'][$binName]) && is_string($meta['bin'][$binName]) ? $meta['bin'][$binName] : null);
        if ($rel === null || $rel === '') {
            return null;
        }
        $full = $workDir.'/node_modules/'.$pkgName.'/'.ltrim($rel, './');

        return is_file($full) ? $full : null;
    }

    private static function formatBuildErrorSnippet(string $out, int $maxLen = 850): string
    {
        $clean = preg_replace('/\x1B\[[0-9;]*[a-zA-Z]/', '', $out) ?? $out;
        $clean = trim(preg_replace("/(\r?\n){3,}/", "\n\n", $clean) ?? $clean);
        if ($clean === '') {
            return '(không có log đầu ra)';
        }
        if (mb_strlen($clean) <= $maxLen) {
            return $clean;
        }

        return mb_substr($clean, 0, 440).' ... '.mb_substr($clean, -380);
    }

    private static function patchAstroNoopImageService(string $workDir): bool
    {
        foreach (['astro.config.mjs', 'astro.config.js', 'astro.config.ts', 'astro.config.cjs'] as $cfgFile) {
            $cfgPath = $workDir.'/'.$cfgFile;
            if (! is_file($cfgPath)) {
                continue;
            }
            $code = (string) file_get_contents($cfgPath);
            if (preg_match('/\bimage\s*:/', $code)) {
                return false;
            }
            $inject = "image: { service: { entrypoint: 'astro/assets/services/noop' } }, ";
            $patched = preg_replace('/(defineConfig\s*\(\s*\{)/', '$1 '.$inject, $code, 1, $count1) ?? $code;
            if ($count1 === 0) {
                $patched = preg_replace('/(export\s+default\s*\{)/', '$1 '.$inject, $code, 1, $count2) ?? $code;
                if ($count2 === 0) {
                    return false;
                }
            }
            file_put_contents($cfgPath, $patched);

            return true;
        }

        return false;
    }

    /**
     * @param  array{node: string, npm: string, bin_dir: string, label: string}  $tool
     */
    private static function makeFrontendBuildCommand(string $workDir, string $buildScript, array $tool): string
    {
        $runtime = self::prepareCloudLinuxNodeRuntime($tool);
        $nodePrefix = escapeshellarg($tool['node']).($runtime['cli_flags'] !== '' ? ' '.$runtime['cli_flags'] : '');

        // Direct node invocation saves an entire parent `npm` V8 process (~4 GB pointer cage + 5 threads) and skips slow typecheckers
        if (preg_match('/^\s*(?:(?:npx\s+)?astro\s+check\s*&&\s*)?(?:npx\s+)?astro\s+build\b(.*)$/i', $buildScript, $m)) {
            $astroJs = self::resolveNodeBinScript($workDir, 'astro', 'astro');
            if ($astroJs !== null) {
                $extra = trim($m[1]);

                return $nodePrefix.' '.escapeshellarg($astroJs).' build'.($extra !== '' ? ' '.$extra : '');
            }
        }
        if (preg_match('/^\s*(?:(?:npx\s+)?(?:vue-)?tsc(?:\s+-[a-z0-9-]+)*\s*&&\s*)?(?:npx\s+)?vite\s+build\b(.*)$/i', $buildScript, $m)) {
            $viteJs = self::resolveNodeBinScript($workDir, 'vite', 'vite');
            if ($viteJs !== null) {
                $extra = trim($m[1]);

                return $nodePrefix.' '.escapeshellarg($viteJs).' build'.($extra !== '' ? ' '.$extra : '');
            }
        }

        return escapeshellarg($tool['npm']).' run build';
    }

    /**
     * Build an unbuilt Node frontend project (Astro, Vite, React, Vue, Svelte, Next static) into static HTML/CSS/JS.
     *
     * @return array{ok: bool, dist_dir?: string, error?: string}
     */
    private static function autoBuildNodeFrontend(string $workDir): array
    {
        if (! is_file($workDir.'/package.json')) {
            return ['ok' => false, 'error' => 'Missing package.json'];
        }
        if (! self::canRunShellProcess()) {
            return ['ok' => false, 'error' => 'Hosting hiện đang tắt hàm proc_open trong PHP. Hãy bật proc_open trong PHP Configuration (hPanel) hoặc chạy npm run build trên máy rồi nén thư mục dist/.'];
        }
        $toolchains = self::detectNodeToolchains();
        if ($toolchains === []) {
            return ['ok' => false, 'error' => 'Máy chủ không có sẵn Node.js để tự biên dịch dự án này. Hãy chạy npm install && npm run build trên máy tính rồi nén thư mục dist/ (hoặc build/out).'];
        }

        $pkgJson = json_decode((string) file_get_contents($workDir.'/package.json'), true);
        if (! is_array($pkgJson) || empty($pkgJson['scripts']['build'])) {
            return ['ok' => false, 'error' => 'package.json không có lệnh "build".'];
        }

        @ignore_user_abort(true);
        @set_time_limit(300);

        // Release PHP session file lock & idle MySQL connection while npm install + build run (30-90s),
        // preventing Hostinger MySQL `wait_timeout` (Error 2006: MySQL server has gone away -> HTTP 500) and tab blocking!
        if (session_status() === PHP_SESSION_ACTIVE) {
            @session_write_close();
        }
        Database::reset();

        // Normalize ThemeWagon / GitHub Pages hardcoded "homepage" or "base: '/repo-name'" to '/' before building
        if (! empty($pkgJson['homepage'])) {
            unset($pkgJson['homepage']);
            file_put_contents($workDir.'/package.json', json_encode($pkgJson, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        }
        foreach (['astro.config.mjs', 'astro.config.js', 'astro.config.ts', 'astro.config.cjs', 'vite.config.mjs', 'vite.config.js', 'vite.config.ts', 'vite.config.cjs'] as $cfgFile) {
            $cfgPath = $workDir.'/'.$cfgFile;
            if (is_file($cfgPath)) {
                $cfgCode = (string) file_get_contents($cfgPath);
                $patchedCfg = preg_replace('/(\bbase\s*:\s*)(["\'])[^"\']*\2/', "$1'/'", $cfgCode) ?? $cfgCode;
                if ($patchedCfg !== $cfgCode) {
                    file_put_contents($cfgPath, $patchedCfg);
                }
            }
        }

        // If Next.js project without output: 'export', patch next.config.* for static export when possible
        foreach (['next.config.mjs', 'next.config.js', 'next.config.ts'] as $nc) {
            $ncPath = $workDir.'/'.$nc;
            if (is_file($ncPath)) {
                $ncCode = (string) file_get_contents($ncPath);
                if (! str_contains($ncCode, 'output:') && ! str_contains($ncCode, "'output'") && ! str_contains($ncCode, '"output"')) {
                    $ncCode = preg_replace('/(nextConfig\s*(?::[^=]+)?=\s*\{)/', "$1\n  output: 'export', images: { unoptimized: true },", $ncCode, 1) ?? $ncCode;
                    $ncCode = preg_replace('/(export\s+default\s*\{)/', "$1\n  output: 'export', images: { unoptimized: true },", $ncCode, 1) ?? $ncCode;
                    $ncCode = preg_replace('/(module\.exports\s*=\s*\{)/', "$1\n  output: 'export', images: { unoptimized: true },", $ncCode, 1) ?? $ncCode;
                    file_put_contents($ncPath, $ncCode);
                }
            }
        }

        // Step 1: npm install (with fallback to alternate Node toolchain if primary fails)
        $activeTool = $toolchains[0];
        $code1 = 1;
        $out1 = '';
        foreach (array_slice($toolchains, 0, 2) as $candidateTool) {
            $activeTool = $candidateTool;
            [$code1, $out1] = self::runBuildCommand(
                escapeshellarg($candidateTool['npm']).' install --include=dev --legacy-peer-deps --no-audit --no-fund --no-progress --loglevel=error --prefer-offline',
                $workDir,
                $candidateTool
            );
            if ($code1 === 0) {
                break;
            }
        }
        if ($code1 !== 0) {
            return ['ok' => false, 'error' => 'Không thể cài đặt gói npm trên server ('.$activeTool['label'].'): '.self::formatBuildErrorSnippet($out1)];
        }

        // Step 2: Build static bundle (with Astro passthrough image fallback & alternate Node toolchain fallback)
        $buildScript = (string) $pkgJson['scripts']['build'];
        $buildCmd = self::makeFrontendBuildCommand($workDir, $buildScript, $activeTool);
        [$code2, $out2] = self::runBuildCommand($buildCmd, $workDir, $activeTool);

        if ($code2 !== 0 && self::patchAstroNoopImageService($workDir)) {
            [$code2, $out2] = self::runBuildCommand($buildCmd, $workDir, $activeTool);
        }

        if ($code2 !== 0 && count($toolchains) > 1) {
            foreach ($toolchains as $altTool) {
                if ($altTool['node'] === $activeTool['node']) {
                    continue;
                }
                $altCmd = self::makeFrontendBuildCommand($workDir, $buildScript, $altTool);
                [$altCode, $altOut] = self::runBuildCommand($altCmd, $workDir, $altTool);
                if ($altCode === 0) {
                    $code2 = 0;
                    $out2 = $altOut;
                    $activeTool = $altTool;
                    break;
                }
                $out2 = $altOut !== '' ? $altOut : $out2;
                $activeTool = $altTool;
            }
        }

        if ($code2 !== 0) {
            return ['ok' => false, 'error' => 'Lỗi khi biên dịch dự án ('.$activeTool['label'].'): '.self::formatBuildErrorSnippet($out2)];
        }

        foreach (['dist/client', 'dist/spa', 'dist/browser', 'dist', 'out', 'build', '.output/public'] as $cand) {
            $full = $workDir.'/'.$cand;
            if (is_dir($full) && (is_file($full.'/index.html') || is_file($full.'/index.htm'))) {
                return ['ok' => true, 'dist_dir' => $full];
            }
            // Angular dist/<project-name>/browser/index.html or dist/<project-name>/index.html
            if ($cand === 'dist' && is_dir($full)) {
                foreach (glob($full.'/*/browser/index.html') ?: glob($full.'/*/index.html') ?: [] as $idxFile) {
                    return ['ok' => true, 'dist_dir' => dirname($idxFile)];
                }
            }
        }

        return ['ok' => false, 'error' => 'Đã chạy npm run build nhưng không tìm thấy thư mục đầu ra tĩnh (dist/build/out) chứa index.html.'];
    }

    private static function buildExplorerEntryPhp(string $appDir, string $slug): string
    {
        $safeApp = var_export(self::normPath($appDir), true);
        $safeSlug = var_export($slug, true);

        return <<<PHP
<?php
declare(strict_types=1);
\$root = {$safeApp};
\$slug = {$safeSlug};
if (!is_dir(\$root)) { http_response_code(404); exit('Demo directory missing.'); }

\$blockedPattern = '#(^|/)(\\.env|\\.git|config\\.php|.*secret.*|.*credential.*|.*private.*key.*)|\\.(sqlite3?|db|sql|pem|key|pfx|p12|log|zip|tar|gz|exe|dll|so|phar)\$#i';
\$files = [];
\$readme = '';
\$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(\$root, FilesystemIterator::SKIP_DOTS));
foreach (\$it as \$f) {
    if (!\$f->isFile() || \$f->getSize() > 524288) continue;
    \$rel = ltrim(str_replace('\\\\', '/', substr(\$f->getPathname(), strlen(\$root))), '/');
    if (preg_match(\$blockedPattern, \$rel)) continue;
    \$files[] = \$rel;
    if (\$readme === '' && strtolower(\$rel) === 'readme.md') {
        \$readme = (string) file_get_contents(\$f->getPathname());
    }
}
sort(\$files, SORT_NATURAL | SORT_FLAG_CASE);

\$exts = array_count_values(array_map(fn(\$p) => strtolower(pathinfo(\$p, PATHINFO_EXTENSION)), \$files));
\$stack = [];
if (isset(\$exts['tsx']) || isset(\$exts['jsx'])) \$stack[] = 'React / JSX';
if (isset(\$exts['vue'])) \$stack[] = 'Vue';
if (isset(\$exts['ts'])) \$stack[] = 'TypeScript';
if (isset(\$exts['js'])) \$stack[] = 'JavaScript';
if (isset(\$exts['py'])) \$stack[] = 'Python';
if (isset(\$exts['php'])) \$stack[] = 'PHP';
if (isset(\$exts['dart'])) \$stack[] = 'Flutter / Dart';
if (isset(\$exts['cs'])) \$stack[] = 'C# / .NET';
if (isset(\$exts['java']) || isset(\$exts['kt'])) \$stack[] = 'Java / Kotlin';
if (isset(\$exts['go'])) \$stack[] = 'Go';
if (isset(\$exts['rs'])) \$stack[] = 'Rust';
if (isset(\$exts['css']) || isset(\$exts['scss'])) \$stack[] = 'CSS / UI';
if (\$stack === []) \$stack[] = 'Source Package';

\$selected = isset(\$_GET['f']) && is_string(\$_GET['f']) && in_array(\$_GET['f'], \$files, true)
    ? \$_GET['f']
    : (\$files[0] ?? '');
\$code = '';
if (\$selected !== '' && is_file(\$root.'/'.\$selected)) {
    \$raw = (string) file_get_contents(\$root.'/'.\$selected);
    \$code = mb_check_encoding(\$raw, 'UTF-8') ? \$raw : '[Binary / Non-UTF8 file]';
}
\$e = static fn(string \$s): string => htmlspecialchars(\$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>Live Source Preview — <?= \$e(\$slug) ?></title>
<style>
*{box-sizing:border-box}body{margin:0;font:13.5px/1.6 system-ui,-apple-system,sans-serif;background:#111311;color:#E8E6DF;height:100vh;display:flex;flex-direction:column}
header{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:10px 18px;background:#181B18;border-bottom:1px solid #2A2E2A}
.badges{display:flex;flex-wrap:wrap;gap:6px}.badge{padding:3px 9px;border-radius:5px;background:rgba(138,212,178,.14);color:#8AD4B2;font:600 11.5px/1.3 ui-monospace,monospace}
.layout{flex:1;display:grid;grid-template-columns:280px minmax(0,1fr);min-height:0}
aside{border-right:1px solid #2A2E2A;overflow:auto;padding:10px;background:#141714}
aside a{display:block;padding:6px 10px;border-radius:6px;color:#A9A89E;text-decoration:none;font:12.5px/1.4 ui-monospace,monospace;word-break:break-all}
aside a:hover{background:#1F241F;color:#fff}aside a.on{background:#165B40;color:#fff;font-weight:600}
main{overflow:auto;padding:20px 24px}
.filebar{display:flex;justify-content:space-between;align-items:center;padding-bottom:10px;margin-bottom:14px;border-bottom:1px solid #2A2E2A;font:600 12.5px ui-monospace,monospace;color:#8AD4B2}
pre{margin:0;padding:16px;border-radius:10px;background:#0C0E0C;border:1px solid #242824;overflow:auto;font:12.5px/1.65 ui-monospace,SFMono-Regular,Consolas,monospace;color:#E4E2DA;tab-size:2}
.readme{margin-bottom:20px;padding:16px 18px;border-radius:10px;background:#181B18;border:1px solid #2A2E2A;white-space:pre-wrap;font-size:13.5px;color:#CFCBC0}
@media(max-width:768px){.layout{grid-template-columns:1fr}aside{max-height:190px;border-right:0;border-bottom:1px solid #2A2E2A}}
</style>
</head>
<body>
<header>
  <div><strong style="font-size:14px">Dự án: <?= \$e(\$slug) ?></strong> <span style="color:#8F8E84;margin-left:8px">(<?= count(\$files) ?> tệp mã nguồn)</span></div>
  <div class="badges"><?php foreach (\$stack as \$st): ?><span class="badge"><?= \$e(\$st) ?></span><?php endforeach; ?></div>
</header>
<div class="layout">
  <aside>
    <?php foreach (\$files as \$f): ?>
      <a href="?f=<?= urlencode(\$f) ?>" class="<?= \$f === \$selected ? 'on' : '' ?>"><?= \$e(\$f) ?></a>
    <?php endforeach; ?>
  </aside>
  <main>
    <?php if (\$readme !== '' && !isset(\$_GET['f'])): ?>
      <div class="readme"><strong>README.md</strong><hr style="border:0;border-top:1px solid #2A2E2A;margin:10px 0"><?= \$e(mb_substr(\$readme, 0, 4000)) ?></div>
    <?php endif; ?>
    <?php if (\$selected !== ''): ?>
      <div class="filebar"><span><?= \$e(\$selected) ?></span><span>UTF-8</span></div>
      <pre><code><?= \$e(\$code) ?></code></pre>
    <?php endif; ?>
  </main>
</div>
</body>
</html>
PHP;
    }

    /**
     * Unpack ANY project .zip so visitors can interact with it at /live/<slug>/.
     *
     * @return array{ok: bool, error?: string, url?: string, files?: int, size?: int, mode?: string, label?: string}
     */
    public static function installDemoPackage(array $file, string $slug, ?string $coverSlug = null): array
    {
        if (! preg_match('/^[a-z0-9-]+$/', $slug)) {
            return ['ok' => false, 'error' => 'Slug không hợp lệ.'];
        }
        $uploadErr = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($uploadErr !== UPLOAD_ERR_OK || ! is_uploaded_file((string) ($file['tmp_name'] ?? ''))) {
            $errMsg = match ($uploadErr) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Tệp tải lên vượt quá giới hạn dung lượng của máy chủ PHP (upload_max_filesize / post_max_size).',
                UPLOAD_ERR_PARTIAL => 'Tệp tải lên bị gián đoạn giữa chừng. Vui lòng thử tải lại.',
                UPLOAD_ERR_NO_TMP_DIR => 'Máy chủ thiếu thư mục tạm để nhận tệp tải lên.',
                UPLOAD_ERR_CANT_WRITE => 'Máy chủ không thể ghi tệp tải lên xuống ổ đĩa.',
                default => 'Tải tệp thất bại (kiểm tra giới hạn upload_max_filesize / post_max_size trên hosting).',
            };

            return ['ok' => false, 'error' => $errMsg];
        }
        if ((int) $file['size'] > self::DEMO_MAX_ZIP) {
            return ['ok' => false, 'error' => 'Tệp quá lớn (tối đa '.(self::DEMO_MAX_ZIP / 1048576).' MB).'];
        }

        $uploadExt = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));

        // Direct single-file upload support: .tsx / .jsx (React) or .html / .htm (Static) without needing to zip!
        if (in_array($uploadExt, ['tsx', 'jsx', 'html', 'htm'], true)) {
            $liveRoot = SYNCVIET_PUBLIC.'/live';
            if (! is_dir($liveRoot) && ! @mkdir($liveRoot, 0755, true)) {
                return ['ok' => false, 'error' => 'Không tạo được thư mục /live (kiểm tra quyền ghi).'];
            }
            $rawCode = (string) @file_get_contents((string) $file['tmp_name']);
            if (trim($rawCode) === '') {
                return ['ok' => false, 'error' => 'Tệp tải lên bị rỗng.'];
            }
            $tmpPub = $liveRoot.'/.tmp-'.$slug.'-'.bin2hex(random_bytes(4));
            @mkdir($tmpPub, 0755, true);
            $baseHref = '/live/'.$slug.'/';
            if (in_array($uploadExt, ['tsx', 'jsx'], true)) {
                $entryFile = 'app.'.$uploadExt;
                file_put_contents($tmpPub.'/'.$entryFile, $rawCode);
                file_put_contents($tmpPub.'/index.html', self::buildReactSingleRunnerHtml($entryFile, $rawCode, $slug));
                $singleLabel = 'React Live ('.$uploadExt.')';
                $singleMode = 'react_single';
            } else {
                file_put_contents($tmpPub.'/index.html', $rawCode);
                $singleLabel = 'HTML Tĩnh';
                $singleMode = 'web_root';
            }
            self::rrmdir(self::liveAppDir($slug));
            $finalPub = self::liveDemoDir($slug);
            self::rrmdir($finalPub);
            if (! @rename($tmpPub, $finalPub)) {
                self::rrmdir($tmpPub);

                return ['ok' => false, 'error' => 'Không thể kích hoạt thư mục /live/'.$slug.'.'];
            }

            return [
                'ok' => true,
                'url' => $baseHref,
                'files' => $singleMode === 'react_single' ? 2 : 1,
                'size' => strlen($rawCode),
                'mode' => $singleMode,
                'label' => $singleLabel,
            ];
        }

        if ($uploadExt !== 'zip') {
            return ['ok' => false, 'error' => 'Chỉ chấp nhận định dạng .zip, .tsx, .jsx hoặc .html'];
        }
        if (! class_exists(\ZipArchive::class)) {
            return ['ok' => false, 'error' => 'Máy chủ chưa bật PHP ZipArchive.'];
        }

        $zip = new \ZipArchive();
        if ($zip->open((string) $file['tmp_name']) !== true) {
            return ['ok' => false, 'error' => 'Không mở được file zip (file bị hỏng hoặc có mật khẩu).'];
        }

        $entries = [];
        $total = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $st = $zip->statIndex($i);
            if ($st === false) {
                continue;
            }
            $name = str_replace('\\', '/', (string) $st['name']);
            if ($name === '' || str_ends_with($name, '/')) {
                continue;
            }
            if (str_starts_with($name, '/') || preg_match('#(^|/)\.\.(/|$)#', $name) || preg_match('#^[A-Za-z]:#', $name)) {
                $zip->close();

                return ['ok' => false, 'error' => 'File zip chứa đường dẫn không an toàn.'];
            }
            if (array_intersect(explode('/', $name), self::DEMO_SKIP_SEGMENTS) !== []) {
                continue;
            }
            $base = basename($name);
            if ($base === '.DS_Store' || $base === 'Thumbs.db') {
                continue;
            }
            $total += (int) $st['size'];
            $entries[] = ['name' => $name, 'size' => (int) $st['size']];
            if (count($entries) > self::DEMO_MAX_FILES || $total > self::DEMO_MAX_UNPACKED) {
                $zip->close();

                return ['ok' => false, 'error' => 'Dự án vượt giới hạn an toàn (tối đa '.self::DEMO_MAX_FILES.' file / '.(self::DEMO_MAX_UNPACKED / 1048576).' MB sau giải nén).'];
            }
        }

        if ($entries === []) {
            $zip->close();

            return ['ok' => false, 'error' => 'File zip trống hoặc chỉ chứa thư mục tạm.'];
        }

        $set = array_flip(array_column($entries, 'name'));
        $readZipText = static function (string $entryName) use ($zip): string {
            $s = $zip->getFromName($entryName, 16384);

            return is_string($s) ? $s : '';
        };

        $mode = 'explorer';
        $modeLabel = 'Source Preview';
        $rootPrefix = '';
        $publicSubdir = '';
        $customEntryFile = '';

        // Tier A: Pre-built frontend output folders (dist/, build/, out/, .output/public/)
        $buildCandidates = [];
        foreach ($entries as $en) {
            if (preg_match('#^(.*?)(dist|build|out|\.output/public)/index\.html?$#i', $en['name'], $m)) {
                $buildDir = $m[1].$m[2].'/';
                $buildCandidates[substr_count($buildDir, '/')] = $buildDir;
            }
        }
        if ($buildCandidates !== []) {
            ksort($buildCandidates);
            $mode = 'spa_build';
            $modeLabel = 'Frontend Build (SPA/Static)';
            $rootPrefix = reset($buildCandidates);
        }

        // Tier B: PHP Frameworks with public/index.php or public_html/index.php
        if ($mode === 'explorer') {
            $fwCandidates = [];
            foreach ($entries as $en) {
                if (preg_match('#^(.*?)(public|public_html)/index\.php$#i', $en['name'], $m)) {
                    $p = $m[1];
                    $pubFolder = $m[2];
                    if (isset($set[$p.'composer.json']) || isset($set[$p.'artisan']) || self::hasPrefixInList($entries, $p.'app/')) {
                        $fwCandidates[substr_count($p, '/')] = [$p, $pubFolder];
                    }
                }
            }
            if ($fwCandidates !== []) {
                ksort($fwCandidates);
                [$rootPrefix, $publicSubdir] = reset($fwCandidates);
                $mode = 'framework_php';
                $modeLabel = 'PHP Framework / MVC';
            }
        }

        // Tier B2: Unbuilt Node.js Frontend (Astro, Vite, React, Vue, Next.js, Svelte, Nuxt, Angular...) -> auto npm install && npm run build
        if ($mode === 'explorer') {
            $nodeCandidates = [];
            foreach ($entries as $en) {
                if (strtolower(basename($en['name'])) === 'package.json') {
                    $rawPkg = $zip->getFromName($en['name']);
                    $pkgData = is_string($rawPkg) ? json_decode($rawPkg, true) : null;
                    if (! is_array($pkgData) || empty($pkgData['scripts']['build'])) {
                        continue;
                    }
                    $allDeps = array_merge(
                        is_array($pkgData['dependencies'] ?? null) ? $pkgData['dependencies'] : [],
                        is_array($pkgData['devDependencies'] ?? null) ? $pkgData['devDependencies'] : []
                    );
                    $depNames = implode(' ', array_keys($allDeps)).' '.(string) $pkgData['scripts']['build'];
                    if (preg_match('/\b(astro|vite|next|react-scripts|react|vue|nuxt|svelte|@angular\/core|webpack|parcel|gatsby|tailwindcss)\b/i', $depNames)) {
                        $dir = str_contains($en['name'], '/') ? substr($en['name'], 0, strrpos($en['name'], '/') + 1) : '';
                        $nodeCandidates[substr_count($dir, '/')] = $dir;
                    }
                }
            }
            if ($nodeCandidates !== []) {
                ksort($nodeCandidates);
                $rootPrefix = reset($nodeCandidates);
                $mode = 'node_build';
                $modeLabel = 'Auto-Built Node Frontend (Astro/Vite/React)';
            }
        }

        // Tier C: Python Flask / Django templates (templates/*.html alongside .py + static/)
        if ($mode === 'explorer' && self::hasExtInList($entries, 'py')) {
            foreach ($entries as $en) {
                if (preg_match('#^(.*?)templates/([^/]+\.html?)$#i', $en['name'], $m)) {
                    $mode = 'flask_template';
                    $modeLabel = 'Python Web Template';
                    $rootPrefix = $m[1];
                    $customEntryFile = 'templates/'.$m[2];
                    if (strtolower($m[2]) === 'index.html') {
                        break;
                    }
                }
            }
        }

        // Tier D: Standard Web Root (index.php, index.html, index.htm — excluding unbuilt Vite JSX/TSX stubs)
        if ($mode === 'explorer') {
            $stdCandidates = [];
            foreach ($entries as $en) {
                $b = strtolower(basename($en['name']));
                if (in_array($b, ['index.php', 'index.html', 'index.htm'], true)) {
                    $dir = str_contains($en['name'], '/') ? substr($en['name'], 0, strrpos($en['name'], '/') + 1) : '';
                    if ($b !== 'index.php' && isset($set[$dir.'package.json'])) {
                        $snippet = $readZipText($en['name']);
                        if (preg_match('#src\s*=\s*["\']/?src/[^"\']+\.(tsx|jsx|ts|vue)["\']#i', $snippet)) {
                            continue;
                        }
                    }
                    $depth = substr_count($en['name'], '/');
                    $score = $depth * 10 + ($b === 'index.php' ? 0 : 1);
                    $stdCandidates[$score] = [$dir, $b];
                }
            }
            if ($stdCandidates !== []) {
                ksort($stdCandidates);
                [$rootPrefix, $entryBase] = reset($stdCandidates);
                $mode = 'web_root';
                $modeLabel = $entryBase === 'index.php' ? 'PHP Application' : 'HTML / JS Website';
            }
        }

        // Tier E: Any non-index .html / .htm / .php file (e.g. home.html, landing.html, trang-chu.php)
        if ($mode === 'explorer') {
            $anyWeb = [];
            foreach ($entries as $en) {
                $b = basename($en['name']);
                $ext = strtolower(pathinfo($b, PATHINFO_EXTENSION));
                if (in_array($ext, ['html', 'htm', 'php'], true)) {
                    $dir = str_contains($en['name'], '/') ? substr($en['name'], 0, strrpos($en['name'], '/') + 1) : '';
                    $depth = substr_count($en['name'], '/');
                    $prefer = preg_match('/^(home|default|main|landing|app|demo)/i', $b) ? 0 : 5;
                    $anyWeb[$depth * 10 + $prefer] = [$dir, $b];
                }
            }
            if ($anyWeb !== []) {
                ksort($anyWeb);
                [$rootPrefix, $customEntryFile] = reset($anyWeb);
                $mode = 'web_custom_entry';
                $modeLabel = 'Web UI ('.$customEntryFile.')';
            }
        }

        // Tier E2: Standalone React .tsx / .jsx component (no package.json & no index.html — e.g. single-file React landing page)
        if ($mode === 'explorer') {
            $reactCandidates = [];
            foreach ($entries as $en) {
                $b = basename($en['name']);
                $ext = strtolower(pathinfo($b, PATHINFO_EXTENSION));
                if (in_array($ext, ['tsx', 'jsx'], true)) {
                    $dir = str_contains($en['name'], '/') ? substr($en['name'], 0, strrpos($en['name'], '/') + 1) : '';
                    $depth = substr_count($en['name'], '/');
                    $prefer = preg_match('/^(app|index|main|page|home|landing)/i', $b) ? 0 : 5;
                    $reactCandidates[$depth * 10 + $prefer] = [$dir, $b];
                }
            }
            if ($reactCandidates !== []) {
                ksort($reactCandidates);
                [$rootPrefix, $customEntryFile] = reset($reactCandidates);
                $mode = 'react_single';
                $modeLabel = 'React Live ('.$customEntryFile.')';
            }
        }

        // Tier F: Universal Source Explorer fallback
        if ($mode === 'explorer') {
            $topDirs = [];
            foreach ($entries as $en) {
                $seg = explode('/', $en['name'], 2);
                $topDirs[$seg[0]] = count($seg) > 1;
            }
            if (count($topDirs) === 1 && reset($topDirs) === true) {
                $rootPrefix = array_key_first($topDirs).'/';
            }
        }

        $liveRoot = SYNCVIET_PUBLIC.'/live';
        if (! is_dir($liveRoot) && ! @mkdir($liveRoot, 0755, true)) {
            $zip->close();

            return ['ok' => false, 'error' => 'Không tạo được thư mục /live (kiểm tra quyền ghi).'];
        }
        $appRoot = SYNCVIET_ROOT.'/live_apps';
        $rand = bin2hex(random_bytes(4));
        $tmpPub = $liveRoot.'/.tmp-'.$slug.'-'.$rand;
        $tmpApp = $appRoot.'/.tmp-'.$slug.'-'.$rand;
        @mkdir($tmpPub, 0755, true);
        if (in_array($mode, ['framework_php', 'node_build', 'explorer'], true)) {
            @mkdir($tmpApp, 0755, true);
        }

        $cleanup = static function () use ($tmpPub, $tmpApp): void {
            self::rrmdir($tmpPub);
            self::rrmdir($tmpApp);
        };

        $written = 0;
        $bytes = 0;
        foreach ($entries as $en) {
            $name = $en['name'];
            if ($rootPrefix !== '' && ! str_starts_with($name, $rootPrefix)) {
                continue;
            }
            $rel = substr($name, strlen($rootPrefix));
            if ($rel === '') {
                continue;
            }

            if ($mode === 'framework_php') {
                $pubPre = $publicSubdir.'/';
                if (str_starts_with($rel, $pubPre)) {
                    $dest = $tmpPub.'/'.substr($rel, strlen($pubPre));
                } else {
                    $dest = $tmpApp.'/'.$rel;
                }
            } elseif ($mode === 'explorer' || $mode === 'node_build') {
                $dest = $tmpApp.'/'.$rel;
            } else {
                $dest = $tmpPub.'/'.$rel;
            }

            $dir = dirname($dest);
            if (! is_dir($dir)) {
                @mkdir($dir, 0755, true);
            }
            $in = $zip->getStream($name);
            $out = $in ? @fopen($dest, 'wb') : false;
            if (! $in || ! $out) {
                if ($in) {
                    fclose($in);
                }
                $zip->close();
                $cleanup();

                return ['ok' => false, 'error' => 'Lỗi khi giải nén tệp '.$rel];
            }
            while (! feof($in)) {
                $chunk = fread($in, 65536);
                if ($chunk === false) {
                    break;
                }
                $bytes += strlen($chunk);
                if ($bytes > self::DEMO_MAX_UNPACKED) {
                    fclose($in);
                    fclose($out);
                    $zip->close();
                    $cleanup();

                    return ['ok' => false, 'error' => 'Dự án vượt dung lượng tối đa sau giải nén.'];
                }
                fwrite($out, $chunk);
            }
            fclose($in);
            fclose($out);
            @chmod($dest, 0644);
            $written++;
        }
        $zip->close();

        $baseHref = '/live/'.$slug.'/';
        $finalPub = self::liveDemoDir($slug);
        $finalApp = self::liveAppDir($slug);

        if ($mode === 'node_build') {
            $buildRes = self::autoBuildNodeFrontend($tmpApp);
            if (! $buildRes['ok'] || empty($buildRes['dist_dir'])) {
                $cleanup();

                return ['ok' => false, 'error' => (string) ($buildRes['error'] ?? 'Không thể tự biên dịch dự án Node.js.')];
            }
            $written = self::rcopyDir($buildRes['dist_dir'], $tmpPub);
            // Delete build workspace & node_modules immediately to save hosting disk/inodes!
            self::rrmdir($tmpApp);
            self::rewriteExtractedSubfolderPaths($tmpPub, $baseHref);
            if (! is_file($tmpPub.'/.htaccess')) {
                $ht = "<IfModule mod_rewrite.c>\nRewriteEngine On\nRewriteBase {$baseHref}\nRewriteCond %{REQUEST_FILENAME} -f [OR]\nRewriteCond %{REQUEST_FILENAME} -d\nRewriteRule ^ - [L]\nRewriteRule ^ index.html [L]\n</IfModule>\n";
                file_put_contents($tmpPub.'/.htaccess', $ht);
            }
        } elseif ($mode === 'spa_build') {
            self::rewriteExtractedSubfolderPaths($tmpPub, $baseHref);
            if (! is_file($tmpPub.'/.htaccess')) {
                $ht = "<IfModule mod_rewrite.c>\nRewriteEngine On\nRewriteBase {$baseHref}\nRewriteCond %{REQUEST_FILENAME} -f [OR]\nRewriteCond %{REQUEST_FILENAME} -d\nRewriteRule ^ - [L]\nRewriteRule ^ index.html [L]\n</IfModule>\n";
                file_put_contents($tmpPub.'/.htaccess', $ht);
            }
        } elseif ($mode === 'framework_php') {
            foreach (['storage/framework/cache/data', 'storage/framework/sessions', 'storage/framework/views', 'storage/logs', 'bootstrap/cache', 'var/cache', 'var/log'] as $d) {
                if (! is_dir($tmpApp.'/'.$d)) {
                    @mkdir($tmpApp.'/'.$d, 0775, true);
                }
            }
            $entry = $tmpPub.'/index.php';
            if (is_file($entry)) {
                $abs = self::normPath($finalApp);
                $code = (string) file_get_contents($entry);
                $code = preg_replace('/dirname\(\s*__DIR__\s*\)/', "'".$abs."'", $code) ?? $code;
                $code = preg_replace('/__DIR__\s*\.\s*([\'"])\/\.\.\//', '$1'.$abs.'/', $code) ?? $code;
                file_put_contents($entry, $code);
            }
            $ht = "<IfModule mod_rewrite.c>\nRewriteEngine On\nRewriteBase {$baseHref}\nRewriteCond %{REQUEST_FILENAME} !-d\nRewriteCond %{REQUEST_FILENAME} !-f\nRewriteRule ^ index.php [L]\n</IfModule>\n";
            file_put_contents($tmpPub.'/.htaccess', $ht);
        } elseif ($mode === 'web_root') {
            self::rewriteExtractedSubfolderPaths($tmpPub, $baseHref);
        } elseif ($mode === 'web_custom_entry') {
            self::rewriteExtractedSubfolderPaths($tmpPub, $baseHref);
            $entryExt = strtolower(pathinfo($customEntryFile, PATHINFO_EXTENSION));
            if (in_array($entryExt, ['html', 'htm'], true) && ! str_contains($customEntryFile, '/') && is_file($tmpPub.'/'.$customEntryFile) && ! is_file($tmpPub.'/index.html')) {
                // Serve static custom HTML directly as index.html (200 OK, zero 302 redirect & zero query-string loss)
                @copy($tmpPub.'/'.$customEntryFile, $tmpPub.'/index.html');
            } else {
                $safeTarget = addslashes($customEntryFile);
                $redirPhp = "<?php\n"
                    ."header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');\n"
                    ."header('Pragma: no-cache');\n"
                    ."\$qs = (string) (\$_SERVER['QUERY_STRING'] ?? '');\n"
                    ."\$loc = './{$safeTarget}' . (\$qs !== '' ? (str_contains('{$safeTarget}', '?') ? '&' : '?') . \$qs : '');\n"
                    ."header('Location: ' . \$loc, true, 302);\n"
                    ."exit;\n";
                file_put_contents($tmpPub.'/index.php', $redirPhp);
            }
        } elseif ($mode === 'react_single') {
            $entryPath = $tmpPub.'/'.$customEntryFile;
            $rawReact = is_file($entryPath) ? (string) file_get_contents($entryPath) : '';
            file_put_contents($tmpPub.'/index.html', self::buildReactSingleRunnerHtml($customEntryFile, $rawReact, $slug));
        } elseif ($mode === 'flask_template') {
            $tplPath = $tmpPub.'/'.$customEntryFile;
            $tpl = is_file($tplPath) ? (string) file_get_contents($tplPath) : '';
            $tpl = preg_replace('#\{\{\s*url_for\(\s*[\'"]static[\'"]\s*,\s*filename\s*=\s*[\'"]([^\'"]+)[\'"]\s*\)\s*\}\}#', $baseHref.'static/$1', $tpl) ?? $tpl;
            $tpl = preg_replace('#\{%\s*static\s+[\'"]([^\'"]+)[\'"]\s*%\}#', $baseHref.'static/$1', $tpl) ?? $tpl;
            $tpl = preg_replace('#\{%.*?%\}#s', '', $tpl) ?? $tpl;
            file_put_contents($tmpPub.'/index.html', $tpl);
            self::rewriteExtractedSubfolderPaths($tmpPub, $baseHref);
            file_put_contents($tmpPub.'/.htaccess', "<FilesMatch \"\\.(py|pyc|pyo|sqlite3?|db|env)$\">\nRequire all denied\n</FilesMatch>\n");
        } elseif ($mode === 'explorer') {
            file_put_contents($tmpPub.'/index.php', self::buildExplorerEntryPhp($finalApp, $slug));
        }

        if (in_array($mode, ['framework_php', 'explorer'], true)) {
            @mkdir(dirname($finalApp), 0755, true);
            self::rrmdir($finalApp);
            if (! @rename($tmpApp, $finalApp)) {
                $cleanup();

                return ['ok' => false, 'error' => 'Không thể lưu mã nguồn ứng dụng vào live_apps/'.$slug.'.'];
            }
        } else {
            self::rrmdir($finalApp);
        }

        self::rrmdir($finalPub);
        if (! @rename($tmpPub, $finalPub)) {
            $cleanup();

            return ['ok' => false, 'error' => 'Không thể kích hoạt thư mục /live/'.$slug.'.'];
        }

        $finalCoverSlug = $coverSlug ?? $slug;
        @unlink(SYNCVIET_PUBLIC.'/uploads/demos/auto-'.$finalCoverSlug.'.webp');
        self::extractAutoCoverFromDir($finalPub, $finalCoverSlug);

        return [
            'ok' => true,
            'url' => $baseHref,
            'files' => $written,
            'size' => $bytes,
            'mode' => $mode,
            'label' => $modeLabel,
        ];
    }

    /**
     * Build a zero-server-overhead instant React + TypeScript + Tailwind live runner (index.html)
     * for standalone .tsx / .jsx demo files (automatically resolves react, lucide-react, framer-motion, etc. via esm.sh).
     */
    private static function buildReactSingleRunnerHtml(string $entryFile, string $sourceCode, string $slug): string
    {
        $imports = [
            'react' => 'https://esm.sh/react@18.3.1',
            'react-dom' => 'https://esm.sh/react-dom@18.3.1',
            'react-dom/client' => 'https://esm.sh/react-dom@18.3.1/client',
            'react/jsx-runtime' => 'https://esm.sh/react@18.3.1/jsx-runtime',
        ];

        // Auto-discover any third-party npm packages imported in the .tsx/.jsx file (e.g. lucide-react, framer-motion, recharts, clsx...)
        if (preg_match_all('/(?:import|export)\s+(?:[^;\'"]+?\s+from\s+)?[\'"]([a-zA-Z0-9@][a-zA-Z0-9._\/-]*)[\'"]/', $sourceCode, $m)) {
            foreach (array_unique($m[1]) as $pkg) {
                if (isset($imports[$pkg]) || str_starts_with($pkg, '.') || str_starts_with($pkg, '/')) {
                    continue;
                }
                $imports[$pkg] = 'https://esm.sh/'.$pkg.'?external=react,react-dom&deps=react@18.3.1,react-dom@18.3.1';
            }
        }

        $importMapJson = json_encode(['imports' => $imports], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) ?: '{}';
        $entryJson = json_encode('./'.ltrim($entryFile, './'), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '"./app.tsx"';
        $fileNameJson = json_encode(basename($entryFile), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '"app.tsx"';
        $title = htmlspecialchars(ucwords(str_replace('-', ' ', $slug)), ENT_QUOTES, 'UTF-8');

        return <<<HTML
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
  <title>{$title} — Bản chạy thử SyncViet</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://unpkg.com/@babel/standalone@7.26.4/babel.min.js"></script>
  <script type="importmap">
{$importMapJson}
  </script>
  <style>
    html, body { margin: 0; padding: 0; min-height: 100%; }
    #sv-react-boot {
      min-height: 100vh; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 12px;
      font-family: system-ui, -apple-system, sans-serif; color: #334155; background: #F7F6F2;
    }
    .sv-spin {
      width: 28px; height: 28px; border: 3px solid #CBD5E1; border-top-color: #165B40;
      border-radius: 50%; animation: svSpin .75s linear infinite;
    }
    @keyframes svSpin { to { transform: rotate(360deg); } }
    #sv-react-err {
      max-width: 720px; margin: 40px auto; padding: 20px 24px; border-radius: 12px;
      background: #FEF2F2; border: 1px solid #FECACA; color: #991B1B; font-family: ui-monospace, monospace; font-size: 13px; white-space: pre-wrap;
    }
  </style>
</head>
<body>
  <div id="root">
    <div id="sv-react-boot">
      <div class="sv-spin"></div>
      <div style="font-size:13.5px;font-weight:600">Đang khởi chạy giao diện mẫu...</div>
    </div>
  </div>
  <script type="module">
    import React from 'react';
    import { createRoot } from 'react-dom/client';

    window.React = React;

    async function boot() {
      const rootEl = document.getElementById('root');
      try {
        const res = await fetch({$entryJson});
        if (!res.ok) throw new Error('Không tải được tệp nguồn (' + res.status + ')');
        const source = await res.text();
        if (!window.Babel) throw new Error('Không tải được trình biên dịch giao diện (Babel).');

        const compiled = window.Babel.transform(source, {
          filename: {$fileNameJson},
          presets: [
            ['react', { runtime: 'classic' }],
            ['typescript', { isTSX: true, allExtensions: true }]
          ],
          sourceType: 'module'
        });

        const blob = new Blob([compiled.code], { type: 'text/javascript;charset=utf-8' });
        const modUrl = URL.createObjectURL(blob);
        const mod = await import(modUrl);
        URL.revokeObjectURL(modUrl);

        let App = mod.default;
        if (typeof App !== 'function') {
          for (const key of Object.keys(mod)) {
            if (typeof mod[key] === 'function' && /^[A-Z]/.test(key)) {
              App = mod[key];
              break;
            }
          }
        }
        if (typeof App !== 'function') {
          throw new Error('Không tìm thấy thành phần giao diện mặc định (export default) trong tệp React.');
        }

        createRoot(rootEl).render(React.createElement(App));
      } catch (err) {
        console.error(err);
        rootEl.innerHTML = '<div id="sv-react-err"><strong>Lỗi khởi chạy bản mẫu React:</strong>\\n\\n' + String(err && err.message ? err.message : err) + '</div>';
      }
    }
    boot();
  </script>
</body>
</html>
HTML;
    }

    /**
     * Best-effort extract an OG/preview/hero image from the unpacked live directory into `/uploads/demos/auto-<slug>.webp`
     * for social sharing (`og:image`) when Admin leaves thumbnail in Auto mode.
     */
    private static function extractAutoCoverFromDir(string $pubDir, string $slug): void
    {
        if (! is_dir($pubDir) || ! function_exists('imagewebp')) {
            return;
        }
        $candidatePath = '';

        // 1) Check index.html og:image / twitter:image pointing to a local file
        foreach (['index.html', 'index.htm'] as $idxName) {
            $idxFile = $pubDir.'/'.$idxName;
            if (! is_file($idxFile)) {
                continue;
            }
            $html = (string) @file_get_contents($idxFile, false, null, 0, 65536);
            if (preg_match('/<meta[^>]+(?:property|name)=["\'](?:og:image|twitter:image)["\'][^>]+content=["\']([^"\']+)["\']/i', $html, $m)
                || preg_match('/<meta[^>]+content=["\']([^"\']+)["\'][^>]+(?:property|name)=["\'](?:og:image|twitter:image)["\']/i', $html, $m)) {
                $ref = trim($m[1]);
                $prefix = '/live/'.$slug.'/';
                if (str_starts_with($ref, $prefix)) {
                    $ref = substr($ref, strlen($prefix));
                }
                $ref = ltrim(explode('?', $ref, 2)[0], './');
                if ($ref !== '' && ! preg_match('#^https?://#i', $ref) && is_file($pubDir.'/'.$ref)) {
                    $candidatePath = $pubDir.'/'.$ref;
                    break;
                }
            }
        }

        // 2) Scan for screenshot / preview / cover / hero image inside unpacked directory
        if ($candidatePath === '') {
            $bestScore = -1;
            $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($pubDir, \FilesystemIterator::SKIP_DOTS));
            foreach ($it as $f) {
                if (! $f->isFile()) {
                    continue;
                }
                $sz = $f->getSize();
                if ($sz < 8192 || $sz > 5 * 1024 * 1024) {
                    continue;
                }
                $ext = strtolower($f->getExtension());
                if (! in_array($ext, ['png', 'jpg', 'jpeg', 'webp'], true)) {
                    continue;
                }
                $base = strtolower($f->getBasename('.'.$ext));
                if (preg_match('/(favicon|icon|logo|avatar|apple-touch|android-chrome)/', $base)) {
                    continue;
                }
                $score = 10;
                if (preg_match('/(screenshot|preview|thumb|og[-_]?image|cover)/', $base)) {
                    $score = 100;
                } elseif (preg_match('/(hero|banner|showcase|mockup|home|landing|about)/', $base)) {
                    $score = 60;
                }
                if ($score > $bestScore) {
                    $info = @getimagesize($f->getPathname());
                    if ($info !== false && ($info[0] ?? 0) >= 360 && ($info[1] ?? 0) >= 200) {
                        $bestScore = $score;
                        $candidatePath = $f->getPathname();
                        if ($score === 100) {
                            break;
                        }
                    }
                }
            }
        }

        if ($candidatePath === '') {
            return;
        }
        $info = @getimagesize($candidatePath);
        if ($info === false) {
            return;
        }
        $mime = (string) ($info['mime'] ?? '');
        $src = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($candidatePath),
            'image/png' => @imagecreatefrompng($candidatePath),
            'image/webp' => @imagecreatefromwebp($candidatePath),
            default => false,
        };
        if ($src === false) {
            return;
        }
        $w = (int) $info[0];
        $h = (int) $info[1];
        $target = $src;
        if ($w > 1280) {
            $nw = 1280;
            $nh = max(1, (int) round(($h * $nw) / $w));
            $resized = @imagecreatetruecolor($nw, $nh);
            if ($resized !== false) {
                imagealphablending($resized, false);
                imagesavealpha($resized, true);
                imagecopyresampled($resized, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
                imagedestroy($src);
                $target = $resized;
            }
        }
        $uploadDir = SYNCVIET_PUBLIC.'/uploads/demos';
        if (! is_dir($uploadDir)) {
            @mkdir($uploadDir, 0755, true);
        }
        @imagepalettetotruecolor($target);
        @imagewebp($target, $uploadDir.'/auto-'.$slug.'.webp', 84);
        imagedestroy($target);
    }

    /**
     * @param list<array{name: string, size: int}> $entries
     */
    private static function hasPrefixInList(array $entries, string $prefix): bool
    {
        foreach ($entries as $en) {
            if (str_starts_with($en['name'], $prefix)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param list<array{name: string, size: int}> $entries
     */
    private static function hasExtInList(array $entries, string $ext): bool
    {
        foreach ($entries as $en) {
            if (strtolower(pathinfo($en['name'], PATHINFO_EXTENSION)) === $ext) {
                return true;
            }
        }

        return false;
    }

    public static function sanitizeUrl(?string $url): string
    {
        $trimmed = trim((string) ($url ?? ''));
        if ($trimmed === '' || preg_match('/[\r\n\0]/', $trimmed)) {
            return '';
        }

        if (preg_match('/^(?:javascript|data|vbscript|file):/i', $trimmed)) {
            return '';
        }

        if (str_starts_with($trimmed, '/')) {
            if (str_starts_with($trimmed, '//') || str_contains($trimmed, '\\')) {
                return '';
            }

            return $trimmed;
        }

        if (preg_match('/^https?:\/\//i', $trimmed)) {
            return $trimmed;
        }

        return 'https://'.$trimmed;
    }

    /**
     * @return list<string>
     */
    public static function decodeStringList(?string $json): array
    {
        if (! is_string($json) || trim($json) === '') {
            return [];
        }

        $decoded = json_decode($json, true);
        if (! is_array($decoded)) {
            return [];
        }

        $out = [];
        foreach ($decoded as $item) {
            if (is_string($item) && trim($item) !== '') {
                $out[] = trim($item);
            }
        }

        return $out;
    }

    /**
     * Split a raw admin price input into display main text + billing unit (defaulting to "/ năm" for numeric prices):
     * - Empty -> ['main' => 'Liên hệ báo giá', 'unit' => '', 'is_numeric' => false]
     * - Range (e.g. "500000 - 1000000") -> ['main' => '500.000 - 1.000.000đ', 'unit' => '/ năm', 'is_numeric' => true]
     * - Single numeric (e.g. "650000", "Từ 1200000") -> ['main' => '650.000đ', 'unit' => '/ năm', 'is_numeric' => true]
     * - Explicit period (e.g. "650000 / 2 năm", "200000 / tháng") -> preserves custom unit
     * - Non-numeric text (e.g. "Liên hệ báo giá") -> no "/ năm" appended
     *
     * @return array{main: string, unit: string, is_numeric: bool}
     */
    public static function splitPublicPrice(?string $raw = null): array
    {
        $clean = trim((string) ($raw ?? ''));
        if ($clean === '') {
            return ['main' => 'Liên hệ báo giá', 'unit' => '', 'is_numeric' => false];
        }

        // Extract optional explicit period suffix like "/ năm", "/ 2 năm", "/ tháng", "/ quý", "/ gói"
        $explicitUnit = '';
        $work = $clean;
        if (preg_match('/\s*\/\s*(\d*\s*(?:năm|tháng|quý|tuần|ngày|gói|lần|dự án))\s*$/iu', $work, $um)) {
            $unitText = preg_replace('/\s+/u', ' ', trim($um[1])) ?? trim($um[1]);
            $explicitUnit = '/ '.mb_strtolower($unitText, 'UTF-8');
            $work = trim(substr($work, 0, -strlen($um[0])));
        }

        // 1. Price range separated by "-" or "–" (e.g. "500000 - 1000000", "Từ 500.000đ - 1.000.000đ")
        if (preg_match('/^([^\d]*?)(\d[\d.,\s]*)\s*(?:đ|₫|vnd|vnđ)?\s*[-–—]\s*(\d[\d.,\s]*)\s*(?:đ|₫|vnd|vnđ)?$/iu', $work, $m)) {
            $prefix = trim($m[1]);
            $minDigits = preg_replace('/[^\d]/', '', $m[2]) ?? '';
            $maxDigits = preg_replace('/[^\d]/', '', $m[3]) ?? '';
            if ($minDigits !== '' && $maxDigits !== '' && ctype_digit($minDigits) && ctype_digit($maxDigits)) {
                $formatted = number_format((int) $minDigits, 0, ',', '.').' - '.number_format((int) $maxDigits, 0, ',', '.').'đ';
                $main = $prefix !== '' ? $prefix.' '.$formatted : $formatted;

                return [
                    'main' => $main,
                    'unit' => $explicitUnit !== '' ? $explicitUnit : '/ năm',
                    'is_numeric' => true,
                ];
            }
        }

        // 2. Single price with optional prefix (e.g. "500000", "8.500.000 đ", "Từ 18000000")
        if (preg_match('/^([^\d]*?)(\d[\d.,\s]*)\s*(?:đ|₫|vnd|vnđ)?$/iu', $work, $m)) {
            $prefix = trim($m[1]);
            $digits = preg_replace('/[^\d]/', '', $m[2]) ?? '';
            if ($digits !== '' && ctype_digit($digits)) {
                $formatted = number_format((int) $digits, 0, ',', '.').'đ';
                $main = $prefix !== '' ? $prefix.' '.$formatted : $formatted;

                return [
                    'main' => $main,
                    'unit' => $explicitUnit !== '' ? $explicitUnit : '/ năm',
                    'is_numeric' => true,
                ];
            }
        }

        // 3. Fallback: normalize trailing currency markers
        $normalized = preg_replace('/(?<=\d)\s*(?:đ|₫|vnd|vnđ)\b/iu', 'đ', $work) ?? $work;
        $normalized = preg_replace('/(?<=\d)\s*(?:đ|₫)(?!\p{L})/iu', 'đ', $normalized) ?? $normalized;
        $normalized = trim($normalized);

        $hasDigits = preg_match('/\d/', $normalized) === 1;
        $hasPeriodWord = preg_match('/\b(năm|tháng|quý|tuần|ngày|trọn đời|vĩnh viễn|lần|gói)\b/iu', $normalized) === 1;

        if ($explicitUnit !== '') {
            return ['main' => $normalized, 'unit' => $explicitUnit, 'is_numeric' => $hasDigits];
        }
        if ($hasDigits && ! $hasPeriodWord) {
            return ['main' => $normalized, 'unit' => '/ năm', 'is_numeric' => true];
        }

        return ['main' => $normalized, 'unit' => '', 'is_numeric' => $hasDigits];
    }

    /**
     * Plain-text price label for metadata, JSON feeds, admin tables, and hero captions.
     */
    public static function publicPriceLabel(?string $raw = null): string
    {
        $parts = self::splitPublicPrice($raw);

        return $parts['unit'] !== '' ? $parts['main'].' '.$parts['unit'] : $parts['main'];
    }

    /**
     * Extract starting numeric price in VND (or null if contact-for-quote).
     */
    public static function extractPriceAmount(?string $raw = null): ?int
    {
        $clean = trim((string) ($raw ?? ''));
        if ($clean === '') {
            return null;
        }
        // Strip trailing billing period like "/ 2 năm" so "2" isn't confused with price
        $work = preg_replace('/\s*\/\s*\d*\s*(?:năm|tháng|quý|tuần|ngày|gói|lần|dự án)\s*$/iu', '', $clean) ?? $clean;
        if (preg_match('/(\d[\d.,\s]*)/', $work, $m)) {
            $digits = preg_replace('/[^\d]/', '', $m[1]) ?? '';
            if ($digits !== '' && ctype_digit($digits)) {
                $val = (int) $digits;

                return $val > 0 ? $val : null;
            }
        }

        return null;
    }

    /**
     * Standard price filter & sort options shared across Home and Demo catalog filter bars.
     *
     * @return list<array{key: string, label: string, divider?: bool}>
     */
    public static function demoPriceFilterOptions(): array
    {
        return [
            ['key' => 'all', 'label' => 'Tất cả mức giá'],
            ['key' => 'under-1m', 'label' => 'Dưới 1 triệu / năm'],
            ['key' => '1m-3m', 'label' => '1 – 3 triệu / năm'],
            ['key' => 'over-3m', 'label' => 'Trên 3 triệu / năm'],
            ['key' => 'contact', 'label' => 'Liên hệ báo giá'],
            ['key' => 'asc', 'label' => 'Giá thấp → cao', 'divider' => true],
            ['key' => 'desc', 'label' => 'Giá cao → thấp'],
        ];
    }

    /**
     * Styled HTML price markup with a crisp "/ năm" period pill for public UI cards & detail specs.
     */
    public static function renderPublicPrice(?string $raw = null): string
    {
        $parts = self::splitPublicPrice($raw);
        if ($parts['unit'] === '') {
            return '<span class="sv-price is-text"><span class="sv-price-num">'.self::e($parts['main']).'</span></span>';
        }

        return '<span class="sv-price">'
            .'<span class="sv-price-num">'.self::e($parts['main']).'</span>'
            .'<span class="sv-price-unit">'.self::e($parts['unit']).'</span>'
            .'</span>';
    }

    public static function scrubPublicPriceText(string $text): string
    {
        $out = preg_replace('/\s*\(\d[\d,.\s–-]*triệu\)/iu', '', $text) ?? $text;

        return self::vietnamizePublicText($out);
    }

    /**
     * Replace common English tech/marketing loanwords in seeded DB content with natural Vietnamese equivalents on public UI.
     */
    public static function vietnamizePublicText(string $text): string
    {
        if ($text === '') {
            return '';
        }
        $replacements = [
            '/Bàn giao toàn bộ mã nguồn sạch\s*&\s*tài liệu vận hành/iu' => 'SyncViet trực tiếp lưu trữ, sao lưu định kỳ & hỗ trợ vận hành',
            '/\bAura Commerce\b/iu' => 'Mẫu Thời Trang',
            '/\bNexaHub\b/iu' => 'Chợ Sản Phẩm Số',
            '/\bLumina Dental\b/iu' => 'Nha Khoa & Thẩm Mỹ',
            '/\bVesta Arch\b/iu' => 'Kiến Trúc & Nội Thất',
            '/\bSkyline Realty\b/iu' => 'Sàn Bất Động Sản',
            '/\bBookFlow Pro\b/iu' => 'Đặt Lịch & Quản Lý',
            '/\bBookFlow\b/iu' => 'Đặt Lịch Trực Tuyến',
            '/Laravel\s*·\s*Vue\s*·\s*SaaS/iu' => 'Lập trình theo yêu cầu',
            '/\bStudio\b/iu' => 'Đơn vị',
            '/\bLanding Page\b/iu' => 'Trang đích',
            '/\bWebsite\b/u' => 'Trang web',
            '/\bwebsite\b/u' => 'trang web',
            '/(?<!Trang )(?<!trang )\bWeb\b/u' => 'Trang web',
            '/(?<!Trang )(?<!trang )\bweb\b/u' => 'trang web',
            '/\bchạy quảng cáo Google Ads\s*\/\s*Facebook Ads\b/iu' => 'chạy quảng cáo Google / Facebook',
            '/\bChạy Ads\b/iu' => 'Chạy quảng cáo',
            '/\bthầu Ads\b/iu' => 'quảng cáo',
            '/\bGoogle Ads\b/iu' => 'Quảng cáo Google',
            '/\bFacebook Ads\b/iu' => 'Quảng cáo Facebook',
            '/\bAds\b/u' => 'quảng cáo',
            '/\bUX\/UI\b/iu' => 'giao diện',
            '/\bUI\/UX\b/iu' => 'giao diện',
            '/\bPC\b/u' => 'Máy tính',
            '/\bMobile\b/iu' => 'Điện thoại',
            '/\bsmartphone\b/iu' => 'điện thoại',
            '/\bchuẩn Responsive\b/iu' => 'tương thích mọi màn hình',
            '/\bResponsive\b/iu' => 'đa màn hình',
            '/\bAdmin\b/iu' => 'Quản trị',
            '/\bDashboard\b/iu' => 'Bảng điều khiển',
            '/\bBlog\b/iu' => 'Bài viết',
            '/\bflash sale\b/iu' => 'khuyến mãi giờ vàng',
            '/\bảnh gallery\b/iu' => 'ảnh dự án',
            '/\bgallery\b/iu' => 'thư viện ảnh',
            '/\bfull màn hình \(Lightbox\)/iu' => 'toàn màn hình',
            '/\bLightbox\b/iu' => 'phóng to',
            '/\btypography\b/iu' => 'kiểu chữ',
            '/\bhotline\b/iu' => 'điện thoại',
            '/\bEmail\b/u' => 'Thư điện tử',
            '/\bemail\b/u' => 'thư điện tử',
            '/\bChecklist\b/u' => 'Danh mục',
            '/\bchecklist\b/u' => 'danh mục',
            '/\bstartup\b/iu' => 'doanh nghiệp mới',
            '/\bshop\b/iu' => 'cửa hàng',
            '/\bonline\b/iu' => 'trực tuyến',
            '/\btest thị trường\b/iu' => 'thử nghiệm thị trường',
            '/\buser\b/iu' => 'người dùng',
            '/\bsức khỏe server\b/iu' => 'tình trạng máy chủ',
            '/\bshared hosting hoặc VPS\b/iu' => 'máy chủ lưu trữ hoặc máy chủ riêng',
            '/\bhosting\b/iu' => 'máy chủ lưu trữ',
            '/\bCSRF,\s*XSS,\s*Rate Limit,\s*Backup tự động\b/iu' => 'chống giả mạo, chống tấn công, chống quá tải, sao lưu tự động',
            '/\bBackup\b/iu' => 'Sao lưu',
            '/\bRate Limit\b/iu' => 'Chống quá tải',
            '/\bPro\b/u' => 'Chuyên sâu',
            '/\bDemo\b/iu' => 'Mẫu',
            '/\bAI\/SaaS\b/iu' => 'trực tuyến',
            '/\bhệ thống\s+SaaS\b/iu' => 'hệ thống quản lý trực tuyến',
            '/\bSaaS\b/iu' => 'nền tảng trực tuyến',
            '/\bHero\b/u' => 'Phần mở đầu',
            '/\bForm\b/u' => 'Biểu mẫu',
            '/\bform\b/u' => 'biểu mẫu',
            '/\blên top\b/iu' => 'lên thứ hạng đầu',
            '/\bFile\b/u' => 'Tệp',
            '/\bfile\b/u' => 'tệp',
            '/\blink\b/iu' => 'đường dẫn',
            '/\bbot Google\b/iu' => 'bộ tìm kiếm Google',
            '/\bMeta Title và Meta Description\b/iu' => 'thẻ tiêu đề và thẻ mô tả tìm kiếm',
            '/\bthuộc tính Alt\b/iu' => 'thẻ mô tả ảnh',
            '/\bchuyển hướng tên miền chuẩn \(Canonical\)/iu' => 'chuyển hướng tên miền chính',
            '/\bJSON-LD Schema\b/iu' => 'Dữ liệu chuẩn tìm kiếm',
            '/\bSchema SEO\b/iu' => 'Dữ liệu tìm kiếm',
            '/\bSEO XML\b/iu' => 'Sơ đồ trang tự động',
            '/\bSitemap XML\b/iu' => 'Sơ đồ trang',
            '/\bSitemap\b/iu' => 'Sơ đồ trang',
            '/\bSchema\b/iu' => 'Dữ liệu cấu trúc',
            '/\bSSL\b/u' => 'bảo mật kết nối',
            '/\bCloudflare CDN\b/iu' => 'mạng tăng tốc tải trang',
            '/\bMeta Pixel\b/iu' => 'Đo lường quảng cáo',
            '/\bPixel\b/u' => 'mã đo lường quảng cáo',
            '/\bTailwind CSS\b/iu' => 'Giao diện chuẩn mới',
            '/\bOpen Graph\b/iu' => 'Chia sẻ mạng xã hội',
            '/\bREST API\b/iu' => 'Kết nối dữ liệu',
            '/\btối ưu SEO\b/iu' => 'tối ưu tìm kiếm',
            '/\bSEO Google\b/iu' => 'tìm kiếm Google',
            '/\bchuẩn SEO\b/iu' => 'tối ưu tìm kiếm',
            '/\bSEO\b/u' => 'Tối ưu tìm kiếm',
        ];

        return preg_replace(array_keys($replacements), array_values($replacements), $text) ?? $text;
    }

    public static function maskPhone(string $phone): string
    {
        $digits = preg_replace('/[^\d]/', '', $phone) ?? '';
        $len = strlen($digits);
        if ($len < 7) {
            return 'Liên hệ trực tiếp';
        }

        return substr($digits, 0, 4).' *** '.substr($digits, -3);
    }

    public static function obfuscateContact(string $digits): string
    {
        $clean = preg_replace('/[^\d+]/', '', $digits) ?? '';

        return $clean !== '' ? base64_encode(strrev($clean)) : '';
    }

    /**
     * Render crisp official brand / contact channel icons (Zalo, Telegram, Email, Phone, Facebook, TikTok).
     */
    public static function brandIcon(string $channel, int $size = 18): string
    {
        $s = max(14, min(32, $size));
        if (in_array($channel, ['zalo', 'telegram', 'email', 'phone'], true)) {
            return '<img class="brand-ic brand-ic-'.$channel.'" src="/assets/icons/'.$channel.'.png?v=1" width="'.$s.'" height="'.$s.'" alt="" aria-hidden="true" decoding="async">';
        }

        return match ($channel) {
            'facebook' => '<svg class="brand-ic brand-ic-facebook" width="'.$s.'" height="'.$s.'" viewBox="0 0 48 48" fill="none" aria-hidden="true">'
                .'<circle cx="24" cy="24" r="24" fill="#1877F2"/>'
                .'<path d="M27.2 38V25.5h4.2l.6-4.9h-4.8v-3.1c0-1.4.4-2.4 2.4-2.4h2.6v-4.4c-.5-.1-2-.2-3.8-.2-3.7 0-6.3 2.3-6.3 6.5v3.6h-4.2v4.9h4.2V38h5.1Z" fill="#fff"/>'
                .'</svg>',
            'tiktok' => '<svg class="brand-ic brand-ic-tiktok" width="'.$s.'" height="'.$s.'" viewBox="0 0 48 48" fill="none" aria-hidden="true">'
                .'<circle cx="24" cy="24" r="24" fill="#111827"/>'
                .'<path d="M33.2 19.6c-2.3-.5-4-2-4.6-4.2V14h-3.9v15.4c0 1.8-1.4 3.2-3.2 3.2s-3.2-1.4-3.2-3.2 1.4-3.2 3.2-3.2c.3 0 .7.1 1 .2v-4c-.3 0-.7-.1-1-.1-4 0-7.2 3.2-7.2 7.2s3.2 7.2 7.2 7.2 7.2-3.2 7.2-7.2v-7.8c1.5 1.1 3.4 1.8 5.4 1.8v-3.9Z" fill="#fff"/>'
                .'</svg>',
            default => '',
        };
    }

    public static function formatDateTime(?string $dt): string
    {
        if (! is_string($dt) || trim($dt) === '') {
            return '';
        }
        $ts = strtotime($dt);

        return $ts !== false ? date('d/m/Y H:i', $ts) : $dt;
    }

    public static function formatDate(?string $dt): string
    {
        if (! is_string($dt) || trim($dt) === '') {
            return '';
        }
        $ts = strtotime($dt);

        return $ts !== false ? date('d/m/Y', $ts) : $dt;
    }

    /**
     * Capture a sharp 1440x900 desktop screenshot of a live demo URL and save it as a lightweight WebP thumbnail.
     * Supports both static HTML / Vite / Astro builds and client-rendered React (.tsx/.jsx) live demos.
     *
     * @return array{ok: bool, url?: string, width?: int, height?: int, kb?: int, provider?: string, error?: string}
     */
    public static function captureLiveDemoThumbnail(string $liveUrl, string $slug): array
    {
        $cleanLive = self::sanitizeUrl($liveUrl);
        $safeSlug = preg_replace('/[^a-z0-9-]+/', '-', strtolower(trim($slug))) ?? '';
        $safeSlug = trim($safeSlug, '-');
        if ($safeSlug === '') {
            $safeSlug = 'demo-'.date('YmdHis');
        }

        if ($cleanLive === '') {
            return ['ok' => false, 'error' => 'Mẫu này chưa có đường dẫn chạy thử trực tiếp để chụp ảnh.'];
        }

        // Resolve relative /live/<slug>/ URL to absolute public HTTPS URL
        $isLocalLive = str_starts_with($cleanLive, '/live/');
        if (str_starts_with($cleanLive, '/')) {
            $targetUrl = rtrim(self::baseUrl(), '/').$cleanLive;
        } else {
            $targetUrl = $cleanLive;
        }

        $parsed = parse_url($targetUrl);
        $scheme = strtolower((string) ($parsed['scheme'] ?? ''));
        $host = strtolower((string) ($parsed['host'] ?? ''));
        if (! in_array($scheme, ['http', 'https'], true) || $host === '') {
            return ['ok' => false, 'error' => 'Đường dẫn chạy thử không hợp lệ.'];
        }

        // Block private / loopback hosts to prevent SSRF and invalid external screenshot attempts
        if ($host === 'localhost' || str_ends_with($host, '.local') || str_ends_with($host, '.test')) {
            return ['ok' => false, 'error' => 'Chức năng tự chụp ảnh chỉ hoạt động với tên miền công khai (như syncviet.com), không chụp được trên localhost.'];
        }
        $resolvedIp = @gethostbyname($host);
        if (is_string($resolvedIp) && filter_var($resolvedIp, FILTER_VALIDATE_IP) !== false) {
            if (filter_var($resolvedIp, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                return ['ok' => false, 'error' => 'Không được phép chụp địa chỉ mạng nội bộ.'];
            }
        }

        // Detect single-file React (.tsx/.jsx) live runner so we pick a wait-capable renderer first
        $isClientReact = false;
        if ($isLocalLive) {
            $liveSlug = self::extractLiveSlug($cleanLive);
            $indexHtml = $liveSlug !== '' ? SYNCVIET_PUBLIC.'/live/'.$liveSlug.'/index.html' : '';
            if ($indexHtml !== '' && is_file($indexHtml)) {
                $headSample = (string) @file_get_contents($indexHtml, false, null, 0, 4096);
                if (str_contains($headSample, 'sv-react-boot') || str_contains($headSample, '@babel/standalone')) {
                    $isClientReact = true;
                }
            }
        }

        $encUrl = rawurlencode($targetUrl);
        $providers = $isClientReact
            ? [
                [
                    'name' => 'thumio-react',
                    'type' => 'direct',
                    'url' => 'https://image.thum.io/get/width/1440/crop/900/viewportWidth/1440/wait/7/noanimate/maxAge/1/'.$targetUrl,
                    'timeout' => 38,
                ],
                [
                    'name' => 'thumio-react-slow',
                    'type' => 'direct',
                    'url' => 'https://image.thum.io/get/width/1440/crop/900/viewportWidth/1440/wait/11/noanimate/maxAge/1/'.$targetUrl,
                    'timeout' => 45,
                ],
                [
                    'name' => 'microlink',
                    'type' => 'microlink',
                    'url' => 'https://api.microlink.io/?url='.$encUrl.'&screenshot=true&meta=false&viewport.width=1440&viewport.height=900&waitUntil=networkidle0&force=true',
                    'timeout' => 35,
                ],
            ]
            : [
                [
                    'name' => 'microlink-2k',
                    'type' => 'microlink',
                    'url' => 'https://api.microlink.io/?url='.$encUrl.'&screenshot=true&meta=false&viewport.width=1440&viewport.height=900&force=true',
                    'timeout' => 35,
                ],
                [
                    'name' => 'thumio-hd',
                    'type' => 'direct',
                    'url' => 'https://image.thum.io/get/width/1440/crop/900/viewportWidth/1440/wait/5/noanimate/maxAge/1/'.$targetUrl,
                    'timeout' => 35,
                ],
            ];

        $lastErr = 'Không kết nối được dịch vụ chụp màn hình.';

        foreach ($providers as $provider) {
            $bin = null;

            if ($provider['type'] === 'microlink') {
                $jsonRes = self::httpFetchBinary($provider['url'], (int) $provider['timeout']);
                if (! $jsonRes['ok']) {
                    $lastErr = $jsonRes['error'];
                    continue;
                }
                $decoded = json_decode($jsonRes['body'], true);
                $shotUrl = is_array($decoded) ? (string) ($decoded['data']['screenshot']['url'] ?? '') : '';
                if ($shotUrl === '' || ! str_starts_with($shotUrl, 'https://')) {
                    $lastErr = 'Dịch vụ chụp ảnh tạm hết hạn mức hoặc chưa dựng xong trang.';
                    continue;
                }
                $imgRes = self::httpFetchBinary($shotUrl, 25);
                if (! $imgRes['ok']) {
                    $lastErr = $imgRes['error'];
                    continue;
                }
                $bin = $imgRes['body'];
            } else {
                $imgRes = self::httpFetchBinary($provider['url'], (int) $provider['timeout']);
                if (! $imgRes['ok']) {
                    $lastErr = $imgRes['error'];
                    continue;
                }
                $bin = $imgRes['body'];
            }

            if (! is_string($bin) || strlen($bin) < 8000) {
                $lastErr = 'Ảnh chụp trả về không hợp lệ hoặc quá nhỏ.';
                continue;
            }

            $info = @getimagesizefromstring($bin);
            if ($info === false) {
                $lastErr = 'Dữ liệu trả về không phải hình ảnh.';
                continue;
            }
            $srcW = (int) ($info[0] ?? 0);
            $srcH = (int) ($info[1] ?? 0);
            if ($srcW < 600 || $srcH < 360) {
                $lastErr = 'Ảnh chụp có độ phân giải thấp hơn mức yêu cầu.';
                continue;
            }

            $gd = @imagecreatefromstring($bin);
            if ($gd === false) {
                $lastErr = 'Không thể giải mã ảnh chụp trên máy chủ.';
                continue;
            }

            if (self::isLikelyBlankGd($gd)) {
                imagedestroy($gd);
                $lastErr = 'Trang mẫu chưa tải xong kịp lúc chụp (màn hình trắng). Đang thử lại...';
                continue;
            }

            $saved = self::saveCapturedGdImage($gd, $srcW, $srcH, $safeSlug);
            imagedestroy($gd);
            if ($saved['ok']) {
                $saved['provider'] = $provider['name'];

                return $saved;
            }
            $lastErr = (string) ($saved['error'] ?? 'Không thể lưu ảnh chụp trên máy chủ.');
        }

        return [
            'ok' => false,
            'error' => 'Chụp ảnh tự động chưa thành công ('.$lastErr.'). Vui lòng thử bấm chụp lại sau vài giây hoặc tải ảnh thủ công.',
        ];
    }

    /**
     * @return array{ok: bool, body: string, status: int, error: string}
     */
    private static function httpFetchBinary(string $url, int $timeout = 30): array
    {
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            if ($ch === false) {
                return ['ok' => false, 'body' => '', 'status' => 0, 'error' => 'Không khởi tạo được cURL.'];
            }
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_MAXREDIRS => 4,
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_TIMEOUT => $timeout,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_USERAGENT => 'SyncViet-Snapshot/1.0 (+https://syncviet.com)',
            ]);
            $body = curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $err = curl_error($ch);
            curl_close($ch);

            if (! is_string($body) || $code < 200 || $code >= 300) {
                return [
                    'ok' => false,
                    'body' => '',
                    'status' => $code,
                    'error' => $err !== '' ? $err : 'Máy chủ chụp ảnh phản hồi mã HTTP '.$code,
                ];
            }

            return ['ok' => true, 'body' => $body, 'status' => $code, 'error' => ''];
        }

        $ctx = stream_context_create([
            'http' => [
                'timeout' => $timeout,
                'header' => "User-Agent: SyncViet-Snapshot/1.0\r\n",
            ],
        ]);
        $body = @file_get_contents($url, false, $ctx);
        if (! is_string($body) || $body === '') {
            return ['ok' => false, 'body' => '', 'status' => 0, 'error' => 'Không tải được dữ liệu ảnh chụp.'];
        }

        return ['ok' => true, 'body' => $body, 'status' => 200, 'error' => ''];
    }

    private static function isLikelyBlankGd(\GdImage $img): bool
    {
        $w = imagesx($img);
        $h = imagesy($img);
        if ($w < 100 || $h < 100) {
            return true;
        }

        $buckets = [];
        $totalSamples = 0;
        $minLuma = 255;
        $maxLuma = 0;
        for ($row = 1; $row <= 6; $row++) {
            $y = (int) round(($h * $row) / 7);
            for ($col = 1; $col <= 8; $col++) {
                $x = (int) round(($w * $col) / 9);
                $rgb = imagecolorat($img, $x, $y);
                if ($rgb === false) {
                    continue;
                }
                $totalSamples++;
                $r = ($rgb >> 16) & 0xFF;
                $g = ($rgb >> 8) & 0xFF;
                $b = $rgb & 0xFF;
                $luma = (int) round(0.299 * $r + 0.587 * $g + 0.114 * $b);
                if ($luma < $minLuma) {
                    $minLuma = $luma;
                }
                if ($luma > $maxLuma) {
                    $maxLuma = $luma;
                }
                $key = ($r >> 4).'-'.($g >> 4).'-'.($b >> 4);
                $buckets[$key] = ($buckets[$key] ?? 0) + 1;
            }
        }

        if ($totalSamples === 0) {
            return true;
        }
        $maxBucketCount = max($buckets);
        // Reject solid blank screens or tiny center loading spinners (>92% single flat color)
        if (($maxBucketCount / $totalSamples) > 0.92) {
            return true;
        }

        return count($buckets) < 3 && ($maxLuma - $minLuma) < 18;
    }

    /**
     * Crop/scale captured desktop render to crisp 1440x900 (16:10) WebP inside /uploads/demos/.
     *
     * @return array{ok: bool, url?: string, width?: int, height?: int, kb?: int, error?: string}
     */
    private static function saveCapturedGdImage(\GdImage $src, int $srcW, int $srcH, string $safeSlug): array
    {
        $uploadDir = SYNCVIET_PUBLIC.'/uploads/demos';
        if (! is_dir($uploadDir)) {
            @mkdir($uploadDir, 0755, true);
        }

        $targetW = 1440;
        $targetH = 900;
        $targetRatio = $targetW / $targetH; // 1.6 (16:10)
        $srcRatio = $srcW / max(1, $srcH);

        // Anchor top-left (header + hero above the fold) when cropping aspect ratio
        $cropX = 0;
        $cropY = 0;
        $cropW = $srcW;
        $cropH = $srcH;
        if ($srcRatio > $targetRatio + 0.01) {
            $cropW = (int) round($srcH * $targetRatio);
            $cropX = (int) max(0, round(($srcW - $cropW) / 2));
        } elseif ($srcRatio < $targetRatio - 0.01) {
            $cropH = (int) round($srcW / $targetRatio);
            $cropY = 0;
        }

        $canvas = imagecreatetruecolor($targetW, $targetH);
        if ($canvas === false) {
            return ['ok' => false, 'error' => 'Không khởi tạo được bộ đệm xử lý ảnh.'];
        }
        $white = imagecolorallocate($canvas, 255, 255, 255);
        imagefill($canvas, 0, 0, $white);
        imagecopyresampled($canvas, $src, 0, 0, $cropX, $cropY, $targetW, $targetH, $cropW, $cropH);

        // Clean up earlier auto-captured snapshots for this slug
        foreach (glob($uploadDir.'/snap-'.$safeSlug.'-*') ?: [] as $oldSnap) {
            @unlink($oldSnap);
        }

        $stamp = date('YmdHis');
        if (function_exists('imagewebp')) {
            $fileName = 'snap-'.$safeSlug.'-'.$stamp.'.webp';
            $destPath = $uploadDir.'/'.$fileName;
            $ok = @imagewebp($canvas, $destPath, 88);
        } else {
            $fileName = 'snap-'.$safeSlug.'-'.$stamp.'.png';
            $destPath = $uploadDir.'/'.$fileName;
            $ok = @imagepng($canvas, $destPath, 6);
        }
        imagedestroy($canvas);

        if (! $ok || ! is_file($destPath)) {
            return ['ok' => false, 'error' => 'Không ghi được tệp ảnh chụp vào thư mục uploads/demos/.'];
        }
        @chmod($destPath, 0644);
        $kb = max(1, (int) round(((int) @filesize($destPath)) / 1024));

        return [
            'ok' => true,
            'url' => '/uploads/demos/'.$fileName,
            'width' => $targetW,
            'height' => $targetH,
            'kb' => $kb,
        ];
    }
}
