<?php
/** @var array<string, mixed> $demo */
/** @var list<array<string, mixed>> $related */
/** @var array<string, string> $settings */
/** @var string $csrf */

use SyncViet\Helpers;

$e = static fn (?string $s): string => Helpers::e($s);
$assetImg = static fn (string $url): string => str_starts_with($url, '/assets/demos/') && ! str_contains($url, '?') ? $url.'?v=3' : $url;

$rawThumb = trim((string) ($demo['thumbnail_url'] ?? '')) !== ''
    ? (string) $demo['thumbnail_url']
    : '/assets/demos/demo-corporate.png';
$thumb = $assetImg($rawThumb);
$gallery = array_map($assetImg, Helpers::decodeStringList((string) ($demo['gallery_json'] ?? '')));
$allImages = array_values(array_unique(array_merge([$thumb], $gallery)));
$features = Helpers::decodeStringList((string) ($demo['features_json'] ?? ''));
$liveUrl = Helpers::sanitizeUrl((string) ($demo['live_url'] ?? ''));
$techs = array_filter(array_map('trim', explode(',', (string) ($demo['tech_stack'] ?? ''))));
$zalo = preg_replace('/[^\d]/', '', $settings['zalo'] ?? '') ?? '';
?>

<!-- Dark Breadcrumb Strip -->
<div class="bg-[#060913] border-b border-white/10 py-4 text-xs text-slate-400">
  <div class="mx-auto max-w-7xl px-5 sm:px-8 flex items-center gap-2">
    <a href="/" class="hover:text-white transition">Trang chủ</a>
    <span>/</span>
    <a href="/demo" class="hover:text-white transition">Kho Demo</a>
    <span>/</span>
    <span class="font-semibold text-sky-300 truncate"><?= $e((string) $demo['title']) ?></span>
  </div>
</div>

<section class="mx-auto max-w-7xl px-5 py-10 sm:px-8">
  <div class="grid grid-cols-1 gap-10 lg:grid-cols-12 items-start">
    <!-- Left Column: Visual Showcase & Description -->
    <div class="lg:col-span-7 space-y-8">
      <div class="space-y-3">
        <div class="group relative overflow-hidden rounded-2xl border border-slate-200 bg-slate-100 aspect-[16/10] shadow-lg shadow-slate-900/5 cursor-zoom-in" onclick="openLightbox(document.getElementById('mainDemoImg').src)">
          <img id="mainDemoImg" src="<?= $e($allImages[0]) ?>" alt="<?= $e((string) $demo['title']) ?>" class="h-full w-full object-cover">
          <span class="absolute bottom-3 right-3 rounded-lg bg-slate-950/80 px-3 py-1.5 text-xs font-bold text-white backdrop-blur-sm opacity-90 group-hover:opacity-100">
            🔍 Nhấn phóng to
          </span>
        </div>

        <?php if (count($allImages) > 1): ?>
          <div class="grid grid-cols-4 sm:grid-cols-5 gap-2.5">
            <?php foreach ($allImages as $idx => $imgUrl): ?>
              <button type="button" onclick="switchDemoImg('<?= $e($imgUrl) ?>', this)" class="demo-thumb overflow-hidden rounded-xl border-2 aspect-[16/10] transition cursor-pointer <?= $idx === 0 ? 'border-blue-600' : 'border-transparent opacity-70 hover:opacity-100' ?>">
                <img src="<?= $e($imgUrl) ?>" alt="Ảnh xem trước <?= $idx + 1 ?>" class="h-full w-full object-cover">
              </button>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>

      <div class="rounded-3xl border border-slate-200 bg-white p-7 space-y-7 shadow-sm">
        <div>
          <h2 class="text-lg font-extrabold text-slate-950">Mô tả tổng quan dự án</h2>
          <div class="mt-3 space-y-3 text-sm sm:text-[15px] leading-relaxed text-slate-600">
            <?php foreach (preg_split('/\R{2,}/', trim((string) ($demo['description'] ?: $demo['summary']))) ?: [] as $para): ?>
              <p><?= nl2br($e(trim($para))) ?></p>
            <?php endforeach; ?>
          </div>
        </div>

        <?php if ($features !== []): ?>
          <div class="border-t border-slate-100 pt-7">
            <h3 class="text-lg font-extrabold text-slate-950">Hạng mục tính năng bao gồm</h3>
            <ul class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-3">
              <?php foreach ($features as $feat): ?>
                <li class="flex items-start gap-2.5 rounded-xl bg-slate-50 border border-slate-100 p-3 text-sm text-slate-700">
                  <span class="mt-0.5 flex size-4.5 shrink-0 items-center justify-center rounded-full bg-blue-100 text-[10px] font-bold text-blue-700">✓</span>
                  <span><?= $e($feat) ?></span>
                </li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <!-- Right Column: Spec Sheet & Direct Order Form -->
    <div class="lg:col-span-5 space-y-6 lg:sticky lg:top-22">
      <div class="rounded-3xl border border-slate-200 bg-white p-7 shadow-lg shadow-slate-900/5 space-y-5">
        <div class="flex items-center justify-between text-xs">
          <span class="rounded-full bg-blue-50 border border-blue-200 px-3 py-1 font-bold text-blue-700"><?= $e(Helpers::demoCategoryLabel((string) $demo['category'])) ?></span>
          <span class="font-medium text-slate-500 tabular-nums"><?= (int) $demo['views_count'] ?> lượt xem</span>
        </div>

        <div>
          <h1 class="text-2xl font-extrabold tracking-tight text-slate-950 leading-snug"><?= $e((string) $demo['title']) ?></h1>
          <p class="mt-2 text-sm text-slate-600 leading-relaxed"><?= $e((string) $demo['tagline']) ?></p>
        </div>

        <div class="divide-y divide-slate-100 border-y border-slate-100 text-sm">
          <div class="flex justify-between py-3">
            <span class="text-slate-500">Chi phí triển khai</span>
            <span class="font-extrabold text-blue-600 tabular-nums"><?= $e((string) ($demo['price_label'] ?: 'Liên hệ')) ?></span>
          </div>
          <div class="flex justify-between py-3">
            <span class="text-slate-500">Thời gian bàn giao</span>
            <span class="font-bold text-slate-950"><?= $e((string) ($demo['delivery_time'] ?: '5 – 7 ngày')) ?></span>
          </div>
          <?php if ($techs !== []): ?>
            <div class="flex justify-between gap-4 py-3">
              <span class="text-slate-500 shrink-0">Công nghệ</span>
              <span class="text-right font-semibold text-slate-800"><?= $e(implode(' · ', $techs)) ?></span>
            </div>
          <?php endif; ?>
        </div>

        <div class="flex flex-col gap-2.5">
          <?php if ($liveUrl !== ''): ?>
            <a href="/preview/<?= $e((string) $demo['slug']) ?>" target="_blank" rel="noopener noreferrer" class="w-full rounded-xl bg-gradient-to-r from-blue-600 to-sky-500 py-3.5 text-center text-sm font-bold text-white shadow-lg shadow-blue-600/25 hover:brightness-110 transition">
              Mở Live Demo (PC &amp; Mobile) ↗
            </a>
          <?php endif; ?>
          <?php if ($zalo !== ''): ?>
            <a href="https://zalo.me/<?= $e($zalo) ?>" target="_blank" rel="noopener noreferrer" class="w-full rounded-xl border border-slate-300 bg-white py-3 text-center text-sm font-bold text-slate-900 hover:border-blue-600 hover:text-blue-600 transition">
              Chat Zalo trao đổi mẫu này ↗
            </a>
          <?php endif; ?>
        </div>
      </div>

      <!-- Direct Order Form -->
      <div class="rounded-3xl border border-slate-800 bg-[#0B1120] p-7 text-white shadow-xl">
        <h2 class="text-base font-extrabold text-white">Đặt làm website theo mẫu này</h2>
        <p class="mt-1 text-xs text-slate-400">Để lại SĐT/Zalo — SyncViet tư vấn tùy biến màu sắc &amp; tính năng theo đúng thương hiệu của bạn.</p>

        <form method="POST" action="/lien-he" class="mt-5 space-y-3.5">
          <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
          <input type="hidden" name="return_to" value="/demo/<?= $e((string) $demo['slug']) ?>">
          <input type="hidden" name="demo_slug" value="<?= $e((string) $demo['slug']) ?>">
          <input type="hidden" name="service_interest" value="Đặt làm mẫu Demo: <?= $e((string) $demo['title']) ?>">
          <div class="hidden" aria-hidden="true"><input type="text" name="website_hp" tabindex="-1"></div>

          <input type="text" name="full_name" required maxlength="140" placeholder="Họ tên của bạn *" class="w-full rounded-xl border border-white/15 bg-white/10 px-4 py-3 text-sm text-white placeholder:text-slate-400 focus:border-sky-400 focus:outline-none">
          <input type="tel" name="phone" required maxlength="60" placeholder="Số điện thoại / Zalo *" class="w-full rounded-xl border border-white/15 bg-white/10 px-4 py-3 text-sm text-white placeholder:text-slate-400 focus:border-sky-400 focus:outline-none">
          <textarea name="message" rows="2" maxlength="1000" placeholder="Ghi chú ngành hàng hoặc yêu cầu chỉnh sửa thêm..." class="w-full rounded-xl border border-white/15 bg-white/10 px-4 py-3 text-sm text-white placeholder:text-slate-400 focus:border-sky-400 focus:outline-none"></textarea>
          <button type="submit" class="w-full rounded-xl bg-gradient-to-r from-blue-600 to-sky-500 px-4 py-3 text-sm font-bold text-white shadow-lg shadow-blue-600/30 hover:brightness-110 transition cursor-pointer">
            Gửi yêu cầu làm mẫu này →
          </button>
        </form>
      </div>
    </div>
  </div>

  <?php if ($related !== []): ?>
    <div class="mt-16 border-t border-slate-200 pt-12">
      <h2 class="text-xl font-extrabold text-slate-950 mb-6">Sản phẩm Demo liên quan</h2>
      <div class="grid grid-cols-1 gap-7 sm:grid-cols-2 lg:grid-cols-3">
        <?php foreach ($related as $item): ?>
          <a href="/demo/<?= $e((string) $item['slug']) ?>" class="group block overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm hover:border-blue-300 hover:shadow-xl transition">
            <div class="overflow-hidden bg-slate-100 aspect-[16/10]">
              <img src="<?= $e($assetImg((string) ($item['thumbnail_url'] ?: '/assets/demos/demo-corporate.png'))) ?>" alt="<?= $e((string) $item['title']) ?>" class="h-full w-full object-cover group-hover:scale-[1.04] transition duration-500" loading="lazy">
            </div>
            <div class="p-4">
              <p class="text-[11px] font-bold uppercase tracking-wider text-blue-600"><?= $e(Helpers::demoCategoryLabel((string) $item['category'])) ?></p>
              <h3 class="mt-1 text-sm font-extrabold text-slate-950 group-hover:text-blue-600 line-clamp-1"><?= $e((string) $item['title']) ?></h3>
            </div>
          </a>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endif; ?>
</section>

<!-- Image Lightbox Modal -->
<div id="demoLightbox" class="hidden fixed inset-0 z-50 bg-slate-950/92 backdrop-blur-sm p-4 flex items-center justify-center" onclick="this.classList.add('hidden')">
  <button type="button" class="absolute top-5 right-6 rounded-lg bg-white/10 px-3 py-1.5 text-white text-xs font-bold hover:bg-white/20 cursor-pointer" aria-label="Đóng">Đóng ✕</button>
  <img id="lightboxImg" src="" alt="Xem ảnh lớn" class="max-h-[90vh] max-w-[95vw] rounded-2xl border border-white/15 shadow-2xl" onclick="event.stopPropagation()">
</div>

<script>
  function switchDemoImg(url, btn) {
    document.getElementById('mainDemoImg').src = url;
    document.querySelectorAll('.demo-thumb').forEach((el) => {
      el.classList.remove('border-blue-600');
      el.classList.add('border-transparent', 'opacity-70');
    });
    btn.classList.add('border-blue-600');
    btn.classList.remove('border-transparent', 'opacity-70');
  }
  function openLightbox(url) {
    document.getElementById('lightboxImg').src = url;
    document.getElementById('demoLightbox').classList.remove('hidden');
  }
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') document.getElementById('demoLightbox')?.classList.add('hidden');
  });
</script>
