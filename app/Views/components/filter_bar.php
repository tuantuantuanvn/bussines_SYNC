<?php
/**
 * Shared Editorial Dropdown & Mobile Bottom-Sheet Filter Component — SyncViet
 */

use SyncViet\Helpers;

$e = static fn (?string $s): string => Helpers::e($s);

$fb = isset($filterBar) && is_array($filterBar) ? $filterBar : [];
$fbId = (string) ($fb['id'] ?? 'svFilterBar');
$fbMode = (string) ($fb['mode'] ?? 'client');
$fbTarget = (string) ($fb['target'] ?? '');
$fbGrid = (string) ($fb['gridSelector'] ?? '');
$fbEmptyId = (string) ($fb['emptyId'] ?? '');

$fbCatLabel = (string) ($fb['categoryLabel'] ?? 'Loại website');
$fbItems = is_array($fb['items'] ?? null) ? $fb['items'] : [];
$fbActive = (string) ($fb['active'] ?? 'all');

$fbIndustryEnabled = (bool) ($fb['industryEnabled'] ?? false);
$fbIndustryLabel = (string) ($fb['industryLabel'] ?? 'Ngành nghề');
$fbIndustryParam = (string) ($fb['industryParam'] ?? 'industry');
$fbIndustryItems = is_array($fb['industryItems'] ?? null) ? $fb['industryItems'] : [];
$fbActiveIndustry = (string) ($fb['activeIndustry'] ?? 'all');

$fbPriceEnabled = (bool) ($fb['priceEnabled'] ?? false);
$fbPriceLabel = (string) ($fb['priceLabel'] ?? 'Khoảng giá');
$fbPriceParam = (string) ($fb['priceParam'] ?? 'price');
$fbPriceItems = is_array($fb['priceItems'] ?? null) ? $fb['priceItems'] : [];
$fbActivePrice = (string) ($fb['activePrice'] ?? 'all');

$fbSearchEnabled = (bool) ($fb['searchEnabled'] ?? true);
$fbSearchAction = (string) ($fb['searchAction'] ?? '');
$fbSearchParam = (string) ($fb['searchParam'] ?? 'q');
$fbCatParam = (string) ($fb['categoryParam'] ?? 'cat');
$fbSearchValue = trim((string) ($fb['searchValue'] ?? ''));
$fbSearchPlaceholder = (string) ($fb['searchPlaceholder'] ?? 'Tìm theo ngành hàng, tính năng...');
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
$activeFilterCount = ($catIsFiltered ? 1 : 0) + ($industryIsFiltered ? 1 : 0) + ($priceIsFiltered ? 1 : 0);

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
  class="sv-filter"
  data-sv-filter="<?= $e($fbMode) ?>"
  data-sv-target="<?= $e($fbTarget) ?>"
  data-sv-grid="<?= $e($fbGrid) ?>"
  data-sv-empty="<?= $e($fbEmptyId) ?>"
  data-sv-reset-url="<?= $e($fbResetUrl) ?>"
>
  <!-- Desktop / Tablet Inline Editorial Filter Bar -->
  <div class="sv-filter-bar <?= $ddCountClass ?>">
    <div class="sv-dd-group">
      <?php if ($hasIndustryDd): ?>
        <div class="sv-dd" data-sv-dd="industry">
          <button
            type="button"
            class="sv-dd-btn <?= $industryIsFiltered ? 'is-filtered' : '' ?>"
            data-sv-dd-trigger
            aria-haspopup="listbox"
            aria-expanded="false"
          >
            <span class="sv-dd-text">
              <small><?= $e($fbIndustryLabel) ?></small>
              <b data-sv-dd-value><?= $e((string) ($activeIndustryItem['label'] ?? 'Tất cả ngành')) ?></b>
            </span>
            <svg class="sv-dd-chev" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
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
                <a href="<?= $e((string) ($iItem['href'] ?? $fbResetUrl)) ?>" role="option" aria-selected="<?= $isIAct ? 'true' : 'false' ?>" class="sv-dd-opt <?= $isIAct ? 'is-active' : '' ?>">
                  <span class="sv-dd-opt-lbl"><?= $e($iLabel) ?></span>
                  <span class="sv-dd-opt-r"><?php if ($iCount !== null): ?><em class="sv-dd-cnt tnum"><?= $iCount ?></em><?php endif; ?><span class="sv-dd-check" aria-hidden="true">✓</span></span>
                </a>
              <?php else: ?>
                <button type="button" role="option" aria-selected="<?= $isIAct ? 'true' : 'false' ?>" data-industry-key="<?= $e($iKey) ?>" data-industry-label="<?= $e($iLabel) ?>" class="sv-dd-opt <?= $isIAct ? 'is-active' : '' ?>">
                  <span class="sv-dd-opt-lbl"><?= $e($iLabel) ?></span>
                  <span class="sv-dd-opt-r"><?php if ($iCount !== null): ?><em class="sv-dd-cnt tnum"><?= $iCount ?></em><?php endif; ?><span class="sv-dd-check" aria-hidden="true">✓</span></span>
                </button>
              <?php endif; ?>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endif; ?>

      <div class="sv-dd" data-sv-dd="category">
        <button
          type="button"
          class="sv-dd-btn <?= $catIsFiltered ? 'is-filtered' : '' ?>"
          data-sv-dd-trigger
          aria-haspopup="listbox"
          aria-expanded="false"
        >
          <span class="sv-dd-text">
            <small><?= $e($fbCatLabel) ?></small>
            <b data-sv-dd-value><?= $e((string) ($activeCatItem['label'] ?? 'Tất cả')) ?></b>
          </span>
          <svg class="sv-dd-chev" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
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
              <a href="<?= $e((string) ($item['href'] ?? $fbResetUrl)) ?>" role="option" aria-selected="<?= $isAct ? 'true' : 'false' ?>" class="sv-dd-opt <?= $isAct ? 'is-active' : '' ?>">
                <span class="sv-dd-opt-lbl"><?= $e($label) ?></span>
                <span class="sv-dd-opt-r"><?php if ($count !== null): ?><em class="sv-dd-cnt tnum"><?= $count ?></em><?php endif; ?><span class="sv-dd-check" aria-hidden="true">✓</span></span>
              </a>
            <?php else: ?>
              <button type="button" role="option" aria-selected="<?= $isAct ? 'true' : 'false' ?>" data-filter-key="<?= $e($key) ?>" data-filter-label="<?= $e($label) ?>" class="sv-dd-opt <?= $isAct ? 'is-active' : '' ?>">
                <span class="sv-dd-opt-lbl"><?= $e($label) ?></span>
                <span class="sv-dd-opt-r"><?php if ($count !== null): ?><em class="sv-dd-cnt tnum"><?= $count ?></em><?php endif; ?><span class="sv-dd-check" aria-hidden="true">✓</span></span>
              </button>
            <?php endif; ?>
          <?php endforeach; ?>
        </div>
      </div>

      <?php if ($hasPriceDd): ?>
        <div class="sv-dd" data-sv-dd="price">
          <button
            type="button"
            class="sv-dd-btn <?= $priceIsFiltered ? 'is-filtered' : '' ?>"
            data-sv-dd-trigger
            aria-haspopup="listbox"
            aria-expanded="false"
          >
            <span class="sv-dd-text">
              <small><?= $e($fbPriceLabel) ?></small>
              <b data-sv-dd-value><?= $e((string) ($activePriceItem['label'] ?? 'Tất cả mức giá')) ?></b>
            </span>
            <svg class="sv-dd-chev" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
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
                <a href="<?= $e((string) ($pItem['href'] ?? $fbResetUrl)) ?>" role="option" aria-selected="<?= $isPAct ? 'true' : 'false' ?>" class="sv-dd-opt <?= $isPAct ? 'is-active' : '' ?>">
                  <span class="sv-dd-opt-lbl"><?= $e($pLabel) ?></span>
                  <span class="sv-dd-opt-r"><span class="sv-dd-check" aria-hidden="true">✓</span></span>
                </a>
              <?php else: ?>
                <button type="button" role="option" aria-selected="<?= $isPAct ? 'true' : 'false' ?>" data-price-key="<?= $e($pKey) ?>" data-price-label="<?= $e($pLabel) ?>" class="sv-dd-opt <?= $isPAct ? 'is-active' : '' ?>">
                  <span class="sv-dd-opt-lbl"><?= $e($pLabel) ?></span>
                  <span class="sv-dd-opt-r"><span class="sv-dd-check" aria-hidden="true">✓</span></span>
                </button>
              <?php endif; ?>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endif; ?>
    </div>

    <?php if ($fbSearchEnabled): ?>
      <div class="sv-filter-tools">
        <?php if ($fbMode === 'server'): ?>
          <form method="GET" action="<?= $e($fbSearchAction) ?>" class="sv-fsearch" role="search" toolname="search_syncviet_catalog" tooldescription="Tìm kiếm mẫu giao diện hoặc bài viết chuyên môn trên SyncViet theo từ khóa.">
            <?php if ($catIsFiltered): ?><input type="hidden" name="<?= $e($fbCatParam) ?>" value="<?= $e($fbActive) ?>"><?php endif; ?>
            <?php if ($hasIndustryDd && $industryIsFiltered): ?><input type="hidden" name="<?= $e($fbIndustryParam) ?>" value="<?= $e($fbActiveIndustry) ?>"><?php endif; ?>
            <?php if ($hasPriceDd && $priceIsFiltered): ?><input type="hidden" name="<?= $e($fbPriceParam) ?>" value="<?= $e($fbActivePrice) ?>"><?php endif; ?>
            <svg class="sv-fsearch-ic" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7.5"/><path d="M20 20l-3.6-3.6" stroke-linecap="round"/></svg>
            <input type="search" name="<?= $e($fbSearchParam) ?>" value="<?= $e($fbSearchValue) ?>" placeholder="<?= $e($fbSearchPlaceholder) ?>" aria-label="<?= $e($fbSearchPlaceholder) ?>" class="sv-fsearch-input">
            <?php if ($fbSearchValue !== ''): ?>
              <?php
                $clearQs = http_build_query(array_filter([
                    $fbCatParam => $catIsFiltered ? $fbActive : null,
                    $fbIndustryParam => ($hasIndustryDd && $industryIsFiltered) ? $fbActiveIndustry : null,
                    $fbPriceParam => ($hasPriceDd && $priceIsFiltered) ? $fbActivePrice : null,
                ]));
              ?>
              <a href="<?= $e($clearQs !== '' ? $fbSearchAction.'?'.$clearQs : $fbResetUrl) ?>" class="sv-fsearch-clear" title="Xóa từ khóa" aria-label="Xóa từ khóa">✕</a>
            <?php endif; ?>
            <button type="submit" class="sv-fsearch-btn">Tìm</button>
          </form>
        <?php else: ?>
          <div class="sv-fsearch" role="search">
            <svg class="sv-fsearch-ic" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7.5"/><path d="M20 20l-3.6-3.6" stroke-linecap="round"/></svg>
            <input type="search" data-sv-search-input value="<?= $e($fbSearchValue) ?>" placeholder="<?= $e($fbSearchPlaceholder) ?>" aria-label="<?= $e($fbSearchPlaceholder) ?>" class="sv-fsearch-input">
            <button type="button" data-sv-search-clear class="sv-fsearch-clear hidden" title="Xóa từ khóa" aria-label="Xóa từ khóa">✕</button>
          </div>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </div>

  <!-- Mobile Compact Row + Bottom Sheet Trigger -->
  <div class="sv-mob-filter-row">
    <button type="button" class="sv-mob-filter-btn" data-sv-sheet-open aria-controls="<?= $e($fbId) ?>Sheet">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 6h16M7 12h10M10 18h4"/></svg>
      <span>Bộ lọc</span>
      <span class="sv-mob-filter-cnt <?= $activeFilterCount > 0 ? '' : 'hidden' ?>" data-sv-mob-badge><?= $activeFilterCount ?></span>
    </button>
    <?php if ($fbSearchEnabled): ?>
      <?php if ($fbMode === 'server'): ?>
        <form method="GET" action="<?= $e($fbSearchAction) ?>" class="sv-fsearch" role="search">
          <?php if ($catIsFiltered): ?><input type="hidden" name="<?= $e($fbCatParam) ?>" value="<?= $e($fbActive) ?>"><?php endif; ?>
          <?php if ($hasIndustryDd && $industryIsFiltered): ?><input type="hidden" name="<?= $e($fbIndustryParam) ?>" value="<?= $e($fbActiveIndustry) ?>"><?php endif; ?>
          <?php if ($hasPriceDd && $priceIsFiltered): ?><input type="hidden" name="<?= $e($fbPriceParam) ?>" value="<?= $e($fbActivePrice) ?>"><?php endif; ?>
          <svg class="sv-fsearch-ic" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7.5"/><path d="M20 20l-3.6-3.6" stroke-linecap="round"/></svg>
          <input type="search" name="<?= $e($fbSearchParam) ?>" value="<?= $e($fbSearchValue) ?>" placeholder="Tìm mẫu..." aria-label="Tìm mẫu" class="sv-fsearch-input">
          <button type="submit" class="sv-fsearch-btn">Tìm</button>
        </form>
      <?php else: ?>
        <div class="sv-fsearch" role="search">
          <svg class="sv-fsearch-ic" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7.5"/><path d="M20 20l-3.6-3.6" stroke-linecap="round"/></svg>
          <input type="search" data-sv-mob-search value="<?= $e($fbSearchValue) ?>" placeholder="Tìm mẫu..." aria-label="Tìm mẫu" class="sv-fsearch-input">
        </div>
      <?php endif; ?>
    <?php endif; ?>
  </div>

  <!-- Mobile Bottom Sheet Drawer -->
  <div class="sv-sheet-backdrop" data-sv-sheet-backdrop aria-hidden="true"></div>
  <div id="<?= $e($fbId) ?>Sheet" class="sv-sheet" data-sv-sheet role="dialog" aria-modal="true" aria-label="Bộ lọc giao diện">
    <div class="sv-sheet-head">
      <b>Bộ lọc giao diện</b>
      <button type="button" class="sv-sheet-close" data-sv-sheet-close aria-label="Đóng bộ lọc">✕</button>
    </div>

    <?php if ($fbMode === 'server'): ?>
      <form method="GET" action="<?= $e($fbSearchAction) ?>" class="sv-sheet-body">
        <?php if ($fbSearchValue !== ''): ?><input type="hidden" name="<?= $e($fbSearchParam) ?>" value="<?= $e($fbSearchValue) ?>"><?php endif; ?>
        <?php if ($hasIndustryDd): ?>
          <div class="sv-sheet-group">
            <label for="<?= $e($fbId) ?>MobInd"><?= $e($fbIndustryLabel) ?></label>
            <select id="<?= $e($fbId) ?>MobInd" name="<?= $e($fbIndustryParam) ?>" class="input">
              <?php foreach ($fbIndustryItems as $iItem): ?>
                <option value="<?= $e((string) ($iItem['key'] ?? 'all')) ?>" <?= (string) ($iItem['key'] ?? '') === $fbActiveIndustry ? 'selected' : '' ?>>
                  <?= $e((string) ($iItem['label'] ?? '')) ?><?= isset($iItem['count']) && $iItem['count'] !== null ? ' ('.(int) $iItem['count'].')' : '' ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        <?php endif; ?>

        <div class="sv-sheet-group">
          <label for="<?= $e($fbId) ?>MobCat"><?= $e($fbCatLabel) ?></label>
          <select id="<?= $e($fbId) ?>MobCat" name="<?= $e($fbCatParam) ?>" class="input">
            <?php foreach ($fbItems as $item): ?>
              <option value="<?= $e((string) ($item['key'] ?? 'all')) ?>" <?= (string) ($item['key'] ?? '') === $fbActive ? 'selected' : '' ?>>
                <?= $e((string) ($item['label'] ?? '')) ?><?= isset($item['count']) && $item['count'] !== null ? ' ('.(int) $item['count'].')' : '' ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <?php if ($hasPriceDd): ?>
          <div class="sv-sheet-group">
            <label for="<?= $e($fbId) ?>MobPrice"><?= $e($fbPriceLabel) ?></label>
            <select id="<?= $e($fbId) ?>MobPrice" name="<?= $e($fbPriceParam) ?>" class="input">
              <?php foreach ($fbPriceItems as $pItem): ?>
                <option value="<?= $e((string) ($pItem['key'] ?? 'all')) ?>" <?= (string) ($pItem['key'] ?? '') === $fbActivePrice ? 'selected' : '' ?>>
                  <?= $e((string) ($pItem['label'] ?? '')) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        <?php endif; ?>

        <div class="sv-sheet-foot" style="padding:12px 0 0;border-top:0;background:transparent">
          <a href="<?= $e($fbResetUrl) ?>" class="btn btn-ghost">Đặt lại</a>
          <button type="submit" class="btn btn-primary">Áp dụng bộ lọc</button>
        </div>
      </form>
    <?php else: ?>
      <div class="sv-sheet-body">
        <?php if ($hasIndustryDd): ?>
          <div class="sv-sheet-group">
            <label><?= $e($fbIndustryLabel) ?></label>
            <div class="sv-sheet-opts">
              <?php foreach ($fbIndustryItems as $iItem): ?>
                <?php $iKey = (string) ($iItem['key'] ?? ''); ?>
                <button type="button" data-sheet-industry="<?= $e($iKey) ?>" class="sv-sheet-opt <?= $iKey === $fbActiveIndustry ? 'is-active' : '' ?>"><?= $e((string) ($iItem['label'] ?? '')) ?></button>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endif; ?>

        <div class="sv-sheet-group">
          <label><?= $e($fbCatLabel) ?></label>
          <div class="sv-sheet-opts">
            <?php foreach ($fbItems as $item): ?>
              <?php $key = (string) ($item['key'] ?? ''); ?>
              <button type="button" data-sheet-cat="<?= $e($key) ?>" class="sv-sheet-opt <?= $key === $fbActive ? 'is-active' : '' ?>"><?= $e((string) ($item['label'] ?? '')) ?></button>
            <?php endforeach; ?>
          </div>
        </div>

        <?php if ($hasPriceDd): ?>
          <div class="sv-sheet-group">
            <label><?= $e($fbPriceLabel) ?></label>
            <div class="sv-sheet-opts">
              <?php foreach ($fbPriceItems as $pItem): ?>
                <?php $pKey = (string) ($pItem['key'] ?? ''); ?>
                <button type="button" data-sheet-price="<?= $e($pKey) ?>" class="sv-sheet-opt <?= $pKey === $fbActivePrice ? 'is-active' : '' ?>"><?= $e((string) ($pItem['label'] ?? '')) ?></button>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endif; ?>
      </div>
      <div class="sv-sheet-foot">
        <button type="button" class="btn btn-ghost" data-sv-sheet-reset>Đặt lại</button>
        <button type="button" class="btn btn-primary" data-sv-sheet-close>Xem kết quả</button>
      </div>
    <?php endif; ?>
  </div>
</div>
