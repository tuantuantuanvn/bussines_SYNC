<?php
/**
 * Shared Reusable Filter Toolbar Component — SyncViet UI
 *
 * Expected `$filterBar` array:
 * - id: string (unique DOM id, default 'svFilterBar')
 * - mode: 'client' | 'server' (default 'client')
 * - target: string (CSS selector of cards for 'client' mode, e.g. '#demoCardsGrid .demo-card')
 * - emptyId: string (optional DOM id for empty state block in 'client' mode)
 * - items: list<array{key: string, label: string, count?: int|null, href?: string}>
 * - active: string (currently selected key, e.g. 'all')
 * - searchEnabled: bool (default true)
 * - searchAction: string (for 'server' mode, e.g. '/demo')
 * - searchParam: string (default 'q')
 * - categoryParam: string (default 'cat')
 * - searchValue: string (default '')
 * - searchPlaceholder: string (default 'Tìm nhanh...')
 * - totalCount: int (total matching items)
 * - unitLabel: string (e.g. 'mẫu giao diện', 'bài viết')
 * - resetUrl: string (for 'server' mode reset button, e.g. '/demo')
 * - actionLink: array{href: string, label: string}|null (optional trailing link)
 */

use SyncViet\Helpers;

$e = static fn (?string $s): string => Helpers::e($s);

$fb = isset($filterBar) && is_array($filterBar) ? $filterBar : [];
$fbId = (string) ($fb['id'] ?? 'svFilterBar');
$fbMode = (string) ($fb['mode'] ?? 'client');
$fbTarget = (string) ($fb['target'] ?? '');
$fbEmptyId = (string) ($fb['emptyId'] ?? '');
$fbItems = is_array($fb['items'] ?? null) ? $fb['items'] : [];
$fbActive = (string) ($fb['active'] ?? 'all');
$fbSearchEnabled = (bool) ($fb['searchEnabled'] ?? true);
$fbSearchAction = (string) ($fb['searchAction'] ?? '');
$fbSearchParam = (string) ($fb['searchParam'] ?? 'q');
$fbCatParam = (string) ($fb['categoryParam'] ?? 'cat');
$fbSearchValue = trim((string) ($fb['searchValue'] ?? ''));
$fbSearchPlaceholder = (string) ($fb['searchPlaceholder'] ?? 'Tìm nhanh theo ngành nghề, từ khóa...');
$fbTotalCount = (int) ($fb['totalCount'] ?? 0);
$fbUnitLabel = (string) ($fb['unitLabel'] ?? 'mục');
$fbResetUrl = (string) ($fb['resetUrl'] ?? ($fbSearchAction !== '' ? $fbSearchAction : '#'));
$fbActionLink = is_array($fb['actionLink'] ?? null) ? $fb['actionLink'] : null;
$hasActiveFilter = ($fbActive !== '' && $fbActive !== 'all') || $fbSearchValue !== '';
?>
<div
  id="<?= $e($fbId) ?>"
  class="sv-filter reveal"
  data-sv-filter="<?= $e($fbMode) ?>"
  data-sv-target="<?= $e($fbTarget) ?>"
  data-sv-empty="<?= $e($fbEmptyId) ?>"
  data-sv-unit="<?= $e($fbUnitLabel) ?>"
>
  <div class="sv-filter-row">
    <!-- Single-line scrollable category rail (clean on mobile, segmented on desktop) -->
    <div class="sv-filter-rail-wrap">
      <div class="sv-filter-rail" role="tablist" aria-label="Lọc theo danh mục">
        <?php foreach ($fbItems as $item): ?>
          <?php
            $key = (string) ($item['key'] ?? '');
            $label = (string) ($item['label'] ?? '');
            $count = array_key_exists('count', $item) && $item['count'] !== null ? (int) $item['count'] : null;
            $isAct = ($key === $fbActive);
          ?>
          <?php if ($fbMode === 'server'): ?>
            <a
              href="<?= $e((string) ($item['href'] ?? $fbResetUrl)) ?>"
              role="tab"
              aria-selected="<?= $isAct ? 'true' : 'false' ?>"
              class="sv-ftab <?= $isAct ? 'is-active' : '' ?>"
            >
              <span><?= $e($label) ?></span>
              <?php if ($count !== null): ?>
                <b class="sv-ftab-cnt tnum"><?= $count ?></b>
              <?php endif; ?>
            </a>
          <?php else: ?>
            <button
              type="button"
              role="tab"
              aria-selected="<?= $isAct ? 'true' : 'false' ?>"
              data-filter-key="<?= $e($key) ?>"
              class="sv-ftab <?= $isAct ? 'is-active' : '' ?>"
            >
              <span><?= $e($label) ?></span>
              <?php if ($count !== null): ?>
                <b class="sv-ftab-cnt tnum"><?= $count ?></b>
              <?php endif; ?>
            </button>
          <?php endif; ?>
        <?php endforeach; ?>
      </div>
    </div>

    <?php if ($fbSearchEnabled): ?>
      <div class="sv-filter-tools">
        <?php if ($fbMode === 'server'): ?>
          <form method="GET" action="<?= $e($fbSearchAction) ?>" class="sv-fsearch" role="search">
            <?php if ($fbActive !== '' && $fbActive !== 'all'): ?>
              <input type="hidden" name="<?= $e($fbCatParam) ?>" value="<?= $e($fbActive) ?>">
            <?php endif; ?>
            <svg class="sv-fsearch-ic" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
              <circle cx="11" cy="11" r="7.5"/>
              <path d="M20 20l-3.6-3.6" stroke-linecap="round"/>
            </svg>
            <input
              type="search"
              name="<?= $e($fbSearchParam) ?>"
              value="<?= $e($fbSearchValue) ?>"
              placeholder="<?= $e($fbSearchPlaceholder) ?>"
              aria-label="<?= $e($fbSearchPlaceholder) ?>"
              class="sv-fsearch-input"
            >
            <?php if ($fbSearchValue !== ''): ?>
              <a
                href="<?= $e($fbActive !== '' && $fbActive !== 'all' ? $fbSearchAction.'?'.$fbCatParam.'='.urlencode($fbActive) : $fbResetUrl) ?>"
                class="sv-fsearch-clear"
                title="Xóa từ khóa"
                aria-label="Xóa từ khóa"
              >✕</a>
            <?php endif; ?>
            <button type="submit" class="sv-fsearch-btn">Tìm</button>
          </form>
        <?php else: ?>
          <div class="sv-fsearch" role="search">
            <svg class="sv-fsearch-ic" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
              <circle cx="11" cy="11" r="7.5"/>
              <path d="M20 20l-3.6-3.6" stroke-linecap="round"/>
            </svg>
            <input
              type="search"
              data-sv-search-input
              value="<?= $e($fbSearchValue) ?>"
              placeholder="<?= $e($fbSearchPlaceholder) ?>"
              aria-label="<?= $e($fbSearchPlaceholder) ?>"
              class="sv-fsearch-input"
            >
            <button
              type="button"
              data-sv-search-clear
              class="sv-fsearch-clear hidden"
              title="Xóa từ khóa"
              aria-label="Xóa từ khóa"
            >✕</button>
          </div>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </div>

  <!-- Compact live status & quick action bar -->
  <div class="sv-filter-sub">
    <div class="sv-filter-status">
      <span class="sv-filter-dot" aria-hidden="true"></span>
      <span data-sv-status-text>
        <?php if ($fbSearchValue !== ''): ?>
          Tìm thấy <strong><?= $fbTotalCount ?></strong> <?= $e($fbUnitLabel) ?> cho “<strong><?= $e($fbSearchValue) ?></strong>”
        <?php else: ?>
          Đang hiển thị <strong><?= $fbTotalCount ?></strong> <?= $e($fbUnitLabel) ?>
        <?php endif; ?>
      </span>

      <?php if ($fbMode === 'server' && $hasActiveFilter): ?>
        <a href="<?= $e($fbResetUrl) ?>" class="sv-filter-reset">Xóa bộ lọc ✕</a>
      <?php elseif ($fbMode === 'client'): ?>
        <button type="button" data-sv-reset class="sv-filter-reset hidden">Xóa bộ lọc ✕</button>
      <?php endif; ?>
    </div>

    <?php if ($fbActionLink !== null): ?>
      <a href="<?= $e((string) ($fbActionLink['href'] ?? '#')) ?>" class="sv-filter-link">
        <span><?= $e((string) ($fbActionLink['label'] ?? '')) ?></span>
        <span class="arrow">→</span>
      </a>
    <?php endif; ?>
  </div>
</div>
