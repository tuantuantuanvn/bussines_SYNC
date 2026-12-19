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
use SyncViet\Seo;

$e = static fn (?string $s): string => Helpers::e($s);
$siteName = $settings['site_name'] ?? 'SyncViet';
$hotline = trim($settings['hotline'] ?? '');
$hotlineDigits = preg_replace('/[^\d+]/', '', $hotline) ?? '';
$hotlineMask = $hotlineDigits !== '' ? Helpers::maskPhone($hotline) : '';
$hotlineObf = Helpers::obfuscateContact($hotlineDigits);
$zalo = preg_replace('/[^\d]/', '', $settings['zalo'] ?? '') ?? '';
$zaloObf = Helpers::obfuscateContact($zalo);
$telegram = ltrim(trim($settings['telegram'] ?? ''), '@');
$email = trim($settings['email'] ?? '');
$ga4 = trim($settings['ga4_measurement_id'] ?? '');
$gscMeta = Seo::cleanVerificationToken($settings['gsc_verification_meta'] ?? '') ?: 'K0fGB2ft4W_9FniJaULteXKeyLgLqb-GS3Tq6SH9PNw';
$bingMeta = Seo::cleanVerificationToken($settings['bing_verification_meta'] ?? '');
$coccocMeta = Seo::cleanVerificationToken($settings['coccoc_verification_meta'] ?? '');
$seoImg = isset($seoImage) && is_string($seoImage) && $seoImage !== ''
    ? (str_starts_with($seoImage, 'http') ? $seoImage : $baseUrl.$seoImage)
    : $baseUrl.'/assets/og-share.png?v=2';
$nav = $activeNav ?? '';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
  <title><?= $e($seoTitle ?? $siteName) ?></title>
  <meta name="description" content="<?= $e($seoDesc ?? '') ?>">
  <?php if (! empty($noindex)): ?>
    <meta name="robots" content="noindex, nofollow">
  <?php else: ?>
    <meta name="robots" content="index, follow">
  <?php endif; ?>
  <link rel="canonical" href="<?= $e($canonical ?? $baseUrl.'/') ?>">
  <link rel="alternate" type="text/markdown" title="Bản Markdown — <?= $e($siteName) ?>" href="<?= $e($markdownAltUrl ?? ($baseUrl.'/index.md')) ?>">
  <link rel="describedby" type="text/markdown" title="Hướng dẫn AI — <?= $e($siteName) ?>" href="<?= $e($baseUrl.'/llms.txt') ?>">
  <link rel="alternate" type="application/rss+xml" title="<?= $e($siteName) ?> — Bài viết mới" href="<?= $e($baseUrl.'/feed.xml') ?>">
  <?php if ($gscMeta !== ''): ?>
    <meta name="google-site-verification" content="<?= $e($gscMeta) ?>">
  <?php endif; ?>
  <?php if ($bingMeta !== ''): ?>
    <meta name="msvalidate.01" content="<?= $e($bingMeta) ?>">
  <?php endif; ?>
  <?php if ($coccocMeta !== ''): ?>
    <meta name="coccoc-site-verification" content="<?= $e($coccocMeta) ?>">
  <?php endif; ?>

  <meta property="og:type" content="website">
  <meta property="og:site_name" content="<?= $e($siteName) ?>">
  <meta property="og:title" content="<?= $e($seoTitle ?? $siteName) ?>">
  <meta property="og:description" content="<?= $e($seoDesc ?? '') ?>">
  <meta property="og:url" content="<?= $e($canonical ?? $baseUrl.'/') ?>">
  <meta property="og:image" content="<?= $e($seoImg) ?>">
  <meta property="og:image:width" content="1200">
  <meta property="og:image:height" content="630">
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:image" content="<?= $e($seoImg) ?>">
  <meta name="theme-color" content="#090A0C">

  <link rel="icon" href="/favicon.ico?v=7" sizes="48x48">
  <link rel="icon" type="image/svg+xml" href="/favicon.svg?v=7">
  <link rel="icon" type="image/png" sizes="48x48" href="/favicon-48x48.png?v=7">
  <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png?v=7">
  <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png?v=7">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&amp;family=JetBrains+Mono:wght@500;600&amp;family=Newsreader:ital,opsz,wght@1,6..72,400;1,6..72,500&amp;display=swap" rel="stylesheet">
  <link rel="stylesheet" href="/assets/site.css?v=33">
  <script>document.documentElement.classList.add('js');</script>

  <?php if (preg_match('/^G-[A-Z0-9]{6,16}$/', $ga4)): ?>
    <script async src="https://www.googletagmanager.com/gtag/js?id=<?= $e($ga4) ?>"></script>
    <script>
      window.dataLayer = window.dataLayer || [];
      function gtag(){dataLayer.push(arguments);}
      gtag('js', new Date());
      gtag('config', '<?= $e($ga4) ?>', { anonymize_ip: true });
    </script>
  <?php endif; ?>

  <?php
    $schemaList = isset($seoSchemas) && is_array($seoSchemas) && $seoSchemas !== []
        ? $seoSchemas
        : [[
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            '@id' => $baseUrl.'/#organization',
            'name' => $siteName,
            'url' => $baseUrl.'/',
            'logo' => ['@type' => 'ImageObject', 'url' => $baseUrl.'/apple-touch-icon.png', 'width' => 180, 'height' => 180],
            'description' => Helpers::vietnamizePublicText((string) ($settings['site_description'] ?? '')),
            'email' => $email,
            'areaServed' => 'VN',
        ]];
  ?>
  <?php foreach ($schemaList as $schemaObj): ?>
    <script type="application/ld+json"><?= json_encode($schemaObj, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
  <?php endforeach; ?>
</head>
<body class="<?= $nav === 'home' ? 'has-dark-hero' : '' ?>">
  <header id="siteHeader" class="hdr">
    <div class="wrap hdr-in">
      <a href="/" class="logo" aria-label="<?= $e($siteName) ?> — Trang chủ">
        <span class="logo-mark" aria-hidden="true">
          <img src="/favicon.svg?v=7" alt="" width="36" height="36">
        </span>
        <span class="logo-text">
          <b><?= $e($siteName) ?></b>
          <i>Thiết kế &amp; Lập trình</i>
        </span>
      </a>

      <nav class="nav" aria-label="Điều hướng chính">
        <a href="/demo" class="<?= $nav === 'demos' ? 'is-active' : '' ?>">Kho mẫu</a>
        <a href="/#sua-web">Sửa &amp; nâng cấp</a>
        <a href="/#bang-gia">Gói dịch vụ</a>
        <a href="/bai-viet" class="<?= $nav === 'blog' ? 'is-active' : '' ?>">Kiến thức</a>
        <a href="/about" class="<?= $nav === 'about' ? 'is-active' : '' ?>">Giới thiệu</a>
        <a href="/contact" class="<?= $nav === 'contact' ? 'is-active' : '' ?>">Liên hệ</a>
      </nav>

      <div class="hdr-cta">
        <?php if ($hotlineObf !== ''): ?>
          <button type="button" data-sv-tel="<?= $e($hotlineObf) ?>" class="hdr-tel" title="Bấm để gọi tư vấn trực tiếp"><?= Helpers::brandIcon('phone', 18) ?><span class="tel-lbl">Gọi tư vấn</span></button>
        <?php endif; ?>
        <a href="/#bao-gia" class="btn btn-primary btn-sm">Nhận báo giá <span class="arrow">→</span></a>
        <button type="button" id="mobileMenuBtn" class="burger" aria-label="Mở trình đơn" aria-expanded="false" aria-controls="mobileMenu">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 8h16M4 16h16"/></svg>
        </button>
      </div>
    </div>
    <div class="progress" aria-hidden="true"><i id="svScrollBar"></i></div>

    <div id="mobileMenu" class="mnav">
      <div class="wrap">
        <a href="/demo"><span>Kho giao diện mẫu</span><span>→</span></a>
        <a href="/#sua-web"><span>Sửa lỗi &amp; nâng cấp trang có sẵn</span><span>→</span></a>
        <a href="/#bang-gia"><span>Các gói dịch vụ</span><span>→</span></a>
        <a href="/#uoc-tinh-chi-phi"><span>Chọn cấu hình tính năng</span><span>→</span></a>
        <a href="/#quy-trinh"><span>Quy trình 4 bước</span><span>→</span></a>
        <a href="/bai-viet"><span>Kiến thức &amp; kinh nghiệm</span><span>→</span></a>
        <a href="/about"><span>Giới thiệu SyncViet</span><span>→</span></a>
        <a href="/contact"><span>Liên hệ &amp; nhận báo giá</span><span>→</span></a>
        <a href="/#bao-gia" class="btn btn-primary btn-block">Nhận báo giá miễn phí</a>
      </div>
    </div>
  </header>

  <?php if ($flash !== null): ?>
    <div id="flashToast" class="toast <?= $flash['type'] === 'success' ? '' : 'is-error' ?>" role="status">
      <p><?= $e($flash['message']) ?></p>
      <button type="button" onclick="this.parentElement.remove()" aria-label="Đóng">✕</button>
    </div>
  <?php endif; ?>

  <main>
    <?= $content ?>
  </main>

  <footer class="ftr">
    <div class="wrap">
      <h2 class="ftr-cta">Xây dựng một trang web chỉn chu để khách hàng <em>tin tưởng</em> ngay lần đầu ghé thăm.</h2>
      <div class="ftr-actions">
        <a href="/#bao-gia" class="btn btn-light">Nhận báo giá <span class="arrow">→</span></a>
        <?php if ($zaloObf !== ''): ?>
          <button type="button" data-sv-zalo="<?= $e($zaloObf) ?>" class="btn btn-outline-light"><?= Helpers::brandIcon('zalo', 19) ?><span>Nhắn qua Zalo ↗</span></button>
        <?php endif; ?>
      </div>

      <div class="ftr-grid">
        <div>
          <a href="/" class="logo">
            <span class="logo-mark" aria-hidden="true">
              <img src="/favicon.svg?v=7" alt="" width="36" height="36">
            </span>
            <span class="logo-text">
              <b><?= $e($siteName) ?></b>
              <i>Thiết kế &amp; Lập trình</i>
            </span>
          </a>
          <p class="ftr-about"><?= $e(Helpers::vietnamizePublicText((string) ($settings['site_description'] ?? ''))) ?></p>
          <p class="ftr-about">
            <?= $e($settings['address'] ?? 'TP. Hồ Chí Minh, Việt Nam') ?><br>
            Giờ hỗ trợ: <?= $e($settings['working_hours'] ?? '08:00 – 22:00 (Thứ 2 – Chủ Nhật)') ?>
          </p>
        </div>

        <div>
          <h4>Danh mục</h4>
          <ul>
            <li><a href="/demo">Kho giao diện mẫu</a></li>
            <li><a href="/#sua-web">Sửa &amp; nâng cấp trang có sẵn</a></li>
            <li><a href="/#bang-gia">Các gói dịch vụ</a></li>
            <li><a href="/bai-viet">Bài viết chuyên môn</a></li>
            <li><a href="/about">Giới thiệu SyncViet</a></li>
            <li><a href="/contact">Liên hệ nhận báo giá</a></li>
            <li><a href="/terms">Điều khoản dịch vụ</a></li>
            <li><a href="/privacy">Chính sách bảo mật</a></li>
          </ul>
        </div>

        <div>
          <h4>Kênh làm việc 1–1</h4>
          <ul>
            <?php if ($hotlineObf !== ''): ?>
              <li class="row"><span class="ch-lbl"><?= Helpers::brandIcon('phone', 18) ?><span>Điện thoại</span></span><button type="button" data-sv-tel="<?= $e($hotlineObf) ?>" title="Bấm để gọi trực tiếp"><b class="tel-lbl">Bấm để gọi</b></button></li>
            <?php endif; ?>
            <?php if ($zaloObf !== ''): ?>
              <li class="row"><span class="ch-lbl"><?= Helpers::brandIcon('zalo', 18) ?><span>Zalo kỹ thuật</span></span><button type="button" data-sv-zalo="<?= $e($zaloObf) ?>"><b>Nhắn Zalo 1–1 ↗</b></button></li>
            <?php endif; ?>
            <?php if ($telegram !== ''): ?>
              <li class="row"><span class="ch-lbl"><?= Helpers::brandIcon('telegram', 18) ?><span>Telegram</span></span><a href="https://t.me/<?= $e($telegram) ?>" target="_blank" rel="noopener noreferrer"><b>@<?= $e($telegram) ?> ↗</b></a></li>
            <?php endif; ?>
            <?php if ($email !== ''): ?>
              <li class="row"><span class="ch-lbl"><?= Helpers::brandIcon('email', 18) ?><span>Thư điện tử</span></span><a href="mailto:<?= $e($email) ?>"><b><?= $e($email) ?></b></a></li>
            <?php endif; ?>
            <li class="row"><span class="ch-lbl"><?= Helpers::brandIcon('tiktok', 18) ?><span>TikTok</span></span><a href="https://www.tiktok.com/@sync.vit" target="_blank" rel="noopener noreferrer"><b>@sync.vit ↗</b></a></li>
            <li class="row"><span class="ch-lbl"><?= Helpers::brandIcon('facebook', 18) ?><span>Facebook</span></span><a href="https://www.facebook.com/profile.php?id=61595115157925&amp;locale=vi_VN" target="_blank" rel="noopener noreferrer"><b>Trang chính thức ↗</b></a></li>
          </ul>
        </div>
      </div>

      <div class="ftr-bot">
        <p>&copy; <?= date('Y') ?> <?= $e($siteName) ?>. Thiết kế &amp; phát triển hệ thống trang web theo tiêu chuẩn riêng.</p>
        <div>
          <a href="/about">Giới thiệu</a>
          <a href="/contact">Liên hệ</a>
          <a href="/terms">Điều khoản</a>
          <a href="/privacy">Bảo mật</a>
          <a href="/sitemap.xml">Sơ đồ trang</a>
        </div>
      </div>
    </div>
  </footer>

  <?php if ($zaloObf !== ''): ?>
    <button type="button" data-sv-zalo="<?= $e($zaloObf) ?>" class="zalo-pill"><?= Helpers::brandIcon('zalo', 22) ?><span>Zalo tư vấn 1–1</span></button>
  <?php endif; ?>

  <div id="svCursor" class="sv-cursor" aria-hidden="true">
    <span class="sv-cursor-dot"></span>
    <span id="svCursorText">Xem mẫu ↗</span>
  </div>

  <script>
    (function () {
      var header = document.getElementById('siteHeader');
      var heroEl = document.getElementById('heroSection');
      var cinemaFrame = document.getElementById('heroShowcaseFrame');
      var bar = document.getElementById('svScrollBar');
      var btn = document.getElementById('mobileMenuBtn');
      var menu = document.getElementById('mobileMenu');
      var reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
      var finePointer = window.matchMedia && window.matchMedia('(hover: hover) and (pointer: fine)').matches;

      if (btn && menu) {
        btn.addEventListener('click', function () {
          var open = menu.classList.toggle('is-open');
          btn.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
        menu.querySelectorAll('a').forEach(function (a) {
          a.addEventListener('click', function () {
            menu.classList.remove('is-open');
            btn.setAttribute('aria-expanded', 'false');
          });
        });
      }

      var toast = document.getElementById('flashToast');
      if (toast) setTimeout(function () { toast.remove(); }, 6500);

      var ticking = false;
      function revealInView() {
        var vh = window.innerHeight || 900;
        document.querySelectorAll('.reveal:not(.is-visible)').forEach(function (el) {
          var r = el.getBoundingClientRect();
          if (r.top < vh + 90) {
            el.classList.add('is-visible');
          }
        });
      }
      function onScroll() {
        ticking = false;
        var y = window.scrollY || 0;
        if (header) {
          header.classList.toggle('is-stuck', y > 8);
          if (heroEl && document.body.classList.contains('has-dark-hero')) {
            var heroRect = heroEl.getBoundingClientRect();
            header.classList.toggle('is-light-bar', heroRect.bottom <= 76);
          }
        }
        if (cinemaFrame && !reducedMotion) {
          var cr = cinemaFrame.getBoundingClientRect();
          var vh = window.innerHeight || 900;
          var progress = Math.max(0, Math.min(1, (vh - cr.top) / (vh * 0.65)));
          var scale = 0.968 + (0.032 * progress);
          cinemaFrame.style.setProperty('--stage-scale', scale.toFixed(4));
        }
        if (bar) {
          var h = document.documentElement.scrollHeight - window.innerHeight;
          bar.style.transform = 'scaleX(' + (h > 0 ? Math.min(1, y / h) : 0).toFixed(4) + ')';
        }
        revealInView();
      }
      window.addEventListener('scroll', function () {
        if (!ticking) { ticking = true; requestAnimationFrame(onScroll); }
      }, { passive: true });
      window.addEventListener('load', onScroll);
      window.addEventListener('resize', onScroll, { passive: true });
      window.addEventListener('scrollend', onScroll, { passive: true });
      window.addEventListener('hashchange', function () { setTimeout(onScroll, 60); });
      onScroll();
      setTimeout(onScroll, 180);
      setTimeout(onScroll, 650);

      // Pointer-reactive Hero Aurora (desktop fine pointer)
      if (heroEl && finePointer && !reducedMotion) {
        heroEl.addEventListener('pointermove', function (ev) {
          var rect = heroEl.getBoundingClientRect();
          heroEl.style.setProperty('--hx', (ev.clientX - rect.left).toFixed(1) + 'px');
          heroEl.style.setProperty('--hy', (ev.clientY - rect.top).toFixed(1) + 'px');
        }, { passive: true });
      }

      // Magnetic tactile studio buttons (desktop fine pointer)
      if (finePointer && !reducedMotion) {
        document.querySelectorAll('.btn-mag').forEach(function (mag) {
          mag.addEventListener('pointermove', function (ev) {
            var r = mag.getBoundingClientRect();
            var dx = ((ev.clientX - r.left) / r.width - 0.5) * 9;
            var dy = ((ev.clientY - r.top) / r.height - 0.5) * 6;
            mag.style.transform = 'translate3d(' + dx.toFixed(2) + 'px,' + (dy - 1.5).toFixed(2) + 'px,0)';
          }, { passive: true });
          mag.addEventListener('pointerleave', function () {
            mag.style.transform = '';
          });
        });
      }

      // Custom Floating Spring Cursor Pill over Interactive Showcases
      var cursorEl = document.getElementById('svCursor');
      var cursorText = document.getElementById('svCursorText');
      if (cursorEl && cursorText && finePointer && !reducedMotion) {
        var cx = -120, cy = -120, tx = -120, ty = -120, active = false, rafId = 0;
        function renderCursor() {
          cx += (tx - cx) * 0.22;
          cy += (ty - cy) * 0.22;
          cursorEl.style.transform = 'translate3d(' + (cx + 16).toFixed(1) + 'px,' + (cy - 18).toFixed(1) + 'px,0) scale(' + (active ? '1' : '0.78') + ')';
          if (active || Math.abs(tx - cx) > 0.4 || Math.abs(ty - cy) > 0.4) {
            rafId = requestAnimationFrame(renderCursor);
          } else {
            rafId = 0;
          }
        }
        function kickCursor() {
          if (!rafId) rafId = requestAnimationFrame(renderCursor);
        }
        document.addEventListener('pointermove', function (ev) {
          tx = ev.clientX;
          ty = ev.clientY;
          var target = ev.target && ev.target.closest ? ev.target.closest('[data-cursor]') : null;
          if (target) {
            var label = target.getAttribute('data-cursor') || 'Xem mẫu ↗';
            if (cursorText.textContent !== label) cursorText.textContent = label;
            if (!active) {
              active = true;
              cursorEl.classList.add('is-active');
            }
            kickCursor();
          } else if (active) {
            active = false;
            cursorEl.classList.remove('is-active');
            kickCursor();
          }
        }, { passive: true });
        document.addEventListener('pointerleave', function () {
          active = false;
          cursorEl.classList.remove('is-active');
        });
      }

      var els = document.querySelectorAll('.reveal');
      if ('IntersectionObserver' in window) {
        var io = new IntersectionObserver(function (entries) {
          entries.forEach(function (en) {
            if (en.isIntersecting) { en.target.classList.add('is-visible'); io.unobserve(en.target); }
          });
        }, { threshold: 0.01, rootMargin: '80px 0px 80px 0px' });
        els.forEach(function (el) {
          var r = el.getBoundingClientRect();
          if (r.top < window.innerHeight + 90) el.classList.add('is-visible');
          else io.observe(el);
        });
      } else {
        els.forEach(function (el) { el.classList.add('is-visible'); });
      }

      // Scaled 1440x900 live project thumbnails (when Admin leaves thumbnail in Auto mode)
      function scaleShot(el) {
        var w = el.clientWidth;
        if (w > 0) el.style.setProperty('--sv-shot-scale', (w / 1440).toFixed(5));
      }
      function mountShot(el) {
        if (el.dataset.mounted === '1') return;
        var src = el.getAttribute('data-live-src');
        var ifr = el.querySelector('iframe');
        if (!src || !ifr) return;
        el.dataset.mounted = '1';
        scaleShot(el);
        ifr.addEventListener('load', function () {
          try {
            var doc = ifr.contentDocument;
            if (doc && doc.head) {
              var st = doc.createElement('style');
              st.textContent = 'html,body{overflow:hidden!important;scrollbar-width:none!important}::-webkit-scrollbar{display:none!important}';
              doc.head.appendChild(st);
            }
          } catch (_) {}
          el.classList.add('is-ready');
        });
        ifr.src = src;
      }
      var ro = 'ResizeObserver' in window ? new ResizeObserver(function (entries) {
        entries.forEach(function (en) { scaleShot(en.target); });
      }) : null;
      var shotQueue = [];
      var activeShots = 0;
      function pumpShots() {
        while (activeShots < 2 && shotQueue.length > 0) {
          var next = shotQueue.shift();
          if (next.dataset.mounted === '1') continue;
          activeShots++;
          var ifr = next.querySelector('iframe');
          var done = (function () {
            var finished = false;
            return function () {
              if (finished) return;
              finished = true;
              activeShots = Math.max(0, activeShots - 1);
              setTimeout(pumpShots, 60);
            };
          })();
          if (ifr) {
            ifr.addEventListener('load', done, { once: true });
            ifr.addEventListener('error', done, { once: true });
            setTimeout(done, 4000);
          } else {
            done();
          }
          mountShot(next);
        }
      }
      function enqueueShot(el) {
        if (el.dataset.mounted === '1' || el.dataset.queued === '1') return;
        el.dataset.queued = '1';
        shotQueue.push(el);
        pumpShots();
      }
      window.svMountLiveShot = function (el, newSrc) {
        if (!el) return;
        scaleShot(el);
        if (newSrc && el.getAttribute('data-live-src') !== newSrc) {
          el.classList.remove('is-ready');
          el.setAttribute('data-live-src', newSrc);
          el.dataset.mounted = '0';
        }
        mountShot(el);
      };
      var shots = document.querySelectorAll('.sv-live-shot');
      if (shots.length) {
        var shotIo = 'IntersectionObserver' in window ? new IntersectionObserver(function (entries) {
          entries.forEach(function (en) {
            if (en.isIntersecting) {
              shotIo.unobserve(en.target);
              enqueueShot(en.target);
            }
          });
        }, { rootMargin: '260px 0px' }) : null;
        shots.forEach(function (el) {
          scaleShot(el);
          if (ro) ro.observe(el);
          if (!el.getAttribute('data-live-src')) return;
          if (el.getAttribute('data-eager') === '1' || !shotIo) enqueueShot(el);
          else shotIo.observe(el);
        });
      }
      // Anti-scraper click-to-reveal Hotline & JS-only Zalo opener (zero plaintext phone numbers in HTML)
      function decodeContact(b64) {
        try { return atob(b64).split('').reverse().join(''); } catch (_) { return ''; }
      }
      function formatPhone(d) {
        return d.length === 10 ? d.slice(0, 4) + ' ' + d.slice(4, 7) + ' ' + d.slice(7) : d;
      }
      document.addEventListener('click', function (ev) {
        var zBtn = ev.target.closest('[data-sv-zalo]');
        if (zBtn) {
          var zd = decodeContact(zBtn.getAttribute('data-sv-zalo') || '');
          if (zd) window.open('https://zalo.me/' + zd, '_blank', 'noopener,noreferrer');
          return;
        }
        var tBtn = ev.target.closest('[data-sv-tel]');
        if (tBtn) {
          var td = decodeContact(tBtn.getAttribute('data-sv-tel') || '');
          if (!td) return;
          if (tBtn.dataset.revealed === '1') {
            window.location.href = 'tel:' + td;
          } else {
            tBtn.dataset.revealed = '1';
            var formatted = formatPhone(td);
            var lbl = tBtn.querySelector('.tel-lbl') || tBtn.querySelector('b');
            if (lbl) lbl.textContent = formatted;
            else tBtn.textContent = formatted;
            tBtn.title = 'Bấm lần nữa để gọi ' + formatted;
          }
        }
      });
      // Subtle pointer-follow specular sheen on flagship cards (desktop fine pointer only)
      if (window.matchMedia && window.matchMedia('(pointer: fine)').matches) {
        document.querySelectorAll('.sv-glow-card, .pkg.is-pop, .fix-card, .specimen-dark').forEach(function (card) {
          card.addEventListener('pointermove', function (ev) {
            var rect = card.getBoundingClientRect();
            card.style.setProperty('--mx', (ev.clientX - rect.left).toFixed(1) + 'px');
            card.style.setProperty('--my', (ev.clientY - rect.top).toFixed(1) + 'px');
          }, { passive: true });
        });
      }

      // Stagger child reveal transitions naturally
      document.querySelectorAll('.demo-grid .reveal, .pkgs .reveal, .steps .reveal, .specimens .reveal, .posts .reveal').forEach(function (el, idx) {
        el.style.transitionDelay = ((idx % 4) * 55) + 'ms';
      });

      // Shared Reusable Dropdown Filter Toolbar Controller ([data-sv-filter])
      function normalizeVi(str) {
        return String(str || '')
          .toLowerCase()
          .normalize('NFD')
          .replace(/[\u0300-\u036f]/g, '')
          .replace(/đ/g, 'd')
          .trim();
      }
      function closeAllDropdowns(exceptEl) {
        document.querySelectorAll('.sv-dd.is-open').forEach(function (dd) {
          if (dd === exceptEl) return;
          dd.classList.remove('is-open');
          var t = dd.querySelector('[data-sv-dd-trigger]');
          if (t) t.setAttribute('aria-expanded', 'false');
        });
      }
      document.addEventListener('click', function (ev) {
        var trigger = ev.target.closest('[data-sv-dd-trigger]');
        if (trigger) {
          var dd = trigger.closest('.sv-dd');
          if (!dd) return;
          var willOpen = !dd.classList.contains('is-open');
          closeAllDropdowns(willOpen ? dd : null);
          dd.classList.toggle('is-open', willOpen);
          trigger.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
          return;
        }
        if (!ev.target.closest('.sv-dd')) {
          closeAllDropdowns(null);
        }
      });
      document.addEventListener('keydown', function (ev) {
        if (ev.key === 'Escape') closeAllDropdowns(null);
      });

      var svFilterResetters = {};
      window.svResetFilter = function (id) {
        if (svFilterResetters[id]) svFilterResetters[id]();
      };

      document.querySelectorAll('[data-sv-filter]').forEach(function (bar) {
        var mode = bar.getAttribute('data-sv-filter') || 'client';
        if (mode !== 'client') return;

        var targetSel = bar.getAttribute('data-sv-target') || '';
        var gridSel = bar.getAttribute('data-sv-grid') || '';
        var emptyId = bar.getAttribute('data-sv-empty') || '';
        var gridEl = gridSel ? document.querySelector(gridSel) : null;
        var cards = targetSel ? Array.prototype.slice.call(document.querySelectorAll(targetSel)) : [];
        var catDd = bar.querySelector('[data-sv-dd="category"]');
        var indDd = bar.querySelector('[data-sv-dd="industry"]');
        var priceDd = bar.querySelector('[data-sv-dd="price"]');
        var catOpts = bar.querySelectorAll('[data-filter-key]');
        var indOpts = bar.querySelectorAll('[data-industry-key]');
        var priceOpts = bar.querySelectorAll('[data-price-key]');
        var searchInput = bar.querySelector('[data-sv-search-input]');
        var clearBtn = bar.querySelector('[data-sv-search-clear]');
        var emptyEl = emptyId ? document.getElementById(emptyId) : null;
        var currentCat = 'all';
        var currentIndustry = 'all';
        var currentPrice = 'all';

        function matchesPrice(num, filterKey) {
          if (filterKey === 'all' || filterKey === 'asc' || filterKey === 'desc') return true;
          if (filterKey === 'contact') return num < 0;
          if (num < 0) return false;
          if (filterKey === 'under-1m') return num < 1000000;
          if (filterKey === '1m-3m') return num >= 1000000 && num <= 3000000;
          if (filterKey === 'over-3m') return num > 3000000;
          return true;
        }

        function applyClientFilter() {
          var rawQ = searchInput ? searchInput.value.trim() : '';
          var normQ = normalizeVi(rawQ);
          var visible = 0;

          if (gridEl && cards.length > 1) {
            var ordered = cards.slice().sort(function (a, b) {
              var pa = parseInt(a.getAttribute('data-price') || '-1', 10);
              var pb = parseInt(b.getAttribute('data-price') || '-1', 10);
              var oa = parseInt(a.getAttribute('data-order') || '0', 10);
              var ob = parseInt(b.getAttribute('data-order') || '0', 10);
              if (currentPrice === 'asc' || currentPrice === 'desc') {
                if (pa < 0 && pb < 0) return oa - ob;
                if (pa < 0) return 1;
                if (pb < 0) return -1;
                return currentPrice === 'asc' ? (pa - pb) : (pb - pa);
              }
              return oa - ob;
            });
            ordered.forEach(function (c) { gridEl.appendChild(c); });
          }

          cards.forEach(function (card) {
            var cardCat = card.getAttribute('data-category') || '';
            var cardInd = card.getAttribute('data-industry') || '';
            var cardPrice = parseInt(card.getAttribute('data-price') || '-1', 10);
            var cardHay = normalizeVi(card.getAttribute('data-search') || card.textContent || '');
            var show = (currentCat === 'all' || cardCat === currentCat)
              && (currentIndustry === 'all' || cardInd === currentIndustry)
              && matchesPrice(cardPrice, currentPrice)
              && (!normQ || cardHay.indexOf(normQ) !== -1);
            card.classList.toggle('hidden', !show);
            if (show) {
              visible++;
              card.classList.add('is-visible');
            }
          });

          if (clearBtn) clearBtn.classList.toggle('hidden', !rawQ);
          if (emptyEl) emptyEl.classList.toggle('hidden', visible > 0);
        }

        catOpts.forEach(function (opt) {
          opt.addEventListener('click', function () {
            currentCat = opt.getAttribute('data-filter-key') || 'all';
            var lbl = opt.getAttribute('data-filter-label') || 'Tất cả';
            catOpts.forEach(function (o) {
              var on = o === opt;
              o.classList.toggle('is-active', on);
              o.setAttribute('aria-selected', on ? 'true' : 'false');
            });
            if (catDd) {
              var valEl = catDd.querySelector('[data-sv-dd-value]');
              var btnEl = catDd.querySelector('.sv-dd-btn');
              if (valEl) valEl.textContent = lbl;
              if (btnEl) btnEl.classList.toggle('is-filtered', currentCat !== 'all');
            }
            closeAllDropdowns(null);
            applyClientFilter();
          });
        });

        indOpts.forEach(function (opt) {
          opt.addEventListener('click', function () {
            currentIndustry = opt.getAttribute('data-industry-key') || 'all';
            var lbl = opt.getAttribute('data-industry-label') || 'Tất cả ngành';
            indOpts.forEach(function (o) {
              var on = o === opt;
              o.classList.toggle('is-active', on);
              o.setAttribute('aria-selected', on ? 'true' : 'false');
            });
            if (indDd) {
              var valEl = indDd.querySelector('[data-sv-dd-value]');
              var btnEl = indDd.querySelector('.sv-dd-btn');
              if (valEl) valEl.textContent = lbl;
              if (btnEl) btnEl.classList.toggle('is-filtered', currentIndustry !== 'all');
            }
            closeAllDropdowns(null);
            applyClientFilter();
          });
        });

        priceOpts.forEach(function (opt) {
          opt.addEventListener('click', function () {
            currentPrice = opt.getAttribute('data-price-key') || 'all';
            var lbl = opt.getAttribute('data-price-label') || 'Tất cả mức giá';
            priceOpts.forEach(function (o) {
              var on = o === opt;
              o.classList.toggle('is-active', on);
              o.setAttribute('aria-selected', on ? 'true' : 'false');
            });
            if (priceDd) {
              var valEl = priceDd.querySelector('[data-sv-dd-value]');
              var btnEl = priceDd.querySelector('.sv-dd-btn');
              if (valEl) valEl.textContent = lbl;
              if (btnEl) btnEl.classList.toggle('is-filtered', currentPrice !== 'all');
            }
            closeAllDropdowns(null);
            applyClientFilter();
          });
        });

        if (searchInput) searchInput.addEventListener('input', applyClientFilter);
        if (clearBtn) {
          clearBtn.addEventListener('click', function () {
            if (searchInput) { searchInput.value = ''; searchInput.focus(); }
            applyClientFilter();
          });
        }

        if (bar.id) {
          svFilterResetters[bar.id] = function () {
            if (searchInput) searchInput.value = '';
            var firstCat = bar.querySelector('[data-filter-key="all"]');
            var firstInd = bar.querySelector('[data-industry-key="all"]');
            var firstPrice = bar.querySelector('[data-price-key="all"]');
            if (firstCat) firstCat.click();
            if (firstInd) firstInd.click();
            if (firstPrice) firstPrice.click();
            if (!firstCat && !firstInd && !firstPrice) applyClientFilter();
          };
        }
      });

      // WebMCP: Register structured in-browser AI agent tools on page load
      (function registerWebMcpTools() {
        var registerTool = null;
        if (typeof navigator !== 'undefined' && navigator.modelContext && typeof navigator.modelContext.registerTool === 'function') {
          registerTool = function (def) { return navigator.modelContext.registerTool(def); };
        } else if (typeof document !== 'undefined' && document.modelContext && typeof document.modelContext.registerTool === 'function') {
          registerTool = function (def) { return document.modelContext.registerTool(def); };
        }
        if (!registerTool) return;

        function callSyncVietMcp(name, args) {
          return fetch('/mcp', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
            body: JSON.stringify({
              jsonrpc: '2.0',
              id: Date.now(),
              method: 'tools/call',
              params: { name: name, arguments: args || {} }
            })
          })
            .then(function (r) { return r.json(); })
            .then(function (data) { return (data && data.result) ? data.result : { content: [{ type: 'text', text: JSON.stringify(data || {}) }] }; });
        }

        var tools = [
          {
            name: 'search_templates',
            description: 'Tìm kiếm kho mẫu giao diện trang web thực tế tại SyncViet theo từ khóa, loại trang hoặc ngành nghề.',
            inputSchema: {
              type: 'object',
              properties: {
                query: { type: 'string', description: 'Từ khóa tìm kiếm (VD: spa, nha khoa, nội thất, bất động sản)' },
                category: { type: 'string', enum: ['all', 'landing', 'corporate', 'ecommerce', 'saas'], description: 'Loại trang web' },
                industry: { type: 'string', description: 'Mã ngành nghề (slug)' },
                limit: { type: 'integer', description: 'Số lượng mẫu tối đa (1-30)' }
              }
            },
            annotations: { readOnlyHint: true },
            execute: function (args) { return callSyncVietMcp('search_templates', args); }
          },
          {
            name: 'list_industries',
            description: 'Lấy danh sách các ngành nghề kinh doanh hiện có trong kho mẫu SyncViet.',
            inputSchema: { type: 'object', properties: {} },
            annotations: { readOnlyHint: true },
            execute: function () { return callSyncVietMcp('list_industries', {}); }
          },
          {
            name: 'list_packages',
            description: 'Xem danh sách các gói dịch vụ thiết kế trang web, báo giá và chính sách bảo trì 12 tháng của SyncViet.',
            inputSchema: { type: 'object', properties: {} },
            annotations: { readOnlyHint: true },
            execute: function () { return callSyncVietMcp('list_packages', {}); }
          },
          {
            name: 'search_articles',
            description: 'Tìm bài viết kiến thức về thiết kế trang web, trải nghiệm khách hàng và tối ưu tìm kiếm Google trên SyncViet.',
            inputSchema: {
              type: 'object',
              properties: {
                query: { type: 'string', description: 'Từ khóa chủ đề bài viết' },
                limit: { type: 'integer', description: 'Số bài viết tối đa (1-20)' }
              }
            },
            annotations: { readOnlyHint: true },
            execute: function (args) { return callSyncVietMcp('search_articles', args); }
          }
        ];

        tools.forEach(function (tool) {
          try { Promise.resolve(registerTool(tool)).catch(function () {}); } catch (_) {}
        });
      })();

      // Lazy CSRF hydration for LiteSpeed-cached anonymous public pages
      (function () {
        var csrfInputs = document.querySelectorAll('form input[name="_csrf"]');
        if (!csrfInputs.length) return;
        var csrfPromise = null;
        function ensureCsrf() {
          if (csrfPromise) return csrfPromise;
          csrfPromise = fetch('/api/csrf', {
            method: 'GET',
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json' }
          })
            .then(function (r) { return r.ok ? r.json() : null; })
            .then(function (data) {
              var token = (data && typeof data.csrf === 'string') ? data.csrf : '';
              if (token) {
                csrfInputs.forEach(function (inp) { inp.value = token; });
              }
              return token;
            })
            .catch(function () { csrfPromise = null; return ''; });
          return csrfPromise;
        }
        var forms = [];
        csrfInputs.forEach(function (inp) {
          var f = inp.form;
          if (!f || forms.indexOf(f) !== -1) return;
          forms.push(f);
          if (!inp.value) {
            f.addEventListener('focusin', function () { ensureCsrf(); }, { once: true });
            f.addEventListener('pointerdown', function () { ensureCsrf(); }, { once: true });
          }
          f.addEventListener('submit', function (ev) {
            if (inp.value) return;
            ev.preventDefault();
            ensureCsrf().then(function () { f.submit(); });
          });
        });
      })();

      // Prevent accidental pinch-zoom & double-tap zoom on mobile (especially iOS Safari)
      document.addEventListener('gesturestart', function (e) { e.preventDefault(); }, { passive: false });
      document.addEventListener('gesturechange', function (e) { e.preventDefault(); }, { passive: false });
      document.addEventListener('touchmove', function (e) {
        if (e.touches && e.touches.length > 1) e.preventDefault();
      }, { passive: false });
    })();
  </script>
  <?php if (! empty($trackViewEntity) && ! empty($trackViewId)): ?>
    <script>
      (function () {
        var payload = 'entity=<?= $e((string) $trackViewEntity) ?>&id=<?= (int) $trackViewId ?>';
        if (navigator.sendBeacon) {
          navigator.sendBeacon('/api/view', new Blob([payload], { type: 'application/x-www-form-urlencoded;charset=UTF-8' }));
        } else {
          fetch('/api/view', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: payload,
            keepalive: true
          }).catch(function () {});
        }
      })();
    </script>
  <?php endif; ?>
</body>
</html>
