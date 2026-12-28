<?php
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
require_once __DIR__ . '/../auth.php';
$id = (int)get('id');
$qt = one("SELECT * FROM quotes WHERE id=?", [$id]);
$token = get('token');
$public = false;
if (!$qt) { http_response_code(404); die('Quotation not found'); }
if ($token !== '' && hash_equals((string)$qt['share_token'], $token)) $public = true;
if (!$public) {
    require_tenant();
    if ((int)$qt['tenant_id'] !== tid()) { http_response_code(403); die('Access denied'); }
}
$t = tenant_row($qt['tenant_id']);
$pf = profile_row($qt['tenant_id']);
$bk = bank_row($qt['tenant_id']);
$st = settings_row($qt['tenant_id']);
$sr = subsidy_row($qt['tenant_id']);
$items = all("SELECT * FROM quote_items WHERE quote_id=? ORDER BY sr, id", [$id]);
$kw = (float)$qt['system_kw'];
$mode = $qt['mode'];
$titles = [
    'residential' => ($kw > 0 ? number_format($kw, 2) . ' kW ' : '') . 'Rooftop Grid-Tied Solar Power Project',
    'cleaning' => 'Solar Panel Cleaning & AMC Proposal',
    'commercial' => ($kw > 0 ? number_format($kw, 2) . ' kW ' : '') . 'Commercial / Industrial Solar Power Project',
    'custom' => 'Solar Power System Quotation',
];
$title = $titles[$mode] ?? $titles['custom'];

// per-quote text overrides (fallback to company defaults)
$pick = function($col, $default) use ($qt) {
    $v = array_key_exists($col, $qt) ? trim((string)($qt[$col] ?? '')) : '';
    return $v !== '' ? $v : (string)($default ?? '');
};
$lines = fn($text) => array_values(array_filter(array_map('trim', explode("\n", (string)$text))));
$milestones = $lines($pick('q_milestones', $st['milestones'] ?? ''));
$scopeV = $lines($pick('q_scope_vendor', $st['scope_vendor'] ?? ''));
$scopeC = $lines($pick('q_scope_customer', $st['scope_customer'] ?? ''));
$dosText = $pick('q_dos', $st['dos_text'] ?? '');
$tncLines = $lines($pick('q_tnc', $st['tnc'] ?? ''));
if ($qt['meter_mode'] === 'included') {
    foreach ($tncLines as &$ln) {
        if (preg_match('/net[\s-]*meter/i', $ln) && preg_match('/extra|payable|additional/i', $ln)) {
            $ln = preg_match('/^(\d+[\.\)])\s*/', $ln, $m)
                ? $m[1] . ' Net-metering charges are included in this quotation as per standard DISCOM process.'
                : 'Net-metering charges are included in this quotation as per standard DISCOM process.';
        }
    }
    unset($ln);
}
$docs = $lines($st['req_docs'] ?? '');
$tnc = implode("\n", $tncLines);

$gstNote = '';
if ($qt['gst_mode'] === 'composite_8_9' && $qt['base_cost'] > 0) {
    $g5 = round($qt['base_cost'] * 0.70 * 0.05);
    $g18 = round($qt['base_cost'] * 0.30 * 0.18);
    $gstNote = 'GST @ 8.9% composite: 5% GST on 70% of taxable value (Rs. ' . rs_n($qt['base_cost'] * 0.70) . ' x 5% = Rs. ' . rs_n($g5) . ') + 18% GST on 30% (Rs. ' . rs_n($qt['base_cost'] * 0.30) . ' x 18% = Rs. ' . rs_n($g18) . ') = Rs. ' . rs_n($qt['gst_amt']) . ' (effective 8.9%)';
}
$photoIds = $qt['photo_ids'] !== '' ? explode(',', $qt['photo_ids']) : [];
$allPhotos = photo_list($qt['tenant_id'], $qt['mode']);
$photos = [];
foreach ($allPhotos as $p) {
    if (!$photoIds || in_array((string)$p['id'], $photoIds, true)) $photos[] = $p;
}
if (!$photos) $photos = $allPhotos;
$waMsg = "Hello " . ($qt['customer_name'] ?: 'Sir/Madam') . ",\nYour solar quotation " . $qt['offer_no'] . ($kw > 0 ? " for " . $kw . " kW" : "") . " is ready.\nGrand Total: " . money($qt['grand_total']) . "\nNet Cost After Subsidy: " . money($qt['net_cost']) . "\nView PDF: " . full_url('app/print.php?id=' . $qt['id'] . '&token=' . $qt['share_token']);
$waNum = preg_replace('/\D/', '', $qt['mobile']);
if (strlen($waNum) === 10) $waNum = '91' . $waNum;
$waLink = 'https://wa.me/' . $waNum . '?text=' . rawurlencode($waMsg);
$autoPdf = get('autopdf') === '1';
$processImgs = [];
foreach (['process-a.jpg', 'process-b.jpg'] as $pfName) {
    $f = __DIR__ . '/../assets/img/' . $pfName;
    if (file_exists($f)) {
        $sz = @getimagesize($f);
        $processImgs[] = [
            'src' => 'data:image/jpeg;base64,' . base64_encode(file_get_contents($f)),
            'w' => $sz ? $sz[0] : 1400,
            'h' => $sz ? $sz[1] : 788,
        ];
    }
}
$showCpw = $kw > 0;
$cpw = function($amt) use ($kw) { return $kw > 0 ? 'Rs. ' . rs_n($amt / $kw) : '—'; };
$centralShown = ($qt['central_enabled'] && $qt['chk_central']) ? (float)$qt['central_amt'] : 0;
$stateShown = ($qt['state_enabled'] && $qt['chk_state']) ? (float)$qt['state_amt'] : 0;
$hasSubsidy = ($centralShown + $stateShown) > 0;
$payable = $hasSubsidy ? (float)$qt['net_cost'] : (float)$qt['grand_total'];
$quoteDateStr = $qt['quote_date'] ?: substr((string)$qt['created_at'], 0, 10);
$validTill = date('d M Y', strtotime($quoteDateStr . ' +' . max(1, (int)$qt['validity_days']) . ' days'));
$fonts = theme_fonts();
$tc = hexsafe($st['theme_color'] ?? '', '#0f766e');
$ta = hexsafe($st['theme_accent'] ?? '', '#f59e0b');
$ff = isset($fonts[$st['font_family'] ?? 'Inter']) ? $st['font_family'] : 'Inter';
$fontUrl = 'https://fonts.googleapis.com/css2?family=' . urlencode($ff) . ':wght@400;500;600;700;800&family=Inter:wght@400;500;600;700;800&display=swap';

function p_img_size($rel) {
    $rel = (string)$rel;
    if ($rel === '') return [400, 300];
    $f = __DIR__ . '/../' . ltrim($rel, '/');
    if (is_file($f)) {
        $s = @getimagesize($f);
        if ($s) return [(int)$s[0], (int)$s[1]];
    }
    return [400, 300];
}
function p_fit($rel, $maxW, $maxH) {
    [$w, $h] = p_img_size($rel);
    $w = max(1, $w); $h = max(1, $h);
    $sc = min($maxW / $w, $maxH / $h, 1.6);
    return [max(1, (int)round($w * $sc)), max(1, (int)round($h * $sc))];
}
function p_ic($name, $cls = '') {
    $p = [
        'sun' => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/>',
        'info' => '<circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/>',
        'tool' => '<path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/>',
        'list' => '<line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/>',
        'rupee' => '<path d="M6 3h12"/><path d="M6 8h12"/><path d="m6 13 8.5 8"/><path d="M6 13h3"/><path d="M9 13c6.667 0 6.667-10 0-10"/>',
        'bank' => '<line x1="3" y1="22" x2="21" y2="22"/><line x1="6" y1="18" x2="6" y2="11"/><line x1="10" y1="18" x2="10" y2="11"/><line x1="14" y1="18" x2="14" y2="11"/><line x1="18" y1="18" x2="18" y2="11"/><polygon points="12 2 20 7 4 7"/>',
        'calendar' => '<rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>',
        'camera' => '<path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3z"/><circle cx="12" cy="13" r="3"/>',
        'star' => '<polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>',
        'shield' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>',
        'file' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/>',
        'check' => '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>',
        'pin' => '<path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/>',
        'pen' => '<path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/>',
        'phone' => '<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/>',
        'mail' => '<rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-10 5L2 7"/>',
        'globe' => '<circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/>',
        'alert' => '<path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>',
        'home' => '<path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>',
        'trend' => '<polyline points="22 7 13.5 15.5 8.5 10.5 2 17"/><polyline points="16 7 22 7 22 13"/>',
    ];
    $body = $p[$name] ?? $p['info'];
    return '<svg class="ic ' . $cls . '" xmlns="http://www.w3.org/2000/svg" width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' . $body . '</svg>';
}
?><!DOCTYPE html><html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="color-scheme" content="light">
<title><?= h($qt['offer_no']) ?> — <?= h($t['name']) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="<?= h($fontUrl) ?>" rel="stylesheet">
<link rel="stylesheet" href="<?= url('assets/css/print.css?v=' . @filemtime(__DIR__ . '/../assets/css/print.css')) ?>">
<style>:root{--tc:<?= h($tc) ?>;--ta:<?= h($ta) ?>;--ff:'<?= h($ff) ?>','Inter','Segoe UI',Arial,sans-serif}body{font-family:var(--ff)}</style>
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
</head><body>
<div class="toolbar no-print">
  <div style="font-weight:700;font-size:13px"><?= h($qt['offer_no']) ?></div>
  <div style="display:flex;gap:8px;flex-wrap:wrap">
    <button class="btn p" id="dlPdfBtn" onclick="downloadPdf()">⬇ Download PDF</button>
    <button class="btn g" onclick="window.print()">🖨 Print</button>
    <a class="btn w" target="_blank" href="<?= h($waLink) ?>">📲 WhatsApp</a>
    <button class="btn g" onclick="shareFile()">↗ Share</button>
    <?php if (!$public): ?><a class="btn g" href="<?= url('app/quotes/view.php?id=' . $id) ?>">← Back</a><?php endif; ?>
  </div>
</div>
<div class="sheet">
  <div class="p-head">
    <div class="co">
      <?php if (!empty($pf['logo']) && !empty($st['show_logo'])): [$lw, $lh] = p_fit($pf['logo'], 140, 56); ?><img class="logo" src="<?= img_data_uri($pf['logo']) ?>" width="<?= $lw ?>" height="<?= $lh ?>" style="width:<?= $lw ?>px;height:<?= $lh ?>px" alt=""><?php endif; ?>
      <?php if (!empty($st['show_name'])): ?>
      <div>
        <div class="co-name"><?= h($t['name']) ?></div>
        <?php if (!empty($pf['tagline'])): ?><div class="tag"><?= h($pf['tagline']) ?></div><?php endif; ?>
        <div class="co-meta">
          <div>
            <?php if (!empty($pf['phone'])): ?><span><?= p_ic('phone') ?> <?= h(fmt_phone($pf['phone'])) ?></span><?php endif; ?>
            <?php if (!empty($pf['email'])): ?><span style="margin-left:8px"><?= p_ic('mail') ?> <?= h($pf['email']) ?></span><?php endif; ?>
          </div>
          <?php if (!empty($pf['website'])): ?><div><?= p_ic('globe') ?> <?= h($pf['website']) ?></div><?php endif; ?>
        </div>
      </div>
      <?php endif; ?>
    </div>
    <div class="badge-col">
      <div class="doc-title">Solar Power Proposal</div>
      <div class="doc-sub"><b>Offer No:</b> <?= h($qt['offer_no']) ?></div>
      <div class="doc-sub"><b>Date:</b> <?= h(date('d M Y', strtotime($quoteDateStr))) ?></div>
      <div class="doc-sub"><b>Valid Till:</b> <?= h($validTill) ?> (<?= (int)$qt['validity_days'] ?> Days)</div>
      <?php if ((int)$qt['version'] > 1): ?><div class="doc-sub"><b>Revision:</b> v<?= (int)$qt['version'] ?></div><?php endif; ?>
    </div>
  </div>

  <div class="p-title">
    <h1><?= p_ic('sun') ?> <?= h($title) ?></h1>
    <div class="sub"><?= $kw > 0 ? 'Capacity: ' . number_format($kw, 2) . ' kW' : '' ?><?= (int)$qt['panel_count'] > 0 ? ' · Solar Panels: ' . (int)$qt['panel_count'] : '' ?><?= $qt['cleaning_freq'] ? ' · Frequency: ' . h($qt['cleaning_freq']) : '' ?></div>
  </div>

  <div class="two sec">
    <div class="mini">
      <h3><?= p_ic('home') ?> Client Details</h3>
      <div class="body">
        <table class="det-tbl">
          <tr><td>Name</td><td><b><?= h($qt['customer_name']) ?></b></td></tr>
          <tr><td>Mobile</td><td><?= h($qt['mobile'] ? fmt_phone($qt['mobile']) : '—') ?></td></tr>
          <tr><td>Site / City</td><td><?= h($qt['city_site'] ?: '—') ?></td></tr>
          <?php if (!empty($qt['customer_gstin'])): ?><tr><td>Client GSTIN</td><td><?= h($qt['customer_gstin']) ?></td></tr><?php endif; ?>
          <?php if ($qt['bill_ref']): ?><tr><td>Electricity Bill Ref</td><td><?= h($qt['bill_ref']) ?></td></tr><?php endif; ?>
        </table>
      </div>
    </div>
    <div class="mini">
      <h3><?= p_ic('bank') ?> Contractor Details</h3>
      <div class="body">
        <table class="det-tbl">
          <tr><td>Company</td><td><b><?= h($t['name']) ?></b></td></tr>
          <tr><td>Contact</td><td><?= h(trim((!empty($pf['phone']) ? fmt_phone($pf['phone']) : '') . ' ' . ($pf['email'] ?? ''))) ?: '—' ?></td></tr>
          <?php if (!empty($pf['head_office'])): ?><tr><td>Address</td><td><?= h($pf['head_office']) ?></td></tr><?php endif; ?>
          <?php if (!empty($pf['gstin'])): ?><tr><td>GSTIN</td><td><?= h($pf['gstin']) ?></td></tr><?php endif; ?>
        </table>
      </div>
    </div>
  </div>

  <?php if ($qt['chk_intro'] && !empty($pf['intro_text'])): ?>
  <div class="sec">
    <h2><?= p_ic('info') ?> About <?= h($t['name']) ?></h2>
    <div class="box txt"><?= h($pf['intro_text']) ?></div>
  </div>
  <?php endif; ?>

  <?php if ($qt['chk_tech']): ?>
  <div class="sec">
    <h2><?= p_ic('tool') ?> Technical Overview & Scope of Work</h2>
    <div class="box">
      <div class="two">
        <div>
          <div class="sub-h">System Overview</div>
          <table class="det-tbl">
            <tr><td>System Type</td><td><?= h($mode === 'custom' ? 'Solar Equipment Supply' : ucfirst($mode) . ' Solar System') ?></td></tr>
            <?php if ($kw > 0): ?><tr><td>Capacity</td><td><?= number_format($kw, 2) ?> kW</td></tr><?php endif; ?>
            <?php if ((int)$qt['panel_count'] > 0): ?><tr><td>Panel Count</td><td><?= (int)$qt['panel_count'] ?> Nos</td></tr><?php endif; ?>
            <?php if ($mode === 'cleaning'): ?><tr><td>Cleaning Frequency</td><td><?= h($qt['cleaning_freq'] ?: 'One-time') ?></td></tr><?php endif; ?>
            <tr><td>Validity</td><td><?= (int)$qt['validity_days'] ?> Days (Valid till <?= h($validTill) ?>)</td></tr>
          </table>
        </div>
        <div>
          <?php if ($scopeV): ?>
          <div class="sub-h"><?= p_ic('check') ?> Vendor Scope</div>
          <ul class="clean"><?php foreach ($scopeV as $s): ?><li><?= h($s) ?></li><?php endforeach; ?></ul>
          <?php endif; ?>
        </div>
      </div>
      <?php if ($scopeC): ?>
      <div style="margin-top:8px">
        <div class="sub-h"><?= p_ic('check') ?> Customer Scope</div>
        <ul class="clean"><?php foreach ($scopeC as $s): ?><li><?= h($s) ?></li><?php endforeach; ?></ul>
      </div>
      <?php endif; ?>
    </div>
  </div>
  <?php endif; ?>

  <?php if (!empty($qt['chk_process'])): ?>
  <div class="sec sec-process" data-keep="1">
    <h2><?= p_ic('trend') ?> Solar Installation Process</h2>
    <div class="box" style="padding:8px">
      <?php foreach ($processImgs as $pi): ?>
      <img class="process-img" src="<?= $pi['src'] ?>" width="<?= (int)$pi['w'] ?>" height="<?= (int)$pi['h'] ?>" alt="Solar Installation Process"<?= $pi !== $processImgs[0] ? ' style="margin-top:6px"' : '' ?>>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endif; ?>

  <div class="sec sec-bom" data-keep="1">
    <h2><?= p_ic('list') ?> Bill of Materials</h2>
    <div class="box" style="padding:0;border-top:0">
      <table class="p-tbl">
        <thead><tr><th style="width:26px">Sr.</th><th>Product / Description</th><th>Size / Wattage</th><th class="c" style="width:42px">Qty</th><th class="c" style="width:44px">Unit</th><th>Make / Brand</th><th>Warranty</th><th class="r" style="width:66px">Rate (Rs.)</th><th class="r" style="width:78px">Amount (Rs.)</th></tr></thead>
        <tbody>
        <?php foreach ($items as $i => $it): ?>
          <tr>
            <td class="c"><?= $i + 1 ?></td>
            <td><b><?= h($it['description']) ?></b></td>
            <td><?= h($it['spec']) ?></td>
            <td class="c"><?= rtrim(rtrim(number_format((float)$it['qty'], 2, '.', ''), '0'), '.') ?></td>
            <td class="c"><?= h($it['unit']) ?></td>
            <td><?= h($it['brand']) ?></td>
            <td style="font-size:8px"><?= h($it['warranty']) ?></td>
            <td class="r"><?= rs_n($it['rate']) ?></td>
            <td class="r"><b><?= rs_n($it['amount']) ?></b></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$items): ?><tr><td colspan="9" class="c">No items</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="sec" data-keep="1">
    <h2><?= p_ic('rupee') ?> Commercials Summary</h2>
    <div class="box" style="padding:0">
      <table class="ctbl">
        <thead><tr class="p-tbl">
          <?php if ($showCpw): ?><th class="r" style="width:130px">Cost per kW (Rs.)</th><?php endif; ?>
          <th style="text-align:left;padding:5px 8px">Particulars</th>
          <th style="text-align:right;padding:5px 8px;width:110px">Amount (Rs.)</th>
        </tr></thead>
        <tbody>
          <tr><?php if ($showCpw): ?><td style="text-align:right;color:#64748b"><?= $cpw($qt['base_cost']) ?></td><?php endif; ?><td>Base System Cost</td><td><?= rs_n($qt['base_cost']) ?></td></tr>
          <?php if ($qt['discount'] > 0): ?><tr><?php if ($showCpw): ?><td style="text-align:right;color:#64748b">—</td><?php endif; ?><td>Discount</td><td>−<?= rs_n($qt['discount']) ?></td></tr><?php endif; ?>
          <tr><?php if ($showCpw): ?><td style="text-align:right;color:#64748b"><?= $cpw($qt['gst_amt']) ?></td><?php endif; ?><td><?= h(gst_label($qt['gst_mode'], $qt['gst_rate'])) ?><?= !empty($qt['cgst_split']) && $qt['gst_amt'] > 0 ? '<br><span class="small-mut">CGST ' . rs_n($qt['gst_amt'] / 2) . ' + SGST ' . rs_n($qt['gst_amt'] / 2) . '</span>' : '' ?></td><td><?= rs_n($qt['gst_amt']) ?></td></tr>
          <tr><?php if ($showCpw): ?><td style="text-align:right;color:#64748b">—</td><?php endif; ?><td>Meter / GEDA Charges</td><td><?= $qt['meter_mode'] === 'included' ? 'Included' : rs_n($qt['other_amt']) ?></td></tr>
          <tr class="total"><?php if ($showCpw): ?><td style="text-align:right"><?= $cpw($qt['grand_total']) ?></td><?php endif; ?><td><?= $hasSubsidy ? 'Grand Total (Payable Before Subsidy)' : 'Grand Total (Payable)' ?></td><td>Rs. <?= rs_n($qt['grand_total']) ?></td></tr>
          <?php if ($centralShown > 0): ?><tr class="sub"><?php if ($showCpw): ?><td style="text-align:right">—</td><?php endif; ?><td>Less: Central / National Subsidy</td><td>−Rs. <?= rs_n($centralShown) ?></td></tr><?php endif; ?>
          <?php if ($stateShown > 0): ?><tr class="sub"><?php if ($showCpw): ?><td style="text-align:right">—</td><?php endif; ?><td>Less: State Government Subsidy<?= !empty($sr['state_name']) ? ' (' . h($sr['state_name']) . ')' : '' ?></td><td>−Rs. <?= rs_n($stateShown) ?></td></tr><?php endif; ?>
          <?php if ($hasSubsidy): ?>
          <tr class="net"><?php if ($showCpw): ?><td style="text-align:right"><?= $cpw($qt['net_cost']) ?></td><?php endif; ?><td>Effective Net Cost After Subsidy</td><td>Rs. <?= rs_n($qt['net_cost']) ?></td></tr>
          <?php endif; ?>
        </tbody>
      </table>
      <div class="words">Amount in Words: <b><?= h(amount_in_words($payable)) ?></b></div>
      <?php if ($gstNote): ?><div class="gst-note" style="padding:0 8px 6px"><?= h($gstNote) ?></div><?php endif; ?>
    </div>
  </div>

  <?php if ($qt['chk_depr']): ?>
  <div class="sec">
    <h2><?= p_ic('trend') ?> Depreciation Benefit (Commercial)</h2>
    <div class="box">
      <div class="depr">Under Section 32 of the Income Tax Act, commercial & industrial solar plants are eligible for <b>40% WDV depreciation</b> on the system cost. This can significantly improve project ROI for businesses paying income tax.</div>
    </div>
  </div>
  <?php endif; ?>

  <?php if ($mode === 'commercial' && ((float)$qt['avg_bill'] > 0 || (float)$qt['annual_saving'] > 0)): ?>
  <div class="sec">
    <h2><?= p_ic('trend') ?> ROI / Payback Estimate</h2>
    <div class="box">
      <table class="det-tbl">
        <?php if ((float)$qt['avg_bill'] > 0): ?><tr><td>Average Monthly Bill</td><td><b><?= rs($qt['avg_bill']) ?></b></td></tr><?php endif; ?>
        <?php if ((float)$qt['annual_saving'] > 0): ?><tr><td>Expected Annual Savings</td><td><b><?= rs($qt['annual_saving']) ?></b></td></tr><tr><td>Estimated Payback</td><td><b><?= number_format((float)$qt['net_cost'] / (float)$qt['annual_saving'], 1) ?> Years</b></td></tr><?php endif; ?>
      </table>
    </div>
  </div>
  <?php endif; ?>

  <div class="two sec">
    <div class="mini">
      <h3><?= p_ic('calendar') ?> Payment Schedule</h3>
      <div class="body">
        <?php if ($milestones): ?><ol class="miles"><?php foreach ($milestones as $m): ?><li><?= h($m) ?></li><?php endforeach; ?></ol>
        <?php else: ?><p class="small-mut">As per mutual agreement.</p><?php endif; ?>
      </div>
    </div>
    <div class="mini">
      <h3><?= p_ic('bank') ?> Bank Details</h3>
      <div class="body">
        <table class="det-tbl">
          <?php if (!empty($bk['ac_holder'])): ?><tr><td>A/c Holder</td><td><b><?= h($bk['ac_holder']) ?></b></td></tr><?php endif; ?>
          <?php if (!empty($bk['bank_name'])): ?><tr><td>Bank</td><td><?= h($bk['bank_name']) ?></td></tr><?php endif; ?>
          <?php if (!empty($bk['ac_no'])): ?><tr><td>A/c No.</td><td><b><?= h($bk['ac_no']) ?></b></td></tr><?php endif; ?>
          <?php if (!empty($bk['ifsc'])): ?><tr><td>IFSC</td><td><?= h($bk['ifsc']) ?></td></tr><?php endif; ?>
          <?php if (!empty($bk['branch'])): ?><tr><td>Branch</td><td><?= h($bk['branch']) ?></td></tr><?php endif; ?>
          <?php if (!empty($pf['gstin'])): ?><tr><td>GSTIN</td><td><?= h($pf['gstin']) ?></td></tr><?php endif; ?>
        </table>
        <?php if (!empty($bk['upi_qr'])): [$uw, $uh] = p_img_size($bk['upi_qr']); ?><div style="text-align:center;margin-top:5px"><img src="<?= img_data_uri($bk['upi_qr']) ?>" width="<?= $uw ?>" height="<?= $uh ?>" style="height:76px;width:auto"><div class="small-mut">Scan to Pay (UPI)</div></div><?php endif; ?>
      </div>
    </div>
  </div>

  <?php if ($qt['chk_terms'] || $qt['chk_docs']): ?>
  <div class="two sec">
    <?php if ($qt['chk_terms'] && $tnc): ?>
    <div class="mini">
      <h3><?= p_ic('shield') ?> Terms & Conditions</h3>
      <div class="body txt" style="font-size:8.7px"><?= h($tnc) ?></div>
    </div>
    <?php endif; ?>
    <?php if ($qt['chk_docs'] && $docs): ?>
    <div class="mini">
      <h3><?= p_ic('file') ?> Required Documents</h3>
      <div class="body">
        <ul class="clean docs"><?php foreach ($docs as $d): ?><li><span class="cb"></span><?= h($d) ?></li><?php endforeach; ?></ul>
      </div>
    </div>
    <?php endif; ?>
  </div>
  <?php endif; ?>

  <?php if ($qt['chk_sign']): ?>
  <div class="sign-row">
    <div class="sign-box">
      <?php if (!empty($pf['signature_img'])): [$sw, $sh] = p_fit($pf['signature_img'], 150, 46); ?><img src="<?= img_data_uri($pf['signature_img']) ?>" width="<?= $sw ?>" height="<?= $sh ?>" style="width:<?= $sw ?>px;height:<?= $sh ?>px" alt=""><?php else: ?><div style="height:54px"></div><?php endif; ?>
      <div class="line"><?= p_ic('pen') ?> Authorized Signatory<br><?= h($t['name']) ?></div>
    </div>
    <div class="sign-box">
      <div style="height:54px"></div>
      <div class="line"><?= p_ic('pen') ?> Customer Signatory<br><?= h($qt['customer_name']) ?></div>
    </div>
  </div>
  <?php endif; ?>

  <?php if ($qt['chk_photos'] && $photos): ?>
  <div class="sec sec-gallery" style="margin-top:14px">
    <h2><?= p_ic('camera') ?> Completed Project Photos</h2>
    <div class="box">
      <div class="gal">
        <?php foreach ($photos as $p): [$pw, $ph] = p_img_size(preg_replace('#^https?://#', '', $p['image'])); ?>
          <div><div class="gimg"><img src="<?= photo_src($p) ?>" width="<?= $pw ?>" height="<?= $ph ?>" alt=""></div></div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <?php if ($qt['chk_reviews'] && !empty($st['reviews_text'])): ?>
  <div class="sec">
    <h2><?= p_ic('star') ?> Customer Reviews</h2>
    <div class="box">
      <?php foreach (array_filter(array_map('trim', explode("\n", $st['reviews_text']))) as $r): ?>
        <div class="rev"><?= h($r) ?></div>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endif; ?>

  <?php if ($qt['chk_dos'] && !empty($dosText)): ?>
  <div class="sec">
    <h2><?= p_ic('alert') ?> Do's & Don'ts (Safety Guide)</h2>
    <div class="box">
      <div class="txt"><?= h($dosText) ?></div>
    </div>
  </div>
  <?php endif; ?>

  <?php if ($qt['chk_branch'] && !empty($pf['branch_address'])): ?>
  <div class="sec">
    <h2><?= p_ic('pin') ?> Branch Contact</h2>
    <div class="box txt"><?= h($pf['branch_address']) ?></div>
  </div>
  <?php endif; ?>

  <div class="foot-note"><?= p_ic('sun') ?> This is a computer-generated proposal from <?= h($t['name']) ?> · Offer No. <?= h($qt['offer_no']) ?> · Thank you for choosing solar energy</div>
</div>
<script>
var PDF_BASE = <?= json_encode(str_replace(['/', '\\'], '-', $qt['offer_no'])) ?>;
var PDF_FILENAME = PDF_BASE + '.pdf';
var AUTO_PDF = <?= $autoPdf ? 'true' : 'false' ?>;
var PDF_FOOTER = {left: <?= json_encode($t['name'] . ' · ' . $qt['offer_no']) ?>};
function downloadPdf(auto){
  auto = auto === true || AUTO_PDF;
  var btn = document.getElementById('dlPdfBtn');
  var el = document.querySelector('.sheet');
  var win = auto ? null : window.open('', '_blank');
  if(win){ win.document.write('<html><head><title>Generating PDF…</title></head><body style="font-family:Arial,sans-serif;padding:40px;text-align:center;color:#0f766e"><h2>Generating PDF…</h2><p>Please wait a moment.</p></body></html>'); }
  btn.disabled = true; btn.textContent = '⏳ Generating…';
  document.body.classList.add('pdf-export');
  el.classList.add('pdf-export');
  setTimeout(function(){ buildPdf(el, btn, win, auto); }, 60);
}
function buildPdf(el, btn, win, auto){
  var reset = function(){ document.body.classList.remove('pdf-export'); el.classList.remove('pdf-export'); btn.disabled = false; btn.textContent = '⬇ Download PDF'; };
  var isMobile = /Mobi|Android|iPhone|iPad|iPod/i.test(navigator.userAgent || '');
  var cloneMetrics = null;
  var go = function(){
    window.scrollTo(0, 0);
    var elRect = el.getBoundingClientRect();
    var maxArea = isMobile ? 9e6 : 24e6;
    var sc = Math.sqrt(maxArea / Math.max(1, elRect.width * el.offsetHeight));
    sc = Math.max(1.4, Math.min(isMobile ? 2.2 : 3, sc));
    html2canvas(el, {
      scale: sc, useCORS: true, backgroundColor: '#ffffff', logging: false,
      onclone: function(doc){
        try {
          doc.documentElement.style.colorScheme = 'light';
          if(doc.body) doc.body.classList.add('pdf-export');
          var sh = doc.querySelector('.sheet');
          if(sh){
            if(!sh.classList.contains('pdf-export')) sh.classList.add('pdf-export');
            var sr = sh.getBoundingClientRect();
            var kids = [];
            Array.prototype.forEach.call(sh.children, function(c){
              var r = c.getBoundingClientRect();
              var top = Math.round((r.top - sr.top) * sc), bot = Math.round((r.bottom - sr.top) * sc);
              if(bot - top <= 2) return;
              var bounds = [];
              c.querySelectorAll('tr, .mini, .gal > div, .box > *').forEach(function(s){
                var srr = s.getBoundingClientRect();
                var st = Math.round((srr.top - sr.top) * sc);
                if(st > top + 12 && st < bot - 12) bounds.push(st);
              });
              kids.push({cls: c.className || '', top: top, bot: bot, bounds: bounds});
            });
            cloneMetrics = {sheetW: sr.width, kids: kids};
          }
        } catch(e){}
      }
    }).then(function(canvas){
      var JsPDF = (window.jspdf && window.jspdf.jsPDF) || window.jsPDF;
      var pdf = new JsPDF({unit: 'mm', format: 'a4', orientation: 'portrait'});
      var pageW = 210, pageH = 297, mL = 10, mR = 10, mT = 12, mB = 14;
      var contentW = pageW - mL - mR;
      var contentH = pageH - mT - mB;
      var pxPerMm = canvas.width / contentW;
      var pageHpx = Math.floor(contentH * pxPerMm);
      // use the layout measured inside the capture clone (exactly what canvas rendered)
      var metrics = (cloneMetrics && cloneMetrics.kids.length) ? cloneMetrics : null;
      if(!metrics){
        var er2 = el.getBoundingClientRect();
        var sc2 = canvas.width / Math.max(1, er2.width);
        var rows2 = [];
        Array.prototype.forEach.call(el.children, function(c){
          var r = c.getBoundingClientRect();
          var top = Math.round((r.top - er2.top) * sc2), bot = Math.round((r.bottom - er2.top) * sc2);
          if(bot - top <= 2) return;
          var bds = [];
          c.querySelectorAll('tr, .mini, .gal > div, .box > *').forEach(function(s){
            var srr = s.getBoundingClientRect();
            var st = Math.round((srr.top - er2.top) * sc2);
            if(st > top + 12 && st < bot - 12) bds.push(st);
          });
          rows2.push({cls: c.className || '', top: top, bot: bot, bounds: bds});
        });
        metrics = {sheetW: er2.width, kids: rows2};
      }

      // smart pagination: keep sections whole; split only oversized sections at row boundaries
      var units = [];
      var footerBot = 0;
      metrics.kids.forEach(function(k){
        var top = k.top, bot = k.bot, cls = k.cls;
        if(/foot-note/.test(cls)){ footerBot = Math.max(footerBot, bot); return; }
        if(bot - top <= pageHpx){
          units.push({top: top, bot: bot, cls: cls});
        } else {
          var bounds = [top].concat(k.bounds || [], [bot]);
          bounds = bounds.filter(function(v,i,a){ return a.indexOf(v) === i; }).sort(function(a,b){ return a - b; });
          var cur = top;
          var guard = 0;
          while(cur < bot - 4 && guard++ < 60){
            var maxEnd = cur + pageHpx;
            if(maxEnd >= bot - 4){ units.push({top: cur, bot: bot, cls: cls}); break; }
            var chosen = 0;
            for(var i = 0; i < bounds.length; i++){
              if(bounds[i] > cur + 40 && bounds[i] <= maxEnd) chosen = bounds[i];
            }
            if(!chosen) chosen = maxEnd;
            units.push({top: cur, bot: chosen, cls: cls});
            cur = chosen;
          }
        }
      });
      var pages = [], curPage = null;
      units.forEach(function(u){
        var forceNew = /sec-process/.test(u.cls);
        var needAfter = /sec-bom/.test(u.cls) ? Math.round(30 * pxPerMm) : (/sec-gallery|sign-row/.test(u.cls) ? Math.round(8 * pxPerMm) : 0);
        if(!curPage){ curPage = {top: u.top, bot: u.bot}; }
        else if(!forceNew && (u.bot - curPage.top) + needAfter <= pageHpx){ curPage.bot = u.bot; }
        else { pages.push(curPage); curPage = {top: u.top, bot: u.bot}; }
      });
      if(curPage) pages.push(curPage);
      // merge a tiny orphan last page (e.g. footer only) into the previous page
      if(pages.length > 1){
        var lastPg = pages[pages.length - 1];
        if((lastPg.bot - lastPg.top) < pageHpx * 0.25){
          pages[pages.length - 2].bot = lastPg.bot;
          pages.pop();
        }
      }
      // footer line always rides on the last content page (never creates a blank page)
      if(footerBot > 0 && pages.length){
        var lastP = pages[pages.length - 1];
        if(footerBot > lastP.bot) lastP.bot = footerBot;
      }

      var totalPages = pages.length;
      pages.forEach(function(pg, idx){
        if(idx > 0) pdf.addPage();
        var sliceTop = Math.max(0, pg.top);
        var sliceBot = Math.min(pg.bot, canvas.height);
        var h = Math.max(1, sliceBot - sliceTop);
        var tmp = document.createElement('canvas');
        tmp.width = canvas.width; tmp.height = h;
        var tctx = tmp.getContext('2d');
        tctx.fillStyle = '#ffffff'; tctx.fillRect(0, 0, tmp.width, tmp.height);
        tctx.drawImage(canvas, 0, sliceTop, canvas.width, h, 0, 0, canvas.width, h);
        var imgH = Math.min(h / pxPerMm, contentH);
        pdf.addImage(tmp.toDataURL('image/jpeg', isMobile ? 0.93 : 0.98), 'JPEG', mL, mT, contentW, imgH, undefined, 'FAST');
        pdf.setFontSize(7.5);
        pdf.setTextColor(120, 130, 145);
        pdf.text(PDF_FOOTER.left, mL, pageH - 7);
        pdf.text('Page ' + (idx + 1) + ' / ' + totalPages, pageW - mR, pageH - 7, {align: 'right'});
      });
      pdf.setProperties({title: 'Solar Proposal <?= h(addslashes($qt['offer_no'])) ?>'});
      reset();
      var n = 1;
      try { n = (parseInt(localStorage.getItem('sqdl_' + PDF_BASE) || '0', 10) || 0) + 1; localStorage.setItem('sqdl_' + PDF_BASE, String(n)); } catch(e){}
      var fname = PDF_BASE + ' (' + n + ').pdf';
      var blob = pdf.output('blob');
      var url = URL.createObjectURL(blob);
      var a = document.createElement('a');
      a.href = url; a.download = fname; document.body.appendChild(a); a.click(); a.remove();
      if(win){ win.location.href = url; }
      setTimeout(function(){ try { URL.revokeObjectURL(url); } catch(e){} }, 60000);
    }).catch(function(err){
      reset();
      if(win) win.close();
      alert('PDF generation failed: ' + err);
    });
  };
  if(document.fonts && document.fonts.ready){
    var imgs = Array.prototype.map.call(el.querySelectorAll('img'), function(im){
      if(im.complete) return Promise.resolve();
      return new Promise(function(res){ im.addEventListener('load', res); im.addEventListener('error', res); setTimeout(res, 3000); });
    });
    Promise.all([document.fonts.ready].concat(imgs)).then(go).catch(go);
  } else { go(); }
}
function shareFile(){
  var data = {title:'Solar Proposal <?= h(addslashes($qt['offer_no'])) ?>', text: <?= json_encode($waMsg) ?>, url: location.href};
  if(navigator.share){ navigator.share(data).catch(function(){}); } else { navigator.clipboard.writeText(location.href); alert('Link copied to clipboard'); }
}
if(AUTO_PDF){ window.addEventListener('load', function(){ setTimeout(function(){ downloadPdf(true); }, 400); }); }
</script>
</body></html>
