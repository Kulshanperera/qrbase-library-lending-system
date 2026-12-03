<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/function.php';

// Ensure a session exists
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

const MAX_ADMINS = 2;

$message     = '';
$messageType = '';
$name        = '';
$email       = '';

// Count existing admins
$adminCount = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
$slotsLeft  = MAX_ADMINS - $adminCount;
$isFull     = $slotsLeft <= 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim(isset($_POST['name'])     ? $_POST['name']     : '');
    $email    = trim(isset($_POST['email'])    ? $_POST['email']    : '');
    $password = isset($_POST['password'])      ? $_POST['password'] : '';

    // Re-check inside POST (race condition guard)
    $adminCount = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();

    if ($adminCount >= MAX_ADMINS) {
        $isFull      = true;
        $message     = 'The maximum number of admins (' . MAX_ADMINS . ') already exists. No new admin can be created.';
        $messageType = 'error';
    } elseif ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message     = 'Please enter a valid email address.';
        $messageType = 'error';
    } elseif ($password === '' || strlen($password) < 6) {
        $message     = 'Password must be at least 6 characters.';
        $messageType = 'error';
    } else {
        $stmt = $pdo->prepare("SELECT user_id FROM users WHERE email = ? LIMIT 1");
        $stmt->execute(array($email));

        if ($stmt->fetch()) {
            $message     = 'An account with this email already exists. Admins cannot be replaced or promoted here.';
            $messageType = 'error';
        } else {
            $hash        = password_hash($password, PASSWORD_DEFAULT);
            $displayName = $name !== '' ? $name : 'Administrator';

            $stmt = $pdo->prepare(
                "INSERT INTO users (full_name, email, password_hash, role, account_status)
                 VALUES (?, ?, ?, 'admin', 'active')"
            );
            $stmt->execute(array($displayName, $email, $hash));

            // Re-count after insert
            $adminCount = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
            $slotsLeft  = MAX_ADMINS - $adminCount;
            $isFull     = $slotsLeft <= 0;

            $message     = 'Admin account created: <strong>' . h($email) . '</strong>.';
            $messageType = 'success';
            $name        = '';
            $email       = '';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">

  <title>Create admin | <?= h(SITE_NAME) ?></title>

  <link rel="stylesheet" href="../css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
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

    .card-title-icon {
      color: #198754;
    }
  </style>
</head>

<body>
  <!-- ================= HEADER / NAVBAR (same as login) ================= -->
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
          <li class="nav-item ms-lg-3">
            <a class="btn btn-light text-primary fw-semibold px-3" href="RegistrationPage.php">
              <i class="bi bi-person-plus me-1"></i> Register
            </a>
          </li>
          <li class="nav-item ms-lg-2">
            <a class="btn btn-outline-light fw-semibold px-3" href="LoginPage.php">
              <i class="bi bi-box-arrow-in-right me-1"></i> Login
            </a>
          </li>
        </ul>
      </div>
    </div>
  </nav>
  <!-- ================= END HEADER ================= -->

  <div class="container min-vh-100 d-flex justify-content-center align-items-center">
    <div class="w-100" style="max-width: 520px;">

      <!-- Main admin card -->
      <div class="custom-card">
        <div class="d-flex align-items-center mb-3">
          <i class="bi bi-shield-lock fs-2 me-2 card-title-icon"></i>
          <h1 class="h3 mb-0">Create an admin account</h1>
        </div>

        <p class="text-muted small mb-4">
          Up to <strong><?= MAX_ADMINS ?></strong> admins are allowed.
          Currently: <strong><?= (int) $adminCount ?></strong> / <strong><?= MAX_ADMINS ?></strong>.
        </p>

        <?php if ($isFull): ?>
          <div class="alert alert-warning" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-1"></i>
            The maximum number of admins (<?= MAX_ADMINS ?>) already exists.
            No new admin can be created.
          </div>
        <?php endif; ?>

        <?php if ($message !== ''): ?>
          <div class="alert alert-<?= $messageType === 'success' ? 'success' : 'danger' ?>" role="alert">
            <?= $message ?>
          </div>
        <?php endif; ?>

        <?php if (!$isFull): ?>
          <!-- Form – identical structure to login form (row / col-sm-4 + col-sm-8) -->
          <form class="needs-validation" method="post" action="" novalidate autocomplete="off">

            <!-- Full name -->
            <div class="row mb-3">
              <label for="adminName" class="col-sm-4 col-form-label">Full name <span class="text-muted small"></span></label>
              <div class="col-sm-8">
                <input type="text" name="name" class="form-control" id="adminName"
                       placeholder="Enter Your FullName"
                       value="<?= h($name) ?>">
              </div>
            </div>

            <!-- Email -->
            <div class="row mb-3">
              <label for="adminEmail" class="col-sm-4 col-form-label">Admin email</label>
              <div class="col-sm-8">
                <div class="input-group has-validation">
                  <span class="input-group-text" id="inputGroupPrepend">@</span>
                  <input type="email" name="email" class="form-control" id="adminEmail"
                         placeholder="admin@library.com"
                         aria-describedby="inputGroupPrepend" required
                         value="<?= h($email) ?>">
                  <div class="invalid-feedback">Please enter a valid email address.</div>
                </div>
              </div>
            </div>

            <!-- Password -->
            <div class="row mb-3">
              <label for="adminPassword" class="col-sm-4 col-form-label">Password <span class="text-muted small">(min 6 chars)</span></label>
              <div class="col-sm-8">
                <div class="input-group has-validation">
                  <input type="password" name="password" class="form-control" id="adminPassword"
                         required minlength="6">
                  <button class="btn btn-outline-secondary" type="button" id="togglePassword" tabindex="-1">
                    <i class="bi bi-eye" id="toggleIcon"></i>
                  </button>
                  <div class="invalid-feedback">Password must be at least 6 characters.</div>
                </div>
              </div>
            </div>

            <!-- Submit button -->
            <div class="row">
              <div class="col-sm-8 offset-sm-4">
                <button class="btn btn-primary w-100" type="submit">
                  <i class="bi bi-person-plus me-1"></i> Create admin
                </button>
              </div>
            </div>
          </form>
        <?php endif; ?>

        <hr class="my-4">
        <p class="small text-muted mb-0">
          After creating the admin, go to
          <a href="<?= h(rtrim(BASE_URL, '/')) ?>/LoginPage.php">LoginPage.php</a>
          and sign in with the credentials above.
        </p>
      </div>


  <!-- JavaScript: Bootstrap validation + password toggle (same as login) -->
  <script>
    (function () {
      'use strict';

      // Bootstrap validation
      var forms = document.querySelectorAll('.needs-validation');
      Array.prototype.forEach.call(forms, function (form) {
        form.addEventListener('submit', function (event) {
          if (!form.checkValidity()) {
            event.preventDefault();
            event.stopPropagation();
          }
          form.classList.add('was-validated');
        }, false);
      });

      // Password visibility toggle
      var toggleBtn = document.getElementById('togglePassword');
      var toggleIcon = document.getElementById('toggleIcon');
      var passwordInput = document.getElementById('adminPassword');

      if (toggleBtn && toggleIcon && passwordInput) {
        toggleBtn.addEventListener('click', function () {
          var isPassword = passwordInput.type === 'password';
          passwordInput.type = isPassword ? 'text' : 'password';
          toggleIcon.classList.toggle('bi-eye');
          toggleIcon.classList.toggle('bi-eye-slash');
        });
      }
    })();
  </script>

  <script src="../js/bootstrap.bundle.min.js"></script>
</body>

</html>