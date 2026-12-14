<?php

declare(strict_types=1);

namespace SyncViet\Controllers;

use SyncViet\Database;
use SyncViet\Helpers;

final class InstallController
{
    public function index(?string $error = null, array $old = []): void
    {
        $csrf = Helpers::csrfToken();
        $e = static fn (?string $s): string => Helpers::e($s);

        $appUrl = (string) ($old['app_url'] ?? 'https://syncviet.com');
        $dbHost = (string) ($old['db_host'] ?? '127.0.0.1');
        $dbName = (string) ($old['db_database'] ?? 'u137711404_syncviet');
        $dbUser = (string) ($old['db_username'] ?? 'u137711404_syncviet');
        $adminEmail = (string) ($old['admin_email'] ?? 'admin@syncviet.com');
        $adminName = (string) ($old['admin_name'] ?? 'Quản trị SyncViet');

        echo <<<HTML
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Cài đặt nhanh — SyncViet Agency</title>
  <link rel="icon" type="image/svg+xml" href="/favicon.svg">
  <link rel="stylesheet" href="/assets/app.css">
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased flex items-center justify-center p-4 sm:p-8">
  <div class="w-full max-w-xl rounded-3xl border border-slate-200 bg-white p-6 sm:p-10 shadow-xl shadow-slate-900/5">
    <div class="flex items-center gap-3 mb-6">
      <div class="flex size-11 items-center justify-center rounded-2xl bg-indigo-600 text-white font-black text-xl shadow-md shadow-indigo-600/25">S</div>
      <div>
        <h1 class="text-xl font-bold text-slate-900">Cài đặt SyncViet Agency</h1>
        <p class="text-xs text-slate-500">Thiết lập kết nối MySQL Hostinger &amp; tài khoản Admin trong 30 giây</p>
      </div>
    </div>
HTML;
        if ($error !== null && $error !== '') {
            echo '<div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">'.$e($error).'</div>';
        }
        echo <<<HTML
    <form method="POST" action="/install" class="space-y-4">
      <input type="hidden" name="_csrf" value="{$e($csrf)}">

      <div>
        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Địa chỉ website (APP URL)</label>
        <input type="url" name="app_url" required value="{$e($appUrl)}" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-600 focus:outline-none">
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1.5">MySQL Host</label>
          <input type="text" name="db_host" required value="{$e($dbHost)}" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-600 focus:outline-none">
        </div>
        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1.5">Tên Database MySQL</label>
          <input type="text" name="db_database" required value="{$e($dbName)}" placeholder="u137711404_syncviet" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-600 focus:outline-none">
        </div>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1.5">Username MySQL</label>
          <input type="text" name="db_username" required value="{$e($dbUser)}" placeholder="u137711404_syncviet" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-600 focus:outline-none">
        </div>
        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1.5">Mật khẩu MySQL</label>
          <input type="password" name="db_password" required placeholder="Nhập mật khẩu DB Hostinger" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-600 focus:outline-none">
        </div>
      </div>

      <hr class="border-slate-200 my-2">

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1.5">Email đăng nhập Admin</label>
          <input type="email" name="admin_email" required value="{$e($adminEmail)}" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-600 focus:outline-none">
        </div>
        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1.5">Mật khẩu Admin (tối thiểu 8 ký tự)</label>
          <input type="password" name="admin_password" required minlength="8" placeholder="VD: SyncViet@2026" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-600 focus:outline-none">
        </div>
      </div>

      <input type="hidden" name="admin_name" value="{$e($adminName)}">

      <button type="submit" class="w-full rounded-xl bg-indigo-600 px-5 py-3 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700 transition cursor-pointer">
        Kết nối Database &amp; Khởi tạo Website ngay
      </button>
    </form>
  </div>
</body>
</html>
HTML;
    }

    public function submit(): void
    {
        if (! Helpers::verifyCsrf($_POST['_csrf'] ?? null)) {
            $this->index('Phiên cài đặt đã hết hạn, vui lòng thử lại.', $_POST);

            return;
        }

        $appUrl = rtrim(trim((string) ($_POST['app_url'] ?? 'https://syncviet.com')), '/');
        $dbHost = trim((string) ($_POST['db_host'] ?? '127.0.0.1'));
        $dbName = trim((string) ($_POST['db_database'] ?? ''));
        $dbUser = trim((string) ($_POST['db_username'] ?? ''));
        $dbPass = (string) ($_POST['db_password'] ?? '');
        $adminEmail = strtolower(trim((string) ($_POST['admin_email'] ?? '')));
        $adminPass = (string) ($_POST['admin_password'] ?? '');
        $adminName = trim((string) ($_POST['admin_name'] ?? 'Quản trị SyncViet'));

        if ($dbName === '' || $dbUser === '' || ! filter_var($adminEmail, FILTER_VALIDATE_EMAIL) || strlen($adminPass) < 8) {
            $this->index('Vui lòng nhập đầy đủ thông tin Database MySQL, Email hợp lệ và Mật khẩu Admin ít nhất 8 ký tự.', $_POST);

            return;
        }

        $dbConfig = [
            'driver' => 'mysql',
            'host' => $dbHost,
            'port' => 3306,
            'database' => $dbName,
            'username' => $dbUser,
            'password' => $dbPass,
        ];

        try {
            Database::reset();
            Database::connect($dbConfig);
            Database::migrateAndSeed($adminEmail, $adminPass, $adminName);
        } catch (\Throwable $e) {
            $this->index('Không thể kết nối MySQL: '.$e->getMessage(), $_POST);

            return;
        }

        $configExport = "<?php\n\ndeclare(strict_types=1);\n\nreturn ".var_export([
            'app_url' => $appUrl,
            'app_env' => 'production',
            'timezone' => 'Asia/Ho_Chi_Minh',
            'db' => $dbConfig,
        ], true).";\n";

        $target = SYNCVIET_ROOT.'/config.php';
        if (file_put_contents($target, $configExport, LOCK_EX) === false) {
            $this->index('Kết nối MySQL thành công nhưng không thể ghi file config.php. Vui lòng kiểm tra quyền thư mục.', $_POST);

            return;
        }

        @chmod($target, 0600);
        Helpers::redirect('/');
    }
}
