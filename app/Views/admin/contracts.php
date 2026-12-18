<?php
/** @var list<array<string, mixed>> $contracts */
/** @var string $statusFilter */
/** @var array{total_count: int, signed_count: int, signed_value: int, collected_value: int} $summary */
/** @var string $baseUrl */
/** @var string $csrf */

use SyncViet\Contracts;
use SyncViet\Helpers;

$e = static fn (?string $s): string => Helpers::e($s);
$statuses = Contracts::statuses();
?>
<div class="space-y-6">
  <!-- KPI Strip -->
  <div class="sv-ct-kpis">
    <div class="sv-ct-kpi">
      <small>Tổng hợp đồng</small>
      <b><?= (int) $summary['total_count'] ?></b>
    </div>
    <div class="sv-ct-kpi">
      <small>Đã ký / Triển khai</small>
      <b style="color:#047857"><?= (int) $summary['signed_count'] ?></b>
    </div>
    <div class="sv-ct-kpi">
      <small>Giá trị đã ký</small>
      <b><?= $e(Contracts::formatVnd((int) $summary['signed_value'])) ?></b>
    </div>
    <div class="sv-ct-kpi">
      <small>Thực thu (Cọc + Tất toán)</small>
      <b style="color:#4338ca"><?= $e(Contracts::formatVnd((int) $summary['collected_value'])) ?></b>
    </div>
  </div>

  <!-- Filter & Action Bar -->
  <div class="flex flex-wrap items-center justify-between gap-3">
    <div class="flex flex-wrap items-center gap-1.5">
      <a href="/admin/contracts" class="rounded-xl px-3 py-1.5 text-xs font-bold transition <?= $statusFilter === 'all' ? 'bg-slate-900 text-white' : 'border border-slate-200 bg-white text-slate-600 hover:bg-slate-50' ?>">
        Tất cả
      </a>
      <?php foreach ($statuses as $stKey => $stLabel): ?>
        <a href="/admin/contracts?status=<?= $e($stKey) ?>" class="rounded-xl px-3 py-1.5 text-xs font-bold transition <?= $statusFilter === $stKey ? 'bg-slate-900 text-white' : 'border border-slate-200 bg-white text-slate-600 hover:bg-slate-50' ?>">
          <?= $e($stLabel) ?>
        </a>
      <?php endforeach; ?>
    </div>

    <div class="flex flex-wrap items-center gap-2">
      <a href="/admin/settings" class="rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50">
        Cài đặt Bên B &amp; VietQR
      </a>
      <a href="/admin/contracts/create" class="inline-flex items-center gap-1.5 rounded-xl bg-indigo-600 px-4 py-2.5 text-xs font-bold text-white hover:bg-indigo-700 transition">
        + Tạo hợp đồng mới
      </a>
    </div>
  </div>

  <?php if ($contracts === []): ?>
    <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center space-y-3">
      <p class="text-sm font-bold text-slate-800">Chưa có hợp đồng nào<?= $statusFilter !== 'all' ? ' ở trạng thái này' : '' ?>.</p>
      <p class="text-xs text-slate-500">Tạo hợp đồng kèm bảng giá chi tiết để gửi đường dẫn riêng cho khách hàng xem, theo dõi tiến độ, quét VietQR đặt cọc và ký tay online.</p>
      <div class="pt-1">
        <a href="/admin/contracts/create" class="inline-flex items-center gap-1.5 rounded-xl bg-indigo-600 px-5 py-2.5 text-xs font-bold text-white hover:bg-indigo-700">
          + Tạo hợp đồng đầu tiên
        </a>
      </div>
    </div>
  <?php else: ?>
    <div class="space-y-3">
      <?php foreach ($contracts as $ct): ?>
        <?php
          $ctId = (int) $ct['id'];
          $ctStatus = (string) ($ct['status'] ?? 'draft');
          $shareUrl = rtrim($baseUrl, '/').'/hop-dong/'.(string) $ct['access_token'];
          $items = Contracts::decodeItems((string) ($ct['items_json'] ?? '[]'));
          $prog = Contracts::progressStats($items);
          $totalAmt = (int) ($ct['total_amount'] ?? 0);
          $depAmt = (int) ($ct['deposit_amount'] ?? 0);
          $depPct = (int) ($ct['deposit_percent'] ?? 50);
          $isSigned = ! empty($ct['client_signed_at']);
        ?>
        <div class="sv-ct-card">
          <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="space-y-1 min-w-0">
              <div class="flex flex-wrap items-center gap-2">
                <span class="rounded-lg bg-slate-100 px-2.5 py-1 font-mono text-xs font-bold text-slate-800"><?= $e((string) $ct['contract_code']) ?></span>
                <span class="sv-ct-badge sv-ct-st-<?= $e($ctStatus) ?>"><?= $e(Contracts::statusLabel($ctStatus)) ?></span>
                <?php if ($isSigned): ?>
                  <span class="sv-ct-badge sv-ct-st-signed">✓ Đã ký <?= $e(Helpers::formatDate((string) $ct['client_signed_at'])) ?></span>
                <?php endif; ?>
                <?php if (! empty($ct['final_paid'])): ?>
                  <span class="sv-ct-badge sv-ct-st-signed">Đã tất toán 100%</span>
                <?php elseif (! empty($ct['deposit_paid'])): ?>
                  <span class="sv-ct-badge sv-ct-st-sent">Đã cọc <?= $depPct ?>%</span>
                <?php endif; ?>
              </div>
              <h3 class="text-sm font-extrabold text-slate-900">
                <a href="/admin/contracts/<?= $ctId ?>/edit" class="hover:text-indigo-600"><?= $e((string) $ct['project_name']) ?></a>
              </h3>
              <p class="text-xs text-slate-600">
                Khách hàng: <strong><?= $e((string) $ct['client_name']) ?></strong>
                <?php if (! empty($ct['client_company'])): ?> · <?= $e((string) $ct['client_company']) ?><?php endif; ?>
                <?php if (! empty($ct['client_phone'])): ?> · <?= $e((string) $ct['client_phone']) ?><?php endif; ?>
              </p>
            </div>

            <div class="text-right shrink-0">
              <div class="text-base font-extrabold text-slate-900"><?= $e(Contracts::formatVnd($totalAmt)) ?></div>
              <div class="text-[11px] text-slate-500">
                Cọc <?= $depPct ?>%: <?= $e(Contracts::formatVnd($depAmt)) ?>
                <?php if ((int) ($ct['renewal_price'] ?? 0) > 0): ?>
                  · Gia hạn: <?= $e(Contracts::formatVnd((int) $ct['renewal_price'])) ?>/năm
                <?php endif; ?>
              </div>
              <div class="mt-1 text-[11px] text-slate-500">
                Tiến độ: <strong><?= $prog['done'] ?>/<?= $prog['total'] ?></strong> mục xong · Khách xem <strong><?= (int) ($ct['views_count'] ?? 0) ?></strong> lần
              </div>
            </div>
          </div>

          <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-slate-100 pt-3">
            <button
              type="button"
              data-copy-link="<?= $e($shareUrl) ?>"
              class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-bold text-white hover:bg-emerald-700 transition cursor-pointer"
            >
              Sao chép link gửi khách
            </button>
            <a href="<?= $e($shareUrl) ?>" target="_blank" class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">
              Mở trang khách xem ↗
            </a>
            <a href="/admin/contracts/<?= $ctId ?>/edit" class="rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-600">
              Sửa hợp đồng &amp; giá
            </a>
            <form method="POST" action="/admin/contracts/<?= $ctId ?>/duplicate" class="inline">
              <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
              <button type="submit" class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer">
                Nhân bản
              </button>
            </form>
            <form method="POST" action="/admin/contracts/<?= $ctId ?>/delete" onsubmit="return confirm('Xóa vĩnh viễn hợp đồng <?= $e((string) $ct['contract_code']) ?>?')" class="ms-auto">
              <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
              <button type="submit" class="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-rose-600 hover:bg-rose-50 cursor-pointer">
                Xóa
              </button>
            </form>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<script>
(function () {
  document.addEventListener('click', function (ev) {
    var btn = ev.target.closest('[data-copy-link]');
    if (!btn) return;
    var url = btn.getAttribute('data-copy-link') || '';
    if (!url) return;
    var orig = btn.textContent;
    function done() {
      btn.textContent = '✓ Đã sao chép link!';
      setTimeout(function () { btn.textContent = orig; }, 2200);
    }
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(url).then(done).catch(function () {
        window.prompt('Sao chép đường dẫn gửi khách:', url);
      });
    } else {
      window.prompt('Sao chép đường dẫn gửi khách:', url);
    }
  });
})();
</script>
