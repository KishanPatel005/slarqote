<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../layout.php';
require_tenant();
$t = tenant_row(tid());
$st = settings_row(tid());
$pf = profile_row(tid());
$stats = [
    'total' => (int)val("SELECT COUNT(*) FROM quotes WHERE tenant_id=?", [tid()]),
    'month' => (int)val("SELECT COUNT(*) FROM quotes WHERE tenant_id=? AND MONTH(created_at)=MONTH(NOW()) AND YEAR(created_at)=YEAR(NOW())", [tid()]),
    'won' => (int)val("SELECT COUNT(*) FROM quotes WHERE tenant_id=? AND status='won'", [tid()]),
    'follow' => (int)val("SELECT COUNT(*) FROM quotes WHERE tenant_id=? AND status='followup'", [tid()]),
];
$recent = all("SELECT * FROM quotes WHERE tenant_id=? ORDER BY id DESC LIMIT 5", [tid()]);
$warn = $t['account_type'] === 'trial' ? (($t['trial_expiry'] && $t['trial_expiry'] < date('Y-m-d')) ? 'Your trial has expired. Contact administrator.' : ($t['quote_limit'] > 0 && $stats['total'] >= $t['quote_limit'] ? 'Trial quotation limit reached.' : '')) : '';
render_header('Dashboard', 'home');
if ($warn): ?><div class="flash err"><?= h($warn) ?></div><?php endif; ?>
<?php if (!$st['onboarding_done'] && is_admin()): ?>
<div class="card" style="background:linear-gradient(135deg,#fffbeb,#fef3c7);border-color:#fde68a">
  <h2>👋 Welcome, <?= h(current_user()['name']) ?>!</h2>
  <p class="small" style="margin:.3rem 0 12px">Complete your 3-step setup (company branding, bank details, proposal defaults) before creating your first quotation.</p>
  <a class="btn primary" href="<?= url('app/onboarding.php') ?>">Start Setup →</a>
</div>
<?php endif; ?>
<div class="page-head"><h1>Dashboard</h1>
  <a class="btn primary" href="<?= url('app/quotes/form.php') ?>">＋ New Quotation</a></div>
<div class="grid g4 mb12">
  <div class="stat"><div class="n"><?= $stats['total'] ?></div><div class="l">Total Quotes</div></div>
  <div class="stat"><div class="n"><?= $stats['month'] ?></div><div class="l">This Month</div></div>
  <div class="stat"><div class="n"><?= $stats['follow'] ?></div><div class="l">Follow-ups</div></div>
  <div class="stat"><div class="n"><?= $stats['won'] ?></div><div class="l">Won</div></div>
</div>
<?php if ($t['account_type'] === 'trial'): ?>
<div class="card flat small">
  <strong>Trial:</strong> <?= (int)$stats['total'] ?> / <?= (int)$t['quote_limit'] ?: '∞' ?> quotes used
  <?php if ($t['trial_expiry']): ?> · Expires <?= h(date('d M Y', strtotime($t['trial_expiry']))) ?><?php endif; ?>
</div>
<?php endif; ?>
<div class="sec-title">Recent Quotations</div>
<?php if (!$recent): ?><div class="card center muted">No quotations yet. <a href="<?= url('app/quotes/form.php') ?>">Create your first →</a></div><?php endif; ?>
<?php foreach ($recent as $r): ?>
<a class="card flat" style="display:block;color:inherit" href="<?= url('app/quotes/view.php?id=' . $r['id']) ?>">
  <div class="flex between wrapx">
    <div><strong><?= h($r['customer_name'] ?: 'Untitled') ?></strong>
      <div class="small muted"><?= h($r['offer_no']) ?> · <?= h(ucfirst($r['mode'])) ?><?= $r['system_kw'] > 0 ? ' · ' . h((float)$r['system_kw']) . ' kW' : '' ?> · <?= h(date('d M Y', strtotime($r['created_at']))) ?></div></div>
    <div style="text-align:right"><div><strong><?= money($r['net_cost']) ?></strong></div>
      <span class="badge b-<?= h($r['status']) ?>"><?= h($r['status']) ?></span></div>
  </div>
</a>
<?php endforeach; ?>
<?php render_footer('home'); ?>
