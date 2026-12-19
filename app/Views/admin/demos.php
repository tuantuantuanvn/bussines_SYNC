<?php
/** @var list<array<string, mixed>> $demos */
/** @var list<array<string, mixed>> $industries */
/** @var int $totalAllDemos */
/** @var int $unassignedTotal */
/** @var int $filteredTotal */
/** @var string $q */
/** @var string $indFilter */
/** @var string $catFilter */
/** @var int $page */
/** @var int $lastPage */
/** @var string $csrf */

use SyncViet\Helpers;
use SyncViet\Performance;

$e = static fn (?string $s): string => Helpers::e($s);
$categories = Helpers::demoCategories();

$autoLiveIds = [];
foreach ($demos as $dItem) {
    $mItem = Helpers::demoMedia($dItem);
    if ($mItem['auto_live'] && $mItem['live_url'] !== '') {
        $autoLiveIds[] = (int) $dItem['id'];
    }
}

$buildAdminDemosUrl = static function (int $p) use ($q, $indFilter, $catFilter): string {
    $qs = http_build_query(array_filter([
        'q' => $q !== '' ? $q : null,
        'ind' => $indFilter !== '__all' ? $indFilter : null,
        'cat' => $catFilter !== 'all' ? $catFilter : null,
        'page' => $p > 1 ? $p : null,
    ]));

    return '/admin/demos'.($qs !== '' ? '?'.$qs : '');
};
?>
<div class="space-y-4">
  <div class="flex flex-wrap items-center justify-between gap-3">
    <p class="text-sm text-slate-600">
      Tổng cộng <strong><?= (int) ($totalAllDemos ?? count($demos)) ?></strong> mẫu giao diện
      (<span id="unassignedCounter" data-total-unassigned="<?= (int) ($unassignedTotal ?? 0) ?>" class="font-semibold <?= ($unassignedTotal ?? 0) > 0 ? 'text-amber-900' : 'text-emerald-700' ?>"><?= (int) ($unassignedTotal ?? 0) ?> chưa gắn ngành</span>).
      Đang hiển thị <strong><?= count($demos) ?></strong> / <?= (int) ($filteredTotal ?? count($demos)) ?> mẫu (trang <?= (int) ($page ?? 1) ?>/<?= (int) ($lastPage ?? 1) ?>).
    </p>
    <div class="flex flex-wrap items-center gap-2">
      <a href="/admin/industries" class="inline-flex items-center gap-1 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50 transition">
        Quản lý ngành nghề
      </a>
      <?php if ($autoLiveIds !== []): ?>
        <button
          id="btnBatchCapture"
          type="button"
          data-ids="<?= $e(implode(',', $autoLiveIds)) ?>"
          class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-4 py-2 text-xs font-bold text-white hover:bg-emerald-700 transition cursor-pointer"
        >
          <span id="batchCaptureText">Chụp ảnh nét (<?= count($autoLiveIds) ?> mẫu trang này)</span>
        </button>
      <?php endif; ?>
      <a href="/admin/demos/create" class="inline-flex items-center gap-1.5 rounded-xl bg-indigo-600 px-4 py-2 text-xs font-bold text-white hover:bg-indigo-700 transition">
        + Đăng mẫu mới
      </a>
    </div>
  </div>

  <!-- Server-side Search & Industry Filter (fast even with 1,000+ templates) -->
  <form method="GET" action="/admin/demos" class="rounded-2xl border border-slate-200 bg-white p-3.5 flex flex-wrap items-center gap-2">
    <input
      type="search"
      name="q"
      value="<?= $e($q ?? '') ?>"
      placeholder="Tìm theo tên mẫu, đường dẫn..."
      style="min-width:210px;flex:1 1 220px"
      class="rounded-xl border border-slate-300 px-3.5 py-2 text-xs focus:border-indigo-600 focus:outline-none"
    >
    <select name="cat" onchange="this.form.submit()" class="sv-admin-filter-select" aria-label="Lọc theo danh mục">
      <option value="all">Tất cả loại trang</option>
      <?php foreach ($categories as $cCode => $cLbl): ?>
        <option value="<?= $e($cCode) ?>" <?= ($catFilter ?? 'all') === $cCode ? 'selected' : '' ?>><?= $e($cLbl) ?></option>
      <?php endforeach; ?>
    </select>
    <select name="ind" onchange="this.form.submit()" class="sv-admin-filter-select" aria-label="Lọc theo ngành nghề">
      <option value="__all" <?= ($indFilter ?? '__all') === '__all' ? 'selected' : '' ?>>Tất cả ngành (<?= (int) ($totalAllDemos ?? 0) ?>)</option>
      <option value="__empty" <?= ($indFilter ?? '__all') === '__empty' ? 'selected' : '' ?>>Chưa chọn ngành nghề (<?= (int) ($unassignedTotal ?? 0) ?>)</option>
      <?php foreach ($industries as $indOpt): ?>
        <option value="<?= $e((string) $indOpt['slug']) ?>" <?= ($indFilter ?? '__all') === (string) $indOpt['slug'] ? 'selected' : '' ?>><?= $e((string) $indOpt['name']) ?></option>
      <?php endforeach; ?>
    </select>
    <button type="submit" class="rounded-xl bg-slate-900 px-4 py-2 text-xs font-bold text-white hover:bg-indigo-600 cursor-pointer">Lọc</button>
    <?php if (($q ?? '') !== '' || ($indFilter ?? '__all') !== '__all' || ($catFilter ?? 'all') !== 'all'): ?>
      <a href="/admin/demos" class="rounded-xl border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50">Xóa lọc</a>
    <?php endif; ?>
  </form>

  <div id="batchCaptureNotice" class="hidden rounded-xl border border-indigo-200 bg-indigo-50 px-4 py-3 text-xs font-semibold text-indigo-800"></div>

  <?php if ($demos === []): ?>
    <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center space-y-2">
      <p class="text-sm font-bold text-slate-800">Không tìm thấy mẫu giao diện nào khớp bộ lọc này.</p>
      <a href="/admin/demos" class="inline-flex items-center rounded-xl bg-slate-900 px-4 py-2 text-xs font-bold text-white">Xem tất cả mẫu</a>
    </div>
  <?php else: ?>
    <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
      <?php foreach ($demos as $demo): ?>
        <?php
          $demoId = (int) $demo['id'];
          $media = Helpers::demoMedia($demo);
          $canCapture = $media['live_url'] !== '';
          $currentIndustry = trim((string) ($demo['industry_slug'] ?? ''));
        ?>
        <div id="demoCard-<?= $demoId ?>" data-demo-card data-card-industry="<?= $e($currentIndustry) ?>" class="flex flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
          <div class="relative aspect-[16/10] bg-slate-100 overflow-hidden">
            <div class="js-card-media absolute inset-0">
              <?php if ($media['auto_live']): ?>
                <?= Helpers::renderLiveShot($media['live_url']) ?>
              <?php else: ?>
                <img src="<?= $e($media['img']) ?>" alt="<?= $e((string) $demo['title']) ?>" loading="lazy" decoding="async" class="h-full w-full object-cover">
              <?php endif; ?>
            </div>
            <div class="absolute top-2.5 left-2.5 sv-card-badges-left flex flex-wrap gap-1.5 z-10">
              <span class="rounded-full bg-slate-900/80 px-2.5 py-0.5 text-[11px] font-semibold text-white">
                <?= $e(Helpers::demoCategoryLabel((string) $demo['category'])) ?>
              </span>
              <?php if ($media['auto_live']): ?>
                <span class="js-auto-badge rounded-full bg-amber-400 px-2.5 py-0.5 text-[11px] font-bold text-slate-950">Chưa có ảnh tĩnh</span>
              <?php else: ?>
                <span class="js-auto-badge rounded-full bg-emerald-600 px-2.5 py-0.5 text-[11px] font-bold text-white">Ảnh tĩnh nhẹ</span>
              <?php endif; ?>
              <?php if (! empty($demo['is_featured'])): ?>
                <span class="rounded-full bg-indigo-600 px-2.5 py-0.5 text-[11px] font-bold text-white">Nổi bật</span>
              <?php endif; ?>
            </div>
            <span class="absolute top-2.5 right-2.5 z-10 rounded-full px-2.5 py-0.5 text-[11px] font-bold <?= ! empty($demo['is_published']) ? 'bg-emerald-500 text-white' : 'bg-slate-600 text-white' ?>">
              <?= ! empty($demo['is_published']) ? 'Đang hiện' : 'Đang ẩn' ?>
            </span>
          </div>

          <div class="flex flex-1 flex-col p-4">
            <h3 class="text-sm font-bold text-slate-900 line-clamp-2"><?= $e((string) $demo['title']) ?></h3>
            <p class="mt-1 text-xs text-slate-500">
              <?= $e(Helpers::publicPriceLabel((string) ($demo['price_label'] ?? ''))) ?> &middot; <?= (int) $demo['views_count'] ?> lượt xem
            </p>

            <!-- Quick Industry Selector (auto-saves on change) -->
            <div class="sv-quick-ind <?= $currentIndustry !== '' ? 'is-assigned' : '' ?>" data-quick-ind-box="<?= $demoId ?>">
              <div class="sv-quick-ind-top">
                <label for="quickInd-<?= $demoId ?>" class="sv-quick-ind-lbl">Ngành nghề</label>
                <span class="sv-quick-ind-status" data-quick-ind-status="<?= $demoId ?>"><?= $currentIndustry !== '' ? 'Đã gắn' : 'Mặc định trống' ?></span>
              </div>
              <select
                id="quickInd-<?= $demoId ?>"
                data-quick-industry="<?= $demoId ?>"
                data-prev-value="<?= $e($currentIndustry) ?>"
                class="sv-quick-ind-select <?= $currentIndustry === '' ? 'is-empty' : '' ?>"
              >
                <option value="">— Chưa chọn ngành nghề —</option>
                <?php foreach ($industries as $indOpt): ?>
                  <?php $indSlugOpt = (string) $indOpt['slug']; ?>
                  <option value="<?= $e($indSlugOpt) ?>" <?= $currentIndustry === $indSlugOpt ? 'selected' : '' ?>>
                    <?= $e((string) $indOpt['name']) ?><?= empty($indOpt['is_active']) ? ' (Đang ẩn)' : '' ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="mt-3 flex flex-wrap items-center gap-2 border-t border-slate-100 pt-3">
              <a href="/admin/demos/<?= $demoId ?>/edit" class="rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-600">Sửa</a>
              <?php if ($canCapture): ?>
                <button
                  type="button"
                  data-capture-demo="<?= $demoId ?>"
                  class="rounded-lg border border-indigo-200 bg-indigo-50 px-3 py-1.5 text-xs font-semibold text-indigo-700 hover:bg-indigo-600 hover:text-white transition cursor-pointer"
                >
                  Chụp ảnh
                </button>
              <?php endif; ?>
              <a href="/demo/<?= $e((string) $demo['slug']) ?>" target="_blank" class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">Xem ↗</a>
              <form method="POST" action="/admin/demos/<?= $demoId ?>/toggle" class="inline">
                <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
                <button type="submit" class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer">
                  <?= ! empty($demo['is_published']) ? 'Ẩn' : 'Hiện' ?>
                </button>
              </form>
              <form method="POST" action="/admin/demos/<?= $demoId ?>/delete" onsubmit="return confirm('Xóa vĩnh viễn mẫu giao diện này?')" class="ms-auto">
                <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
                <button type="submit" class="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-rose-600 hover:bg-rose-50 cursor-pointer">Xóa</button>
              </form>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <?php if (($lastPage ?? 1) > 1): ?>
      <?php $win = Performance::paginationWindow((int) $page, (int) $lastPage, 2); ?>
      <nav class="flex flex-wrap items-center justify-center gap-1.5 pt-4" aria-label="Phân trang kho mẫu">
        <?php if ($page > 1): ?>
          <a href="<?= $e($buildAdminDemosUrl($page - 1)) ?>" class="rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-bold text-slate-700 hover:bg-slate-50">← Trước</a>
        <?php endif; ?>
        <?php foreach ($win as $slot): ?>
          <?php if ($slot === '...'): ?>
            <span class="px-2 text-xs text-slate-400">…</span>
          <?php else: ?>
            <?php $pNum = (int) $slot; ?>
            <a href="<?= $e($buildAdminDemosUrl($pNum)) ?>" class="rounded-xl px-3 py-1.5 text-xs font-bold <?= $pNum === $page ? 'bg-slate-900 text-white' : 'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50' ?>"><?= $pNum ?></a>
          <?php endif; ?>
        <?php endforeach; ?>
        <?php if ($page < $lastPage): ?>
          <a href="<?= $e($buildAdminDemosUrl($page + 1)) ?>" class="rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-bold text-slate-700 hover:bg-slate-50">Sau →</a>
        <?php endif; ?>
      </nav>
    <?php endif; ?>
  <?php endif; ?>
</div>

<script>
(function () {
  var csrf = <?= json_encode($csrf, JSON_UNESCAPED_SLASHES) ?>;

  function captureSingleDemo(demoId, triggerBtn) {
    var card = document.getElementById('demoCard-' + demoId);
    var origText = triggerBtn ? triggerBtn.textContent : 'Chụp ảnh';
    if (triggerBtn) {
      triggerBtn.disabled = true;
      triggerBtn.classList.add('opacity-60');
      triggerBtn.textContent = 'Đang chụp...';
    }
    var fd = new FormData();
    fd.append('_csrf', csrf);

    return fetch('/admin/demos/' + demoId + '/capture-thumb', {
      method: 'POST',
      body: fd,
      credentials: 'same-origin'
    })
      .then(function (r) { return r.json().catch(function () { return { ok: false, error: 'Lỗi máy chủ (HTTP ' + r.status + ')' }; }); })
      .then(function (data) {
        if (triggerBtn) {
          triggerBtn.disabled = false;
          triggerBtn.classList.remove('opacity-60');
          triggerBtn.textContent = (data && data.ok) ? 'Chụp lại' : origText;
        }
        if (data && data.ok && data.url && card) {
          var mediaBox = card.querySelector('.js-card-media');
          if (mediaBox) {
            mediaBox.innerHTML = '';
            var img = document.createElement('img');
            img.src = data.url + '?t=' + Date.now();
            img.alt = 'Ảnh đại diện đã chụp';
            img.loading = 'lazy';
            img.className = 'h-full w-full object-cover';
            mediaBox.appendChild(img);
          }
          var badge = card.querySelector('.js-auto-badge');
          if (badge) {
            badge.className = 'js-auto-badge rounded-full bg-emerald-600 px-2.5 py-0.5 text-[11px] font-bold text-white';
            badge.textContent = 'Ảnh nét · ' + (data.kb || 0) + ' KB';
          }
        }
        return data;
      })
      .catch(function () {
        if (triggerBtn) {
          triggerBtn.disabled = false;
          triggerBtn.classList.remove('opacity-60');
          triggerBtn.textContent = origText;
        }
        return { ok: false, error: 'Mất kết nối khi chụp ảnh.' };
      });
  }

  document.addEventListener('click', function (ev) {
    var btn = ev.target.closest('[data-capture-demo]');
    if (!btn) return;
    var id = btn.getAttribute('data-capture-demo');
    var notice = document.getElementById('batchCaptureNotice');
    if (!id) return;
    captureSingleDemo(id, btn).then(function (data) {
      if (!notice) return;
      notice.classList.remove('hidden');
      if (data && data.ok) {
        notice.className = 'rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-semibold text-emerald-800';
        notice.textContent = data.message || 'Đã chụp và lưu ảnh đại diện sắc nét!';
      } else {
        notice.className = 'rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-semibold text-rose-700';
        notice.textContent = (data && data.error) ? data.error : 'Không thể chụp ảnh mẫu này.';
      }
    });
  });

  var batchBtn = document.getElementById('btnBatchCapture');
  var batchText = document.getElementById('batchCaptureText');
  if (batchBtn) {
    batchBtn.addEventListener('click', function () {
      var rawIds = (batchBtn.getAttribute('data-ids') || '').split(',').filter(Boolean);
      if (!rawIds.length) return;
      var notice = document.getElementById('batchCaptureNotice');
      batchBtn.disabled = true;
      batchBtn.classList.add('opacity-70');
      var okCount = 0;
      var failCount = 0;

      (function runNext(idx) {
        if (idx >= rawIds.length) {
          batchBtn.disabled = false;
          batchBtn.classList.remove('opacity-70');
          if (batchText) batchText.textContent = 'Đã chụp xong (' + okCount + '/' + rawIds.length + ')';
          if (notice) {
            notice.classList.remove('hidden');
            notice.className = failCount === 0
              ? 'rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-semibold text-emerald-800'
              : 'rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs font-semibold text-amber-900';
            notice.textContent = 'Hoàn tất tự chụp ảnh nét: thành công ' + okCount + '/' + rawIds.length + ' mẫu' + (failCount > 0 ? ' (' + failCount + ' mẫu cần bấm Chụp ảnh lại).' : '!');
          }
          return;
        }
        var currentId = rawIds[idx];
        var cardBtn = document.querySelector('[data-capture-demo="' + currentId + '"]');
        if (batchText) batchText.textContent = 'Đang chụp mẫu ' + (idx + 1) + '/' + rawIds.length + '...';
        if (notice) {
          notice.classList.remove('hidden');
          notice.className = 'rounded-xl border border-indigo-200 bg-indigo-50 px-4 py-3 text-xs font-semibold text-indigo-800';
          notice.textContent = 'Đang chụp ảnh độ phân giải 1440×900 cho mẫu ' + (idx + 1) + '/' + rawIds.length + ' — vui lòng giữ trang mở...';
        }
        captureSingleDemo(currentId, cardBtn).then(function (res) {
          if (res && res.ok) okCount++; else failCount++;
          runNext(idx + 1);
        });
      })(0);
    });
  }

  // Quick-save Industry dropdown directly on each card (zero page reload)
  document.addEventListener('change', function (ev) {
    var sel = ev.target.closest('[data-quick-industry]');
    if (!sel) return;
    var demoId = sel.getAttribute('data-quick-industry');
    var prevVal = sel.getAttribute('data-prev-value') || '';
    var nextVal = sel.value || '';
    var box = document.querySelector('[data-quick-ind-box="' + demoId + '"]');
    var statusEl = document.querySelector('[data-quick-ind-status="' + demoId + '"]');
    var card = document.getElementById('demoCard-' + demoId);

    sel.disabled = true;
    if (box) {
      box.classList.add('is-saving');
      box.classList.remove('is-error');
    }
    if (statusEl) {
      statusEl.className = 'sv-quick-ind-status';
      statusEl.textContent = 'Đang lưu...';
    }

    var fd = new FormData();
    fd.append('_csrf', csrf);
    fd.append('industry_slug', nextVal);

    fetch('/admin/demos/' + demoId + '/quick-industry', {
      method: 'POST',
      body: fd,
      credentials: 'same-origin'
    })
      .then(function (r) { return r.json().catch(function () { return { ok: false, error: 'Lỗi máy chủ (HTTP ' + r.status + ')' }; }); })
      .then(function (data) {
        sel.disabled = false;
        if (box) box.classList.remove('is-saving');
        if (data && data.ok) {
          var savedSlug = data.industry_slug || '';
          sel.setAttribute('data-prev-value', savedSlug);
          sel.classList.toggle('is-empty', savedSlug === '');
          if (box) box.classList.toggle('is-assigned', savedSlug !== '');
          if (card) card.setAttribute('data-card-industry', savedSlug);
          if (statusEl) {
            statusEl.className = 'sv-quick-ind-status is-ok';
            statusEl.textContent = '✓ Đã lưu';
          }
          var counter = document.getElementById('unassignedCounter');
          if (counter) {
            var curCnt = parseInt(counter.getAttribute('data-total-unassigned') || '0', 10);
            if (prevVal === '' && savedSlug !== '') curCnt = Math.max(0, curCnt - 1);
            else if (prevVal !== '' && savedSlug === '') curCnt = curCnt + 1;
            counter.setAttribute('data-total-unassigned', String(curCnt));
            counter.textContent = curCnt + ' chưa gắn ngành';
            counter.className = 'font-semibold ' + (curCnt > 0 ? 'text-amber-900' : 'text-emerald-700');
          }
        } else {
          sel.value = prevVal;
          sel.classList.toggle('is-empty', prevVal === '');
          if (box) box.classList.add('is-error');
          if (statusEl) {
            statusEl.className = 'sv-quick-ind-status is-err';
            statusEl.textContent = (data && data.error) ? data.error : 'Lưu thất bại';
          }
        }
      })
      .catch(function () {
        sel.disabled = false;
        sel.value = prevVal;
        sel.classList.toggle('is-empty', prevVal === '');
        if (box) {
          box.classList.remove('is-saving');
          box.classList.add('is-error');
        }
        if (statusEl) {
          statusEl.className = 'sv-quick-ind-status is-err';
          statusEl.textContent = 'Mất kết nối';
        }
      });
  });
})();
</script>
