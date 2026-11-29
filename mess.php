<?php
/**
 * AJMVPS CENTRAL HOSTEL MANAGEMENT SYSTEM
 * Mess & Food Management (mess.php)
 */
require_once __DIR__ . '/database.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$isAdmin = isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
$isStudent = isset($_SESSION['student_logged_in']) && $_SESSION['student_logged_in'] === true;

if (!$isAdmin && !$isStudent) {
    header("Location: index.php");
    exit;
}

$pdo = getDB();
$flashMessage = '';

// Handle Admin Menu Update (POST)
if ($isAdmin && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_mess') {
    $id = intval($_POST['mess_id'] ?? 0);
    $bf = trim($_POST['breakfast'] ?? '');
    $lunch = trim($_POST['lunch'] ?? '');
    $snacks = trim($_POST['snacks'] ?? '');
    $dinner = trim($_POST['dinner'] ?? '');
    $fee = intval($_POST['monthly_mess_fee'] ?? 3500);

    $stmt = $pdo->prepare("UPDATE `mess` SET `breakfast` = ?, `lunch` = ?, `snacks` = ?, `dinner` = ?, `monthly_mess_fee` = ? WHERE `id` = ?");
    $stmt->execute([$bf, $lunch, $snacks, $dinner, $fee, $id]);
    $flashMessage = "Mess schedule updated successfully!";
}

$messWeek = $pdo->query("SELECT * FROM `mess` ORDER BY FIELD(day_of_week, 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday')")->fetchAll();
$currentDay = date('l');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Mess Management | HOSTEL SYSTEM</title>
  <link rel="icon" type="image/png" href="assets/logo.png">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Yantramanav:wght@400;500;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="style.css">
</head>
<body class="bg-light">

  <!-- NAVBAR -->
  <header class="navbar navbar-expand-lg navbar-dark bg-navy sticky-top shadow-sm py-2">
    <div class="container-fluid px-4">
      <a class="navbar-brand d-flex align-items-center gap-3 text-white text-decoration-none" href="<?php echo $isAdmin ? 'admin-dashboard.php' : 'student-dashboard.php'; ?>">
        <img src="assets/logo.png" alt="AJMVPS Logo" class="brand-logo" width="48" height="48">
        <div>
          <span class="org-subname d-block text-gold small">अहमदनगर जिल्हा मराठा विद्या प्रसारक समाज, अहमदनगर</span>
          <h1 class="portal-main-title fs-5 mb-0">HOSTEL SYSTEM • MESS &amp; FOOD</h1>
        </div>
      </a>
      <div class="d-flex align-items-center gap-2">
        <a href="<?php echo $isAdmin ? 'admin-dashboard.php' : 'student-dashboard.php'; ?>" class="btn btn-outline-light btn-sm rounded-pill px-3">
          <i class="bi bi-speedometer2 me-1"></i> Dashboard
        </a>
        <a href="logout.php" class="btn btn-outline-danger btn-sm rounded-pill px-3">Logout</a>
      </div>
    </div>
  </header>

  <div class="container py-4">

    <?php if (!empty($flashMessage)): ?>
      <div class="alert alert-success alert-dismissible fade show rounded-3 shadow-sm mb-4" role="alert">
        <i class="bi bi-check-circle-fill me-2"></i><?php echo htmlspecialchars($flashMessage); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
          <span class="badge bg-gold text-dark px-3 py-1 rounded-pill mb-2 fw-bold text-uppercase">Mess Section</span>
          <h3 class="fw-bold text-navy mb-1">Weekly Hostel Mess Schedule</h3>
          <p class="text-muted small mb-0">Timings: Breakfast: 7:30 - 9:30 AM | Lunch: 12:30 - 2:30 PM | Snacks: 5:00 - 6:30 PM | Dinner: 8:00 - 10:00 PM</p>
        </div>
        <div class="p-3 bg-light rounded-3 text-center">
          <span class="text-muted small d-block">Monthly Mess Fee</span>
          <h4 class="fw-bold text-navy mb-0">₹3,500 / month</h4>
        </div>
      </div>
    </div>

    <!-- WEEKLY MENU CARDS -->
    <div class="row g-4 mb-4">
      <?php foreach ($messWeek as $m): 
        $isToday = ($m['day_of_week'] === $currentDay);
      ?>
        <div class="col-md-6 col-lg-4">
          <div class="card border-0 shadow-sm rounded-4 p-4 bg-white h-100 <?php echo $isToday ? 'border-primary border-3' : ''; ?>">
            <div class="d-flex justify-content-between align-items-center mb-3 border-bottom pb-2">
              <h5 class="fw-bold text-navy mb-0"><?php echo htmlspecialchars($m['day_of_week']); ?></h5>
              <?php if ($isToday): ?>
                <span class="badge bg-primary px-3 py-1 rounded-pill">Today</span>
              <?php endif; ?>
              <?php if ($isAdmin): ?>
                <button type="button" class="btn btn-outline-primary btn-sm rounded-pill" onclick="openMessEditModal(<?php echo htmlspecialchars(json_encode($m)); ?>)"><i class="bi bi-pencil-fill"></i> Edit</button>
              <?php endif; ?>
            </div>

            <div class="mb-2">
              <span class="badge bg-warning text-dark small mb-1">🌅 Breakfast</span>
              <p class="small text-navy mb-0"><?php echo htmlspecialchars($m['breakfast']); ?></p>
            </div>
            <div class="mb-2">
              <span class="badge bg-primary small mb-1">☀️ Lunch</span>
              <p class="small text-navy mb-0"><?php echo htmlspecialchars($m['lunch']); ?></p>
            </div>
            <div class="mb-2">
              <span class="badge bg-secondary small mb-1">☕ Snacks</span>
              <p class="small text-navy mb-0"><?php echo htmlspecialchars($m['snacks']); ?></p>
            </div>
            <div>
              <span class="badge bg-navy small mb-1">🌙 Dinner</span>
              <p class="small text-navy mb-0"><?php echo htmlspecialchars($m['dinner']); ?></p>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

  </div>

  <!-- ADMIN EDIT MESS MODAL -->
  <?php if ($isAdmin): ?>
  <div class="modal fade" id="modalEditMess" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content rounded-4 border-0 shadow">
        <div class="modal-header bg-navy text-white p-4">
          <h5 class="modal-title fw-bold"><i class="bi bi-pencil-square me-2"></i>Update Meal Schedule: <span id="modal_day_title"></span></h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
        </div>
        <form method="POST" action="mess.php">
          <input type="hidden" name="action" value="update_mess">
          <input type="hidden" name="mess_id" id="edit_mess_id">
          <div class="modal-body p-4">
            <div class="mb-3">
              <label class="form-label fw-bold text-navy small">Breakfast Items *</label>
              <textarea name="breakfast" id="edit_breakfast" class="form-control" rows="2" required></textarea>
            </div>
            <div class="mb-3">
              <label class="form-label fw-bold text-navy small">Lunch Items *</label>
              <textarea name="lunch" id="edit_lunch" class="form-control" rows="2" required></textarea>
            </div>
            <div class="mb-3">
              <label class="form-label fw-bold text-navy small">Evening Snacks *</label>
              <textarea name="snacks" id="edit_snacks" class="form-control" rows="2" required></textarea>
            </div>
            <div class="mb-3">
              <label class="form-label fw-bold text-navy small">Dinner Items *</label>
              <textarea name="dinner" id="edit_dinner" class="form-control" rows="2" required></textarea>
            </div>
            <div class="mb-3">
              <label class="form-label fw-bold text-navy small">Monthly Mess Fee (₹) *</label>
              <input type="number" name="monthly_mess_fee" id="edit_mess_fee" class="form-control" required>
            </div>
          </div>
          <div class="modal-footer p-3 bg-light">
            <button type="button" class="btn btn-secondary rounded-pill" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold">Save Menu</button>
          </div>
        </form>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
  <script src="script.js"></script>
  <script>
    function openMessEditModal(m) {
      document.getElementById('modal_day_title').textContent = m.day_of_week;
      document.getElementById('edit_mess_id').value = m.id;
      document.getElementById('edit_breakfast').value = m.breakfast;
      document.getElementById('edit_lunch').value = m.lunch;
      document.getElementById('edit_snacks').value = m.snacks;
      document.getElementById('edit_dinner').value = m.dinner;
      document.getElementById('edit_mess_fee').value = m.monthly_mess_fee;
      new bootstrap.Modal(document.getElementById('modalEditMess')).show();
    }
  </script>
</body>
</html>
