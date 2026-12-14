<?php
/** @var array<string, string> $settings */
/** @var list<array<string, mixed>> $demos */
/** @var int $totalDemos */
/** @var list<array<string, mixed>> $packages */
/** @var list<array<string, mixed>> $posts */
/** @var string $csrf */
/** @var string $preselectedDemo */
/** @var string $preselectedPackage */

use SyncViet\Helpers;

$e = static fn (?string $s): string => Helpers::e($s);
$zalo = preg_replace('/[^\d]/', '', $settings['zalo'] ?? '') ?? '';
$telegram = ltrim(trim($settings['telegram'] ?? ''), '@');
$hotline = trim($settings['hotline'] ?? '');
$hotlineDigits = preg_replace('/[^\d+]/', '', $hotline) ?? '';
$email = trim($settings['email'] ?? '');
$categories = Helpers::demoCategories();

$assetImg = static function (string $url): string {
    if (str_starts_with($url, '/assets/demos/') && ! str_contains($url, '?')) {
        return $url.'?v=3';
    }

    return $url;
};

// Split hero title cleanly for gradient highlight when formatted with em-dash
$heroTitle = trim((string) ($settings['hero_title'] ?? 'Thiết kế Website Chuyên Nghiệp — Sẵn Sàng Ra Đơn Cho Doanh Nghiệp'));
$heroParts = preg_split('/\s*[—–]\s*/u', $heroTitle, 2) ?: [$heroTitle];
$heroLead = $heroParts[0] ?? $heroTitle;
$heroAccent = $heroParts[1] ?? '';

// Interactive Hero Stage items (4 distinct verticals backed by live DB demos when available)
$stageItems = [];
$fallbackStage = [
    ['tab' => 'Bán hàng', 'url' => 'https://aura-fashion.vn', 'img' => '/assets/demos/demo-ecommerce.png?v=3', 'title' => 'Aura Commerce — Thời trang Cao cấp', 'price' => 'Từ 10.900.000 ₫', 'metric' => '0.42s TTFB · VietQR', 'slug' => 'aura-commerce-web-ban-hang-thoi-trang'],
    ['tab' => 'AI / SaaS', 'url' => 'https://nexahub.io', 'img' => '/assets/demos/demo-saas.png?v=3', 'title' => 'NexaHub — Sàn Công cụ AI & SaaS', 'price' => 'Từ 18.000.000 ₫', 'metric' => '99.98% Uptime · VNĐ/USD', 'slug' => 'nexahub-san-san-pham-so-va-cong-cu-ai'],
    ['tab' => 'Nha khoa', 'url' => 'https://luminaclinic.vn', 'img' => '/assets/demos/demo-landing.png?v=3', 'title' => 'Lumina Dental — Landing Chuyển đổi', 'price' => 'Từ 2.900.000 ₫', 'metric' => 'Chốt lịch Ads · Telegram', 'slug' => 'lumina-dental-landing-page-nha-khoa'],
    ['tab' => 'Kiến trúc', 'url' => 'https://vesta-arch.com', 'img' => '/assets/demos/demo-corporate.png?v=3', 'title' => 'Vesta Arch — Hồ sơ Năng lực B2B', 'price' => 'Từ 6.900.000 ₫', 'metric' => '100 SEO Score · Schema', 'slug' => 'vesta-architecture-web-doanh-nghiep-kien-truc'],
];

if ($demos !== []) {
    $tabLabels = ['ecommerce' => 'Bán hàng', 'saas' => 'AI / SaaS', 'landing' => 'Landing Page', 'corporate' => 'Doanh nghiệp', 'realestate' => 'Bất động sản', 'booking' => 'Đặt lịch'];
    $demoDomains = ['ecommerce' => 'https://aura-fashion.vn', 'saas' => 'https://nexahub.io', 'landing' => 'https://luminaclinic.vn', 'corporate' => 'https://vesta-arch.com', 'realestate' => 'https://skyline-homes.vn', 'booking' => 'https://serene-spa.vn'];
    foreach (array_slice($demos, 0, 4) as $idx => $d) {
        $cat = (string) ($d['category'] ?? 'corporate');
        $imgUrl = trim((string) ($d['thumbnail_url'] ?? '')) !== '' ? $assetImg((string) $d['thumbnail_url']) : ($fallbackStage[$idx]['img'] ?? '/assets/demos/demo-ecommerce.png?v=3');
        $stageItems[] = [
            'tab' => $tabLabels[$cat] ?? Helpers::demoCategoryLabel($cat),
            'url' => $demoDomains[$cat] ?? 'https://syncviet.com',
            'img' => $imgUrl,
            'title' => (string) $d['title'],
            'price' => (string) ($d['price_label'] ?: 'Báo giá chi tiết'),
            'metric' => (string) ($d['delivery_time'] ?: '5 – 7 ngày').' · Mobile Ready',
            'slug' => (string) $d['slug'],
        ];
    }
}
if ($stageItems === []) {
    $stageItems = $fallbackStage;
}

$marqueeItems = [
    'PHP 8.4 & Laravel Architecture',
    'Tailwind CSS 4 Responsive',
    'Google PageSpeed 95–100',
    'Cloudflare SSL & Bảo mật',
    'Google Analytics 4 (GA4)',
    'Google Search Console & Sitemap XML',
    'Thông báo đơn Telegram Bot',
    'Thanh toán VietQR Tự động',
    'Tự động nén ảnh WebP',
    'Schema JSON-LD Chuẩn SEO',
    'Bàn giao 100% Mã nguồn',
    'Bảo hành kỹ thuật 12 tháng',
];
?>

<!-- ═══════════════════════════════════════════════════════════════════════
     SECTION 1: CINEMATIC DARK INTERACTIVE HERO + MULTI-DEVICE SHOWCASE
     ═══════════════════════════════════════════════════════════════════════ -->
<section id="heroSection" class="relative overflow-hidden bg-[#060913] text-white border-b border-white/10">
  <!-- Subtle Grid + GPU-Only Ambient Glow & Mouse Spotlight (Zero Heavy Blur Filter) -->
  <div class="pointer-events-none absolute inset-0 sv-hero-grid"></div>
  <div id="heroSpotlight" class="sv-spotlight-orb"></div>
  <div class="pointer-events-none absolute -top-44 -right-24 h-[620px] w-[620px] rounded-full sv-glow-blue"></div>
  <div class="pointer-events-none absolute -bottom-24 -left-32 h-[500px] w-[500px] rounded-full sv-glow-cyan"></div>

  <div class="relative mx-auto max-w-7xl px-5 pt-12 pb-16 sm:px-8 sm:pt-16 sm:pb-24">
    <div class="grid grid-cols-1 gap-12 lg:grid-cols-12 lg:items-center">
      <!-- Left Copy Column -->
      <div class="lg:col-span-5 space-y-6">
        <div class="inline-flex items-center gap-2.5 rounded-full border border-sky-400/25 bg-sky-500/10 px-3.5 py-1.5 text-xs font-semibold text-sky-300 backdrop-blur-md">
          <span class="relative flex size-2">
            <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-75"></span>
            <span class="relative inline-flex size-2 rounded-full bg-emerald-400"></span>
          </span>
          <span>SyncViet Studio · Nhận thiết kế trọn gói 3–10 ngày</span>
        </div>

        <h1 class="text-3xl sm:text-4xl lg:text-[44px] xl:text-[48px] font-extrabold tracking-[-0.035em] leading-[1.1]">
          <span class="block text-white"><?= $e($heroLead) ?></span>
          <?php if ($heroAccent !== ''): ?>
            <span class="mt-1.5 block bg-gradient-to-r from-sky-300 via-blue-400 to-cyan-300 bg-clip-text text-transparent">
              <?= $e($heroAccent) ?>
            </span>
          <?php endif; ?>
        </h1>

        <p class="text-[15px] sm:text-base leading-relaxed text-slate-300">
          <?= $e($settings['hero_subtitle'] ?? 'Thiết kế riêng theo nhận diện thương hiệu, tải trang dưới 1 giây, chuẩn SEO Google và tích hợp thông báo đơn hàng trực tiếp về Telegram & Zalo.') ?>
        </p>

        <div class="flex flex-wrap items-center gap-3 pt-1">
          <a href="/demo" class="group inline-flex items-center gap-2 rounded-xl bg-gradient-to-r from-blue-600 to-sky-500 px-5 py-3.5 text-sm font-bold text-white shadow-xl shadow-blue-600/30 hover:brightness-110 transition">
            <span>Khám phá Kho Demo (<?= (int) $totalDemos ?>)</span>
            <svg class="size-4 transition-transform group-hover:translate-x-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
          </a>
          <a href="#uoc-tinh-chi-phi" class="inline-flex items-center gap-2 rounded-xl border border-white/15 bg-white/[0.06] px-5 py-3.5 text-sm font-semibold text-white backdrop-blur-md hover:border-sky-400/50 hover:bg-white/10 transition">
            <svg class="size-4 text-sky-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="4" y="2" width="16" height="20" rx="2"/><line x1="8" y1="6" x2="16" y2="6"/><line x1="8" y1="10" x2="8" y2="10"/><line x1="12" y1="10" x2="12" y2="10"/><line x1="16" y1="10" x2="16" y2="10"/><line x1="8" y1="14" x2="8" y2="14"/><line x1="12" y1="14" x2="12" y2="14"/><line x1="16" y1="14" x2="16" y2="14"/></svg>
            <span>Tính chi phí nhanh</span>
          </a>
        </div>

        <!-- 4 Grounded Studio Proof Points -->
        <div class="grid grid-cols-2 gap-3 pt-5 border-t border-white/10 text-xs">
          <div class="flex items-center gap-2 text-slate-300">
            <span class="flex size-6 shrink-0 items-center justify-center rounded-lg bg-emerald-500/15 text-emerald-400">✓</span>
            <span><strong class="text-white">PageSpeed 95–100</strong> mượt Mobile</span>
          </div>
          <div class="flex items-center gap-2 text-slate-300">
            <span class="flex size-6 shrink-0 items-center justify-center rounded-lg bg-sky-500/15 text-sky-400">✓</span>
            <span><strong class="text-white">Toàn quyền</strong> mã nguồn riêng</span>
          </div>
          <div class="flex items-center gap-2 text-slate-300">
            <span class="flex size-6 shrink-0 items-center justify-center rounded-lg bg-blue-500/15 text-blue-400">✓</span>
            <span><strong class="text-white">Làm việc 1–1</strong> với kỹ sư</span>
          </div>
          <div class="flex items-center gap-2 text-slate-300">
            <span class="flex size-6 shrink-0 items-center justify-center rounded-lg bg-amber-500/15 text-amber-400">✓</span>
            <span><strong class="text-white">Bảo hành 12 tháng</strong> miễn phí</span>
          </div>
        </div>
      </div>

      <!-- Right Interactive Multi-Device Showcase Stage -->
      <div class="lg:col-span-7 relative">
        <!-- Switcher Tabs + Live URL Indicator -->
        <div class="mb-3.5 flex flex-wrap items-center justify-between gap-2.5">
          <div class="flex flex-wrap items-center gap-1.5 rounded-xl border border-white/10 bg-white/[0.04] p-1 backdrop-blur-md" role="tablist" aria-label="Xem trước mẫu giao diện">
            <?php foreach ($stageItems as $idx => $item): ?>
              <button
                type="button"
                data-stage-idx="<?= $idx ?>"
                class="hero-stage-tab rounded-lg px-3 py-1.5 text-xs font-semibold transition cursor-pointer <?= $idx === 0 ? 'bg-blue-600 text-white shadow-md shadow-blue-600/30' : 'text-slate-300 hover:bg-white/10 hover:text-white' ?>">
                <?= $e($item['tab']) ?>
              </button>
            <?php endforeach; ?>
          </div>

          <div class="hidden sm:inline-flex items-center gap-2 rounded-full border border-emerald-400/25 bg-emerald-500/10 px-3 py-1 text-[11px] font-semibold text-emerald-300">
            <span class="size-1.5 rounded-full bg-emerald-400"></span>
            <span id="heroStageUrl" class="font-mono"><?= $e($stageItems[0]['url']) ?></span>
          </div>
        </div>

        <!-- Main Luminous Studio Showcase Frame (Zero Double Browser Bar) -->
        <div class="relative rounded-2xl border border-white/15 bg-[#0D1424]/95 p-1.5 shadow-[0_32px_90px_-20px_rgba(37,99,235,0.45)]">
          <!-- High-Resolution Demo Visual -->
          <div class="relative aspect-[16/10] rounded-xl bg-[#0B1120] overflow-hidden">
            <img
              id="heroStageImg"
              src="<?= $e($stageItems[0]['img']) ?>"
              alt="<?= $e($stageItems[0]['title']) ?>"
              class="sv-stage-img h-full w-full object-cover"
              loading="eager"
            >
          </div>

          <!-- Clean Interactive Stage Caption Bar (Zero Overlap!) -->
          <div class="mt-1.5 flex flex-wrap items-center justify-between gap-3 rounded-xl bg-[#090E1A] px-4 py-3">
            <div class="min-w-0">
              <p id="heroStageTitle" class="text-xs sm:text-sm font-bold text-white truncate"><?= $e($stageItems[0]['title']) ?></p>
              <p id="heroStageMeta" class="mt-0.5 text-[11px] text-sky-300 font-medium"><?= $e($stageItems[0]['price']) ?> &middot; <?= $e($stageItems[0]['metric']) ?></p>
            </div>
            <a id="heroStageLink" href="/demo/<?= $e($stageItems[0]['slug']) ?>" class="inline-flex items-center gap-1.5 rounded-lg bg-blue-600/20 border border-blue-400/30 px-3.5 py-1.5 text-xs font-bold text-sky-200 hover:bg-blue-600 hover:text-white transition shrink-0">
              <span>Xem chi tiết</span>
              <span>→</span>
            </a>
          </div>
        </div>

        <!-- Live Telemetry Strip Directly Under Showcase (Clean Zero-Overlap Layout) -->
        <div class="mt-3.5 grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div class="flex items-center gap-3 rounded-2xl border border-emerald-400/20 bg-white/[0.04] px-4 py-3 backdrop-blur-md">
            <div class="relative flex size-10 shrink-0 items-center justify-center">
              <svg class="size-10 -rotate-90" viewBox="0 0 36 36">
                <circle cx="18" cy="18" r="15" fill="none" stroke="rgba(16,185,129,0.2)" stroke-width="3"/>
                <circle cx="18" cy="18" r="15" fill="none" stroke="#10B981" stroke-width="3" stroke-dasharray="94.2" stroke-dashoffset="2" stroke-linecap="round"/>
              </svg>
              <span class="absolute text-xs font-extrabold text-emerald-400 tabular-nums">99</span>
            </div>
            <div class="min-w-0 leading-tight">
              <p class="text-xs font-bold text-white">Google PageSpeed Verified</p>
              <p class="mt-0.5 text-[11px] text-emerald-400 font-medium truncate">Tải trang &lt; 0.8s · Chuẩn Mobile</p>
            </div>
          </div>

          <div class="flex items-center gap-3 rounded-2xl border border-sky-400/20 bg-white/[0.04] px-4 py-3 backdrop-blur-md">
            <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-sky-500 to-blue-600 text-white shadow-md">
              <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/></svg>
            </span>
            <div class="min-w-0 leading-tight">
              <p class="text-xs font-bold text-white flex items-center gap-1.5">
                <span>Báo đơn tự động Telegram</span>
                <span class="size-1.5 rounded-full bg-emerald-400"></span>
              </p>
              <p class="mt-0.5 text-[11px] text-slate-300 truncate">Nhận thông tin khách trong 1 giây</p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ═══════════════════════════════════════════════════════════════════════
     SECTION 2: SILKY 120FPS SEAMLESS TECH & INTEGRATION MARQUEE
     ═══════════════════════════════════════════════════════════════════════ -->
<div class="sv-marquee-wrap overflow-hidden border-b border-slate-200 bg-white py-4 select-none">
  <div class="sv-marquee-track">
    <?php for ($loop = 0; $loop < 2; $loop++): ?>
      <div class="sv-marquee-group" <?= $loop === 1 ? 'aria-hidden="true"' : '' ?>>
        <?php foreach ($marqueeItems as $mItem): ?>
          <div class="flex items-center gap-2.5 text-xs sm:text-[13px] font-semibold text-slate-600 whitespace-nowrap">
            <span class="size-1.5 rounded-full bg-blue-600 shrink-0"></span>
            <span><?= $e($mItem) ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endfor; ?>
  </div>
</div>

<!-- ═══════════════════════════════════════════════════════════════════════
     SECTION 3: APPLE / STRIPE VISUAL ENGINEERING BENTO GRID
     ═══════════════════════════════════════════════════════════════════════ -->
<section id="nang-luc" class="py-20 bg-[#F8FAFC]">
  <div class="mx-auto max-w-7xl px-5 sm:px-8">
    <div class="sv-reveal max-w-2xl mb-12">
      <span class="inline-flex items-center gap-2 rounded-full border border-blue-200 bg-blue-50 px-3 py-1 text-[11px] font-bold uppercase tracking-[0.14em] text-blue-700">
        Năng lực kỹ thuật thực chiến
      </span>
      <h2 class="mt-3 text-2xl sm:text-4xl font-extrabold tracking-tight text-slate-950 leading-tight">
        Website không chỉ đẹp mắt — mà phải <span class="text-blue-600">nhanh, chuẩn SEO &amp; ra đơn thật</span>
      </h2>
      <p class="mt-3 text-sm sm:text-base text-slate-600 leading-relaxed">
        Mọi sản phẩm do SyncViet bàn giao đều được viết mã nguồn gọn sạch, tối ưu tốc độ phản hồi máy chủ và tích hợp sẵn công cụ đo lường chuyển đổi cho chủ doanh nghiệp.
      </p>
    </div>

    <div class="grid grid-cols-1 gap-5 lg:grid-cols-12">
      <!-- BENTO CARD 1: Google PageSpeed 99/100 Visual Gauge (Dark Flagship Card) -->
      <div class="sv-reveal lg:col-span-7 relative overflow-hidden rounded-3xl border border-slate-800 bg-[#0B1120] p-7 sm:p-9 text-white shadow-xl shadow-slate-900/10">
        <div class="pointer-events-none absolute -top-24 -right-24 h-64 w-64 rounded-full bg-emerald-500/15 blur-3xl"></div>
        <div class="relative flex flex-col justify-between h-full gap-7">
          <div>
            <div class="flex items-center justify-between gap-4">
              <span class="rounded-full border border-emerald-400/25 bg-emerald-500/10 px-3 py-1 text-[11px] font-bold text-emerald-300">
                ⚡ Core Web Vitals Verified
              </span>
              <span class="font-mono text-xs text-slate-400">Mobile &amp; Desktop</span>
            </div>
            <h3 class="mt-4 text-xl sm:text-2xl font-extrabold tracking-tight text-white">
              Tốc độ tải trang dưới 1 giây — giữ chân khách từ cú chạm đầu tiên
            </h3>
            <p class="mt-2 text-sm text-slate-400 leading-relaxed">
              Không dùng theme nặng nề hay hàng chục plugin rác. Ảnh tự động chuyển định dạng WebP, CSS tinh gọn và cache trình duyệt chuẩn quốc tế.
            </p>
          </div>

          <!-- 4 Crisp PageSpeed Rings -->
          <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
            <?php
              $vitals = [
                  ['score' => 99, 'label' => 'Hiệu suất', 'offset' => '2'],
                  ['score' => 100, 'label' => 'Chuẩn SEO', 'offset' => '0'],
                  ['score' => 100, 'label' => 'Thực hành tốt', 'offset' => '0'],
                  ['score' => 98, 'label' => 'Trải nghiệm', 'offset' => '4'],
              ];
              foreach ($vitals as $v):
            ?>
              <div class="flex flex-col items-center rounded-2xl border border-white/10 bg-white/[0.03] p-4">
                <div class="relative flex size-16 items-center justify-center">
                  <svg class="size-16 -rotate-90" viewBox="0 0 44 44">
                    <circle cx="22" cy="22" r="18" fill="none" stroke="rgba(16,185,129,0.16)" stroke-width="3.5"/>
                    <circle cx="22" cy="22" r="18" fill="none" stroke="#10B981" stroke-width="3.5" stroke-dasharray="113.1" stroke-dashoffset="<?= $v['offset'] ?>" stroke-linecap="round"/>
                  </svg>
                  <span class="absolute text-base font-extrabold text-emerald-400 tabular-nums"><?= $v['score'] ?></span>
                </div>
                <span class="mt-2.5 text-xs font-semibold text-slate-200"><?= $e($v['label']) ?></span>
              </div>
            <?php endforeach; ?>
          </div>

          <!-- Load Speed Comparison Bar -->
          <div class="space-y-2.5 rounded-2xl border border-white/10 bg-white/[0.03] p-4 text-xs">
            <div class="space-y-1.5">
              <div class="flex justify-between font-semibold">
                <span class="text-sky-300">Website SyncViet (Mã nguồn sạch)</span>
                <span class="text-emerald-400 font-mono">0.42 giây</span>
              </div>
              <div class="h-2 w-full rounded-full bg-white/10 overflow-hidden">
                <div class="h-full w-[16%] rounded-full bg-gradient-to-r from-blue-500 to-emerald-400"></div>
              </div>
            </div>
            <div class="space-y-1.5 pt-1">
              <div class="flex justify-between text-slate-400">
                <span>Website mẫu kéo thả thông thường</span>
                <span class="font-mono text-rose-400">4.20 giây</span>
              </div>
              <div class="h-2 w-full rounded-full bg-white/10 overflow-hidden">
                <div class="h-full w-[88%] rounded-full bg-slate-600"></div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- BENTO CARD 2: Instant Telegram Bot Lead Alert Mockup -->
      <div class="sv-reveal lg:col-span-5 relative overflow-hidden rounded-3xl border border-blue-200/80 bg-gradient-to-br from-blue-600 via-blue-700 to-slate-900 p-7 sm:p-8 text-white shadow-xl shadow-blue-900/15 flex flex-col justify-between gap-6">
        <div class="pointer-events-none absolute -bottom-16 -right-16 h-48 w-48 rounded-full bg-cyan-400/25 blur-3xl"></div>
        <div class="relative">
          <span class="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-1 text-[11px] font-bold text-white backdrop-blur-sm">
            <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/></svg>
            Tự động hóa chốt đơn
          </span>
          <h3 class="mt-4 text-xl font-extrabold tracking-tight">Khách điền Form — báo ngay về Telegram trong 1 giây</h3>
          <p class="mt-2 text-sm text-blue-100/90 leading-relaxed">
            Không bỏ sót bất kỳ khách hàng tiềm năng nào dù bạn đang di chuyển. Quản lý tập trung ngay trên điện thoại.
          </p>
        </div>

        <!-- Realistic Telegram Chat Notification Card -->
        <div class="relative rounded-2xl border border-white/15 bg-[#0B1426]/90 p-4 shadow-2xl backdrop-blur-md">
          <div class="flex items-center justify-between border-b border-white/10 pb-2.5 mb-3">
            <div class="flex items-center gap-2.5">
              <span class="flex size-8 items-center justify-center rounded-full bg-gradient-to-br from-sky-400 to-blue-600 text-xs font-extrabold text-white">SV</span>
              <div class="leading-tight">
                <p class="text-xs font-bold text-white">SyncViet Lead Bot</p>
                <p class="text-[10px] text-sky-400">bot · thông báo tự động</p>
              </div>
            </div>
            <span class="rounded-md bg-emerald-500/20 px-2 py-0.5 text-[10px] font-bold text-emerald-300">Vừa xong</span>
          </div>
          <div class="space-y-1.5 text-xs text-slate-200 leading-relaxed">
            <p class="font-bold text-sky-300">🚀 KHÁCH HÀNG MỚI TỪ WEBSITE</p>
            <p>• <strong>Họ tên:</strong> Trần Quốc Bảo</p>
            <p>• <strong>SĐT / Zalo:</strong> <span class="rounded bg-white/10 px-1.5 py-0.5 font-mono text-sky-300">0908.xxx.868</span></p>
            <p>• <strong>Nhu cầu:</strong> Website Bán Hàng Pro + VietQR</p>
            <p class="pt-1.5 text-[11px] font-semibold text-sky-400">👉 Mở trang quản lý khách hàng ↗</p>
          </div>
        </div>
      </div>

      <!-- BENTO CARD 3: Google SEO #1 SERP Visual Preview -->
      <div class="sv-reveal lg:col-span-5 rounded-3xl border border-slate-200 bg-white p-7 sm:p-8 shadow-sm flex flex-col justify-between gap-6">
        <div>
          <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 border border-emerald-200 px-3 py-1 text-[11px] font-bold text-emerald-700">
            Chuẩn SEO Google từ gốc
          </span>
          <h3 class="mt-4 text-xl font-extrabold tracking-tight text-slate-950">Sẵn sàng lên Top Google bền vững</h3>
          <p class="mt-2 text-sm text-slate-600 leading-relaxed">
            Tự động xuất Sitemap XML mỗi khi đăng bài hoặc thêm sản phẩm mới, cấu trúc thẻ Heading, OpenGraph &amp; Schema JSON-LD chuẩn kỹ thuật.
          </p>
        </div>

        <!-- Realistic Google Search SERP Preview -->
        <div class="rounded-2xl border border-slate-200 bg-slate-50/80 p-4 space-y-2.5">
          <div class="flex items-center gap-2 text-xs">
            <span class="flex size-6 items-center justify-center rounded-full bg-blue-600 text-[10px] font-bold text-white">G</span>
            <div class="leading-tight">
              <p class="font-semibold text-slate-900">Thương Hiệu Của Bạn</p>
              <p class="text-[11px] text-emerald-700 font-mono">https://thuonghieu.vn &rsaquo; san-pham</p>
            </div>
          </div>
          <p class="text-sm font-bold text-blue-700 leading-snug">
            Website Chính Hãng — Giao Hàng Nhanh, Bảo Hành Trọn Đời
          </p>
          <p class="text-xs text-slate-600 leading-relaxed">
            Cấu trúc chuẩn Google Search Console, tự động lập chỉ mục sản phẩm &amp; hiển thị đẹp khi chia sẻ Zalo, Facebook.
          </p>
          <div class="flex flex-wrap gap-1.5 pt-1">
            <span class="rounded-md border border-slate-200 bg-white px-2 py-0.5 text-[11px] font-semibold text-blue-700">Sitemap XML</span>
            <span class="rounded-md border border-slate-200 bg-white px-2 py-0.5 text-[11px] font-semibold text-blue-700">Schema SEO</span>
            <span class="rounded-md border border-slate-200 bg-white px-2 py-0.5 text-[11px] font-semibold text-blue-700">GA4 Tracking</span>
          </div>
        </div>
      </div>

      <!-- BENTO CARD 4: 4 Core Services Matrix (#dich-vu) -->
      <div id="dich-vu" class="sv-reveal lg:col-span-7 rounded-3xl border border-slate-200 bg-white p-7 sm:p-8 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-6">
          <div>
            <span class="text-[11px] font-bold uppercase tracking-[0.14em] text-blue-600">Chuyên môn triển khai</span>
            <h3 class="mt-1 text-xl font-extrabold tracking-tight text-slate-950">4 Giải pháp thiết kế theo mục tiêu kinh doanh</h3>
          </div>
          <a href="#bao-gia" class="text-xs font-bold text-blue-600 hover:text-blue-800">Tư vấn chọn gói →</a>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div class="group rounded-2xl border border-slate-200/90 bg-slate-50/70 p-5 hover:border-blue-300 hover:bg-blue-50/40 transition">
            <div class="flex items-center justify-between">
              <span class="flex size-9 items-center justify-center rounded-xl bg-blue-600 text-white font-bold text-xs shadow-sm">01</span>
              <span class="rounded-full bg-white border border-slate-200 px-2.5 py-0.5 text-[11px] font-bold text-slate-700">2 – 3 ngày</span>
            </div>
            <h4 class="mt-3.5 text-[15px] font-bold text-slate-950">Landing Page Chạy Ads</h4>
            <p class="mt-1.5 text-xs leading-relaxed text-slate-600">Tối ưu chuyển đổi Facebook/TikTok/Google Ads. Biểu mẫu báo khách tức thì về Telegram &amp; Zalo.</p>
            <p class="mt-3 text-xs font-extrabold text-blue-600">Từ 2.900.000 ₫</p>
          </div>

          <div class="group rounded-2xl border border-slate-200/90 bg-slate-50/70 p-5 hover:border-blue-300 hover:bg-blue-50/40 transition">
            <div class="flex items-center justify-between">
              <span class="flex size-9 items-center justify-center rounded-xl bg-slate-900 text-white font-bold text-xs shadow-sm">02</span>
              <span class="rounded-full bg-white border border-slate-200 px-2.5 py-0.5 text-[11px] font-bold text-slate-700">5 – 7 ngày</span>
            </div>
            <h4 class="mt-3.5 text-[15px] font-bold text-slate-950">Website Doanh Nghiệp</h4>
            <p class="mt-1.5 text-xs leading-relaxed text-slate-600">Nâng tầm uy tín B2B, kiến trúc, nha khoa, dịch vụ. Kèm trang quản trị Blog SEO &amp; Hồ sơ năng lực.</p>
            <p class="mt-3 text-xs font-extrabold text-blue-600">Từ 6.900.000 ₫</p>
          </div>

          <div class="group rounded-2xl border border-slate-200/90 bg-slate-50/70 p-5 hover:border-blue-300 hover:bg-blue-50/40 transition">
            <div class="flex items-center justify-between">
              <span class="flex size-9 items-center justify-center rounded-xl bg-sky-600 text-white font-bold text-xs shadow-sm">03</span>
              <span class="rounded-full bg-white border border-slate-200 px-2.5 py-0.5 text-[11px] font-bold text-slate-700">7 – 10 ngày</span>
            </div>
            <h4 class="mt-3.5 text-[15px] font-bold text-slate-950">Website Bán Hàng Pro</h4>
            <p class="mt-1.5 text-xs leading-relaxed text-slate-600">Danh mục, lọc sản phẩm, giỏ hàng mượt trên Mobile, thanh toán VietQR tự động hoặc chốt qua Zalo.</p>
            <p class="mt-3 text-xs font-extrabold text-blue-600">Từ 10.900.000 ₫</p>
          </div>

          <div class="group rounded-2xl border border-slate-200/90 bg-slate-50/70 p-5 hover:border-blue-300 hover:bg-blue-50/40 transition">
            <div class="flex items-center justify-between">
              <span class="flex size-9 items-center justify-center rounded-xl bg-emerald-600 text-white font-bold text-xs shadow-sm">04</span>
              <span class="rounded-full bg-white border border-slate-200 px-2.5 py-0.5 text-[11px] font-bold text-slate-700">2 – 4 tuần</span>
            </div>
            <h4 class="mt-3.5 text-[15px] font-bold text-slate-950">Hệ Thống Web / SaaS</h4>
            <p class="mt-1.5 text-xs leading-relaxed text-slate-600">Lập trình theo nghiệp vụ riêng: đặt lịch hẹn, sàn sản phẩm số đa gian hàng, cổng thành viên &amp; CRM.</p>
            <p class="mt-3 text-xs font-extrabold text-blue-600">Báo giá theo tính năng</p>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ═══════════════════════════════════════════════════════════════════════
     SECTION 4: VIVID INTERACTIVE KHO SẢN PHẨM DEMO
     ═══════════════════════════════════════════════════════════════════════ -->
<section id="kho-demo" class="py-20 bg-white border-y border-slate-200/80">
  <div class="mx-auto max-w-7xl px-5 sm:px-8">
    <div class="sv-reveal flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
      <div>
        <span class="inline-flex items-center gap-2 rounded-full border border-blue-200 bg-blue-50 px-3 py-1 text-[11px] font-bold uppercase tracking-[0.14em] text-blue-700">
          Kho Sản Phẩm Thực Tế
        </span>
        <h2 class="mt-3 text-2xl sm:text-4xl font-extrabold tracking-tight text-slate-950">
          Trải nghiệm trước giao diện ngành hàng của bạn
        </h2>
        <p class="mt-2 max-w-2xl text-sm sm:text-base text-slate-600">
          Mỗi mẫu Demo đều được thiết kế tỉ mỉ cho từng lĩnh vực và có thể tùy biến 100% màu sắc, bố cục, tính năng theo nhận diện thương hiệu riêng.
        </p>
      </div>
      <a href="/demo" class="inline-flex items-center gap-1.5 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-bold text-slate-900 hover:border-blue-600 hover:text-blue-600 transition shrink-0">
        <span>Xem tất cả <?= (int) $totalDemos ?> mẫu</span>
        <span>→</span>
      </a>
    </div>

    <!-- Interactive Category Filter Pills -->
    <div class="mt-8 flex flex-wrap items-center gap-2" id="demoFilterBar">
      <button type="button" data-filter="all" class="demo-filter-btn rounded-full bg-slate-950 px-4 py-2 text-xs sm:text-[13px] font-bold text-white shadow-sm transition cursor-pointer">
        Tất cả (<?= count($demos) ?>)
      </button>
      <?php foreach ($categories as $code => $label): ?>
        <button type="button" data-filter="<?= $e($code) ?>" class="demo-filter-btn rounded-full border border-slate-200 bg-slate-50 px-4 py-2 text-xs sm:text-[13px] font-semibold text-slate-600 hover:border-blue-300 hover:text-blue-700 transition cursor-pointer">
          <?= $e($label) ?>
        </button>
      <?php endforeach; ?>
    </div>

    <!-- Vivid 3-Column Portfolio Grid -->
    <div class="mt-10 grid grid-cols-1 gap-7 sm:grid-cols-2 lg:grid-cols-3" id="demoCardsGrid">
      <?php foreach ($demos as $demo): ?>
        <?php
          $rawThumb = trim((string) ($demo['thumbnail_url'] ?? '')) !== ''
              ? (string) $demo['thumbnail_url']
              : '/assets/demos/demo-corporate.png';
          $thumb = $assetImg($rawThumb);
          $liveUrl = Helpers::sanitizeUrl((string) ($demo['live_url'] ?? ''));
          $catCode = (string) ($demo['category'] ?? 'corporate');
        ?>
        <article data-category="<?= $e($catCode) ?>" class="demo-card sv-reveal group flex flex-col overflow-hidden rounded-2xl border border-slate-200/90 bg-white shadow-sm hover:border-blue-300 hover:shadow-2xl hover:shadow-blue-950/10 hover:-translate-y-1 transition-all duration-300">
          <div class="relative aspect-[16/10] overflow-hidden bg-slate-100 border-b border-slate-100">
            <a href="/demo/<?= $e((string) $demo['slug']) ?>" class="block h-full w-full">
              <img src="<?= $e($thumb) ?>" alt="<?= $e((string) $demo['title']) ?>" class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-[1.04]" loading="lazy">
            </a>
            <!-- Subtle Hover Action Bar (Zero Clutter When Idle) -->
            <div class="pointer-events-none absolute inset-0 flex items-end justify-between gap-2 bg-gradient-to-t from-slate-950/75 via-slate-950/15 to-transparent p-3.5 opacity-0 group-hover:opacity-100 transition-opacity duration-300">
              <button type="button" onclick="openHomeLightbox('<?= $e($thumb) ?>', '<?= $e((string) $demo['title']) ?>')" class="pointer-events-auto inline-flex items-center gap-1.5 rounded-lg bg-white/95 px-3 py-1.5 text-xs font-bold text-slate-900 shadow-lg hover:bg-white cursor-pointer">
                <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/><path d="M11 8v6M8 11h6"/></svg>
                <span>Phóng to</span>
              </button>
              <a href="/demo/<?= $e((string) $demo['slug']) ?>" class="pointer-events-auto inline-flex items-center gap-1 rounded-lg bg-blue-600 px-3 py-1.5 text-xs font-bold text-white shadow-lg hover:bg-blue-500">
                <span>Chi tiết →</span>
              </a>
            </div>
          </div>

          <div class="flex flex-1 flex-col p-5">
            <div class="flex items-center justify-between gap-2 text-xs">
              <span class="rounded-md bg-blue-50 px-2.5 py-0.5 text-[11px] font-bold text-blue-700">
                <?= $e(Helpers::demoCategoryLabel($catCode)) ?>
              </span>
              <?php if (! empty($demo['delivery_time'])): ?>
                <span class="text-[11px] font-medium text-slate-500"><?= $e((string) $demo['delivery_time']) ?></span>
              <?php endif; ?>
            </div>

            <a href="/demo/<?= $e((string) $demo['slug']) ?>" class="mt-3 text-base font-extrabold text-slate-950 group-hover:text-blue-600 transition line-clamp-1">
              <?= $e((string) $demo['title']) ?>
            </a>

            <p class="mt-1.5 text-sm leading-relaxed text-slate-600 line-clamp-2 flex-1">
              <?= $e((string) ($demo['tagline'] ?: $demo['summary'])) ?>
            </p>

            <div class="mt-4 flex items-center justify-between gap-3 border-t border-slate-100 pt-3.5">
              <span class="text-sm font-extrabold text-slate-950 tabular-nums">
                <?= $e((string) ($demo['price_label'] ?: 'Liên hệ')) ?>
              </span>
              <div class="flex items-center gap-3 text-xs font-bold">
                <?php if ($liveUrl !== ''): ?>
                  <a href="/preview/<?= $e((string) $demo['slug']) ?>" target="_blank" rel="noopener noreferrer" class="text-blue-600 hover:text-blue-800">
                    Live Demo ↗
                  </a>
                <?php else: ?>
                  <button type="button" onclick="selectQuoteDemo('<?= $e((string) $demo['title']) ?>', '<?= $e((string) $demo['slug']) ?>')" class="text-blue-600 hover:text-blue-800 cursor-pointer">
                    Đặt mẫu này →
                  </button>
                <?php endif; ?>
              </div>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ═══════════════════════════════════════════════════════════════════════
     SECTION 5: INTERACTIVE WEBSITE COST ESTIMATOR CALCULATOR
     ═══════════════════════════════════════════════════════════════════════ -->
<section id="uoc-tinh-chi-phi" class="relative overflow-hidden bg-[#060913] py-20 text-white">
  <div class="pointer-events-none absolute inset-0 sv-hero-grid opacity-60"></div>
  <div class="pointer-events-none absolute -top-24 left-1/2 -translate-x-1/2 h-[380px] w-[760px] rounded-full sv-glow-blue"></div>

  <div class="relative mx-auto max-w-7xl px-5 sm:px-8">
    <div class="sv-reveal max-w-2xl mb-10">
      <span class="inline-flex items-center gap-2 rounded-full border border-sky-400/25 bg-sky-500/10 px-3 py-1 text-[11px] font-bold uppercase tracking-[0.14em] text-sky-300">
        Công cụ tương tác trực tiếp
      </span>
      <h2 class="mt-3 text-2xl sm:text-4xl font-extrabold tracking-tight text-white">
        Ước tính nhanh chi phí &amp; thời gian làm website
      </h2>
      <p class="mt-2 text-sm sm:text-base text-slate-400">
        Chọn loại hình website và các tiện ích bạn cần — hệ thống tự động tính tổng dự toán minh bạch để bạn chủ động kế hoạch ngân sách.
      </p>
    </div>

    <div class="sv-reveal grid grid-cols-1 gap-8 lg:grid-cols-12 items-start">
      <!-- Left: Interactive Selector Controls -->
      <div class="lg:col-span-7 space-y-7 rounded-3xl border border-white/10 bg-[#0B1120]/90 p-6 sm:p-8 backdrop-blur-md">
        <!-- Step 1: Project Type -->
        <div>
          <p class="text-xs font-bold uppercase tracking-[0.14em] text-sky-400 mb-3.5">Bước 1 · Chọn loại hình website</p>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3" id="calcTypeGroup">
            <button type="button" data-type="Landing Page Chạy Ads" data-price="2900000" data-days="3" data-budget="2.5 - 5 triệu" class="calc-type-btn text-left rounded-2xl border border-white/10 bg-white/[0.03] p-4 hover:border-sky-400/50 transition cursor-pointer">
              <div class="flex items-center justify-between">
                <span class="text-sm font-bold text-white">Landing Page</span>
                <span class="text-xs font-bold text-sky-300 tabular-nums">2.900.000 ₫</span>
              </div>
              <p class="mt-1 text-xs text-slate-400">1 trang dài chuyên chạy quảng cáo · ~3 ngày</p>
            </button>

            <button type="button" data-type="Website Doanh Nghiệp" data-price="6900000" data-days="6" data-budget="5 - 10 triệu" class="calc-type-btn is-selected text-left rounded-2xl border-2 border-blue-500 bg-blue-600/15 p-4 shadow-lg shadow-blue-600/15 transition cursor-pointer">
              <div class="flex items-center justify-between">
                <span class="text-sm font-bold text-white">Web Doanh Nghiệp</span>
                <span class="text-xs font-bold text-sky-300 tabular-nums">6.900.000 ₫</span>
              </div>
              <p class="mt-1 text-xs text-slate-300">Hồ sơ năng lực, dịch vụ, Blog SEO · ~6 ngày</p>
            </button>

            <button type="button" data-type="Website Bán Hàng Pro" data-price="10900000" data-days="9" data-budget="10 - 18 triệu" class="calc-type-btn text-left rounded-2xl border border-white/10 bg-white/[0.03] p-4 hover:border-sky-400/50 transition cursor-pointer">
              <div class="flex items-center justify-between">
                <span class="text-sm font-bold text-white">Web Bán Hàng Pro</span>
                <span class="text-xs font-bold text-sky-300 tabular-nums">10.900.000 ₫</span>
              </div>
              <p class="mt-1 text-xs text-slate-400">Giỏ hàng, bộ lọc, quản lý đơn · ~9 ngày</p>
            </button>

            <button type="button" data-type="Hệ thống Web / SaaS Tùy biến" data-price="18000000" data-days="18" data-budget="Trên 18 triệu" class="calc-type-btn text-left rounded-2xl border border-white/10 bg-white/[0.03] p-4 hover:border-sky-400/50 transition cursor-pointer">
              <div class="flex items-center justify-between">
                <span class="text-sm font-bold text-white">Hệ thống Tùy biến</span>
                <span class="text-xs font-bold text-sky-300 tabular-nums">Từ 18.000.000 ₫</span>
              </div>
              <p class="mt-1 text-xs text-slate-400">SaaS, đặt lịch, sàn đa gian hàng · ~18 ngày</p>
            </button>
          </div>
        </div>

        <!-- Step 2: Optional Add-ons -->
        <div class="border-t border-white/10 pt-6">
          <p class="text-xs font-bold uppercase tracking-[0.14em] text-sky-400 mb-3.5">Bước 2 · Chọn thêm tính năng mở rộng</p>
          <div class="space-y-2.5" id="calcAddonGroup">
            <label class="flex items-center justify-between gap-4 rounded-xl border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 cursor-pointer">
              <span class="flex items-center gap-3">
                <input type="checkbox" checked data-addon="Thông báo đơn tự động về Telegram & Zalo" data-price="0" data-days="0" class="calc-addon-cb size-4 accent-emerald-500 rounded">
                <span class="text-sm font-medium text-white">Thông báo khách hàng &amp; đơn hàng về Telegram / Zalo</span>
              </span>
              <span class="rounded-md bg-emerald-500/20 px-2 py-0.5 text-[11px] font-bold text-emerald-300 shrink-0">Tặng kèm</span>
            </label>

            <label class="flex items-center justify-between gap-4 rounded-xl border border-white/10 bg-white/[0.03] px-4 py-3 hover:border-white/25 transition cursor-pointer">
              <span class="flex items-center gap-3">
                <input type="checkbox" data-addon="Cổng thanh toán VietQR tự động" data-price="1500000" data-days="1" class="calc-addon-cb size-4 accent-blue-500 rounded">
                <span class="text-sm font-medium text-slate-200">Tích hợp mã thanh toán chuyển khoản VietQR tự động</span>
              </span>
              <span class="text-xs font-bold text-sky-300 tabular-nums shrink-0">+1.500.000 ₫</span>
            </label>

            <label class="flex items-center justify-between gap-4 rounded-xl border border-white/10 bg-white/[0.03] px-4 py-3 hover:border-white/25 transition cursor-pointer">
              <span class="flex items-center gap-3">
                <input type="checkbox" data-addon="Đa ngôn ngữ Việt – Anh" data-price="2500000" data-days="2" class="calc-addon-cb size-4 accent-blue-500 rounded">
                <span class="text-sm font-medium text-slate-200">Phiên bản song ngữ Việt – Anh (hướng tới khách quốc tế)</span>
              </span>
              <span class="text-xs font-bold text-sky-300 tabular-nums shrink-0">+2.500.000 ₫</span>
            </label>

            <label class="flex items-center justify-between gap-4 rounded-xl border border-white/10 bg-white/[0.03] px-4 py-3 hover:border-white/25 transition cursor-pointer">
              <span class="flex items-center gap-3">
                <input type="checkbox" data-addon="Gói nhập liệu 20 sản phẩm/bài chuẩn SEO" data-price="1800000" data-days="2" class="calc-addon-cb size-4 accent-blue-500 rounded">
                <span class="text-sm font-medium text-slate-200">Gói viết &amp; đăng sẵn 20 sản phẩm / bài viết chuẩn SEO</span>
              </span>
              <span class="text-xs font-bold text-sky-300 tabular-nums shrink-0">+1.800.000 ₫</span>
            </label>

            <label class="flex items-center justify-between gap-4 rounded-xl border border-white/10 bg-white/[0.03] px-4 py-3 hover:border-white/25 transition cursor-pointer">
              <span class="flex items-center gap-3">
                <input type="checkbox" data-addon="Thiết kế bộ Banner & Ảnh nhận diện riêng" data-price="1500000" data-days="1" class="calc-addon-cb size-4 accent-blue-500 rounded">
                <span class="text-sm font-medium text-slate-200">Thiết kế riêng bộ Banner, Logo &amp; ảnh nhận diện đồng bộ</span>
              </span>
              <span class="text-xs font-bold text-sky-300 tabular-nums shrink-0">+1.500.000 ₫</span>
            </label>
          </div>
        </div>
      </div>

      <!-- Right: Live Calculated Quote Summary Card -->
      <div class="lg:col-span-5 rounded-3xl border border-blue-500/35 bg-gradient-to-b from-[#0F172A] to-[#0B1120] p-6 sm:p-8 shadow-2xl shadow-blue-950/50 space-y-6">
        <div class="flex items-center justify-between border-b border-white/10 pb-4">
          <span class="text-xs font-bold uppercase tracking-[0.14em] text-slate-400">Dự toán cấu hình đã chọn</span>
          <span class="rounded-full bg-blue-500/20 px-2.5 py-0.5 text-[11px] font-bold text-sky-300">Trọn gói 1 lần</span>
        </div>

        <div>
          <p class="text-xs text-slate-400">Chi phí ước tính</p>
          <p id="calcTotalDisplay" class="mt-1 text-3xl sm:text-4xl font-extrabold tracking-tight text-white tabular-nums">6.900.000 ₫</p>
          <p class="mt-2 flex items-center gap-2 text-xs text-emerald-400 font-semibold">
            <span>⏱ Thời gian hoàn thiện dự kiến:</span>
            <span id="calcDaysDisplay" class="rounded bg-emerald-500/15 px-2 py-0.5 tabular-nums">~6 ngày làm việc</span>
          </p>
        </div>

        <div class="rounded-2xl border border-white/10 bg-white/[0.03] p-4">
          <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-2.5">Hạng mục bao gồm</p>
          <ul id="calcSummaryList" class="space-y-2 text-xs text-slate-200">
            <li class="flex justify-between gap-2"><span>• Website Doanh Nghiệp</span><span class="font-bold tabular-nums">6.900.000 ₫</span></li>
            <li class="flex justify-between gap-2 text-emerald-300"><span>• Thông báo Telegram &amp; Zalo</span><span class="font-bold">Miễn phí</span></li>
          </ul>
          <div class="mt-3 pt-3 border-t border-white/10 text-[11px] text-slate-400 space-y-1">
            <p>✓ Đã bao gồm giao diện Mobile + Desktop &amp; trang Quản trị</p>
            <p>✓ Miễn phí cấu hình tên miền, SSL, Cloudflare &amp; Bảo hành 12 tháng</p>
          </div>
        </div>

        <button type="button" id="applyCalcQuoteBtn" class="w-full rounded-xl bg-gradient-to-r from-blue-600 to-sky-500 px-5 py-3.5 text-sm font-bold text-white shadow-xl shadow-blue-600/30 hover:brightness-110 transition cursor-pointer">
          Dùng cấu hình này nhận báo giá chi tiết →
        </button>
      </div>
    </div>
  </div>
</section>

<!-- ═══════════════════════════════════════════════════════════════════════
     SECTION 6: TRANSPARENT RATE CARDS (DB-DRIVEN PACKAGES)
     ═══════════════════════════════════════════════════════════════════════ -->
<section id="bang-gia" class="py-20 bg-[#F8FAFC] border-b border-slate-200/80">
  <div class="mx-auto max-w-7xl px-5 sm:px-8">
    <div class="sv-reveal flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-12">
      <div class="max-w-2xl">
        <span class="inline-flex items-center gap-2 rounded-full border border-blue-200 bg-blue-50 px-3 py-1 text-[11px] font-bold uppercase tracking-[0.14em] text-blue-700">
          Bảng giá niêm yết
        </span>
        <h2 class="mt-3 text-2xl sm:text-4xl font-extrabold tracking-tight text-slate-950">Gói dịch vụ trọn gói minh bạch</h2>
        <p class="mt-2 text-sm sm:text-base text-slate-600">Thanh toán theo 2 đợt rõ ràng (50% duyệt phương án · 50% khi nghiệm thu). Không thu phí thuê web hàng tháng.</p>
      </div>
    </div>

    <div class="grid grid-cols-1 gap-6 md:grid-cols-2 xl:grid-cols-4">
      <?php foreach ($packages as $pkg): ?>
        <?php
          $isPopular = ! empty($pkg['is_popular']);
          $features = Helpers::decodeStringList((string) ($pkg['features_json'] ?? ''));
        ?>
        <div class="sv-reveal relative flex flex-col rounded-3xl border p-7 transition-all duration-300 hover:-translate-y-1 <?= $isPopular ? 'border-blue-500/60 bg-gradient-to-b from-[#0B1120] to-[#0F172A] text-white shadow-2xl shadow-blue-950/25 ring-1 ring-blue-500/30' : 'border-slate-200 bg-white text-slate-950 shadow-sm hover:shadow-xl hover:border-blue-200' ?>">
          <?php if ($isPopular): ?>
            <span class="absolute -top-3 left-7 rounded-full bg-gradient-to-r from-blue-600 to-sky-500 px-3 py-1 text-[10px] font-extrabold uppercase tracking-wider text-white shadow-md">
              Được chọn nhiều nhất
            </span>
          <?php endif; ?>

          <h3 class="text-base font-extrabold"><?= $e((string) $pkg['name']) ?></h3>

          <div class="mt-4 pb-5 border-b <?= $isPopular ? 'border-white/10' : 'border-slate-100' ?>">
            <p class="text-2xl sm:text-[26px] font-extrabold tracking-tight tabular-nums <?= $isPopular ? 'text-white' : 'text-slate-950' ?>">
              <?= $e((string) $pkg['price_display']) ?>
            </p>
            <?php if (! empty($pkg['billing_note'])): ?>
              <p class="mt-1 text-xs <?= $isPopular ? 'text-sky-300' : 'text-slate-500' ?>"><?= $e((string) $pkg['billing_note']) ?></p>
            <?php endif; ?>
          </div>

          <p class="mt-4 text-xs leading-relaxed <?= $isPopular ? 'text-slate-300' : 'text-slate-600' ?>">
            <?= $e((string) $pkg['description']) ?>
          </p>

          <ul class="mt-5 space-y-2.5 flex-1">
            <?php foreach ($features as $feat): ?>
              <li class="flex items-start gap-2.5 text-xs leading-relaxed <?= $isPopular ? 'text-slate-200' : 'text-slate-700' ?>">
                <span class="mt-0.5 flex size-4 shrink-0 items-center justify-center rounded-full text-[10px] font-bold <?= $isPopular ? 'bg-emerald-500/20 text-emerald-400' : 'bg-blue-50 text-blue-600' ?>">✓</span>
                <span><?= $e($feat) ?></span>
              </li>
            <?php endforeach; ?>
          </ul>

          <button type="button" onclick="selectQuotePackage('<?= $e((string) $pkg['name']) ?>')" class="mt-7 w-full rounded-xl py-3 text-xs font-bold transition cursor-pointer <?= $isPopular ? 'bg-gradient-to-r from-blue-600 to-sky-500 text-white shadow-lg shadow-blue-600/30 hover:brightness-110' : 'bg-slate-950 text-white hover:bg-blue-600' ?>">
            Chọn gói này →
          </button>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ═══════════════════════════════════════════════════════════════════════
     SECTION 7: CLIENT CASE STUDIES & 4-STEP DELIVERY TIMELINE
     ═══════════════════════════════════════════════════════════════════════ -->
<section id="quy-trinh" class="py-20 bg-white border-b border-slate-200/80">
  <div class="mx-auto max-w-7xl px-5 sm:px-8 space-y-20">
    <!-- Real Client Impact Cards -->
    <div>
      <div class="sv-reveal max-w-2xl mb-10">
        <span class="inline-flex items-center gap-2 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-[11px] font-bold uppercase tracking-[0.14em] text-emerald-700">
          Hiệu quả thực tế sau bàn giao
        </span>
        <h2 class="mt-3 text-2xl sm:text-3xl font-extrabold tracking-tight text-slate-950">
          Doanh nghiệp nói gì khi chuyển sang website do SyncViet xây dựng
        </h2>
      </div>

      <div class="grid grid-cols-1 gap-6 md:grid-cols-3">
        <div class="sv-reveal rounded-2xl border border-slate-200 bg-slate-50/60 p-6 flex flex-col justify-between gap-6">
          <div class="space-y-4">
            <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-100 px-3 py-1 text-xs font-extrabold text-emerald-800">
              ⚡ Tốc độ 5.8s → 0.7s · +42% giữ chân Mobile
            </span>
            <p class="text-sm leading-relaxed text-slate-700">
              "Trước kia web cũ tải rất chậm nên chạy quảng cáo TikTok khách hay thoát ngang. Từ lúc làm lại bên SyncViet, khách chọn size và chuyển khoản VietQR cực nhanh, đơn nổ về Telegram ngay lập tức."
            </p>
          </div>
          <div class="flex items-center gap-3 border-t border-slate-200/80 pt-4">
            <span class="flex size-10 items-center justify-center rounded-full bg-slate-900 text-xs font-extrabold text-white">TH</span>
            <div>
              <p class="text-sm font-bold text-slate-950">Chị Thu Hà</p>
              <p class="text-xs text-slate-500">Founder · Aura Fashion Studio (TP.HCM)</p>
            </div>
          </div>
        </div>

        <div class="sv-reveal rounded-2xl border border-slate-200 bg-slate-50/60 p-6 flex flex-col justify-between gap-6">
          <div class="space-y-4">
            <span class="inline-flex items-center gap-1.5 rounded-full bg-blue-100 px-3 py-1 text-xs font-extrabold text-blue-800">
              📉 Giảm 31% chi phí mỗi khách đặt lịch Ads
            </span>
            <p class="text-sm leading-relaxed text-slate-700">
              "Điểm ưng ý nhất là được trao đổi trực tiếp 1–1 với bạn kỹ sư, sửa chi tiết rất nhanh và đúng ý. Trang đặt lịch nha khoa làm xong trong đúng 3 ngày, nhìn sang và chuyên nghiệp hẳn."
            </p>
          </div>
          <div class="flex items-center gap-3 border-t border-slate-200/80 pt-4">
            <span class="flex size-10 items-center justify-center rounded-full bg-blue-600 text-xs font-extrabold text-white">MK</span>
            <div>
              <p class="text-sm font-bold text-slate-950">BS. Minh Khang</p>
              <p class="text-xs text-slate-500">Giám đốc chuyên môn · Lumina Dental</p>
            </div>
          </div>
        </div>

        <div class="sv-reveal rounded-2xl border border-slate-200 bg-slate-50/60 p-6 flex flex-col justify-between gap-6">
          <div class="space-y-4">
            <span class="inline-flex items-center gap-1.5 rounded-full bg-sky-100 px-3 py-1 text-xs font-extrabold text-sky-800">
              🔍 Tự quản trị dễ dàng · Top từ khóa ngành
            </span>
            <p class="text-sm leading-relaxed text-slate-700">
              "Hồ sơ năng lực công ty kiến trúc yêu cầu ảnh công trình thật sắc nét nhưng tải vẫn phải mượt. SyncViet làm bộ quản trị tự nén WebP quá tiện, nhân sự bên mình tự đăng dự án mới mất đúng 2 phút."
            </p>
          </div>
          <div class="flex items-center gap-3 border-t border-slate-200/80 pt-4">
            <span class="flex size-10 items-center justify-center rounded-full bg-sky-700 text-xs font-extrabold text-white">ĐN</span>
            <div>
              <p class="text-sm font-bold text-slate-950">KTS. Đức Nam</p>
              <p class="text-xs text-slate-500">Co-founder · Vesta Architecture (Hà Nội)</p>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- 4-Step Delivery Process -->
    <div>
      <div class="sv-reveal max-w-2xl mb-10">
        <span class="inline-flex items-center gap-2 rounded-full border border-slate-200 bg-slate-100 px-3 py-1 text-[11px] font-bold uppercase tracking-[0.14em] text-slate-700">
          Quy trình 4 bước rõ ràng
        </span>
        <h2 class="mt-3 text-2xl sm:text-3xl font-extrabold tracking-tight text-slate-950">
          Xem bản chạy thử thực tế trước khi nghiệm thu
        </h2>
      </div>

      <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
        <?php
          $steps = [
              ['num' => '01', 'title' => 'Tư vấn & Chốt Demo', 'desc' => 'Thống nhất ngành hàng, chọn mẫu Demo hoặc lên khung riêng, chốt danh sách tính năng & báo giá cố định.'],
              ['num' => '02', 'title' => 'Lập trình & Link Test', 'desc' => 'Hoàn thiện giao diện Desktop/Mobile và trang quản trị Admin, gửi đường dẫn dùng thử thật để bạn kiểm tra.'],
              ['num' => '03', 'title' => 'Gắn Domain, SSL & SEO', 'desc' => 'Trỏ tên miền chính chủ, chứng chỉ HTTPS, Cloudflare, Sitemap XML, Google Search Console & GA4.'],
              ['num' => '04', 'title' => 'Bàn giao & BH 12 tháng', 'desc' => 'Hướng dẫn tự đăng bài/sản phẩm 1–1, bàn giao toàn quyền quản trị và bảo hành kỹ thuật 12 tháng miễn phí.'],
          ];
          foreach ($steps as $idx => $st):
        ?>
          <div class="sv-reveal relative rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="flex items-center justify-between mb-4">
              <span class="flex size-10 items-center justify-center rounded-xl font-extrabold text-sm <?= $idx === 0 ? 'bg-blue-600 text-white shadow-md shadow-blue-600/25' : 'bg-slate-900 text-white' ?>">
                <?= $st['num'] ?>
              </span>
              <?php if ($idx < 3): ?>
                <span class="hidden lg:inline text-slate-300 font-bold">────→</span>
              <?php endif; ?>
            </div>
            <h3 class="text-base font-extrabold text-slate-950"><?= $e($st['title']) ?></h3>
            <p class="mt-2 text-sm leading-relaxed text-slate-600"><?= $e($st['desc']) ?></p>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>

<!-- ═══════════════════════════════════════════════════════════════════════
     SECTION 8: LATEST SEO & WEB INSIGHTS BLOG
     ═══════════════════════════════════════════════════════════════════════ -->
<?php if ($posts !== []): ?>
<section class="py-20 bg-[#F8FAFC] border-b border-slate-200/80">
  <div class="mx-auto max-w-7xl px-5 sm:px-8">
    <div class="sv-reveal flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-10">
      <div>
        <span class="inline-flex items-center gap-2 rounded-full border border-blue-200 bg-blue-50 px-3 py-1 text-[11px] font-bold uppercase tracking-[0.14em] text-blue-700">
          Góc kỹ thuật &amp; SEO
        </span>
        <h2 class="mt-3 text-2xl sm:text-3xl font-extrabold tracking-tight text-slate-950">Kiến thức Thiết kế Web &amp; Tăng chuyển đổi</h2>
      </div>
      <a href="/bai-viet" class="text-sm font-bold text-blue-600 hover:text-blue-800">Xem tất cả bài viết →</a>
    </div>

    <div class="grid grid-cols-1 gap-6 md:grid-cols-3">
      <?php foreach ($posts as $post): ?>
        <article class="sv-reveal group flex flex-col justify-between overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm hover:border-blue-300 hover:shadow-lg transition">
          <div>
            <?php if (! empty($post['cover_url'])): ?>
              <a href="/bai-viet/<?= $e((string) $post['slug']) ?>" class="block aspect-[16/9] overflow-hidden bg-slate-100 border-b border-slate-100">
                <img src="<?= $e($assetImg((string) $post['cover_url'])) ?>" alt="<?= $e((string) $post['title']) ?>" class="h-full w-full object-cover transition duration-500 group-hover:scale-105" loading="lazy">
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
              <p class="mt-2 text-sm leading-relaxed text-slate-600 line-clamp-3"><?= $e((string) $post['excerpt']) ?></p>
            </div>
          </div>
          <div class="px-6 pb-5">
            <a href="/bai-viet/<?= $e((string) $post['slug']) ?>" class="text-xs font-bold text-slate-900 group-hover:text-blue-600">Đọc bài viết →</a>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ═══════════════════════════════════════════════════════════════════════
     SECTION 9: HIGH-CONVERSION SPLIT CONTACT STUDIO + FAQ
     ═══════════════════════════════════════════════════════════════════════ -->
<section id="bao-gia" class="py-20 bg-white">
  <div class="mx-auto max-w-7xl px-5 sm:px-8">
    <div class="grid grid-cols-1 gap-10 lg:grid-cols-12 items-start">
      <!-- Left: Dark Direct Contact Card + FAQ -->
      <div class="lg:col-span-5 space-y-6">
        <div class="sv-reveal relative overflow-hidden rounded-3xl border border-slate-800 bg-[#0B1120] p-7 text-white shadow-xl">
          <div class="pointer-events-none absolute -top-16 -right-16 h-44 w-44 rounded-full bg-blue-600/25 blur-3xl"></div>
          <div class="relative space-y-5">
            <span class="inline-flex items-center gap-2 rounded-full bg-emerald-500/15 border border-emerald-400/25 px-3 py-1 text-[11px] font-bold text-emerald-300">
              <span class="size-1.5 rounded-full bg-emerald-400"></span>
              Phản hồi trong 15 phút
            </span>

            <div>
              <h2 class="text-2xl font-extrabold tracking-tight text-white">Bắt đầu website của bạn ngay hôm nay</h2>
              <p class="mt-2 text-sm text-slate-300 leading-relaxed">
                Tư vấn giải pháp, gửi thêm mẫu giao diện đúng ngành và báo giá chi tiết hoàn toàn miễn phí.
              </p>
            </div>

            <div class="space-y-3 border-t border-white/10 pt-4 text-sm">
              <?php if ($hotline !== ''): ?>
                <div class="flex items-center justify-between gap-4">
                  <span class="text-slate-400">Hotline trực tiếp</span>
                  <a href="tel:<?= $e($hotlineDigits) ?>" class="font-bold text-white hover:text-sky-400 tabular-nums"><?= $e($hotline) ?></a>
                </div>
              <?php endif; ?>
              <?php if ($zalo !== ''): ?>
                <div class="flex items-center justify-between gap-4">
                  <span class="text-slate-400">Zalo 1–1</span>
                  <a href="https://zalo.me/<?= $e($zalo) ?>" target="_blank" rel="noopener noreferrer" class="font-bold text-sky-400 hover:text-sky-300 tabular-nums"><?= $e($zalo) ?> ↗</a>
                </div>
              <?php endif; ?>
              <?php if ($telegram !== ''): ?>
                <div class="flex items-center justify-between gap-4">
                  <span class="text-slate-400">Telegram</span>
                  <a href="https://t.me/<?= $e($telegram) ?>" target="_blank" rel="noopener noreferrer" class="font-bold text-sky-400 hover:text-sky-300">@<?= $e($telegram) ?> ↗</a>
                </div>
              <?php endif; ?>
              <?php if ($email !== ''): ?>
                <div class="flex items-center justify-between gap-4">
                  <span class="text-slate-400">Email</span>
                  <a href="mailto:<?= $e($email) ?>" class="font-medium text-slate-200 hover:text-white"><?= $e($email) ?></a>
                </div>
              <?php endif; ?>
            </div>
          </div>
        </div>

        <!-- Clean FAQ Accordion -->
        <div class="sv-reveal rounded-3xl border border-slate-200 bg-[#F8FAFC] p-6 space-y-3">
          <p class="text-xs font-extrabold uppercase tracking-[0.14em] text-slate-500">Câu hỏi thường gặp</p>
          <details class="border-b border-slate-200 pb-3" open>
            <summary class="flex cursor-pointer list-none items-center justify-between text-sm font-bold text-slate-950">
              <span>Chưa có tên miền &amp; hosting thì sao?</span>
              <span class="text-blue-600 font-bold">+</span>
            </summary>
            <p class="mt-2 text-xs sm:text-sm text-slate-600 leading-relaxed">SyncViet hỗ trợ đăng ký tên miền &amp; hosting đứng tên chính chủ của bạn, cấu hình sẵn HTTPS SSL và bảo mật Cloudflare.</p>
          </details>
          <details class="border-b border-slate-200 pb-3">
            <summary class="flex cursor-pointer list-none items-center justify-between text-sm font-bold text-slate-950">
              <span>Có tự đăng bài &amp; sửa giá sản phẩm được không?</span>
              <span class="text-blue-600 font-bold">+</span>
            </summary>
            <p class="mt-2 text-xs sm:text-sm text-slate-600 leading-relaxed">Hoàn toàn tự chủ. Trang quản trị tiếng Việt trực quan, hỗ trợ tải ảnh tự nén WebP và có hướng dẫn sử dụng 1–1 sau bàn giao.</p>
          </details>
          <details class="pb-1">
            <summary class="flex cursor-pointer list-none items-center justify-between text-sm font-bold text-slate-950">
              <span>Thanh toán và chính sách bảo hành thế nào?</span>
              <span class="text-blue-600 font-bold">+</span>
            </summary>
            <p class="mt-2 text-xs sm:text-sm text-slate-600 leading-relaxed">Thanh toán 50% khi chốt triển khai và 50% sau khi kiểm tra nghiệm thu hoàn chỉnh. Bảo hành kỹ thuật 12 tháng miễn phí.</p>
          </details>
        </div>
      </div>

      <!-- Right: Crisp Elevated Quote Form -->
      <div class="sv-reveal lg:col-span-7 rounded-3xl border border-slate-200 bg-white p-7 sm:p-10 shadow-xl shadow-slate-900/5">
        <h3 class="text-xl sm:text-2xl font-extrabold text-slate-950">Gửi yêu cầu tư vấn &amp; báo giá</h3>
        <p class="mt-1.5 text-sm text-slate-600">Điền nhanh thông tin — kỹ sư SyncViet sẽ nhắn Zalo hoặc gọi lại trao đổi phương án phù hợp nhất.</p>

        <form method="POST" action="/lien-he" class="mt-7 space-y-5">
          <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
          <input type="hidden" name="return_to" value="/#bao-gia">
          <input type="hidden" name="demo_slug" id="quoteDemoSlug" value="<?= $e($preselectedDemo) ?>">
          <div class="hidden" aria-hidden="true"><input type="text" name="website_hp" tabindex="-1" autocomplete="off"></div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label for="full_name" class="block text-xs font-bold text-slate-800 mb-1.5">Họ và tên <span class="text-rose-600">*</span></label>
              <input id="full_name" name="full_name" type="text" required maxlength="140" placeholder="Nguyễn Minh Anh" class="w-full rounded-xl border border-slate-300 bg-slate-50/50 px-4 py-3 text-sm text-slate-950 focus:border-blue-600 focus:bg-white focus:ring-2 focus:ring-blue-600/15 focus:outline-none transition">
            </div>
            <div>
              <label for="phone" class="block text-xs font-bold text-slate-800 mb-1.5">Số điện thoại / Zalo <span class="text-rose-600">*</span></label>
              <input id="phone" name="phone" type="tel" required maxlength="60" placeholder="0912 345 678" class="w-full rounded-xl border border-slate-300 bg-slate-50/50 px-4 py-3 text-sm text-slate-950 focus:border-blue-600 focus:bg-white focus:ring-2 focus:ring-blue-600/15 focus:outline-none transition">
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label for="service_interest" class="block text-xs font-bold text-slate-800 mb-1.5">Gói dịch vụ / Mẫu Demo quan tâm</label>
              <input id="service_interest" name="service_interest" type="text" maxlength="180" value="<?= $e($preselectedPackage !== '' ? $preselectedPackage : $preselectedDemo) ?>" placeholder="VD: Website Bán Hàng / Mẫu Aura" class="w-full rounded-xl border border-slate-300 bg-slate-50/50 px-4 py-3 text-sm text-slate-950 focus:border-blue-600 focus:bg-white focus:ring-2 focus:ring-blue-600/15 focus:outline-none transition">
            </div>
            <div>
              <label for="budget" class="block text-xs font-bold text-slate-800 mb-1.5">Ngân sách dự kiến</label>
              <select id="budget" name="budget" class="w-full rounded-xl border border-slate-300 bg-slate-50/50 px-4 py-3 text-sm text-slate-950 focus:border-blue-600 focus:bg-white focus:ring-2 focus:ring-blue-600/15 focus:outline-none transition">
                <option value="">Chọn mức ngân sách</option>
                <option value="2.5 - 5 triệu">2,5 – 5 triệu (Landing Page)</option>
                <option value="5 - 10 triệu">5 – 10 triệu (Web Doanh Nghiệp)</option>
                <option value="10 - 18 triệu">10 – 18 triệu (Web Bán Hàng Pro)</option>
                <option value="Trên 18 triệu">Trên 18 triệu (Hệ thống tùy biến)</option>
              </select>
            </div>
          </div>

          <div>
            <label for="message" class="block text-xs font-bold text-slate-800 mb-1.5">Mô tả ngắn về dự án của bạn</label>
            <textarea id="message" name="message" rows="4" maxlength="2000" placeholder="Ngành nghề kinh doanh, tính năng mong muốn hoặc đường dẫn website bạn thích..." class="w-full rounded-xl border border-slate-300 bg-slate-50/50 px-4 py-3 text-sm text-slate-950 focus:border-blue-600 focus:bg-white focus:ring-2 focus:ring-blue-600/15 focus:outline-none transition"></textarea>
          </div>

          <button type="submit" class="w-full rounded-xl bg-gradient-to-r from-blue-600 to-sky-500 px-6 py-3.5 text-sm font-bold text-white shadow-lg shadow-blue-600/25 hover:brightness-110 transition cursor-pointer">
            Gửi yêu cầu tư vấn miễn phí →
          </button>
        </form>
      </div>
    </div>
  </div>
</section>

<!-- Quick-Preview Homepage Lightbox Modal -->
<div id="homeLightbox" class="hidden fixed inset-0 z-50 bg-slate-950/92 backdrop-blur-sm p-4 sm:p-8 flex flex-col items-center justify-center gap-3" onclick="this.classList.add('hidden')">
  <div class="flex items-center justify-between w-full max-w-5xl text-white" onclick="event.stopPropagation()">
    <p id="homeLightboxTitle" class="text-sm font-bold truncate"></p>
    <button type="button" onclick="document.getElementById('homeLightbox').classList.add('hidden')" class="rounded-lg bg-white/10 px-3 py-1.5 text-xs font-bold hover:bg-white/20 cursor-pointer">Đóng ✕</button>
  </div>
  <img id="homeLightboxImg" src="" alt="Xem trước giao diện" class="max-h-[84vh] max-w-[94vw] rounded-2xl border border-white/15 shadow-2xl" onclick="event.stopPropagation()">
</div>

<script>
  // 1. Hero GPU transform-only mouse-tracking spotlight (rAF throttled, zero paint jank)
  const heroEl = document.getElementById('heroSection');
  const spotlightEl = document.getElementById('heroSpotlight');
  if (heroEl && spotlightEl && window.matchMedia('(pointer: fine)').matches) {
    let spotRaf = 0;
    let targetX = 0;
    let targetY = 0;
    heroEl.addEventListener('pointermove', (e) => {
      const rect = heroEl.getBoundingClientRect();
      targetX = e.clientX - rect.left - 340;
      targetY = e.clientY - rect.top - 340;
      if (!spotRaf) {
        spotRaf = requestAnimationFrame(() => {
          spotRaf = 0;
          spotlightEl.style.transform = `translate3d(${targetX.toFixed(1)}px, ${targetY.toFixed(1)}px, 0)`;
        });
      }
    }, { passive: true });
  }

  // 2. Interactive Hero Multi-Device Stage Switcher
  const stageData = <?= json_encode($stageItems, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
  const stageImg = document.getElementById('heroStageImg');
  const stageUrl = document.getElementById('heroStageUrl');
  const stageTitle = document.getElementById('heroStageTitle');
  const stageMeta = document.getElementById('heroStageMeta');
  const stageLink = document.getElementById('heroStageLink');
  const stageTabs = document.querySelectorAll('.hero-stage-tab');

  function activateStage(index) {
    const item = stageData[index];
    if (!item || !stageImg) return;
    stageTabs.forEach((btn, i) => {
      const active = i === index;
      btn.classList.toggle('bg-blue-600', active);
      btn.classList.toggle('text-white', active);
      btn.classList.toggle('shadow-md', active);
      btn.classList.toggle('shadow-blue-600/30', active);
      btn.classList.toggle('text-slate-300', !active);
    });
    stageImg.classList.add('is-switching');
    setTimeout(() => {
      stageImg.src = item.img;
      stageImg.alt = item.title;
      if (stageUrl) stageUrl.textContent = item.url;
      if (stageTitle) stageTitle.textContent = item.title;
      if (stageMeta) stageMeta.textContent = item.price + ' · ' + item.metric;
      if (stageLink) stageLink.href = '/demo/' + item.slug;
      stageImg.classList.remove('is-switching');
    }, 140);
  }

  stageTabs.forEach((btn) => {
    btn.addEventListener('click', () => activateStage(Number(btn.getAttribute('data-stage-idx'))));
  });

  // 3. Interactive Demo Category Filter
  document.querySelectorAll('.demo-filter-btn').forEach((btn) => {
    btn.addEventListener('click', () => {
      const cat = btn.getAttribute('data-filter');
      document.querySelectorAll('.demo-filter-btn').forEach((b) => {
        b.classList.remove('bg-slate-950', 'text-white', 'font-bold', 'shadow-sm');
        b.classList.add('border', 'border-slate-200', 'bg-slate-50', 'text-slate-600', 'font-semibold');
      });
      btn.classList.add('bg-slate-950', 'text-white', 'font-bold', 'shadow-sm');
      btn.classList.remove('border', 'border-slate-200', 'bg-slate-50', 'text-slate-600', 'font-semibold');

      document.querySelectorAll('.demo-card').forEach((card) => {
        const cardCat = card.getAttribute('data-category');
        card.classList.toggle('hidden', cat !== 'all' && cardCat !== cat);
      });
    });
  });

  // 4. Interactive Website Cost Estimator
  const formatVnd = (n) => Number(n).toLocaleString('vi-VN') + ' ₫';
  let selectedType = { name: 'Website Doanh Nghiệp', price: 6900000, days: 6, budget: '5 - 10 triệu' };

  function recalculateEstimate() {
    let total = selectedType.price;
    let days = selectedType.days;
    const summaryEl = document.getElementById('calcSummaryList');
    const items = [`<li class="flex justify-between gap-2"><span>• ${selectedType.name}</span><span class="font-bold tabular-nums">${formatVnd(selectedType.price)}</span></li>`];

    document.querySelectorAll('.calc-addon-cb:checked').forEach((cb) => {
      const p = Number(cb.getAttribute('data-price') || 0);
      const d = Number(cb.getAttribute('data-days') || 0);
      const label = cb.getAttribute('data-addon') || '';
      total += p;
      days += d;
      items.push(
        p === 0
          ? `<li class="flex justify-between gap-2 text-emerald-300"><span>• ${label}</span><span class="font-bold">Miễn phí</span></li>`
          : `<li class="flex justify-between gap-2"><span>• ${label}</span><span class="font-bold tabular-nums">+${formatVnd(p)}</span></li>`
      );
    });

    const totalEl = document.getElementById('calcTotalDisplay');
    const daysEl = document.getElementById('calcDaysDisplay');
    if (totalEl) totalEl.textContent = formatVnd(total);
    if (daysEl) daysEl.textContent = `~${days} ngày làm việc`;
    if (summaryEl) summaryEl.innerHTML = items.join('');
    return { total, days };
  }

  document.querySelectorAll('.calc-type-btn').forEach((btn) => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('.calc-type-btn').forEach((b) => {
        b.classList.remove('border-2', 'border-blue-500', 'bg-blue-600/15', 'shadow-lg', 'shadow-blue-600/15', 'is-selected');
        b.classList.add('border', 'border-white/10', 'bg-white/[0.03]');
      });
      btn.classList.remove('border', 'border-white/10', 'bg-white/[0.03]');
      btn.classList.add('border-2', 'border-blue-500', 'bg-blue-600/15', 'shadow-lg', 'shadow-blue-600/15', 'is-selected');
      selectedType = {
        name: btn.getAttribute('data-type') || 'Website Doanh Nghiệp',
        price: Number(btn.getAttribute('data-price') || 6900000),
        days: Number(btn.getAttribute('data-days') || 6),
        budget: btn.getAttribute('data-budget') || '',
      };
      recalculateEstimate();
    });
  });

  document.querySelectorAll('.calc-addon-cb').forEach((cb) => {
    cb.addEventListener('change', recalculateEstimate);
  });

  document.getElementById('applyCalcQuoteBtn')?.addEventListener('click', () => {
    const { total, days } = recalculateEstimate();
    const addons = Array.from(document.querySelectorAll('.calc-addon-cb:checked')).map((cb) => cb.getAttribute('data-addon'));
    const serviceInput = document.getElementById('service_interest');
    const budgetSelect = document.getElementById('budget');
    const msgInput = document.getElementById('message');

    if (serviceInput) serviceInput.value = selectedType.name + ' (Dự toán ' + formatVnd(total) + ')';
    if (budgetSelect && selectedType.budget) budgetSelect.value = selectedType.budget;
    if (msgInput) {
      msgInput.value = 'Tôi muốn tư vấn cấu hình ước tính:\n- Loại hình: ' + selectedType.name
        + '\n- Tính năng chọn thêm: ' + (addons.length ? addons.join(', ') : 'Cơ bản')
        + '\n- Tổng dự toán: ' + formatVnd(total) + ' (~' + days + ' ngày làm việc).';
    }
    document.getElementById('bao-gia')?.scrollIntoView({ behavior: 'smooth' });
    setTimeout(() => document.getElementById('full_name')?.focus(), 500);
  });

  // 5. Quote prefill helpers + Lightbox
  function selectQuotePackage(pkgName) {
    const input = document.getElementById('service_interest');
    if (input) input.value = 'Gói: ' + pkgName;
    document.getElementById('bao-gia')?.scrollIntoView({ behavior: 'smooth' });
    setTimeout(() => document.getElementById('full_name')?.focus(), 450);
  }

  function selectQuoteDemo(demoTitle, demoSlug) {
    const input = document.getElementById('service_interest');
    const slugInput = document.getElementById('quoteDemoSlug');
    if (input) input.value = 'Làm website theo mẫu: ' + demoTitle;
    if (slugInput) slugInput.value = demoSlug;
    document.getElementById('bao-gia')?.scrollIntoView({ behavior: 'smooth' });
    setTimeout(() => document.getElementById('full_name')?.focus(), 450);
  }

  function openHomeLightbox(url, title) {
    const lb = document.getElementById('homeLightbox');
    const img = document.getElementById('homeLightboxImg');
    const caption = document.getElementById('homeLightboxTitle');
    if (img) img.src = url;
    if (caption) caption.textContent = title;
    if (lb) lb.classList.remove('hidden');
  }

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') document.getElementById('homeLightbox')?.classList.add('hidden');
  });
</script>
