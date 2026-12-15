<?php
/** @var array<string, mixed> $demo */
/** @var array<string, string> $settings */

use SyncViet\Helpers;

$e = static fn (?string $s): string => Helpers::e($s);
$liveUrl = Helpers::sanitizeUrl((string) $demo['live_url']);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <title>Bản chạy thử: <?= $e((string) $demo['title']) ?> — SyncViet</title>
  <link rel="icon" type="image/svg+xml" href="/favicon.svg?v=5">
  <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&amp;family=JetBrains+Mono:wght@500&amp;display=swap" rel="stylesheet">
  <link rel="stylesheet" href="/assets/site.css?v=4">
</head>
<body class="pv">
  <header class="pv-bar">
    <div class="l">
      <a href="/demo/<?= $e((string) $demo['slug']) ?>" class="pv-link">← Chi tiết mẫu</a>
      <span class="pv-title"><?= $e((string) $demo['title']) ?></span>
    </div>

    <div class="pv-vp" role="group" aria-label="Kích thước xem thử">
      <button type="button" data-w="100%" class="vp-btn is-active">Desktop</button>
      <button type="button" data-w="768px" class="vp-btn">Tablet</button>
      <button type="button" data-w="390px" class="vp-btn">Mobile</button>
    </div>

    <div class="r">
      <a href="<?= $e($liveUrl) ?>" target="_blank" rel="noopener noreferrer" class="pv-link">Mở tab mới ↗</a>
      <a href="/?demo=<?= urlencode((string) $demo['slug']) ?>#bao-gia" class="pv-link is-solid">Đặt làm mẫu này</a>
    </div>
  </header>

  <div class="pv-stage">
    <iframe id="previewFrame" src="<?= $e($liveUrl) ?>" title="<?= $e((string) $demo['title']) ?>"></iframe>
  </div>

  <script>
    document.querySelectorAll('.vp-btn').forEach(function (btn) {
      btn.addEventListener('click', function () {
        document.getElementById('previewFrame').style.maxWidth = btn.getAttribute('data-w');
        document.querySelectorAll('.vp-btn').forEach(function (b) { b.classList.toggle('is-active', b === btn); });
      });
    });
  </script>
</body>
</html>
