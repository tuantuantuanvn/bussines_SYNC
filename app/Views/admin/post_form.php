<?php
/** @var array<string, mixed>|null $post */
/** @var string $csrf */

use SyncViet\Helpers;

$e = static fn (?string $s): string => Helpers::e($s);
$isEdit = $post !== null;
$action = $isEdit ? '/admin/posts/'.(int) $post['id'].'/update' : '/admin/posts/store';
?>
<form method="POST" action="<?= $e($action) ?>" enctype="multipart/form-data" class="rounded-2xl border border-slate-200 bg-white p-6 space-y-5 max-w-4xl">
  <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">

  <div>
    <label class="block text-xs font-bold text-slate-700 mb-1.5">Tiêu đề bài viết <span class="text-rose-600">*</span></label>
    <input type="text" name="title" required value="<?= $e((string) ($post['title'] ?? '')) ?>" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-600 focus:outline-none">
  </div>

  <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
    <div>
      <label class="block text-xs font-bold text-slate-700 mb-1.5">Chuyên mục</label>
      <input type="text" name="category" value="<?= $e((string) ($post['category'] ?? 'Kinh nghiệm thiết kế')) ?>" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
    </div>
    <div>
      <label class="block text-xs font-bold text-slate-700 mb-1.5">Đường dẫn tĩnh (bỏ trống tự tạo)</label>
      <input type="text" name="slug" value="<?= $e((string) ($post['slug'] ?? '')) ?>" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
    </div>
  </div>

  <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
    <div>
      <label class="block text-xs font-bold text-slate-700 mb-1.5">Tải ảnh bìa mới (JPG/PNG/WebP)</label>
      <input type="file" name="cover_file" accept="image/jpeg,image/png,image/webp" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
    </div>
    <div>
      <label class="block text-xs font-bold text-slate-700 mb-1.5">Hoặc đường dẫn ảnh bìa</label>
      <input type="text" name="cover_url" value="<?= $e((string) ($post['cover_url'] ?? '')) ?>" placeholder="/assets/demos/demo-corporate.png" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
    </div>
  </div>

  <div>
    <label class="block text-xs font-bold text-slate-700 mb-1.5">Đoạn tóm tắt tìm kiếm</label>
    <textarea name="excerpt" rows="2" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm"><?= $e((string) ($post['excerpt'] ?? '')) ?></textarea>
  </div>

  <div>
    <label class="block text-xs font-bold text-slate-700 mb-1.5">Nội dung bài viết <span class="text-rose-600">*</span></label>
    <textarea name="content" rows="12" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm leading-relaxed"><?= $e((string) ($post['content'] ?? '')) ?></textarea>
  </div>

  <?php
    $schedRaw = (string) ($post['scheduled_at'] ?? '');
    $schedInput = '';
    if ($schedRaw !== '') {
        $schedTs = strtotime($schedRaw);
        if ($schedTs !== false) {
            $schedInput = date('Y-m-d\TH:i', $schedTs);
        }
    }
  ?>
  <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-start rounded-xl border border-slate-200 bg-slate-50 p-4">
    <div>
      <label class="inline-flex items-center gap-2 text-sm font-semibold text-slate-700 cursor-pointer">
        <input id="postPublishCb" type="checkbox" name="is_published" value="1" <?= (! $isEdit || ! empty($post['is_published'])) && $schedInput === '' ? 'checked' : '' ?>>
        <span>Xuất bản công khai ngay</span>
      </label>
      <p class="mt-1 text-[11px] text-slate-500">Khi đăng công khai, bài viết tự động vào sơ đồ trang và gửi thông báo IndexNow.</p>
    </div>
    <div>
      <label class="block text-xs font-bold text-slate-700 mb-1">Hoặc hẹn giờ tự động đăng (tùy chọn)</label>
      <input id="postSchedInput" type="datetime-local" name="scheduled_at" value="<?= $e($schedInput) ?>" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs">
      <p class="mt-1 text-[11px] text-slate-500">Nếu chọn thời điểm trong tương lai, bài sẽ ở trạng thái chờ và tự đăng đúng giờ qua Cron (kèm báo Telegram).</p>
    </div>
  </div>
  <script>
    (function () {
      var cb = document.getElementById('postPublishCb');
      var dt = document.getElementById('postSchedInput');
      if (cb && dt) {
        dt.addEventListener('change', function () {
          if (dt.value) cb.checked = false;
        });
        cb.addEventListener('change', function () {
          if (cb.checked) dt.value = '';
        });
      }
    })();
  </script>

  <div class="flex items-center gap-3 pt-2">
    <button type="submit" class="rounded-xl bg-indigo-600 px-6 py-2.5 text-sm font-bold text-white hover:bg-indigo-700 cursor-pointer">
      <?= $isEdit ? 'Lưu bài viết' : 'Đăng bài ngay' ?>
    </button>
    <a href="/admin/posts" class="rounded-xl border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Quay lại</a>
  </div>
</form>
