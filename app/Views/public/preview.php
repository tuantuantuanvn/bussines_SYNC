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
  <title>Live Demo: <?= $e((string) $demo['title']) ?> — SyncViet</title>
  <link rel="icon" type="image/svg+xml" href="/favicon.svg">
  <link rel="stylesheet" href="/assets/app.css?v=1">
</head>
<body class="h-screen flex flex-col overflow-hidden bg-slate-900 text-white antialiased">
  <header class="flex h-14 shrink-0 items-center justify-between gap-3 border-b border-slate-800 bg-slate-950 px-4">
    <div class="flex items-center gap-3 min-w-0">
      <a href="/demo/<?= $e((string) $demo['slug']) ?>" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-700 px-3 py-1.5 text-xs font-semibold text-slate-200 hover:bg-slate-800">
        ← Chi tiết mẫu
      </a>
      <span class="truncate text-sm font-bold text-white hidden sm:inline"><?= $e((string) $demo['title']) ?></span>
    </div>

    <div class="hidden md:flex items-center gap-1 rounded-xl bg-slate-900 p-1 border border-slate-800">
      <button type="button" onclick="setViewport('100%')" class="vp-btn rounded-lg bg-indigo-600 px-3 py-1 text-xs font-semibold text-white cursor-pointer">Desktop</button>
      <button type="button" onclick="setViewport('768px')" class="vp-btn rounded-lg px-3 py-1 text-xs font-semibold text-slate-400 hover:text-white cursor-pointer">Tablet</button>
      <button type="button" onclick="setViewport('390px')" class="vp-btn rounded-lg px-3 py-1 text-xs font-semibold text-slate-400 hover:text-white cursor-pointer">Mobile</button>
    </div>

    <div class="flex items-center gap-2 shrink-0">
      <a href="<?= $e($liveUrl) ?>" target="_blank" rel="noopener noreferrer" class="rounded-lg border border-slate-700 px-3 py-1.5 text-xs font-semibold text-slate-200 hover:bg-slate-800">
        Mở tab mới ↗
      </a>
      <a href="/?demo=<?= urlencode((string) $demo['slug']) ?>#bao-gia" class="rounded-lg bg-indigo-600 px-3.5 py-1.5 text-xs font-bold text-white hover:bg-indigo-500">
        Đặt làm mẫu này
      </a>
    </div>
  </header>

  <div class="flex-1 flex items-center justify-center bg-slate-900 p-0 md:p-3 overflow-auto">
    <iframe id="previewFrame" src="<?= $e($liveUrl) ?>" title="<?= $e((string) $demo['title']) ?>" class="h-full w-full bg-white md:rounded-xl shadow-2xl transition-all duration-300" style="max-width: 100%;"></iframe>
  </div>

  <script>
    function setViewport(width) {
      const frame = document.getElementById('previewFrame');
      frame.style.maxWidth = width;
      document.querySelectorAll('.vp-btn').forEach((b) => {
        const active = (width === '100%' && b.textContent === 'Desktop')
          || (width === '768px' && b.textContent === 'Tablet')
          || (width === '390px' && b.textContent === 'Mobile');
        b.classList.toggle('bg-indigo-600', active);
        b.classList.toggle('text-white', active);
        b.classList.toggle('text-slate-400', !active);
      });
    }
  </script>
</body>
</html>
