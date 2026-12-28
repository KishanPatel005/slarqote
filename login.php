<?php
require_once __DIR__ . '/auth.php';
csrf_check();
if (current_user()) redirect(is_super() ? url('super/index.php') : url('app/dashboard.php'));
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(post('email'));
    $pass = post('password');
    $u = one("SELECT * FROM users WHERE email=? AND status=1", [$email]);
    if ($u && password_verify($pass, $u['password_hash'])) {
        if ($u['role'] !== 'super') {
            $t = one("SELECT * FROM tenants WHERE id=?", [$u['tenant_id']]);
            if (!$t || $t['status'] !== 'active') { $err = 'Account is suspended. Contact administrator.'; }
        }
        if ($err === '') { login_user($u); redirect($u['role'] === 'super' ? url('super/index.php') : url('app/dashboard.php')); }
    } else {
        $err = 'Invalid email or password.';
    }
}
?><!DOCTYPE html><html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="theme-color" content="#0f766e"><link rel="manifest" href="<?= url('manifest.json') ?>">
<title>Login — SolarQuot</title><link rel="stylesheet" href="<?= url('assets/css/app.css') ?>"></head>
<body class="auth-body">
<div class="auth-card">
  <div class="brand-mark">☀</div>
  <h1>SolarQuot</h1>
  <p class="muted">Solar Quotation Maker</p>
  <?php if ($err): ?><div class="flash err"><?= h($err) ?></div><?php endif; ?>
  <?php flash_out(); ?>
  <form method="post" class="form">
    <?= csrf_field() ?>
    <label>Email<input type="email" name="email" required autocomplete="username" value="<?= old('email') ?>"></label>
    <label>Password<input type="password" name="password" required autocomplete="current-password"></label>
    <button class="btn primary block">Login</button>
  </form>
  <p class="center small"><a href="<?= url('forgot-password.php') ?>">Forgot password?</a></p>
</div>
</body></html>
