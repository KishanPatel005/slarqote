<?php
require_once __DIR__ . '/../auth.php';
require_super();
$rows = all("SELECT t.*,
  (SELECT COUNT(*) FROM quotes q WHERE q.tenant_id=t.id) AS qcnt,
  (SELECT last_login FROM users u WHERE u.tenant_id=t.id AND u.role='admin' ORDER BY last_login DESC LIMIT 1) AS last_login,
  (SELECT COUNT(*) FROM users u WHERE u.tenant_id=t.id) AS ucnt
  FROM tenants t ORDER BY t.id DESC");
?><!DOCTYPE html><html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Super Admin — SolarQuot</title>
<link rel="stylesheet" href="<?= url('assets/css/app.css') ?>"></head><body>
<header class="topbar"><div class="t"><span>☀</span><span>Creative Web Crafters — Admin</span></div>
<div class="flex" style="gap:6px"><span class="tb-link">Super</span><a class="tb-link" href="<?= url('logout.php') ?>">Logout</a></div></header>
<main class="wrap">
<?php flash_out(); ?>
<div class="page-head"><h1>Client Accounts</h1><a class="btn primary" href="<?= url('super/client-form.php') ?>">＋ New Client</a></div>
<div class="grid g4 mb12">
  <div class="stat"><div class="n"><?= count($rows) ?></div><div class="l">Total Clients</div></div>
  <div class="stat"><div class="n"><?= count(array_filter($rows, fn($r) => $r['account_type'] === 'active')) ?></div><div class="l">Active Paid</div></div>
  <div class="stat"><div class="n"><?= count(array_filter($rows, fn($r) => $r['account_type'] === 'trial')) ?></div><div class="l">Trial</div></div>
  <div class="stat"><div class="n"><?= array_sum(array_column($rows, 'qcnt')) ?></div><div class="l">Total Quotes</div></div>
</div>
<?php foreach ($rows as $r):
  $expired = $r['account_type'] === 'trial' && $r['trial_expiry'] && $r['trial_expiry'] < date('Y-m-d');
?>
<div class="card">
  <div class="flex between wrapx" style="gap:8px">
    <div>
      <h2 style="margin-bottom:2px"><?= h($r['name']) ?></h2>
      <div class="small muted"><?= h($r['owner_name']) ?> · <?= h($r['email']) ?> · <?= h($r['mobile']) ?></div>
    </div>
    <div class="flex" style="gap:6px;flex-wrap:wrap">
      <span class="badge b-<?= $r['account_type'] ?>"><?= h($r['account_type']) ?></span>
      <span class="badge b-<?= $expired ? 'suspended' : $r['status'] ?>"><?= $expired ? 'expired' : h($r['status']) ?></span>
    </div>
  </div>
  <div class="grid g4 mt12">
    <div class="stat"><div class="n"><?= (int)$r['qcnt'] ?></div><div class="l">Quotations</div></div>
    <div class="stat"><div class="n"><?= (int)$r['ucnt'] ?></div><div class="l">Users</div></div>
    <div class="stat"><div class="n" style="font-size:.95rem"><?= $r['trial_expiry'] ? h(date('d M Y', strtotime($r['trial_expiry']))) : ($r['account_type'] === 'active' ? 'Paid' : '—') ?></div><div class="l"><?= $r['account_type'] === 'trial' ? 'Trial Expiry' : 'Plan' ?></div></div>
    <div class="stat"><div class="n" style="font-size:.85rem"><?= $r['last_login'] ? h(date('d M Y, H:i', strtotime($r['last_login']))) : 'Never' ?></div><div class="l">Last Login</div></div>
  </div>
  <div class="btn-row mt12">
    <a class="btn sm" href="<?= url('super/client-form.php?id=' . $r['id']) ?>">Edit</a>
    <?php if ($r['account_type'] === 'trial'): ?>
      <form method="post" action="<?= url('super/action.php') ?>" class="fix"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>"><input type="hidden" name="act" value="extend"><button class="btn sm">Extend Trial +7d</button></form>
      <form method="post" action="<?= url('super/action.php') ?>" class="fix"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>"><input type="hidden" name="act" value="upgrade"><button class="btn sm ok">Upgrade → Active</button></form>
    <?php else: ?>
      <form method="post" action="<?= url('super/action.php') ?>" class="fix"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>"><input type="hidden" name="act" value="downgrade"><button class="btn sm">Switch → Trial</button></form>
    <?php endif; ?>
    <?php if ($r['status'] === 'active'): ?>
      <form method="post" action="<?= url('super/action.php') ?>" class="fix" onsubmit="return confirm('Suspend this account?')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>"><input type="hidden" name="act" value="suspend"><button class="btn sm danger">Suspend</button></form>
    <?php else: ?>
      <form method="post" action="<?= url('super/action.php') ?>" class="fix"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>"><input type="hidden" name="act" value="unsuspend"><button class="btn sm ok">Unsuspend</button></form>
    <?php endif; ?>
    <form method="post" action="<?= url('super/action.php') ?>" class="fix" onsubmit="return confirm('Reset client admin password?')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>"><input type="hidden" name="act" value="reset"><button class="btn sm">Reset Password</button></form>
  </div>
</div>
<?php endforeach; ?>
<?php if (!$rows): ?><div class="card center muted">No clients yet. Create your first client.</div><?php endif; ?>
</main></body></html>
