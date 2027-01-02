<?php

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/function.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
  session_start();
}

requireRole('staff');

$role = currentRole();
$baseUrl = rtrim(BASE_URL, '/');
$pageTitle = 'Return a Book';

$error = '';
$success = '';

// --- 1. Handle Return Action ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $bookQr = trim($_POST['book_qr'] ?? '');

  if ($bookQr === '') {
    $error = 'Please scan or enter the book QR code.';
  } else {
    // Find the active loan for this book copy
    $stmt = $pdo->prepare(
      "SELECT l.loan_id, l.copy_id, b.title, u.full_name
       FROM loans l
       JOIN book_copies bc ON bc.copy_id = l.copy_id
       JOIN books b ON b.book_id = bc.book_id
       JOIN users u ON u.user_id = l.member_id
       WHERE bc.qr_code = ? AND l.return_date IS NULL"
    );
    $stmt->execute([$bookQr]);
    $loan = $stmt->fetch();

    if (!$loan) {
      $error = 'No active loan found for that book QR code.';
    } else {
      // Process the return
      try {
        $pdo->beginTransaction();
        
        $stmt = $pdo->prepare("UPDATE loans SET return_date = CURDATE() WHERE loan_id = ?");
        $stmt->execute([$loan['loan_id']]);
        
        $stmt = $pdo->prepare("UPDATE book_copies SET status = 'available' WHERE copy_id = ?");
        $stmt->execute([$loan['copy_id']]);
        
        $pdo->commit();
        $success = '"' . $loan['title'] . '" marked as returned for ' . $loan['full_name'] . '.';
      } catch (Exception $e) {
        $pdo->rollBack();
        $error = 'Database error: Could not process the return.';
      }
    }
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

      <!-- Card: Return Book -->
      <div class="custom-card">
        <h1 class="fw-bold mb-4" style="color: #1f3f35;">Return a Book</h1>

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

        <!-- Return Form -->
        <form method="post" action="" id="return-form">
          <div class="row mb-3 align-items-center">
            <label for="bookQrInput" class="col-sm-4 col-form-label fw-bold">Enter Book QR data</label>
            <div class="col-sm-8">
              <div class="input-group">
                <input type="text" class="form-control" id="bookQrInput" name="book_qr" placeholder="Scan or enter book ID" required>
                <button class="btn btn-issue" type="button" onclick="startCamera('bookQrInput')">
                  <i class="bi bi-qr-code-scan me-1"></i> Scan QR
                </button>
              </div>
            </div>
          </div>

          <!-- Camera Container -->
          <div id="cameraContainer" class="mb-4">
            <p class="text-muted mb-2">Point your camera at the QR code...</p>
            <div id="reader"></div>
            <button class="btn btn-danger mt-3" type="button" onclick="stopCamera()">
              <i class="bi bi-x-circle me-1"></i> Close Camera
            </button>
          </div>

          <!-- Centered Return Button -->
          <div class="d-flex justify-content-center mt-4">
            <button type="submit" class="btn btn-issue px-5 py-2 fs-5">
              <i class="bi bi-arrow-return-left me-2"></i> Mark as Returned
            </button>
          </div>
        </form>

      </div>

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