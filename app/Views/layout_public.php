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
  <meta name="theme-color" content="#F7F6F1">

  <link rel="icon" href="/favicon.ico?v=7" sizes="48x48">
  <link rel="icon" type="image/svg+xml" href="/favicon.svg?v=7">
  <link rel="icon" type="image/png" sizes="48x48" href="/favicon-48x48.png?v=7">
  <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png?v=7">
  <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png?v=7">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&amp;family=JetBrains+Mono:wght@500;600;700&amp;display=swap" rel="stylesheet">
  <link rel="stylesheet" href="/assets/site.css?v=35">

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
<body>
  <header id="siteHeader" class="hdr">
    <div class="wrap hdr-in">
      <a href="/" class="logo" aria-label="<?= $e($siteName) ?> — Trang chủ">
        <span class="logo-mark" aria-hidden="true">
          <img src="/favicon.svg?v=7" alt="" width="32" height="32">
        </span>
        <span class="logo-text">
          <b><?= $e($siteName) ?></b>
          <i>Studio Thiết Kế Web</i>
        </span>
      </a>

      <nav class="nav" aria-label="Điều hướng chính">
        <a href="/demo" class="<?= $nav === 'demos' ? 'is-active' : '' ?>">Kho mẫu</a>
        <a href="/#sua-web">Sửa web</a>
        <a href="/#bang-gia">Bảng giá</a>
        <a href="/#quy-trinh">Quy trình</a>
        <a href="/bai-viet" class="<?= $nav === 'blog' ? 'is-active' : '' ?>">Kiến thức</a>
        <a href="/about" class="<?= $nav === 'about' ? 'is-active' : '' ?>">Giới thiệu</a>
        <a href="/contact" class="<?= $nav === 'contact' ? 'is-active' : '' ?>">Liên hệ</a>
      </nav>

      <div class="hdr-cta">
        <a href="/#bao-gia" class="btn btn-brand btn-sm">Nhận báo giá</a>
        <button type="button" id="mobileMenuBtn" class="burger" aria-label="Mở trình đơn" aria-expanded="false" aria-controls="mobileMenu">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 8h16M4 16h16"/></svg>
        </button>
      </div>
    </div>

    <div id="mobileMenu" class="mnav">
      <div class="wrap">
        <a href="/demo"><span>Kho giao diện mẫu</span><span>→</span></a>
        <a href="/#sua-web"><span>Sửa lỗi &amp; nâng cấp trang có sẵn</span><span>→</span></a>
        <a href="/#bang-gia"><span>Bảng giá dịch vụ</span><span>→</span></a>
        <a href="/#uoc-tinh-chi-phi"><span>Công cụ dự toán</span><span>→</span></a>
        <a href="/#quy-trinh"><span>Quy trình làm việc</span><span>→</span></a>
        <a href="/bai-viet"><span>Kiến thức chuyên môn</span><span>→</span></a>
        <a href="/about"><span>Giới thiệu SyncViet</span><span>→</span></a>
        <a href="/contact"><span>Liên hệ</span><span>→</span></a>
        <a href="/#bao-gia" class="btn btn-brand btn-block">Nhận báo giá ngay</a>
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
      <h2 class="ftr-cta">Xây dựng trang web có <em>bản sắc riêng</em> để khách hàng tin tưởng ngay lần đầu ghé thăm.</h2>
      <div class="ftr-actions">
        <a href="/#bao-gia" class="btn btn-jade">Nhận báo giá <span class="arrow">→</span></a>
        <?php if ($zaloObf !== ''): ?>
          <button type="button" data-sv-zalo="<?= $e($zaloObf) ?>" class="btn btn-outline-light"><?= Helpers::brandIcon('zalo', 18) ?><span>Nhắn Zalo 1–1 ↗</span></button>
        <?php endif; ?>
      </div>

      <div class="ftr-grid">
        <div>
          <a href="/" class="logo">
            <span class="logo-mark" aria-hidden="true">
              <img src="/favicon.svg?v=7" alt="" width="32" height="32">
            </span>
            <span class="logo-text">
              <b><?= $e($siteName) ?></b>
              <i>Studio Thiết Kế Web</i>
            </span>
          </a>
          <p class="ftr-about"><?= $e(Helpers::vietnamizePublicText((string) ($settings['site_description'] ?? ''))) ?></p>
          <p class="ftr-about">
            <?= $e($settings['address'] ?? 'TP. Hồ Chí Minh, Việt Nam') ?><br>
            Giờ làm việc: <?= $e($settings['working_hours'] ?? '08:00 – 22:00 (Thứ 2 – Chủ Nhật)') ?>
          </p>
        </div>

        <div>
          <h4>Điều hướng</h4>
          <ul>
            <li><a href="/demo">Kho giao diện mẫu</a></li>
            <li><a href="/#sua-web">Sửa &amp; nâng cấp trang có sẵn</a></li>
            <li><a href="/#bang-gia">Bảng giá dịch vụ</a></li>
            <li><a href="/#uoc-tinh-chi-phi">Công cụ dự toán</a></li>
            <li><a href="/bai-viet">Kiến thức</a></li>
            <li><a href="/about">Giới thiệu SyncViet</a></li>
            <li><a href="/contact">Liên hệ</a></li>
            <li><a href="/terms">Điều khoản dịch vụ</a></li>
            <li><a href="/privacy">Chính sách bảo mật</a></li>
          </ul>
        </div>

        <div>
          <h4>Kênh liên hệ trực tiếp</h4>
          <ul>
            <?php if ($hotlineObf !== ''): ?>
              <li class="row"><span class="ch-lbl"><?= Helpers::brandIcon('phone', 18) ?><span>Điện thoại</span></span><button type="button" data-sv-tel="<?= $e($hotlineObf) ?>" title="Bấm để gọi trực tiếp"><b class="tel-lbl">Bấm để hiện số</b></button></li>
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
        <p>&copy; <?= date('Y') ?> <?= $e($siteName) ?>. Thiết kế &amp; vận hành hệ thống trang web theo tiêu chuẩn riêng.</p>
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
    <button type="button" data-sv-zalo="<?= $e($zaloObf) ?>" class="zalo-pill"><?= Helpers::brandIcon('zalo', 20) ?><span>Zalo 1–1</span></button>
  <?php endif; ?>

  <script>
    (function () {
      // Mobile menu toggle
      var btn = document.getElementById('mobileMenuBtn');
      var menu = document.getElementById('mobileMenu');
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

      // Resilient image 403/404 fallback (never display broken image icons or 403 error tiles)
      function applyImgFallback(img) {
        if (!img || img.dataset.fbApplied === '1') return;
        var fb = img.getAttribute('data-fallback') || '/assets/demos/demo-corporate.png?v=5';
        img.dataset.fbApplied = '1';
        if (img.src !== fb) img.src = fb;
      }
      document.addEventListener('error', function (ev) {
        var el = ev.target;
        if (el && el.tagName === 'IMG' && el.hasAttribute('data-fallback')) {
          applyImgFallback(el);
        }
      }, true);
      window.addEventListener('load', function () {
        document.querySelectorAll('img[data-fallback]').forEach(function (img) {
          if (img.complete && img.naturalWidth === 0) applyImgFallback(img);
        });
      });

      // Scaled 1440x900 live project thumbnails with 403/404 iframe guard
      function scaleShot(el) {
        var w = el.clientWidth;
        if (w > 0) el.style.setProperty('--sv-shot-scale', (w / 1440).toFixed(5));
      }
      function replaceShotWithFallback(el) {
        var fb = el.getAttribute('data-fallback-img') || '/assets/demos/demo-corporate.png?v=5';
        el.innerHTML = '<img src="' + fb.replace(/"/g, '&quot;') + '" alt="Xem trước giao diện" style="width:100%;height:100%;object-fit:cover;object-position:top center">';
        el.classList.add('is-ready');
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
            if (doc) {
              var title = (doc.title || '').toLowerCase();
              var bodyTxt = (doc.body && doc.body.innerText ? doc.body.innerText.slice(0, 200) : '').toLowerCase();
              if (title.indexOf('403') !== -1 || title.indexOf('404') !== -1 || title.indexOf('forbidden') !== -1 || bodyTxt.indexOf('403 forbidden') !== -1 || bodyTxt.indexOf('404 not found') !== -1) {
                replaceShotWithFallback(el);
                return;
              }
              if (doc.head) {
                var st = doc.createElement('style');
                st.textContent = 'html,body{overflow:hidden!important;scrollbar-width:none!important}::-webkit-scrollbar{display:none!important}';
                doc.head.appendChild(st);
              }
            }
          } catch (_) {}
          el.classList.add('is-ready');
        });
        ifr.addEventListener('error', function () { replaceShotWithFallback(el); });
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
        }, { rootMargin: '240px 0px' }) : null;
        shots.forEach(function (el) {
          scaleShot(el);
          if (ro) ro.observe(el);
          if (!el.getAttribute('data-live-src')) return;
          if (el.getAttribute('data-eager') === '1' || !shotIo) enqueueShot(el);
          else shotIo.observe(el);
        });
      }

      // Anti-scraper click-to-reveal Hotline & JS-only Zalo opener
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

      // Shared Dropdown + Mobile Bottom Sheet Filter Controller ([data-sv-filter])
      function normalizeVi(str) {
        return String(str || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/g, 'd').trim();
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
        if (!ev.target.closest('.sv-dd')) closeAllDropdowns(null);
      });

      var svFilterResetters = {};
      window.svResetFilter = function (id) {
        if (svFilterResetters[id]) svFilterResetters[id]();
      };

      document.querySelectorAll('[data-sv-filter]').forEach(function (bar) {
        var mode = bar.getAttribute('data-sv-filter') || 'client';
        var sheet = bar.querySelector('[data-sv-sheet]');
        var backdrop = bar.querySelector('[data-sv-sheet-backdrop]');
        var openSheetBtn = bar.querySelector('[data-sv-sheet-open]');
        var closeSheetBtns = bar.querySelectorAll('[data-sv-sheet-close]');
        var mobBadge = bar.querySelector('[data-sv-mob-badge]');

        function setSheetOpen(open) {
          if (sheet) sheet.classList.toggle('is-open', open);
          if (backdrop) backdrop.classList.toggle('is-open', open);
          document.body.style.overflow = open ? 'hidden' : '';
        }
        if (openSheetBtn) openSheetBtn.addEventListener('click', function () { setSheetOpen(true); });
        if (backdrop) backdrop.addEventListener('click', function () { setSheetOpen(false); });
        closeSheetBtns.forEach(function (c) { c.addEventListener('click', function () { setSheetOpen(false); }); });
        document.addEventListener('keydown', function (ev) {
          if (ev.key === 'Escape') {
            closeAllDropdowns(null);
            setSheetOpen(false);
          }
        });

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
        var sheetIndOpts = bar.querySelectorAll('[data-sheet-industry]');
        var sheetCatOpts = bar.querySelectorAll('[data-sheet-cat]');
        var sheetPriceOpts = bar.querySelectorAll('[data-sheet-price]');
        var sheetResetBtn = bar.querySelector('[data-sv-sheet-reset]');
        var searchInput = bar.querySelector('[data-sv-search-input]');
        var mobSearchInput = bar.querySelector('[data-sv-mob-search]');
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

        function syncBadges() {
          var cnt = (currentCat !== 'all' ? 1 : 0) + (currentIndustry !== 'all' ? 1 : 0) + (currentPrice !== 'all' ? 1 : 0);
          if (mobBadge) {
            mobBadge.textContent = String(cnt);
            mobBadge.classList.toggle('hidden', cnt === 0);
          }
          sheetCatOpts.forEach(function (b) { b.classList.toggle('is-active', b.getAttribute('data-sheet-cat') === currentCat); });
          sheetIndOpts.forEach(function (b) { b.classList.toggle('is-active', b.getAttribute('data-sheet-industry') === currentIndustry); });
          sheetPriceOpts.forEach(function (b) { b.classList.toggle('is-active', b.getAttribute('data-sheet-price') === currentPrice); });
        }

        function applyClientFilter() {
          var rawQ = (searchInput ? searchInput.value : (mobSearchInput ? mobSearchInput.value : '')).trim();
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
            if (show) visible++;
          });

          if (clearBtn) clearBtn.classList.toggle('hidden', !rawQ);
          if (emptyEl) emptyEl.classList.toggle('hidden', visible > 0);
          syncBadges();
        }

        function selectCat(key) {
          currentCat = key || 'all';
          var lbl = 'Tất cả loại';
          catOpts.forEach(function (o) {
            var on = (o.getAttribute('data-filter-key') || 'all') === currentCat;
            o.classList.toggle('is-active', on);
            o.setAttribute('aria-selected', on ? 'true' : 'false');
            if (on) lbl = o.getAttribute('data-filter-label') || lbl;
          });
          if (catDd) {
            var valEl = catDd.querySelector('[data-sv-dd-value]');
            var btnEl = catDd.querySelector('.sv-dd-btn');
            if (valEl) valEl.textContent = lbl;
            if (btnEl) btnEl.classList.toggle('is-filtered', currentCat !== 'all');
          }
          closeAllDropdowns(null);
          applyClientFilter();
        }
        function selectInd(key) {
          currentIndustry = key || 'all';
          var lbl = 'Tất cả ngành';
          indOpts.forEach(function (o) {
            var on = (o.getAttribute('data-industry-key') || 'all') === currentIndustry;
            o.classList.toggle('is-active', on);
            o.setAttribute('aria-selected', on ? 'true' : 'false');
            if (on) lbl = o.getAttribute('data-industry-label') || lbl;
          });
          if (indDd) {
            var valEl = indDd.querySelector('[data-sv-dd-value]');
            var btnEl = indDd.querySelector('.sv-dd-btn');
            if (valEl) valEl.textContent = lbl;
            if (btnEl) btnEl.classList.toggle('is-filtered', currentIndustry !== 'all');
          }
          closeAllDropdowns(null);
          applyClientFilter();
        }
        function selectPrice(key) {
          currentPrice = key || 'all';
          var lbl = 'Tất cả mức giá';
          priceOpts.forEach(function (o) {
            var on = (o.getAttribute('data-price-key') || 'all') === currentPrice;
            o.classList.toggle('is-active', on);
            o.setAttribute('aria-selected', on ? 'true' : 'false');
            if (on) lbl = o.getAttribute('data-price-label') || lbl;
          });
          if (priceDd) {
            var valEl = priceDd.querySelector('[data-sv-dd-value]');
            var btnEl = priceDd.querySelector('.sv-dd-btn');
            if (valEl) valEl.textContent = lbl;
            if (btnEl) btnEl.classList.toggle('is-filtered', currentPrice !== 'all');
          }
          closeAllDropdowns(null);
          applyClientFilter();
        }

        catOpts.forEach(function (o) { o.addEventListener('click', function () { selectCat(o.getAttribute('data-filter-key')); }); });
        indOpts.forEach(function (o) { o.addEventListener('click', function () { selectInd(o.getAttribute('data-industry-key')); }); });
        priceOpts.forEach(function (o) { o.addEventListener('click', function () { selectPrice(o.getAttribute('data-price-key')); }); });
        sheetCatOpts.forEach(function (o) { o.addEventListener('click', function () { selectCat(o.getAttribute('data-sheet-cat')); }); });
        sheetIndOpts.forEach(function (o) { o.addEventListener('click', function () { selectInd(o.getAttribute('data-sheet-industry')); }); });
        sheetPriceOpts.forEach(function (o) { o.addEventListener('click', function () { selectPrice(o.getAttribute('data-sheet-price')); }); });

        if (searchInput) {
          searchInput.addEventListener('input', function () {
            if (mobSearchInput) mobSearchInput.value = searchInput.value;
            applyClientFilter();
          });
        }
        if (mobSearchInput) {
          mobSearchInput.addEventListener('input', function () {
            if (searchInput) searchInput.value = mobSearchInput.value;
            applyClientFilter();
          });
        }
        if (clearBtn) {
          clearBtn.addEventListener('click', function () {
            if (searchInput) { searchInput.value = ''; searchInput.focus(); }
            if (mobSearchInput) mobSearchInput.value = '';
            applyClientFilter();
          });
        }

        function resetAll() {
          if (searchInput) searchInput.value = '';
          if (mobSearchInput) mobSearchInput.value = '';
          selectCat('all');
          selectInd('all');
          selectPrice('all');
        }
        if (sheetResetBtn) sheetResetBtn.addEventListener('click', resetAll);
        if (bar.id) svFilterResetters[bar.id] = resetAll;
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
            body: JSON.stringify({ jsonrpc: '2.0', id: Date.now(), method: 'tools/call', params: { name: name, arguments: args || {} } })
          })
            .then(function (r) { return r.json(); })
            .then(function (data) { return (data && data.result) ? data.result : { content: [{ type: 'text', text: JSON.stringify(data || {}) }] }; });
        }

        [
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
        ].forEach(function (tool) {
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
          csrfPromise = fetch('/api/csrf', { method: 'GET', credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
            .then(function (r) { return r.ok ? r.json() : null; })
            .then(function (data) {
              var token = (data && typeof data.csrf === 'string') ? data.csrf : '';
              if (token) csrfInputs.forEach(function (inp) { inp.value = token; });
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

      // Prevent accidental pinch-zoom on mobile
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
