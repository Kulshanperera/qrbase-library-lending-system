<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/function.php';

// Already logged in? Send them to their dashboard
if (isLoggedIn()) {
    redirectToDashboard(currentRole());
}

$error = '';
$previousFormData = array(
    'full_name'    => '',
    'email'        => '',
    'phone_number' => '',
    'role'         => 'student'
);

// ---- Detect JSON request (Postman / API clients) --------------------------
$isJsonRequest = false;
$requestContentType = isset($_SERVER['CONTENT_TYPE']) ? strtolower($_SERVER['CONTENT_TYPE']) : '';
if (strpos($requestContentType, 'application/json') !== false) {
    $isJsonRequest = true;
}

// ---- Read request data (form OR JSON) -------------------------------------
if ($isJsonRequest) {
    $rawInput = file_get_contents('php://input');
    $decoded  = json_decode($rawInput, true);
    $requestData = is_array($decoded) ? $decoded : array();
} else {
    $requestData = $_POST;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $previousFormData['full_name']    = trim(isset($requestData['full_name']) ? $requestData['full_name'] : '');
    $previousFormData['email']        = trim(isset($requestData['email']) ? $requestData['email'] : '');
    $previousFormData['phone_number'] = trim(isset($requestData['phone_number']) ? $requestData['phone_number'] : '');
    $previousFormData['role']         = isset($requestData['role']) ? $requestData['role'] : 'student';
    $password                         = isset($requestData['password']) ? $requestData['password'] : '';

    if ($previousFormData['full_name'] === '' || $previousFormData['email'] === '' || $password === '') {
        $error = 'Please fill in your name, email, and a password.';
    } elseif (!filter_var($previousFormData['email'], FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (!preg_match('/^(0\d{9}|\d{9})$/', $previousFormData['phone_number'])) {
        $error = 'Phone number must be 10 digits starting with 0, or 9 digits without the leading 0.';
    } elseif (!in_array($previousFormData['role'], array('student', 'teacher'), true)) {
        $error = 'Please choose a valid member type.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } else {
        $stmt = $pdo->prepare('SELECT user_id FROM users WHERE email = ? LIMIT 1');
        $stmt->execute(array($previousFormData['email']));

        if ($stmt->fetch()) {
            $error = 'An account with this email already exists. Try logging in instead.';
        } else {
            $qr   = generateUniqueToken('MEM-');
            $hash = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $pdo->prepare(
                'INSERT INTO users (full_name, email, password_hash, role, phone_number, qr_code)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute(array(
                $previousFormData['full_name'],
                $previousFormData['email'],
                $hash,
                $previousFormData['role'],
                $previousFormData['phone_number'],
                $qr
            ));

            // ---- Auto-login the newly created user ----------------------
            $newUserId = (int) $pdo->lastInsertId();

            session_regenerate_id(true);

            $_SESSION['user_id']   = $newUserId;
            $_SESSION['role']      = $previousFormData['role'];
            $_SESSION['full_name'] = $previousFormData['full_name'];

            // ---- JSON success response for API clients (Postman) -------
            if ($isJsonRequest) {
                header('Content-Type: application/json');
                echo json_encode(array(
                    'success'  => true,
                    'message'  => 'Registration successful.',
                    'user'     => array(
                        'user_id'      => $newUserId,
                        'full_name'    => $previousFormData['full_name'],
                        'email'        => $previousFormData['email'],
                        'phone_number' => $previousFormData['phone_number'],
                        'role'         => $previousFormData['role'],
                        'qr_code'      => $qr
                    ),
                    'redirect' => 'dashboard_' . $previousFormData['role'] . '.php'
                ));
                exit;
            }

            // Send to the role-specific dashboard via the helper
            redirectToDashboard($previousFormData['role']);   // exits internally
        }
    }

    // ---- JSON error response for API clients (Postman) -----------------
    if ($isJsonRequest && $error !== '') {
        header('Content-Type: application/json');
        http_response_code(400);
        echo json_encode(array(
            'success' => false,
            'error'   => $error
        ));
        exit;
    }
}

$pageTitle = 'Register';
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
    body { background-color: #f3ebd9; color: #212529; }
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
  <nav class="navbar navbar-expand-lg navbar-dark bg-success shadow-sm">
    <div class="container">
      <a class="navbar-brand d-flex align-items-center fw-bold" href="HomePage.php">
        <i class="bi bi-book-half me-2 fs-4"></i>
        <?= h(SITE_NAME) ?>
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

  <div class="container min-vh-100 d-flex justify-content-center align-items-center">
    <div class="w-100" style="max-width: 500px;">
      <div class="custom-card">
        <h2 class="mb-4">Registration</h2>

        <?php if ($error !== ''): ?>
          <div class="alert alert-danger" role="alert">
            <?= h($error) ?>
          </div>
        <?php endif; ?>

        <form class="needs-validation" method="post" action="" novalidate>

          <div class="row mb-3">
            <label for="validationCustom01" class="col-sm-4 col-form-label">Full Name</label>
            <div class="col-sm-8">
              <input type="text" name="full_name" class="form-control" id="validationCustom01"
                value="<?= h($previousFormData['full_name']) ?>"
                placeholder="First Middle Last" required>
              <div class="invalid-feedback">Please Enter Your Name</div>
            </div>
          </div>

          <div class="row mb-3">
            <label for="validationCustomUsername" class="col-sm-4 col-form-label">Email</label>
            <div class="col-sm-8">
              <div class="input-group has-validation">
                <span class="input-group-text" id="inputGroupPrepend">@</span>
                <input type="email" name="email" class="form-control" id="validationCustomUsername"
                  value="<?= h($previousFormData['email']) ?>"
                  aria-describedby="inputGroupPrepend" required>
                <div class="invalid-feedback">Please enter a valid email address.</div>
              </div>
            </div>
          </div>

          <div class="row mb-3">
            <label for="validationCustomPhone" class="col-sm-4 col-form-label">Phone Number</label>
            <div class="col-sm-8">
              <div class="input-group has-validation">
                <span class="input-group-text">0</span>
                <input type="tel" name="phone_number" class="form-control" id="validationCustomPhone"
                  value="<?= h($previousFormData['phone_number']) ?>"
                  pattern="^(0\d{9}|\d{9})$"
                  inputmode="numeric"
                  maxlength="10"
                  title="Enter 10 digits starting with 0, or 9 digits without the leading 0"
                  required>
                <div class="invalid-feedback">
                  Phone number must be 10 digits starting with 0, or 9 digits without the leading 0.
                </div>
              </div>
            </div>
          </div>

          <div class="row mb-3">
            <label for="validationCustomPassword" class="col-sm-4 col-form-label">Password</label>
            <div class="col-sm-8">
              <div class="input-group has-validation">
                <input type="password" name="password" class="form-control" id="validationCustomPassword"
                  required minlength="6">
                <button class="btn btn-outline-secondary" type="button" id="togglePassword" tabindex="-1">
                  <i class="bi bi-eye" id="toggleIcon"></i>
                </button>
                <div class="invalid-feedback">Password must be at least 6 characters.</div>
              </div>
            </div>
          </div>

          <div class="row mb-3">
            <label for="validationCustom04" class="col-sm-4 col-form-label">Role</label>
            <div class="col-sm-8">
              <select class="form-select" id="validationCustom04" name="role" required>
                <option value="" disabled <?= $previousFormData['role'] === '' ? 'selected' : '' ?>>Choose...</option>
                <option value="student" <?= $previousFormData['role'] === 'student' ? 'selected' : '' ?>>Student</option>
                <option value="teacher" <?= $previousFormData['role'] === 'teacher' ? 'selected' : '' ?>>Teacher</option>
              </select>
              <div class="invalid-feedback">Please select a valid role.</div>
            </div>
          </div>

          <div class="col-12">
            <button class="btn btn-primary" type="submit">Register</button>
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

      var btn  = document.getElementById('togglePassword');
      var icon = document.getElementById('toggleIcon');
      var pwd  = document.getElementById('validationCustomPassword');
      if (btn && icon && pwd) {
        btn.addEventListener('click', function () {
          var isPassword = pwd.type === 'password';
          pwd.type = isPassword ? 'text' : 'password';
          icon.classList.toggle('bi-eye');
          icon.classList.toggle('bi-eye-slash');
        });
      }
    })();
  </script>

  <script src="../js/bootstrap.bundle.min.js"></script>
</body>
</html>