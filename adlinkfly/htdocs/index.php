<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/api_helper.php';

$path   = trim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');
$method = $_SERVER['REQUEST_METHOD'];

// Ignore internal folders
if (preg_match('#^(admin|includes|assets)(/|$)#', $path)) { http_response_code(404); exit; }

// API Proxy Route (Browser calls this)
if ($path === 'api' || $path === 'guest-shorten') {
    require __DIR__ . '/proxy.php';
    exit;
}

// Root
if ($path === '' || $path === 'index.php') {
    if (!empty($_SESSION['user_id'])) {
        require __DIR__ . '/dashboard.php';
    } else {
        require __DIR__ . '/landing.php';
    }
    exit;
}

// Final Timer Page
if (preg_match('#^final/([a-zA-Z0-9_-]+)/?$#', $path, $matches)) {
    require __DIR__ . '/final.php';
    exit;
}

// Auth
if ($path === 'login' || $path === 'register' || $path === 'signup') {
    require __DIR__ . '/auth.php';
    exit;
}
if ($path === 'logout') {
    require __DIR__ . '/logout.php';
    exit;
}

// Authenticated Dashboard Routes
$private = ['dashboard','statistics','manage-links','tools','referrals','preferences','settings','support','api-keys', 'profile', 'withdraw'];
if (in_array($path, $private, true)) {
    if (empty($_SESSION['user_id'])) { header('Location: /'); exit; }
    $file = str_replace('-', '_', $path) . '.php';
    if (file_exists(__DIR__ . '/' . $file)) { require __DIR__ . '/' . $file; exit; }
}

// Short-link alias (Redirects to WordPress Flow)
if ($path !== '' && !str_contains($path, '.') && !str_contains($path, '/')) {
    $linkData = api_request("/api/get_link?alias=" . urlencode($path));
    
    if (!empty($linkData['destination'])) {
        $code = $path;
        $sig  = hash_hmac('sha256', $code . '|', WP_INTAKE_SECRET);
        header('Location: ' . WP_URL . '?lg_code=' . urlencode($code) . '&sig=' . $sig, true, 302);
        exit;
    }
}

http_response_code(404);
echo 'Page not found.';
?>