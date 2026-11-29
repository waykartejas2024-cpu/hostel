<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$isStudent = isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'student';
$isAdmin = isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
$pageTitle = isset($pageTitle) ? $pageTitle : "Hostel Management System";
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="Hostel Management System - Student & Admin Portal">
  <title><?php echo htmlspecialchars($pageTitle); ?></title>
  <link rel="icon" type="image/png" href="assets/logo.png">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <!-- Header / Navigation Bar -->
  <header class="site-header">
    <div class="header-inner container">
      <a href="index.php" class="brand" style="text-decoration:none;" title="Go to Home">
        <img src="assets/logo.png" alt="Hostel Logo" class="brand-logo" width="60" height="60">
        <div class="brand-text">
          <h1 class="portal-title">Hostel Management System</h1>
        </div>
      </a>

      <nav class="nav-links">
        <a href="index.php" class="nav-btn <?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : ''; ?>">
          <svg class="icon" viewBox="0 0 24 24"><path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
          Home
        </a>

        <?php if (!$isStudent && !$isAdmin): ?>
          <a href="student_login.php" class="nav-btn <?php echo basename($_SERVER['PHP_SELF']) == 'student_login.php' ? 'active' : ''; ?>">
            <svg class="icon" viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
            Student Login
          </a>

          <a href="admin_login.php" class="nav-btn <?php echo basename($_SERVER['PHP_SELF']) == 'admin_login.php' ? 'active' : ''; ?>">
            <svg class="icon" viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><circle cx="12" cy="11" r="3"/></svg>
            Admin Login
          </a>
        <?php endif; ?>

        <?php if ($isStudent): ?>
          <a href="student_dashboard.php" class="nav-btn <?php echo basename($_SERVER['PHP_SELF']) == 'student_dashboard.php' ? 'active' : ''; ?>">
            <svg class="icon" viewBox="0 0 24 24"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg>
            My Room <?php echo htmlspecialchars($_SESSION['room_number']); ?>
          </a>

          <div class="user-session-badge">
            <div class="user-avatar-mini"><?php echo strtoupper(substr($_SESSION['student_name'], 0, 1)); ?></div>
            <div class="user-meta-mini">
              <span class="user-name-mini"><?php echo htmlspecialchars($_SESSION['student_name']); ?></span>
              <span class="user-role-mini">Room <?php echo htmlspecialchars($_SESSION['room_number']); ?></span>
            </div>
            <a href="logout.php" class="btn-logout" title="Logout">
              <svg class="icon" viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
              Logout
            </a>
          </div>
        <?php endif; ?>

        <?php if ($isAdmin): ?>
          <a href="admin_dashboard.php" class="nav-btn <?php echo basename($_SERVER['PHP_SELF']) == 'admin_dashboard.php' ? 'active' : ''; ?>">
            <svg class="icon" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
            Show All Data
          </a>

          <div class="user-session-badge">
            <div class="user-avatar-mini" style="background:var(--saffron);">CW</div>
            <div class="user-meta-mini">
              <span class="user-name-mini">Chief Warden</span>
              <span class="user-role-mini">Hostel Admin</span>
            </div>
            <a href="logout.php" class="btn-logout" title="Logout">
              <svg class="icon" viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
              Logout
            </a>
          </div>
        <?php endif; ?>
      </nav>
    </div>
  </header>

  <!-- Notification Toast Container -->
  <div id="toastContainer" class="toast-container" aria-live="polite">
    <?php if (isset($_SESSION['flash_message'])): ?>
      <div class="toast toast-<?php echo $_SESSION['flash_type'] ?? 'info'; ?>">
        <span style="font-size:1.1rem;"><?php echo ($_SESSION['flash_type'] ?? '') === 'success' ? '✅' : 'ℹ️'; ?></span>
        <span class="toast-message"><?php echo htmlspecialchars($_SESSION['flash_message']); ?></span>
      </div>
      <?php unset($_SESSION['flash_message'], $_SESSION['flash_type']); ?>
    <?php endif; ?>
  </div>

  <main class="main-wrapper">
