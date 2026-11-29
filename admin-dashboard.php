<?php
/**
 * AJMVPS CENTRAL HOSTEL MANAGEMENT SYSTEM
 * Admin Dashboard (admin-dashboard.php)
 * Organization: अहमदनगर जिल्हा मराठा विद्या प्रसारक समाज, अहमदनगर
 */
require_once __DIR__ . '/database.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Security: Enforce admin authentication
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: admin-login.php");
    exit;
}

$pdo = getDB();

$flashMessage = '';
$flashType = 'success';

// Handle POST actions: Add Student, Edit Student, Delete Student, Post Notice
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // 1. Add Student
    if ($action === 'add_student') {
        $studentId = trim($_POST['student_id'] ?? '');
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $mobile = trim($_POST['mobile'] ?? '');
        $parentName = trim($_POST['parent_name'] ?? '');
        $parentMobile = trim($_POST['parent_mobile'] ?? '');
        $course = trim($_POST['course'] ?? '');
        $yearOfStudy = trim($_POST['year_of_study'] ?? '1st Year');
        $gender = trim($_POST['gender'] ?? 'Male');
        $roomNo = trim($_POST['room_number'] ?? '');
        $bedNo = trim($_POST['bed_number'] ?? 'Bed A');
        $bloodGroup = trim($_POST['blood_group'] ?? 'O+');
        $address = trim($_POST['address'] ?? 'Ahmednagar');
        $password = trim($_POST['password'] ?? 'pass123');

        try {
            $hashed = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $pdo->prepare("INSERT INTO `students` (
                `student_id`, `name`, `email`, `password`, `mobile`, `parent_name`, `parent_mobile`, 
                `course`, `year_of_study`, `gender`, `blood_group`, `address`, `admission_date`, `room_number`, `bed_number`, `status`
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, CURDATE(), ?, ?, 'Active')");
            $stmt->execute([
                $studentId, $name, $email, $hashed, $mobile, $parentName, $parentMobile,
                $course, $yearOfStudy, $gender, $bloodGroup, $address, $roomNo, $bedNo
            ]);
            $newStuId = $pdo->lastInsertId();

            // Record room allocation
            $rId = $pdo->query("SELECT id FROM `rooms` WHERE `room_number` = '$roomNo'")->fetchColumn();
            if ($rId) {
                $pdo->prepare("INSERT INTO `room_allocations` (`student_id`, `room_id`, `room_number`, `bed_number`, `allocation_date`) VALUES (?, ?, ?, ?, CURDATE())")->execute([$newStuId, $rId, $roomNo, $bedNo]);
                $pdo->query("UPDATE `rooms` SET occupied_beds = occupied_beds + 1 WHERE id = $rId");
            }

            // Create default fee entry
            $pdo->prepare("INSERT INTO `fees` (`student_id`, `room_number`, `academic_year`, `hostel_fee`, `mess_fee`, `total_fee`, `paid_amount`, `due_amount`, `payment_status`, `due_date`) VALUES (?, ?, '2024-2025', 45000, 35000, 80000, 50000, 30000, 'Pending', DATE_ADD(CURDATE(), INTERVAL 30 DAY))")->execute([$newStuId, $roomNo]);

            $flashMessage = "Resident $name ($studentId) admitted & allocated to Room $roomNo successfully!";
        } catch (PDOException $e) {
            $flashMessage = "Error adding student: " . $e->getMessage();
            $flashType = 'danger';
        }
    }

    // 2. Edit Student
    if ($action === 'edit_student') {
        $id = intval($_POST['student_id_pk'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $mobile = trim($_POST['mobile'] ?? '');
        $parentMobile = trim($_POST['parent_mobile'] ?? '');
        $course = trim($_POST['course'] ?? '');
        $roomNo = trim($_POST['room_number'] ?? '');
        $bedNo = trim($_POST['bed_number'] ?? 'Bed A');

        try {
            $stmt = $pdo->prepare("UPDATE `students` SET `name` = ?, `email` = ?, `mobile` = ?, `parent_mobile` = ?, `course` = ?, `room_number` = ?, `bed_number` = ? WHERE `id` = ?");
            $stmt->execute([$name, $email, $mobile, $parentMobile, $course, $roomNo, $bedNo, $id]);
            $flashMessage = "Student $name updated successfully.";
        } catch (PDOException $e) {
            $flashMessage = "Error updating student: " . $e->getMessage();
            $flashType = 'danger';
        }
    }

    // 3. Delete Student
    if ($action === 'delete_student') {
        $id = intval($_POST['student_id_pk'] ?? 0);
        $stu = $pdo->query("SELECT name, room_number FROM `students` WHERE id = $id")->fetch();
        if ($stu) {
            $pdo->query("UPDATE `rooms` SET occupied_beds = GREATEST(0, occupied_beds - 1) WHERE room_number = '{$stu['room_number']}'");
            $pdo->query("DELETE FROM `students` WHERE id = $id");
            $flashMessage = "Resident {$stu['name']} discharged. Bed vacated in Room {$stu['room_number']}.";
        }
    }
}

// Handle Export CSV
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=AJMVPS_Hostel_Master_Students_' . date('Y-m-d') . '.csv');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Student ID', 'Full Name', 'Room No', 'Bed No', 'Course', 'Year', 'Gender', 'Student Mobile', 'Parent Mobile', 'Blood Group', 'Admission Date', 'Fee Total', 'Fee Paid', 'Fee Due', 'Status']);
    $data = $pdo->query("SELECT s.*, f.total_fee, f.paid_amount, f.due_amount, f.payment_status AS fee_status FROM `students` s LEFT JOIN `fees` f ON s.id = f.student_id ORDER BY s.room_number ASC, s.bed_number ASC")->fetchAll();
    foreach ($data as $r) {
        fputcsv($out, [
            $r['student_id'], $r['name'], $r['room_number'], $r['bed_number'], $r['course'], $r['year_of_study'], $r['gender'],
            $r['mobile'], $r['parent_mobile'], $r['blood_group'], $r['admission_date'], $r['total_fee'] ?? 80000, $r['paid_amount'] ?? 50000, $r['due_amount'] ?? 30000, $r['status']
        ]);
    }
    exit;
}

// Fetch KPI metrics
$totalStudents = $pdo->query("SELECT COUNT(*) FROM `students`")->fetchColumn() ?: 0;
$totalRooms = $pdo->query("SELECT COUNT(*) FROM `rooms`")->fetchColumn() ?: 0;
$availableRooms = $pdo->query("SELECT COUNT(*) FROM `rooms` WHERE occupied_beds < capacity")->fetchColumn() ?: 0;
$occupiedRooms = $pdo->query("SELECT COUNT(*) FROM `rooms` WHERE occupied_beds >= capacity")->fetchColumn() ?: 0;
$totalComplaints = $pdo->query("SELECT COUNT(*) FROM `complaints` WHERE status != 'Resolved'")->fetchColumn() ?: 0;
$pendingPayments = $pdo->query("SELECT SUM(due_amount) FROM `fees` WHERE payment_status != 'Paid'")->fetchColumn() ?: 0;

// Fetch all students for the master directory
$students = $pdo->query("SELECT s.*, f.total_fee, f.paid_amount, f.due_amount, f.payment_status AS fee_status FROM `students` s LEFT JOIN `fees` f ON s.id = f.student_id ORDER BY s.room_number ASC, s.bed_number ASC")->fetchAll();

// Fetch all rooms for dropdowns
$roomsList = $pdo->query("SELECT * FROM `rooms` ORDER BY `room_number` ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Dashboard | HOSTEL SYSTEM</title>
  <link rel="icon" type="image/png" href="assets/logo.png">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Yantramanav:wght@400;500;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="style.css">
</head>
<body class="bg-light">

  <!-- TOP NAVBAR -->
  <header class="navbar navbar-expand-lg navbar-dark bg-navy sticky-top shadow-sm py-2">
    <div class="container-fluid px-4">
      <a class="navbar-brand d-flex align-items-center gap-3 text-white text-decoration-none" href="admin-dashboard.php">
        <img src="assets/logo.png" alt="AJMVPS Logo" class="brand-logo" width="50" height="50">
        <div>
          <span class="org-subname d-block text-gold small">अहमदनगर जिल्हा मराठा विद्या प्रसारक समाज, अहमदनगर</span>
          <h1 class="portal-main-title fs-5 mb-0">HOSTEL SYSTEM • ADMIN CONTROL</h1>
        </div>
      </a>

      <div class="d-flex align-items-center gap-3">
        <span class="badge bg-gold text-dark px-3 py-2 rounded-pill fw-bold">
          <i class="bi bi-shield-check me-1"></i> Chief Warden Access
        </span>
        <a href="logout.php" class="btn btn-outline-danger btn-sm rounded-pill px-3 fw-semibold">
          <i class="bi bi-box-arrow-right me-1"></i> Logout
        </a>
      </div>
    </div>
  </header>

  <!-- DASHBOARD LAYOUT WITH SIDEBAR -->
  <div class="container-fluid px-0">
    <div class="row g-0">

      <!-- SIDEBAR NAVIGATION -->
      <nav class="col-lg-2 bg-navy text-white sidebar-nav d-none d-lg-block p-3 min-vh-100">
        <div class="sidebar-user-box text-center p-3 mb-4 bg-navy-darker rounded-3">
          <div class="avatar-large mx-auto mb-2 bg-gold text-dark">CW</div>
          <h6 class="fw-bold mb-0 text-white"><?php echo htmlspecialchars($_SESSION['admin_name'] ?? 'Chief Warden'); ?></h6>
          <small class="text-gold"><?php echo htmlspecialchars($_SESSION['admin_role'] ?? 'Administrator'); ?></small>
        </div>

        <ul class="nav flex-column gap-1">
          <li class="nav-item">
            <a href="admin-dashboard.php" class="nav-link active rounded-3 text-white"><i class="bi bi-speedometer2 me-2"></i>Admin Dashboard</a>
          </li>
          <li class="nav-item">
            <a href="rooms.php" class="nav-link rounded-3 text-white-50"><i class="bi bi-door-closed me-2"></i>Room Management</a>
          </li>
          <li class="nav-item">
            <a href="attendance.php" class="nav-link rounded-3 text-white-50"><i class="bi bi-calendar-check me-2"></i>Attendance Marker</a>
          </li>
          <li class="nav-item">
            <a href="mess.php" class="nav-link rounded-3 text-white-50"><i class="bi bi-cup-hot me-2"></i>Mess Management</a>
          </li>
          <li class="nav-item">
            <a href="fees.php" class="nav-link rounded-3 text-white-50"><i class="bi bi-cash-stack me-2"></i>Fees &amp; Payments</a>
          </li>
          <li class="nav-item">
            <a href="complaints.php" class="nav-link rounded-3 text-white-50"><i class="bi bi-tools me-2"></i>Complaint Tickets</a>
          </li>
          <li class="nav-item">
            <a href="profile.php" class="nav-link rounded-3 text-white-50"><i class="bi bi-person-circle me-2"></i>Admin Profile</a>
          </li>
          <li class="nav-item mt-4 pt-3 border-top border-secondary-subtle">
            <a href="logout.php" class="nav-link rounded-3 text-danger"><i class="bi bi-box-arrow-right me-2"></i>Logout</a>
          </li>
        </ul>
      </nav>

      <!-- MAIN ADMIN CONTENT -->
      <main class="col-lg-10 p-4 p-md-5">

        <?php if (!empty($flashMessage)): ?>
          <div class="alert alert-<?php echo $flashType; ?> alert-dismissible fade show rounded-3 shadow-sm d-flex align-items-center gap-2 mb-4" role="alert">
            <i class="bi bi-check-circle-fill fs-5"></i>
            <div><?php echo htmlspecialchars($flashMessage); ?></div>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
          </div>
        <?php endif; ?>

        <!-- ADMIN TOP TOOLBAR -->
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
          <div>
            <div class="d-flex align-items-center gap-2">
              <span class="badge bg-gold text-dark px-3 py-1 rounded-pill fw-bold">Chief Warden Portal</span>
              <span class="text-muted small"><?php echo date('l, d F Y'); ?></span>
            </div>
            <h2 class="fw-bold text-navy mb-0">Master Hostel Control Center</h2>
          </div>
          <div class="d-flex gap-2">
            <button type="button" class="btn btn-primary rounded-pill px-4 fw-bold shadow-sm" data-bs-toggle="modal" data-bs-target="#modalAddStudent">
              <i class="bi bi-person-plus-fill me-1"></i> + Admit Student
            </button>
            <a href="admin-dashboard.php?export=csv" class="btn btn-outline-secondary rounded-pill px-3 fw-semibold">
              <i class="bi bi-download me-1"></i> Export CSV
            </a>
            <button type="button" class="btn btn-outline-navy rounded-pill px-3 fw-semibold" onclick="window.print()">
              <i class="bi bi-printer me-1"></i> Print Master Report
            </button>
          </div>
        </div>

        <!-- 6 KPI METRICS REQUIRED BY SPECIFICATION (REQUIREMENT 4) -->
        <div class="row g-3 mb-4">
          <!-- 1. Total Students -->
          <div class="col-md-4 col-lg-2">
            <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100 text-center">
              <div class="avatar-mini-circle mx-auto mb-2 bg-primary text-white"><i class="bi bi-people-fill"></i></div>
              <span class="text-muted small fw-bold text-uppercase d-block">Total Students</span>
              <h3 class="fw-bold text-navy mb-0"><?php echo $totalStudents; ?></h3>
              <small class="text-success fw-semibold">Enrolled</small>
            </div>
          </div>

          <!-- 2. Total Rooms -->
          <div class="col-md-4 col-lg-2">
            <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100 text-center">
              <div class="avatar-mini-circle mx-auto mb-2 bg-navy text-white"><i class="bi bi-door-closed-fill"></i></div>
              <span class="text-muted small fw-bold text-uppercase d-block">Total Rooms</span>
              <h3 class="fw-bold text-navy mb-0"><?php echo $totalRooms; ?></h3>
              <small class="text-muted">Hostel Blocks</small>
            </div>
          </div>

          <!-- 3. Available Rooms -->
          <div class="col-md-4 col-lg-2">
            <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100 text-center">
              <div class="avatar-mini-circle mx-auto mb-2 bg-success text-white"><i class="bi bi-check-circle-fill"></i></div>
              <span class="text-muted small fw-bold text-uppercase d-block">Available Rooms</span>
              <h3 class="fw-bold text-success mb-0"><?php echo $availableRooms; ?></h3>
              <small class="text-success fw-semibold">Beds Vacant</small>
            </div>
          </div>

          <!-- 4. Occupied Rooms -->
          <div class="col-md-4 col-lg-2">
            <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100 text-center">
              <div class="avatar-mini-circle mx-auto mb-2 bg-warning text-dark"><i class="bi bi-building-fill"></i></div>
              <span class="text-muted small fw-bold text-uppercase d-block">Occupied Rooms</span>
              <h3 class="fw-bold text-navy mb-0"><?php echo $occupiedRooms; ?></h3>
              <small class="text-warning fw-semibold">Fully Allocated</small>
            </div>
          </div>

          <!-- 5. Total Complaints -->
          <div class="col-md-4 col-lg-2">
            <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100 text-center">
              <div class="avatar-mini-circle mx-auto mb-2 bg-danger text-white"><i class="bi bi-tools"></i></div>
              <span class="text-muted small fw-bold text-uppercase d-block">Total Complaints</span>
              <h3 class="fw-bold text-danger mb-0"><?php echo $totalComplaints; ?></h3>
              <small class="text-danger fw-semibold">Pending Action</small>
            </div>
          </div>

          <!-- 6. Pending Payments -->
          <div class="col-md-4 col-lg-2">
            <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100 text-center">
              <div class="avatar-mini-circle mx-auto mb-2 bg-gold text-dark"><i class="bi bi-currency-rupee"></i></div>
              <span class="text-muted small fw-bold text-uppercase d-block">Pending Payments</span>
              <h3 class="fw-bold text-navy mb-0">₹<?php echo number_format($pendingPayments / 1000, 0); ?>K</h3>
              <small class="text-muted">Due Balance</small>
            </div>
          </div>
        </div>

        <!-- MASTER STUDENT MANAGEMENT TABLE ("VIEW ALL STUDENT DETAILS") -->
        <div class="card border-0 shadow-sm rounded-4 bg-white p-4 mb-4">
          <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3 pb-3 border-bottom">
            <div>
              <h5 class="fw-bold text-navy mb-0"><i class="bi bi-people-fill text-primary me-2"></i>View All Student Details (Master Directory)</h5>
              <small class="text-muted">Showing all student records with room allocation, course, contact &amp; fee status</small>
            </div>
            
            <!-- Table Search & Room Filter -->
            <div class="d-flex flex-wrap gap-2">
              <div class="input-group input-group-sm" style="width: 260px;">
                <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                <input type="text" class="form-control" id="studentSearchInput" placeholder="Search name, ID, room, phone..." oninput="searchStudents()">
              </div>

              <select class="form-select form-select-sm" id="roomFilterSelect" style="width: 140px;" onchange="searchStudents()">
                <option value="">All Rooms</option>
                <?php foreach ($roomsList as $r): ?>
                  <option value="<?php echo htmlspecialchars($r['room_number']); ?>">Room <?php echo htmlspecialchars($r['room_number']); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>

          <!-- Master Table -->
          <div class="table-responsive">
            <table class="table table-hover align-middle small mb-0" id="allStudentsTable">
              <thead class="table-light">
                <tr>
                  <th>Student ID</th>
                  <th>Student Name</th>
                  <th class="table-primary text-center">Room No</th>
                  <th>Bed</th>
                  <th>Course &amp; Year</th>
                  <th>Mobile</th>
                  <th>Parent Mobile</th>
                  <th>Fee Status</th>
                  <th class="text-end">Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($students as $s): 
                  $isPaid = ($s['fee_status'] === 'Paid' || ($s['due_amount'] ?? 0) <= 0);
                ?>
                  <tr class="student-row" data-id="<?php echo strtolower($s['student_id']); ?>" data-name="<?php echo strtolower($s['name']); ?>" data-room="<?php echo htmlspecialchars($s['room_number']); ?>" data-phone="<?php echo htmlspecialchars($s['mobile']); ?>">
                    <td><strong class="text-navy"><?php echo htmlspecialchars($s['student_id']); ?></strong></td>
                    <td>
                      <div class="fw-bold"><?php echo htmlspecialchars($s['name']); ?></div>
                      <small class="text-muted"><?php echo htmlspecialchars($s['gender']); ?> • <?php echo htmlspecialchars($s['email']); ?></small>
                    </td>
                    <td class="text-center table-primary">
                      <span class="badge bg-primary px-3 py-2 fs-6 rounded-pill">🚪 <?php echo htmlspecialchars($s['room_number']); ?></span>
                    </td>
                    <td><span class="badge bg-secondary"><?php echo htmlspecialchars($s['bed_number']); ?></span></td>
                    <td><?php echo htmlspecialchars($s['course']); ?> (<?php echo htmlspecialchars($s['year_of_study']); ?>)</td>
                    <td><a href="tel:<?php echo htmlspecialchars($s['mobile']); ?>" class="text-decoration-none text-navy"><?php echo htmlspecialchars($s['mobile']); ?></a></td>
                    <td><a href="tel:<?php echo htmlspecialchars($s['parent_mobile']); ?>" class="text-decoration-none text-muted"><?php echo htmlspecialchars($s['parent_mobile']); ?></a></td>
                    <td>
                      <span class="badge <?php echo $isPaid ? 'bg-success' : 'bg-danger'; ?>">
                        <?php echo $isPaid ? 'Paid' : 'Due ₹' . number_format($s['due_amount'] ?? 30000); ?>
                      </span>
                    </td>
                    <td class="text-end">
                      <div class="btn-group btn-group-sm">
                        <button type="button" class="btn btn-outline-primary" onclick="openEditModal(<?php echo htmlspecialchars(json_encode($s)); ?>)" title="Edit Student"><i class="bi bi-pencil-fill"></i></button>
                        <form method="POST" action="admin-dashboard.php" class="d-inline" onsubmit="return confirm('Discharge student <?php echo addslashes($s['name']); ?> from Room <?php echo $s['room_number']; ?>?');">
                          <input type="hidden" name="action" value="delete_student">
                          <input type="hidden" name="student_id_pk" value="<?php echo $s['id']; ?>">
                          <button type="submit" class="btn btn-outline-danger" title="Discharge"><i class="bi bi-trash-fill"></i></button>
                        </form>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>

      </main>

    </div>
  </div>

  <!-- MODAL: ADD STUDENT -->
  <div class="modal fade" id="modalAddStudent" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
      <div class="modal-content rounded-4 border-0 shadow">
        <div class="modal-header bg-navy text-white p-4">
          <h5 class="modal-title fw-bold"><i class="bi bi-person-plus-fill me-2"></i>Admit New Student Resident</h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
        </div>
        <form method="POST" action="admin-dashboard.php">
          <input type="hidden" name="action" value="add_student">
          <div class="modal-body p-4">
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label fw-bold small text-navy">Student ID *</label>
                <input type="text" name="student_id" class="form-control" placeholder="e.g. STU105" required>
              </div>
              <div class="col-md-6">
                <label class="form-label fw-bold small text-navy">Full Name *</label>
                <input type="text" name="name" class="form-control" placeholder="e.g. Ramesh Babasaheb Shinde" required>
              </div>
              <div class="col-md-6">
                <label class="form-label fw-bold small text-navy">Email *</label>
                <input type="email" name="email" class="form-control" placeholder="e.g. ramesh@ajmvps.edu" required>
              </div>
              <div class="col-md-6">
                <label class="form-label fw-bold small text-navy">Mobile Number *</label>
                <input type="tel" name="mobile" class="form-control" placeholder="e.g. +91 98221 23456" required>
              </div>
              <div class="col-md-4">
                <label class="form-label fw-bold small text-navy">Hostel Room No *</label>
                <select name="room_number" class="form-select" required>
                  <?php foreach ($roomsList as $r): ?>
                    <option value="<?php echo htmlspecialchars($r['room_number']); ?>">Room <?php echo htmlspecialchars($r['room_number']); ?> (<?php echo htmlspecialchars($r['block_name']); ?>)</option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-4">
                <label class="form-label fw-bold small text-navy">Bed Number *</label>
                <select name="bed_number" class="form-select" required>
                  <option value="Bed A">Bed A</option>
                  <option value="Bed B">Bed B</option>
                  <option value="Bed C">Bed C</option>
                </select>
              </div>
              <div class="col-md-4">
                <label class="form-label fw-bold small text-navy">Gender *</label>
                <select name="gender" class="form-select" required>
                  <option value="Male">Male</option>
                  <option value="Female">Female</option>
                </select>
              </div>
              <div class="col-md-6">
                <label class="form-label fw-bold small text-navy">Course *</label>
                <input type="text" name="course" class="form-control" placeholder="e.g. B.Sc. Computer Science" required>
              </div>
              <div class="col-md-6">
                <label class="form-label fw-bold small text-navy">Year of Study *</label>
                <select name="year_of_study" class="form-select" required>
                  <option value="1st Year">1st Year</option>
                  <option value="2nd Year">2nd Year</option>
                  <option value="3rd Year">3rd Year</option>
                  <option value="Final Year">Final Year</option>
                </select>
              </div>
              <div class="col-md-6">
                <label class="form-label fw-bold small text-navy">Parent Name *</label>
                <input type="text" name="parent_name" class="form-control" placeholder="e.g. Babasaheb Shinde" required>
              </div>
              <div class="col-md-6">
                <label class="form-label fw-bold small text-navy">Parent Mobile *</label>
                <input type="tel" name="parent_mobile" class="form-control" placeholder="e.g. +91 94220 12345" required>
              </div>
            </div>
          </div>
          <div class="modal-footer p-3 bg-light">
            <button type="button" class="btn btn-secondary rounded-pill" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold">Admit Student &amp; Allocate Room</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- MODAL: EDIT STUDENT -->
  <div class="modal fade" id="modalEditStudent" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
      <div class="modal-content rounded-4 border-0 shadow">
        <div class="modal-header bg-navy text-white p-4">
          <h5 class="modal-title fw-bold"><i class="bi bi-pencil-square me-2"></i>Update Student Record</h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
        </div>
        <form method="POST" action="admin-dashboard.php">
          <input type="hidden" name="action" value="edit_student">
          <input type="hidden" name="student_id_pk" id="edit_id_pk">
          <div class="modal-body p-4">
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label fw-bold small text-navy">Student Name *</label>
                <input type="text" name="name" id="edit_name" class="form-control" required>
              </div>
              <div class="col-md-6">
                <label class="form-label fw-bold small text-navy">Email *</label>
                <input type="email" name="email" id="edit_email" class="form-control" required>
              </div>
              <div class="col-md-6">
                <label class="form-label fw-bold small text-navy">Mobile Number *</label>
                <input type="tel" name="mobile" id="edit_mobile" class="form-control" required>
              </div>
              <div class="col-md-6">
                <label class="form-label fw-bold small text-navy">Parent Mobile *</label>
                <input type="tel" name="parent_mobile" id="edit_parent_mobile" class="form-control" required>
              </div>
              <div class="col-md-4">
                <label class="form-label fw-bold small text-navy">Hostel Room No *</label>
                <select name="room_number" id="edit_room_number" class="form-select" required>
                  <?php foreach ($roomsList as $r): ?>
                    <option value="<?php echo htmlspecialchars($r['room_number']); ?>">Room <?php echo htmlspecialchars($r['room_number']); ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-4">
                <label class="form-label fw-bold small text-navy">Bed Number *</label>
                <select name="bed_number" id="edit_bed_number" class="form-select" required>
                  <option value="Bed A">Bed A</option>
                  <option value="Bed B">Bed B</option>
                  <option value="Bed C">Bed C</option>
                </select>
              </div>
              <div class="col-md-4">
                <label class="form-label fw-bold small text-navy">Course *</label>
                <input type="text" name="course" id="edit_course" class="form-control" required>
              </div>
            </div>
          </div>
          <div class="modal-footer p-3 bg-light">
            <button type="button" class="btn btn-secondary rounded-pill" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold">Save Changes</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- FOOTER -->
  <footer class="bg-navy text-white text-center py-3">
    <div class="container small text-white-50">
      &copy; <?php echo date('Y'); ?> अहमदनगर जिल्हा मराठा विद्या प्रसारक समाज • AJMVPS CENTRAL HOSTEL MANAGEMENT SYSTEM
    </div>
  </footer>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
  <script src="script.js"></script>
  <script>
    function searchStudents() {
      const q = document.getElementById('studentSearchInput').value.toLowerCase().trim();
      const r = document.getElementById('roomFilterSelect').value.trim();
      const rows = document.querySelectorAll('.student-row');

      rows.forEach(row => {
        const id = row.getAttribute('data-id');
        const name = row.getAttribute('data-name');
        const room = row.getAttribute('data-room');
        const phone = row.getAttribute('data-phone');

        let matchQuery = (!q || id.includes(q) || name.includes(q) || room.includes(q) || phone.includes(q));
        let matchRoom = (!r || room === r);

        if (matchQuery && matchRoom) {
          row.style.display = '';
        } else {
          row.style.display = 'none';
        }
      });
    }

    function openEditModal(stu) {
      document.getElementById('edit_id_pk').value = stu.id;
      document.getElementById('edit_name').value = stu.name;
      document.getElementById('edit_email').value = stu.email;
      document.getElementById('edit_mobile').value = stu.mobile;
      document.getElementById('edit_parent_mobile').value = stu.parent_mobile;
      document.getElementById('edit_room_number').value = stu.room_number;
      document.getElementById('edit_bed_number').value = stu.bed_number;
      document.getElementById('edit_course').value = stu.course;

      new bootstrap.Modal(document.getElementById('modalEditStudent')).show();
    }
  </script>
</body>
</html>
