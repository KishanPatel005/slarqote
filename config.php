<?php
define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');
define('DB_NAME', getenv('DB_NAME') ?: 'slarqote');
// Base URL path. '/slarqote' for local XAMPP subfolder; '' for domain root on VPS
define('APP_URL', getenv('APP_URL') !== false ? getenv('APP_URL') : '/slarqote');
date_default_timezone_set('Asia/Kolkata');
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
