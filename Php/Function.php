<?php
/**
 * Generates a short, unique-looking token to use as a QR code value.
 * $prefix helps distinguish member QR codes from book QR codes at a glance.
 */
function generateUniqueToken($prefix = '')
{
    return strtoupper($prefix . bin2hex(random_bytes(5)));
}

function h($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
function isLoggedIn()
{
    return isset($_SESSION['user_id']) && (int) $_SESSION['user_id'] > 0;
}
function currentRole()
{
    return isset($_SESSION['role']) ? $_SESSION['role'] : null;
}
function currentName()
{
    return !empty($_SESSION['full_name']) ? $_SESSION['full_name'] : 'User';
}
function isActive($filename)
{
    return basename($_SERVER['PHP_SELF']) === $filename;
}

function redirectToDashboard($role = null)
{
    $base = defined('BASE_URL') ? rtrim(BASE_URL, '/') : '';

    switch ($role) {
        case 'student':
            $path = '/UserLoggedInPage.php';
            break;
        case 'teacher':
            $path = '/UserLoggedInPage.php';
            break;
        case 'staff':
            $path = '/StaffLoggedInPage.php';
            break;
        case 'admin':
            $path = '/AdminLoggedInPage.php';
            break;
        default:
            $path = '/LoginPage.php';
            break;
    }

    if (!headers_sent()) {
        header('Location: ' . $base . $path);
        exit;
    }

    echo '<script>window.location.href=' . json_encode($base . $path) . ';</script>';
    exit;
}

function requireRole($roles)
{
    $roles = (array) $roles;
    if (!isLoggedIn()) {
        $base = defined('BASE_URL') ? BASE_URL : '';
        header('Location: ' . $base . '/LoginPage.php');
        exit;
    }
    if (!in_array(currentRole(), $roles, true)) {
        // Logged in, but wrong role for this page.
        redirectToDashboard(currentRole());
    }
}
function currentUserId()
{
    return $_SESSION['user_id'] ?? null;
}
?>