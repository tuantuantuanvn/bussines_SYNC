<?php

declare(strict_types=1);

define('SYNCVIET_ROOT', dirname(__DIR__));
define('SYNCVIET_APP', __DIR__);
define('SYNCVIET_PUBLIC', SYNCVIET_ROOT.'/public_html');

spl_autoload_register(static function (string $class): void {
    $prefix = 'SyncViet\\';
    if (! str_starts_with($class, $prefix)) {
        return;
    }

    $relative = substr($class, strlen($prefix));
    $file = SYNCVIET_APP.'/'.str_replace('\\', '/', $relative).'.php';
    if (is_file($file)) {
        require_once $file;
    }
});

// Lazy secure session & HTTP security headers (skip when running CLI cron scripts)
// Anonymous public GET pages skip session_start() so LiteSpeed Cache serves 200-500+ concurrent visitors from RAM.
if (PHP_SAPI !== 'cli') {
    $isHttps = (! empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

    ini_set('session.use_strict_mode', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');
    if ($isHttps) {
        ini_set('session.cookie_secure', '1');
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }

    $reqMethod = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    $reqPath = (string) (parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/');
    $isStatelessEndpoint = $reqPath === '/api/view' || $reqPath === '/mcp';
    $needsSession = ! $isStatelessEndpoint && (
        ! in_array($reqMethod, ['GET', 'HEAD', 'OPTIONS'], true)
        || ! empty($_COOKIE['syncviet_agency_sid'])
        || str_starts_with($reqPath, '/admin')
        || str_starts_with($reqPath, '/install')
        || str_starts_with($reqPath, '/hop-dong')
        || str_starts_with($reqPath, '/hd/')
        || $reqPath === '/api/csrf'
    );

    if ($needsSession && session_status() !== PHP_SESSION_ACTIVE) {
        session_name('syncviet_agency_sid');
        session_start();
    }

    // Security headers
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
}

$configPath = SYNCVIET_ROOT.'/config.php';
$GLOBALS['SYNCVIET_INSTALLED'] = is_file($configPath);
$GLOBALS['SYNCVIET_CONFIG'] = $GLOBALS['SYNCVIET_INSTALLED']
    ? require $configPath
    : require SYNCVIET_ROOT.'/config.example.php';

date_default_timezone_set((string) ($GLOBALS['SYNCVIET_CONFIG']['timezone'] ?? 'Asia/Ho_Chi_Minh'));

if ($GLOBALS['SYNCVIET_INSTALLED']) {
    try {
        \SyncViet\Database::connect((array) ($GLOBALS['SYNCVIET_CONFIG']['db'] ?? []));
    } catch (\Throwable $e) {
        http_response_code(503);
        echo '<!DOCTYPE html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>SyncViet - Lỗi kết nối dữ liệu</title><style>body{font-family:system-ui,sans-serif;background:#f8fafc;color:#0f172a;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;padding:24px}.card{max-width:480px;background:#fff;border:1px solid #e2e8f0;border-radius:16px;padding:32px;box-shadow:0 10px 30px rgba(15,23,42,.06)}h1{font-size:20px;margin:0 0 12px}p{font-size:14px;color:#475569;line-height:1.6;margin:0}</style></head><body><div class="card"><h1>Không thể kết nối cơ sở dữ liệu</h1><p>Vui lòng kiểm tra lại thông tin <code>DB_DATABASE</code>, <code>DB_USERNAME</code>, <code>DB_PASSWORD</code> trong tệp <code>config.php</code>.</p></div></body></html>';
        exit;
    }
}
