<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/PHPMailer/src/Exception.php';
require_once __DIR__ . '/PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/PHPMailer/src/SMTP.php';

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
function extendDueDate(string $currentDueDate, int $days = LOAN_DAYS): string
{
    return date('Y-m-d', strtotime($currentDueDate . " +$days days"));
}
function daysOverdue(string $dueDate): int
{
    $diff = (strtotime(date('Y-m-d')) - strtotime($dueDate)) / 86400;
    return max(0, (int) $diff);
}

function sendOverdueEmail($toEmail, $toName, $bookTitle, $dueDate)
{
    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'testlibrarylend@gmail.com';
        $mail->Password   = 'joxigspunlwoxpky';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

        $mail->SMTPOptions = array(
            'ssl' => array(
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true
            )
        );

        $mail->setFrom('testlibrarylend@gmail.com', 'Library System');
        $mail->addAddress($toEmail, $toName);

        $mail->isHTML(true);
        $mail->Subject = "Overdue Book Notice: " . $bookTitle;
        $mail->Body    = "
        <html>
        <body style='font-family: Arial, sans-serif; color: #333;'>
            <h2 style='color: #1f3f35;'>Library Overdue Notice</h2>
            <p>Dear <strong>$toName</strong>,</p>
            <p>The following book is currently overdue:</p>
            <div style='background: #f8f9fa; padding: 10px; border-left: 4px solid #dc3545;'>
                <strong>Book:</strong> $bookTitle<br>
                <strong>Due Date:</strong> " . formatDate($dueDate) . "
            </div>
            <p>Please return it as soon as possible.</p>
            <p>Thank you,<br>Library Staff</p>
        </body>
        </html>
        ";

        $mail->send();
        return true;
    } catch (Exception $e) {
        echo "<div class='alert alert-warning'><strong>Email Error:</strong> " . $mail->ErrorInfo . "</div>";
        return false;
    }
}
?>