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
$homeIndustries = isset($industries) && is_array($industries) ? $industries : [];
$homeIndustryMap = isset($industryMap) && is_array($industryMap) ? $industryMap : [];

$assetImg = static function (string $url): string {
    if (str_starts_with($url, '/assets/demos/')) {
        return explode('?', $url, 2)[0].'?v=5';
    }
    return $url;
};

// Build 3-Cover Interactive Editorial Hero Catalogue from real DB templates:
// 01 — Spa & Làm đẹp | 02 — Nội thất | 03 — Nha khoa
$sectorSpecs = [
    [
        'num' => '01',
        'sector' => 'Spa & Làm đẹp',
        'short' => 'Spa & Làm đẹp',
        'patterns' => ['lumea', 'luméa', 'spa', 'lam-dep', 'làm đẹp', 'beauty', 'my-pham', 'mỹ phẩm', 'salon', 'tham-my', 'thẩm mỹ'],
        'exclude' => ['nha-khoa', 'nha khoa', 'dental', 'dentist'],
        'fallback_img' => '/assets/demos/demo-landing.png?v=5',
    ],
    [
        'num' => '02',
        'sector' => 'Nội thất',
        'short' => 'Nội thất',
        'patterns' => ['an-nhien', 'an nhiên', 'noi-that', 'nội thất', 'nep', 'nếp', 'kien-truc', 'kiến trúc', 'vesta', 'khoi', 'khối', 'interior'],
        'exclude' => [],
        'fallback_img' => '/assets/demos/demo-corporate.png?v=5',
    ],
    [
        'num' => '03',
        'sector' => 'Nha khoa',
        'short' => 'Nha khoa',
        'patterns' => ['oris', 'nha-khoa', 'nha khoa', 'lumina', 'dental', 'phong-kham', 'phòng khám', 'clinic', 'y-te'],
        'exclude' => [],
        'fallback_img' => '/assets/demos/demo-landing.png?v=5',
    ],
];

$heroCovers = [];
$usedDemoIds = [];
foreach ($sectorSpecs as $spec) {
    $matched = null;
    foreach ($demos as $dm) {
        $did = (int) ($dm['id'] ?? 0);
        if (isset($usedDemoIds[$did])) {
            continue;
        }
        $hay = mb_strtolower(
            (string) ($dm['industry_slug'] ?? '').' '.
            (string) ($dm['slug'] ?? '').' '.
            (string) ($dm['title'] ?? '').' '.
            (string) ($dm['tagline'] ?? ''),
            'UTF-8'
        );
        $blocked = false;
        foreach ($spec['exclude'] as $ex) {
            if (mb_strpos($hay, $ex, 0, 'UTF-8') !== false) {
                $blocked = true;
                break;
            }
        }
        if ($blocked) {
            continue;
        }
        foreach ($spec['patterns'] as $pat) {
            if (mb_strpos($hay, $pat, 0, 'UTF-8') !== false) {
                $matched = $dm;
                break 2;
            }
        }
    }
    if ($matched === null) {
        foreach ($demos as $dm) {
            $did = (int) ($dm['id'] ?? 0);
            if (! isset($usedDemoIds[$did])) {
                $matched = $dm;
                break;
            }
        }
    }
    if ($matched !== null) {
        $usedDemoIds[(int) ($matched['id'] ?? 0)] = true;
        $m = Helpers::demoMedia($matched);
        $slug = (string) ($matched['slug'] ?? '');
        $title = (string) ($matched['title'] ?? $spec['sector']);
        $demoHref = $m['live_url'] !== '' ? '/preview/'.$slug : '/demo/'.$slug;
        $heroCovers[] = [
            'num' => $spec['num'],
            'sector' => $spec['sector'],
            'short' => $spec['short'],
            'title' => $title,
            'slug' => $slug,
            'price_html' => Helpers::renderPublicPrice((string) ($matched['price_label'] ?? '')),
            'price_text' => Helpers::publicPriceLabel((string) ($matched['price_label'] ?? '')),
            'img' => $m['img'],
            'fallback' => $m['fallback'],
            'auto_live' => $m['auto_live'],
            'live_url' => $m['live_url'],
            'demo_href' => $demoHref,
            'detail_href' => '/demo/'.$slug,
            'has_live' => $m['live_url'] !== '',
        ];
    } else {
        $heroCovers[] = [
            'num' => $spec['num'],
            'sector' => $spec['sector'],
            'short' => $spec['short'],
            'title' => 'Mẫu giao diện '.$spec['sector'],
            'slug' => '',
            'price_html' => Helpers::renderPublicPrice(''),
            'price_text' => 'Liên hệ báo giá',
            'img' => $spec['fallback_img'],
            'fallback' => $spec['fallback_img'],
            'auto_live' => false,
            'live_url' => '',
            'demo_href' => '/demo',
            'detail_href' => '/demo',
            'has_live' => false,
        ];
    }
}

$activeCover = $heroCovers[0];
$firstShowcaseImg = $heroCovers[0]['img'] ?? '/assets/demos/demo-corporate.png?v=5';
$firstShowcaseFallback = $heroCovers[0]['fallback'] ?? '/assets/demos/demo-corporate.png?v=5';

$steps = [
    ['out' => 'Báo giá rõ ràng', 'title' => 'Chốt mẫu & yêu cầu', 'desc' => 'Chọn mẫu hoặc gửi ý tưởng, thống nhất rõ phạm vi tính năng và phương án thực hiện.'],
    ['out' => 'Đường dẫn chạy thử', 'title' => 'Thiết kế & lập trình', 'desc' => 'Hoàn thiện giao diện máy tính, điện thoại và gửi bản chạy thật để bạn kiểm tra.'],
    ['out' => 'Bảo mật & tìm kiếm', 'title' => 'Cấu hình hạ tầng', 'desc' => 'Đấu nối tên miền, bố trí hạ tầng lưu trữ ổn định, chứng chỉ bảo mật và cấu trúc tìm kiếm.'],
    ['out' => 'Quản trị & bảo trì', 'title' => 'Bàn giao & đồng hành', 'desc' => 'Bàn giao tài khoản quản trị tiếng Việt, hướng dẫn 1–1, trực tiếp lưu trữ vận hành và bảo trì 12 tháng.'],
];

// Prepare real package feature comparison matrix rows (strictly from DB $packages)
$pkgFeaturesList = [];
$maxPkgFeatures = 0;
foreach ($packages as $pIdx => $pkg) {
    $fList = Helpers::decodeStringList((string) ($pkg['features_json'] ?? ''));
    $pkgFeaturesList[$pIdx] = $fList;
    if (count($fList) > $maxPkgFeatures) {
        $maxPkgFeatures = count($fList);
    }
}
$maxPkgFeatures = min($maxPkgFeatures, 6);
$featureRowLabels = [
    'Phạm vi giao diện',
    'Hiển thị & trải nghiệm',
    'Tính năng & tích hợp',
    'Quản trị & tìm kiếm',
    'Lưu trữ & bảo trì',
    'Hỗ trợ mở rộng',
];
?>

<!-- ======================================================================
     03. EDITORIAL CATALOGUE HERO (70% / 15% / 15% Interactive 3-Cover)
     ====================================================================== -->
<section class="hero-cat">
  <div class="wrap">
    <div class="hero-cat-head">
      <h1 class="hero-cat-title">Website của bạn sẽ trông thế nào?</h1>
      <p class="hero-cat-guide">Chọn ngành của bạn để xem giao diện và dùng thử.</p>
    </div>

    <!-- Mobile 3-Sector Selector Buttons (<= 768px) -->
    <div class="cat-mob-tabs" role="tablist" aria-label="Chọn ngành xem mẫu">
      <?php foreach ($heroCovers as $idx => $cv): ?>
        <button
          type="button"
          role="tab"
          aria-selected="<?= $idx === 0 ? 'true' : 'false' ?>"
          data-cat-idx="<?= $idx ?>"
          class="cat-mob-tab <?= $idx === 0 ? 'is-active' : '' ?>"
        >
          <span><?= $e($cv['num']) ?></span>
          <b><?= $e($cv['short']) ?></b>
        </button>
      <?php endforeach; ?>
    </div>

    <!-- Desktop 70% / 15% / 15% Accordion Catalogue (No Auto-Slide) -->
    <div class="cat-stage" id="heroCatalogue">
      <?php foreach ($heroCovers as $idx => $cv): ?>
        <div
          role="button"
          tabindex="0"
          aria-expanded="<?= $idx === 0 ? 'true' : 'false' ?>"
          aria-label="<?= $e($cv['num'].' — '.$cv['sector'].': '.$cv['title']) ?>"
          data-cat-cover="<?= $idx ?>"
          class="cat-cover <?= $idx === 0 ? 'is-active' : '' ?>"
        >
          <span class="sv-fold" aria-hidden="true">SyncViet · <?= $e($cv['num']) ?></span>

          <div class="cat-cover-media">
            <?php if ($cv['auto_live'] && $cv['live_url'] !== ''): ?>
              <?= Helpers::renderLiveShot($cv['live_url'], $idx === 0, $cv['fallback']) ?>
            <?php else: ?>
              <img
                src="<?= $e($cv['img']) ?>"
                data-fallback="<?= $e($cv['fallback']) ?>"
                alt="<?= $e($cv['title']) ?>"
                loading="<?= $idx === 0 ? 'eager' : 'lazy' ?>"
                decoding="async"
              >
            <?php endif; ?>
          </div>

          <!-- Collapsed 15% Vertical Spine -->
          <div class="cat-spine" aria-hidden="true">
            <span class="cat-spine-num"><?= $e($cv['num']) ?></span>
            <span class="cat-spine-label"><?= $e($cv['num'].' — '.$cv['sector']) ?></span>
            <span class="cat-spine-cta">+</span>
          </div>

          <!-- Active 70% Subtle Sector Tag -->
          <span class="cat-cover-tag" aria-hidden="true">
            <b><?= $e($cv['num']) ?></b>
            <span><?= $e($cv['sector']) ?></span>
          </span>
        </div>
      <?php endforeach; ?>
    </div>

    <!-- Active Catalogue Details & Actions Bar -->
    <div class="cat-bar">
      <div class="cat-bar-meta">
        <span id="heroCatIdx" class="cat-bar-idx"><?= $e($activeCover['num']) ?> — <?= $e($activeCover['sector']) ?></span>
        <a id="heroCatTitle" href="<?= $e($activeCover['detail_href']) ?>" class="cat-bar-title"><?= $e($activeCover['title']) ?></a>
      </div>

      <div class="cat-bar-right">
        <div id="heroCatPrice" class="cat-bar-price"><?= $activeCover['price_html'] ?></div>
        <div class="cat-bar-actions">
          <a
            id="heroCatDemoBtn"
            href="<?= $e($activeCover['demo_href']) ?>"
            <?= $activeCover['has_live'] ? 'target="_blank" rel="noopener noreferrer"' : '' ?>
            class="btn btn-ghost"
          >Xem demo ↗</a>
          <button
            type="button"
            id="heroCatPickBtn"
            onclick="selectQuoteDemo('<?= $e(addslashes($activeCover['title'])) ?>', '<?= $e($activeCover['slug']) ?>')"
            class="btn btn-brand"
          >Chọn mẫu này <span class="arrow">→</span></button>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ======================================================================
     04. WEBSITE TEMPLATE LIBRARY (#kho-demo — Frameless Editorial Gallery)
     ====================================================================== -->
<section id="kho-demo" class="sec">
  <div class="wrap">
    <div class="sec-head">
      <div>
        <span class="eyebrow">Kho giao diện website</span>
        <h2 class="h2">Thư viện <em><?= (int) $totalDemos ?> mẫu</em> thực tế theo ngành.</h2>
      </div>
      <p class="lead">Tất cả giao diện đều tùy biến màu sắc, bố cục và tính năng theo thương hiệu riêng — xem bản chạy thử trực tiếp trước khi chọn.</p>
    </div>

    <?php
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
          'categoryLabel' => 'Loại website',
          'items' => $homeFilterItems,
          'active' => 'all',
          'industryEnabled' => $homeIndustries !== [],
          'industryLabel' => 'Ngành nghề',
          'industryItems' => $homeIndustryItems,
          'activeIndustry' => 'all',
          'priceEnabled' => true,
          'priceLabel' => 'Khoảng giá',
          'priceItems' => Helpers::demoPriceFilterOptions(),
          'activePrice' => 'all',
          'searchEnabled' => true,
          'searchPlaceholder' => 'Tìm theo ngành (spa, nội thất, nha khoa...)',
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
          $indLabel = ($indSlug !== '' && isset($homeIndustryMap[$indSlug])) ? $homeIndustryMap[$indSlug] : Helpers::demoCategoryLabel($catCode);
          $slug = (string) $demo['slug'];
          $priceNum = Helpers::extractPriceAmount((string) ($demo['price_label'] ?? ''));
          $searchHaystack = mb_strtolower(trim(
              (string) ($demo['title'] ?? '').' '.
              (string) ($demo['tagline'] ?? '').' '.
              (string) ($demo['summary'] ?? '').' '.
              Helpers::demoCategoryLabel($catCode).' '.
              $indLabel
          ), 'UTF-8');
          $demoLink = $liveUrl !== '' ? '/preview/'.$slug : '/demo/'.$slug;
        ?>
        <article
          data-category="<?= $e($catCode) ?>"
          data-industry="<?= $e($indSlug) ?>"
          data-price="<?= $priceNum !== null ? $priceNum : -1 ?>"
          data-order="<?= (int) $demoIdx ?>"
          data-search="<?= $e($searchHaystack) ?>"
          class="demo demo-card"
        >
          <a
            href="<?= $e($demoLink) ?>"
            <?= $liveUrl !== '' ? 'target="_blank" rel="noopener noreferrer"' : '' ?>
            class="demo-thumb"
          >
            <span class="sv-fold-sm" aria-hidden="true"></span>
            <?php if ($media['auto_live']): ?>
              <?= Helpers::renderLiveShot($liveUrl, false, $media['fallback']) ?>
            <?php else: ?>
              <img
                src="<?= $e($thumb) ?>"
                data-fallback="<?= $e($media['fallback']) ?>"
                alt="<?= $e((string) $demo['title']) ?>"
                loading="lazy"
                decoding="async"
              >
            <?php endif; ?>
          </a>

          <div class="demo-body">
            <div class="demo-meta">
              <div class="demo-meta-l">
                <span class="demo-cat"><?= $e($indLabel) ?></span>
                <?php if ($indLabel !== Helpers::demoCategoryLabel($catCode)): ?>
                  <span class="demo-ind"><?= $e(Helpers::demoCategoryLabel($catCode)) ?></span>
                <?php endif; ?>
              </div>
              <?php if (! empty($demo['delivery_time'])): ?>
                <span class="mono"><?= $e((string) $demo['delivery_time']) ?></span>
              <?php endif; ?>
            </div>

            <a href="/demo/<?= $e($slug) ?>" class="demo-title"><?= $e((string) $demo['title']) ?></a>

            <div class="demo-foot">
              <div class="demo-foot-in">
                <b class="demo-price"><?= Helpers::renderPublicPrice((string) ($demo['price_label'] ?? '')) ?></b>
                <div class="demo-actions">
                  <a
                    href="<?= $e($demoLink) ?>"
                    <?= $liveUrl !== '' ? 'target="_blank" rel="noopener noreferrer"' : '' ?>
                    class="primary-act"
                  >Xem demo ↗</a>
                  <button type="button" onclick="selectQuoteDemo('<?= $e(addslashes((string) $demo['title'])) ?>', '<?= $e($slug) ?>')">Chọn mẫu</button>
                </div>
              </div>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>

    <div id="homeDemoEmpty" class="empty hidden" style="margin-top:20px">
      <b>Chưa tìm thấy mẫu phù hợp với bộ lọc này</b>
      <p>Bạn có thể xóa bộ lọc để xem toàn bộ kho mẫu hoặc gửi yêu cầu thiết kế riêng theo ngành của bạn.</p>
      <div class="row">
        <button type="button" onclick="window.svResetFilter && window.svResetFilter('homeDemoFilter')" class="btn btn-ghost">Xem tất cả mẫu</button>
        <a href="#bao-gia" class="btn btn-brand">Đặt thiết kế riêng <span class="arrow">→</span></a>
      </div>
    </div>

    <?php if ((int) $totalDemos > count($demos)): ?>
      <div class="gallery-more">
        <p>Đang hiển thị <strong><?= count($demos) ?> mẫu tiêu biểu</strong> trong thư viện <strong><?= (int) $totalDemos ?> giao diện</strong>.</p>
        <a href="/demo" class="btn btn-primary">Xem toàn bộ kho mẫu (<?= (int) $totalDemos ?>) <span class="arrow">→</span></a>
      </div>
    <?php endif; ?>
  </div>
</section>

<!-- ======================================================================
     05-A. DỊCH VỤ SỬA CHỮA WEBSITE (Horizontal Band)
     ====================================================================== -->
<section id="sua-web" class="fix-strip">
  <div class="wrap fix-strip-in">
    <div class="fix-strip-copy">
      <span class="fix-strip-label">Dịch vụ sửa lỗi &amp; nâng cấp website có sẵn</span>
      <h2>Đang có trang web bị lỗi hiển thị, vỡ bố cục di động hoặc cần làm mới?</h2>
      <p>Nhận khắc phục lỗi kỹ thuật, nâng cấp giao diện điện thoại và tích hợp thanh toán tự động SePay · VietQR · báo đơn Telegram.</p>
    </div>
    <div class="fix-strip-cta">
      <button type="button" onclick="selectFixWebService()" class="btn btn-jade">Gửi trang cần sửa <span class="arrow">→</span></button>
      <?php if ($zaloObf !== ''): ?>
        <button type="button" data-sv-zalo="<?= $e($zaloObf) ?>" class="btn btn-outline-light"><?= Helpers::brandIcon('zalo', 18) ?><span>Nhắn Zalo ↗</span></button>
      <?php endif; ?>
    </div>
  </div>
</section>

<!-- ======================================================================
     05-B. BẢNG GIÁ DỊCH VỤ (Comparison Table Desktop · Accordion Mobile)
     ====================================================================== -->
<section id="bang-gia" class="sec">
  <div class="wrap">
    <div class="sec-head">
      <div>
        <span class="eyebrow">Bảng giá dịch vụ</span>
        <h2 class="h2">So sánh rõ ràng từng gói triển khai.</h2>
      </div>
      <p class="lead">Chi phí minh bạch theo đúng nhu cầu thực tế — đã bao gồm hạ tầng lưu trữ và bảo trì kỹ thuật 12 tháng.</p>
    </div>

    <!-- Desktop Professional Comparison Table -->
    <div class="cmp-table-wrap">
      <table class="cmp-table">
        <thead>
          <tr>
            <th>Hạng mục so sánh</th>
            <?php foreach ($packages as $pkg): ?>
              <?php
                $isPop = ! empty($pkg['is_popular']);
                $badgeText = $isPop ? 'Phổ biến nhất' : trim((string) ($pkg['badge'] ?? ''));
              ?>
              <th class="<?= $isPop ? 'cmp-col-pop' : '' ?>">
                <?php if ($badgeText !== ''): ?>
                  <span class="cmp-pkg-badge <?= $isPop ? '' : 'is-muted' ?>"><?= $e($badgeText) ?></span>
                <?php endif; ?>
                <span class="cmp-pkg-name"><?= $e((string) $pkg['name']) ?></span>
                <div class="cmp-pkg-price"><?= Helpers::renderPublicPrice((string) ($pkg['price_display'] ?? '')) ?></div>
                <?php if (! empty($pkg['billing_note'])): ?>
                  <p class="cmp-pkg-note"><?= $e((string) $pkg['billing_note']) ?></p>
                <?php endif; ?>
              </th>
            <?php endforeach; ?>
          </tr>
        </thead>
        <tbody>
          <tr class="cmp-desc-row">
            <td><strong>Phù hợp cho</strong></td>
            <?php foreach ($packages as $pkg): ?>
              <td class="<?= ! empty($pkg['is_popular']) ? 'cmp-col-pop' : '' ?>"><?= $e((string) $pkg['description']) ?></td>
            <?php endforeach; ?>
          </tr>

          <?php for ($fi = 0; $fi < $maxPkgFeatures; $fi++): ?>
            <tr>
              <td><strong><?= $e($featureRowLabels[$fi] ?? ('Quyền lợi #'.($fi + 1))) ?></strong></td>
              <?php foreach ($packages as $pIdx => $pkg): ?>
                <?php $featVal = $pkgFeaturesList[$pIdx][$fi] ?? ''; ?>
                <td class="<?= ! empty($pkg['is_popular']) ? 'cmp-col-pop' : '' ?>">
                  <?php if ($featVal !== ''): ?>
                    <span class="cmp-feat-cell"><?= $e($featVal) ?></span>
                  <?php else: ?>
                    <span class="cmp-feat-empty">—</span>
                  <?php endif; ?>
                </td>
              <?php endforeach; ?>
            </tr>
          <?php endfor; ?>
        </tbody>
        <tfoot>
          <tr>
            <td>Lưu trữ &amp; bảo trì kỹ thuật 12 tháng do SyncViet trực tiếp vận hành.</td>
            <?php foreach ($packages as $pkg): ?>
              <?php $isPop = ! empty($pkg['is_popular']); ?>
              <td class="<?= $isPop ? 'cmp-col-pop' : '' ?>">
                <button
                  type="button"
                  onclick="selectQuotePackage('<?= $e(addslashes((string) $pkg['name'])) ?>')"
                  class="btn btn-block <?= $isPop ? 'btn-brand' : 'btn-primary' ?>"
                >Chọn gói này <span class="arrow">→</span></button>
              </td>
            <?php endforeach; ?>
          </tr>
        </tfoot>
      </table>
    </div>

    <!-- Mobile Expandable Package Accordions -->
    <div class="pkg-acc-list">
      <?php foreach ($packages as $pIdx => $pkg): ?>
        <?php
          $isPop = ! empty($pkg['is_popular']);
          $badgeText = $isPop ? 'Phổ biến nhất' : trim((string) ($pkg['badge'] ?? ''));
          $fList = $pkgFeaturesList[$pIdx] ?? [];
        ?>
        <details class="pkg-acc <?= $isPop ? 'is-pop' : '' ?>" <?= $isPop || $pIdx === 0 ? 'open' : '' ?>>
          <summary>
            <div class="pkg-acc-h">
              <?php if ($badgeText !== ''): ?>
                <span class="cmp-pkg-badge <?= $isPop ? '' : 'is-muted' ?>" style="margin-bottom:4px"><?= $e($badgeText) ?></span>
              <?php endif; ?>
              <b><?= $e((string) $pkg['name']) ?></b>
              <div class="cmp-pkg-price"><?= Helpers::renderPublicPrice((string) ($pkg['price_display'] ?? '')) ?></div>
            </div>
            <span class="pkg-acc-tog" aria-hidden="true"></span>
          </summary>
          <div class="pkg-acc-body">
            <?php if (! empty($pkg['billing_note'])): ?>
              <p class="cmp-pkg-note"><?= $e((string) $pkg['billing_note']) ?></p>
            <?php endif; ?>
            <p class="pkg-acc-desc"><?= $e((string) $pkg['description']) ?></p>
            <ul class="pkg-acc-feats">
              <?php foreach ($fList as $fv): ?>
                <li><?= $e($fv) ?></li>
              <?php endforeach; ?>
            </ul>
            <button type="button" onclick="selectQuotePackage('<?= $e(addslashes((string) $pkg['name'])) ?>')" class="btn btn-block <?= $isPop ? 'btn-brand' : 'btn-primary' ?>">Chọn gói này <span class="arrow">→</span></button>
          </div>
        </details>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ======================================================================
     05-C. CÔNG CỤ DỰ TOÁN (Split Workbench · Existing Logic Intact)
     ====================================================================== -->
<section id="uoc-tinh-chi-phi" class="sec sec-ruled">
  <div class="wrap">
    <div class="sec-head">
      <div>
        <span class="eyebrow">Công cụ dự toán</span>
        <h2 class="h2">Tự chọn loại website &amp; tính năng tích hợp.</h2>
      </div>
      <p class="lead">Tích chọn các hạng mục cần thiết bên trái — bảng dự toán bên phải cập nhật trực tiếp tiến độ và phạm vi bàn giao.</p>
    </div>

    <div class="calc">
      <div>
        <div class="calc-block">
          <p class="calc-label">Bước 01 — Chọn loại hình website</p>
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
          <p class="calc-label">Bước 02 — Tính năng tích hợp thêm</p>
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

      <!-- Live Estimator Sheet -->
      <div class="calc-sum">
        <span class="sv-fold-sm" style="position:absolute;top:0;right:0" aria-hidden="true"></span>
        <div class="proposal-head">
          <span>Bảng dự toán cấu hình</span>
          <span class="proposal-badge">Gói theo năm</span>
        </div>

        <p class="calc-total-label">Chi phí triển khai</p>
        <p id="calcTotalDisplay" class="calc-total">Liên hệ nhận báo giá</p>
        <p class="calc-days">Tiến độ dự kiến: <b id="calcDaysDisplay">~6 ngày làm việc</b></p>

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

        <button type="button" id="applyCalcQuoteBtn" class="btn btn-brand btn-block">Gửi cấu hình này nhận báo giá <span class="arrow">→</span></button>
      </div>
    </div>
  </div>
</section>

<!-- ======================================================================
     05-D. QUY TRÌNH LÀM VIỆC (Connected 4-Step Progress Track)
     ====================================================================== -->
<section id="quy-trinh" class="sec sec-ruled">
  <div class="wrap">
    <div class="sec-head">
      <div>
        <span class="eyebrow">Quy trình làm việc</span>
        <h2 class="h2">Bốn bước rõ ràng, nghiệm thu xong mới tất toán.</h2>
      </div>
      <p class="lead">Trao đổi trực tiếp 1–1 cùng kỹ sư phụ trách dự án từ lúc chốt mẫu đến khi bàn giao vận hành.</p>
    </div>

    <div class="timeline">
      <?php foreach ($steps as $i => $st): ?>
        <div class="tl-step">
          <div class="tl-node">
            <span class="tl-num"><?= sprintf('%02d', $i + 1) ?></span>
            <span class="tl-out"><?= $e($st['out']) ?></span>
          </div>
          <h3><?= $e($st['title']) ?></h3>
          <p><?= $e($st['desc']) ?></p>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ======================================================================
     05-E. TIÊU CHUẨN BÀN GIAO (Interactive List + Live Preview Panel)
     ====================================================================== -->
<section id="nang-luc" class="sec sec-ruled">
  <div class="wrap">
    <div class="sec-head">
      <div>
        <span class="eyebrow">Tiêu chuẩn bàn giao</span>
        <h2 class="h2">Bốn tiêu chuẩn cài đặt sẵn trên mọi website.</h2>
      </div>
      <p class="lead">Chọn từng hạng mục bên trái để xem minh họa thực tế cách hệ thống vận hành sau bàn giao.</p>
    </div>

    <div class="std-grid">
      <div class="std-list" role="tablist" aria-label="Tiêu chuẩn bàn giao">
        <button type="button" role="tab" aria-selected="true" data-std-tab="0" class="std-item is-active">
          <div class="std-item-top">
            <span class="std-item-idx">01</span>
            <span class="std-item-tag">Di động &amp; chốt đơn</span>
          </div>
          <h3>Bố cục rõ ràng, dễ xem trên điện thoại</h3>
          <p>Ưu tiên trải nghiệm cho hơn 80% khách truy cập bằng điện thoại — nút gọi, Zalo và đặt hàng luôn đúng tầm tay.</p>
        </button>

        <button type="button" role="tab" aria-selected="false" data-std-tab="1" class="std-item">
          <div class="std-item-top">
            <span class="std-item-idx">02</span>
            <span class="std-item-tag">Cấu trúc Google</span>
          </div>
          <h3>Chuẩn cấu trúc tìm kiếm Google từ gốc</h3>
          <p>Tự động xuất sơ đồ trang, dữ liệu có cấu trúc, thẻ tiêu đề và ảnh chia sẻ chuẩn kích thước cho Zalo &amp; Facebook.</p>
        </button>

        <button type="button" role="tab" aria-selected="false" data-std-tab="2" class="std-item">
          <div class="std-item-top">
            <span class="std-item-idx">03</span>
            <span class="std-item-tag">Thông báo tức thì</span>
          </div>
          <h3>Báo đơn &amp; khách mới về điện thoại ngay lập tức</h3>
          <p>Khách vừa gửi biểu mẫu tư vấn hoặc đặt hàng là tin nhắn báo ngay về Telegram / Zalo để bạn phản hồi kịp lúc.</p>
        </button>

        <button type="button" role="tab" aria-selected="false" data-std-tab="3" class="std-item">
          <div class="std-item-top">
            <span class="std-item-idx">04</span>
            <span class="std-item-tag">Quản trị tiếng Việt</span>
          </div>
          <h3>Chủ động sửa nội dung &amp; giá trong 2 phút</h3>
          <p>Giao diện quản trị tiếng Việt gọn gàng trên cả máy tính và điện thoại, tự nén ảnh và cập nhật bài viết dễ dàng.</p>
        </button>
      </div>

      <div class="std-stage">
        <div class="std-stage-bar">
          <span id="stdStageLabel">Minh họa · 01 — Trải nghiệm di động</span>
          <b>Mặc định bàn giao</b>
        </div>

        <!-- Panel 0: Mobile Responsive Real Preview -->
        <div class="std-panel is-active" data-std-panel="0">
          <div class="std-mob-demo">
            <div class="std-mob-shot">
              <img src="<?= $e($firstShowcaseImg) ?>" data-fallback="<?= $e($firstShowcaseFallback) ?>" alt="Minh họa giao diện thực tế SyncViet" loading="lazy">
            </div>
            <ul class="std-checklist">
              <li><b>Tương thích 360px – 1920px</b>Không vỡ chữ, không tràn ngang, thao tác một tay tự nhiên.</li>
              <li><b>Nút liên hệ 1 chạm</b>Mở Zalo hoặc gọi trực tiếp không cần sao chép số.</li>
              <li><b>Ảnh tự động tối ưu</b>Tải gọn nhẹ kể cả khi khách truy cập qua 4G.</li>
            </ul>
          </div>
        </div>

        <!-- Panel 1: Google SERP Preview -->
        <div class="std-panel" data-std-panel="1">
          <div class="serp-box">
            <p class="serp-url">https://thuonghieucuaban.vn › san-pham</p>
            <p class="serp-title">Thương Hiệu Chính Hãng — Dịch Vụ &amp; Đặt Lịch Trực Tuyến</p>
            <p class="serp-desc">Trang web hiển thị rõ tiêu đề, mô tả, sơ đồ trang XML và dữ liệu có cấu trúc giúp Google lập chỉ mục đầy đủ từng dịch vụ &amp; bài viết.</p>
            <div class="serp-pills">
              <span>sitemap.xml tự động</span>
              <span>JSON-LD Schema</span>
              <span>Open Graph Zalo/FB</span>
              <span>Google Analytics 4</span>
            </div>
          </div>
        </div>

        <!-- Panel 2: Instant Lead Alert -->
        <div class="std-panel" data-std-panel="2">
          <div class="tg-mock">
            <div class="tg-mock-head">
              <b>Thông báo khách hàng mới từ website</b>
              <span>Gửi tức thì</span>
            </div>
            <dl class="lead-grid">
              <dt>Khách hàng</dt><dd>Trần Quốc Bảo</dd>
              <dt>Điện thoại / Zalo</dt><dd class="mono">0908 ··· 868</dd>
              <dt>Quan tâm</dt><dd>Thiết kế website theo mẫu nội thất</dd>
              <dt>Kênh nhận</dt><dd style="color:var(--brand)">Telegram Bot &amp; Quản trị hệ thống</dd>
            </dl>
          </div>
        </div>

        <!-- Panel 3: Vietnamese CMS -->
        <div class="std-panel" data-std-panel="3">
          <div class="cms-list">
            <div class="cms-row"><b>Thêm / sửa sản phẩm, dự án &amp; bảng giá</b><span class="cms-state">Tiếng Việt 100%</span></div>
            <div class="cms-row"><b>Hẹn giờ tự động đăng bài viết chuẩn tìm kiếm</b><span class="cms-state">Tích hợp sẵn</span></div>
            <div class="cms-row"><b>Quản lý danh sách khách hàng &amp; trạng thái tư vấn</b><span class="cms-state">Theo dõi trực tiếp</span></div>
            <div class="cms-row"><b>Sao lưu định kỳ &amp; bảo mật tài khoản quản trị 2FA</b><span class="cms-state">SyncViet vận hành</span></div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ======================================================================
     05-F. KIẾN THỨC (Magazine Layout: 1 Large Featured + 2 Small Stacked)
     ====================================================================== -->
<?php if ($posts !== []): ?>
<section id="kien-thuc" class="sec sec-ruled">
  <div class="wrap">
    <div class="sec-head">
      <div>
        <span class="eyebrow">Kiến thức &amp; góc nhìn</span>
        <h2 class="h2">Kinh nghiệm làm website &amp; tối ưu chuyển đổi.</h2>
      </div>
      <p class="lead"><a href="/bai-viet" class="link">Xem tất cả bài viết <span class="arrow">→</span></a></p>
    </div>

    <?php
      $leadPost = $posts[0];
      $sidePosts = array_slice($posts, 1, 2);
    ?>
    <div class="mag-grid">
      <article class="mag-lead">
        <?php if (! empty($leadPost['cover_url'])): ?>
          <a href="/bai-viet/<?= $e((string) $leadPost['slug']) ?>" class="mag-lead-thumb">
            <img src="<?= $e($assetImg((string) $leadPost['cover_url'])) ?>" data-fallback="/assets/demos/demo-corporate.png?v=5" alt="<?= $e((string) $leadPost['title']) ?>" loading="lazy" decoding="async">
          </a>
        <?php endif; ?>
        <div class="mag-lead-body">
          <p class="post-meta"><b><?= $e((string) $leadPost['category']) ?></b> · <?= $e(Helpers::formatDate((string) ($leadPost['published_at'] ?: $leadPost['created_at']))) ?></p>
          <a href="/bai-viet/<?= $e((string) $leadPost['slug']) ?>" class="mag-lead-title"><?= $e((string) $leadPost['title']) ?></a>
          <p class="mag-lead-sum"><?= $e((string) $leadPost['excerpt']) ?></p>
        </div>
      </article>

      <?php if ($sidePosts !== []): ?>
        <div class="mag-side">
          <?php foreach ($sidePosts as $sp): ?>
            <article class="mag-item">
              <?php if (! empty($sp['cover_url'])): ?>
                <a href="/bai-viet/<?= $e((string) $sp['slug']) ?>" class="mag-item-thumb">
                  <img src="<?= $e($assetImg((string) $sp['cover_url'])) ?>" data-fallback="/assets/demos/demo-landing.png?v=5" alt="<?= $e((string) $sp['title']) ?>" loading="lazy" decoding="async">
                </a>
              <?php endif; ?>
              <div>
                <p class="post-meta"><b><?= $e((string) $sp['category']) ?></b> · <?= $e(Helpers::formatDate((string) ($sp['published_at'] ?: $sp['created_at']))) ?></p>
                <a href="/bai-viet/<?= $e((string) $sp['slug']) ?>" class="mag-item-title"><?= $e((string) $sp['title']) ?></a>
                <p class="mag-item-sum"><?= $e((string) $sp['excerpt']) ?></p>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ======================================================================
     05-G. LIÊN HỆ & BIỂU MẪU BÁO GIÁ TỰ ĐỘNG ĐIỀN MẪU (#bao-gia)
     ====================================================================== -->
<section id="bao-gia" class="sec sec-ruled">
  <div class="wrap">
    <div class="contact">
      <div>
        <span class="eyebrow">Liên hệ triển khai</span>
        <h2 class="h2">Gửi mẫu bạn chọn hoặc trang web cần nâng cấp.</h2>
        <p class="lead">Trao đổi trực tiếp với kỹ sư SyncViet để nhận phương án thiết kế và báo giá cụ thể.</p>

        <ul class="ctl">
          <?php if ($hotlineObf !== ''): ?>
            <li><span class="ch-lbl"><?= Helpers::brandIcon('phone', 18) ?><span>Điện thoại trực tiếp</span></span><button type="button" data-sv-tel="<?= $e($hotlineObf) ?>" style="font-weight:600;color:var(--brand)"><span class="tel-lbl">Bấm để hiện số &amp; gọi</span></button></li>
          <?php endif; ?>
          <?php if ($zaloObf !== ''): ?>
            <li><span class="ch-lbl"><?= Helpers::brandIcon('zalo', 18) ?><span>Zalo kỹ thuật 1–1</span></span><button type="button" data-sv-zalo="<?= $e($zaloObf) ?>" style="font-weight:600;color:#0068FF">Nhắn Zalo trực tiếp ↗</button></li>
          <?php endif; ?>
          <?php if ($telegram !== ''): ?>
            <li><span class="ch-lbl"><?= Helpers::brandIcon('telegram', 18) ?><span>Telegram</span></span><a href="https://t.me/<?= $e($telegram) ?>" target="_blank" rel="noopener noreferrer">@<?= $e($telegram) ?> ↗</a></li>
          <?php endif; ?>
          <?php if ($email !== ''): ?>
            <li><span class="ch-lbl"><?= Helpers::brandIcon('email', 18) ?><span>Thư điện tử</span></span><a href="mailto:<?= $e($email) ?>"><?= $e($email) ?></a></li>
          <?php endif; ?>
        </ul>

        <div class="social-proof">
          <p class="social-proof-label">Kênh chính thức</p>
          <div class="social-proof-grid">
            <a href="https://www.tiktok.com/@sync.vit" target="_blank" rel="noopener noreferrer" class="social-card">
              <span class="social-ava">
                <img src="/assets/icons/syncviet-avatar.png?v=1" alt="SyncViet TikTok" width="44" height="44" loading="lazy">
                <span class="social-badge"><?= Helpers::brandIcon('tiktok', 18) ?></span>
              </span>
              <span class="social-meta">
                <b>TikTok SyncViet</b>
                <small>@sync.vit ↗</small>
              </span>
            </a>

            <a href="https://www.facebook.com/profile.php?id=61595115157925&amp;locale=vi_VN" target="_blank" rel="noopener noreferrer" class="social-card">
              <span class="social-ava">
                <img src="/assets/icons/syncviet-avatar.png?v=1" alt="SyncViet Facebook" width="44" height="44" loading="lazy">
                <span class="social-badge"><?= Helpers::brandIcon('facebook', 18) ?></span>
              </span>
              <span class="social-meta">
                <b>Facebook SyncViet</b>
                <small>Trang chính thức ↗</small>
              </span>
            </a>
          </div>
        </div>

        <div class="faq">
          <h3>Câu hỏi thường gặp</h3>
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
            <p>SyncViet trực tiếp quản lý hạ tầng lưu trữ, sao lưu dữ liệu định kỳ, bảo trì kỹ thuật và hỗ trợ nâng cấp khi cần để trang web luôn vận hành ổn định.</p>
          </details>
        </div>
      </div>

      <div class="formcard">
        <h3>Gửi yêu cầu báo giá</h3>
        <p>Mẫu giao diện hoặc gói dịch vụ bạn chọn ở trên sẽ tự động điền vào biểu mẫu này.</p>

        <?php
          $initialService = $preselectedPackage !== '' ? $preselectedPackage : $preselectedDemo;
        ?>
        <div id="quoteActiveChip" class="quote-active-chip <?= $initialService !== '' ? '' : 'hidden' ?>">
          <span>Đang chọn: <strong id="quoteActiveLabel"><?= $e($initialService) ?></strong></span>
          <button type="button" onclick="clearQuoteSelection()">Bỏ chọn</button>
        </div>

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
              <label for="service_interest">Mẫu giao diện / dịch vụ</label>
              <input id="service_interest" name="service_interest" type="text" maxlength="180" value="<?= $e($initialService) ?>" placeholder="VD: Làm theo mẫu / Sửa trang có sẵn" toolparamdescription="Mẫu giao diện hoặc hạng mục dịch vụ quan tâm" class="input">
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
            <label for="message">Ghi chú (hoặc dán đường dẫn trang cần sửa)</label>
            <textarea id="message" name="message" rows="3" maxlength="2000" placeholder="Ngành nghề, yêu cầu riêng hoặc đường dẫn trang web hiện tại..." class="input"></textarea>
          </div>

          <button type="submit" class="btn btn-brand btn-block">Gửi yêu cầu báo giá <span class="arrow">→</span></button>
        </form>
      </div>
    </div>
  </div>
</section>

<script>
  // 1. Hero 3-Cover Interactive Editorial Catalogue (70% / 15% / 15%, 300ms, NO auto-slide)
  (function () {
    var coversData = <?= json_encode(array_map(static fn (array $c): array => [
        'num' => $c['num'],
        'sector' => $c['sector'],
        'title' => $c['title'],
        'slug' => $c['slug'],
        'price_html' => $c['price_html'],
        'demo_href' => $c['demo_href'],
        'detail_href' => $c['detail_href'],
        'has_live' => $c['has_live'],
    ], $heroCovers), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;

    var coverEls = document.querySelectorAll('[data-cat-cover]');
    var mobTabs = document.querySelectorAll('[data-cat-idx]');
    var idxEl = document.getElementById('heroCatIdx');
    var titleEl = document.getElementById('heroCatTitle');
    var priceEl = document.getElementById('heroCatPrice');
    var demoBtn = document.getElementById('heroCatDemoBtn');
    var pickBtn = document.getElementById('heroCatPickBtn');

    function activateCatalogue(index) {
      var item = coversData[index];
      if (!item) return;
      coverEls.forEach(function (el, i) {
        var on = i === index;
        el.classList.toggle('is-active', on);
        el.setAttribute('aria-expanded', on ? 'true' : 'false');
        if (on) {
          var liveShot = el.querySelector('.sv-live-shot');
          if (liveShot && window.svMountLiveShot) window.svMountLiveShot(liveShot);
        }
      });
      mobTabs.forEach(function (t, i) {
        var on = i === index;
        t.classList.toggle('is-active', on);
        t.setAttribute('aria-selected', on ? 'true' : 'false');
      });
      if (idxEl) idxEl.textContent = item.num + ' — ' + item.sector;
      if (titleEl) {
        titleEl.textContent = item.title;
        titleEl.href = item.detail_href;
      }
      if (priceEl) priceEl.innerHTML = item.price_html;
      if (demoBtn) {
        demoBtn.href = item.demo_href;
        if (item.has_live) {
          demoBtn.target = '_blank';
          demoBtn.rel = 'noopener noreferrer';
        } else {
          demoBtn.removeAttribute('target');
          demoBtn.removeAttribute('rel');
        }
      }
      if (pickBtn) {
        pickBtn.onclick = function () { selectQuoteDemo(item.title, item.slug); };
      }
    }

    coverEls.forEach(function (el) {
      var idx = Number(el.getAttribute('data-cat-cover') || 0);
      el.addEventListener('click', function () { activateCatalogue(idx); });
      el.addEventListener('keydown', function (ev) {
        if (ev.key === 'Enter' || ev.key === ' ') {
          ev.preventDefault();
          activateCatalogue(idx);
        }
      });
    });
    mobTabs.forEach(function (t) {
      t.addEventListener('click', function () {
        activateCatalogue(Number(t.getAttribute('data-cat-idx') || 0));
      });
    });
  })();

  // 2. Interactive Delivery Standards Switcher
  (function () {
    var stdTabs = document.querySelectorAll('[data-std-tab]');
    var stdPanels = document.querySelectorAll('[data-std-panel]');
    var stdLabel = document.getElementById('stdStageLabel');
    var labels = [
      'Minh họa · 01 — Trải nghiệm di động',
      'Minh họa · 02 — Chuẩn tìm kiếm Google',
      'Minh họa · 03 — Báo đơn tức thì',
      'Minh họa · 04 — Quản trị tiếng Việt'
    ];
    stdTabs.forEach(function (tab) {
      tab.addEventListener('click', function () {
        var idx = Number(tab.getAttribute('data-std-tab') || 0);
        stdTabs.forEach(function (t, i) {
          var on = i === idx;
          t.classList.toggle('is-active', on);
          t.setAttribute('aria-selected', on ? 'true' : 'false');
        });
        stdPanels.forEach(function (p, i) {
          p.classList.toggle('is-active', i === idx);
        });
        if (stdLabel && labels[idx]) stdLabel.textContent = labels[idx];
      });
    });
  })();

  // 3. Interactive Estimator Workbench (Preserves Existing Calculation Logic)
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

  function showActiveSelection(text) {
    const chip = document.getElementById('quoteActiveChip');
    const lbl = document.getElementById('quoteActiveLabel');
    if (lbl) lbl.textContent = text;
    if (chip) chip.classList.toggle('hidden', !text);
  }
  function clearQuoteSelection() {
    const inp = document.getElementById('service_interest');
    const slugInp = document.getElementById('quoteDemoSlug');
    if (inp) inp.value = '';
    if (slugInp) slugInp.value = '';
    showActiveSelection('');
  }

  document.getElementById('applyCalcQuoteBtn')?.addEventListener('click', () => {
    const { days } = recalculateEstimate();
    const addons = Array.from(document.querySelectorAll('.calc-addon-cb:checked')).map((cb) => cb.getAttribute('data-addon'));
    const serviceInput = document.getElementById('service_interest');
    const budgetSelect = document.getElementById('budget');
    const msgInput = document.getElementById('message');
    const summaryTitle = 'Báo giá cấu hình: ' + selectedType.name;

    if (serviceInput) serviceInput.value = summaryTitle;
    if (budgetSelect && selectedType.scale) budgetSelect.value = selectedType.scale;
    if (msgInput) {
      msgInput.value = 'Tôi cần nhận báo giá theo cấu hình:\n- Loại hình: ' + selectedType.name
        + '\n- Tiện ích tích hợp: ' + (addons.length ? addons.join(', ') : 'Cơ bản')
        + '\n- Tiến độ dự kiến: ~' + days + ' ngày làm việc.';
    }
    showActiveSelection(summaryTitle);
    document.getElementById('bao-gia')?.scrollIntoView({ behavior: 'smooth' });
    setTimeout(() => document.getElementById('full_name')?.focus({ preventScroll: true }), 450);
  });

  function selectQuotePackage(pkgName) {
    const val = 'Gói: ' + pkgName;
    const input = document.getElementById('service_interest');
    if (input) input.value = val;
    showActiveSelection(val);
    document.getElementById('bao-gia')?.scrollIntoView({ behavior: 'smooth' });
    setTimeout(() => document.getElementById('full_name')?.focus({ preventScroll: true }), 450);
  }

  function selectQuoteDemo(demoTitle, demoSlug) {
    const val = 'Làm trang web theo mẫu: ' + demoTitle;
    const input = document.getElementById('service_interest');
    const slugInput = document.getElementById('quoteDemoSlug');
    if (input) input.value = val;
    if (slugInput) slugInput.value = demoSlug || '';
    showActiveSelection(val);
    document.getElementById('bao-gia')?.scrollIntoView({ behavior: 'smooth' });
    setTimeout(() => document.getElementById('full_name')?.focus({ preventScroll: true }), 450);
  }

  function selectFixWebService() {
    const val = 'Sửa lỗi / Làm mới giao diện & nâng cấp trang có sẵn';
    const input = document.getElementById('service_interest');
    const budgetSelect = document.getElementById('budget');
    const msgInput = document.getElementById('message');
    if (input) input.value = val;
    if (budgetSelect) budgetSelect.value = 'Sửa lỗi / Làm mới giao diện trang có sẵn';
    if (msgInput && !msgInput.value) {
      msgInput.placeholder = 'Dán đường dẫn trang web hoặc mô tả lỗi / phần giao diện cần nâng cấp...';
    }
    showActiveSelection(val);
    document.getElementById('bao-gia')?.scrollIntoView({ behavior: 'smooth' });
    setTimeout(() => document.getElementById('full_name')?.focus({ preventScroll: true }), 450);
  }
</script>
