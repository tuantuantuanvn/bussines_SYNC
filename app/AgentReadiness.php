<?php

declare(strict_types=1);

namespace SyncViet;

final class AgentReadiness
{
    public const CONTENT_SIGNAL = 'search=yes, ai-input=yes, ai-train=no';

    public const MCP_PROTOCOL_VERSION = '2025-06-18';

    public const MCP_SERVER_VERSION = '1.0.0';

    /**
     * Check whether the client explicitly requested Markdown via HTTP Accept negotiation
     * (e.g. `Accept: text/markdown` or `Accept: text/markdown, text/html;q=0.9`).
     */
    public static function wantsMarkdown(): bool
    {
        $accept = strtolower(trim((string) ($_SERVER['HTTP_ACCEPT'] ?? '')));
        if ($accept === '' || (! str_contains($accept, 'text/markdown') && ! str_contains($accept, 'text/x-markdown'))) {
            return false;
        }

        $mdQ = 0.0;
        $htmlQ = -1.0;

        foreach (explode(',', $accept) as $part) {
            $segments = array_map('trim', explode(';', trim($part)));
            $mime = $segments[0] ?? '';
            if ($mime === '') {
                continue;
            }
            $q = 1.0;
            for ($i = 1, $n = count($segments); $i < $n; $i++) {
                if (str_starts_with($segments[$i], 'q=')) {
                    $q = max(0.0, min(1.0, (float) substr($segments[$i], 2)));
                }
            }
            if ($mime === 'text/markdown' || $mime === 'text/x-markdown') {
                $mdQ = max($mdQ, $q);
            } elseif ($mime === 'text/html' || $mime === 'application/xhtml+xml') {
                $htmlQ = max($htmlQ, $q);
            }
        }

        return $mdQ > 0.0 && $mdQ >= $htmlQ;
    }

    /**
     * Emit RFC 8288 Link discovery headers, Content-Signal, and Vary: Accept on public HTML pages.
     */
    public static function emitDiscoveryHeaders(string $markdownAltPath, bool $isHome = false): void
    {
        if (headers_sent()) {
            return;
        }

        $links = [
            '</llms.txt>; rel="describedby"; type="text/markdown"',
            '<'.$markdownAltPath.'>; rel="alternate"; type="text/markdown"',
        ];
        if ($isHome) {
            $links[] = '</.well-known/mcp/server-card.json>; rel="describedby"; type="application/json"';
            $links[] = '</mcp>; rel="mcp"';
            $links[] = '</sitemap.xml>; rel="sitemap"; type="application/xml"';
        }

        header('Link: '.implode(', ', $links));
        header('Vary: Accept');
        header('Content-Signal: '.self::CONTENT_SIGNAL);
    }

    /**
     * Serve a clean, token-efficient Markdown representation with proper agent headers.
     */
    public static function sendMarkdown(string $markdown, string $canonicalUrl): void
    {
        $body = rtrim($markdown)."\n";
        $estTokens = max(1, (int) ceil(mb_strlen($body, 'UTF-8') / 4));

        if (! headers_sent()) {
            header('Content-Type: text/markdown; charset=UTF-8');
            header('Cache-Control: public, max-age=1800');
            header('Vary: Accept');
            header('Content-Signal: '.self::CONTENT_SIGNAL);
            header('X-Markdown-Tokens: '.$estTokens);
            header('Link: <'.$canonicalUrl.'>; rel="canonical", </llms.txt>; rel="describedby"; type="text/markdown"');
        }
        echo $body;
    }

    /**
     * Build the SEP-1649 MCP Server Card document for `/.well-known/mcp/server-card.json`.
     *
     * @return array<string, mixed>
     */
    public static function mcpServerCard(): array
    {
        $base = Helpers::baseUrl();
        $siteName = Settings::get('site_name', 'SyncViet');
        $siteDesc = Helpers::vietnamizePublicText(Settings::get(
            'site_description',
            'Thiết kế trang web trọn gói theo nhận diện thương hiệu, kho mẫu chạy thử thực tế, lưu trữ và bảo trì 12 tháng.'
        ));

        return [
            '$schema' => 'https://static.modelcontextprotocol.io/schemas/mcp-server-card/v1.json',
            'version' => '1.0',
            'protocolVersion' => self::MCP_PROTOCOL_VERSION,
            'name' => 'syncviet',
            'title' => $siteName.' — Kho mẫu & Giải pháp Thiết kế Trang web',
            'description' => $siteDesc,
            'homepage' => $base.'/',
            'iconUrl' => $base.'/favicon-48x48.png',
            'documentationUrl' => $base.'/llms.txt',
            'endpoint' => $base.'/mcp',
            'serverInfo' => [
                'name' => 'syncviet',
                'title' => $siteName.' — Thiết kế Trang web & Kho Giao diện Mẫu',
                'version' => self::MCP_SERVER_VERSION,
            ],
            'transport' => [
                'type' => 'streamable-http',
                'endpoint' => $base.'/mcp',
            ],
            'authentication' => [
                'required' => false,
            ],
            'capabilities' => [
                'tools' => [
                    'listChanged' => false,
                ],
                'resources' => [
                    'subscribe' => false,
                    'listChanged' => false,
                ],
                'prompts' => [
                    'listChanged' => false,
                ],
            ],
            'tools' => self::mcpToolDefinitions(),
            'resources' => self::mcpResourceDefinitions(),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function mcpToolDefinitions(): array
    {
        return [
            [
                'name' => 'search_templates',
                'title' => 'Tìm kiếm mẫu giao diện SyncViet',
                'description' => 'Tìm kiếm và lọc các mẫu giao diện trang web thực tế tại SyncViet theo từ khóa, loại trang (landing, corporate, ecommerce, saas), ngành nghề hoặc khoảng giá.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'query' => [
                            'type' => 'string',
                            'description' => 'Từ khóa tìm kiếm (VD: spa, nha khoa, nội thất, bất động sản)',
                        ],
                        'category' => [
                            'type' => 'string',
                            'enum' => ['all', 'landing', 'corporate', 'ecommerce', 'saas'],
                            'description' => 'Loại trang web',
                        ],
                        'industry' => [
                            'type' => 'string',
                            'description' => 'Mã ngành nghề (slug), lấy danh sách từ công cụ list_industries',
                        ],
                        'limit' => [
                            'type' => 'integer',
                            'minimum' => 1,
                            'maximum' => 30,
                            'description' => 'Số mẫu tối đa trả về (mặc định 10)',
                        ],
                    ],
                ],
                'annotations' => [
                    'readOnlyHint' => true,
                    'idempotentHint' => true,
                ],
            ],
            [
                'name' => 'list_industries',
                'title' => 'Danh sách ngành nghề hỗ trợ',
                'description' => 'Lấy danh sách các ngành nghề kinh doanh hiện có trong kho mẫu SyncViet kèm số lượng mẫu từng ngành.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => (object) [],
                ],
                'annotations' => [
                    'readOnlyHint' => true,
                    'idempotentHint' => true,
                ],
            ],
            [
                'name' => 'list_packages',
                'title' => 'Danh sách gói dịch vụ SyncViet',
                'description' => 'Lấy thông tin các gói thiết kế trang web, phạm vi quyền lợi, báo giá và chính sách lưu trữ bảo trì 12 tháng của SyncViet.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => (object) [],
                ],
                'annotations' => [
                    'readOnlyHint' => true,
                    'idempotentHint' => true,
                ],
            ],
            [
                'name' => 'search_articles',
                'title' => 'Tìm bài viết kiến thức thiết kế web & SEO',
                'description' => 'Tìm kiếm các bài viết chuyên môn về thiết kế trang web, trải nghiệm khách hàng, chuyển đổi quảng cáo và SEO tại SyncViet.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'query' => [
                            'type' => 'string',
                            'description' => 'Từ khóa bài viết cần tìm',
                        ],
                        'limit' => [
                            'type' => 'integer',
                            'minimum' => 1,
                            'maximum' => 20,
                            'description' => 'Số bài tối đa trả về (mặc định 6)',
                        ],
                    ],
                ],
                'annotations' => [
                    'readOnlyHint' => true,
                    'idempotentHint' => true,
                ],
            ],
        ];
    }

    /**
     * @return list<array<string, string>>
     */
    public static function mcpResourceDefinitions(): array
    {
        return [
            [
                'uri' => 'syncviet://llms.txt',
                'name' => 'llms-overview',
                'title' => 'Tổng quan SyncViet dành cho AI (llms.txt)',
                'description' => 'Tài liệu tóm tắt dịch vụ, gói thiết kế, kho mẫu và kênh liên hệ chính thức của SyncViet.',
                'mimeType' => 'text/markdown',
            ],
            [
                'uri' => 'syncviet://catalog/templates',
                'name' => 'templates-catalog',
                'title' => 'Danh mục kho giao diện mẫu SyncViet',
                'description' => 'Danh sách toàn bộ giao diện mẫu đang công khai kèm danh mục, ngành nghề, giá và đường dẫn chạy thử.',
                'mimeType' => 'application/json',
            ],
        ];
    }

    /**
     * Handle live read-only public MCP Streamable HTTP endpoint at `/mcp`.
     */
    public static function handleMcpEndpoint(string $method): void
    {
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Accept, Mcp-Session-Id, MCP-Protocol-Version');
        header('X-Robots-Tag: noindex, nofollow');

        if ($method === 'OPTIONS') {
            http_response_code(204);

            return;
        }

        if ($method === 'GET') {
            header('Content-Type: application/json; charset=UTF-8');
            header('Cache-Control: public, max-age=300');
            echo json_encode(self::mcpServerCard(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);

            return;
        }

        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store');

        if ($method !== 'POST') {
            http_response_code(405);
            echo json_encode(['jsonrpc' => '2.0', 'id' => null, 'error' => ['code' => -32600, 'message' => 'Method not allowed']], JSON_UNESCAPED_UNICODE);

            return;
        }

        $ip = Helpers::clientIp();
        if (! Helpers::hitRateLimit('mcp:'.$ip, 60, 60)) {
            http_response_code(429);
            echo json_encode(['jsonrpc' => '2.0', 'id' => null, 'error' => ['code' => -32000, 'message' => 'Too many requests']], JSON_UNESCAPED_UNICODE);

            return;
        }

        $rawBody = (string) file_get_contents('php://input');
        $req = json_decode($rawBody, true);
        if (! is_array($req) || ! isset($req['method']) || ! is_string($req['method'])) {
            http_response_code(400);
            echo json_encode(['jsonrpc' => '2.0', 'id' => null, 'error' => ['code' => -32700, 'message' => 'Invalid JSON-RPC 2.0 request']], JSON_UNESCAPED_UNICODE);

            return;
        }

        $rpcMethod = $req['method'];
        $id = $req['id'] ?? null;
        $params = is_array($req['params'] ?? null) ? $req['params'] : [];

        // Notifications require no response body (202 Accepted)
        if ($id === null && str_starts_with($rpcMethod, 'notifications/')) {
            http_response_code(202);

            return;
        }

        $result = null;
        $error = null;

        try {
            if ($rpcMethod === 'initialize') {
                $result = [
                    'protocolVersion' => self::MCP_PROTOCOL_VERSION,
                    'capabilities' => [
                        'tools' => ['listChanged' => false],
                        'resources' => ['subscribe' => false, 'listChanged' => false],
                        'prompts' => ['listChanged' => false],
                    ],
                    'serverInfo' => [
                        'name' => 'syncviet',
                        'title' => Settings::get('site_name', 'SyncViet'),
                        'version' => self::MCP_SERVER_VERSION,
                    ],
                ];
            } elseif ($rpcMethod === 'ping') {
                $result = (object) [];
            } elseif ($rpcMethod === 'tools/list') {
                $result = ['tools' => self::mcpToolDefinitions()];
            } elseif ($rpcMethod === 'tools/call') {
                $toolName = trim((string) ($params['name'] ?? ''));
                $args = is_array($params['arguments'] ?? null) ? $params['arguments'] : [];
                $result = self::executeMcpTool($toolName, $args);
            } elseif ($rpcMethod === 'resources/list') {
                $result = ['resources' => self::mcpResourceDefinitions()];
            } elseif ($rpcMethod === 'resources/read') {
                $uri = trim((string) ($params['uri'] ?? ''));
                $result = self::readMcpResource($uri);
            } elseif ($rpcMethod === 'prompts/list') {
                $result = ['prompts' => []];
            } else {
                $error = ['code' => -32601, 'message' => 'Method not found: '.$rpcMethod];
            }
        } catch (\Throwable $e) {
            $error = ['code' => -32603, 'message' => 'Internal server error'];
        }

        if ($error !== null) {
            echo json_encode(['jsonrpc' => '2.0', 'id' => $id, 'error' => $error], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            return;
        }

        echo json_encode(['jsonrpc' => '2.0', 'id' => $id, 'result' => $result], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /**
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    public static function executeMcpTool(string $toolName, array $args): array
    {
        Industries::ensureSchema();
        $pdo = Database::pdo();
        $base = Helpers::baseUrl();
        $indMap = Industries::map(false);

        if ($toolName === 'search_templates') {
            $q = trim((string) ($args['query'] ?? ''));
            $cat = trim((string) ($args['category'] ?? 'all'));
            $ind = trim((string) ($args['industry'] ?? ''));
            $limit = max(1, min(30, (int) ($args['limit'] ?? 10)));

            $where = ['is_published = 1'];
            $bind = [];
            if ($cat !== '' && $cat !== 'all' && array_key_exists($cat, Helpers::demoCategories())) {
                $where[] = 'category = ?';
                $bind[] = $cat;
            }
            if ($ind !== '' && $ind !== 'all' && array_key_exists($ind, $indMap)) {
                $where[] = 'industry_slug = ?';
                $bind[] = $ind;
            }
            if ($q !== '') {
                $like = '%'.$q.'%';
                $matchInds = [];
                foreach ($indMap as $s => $n) {
                    if (mb_stripos($n, $q, 0, 'UTF-8') !== false) {
                        $matchInds[] = $s;
                    }
                }
                if ($matchInds !== []) {
                    $ph = implode(', ', array_fill(0, count($matchInds), '?'));
                    $where[] = "(title LIKE ? OR tagline LIKE ? OR summary LIKE ? OR industry_slug IN ({$ph}))";
                    $bind[] = $like;
                    $bind[] = $like;
                    $bind[] = $like;
                    foreach ($matchInds as $mi) {
                        $bind[] = $mi;
                    }
                } else {
                    $where[] = '(title LIKE ? OR tagline LIKE ? OR summary LIKE ?)';
                    $bind[] = $like;
                    $bind[] = $like;
                    $bind[] = $like;
                }
            }

            $sql = 'SELECT title, slug, category, industry_slug, tagline, price_label, delivery_time, live_url FROM demos WHERE '.implode(' AND ', $where).' ORDER BY is_featured DESC, sort_order ASC, id DESC LIMIT '.$limit;
            $stmt = $pdo->prepare($sql);
            $stmt->execute($bind);
            $rows = $stmt->fetchAll();

            $items = [];
            foreach ($rows as $r) {
                $slug = (string) $r['slug'];
                $iSlug = trim((string) ($r['industry_slug'] ?? ''));
                $items[] = [
                    'title' => Helpers::vietnamizePublicText((string) ($r['title'] ?? '')),
                    'url' => $base.'/demo/'.$slug,
                    'preview_url' => trim((string) ($r['live_url'] ?? '')) !== '' ? $base.'/preview/'.$slug : null,
                    'category' => Helpers::demoCategoryLabel((string) ($r['category'] ?? '')),
                    'industry' => ($iSlug !== '' && isset($indMap[$iSlug])) ? $indMap[$iSlug] : null,
                    'price' => Helpers::publicPriceLabel((string) ($r['price_label'] ?? '')),
                    'delivery_time' => (string) ($r['delivery_time'] ?? ''),
                    'tagline' => Helpers::vietnamizePublicText((string) ($r['tagline'] ?? '')),
                ];
            }

            return [
                'content' => [[
                    'type' => 'text',
                    'text' => json_encode(['count' => count($items), 'templates' => $items], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT),
                ]],
            ];
        }

        if ($toolName === 'list_industries') {
            $counts = [];
            $rows = $pdo->query("SELECT industry_slug, COUNT(*) AS cnt FROM demos WHERE is_published = 1 AND industry_slug IS NOT NULL AND industry_slug != '' GROUP BY industry_slug")->fetchAll();
            foreach ($rows as $r) {
                $counts[(string) $r['industry_slug']] = (int) $r['cnt'];
            }
            $list = [];
            foreach (Industries::all(true) as $ind) {
                $s = (string) $ind['slug'];
                $list[] = [
                    'slug' => $s,
                    'name' => (string) $ind['name'],
                    'templates_count' => $counts[$s] ?? 0,
                    'url' => $base.'/demo?industry='.urlencode($s),
                ];
            }

            return [
                'content' => [[
                    'type' => 'text',
                    'text' => json_encode(['industries' => $list], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT),
                ]],
            ];
        }

        if ($toolName === 'list_packages') {
            $rows = $pdo->query('SELECT name, badge, price_display, billing_note, description, features_json FROM packages WHERE is_active = 1 ORDER BY sort_order ASC, id ASC')->fetchAll();
            $pkgs = [];
            foreach ($rows as $p) {
                $feats = array_map([Helpers::class, 'vietnamizePublicText'], Helpers::decodeStringList((string) ($p['features_json'] ?? '')));
                $pkgs[] = [
                    'name' => Helpers::vietnamizePublicText((string) ($p['name'] ?? '')),
                    'badge' => Helpers::vietnamizePublicText((string) ($p['badge'] ?? '')),
                    'price' => Helpers::publicPriceLabel((string) ($p['price_display'] ?? '')),
                    'billing_note' => Helpers::vietnamizePublicText((string) ($p['billing_note'] ?? '')),
                    'description' => Helpers::vietnamizePublicText((string) ($p['description'] ?? '')),
                    'features' => $feats,
                ];
            }

            return [
                'content' => [[
                    'type' => 'text',
                    'text' => json_encode(['packages' => $pkgs, 'quote_url' => $base.'/contact'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT),
                ]],
            ];
        }

        if ($toolName === 'search_articles') {
            $q = trim((string) ($args['query'] ?? ''));
            $limit = max(1, min(20, (int) ($args['limit'] ?? 6)));
            if ($q !== '') {
                $like = '%'.$q.'%';
                $stmt = $pdo->prepare('SELECT title, slug, category, excerpt, published_at FROM posts WHERE is_published = 1 AND (title LIKE ? OR excerpt LIKE ? OR content LIKE ?) ORDER BY published_at DESC, id DESC LIMIT '.$limit);
                $stmt->execute([$like, $like, $like]);
                $rows = $stmt->fetchAll();
            } else {
                $rows = $pdo->query('SELECT title, slug, category, excerpt, published_at FROM posts WHERE is_published = 1 ORDER BY published_at DESC, id DESC LIMIT '.$limit)->fetchAll();
            }
            $arts = [];
            foreach ($rows as $a) {
                $arts[] = [
                    'title' => Helpers::vietnamizePublicText((string) ($a['title'] ?? '')),
                    'url' => $base.'/bai-viet/'.(string) $a['slug'],
                    'category' => Helpers::vietnamizePublicText((string) ($a['category'] ?? '')),
                    'excerpt' => Helpers::scrubPublicPriceText((string) ($a['excerpt'] ?? '')),
                    'published_at' => (string) ($a['published_at'] ?? ''),
                ];
            }

            return [
                'content' => [[
                    'type' => 'text',
                    'text' => json_encode(['count' => count($arts), 'articles' => $arts], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT),
                ]],
            ];
        }

        return [
            'isError' => true,
            'content' => [[
                'type' => 'text',
                'text' => 'Unknown tool: '.$toolName,
            ]],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function readMcpResource(string $uri): array
    {
        if ($uri === 'syncviet://llms.txt') {
            return [
                'contents' => [[
                    'uri' => $uri,
                    'mimeType' => 'text/markdown',
                    'text' => self::buildLlmsMarkdown(),
                ]],
            ];
        }

        if ($uri === 'syncviet://catalog/templates') {
            $res = self::executeMcpTool('search_templates', ['limit' => 30]);

            return [
                'contents' => [[
                    'uri' => $uri,
                    'mimeType' => 'application/json',
                    'text' => (string) ($res['content'][0]['text'] ?? '{}'),
                ]],
            ];
        }

        return [
            'contents' => [[
                'uri' => $uri,
                'mimeType' => 'text/plain',
                'text' => 'Resource not found.',
            ]],
        ];
    }

    /**
     * Generate rich Markdown for `/llms.txt` and Homepage Markdown negotiation.
     */
    public static function buildLlmsMarkdown(): string
    {
        Industries::ensureSchema();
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
        $demos = $pdo->query('SELECT title, slug, category, industry_slug, tagline, price_label FROM demos WHERE is_published = 1 ORDER BY is_featured DESC, sort_order ASC, id DESC LIMIT 16')->fetchAll();
        $posts = $pdo->query('SELECT title, slug, excerpt FROM posts WHERE is_published = 1 ORDER BY published_at DESC, id DESC LIMIT 10')->fetchAll();
        $indMap = Industries::map(false);

        $lines = [
            '# '.$siteName.($tagline !== '' ? ' — '.$tagline : ''),
            '',
            '> '.$desc,
            '',
            '## Mô hình dịch vụ',
            '- Thiết kế và lập trình trang web trọn gói theo nhận diện thương hiệu riêng (trang đích quảng cáo, trang doanh nghiệp, trang bán hàng, hệ thống quản lý lập trình riêng).',
            '- Nhận sửa lỗi, làm mới giao diện, tối ưu trải nghiệm người dùng và tích hợp thanh toán tự động (SePay, VietQR), báo đơn Telegram cho trang web có sẵn.',
            '- SyncViet trực tiếp lưu trữ vận hành, sao lưu dữ liệu định kỳ, bảo trì kỹ thuật và bảo hành 12 tháng.',
            '',
            '## Trang chính & Pháp lý',
            '- [Trang chủ]('.$base.'/)',
            '- [Kho giao diện mẫu thực tế]('.$base.'/demo)',
            '- [Kiến thức & Bài viết chuyên môn]('.$base.'/bai-viet)',
            '- [Giới thiệu SyncViet]('.$base.'/about)',
            '- [Liên hệ & Nhận báo giá]('.$base.'/contact)',
            '- [Điều khoản dịch vụ]('.$base.'/terms)',
            '- [Chính sách bảo mật]('.$base.'/privacy)',
            '- [Sơ đồ trang XML]('.$base.'/sitemap.xml)',
            '- [Kênh tin RSS]('.$base.'/feed.xml)',
            '- [MCP Server Card (SEP-1649)]('.$base.'/.well-known/mcp/server-card.json)',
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
                $iSlug = trim((string) ($d['industry_slug'] ?? ''));
                $dInd = ($iSlug !== '' && isset($indMap[$iSlug])) ? ' · '.$indMap[$iSlug] : '';
                $dPrice = Helpers::publicPriceLabel((string) ($d['price_label'] ?? ''));
                $dTag = trim(Helpers::vietnamizePublicText((string) ($d['tagline'] ?? '')));
                $lines[] = sprintf('- [%s](%s/demo/%s) (%s%s · %s): %s', $dTitle, $base, (string) $d['slug'], $dCat, $dInd, $dPrice, $dTag);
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
        $lines[] = '- Trang liên hệ: '.$base.'/contact';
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

        return implode("\n", $lines)."\n";
    }

    /**
     * @param  list<array<string, mixed>>  $demos
     * @param  array<string, string>  $industryMap
     */
    public static function buildDemosMarkdown(array $demos, int $total, array $industryMap): string
    {
        $base = Helpers::baseUrl();
        $siteName = Settings::get('site_name', 'SyncViet');
        $lines = [
            '# Kho Giao Diện Mẫu Thực Tế — '.$siteName,
            '',
            '> Tổng cộng '.$total.' mẫu giao diện được thiết kế chỉn chu, tối ưu trải nghiệm khách hàng và cấu trúc tìm kiếm.',
            '',
        ];
        foreach ($demos as $d) {
            $slug = (string) ($d['slug'] ?? '');
            $title = Helpers::vietnamizePublicText((string) ($d['title'] ?? ''));
            $cat = Helpers::demoCategoryLabel((string) ($d['category'] ?? ''));
            $iSlug = trim((string) ($d['industry_slug'] ?? ''));
            $ind = ($iSlug !== '' && isset($industryMap[$iSlug])) ? ' · '.$industryMap[$iSlug] : '';
            $price = Helpers::publicPriceLabel((string) ($d['price_label'] ?? ''));
            $tag = trim(Helpers::vietnamizePublicText((string) ($d['tagline'] ?: ($d['summary'] ?? ''))));
            $lines[] = sprintf('## [%s](%s/demo/%s)', $title, $base, $slug);
            $lines[] = sprintf('- **Phân loại:** %s%s', $cat, $ind);
            $lines[] = sprintf('- **Chi phí:** %s', $price);
            if ($tag !== '') {
                $lines[] = '- '.$tag;
            }
            $lines[] = '';
        }

        return implode("\n", $lines)."\n";
    }

    /**
     * @param  array<string, mixed>  $demo
     * @param  array<string, string>  $industryMap
     */
    public static function buildDemoShowMarkdown(array $demo, array $industryMap): string
    {
        $base = Helpers::baseUrl();
        $slug = (string) ($demo['slug'] ?? '');
        $title = (string) ($demo['title'] ?? '');
        $cat = Helpers::demoCategoryLabel((string) ($demo['category'] ?? ''));
        $iSlug = trim((string) ($demo['industry_slug'] ?? ''));
        $ind = ($iSlug !== '' && isset($industryMap[$iSlug])) ? $industryMap[$iSlug] : '';
        $price = Helpers::publicPriceLabel((string) ($demo['price_label'] ?? ''));
        $delivery = (string) ($demo['delivery_time'] ?: '5 – 7 ngày');
        $features = Helpers::decodeStringList((string) ($demo['features_json'] ?? ''));

        $lines = [
            '# '.$title,
            '',
            '> '.(string) ($demo['tagline'] ?: ($demo['summary'] ?? '')),
            '',
            '- **Trang chi tiết:** '.$base.'/demo/'.$slug,
            '- **Danh mục:** '.$cat,
        ];
        if ($ind !== '') {
            $lines[] = '- **Ngành nghề:** '.$ind;
        }
        $lines[] = '- **Chi phí gói:** '.$price;
        $lines[] = '- **Tiến độ bàn giao:** '.$delivery;
        $lines[] = '- **Vận hành & bảo trì:** SyncViet lưu trữ & bảo trì 12 tháng';
        if (trim((string) ($demo['live_url'] ?? '')) !== '') {
            $lines[] = '- **Bản chạy thử:** '.$base.'/preview/'.$slug;
        }
        $lines[] = '';
        $lines[] = '## Mô tả giải pháp';
        $lines[] = trim((string) ($demo['description'] ?: ($demo['summary'] ?? '')));
        if ($features !== []) {
            $lines[] = '';
            $lines[] = '## Hạng mục bàn giao';
            foreach ($features as $f) {
                $lines[] = '- '.$f;
            }
        }
        $lines[] = '';
        $lines[] = '## Đặt triển khai';
        $lines[] = 'Gửi yêu cầu triển khai theo mẫu này tại: '.$base.'/contact?demo='.urlencode($slug);

        return implode("\n", $lines)."\n";
    }

    /**
     * @param  list<array<string, mixed>>  $posts
     */
    public static function buildBlogMarkdown(array $posts, int $total): string
    {
        $base = Helpers::baseUrl();
        $siteName = Settings::get('site_name', 'SyncViet');
        $lines = [
            '# Kiến thức Thiết kế Trang web & SEO — '.$siteName,
            '',
            '> Tổng cộng '.$total.' bài viết chuyên môn đã xuất bản.',
            '',
        ];
        foreach ($posts as $p) {
            $slug = (string) ($p['slug'] ?? '');
            $title = (string) ($p['title'] ?? '');
            $cat = (string) ($p['category'] ?? '');
            $ex = trim((string) ($p['excerpt'] ?? ''));
            $lines[] = sprintf('- [%s](%s/bai-viet/%s) (%s): %s', $title, $base, $slug, $cat, $ex);
        }

        return implode("\n", $lines)."\n";
    }

    /**
     * @param  array<string, mixed>  $post
     */
    public static function buildPostShowMarkdown(array $post): string
    {
        $base = Helpers::baseUrl();
        $slug = (string) ($post['slug'] ?? '');
        $lines = [
            '# '.(string) ($post['title'] ?? ''),
            '',
            '> '.(string) ($post['excerpt'] ?? ''),
            '',
            '- **Chuyên mục:** '.(string) ($post['category'] ?? 'Kiến thức'),
            '- **Đường dẫn:** '.$base.'/bai-viet/'.$slug,
            '- **Ngày đăng:** '.(string) ($post['published_at'] ?: ($post['created_at'] ?? '')),
            '',
            trim((string) ($post['content'] ?? '')),
        ];

        return implode("\n", $lines)."\n";
    }

    public static function buildStaticPageMarkdown(string $page): string
    {
        $base = Helpers::baseUrl();
        $siteName = Settings::get('site_name', 'SyncViet');
        $desc = Helpers::vietnamizePublicText(Settings::get('site_description', ''));
        $address = trim(Settings::get('address', 'TP. Hồ Chí Minh, Việt Nam'));
        $hours = trim(Settings::get('working_hours', '08:00 – 22:00 (Thứ 2 – Chủ Nhật)'));
        $email = trim(Settings::get('email', ''));
        $telegram = ltrim(trim(Settings::get('telegram', '')), '@');

        if ($page === 'about') {
            return implode("\n", [
                '# Giới thiệu — '.$siteName,
                '',
                '> '.$desc,
                '',
                '## Dịch vụ cốt lõi',
                '- Thiết kế mới trang đích chạy quảng cáo, trang giới thiệu doanh nghiệp, trang bán hàng và hệ thống quản lý lập trình riêng.',
                '- Sửa lỗi, tối ưu trải nghiệm khách hàng, làm mới giao diện di động và tích hợp SePay, VietQR, báo đơn Telegram cho trang web có sẵn.',
                '- Vận hành trọn gói gồm lưu trữ máy chủ, sao lưu dữ liệu, chứng chỉ bảo mật và bảo trì kỹ thuật 12 tháng.',
                '',
                '## Liên kết liên quan',
                '- [Kho giao diện mẫu]('.$base.'/demo)',
                '- [Liên hệ]('.$base.'/contact)',
                '- [Điều khoản dịch vụ]('.$base.'/terms)',
                '- [Chính sách bảo mật]('.$base.'/privacy)',
            ])."\n";
        }

        if ($page === 'contact') {
            $lines = [
                '# Liên hệ — '.$siteName,
                '',
                '> Kết nối trực tiếp 1–1 cùng kỹ sư phụ trách dự án tại '.$siteName.'.',
                '',
                '- **Trang gửi yêu cầu:** '.$base.'/contact',
                '- **Địa chỉ:** '.$address,
                '- **Giờ làm việc:** '.$hours,
            ];
            if ($email !== '') {
                $lines[] = '- **Thư điện tử:** '.$email;
            }
            if ($telegram !== '') {
                $lines[] = '- **Telegram:** https://t.me/'.$telegram;
            }
            $lines[] = '- **TikTok:** '.Seo::OFFICIAL_TIKTOK_URL;
            $lines[] = '- **Facebook:** '.Seo::OFFICIAL_FACEBOOK_URL;

            return implode("\n", $lines)."\n";
        }

        if ($page === 'terms') {
            return implode("\n", [
                '# Điều khoản dịch vụ — '.$siteName,
                '',
                '1. **Phạm vi dịch vụ:** Thiết kế, lập trình, tùy biến giao diện và vận hành trọn gói trên hạ tầng lưu trữ do '.$siteName.' quản trị.',
                '2. **Thanh toán 2 đợt:** 50% khi khởi tạo dự án và 50% sau khi nghiệm thu bản chạy thật.',
                '3. **Lưu trữ & bảo hành 12 tháng:** Bao gồm máy chủ lưu trữ, chứng chỉ bảo mật, sao lưu dữ liệu định kỳ và hỗ trợ kỹ thuật; gia hạn hằng năm được thông báo trước tối thiểu 15 ngày.',
                '4. **Quyền sở hữu nội dung:** Khách hàng sở hữu toàn bộ thương hiệu, hình ảnh, bài viết và dữ liệu đơn hàng của mình.',
                '5. **Liên hệ hỗ trợ:** '.$base.'/contact',
            ])."\n";
        }

        return implode("\n", [
            '# Chính sách bảo mật — '.$siteName,
            '',
            '1. **Thông tin thu thập:** Chỉ thu thập thông tin khách hàng chủ động gửi qua biểu mẫu tư vấn (họ tên, SĐT/Zalo, email tùy chọn, nhu cầu dự án).',
            '2. **Mục đích sử dụng:** Liên hệ tư vấn, gửi báo giá, triển khai và bảo hành kỹ thuật. Không chia sẻ hay bán dữ liệu cho bên thứ ba.',
            '3. **Bảo vệ dữ liệu:** Lưu trữ bảo mật với kết nối HTTPS và phân quyền nội bộ nghiêm ngặt.',
            '4. **Yêu cầu chỉnh sửa/xóa dữ liệu:** Liên hệ qua '.$base.'/contact'.($email !== '' ? ' hoặc '.$email : '').'.',
        ])."\n";
    }
}
