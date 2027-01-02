<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/function.php';

// Ensure a session exists BEFORE we read/write $_SESSION
if (session_status() !== PHP_SESSION_ACTIVE) {
  session_start();
}

// --- Already logged in? Bounce to their dashboard ---
if (isLoggedIn()) {
  redirectToDashboard(currentRole());
}


$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $email = trim(isset($_POST['email']) ? $_POST['email'] : '');
  $password = isset($_POST['password']) ? $_POST['password'] : '';

  if ($email === '' || $password === '') {
    $error = 'Please enter both email and password.';
  } else {
    $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
    $stmt->execute(array($email));
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user || !password_verify($password, $user['password_hash'])) {
      $error = 'Incorrect email or password.';
    } elseif ($user['account_status'] !== 'active') {
      $error = 'This account has been suspended. Contact the library administrator.';
    } else {
      // Regenerate the session ID after login (prevents session fixation)
      session_regenerate_id(true);

      $_SESSION['user_id'] = (int) $user['user_id'];
      $_SESSION['role'] = $user['role'];
      $_SESSION['full_name'] = $user['full_name'];

      if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
        $newHash = password_hash($password, PASSWORD_DEFAULT);
        $upd = $pdo->prepare('UPDATE users SET password_hash = ? WHERE user_id = ?');
        $upd->execute(array($newHash, $user['user_id']));
      }

      // One line. The switch lives in function.php.
      redirectToDashboard($user['role']);
      // redirectToDashboard() calls exit internally

    }
  }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">

  <title>Log in</title>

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
        <h2 class="mb-4">Login</h2>

        <?php if ($error !== ''): ?>
          <div class="alert alert-danger" role="alert">
          <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
          </div>
        <?php endif; ?>

        <form class="needs-validation" method="post" action="" novalidate>

          <div class="row mb-3">
            <label for="loginEmail" class="col-sm-4 col-form-label">Email</label>
            <div class="col-sm-8">
              <div class="input-group has-validation">
                <span class="input-group-text" id="inputGroupPrepend">@</span>
                <input type="email" name="email" class="form-control" id="loginEmail"
                  value="<?php echo htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?>"
                  aria-describedby="inputGroupPrepend" required autofocus>
                <div class="invalid-feedback">Please enter a valid email address.</div>
              </div>
            </div>
          </div>

          <div class="row mb-3">
            <label for="loginPassword" class="col-sm-4 col-form-label">Password</label>
            <div class="col-sm-8">
              <div class="input-group has-validation">
                <input type="password" name="password" class="form-control" id="loginPassword" required>
                <button class="btn btn-outline-secondary" type="button" id="togglePassword" tabindex="-1">
                  <i class="bi bi-eye" id="toggleIcon"></i>
                </button>
                <div class="invalid-feedback">Please enter your password.</div>
              </div>
            </div>
          </div>

          <div class="col-12">
            <button class="btn btn-primary" type="submit">Login</button>
            <p style="margin-top:14px;font-size:13px;"><a href="forgot_password.php">Forgot your password?</a></p>
          </div>
        </form>
      </div>
    </div>
  </div>

  <script>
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

      var toggleBtn = document.getElementById('togglePassword');
      var toggleIcon = document.getElementById('toggleIcon');
      var passwordInput = document.getElementById('loginPassword');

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