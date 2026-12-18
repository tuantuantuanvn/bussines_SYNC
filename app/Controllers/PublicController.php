<?php

declare(strict_types=1);

namespace SyncViet\Controllers;

use SyncViet\Database;
use SyncViet\Helpers;
use SyncViet\Industries;
use SyncViet\Seo;
use SyncViet\Settings;

final class PublicController
{
    public function home(): void
    {
        Industries::ensureSchema();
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
            'seoPage' => 'home',
            'seoTitle' => Settings::get('site_name', 'SyncViet').' — '.Helpers::vietnamizePublicText(Settings::get('site_tagline', 'Thiết kế Trang web Chuyên Nghiệp')),
            'seoDesc' => Helpers::vietnamizePublicText(Settings::get('site_description')),
            'canonical' => Helpers::baseUrl().'/',
            'activeNav' => 'home',
            'demos' => $demos,
            'totalDemos' => $totalDemos,
            'industries' => Industries::all(true),
            'industryMap' => Industries::map(false),
            'packages' => $packages,
            'posts' => $posts,
            'preselectedDemo' => trim((string) ($_GET['demo'] ?? '')),
            'preselectedPackage' => trim((string) ($_GET['goi'] ?? '')),
        ]);
    }

    public function demos(): void
    {
        Industries::ensureSchema();
        $pdo = Database::pdo();
        $category = trim((string) ($_GET['cat'] ?? 'all'));
        $industry = trim((string) ($_GET['industry'] ?? 'all'));
        $price = trim((string) ($_GET['price'] ?? 'all'));
        $q = trim((string) ($_GET['q'] ?? ''));
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = 12;

        $activeIndustries = Industries::all(true);
        $industryMap = Industries::map(false);
        $validPrices = array_column(Helpers::demoPriceFilterOptions(), 'key');
        if (! in_array($price, $validPrices, true)) {
            $price = 'all';
        }

        $where = ['is_published = 1'];
        $params = [];

        if ($category !== '' && $category !== 'all' && array_key_exists($category, Helpers::demoCategories())) {
            $where[] = 'category = ?';
            $params[] = $category;
        } else {
            $category = 'all';
        }

        if ($industry !== '' && $industry !== 'all' && array_key_exists($industry, $industryMap)) {
            $where[] = 'industry_slug = ?';
            $params[] = $industry;
        } else {
            $industry = 'all';
        }

        if ($q !== '') {
            $matchingIndustrySlugs = [];
            $qLower = mb_strtolower($q, 'UTF-8');
            foreach ($industryMap as $iSlug => $iName) {
                if (mb_stripos($iName, $qLower, 0, 'UTF-8') !== false) {
                    $matchingIndustrySlugs[] = $iSlug;
                }
            }
            $like = '%'.$q.'%';
            if ($matchingIndustrySlugs !== []) {
                $placeholders = implode(', ', array_fill(0, count($matchingIndustrySlugs), '?'));
                $where[] = "(title LIKE ? OR tagline LIKE ? OR summary LIKE ? OR tech_stack LIKE ? OR industry_slug IN ({$placeholders}))";
                $params[] = $like;
                $params[] = $like;
                $params[] = $like;
                $params[] = $like;
                foreach ($matchingIndustrySlugs as $ms) {
                    $params[] = $ms;
                }
            } else {
                $where[] = '(title LIKE ? OR tagline LIKE ? OR summary LIKE ? OR tech_stack LIKE ?)';
                $params[] = $like;
                $params[] = $like;
                $params[] = $like;
                $params[] = $like;
            }
        }

        $whereSql = implode(' AND ', $where);
        $stmt = $pdo->prepare("SELECT * FROM demos WHERE {$whereSql} ORDER BY is_featured DESC, sort_order ASC, id DESC");
        $stmt->execute($params);
        $allMatching = $stmt->fetchAll();

        // Apply price filter or price sort cleanly using parsed numeric VNĐ bounds
        if ($price !== 'all') {
            if (in_array($price, ['under-1m', '1m-3m', 'over-3m', 'contact'], true)) {
                $allMatching = array_values(array_filter($allMatching, static function (array $row) use ($price): bool {
                    $amt = Helpers::extractPriceAmount((string) ($row['price_label'] ?? ''));

                    return match ($price) {
                        'under-1m' => $amt !== null && $amt < 1_000_000,
                        '1m-3m' => $amt !== null && $amt >= 1_000_000 && $amt <= 3_000_000,
                        'over-3m' => $amt !== null && $amt > 3_000_000,
                        'contact' => $amt === null,
                        default => true,
                    };
                }));
            } elseif ($price === 'asc' || $price === 'desc') {
                usort($allMatching, static function (array $a, array $b) use ($price): int {
                    $pa = Helpers::extractPriceAmount((string) ($a['price_label'] ?? ''));
                    $pb = Helpers::extractPriceAmount((string) ($b['price_label'] ?? ''));
                    if ($pa === null && $pb === null) {
                        return 0;
                    }
                    if ($pa === null) {
                        return 1; // Keep "Liên hệ báo giá" at the end
                    }
                    if ($pb === null) {
                        return -1;
                    }

                    return $price === 'asc' ? ($pa <=> $pb) : ($pb <=> $pa);
                });
            }
        }

        $total = count($allMatching);
        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = min($page, $lastPage);
        $offset = ($page - 1) * $perPage;
        $demos = array_slice($allMatching, $offset, $perPage);

        Helpers::syncInstalledLiveDemos($demos);
        foreach ($demos as &$d) {
            $d['title'] = Helpers::vietnamizePublicText((string) ($d['title'] ?? ''));
            $d['tagline'] = Helpers::vietnamizePublicText((string) ($d['tagline'] ?? ''));
            $d['summary'] = Helpers::vietnamizePublicText((string) ($d['summary'] ?? ''));
        }
        unset($d);

        $catCounts = ['all' => 0];
        $catRows = $pdo->query('SELECT category, COUNT(*) AS cnt FROM demos WHERE is_published = 1 GROUP BY category')->fetchAll();
        foreach ($catRows as $cr) {
            $cKey = (string) ($cr['category'] ?? '');
            $cNum = (int) ($cr['cnt'] ?? 0);
            $catCounts[$cKey] = $cNum;
            $catCounts['all'] += $cNum;
        }

        $indCounts = ['all' => $catCounts['all']];
        $indRows = $pdo->query("SELECT industry_slug, COUNT(*) AS cnt FROM demos WHERE is_published = 1 AND industry_slug IS NOT NULL AND industry_slug != '' GROUP BY industry_slug")->fetchAll();
        foreach ($indRows as $ir) {
            $iKey = (string) ($ir['industry_slug'] ?? '');
            if ($iKey !== '') {
                $indCounts[$iKey] = (int) ($ir['cnt'] ?? 0);
            }
        }

        $this->render('public/demos', [
            'seoPage' => 'demos',
            'seoTitle' => 'Kho Giao Diện Mẫu Thực Tế — '.Settings::get('site_name', 'SyncViet'),
            'seoDesc' => 'Khám phá kho mẫu trang web bán hàng, trang đích quảng cáo, doanh nghiệp và hệ thống quản lý thực tế được thiết kế bởi SyncViet.',
            'canonical' => Helpers::baseUrl().'/demo',
            'activeNav' => 'demos',
            'demos' => $demos,
            'category' => $category,
            'industry' => $industry,
            'industries' => $activeIndustries,
            'industryMap' => $industryMap,
            'industryCounts' => $indCounts,
            'price' => $price,
            'categoryCounts' => $catCounts,
            'q' => $q,
            'page' => $page,
            'lastPage' => $lastPage,
            'total' => $total,
        ]);
    }

    public function demoShow(string $slug): void
    {
        Industries::ensureSchema();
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

        $demoIndSlug = trim((string) ($demo['industry_slug'] ?? ''));
        if ($demoIndSlug !== '') {
            $relatedStmt = $pdo->prepare('SELECT * FROM demos WHERE is_published = 1 AND id != ? ORDER BY (industry_slug = ?) DESC, (category = ?) DESC, sort_order ASC, id DESC LIMIT 3');
            $relatedStmt->execute([(int) $demo['id'], $demoIndSlug, (string) $demo['category']]);
        } else {
            $relatedStmt = $pdo->prepare('SELECT * FROM demos WHERE is_published = 1 AND id != ? ORDER BY (category = ?) DESC, sort_order ASC, id DESC LIMIT 3');
            $relatedStmt->execute([(int) $demo['id'], (string) $demo['category']]);
        }
        $related = $relatedStmt->fetchAll();
        Helpers::syncInstalledLiveDemos($related);
        foreach ($related as &$r) {
            $r['title'] = Helpers::vietnamizePublicText((string) ($r['title'] ?? ''));
        }
        unset($r);

        $media = Helpers::demoMedia($demo);

        $this->render('public/demo_show', [
            'seoPage' => 'demo_show',
            'seoTitle' => (string) $demo['title'].' — Mẫu giao diện '.Settings::get('site_name', 'SyncViet'),
            'seoDesc' => (string) $demo['summary'],
            'seoImage' => $media['og_img'],
            'canonical' => Helpers::baseUrl().'/demo/'.(string) $demo['slug'],
            'activeNav' => 'demos',
            'demo' => $demo,
            'industryMap' => Industries::map(false),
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

        header('X-Robots-Tag: noindex, nofollow');
        $settings = Settings::all();
        require SYNCVIET_APP.'/Views/public/preview.php';
    }

    public function blog(): void
    {
        $pdo = Database::pdo();
        $category = trim((string) ($_GET['cat'] ?? 'all'));
        $q = trim((string) ($_GET['q'] ?? ''));
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = 9;

        // Collect all published categories with counts
        $rawCats = $pdo->query('SELECT category, COUNT(*) AS cnt FROM posts WHERE is_published = 1 GROUP BY category ORDER BY cnt DESC, category ASC')->fetchAll();
        $catCounts = ['all' => 0];
        $blogCategories = [];
        foreach ($rawCats as $cr) {
            $rawName = trim((string) ($cr['category'] ?? ''));
            $cnt = (int) ($cr['cnt'] ?? 0);
            $catCounts['all'] += $cnt;
            if ($rawName !== '') {
                $blogCategories[$rawName] = Helpers::vietnamizePublicText($rawName);
                $catCounts[$rawName] = $cnt;
            }
        }

        $where = ['is_published = 1'];
        $params = [];
        if ($category !== '' && $category !== 'all' && isset($blogCategories[$category])) {
            $where[] = 'category = ?';
            $params[] = $category;
        } else {
            $category = 'all';
        }
        if ($q !== '') {
            $where[] = '(title LIKE ? OR excerpt LIKE ? OR category LIKE ?)';
            $like = '%'.$q.'%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $whereSql = implode(' AND ', $where);
        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM posts WHERE {$whereSql}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();
        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = min($page, $lastPage);
        $offset = ($page - 1) * $perPage;

        $stmt = $pdo->prepare("SELECT * FROM posts WHERE {$whereSql} ORDER BY published_at DESC, id DESC LIMIT {$perPage} OFFSET {$offset}");
        $stmt->execute($params);
        $posts = $stmt->fetchAll();
        foreach ($posts as &$p) {
            $p['title'] = Helpers::vietnamizePublicText((string) ($p['title'] ?? ''));
            $p['category'] = Helpers::vietnamizePublicText((string) ($p['category'] ?? ''));
            $p['excerpt'] = Helpers::scrubPublicPriceText((string) ($p['excerpt'] ?? ''));
        }
        unset($p);

        $this->render('public/blog', [
            'seoPage' => 'blog',
            'seoTitle' => 'Kiến thức Thiết kế Trang web & Tối ưu tìm kiếm — '.Settings::get('site_name', 'SyncViet'),
            'seoDesc' => 'Chia sẻ kinh nghiệm xây dựng trang web bán hàng, tối ưu tốc độ tải trang, tìm kiếm Google và chuyển đổi quảng cáo hiệu quả.',
            'canonical' => Helpers::baseUrl().'/bai-viet',
            'activeNav' => 'blog',
            'posts' => $posts,
            'category' => $category,
            'blogCategories' => $blogCategories,
            'categoryCounts' => $catCounts,
            'q' => $q,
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
            'seoPage' => 'post_show',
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
        $items = Seo::collectSiteUrls();

        header('Content-Type: application/xml; charset=UTF-8');
        header('Cache-Control: public, max-age=1800');
        echo '<?xml version="1.0" encoding="UTF-8"?>'."\n";
        echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">'."\n";

        foreach ($items as $item) {
            $type = $item['type'];
            [$freq, $priority] = match ($type) {
                'home' => ['daily', '1.0'],
                'demos' => ['daily', '0.9'],
                'demo' => ['weekly', '0.85'],
                'blog' => ['weekly', '0.8'],
                'post' => ['monthly', '0.75'],
                default => ['weekly', '0.6'],
            };
            $lastmod = date('c', strtotime($item['updated_at']) ?: time());
            echo "  <url>\n";
            echo '    <loc>'.Helpers::e($item['url'])."</loc>\n";
            echo "    <lastmod>{$lastmod}</lastmod>\n";
            echo "    <changefreq>{$freq}</changefreq>\n";
            echo "    <priority>{$priority}</priority>\n";
            if ($item['image'] !== '') {
                echo "    <image:image>\n";
                echo '      <image:loc>'.Helpers::e($item['image'])."</image:loc>\n";
                if ($item['title'] !== '') {
                    echo '      <image:title>'.Helpers::e($item['title'])."</image:title>\n";
                }
                echo "    </image:image>\n";
            }
            echo "  </url>\n";
        }

        echo "</urlset>\n";
    }

    public function feed(): void
    {
        $base = Helpers::baseUrl();
        $siteName = Settings::get('site_name', 'SyncViet');
        $siteDesc = Helpers::vietnamizePublicText(Settings::get('site_description', ''));
        $posts = Database::pdo()->query('SELECT title, slug, category, excerpt, cover_url, published_at, created_at FROM posts WHERE is_published = 1 ORDER BY published_at DESC, id DESC LIMIT 20')->fetchAll();

        $latestTs = time();
        if ($posts !== []) {
            $latestTs = strtotime((string) ($posts[0]['published_at'] ?: $posts[0]['created_at'])) ?: time();
        }

        header('Content-Type: application/rss+xml; charset=UTF-8');
        header('Cache-Control: public, max-age=1800');
        echo '<?xml version="1.0" encoding="UTF-8"?>'."\n";
        echo '<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom">'."\n";
        echo "  <channel>\n";
        echo '    <title>'.Helpers::e($siteName.' — Kiến thức & Kinh nghiệm')."</title>\n";
        echo '    <link>'.Helpers::e($base.'/bai-viet')."</link>\n";
        echo '    <description>'.Helpers::e($siteDesc)."</description>\n";
        echo "    <language>vi-VN</language>\n";
        echo '    <lastBuildDate>'.date(DATE_RSS, $latestTs)."</lastBuildDate>\n";
        echo '    <atom:link href="'.Helpers::e($base.'/feed.xml').'" rel="self" type="application/rss+xml" />'."\n";

        foreach ($posts as $p) {
            $link = $base.'/bai-viet/'.(string) $p['slug'];
            $title = Helpers::vietnamizePublicText((string) ($p['title'] ?? ''));
            $excerpt = Helpers::scrubPublicPriceText((string) ($p['excerpt'] ?? ''));
            $cat = Helpers::vietnamizePublicText((string) ($p['category'] ?? ''));
            $pubTs = strtotime((string) ($p['published_at'] ?: $p['created_at'])) ?: time();
            echo "    <item>\n";
            echo '      <title>'.Helpers::e($title)."</title>\n";
            echo '      <link>'.Helpers::e($link)."</link>\n";
            echo '      <guid isPermaLink="true">'.Helpers::e($link)."</guid>\n";
            if ($cat !== '') {
                echo '      <category>'.Helpers::e($cat)."</category>\n";
            }
            echo '      <pubDate>'.date(DATE_RSS, $pubTs)."</pubDate>\n";
            echo '      <description>'.Helpers::e($excerpt)."</description>\n";
            echo "    </item>\n";
        }

        echo "  </channel>\n";
        echo "</rss>\n";
    }

    public function llmsTxt(): void
    {
        $base = Helpers::baseUrl();
        $siteName = Settings::get('site_name', 'SyncViet');
        $tagline = Helpers::vietnamizePublicText(Settings::get('site_tagline', ''));
        $desc = Helpers::vietnamizePublicText(Settings::get('site_description', ''));
        $email = trim(Settings::get('email', ''));
        $telegram = ltrim(trim(Settings::get('telegram', '')), '@');
        $address = trim(Settings::get('address', 'TP. Hồ Chí Minh, Việt Nam'));
        $hours = trim(Settings::get('working_hours', '08:00 – 22:00 (Thứ 2 – Chủ Nhật)'));

        $pdo = Database::pdo();
        $packages = $pdo->query('SELECT name, price_display, billing_note, description FROM packages WHERE is_active = 1 ORDER BY sort_order ASC, id ASC')->fetchAll();
        $demos = $pdo->query('SELECT title, slug, category, tagline FROM demos WHERE is_published = 1 ORDER BY is_featured DESC, sort_order ASC, id DESC LIMIT 12')->fetchAll();
        $posts = $pdo->query('SELECT title, slug, excerpt FROM posts WHERE is_published = 1 ORDER BY published_at DESC, id DESC LIMIT 10')->fetchAll();

        $lines = [
            '# '.$siteName.($tagline !== '' ? ' — '.$tagline : ''),
            '',
            '> '.$desc,
            '',
            '## Mô hình dịch vụ',
            '- Thiết kế và lập trình trang web trọn gói theo nhận diện thương hiệu riêng (trang đích quảng cáo, trang doanh nghiệp, trang bán hàng, hệ thống quản lý lập trình riêng).',
            '- Nhận sửa lỗi, làm mới giao diện, tối ưu tốc độ tải và tích hợp thanh toán tự động (SePay, VietQR), báo đơn Telegram cho trang web có sẵn.',
            '- SyncViet trực tiếp lưu trữ vận hành, sao lưu dữ liệu định kỳ, bảo trì kỹ thuật và bảo hành 12 tháng.',
            '',
            '## Trang chính',
            '- [Trang chủ]('.$base.'/)',
            '- [Kho giao diện mẫu thực tế]('.$base.'/demo)',
            '- [Kiến thức & Bài viết chuyên môn]('.$base.'/bai-viet)',
            '- [Sơ đồ trang XML]('.$base.'/sitemap.xml)',
            '- [Kênh tin RSS]('.$base.'/feed.xml)',
            '',
        ];

        if ($packages !== []) {
            $lines[] = '## Các gói giải pháp';
            foreach ($packages as $pkg) {
                $pName = Helpers::vietnamizePublicText((string) ($pkg['name'] ?? ''));
                $pPrice = Helpers::publicPriceLabel((string) ($pkg['price_display'] ?? ''));
                $pNote = trim(Helpers::vietnamizePublicText((string) ($pkg['billing_note'] ?? '')));
                $pDesc = trim(Helpers::vietnamizePublicText((string) ($pkg['description'] ?? '')));
                $lines[] = sprintf('- **%s** (%s%s): %s', $pName, $pPrice, $pNote !== '' ? ' · '.$pNote : '', $pDesc);
            }
            $lines[] = '';
        }

        if ($demos !== []) {
            $lines[] = '## Kho mẫu tiêu biểu';
            foreach ($demos as $d) {
                $dTitle = Helpers::vietnamizePublicText((string) ($d['title'] ?? ''));
                $dCat = Helpers::demoCategoryLabel((string) ($d['category'] ?? ''));
                $dTag = trim(Helpers::vietnamizePublicText((string) ($d['tagline'] ?? '')));
                $lines[] = sprintf('- [%s](%s/demo/%s) (%s): %s', $dTitle, $base, (string) $d['slug'], $dCat, $dTag);
            }
            $lines[] = '';
        }

        if ($posts !== []) {
            $lines[] = '## Bài viết mới nhất';
            foreach ($posts as $p) {
                $pTitle = Helpers::vietnamizePublicText((string) ($p['title'] ?? ''));
                $pEx = trim(Helpers::scrubPublicPriceText((string) ($p['excerpt'] ?? '')));
                $lines[] = sprintf('- [%s](%s/bai-viet/%s): %s', $pTitle, $base, (string) $p['slug'], $pEx);
            }
            $lines[] = '';
        }

        $lines[] = '## Liên hệ & Kênh chính thức';
        $lines[] = '- Địa chỉ: '.$address;
        $lines[] = '- Giờ làm việc: '.$hours;
        if ($email !== '') {
            $lines[] = '- Thư điện tử: '.$email;
        }
        if ($telegram !== '') {
            $lines[] = '- Telegram: https://t.me/'.$telegram;
        }
        $lines[] = '- TikTok: '.Seo::OFFICIAL_TIKTOK_URL;
        $lines[] = '- Facebook: '.Seo::OFFICIAL_FACEBOOK_URL;

        header('Content-Type: text/plain; charset=UTF-8');
        header('Cache-Control: public, max-age=3600');
        echo implode("\n", $lines)."\n";
    }

    public function indexNowKeyFile(string $candidate): void
    {
        $expected = Seo::indexNowKey();
        if (! hash_equals($expected, strtolower($candidate))) {
            $this->notFound();

            return;
        }

        header('Content-Type: text/plain; charset=UTF-8');
        header('Cache-Control: public, max-age=86400');
        echo $expected;
    }

    public function seoCronWebhook(): void
    {
        header('X-Robots-Tag: noindex, nofollow');
        header('Content-Type: application/json; charset=UTF-8');

        $token = trim((string) ($_GET['token'] ?? ''));
        $expected = Seo::cronToken();
        if ($token === '' || ! hash_equals($expected, $token)) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'error' => 'Unauthorized cron token'], JSON_UNESCAPED_UNICODE);

            return;
        }

        $task = trim((string) ($_GET['task'] ?? 'all'));
        if (! in_array($task, ['all', 'publish', 'indexnow', 'audit', 'cleanup'], true)) {
            $task = 'all';
        }

        $result = Seo::runCron($task, $task === 'audit');
        echo json_encode(['ok' => true, 'result' => $result], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public function robots(): void
    {
        $base = Helpers::baseUrl();
        header('Content-Type: text/plain; charset=UTF-8');
        header('Cache-Control: public, max-age=3600');
        echo "User-agent: *\n";
        echo "Allow: /\n";
        echo "Disallow: /admin\n";
        echo "Disallow: /admin/\n";
        echo "Disallow: /preview/\n";
        echo "Disallow: /live/\n";
        echo "Disallow: /cron/\n\n";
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
        $seoPage = (string) ($data['seoPage'] ?? '');
        $seoSchemas = $seoPage !== '' ? Seo::buildJsonLdSchemas($seoPage, $data, $settings, $baseUrl) : [];
        extract($data, EXTR_SKIP);

        ob_start();
        require SYNCVIET_APP.'/Views/'.$view.'.php';
        $content = (string) ob_get_clean();

        require SYNCVIET_APP.'/Views/layout_public.php';
    }
}
