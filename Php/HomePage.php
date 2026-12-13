<?php
// Start session to check if user is logged in
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/function.php';

$isLoggedIn = isLoggedIn();
$baseUrl = rtrim(BASE_URL, '/');
$pageTitle = 'Home';

// If logged in, fetch user details for the dashboard view
$user = null;
if ($isLoggedIn) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
    $stmt->execute([currentUserId()]);
    $user = $stmt->fetch();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= h($pageTitle) ?> | <?= h(SITE_NAME) ?></title>

  <!-- Bootstrap CSS -->
  <link rel="stylesheet" href="../css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
  
  <style>
    body {
      background-color: #f3ebd9;
      color: #212529;
      display: flex;
      flex-direction: column;
      min-height: 100vh;
    }

    .custom-card {
      background-color: #ffffff;
      border: 1px solid #e0e0e0;
      border-radius: 8px;
      padding: 2rem;
      box-shadow: 0 4px 6px rgba(0,0,0,0.02);
      transition: transform 0.2s ease-in-out;
      height: 100%;
    }

    .custom-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 10px 20px rgba(0,0,0,0.08);
    }

    .hero-section {
      background: linear-gradient(135deg, #1f3f35 0%, #198754 100%);
      color: white;
      padding: 5rem 2rem;
      border-radius: 12px;
      margin-bottom: 3rem;
      text-align: center;
      box-shadow: 0 10px 30px rgba(31, 63, 53, 0.3);
    }

    .step-circle {
      width: 50px;
      height: 50px;
      background-color: #e8f5e9;
      color: #198754;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 1.5rem;
      font-weight: bold;
      margin-bottom: 1rem;
    }

    .feature-icon {
      font-size: 3rem;
      color: #198754;
      margin-bottom: 1rem;
    }

    main {
      flex: 1;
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
        <ul class="navbar-nav ms-auto mb-2 mb-lg-0 align-items-lg-center">
          <li class="nav-item">
            <a class="nav-link active" aria-current="page" href="<?= h($baseUrl) ?>/HomePage.php">Home</a>
          </li>
          
          <?php if ($isLoggedIn): ?>
            <li class="nav-item">
              <a class="nav-link" href="<?= h($baseUrl) ?>/UserBookCatalogPage.php">Catalog</a>
            </li>
            <li class="nav-item">
              <a class="nav-link" href="<?= h($baseUrl) ?>/UserHistoryPage.php">My History</a>
            </li>
            <li class="nav-item ms-lg-3">
              <span class="navbar-text small">
                Signed in as <strong><?= h(currentName()) ?></strong> (<?= h(currentRole()) ?>)
              </span>
            </li>
            <li class="nav-item ms-lg-2">
              <a class="btn btn-outline-light btn-sm" href="<?= h($baseUrl) ?>/LogoutPage.php">
                <i class="bi bi-box-arrow-right me-1"></i> Log out
              </a>
            </li>
          <?php else: ?>
            <li class="nav-item ms-lg-3">
              <a class="btn btn-light text-success fw-semibold px-3" href="<?= h($baseUrl) ?>/RegistrationPage.php">
                <i class="bi bi-person-plus me-1"></i> Register
              </a>
            </li>
            <li class="nav-item ms-lg-2">
              <a class="btn btn-outline-light fw-semibold px-3" href="<?= h($baseUrl) ?>/LoginPage.php">
                <i class="bi bi-box-arrow-in-right me-1"></i> Login
              </a>
            </li>
          <?php endif; ?>
        </ul>
      </div>
    </div>
  </nav>

  <!-- ================= MAIN CONTENT ================= -->
  <main class="container mt-4">
    
    <?php if (!$isLoggedIn): ?>
      <!-- ========================================== -->
      <!-- VIEW 1: NOT LOGGED IN (Landing Page)       -->
      <!-- ========================================== -->
      
      <!-- Hero Section -->
      <div class="hero-section">
        <h1 class="display-4 fw-bold mb-3">Welcome to <?= h(SITE_NAME) ?></h1>
        <p class="lead mb-4">Your gateway to a world of knowledge. Discover, borrow, and manage books all in one place.</p>
        <div class="d-flex justify-content-center gap-3">
          <a href="<?= h($baseUrl) ?>/LoginPage.php" class="btn btn-light btn-lg px-4 text-success fw-bold">Get Started</a>
          <a href="<?= h($baseUrl) ?>/UserBookCatalogPage.php" class="btn btn-outline-light btn-lg px-4">Browse Catalog</a>
        </div>
      </div>

      <!-- Features Section -->
      <div class="text-center mb-5">
        <h2 class="fw-bold" style="color: #1f3f35;">Library Features</h2>
        <p class="text-muted">Everything you need to manage your reading journey.</p>
      </div>

      <div class="row g-4 mb-5">
        <div class="col-md-4">
          <div class="custom-card text-center">
            <i class="bi bi-search feature-icon"></i>
            <h4 class="fw-bold">Search & Discover</h4>
            <p class="text-muted">Browse our extensive catalog of books by title, author, or category to find your next great read.</p>
          </div>
        </div>
        <div class="col-md-4">
          <div class="custom-card text-center">
            <i class="bi bi-qr-code-scan feature-icon"></i>
            <h4 class="fw-bold">Fast QR Checkout</h4>
            <p class="text-muted">Use your personal QR code to instantly borrow books at the circulation desk. No more waiting in long lines.</p>
          </div>
        </div>
        <div class="col-md-4">
          <div class="custom-card text-center">
            <i class="bi bi-clock-history feature-icon"></i>
            <h4 class="fw-bold">Track Your History</h4>
            <p class="text-muted">View your currently borrowed books, check due dates, and review your complete reading history.</p>
          </div>
        </div>
      </div>

    <?php else: ?>
      <!-- ========================================== -->
      <!-- VIEW 2: LOGGED IN (User Dashboard)         -->
      <!-- ========================================== -->

      <!-- Welcome Banner -->
      <div class="alert alert-success d-flex align-items-center mb-4 shadow-sm border-0" style="background-color: #e8f5e9;">
        <i class="bi bi-person-circle fs-1 me-3 text-success"></i>
        <div>
          <h3 class="alert-heading fw-bold mb-1" style="color: #1f3f35;">Welcome back, <?= h($user['full_name']) ?>!</h3>
          <p class="mb-0 text-muted">We're glad to see you. Here is your library overview and borrowing guide.</p>
        </div>
      </div>

      <div class="row g-4">
        
        <!-- Left Column: User Details -->
        <div class="col-lg-4">
          <div class="custom-card">
            <h4 class="fw-bold mb-4" style="color: #1f3f35;">Your Details</h4>
            
            <div class="mb-3">
              <label class="text-muted small fw-bold text-uppercase">Full Name</label>
              <p class="fw-semibold fs-5"><?= h($user['full_name']) ?></p>
            </div>
            
            <div class="mb-3">
              <label class="text-muted small fw-bold text-uppercase">Email Address</label>
              <p class="fw-semibold"><?= h($user['email']) ?></p>
            </div>

            <div class="mb-3">
              <label class="text-muted small fw-bold text-uppercase">Account Role</label>
              <p class="fw-semibold text-capitalize"><span class="badge bg-success"><?= h($user['role']) ?></span></p>
            </div>

            <div class="mb-4">
              <label class="text-muted small fw-bold text-uppercase">Your Member QR Token</label>
              <p class="font-monospace bg-light p-2 rounded border"><?= h($user['qr_code']) ?></p>
            </div>

            <a href="<?= h($baseUrl) ?>/UserBookCatalogPage.php" class="btn btn-success w-100 py-2">
              <i class="bi bi-search me-2"></i> Browse Books
            </a>
          </div>
        </div>

        <!-- Right Column: Borrowing Instructions -->
        <div class="col-lg-8">
          <div class="custom-card">
            <h4 class="fw-bold mb-4" style="color: #1f3f35;">How to Borrow a Book</h4>
            
            <div class="d-flex mb-4">
              <div class="step-circle me-3 flex-shrink-0">1</div>
              <div>
                <h5 class="fw-bold mb-1">Find a Book</h5>
                <p class="text-muted mb-0">Search our catalog to find the book you want to read. Check if it is currently available.</p>
              </div>
            </div>

            <div class="d-flex mb-4">
              <div class="step-circle me-3 flex-shrink-0">2</div>
              <div>
                <h5 class="fw-bold mb-1">Bring it to the Desk</h5>
                <p class="text-muted mb-0">Take the physical book from the shelf and bring it to the circulation desk.</p>
              </div>
            </div>

            <div class="d-flex mb-4">
              <div class="step-circle me-3 flex-shrink-0">3</div>
              <div>
                <h5 class="fw-bold mb-1">Show Your QR Code</h5>
                <p class="text-muted mb-0">Show your digital Member QR Code (found on your dashboard) to the library staff. They will scan it along with the book.</p>
              </div>
            </div>

            <div class="d-flex">
              <div class="step-circle me-3 flex-shrink-0">4</div>
              <div>
                <h5 class="fw-bold mb-1">Enjoy!</h5>
                <p class="text-muted mb-0">The book is now registered to your account. Remember to return or renew it before the due date!</p>
              </div>
            </div>

            <hr class="my-4">
            
            <div class="text-center">
              <a href="<?= h($baseUrl) ?>/UserLoggedInPage.php" class="btn btn-outline-success px-4">
                <i class="bi bi-qr-code me-2"></i> View My QR Code
              </a>
            </div>
          </div>
        </div>

      </div>
    <?php endif; ?>

  </main>

  <!-- ================= FOOTER ================= -->
  <footer class="text-center py-4 mt-auto">
    <p class="text-muted mb-0">&copy; <?= date('Y') ?> <?= h(SITE_NAME) ?>. All rights reserved.</p>
  </footer>

  <!-- Bootstrap JavaScript -->
  <script src="../js/bootstrap.bundle.min.js"></script>
</body>

</html>