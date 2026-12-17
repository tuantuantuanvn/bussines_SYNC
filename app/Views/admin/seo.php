<?php
/** @var array<string, string> $settings */
/** @var string $csrf */
/** @var string $baseUrl */
/** @var string $indexNowKey */
/** @var string $cronToken */
/** @var int $totalUrls */
/** @var int $okCount */
/** @var int $errCount */
/** @var int $scheduledCount */
/** @var array<string, mixed> $audit */
/** @var string $auditAt */
/** @var list<array<string, mixed>> $logs */
/** @var list<array<string, mixed>> $runs */

use SyncViet\Helpers;

$e = static fn (?string $s): string => Helpers::e($s);
$score = (int) ($audit['score'] ?? 0);
$scoreColor = $score >= 85 ? 'text-emerald-600' : ($score >= 65 ? 'text-amber-600' : 'text-rose-600');
$indexNowEnabled = ($settings['indexnow_enabled'] ?? '1') === '1';
$autoPingOnSave = ($settings['seo_auto_ping_on_save'] ?? '1') === '1';
$lastCronAt = trim((string) ($settings['seo_last_cron_at'] ?? ''));

$cliCronCmd = '/usr/bin/php '.SYNCVIET_ROOT.'/cron.php';
$webCronUrl = $baseUrl.'/cron/seo?token='.$cronToken;

$endpoints = [
    ['label' => 'Sơ đồ trang (Sitemap + hình ảnh)', 'url' => $baseUrl.'/sitemap.xml', 'note' => 'Nộp vào Google, Bing & Cốc Cốc Webmaster'],
    ['label' => 'Chỉ mục tìm kiếm (robots.txt)', 'url' => $baseUrl.'/robots.txt', 'note' => 'Đã chặn /live/, /preview/, /admin/, /cron/'],
    ['label' => 'Kênh tin bài mới (RSS Feed)', 'url' => $baseUrl.'/feed.xml', 'note' => 'Giúp Google Discover & trình đọc tin cập nhật nhanh'],
    ['label' => 'Tóm tắt cho công cụ AI (llms.txt)', 'url' => $baseUrl.'/llms.txt', 'note' => 'Giúp ChatGPT, Gemini, Perplexity hiểu đúng SyncViet'],
    ['label' => 'Tệp xác thực IndexNow', 'url' => $baseUrl.'/'.$indexNowKey.'.txt', 'note' => 'Dùng để xác minh chủ sở hữu khi gửi IndexNow'],
];
?>
<style>
  .sv-seo-scope .bg-rose-50,.bg-rose-50{background:#fff1f2}
  .sv-seo-scope .border-rose-200{border-color:#fecdd3}
  .sv-seo-scope .text-rose-700{color:#be123c}
  .sv-seo-scope .text-rose-800{color:#9f1239}
  .sv-seo-scope .bg-amber-50{background:#fffbeb}
  .sv-seo-scope .border-amber-200{border-color:#fde68a}
  .sv-seo-scope .text-amber-600{color:#d97706}
  .sv-seo-scope .text-amber-700{color:#b45309}
  .sv-seo-scope .text-amber-800{color:#92400e}
  .sv-seo-scope .text-amber-900{color:#78350f}
  .sv-seo-scope .bg-emerald-50{background:#ecfdf5}
  .sv-seo-scope .bg-emerald-50\/70{background:rgba(236,253,245,.75)}
  .sv-seo-scope .bg-emerald-600{background:#059669}
  .sv-seo-scope .hover\:bg-emerald-700:hover{background:#047857}
  .sv-seo-scope .border-emerald-200{border-color:#a7f3d0}
  .sv-seo-scope .text-emerald-300{color:#6ee7b7}
  .sv-seo-scope .text-emerald-600{color:#059669}
  .sv-seo-scope .text-emerald-700{color:#047857}
  .sv-seo-scope .text-emerald-800{color:#065f46}
  .sv-seo-scope .text-emerald-900{color:#064e3b}
  .sv-seo-scope .hover\:bg-indigo-100:hover{background:#e0e7ff}
  .sv-seo-scope .hover\:bg-slate-800:hover{background:#1e293b}
  .sv-seo-scope .inline-block{display:inline-block}
  .sv-seo-scope .list-disc{list-style:disc}
  .sv-seo-scope .pl-5{padding-left:1.25rem}
  .sv-seo-scope .max-h-96{max-height:24rem}
  .sv-seo-scope .max-w-xs{max-width:20rem}
  .sv-seo-scope .overflow-x-auto{overflow-x:auto}
  .sv-seo-scope .overflow-y-auto{overflow-y:auto}
</style>
<div class="sv-seo-scope space-y-6">
<!-- KPI Summary -->
<div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
  <div class="rounded-2xl border border-slate-200 bg-white p-5">
    <p class="text-xs font-semibold text-slate-500">Điểm sức khỏe tìm kiếm</p>
    <p class="mt-2 text-3xl font-extrabold <?= $scoreColor ?>"><?= $score ?> / 100</p>
    <p class="mt-1 text-xs text-slate-500">Quét lúc: <?= $e($auditAt !== '' ? Helpers::formatDateTime($auditAt) : 'Chưa kiểm tra') ?></p>
  </div>
  <div class="rounded-2xl border border-slate-200 bg-white p-5">
    <p class="text-xs font-semibold text-slate-500">Tổng trang trong sơ đồ</p>
    <p class="mt-2 text-3xl font-extrabold text-slate-900"><?= $totalUrls ?></p>
    <p class="mt-1 text-xs text-slate-500">Tự động cập nhật khi thêm mẫu / bài viết</p>
  </div>
  <div class="rounded-2xl border border-slate-200 bg-white p-5">
    <p class="text-xs font-semibold text-slate-500">Đã gửi IndexNow thành công</p>
    <p class="mt-2 text-3xl font-extrabold text-indigo-600"><?= $okCount ?> / <?= $totalUrls ?></p>
    <p class="mt-1 text-xs <?= $errCount > 0 ? 'text-rose-600 font-semibold' : 'text-slate-500' ?>">
      <?= $errCount > 0 ? $errCount.' đường dẫn cần gửi lại' : 'Bing · Edge · Yandex · DuckDuckGo' ?>
    </p>
  </div>
  <div class="rounded-2xl border border-slate-200 bg-white p-5">
    <p class="text-xs font-semibold text-slate-500">Bài viết chờ hẹn đăng</p>
    <p class="mt-2 text-3xl font-extrabold text-amber-600"><?= $scheduledCount ?></p>
    <p class="mt-1 text-xs text-slate-500">
      Lịch chạy gần nhất: <?= $e($lastCronAt !== '' ? Helpers::formatDateTime($lastCronAt) : 'Chưa chạy') ?>
    </p>
  </div>
</div>

<!-- Quick Actions -->
<div class="rounded-2xl border border-slate-200 bg-white p-5 flex flex-wrap items-center gap-3">
  <form method="POST" action="/admin/seo/ping-changed">
    <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
    <button type="submit" class="rounded-xl bg-indigo-600 px-4 py-2.5 text-xs font-bold text-white hover:bg-indigo-700 cursor-pointer">
      Gửi IndexNow đường dẫn mới
    </button>
  </form>
  <form method="POST" action="/admin/seo/ping-all" onsubmit="return confirm('Gửi lại toàn bộ <?= $totalUrls ?> đường dẫn công khai lên IndexNow?')">
    <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
    <button type="submit" class="rounded-xl border border-indigo-200 bg-indigo-50 px-4 py-2.5 text-xs font-bold text-indigo-700 hover:bg-indigo-100 cursor-pointer">
      Gửi lại toàn bộ (<?= $totalUrls ?>)
    </button>
  </form>
  <form method="POST" action="/admin/seo/audit">
    <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
    <input type="hidden" name="notify_telegram" value="1">
    <button type="submit" class="rounded-xl bg-emerald-600 px-4 py-2.5 text-xs font-bold text-white hover:bg-emerald-700 cursor-pointer">
      Kiểm tra lỗi &amp; gửi Telegram
    </button>
  </form>
  <form method="POST" action="/admin/seo/run-cron">
    <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
    <button type="submit" class="rounded-xl bg-slate-900 px-4 py-2.5 text-xs font-bold text-white hover:bg-slate-800 cursor-pointer">
      Chạy tác vụ định kỳ ngay
    </button>
  </form>
</div>

<div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
  <!-- Left: Audit + Endpoints -->
  <div class="lg:col-span-7 space-y-6">
    <!-- Audit Results -->
    <div class="rounded-2xl border border-slate-200 bg-white p-6 space-y-4">
      <div class="flex items-center justify-between gap-3">
        <h2 class="text-base font-extrabold text-slate-900">1. Kết quả kiểm tra sức khỏe tìm kiếm</h2>
        <span class="rounded-full px-2.5 py-0.5 text-xs font-bold <?= $score >= 85 ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' ?>">
          <?= $score ?>/100 điểm
        </span>
      </div>

      <?php $errs = (array) ($audit['errors'] ?? []); ?>
      <?php if ($errs !== []): ?>
        <div class="rounded-xl border border-rose-200 bg-rose-50 p-4 space-y-1.5">
          <p class="text-xs font-extrabold text-rose-800 uppercase">Cần khắc phục ngay (<?= count($errs) ?>)</p>
          <ul class="list-disc pl-5 text-xs text-rose-800 space-y-1">
            <?php foreach ($errs as $item): ?>
              <li><?= $e((string) $item) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <?php $warns = (array) ($audit['warnings'] ?? []); ?>
      <?php if ($warns !== []): ?>
        <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 space-y-1.5">
          <p class="text-xs font-extrabold text-amber-800 uppercase">Nên tối ưu thêm (<?= count($warns) ?>)</p>
          <ul class="list-disc pl-5 text-xs text-amber-900 space-y-1">
            <?php foreach ($warns as $item): ?>
              <li><?= $e((string) $item) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <?php $passed = (array) ($audit['passed'] ?? []); ?>
      <?php if ($passed !== []): ?>
        <div class="rounded-xl border border-emerald-200 bg-emerald-50/70 p-4 space-y-1.5">
          <p class="text-xs font-extrabold text-emerald-800 uppercase">Đã đạt chuẩn (<?= count($passed) ?>)</p>
          <ul class="list-disc pl-5 text-xs text-emerald-900 space-y-1">
            <?php foreach ($passed as $item): ?>
              <li><?= $e((string) $item) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>
    </div>

    <!-- Standard SEO Endpoints -->
    <div class="rounded-2xl border border-slate-200 bg-white p-6 space-y-4">
      <h2 class="text-base font-extrabold text-slate-900">2. Đường dẫn chuẩn để khai báo</h2>
      <div class="divide-y divide-slate-100">
        <?php foreach ($endpoints as $ep): ?>
          <div class="py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div class="min-w-0">
              <p class="text-xs font-bold text-slate-900"><?= $e($ep['label']) ?></p>
              <a href="<?= $e($ep['url']) ?>" target="_blank" rel="noopener noreferrer" class="block truncate text-xs text-indigo-600 hover:underline"><?= $e($ep['url']) ?> ↗</a>
              <p class="text-[11px] text-slate-500"><?= $e($ep['note']) ?></p>
            </div>
            <button type="button" onclick="svCopyText(this, '<?= $e($ep['url']) ?>')" class="shrink-0 rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-[11px] font-bold text-slate-700 hover:bg-slate-100 cursor-pointer">
              Sao chép
            </button>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <!-- Right: Settings + Hostinger Cron -->
  <div class="lg:col-span-5 space-y-6">
    <!-- Automation & Verification Settings -->
    <form method="POST" action="/admin/seo/save" class="rounded-2xl border border-slate-200 bg-white p-6 space-y-4">
      <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
      <h2 class="text-base font-extrabold text-slate-900">3. Tự động hóa &amp; Xác minh</h2>

      <label class="flex items-start gap-2.5 text-xs text-slate-700 cursor-pointer">
        <input type="checkbox" name="indexnow_enabled" value="1" <?= $indexNowEnabled ? 'checked' : '' ?> class="mt-0.5">
        <span><strong>Bật giao thức IndexNow</strong> — tự động gửi thông báo lập chỉ mục tới Bing, Edge, Yandex, DuckDuckGo và ChatGPT.</span>
      </label>

      <label class="flex items-start gap-2.5 text-xs text-slate-700 cursor-pointer">
        <input type="checkbox" name="seo_auto_ping_on_save" value="1" <?= $autoPingOnSave ? 'checked' : '' ?> class="mt-0.5">
        <span><strong>Tự gửi ngay khi lưu</strong> — mỗi khi đăng, sửa hoặc xóa mẫu giao diện / bài viết sẽ lập tức báo đường dẫn mới.</span>
      </label>

      <hr class="border-slate-100">

      <div>
        <label class="block text-xs font-bold text-slate-700 mb-1">Mã xác minh Google Search Console</label>
        <input type="text" name="gsc_verification_meta" value="<?= $e($settings['gsc_verification_meta'] ?? '') ?>" placeholder="Chuỗi content của thẻ google-site-verification" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
      </div>
      <div>
        <label class="block text-xs font-bold text-slate-700 mb-1">Mã xác minh Bing Webmaster (msvalidate.01)</label>
        <input type="text" name="bing_verification_meta" value="<?= $e($settings['bing_verification_meta'] ?? '') ?>" placeholder="Chuỗi content của thẻ msvalidate.01" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
      </div>
      <div>
        <label class="block text-xs font-bold text-slate-700 mb-1">Mã xác minh Cốc Cốc Webmaster</label>
        <input type="text" name="coccoc_verification_meta" value="<?= $e($settings['coccoc_verification_meta'] ?? '') ?>" placeholder="Chuỗi content của thẻ coccoc-site-verification" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
      </div>

      <button type="submit" class="w-full rounded-xl bg-indigo-600 px-4 py-2.5 text-xs font-bold text-white hover:bg-indigo-700 cursor-pointer">
        Lưu cài đặt SEO
      </button>
    </form>

    <!-- Hostinger Cron Setup -->
    <div class="rounded-2xl border border-slate-200 bg-white p-6 space-y-4">
      <h2 class="text-base font-extrabold text-slate-900">4. Cài đặt Cron trên Hostinger</h2>
      <p class="text-xs leading-relaxed text-slate-600">
        Chỉ cần tạo <strong>1 tác vụ Cron duy nhất</strong> chạy mỗi <strong>30 phút</strong> (<code>*/30 * * * *</code>). Hệ thống sẽ tự động: đăng bài đúng giờ hẹn, gửi IndexNow các trang vừa đổi (không trùng lặp), dọn dữ liệu rác và gửi báo cáo SEO hàng tuần về Telegram.
      </p>

      <div>
        <div class="flex items-center justify-between mb-1">
          <span class="text-[11px] font-bold text-slate-700">Cách 1 (Khuyên dùng — Hostinger Cron Jobs · Tùy chỉnh)</span>
          <button type="button" onclick="svCopyText(this, '<?= $e($cliCronCmd) ?>')" class="text-[11px] font-bold text-indigo-600 hover:underline cursor-pointer">Sao chép</button>
        </div>
        <pre class="overflow-x-auto rounded-xl bg-slate-900 px-3 py-2.5 text-[11px] text-emerald-300"><?= $e($cliCronCmd) ?></pre>
      </div>

      <div>
        <div class="flex items-center justify-between mb-1">
          <span class="text-[11px] font-bold text-slate-700">Cách 2 (Gọi qua đường dẫn bảo mật — giữ kín)</span>
          <button type="button" onclick="svCopyText(this, '<?= $e($webCronUrl) ?>')" class="text-[11px] font-bold text-indigo-600 hover:underline cursor-pointer">Sao chép</button>
        </div>
        <pre class="overflow-x-auto rounded-xl bg-slate-100 border border-slate-200 px-3 py-2.5 text-[11px] text-slate-700"><?= $e($webCronUrl) ?></pre>
      </div>

      <div class="flex flex-wrap gap-2 pt-1">
        <form method="POST" action="/admin/seo/rotate-keys" onsubmit="return confirm('Đổi khóa IndexNow mới?')">
          <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
          <input type="hidden" name="which" value="indexnow">
          <button type="submit" class="rounded-lg border border-slate-200 px-2.5 py-1.5 text-[11px] font-semibold text-slate-600 hover:bg-slate-50 cursor-pointer">Đổi khóa IndexNow</button>
        </form>
        <form method="POST" action="/admin/seo/rotate-keys" onsubmit="return confirm('Đổi mã bảo mật Cron mới? Nếu dùng Cách 2 bạn cần cập nhật lại đường dẫn.')">
          <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
          <input type="hidden" name="which" value="cron">
          <button type="submit" class="rounded-lg border border-slate-200 px-2.5 py-1.5 text-[11px] font-semibold text-slate-600 hover:bg-slate-50 cursor-pointer">Đổi mã bảo mật Cron</button>
        </form>
      </div>
    </div>
  </div>
</div>

<!-- Logs -->
<div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
  <div class="lg:col-span-7 rounded-2xl border border-slate-200 bg-white overflow-hidden">
    <div class="border-b border-slate-100 px-5 py-4">
      <h2 class="text-sm font-extrabold text-slate-900">Nhật ký gửi IndexNow gần đây</h2>
    </div>
    <?php if ($logs === []): ?>
      <div class="p-6 text-center text-xs text-slate-500">Chưa có lượt gửi IndexNow nào. Hãy bấm nút "Gửi lại toàn bộ" ở phía trên để bắt đầu.</div>
    <?php else: ?>
      <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
          <thead class="bg-slate-50 text-[11px] font-bold text-slate-500 uppercase">
            <tr>
              <th class="px-4 py-2.5">Đường dẫn</th>
              <th class="px-4 py-2.5">Trạng thái</th>
              <th class="px-4 py-2.5">Thời gian</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <?php foreach ($logs as $row): ?>
              <?php
                $st = (string) ($row['status'] ?? '');
                $badge = $st === 'ok'
                    ? 'bg-emerald-50 text-emerald-700'
                    : ($st === 'error' ? 'bg-rose-50 text-rose-700' : 'bg-slate-100 text-slate-600');
                $label = $st === 'ok' ? 'Thành công ('.$row['http_status'].')' : ($st === 'error' ? 'Lỗi ('.$row['http_status'].')' : 'Bỏ qua');
              ?>
              <tr>
                <td class="px-4 py-2.5 max-w-xs truncate font-medium text-slate-800" title="<?= $e((string) $row['url']) ?>"><?= $e((string) $row['url']) ?></td>
                <td class="px-4 py-2.5">
                  <span class="inline-block rounded-full px-2 py-0.5 text-[11px] font-bold <?= $badge ?>" title="<?= $e((string) ($row['response_note'] ?? '')) ?>"><?= $e($label) ?></span>
                </td>
                <td class="px-4 py-2.5 whitespace-nowrap text-slate-500"><?= $e(Helpers::formatDateTime((string) $row['pinged_at'])) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>

  <div class="lg:col-span-5 rounded-2xl border border-slate-200 bg-white overflow-hidden">
    <div class="border-b border-slate-100 px-5 py-4">
      <h2 class="text-sm font-extrabold text-slate-900">Lịch sử chạy tác vụ định kỳ</h2>
    </div>
    <?php if ($runs === []): ?>
      <div class="p-6 text-center text-xs text-slate-500">Chưa có lịch sử chạy nào.</div>
    <?php else: ?>
      <div class="divide-y divide-slate-100 max-h-96 overflow-y-auto">
        <?php foreach ($runs as $run): ?>
          <div class="px-5 py-3 space-y-1">
            <div class="flex items-center justify-between gap-2 text-[11px]">
              <span class="rounded bg-slate-100 px-1.5 py-0.5 font-bold uppercase text-slate-700"><?= $e((string) $run['task']) ?></span>
              <span class="text-slate-400"><?= $e(Helpers::formatDateTime((string) $run['created_at'])) ?></span>
            </div>
            <p class="text-xs text-slate-700"><?= $e((string) $run['summary']) ?></p>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>

</div>

<script>
  function svCopyText(btn, text) {
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(text).then(function () {
        var old = btn.textContent;
        btn.textContent = 'Đã chép ✓';
        setTimeout(function () { btn.textContent = old; }, 1600);
      });
    } else {
      window.prompt('Sao chép nội dung bên dưới:', text);
    }
  }
</script>
