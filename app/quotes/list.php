<?php
require_once __DIR__ . '/../../auth.php';
require_once __DIR__ . '/../../layout.php';
require_tenant();
$w = "tenant_id=?"; $p = [tid()];
$s = get('s'); if ($s !== '') { $w .= " AND (customer_name LIKE ? OR mobile LIKE ? OR offer_no LIKE ? OR city_site LIKE ?)"; $p = array_merge($p, ["%$s%", "%$s%", "%$s%", "%$s%"]); }
$mode = get('mode'); if ($mode !== '') { $w .= " AND mode=?"; $p[] = $mode; }
$st = get('status'); if ($st !== '') { $w .= " AND status=?"; $p[] = $st; }
$df = get('df'); if ($df !== '') { $w .= " AND DATE(created_at)>=?"; $p[] = $df; }
$dt = get('dt'); if ($dt !== '') { $w .= " AND DATE(created_at)<=?"; $p[] = $dt; }
$rows = all("SELECT * FROM quotes WHERE $w ORDER BY id DESC LIMIT 200", $p);
render_header('Quotations', 'quotes');
?>
<div class="page-head"><h1>Quotations</h1><a class="btn primary" href="<?= url('app/quotes/form.php') ?>">＋ New</a></div>
<div class="card flat"><form method="get" class="form">
  <label>Search (customer / mobile / offer no / city)<input name="s" value="<?= h($s) ?>"></label>
  <div class="row">
    <label>Mode<select name="mode"><option value="">All</option><?php foreach (['residential' => 'Residential', 'cleaning' => 'Cleaning & AMC', 'commercial' => 'Commercial', 'custom' => 'Custom'] as $k => $v): ?><option value="<?= $k ?>" <?= $mode === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select></label>
    <label>Status<select name="status"><option value="">All</option><?php foreach (['draft' => 'Draft', 'sent' => 'Sent', 'followup' => 'Follow-up', 'won' => 'Won', 'lost' => 'Lost'] as $k => $v): ?><option value="<?= $k ?>" <?= $st === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select></label>
  </div>
  <div class="row"><label>From<input type="date" name="df" value="<?= h($df) ?>"></label><label>To<input type="date" name="dt" value="<?= h($dt) ?>"></label></div>
  <div class="btn-row"><button class="btn primary">Filter</button><a class="btn" href="<?= url('app/quotes/list.php') ?>">Reset</a></div>
</form></div>
<div class="qcards">
<?php foreach ($rows as $r): ?>
  <div class="qcard">
    <div class="qcard-top">
      <div class="qcard-no"><?= h($r['offer_no']) ?><?= $r['version'] > 1 ? ' <span class="badge b-followup">v' . (int)$r['version'] . '</span>' : '' ?></div>
      <span class="badge b-<?= h($r['status']) ?>"><?= h($r['status']) ?></span>
    </div>
    <div class="qcard-name"><?= h($r['customer_name'] ?: '—') ?></div>
    <?php if ($r['mobile']): ?><div class="qcard-meta"><?= h($r['mobile']) ?></div><?php endif; ?>
    <div class="qcard-meta"><?= h(ucfirst($r['mode'])) ?><?= $r['system_kw'] > 0 ? ' · ' . h((float)$r['system_kw']) . ' kW' : '' ?> · <?= h(date('d M Y', strtotime($r['created_at']))) ?></div>
    <div class="qcard-amt"><?= money($r['net_cost']) ?></div>
    <div class="qcard-acts">
      <a class="btn sm acc" href="<?= url('app/print.php?id=' . $r['id'] . '&autopdf=1') ?>" target="_blank">⬇ PDF</a>
      <a class="btn sm" href="<?= url('app/quotes/view.php?id=' . $r['id']) ?>">View</a>
      <a class="btn sm" href="<?= url('app/quotes/form.php?id=' . $r['id']) ?>">Edit</a>
    </div>
  </div>
<?php endforeach; ?>
<?php if (!$rows): ?><div class="card center muted">No quotations found.</div><?php endif; ?>
</div>
<div class="card tbl-desktop"><div class="tbl-wrap"><table class="tbl">
<thead><tr><th>Offer No</th><th>Customer</th><th>Mode</th><th>Net Cost</th><th>Status</th><th>Date</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $r): ?>
<tr>
  <td><strong><?= h($r['offer_no']) ?></strong><?= $r['version'] > 1 ? ' <span class="badge b-followup">v' . (int)$r['version'] . '</span>' : '' ?></td>
  <td><?= h($r['customer_name']) ?><br><span class="small muted"><?= h($r['mobile']) ?></span></td>
  <td><span class="small"><?= h(ucfirst($r['mode'])) ?></span><?= $r['system_kw'] > 0 ? '<br><span class="small muted">' . h((float)$r['system_kw']) . ' kW</span>' : '' ?></td>
  <td><strong><?= money($r['net_cost']) ?></strong></td>
  <td><span class="badge b-<?= h($r['status']) ?>"><?= h($r['status']) ?></span></td>
  <td class="small muted"><?= h(date('d M Y', strtotime($r['created_at']))) ?></td>
  <td><div class="btn-row"><a class="btn sm acc" href="<?= url('app/print.php?id=' . $r['id'] . '&autopdf=1') ?>" target="_blank" title="Download PDF">⬇ PDF</a><a class="btn sm" href="<?= url('app/quotes/view.php?id=' . $r['id']) ?>">View</a><a class="btn sm" href="<?= url('app/quotes/form.php?id=' . $r['id']) ?>">Edit</a></div></td>
</tr>
<?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="7" class="center muted">No quotations found.</td></tr><?php endif; ?>
</tbody></table></div></div>
<?php render_footer('quotes'); ?>
