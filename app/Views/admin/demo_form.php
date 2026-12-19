<?php
/** @var array<string, mixed>|null $demo */
/** @var list<array<string, mixed>> $industries */
/** @var string $csrf */

use SyncViet\Helpers;

$e = static fn (?string $s): string => Helpers::e($s);
$isEdit = $demo !== null;
$action = $isEdit ? '/admin/demos/'.(int) $demo['id'].'/update' : '/admin/demos/store';
$featuresText = $isEdit ? implode("\n", Helpers::decodeStringList((string) ($demo['features_json'] ?? ''))) : '';
$gallery = $isEdit ? Helpers::decodeStringList((string) ($demo['gallery_json'] ?? '')) : [];
$categories = Helpers::demoCategories();
$selectedIndustry = trim((string) ($demo['industry_slug'] ?? ''));
?>
<form id="demoAdminForm" method="POST" action="<?= $e($action) ?>" enctype="multipart/form-data" class="space-y-6">
  <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">

  <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
    <!-- Left Main Fields -->
    <div class="lg:col-span-8 space-y-5 rounded-2xl border border-slate-200 bg-white p-6">
      <div>
        <label class="block text-xs font-bold text-slate-700 mb-1.5">Tên mẫu giao diện <span class="text-rose-600">*</span></label>
        <input type="text" name="title" required value="<?= $e((string) ($demo['title'] ?? '')) ?>" placeholder="VD: Mẫu Trang bán hàng Thời trang &amp; Phụ kiện" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-600 focus:outline-none">
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1.5">Danh mục loại trang</label>
          <select name="category" class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:border-indigo-600 focus:outline-none">
            <?php foreach ($categories as $code => $label): ?>
              <option value="<?= $e($code) ?>" <?= (($demo['category'] ?? 'corporate') === $code) ? 'selected' : '' ?>><?= $e($label) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <div class="flex items-center justify-between mb-1.5">
            <label class="block text-xs font-bold text-slate-700">Ngành nghề</label>
            <a href="/admin/industries" target="_blank" class="text-[11px] font-semibold text-indigo-600 hover:underline">Quản lý ngành ↗</a>
          </div>
          <select name="industry_slug" class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:border-indigo-600 focus:outline-none">
            <option value="">— Chưa chọn ngành nghề —</option>
            <?php foreach ($industries as $indOpt): ?>
              <?php $indSlugOpt = (string) $indOpt['slug']; ?>
              <option value="<?= $e($indSlugOpt) ?>" <?= $selectedIndustry === $indSlugOpt ? 'selected' : '' ?>>
                <?= $e((string) $indOpt['name']) ?><?= empty($indOpt['is_active']) ? ' (Đang ẩn)' : '' ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div>
        <label class="block text-xs font-bold text-slate-700 mb-1.5">Đường dẫn tĩnh (bỏ trống tự tạo)</label>
        <input type="text" name="slug" value="<?= $e((string) ($demo['slug'] ?? '')) ?>" placeholder="trang-ban-hang-thoi-trang" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-600 focus:outline-none">
      </div>

      <div>
        <label class="block text-xs font-bold text-slate-700 mb-1.5">Câu giới thiệu ngắn</label>
        <input type="text" name="tagline" value="<?= $e((string) ($demo['tagline'] ?? '')) ?>" placeholder="Giao diện bán lẻ hiện đại, tối ưu 100% trên điện thoại..." class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-600 focus:outline-none">
      </div>

      <div>
        <label class="block text-xs font-bold text-slate-700 mb-1.5">Tóm tắt tìm kiếm (hiển thị trên Google)</label>
        <textarea name="summary" rows="2" placeholder="Mô tả ngắn gọn 1–2 câu về mẫu giao diện này..." class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-600 focus:outline-none"><?= $e((string) ($demo['summary'] ?? '')) ?></textarea>
      </div>

      <div>
        <label class="block text-xs font-bold text-slate-700 mb-1.5">Mô tả chi tiết mẫu giao diện</label>
        <textarea name="description" rows="5" placeholder="Giới thiệu chi tiết bố cục, trải nghiệm người dùng, lợi ích cho khách hàng..." class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-600 focus:outline-none"><?= $e((string) ($demo['description'] ?? '')) ?></textarea>
      </div>

      <div>
        <label class="block text-xs font-bold text-slate-700 mb-1.5">Danh sách tính năng nổi bật (mỗi dòng 1 tính năng)</label>
        <textarea name="features_text" rows="5" placeholder="Giao diện tương thích Điện thoại & Máy tính&#10;Tích hợp thanh toán VietQR & Zalo&#10;Tối ưu tìm kiếm Google tự động xuất sơ đồ trang" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-600 focus:outline-none"><?= $e($featuresText) ?></textarea>
      </div>

      <!-- Gallery Multiple Screenshots -->
      <div class="border-t border-slate-100 pt-5">
        <label class="block text-xs font-bold text-slate-700 mb-1.5">Thư viện ảnh chụp màn hình chi tiết (chọn nhiều ảnh JPG/PNG/WebP)</label>
        <input type="file" name="gallery_files[]" multiple accept="image/jpeg,image/png,image/webp" class="w-full rounded-xl border border-dashed border-slate-300 bg-slate-50 px-3.5 py-3 text-xs text-slate-600">
        <p class="mt-1 text-[11px] text-slate-500">Ảnh tải lên sẽ tự động được nén chuẩn WebP để trang tải siêu nhanh (tối đa 5 MB/ảnh).</p>

        <?php if ($gallery !== []): ?>
          <div class="mt-3 grid grid-cols-3 sm:grid-cols-4 gap-3">
            <?php foreach ($gallery as $gUrl): ?>
              <label class="relative block overflow-hidden rounded-xl border border-slate-200 bg-slate-50 p-1 cursor-pointer">
                <img src="<?= $e($gUrl) ?>" alt="Ảnh thư viện" class="aspect-[16/10] w-full rounded-lg object-cover">
                <div class="mt-1 flex items-center gap-1.5 px-1 text-[11px] font-medium text-slate-700">
                  <input type="checkbox" name="keep_gallery[]" value="<?= $e($gUrl) ?>" checked>
                  <span>Giữ ảnh này</span>
                </div>
              </label>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <!-- Right Sidebar Settings -->
    <div class="lg:col-span-4 space-y-5">
      <div class="rounded-2xl border border-slate-200 bg-white p-5 space-y-4">
        <h3 class="text-sm font-extrabold text-slate-900">Ảnh đại diện &amp; Đường dẫn chạy thử</h3>

        <?php
          $media = $isEdit ? Helpers::demoMedia($demo) : ['auto_live' => false, 'live_url' => '', 'img' => '', 'has_custom_thumb' => false];
          $manualThumbValue = '';
          if ($isEdit) {
              $rawSavedThumb = trim((string) ($demo['thumbnail_url'] ?? ''));
              if ($media['has_custom_thumb'] || (! str_starts_with($media['live_url'], '/live/') && $rawSavedThumb !== '')) {
                  $manualThumbValue = $rawSavedThumb;
              }
          }
          $captureEndpoint = $isEdit ? '/admin/demos/'.(int) $demo['id'].'/capture-thumb' : '/admin/demos/capture-thumb';
        ?>

        <div id="thumbPreviewWrap" class="relative w-full aspect-[16/10] rounded-xl overflow-hidden border border-slate-200 bg-slate-100 <?= $isEdit ? '' : 'hidden' ?>">
          <?php if ($isEdit): ?>
            <?php if ($media['auto_live']): ?>
              <?= Helpers::renderLiveShot($media['live_url'], true) ?>
              <span class="absolute bottom-2 left-2 z-10 rounded-lg bg-amber-500/95 px-2.5 py-1 text-[11px] font-bold text-slate-950 shadow">
                Đang dùng khung chạy thử tự động (nên bấm Tự chụp ảnh bên dưới để siêu nhẹ)
              </span>
            <?php else: ?>
              <img src="<?= $e($media['img']) ?>" alt="Xem trước" class="w-full h-full object-cover">
              <span class="absolute bottom-2 left-2 z-10 rounded-lg bg-emerald-600/95 px-2.5 py-1 text-[11px] font-bold text-white shadow">
                Ảnh đại diện tĩnh (tải siêu nhanh)
              </span>
            <?php endif; ?>
          <?php endif; ?>
        </div>

        <!-- 1-Click Auto Capture Crisp 1440x900 WebP Button -->
        <div class="rounded-xl border border-indigo-200 bg-indigo-50/70 p-3 space-y-2">
          <button
            id="btnAutoCaptureThumb"
            type="button"
            data-endpoint="<?= $e($captureEndpoint) ?>"
            class="w-full inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2.5 text-xs font-bold transition cursor-pointer shadow-xs"
          >
            <svg id="captureBtnIcon" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3z"/>
              <circle cx="12" cy="13" r="3"/>
            </svg>
            <span id="captureBtnText">Tự chụp ảnh đại diện nét (1440×900)</span>
          </button>
          <p id="captureStatusMsg" class="text-[11px] leading-relaxed text-slate-600">
            Hệ thống tự mở bản chạy thử ở độ phân giải chuẩn <strong>1440×900</strong>, chụp siêu nét rồi nén <strong>WebP (~60–100 KB)</strong> để danh sách mẫu tải tức thì không bị lag.
          </p>
        </div>

        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1.5">Hoặc tải ảnh đại diện từ máy (có thể bấm Ctrl+V để dán ảnh)</label>
          <input id="thumbnailFileInput" type="file" name="thumbnail_file" accept="image/jpeg,image/png,image/webp" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
          <p class="mt-1 text-[11px] text-slate-500">
            Mẹo: dùng nút <strong>Tự chụp ảnh đại diện nét</strong> phía trên để có ảnh chuẩn 16:10 sắc nét hơn chụp màn hình laptop.
          </p>
        </div>

        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1.5">Đường dẫn ảnh đại diện (tự điền sau khi chụp)</label>
          <input id="thumbnailUrlInput" type="text" name="thumbnail_url" value="<?= $e($manualThumbValue) ?>" placeholder="Bấm Tự chụp ảnh hoặc để trống..." class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs focus:border-indigo-600 focus:outline-none">
          <?php if ($isEdit && $media['has_custom_thumb'] && str_starts_with($media['live_url'], '/live/')): ?>
            <label class="mt-2 flex items-center gap-2 text-[11px] font-semibold text-indigo-700 cursor-pointer">
              <input id="useAutoThumbCheck" type="checkbox" name="use_auto_thumbnail" value="1">
              <span>Bỏ ảnh tĩnh, quay về hiển thị khung chạy thử trực tiếp</span>
            </label>
          <?php endif; ?>
        </div>

        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1.5">Đường dẫn chạy thử trực tiếp (tùy chọn)</label>
          <input type="text" name="live_url" value="<?= $e((string) ($demo['live_url'] ?? '')) ?>" placeholder="https://... hoặc để trống nếu tải tệp .zip bên dưới" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-indigo-600 focus:outline-none">
          <div class="mt-3 rounded-xl border border-dashed border-emerald-300 bg-emerald-50/60 p-3">
            <label class="block text-xs font-bold text-emerald-900 mb-1.5">Tải gói dự án (.zip) hoặc tệp đơn (.tsx, .jsx, .html)</label>
            <input type="file" name="demo_zip" accept=".zip,.tsx,.jsx,.html,.htm,application/zip" class="w-full rounded-lg border border-emerald-200 bg-white px-3 py-2 text-xs">
            <p class="mt-1.5 text-[11px] leading-relaxed text-emerald-900/80">Hỗ trợ cả tệp đơn React (<code>.tsx</code> / <code>.jsx</code>), <code>.html</code> hoặc nguyên gói dự án <code>.zip</code> (tối đa 150 MB): hệ thống tự động dựng bản chạy thử tại <code>/live/&lt;đường-dẫn&gt;/</code>.</p>
            <?php if ($isEdit && ! empty($demo['live_url']) && str_starts_with((string) $demo['live_url'], '/live/')): ?>
              <div id="liveZipActiveBox" class="mt-3 rounded-xl border border-red-200 bg-red-50 p-3 space-y-2">
                <div class="text-[11px] text-red-700 leading-relaxed" style="word-break:break-all">
                  Đang dùng gói chạy thử: <code class="font-bold"><?= $e(explode('?', (string) $demo['live_url'], 2)[0]) ?></code>
                </div>
                <button
                  type="button"
                  id="btnRemoveLiveZip"
                  data-endpoint="/admin/demos/<?= (int) $demo['id'] ?>/remove-live"
                  class="w-full rounded-lg border border-red-200 bg-white px-3 py-2 text-xs font-bold text-red-700 hover:bg-slate-50 cursor-pointer"
                >Xóa gói zip chạy thử hiện tại</button>
              </div>
            <?php endif; ?>
            <p id="removeLiveStatusMsg" class="mt-2 hidden rounded-lg border border-emerald-200 bg-white px-3 py-2 text-[11px] font-semibold text-emerald-700"></p>
          </div>
          <p class="mt-1 text-[11px] text-slate-500">Khi có bản chạy thử, khách sẽ thấy nút <strong>Chạy thử</strong> mở khung trải nghiệm Máy tính / Máy tính bảng / Điện thoại.</p>
        </div>
      </div>

      <div class="rounded-2xl border border-slate-200 bg-white p-5 space-y-4">
        <h3 class="text-sm font-extrabold text-slate-900">Thông số &amp; Hiển thị</h3>

        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1.5">Báo giá theo năm (để trống = Liên hệ báo giá)</label>
          <div class="sv-price-input-wrap">
            <input type="text" name="price_label" value="<?= $e((string) ($demo['price_label'] ?? '')) ?>" data-price-preview="demoPricePreview" placeholder="VD: 650000 hoặc 500000 - 1000000" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-indigo-600 focus:outline-none">
            <span class="sv-price-suffix">đ / năm</span>
          </div>
          <div id="demoPricePreview" class="sv-price-preview"></div>
          <p class="mt-1 text-[11px] text-slate-500">Nhập số sẽ tự định dạng VNĐ và tự động gắn nhãn <strong>/ năm</strong> cho khách dễ hiểu gói 1 năm (nếu gói đặc biệt theo tháng có thể gõ <code>200000 / tháng</code>).</p>
        </div>

        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1.5">Thời gian bàn giao</label>
          <input type="text" name="delivery_time" value="<?= $e((string) ($demo['delivery_time'] ?? '5 – 7 ngày')) ?>" placeholder="5 – 7 ngày" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
        </div>

        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1.5">Công nghệ (cách nhau dấu phẩy)</label>
          <input type="text" name="tech_stack" value="<?= $e((string) ($demo['tech_stack'] ?? 'PHP 8.4, MySQL, Tối ưu tìm kiếm')) ?>" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
        </div>

        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1.5">Thứ tự sắp xếp (số nhỏ lên đầu)</label>
          <input type="number" name="sort_order" value="<?= (int) ($demo['sort_order'] ?? 0) ?>" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
        </div>

        <label class="flex items-center gap-2 text-sm font-medium text-slate-700 cursor-pointer">
          <input type="checkbox" name="is_featured" value="1" <?= (! $isEdit || ! empty($demo['is_featured'])) ? 'checked' : '' ?>>
          <span>Ghim nổi bật ở Trang chủ</span>
        </label>

        <label class="flex items-center gap-2 text-sm font-medium text-slate-700 cursor-pointer">
          <input type="checkbox" name="is_published" value="1" <?= (! $isEdit || ! empty($demo['is_published'])) ? 'checked' : '' ?>>
          <span>Hiển thị công khai cho khách xem</span>
        </label>

        <div class="pt-2 flex gap-2">
          <a href="/admin/demos" class="flex-1 rounded-xl border border-slate-300 py-2.5 text-center text-xs font-bold text-slate-700 hover:bg-slate-50">Hủy</a>
          <button id="demoSubmitBtn" type="submit" class="flex-1 rounded-xl bg-indigo-600 py-2.5 text-xs font-bold text-white hover:bg-indigo-700 cursor-pointer">
            <?= $isEdit ? 'Lưu thay đổi' : 'Đăng mẫu ngay' ?>
          </button>
        </div>
      </div>
    </div>
  </div>
</form>

<!-- Live Build Progress Modal when uploading a .zip package -->
<div id="zipBuildOverlay" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 backdrop-blur-xs p-4">
  <div class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-2xl text-center space-y-3">
    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-emerald-50 text-emerald-600">
      <svg class="h-6 w-6 animate-spin" viewBox="0 0 24 24" fill="none">
        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
        <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 018-8v3a5 5 0 00-5 5H4z"></path>
      </svg>
    </div>
    <h3 class="text-base font-extrabold text-slate-900">Đang tải lên &amp; biên dịch dự án (.zip)...</h3>
    <p class="text-xs leading-relaxed text-slate-600">
      Hệ thống đang giải nén, cài đặt gói phụ thuộc &amp; biên dịch giao diện tĩnh trên máy chủ (Astro / React / Vite / PHP) rồi tự động dọn sạch <code>node_modules</code>.
      Quá trình này thường mất <strong>15 – 50 giây</strong>, vui lòng giữ nguyên trang này.
    </p>
    <div class="inline-flex items-center gap-2 rounded-full bg-slate-100 px-3.5 py-1.5 text-xs font-bold text-slate-700">
      <span>Thời gian xử lý:</span>
      <span id="zipBuildTimer" class="font-mono text-indigo-600">0s</span>
    </div>
  </div>
</div>
<script>
(function () {
  var form = document.getElementById('demoAdminForm');
  var zipInput = form ? form.querySelector('input[name="demo_zip"]') : null;
  var overlay = document.getElementById('zipBuildOverlay');
  var timerEl = document.getElementById('zipBuildTimer');
  var btn = document.getElementById('demoSubmitBtn');
  if (!form) return;
  form.addEventListener('submit', function () {
    if (btn) {
      btn.disabled = true;
      btn.classList.add('opacity-60');
      btn.textContent = 'Đang xử lý...';
    }
    if (zipInput && zipInput.files && zipInput.files.length > 0 && overlay) {
      overlay.classList.remove('hidden');
      overlay.classList.add('flex');
      var sec = 0;
      setInterval(function () {
        sec++;
        if (timerEl) timerEl.textContent = sec + 's';
      }, 1000);
    }
  });

  // 1-Click Auto Capture Crisp 1440x900 WebP Thumbnail & Instant Delete Live Zip
  var capBtn = document.getElementById('btnAutoCaptureThumb');
  var capText = document.getElementById('captureBtnText');
  var capMsg = document.getElementById('captureStatusMsg');
  var previewWrap = document.getElementById('thumbPreviewWrap');
  var thumbUrlInput = document.getElementById('thumbnailUrlInput');
  var thumbFileInput = document.getElementById('thumbnailFileInput');
  var useAutoCheck = document.getElementById('useAutoThumbCheck');
  var csrfInput = form.querySelector('input[name="_csrf"]');
  var liveUrlInput = form.querySelector('input[name="live_url"]');
  var slugInput = form.querySelector('input[name="slug"]');
  var removeLiveBtn = document.getElementById('btnRemoveLiveZip');
  var liveActiveBox = document.getElementById('liveZipActiveBox');
  var removeLiveMsg = document.getElementById('removeLiveStatusMsg');

  if (removeLiveBtn) {
    removeLiveBtn.addEventListener('click', function () {
      if (!confirm('Xóa sạch gói chạy thử (.zip) hiện tại trên máy chủ & cơ sở dữ liệu để tải gói mới?')) {
        return;
      }
      var endpoint = removeLiveBtn.getAttribute('data-endpoint');
      if (!endpoint) return;
      var origText = removeLiveBtn.textContent;
      removeLiveBtn.disabled = true;
      removeLiveBtn.textContent = 'Đang xóa gói zip...';
      if (removeLiveMsg) removeLiveMsg.classList.add('hidden');

      var fd = new FormData();
      if (csrfInput && csrfInput.value) fd.append('_csrf', csrfInput.value);

      fetch(endpoint, {
        method: 'POST',
        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
        body: fd,
        credentials: 'same-origin'
      })
        .then(function (r) { return r.json().catch(function () { return { ok: false, error: 'Phản hồi không hợp lệ.' }; }); })
        .then(function (data) {
          if (data && data.ok) {
            if (liveUrlInput) liveUrlInput.value = '';
            if (zipInput) zipInput.value = '';
            if (data.cleared_thumb && thumbUrlInput) thumbUrlInput.value = '';
            if (previewWrap && previewWrap.querySelector('.sv-live-shot')) {
              previewWrap.innerHTML = '';
              previewWrap.classList.add('hidden');
            }
            if (liveActiveBox) liveActiveBox.remove();
            if (removeLiveMsg) {
              removeLiveMsg.textContent = data.message || 'Đã xóa sạch gói chạy thử cũ. Bạn có thể tải gói .zip mới ngay bên trên!';
              removeLiveMsg.classList.remove('hidden');
            }
            if (zipInput) zipInput.focus();
          } else {
            removeLiveBtn.disabled = false;
            removeLiveBtn.textContent = origText;
            alert((data && data.error) ? data.error : 'Không thể xóa gói chạy thử. Vui lòng thử lại.');
          }
        })
        .catch(function () {
          removeLiveBtn.disabled = false;
          removeLiveBtn.textContent = origText;
          alert('Lỗi kết nối khi xóa gói chạy thử.');
        });
    });
  }

  function showStaticPreview(src, badgeText) {
    if (!previewWrap) return;
    previewWrap.classList.remove('hidden');
    previewWrap.innerHTML = '';
    var img = document.createElement('img');
    img.src = src;
    img.alt = 'Ảnh đại diện đã chụp';
    img.className = 'w-full h-full object-cover';
    var badge = document.createElement('span');
    badge.className = 'absolute bottom-2 left-2 z-10 rounded-lg bg-emerald-600/95 px-2.5 py-1 text-[11px] font-bold text-white shadow';
    badge.textContent = badgeText;
    previewWrap.appendChild(img);
    previewWrap.appendChild(badge);
  }

  if (capBtn) {
    capBtn.addEventListener('click', function () {
      var endpoint = capBtn.getAttribute('data-endpoint') || '/admin/demos/capture-thumb';
      var fd = new FormData();
      fd.append('_csrf', csrfInput ? csrfInput.value : '');
      if (liveUrlInput && liveUrlInput.value.trim() !== '') {
        fd.append('live_url', liveUrlInput.value.trim());
      }
      if (slugInput && slugInput.value.trim() !== '') {
        fd.append('slug', slugInput.value.trim());
      }

      capBtn.disabled = true;
      capBtn.classList.add('opacity-70');
      var elapsed = 0;
      if (capText) capText.textContent = 'Đang chụp ảnh nét 1440×900... (0s)';
      if (capMsg) {
        capMsg.className = 'text-[11px] leading-relaxed text-indigo-700 font-medium';
        capMsg.textContent = 'Hệ thống đang dựng bản chạy thử trên trình duyệt ảo và nén ảnh WebP siêu nét (thường mất 5 – 15 giây)...';
      }
      var tick = setInterval(function () {
        elapsed++;
        if (capText) capText.textContent = 'Đang chụp ảnh nét 1440×900... (' + elapsed + 's)';
      }, 1000);

      fetch(endpoint, {
        method: 'POST',
        body: fd,
        credentials: 'same-origin'
      })
        .then(function (r) { return r.json().catch(function () { return { ok: false, error: 'Phản hồi máy chủ không hợp lệ (HTTP ' + r.status + ').' }; }); })
        .then(function (data) {
          clearInterval(tick);
          capBtn.disabled = false;
          capBtn.classList.remove('opacity-70');
          if (capText) capText.textContent = 'Chụp lại ảnh đại diện nét (1440×900)';

          if (data && data.ok && data.url) {
            if (thumbUrlInput) thumbUrlInput.value = data.url;
            if (thumbFileInput) thumbFileInput.value = '';
            if (useAutoCheck) useAutoCheck.checked = false;
            showStaticPreview(data.url + '?t=' + Date.now(), 'Ảnh nét WebP · ' + (data.width || 1440) + '×' + (data.height || 900) + ' · ' + (data.kb || 0) + ' KB');
            if (capMsg) {
              capMsg.className = 'text-[11px] leading-relaxed text-emerald-700 font-semibold';
              capMsg.textContent = data.message || 'Đã chụp và cập nhật ảnh đại diện thành công!';
            }
          } else {
            if (capMsg) {
              capMsg.className = 'text-[11px] leading-relaxed text-rose-600 font-semibold';
              capMsg.textContent = (data && data.error) ? data.error : 'Chụp ảnh không thành công. Vui lòng thử lại.';
            }
          }
        })
        .catch(function () {
          clearInterval(tick);
          capBtn.disabled = false;
          capBtn.classList.remove('opacity-70');
          if (capText) capText.textContent = 'Tự chụp ảnh đại diện nét (1440×900)';
          if (capMsg) {
            capMsg.className = 'text-[11px] leading-relaxed text-rose-600 font-semibold';
            capMsg.textContent = 'Lỗi kết nối khi chụp ảnh. Vui lòng kiểm tra mạng và bấm thử lại.';
          }
        });
    });
  }

  // Bonus: Instant Ctrl+V screenshot paste into thumbnail_file
  document.addEventListener('paste', function (ev) {
    if (!thumbFileInput || !ev.clipboardData || !ev.clipboardData.items) return;
    var items = ev.clipboardData.items;
    for (var i = 0; i < items.length; i++) {
      if (items[i].type && items[i].type.indexOf('image/') === 0) {
        var file = items[i].getAsFile();
        if (!file) continue;
        try {
          var dt = new DataTransfer();
          dt.items.add(file);
          thumbFileInput.files = dt.files;
          var objUrl = URL.createObjectURL(file);
          showStaticPreview(objUrl, 'Ảnh vừa dán (nhấn Lưu để tải lên)');
          if (useAutoCheck) useAutoCheck.checked = false;
          if (capMsg) {
            capMsg.className = 'text-[11px] leading-relaxed text-emerald-700 font-semibold';
            capMsg.textContent = 'Đã dán ảnh từ bộ nhớ tạm! Bấm nút "Lưu thay đổi" để lưu ảnh WebP lên máy chủ.';
          }
        } catch (_) {}
        break;
      }
    }
  });
})();
</script>
