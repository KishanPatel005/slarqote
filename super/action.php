<?php
require_once __DIR__ . '/../auth.php';
require_super();
csrf_check();
$id = (int)post('id');
$act = post('act');
$t = one("SELECT * FROM tenants WHERE id=?", [$id]);
if (!$t) { flash('Client not found', 'err'); redirect(url('super/index.php')); }
if ($act === 'extend') {
    $base = ($t['trial_expiry'] && $t['trial_expiry'] >= date('Y-m-d')) ? $t['trial_expiry'] : date('Y-m-d');
    update('tenants', ['trial_expiry' => date('Y-m-d', strtotime($base . ' +7 days'))], 'id=?', [$id]);
    flash('Trial extended by 7 days.');
} elseif ($act === 'upgrade') {
    update('tenants', ['account_type' => 'active'], 'id=?', [$id]);
    flash('Upgraded to Active.');
} elseif ($act === 'downgrade') {
    update('tenants', ['account_type' => 'trial', 'trial_expiry' => date('Y-m-d', strtotime('+7 days'))], 'id=?', [$id]);
    flash('Switched to Trial (7 days).');
} elseif ($act === 'suspend') {
    update('tenants', ['status' => 'suspended'], 'id=?', [$id]);
    flash('Account suspended.');
} elseif ($act === 'unsuspend') {
    update('tenants', ['status' => 'active'], 'id=?', [$id]);
    flash('Account unsuspended.');
} elseif ($act === 'reset') {
    $new = 'Sq' . random_int(100000, 999999);
    update('users', ['password_hash' => password_hash($new, PASSWORD_DEFAULT), 'reset_token' => null, 'reset_expiry' => null], 'tenant_id=? AND role=\'admin\'', [$id]);
    flash('Password reset. New password: ' . $new);
}
redirect(url('super/index.php'));
