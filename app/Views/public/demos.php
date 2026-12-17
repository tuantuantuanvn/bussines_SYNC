<?php
/** @var list<array<string, mixed>> $demos */
/** @var string $category */
/** @var string $q */
/** @var int $page */
/** @var int $lastPage */
/** @var int $total */

use SyncViet\Helpers;

$e = static fn (?string $s): string => Helpers::e($s);
$categories = Helpers::demoCategories();
$assetImg = static function (string $url): string {
    if (str_starts_with($url, '/assets/demos/')) {
        return explode('?', $url, 2)[0].'?v=5';
    }
    return $url;
};

$domainBySlug = [
    'aura-commerce-web-ban-hang-thoi-trang' => 'thoitrang-mau.vn',
    'nexahub-cho-san-pham-so-cong-cu-ai' => 'sanphamso-mau.vn',
    'lumina-dental-landing-page-nha-khoa-spa' => 'nhakhoa-mau.vn',
    'vesta-arch-website-kien-truc-noi-that' => 'kientruc-mau.vn',
    'skyline-realty-website-bat-dong-san' => 'batdongsan-mau.vn',
    'bookflow-pro-he-thong-dat-lich-quan-ly' => 'datlich-mau.vn',
];
$domainByCategory = [
    'ecommerce' => 'thoitrang-mau.vn',
    'saas' => 'sanphamso-mau.vn',
    'landing' => 'nhakhoa-mau.vn',
    'corporate' => 'kientruc-mau.vn',
];
?>
<section class="page-head">
  <div class="wrap">
    <span class="eyebrow">Kho mẫu thực tế</span>
    <h1 class="h1">Hệ thống giao diện mẫu cho <em>từng ngành</em> kinh doanh.</h1>
    <p class="lead">Hiện có <strong><?= (int) $total ?> mẫu giao diện</strong> đã chuẩn hóa tốc độ và cấu trúc tìm kiếm. Nhấn vào từng mẫu để xem chi tiết tính năng, chạy thử trực tiếp hoặc yêu cầu tùy biến theo thương hiệu riêng.</p>

    <?php
      $price = isset($price) && is_string($price) ? $price : 'all';
      $catCounts = isset($categoryCounts) && is_array($categoryCounts) ? $categoryCounts : [];
      $buildDemoUrl = static function (string $c, string $p, string $query): string {
          $qs = http_build_query(array_filter([
              'cat' => ($c !== '' && $c !== 'all') ? $c : null,
              'price' => ($p !== '' && $p !== 'all') ? $p : null,
              'q' => $query !== '' ? $query : null,
          ]));

          return '/demo'.($qs !== '' ? '?'.$qs : '');
      };

      $demoFilterItems = [
          [
              'key' => 'all',
              'label' => 'Tất cả ngành',
              'count' => isset($catCounts['all']) ? (int) $catCounts['all'] : null,
              'href' => $buildDemoUrl('all', $price, $q),
          ],
      ];
      foreach ($categories as $code => $label) {
          $demoFilterItems[] = [
              'key' => $code,
              'label' => $label,
              'count' => isset($catCounts[$code]) ? (int) $catCounts[$code] : 0,
              'href' => $buildDemoUrl($code, $price, $q),
          ];
      }

      $demoPriceItems = [];
      foreach (Helpers::demoPriceFilterOptions() as $po) {
          $demoPriceItems[] = [
              'key' => $po['key'],
              'label' => $po['label'],
              'divider' => ! empty($po['divider']),
              'href' => $buildDemoUrl($category, $po['key'], $q),
          ];
      }

      $filterBar = [
          'id' => 'catalogDemoFilter',
          'mode' => 'server',
          'categoryLabel' => 'Danh mục',
          'items' => $demoFilterItems,
          'active' => $category,
          'priceEnabled' => true,
          'priceLabel' => 'Mức giá',
          'priceItems' => $demoPriceItems,
          'activePrice' => $price,
          'searchEnabled' => true,
          'searchAction' => '/demo',
          'searchValue' => $q,
          'searchPlaceholder' => 'Tìm theo ngành hàng, tính năng...',
          'resetUrl' => '/demo',
      ];
      require SYNCVIET_APP.'/Views/components/filter_bar.php';
    ?>
  </div>
</section>

<section class="sec" style="padding-top:clamp(36px,4.5vw,56px)">
  <div class="wrap">
    <?php if ($demos === []): ?>
      <div class="empty">
        <b>Chưa tìm thấy mẫu phù hợp với từ khóa này</b>
        <p>Bạn có thể thử từ khóa khác hoặc gửi mô tả để SyncViet thiết kế giao diện riêng theo đúng ngành nghề của bạn.</p>
        <div class="row">
          <a href="/demo" class="btn btn-ghost">Xem tất cả mẫu</a>
          <a href="/#bao-gia" class="btn btn-primary">Đặt thiết kế riêng <span class="arrow">→</span></a>
        </div>
      </div>
    <?php else: ?>
      <div class="demo-grid">
        <?php foreach ($demos as $demo): ?>
          <?php
            $media = Helpers::demoMedia($demo);
            $thumb = $media['img'];
            $liveUrl = $media['live_url'];
            $catCode = (string) ($demo['category'] ?? 'corporate');
            $slug = (string) $demo['slug'];
            $cardDomain = $domainBySlug[$slug]
                ?? (str_starts_with($liveUrl, '/live/') ? mb_strimwidth('syncviet.com/live/'.$slug, 0, 30, '…') : mb_strimwidth($slug.'.syncviet.com', 0, 28, '…'));
          ?>
          <article class="demo reveal">
            <div class="demo-chrome">
              <span class="demo-chrome-dots" aria-hidden="true"><i></i><i></i><i></i></span>
              <span class="demo-chrome-url"><?= $e($cardDomain) ?></span>
            </div>

            <a href="<?= $liveUrl !== '' ? '/preview/'.$e($slug) : '/demo/'.$e($slug) ?>" <?= $liveUrl !== '' ? 'target="_blank" rel="noopener noreferrer"' : '' ?> class="demo-thumb">
              <?php if ($media['auto_live']): ?>
                <?= Helpers::renderLiveShot($liveUrl) ?>
              <?php else: ?>
                <img src="<?= $e($thumb) ?>" alt="<?= $e((string) $demo['title']) ?>" loading="lazy">
              <?php endif; ?>
              <span class="demo-thumb-overlay" aria-hidden="true">
                <span class="demo-thumb-cta"><?= $liveUrl !== '' ? 'Mở bản chạy thử ↗' : 'Xem chi tiết mẫu →' ?></span>
              </span>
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
                  <b class="demo-price"><?= Helpers::renderPublicPrice((string) ($demo['price_label'] ?? '')) ?></b>
                  <div class="demo-actions">
                    <a href="/demo/<?= $e($slug) ?>" class="primary-act">Chi tiết →</a>
                    <?php if ($liveUrl !== ''): ?>
                      <a href="/preview/<?= $e($slug) ?>" target="_blank" rel="noopener noreferrer">Chạy thử ↗</a>
                    <?php endif; ?>
                  </div>
                </div>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>

      <?php if ($lastPage > 1): ?>
        <nav class="pager" aria-label="Phân trang">
          <?php for ($p = 1; $p <= $lastPage; $p++): ?>
            <?php
              $qs = http_build_query(array_filter([
                  'cat' => $category !== 'all' ? $category : null,
                  'price' => ($price ?? 'all') !== 'all' ? $price : null,
                  'q' => $q !== '' ? $q : null,
                  'page' => $p > 1 ? $p : null,
              ]));
              $href = '/demo'.($qs !== '' ? '?'.$qs : '');
            ?>
            <a href="<?= $e($href) ?>" class="<?= $p === $page ? 'is-active' : '' ?>"><?= $p ?></a>
          <?php endfor; ?>
        </nav>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</section>
