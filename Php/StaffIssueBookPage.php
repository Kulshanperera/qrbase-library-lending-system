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
$pageTitle = 'Book Catalog';
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">

  <title>Front Desk</title>

  <!-- Bootstrap CSS -->
  <link rel="stylesheet" href="../css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">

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
    }

    #cameraFeed {
      width: 100%;
      max-width: 400px;
      border-radius: 8px;
      background-color: #000;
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

        <!-- Member QR Input -->
        <div class="row mb-3 align-items-center">
          <label for="memberQrInput" class="col-sm-4 col-form-label fw-bold">Enter Member QR data</label>
          <div class="col-sm-8">
            <div class="input-group">
              <input type="text" class="form-control" id="memberQrInput" value="MEM-04286CAC58"
                placeholder="Scan or enter member ID" required>
              <button class="btn btn-issue" type="button" onclick="toggleCamera('memberQrInput')">
                <i class="bi bi-qr-code-scan me-1"></i> Scan QR
              </button>
            </div>
          </div>
        </div>

        <!-- Book QR Input -->
        <div class="row mb-4 align-items-center">
          <label for="bookQrInput" class="col-sm-4 col-form-label fw-bold">Enter Book QR data</label>
          <div class="col-sm-8">
            <div class="input-group">
              <input type="text" class="form-control" id="bookQrInput" value="BK-7F6EB01655"
                placeholder="Scan or enter book ID" required>
              <button class="btn btn-issue" type="button" onclick="toggleCamera('bookQrInput')">
                <i class="bi bi-qr-code-scan me-1"></i> Scan QR
              </button>
            </div>
          </div>
        </div>

        <!-- Hidden Camera Container (Appears when a Scan button is clicked) -->
        <div id="cameraContainer" class="mb-4">
          <p class="text-muted mb-2">Point your camera at the QR code...</p>
          <video id="cameraFeed" autoplay playsinline></video>
          <br>
          <button class="btn btn-danger mt-3" type="button" onclick="stopCamera()">
            <i class="bi bi-x-circle me-1"></i> Close Camera
          </button>
          <p id="cameraError" class="text-danger mt-2" style="display: none;"></p>
        </div>

        <!-- Centered Issue Button -->
        <div class="d-flex justify-content-center mt-4">
          <button class="btn btn-issue px-5 py-2 fs-5">Issue Book</button>
        </div>
      </div>

    </div>
  </div>

  <!-- ================= FOOTER ================= -->
  <footer class="text-center py-4 mt-auto">
    <p class="text-muted mb-0">Library Lending System &middot; 2026</p>
  </footer>

  <!-- Bootstrap JavaScript -->
  <script src="../js/bootstrap.bundle.min.js"></script>

  <!-- Camera JavaScript -->
  <script>
    const video = document.getElementById('cameraFeed');
    const cameraContainer = document.getElementById('cameraContainer');
    const errorMsg = document.getElementById('cameraError');

    let stream = null;
    let currentTargetInput = null; // Keeps track of which input box we are scanning for

    // Function to start/stop the camera
    async function toggleCamera(targetInputId) {
      // If camera is already on, stop it first
      if (stream) {
        stopCamera();
        return;
      }

      currentTargetInput = document.getElementById(targetInputId);

      try {
        // Request rear camera ("environment")
        stream = await navigator.mediaDevices.getUserMedia({
          video: { facingMode: "environment" }
        });

        video.srcObject = stream;
        cameraContainer.style.display = 'block';
        errorMsg.style.display = 'none';

        // Scroll to the camera view smoothly
        cameraContainer.scrollIntoView({ behavior: 'smooth', block: 'center' });

        // Simulate a QR scan after 4 seconds (For testing purposes)
        // In a real app, you would use html5-qrcode library here to detect the code
        setTimeout(() => {
          if (stream) {
            // Fake scanned data
            currentTargetInput.value = targetInputId === 'memberQrInput' ? 'MEM-99999SCANNED' : 'BK-99999SCANNED';
            // Flash green to show success
            currentTargetInput.classList.add('is-valid');
            setTimeout(() => currentTargetInput.classList.remove('is-valid'), 10000);
            stopCamera();
          }
        }, 10000);

      } catch (err) {
        console.error("Error accessing camera: ", err);
        cameraContainer.style.display = 'block';
        errorMsg.textContent = "Could not access camera. Ensure you are using HTTPS or localhost and have granted permission.";
        errorMsg.style.display = 'block';
      }
    }

    // Function to stop the camera
    function stopCamera() {
      if (stream) {
        stream.getTracks().forEach(track => track.stop());
        video.srcObject = null;
        stream = null;
      }
      cameraContainer.style.display = 'none';
    }
  </script>
</body>

</html>