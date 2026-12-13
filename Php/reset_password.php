<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/function.php';

// Ensure a session exists
if (session_status() !== PHP_SESSION_ACTIVE) {
  session_start();
}

$token = $_GET['token'] ?? $_POST['token'] ?? '';
$error = '';
$user = null;

// Find the user whose (hashed) token matches and has not expired.
if ($token !== '') {
    $stmt = $pdo->prepare('SELECT user_id, reset_expires FROM users WHERE reset_token_hash = ?');
    $stmt->execute([hash('sha256', $token)]);
    $found = $stmt->fetch();
    if ($found && strtotime($found['reset_expires']) > time()) {
        $user = $found;
    }
}

if ($user && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm'] ?? '';

    if (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($password !== $confirm) {
        $error = 'The two passwords do not match.';
    } else {
        $stmt = $pdo->prepare('UPDATE users SET password_hash = ?, reset_token_hash = NULL, reset_expires = NULL WHERE user_id = ?');
        $stmt->execute([password_hash($password, PASSWORD_DEFAULT), $user['user_id']]);
        header('Location: ' . BASE_URL . '/login.php?reset=1');
        exit;
    }
}

$pageTitle = 'Set new password';
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= h($pageTitle) ?> | Library Lending System</title>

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
    <div class="w-100" style="max-width: 500px;">
      <div class="custom-card">
        <h2 class="mb-4">Set a new password</h2>

        <?php if (!$user): ?>
          
          <div class="alert alert-danger" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>
            This reset link is invalid or has expired.
          </div>
          
          <div class="mt-4">
            <a href="forgot_password.php" class="btn btn-primary w-100">Request a new link</a>
            <p class="text-center mt-3 mb-0" style="font-size:13px;">
              <a href="LoginPage.php">Back to log in</a>
            </p>
          </div>

        <?php else: ?>
          
          <?php if ($error !== ''): ?>
            <div class="alert alert-danger" role="alert">
              <?= h($error) ?>
            </div>
          <?php endif; ?>

          <form class="needs-validation" method="post" action="" novalidate>
            <input type="hidden" name="token" value="<?= h($token) ?>">

            <div class="row mb-3">
              <label for="password" class="col-sm-4 col-form-label">New Password</label>
              <div class="col-sm-8">
                <div class="input-group has-validation">
                  <input type="password" name="password" class="form-control" id="password" required minlength="6">
                  <button class="btn btn-outline-secondary" type="button" id="togglePassword1" tabindex="-1">
                    <i class="bi bi-eye" id="toggleIcon1"></i>
                  </button>
                  <div class="invalid-feedback">Password must be at least 6 characters.</div>
                </div>
              </div>
            </div>

            <div class="row mb-4">
              <label for="confirm" class="col-sm-4 col-form-label">Confirm Password</label>
              <div class="col-sm-8">
                <div class="input-group has-validation">
                  <input type="password" name="confirm" class="form-control" id="confirm" required minlength="6">
                  <button class="btn btn-outline-secondary" type="button" id="togglePassword2" tabindex="-1">
                    <i class="bi bi-eye" id="toggleIcon2"></i>
                  </button>
                  <div class="invalid-feedback">Please confirm your new password.</div>
                </div>
              </div>
            </div>

            <div class="col-12">
              <button class="btn btn-primary w-100" type="submit">Save New Password</button>
            </div>
          </form>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <script>
    (function () {
      'use strict';

      // Bootstrap Validation
      var forms = document.querySelectorAll('.needs-validation');
      Array.prototype.forEach.call(forms, function (form) {
        form.addEventListener('submit', function (event) {
          if (!form.checkValidity()) {
            event.preventDefault();
            event.stopPropagation();
          }
          form.classList.add('was-validated');
        });
      });

      // Toggle Password Visibility (both fields)
      function setupToggle(btnId, iconId, inputId) {
        var toggleBtn = document.getElementById(btnId);
        var toggleIcon = document.getElementById(iconId);
        var passwordInput = document.getElementById(inputId);

        if (toggleBtn && toggleIcon && passwordInput) {
          toggleBtn.addEventListener('click', function () {
            var isPassword = passwordInput.type === 'password';
            passwordInput.type = isPassword ? 'text' : 'password';
            toggleIcon.classList.toggle('bi-eye');
            toggleIcon.classList.toggle('bi-eye-slash');
          });
        }
      }

      setupToggle('togglePassword1', 'toggleIcon1', 'password');
      setupToggle('togglePassword2', 'toggleIcon2', 'confirm');
    })();
  </script>

  <script src="../js/bootstrap.bundle.min.js"></script>
</body>
</html>