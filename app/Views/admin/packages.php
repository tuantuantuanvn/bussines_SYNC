<?php
/** @var list<array<string, mixed>> $packages */
/** @var string $csrf */

use SyncViet\Helpers;

$e = static fn (?string $s): string => Helpers::e($s);
?>
<div class="space-y-6">
  <p class="text-sm text-slate-600">Chỉnh sửa trực tiếp các gói dịch vụ hiển thị trên Trang chủ <code>syncviet.com</code>.</p>

  <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
    <?php foreach ($packages as $pkg): ?>
      <?php $feats = implode("\n", Helpers::decodeStringList((string) ($pkg['features_json'] ?? ''))); ?>
      <form method="POST" action="/admin/packages/save" class="rounded-2xl border border-slate-200 bg-white p-5 space-y-3 shadow-xs">
        <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
        <input type="hidden" name="id" value="<?= (int) $pkg['id'] ?>">

        <div class="flex items-center justify-between">
          <h3 class="text-sm font-extrabold text-slate-900">Gói #<?= (int) $pkg['id'] ?>: <?= $e((string) $pkg['name']) ?></h3>
          <div class="flex items-center gap-3 text-xs">
            <label class="inline-flex items-center gap-1 cursor-pointer">
              <input type="checkbox" name="is_popular" value="1" <?= ! empty($pkg['is_popular']) ? 'checked' : '' ?>>
              <span class="font-semibold text-indigo-700">Nổi bật</span>
            </label>
            <label class="inline-flex items-center gap-1 cursor-pointer">
              <input type="checkbox" name="is_active" value="1" <?= ! empty($pkg['is_active']) ? 'checked' : '' ?>>
              <span>Hiển thị</span>
            </label>
          </div>
        </div>

        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="block text-[11px] font-bold text-slate-600 mb-1">Tên gói</label>
            <input type="text" name="name" required value="<?= $e((string) $pkg['name']) ?>" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
          </div>
          <div>
            <label class="block text-[11px] font-bold text-slate-600 mb-1">Nhãn phụ nổi bật</label>
            <input type="text" name="badge" value="<?= $e((string) ($pkg['badge'] ?? '')) ?>" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
          </div>
        </div>

        <div>
          <label class="block text-[11px] font-bold text-slate-600 mb-1">Giá theo năm (để trống = Liên hệ báo giá)</label>
          <div class="sv-price-input-wrap">
            <input type="text" name="price_display" value="<?= $e((string) $pkg['price_display']) ?>" data-price-preview="pkgPricePreview-<?= (int) $pkg['id'] ?>" placeholder="VD: 500000 hoặc 500000 - 1000000" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-bold text-indigo-700">
            <span class="sv-price-suffix">đ / năm</span>
          </div>
          <div id="pkgPricePreview-<?= (int) $pkg['id'] ?>" class="sv-price-preview"></div>
        </div>

        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="block text-[11px] font-bold text-slate-600 mb-1">Ghi chú thời gian</label>
            <input type="text" name="billing_note" value="<?= $e((string) ($pkg['billing_note'] ?? '')) ?>" placeholder="VD: Gia hạn hằng năm" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
          </div>
          <div>
            <label class="block text-[11px] font-bold text-slate-600 mb-1">Thứ tự</label>
            <input type="number" name="sort_order" value="<?= (int) $pkg['sort_order'] ?>" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
          </div>
        </div>

        <div>
          <label class="block text-[11px] font-bold text-slate-600 mb-1">Mô tả ngắn</label>
          <textarea name="description" rows="2" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs"><?= $e((string) $pkg['description']) ?></textarea>
        </div>

        <div>
          <label class="block text-[11px] font-bold text-slate-600 mb-1">Danh sách quyền lợi (mỗi dòng 1 mục)</label>
          <textarea name="features_text" rows="5" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs"><?= $e($feats) ?></textarea>
        </div>

        <div class="flex items-center justify-between pt-2">
          <button type="submit" class="rounded-xl bg-indigo-600 px-4 py-2 text-xs font-bold text-white hover:bg-indigo-700 cursor-pointer">Lưu gói này</button>
          <button type="submit" form="del-pkg-<?= (int) $pkg['id'] ?>" onclick="return confirm('Xóa gói này?')" class="text-xs font-semibold text-rose-600 hover:underline cursor-pointer">Xóa gói</button>
        </div>
      </form>
      <form id="del-pkg-<?= (int) $pkg['id'] ?>" method="POST" action="/admin/packages/<?= (int) $pkg['id'] ?>/delete" class="hidden">
        <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
      </form>
    <?php endforeach; ?>
  </div>

  <!-- Add New Package Card -->
  <form method="POST" action="/admin/packages/save" class="rounded-2xl border border-dashed border-indigo-300 bg-indigo-50/40 p-6 space-y-4">
    <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
    <input type="hidden" name="id" value="0">
    <input type="hidden" name="is_active" value="1">
    <h3 class="text-sm font-extrabold text-indigo-900">+ Thêm gói dịch vụ mới</h3>
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
      <input type="text" name="name" required placeholder="Tên gói (VD: Gói Chăm Sóc Trang Web)" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs">
      <div>
        <div class="sv-price-input-wrap">
          <input type="text" name="price_display" data-price-preview="pkgNewPricePreview" placeholder="Giá theo năm (VD: 500000 - 1000000)" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs">
          <span class="sv-price-suffix">đ / năm</span>
        </div>
        <div id="pkgNewPricePreview" class="sv-price-preview"></div>
      </div>
      <input type="text" name="billing_note" placeholder="Ghi chú (VD: Gia hạn hàng năm)" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs">
    </div>
    <textarea name="description" rows="2" placeholder="Mô tả ngắn gói dịch vụ..." class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs"></textarea>
    <textarea name="features_text" rows="3" placeholder="Mỗi dòng 1 quyền lợi..." class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs"></textarea>
    <button type="submit" class="rounded-xl bg-indigo-600 px-5 py-2.5 text-xs font-bold text-white hover:bg-indigo-700 cursor-pointer">Thêm gói mới</button>
  </form>
</div>
