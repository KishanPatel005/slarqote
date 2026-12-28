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
<title>Login — SolarQuot</title><link rel="stylesheet" href="<?= url('assets/css/app.css') ?>">
<link rel="apple-touch-icon" href="<?= url('assets/img/icon-192.png') ?>">
<meta name="apple-mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-title" content="SolarQuot">
<meta name="mobile-web-app-capable" content="yes"></head>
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
  <button type="button" class="btn block" id="installBtn" style="display:none;margin-top:6px" onclick="installApp()">📲 Install App</button>
  <p class="center small muted" id="installHint" style="display:none;margin-top:8px">Install SolarQuot on your phone for fast one-tap access</p>
</div>
<script>
var deferredPrompt = null;
var installBtn = document.getElementById('installBtn');
var installHint = document.getElementById('installHint');
window.addEventListener('beforeinstallprompt', function(e){
  e.preventDefault();
  deferredPrompt = e;
  if(installBtn){ installBtn.style.display = 'inline-flex'; }
  if(installHint){ installHint.style.display = 'block'; }
});
window.addEventListener('appinstalled', function(){
  if(installBtn) installBtn.style.display = 'none';
  if(installHint) installHint.style.display = 'none';
});
function installApp(){
  if(deferredPrompt){
    deferredPrompt.prompt();
    deferredPrompt.userChoice.then(function(){
      deferredPrompt = null;
      if(installBtn) installBtn.style.display = 'none';
      if(installHint) installHint.style.display = 'none';
    });
    return;
  }
  var ua = navigator.userAgent || '';
  if(/iPhone|iPad|iPod/i.test(ua)){
    alert('Install SolarQuot App:\n\n1. Tap Share button (bottom)\n2. Tap "Add to Home Screen"\n3. Tap Add');
  } else if(/Android/i.test(ua)){
    alert('Install SolarQuot App:\n\nTap browser menu (⋮) → "Install app" or "Add to Home screen"');
  } else {
    alert('Install SolarQuot App:\n\nUse the install icon in the browser address bar, or browser menu → Install app');
  }
}
if('serviceWorker' in navigator){ navigator.serviceWorker.register('<?= url('sw.js') ?>').catch(function(){}); }
window.addEventListener('load', function(){
  setTimeout(function(){
    var standalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
    if(!standalone && installBtn){ installBtn.style.display = 'inline-flex'; if(installHint) installHint.style.display = 'block'; }
  }, 1000);
});
</script>
</body></html>
