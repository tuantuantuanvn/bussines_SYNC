<?php

declare(strict_types=1);

namespace SyncViet\Controllers;

use SyncViet\AgentReadiness;
use SyncViet\Auth;
use SyncViet\Contracts;
use SyncViet\Database;
use SyncViet\Helpers;
use SyncViet\Industries;
use SyncViet\Performance;
use SyncViet\Seo;
use SyncViet\Settings;

final class PublicController
{
    private const DEMO_CARD_COLS = 'id, title, slug, category, industry_slug, tagline, summary, price_label, price_amount, delivery_time, live_url, thumbnail_url, is_featured, sort_order';

    private const POST_CARD_COLS = 'id, title, slug, category, excerpt, cover_url, published_at, created_at';

    /**
     * @return array{cat: array<string, int>, ind: array<string, int>, total: int}
     */
    private function demoCounts(): array
    {
        return Performance::remember('demo_counts', 300, static function (): array {
            $pdo = Database::pdo();
            $catCounts = ['all' => 0];
            foreach ($pdo->query('SELECT category, COUNT(*) AS cnt FROM demos WHERE is_published = 1 GROUP BY category')->fetchAll() as $cr) {
                $cKey = (string) ($cr['category'] ?? '');
                $cNum = (int) ($cr['cnt'] ?? 0);
                $catCounts[$cKey] = $cNum;
                $catCounts['all'] += $cNum;
            }

            $indCounts = ['all' => $catCounts['all']];
            foreach ($pdo->query("SELECT industry_slug, COUNT(*) AS cnt FROM demos WHERE is_published = 1 AND industry_slug IS NOT NULL AND industry_slug != '' GROUP BY industry_slug")->fetchAll() as $ir) {
                $iKey = (string) ($ir['industry_slug'] ?? '');
                if ($iKey !== '') {
                    $indCounts[$iKey] = (int) ($ir['cnt'] ?? 0);
                }
            }

            return [
                'cat' => $catCounts,
                'ind' => $indCounts,
                'total' => $catCounts['all'],
            ];
        });
    }

    public function home(bool $forceMarkdown = false): void
    {
        Performance::ensureOptimizedSchema();
        if ($forceMarkdown || AgentReadiness::wantsMarkdown()) {
            AgentReadiness::sendMarkdown(AgentReadiness::buildLlmsMarkdown(), Helpers::baseUrl().'/');

            return;
        }
        AgentReadiness::emitDiscoveryHeaders('/index.md', true);
        Performance::emitPublicCacheHeaders(180);
        $pdo = Database::pdo();
        $demos = $pdo->query('SELECT '.self::DEMO_CARD_COLS.' FROM demos WHERE is_published = 1 ORDER BY is_featured DESC, sort_order ASC, id DESC LIMIT 12')->fetchAll();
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
        $posts = $pdo->query('SELECT '.self::POST_CARD_COLS.' FROM posts WHERE is_published = 1 ORDER BY published_at DESC, id DESC LIMIT 3')->fetchAll();
        foreach ($posts as &$p) {
            $p['title'] = Helpers::vietnamizePublicText((string) ($p['title'] ?? ''));
            $p['category'] = Helpers::vietnamizePublicText((string) ($p['category'] ?? ''));
            $p['excerpt'] = Helpers::scrubPublicPriceText((string) ($p['excerpt'] ?? ''));
        }
        unset($p);

        $counts = $this->demoCounts();
        $totalDemos = $counts['total'];

        $this->render('public/home', [
            'seoPage' => 'home',
            'seoTitle' => Settings::get('site_name', 'SyncViet').' — '.Helpers::vietnamizePublicText(Settings::get('site_tagline', 'Thiết kế Trang web Chuyên Nghiệp')),
            'seoDesc' => Helpers::vietnamizePublicText(Settings::get('site_description')),
            'canonical' => Helpers::baseUrl().'/',
            'markdownAltUrl' => Helpers::baseUrl().'/index.md',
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

    public function demos(bool $forceMarkdown = false): void
    {
        Performance::ensureOptimizedSchema();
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

        // Pure-SQL indexed price filter (scales to 1,000+ templates with LIMIT/OFFSET)
        if ($price === 'under-1m') {
            $where[] = 'price_amount IS NOT NULL AND price_amount < 1000000';
        } elseif ($price === '1m-3m') {
            $where[] = 'price_amount IS NOT NULL AND price_amount >= 1000000 AND price_amount <= 3000000';
        } elseif ($price === 'over-3m') {
            $where[] = 'price_amount IS NOT NULL AND price_amount > 3000000';
        } elseif ($price === 'contact') {
            $where[] = 'price_amount IS NULL';
        }

        $orderSql = match ($price) {
            'asc' => 'CASE WHEN price_amount IS NULL THEN 1 ELSE 0 END ASC, price_amount ASC, is_featured DESC, sort_order ASC, id DESC',
            'desc' => 'CASE WHEN price_amount IS NULL THEN 1 ELSE 0 END ASC, price_amount DESC, is_featured DESC, sort_order ASC, id DESC',
            default => 'is_featured DESC, sort_order ASC, id DESC',
        };

        $whereSql = implode(' AND ', $where);
        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM demos WHERE {$whereSql}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = min($page, $lastPage);
        $offset = ($page - 1) * $perPage;

        $stmt = $pdo->prepare('SELECT '.self::DEMO_CARD_COLS." FROM demos WHERE {$whereSql} ORDER BY {$orderSql} LIMIT {$perPage} OFFSET {$offset}");
        $stmt->execute($params);
        $demos = $stmt->fetchAll();

        Helpers::syncInstalledLiveDemos($demos);
        foreach ($demos as &$d) {
            $d['title'] = Helpers::vietnamizePublicText((string) ($d['title'] ?? ''));
            $d['tagline'] = Helpers::vietnamizePublicText((string) ($d['tagline'] ?? ''));
            $d['summary'] = Helpers::vietnamizePublicText((string) ($d['summary'] ?? ''));
        }
        unset($d);

        $counts = $this->demoCounts();
        $catCounts = $counts['cat'];
        $indCounts = $counts['ind'];

        if ($forceMarkdown || AgentReadiness::wantsMarkdown()) {
            AgentReadiness::sendMarkdown(
                AgentReadiness::buildDemosMarkdown($demos, $total, $industryMap),
                Helpers::baseUrl().'/demo'
            );

            return;
        }
        AgentReadiness::emitDiscoveryHeaders('/demo.md');
        Performance::emitPublicCacheHeaders($q === '' ? 180 : 60);

        $this->render('public/demos', [
            'seoPage' => 'demos',
            'seoTitle' => 'Kho Giao Diện Mẫu Thực Tế — '.Settings::get('site_name', 'SyncViet'),
            'seoDesc' => 'Khám phá kho mẫu trang web bán hàng, trang đích quảng cáo, doanh nghiệp và hệ thống quản lý thực tế được thiết kế bởi SyncViet.',
            'canonical' => Helpers::baseUrl().'/demo',
            'markdownAltUrl' => Helpers::baseUrl().'/demo.md',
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

    public function demoShow(string $slug, bool $forceMarkdown = false): void
    {
        Performance::ensureOptimizedSchema();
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

        $industryMap = Industries::map(false);
        if ($forceMarkdown || AgentReadiness::wantsMarkdown()) {
            AgentReadiness::sendMarkdown(
                AgentReadiness::buildDemoShowMarkdown($demo, $industryMap),
                Helpers::baseUrl().'/demo/'.(string) $demo['slug']
            );

            return;
        }
        AgentReadiness::emitDiscoveryHeaders('/demo/'.(string) $demo['slug'].'.md');
        Performance::emitPublicCacheHeaders(300);

        $demoIndSlug = trim((string) ($demo['industry_slug'] ?? ''));
        if ($demoIndSlug !== '') {
            $relatedStmt = $pdo->prepare('SELECT '.self::DEMO_CARD_COLS.' FROM demos WHERE is_published = 1 AND id != ? ORDER BY (industry_slug = ?) DESC, (category = ?) DESC, sort_order ASC, id DESC LIMIT 3');
            $relatedStmt->execute([(int) $demo['id'], $demoIndSlug, (string) $demo['category']]);
        } else {
            $relatedStmt = $pdo->prepare('SELECT '.self::DEMO_CARD_COLS.' FROM demos WHERE is_published = 1 AND id != ? ORDER BY (category = ?) DESC, sort_order ASC, id DESC LIMIT 3');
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
            'markdownAltUrl' => Helpers::baseUrl().'/demo/'.(string) $demo['slug'].'.md',
            'activeNav' => 'demos',
            'demo' => $demo,
            'industryMap' => $industryMap,
            'related' => $related,
            'trackViewEntity' => 'demo',
            'trackViewId' => (int) $demo['id'],
        ]);
    }

    public function preview(string $slug): void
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
        $cleanLive = Helpers::sanitizeUrl((string) ($demo['live_url'] ?? ''));
        if ($cleanLive === '') {
            Helpers::redirect('/demo/'.(string) $demo['slug']);
        }
        $demo['live_url'] = $cleanLive;

        header('X-Robots-Tag: noindex, nofollow');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        header('X-LiteSpeed-Cache-Control: no-cache');
        $settings = Settings::all();
        require SYNCVIET_APP.'/Views/public/preview.php';
    }

    public function blog(bool $forceMarkdown = false): void
    {
        Performance::ensureOptimizedSchema();
        $pdo = Database::pdo();
        $category = trim((string) ($_GET['cat'] ?? 'all'));
        $q = trim((string) ($_GET['q'] ?? ''));
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = 9;

        // Collect all published categories with counts (cached 5 min)
        $catAgg = Performance::remember('blog_categories', 300, static function () use ($pdo): array {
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

            return ['counts' => $catCounts, 'categories' => $blogCategories];
        });
        $catCounts = $catAgg['counts'];
        $blogCategories = $catAgg['categories'];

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

        $stmt = $pdo->prepare('SELECT '.self::POST_CARD_COLS." FROM posts WHERE {$whereSql} ORDER BY published_at DESC, id DESC LIMIT {$perPage} OFFSET {$offset}");
        $stmt->execute($params);
        $posts = $stmt->fetchAll();
        foreach ($posts as &$p) {
            $p['title'] = Helpers::vietnamizePublicText((string) ($p['title'] ?? ''));
            $p['category'] = Helpers::vietnamizePublicText((string) ($p['category'] ?? ''));
            $p['excerpt'] = Helpers::scrubPublicPriceText((string) ($p['excerpt'] ?? ''));
        }
        unset($p);

        if ($forceMarkdown || AgentReadiness::wantsMarkdown()) {
            AgentReadiness::sendMarkdown(
                AgentReadiness::buildBlogMarkdown($posts, $total),
                Helpers::baseUrl().'/bai-viet'
            );

            return;
        }
        AgentReadiness::emitDiscoveryHeaders('/bai-viet.md');
        Performance::emitPublicCacheHeaders($q === '' ? 180 : 60);

        $this->render('public/blog', [
            'seoPage' => 'blog',
            'seoTitle' => 'Kiến thức Thiết kế Trang web & Tối ưu tìm kiếm — '.Settings::get('site_name', 'SyncViet'),
            'seoDesc' => 'Chia sẻ kinh nghiệm xây dựng trang web bán hàng, tối ưu trải nghiệm khách hàng, tìm kiếm Google và chuyển đổi quảng cáo hiệu quả.',
            'canonical' => Helpers::baseUrl().'/bai-viet',
            'markdownAltUrl' => Helpers::baseUrl().'/bai-viet.md',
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

    public function postShow(string $slug, bool $forceMarkdown = false): void
    {
        Performance::ensureOptimizedSchema();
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

        if ($forceMarkdown || AgentReadiness::wantsMarkdown()) {
            AgentReadiness::sendMarkdown(
                AgentReadiness::buildPostShowMarkdown($post),
                Helpers::baseUrl().'/bai-viet/'.(string) $post['slug']
            );

            return;
        }
        AgentReadiness::emitDiscoveryHeaders('/bai-viet/'.(string) $post['slug'].'.md');
        Performance::emitPublicCacheHeaders(300);

        $recentStmt = $pdo->prepare('SELECT id, title, slug, category FROM posts WHERE is_published = 1 AND id != ? ORDER BY published_at DESC, id DESC LIMIT 3');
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
            'markdownAltUrl' => Helpers::baseUrl().'/bai-viet/'.(string) $post['slug'].'.md',
            'activeNav' => 'blog',
            'post' => $post,
            'recent' => $recent,
            'trackViewEntity' => 'post',
            'trackViewId' => (int) $post['id'],
        ]);
    }

    public function about(bool $forceMarkdown = false): void
    {
        Performance::ensureOptimizedSchema();
        if ($forceMarkdown || AgentReadiness::wantsMarkdown()) {
            AgentReadiness::sendMarkdown(AgentReadiness::buildStaticPageMarkdown('about'), Helpers::baseUrl().'/about');

            return;
        }
        AgentReadiness::emitDiscoveryHeaders('/about.md');
        Performance::emitPublicCacheHeaders(300);
        $totalDemos = $this->demoCounts()['total'];
        $totalIndustries = count(Industries::all(true));

        $this->render('public/about', [
            'seoPage' => 'about',
            'seoTitle' => 'Giới thiệu — '.Settings::get('site_name', 'SyncViet'),
            'seoDesc' => 'Tìm hiểu về SyncViet — đội ngũ thiết kế trang web trọn gói theo nhận diện thương hiệu, lưu trữ và bảo trì 12 tháng tại Việt Nam.',
            'canonical' => Helpers::baseUrl().'/about',
            'markdownAltUrl' => Helpers::baseUrl().'/about.md',
            'activeNav' => 'about',
            'totalDemos' => $totalDemos,
            'totalIndustries' => $totalIndustries,
        ]);
    }

    public function contact(bool $forceMarkdown = false): void
    {
        if ($forceMarkdown || AgentReadiness::wantsMarkdown()) {
            AgentReadiness::sendMarkdown(AgentReadiness::buildStaticPageMarkdown('contact'), Helpers::baseUrl().'/contact');

            return;
        }
        AgentReadiness::emitDiscoveryHeaders('/contact.md');
        Performance::emitPublicCacheHeaders(300);

        $this->render('public/contact', [
            'seoPage' => 'contact',
            'seoTitle' => 'Liên hệ & Nhận báo giá — '.Settings::get('site_name', 'SyncViet'),
            'seoDesc' => 'Liên hệ trực tiếp 1–1 cùng kỹ sư SyncViet qua Zalo, điện thoại, Telegram hoặc biểu mẫu báo giá để triển khai và nâng cấp trang web.',
            'canonical' => Helpers::baseUrl().'/contact',
            'markdownAltUrl' => Helpers::baseUrl().'/contact.md',
            'activeNav' => 'contact',
            'preselectedDemo' => trim((string) ($_GET['demo'] ?? '')),
            'preselectedPackage' => trim((string) ($_GET['goi'] ?? '')),
        ]);
    }

    public function terms(bool $forceMarkdown = false): void
    {
        if ($forceMarkdown || AgentReadiness::wantsMarkdown()) {
            AgentReadiness::sendMarkdown(AgentReadiness::buildStaticPageMarkdown('terms'), Helpers::baseUrl().'/terms');

            return;
        }
        AgentReadiness::emitDiscoveryHeaders('/terms.md');
        Performance::emitPublicCacheHeaders(300);

        $this->render('public/terms', [
            'seoPage' => 'terms',
            'seoTitle' => 'Điều khoản dịch vụ — '.Settings::get('site_name', 'SyncViet'),
            'seoDesc' => 'Quy định minh bạch về phạm vi thiết kế, quy trình thanh toán, lưu trữ vận hành 12 tháng và bảo hành kỹ thuật tại SyncViet.',
            'canonical' => Helpers::baseUrl().'/terms',
            'markdownAltUrl' => Helpers::baseUrl().'/terms.md',
            'activeNav' => '',
        ]);
    }

    public function privacy(bool $forceMarkdown = false): void
    {
        if ($forceMarkdown || AgentReadiness::wantsMarkdown()) {
            AgentReadiness::sendMarkdown(AgentReadiness::buildStaticPageMarkdown('privacy'), Helpers::baseUrl().'/privacy');

            return;
        }
        AgentReadiness::emitDiscoveryHeaders('/privacy.md');
        Performance::emitPublicCacheHeaders(300);

        $this->render('public/privacy', [
            'seoPage' => 'privacy',
            'seoTitle' => 'Chính sách bảo mật — '.Settings::get('site_name', 'SyncViet'),
            'seoDesc' => 'Cam kết bảo mật thông tin khách hàng, mục đích sử dụng dữ liệu và quyền quản lý dữ liệu cá nhân tại SyncViet.',
            'canonical' => Helpers::baseUrl().'/privacy',
            'markdownAltUrl' => Helpers::baseUrl().'/privacy.md',
            'activeNav' => '',
        ]);
    }

    public function mcpServerCard(): void
    {
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: public, max-age=3600');
        header('Access-Control-Allow-Origin: *');
        header('Content-Signal: '.AgentReadiness::CONTENT_SIGNAL);
        echo json_encode(AgentReadiness::mcpServerCard(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT)."\n";
    }

    public function mcpEndpoint(string $method): void
    {
        AgentReadiness::handleMcpEndpoint($method);
    }

    public function contractShow(string $token): void
    {
        Contracts::ensureSchema();
        $pdo = Database::pdo();
        $stmt = $pdo->prepare('SELECT * FROM contracts WHERE access_token = ? LIMIT 1');
        $stmt->execute([$token]);
        $contract = $stmt->fetch();

        if (! $contract) {
            $this->notFound();

            return;
        }

        header('X-Robots-Tag: noindex, nofollow');
        header('Cache-Control: no-store, private');

        // Count client views (skip admin previewing their own contract)
        if (! Auth::check()) {
            $pdo->prepare('UPDATE contracts SET views_count = views_count + 1, last_viewed_at = ? WHERE id = ?')
                ->execute([date('Y-m-d H:i:s'), (int) $contract['id']]);
            $contract['views_count'] = (int) $contract['views_count'] + 1;
        }

        $settings = Settings::all();
        $flash = Helpers::pullFlash();
        $csrf = Helpers::csrfToken();
        require SYNCVIET_APP.'/Views/public/contract_view.php';
    }

    public function contractSign(string $token): void
    {
        Contracts::ensureSchema();
        $backUrl = '/hop-dong/'.$token.'#ky-xac-nhan';

        if (! Helpers::verifyCsrf($_POST['_csrf'] ?? null)) {
            Helpers::flash('error', 'Phiên ký xác nhận đã hết hạn. Vui lòng tải lại trang và thử lại.');
            Helpers::redirect($backUrl);
        }

        $ip = Helpers::clientIp();
        if (! Helpers::hitRateLimit('contract-sign:'.$ip, 10, 600)) {
            Helpers::flash('error', 'Bạn thao tác quá nhanh. Vui lòng đợi ít phút rồi thử lại.');
            Helpers::redirect($backUrl);
        }

        $pdo = Database::ensureConnected();
        $stmt = $pdo->prepare('SELECT * FROM contracts WHERE access_token = ? LIMIT 1');
        $stmt->execute([$token]);
        $contract = $stmt->fetch();
        if (! $contract) {
            $this->notFound();

            return;
        }

        if (! empty($contract['client_signed_at'])) {
            Helpers::flash('success', 'Hợp đồng này đã được ký xác nhận trước đó.');
            Helpers::redirect('/hop-dong/'.$token);
        }
        if (($contract['status'] ?? '') === 'cancelled') {
            Helpers::flash('error', 'Hợp đồng này đã bị hủy và không thể ký xác nhận.');
            Helpers::redirect('/hop-dong/'.$token);
        }

        $signedName = mb_substr(trim((string) ($_POST['signed_name'] ?? '')), 0, 140);
        $signedNote = mb_substr(trim((string) ($_POST['signed_note'] ?? '')), 0, 400);
        $sigData = trim((string) ($_POST['signature_data'] ?? ''));
        $agreed = ! empty($_POST['agree_terms']);

        if ($signedName === '') {
            Helpers::flash('error', 'Vui lòng nhập họ tên người ký xác nhận.');
            Helpers::redirect($backUrl);
        }
        if (! $agreed) {
            Helpers::flash('error', 'Vui lòng tích chọn đồng ý với nội dung hợp đồng và bảng giá.');
            Helpers::redirect($backUrl);
        }
        if (! str_starts_with($sigData, 'data:image/png;base64,') || strlen($sigData) > 350000 || strlen($sigData) < 120) {
            Helpers::flash('error', 'Chữ ký tay chưa hợp lệ. Vui lòng vẽ chữ ký vào khung ký và bấm xác nhận lại.');
            Helpers::redirect($backUrl);
        }

        $now = date('Y-m-d H:i:s');
        $nextStatus = in_array((string) $contract['status'], ['in_progress', 'completed'], true)
            ? (string) $contract['status']
            : 'signed';

        $pdo->prepare('
            UPDATE contracts
            SET client_signed_name = ?, client_signature_data = ?, client_signed_note = ?,
                client_signed_at = ?, client_signed_ip = ?, status = ?, updated_at = ?
            WHERE id = ?
        ')->execute([
            $signedName,
            $sigData,
            $signedNote !== '' ? $signedNote : null,
            $now,
            $ip,
            $nextStatus,
            $now,
            (int) $contract['id'],
        ]);

        // Instant Telegram alert to SyncViet owner
        $base = Helpers::baseUrl();
        $tgLines = [
            '✍️ <b>KHÁCH HÀNG ĐÃ KÝ HỢP ĐỒNG ONLINE!</b>',
            '• <b>Mã HĐ:</b> <code>'.Helpers::e((string) $contract['contract_code']).'</code>',
            '• <b>Dự án:</b> '.Helpers::e((string) $contract['project_name']),
            '• <b>Người ký (Bên A):</b> '.Helpers::e($signedName),
            '• <b>Tổng giá trị:</b> <b>'.Helpers::e(Contracts::formatVnd((int) $contract['total_amount'])).'</b>',
            '• <b>Cọc Đợt 1 ('.(int) $contract['deposit_percent'].'%):</b> '.Helpers::e(Contracts::formatVnd((int) $contract['deposit_amount'])),
        ];
        if ($signedNote !== '') {
            $tgLines[] = '• <b>Ghi chú từ khách:</b> '.Helpers::e($signedNote);
        }
        $tgLines[] = '👉 <a href="'.Helpers::e($base.'/admin/contracts/'.(int) $contract['id'].'/edit').'">Mở trong Quản trị</a> · <a href="'.Helpers::e($base.'/hop-dong/'.$token).'">Xem bản đã ký</a>';
        Helpers::sendTelegramNotification(implode("\n", $tgLines));

        Helpers::flash('success', 'Đã ký xác nhận hợp đồng điện tử thành công! Bạn có thể bấm "In / Lưu PDF" để lưu bản hợp đồng này.');
        Helpers::redirect('/hop-dong/'.$token);
    }

    public function csrfEndpoint(): void
    {
        if (PHP_SAPI !== 'cli' && session_status() !== PHP_SESSION_ACTIVE) {
            session_name('syncviet_agency_sid');
            session_start();
        }
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store, private');
        header('X-LiteSpeed-Cache-Control: no-cache');
        header('X-Robots-Tag: noindex, nofollow');
        echo json_encode(['csrf' => Helpers::csrfToken()], JSON_UNESCAPED_SLASHES);
    }

    public function trackViewEndpoint(): void
    {
        header('Cache-Control: no-store, private');
        header('X-LiteSpeed-Cache-Control: no-cache');
        header('X-Robots-Tag: noindex, nofollow');

        $ua = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
        if ($ua === '' || preg_match('/bot|crawl|spider|slurp|bingpreview|lighthouse|headless|facebookexternalhit|telegrambot/i', $ua)) {
            http_response_code(204);

            return;
        }

        $entity = trim((string) ($_POST['entity'] ?? ''));
        $id = (int) ($_POST['id'] ?? 0);
        if ($entity === '' || $id <= 0) {
            $raw = (string) file_get_contents('php://input');
            if ($raw !== '') {
                $decoded = json_decode($raw, true);
                if (is_array($decoded)) {
                    $entity = trim((string) ($decoded['entity'] ?? ''));
                    $id = (int) ($decoded['id'] ?? 0);
                }
            }
        }

        if (in_array($entity, ['demo', 'post'], true) && $id > 0 && $id < 1000000000) {
            Performance::recordView($entity, $id);
        }
        http_response_code(204);
    }

    public function submitLead(): void
    {
        $backUrl = Helpers::safeInternalReturnUrl((string) ($_POST['return_to'] ?? '/#bao-gia'), '/#bao-gia');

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
        header('Content-Type: text/markdown; charset=UTF-8');
        header('Cache-Control: public, max-age=3600');
        header('Content-Signal: '.AgentReadiness::CONTENT_SIGNAL);
        echo AgentReadiness::buildLlmsMarkdown();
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
        echo "# SyncViet robots.txt & Content Signals Policy\n";
        echo "User-agent: *\n";
        echo 'Content-Signal: '.AgentReadiness::CONTENT_SIGNAL."\n";
        echo "Allow: /\n";
        echo "Allow: /.well-known/\n";
        echo "Disallow: /admin\n";
        echo "Disallow: /admin/\n";
        echo "Disallow: /preview/\n";
        echo "Disallow: /live/\n";
        echo "Disallow: /cron/\n";
        echo "Disallow: /hop-dong/\n";
        echo "Disallow: /hd/\n";
        echo "Disallow: /api/\n\n";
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
