<?php
/** @var array<string, string> $settings */
/** @var array{id: int, name: string, email: string} $admin */
/** @var array{type: string, message: string}|null $flash */
/** @var string $pageTitle */
/** @var string $activeMenu */
/** @var string $content */
/** @var string $csrf */
/** @var int $newLeadsBadge */

use SyncViet\Helpers;

$e = static fn (?string $s): string => Helpers::e($s);
$navItems = [
    ['key' => 'dashboard', 'label' => 'Tổng quan', 'href' => '/admin', 'badge' => 0],
    ['key' => 'demos', 'label' => 'Kho mẫu giao diện', 'href' => '/admin/demos', 'badge' => 0],
    ['key' => 'industries', 'label' => 'Ngành nghề', 'href' => '/admin/industries', 'badge' => 0],
    ['key' => 'leads', 'label' => 'Khách báo giá', 'href' => '/admin/leads', 'badge' => $newLeadsBadge],
    ['key' => 'contracts', 'label' => 'Hợp đồng & Báo giá', 'href' => '/admin/contracts', 'badge' => 0],
    ['key' => 'packages', 'label' => 'Các gói dịch vụ', 'href' => '/admin/packages', 'badge' => 0],
    ['key' => 'posts', 'label' => 'Bài viết chuyên môn', 'href' => '/admin/posts', 'badge' => 0],
    ['key' => 'seo', 'label' => 'SEO & Lập chỉ mục', 'href' => '/admin/seo', 'badge' => 0],
    ['key' => 'settings', 'label' => 'Cài đặt hệ thống', 'href' => '/admin/settings', 'badge' => 0],
];
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <title><?= $e($pageTitle ?? 'Quản trị') ?> — Quản trị SyncViet</title>
  <link rel="icon" href="/favicon.ico?v=7" sizes="48x48">
  <link rel="icon" type="image/svg+xml" href="/favicon.svg?v=7">
  <link rel="icon" type="image/png" sizes="48x48" href="/favicon-48x48.png?v=7">
  <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png?v=7">
  <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png?v=7">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="/assets/app.css?v=1">
  <style>
    .sv-live-shot{position:absolute;inset:0;overflow:hidden;pointer-events:none;user-select:none;background:linear-gradient(110deg,#ece9e1 10%,#f7f5ef 28%,#ece9e1 46%);background-size:200% 100%;animation:svAdminPulse 1.6s ease-in-out infinite}
    .sv-live-shot.is-ready{animation:none;background:#fff}
    .sv-live-shot iframe{position:absolute;top:0;left:0;width:1440px;height:900px;border:0;transform-origin:0 0;transform:scale(var(--sv-shot-scale,.25));pointer-events:none;opacity:0;transition:opacity .25s ease;background:#fff}
    .sv-live-shot.is-ready iframe{opacity:1}
    @keyframes svAdminPulse{0%{background-position:100% 0}100%{background-position:-100% 0}}
    .hover\:bg-emerald-700:hover{background-color:#047857}
    .text-rose-700{color:#be123c}
    .border-rose-200{border-color:#fecdd3}
    .text-indigo-800{color:#3730a3}
    .text-amber-900{color:#78350f}
    .sv-price-input-wrap{position:relative;display:flex;align-items:center}
    .sv-price-input-wrap input{padding-right:76px!important}
    .sv-price-suffix{position:absolute;right:8px;pointer-events:none;font-size:11px;font-weight:700;color:#047857;background:#ecfdf5;border:1px solid #a7f3d0;padding:2px 8px;border-radius:999px;line-height:1.3;white-space:nowrap}
    .sv-price-preview{margin-top:6px;display:flex;align-items:center;gap:6px;flex-wrap:wrap;font-size:11px;color:#64748b}
    .sv-price-preview strong{color:#0f172a;font-weight:700}
    .sv-price-preview-unit{display:inline-flex;align-items:center;font-size:10.5px;font-weight:700;color:#047857;background:#ecfdf5;border:1px solid #a7f3d0;padding:1px 7px;border-radius:999px;line-height:1.35}
    .sv-card-badges-left{right:92px}
    .sv-quick-ind{margin-top:10px;padding:8px 10px;border-radius:12px;background:#f8fafc;border:1px solid #e2e8f0;transition:border-color .18s,background-color .18s}
    .sv-quick-ind.is-assigned{background:#f0fdf4;border-color:#bbf7d0}
    .sv-quick-ind.is-saving{opacity:.75}
    .sv-quick-ind.is-error{background:#fff1f2;border-color:#fecdd3}
    .sv-quick-ind-top{display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:5px}
    .sv-quick-ind-lbl{font-size:10.5px;font-weight:700;text-transform:uppercase;letter-spacing:.04em;color:#64748b}
    .sv-quick-ind.is-assigned .sv-quick-ind-lbl{color:#047857}
    .sv-quick-ind-status{font-size:10.5px;font-weight:700;color:#64748b;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:140px}
    .sv-quick-ind-status.is-ok{color:#059669}
    .sv-quick-ind-status.is-err{color:#e11d48}
    .sv-quick-ind-select{width:100%;border-radius:9px;border:1px solid #cbd5e1;background:#fff;padding:6px 10px;font-size:12px;font-weight:600;color:#0f172a;cursor:pointer;outline:none;transition:border-color .15s,box-shadow .15s}
    .sv-quick-ind-select:focus{border-color:#4f46e5;box-shadow:0 0 0 3px rgba(79,70,229,.12)}
    .sv-quick-ind-select.is-empty{color:#64748b;font-weight:500}
    .sv-admin-filter-select{border-radius:12px;border:1px solid #cbd5e1;background:#fff;padding:8px 12px;font-size:12px;font-weight:600;color:#334155;cursor:pointer;outline:none}
    .sv-admin-filter-select:focus{border-color:#4f46e5}
    .z-10{z-index:10}
    .sv-ind-add-grid{display:grid;grid-template-columns:minmax(0,1fr);gap:12px}
    .sv-ind-row{padding:14px 16px;transition:background-color .15s}
    .sv-ind-row:hover{background-color:#f8fafc}
    .sv-ind-row-grid{display:grid;grid-template-columns:minmax(0,1fr);gap:10px;align-items:center}
    .sv-ind-row-meta{display:flex;align-items:center;gap:10px}
    .sv-ind-row-actions{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:8px}
    .sv-ind-del-btn{border-radius:8px;border:1px solid #fecdd3;background:#fff1f2;padding:6px 10px;font-size:12px;font-weight:600;color:#be123c;cursor:pointer;transition:background-color .15s}
    .sv-ind-del-btn:hover{background:#ffe4e6}
    @media (min-width:640px){
      .sv-ind-add-grid{grid-template-columns:minmax(0,5fr) minmax(0,4fr) minmax(0,3fr);align-items:end}
    }
    @media (min-width:1024px){
      .sv-ind-row-grid{grid-template-columns:minmax(0,4fr) minmax(0,3fr) 150px 185px}
      .sv-ind-row-actions{justify-content:flex-end}
    }
    .sv-ct-kpis{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
    @media (min-width:900px){.sv-ct-kpis{grid-template-columns:repeat(4,minmax(0,1fr))}}
    .sv-ct-kpi{background:#fff;border:1px solid #e2e8f0;border-radius:16px;padding:16px 18px}
    .sv-ct-kpi small{display:block;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.04em;color:#64748b}
    .sv-ct-kpi b{display:block;margin-top:6px;font-size:20px;font-weight:800;color:#0f172a}
    .sv-ct-card{background:#fff;border:1px solid #e2e8f0;border-radius:18px;padding:18px 20px;transition:border-color .18s}
    .sv-ct-card:hover{border-color:#cbd5e1}
    .sv-ct-badge{display:inline-flex;align-items:center;gap:5px;border-radius:999px;padding:3px 10px;font-size:11px;font-weight:700;line-height:1.3;white-space:nowrap}
    .sv-ct-st-draft{background:#f1f5f9;color:#475569}
    .sv-ct-st-sent{background:#eff6ff;color:#1d4ed8}
    .sv-ct-st-signed{background:#ecfdf5;color:#047857;border:1px solid #a7f3d0}
    .sv-ct-st-in_progress{background:#fef3c7;color:#92400e}
    .sv-ct-st-completed{background:#0f172a;color:#fff}
    .sv-ct-st-cancelled{background:#fff1f2;color:#be123c}
    .sv-ct-item-row{background:#f8fafc;border:1px solid #e2e8f0;border-radius:14px;padding:12px;display:grid;gap:10px}
    .sv-ct-item-top{display:grid;grid-template-columns:minmax(0,1fr);gap:8px}
    .sv-ct-item-bot{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}
    @media (min-width:768px){
      .sv-ct-item-top{grid-template-columns:minmax(0,2fr) minmax(0,2.4fr) 150px 120px}
      .sv-ct-item-bot{grid-template-columns:minmax(0,1.6fr) 110px 80px 140px 130px auto}
    }
    .sv-ct-clause-row{background:#f8fafc;border:1px solid #e2e8f0;border-radius:14px;padding:14px;display:grid;gap:8px}
    .sv-ct-mini-btn{display:inline-flex;align-items:center;justify-content:center;height:32px;padding:0 10px;border-radius:8px;border:1px solid #cbd5e1;background:#fff;font-size:11.5px;font-weight:700;color:#334155;cursor:pointer}
    .sv-ct-mini-btn:hover{background:#f1f5f9}
    .sv-ct-mini-btn.is-del{border-color:#fecdd3;background:#fff1f2;color:#be123c}
    .sv-ct-mini-btn.is-del:hover{background:#ffe4e6}
    .sv-ct-total-bar{background:#0f172a;color:#f8fafc;border-radius:16px;padding:18px 20px;display:grid;gap:10px}
    .sv-ct-total-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
    @media (min-width:768px){.sv-ct-total-grid{grid-template-columns:repeat(4,minmax(0,1fr))}}
    .sv-ct-total-cell small{display:block;font-size:11px;color:#94a3b8}
    .sv-ct-total-cell b{display:block;margin-top:4px;font-size:16px;font-weight:800;color:#fff}
    .sv-ct-total-cell.is-main b{color:#6ee7b7;font-size:19px}
  </style>
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 font-sans antialiased">
  <div class="flex min-h-screen">
    <!-- Sidebar (Desktop) -->
    <aside class="hidden lg:flex w-64 shrink-0 flex-col border-r border-slate-200 bg-white">
      <div class="flex h-16 items-center gap-2.5 border-b border-slate-200 px-5">
        <img src="/favicon.svg?v=7" alt="SyncViet" width="34" height="34" class="size-8 rounded-lg">
        <div class="leading-tight">
          <span class="block text-sm font-extrabold text-slate-900"><?= $e($settings['site_name'] ?? 'SyncViet') ?></span>
          <span class="block text-[10px] font-semibold text-indigo-600 uppercase">Hệ thống quản trị</span>
        </div>
      </div>

      <nav class="flex-1 space-y-1 p-3">
        <?php foreach ($navItems as $item): ?>
          <a href="<?= $e($item['href']) ?>" class="flex items-center justify-between rounded-xl px-3.5 py-2.5 text-sm font-semibold transition <?= $activeMenu === $item['key'] ? 'bg-indigo-50 text-indigo-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' ?>">
            <span><?= $e($item['label']) ?></span>
            <?php if ($item['badge'] > 0): ?>
              <span class="rounded-full bg-indigo-600 px-2 py-0.5 text-[11px] font-bold text-white"><?= $item['badge'] ?></span>
            <?php endif; ?>
          </a>
        <?php endforeach; ?>
      </nav>

      <div class="border-t border-slate-200 p-4 space-y-2">
        <a href="/" target="_blank" class="block w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-center text-xs font-semibold text-slate-700 hover:bg-slate-100">
          Xem trang chủ ↗
        </a>
        <form method="POST" action="/admin/logout">
          <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
          <button type="submit" class="w-full rounded-xl px-3 py-2 text-xs font-semibold text-rose-600 hover:bg-rose-50 cursor-pointer">
            Đăng xuất (<?= $e($admin['email']) ?>)
          </button>
        </form>
      </div>
    </aside>

    <!-- Main Area -->
    <div class="flex flex-1 flex-col min-w-0">
      <!-- Top Bar -->
      <header class="sticky top-0 z-30 flex h-16 items-center justify-between gap-3 border-b border-slate-200 bg-white/95 px-4 sm:px-6 backdrop-blur-xs">
        <div class="flex items-center gap-3 min-w-0">
          <button type="button" onclick="document.getElementById('adminMobileNav').classList.toggle('hidden')" class="lg:hidden inline-flex size-9 items-center justify-center rounded-xl border border-slate-200 text-slate-700">☰</button>
          <h1 class="truncate text-base sm:text-lg font-extrabold text-slate-900"><?= $e($pageTitle ?? 'Quản trị') ?></h1>
        </div>
        <div class="flex items-center gap-2 shrink-0">
          <a href="/admin/demos/create" class="inline-flex items-center gap-1.5 rounded-xl bg-indigo-600 px-3.5 py-2 text-xs font-bold text-white hover:bg-indigo-700 transition">
            <span>+ Đăng mẫu mới</span>
          </a>
        </div>
      </header>

      <!-- Mobile Nav -->
      <div id="adminMobileNav" class="hidden lg:hidden border-b border-slate-200 bg-white px-4 py-3 space-y-1">
        <?php foreach ($navItems as $item): ?>
          <a href="<?= $e($item['href']) ?>" class="flex items-center justify-between rounded-lg px-3 py-2 text-sm font-semibold <?= $activeMenu === $item['key'] ? 'bg-indigo-50 text-indigo-700' : 'text-slate-700' ?>">
            <span><?= $e($item['label']) ?></span>
            <?php if ($item['badge'] > 0): ?>
              <span class="rounded-full bg-indigo-600 px-2 py-0.5 text-[11px] font-bold text-white"><?= $item['badge'] ?></span>
            <?php endif; ?>
          </a>
        <?php endforeach; ?>
        <a href="/" target="_blank" class="block rounded-lg px-3 py-2 text-sm font-medium text-slate-600">Xem trang chủ ↗</a>
      </div>

      <main class="flex-1 p-4 sm:p-6 lg:p-8 max-w-6xl w-full mx-auto space-y-6">
        <?php if ($flash !== null): ?>
          <div class="rounded-2xl border px-4 py-3 text-sm font-medium flex items-center justify-between <?= $flash['type'] === 'success' ? 'border-emerald-200 bg-emerald-50 text-emerald-900' : 'border-red-200 bg-red-50 text-red-900' ?>">
            <span><?= $e($flash['message']) ?></span>
            <button type="button" onclick="this.parentElement.remove()" class="text-xs opacity-60 hover:opacity-100">✕</button>
          </div>
        <?php endif; ?>

        <?= $content ?>
      </main>
    </div>
  </div>
  <script>
    (function () {
      var shots = document.querySelectorAll('.sv-live-shot');
      if (!shots.length) return;
      function scale(el) {
        var w = el.clientWidth;
        if (w > 0) el.style.setProperty('--sv-shot-scale', (w / 1440).toFixed(5));
      }
      var ro = 'ResizeObserver' in window ? new ResizeObserver(function (es) { es.forEach(function (e) { scale(e.target); }); }) : null;
      shots.forEach(function (el) {
        scale(el);
        if (ro) ro.observe(el);
        var src = el.getAttribute('data-live-src');
        var ifr = el.querySelector('iframe');
        if (!src || !ifr) return;
        ifr.addEventListener('load', function () {
          try {
            var doc = ifr.contentDocument;
            if (doc && doc.head) {
              var st = doc.createElement('style');
              st.textContent = 'html,body{overflow:hidden!important;scrollbar-width:none!important}::-webkit-scrollbar{display:none!important}';
              doc.head.appendChild(st);
            }
          } catch (_) {}
          el.classList.add('is-ready');
        });
        ifr.src = src;
      });
    })();

    // Live VNĐ / năm preview for all Admin price inputs
    (function () {
      var inputs = document.querySelectorAll('[data-price-preview]');
      if (!inputs.length) return;
      function fmtInt(digits) {
        return String(parseInt(digits, 10)).replace(/\B(?=(\d{3})+(?!\d))/g, '.');
      }
      function parsePrice(raw) {
        var clean = String(raw || '').trim();
        if (!clean) return { main: 'Liên hệ báo giá', unit: '' };
        var unit = '';
        var work = clean;
        var um = work.match(/\s*\/\s*(\d*\s*(?:năm|tháng|quý|tuần|ngày|gói|lần|dự án))\s*$/i);
        if (um) {
          unit = '/ ' + um[1].replace(/\s+/g, ' ').trim().toLowerCase();
          work = work.slice(0, work.length - um[0].length).trim();
        }
        var rm = work.match(/^([^\d]*?)(\d[\d.,\s]*)\s*(?:đ|₫|vnd|vnđ)?\s*[-–—]\s*(\d[\d.,\s]*)\s*(?:đ|₫|vnd|vnđ)?$/i);
        if (rm) {
          var a = rm[2].replace(/[^\d]/g, '');
          var b = rm[3].replace(/[^\d]/g, '');
          if (a && b) {
            var p = rm[1].trim();
            return { main: (p ? p + ' ' : '') + fmtInt(a) + ' - ' + fmtInt(b) + 'đ', unit: unit || '/ năm' };
          }
        }
        var sm = work.match(/^([^\d]*?)(\d[\d.,\s]*)\s*(?:đ|₫|vnd|vnđ)?$/i);
        if (sm) {
          var d = sm[2].replace(/[^\d]/g, '');
          if (d) {
            var p2 = sm[1].trim();
            return { main: (p2 ? p2 + ' ' : '') + fmtInt(d) + 'đ', unit: unit || '/ năm' };
          }
        }
        var norm = work.replace(/(\d)\s*(?:đ|₫|vnd|vnđ)\b/gi, '$1đ').trim();
        var hasDigits = /\d/.test(norm);
        var hasPeriod = /(năm|tháng|quý|tuần|ngày|trọn đời|vĩnh viễn|lần|gói)/i.test(norm);
        if (unit) return { main: norm, unit: unit };
        if (hasDigits && !hasPeriod) return { main: norm, unit: '/ năm' };
        return { main: norm, unit: '' };
      }
      function updateInput(inp) {
        var boxId = inp.getAttribute('data-price-preview');
        var box = boxId ? document.getElementById(boxId) : null;
        if (!box) return;
        var res = parsePrice(inp.value);
        box.innerHTML = '';
        var lbl = document.createElement('span');
        lbl.textContent = 'Hiển thị:';
        var num = document.createElement('strong');
        num.textContent = res.main;
        box.appendChild(lbl);
        box.appendChild(num);
        if (res.unit) {
          var badge = document.createElement('span');
          badge.className = 'sv-price-preview-unit';
          badge.textContent = res.unit;
          box.appendChild(badge);
        }
      }
      inputs.forEach(function (inp) {
        updateInput(inp);
        inp.addEventListener('input', function () { updateInput(inp); });
      });
    })();
  </script>
</body>
</html>
