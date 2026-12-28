<?php
require_once __DIR__ . '/../../auth.php';
require_tenant();
csrf_check();
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') redirect(url('app/quotes/form.php'));
$u = current_user();
$id = (int)post('id', 0);
$existing = $id ? one("SELECT * FROM quotes WHERE id=? AND tenant_id=?", [$id, tid()]) : null;
if ($id && !$existing) { flash('Quotation not found', 'err'); redirect(url('app/quotes/list.php')); }
if (!$existing) {
    $block = check_account($u);
    if ($block) { flash($block, 'err'); redirect(url('app/dashboard.php')); }
}
$st = settings_row(tid()); $sr = subsidy_row(tid());

$itemsIn = inp('items', []);
$items = [];
$base = 0;
foreach ($itemsIn as $it) {
    $qty = (float)($it['qty'] ?? 0);
    $rate = (float)($it['rate'] ?? 0);
    $desc = trim((string)($it['description'] ?? ''));
    if ($desc === '' && $rate == 0) continue;
    $amt = round($qty * $rate);
    $base += $amt;
    $items[] = ['description' => $desc, 'spec' => trim((string)($it['spec'] ?? '')), 'qty' => $qty, 'unit' => trim((string)($it['unit'] ?? 'Nos')) ?: 'Nos', 'brand' => trim((string)($it['brand'] ?? '')), 'warranty' => trim((string)($it['warranty'] ?? '')), 'rate' => $rate, 'amount' => $amt];
}
$base = round($base);
$discount = round(num(inp('discount', 0)));
if ($u['role'] === 'staff') {
    $maxPct = (float)($u['max_discount_pct'] ?? 0);
    $maxAmt = round($base * $maxPct / 100);
    if ($discount > $maxAmt) $discount = $maxAmt;
}
$kw = num(inp('system_kw', 0));
$calc = calc_quote([
    'base' => $base, 'gst_mode' => post('gst_mode', 'composite_8_9'), 'gst_rate' => num(post('gst_rate', 0)),
    'meter_mode' => post('meter_mode', 'included'), 'meter_charge' => num(post('meter_charge', 0)),
    'discount' => $discount, 'kw' => $kw,
    'central_enabled' => post('central_enabled') ? 1 : 0, 'central_amt' => post('central_amt') !== '' ? num(post('central_amt')) : null,
    'central_per_kw' => $sr['central_per_kw'] ?? 0, 'central_cap' => $sr['central_cap'] ?? 0,
    'state_enabled' => post('state_enabled') ? 1 : 0, 'state_amt' => post('state_amt') !== '' ? num(post('state_amt')) : null,
    'state_slabs' => $sr['state_slabs'] ?? '[]',
]);

$data = [
    'tenant_id' => tid(), 'mode' => post('mode', 'residential'),
    'customer_name' => post('customer_name'), 'mobile' => post('mobile'), 'city_site' => post('city_site'), 'bill_ref' => post('bill_ref'),
    'customer_gstin' => strtoupper(post('customer_gstin')),
    'q_scope_vendor' => post('q_scope_vendor'), 'q_scope_customer' => post('q_scope_customer'),
    'q_milestones' => post('q_milestones'), 'q_tnc' => post('q_tnc'), 'q_dos' => post('q_dos'),
    'system_kw' => $kw, 'panel_count' => (int)post('panel_count', 0), 'cleaning_freq' => post('cleaning_freq'), 'cleaning_rate' => num(post('cleaning_rate', 0)),
    'avg_bill' => num(post('avg_bill', 0)), 'annual_saving' => num(post('annual_saving', 0)),
    'status' => post('status', 'draft'), 'followup_date' => post('followup_date') ?: null, 'internal_note' => post('internal_note'),
    'quote_date' => post('quote_date') ?: date('Y-m-d'), 'validity_days' => max(1, (int)post('validity_days', 7)),
    'gst_mode' => $calc['gst_mode'], 'gst_rate' => $calc['gst_rate'], 'cgst_split' => post('cgst_split') ? 1 : 0,
    'meter_mode' => $calc['meter_mode'], 'meter_charge' => num(post('meter_charge', 0)), 'discount' => $discount,
    'central_enabled' => post('central_enabled') ? 1 : 0, 'central_amt' => $calc['central'],
    'state_enabled' => post('state_enabled') ? 1 : 0, 'state_amt' => $calc['state'],
    'base_cost' => $calc['base'], 'gst_amt' => $calc['gst'], 'other_amt' => $calc['other'], 'grand_total' => $calc['grand'], 'net_cost' => $calc['net'],
    'photo_ids' => post('photo_ids'),
    'updated_at' => now(), 'created_by' => $u['id'],
];
foreach (['intro', 'tech', 'process', 'depr', 'photos', 'reviews', 'dos', 'branch', 'terms', 'docs', 'sign', 'central', 'state'] as $k) {
    $data['chk_' . $k] = post('chk_' . $k) ? 1 : 0;
}
if ($existing) {
    update('quotes', $data, 'id=? AND tenant_id=?', [$id, tid()]);
    $qid = $id;
    del('quote_items', 'quote_id=?', [$qid]);
} else {
    $data['offer_no'] = next_offer_no(tid(), $st['prefix'] ?? 'SQ');
    $data['version'] = 1;
    $data['parent_id'] = 0;
    $data['share_token'] = bin2hex(random_bytes(16));
    $data['created_at'] = now();
    $qid = insert('quotes', $data);
}
foreach ($items as $i => $it) {
    $it['quote_id'] = $qid;
    $it['sr'] = $i + 1;
    insert('quote_items', $it);
}
flash('Quotation saved: ' . (!empty($existing) ? $existing['offer_no'] : $data['offer_no']));
redirect(url('app/quotes/view.php?id=' . $qid));
