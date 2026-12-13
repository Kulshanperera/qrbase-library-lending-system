<?php

// Start the session FIRST before checking roles
if (session_status() !== PHP_SESSION_ACTIVE) {
  session_start();
}

// 3. Load your dependencies
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/function.php';

// 4. Now check the role
requireRole('admin');

// 5. Set variables
$role = currentRole();
$baseUrl = rtrim(BASE_URL, '/');
$pageTitle = 'Book Catalog';

// Initialize messages
$error = '';
$success = '';

// Add a new book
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
    $success = 'Added "' . h($title) . '" to the catalog. Add copies below to generate QR code.';
  }
}

// Add a copy
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_copy'])) {
  $bookId = (int) $_POST['book_id'];
  $qr = generateUniqueToken('BK-');

  $stmt = $pdo->prepare("INSERT INTO book_copies (book_id, qr_code) VALUES (?, ?)");
  $stmt->execute([$bookId, $qr]);
  $success = 'New copy added with QR code ' . $qr . '.';
}

// Delete a book 
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_book'])) {

  $bookId = (int) $_POST['book_id'];
  $stmt = $pdo->prepare(
    // Check if the deleting book has copies on loan
    "SELECT COUNT(*) as c FROM loans l 
     JOIN book_copies bc ON bc.copy_id = l.copy_id
     WHERE bc.book_id = ? AND l.return_date IS NULL"
  );
  $stmt->execute([$bookId]);
  $result = $stmt->fetch();

  if ($result['c'] > 0) {
    $error = 'Cannot remove this title - one or more copies are currently on loan.';
  } else {
    $stmt = $pdo->prepare("DELETE FROM books WHERE book_id = ?");
    $stmt->execute([$bookId]);
    $success = 'Book removed from the catalog.';
  }
}

// Fetch all books with copy counts 
$books = $pdo->query(
  "SELECT b.*, COUNT(bc.copy_id) AS total_copies,
  SUM(CASE WHEN bc.status = 'available' THEN 1 ELSE 0 END) AS available_copies
  FROM books b 
  LEFT JOIN book_copies bc ON bc.book_id = b.book_id
  GROUP BY b.book_id ORDER BY b.title ASC"
)->fetchAll();

// View specific book copies
$viewId = isset($_GET['view']) ? (int) $_GET['view'] : null;
$copies = [];
$viewBook = null;
if ($viewId) {
  $stmt = $pdo->prepare("SELECT * FROM books WHERE book_id = ?");
  $stmt->execute([$viewId]);
  $viewBook = $stmt->fetch();

  $stmt = $pdo->prepare("SELECT * FROM book_copies WHERE book_id = ? ORDER BY copy_id ASC");
  $stmt->execute([$viewId]);
  $copies = $stmt->fetchAll();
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
            <a class="nav-link<?= isActive('AdminAddBooks.php') ? ' active' : '' ?>" <?= isActive('AdminAddBooks.php') ? 'aria-current="page"' : '' ?> href="<?= h($baseUrl) ?>/AdminAddBooks.php">Catalog</a>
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

      <!-- Display Messages -->
      <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show">
          <?= h($error) ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
      <?php endif; ?>
      <?php if ($success): ?>
        <div class="alert alert-success alert-dismissible fade show">
          <?= h($success) ?>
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
            <p class="text-muted mb-0" style="font-size: 14px;">Fill in the details below to add a new title to the
              catalog.</p>
          </div>
        </div>

        <form class="needs-validation" method="post" action="" novalidate>

          <!-- Row 1: Title -->
          <div class="form-floating mb-3">
            <input type="text" name="title" class="form-control" id="bookTitle" placeholder="Book Title" required>
            <label for="bookTitle"><i class="bi bi-book me-2 text-muted"></i>Book Title <span
                class="text-danger">*</span></label>
            <div class="invalid-feedback">Please enter the book title.</div>
          </div>

          <!-- Row 2: Author & ISBN Side-by-Side -->
          <div class="row g-3 mb-3">
            <div class="col-md-6">
              <div class="form-floating">
                <input type="text" name="author" class="form-control" id="bookAuthor" placeholder="Book Author"
                  required>
                <label for="bookAuthor"><i class="bi bi-person me-2 text-muted"></i>Book Author <span
                    class="text-danger">*</span></label>
                <div class="invalid-feedback">Please enter the author.</div>
              </div>
            </div>
            <div class="col-md-6">
              <div class="form-floating">
                <input type="text" name="isbn" class="form-control" id="bookIsbn" placeholder="Book ISBN" required>
                <label for="bookIsbn"><i class="bi bi-upc-scan me-2 text-muted"></i>Book ISBN <span
                    class="text-danger">*</span></label>
                <div class="invalid-feedback">Please enter the ISBN.</div>
              </div>
            </div>
          </div>

          <!-- Row 3: Category (Searchable Input) -->
          <div class="row g-3 mb-3">
            <div class="col-md-6">
              <div class="form-floating">
                <!-- Using a datalist allows users to TYPE to search instead of clicking a long dropdown -->
                <input class="form-control" list="categoryOptions" id="bookCategory" name="category"
                  placeholder="Type to search category..." required>
                <label for="bookCategory"><i class="bi bi-tags me-2 text-muted"></i>Book Category <span
                    class="text-danger">*</span></label>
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

            <!-- Row 3: Publisher -->
            <div class="col-md-6">
              <div class="form-floating">
                <input type="text" name="publisher" class="form-control" id="bookPublisher" placeholder="Book Publisher"
                  required>
                <label for="bookPublisher"><i class="bi bi-building me-2 text-muted"></i>Book Publisher <span
                    class="text-danger">*</span></label>
                <div class="invalid-feedback">Please enter the publisher.</div>
              </div>
            </div>
          </div>

          <!-- Submit Button -->
          <div class="d-flex justify-content-end mt-4">
            <button class="btn btn-issue px-5 py-2 fs-5 rounded-pill" type="submit" name="add_book">
              <i class="bi bi-check-circle me-2"></i> Save Book
            </button>
          </div>
        </form>
      </div>

      <!-- Card 2: Catalog Table -->
      <div class="custom-card">
        <h2 class="fw-bold mb-4" style="color: #1f3f35;">Current Catalog</h2>

        <div class="table-responsive">
          <table class="table table-hover table-bordered align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th>Title</th>
                <th>Author</th>
                <th>ISBN</th>
                <th>Category</th>
                <th>Publisher</th>
                <th>Copies</th>
                <th class="text-center">Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($books as $b): ?>
                <tr>
                  <td><?= h($b['title']) ?></td>
                  <td><?= h($b['author']) ?></td>
                  <td><?= h($b['isbn']) ?></td>
                  <td><?= h($b['category']) ?></td>
                  <td><?= h($b['publisher']) ?></td>
                  <td>
                    <?php if ((int) $b['total_copies'] === 0): ?>
                      <span class="badge bg-danger">No Copies Added</span>
                    <?php else: ?>
                      <?= (int) $b['available_copies'] ?> / <?= (int) $b['total_copies'] ?> available
                    <?php endif; ?>
                  </td>
                  <td class="text-center">
                    <div class="btn-group" role="group" aria-label="Book Actions">
                      <a href="?view=<?= (int) $b['book_id'] ?>" class="btn btn-sm btn-outline-primary">
                        <i class="bi bi-gear"></i> Add Copy
                      </a>
                      <form method="post" class="d-inline"
                        onsubmit="return confirm('Remove this title from the catalog?');">
                        <input type="hidden" name="delete_book" value="1">
                        <input type="hidden" name="book_id" value="<?= (int) $b['book_id'] ?>">
                        <!-- Note: Removed btn-outline-danger and used btn-outline-primary so they match, or you can keep danger -->
                        <button type="submit" class="btn btn-sm btn-outline-danger">
                          <i class="bi bi-trash"></i> Remove
                        </button>
                      </form>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Card 3: Manage Copies -->
      <?php if ($viewBook): ?>
        <div class="custom-card">
          <h2 class="fw-bold mb-4" style="color: #1f3f35;">Copies of "<?= h($viewBook['title']) ?>"</h2>

          <!-- Form to add a copy -->
          <form method="post" class="mb-4 p-3 bg-light rounded border">
            <input type="hidden" name="add_copy" value="1">
            <input type="hidden" name="book_id" value="<?= (int) $viewBook['book_id'] ?>">

            <div class="row align-items-end">
              <div class="col-md-8">
                <p class="mb-0 text-muted">Click the button to generate a unique QR code and add a new physical copy of
                  this book to the system.</p>
              </div>
              <div class="col-md-4 text-md-end mt-2 mt-md-0">
                <button type="submit" class="btn btn-issue w-100">Add Copy & Generate QR</button>
              </div>
            </div>
          </form>

          <!-- Display copies and QR codes -->
          <?php if (empty($copies)): ?>
            <p class="text-muted">No copies yet for this title.</p>
          <?php else: ?>
            <div class="d-flex flex-wrap gap-4">
              <?php foreach ($copies as $i => $c): ?>
                <div class="card text-center shadow-sm" style="width: 160px;">
                  <div class="card-body p-2">
                    <!-- The div where the QR code will be drawn -->
                    <div id="copy-qr-<?= $i ?>" class="d-flex justify-content-center mb-2"></div>
                    <p class="mb-1 font-monospace" style="font-size:12px;"><?= h($c['qr_code']) ?></p>

                    <!-- Badge for status -->
                    <span class="badge <?= $c['status'] === 'available' ? 'bg-success' : 'bg-warning text-dark' ?>">
                      <?= h($c['status']) ?>
                    </span>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>

            <!-- QR Code Library and Script -->
            <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
            <script>
              <?php foreach ($copies as $i => $c): ?>
                new QRCode(document.getElementById("copy-qr-<?= $i ?>"), {
                  text: "<?= h($c['qr_code']) ?>",
                  width: 120,
                  height: 120
                });
              <?php endforeach; ?>
            </script>
            <p class="text-muted mt-3" style="font-size:13px;">Print this page to produce physical QR labels for each copy.
            </p>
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

  <!-- Bootstrap Form Validation Script -->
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
      })()
    // 1. Function to handle when a user clicks a category
    function selectCategory(element) {
      const categoryName = element.textContent;

      // Update the button text
      document.getElementById('selectedCategoryText').textContent = categoryName;

      // Update the hidden input that PHP will read
      const hiddenInput = document.getElementById('bookCategory');
      hiddenInput.value = categoryName;

      // Remove the red error border if it was there
      hiddenInput.classList.remove('is-invalid');
      hiddenInput.classList.add('is-valid');

      // Close the dropdown (Bootstrap 5 way)
      const dropdown = bootstrap.Dropdown.getInstance(document.getElementById('categoryDropdownBtn'));
      if (dropdown) dropdown.hide();
    }

    // 2. Function to filter the list when typing in the search bar
    function filterCategories() {
      const searchInput = document.getElementById('categorySearch').value.toLowerCase();
      const listItems = document.querySelectorAll('#categoryList li');

      listItems.forEach(item => {
        const text = item.textContent.toLowerCase();
        if (text.includes(searchInput)) {
          item.style.display = 'block';
        } else {
          item.style.display = 'none';
        }
      });
    }

    // 3. Prevent the dropdown from closing when clicking inside the search box
    document.addEventListener('DOMContentLoaded', function () {
      const searchInput = document.getElementById('categorySearch');
      const dropdownMenu = document.querySelector('.dropdown-menu');

      // Stop clicks on the menu from closing it
      dropdownMenu.addEventListener('click', function (e) {
        e.stopPropagation();
      });
    });

    // 4. Bootstrap Form Validation Fix for Hidden Input
    // Because the input is hidden, Bootstrap might not validate it automatically.
    (function () {
      'use strict'
      var forms = document.querySelectorAll('.needs-validation')
      Array.prototype.slice.call(forms)
        .forEach(function (form) {
          form.addEventListener('submit', function (event) {
            const hiddenCategory = document.getElementById('bookCategory');

            if (hiddenCategory.value === '') {
              event.preventDefault();
              event.stopPropagation();
              hiddenCategory.classList.add('is-invalid'); // Show error
            }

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