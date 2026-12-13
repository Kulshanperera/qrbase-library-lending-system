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
define('MAIL_FROM', 'no-reply@library.local');
function sendResetEmail(string $to, string $name, string $link): bool
{
    $subject = 'Reset your password - ' . SITE_NAME;
    $message = "Dear $name,\r\n\r\n"
        . "Click the link below to set a new password (valid for 1 hour):\r\n$link\r\n\r\n"
        . "If you did not ask for this, you can ignore this email.\r\n\r\n" . SITE_NAME;
    return @mail($to, $subject, $message, 'From: ' . MAIL_FROM . "\r\n");
}
define('DEMO_MODE', true);
define('LOAN_DAYS', 14);        // default loan period, in days

function calculateDueDate(int $days = LOAN_DAYS): string
{
    return date('Y-m-d', strtotime("+$days days"));
}
function formatDate(?string $date): string
{
    if (!$date)
        return '—';
    return date('d M Y', strtotime($date));
}


function isOverdue(string $dueDate): bool
{
    return $dueDate < date('Y-m-d');
}
define('MAX_RENEWALS', 2);   
define('DUE_SOON_WINDOW', 3);   // "due soon" = within this many days
function isDueSoon(string $dueDate): bool
{
    $daysAway = (strtotime($dueDate) - strtotime(date('Y-m-d'))) / 86400;
    return $daysAway >= 0 && $daysAway <= DUE_SOON_WINDOW;
}
function extendDueDate(string $currentDueDate, int $days = LOAN_DAYS): string {
    return date('Y-m-d', strtotime($currentDueDate . " +$days days"));
}
function daysOverdue(string $dueDate): int {
    $diff = (strtotime(date('Y-m-d')) - strtotime($dueDate)) / 86400;
    return max(0, (int) $diff);
}

function sendOverdueEmail($toEmail, $toName, $bookTitle, $dueDate) {
    // 1. Set the subject
    $subject = "Overdue Book Notice: " . $bookTitle;

    // 2. Build the HTML message
    $message = "
    <html>
    <head><title>Overdue Notice</title></head>
    <body style='font-family: Arial, sans-serif; color: #333;'>
        <h2 style='color: #1f3f35;'>Library Overdue Notice</h2>
        <p>Dear <strong>$toName</strong>,</p>
        <p>This is a friendly reminder that the following book is currently overdue:</p>
        <div style='background: #f8f9fa; padding: 10px; border-left: 4px solid #dc3545; margin: 15px 0;'>
            <strong>Book:</strong> $bookTitle<br>
            <strong>Due Date:</strong> " . formatDate($dueDate) . "
        </div>
        <p>Please return the book to the library as soon as possible to avoid further late fees.</p>
        <br>
        <p>Thank you,<br>Library Staff</p>
    </body>
    </html>
    ";

    // 3. Set Headers (Use your REAL email here)
    $headers  = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= "From: t.kulshan@gmail.com" . "\r\n"; 
    $headers .= "Reply-To: t.kulshan@gmail.com" . "\r\n";

    // 4. Send using native mail() (sendmail.ini handles the password)
    return mail($toEmail, $subject, $message, $headers);
}
?>