<?php
/** @var list<array<string, mixed>> $posts */
/** @var int $page */
/** @var int $lastPage */
/** @var int $total */

use SyncViet\Helpers;

$e = static fn (?string $s): string => Helpers::e($s);
$assetImg = static fn (string $url): string => str_starts_with($url, '/assets/demos/') && ! str_contains($url, '?') ? $url.'?v=3' : $url;
?>
<section class="relative overflow-hidden bg-[#060913] text-white border-b border-white/10 py-14 sm:py-16">
  <div class="pointer-events-none absolute inset-0 sv-hero-grid opacity-70"></div>
  <div class="pointer-events-none absolute -top-24 right-0 h-64 w-64 rounded-full bg-blue-600/20 blur-[100px]"></div>

  <div class="relative mx-auto max-w-7xl px-5 sm:px-8">
    <span class="inline-flex items-center gap-2 rounded-full border border-sky-400/25 bg-sky-500/10 px-3 py-1 text-[11px] font-bold uppercase tracking-[0.14em] text-sky-300">
      Ghi chép kỹ thuật &amp; SEO
    </span>
    <h1 class="mt-3 text-3xl sm:text-4xl font-extrabold tracking-tight text-white">Kiến thức Thiết kế Website &amp; Tăng trưởng</h1>
    <p class="mt-2.5 max-w-2xl text-sm sm:text-base text-slate-300 leading-relaxed">
      Chia sẻ thực tế về tối ưu tốc độ tải trang, cấu trúc SEO Google và kinh nghiệm triển khai website chuyển đổi cao cho doanh nghiệp.
    </p>
  </div>
</section>

<section class="mx-auto max-w-7xl px-5 py-14 sm:px-8">
  <?php if ($posts === []): ?>
    <div class="rounded-3xl border border-dashed border-slate-300 bg-white p-14 text-center text-sm text-slate-500">
      Chưa có bài viết nào được xuất bản.
    </div>
  <?php else: ?>
    <div class="grid grid-cols-1 gap-7 md:grid-cols-2 lg:grid-cols-3">
      <?php foreach ($posts as $post): ?>
        <article class="group flex flex-col justify-between overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm hover:border-blue-300 hover:shadow-xl transition">
          <div>
            <?php if (! empty($post['cover_url'])): ?>
              <a href="/bai-viet/<?= $e((string) $post['slug']) ?>" class="block aspect-[16/10] overflow-hidden bg-slate-100 border-b border-slate-100">
                <img src="<?= $e($assetImg((string) $post['cover_url'])) ?>" alt="<?= $e((string) $post['title']) ?>" class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-[1.04]" loading="lazy">
              </a>
            <?php endif; ?>
            <div class="p-6">
              <div class="flex items-center gap-2 text-[11px] font-bold text-blue-600">
                <span><?= $e((string) $post['category']) ?></span>
                <span class="text-slate-300">&bull;</span>
                <span class="font-medium text-slate-500"><?= $e(Helpers::formatDate((string) ($post['published_at'] ?: $post['created_at']))) ?></span>
              </div>
              <a href="/bai-viet/<?= $e((string) $post['slug']) ?>" class="mt-2.5 block text-base font-extrabold text-slate-950 group-hover:text-blue-600 transition leading-snug">
                <?= $e((string) $post['title']) ?>
              </a>
              <p class="mt-2 text-sm text-slate-600 line-clamp-3 leading-relaxed"><?= $e((string) $post['excerpt']) ?></p>
            </div>
          </div>
          <div class="px-6 pb-5">
            <a href="/bai-viet/<?= $e((string) $post['slug']) ?>" class="text-xs font-bold text-slate-900 group-hover:text-blue-600">Đọc bài viết →</a>
          </div>
        </article>
      <?php endforeach; ?>
    </div>

    <?php if ($lastPage > 1): ?>
      <div class="mt-12 flex items-center justify-center gap-2">
        <?php for ($p = 1; $p <= $lastPage; $p++): ?>
          <a href="/bai-viet<?= $p > 1 ? '?page='.$p : '' ?>" class="inline-flex size-10 items-center justify-center rounded-xl text-sm font-bold <?= $p === $page ? 'bg-blue-600 text-white shadow-md shadow-blue-600/25' : 'border border-slate-200 bg-white text-slate-700 hover:border-blue-600' ?>">
            <?= $p ?>
          </a>
        <?php endfor; ?>
      </div>
    <?php endif; ?>
  <?php endif; ?>
</section>
