<?php
/** @var list<array<string, mixed>> $posts */
/** @var int $page */
/** @var int $lastPage */
/** @var int $total */

use SyncViet\Helpers;

$e = static fn (?string $s): string => Helpers::e($s);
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
    <p class="lead">Chia sẻ thực tế về kiến trúc trang web tốc độ cao, danh mục tối ưu tìm kiếm Google và cách xây dựng trang đích thuyết phục khách hàng doanh nghiệp.</p>
  </div>
</section>

<section class="sec" style="padding-top:clamp(36px,4.5vw,56px)">
  <div class="wrap">
    <?php if ($posts === []): ?>
      <div class="empty">
        <b>Chưa có bài viết nào được xuất bản</b>
        <p>Nội dung chuyên môn đang được biên tập — vui lòng quay lại sau.</p>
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
            <a href="/bai-viet<?= $p > 1 ? '?page='.$p : '' ?>" class="<?= $p === $page ? 'is-active' : '' ?>"><?= $p ?></a>
          <?php endfor; ?>
        </nav>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</section>
