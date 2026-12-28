<?php
require_once __DIR__ . '/auth.php';
if (current_user()) {
    redirect(is_super() ? url('super/index.php') : url('app/dashboard.php'));
}
redirect(url('login.php'));
