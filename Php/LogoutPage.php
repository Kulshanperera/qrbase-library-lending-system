<?php
require_once __DIR__ . '/db.php';        // defines $pdo, SITE_NAME, BASE_URL
require_once __DIR__ . '/function.php';  // defines h(), isLoggedIn(), etc.

// 1) Start the session if it isn't already active
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// 2) Clear all session data
$_SESSION = array();

// 3) Expire the session cookie
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $p['path'],
        $p['domain'],
        $p['secure'],
        $p['httponly']
    );
}

// 4) Destroy the session (now safely initialized)
session_destroy();

// 5) Redirect to login
header('Location: ' . rtrim(BASE_URL, '/') . '/LoginPage.php');
exit;