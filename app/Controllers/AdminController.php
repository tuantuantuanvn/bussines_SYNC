<?php

declare(strict_types=1);

namespace SyncViet\Controllers;

use SyncViet\Auth;
use SyncViet\Contracts;
use SyncViet\Database;
use SyncViet\Helpers;
use SyncViet\Industries;
use SyncViet\Performance;
use SyncViet\Seo;
use SyncViet\Settings;
use SyncViet\TwoFactor;

final class AdminController
{
    public function loginForm(): void
    {
        if (Auth::check()) {
            Helpers::redirect('/admin');
        }

        $csrf = Helpers::csrfToken();
        $flash = Helpers::pullFlash();
        $settings = Settings::all();
        $step = 'password';
        $pendingEmail = '';
        require SYNCVIET_APP.'/Views/admin/login.php';
    }

    public function loginSubmit(): void
    {
        if (! Helpers::verifyCsrf($_POST['_csrf'] ?? null)) {
            Helpers::flash('error', 'Phiên đăng nhập không hợp lệ. Vui lòng thử lại.');
            Helpers::redirect('/admin/login');
        }

        $ip = Helpers::clientIp();
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');

        $ipOk = Helpers::hitRateLimit('admin-login-ip:'.$ip, 8, 600);
        $emailOk = $email === '' || Helpers::hitRateLimit('admin-login-em:'.$email, 6, 600);
        if (! $ipOk || ! $emailOk) {
            Helpers::sendTelegramNotification(
                "⚠️ <b>CẢNH BÁO BẢO MẬT SYNCVIET</b>\nPhát hiện đăng nhập sai quá nhiều lần vào trang quản trị.\n• <b>Email thử:</b> <code>".Helpers::e($email ?: '(trống)')."</code>\n• <b>IP:</b> <code>".Helpers::e($ip).'</code>'
            );
            Helpers::flash('error', 'Quá nhiều lần đăng nhập sai. Tài khoản tạm khóa 10 phút để bảo vệ.');
            Helpers::redirect('/admin/login');
        }

        $adminRow = Auth::verifyCredentials($email, $password);
        if ($adminRow === null) {
            $failKey = 'admin_login_fail_'.md5($ip.'|'.$email);
            $_SESSION[$failKey] = ((int) ($_SESSION[$failKey] ?? 0)) + 1;
            if ((int) $_SESSION[$failKey] >= 3) {
                Helpers::sendTelegramNotification(
                    "⚠️ <b>Cảnh báo nhập sai mật khẩu Admin (".(int) $_SESSION[$failKey]." lần)</b>\n• <b>Email:</b> <code>".Helpers::e($email)."</code>\n• <b>IP:</b> <code>".Helpers::e($ip).'</code>'
                );
            }
            Helpers::flash('error', 'Thư điện tử hoặc mật khẩu không chính xác.');
            Helpers::redirect('/admin/login');
        }

        // Step 2 required if 2FA is enabled on this admin account
        if ($adminRow['totp_enabled']) {
            session_regenerate_id(true);
            $_SESSION['admin_2fa_pending'] = [
                'id' => $adminRow['id'],
                'email' => $adminRow['email'],
                'name' => $adminRow['name'],
                'expires' => time() + 300,
                'fails' => 0,
            ];
            Helpers::redirect('/admin/login/2fa');
        }

        Auth::completeLogin($adminRow['id']);
        Helpers::sendTelegramNotification(
            "🔐 <b>Admin SyncViet vừa đăng nhập</b>\n• <b>Tài khoản:</b> ".Helpers::e($adminRow['email'])."\n• <b>IP:</b> <code>".Helpers::e($ip)."</code>\n• <b>2FA:</b> Chưa bật (nên bật trong /admin/settings)"
        );
        Helpers::flash('success', 'Đăng nhập quản trị thành công!');
        Helpers::redirect('/admin');
    }

    public function loginTwoFactorForm(): void
    {
        if (Auth::check()) {
            Helpers::redirect('/admin');
        }
        $pending = $_SESSION['admin_2fa_pending'] ?? null;
        if (! is_array($pending) || (int) ($pending['expires'] ?? 0) < time()) {
            unset($_SESSION['admin_2fa_pending']);
            Helpers::flash('error', 'Phiên xác thực 2FA đã hết hạn. Vui lòng đăng nhập lại.');
            Helpers::redirect('/admin/login');
        }

        $csrf = Helpers::csrfToken();
        $flash = Helpers::pullFlash();
        $settings = Settings::all();
        $step = '2fa';
        $pendingEmail = (string) ($pending['email'] ?? '');
        require SYNCVIET_APP.'/Views/admin/login.php';
    }

    public function loginTwoFactorSubmit(): void
    {
        if (! Helpers::verifyCsrf($_POST['_csrf'] ?? null)) {
            Helpers::flash('error', 'Phiên xác thực không hợp lệ. Vui lòng thử lại.');
            Helpers::redirect('/admin/login/2fa');
        }

        $pending = $_SESSION['admin_2fa_pending'] ?? null;
        if (! is_array($pending) || (int) ($pending['expires'] ?? 0) < time()) {
            unset($_SESSION['admin_2fa_pending']);
            Helpers::flash('error', 'Phiên xác thực 2FA đã hết hạn (quá 5 phút). Vui lòng đăng nhập lại.');
            Helpers::redirect('/admin/login');
        }

        $adminId = (int) ($pending['id'] ?? 0);
        $ip = Helpers::clientIp();
        if (! Helpers::hitRateLimit('admin-2fa:'.$ip.':'.$adminId, 6, 600)) {
            unset($_SESSION['admin_2fa_pending']);
            Helpers::sendTelegramNotification(
                "🚨 <b>CẢNH BÁO: Nhập sai mã 2FA quá nhiều lần!</b>\n• <b>Tài khoản:</b> ".Helpers::e((string) ($pending['email'] ?? ''))."\n• <b>IP:</b> <code>".Helpers::e($ip).'</code>'
            );
            Helpers::flash('error', 'Nhập sai mã 2FA quá nhiều lần. Vui lòng đợi 10 phút và đăng nhập lại.');
            Helpers::redirect('/admin/login');
        }

        $code = trim((string) ($_POST['code'] ?? ''));
        $state = Auth::twoFactorState($adminId);
        if (! $state['enabled']) {
            Auth::completeLogin($adminId);
            Helpers::redirect('/admin');
        }

        // 1. Try 6-digit TOTP authenticator code
        $matchedStep = TwoFactor::verifyCode($state['secret'], $code, $state['last_step'], 1);
        if ($matchedStep !== null) {
            Auth::updateTotpLastStep($adminId, $matchedStep);
            Auth::completeLogin($adminId);
            Helpers::sendTelegramNotification(
                "🔐 <b>Admin SyncViet vừa đăng nhập (2FA ✓)</b>\n• <b>Tài khoản:</b> ".Helpers::e((string) ($pending['email'] ?? ''))."\n• <b>IP:</b> <code>".Helpers::e($ip).'</code>'
            );
            Helpers::flash('success', 'Xác thực 2FA thành công! Chào mừng trở lại.');
            Helpers::redirect('/admin');
        }

        // 2. Try 8-character one-time recovery code
        $remaining = TwoFactor::consumeRecoveryCode($state['recovery_hashes'], $code);
        if ($remaining !== null) {
            Auth::updateRecoveryHashes($adminId, $remaining);
            Auth::completeLogin($adminId);
            $leftCount = count($remaining);
            Helpers::sendTelegramNotification(
                "🛡️ <b>Admin SyncViet vừa đăng nhập bằng MÃ KHÔI PHỤC 2FA</b>\n• <b>Tài khoản:</b> ".Helpers::e((string) ($pending['email'] ?? ''))."\n• <b>IP:</b> <code>".Helpers::e($ip)."</code>\n• <b>Mã dự phòng còn lại:</b> {$leftCount}/8"
            );
            Helpers::flash('success', "Đăng nhập bằng mã khôi phục thành công! Bạn còn {$leftCount} mã dự phòng.");
            Helpers::redirect('/admin');
        }

        $_SESSION['admin_2fa_pending']['fails'] = ((int) ($pending['fails'] ?? 0)) + 1;
        if ((int) $_SESSION['admin_2fa_pending']['fails'] >= 3) {
            Helpers::sendTelegramNotification(
                "⚠️ <b>Cảnh báo nhập sai mã 2FA Admin (".(int) $_SESSION['admin_2fa_pending']['fails']." lần)</b>\n• <b>Tài khoản:</b> ".Helpers::e((string) ($pending['email'] ?? ''))."\n• <b>IP:</b> <code>".Helpers::e($ip).'</code>'
            );
        }

        Helpers::flash('error', 'Mã 2FA hoặc mã khôi phục không đúng (hoặc vừa được sử dụng). Vui lòng kiểm tra lại.');
        Helpers::redirect('/admin/login/2fa');
    }

    public function loginTwoFactorCancel(): void
    {
        unset($_SESSION['admin_2fa_pending']);
        Helpers::redirect('/admin/login');
    }

    public function logout(): void
    {
        if (Helpers::verifyCsrf($_POST['_csrf'] ?? null)) {
            Auth::logout();
        }
        Helpers::redirect('/admin/login');
    }

    public function dashboard(): void
    {
        $admin = Auth::requireAdmin();
        $pdo = Database::pdo();

        $stats = [
            'new_leads' => (int) $pdo->query("SELECT COUNT(*) FROM leads WHERE status = 'new'")->fetchColumn(),
            'total_leads' => (int) $pdo->query('SELECT COUNT(*) FROM leads')->fetchColumn(),
            'won_leads' => (int) $pdo->query("SELECT COUNT(*) FROM leads WHERE status = 'won'")->fetchColumn(),
            'total_demos' => (int) $pdo->query('SELECT COUNT(*) FROM demos')->fetchColumn(),
            'published_demos' => (int) $pdo->query('SELECT COUNT(*) FROM demos WHERE is_published = 1')->fetchColumn(),
            'demo_views' => (int) $pdo->query('SELECT COALESCE(SUM(views_count), 0) FROM demos')->fetchColumn(),
            'total_posts' => (int) $pdo->query('SELECT COUNT(*) FROM posts')->fetchColumn(),
        ];

        $recentLeads = $pdo->query('SELECT * FROM leads ORDER BY id DESC LIMIT 8')->fetchAll();
        $topDemos = $pdo->query('SELECT id, title, slug, category, views_count, is_published FROM demos ORDER BY views_count DESC, id DESC LIMIT 5')->fetchAll();

        $this->render('admin/dashboard', [
            'pageTitle' => 'Tổng quan quản trị',
            'activeMenu' => 'dashboard',
            'admin' => $admin,
            'stats' => $stats,
            'recentLeads' => $recentLeads,
            'topDemos' => $topDemos,
        ]);
    }

    // ==================== DEMOS CRUD ====================

    public function demosIndex(): void
    {
        $admin = Auth::requireAdmin();
        Performance::ensureOptimizedSchema();
        $pdo = Database::pdo();

        $q = trim((string) ($_GET['q'] ?? ''));
        $indFilter = trim((string) ($_GET['ind'] ?? '__all'));
        $catFilter = trim((string) ($_GET['cat'] ?? 'all'));
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = 24;

        $where = ['1=1'];
        $params = [];

        if ($catFilter !== '' && $catFilter !== 'all' && array_key_exists($catFilter, Helpers::demoCategories())) {
            $where[] = 'category = ?';
            $params[] = $catFilter;
        } else {
            $catFilter = 'all';
        }

        if ($indFilter === '__empty') {
            $where[] = "(industry_slug IS NULL OR industry_slug = '')";
        } elseif ($indFilter !== '' && $indFilter !== '__all' && Industries::exists($indFilter)) {
            $where[] = 'industry_slug = ?';
            $params[] = $indFilter;
        } else {
            $indFilter = '__all';
        }

        if ($q !== '') {
            $where[] = '(title LIKE ? OR slug LIKE ? OR tagline LIKE ?)';
            $like = '%'.$q.'%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $whereSql = implode(' AND ', $where);
        $cntStmt = $pdo->prepare("SELECT COUNT(*) FROM demos WHERE {$whereSql}");
        $cntStmt->execute($params);
        $filteredTotal = (int) $cntStmt->fetchColumn();

        $lastPage = max(1, (int) ceil($filteredTotal / $perPage));
        $page = min($page, $lastPage);
        $offset = ($page - 1) * $perPage;

        $listSql = "SELECT id, title, slug, category, industry_slug, price_label, live_url, thumbnail_url, is_featured, is_published, sort_order, views_count FROM demos WHERE {$whereSql} ORDER BY sort_order ASC, id DESC LIMIT {$perPage} OFFSET {$offset}";
        $listStmt = $pdo->prepare($listSql);
        $listStmt->execute($params);
        $demos = $listStmt->fetchAll();
        Helpers::syncInstalledLiveDemos($demos);

        $totalAllDemos = (int) $pdo->query('SELECT COUNT(*) FROM demos')->fetchColumn();
        $unassignedTotal = (int) $pdo->query("SELECT COUNT(*) FROM demos WHERE industry_slug IS NULL OR industry_slug = ''")->fetchColumn();

        $this->render('admin/demos', [
            'pageTitle' => 'Quản lý Kho mẫu giao diện',
            'activeMenu' => 'demos',
            'admin' => $admin,
            'demos' => $demos,
            'industries' => Industries::all(false),
            'totalAllDemos' => $totalAllDemos,
            'unassignedTotal' => $unassignedTotal,
            'filteredTotal' => $filteredTotal,
            'q' => $q,
            'indFilter' => $indFilter,
            'catFilter' => $catFilter,
            'page' => $page,
            'lastPage' => $lastPage,
        ]);
    }

    public function demoCreateForm(): void
    {
        $admin = Auth::requireAdmin();
        Industries::ensureSchema();
        $this->render('admin/demo_form', [
            'pageTitle' => 'Thêm Mẫu giao diện mới',
            'activeMenu' => 'demos',
            'admin' => $admin,
            'demo' => null,
            'industries' => Industries::all(false),
        ]);
    }

    public function demoStore(): void
    {
        Auth::requireAdmin();
        $this->requireCsrf('/admin/demos');
        Performance::ensureOptimizedSchema();

        $data = $this->extractDemoPayload(null);
        if ($data['error'] !== null) {
            Helpers::flash('error', $data['error']);
            Helpers::redirect('/admin/demos/create');
        }

        $now = date('Y-m-d H:i:s');
        $stmt = Database::ensureConnected()->prepare('
            INSERT INTO demos (
                title, slug, category, industry_slug, tagline, summary, description, features_json,
                tech_stack, price_label, price_amount, delivery_time, live_url, thumbnail_url, gallery_json,
                is_featured, is_published, sort_order, views_count, created_at, updated_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?, ?)
        ');
        $stmt->execute([
            $data['title'],
            $data['slug'],
            $data['category'],
            $data['industry_slug'],
            $data['tagline'],
            $data['summary'],
            $data['description'],
            $data['features_json'],
            $data['tech_stack'],
            $data['price_label'],
            $data['price_amount'],
            $data['delivery_time'],
            $data['live_url'],
            $data['thumbnail_url'],
            $data['gallery_json'],
            $data['is_featured'],
            $data['is_published'],
            $data['sort_order'],
            $now,
            $now,
        ]);

        Performance::flushPublicCache();
        if ($data['is_published'] === 1) {
            $base = Helpers::baseUrl();
            Seo::pingUrlsSilently([$base.'/demo/'.$data['slug'], $base.'/demo', $base.'/']);
        }

        Helpers::flash('success', 'Đã đăng mẫu giao diện mới thành công!'.($data['live_notice'] ?? ''));
        Helpers::redirect('/admin/demos');
    }

    public function demoEditForm(int $id): void
    {
        $admin = Auth::requireAdmin();
        Industries::ensureSchema();
        $stmt = Database::pdo()->prepare('SELECT * FROM demos WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $demo = $stmt->fetch();

        if (! $demo) {
            Helpers::flash('error', 'Không tìm thấy mẫu giao diện.');
            Helpers::redirect('/admin/demos');
        }
        Helpers::syncInstalledLiveDemo($demo);

        $this->render('admin/demo_form', [
            'pageTitle' => 'Chỉnh sửa Mẫu giao diện',
            'activeMenu' => 'demos',
            'admin' => $admin,
            'demo' => $demo,
            'industries' => Industries::all(false),
        ]);
    }

    public function demoUpdate(int $id): void
    {
        Auth::requireAdmin();
        $this->requireCsrf('/admin/demos');
        Performance::ensureOptimizedSchema();

        $stmt = Database::pdo()->prepare('SELECT * FROM demos WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $existing = $stmt->fetch();
        if (! $existing) {
            Helpers::flash('error', 'Không tìm thấy mẫu giao diện.');
            Helpers::redirect('/admin/demos');
        }

        $data = $this->extractDemoPayload($existing);
        if ($data['error'] !== null) {
            Helpers::flash('error', $data['error']);
            Helpers::redirect("/admin/demos/{$id}/edit");
        }

        Database::ensureConnected()->prepare('
            UPDATE demos SET
                title = ?, slug = ?, category = ?, industry_slug = ?, tagline = ?, summary = ?, description = ?,
                features_json = ?, tech_stack = ?, price_label = ?, price_amount = ?, delivery_time = ?, live_url = ?,
                thumbnail_url = ?, gallery_json = ?, is_featured = ?, is_published = ?, sort_order = ?, updated_at = ?
            WHERE id = ?
        ')->execute([
            $data['title'],
            $data['slug'],
            $data['category'],
            $data['industry_slug'],
            $data['tagline'],
            $data['summary'],
            $data['description'],
            $data['features_json'],
            $data['tech_stack'],
            $data['price_label'],
            $data['price_amount'],
            $data['delivery_time'],
            $data['live_url'],
            $data['thumbnail_url'],
            $data['gallery_json'],
            $data['is_featured'],
            $data['is_published'],
            $data['sort_order'],
            date('Y-m-d H:i:s'),
            $id,
        ]);

        Performance::flushPublicCache();

        $base = Helpers::baseUrl();
        $pingUrls = [$base.'/demo/'.$data['slug'], $base.'/demo', $base.'/'];
        $prevSlug = (string) ($existing['slug'] ?? '');
        if ($prevSlug !== '' && $prevSlug !== $data['slug']) {
            $pingUrls[] = $base.'/demo/'.$prevSlug;
        }
        if ($data['is_published'] === 1 || ! empty($existing['is_published'])) {
            Seo::pingUrlsSilently($pingUrls);
        }

        Helpers::flash('success', 'Đã lưu cập nhật mẫu giao diện.'.($data['live_notice'] ?? ''));
        Helpers::redirect('/admin/demos');
    }

    public function demoDelete(int $id): void
    {
        Auth::requireAdmin();
        $this->requireCsrf('/admin/demos');

        $row = Database::pdo()->prepare('SELECT slug, live_url FROM demos WHERE id = ?');
        $row->execute([$id]);
        $delRow = $row->fetch();
        $delSlug = is_array($delRow) ? (string) ($delRow['slug'] ?? '') : '';
        $delLiveSlug = is_array($delRow) ? Helpers::extractLiveSlug((string) ($delRow['live_url'] ?? '')) : '';
        Database::pdo()->prepare('DELETE FROM demos WHERE id = ?')->execute([$id]);
        if ($delLiveSlug !== '') {
            Helpers::removeDemoPackage($delLiveSlug);
        }
        if ($delSlug !== '') {
            Helpers::removeDemoPackagesForSlug($delSlug);
        }
        Performance::flushPublicCache();
        if ($delSlug !== '') {
            $base = Helpers::baseUrl();
            Seo::pingUrlsSilently([$base.'/demo/'.$delSlug, $base.'/demo', $base.'/']);
        }
        Helpers::flash('success', 'Đã xóa mẫu giao diện.');
        Helpers::redirect('/admin/demos');
    }

    public function demoToggle(int $id): void
    {
        Auth::requireAdmin();
        $this->requireCsrf('/admin/demos');

        Database::pdo()->prepare('UPDATE demos SET is_published = CASE WHEN is_published = 1 THEN 0 ELSE 1 END, updated_at = ? WHERE id = ?')
            ->execute([date('Y-m-d H:i:s'), $id]);
        Performance::flushPublicCache();

        $slugRow = Database::pdo()->prepare('SELECT slug FROM demos WHERE id = ?');
        $slugRow->execute([$id]);
        $tSlug = (string) ($slugRow->fetchColumn() ?: '');
        if ($tSlug !== '') {
            $base = Helpers::baseUrl();
            Seo::pingUrlsSilently([$base.'/demo/'.$tSlug, $base.'/demo', $base.'/']);
        }

        Helpers::flash('success', 'Đã đổi trạng thái hiển thị mẫu giao diện.');
        Helpers::redirect('/admin/demos');
    }

    public function demoRemoveLive(int $id): void
    {
        Auth::requireAdmin();
        $isAjax = strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest'
            || str_contains(strtolower((string) ($_SERVER['HTTP_ACCEPT'] ?? '')), 'application/json');

        if (! Helpers::verifyCsrf($_POST['_csrf'] ?? null)) {
            if ($isAjax) {
                header('Content-Type: application/json; charset=UTF-8');
                http_response_code(419);
                echo json_encode(['ok' => false, 'error' => 'Phiên làm việc đã hết hạn. Vui lòng tải lại trang.'], JSON_UNESCAPED_UNICODE);

                return;
            }
            Helpers::flash('error', 'Phiên làm việc đã hết hạn. Vui lòng thử lại.');
            Helpers::redirect('/admin/demos/'.$id.'/edit');
        }

        $pdo = Database::ensureConnected();
        $stmt = $pdo->prepare('SELECT id, slug, live_url, thumbnail_url FROM demos WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $demo = $stmt->fetch();
        if (! $demo) {
            if ($isAjax) {
                header('Content-Type: application/json; charset=UTF-8');
                http_response_code(404);
                echo json_encode(['ok' => false, 'error' => 'Không tìm thấy mẫu giao diện.'], JSON_UNESCAPED_UNICODE);

                return;
            }
            Helpers::flash('error', 'Không tìm thấy mẫu giao diện.');
            Helpers::redirect('/admin/demos');
        }

        $slug = (string) ($demo['slug'] ?? '');
        $liveUrl = (string) ($demo['live_url'] ?? '');
        $liveSlug = Helpers::extractLiveSlug($liveUrl);

        if ($liveSlug !== '') {
            Helpers::removeDemoPackage($liveSlug);
        }
        if ($slug !== '') {
            Helpers::removeDemoPackagesForSlug($slug);
        }

        $thumb = (string) ($demo['thumbnail_url'] ?? '');
        $nextThumb = $thumb;
        $thumbClean = explode('?', $thumb, 2)[0];
        if (
            ($slug !== '' && (str_contains($thumbClean, '/auto-'.$slug.'.webp') || str_contains($thumbClean, '/snap-'.$slug.'-')))
            || ($liveSlug !== '' && (str_contains($thumbClean, '/auto-'.$liveSlug.'.webp') || str_contains($thumbClean, '/snap-'.$liveSlug.'-')))
        ) {
            $nextThumb = null;
        }

        $pdo->prepare('UPDATE demos SET live_url = NULL, thumbnail_url = ?, updated_at = ? WHERE id = ?')
            ->execute([$nextThumb !== '' ? $nextThumb : null, date('Y-m-d H:i:s'), $id]);

        Performance::flushPublicCache();

        if ($isAjax) {
            header('Content-Type: application/json; charset=UTF-8');
            header('Cache-Control: no-store');
            echo json_encode([
                'ok' => true,
                'message' => 'Đã xóa sạch gói chạy thử cũ trên máy chủ & cơ sở dữ liệu. Bạn có thể chọn tệp .zip mới để tải lên ngay!',
                'cleared_thumb' => ($nextThumb !== $thumb),
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            return;
        }

        Helpers::flash('success', 'Đã xóa sạch gói chạy thử cũ. Bạn có thể tải tệp .zip mới ngay bây giờ.');
        Helpers::redirect('/admin/demos/'.$id.'/edit');
    }

    public function demoCaptureThumb(?int $id = null): void
    {
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store');

        if (! Auth::check()) {
            http_response_code(401);
            echo json_encode(['ok' => false, 'error' => 'Phiên quản trị đã hết hạn. Vui lòng tải lại trang và đăng nhập lại.'], JSON_UNESCAPED_UNICODE);

            return;
        }
        if (! Helpers::verifyCsrf($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'error' => 'Mã bảo mật không hợp lệ. Vui lòng tải lại trang.'], JSON_UNESCAPED_UNICODE);

            return;
        }

        // Release PHP session lock while waiting for external headless renderer
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        @set_time_limit(90);

        $liveUrl = trim((string) ($_POST['live_url'] ?? ''));
        $slug = trim((string) ($_POST['slug'] ?? ''));
        $existing = null;

        if ($id !== null) {
            $stmt = Database::pdo()->prepare('SELECT id, slug, live_url, thumbnail_url FROM demos WHERE id = ? LIMIT 1');
            $stmt->execute([$id]);
            $row = $stmt->fetch();
            if (! is_array($row)) {
                http_response_code(404);
                echo json_encode(['ok' => false, 'error' => 'Không tìm thấy mẫu giao diện.'], JSON_UNESCAPED_UNICODE);

                return;
            }
            $existing = $row;
            if ($slug === '') {
                $slug = (string) ($row['slug'] ?? '');
            }
            if ($liveUrl === '') {
                $liveUrl = (string) ($row['live_url'] ?? '');
            }
            if ($liveUrl === '' && $slug !== '') {
                $liveDir = Helpers::liveDemoDir($slug);
                if (is_file($liveDir.'/index.html') || is_file($liveDir.'/index.htm') || is_file($liveDir.'/index.php')) {
                    $liveUrl = '/live/'.$slug.'/';
                }
            }
        }

        if ($liveUrl === '') {
            http_response_code(422);
            echo json_encode([
                'ok' => false,
                'error' => 'Mẫu này chưa có đường dẫn chạy thử. Hãy tải gói dự án (.zip / .tsx / .html) và bấm Lưu trước, sau đó bấm nút Tự chụp ảnh.',
            ], JSON_UNESCAPED_UNICODE);

            return;
        }

        $captured = Helpers::captureLiveDemoThumbnail($liveUrl, $slug !== '' ? $slug : 'demo');
        if (! $captured['ok']) {
            http_response_code(502);
            echo json_encode($captured, JSON_UNESCAPED_UNICODE);

            return;
        }

        $savedToDb = false;
        if ($existing !== null && ! empty($captured['url'])) {
            Database::ensureConnected()->prepare('UPDATE demos SET thumbnail_url = ?, updated_at = ? WHERE id = ?')
                ->execute([(string) $captured['url'], date('Y-m-d H:i:s'), (int) $existing['id']]);
            Performance::flushPublicCache();
            $savedToDb = true;
        }

        echo json_encode([
            'ok' => true,
            'url' => (string) ($captured['url'] ?? ''),
            'width' => (int) ($captured['width'] ?? 1440),
            'height' => (int) ($captured['height'] ?? 900),
            'kb' => (int) ($captured['kb'] ?? 0),
            'saved' => $savedToDb,
            'message' => sprintf(
                'Đã chụp ảnh đại diện sắc nét (%d×%d px · %d KB WebP)%s.',
                (int) ($captured['width'] ?? 1440),
                (int) ($captured['height'] ?? 900),
                (int) ($captured['kb'] ?? 0),
                $savedToDb ? ' và lưu trực tiếp vào mẫu' : ''
            ),
        ], JSON_UNESCAPED_UNICODE);
    }

    /**
     * @param  array<string, mixed>|null  $existing
     * @return array<string, mixed>
     */
    private function extractDemoPayload(?array $existing): array
    {
        $title = trim((string) ($_POST['title'] ?? ''));
        $rawSlug = trim((string) ($_POST['slug'] ?? ''));
        $category = trim((string) ($_POST['category'] ?? 'corporate'));
        $rawIndustry = trim((string) ($_POST['industry_slug'] ?? ''));
        $industrySlug = ($rawIndustry !== '' && Industries::exists($rawIndustry)) ? $rawIndustry : null;
        $tagline = trim((string) ($_POST['tagline'] ?? ''));
        $summary = trim((string) ($_POST['summary'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $featuresText = trim((string) ($_POST['features_text'] ?? ''));
        $techStack = trim((string) ($_POST['tech_stack'] ?? ''));
        $priceLabel = trim((string) ($_POST['price_label'] ?? ''));
        $deliveryTime = trim((string) ($_POST['delivery_time'] ?? ''));
        $liveUrl = Helpers::sanitizeUrl((string) ($_POST['live_url'] ?? ''));
        $isFeatured = isset($_POST['is_featured']) ? 1 : 0;
        $isPublished = isset($_POST['is_published']) ? 1 : 0;
        $sortOrder = (int) ($_POST['sort_order'] ?? 0);

        if ($title === '') {
            return ['error' => 'Vui lòng nhập tên mẫu giao diện.'];
        }
        if (! array_key_exists($category, Helpers::demoCategories())) {
            $category = 'corporate';
        }
        if ($tagline === '') {
            $tagline = mb_substr($summary !== '' ? $summary : $title, 0, 200);
        }
        if ($summary === '') {
            $summary = $tagline;
        }

        $ignoreId = $existing !== null ? (int) $existing['id'] : null;
        $slug = Helpers::uniqueSlug('demos', $rawSlug !== '' ? $rawSlug : $title, $ignoreId);

        // Handle live demo package (.zip — any language / framework) -> unique /live/<slug>-v<hex>/
        $liveNotice = '';
        $zipErrCode = (int) ($_FILES['demo_zip']['error'] ?? UPLOAD_ERR_NO_FILE);
        $hasNewZip = ! empty($_FILES['demo_zip']['name']) || $zipErrCode !== UPLOAD_ERR_NO_FILE;
        if ($hasNewZip) {
            $liveFolder = Helpers::makeVersionedLiveSlug($slug);
            $pkg = Helpers::installDemoPackage($_FILES['demo_zip'], $liveFolder, $slug);
            if (! $pkg['ok']) {
                return ['error' => (string) ($pkg['error'] ?? 'Lỗi tải gói mã nguồn mẫu.')];
            }

            // Atomic cleanup: wipe ALL previous live package folders (legacy + old versions) only after the new build succeeds
            if ($existing !== null) {
                $oldLiveSlug = Helpers::extractLiveSlug((string) ($existing['live_url'] ?? ''));
                if ($oldLiveSlug !== '' && $oldLiveSlug !== $liveFolder) {
                    Helpers::removeDemoPackage($oldLiveSlug);
                }
                $oldSlug = (string) ($existing['slug'] ?? '');
                if ($oldSlug !== '') {
                    Helpers::removeDemoPackagesForSlug($oldSlug, $liveFolder);
                }
            }
            Helpers::removeDemoPackagesForSlug($slug, $liveFolder);

            $baseLiveUrl = rtrim(explode('?', (string) $pkg['url'], 2)[0], '/').'/';
            $liveUrl = $baseLiveUrl;
            $liveNotice = sprintf(
                ' Đã bung bản chạy thử mới [%s]: %d tệp (%.1f MB) tại %s',
                (string) ($pkg['label'] ?? 'Tự động'),
                (int) ($pkg['files'] ?? 0),
                ((int) ($pkg['size'] ?? 0)) / 1048576,
                $baseLiveUrl
            );
        } elseif (! empty($_POST['remove_live_package']) && $existing !== null) {
            $oldLiveSlug = Helpers::extractLiveSlug((string) ($existing['live_url'] ?? ''));
            if ($oldLiveSlug !== '') {
                Helpers::removeDemoPackage($oldLiveSlug);
            }
            Helpers::removeDemoPackagesForSlug((string) ($existing['slug'] ?? ''));
            Helpers::removeDemoPackagesForSlug($slug);
            if (str_starts_with($liveUrl, '/live/')) {
                $liveUrl = '';
            }
        } elseif ($existing !== null) {
            $oldSlug = (string) ($existing['slug'] ?? '');
            $oldLiveSlug = Helpers::extractLiveSlug((string) ($existing['live_url'] ?? ''));
            if ($oldSlug !== '' && $oldSlug !== $slug && $oldLiveSlug !== '' && is_dir(Helpers::liveDemoDir($oldLiveSlug))) {
                $newLiveFolder = Helpers::makeVersionedLiveSlug($slug);
                Helpers::renameDemoPackage($oldLiveSlug, $newLiveFolder);
                $liveUrl = '/live/'.$newLiveFolder.'/';
            }
        }
        if (! $hasNewZip && empty($_POST['remove_live_package']) && $liveUrl === '') {
            $liveDir = Helpers::liveDemoDir($slug);
            if (is_file($liveDir.'/index.html') || is_file($liveDir.'/index.htm') || is_file($liveDir.'/index.php')) {
                $liveUrl = '/live/'.$slug.'/?v='.time();
            }
        }

        // Handle thumbnail upload or manual URL (empty = Auto preview from uploaded .zip!)
        $thumbUrl = trim((string) ($_POST['thumbnail_url'] ?? ''));
        if (! empty($_POST['use_auto_thumbnail'])) {
            $thumbUrl = '';
        }
        if ($hasNewZip && $thumbUrl !== '' && str_starts_with($thumbUrl, '/uploads/demos/')) {
            $thumbFile = SYNCVIET_PUBLIC.rawurldecode(explode('?', $thumbUrl, 2)[0]);
            if (! is_file($thumbFile)) {
                // Old auto/snap thumbnail belonged to the replaced zip and was cleaned up
                $thumbUrl = '';
            }
        }
        if (! empty($_FILES['thumbnail_file']['name'])) {
            $saved = Helpers::saveUploadedImage($_FILES['thumbnail_file'], 'demos');
            if (! $saved['ok']) {
                return ['error' => (string) ($saved['error'] ?? 'Lỗi tải ảnh đại diện.')];
            }
            $thumbUrl = (string) $saved['url'];
        }
        if (str_starts_with($liveUrl, '/live/') && Helpers::isDefaultSeededThumb($thumbUrl)) {
            $thumbUrl = '';
        }

        // Handle existing gallery retention + new multiple gallery uploads
        $gallery = [];
        $keepGallery = $_POST['keep_gallery'] ?? [];
        if (is_array($keepGallery)) {
            foreach ($keepGallery as $gUrl) {
                if (is_string($gUrl) && trim($gUrl) !== '') {
                    $gallery[] = trim($gUrl);
                }
            }
        }

        if (! empty($_FILES['gallery_files']['name']) && is_array($_FILES['gallery_files']['name'])) {
            $count = count($_FILES['gallery_files']['name']);
            for ($i = 0; $i < min($count, 8); $i++) {
                if (empty($_FILES['gallery_files']['name'][$i])) {
                    continue;
                }
                $single = [
                    'name' => $_FILES['gallery_files']['name'][$i],
                    'type' => $_FILES['gallery_files']['type'][$i] ?? '',
                    'tmp_name' => $_FILES['gallery_files']['tmp_name'][$i] ?? '',
                    'error' => $_FILES['gallery_files']['error'][$i] ?? UPLOAD_ERR_NO_FILE,
                    'size' => $_FILES['gallery_files']['size'][$i] ?? 0,
                ];
                $saved = Helpers::saveUploadedImage($single, 'demos');
                if ($saved['ok'] && isset($saved['url'])) {
                    $gallery[] = (string) $saved['url'];
                }
            }
        }

        $features = [];
        foreach (preg_split('/\r\n|\r|\n/', $featuresText) ?: [] as $line) {
            $clean = trim(preg_replace('/^[\s\-•*]+/u', '', trim($line)) ?? '');
            if ($clean !== '') {
                $features[] = $clean;
            }
        }

        return [
            'error' => null,
            'title' => mb_substr($title, 0, 200),
            'slug' => $slug,
            'category' => $category,
            'industry_slug' => $industrySlug,
            'tagline' => mb_substr($tagline, 0, 255),
            'summary' => $summary,
            'description' => $description,
            'features_json' => json_encode($features, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) ?: '[]',
            'tech_stack' => mb_substr($techStack, 0, 255),
            'price_label' => mb_substr($priceLabel, 0, 100),
            'price_amount' => Helpers::extractPriceAmount($priceLabel),
            'delivery_time' => mb_substr($deliveryTime, 0, 80),
            'live_url' => mb_substr($liveUrl, 0, 500),
            'thumbnail_url' => mb_substr($thumbUrl, 0, 500),
            'gallery_json' => json_encode(array_values(array_unique($gallery)), JSON_UNESCAPED_UNICODE),
            'is_featured' => $isFeatured,
            'is_published' => $isPublished,
            'sort_order' => $sortOrder,
            'live_notice' => $liveNotice,
        ];
    }

    // ==================== QUICK INDUSTRY & INDUSTRIES CRUD ====================

    public function demoQuickIndustry(int $id): void
    {
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store');

        if (! Auth::check()) {
            http_response_code(401);
            echo json_encode(['ok' => false, 'error' => 'Phiên quản trị đã hết hạn. Vui lòng tải lại trang và đăng nhập lại.'], JSON_UNESCAPED_UNICODE);

            return;
        }
        if (! Helpers::verifyCsrf($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'error' => 'Mã bảo mật không hợp lệ. Vui lòng tải lại trang.'], JSON_UNESCAPED_UNICODE);

            return;
        }

        Industries::ensureSchema();
        $pdo = Database::ensureConnected();
        $stmt = $pdo->prepare('SELECT id FROM demos WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        if (! $stmt->fetch()) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'error' => 'Không tìm thấy mẫu giao diện này.'], JSON_UNESCAPED_UNICODE);

            return;
        }

        $rawSlug = trim((string) ($_POST['industry_slug'] ?? ''));
        if ($rawSlug !== '' && ! Industries::exists($rawSlug)) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'error' => 'Ngành nghề không tồn tại hoặc đã bị xóa.'], JSON_UNESCAPED_UNICODE);

            return;
        }

        $saveSlug = $rawSlug !== '' ? $rawSlug : null;
        $pdo->prepare('UPDATE demos SET industry_slug = ?, updated_at = ? WHERE id = ?')
            ->execute([$saveSlug, date('Y-m-d H:i:s'), $id]);
        Performance::flushPublicCache();

        $label = $saveSlug !== null ? Industries::label($saveSlug) : 'Chưa chọn ngành nghề';
        echo json_encode([
            'ok' => true,
            'industry_slug' => $saveSlug ?? '',
            'industry_label' => $label,
            'message' => $saveSlug !== null ? 'Đã lưu: '.$label : 'Đã bỏ chọn ngành nghề',
        ], JSON_UNESCAPED_UNICODE);
    }

    public function industriesIndex(): void
    {
        $admin = Auth::requireAdmin();
        Industries::ensureSchema();
        $industries = Industries::all(false);

        $pdo = Database::pdo();
        $counts = [];
        $rows = $pdo->query("SELECT industry_slug, COUNT(*) AS cnt FROM demos WHERE industry_slug IS NOT NULL AND industry_slug != '' GROUP BY industry_slug")->fetchAll();
        foreach ($rows as $r) {
            $counts[(string) $r['industry_slug']] = (int) $r['cnt'];
        }
        $unassignedCount = (int) $pdo->query("SELECT COUNT(*) FROM demos WHERE industry_slug IS NULL OR industry_slug = ''")->fetchColumn();

        $this->render('admin/industries', [
            'pageTitle' => 'Quản lý Ngành nghề',
            'activeMenu' => 'industries',
            'admin' => $admin,
            'industries' => $industries,
            'counts' => $counts,
            'unassignedCount' => $unassignedCount,
        ]);
    }

    public function industrySave(): void
    {
        Auth::requireAdmin();
        $this->requireCsrf('/admin/industries');
        Industries::ensureSchema();

        $id = (int) ($_POST['id'] ?? 0);
        $name = mb_substr(trim((string) ($_POST['name'] ?? '')), 0, 120);
        $rawSlug = trim((string) ($_POST['slug'] ?? ''));
        $sortOrder = (int) ($_POST['sort_order'] ?? 0);
        $isActive = isset($_POST['is_active']) ? 1 : 0;

        if ($name === '') {
            Helpers::flash('error', 'Vui lòng nhập Tên ngành nghề.');
            Helpers::redirect('/admin/industries');
        }

        $pdo = Database::ensureConnected();
        $now = date('Y-m-d H:i:s');

        if ($id > 0) {
            $prevStmt = $pdo->prepare('SELECT slug FROM industries WHERE id = ? LIMIT 1');
            $prevStmt->execute([$id]);
            $prevSlug = (string) ($prevStmt->fetchColumn() ?: '');
            if ($prevSlug === '') {
                Helpers::flash('error', 'Không tìm thấy ngành nghề cần cập nhật.');
                Helpers::redirect('/admin/industries');
            }

            $slug = Helpers::uniqueSlug('industries', $rawSlug !== '' ? $rawSlug : $name, $id);
            $pdo->prepare('
                UPDATE industries SET name = ?, slug = ?, sort_order = ?, is_active = ?, updated_at = ?
                WHERE id = ?
            ')->execute([$name, $slug, $sortOrder, $isActive, $now, $id]);

            if ($prevSlug !== $slug) {
                $pdo->prepare('UPDATE demos SET industry_slug = ? WHERE industry_slug = ?')
                    ->execute([$slug, $prevSlug]);
            }

            Industries::resetCache();
            Performance::flushPublicCache();
            Helpers::flash('success', 'Đã cập nhật ngành nghề "'.$name.'".');
        } else {
            $slug = Helpers::uniqueSlug('industries', $rawSlug !== '' ? $rawSlug : $name, null);
            if ($sortOrder === 0) {
                $maxSort = (int) $pdo->query('SELECT COALESCE(MAX(sort_order), 0) FROM industries')->fetchColumn();
                $sortOrder = $maxSort + 1;
            }
            $pdo->prepare('
                INSERT INTO industries (name, slug, sort_order, is_active, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, ?)
            ')->execute([$name, $slug, $sortOrder, $isActive, $now, $now]);

            Industries::resetCache();
            Performance::flushPublicCache();
            Helpers::flash('success', 'Đã thêm ngành nghề mới "'.$name.'".');
        }

        Helpers::redirect('/admin/industries');
    }

    public function industryDelete(int $id): void
    {
        Auth::requireAdmin();
        $this->requireCsrf('/admin/industries');
        Industries::ensureSchema();

        $pdo = Database::ensureConnected();
        $stmt = $pdo->prepare('SELECT slug, name FROM industries WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();

        if (! $row) {
            Helpers::flash('error', 'Không tìm thấy ngành nghề để xóa.');
            Helpers::redirect('/admin/industries');
        }

        $pdo->prepare('UPDATE demos SET industry_slug = NULL WHERE industry_slug = ?')
            ->execute([(string) $row['slug']]);
        $pdo->prepare('DELETE FROM industries WHERE id = ?')->execute([$id]);
        Industries::resetCache();
        Performance::flushPublicCache();

        Helpers::flash('success', 'Đã xóa ngành nghề "'.(string) $row['name'].'" (các mẫu liên kết được chuyển về Chưa chọn ngành nghề).');
        Helpers::redirect('/admin/industries');
    }

    // ==================== CONTRACTS & QUOTES ====================

    public function contractsIndex(): void
    {
        $admin = Auth::requireAdmin();
        Contracts::ensureSchema();
        $pdo = Database::pdo();

        $statusFilter = trim((string) ($_GET['status'] ?? 'all'));
        if ($statusFilter !== 'all' && ! array_key_exists($statusFilter, Contracts::statuses())) {
            $statusFilter = 'all';
        }

        if ($statusFilter !== 'all') {
            $stmt = $pdo->prepare('SELECT * FROM contracts WHERE status = ? ORDER BY id DESC');
            $stmt->execute([$statusFilter]);
            $contracts = $stmt->fetchAll();
        } else {
            $contracts = $pdo->query('SELECT * FROM contracts ORDER BY id DESC')->fetchAll();
        }

        $allRows = $pdo->query('SELECT status, total_amount, deposit_amount, deposit_paid, final_paid FROM contracts')->fetchAll();
        $summary = [
            'total_count' => count($allRows),
            'signed_count' => 0,
            'signed_value' => 0,
            'collected_value' => 0,
        ];
        foreach ($allRows as $r) {
            $st = (string) ($r['status'] ?? '');
            $tot = (int) ($r['total_amount'] ?? 0);
            $dep = (int) ($r['deposit_amount'] ?? 0);
            if (in_array($st, ['signed', 'in_progress', 'completed'], true)) {
                $summary['signed_count']++;
                $summary['signed_value'] += $tot;
            }
            if (! empty($r['final_paid'])) {
                $summary['collected_value'] += $tot;
            } elseif (! empty($r['deposit_paid'])) {
                $summary['collected_value'] += $dep;
            }
        }

        $this->render('admin/contracts', [
            'pageTitle' => 'Hợp đồng & Bảng giá Online',
            'activeMenu' => 'contracts',
            'admin' => $admin,
            'contracts' => $contracts,
            'statusFilter' => $statusFilter,
            'summary' => $summary,
            'baseUrl' => Helpers::baseUrl(),
        ]);
    }

    public function contractCreateForm(): void
    {
        $admin = Auth::requireAdmin();
        Contracts::ensureSchema();
        $settings = Settings::all();

        $defaultContract = [
            'id' => 0,
            'contract_code' => Contracts::generateCode(),
            'access_token' => '',
            'title' => 'HỢP ĐỒNG DỊCH VỤ THIẾT KẾ & VẬN HÀNH WEBSITE',
            'project_name' => '',
            'contract_date' => date('Y-m-d'),
            'valid_until' => date('Y-m-d', strtotime('+14 days')),
            'delivery_estimate' => '5 – 7 ngày làm việc',
            'client_name' => '',
            'client_company' => '',
            'client_phone' => '',
            'client_email' => '',
            'client_id_number' => '',
            'client_address' => '',
            'provider_name' => $settings['contract_provider_name'] ?? ($settings['site_name'] ?? 'SyncViet'),
            'provider_rep' => $settings['contract_provider_rep'] ?? ($admin['name'] ?? ''),
            'provider_id_number' => $settings['contract_provider_id'] ?? '',
            'provider_phone' => $settings['hotline'] ?? '',
            'provider_email' => $settings['email'] ?? '',
            'provider_address' => $settings['address'] ?? 'TP. Hồ Chí Minh, Việt Nam',
            'items' => Contracts::presetTemplates()['landing']['items'],
            'discount_amount' => 0,
            'discount_note' => '',
            'deposit_percent' => 50,
            'deposit_paid' => 0,
            'final_paid' => 0,
            'renewal_price' => 500000,
            'renewal_note' => 'Bao gồm gia hạn lưu trữ máy chủ, chứng chỉ bảo mật HTTPS, sao lưu dữ liệu & bảo trì kỹ thuật 12 tháng',
            'bank_bin' => $settings['contract_bank_bin'] ?? '',
            'bank_name' => $settings['contract_bank_name'] ?? '',
            'bank_account' => $settings['contract_bank_account'] ?? '',
            'bank_holder' => $settings['contract_bank_holder'] ?? '',
            'clauses' => Contracts::defaultClauses(),
            'status' => 'sent',
            'provider_signed_name' => $settings['contract_provider_rep'] ?? ($settings['site_name'] ?? 'SyncViet'),
            'admin_note' => '',
        ];

        $this->render('admin/contract_form', [
            'pageTitle' => 'Tạo Hợp đồng & Bảng giá mới',
            'activeMenu' => 'contracts',
            'admin' => $admin,
            'contract' => $defaultContract,
            'isEdit' => false,
            'baseUrl' => Helpers::baseUrl(),
        ]);
    }

    public function contractStore(): void
    {
        Auth::requireAdmin();
        $this->requireCsrf('/admin/contracts');
        Contracts::ensureSchema();

        $data = $this->extractContractPayload(null);
        if ($data['error'] !== null) {
            Helpers::flash('error', (string) $data['error']);
            Helpers::redirect('/admin/contracts/create');
        }

        $pdo = Database::ensureConnected();
        $now = date('Y-m-d H:i:s');
        $token = Contracts::generateAccessToken();

        $stmt = $pdo->prepare('
            INSERT INTO contracts (
                contract_code, access_token, title, project_name, contract_date, valid_until, delivery_estimate,
                client_name, client_company, client_phone, client_email, client_id_number, client_address,
                provider_name, provider_rep, provider_id_number, provider_phone, provider_email, provider_address,
                items_json, discount_amount, discount_note, subtotal_amount, total_amount,
                deposit_percent, deposit_amount, deposit_paid, deposit_paid_at, final_paid, final_paid_at,
                renewal_price, renewal_note, bank_bin, bank_name, bank_account, bank_holder,
                clauses_json, status, provider_signed_name, admin_note, created_at, updated_at
            ) VALUES (
                ?, ?, ?, ?, ?, ?, ?,
                ?, ?, ?, ?, ?, ?,
                ?, ?, ?, ?, ?, ?,
                ?, ?, ?, ?, ?,
                ?, ?, ?, ?, ?, ?,
                ?, ?, ?, ?, ?, ?,
                ?, ?, ?, ?, ?, ?
            )
        ');
        $stmt->execute([
            $data['contract_code'],
            $token,
            $data['title'],
            $data['project_name'],
            $data['contract_date'],
            $data['valid_until'],
            $data['delivery_estimate'],
            $data['client_name'],
            $data['client_company'],
            $data['client_phone'],
            $data['client_email'],
            $data['client_id_number'],
            $data['client_address'],
            $data['provider_name'],
            $data['provider_rep'],
            $data['provider_id_number'],
            $data['provider_phone'],
            $data['provider_email'],
            $data['provider_address'],
            $data['items_json'],
            $data['discount_amount'],
            $data['discount_note'],
            $data['subtotal_amount'],
            $data['total_amount'],
            $data['deposit_percent'],
            $data['deposit_amount'],
            $data['deposit_paid'],
            $data['deposit_paid'] ? $now : null,
            $data['final_paid'],
            $data['final_paid'] ? $now : null,
            $data['renewal_price'],
            $data['renewal_note'],
            $data['bank_bin'],
            $data['bank_name'],
            $data['bank_account'],
            $data['bank_holder'],
            $data['clauses_json'],
            $data['status'],
            $data['provider_signed_name'],
            $data['admin_note'],
            $now,
            $now,
        ]);

        $newId = (int) $pdo->lastInsertId();
        Helpers::flash('success', 'Đã tạo hợp đồng '.$data['contract_code'].'! Bạn có thể sao chép link gửi trực tiếp cho khách.');
        Helpers::redirect("/admin/contracts/{$newId}/edit");
    }

    public function contractEditForm(int $id): void
    {
        $admin = Auth::requireAdmin();
        Contracts::ensureSchema();
        $stmt = Database::pdo()->prepare('SELECT * FROM contracts WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();

        if (! $row) {
            Helpers::flash('error', 'Không tìm thấy hợp đồng này.');
            Helpers::redirect('/admin/contracts');
        }

        $row['items'] = Contracts::decodeItems((string) ($row['items_json'] ?? '[]'));
        $row['clauses'] = Contracts::decodeClauses((string) ($row['clauses_json'] ?? '[]'));

        $this->render('admin/contract_form', [
            'pageTitle' => 'Chỉnh sửa Hợp đồng '.$row['contract_code'],
            'activeMenu' => 'contracts',
            'admin' => $admin,
            'contract' => $row,
            'isEdit' => true,
            'baseUrl' => Helpers::baseUrl(),
        ]);
    }

    public function contractUpdate(int $id): void
    {
        Auth::requireAdmin();
        $this->requireCsrf('/admin/contracts');
        Contracts::ensureSchema();

        $pdo = Database::ensureConnected();
        $stmt = $pdo->prepare('SELECT * FROM contracts WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $existing = $stmt->fetch();
        if (! $existing) {
            Helpers::flash('error', 'Không tìm thấy hợp đồng.');
            Helpers::redirect('/admin/contracts');
        }

        $data = $this->extractContractPayload($existing);
        if ($data['error'] !== null) {
            Helpers::flash('error', (string) $data['error']);
            Helpers::redirect("/admin/contracts/{$id}/edit");
        }

        $now = date('Y-m-d H:i:s');
        $depositPaidAt = $data['deposit_paid']
            ? ($existing['deposit_paid_at'] ?: $now)
            : null;
        $finalPaidAt = $data['final_paid']
            ? ($existing['final_paid_at'] ?: $now)
            : null;

        $pdo->prepare('
            UPDATE contracts SET
                contract_code = ?, title = ?, project_name = ?, contract_date = ?, valid_until = ?, delivery_estimate = ?,
                client_name = ?, client_company = ?, client_phone = ?, client_email = ?, client_id_number = ?, client_address = ?,
                provider_name = ?, provider_rep = ?, provider_id_number = ?, provider_phone = ?, provider_email = ?, provider_address = ?,
                items_json = ?, discount_amount = ?, discount_note = ?, subtotal_amount = ?, total_amount = ?,
                deposit_percent = ?, deposit_amount = ?, deposit_paid = ?, deposit_paid_at = ?, final_paid = ?, final_paid_at = ?,
                renewal_price = ?, renewal_note = ?, bank_bin = ?, bank_name = ?, bank_account = ?, bank_holder = ?,
                clauses_json = ?, status = ?, provider_signed_name = ?, admin_note = ?, updated_at = ?
            WHERE id = ?
        ')->execute([
            $data['contract_code'],
            $data['title'],
            $data['project_name'],
            $data['contract_date'],
            $data['valid_until'],
            $data['delivery_estimate'],
            $data['client_name'],
            $data['client_company'],
            $data['client_phone'],
            $data['client_email'],
            $data['client_id_number'],
            $data['client_address'],
            $data['provider_name'],
            $data['provider_rep'],
            $data['provider_id_number'],
            $data['provider_phone'],
            $data['provider_email'],
            $data['provider_address'],
            $data['items_json'],
            $data['discount_amount'],
            $data['discount_note'],
            $data['subtotal_amount'],
            $data['total_amount'],
            $data['deposit_percent'],
            $data['deposit_amount'],
            $data['deposit_paid'],
            $depositPaidAt,
            $data['final_paid'],
            $finalPaidAt,
            $data['renewal_price'],
            $data['renewal_note'],
            $data['bank_bin'],
            $data['bank_name'],
            $data['bank_account'],
            $data['bank_holder'],
            $data['clauses_json'],
            $data['status'],
            $data['provider_signed_name'],
            $data['admin_note'],
            $now,
            $id,
        ]);

        Helpers::flash('success', 'Đã lưu cập nhật hợp đồng '.$data['contract_code'].'. Link gửi khách đã tự động đồng bộ nội dung mới nhất!');
        Helpers::redirect("/admin/contracts/{$id}/edit");
    }

    public function contractResetSignature(int $id): void
    {
        Auth::requireAdmin();
        $this->requireCsrf('/admin/contracts');
        Contracts::ensureSchema();

        Database::ensureConnected()->prepare("
            UPDATE contracts
            SET client_signed_name = NULL, client_signature_data = NULL, client_signed_note = NULL,
                client_signed_at = NULL, client_signed_ip = NULL, status = 'sent', updated_at = ?
            WHERE id = ?
        ")->execute([date('Y-m-d H:i:s'), $id]);

        Helpers::flash('success', 'Đã mở khóa chữ ký — khách hàng có thể xem bản cập nhật và ký xác nhận lại.');
        Helpers::redirect("/admin/contracts/{$id}/edit");
    }

    public function contractDuplicate(int $id): void
    {
        Auth::requireAdmin();
        $this->requireCsrf('/admin/contracts');
        Contracts::ensureSchema();

        $pdo = Database::ensureConnected();
        $stmt = $pdo->prepare('SELECT * FROM contracts WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $src = $stmt->fetch();
        if (! $src) {
            Helpers::flash('error', 'Không tìm thấy hợp đồng để nhân bản.');
            Helpers::redirect('/admin/contracts');
        }

        $newCode = Contracts::generateCode();
        $newToken = Contracts::generateAccessToken();
        $now = date('Y-m-d H:i:s');

        $items = Contracts::decodeItems((string) ($src['items_json'] ?? '[]'));
        foreach ($items as &$it) {
            $it['status'] = 'pending';
        }
        unset($it);

        $pdo->prepare('
            INSERT INTO contracts (
                contract_code, access_token, title, project_name, contract_date, valid_until, delivery_estimate,
                client_name, client_company, client_phone, client_email, client_id_number, client_address,
                provider_name, provider_rep, provider_id_number, provider_phone, provider_email, provider_address,
                items_json, discount_amount, discount_note, subtotal_amount, total_amount,
                deposit_percent, deposit_amount, deposit_paid, deposit_paid_at, final_paid, final_paid_at,
                renewal_price, renewal_note, bank_bin, bank_name, bank_account, bank_holder,
                clauses_json, status, provider_signed_name, admin_note, created_at, updated_at
            ) VALUES (
                ?, ?, ?, ?, ?, ?, ?,
                ?, ?, ?, ?, ?, ?,
                ?, ?, ?, ?, ?, ?,
                ?, ?, ?, ?, ?,
                ?, ?, 0, NULL, 0, NULL,
                ?, ?, ?, ?, ?, ?,
                ?, ?, ?, ?, ?, ?
            )
        ')->execute([
            $newCode,
            $newToken,
            (string) $src['title'],
            (string) $src['project_name'].' (Bản sao)',
            date('Y-m-d'),
            date('Y-m-d', strtotime('+14 days')),
            (string) ($src['delivery_estimate'] ?? ''),
            (string) $src['client_name'],
            $src['client_company'],
            $src['client_phone'],
            $src['client_email'],
            $src['client_id_number'],
            $src['client_address'],
            (string) $src['provider_name'],
            $src['provider_rep'],
            $src['provider_id_number'],
            $src['provider_phone'],
            $src['provider_email'],
            $src['provider_address'],
            json_encode($items, JSON_UNESCAPED_UNICODE) ?: '[]',
            (int) $src['discount_amount'],
            $src['discount_note'],
            (int) $src['subtotal_amount'],
            (int) $src['total_amount'],
            (int) $src['deposit_percent'],
            (int) $src['deposit_amount'],
            (int) $src['renewal_price'],
            $src['renewal_note'],
            $src['bank_bin'],
            $src['bank_name'],
            $src['bank_account'],
            $src['bank_holder'],
            (string) $src['clauses_json'],
            'draft',
            $src['provider_signed_name'],
            $src['admin_note'],
            $now,
            $now,
        ]);

        $newId = (int) $pdo->lastInsertId();
        Helpers::flash('success', 'Đã nhân bản sang hợp đồng mới '.$newCode.'! Bạn có thể sửa tên khách và giá ngay.');
        Helpers::redirect("/admin/contracts/{$newId}/edit");
    }

    public function contractDelete(int $id): void
    {
        Auth::requireAdmin();
        $this->requireCsrf('/admin/contracts');
        Contracts::ensureSchema();

        Database::ensureConnected()->prepare('DELETE FROM contracts WHERE id = ?')->execute([$id]);
        Helpers::flash('success', 'Đã xóa hợp đồng.');
        Helpers::redirect('/admin/contracts');
    }

    /**
     * @param  array<string, mixed>|null  $existing
     * @return array<string, mixed>
     */
    private function extractContractPayload(?array $existing): array
    {
        $pdo = Database::ensureConnected();
        $rawCode = strtoupper(trim((string) ($_POST['contract_code'] ?? '')));
        $code = preg_replace('/[^A-Z0-9\-_]/', '', $rawCode) ?? '';
        if ($code === '') {
            $code = Contracts::generateCode();
        }
        $ignoreId = $existing !== null ? (int) $existing['id'] : 0;
        $chk = $pdo->prepare('SELECT COUNT(*) FROM contracts WHERE contract_code = ? AND id != ?');
        $chk->execute([$code, $ignoreId]);
        if ((int) $chk->fetchColumn() > 0) {
            return ['error' => 'Mã hợp đồng "'.$code.'" đã tồn tại. Vui lòng chọn mã khác.'];
        }

        $title = mb_substr(trim((string) ($_POST['title'] ?? 'HỢP ĐỒNG DỊCH VỤ THIẾT KẾ & VẬN HÀNH WEBSITE')), 0, 220);
        $projectName = mb_substr(trim((string) ($_POST['project_name'] ?? '')), 0, 220);
        $clientName = mb_substr(trim((string) ($_POST['client_name'] ?? '')), 0, 160);
        $providerName = mb_substr(trim((string) ($_POST['provider_name'] ?? Settings::get('site_name', 'SyncViet'))), 0, 160);

        if ($projectName === '' || $clientName === '') {
            return ['error' => 'Vui lòng nhập Tên dự án và Tên khách hàng (Bên A).'];
        }

        $itemsJsonRaw = (string) ($_POST['items_payload'] ?? '[]');
        $decodedItems = json_decode($itemsJsonRaw, true);
        $items = Contracts::normalizeItems(is_array($decodedItems) ? $decodedItems : []);
        if ($items === []) {
            return ['error' => 'Bảng kê hạng mục cần ít nhất 1 dòng có tên hạng mục.'];
        }

        $clausesJsonRaw = (string) ($_POST['clauses_payload'] ?? '[]');
        $decodedClauses = json_decode($clausesJsonRaw, true);
        $clauses = Contracts::normalizeClauses(is_array($decodedClauses) ? $decodedClauses : []);

        $discount = (int) (preg_replace('/[^\d]/', '', (string) ($_POST['discount_amount'] ?? '0')) ?? '0');
        $depositPct = (int) ($_POST['deposit_percent'] ?? 50);
        $totals = Contracts::computeTotals($items, $discount, $depositPct);
        $renewalPrice = (int) (preg_replace('/[^\d]/', '', (string) ($_POST['renewal_price'] ?? '0')) ?? '0');

        $status = trim((string) ($_POST['status'] ?? 'sent'));
        if (! array_key_exists($status, Contracts::statuses())) {
            $status = 'sent';
        }

        $bankBin = trim((string) ($_POST['bank_bin'] ?? ''));
        $bankName = trim((string) ($_POST['bank_name'] ?? ''));
        if ($bankName === '' && $bankBin !== '' && isset(Contracts::supportedBanks()[$bankBin])) {
            $bankName = Contracts::supportedBanks()[$bankBin];
        }

        return [
            'error' => null,
            'contract_code' => mb_substr($code, 0, 40),
            'title' => $title !== '' ? $title : 'HỢP ĐỒNG DỊCH VỤ THIẾT KẾ & VẬN HÀNH WEBSITE',
            'project_name' => $projectName,
            'contract_date' => mb_substr(trim((string) ($_POST['contract_date'] ?? date('Y-m-d'))), 0, 30),
            'valid_until' => mb_substr(trim((string) ($_POST['valid_until'] ?? '')), 0, 30) ?: null,
            'delivery_estimate' => mb_substr(trim((string) ($_POST['delivery_estimate'] ?? '')), 0, 120),
            'client_name' => $clientName,
            'client_company' => mb_substr(trim((string) ($_POST['client_company'] ?? '')), 0, 200) ?: null,
            'client_phone' => mb_substr(trim((string) ($_POST['client_phone'] ?? '')), 0, 60) ?: null,
            'client_email' => mb_substr(trim((string) ($_POST['client_email'] ?? '')), 0, 160) ?: null,
            'client_id_number' => mb_substr(trim((string) ($_POST['client_id_number'] ?? '')), 0, 60) ?: null,
            'client_address' => mb_substr(trim((string) ($_POST['client_address'] ?? '')), 0, 255) ?: null,
            'provider_name' => $providerName !== '' ? $providerName : 'SyncViet',
            'provider_rep' => mb_substr(trim((string) ($_POST['provider_rep'] ?? '')), 0, 160) ?: null,
            'provider_id_number' => mb_substr(trim((string) ($_POST['provider_id_number'] ?? '')), 0, 60) ?: null,
            'provider_phone' => mb_substr(trim((string) ($_POST['provider_phone'] ?? '')), 0, 60) ?: null,
            'provider_email' => mb_substr(trim((string) ($_POST['provider_email'] ?? '')), 0, 160) ?: null,
            'provider_address' => mb_substr(trim((string) ($_POST['provider_address'] ?? '')), 0, 255) ?: null,
            'items_json' => json_encode($items, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) ?: '[]',
            'discount_amount' => $totals['discount'],
            'discount_note' => mb_substr(trim((string) ($_POST['discount_note'] ?? '')), 0, 200) ?: null,
            'subtotal_amount' => $totals['subtotal'],
            'total_amount' => $totals['total'],
            'deposit_percent' => $totals['deposit_percent'],
            'deposit_amount' => $totals['deposit_amount'],
            'deposit_paid' => isset($_POST['deposit_paid']) ? 1 : 0,
            'final_paid' => isset($_POST['final_paid']) ? 1 : 0,
            'renewal_price' => max(0, $renewalPrice),
            'renewal_note' => mb_substr(trim((string) ($_POST['renewal_note'] ?? '')), 0, 255) ?: null,
            'bank_bin' => mb_substr($bankBin, 0, 30) ?: null,
            'bank_name' => mb_substr($bankName, 0, 120) ?: null,
            'bank_account' => mb_substr(trim((string) ($_POST['bank_account'] ?? '')), 0, 60) ?: null,
            'bank_holder' => mb_substr(trim((string) ($_POST['bank_holder'] ?? '')), 0, 140) ?: null,
            'clauses_json' => json_encode($clauses, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) ?: '[]',
            'status' => $status,
            'provider_signed_name' => mb_substr(trim((string) ($_POST['provider_signed_name'] ?? '')), 0, 160) ?: null,
            'admin_note' => trim((string) ($_POST['admin_note'] ?? '')) ?: null,
        ];
    }

    // ==================== LEADS ====================

    public function leadsIndex(): void
    {
        $admin = Auth::requireAdmin();
        $statusFilter = trim((string) ($_GET['status'] ?? 'all'));
        $pdo = Database::pdo();

        if ($statusFilter !== 'all' && array_key_exists($statusFilter, Helpers::leadStatuses())) {
            $stmt = $pdo->prepare('SELECT * FROM leads WHERE status = ? ORDER BY id DESC');
            $stmt->execute([$statusFilter]);
            $leads = $stmt->fetchAll();
        } else {
            $statusFilter = 'all';
            $leads = $pdo->query('SELECT * FROM leads ORDER BY id DESC')->fetchAll();
        }

        $this->render('admin/leads', [
            'pageTitle' => 'Khách hàng yêu cầu báo giá',
            'activeMenu' => 'leads',
            'admin' => $admin,
            'leads' => $leads,
            'statusFilter' => $statusFilter,
        ]);
    }

    public function leadUpdateStatus(int $id): void
    {
        Auth::requireAdmin();
        $this->requireCsrf('/admin/leads');

        $status = trim((string) ($_POST['status'] ?? 'new'));
        if (! array_key_exists($status, Helpers::leadStatuses())) {
            $status = 'new';
        }
        $note = trim((string) ($_POST['admin_note'] ?? ''));

        Database::pdo()->prepare('UPDATE leads SET status = ?, admin_note = ?, updated_at = ? WHERE id = ?')
            ->execute([$status, $note !== '' ? $note : null, date('Y-m-d H:i:s'), $id]);

        Helpers::flash('success', 'Đã cập nhật trạng thái khách hàng.');
        Helpers::redirect('/admin/leads');
    }

    public function leadDelete(int $id): void
    {
        Auth::requireAdmin();
        $this->requireCsrf('/admin/leads');

        Database::pdo()->prepare('DELETE FROM leads WHERE id = ?')->execute([$id]);
        Helpers::flash('success', 'Đã xóa yêu cầu báo giá.');
        Helpers::redirect('/admin/leads');
    }

    // ==================== PACKAGES ====================

    public function packagesIndex(): void
    {
        $admin = Auth::requireAdmin();
        $packages = Database::pdo()->query('SELECT * FROM packages ORDER BY sort_order ASC, id ASC')->fetchAll();

        $this->render('admin/packages', [
            'pageTitle' => 'Quản lý Các gói dịch vụ',
            'activeMenu' => 'packages',
            'admin' => $admin,
            'packages' => $packages,
        ]);
    }

    public function packageSave(): void
    {
        Auth::requireAdmin();
        $this->requireCsrf('/admin/packages');

        $id = (int) ($_POST['id'] ?? 0);
        $name = trim((string) ($_POST['name'] ?? ''));
        $badge = trim((string) ($_POST['badge'] ?? ''));
        $priceDisplay = trim((string) ($_POST['price_display'] ?? ''));
        $billingNote = trim((string) ($_POST['billing_note'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $featuresText = trim((string) ($_POST['features_text'] ?? ''));
        $isPopular = isset($_POST['is_popular']) ? 1 : 0;
        $isActive = isset($_POST['is_active']) ? 1 : 0;
        $sortOrder = (int) ($_POST['sort_order'] ?? 0);

        if ($name === '') {
            Helpers::flash('error', 'Vui lòng nhập Tên gói dịch vụ.');
            Helpers::redirect('/admin/packages');
        }

        $features = [];
        foreach (preg_split('/\r\n|\r|\n/', $featuresText) ?: [] as $line) {
            $clean = trim(preg_replace('/^[\s\-•*]+/u', '', trim($line)) ?? '');
            if ($clean !== '') {
                $features[] = $clean;
            }
        }
        $featuresJson = json_encode($features, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) ?: '[]';
        $now = date('Y-m-d H:i:s');

        if ($id > 0) {
            Database::pdo()->prepare('
                UPDATE packages SET name = ?, badge = ?, price_display = ?, billing_note = ?, description = ?,
                features_json = ?, is_popular = ?, is_active = ?, sort_order = ?, updated_at = ?
                WHERE id = ?
            ')->execute([$name, $badge, $priceDisplay, $billingNote, $description, $featuresJson, $isPopular, $isActive, $sortOrder, $now, $id]);
            Helpers::flash('success', 'Đã cập nhật gói dịch vụ.');
        } else {
            Database::pdo()->prepare('
                INSERT INTO packages (name, badge, price_display, billing_note, description, features_json, is_popular, is_active, sort_order, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ')->execute([$name, $badge, $priceDisplay, $billingNote, $description, $featuresJson, $isPopular, $isActive, $sortOrder, $now, $now]);
            Helpers::flash('success', 'Đã thêm gói dịch vụ mới.');
        }

        Performance::flushPublicCache();
        Helpers::redirect('/admin/packages');
    }

    public function packageDelete(int $id): void
    {
        Auth::requireAdmin();
        $this->requireCsrf('/admin/packages');

        Database::pdo()->prepare('DELETE FROM packages WHERE id = ?')->execute([$id]);
        Performance::flushPublicCache();
        Helpers::flash('success', 'Đã xóa gói dịch vụ.');
        Helpers::redirect('/admin/packages');
    }

    // ==================== BLOG POSTS ====================

    public function postsIndex(): void
    {
        $admin = Auth::requireAdmin();
        Seo::ensureSchema();
        $posts = Database::pdo()->query('SELECT * FROM posts ORDER BY id DESC')->fetchAll();

        $this->render('admin/posts', [
            'pageTitle' => 'Quản lý Bài viết chuyên môn',
            'activeMenu' => 'posts',
            'admin' => $admin,
            'posts' => $posts,
        ]);
    }

    public function postCreateForm(): void
    {
        $admin = Auth::requireAdmin();
        Seo::ensureSchema();
        $this->render('admin/post_form', [
            'pageTitle' => 'Viết bài chuyên môn mới',
            'activeMenu' => 'posts',
            'admin' => $admin,
            'post' => null,
        ]);
    }

    public function postStore(): void
    {
        Auth::requireAdmin();
        $this->requireCsrf('/admin/posts');
        Seo::ensureSchema();

        $title = trim((string) ($_POST['title'] ?? ''));
        $rawSlug = trim((string) ($_POST['slug'] ?? ''));
        $category = trim((string) ($_POST['category'] ?? 'Kiến thức Trang web'));
        $excerpt = trim((string) ($_POST['excerpt'] ?? ''));
        $content = trim((string) ($_POST['content'] ?? ''));
        $isPublished = isset($_POST['is_published']) ? 1 : 0;
        $scheduledAt = $this->parseScheduledAt((string) ($_POST['scheduled_at'] ?? ''));
        if ($scheduledAt !== null) {
            $isPublished = 0;
        }

        if ($title === '' || $content === '') {
            Helpers::flash('error', 'Vui lòng nhập tiêu đề và nội dung bài viết.');
            Helpers::redirect('/admin/posts/create');
        }

        $coverUrl = trim((string) ($_POST['cover_url'] ?? ''));
        if (! empty($_FILES['cover_file']['name'])) {
            $saved = Helpers::saveUploadedImage($_FILES['cover_file'], 'posts');
            if (! $saved['ok']) {
                Helpers::flash('error', (string) ($saved['error'] ?? 'Lỗi tải ảnh bìa.'));
                Helpers::redirect('/admin/posts/create');
            }
            $coverUrl = (string) $saved['url'];
        }

        $slug = Helpers::uniqueSlug('posts', $rawSlug !== '' ? $rawSlug : $title);
        if ($excerpt === '') {
            $excerpt = mb_substr(preg_replace('/\s+/', ' ', $content) ?? '', 0, 180);
        }
        $now = date('Y-m-d H:i:s');

        Database::pdo()->prepare('
            INSERT INTO posts (title, slug, category, excerpt, content, cover_url, is_published, views_count, published_at, scheduled_at, created_at, updated_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, 0, ?, ?, ?, ?)
        ')->execute([$title, $slug, $category, $excerpt, $content, $coverUrl !== '' ? $coverUrl : null, $isPublished, $isPublished ? $now : null, $scheduledAt, $now, $now]);
        Performance::flushPublicCache();

        if ($scheduledAt !== null) {
            Helpers::flash('success', 'Đã hẹn lịch tự động đăng bài vào '.Helpers::formatDateTime($scheduledAt).'!');
        } elseif ($isPublished === 1) {
            $base = Helpers::baseUrl();
            Seo::pingUrlsSilently([$base.'/bai-viet/'.$slug, $base.'/bai-viet', $base.'/']);
            Helpers::flash('success', 'Đã đăng bài viết mới! Đường dẫn đã tự động thêm vào sơ đồ trang & gửi IndexNow.');
        } else {
            Helpers::flash('success', 'Đã lưu bản nháp bài viết.');
        }
        Helpers::redirect('/admin/posts');
    }

    public function postEditForm(int $id): void
    {
        $admin = Auth::requireAdmin();
        Seo::ensureSchema();
        $stmt = Database::pdo()->prepare('SELECT * FROM posts WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $post = $stmt->fetch();

        if (! $post) {
            Helpers::flash('error', 'Không tìm thấy bài viết.');
            Helpers::redirect('/admin/posts');
        }

        $this->render('admin/post_form', [
            'pageTitle' => 'Chỉnh sửa bài viết',
            'activeMenu' => 'posts',
            'admin' => $admin,
            'post' => $post,
        ]);
    }

    public function postUpdate(int $id): void
    {
        Auth::requireAdmin();
        $this->requireCsrf('/admin/posts');
        Seo::ensureSchema();

        $stmt = Database::pdo()->prepare('SELECT * FROM posts WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $existing = $stmt->fetch();
        if (! $existing) {
            Helpers::flash('error', 'Không tìm thấy bài viết.');
            Helpers::redirect('/admin/posts');
        }

        $title = trim((string) ($_POST['title'] ?? ''));
        $rawSlug = trim((string) ($_POST['slug'] ?? ''));
        $category = trim((string) ($_POST['category'] ?? 'Kiến thức Trang web'));
        $excerpt = trim((string) ($_POST['excerpt'] ?? ''));
        $content = trim((string) ($_POST['content'] ?? ''));
        $isPublished = isset($_POST['is_published']) ? 1 : 0;
        $scheduledAt = $this->parseScheduledAt((string) ($_POST['scheduled_at'] ?? ''));
        if ($scheduledAt !== null) {
            $isPublished = 0;
        }

        if ($title === '' || $content === '') {
            Helpers::flash('error', 'Vui lòng nhập tiêu đề và nội dung bài viết.');
            Helpers::redirect("/admin/posts/{$id}/edit");
        }

        $coverUrl = trim((string) ($_POST['cover_url'] ?? ($existing['cover_url'] ?? '')));
        if (! empty($_FILES['cover_file']['name'])) {
            $saved = Helpers::saveUploadedImage($_FILES['cover_file'], 'posts');
            if (! $saved['ok']) {
                Helpers::flash('error', (string) ($saved['error'] ?? 'Lỗi tải ảnh bìa.'));
                Helpers::redirect("/admin/posts/{$id}/edit");
            }
            $coverUrl = (string) $saved['url'];
        }

        $slug = Helpers::uniqueSlug('posts', $rawSlug !== '' ? $rawSlug : $title, $id);
        $now = date('Y-m-d H:i:s');
        $publishedAt = $existing['published_at'] ?: ($isPublished ? $now : null);
        if ($scheduledAt !== null) {
            $publishedAt = null;
        }

        Database::pdo()->prepare('
            UPDATE posts SET title = ?, slug = ?, category = ?, excerpt = ?, content = ?, cover_url = ?, is_published = ?, published_at = ?, scheduled_at = ?, updated_at = ?
            WHERE id = ?
        ')->execute([$title, $slug, $category, $excerpt, $content, $coverUrl !== '' ? $coverUrl : null, $isPublished, $publishedAt, $scheduledAt, $now, $id]);
        Performance::flushPublicCache();

        if ($isPublished === 1 || ! empty($existing['is_published'])) {
            $base = Helpers::baseUrl();
            $pingUrls = [$base.'/bai-viet/'.$slug, $base.'/bai-viet', $base.'/'];
            $prevSlug = (string) ($existing['slug'] ?? '');
            if ($prevSlug !== '' && $prevSlug !== $slug) {
                $pingUrls[] = $base.'/bai-viet/'.$prevSlug;
            }
            Seo::pingUrlsSilently($pingUrls);
        }

        Helpers::flash('success', $scheduledAt !== null
            ? 'Đã cập nhật lịch tự động đăng bài vào '.Helpers::formatDateTime($scheduledAt).'.'
            : 'Đã lưu bài viết.');
        Helpers::redirect('/admin/posts');
    }

    public function postDelete(int $id): void
    {
        Auth::requireAdmin();
        $this->requireCsrf('/admin/posts');

        $row = Database::pdo()->prepare('SELECT slug, is_published FROM posts WHERE id = ?');
        $row->execute([$id]);
        $postRow = $row->fetch();

        Database::pdo()->prepare('DELETE FROM posts WHERE id = ?')->execute([$id]);
        Performance::flushPublicCache();
        if ($postRow && ! empty($postRow['is_published'])) {
            $base = Helpers::baseUrl();
            Seo::pingUrlsSilently([$base.'/bai-viet/'.(string) $postRow['slug'], $base.'/bai-viet', $base.'/']);
        }
        Helpers::flash('success', 'Đã xóa bài viết.');
        Helpers::redirect('/admin/posts');
    }

    private function parseScheduledAt(string $raw): ?string
    {
        $clean = trim($raw);
        if ($clean === '') {
            return null;
        }
        $ts = strtotime(str_replace('T', ' ', $clean));
        if ($ts === false || $ts <= time()) {
            return null;
        }

        return date('Y-m-d H:i:00', $ts);
    }

    // ==================== SETTINGS ====================

    public function settingsForm(): void
    {
        $admin = Auth::requireAdmin();
        $twoFa = Auth::twoFactorState($admin['id']);
        $pendingSecret = is_string($_SESSION['_pending_totp_secret'] ?? null) ? $_SESSION['_pending_totp_secret'] : '';
        $pendingUri = $pendingSecret !== ''
            ? TwoFactor::otpAuthUri(Settings::get('site_name', 'SyncViet'), $admin['email'], $pendingSecret)
            : '';
        $freshRecoveryCodes = is_array($_SESSION['_fresh_recovery_codes'] ?? null) ? $_SESSION['_fresh_recovery_codes'] : [];
        unset($_SESSION['_fresh_recovery_codes']);

        $this->render('admin/settings', [
            'pageTitle' => 'Cài đặt Trang web & Tích hợp',
            'activeMenu' => 'settings',
            'admin' => $admin,
            'twoFa' => $twoFa,
            'pendingSecret' => $pendingSecret,
            'pendingSecretFormatted' => $pendingSecret !== '' ? TwoFactor::formatSecretForHuman($pendingSecret) : '',
            'pendingOtpAuthUri' => $pendingUri,
            'freshRecoveryCodes' => $freshRecoveryCodes,
        ]);
    }

    public function twoFactorStart(): void
    {
        $admin = Auth::requireAdmin();
        $this->requireCsrf('/admin/settings');
        TwoFactor::ensureSchema();

        $_SESSION['_pending_totp_secret'] = TwoFactor::generateSecret(20);
        Helpers::flash('success', 'Đã tạo khóa bí mật 2FA. Hãy quét mã QR bằng Google Authenticator rồi nhập 6 số bên dưới để kích hoạt.');
        Helpers::redirect('/admin/settings#bao-mat-2fa');
    }

    public function twoFactorCancel(): void
    {
        Auth::requireAdmin();
        $this->requireCsrf('/admin/settings');
        unset($_SESSION['_pending_totp_secret']);
        Helpers::redirect('/admin/settings#bao-mat-2fa');
    }

    public function twoFactorConfirm(): void
    {
        $admin = Auth::requireAdmin();
        $this->requireCsrf('/admin/settings');
        TwoFactor::ensureSchema();

        $pendingSecret = is_string($_SESSION['_pending_totp_secret'] ?? null) ? trim($_SESSION['_pending_totp_secret']) : '';
        $password = (string) ($_POST['current_password'] ?? '');
        $code = trim((string) ($_POST['totp_code'] ?? ''));

        if ($pendingSecret === '') {
            Helpers::flash('error', 'Phiên thiết lập 2FA đã hết hạn. Vui lòng bấm "Thiết lập bảo mật 2FA" lại.');
            Helpers::redirect('/admin/settings#bao-mat-2fa');
        }
        if (! Auth::verifyPasswordById($admin['id'], $password)) {
            Helpers::flash('error', 'Mật khẩu hiện tại chưa chính xác.');
            Helpers::redirect('/admin/settings#bao-mat-2fa');
        }

        $matchedStep = TwoFactor::verifyCode($pendingSecret, $code, null, 1);
        if ($matchedStep === null) {
            Helpers::flash('error', 'Mã 6 số 2FA chưa khớp. Hãy kiểm tra giờ điện thoại (tự động) và nhập mã đang hiển thị.');
            Helpers::redirect('/admin/settings#bao-mat-2fa');
        }

        $codes = TwoFactor::generateRecoveryCodes(8);
        Auth::enableTwoFactor($admin['id'], $pendingSecret, $codes['hashes'], $matchedStep);
        unset($_SESSION['_pending_totp_secret']);
        $_SESSION['_fresh_recovery_codes'] = $codes['plain'];

        Helpers::sendTelegramNotification(
            "🛡️ <b>Đã BẬT bảo mật 2 lớp (2FA) cho Admin SyncViet!</b>\n• <b>Tài khoản:</b> ".Helpers::e($admin['email'])."\n• <b>IP:</b> <code>".Helpers::e(Helpers::clientIp()).'</code>'
        );
        Helpers::flash('success', 'Đã kích hoạt 2FA thành công! Hãy lưu ngay 8 mã khôi phục dự phòng bên dưới ở nơi an toàn.');
        Helpers::redirect('/admin/settings#bao-mat-2fa');
    }

    public function twoFactorRegenerateCodes(): void
    {
        $admin = Auth::requireAdmin();
        $this->requireCsrf('/admin/settings');

        $password = (string) ($_POST['current_password'] ?? '');
        if (! Auth::verifyPasswordById($admin['id'], $password)) {
            Helpers::flash('error', 'Mật khẩu hiện tại không đúng.');
            Helpers::redirect('/admin/settings#bao-mat-2fa');
        }

        $codes = TwoFactor::generateRecoveryCodes(8);
        Auth::updateRecoveryHashes($admin['id'], $codes['hashes']);
        $_SESSION['_fresh_recovery_codes'] = $codes['plain'];

        Helpers::flash('success', 'Đã tạo bộ 8 mã khôi phục 2FA mới (các mã cũ đã bị vô hiệu hóa).');
        Helpers::redirect('/admin/settings#bao-mat-2fa');
    }

    public function twoFactorDisable(): void
    {
        $admin = Auth::requireAdmin();
        $this->requireCsrf('/admin/settings');

        $password = (string) ($_POST['current_password'] ?? '');
        $code = trim((string) ($_POST['totp_code'] ?? ''));

        if (! Auth::verifyPasswordById($admin['id'], $password)) {
            Helpers::flash('error', 'Mật khẩu hiện tại không đúng.');
            Helpers::redirect('/admin/settings#bao-mat-2fa');
        }

        $state = Auth::twoFactorState($admin['id']);
        if (! $state['enabled']) {
            Helpers::redirect('/admin/settings#bao-mat-2fa');
        }

        $okTotp = TwoFactor::verifyCode($state['secret'], $code, $state['last_step'], 1) !== null;
        $okRec = ! $okTotp && TwoFactor::consumeRecoveryCode($state['recovery_hashes'], $code) !== null;
        if (! $okTotp && ! $okRec) {
            Helpers::flash('error', 'Cần nhập đúng mã 6 số 2FA (hoặc 1 mã khôi phục) để tắt bảo mật 2 lớp.');
            Helpers::redirect('/admin/settings#bao-mat-2fa');
        }

        Auth::disableTwoFactor($admin['id']);
        Helpers::sendTelegramNotification(
            "⚠️ <b>Bảo mật 2 lớp (2FA) của Admin SyncViet vừa được TẮT!</b>\n• <b>Tài khoản:</b> ".Helpers::e($admin['email'])."\n• <b>IP:</b> <code>".Helpers::e(Helpers::clientIp()).'</code>'
        );
        Helpers::flash('success', 'Đã tắt xác thực 2FA trên tài khoản quản trị.');
        Helpers::redirect('/admin/settings#bao-mat-2fa');
    }

    public function settingsSave(): void
    {
        Auth::requireAdmin();
        $this->requireCsrf('/admin/settings');

        $allowedKeys = [
            'site_name', 'site_tagline', 'site_description',
            'hero_badge', 'hero_title', 'hero_subtitle',
            'hotline', 'zalo', 'telegram', 'email', 'facebook', 'address', 'working_hours',
            'telegram_bot_token', 'telegram_chat_id',
            'ga4_measurement_id', 'gsc_verification_meta', 'bing_verification_meta', 'coccoc_verification_meta',
            'contract_provider_name', 'contract_provider_rep', 'contract_provider_id',
            'contract_bank_bin', 'contract_bank_name', 'contract_bank_account', 'contract_bank_holder',
        ];

        $pairs = [];
        foreach ($allowedKeys as $key) {
            if (array_key_exists($key, $_POST)) {
                $val = trim((string) $_POST[$key]);
                if ($key === 'ga4_measurement_id' && $val !== '' && ! preg_match('/^G-[A-Z0-9]{6,16}$/', $val)) {
                    Helpers::flash('error', 'Mã Google Analytics 4 không hợp lệ (định dạng chuẩn: G-XXXXXXXXXX).');
                    Helpers::redirect('/admin/settings');
                }
                if (in_array($key, ['gsc_verification_meta', 'bing_verification_meta', 'coccoc_verification_meta'], true)) {
                    $val = Seo::cleanVerificationToken($val);
                }
                $pairs[$key] = $val;
            }
        }

        Settings::setMany($pairs);
        Performance::flushPublicCache();
        Helpers::flash('success', 'Đã lưu toàn bộ cài đặt trang web.');
        Helpers::redirect('/admin/settings');
    }

    public function testTelegram(): void
    {
        Auth::requireAdmin();
        $this->requireCsrf('/admin/settings');

        $ok = Helpers::sendTelegramNotification("✅ <b>Kết nối Telegram SyncViet thành công!</b>\nMọi yêu cầu báo giá mới từ khách hàng sẽ được gửi ngay tại đây.");
        if ($ok) {
            Helpers::flash('success', 'Đã gửi tin nhắn kiểm tra thành công! Hãy mở Telegram để xem.');
        } else {
            Helpers::flash('error', 'Không gửi được Telegram. Vui lòng kiểm tra lại mã kết nối & mã nhận tin đã lưu chưa.');
        }
        Helpers::redirect('/admin/settings');
    }

    public function changePassword(): void
    {
        $admin = Auth::requireAdmin();
        $this->requireCsrf('/admin/settings');

        $current = (string) ($_POST['current_password'] ?? '');
        $new = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');

        $stmt = Database::pdo()->prepare('SELECT password_hash FROM admins WHERE id = ? LIMIT 1');
        $stmt->execute([$admin['id']]);
        $row = $stmt->fetch();

        if (! $row || ! password_verify($current, (string) $row['password_hash'])) {
            Helpers::flash('error', 'Mật khẩu hiện tại không đúng.');
            Helpers::redirect('/admin/settings');
        }
        if (strlen($new) < 8 || $new !== $confirm) {
            Helpers::flash('error', 'Mật khẩu mới phải ít nhất 8 ký tự và khớp với ô xác nhận.');
            Helpers::redirect('/admin/settings');
        }

        Auth::updatePassword($admin['id'], $new);
        Helpers::flash('success', 'Đổi mật khẩu quản trị thành công!');
        Helpers::redirect('/admin/settings');
    }

    // ==================== SEO & CRON CENTER ====================

    public function seoIndex(): void
    {
        $admin = Auth::requireAdmin();
        Seo::ensureSchema();
        $pdo = Database::pdo();

        $indexNowKey = Seo::indexNowKey();
        $cronToken = Seo::cronToken();
        $siteUrls = Seo::collectSiteUrls();

        $okCount = (int) $pdo->query("SELECT COUNT(*) FROM seo_indexnow_log WHERE status = 'ok'")->fetchColumn();
        $errCount = (int) $pdo->query("SELECT COUNT(*) FROM seo_indexnow_log WHERE status = 'error'")->fetchColumn();
        $scheduledCount = (int) $pdo->query('SELECT COUNT(*) FROM posts WHERE is_published = 0 AND scheduled_at IS NOT NULL')->fetchColumn();

        $lastAuditRow = $pdo->query("SELECT details_json, created_at FROM seo_runs WHERE task = 'audit' ORDER BY id DESC LIMIT 1")->fetch();
        $audit = null;
        $auditAt = '';
        if ($lastAuditRow && ! empty($lastAuditRow['details_json'])) {
            $decoded = json_decode((string) $lastAuditRow['details_json'], true);
            if (is_array($decoded) && isset($decoded['score'])) {
                $audit = $decoded;
                $auditAt = (string) ($lastAuditRow['created_at'] ?? '');
            }
        }
        if ($audit === null) {
            $audit = Seo::runHealthAudit(false);
            $auditAt = date('Y-m-d H:i:s');
        }

        $logs = $pdo->query('SELECT * FROM seo_indexnow_log ORDER BY pinged_at DESC, id DESC LIMIT 30')->fetchAll();
        $runs = $pdo->query('SELECT * FROM seo_runs ORDER BY id DESC LIMIT 20')->fetchAll();

        $this->render('admin/seo', [
            'pageTitle' => 'SEO, Lập chỉ mục & Lịch tự động',
            'activeMenu' => 'seo',
            'admin' => $admin,
            'baseUrl' => Helpers::baseUrl(),
            'indexNowKey' => $indexNowKey,
            'cronToken' => $cronToken,
            'totalUrls' => count($siteUrls),
            'okCount' => $okCount,
            'errCount' => $errCount,
            'scheduledCount' => $scheduledCount,
            'audit' => $audit,
            'auditAt' => $auditAt,
            'logs' => $logs,
            'runs' => $runs,
        ]);
    }

    public function seoSave(): void
    {
        Auth::requireAdmin();
        $this->requireCsrf('/admin/seo');
        Seo::ensureSchema();

        Settings::setMany([
            'indexnow_enabled' => isset($_POST['indexnow_enabled']) ? '1' : '0',
            'seo_auto_ping_on_save' => isset($_POST['seo_auto_ping_on_save']) ? '1' : '0',
            'gsc_verification_meta' => Seo::cleanVerificationToken((string) ($_POST['gsc_verification_meta'] ?? '')),
            'bing_verification_meta' => Seo::cleanVerificationToken((string) ($_POST['bing_verification_meta'] ?? '')),
            'coccoc_verification_meta' => Seo::cleanVerificationToken((string) ($_POST['coccoc_verification_meta'] ?? '')),
        ]);

        Helpers::flash('success', 'Đã lưu cài đặt SEO & mã xác minh công cụ tìm kiếm.');
        Helpers::redirect('/admin/seo');
    }

    public function seoPingChanged(): void
    {
        Auth::requireAdmin();
        $this->requireCsrf('/admin/seo');
        Seo::ensureSchema();

        $items = array_map(
            static fn (array $r): array => ['url' => $r['url'], 'updated_at' => $r['updated_at']],
            Seo::collectSiteUrls()
        );
        $res = Seo::submitIndexNow($items, false, 'admin_manual');
        Helpers::flash($res['ok'] ? 'success' : 'error', $res['message']);
        Helpers::redirect('/admin/seo');
    }

    public function seoPingAll(): void
    {
        Auth::requireAdmin();
        $this->requireCsrf('/admin/seo');
        Seo::ensureSchema();

        $items = array_map(
            static fn (array $r): array => ['url' => $r['url'], 'updated_at' => $r['updated_at']],
            Seo::collectSiteUrls()
        );
        $res = Seo::submitIndexNow($items, true, 'admin_manual_all');
        Helpers::flash($res['ok'] ? 'success' : 'error', $res['message']);
        Helpers::redirect('/admin/seo');
    }

    public function seoRunAudit(): void
    {
        Auth::requireAdmin();
        $this->requireCsrf('/admin/seo');
        Seo::ensureSchema();

        $notify = ! empty($_POST['notify_telegram']);
        $res = Seo::runHealthAudit($notify);
        $msg = sprintf(
            'Đã kiểm tra xong %d trang — đạt %d/100 điểm (%d lỗi, %d cảnh báo).%s',
            $res['checked'],
            $res['score'],
            count($res['errors']),
            count($res['warnings']),
            $notify ? ' Đã gửi báo cáo về Telegram.' : ''
        );
        Helpers::flash('success', $msg);
        Helpers::redirect('/admin/seo');
    }

    public function seoRunCronNow(): void
    {
        Auth::requireAdmin();
        $this->requireCsrf('/admin/seo');
        Seo::ensureSchema();

        $res = Seo::runCron('all', false);
        $pub = (int) ($res['publish']['published'] ?? 0);
        $idxMsg = (string) ($res['indexnow']['message'] ?? '');
        $delRate = (int) ($res['cleanup']['deleted_rate_limits'] ?? 0);
        Helpers::flash('success', sprintf('Đã chạy tác vụ định kỳ: đăng %d bài hẹn giờ · %s · dọn %d mục hết hạn.', $pub, $idxMsg, $delRate));
        Helpers::redirect('/admin/seo');
    }

    public function seoRotateKeys(): void
    {
        Auth::requireAdmin();
        $this->requireCsrf('/admin/seo');
        Seo::ensureSchema();

        $which = trim((string) ($_POST['which'] ?? ''));
        if ($which === 'indexnow') {
            Seo::rotateIndexNowKey();
            Helpers::flash('success', 'Đã tạo khóa IndexNow mới. Đường dẫn tệp xác thực .txt đã tự động cập nhật.');
        } elseif ($which === 'cron') {
            Seo::rotateCronToken();
            Helpers::flash('success', 'Đã tạo mã bảo mật Cron mới. Nhớ cập nhật lại đường dẫn nếu bạn dùng Cron gọi qua web.');
        }
        Helpers::redirect('/admin/seo');
    }

    private function requireCsrf(string $redirectTo): void
    {
        if (! Helpers::verifyCsrf($_POST['_csrf'] ?? null)) {
            Helpers::flash('error', 'Phiên thao tác đã hết hạn (CSRF). Vui lòng thử lại.');
            Helpers::redirect($redirectTo);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function render(string $view, array $data = []): void
    {
        if (PHP_SAPI !== 'cli' && ! headers_sent()) {
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
            header('Pragma: no-cache');
            header('X-LiteSpeed-Cache-Control: no-cache');
        }
        $settings = Settings::all();
        $flash = Helpers::pullFlash();
        $csrf = Helpers::csrfToken();
        $newLeadsBadge = (int) Database::pdo()->query("SELECT COUNT(*) FROM leads WHERE status = 'new'")->fetchColumn();
        extract($data, EXTR_SKIP);

        ob_start();
        require SYNCVIET_APP.'/Views/'.$view.'.php';
        $content = (string) ob_get_clean();

        require SYNCVIET_APP.'/Views/layout_admin.php';
    }
}
