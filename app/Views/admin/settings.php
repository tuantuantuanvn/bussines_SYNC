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

  <!-- Right Column: 2FA Security + Test Telegram + Change Password -->
  <div class="lg:col-span-4 space-y-5">
    <!-- 2FA Authenticator Card -->
    <?php
      $twoFaState = isset($twoFa) && is_array($twoFa) ? $twoFa : ['enabled' => false, 'recovery_count' => 0];
      $is2faOn = ! empty($twoFaState['enabled']);
      $pSecret = (string) ($pendingSecret ?? '');
      $pSecretFmt = (string) ($pendingSecretFormatted ?? '');
      $pUri = (string) ($pendingOtpAuthUri ?? '');
      $freshCodes = isset($freshRecoveryCodes) && is_array($freshRecoveryCodes) ? $freshRecoveryCodes : [];
    ?>
    <div id="bao-mat-2fa" class="rounded-2xl border <?= $is2faOn ? 'border-emerald-200 bg-white' : 'border-amber-200 bg-white' ?> p-5 space-y-3.5">
      <div class="flex items-center justify-between gap-2">
        <h3 class="text-sm font-extrabold text-slate-900">Bảo mật 2 lớp (2FA)</h3>
        <?php if ($is2faOn): ?>
          <span class="rounded-full bg-emerald-50 border border-emerald-200 px-2.5 py-0.5 text-[11px] font-bold text-emerald-700">Đang bật ✓</span>
        <?php else: ?>
          <span class="rounded-full bg-amber-50 border border-amber-200 px-2.5 py-0.5 text-[11px] font-bold text-amber-900">Chưa bật</span>
        <?php endif; ?>
      </div>

      <?php if ($freshCodes !== []): ?>
        <div class="rounded-xl border border-amber-200 bg-amber-50 p-3.5 space-y-2">
          <p class="text-xs font-extrabold text-amber-900">Lưu ngay 8 mã khôi phục dự phòng (chỉ hiện 1 lần duy nhất!):</p>
          <div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:6px">
            <?php foreach ($freshCodes as $rc): ?>
              <code class="rounded-lg border border-amber-200 bg-white px-2 py-1 text-center font-mono text-xs font-bold text-slate-900"><?= $e((string) $rc) ?></code>
            <?php endforeach; ?>
          </div>
          <button
            type="button"
            onclick="navigator.clipboard && navigator.clipboard.writeText(<?= $e(json_encode(implode("\n", $freshCodes))) ?>); this.textContent='✓ Đã sao chép 8 mã!';"
            class="w-full rounded-lg bg-slate-900 px-3 py-1.5 text-[11px] font-bold text-white cursor-pointer"
          >
            Sao chép toàn bộ 8 mã dự phòng
          </button>
        </div>
      <?php endif; ?>

      <?php if ($pSecret !== '' && ! $is2faOn): ?>
        <p class="text-xs text-slate-600 leading-relaxed">
          <strong>Bước 1:</strong> Mở ứng dụng <strong>Google Authenticator</strong> (hoặc 2FAS / Authy) trên điện thoại và quét mã QR bên dưới (tạo nội bộ trên trình duyệt, tuyệt đối bảo mật):
        </p>
        <div id="sv2faQrBox" data-otp-uri="<?= $e($pUri) ?>" style="display:flex;justify-content:center;padding:12px;background:#fff;border:1px solid #e2e8f0;border-radius:14px"></div>
        <div class="rounded-xl bg-slate-50 border border-slate-200 p-3 text-center">
          <span class="block text-[11px] text-slate-500">Hoặc nhập tay khóa bí mật:</span>
          <code class="font-mono text-xs font-bold text-slate-900"><?= $e($pSecretFmt) ?></code>
        </div>

        <form method="POST" action="/admin/settings/2fa/confirm" class="space-y-3 pt-1">
          <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Bước 2: Nhập mật khẩu quản trị hiện tại</label>
            <input type="password" name="current_password" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
          </div>
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Bước 3: Nhập 6 số từ ứng dụng Authenticator</label>
            <input type="text" name="totp_code" required inputmode="numeric" maxlength="8" placeholder="123456" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm font-mono font-bold text-center">
          </div>
          <div class="flex gap-2">
            <button type="submit" class="flex-1 rounded-xl bg-emerald-600 px-3 py-2.5 text-xs font-bold text-white hover:bg-emerald-700 cursor-pointer">
              Xác nhận kích hoạt 2FA
            </button>
          </div>
        </form>
        <form method="POST" action="/admin/settings/2fa/cancel">
          <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
          <button type="submit" class="w-full rounded-xl border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-50 cursor-pointer">
            Hủy thiết lập
          </button>
        </form>
      <?php elseif ($is2faOn): ?>
        <p class="text-xs text-slate-600 leading-relaxed">
          Tài khoản quản trị đang được bảo vệ bằng <strong>mã 6 số 2FA</strong> mỗi lần đăng nhập.
          Mã khôi phục dự phòng còn lại: <strong><?= (int) ($twoFaState['recovery_count'] ?? 0) ?> / 8</strong>.
        </p>

        <details class="rounded-xl border border-slate-200 bg-slate-50 p-3 text-xs">
          <summary class="font-bold text-slate-700 cursor-pointer">Tạo lại 8 mã khôi phục mới</summary>
          <form method="POST" action="/admin/settings/2fa/regenerate" class="mt-3 space-y-2">
            <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
            <input type="password" name="current_password" required placeholder="Nhập mật khẩu hiện tại *" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs">
            <button type="submit" class="w-full rounded-lg bg-slate-900 px-3 py-2 text-xs font-bold text-white cursor-pointer">Tạo bộ 8 mã mới</button>
          </form>
        </details>

        <details class="rounded-xl border border-red-200 bg-red-50 p-3 text-xs">
          <summary class="font-bold text-red-700 cursor-pointer">Tắt bảo mật 2FA</summary>
          <form method="POST" action="/admin/settings/2fa/disable" onsubmit="return confirm('Tắt 2FA sẽ giảm bảo mật tài khoản quản trị. Bạn chắc chắn muốn tắt?')" class="mt-3 space-y-2">
            <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
            <input type="password" name="current_password" required placeholder="Mật khẩu hiện tại *" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs">
            <input type="text" name="totp_code" required placeholder="Mã 6 số 2FA hoặc mã khôi phục *" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-mono">
            <button type="submit" class="w-full rounded-lg border border-red-200 bg-white px-3 py-2 text-xs font-bold text-red-700 cursor-pointer">Xác nhận tắt 2FA</button>
          </form>
        </details>
      <?php else: ?>
        <p class="text-xs text-slate-600 leading-relaxed">
          Khuyến nghị bật <strong>Google Authenticator (2FA)</strong>: kể cả lộ mật khẩu, người lạ vẫn không thể vào trang quản trị nếu không có mã 6 số trên điện thoại của bạn.
        </p>
        <form method="POST" action="/admin/settings/2fa/start">
          <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
          <button type="submit" class="w-full rounded-xl bg-emerald-600 px-4 py-2.5 text-xs font-bold text-white hover:bg-emerald-700 cursor-pointer">
            Thiết lập bảo mật 2FA ngay
          </button>
        </form>
      <?php endif; ?>
    </div>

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
<?php if (! empty($pendingOtpAuthUri)): ?>
<script src="/assets/qrcode.min.js?v=1"></script>
<script>
(function () {
  var box = document.getElementById('sv2faQrBox');
  if (!box || typeof qrcode !== 'function') return;
  var uri = box.getAttribute('data-otp-uri') || '';
  if (!uri) return;
  try {
    var qr = qrcode(0, 'M');
    qr.addData(uri);
    qr.make();
    box.innerHTML = qr.createSvgTag(4, 2);
    var svg = box.querySelector('svg');
    if (svg) { svg.style.width = '184px'; svg.style.height = '184px'; }
  } catch (_) {}
})();
</script>
<?php endif; ?>
