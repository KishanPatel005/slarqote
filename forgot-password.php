<?php
require_once __DIR__ . '/auth.php';
csrf_check();
$msg = ''; $err = ''; $step = get('step', 'request');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = post('act');
    if ($act === 'request') {
        $u = one("SELECT * FROM users WHERE email=?", [strtolower(post('email'))]);
        if ($u) {
            $token = bin2hex(random_bytes(16));
            update('users', ['reset_token' => $token, 'reset_expiry' => date('Y-m-d H:i:s', time() + 3600)], 'id=?', [$u['id']]);
            $link = full_url('forgot-password.php?step=reset&token=' . $token);
            $msg = 'Reset link (valid 1 hour): ' . $link;
        } else {
            $msg = 'If the email exists, a reset link has been generated.';
        }
    } elseif ($act === 'reset') {
        $token = post('token');
        $u = one("SELECT * FROM users WHERE reset_token=? AND reset_expiry>=?", [$token, now()]);
        if (!$u) { $err = 'Invalid or expired reset link.'; }
        elseif (strlen(post('password')) < 6) { $err = 'Password must be at least 6 characters.'; }
        else {
            update('users', ['password_hash' => password_hash(post('password'), PASSWORD_DEFAULT), 'reset_token' => null, 'reset_expiry' => null], 'id=?', [$u['id']]);
            flash('Password updated. Please login.');
            redirect(url('login.php'));
        }
        $step = 'reset';
    }
}
?><!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Forgot Password</title><link rel="stylesheet" href="<?= url('assets/css/app.css') ?>"></head>
<body class="auth-body">
<div class="auth-card">
  <h1>Reset Password</h1>
  <?php if ($msg): ?><div class="flash ok small" style="word-break:break-all"><?= h($msg) ?></div><?php endif; ?>
  <?php if ($err): ?><div class="flash err"><?= h($err) ?></div><?php endif; ?>
  <?php if ($step === 'reset'): ?>
  <form method="post" class="form"><?= csrf_field() ?>
    <input type="hidden" name="act" value="reset"><input type="hidden" name="token" value="<?= h(get('token', post('token'))) ?>">
    <label>New Password<input type="password" name="password" required minlength="6"></label>
    <button class="btn primary block">Update Password</button>
  </form>
  <?php else: ?>
  <form method="post" class="form"><?= csrf_field() ?>
    <input type="hidden" name="act" value="request">
    <label>Email<input type="email" name="email" required></label>
    <button class="btn primary block">Send Reset Link</button>
  </form>
  <?php endif; ?>
  <p class="center small"><a href="<?= url('login.php') ?>">Back to login</a></p>
</div></body></html>
