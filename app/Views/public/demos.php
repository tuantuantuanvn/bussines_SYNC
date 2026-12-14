<?php
/** @var list<array<string, mixed>> $demos */
/** @var string $category */
/** @var string $q */
/** @var int $page */
/** @var int $lastPage */
/** @var int $total */

use SyncViet\Helpers;

$e = static fn (?string $s): string => Helpers::e($s);
$categories = Helpers::demoCategories();
$assetImg = static fn (string $url): string => str_starts_with($url, '/assets/demos/') && ! str_contains($url, '?') ? $url.'?v=3' : $url;
?>
<!-- Dark Flagship Subpage Hero -->
<section class="relative overflow-hidden bg-[#060913] text-white border-b border-white/10 py-14 sm:py-16">
  <div class="pointer-events-none absolute inset-0 sv-hero-grid opacity-70"></div>
  <div class="pointer-events-none absolute -top-24 right-0 h-72 w-72 rounded-full bg-blue-600/20 blur-[100px]"></div>

  <div class="relative mx-auto max-w-7xl px-5 sm:px-8">
    <div class="max-w-2xl">
      <span class="inline-flex items-center gap-2 rounded-full border border-sky-400/25 bg-sky-500/10 px-3 py-1 text-[11px] font-bold uppercase tracking-[0.14em] text-sky-300">
        Portfolio &amp; Mẫu thực tế
      </span>
      <h1 class="mt-3 text-3xl sm:text-4xl font-extrabold tracking-tight text-white">Kho Sản Phẩm Demo Website</h1>
      <p class="mt-2.5 text-sm sm:text-base text-slate-300 leading-relaxed">
        Hiện có <strong class="text-white"><?= (int) $total ?> mẫu giao diện</strong> cho nhiều lĩnh vực. Nhấn vào từng mẫu để xem chi tiết cấu trúc, ảnh phóng to hoặc trải nghiệm bản chạy thử.
      </p>
    </div>

    <div class="mt-8 flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
      <div class="flex flex-wrap items-center gap-2">
        <a href="/demo<?= $q !== '' ? '?q='.urlencode($q) : '' ?>" class="rounded-full px-4 py-2 text-xs sm:text-[13px] font-bold transition <?= $category === 'all' ? 'bg-blue-600 text-white shadow-md shadow-blue-600/30' : 'border border-white/15 bg-white/5 text-slate-300 hover:bg-white/10 hover:text-white' ?>">
          Tất cả
        </a>
        <?php foreach ($categories as $code => $label): ?>
          <a href="/demo?cat=<?= $e($code) ?><?= $q !== '' ? '&q='.urlencode($q) : '' ?>" class="rounded-full px-4 py-2 text-xs sm:text-[13px] font-bold transition <?= $category === $code ? 'bg-blue-600 text-white shadow-md shadow-blue-600/30' : 'border border-white/15 bg-white/5 text-slate-300 hover:bg-white/10 hover:text-white' ?>">
            <?= $e($label) ?>
          </a>
        <?php endforeach; ?>
      </div>

      <form method="GET" action="/demo" class="flex items-center gap-2 w-full lg:w-80">
        <?php if ($category !== 'all'): ?>
          <input type="hidden" name="cat" value="<?= $e($category) ?>">
        <?php endif; ?>
        <input type="search" name="q" value="<?= $e($q) ?>" placeholder="Tìm theo ngành hàng..." class="flex-1 rounded-xl border border-white/15 bg-white/10 px-4 py-2.5 text-sm text-white placeholder:text-slate-400 focus:border-sky-400 focus:outline-none">
        <button type="submit" class="rounded-xl bg-blue-600 px-4 py-2.5 text-xs font-bold text-white hover:bg-blue-500 transition cursor-pointer">Tìm</button>
      </form>
    </div>
  </div>
</section>

<section class="mx-auto max-w-7xl px-5 py-14 sm:px-8">
  <?php if ($demos === []): ?>
    <div class="rounded-3xl border border-dashed border-slate-300 bg-white p-14 text-center">
      <p class="text-lg font-extrabold text-slate-950">Không tìm thấy mẫu Demo phù hợp</p>
      <p class="mt-2 text-sm text-slate-600">Thử đổi từ khóa hoặc gửi yêu cầu để SyncViet thiết kế riêng theo ngành hàng của bạn.</p>
      <div class="mt-6 flex justify-center gap-3">
        <a href="/demo" class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-xs font-bold text-slate-800 hover:border-blue-600">Xem tất cả</a>
        <a href="/#bao-gia" class="rounded-xl bg-blue-600 px-4 py-2.5 text-xs font-bold text-white hover:bg-blue-500">Đặt thiết kế riêng</a>
      </div>
    </div>
  <?php else: ?>
    <div class="grid grid-cols-1 gap-7 sm:grid-cols-2 lg:grid-cols-3">
      <?php foreach ($demos as $demo): ?>
        <?php
          $rawThumb = trim((string) ($demo['thumbnail_url'] ?? '')) !== ''
              ? (string) $demo['thumbnail_url']
              : '/assets/demos/demo-corporate.png';
          $thumb = $assetImg($rawThumb);
          $liveUrl = Helpers::sanitizeUrl((string) ($demo['live_url'] ?? ''));
        ?>
        <article class="group flex flex-col overflow-hidden rounded-2xl border border-slate-200/90 bg-white shadow-sm hover:border-blue-300 hover:shadow-2xl hover:shadow-blue-950/10 hover:-translate-y-1 transition-all duration-300">
          <a href="/demo/<?= $e((string) $demo['slug']) ?>" class="block overflow-hidden bg-slate-100 aspect-[16/10] border-b border-slate-100">
            <img src="<?= $e($thumb) ?>" alt="<?= $e((string) $demo['title']) ?>" class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-[1.04]" loading="lazy">
          </a>

          <div class="flex flex-1 flex-col p-5">
            <div class="flex items-center justify-between gap-2 text-xs">
              <span class="rounded-md bg-blue-50 px-2.5 py-0.5 text-[11px] font-bold text-blue-700"><?= $e(Helpers::demoCategoryLabel((string) $demo['category'])) ?></span>
              <?php if (! empty($demo['delivery_time'])): ?>
                <span class="text-[11px] text-slate-500"><?= $e((string) $demo['delivery_time']) ?></span>
              <?php endif; ?>
            </div>

            <a href="/demo/<?= $e((string) $demo['slug']) ?>" class="mt-3 text-base font-extrabold text-slate-950 group-hover:text-blue-600 transition line-clamp-1">
              <?= $e((string) $demo['title']) ?>
            </a>
            <p class="mt-1.5 text-sm leading-relaxed text-slate-600 line-clamp-2 flex-1">
              <?= $e((string) ($demo['tagline'] ?: $demo['summary'])) ?>
            </p>

            <div class="mt-4 flex items-center justify-between gap-3 border-t border-slate-100 pt-3.5 text-xs font-bold">
              <span class="text-sm font-extrabold text-slate-950 tabular-nums"><?= $e((string) ($demo['price_label'] ?: 'Liên hệ')) ?></span>
              <div class="flex items-center gap-3">
                <a href="/demo/<?= $e((string) $demo['slug']) ?>" class="text-slate-700 hover:text-blue-600">Chi tiết →</a>
                <?php if ($liveUrl !== ''): ?>
                  <a href="/preview/<?= $e((string) $demo['slug']) ?>" target="_blank" rel="noopener noreferrer" class="text-blue-600 hover:text-blue-800">Live ↗</a>
                <?php endif; ?>
              </div>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>

    <?php if ($lastPage > 1): ?>
      <div class="mt-12 flex items-center justify-center gap-2">
        <?php for ($p = 1; $p <= $lastPage; $p++): ?>
          <?php
            $qs = http_build_query(array_filter([
                'cat' => $category !== 'all' ? $category : null,
                'q' => $q !== '' ? $q : null,
                'page' => $p > 1 ? $p : null,
            ]));
            $href = '/demo'.($qs !== '' ? '?'.$qs : '');
          ?>
          <a href="<?= $e($href) ?>" class="inline-flex size-10 items-center justify-center rounded-xl text-sm font-bold transition <?= $p === $page ? 'bg-blue-600 text-white shadow-md shadow-blue-600/25' : 'border border-slate-200 bg-white text-slate-700 hover:border-blue-600' ?>">
            <?= $p ?>
          </a>
        <?php endfor; ?>
      </div>
    <?php endif; ?>
  <?php endif; ?>
</section>
