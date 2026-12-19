<?php
/** @var array<string, mixed> $demo */
/** @var list<array<string, mixed>> $related */
/** @var array<string, string> $settings */
/** @var string $csrf */

use SyncViet\Helpers;

$e = static fn (?string $s): string => Helpers::e($s);
$assetImg = static function (string $url): string {
    if (str_starts_with($url, '/assets/demos/')) {
        return explode('?', $url, 2)[0].'?v=5';
    }
    return $url;
};

$media = Helpers::demoMedia($demo);
$thumb = $media['img'];
$gallery = array_map($assetImg, Helpers::decodeStringList((string) ($demo['gallery_json'] ?? '')));
$allImages = $media['auto_live'] ? $gallery : array_values(array_unique(array_merge([$thumb], $gallery)));
$features = Helpers::decodeStringList((string) ($demo['features_json'] ?? ''));
$liveUrl = $media['live_url'];
$techs = array_filter(array_map('trim', explode(',', (string) ($demo['tech_stack'] ?? ''))));
$zalo = preg_replace('/[^\d]/', '', $settings['zalo'] ?? '') ?? '';
$zaloObf = Helpers::obfuscateContact($zalo);

$domainBySlug = [
    'aura-commerce-web-ban-hang-thoi-trang' => 'thoitrang-mau.vn',
    'nexahub-cho-san-pham-so-cong-cu-ai' => 'sanphamso-mau.vn',
    'lumina-dental-landing-page-nha-khoa-spa' => 'nhakhoa-mau.vn',
    'vesta-arch-website-kien-truc-noi-that' => 'kientruc-mau.vn',
    'skyline-realty-website-bat-dong-san' => 'batdongsan-mau.vn',
    'bookflow-pro-he-thong-dat-lich-quan-ly' => 'datlich-mau.vn',
];
$slug = (string) $demo['slug'];
$previewDomain = $domainBySlug[$slug]
    ?? (str_starts_with($liveUrl, '/live/') ? 'syncviet.com'.$liveUrl : mb_strimwidth($slug.'.syncviet.com', 0, 32, '…'));
?>
<div class="crumbs">
  <div class="wrap">
    <a href="/">Trang chủ</a><span>/</span>
    <a href="/demo">Kho mẫu</a><span>/</span>
    <span><?= $e((string) $demo['title']) ?></span>
  </div>
</div>

<div class="wrap">
  <div class="detail">
    <div class="detail-main">
      <div class="detail-media">
      <button type="button" class="gallery-main" onclick="handleMainShowcaseClick()" aria-label="Xem giao diện lớn">
        <div class="browser-bar">
          <div class="browser-dots" aria-hidden="true"><i></i><i></i><i></i></div>
          <div class="browser-url">
            <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
            <span><?= $e($previewDomain) ?></span>
          </div>
          <span class="browser-badge">Tương thích mọi màn hình</span>
        </div>
        <div class="gallery-main-viewport">
          <?php if ($media['auto_live']): ?>
            <div id="mainDemoLive" class="sv-live-shot" data-live-src="<?= $e($liveUrl) ?>" data-eager="1" aria-hidden="true">
              <iframe title="Xem trước giao diện" tabindex="-1" scrolling="no" sandbox="allow-scripts allow-same-origin"></iframe>
            </div>
            <img id="mainDemoImg" src="<?= $e($allImages[0] ?? $thumb) ?>" alt="<?= $e((string) $demo['title']) ?>" class="is-hidden">
          <?php else: ?>
            <img id="mainDemoImg" src="<?= $e($allImages[0] ?? $thumb) ?>" data-fallback="<?= $e($media['fallback']) ?>" alt="<?= $e((string) $demo['title']) ?>">
          <?php endif; ?>
        </div>
        <span id="mainZoomTag" class="gallery-zoom-tag"><?= $media['auto_live'] ? 'Mở bản chạy thử tương tác ↗' : 'Phóng to ảnh' ?></span>
      </button>

      <?php if ($media['auto_live'] && $allImages !== []): ?>
        <div class="thumbs">
          <button type="button" onclick="switchToLiveDemo(this)" class="thumb demo-thumb-btn is-active" style="display:flex;align-items:center;justify-content:center;background:#161916;color:#8AD4B2;font:600 11.5px var(--mono)">
            Giao diện thật
          </button>
          <?php foreach ($allImages as $idx => $imgUrl): ?>
            <button type="button" onclick="switchDemoImg('<?= $e($imgUrl) ?>', this)" class="thumb demo-thumb-btn" aria-label="Ảnh xem trước <?= $idx + 1 ?>">
              <img src="<?= $e($imgUrl) ?>" alt="">
            </button>
          <?php endforeach; ?>
        </div>
      <?php elseif (count($allImages) > 1): ?>
        <div class="thumbs">
          <?php foreach ($allImages as $idx => $imgUrl): ?>
            <button type="button" onclick="switchDemoImg('<?= $e($imgUrl) ?>', this)" class="thumb demo-thumb-btn <?= $idx === 0 ? 'is-active' : '' ?>" aria-label="Ảnh xem trước <?= $idx + 1 ?>">
              <img src="<?= $e($imgUrl) ?>" alt="">
            </button>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
      </div>

      <div class="detail-card detail-desc">
        <h2>Mô tả kiến trúc &amp; giải pháp</h2>
        <div class="copy">
          <?php foreach (preg_split('/(?:\r\n|\r|\n){2,}/', trim((string) ($demo['description'] ?: $demo['summary']))) ?: [] as $para): ?>
            <p><?= nl2br($e(trim($para))) ?></p>
          <?php endforeach; ?>
        </div>
      </div>

      <?php if ($features !== []): ?>
        <div class="detail-card detail-feats">
          <h2>Hạng mục bàn giao bao gồm</h2>
          <ul class="feat">
            <?php foreach ($features as $feat): ?>
              <li><?= $e($feat) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>
    </div>

    <aside class="aside">
      <div class="spec">
        <div class="spec-top">
          <span><?= $e(Helpers::demoCategoryLabel((string) $demo['category'])) ?></span>
          <span class="tnum"><?= (int) $demo['views_count'] ?> lượt xem</span>
        </div>
        <h1><?= $e((string) $demo['title']) ?></h1>
        <p class="tagline"><?= $e((string) $demo['tagline']) ?></p>

        <?php
          $indMap = isset($industryMap) && is_array($industryMap) ? $industryMap : [];
          $demoIndSlug = trim((string) ($demo['industry_slug'] ?? ''));
          $demoIndLabel = ($demoIndSlug !== '' && isset($indMap[$demoIndSlug])) ? $indMap[$demoIndSlug] : '';
        ?>
        <dl>
          <?php if ($demoIndLabel !== ''): ?>
            <div><dt>Ngành nghề</dt><dd><a href="/demo?industry=<?= urlencode($demoIndSlug) ?>" style="color:var(--accent)"><?= $e($demoIndLabel) ?></a></dd></div>
          <?php endif; ?>
          <div><dt>Chi phí gói</dt><dd class="price"><?= Helpers::renderPublicPrice((string) ($demo['price_label'] ?? '')) ?></dd></div>
          <div><dt>Tiến độ bàn giao</dt><dd><?= $e((string) ($demo['delivery_time'] ?: '5 – 7 ngày')) ?></dd></div>
          <div><dt>Vận hành &amp; bảo trì</dt><dd>SyncViet lưu trữ &amp; bảo trì 12 tháng</dd></div>
          <?php if ($techs !== []): ?>
            <div><dt>Nền tảng</dt><dd><?= $e(implode(' · ', $techs)) ?></dd></div>
          <?php endif; ?>
        </dl>

        <div class="btns">
          <?php if ($liveUrl !== ''): ?>
            <a href="/preview/<?= $e($slug) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-brand btn-block">Xem demo trực tiếp (Máy tính &amp; Điện thoại) <span class="arrow">↗</span></a>
          <?php else: ?>
            <button type="button" onclick="handleMainShowcaseClick()" class="btn btn-brand btn-block">Xem giao diện toàn màn hình <span class="arrow">↗</span></button>
          <?php endif; ?>
          <?php if ($zaloObf !== ''): ?>
            <button type="button" data-sv-zalo="<?= $e($zaloObf) ?>" class="btn btn-ghost btn-block"><?= Helpers::brandIcon('zalo', 19) ?><span>Trao đổi mẫu này qua Zalo ↗</span></button>
          <?php endif; ?>
        </div>
      </div>

      <div class="orderbox">
        <h2>Triển khai trang web theo mẫu này</h2>
        <p>Để lại số điện thoại hoặc Zalo — kỹ sư SyncViet sẽ tư vấn tùy biến nhận diện màu sắc và tính năng theo đúng thương hiệu của bạn.</p>

        <form method="POST" action="/lien-he" class="form" toolname="request_template_implementation" tooldescription="Đặt thiết kế trang web theo mẫu giao diện hiện tại tại SyncViet.">
          <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
          <input type="hidden" name="return_to" value="/demo/<?= $e($slug) ?>">
          <input type="hidden" name="demo_slug" value="<?= $e($slug) ?>">
          <input type="hidden" name="service_interest" value="Đặt làm theo mẫu: <?= $e((string) $demo['title']) ?>">
          <div class="hidden" aria-hidden="true"><input type="text" name="website_hp" tabindex="-1"></div>

          <input type="text" name="full_name" required maxlength="140" placeholder="Họ tên của bạn *" class="input">
          <input type="tel" name="phone" required maxlength="60" placeholder="Số điện thoại / Zalo *" class="input">
          <textarea name="message" rows="2" maxlength="1000" placeholder="Ghi chú ngành hàng hoặc tính năng muốn điều chỉnh..." class="input"></textarea>
          <button type="submit" class="btn btn-light btn-block">Gửi yêu cầu triển khai <span class="arrow">→</span></button>
        </form>
      </div>
    </aside>
  </div>
</div>

<?php if ($related !== []): ?>
  <section class="related">
    <div class="wrap">
      <h2 class="h2">Mẫu giao diện <em>cùng nhóm</em></h2>
      <div class="demo-grid">
        <?php foreach ($related as $item): ?>
          <?php
            $relSlug = (string) $item['slug'];
            $relMedia = Helpers::demoMedia($item);
            $relDomain = $domainBySlug[$relSlug]
                ?? (str_starts_with($relMedia['live_url'], '/live/') ? mb_strimwidth('syncviet.com/live/'.$relSlug, 0, 30, '…') : mb_strimwidth($relSlug.'.syncviet.com', 0, 28, '…'));
          ?>
          <article class="demo">
            <a href="/demo/<?= $e($relSlug) ?>" class="demo-thumb">
              <span class="sv-fold-sm" aria-hidden="true"></span>
              <?php if ($relMedia['auto_live']): ?>
                <?= Helpers::renderLiveShot($relMedia['live_url'], false, $relMedia['fallback']) ?>
              <?php else: ?>
                <img src="<?= $e($relMedia['img']) ?>" data-fallback="<?= $e($relMedia['fallback']) ?>" alt="<?= $e((string) $item['title']) ?>" loading="lazy" decoding="async">
              <?php endif; ?>
            </a>
            <div class="demo-body">
              <div class="demo-meta">
                <div class="demo-meta-l">
                  <span class="demo-cat"><?= $e(Helpers::demoCategoryLabel((string) $item['category'])) ?></span>
                  <?php
                    $relIndSlug = trim((string) ($item['industry_slug'] ?? ''));
                    $relIndLabel = ($relIndSlug !== '' && isset($indMap[$relIndSlug])) ? $indMap[$relIndSlug] : '';
                  ?>
                  <?php if ($relIndLabel !== ''): ?>
                    <span class="demo-ind"><?= $e($relIndLabel) ?></span>
                  <?php endif; ?>
                </div>
              </div>
              <a href="/demo/<?= $e($relSlug) ?>" class="demo-title"><?= $e((string) $item['title']) ?></a>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    </div>
  </section>
<?php endif; ?>

<div id="demoLightbox" class="lb hidden" onclick="this.classList.add('hidden')">
  <div class="lb-bar" onclick="event.stopPropagation()">
    <p><?= $e((string) $demo['title']) ?></p>
    <button type="button" onclick="document.getElementById('demoLightbox').classList.add('hidden')">Đóng ✕</button>
  </div>
  <img id="lightboxImg" src="" alt="Xem ảnh lớn" onclick="event.stopPropagation()">
</div>

<script>
  let showingLiveMain = <?= $media['auto_live'] ? 'true' : 'false' ?>;
  function handleMainShowcaseClick() {
    if (showingLiveMain) {
      window.open('/preview/<?= $e($slug) ?>', '_blank', 'noopener');
    } else {
      openLightbox(document.getElementById('mainDemoImg').src);
    }
  }
  function switchToLiveDemo(btn) {
    showingLiveMain = true;
    document.getElementById('mainDemoImg')?.classList.add('is-hidden');
    document.getElementById('mainDemoLive')?.classList.remove('is-hidden');
    const tag = document.getElementById('mainZoomTag');
    if (tag) tag.textContent = 'Mở bản chạy thử tương tác ↗';
    document.querySelectorAll('.demo-thumb-btn').forEach((el) => el.classList.toggle('is-active', el === btn));
  }
  function switchDemoImg(url, btn) {
    showingLiveMain = false;
    document.getElementById('mainDemoLive')?.classList.add('is-hidden');
    const img = document.getElementById('mainDemoImg');
    if (img) {
      img.src = url;
      img.classList.remove('is-hidden');
    }
    const tag = document.getElementById('mainZoomTag');
    if (tag) tag.textContent = 'Phóng to ảnh';
    document.querySelectorAll('.demo-thumb-btn').forEach((el) => el.classList.toggle('is-active', el === btn));
  }
  function openLightbox(url) {
    document.getElementById('lightboxImg').src = url;
    document.getElementById('demoLightbox').classList.remove('hidden');
  }
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') document.getElementById('demoLightbox')?.classList.add('hidden');
  });
</script>
