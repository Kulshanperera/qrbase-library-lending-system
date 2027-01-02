<?php

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/function.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
  session_start();
}

requireRole('staff');

$role = currentRole();
$baseUrl = rtrim(BASE_URL, '/');
$pageTitle = 'Renew a Loan';

$error = '';
$success = '';
$memberQr = trim($_POST['member_qr'] ?? $_GET['member_qr'] ?? '');

// --- 1. Handle Renewal Action ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['renew_loan_id'])) {
  $loanId = (int) $_POST['renew_loan_id'];

  $stmt = $pdo->prepare("SELECT * FROM loans WHERE loan_id = ? AND return_date IS NULL");
  $stmt->execute([$loanId]);
  $loan = $stmt->fetch();

  if (!$loan) {
    $error = 'That loan could not be found or has already been returned.';
  } elseif ((int) $loan['renewal_count'] >= MAX_RENEWALS) {
    $error = 'This loan has already reached the renewal limit (' . MAX_RENEWALS . ').';
  } else {
    $newDue = extendDueDate($loan['due_date']);
    $pdo->beginTransaction();
    $stmt = $pdo->prepare("UPDATE loans SET due_date = ?, renewal_count = renewal_count + 1 WHERE loan_id = ?");
    $stmt->execute([$newDue, $loanId]);
    $stmt = $pdo->prepare(
      "INSERT INTO renewals (loan_id, old_due_date, new_due_date, renewed_by) VALUES (?, ?, ?, ?)"
    );
    $stmt->execute([$loanId, $loan['due_date'], $newDue, currentUserId()]);
    $pdo->commit();
    $success = 'Loan renewed — new due date ' . formatDate($newDue) . '.';
  }
}

// --- 2. Look Up Member and Loans ---
$member = null;
$loans = [];
if ($memberQr !== '') {
  $stmt = $pdo->prepare("SELECT * FROM users WHERE qr_code = ? AND role IN ('student','teacher')");
  $stmt->execute([$memberQr]);
  $member = $stmt->fetch();

  if (!$member) {
    $error = $error ?: 'No member found for that QR code.';
  } else {
    $stmt = $pdo->prepare(
      "SELECT l.*, b.title, bc.qr_code AS copy_qr
       FROM loans l
       JOIN book_copies bc ON bc.copy_id = l.copy_id
       JOIN books b ON b.book_id = bc.book_id
       WHERE l.member_id = ? AND l.return_date IS NULL
       ORDER BY l.due_date ASC"
    );
    $stmt->execute([$member['user_id']]);
    $loans = $stmt->fetchAll();
  }
}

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

    #cameraContainer {
      display: none;
      text-align: center;
      margin-top: 15px;
      background: #f8f9fa;
      padding: 15px;
      border-radius: 8px;
      border: 1px solid #ddd;
    }

    #reader {
      width: 100%;
      max-width: 400px;
      margin: 0 auto;
      border-radius: 8px;
      overflow: hidden;
    }

    .qr-code-text {
      font-family: monospace;
      font-size: 0.85rem;
      background: #f1f3f5;
      padding: 2px 6px;
      border-radius: 4px;
    }
  </style>
</head>

<body>
  <!-- ================= HEADER / NAVBAR ================= -->
  <nav class="navbar navbar-expand-lg navbar-dark bg-success shadow-sm">
    <div class="container">
      <a class="navbar-brand d-flex align-items-center fw-bold" href="<?= h($baseUrl) ?>/HomePage.php">
        <i class="bi bi-book-half me-2 fs-4"></i>
        <?= h(SITE_NAME) ?>
      </a>

      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar"
        aria-controls="mainNavbar" aria-expanded="false" aria-label="Toggle navigation">
        <span class="navbar-toggler-icon"></span>
      </button>

      <div class="collapse navbar-collapse" id="mainNavbar">
        <ul class="navbar-nav ms-auto mb-2 mb-lg-0">
          <li class="nav-item">
            <a class="nav-link<?= isActive('StaffLoggedInPage.php') ? ' active' : '' ?>"
              <?= isActive('StaffLoggedInPage.php') ? 'aria-current="page"' : '' ?>
              href="<?= h($baseUrl) ?>/StaffLoggedInPage.php">Dashboard</a>
          </li>
          <li class="nav-item">
            <a class="nav-link<?= isActive('StaffReturnBookPage.php') ? ' active' : '' ?>"
              <?= isActive('StaffReturnBookPage.php') ? 'aria-current="page"' : '' ?>
              href="<?= h($baseUrl) ?>/StaffReturnBookPage.php">Return</a>
          </li>
          <li class="nav-item">
            <a class="nav-link<?= isActive('StaffRenewBookPage.php') ? ' active' : '' ?>"
              <?= isActive('StaffRenewBookPage.php') ? 'aria-current="page"' : '' ?>
              href="<?= h($baseUrl) ?>/StaffRenewBookPage.php">Renew</a>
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
  <!-- ================= END HEADER ================= -->

  <!-- ================= MAIN CONTENT ================= -->
  <div class="container mt-5">
    <div class="w-100" style="max-width: 950px; margin: 0 auto;">

      <!-- Card: Scan Member -->
      <div class="custom-card">
        <h1 class="fw-bold mb-4" style="color: #1f3f35;">Renew a Loan</h1>

        <!-- Alerts -->
        <?php if ($error): ?>
          <div class="alert alert-danger alert-dismissible fade show">
            <?= h($error) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
          </div>
        <?php endif; ?>
        <?php if ($success): ?>
          <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle-fill me-2"></i> <?= h($success) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
          </div>
        <?php endif; ?>

        <!-- Lookup Form (GET) -->
        <form method="get" action="">
          <div class="row mb-3 align-items-center">
            <label for="memberQrInput" class="col-sm-4 col-form-label fw-bold">Enter Member QR data</label>
            <div class="col-sm-8">
              <div class="input-group">
                <input type="text" class="form-control" id="memberQrInput" name="member_qr" value="<?= h($memberQr) ?>" placeholder="Scan or enter member ID" required>
                <button class="btn btn-issue" type="button" onclick="startCamera('memberQrInput')">
                  <i class="bi bi-qr-code-scan me-1"></i> Scan QR
                </button>
                <button class="btn btn-outline-success" type="submit">
                  <i class="bi bi-search me-1"></i> Look Up
                </button>
              </div>
            </div>
          </div>
        </form>

        <!-- Camera Container -->
        <div id="cameraContainer" class="mb-4">
          <p class="text-muted mb-2">Point your camera at the QR code...</p>
          <div id="reader"></div>
          <button class="btn btn-danger mt-3" type="button" onclick="stopCamera()">
            <i class="bi bi-x-circle me-1"></i> Close Camera
          </button>
        </div>

      </div>

      <!-- Card: Active Loans (Only shows if member is found) -->
      <?php if ($member): ?>
        <div class="custom-card">
          <h3 class="fw-bold mb-4" style="color: #1f3f35;">
            <?= h($member['full_name']) ?>'s Active Loans
          </h3>
          
          <?php if (empty($loans)): ?>
            <div class="alert alert-info mb-0">
              <i class="bi bi-info-circle me-2"></i> No active loans for this member.
            </div>
          <?php else: ?>
            <div class="table-responsive">
              <table class="table table-hover table-bordered align-middle mb-0">
                <thead class="table-light">
                  <tr>
                    <th>Title</th>
                    <th>Book Copy QR</th>
                    <th>Due Date</th>
                    <th>Renewals</th>
                    <th class="text-center">Action</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($loans as $l): ?>
                    <tr>
                      <td class="fw-semibold"><?= h($l['title']) ?></td>
                      <td><span class="qr-code-text"><?= h($l['copy_qr']) ?></span></td>
                      <td><?= formatDate($l['due_date']) ?></td>
                      <td><?= (int)$l['renewal_count'] ?> / <?= MAX_RENEWALS ?></td>
                      <td class="text-center">
                        <form method="post" class="d-inline">
                          <input type="hidden" name="member_qr" value="<?= h($memberQr) ?>">
                          <input type="hidden" name="renew_loan_id" value="<?= (int)$l['loan_id'] ?>">
                          <button type="submit" class="btn btn-sm btn-success" <?= (int)$l['renewal_count'] >= MAX_RENEWALS ? 'disabled' : '' ?>>
                            <i class="bi bi-arrow-clockwise me-1"></i> Renew
                          </button>
                        </form>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </div>
      <?php endif; ?>

    </div>
  </div>

  <!-- ================= FOOTER ================= -->
  <footer class="text-center py-4 mt-auto">
    <p class="text-muted mb-0">Library Lending System &middot; 2026</p>
  </footer>

  <!-- Bootstrap JavaScript -->
  <script src="../js/bootstrap.bundle.min.js"></script>
  
  <!-- HTML5 QR Code Library -->
  <script src="https://cdnjs.cloudflare.com/ajax/libs/html5-qrcode/2.3.8/html5-qrcode.min.js"></script>

  <!-- Camera JavaScript -->
  <script>
    let html5QrCode = null;
    let currentTargetInput = null;
    const cameraContainer = document.getElementById('cameraContainer');

    function startCamera(targetInputId) {
      if (html5QrCode) {
        stopCamera();
        return;
      }

      currentTargetInput = document.getElementById(targetInputId);
      cameraContainer.style.display = 'block';

      html5QrCode = new Html5Qrcode("reader");

      const config = { 
        fps: 10, 
        qrbox: { width: 250, height: 250 },
        aspectRatio: 1.0
      };

      html5QrCode.start(
        { facingMode: "environment" },
        config,
        (decodedText, decodedResult) => {
          currentTargetInput.value = decodedText;
          currentTargetInput.classList.add('is-valid');
          setTimeout(() => currentTargetInput.classList.remove('is-valid'), 3000);
          stopCamera();
        },
        (errorMessage) => {
          // Ignore per-frame scanning errors
        }
      ).catch((err) => {
        alert("Could not start camera: " + err);
        cameraContainer.style.display = 'none';
      });
    }

    function stopCamera() {
      if (html5QrCode) {
        html5QrCode.stop().then(() => {
          html5QrCode.clear();
          html5QrCode = null;
          cameraContainer.style.display = 'none';
        }).catch((err) => {
          console.error("Failed to stop camera", err);
        });
      } else {
        cameraContainer.style.display = 'none';
      }
    }
  </script>
</body>

</html>