<?php
/** @var array<string, string> $settings */
/** @var string $csrf */

use SyncViet\Helpers;

$e = static fn (?string $s): string => Helpers::e($s);
?>
<div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
  <form method="POST" action="/admin/settings/save" class="lg:col-span-8 rounded-2xl border border-slate-200 bg-white p-6 space-y-6">
    <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">

    <div>
      <h2 class="text-base font-extrabold text-slate-900">1. Thông tin Thương hiệu &amp; Mở đầu Trang chủ</h2>
      <div class="mt-4 space-y-4">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Tên thương hiệu</label>
            <input type="text" name="site_name" value="<?= $e($settings['site_name'] ?? 'SyncViet') ?>" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
          </div>
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Khẩu hiệu ngắn</label>
            <input type="text" name="site_tagline" value="<?= $e($settings['site_tagline'] ?? '') ?>" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
          </div>
        </div>
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Tiêu đề chính Trang chủ</label>
          <input type="text" name="hero_title" value="<?= $e($settings['hero_title'] ?? '') ?>" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Mô tả mở đầu Trang chủ</label>
          <textarea name="hero_subtitle" rows="2" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"><?= $e($settings['hero_subtitle'] ?? '') ?></textarea>
        </div>
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Mô tả tìm kiếm trang chủ</label>
          <textarea name="site_description" rows="2" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"><?= $e($settings['site_description'] ?? '') ?></textarea>
        </div>
      </div>
    </div>

    <hr class="border-slate-100">

    <div>
      <h2 class="text-base font-extrabold text-slate-900">2. Thông tin Liên hệ (hiển thị đầu trang, chân trang &amp; nút nổi)</h2>
      <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Số điện thoại</label>
          <input type="text" name="hotline" value="<?= $e($settings['hotline'] ?? '') ?>" placeholder="0569 012 134" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Số Zalo</label>
          <input type="text" name="zalo" value="<?= $e($settings['zalo'] ?? '') ?>" placeholder="0569012134" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Tài khoản Telegram (không cần @)</label>
          <input type="text" name="telegram" value="<?= $e($settings['telegram'] ?? '') ?>" placeholder="sptranvn" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Thư điện tử liên hệ</label>
          <input type="email" name="email" value="<?= $e($settings['email'] ?? '') ?>" placeholder="contact@syncviet.com" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Địa chỉ</label>
          <input type="text" name="address" value="<?= $e($settings['address'] ?? '') ?>" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Giờ làm việc</label>
          <input type="text" name="working_hours" value="<?= $e($settings['working_hours'] ?? '') ?>" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
        </div>
      </div>
    </div>

    <hr class="border-slate-100">

    <div>
      <h2 class="text-base font-extrabold text-slate-900">3. Kết nối Telegram (Báo đơn mới) &amp; Đo lường Google</h2>
      <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Mã kết nối máy chủ Telegram</label>
          <input type="text" name="telegram_bot_token" value="<?= $e($settings['telegram_bot_token'] ?? '') ?>" placeholder="123456:ABC-DEF..." class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Mã nhận tin Telegram</label>
          <input type="text" name="telegram_chat_id" value="<?= $e($settings['telegram_chat_id'] ?? '') ?>" placeholder="VD: 6123456789" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Mã đo lường Google Analytics 4</label>
          <input type="text" name="ga4_measurement_id" value="<?= $e($settings['ga4_measurement_id'] ?? '') ?>" placeholder="G-XXXXXXXXXX" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Mã xác minh tìm kiếm Google</label>
          <input type="text" name="gsc_verification_meta" value="<?= $e($settings['gsc_verification_meta'] ?? '') ?>" placeholder="Mã xác minh trang web trên Google" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
        </div>
      </div>
    </div>

    <hr class="border-slate-100">

    <div>
      <h2 class="text-base font-extrabold text-slate-900">4. Thông tin mặc định Hợp đồng (Bên B) &amp; Thanh toán VietQR</h2>
      <p class="mt-1 text-xs text-slate-500">Điền 1 lần tại đây — mỗi khi tạo hợp đồng mới ở mục <strong>Hợp đồng &amp; Báo giá</strong>, hệ thống tự điền sẵn (và vẫn cho phép sửa riêng từng hợp đồng).</p>
      <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Tên đơn vị / Thương hiệu (Bên B)</label>
          <input type="text" name="contract_provider_name" value="<?= $e($settings['contract_provider_name'] ?? ($settings['site_name'] ?? 'SyncViet')) ?>" placeholder="VD: SyncViet Web Studio" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Người đại diện ký (Bên B)</label>
          <input type="text" name="contract_provider_rep" value="<?= $e($settings['contract_provider_rep'] ?? '') ?>" placeholder="VD: Trần Thanh Tuấn" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">CCCD / Mã số thuế (tùy chọn)</label>
          <input type="text" name="contract_provider_id" value="<?= $e($settings['contract_provider_id'] ?? '') ?>" placeholder="Số CCCD hoặc MST hộ kinh doanh" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Ngân hàng tạo mã VietQR</label>
          <?php $banks = \SyncViet\Contracts::supportedBanks(); $curBank = $settings['contract_bank_bin'] ?? ''; ?>
          <select name="contract_bank_bin" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
            <?php foreach ($banks as $bCode => $bLabel): ?>
              <option value="<?= $e($bCode) ?>" <?= $curBank === $bCode ? 'selected' : '' ?>><?= $e($bLabel) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Số tài khoản nhận thanh toán</label>
          <input type="text" name="contract_bank_account" value="<?= $e($settings['contract_bank_account'] ?? '') ?>" placeholder="VD: 09123456789" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Chủ tài khoản (IN HOA không dấu)</label>
          <input type="text" name="contract_bank_holder" value="<?= $e($settings['contract_bank_holder'] ?? '') ?>" placeholder="VD: TRAN THANH TUAN" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
        </div>
      </div>
    </div>

    <button type="submit" class="rounded-xl bg-indigo-600 px-6 py-3 text-sm font-bold text-white hover:bg-indigo-700 cursor-pointer">
      Lưu toàn bộ cài đặt
    </button>
  </form>

  <!-- Right Column: Test Telegram + Change Password -->
  <div class="lg:col-span-4 space-y-5">
    <div class="rounded-2xl border border-slate-200 bg-white p-5 space-y-3">
      <h3 class="text-sm font-extrabold text-slate-900">Kiểm tra thông báo Telegram</h3>
      <p class="text-xs text-slate-600 leading-relaxed">Sau khi nhập mã kết nối &amp; mã nhận tin ở cột trái rồi bấm <strong>Lưu</strong>, nhấn nút dưới để kiểm tra tin nhắn báo đơn mới gửi về Telegram của bạn.</p>
      <form method="POST" action="/admin/settings/test-telegram">
        <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
        <button type="submit" class="w-full rounded-xl bg-sky-600 px-4 py-2.5 text-xs font-bold text-white hover:bg-sky-700 cursor-pointer">
          Gửi tin nhắn kiểm tra Telegram
        </button>
      </form>
    </div>

    <form method="POST" action="/admin/settings/password" class="rounded-2xl border border-slate-200 bg-white p-5 space-y-3.5">
      <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
      <h3 class="text-sm font-extrabold text-slate-900">Đổi mật khẩu quản trị</h3>
      <div>
        <label class="block text-xs font-bold text-slate-700 mb-1">Mật khẩu hiện tại</label>
        <input type="password" name="current_password" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
      </div>
      <div>
        <label class="block text-xs font-bold text-slate-700 mb-1">Mật khẩu mới (≥ 8 ký tự)</label>
        <input type="password" name="new_password" required minlength="8" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
      </div>
      <div>
        <label class="block text-xs font-bold text-slate-700 mb-1">Nhập lại mật khẩu mới</label>
        <input type="password" name="confirm_password" required minlength="8" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
      </div>
      <button type="submit" class="w-full rounded-xl bg-slate-900 px-4 py-2.5 text-xs font-bold text-white hover:bg-indigo-600 cursor-pointer">
        Cập nhật mật khẩu
      </button>
    </form>
  </div>
</div>
