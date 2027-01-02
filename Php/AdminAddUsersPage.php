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
$pageTitle = 'Add Users';

$error = '';
$success = '';

// 1. Create staff account
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_staff'])) {
  $name = trim($_POST['full_name'] ?? '');
  $email = trim($_POST['email'] ?? '');
  $password = $_POST['password'] ?? '';

  if ($name === '' || $email === '' || strlen($password) < 6) {
    $error = 'Please provide a name, a valid email, and a password of at least 6 characters.';
  } else {
    $stmt = $pdo->prepare('SELECT user_id FROM users WHERE email = ?');
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
      $error = 'An account with this email already exists.';
    } else {
      $hash = password_hash($password, PASSWORD_DEFAULT);
      $stmt = $pdo->prepare(
        "INSERT INTO users (full_name, email, password_hash, role) VALUES (?, ?, ?, 'staff')"
      );
      $stmt->execute([$name, $email, $hash]);
      $success = 'Staff account created for ' . h($name) . '.';
    }
  }
}

// 2. Toggle Account Status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_status'])) {
  $userId = (int) $_POST['user_id']; 
  
  $stmt = $pdo->prepare("SELECT account_status FROM users WHERE user_id = ?"); 
  $stmt->execute([$userId]);
  $current = $stmt->fetch(); 
  
  if ($current) {
    $new = $current['account_status'] === 'active' ? 'suspended' : 'active';
    $stmt = $pdo->prepare("UPDATE users SET account_status = ? WHERE user_id = ?");
    $stmt->execute([$new, $userId]);
    $success = 'Account status updated successfully.';
  }
}

// 3. Fetch all users
$users = $pdo->query("SELECT * FROM users ORDER BY role ASC, full_name ASC")->fetchAll();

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
            <a class="nav-link<?= isActive('AdminAddBooks.php') ? ' active' : '' ?>" 
            <?= isActive('AdminAddBooks.php') ? 'aria-current="page"' : '' ?> href="<?= h($baseUrl) ?>/AdminAddBooks.php">Catalog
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

      <!-- Display Success or Error Messages -->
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

      <!-- Card 1: Add User Form -->
      <div class="custom-card">
        <h2 class="fw-bold mb-4" style="color: #1f3f35;">Add New User</h2>
        <form class="needs-validation" method="post" action="" novalidate>

          <div class="row mb-3">
            <label for="fullName" class="col-sm-4 col-form-label">Full Name <span class="text-danger">*</span></label>
            <div class="col-sm-8">
              <input type="text" name="full_name" class="form-control" id="fullName" value=""
                placeholder="Enter full name" required>
              <div class="invalid-feedback">Please enter the user's full name.</div>
            </div>
          </div>

          <div class="row mb-3">
            <label for="loginEmail" class="col-sm-4 col-form-label">Email <span class="text-danger">*</span></label>
            <div class="col-sm-8">
              <input type="email" name="email" class="form-control" id="loginEmail" value=""
                placeholder="name@example.com" required>
              <div class="invalid-feedback">Please enter a valid email address.</div>
            </div>
          </div>

          <div class="row mb-4">
            <label for="password" class="col-sm-4 col-form-label">Temporary Password <span class="text-danger">*</span></label>
            <div class="col-sm-8">
              <!-- FIXED: Added required and minlength so Bootstrap can validate -->
              <input type="password" name="password" class="form-control" id="password" value=""
                placeholder="At least 6 characters" required minlength="6">
              <div class="invalid-feedback">Password must be at least 6 characters.</div>
            </div>
          </div>

          <div class="col-12">
            <button class="btn btn-issue px-4" type="submit" name="add_staff">Create Staff Account</button>
          </div>
        </form>
      </div>

      <!-- Card 2: All Accounts Table -->
      <div class="custom-card">
        <h2 class="fw-bold mb-4" style="color: #1f3f35;">All Accounts</h2>
        
        <!-- Bootstrap Table Classes -->
        <div class="table-responsive">
          <table class="table table-hover table-bordered align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th>Name</th>
                <th>Email</th>
                <th>Role</th>
                <th class="text-center">Status</th>
                <th class="text-center">Action</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($users as $u): ?>
                <tr>
                  <td><?= h($u['full_name']) ?></td>
                  <td><?= h($u['email']) ?></td>
                  <td class="text-capitalize"><?= h($u['role']) ?></td>
                  <!-- FIXED: Added text-center class to match header -->
                  <td class="text-center">
                    <?php if ($u['account_status'] === 'active'): ?>
                      <span class="badge bg-success">Active</span>
                    <?php else: ?>
                      <span class="badge bg-danger">Suspended</span>
                    <?php endif; ?>
                  </td>
                  <td class="text-center">
                    <?php if ((int)$u['user_id'] !== (int)currentUserId()): ?>
                      <form method="post" class="d-inline">
                        <input type="hidden" name="toggle_status" value="1">
                        <input type="hidden" name="user_id" value="<?= (int)$u['user_id'] ?>">
  
                        <button type="submit" class="btn btn-sm <?= $u['account_status'] === 'active' ? 'btn-outline-danger' : 'btn-outline-success' ?>">
                          <?= $u['account_status'] === 'active' ? 'Suspend' : 'Reactivate' ?>
                        </button>
                      </form>
                    <?php else: ?>
                      <span class="text-muted small fst-italic">(You)</span>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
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

  <!-- FIXED: Added Bootstrap Form Validation Script -->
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
  </script>
</body>

</html>