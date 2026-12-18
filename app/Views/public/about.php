<?php
/** @var array<string, string> $settings */
/** @var int $totalDemos */
/** @var int $totalIndustries */

use SyncViet\Helpers;
use SyncViet\Seo;

$e = static fn (?string $s): string => Helpers::e($s);
$siteName = $settings['site_name'] ?? 'SyncViet';
$zalo = preg_replace('/[^\d]/', '', $settings['zalo'] ?? '') ?? '';
$zaloObf = Helpers::obfuscateContact($zalo);
$address = trim($settings['address'] ?? 'TP. Hồ Chí Minh, Việt Nam');
$hours = trim($settings['working_hours'] ?? '08:00 – 22:00 (Thứ 2 – Chủ Nhật)');
?>
<div class="crumbs">
  <div class="wrap">
    <a href="/">Trang chủ</a><span>/</span>
    <span>Giới thiệu</span>
  </div>
</div>

<section class="page-head">
  <div class="wrap">
    <span class="eyebrow">Về <?= $e($siteName) ?></span>
    <h1 class="h1">Đội ngũ thiết kế trang web <em>chỉn chu</em> &amp; vận hành trọn gói cho doanh nghiệp.</h1>
    <p class="lead"><?= $e(Helpers::vietnamizePublicText((string) ($settings['site_description'] ?? ''))) ?></p>
  </div>
</section>

<section class="sec" style="padding-top:clamp(32px,4vw,52px)">
  <div class="wrap">
    <div class="article" style="padding-top:0;max-width:860px">
      <div class="prose" style="margin-top:0">
        <h2 style="font:800 22px/1.3 var(--display);color:var(--ink)">1. SyncViet làm gì?</h2>
        <p><strong><?= $e($siteName) ?></strong> là đơn vị chuyên thiết kế, lập trình và vận hành trọn gói trang web cho cá nhân kinh doanh, cửa hàng bán lẻ và doanh nghiệp tại Việt Nam. Hiện hệ thống đã xây dựng kho <strong><?= (int) $totalDemos ?> mẫu giao diện chạy thử thực tế</strong> phủ rộng <strong><?= (int) $totalIndustries ?> nhóm ngành nghề</strong>, giúp khách hàng trải nghiệm trực tiếp trên máy tính và điện thoại trước khi quyết định triển khai.</p>
        <p>Ngoài thiết kế trang web mới (trang đích chạy quảng cáo, trang giới thiệu doanh nghiệp, trang bán hàng, hệ thống quản lý riêng), SyncViet còn nhận khắc phục lỗi kỹ thuật, làm mới giao diện di động, tối ưu trải nghiệm khách hàng và tích hợp thanh toán chuyển khoản tự động (SePay, VietQR), báo đơn tức thì qua Telegram &amp; Zalo.</p>

        <h2 style="font:800 22px/1.3 var(--display);color:var(--ink);margin-top:10px">2. Mô hình bàn giao &amp; đồng hành dài hạn</h2>
        <p>Khác với mô hình giao mã nguồn rời rạc rồi để khách hàng tự xử lý khi phát sinh sự cố kỹ thuật, SyncViet triển khai mô hình <strong>vận hành &amp; bảo trì tập trung trọn gói</strong>:</p>
        <ul style="padding-left:20px;display:grid;gap:8px;list-style:disc">
          <li><strong>Bàn giao nhanh 3 – 14 ngày:</strong> Tùy biến giao diện theo màu sắc thương hiệu, bố cục gọn gàng, hiển thị mượt trên 4G và tối ưu cấu trúc tìm kiếm Google.</li>
          <li><strong>Quản trị tiếng Việt dễ dùng:</strong> Khách hàng chủ động cập nhật sản phẩm, bảng giá, hình ảnh và bài viết mỗi ngày kèm hướng dẫn sử dụng 1–1.</li>
          <li><strong>Hạ tầng lưu trữ &amp; bảo trì 12 tháng:</strong> SyncViet trực tiếp quản lý máy chủ lưu trữ, chứng chỉ bảo mật, sao lưu dữ liệu định kỳ và hỗ trợ kỹ thuật xuyên suốt thời hạn gói dịch vụ.</li>
        </ul>

        <h2 style="font:800 22px/1.3 var(--display);color:var(--ink);margin-top:10px">3. Thông tin hoạt động</h2>
        <ul style="padding-left:20px;display:grid;gap:8px;list-style:disc">
          <li><strong>Khu vực phục vụ:</strong> <?= $e($address) ?> và hỗ trợ triển khai trực tuyến trên toàn quốc.</li>
          <li><strong>Giờ làm việc &amp; hỗ trợ kỹ thuật:</strong> <?= $e($hours) ?>.</li>
          <li><strong>Kênh chính thức:</strong> <a href="<?= $e(Seo::OFFICIAL_TIKTOK_URL) ?>" target="_blank" rel="noopener noreferrer" style="color:var(--accent);font-weight:600">TikTok @sync.vit ↗</a> &middot; <a href="<?= $e(Seo::OFFICIAL_FACEBOOK_URL) ?>" target="_blank" rel="noopener noreferrer" style="color:var(--accent);font-weight:600">Facebook chính thức ↗</a>.</li>
          <li><strong>Chính sách minh bạch:</strong> Xem chi tiết <a href="/terms" style="color:var(--accent);font-weight:600">Điều khoản dịch vụ</a> và <a href="/privacy" style="color:var(--accent);font-weight:600">Chính sách bảo mật thông tin</a>.</li>
        </ul>
      </div>

      <div class="cta-band">
        <div>
          <h2>Muốn trải nghiệm kho mẫu hoặc nhận tư vấn cho ngành của bạn?</h2>
          <p>Trao đổi trực tiếp 1–1 với kỹ sư phụ trách dự án, báo giá rõ ràng theo đúng nhu cầu thực tế.</p>
        </div>
        <div class="row">
          <a href="/demo" class="btn btn-light">Xem kho mẫu <span class="arrow">→</span></a>
          <a href="/contact" class="btn btn-outline-light">Liên hệ ngay</a>
          <?php if ($zaloObf !== ''): ?>
            <button type="button" data-sv-zalo="<?= $e($zaloObf) ?>" class="btn btn-outline-light"><?= Helpers::brandIcon('zalo', 18) ?><span>Nhắn Zalo ↗</span></button>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</section>
