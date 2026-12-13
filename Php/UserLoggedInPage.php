<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
  session_start();
}

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/function.php';

requireRole(['teacher', 'student']);

$role = currentRole();
$baseUrl = rtrim(BASE_URL, '/');
$pageTitle = 'My Dashboard';

// --- 1. Fetch the logged-in user's data (including their QR code) ---
$stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
$stmt->execute([currentUserId()]);
$me = $stmt->fetch();

if (!$me) {
    die("User account not found.");
}

// --- 2. Fetch Active Loans ---
$stmt = $pdo->prepare(
    "SELECT l.loan_id, l.due_date, l.checkout_date, l.renewal_count, b.title
     FROM loans l
     JOIN book_copies bc ON bc.copy_id = l.copy_id
     JOIN books b ON b.book_id = bc.book_id
     WHERE l.member_id = ? AND l.return_date IS NULL
     ORDER BY l.due_date ASC"
);
$stmt->execute([currentUserId()]);
$activeLoans = $stmt->fetchAll();

?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= h($pageTitle) ?> | <?= h(SITE_NAME) ?></title>

  <link rel="stylesheet" href="../css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
  
  <style>
    body {
      background-color: #f3ebd9;
      color: #212529;
    }

    .custom-card {
      height: 100%;
      background-color: #ffffff;
      border: 1px solid #e0e0e0;
      border-radius: 8px;
      padding: 2rem;
      box-shadow: 0 4px 6px rgba(0,0,0,0.02);
    }

    .qr-box {
      display: inline-block;
      padding: 1rem;
      background: #f8f9fa;
      border-radius: 8px;
      border: 1px dashed #ccc;
      margin: 1rem 0;
    }
  </style>
</head>

<body>
  <nav class="navbar navbar-expand-lg navbar-dark bg-success shadow-sm">
    <div class="container">
      <a class="navbar-brand d-flex align-items-center fw-bold" href="<?= h($baseUrl) ?>/HomePage.php">
        <i class="bi bi-book-half me-2 fs-4" aria-hidden="true"></i>
        <?= h(SITE_NAME) ?>
      </a>

      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar"
        aria-controls="mainNavbar" aria-expanded="false" aria-label="Toggle navigation">
        <span class="navbar-toggler-icon"></span>
      </button>

      <div class="collapse navbar-collapse" id="mainNavbar">
        <ul class="navbar-nav ms-auto mb-2 mb-lg-0 align-items-lg-center">
          <li class="nav-item">
            <a class="nav-link<?= isActive('UserLoggedInPage.php') ? ' active' : '' ?>"
              <?= isActive('UserLoggedInPage.php') ? 'aria-current="page"' : '' ?>
              href="<?= h($baseUrl) ?>/UserLoggedInPage.php">Dashboard</a>
          </li>

          <li class="nav-item">
            <a class="nav-link<?= isActive('UserBookCatalogPage.php') ? ' active' : '' ?>"
              <?= isActive('UserBookCatalogPage.php') ? 'aria-current="page"' : '' ?>
              href="<?= h($baseUrl) ?>/UserBookCatalogPage.php">Catalog</a>
          </li>

          <li class="nav-item">
            <a class="nav-link<?= isActive('UserHistoryPage.php') ? ' active' : '' ?>"
              <?= isActive('UserHistoryPage.php') ? 'aria-current="page"' : '' ?>
              href="<?= h($baseUrl) ?>/UserHistoryPage.php">MyHistory</a>
          </li>

          <li class="nav-item ms-lg-3">
            <span class="navbar-text small">
              Signed in as <strong><?= h(currentName()) ?></strong> (<?= h($role) ?>)
            </span>
          </li>

          <li class="nav-item ms-lg-2">
            <a class="btn btn-outline-light btn-sm" href="<?= h($baseUrl) ?>/LogoutPage.php">
              <i class="bi bi-box-arrow-right me-1"></i> Log out
            </a>
          </li>
        </ul>
      </div>
    </div>
  </nav>

  <div class="container mt-5">
    <div class="w-100" style="max-width: 950px; margin: 0 auto;">

      <!-- Card 1: QR Code -->
      <div class="custom-card text-center">
        <h1 class="h2 mb-4" id="member-qr-heading">Member QR Code</h1>

        <!-- Button to toggle the QR code (Starts as "Show") -->
        <button class="btn btn-success mb-4" type="button" data-bs-toggle="collapse"
          data-bs-target="#qrCodeContainer" aria-expanded="false" aria-controls="qrCodeContainer">
          <i class="bi bi-eye me-1" id="qrToggleIcon"></i>
          <span id="qrToggleText">Show QR Code</span>
        </button>

        <!-- Collapsible Container (Starts hidden with 'collapse' instead of 'collapse show') -->
        <div class="collapse" id="qrCodeContainer">
          <p class="text-muted mb-2" style="font-size:14px;">Show this at the circulation desk to borrow or return a book.</p>
          
          <div class="qr-box">
            <!-- The div where the QR code will be generated -->
            <div id="member-qr"></div>
          </div>
          
          <p class="font-monospace text-muted mb-0" style="font-size:14px;">
            <?= h($me['qr_code'] ?? 'No QR generated') ?>
          </p>
        </div>
      </div>

      <!-- Card 2: Books on Loan -->
      <div class="custom-card mt-4">
        <h2 class="h2 mb-4" id="loans-heading">Books Currently On Loan</h2>
        
        <?php if (empty($activeLoans)): ?>
          <div class="alert alert-info mb-0">
            <i class="bi bi-info-circle me-2"></i> You don't have any books out right now. 
            Visit the <a href="<?= h($baseUrl) ?>/UserBookCatalogPage.php" class="alert-link">catalog</a> to see what's available.
          </div>
        <?php else: ?>
          <div class="table-responsive">
            <table class="table table-hover table-bordered align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th>Title</th>
                  <th>Checked Out</th>
                  <th>Due Date</th>
                  <th>Renewals</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($activeLoans as $loan): ?>
                  <tr>
                    <td class="fw-semibold"><?= h($loan['title']) ?></td>
                    <td><?= formatDate($loan['checkout_date']) ?></td>
                    <td>
                      <?= formatDate($loan['due_date']) ?>
                      <br>
                      <?php if (isOverdue($loan['due_date'])): ?>
                        <span class="badge bg-danger mt-1"><i class="bi bi-exclamation-triangle me-1"></i><?= daysOverdue($loan['due_date']) ?> day(s) overdue</span>
                      <?php elseif (isDueSoon($loan['due_date'])): ?>
                        <span class="badge bg-warning text-dark mt-1"><i class="bi bi-clock me-1"></i>Due soon</span>
                      <?php else: ?>
                        <span class="badge bg-success mt-1"><i class="bi bi-check-circle me-1"></i>On track</span>
                      <?php endif; ?>
                    </td>
                    <td><?= (int) $loan['renewal_count'] ?> / <?= MAX_RENEWALS ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <p class="text-muted mt-3 mb-0" style="font-size:13px;">
            <i class="bi bi-info-circle me-1"></i> To renew, take your member QR code to a member of staff — renewals aren't self-service in this version.
          </p>
        <?php endif; ?>
      </div>

    </div>
  </div>

  <footer class="text-center py-4 mt-auto">
    <p class="text-muted mb-0"><?= h(SITE_NAME) ?> &middot; 2026</p>
  </footer>

  <script src="../js/bootstrap.bundle.min.js"></script>
  
  <!-- QR Code Library -->
  <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
  
  <script>
    // 1. Generate the QR Code 
    <?php if (!empty($me['qr_code'])): ?>
      new QRCode(document.getElementById("member-qr"), {
        text: "<?= h($me['qr_code']) ?>",
        width: 180,
        height: 180,
        colorDark : "#1f3f35",
        colorLight : "#ffffff",
        correctLevel : QRCode.CorrectLevel.H
      });
    <?php else: ?>
      document.getElementById("member-qr").innerHTML = "<span class='text-danger'>No QR code generated.</span>";
    <?php endif; ?>

    // 2. Handle the Show/Hide Button and Auto-Hide Timer
    (function () {
      'use strict';

      var qrContainer = document.getElementById('qrCodeContainer');
      var qrIcon = document.getElementById('qrToggleIcon');
      var qrText = document.getElementById('qrToggleText');
      var autoHideTimer = null; // Variable to hold the timer

      if (!qrContainer || !qrIcon || !qrText) return;

      // When the QR code is SHOWN
      qrContainer.addEventListener('shown.bs.collapse', function () {
        // Update Button UI
        qrIcon.className = 'bi bi-eye-slash me-1';
        qrText.textContent = 'Hide QR Code';

        // Start 10-second timer to auto-hide
        autoHideTimer = setTimeout(function() {
          // This triggers the Bootstrap collapse to hide
          var bsCollapse = bootstrap.Collapse.getInstance(qrContainer);
          if (!bsCollapse) {
             bsCollapse = new bootstrap.Collapse(qrContainer, { toggle: false });
          }
          bsCollapse.hide();
        }, 10000); // 10,000 milliseconds = 10 seconds
      });

      // When the QR code is HIDDEN (either manually or by the timer)
      qrContainer.addEventListener('hidden.bs.collapse', function () {
        // Update Button UI
        qrIcon.className = 'bi bi-eye me-1';
        qrText.textContent = 'Show QR Code';

        // Clear the timer if it's still running
        if (autoHideTimer) {
          clearTimeout(autoHideTimer);
          autoHideTimer = null;
        }
      });
    })();
  </script>
</body>

</html>