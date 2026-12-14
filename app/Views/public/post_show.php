<?php
/** @var array<string, mixed> $post */
/** @var list<array<string, mixed>> $recent */

use SyncViet\Helpers;

$e = static fn (?string $s): string => Helpers::e($s);
$assetImg = static fn (string $url): string => str_starts_with($url, '/assets/demos/') && ! str_contains($url, '?') ? $url.'?v=3' : $url;
?>
<div class="bg-[#060913] border-b border-white/10 py-4 text-xs text-slate-400">
  <div class="mx-auto max-w-3xl px-5 sm:px-8 flex items-center gap-2">
    <a href="/" class="hover:text-white transition">Trang chủ</a>
    <span>/</span>
    <a href="/bai-viet" class="hover:text-white transition">Bài viết</a>
    <span>/</span>
    <span class="truncate font-semibold text-sky-300"><?= $e((string) $post['title']) ?></span>
  </div>
</div>

<article class="mx-auto max-w-3xl px-5 py-12 sm:px-8">
  <header class="space-y-4">
    <div class="flex flex-wrap items-center gap-2.5 text-xs">
      <span class="rounded-full bg-blue-50 border border-blue-200 px-3 py-1 font-bold text-blue-700"><?= $e((string) $post['category']) ?></span>
      <span class="text-slate-500"><?= $e(Helpers::formatDate((string) ($post['published_at'] ?: $post['created_at']))) ?></span>
      <span class="text-slate-300">&bull;</span>
      <span class="text-slate-500 tabular-nums"><?= (int) $post['views_count'] ?> lượt đọc</span>
    </div>

    <h1 class="text-2xl sm:text-4xl font-extrabold tracking-tight text-slate-950 leading-tight">
      <?= $e((string) $post['title']) ?>
    </h1>

    <p class="text-base text-slate-600 leading-relaxed">
      <?= $e((string) $post['excerpt']) ?>
    </p>
  </header>

  <?php if (! empty($post['cover_url'])): ?>
    <div class="mt-8 overflow-hidden rounded-2xl border border-slate-200 bg-slate-100 shadow-md">
      <img src="<?= $e($assetImg((string) $post['cover_url'])) ?>" alt="<?= $e((string) $post['title']) ?>" class="w-full max-h-[460px] object-cover">
    </div>
  <?php endif; ?>

  <div class="mt-8 rounded-3xl border border-slate-200 bg-white p-7 sm:p-9 space-y-5 text-[15px] sm:text-base leading-8 text-slate-700 shadow-sm">
    <?php foreach (preg_split('/\R{2,}/', trim((string) $post['content'])) ?: [] as $block): ?>
      <p><?= nl2br($e(trim($block))) ?></p>
    <?php endforeach; ?>
  </div>

  <div class="mt-10 relative overflow-hidden rounded-3xl border border-slate-800 bg-[#0B1120] p-7 text-white flex flex-col sm:flex-row items-start sm:items-center justify-between gap-5 shadow-xl">
    <div class="pointer-events-none absolute -top-16 -right-16 h-40 w-40 rounded-full bg-blue-600/25 blur-3xl"></div>
    <div class="relative">
      <h2 class="text-base sm:text-lg font-extrabold">Cần triển khai Website tốc độ cao cho doanh nghiệp?</h2>
      <p class="mt-1 text-sm text-slate-300">Xem trước các mẫu giao diện thực tế hoặc trao đổi 1–1 cùng kỹ sư SyncViet.</p>
    </div>
    <div class="relative flex flex-wrap gap-2.5 shrink-0">
      <a href="/demo" class="rounded-xl bg-white px-4 py-2.5 text-xs font-bold text-slate-950 hover:bg-slate-200 transition">Xem kho Demo</a>
      <a href="/#bao-gia" class="rounded-xl bg-gradient-to-r from-blue-600 to-sky-500 px-4 py-2.5 text-xs font-bold text-white shadow-md hover:brightness-110 transition">Nhận báo giá</a>
    </div>
  </div>

  <?php if ($recent !== []): ?>
    <div class="mt-14 border-t border-slate-200 pt-10">
      <h2 class="text-lg font-extrabold text-slate-950 mb-5">Bài viết liên quan</h2>
      <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">
        <?php foreach ($recent as $item): ?>
          <a href="/bai-viet/<?= $e((string) $item['slug']) ?>" class="rounded-2xl border border-slate-200 bg-white p-5 hover:border-blue-300 hover:shadow-md transition">
            <p class="text-[11px] font-bold text-blue-600"><?= $e((string) $item['category']) ?></p>
            <h3 class="mt-1.5 text-sm font-extrabold text-slate-950 line-clamp-2"><?= $e((string) $item['title']) ?></h3>
          </a>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endif; ?>
</article>
