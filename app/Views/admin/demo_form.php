<?php
/** @var array<string, mixed>|null $demo */
/** @var string $csrf */

use SyncViet\Helpers;

$e = static fn (?string $s): string => Helpers::e($s);
$isEdit = $demo !== null;
$action = $isEdit ? '/admin/demos/'.(int) $demo['id'].'/update' : '/admin/demos/store';
$featuresText = $isEdit ? implode("\n", Helpers::decodeStringList((string) ($demo['features_json'] ?? ''))) : '';
$gallery = $isEdit ? Helpers::decodeStringList((string) ($demo['gallery_json'] ?? '')) : [];
$categories = Helpers::demoCategories();
?>
<form id="demoAdminForm" method="POST" action="<?= $e($action) ?>" enctype="multipart/form-data" class="space-y-6">
  <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">

  <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
    <!-- Left Main Fields -->
    <div class="lg:col-span-8 space-y-5 rounded-2xl border border-slate-200 bg-white p-6">
      <div>
        <label class="block text-xs font-bold text-slate-700 mb-1.5">Tên sản phẩm Demo <span class="text-rose-600">*</span></label>
        <input type="text" name="title" required value="<?= $e((string) ($demo['title'] ?? '')) ?>" placeholder="VD: Aura Commerce — Website Bán Hàng Thời Trang" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-600 focus:outline-none">
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1.5">Danh mục ngành</label>
          <select name="category" class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:border-indigo-600 focus:outline-none">
            <?php foreach ($categories as $code => $label): ?>
              <option value="<?= $e($code) ?>" <?= (($demo['category'] ?? 'corporate') === $code) ? 'selected' : '' ?>><?= $e($label) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1.5">Đường dẫn Slug (bỏ trống tự tạo)</label>
          <input type="text" name="slug" value="<?= $e((string) ($demo['slug'] ?? '')) ?>" placeholder="web-ban-hang-thoi-trang" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-600 focus:outline-none">
        </div>
      </div>

      <div>
        <label class="block text-xs font-bold text-slate-700 mb-1.5">Câu giới thiệu ngắn (Tagline)</label>
        <input type="text" name="tagline" value="<?= $e((string) ($demo['tagline'] ?? '')) ?>" placeholder="Giao diện bán lẻ hiện đại, tối ưu 100% trên điện thoại..." class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-600 focus:outline-none">
      </div>

      <div>
        <label class="block text-xs font-bold text-slate-700 mb-1.5">Tóm tắt SEO (hiển thị trên Google)</label>
        <textarea name="summary" rows="2" placeholder="Mô tả ngắn gọn 1–2 câu về sản phẩm mẫu này..." class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-600 focus:outline-none"><?= $e((string) ($demo['summary'] ?? '')) ?></textarea>
      </div>

      <div>
        <label class="block text-xs font-bold text-slate-700 mb-1.5">Mô tả chi tiết sản phẩm Demo</label>
        <textarea name="description" rows="5" placeholder="Giới thiệu chi tiết bố cục, trải nghiệm người dùng, lợi ích cho khách hàng..." class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-600 focus:outline-none"><?= $e((string) ($demo['description'] ?? '')) ?></textarea>
      </div>

      <div>
        <label class="block text-xs font-bold text-slate-700 mb-1.5">Danh sách tính năng nổi bật (mỗi dòng 1 tính năng)</label>
        <textarea name="features_text" rows="5" placeholder="Giao diện chuẩn Mobile & PC&#10;Tích hợp thanh toán VietQR & Zalo&#10;Tối ưu SEO Google tự động xuất Sitemap" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-600 focus:outline-none"><?= $e($featuresText) ?></textarea>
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
                <img src="<?= $e($gUrl) ?>" alt="Gallery" class="aspect-[16/10] w-full rounded-lg object-cover">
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
        <h3 class="text-sm font-extrabold text-slate-900">Ảnh đại diện &amp; Link xem thử</h3>

        <?php
          $media = $isEdit ? Helpers::demoMedia($demo) : ['auto_live' => false, 'live_url' => '', 'img' => '', 'has_custom_thumb' => false];
          $manualThumbValue = '';
          if ($isEdit) {
              $rawSavedThumb = trim((string) ($demo['thumbnail_url'] ?? ''));
              if ($media['has_custom_thumb'] || (! str_starts_with($media['live_url'], '/live/') && $rawSavedThumb !== '')) {
                  $manualThumbValue = $rawSavedThumb;
              }
          }
        ?>

        <?php if ($isEdit): ?>
          <div class="relative w-full aspect-[16/10] rounded-xl overflow-hidden border border-slate-200 bg-slate-900">
            <?php if ($media['auto_live']): ?>
              <?= Helpers::renderLiveShot($media['live_url'], true) ?>
              <span class="absolute bottom-2 left-2 z-10 rounded-lg bg-emerald-600/95 px-2.5 py-1 text-[11px] font-bold text-white shadow">
                Đang hiển thị tự động theo file .zip
              </span>
            <?php else: ?>
              <img src="<?= $e($media['img']) ?>" alt="Preview" class="w-full h-full object-cover">
            <?php endif; ?>
          </div>
        <?php endif; ?>

        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1.5">Tải ảnh đại diện riêng từ máy (tùy chọn — khuyên dùng 16:10)</label>
          <input type="file" name="thumbnail_file" accept="image/jpeg,image/png,image/webp" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
          <p class="mt-1 text-[11px] text-slate-500">
            <strong>Mặc định để trống:</strong> hệ thống tự động hiển thị giao diện thực tế từ file <code>.zip</code> bạn tải lên. Nếu bạn tải ảnh riêng tại đây, hệ thống sẽ ưu tiên lấy ảnh của bạn.
          </p>
        </div>

        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1.5">Hoặc dán link ảnh thủ công (để trống = Auto theo .zip)</label>
          <input type="text" name="thumbnail_url" value="<?= $e($manualThumbValue) ?>" placeholder="Để trống để tự động lấy giao diện từ gói .zip..." class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs focus:border-indigo-600 focus:outline-none">
          <?php if ($isEdit && $media['has_custom_thumb'] && str_starts_with($media['live_url'], '/live/')): ?>
            <label class="mt-2 flex items-center gap-2 text-[11px] font-semibold text-indigo-700 cursor-pointer">
              <input type="checkbox" name="use_auto_thumbnail" value="1">
              <span>Bỏ ảnh thủ công, chuyển về hiển thị tự động từ gói .zip</span>
            </label>
          <?php endif; ?>
        </div>

        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1.5">Link Live Demo trực tiếp (tùy chọn)</label>
          <input type="text" name="live_url" value="<?= $e((string) ($demo['live_url'] ?? '')) ?>" placeholder="https://... hoặc để trống nếu upload zip bên dưới" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-indigo-600 focus:outline-none">
          <div class="mt-3 rounded-xl border border-dashed border-emerald-300 bg-emerald-50/60 p-3">
            <label class="block text-xs font-bold text-emerald-900 mb-1.5">Upload nguyên dự án (.zip — hỗ trợ đa ngôn ngữ &amp; framework)</label>
            <input type="file" name="demo_zip" accept=".zip,application/zip" class="w-full rounded-lg border border-emerald-200 bg-white px-3 py-2 text-xs">
            <p class="mt-1.5 text-[11px] leading-relaxed text-emerald-900/80">Hỗ trợ mọi loại source (tối đa 150 MB, tự bỏ qua <code>node_modules</code> &amp; <code>.git</code>): <strong>Astro / Vite / React / Vue / Next</strong> (nếu chưa có <code>dist/</code>, hệ thống <strong>tự chạy npm install &amp; npm run build trên server</strong> rồi xóa <code>node_modules</code> chỉ giữ bản giao diện nhẹ — lưu ý chờ ~20–45 giây khi bấm Lưu), <strong>PHP, Laravel/MVC</strong>, <strong>HTML/CSS/JS</strong>. Tự bung ra <code>/live/&lt;slug&gt;/</code>.</p>
            <?php if (! empty($demo['live_url']) && str_starts_with((string) $demo['live_url'], '/live/')): ?>
              <label class="mt-2 flex items-center gap-2 text-[11px] font-semibold text-red-700"><input type="checkbox" name="remove_live_package" value="1"> Gỡ bản demo live hiện tại (<?= $e((string) $demo['live_url']) ?>)</label>
            <?php endif; ?>
          </div>
          <p class="mt-1 text-[11px] text-slate-500">Nếu điền link, khách sẽ có thêm nút <strong>Live Demo</strong> mở khung xem thử Desktop / Tablet / Mobile.</p>
        </div>
      </div>

      <div class="rounded-2xl border border-slate-200 bg-white p-5 space-y-4">
        <h3 class="text-sm font-extrabold text-slate-900">Thông số &amp; Hiển thị</h3>

        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1.5">Nhãn báo giá (mặc định ẩn số tiền công khai)</label>
          <input type="text" name="price_label" value="<?= $e((string) ($demo['price_label'] ?? 'Liên hệ báo giá')) ?>" placeholder="Liên hệ báo giá" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
        </div>

        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1.5">Thời gian bàn giao</label>
          <input type="text" name="delivery_time" value="<?= $e((string) ($demo['delivery_time'] ?? '5 – 7 ngày')) ?>" placeholder="5 – 7 ngày" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
        </div>

        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1.5">Công nghệ (cách nhau dấu phẩy)</label>
          <input type="text" name="tech_stack" value="<?= $e((string) ($demo['tech_stack'] ?? 'PHP 8.4, Tailwind CSS, MySQL, SEO')) ?>" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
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
            <?= $isEdit ? 'Lưu thay đổi' : 'Đăng Demo ngay' ?>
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
      Quá trình này thường mất <strong>15 – 50 giây</strong>, vui lòng giữ nguyên tab này.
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
})();
</script>
