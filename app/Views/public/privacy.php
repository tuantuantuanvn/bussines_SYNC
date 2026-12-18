<?php
/** @var array<string, string> $settings */

use SyncViet\Helpers;

$e = static fn (?string $s): string => Helpers::e($s);
$siteName = $settings['site_name'] ?? 'SyncViet';
$email = trim($settings['email'] ?? '');
?>
<div class="crumbs">
  <div class="wrap">
    <a href="/">Trang chủ</a><span>/</span>
    <span>Chính sách bảo mật</span>
  </div>
</div>

<section class="page-head">
  <div class="wrap">
    <span class="eyebrow">Bảo vệ dữ liệu</span>
    <h1 class="h1">Chính sách <em>bảo mật</em> thông tin khách hàng.</h1>
    <p class="lead"><?= $e($siteName) ?> cam kết bảo vệ tuyệt đối thông tin liên hệ, tài liệu thương hiệu và dữ liệu vận hành mà khách hàng tin tưởng cung cấp.</p>
  </div>
</section>

<section class="sec" style="padding-top:clamp(32px,4vw,52px)">
  <div class="wrap">
    <div class="article" style="padding-top:0;max-width:860px">
      <div class="prose" style="margin-top:0">
        <h2 style="font:800 20px/1.35 var(--display);color:var(--ink)">1. Thông tin chúng tôi thu thập</h2>
        <p>Khi bạn chủ động gửi biểu mẫu tư vấn hoặc đặt thiết kế trang web trên <strong>syncviet.com</strong>, hệ thống chỉ thu thập những thông tin cần thiết do bạn cung cấp gồm: họ tên, số điện thoại/Zalo, địa chỉ thư điện tử (nếu nhập), loại dịch vụ quan tâm và nội dung mô tả yêu cầu dự án.</p>

        <h2 style="font:800 20px/1.35 var(--display);color:var(--ink)">2. Mục đích sử dụng thông tin</h2>
        <ul style="padding-left:20px;display:grid;gap:8px;list-style:disc">
          <li>Liên hệ trực tiếp để tư vấn giải pháp, gửi báo giá chi tiết và đường dẫn chạy thử giao diện phù hợp.</li>
          <li>Thiết lập tài khoản quản trị, đấu nối tên miền và hỗ trợ bảo hành kỹ thuật trong suốt thời gian sử dụng dịch vụ.</li>
          <li>Không chia sẻ, mua bán hoặc chuyển giao thông tin cá nhân của khách hàng cho bên thứ ba vì mục đích quảng cáo rác.</li>
        </ul>

        <h2 style="font:800 20px/1.35 var(--display);color:var(--ink)">3. An toàn lưu trữ &amp; thời gian bảo vệ</h2>
        <p>Dữ liệu yêu cầu tư vấn được lưu trữ bảo mật trên hệ thống máy chủ riêng của <?= $e($siteName) ?> với kết nối mã hóa HTTPS và phân quyền truy cập nội bộ nghiêm ngặt. Khách hàng có thể yêu cầu kiểm tra, cập nhật hoặc xóa thông tin liên hệ của mình bất cứ lúc nào.</p>

        <h2 style="font:800 20px/1.35 var(--display);color:var(--ink)">4. Đầu mối tiếp nhận yêu cầu bảo mật</h2>
        <p>Nếu cần chỉnh sửa hoặc xóa dữ liệu cá nhân đã gửi, bạn vui lòng nhắn qua trang <a href="/contact" style="color:var(--accent);font-weight:600">Liên hệ</a><?php if ($email !== ''): ?> hoặc gửi thư điện tử đến <a href="mailto:<?= $e($email) ?>" style="color:var(--accent);font-weight:600"><?= $e($email) ?></a><?php endif; ?>. Yêu cầu sẽ được xử lý trong vòng 24 giờ làm việc.</p>
      </div>
    </div>
  </div>
</section>
