<?php
require_once __DIR__ . '/../../auth.php';
require_once __DIR__ . '/../../layout.php';
require_tenant();
$id = (int)get('id');
$qt = one("SELECT * FROM quotes WHERE id=? AND tenant_id=?", [$id, tid()]);
if (!$qt) { flash('Quotation not found', 'err'); redirect(url('app/quotes/list.php')); }
$items = all("SELECT * FROM quote_items WHERE quote_id=? ORDER BY sr, id", [$id]);
$pf = profile_row(tid()); $t = tenant_row(tid());
csrf_check();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('act') === 'status') {
    update('quotes', ['status' => post('status', 'draft'), 'followup_date' => post('followup_date') ?: null, 'internal_note' => post('internal_note')], 'id=? AND tenant_id=?', [$id, tid()]);
    flash('Status updated.');
    redirect(url('app/quotes/view.php?id=' . $id));
}
$waMsg = "Hello " . ($qt['customer_name'] ?: 'Sir/Madam') . ",\nYour solar quotation " . $qt['offer_no'] . ($qt['system_kw'] > 0 ? " for " . (float)$qt['system_kw'] . " kW" : "") . " is ready.\nGrand Total: " . money($qt['grand_total']) . "\nNet Cost After Subsidy: " . money($qt['net_cost']) . "\nView PDF: " . full_url('app/print.php?id=' . $qt['id'] . '&token=' . $qt['share_token']);
$waNum = preg_replace('/\D/', '', $qt['mobile']);
if (strlen($waNum) === 10) $waNum = '91' . $waNum;
$waLink = 'https://wa.me/' . $waNum . '?text=' . rawurlencode($waMsg);
render_header('Quotation ' . $qt['offer_no'], 'quotes');
?>
<div class="page-head">
  <div><h1><?= h($qt['offer_no']) ?> <?= $qt['version'] > 1 ? '<span class="badge b-followup">v' . (int)$qt['version'] . '</span>' : '' ?></h1>
    <div class="small muted"><?= h(date('d M Y', strtotime($qt['quote_date'] ?: $qt['created_at']))) ?> · <?= h(ucfirst($qt['mode'])) ?></div></div>
  <span class="badge b-<?= h($qt['status']) ?>"><?= h($qt['status']) ?></span>
</div>
<div class="card">
  <div class="grid g2">
    <div><div class="small muted">Customer</div><strong><?= h($qt['customer_name']) ?></strong><div class="small"><?= h($qt['mobile']) ?></div><div class="small muted"><?= h($qt['city_site']) ?></div></div>
    <div style="text-align:right"><div class="small muted">Net Cost After Subsidy</div><strong style="font-size:1.3rem;color:var(--p3)"><?= money($qt['net_cost']) ?></strong></div>
  </div>
  <?php if ($qt['system_kw'] > 0 || $qt['panel_count'] > 0): ?>
  <div class="small muted mt12"><?= $qt['system_kw'] > 0 ? 'System: ' . h((float)$qt['system_kw']) . ' kW' : '' ?><?= $qt['panel_count'] > 0 ? ' · Panels: ' . (int)$qt['panel_count'] : '' ?><?= $qt['cleaning_freq'] ? ' · ' . h($qt['cleaning_freq']) : '' ?></div>
  <?php endif; ?>
</div>
<div class="card">
  <div class="sec-title">Commercials</div>
  <div class="totline"><span>Base Cost</span><span><?= money($qt['base_cost']) ?></span></div>
  <div class="totline"><span><?= h(gst_label($qt['gst_mode'], $qt['gst_rate'])) ?></span><span><?= money($qt['gst_amt']) ?></span></div>
  <div class="totline"><span>Meter / GEDA</span><span><?= $qt['meter_mode'] === 'included' ? 'Included' : money($qt['other_amt']) ?></span></div>
  <?php if ($qt['discount'] > 0): ?><div class="totline"><span>Discount</span><span>−<?= money($qt['discount']) ?></span></div><?php endif; ?>
  <div class="totline big"><span>Grand Total</span><span><?= money($qt['grand_total']) ?></span></div>
  <?php if ($qt['central_enabled'] && $qt['central_amt'] > 0): ?><div class="totline"><span>Central Subsidy</span><span>−<?= money($qt['central_amt']) ?></span></div><?php endif; ?>
  <?php if ($qt['state_enabled'] && $qt['state_amt'] > 0): ?><div class="totline"><span>State Subsidy</span><span>−<?= money($qt['state_amt']) ?></span></div><?php endif; ?>
  <?php if (($qt['central_enabled'] ? $qt['central_amt'] : 0) + ($qt['state_enabled'] ? $qt['state_amt'] : 0) > 0): ?>
  <div class="totline big"><span>Net Cost</span><span><?= money($qt['net_cost']) ?></span></div>
  <?php endif; ?>
</div>
<div class="card">
  <div class="sec-title">Items (<?= count($items) ?>)</div>
  <div class="tbl-wrap"><table class="tbl"><thead><tr><th>#</th><th>Item</th><th>Spec</th><th>Qty</th><th>Brand</th><th>Rate</th><th>Amount</th></tr></thead><tbody>
  <?php foreach ($items as $i => $it): ?>
  <tr><td><?= $i + 1 ?></td><td><strong><?= h($it['description']) ?></strong><?= $it['warranty'] ? '<br><span class="small muted">' . h($it['warranty']) . '</span>' : '' ?></td><td class="small"><?= h($it['spec']) ?></td><td><?= h((float)$it['qty']) ?> <?= h($it['unit']) ?></td><td class="small"><?= h($it['brand']) ?></td><td><?= money($it['rate']) ?></td><td><strong><?= money($it['amount']) ?></strong></td></tr>
  <?php endforeach; ?>
  </tbody></table></div>
</div>
<div class="card">
  <div class="btn-row">
    <a class="btn acc" href="<?= url('app/print.php?id=' . $id . '&autopdf=1') ?>" target="_blank">⬇ Download PDF</a>
    <a class="btn primary" href="<?= url('app/print.php?id=' . $id) ?>" target="_blank">🖨 Print / Preview</a>
    <a class="btn acc" href="<?= h($waLink) ?>" target="_blank">📲 WhatsApp Share</a>
    <a class="btn" href="<?= url('app/quotes/form.php?id=' . $id) ?>">✏ Edit</a>
    <form method="post" action="<?= url('app/quotes/action.php') ?>" class="fix"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="act" value="duplicate"><button class="btn">📋 Duplicate / Revise</button></form>
    <?php if (is_admin()): ?><form method="post" action="<?= url('app/quotes/action.php') ?>" class="fix" onsubmit="return confirm('Delete this quotation?')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="act" value="delete"><button class="btn danger">🗑 Delete</button></form><?php endif; ?>
  </div>
  <div class="small muted mt12" style="word-break:break-all">Public link: <a href="<?= url('app/print.php?id=' . $id . '&token=' . $qt['share_token']) ?>" target="_blank"><?= h(full_url('app/print.php?id=' . $id . '&token=' . $qt['share_token'])) ?></a></div>
</div>
<div class="card">
  <div class="sec-title">Status & Follow-up</div>
  <form method="post" class="form"><?= csrf_field() ?><input type="hidden" name="act" value="status">
    <div class="row">
      <label>Status<select name="status"><?php foreach (['draft' => 'Draft', 'sent' => 'Sent', 'followup' => 'Follow-up', 'won' => 'Won', 'lost' => 'Lost'] as $k => $v): ?><option value="<?= $k ?>" <?= $qt['status'] === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select></label>
      <label>Follow-up Date<input type="date" name="followup_date" value="<?= h($qt['followup_date']) ?>"></label>
    </div>
    <label>Internal Note<input name="internal_note" value="<?= h($qt['internal_note']) ?>"></label>
    <button class="btn primary">Update Status</button>
  </form>
</div>
<?php render_footer('quotes'); ?>
