<?php
/** @var list<array<string, mixed>> $industries */
/** @var array<string, int> $counts */
/** @var int $unassignedCount */
/** @var string $csrf */

use SyncViet\Helpers;

$e = static fn (?string $s): string => Helpers::e($s);
$totalIndustries = count($industries);
$activeIndustries = 0;
foreach ($industries as $ind) {
    if (! empty($ind['is_active'])) {
        $activeIndustries++;
    }
}
?>
<div class="space-y-6">
  <div class="flex flex-wrap items-center justify-between gap-3">
    <div class="space-y-1">
      <p class="text-sm text-slate-600">
        Quản lý danh sách <strong><?= $totalIndustries ?> ngành nghề</strong> (<?= $activeIndustries ?> đang hiển thị) dùng chung cho bộ lọc khách hàng và phân loại nhanh từng mẫu giao diện.
      </p>
      <?php if ($unassignedCount > 0): ?>
        <p class="text-xs text-amber-900">
          Hiện còn <strong><?= $unassignedCount ?> mẫu</strong> chưa chọn ngành nghề —
          <a href="/admin/demos" class="font-bold text-indigo-700 hover:underline">Mở Kho mẫu để gắn nhanh ↗</a>
        </p>
      <?php endif; ?>
    </div>
    <a href="/admin/demos" class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50 transition">
      ← Quay lại Kho mẫu
    </a>
  </div>

  <!-- Add New Industry Form -->
  <form method="POST" action="/admin/industries/save" class="rounded-2xl border border-dashed border-indigo-300 bg-indigo-50/40 p-5 space-y-4">
    <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
    <input type="hidden" name="id" value="0">
    <input type="hidden" name="is_active" value="1">
    <div class="flex flex-wrap items-center justify-between gap-2">
      <h3 class="text-sm font-extrabold text-indigo-900">+ Thêm ngành nghề mới</h3>
      <span class="text-[11px] text-slate-600">Đường dẫn (slug) và thứ tự có thể bỏ trống để hệ thống tự điền</span>
    </div>
    <div class="sv-ind-add-grid">
      <div>
        <label class="block text-[11px] font-bold text-slate-700 mb-1">Tên ngành nghề <span class="text-rose-600">*</span></label>
        <input type="text" name="name" required placeholder="VD: Mỹ phẩm & Làm đẹp" class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs focus:border-indigo-600 focus:outline-none">
      </div>
      <div>
        <label class="block text-[11px] font-bold text-slate-700 mb-1">Đường dẫn tĩnh (tùy chọn)</label>
        <input type="text" name="slug" placeholder="my-pham-lam-dep" class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs focus:border-indigo-600 focus:outline-none">
      </div>
      <div class="flex items-end gap-2">
        <div class="flex-1">
          <label class="block text-[11px] font-bold text-slate-700 mb-1">Thứ tự</label>
          <input type="number" name="sort_order" value="<?= $totalIndustries + 1 ?>" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs focus:border-indigo-600 focus:outline-none">
        </div>
        <button type="submit" class="rounded-xl bg-indigo-600 px-4 py-2 text-xs font-bold text-white hover:bg-indigo-700 transition cursor-pointer shrink-0">
          Thêm mới
        </button>
      </div>
    </div>
  </form>

  <!-- Industry List with Inline Edit -->
  <div class="rounded-2xl border border-slate-200 bg-white shadow-xs overflow-hidden">
    <div class="border-b border-slate-200 bg-slate-50 px-5 py-3 flex items-center justify-between gap-3">
      <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-700">Danh sách ngành nghề hiện có</h3>
      <span class="text-[11px] text-slate-500">Sửa trực tiếp từng dòng rồi bấm <strong>Lưu</strong></span>
    </div>

    <?php if ($industries === []): ?>
      <div class="p-8 text-center text-sm text-slate-500">
        Chưa có ngành nghề nào. Hãy thêm ngành nghề đầu tiên ở khung phía trên.
      </div>
    <?php else: ?>
      <div class="divide-y divide-slate-100">
        <?php foreach ($industries as $ind): ?>
          <?php
            $indId = (int) $ind['id'];
            $indSlug = (string) ($ind['slug'] ?? '');
            $demoCount = $counts[$indSlug] ?? 0;
            $isActive = ! empty($ind['is_active']);
          ?>
          <div class="sv-ind-row">
            <form method="POST" action="/admin/industries/save" class="sv-ind-row-grid">
              <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
              <input type="hidden" name="id" value="<?= $indId ?>">

              <div>
                <label class="block text-[10px] font-bold uppercase text-slate-400 mb-1 lg:hidden">Tên ngành nghề</label>
                <input type="text" name="name" required value="<?= $e((string) $ind['name']) ?>" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-900 focus:border-indigo-600 focus:outline-none">
              </div>

              <div>
                <label class="block text-[10px] font-bold uppercase text-slate-400 mb-1 lg:hidden">Đường dẫn (slug)</label>
                <input type="text" name="slug" value="<?= $e($indSlug) ?>" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-mono text-slate-600 focus:border-indigo-600 focus:bg-white focus:outline-none">
              </div>

              <div class="sv-ind-row-meta">
                <input type="number" name="sort_order" value="<?= (int) $ind['sort_order'] ?>" title="Thứ tự sắp xếp" style="width:68px" class="rounded-xl border border-slate-300 bg-white px-2.5 py-2 text-xs text-center focus:border-indigo-600 focus:outline-none">
                <label class="inline-flex items-center gap-1.5 text-xs font-semibold cursor-pointer <?= $isActive ? 'text-emerald-700' : 'text-slate-400' ?>">
                  <input type="checkbox" name="is_active" value="1" <?= $isActive ? 'checked' : '' ?>>
                  <span>Hiện</span>
                </label>
              </div>

              <div class="sv-ind-row-actions">
                <span class="rounded-full px-2.5 py-1 text-[11px] font-bold <?= $demoCount > 0 ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-500' ?>">
                  <?= $demoCount ?> mẫu
                </span>
                <div class="flex items-center gap-1.5">
                  <button type="submit" class="rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-bold text-white hover:bg-indigo-600 transition cursor-pointer">
                    Lưu
                  </button>
                  <button
                    type="submit"
                    form="del-ind-<?= $indId ?>"
                    onclick="return confirm('Xóa ngành nghề &quot;<?= $e((string) $ind['name']) ?>&quot;?<?= $demoCount > 0 ? ' ('.$demoCount.' mẫu đang gắn sẽ tự chuyển về Chưa chọn ngành nghề)' : '' ?>')"
                    class="sv-ind-del-btn"
                  >
                    Xóa
                  </button>
                </div>
              </div>
            </form>
            <form id="del-ind-<?= $indId ?>" method="POST" action="/admin/industries/<?= $indId ?>/delete" class="hidden">
              <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
            </form>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>
