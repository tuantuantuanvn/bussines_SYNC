<?php
/**
 * Shared Reusable Dropdown Filter Toolbar Component — SyncViet UI
 *
 * Expected `$filterBar` array:
 * - id: string (unique DOM id)
 * - mode: 'client' | 'server'
 * - target: string (CSS selector of cards in 'client' mode)
 * - gridSelector: string (CSS selector of parent container for client-side price sorting)
 * - emptyId: string (optional DOM id for empty state in 'client' mode)
 * - categoryLabel: string (default 'Danh mục')
 * - items: list<array{key: string, label: string, count?: int|null, href?: string}>
 * - active: string (currently selected category key, e.g. 'all')
 * - industryEnabled: bool (default false)
 * - industryLabel: string (default 'Ngành nghề')
 * - industryParam: string (default 'industry')
 * - industryItems: list<array{key: string, label: string, count?: int|null, href?: string}>
 * - activeIndustry: string (default 'all')
 * - priceEnabled: bool (default false)
 * - priceLabel: string (default 'Mức giá')
 * - priceParam: string (default 'price')
 * - priceItems: list<array{key: string, label: string, href?: string, divider?: bool}>
 * - activePrice: string (default 'all')
 * - searchEnabled: bool (default true)
 * - searchAction: string (for 'server' mode)
 * - searchParam: string (default 'q')
 * - categoryParam: string (default 'cat')
 * - searchValue: string (default '')
 * - searchPlaceholder: string
 * - resetUrl: string
 */

use SyncViet\Helpers;

$e = static fn (?string $s): string => Helpers::e($s);

$fb = isset($filterBar) && is_array($filterBar) ? $filterBar : [];
$fbId = (string) ($fb['id'] ?? 'svFilterBar');
$fbMode = (string) ($fb['mode'] ?? 'client');
$fbTarget = (string) ($fb['target'] ?? '');
$fbGrid = (string) ($fb['gridSelector'] ?? '');
$fbEmptyId = (string) ($fb['emptyId'] ?? '');

$fbCatLabel = (string) ($fb['categoryLabel'] ?? 'Danh mục');
$fbItems = is_array($fb['items'] ?? null) ? $fb['items'] : [];
$fbActive = (string) ($fb['active'] ?? 'all');

$fbIndustryEnabled = (bool) ($fb['industryEnabled'] ?? false);
$fbIndustryLabel = (string) ($fb['industryLabel'] ?? 'Ngành nghề');
$fbIndustryParam = (string) ($fb['industryParam'] ?? 'industry');
$fbIndustryItems = is_array($fb['industryItems'] ?? null) ? $fb['industryItems'] : [];
$fbActiveIndustry = (string) ($fb['activeIndustry'] ?? 'all');

$fbPriceEnabled = (bool) ($fb['priceEnabled'] ?? false);
$fbPriceLabel = (string) ($fb['priceLabel'] ?? 'Mức giá');
$fbPriceParam = (string) ($fb['priceParam'] ?? 'price');
$fbPriceItems = is_array($fb['priceItems'] ?? null) ? $fb['priceItems'] : [];
$fbActivePrice = (string) ($fb['activePrice'] ?? 'all');

$fbSearchEnabled = (bool) ($fb['searchEnabled'] ?? true);
$fbSearchAction = (string) ($fb['searchAction'] ?? '');
$fbSearchParam = (string) ($fb['searchParam'] ?? 'q');
$fbCatParam = (string) ($fb['categoryParam'] ?? 'cat');
$fbSearchValue = trim((string) ($fb['searchValue'] ?? ''));
$fbSearchPlaceholder = (string) ($fb['searchPlaceholder'] ?? 'Tìm nhanh theo từ khóa...');
$fbResetUrl = (string) ($fb['resetUrl'] ?? ($fbSearchAction !== '' ? $fbSearchAction : '#'));

$activeCatItem = $fbItems[0] ?? ['key' => 'all', 'label' => 'Tất cả', 'count' => null];
foreach ($fbItems as $it) {
    if ((string) ($it['key'] ?? '') === $fbActive) {
        $activeCatItem = $it;
        break;
    }
}
$activeIndustryItem = $fbIndustryItems[0] ?? ['key' => 'all', 'label' => 'Tất cả ngành', 'count' => null];
foreach ($fbIndustryItems as $iit) {
    if ((string) ($iit['key'] ?? '') === $fbActiveIndustry) {
        $activeIndustryItem = $iit;
        break;
    }
}
$activePriceItem = $fbPriceItems[0] ?? ['key' => 'all', 'label' => 'Tất cả mức giá'];
foreach ($fbPriceItems as $pit) {
    if ((string) ($pit['key'] ?? '') === $fbActivePrice) {
        $activePriceItem = $pit;
        break;
    }
}
$catIsFiltered = ($fbActive !== '' && $fbActive !== 'all');
$industryIsFiltered = ($fbActiveIndustry !== '' && $fbActiveIndustry !== 'all');
$priceIsFiltered = ($fbActivePrice !== '' && $fbActivePrice !== 'all');

$hasIndustryDd = $fbIndustryEnabled && $fbIndustryItems !== [];
$hasPriceDd = $fbPriceEnabled && $fbPriceItems !== [];
$ddCount = 1 + ($hasIndustryDd ? 1 : 0) + ($hasPriceDd ? 1 : 0);
$ddCountClass = match ($ddCount) {
    3 => 'has-three-dd',
    2 => 'has-two-dd',
    default => 'has-one-dd',
};
?>
<div
  id="<?= $e($fbId) ?>"
  class="sv-filter reveal"
  data-sv-filter="<?= $e($fbMode) ?>"
  data-sv-target="<?= $e($fbTarget) ?>"
  data-sv-grid="<?= $e($fbGrid) ?>"
  data-sv-empty="<?= $e($fbEmptyId) ?>"
>
  <div class="sv-filter-bar <?= $ddCountClass ?>">
    <div class="sv-dd-group">
      <!-- Dropdown 1: Category -->
      <div class="sv-dd" data-sv-dd="category">
        <button
          type="button"
          class="sv-dd-btn <?= $catIsFiltered ? 'is-filtered' : '' ?>"
          data-sv-dd-trigger
          aria-haspopup="listbox"
          aria-expanded="false"
        >
          <span class="sv-dd-ic" aria-hidden="true">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>
          </span>
          <span class="sv-dd-text">
            <small><?= $e($fbCatLabel) ?></small>
            <b data-sv-dd-value><?= $e((string) ($activeCatItem['label'] ?? 'Tất cả')) ?></b>
          </span>
          <svg class="sv-dd-chev" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
        </button>

        <div class="sv-dd-menu is-left" role="listbox" aria-label="<?= $e($fbCatLabel) ?>">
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
                role="option"
                aria-selected="<?= $isAct ? 'true' : 'false' ?>"
                class="sv-dd-opt <?= $isAct ? 'is-active' : '' ?>"
              >
                <span class="sv-dd-opt-lbl"><?= $e($label) ?></span>
                <span class="sv-dd-opt-r">
                  <?php if ($count !== null): ?>
                    <em class="sv-dd-cnt tnum"><?= $count ?></em>
                  <?php endif; ?>
                  <span class="sv-dd-check" aria-hidden="true">✓</span>
                </span>
              </a>
            <?php else: ?>
              <button
                type="button"
                role="option"
                aria-selected="<?= $isAct ? 'true' : 'false' ?>"
                data-filter-key="<?= $e($key) ?>"
                data-filter-label="<?= $e($label) ?>"
                class="sv-dd-opt <?= $isAct ? 'is-active' : '' ?>"
              >
                <span class="sv-dd-opt-lbl"><?= $e($label) ?></span>
                <span class="sv-dd-opt-r">
                  <?php if ($count !== null): ?>
                    <em class="sv-dd-cnt tnum"><?= $count ?></em>
                  <?php endif; ?>
                  <span class="sv-dd-check" aria-hidden="true">✓</span>
                </span>
              </button>
            <?php endif; ?>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- Dropdown 2: Industry (optional) -->
      <?php if ($hasIndustryDd): ?>
        <div class="sv-dd" data-sv-dd="industry">
          <button
            type="button"
            class="sv-dd-btn <?= $industryIsFiltered ? 'is-filtered' : '' ?>"
            data-sv-dd-trigger
            aria-haspopup="listbox"
            aria-expanded="false"
          >
            <span class="sv-dd-ic" aria-hidden="true">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 7V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v2"/><path d="M2 13h20"/></svg>
            </span>
            <span class="sv-dd-text">
              <small><?= $e($fbIndustryLabel) ?></small>
              <b data-sv-dd-value><?= $e((string) ($activeIndustryItem['label'] ?? 'Tất cả ngành')) ?></b>
            </span>
            <svg class="sv-dd-chev" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
          </button>

          <div class="sv-dd-menu is-left is-scroll" role="listbox" aria-label="<?= $e($fbIndustryLabel) ?>">
            <?php foreach ($fbIndustryItems as $iItem): ?>
              <?php
                $iKey = (string) ($iItem['key'] ?? '');
                $iLabel = (string) ($iItem['label'] ?? '');
                $iCount = array_key_exists('count', $iItem) && $iItem['count'] !== null ? (int) $iItem['count'] : null;
                $isIAct = ($iKey === $fbActiveIndustry);
              ?>
              <?php if ($fbMode === 'server'): ?>
                <a
                  href="<?= $e((string) ($iItem['href'] ?? $fbResetUrl)) ?>"
                  role="option"
                  aria-selected="<?= $isIAct ? 'true' : 'false' ?>"
                  class="sv-dd-opt <?= $isIAct ? 'is-active' : '' ?>"
                >
                  <span class="sv-dd-opt-lbl"><?= $e($iLabel) ?></span>
                  <span class="sv-dd-opt-r">
                    <?php if ($iCount !== null): ?>
                      <em class="sv-dd-cnt tnum"><?= $iCount ?></em>
                    <?php endif; ?>
                    <span class="sv-dd-check" aria-hidden="true">✓</span>
                  </span>
                </a>
              <?php else: ?>
                <button
                  type="button"
                  role="option"
                  aria-selected="<?= $isIAct ? 'true' : 'false' ?>"
                  data-industry-key="<?= $e($iKey) ?>"
                  data-industry-label="<?= $e($iLabel) ?>"
                  class="sv-dd-opt <?= $isIAct ? 'is-active' : '' ?>"
                >
                  <span class="sv-dd-opt-lbl"><?= $e($iLabel) ?></span>
                  <span class="sv-dd-opt-r">
                    <?php if ($iCount !== null): ?>
                      <em class="sv-dd-cnt tnum"><?= $iCount ?></em>
                    <?php endif; ?>
                    <span class="sv-dd-check" aria-hidden="true">✓</span>
                  </span>
                </button>
              <?php endif; ?>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endif; ?>

      <!-- Dropdown 3: Price Filter & Sort (optional) -->
      <?php if ($hasPriceDd): ?>
        <div class="sv-dd" data-sv-dd="price">
          <button
            type="button"
            class="sv-dd-btn <?= $priceIsFiltered ? 'is-filtered' : '' ?>"
            data-sv-dd-trigger
            aria-haspopup="listbox"
            aria-expanded="false"
          >
            <span class="sv-dd-ic" aria-hidden="true">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
            </span>
            <span class="sv-dd-text">
              <small><?= $e($fbPriceLabel) ?></small>
              <b data-sv-dd-value><?= $e((string) ($activePriceItem['label'] ?? 'Tất cả mức giá')) ?></b>
            </span>
            <svg class="sv-dd-chev" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
          </button>

          <div class="sv-dd-menu is-right" role="listbox" aria-label="<?= $e($fbPriceLabel) ?>">
            <?php foreach ($fbPriceItems as $pItem): ?>
              <?php
                $pKey = (string) ($pItem['key'] ?? '');
                $pLabel = (string) ($pItem['label'] ?? '');
                $isPAct = ($pKey === $fbActivePrice);
              ?>
              <?php if (! empty($pItem['divider'])): ?>
                <div class="sv-dd-sep" role="separator"></div>
              <?php endif; ?>
              <?php if ($fbMode === 'server'): ?>
                <a
                  href="<?= $e((string) ($pItem['href'] ?? $fbResetUrl)) ?>"
                  role="option"
                  aria-selected="<?= $isPAct ? 'true' : 'false' ?>"
                  class="sv-dd-opt <?= $isPAct ? 'is-active' : '' ?>"
                >
                  <span class="sv-dd-opt-lbl"><?= $e($pLabel) ?></span>
                  <span class="sv-dd-opt-r"><span class="sv-dd-check" aria-hidden="true">✓</span></span>
                </a>
              <?php else: ?>
                <button
                  type="button"
                  role="option"
                  aria-selected="<?= $isPAct ? 'true' : 'false' ?>"
                  data-price-key="<?= $e($pKey) ?>"
                  data-price-label="<?= $e($pLabel) ?>"
                  class="sv-dd-opt <?= $isPAct ? 'is-active' : '' ?>"
                >
                  <span class="sv-dd-opt-lbl"><?= $e($pLabel) ?></span>
                  <span class="sv-dd-opt-r"><span class="sv-dd-check" aria-hidden="true">✓</span></span>
                </button>
              <?php endif; ?>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endif; ?>
    </div>

    <!-- Integrated Search Input -->
    <?php if ($fbSearchEnabled): ?>
      <div class="sv-filter-tools">
        <?php if ($fbMode === 'server'): ?>
          <form method="GET" action="<?= $e($fbSearchAction) ?>" class="sv-fsearch" role="search" toolname="search_syncviet_catalog" tooldescription="Tìm kiếm mẫu giao diện hoặc bài viết chuyên môn trên SyncViet theo từ khóa.">
            <?php if ($catIsFiltered): ?>
              <input type="hidden" name="<?= $e($fbCatParam) ?>" value="<?= $e($fbActive) ?>">
            <?php endif; ?>
            <?php if ($hasIndustryDd && $industryIsFiltered): ?>
              <input type="hidden" name="<?= $e($fbIndustryParam) ?>" value="<?= $e($fbActiveIndustry) ?>">
            <?php endif; ?>
            <?php if ($hasPriceDd && $priceIsFiltered): ?>
              <input type="hidden" name="<?= $e($fbPriceParam) ?>" value="<?= $e($fbActivePrice) ?>">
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
              <?php
                $clearQs = http_build_query(array_filter([
                    $fbCatParam => $catIsFiltered ? $fbActive : null,
                    $fbIndustryParam => ($hasIndustryDd && $industryIsFiltered) ? $fbActiveIndustry : null,
                    $fbPriceParam => ($hasPriceDd && $priceIsFiltered) ? $fbActivePrice : null,
                ]));
              ?>
              <a
                href="<?= $e($clearQs !== '' ? $fbSearchAction.'?'.$clearQs : $fbResetUrl) ?>"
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
</div>
