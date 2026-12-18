<?php
/** @var array<string, string> $settings */
/** @var string $csrf */
/** @var string $preselectedDemo */
/** @var string $preselectedPackage */

use SyncViet\Helpers;
use SyncViet\Seo;

$e = static fn (?string $s): string => Helpers::e($s);
$siteName = $settings['site_name'] ?? 'SyncViet';
$hotline = trim($settings['hotline'] ?? '');
$hotlineDigits = preg_replace('/[^\d+]/', '', $hotline) ?? '';
$hotlineObf = Helpers::obfuscateContact($hotlineDigits);
$zalo = preg_replace('/[^\d]/', '', $settings['zalo'] ?? '') ?? '';
$zaloObf = Helpers::obfuscateContact($zalo);
$telegram = ltrim(trim($settings['telegram'] ?? ''), '@');
$email = trim($settings['email'] ?? '');
$address = trim($settings['address'] ?? 'TP. Hồ Chí Minh, Việt Nam');
$hours = trim($settings['working_hours'] ?? '08:00 – 22:00 (Thứ 2 – Chủ Nhật)');
?>
<div class="crumbs">
  <div class="wrap">
    <a href="/">Trang chủ</a><span>/</span>
    <span>Liên hệ</span>
  </div>
</div>

<section class="page-head">
  <div class="wrap">
    <span class="eyebrow">Liên hệ trực tiếp</span>
    <h1 class="h1">Kết nối 1–1 với đội ngũ kỹ sư <em><?= $e($siteName) ?></em>.</h1>
    <p class="lead">Gửi yêu cầu thiết kế trang web mới, chọn mẫu giao diện hoặc gửi đường dẫn trang web hiện tại cần sửa lỗi — chúng tôi phản hồi trong vòng 15 phút trong giờ làm việc.</p>
  </div>
</section>

<section class="sec" style="padding-top:clamp(32px,4vw,52px)">
  <div class="wrap">
    <div class="contact">
      <div>
        <ul class="ctl" style="margin-top:0">
          <?php if ($hotlineObf !== ''): ?>
            <li><span class="ch-lbl"><?= Helpers::brandIcon('phone', 20) ?><span>Điện thoại tư vấn</span></span><button type="button" data-sv-tel="<?= $e($hotlineObf) ?>" style="font-weight:600;color:var(--accent)"><span class="tel-lbl">Bấm để hiện số &amp; gọi</span></button></li>
          <?php endif; ?>
          <?php if ($zaloObf !== ''): ?>
            <li><span class="ch-lbl"><?= Helpers::brandIcon('zalo', 20) ?><span>Zalo kỹ thuật 1–1</span></span><button type="button" data-sv-zalo="<?= $e($zaloObf) ?>" style="font-weight:600;color:#0068FF">Nhắn Zalo trực tiếp ↗</button></li>
          <?php endif; ?>
          <?php if ($telegram !== ''): ?>
            <li><span class="ch-lbl"><?= Helpers::brandIcon('telegram', 20) ?><span>Telegram</span></span><a href="https://t.me/<?= $e($telegram) ?>" target="_blank" rel="noopener noreferrer">@<?= $e($telegram) ?> ↗</a></li>
          <?php endif; ?>
          <?php if ($email !== ''): ?>
            <li><span class="ch-lbl"><?= Helpers::brandIcon('email', 20) ?><span>Thư điện tử</span></span><a href="mailto:<?= $e($email) ?>"><?= $e($email) ?></a></li>
          <?php endif; ?>
          <li><span class="ch-lbl"><span>Địa chỉ</span></span><span style="font-weight:600;color:var(--ink)"><?= $e($address) ?></span></li>
          <li><span class="ch-lbl"><span>Giờ hỗ trợ</span></span><span style="font-weight:600;color:var(--ink)"><?= $e($hours) ?></span></li>
        </ul>

        <div class="social-proof" style="margin-top:24px">
          <p class="social-proof-label">Kênh truyền thông chính thức</p>
          <div class="social-proof-grid">
            <a href="<?= $e(Seo::OFFICIAL_TIKTOK_URL) ?>" target="_blank" rel="noopener noreferrer" class="social-card">
              <span class="social-ava">
                <img src="/assets/icons/syncviet-avatar.png?v=1" alt="SyncViet TikTok" width="52" height="52" loading="lazy">
                <span class="social-badge"><?= Helpers::brandIcon('tiktok', 20) ?></span>
              </span>
              <span class="social-meta">
                <b>TikTok SyncViet</b>
                <small>@sync.vit · Xem mẫu thực tế ↗</small>
              </span>
            </a>

            <a href="<?= $e(Seo::OFFICIAL_FACEBOOK_URL) ?>" target="_blank" rel="noopener noreferrer" class="social-card">
              <span class="social-ava">
                <img src="/assets/icons/syncviet-avatar.png?v=1" alt="SyncViet Facebook" width="52" height="52" loading="lazy">
                <span class="social-badge"><?= Helpers::brandIcon('facebook', 20) ?></span>
              </span>
              <span class="social-meta">
                <b>Facebook SyncViet</b>
                <small>Trang chính thức · Hỗ trợ 1–1 ↗</small>
              </span>
            </a>
          </div>
        </div>
      </div>

      <div class="formcard">
        <h3>Gửi yêu cầu tư vấn &amp; báo giá</h3>
        <p>Thông tin của bạn được bảo mật theo <a href="/privacy" style="color:var(--accent);font-weight:600">Chính sách bảo mật</a> và chỉ dùng để liên hệ báo giá.</p>

        <form method="POST" action="/lien-he" class="form" toolname="submit_contact_inquiry" tooldescription="Gửi yêu cầu tư vấn, báo giá thiết kế trang web hoặc hỗ trợ kỹ thuật trực tiếp đến SyncViet.">
          <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
          <input type="hidden" name="return_to" value="/contact">
          <input type="hidden" name="demo_slug" value="<?= $e($preselectedDemo) ?>">
          <div class="hidden" aria-hidden="true"><input type="text" name="website_hp" tabindex="-1" autocomplete="off"></div>

          <div class="field-row">
            <div class="field">
              <label for="c_full_name">Họ và tên <em>*</em></label>
              <input id="c_full_name" name="full_name" type="text" required maxlength="140" placeholder="Nguyễn Minh Anh" toolparamdescription="Họ và tên đầy đủ của khách hàng" class="input">
            </div>
            <div class="field">
              <label for="c_phone">Số điện thoại / Zalo <em>*</em></label>
              <input id="c_phone" name="phone" type="tel" required maxlength="60" placeholder="0912 345 678" toolparamdescription="Số điện thoại hoặc số Zalo liên hệ" class="input">
            </div>
          </div>

          <div class="field-row">
            <div class="field">
              <label for="c_email">Thư điện tử (tùy chọn)</label>
              <input id="c_email" name="email" type="email" maxlength="160" placeholder="ban@congty.vn" toolparamdescription="Địa chỉ thư điện tử nhận phương án báo giá" class="input">
            </div>
            <div class="field">
              <label for="c_service">Hạng mục quan tâm</label>
              <input id="c_service" name="service_interest" type="text" maxlength="180" value="<?= $e($preselectedPackage !== '' ? $preselectedPackage : $preselectedDemo) ?>" placeholder="VD: Trang bán hàng / Sửa web có sẵn" toolparamdescription="Loại trang web, mẫu giao diện hoặc dịch vụ cần tư vấn" class="input">
            </div>
          </div>

          <div class="field">
            <label for="c_message">Mô tả nhu cầu của bạn</label>
            <textarea id="c_message" name="message" rows="4" maxlength="2000" placeholder="Ngành nghề kinh doanh, tính năng mong muốn hoặc đường dẫn trang web hiện tại..." toolparamdescription="Mô tả chi tiết nhu cầu, ngành nghề và yêu cầu kỹ thuật" class="input"></textarea>
          </div>

          <button type="submit" class="btn btn-primary btn-block">Gửi yêu cầu ngay <span class="arrow">→</span></button>
        </form>
      </div>
    </div>
  </div>
</section>
