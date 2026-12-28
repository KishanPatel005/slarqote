<?php
require_once __DIR__ . '/auth.php';
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
$err = '';
$k = get('k');
if ($k === '' || !hash_equals(DEMO_KEY, $k)) {
    $err = 'Invalid or missing demo link key.';
} else {
    $u = one("SELECT * FROM users WHERE email=? AND status=1", [strtolower(DEMO_EMAIL)]);
    if (!$u) $u = one("SELECT * FROM users WHERE role='admin' AND status=1 AND tenant_id IS NOT NULL ORDER BY id LIMIT 1");
    if (!$u) {
        $err = 'No demo account is available.';
    } else {
        $t = one("SELECT * FROM tenants WHERE id=?", [$u['tenant_id']]);
        if (!$t || $t['status'] !== 'active') {
            $err = 'Demo account is suspended. Contact administrator.';
        } elseif (current_user() && is_super() && get('force') !== '1') {
            $err = 'You are logged in as Super Admin. Open this demo link in a private window, or logout first to switch to the demo account.';
        } else {
            login_user($u);
            redirect(url('app/dashboard.php'));
        }
    }
}
?><!DOCTYPE html><html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="theme-color" content="#0f766e"><link rel="manifest" href="<?= url('manifest.json') ?>">
<title>Demo — SolarQuot</title><link rel="stylesheet" href="<?= url('assets/css/app.css') ?>">
<link rel="apple-touch-icon" href="<?= url('assets/img/icon-192.png') ?>">
</head><body class="auth-body">
<div class="auth-card">
  <div class="brand-mark">☀</div>
  <h1>Demo Login</h1>
  <p class="muted">SolarQuot — Solar Quotation Maker</p>
  <div class="flash err"><?= h($err) ?></div>
  <a class="btn primary block" href="<?= url('login.php') ?>">Go to Login</a>
</div>
</body></html>
