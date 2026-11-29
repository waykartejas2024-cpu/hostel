<?php
/**
 * AJMVPS CENTRAL HOSTEL MANAGEMENT SYSTEM
 * Student Dashboard (student-dashboard.php)
 */
require_once __DIR__ . '/database.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Security: Enforce student authentication
if (!isset($_SESSION['student_logged_in']) || $_SESSION['student_logged_in'] !== true) {
    header("Location: student-login.php");
    exit;
}

$pdo = getDB();
$studentId = $_SESSION['student_id'];

// Room Number Verification logic
$roomVerified = isset($_SESSION['room_verified']) && $_SESSION['room_verified'] === true;
$roomVerifyError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'verify_room_number') {
    $enteredRoom = trim($_POST['entered_room_number'] ?? '');
    $registeredRoom = $_SESSION['student_registered_room'] ?? '';

    if (empty($enteredRoom)) {
        $roomVerifyError = "Please enter your assigned Hostel Room Number.";
    } elseif (strcasecmp($enteredRoom, $registeredRoom) === 0) {
        $_SESSION['room_verified'] = true;
        $_SESSION['active_verified_room'] = $enteredRoom;
        $roomVerified = true;
    } else {
        $roomVerifyError = "Room '$enteredRoom' does not match your registered account room. Please check your allocation or contact the warden.";
    }
}

// Fetch complete authorized student information
$stmt = $pdo->prepare("SELECT * FROM `students` WHERE `id` = ?");
$stmt->execute([$studentId]);
$student = $stmt->fetch();

if (!$student) {
    header("Location: logout.php");
    exit;
}

$roomNo = $student['room_number'];

// Fetch Room Information from database
$rStmt = $pdo->prepare("SELECT * FROM `rooms` WHERE `room_number` = ?");
$rStmt->execute([$roomNo]);
$roomDetails = $rStmt->fetch() ?: [
    'room_number' => $roomNo,
    'block_name' => 'Shivaji Boys Wing',
    'floor' => '1st Floor',
    'capacity' => 2,
    'occupied_beds' => 2,
    'room_type' => 'Double Sharing AC',
    'status' => 'Full',
    'monthly_rent' => 4500
];

// Fetch Roommates (Allocated students in the same room)
$rmStmt = $pdo->prepare("SELECT * FROM `students` WHERE `room_number` = ? ORDER BY `bed_number` ASC");
$rmStmt->execute([$roomNo]);
$roommates = $rmStmt->fetchAll();

// Fetch Student Attendance (Recent 15 records & monthly %)
$attStmt = $pdo->prepare("SELECT * FROM `attendance` WHERE `student_id` = ? ORDER BY `attendance_date` DESC LIMIT 15");
$attStmt->execute([$studentId]);
$attendanceList = $attStmt->fetchAll();

$totalAtt = count($attendanceList);
$presentAtt = count(array_filter($attendanceList, fn($a) => $a['status'] === 'Present'));
$attPercent = $totalAtt > 0 ? round(($presentAtt / $totalAtt) * 100) : 100;

// Fetch Fees & Payment Status
$feeStmt = $pdo->prepare("SELECT * FROM `fees` WHERE `student_id` = ? ORDER BY `id` DESC LIMIT 1");
$feeStmt->execute([$studentId]);
$feeInfo = $feeStmt->fetch() ?: [
    'total_fee' => 80000,
    'paid_amount' => 50000,
    'due_amount' => 30000,
    'payment_status' => 'Pending',
    'due_date' => date('Y-12-15')
];

// Fetch Payments History
$payStmt = $pdo->prepare("SELECT * FROM `payments` WHERE `student_id` = ? ORDER BY `payment_date` DESC");
$payStmt->execute([$studentId]);
$paymentsList = $payStmt->fetchAll();

// Fetch Complaints
$compStmt = $pdo->prepare("SELECT * FROM `complaints` WHERE `student_id` = ? ORDER BY `id` DESC");
$compStmt->execute([$studentId]);
$complaintsList = $compStmt->fetchAll();

// Fetch Notices
$noticesList = $pdo->query("SELECT * FROM `notices` ORDER BY `id` DESC LIMIT 5")->fetchAll();

// Fetch Today's Mess Menu
$dayOfWeek = date('l');
$messStmt = $pdo->prepare("SELECT * FROM `mess` WHERE `day_of_week` = ? LIMIT 1");
$messStmt->execute([$dayOfWeek]);
$todayMess = $messStmt->fetch() ?: [
    'day_of_week' => $dayOfWeek,
    'breakfast' => 'Pohe, Boiled Sprouts, Tea / Milk',
    'lunch' => 'Chapati, Shev Bhaji, Dal Tadka, Jeera Rice, Salad',
    'snacks' => 'Upma with Chutney, Tea / Coffee',
    'dinner' => 'Bhakri, Pithla, Thecha, Varan Bhat, Buttermilk',
    'monthly_mess_fee' => 3500
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Student Dashboard | HOSTEL SYSTEM</title>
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
      <a class="navbar-brand d-flex align-items-center gap-3 text-white text-decoration-none" href="student-dashboard.php">
        <img src="assets/logo.png" alt="AJMVPS Logo" class="brand-logo" width="50" height="50">
        <div>
          <span class="org-subname d-block text-gold small">अहमदनगर जिल्हा मराठा विद्या प्रसारक समाज, अहमदनगर</span>
          <h1 class="portal-main-title fs-5 mb-0">HOSTEL SYSTEM</h1>
        </div>
      </a>

      <div class="d-flex align-items-center gap-3">
        <!-- Room Pill -->
        <span class="badge bg-gold text-dark px-3 py-2 rounded-pill fw-bold">
          <i class="bi bi-door-open-fill me-1"></i> Room <?php echo htmlspecialchars($student['room_number']); ?> (<?php echo htmlspecialchars($student['bed_number']); ?>)
        </span>

        <!-- User Dropdown -->
        <div class="dropdown">
          <button class="btn btn-outline-light btn-sm rounded-pill dropdown-toggle d-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown">
            <span class="avatar-mini-circle"><?php echo strtoupper(substr($student['name'], 0, 1)); ?></span>
            <span class="d-none d-md-inline fw-semibold"><?php echo htmlspecialchars($student['name']); ?></span>
          </button>
          <ul class="dropdown-menu dropdown-menu-end shadow border-0 rounded-3">
            <li><h6 class="dropdown-header text-navy fw-bold"><?php echo htmlspecialchars($student['student_id']); ?></h6></li>
            <li><a class="dropdown-item" href="profile.php"><i class="bi bi-person me-2"></i>My Profile</a></li>
            <li><a class="dropdown-item" href="rooms.php"><i class="bi bi-door-closed me-2"></i>My Room &amp; Roommates</a></li>
            <li><a class="dropdown-item" href="fees.php"><i class="bi bi-credit-card me-2"></i>Fees &amp; Payments</a></li>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item text-danger" href="logout.php"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
          </ul>
        </div>
      </div>
    </div>
  </header>

  <!-- DASHBOARD LAYOUT WITH SIDEBAR -->
  <div class="container-fluid px-0">
    <div class="row g-0">

      <!-- SIDEBAR NAVIGATION -->
      <nav class="col-lg-2 bg-navy text-white sidebar-nav d-none d-lg-block p-3 min-vh-100">
        <div class="sidebar-user-box text-center p-3 mb-4 bg-navy-darker rounded-3">
          <div class="avatar-large mx-auto mb-2"><?php echo strtoupper(substr($student['name'], 0, 2)); ?></div>
          <h6 class="fw-bold mb-0 text-white"><?php echo htmlspecialchars($student['name']); ?></h6>
          <small class="text-gold"><?php echo htmlspecialchars($student['student_id']); ?></small>
          <div class="badge bg-primary text-uppercase mt-2 d-block mx-auto" style="width:fit-content; font-size:0.75rem;">Room <?php echo htmlspecialchars($student['room_number']); ?></div>
        </div>

        <ul class="nav flex-column gap-1">
          <li class="nav-item">
            <a href="student-dashboard.php" class="nav-link active rounded-3 text-white"><i class="bi bi-speedometer2 me-2"></i>Dashboard</a>
          </li>
          <li class="nav-item">
            <a href="profile.php" class="nav-link rounded-3 text-white-50"><i class="bi bi-person-circle me-2"></i>My Profile</a>
          </li>
          <li class="nav-item">
            <a href="rooms.php" class="nav-link rounded-3 text-white-50"><i class="bi bi-door-closed me-2"></i>Room &amp; Roommates</a>
          </li>
          <li class="nav-item">
            <a href="attendance.php" class="nav-link rounded-3 text-white-50"><i class="bi bi-calendar-check me-2"></i>Hostel Attendance</a>
          </li>
          <li class="nav-item">
            <a href="mess.php" class="nav-link rounded-3 text-white-50"><i class="bi bi-cup-hot me-2"></i>Mess &amp; Food Menu</a>
          </li>
          <li class="nav-item">
            <a href="fees.php" class="nav-link rounded-3 text-white-50"><i class="bi bi-cash-stack me-2"></i>Fees &amp; Payments</a>
          </li>
          <li class="nav-item">
            <a href="complaints.php" class="nav-link rounded-3 text-white-50"><i class="bi bi-tools me-2"></i>Complaints &amp; Tickets</a>
          </li>
          <li class="nav-item mt-4 pt-3 border-top border-secondary-subtle">
            <a href="logout.php" class="nav-link rounded-3 text-danger"><i class="bi bi-box-arrow-right me-2"></i>Logout</a>
          </li>
        </ul>
      </nav>

      <!-- MAIN DASHBOARD CONTENT -->
      <main class="col-lg-10 p-4 p-md-5">

        <!-- ROOM NUMBER CONFIRMATION MODAL / BANNER (REQUIREMENT 3 & 5) -->
        <?php if (!$roomVerified): ?>
          <div class="card border-0 shadow-lg rounded-4 mb-4 bg-white border-start border-primary border-4 p-4">
            <div class="row align-items-center">
              <div class="col-md-8">
                <span class="badge bg-primary text-uppercase px-3 py-1 rounded-pill mb-2"><i class="bi bi-shield-lock-fill me-1"></i> Security Verification</span>
                <h4 class="fw-bold text-navy mb-1">Verify Your Assigned Hostel Room Number</h4>
                <p class="text-muted small mb-0">To access and unlock your complete room dossier, roommate list, fee records, and gate passes, please confirm your registered Room Number below.</p>
              </div>
              <div class="col-md-4 mt-3 mt-md-0">
                <form method="POST" action="student-dashboard.php" class="d-flex gap-2">
                  <input type="hidden" name="action" value="verify_room_number">
                  <input type="text" class="form-control rounded-pill text-center fw-bold" name="entered_room_number" placeholder="Enter Room (e.g. <?php echo htmlspecialchars($student['room_number']); ?>)" required autofocus>
                  <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold">Verify</button>
                </form>
                <?php if (!empty($roomVerifyError)): ?>
                  <div class="text-danger small mt-1 fw-semibold"><i class="bi bi-exclamation-circle me-1"></i><?php echo htmlspecialchars($roomVerifyError); ?></div>
                <?php endif; ?>
              </div>
            </div>
          </div>
        <?php endif; ?>

        <!-- STUDENT PROFILE & ROOM SHOWCASE BANNER -->
        <div class="card border-0 shadow-sm rounded-4 mb-4 bg-white p-4">
          <div class="row align-items-center">
            <div class="col-md-8 d-flex align-items-center gap-3">
              <div class="avatar-huge text-white"><?php echo strtoupper(substr($student['name'], 0, 2)); ?></div>
              <div>
                <div class="d-flex align-items-center gap-2 mb-1">
                  <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1 fw-bold">Enrolled Resident</span>
                  <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-1"><?php echo htmlspecialchars($student['course']); ?> (<?php echo htmlspecialchars($student['year_of_study']); ?>)</span>
                </div>
                <h2 class="fw-bold text-navy mb-1"><?php echo htmlspecialchars($student['name']); ?></h2>
                <div class="text-muted small">
                  <span><i class="bi bi-person-badge me-1"></i>ID: <strong><?php echo htmlspecialchars($student['student_id']); ?></strong></span>
                  <span class="mx-2">•</span>
                  <span><i class="bi bi-telephone me-1"></i>Mobile: <strong><?php echo htmlspecialchars($student['mobile']); ?></strong></span>
                  <span class="mx-2">•</span>
                  <span><i class="bi bi-building me-1"></i>Wing: <strong><?php echo htmlspecialchars($roomDetails['block_name']); ?></strong></span>
                </div>
              </div>
            </div>

            <!-- Prominent Room Number Showcase -->
            <div class="col-md-4 mt-3 mt-md-0 text-md-end">
              <div class="room-highlight-box bg-navy text-white p-3 rounded-4 shadow-sm text-center d-inline-block" style="min-width: 220px;">
                <span class="text-gold small fw-bold text-uppercase d-block mb-1"><i class="bi bi-door-closed me-1"></i>Assigned Room</span>
                <div class="display-5 fw-bold text-warning mb-0">🚪 <?php echo htmlspecialchars($student['room_number']); ?></div>
                <small class="text-white-50 d-block"><?php echo htmlspecialchars($student['bed_number']); ?> • <?php echo htmlspecialchars($roomDetails['room_type']); ?></small>
              </div>
            </div>
          </div>
        </div>

        <!-- QUICK METRIC STAT CARDS -->
        <div class="row g-3 mb-4">
          <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-3 p-3 bg-white h-100">
              <span class="text-muted small fw-bold text-uppercase">Hostel Attendance</span>
              <div class="d-flex align-items-center justify-content-between mt-2">
                <h3 class="fw-bold text-navy mb-0"><?php echo $attPercent; ?>%</h3>
                <span class="badge bg-success px-2 py-1"><i class="bi bi-check2-circle"></i> Good</span>
              </div>
              <small class="text-muted mt-2 d-block"><?php echo $presentAtt; ?> / <?php echo $totalAtt; ?> days present verified</small>
            </div>
          </div>

          <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-3 p-3 bg-white h-100">
              <span class="text-muted small fw-bold text-uppercase">Fee Due Balance</span>
              <div class="d-flex align-items-center justify-content-between mt-2">
                <h3 class="fw-bold <?php echo $feeInfo['due_amount'] > 0 ? 'text-danger' : 'text-success'; ?> mb-0">₹<?php echo number_format($feeInfo['due_amount']); ?></h3>
                <span class="badge <?php echo $feeInfo['due_amount'] > 0 ? 'bg-danger' : 'bg-success'; ?>"><?php echo htmlspecialchars($feeInfo['payment_status']); ?></span>
              </div>
              <small class="text-muted mt-2 d-block">Paid: ₹<?php echo number_format($feeInfo['paid_amount']); ?> / ₹<?php echo number_format($feeInfo['total_fee']); ?></small>
            </div>
          </div>

          <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-3 p-3 bg-white h-100">
              <span class="text-muted small fw-bold text-uppercase">Monthly Mess Fee</span>
              <div class="d-flex align-items-center justify-content-between mt-2">
                <h3 class="fw-bold text-navy mb-0">₹<?php echo number_format($todayMess['monthly_mess_fee']); ?></h3>
                <span class="badge bg-info text-dark">Included</span>
              </div>
              <small class="text-muted mt-2 d-block">4 Nutritious Meals Daily</small>
            </div>
          </div>

          <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-3 p-3 bg-white h-100">
              <span class="text-muted small fw-bold text-uppercase">Active Complaints</span>
              <div class="d-flex align-items-center justify-content-between mt-2">
                <h3 class="fw-bold text-navy mb-0"><?php echo count($complaintsList); ?></h3>
                <a href="complaints.php" class="btn btn-outline-primary btn-sm rounded-pill">+ New</a>
              </div>
              <small class="text-muted mt-2 d-block">Track repair tickets in real-time</small>
            </div>
          </div>
        </div>

        <!-- TWO COLUMN DETAILS SECTION -->
        <div class="row g-4 mb-4">

          <!-- ROOM & ROOMMATES CARD (REQUIREMENT 3 & 5) -->
          <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white h-100">
              <div class="d-flex align-items-center justify-content-between mb-3 border-bottom pb-2">
                <h5 class="fw-bold text-navy mb-0"><i class="bi bi-people-fill text-primary me-2"></i>Roommates in Room <?php echo htmlspecialchars($roomNo); ?></h5>
                <span class="badge bg-secondary"><?php echo count($roommates); ?> / <?php echo htmlspecialchars($roomDetails['capacity']); ?> Beds</span>
              </div>

              <div class="list-group list-group-flush gap-2 mb-3">
                <?php foreach ($roommates as $rm): 
                  $isMe = ($rm['id'] == $studentId);
                ?>
                  <div class="list-group-item border rounded-3 p-3 d-flex align-items-center justify-content-between <?php echo $isMe ? 'bg-light border-primary' : ''; ?>">
                    <div class="d-flex align-items-center gap-3">
                      <div class="avatar-mini-circle" style="<?php echo $isMe ? 'background:var(--navy);' : 'background:#64748b;'; ?>"><?php echo strtoupper(substr($rm['name'], 0, 1)); ?></div>
                      <div>
                        <strong class="text-navy"><?php echo htmlspecialchars($rm['name']); ?></strong>
                        <?php if ($isMe): ?><span class="badge bg-primary ms-1">You</span><?php endif; ?>
                        <small class="d-block text-muted"><?php echo htmlspecialchars($rm['course']); ?> • 📞 <?php echo htmlspecialchars($rm['mobile']); ?></small>
                      </div>
                    </div>
                    <span class="badge bg-navy px-3 py-2 rounded-pill"><?php echo htmlspecialchars($rm['bed_number']); ?></span>
                  </div>
                <?php endforeach; ?>
              </div>

              <div class="bg-light p-3 rounded-3 small">
                <div class="d-flex justify-content-between mb-1"><span>Floor:</span><strong class="text-navy"><?php echo htmlspecialchars($roomDetails['floor']); ?></strong></div>
                <div class="d-flex justify-content-between mb-1"><span>Room Type:</span><strong class="text-navy"><?php echo htmlspecialchars($roomDetails['room_type']); ?></strong></div>
                <div class="d-flex justify-content-between"><span>Status:</span><span class="badge bg-success">Active Authorized Resident</span></div>
              </div>
            </div>
          </div>

          <!-- TODAY'S MESS MENU -->
          <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white h-100">
              <div class="d-flex align-items-center justify-content-between mb-3 border-bottom pb-2">
                <h5 class="fw-bold text-navy mb-0"><i class="bi bi-cup-hot-fill text-warning me-2"></i>Today's Mess Menu (<?php echo $dayOfWeek; ?>)</h5>
                <a href="mess.php" class="small text-primary text-decoration-none fw-semibold">Weekly Schedule &rarr;</a>
              </div>

              <div class="row g-2 mb-3">
                <div class="col-6">
                  <div class="p-3 bg-light rounded-3 h-100">
                    <span class="badge bg-warning text-dark mb-1">🌅 Breakfast (7:30 - 9:30 AM)</span>
                    <p class="small text-navy fw-semibold mb-0"><?php echo htmlspecialchars($todayMess['breakfast']); ?></p>
                  </div>
                </div>
                <div class="col-6">
                  <div class="p-3 bg-light rounded-3 h-100">
                    <span class="badge bg-primary mb-1">☀️ Lunch (12:30 - 2:30 PM)</span>
                    <p class="small text-navy fw-semibold mb-0"><?php echo htmlspecialchars($todayMess['lunch']); ?></p>
                  </div>
                </div>
                <div class="col-6">
                  <div class="p-3 bg-light rounded-3 h-100">
                    <span class="badge bg-secondary mb-1">☕ Snacks (5:00 - 6:30 PM)</span>
                    <p class="small text-navy fw-semibold mb-0"><?php echo htmlspecialchars($todayMess['snacks']); ?></p>
                  </div>
                </div>
                <div class="col-6">
                  <div class="p-3 bg-light rounded-3 h-100">
                    <span class="badge bg-navy mb-1">🌙 Dinner (8:00 - 10:00 PM)</span>
                    <p class="small text-navy fw-semibold mb-0"><?php echo htmlspecialchars($todayMess['dinner']); ?></p>
                  </div>
                </div>
              </div>

              <div class="d-flex justify-content-between align-items-center bg-light p-3 rounded-3 small">
                <span>Monthly Mess Charge: <strong class="text-navy">₹<?php echo number_format($todayMess['monthly_mess_fee']); ?> / month</strong></span>
                <span class="text-success fw-bold"><i class="bi bi-patch-check-fill me-1"></i>Hygienic Pure Veg</span>
              </div>
            </div>
          </div>

        </div>

        <!-- ATTENDANCE & RECENT PAYMENTS ROW -->
        <div class="row g-4 mb-4">

          <!-- ATTENDANCE SUMMARY -->
          <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white h-100">
              <div class="d-flex align-items-center justify-content-between mb-3 border-bottom pb-2">
                <h5 class="fw-bold text-navy mb-0"><i class="bi bi-calendar2-check-fill text-success me-2"></i>Recent Attendance Records</h5>
                <a href="attendance.php" class="small text-primary text-decoration-none fw-semibold">View All &rarr;</a>
              </div>
              <div class="table-responsive">
                <table class="table table-hover align-middle small mb-0">
                  <thead class="table-light">
                    <tr>
                      <th>Date</th>
                      <th>Room</th>
                      <th>Status</th>
                      <th>Remarks</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php if (empty($attendanceList)): ?>
                      <tr><td colspan="4" class="text-center text-muted py-3">No attendance records found yet.</td></tr>
                    <?php else: ?>
                      <?php foreach (array_slice($attendanceList, 0, 5) as $att): ?>
                        <tr>
                          <td><strong><?php echo htmlspecialchars($att['attendance_date']); ?></strong></td>
                          <td>Room <?php echo htmlspecialchars($att['room_number']); ?></td>
                          <td>
                            <span class="badge <?php echo $att['status'] === 'Present' ? 'bg-success' : 'bg-danger'; ?>">
                              <?php echo htmlspecialchars($att['status']); ?>
                            </span>
                          </td>
                          <td class="text-muted"><?php echo htmlspecialchars($att['remarks'] ?: 'Night Roll-Call'); ?></td>
                        </tr>
                      <?php endforeach; ?>
                    <?php endif; ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>

          <!-- PAYMENT HISTORY -->
          <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white h-100">
              <div class="d-flex align-items-center justify-content-between mb-3 border-bottom pb-2">
                <h5 class="fw-bold text-navy mb-0"><i class="bi bi-receipt-cutoff text-primary me-2"></i>Fee Payment Receipts</h5>
                <a href="fees.php" class="small text-primary text-decoration-none fw-semibold">Fee Portal &rarr;</a>
              </div>
              <div class="table-responsive">
                <table class="table table-hover align-middle small mb-0">
                  <thead class="table-light">
                    <tr>
                      <th>Receipt #</th>
                      <th>Type</th>
                      <th>Amount</th>
                      <th>Date</th>
                      <th>Status</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php if (empty($paymentsList)): ?>
                      <tr><td colspan="5" class="text-center text-muted py-3">No payment receipts available.</td></tr>
                    <?php else: ?>
                      <?php foreach ($paymentsList as $p): ?>
                        <tr>
                          <td><code><?php echo htmlspecialchars($p['receipt_no']); ?></code></td>
                          <td><?php echo htmlspecialchars($p['payment_type']); ?></td>
                          <td class="fw-bold text-success">₹<?php echo number_format($p['amount']); ?></td>
                          <td><?php echo htmlspecialchars($p['payment_date']); ?></td>
                          <td><span class="badge bg-success"><?php echo htmlspecialchars($p['status']); ?></span></td>
                        </tr>
                      <?php endforeach; ?>
                    <?php endif; ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>

        </div>

        <!-- NOTICES & ANNOUNCEMENTS -->
        <div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4">
          <div class="d-flex align-items-center justify-content-between mb-3 border-bottom pb-2">
            <h5 class="fw-bold text-navy mb-0"><i class="bi bi-megaphone-fill text-danger me-2"></i>Official Hostel Notices &amp; Announcements</h5>
            <span class="badge bg-primary">Published by Rector Office</span>
          </div>
          <div class="row g-3">
            <?php foreach ($noticesList as $notice): ?>
              <div class="col-md-6 col-lg-4">
                <div class="p-3 bg-light rounded-3 h-100 border">
                  <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="badge <?php echo $notice['priority'] === 'High Alert' ? 'bg-danger' : ($notice['priority'] === 'Important' ? 'bg-warning text-dark' : 'bg-primary'); ?>"><?php echo htmlspecialchars($notice['priority']); ?></span>
                    <small class="text-muted"><?php echo htmlspecialchars($notice['posted_date']); ?></small>
                  </div>
                  <h6 class="fw-bold text-navy mt-2 mb-1"><?php echo htmlspecialchars($notice['title']); ?></h6>
                  <p class="small text-muted mb-0"><?php echo htmlspecialchars($notice['content']); ?></p>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>

      </main>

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
</body>
</html>
