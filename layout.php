<?php
function render_header($title, $active = '') {
    $u = current_user();
    $t = one("SELECT * FROM tenants WHERE id=?", [$u['tenant_id']]);
    $logo = val("SELECT logo FROM company_profile WHERE tenant_id=?", [$u['tenant_id']]);
    ?><!DOCTYPE html><html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="theme-color" content="#0f766e"><meta name="apple-mobile-web-app-capable" content="yes">
<link rel="manifest" href="<?= url('manifest.json') ?>">
<title><?= h($title) ?> — SolarQuot</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Poppins:wght@400;500;600;700;800&family=Montserrat:wght@400;500;600;700;800&family=Manrope:wght@400;500;600;700;800&family=Roboto:wght@400;500;600;700;800&family=Open+Sans:wght@400;500;600;700;800&family=Lora:wght@400;500;600;700&family=Playfair+Display:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= url('assets/css/app.css?v=' . @filemtime(__DIR__ . '/assets/css/app.css')) ?>">
</head><body>
<header class="topbar">
  <div class="t">
    <?php if ($logo): ?><img src="<?= url($logo) ?>" class="logo-mini"><?php else: ?><span style="font-size:20px">☀</span><?php endif; ?>
    <span><?= h($t['name'] ?? 'SolarQuot') ?></span>
  </div>
  <div class="flex" style="gap:6px">
    <button type="button" class="tb-link tbtn" id="installBtn" onclick="installApp()" style="display:none">📲 Install</button>
    <span class="tb-link"><?= h($u['role'] === 'admin' ? 'Admin' : 'Sales') ?></span>
    <a class="tb-link" href="<?= url('logout.php') ?>">Logout</a>
  </div>
</header>
<main class="wrap">
<?php flash_out(); ?>
<?php }
function render_footer($active = '') {
    $admin = is_admin();
    ?><nav class="bnav">
  <a href="<?= url('app/dashboard.php') ?>" class="<?= $active === 'home' ? 'active' : '' ?>"><span class="ic">🏠</span>Home</a>
  <a href="<?= url('app/quotes/list.php') ?>" class="<?= $active === 'quotes' ? 'active' : '' ?>"><span class="ic">📄</span>Quotes</a>
  <a href="<?= url('app/quotes/form.php') ?>" class="new <?= $active === 'new' ? 'active' : '' ?>"><span class="ic">＋</span>New</a>
  <a href="<?= url('app/catalog.php') ?>" class="<?= $active === 'catalog' ? 'active' : '' ?>"><span class="ic">🧾</span>Catalog</a>
  <?php if ($admin): ?><a href="<?= url('app/settings.php') ?>" class="<?= $active === 'settings' ? 'active' : '' ?>"><span class="ic">⚙️</span>Settings</a>
  <?php else: ?><a href="<?= url('app/quotes/list.php') ?>" class=""><span class="ic">👤</span>My</a><?php endif; ?>
</nav>
<script>if('serviceWorker' in navigator){navigator.serviceWorker.register('<?= url('sw.js') ?>').catch(function(){});}</script>
<script src="<?= url('assets/js/app.js?v=' . @filemtime(__DIR__ . '/assets/js/app.js')) ?>"></script>
</body></html><?php }
