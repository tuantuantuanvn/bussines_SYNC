<?php

declare(strict_types=1);

namespace SyncViet;

use PDO;
use RuntimeException;

final class Database
{
    private static ?PDO $pdo = null;

    private static string $driver = 'mysql';

    /** @var array<string, mixed> */
    private static array $dbConfig = [];

    /**
     * @param  array<string, mixed>  $dbConfig
     */
    public static function connect(array $dbConfig): PDO
    {
        if ($dbConfig !== []) {
            self::$dbConfig = $dbConfig;
        }
        if (self::$pdo !== null) {
            return self::$pdo;
        }

        $driver = strtolower((string) ($dbConfig['driver'] ?? 'mysql'));
        self::$driver = $driver;

        if ($driver === 'sqlite') {
            $path = (string) ($dbConfig['sqlite_path'] ?? dirname(__DIR__).'/storage/database/syncviet.sqlite');
            $dir = dirname($path);
            if (! is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            $pdo = new PDO('sqlite:'.$path, null, null, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
            $pdo->exec('PRAGMA foreign_keys = ON;');
            $pdo->exec('PRAGMA journal_mode = WAL;');
            self::$pdo = $pdo;

            return $pdo;
        }

        $host = (string) ($dbConfig['host'] ?? '127.0.0.1');
        $port = (int) ($dbConfig['port'] ?? 3306);
        $database = (string) ($dbConfig['database'] ?? '');
        $username = (string) ($dbConfig['username'] ?? '');
        $password = (string) ($dbConfig['password'] ?? '');

        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $host, $port, $database);
        $pdo = new PDO($dsn, $username, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        self::$pdo = $pdo;

        return $pdo;
    }

    public static function pdo(): PDO
    {
        if (self::$pdo === null) {
            if (self::$dbConfig !== []) {
                return self::connect(self::$dbConfig);
            }
            throw new RuntimeException('Database connection has not been initialized.');
        }

        return self::$pdo;
    }

    /**
     * Guarantee a live database connection after long-running external processes (e.g. npm install / astro build),
     * transparently reconnecting if shared-hosting MySQL closed the idle connection (`wait_timeout` / Error 2006).
     */
    public static function ensureConnected(): PDO
    {
        $pdo = self::pdo();
        if (self::$driver === 'mysql') {
            try {
                $pdo->query('SELECT 1');
            } catch (\Throwable) {
                self::$pdo = null;

                return self::connect(self::$dbConfig);
            }
        }

        return $pdo;
    }

    public static function driver(): string
    {
        return self::$driver;
    }

    public static function reset(): void
    {
        self::$pdo = null;
    }

    public static function migrateAndSeed(
        string $adminEmail = 'admin@syncviet.com',
        string $adminPassword = 'SyncViet@2026!',
        string $adminName = 'Quản trị SyncViet',
    ): void {
        $pdo = self::pdo();
        $isSqlite = self::$driver === 'sqlite';

        $idCol = $isSqlite
            ? 'INTEGER PRIMARY KEY AUTOINCREMENT'
            : 'BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY';
        $engine = $isSqlite ? '' : ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
        $textLong = $isSqlite ? 'TEXT' : 'LONGTEXT';

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS admins (
                id {$idCol},
                name VARCHAR(120) NOT NULL,
                email VARCHAR(190) NOT NULL UNIQUE,
                password_hash VARCHAR(255) NOT NULL,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL
            ){$engine}
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS settings (
                `key` VARCHAR(100) NOT NULL PRIMARY KEY,
                `value` {$textLong} NULL,
                updated_at DATETIME NOT NULL
            ){$engine}
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS demos (
                id {$idCol},
                title VARCHAR(200) NOT NULL,
                slug VARCHAR(220) NOT NULL UNIQUE,
                category VARCHAR(60) NOT NULL,
                industry_slug VARCHAR(120) NULL DEFAULT NULL,
                tagline VARCHAR(255) NOT NULL,
                summary TEXT NOT NULL,
                description {$textLong} NULL,
                features_json {$textLong} NULL,
                tech_stack VARCHAR(255) NULL,
                price_label VARCHAR(100) NULL,
                price_amount BIGINT NULL DEFAULT NULL,
                delivery_time VARCHAR(80) NULL,
                live_url VARCHAR(500) NULL,
                thumbnail_url VARCHAR(500) NULL,
                gallery_json {$textLong} NULL,
                is_featured TINYINT(1) NOT NULL DEFAULT 0,
                is_published TINYINT(1) NOT NULL DEFAULT 1,
                sort_order INT NOT NULL DEFAULT 0,
                views_count INT NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL
            ){$engine}
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS packages (
                id {$idCol},
                name VARCHAR(120) NOT NULL,
                badge VARCHAR(80) NULL,
                price_display VARCHAR(80) NOT NULL,
                billing_note VARCHAR(120) NULL,
                description TEXT NOT NULL,
                features_json {$textLong} NULL,
                is_popular TINYINT(1) NOT NULL DEFAULT 0,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                sort_order INT NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL
            ){$engine}
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS posts (
                id {$idCol},
                title VARCHAR(220) NOT NULL,
                slug VARCHAR(240) NOT NULL UNIQUE,
                category VARCHAR(80) NOT NULL DEFAULT 'Kiến thức Web',
                excerpt TEXT NOT NULL,
                content {$textLong} NOT NULL,
                cover_url VARCHAR(500) NULL,
                is_published TINYINT(1) NOT NULL DEFAULT 1,
                views_count INT NOT NULL DEFAULT 0,
                published_at DATETIME NULL,
                scheduled_at DATETIME NULL,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL
            ){$engine}
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS leads (
                id {$idCol},
                full_name VARCHAR(140) NOT NULL,
                phone VARCHAR(60) NOT NULL,
                email VARCHAR(190) NULL,
                service_interest VARCHAR(180) NULL,
                demo_slug VARCHAR(220) NULL,
                budget VARCHAR(80) NULL,
                message TEXT NULL,
                status VARCHAR(30) NOT NULL DEFAULT 'new',
                admin_note TEXT NULL,
                ip_address VARCHAR(64) NULL,
                source_url VARCHAR(500) NULL,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL
            ){$engine}
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS rate_limits (
                bucket_key VARCHAR(160) NOT NULL PRIMARY KEY,
                hits INT NOT NULL DEFAULT 1,
                reset_at INT NOT NULL
            ){$engine}
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS seo_indexnow_log (
                id {$idCol},
                url VARCHAR(500) NOT NULL,
                url_hash CHAR(64) NOT NULL UNIQUE,
                engine VARCHAR(40) NOT NULL DEFAULT 'indexnow',
                http_status INT NOT NULL DEFAULT 0,
                status VARCHAR(20) NOT NULL DEFAULT 'pending',
                response_note VARCHAR(255) NULL,
                content_updated_at DATETIME NULL,
                pinged_at DATETIME NOT NULL
            ){$engine}
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS seo_runs (
                id {$idCol},
                task VARCHAR(40) NOT NULL,
                summary VARCHAR(500) NOT NULL,
                details_json {$textLong} NULL,
                created_at DATETIME NOT NULL
            ){$engine}
        ");

        $now = date('Y-m-d H:i:s');

        // Seed default admin if none exists
        $adminCount = (int) $pdo->query('SELECT COUNT(*) FROM admins')->fetchColumn();
        if ($adminCount === 0) {
            $algo = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT;
            $stmt = $pdo->prepare('INSERT INTO admins (name, email, password_hash, created_at, updated_at) VALUES (?, ?, ?, ?, ?)');
            $stmt->execute([
                trim($adminName) !== '' ? trim($adminName) : 'Quản trị SyncViet',
                strtolower(trim($adminEmail)),
                password_hash($adminPassword, $algo),
                $now,
                $now,
            ]);
        }

        // Seed default settings
        $defaultSettings = [
            'site_name' => 'SyncViet',
            'site_tagline' => 'Thiết kế Website & Giải pháp Số Toàn Diện',
            'site_description' => 'SyncViet chuyên thiết kế website bán hàng, landing page chuyển đổi cao, website doanh nghiệp chuẩn SEO Google và hệ thống web tùy biến trọn gói tại Việt Nam.',
            'hero_badge' => 'Studio Thiết kế Website Chuẩn SEO & Tốc Độ Cao',
            'hero_title' => 'Thiết kế Website Chuyên Nghiệp — Sẵn Sàng Ra Đơn Cho Doanh Nghiệp',
            'hero_subtitle' => 'Giao diện hiện đại, tốc độ tải dưới 1,5 giây, chuẩn SEO Google từ gốc và tích hợp trọn bộ công cụ đo lường. Xem trước sản phẩm Demo trực quan trước khi đặt làm.',
            'hotline' => '0569 012 134',
            'zalo' => '0569012134',
            'telegram' => 'sptranvn',
            'email' => 'contact@syncviet.com',
            'facebook' => '',
            'address' => 'TP. Hồ Chí Minh, Việt Nam (Hỗ trợ khách hàng toàn quốc & quốc tế)',
            'working_hours' => '08:00 – 22:00 (Thứ 2 – Chủ Nhật)',
            'telegram_bot_token' => '',
            'telegram_chat_id' => '',
            'ga4_measurement_id' => '',
            'gsc_verification_meta' => '',
        ];

        $insertSetting = $pdo->prepare(
            $isSqlite
                ? 'INSERT OR IGNORE INTO settings (`key`, `value`, updated_at) VALUES (?, ?, ?)'
                : 'INSERT IGNORE INTO settings (`key`, `value`, updated_at) VALUES (?, ?, ?)'
        );
        foreach ($defaultSettings as $k => $v) {
            $insertSetting->execute([$k, $v, $now]);
        }

        // Seed default pricing packages if empty
        $pkgCount = (int) $pdo->query('SELECT COUNT(*) FROM packages')->fetchColumn();
        if ($pkgCount === 0) {
            $packages = [
                [
                    'name' => 'Landing Page Chuyển Đổi',
                    'badge' => 'Chạy Ads siêu tốc',
                    'price_display' => 'Liên hệ báo giá',
                    'billing_note' => 'Trọn gói 1 lần · Bàn giao 2–3 ngày',
                    'description' => 'Tối ưu dành riêng cho chạy quảng cáo Facebook, TikTok, Google Ads và giới thiệu 1 dịch vụ/sản phẩm chủ lực.',
                    'features' => [
                        'Thiết kế giao diện độc quyền chuẩn UI/UX',
                        'Tối ưu hiển thị 100% trên Điện thoại & PC',
                        'Form đăng ký bắn đơn tự động về Telegram / Email',
                        'Gắn sẵn nút Zalo, Hotline, Facebook Messenger',
                        'Tích hợp Google Analytics 4, Pixel & SSL bảo mật',
                        'Bảo hành kỹ thuật miễn phí 12 tháng',
                    ],
                    'is_popular' => 0,
                    'sort_order' => 1,
                ],
                [
                    'name' => 'Website Doanh Nghiệp',
                    'badge' => 'Phổ biến nhất',
                    'price_display' => 'Liên hệ báo giá',
                    'billing_note' => 'Trọn gói 1 lần · Bàn giao 5–7 ngày',
                    'description' => 'Xây dựng uy tín thương hiệu, thu hút khách hàng tự nhiên từ Google cho công ty, spa, phòng khám, nội thất & dịch vụ.',
                    'features' => [
                        'Thiết kế đầy đủ Trang chủ, Giới thiệu, Dịch vụ, Dự án, Blog',
                        'Trang quản trị Admin tiếng Việt dễ sử dụng 100%',
                        'Chuẩn SEO Google, tự động xuất Sitemap XML & Schema',
                        'Cấu hình Cloudflare CDN tăng tốc tải dưới 1,5 giây',
                        'Form nhận báo giá gửi thông báo Telegram tức thì',
                        'Hướng dẫn quản trị 1–1 & bảo hành 12 tháng',
                    ],
                    'is_popular' => 1,
                    'sort_order' => 2,
                ],
                [
                    'name' => 'Website Bán Hàng Pro',
                    'badge' => 'Tối ưu ra đơn',
                    'price_display' => 'Liên hệ báo giá',
                    'billing_note' => 'Trọn gói 1 lần · Bàn giao 7–10 ngày',
                    'description' => 'Dành cho chủ shop, thương hiệu bán lẻ hoặc sản phẩm số cần trưng bày danh mục lớn, bộ lọc thông minh và quản lý đơn hàng.',
                    'features' => [
                        'Quản lý danh mục, sản phẩm, biến thể, giá khuyến mãi',
                        'Bộ lọc thông minh, tìm kiếm nhanh & phân trang mượt',
                        'Giỏ hàng đặt đơn hoặc nút chốt đơn trực tiếp qua Zalo',
                        'Tích hợp VietQR chuyển khoản & thông báo đơn Telegram',
                        'Tối ưu ảnh WebP tự động giúp web nhẹ như ứng dụng',
                        'Hỗ trợ nhập liệu mẫu ban đầu & bảo hành 12 tháng',
                    ],
                    'is_popular' => 0,
                    'sort_order' => 3,
                ],
                [
                    'name' => 'Hệ Thống Web Tùy Biến',
                    'badge' => 'Laravel · Vue · SaaS',
                    'price_display' => 'Liên hệ báo giá',
                    'billing_note' => 'Báo giá theo tính năng · 2–4 tuần',
                    'description' => 'Phát triển nền tảng chuyên sâu: sàn thương mại, web đặt lịch, cổng thành viên, công cụ AI/SaaS hoặc hệ thống quản lý nội bộ.',
                    'features' => [
                        'Phân tích nghiệp vụ & thiết kế kiến trúc riêng',
                        'Hệ thống phân quyền tài khoản, thanh toán tự động',
                        'Đa ngôn ngữ, tối ưu chịu tải cao cho hàng nghìn user',
                        'Bảo mật chặt chẽ (CSRF, XSS, Rate Limit, Backup tự động)',
                        'SyncViet trực tiếp lưu trữ, sao lưu định kỳ & hỗ trợ vận hành',
                        'Đồng hành bảo trì & nâng cấp dài hạn',
                    ],
                    'is_popular' => 0,
                    'sort_order' => 4,
                ],
            ];

            $stmt = $pdo->prepare('
                INSERT INTO packages (name, badge, price_display, billing_note, description, features_json, is_popular, is_active, sort_order, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, 1, ?, ?, ?)
            ');
            foreach ($packages as $p) {
                $stmt->execute([
                    $p['name'],
                    $p['badge'],
                    $p['price_display'],
                    $p['billing_note'],
                    $p['description'],
                    json_encode($p['features'], JSON_UNESCAPED_UNICODE),
                    $p['is_popular'],
                    $p['sort_order'],
                    $now,
                    $now,
                ]);
            }
        }

        // Seed 6 rich demo products if empty
        $demoCount = (int) $pdo->query('SELECT COUNT(*) FROM demos')->fetchColumn();
        if ($demoCount === 0) {
            $demos = [
                [
                    'title' => 'Aura Commerce — Website Bán Hàng Thời Trang & Phụ Kiện',
                    'slug' => 'aura-commerce-web-ban-hang-thoi-trang',
                    'category' => 'ecommerce',
                    'tagline' => 'Giao diện bán lẻ tối giản chuẩn châu Âu, tối ưu mua sắm trên điện thoại.',
                    'summary' => 'Mẫu website bán hàng tốc độ cao tích hợp bộ lọc kích thước/màu sắc, giỏ hàng trượt mượt mà, mã giảm giá và chốt đơn nhanh qua VietQR hoặc Zalo.',
                    'description' => "Aura Commerce được thiết kế tối ưu hóa hành trình mua hàng trên Mobile (chiếm hơn 80% lưu lượng thương mại điện tử hiện nay).\n\nBố cục lưới sản phẩm rõ nét, tự động nén ảnh WebP giúp trang tải dưới 1 giây ngay cả trên mạng 4G. Chủ shop có thể tự thêm sản phẩm mới, thiết lập flash sale và nhận thông báo đơn hàng ngay trên Telegram.",
                    'features' => [
                        'Lưới sản phẩm 4 cột chuẩn Responsive + lọc giá, size, danh mục',
                        'Trang chi tiết sản phẩm có phóng to ảnh & chọn phân loại nhanh',
                        'Giỏ hàng tức thì & thanh toán VietQR / COD / Chốt qua Zalo',
                        'Trang quản trị đơn hàng, tồn kho & doanh thu trực quan',
                        'Tự động sinh Sitemap SEO Google cho từng sản phẩm',
                    ],
                    'tech_stack' => 'PHP 8.4, Tailwind CSS, MySQL, VietQR, Cloudflare',
                    'price_label' => 'Liên hệ báo giá',
                    'delivery_time' => '7 – 10 ngày',
                    'live_url' => '',
                    'thumbnail_url' => '/assets/demos/demo-ecommerce.png',
                    'is_featured' => 1,
                    'sort_order' => 1,
                ],
                [
                    'title' => 'NexaHub — Nền Tảng Chợ Sản Phẩm Số & Công Cụ AI',
                    'slug' => 'nexahub-cho-san-pham-so-cong-cu-ai',
                    'category' => 'saas',
                    'tagline' => 'Hệ thống trưng bày phần mềm bản quyền, gói AI & quản lý nhiều gian hàng.',
                    'summary' => 'Nền tảng thương mại số chuyên nghiệp hỗ trợ đa tiền tệ (VNĐ/USD), quản lý gian hàng xác minh, bảo hành minh bạch và tối ưu SEO toàn cầu.',
                    'description' => "Giải pháp lý tưởng cho các đơn vị kinh doanh tài khoản số, phần mềm bản quyền, khóa học online hoặc dịch vụ công nghệ.\n\nHệ thống tách biệt rõ không gian người mua, trung tâm người bán và quản trị viên; hỗ trợ báo đơn tức thì, thống kê lượt xem và tốc độ phản hồi cực nhanh trên shared hosting hoặc VPS.",
                    'features' => [
                        'Danh mục sản phẩm số có thẻ bảo hành, giá VNĐ & USD linh hoạt',
                        'Hộp thoại liên hệ đa kênh (Zalo, Telegram, WhatsApp, Hotline)',
                        'Trang Admin kiểm duyệt sản phẩm, khách hàng & theo dõi sức khỏe server',
                        'Chuẩn SEO Sitemap tách nhánh sản phẩm & bài viết',
                        'Sẵn sàng nâng cấp thanh toán tự động PayPal / VietQR / Crypto',
                    ],
                    'tech_stack' => 'Laravel, Vue 3, Tailwind CSS, MySQL, SEO XML',
                    'price_label' => 'Liên hệ báo giá',
                    'delivery_time' => '14 – 21 ngày',
                    'live_url' => '',
                    'thumbnail_url' => '/assets/demos/demo-saas.png',
                    'is_featured' => 1,
                    'sort_order' => 2,
                ],
                [
                    'title' => 'Lumina Dental — Landing Page Nha Khoa & Thẩm Mỹ Viện',
                    'slug' => 'lumina-dental-landing-page-nha-khoa-spa',
                    'category' => 'landing',
                    'tagline' => 'Landing Page chuẩn chạy Ads Facebook/Google, tỷ lệ để lại SĐT cao.',
                    'summary' => 'Bố cục thuyết phục theo tâm lý khách hàng: Bảng giá niêm yết rõ ràng, hình ảnh trước–sau, đánh giá khách thật và form đặt lịch hẹn trong 30 giây.',
                    'description' => "Được thiết kế riêng cho ngành Nha khoa, Spa, Thẩm mỹ và Phòng khám tư nhân đang chạy quảng cáo Google Ads / Facebook Ads.\n\nToàn bộ nút gọi hotline, nhắn Zalo và biểu mẫu đặt lịch hẹn được bố trí ở đúng điểm rơi thị giác giúp tăng tỷ lệ chuyển đổi từ 1,5x đến 2,5x so với website thông thường.",
                    'features' => [
                        'Hero thu hút + thanh cam kết bác sĩ chuyên khoa & chứng nhận',
                        'Khối so sánh kết quả dịch vụ & bảng giá trọn gói minh bạch',
                        'Form đặt lịch khám bắn thẳng thông báo về Telegram lễ tân',
                        'Tích hợp Google Maps chỉ đường & nút gọi nhanh trên di động',
                        'Điểm Google PageSpeed > 95/100 tối ưu chi phí thầu Ads',
                    ],
                    'tech_stack' => 'HTML5, Tailwind CSS, PHP 8.4, GA4, Meta Pixel',
                    'price_label' => 'Liên hệ báo giá',
                    'delivery_time' => '2 – 3 ngày',
                    'live_url' => '',
                    'thumbnail_url' => '/assets/demos/demo-landing.png',
                    'is_featured' => 1,
                    'sort_order' => 3,
                ],
                [
                    'title' => 'Vesta Arch — Website Doanh Nghiệp Kiến Trúc & Nội Thất',
                    'slug' => 'vesta-arch-website-kien-truc-noi-that',
                    'category' => 'corporate',
                    'tagline' => 'Trưng bày dự án công trình sang trọng, tôn vinh năng lực thiết kế thi công.',
                    'summary' => 'Website giới thiệu công ty chuẩn thương hiệu cao cấp với thư viện dự án lọc theo loại hình (Biệt thự, Căn hộ, Văn phòng), dự toán sơ bộ và Blog phong thủy/nội thất.',
                    'description' => "Vesta Arch tập trung tối đa vào không gian hình ảnh sắc nét, typography thanh lịch giúp khách hàng ngay lập tức cảm nhận sự chuyên nghiệp của doanh nghiệp.\n\nTích hợp trang quản trị dự án không giới hạn ảnh gallery và hệ thống Blog chuẩn SEO giúp doanh nghiệp lên top từ khóa thiết kế thi công tại địa phương.",
                    'features' => [
                        'Thư viện công trình đã thi công với bộ lọc hạng mục tức thì',
                        'Trang chi tiết dự án kèm ảnh full màn hình (Lightbox) & thông số diện tích',
                        'Khu vực hồ sơ năng lực, đối tác và quy trình thi công minh bạch',
                        'Chuyên mục Blog kiến thức chuẩn SEO Google kéo khách tự nhiên',
                        'Form yêu cầu khảo sát & báo giá nhanh qua Zalo / Telegram',
                    ],
                    'tech_stack' => 'PHP 8.4, Tailwind CSS, MySQL, Schema SEO',
                    'price_label' => 'Liên hệ báo giá',
                    'delivery_time' => '5 – 7 ngày',
                    'live_url' => '',
                    'thumbnail_url' => '/assets/demos/demo-corporate.png',
                    'is_featured' => 1,
                    'sort_order' => 4,
                ],
                [
                    'title' => 'Skyline Realty — Cổng Thông Tin Bất Động Sản & Dự Án',
                    'slug' => 'skyline-realty-website-bat-dong-san',
                    'category' => 'corporate',
                    'tagline' => 'Tìm kiếm dự án theo khu vực, khoảng giá, diện tích & nhận bảng hàng nhanh.',
                    'summary' => 'Website chuyên nghiệp cho sàn môi giới hoặc cá nhân bán dự án bất động sản với bộ lọc thông minh, bảng tính trả góp ngân hàng và đăng tin dự án dễ dàng.',
                    'description' => "Giúp đội ngũ kinh doanh bất động sản xây dựng kênh thu thập khách hàng chủ động thay vì phụ thuộc hoàn toàn vào các sàn đăng tin tốn phí.\n\nHỗ trợ trình bày mặt bằng tầng, tiện ích dự án, tiến độ thanh toán và form tải bảng giá tự động gửi về Telegram nhân viên tư vấn.",
                    'features' => [
                        'Bộ lọc bất động sản theo khu vực, loại hình, mức giá',
                        'Trang chi tiết dự án kèm bản đồ vị trí, mặt bằng & chính sách bán hàng',
                        'Form tải bảng giá / đăng ký xem nhà mẫu tức thì',
                        'Quản trị danh sách tin đăng & phân loại dự án nổi bật',
                        'Chuẩn SEO tiêu đề, mô tả & ảnh chia sẻ Facebook/Zalo đẹp mắt',
                    ],
                    'tech_stack' => 'PHP 8.4, Tailwind CSS, MySQL, Open Graph',
                    'price_label' => 'Liên hệ báo giá',
                    'delivery_time' => '6 – 8 ngày',
                    'live_url' => '',
                    'thumbnail_url' => '/assets/demos/demo-realestate.png',
                    'is_featured' => 1,
                    'sort_order' => 5,
                ],
                [
                    'title' => 'BookFlow Pro — Hệ Thống Đặt Lịch & Quản Lý Khách Hàng',
                    'slug' => 'bookflow-pro-he-thong-dat-lich-quan-ly',
                    'category' => 'saas',
                    'tagline' => 'Đặt lịch trực tuyến theo khung giờ, tự động nhắc lịch và quản lý doanh thu.',
                    'summary' => 'Ứng dụng web dành cho trung tâm đào tạo, salon, phòng khám hoặc dịch vụ tư vấn cần quản lý lịch hẹn, phân công nhân sự và theo dõi báo cáo thời gian thực.',
                    'description' => "BookFlow Pro số hóa toàn bộ quy trình tiếp nhận lịch hẹn: khách hàng chọn dịch vụ, chọn khung giờ trống ngay trên web mà không cần gọi điện chờ đợi.\n\nQuản lý dễ dàng theo dõi lịch trong ngày, trạng thái đã xác nhận/hoàn thành và thống kê doanh thu theo tuần, tháng trực tiếp trên Dashboard.",
                    'features' => [
                        'Lịch đặt hẹn theo khung giờ thực tế, tự chặn khung giờ đã kín',
                        'Thông báo lịch hẹn mới lập tức qua Telegram & Email',
                        'Dashboard quản trị khách hàng, lịch sử dịch vụ & báo cáo doanh thu',
                        'Phân quyền Quản trị viên & Nhân viên vận hành rõ ràng',
                        'Sao lưu dữ liệu định kỳ, bảo mật phiên đăng nhập chuẩn doanh nghiệp',
                    ],
                    'tech_stack' => 'Laravel / PHP 8.4, MySQL, Tailwind CSS, REST API',
                    'price_label' => 'Liên hệ báo giá',
                    'delivery_time' => '14 – 21 ngày',
                    'live_url' => '',
                    'thumbnail_url' => '/assets/demos/demo-booking.png',
                    'is_featured' => 1,
                    'sort_order' => 6,
                ],
            ];

            $stmt = $pdo->prepare('
                INSERT INTO demos (
                    title, slug, category, tagline, summary, description, features_json,
                    tech_stack, price_label, delivery_time, live_url, thumbnail_url, gallery_json,
                    is_featured, is_published, sort_order, views_count, created_at, updated_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?, 0, ?, ?)
            ');
            foreach ($demos as $d) {
                $stmt->execute([
                    $d['title'],
                    $d['slug'],
                    $d['category'],
                    $d['tagline'],
                    $d['summary'],
                    $d['description'],
                    json_encode($d['features'], JSON_UNESCAPED_UNICODE),
                    $d['tech_stack'],
                    $d['price_label'],
                    $d['delivery_time'],
                    $d['live_url'],
                    $d['thumbnail_url'],
                    json_encode([], JSON_UNESCAPED_UNICODE),
                    $d['is_featured'],
                    $d['sort_order'],
                    $now,
                    $now,
                ]);
            }
        }

        // Seed 3 SEO blog posts if empty
        $postCount = (int) $pdo->query('SELECT COUNT(*) FROM posts')->fetchColumn();
        if ($postCount === 0) {
            $posts = [
                [
                    'title' => '5 Yếu Tố Giúp Website Bán Hàng Tăng Tỷ Lệ Chốt Đơn Gấp Đôi Trong Năm 2026',
                    'slug' => '5-yeu-to-giup-website-ban-hang-tang-ty-le-chot-don',
                    'category' => 'Kinh nghiệm thiết kế',
                    'excerpt' => 'Không phải cứ làm website thật nhiều hiệu ứng là bán được hàng. Dưới đây là 5 yếu tố kỹ thuật và trải nghiệm thực tế quyết định khách có để lại SĐT hay thoát trang sau 3 giây.',
                    'content' => "Rất nhiều chủ shop đầu tư làm website nhưng chạy quảng cáo vẫn không ra đơn. Qua kinh nghiệm triển khai thực tế, 90% nguyên nhân nằm ở 5 điểm cốt lõi sau:\n\n1. Tốc độ tải trang trên mạng 4G di động\nNếu trang web mất hơn 3 giây mới hiện hình ảnh sản phẩm, hơn 50% khách từ quảng cáo Facebook/TikTok sẽ bấm nút quay lại trước khi kịp đọc giá. Việc nén ảnh WebP tự động và dùng Cloudflare CDN là bắt buộc.\n\n2. Bố cục rõ ràng trên màn hình điện thoại\nHơn 80% người mua sắm tại Việt Nam truy cập bằng smartphone. Giá tiền, lợi ích nổi bật và nút gọi Zalo/Đặt mua cần hiển thị ngay trong vùng nhìn đầu tiên.\n\n3. Thông tin uy tín & chính sách minh bạch\nKhách hàng chỉ chuyển khoản hoặc để lại thông tin khi thấy rõ địa chỉ, chính sách bảo hành, quy trình làm việc và sản phẩm mẫu thực tế.\n\n4. Kênh chốt đơn thuận tiện nhất với thói quen khách Việt\nBên cạnh giỏ hàng truyền thống, nút bấm sang Zalo/Telegram hoặc form điền tên + SĐT ngắn gọn (tối đa 3 trường) luôn mang lại tỷ lệ chuyển đổi cao nhất.\n\n5. Theo dõi dữ liệu bằng Google Analytics 4\nKhông đo lường được khách bấm vào đâu và rời đi ở bước nào thì không thể tối ưu quảng cáo. Tại SyncViet, mọi website bàn giao đều được gắn sẵn GA4, Sitemap XML và Google Search Console hoàn chỉnh.",
                    'cover_url' => '/assets/demos/demo-ecommerce.png',
                ],
                [
                    'title' => 'Nên Chọn Landing Page Hay Website Đầy Đủ Khi Mới Bắt Đầu Kinh Doanh?',
                    'slug' => 'nen-chon-landing-page-hay-website-day-du',
                    'category' => 'Tư vấn giải pháp',
                    'excerpt' => 'So sánh chi phí, thời gian triển khai và hiệu quả thực tế giữa Landing Page chạy Ads với Website doanh nghiệp/bán hàng chuẩn SEO để bạn đầu tư đúng ngân sách.',
                    'content' => "Đây là câu hỏi phổ biến nhất của chủ shop và startup khi mới bắt đầu xây kênh bán hàng online. Câu trả lời phụ thuộc trực tiếp vào mục tiêu ngắn hạn của bạn:\n\nKhi nào nên làm Landing Page?\n• Bạn chỉ tập trung bán 1–3 sản phẩm hoặc 1 gói dịch vụ chủ lực.\n• Nguồn khách chính đến từ chạy quảng cáo Facebook, TikTok hoặc Google Ads.\n• Cần ra mắt nhanh trong 2–3 ngày để test thị trường ngay.\n\nKhi nào nên đầu tư Website Doanh Nghiệp / Bán Hàng?\n• Bạn có nhiều danh mục sản phẩm/dịch vụ cần trình bày bài bản.\n• Muốn xây dựng thương hiệu lâu dài và kéo khách miễn phí bền vững từ SEO Google.\n• Cần trang quản trị để tự đăng bài viết, cập nhật dự án, danh mục hàng tuần.\n\nLời khuyên từ SyncViet: Nếu muốn triển khai gọn nhẹ, bạn có thể bắt đầu bằng một Landing Page hoặc Website chuẩn cấu trúc cốt lõi, sau đó mở rộng thêm tính năng khi hoạt động kinh doanh tăng trưởng.",
                    'cover_url' => '/assets/demos/demo-landing.png',
                ],
                [
                    'title' => 'Checklist SEO Kỹ Thuật Bắt Buộc Phải Có Trước Khi Đưa Website Lên Google',
                    'slug' => 'checklist-seo-ky-thuat-truoc-khi-dua-website-len-google',
                    'category' => 'SEO & Tăng trưởng',
                    'excerpt' => 'Danh sách 7 hạng mục SEO kỹ thuật giúp Google nhanh chóng lập chỉ mục website mới và tạo nền tảng vững chắc để lên top từ khóa ngành.',
                    'content' => "Rất nhiều website làm xong nhiều tháng vẫn không xuất hiện trên Google chỉ vì thiếu các thiết lập kỹ thuật cơ bản. Trước khi bàn giao cho khách hàng, SyncViet luôn kiểm tra đủ 7 hạng mục sau:\n\n1. Chứng chỉ HTTPS (SSL) & chuyển hướng tên miền chuẩn (Canonical)\nĐảm bảo chỉ có một phiên bản duy nhất (ví dụ https://tenmien.com) để không bị trùng lặp nội dung.\n\n2. File robots.txt & Sitemap XML tự động cập nhật\nMỗi khi bạn đăng dự án mới hoặc bài viết mới, Sitemap phải tự động đưa link mới vào để bot Google quét ngay.\n\n3. Cấu trúc thẻ tiêu đề H1, H2, Meta Title và Meta Description duy nhất cho từng trang.\n\n4. Tối ưu ảnh WebP và thuộc tính Alt mô tả nội dung hình ảnh.\n\n5. Dữ liệu có cấu trúc (JSON-LD Schema) cho Doanh nghiệp, Dịch vụ và Bài viết.\n\n6. Xác minh Google Search Console và gửi Sitemap ngay ngày đầu vận hành.\n\n7. Gắn Google Analytics 4 để theo dõi lưu lượng truy cập thực tế và hành vi người dùng.",
                    'cover_url' => '/assets/demos/demo-corporate.png',
                ],
            ];

            $stmt = $pdo->prepare('
                INSERT INTO posts (title, slug, category, excerpt, content, cover_url, is_published, views_count, published_at, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, ?, 1, 0, ?, ?, ?)
            ');
            foreach ($posts as $post) {
                $stmt->execute([
                    $post['title'],
                    $post['slug'],
                    $post['category'],
                    $post['excerpt'],
                    $post['content'],
                    $post['cover_url'],
                    $now,
                    $now,
                    $now,
                ]);
            }
        }
        // Ensure industries table & default 17 industries are ready
        Industries::ensureSchema(true);
        Contracts::ensureSchema();
        TwoFactor::ensureSchema();
        Performance::ensureOptimizedSchema(true);
    }
}
