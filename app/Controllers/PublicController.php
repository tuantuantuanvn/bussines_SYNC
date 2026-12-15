<?php

declare(strict_types=1);

namespace SyncViet\Controllers;

use SyncViet\Database;
use SyncViet\Helpers;
use SyncViet\Settings;

final class PublicController
{
    public function home(): void
    {
        $pdo = Database::pdo();
        $demos = $pdo->query('SELECT * FROM demos WHERE is_published = 1 ORDER BY is_featured DESC, sort_order ASC, id DESC LIMIT 12')->fetchAll();
        Helpers::syncInstalledLiveDemos($demos);
        foreach ($demos as &$d) {
            $d['title'] = Helpers::vietnamizePublicText((string) ($d['title'] ?? ''));
            $d['tagline'] = Helpers::vietnamizePublicText((string) ($d['tagline'] ?? ''));
            $d['summary'] = Helpers::vietnamizePublicText((string) ($d['summary'] ?? ''));
        }
        unset($d);
        $packages = $pdo->query('SELECT * FROM packages WHERE is_active = 1 ORDER BY sort_order ASC, id ASC')->fetchAll();
        foreach ($packages as &$pkg) {
            $pkg['name'] = Helpers::vietnamizePublicText((string) ($pkg['name'] ?? ''));
            $pkg['badge'] = Helpers::vietnamizePublicText((string) ($pkg['badge'] ?? ''));
            $pkg['billing_note'] = Helpers::vietnamizePublicText((string) ($pkg['billing_note'] ?? ''));
            $pkg['description'] = Helpers::vietnamizePublicText((string) ($pkg['description'] ?? ''));
            $feats = Helpers::decodeStringList((string) ($pkg['features_json'] ?? ''));
            $pkg['features_json'] = json_encode(array_map([Helpers::class, 'vietnamizePublicText'], $feats), JSON_UNESCAPED_UNICODE);
        }
        unset($pkg);
        $posts = $pdo->query('SELECT * FROM posts WHERE is_published = 1 ORDER BY published_at DESC, id DESC LIMIT 3')->fetchAll();
        foreach ($posts as &$p) {
            $p['title'] = Helpers::vietnamizePublicText((string) ($p['title'] ?? ''));
            $p['category'] = Helpers::vietnamizePublicText((string) ($p['category'] ?? ''));
            $p['excerpt'] = Helpers::scrubPublicPriceText((string) ($p['excerpt'] ?? ''));
        }
        unset($p);

        $totalDemos = (int) $pdo->query('SELECT COUNT(*) FROM demos WHERE is_published = 1')->fetchColumn();

        $this->render('public/home', [
            'seoTitle' => Settings::get('site_name', 'SyncViet').' — '.Helpers::vietnamizePublicText(Settings::get('site_tagline', 'Thiết kế Trang web Chuyên Nghiệp')),
            'seoDesc' => Helpers::vietnamizePublicText(Settings::get('site_description')),
            'canonical' => Helpers::baseUrl().'/',
            'activeNav' => 'home',
            'demos' => $demos,
            'totalDemos' => $totalDemos,
            'packages' => $packages,
            'posts' => $posts,
            'preselectedDemo' => trim((string) ($_GET['demo'] ?? '')),
            'preselectedPackage' => trim((string) ($_GET['goi'] ?? '')),
        ]);
    }

    public function demos(): void
    {
        $pdo = Database::pdo();
        $category = trim((string) ($_GET['cat'] ?? 'all'));
        $q = trim((string) ($_GET['q'] ?? ''));
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = 12;

        $where = ['is_published = 1'];
        $params = [];

        if ($category !== '' && $category !== 'all' && array_key_exists($category, Helpers::demoCategories())) {
            $where[] = 'category = ?';
            $params[] = $category;
        } else {
            $category = 'all';
        }

        if ($q !== '') {
            $where[] = '(title LIKE ? OR tagline LIKE ? OR summary LIKE ? OR tech_stack LIKE ?)';
            $like = '%'.$q.'%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $whereSql = implode(' AND ', $where);
        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM demos WHERE {$whereSql}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();
        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = min($page, $lastPage);
        $offset = ($page - 1) * $perPage;

        $stmt = $pdo->prepare("SELECT * FROM demos WHERE {$whereSql} ORDER BY is_featured DESC, sort_order ASC, id DESC LIMIT {$perPage} OFFSET {$offset}");
        $stmt->execute($params);
        $demos = $stmt->fetchAll();
        Helpers::syncInstalledLiveDemos($demos);
        foreach ($demos as &$d) {
            $d['title'] = Helpers::vietnamizePublicText((string) ($d['title'] ?? ''));
            $d['tagline'] = Helpers::vietnamizePublicText((string) ($d['tagline'] ?? ''));
            $d['summary'] = Helpers::vietnamizePublicText((string) ($d['summary'] ?? ''));
        }
        unset($d);

        $this->render('public/demos', [
            'seoTitle' => 'Kho Giao Diện Mẫu Thực Tế — '.Settings::get('site_name', 'SyncViet'),
            'seoDesc' => 'Khám phá kho mẫu trang web bán hàng, trang đích quảng cáo, doanh nghiệp và hệ thống quản lý thực tế được thiết kế bởi SyncViet.',
            'canonical' => Helpers::baseUrl().'/demo',
            'activeNav' => 'demos',
            'demos' => $demos,
            'category' => $category,
            'q' => $q,
            'page' => $page,
            'lastPage' => $lastPage,
            'total' => $total,
        ]);
    }

    public function demoShow(string $slug): void
    {
        $pdo = Database::pdo();
        $stmt = $pdo->prepare('SELECT * FROM demos WHERE slug = ? AND is_published = 1 LIMIT 1');
        $stmt->execute([$slug]);
        $demo = $stmt->fetch();

        if (! $demo) {
            $this->notFound();

            return;
        }
        Helpers::syncInstalledLiveDemo($demo);
        $demo['title'] = Helpers::vietnamizePublicText((string) ($demo['title'] ?? ''));
        $demo['tagline'] = Helpers::vietnamizePublicText((string) ($demo['tagline'] ?? ''));
        $demo['summary'] = Helpers::vietnamizePublicText((string) ($demo['summary'] ?? ''));
        $demo['description'] = Helpers::vietnamizePublicText((string) ($demo['description'] ?? ''));
        $demo['tech_stack'] = Helpers::vietnamizePublicText((string) ($demo['tech_stack'] ?? ''));
        $demoFeats = Helpers::decodeStringList((string) ($demo['features_json'] ?? ''));
        $demo['features_json'] = json_encode(array_map([Helpers::class, 'vietnamizePublicText'], $demoFeats), JSON_UNESCAPED_UNICODE);

        // Increment view counter cleanly
        $pdo->prepare('UPDATE demos SET views_count = views_count + 1 WHERE id = ?')->execute([(int) $demo['id']]);
        $demo['views_count'] = (int) $demo['views_count'] + 1;

        $relatedStmt = $pdo->prepare('SELECT * FROM demos WHERE is_published = 1 AND id != ? ORDER BY (category = ?) DESC, sort_order ASC, id DESC LIMIT 3');
        $relatedStmt->execute([(int) $demo['id'], (string) $demo['category']]);
        $related = $relatedStmt->fetchAll();
        Helpers::syncInstalledLiveDemos($related);
        foreach ($related as &$r) {
            $r['title'] = Helpers::vietnamizePublicText((string) ($r['title'] ?? ''));
        }
        unset($r);

        $media = Helpers::demoMedia($demo);

        $this->render('public/demo_show', [
            'seoTitle' => (string) $demo['title'].' — Mẫu giao diện '.Settings::get('site_name', 'SyncViet'),
            'seoDesc' => (string) $demo['summary'],
            'seoImage' => $media['og_img'],
            'canonical' => Helpers::baseUrl().'/demo/'.(string) $demo['slug'],
            'activeNav' => 'demos',
            'demo' => $demo,
            'related' => $related,
        ]);
    }

    public function preview(string $slug): void
    {
        $pdo = Database::pdo();
        $stmt = $pdo->prepare('SELECT * FROM demos WHERE slug = ? AND is_published = 1 LIMIT 1');
        $stmt->execute([$slug]);
        $demo = $stmt->fetch();

        if ($demo) {
            Helpers::syncInstalledLiveDemo($demo);
        }

        if (! $demo || trim((string) ($demo['live_url'] ?? '')) === '') {
            $this->notFound();

            return;
        }

        $settings = Settings::all();
        require SYNCVIET_APP.'/Views/public/preview.php';
    }

    public function blog(): void
    {
        $pdo = Database::pdo();
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = 9;

        $total = (int) $pdo->query('SELECT COUNT(*) FROM posts WHERE is_published = 1')->fetchColumn();
        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = min($page, $lastPage);
        $offset = ($page - 1) * $perPage;

        $posts = $pdo->query("SELECT * FROM posts WHERE is_published = 1 ORDER BY published_at DESC, id DESC LIMIT {$perPage} OFFSET {$offset}")->fetchAll();
        foreach ($posts as &$p) {
            $p['title'] = Helpers::vietnamizePublicText((string) ($p['title'] ?? ''));
            $p['category'] = Helpers::vietnamizePublicText((string) ($p['category'] ?? ''));
            $p['excerpt'] = Helpers::scrubPublicPriceText((string) ($p['excerpt'] ?? ''));
        }
        unset($p);

        $this->render('public/blog', [
            'seoTitle' => 'Kiến thức Thiết kế Trang web & Tối ưu tìm kiếm — '.Settings::get('site_name', 'SyncViet'),
            'seoDesc' => 'Chia sẻ kinh nghiệm xây dựng trang web bán hàng, tối ưu tốc độ tải trang, tìm kiếm Google và chuyển đổi quảng cáo hiệu quả.',
            'canonical' => Helpers::baseUrl().'/bai-viet',
            'activeNav' => 'blog',
            'posts' => $posts,
            'page' => $page,
            'lastPage' => $lastPage,
            'total' => $total,
        ]);
    }

    public function postShow(string $slug): void
    {
        $pdo = Database::pdo();
        $stmt = $pdo->prepare('SELECT * FROM posts WHERE slug = ? AND is_published = 1 LIMIT 1');
        $stmt->execute([$slug]);
        $post = $stmt->fetch();

        if (! $post) {
            $this->notFound();

            return;
        }

        $post['title'] = Helpers::vietnamizePublicText((string) ($post['title'] ?? ''));
        $post['category'] = Helpers::vietnamizePublicText((string) ($post['category'] ?? ''));
        $post['excerpt'] = Helpers::scrubPublicPriceText((string) ($post['excerpt'] ?? ''));
        $post['content'] = Helpers::scrubPublicPriceText((string) ($post['content'] ?? ''));

        $pdo->prepare('UPDATE posts SET views_count = views_count + 1 WHERE id = ?')->execute([(int) $post['id']]);
        $post['views_count'] = (int) $post['views_count'] + 1;

        $recentStmt = $pdo->prepare('SELECT * FROM posts WHERE is_published = 1 AND id != ? ORDER BY published_at DESC, id DESC LIMIT 3');
        $recentStmt->execute([(int) $post['id']]);
        $recent = $recentStmt->fetchAll();
        foreach ($recent as &$rp) {
            $rp['title'] = Helpers::vietnamizePublicText((string) ($rp['title'] ?? ''));
            $rp['category'] = Helpers::vietnamizePublicText((string) ($rp['category'] ?? ''));
        }
        unset($rp);

        $this->render('public/post_show', [
            'seoTitle' => (string) $post['title'].' — '.Settings::get('site_name', 'SyncViet'),
            'seoDesc' => (string) $post['excerpt'],
            'seoImage' => (string) ($post['cover_url'] ?? ''),
            'canonical' => Helpers::baseUrl().'/bai-viet/'.(string) $post['slug'],
            'activeNav' => 'blog',
            'post' => $post,
            'recent' => $recent,
        ]);
    }

    public function submitLead(): void
    {
        $backUrl = trim((string) ($_POST['return_to'] ?? '/#bao-gia'));
        if (! str_starts_with($backUrl, '/')) {
            $backUrl = '/#bao-gia';
        }

        if (! Helpers::verifyCsrf($_POST['_csrf'] ?? null)) {
            Helpers::flash('error', 'Phiên gửi yêu cầu đã hết hạn. Vui lòng thử lại.');
            Helpers::redirect($backUrl);
        }

        // Silent honeypot trap for bots
        if (trim((string) ($_POST['website_hp'] ?? '')) !== '') {
            Helpers::flash('success', 'Đã nhận thông tin! SyncViet sẽ liên hệ tư vấn cho bạn trong ít phút.');
            Helpers::redirect($backUrl);
        }

        $ip = Helpers::clientIp();
        if (! Helpers::hitRateLimit('lead:'.$ip, 5, 600)) {
            Helpers::flash('error', 'Bạn vừa gửi nhiều yêu cầu liên tiếp. Vui lòng đợi vài phút hoặc nhắn trực tiếp Zalo.');
            Helpers::redirect($backUrl);
        }

        $fullName = trim((string) ($_POST['full_name'] ?? ''));
        $phone = trim((string) ($_POST['phone'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $service = trim((string) ($_POST['service_interest'] ?? ''));
        $demoSlug = trim((string) ($_POST['demo_slug'] ?? ''));
        $budget = trim((string) ($_POST['budget'] ?? ''));
        $message = trim((string) ($_POST['message'] ?? ''));

        if ($fullName === '' || mb_strlen($fullName) > 140) {
            Helpers::flash('error', 'Vui lòng nhập họ tên của bạn.');
            Helpers::redirect($backUrl);
        }

        if ($phone === '' || mb_strlen($phone) < 8 || mb_strlen($phone) > 60) {
            Helpers::flash('error', 'Vui lòng nhập số điện thoại hoặc Zalo hợp lệ để SyncViet liên hệ.');
            Helpers::redirect($backUrl);
        }

        if ($email !== '' && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Helpers::flash('error', 'Địa chỉ thư điện tử chưa đúng định dạng.');
            Helpers::redirect($backUrl);
        }

        $now = date('Y-m-d H:i:s');
        $pdo = Database::pdo();
        $stmt = $pdo->prepare('
            INSERT INTO leads (full_name, phone, email, service_interest, demo_slug, budget, message, status, ip_address, source_url, created_at, updated_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ');
        $stmt->execute([
            $fullName,
            $phone,
            $email !== '' ? $email : null,
            $service !== '' ? mb_substr($service, 0, 180) : null,
            $demoSlug !== '' ? mb_substr($demoSlug, 0, 220) : null,
            $budget !== '' ? mb_substr($budget, 0, 80) : null,
            $message !== '' ? mb_substr($message, 0, 2000) : null,
            'new',
            $ip,
            $backUrl,
            $now,
            $now,
        ]);

        // Instant Telegram alert to agency owner
        $tgLines = [
            '🚀 <b>KHÁCH HÀNG MỚI TỪ SYNCVIET.COM</b>',
            '• <b>Họ tên:</b> '.Helpers::e($fullName),
            '• <b>SĐT / Zalo:</b> <code>'.Helpers::e($phone).'</code>',
        ];
        if ($email !== '') {
            $tgLines[] = '• <b>Thư điện tử:</b> '.Helpers::e($email);
        }
        if ($service !== '') {
            $tgLines[] = '• <b>Quan tâm:</b> '.Helpers::e($service);
        }
        if ($demoSlug !== '') {
            $tgLines[] = '• <b>Mẫu giao diện:</b> '.Helpers::e($demoSlug);
        }
        if ($budget !== '') {
            $tgLines[] = '• <b>Ngân sách:</b> '.Helpers::e($budget);
        }
        if ($message !== '') {
            $tgLines[] = '• <b>Yêu cầu:</b> '.Helpers::e(mb_substr($message, 0, 400));
        }
        $tgLines[] = '👉 <a href="'.Helpers::e(Helpers::baseUrl().'/admin/leads').'">Mở trang quản lý khách hàng</a>';

        Helpers::sendTelegramNotification(implode("\n", $tgLines));

        Helpers::flash('success', 'Gửi yêu cầu thành công! Đội ngũ SyncViet sẽ liên hệ qua Zalo/SĐT của bạn trong vòng 15 phút.');
        Helpers::redirect($backUrl);
    }

    public function sitemap(): void
    {
        $base = Helpers::baseUrl();
        $pdo = Database::pdo();
        $demos = $pdo->query('SELECT slug, updated_at FROM demos WHERE is_published = 1 ORDER BY id DESC')->fetchAll();
        $posts = $pdo->query('SELECT slug, updated_at FROM posts WHERE is_published = 1 ORDER BY id DESC')->fetchAll();

        header('Content-Type: application/xml; charset=UTF-8');
        echo '<?xml version="1.0" encoding="UTF-8"?>'."\n";
        echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";

        $staticUrls = [
            ['loc' => $base.'/', 'priority' => '1.0', 'freq' => 'daily'],
            ['loc' => $base.'/demo', 'priority' => '0.9', 'freq' => 'daily'],
            ['loc' => $base.'/bai-viet', 'priority' => '0.8', 'freq' => 'weekly'],
        ];
        foreach ($staticUrls as $u) {
            echo "  <url>\n";
            echo '    <loc>'.Helpers::e($u['loc'])."</loc>\n";
            echo '    <changefreq>'.$u['freq']."</changefreq>\n";
            echo '    <priority>'.$u['priority']."</priority>\n";
            echo "  </url>\n";
        }

        foreach ($demos as $d) {
            $lastmod = date('Y-m-d', strtotime((string) $d['updated_at']) ?: time());
            echo "  <url>\n";
            echo '    <loc>'.Helpers::e($base.'/demo/'.$d['slug'])."</loc>\n";
            echo "    <lastmod>{$lastmod}</lastmod>\n";
            echo "    <changefreq>weekly</changefreq>\n";
            echo "    <priority>0.85</priority>\n";
            echo "  </url>\n";
        }

        foreach ($posts as $p) {
            $lastmod = date('Y-m-d', strtotime((string) $p['updated_at']) ?: time());
            echo "  <url>\n";
            echo '    <loc>'.Helpers::e($base.'/bai-viet/'.$p['slug'])."</loc>\n";
            echo "    <lastmod>{$lastmod}</lastmod>\n";
            echo "    <changefreq>monthly</changefreq>\n";
            echo "    <priority>0.75</priority>\n";
            echo "  </url>\n";
        }

        echo "</urlset>\n";
    }

    public function robots(): void
    {
        $base = Helpers::baseUrl();
        header('Content-Type: text/plain; charset=UTF-8');
        echo "User-agent: *\n";
        echo "Allow: /\n";
        echo "Disallow: /admin\n";
        echo "Disallow: /admin/\n";
        echo "Disallow: /preview/\n\n";
        echo "Sitemap: {$base}/sitemap.xml\n";
    }

    public function notFound(): void
    {
        http_response_code(404);
        $this->render('public/not_found', [
            'seoTitle' => 'Không tìm thấy trang (404) — '.Settings::get('site_name', 'SyncViet'),
            'seoDesc' => 'Trang bạn tìm kiếm không tồn tại.',
            'canonical' => Helpers::baseUrl().'/',
            'activeNav' => '',
            'noindex' => true,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function render(string $view, array $data = []): void
    {
        $settings = Settings::all();
        $flash = Helpers::pullFlash();
        $csrf = Helpers::csrfToken();
        $baseUrl = Helpers::baseUrl();
        extract($data, EXTR_SKIP);

        ob_start();
        require SYNCVIET_APP.'/Views/'.$view.'.php';
        $content = (string) ob_get_clean();

        require SYNCVIET_APP.'/Views/layout_public.php';
    }
}
