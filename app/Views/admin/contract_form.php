<?php
/** @var array<string, mixed> $contract */
/** @var bool $isEdit */
/** @var string $baseUrl */
/** @var string $csrf */

use SyncViet\Contracts;
use SyncViet\Helpers;

$e = static fn (?string $s): string => Helpers::e($s);
$ctId = (int) ($contract['id'] ?? 0);
$action = $isEdit ? "/admin/contracts/{$ctId}/update" : '/admin/contracts/store';
$shareUrl = $isEdit && ! empty($contract['access_token'])
    ? rtrim($baseUrl, '/').'/hop-dong/'.(string) $contract['access_token']
    : '';
$statuses = Contracts::statuses();
$groups = Contracts::itemGroups();
$tags = Contracts::itemTags();
$itemStatuses = Contracts::itemStatuses();
$banks = Contracts::supportedBanks();
$presets = Contracts::presetTemplates();
$defaultClauses = Contracts::defaultClauses();
$initialItems = is_array($contract['items'] ?? null) ? $contract['items'] : [];
$initialClauses = is_array($contract['clauses'] ?? null) ? $contract['clauses'] : $defaultClauses;
?>
<div class="space-y-6">
  <!-- Top Return + Live Share Link Bar -->
  <div class="flex flex-wrap items-center justify-between gap-3">
    <a href="/admin/contracts" class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50">
      ← Danh sách hợp đồng
    </a>

    <?php if ($shareUrl !== ''): ?>
      <div class="flex flex-wrap items-center gap-2">
        <span class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs text-slate-600">
          Khách đã mở xem: <strong><?= (int) ($contract['views_count'] ?? 0) ?> lần</strong>
        </span>
        <button
          type="button"
          id="copyContractShareBtn"
          data-copy-url="<?= $e($shareUrl) ?>"
          class="rounded-xl bg-emerald-600 px-4 py-2 text-xs font-bold text-white hover:bg-emerald-700 cursor-pointer"
        >
          Sao chép link gửi khách
        </button>
        <a href="<?= $e($shareUrl) ?>" target="_blank" class="rounded-xl bg-slate-900 px-4 py-2 text-xs font-bold text-white hover:bg-indigo-600">
          Mở xem &amp; in PDF ↗
        </a>
      </div>
    <?php endif; ?>
  </div>

  <?php if ($shareUrl !== ''): ?>
    <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 flex flex-wrap items-center justify-between gap-2 text-xs">
      <div class="min-w-0">
        <span class="font-bold text-emerald-900">Đường dẫn riêng tư cho khách hàng (đã chặn Google tìm thấy):</span>
        <code style="word-break:break-all;margin-left:6px" class="font-mono text-emerald-800"><?= $e($shareUrl) ?></code>
      </div>
    </div>
  <?php endif; ?>

  <!-- Client Signature Box (if already signed) -->
  <?php if ($isEdit && ! empty($contract['client_signed_at'])): ?>
    <div class="rounded-2xl border border-emerald-200 bg-white p-5 flex flex-wrap items-center justify-between gap-4">
      <div class="flex flex-wrap items-center gap-4">
        <?php if (! empty($contract['client_signature_data'])): ?>
          <img src="<?= $e((string) $contract['client_signature_data']) ?>" alt="Chữ ký khách hàng" style="height:64px;max-width:190px;object-fit:contain;border:1px solid #e2e8f0;border-radius:10px;padding:4px;background:#fff">
        <?php endif; ?>
        <div class="space-y-1 text-xs">
          <span class="sv-ct-badge sv-ct-st-signed">✓ Khách hàng đã ký xác nhận điện tử</span>
          <p class="text-slate-700">
            Người ký: <strong><?= $e((string) $contract['client_signed_name']) ?></strong>
            · Thời gian: <strong><?= $e(Helpers::formatDateTime((string) $contract['client_signed_at'])) ?></strong>
            <?php if (! empty($contract['client_signed_ip'])): ?> · IP: <code><?= $e((string) $contract['client_signed_ip']) ?></code><?php endif; ?>
          </p>
          <?php if (! empty($contract['client_signed_note'])): ?>
            <p class="text-slate-600">Ghi chú từ khách: <em><?= $e((string) $contract['client_signed_note']) ?></em></p>
          <?php endif; ?>
        </div>
      </div>

      <form method="POST" action="/admin/contracts/<?= $ctId ?>/reset-signature" onsubmit="return confirm('Xóa chữ ký cũ để khách xem lại bảng giá mới và ký xác nhận lại?')">
        <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
        <button type="submit" class="rounded-xl border border-rose-200 bg-white px-3.5 py-2 text-xs font-bold text-rose-700 hover:bg-rose-50 cursor-pointer">
          Mở khóa cho khách ký lại
        </button>
      </form>
    </div>
  <?php endif; ?>

  <form id="contractBuilderForm" method="POST" action="<?= $e($action) ?>" class="space-y-6">
    <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
    <input type="hidden" name="items_payload" id="itemsPayloadInput" value="">
    <input type="hidden" name="clauses_payload" id="clausesPayloadInput" value="">

    <!-- 1. General Info & 1-Click Preset -->
    <div class="rounded-2xl border border-slate-200 bg-white p-6 space-y-5">
      <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
          <h2 class="text-base font-extrabold text-slate-900">1. Thông tin chung hợp đồng</h2>
          <p class="text-xs text-slate-500">Tùy chỉnh tiêu đề, mã số, trạng thái hoặc nạp nhanh bộ hạng mục mẫu.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
          <select id="presetTemplateSelect" class="sv-admin-filter-select">
            <option value="">— Nạp nhanh bộ hạng mục mẫu —</option>
            <?php foreach ($presets as $pKey => $pInfo): ?>
              <option value="<?= $e($pKey) ?>"><?= $e($pInfo['label']) ?></option>
            <?php endforeach; ?>
          </select>
          <button type="button" id="applyPresetBtn" class="rounded-xl border border-indigo-200 bg-indigo-50 px-3.5 py-2 text-xs font-bold text-indigo-700 hover:bg-indigo-600 hover:text-white transition cursor-pointer">
            Áp dụng mẫu
          </button>
        </div>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Mã hợp đồng</label>
          <input type="text" name="contract_code" required value="<?= $e((string) ($contract['contract_code'] ?? '')) ?>" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm font-mono font-bold">
        </div>
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Trạng thái hợp đồng</label>
          <select name="status" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm font-semibold">
            <?php foreach ($statuses as $sKey => $sLbl): ?>
              <option value="<?= $e($sKey) ?>" <?= ((string) ($contract['status'] ?? 'sent')) === $sKey ? 'selected' : '' ?>><?= $e($sLbl) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Ngày lập hợp đồng</label>
          <input type="date" name="contract_date" value="<?= $e((string) ($contract['contract_date'] ?? date('Y-m-d'))) ?>" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Hạn hiệu lực báo giá</label>
          <input type="date" name="valid_until" value="<?= $e((string) ($contract['valid_until'] ?? '')) ?>" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
        </div>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Tiêu đề văn bản</label>
          <input type="text" name="title" value="<?= $e((string) ($contract['title'] ?? 'HỢP ĐỒNG DỊCH VỤ THIẾT KẾ & VẬN HÀNH WEBSITE')) ?>" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm font-semibold">
        </div>
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Tên dự án / Gói triển khai <span class="text-rose-600">*</span></label>
          <input type="text" id="projectNameInput" name="project_name" required value="<?= $e((string) ($contract['project_name'] ?? '')) ?>" placeholder="VD: Website Nha khoa Dentora — Gói Doanh Nghiệp" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
        </div>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Tiến độ bàn giao dự kiến</label>
          <input type="text" id="deliveryEstimateInput" name="delivery_estimate" value="<?= $e((string) ($contract['delivery_estimate'] ?? '5 – 7 ngày làm việc')) ?>" placeholder="VD: 5 – 7 ngày làm việc kể từ ngày nhận cọc" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Ghi chú nội bộ (chỉ Admin thấy)</label>
          <input type="text" name="admin_note" value="<?= $e((string) ($contract['admin_note'] ?? '')) ?>" placeholder="Ghi chú riêng về khách này..." class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
        </div>
      </div>
    </div>

    <!-- 2. Parties A & B -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
      <div class="rounded-2xl border border-slate-200 bg-white p-6 space-y-4">
        <h2 class="text-base font-extrabold text-slate-900">2. Bên A — Thông tin Khách hàng</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Họ tên khách hàng <span class="text-rose-600">*</span></label>
            <input type="text" name="client_name" required value="<?= $e((string) ($contract['client_name'] ?? '')) ?>" placeholder="Nguyễn Minh Anh" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
          </div>
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Thương hiệu / Công ty</label>
            <input type="text" name="client_company" value="<?= $e((string) ($contract['client_company'] ?? '')) ?>" placeholder="VD: Nha khoa Dentora" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
          </div>
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Số điện thoại / Zalo</label>
            <input type="text" name="client_phone" value="<?= $e((string) ($contract['client_phone'] ?? '')) ?>" placeholder="09xx xxx xxx" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
          </div>
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Thư điện tử</label>
            <input type="email" name="client_email" value="<?= $e((string) ($contract['client_email'] ?? '')) ?>" placeholder="khach@congty.vn" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
          </div>
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">CCCD / Mã số thuế (tùy chọn)</label>
            <input type="text" name="client_id_number" value="<?= $e((string) ($contract['client_id_number'] ?? '')) ?>" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
          </div>
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Địa chỉ</label>
            <input type="text" name="client_address" value="<?= $e((string) ($contract['client_address'] ?? '')) ?>" placeholder="Quận/Huyện, Tỉnh/Thành" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
          </div>
        </div>
      </div>

      <div class="rounded-2xl border border-slate-200 bg-white p-6 space-y-4">
        <div class="flex items-center justify-between gap-2">
          <h2 class="text-base font-extrabold text-slate-900">3. Bên B — Đơn vị thực hiện (SyncViet)</h2>
          <a href="/admin/settings" target="_blank" class="text-[11px] font-bold text-indigo-600 hover:underline">Sửa mặc định ↗</a>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Tên đơn vị / Thương hiệu</label>
            <input type="text" name="provider_name" required value="<?= $e((string) ($contract['provider_name'] ?? 'SyncViet')) ?>" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
          </div>
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Người đại diện</label>
            <input type="text" name="provider_rep" value="<?= $e((string) ($contract['provider_rep'] ?? '')) ?>" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
          </div>
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Số điện thoại / Zalo</label>
            <input type="text" name="provider_phone" value="<?= $e((string) ($contract['provider_phone'] ?? '')) ?>" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
          </div>
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Thư điện tử</label>
            <input type="email" name="provider_email" value="<?= $e((string) ($contract['provider_email'] ?? '')) ?>" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
          </div>
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">CCCD / MST (tùy chọn)</label>
            <input type="text" name="provider_id_number" value="<?= $e((string) ($contract['provider_id_number'] ?? '')) ?>" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
          </div>
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Địa chỉ</label>
            <input type="text" name="provider_address" value="<?= $e((string) ($contract['provider_address'] ?? '')) ?>" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
          </div>
        </div>
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Tên hiển thị tại khung chữ ký Bên B</label>
          <input type="text" name="provider_signed_name" value="<?= $e((string) ($contract['provider_signed_name'] ?? ($contract['provider_rep'] ?? 'SyncViet'))) ?>" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
        </div>
      </div>
    </div>

    <!-- 3. Dynamic Itemized Pricing & Progress Table (Phụ lục 01) -->
    <div class="rounded-2xl border border-slate-200 bg-white p-6 space-y-4">
      <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
          <h2 class="text-base font-extrabold text-slate-900">4. Phụ lục 01 — Bảng kê hạng mục, đơn giá &amp; tiến độ</h2>
          <p class="text-xs text-slate-500">Thêm/sửa/xóa dòng thoải mái. Hệ thống tự động cộng tổng tiền lên hợp đồng và tự cập nhật thanh tiến độ cho khách theo dõi.</p>
        </div>
        <button type="button" id="addContractItemBtn" class="rounded-xl bg-indigo-600 px-4 py-2 text-xs font-bold text-white hover:bg-indigo-700 cursor-pointer">
          + Thêm hạng mục
        </button>
      </div>

      <div id="contractItemsContainer" class="space-y-3"></div>

      <!-- Discount, Deposit, Renewal & Bank -->
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 pt-2">
        <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 space-y-3">
          <h3 class="text-xs font-extrabold uppercase text-slate-700">Thanh toán, Ưu đãi &amp; Gia hạn năm sau</h3>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label class="block text-[11px] font-bold text-slate-600 mb-1">Ưu đãi / Giảm giá (VNĐ)</label>
              <input type="number" min="0" step="10000" id="discountAmountInput" name="discount_amount" value="<?= (int) ($contract['discount_amount'] ?? 0) ?>" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-bold">
            </div>
            <div>
              <label class="block text-[11px] font-bold text-slate-600 mb-1">Lý do ưu đãi (tùy chọn)</label>
              <input type="text" name="discount_note" value="<?= $e((string) ($contract['discount_note'] ?? '')) ?>" placeholder="VD: Ưu đãi khách hàng ký trong tuần" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs">
            </div>
            <div>
              <label class="block text-[11px] font-bold text-slate-600 mb-1">Tỷ lệ Đợt 1 đặt cọc (%)</label>
              <input type="number" min="0" max="100" id="depositPercentInput" name="deposit_percent" value="<?= (int) ($contract['deposit_percent'] ?? 50) ?>" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-bold">
            </div>
            <div>
              <label class="block text-[11px] font-bold text-slate-600 mb-1">Phí gia hạn năm thứ 2 (VNĐ / năm)</label>
              <input type="number" min="0" step="50000" id="renewalPriceInput" name="renewal_price" value="<?= (int) ($contract['renewal_price'] ?? 0) ?>" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-bold text-indigo-700">
            </div>
          </div>
          <div>
            <label class="block text-[11px] font-bold text-slate-600 mb-1">Ghi chú gói gia hạn năm sau</label>
            <input type="text" id="renewalNoteInput" name="renewal_note" value="<?= $e((string) ($contract['renewal_note'] ?? '')) ?>" placeholder="VD: Bao gồm Hosting, SSL, sao lưu & bảo trì kỹ thuật 12 tháng" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs">
          </div>
          <div class="flex flex-wrap items-center gap-4 pt-1">
            <label class="inline-flex items-center gap-2 text-xs font-bold text-emerald-700 cursor-pointer">
              <input type="checkbox" name="deposit_paid" value="1" <?= ! empty($contract['deposit_paid']) ? 'checked' : '' ?>>
              <span>Đã nhận tiền Đợt 1 (Đặt cọc)</span>
            </label>
            <label class="inline-flex items-center gap-2 text-xs font-bold text-indigo-700 cursor-pointer">
              <input type="checkbox" name="final_paid" value="1" <?= ! empty($contract['final_paid']) ? 'checked' : '' ?>>
              <span>Đã nhận tiền Đợt 2 (Tất toán)</span>
            </label>
          </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 space-y-3">
          <h3 class="text-xs font-extrabold uppercase text-slate-700">Thông tin chuyển khoản &amp; Mã VietQR tự động</h3>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label class="block text-[11px] font-bold text-slate-600 mb-1">Ngân hàng (VietQR)</label>
              <select name="bank_bin" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs">
                <?php $curBank = (string) ($contract['bank_bin'] ?? ''); ?>
                <?php foreach ($banks as $bCode => $bLabel): ?>
                  <option value="<?= $e($bCode) ?>" <?= $curBank === $bCode ? 'selected' : '' ?>><?= $e($bLabel) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div>
              <label class="block text-[11px] font-bold text-slate-600 mb-1">Tên ngân hàng hiển thị</label>
              <input type="text" name="bank_name" value="<?= $e((string) ($contract['bank_name'] ?? '')) ?>" placeholder="Tự lấy theo mục bên trái" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs">
            </div>
            <div>
              <label class="block text-[11px] font-bold text-slate-600 mb-1">Số tài khoản</label>
              <input type="text" name="bank_account" value="<?= $e((string) ($contract['bank_account'] ?? '')) ?>" placeholder="VD: 09123456789" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-mono">
            </div>
            <div>
              <label class="block text-[11px] font-bold text-slate-600 mb-1">Chủ tài khoản</label>
              <input type="text" name="bank_holder" value="<?= $e((string) ($contract['bank_holder'] ?? '')) ?>" placeholder="TRAN THANH TUAN" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs">
            </div>
          </div>
          <p class="text-[11px] text-slate-500">Khi điền Ngân hàng + Số tài khoản, trang hợp đồng của khách sẽ tự sinh <strong>mã VietQR chuẩn đúng số tiền Đợt 1 &amp; Đợt 2</strong> kèm nội dung chuyển khoản.</p>
        </div>
      </div>

      <!-- Live Summary Bar -->
      <div class="sv-ct-total-bar">
        <div class="sv-ct-total-grid">
          <div class="sv-ct-total-cell">
            <small>Tạm tính hạng mục</small>
            <b id="liveSubtotalText">0đ</b>
          </div>
          <div class="sv-ct-total-cell is-main">
            <small>TỔNG GIÁ TRỊ HỢP ĐỒNG</small>
            <b id="liveTotalText">0đ</b>
          </div>
          <div class="sv-ct-total-cell">
            <small id="liveDepositLabel">Đợt 1 — Đặt cọc (50%)</small>
            <b id="liveDepositText">0đ</b>
          </div>
          <div class="sv-ct-total-cell">
            <small id="liveFinalLabel">Đợt 2 — Nghiệm thu (50%)</small>
            <b id="liveFinalText">0đ</b>
          </div>
        </div>
      </div>
    </div>

    <!-- 4. Flexible Contract Clauses Editor -->
    <div class="rounded-2xl border border-slate-200 bg-white p-6 space-y-4">
      <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
          <h2 class="text-base font-extrabold text-slate-900">5. Các điều khoản hợp đồng (chỉnh sửa linh hoạt từng điều)</h2>
          <p class="text-xs text-slate-500">Bạn có thể sửa nội dung bất kỳ điều nào, thêm điều khoản riêng cho từng khách hoặc xóa bớt tùy nhu cầu.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
          <button type="button" id="resetClausesBtn" class="rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50 cursor-pointer">
            Nạp 6 điều khoản chuẩn
          </button>
          <button type="button" id="addClauseBtn" class="rounded-xl bg-slate-900 px-3.5 py-2 text-xs font-bold text-white hover:bg-indigo-600 cursor-pointer">
            + Thêm điều khoản
          </button>
        </div>
      </div>

      <div id="contractClausesContainer" class="space-y-3"></div>
    </div>

    <!-- Submit Bar -->
    <div style="justify-content:flex-end" class="flex flex-wrap items-center gap-3">
      <a href="/admin/contracts" class="rounded-xl border border-slate-300 bg-white px-5 py-3 text-xs font-bold text-slate-700 hover:bg-slate-50">
        Quay lại
      </a>
      <button type="submit" class="rounded-xl bg-indigo-600 px-6 py-3 text-sm font-bold text-white hover:bg-indigo-700 cursor-pointer shadow-xs">
        <?= $isEdit ? 'Lưu thay đổi hợp đồng' : 'Tạo hợp đồng & lấy link gửi khách' ?>
      </button>
    </div>
  </form>
</div>

<script>
(function () {
  var GROUPS = <?= json_encode($groups, JSON_UNESCAPED_UNICODE) ?>;
  var TAGS = <?= json_encode($tags, JSON_UNESCAPED_UNICODE) ?>;
  var ITEM_STATUSES = <?= json_encode($itemStatuses, JSON_UNESCAPED_UNICODE) ?>;
  var PRESETS = <?= json_encode($presets, JSON_UNESCAPED_UNICODE) ?>;
  var DEFAULT_CLAUSES = <?= json_encode($defaultClauses, JSON_UNESCAPED_UNICODE) ?>;

  var items = <?= json_encode(array_values($initialItems), JSON_UNESCAPED_UNICODE) ?>;
  var clauses = <?= json_encode(array_values($initialClauses), JSON_UNESCAPED_UNICODE) ?>;

  var itemsWrap = document.getElementById('contractItemsContainer');
  var clausesWrap = document.getElementById('contractClausesContainer');
  var discountInput = document.getElementById('discountAmountInput');
  var depositPctInput = document.getElementById('depositPercentInput');

  function fmtVnd(n) {
    return Math.max(0, Math.round(n || 0)).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.') + 'đ';
  }
  function escHtml(s) {
    return String(s == null ? '' : s)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  function buildOptions(map, selected) {
    return Object.keys(map).map(function (k) {
      return '<option value="' + escHtml(k) + '"' + (k === selected ? ' selected' : '') + '>' + escHtml(map[k]) + '</option>';
    }).join('');
  }

  function recalcTotals() {
    var subtotal = 0;
    items.forEach(function (it) {
      var q = Math.max(1, parseInt(it.qty, 10) || 1);
      var p = it.tag === 'free' ? 0 : Math.max(0, parseInt(it.unit_price, 10) || 0);
      subtotal += q * p;
    });
    var discount = Math.max(0, Math.min(subtotal, parseInt(discountInput.value, 10) || 0));
    var total = Math.max(0, subtotal - discount);
    var pct = Math.max(0, Math.min(100, parseInt(depositPctInput.value, 10) || 0));
    var deposit = Math.round(total * pct / 100);
    var remain = Math.max(0, total - deposit);

    document.getElementById('liveSubtotalText').textContent = fmtVnd(subtotal);
    document.getElementById('liveTotalText').textContent = fmtVnd(total);
    document.getElementById('liveDepositLabel').textContent = 'Đợt 1 — Đặt cọc (' + pct + '%)';
    document.getElementById('liveDepositText').textContent = fmtVnd(deposit);
    document.getElementById('liveFinalLabel').textContent = 'Đợt 2 — Nghiệm thu (' + (100 - pct) + '%)';
    document.getElementById('liveFinalText').textContent = fmtVnd(remain);
  }

  function renderItems() {
    itemsWrap.innerHTML = '';
    if (!items.length) {
      itemsWrap.innerHTML = '<div class="rounded-xl border border-dashed border-slate-300 p-4 text-center text-xs text-slate-500">Chưa có hạng mục nào. Bấm "+ Thêm hạng mục" hoặc chọn mẫu ở mục 1.</div>';
      recalcTotals();
      return;
    }
    items.forEach(function (it, idx) {
      var row = document.createElement('div');
      row.className = 'sv-ct-item-row';
      row.innerHTML =
        '<div class="sv-ct-item-top">' +
          '<input type="text" data-field="name" value="' + escHtml(it.name) + '" placeholder="Tên hạng mục (VD: Thiết kế giao diện chính) *" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-bold text-slate-900">' +
          '<input type="text" data-field="description" value="' + escHtml(it.description) + '" placeholder="Mô tả chi tiết phạm vi hạng mục..." class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs text-slate-700">' +
          '<select data-field="tag" class="w-full rounded-xl border border-slate-300 bg-white px-2.5 py-2 text-xs font-semibold">' + buildOptions(TAGS, it.tag || 'in_package') + '</select>' +
          '<select data-field="status" class="w-full rounded-xl border border-slate-300 bg-white px-2.5 py-2 text-xs font-semibold">' + buildOptions(ITEM_STATUSES, it.status || 'pending') + '</select>' +
        '</div>' +
        '<div class="sv-ct-item-bot">' +
          '<select data-field="group" class="w-full rounded-xl border border-slate-200 bg-white px-2.5 py-1.5 text-xs text-slate-700">' + buildOptions(GROUPS, it.group || 'core') + '</select>' +
          '<input type="text" data-field="period" value="' + escHtml(it.period || '1 năm') + '" placeholder="Thời hạn" class="w-full rounded-xl border border-slate-200 bg-white px-2.5 py-1.5 text-xs">' +
          '<input type="number" min="1" max="999" data-field="qty" value="' + (parseInt(it.qty, 10) || 1) + '" title="Số lượng" class="w-full rounded-xl border border-slate-200 bg-white px-2.5 py-1.5 text-xs text-center font-bold">' +
          '<input type="number" min="0" step="10000" data-field="unit_price" value="' + (parseInt(it.unit_price, 10) || 0) + '" placeholder="Đơn giá VNĐ" class="w-full rounded-xl border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-mono font-bold text-indigo-700">' +
          '<div class="flex items-center px-2 text-xs font-extrabold text-slate-800" data-row-total></div>' +
          '<div style="justify-content:flex-end" class="flex items-center gap-1">' +
            '<button type="button" data-act="up" title="Lên trên" class="sv-ct-mini-btn">↑</button>' +
            '<button type="button" data-act="down" title="Xuống dưới" class="sv-ct-mini-btn">↓</button>' +
            '<button type="button" data-act="remove" title="Xóa dòng" class="sv-ct-mini-btn is-del">✕</button>' +
          '</div>' +
        '</div>';

      function updateRowTotal() {
        var lineAmt = (it.tag === 'free') ? 0 : (Math.max(1, parseInt(it.qty, 10) || 1) * Math.max(0, parseInt(it.unit_price, 10) || 0));
        var totEl = row.querySelector('[data-row-total]');
        if (totEl) totEl.textContent = it.tag === 'free' ? 'Miễn phí' : fmtVnd(lineAmt);
      }
      updateRowTotal();

      row.querySelectorAll('[data-field]').forEach(function (el) {
        var evName = el.tagName === 'SELECT' ? 'change' : 'input';
        el.addEventListener(evName, function () {
          var f = el.getAttribute('data-field');
          if (f === 'qty' || f === 'unit_price') {
            it[f] = parseInt(el.value, 10) || 0;
          } else {
            it[f] = el.value;
          }
          if (f === 'tag' && el.value === 'free') {
            it.unit_price = 0;
            var pInp = row.querySelector('[data-field="unit_price"]');
            if (pInp) pInp.value = 0;
          }
          updateRowTotal();
          recalcTotals();
        });
      });

      row.querySelector('[data-act="up"]').addEventListener('click', function () {
        if (idx > 0) { var tmp = items[idx - 1]; items[idx - 1] = items[idx]; items[idx] = tmp; renderItems(); }
      });
      row.querySelector('[data-act="down"]').addEventListener('click', function () {
        if (idx < items.length - 1) { var tmp = items[idx + 1]; items[idx + 1] = items[idx]; items[idx] = tmp; renderItems(); }
      });
      row.querySelector('[data-act="remove"]').addEventListener('click', function () {
        items.splice(idx, 1);
        renderItems();
      });

      itemsWrap.appendChild(row);
    });
    recalcTotals();
  }

  function renderClauses() {
    clausesWrap.innerHTML = '';
    clauses.forEach(function (cl, idx) {
      var box = document.createElement('div');
      box.className = 'sv-ct-clause-row';
      box.innerHTML =
        '<div class="flex flex-wrap items-center gap-2">' +
          '<input type="text" data-cfield="title" value="' + escHtml(cl.title) + '" placeholder="Tiêu đề điều khoản (VD: Điều 1. Phạm vi công việc)" class="flex-1 rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-extrabold text-slate-900">' +
          '<div class="flex items-center gap-1">' +
            '<button type="button" data-cact="up" class="sv-ct-mini-btn">↑</button>' +
            '<button type="button" data-cact="down" class="sv-ct-mini-btn">↓</button>' +
            '<button type="button" data-cact="remove" class="sv-ct-mini-btn is-del">Xóa</button>' +
          '</div>' +
        '</div>' +
        '<textarea rows="3" data-cfield="body" placeholder="Nội dung chi tiết điều khoản..." class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs leading-relaxed text-slate-700">' + escHtml(cl.body) + '</textarea>';

      box.querySelectorAll('[data-cfield]').forEach(function (el) {
        el.addEventListener('input', function () {
          cl[el.getAttribute('data-cfield')] = el.value;
        });
      });
      box.querySelector('[data-cact="up"]').addEventListener('click', function () {
        if (idx > 0) { var t = clauses[idx - 1]; clauses[idx - 1] = clauses[idx]; clauses[idx] = t; renderClauses(); }
      });
      box.querySelector('[data-cact="down"]').addEventListener('click', function () {
        if (idx < clauses.length - 1) { var t = clauses[idx + 1]; clauses[idx + 1] = clauses[idx]; clauses[idx] = t; renderClauses(); }
      });
      box.querySelector('[data-cact="remove"]').addEventListener('click', function () {
        if (clauses.length <= 1) return;
        clauses.splice(idx, 1);
        renderClauses();
      });

      clausesWrap.appendChild(box);
    });
  }

  document.getElementById('addContractItemBtn').addEventListener('click', function () {
    items.push({ group: 'core', name: '', description: '', tag: 'paid', period: '1 năm', qty: 1, unit_price: 0, status: 'pending' });
    renderItems();
  });

  document.getElementById('addClauseBtn').addEventListener('click', function () {
    clauses.push({ title: 'Điều ' + (clauses.length + 1) + '. Điều khoản bổ sung', body: '' });
    renderClauses();
  });

  document.getElementById('resetClausesBtn').addEventListener('click', function () {
    if (!confirm('Thay danh sách điều khoản hiện tại bằng 6 điều khoản chuẩn của SyncViet?')) return;
    clauses = JSON.parse(JSON.stringify(DEFAULT_CLAUSES));
    renderClauses();
  });

  document.getElementById('applyPresetBtn').addEventListener('click', function () {
    var key = document.getElementById('presetTemplateSelect').value;
    if (!key || !PRESETS[key]) return;
    if (items.length && !confirm('Nạp mẫu "' + PRESETS[key].label + '" sẽ thay thế danh sách hạng mục hiện tại. Tiếp tục?')) return;
    var p = PRESETS[key];
    items = JSON.parse(JSON.stringify(p.items));
    var pn = document.getElementById('projectNameInput');
    var de = document.getElementById('deliveryEstimateInput');
    var rp = document.getElementById('renewalPriceInput');
    var rn = document.getElementById('renewalNoteInput');
    if (pn && !pn.value.trim()) pn.value = p.project_name;
    if (de) de.value = p.delivery;
    if (rp) rp.value = p.renewal_price;
    if (rn) rn.value = p.renewal_note;
    renderItems();
  });

  discountInput.addEventListener('input', recalcTotals);
  depositPctInput.addEventListener('input', recalcTotals);

  document.getElementById('contractBuilderForm').addEventListener('submit', function () {
    document.getElementById('itemsPayloadInput').value = JSON.stringify(items);
    document.getElementById('clausesPayloadInput').value = JSON.stringify(clauses);
  });

  var copyBtn = document.getElementById('copyContractShareBtn');
  if (copyBtn) {
    copyBtn.addEventListener('click', function () {
      var url = copyBtn.getAttribute('data-copy-url') || '';
      var orig = copyBtn.textContent;
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(url).then(function () {
          copyBtn.textContent = '✓ Đã sao chép link!';
          setTimeout(function () { copyBtn.textContent = orig; }, 2200);
        });
      } else {
        window.prompt('Sao chép link gửi khách:', url);
      }
    });
  }

  renderItems();
  renderClauses();
})();
</script>
