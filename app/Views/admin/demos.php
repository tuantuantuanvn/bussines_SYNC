<?php
/** @var list<array<string, mixed>> $demos */
/** @var string $csrf */

use SyncViet\Helpers;

$e = static fn (?string $s): string => Helpers::e($s);
?>
<div class="flex flex-wrap items-center justify-between gap-3">
  <p class="text-sm text-slate-600">Tổng cộng <strong><?= count($demos) ?></strong> sản phẩm Demo. Khách hàng có thể lọc, xem ảnh và đặt làm theo từng mẫu.</p>
  <a href="/admin/demos/create" class="inline-flex items-center gap-1.5 rounded-xl bg-indigo-600 px-4 py-2.5 text-xs font-bold text-white hover:bg-indigo-700 transition">
    + Đăng sản phẩm Demo mới
  </a>
</div>

<div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
  <?php foreach ($demos as $demo): ?>
    <?php $media = Helpers::demoMedia($demo); ?>
    <div class="flex flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
      <div class="relative aspect-[16/10] bg-slate-100 overflow-hidden">
        <?php if ($media['auto_live']): ?>
          <?= Helpers::renderLiveShot($media['live_url']) ?>
        <?php else: ?>
          <img src="<?= $e($media['img']) ?>" alt="<?= $e((string) $demo['title']) ?>" class="h-full w-full object-cover">
        <?php endif; ?>
        <div class="absolute top-2.5 left-2.5 flex flex-wrap gap-1.5 z-10">
          <span class="rounded-full bg-slate-900/80 px-2.5 py-0.5 text-[11px] font-semibold text-white">
            <?= $e(Helpers::demoCategoryLabel((string) $demo['category'])) ?>
          </span>
          <?php if ($media['auto_live']): ?>
            <span class="rounded-full bg-emerald-600/90 px-2.5 py-0.5 text-[11px] font-bold text-white">Ảnh Auto (.zip)</span>
          <?php endif; ?>
          <?php if (! empty($demo['is_featured'])): ?>
            <span class="rounded-full bg-amber-400 px-2.5 py-0.5 text-[11px] font-bold text-slate-950">Nổi bật</span>
          <?php endif; ?>
        </div>
        <span class="absolute top-2.5 right-2.5 z-10 rounded-full px-2.5 py-0.5 text-[11px] font-bold <?= ! empty($demo['is_published']) ? 'bg-emerald-500 text-white' : 'bg-slate-600 text-white' ?>">
          <?= ! empty($demo['is_published']) ? 'Đang hiện' : 'Đang ẩn' ?>
        </span>
      </div>

      <div class="flex flex-1 flex-col p-4">
        <h3 class="text-sm font-bold text-slate-900 line-clamp-2"><?= $e((string) $demo['title']) ?></h3>
        <p class="mt-1 text-xs text-slate-500">
          <?= $e((string) ($demo['price_label'] ?: 'Liên hệ')) ?> &middot; <?= (int) $demo['views_count'] ?> lượt xem
        </p>

        <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-slate-100 pt-3">
          <a href="/admin/demos/<?= (int) $demo['id'] ?>/edit" class="rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-600">Sửa</a>
          <a href="/demo/<?= $e((string) $demo['slug']) ?>" target="_blank" class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">Xem ↗</a>
          <form method="POST" action="/admin/demos/<?= (int) $demo['id'] ?>/toggle" class="inline">
            <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
            <button type="submit" class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer">
              <?= ! empty($demo['is_published']) ? 'Ẩn' : 'Hiện' ?>
            </button>
          </form>
          <form method="POST" action="/admin/demos/<?= (int) $demo['id'] ?>/delete" onsubmit="return confirm('Xóa vĩnh viễn sản phẩm Demo này?')" class="ms-auto">
            <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
            <button type="submit" class="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-rose-600 hover:bg-rose-50 cursor-pointer">Xóa</button>
          </form>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>
