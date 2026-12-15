<?php
/** @var array<string, int> $stats */
/** @var list<array<string, mixed>> $recentLeads */
/** @var list<array<string, mixed>> $topDemos */

use SyncViet\Helpers;

$e = static fn (?string $s): string => Helpers::e($s);
$statuses = Helpers::leadStatuses();
?>
<!-- KPI Cards -->
<div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
  <div class="rounded-2xl border border-slate-200 bg-white p-5">
    <p class="text-xs font-semibold text-slate-500">Yêu cầu báo giá mới</p>
    <p class="mt-2 text-3xl font-extrabold text-indigo-600"><?= $stats['new_leads'] ?></p>
    <p class="mt-1 text-xs text-slate-500">Tổng <?= $stats['total_leads'] ?> khách đã liên hệ</p>
  </div>
  <div class="rounded-2xl border border-slate-200 bg-white p-5">
    <p class="text-xs font-semibold text-slate-500">Khách đã chốt đơn</p>
    <p class="mt-2 text-3xl font-extrabold text-emerald-600"><?= $stats['won_leads'] ?></p>
    <p class="mt-1 text-xs text-slate-500">Cập nhật thủ công trong mục Khách báo giá</p>
  </div>
  <div class="rounded-2xl border border-slate-200 bg-white p-5">
    <p class="text-xs font-semibold text-slate-500">Mẫu giao diện đang hiện</p>
    <p class="mt-2 text-3xl font-extrabold text-slate-900"><?= $stats['published_demos'] ?> / <?= $stats['total_demos'] ?></p>
    <p class="mt-1 text-xs text-slate-500"><?= number_format($stats['demo_views']) ?> tổng lượt xem mẫu</p>
  </div>
  <div class="rounded-2xl border border-slate-200 bg-white p-5">
    <p class="text-xs font-semibold text-slate-500">Bài viết chuyên môn</p>
    <p class="mt-2 text-3xl font-extrabold text-slate-900"><?= $stats['total_posts'] ?></p>
    <p class="mt-1 text-xs text-slate-500">Tự động cập nhật vào sơ đồ trang</p>
  </div>
</div>

<div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
  <!-- Recent Leads -->
  <div class="lg:col-span-7 rounded-2xl border border-slate-200 bg-white overflow-hidden">
    <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
      <h2 class="text-sm font-extrabold text-slate-900">Khách báo giá gần nhất</h2>
      <a href="/admin/leads" class="text-xs font-bold text-indigo-600 hover:underline">Xem tất cả →</a>
    </div>

    <?php if ($recentLeads === []): ?>
      <div class="p-8 text-center text-sm text-slate-500">Chưa có khách gửi yêu cầu báo giá nào.</div>
    <?php else: ?>
      <div class="divide-y divide-slate-100">
        <?php foreach ($recentLeads as $lead): ?>
          <?php $st = $statuses[(string) $lead['status']] ?? $statuses['new']; ?>
          <div class="px-5 py-3.5 flex items-start justify-between gap-3">
            <div class="min-w-0">
              <p class="text-sm font-bold text-slate-900">
                <?= $e((string) $lead['full_name']) ?>
                <span class="font-normal text-slate-500">&middot; <?= $e((string) $lead['phone']) ?></span>
              </p>
              <p class="mt-0.5 truncate text-xs text-slate-600"><?= $e((string) ($lead['service_interest'] ?: $lead['message'] ?: 'Yêu cầu tư vấn chung')) ?></p>
              <p class="mt-1 text-[11px] text-slate-400"><?= $e(Helpers::formatDateTime((string) $lead['created_at'])) ?></p>
            </div>
            <span class="shrink-0 rounded-full border px-2.5 py-0.5 text-[11px] font-semibold <?= $st['badge'] ?>">
              <?= $e($st['label']) ?>
            </span>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>

  <!-- Top Viewed Demos -->
  <div class="lg:col-span-5 rounded-2xl border border-slate-200 bg-white overflow-hidden">
    <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
      <h2 class="text-sm font-extrabold text-slate-900">Mẫu giao diện được xem nhiều</h2>
      <a href="/admin/demos" class="text-xs font-bold text-indigo-600 hover:underline">Quản lý →</a>
    </div>
    <div class="divide-y divide-slate-100">
      <?php foreach ($topDemos as $d): ?>
        <div class="px-5 py-3.5 flex items-center justify-between gap-3">
          <div class="min-w-0">
            <a href="/admin/demos/<?= (int) $d['id'] ?>/edit" class="block truncate text-sm font-semibold text-slate-900 hover:text-indigo-600">
              <?= $e((string) $d['title']) ?>
            </a>
            <p class="text-xs text-slate-500"><?= $e(Helpers::demoCategoryLabel((string) $d['category'])) ?></p>
          </div>
          <span class="shrink-0 rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-bold text-slate-700"><?= (int) $d['views_count'] ?> lượt xem</span>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>
