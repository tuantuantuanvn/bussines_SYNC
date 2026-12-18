<?php

declare(strict_types=1);

namespace SyncViet;

use SyncViet\Controllers\AdminController;
use SyncViet\Controllers\InstallController;
use SyncViet\Controllers\PublicController;

final class Router
{
    public static function dispatch(): void
    {
        $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        $rawUri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
        $path = parse_url($rawUri, PHP_URL_PATH);
        $path = is_string($path) ? '/'.trim($path, '/') : '/';
        if ($path === '') {
            $path = '/';
        }

        // First-run web installer when config.php does not yet exist
        if (empty($GLOBALS['SYNCVIET_INSTALLED'])) {
            $installer = new InstallController;
            if ($method === 'POST' && $path === '/install') {
                $installer->submit();

                return;
            }
            $installer->index();

            return;
        }

        // Public SEO endpoints
        $public = new PublicController;
        if ($method === 'GET' && $path === '/sitemap.xml') {
            $public->sitemap();

            return;
        }
        if ($method === 'GET' && ($path === '/feed.xml' || $path === '/rss.xml')) {
            $public->feed();

            return;
        }
        if ($method === 'GET' && $path === '/robots.txt') {
            $public->robots();

            return;
        }
        if ($method === 'GET' && $path === '/llms.txt') {
            $public->llmsTxt();

            return;
        }
        if ($method === 'GET' && $path === '/cron/seo') {
            $public->seoCronWebhook();

            return;
        }
        if ($method === 'GET' && preg_match('#^/([a-f0-9]{16,64})\.txt$#i', $path, $m)) {
            $public->indexNowKeyFile($m[1]);

            return;
        }

        // Public pages
        if ($method === 'GET' && $path === '/') {
            $public->home();

            return;
        }
        if ($method === 'GET' && $path === '/demo') {
            $public->demos();

            return;
        }
        if ($method === 'GET' && preg_match('#^/demo/([a-z0-9-]+)$#', $path, $m)) {
            $public->demoShow($m[1]);

            return;
        }
        if ($method === 'GET' && preg_match('#^/preview/([a-z0-9-]+)$#', $path, $m)) {
            $public->preview($m[1]);

            return;
        }
        if ($method === 'GET' && $path === '/bai-viet') {
            $public->blog();

            return;
        }
        if ($method === 'GET' && preg_match('#^/bai-viet/([a-z0-9-]+)$#', $path, $m)) {
            $public->postShow($m[1]);

            return;
        }
        if ($method === 'POST' && $path === '/lien-he') {
            $public->submitLead();

            return;
        }

        // Admin routes
        $admin = new AdminController;
        if ($path === '/admin/login') {
            if ($method === 'POST') {
                $admin->loginSubmit();

                return;
            }
            $admin->loginForm();

            return;
        }
        if ($method === 'POST' && $path === '/admin/logout') {
            $admin->logout();

            return;
        }
        if ($method === 'GET' && $path === '/admin') {
            $admin->dashboard();

            return;
        }

        // Admin Demos
        if ($method === 'GET' && $path === '/admin/demos') {
            $admin->demosIndex();

            return;
        }
        if ($method === 'GET' && $path === '/admin/demos/create') {
            $admin->demoCreateForm();

            return;
        }
        if ($method === 'POST' && $path === '/admin/demos/store') {
            $admin->demoStore();

            return;
        }
        if ($method === 'GET' && preg_match('#^/admin/demos/(\d+)/edit$#', $path, $m)) {
            $admin->demoEditForm((int) $m[1]);

            return;
        }
        if ($method === 'POST' && preg_match('#^/admin/demos/(\d+)/update$#', $path, $m)) {
            $admin->demoUpdate((int) $m[1]);

            return;
        }
        if ($method === 'POST' && preg_match('#^/admin/demos/(\d+)/delete$#', $path, $m)) {
            $admin->demoDelete((int) $m[1]);

            return;
        }
        if ($method === 'POST' && preg_match('#^/admin/demos/(\d+)/toggle$#', $path, $m)) {
            $admin->demoToggle((int) $m[1]);

            return;
        }
        if ($method === 'POST' && $path === '/admin/demos/capture-thumb') {
            $admin->demoCaptureThumb(null);

            return;
        }
        if ($method === 'POST' && preg_match('#^/admin/demos/(\d+)/capture-thumb$#', $path, $m)) {
            $admin->demoCaptureThumb((int) $m[1]);

            return;
        }
        if ($method === 'POST' && preg_match('#^/admin/demos/(\d+)/quick-industry$#', $path, $m)) {
            $admin->demoQuickIndustry((int) $m[1]);

            return;
        }

        // Admin Industries
        if ($method === 'GET' && $path === '/admin/industries') {
            $admin->industriesIndex();

            return;
        }
        if ($method === 'POST' && $path === '/admin/industries/save') {
            $admin->industrySave();

            return;
        }
        if ($method === 'POST' && preg_match('#^/admin/industries/(\d+)/delete$#', $path, $m)) {
            $admin->industryDelete((int) $m[1]);

            return;
        }

        // Admin Leads
        if ($method === 'GET' && $path === '/admin/leads') {
            $admin->leadsIndex();

            return;
        }
        if ($method === 'POST' && preg_match('#^/admin/leads/(\d+)/status$#', $path, $m)) {
            $admin->leadUpdateStatus((int) $m[1]);

            return;
        }
        if ($method === 'POST' && preg_match('#^/admin/leads/(\d+)/delete$#', $path, $m)) {
            $admin->leadDelete((int) $m[1]);

            return;
        }

        // Admin Packages
        if ($method === 'GET' && $path === '/admin/packages') {
            $admin->packagesIndex();

            return;
        }
        if ($method === 'POST' && $path === '/admin/packages/save') {
            $admin->packageSave();

            return;
        }
        if ($method === 'POST' && preg_match('#^/admin/packages/(\d+)/delete$#', $path, $m)) {
            $admin->packageDelete((int) $m[1]);

            return;
        }

        // Admin Posts
        if ($method === 'GET' && $path === '/admin/posts') {
            $admin->postsIndex();

            return;
        }
        if ($method === 'GET' && $path === '/admin/posts/create') {
            $admin->postCreateForm();

            return;
        }
        if ($method === 'POST' && $path === '/admin/posts/store') {
            $admin->postStore();

            return;
        }
        if ($method === 'GET' && preg_match('#^/admin/posts/(\d+)/edit$#', $path, $m)) {
            $admin->postEditForm((int) $m[1]);

            return;
        }
        if ($method === 'POST' && preg_match('#^/admin/posts/(\d+)/update$#', $path, $m)) {
            $admin->postUpdate((int) $m[1]);

            return;
        }
        if ($method === 'POST' && preg_match('#^/admin/posts/(\d+)/delete$#', $path, $m)) {
            $admin->postDelete((int) $m[1]);

            return;
        }

        // Admin Settings & Security
        if ($method === 'GET' && $path === '/admin/settings') {
            $admin->settingsForm();

            return;
        }
        if ($method === 'POST' && $path === '/admin/settings/save') {
            $admin->settingsSave();

            return;
        }
        if ($method === 'POST' && $path === '/admin/settings/test-telegram') {
            $admin->testTelegram();

            return;
        }
        if ($method === 'POST' && $path === '/admin/settings/password') {
            $admin->changePassword();

            return;
        }

        // Admin SEO & Cron Center
        if ($method === 'GET' && $path === '/admin/seo') {
            $admin->seoIndex();

            return;
        }
        if ($method === 'POST' && $path === '/admin/seo/save') {
            $admin->seoSave();

            return;
        }
        if ($method === 'POST' && $path === '/admin/seo/ping-changed') {
            $admin->seoPingChanged();

            return;
        }
        if ($method === 'POST' && $path === '/admin/seo/ping-all') {
            $admin->seoPingAll();

            return;
        }
        if ($method === 'POST' && $path === '/admin/seo/audit') {
            $admin->seoRunAudit();

            return;
        }
        if ($method === 'POST' && $path === '/admin/seo/run-cron') {
            $admin->seoRunCronNow();

            return;
        }
        if ($method === 'POST' && $path === '/admin/seo/rotate-keys') {
            $admin->seoRotateKeys();

            return;
        }

        $public->notFound();
    }
}
