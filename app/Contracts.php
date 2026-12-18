<?php

declare(strict_types=1);

namespace SyncViet;

final class Contracts
{
    private static bool $schemaEnsured = false;

    public static function resetSchemaFlag(): void
    {
        self::$schemaEnsured = false;
    }

    public static function ensureSchema(): void
    {
        if (self::$schemaEnsured) {
            return;
        }

        $pdo = Database::ensureConnected();
        $isSqlite = Database::driver() === 'sqlite';
        $idCol = $isSqlite
            ? 'INTEGER PRIMARY KEY AUTOINCREMENT'
            : 'BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY';
        $engine = $isSqlite ? '' : ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
        $textLong = $isSqlite ? 'TEXT' : 'LONGTEXT';

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS contracts (
                id {$idCol},
                contract_code VARCHAR(40) NOT NULL UNIQUE,
                access_token VARCHAR(48) NOT NULL UNIQUE,
                title VARCHAR(220) NOT NULL,
                project_name VARCHAR(220) NOT NULL,
                contract_date VARCHAR(30) NOT NULL,
                valid_until VARCHAR(30) NULL,
                delivery_estimate VARCHAR(120) NULL,
                client_name VARCHAR(160) NOT NULL,
                client_company VARCHAR(200) NULL,
                client_phone VARCHAR(60) NULL,
                client_email VARCHAR(160) NULL,
                client_id_number VARCHAR(60) NULL,
                client_address VARCHAR(255) NULL,
                provider_name VARCHAR(160) NOT NULL,
                provider_rep VARCHAR(160) NULL,
                provider_id_number VARCHAR(60) NULL,
                provider_phone VARCHAR(60) NULL,
                provider_email VARCHAR(160) NULL,
                provider_address VARCHAR(255) NULL,
                items_json {$textLong} NOT NULL,
                discount_amount BIGINT NOT NULL DEFAULT 0,
                discount_note VARCHAR(200) NULL,
                subtotal_amount BIGINT NOT NULL DEFAULT 0,
                total_amount BIGINT NOT NULL DEFAULT 0,
                deposit_percent INT NOT NULL DEFAULT 50,
                deposit_amount BIGINT NOT NULL DEFAULT 0,
                deposit_paid TINYINT(1) NOT NULL DEFAULT 0,
                deposit_paid_at DATETIME NULL,
                final_paid TINYINT(1) NOT NULL DEFAULT 0,
                final_paid_at DATETIME NULL,
                renewal_price BIGINT NOT NULL DEFAULT 0,
                renewal_note VARCHAR(255) NULL,
                bank_bin VARCHAR(30) NULL,
                bank_name VARCHAR(120) NULL,
                bank_account VARCHAR(60) NULL,
                bank_holder VARCHAR(140) NULL,
                clauses_json {$textLong} NOT NULL,
                status VARCHAR(30) NOT NULL DEFAULT 'draft',
                provider_signed_name VARCHAR(160) NULL,
                client_signed_name VARCHAR(160) NULL,
                client_signature_data {$textLong} NULL,
                client_signed_note VARCHAR(500) NULL,
                client_signed_at DATETIME NULL,
                client_signed_ip VARCHAR(64) NULL,
                admin_note TEXT NULL,
                views_count INT NOT NULL DEFAULT 0,
                last_viewed_at DATETIME NULL,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL
            ){$engine}
        ");

        self::$schemaEnsured = true;
    }

    /**
     * @return array<string, string>
     */
    public static function statuses(): array
    {
        return [
            'draft' => 'Bản nháp',
            'sent' => 'Đã gửi khách',
            'signed' => 'Khách đã ký',
            'in_progress' => 'Đang triển khai',
            'completed' => 'Đã hoàn tất',
            'cancelled' => 'Đã hủy',
        ];
    }

    public static function statusLabel(string $status): string
    {
        return self::statuses()[$status] ?? $status;
    }

    /**
     * @return array<string, string>
     */
    public static function itemGroups(): array
    {
        return [
            'core' => '1. Giao diện & Chức năng chính',
            'infra' => '2. Hạ tầng, Tên miền & Bảo trì',
            'addon' => '3. Tiện ích tặng kèm & Mở rộng',
            'extra' => '4. Hạng mục phát sinh bổ sung',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function itemTags(): array
    {
        return [
            'in_package' => 'Trong gói',
            'free' => 'Tặng kèm',
            'paid' => 'Tính phí riêng',
            'extra' => 'Phát sinh',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function itemStatuses(): array
    {
        return [
            'pending' => 'Chờ làm',
            'in_progress' => 'Đang làm',
            'done' => 'Đã xong',
        ];
    }

    /**
     * @return array<string, string> Bank short codes compatible with img.vietqr.io
     */
    public static function supportedBanks(): array
    {
        return [
            '' => '— Không hiển thị mã VietQR —',
            'MB' => 'MB Bank (Ngân hàng Quân Đội)',
            'VCB' => 'Vietcombank (VCB)',
            'TCB' => 'Techcombank (TCB)',
            'ACB' => 'ACB (Ngân hàng Á Châu)',
            'BIDV' => 'BIDV',
            'ICB' => 'VietinBank',
            'VPB' => 'VPBank',
            'TPB' => 'TPBank',
            'VIB' => 'VIB',
            'STB' => 'Sacombank',
            'HDB' => 'HDBank',
            'MSB' => 'MSB (Hàng Hải)',
            'OCB' => 'OCB (Phương Đông)',
            'SHB' => 'SHB',
            'VBA' => 'Agribank',
            'LPB' => 'LPBank',
            'EIB' => 'Eximbank',
            'SEAB' => 'SeABank',
            'CAKE' => 'CAKE by VPBank',
            'TIMO' => 'Timo by BVBank',
        ];
    }

    public static function generateCode(): string
    {
        self::ensureSchema();
        $year = date('Y');
        $prefix = 'SV-'.$year.'-';
        $pdo = Database::pdo();
        $stmt = $pdo->prepare('SELECT contract_code FROM contracts WHERE contract_code LIKE ? ORDER BY id DESC LIMIT 20');
        $stmt->execute([$prefix.'%']);
        $maxSeq = 0;
        foreach ($stmt->fetchAll() as $row) {
            $code = (string) ($row['contract_code'] ?? '');
            if (preg_match('/^SV-\d{4}-(\d+)$/', $code, $m)) {
                $maxSeq = max($maxSeq, (int) $m[1]);
            }
        }
        $next = $maxSeq + 1;
        while (true) {
            $candidate = $prefix.str_pad((string) $next, 3, '0', STR_PAD_LEFT);
            $chk = $pdo->prepare('SELECT COUNT(*) FROM contracts WHERE contract_code = ?');
            $chk->execute([$candidate]);
            if ((int) $chk->fetchColumn() === 0) {
                return $candidate;
            }
            $next++;
        }
    }

    public static function generateAccessToken(): string
    {
        self::ensureSchema();
        $pdo = Database::pdo();
        while (true) {
            $token = bin2hex(random_bytes(8));
            $chk = $pdo->prepare('SELECT COUNT(*) FROM contracts WHERE access_token = ?');
            $chk->execute([$token]);
            if ((int) $chk->fetchColumn() === 0) {
                return $token;
            }
        }
    }

    /**
     * @return list<array{title: string, body: string}>
     */
    public static function defaultClauses(): array
    {
        return [
            [
                'title' => 'Điều 1. Phạm vi công việc & Bảng kê hạng mục',
                'body' => "Bên B (SyncViet) thực hiện thiết kế, lập trình, cấu hình và bàn giao website cho Bên A đúng theo danh sách hạng mục, mô tả và đơn giá quy định tại Phụ lục 01 (Bảng kê chi tiết hạng mục & báo giá) đính kèm trong văn bản này.\nCác yêu cầu nằm ngoài danh sách Phụ lục 01 sẽ được hai bên trao đổi và bổ sung thành mục Phát sinh (có xác nhận đơn giá của Bên A trước khi triển khai).",
            ],
            [
                'title' => 'Điều 2. Giá trị hợp đồng & Tiến độ thanh toán',
                'body' => "Tổng giá trị hợp đồng được tính tự động từ Bảng kê Phụ lục 01 và thanh toán theo 02 đợt:\n• Đợt 1 (Đặt cọc khởi tạo): Bên A chuyển khoản theo tỷ lệ đặt cọc ghi trên bảng tổng kết ngay sau khi xác nhận hợp đồng. Thời gian bàn giao dự kiến được tính từ khi Bên B nhận đủ cọc và tài liệu ban đầu (logo, thông tin liên hệ, nội dung cơ bản) từ Bên A.\n• Đợt 2 (Nghiệm thu & bàn giao): Sau khi Bên B gửi đường dẫn bản chạy thử để Bên A kiểm tra trên máy tính & điện thoại và hoàn tất các góp ý trong phạm vi gói, Bên A tất toán phần còn lại để Bên B gắn tên miền chính thức và bàn giao tài khoản quản trị.",
            ],
            [
                'title' => 'Điều 3. Hạ tầng lưu trữ, Tên miền & Chi phí gia hạn hằng năm',
                'body' => "• Gói dịch vụ đã bao gồm 12 tháng lưu trữ trên hạ tầng máy chủ do SyncViet quản lý, chứng chỉ bảo mật HTTPS, sao lưu dữ liệu định kỳ và bảo trì kỹ thuật.\n• Phí gia hạn từ năm thứ 2 trở đi được ghi rõ tại phần Tổng kết bảng giá; Bên B sẽ thông báo cho Bên A trước ngày hết hạn tối thiểu 15 ngày.\n• Nhằm bảo đảm hệ thống vận hành ổn định, an toàn bảo mật và duy trì trách nhiệm bảo hành đồng bộ, Bên B bàn giao tài khoản quản trị nội dung tiếng Việt cùng hướng dẫn sử dụng 1–1 và trực tiếp quản trị máy chủ lưu trữ cũng như mã nguồn lõi (không bàn giao mã nguồn lõi trừ khi hai bên có thỏa thuận riêng).\n• Bên A giữ toàn quyền sở hữu đối với tên miền (khi đăng ký theo thông tin Bên A), thương hiệu, hình ảnh, nội dung bài viết và dữ liệu khách hàng/đơn hàng trên website.",
            ],
            [
                'title' => 'Điều 4. Quy định chỉnh sửa giao diện & Phát sinh',
                'body' => "• Trước khi nghiệm thu chính thức, Bên A được hỗ trợ tối đa 02 vòng góp ý chỉnh sửa màu sắc, bố cục, câu chữ trong phạm vi mẫu/phương án đã chốt.\n• Các yêu cầu bổ sung chức năng mới sau khi ký (ví dụ: tích hợp thanh toán tự động SePay, đa ngôn ngữ, nhập liệu số lượng lớn, thiết kế thêm trang/module mới) sẽ được cập nhật rõ tại mục Phát sinh trên trang hợp đồng này để Bên A duyệt trước khi thực hiện.",
            ],
            [
                'title' => 'Điều 5. Bảo hành kỹ thuật & Hỗ trợ sau bàn giao',
                'body' => "• Bên B chịu trách nhiệm khắc phục miễn phí các lỗi kỹ thuật phát sinh từ hệ thống trong suốt thời gian Bên A duy trì gói lưu trữ & bảo trì tại SyncViet.\n• Hỗ trợ hướng dẫn sử dụng trang quản trị qua Zalo/Telegram trong giờ làm việc. Trường hợp Bên A vô tình xóa nhầm nội dung/sản phẩm, Bên B hỗ trợ khôi phục từ bản sao lưu gần nhất.",
            ],
            [
                'title' => 'Điều 6. Hiệu lực & Xác nhận điện tử',
                'body' => "Hợp đồng này có hiệu lực kể từ thời điểm Bên A hoàn tất chữ ký xác nhận điện tử trực tiếp trên trang hợp đồng (hệ thống tự động lưu chữ ký, thời gian và địa chỉ xác thực) kết hợp cùng chứng từ chuyển khoản Đợt 1. Hai bên có thể tải bản PDF lưu trữ để làm căn cứ đối chiếu trong suốt quá trình triển khai và bảo hành.",
            ],
        ];
    }

    /**
     * Preset item templates so Admin can populate a realistic contract in 1 click.
     *
     * @return array<string, array{label: string, project_name: string, delivery: string, renewal_price: int, renewal_note: string, items: list<array<string, mixed>>}>
     */
    public static function presetTemplates(): array
    {
        return [
            'landing' => [
                'label' => 'Gói 1: Landing Page / Trang đích quảng cáo',
                'project_name' => 'Thiết kế Landing Page chuyển đổi & vận hành trọn gói',
                'delivery' => '2 – 4 ngày làm việc',
                'renewal_price' => 500000,
                'renewal_note' => 'Gia hạn lưu trữ máy chủ, SSL bảo mật, sao lưu & bảo trì kỹ thuật 12 tháng (chưa gồm tên miền riêng nếu mua qua SyncViet)',
                'items' => [
                    ['group' => 'core', 'name' => 'Thiết kế giao diện Landing Page theo nhận diện riêng', 'description' => 'Bố cục tối ưu thuyết phục khách hàng, chuẩn hiển thị điện thoại & máy tính', 'tag' => 'in_package', 'period' => '1 năm', 'qty' => 1, 'unit_price' => 650000, 'status' => 'pending'],
                    ['group' => 'infra', 'name' => 'Lưu trữ Hosting, chứng chỉ SSL & bảo trì kỹ thuật', 'description' => 'Vận hành trực tiếp trên hạ tầng SyncViet, sao lưu dữ liệu định kỳ 12 tháng', 'tag' => 'in_package', 'period' => '12 tháng', 'qty' => 1, 'unit_price' => 0, 'status' => 'pending'],
                    ['group' => 'infra', 'name' => 'Đăng ký / Cấu hình tên miền riêng (.com / .vn)', 'description' => 'Đấu nối tên miền chính thức & cấu hình DNS bảo mật (để 0đ nếu khách đã có sẵn)', 'tag' => 'paid', 'period' => '1 năm', 'qty' => 1, 'unit_price' => 0, 'status' => 'pending'],
                    ['group' => 'addon', 'name' => 'Gắn nút Zalo, Hotline & báo khách mới tự động về Telegram', 'description' => 'Nhận tin nhắn thông báo ngay khi khách điền biểu mẫu trên trang', 'tag' => 'free', 'period' => 'Trọn gói', 'qty' => 1, 'unit_price' => 0, 'status' => 'pending'],
                    ['group' => 'addon', 'name' => 'Cài đặt SEO cơ bản & đo lường truy cập', 'description' => 'Sơ đồ trang, thẻ chia sẻ Zalo/Facebook, gắn Google Search Console', 'tag' => 'free', 'period' => 'Trọn gói', 'qty' => 1, 'unit_price' => 0, 'status' => 'pending'],
                ],
            ],
            'corporate' => [
                'label' => 'Gói 2: Website Doanh Nghiệp (Có trang quản trị CMS)',
                'project_name' => 'Thiết kế Website Doanh Nghiệp & Hệ thống Quản trị',
                'delivery' => '5 – 7 ngày làm việc',
                'renewal_price' => 900000,
                'renewal_note' => 'Gia hạn lưu trữ máy chủ, chứng chỉ SSL, sao lưu định kỳ & bảo trì kỹ thuật 12 tháng',
                'items' => [
                    ['group' => 'core', 'name' => 'Thiết kế Website Doanh Nghiệp đa trang chuẩn nhận diện', 'description' => 'Gồm: Trang chủ, Giới thiệu, Dịch vụ/Dự án, Tin tức, Liên hệ — tối ưu di động', 'tag' => 'in_package', 'period' => '1 năm', 'qty' => 1, 'unit_price' => 2200000, 'status' => 'pending'],
                    ['group' => 'core', 'name' => 'Hệ thống Quản trị tiếng Việt (CMS) trực quan', 'description' => 'Chủ động thêm/sửa dịch vụ, hình ảnh, bài viết SEO kèm hướng dẫn 1–1', 'tag' => 'in_package', 'period' => '1 năm', 'qty' => 1, 'unit_price' => 0, 'status' => 'pending'],
                    ['group' => 'infra', 'name' => 'Lưu trữ Hosting doanh nghiệp, SSL & bảo trì 12 tháng', 'description' => 'SyncViet trực tiếp quản trị máy chủ, sao lưu & bảo hành kỹ thuật 12 tháng', 'tag' => 'in_package', 'period' => '12 tháng', 'qty' => 1, 'unit_price' => 0, 'status' => 'pending'],
                    ['group' => 'infra', 'name' => 'Tên miền doanh nghiệp (.com / .vn)', 'description' => 'Đăng ký mới hoặc đấu nối tên miền sẵn có của khách hàng', 'tag' => 'paid', 'period' => '1 năm', 'qty' => 1, 'unit_price' => 350000, 'status' => 'pending'],
                    ['group' => 'addon', 'name' => 'Báo yêu cầu khách hàng tức thì về Telegram & SEO chuẩn Google', 'description' => 'Tự động xuất Sitemap, dữ liệu cấu trúc & thẻ chia sẻ mạng xã hội', 'tag' => 'free', 'period' => 'Trọn gói', 'qty' => 1, 'unit_price' => 0, 'status' => 'pending'],
                ],
            ],
            'ecommerce' => [
                'label' => 'Gói 3: Website Bán Hàng / Thương Mại Điện Tử',
                'project_name' => 'Thiết kế Website Bán Hàng & Quản lý Đơn Hàng',
                'delivery' => '7 – 12 ngày làm việc',
                'renewal_price' => 1200000,
                'renewal_note' => 'Gia hạn lưu trữ máy chủ bán hàng, SSL bảo mật, sao lưu hằng ngày & bảo trì kỹ thuật 12 tháng',
                'items' => [
                    ['group' => 'core', 'name' => 'Thiết kế Website Bán Hàng chuyên nghiệp', 'description' => 'Trang chủ, Danh mục lọc sản phẩm, Chi tiết sản phẩm, Giỏ hàng & Đặt hàng nhanh', 'tag' => 'in_package', 'period' => '1 năm', 'qty' => 1, 'unit_price' => 3500000, 'status' => 'pending'],
                    ['group' => 'core', 'name' => 'Trang quản trị Sản phẩm, Đơn hàng & Mã giảm giá', 'description' => 'Quản lý kho, giá bán, biến thể, đơn hàng và thống kê doanh thu tiếng Việt', 'tag' => 'in_package', 'period' => '1 năm', 'qty' => 1, 'unit_price' => 0, 'status' => 'pending'],
                    ['group' => 'infra', 'name' => 'Lưu trữ Hosting hiệu suất cao, SSL & bảo trì 12 tháng', 'description' => 'Đảm bảo vận hành ổn định, sao lưu dữ liệu đơn hàng định kỳ', 'tag' => 'in_package', 'period' => '12 tháng', 'qty' => 1, 'unit_price' => 0, 'status' => 'pending'],
                    ['group' => 'addon', 'name' => 'Tích hợp thanh toán tự động SePay / VietQR', 'description' => 'Tự tạo mã QR từng đơn hàng & tự động xác nhận chuyển khoản thành công', 'tag' => 'paid', 'period' => '1 lần', 'qty' => 1, 'unit_price' => 500000, 'status' => 'pending'],
                    ['group' => 'addon', 'name' => 'Báo đơn hàng mới tức thì về Telegram & nhập mẫu 10 sản phẩm đầu', 'description' => 'Hỗ trợ đăng mẫu ban đầu để khách dễ thao tác theo', 'tag' => 'free', 'period' => 'Trọn gói', 'qty' => 1, 'unit_price' => 0, 'status' => 'pending'],
                ],
            ],
            'fix_upgrade' => [
                'label' => 'Gói 4: Sửa lỗi / Nâng cấp Website có sẵn',
                'project_name' => 'Nâng cấp giao diện & Khắc phục lỗi Website hiện tại',
                'delivery' => '2 – 5 ngày làm việc',
                'renewal_price' => 0,
                'renewal_note' => 'Bảo hành lỗi kỹ thuật đối với các hạng mục đã sửa/nâng cấp trong 90 ngày',
                'items' => [
                    ['group' => 'core', 'name' => 'Kiểm tra tổng thể & sửa lỗi hiển thị trên điện thoại / máy tính', 'description' => 'Xử lý triệt để các lỗi vỡ bố cục, lỗi biểu mẫu hoặc lỗi chức năng hiện tại', 'tag' => 'in_package', 'period' => '1 lần', 'qty' => 1, 'unit_price' => 800000, 'status' => 'pending'],
                    ['group' => 'addon', 'name' => 'Tích hợp tính năng bổ sung (SePay / VietQR / Telegram)', 'description' => 'Cấu hình và kiểm thử thực tế trước khi bàn giao', 'tag' => 'paid', 'period' => '1 lần', 'qty' => 1, 'unit_price' => 400000, 'status' => 'pending'],
                    ['group' => 'infra', 'name' => 'Sao lưu an toàn dữ liệu trước khi can thiệp hệ thống', 'description' => 'Đảm bảo không mất dữ liệu hiện hữu trong quá trình nâng cấp', 'tag' => 'free', 'period' => '1 lần', 'qty' => 1, 'unit_price' => 0, 'status' => 'pending'],
                ],
            ],
        ];
    }

    /**
     * Sanitize & normalize dynamic line items submitted by Admin.
     *
     * @param  array<int|string, mixed>  $rawItems
     * @return list<array{group: string, name: string, description: string, tag: string, period: string, qty: int, unit_price: int, status: string}>
     */
    public static function normalizeItems(array $rawItems): array
    {
        $validGroups = array_keys(self::itemGroups());
        $validTags = array_keys(self::itemTags());
        $validStatuses = array_keys(self::itemStatuses());
        $out = [];

        foreach ($rawItems as $row) {
            if (! is_array($row)) {
                continue;
            }
            $name = mb_substr(trim((string) ($row['name'] ?? '')), 0, 220);
            if ($name === '') {
                continue;
            }
            $group = trim((string) ($row['group'] ?? 'core'));
            if (! in_array($group, $validGroups, true)) {
                $group = 'core';
            }
            $tag = trim((string) ($row['tag'] ?? 'in_package'));
            if (! in_array($tag, $validTags, true)) {
                $tag = 'in_package';
            }
            $status = trim((string) ($row['status'] ?? 'pending'));
            if (! in_array($status, $validStatuses, true)) {
                $status = 'pending';
            }
            $qty = max(1, min(999, (int) ($row['qty'] ?? 1)));
            $priceStr = preg_replace('/[^\d]/', '', (string) ($row['unit_price'] ?? '0')) ?? '0';
            $unitPrice = max(0, (int) $priceStr);
            if ($tag === 'free') {
                $unitPrice = 0;
            }

            $out[] = [
                'group' => $group,
                'name' => $name,
                'description' => mb_substr(trim((string) ($row['description'] ?? '')), 0, 500),
                'tag' => $tag,
                'period' => mb_substr(trim((string) ($row['period'] ?? '1 năm')), 0, 50),
                'qty' => $qty,
                'unit_price' => $unitPrice,
                'status' => $status,
            ];
        }

        return $out;
    }

    /**
     * @param  array<int|string, mixed>  $rawClauses
     * @return list<array{title: string, body: string}>
     */
    public static function normalizeClauses(array $rawClauses): array
    {
        $out = [];
        foreach ($rawClauses as $row) {
            if (! is_array($row)) {
                continue;
            }
            $title = mb_substr(trim((string) ($row['title'] ?? '')), 0, 200);
            $body = trim((string) ($row['body'] ?? ''));
            if ($title === '' && $body === '') {
                continue;
            }
            $out[] = [
                'title' => $title !== '' ? $title : 'Điều khoản bổ sung',
                'body' => mb_substr($body, 0, 4000),
            ];
        }

        return $out !== [] ? $out : self::defaultClauses();
    }

    /**
     * @param  list<array{qty: int, unit_price: int}>  $items
     * @return array{subtotal: int, discount: int, total: int, deposit_percent: int, deposit_amount: int, final_amount: int}
     */
    public static function computeTotals(array $items, int $discount, int $depositPercent): array
    {
        $subtotal = 0;
        foreach ($items as $it) {
            $subtotal += max(1, (int) ($it['qty'] ?? 1)) * max(0, (int) ($it['unit_price'] ?? 0));
        }
        $cleanDiscount = max(0, min($subtotal, $discount));
        $total = max(0, $subtotal - $cleanDiscount);
        $pct = max(0, min(100, $depositPercent));
        $deposit = (int) round($total * $pct / 100);
        $final = max(0, $total - $deposit);

        return [
            'subtotal' => $subtotal,
            'discount' => $cleanDiscount,
            'total' => $total,
            'deposit_percent' => $pct,
            'deposit_amount' => $deposit,
            'final_amount' => $final,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function decodeItems(string $json): array
    {
        $decoded = json_decode($json, true);

        return is_array($decoded) ? self::normalizeItems($decoded) : [];
    }

    /**
     * @return list<array{title: string, body: string}>
     */
    public static function decodeClauses(string $json): array
    {
        $decoded = json_decode($json, true);

        return is_array($decoded) && $decoded !== [] ? self::normalizeClauses($decoded) : self::defaultClauses();
    }

    public static function formatVnd(int $amount): string
    {
        return number_format(max(0, $amount), 0, ',', '.').'đ';
    }

    /**
     * Convert an integer VNĐ amount into formal Vietnamese words for contracts.
     */
    public static function amountInWords(int $amount): string
    {
        if ($amount <= 0) {
            return 'Không đồng';
        }

        $digits = ['không', 'một', 'hai', 'ba', 'bốn', 'năm', 'sáu', 'bảy', 'tám', 'chín'];
        $units = ['', 'nghìn', 'triệu', 'tỷ', 'nghìn tỷ'];

        $readTriple = static function (int $num, bool $full) use ($digits): string {
            $hundred = intdiv($num, 100);
            $ten = intdiv($num % 100, 10);
            $one = $num % 10;
            $parts = [];

            if ($hundred > 0 || $full) {
                $parts[] = $digits[$hundred].' trăm';
                if ($ten === 0 && $one > 0) {
                    $parts[] = 'lẻ';
                }
            }
            if ($ten > 1) {
                $parts[] = $digits[$ten].' mươi';
                if ($one === 1) {
                    $parts[] = 'mốt';
                } elseif ($one === 5) {
                    $parts[] = 'lăm';
                } elseif ($one > 0) {
                    $parts[] = $digits[$one];
                }
            } elseif ($ten === 1) {
                $parts[] = 'mười';
                if ($one === 5) {
                    $parts[] = 'lăm';
                } elseif ($one > 0) {
                    $parts[] = $digits[$one];
                }
            } elseif ($one > 0) {
                $parts[] = $digits[$one];
            }

            return implode(' ', $parts);
        };

        $groups = [];
        $n = $amount;
        while ($n > 0) {
            $groups[] = $n % 1000;
            $n = intdiv($n, 1000);
        }

        $words = [];
        $count = count($groups);
        for ($i = $count - 1; $i >= 0; $i--) {
            $val = $groups[$i];
            if ($val === 0) {
                continue;
            }
            $needFull = ($i < $count - 1);
            $chunk = $readTriple($val, $needFull);
            $unit = $units[$i] ?? '';
            $words[] = trim($chunk.' '.$unit);
        }

        $sentence = trim(implode(' ', $words)).' đồng chẵn';

        return mb_strtoupper(mb_substr($sentence, 0, 1, 'UTF-8'), 'UTF-8').mb_substr($sentence, 1, null, 'UTF-8');
    }

    public static function vietQrUrl(string $bankBin, string $account, string $holder, int $amount, string $memo): string
    {
        $bin = preg_replace('/[^A-Za-z0-9]/', '', trim($bankBin)) ?? '';
        $acc = preg_replace('/[^A-Za-z0-9]/', '', trim($account)) ?? '';
        if ($bin === '' || $acc === '') {
            return '';
        }

        $params = [
            'addInfo' => mb_substr(trim($memo), 0, 60),
        ];
        if ($amount > 0) {
            $params['amount'] = $amount;
        }
        if (trim($holder) !== '') {
            $params['accountName'] = trim($holder);
        }

        return sprintf(
            'https://img.vietqr.io/image/%s-%s-compact2.png?%s',
            rawurlencode($bin),
            rawurlencode($acc),
            http_build_query($params)
        );
    }

    /**
     * @param  list<array{status: string}>  $items
     * @return array{done: int, in_progress: int, total: int, percent: int}
     */
    public static function progressStats(array $items): array
    {
        $total = count($items);
        $done = 0;
        $inProgress = 0;
        foreach ($items as $it) {
            if (($it['status'] ?? '') === 'done') {
                $done++;
            } elseif (($it['status'] ?? '') === 'in_progress') {
                $inProgress++;
            }
        }
        $pct = $total > 0 ? (int) round(($done / $total) * 100) : 0;

        return [
            'done' => $done,
            'in_progress' => $inProgress,
            'total' => $total,
            'percent' => $pct,
        ];
    }
}
