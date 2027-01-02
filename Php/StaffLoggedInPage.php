<?php

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/function.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
  session_start();
}

requireRole('staff');

$role = currentRole();
$baseUrl = rtrim(BASE_URL, '/');
$pageTitle = 'Staff Dashboard';

$error = '';
$success = '';

// --- 1. Handle "Send Overdue Notices" Button Click ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_notices'])) {
  $today = date('Y-m-d');

  // Find overdue loans that haven't been notified today
  $stmt = $pdo->prepare(
    "SELECT l.loan_id, l.due_date, b.title, u.full_name, u.email
         FROM loans l
         JOIN book_copies bc ON bc.copy_id = l.copy_id
         JOIN books b ON b.book_id = bc.book_id
         JOIN users u ON u.user_id = l.member_id
         WHERE l.return_date IS NULL AND l.due_date < ?
         AND l.loan_id NOT IN (
             SELECT loan_id FROM notifications WHERE sent_date = ? AND type = 'overdue'
         )"
  );
  $stmt->execute([$today, $today]);
  $overdueLoans = $stmt->fetchAll();

  $sentCount = 0;

  foreach ($overdueLoans as $loan) {
    // Call the function from function.php
    $emailSent = sendOverdueEmail($loan['email'], $loan['full_name'], $loan['title'], $loan['due_date']);

    // Log the notification
    $status = $emailSent ? 'sent' : 'failed';

    $stmt = $pdo->prepare(
      "INSERT INTO notifications (loan_id, sent_date, type, status) VALUES (?, ?, 'overdue', ?)"
    );
    $stmt->execute([$loan['loan_id'], $today, $status]);

    if ($emailSent) {
      $sentCount++;
    }
  }

  if (count($overdueLoans) === 0) {
    $success = "No new overdue notices to send today. (All members have already been notified).";
  } else {
    $success = "Successfully sent $sentCount email notification(s) out of " . count($overdueLoans) . " overdue loan(s).";
  }
}

// --- 2. Fetch Active Loan Count ---
$countActive = $pdo->query("SELECT COUNT(*) AS c FROM loans WHERE return_date IS NULL")->fetch()['c'];

// --- 3. Fetch Overdue Loans for Display ---
$stmt = $pdo->query(
  "SELECT l.loan_id, l.due_date, b.title, u.full_name, u.email
     FROM loans l
     JOIN book_copies bc ON bc.copy_id = l.copy_id
     JOIN books b ON b.book_id = bc.book_id
     JOIN users u ON u.user_id = l.member_id
     WHERE l.return_date IS NULL AND l.due_date < CURDATE()
     ORDER BY l.due_date ASC"
);
$overdue = $stmt->fetchAll();
$countOverdue = count($overdue);

?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= h($pageTitle) ?> | <?= h(SITE_NAME) ?></title>

  <link rel="stylesheet" href="../css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
  <link rel="stylesheet" href="../css/theme.css">
  <style>
    body {
      background-color: #f3ebd9;
      color: #212529;
    }

    .custom-card {
      background-color: #ffffff;
      border: 1px solid #e0e0e0;
      border-radius: 8px;
      padding: 2rem;
      margin-bottom: 2rem;
      box-shadow: 0 4px 6px rgba(0,0,0,0.02);
    }

    .btn-issue {
      background-color: #1f3f35;
      color: white;
      border: 1px solid #1f3f35;
    }

    .btn-issue:hover {
      background-color: #152a23;
      color: white;
    }
  </style>
</head>

<body>
  <nav class="navbar navbar-expand-lg navbar-dark bg-success shadow-sm">
    <div class="container">
      <a class="navbar-brand d-flex align-items-center fw-bold" href="<?= h($baseUrl) ?>/HomePage.php">
        <i class="bi bi-book-half me-2 fs-4"></i>
        <?= h(SITE_NAME) ?>
      </a>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div class="collapse navbar-collapse" id="mainNavbar">
        <ul class="navbar-nav ms-auto mb-2 mb-lg-0">
          <li class="nav-item"><a class="nav-link<?= isActive('StaffLoggedInPage.php') ? ' active' : '' ?>"
            href="<?= h($baseUrl) ?>/StaffLoggedInPage.php">Dashboard</a></li>
          <li class="nav-item"><a class="nav-link<?= isActive('StaffReturnBookPage.php') ? ' active' : '' ?>"
            href="<?= h($baseUrl) ?>/StaffReturnBookPage.php">Return</a></li>
          <li class="nav-item"><a class="nav-link<?= isActive('StaffRenewBookPage.php') ? ' active' : '' ?>"
            href="<?= h($baseUrl) ?>/StaffRenewBookPage.php">Renew</a></li>
          <li class="nav-item ms-lg-3"><span class="navbar-text small">Signed in as
            <strong><?= h(currentName()) ?></strong> (<?= h($role) ?>)</span></li>
          <li class="nav-item ms-lg-2"><a class="btn btn-outline-light btn-sm"
            href="<?= h($baseUrl) ?>/LogoutPage.php">Log out</a></li>
        </ul>
      </div>
    </div>
  </nav>

  <div class="container mt-5">
    <div class="w-100" style="max-width: 950px; margin: 0 auto;">

      <?php if ($success): ?>
        <div class="alert alert-success alert-dismissible fade show">
          <i class="bi bi-check-circle-fill me-2"></i> <?= h($success) ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
      <?php endif; ?>

      <div class="custom-card">
        <h1 class="fw-bold mb-3" style="color: #1f3f35;">Circulation desk</h1>
        <p class="mb-4" style="font-size: 1.1rem;">
          <span class="fw-bold fs-4"><?= (int) $countActive ?></span> loan(s) currently active &middot;
          <span class="fw-bold fs-4 text-danger"><?= (int) $countOverdue ?></span> overdue
        </p>
        <div class="d-flex gap-2 flex-wrap">
          <a class="btn btn-issue px-4 py-2" href="StaffIssueBookPage.php">Issue a book</a>
          <a class="btn btn-outline-success px-4 py-2" href="StaffReturnBookPage.php">Return a book</a>
          <a class="btn btn-outline-success px-4 py-2" href="StaffRenewBookPage.php">Renew a loan</a>
        </div>
      </div>

      <div class="custom-card">
        <div class="d-flex justify-content-between align-items-center mb-4">
          <h3 class="fw-bold mb-0" style="color: #1f3f35;">Overdue Loans</h3>

          <?php if ($countOverdue > 0): ?>
            <form method="post" class="m-0">
              <!-- This button triggers the PHP logic at the top of the page -->
              <button type="submit" name="send_notices" class="btn btn-danger">
                <i class="bi bi-envelope-paper me-1"></i> Send Overdue Notices
              </button>
            </form>
          <?php endif; ?>
        </div>

        <?php if (empty($overdue)): ?>
          <div class="alert alert-success mb-0">
            <i class="bi bi-check-circle-fill me-2"></i> Nothing overdue right now. Great job!
          </div>
        <?php else: ?>
          <div class="table-responsive">
            <table class="table table-hover table-bordered align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th>Book Title</th>
                  <th>Member</th>
                  <th>Due Date</th>
                  <th>Days Overdue</th>
                </tr>
              </thead>
              <tbody>
          <?php foreach ($overdue as $o): ?>
            <tr>
              <td class="fw-semibold"><?= h($o['title']) ?></td>
              <td><?= h($o['full_name']) ?><br><span class="text-muted"
                style="font-size: 12px;"><?= h($o['email']) ?></span></td>
              <td><?= formatDate($o['due_date']) ?></td>
              <td><span class="badge bg-danger"><?= daysOverdue($o['due_date']) ?> days</span></td>
            </tr>
          <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>

    </div>
  </div>

  <footer class="text-center py-4 mt-auto">
    <p class="text-muted mb-0">Library Lending System &middot; 2026</p>
  </footer>

  <script src="../js/bootstrap.bundle.min.js"></script>
</body>
</html>