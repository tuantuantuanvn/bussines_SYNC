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
$zaloObf = Helpers::obfuscateContact($zalo);
$telegram = ltrim(trim($settings['telegram'] ?? ''), '@');
$hotline = trim($settings['hotline'] ?? '');
$hotlineDigits = preg_replace('/[^\d+]/', '', $hotline) ?? '';
$hotlineMask = $hotlineDigits !== '' ? Helpers::maskPhone($hotline) : '';
$hotlineObf = Helpers::obfuscateContact($hotlineDigits);
$email = trim($settings['email'] ?? '');
$categories = Helpers::demoCategories();

$assetImg = static function (string $url): string {
    if (str_starts_with($url, '/assets/demos/')) {
        $base = explode('?', $url, 2)[0];
        return $base.'?v=5';
    }
    return $url;
};

// Respect custom hero copy set in Admin, while upgrading legacy boilerplate defaults
$heroTitle = trim((string) ($settings['hero_title'] ?? ''));
$legacyHeroTitles = ['Thiết kế Website Chuyên Nghiệp — Sẵn Sàng Ra Đơn Cho Doanh Nghiệp'];
$customHero = $heroTitle !== '' && ! in_array($heroTitle, $legacyHeroTitles, true);
$heroParts = preg_split('/\s*[—–]\s*/u', $heroTitle, 2) ?: [$heroTitle];

$heroSub = trim((string) ($settings['hero_subtitle'] ?? ''));
if ($heroSub === '' || str_starts_with($heroSub, 'Giao diện hiện đại, tốc độ tải dưới 1,5 giây')) {
    $heroSub = 'Thiết kế riêng theo nhận diện, bàn giao 100% mã nguồn chính chủ. Trải nghiệm bản chạy thử thực tế trước khi nghiệm thu.';
}

$domainBySlug = [
    'aura-commerce-web-ban-hang-thoi-trang' => 'aura-atelier.vn',
    'nexahub-cho-san-pham-so-cong-cu-ai' => 'nexahub.cloud',
    'lumina-dental-landing-page-nha-khoa-spa' => 'luminadental.vn',
    'vesta-arch-website-kien-truc-noi-that' => 'vesta-arch.vn',
    'skyline-realty-website-bat-dong-san' => 'skylinerealty.vn',
    'bookflow-pro-he-thong-dat-lich-quan-ly' => 'app.bookflow.vn',
];
$domainByCategory = [
    'ecommerce' => 'aura-atelier.vn',
    'saas' => 'nexahub.cloud',
    'landing' => 'luminadental.vn',
    'corporate' => 'vesta-arch.vn',
];

$resolveDemoDomain = static function (string $slug, string $liveUrl) use ($domainBySlug): string {
    if (isset($domainBySlug[$slug])) {
        return $domainBySlug[$slug];
    }
    if (str_starts_with($liveUrl, '/live/')) {
        return mb_strimwidth('syncviet.com/live/'.$slug, 0, 30, '…');
    }
    if (preg_match('#^https?://([^/]+)#i', $liveUrl, $m)) {
        return strtolower($m[1]);
    }

    return mb_strimwidth($slug.'.syncviet.com', 0, 28, '…');
};

$fallbackStage = [
    ['tab' => 'Bán hàng', 'short_title' => 'Aura Commerce', 'cat_label' => 'Web Bán Hàng', 'price' => '10.900.000 ₫', 'domain' => 'aura-atelier.vn', 'img' => '/assets/demos/demo-ecommerce.png?v=5', 'auto_live' => false, 'live_url' => '', 'title' => 'Aura Commerce — Thời trang & Bán lẻ', 'meta' => '10.900.000 ₫ · Bàn giao 7 – 10 ngày', 'badge' => '99/100 Mobile', 'slug' => 'aura-commerce-web-ban-hang-thoi-trang'],
    ['tab' => 'Hệ thống / SaaS', 'short_title' => 'NexaHub AI', 'cat_label' => 'Hệ Thống / SaaS', 'price' => 'Từ 18.000.000 ₫', 'domain' => 'nexahub.cloud', 'img' => '/assets/demos/demo-saas.png?v=5', 'auto_live' => false, 'live_url' => '', 'title' => 'NexaHub — Nền tảng Sản phẩm số & AI', 'meta' => 'Từ 18.000.000 ₫ · Bàn giao 14 – 21 ngày', 'badge' => 'Laravel / API', 'slug' => 'nexahub-cho-san-pham-so-cong-cu-ai'],
    ['tab' => 'Landing Page', 'short_title' => 'Lumina Dental', 'cat_label' => 'Landing Page', 'price' => '3.500.000 ₫', 'domain' => 'luminadental.vn', 'img' => '/assets/demos/demo-landing.png?v=5', 'auto_live' => false, 'live_url' => '', 'title' => 'Lumina Dental — Nha khoa & Phòng khám', 'meta' => '3.500.000 ₫ · Bàn giao 2 – 3 ngày', 'badge' => 'Chuyển đổi Ads', 'slug' => 'lumina-dental-landing-page-nha-khoa-spa'],
    ['tab' => 'Doanh nghiệp', 'short_title' => 'Vesta Arch', 'cat_label' => 'Web Doanh Nghiệp', 'price' => '6.900.000 ₫', 'domain' => 'vesta-arch.vn', 'img' => '/assets/demos/demo-corporate.png?v=5', 'auto_live' => false, 'live_url' => '', 'title' => 'Vesta Arch — Kiến trúc & Nội thất', 'meta' => '6.900.000 ₫ · Bàn giao 5 – 7 ngày', 'badge' => 'Chuẩn SEO Schema', 'slug' => 'vesta-arch-website-kien-truc-noi-that'],
];

$stageItems = [];
if ($demos !== []) {
    $tabLabels = ['ecommerce' => 'Bán hàng', 'saas' => 'Hệ thống / SaaS', 'landing' => 'Landing Page', 'corporate' => 'Doanh nghiệp'];
    $badges = ['ecommerce' => 'VietQR · Mobile', 'saas' => 'Laravel · Multi-role', 'landing' => 'Tối ưu chạy Ads', 'corporate' => 'Chuẩn SEO Google'];
    $usedTabs = [];
    foreach (array_slice($demos, 0, 4) as $idx => $d) {
        $cat = (string) ($d['category'] ?? 'corporate');
        $slug = (string) $d['slug'];
        $media = Helpers::demoMedia($d);
        $baseTab = $tabLabels[$cat] ?? Helpers::demoCategoryLabel($cat);
        if (isset($usedTabs[$baseTab])) {
            $shortTitle = trim((string) (preg_split('/\s*[—–|-]\s*/u', (string) $d['title'], 2)[0] ?? $d['title']));
            $tabName = $shortTitle !== '' ? mb_strimwidth($shortTitle, 0, 18, '…') : $baseTab.' #'.($idx + 1);
        } else {
            $tabName = $baseTab;
        }
        $usedTabs[$tabName] = true;
        $metaParts = array_filter([(string) ($d['price_label'] ?: ''), (string) ($d['delivery_time'] ? 'Bàn giao '.$d['delivery_time'] : '')]);
        $shortTitle = trim((string) (preg_split('/\s*[—–|-]\s*/u', (string) $d['title'], 2)[0] ?? $d['title']));
        $stageItems[] = [
            'tab' => $tabName,
            'short_title' => $shortTitle !== '' ? mb_strimwidth($shortTitle, 0, 28, '…') : (string) $d['title'],
            'cat_label' => Helpers::demoCategoryLabel($cat),
            'price' => (string) ($d['price_label'] ?: 'Liên hệ'),
            'domain' => $resolveDemoDomain($slug, $media['live_url']),
            'img' => $media['img'],
            'auto_live' => $media['auto_live'],
            'live_url' => $media['live_url'],
            'title' => (string) $d['title'],
            'meta' => $metaParts !== [] ? implode(' · ', $metaParts) : 'Báo giá theo hạng mục',
            'badge' => $badges[$cat] ?? 'Responsive',
            'slug' => $slug,
        ];
    }
}
if ($stageItems === []) {
    $stageItems = $fallbackStage;
}

$steps = [
    ['out' => 'Báo giá cố định', 'title' => 'Chốt mẫu & yêu cầu', 'desc' => 'Chọn mẫu hoặc gửi ý tưởng, thống nhất rõ tính năng và chi phí trọn gói.'],
    ['out' => 'Link chạy thử', 'title' => 'Thiết kế & lập trình', 'desc' => 'Hoàn thiện giao diện PC/Mobile và gửi link chạy thật để bạn trực tiếp kiểm tra.'],
    ['out' => 'SSL · Chuẩn SEO', 'title' => 'Cấu hình tên miền', 'desc' => 'Đấu nối tên miền chính chủ, chứng chỉ HTTPS, tốc độ tải và Google SEO.'],
    ['out' => '100% mã nguồn', 'title' => 'Bàn giao & bảo hành', 'desc' => 'Hướng dẫn quản trị 1–1, giao toàn bộ tài khoản gốc và bảo hành 12 tháng.'],
];
?>

<!-- 1. COMPACT BALANCED HERO (CALIBRATED FOR 100% LAPTOP VIEWPORT) -->
<section id="heroSection" class="hero-clean">
  <div class="wrap hero-clean-grid">
    <div class="hero-clean-copy">
      <p class="hero-kicker">Thiết kế mới &middot; Sửa lỗi &amp; nâng cấp web có sẵn</p>

      <h1 class="hero-clean-title">
        <?php if ($customHero): ?>
          <?= $e($heroTitle) ?>
        <?php else: ?>
          Thiết kế website chuẩn SEO, tải nhanh &amp; bàn giao trọn gói.
        <?php endif; ?>
      </h1>

      <p class="hero-clean-desc"><?= $e($heroSub) ?></p>

      <div class="hero-actions">
        <a href="#kho-demo" class="btn btn-primary">Xem kho mẫu (<?= (int) $totalDemos ?>) <span class="arrow">→</span></a>
        <a href="#bang-gia" class="btn btn-ghost">Bảng giá trọn gói</a>
      </div>

      <p class="hero-clean-meta">100% mã nguồn chính chủ &nbsp;&middot;&nbsp; Thanh toán 2 đợt 50/50 &nbsp;&middot;&nbsp; Bảo hành 12 tháng</p>
    </div>

    <div class="hero-showcase">
      <div class="showcase-frame">
        <div class="showcase-screen" onclick="handleHeroStageAction()" title="Bấm để xem rộng">
          <img id="heroStageImg" src="<?= $e($stageItems[0]['img']) ?>" alt="<?= $e($stageItems[0]['title']) ?>" loading="eager" class="<?= ! empty($stageItems[0]['auto_live']) ? 'is-hidden' : '' ?>">
          <div id="heroStageLive" class="sv-live-shot <?= ! empty($stageItems[0]['auto_live']) ? '' : 'is-hidden' ?>" data-live-src="<?= $e(! empty($stageItems[0]['auto_live']) ? (string) $stageItems[0]['live_url'] : '') ?>" data-eager="1" aria-hidden="true">
            <iframe title="Xem trước giao diện" tabindex="-1" scrolling="no" sandbox="allow-scripts allow-same-origin"></iframe>
          </div>
        </div>

        <div class="showcase-bar">
          <div class="showcase-caption">
            <a id="heroStageLink" href="/demo/<?= $e($stageItems[0]['slug']) ?>">
              <b id="heroStageTitle"><?= $e($stageItems[0]['short_title'] ?? $stageItems[0]['title']) ?></b>
            </a>
            <span id="heroStageMeta"><?= $e(($stageItems[0]['cat_label'] ?? $stageItems[0]['tab']).' · '.($stageItems[0]['price'] ?? '')) ?></span>
          </div>

          <div class="showcase-controls">
            <div class="showcase-nums" role="tablist" aria-label="Chuyển mẫu xem trước">
              <?php foreach ($stageItems as $idx => $item): ?>
                <button type="button" role="tab" data-stage-idx="<?= $idx ?>" class="showcase-num hero-stage-tab tnum <?= $idx === 0 ? 'is-active' : '' ?>" title="<?= $e($item['title']) ?>">
                  <?= sprintf('%02d', $idx + 1) ?>
                </button>
              <?php endforeach; ?>
            </div>
            <a id="heroStageLiveBtn" href="<?= $e(! empty($stageItems[0]['live_url']) ? '/preview/'.$stageItems[0]['slug'] : '/demo/'.$stageItems[0]['slug']) ?>" <?= ! empty($stageItems[0]['live_url']) ? 'target="_blank" rel="noopener noreferrer"' : '' ?> class="showcase-open">
              <?= ! empty($stageItems[0]['live_url']) ? 'Chạy thử ↗' : 'Xem mẫu →' ?>
            </a>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- EXISTING TEMPLATE / SYSTEM FIX & UPGRADE BANNER -->
<section id="sua-web" class="fix-band">
  <div class="wrap fix-in">
    <div class="fix-copy">
      <span class="fix-tag">Hỗ trợ dự án &amp; mã nguồn có sẵn</span>
      <h2>Đã có sẵn template hoặc website? Nhận fix lỗi, sửa giao diện &amp; nâng cấp tính năng.</h2>
      <div class="fix-pills">
        <span>Fix lỗi code · database · thanh toán · deploy</span>
        <span>Chỉnh sửa &amp; làm đẹp lại giao diện (UI/UX)</span>
        <span>Ghép API · tối ưu tốc độ mọi nền tảng</span>
      </div>
    </div>
    <div class="fix-cta">
      <button type="button" onclick="selectFixWebService()" class="btn btn-light">Gửi web cần sửa <span class="arrow">→</span></button>
      <?php if ($zaloObf !== ''): ?>
        <button type="button" data-sv-zalo="<?= $e($zaloObf) ?>" class="btn btn-outline-light">Nhắn Zalo ↗</button>
      <?php endif; ?>
    </div>
  </div>
</section>

<!-- ==================== TIER 1: CORE CONVERSION SECTIONS ==================== -->

<!-- 1. STUDIO PORTFOLIO / KHO MẪU THỰC TẾ -->
<section id="kho-demo" class="sec sec-alt">
  <div class="wrap">
    <div class="sec-head reveal">
      <div>
        <span class="eyebrow">01 — Kho mẫu thực tế</span>
        <h2 class="h2">Bấm trải nghiệm trực tiếp <em>giao diện mẫu.</em></h2>
      </div>
      <p class="lead">Tùy biến 100% màu sắc, bố cục và tính năng theo thương hiệu riêng của bạn.</p>
    </div>

    <div class="filter-bar reveal">
      <div class="chips" id="demoFilterBar">
        <button type="button" data-filter="all" class="chip demo-filter-btn is-active">Tất cả (<?= count($demos) ?>)</button>
        <?php foreach ($categories as $code => $label): ?>
          <button type="button" data-filter="<?= $e($code) ?>" class="chip demo-filter-btn"><?= $e($label) ?></button>
        <?php endforeach; ?>
      </div>
      <a href="/demo" class="link">Mở toàn bộ kho mẫu (<?= (int) $totalDemos ?>) <span class="arrow">→</span></a>
    </div>

    <div class="demo-grid" id="demoCardsGrid">
      <?php foreach ($demos as $demo): ?>
        <?php
          $media = Helpers::demoMedia($demo);
          $thumb = $media['img'];
          $liveUrl = $media['live_url'];
          $catCode = (string) ($demo['category'] ?? 'corporate');
          $slug = (string) $demo['slug'];
          $cardDomain = $resolveDemoDomain($slug, $liveUrl);
        ?>
        <article data-category="<?= $e($catCode) ?>" class="demo demo-card reveal">
          <div class="demo-chrome">
            <span class="demo-chrome-dots" aria-hidden="true"><i></i><i></i><i></i></span>
            <span><?= $e($cardDomain) ?></span>
          </div>

          <a href="/demo/<?= $e($slug) ?>" class="demo-thumb">
            <?php if ($media['auto_live']): ?>
              <?= Helpers::renderLiveShot($liveUrl) ?>
            <?php else: ?>
              <img src="<?= $e($thumb) ?>" alt="<?= $e((string) $demo['title']) ?>" loading="lazy">
            <?php endif; ?>
          </a>

          <div class="demo-body">
            <div class="demo-meta">
              <span class="demo-cat"><?= $e(Helpers::demoCategoryLabel($catCode)) ?></span>
              <?php if (! empty($demo['delivery_time'])): ?>
                <span class="mono"><?= $e((string) $demo['delivery_time']) ?></span>
              <?php endif; ?>
            </div>

            <a href="/demo/<?= $e($slug) ?>" class="demo-title"><?= $e((string) $demo['title']) ?></a>
            <p class="demo-sum"><?= $e((string) ($demo['tagline'] ?: $demo['summary'])) ?></p>

            <div class="demo-foot">
              <div class="demo-foot-in">
                <b class="demo-price tnum"><?= $e((string) ($demo['price_label'] ?: 'Liên hệ')) ?></b>
                <div class="demo-actions">
                  <button type="button" onclick="selectQuoteDemo('<?= $e(addslashes((string) $demo['title'])) ?>', '<?= $e($slug) ?>')">Đặt mẫu này</button>
                  <?php if ($liveUrl !== ''): ?>
                    <a href="/preview/<?= $e($slug) ?>" target="_blank" rel="noopener noreferrer" class="primary-act">Chạy thử ↗</a>
                  <?php else: ?>
                    <a href="/demo/<?= $e($slug) ?>" class="primary-act">Chi tiết →</a>
                  <?php endif; ?>
                </div>
              </div>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- 2. TRANSPARENT PACKAGES / BẢNG GIÁ NIÊM YẾT -->
<section id="bang-gia" class="sec">
  <div class="wrap">
    <div class="sec-head reveal">
      <div>
        <span class="eyebrow">02 — Bảng giá trọn gói</span>
        <h2 class="h2">Chi phí rõ ràng, <em>không phí duy trì</em> hàng tháng.</h2>
      </div>
      <p class="lead">Thanh toán một lần, sở hữu vĩnh viễn mã nguồn kèm bảo hành 12 tháng.</p>
    </div>

    <div class="pkgs">
      <?php foreach ($packages as $pkg): ?>
        <?php
          $isPopular = ! empty($pkg['is_popular']);
          $features = array_slice(Helpers::decodeStringList((string) ($pkg['features_json'] ?? '')), 0, 5);
          $badgeText = $isPopular ? 'Phổ biến nhất' : trim((string) ($pkg['badge'] ?? ''));
        ?>
        <div class="pkg reveal <?= $isPopular ? 'is-pop' : '' ?>">
          <div class="pkg-tag">
            <?php if ($badgeText !== ''): ?><span><?= $e($badgeText) ?></span><?php endif; ?>
          </div>
          <h3><?= $e((string) $pkg['name']) ?></h3>
          <p class="pkg-price tnum"><?= $e((string) $pkg['price_display']) ?></p>
          <?php if (! empty($pkg['billing_note'])): ?>
            <p class="pkg-note"><?= $e((string) $pkg['billing_note']) ?></p>
          <?php endif; ?>
          <p class="pkg-desc"><?= $e((string) $pkg['description']) ?></p>
          <ul>
            <?php foreach ($features as $feat): ?>
              <li><?= $e($feat) ?></li>
            <?php endforeach; ?>
          </ul>
          <button type="button" onclick="selectQuotePackage('<?= $e(addslashes((string) $pkg['name'])) ?>')" class="btn btn-block <?= $isPopular ? 'btn-light' : 'btn-primary' ?>">Chọn gói này <span class="arrow">→</span></button>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- 3. INTERACTIVE COST & 50/50 MILESTONE PROPOSAL BUILDER -->
<section id="uoc-tinh-chi-phi" class="sec sec-ink">
  <div class="wrap">
    <div class="sec-head reveal">
      <div>
        <span class="eyebrow">03 — Tự tính dự toán</span>
        <h2 class="h2">Ước tính nhanh chi phí &amp; <em>lộ trình 50/50.</em></h2>
      </div>
      <p class="lead">Tích chọn quy mô và tiện ích cần dùng để xem ngay tổng chi phí dự kiến.</p>
    </div>

    <div class="calc reveal">
      <div>
        <div class="calc-block">
          <p class="calc-label">Bước 01 — Chọn loại hình website</p>
          <div class="calc-types" id="calcTypeGroup">
            <button type="button" data-type="Landing Page Chạy Ads" data-price="2900000" data-days="3" data-budget="2.5 - 5 triệu" class="calc-type">
              <div class="calc-type-top">
                <span class="calc-type-name">Landing Page</span>
                <span class="calc-type-price">2.900.000 ₫</span>
              </div>
              <small>Chuyên chạy quảng cáo chuyển đổi · ~3 ngày</small>
            </button>

            <button type="button" data-type="Website Doanh Nghiệp" data-price="6900000" data-days="6" data-budget="5 - 10 triệu" class="calc-type is-selected">
              <div class="calc-type-top">
                <span class="calc-type-name">Web Doanh Nghiệp</span>
                <span class="calc-type-price">6.900.000 ₫</span>
              </div>
              <small>Hồ sơ năng lực, dịch vụ, dự án, Blog SEO · ~6 ngày</small>
            </button>

            <button type="button" data-type="Website Bán Hàng Pro" data-price="10900000" data-days="9" data-budget="10 - 18 triệu" class="calc-type">
              <div class="calc-type-top">
                <span class="calc-type-name">Web Bán Hàng Pro</span>
                <span class="calc-type-price">10.900.000 ₫</span>
              </div>
              <small>Danh mục, biến thể, giỏ hàng, quản lý đơn · ~9 ngày</small>
            </button>

            <button type="button" data-type="Hệ thống Web / SaaS Tùy biến" data-price="18000000" data-days="18" data-budget="Trên 18 triệu" class="calc-type">
              <div class="calc-type-top">
                <span class="calc-type-name">Hệ Thống Tùy Biến</span>
                <span class="calc-type-price">Từ 18.000.000 ₫</span>
              </div>
              <small>Đặt lịch, SaaS, sàn sản phẩm số, CRM · ~18 ngày</small>
            </button>
          </div>
        </div>

        <div class="calc-block">
          <p class="calc-label">Bước 02 — Tiện ích tích hợp thêm</p>
          <div class="addon-list" id="calcAddonGroup">
            <label class="calc-addon">
              <span class="calc-addon-left">
                <input type="checkbox" checked data-addon="Thông báo đơn tự động về Telegram & Zalo" data-price="0" data-days="0" class="calc-addon-cb">
                <span class="check-ui" aria-hidden="true"></span>
                <span>Thông báo khách hàng &amp; đơn hàng mới về Telegram / Zalo</span>
              </span>
              <em>Tặng kèm</em>
            </label>

            <label class="calc-addon">
              <span class="calc-addon-left">
                <input type="checkbox" data-addon="Cổng thanh toán VietQR tự động" data-price="1500000" data-days="1" class="calc-addon-cb">
                <span class="check-ui" aria-hidden="true"></span>
                <span>Tích hợp quét mã chuyển khoản VietQR xác nhận tự động</span>
              </span>
              <em>+1.500.000 ₫</em>
            </label>

            <label class="calc-addon">
              <span class="calc-addon-left">
                <input type="checkbox" data-addon="Đa ngôn ngữ Việt – Anh" data-price="2500000" data-days="2" class="calc-addon-cb">
                <span class="check-ui" aria-hidden="true"></span>
                <span>Phiên bản song ngữ Việt – Anh (phục vụ đối tác quốc tế)</span>
              </span>
              <em>+2.500.000 ₫</em>
            </label>

            <label class="calc-addon">
              <span class="calc-addon-left">
                <input type="checkbox" data-addon="Gói nhập liệu 20 sản phẩm/bài chuẩn SEO" data-price="1800000" data-days="2" class="calc-addon-cb">
                <span class="check-ui" aria-hidden="true"></span>
                <span>Biên tập &amp; đăng sẵn 20 sản phẩm / bài viết chuẩn SEO ban đầu</span>
              </span>
              <em>+1.800.000 ₫</em>
            </label>

            <label class="calc-addon">
              <span class="calc-addon-left">
                <input type="checkbox" data-addon="Thiết kế bộ Banner & Ảnh nhận diện riêng" data-price="1500000" data-days="1" class="calc-addon-cb">
                <span class="check-ui" aria-hidden="true"></span>
                <span>Thiết kế bộ Banner chủ đạo &amp; đồng bộ màu sắc thương hiệu</span>
              </span>
              <em>+1.500.000 ₫</em>
            </label>
          </div>
        </div>
      </div>

      <!-- Official Proposal Estimate Card -->
      <div class="calc-sum">
        <div class="proposal-head">
          <span>Phiếu dự toán sơ bộ</span>
          <span class="proposal-badge">Trọn gói 1 lần</span>
        </div>

        <p class="calc-total-label">Tổng chi phí ước tính</p>
        <p id="calcTotalDisplay" class="calc-total tnum">6.900.000 ₫</p>
        <p class="calc-days">Tiến độ hoàn thiện: <b id="calcDaysDisplay">~6 ngày làm việc</b></p>

        <div class="milestones">
          <div class="milestone">
            <span>Đợt 1 (50% khi chốt)</span>
            <b id="calcHalf1" class="tnum">3.450.000 ₫</b>
          </div>
          <div class="milestone">
            <span>Đợt 2 (50% nghiệm thu)</span>
            <b id="calcHalf2" class="tnum">3.450.000 ₫</b>
          </div>
        </div>

        <ul id="calcSummaryList" class="sum-list">
          <li><span>Website Doanh Nghiệp</span><span>6.900.000 ₫</span></li>
          <li class="is-free"><span>Thông báo Telegram &amp; Zalo</span><span>Miễn phí</span></li>
        </ul>

        <p class="calc-note">Bao gồm giao diện PC + Mobile, quản trị tiếng Việt, SSL, Cloudflare và bảo hành 12 tháng.</p>

        <button type="button" id="applyCalcQuoteBtn" class="btn btn-primary btn-block">Gửi cấu hình này nhận báo giá <span class="arrow">→</span></button>
      </div>
    </div>
  </div>
</section>

<!-- 4. CONSULTATION DESK / ĐẶT THIẾT KẾ & SỬA WEB -->
<section id="bao-gia" class="sec">
  <div class="wrap">
    <div class="contact">
      <div class="reveal">
        <span class="eyebrow">04 — Liên hệ triển khai</span>
        <h2 class="h2">Đặt làm web mới hoặc <em>gửi web cần sửa.</em></h2>
        <p class="lead">Kỹ sư SyncViet phản hồi trực tiếp trong 15 phút với phương án và báo giá cụ thể.</p>

        <ul class="ctl">
          <?php if ($hotlineObf !== ''): ?>
            <li><span>Hotline trực tiếp</span><button type="button" data-sv-tel="<?= $e($hotlineObf) ?>" style="font-weight:600;color:var(--accent)"><?= $e($hotlineMask) ?> (Bấm xem số)</button></li>
          <?php endif; ?>
          <?php if ($zaloObf !== ''): ?>
            <li><span>Zalo kỹ thuật 1–1</span><button type="button" data-sv-zalo="<?= $e($zaloObf) ?>" style="font-weight:600;color:var(--accent)">Nhắn Zalo trực tiếp ↗</button></li>
          <?php endif; ?>
          <?php if ($telegram !== ''): ?>
            <li><span>Telegram</span><a href="https://t.me/<?= $e($telegram) ?>" target="_blank" rel="noopener noreferrer">@<?= $e($telegram) ?> ↗</a></li>
          <?php endif; ?>
          <?php if ($email !== ''): ?>
            <li><span>Email</span><a href="mailto:<?= $e($email) ?>"><?= $e($email) ?></a></li>
          <?php endif; ?>
        </ul>

        <div class="faq">
          <h3>Câu hỏi nhanh</h3>
          <details open>
            <summary>Tôi có sẵn source / template muốn sửa lỗi hoặc chỉnh lại giao diện?</summary>
            <p>SyncViet nhận sửa lỗi, làm mới UI/UX, tối ưu tốc độ và thêm tính năng cho cả source có sẵn (PHP, Laravel, React/Next, Astro, WordPress, HTML...).</p>
          </details>
          <details>
            <summary>Sau bàn giao tôi tự sửa nội dung, giá bán được không?</summary>
            <p>Có sẵn trang quản trị tiếng Việt trực quan để bạn tự đăng sản phẩm, đổi ảnh, sửa giá dễ dàng kèm hướng dẫn 1–1.</p>
          </details>
          <details>
            <summary>Có tốn phí thuê bao hàng tháng cho SyncViet không?</summary>
            <p>Không. Chi phí làm web là trọn gói 1 lần, bàn giao 100% mã nguồn chính chủ.</p>
          </details>
        </div>
      </div>

      <div class="formcard reveal">
        <h3>Gửi yêu cầu báo giá nhanh</h3>
        <p>Làm việc trực tiếp 1–1 cùng kỹ sư phụ trách dự án.</p>

        <form method="POST" action="/lien-he" class="form">
          <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
          <input type="hidden" name="return_to" value="/#bao-gia">
          <input type="hidden" name="demo_slug" id="quoteDemoSlug" value="<?= $e($preselectedDemo) ?>">
          <div class="hidden" aria-hidden="true"><input type="text" name="website_hp" tabindex="-1" autocomplete="off"></div>

          <div class="field-row">
            <div class="field">
              <label for="full_name">Họ và tên <em>*</em></label>
              <input id="full_name" name="full_name" type="text" required maxlength="140" placeholder="Nguyễn Minh Anh" class="input">
            </div>
            <div class="field">
              <label for="phone">Số điện thoại / Zalo <em>*</em></label>
              <input id="phone" name="phone" type="tel" required maxlength="60" placeholder="0912 345 678" class="input">
            </div>
          </div>

          <div class="field-row">
            <div class="field">
              <label for="service_interest">Hạng mục cần làm</label>
              <input id="service_interest" name="service_interest" type="text" maxlength="180" value="<?= $e($preselectedPackage !== '' ? $preselectedPackage : $preselectedDemo) ?>" placeholder="VD: Làm theo mẫu / Sửa web có sẵn" class="input">
            </div>
            <div class="field">
              <label for="budget">Ngân sách dự kiến</label>
              <select id="budget" name="budget" class="input">
                <option value="">Chọn khoảng ngân sách</option>
                <option value="Theo hạng mục (Fix lỗi / Sửa web có sẵn)">Theo hạng mục (Fix lỗi / Sửa web có sẵn)</option>
                <option value="2.5 - 5 triệu">2,5 – 5 triệu (Landing Page)</option>
                <option value="5 - 10 triệu">5 – 10 triệu (Web Doanh Nghiệp)</option>
                <option value="10 - 18 triệu">10 – 18 triệu (Web Bán Hàng Pro)</option>
                <option value="Trên 18 triệu">Trên 18 triệu (Hệ thống tùy biến)</option>
              </select>
            </div>
          </div>

          <div class="field">
            <label for="message">Ghi chú ngắn (hoặc dán link web cần sửa)</label>
            <textarea id="message" name="message" rows="3" maxlength="2000" placeholder="Ngành nghề, mẫu bạn thích, hoặc link website / lỗi đang cần xử lý..." class="input"></textarea>
          </div>

          <button type="submit" class="btn btn-primary btn-block">Gửi yêu cầu ngay <span class="arrow">→</span></button>
        </form>
      </div>
    </div>
  </div>
</section>

<!-- ==================== TIER 2: COMPACT PROCESS, TECH PROOF & BLOG ==================== -->

<!-- 5. COMPACT 4-STEP PROCESS -->
<section id="quy-trinh" class="sec sec-alt">
  <div class="wrap">
    <div class="sec-head reveal">
      <div>
        <span class="eyebrow">05 — Quy trình làm việc</span>
        <h2 class="h2">Bốn bước gọn gàng, <em>nghiệm thu mới tất toán.</em></h2>
      </div>
      <p class="lead">Làm việc trực tiếp 1–1 với kỹ sư triển khai, không qua trung gian.</p>
    </div>

    <div class="steps">
      <?php foreach ($steps as $i => $st): ?>
        <div class="step reveal">
          <div class="step-top">
            <span class="step-n">Bước <?= sprintf('%02d', $i + 1) ?></span>
            <span class="step-out"><?= $e($st['out']) ?></span>
          </div>
          <h3><?= $e($st['title']) ?></h3>
          <p><?= $e($st['desc']) ?></p>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- 6. VISUAL TECHNICAL STANDARDS (TRIMMED & CRISP) -->
<section id="nang-luc" class="sec">
  <div class="wrap">
    <div class="sec-head reveal">
      <div>
        <span class="eyebrow">06 — Chất lượng kỹ thuật</span>
        <h2 class="h2">Bốn tiêu chuẩn bàn giao <em>mặc định.</em></h2>
      </div>
      <p class="lead">Tối ưu sẵn tốc độ, chuẩn Google và thông báo khách hàng tự động.</p>
    </div>

    <div class="specimens">
      <article class="specimen specimen-dark reveal">
        <div>
          <div class="specimen-top">
            <span>01 · CORE WEB VITALS</span>
            <span class="specimen-tag">99/100 Mobile</span>
          </div>
          <h3>Tải dưới 1 giây trên 4G di động</h3>
          <p>Mã nguồn gọn sạch, nén ảnh WebP tự động, không nhồi plugin thừa.</p>
        </div>
        <div class="ui-box">
          <div class="vitals-row">
            <div class="vital-cell"><b>99</b><span>Hiệu năng</span></div>
            <div class="vital-cell"><b>100</b><span>Chuẩn SEO</span></div>
            <div class="vital-cell"><b>100</b><span>Thực hành</span></div>
            <div class="vital-cell"><b>0.4s</b><span>Phản hồi</span></div>
          </div>
          <div class="bar-compare">
            <div class="bar-row">
              <div><span>Kiến trúc SyncViet</span><span class="mono" style="color:#8AD4B2">0,42 giây</span></div>
              <div class="bar-track"><div class="bar-fill-fast"></div></div>
            </div>
            <div class="bar-row">
              <div><span style="color:#A3A297">Theme kéo thả đại trà</span><span class="mono" style="color:#A3A297">4,10 giây</span></div>
              <div class="bar-track"><div class="bar-fill-slow"></div></div>
            </div>
          </div>
        </div>
      </article>

      <article class="specimen reveal">
        <div>
          <div class="specimen-top">
            <span>02 · GOOGLE SEO SCHEMA</span>
            <span class="specimen-tag">JSON-LD</span>
          </div>
          <h3>Chuẩn cấu trúc tìm kiếm Google từ gốc</h3>
          <p>Tự động xuất Sitemap XML, thẻ Meta và ảnh chia sẻ Zalo / Facebook.</p>
        </div>
        <div class="ui-box">
          <p class="serp-url">https://thuonghieucuaban.vn › san-pham</p>
          <p class="serp-title">Thương Hiệu Chính Hãng — Bảng Giá &amp; Đặt Lịch Nhanh</p>
          <div class="serp-pills">
            <span>sitemap.xml tự động</span>
            <span>Schema JSON-LD</span>
            <span>Open Graph Zalo/FB</span>
            <span>GA4</span>
          </div>
        </div>
      </article>

      <article class="specimen reveal">
        <div>
          <div class="specimen-top">
            <span>03 · REALTIME WEBHOOK</span>
            <span class="specimen-tag">Tích hợp sẵn</span>
          </div>
          <h3>Báo đơn &amp; khách mới về điện thoại trong 1 giây</h3>
          <p>Đổ thông báo trực tiếp về Telegram / CRM ngay khi khách bấm gửi form.</p>
        </div>
        <div class="ui-box">
          <div class="lead-head">
            <b>Khách hàng vừa đăng ký tư vấn</b>
            <span>0.6s</span>
          </div>
          <dl class="lead-grid">
            <dt>Khách hàng</dt><dd>Trần Quốc Bảo · <span class="mono">0908 ··· 868</span></dd>
            <dt>Trạng thái</dt><dd style="color:#165B40">Đã báo Telegram tức thì</dd>
          </dl>
        </div>
      </article>

      <article class="specimen reveal">
        <div>
          <div class="specimen-top">
            <span>04 · ADMIN CMS TIẾNG VIỆT</span>
            <span class="specimen-tag">Dễ dùng 100%</span>
          </div>
          <h3>Quản trị trực quan trên cả PC &amp; điện thoại</h3>
          <p>Tự đăng sản phẩm, đổi banner, cập nhật giá và viết bài chỉ trong 2 phút.</p>
        </div>
        <div class="ui-box">
          <div class="cms-list">
            <div class="cms-row"><b>Quản lý Sản phẩm, Dự án &amp; Bảng giá</b><span class="cms-state">Trực quan</span></div>
            <div class="cms-row"><b>Tự động nén ảnh sang chuẩn WebP</b><span class="cms-state">Đã bật</span></div>
            <div class="cms-row"><b>Danh sách Khách hàng &amp; Đơn hàng</b><span class="cms-state">Realtime</span></div>
          </div>
        </div>
      </article>
    </div>
  </div>
</section>

<!-- 7. TECHNICAL & SEO ARTICLES (SECONDARY REFERENCE CONTENT AT BOTTOM) -->
<?php if ($posts !== []): ?>
<section class="sec sec-alt">
  <div class="wrap">
    <div class="sec-head reveal">
      <div>
        <span class="eyebrow">07 — Kiến thức tham khảo</span>
        <h2 class="h2">Kinh nghiệm làm web &amp; <em>tối ưu chuyển đổi.</em></h2>
      </div>
      <p class="lead"><a href="/bai-viet" class="link">Xem tất cả bài viết chuyên môn <span class="arrow">→</span></a></p>
    </div>

    <div class="posts">
      <?php foreach ($posts as $post): ?>
        <article class="post reveal">
          <?php if (! empty($post['cover_url'])): ?>
            <a href="/bai-viet/<?= $e((string) $post['slug']) ?>" class="post-thumb">
              <img src="<?= $e($assetImg((string) $post['cover_url'])) ?>" alt="<?= $e((string) $post['title']) ?>" loading="lazy">
            </a>
          <?php endif; ?>
          <div class="post-body">
            <p class="post-meta"><b><?= $e((string) $post['category']) ?></b> · <?= $e(Helpers::formatDate((string) ($post['published_at'] ?: $post['created_at']))) ?></p>
            <a href="/bai-viet/<?= $e((string) $post['slug']) ?>" class="post-title"><?= $e((string) $post['title']) ?></a>
            <p class="post-sum"><?= $e((string) $post['excerpt']) ?></p>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- Lightbox -->
<div id="homeLightbox" class="lb hidden" onclick="this.classList.add('hidden')">
  <div class="lb-bar" onclick="event.stopPropagation()">
    <p id="homeLightboxTitle"></p>
    <button type="button" onclick="document.getElementById('homeLightbox').classList.add('hidden')">Đóng ✕</button>
  </div>
  <img id="homeLightboxImg" src="" alt="Xem trước giao diện" onclick="event.stopPropagation()">
</div>

<script>
  // 1. Hero studio browser canvas switcher
  const stageData = <?= json_encode($stageItems, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
  let currentStageIdx = 0;
  const stageImg = document.getElementById('heroStageImg');
  const stageLive = document.getElementById('heroStageLive');
  const stageZoomLabel = document.getElementById('heroZoomLabel');
  const stageDomain = document.getElementById('heroStageDomain');
  const stageBadge = document.getElementById('heroStageBadge');
  const stageTitle = document.getElementById('heroStageTitle');
  const stageMeta = document.getElementById('heroStageMeta');
  const stageLink = document.getElementById('heroStageLink');
  const stageLiveBtn = document.getElementById('heroStageLiveBtn');
  const stageTabs = document.querySelectorAll('.hero-stage-tab');

  function handleHeroStageAction() {
    const item = stageData[currentStageIdx];
    if (!item) return;
    if (item.auto_live && item.slug) {
      window.open('/preview/' + item.slug, '_blank', 'noopener');
    } else if (stageImg) {
      openHomeLightbox(stageImg.src, item.title);
    }
  }

  function activateStage(index) {
    const item = stageData[index];
    if (!item || !stageImg) return;
    currentStageIdx = index;
    stageTabs.forEach((btn, i) => btn.classList.toggle('is-active', i === index));
    stageImg.classList.add('is-switching');
    setTimeout(() => {
      if (item.auto_live && stageLive) {
        stageImg.classList.add('is-hidden');
        stageLive.classList.remove('is-hidden');
        if (window.svMountLiveShot) window.svMountLiveShot(stageLive, item.live_url);
        if (stageZoomLabel) stageZoomLabel.textContent = 'Mở toàn màn hình ↗';
      } else {
        if (stageLive) stageLive.classList.add('is-hidden');
        stageImg.classList.remove('is-hidden');
        stageImg.src = item.img;
        stageImg.alt = item.title;
        if (stageZoomLabel) stageZoomLabel.textContent = 'Phóng to ảnh';
      }
      if (stageDomain) stageDomain.textContent = item.domain;
      if (stageBadge) stageBadge.textContent = item.badge;
      if (stageTitle) stageTitle.textContent = item.short_title || item.title;
      if (stageMeta) stageMeta.textContent = (item.cat_label || item.tab) + ' · ' + (item.price || '');
      if (stageLink) stageLink.href = '/demo/' + item.slug;
      if (stageLiveBtn) {
        if (item.live_url) {
          stageLiveBtn.href = '/preview/' + item.slug;
          stageLiveBtn.target = '_blank';
          stageLiveBtn.textContent = 'Chạy thử ↗';
        } else {
          stageLiveBtn.href = '/demo/' + item.slug;
          stageLiveBtn.removeAttribute('target');
          stageLiveBtn.textContent = 'Xem mẫu →';
        }
      }
      stageImg.classList.remove('is-switching');
    }, 150);
  }
  stageTabs.forEach((btn) => {
    btn.addEventListener('click', () => activateStage(Number(btn.getAttribute('data-stage-idx'))));
  });

  // 2. Demo category filter
  document.querySelectorAll('.demo-filter-btn').forEach((btn) => {
    btn.addEventListener('click', () => {
      const cat = btn.getAttribute('data-filter');
      document.querySelectorAll('.demo-filter-btn').forEach((b) => b.classList.toggle('is-active', b === btn));
      document.querySelectorAll('.demo-card').forEach((card) => {
        card.classList.toggle('hidden', cat !== 'all' && card.getAttribute('data-category') !== cat);
      });
    });
  });

  // 3. Cost & 50/50 Milestone Proposal Calculator
  const formatVnd = (n) => Number(n).toLocaleString('vi-VN') + ' ₫';
  const escapeHtml = (s) => String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  let selectedType = { name: 'Website Doanh Nghiệp', price: 6900000, days: 6, budget: '5 - 10 triệu' };

  function recalculateEstimate() {
    let total = selectedType.price;
    let days = selectedType.days;
    const rows = [`<li><span>${escapeHtml(selectedType.name)}</span><span>${formatVnd(selectedType.price)}</span></li>`];

    document.querySelectorAll('.calc-addon-cb:checked').forEach((cb) => {
      const p = Number(cb.getAttribute('data-price') || 0);
      const d = Number(cb.getAttribute('data-days') || 0);
      const label = escapeHtml(cb.getAttribute('data-addon') || '');
      total += p;
      days += d;
      rows.push(p === 0
        ? `<li class="is-free"><span>${label}</span><span>Miễn phí</span></li>`
        : `<li><span>${label}</span><span>+${formatVnd(p)}</span></li>`);
    });

    const half = Math.round(total / 2);
    const totalEl = document.getElementById('calcTotalDisplay');
    const daysEl = document.getElementById('calcDaysDisplay');
    const half1El = document.getElementById('calcHalf1');
    const half2El = document.getElementById('calcHalf2');
    const listEl = document.getElementById('calcSummaryList');

    if (totalEl) totalEl.textContent = formatVnd(total);
    if (daysEl) daysEl.textContent = `~${days} ngày làm việc`;
    if (half1El) half1El.textContent = formatVnd(half);
    if (half2El) half2El.textContent = formatVnd(total - half);
    if (listEl) listEl.innerHTML = rows.join('');
    return { total, days };
  }

  document.querySelectorAll('.calc-type').forEach((btn) => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('.calc-type').forEach((b) => b.classList.toggle('is-selected', b === btn));
      selectedType = {
        name: btn.getAttribute('data-type') || 'Website Doanh Nghiệp',
        price: Number(btn.getAttribute('data-price') || 6900000),
        days: Number(btn.getAttribute('data-days') || 6),
        budget: btn.getAttribute('data-budget') || '',
      };
      recalculateEstimate();
    });
  });
  document.querySelectorAll('.calc-addon-cb').forEach((cb) => cb.addEventListener('change', recalculateEstimate));

  document.getElementById('applyCalcQuoteBtn')?.addEventListener('click', () => {
    const { total, days } = recalculateEstimate();
    const addons = Array.from(document.querySelectorAll('.calc-addon-cb:checked')).map((cb) => cb.getAttribute('data-addon'));
    const serviceInput = document.getElementById('service_interest');
    const budgetSelect = document.getElementById('budget');
    const msgInput = document.getElementById('message');

    if (serviceInput) serviceInput.value = selectedType.name + ' (Dự toán ' + formatVnd(total) + ')';
    if (budgetSelect && selectedType.budget) budgetSelect.value = selectedType.budget;
    if (msgInput) {
      msgInput.value = 'Tôi muốn tư vấn cấu hình dự toán:\n- Loại hình: ' + selectedType.name
        + '\n- Tiện ích tích hợp: ' + (addons.length ? addons.join(', ') : 'Cơ bản')
        + '\n- Tổng dự toán: ' + formatVnd(total) + ' (~' + days + ' ngày làm việc).';
    }
    document.getElementById('bao-gia')?.scrollIntoView({ behavior: 'smooth' });
    setTimeout(() => document.getElementById('full_name')?.focus({ preventScroll: true }), 600);
  });

  // 4. Quote prefill helpers + lightbox
  function selectQuotePackage(pkgName) {
    const input = document.getElementById('service_interest');
    if (input) input.value = 'Gói: ' + pkgName;
    document.getElementById('bao-gia')?.scrollIntoView({ behavior: 'smooth' });
    setTimeout(() => document.getElementById('full_name')?.focus({ preventScroll: true }), 600);
  }

  function selectQuoteDemo(demoTitle, demoSlug) {
    const input = document.getElementById('service_interest');
    const slugInput = document.getElementById('quoteDemoSlug');
    if (input) input.value = 'Làm website theo mẫu: ' + demoTitle;
    if (slugInput) slugInput.value = demoSlug;
    document.getElementById('bao-gia')?.scrollIntoView({ behavior: 'smooth' });
    setTimeout(() => document.getElementById('full_name')?.focus({ preventScroll: true }), 600);
  }

  function selectFixWebService() {
    const input = document.getElementById('service_interest');
    const budgetSelect = document.getElementById('budget');
    const msgInput = document.getElementById('message');
    if (input) input.value = 'Fix lỗi / Sửa giao diện & nâng cấp web có sẵn';
    if (budgetSelect) budgetSelect.value = 'Theo hạng mục (Fix lỗi / Sửa web có sẵn)';
    if (msgInput && !msgInput.value) {
      msgInput.placeholder = 'Dán link website hoặc loại source/template bạn đang có + lỗi hoặc phần giao diện cần sửa...';
    }
    document.getElementById('bao-gia')?.scrollIntoView({ behavior: 'smooth' });
    setTimeout(() => document.getElementById('full_name')?.focus({ preventScroll: true }), 600);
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
