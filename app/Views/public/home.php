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

$heroSub = trim((string) ($settings['hero_subtitle'] ?? ''));
if ($heroSub === '' || str_starts_with($heroSub, 'Giao diện hiện đại, tốc độ tải dưới 1,5 giây')) {
    $heroSub = 'Thiết kế riêng theo nhận diện thương hiệu, vận hành lưu trữ ổn định và bảo trì kỹ thuật 12 tháng. Chạy thử trực tiếp trên máy tính và điện thoại trước khi nghiệm thu.';
}

$domainBySlug = [
    'aura-commerce-web-ban-hang-thoi-trang' => 'thoitrang-mau.vn',
    'nexahub-cho-san-pham-so-cong-cu-ai' => 'sanphamso-mau.vn',
    'lumina-dental-landing-page-nha-khoa-spa' => 'nhakhoa-mau.vn',
    'vesta-arch-website-kien-truc-noi-that' => 'kientruc-mau.vn',
    'skyline-realty-website-bat-dong-san' => 'batdongsan-mau.vn',
    'bookflow-pro-he-thong-dat-lich-quan-ly' => 'datlich-mau.vn',
];

$resolveDemoDomain = static function (string $slug, string $liveUrl) use ($domainBySlug): string {
    if (isset($domainBySlug[$slug])) {
        return $domainBySlug[$slug];
    }
    if (str_starts_with($liveUrl, '/live/')) {
        return mb_strimwidth('syncviet.com/live/'.$slug, 0, 32, '…');
    }
    if (preg_match('#^https?://([^/]+)#i', $liveUrl, $m)) {
        return strtolower($m[1]);
    }

    return mb_strimwidth($slug.'.syncviet.com', 0, 28, '…');
};

$fallbackStage = [
    ['tab' => 'Bán hàng', 'short_title' => 'Mẫu Thời trang & Bán lẻ', 'cat_label' => 'Trang bán hàng', 'price' => 'Liên hệ báo giá', 'domain' => 'thoitrang-mau.vn', 'img' => '/assets/demos/demo-ecommerce.png?v=5', 'auto_live' => false, 'live_url' => '', 'title' => 'Trang bán hàng Thời trang & Bán lẻ', 'meta' => 'Bàn giao 7 – 10 ngày', 'badge' => 'Tối ưu di động', 'slug' => 'aura-commerce-web-ban-hang-thoi-trang'],
    ['tab' => 'Hệ thống', 'short_title' => 'Chợ Sản phẩm số', 'cat_label' => 'Hệ thống quản lý', 'price' => 'Liên hệ báo giá', 'domain' => 'sanphamso-mau.vn', 'img' => '/assets/demos/demo-saas.png?v=5', 'auto_live' => false, 'live_url' => '', 'title' => 'Nền tảng Sản phẩm số & Dịch vụ trực tuyến', 'meta' => 'Bàn giao 14 – 21 ngày', 'badge' => 'Đa phân quyền', 'slug' => 'nexahub-cho-san-pham-so-cong-cu-ai'],
    ['tab' => 'Trang đích', 'short_title' => 'Nha khoa & Phòng khám', 'cat_label' => 'Trang đích quảng cáo', 'price' => 'Liên hệ báo giá', 'domain' => 'nhakhoa-mau.vn', 'img' => '/assets/demos/demo-landing.png?v=5', 'auto_live' => false, 'live_url' => '', 'title' => 'Trang đích Nha khoa & Phòng khám', 'meta' => 'Bàn giao 2 – 3 ngày', 'badge' => 'Tối ưu chuyển đổi', 'slug' => 'lumina-dental-landing-page-nha-khoa-spa'],
    ['tab' => 'Doanh nghiệp', 'short_title' => 'Kiến trúc & Nội thất', 'cat_label' => 'Trang doanh nghiệp', 'price' => 'Liên hệ báo giá', 'domain' => 'kientruc-mau.vn', 'img' => '/assets/demos/demo-corporate.png?v=5', 'auto_live' => false, 'live_url' => '', 'title' => 'Trang doanh nghiệp Kiến trúc & Nội thất', 'meta' => 'Bàn giao 5 – 7 ngày', 'badge' => 'Chuẩn tìm kiếm', 'slug' => 'vesta-arch-website-kien-truc-noi-that'],
];

$stageItems = [];
if ($demos !== []) {
    $tabLabels = ['ecommerce' => 'Bán hàng', 'saas' => 'Hệ thống', 'landing' => 'Trang đích', 'corporate' => 'Doanh nghiệp'];
    $badges = ['ecommerce' => 'Tối ưu di động', 'saas' => 'Đa phân quyền', 'landing' => 'Tối ưu quảng cáo', 'corporate' => 'Chuẩn tìm kiếm'];
    $usedTabs = [];
    foreach (array_slice($demos, 0, 4) as $idx => $d) {
        $cat = (string) ($d['category'] ?? 'corporate');
        $slug = (string) $d['slug'];
        $media = Helpers::demoMedia($d);
        $baseTab = $tabLabels[$cat] ?? Helpers::demoCategoryLabel($cat);
        $shortTitle = trim((string) (preg_split('/\s*[—–|-]\s*/u', (string) $d['title'], 2)[0] ?? $d['title']));
        if (isset($usedTabs[$baseTab])) {
            $tabName = $shortTitle !== '' ? mb_strimwidth($shortTitle, 0, 18, '…') : $baseTab.' #'.($idx + 1);
        } else {
            $tabName = $baseTab;
        }
        $usedTabs[$tabName] = true;
        $publicPrice = Helpers::publicPriceLabel((string) ($d['price_label'] ?? ''));
        $metaParts = array_filter([$publicPrice, (string) ($d['delivery_time'] ? 'Bàn giao '.$d['delivery_time'] : '')]);
        $stageItems[] = [
            'tab' => $tabName,
            'short_title' => $shortTitle !== '' ? mb_strimwidth($shortTitle, 0, 30, '…') : (string) $d['title'],
            'cat_label' => Helpers::demoCategoryLabel($cat),
            'price' => $publicPrice,
            'domain' => $resolveDemoDomain($slug, $media['live_url']),
            'img' => $media['img'],
            'auto_live' => $media['auto_live'],
            'live_url' => $media['live_url'],
            'title' => (string) $d['title'],
            'meta' => $metaParts !== [] ? implode(' · ', $metaParts) : 'Báo giá theo hạng mục',
            'badge' => $badges[$cat] ?? 'Đa màn hình',
            'slug' => $slug,
        ];
    }
}
if ($stageItems === []) {
    $stageItems = $fallbackStage;
}

$steps = [
    ['out' => 'Báo giá rõ ràng', 'title' => 'Chốt mẫu & yêu cầu', 'desc' => 'Chọn mẫu hoặc gửi ý tưởng, thống nhất rõ tính năng và phương án thực hiện.'],
    ['out' => 'Đường dẫn chạy thử', 'title' => 'Thiết kế & lập trình', 'desc' => 'Hoàn thiện giao diện máy tính, điện thoại và gửi bản chạy thật để bạn kiểm tra.'],
    ['out' => 'Bảo mật & tìm kiếm', 'title' => 'Cấu hình hạ tầng', 'desc' => 'Đấu nối tên miền, bố trí hạ tầng lưu trữ ổn định, chứng chỉ bảo mật và cấu trúc tìm kiếm.'],
    ['out' => 'Quản trị & bảo trì', 'title' => 'Bàn giao & đồng hành', 'desc' => 'Bàn giao tài khoản quản trị tiếng Việt, hướng dẫn 1–1, trực tiếp lưu trữ vận hành và bảo trì 12 tháng.'],
];
?>

<!-- ======================================================================
     1. FLAGSHIP OBSIDIAN CINEMA HERO (Editorial × Interactive Showcase)
     ====================================================================== -->
<section id="heroSection" class="hero-cinema" data-dark-hero>
  <div class="hero-cinema-grid-bg" aria-hidden="true"></div>
  <div class="hero-cinema-aurora" aria-hidden="true"></div>
  <div class="hero-cinema-grain" aria-hidden="true"></div>

  <div class="wrap">
    <!-- Top Studio Coordinates Strip -->
    <div class="hero-coord">
      <div class="hero-coord-live">
        <span class="status-dot" aria-hidden="true"></span>
        <span>Đang nhận lịch thiết kế mới &amp; nâng cấp trang có sẵn</span>
      </div>
      <div class="hero-coord-r">
        <span><?= $e($settings['working_hours'] ?? '08:00 – 22:00 (T2 – CN)') ?></span>
        <?php if ($zaloObf !== ''): ?>
          <span style="opacity:.3">|</span>
          <button type="button" data-sv-zalo="<?= $e($zaloObf) ?>" class="hero-coord-zalo">
            <?= Helpers::brandIcon('zalo', 16) ?><span>Zalo kỹ thuật 1–1 ↗</span>
          </button>
        <?php endif; ?>
      </div>
    </div>

    <!-- Asymmetric Monumental Editorial Header -->
    <div class="hero-ed">
      <h1 class="hero-ed-title">
        <?php if ($customHero): ?>
          <span class="h-line"><span><?= $e(Helpers::vietnamizePublicText($heroTitle)) ?></span></span>
        <?php else: ?>
          <span class="h-line"><span>Thiết kế trang web</span></span>
          <span class="h-line"><span><em>sắc nét</em>, chuyển đổi cao</span></span>
          <span class="h-line"><span>&amp; vận hành trọn gói.</span></span>
        <?php endif; ?>
      </h1>

      <div class="hero-ed-side">
        <p class="hero-ed-desc"><?= $e(Helpers::vietnamizePublicText($heroSub)) ?></p>

        <div class="hero-ed-actions">
          <a href="/demo" class="btn btn-light btn-mag">
            <span class="btn-roll">
              <span>Khám phá kho mẫu (<?= (int) $totalDemos ?>) <span class="arrow">↗</span></span>
              <span aria-hidden="true">Khám phá kho mẫu (<?= (int) $totalDemos ?>) <span class="arrow">↗</span></span>
            </span>
          </a>
          <a href="#bao-gia" class="btn btn-outline-light btn-mag">
            <span class="btn-roll">
              <span>Nhận báo giá 1–1</span>
              <span aria-hidden="true">Nhận báo giá 1–1</span>
            </span>
          </a>
        </div>
      </div>
    </div>

    <!-- Architectural 3-Column Metrics Rail -->
    <div class="hero-rail">
      <div class="hero-rail-item">
        <span class="hero-rail-idx">01</span>
        <div class="hero-rail-main">
          <b class="tnum">100% Chuẩn mọi màn hình</b>
          <span>Trải nghiệm mượt trên điện thoại, máy tính bảng &amp; desktop</span>
        </div>
      </div>
      <div class="hero-rail-item">
        <span class="hero-rail-idx">02</span>
        <div class="hero-rail-main">
          <b class="tnum">3 – 7 ngày bàn giao thật</b>
          <span>Chạy thử tương tác thực tế trước khi nghiệm thu tất toán</span>
        </div>
      </div>
      <div class="hero-rail-item">
        <span class="hero-rail-idx">03</span>
        <div class="hero-rail-main">
          <b class="tnum">12 tháng lưu trữ &amp; bảo trì</b>
          <span>SyncViet trực tiếp quản lý hạ tầng, sao lưu &amp; hỗ trợ 1–1</span>
        </div>
      </div>
    </div>

    <!-- Full-Width Interactive Cinema Showcase Stage -->
    <div class="cinema-wrap">
      <div class="cinema-frame" id="heroShowcaseFrame">
        <div class="cinema-chrome">
          <div class="cinema-dots" aria-hidden="true"><i></i><i></i><i></i></div>
          <div class="cinema-url">
            <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
            <span id="heroStageDomain"><?= $e($stageItems[0]['domain']) ?></span>
          </div>
          <div class="cinema-chrome-r">
            <span id="heroStageBadge" class="cinema-badge"><?= $e($stageItems[0]['badge']) ?></span>
            <a id="heroStageLiveBtn" href="<?= $e(! empty($stageItems[0]['live_url']) ? '/preview/'.$stageItems[0]['slug'] : '/demo/'.$stageItems[0]['slug']) ?>" <?= ! empty($stageItems[0]['live_url']) ? 'target="_blank" rel="noopener noreferrer"' : '' ?> class="cinema-open">
              <?= ! empty($stageItems[0]['live_url']) ? 'Chạy thử ↗' : 'Xem mẫu →' ?>
            </a>
          </div>
        </div>

        <div
          class="cinema-screen"
          id="heroStageScreen"
          onclick="handleHeroStageAction()"
          data-cursor="<?= ! empty($stageItems[0]['live_url']) ? 'Mở bản chạy thử ↗' : 'Xem ảnh sắc nét ↗' ?>"
          title="Bấm để trải nghiệm trực tiếp"
        >
          <img id="heroStageImg" src="<?= $e($stageItems[0]['img']) ?>" alt="<?= $e($stageItems[0]['title']) ?>" loading="eager" class="<?= ! empty($stageItems[0]['auto_live']) ? 'is-hidden' : '' ?>">
          <div id="heroStageLive" class="sv-live-shot <?= ! empty($stageItems[0]['auto_live']) ? '' : 'is-hidden' ?>" data-live-src="<?= $e(! empty($stageItems[0]['auto_live']) ? (string) $stageItems[0]['live_url'] : '') ?>" data-eager="1" aria-hidden="true">
            <iframe title="Xem trước giao diện" tabindex="-1" scrolling="no" sandbox="allow-scripts allow-same-origin"></iframe>
          </div>
          <div class="cinema-progress" aria-hidden="true"><i id="heroStageProgress"></i></div>
        </div>

        <!-- 4-Column Editorial Filmstrip Switcher -->
        <div class="cinema-strip" role="tablist" aria-label="Chọn dự án xem trước">
          <?php foreach ($stageItems as $idx => $item): ?>
            <button
              type="button"
              role="tab"
              aria-selected="<?= $idx === 0 ? 'true' : 'false' ?>"
              data-stage-idx="<?= $idx ?>"
              class="cinema-tab hero-stage-tab <?= $idx === 0 ? 'is-active' : '' ?>"
            >
              <span class="cinema-tab-top">
                <span class="tnum"><?= sprintf('%02d', $idx + 1) ?></span>
                <span><?= $e($item['cat_label'] ?? $item['tab']) ?></span>
              </span>
              <span class="cinema-tab-title"><?= $e($item['short_title'] ?? $item['title']) ?></span>
              <span class="cinema-tab-meta"><?= $e($item['price'] ?? 'Liên hệ báo giá') ?></span>
            </button>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- QUIET-LUXURY MONOCHROME DISCIPLINES TICKER -->
<div class="sv-ticker" aria-hidden="true">
  <div class="sv-ticker-track">
    <?php
      $marqueeItems = [
          'Thiết kế độc bản theo thương hiệu',
          'Chạy thử thực tế trước khi chốt',
          'Trải nghiệm mượt trên di động',
          'Thanh toán VietQR & SePay tự động',
          'Báo đơn Telegram & Zalo tức thì',
          'Chuẩn cấu trúc tìm kiếm Google',
          'Lưu trữ & bảo trì 12 tháng',
          'Nhận sửa lỗi & nâng cấp trang có sẵn',
      ];
      for ($rep = 0; $rep < 2; $rep++):
        foreach ($marqueeItems as $mText):
    ?>
      <span class="sv-ticker-item"><?= $e($mText) ?></span>
    <?php endforeach; endfor; ?>
  </div>
</div>

<!-- ======================================================================
     2. CURATED PORTFOLIO GALLERY (#kho-demo)
     ====================================================================== -->
<section id="kho-demo" class="sec">
  <div class="wrap">
    <div class="sec-head reveal">
      <div>
        <span class="eyebrow">01 / Kho giao diện thực tế</span>
        <h2 class="h2">Bấm trải nghiệm trực tiếp <em>từng mẫu chạy thật.</em></h2>
      </div>
      <p class="lead">Tùy biến 100% màu sắc, bố cục và tính năng theo nhận diện riêng — không dùng bộ khung rập khuôn.</p>
    </div>

    <?php
      $homeIndustries = isset($industries) && is_array($industries) ? $industries : [];
      $homeIndustryMap = isset($industryMap) && is_array($industryMap) ? $industryMap : [];
      $homeCatCounts = [];
      $homeIndCounts = [];
      foreach ($demos as $dm) {
          $c = (string) ($dm['category'] ?? 'corporate');
          $homeCatCounts[$c] = ($homeCatCounts[$c] ?? 0) + 1;
          $indSlugDm = trim((string) ($dm['industry_slug'] ?? ''));
          if ($indSlugDm !== '') {
              $homeIndCounts[$indSlugDm] = ($homeIndCounts[$indSlugDm] ?? 0) + 1;
          }
      }
      $homeFilterItems = [
          ['key' => 'all', 'label' => 'Tất cả loại', 'count' => count($demos)],
      ];
      foreach ($categories as $code => $label) {
          $homeFilterItems[] = [
              'key' => $code,
              'label' => $label,
              'count' => (int) ($homeCatCounts[$code] ?? 0),
          ];
      }
      $homeIndustryItems = [
          ['key' => 'all', 'label' => 'Tất cả ngành', 'count' => count($demos)],
      ];
      foreach ($homeIndustries as $indRow) {
          $iSlug = (string) ($indRow['slug'] ?? '');
          if ($iSlug === '') {
              continue;
          }
          $homeIndustryItems[] = [
              'key' => $iSlug,
              'label' => (string) ($indRow['name'] ?? $iSlug),
              'count' => (int) ($homeIndCounts[$iSlug] ?? 0),
          ];
      }
      $filterBar = [
          'id' => 'homeDemoFilter',
          'mode' => 'client',
          'target' => '#demoCardsGrid .demo-card',
          'gridSelector' => '#demoCardsGrid',
          'emptyId' => 'homeDemoEmpty',
          'categoryLabel' => 'Danh mục',
          'items' => $homeFilterItems,
          'active' => 'all',
          'industryEnabled' => $homeIndustries !== [],
          'industryLabel' => 'Ngành nghề',
          'industryItems' => $homeIndustryItems,
          'activeIndustry' => 'all',
          'priceEnabled' => true,
          'priceLabel' => 'Mức giá',
          'priceItems' => Helpers::demoPriceFilterOptions(),
          'activePrice' => 'all',
          'searchEnabled' => true,
          'searchPlaceholder' => 'Tìm theo ngành (spa, nội thất...)',
      ];
      require SYNCVIET_APP.'/Views/components/filter_bar.php';
    ?>

    <div class="demo-grid" id="demoCardsGrid">
      <?php foreach ($demos as $demoIdx => $demo): ?>
        <?php
          $media = Helpers::demoMedia($demo);
          $thumb = $media['img'];
          $liveUrl = $media['live_url'];
          $catCode = (string) ($demo['category'] ?? 'corporate');
          $indSlug = trim((string) ($demo['industry_slug'] ?? ''));
          $indLabel = ($indSlug !== '' && isset($homeIndustryMap[$indSlug])) ? $homeIndustryMap[$indSlug] : '';
          $slug = (string) $demo['slug'];
          $cardDomain = $resolveDemoDomain($slug, $liveUrl);
          $priceNum = Helpers::extractPriceAmount((string) ($demo['price_label'] ?? ''));
          $searchHaystack = mb_strtolower(trim(
              (string) ($demo['title'] ?? '').' '.
              (string) ($demo['tagline'] ?? '').' '.
              (string) ($demo['summary'] ?? '').' '.
              Helpers::demoCategoryLabel($catCode).' '.
              $indLabel
          ), 'UTF-8');
        ?>
        <article data-category="<?= $e($catCode) ?>" data-industry="<?= $e($indSlug) ?>" data-price="<?= $priceNum !== null ? $priceNum : -1 ?>" data-order="<?= (int) $demoIdx ?>" data-search="<?= $e($searchHaystack) ?>" class="demo demo-card sv-glow-card reveal">
          <a
            href="<?= $liveUrl !== '' ? '/preview/'.$e($slug) : '/demo/'.$e($slug) ?>"
            <?= $liveUrl !== '' ? 'target="_blank" rel="noopener noreferrer"' : '' ?>
            class="demo-thumb"
            data-cursor="<?= $liveUrl !== '' ? 'Chạy thử trực tiếp ↗' : 'Xem chi tiết →' ?>"
          >
            <span class="demo-domain-chip" aria-hidden="true"><i></i><?= $e($cardDomain) ?></span>
            <?php if ($media['auto_live']): ?>
              <?= Helpers::renderLiveShot($liveUrl) ?>
            <?php else: ?>
              <img src="<?= $e($thumb) ?>" alt="<?= $e((string) $demo['title']) ?>" loading="lazy" decoding="async">
            <?php endif; ?>
            <span class="demo-thumb-overlay" aria-hidden="true"></span>
          </a>

          <div class="demo-body">
            <div class="demo-meta">
              <div class="demo-meta-l">
                <span class="demo-cat"><?= $e(Helpers::demoCategoryLabel($catCode)) ?></span>
                <?php if ($indLabel !== ''): ?>
                  <span class="demo-ind"><?= $e($indLabel) ?></span>
                <?php endif; ?>
              </div>
              <?php if (! empty($demo['delivery_time'])): ?>
                <span class="demo-time mono"><?= $e((string) $demo['delivery_time']) ?></span>
              <?php endif; ?>
            </div>

            <a href="/demo/<?= $e($slug) ?>" class="demo-title"><?= $e((string) $demo['title']) ?></a>
            <p class="demo-sum"><?= $e((string) ($demo['tagline'] ?: $demo['summary'])) ?></p>

            <div class="demo-foot">
              <div class="demo-foot-in">
                <b class="demo-price"><?= Helpers::renderPublicPrice((string) ($demo['price_label'] ?? '')) ?></b>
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

    <div id="homeDemoEmpty" class="empty hidden" style="margin-top:22px">
      <b>Chưa tìm thấy mẫu phù hợp với bộ lọc này</b>
      <p>Bạn có thể xóa bộ lọc để xem toàn bộ kho mẫu hoặc gửi yêu cầu thiết kế riêng theo ngành của bạn.</p>
      <div class="row">
        <button type="button" onclick="window.svResetFilter && window.svResetFilter('homeDemoFilter')" class="btn btn-ghost">Xem tất cả mẫu</button>
        <a href="#bao-gia" class="btn btn-primary">Đặt thiết kế riêng <span class="arrow">→</span></a>
      </div>
    </div>

    <?php if ((int) $totalDemos > count($demos)): ?>
      <div class="gallery-more reveal">
        <p>Đang hiển thị <strong><?= count($demos) ?> mẫu tiêu biểu</strong> trong tổng số <strong><?= (int) $totalDemos ?> giao diện thực tế</strong>.</p>
        <a href="/demo" class="btn btn-primary btn-mag">
          <span class="btn-roll">
            <span>Mở toàn bộ kho mẫu (<?= (int) $totalDemos ?>) →</span>
            <span aria-hidden="true">Mở toàn bộ kho mẫu (<?= (int) $totalDemos ?>) →</span>
          </span>
        </a>
      </div>
    <?php endif; ?>
  </div>
</section>

<!-- ======================================================================
     3. ARCHITECTURAL FIX & UPGRADE PANEL (#sua-web)
     ====================================================================== -->
<section id="sua-web" class="fix-band-wrap">
  <div class="wrap">
    <div class="fix-card reveal">
      <div class="fix-copy">
        <span class="eyebrow" style="color:var(--on-ink-muted)">Dịch vụ sửa lỗi &amp; nâng cấp</span>
        <h2>Đang có trang web cần khắc phục lỗi hoặc <em>làm mới toàn diện?</em></h2>
      </div>
      <div class="fix-right">
        <ul class="fix-list">
          <li><b>Khắc phục lỗi hiển thị &amp; tối ưu chuyển đổi</b><span>01</span></li>
          <li><b>Làm mới giao diện di động chuẩn mượt</b><span>02</span></li>
          <li><b>Gắn SePay · VietQR · báo đơn Telegram</b><span>03</span></li>
        </ul>
        <div class="fix-cta">
          <button type="button" onclick="selectFixWebService()" class="btn btn-light btn-mag">
            <span class="btn-roll">
              <span>Gửi trang cần sửa →</span>
              <span aria-hidden="true">Gửi trang cần sửa →</span>
            </span>
          </button>
          <?php if ($zaloObf !== ''): ?>
            <button type="button" data-sv-zalo="<?= $e($zaloObf) ?>" class="btn btn-outline-light"><?= Helpers::brandIcon('zalo', 18) ?><span>Nhắn Zalo ↗</span></button>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ======================================================================
     4. SWISS ARCHITECTURAL SOLUTION PACKAGES (#bang-gia)
     ====================================================================== -->
<section id="bang-gia" class="sec">
  <div class="wrap">
    <div class="sec-head reveal">
      <div>
        <span class="eyebrow">02 / Gói giải pháp</span>
        <h2 class="h2">Triển khai trọn gói, <em>vận hành ổn định</em> dài lâu.</h2>
      </div>
      <p class="lead">Minh bạch phạm vi từng gói, đã bao gồm hạ tầng lưu trữ và bảo trì kỹ thuật 12 tháng.</p>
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
          <p class="pkg-price is-contact"><?= Helpers::renderPublicPrice((string) ($pkg['price_display'] ?? '')) ?></p>
          <?php if (! empty($pkg['billing_note'])): ?>
            <p class="pkg-note"><?= $e((string) $pkg['billing_note']) ?></p>
          <?php endif; ?>
          <p class="pkg-desc"><?= $e((string) $pkg['description']) ?></p>
          <ul>
            <?php foreach ($features as $feat): ?>
              <li><?= $e($feat) ?></li>
            <?php endforeach; ?>
          </ul>
          <button type="button" onclick="selectQuotePackage('<?= $e(addslashes((string) $pkg['name'])) ?>')" class="btn btn-block <?= $isPopular ? 'btn-light' : 'btn-primary' ?>">Nhận báo giá gói này <span class="arrow">→</span></button>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ======================================================================
     5. OBSIDIAN INTERACTIVE FEATURE CONFIGURATOR (#uoc-tinh-chi-phi)
     ====================================================================== -->
<section id="uoc-tinh-chi-phi" class="sec sec-ink">
  <div class="wrap">
    <div class="sec-head reveal">
      <div>
        <span class="eyebrow">03 / Tự chọn cấu hình</span>
        <h2 class="h2">Chọn loại trang web &amp; <em>tính năng cần tích hợp.</em></h2>
      </div>
      <p class="lead">Tích chọn các hạng mục bên dưới để nhận báo giá chi tiết trong 15 phút.</p>
    </div>

    <div class="calc reveal">
      <div>
        <div class="calc-block">
          <p class="calc-label">Bước 01 — Chọn loại hình trang web</p>
          <div class="calc-types" id="calcTypeGroup">
            <button type="button" data-type="Trang đích chạy quảng cáo" data-days="3" data-scale="Trang đích chạy quảng cáo" class="calc-type">
              <div class="calc-type-top">
                <span class="calc-type-name">Trang đích quảng cáo</span>
                <span class="calc-type-price">~3 ngày</span>
              </div>
              <small>Chuyên chạy quảng cáo thu hút khách hàng</small>
            </button>

            <button type="button" data-type="Trang web Doanh nghiệp" data-days="6" data-scale="Trang doanh nghiệp / Dịch vụ" class="calc-type is-selected">
              <div class="calc-type-top">
                <span class="calc-type-name">Trang doanh nghiệp</span>
                <span class="calc-type-price">~6 ngày</span>
              </div>
              <small>Hồ sơ năng lực, dịch vụ, dự án, tin tức</small>
            </button>

            <button type="button" data-type="Trang web Bán hàng" data-days="9" data-scale="Trang bán hàng / Thương mại" class="calc-type">
              <div class="calc-type-top">
                <span class="calc-type-name">Trang bán hàng</span>
                <span class="calc-type-price">~9 ngày</span>
              </div>
              <small>Danh mục, phân loại, giỏ hàng, quản lý đơn</small>
            </button>

            <button type="button" data-type="Hệ thống quản lý tùy biến" data-days="18" data-scale="Hệ thống quản lý lập trình riêng" class="calc-type">
              <div class="calc-type-top">
                <span class="calc-type-name">Hệ thống tùy biến</span>
                <span class="calc-type-price">~18 ngày</span>
              </div>
              <small>Đặt lịch, cổng thành viên, sản phẩm số, quản lý</small>
            </button>
          </div>
        </div>

        <div class="calc-block">
          <p class="calc-label">Bước 02 — Tiện ích tích hợp thêm</p>
          <div class="addon-list" id="calcAddonGroup">
            <label class="calc-addon">
              <span class="calc-addon-left">
                <input type="checkbox" checked data-addon="Thông báo đơn tự động về Telegram & Zalo" data-free="1" data-days="0" class="calc-addon-cb">
                <span class="check-ui" aria-hidden="true"></span>
                <span>Thông báo khách hàng &amp; đơn hàng mới về Telegram / Zalo</span>
              </span>
              <em>Tặng kèm</em>
            </label>

            <label class="calc-addon">
              <span class="calc-addon-left">
                <input type="checkbox" data-addon="Quét mã thanh toán VietQR tự động" data-free="0" data-days="1" class="calc-addon-cb">
                <span class="check-ui" aria-hidden="true"></span>
                <span>Tích hợp quét mã chuyển khoản VietQR xác nhận tự động</span>
              </span>
              <em>Tùy chọn</em>
            </label>

            <label class="calc-addon">
              <span class="calc-addon-left">
                <input type="checkbox" data-addon="Đa ngôn ngữ Việt – Anh" data-free="0" data-days="2" class="calc-addon-cb">
                <span class="check-ui" aria-hidden="true"></span>
                <span>Phiên bản song ngữ Việt – Anh (phục vụ đối tác quốc tế)</span>
              </span>
              <em>Tùy chọn</em>
            </label>

            <label class="calc-addon">
              <span class="calc-addon-left">
                <input type="checkbox" data-addon="Nhập liệu 20 sản phẩm / bài viết ban đầu" data-free="0" data-days="2" class="calc-addon-cb">
                <span class="check-ui" aria-hidden="true"></span>
                <span>Biên tập &amp; đăng sẵn 20 sản phẩm / bài viết tối ưu tìm kiếm</span>
              </span>
              <em>Tùy chọn</em>
            </label>

            <label class="calc-addon">
              <span class="calc-addon-left">
                <input type="checkbox" data-addon="Thiết kế bộ ảnh bìa & đồng bộ nhận diện" data-free="0" data-days="1" class="calc-addon-cb">
                <span class="check-ui" aria-hidden="true"></span>
                <span>Thiết kế bộ ảnh bìa chủ đạo &amp; đồng bộ màu sắc thương hiệu</span>
              </span>
              <em>Tùy chọn</em>
            </label>
          </div>
        </div>
      </div>

      <!-- Engraved Alabaster Dossier Summary -->
      <div class="calc-sum">
        <div class="proposal-head">
          <span>Tóm tắt cấu hình đã chọn</span>
          <span class="proposal-badge">Gói theo năm</span>
        </div>

        <p class="calc-total-label">Chi phí triển khai</p>
        <p id="calcTotalDisplay" class="calc-total is-contact">Liên hệ nhận báo giá</p>
        <p class="calc-days">Tiến độ hoàn thiện: <b id="calcDaysDisplay">~6 ngày làm việc</b></p>

        <div class="milestones">
          <div class="milestone">
            <span>Đợt 1 (khi chốt mẫu)</span>
            <b>50% giá trị</b>
          </div>
          <div class="milestone">
            <span>Đợt 2 (nghiệm thu)</span>
            <b>50% còn lại</b>
          </div>
        </div>

        <ul id="calcSummaryList" class="sum-list">
          <li><span>Trang web Doanh nghiệp</span><span>Đã chọn</span></li>
          <li class="is-free"><span>Thông báo Telegram &amp; Zalo</span><span>Tặng kèm</span></li>
        </ul>

        <p class="calc-note">Bao gồm lưu trữ vận hành 12 tháng, giao diện máy tính + điện thoại, trang quản trị tiếng Việt, chứng chỉ bảo mật và bảo hành kỹ thuật.</p>

        <button type="button" id="applyCalcQuoteBtn" class="btn btn-primary btn-block">Gửi cấu hình này nhận báo giá <span class="arrow">→</span></button>
      </div>
    </div>
  </div>
</section>

<!-- ======================================================================
     6. CONSULTATION DESK (#bao-gia)
     ====================================================================== -->
<section id="bao-gia" class="sec">
  <div class="wrap">
    <div class="contact">
      <div class="reveal">
        <span class="eyebrow">04 / Liên hệ triển khai</span>
        <h2 class="h2">Đặt làm trang mới hoặc <em>gửi trang cần sửa.</em></h2>
        <p class="lead">Kỹ sư SyncViet phản hồi trực tiếp trong 15 phút với phương án và báo giá cụ thể.</p>

        <ul class="ctl">
          <?php if ($hotlineObf !== ''): ?>
            <li><span class="ch-lbl"><?= Helpers::brandIcon('phone', 20) ?><span>Điện thoại trực tiếp</span></span><button type="button" data-sv-tel="<?= $e($hotlineObf) ?>" style="font-weight:600;color:var(--accent)"><span class="tel-lbl">Bấm để hiện số &amp; gọi</span></button></li>
          <?php endif; ?>
          <?php if ($zaloObf !== ''): ?>
            <li><span class="ch-lbl"><?= Helpers::brandIcon('zalo', 20) ?><span>Zalo kỹ thuật 1–1</span></span><button type="button" data-sv-zalo="<?= $e($zaloObf) ?>" style="font-weight:600;color:#0068FF">Nhắn Zalo trực tiếp ↗</button></li>
          <?php endif; ?>
          <?php if ($telegram !== ''): ?>
            <li><span class="ch-lbl"><?= Helpers::brandIcon('telegram', 20) ?><span>Telegram</span></span><a href="https://t.me/<?= $e($telegram) ?>" target="_blank" rel="noopener noreferrer">@<?= $e($telegram) ?> ↗</a></li>
          <?php endif; ?>
          <?php if ($email !== ''): ?>
            <li><span class="ch-lbl"><?= Helpers::brandIcon('email', 20) ?><span>Thư điện tử</span></span><a href="mailto:<?= $e($email) ?>"><?= $e($email) ?></a></li>
          <?php endif; ?>
        </ul>

        <div class="social-proof">
          <p class="social-proof-label">Kênh truyền thông chính thức</p>
          <div class="social-proof-grid">
            <a href="https://www.tiktok.com/@sync.vit" target="_blank" rel="noopener noreferrer" class="social-card">
              <span class="social-ava">
                <img src="/assets/icons/syncviet-avatar.png?v=1" alt="SyncViet TikTok" width="48" height="48" loading="lazy">
                <span class="social-badge"><?= Helpers::brandIcon('tiktok', 20) ?></span>
              </span>
              <span class="social-meta">
                <b>TikTok SyncViet</b>
                <small>@sync.vit · Xem mẫu thực tế ↗</small>
              </span>
            </a>

            <a href="https://www.facebook.com/profile.php?id=61595115157925&amp;locale=vi_VN" target="_blank" rel="noopener noreferrer" class="social-card">
              <span class="social-ava">
                <img src="/assets/icons/syncviet-avatar.png?v=1" alt="SyncViet Facebook" width="48" height="48" loading="lazy">
                <span class="social-badge"><?= Helpers::brandIcon('facebook', 20) ?></span>
              </span>
              <span class="social-meta">
                <b>Facebook SyncViet</b>
                <small>Trang chính thức · Hỗ trợ 1–1 ↗</small>
              </span>
            </a>
          </div>
        </div>

        <div class="faq">
          <h3>Câu hỏi nhanh</h3>
          <details open>
            <summary>Tôi đang có sẵn trang web muốn sửa lỗi, làm mới giao diện hoặc gắn thêm tính năng được không?</summary>
            <p>SyncViet nhận khắc phục lỗi kỹ thuật, làm mới giao diện, tối ưu trải nghiệm người dùng và tích hợp thêm thanh toán tự động (SePay, VietQR) cho các trang web đang vận hành.</p>
          </details>
          <details>
            <summary>Sau bàn giao tôi tự sửa nội dung, giá bán được không?</summary>
            <p>Có sẵn trang quản trị tiếng Việt trực quan để bạn tự đăng sản phẩm, đổi ảnh, sửa nội dung dễ dàng kèm hướng dẫn 1–1.</p>
          </details>
          <details>
            <summary>Trang web sau khi làm xong được lưu trữ và bảo trì như thế nào?</summary>
            <p>SyncViet trực tiếp quản lý hạ tầng lưu trữ, sao lưu dữ liệu định kỳ, bảo trì kỹ thuật và hỗ trợ nâng cấp khi cần để trang web luôn vận hành ổn định, hạn chế sự cố ngoài ý muốn.</p>
          </details>
        </div>
      </div>

      <div class="formcard reveal">
        <h3>Gửi yêu cầu báo giá nhanh</h3>
        <p>Làm việc trực tiếp 1–1 cùng kỹ sư phụ trách dự án.</p>

        <form method="POST" action="/lien-he" class="form" toolname="request_website_quote" tooldescription="Gửi yêu cầu báo giá thiết kế trang web mới hoặc sửa lỗi, nâng cấp trang web có sẵn tại SyncViet.">
          <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
          <input type="hidden" name="return_to" value="/#bao-gia">
          <input type="hidden" name="demo_slug" id="quoteDemoSlug" value="<?= $e($preselectedDemo) ?>">
          <div class="hidden" aria-hidden="true"><input type="text" name="website_hp" tabindex="-1" autocomplete="off"></div>

          <div class="field-row">
            <div class="field">
              <label for="full_name">Họ và tên <em>*</em></label>
              <input id="full_name" name="full_name" type="text" required maxlength="140" placeholder="Nguyễn Minh Anh" toolparamdescription="Họ và tên khách hàng" class="input">
            </div>
            <div class="field">
              <label for="phone">Số điện thoại / Zalo <em>*</em></label>
              <input id="phone" name="phone" type="tel" required maxlength="60" placeholder="0912 345 678" toolparamdescription="Số điện thoại hoặc Zalo liên hệ tư vấn" class="input">
            </div>
          </div>

          <div class="field-row">
            <div class="field">
              <label for="service_interest">Hạng mục cần làm</label>
              <input id="service_interest" name="service_interest" type="text" maxlength="180" value="<?= $e($preselectedPackage !== '' ? $preselectedPackage : $preselectedDemo) ?>" placeholder="VD: Làm theo mẫu / Sửa trang có sẵn" toolparamdescription="Mẫu giao diện hoặc hạng mục dịch vụ quan tâm" class="input">
            </div>
            <div class="field">
              <label for="budget">Loại hình dự án</label>
              <select id="budget" name="budget" toolparamdescription="Loại hình trang web cần tư vấn" class="input">
                <option value="">Chọn loại hình cần tư vấn</option>
                <option value="Sửa lỗi / Làm mới giao diện trang có sẵn">Sửa lỗi / Làm mới giao diện trang có sẵn</option>
                <option value="Trang đích chạy quảng cáo">Trang đích chạy quảng cáo</option>
                <option value="Trang doanh nghiệp / Dịch vụ">Trang doanh nghiệp / Dịch vụ</option>
                <option value="Trang bán hàng / Thương mại">Trang bán hàng / Thương mại</option>
                <option value="Hệ thống quản lý lập trình riêng">Hệ thống quản lý lập trình riêng</option>
              </select>
            </div>
          </div>

          <div class="field">
            <label for="message">Ghi chú ngắn (hoặc dán đường dẫn trang cần sửa)</label>
            <textarea id="message" name="message" rows="3" maxlength="2000" placeholder="Ngành nghề, mẫu bạn thích, hoặc đường dẫn trang web / lỗi đang cần xử lý..." class="input"></textarea>
          </div>

          <button type="submit" class="btn btn-primary btn-block">Gửi yêu cầu ngay <span class="arrow">→</span></button>
        </form>
      </div>
    </div>
  </div>
</section>

<!-- ======================================================================
     7. EDITORIAL 4-STEP PROCESS (#quy-trinh)
     ====================================================================== -->
<section id="quy-trinh" class="sec sec-alt">
  <div class="wrap">
    <div class="sec-head reveal">
      <div>
        <span class="eyebrow">05 / Quy trình triển khai</span>
        <h2 class="h2">Bốn bước gọn gàng, <em>nghiệm thu mới tất toán.</em></h2>
      </div>
      <p class="lead">Làm việc trực tiếp 1–1 với kỹ sư triển khai, không qua trung gian.</p>
    </div>

    <div class="steps">
      <?php foreach ($steps as $i => $st): ?>
        <div class="step reveal">
          <div class="step-top">
            <span class="step-n"><?= sprintf('%02d', $i + 1) ?></span>
            <span class="step-out"><?= $e($st['out']) ?></span>
          </div>
          <h3><?= $e($st['title']) ?></h3>
          <p><?= $e($st['desc']) ?></p>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ======================================================================
     8. TECHNICAL STANDARDS BENTO (#nang-luc)
     ====================================================================== -->
<section id="nang-luc" class="sec">
  <div class="wrap">
    <div class="sec-head reveal">
      <div>
        <span class="eyebrow">06 / Tiêu chuẩn bàn giao</span>
        <h2 class="h2">Bốn tiêu chuẩn bàn giao <em>mặc định.</em></h2>
      </div>
      <p class="lead">Tối ưu sẵn trải nghiệm khách hàng, cấu trúc tìm kiếm Google và thông báo đơn hàng tự động.</p>
    </div>

    <div class="specimens">
      <article class="specimen specimen-dark reveal">
        <div>
          <div class="specimen-top">
            <span>01 · TRẢI NGHIỆM KHÁCH HÀNG</span>
            <span class="specimen-tag">Chuẩn di động</span>
          </div>
          <h3>Bố cục rõ ràng, dễ xem &amp; dễ chốt đơn trên điện thoại</h3>
          <p>Hơn 80% khách hàng xem trang bằng điện thoại — sản phẩm, dịch vụ và nút liên hệ luôn đặt đúng tầm mắt.</p>
        </div>
        <div class="ui-box">
          <div class="vitals-row">
            <div class="vital-cell"><b>80%+</b><span>Khách di động</span></div>
            <div class="vital-cell"><b>1 chạm</b><span>Mở Zalo / Gọi</span></div>
            <div class="vital-cell"><b>Rõ nét</b><span>Mọi màn hình</span></div>
            <div class="vital-cell"><b>Tối ưu</b><span>Tỷ lệ chốt đơn</span></div>
          </div>
          <div class="bar-compare">
            <div class="bar-row">
              <div><span>Giao diện thiết kế tại SyncViet</span><span class="mono" style="color:var(--mint)">Dễ xem · Giữ chân khách</span></div>
              <div class="bar-track"><div class="bar-fill-fast" style="width:92%"></div></div>
            </div>
            <div class="bar-row">
              <div><span style="color:var(--on-ink-muted)">Trang rối bố cục, chữ nhỏ</span><span class="mono" style="color:var(--on-ink-muted)">Khách dễ thoát sớm</span></div>
              <div class="bar-track"><div class="bar-fill-slow" style="width:36%"></div></div>
            </div>
          </div>
        </div>
      </article>

      <article class="specimen reveal">
        <div>
          <div class="specimen-top">
            <span>02 · TỐI ƯU TÌM KIẾM</span>
            <span class="specimen-tag">Chuẩn Google</span>
          </div>
          <h3>Chuẩn cấu trúc tìm kiếm Google từ gốc</h3>
          <p>Tự động xuất sơ đồ trang, thẻ tiêu đề và ảnh chia sẻ Zalo / Facebook.</p>
        </div>
        <div class="ui-box">
          <p class="serp-url">https://thuonghieucuaban.vn › san-pham</p>
          <p class="serp-title">Thương Hiệu Chính Hãng — Dịch Vụ &amp; Đặt Lịch Nhanh</p>
          <div class="serp-pills">
            <span>Sơ đồ trang tự động</span>
            <span>Dữ liệu có cấu trúc</span>
            <span>Ảnh chia sẻ Zalo/FB</span>
            <span>Đo lường truy cập</span>
          </div>
        </div>
      </article>

      <article class="specimen reveal">
        <div>
          <div class="specimen-top">
            <span>03 · THÔNG BÁO TỨC THÌ</span>
            <span class="specimen-tag">Tích hợp sẵn</span>
          </div>
          <h3>Báo đơn &amp; khách mới về điện thoại tức thì</h3>
          <p>Gửi thông báo trực tiếp về điện thoại ngay khi khách vừa bấm gửi biểu mẫu để bạn tư vấn kịp lúc.</p>
        </div>
        <div class="ui-box">
          <div class="lead-head">
            <b><span class="pulse-dot" aria-hidden="true"></span>Khách hàng vừa đăng ký tư vấn</b>
            <span>Tức thì</span>
          </div>
          <dl class="lead-grid">
            <dt>Khách hàng</dt><dd>Trần Quốc Bảo · <span class="mono">0908 ··· 868</span></dd>
            <dt>Trạng thái</dt><dd style="color:var(--accent)">Đã báo về điện thoại tức thì</dd>
          </dl>
        </div>
      </article>

      <article class="specimen reveal">
        <div>
          <div class="specimen-top">
            <span>04 · QUẢN TRỊ TIẾNG VIỆT</span>
            <span class="specimen-tag">Dễ dùng 100%</span>
          </div>
          <h3>Quản trị trực quan trên cả máy tính &amp; điện thoại</h3>
          <p>Tự đăng sản phẩm, đổi ảnh bìa, cập nhật nội dung và viết bài chỉ trong 2 phút.</p>
        </div>
        <div class="ui-box">
          <div class="cms-list">
            <div class="cms-row"><b>Quản lý Sản phẩm, Dự án &amp; Dịch vụ</b><span class="cms-state">Trực quan</span></div>
            <div class="cms-row"><b>Tự động tối ưu dung lượng hình ảnh</b><span class="cms-state">Đã bật</span></div>
            <div class="cms-row"><b>Danh sách Khách hàng &amp; Đơn hàng</b><span class="cms-state">Tức thời</span></div>
          </div>
        </div>
      </article>
    </div>
  </div>
</section>

<!-- ======================================================================
     9. EDITORIAL ARTICLES
     ====================================================================== -->
<?php if ($posts !== []): ?>
<section class="sec sec-alt">
  <div class="wrap">
    <div class="sec-head reveal">
      <div>
        <span class="eyebrow">07 / Kiến thức tham khảo</span>
        <h2 class="h2">Kinh nghiệm làm trang web &amp; <em>tối ưu chuyển đổi.</em></h2>
      </div>
      <p class="lead"><a href="/bai-viet" class="link">Xem tất cả bài viết chuyên môn <span class="arrow">→</span></a></p>
    </div>

    <div class="posts">
      <?php foreach ($posts as $post): ?>
        <article class="post reveal">
          <?php if (! empty($post['cover_url'])): ?>
            <a href="/bai-viet/<?= $e((string) $post['slug']) ?>" class="post-thumb" data-cursor="Đọc bài viết →">
              <img src="<?= $e($assetImg((string) $post['cover_url'])) ?>" alt="<?= $e((string) $post['title']) ?>" loading="lazy" decoding="async">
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
  // 1. Hero Cinema Theater Switcher (auto-play + smooth laser progress bar)
  const stageData = <?= json_encode($stageItems, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
  let currentStageIdx = 0;
  let stageAutoTimer = null;
  let stagePaused = false;
  const STAGE_DURATION = 6000;
  const stageFrame = document.getElementById('heroShowcaseFrame');
  const stageScreen = document.getElementById('heroStageScreen');
  const stageProgress = document.getElementById('heroStageProgress');
  const stageImg = document.getElementById('heroStageImg');
  const stageLive = document.getElementById('heroStageLive');
  const stageDomain = document.getElementById('heroStageDomain');
  const stageBadge = document.getElementById('heroStageBadge');
  const stageLiveBtn = document.getElementById('heroStageLiveBtn');
  const stageTabs = document.querySelectorAll('.hero-stage-tab');

  function restartStageProgress() {
    if (stageAutoTimer) clearTimeout(stageAutoTimer);
    if (!stageProgress || stageData.length < 2) return;
    stageProgress.style.transition = 'none';
    stageProgress.style.transform = 'scaleX(0)';
    void stageProgress.offsetWidth;
    if (stagePaused) return;
    stageProgress.style.transition = 'transform ' + STAGE_DURATION + 'ms linear';
    stageProgress.style.transform = 'scaleX(1)';
    stageAutoTimer = setTimeout(() => {
      activateStage((currentStageIdx + 1) % stageData.length);
    }, STAGE_DURATION);
  }

  function handleHeroStageAction() {
    const item = stageData[currentStageIdx];
    if (!item) return;
    if (item.live_url && item.slug) {
      window.open('/preview/' + item.slug, '_blank', 'noopener');
    } else if (stageImg) {
      openHomeLightbox(stageImg.src, item.title);
    }
  }

  function activateStage(index) {
    const item = stageData[index];
    if (!item || !stageImg) return;
    currentStageIdx = index;
    stageTabs.forEach((btn, i) => {
      const active = i === index;
      btn.classList.toggle('is-active', active);
      btn.setAttribute('aria-selected', active ? 'true' : 'false');
    });
    stageImg.classList.add('is-switching');
    setTimeout(() => {
      if (item.auto_live && stageLive) {
        stageImg.classList.add('is-hidden');
        stageLive.classList.remove('is-hidden');
        if (window.svMountLiveShot) window.svMountLiveShot(stageLive, item.live_url);
      } else {
        if (stageLive) stageLive.classList.add('is-hidden');
        stageImg.classList.remove('is-hidden');
        stageImg.src = item.img;
        stageImg.alt = item.title;
      }
      if (stageScreen) {
        stageScreen.setAttribute('data-cursor', item.live_url ? 'Mở bản chạy thử ↗' : 'Xem ảnh sắc nét ↗');
      }
      if (stageDomain) stageDomain.textContent = item.domain;
      if (stageBadge) stageBadge.textContent = item.badge;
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
      restartStageProgress();
    }, 150);
  }
  stageTabs.forEach((btn) => {
    btn.addEventListener('click', () => activateStage(Number(btn.getAttribute('data-stage-idx'))));
  });
  if (stageFrame) {
    stageFrame.addEventListener('mouseenter', () => {
      stagePaused = true;
      if (stageAutoTimer) clearTimeout(stageAutoTimer);
      if (stageProgress) {
        stageProgress.style.transition = 'none';
        stageProgress.style.transform = 'scaleX(0)';
      }
    });
    stageFrame.addEventListener('mouseleave', () => {
      stagePaused = false;
      restartStageProgress();
    });
  }
  restartStageProgress();

  // 2. Interactive Feature Configurator (no public pricing)
  const escapeHtml = (s) => String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  let selectedType = { name: 'Trang web Doanh nghiệp', days: 6, scale: 'Trang doanh nghiệp / Dịch vụ' };

  function recalculateEstimate() {
    let days = selectedType.days;
    const rows = [`<li><span>${escapeHtml(selectedType.name)}</span><span>Đã chọn</span></li>`];

    document.querySelectorAll('.calc-addon-cb:checked').forEach((cb) => {
      const isFree = cb.getAttribute('data-free') === '1';
      const d = Number(cb.getAttribute('data-days') || 0);
      const label = escapeHtml(cb.getAttribute('data-addon') || '');
      days += d;
      rows.push(isFree
        ? `<li class="is-free"><span>${label}</span><span>Tặng kèm</span></li>`
        : `<li><span>${label}</span><span>Tích hợp</span></li>`);
    });

    const daysEl = document.getElementById('calcDaysDisplay');
    const listEl = document.getElementById('calcSummaryList');

    if (daysEl) daysEl.textContent = `~${days} ngày làm việc`;
    if (listEl) listEl.innerHTML = rows.join('');
    return { days };
  }

  document.querySelectorAll('.calc-type').forEach((btn) => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('.calc-type').forEach((b) => b.classList.toggle('is-selected', b === btn));
      selectedType = {
        name: btn.getAttribute('data-type') || 'Trang web Doanh nghiệp',
        days: Number(btn.getAttribute('data-days') || 6),
        scale: btn.getAttribute('data-scale') || '',
      };
      recalculateEstimate();
    });
  });
  document.querySelectorAll('.calc-addon-cb').forEach((cb) => cb.addEventListener('change', recalculateEstimate));

  document.getElementById('applyCalcQuoteBtn')?.addEventListener('click', () => {
    const { days } = recalculateEstimate();
    const addons = Array.from(document.querySelectorAll('.calc-addon-cb:checked')).map((cb) => cb.getAttribute('data-addon'));
    const serviceInput = document.getElementById('service_interest');
    const budgetSelect = document.getElementById('budget');
    const msgInput = document.getElementById('message');

    if (serviceInput) serviceInput.value = 'Báo giá cấu hình: ' + selectedType.name;
    if (budgetSelect && selectedType.scale) budgetSelect.value = selectedType.scale;
    if (msgInput) {
      msgInput.value = 'Tôi cần nhận báo giá theo cấu hình:\n- Loại hình: ' + selectedType.name
        + '\n- Tiện ích tích hợp: ' + (addons.length ? addons.join(', ') : 'Cơ bản')
        + '\n- Tiến độ dự kiến: ~' + days + ' ngày làm việc.';
    }
    document.getElementById('bao-gia')?.scrollIntoView({ behavior: 'smooth' });
    setTimeout(() => document.getElementById('full_name')?.focus({ preventScroll: true }), 600);
  });

  // 3. Quote prefill helpers + lightbox
  function selectQuotePackage(pkgName) {
    const input = document.getElementById('service_interest');
    if (input) input.value = 'Gói: ' + pkgName;
    document.getElementById('bao-gia')?.scrollIntoView({ behavior: 'smooth' });
    setTimeout(() => document.getElementById('full_name')?.focus({ preventScroll: true }), 600);
  }

  function selectQuoteDemo(demoTitle, demoSlug) {
    const input = document.getElementById('service_interest');
    const slugInput = document.getElementById('quoteDemoSlug');
    if (input) input.value = 'Làm trang web theo mẫu: ' + demoTitle;
    if (slugInput) slugInput.value = demoSlug;
    document.getElementById('bao-gia')?.scrollIntoView({ behavior: 'smooth' });
    setTimeout(() => document.getElementById('full_name')?.focus({ preventScroll: true }), 600);
  }

  function selectFixWebService() {
    const input = document.getElementById('service_interest');
    const budgetSelect = document.getElementById('budget');
    const msgInput = document.getElementById('message');
    if (input) input.value = 'Sửa lỗi / Làm mới giao diện & nâng cấp trang có sẵn';
    if (budgetSelect) budgetSelect.value = 'Sửa lỗi / Làm mới giao diện trang có sẵn';
    if (msgInput && !msgInput.value) {
      msgInput.placeholder = 'Dán đường dẫn trang web hoặc mô tả hệ thống bạn đang có + lỗi hoặc phần giao diện cần sửa...';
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
