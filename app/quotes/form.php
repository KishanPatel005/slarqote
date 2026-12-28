<?php
require_once __DIR__ . '/../../auth.php';
require_once __DIR__ . '/../../layout.php';
require_tenant();
$id = (int)get('id', 0);
$qt = null; $items = [];
if ($id) {
    $qt = one("SELECT * FROM quotes WHERE id=? AND tenant_id=?", [$id, tid()]);
    if (!$qt) { flash('Quotation not found', 'err'); redirect(url('app/quotes/list.php')); }
    $items = all("SELECT * FROM quote_items WHERE quote_id=? ORDER BY sr, id", [$id]);
}
$st = settings_row(tid()); $sr = subsidy_row(tid()); $pf = profile_row(tid());
$cats = all("SELECT * FROM categories WHERE tenant_id=? AND active=1 ORDER BY sort, id", [tid()]);
$products = all("SELECT p.*, c.name AS cname FROM products p JOIN categories c ON c.id=p.category_id WHERE p.tenant_id=? AND p.active=1 ORDER BY c.sort, p.id", [tid()]);
$kits = all("SELECT k.* FROM kits k WHERE k.tenant_id=? AND k.active=1", [tid()]);
$kitData = [];
foreach ($kits as $k) $kitData[$k['id']] = ['name' => $k['name'], 'items' => all("SELECT * FROM kit_items WHERE kit_id=? ORDER BY id", [$k['id']])];
$photos = photo_list(tid(), $qt['mode'] ?? 'residential');
$customPhotos = tenant_photos(tid());
$allDef = array_merge(gallery_defaults('residential'), gallery_defaults('commercial'), gallery_defaults('cleaning'));
$modeNow = $qt['mode'] ?? 'residential';
$allowedGrp = $modeNow === 'residential' ? ['res'] : ($modeNow === 'commercial' ? ['com', 'ind'] : ['svg']);
if ($qt && $qt['photo_ids'] !== '') $selPhotos = explode(',', $qt['photo_ids']);
elseif ($customPhotos) $selPhotos = array_map(fn($p) => (string)$p['id'], $customPhotos);
else { $selPhotos = []; foreach ($allDef as $p) if (in_array($p['grp'], $allowedGrp, true)) $selPhotos[] = (string)$p['id']; }
$q = fn($k, $d = '') => h($qt[$k] ?? $d);
$chk = fn($k, $d = 1) => ($qt ? (int)$qt[$k] : (int)($st['show_' . $k] ?? $d));
$staff = !is_admin();
$maxDisc = $staff ? (float)(current_user()['max_discount_pct'] ?? 0) : 0;
$slabs = json_decode($sr['state_slabs'] ?? '[]', true) ?: [];
render_header($id ? 'Edit Quotation' : 'New Quotation', 'new');
?>
<div class="page-head"><h1><?= $id ? 'Edit ' . h($qt['offer_no']) : 'New Quotation' ?></h1><a class="btn sm" href="<?= url('app/quotes/list.php') ?>">Cancel</a></div>
<form method="post" action="<?= url('app/quotes/save.php') ?>" id="quoteForm">
<?= csrf_field() ?>
<?php if ($id): ?><input type="hidden" name="id" value="<?= $id ?>"><?php endif; ?>
<div class="card">
  <div class="sec-title">1. Quotation Type & Customer</div>
  <label>Mode<select name="mode" id="mode">
    <?php foreach (['residential' => 'Residential (Home Solar)', 'cleaning' => 'Solar Cleaning & AMC', 'commercial' => 'Commercial / Industrial', 'custom' => 'Custom Quotation'] as $k => $v): ?>
    <option value="<?= $k ?>" <?= ($qt['mode'] ?? 'residential') === $k ? 'selected' : '' ?>><?= $v ?></option>
    <?php endforeach; ?>
  </select></label>
  <div class="row">
    <label>Customer Name<input name="customer_name" required value="<?= $q('customer_name') ?>"></label>
    <label>Mobile Number<input name="mobile" value="<?= $q('mobile') ?>" placeholder="9876543210"></label>
  </div>
  <div class="row">
    <label>City / Site Name<input name="city_site" value="<?= $q('city_site') ?>"></label>
    <label>Electricity Bill Ref (optional)<input name="bill_ref" value="<?= $q('bill_ref') ?>"></label>
  </div>
  <label>Client GSTIN (optional, for B2B)<input name="customer_gstin" value="<?= $q('customer_gstin') ?>" placeholder="24ABCDE1234F1Z5"></label>
  <div class="row mode-res mode-com">
    <label>System Size (kW)<input type="number" step="0.01" name="system_kw" id="system_kw" value="<?= $q('system_kw', '0') ?>"></label>
    <label>Panel Count<input type="number" name="panel_count" id="panel_count" value="<?= $q('panel_count', '0') ?>"></label>
  </div>
  <div class="row mode-clean">
    <label>Cleaning Frequency<select name="cleaning_freq">
      <?php foreach (['One-time', 'Monthly', 'Quarterly', 'Yearly'] as $f): ?><option <?= ($qt['cleaning_freq'] ?? 'One-time') === $f ? 'selected' : '' ?>><?= $f ?></option><?php endforeach; ?>
    </select></label>
    <label>Rate per Panel (₹)<input type="number" step="0.01" name="cleaning_rate" id="cleaning_rate" value="<?= $q('cleaning_rate', '0') ?>"></label>
  </div>
  <div class="row mode-com">
    <label>Avg Monthly Electricity Bill (₹)<input type="number" name="avg_bill" value="<?= $q('avg_bill', '0') ?>"></label>
    <label>Expected Annual Savings (₹)<input type="number" name="annual_saving" value="<?= $q('annual_saving', '0') ?>"></label>
  </div>
</div>

<div class="card">
  <div class="sec-title">2. Bill of Materials</div>
  <div class="row mb12" style="align-items:center">
    <div class="fix"><button type="button" class="btn primary sm" onclick="openItemModal()">＋ Add Item</button></div>
    <?php if ($kits): ?>
    <div class="fix"><select id="kitSelect" style="min-width:180px"><option value="">Load Quick Kit…</option><?php foreach ($kits as $k): ?><option value="<?= $k['id'] ?>"><?= h($k['name']) ?></option><?php endforeach; ?></select></div>
    <?php endif; ?>
    <div class="fix mode-clean"><button type="button" class="btn sm acc" onclick="addCleaningItem()">＋ Add Cleaning Item</button></div>
  </div>
  <div class="tbl-wrap"><table class="tbl items-tbl" id="itemsTable">
    <thead><tr><th>#</th><th>Item / Description</th><th>Spec</th><th>Qty</th><th>Unit</th><th>Brand</th><th>Warranty</th><th>Rate (₹)</th><th>Amount</th><th></th></tr></thead>
    <tbody id="itemsBody">
    <?php foreach ($items as $i => $it): ?>
      <tr class="item-row">
        <td class="sr"><?= $i + 1 ?></td>
        <td><input data-f="description" value="<?= h($it['description']) ?>"></td>
        <td><input data-f="spec" value="<?= h($it['spec']) ?>"></td>
        <td><input data-f="qty" type="number" step="0.01" class="w60" value="<?= h($it['qty']) ?>"></td>
        <td><input data-f="unit" class="w50" value="<?= h($it['unit']) ?>"></td>
        <td><input data-f="brand" value="<?= h($it['brand']) ?>"></td>
        <td><input data-f="warranty" value="<?= h($it['warranty']) ?>"></td>
        <td><input data-f="rate" type="number" step="0.01" class="w80" value="<?= h($it['rate']) ?>"></td>
        <td class="amt"><?= h($it['amount']) ?></td>
        <td><button type="button" class="btn sm danger" onclick="this.closest('tr').remove();recalc()">×</button></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <div class="totline mt12"><span>Base System Cost</span><strong id="t_base">₹0</strong></div>
</div>

<div class="card">
  <div class="sec-title">3. Tax, Charges & Subsidy</div>
  <div class="row">
    <label>GST Mode<select name="gst_mode" id="gst_mode">
      <?php foreach (['composite_8_9' => '8.9% Composite Solar GST', 'flat_5' => 'Flat 5%', 'flat_12' => 'Flat 12%', 'flat_18' => 'Flat 18%', 'custom' => 'Custom %', 'exempt' => 'Tax Exempt (0%)'] as $k => $v): ?>
      <option value="<?= $k ?>" <?= ($qt['gst_mode'] ?? $st['gst_mode'] ?? 'composite_8_9') === $k ? 'selected' : '' ?>><?= $v ?></option>
      <?php endforeach; ?>
    </select></label>
    <label>Custom GST %<input type="number" step="0.01" name="gst_rate" id="gst_rate" value="<?= $q('gst_rate', 8.9) ?>"></label>
  </div>
  <label class="chk" style="width:fit-content;margin-bottom:10px"><input type="checkbox" name="cgst_split" <?= ($qt['cgst_split'] ?? $st['cgst_split'] ?? 1) ? 'checked' : '' ?>> Show CGST/SGST split on PDF</label>
  <div class="row">
    <label>Meter / GEDA Charges<select name="meter_mode" id="meter_mode"><option value="included" <?= ($qt['meter_mode'] ?? 'included') === 'included' ? 'selected' : '' ?>>Included (₹0)</option><option value="extra" <?= ($qt['meter_mode'] ?? '') === 'extra' ? 'selected' : '' ?>>Extra</option></select></label>
    <label>Charge Amount (₹)<input type="number" step="0.01" name="meter_charge" id="meter_charge" value="<?= $q('meter_charge', '0') ?>"></label>
  </div>
  <label>Discount (₹)<?= $staff && $maxDisc > 0 ? ' <span class="muted">(max ' . $maxDisc . '% of base)</span>' : ($staff ? ' <span class="muted">(not allowed)</span>' : '') ?><input type="number" step="0.01" name="discount" id="discount" value="<?= $q('discount', '0') ?>" <?= $staff && $maxDisc <= 0 ? 'readonly' : '' ?>></label>
  <div class="sec-title">Subsidy</div>
  <div class="row" style="align-items:center">
    <label class="chk"><input type="checkbox" name="central_enabled" id="central_enabled" <?= ($qt['central_enabled'] ?? $sr['central_enabled'] ?? 0) ? 'checked' : '' ?>> Central / National Subsidy</label>
    <label>Central Override ₹ (0 = auto: <?= h((float)$sr['central_per_kw']) ?>×kW, cap <?= h((float)$sr['central_cap']) ?>)<input type="number" step="0.01" name="central_amt" id="central_amt" value="<?= $q('central_amt', '0') ?>"></label>
  </div>
  <div class="row" style="align-items:center">
    <label class="chk"><input type="checkbox" name="state_enabled" id="state_enabled" <?= ($qt['state_enabled'] ?? $sr['state_enabled'] ?? 0) ? 'checked' : '' ?>> State Govt Subsidy<?= $sr['state_name'] ? ' (' . h($sr['state_name']) . ')' : '' ?></label>
    <label>State Override ₹ (0 = auto slab)<input type="number" step="0.01" name="state_amt" id="state_amt" value="<?= $q('state_amt', '0') ?>"></label>
  </div>
  <div class="card flat" style="margin:10px 0 0;background:#f8fafc">
    <div class="totline"><span>Base Cost</span><span id="t_base2">₹0</span></div>
    <div class="totline"><span>GST <span class="small muted" id="t_gstnote"></span></span><span id="t_gst">₹0</span></div>
    <div class="totline"><span>Meter / GEDA Charges</span><span id="t_other">₹0</span></div>
    <div class="totline"><span>Discount</span><span id="t_disc">−₹0</span></div>
    <div class="totline big"><span>Grand Total</span><span id="t_grand">₹0</span></div>
    <div class="totline"><span>Central Subsidy</span><span id="t_central">−₹0</span></div>
    <div class="totline"><span>State Subsidy</span><span id="t_state">−₹0</span></div>
    <div class="totline big"><span>Net Cost After Subsidy</span><span id="t_net">₹0</span></div>
  </div>
</div>

<div class="card">
  <div class="sec-title">4. Sections to Show in Quotation (Checkboxes)</div>
  <div class="chk-grid">
    <?php foreach (['intro' => 'Company Intro', 'tech' => 'Technical & Scope', 'process' => 'Solar Process Image', 'depr' => 'Depreciation 40% WDV', 'photos' => 'Project Photos', 'reviews' => 'Customer Reviews', 'dos' => "Do's & Don'ts", 'branch' => 'Branch Contact', 'terms' => 'Terms & Conditions', 'docs' => 'Document Checklist', 'sign' => 'Signatures', 'central' => 'Show Central Subsidy', 'state' => 'Show State Subsidy'] as $k => $lbl): ?>
    <label class="chk"><input type="checkbox" name="chk_<?= $k ?>" <?= $chk($k, 1) ? 'checked' : '' ?>><?= h($lbl) ?></label>
    <?php endforeach; ?>
  </div>
  <div class="sec-title">Project Photos (3 per row on PDF) <span class="small muted" style="font-weight:500">— auto-switch Residential / Commercial-Industrial by mode</span></div>
  <div class="pgrid" id="photoGrid">
    <?php if ($customPhotos): foreach ($customPhotos as $p): $sel = in_array((string)$p['id'], $selPhotos, true); ?>
    <div class="ph <?= $sel ? 'sel' : '' ?>" data-grp="all" onclick="togglePhoto(this)">
      <img src="<?= photo_src($p) ?>" alt="">
      <input type="checkbox" class="photo-chk" value="<?= h($p['id']) ?>" <?= $sel ? 'checked' : '' ?> onclick="event.stopPropagation();this.closest('.ph').classList.toggle('sel',this.checked)">
      <div class="cap"><?= h($p['caption']) ?></div>
    </div>
    <?php endforeach; else: foreach ($allDef as $p): $sel = in_array((string)$p['id'], $selPhotos, true); ?>
    <div class="ph <?= $sel ? 'sel' : '' ?>" data-grp="<?= h($p['grp']) ?>" onclick="togglePhoto(this)">
      <img src="<?= photo_src($p) ?>" alt="">
      <input type="checkbox" class="photo-chk" value="<?= h($p['id']) ?>" <?= $sel ? 'checked' : '' ?> onclick="event.stopPropagation();this.closest('.ph').classList.toggle('sel',this.checked)">
      <div class="cap"><?= h($p['caption']) ?></div>
    </div>
    <?php endforeach; endif; ?>
  </div>
  <input type="hidden" name="photo_ids" id="photo_ids">
  <p class="small muted mt12">Manage photos in <a href="<?= url('app/settings.php?tab=photos') ?>">Settings → Photos</a>. Default solar images are used if none uploaded.</p>
</div>

<div class="card">
  <div class="sec-title">5. Status, Date & Options</div>
  <div class="row">
    <label>Status<select name="status">
      <?php foreach (['draft' => 'Draft', 'sent' => 'Sent', 'followup' => 'Follow-up', 'won' => 'Won', 'lost' => 'Lost'] as $k => $v): ?><option value="<?= $k ?>" <?= ($qt['status'] ?? 'draft') === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?>
    </select></label>
    <label>Follow-up Date<input type="date" name="followup_date" value="<?= $q('followup_date') ?>"></label>
  </div>
  <div class="row">
    <label>Quote Date<input type="date" name="quote_date" value="<?= $q('quote_date', date('Y-m-d')) ?>"></label>
    <label>Validity (Days)<input type="number" name="validity_days" value="<?= $q('validity_days', $st['validity_days'] ?? 7) ?>"></label>
  </div>
  <label>Internal Note<input name="internal_note" value="<?= $q('internal_note') ?>" placeholder="Client may increase to 4kW"></label>
</div>

<?php
$qText = fn($col) => $qt && trim((string)($qt[$col] ?? '')) !== '' ? $qt[$col] : '';
?>
<div class="card">
  <div class="sec-title">6. Text Blocks (Override for this Quote — leave blank to use Settings default)</div>
  <label>Vendor Scope of Work (one per line)<textarea name="q_scope_vendor" rows="4" placeholder="<?= h($st['scope_vendor'] ?? '') ?>"><?= h($qText('q_scope_vendor')) ?></textarea></label>
  <label>Customer Scope of Work (one per line)<textarea name="q_scope_customer" rows="3" placeholder="<?= h($st['scope_customer'] ?? '') ?>"><?= h($qText('q_scope_customer')) ?></textarea></label>
  <label>Payment Milestones (one per line)<textarea name="q_milestones" rows="3" placeholder="<?= h($st['milestones'] ?? '') ?>"><?= h($qText('q_milestones')) ?></textarea></label>
  <label>Terms & Conditions<textarea name="q_tnc" rows="4" placeholder="<?= h($st['tnc'] ?? '') ?>"><?= h($qText('q_tnc')) ?></textarea></label>
  <label>Do's & Don'ts<textarea name="q_dos" rows="3" placeholder="<?= h($st['dos_text'] ?? '') ?>"><?= h($qText('q_dos')) ?></textarea></label>
  <p class="small muted mb0">Useful for Custom quotes (pumps, street lights, battery) so rooftop/net-meter text is not printed.</p>
</div>

<button class="btn primary block" style="font-size:1rem;padding:14px"><?= $id ? 'Update Quotation' : 'Save Quotation →' ?></button>
</form>

<!-- Add item modal -->
<div class="modal-bg" id="itemModal">
  <div class="modal">
    <div class="modal-h"><h2 class="mt0 mb0">Add Item</h2><button type="button" class="x-btn" onclick="closeItemModal()">×</button></div>
    <div class="item-add">
      <label class="full">Category<select id="m_cat" onchange="fillProducts()"><option value="">All Categories</option><?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>"><?= h($c['name']) ?></option><?php endforeach; ?></select></label>
      <label class="full">Product / Brand<select id="m_prod" onchange="fillFromProduct()"><option value="">— Custom / One-off item —</option></select></label>
      <label>Description<input id="m_desc" placeholder="Solar Panel"></label>
      <label>Spec / Wattage<input id="m_spec" placeholder="540W Mono PERC"></label>
      <label>Brand / Make<input id="m_brand"></label>
      <label>Warranty<input id="m_warranty"></label>
      <label>Qty<input id="m_qty" type="number" step="0.01" value="1"></label>
      <label>Unit<select id="m_unit"><?php foreach (['Nos','Watt','kW','Set','Lot','Meter','SqFt','Hour'] as $u): ?><option><?= $u ?></option><?php endforeach; ?></select></label>
      <label class="full">Rate (₹)<input id="m_rate" type="number" step="0.01" value="0"></label>
    </div>
    <div class="btn-row mt12">
      <button type="button" class="btn primary" style="flex:1" onclick="addItemRow()">＋ Add & Add Next</button>
      <button type="button" class="btn acc" style="flex:1" onclick="addItemRow();closeItemModal()">✓ Add & Close</button>
    </div>
  </div>
</div>

<script>
const PRODUCTS = <?= js($products) ?>;
const KITS = <?= js($kitData) ?>;
const CALC = {
  central_per_kw: <?= (float)$sr['central_per_kw'] ?>, central_cap: <?= (float)$sr['central_cap'] ?>,
  state_slabs: <?= js($slabs) ?>, max_disc_pct: <?= $maxDisc ?>, is_staff: <?= $staff ? 'true' : 'false' ?>
};
</script>
<?php render_footer('new'); ?>
