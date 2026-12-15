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
$hotlineMask = $hotlineDigits !== '' ? Helpers::maskPhone($hotline) : '';
$hotlineObf = Helpers::obfuscateContact($hotlineDigits);
$zalo = preg_replace('/[^\d]/', '', $settings['zalo'] ?? '') ?? '';
$zaloObf = Helpers::obfuscateContact($zalo);
$telegram = ltrim(trim($settings['telegram'] ?? ''), '@');
$email = trim($settings['email'] ?? '');
$ga4 = trim($settings['ga4_measurement_id'] ?? '');
$gscMeta = trim($settings['gsc_verification_meta'] ?? '');
$seoImg = isset($seoImage) && is_string($seoImage) && $seoImage !== ''
    ? (str_starts_with($seoImage, 'http') ? $seoImage : $baseUrl.$seoImage)
    : $baseUrl.'/assets/demos/demo-ecommerce.png?v=5';
$nav = $activeNav ?? '';
?>
<!DOCTYPE html>
<html lang="vi">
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
  <meta name="theme-color" content="#F7F6F2">

  <link rel="icon" type="image/svg+xml" href="/favicon.svg?v=5">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&amp;display=swap" rel="stylesheet">
  <link rel="stylesheet" href="/assets/site.css?v=8">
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

  <script type="application/ld+json">
    <?= json_encode([
        '@context' => 'https://schema.org',
        '@type' => 'ProfessionalService',
        'name' => $siteName,
        'url' => $baseUrl,
        'description' => $settings['site_description'] ?? '',
        'email' => $email,
        'areaServed' => 'VN',
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>
  </script>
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
        <span>100% bàn giao mã nguồn chính chủ</span>
        <span class="topbar-sep">|</span>
        <span><?= $e($settings['working_hours'] ?? '08:00 – 22:00 (T2 – CN)') ?></span>
        <?php if ($zaloObf !== ''): ?>
          <span class="topbar-sep">|</span>
          <button type="button" data-sv-zalo="<?= $e($zaloObf) ?>" class="mono" style="color:inherit">Zalo tư vấn 1–1 ↗</button>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <header id="siteHeader" class="hdr">
    <div class="wrap hdr-in">
      <a href="/" class="logo" aria-label="<?= $e($siteName) ?> — Trang chủ">
        <span class="logo-mark" aria-hidden="true">
          <svg width="18" height="18" viewBox="0 0 40 40" fill="none">
            <path d="M33 6H15A8 8 0 0 0 15 22H17.5L23 16.5H15A2.5 2.5 0 0 1 15 11.5H27.5Z" fill="currentColor"/>
            <path d="M7 34H25A8 8 0 0 0 25 18H22.5L17 23.5H25A2.5 2.5 0 0 1 25 28.5H12.5Z" fill="#8AD4B2"/>
          </svg>
        </span>
        <span class="logo-text">
          <b><?= $e($siteName) ?></b>
          <i>Web Engineering</i>
        </span>
      </a>

      <nav class="nav" aria-label="Điều hướng chính">
        <a href="/demo" class="<?= $nav === 'demos' ? 'is-active' : '' ?>">Kho mẫu</a>
        <a href="/#sua-web">Sửa &amp; nâng cấp web</a>
        <a href="/#bang-gia">Bảng giá</a>
        <a href="/#uoc-tinh-chi-phi">Dự toán</a>
        <a href="/#quy-trinh">Quy trình</a>
        <a href="/bai-viet" class="<?= $nav === 'blog' ? 'is-active' : '' ?>">Kiến thức</a>
      </nav>

      <div class="hdr-cta">
        <?php if ($hotlineObf !== ''): ?>
          <button type="button" data-sv-tel="<?= $e($hotlineObf) ?>" class="hdr-tel" title="Bấm để xem số Hotline"><?= $e($hotlineMask) ?></button>
        <?php endif; ?>
        <a href="/#bao-gia" class="btn btn-primary btn-sm">Nhận báo giá <span class="arrow">→</span></a>
        <button type="button" id="mobileMenuBtn" class="burger" aria-label="Mở menu" aria-expanded="false" aria-controls="mobileMenu">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 8h16M4 16h16"/></svg>
        </button>
      </div>
    </div>
    <div class="progress" aria-hidden="true"><i id="svScrollBar"></i></div>

    <div id="mobileMenu" class="mnav">
      <div class="wrap">
        <a href="/demo"><span>Kho mẫu website</span><span>→</span></a>
        <a href="/#sua-web"><span>Sửa lỗi &amp; nâng cấp web có sẵn</span><span>→</span></a>
        <a href="/#bang-gia"><span>Bảng giá trọn gói</span><span>→</span></a>
        <a href="/#uoc-tinh-chi-phi"><span>Dự toán chi phí</span><span>→</span></a>
        <a href="/#quy-trinh"><span>Quy trình 4 bước</span><span>→</span></a>
        <a href="/bai-viet"><span>Kiến thức web &amp; SEO</span><span>→</span></a>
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
      <h2 class="ftr-cta">Xây dựng một website chỉn chu để khách hàng <em>tin tưởng</em> ngay lần đầu ghé thăm.</h2>
      <div class="ftr-actions">
        <a href="/#bao-gia" class="btn btn-light">Nhận tư vấn &amp; báo giá <span class="arrow">→</span></a>
        <?php if ($zaloObf !== ''): ?>
          <button type="button" data-sv-zalo="<?= $e($zaloObf) ?>" class="btn btn-outline-light">Trao đổi trực tiếp qua Zalo ↗</button>
        <?php endif; ?>
      </div>

      <div class="ftr-grid">
        <div>
          <a href="/" class="logo">
            <span class="logo-mark" aria-hidden="true">
              <svg width="18" height="18" viewBox="0 0 40 40" fill="none">
                <path d="M33 6H15A8 8 0 0 0 15 22H17.5L23 16.5H15A2.5 2.5 0 0 1 15 11.5H27.5Z" fill="currentColor"/>
                <path d="M7 34H25A8 8 0 0 0 25 18H22.5L17 23.5H25A2.5 2.5 0 0 1 25 28.5H12.5Z" fill="#165B40"/>
              </svg>
            </span>
            <span class="logo-text">
              <b><?= $e($siteName) ?></b>
              <i>Web Engineering</i>
            </span>
          </a>
          <p class="ftr-about"><?= $e($settings['site_description'] ?? '') ?></p>
          <p class="ftr-about">
            <?= $e($settings['address'] ?? 'TP. Hồ Chí Minh, Việt Nam') ?><br>
            Giờ hỗ trợ: <?= $e($settings['working_hours'] ?? '08:00 – 22:00 (Thứ 2 – Chủ Nhật)') ?>
          </p>
        </div>

        <div>
          <h4>Danh mục</h4>
          <ul>
            <li><a href="/demo">Kho mẫu website</a></li>
            <li><a href="/#sua-web">Sửa &amp; nâng cấp web có sẵn</a></li>
            <li><a href="/#bang-gia">Bảng giá trọn gói</a></li>
            <li><a href="/#uoc-tinh-chi-phi">Bảng tính dự toán</a></li>
            <li><a href="/#bao-gia">Đặt thiết kế &amp; báo giá</a></li>
            <li><a href="/#quy-trinh">Quy trình triển khai</a></li>
            <li><a href="/bai-viet">Bài viết chuyên môn</a></li>
          </ul>
        </div>

        <div>
          <h4>Kênh làm việc 1–1</h4>
          <ul>
            <?php if ($hotlineObf !== ''): ?>
              <li class="row"><span>Hotline</span><button type="button" data-sv-tel="<?= $e($hotlineObf) ?>" title="Bấm để xem số"><b><?= $e($hotlineMask) ?></b></button></li>
            <?php endif; ?>
            <?php if ($zaloObf !== ''): ?>
              <li class="row"><span>Zalo kỹ thuật</span><button type="button" data-sv-zalo="<?= $e($zaloObf) ?>"><b>Nhắn Zalo 1–1 ↗</b></button></li>
            <?php endif; ?>
            <?php if ($telegram !== ''): ?>
              <li class="row"><span>Telegram</span><a href="https://t.me/<?= $e($telegram) ?>" target="_blank" rel="noopener noreferrer"><b>@<?= $e($telegram) ?> ↗</b></a></li>
            <?php endif; ?>
            <?php if ($email !== ''): ?>
              <li class="row"><span>Email</span><a href="mailto:<?= $e($email) ?>"><b><?= $e($email) ?></b></a></li>
            <?php endif; ?>
          </ul>
        </div>
      </div>

      <div class="ftr-bot">
        <p>&copy; <?= date('Y') ?> <?= $e($siteName) ?> Studio. Thiết kế &amp; phát triển hệ thống website theo tiêu chuẩn riêng.</p>
        <div>
          <a href="/sitemap.xml">Sitemap XML</a>
          <a href="/robots.txt">Robots.txt</a>
          <a href="/admin">Cổng quản trị</a>
        </div>
      </div>
    </div>
  </footer>

  <?php if ($zaloObf !== ''): ?>
    <button type="button" data-sv-zalo="<?= $e($zaloObf) ?>" class="zalo-pill">Zalo tư vấn 1–1</button>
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
            var bold = tBtn.querySelector('b');
            if (bold) bold.textContent = formatted;
            else tBtn.textContent = formatted;
            tBtn.title = 'Bấm lần nữa để gọi ' + formatted;
          }
        }
      });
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
            var bold = tBtn.querySelector('b');
            if (bold) bold.textContent = formatted;
            else tBtn.textContent = formatted;
            tBtn.title = 'Bấm lần nữa để gọi ' + formatted;
          }
        }
      });
    })();
  </script>
</body>
</html>
