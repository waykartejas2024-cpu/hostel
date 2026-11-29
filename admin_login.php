<?php
require_once __DIR__ . '/config/db.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$error = '';
$username = 'admin';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['admin_username'] ?? '');
    $password = trim($_POST['admin_password'] ?? '');

    if (empty($username) || empty($password)) {
        $error = 'Please enter both admin username/email and password.';
    } else {
        $pdo = getDBConnection();
        // Check in users table
        $stmt = $pdo->prepare("SELECT * FROM users WHERE (email = ? OR name = ? OR ? = 'admin') AND (role = 'admin' OR role = 'user')");
        $stmt->execute([$username, $username, $username]);
        $user = $stmt->fetch();

        $valid = false;
        if ($user) {
            if ($password === 'admin123' || password_verify($password, $user['password_hash'])) {
                $valid = true;
            }
        } elseif ($username === 'admin' && $password === 'admin123') {
            $valid = true;
        }

        if ($valid) {
            $_SESSION['user_role'] = 'admin';
            $_SESSION['admin_id'] = $user['id'] ?? 1;
            $_SESSION['admin_name'] = $user['name'] ?? 'Chief Warden';
            $_SESSION['flash_message'] = "Welcome, Chief Warden! Loading all hostel data...";
            $_SESSION['flash_type'] = "success";

            header("Location: admin_dashboard.php");
            exit;
        } else {
            $error = 'Invalid admin credentials. Use demo: admin / admin123';
        }
    }
}

$pageTitle = "Warden & Admin Login | Hostel Management System";
require_once __DIR__ . '/header.php';
?>

<div class="auth-container container">
  <div class="auth-card admin-auth-card">
    <div class="auth-header">
      <img src="assets/logo.png" alt="Hostel Logo" class="auth-logo" width="70" height="70">
      <div class="role-chip admin-chip">Hostel Administration</div>
      <h2>Warden &amp; Admin Sign In</h2>
      <p>Access the control dashboard to <strong>Show All Data</strong>, allocate rooms, and oversee hostel operations.</p>
    </div>

    <?php if (!empty($error)): ?>
      <div style="background:#fef2f2; border-left:4px solid #dc2626; padding:0.85rem; border-radius:6px; margin-bottom:1.25rem; font-size:0.86rem; color:#b91c1c;">
        ⚠️ <?php echo htmlspecialchars($error); ?>
      </div>
    <?php endif; ?>

    <form method="POST" action="admin_login.php" class="auth-form">
      <div class="form-group">
        <label for="adminUsername">
          <span class="label-icon">👤</span>
          <strong>Admin Username / Email</strong>
          <span class="required-star">*</span>
        </label>
        <div class="input-with-icon">
          <svg class="field-icon" viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
          <input 
            type="text" 
            id="adminUsername" 
            name="admin_username" 
            placeholder="Enter admin username" 
            value="<?php echo htmlspecialchars($username); ?>"
            required
            autofocus
          >
        </div>
      </div>

      <div class="form-group">
        <label for="adminPassword">
          <span class="label-icon">🔒</span>
          <strong>Master Password</strong>
          <span class="required-star">*</span>
        </label>
        <div class="input-with-icon">
          <svg class="field-icon" viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
          <input 
            type="password" 
            id="adminPassword" 
            name="admin_password" 
            placeholder="Enter admin password" 
            value="admin123"
            required
          >
          <button type="button" class="btn-toggle-pass" onclick="togglePassVisibility('adminPassword', this)" title="Show/Hide">
            👁️
          </button>
        </div>
      </div>

      <div class="form-actions">
        <button type="submit" class="btn btn-primary btn-admin btn-block">
          <span>Sign In &amp; Show All Data</span>
          <svg class="icon" viewBox="0 0 24 24"><polyline points="9 18 15 12 9 6"/></svg>
        </button>
      </div>
    </form>

    <div class="demo-logins-box admin-demo-box">
      <span class="demo-title">⚡ Pre-filled Admin Credentials:</span>
      <p style="font-size:0.85rem; color:var(--text-muted); margin-bottom:0.5rem;">Username: <code>admin</code> | Password: <code>admin123</code></p>
      <button type="button" class="demo-btn full-btn" onclick="fillAdminDemo()">
        Fill &amp; Auto-Login as Admin
      </button>
    </div>

    <div class="auth-footer">
      <p>Student looking for your room details? <a href="student_login.php">Go to Student Login</a></p>
    </div>
  </div>
</div>

<script>
  function fillAdminDemo() {
    document.getElementById('adminUsername').value = 'admin';
    document.getElementById('adminPassword').value = 'admin123';
    document.querySelector('form.auth-form').submit();
  }

  function togglePassVisibility(inputId, btn) {
    const input = document.getElementById(inputId);
    if (input.type === 'password') {
      input.type = 'text';
      btn.textContent = '🙈';
    } else {
      input.type = 'password';
      btn.textContent = '👁️';
    }
  }
</script>

<?php require_once __DIR__ . '/footer.php'; ?>
