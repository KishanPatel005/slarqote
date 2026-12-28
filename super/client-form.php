<?php
require_once __DIR__ . '/../auth.php';
require_super();
csrf_check();
$id = (int)get('id', 0);
$t = $id ? one("SELECT * FROM tenants WHERE id=?", [$id]) : null;
$admin = $id ? one("SELECT * FROM users WHERE tenant_id=? AND role='admin' ORDER BY id LIMIT 1", [$id]) : null;
if ($id && !$t) { flash('Client not found', 'err'); redirect(url('super/index.php')); }
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $d = [
        'name' => post('name'), 'owner_name' => post('owner_name'), 'email' => strtolower(post('email')), 'mobile' => post('mobile'),
        'account_type' => post('account_type', 'trial') === 'active' ? 'active' : 'trial',
        'trial_expiry' => post('trial_expiry') ?: null, 'quote_limit' => (int)post('quote_limit', 10),
        'status' => post('status', 'active') === 'suspended' ? 'suspended' : 'active',
    ];
    $email = strtolower(post('email'));
    $pass = post('password');
    if ($d['name'] === '' || $email === '') $err = 'Company name and email required.';
    else {
        $dup = one("SELECT id FROM users WHERE email=? AND (tenant_id IS NULL OR tenant_id<>?)", [$email, $id ?: 0]);
        if ($dup) $err = 'Email already in use.';
    }
    if ($err === '') {
        if ($id) {
            update('tenants', $d, 'id=?', [$id]);
            $u = ['name' => $d['owner_name'], 'email' => $email, 'mobile' => $d['mobile']];
            if ($pass !== '') $u['password_hash'] = password_hash($pass, PASSWORD_DEFAULT);
            if ($admin) update('users', $u, 'id=?', [$admin['id']]);
            else insert('users', $u + ['tenant_id' => $id, 'password_hash' => password_hash($pass ?: '123456', PASSWORD_DEFAULT), 'role' => 'admin', 'status' => 1, 'created_at' => now()]);
            flash('Client updated.');
        } else {
            if ($pass === '') $err = 'Temporary password required.';
            else {
                $d['created_at'] = now();
                $nid = insert('tenants', $d);
                insert('users', ['tenant_id' => $nid, 'name' => $d['owner_name'], 'email' => $email, 'mobile' => $d['mobile'], 'password_hash' => password_hash($pass, PASSWORD_DEFAULT), 'role' => 'admin', 'status' => 1, 'created_at' => now()]);
                ensure_tenant_rows($nid);
                flash('Client created. Login: ' . $email . ' / ' . $pass);
            }
        }
        if ($err === '') redirect(url('super/index.php'));
    }
}
$v = fn($k, $d = '') => h($_POST[$k] ?? ($t[$k] ?? $d));
?><!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= $id ? 'Edit' : 'New' ?> Client</title><link rel="stylesheet" href="<?= url('assets/css/app.css') ?>"></head><body>
<header class="topbar"><div class="t"><span>☀</span><span><?= $id ? 'Edit Client' : 'New Client' ?></span></div><a class="tb-link" href="<?= url('super/index.php') ?>">← Back</a></header>
<main class="wrap" style="padding-bottom:30px">
<?php if ($err): ?><div class="flash err"><?= h($err) ?></div><?php endif; ?>
<div class="card">
<form method="post" class="form"><?= csrf_field() ?>
  <label>Company Name<input name="name" required value="<?= $v('name') ?>"></label>
  <label>Owner Name<input name="owner_name" value="<?= $v('owner_name') ?>"></label>
  <div class="row"><label>Email<input type="email" name="email" required value="<?= $v('email') ?>"></label>
  <label>Mobile Number<input name="mobile" value="<?= $v('mobile') ?>"></label></div>
  <div class="row">
    <label>Account Type<select name="account_type">
      <option value="trial" <?= $v('account_type', 'trial') === 'trial' ? 'selected' : '' ?>>Trial</option>
      <option value="active" <?= $v('account_type') === 'active' ? 'selected' : '' ?>>Active (Paid)</option>
    </select></label>
    <label>Status<select name="status">
      <option value="active" <?= $v('status', 'active') === 'active' ? 'selected' : '' ?>>Active</option>
      <option value="suspended" <?= $v('status') === 'suspended' ? 'selected' : '' ?>>Suspended</option>
    </select></label>
  </div>
  <div class="row">
    <label>Trial Expiry Date<input type="date" name="trial_expiry" value="<?= $v('trial_expiry') ?>"></label>
    <label>Max Quotations (Trial, 0=unlimited)<input type="number" name="quote_limit" value="<?= $v('quote_limit', '10') ?>"></label>
  </div>
  <label><?= $id ? 'New Password (leave blank to keep)' : 'Temporary Password' ?><input name="password" <?= $id ? '' : 'required' ?> minlength="6"></label>
  <button class="btn primary block"><?= $id ? 'Save Changes' : 'Create Client' ?></button>
</form>
</div></main></body></html>
