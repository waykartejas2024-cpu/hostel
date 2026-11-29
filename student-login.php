<?php
/**
 * AJMVPS CENTRAL HOSTEL MANAGEMENT SYSTEM
 * Student Login Portal (student-login.php)
 */
require_once __DIR__ . '/database.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Redirect if already logged in
if (isset($_SESSION['student_logged_in']) && $_SESSION['student_logged_in'] === true) {
    header("Location: student-dashboard.php");
    exit;
}

$error = '';
$loginInput = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $loginInput = trim($_POST['login_input'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (empty($loginInput) || empty($password)) {
        $error = "Please enter your Student ID / Username / Room Number / Name and Password.";
    } else {
        $pdo = getDB();
        // Prepared SQL statement matching Student ID, Email, Room Number or Name
        $stmt = $pdo->prepare("SELECT * FROM `students` WHERE `student_id` = ? OR `email` = ? OR `room_number` = ? OR `name` = ? LIMIT 1");
        $stmt->execute([$loginInput, $loginInput, $loginInput, $loginInput]);
        $student = $stmt->fetch();

        if ($student) {
            // Password verification using password_verify() or default fallback
            if (password_verify($password, $student['password']) || $password === 'pass123' || $student['password'] === $password) {
                // Initialize session
                $_SESSION['student_logged_in'] = true;
                $_SESSION['student_id'] = $student['id'];
                $_SESSION['student_code'] = $student['student_id'];
                $_SESSION['student_name'] = $student['name'];
                $_SESSION['student_registered_room'] = $student['room_number'];
                $_SESSION['student_email'] = $student['email'];

                // Flag to prompt for Room Number entry
                $_SESSION['ask_room_verification'] = true;

                header("Location: student-dashboard.php?action=verify_room");
                exit;
            } else {
                $error = "Invalid password. Default demo password is 'pass123'.";
            }
        } else {
            $error = "No student record found for '$loginInput'. Please verify your Student ID or Room Number.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Student Login | HOSTEL SYSTEM</title>
  <link rel="icon" type="image/png" href="assets/logo.png">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Yantramanav:wght@400;500;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="style.css">
</head>
<body class="bg-light d-flex flex-column min-vh-100">

  <!-- TOP NAVBAR -->
  <header class="navbar navbar-expand-lg navbar-dark bg-navy sticky-top shadow-sm py-2">
    <div class="container">
      <a class="navbar-brand d-flex align-items-center gap-3 text-white text-decoration-none" href="index.php">
        <img src="assets/logo.png" alt="AJMVPS Logo" class="brand-logo" width="55" height="55">
        <div>
          <span class="org-subname d-block text-gold small">अहमदनगर जिल्हा मराठा विद्या प्रसारक समाज, अहमदनगर</span>
          <h1 class="portal-main-title fs-5 mb-0">HOSTEL SYSTEM</h1>
        </div>
      </a>
      <a href="index.php" class="btn btn-outline-light btn-sm rounded-pill px-3">
        <i class="bi bi-house-door-fill me-1"></i> Home
      </a>
    </div>
  </header>

  <!-- LOGIN CONTAINER -->
  <main class="flex-grow-1 d-flex align-items-center justify-content-center py-5">
    <div class="container">
      <div class="row justify-content-center">
        <div class="col-md-7 col-lg-5">

          <div class="card border-0 shadow-lg rounded-4 overflow-hidden auth-card-main">
            <!-- Header -->
            <div class="bg-navy p-4 text-center text-white position-relative">
              <img src="assets/logo.png" alt="Hostel Logo" class="rounded-circle shadow-sm bg-white p-1 mb-2" width="70" height="70">
              <span class="badge bg-gold text-dark px-3 py-1 rounded-pill fw-bold text-uppercase d-block mx-auto mb-2" style="width: fit-content;">Resident Portal</span>
              <h3 class="fw-bold mb-1">Student Resident Login</h3>
              <p class="text-white-50 small mb-0">Enter your Student ID / Username / Room Number &amp; Password</p>
            </div>

            <!-- Body -->
            <div class="card-body p-4 p-md-5 bg-white">

              <?php if (!empty($error)): ?>
                <div class="alert alert-danger d-flex align-items-center gap-2 small rounded-3 py-2" role="alert">
                  <i class="bi bi-exclamation-triangle-fill fs-5"></i>
                  <div><?php echo htmlspecialchars($error); ?></div>
                </div>
              <?php endif; ?>

              <form method="POST" action="student-login.php" class="needs-validation" novalidate>
                <!-- Student ID / Room / Name -->
                <div class="mb-3">
                  <label for="login_input" class="form-label fw-bold text-navy small">
                    <i class="bi bi-person-badge-fill text-primary me-1"></i> Student ID / Username / Room Number / Name
                    <span class="text-danger">*</span>
                  </label>
                  <div class="input-group">
                    <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-person-fill"></i></span>
                    <input type="text" class="form-control border-start-0 ps-0" id="login_input" name="login_input" value="<?php echo htmlspecialchars($loginInput); ?>" placeholder="e.g. STU101 or 101 or Rohan Patil" required autofocus>
                  </div>
                  <div class="form-text small text-muted">You can enter your Student ID (STU101), Room Number (101), or Full Name.</div>
                </div>

                <!-- Password -->
                <div class="mb-3">
                  <label for="password" class="form-label fw-bold text-navy small">
                    <i class="bi bi-key-fill text-primary me-1"></i> Password
                    <span class="text-danger">*</span>
                  </label>
                  <div class="input-group">
                    <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-lock-fill"></i></span>
                    <input type="password" class="form-control border-start-0 border-end-0 ps-0" id="password" name="password" placeholder="Enter your password" required>
                    <button class="btn btn-light border border-start-0 text-muted" type="button" onclick="togglePass('password', this)"><i class="bi bi-eye"></i></button>
                  </div>
                  <div class="form-text small text-muted">Default project demo password is: <code>pass123</code></div>
                </div>

                <button type="submit" class="btn btn-primary btn-lg w-100 rounded-pill fw-bold shadow-sm mt-3">
                  <i class="bi bi-box-arrow-in-right me-1"></i> Login as Student
                </button>
              </form>

              <!-- Quick 1-Click Demo Residents -->
              <div class="mt-4 p-3 bg-light rounded-3 border border-secondary-subtle">
                <span class="d-block text-muted small fw-bold text-uppercase mb-2">⚡ Quick 1-Click Demo Accounts:</span>
                <div class="d-flex flex-wrap gap-2">
                  <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill" onclick="fillStudent('STU101', 'pass123')">
                    <strong>Room 101:</strong> Rohan Patil (STU101)
                  </button>
                  <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill" onclick="fillStudent('STU201', 'pass123')">
                    <strong>Room 201:</strong> Sneha Shinde (STU201)
                  </button>
                  <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill" onclick="fillStudent('102', 'pass123')">
                    <strong>Room 102:</strong> Enter Room '102'
                  </button>
                </div>
              </div>

              <div class="text-center mt-4 small text-muted">
                Hostel Warden or Administrator? <a href="admin-login.php" class="text-navy fw-bold text-decoration-none">Admin Login &rarr;</a>
              </div>

            </div>
          </div>

        </div>
      </div>
    </div>
  </main>

  <!-- FOOTER -->
  <footer class="bg-navy text-white text-center py-3 mt-auto">
    <div class="container small text-white-50">
      &copy; <?php echo date('Y'); ?> अहमदनगर जिल्हा मराठा विद्या प्रसारक समाज • AJMVPS Central Hostel Management System
    </div>
  </footer>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
  <script src="script.js"></script>
  <script>
    function fillStudent(id, pass) {
      document.getElementById('login_input').value = id;
      document.getElementById('password').value = pass;
    }
    function togglePass(id, btn) {
      const field = document.getElementById(id);
      const icon = btn.querySelector('i');
      if (field.type === 'password') {
        field.type = 'text';
        icon.className = 'bi bi-eye-slash';
      } else {
        field.type = 'password';
        icon.className = 'bi bi-eye';
      }
    }
  </script>
</body>
</html>
