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
    : $baseUrl.'/assets/og-share.png?v=1';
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
  <meta name="theme-color" content="#0F172A">

  <link rel="icon" type="image/svg+xml" href="/favicon.svg?v=6">
  <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png?v=6">
  <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png?v=6">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&amp;family=JetBrains+Mono:wght@500;600&amp;family=Plus+Jakarta+Sans:wght@600;700;800&amp;display=swap" rel="stylesheet">
  <link rel="stylesheet" href="/assets/site.css?v=26">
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
            '@type' => 'ProfessionalService',
            'name' => $siteName,
            'url' => $baseUrl.'/',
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
  <!-- Studio Status & Direct Verification Bar -->
  <div class="topbar">
    <div class="wrap topbar-in">
      <div class="topbar-status">
        <span class="status-dot" aria-hidden="true"></span>
        <span>Đang nhận lịch thiết kế &amp; bàn giao trọn gói (3 – 14 ngày)</span>
      </div>
      <div class="topbar-meta">
        <span>Vận hành, lưu trữ &amp; bảo trì trọn gói</span>
        <span class="topbar-sep">|</span>
        <span><?= $e($settings['working_hours'] ?? '08:00 – 22:00 (T2 – CN)') ?></span>
        <?php if ($zaloObf !== ''): ?>
          <span class="topbar-sep">|</span>
          <button type="button" data-sv-zalo="<?= $e($zaloObf) ?>" class="ch-lbl" style="color:var(--on-ink);font-weight:600"><?= Helpers::brandIcon('zalo', 16) ?><span>Zalo tư vấn 1–1 ↗</span></button>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <header id="siteHeader" class="hdr">
    <div class="wrap hdr-in">
      <a href="/" class="logo" aria-label="<?= $e($siteName) ?> — Trang chủ">
        <span class="logo-mark" aria-hidden="true">
          <svg width="20" height="20" viewBox="0 0 64 64" fill="none">
            <path d="M22 15H48L43 23H26.5L23.5 27.5H39.5L34.5 35.5H15L22 15Z" fill="#FFFFFF"/>
            <path d="M42 49H16L21 41H37.5L40.5 36.5H24.5L29.5 28.5H49L42 49Z" fill="#6EE7B7"/>
          </svg>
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
        <a href="/#uoc-tinh-chi-phi">Chọn cấu hình</a>
        <a href="/#quy-trinh">Quy trình</a>
        <a href="/bai-viet" class="<?= $nav === 'blog' ? 'is-active' : '' ?>">Kiến thức</a>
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
              <svg width="20" height="20" viewBox="0 0 64 64" fill="none">
                <path d="M22 15H48L43 23H26.5L23.5 27.5H39.5L34.5 35.5H15L22 15Z" fill="#1B2638"/>
                <path d="M42 49H16L21 41H37.5L40.5 36.5H24.5L29.5 28.5H49L42 49Z" fill="#165B40"/>
              </svg>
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
            <li><a href="/#uoc-tinh-chi-phi">Chọn cấu hình tính năng</a></li>
            <li><a href="/#bao-gia">Liên hệ nhận báo giá</a></li>
            <li><a href="/#quy-trinh">Quy trình triển khai</a></li>
            <li><a href="/bai-viet">Bài viết chuyên môn</a></li>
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
          <a href="/sitemap.xml">Sơ đồ trang</a>
          <a href="/robots.txt">Chỉ mục tìm kiếm</a>
          <a href="/admin">Cổng quản trị</a>
        </div>
      </div>
    </div>
  </footer>

  <?php if ($zaloObf !== ''): ?>
    <button type="button" data-sv-zalo="<?= $e($zaloObf) ?>" class="zalo-pill"><?= Helpers::brandIcon('zalo', 22) ?><span>Zalo tư vấn 1–1</span></button>
  <?php endif; ?>

  <script>
    (function () {
      var header = document.getElementById('siteHeader');
      var bar = document.getElementById('svScrollBar');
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

      var ticking = false;
      function onScroll() {
        ticking = false;
        var y = window.scrollY || 0;
        if (header) header.classList.toggle('is-stuck', y > 8);
        if (bar) {
          var h = document.documentElement.scrollHeight - window.innerHeight;
          bar.style.transform = 'scaleX(' + (h > 0 ? Math.min(1, y / h) : 0).toFixed(4) + ')';
        }
      }
      window.addEventListener('scroll', function () {
        if (!ticking) { ticking = true; requestAnimationFrame(onScroll); }
      }, { passive: true });
      onScroll();

      var els = document.querySelectorAll('.reveal');
      if ('IntersectionObserver' in window) {
        var io = new IntersectionObserver(function (entries) {
          entries.forEach(function (en) {
            if (en.isIntersecting) { en.target.classList.add('is-visible'); io.unobserve(en.target); }
          });
        }, { threshold: 0.06, rootMargin: '0px 0px -36px 0px' });
        els.forEach(function (el) {
          var r = el.getBoundingClientRect();
          if (r.top < window.innerHeight && r.bottom > 0) el.classList.add('is-visible');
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

      // Shared Reusable Filter Toolbar Controller ([data-sv-filter])
      function normalizeVi(str) {
        return String(str || '')
          .toLowerCase()
          .normalize('NFD')
          .replace(/[\u0300-\u036f]/g, '')
          .replace(/đ/g, 'd')
          .trim();
      }
      document.querySelectorAll('[data-sv-filter]').forEach(function (bar) {
        var mode = bar.getAttribute('data-sv-filter') || 'client';
        var rail = bar.querySelector('.sv-filter-rail');
        var prevNav = bar.querySelector('.sv-rail-nav.is-prev');
        var nextNav = bar.querySelector('.sv-rail-nav.is-next');
        var activeTab = bar.querySelector('.sv-ftab.is-active');

        function syncRailArrows() {
          if (!rail) return;
          var maxScroll = rail.scrollWidth - rail.clientWidth;
          if (prevNav) prevNav.classList.toggle('is-show', rail.scrollLeft > 4);
          if (nextNav) nextNav.classList.toggle('is-show', maxScroll > 4 && rail.scrollLeft < maxScroll - 4);
        }

        if (rail) {
          if (activeTab && rail.scrollWidth > rail.clientWidth) {
            var targetScroll = activeTab.offsetLeft - (rail.clientWidth - activeTab.clientWidth) / 2;
            rail.scrollLeft = Math.max(0, targetScroll);
          }
          syncRailArrows();
          rail.addEventListener('scroll', syncRailArrows, { passive: true });
          window.addEventListener('resize', syncRailArrows, { passive: true });
          if (prevNav) {
            prevNav.addEventListener('click', function () {
              rail.scrollBy({ left: -Math.max(150, Math.round(rail.clientWidth * 0.65)), behavior: 'smooth' });
            });
          }
          if (nextNav) {
            nextNav.addEventListener('click', function () {
              rail.scrollBy({ left: Math.max(150, Math.round(rail.clientWidth * 0.65)), behavior: 'smooth' });
            });
          }
        }
        if (mode !== 'client') return;

        var targetSel = bar.getAttribute('data-sv-target') || '';
        var emptyId = bar.getAttribute('data-sv-empty') || '';
        var unit = bar.getAttribute('data-sv-unit') || 'mục';
        var cards = targetSel ? Array.prototype.slice.call(document.querySelectorAll(targetSel)) : [];
        var tabs = bar.querySelectorAll('.sv-ftab[data-filter-key]');
        var searchInput = bar.querySelector('[data-sv-search-input]');
        var clearBtn = bar.querySelector('[data-sv-search-clear]');
        var resetBtn = bar.querySelector('[data-sv-reset]');
        var statusText = bar.querySelector('[data-sv-status-text]');
        var emptyEl = emptyId ? document.getElementById(emptyId) : null;
        var currentCat = 'all';

        function applyClientFilter() {
          var rawQ = searchInput ? searchInput.value.trim() : '';
          var normQ = normalizeVi(rawQ);
          var visible = 0;

          cards.forEach(function (card) {
            var cardCat = card.getAttribute('data-category') || '';
            var cardHay = normalizeVi(card.getAttribute('data-search') || card.textContent || '');
            var matchCat = currentCat === 'all' || cardCat === currentCat;
            var matchQ = !normQ || cardHay.indexOf(normQ) !== -1;
            var show = matchCat && matchQ;
            card.classList.toggle('hidden', !show);
            if (show) {
              visible++;
              card.classList.add('is-visible');
            }
          });

          if (clearBtn) clearBtn.classList.toggle('hidden', !rawQ);
          if (resetBtn) resetBtn.classList.toggle('hidden', currentCat === 'all' && !rawQ);
          if (emptyEl) emptyEl.classList.toggle('hidden', visible > 0);
          if (statusText) {
            if (rawQ) {
              statusText.innerHTML = 'Tìm thấy <strong>' + visible + '</strong> ' + unit + ' cho “<strong>' + rawQ.replace(/[<>&"]/g, '') + '</strong>”';
            } else {
              statusText.innerHTML = 'Đang hiển thị <strong>' + visible + '</strong> ' + unit;
            }
          }
        }

        tabs.forEach(function (tab) {
          tab.addEventListener('click', function () {
            currentCat = tab.getAttribute('data-filter-key') || 'all';
            tabs.forEach(function (t) {
              var on = t === tab;
              t.classList.toggle('is-active', on);
              t.setAttribute('aria-selected', on ? 'true' : 'false');
            });
            if (rail && rail.scrollWidth > rail.clientWidth) {
              var left = tab.offsetLeft - (rail.clientWidth - tab.clientWidth) / 2;
              rail.scrollTo({ left: Math.max(0, left), behavior: 'smooth' });
            }
            applyClientFilter();
          });
        });

        if (searchInput) {
          searchInput.addEventListener('input', applyClientFilter);
        }
        if (clearBtn) {
          clearBtn.addEventListener('click', function () {
            if (searchInput) { searchInput.value = ''; searchInput.focus(); }
            applyClientFilter();
          });
        }
        if (resetBtn) {
          resetBtn.addEventListener('click', function () {
            currentCat = 'all';
            if (searchInput) searchInput.value = '';
            tabs.forEach(function (t) {
              var isAll = (t.getAttribute('data-filter-key') === 'all');
              t.classList.toggle('is-active', isAll);
              t.setAttribute('aria-selected', isAll ? 'true' : 'false');
            });
            if (rail) rail.scrollTo({ left: 0, behavior: 'smooth' });
            applyClientFilter();
          });
        }
      });

      // Prevent accidental pinch-zoom & double-tap zoom on mobile (especially iOS Safari)
      document.addEventListener('gesturestart', function (e) { e.preventDefault(); }, { passive: false });
      document.addEventListener('gesturechange', function (e) { e.preventDefault(); }, { passive: false });
      document.addEventListener('touchmove', function (e) {
        if (e.touches && e.touches.length > 1) e.preventDefault();
      }, { passive: false });
    })();
  </script>
</body>
</html>
