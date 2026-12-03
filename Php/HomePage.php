<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">

  <title>Home | Library Lending System</title>

  <!-- Bootstrap CSS -->
  <link rel="stylesheet" href="../css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
  
  <style>
    body {
      background-color: #f3ebd9;
      color: #212529;
    }
    .home-card {
      background-color: #ffffff;
      border: 1px solid #e0e0e0;
      border-radius: 4px;
      padding: 3rem 2rem;
      box-shadow: 0 4px 6px rgba(0,0,0,0.05);
    }
  </style>
</head>

<body>
  <!-- ================= HEADER / NAVBAR ================= -->
  <nav class="navbar navbar-expand-lg navbar-dark bg-success shadow-sm">
    <div class="container">

      <!-- Brand / Logo -->
      <a class="navbar-brand d-flex align-items-center fw-bold" href="HomePage.php">
        <i class="bi bi-book-half me-2 fs-4"></i>
        Library Lending System
      </a>

      <!-- Mobile toggle button -->
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar"
        aria-controls="mainNavbar" aria-expanded="false" aria-label="Toggle navigation">
        <span class="navbar-toggler-icon"></span>
      </button>

      <!-- Navbar links -->
      <div class="collapse navbar-collapse" id="mainNavbar">
        <ul class="navbar-nav ms-auto mb-2 mb-lg-0">

          <li class="nav-item">
            <a class="nav-link active" aria-current="page" href="HomePage.php">Home</a>
          </li>

          <li class="nav-item">
            <a class="nav-link" href="#">About</a>
          </li>

          <!-- Login Button for public users -->
          <li class="nav-item ms-lg-3">
            <a class="btn btn-outline-light btn-sm" href="LoginPage.php">
              <i class="bi bi-box-arrow-in-right me-1"></i> Log in
            </a>
          </li>

        </ul>
      </div>
    </div>
  </nav>
  <!-- ================= END HEADER ================= -->

  <!-- ================= MAIN HOME PAGE CONTENT ================= -->
  <div class="container min-vh-100 d-flex justify-content-center align-items-center">
    <div class="w-100" style="max-width: 600px;">
      
      <!-- Home Card -->
      <div class="home-card text-center">
        <i class="bi bi-book-half text-success mb-3" style="font-size: 3.5rem;"></i>
        <h2 class="fw-bold mb-3" style="color: #1f3f35;">Welcome to the Library</h2>
        <p class="text-muted mb-4">
          Discover, borrow, and manage your favorite books all in one place. 
          Please log in to access your loans and reserve books.
        </p>
        
        <!-- Quick Action Buttons -->
        <div class="d-grid gap-2 d-sm-flex justify-content-sm-center">
          <a href="LoginPage.php" class="btn btn-success px-4 py-2">
            <i class="bi bi-box-arrow-in-right me-2"></i>Log In
          </a>
          <a href="#" class="btn btn-outline-success px-4 py-2">
            <i class="bi bi-search me-2"></i>Browse Books
          </a>
        </div>
      </div>

    </div>
  </div>
  <!-- ================= END MAIN CONTENT ================= -->

  <!-- ================= FOOTER ================= -->
  <footer class="text-center py-3">
    <p class="text-muted mb-0 small">Library Lending System &middot; 2026</p>
  </footer>

  <!-- Bootstrap JavaScript -->
  <script src="../js/bootstrap.bundle.min.js"></script>
</body>

</html>