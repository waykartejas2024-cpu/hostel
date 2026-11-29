<?php
/**
 * AJMVPS CENTRAL HOSTEL MANAGEMENT SYSTEM
 * Hostel Attendance Management (attendance.php)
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

// Handle Admin Attendance Marking (POST)
if ($isAdmin && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_attendance') {
    $attDate = $_POST['attendance_date'] ?? date('Y-m-d');
    $statuses = $_POST['status'] ?? [];

    $stmtCheck = $pdo->prepare("SELECT id FROM `attendance` WHERE student_id = ? AND attendance_date = ?");
    $stmtInsert = $pdo->prepare("INSERT INTO `attendance` (`student_id`, `room_number`, `attendance_date`, `status`, `remarks`, `marked_by`) VALUES (?, ?, ?, ?, ?, ?)");
    $stmtUpdate = $pdo->prepare("UPDATE `attendance` SET `status` = ?, `remarks` = ?, `marked_by` = ? WHERE id = ?");

    foreach ($statuses as $stuId => $stat) {
        $rNo = $_POST['room_num'][$stuId] ?? '101';
        $rem = $_POST['remarks'][$stuId] ?? 'Biometric Night Roll-Call';
        $stmtCheck->execute([$stuId, $attDate]);
        $existingId = $stmtCheck->fetchColumn();

        if ($existingId) {
            $stmtUpdate->execute([$stat, $rem, 'Chief Warden', $existingId]);
        } else {
            $stmtInsert->execute([$stuId, $rNo, $attDate, $stat, $rem, 'Chief Warden']);
        }
    }
    $flashMessage = "Attendance for date $attDate recorded successfully!";
}

// Student View Logic
$studentAttRecords = [];
$attPercent = 100;
$totalDays = 0;
$presentDays = 0;
$absentDays = 0;

if ($isStudent) {
    $studentId = $_SESSION['student_id'];
    $stmt = $pdo->prepare("SELECT * FROM `attendance` WHERE `student_id` = ? ORDER BY `attendance_date` DESC");
    $stmt->execute([$studentId]);
    $studentAttRecords = $stmt->fetchAll();

    $totalDays = count($studentAttRecords);
    $presentDays = count(array_filter($studentAttRecords, fn($a) => $a['status'] === 'Present'));
    $absentDays = count(array_filter($studentAttRecords, fn($a) => $a['status'] === 'Absent'));
    $attPercent = $totalDays > 0 ? round(($presentDays / $totalDays) * 100) : 100;
}

// Admin View Logic
$selectedDate = $_GET['date'] ?? date('Y-m-d');
$filterRoom = $_GET['room'] ?? '';

$adminStudentsQuery = "SELECT s.id, s.student_id, s.name, s.room_number, s.bed_number, a.status AS att_status, a.remarks AS att_remarks 
                       FROM `students` s 
                       LEFT JOIN `attendance` a ON s.id = a.student_id AND a.attendance_date = '$selectedDate'";
if (!empty($filterRoom)) {
    $adminStudentsQuery .= " WHERE s.room_number = '$filterRoom'";
}
$adminStudentsQuery .= " ORDER BY s.room_number ASC, s.bed_number ASC";
$adminStudentsList = $pdo->query($adminStudentsQuery)->fetchAll();

$roomsList = $pdo->query("SELECT DISTINCT room_number FROM `rooms` ORDER BY room_number ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Hostel Attendance | HOSTEL SYSTEM</title>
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
          <h1 class="portal-main-title fs-5 mb-0">HOSTEL SYSTEM • ATTENDANCE</h1>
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

    <!-- STUDENT ATTENDANCE VIEW -->
    <?php if ($isStudent): ?>
      <div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
          <div>
            <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1 fw-bold text-uppercase mb-2">Resident Record</span>
            <h3 class="fw-bold text-navy mb-1">My Hostel Attendance History</h3>
            <p class="text-muted small mb-0">Daily night roll-call verification records conducted by the warden office.</p>
          </div>
          <div class="d-flex gap-3">
            <div class="text-center p-3 bg-light rounded-3">
              <span class="text-muted small d-block">Overall Attendance</span>
              <h3 class="fw-bold text-success mb-0"><?php echo $attPercent; ?>%</h3>
            </div>
            <div class="text-center p-3 bg-light rounded-3">
              <span class="text-muted small d-block">Present Days</span>
              <h3 class="fw-bold text-navy mb-0"><?php echo $presentDays; ?> / <?php echo $totalDays; ?></h3>
            </div>
          </div>
        </div>
      </div>

      <div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4">
        <div class="table-responsive">
          <table class="table table-hover align-middle small mb-0">
            <thead class="table-light">
              <tr>
                <th>Date</th>
                <th>Room No</th>
                <th>Attendance Status</th>
                <th>Remarks / Verified By</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($studentAttRecords)): ?>
                <tr><td colspan="4" class="text-center text-muted py-4">No attendance logs available.</td></tr>
              <?php else: ?>
                <?php foreach ($studentAttRecords as $r): ?>
                  <tr>
                    <td><strong><?php echo htmlspecialchars($r['attendance_date']); ?></strong></td>
                    <td>Room <?php echo htmlspecialchars($r['room_number']); ?></td>
                    <td>
                      <span class="badge <?php echo $r['status'] === 'Present' ? 'bg-success' : ($r['status'] === 'On Leave' ? 'bg-warning text-dark' : 'bg-danger'); ?> px-3 py-1 rounded-pill">
                        <?php echo htmlspecialchars($r['status']); ?>
                      </span>
                    </td>
                    <td class="text-muted"><?php echo htmlspecialchars($r['remarks'] ?: 'Roll-Call'); ?> (<?php echo htmlspecialchars($r['marked_by'] ?: 'Warden'); ?>)</td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    <?php endif; ?>

    <!-- ADMIN ATTENDANCE MARKER -->
    <?php if ($isAdmin): ?>
      <div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3 pb-3 border-bottom">
          <div>
            <h4 class="fw-bold text-navy mb-1"><i class="bi bi-calendar-check-fill text-primary me-2"></i>Hostel Attendance Management Desk</h4>
            <p class="text-muted small mb-0">Mark night roll-call attendance for all student residents room-wise</p>
          </div>
          
          <form method="GET" action="attendance.php" class="d-flex gap-2">
            <input type="date" name="date" class="form-control form-control-sm" value="<?php echo htmlspecialchars($selectedDate); ?>" onchange="this.form.submit()">
            <select name="room" class="form-select form-select-sm" onchange="this.form.submit()">
              <option value="">All Rooms</option>
              <?php foreach ($roomsList as $rm): ?>
                <option value="<?php echo htmlspecialchars($rm['room_number']); ?>" <?php echo $filterRoom === $rm['room_number'] ? 'selected' : ''; ?>>Room <?php echo htmlspecialchars($rm['room_number']); ?></option>
              <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-outline-navy btn-sm">Filter</button>
          </form>
        </div>

        <form method="POST" action="attendance.php">
          <input type="hidden" name="action" value="save_attendance">
          <input type="hidden" name="attendance_date" value="<?php echo htmlspecialchars($selectedDate); ?>">

          <div class="d-flex justify-content-between align-items-center mb-3">
            <span class="small text-muted">Showing residents for Date: <strong><?php echo htmlspecialchars($selectedDate); ?></strong></span>
            <button type="button" class="btn btn-outline-success btn-sm rounded-pill" onclick="markAll('Present')">
              <i class="bi bi-check-all me-1"></i> Mark All Present
            </button>
          </div>

          <div class="table-responsive">
            <table class="table table-hover align-middle small mb-0">
              <thead class="table-light">
                <tr>
                  <th>Student ID</th>
                  <th>Resident Name</th>
                  <th>Room No</th>
                  <th>Bed</th>
                  <th>Attendance Status</th>
                  <th>Remarks</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($adminStudentsList as $stu): 
                  $currentStatus = $stu['att_status'] ?: 'Present';
                ?>
                  <tr>
                    <td><strong><?php echo htmlspecialchars($stu['student_id']); ?></strong></td>
                    <td><strong><?php echo htmlspecialchars($stu['name']); ?></strong></td>
                    <td><span class="badge bg-primary">Room <?php echo htmlspecialchars($stu['room_number']); ?></span></td>
                    <td><span class="badge bg-secondary"><?php echo htmlspecialchars($stu['bed_number']); ?></span></td>
                    <td>
                      <input type="hidden" name="room_num[<?php echo $stu['id']; ?>]" value="<?php echo htmlspecialchars($stu['room_number']); ?>">
                      <div class="btn-group btn-group-sm" role="group">
                        <input type="radio" class="btn-check" name="status[<?php echo $stu['id']; ?>]" id="pres_<?php echo $stu['id']; ?>" value="Present" <?php echo $currentStatus === 'Present' ? 'checked' : ''; ?>>
                        <label class="btn btn-outline-success" for="pres_<?php echo $stu['id']; ?>">Present</label>

                        <input type="radio" class="btn-check" name="status[<?php echo $stu['id']; ?>]" id="abs_<?php echo $stu['id']; ?>" value="Absent" <?php echo $currentStatus === 'Absent' ? 'checked' : ''; ?>>
                        <label class="btn btn-outline-danger" for="abs_<?php echo $stu['id']; ?>">Absent</label>

                        <input type="radio" class="btn-check" name="status[<?php echo $stu['id']; ?>]" id="leave_<?php echo $stu['id']; ?>" value="On Leave" <?php echo $currentStatus === 'On Leave' ? 'checked' : ''; ?>>
                        <label class="btn btn-outline-warning" for="leave_<?php echo $stu['id']; ?>">On Leave</label>
                      </div>
                    </td>
                    <td>
                      <input type="text" name="remarks[<?php echo $stu['id']; ?>]" class="form-control form-control-sm" value="<?php echo htmlspecialchars($stu['att_remarks'] ?: 'Roll-Call Verified'); ?>" placeholder="Remarks">
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>

          <div class="mt-4 text-end">
            <button type="submit" class="btn btn-primary rounded-pill px-5 fw-bold shadow-sm">
              <i class="bi bi-save me-1"></i> Save Attendance Records
            </button>
          </div>
        </form>
      </div>
    <?php endif; ?>

  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
  <script src="script.js"></script>
  <script>
    function markAll(status) {
      document.querySelectorAll(`input[value="${status}"]`).forEach(radio => radio.checked = true);
    }
  </script>
</body>
</html>
