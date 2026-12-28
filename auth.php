<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';
if (session_status() === PHP_SESSION_NONE) session_start();

function csrf_token() {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}
function csrf_field() { return '<input type="hidden" name="csrf" value="' . csrf_token() . '">'; }
function csrf_check() {
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        if (!hash_equals(csrf_token(), $_POST['csrf'] ?? '')) { http_response_code(419); die('Invalid CSRF token. Go back and refresh.'); }
    }
}
function current_user() { return $_SESSION['user'] ?? null; }
function login_user($u) {
    $_SESSION['user'] = [
        'id' => (int)$u['id'], 'tenant_id' => $u['tenant_id'] ? (int)$u['tenant_id'] : null,
        'name' => $u['name'], 'email' => $u['email'], 'role' => $u['role'], 'max_discount_pct' => (float)($u['max_discount_pct'] ?? 0),
    ];
    update('users', ['last_login' => now()], 'id=?', [$u['id']]);
}
function require_login() {
    if (!current_user()) redirect(url('login.php'));
}
function require_super() {
    require_login();
    if (current_user()['role'] !== 'super') redirect(url('app/dashboard.php'));
}
function require_tenant() {
    require_login();
    $u = current_user();
    if ($u['role'] === 'super') redirect(url('super/index.php'));
    if (empty($u['tenant_id'])) redirect(url('login.php'));
}
function require_admin() {
    require_tenant();
    if (current_user()['role'] !== 'admin') { http_response_code(403); die('Admin access required.'); }
}
function is_admin() { return (current_user()['role'] ?? '') === 'admin'; }
function is_super() { return (current_user()['role'] ?? '') === 'super'; }
function tid() { return current_user()['tenant_id'] ?? 0; }
function old($k, $d = '') { return h($_POST[$k] ?? $d); }
