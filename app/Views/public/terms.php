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
    <span>Điều khoản dịch vụ</span>
  </div>
</div>

<section class="page-head">
  <div class="wrap">
    <span class="eyebrow">Điều khoản &amp; Cam kết</span>
    <h1 class="h1">Điều khoản sử dụng <em>dịch vụ</em> tại <?= $e($siteName) ?>.</h1>
    <p class="lead">Quy định rõ ràng về phạm vi thiết kế, quy trình thanh toán, lưu trữ vận hành và bảo hành kỹ thuật nhằm bảo vệ quyền lợi minh bạch giữa khách hàng và <?= $e($siteName) ?>.</p>
  </div>
</section>

<section class="sec" style="padding-top:clamp(32px,4vw,52px)">
  <div class="wrap">
    <div class="article" style="padding-top:0;max-width:860px">
      <div class="prose" style="margin-top:0">
        <h2 style="font:800 20px/1.35 var(--display);color:var(--ink)">1. Phạm vi dịch vụ thiết kế &amp; vận hành</h2>
        <p><?= $e($siteName) ?> cung cấp dịch vụ thiết kế, lập trình, tùy biến giao diện trang web theo yêu cầu và vận hành trọn gói trên hạ tầng lưu trữ do <?= $e($siteName) ?> quản lý kỹ thuật. Mọi hạng mục chức năng, thời gian hoàn thiện và chi phí được hai bên thống nhất rõ ràng trước khi bắt đầu triển khai.</p>

        <h2 style="font:800 20px/1.35 var(--display);color:var(--ink)">2. Quy trình thanh toán &amp; nghiệm thu</h2>
        <ul style="padding-left:20px;display:grid;gap:8px;list-style:disc">
          <li><strong>Đợt 1 (khởi tạo dự án):</strong> Thanh toán 50% giá trị gói dịch vụ sau khi thống nhất mẫu giao diện và danh sách hạng mục.</li>
          <li><strong>Đợt 2 (nghiệm thu &amp; bàn giao):</strong> Khách hàng kiểm tra bản chạy thật trên máy tính và điện thoại; tất toán 50% còn lại khi hài lòng để đấu nối tên miền chính thức và bàn giao tài khoản quản trị.</li>
          <li><strong>Hạng mục phát sinh ngoài gói:</strong> Các tích hợp nâng cao phát sinh theo yêu cầu riêng (như cổng thanh toán tự động SePay, đồng bộ kho hàng, tính năng đặc thù) sẽ được báo giá riêng và chỉ thực hiện khi khách hàng đồng ý.</li>
        </ul>

        <h2 style="font:800 20px/1.35 var(--display);color:var(--ink)">3. Lưu trữ, gia hạn theo năm &amp; bảo hành</h2>
        <ul style="padding-left:20px;display:grid;gap:8px;list-style:disc">
          <li>Mỗi gói dịch vụ thiết kế bao gồm <strong>12 tháng lưu trữ vận hành, chứng chỉ bảo mật, sao lưu dữ liệu và bảo trì kỹ thuật</strong> trên hạ tầng của <?= $e($siteName) ?>.</li>
          <li>Chi phí gia hạn hằng năm (duy trì máy chủ lưu trữ, tên miền nếu đăng ký qua <?= $e($siteName) ?>, và gói bảo trì) được thông báo trước ngày hết hạn tối thiểu 15 ngày để khách hàng chủ động kế hoạch.</li>
          <li>Để đảm bảo tính ổn định, an toàn bảo mật và trách nhiệm bảo hành kỹ thuật đồng bộ, <?= $e($siteName) ?> trực tiếp quản trị máy chủ chứa hệ thống và không bàn giao mã nguồn lõi trừ trường hợp có thỏa thuận văn bản riêng.</li>
        </ul>

        <h2 style="font:800 20px/1.35 var(--display);color:var(--ink)">4. Quyền sở hữu nội dung &amp; trách nhiệm khách hàng</h2>
        <p>Khách hàng giữ toàn quyền sở hữu đối với thương hiệu, hình ảnh, nội dung bài viết, danh mục sản phẩm và dữ liệu đơn hàng của mình trên trang web, đồng thời chịu trách nhiệm về tính hợp pháp của nội dung, hàng hóa và dịch vụ được đăng tải theo quy định pháp luật Việt Nam.</p>

        <h2 style="font:800 20px/1.35 var(--display);color:var(--ink)">5. Hỗ trợ &amp; giải đáp điều khoản</h2>
        <p>Mọi thắc mắc liên quan đến điều khoản dịch vụ, gia hạn hoặc bảo hành kỹ thuật, vui lòng liên hệ qua trang <a href="/contact" style="color:var(--accent);font-weight:600">Liên hệ <?= $e($siteName) ?></a><?php if ($email !== ''): ?> hoặc gửi thư điện tử về <a href="mailto:<?= $e($email) ?>" style="color:var(--accent);font-weight:600"><?= $e($email) ?></a><?php endif; ?>.</p>
      </div>
    </div>
  </div>
</section>
