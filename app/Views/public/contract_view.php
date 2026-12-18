<?php
/** @var array<string, mixed> $contract */
/** @var array<string, string> $settings */
/** @var array{type: string, message: string}|null $flash */
/** @var string $csrf */

use SyncViet\Contracts;
use SyncViet\Helpers;

$e = static fn (?string $s): string => Helpers::e($s);
$siteName = $settings['site_name'] ?? 'SyncViet';
$zalo = preg_replace('/[^\d]/', '', $settings['zalo'] ?? '') ?? '';
$zaloObf = Helpers::obfuscateContact($zalo);

$code = (string) ($contract['contract_code'] ?? '');
$token = (string) ($contract['access_token'] ?? '');
$status = (string) ($contract['status'] ?? 'sent');
$items = Contracts::decodeItems((string) ($contract['items_json'] ?? '[]'));
$clauses = Contracts::decodeClauses((string) ($contract['clauses_json'] ?? '[]'));
$groups = Contracts::itemGroups();
$tags = Contracts::itemTags();
$itemStatuses = Contracts::itemStatuses();
$prog = Contracts::progressStats($items);

$subtotal = (int) ($contract['subtotal_amount'] ?? 0);
$discount = (int) ($contract['discount_amount'] ?? 0);
$total = (int) ($contract['total_amount'] ?? 0);
$depPct = (int) ($contract['deposit_percent'] ?? 50);
$depAmt = (int) ($contract['deposit_amount'] ?? 0);
$finalAmt = max(0, $total - $depAmt);
$depPaid = ! empty($contract['deposit_paid']);
$finalPaid = ! empty($contract['final_paid']);
$renewalPrice = (int) ($contract['renewal_price'] ?? 0);
$renewalNote = trim((string) ($contract['renewal_note'] ?? ''));

$isSigned = ! empty($contract['client_signed_at']);
$canSign = ! $isSigned && $status !== 'cancelled';

$bankBin = trim((string) ($contract['bank_bin'] ?? ''));
$bankName = trim((string) ($contract['bank_name'] ?? ''));
$bankAcc = trim((string) ($contract['bank_account'] ?? ''));
$bankHolder = trim((string) ($contract['bank_holder'] ?? ''));
$cleanCodeMemo = preg_replace('/[^A-Za-z0-9]/', '', $code) ?? 'SYNCVIET';
$memoCoc = $cleanCodeMemo.' COC';
$memoFinal = $cleanCodeMemo.' TATTOAN';
$qrDeposit = Contracts::vietQrUrl($bankBin, $bankAcc, $bankHolder, $depAmt, $memoCoc);
$qrFinal = Contracts::vietQrUrl($bankBin, $bankAcc, $bankHolder, $finalAmt, $memoFinal);
$hasQr = ($qrDeposit !== '' || $qrFinal !== '') && $total > 0;
$defaultQrTab = ($depPaid && ! $finalPaid && $finalAmt > 0) ? 'final' : 'deposit';

// Group items cleanly while preserving order
$groupedItems = [];
foreach (array_keys($groups) as $gKey) {
    $groupedItems[$gKey] = [];
}
foreach ($items as $it) {
    $g = (string) ($it['group'] ?? 'core');
    if (! isset($groupedItems[$g])) {
        $g = 'core';
    }
    $groupedItems[$g][] = $it;
}

$fmtDate = static function (?string $d): string {
    $d = trim((string) ($d ?? ''));
    if ($d === '') {
        return '—';
    }
    $ts = strtotime($d);

    return $ts ? date('d/m/Y', $ts) : $d;
};
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
  <meta name="robots" content="noindex, nofollow">
  <title><?= $e($code) ?> — <?= $e((string) $contract['project_name']) ?> | <?= $e($siteName) ?></title>
  <link rel="icon" href="/favicon.ico?v=7" sizes="48x48">
  <link rel="icon" type="image/svg+xml" href="/favicon.svg?v=7">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&amp;family=JetBrains+Mono:wght@500;600;700&amp;family=Plus+Jakarta+Sans:wght@600;700;800&amp;display=swap" rel="stylesheet">
  <style>
    :root {
      --bg: #F3F5F4;
      --paper: #FFFFFF;
      --ink: #0F172A;
      --ink2: #334155;
      --muted: #64748B;
      --line: #E2E8F0;
      --line-soft: #F1F5F9;
      --accent: #0D7A57;
      --accent-dark: #065F46;
      --accent-soft: #ECFDF5;
      --accent-line: #A7F3D0;
      --warn-bg: #FFFBEB;
      --warn-fg: #92400E;
      --warn-line: #FDE68A;
      --sans: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
      --display: 'Plus Jakarta Sans', 'Inter', sans-serif;
      --mono: 'JetBrains Mono', ui-monospace, monospace;
    }
    *, *::before, *::after { box-sizing: border-box; }
    html { scroll-behavior: smooth; }
    body {
      margin: 0;
      background: var(--bg);
      color: var(--ink);
      font: 400 14.5px/1.65 var(--sans);
      -webkit-font-smoothing: antialiased;
    }
    a { color: inherit; text-decoration: none; }
    button { font: inherit; cursor: pointer; }

    /* Sticky Top Toolbar (hidden on print) */
    .topbar {
      position: sticky;
      top: 0;
      z-index: 40;
      background: rgba(255, 255, 255, 0.94);
      backdrop-filter: blur(12px);
      border-bottom: 1px solid var(--line);
    }
    .topbar-in {
      max-width: 980px;
      margin: 0 auto;
      padding: 12px 18px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
      flex-wrap: wrap;
    }
    .brand {
      display: flex;
      align-items: center;
      gap: 10px;
      min-width: 0;
    }
    .brand img { width: 32px; height: 32px; border-radius: 8px; flex: none; }
    .brand-meta { min-width: 0; }
    .brand-meta b { display: block; font: 800 14px/1.2 var(--display); color: var(--ink); }
    .brand-meta span { display: block; font: 600 11.5px/1.2 var(--mono); color: var(--muted); }
    .top-acts { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
    .btn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 6px;
      height: 38px;
      padding: 0 14px;
      border-radius: 10px;
      font: 700 12.5px/1 var(--sans);
      border: 1px solid var(--line);
      background: #fff;
      color: var(--ink);
      transition: all .18s;
      white-space: nowrap;
    }
    .btn:hover { background: #F8FAFC; border-color: #CBD5E1; }
    .btn-primary { background: var(--accent); border-color: var(--accent); color: #fff; }
    .btn-primary:hover { background: var(--accent-dark); border-color: var(--accent-dark); }
    .btn-dark { background: var(--ink); border-color: var(--ink); color: #fff; }
    .btn-dark:hover { background: #1E293B; }

    /* Flash Alert */
    .flash {
      max-width: 944px;
      margin: 16px auto 0;
      padding: 13px 16px;
      border-radius: 12px;
      font-size: 13.5px;
      font-weight: 600;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
    }
    .flash.is-ok { background: var(--accent-soft); border: 1px solid var(--accent-line); color: var(--accent-dark); }
    .flash.is-err { background: #FFF1F2; border: 1px solid #FECDD3; color: #BE123C; }

    /* Main Paper Sheet */
    .sheet-wrap {
      max-width: 980px;
      margin: 22px auto 48px;
      padding: 0 16px;
    }
    .sheet {
      background: var(--paper);
      border: 1px solid var(--line);
      border-radius: 20px;
      box-shadow: 0 20px 50px -30px rgba(15, 23, 42, 0.22);
      overflow: hidden;
    }

    /* Header Banner inside Document */
    .doc-head {
      padding: 32px 36px 26px;
      border-bottom: 1px solid var(--line);
      background: linear-gradient(180deg, #FBFDFC 0%, #FFFFFF 100%);
    }
    .doc-motto {
      text-align: center;
      margin-bottom: 18px;
      padding-bottom: 14px;
      border-bottom: 1px dashed var(--line);
    }
    .doc-motto b { display: block; font: 700 12px/1.4 var(--sans); letter-spacing: .06em; color: var(--ink); }
    .doc-motto span { display: block; font-size: 12px; font-weight: 600; color: var(--muted); }
    .doc-title-row {
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      gap: 18px;
      flex-wrap: wrap;
    }
    .doc-title-box { max-width: 640px; }
    .doc-kicker {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      font: 700 11px/1 var(--mono);
      text-transform: uppercase;
      letter-spacing: .05em;
      color: var(--accent);
      background: var(--accent-soft);
      border: 1px solid var(--accent-line);
      padding: 5px 10px;
      border-radius: 999px;
      margin-bottom: 10px;
    }
    .doc-head h1 {
      margin: 0;
      font: 800 clamp(20px, 2.8vw, 27px)/1.25 var(--display);
      letter-spacing: -0.02em;
      color: var(--ink);
    }
    .doc-project {
      margin: 8px 0 0;
      font: 700 15.5px/1.4 var(--sans);
      color: var(--accent-dark);
    }
    .doc-meta-box {
      min-width: 220px;
      padding: 12px 14px;
      border-radius: 12px;
      background: #F8FAFC;
      border: 1px solid var(--line);
      font-size: 12.5px;
      display: grid;
      gap: 5px;
    }
    .doc-meta-row { display: flex; justify-content: space-between; gap: 10px; }
    .doc-meta-row span { color: var(--muted); }
    .doc-meta-row b { color: var(--ink); font-family: var(--mono); font-size: 12px; }

    /* Status Pill */
    .pill {
      display: inline-flex;
      align-items: center;
      gap: 5px;
      padding: 4px 10px;
      border-radius: 999px;
      font-size: 11.5px;
      font-weight: 700;
      line-height: 1.2;
      white-space: nowrap;
    }
    .pill-green { background: var(--accent-soft); color: var(--accent-dark); border: 1px solid var(--accent-line); }
    .pill-blue { background: #EFF6FF; color: #1D4ED8; border: 1px solid #BFDBFE; }
    .pill-amber { background: var(--warn-bg); color: var(--warn-fg); border: 1px solid var(--warn-line); }
    .pill-slate { background: #F1F5F9; color: #475569; border: 1px solid #E2E8F0; }
    .pill-rose { background: #FFF1F2; color: #BE123C; border: 1px solid #FECDD3; }

    /* Live Progress Strip */
    .progress-box {
      margin-top: 20px;
      padding: 14px 16px;
      border-radius: 14px;
      background: #F8FAFC;
      border: 1px solid var(--line);
      display: grid;
      gap: 8px;
    }
    .progress-top {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 10px;
      flex-wrap: wrap;
      font-size: 12.5px;
    }
    .progress-track {
      height: 8px;
      border-radius: 999px;
      background: #E2E8F0;
      overflow: hidden;
    }
    .progress-fill {
      height: 100%;
      border-radius: 999px;
      background: linear-gradient(90deg, #0D7A57, #10B981);
      transition: width .4s ease;
    }

    /* Section Spacing */
    .doc-sec {
      padding: 26px 36px;
      border-bottom: 1px solid var(--line);
    }
    .doc-sec:last-child { border-bottom: 0; }
    .sec-title {
      margin: 0 0 16px;
      font: 800 16px/1.3 var(--display);
      letter-spacing: -0.015em;
      color: var(--ink);
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 10px;
      flex-wrap: wrap;
    }

    /* Parties Grid */
    .parties {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 16px;
    }
    .party {
      padding: 16px 18px;
      border-radius: 14px;
      border: 1px solid var(--line);
      background: #FAFBFB;
    }
    .party h3 {
      margin: 0 0 10px;
      font: 800 12px/1.2 var(--sans);
      text-transform: uppercase;
      letter-spacing: .05em;
      color: var(--accent);
    }
    .party dl { margin: 0; display: grid; gap: 6px; font-size: 13px; }
    .party dl > div { display: grid; grid-template-columns: 105px minmax(0, 1fr); gap: 8px; }
    .party dt { color: var(--muted); }
    .party dd { margin: 0; font-weight: 600; color: var(--ink); word-break: break-word; }

    /* Itemized Table */
    .tbl-wrap { width: 100%; overflow-x: auto; }
    table.ct-tbl {
      width: 100%;
      border-collapse: collapse;
      font-size: 13.5px;
    }
    table.ct-tbl th {
      text-align: left;
      padding: 10px 12px;
      background: #F8FAFC;
      border-top: 1px solid var(--line);
      border-bottom: 1px solid var(--line);
      font: 700 11px/1.2 var(--sans);
      text-transform: uppercase;
      letter-spacing: .04em;
      color: var(--muted);
      white-space: nowrap;
    }
    table.ct-tbl th.num, table.ct-tbl td.num { text-align: right; }
    table.ct-tbl th.ctr, table.ct-tbl td.ctr { text-align: center; }
    table.ct-tbl tr.grp-row td {
      background: #F1F5F9;
      padding: 8px 12px;
      font: 800 12px/1.3 var(--display);
      color: var(--ink);
      border-bottom: 1px solid var(--line);
    }
    table.ct-tbl tbody tr.item-row td {
      padding: 12px;
      border-bottom: 1px solid var(--line-soft);
      vertical-align: top;
    }
    .item-name { font-weight: 700; color: var(--ink); display: block; }
    .item-desc { display: block; margin-top: 3px; font-size: 12.5px; color: var(--muted); line-height: 1.5; }
    .item-price { font: 700 13.5px/1.2 var(--mono); color: var(--ink); white-space: nowrap; }
    .item-free { font: 700 12.5px/1.2 var(--sans); color: var(--accent); white-space: nowrap; }

    /* Totals & Payment Milestones */
    .totals-grid {
      margin-top: 20px;
      display: grid;
      grid-template-columns: minmax(0, 1.1fr) minmax(0, 1fr);
      gap: 18px;
      align-items: start;
    }
    .summary-box {
      padding: 18px 20px;
      border-radius: 16px;
      background: #0F172A;
      color: #F8FAFC;
    }
    .sum-row {
      display: flex;
      align-items: baseline;
      justify-content: space-between;
      gap: 12px;
      padding: 6px 0;
      font-size: 13.5px;
      color: #CBD5E1;
    }
    .sum-row.is-total {
      margin-top: 8px;
      padding-top: 12px;
      border-top: 1px solid rgba(255, 255, 255, 0.14);
      color: #fff;
    }
    .sum-row.is-total b { font: 800 22px/1.1 var(--mono); color: #6EE7B7; }
    .sum-words {
      margin-top: 6px;
      font-size: 12px;
      font-style: italic;
      color: #94A3B8;
    }
    .milestones {
      margin-top: 14px;
      padding-top: 12px;
      border-top: 1px dashed rgba(255, 255, 255, 0.16);
      display: grid;
      gap: 8px;
    }
    .ms-item {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 10px;
      padding: 9px 12px;
      border-radius: 10px;
      background: rgba(255, 255, 255, 0.06);
      font-size: 12.5px;
    }
    .ms-item b { font-family: var(--mono); font-size: 13.5px; color: #fff; }
    .ms-paid { color: #6EE7B7; font-weight: 700; font-size: 11.5px; }
    .ms-wait { color: #FDE68A; font-weight: 700; font-size: 11.5px; }

    .renewal-card {
      padding: 16px 18px;
      border-radius: 14px;
      background: var(--warn-bg);
      border: 1px solid var(--warn-line);
      color: var(--warn-fg);
      font-size: 13px;
    }
    .renewal-card b { display: block; font: 800 13.5px/1.3 var(--display); color: #78350F; margin-bottom: 4px; }
    .renewal-price { font: 800 16px/1.3 var(--mono); color: #78350F; }

    /* VietQR Box */
    .qr-card {
      padding: 18px;
      border-radius: 16px;
      border: 1px solid var(--line);
      background: #FAFBFB;
    }
    .qr-tabs {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 6px;
      margin-bottom: 14px;
    }
    .qr-tab {
      padding: 8px 10px;
      border-radius: 9px;
      border: 1px solid var(--line);
      background: #fff;
      font-size: 12px;
      font-weight: 700;
      color: var(--ink2);
    }
    .qr-tab.is-active { background: var(--ink); border-color: var(--ink); color: #fff; }
    .qr-body { display: flex; align-items: center; gap: 16px; flex-wrap: wrap; }
    .qr-img {
      width: 158px;
      height: auto;
      border-radius: 12px;
      border: 1px solid var(--line);
      background: #fff;
      padding: 6px;
      flex: none;
    }
    .qr-info { flex: 1; min-width: 180px; font-size: 12.5px; display: grid; gap: 6px; }
    .qr-info div { display: flex; align-items: center; justify-content: space-between; gap: 8px; padding-bottom: 5px; border-bottom: 1px dashed var(--line); }
    .qr-info span { color: var(--muted); }
    .qr-info b { color: var(--ink); font-family: var(--mono); font-size: 12.5px; }
    .copy-mini {
      padding: 2px 7px;
      border-radius: 6px;
      border: 1px solid var(--line);
      background: #fff;
      font-size: 11px;
      font-weight: 700;
      color: var(--accent);
    }

    /* Clauses */
    .clauses { display: grid; gap: 14px; }
    .clause {
      padding: 15px 18px;
      border-radius: 12px;
      border: 1px solid var(--line-soft);
      background: #FCFCFD;
    }
    .clause h3 { margin: 0 0 6px; font: 800 14.5px/1.35 var(--display); color: var(--ink); }
    .clause p { margin: 0; font-size: 13.5px; line-height: 1.7; color: var(--ink2); }

    /* Signature Section */
    .sig-grid {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 18px;
    }
    .sig-box {
      padding: 20px;
      border-radius: 16px;
      border: 1px solid var(--line);
      background: #FAFBFB;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
    }
    .sig-box h3 {
      margin: 0 0 4px;
      font: 800 13px/1.2 var(--sans);
      text-transform: uppercase;
      letter-spacing: .04em;
      color: var(--ink);
    }
    .sig-sub { margin: 0 0 14px; font-size: 12px; color: var(--muted); }
    .stamp {
      display: inline-flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      padding: 12px 18px;
      border: 2px solid var(--accent);
      border-radius: 12px;
      color: var(--accent-dark);
      background: var(--accent-soft);
      margin: 12px auto;
      text-align: center;
    }
    .stamp b { font: 800 13px/1.2 var(--display); letter-spacing: .06em; }
    .stamp small { font: 600 11px/1.3 var(--mono); margin-top: 3px; }
    .sig-canvas-wrap {
      border: 1.5px dashed #94A3B8;
      border-radius: 12px;
      background: #FFFFFF;
      overflow: hidden;
      position: relative;
      touch-action: none;
    }
    .sig-canvas-wrap canvas { display: block; width: 100%; height: 155px; touch-action: none; cursor: crosshair; }
    .sig-placeholder {
      position: absolute;
      inset: 0;
      display: flex;
      align-items: center;
      justify-content: center;
      pointer-events: none;
      font-size: 12.5px;
      color: #94A3B8;
    }
    .sig-field { width: 100%; padding: 9px 12px; border-radius: 10px; border: 1px solid #CBD5E1; background: #fff; font: 500 13.5px/1.3 var(--sans); color: var(--ink); }
    .sig-img-preview {
      max-height: 110px;
      max-width: 100%;
      object-fit: contain;
      display: block;
      margin: 8px auto;
      background: #fff;
      border: 1px solid var(--line);
      border-radius: 10px;
      padding: 6px;
    }
    .doc-foot {
      padding: 16px 36px;
      background: #F8FAFC;
      border-top: 1px solid var(--line);
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 10px;
      flex-wrap: wrap;
      font-size: 12px;
      color: var(--muted);
    }

    @media (max-width: 760px) {
      .doc-head, .doc-sec, .doc-foot { padding: 20px 16px; }
      .parties, .totals-grid, .sig-grid { grid-template-columns: minmax(0, 1fr); }
      .doc-meta-box { width: 100%; }
      .qr-body { justify-content: center; }
      table.ct-tbl thead { display: none; }
      table.ct-tbl, table.ct-tbl tbody, table.ct-tbl tr.item-row, table.ct-tbl tr.item-row td { display: block; width: 100%; }
      table.ct-tbl tr.item-row { padding: 12px 0; border-bottom: 1px solid var(--line); }
      table.ct-tbl tbody tr.item-row td { border: 0; padding: 3px 0; text-align: left !important; }
      table.ct-tbl tbody tr.item-row td[data-lbl]::before {
        content: attr(data-lbl) ': ';
        font-size: 11.5px;
        font-weight: 700;
        color: var(--muted);
      }
      .sig-field { font-size: 16px; }
    }

    /* Clean Print-to-PDF A4 Stylesheet */
    @media print {
      @page { size: A4; margin: 12mm; }
      body { background: #fff !important; font-size: 11.5pt; }
      .topbar, .no-print, .flash { display: none !important; }
      .sheet-wrap { margin: 0; padding: 0; max-width: none; }
      .sheet { border: 0; border-radius: 0; box-shadow: none; }
      .doc-head, .doc-sec, .doc-foot { padding: 14px 0; }
      .party, .clause, .sig-box, .summary-box, .renewal-card, .qr-card { break-inside: avoid; }
      .summary-box { background: #F8FAFC !important; color: #0F172A !important; border: 1.5px solid #0F172A; }
      .sum-row, .sum-words, .ms-item { color: #0F172A !important; }
      .sum-row.is-total b, .ms-item b { color: #065F46 !important; }
      .ms-item { background: #fff !important; border: 1px solid #CBD5E1; }
      .progress-box { display: none !important; }
      table.ct-tbl thead { display: table-header-group; }
      table.ct-tbl, table.ct-tbl tbody { display: table-row-group; }
      table.ct-tbl tr.item-row { display: table-row; }
      table.ct-tbl tr.item-row td { display: table-cell; border-bottom: 1px solid #E2E8F0; padding: 7px 8px; }
      table.ct-tbl tr.item-row td[data-lbl]::before { content: none !important; }
    }
  </style>
</head>
<body>
  <!-- Sticky Top Toolbar -->
  <header class="topbar no-print">
    <div class="topbar-in">
      <div class="brand">
        <img src="/favicon.svg?v=7" alt="<?= $e($siteName) ?>">
        <div class="brand-meta">
          <b><?= $e($siteName) ?> · Hợp đồng điện tử</b>
          <span><?= $e($code) ?></span>
        </div>
      </div>
      <div class="top-acts">
        <?php if ($isSigned): ?>
          <span class="pill pill-green">✓ Đã ký xác nhận</span>
        <?php elseif ($status === 'cancelled'): ?>
          <span class="pill pill-rose">Đã hủy</span>
        <?php else: ?>
          <a href="#ky-xac-nhan" class="btn btn-primary">Ký xác nhận ↓</a>
        <?php endif; ?>
        <button type="button" onclick="window.print()" class="btn btn-dark">In / Lưu PDF</button>
        <?php if ($zaloObf !== ''): ?>
          <button type="button" data-sv-zalo="<?= $e($zaloObf) ?>" class="btn"><?= Helpers::brandIcon('zalo', 16) ?><span>Nhắn Zalo</span></button>
        <?php endif; ?>
      </div>
    </div>
  </header>

  <?php if ($flash !== null): ?>
    <div class="flash <?= $flash['type'] === 'success' ? 'is-ok' : 'is-err' ?> no-print" role="status">
      <span><?= $e($flash['message']) ?></span>
      <button type="button" onclick="this.parentElement.remove()" style="background:none;border:0;font-weight:800;color:inherit">✕</button>
    </div>
  <?php endif; ?>

  <div class="sheet-wrap">
    <article class="sheet">
      <!-- Document Header -->
      <div class="doc-head">
        <div class="doc-motto">
          <b>CỘNG HÒA XÃ HỘI CHỦ NGHĨA VIỆT NAM</b>
          <span>Độc lập – Tự do – Hạnh phúc</span>
        </div>

        <div class="doc-title-row">
          <div class="doc-title-box">
            <span class="doc-kicker">Số: <?= $e($code) ?> · <?= $e(Contracts::statusLabel($status)) ?></span>
            <h1><?= $e((string) $contract['title']) ?></h1>
            <p class="doc-project">Dự án: <?= $e((string) $contract['project_name']) ?></p>
          </div>
          <div class="doc-meta-box">
            <div class="doc-meta-row"><span>Ngày lập:</span><b><?= $e($fmtDate((string) ($contract['contract_date'] ?? ''))) ?></b></div>
            <?php if (! empty($contract['valid_until'])): ?>
              <div class="doc-meta-row"><span>Hiệu lực báo giá:</span><b><?= $e($fmtDate((string) $contract['valid_until'])) ?></b></div>
            <?php endif; ?>
            <?php if (! empty($contract['delivery_estimate'])): ?>
              <div class="doc-meta-row"><span>Dự kiến bàn giao:</span><b style="font-family:var(--sans)"><?= $e((string) $contract['delivery_estimate']) ?></b></div>
            <?php endif; ?>
          </div>
        </div>

        <!-- Live Project Progress Tracker -->
        <div class="progress-box">
          <div class="progress-top">
            <span><strong>Tiến độ triển khai hạng mục:</strong> <?= $prog['done'] ?> / <?= $prog['total'] ?> mục hoàn thành<?= $prog['in_progress'] > 0 ? ' ('.$prog['in_progress'].' mục đang thực hiện)' : '' ?></span>
            <strong style="color:var(--accent);font-family:var(--mono)"><?= $prog['percent'] ?>%</strong>
          </div>
          <div class="progress-track"><div class="progress-fill" style="width:<?= $prog['percent'] ?>%"></div></div>
        </div>
      </div>

      <!-- Parties A & B -->
      <section class="doc-sec">
        <div class="parties">
          <div class="party">
            <h3>Bên A — Khách hàng</h3>
            <dl>
              <div><dt>Khách hàng:</dt><dd><?= $e((string) $contract['client_name']) ?></dd></div>
              <?php if (! empty($contract['client_company'])): ?>
                <div><dt>Đơn vị:</dt><dd><?= $e((string) $contract['client_company']) ?></dd></div>
              <?php endif; ?>
              <?php if (! empty($contract['client_phone'])): ?>
                <div><dt>Điện thoại:</dt><dd><?= $e((string) $contract['client_phone']) ?></dd></div>
              <?php endif; ?>
              <?php if (! empty($contract['client_email'])): ?>
                <div><dt>Thư điện tử:</dt><dd><?= $e((string) $contract['client_email']) ?></dd></div>
              <?php endif; ?>
              <?php if (! empty($contract['client_id_number'])): ?>
                <div><dt>CCCD / MST:</dt><dd><?= $e((string) $contract['client_id_number']) ?></dd></div>
              <?php endif; ?>
              <?php if (! empty($contract['client_address'])): ?>
                <div><dt>Địa chỉ:</dt><dd><?= $e((string) $contract['client_address']) ?></dd></div>
              <?php endif; ?>
            </dl>
          </div>

          <div class="party">
            <h3>Bên B — Đơn vị thực hiện</h3>
            <dl>
              <div><dt>Đơn vị:</dt><dd><?= $e((string) $contract['provider_name']) ?></dd></div>
              <?php if (! empty($contract['provider_rep'])): ?>
                <div><dt>Đại diện:</dt><dd><?= $e((string) $contract['provider_rep']) ?></dd></div>
              <?php endif; ?>
              <?php if (! empty($contract['provider_phone'])): ?>
                <div><dt>Điện thoại:</dt><dd><?= $e((string) $contract['provider_phone']) ?></dd></div>
              <?php endif; ?>
              <?php if (! empty($contract['provider_email'])): ?>
                <div><dt>Thư điện tử:</dt><dd><?= $e((string) $contract['provider_email']) ?></dd></div>
              <?php endif; ?>
              <?php if (! empty($contract['provider_id_number'])): ?>
                <div><dt>CCCD / MST:</dt><dd><?= $e((string) $contract['provider_id_number']) ?></dd></div>
              <?php endif; ?>
              <?php if (! empty($contract['provider_address'])): ?>
                <div><dt>Địa chỉ:</dt><dd><?= $e((string) $contract['provider_address']) ?></dd></div>
              <?php endif; ?>
            </dl>
          </div>
        </div>
      </section>

      <!-- Appendix 01: Itemized Pricing & Progress Table -->
      <section class="doc-sec">
        <div class="sec-title">
          <span>PHỤ LỤC 01 — BẢNG KÊ HẠNG MỤC, ĐƠN GIÁ &amp; THEO DÕI TIẾN ĐỘ</span>
          <span class="pill pill-slate"><?= count($items) ?> hạng mục</span>
        </div>

        <div class="tbl-wrap">
          <table class="ct-tbl">
            <thead>
              <tr>
                <th style="width:44px">STT</th>
                <th>Hạng mục &amp; Chi tiết thực hiện</th>
                <th style="width:115px">Phân loại</th>
                <th class="ctr" style="width:85px">Thời hạn</th>
                <th class="ctr" style="width:46px">SL</th>
                <th class="num" style="width:130px">Thành tiền</th>
                <th class="ctr" style="width:108px">Tiến độ</th>
              </tr>
            </thead>
            <tbody>
              <?php $seq = 1; ?>
              <?php foreach ($groupedItems as $gKey => $gRows): ?>
                <?php if ($gRows === []) continue; ?>
                <tr class="grp-row">
                  <td colspan="7"><?= $e($groups[$gKey] ?? $gKey) ?></td>
                </tr>
                <?php foreach ($gRows as $row): ?>
                  <?php
                    $tagKey = (string) ($row['tag'] ?? 'in_package');
                    $stKey = (string) ($row['status'] ?? 'pending');
                    $qty = max(1, (int) ($row['qty'] ?? 1));
                    $unitPrice = max(0, (int) ($row['unit_price'] ?? 0));
                    $lineTotal = $tagKey === 'free' ? 0 : ($qty * $unitPrice);

                    $tagPill = match ($tagKey) {
                        'free' => 'pill-green',
                        'paid' => 'pill-blue',
                        'extra' => 'pill-amber',
                        default => 'pill-slate',
                    };
                    $stPill = match ($stKey) {
                        'done' => 'pill-green',
                        'in_progress' => 'pill-amber',
                        default => 'pill-slate',
                    };
                    $stLabel = $stKey === 'done' ? '✓ Đã xong' : ($itemStatuses[$stKey] ?? 'Chờ làm');
                  ?>
                  <tr class="item-row">
                    <td data-lbl="STT" style="font-family:var(--mono);color:var(--muted)"><?= sprintf('%02d', $seq++) ?></td>
                    <td>
                      <span class="item-name"><?= $e((string) $row['name']) ?></span>
                      <?php if (! empty($row['description'])): ?>
                        <span class="item-desc"><?= $e((string) $row['description']) ?></span>
                      <?php endif; ?>
                    </td>
                    <td data-lbl="Phân loại"><span class="pill <?= $tagPill ?>"><?= $e($tags[$tagKey] ?? 'Trong gói') ?></span></td>
                    <td data-lbl="Thời hạn" class="ctr" style="font-size:12.5px;color:var(--ink2)"><?= $e((string) ($row['period'] ?: '1 năm')) ?></td>
                    <td data-lbl="Số lượng" class="ctr" style="font-family:var(--mono)"><?= $qty ?></td>
                    <td data-lbl="Thành tiền" class="num">
                      <?php if ($tagKey === 'free'): ?>
                        <span class="item-free">Tặng kèm (0đ)</span>
                      <?php elseif ($lineTotal === 0 && $tagKey === 'in_package'): ?>
                        <span class="item-free">Đã gồm trong gói</span>
                      <?php else: ?>
                        <span class="item-price"><?= $e(Contracts::formatVnd($lineTotal)) ?></span>
                      <?php endif; ?>
                    </td>
                    <td data-lbl="Tiến độ" class="ctr"><span class="pill <?= $stPill ?>"><?= $e($stLabel) ?></span></td>
                  </tr>
                <?php endforeach; ?>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>

        <!-- Totals & VietQR Grid -->
        <div class="totals-grid">
          <div style="display:grid;gap:14px">
            <div class="summary-box">
              <div class="sum-row">
                <span>Tạm tính các hạng mục:</span>
                <strong style="font-family:var(--mono)"><?= $e(Contracts::formatVnd($subtotal)) ?></strong>
              </div>
              <?php if ($discount > 0): ?>
                <div class="sum-row" style="color:#6EE7B7">
                  <span>Ưu đãi<?= ! empty($contract['discount_note']) ? ' ('.$e((string) $contract['discount_note']).')' : '' ?>:</span>
                  <strong style="font-family:var(--mono)">- <?= $e(Contracts::formatVnd($discount)) ?></strong>
                </div>
              <?php endif; ?>
              <div class="sum-row is-total">
                <strong>TỔNG GIÁ TRỊ HỢP ĐỒNG</strong>
                <b><?= $e(Contracts::formatVnd($total)) ?></b>
              </div>
              <div class="sum-words">Bằng chữ: <?= $e(Contracts::amountInWords($total)) ?>.</div>

              <div class="milestones">
                <div class="ms-item">
                  <div>
                    <div>Đợt 1 — Đặt cọc khởi tạo (<?= $depPct ?>%)</div>
                    <span class="<?= $depPaid ? 'ms-paid' : 'ms-wait' ?>"><?= $depPaid ? '✓ Đã thanh toán' : 'Chờ thanh toán' ?></span>
                  </div>
                  <b><?= $e(Contracts::formatVnd($depAmt)) ?></b>
                </div>
                <div class="ms-item">
                  <div>
                    <div>Đợt 2 — Nghiệm thu bàn giao (<?= 100 - $depPct ?>%)</div>
                    <span class="<?= $finalPaid ? 'ms-paid' : 'ms-wait' ?>"><?= $finalPaid ? '✓ Đã tất toán' : 'Thanh toán khi nghiệm thu' ?></span>
                  </div>
                  <b><?= $e(Contracts::formatVnd($finalAmt)) ?></b>
                </div>
              </div>
            </div>

            <?php if ($renewalPrice > 0 || $renewalNote !== ''): ?>
              <div class="renewal-card">
                <b>Chi phí gia hạn từ năm thứ 2 trở đi:</b>
                <?php if ($renewalPrice > 0): ?>
                  <div class="renewal-price"><?= $e(Contracts::formatVnd($renewalPrice)) ?> / năm</div>
                <?php endif; ?>
                <?php if ($renewalNote !== ''): ?>
                  <div style="margin-top:4px"><?= $e($renewalNote) ?></div>
                <?php endif; ?>
              </div>
            <?php endif; ?>
          </div>

          <!-- VietQR Payment Box -->
          <?php if ($hasQr): ?>
            <div class="qr-card">
              <div style="font:800 13px/1.3 var(--display);color:var(--ink);margin-bottom:10px">Quét mã VietQR chuyển khoản nhanh</div>
              <div class="qr-tabs no-print">
                <button type="button" data-qr-tab="deposit" class="qr-tab <?= $defaultQrTab === 'deposit' ? 'is-active' : '' ?>">Đợt 1: Cọc <?= $e(Contracts::formatVnd($depAmt)) ?></button>
                <button type="button" data-qr-tab="final" class="qr-tab <?= $defaultQrTab === 'final' ? 'is-active' : '' ?>">Đợt 2: <?= $e(Contracts::formatVnd($finalAmt)) ?></button>
              </div>
              <div class="qr-body">
                <img
                  id="vietQrImage"
                  src="<?= $e($defaultQrTab === 'final' ? $qrFinal : $qrDeposit) ?>"
                  data-src-deposit="<?= $e($qrDeposit) ?>"
                  data-src-final="<?= $e($qrFinal) ?>"
                  alt="Mã VietQR thanh toán"
                  class="qr-img"
                >
                <div class="qr-info">
                  <div><span>Ngân hàng:</span><b><?= $e($bankName !== '' ? $bankName : $bankBin) ?></b></div>
                  <div>
                    <span>Số TK:</span>
                    <span style="display:inline-flex;align-items:center;gap:6px">
                      <b><?= $e($bankAcc) ?></b>
                      <button type="button" class="copy-mini no-print" data-copy-text="<?= $e($bankAcc) ?>">Sao chép</button>
                    </span>
                  </div>
                  <?php if ($bankHolder !== ''): ?>
                    <div><span>Chủ TK:</span><b><?= $e($bankHolder) ?></b></div>
                  <?php endif; ?>
                  <div>
                    <span>Số tiền:</span>
                    <b id="qrAmountText" style="color:var(--accent)"><?= $e(Contracts::formatVnd($defaultQrTab === 'final' ? $finalAmt : $depAmt)) ?></b>
                  </div>
                  <div>
                    <span>Nội dung CK:</span>
                    <span style="display:inline-flex;align-items:center;gap:6px">
                      <b id="qrMemoText"><?= $e($defaultQrTab === 'final' ? $memoFinal : $memoCoc) ?></b>
                      <button type="button" id="qrMemoCopyBtn" class="copy-mini no-print" data-copy-text="<?= $e($defaultQrTab === 'final' ? $memoFinal : $memoCoc) ?>">Sao chép</button>
                    </span>
                  </div>
                </div>
              </div>
            </div>
          <?php elseif ($bankAcc !== ''): ?>
            <div class="qr-card">
              <div style="font:800 13px/1.3 var(--display);color:var(--ink);margin-bottom:10px">Thông tin chuyển khoản thanh toán</div>
              <div class="qr-info">
                <?php if ($bankName !== ''): ?><div><span>Ngân hàng:</span><b><?= $e($bankName) ?></b></div><?php endif; ?>
                <div><span>Số tài khoản:</span><b><?= $e($bankAcc) ?></b></div>
                <?php if ($bankHolder !== ''): ?><div><span>Chủ tài khoản:</span><b><?= $e($bankHolder) ?></b></div><?php endif; ?>
                <div><span>Nội dung Đợt 1:</span><b><?= $e($memoCoc) ?></b></div>
              </div>
            </div>
          <?php endif; ?>
        </div>
      </section>

      <!-- Contract Clauses -->
      <section class="doc-sec">
        <div class="sec-title"><span>ĐIỀU KHOẢN THỎA THUẬN DỊCH VỤ</span></div>
        <div class="clauses">
          <?php foreach ($clauses as $cl): ?>
            <div class="clause">
              <h3><?= $e((string) $cl['title']) ?></h3>
              <p><?= nl2br($e((string) $cl['body'])) ?></p>
            </div>
          <?php endforeach; ?>
        </div>
      </section>

      <!-- E-Signatures -->
      <section id="ky-xac-nhan" class="doc-sec">
        <div class="sec-title"><span>XÁC NHẬN &amp; CHỮ KÝ ĐIỆN TỬ HAI BÊN</span></div>

        <div class="sig-grid">
          <!-- Party B -->
          <div class="sig-box" style="text-align:center">
            <div>
              <h3>Đại diện Bên B (Đơn vị thực hiện)</h3>
              <p class="sig-sub"><?= $e((string) $contract['provider_name']) ?></p>
              <div class="stamp">
                <b>✓ ĐÃ XÁC NHẬN ĐIỆN TỬ</b>
                <small><?= $e((string) $contract['provider_name']) ?> · <?= $e($code) ?></small>
              </div>
            </div>
            <div style="margin-top:12px">
              <strong style="font-size:15px"><?= $e((string) ($contract['provider_signed_name'] ?: ($contract['provider_rep'] ?: $contract['provider_name']))) ?></strong>
              <div style="font-size:12px;color:var(--muted);margin-top:2px">Ngày lập: <?= $e($fmtDate((string) ($contract['contract_date'] ?? ''))) ?></div>
            </div>
          </div>

          <!-- Party A -->
          <div class="sig-box">
            <?php if ($isSigned): ?>
              <div style="text-align:center">
                <h3>Đại diện Bên A (Khách hàng)</h3>
                <p class="sig-sub">Đã hoàn tất ký xác nhận trực tuyến</p>
                <?php if (! empty($contract['client_signature_data'])): ?>
                  <img src="<?= $e((string) $contract['client_signature_data']) ?>" alt="Chữ ký Bên A" class="sig-img-preview">
                <?php endif; ?>
                <div style="margin-top:10px"><span class="pill pill-green">✓ Đã ký xác nhận điện tử</span></div>
                <div style="margin-top:10px;font-weight:800;font-size:15px"><?= $e((string) $contract['client_signed_name']) ?></div>
                <div style="font-size:12px;color:var(--muted);margin-top:3px">
                  Thời gian: <?= $e(Helpers::formatDateTime((string) $contract['client_signed_at'])) ?>
                  <?php if (! empty($contract['client_signed_ip'])): ?> · IP: <span style="font-family:var(--mono)"><?= $e((string) $contract['client_signed_ip']) ?></span><?php endif; ?>
                </div>
                <?php if (! empty($contract['client_signed_note'])): ?>
                  <div style="margin-top:8px;padding:8px 10px;border-radius:8px;background:#fff;border:1px solid var(--line);font-size:12px;color:var(--ink2)">
                    Ghi chú: <?= $e((string) $contract['client_signed_note']) ?>
                  </div>
                <?php endif; ?>
              </div>
            <?php elseif ($canSign): ?>
              <form id="clientSignForm" method="POST" action="/hop-dong/<?= $e($token) ?>/sign" style="display:grid;gap:10px">
                <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
                <input type="hidden" name="signature_data" id="signatureDataInput" value="">
                <div>
                  <h3>Đại diện Bên A — Ký xác nhận trực tuyến</h3>
                  <p class="sig-sub" style="margin-bottom:8px">Vẽ chữ ký tay bằng chuột hoặc ngón tay vào khung bên dưới.</p>
                </div>

                <div class="sig-canvas-wrap no-print">
                  <canvas id="sigCanvas" width="460" height="155"></canvas>
                  <div id="sigPlaceholder" class="sig-placeholder">Ký tay tại đây...</div>
                </div>
                <div class="no-print" style="display:flex;justify-content:flex-end">
                  <button type="button" id="clearSigBtn" class="copy-mini" style="color:#64748B">Xóa &amp; ký lại</button>
                </div>

                <input type="text" name="signed_name" required maxlength="140" value="<?= $e((string) $contract['client_name']) ?>" placeholder="Họ và tên người ký *" class="sig-field">
                <input type="text" name="signed_note" maxlength="400" placeholder="Ghi chú thêm của bạn (tùy chọn)..." class="sig-field no-print">

                <label class="no-print" style="display:flex;align-items:flex-start;gap:8px;font-size:12.5px;color:var(--ink2);cursor:pointer">
                  <input type="checkbox" name="agree_terms" value="1" required style="margin-top:3px">
                  <span>Tôi đã kiểm tra đúng bảng kê hạng mục, tổng chi phí và đồng ý xác nhận hợp đồng điện tử này.</span>
                </label>

                <button type="submit" class="btn btn-primary no-print" style="width:100%;height:42px;font-size:13.5px">
                  Xác nhận &amp; Ký hợp đồng điện tử
                </button>
              </form>
            <?php else: ?>
              <div style="text-align:center;padding:24px 0;color:var(--muted)">
                <h3>Đại diện Bên A (Khách hàng)</h3>
                <p>Hợp đồng này hiện đã bị hủy và không còn hiệu lực ký kết.</p>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </section>

      <footer class="doc-foot">
        <span>Văn bản điện tử được phát hành bởi <strong><?= $e((string) $contract['provider_name']) ?></strong> · Mã: <?= $e($code) ?></span>
        <span>Bạn có thể bấm <strong>In / Lưu PDF</strong> để lưu trữ bất kỳ lúc nào.</span>
      </footer>
    </article>
  </div>

  <script>
  (function () {
    // Obfuscated Zalo opener
    document.addEventListener('click', function (ev) {
      var zBtn = ev.target.closest('[data-sv-zalo]');
      if (zBtn) {
        try {
          var zd = atob(zBtn.getAttribute('data-sv-zalo') || '').split('').reverse().join('');
          if (zd) window.open('https://zalo.me/' + zd, '_blank', 'noopener,noreferrer');
        } catch (_) {}
      }
      var cBtn = ev.target.closest('[data-copy-text]');
      if (cBtn) {
        var txt = cBtn.getAttribute('data-copy-text') || '';
        var orig = cBtn.textContent;
        if (navigator.clipboard && navigator.clipboard.writeText) {
          navigator.clipboard.writeText(txt).then(function () {
            cBtn.textContent = '✓ Đã chép';
            setTimeout(function () { cBtn.textContent = orig; }, 1800);
          });
        }
      }
    });

    // VietQR milestone toggle
    var qrImg = document.getElementById('vietQrImage');
    var qrAmt = document.getElementById('qrAmountText');
    var qrMemo = document.getElementById('qrMemoText');
    var qrMemoBtn = document.getElementById('qrMemoCopyBtn');
    var depAmtStr = <?= json_encode(Contracts::formatVnd($depAmt), JSON_UNESCAPED_UNICODE) ?>;
    var finAmtStr = <?= json_encode(Contracts::formatVnd($finalAmt), JSON_UNESCAPED_UNICODE) ?>;
    var depMemoStr = <?= json_encode($memoCoc, JSON_UNESCAPED_UNICODE) ?>;
    var finMemoStr = <?= json_encode($memoFinal, JSON_UNESCAPED_UNICODE) ?>;

    document.querySelectorAll('[data-qr-tab]').forEach(function (tab) {
      tab.addEventListener('click', function () {
        var which = tab.getAttribute('data-qr-tab');
        document.querySelectorAll('[data-qr-tab]').forEach(function (t) { t.classList.toggle('is-active', t === tab); });
        if (qrImg) qrImg.src = qrImg.getAttribute(which === 'final' ? 'data-src-final' : 'data-src-deposit') || '';
        if (qrAmt) qrAmt.textContent = which === 'final' ? finAmtStr : depAmtStr;
        var m = which === 'final' ? finMemoStr : depMemoStr;
        if (qrMemo) qrMemo.textContent = m;
        if (qrMemoBtn) qrMemoBtn.setAttribute('data-copy-text', m);
      });
    });

    // Smooth HTML5 Canvas E-Signature Pad (mouse + mobile touch)
    var canvas = document.getElementById('sigCanvas');
    var sigInput = document.getElementById('signatureDataInput');
    var placeholder = document.getElementById('sigPlaceholder');
    var clearBtn = document.getElementById('clearSigBtn');
    var signForm = document.getElementById('clientSignForm');
    if (canvas && canvas.getContext) {
      var ctx = canvas.getContext('2d');
      var drawing = false;
      var hasInk = false;

      function setupCanvas() {
        var ratio = Math.min(window.devicePixelRatio || 1, 2);
        var w = canvas.clientWidth || 420;
        var h = 155;
        canvas.width = Math.round(w * ratio);
        canvas.height = Math.round(h * ratio);
        ctx.scale(ratio, ratio);
        ctx.lineCap = 'round';
        ctx.lineJoin = 'round';
        ctx.lineWidth = 2.4;
        ctx.strokeStyle = '#0F172A';
      }
      setupCanvas();

      function getPos(e) {
        var rect = canvas.getBoundingClientRect();
        var pt = (e.touches && e.touches[0]) ? e.touches[0] : e;
        return { x: pt.clientX - rect.left, y: pt.clientY - rect.top };
      }

      function startDraw(e) {
        drawing = true;
        hasInk = true;
        if (placeholder) placeholder.style.display = 'none';
        var p = getPos(e);
        ctx.beginPath();
        ctx.moveTo(p.x, p.y);
      }
      function moveDraw(e) {
        if (!drawing) return;
        e.preventDefault();
        var p = getPos(e);
        ctx.lineTo(p.x, p.y);
        ctx.stroke();
      }
      function endDraw() { drawing = false; }

      canvas.addEventListener('mousedown', startDraw);
      canvas.addEventListener('mousemove', moveDraw);
      window.addEventListener('mouseup', endDraw);
      canvas.addEventListener('touchstart', startDraw, { passive: true });
      canvas.addEventListener('touchmove', moveDraw, { passive: false });
      canvas.addEventListener('touchend', endDraw);

      if (clearBtn) {
        clearBtn.addEventListener('click', function () {
          ctx.clearRect(0, 0, canvas.width, canvas.height);
          hasInk = false;
          if (placeholder) placeholder.style.display = 'flex';
          if (sigInput) sigInput.value = '';
        });
      }

      if (signForm) {
        signForm.addEventListener('submit', function (ev) {
          if (!hasInk) {
            ev.preventDefault();
            alert('Vui lòng vẽ chữ ký tay của bạn vào khung ký trước khi xác nhận.');
            return;
          }
          if (sigInput) sigInput.value = canvas.toDataURL('image/png');
        });
      }
    }
  })();
  </script>
</body>
</html>
