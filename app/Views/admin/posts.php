<?php
/** @var list<array<string, mixed>> $posts */
/** @var string $csrf */

use SyncViet\Helpers;

$e = static fn (?string $s): string => Helpers::e($s);
?>
<div class="flex flex-wrap items-center justify-between gap-3">
  <p class="text-sm text-slate-600">Tổng cộng <strong><?= count($posts) ?></strong> bài viết chuyên môn. Mỗi bài xuất bản đều tự động thêm vào sơ đồ trang.</p>
  <a href="/admin/posts/create" class="rounded-xl bg-indigo-600 px-4 py-2.5 text-xs font-bold text-white hover:bg-indigo-700 transition">
    + Viết bài mới
  </a>
</div>

<div class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
  <div class="divide-y divide-slate-100">
    <?php foreach ($posts as $post): ?>
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-4">
        <div class="min-w-0">
          <div class="flex items-center gap-2 text-xs">
            <?php $isScheduled = empty($post['is_published']) && ! empty($post['scheduled_at']); ?>
            <span class="rounded-full px-2 py-0.5 font-bold <?= ! empty($post['is_published']) ? 'bg-emerald-50 text-emerald-700' : ($isScheduled ? 'bg-amber-50 text-amber-700' : 'bg-slate-100 text-slate-600') ?>">
              <?= ! empty($post['is_published']) ? 'Đã đăng' : ($isScheduled ? 'Hẹn đăng: '.$e(Helpers::formatDateTime((string) $post['scheduled_at'])) : 'Nháp') ?>
            </span>
            <span class="font-semibold text-indigo-600"><?= $e((string) $post['category']) ?></span>
            <span class="text-slate-400">&middot; <?= (int) $post['views_count'] ?> lượt xem</span>
          </div>
          <h3 class="mt-1 text-sm font-bold text-slate-900"><?= $e((string) $post['title']) ?></h3>
          <p class="text-xs text-slate-500 truncate"><?= $e((string) $post['excerpt']) ?></p>
        </div>

        <div class="flex items-center gap-2 shrink-0">
          <a href="/admin/posts/<?= (int) $post['id'] ?>/edit" class="rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-600">Sửa</a>
          <a href="/bai-viet/<?= $e((string) $post['slug']) ?>" target="_blank" class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">Xem ↗</a>
          <form method="POST" action="/admin/posts/<?= (int) $post['id'] ?>/delete" onsubmit="return confirm('Xóa bài viết này?')">
            <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
            <button type="submit" class="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-rose-600 hover:bg-rose-50 cursor-pointer">Xóa</button>
          </form>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</div>
