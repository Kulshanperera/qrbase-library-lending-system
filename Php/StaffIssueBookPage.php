<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
  session_start();
}

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/function.php';

requireRole('staff');

if (!isLoggedIn()) {
  header('Location: ' . rtrim(BASE_URL, '/') . '/LoginPage.php');
  exit;
}

$role = currentRole();
$baseUrl = rtrim(BASE_URL, '/');
$pageTitle = 'Issue Book';

$error = '';
$success = '';
$memberQr = trim($_POST['member_qr'] ?? '');
$bookQr = trim($_POST['book_qr'] ?? '');

// --- Process Form Submission ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if ($memberQr === '' || $bookQr === '') {
    $error = 'Please scan or enter both the member QR code and the book QR code.';
  } else {
    // 1. Find Member
    $stmt = $pdo->prepare("SELECT * FROM users WHERE qr_code = ? AND role IN ('student','teacher')");
    $stmt->execute([$memberQr]);
    $member = $stmt->fetch();

    // 2. Find Book Copy
    $stmt = $pdo->prepare(
      "SELECT bc.*, b.title FROM book_copies bc JOIN books b ON b.book_id = bc.book_id WHERE bc.qr_code=?"
    );
    $stmt->execute([$bookQr]);
    $copy = $stmt->fetch();

    // 3. Validation
    if (!$member) {
      $error = 'No member found for that QR code.';
    } elseif ($member['account_status'] !== 'active') {
      $error = 'This member\'s account is suspended.';
    } elseif (!$copy) {
      $error = 'No book copy found for that QR code.';
    } elseif ($copy['status'] !== 'available') {
      $error = 'That copy of "' . $copy['title'] . '" is not currently available.';
    } else {
      // 4. Process Loan
      $checkout = date('Y-m-d');
      $due = calculateDueDate();

      try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare(
          "INSERT INTO loans (copy_id, member_id, issued_by, checkout_date, due_date) VALUES (?, ?, ?, ?, ?)"
        );
        $stmt->execute([$copy['copy_id'], $member['user_id'], currentUserId(), $checkout, $due]);

        $stmt = $pdo->prepare("UPDATE book_copies SET status = 'on_loan' WHERE copy_id = ?");
        $stmt->execute([$copy['copy_id']]);
        $pdo->commit();

        $success = '"' . $copy['title'] . '" issued to ' . $member['full_name'] . ' — due ' . formatDate($due) . '.';
        // Clear inputs after success
        $memberQr = '';
        $bookQr = '';
      } catch (Exception $e) {
        $pdo->rollBack();
        $error = 'Database error: Could not issue the book. ' . $e->getMessage();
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
  <title><?= h($pageTitle) ?> | Library Lending System</title>

  <!-- Bootstrap CSS -->
  <link rel="stylesheet" href="../css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
  <link rel="stylesheet" href="../css/theme.css">
  <!-- Custom CSS -->
  <style>
    body {
      background-color: #f3ebd9;
      color: #212529;
    }

    .custom-card {
      background-color: #ffffff;
      border: 1px solid #e0e0e0;
      border-radius: 4px;
      padding: 2rem;
      margin-bottom: 2rem;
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

    /* Camera Modal Styles */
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
      <a class="navbar-brand d-flex align-items-center fw-bold" href="HomePage.php">
        <i class="bi bi-book-half me-2 fs-4"></i>
        Library Lending System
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
            <a class="nav-link<?= isActive('UserBookCatalogPage.php') ? ' active' : '' ?>"
              <?= isActive('UserBookCatalogPage.php') ? 'aria-current="page"' : '' ?>
              href="<?= h($baseUrl) ?>/UserBookCatalogPage.php">Catalog</a>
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

      <!-- Card: Issue Book -->
      <div class="custom-card">
        <h1 class="fw-bold mb-4" style="color: #1f3f35;">Issue Book</h1>

        <!-- Display Alerts -->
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

        <!-- FIXED: Added the <form> tag -->
        <form method="post" id="issue-form">
          
          <!-- Member QR Input -->
          <div class="row mb-3 align-items-center">
            <label for="member_qr" class="col-sm-4 col-form-label fw-bold">Enter Member QR data</label>
            <div class="col-sm-8">
              <div class="input-group">
                <!-- FIXED: Added name="member_qr" and value="" -->
                <input type="text" class="form-control" id="member_qr" name="member_qr" value="<?= h($memberQr) ?>" placeholder="Scan or enter member ID" required>
                <button class="btn btn-issue" type="button" onclick="startCamera('member_qr')">
                  <i class="bi bi-qr-code-scan me-1"></i> Scan QR
                </button>
              </div>
            </div>
          </div>

          <!-- Book QR Input -->
          <div class="row mb-4 align-items-center">
            <label for="book_qr" class="col-sm-4 col-form-label fw-bold">Enter Book QR data</label>
            <div class="col-sm-8">
              <div class="input-group">
                <!-- FIXED: Added name="book_qr" and value="" -->
                <input type="text" class="form-control" id="book_qr" name="book_qr" value="<?= h($bookQr) ?>" placeholder="Scan or enter book ID" required>
                <button class="btn btn-issue" type="button" onclick="startCamera('book_qr')">
                  <i class="bi bi-qr-code-scan me-1"></i> Scan QR
                </button>
              </div>
            </div>
          </div>

          <!-- Hidden Camera Container -->
          <div id="cameraContainer" class="mb-4">
            <p class="text-muted mb-2">Point your camera at the QR code...</p>
            <!-- Container for html5-qrcode library -->
            <div id="reader"></div>
            <button class="btn btn-danger mt-3" type="button" onclick="stopCamera()">
              <i class="bi bi-x-circle me-1"></i> Close Camera
            </button>
          </div>

          <!-- Centered Issue Button -->
          <div class="d-flex justify-content-center mt-4">
            <button type="submit" class="btn btn-issue px-5 py-2 fs-5">Issue Book</button>
          </div>

        </form> <!-- FIXED: Closed the form tag here -->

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
      // If camera is already running, stop it first
      if (html5QrCode) {
        stopCamera();
        return;
      }

      currentTargetInput = document.getElementById(targetInputId);
      cameraContainer.style.display = 'block';

      // Initialize the scanner on the "reader" div
      html5QrCode = new Html5Qrcode("reader");

      const config = { 
        fps: 10, 
        qrbox: { width: 250, height: 250 },
        aspectRatio: 1.0
      };

      html5QrCode.start(
        { facingMode: "environment" }, // Use rear camera
        config,
        (decodedText, decodedResult) => {
          // SUCCESS: QR Code Scanned!
          currentTargetInput.value = decodedText;
          
          // Flash green to show success
          currentTargetInput.classList.add('is-valid');
          setTimeout(() => currentTargetInput.classList.remove('is-valid'), 3000);

          // Automatically stop camera after successful scan
          stopCamera();
        },
        (errorMessage) => {
          // Ignore per-frame scanning errors (happens constantly until it finds a code)
        }
      ).catch((err) => {
        // Handle camera permission errors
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