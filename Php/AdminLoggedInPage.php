<?php

// Start the session FIRST before checking roles
if (session_status() !== PHP_SESSION_ACTIVE) {
  session_start();
}

// Load dependencies
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/function.php';

// Check the role
requireRole('admin');

// Set variables
$role = currentRole();
$baseUrl = rtrim(BASE_URL, '/');
$pageTitle = 'Admin Dashboard';

// --- Fetch Dashboard Stats ---
try {
  $totalBooks = $pdo->query("SELECT COUNT(*) FROM books")->fetchColumn();
  $totalMembers = $pdo->query("SELECT COUNT(*) FROM users WHERE role IN ('student', 'teacher')")->fetchColumn();
  $totalStaff = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'staff'")->fetchColumn();
  $booksOnLoan = $pdo->query("SELECT COUNT(*) FROM loans WHERE return_date IS NULL")->fetchColumn();
  $overdueBooks = $pdo->query("SELECT COUNT(*) FROM loans WHERE return_date IS NULL AND due_date < NOW()")->fetchColumn();
} catch (PDOException $e) {
  $totalBooks = $totalMembers = $totalStaff = $booksOnLoan = $overdueBooks = 0;
}

// --- Fetch Currently On Loan Books Details ---
try {
  $stmt = $pdo->query(
    "SELECT l.loan_id, l.checkout_date, l.due_date, l.renewal_count,
                b.title, bc.qr_code, u.full_name, u.email
         FROM loans l
         JOIN book_copies bc ON bc.copy_id = l.copy_id
         JOIN books b ON b.book_id = bc.book_id
         JOIN users u ON u.user_id = l.member_id
         WHERE l.return_date IS NULL
         ORDER BY l.due_date ASC"
  );
  $onLoanList = $stmt->fetchAll();
} catch (PDOException $e) {
  $onLoanList = [];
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
  
  <style>
    body {
      background-color: #f3ebd9;
      color: #212529;
    }

    .custom-card {
      background-color: #ffffff;
      border: 1px solid #e0e0e0;
      border-radius: 8px;
      padding: 1.5rem;
      margin-bottom: 2rem;
      box-shadow: 0 4px 6px rgba(0,0,0,0.02);
      transition: transform 0.2s ease-in-out;
    }

    .custom-card:hover {
      transform: translateY(-3px);
      box-shadow: 0 6px 12px rgba(0,0,0,0.05);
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

    .stat-icon {
      font-size: 2.5rem;
      opacity: 0.8;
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
        <ul class="navbar-nav ms-auto mb-2 mb-lg-0 align-items-lg-center">
          <li class="nav-item">
            <a class="nav-link<?= isActive('AdminLoggedInPage.php') ? ' active' : '' ?>"
              <?= isActive('AdminLoggedInPage.php') ? 'aria-current="page"' : '' ?>
              href="<?= h($baseUrl) ?>/AdminLoggedInPage.php">Dashboard</a>
          </li>
          <li class="nav-item">
            <a class="nav-link<?= isActive('AdminAddUsersPage.php') ? ' active' : '' ?>"
              <?= isActive('AdminAddUsersPage.php') ? 'aria-current="page"' : '' ?>
              href="<?= h($baseUrl) ?>/AdminAddUsersPage.php">Users</a>
          </li>
          <li class="nav-item">
            <a class="nav-link<?= isActive('AdminAddBooks.php') ? ' active' : '' ?>"
              <?= isActive('AdminAddBooks.php') ? 'aria-current="page"' : '' ?>
              href="<?= h($baseUrl) ?>/AdminAddBooks.php">Catalog</a>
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
    <div class="w-100 mx-auto" style="max-width: 1100px;">

      <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="fw-bold mb-0" style="color: #1f3f35;">Admin Dashboard</h1>
        <span class="text-muted"><?= date('F j, Y') ?></span>
      </div>

      <!-- Row 1: Stat Cards -->
      <div class="row g-4 mb-4">

        <!-- Total Books -->
        <div class="col-md-6 col-lg-3">
          <div class="custom-card h-100 border-start border-4 border-success">
            <div class="d-flex justify-content-between align-items-center">
              <div>
                <p class="text-muted mb-1 fw-semibold" style="font-size: 14px;">Book Catalog</p>
                <h2 class="mb-0 fw-bold"><?= $totalBooks ?></h2>
              </div>
              <i class="bi bi-book text-success stat-icon"></i>
            </div>
          </div>
        </div>

        <!-- Total Members -->
        <div class="col-md-6 col-lg-3">
          <div class="custom-card h-100 border-start border-4 border-primary">
            <div class="d-flex justify-content-between align-items-center">
              <div>
                <p class="text-muted mb-1 fw-semibold" style="font-size: 14px;">Total Members</p>
                <h2 class="mb-0 fw-bold"><?= $totalMembers ?></h2>
              </div>
              <i class="bi bi-people text-primary stat-icon"></i>
            </div>
          </div>
        </div>

        <!-- Total Staff -->
        <div class="col-md-6 col-lg-3">
          <div class="custom-card h-100 border-start border-4 border-info">
            <div class="d-flex justify-content-between align-items-center">
              <div>
                <p class="text-muted mb-1 fw-semibold" style="font-size: 14px;">Total Staff</p>
                <h2 class="mb-0 fw-bold"><?= $totalStaff ?></h2>
              </div>
              <i class="bi bi-person-badge text-info stat-icon"></i>
            </div>
          </div>
        </div>

        <!-- Overdue Books -->
        <div class="col-md-6 col-lg-3">
          <div class="custom-card h-100 border-start border-4 border-danger">
            <div class="d-flex justify-content-between align-items-center">
              <div>
                <p class="text-muted mb-1 fw-semibold" style="font-size: 14px;">Overdue Books</p>
                <h2 class="mb-0 fw-bold"><?= $overdueBooks ?></h2>
              </div>
              <i class="bi bi-exclamation-triangle text-danger stat-icon"></i>
            </div>
          </div>
        </div>

      </div>

      <!-- Row 2: Quick Actions & On Loan Stats -->
      <div class="row g-4 mb-4">
        <div class="col-12">
          <div class="custom-card">
            <div class="row align-items-center">
              <div class="col-md-8">
                <h4 class="fw-bold mb-3" style="color: #1f3f35;">Quick Actions</h4>
                <div class="d-flex gap-2 flex-wrap">
                  <a class="btn btn-issue py-2 px-4" href="AdminAddBooks.php">
                    <i class="bi bi-plus-circle me-2"></i> Add New Book
                  </a>
                  <a class="btn btn-issue py-2 px-4" href="AdminAddUsersPage.php">
                    <i class="bi bi-person-plus me-2"></i> Register Staff
                  </a>
                </div>
              </div>
              <div class="col-md-4 text-md-end mt-4 mt-md-0 border-md-start">
                <p class="text-muted mb-1 fw-semibold" style="font-size: 14px;">Books Currently On Loan</p>
                <div class="d-flex align-items-center justify-content-md-end">
                  <h2 class="mb-0 fw-bold me-2"><?= $booksOnLoan ?></h2>
                  <span class="badge bg-success bg-opacity-10 text-success rounded-pill">Active</span>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Row 3: Currently On Loan Books Section -->
      <div class="row g-4 mb-4">
        <div class="col-12">
          <div class="custom-card">
            <div class="d-flex justify-content-between align-items-center mb-4">
              <div>
                <h4 class="fw-bold mb-0" style="color: #1f3f35;">Currently On Loan Books</h4>
                <p class="text-muted mb-0" style="font-size: 13px;">All books currently issued to members and not yet
                  returned.</p>
              </div>
              <span class="badge bg-success rounded-pill px-3 py-2"><?= count($onLoanList) ?> Active</span>
            </div>

            <?php if (empty($onLoanList)): ?>
              <div class="alert alert-info mb-0">
                <i class="bi bi-info-circle me-2"></i> No books are currently on loan.
              </div>
            <?php else: ?>
              <div class="table-responsive">
                <table class="table table-hover table-bordered align-middle mb-0">
                  <thead class="table-light">
                    <tr>
                      <th>Book Title</th>
                      <th>Member</th>
                      <th>Copy QR</th>
                      <th>Checkout Date</th>
                      <th>Due Date</th>
                      <th class="text-center">Status</th>
                    </tr>
                  </thead>
                  <tbody>
              <?php foreach ($onLoanList as $loan): ?>
                <tr>
                  <td class="fw-semibold"><?= h($loan['title']) ?></td>
                  <td>
                <?= h($loan['full_name']) ?><br>
                    <span class="text-muted" style="font-size: 12px;"><?= h($loan['email']) ?></span>
                  </td>
                  <td class="font-monospace" style="font-size: 12px;"><?= h($loan['qr_code']) ?></td>
                  <td><?= formatDate($loan['checkout_date']) ?></td>
                  <td><?= formatDate($loan['due_date']) ?></td>
                  <td class="text-center">
                <?php if (isOverdue($loan['due_date'])): ?>
                  <span class="badge bg-danger">
                    <i class="bi bi-exclamation-triangle me-1"></i><?= daysOverdue($loan['due_date']) ?>d overdue
                  </span>
                <?php elseif (isDueSoon($loan['due_date'])): ?>
                  <span class="badge bg-warning text-dark">
                    <i class="bi bi-clock me-1"></i>Due soon
                  </span>
                <?php else: ?>
                  <span class="badge bg-success">
                    <i class="bi bi-check-circle me-1"></i>On track
                  </span>
                <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            <?php endif; ?>
          </div>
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
</body>
</html>