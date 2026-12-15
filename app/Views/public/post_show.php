<?php
/** @var array<string, mixed> $post */
/** @var list<array<string, mixed>> $recent */

use SyncViet\Helpers;

$e = static fn (?string $s): string => Helpers::e($s);
$assetImg = static function (string $url): string {
    if (str_starts_with($url, '/assets/demos/')) {
        return explode('?', $url, 2)[0].'?v=5';
    }
    return $url;
};
?>
<div class="crumbs">
  <div class="wrap">
    <a href="/">Trang chủ</a><span>/</span>
    <a href="/bai-viet">Kiến thức</a><span>/</span>
    <span><?= $e((string) $post['title']) ?></span>
  </div>
</div>

<div class="wrap">
  <article class="article">
    <header>
      <div class="meta">
        <b><?= $e((string) $post['category']) ?></b>
        <span><?= $e(Helpers::formatDate((string) ($post['published_at'] ?: $post['created_at']))) ?></span>
        <span class="tnum"><?= (int) $post['views_count'] ?> lượt đọc</span>
      </div>
      <h1><?= $e((string) $post['title']) ?></h1>
      <p class="excerpt"><?= $e((string) $post['excerpt']) ?></p>
    </header>

    <?php if (! empty($post['cover_url'])): ?>
      <figure class="cover">
        <img src="<?= $e($assetImg((string) $post['cover_url'])) ?>" alt="<?= $e((string) $post['title']) ?>">
      </figure>
    <?php endif; ?>

    <div class="prose">
      <?php foreach (preg_split('/(?:\r\n|\r|\n){2,}/', trim((string) $post['content'])) ?: [] as $block): ?>
        <p><?= nl2br($e(trim($block))) ?></p>
      <?php endforeach; ?>
    </div>

    <div class="cta-band">
      <div>
        <h2>Cần xây dựng trang web nhanh, chỉn chu cho doanh nghiệp?</h2>
        <p>Tham khảo kho giao diện mẫu hoặc trao đổi 1–1 trực tiếp cùng kỹ sư SyncViet.</p>
      </div>
      <div class="row">
        <a href="/demo" class="btn btn-outline-light">Xem kho mẫu</a>
        <a href="/#bao-gia" class="btn btn-light">Nhận báo giá <span class="arrow">→</span></a>
      </div>
    </div>

    <?php if ($recent !== []): ?>
      <div class="more">
        <h2>Bài viết cùng chuyên mục</h2>
        <div class="more-list">
          <?php foreach ($recent as $item): ?>
            <a href="/bai-viet/<?= $e((string) $item['slug']) ?>">
              <span><?= $e((string) $item['category']) ?></span>
              <b><?= $e((string) $item['title']) ?></b>
            </a>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>
  </article>
</div>
