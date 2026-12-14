<?php
/** @var array<string, string> $settings */
/** @var array{type: string, message: string}|null $flash */
/** @var string $content */
/** @var string $seoTitle */
/** @var string $seoDesc */
/** @var string $canonical */
/** @var string $activeNav */
/** @var string $baseUrl */

use SyncViet\Helpers;

$e = static fn (?string $s): string => Helpers::e($s);
$siteName = $settings['site_name'] ?? 'SyncViet';
$hotline = trim($settings['hotline'] ?? '');
$hotlineDigits = preg_replace('/[^\d+]/', '', $hotline) ?? '';
$zalo = preg_replace('/[^\d]/', '', $settings['zalo'] ?? '') ?? '';
$telegram = ltrim(trim($settings['telegram'] ?? ''), '@');
$email = trim($settings['email'] ?? '');
$ga4 = trim($settings['ga4_measurement_id'] ?? '');
$gscMeta = trim($settings['gsc_verification_meta'] ?? '');
$seoImg = isset($seoImage) && is_string($seoImage) && $seoImage !== ''
    ? (str_starts_with($seoImage, 'http') ? $seoImage : $baseUrl.$seoImage)
    : $baseUrl.'/assets/demos/demo-ecommerce.png?v=3';
?>
<!DOCTYPE html>
<html lang="vi" class="scroll-smooth">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $e($seoTitle ?? $siteName) ?></title>
  <meta name="description" content="<?= $e($seoDesc ?? '') ?>">
  <?php if (! empty($noindex)): ?>
    <meta name="robots" content="noindex, nofollow">
  <?php else: ?>
    <meta name="robots" content="index, follow">
  <?php endif; ?>
  <link rel="canonical" href="<?= $e($canonical ?? $baseUrl.'/') ?>">
  <?php if ($gscMeta !== ''): ?>
    <meta name="google-site-verification" content="<?= $e($gscMeta) ?>">
  <?php endif; ?>

  <meta property="og:type" content="website">
  <meta property="og:site_name" content="<?= $e($siteName) ?>">
  <meta property="og:title" content="<?= $e($seoTitle ?? $siteName) ?>">
  <meta property="og:description" content="<?= $e($seoDesc ?? '') ?>">
  <meta property="og:url" content="<?= $e($canonical ?? $baseUrl.'/') ?>">
  <meta property="og:image" content="<?= $e($seoImg) ?>">
  <meta name="twitter:card" content="summary_large_image">
  <meta name="theme-color" content="#060913">

  <link rel="icon" type="image/svg+xml" href="/favicon.svg?v=3">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="/assets/app.css?v=4">

  <?php if (preg_match('/^G-[A-Z0-9]{6,16}$/', $ga4)): ?>
    <script async src="https://www.googletagmanager.com/gtag/js?id=<?= $e($ga4) ?>"></script>
    <script>
      window.dataLayer = window.dataLayer || [];
      function gtag(){dataLayer.push(arguments);}
      gtag('js', new Date());
      gtag('config', '<?= $e($ga4) ?>', { anonymize_ip: true });
    </script>
  <?php endif; ?>

  <script type="application/ld+json">
    <?= json_encode([
        '@context' => 'https://schema.org',
        '@type' => 'ProfessionalService',
        'name' => $siteName,
        'url' => $baseUrl,
        'description' => $settings['site_description'] ?? '',
        'telephone' => $hotline,
        'email' => $email,
        'areaServed' => 'VN',
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>
  </script>
</head>
<body class="min-h-screen bg-[#F8FAFC] text-slate-900 font-sans antialiased selection:bg-blue-600 selection:text-white">
  <!-- Flagship Obsidian Glass Header -->
  <header id="siteHeader" class="sticky top-0 z-40 border-b border-white/10 bg-[#060913]/90 backdrop-blur-xl transition-shadow duration-300">
    <div class="mx-auto flex h-17 max-w-7xl items-center justify-between px-5 sm:px-8">
      <a href="/" class="group flex items-center gap-3">
        <span class="relative flex size-9 items-center justify-center rounded-xl bg-gradient-to-br from-blue-600 to-cyan-500 p-0.5 shadow-lg shadow-blue-600/25">
          <span class="flex h-full w-full items-center justify-center rounded-[10px] bg-[#060913]">
            <svg class="size-5" viewBox="0 0 40 40" fill="none" aria-hidden="true">
              <path d="M33 5H15A8 8 0 0 0 15 21H17.2L22.6 15.6H15A2.6 2.6 0 0 1 15 10.4H27.6Z" fill="#FFFFFF"/>
              <path d="M7 35H25A8 8 0 0 0 25 19H22.8L17.4 24.4H25A2.6 2.6 0 0 1 25 29.6H12.4Z" fill="#38BDF8"/>
            </svg>
          </span>
        </span>
        <div class="leading-none">
          <span class="block text-[15px] font-extrabold tracking-tight text-white"><?= $e($siteName) ?></span>
          <span class="hidden sm:block mt-0.5 text-[10px] font-medium uppercase tracking-[0.16em] text-sky-400/90">Web Engineering Studio</span>
        </div>
      </a>

      <nav class="hidden md:flex items-center gap-1 rounded-full border border-white/10 bg-white/[0.04] px-2 py-1.5" aria-label="Điều hướng chính">
        <a href="/#nang-luc" class="rounded-full px-3.5 py-1.5 text-[13px] font-medium text-slate-300 hover:bg-white/10 hover:text-white transition">Năng lực</a>
        <a href="/demo" class="rounded-full px-3.5 py-1.5 text-[13px] font-medium transition <?= ($activeNav ?? '') === 'demos' ? 'bg-blue-600 text-white shadow-sm shadow-blue-600/40' : 'text-slate-300 hover:bg-white/10 hover:text-white' ?>">Kho Demo</a>
        <a href="/#uoc-tinh-chi-phi" class="rounded-full px-3.5 py-1.5 text-[13px] font-medium text-slate-300 hover:bg-white/10 hover:text-white transition">Tính chi phí</a>
        <a href="/#bang-gia" class="rounded-full px-3.5 py-1.5 text-[13px] font-medium text-slate-300 hover:bg-white/10 hover:text-white transition">Bảng giá</a>
        <a href="/bai-viet" class="rounded-full px-3.5 py-1.5 text-[13px] font-medium transition <?= ($activeNav ?? '') === 'blog' ? 'bg-blue-600 text-white shadow-sm shadow-blue-600/40' : 'text-slate-300 hover:bg-white/10 hover:text-white' ?>">Kiến thức</a>
      </nav>

      <div class="flex items-center gap-2 sm:gap-3">
        <?php if ($hotline !== ''): ?>
          <a href="tel:<?= $e($hotlineDigits) ?>" class="hidden lg:inline-flex items-center gap-2 rounded-full border border-white/10 bg-white/[0.04] px-3.5 py-1.5 text-xs font-semibold text-slate-200 hover:border-sky-400/40 hover:text-white transition tabular-nums">
            <span class="size-1.5 rounded-full bg-emerald-400"></span>
            <?= $e($hotline) ?>
          </a>
        <?php endif; ?>
        <a href="/#bao-gia" class="inline-flex items-center gap-1.5 rounded-xl bg-gradient-to-r from-blue-600 to-sky-500 px-3 py-2 sm:px-4 sm:py-2.5 text-xs sm:text-[13px] font-bold text-white shadow-lg shadow-blue-600/25 hover:brightness-110 transition whitespace-nowrap">
          <span>Nhận báo giá</span>
          <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
        </a>
        <button type="button" id="mobileMenuBtn" class="inline-flex md:hidden size-9 items-center justify-center rounded-xl border border-white/15 bg-white/5 text-white hover:bg-white/10 shrink-0" aria-label="Mở menu">
          <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
        </button>
      </div>
    </div>

    <!-- Scroll Progress Indicator -->
    <div class="h-[2px] w-full bg-white/5 overflow-hidden">
      <div id="svScrollBar" class="h-full w-full bg-gradient-to-r from-blue-500 via-sky-400 to-emerald-400"></div>
    </div>

    <!-- Mobile Navigation Drawer -->
    <div id="mobileMenu" class="hidden md:hidden border-t border-white/10 bg-[#0B1120] px-5 py-4 space-y-1.5">
      <a href="/#nang-luc" class="block rounded-lg px-3 py-2 text-sm font-medium text-slate-200 hover:bg-white/5">Năng lực &amp; Dịch vụ</a>
      <a href="/demo" class="block rounded-lg px-3 py-2 text-sm font-medium text-slate-200 hover:bg-white/5">Kho sản phẩm Demo</a>
      <a href="/#uoc-tinh-chi-phi" class="block rounded-lg px-3 py-2 text-sm font-medium text-slate-200 hover:bg-white/5">Công cụ tính chi phí</a>
      <a href="/#bang-gia" class="block rounded-lg px-3 py-2 text-sm font-medium text-slate-200 hover:bg-white/5">Bảng giá trọn gói</a>
      <a href="/bai-viet" class="block rounded-lg px-3 py-2 text-sm font-medium text-slate-200 hover:bg-white/5">Kiến thức Web &amp; SEO</a>
      <?php if ($zalo !== ''): ?>
        <a href="https://zalo.me/<?= $e($zalo) ?>" target="_blank" rel="noopener noreferrer" class="mt-2 block rounded-xl bg-blue-600 px-3.5 py-2.5 text-center text-sm font-bold text-white">Chat Zalo tư vấn ngay →</a>
      <?php endif; ?>
    </div>
  </header>

  <!-- Toast Feedback Banner -->
  <?php if ($flash !== null): ?>
    <div id="flashToast" class="fixed top-22 right-5 z-50 max-w-md rounded-2xl border px-4 py-3.5 shadow-2xl flex items-start gap-3 backdrop-blur-xl <?= $flash['type'] === 'success' ? 'border-emerald-500/30 bg-[#0B1120]/95 text-white' : 'border-red-500/40 bg-[#0B1120]/95 text-red-100' ?>">
      <span class="mt-1 size-2.5 rounded-full shrink-0 <?= $flash['type'] === 'success' ? 'bg-emerald-400' : 'bg-red-400' ?>"></span>
      <p class="text-sm font-medium leading-snug"><?= $e($flash['message']) ?></p>
      <button type="button" onclick="this.parentElement.remove()" class="ms-2 text-slate-400 hover:text-white text-xs cursor-pointer" aria-label="Đóng">✕</button>
    </div>
  <?php endif; ?>

  <main>
    <?= $content ?>
  </main>

  <!-- Dark Flagship Studio Footer -->
  <footer class="relative overflow-hidden border-t border-white/10 bg-[#060913] text-slate-300">
    <div class="pointer-events-none absolute -top-24 left-1/2 -translate-x-1/2 h-48 w-[700px] rounded-full bg-blue-600/15 blur-3xl"></div>

    <div class="relative mx-auto max-w-7xl px-5 py-16 sm:px-8">
      <div class="grid grid-cols-1 gap-10 md:grid-cols-12">
        <div class="md:col-span-5 space-y-5">
          <a href="/" class="inline-flex items-center gap-3">
            <span class="flex size-9 items-center justify-center rounded-xl bg-gradient-to-br from-blue-600 to-cyan-500 p-0.5">
              <span class="flex h-full w-full items-center justify-center rounded-[10px] bg-[#060913]">
                <svg class="size-5" viewBox="0 0 40 40" fill="none" aria-hidden="true">
                  <path d="M33 5H15A8 8 0 0 0 15 21H17.2L22.6 15.6H15A2.6 2.6 0 0 1 15 10.4H27.6Z" fill="#FFFFFF"/>
                  <path d="M7 35H25A8 8 0 0 0 25 19H22.8L17.4 24.4H25A2.6 2.6 0 0 1 25 29.6H12.4Z" fill="#38BDF8"/>
                </svg>
              </span>
            </span>
            <div class="leading-none">
              <span class="block text-base font-extrabold tracking-tight text-white"><?= $e($siteName) ?></span>
              <span class="mt-0.5 block text-[10px] uppercase tracking-[0.16em] text-sky-400">Web Engineering Studio</span>
            </div>
          </a>
          <p class="max-w-sm text-sm leading-relaxed text-slate-400">
            <?= $e($settings['site_description'] ?? '') ?>
          </p>
          <div class="rounded-xl border border-white/10 bg-white/[0.03] p-4 text-xs leading-relaxed text-slate-400 max-w-sm">
            <p class="font-semibold text-slate-200"><?= $e($settings['address'] ?? 'TP. Hồ Chí Minh & Hỗ trợ toàn quốc') ?></p>
            <p class="mt-1">Hỗ trợ trực tiếp: <span class="text-sky-400 font-medium"><?= $e($settings['working_hours'] ?? '08:00 – 22:00 (Thứ 2 – Chủ nhật)') ?></span></p>
          </div>
        </div>

        <div class="md:col-span-3">
          <h3 class="text-xs font-bold uppercase tracking-[0.15em] text-white mb-4">Khám phá</h3>
          <ul class="space-y-3 text-sm text-slate-400">
            <li><a href="/#nang-luc" class="hover:text-sky-400 transition">Năng lực &amp; Dịch vụ</a></li>
            <li><a href="/demo" class="hover:text-sky-400 transition">Kho sản phẩm Demo</a></li>
            <li><a href="/#uoc-tinh-chi-phi" class="hover:text-sky-400 transition">Ước tính chi phí nhanh</a></li>
            <li><a href="/#bang-gia" class="hover:text-sky-400 transition">Bảng giá trọn gói</a></li>
            <li><a href="/bai-viet" class="hover:text-sky-400 transition">Kiến thức Web &amp; SEO</a></li>
          </ul>
        </div>

        <div class="md:col-span-4">
          <h3 class="text-xs font-bold uppercase tracking-[0.15em] text-white mb-4">Kết nối trực tiếp</h3>
          <ul class="space-y-3 text-sm">
            <?php if ($hotline !== ''): ?>
              <li class="flex items-center justify-between gap-4 border-b border-white/10 pb-2.5">
                <span class="text-slate-400">Hotline</span>
                <a href="tel:<?= $e($hotlineDigits) ?>" class="font-bold text-white hover:text-sky-400 tabular-nums"><?= $e($hotline) ?></a>
              </li>
            <?php endif; ?>
            <?php if ($zalo !== ''): ?>
              <li class="flex items-center justify-between gap-4 border-b border-white/10 pb-2.5">
                <span class="text-slate-400">Zalo tư vấn</span>
                <a href="https://zalo.me/<?= $e($zalo) ?>" target="_blank" rel="noopener noreferrer" class="font-bold text-sky-400 hover:text-sky-300 tabular-nums"><?= $e($zalo) ?> ↗</a>
              </li>
            <?php endif; ?>
            <?php if ($telegram !== ''): ?>
              <li class="flex items-center justify-between gap-4 border-b border-white/10 pb-2.5">
                <span class="text-slate-400">Telegram</span>
                <a href="https://t.me/<?= $e($telegram) ?>" target="_blank" rel="noopener noreferrer" class="font-bold text-sky-400 hover:text-sky-300">@<?= $e($telegram) ?> ↗</a>
              </li>
            <?php endif; ?>
            <?php if ($email !== ''): ?>
              <li class="flex items-center justify-between gap-4 pb-1">
                <span class="text-slate-400">Email</span>
                <a href="mailto:<?= $e($email) ?>" class="font-medium text-slate-200 hover:text-white"><?= $e($email) ?></a>
              </li>
            <?php endif; ?>
          </ul>
        </div>
      </div>

      <div class="mt-14 flex flex-col sm:flex-row items-center justify-between gap-3 border-t border-white/10 pt-6 text-xs text-slate-500">
        <p>&copy; <?= date('Y') ?> <?= $e($siteName) ?> Studio. Bảo lưu mọi quyền.</p>
        <div class="flex items-center gap-6">
          <a href="/sitemap.xml" class="hover:text-slate-300 transition">Sitemap XML</a>
          <a href="/robots.txt" class="hover:text-slate-300 transition">Robots.txt</a>
          <a href="/admin" class="hover:text-slate-300 transition">Cổng quản trị</a>
        </div>
      </div>
    </div>
  </footer>

  <!-- Single Refined Floating Zalo Contact Pill -->
  <?php if ($zalo !== ''): ?>
    <a href="https://zalo.me/<?= $e($zalo) ?>" target="_blank" rel="noopener noreferrer" class="fixed bottom-5 right-5 z-40 inline-flex items-center gap-2.5 rounded-full border border-sky-400/30 bg-[#0B1120]/95 px-4 py-2.5 text-xs font-bold text-white shadow-2xl shadow-blue-950/40 backdrop-blur-md hover:border-sky-400 hover:bg-blue-600 transition-all duration-200">
      <span class="relative flex size-2.5">
        <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-75"></span>
        <span class="relative inline-flex size-2.5 rounded-full bg-emerald-400"></span>
      </span>
      <span>Chat Zalo 1–1</span>
    </a>
  <?php endif; ?>

  <script>
    // Mobile menu toggle
    const mobileBtn = document.getElementById('mobileMenuBtn');
    const mobileMenu = document.getElementById('mobileMenu');
    if (mobileBtn && mobileMenu) {
      mobileBtn.addEventListener('click', () => mobileMenu.classList.toggle('hidden'));
      mobileMenu.querySelectorAll('a').forEach((link) => {
        link.addEventListener('click', () => mobileMenu.classList.add('hidden'));
      });
    }

    // Auto-dismiss flash toast
    const flashToast = document.getElementById('flashToast');
    if (flashToast) {
      setTimeout(() => flashToast.remove(), 6500);
    }

    // Smooth rAF-throttled scroll progress bar
    const scrollBar = document.getElementById('svScrollBar');
    if (scrollBar) {
      let scrollTicking = false;
      const updateBar = () => {
        scrollTicking = false;
        const docH = document.documentElement.scrollHeight - window.innerHeight;
        const pct = docH > 0 ? Math.min(1, Math.max(0, window.scrollY / docH)) : 0;
        scrollBar.style.transform = 'scaleX(' + pct.toFixed(4) + ')';
      };
      window.addEventListener('scroll', () => {
        if (!scrollTicking) {
          scrollTicking = true;
          requestAnimationFrame(updateBar);
        }
      }, { passive: true });
      updateBar();
    }

    // Progressive scroll-reveal (mark in-viewport elements BEFORE enabling CSS hide for zero LCP delay)
    if ('IntersectionObserver' in window && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
      const revealEls = document.querySelectorAll('.sv-reveal');
      const io = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
          if (entry.isIntersecting) {
            entry.target.classList.add('is-visible');
            io.unobserve(entry.target);
          }
        });
      }, { threshold: 0.05, rootMargin: '0px 0px 120px 0px' });

      revealEls.forEach((el) => {
        const rect = el.getBoundingClientRect();
        if (rect.top < window.innerHeight * 1.15 && rect.bottom > -100) {
          el.classList.add('is-visible');
        } else {
          io.observe(el);
        }
      });
      document.documentElement.classList.add('sv-js-ready');
    }
  </script>
</body>
</html>
