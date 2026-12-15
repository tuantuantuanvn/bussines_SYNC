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
    $heroSub = 'SyncViet trực tiếp thiết kế giao diện riêng, lập trình mã nguồn sạch và bàn giao 100% quyền sở hữu tên miền, hosting chính chủ. Xem bản chạy thử thực tế trước khi nghiệm thu.';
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
    ['tab' => 'Bán hàng', 'domain' => 'aura-atelier.vn', 'img' => '/assets/demos/demo-ecommerce.png?v=5', 'auto_live' => false, 'live_url' => '', 'title' => 'Aura Commerce — Thời trang & Bán lẻ', 'meta' => '10.900.000 ₫ · Bàn giao 7 – 10 ngày', 'badge' => '99/100 Mobile', 'slug' => 'aura-commerce-web-ban-hang-thoi-trang'],
    ['tab' => 'Hệ thống / SaaS', 'domain' => 'nexahub.cloud', 'img' => '/assets/demos/demo-saas.png?v=5', 'auto_live' => false, 'live_url' => '', 'title' => 'NexaHub — Nền tảng Sản phẩm số & AI', 'meta' => 'Từ 18.000.000 ₫ · Bàn giao 14 – 21 ngày', 'badge' => 'Laravel / API', 'slug' => 'nexahub-cho-san-pham-so-cong-cu-ai'],
    ['tab' => 'Landing Page', 'domain' => 'luminadental.vn', 'img' => '/assets/demos/demo-landing.png?v=5', 'auto_live' => false, 'live_url' => '', 'title' => 'Lumina Dental — Nha khoa & Phòng khám', 'meta' => '3.500.000 ₫ · Bàn giao 2 – 3 ngày', 'badge' => 'Chuyển đổi Ads', 'slug' => 'lumina-dental-landing-page-nha-khoa-spa'],
    ['tab' => 'Doanh nghiệp', 'domain' => 'vesta-arch.vn', 'img' => '/assets/demos/demo-corporate.png?v=5', 'auto_live' => false, 'live_url' => '', 'title' => 'Vesta Arch — Kiến trúc & Nội thất', 'meta' => '6.900.000 ₫ · Bàn giao 5 – 7 ngày', 'badge' => 'Chuẩn SEO Schema', 'slug' => 'vesta-arch-website-kien-truc-noi-that'],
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
        $stageItems[] = [
            'tab' => $tabName,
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

$services = [
    ['name' => 'Landing Page Chạy Quảng Cáo', 'desc' => 'Thiết kế tập trung vào 1 dịch vụ/sản phẩm chủ lực cho Google, Facebook, TikTok Ads. Tích hợp form báo khách tức thì.', 'time' => '2 – 3 ngày', 'price' => 'Từ 2.900.000 ₫'],
    ['name' => 'Website Thương Hiệu Doanh Nghiệp', 'desc' => 'Hồ sơ năng lực, danh mục dự án/dịch vụ và chuyên mục bài viết chuẩn SEO Google cho công ty B2B, phòng khám, kiến trúc.', 'time' => '5 – 7 ngày', 'price' => 'Từ 6.900.000 ₫'],
    ['name' => 'Website Bán Hàng & Thương Mại', 'desc' => 'Quản lý sản phẩm, biến thể, mã giảm giá, bộ lọc nhanh trên di động, giỏ hàng VietQR tự động và báo đơn qua Telegram.', 'time' => '7 – 10 ngày', 'price' => 'Từ 10.900.000 ₫'],
    ['name' => 'Hệ Thống Web / SaaS Theo Nghiệp Vụ', 'desc' => 'Phát triển nền tảng chuyên biệt: đặt lịch hẹn theo ca, chợ sản phẩm số, cổng khách hàng thành viên, phân quyền nhân sự.', 'time' => '2 – 4 tuần', 'price' => 'Theo phạm vi'],
];

$steps = [
    ['out' => 'Báo giá cố định', 'title' => 'Khảo sát & chốt khung', 'desc' => 'Trao đổi trực tiếp mục tiêu kinh doanh, chọn hướng giao diện phù hợp ngành hàng và chốt danh sách tính năng rõ ràng.'],
    ['out' => 'Link chạy thử thật', 'title' => 'Thiết kế & lập trình', 'desc' => 'Hoàn thiện giao diện PC/Mobile cùng trang quản trị tiếng Việt, gửi đường dẫn staging để bạn tự thao tác kiểm tra.'],
    ['out' => 'SSL · GA4 · Sitemap', 'title' => 'Hạ tầng & chuẩn hóa SEO', 'desc' => 'Cấu hình tên miền chính chủ, chứng chỉ HTTPS, Cloudflare CDN, Sitemap XML, Schema JSON-LD và Google Search Console.'],
    ['out' => '100% mã nguồn', 'title' => 'Nghiệm thu & bảo hành', 'desc' => 'Hướng dẫn quản trị 1–1, bàn giao toàn bộ tài khoản gốc cùng chính sách bảo hành kỹ thuật miễn phí 12 tháng.'],
];

$comparisons = [
    ['topic' => 'Quyền sở hữu mã nguồn', 'bad' => 'Bị khóa trên nền tảng thuê bao; ngừng đóng phí hàng tháng là mất toàn bộ website.', 'good' => 'Bàn giao 100% mã nguồn, database, tên miền và hosting đứng tên chính chủ của bạn.'],
    ['topic' => 'Giao diện & trải nghiệm', 'bad' => 'Dùng lại theme đại trà nhồi nhét hàng chục plugin khiến giao diện rối và dễ lỗi bảo mật.', 'good' => 'Thiết kế chỉnh chu theo nhận diện riêng, mã nguồn gọn sạch, không phụ thuộc plugin rác.'],
    ['topic' => 'Tốc độ tải trên di động', 'bad' => 'Mất 4 – 6 giây mới hiện nội dung trên mạng 4G, làm rớt khách khi chạy quảng cáo trả phí.', 'good' => 'Tự động nén ảnh WebP, tối ưu Core Web Vitals giúp phản hồi dưới 1 giây trên smartphone.'],
    ['topic' => 'Chi phí vận hành', 'bad' => 'Báo giá ban đầu rất rẻ nhưng thu thêm phí mở tính năng, phí SSL, phí gia hạn cao gấp nhiều lần.', 'good' => 'Trọn gói một lần theo hợp đồng 2 đợt (50% / 50%). Không phí ẩn, không thu phí thuê web.'],
    ['topic' => 'Đồng hành sau bàn giao', 'bad' => 'Qua trung gian sale, khi web gặp sự cố không liên hệ được người trực tiếp viết code.', 'good' => 'Làm việc 1–1 trực tiếp với kỹ sư triển khai dự án; bảo hành kỹ thuật 12 tháng rõ ràng.'],
];

$pledges = [
    ['title' => 'Sở hữu trọn vẹn, không ràng buộc', 'desc' => 'Toàn bộ mã nguồn, cơ sở dữ liệu, tên miền và tài khoản máy chủ được bàn giao đứng tên doanh nghiệp của bạn.'],
    ['title' => 'Thanh toán theo tiến độ thực tế', 'desc' => '50% khi thống nhất phương án triển khai, 50% còn lại chỉ thanh toán sau khi bạn đã kiểm tra bản chạy thật.'],
    ['title' => 'Báo giá trọn gói một lần', 'desc' => 'Mọi hạng mục được liệt kê minh bạch ngay từ đầu. Cam kết không phát sinh chi phí ngoài thỏa thuận.'],
    ['title' => 'Bảo hành kỹ thuật 12 tháng', 'desc' => 'Hỗ trợ khắc phục lỗi kỹ thuật, kiểm tra vận hành và hướng dẫn nhân sự mới quản trị hoàn toàn miễn phí.'],
];
?>

<!-- 1. HERO + STUDIO BROWSER CANVAS -->
<section id="heroSection" class="hero">
  <div class="wrap hero-grid">
    <div>
      <span class="eyebrow">SyncViet · Thiết kế &amp; Lập trình Website</span>

      <h1 class="display">
        <?php if ($customHero): ?>
          <?= $e($heroParts[0] ?? $heroTitle) ?><?php if (! empty($heroParts[1])): ?> <em><?= $e($heroParts[1]) ?></em><?php endif; ?>
        <?php else: ?>
          Website chỉn chu giúp doanh nghiệp tạo <em>niềm tin thật</em> ngay từ lần mở đầu tiên.
        <?php endif; ?>
      </h1>

      <p class="lead"><?= $e($heroSub) ?></p>

      <div class="hero-actions">
        <a href="#kho-demo" class="btn btn-primary">Xem kho mẫu thực tế (<?= (int) $totalDemos ?>) <span class="arrow">→</span></a>
        <a href="#bang-gia" class="btn btn-ghost">Bảng giá trọn gói</a>
      </div>

      <div class="hero-proof">
        <div>
          <b>Bàn giao 100% mã nguồn</b>
          <span>Đứng tên chính chủ, không phí thuê bao</span>
        </div>
        <div>
          <b>Nghiệm thu mới tất toán</b>
          <span>Chia 2 đợt 50/50 theo bản chạy thật</span>
        </div>
        <div>
          <b>Làm việc 1–1 với kỹ sư</b>
          <span>Bảo hành kỹ thuật miễn phí 12 tháng</span>
        </div>
      </div>
    </div>

    <div>
      <div class="stage-top">
        <div class="stage-tabs" role="tablist" aria-label="Xem trước mẫu giao diện">
          <?php foreach ($stageItems as $idx => $item): ?>
            <button type="button" role="tab" data-stage-idx="<?= $idx ?>" class="stage-tab hero-stage-tab <?= $idx === 0 ? 'is-active' : '' ?>">
              <i><?= sprintf('%02d', $idx + 1) ?></i><?= $e($item['tab']) ?>
            </button>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="browser-canvas">
        <div class="browser-bar">
          <div class="browser-dots" aria-hidden="true"><i></i><i></i><i></i></div>
          <div class="browser-url">
            <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
            <span id="heroStageDomain"><?= $e($stageItems[0]['domain']) ?></span>
          </div>
          <span id="heroStageBadge" class="browser-badge"><?= $e($stageItems[0]['badge']) ?></span>
        </div>

        <div class="browser-viewport">
          <img id="heroStageImg" src="<?= $e($stageItems[0]['img']) ?>" alt="<?= $e($stageItems[0]['title']) ?>" loading="eager" class="<?= ! empty($stageItems[0]['auto_live']) ? 'is-hidden' : '' ?>">
          <div id="heroStageLive" class="sv-live-shot <?= ! empty($stageItems[0]['auto_live']) ? '' : 'is-hidden' ?>" data-live-src="<?= $e(! empty($stageItems[0]['auto_live']) ? (string) $stageItems[0]['live_url'] : '') ?>" data-eager="1" aria-hidden="true">
            <iframe title="Xem trước giao diện" tabindex="-1" scrolling="no" sandbox="allow-scripts allow-same-origin"></iframe>
          </div>
          <button type="button" id="heroZoomBtn" class="browser-zoom" onclick="handleHeroStageAction()">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5M11 8v6M8 11h6"/></svg>
            <span id="heroZoomLabel"><?= ! empty($stageItems[0]['auto_live']) ? 'Mở bản chạy thử ↗' : 'Phóng to giao diện' ?></span>
          </button>
        </div>

        <div class="browser-foot">
          <div>
            <b id="heroStageTitle"><?= $e($stageItems[0]['title']) ?></b>
            <span id="heroStageMeta"><?= $e($stageItems[0]['meta']) ?></span>
          </div>
          <div style="display:flex;align-items:center;gap:14px;flex-shrink:0">
            <a id="heroStageLiveBtn" href="/preview/<?= $e($stageItems[0]['slug']) ?>" target="_blank" rel="noopener noreferrer" class="link <?= empty($stageItems[0]['live_url']) ? 'is-hidden' : '' ?>">Chạy thử ↗</a>
            <a id="heroStageLink" href="/demo/<?= $e($stageItems[0]['slug']) ?>" class="link">Chi tiết mẫu <span class="arrow">→</span></a>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- VERIFIABLE STUDIO STANDARDS STRIP -->
<div class="ledger-band">
  <div class="wrap ledger-grid">
    <div class="ledger-item">
      <span class="ledger-num">01 / Quyền sở hữu</span>
      <b>Toàn quyền mã nguồn gốc</b>
      <p>Không khóa nền tảng, tự do nâng cấp hoặc chuyển máy chủ bất kỳ lúc nào.</p>
    </div>
    <div class="ledger-item">
      <span class="ledger-num">02 / Hiệu năng thực</span>
      <b>Phản hồi dưới 1.0 giây</b>
      <p>Mã nguồn PHP / Laravel tinh gọn, nén WebP tự động, tối ưu mạng 4G di động.</p>
    </div>
    <div class="ledger-item">
      <span class="ledger-num">03 / Cấu trúc Google</span>
      <b>Chuẩn SEO kỹ thuật từ gốc</b>
      <p>Cài đặt đầy đủ Sitemap XML động, Schema JSON-LD, Search Console và GA4.</p>
    </div>
    <div class="ledger-item">
      <span class="ledger-num">04 / Vận hành thực tế</span>
      <b>Báo khách tức thì qua Zalo / Telegram</b>
      <p>Mỗi yêu cầu tư vấn hay đơn hàng mới đều gửi thông báo về điện thoại trong 1 giây.</p>
    </div>
  </div>
</div>

<!-- ==================== TIER 1: CORE CONVERSION SECTIONS ==================== -->

<!-- 1. STUDIO PORTFOLIO / KHO MẪU THỰC TẾ (MOST ESSENTIAL — IMMEDIATELY BELOW HERO) -->
<section id="kho-demo" class="sec sec-alt">
  <div class="wrap">
    <div class="sec-head reveal">
      <div>
        <span class="eyebrow">01 — Kho mẫu thực tế</span>
        <h2 class="h2">Bấm trải nghiệm trực tiếp &amp; chọn bố cục <em>đúng lĩnh vực</em> của bạn.</h2>
      </div>
      <p class="lead">Mỗi giao diện mẫu đều có bản chạy thử thực tế trên PC &amp; điện thoại, tùy biến 100% màu sắc, tính năng và thương hiệu riêng trước khi bàn giao.</p>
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
        <h2 class="h2">Chi phí rõ ràng, <em>không phí thuê bao</em> hàng tháng.</h2>
      </div>
      <p class="lead">Làm một lần, sở hữu lâu dài. Mọi gói dịch vụ đều đi kèm hợp đồng hoặc văn bản cam kết hạng mục và bảo hành kỹ thuật 12 tháng.</p>
    </div>

    <div class="pkgs">
      <?php foreach ($packages as $pkg): ?>
        <?php
          $isPopular = ! empty($pkg['is_popular']);
          $features = Helpers::decodeStringList((string) ($pkg['features_json'] ?? ''));
          $badgeText = $isPopular ? 'Được chọn nhiều nhất' : trim((string) ($pkg['badge'] ?? ''));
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
        <h2 class="h2">Chủ động ước tính ngân sách &amp; <em>lộ trình thanh toán 50/50.</em></h2>
      </div>
      <p class="lead">Chọn quy mô website cùng tiện ích mở rộng — bảng dự toán tự động tách rõ chi phí từng đợt nghiệm thu để bạn gửi yêu cầu nhanh trong 1 cú nhấp.</p>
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

        <p class="calc-note">Đã bao gồm giao diện PC + Mobile, trang quản trị tiếng Việt, cấu hình tên miền, SSL, Cloudflare và bảo hành kỹ thuật 12 tháng.</p>

        <button type="button" id="applyCalcQuoteBtn" class="btn btn-primary btn-block">Gửi cấu hình này nhận báo giá <span class="arrow">→</span></button>
      </div>
    </div>
  </div>
</section>

<!-- 4. CONSULTATION DESK / ĐẶT THIẾT KẾ & NHẬN BÁO GIÁ (RIGHT AFTER PRICING & CALCULATOR!) -->
<section id="bao-gia" class="sec">
  <div class="wrap">
    <div class="contact">
      <div class="reveal">
        <span class="eyebrow">04 — Đặt thiết kế &amp; Nhận báo giá</span>
        <h2 class="h2">Trao đổi trực tiếp phương án cho <em>dự án của bạn.</em></h2>
        <p class="lead">Gửi ngắn gọn lĩnh vực kinh doanh hoặc mẫu website bạn vừa chọn — kỹ sư SyncViet sẽ phản hồi trong vòng 15 phút với đề xuất giao diện và báo giá cụ thể.</p>

        <ul class="ctl">
          <?php if ($hotline !== ''): ?>
            <li><span>Hotline trực tiếp</span><a href="tel:<?= $e($hotlineDigits) ?>"><?= $e($hotline) ?></a></li>
          <?php endif; ?>
          <?php if ($zalo !== ''): ?>
            <li><span>Zalo tư vấn 1–1</span><a href="https://zalo.me/<?= $e($zalo) ?>" target="_blank" rel="noopener noreferrer"><?= $e($zalo) ?> ↗</a></li>
          <?php endif; ?>
          <?php if ($telegram !== ''): ?>
            <li><span>Telegram</span><a href="https://t.me/<?= $e($telegram) ?>" target="_blank" rel="noopener noreferrer">@<?= $e($telegram) ?> ↗</a></li>
          <?php endif; ?>
          <?php if ($email !== ''): ?>
            <li><span>Email làm việc</span><a href="mailto:<?= $e($email) ?>"><?= $e($email) ?></a></li>
          <?php endif; ?>
        </ul>

        <div class="faq">
          <h3>Câu hỏi thường gặp</h3>
          <details open>
            <summary>Chưa có tên miền và hosting thì bắt đầu thế nào?</summary>
            <p>SyncViet hỗ trợ đăng ký tên miền và hosting đứng tên chính chủ của bạn, đồng thời cấu hình trọn gói chứng chỉ bảo mật SSL và Cloudflare CDN miễn phí.</p>
          </details>
          <details>
            <summary>Sau khi bàn giao tôi có tự sửa nội dung, giá bán được không?</summary>
            <p>Hoàn toàn chủ động. Mọi website đều có trang quản trị tiếng Việt trực quan để bạn tự đăng sản phẩm, sửa giá, thay banner và viết bài SEO, kèm hướng dẫn 1–1.</p>
          </details>
          <details>
            <summary>Có phát sinh phí duy trì hàng tháng cho SyncViet không?</summary>
            <p>Không. Chi phí thiết kế web là trọn gói một lần. Hàng năm bạn chỉ tự gia hạn tên miền và hosting với nhà cung cấp hạ tầng theo giá gốc chính chủ.</p>
          </details>
        </div>
      </div>

      <div class="formcard reveal">
        <h3>Yêu cầu tư vấn &amp; nhận báo giá</h3>
        <p>Thông tin được gửi trực tiếp tới kỹ sư phụ trách để chuẩn bị mẫu demo đúng ngành trước khi liên hệ lại với bạn.</p>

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
              <label for="service_interest">Hạng mục / mẫu quan tâm</label>
              <input id="service_interest" name="service_interest" type="text" maxlength="180" value="<?= $e($preselectedPackage !== '' ? $preselectedPackage : $preselectedDemo) ?>" placeholder="VD: Web doanh nghiệp / Mẫu đã chọn" class="input">
            </div>
            <div class="field">
              <label for="budget">Ngân sách dự kiến</label>
              <select id="budget" name="budget" class="input">
                <option value="">Chọn khoảng ngân sách</option>
                <option value="2.5 - 5 triệu">2,5 – 5 triệu (Landing Page)</option>
                <option value="5 - 10 triệu">5 – 10 triệu (Web Doanh Nghiệp)</option>
                <option value="10 - 18 triệu">10 – 18 triệu (Web Bán Hàng Pro)</option>
                <option value="Trên 18 triệu">Trên 18 triệu (Hệ thống tùy biến)</option>
              </select>
            </div>
          </div>

          <div class="field">
            <label for="message">Mô tả ngắn về nhu cầu</label>
            <textarea id="message" name="message" rows="4" maxlength="2000" placeholder="Ngành nghề kinh doanh, tính năng cần có hoặc website tham khảo mà bạn thích..." class="input"></textarea>
          </div>

          <button type="submit" class="btn btn-primary btn-block">Gửi yêu cầu tư vấn miễn phí <span class="arrow">→</span></button>
          <p class="form-note">Cam kết bảo mật thông tin dự án, chỉ sử dụng cho mục đích tư vấn trực tiếp từ SyncViet.</p>
        </form>
      </div>
    </div>
  </div>
</section>

<!-- ==================== TIER 2: SUPPORTING PROOF, TECHNICAL SPECS & BLOG ==================== -->

<!-- 5. PROCESS + REALITY COMPARISON + WRITTEN COMMITMENTS -->
<section id="quy-trinh" class="sec sec-alt">
  <div class="wrap">
    <div class="sec-head reveal">
      <div>
        <span class="eyebrow">05 — Quy trình &amp; cam kết</span>
        <h2 class="h2">Kiểm tra bản chạy thử thật <em>trước khi nghiệm thu.</em></h2>
      </div>
      <p class="lead">Quy trình 4 bước gọn gàng, làm việc trực tiếp cùng kỹ sư phụ trách dự án mà không qua nhiều tầng trung gian.</p>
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

    <!-- Reality Comparison Ledger -->
    <div class="compare-wrap reveal">
      <div class="compare-head">
        <div>Tiêu chí so sánh</div>
        <div>Dịch vụ web giá rẻ / mẫu thuê bao đại trà</div>
        <div>Tiêu chuẩn bàn giao tại SyncViet Studio</div>
      </div>
      <?php foreach ($comparisons as $row): ?>
        <div class="compare-row">
          <div class="compare-topic"><?= $e($row['topic']) ?></div>
          <div class="compare-bad"><?= $e($row['bad']) ?></div>
          <div class="compare-good"><?= $e($row['good']) ?></div>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="split" style="margin-top:clamp(56px,7vw,96px)">
      <div class="split-sticky reveal">
        <span class="eyebrow">Bảo chứng dịch vụ</span>
        <h2 class="h2">Bốn nguyên tắc <em>cam kết bằng văn bản.</em></h2>
        <p class="lead">Mọi quyền lợi của khách hàng về mã nguồn, tiến độ và trách nhiệm bảo hành đều được thể hiện rõ ràng trước khi triển khai.</p>
      </div>
      <div class="pledges">
        <?php foreach ($pledges as $pl): ?>
          <div class="pledge reveal">
            <h3><?= $e($pl['title']) ?></h3>
            <p><?= $e($pl['desc']) ?></p>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>

<!-- 6. ENGINEERING SPECIMENS + SERVICES (SECONDARY TECHNICAL DEEP-DIVE) -->
<section id="nang-luc" class="sec">
  <div class="wrap">
    <div class="sec-head reveal">
      <div>
        <span class="eyebrow">06 — Nền tảng &amp; tiêu chuẩn kỹ thuật</span>
        <h2 class="h2">Đầu tư kỹ ở cả phần nhìn lẫn <em>kiến trúc bên dưới.</em></h2>
      </div>
      <p class="lead">Mỗi dự án tại SyncViet đều được kiểm định qua 4 tiêu chuẩn kỹ thuật cố định trước khi bàn giao để vận hành ổn định lâu dài.</p>
    </div>

    <div class="specimens">
      <!-- Specimen 1: Core Web Vitals -->
      <article class="specimen specimen-dark reveal">
        <div>
          <div class="specimen-top">
            <span>TIÊU CHUẨN 01 · CORE WEB VITALS</span>
            <span class="specimen-tag">99/100 Mobile</span>
          </div>
          <h3>Tải trang dưới 1 giây — không đánh rơi khách từ quảng cáo</h3>
          <p>Viết mã nguồn sạch theo đúng tính năng doanh nghiệp cần, loại bỏ hoàn toàn tình trạng nặng nề của các bộ theme kéo thả nhiều plugin.</p>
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
              <div><span>Kiến trúc mã nguồn sạch SyncViet</span><span class="mono" style="color:#8AD4B2">0.42 giây</span></div>
              <div class="bar-track"><div class="bar-fill-fast"></div></div>
            </div>
            <div class="bar-row">
              <div><span style="color:#A3A297">Web dựng bằng theme kéo thả đại trà</span><span class="mono" style="color:#A3A297">4.10 giây</span></div>
              <div class="bar-track"><div class="bar-fill-slow"></div></div>
            </div>
          </div>
        </div>
      </article>

      <!-- Specimen 2: Google Technical SEO -->
      <article class="specimen reveal">
        <div>
          <div class="specimen-top">
            <span>TIÊU CHUẨN 02 · GOOGLE SEARCH ARCHITECTURE</span>
            <span class="specimen-tag">Schema JSON-LD</span>
          </div>
          <h3>Cấu trúc chuẩn Google để lên từ khóa ngành bền vững</h3>
          <p>Tự động cập nhật Sitemap XML mỗi khi thêm bài viết hoặc sản phẩm mới, chuẩn hóa thẻ Meta, đường dẫn tĩnh và ảnh chia sẻ mạng xã hội.</p>
        </div>

        <div class="ui-box">
          <p class="serp-url">https://thuonghieucuaban.vn › san-pham-chu-luc</p>
          <p class="serp-title">Thương Hiệu Chính Hãng — Bảng Giá Minh Bạch &amp; Bảo Hành Điện Tử</p>
          <p class="serp-desc">Cấu trúc dữ liệu chuẩn Google Search Console, hiển thị đầy đủ thông tin doanh nghiệp và đường dẫn danh mục ngay trên trang tìm kiếm.</p>
          <div class="serp-pills">
            <span>sitemap.xml tự động</span>
            <span>robots.txt chuẩn</span>
            <span>OpenGraph Zalo/FB</span>
            <span>GA4 Analytics</span>
          </div>
        </div>
      </article>

      <!-- Specimen 3: Real-time Lead Notification -->
      <article class="specimen reveal">
        <div>
          <div class="specimen-top">
            <span>TIÊU CHUẨN 03 · REALTIME WEBHOOK</span>
            <span class="specimen-tag">Tích hợp sẵn</span>
          </div>
          <h3>Khách vừa gửi biểu mẫu — điện thoại nhận thông báo ngay</h3>
          <p>Kết nối trực tiếp biểu mẫu đặt hàng, đặt lịch hẹn về Telegram của bạn và đội ngũ tư vấn để gọi lại ngay khi khách còn đang xem trang.</p>
        </div>

        <div class="ui-box">
          <div class="lead-head">
            <b>Thông báo yêu cầu tư vấn mới</b>
            <span>Vừa nhận · 0.6s</span>
          </div>
          <dl class="lead-grid">
            <dt>Khách hàng</dt><dd>Trần Quốc Bảo</dd>
            <dt>Liên hệ</dt><dd class="mono">0908 ··· 868 (Zalo)</dd>
            <dt>Hạng mục</dt><dd>Website Bán Hàng + Thanh toán VietQR</dd>
            <dt>Trạng thái</dt><dd style="color:#165B40">Đã lưu CRM &amp; gửi thông báo Telegram</dd>
          </dl>
        </div>
      </article>

      <!-- Specimen 4: Vietnamese Admin CMS -->
      <article class="specimen reveal">
        <div>
          <div class="specimen-top">
            <span>TIÊU CHUẨN 04 · TRANG QUẢN TRỊ TIẾNG VIỆT</span>
            <span class="specimen-tag">Dễ dùng 100%</span>
          </div>
          <h3>Tự chủ hoàn toàn nội dung mà không cần biết kỹ thuật</h3>
          <p>Giao diện quản trị gọn gàng bằng tiếng Việt: nhân sự chỉ mất 2 phút để đăng sản phẩm, sửa bảng giá hoặc viết bài mới trên cả máy tính lẫn điện thoại.</p>
        </div>

        <div class="ui-box">
          <div class="cms-list">
            <div class="cms-row"><b>Quản lý Sản phẩm, Dự án &amp; Bảng giá</b><span class="cms-state">Trực quan</span></div>
            <div class="cms-row"><b>Tự động nén ảnh tải lên sang chuẩn WebP</b><span class="cms-state">Đã kích hoạt</span></div>
            <div class="cms-row"><b>Quản lý danh sách Khách hàng liên hệ</b><span class="cms-state">Theo thời gian thực</span></div>
          </div>
        </div>
      </article>
    </div>

    <!-- Services Index -->
    <div id="dich-vu" class="svc">
      <div class="svc-head reveal">
        <div>
          <span class="eyebrow">Danh mục giải pháp</span>
          <h2 class="h2" style="margin-top:14px">Bốn giải pháp theo đúng <em>mô hình kinh doanh.</em></h2>
        </div>
        <a href="#bao-gia" class="link">Nhận tư vấn chọn giải pháp <span class="arrow">→</span></a>
      </div>

      <div class="svc-table">
        <?php foreach ($services as $i => $svc): ?>
          <div class="svc-row reveal">
            <span class="svc-n"><?= sprintf('%02d', $i + 1) ?></span>
            <h3 class="svc-name"><?= $e($svc['name']) ?></h3>
            <p class="svc-desc"><?= $e($svc['desc']) ?></p>
            <span class="svc-time"><?= $e($svc['time']) ?></span>
            <span class="svc-price"><?= $e($svc['price']) ?></span>
          </div>
        <?php endforeach; ?>
      </div>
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
        if (stageZoomLabel) stageZoomLabel.textContent = 'Mở bản chạy thử ↗';
      } else {
        if (stageLive) stageLive.classList.add('is-hidden');
        stageImg.classList.remove('is-hidden');
        stageImg.src = item.img;
        stageImg.alt = item.title;
        if (stageZoomLabel) stageZoomLabel.textContent = 'Phóng to giao diện';
      }
      if (stageDomain) stageDomain.textContent = item.domain;
      if (stageBadge) stageBadge.textContent = item.badge;
      if (stageTitle) stageTitle.textContent = item.title;
      if (stageMeta) stageMeta.textContent = item.meta;
      if (stageLink) stageLink.href = '/demo/' + item.slug;
      if (stageLiveBtn) {
        if (item.live_url) {
          stageLiveBtn.href = '/preview/' + item.slug;
          stageLiveBtn.classList.remove('is-hidden');
        } else {
          stageLiveBtn.classList.add('is-hidden');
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
