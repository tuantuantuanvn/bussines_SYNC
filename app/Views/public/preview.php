<?php
/** @var array<string, mixed> $demo */
/** @var array<string, string> $settings */

use SyncViet\Helpers;

$e = static fn (?string $s): string => Helpers::e($s);
$liveUrl = Helpers::sanitizeUrl((string) $demo['live_url']);
$demoTitle = Helpers::vietnamizePublicText((string) ($demo['title'] ?? ''));
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
  <meta name="robots" content="noindex, nofollow">
  <title>Bản chạy thử: <?= $e($demoTitle) ?> — SyncViet</title>
  <link rel="icon" href="/favicon.ico?v=7" sizes="48x48">
  <link rel="icon" type="image/svg+xml" href="/favicon.svg?v=7">
  <link rel="icon" type="image/png" sizes="48x48" href="/favicon-48x48.png?v=7">
  <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png?v=7">
  <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&amp;display=swap" rel="stylesheet">
  <link rel="stylesheet" href="/assets/site.css?v=35">
</head>
<body class="pv">
  <header class="pv-bar">
    <div class="l">
      <a href="/demo/<?= $e((string) $demo['slug']) ?>" class="pv-link">← Chi tiết<span class="pv-hide-m">&nbsp;mẫu</span></a>
      <span class="pv-title"><?= $e($demoTitle) ?></span>
    </div>

    <div class="pv-vp" role="group" aria-label="Kích thước xem thử">
      <button type="button" data-w="100%" class="vp-btn is-active">Máy tính</button>
      <button type="button" data-w="768px" class="vp-btn">Máy tính bảng</button>
      <button type="button" data-w="390px" class="vp-btn">Điện thoại</button>
    </div>

    <div class="r">
      <a href="<?= $e($liveUrl) ?>" target="_blank" rel="noopener noreferrer" class="pv-link">Mở<span class="pv-hide-m">&nbsp;cửa sổ</span>&nbsp;mới ↗</a>
      <a href="/?demo=<?= urlencode((string) $demo['slug']) ?>#bao-gia" class="pv-link is-solid">Đặt<span class="pv-hide-m">&nbsp;làm</span>&nbsp;mẫu này</a>
    </div>
  </header>

  <div class="pv-stage">
    <iframe id="previewFrame" src="<?= $e($liveUrl) ?>" title="<?= $e($demoTitle) ?>"></iframe>
  </div>

  <script>
    document.querySelectorAll('.vp-btn').forEach(function (btn) {
      btn.addEventListener('click', function () {
        document.getElementById('previewFrame').style.maxWidth = btn.getAttribute('data-w');
        document.querySelectorAll('.vp-btn').forEach(function (b) { b.classList.toggle('is-active', b === btn); });
      });
    });
    document.addEventListener('gesturestart', function (e) { e.preventDefault(); }, { passive: false });
    document.addEventListener('touchmove', function (e) {
      if (e.touches && e.touches.length > 1) e.preventDefault();
    }, { passive: false });
  </script>
</body>
</html>
