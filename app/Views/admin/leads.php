<?php
/** @var list<array<string, mixed>> $leads */
/** @var string $statusFilter */
/** @var string $csrf */

use SyncViet\Helpers;

$e = static fn (?string $s): string => Helpers::e($s);
$statuses = Helpers::leadStatuses();
?>
<div class="flex flex-wrap items-center gap-2">
  <a href="/admin/leads" class="rounded-full px-3.5 py-1.5 text-xs font-bold <?= $statusFilter === 'all' ? 'bg-indigo-600 text-white' : 'border border-slate-200 bg-white text-slate-700' ?>">Tất cả</a>
  <?php foreach ($statuses as $code => $meta): ?>
    <a href="/admin/leads?status=<?= $e($code) ?>" class="rounded-full px-3.5 py-1.5 text-xs font-bold <?= $statusFilter === $code ? 'bg-indigo-600 text-white' : 'border border-slate-200 bg-white text-slate-700' ?>">
      <?= $e($meta['label']) ?>
    </a>
  <?php endforeach; ?>
</div>

<?php if ($leads === []): ?>
  <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center text-sm text-slate-500">
    Chưa có khách hàng yêu cầu báo giá nào trong mục này.
  </div>
<?php else: ?>
  <div class="space-y-4">
    <?php foreach ($leads as $lead): ?>
      <?php
        $stCode = (string) ($lead['status'] ?? 'new');
        $st = $statuses[$stCode] ?? $statuses['new'];
        $phoneDigits = preg_replace('/[^\d]/', '', (string) $lead['phone']) ?? '';
      ?>
      <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs space-y-4">
        <div class="flex flex-wrap items-start justify-between gap-3">
          <div>
            <div class="flex flex-wrap items-center gap-2">
              <h3 class="text-base font-extrabold text-slate-900"><?= $e((string) $lead['full_name']) ?></h3>
              <span class="rounded-full border px-2.5 py-0.5 text-[11px] font-bold <?= $st['badge'] ?>"><?= $e($st['label']) ?></span>
              <span class="text-xs text-slate-400">#<?= (int) $lead['id'] ?> &middot; <?= $e(Helpers::formatDateTime((string) $lead['created_at'])) ?></span>
            </div>
            <div class="mt-2 flex flex-wrap items-center gap-3 text-sm">
              <a href="tel:<?= $e($phoneDigits) ?>" class="font-bold text-indigo-600 hover:underline">📞 <?= $e((string) $lead['phone']) ?></a>
              <?php if ($phoneDigits !== ''): ?>
                <a href="https://zalo.me/<?= $e($phoneDigits) ?>" target="_blank" rel="noopener noreferrer" class="rounded-lg bg-blue-50 px-2.5 py-1 text-xs font-bold text-blue-700 hover:bg-blue-100">Mở Zalo ↗</a>
              <?php endif; ?>
              <?php if (! empty($lead['budget'])): ?>
                <span class="rounded-lg bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700">Ngân sách: <?= $e((string) $lead['budget']) ?></span>
              <?php endif; ?>
            </div>
          </div>

          <form method="POST" action="/admin/leads/<?= (int) $lead['id'] ?>/delete" onsubmit="return confirm('Xóa yêu cầu báo giá này?')">
            <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
            <button type="submit" class="rounded-lg px-2.5 py-1 text-xs font-semibold text-rose-600 hover:bg-rose-50 cursor-pointer">Xóa</button>
          </form>
        </div>

        <?php if (! empty($lead['service_interest']) || ! empty($lead['message'])): ?>
          <div class="rounded-xl bg-slate-50 border border-slate-100 p-3.5 text-sm text-slate-700 space-y-1">
            <?php if (! empty($lead['service_interest'])): ?>
              <p><strong>Quan tâm:</strong> <?= $e((string) $lead['service_interest']) ?></p>
            <?php endif; ?>
            <?php if (! empty($lead['message'])): ?>
              <p><strong>Nội dung:</strong> <?= nl2br($e((string) $lead['message'])) ?></p>
            <?php endif; ?>
          </div>
        <?php endif; ?>

        <form method="POST" action="/admin/leads/<?= (int) $lead['id'] ?>/status" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 pt-1">
          <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
          <select name="status" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-semibold">
            <?php foreach ($statuses as $code => $meta): ?>
              <option value="<?= $e($code) ?>" <?= $stCode === $code ? 'selected' : '' ?>><?= $e($meta['label']) ?></option>
            <?php endforeach; ?>
          </select>
          <input type="text" name="admin_note" value="<?= $e((string) ($lead['admin_note'] ?? '')) ?>" placeholder="Ghi chú nội bộ (VD: Đã gửi báo giá, hẹn chiều gọi lại)..." class="flex-1 rounded-xl border border-slate-300 px-3 py-2 text-xs">
          <button type="submit" class="rounded-xl bg-slate-900 px-4 py-2 text-xs font-bold text-white hover:bg-indigo-600 cursor-pointer">Cập nhật</button>
        </form>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
