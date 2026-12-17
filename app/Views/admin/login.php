<?php
/** @var string $csrf */
/** @var array{type: string, message: string}|null $flash */
/** @var array<string, string> $settings */

use SyncViet\Helpers;

$e = static fn (?string $s): string => Helpers::e($s);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <title>Đăng nhập Quản trị — <?= $e($settings['site_name'] ?? 'SyncViet') ?></title>
  <link rel="icon" href="/favicon.ico?v=7" sizes="48x48">
  <link rel="icon" type="image/svg+xml" href="/favicon.svg?v=7">
  <link rel="icon" type="image/png" sizes="48x48" href="/favicon-48x48.png?v=7">
  <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png?v=7">
  <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png?v=7">
  <link rel="stylesheet" href="/assets/app.css?v=1">
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased flex items-center justify-center p-4">
  <div class="w-full max-w-md rounded-3xl border border-slate-200 bg-white p-8 shadow-xl shadow-slate-900/5">
    <div class="text-center mb-6">
      <img src="/favicon.svg?v=7" alt="SyncViet" width="48" height="48" class="mx-auto size-12 rounded-2xl shadow-md">
      <h1 class="mt-4 text-xl font-extrabold text-slate-900">Đăng nhập Quản trị SyncViet</h1>
      <p class="mt-1 text-xs text-slate-500">Quản lý kho mẫu giao diện, khách báo giá &amp; bài viết chuyên môn</p>
    </div>

    <?php if ($flash !== null): ?>
      <div class="mb-5 rounded-xl border px-4 py-3 text-sm <?= $flash['type'] === 'success' ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : 'border-red-200 bg-red-50 text-red-700' ?>">
        <?= $e($flash['message']) ?>
      </div>
    <?php endif; ?>

    <form method="POST" action="/admin/login" class="space-y-4">
      <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
      <div>
        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Thư điện tử quản trị</label>
        <input type="email" name="email" required autofocus placeholder="admin@syncviet.com" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-600 focus:outline-none">
      </div>
      <div>
        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Mật khẩu</label>
        <input type="password" name="password" required placeholder="••••••••" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-600 focus:outline-none">
      </div>
      <button type="submit" class="w-full rounded-xl bg-indigo-600 px-4 py-3 text-sm font-bold text-white shadow-sm hover:bg-indigo-700 transition cursor-pointer">
        Đăng nhập
      </button>
    </form>

    <div class="mt-6 text-center">
      <a href="/" class="text-xs font-medium text-slate-500 hover:text-indigo-600">← Quay lại trang chủ</a>
    </div>
  </div>
</body>
</html>
