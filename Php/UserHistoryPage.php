<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
  session_start();
}

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/function.php';

requireRole(['teacher', 'student']);

$role = currentRole();
$baseUrl = rtrim(BASE_URL, '/');
$pageTitle = 'User History';

// Fetch history logic integrated here
$stmt = $pdo->prepare(
  "SELECT l.loan_id, l.checkout_date, l.due_date, l.return_date, l.renewal_count, b.title
     FROM loans l
     JOIN book_copies bc ON bc.copy_id = l.copy_id
     JOIN books b ON b.book_id = bc.book_id
     WHERE l.member_id = ?
     ORDER BY l.checkout_date DESC"
);
$stmt->execute([currentUserId()]);
$loans = $stmt->fetchAll();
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
      border-radius: 4px;
      padding: 2rem;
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
              href="<?= h($baseUrl) ?>/UserLoggedInPage.php">Dashboard</a>
          </li>
          <li class="nav-item">
            <a class="nav-link<?= isActive('UserBookCatalogPage.php') ? ' active' : '' ?>"
              href="<?= h($baseUrl) ?>/UserBookCatalogPage.php">Catalog</a>
          </li>
          <li class="nav-item">
            <a class="nav-link<?= isActive('UserHistoryPage.php') ? ' active' : '' ?>"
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

      <div class="custom-card">
        <h1 class="h3 mb-4">My Borrowing History</h1>

        <?php if (empty($loans)): ?>
          <p class="text-muted mb-0">You haven't borrowed anything yet.</p>
        <?php else: ?>
          <div class="table-responsive">
            <table class="table table-hover table-bordered align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th>Title</th>
                  <th>Checked out</th>
                  <th>Due</th>
                  <th>Returned</th>
                  <th>Renewals</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($loans as $l): ?>
                  <tr>
                    <td><?= h($l['title']) ?></td>
                    <td><?= formatDate($l['checkout_date']) ?></td>
                    <td><?= formatDate($l['due_date']) ?></td>
                    <td>
                      <?php if ($l['return_date']): ?>
                        <?= formatDate($l['return_date']) ?>
                      <?php else: ?>
                        <?php if (isOverdue($l['due_date'])): ?>
                          <span class="badge bg-danger"><i class="bi bi-exclamation-triangle me-1"></i>Overdue</span>
                        <?php else: ?>
                          <!-- Changed text here -->
                          <span class="badge bg-warning text-dark"><i class="bi bi-clock me-1"></i>Not Returned Yet</span>
                        <?php endif; ?>
                      <?php endif; ?>
                    </td>
                    <td><?= (int) $l['renewal_count'] ?></td>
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
    <p class="text-muted mb-0"><?= h(SITE_NAME) ?> &middot; 2026</p>
  </footer>

  <script src="../js/bootstrap.bundle.min.js"></script>
</body>

</html>