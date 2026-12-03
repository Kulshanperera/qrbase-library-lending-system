<?php

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/function.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
  session_start();
}

requireRole('staff');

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
  <!-- Custom CSS to match the specific colors in the image -->
  <style>
    body {
      background-color: #f3ebd9;
      /* Light beige background */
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
      /* Dark green */
      color: white;
      border: 1px solid #1f3f35;
    }

    .btn-issue:hover {
      background-color: #152a23;
      color: white;
    }

    .btn-outline-custom {
      border: 1px solid #1f3f35;
      color: #1f3f35;
      background-color: transparent;
    }

    .btn-outline-custom:hover {
      background-color: #f8f9fa;
    }
  </style>
</head>
</head>

<body>
  <!-- ================= HEADER / NAVBAR ================= -->
  <nav class="navbar navbar-expand-lg navbar-dark bg-success shadow-sm">
    <div class="container">

      <!-- Brand / Logo -->
      <a class="navbar-brand d-flex align-items-center fw-bold" href="<?= h($baseUrl) ?>/HomePage.php">
        <i class="bi bi-book-half me-2 fs-4"></i>
        <?= h(SITE_NAME) ?>
      </a>

      <!-- Mobile toggle button -->
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar"
        aria-controls="mainNavbar" aria-expanded="false" aria-label="Toggle navigation">
        <span class="navbar-toggler-icon"></span>
      </button>

      <!-- Navbar links -->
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
              href="
              <?= h($baseUrl) ?>/StaffRenewBookPage.php">Renew
            </a>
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

      <!-- First Card: Circulation Desk -->
      <div class="custom-card">
        <h1 class="fw-bold mb-3" style="color: #1f3f35;">Circulation desk</h1>
        <p class="mb-4" style="font-size: 1.1rem;">
          <span class="fw-bold">1</span> loan(s) currently active &#183; <span class="fw-bold">0</span> overdue
        </p>

        <div class="d-flex gap-2 flex-wrap">
          <a class="btn btn-issue px-4 py-2" href="StaffIssueBookPage.php">Issue a book</a>
          <a class="btn btn-issue px-4 py-2" href="StaffReturnBookPage.php">Return a book</a>
          <a class="btn btn-issue px-4 py-2" href="StaffRenewBookPage.php">Renew a loan</a>
        </div>
      </div>

      <!-- Second Card: Overdue Loans -->
      <div class="custom-card">
        <h3 class="fw-bold mb-3" style="color: #1f3f35;">Overdue loans</h3>
        <p class="mb-0" style="font-size: 1.1rem;">Nothing overdue right now.</p>
      </div>

    </div>
  </div>

  <!-- ================= FOOTER ================= -->
  <footer class="text-center py-4 mt-auto">
    <p class="text-muted mb-0">Library Lending System &middot; 2026</p>
  </footer>

  <!-- Bootstrap JavaScript -->
  <script src="../js/bootstrap.bundle.min.js"></script>
</body>

</html>