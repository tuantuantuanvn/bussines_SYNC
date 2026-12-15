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
        $cfIp = $_SERVER['HTTP_CF_CONNECTING_IP'] ?? '';
        if (is_string($cfIp) && filter_var($cfIp, FILTER_VALIDATE_IP)) {
            return $cfIp;
        }

        $remote = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

        return is_string($remote) ? $remote : '127.0.0.1';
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
        $allowedTables = ['demos', 'posts'];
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
            'landing' => 'Landing Page',
            'ecommerce' => 'Web Bán Hàng',
            'corporate' => 'Web Doanh Nghiệp',
            'saas' => 'Hệ Thống / SaaS',
        ];
    }

    public static function demoCategoryLabel(string $code): string
    {
        $map = self::demoCategories();

        return $map[$code] ?? 'Website Mẫu';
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
            'cancelled' => ['label' => 'Hủy / Spam', 'badge' => 'bg-slate-100 text-slate-600 border-slate-200'],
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
            return ['ok' => false, 'error' => 'Không thể lưu ảnh vào thư mục uploads.'];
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

    // ---------- Live demo packages (static sites uploaded as .zip) ----------

    private const DEMO_MAX_ZIP = 40 * 1024 * 1024;        // 40 MB zip
    private const DEMO_MAX_UNPACKED = 120 * 1024 * 1024;  // 120 MB extracted
    private const DEMO_MAX_FILES = 3000;
    private const DEMO_ALLOWED_EXT = [
        'html', 'htm', 'css', 'js', 'mjs', 'json', 'txt', 'xml', 'map', 'webmanifest',
        'svg', 'png', 'jpg', 'jpeg', 'gif', 'webp', 'avif', 'ico',
        'woff', 'woff2', 'ttf', 'otf', 'eot', 'mp4', 'webm', 'mp3', 'ogg', 'pdf',
    ];

    public static function liveDemoDir(string $slug): string
    {
        return SYNCVIET_PUBLIC.'/live/'.$slug;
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
            $f->isDir() && ! $f->isLink() ? @rmdir($f->getPathname()) : @unlink($f->getPathname());
        }
        @rmdir($dir);
    }

    public static function removeDemoPackage(string $slug): void
    {
        if ($slug !== '' && preg_match('/^[a-z0-9-]+$/', $slug)) {
            self::rrmdir(self::liveDemoDir($slug));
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
        }
    }

    /**
     * Safely unpack a static-site .zip into public_html/live/<slug>/.
     *
     * @return array{ok: bool, error?: string, url?: string, files?: int, size?: int, skipped?: int}
     */
    public static function installDemoPackage(array $file, string $slug): array
    {
        if (! class_exists(\ZipArchive::class)) {
            return ['ok' => false, 'error' => 'Máy chủ chưa bật PHP ZipArchive.'];
        }
        if (! preg_match('/^[a-z0-9-]+$/', $slug)) {
            return ['ok' => false, 'error' => 'Slug không hợp lệ.'];
        }
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || ! is_uploaded_file((string) $file['tmp_name'])) {
            return ['ok' => false, 'error' => 'Tải file zip thất bại (có thể vượt giới hạn upload của hosting).'];
        }
        if ((int) $file['size'] > self::DEMO_MAX_ZIP) {
            return ['ok' => false, 'error' => 'File zip quá lớn (tối đa '.(self::DEMO_MAX_ZIP / 1048576).' MB).'];
        }
        if (strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION)) !== 'zip') {
            return ['ok' => false, 'error' => 'Chỉ chấp nhận file .zip'];
        }

        $zip = new \ZipArchive();
        if ($zip->open((string) $file['tmp_name']) !== true) {
            return ['ok' => false, 'error' => 'Không đọc được file zip (file lỗi hoặc đặt mật khẩu).'];
        }

        // 1) Validate every entry before writing anything
        $entries = [];
        $total = 0;
        $skipped = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $st = $zip->statIndex($i);
            if ($st === false) {
                continue;
            }
            $name = str_replace('\\', '/', (string) $st['name']);
            if ($name === '' || str_starts_with($name, '__MACOSX/') || str_ends_with($name, '/')) {
                continue;
            }
            if (str_starts_with($name, '/') || preg_match('#(^|/)\.\.(/|$)#', $name) || preg_match('#^[A-Za-z]:#', $name)) {
                $zip->close();

                return ['ok' => false, 'error' => 'Zip chứa đường dẫn không an toàn.'];
            }
            $base = basename($name);
            if ($base[0] === '.' || $base === 'Thumbs.db') {
                $skipped++;
                continue;
            }
            $ext = strtolower(pathinfo($base, PATHINFO_EXTENSION));
            if (in_array($ext, ['php', 'phtml', 'phar', 'php3', 'php4', 'php5', 'php7', 'php8', 'pl', 'py', 'sh', 'cgi', 'asp', 'aspx', 'jsp', 'sql', 'env'], true)) {
                $zip->close();

                return ['ok' => false, 'error' => 'Gói demo chứa file mã chạy trên server ('.$base.'). Chỉ hỗ trợ demo tĩnh (HTML/CSS/JS). Hãy xuất bản dạng tĩnh (build/export) rồi nén lại.'];
            }
            if (! in_array($ext, self::DEMO_ALLOWED_EXT, true)) {
                $skipped++;
                continue;
            }
            $total += (int) $st['size'];
            $entries[] = ['i' => $i, 'name' => $name, 'size' => (int) $st['size']];
            if (count($entries) > self::DEMO_MAX_FILES || $total > self::DEMO_MAX_UNPACKED) {
                $zip->close();

                return ['ok' => false, 'error' => 'Gói demo quá lớn (tối đa '.self::DEMO_MAX_FILES.' file / '.(self::DEMO_MAX_UNPACKED / 1048576).' MB sau giải nén).'];
            }
        }

        // 2) Locate site root = shallowest index.html
        $root = null;
        $best = PHP_INT_MAX;
        foreach ($entries as $en) {
            if (strtolower(basename($en['name'])) === 'index.html') {
                $depth = substr_count($en['name'], '/');
                if ($depth < $best) {
                    $best = $depth;
                    $root = $depth === 0 ? '' : substr($en['name'], 0, strrpos($en['name'], '/') + 1);
                }
            }
        }
        if ($root === null) {
            $zip->close();

            return ['ok' => false, 'error' => 'Không tìm thấy index.html trong file zip.'];
        }

        // 3) Extract into a temp dir, then swap atomically
        $liveRoot = SYNCVIET_PUBLIC.'/live';
        if (! is_dir($liveRoot) && ! @mkdir($liveRoot, 0755, true)) {
            $zip->close();

            return ['ok' => false, 'error' => 'Không tạo được thư mục /live (kiểm tra quyền ghi).'];
        }
        $tmp = $liveRoot.'/.tmp-'.$slug.'-'.bin2hex(random_bytes(4));
        @mkdir($tmp, 0755, true);

        $written = 0;
        $bytes = 0;
        foreach ($entries as $en) {
            if ($root !== '' && ! str_starts_with($en['name'], $root)) {
                continue;
            }
            $rel = substr($en['name'], strlen($root));
            $dest = $tmp.'/'.$rel;
            $dir = dirname($dest);
            if (! is_dir($dir)) {
                @mkdir($dir, 0755, true);
            }
            $in = $zip->getStream($en['name']);
            $out = $in ? @fopen($dest, 'wb') : false;
            if (! $in || ! $out) {
                if ($in) {
                    fclose($in);
                }
                $zip->close();
                self::rrmdir($tmp);

                return ['ok' => false, 'error' => 'Lỗi khi giải nén '.$rel];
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
                    self::rrmdir($tmp);

                    return ['ok' => false, 'error' => 'Gói demo vượt dung lượng cho phép sau giải nén.'];
                }
                fwrite($out, $chunk);
            }
            fclose($in);
            fclose($out);
            @chmod($dest, 0644);
            $written++;
        }
        $zip->close();

        $final = self::liveDemoDir($slug);
        self::rrmdir($final);
        if (! @rename($tmp, $final)) {
            self::rrmdir($tmp);

            return ['ok' => false, 'error' => 'Không thể đưa gói demo vào /live/'.$slug.'.'];
        }

        return ['ok' => true, 'url' => '/live/'.$slug.'/', 'files' => $written, 'size' => $bytes, 'skipped' => $skipped];
    }

    public static function sanitizeUrl(?string $url): string
    {
        $trimmed = trim((string) ($url ?? ''));
        if ($trimmed === '') {
            return '';
        }

        if (str_starts_with($trimmed, '/')) {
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
}
