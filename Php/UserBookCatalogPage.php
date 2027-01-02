<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
  session_start();
}
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/function.php';

requireRole(['teacher', 'student']);

$role = currentRole();
$baseUrl = rtrim(BASE_URL, '/');
$pageTitle = 'Book Catalog';

// --- 1. Handle Search Query ---
$searchQuery = trim($_GET['q'] ?? '');

// --- 2. Fetch Books from Database ---
$sql = "SELECT b.book_id, b.title, b.author, b.category,
               COUNT(CASE WHEN bc.status IN ('available', 'on_loan') THEN 1 END) AS total_copies,
               SUM(CASE WHEN bc.status = 'available' THEN 1 ELSE 0 END) AS available_copies
        FROM books b
        LEFT JOIN book_copies bc ON bc.book_id = b.book_id";

$params = [];
if ($searchQuery !== '') {
  $sql .= " WHERE b.title LIKE ? OR b.author LIKE ?";
  $params = ["%$searchQuery%", "%$searchQuery%"];
}
$sql .= " GROUP BY b.book_id ORDER BY b.title ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$books = $stmt->fetchAll();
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
      box-shadow: 0 4px 6px rgba(0, 0, 0, 0.02);
    }

    /* Hover effect for the book cards */
    .book-card {
      transition: transform 0.2s ease-in-out, box-shadow 0.2s ease-in-out;
      border: 1px solid #e0e0e0;
      border-radius: 8px;
    }

    .book-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 10px 20px rgba(0, 0, 0, 0.08);
    }
  </style>
</head>

<body>
  <!-- ================= HEADER / NAVBAR ================= -->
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
  <!-- ================= END HEADER ================= -->

  <!-- ================= MAIN CONTENT ================= -->
  <div class="container mt-5">
    <div class="w-100" style="max-width: 1100px; margin: 0 auto;">

      <!-- Search Section -->
      <div class="custom-card mb-4">
        <h1 class="fw-bold mb-3" style="color: #1f3f35;">Book Catalog</h1>
        <p class="text-muted mb-4">Search and discover available books in our library.</p>

        <form method="get" action="" class="d-flex gap-2">
          <div class="input-group input-group-lg">
            <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
            <input type="text" name="q" class="form-control" placeholder="Search by title or author..."
              value="<?= h($searchQuery) ?>">
            <button type="submit" class="btn btn-success px-4">Search</button>
          </div>
        </form>
      </div>

      <!-- Results Section -->
      <?php if (empty($books)): ?>
        <div class="alert alert-warning text-center py-5" role="alert">
          <i class="bi bi-journal-x fs-1 d-block mb-3"></i>
          <h4 class="alert-heading fw-bold">No books found!</h4>
          <p class="mb-0">We couldn't find any books matching your search. Try different keywords.</p>
        </div>
      <?php else: ?>

        <div class="row g-4">
          <?php foreach ($books as $b): ?>
            <div class="col-md-6 col-lg-4">
              <div class="card h-100 book-card">
                <div class="card-body p-4 d-flex flex-column">

                  <!-- Category Badge -->
                  <div class="mb-3">
                    <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-25">
                      <i class="bi bi-tag-fill me-1"></i><?= h($b['category']) ?>
                    </span>
                  </div>

                  <!-- Title and Author -->
                  <h5 class="card-title fw-bold text-dark mb-1"><?= h($b['title']) ?></h5>
                  <p class="text-muted mb-4"><i class="bi bi-person me-1"></i><?= h($b['author']) ?></p>

                  <!-- Availability Status (Pushed to bottom) -->
                  <div class="mt-auto d-flex justify-content-between align-items-center border-top pt-3">
                    <?php if ((int) $b['available_copies'] > 0): ?>
                      <span class="text-success fw-bold small">
                        <i class="bi bi-check-circle-fill me-1"></i> Available
                      </span>
                      <span class="badge bg-success rounded-pill">
                        <?= (int) $b['available_copies'] ?> / <?= (int) $b['total_copies'] ?> Copies
                      </span>
                    <?php else: ?>
                      <span class="text-danger fw-bold small">
                        <i class="bi bi-x-circle-fill me-1"></i> Unavailable
                      </span>
                      <span class="badge bg-danger rounded-pill">
                        All on loan
                      </span>
                    <?php endif; ?>
                  </div>

                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>

        <div class="alert alert-info mt-5 d-flex align-items-center shadow-sm">
          <i class="bi bi-info-circle-fill fs-4 me-3"></i>
          <div>
            <strong>How to borrow:</strong> To borrow a book, bring the physical book and your member QR code to the
            circulation desk.
          </div>
        </div>

      <?php endif; ?>

    </div>
  </div>

  <!-- ================= FOOTER ================= -->
  <footer class="text-center py-4 mt-auto">
    <p class="text-muted mb-0"><?= h(SITE_NAME) ?> &middot; 2026</p>
  </footer>

  <script src="../js/bootstrap.bundle.min.js"></script>
</body>

</html>