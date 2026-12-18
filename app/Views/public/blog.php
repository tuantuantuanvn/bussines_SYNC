<?php
/** @var list<array<string, mixed>> $posts */
/** @var string $category */
/** @var array<string, string> $blogCategories */
/** @var array<string, int> $categoryCounts */
/** @var string $q */
/** @var int $page */
/** @var int $lastPage */
/** @var int $total */

use SyncViet\Helpers;

$e = static fn (?string $s): string => Helpers::e($s);
$category = $category ?? 'all';
$blogCategories = is_array($blogCategories ?? null) ? $blogCategories : [];
$categoryCounts = is_array($categoryCounts ?? null) ? $categoryCounts : [];
$q = trim((string) ($q ?? ''));
$assetImg = static function (string $url): string {
    if (str_starts_with($url, '/assets/demos/')) {
        return explode('?', $url, 2)[0].'?v=5';
    }
    return $url;
};
?>
<section class="page-head">
  <div class="wrap">
    <span class="eyebrow">Góc chuyên môn</span>
    <h1 class="h1">Kinh nghiệm thiết kế trang web, tìm kiếm &amp; <em>tối ưu chuyển đổi.</em></h1>
    <p class="lead">Chia sẻ thực tế về thiết kế trang web thu hút khách hàng, tối ưu tìm kiếm Google và cách xây dựng trang đích nâng cao tỷ lệ chuyển đổi cho doanh nghiệp.</p>

    <?php
      $blogFilterItems = [
          [
              'key' => 'all',
              'label' => 'Tất cả bài viết',
              'count' => isset($categoryCounts['all']) ? (int) $categoryCounts['all'] : (int) $total,
              'href' => '/bai-viet'.($q !== '' ? '?q='.urlencode($q) : ''),
          ],
      ];
      foreach ($blogCategories as $rawCat => $labelCat) {
          $blogFilterItems[] = [
              'key' => $rawCat,
              'label' => $labelCat,
              'count' => (int) ($categoryCounts[$rawCat] ?? 0),
              'href' => '/bai-viet?cat='.urlencode($rawCat).($q !== '' ? '&q='.urlencode($q) : ''),
          ];
      }
      $filterBar = [
          'id' => 'blogFilter',
          'mode' => 'server',
          'categoryLabel' => 'Chuyên mục',
          'items' => $blogFilterItems,
          'active' => $category,
          'priceEnabled' => false,
          'searchEnabled' => true,
          'searchAction' => '/bai-viet',
          'searchValue' => $q,
          'searchPlaceholder' => 'Tìm bài viết chuyên môn...',
          'resetUrl' => '/bai-viet',
      ];
      require SYNCVIET_APP.'/Views/components/filter_bar.php';
    ?>
  </div>
</section>

<section class="sec" style="padding-top:clamp(36px,4.5vw,56px)">
  <div class="wrap">
    <?php if ($posts === []): ?>
      <div class="empty">
        <b>Chưa tìm thấy bài viết phù hợp</b>
        <p><?= ($q !== '' || $category !== 'all') ? 'Hãy thử từ khóa khác hoặc bấm nút bên dưới để xem toàn bộ bài viết.' : 'Nội dung chuyên môn đang được biên tập — vui lòng quay lại sau.' ?></p>
        <?php if ($q !== '' || $category !== 'all'): ?>
          <div class="row">
            <a href="/bai-viet" class="btn btn-ghost">Xem tất cả bài viết</a>
          </div>
        <?php endif; ?>
      </div>
    <?php else: ?>
      <div class="posts">
        <?php foreach ($posts as $post): ?>
          <article class="post">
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

      <?php if ($lastPage > 1): ?>
        <nav class="pager" aria-label="Phân trang">
          <?php for ($p = 1; $p <= $lastPage; $p++): ?>
            <?php
              $bqs = http_build_query(array_filter([
                  'cat' => $category !== 'all' ? $category : null,
                  'q' => $q !== '' ? $q : null,
                  'page' => $p > 1 ? $p : null,
              ]));
            ?>
            <a href="/bai-viet<?= $bqs !== '' ? '?'.$bqs : '' ?>" class="<?= $p === $page ? 'is-active' : '' ?>"><?= $p ?></a>
          <?php endfor; ?>
        </nav>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</section>
