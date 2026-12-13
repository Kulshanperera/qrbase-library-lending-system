<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/function.php';

// Ensure a session exists
if (session_status() !== PHP_SESSION_ACTIVE) {
  session_start();
}

$sent = false;
$demoLink = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');

    if ($email === '') {
        $error = 'Please enter your registered email address.';
    } else {
        $stmt = $pdo->prepare('SELECT user_id, full_name FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user) {
            // Random token; only its hash is stored in the database.
            $token = bin2hex(random_bytes(16));
            $expires = date('Y-m-d H:i:s', time() + 3600); // valid for 1 hour
            $stmt = $pdo->prepare('UPDATE users SET reset_token_hash = ?, reset_expires = ? WHERE user_id = ?');
            $stmt->execute([hash('sha256', $token), $expires, $user['user_id']]);

            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $link = $scheme . '://' . $_SERVER['HTTP_HOST'] . BASE_URL . '/reset_password.php?token=' . $token;

            sendResetEmail($email, $user['full_name'], $link);
            if (defined('DEMO_MODE') && DEMO_MODE) {
                $demoLink = $link;
            }
        }
        // Same message whether or not the email exists.
        $sent = true;
    }
}

$pageTitle = 'Forgot password';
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
        <h2 class="mb-4">Reset your password</h2>

        <?php if ($error !== ''): ?>
          <div class="alert alert-danger" role="alert">
            <?= h($error) ?>
          </div>
        <?php endif; ?>

        <?php if ($sent): ?>
          <div class="alert alert-success" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i>
            If that email is registered, a password reset link has been sent to it.
          </div>
          
          <?php if ($demoLink): ?>
            <div class="alert alert-info mt-3">
              <p class="mb-1 fw-bold"><i class="bi bi-info-circle me-1"></i> Demo Mode:</p>
              <p class="mb-0" style="font-size:13px;word-break:break-all;">
                Email may not be set up on localhost. Use this link:<br>
                <a href="<?= h($demoLink) ?>"><?= h($demoLink) ?></a>
              </p>
            </div>
          <?php endif; ?>

          <div class="mt-4">
            <a href="LoginPage.php" class="btn btn-outline-secondary w-100">Back to Login</a>
          </div>

        <?php else: ?>
          <p class="text-muted mb-4" style="font-size: 14px;">
            Enter your registered email and we'll send you a link to set a new password.
          </p>
          
          <form class="needs-validation" method="post" action="" novalidate>
            <div class="row mb-4">
              <label for="email" class="col-sm-4 col-form-label">Email</label>
              <div class="col-sm-8">
                <div class="input-group has-validation">
                  <span class="input-group-text" id="inputGroupPrepend">@</span>
                  <input type="email" name="email" class="form-control" id="email" required autofocus>
                  <div class="invalid-feedback">Please enter a valid email address.</div>
                </div>
              </div>
            </div>

            <div class="col-12">
              <button class="btn btn-primary w-100" type="submit">Send Reset Link</button>
              <p class="text-center mt-3 mb-0" style="font-size:13px;">
                <a href="LoginPage.php">Back to log in</a>
              </p>
            </div>
          </form>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <script>
    // Bootstrap Validation
    (function () {
      'use strict';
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
    })();
  </script>

  <script src="../js/bootstrap.bundle.min.js"></script>
</body>
</html>