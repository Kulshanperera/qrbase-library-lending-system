<?php

// Start the session FIRST before checking roles
if (session_status() !== PHP_SESSION_ACTIVE) {
  session_start();
}

// Load dependencies
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/function.php';

// Check role
requireRole('admin');

$role = currentRole();
$baseUrl = rtrim(BASE_URL, '/');
$pageTitle = 'Book Catalog';

$error = '';
$success = '';

// --- Check for Flash Messages from Redirects ---
if (isset($_SESSION['flash_error'])) {
  $error = $_SESSION['flash_error'];
  unset($_SESSION['flash_error']);
}
if (isset($_SESSION['flash_success'])) {
  $success = $_SESSION['flash_success'];
  unset($_SESSION['flash_success']);
}

// --- 6. Handle AJAX One-Time QR Download Tracking ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_qr_downloaded'])) {
  $copyId = (int) ($_POST['copy_id'] ?? 0);
  
  $stmt = $pdo->prepare("UPDATE book_copies SET qr_downloaded = 1 WHERE copy_id = ? AND qr_downloaded = 0");
  $stmt->execute([$copyId]);
  
  echo json_encode(['status' => 'success']);
  exit;
}

// --- 1. Add a new book ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_book'])) {
  $title = trim($_POST['title'] ?? '');
  $author = trim($_POST['author'] ?? '');
  $isbn = trim($_POST['isbn'] ?? '');
  $category = trim($_POST['category'] ?? '');
  $publisher = trim($_POST['publisher'] ?? '');

  if ($title === '') {
    $error = 'Title is required.';
  } else {
    $stmt = $pdo->prepare(
      "INSERT INTO books (title, author, isbn, category, publisher, added_by) VALUES (?, ?, ?, ?, ?, ?)"
    );
    $stmt->execute([$title, $author, $isbn, $category, $publisher, currentUserId()]);
    $_SESSION['flash_success'] = 'Added "' . h($title) . '" to the catalog. Add copies below to generate QR code.';
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
  }
}

// --- 2. Update existing book ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_book'])) {
  $bookId = (int) ($_POST['book_id'] ?? 0);
  $title = trim($_POST['title'] ?? '');
  $author = trim($_POST['author'] ?? '');
  $isbn = trim($_POST['isbn'] ?? '');
  $category = trim($_POST['category'] ?? '');
  $publisher = trim($_POST['publisher'] ?? '');

  if ($title === '') {
    $error = 'Title is required.';
  } else {
    $stmt = $pdo->prepare(
      "UPDATE books SET title = ?, author = ?, isbn = ?, category = ?, publisher = ? WHERE book_id = ?"
    );
    $stmt->execute([$title, $author, $isbn, $category, $publisher, $bookId]);
    $_SESSION['flash_success'] = 'Book details updated successfully.';
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
  }
}

// --- 3. Add a copy ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_copy'])) {
  $bookId = (int) $_POST['book_id'];
  $qr = generateUniqueToken('BK-');

  $stmt = $pdo->prepare("INSERT INTO book_copies (book_id, qr_code, status, qr_downloaded) VALUES (?, ?, 'available', 0)");
  $stmt->execute([$bookId, $qr]);
  $_SESSION['flash_success'] = 'New copy added with QR code ' . $qr . '.';
  header('Location: ' . $_SERVER['PHP_SELF'] . '?view=' . $bookId);
  exit;
}

// --- 4. Soft Delete a single book copy ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_copy'])) {
  $copyId = (int) $_POST['copy_id'];
  $bookId = (int) $_POST['book_id'];

  $stmt = $pdo->prepare(
    "SELECT COUNT(*) as c FROM loans WHERE copy_id = ? AND return_date IS NULL"
  );
  $stmt->execute([$copyId]);
  $result = $stmt->fetch();

  if ($result['c'] > 0) {
    $_SESSION['flash_error'] = 'Cannot remove this book copy — it is currently on loan to a member. Please return it first.';
  } else {
    $stmt = $pdo->prepare("UPDATE book_copies SET status = 'removed' WHERE copy_id = ?");
    $stmt->execute([$copyId]);
    $_SESSION['flash_success'] = 'Book copy removed successfully. Its QR code is now inactive.';
  }
  
  header('Location: ' . $_SERVER['PHP_SELF'] . '?view=' . $bookId);
  exit;
}

// --- 5. Delete a book ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_book'])) {
  $bookId = (int) $_POST['book_id'];
  
  $stmt = $pdo->prepare(
    "SELECT COUNT(*) as c FROM loans l 
     JOIN book_copies bc ON bc.copy_id = l.copy_id
     WHERE bc.book_id = ? AND l.return_date IS NULL"
  );
  $stmt->execute([$bookId]);
  $result = $stmt->fetch();

  if ($result['c'] > 0) {
    $_SESSION['flash_error'] = 'Cannot remove this title — one or more copies are currently on loan.';
  } else {
    $stmt = $pdo->prepare(
      "SELECT COUNT(*) as c FROM loans l
       JOIN book_copies bc ON bc.copy_id = l.copy_id
       WHERE bc.book_id = ?"
    );
    $stmt->execute([$bookId]);
    $loanHistory = $stmt->fetch()['c'];

    if ($loanHistory > 0) {
      $_SESSION['flash_error'] = 'Cannot hard-delete this title because it has past loan history.';
    } else {
      $stmt = $pdo->prepare("DELETE FROM books WHERE book_id = ?");
      $stmt->execute([$bookId]);
      $_SESSION['flash_success'] = 'Book removed from the catalog.';
    }
  }
  header('Location: ' . $_SERVER['PHP_SELF']);
  exit;
}

// --- Fetch all books with ACTIVE (non-removed) copy counts ---
$books = $pdo->query(
  "SELECT b.*, 
          COUNT(CASE WHEN bc.status IN ('available', 'on_loan') THEN 1 END) AS total_copies,
          SUM(CASE WHEN bc.status = 'available' THEN 1 ELSE 0 END) AS available_copies
   FROM books b 
   LEFT JOIN book_copies bc ON bc.book_id = b.book_id
   GROUP BY b.book_id 
   ORDER BY b.title ASC"
)->fetchAll();

// --- Fetch data for "Manage Copies" (view) ---
$viewId = isset($_GET['view']) ? (int) $_GET['view'] : null;
$copies = [];
$viewBook = null;
if ($viewId) {
  $stmt = $pdo->prepare("SELECT * FROM books WHERE book_id = ?");
  $stmt->execute([$viewId]);
  $viewBook = $stmt->fetch();

  $stmt = $pdo->prepare(
    "SELECT * FROM book_copies 
     WHERE book_id = ? AND status IN ('available', 'on_loan') 
     ORDER BY copy_id ASC"
  );
  $stmt->execute([$viewId]);
  $copies = $stmt->fetchAll();
}

// --- Fetch data for "Edit Book" (edit) ---
$editId = isset($_GET['edit']) ? (int) $_GET['edit'] : null;
$editBook = null;
if ($editId) {
  $stmt = $pdo->prepare("SELECT * FROM books WHERE book_id = ?");
  $stmt->execute([$editId]);
  $editBook = $stmt->fetch();
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= h($pageTitle) ?> | Library Lending System</title>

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

    /* Compact Catalog Book Card */
    .catalog-book-card {
      border: 1px solid #e0e0e0;
      border-radius: 8px;
      background: #ffffff;
      transition: transform 0.15s ease, box-shadow 0.15s ease;
    }

    .catalog-book-card:hover {
      transform: translateY(-3px);
      box-shadow: 0 6px 14px rgba(0,0,0,0.08);
    }

    .catalog-book-card .card-body {
      padding: 1rem;
    }
  </style>
</head>

<body>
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

  <div class="container mt-5">
    <div class="w-100" style="max-width: 1050px; margin: 0 auto;">

      <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show shadow-sm">
          <i class="bi bi-exclamation-triangle-fill me-2"></i> <?= h($error) ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
      <?php endif; ?>
      <?php if ($success): ?>
        <div class="alert alert-success alert-dismissible fade show shadow-sm">
          <i class="bi bi-check-circle-fill me-2"></i> <?= h($success) ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
      <?php endif; ?>

      <!-- Card 1: Add Book Form -->
      <div class="custom-card">
        <div class="d-flex align-items-center mb-4">
          <div class="bg-success bg-opacity-10 p-3 rounded-circle me-3">
            <i class="bi bi-journal-plus text-success fs-3"></i>
          </div>
          <div>
            <h2 class="fw-bold mb-0" style="color: #1f3f35;">Add New Book</h2>
            <p class="text-muted mb-0" style="font-size: 14px;">Fill in the details below to add a new title to the catalog.</p>
          </div>
        </div>

        <form class="needs-validation" method="post" action="" novalidate>
          <div class="form-floating mb-3">
            <input type="text" name="title" class="form-control" id="bookTitle" placeholder="Book Title" required>
            <label for="bookTitle"><i class="bi bi-book me-2 text-muted"></i>Book Title <span class="text-danger">*</span></label>
            <div class="invalid-feedback">Please enter the book title.</div>
          </div>

          <div class="row g-3 mb-3">
            <div class="col-md-6">
              <div class="form-floating">
                <input type="text" name="author" class="form-control" id="bookAuthor" placeholder="Book Author" required>
                <label for="bookAuthor"><i class="bi bi-person me-2 text-muted"></i>Book Author <span class="text-danger">*</span></label>
                <div class="invalid-feedback">Please enter the author.</div>
              </div>
            </div>
            <div class="col-md-6">
              <div class="form-floating">
                <input type="text" name="isbn" class="form-control" id="bookIsbn" placeholder="Book ISBN" required>
                <label for="bookIsbn"><i class="bi bi-upc-scan me-2 text-muted"></i>Book ISBN <span class="text-danger">*</span></label>
                <div class="invalid-feedback">Please enter the ISBN.</div>
              </div>
            </div>
          </div>

          <div class="row g-3 mb-3">
            <div class="col-md-6">
              <div class="form-floating">
                <input class="form-control" list="categoryOptions" id="bookCategory" name="category"
                  placeholder="Type to search category..." required>
                <label for="bookCategory"><i class="bi bi-tags me-2 text-muted"></i>Book Category <span class="text-danger">*</span></label>
                <datalist id="categoryOptions">
                  <option value="Art & Design">
                  <option value="Biography">
                  <option value="Business & Economics">
                  <option value="Children's Books">
                  <option value="Classic Fiction">
                  <option value="Comics & Graphic Novels">
                  <option value="Computer Science">
                  <option value="Cookbooks">
                  <option value="Education & Teaching">
                  <option value="Engineering">
                  <option value="Fantasy">
                  <option value="Health & Fitness">
                  <option value="History">
                  <option value="Horror">
                  <option value="Law">
                  <option value="Mathematics">
                  <option value="Medicine">
                  <option value="Mystery">
                  <option value="Philosophy">
                  <option value="Poetry">
                  <option value="Politics">
                  <option value="Psychology">
                  <option value="Religion & Spirituality">
                  <option value="Romance">
                  <option value="Science">
                  <option value="Science Fiction">
                  <option value="Self-Help">
                  <option value="Software Engineering">
                  <option value="Sports">
                  <option value="Thriller">
                  <option value="Travel">
                </datalist>
                <div class="invalid-feedback">Please select or type a category.</div>
              </div>
            </div>

            <div class="col-md-6">
              <div class="form-floating">
                <input type="text" name="publisher" class="form-control" id="bookPublisher" placeholder="Book Publisher" required>
                <label for="bookPublisher"><i class="bi bi-building me-2 text-muted"></i>Book Publisher <span class="text-danger">*</span></label>
                <div class="invalid-feedback">Please enter the publisher.</div>
              </div>
            </div>
          </div>

          <div class="d-flex justify-content-end mt-4">
            <button class="btn btn-issue px-5 py-2 fs-5 rounded-pill" type="submit" name="add_book">
              <i class="bi bi-check-circle me-2"></i> Save Book
            </button>
          </div>
        </form>
      </div>

      <!-- Card 2: Graphical Catalog Grid (Space-Saving) -->
      <div class="custom-card">
        <h2 class="fw-bold mb-4" style="color: #1f3f35;">Current Catalog</h2>

        <?php if (empty($books)): ?>
          <div class="alert alert-warning mb-0">No books in the catalog yet.</div>
        <?php else: ?>
          <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-3">
            <?php foreach ($books as $b): ?>
              <div class="col">
                <div class="catalog-book-card h-100 d-flex flex-column justify-content-between">
                  <div class="card-body">
                    
                    <!-- Category & Copies Row -->
                    <div class="d-flex justify-content-between align-items-start mb-2">
                      <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-25" style="font-size: 11px;">
                        <i class="bi bi-tag-fill me-1"></i><?= h($b['category']) ?>
                      </span>
                      
                      <?php if ((int) $b['total_copies'] === 0): ?>
                        <span class="badge bg-danger" style="font-size: 11px;">No Copies</span>
                      <?php else: ?>
                        <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25" style="font-size: 11px;">
                          <?= (int) $b['available_copies'] ?> / <?= (int) $b['total_copies'] ?> available
                        </span>
                      <?php endif; ?>
                    </div>

                    <!-- Title -->
                    <h5 class="fw-bold text-dark mb-1" style="font-size: 16px;"><?= h($b['title']) ?></h5>

                    <!-- Author -->
                    <p class="text-muted mb-2" style="font-size: 13px;">
                      <i class="bi bi-person me-1"></i><?= h($b['author']) ?>
                    </p>

                    <!-- ISBN & Publisher compact info -->
                    <div class="text-muted mb-2" style="font-size: 12px;">
                      <div><strong>ISBN:</strong> <?= h($b['isbn']) ?></div>
                      <div><strong>Publisher:</strong> <?= h($b['publisher']) ?></div>
                    </div>

                  </div>

                  <!-- 3 Action Buttons at Bottom of Card -->
                  <div class="card-footer bg-transparent border-top p-2">
                    <div class="d-flex gap-1 justify-content-between">
                      <a href="?edit=<?= (int) $b['book_id'] ?>" class="btn btn-sm btn-outline-secondary flex-fill" title="Edit">
                        <i class="bi bi-pencil"></i>
                      </a>
                      <a href="?view=<?= (int) $b['book_id'] ?>" class="btn btn-sm btn-outline-primary flex-fill" title="Add Copy">
                        <i class="bi bi-qr-code"></i>
                      </a>
                      <form method="post" class="flex-fill d-flex" onsubmit="return confirm('Remove this title from the catalog?');">
                        <input type="hidden" name="delete_book" value="1">
                        <input type="hidden" name="book_id" value="<?= (int) $b['book_id'] ?>">
                        <button type="submit" class="btn btn-sm btn-outline-danger w-100" title="Remove">
                          <i class="bi bi-trash"></i>
                        </button>
                      </form>
                    </div>
                  </div>

                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>

      <!-- Card 3: Edit Book Form -->
      <?php if ($editBook): ?>
        <div class="custom-card">
          <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="fw-bold mb-0" style="color: #1f3f35;">Edit Book Details</h2>
            <a href="AdminAddBooks.php" class="btn btn-sm btn-outline-secondary">Cancel</a>
          </div>

          <form method="post" action="" class="needs-validation" novalidate>
            <input type="hidden" name="book_id" value="<?= (int) $editBook['book_id'] ?>">

            <div class="form-floating mb-3">
              <input type="text" name="title" class="form-control" id="editTitle" value="<?= h($editBook['title']) ?>" required>
              <label for="editTitle"><i class="bi bi-book me-2 text-muted"></i>Book Title <span class="text-danger">*</span></label>
            </div>

            <div class="row g-3 mb-3">
              <div class="col-md-6">
                <div class="form-floating">
                  <input type="text" name="author" class="form-control" id="editAuthor" value="<?= h($editBook['author']) ?>" required>
                  <label for="editAuthor"><i class="bi bi-person me-2 text-muted"></i>Book Author <span class="text-danger">*</span></label>
                </div>
              </div>
              <div class="col-md-6">
                <div class="form-floating">
                  <input type="text" name="isbn" class="form-control" id="editIsbn" value="<?= h($editBook['isbn']) ?>" required>
                  <label for="editIsbn"><i class="bi bi-upc-scan me-2 text-muted"></i>Book ISBN <span class="text-danger">*</span></label>
                </div>
              </div>
            </div>

            <div class="row g-3 mb-4">
              <div class="col-md-6">
                <div class="form-floating">
                  <input class="form-control" list="categoryOptions" id="editCategory" name="category"
                    value="<?= h($editBook['category']) ?>" placeholder="Type to search category..." required>
                  <label for="editCategory"><i class="bi bi-tags me-2 text-muted"></i>Book Category <span class="text-danger">*</span></label>
                </div>
              </div>
              <div class="col-md-6">
                <div class="form-floating">
                  <input type="text" name="publisher" class="form-control" id="editPublisher" value="<?= h($editBook['publisher']) ?>" required>
                  <label for="editPublisher"><i class="bi bi-building me-2 text-muted"></i>Book Publisher <span class="text-danger">*</span></label>
                </div>
              </div>
            </div>

            <div class="d-flex justify-content-end mt-4">
              <button class="btn btn-issue px-5 py-2 fs-5 rounded-pill" type="submit" name="update_book">
                <i class="bi bi-save me-2"></i> Update Book
              </button>
            </div>
          </form>
        </div>
      <?php endif; ?>

      <!-- Card 4: Manage Copies -->
      <?php if ($viewBook): ?>
        <div class="custom-card">
          <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="fw-bold mb-0" style="color: #1f3f35;">Copies of "<?= h($viewBook['title']) ?>"</h2>
            <a href="AdminAddBooks.php" class="btn btn-sm btn-outline-secondary">Close</a>
          </div>

          <form method="post" class="mb-4 p-3 bg-light rounded border">
            <input type="hidden" name="add_copy" value="1">
            <input type="hidden" name="book_id" value="<?= (int) $viewBook['book_id'] ?>">

            <div class="row align-items-end">
              <div class="col-md-8">
                <p class="mb-0 text-muted">Click the button to generate a unique QR code and add a new physical copy of this book to the system.</p>
              </div>
              <div class="col-md-4 text-md-end mt-2 mt-md-0">
                <button type="submit" class="btn btn-issue w-100">Add Copy & Generate QR</button>
              </div>
            </div>
          </form>

          <?php if (empty($copies)): ?>
            <div class="alert alert-warning mb-0">
              <i class="bi bi-exclamation-triangle me-2"></i> No active copies for this title.
            </div>
          <?php else: ?>
            <div class="d-flex flex-wrap gap-4">
              <?php foreach ($copies as $i => $c): ?>
                <div class="card text-center shadow-sm" style="width: 190px; background: #ffffff;">
                  <div class="card-body p-3 d-flex flex-column align-items-center">
                    
                    <!-- White background wrapper around the QR code -->
                    <div class="bg-white p-2 rounded border mb-2">
                      <div id="copy-qr-<?= $i ?>" class="d-flex justify-content-center"></div>
                    </div>

                    <p class="mb-1 font-monospace" style="font-size:12px;"><?= h($c['qr_code']) ?></p>

                    <?php if ($c['status'] === 'available'): ?>
                      <span class="badge bg-success mb-2">Available</span>
                    <?php else: ?>
                      <span class="badge bg-warning text-dark mb-2">On Loan</span>
                    <?php endif; ?>

                    <!-- One-Time Download QR Button -->
                    <button type="button" 
                      class="btn btn-sm btn-outline-success w-100 mb-2 download-qr-btn"
                      id="dl-btn-<?= (int)$c['copy_id'] ?>"
                      data-copy-id="<?= (int)$c['copy_id'] ?>"
                      data-qr-id="copy-qr-<?= $i ?>"
                      data-token="<?= h($c['qr_code']) ?>"
                      <?= !empty($c['qr_downloaded']) ? 'disabled' : '' ?>>
                      <i class="bi bi-download me-1"></i>
                      <?= !empty($c['qr_downloaded']) ? 'Downloaded' : 'Download QR' ?>
                    </button>

                    <form method="post" onsubmit="return confirm('Remove this book copy? Its QR code will be deactivated.');">
                      <input type="hidden" name="delete_copy" value="1">
                      <input type="hidden" name="copy_id" value="<?= (int)$c['copy_id'] ?>">
                      <input type="hidden" name="book_id" value="<?= (int)$viewBook['book_id'] ?>">
                      <button type="submit" class="btn btn-sm btn-outline-danger w-100">
                        <i class="bi bi-trash"></i> Remove Copy
                      </button>
                    </form>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>

            <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
            <script>
              // 1. Draw QR codes on page
              <?php foreach ($copies as $i => $c): ?>
                new QRCode(document.getElementById("copy-qr-<?= $i ?>"), {
                  text: "<?= h($c['qr_code']) ?>",
                  width: 120,
                  height: 120,
                  colorDark : "#000000",
                  colorLight : "#ffffff"
                });
              <?php endforeach; ?>

              // 2. Handle One-Time QR Download with Solid White Background
              document.querySelectorAll('.download-qr-btn').forEach(button => {
                button.addEventListener('click', function () {
                  const copyId = this.getAttribute('data-copy-id');
                  const qrId = this.getAttribute('data-qr-id');
                  const token = this.getAttribute('data-token');
                  const qrContainer = document.getElementById(qrId);

                  const sourceCanvas = qrContainer.querySelector('canvas');
                  const sourceImg = qrContainer.querySelector('img');

                  if (!sourceCanvas && !sourceImg) {
                    alert('QR Code image not ready yet.');
                    return;
                  }

                  // Create a temporary canvas with a solid white background + padding
                  const padding = 20;
                  const qrSize = 120;
                  const finalSize = qrSize + (padding * 2);

                  const tempCanvas = document.createElement('canvas');
                  tempCanvas.width = finalSize;
                  tempCanvas.height = finalSize;
                  const ctx = tempCanvas.getContext('2d');

                  // Fill solid white background
                  ctx.fillStyle = '#ffffff';
                  ctx.fillRect(0, 0, finalSize, finalSize);

                  // Draw the QR code centered on the white canvas
                  if (sourceCanvas) {
                    ctx.drawImage(sourceCanvas, padding, padding, qrSize, qrSize);
                    triggerDownload(tempCanvas.toDataURL('image/png'), token, this, copyId);
                  } else if (sourceImg) {
                    const img = new Image();
                    img.onload = function () {
                      ctx.drawImage(img, padding, padding, qrSize, qrSize);
                      triggerDownload(tempCanvas.toDataURL('image/png'), token, button, copyId);
                    };
                    img.src = sourceImg.src;
                  }
                });
              });

              function triggerDownload(dataUrl, token, btnElement, copyId) {
                const link = document.createElement('a');
                link.href = dataUrl;
                link.download = 'QR_' + token + '.png';
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);

                // Disable button permanently
                btnElement.disabled = true;
                btnElement.classList.remove('btn-outline-success');
                btnElement.classList.add('btn-secondary');
                btnElement.innerHTML = '<i class="bi bi-check-circle me-1"></i> Downloaded';

                // Update DB
                const formData = new FormData();
                formData.append('mark_qr_downloaded', '1');
                formData.append('copy_id', copyId);

                fetch(window.location.href, {
                  method: 'POST',
                  body: formData
                });
              }
            </script>
            <p class="text-muted mt-3" style="font-size:13px;">Each QR code can only be downloaded once with a printable white background.</p>
          <?php endif; ?>
        </div>
      <?php endif; ?>

    </div>
  </div>

  <footer class="text-center py-4 mt-auto">
    <p class="text-muted mb-0">Library Lending System &middot; 2026</p>
  </footer>

  <script src="../js/bootstrap.bundle.min.js"></script>

  <script>
    (function () {
      'use strict'
      var forms = document.querySelectorAll('.needs-validation')
      Array.prototype.slice.call(forms)
        .forEach(function (form) {
          form.addEventListener('submit', function (event) {
            if (!form.checkValidity()) {
              event.preventDefault()
              event.stopPropagation()
            }
            form.classList.add('was-validated')
          }, false)
        })
    })();
  </script>
</body>

</html>