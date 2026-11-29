<?php
require_once __DIR__ . '/config/db.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    $_SESSION['flash_message'] = "Admin credentials required to view all hostel data.";
    $_SESSION['flash_type'] = "error";
    header("Location: admin_login.php");
    exit;
}

$pdo = getDBConnection();

// Handle Server-Side Actions (Add Student, Edit Student, Delete Student, Update Ticket, Approve Leave, Mark Fee Paid, Post Notice, Export CSV)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = $_POST['action'] ?? '';

    // 1. Add Student
    if ($action === 'add_student') {
        $name = trim($_POST['name'] ?? '');
        $roll = trim($_POST['roll_no'] ?? '');
        $room = trim($_POST['room_number'] ?? '');
        $bed = trim($_POST['bed'] ?? 'Bed A');
        $block = trim($_POST['block'] ?? 'Shivaji Boys Wing');
        $course = trim($_POST['course'] ?? '');
        $gender = trim($_POST['gender'] ?? 'Male');
        $phone = trim($_POST['phone'] ?? '');
        $parentPhone = trim($_POST['parent_phone'] ?? '');
        $feePaid = intval($_POST['fee_paid'] ?? 30000);
        $feeTotal = intval($_POST['fee_total'] ?? 45000);
        $floor = strpos($room, '1') === 0 ? '1st Floor' : (strpos($room, '2') === 0 ? '2nd Floor' : '3rd Floor');
        $feeStatus = ($feePaid >= $feeTotal) ? 'Paid' : 'Pending';

        // Check if room exists in rooms table
        $rCheck = $pdo->prepare("SELECT id FROM rooms WHERE room_number = ?");
        $rCheck->execute([$room]);
        if (!$rCheck->fetch()) {
            $rInsert = $pdo->prepare("INSERT INTO rooms (room_number, block, floor, capacity, type, status) VALUES (?, ?, ?, ?, ?, ?)");
            $rInsert->execute([$room, $block, $floor, 3, 'Triple Sharing Non-AC', 'Partial']);
        }

        // Insert student
        try {
            $stmt = $pdo->prepare("INSERT INTO students (
                roll_no, name, room_number, bed, block, floor, course, gender, phone, parent_phone,
                fee_total, fee_paid, fee_status, join_date, blood_group, address, guardian_name, password
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $roll, $name, $room, $bed, $block, $floor, $course, $gender, $phone, $parentPhone,
                $feeTotal, $feePaid, $feeStatus, date('d M Y'), 'O+', 'Ahmednagar', 'Parent', 'pass123'
            ]);
            $_SESSION['flash_message'] = "Student $name admitted to Room $room ($bed) successfully!";
            $_SESSION['flash_type'] = "success";
        } catch (PDOException $e) {
            $_SESSION['flash_message'] = "Error admitting student: " . $e->getMessage();
            $_SESSION['flash_type'] = "error";
        }

        header("Location: admin_dashboard.php#tab-a-students");
        exit;
    }

    // 2. Edit Student
    if ($action === 'edit_student') {
        $id = intval($_POST['student_id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $room = trim($_POST['room_number'] ?? '');
        $bed = trim($_POST['bed'] ?? 'Bed A');
        $block = trim($_POST['block'] ?? '');
        $course = trim($_POST['course'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $parentPhone = trim($_POST['parent_phone'] ?? '');
        $feePaid = intval($_POST['fee_paid'] ?? 0);
        $feeTotal = intval($_POST['fee_total'] ?? 45000);
        $feeStatus = trim($_POST['fee_status'] ?? 'Pending');

        $stmt = $pdo->prepare("UPDATE students SET 
            name = ?, room_number = ?, bed = ?, block = ?, course = ?, 
            phone = ?, parent_phone = ?, fee_paid = ?, fee_total = ?, fee_status = ?
            WHERE id = ?");
        $stmt->execute([$name, $room, $bed, $block, $course, $phone, $parentPhone, $feePaid, $feeTotal, $feeStatus, $id]);

        $_SESSION['flash_message'] = "Student $name updated successfully.";
        $_SESSION['flash_type'] = "success";
        header("Location: admin_dashboard.php#tab-a-students");
        exit;
    }

    // 3. Delete Student
    if ($action === 'delete_student') {
        $id = intval($_POST['student_id'] ?? 0);
        $stu = $pdo->query("SELECT name, room_number, bed FROM students WHERE id = $id")->fetch();
        if ($stu) {
            $pdo->exec("DELETE FROM students WHERE id = $id");
            $_SESSION['flash_message'] = "Resident {$stu['name']} discharged. Bed {$stu['bed']} in Room {$stu['room_number']} is now vacant.";
            $_SESSION['flash_type'] = "info";
        }
        header("Location: admin_dashboard.php#tab-a-students");
        exit;
    }

    // 4. Update Complaint Status
    if ($action === 'update_complaint') {
        $id = intval($_POST['ticket_id'] ?? 0);
        $status = trim($_POST['status'] ?? 'Pending');
        $remarks = "Updated by Warden on " . date('d M Y, h:i A');
        $pdo->prepare("UPDATE complaints SET status = ?, remarks = ? WHERE id = ?")->execute([$status, $remarks, $id]);
        $_SESSION['flash_message'] = "Complaint ticket status updated to $status.";
        $_SESSION['flash_type'] = "success";
        header("Location: admin_dashboard.php#tab-a-complaints");
        exit;
    }

    // 5. Decide Leave
    if ($action === 'decide_leave') {
        $id = intval($_POST['leave_id'] ?? 0);
        $decision = trim($_POST['decision'] ?? 'Approved');
        $pdo->prepare("UPDATE leaves SET status = ? WHERE id = ?")->execute([$decision, $id]);
        $_SESSION['flash_message'] = "Gate pass application has been $decision.";
        $_SESSION['flash_type'] = "success";
        header("Location: admin_dashboard.php#tab-a-leave");
        exit;
    }

    // 6. Mark Fee Paid
    if ($action === 'mark_fee_paid') {
        $id = intval($_POST['student_id'] ?? 0);
        $pdo->prepare("UPDATE students SET fee_paid = fee_total, fee_status = 'Paid' WHERE id = ?")->execute([$id]);
        $_SESSION['flash_message'] = "Fee balance marked as Fully Paid.";
        $_SESSION['flash_type'] = "success";
        header("Location: admin_dashboard.php#tab-a-fees");
        exit;
    }

    // 7. Post Notice
    if ($action === 'post_notice') {
        $title = trim($_POST['title'] ?? '');
        $category = trim($_POST['category'] ?? 'General');
        $priority = trim($_POST['priority'] ?? 'Normal');
        $body = trim($_POST['body'] ?? '');

        if (!empty($title) && !empty($body)) {
            $pdo->prepare("INSERT INTO notices (title, category, priority, body) VALUES (?, ?, ?, ?)")->execute([$title, $category, $priority, $body]);
            $_SESSION['flash_message'] = "Notice broadcasted to all residents!";
            $_SESSION['flash_type'] = "success";
        }
        header("Location: admin_dashboard.php#tab-a-notices");
        exit;
    }
}

// Handle Export to CSV
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=AJMVPS_Hostel_All_Students_' . date('Y-m-d') . '.csv');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Roll No', 'Full Name', 'Room No', 'Bed', 'Hostel Wing', 'Course', 'Student Mobile', 'Guardian Mobile', 'Fee Total', 'Fee Paid', 'Balance Due', 'Fee Status', 'Admission Date']);
    $rows = $pdo->query("SELECT roll_no, name, room_number, bed, block, course, phone, parent_phone, fee_total, fee_paid, (fee_total - fee_paid) AS due, fee_status, join_date FROM students ORDER BY room_number ASC, bed ASC")->fetchAll();
    foreach ($rows as $r) {
        fputcsv($output, [
            $r['roll_no'], $r['name'], $r['room_number'], $r['bed'], $r['block'],
            $r['course'], $r['phone'], $r['parent_phone'], $r['fee_total'], $r['fee_paid'],
            $r['due'], $r['fee_status'], $r['join_date']
        ]);
    }
    exit;
}

// Fetch All Data for Display
$students = $pdo->query("SELECT * FROM students ORDER BY room_number ASC, bed ASC")->fetchAll();
$rooms = $pdo->query("SELECT * FROM rooms ORDER BY room_number ASC")->fetchAll();
$complaints = $pdo->query("SELECT * FROM complaints ORDER BY id DESC")->fetchAll();
$leaves = $pdo->query("SELECT * FROM leaves ORDER BY id DESC")->fetchAll();
$notices = $pdo->query("SELECT * FROM notices ORDER BY id DESC")->fetchAll();

// Calculations for KPI Cards
$totalStudents = count($students);
$boysCount = count(array_filter($students, fn($s) => $s['gender'] === 'Male'));
$girlsCount = count(array_filter($students, fn($s) => $s['gender'] === 'Female'));

$totalBeds = array_sum(array_column($rooms, 'capacity')) ?: 24;
$occupiedBeds = $totalStudents;
$vacantBeds = max(0, $totalBeds - $occupiedBeds);

$pendingComplaints = count(array_filter($complaints, fn($c) => $c['status'] !== 'Resolved'));
$pendingLeaves = count(array_filter($leaves, fn($l) => $l['status'] === 'Pending'));

$totalFeeExpected = array_sum(array_column($students, 'fee_total'));
$totalFeePaid = array_sum(array_column($students, 'fee_paid'));
$totalFeeDue = $totalFeeExpected - $totalFeePaid;

// Extract Unique Rooms for Filter Dropdown
$uniqueRooms = array_unique(array_column($rooms, 'room_number'));
sort($uniqueRooms);

$pageTitle = "Admin Control Dashboard - Show All Data | AJMVPS";
require_once __DIR__ . '/header.php';
?>

<div class="admin-wrapper container">
  
  <!-- Admin Header Toolbar -->
  <div class="admin-top-bar">
    <div class="admin-title-area">
      <div class="badge-row">
        <span class="role-chip admin-chip">Chief Warden &amp; Admin Panel</span>
        <span class="date-chip"><?php echo date('D, d M Y'); ?></span>
      </div>
      <h2>Hostel Management Control Dashboard</h2>
      <p>Comprehensive supervision, room allocations, student directories, dues, and maintenance tickets.</p>
    </div>
    <div class="admin-actions-bar">
      <button type="button" class="btn btn-success" onclick="document.getElementById('modalAddStudent').showModal()">
        <svg class="icon" viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
        + Admit New Student
      </button>
      <a href="admin_dashboard.php?export=csv" class="btn btn-secondary" style="text-decoration:none;">
        <svg class="icon" viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
        Export CSV Data
      </a>
      <button type="button" class="btn btn-secondary" onclick="window.print()">
        <svg class="icon" viewBox="0 0 24 24"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
        Print Master Report
      </button>
    </div>
  </div>

  <!-- KPI Statistic Cards -->
  <div class="kpi-grid">
    <div class="kpi-card" onclick="switchAdminTab('a-students')">
      <div class="kpi-icon-box bg-blue">👨‍🎓</div>
      <div class="kpi-info">
        <span class="kpi-label">Total Registered Students</span>
        <h3 class="kpi-val"><?php echo $totalStudents; ?></h3>
        <span class="kpi-sub"><?php echo $boysCount; ?> Boys • <?php echo $girlsCount; ?> Girls</span>
      </div>
    </div>

    <div class="kpi-card" onclick="switchAdminTab('a-rooms')">
      <div class="kpi-icon-box bg-green">🚪</div>
      <div class="kpi-info">
        <span class="kpi-label">Hostel Rooms &amp; Beds</span>
        <h3 class="kpi-val"><?php echo $occupiedBeds; ?> / <?php echo $totalBeds; ?></h3>
        <span class="kpi-sub text-success"><strong><?php echo $vacantBeds; ?></strong> Vacant Beds Available</span>
      </div>
    </div>

    <div class="kpi-card" onclick="switchAdminTab('a-complaints')">
      <div class="kpi-icon-box bg-orange">🛠️</div>
      <div class="kpi-info">
        <span class="kpi-label">Pending Maintenance</span>
        <h3 class="kpi-val"><?php echo $pendingComplaints; ?></h3>
        <span class="kpi-sub text-warning">Requires Warden Attention</span>
      </div>
    </div>

    <div class="kpi-card" onclick="switchAdminTab('a-leave')">
      <div class="kpi-icon-box bg-purple">📝</div>
      <div class="kpi-info">
        <span class="kpi-label">Pending Leave Requests</span>
        <h3 class="kpi-val"><?php echo $pendingLeaves; ?></h3>
        <span class="kpi-sub text-purple">Awaiting Gate Approval</span>
      </div>
    </div>

    <div class="kpi-card" onclick="switchAdminTab('a-fees')">
      <div class="kpi-icon-box bg-amber">💰</div>
      <div class="kpi-info">
        <span class="kpi-label">Total Fee Collection</span>
        <h3 class="kpi-val">₹<?php echo number_format($totalFeePaid / 100000, 1); ?> Lakh</h3>
        <span class="kpi-sub text-danger">₹<?php echo number_format($totalFeeDue / 1000, 0); ?>K Outstanding</span>
      </div>
    </div>
  </div>

  <!-- Admin Sub-Navigation Tabs -->
  <div class="dashboard-nav-tabs admin-nav-tabs">
    <button type="button" class="dash-tab active" data-tab="a-students" onclick="switchAdminTab('a-students')">
      <svg class="icon" viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
      Show All Students Data (<?php echo $totalStudents; ?>)
    </button>
    <button type="button" class="dash-tab" data-tab="a-rooms" onclick="switchAdminTab('a-rooms')">
      <svg class="icon" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
      Room Allocation Map (<?php echo count($rooms); ?>)
    </button>
    <button type="button" class="dash-tab" data-tab="a-complaints" onclick="switchAdminTab('a-complaints')">
      <svg class="icon" viewBox="0 0 24 24"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
      Complaints Management (<?php echo $pendingComplaints; ?>)
    </button>
    <button type="button" class="dash-tab" data-tab="a-leave" onclick="switchAdminTab('a-leave')">
      <svg class="icon" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
      Leave Approvals (<?php echo $pendingLeaves; ?>)
    </button>
    <button type="button" class="dash-tab" data-tab="a-fees" onclick="switchAdminTab('a-fees')">
      <svg class="icon" viewBox="0 0 24 24"><rect x="2" y="4" width="20" height="16" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
      Fee Defaulters &amp; Records
    </button>
    <button type="button" class="dash-tab" data-tab="a-notices" onclick="switchAdminTab('a-notices')">
      <svg class="icon" viewBox="0 0 24 24"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
      Post Notice
    </button>
  </div>

  <!-- ================= ADMIN TAB 1: SHOW ALL STUDENTS DATA ================= -->
  <div id="tab-a-students" class="tab-pane active">
    <div class="content-card">
      
      <!-- Filter & Search Toolbar -->
      <div class="table-controls-row">
        <div class="search-input-box">
          <svg class="icon" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
          <input 
            type="text" 
            id="adminSearchInput" 
            placeholder="Search student by name, roll no, room no, phone..." 
            oninput="filterPhpStudentsTable()"
          >
          <button type="button" class="btn-clear-search hidden" id="btnClearSearch" onclick="clearPhpSearch()" title="Clear search">✕</button>
        </div>

        <div class="filters-group">
          <!-- Filter by Room Number -->
          <div class="filter-item">
            <label for="filterRoomSelect">Filter Room:</label>
            <select id="filterRoomSelect" class="form-control-sm" onchange="filterPhpStudentsTable()">
              <option value="">All Rooms</option>
              <?php foreach ($uniqueRooms as $r): ?>
                <option value="<?php echo htmlspecialchars($r); ?>">Room <?php echo htmlspecialchars($r); ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <!-- Filter by Block -->
          <div class="filter-item">
            <label for="filterBlockSelect">Block/Wing:</label>
            <select id="filterBlockSelect" class="form-control-sm" onchange="filterPhpStudentsTable()">
              <option value="">All Wings</option>
              <option value="Shivaji Boys Wing">Shivaji Boys Wing</option>
              <option value="Jijau Girls Wing">Jijau Girls Wing</option>
              <option value="Sahyadri PG Wing">Sahyadri PG Wing</option>
            </select>
          </div>

          <!-- Filter by Fee Status -->
          <div class="filter-item">
            <label for="filterFeeSelect">Fee Status:</label>
            <select id="filterFeeSelect" class="form-control-sm" onchange="filterPhpStudentsTable()">
              <option value="">All Statuses</option>
              <option value="Paid">Fully Paid</option>
              <option value="Pending">Pending Due</option>
            </select>
          </div>

          <button type="button" class="btn btn-outline btn-sm" onclick="resetPhpFilters()">Reset Filters</button>
        </div>
      </div>

      <!-- Results meta counter -->
      <div class="results-meta-bar">
        <span>Showing <strong id="showingCount"><?php echo $totalStudents; ?></strong> resident records</span>
        <span class="quick-tip">Tip: Click on any student row or "View" button to see complete dossier and room history.</span>
      </div>

      <!-- The Core "Show All Data" Master Table -->
      <div class="table-responsive master-table-wrapper">
        <table class="data-table master-table" id="masterStudentsTable">
          <thead>
            <tr>
              <th>Photo</th>
              <th>Roll No</th>
              <th>Full Name</th>
              <th class="highlighted-col">Room No</th>
              <th>Bed</th>
              <th>Hostel Wing</th>
              <th>Course &amp; Year</th>
              <th>Student Contact</th>
              <th>Parent Contact</th>
              <th>Fee Balance</th>
              <th>Fee Status</th>
              <th class="text-right">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($students as $stu): 
              $balance = max(0, $stu['fee_total'] - $stu['fee_paid']);
              $isPaid = ($stu['fee_status'] === 'Paid' || $balance <= 0);
              $initials = strtoupper(substr($stu['name'], 0, 2));
            ?>
              <tr class="student-table-row" 
                  data-name="<?php echo strtolower($stu['name']); ?>"
                  data-roll="<?php echo strtolower($stu['roll_no']); ?>"
                  data-room="<?php echo htmlspecialchars($stu['room_number']); ?>"
                  data-block="<?php echo htmlspecialchars($stu['block']); ?>"
                  data-fee="<?php echo $isPaid ? 'Paid' : 'Pending'; ?>"
                  data-phone="<?php echo htmlspecialchars($stu['phone']); ?>"
                  data-course="<?php echo strtolower($stu['course']); ?>">
                <td><div class="stu-avatar-td"><?php echo $initials; ?></div></td>
                <td><strong><?php echo htmlspecialchars($stu['roll_no']); ?></strong></td>
                <td class="stu-name-cell">
                  <strong><?php echo htmlspecialchars($stu['name']); ?></strong>
                  <small><?php echo htmlspecialchars($stu['gender']); ?> • Joined <?php echo htmlspecialchars($stu['join_date']); ?></small>
                </td>
                <td class="highlighted-col">
                  <span class="room-badge-table" title="Assigned Hostel Room">
                    🚪 <?php echo htmlspecialchars($stu['room_number']); ?>
                  </span>
                </td>
                <td><span class="badge badge-secondary"><?php echo htmlspecialchars($stu['bed']); ?></span></td>
                <td><small><?php echo htmlspecialchars($stu['block']); ?></small></td>
                <td><?php echo htmlspecialchars($stu['course']); ?></td>
                <td><a href="tel:<?php echo htmlspecialchars($stu['phone']); ?>" style="color:var(--text-main); text-decoration:none;"><?php echo htmlspecialchars($stu['phone']); ?></a></td>
                <td><a href="tel:<?php echo htmlspecialchars($stu['parent_phone']); ?>" style="color:var(--text-muted); text-decoration:none;"><?php echo htmlspecialchars($stu['parent_phone']); ?></a></td>
                <td class="<?php echo $balance > 0 ? 'text-danger font-bold' : 'text-success'; ?>">
                  ₹<?php echo number_format($balance); ?>
                </td>
                <td>
                  <span class="badge <?php echo $isPaid ? 'badge-success' : 'badge-danger'; ?>">
                    <?php echo $isPaid ? 'Paid' : 'Pending'; ?>
                  </span>
                </td>
                <td class="text-right">
                  <div class="table-actions">
                    <button type="button" class="btn-icon-action" onclick="viewStudentDossier(<?php echo htmlspecialchars(json_encode($stu)); ?>)" title="View Full Dossier">
                      👁️ View
                    </button>
                    <button type="button" class="btn-icon-action" onclick="openEditStudentModal(<?php echo htmlspecialchars(json_encode($stu)); ?>)" title="Edit Student">
                      ✏️ Edit
                    </button>
                    <form method="POST" action="admin_dashboard.php" style="display:inline;" onsubmit="return confirm('Discharge resident <?php echo addslashes($stu['name']); ?> from Room <?php echo $stu['room_number']; ?>?');">
                      <input type="hidden" name="action" value="delete_student">
                      <input type="hidden" name="student_id" value="<?php echo $stu['id']; ?>">
                      <button type="submit" class="btn-icon-action btn-delete" title="Discharge Student">🗑️</button>
                    </form>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

    </div>
  </div>

  <!-- ================= ADMIN TAB 2: ROOM ALLOCATION MAP ================= -->
  <div id="tab-a-rooms" class="tab-pane">
    <div class="content-card">
      <div class="card-title-row">
        <div>
          <h3>🗺️ Hostel Room Matrix &amp; Bed Occupancy Map</h3>
          <p class="sub-text">Visual occupancy overview. Click any room card to see residents or filter the student directory.</p>
        </div>
        <div class="room-legend">
          <span class="legend-item"><span class="legend-color bg-status-full"></span> Full (0 Beds Vacant)</span>
          <span class="legend-item"><span class="legend-color bg-status-partial"></span> Partial (Vacant Available)</span>
          <span class="legend-item"><span class="legend-color bg-status-empty"></span> Completely Empty</span>
        </div>
      </div>

      <!-- Rooms Grid -->
      <div class="rooms-grid">
        <?php foreach ($rooms as $r): 
          $occupants = array_filter($students, fn($s) => $s['room_number'] === $r['room_number']);
          $occCount = count($occupants);
          $isFull = ($occCount >= $r['capacity']);
          $isEmpty = ($occCount === 0);

          $cardClass = $isFull ? 'full' : ($isEmpty ? 'empty' : 'partial');
          $pillClass = $isFull ? 'pill-full' : ($isEmpty ? 'pill-empty' : 'pill-partial');
          $pillText = $isFull ? "Full ($occCount/{$r['capacity']})" : ($isEmpty ? "Vacant (0/{$r['capacity']})" : "$occCount / {$r['capacity']} Beds Occupied");
        ?>
          <div class="room-box-card <?php echo $cardClass; ?>" onclick="filterTableByRoom('<?php echo $r['room_number']; ?>')" style="cursor:pointer;" title="Click to view all students in Room <?php echo $r['room_number']; ?>">
            <div class="room-box-header">
              <span class="room-title">🚪 Room <?php echo htmlspecialchars($r['room_number']); ?></span>
              <span class="room-occupancy-pill <?php echo $pillClass; ?>"><?php echo $pillText; ?></span>
            </div>
            <div style="font-size:0.78rem; color:var(--text-muted); margin-bottom:0.5rem;">
              <?php echo htmlspecialchars($r['block']); ?> • <?php echo htmlspecialchars($r['type']); ?>
            </div>

            <div class="room-residents-chips">
              <?php foreach ($occupants as $o): ?>
                <div class="resident-chip">
                  <span><strong><?php echo htmlspecialchars($o['bed']); ?>:</strong> <?php echo htmlspecialchars($o['name']); ?></span>
                  <span style="font-size:0.72rem; color:var(--text-muted);"><?php echo htmlspecialchars($o['roll_no']); ?></span>
                </div>
              <?php endforeach; ?>

              <?php for ($i = 0; $i < max(0, $r['capacity'] - $occCount); $i++): ?>
                <div class="vacant-slot-chip">
                  <span>Bed <?php echo chr(65 + $occCount + $i); ?> (Vacant)</span>
                  <span>+ Allocate</span>
                </div>
              <?php endfor; ?>
            </div>

            <div style="font-size:0.72rem; color:var(--primary); font-weight:700; text-align:right;">
              Click to Show All Data &rarr;
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <!-- ================= ADMIN TAB 3: COMPLAINTS MANAGEMENT ================= -->
  <div id="tab-a-complaints" class="tab-pane">
    <div class="content-card">
      <div class="card-title-row">
        <h3>🛠️ All Resident Complaints &amp; Maintenance Tickets</h3>
      </div>

      <div class="table-responsive">
        <table class="data-table">
          <thead>
            <tr>
              <th>Ticket ID</th>
              <th>Room No</th>
              <th>Student Name</th>
              <th>Category</th>
              <th>Subject / Details</th>
              <th>Priority</th>
              <th>Date Filed</th>
              <th>Current Status</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($complaints as $c): 
              $badgeClass = 'badge-warning';
              if ($c['status'] === 'Resolved') $badgeClass = 'badge-success';
              if ($c['status'] === 'In Progress') $badgeClass = 'badge-info';
            ?>
              <tr>
                <td><strong>#<?php echo htmlspecialchars($c['ticket_id']); ?></strong></td>
                <td><span class="room-badge-table">🚪 <?php echo htmlspecialchars($c['room_number']); ?></span></td>
                <td><strong><?php echo htmlspecialchars($c['student_name']); ?></strong></td>
                <td><?php echo htmlspecialchars($c['category']); ?></td>
                <td>
                  <strong><?php echo htmlspecialchars($c['title']); ?></strong>
                  <div style="font-size:0.78rem; color:var(--text-muted);"><?php echo htmlspecialchars($c['description']); ?></div>
                </td>
                <td><span class="badge <?php echo $c['priority'] === 'Emergency' ? 'badge-danger' : 'badge-secondary'; ?>"><?php echo htmlspecialchars($c['priority']); ?></span></td>
                <td><small><?php echo htmlspecialchars(substr($c['created_at'], 0, 16)); ?></small></td>
                <td><span class="badge <?php echo $badgeClass; ?>"><?php echo htmlspecialchars($c['status']); ?></span></td>
                <td>
                  <form method="POST" action="admin_dashboard.php">
                    <input type="hidden" name="action" value="update_complaint">
                    <input type="hidden" name="ticket_id" value="<?php echo $c['id']; ?>">
                    <select name="status" class="form-control-sm" onchange="this.form.submit()">
                      <option value="Pending" <?php echo $c['status'] === 'Pending' ? 'selected' : ''; ?>>Pending</option>
                      <option value="In Progress" <?php echo $c['status'] === 'In Progress' ? 'selected' : ''; ?>>In Progress</option>
                      <option value="Resolved" <?php echo $c['status'] === 'Resolved' ? 'selected' : ''; ?>>Resolved</option>
                    </select>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- ================= ADMIN TAB 4: LEAVE APPROVALS ================= -->
  <div id="tab-a-leave" class="tab-pane">
    <div class="content-card">
      <div class="card-title-row">
        <h3>📝 Night-Out &amp; Vacation Leave Approvals</h3>
        <span class="badge badge-info">Warden Gate Pass Portal</span>
      </div>
      
      <div class="table-responsive">
        <table class="data-table">
          <thead>
            <tr>
              <th>Pass ID</th>
              <th>Room No</th>
              <th>Student Name</th>
              <th>Leave Type</th>
              <th>From Date</th>
              <th>To Date</th>
              <th>Destination &amp; Reason</th>
              <th>Guardian Mobile</th>
              <th>Status</th>
              <th>Warden Decision</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($leaves as $l): 
              $badgeClass = 'badge-warning';
              if ($l['status'] === 'Approved') $badgeClass = 'badge-success';
              if ($l['status'] === 'Rejected') $badgeClass = 'badge-danger';
            ?>
              <tr>
                <td><strong><?php echo htmlspecialchars($l['pass_id']); ?></strong></td>
                <td><span class="room-badge-table">🚪 <?php echo htmlspecialchars($l['room_number']); ?></span></td>
                <td><strong><?php echo htmlspecialchars($l['student_name']); ?></strong></td>
                <td><span class="badge badge-primary"><?php echo htmlspecialchars($l['leave_type']); ?></span></td>
                <td><small><?php echo htmlspecialchars($l['from_date']); ?></small></td>
                <td><small><?php echo htmlspecialchars($l['to_date']); ?></small></td>
                <td>
                  <strong><?php echo htmlspecialchars($l['destination']); ?></strong>
                  <div style="font-size:0.78rem; color:var(--text-muted);"><?php echo htmlspecialchars($l['reason']); ?></div>
                </td>
                <td><a href="tel:<?php echo htmlspecialchars($l['parent_phone']); ?>"><?php echo htmlspecialchars($l['parent_phone']); ?></a></td>
                <td><span class="badge <?php echo $badgeClass; ?>"><?php echo htmlspecialchars($l['status']); ?></span></td>
                <td>
                  <?php if ($l['status'] === 'Pending'): ?>
                    <form method="POST" action="admin_dashboard.php" style="display:inline;">
                      <input type="hidden" name="action" value="decide_leave">
                      <input type="hidden" name="leave_id" value="<?php echo $l['id']; ?>">
                      <input type="hidden" name="decision" value="Approved">
                      <button type="submit" class="btn btn-success btn-sm">Approve</button>
                    </form>
                    <form method="POST" action="admin_dashboard.php" style="display:inline;">
                      <input type="hidden" name="action" value="decide_leave">
                      <input type="hidden" name="leave_id" value="<?php echo $l['id']; ?>">
                      <input type="hidden" name="decision" value="Rejected">
                      <button type="submit" class="btn btn-outline btn-sm text-danger">Reject</button>
                    </form>
                  <?php else: ?>
                    <small class="text-muted">Decided (<?php echo htmlspecialchars($l['status']); ?>)</small>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- ================= ADMIN TAB 5: FEE DEFAULTERS ================= -->
  <div id="tab-a-fees" class="tab-pane">
    <div class="content-card">
      <div class="card-title-row">
        <h3>💰 Fee Dues &amp; Defaulter Students List</h3>
        <button type="button" class="btn btn-secondary btn-sm" onclick="window.print()">
          Print Defaulters Notice
        </button>
      </div>
      <p class="sub-text">Showing students with outstanding hostel and mess balances.</p>

      <div class="table-responsive">
        <table class="data-table">
          <thead>
            <tr>
              <th>Roll No</th>
              <th>Student Name</th>
              <th>Room No</th>
              <th>Wing</th>
              <th>Total Fee</th>
              <th>Paid</th>
              <th>Pending Due</th>
              <th>Parent Contact</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <?php 
            $defaulters = array_filter($students, fn($s) => ($s['fee_total'] - $s['fee_paid']) > 0);
            if (empty($defaulters)): ?>
              <tr><td colspan="9" style="text-align:center; padding:1.5rem; color:var(--success); font-weight:700;">All students have cleared their hostel fees! Zero defaulters.</td></tr>
            <?php else: ?>
              <?php foreach ($defaulters as $d): 
                $due = $d['fee_total'] - $d['fee_paid'];
              ?>
                <tr>
                  <td><strong><?php echo htmlspecialchars($d['roll_no']); ?></strong></td>
                  <td><strong><?php echo htmlspecialchars($d['name']); ?></strong></td>
                  <td><span class="room-badge-table">🚪 <?php echo htmlspecialchars($d['room_number']); ?></span></td>
                  <td><?php echo htmlspecialchars($d['block']); ?></td>
                  <td>₹<?php echo number_format($d['fee_total']); ?></td>
                  <td class="text-success">₹<?php echo number_format($d['fee_paid']); ?></td>
                  <td class="text-danger font-bold">₹<?php echo number_format($due); ?></td>
                  <td><a href="tel:<?php echo htmlspecialchars($d['parent_phone']); ?>"><?php echo htmlspecialchars($d['parent_phone']); ?></a></td>
                  <td>
                    <form method="POST" action="admin_dashboard.php">
                      <input type="hidden" name="action" value="mark_fee_paid">
                      <input type="hidden" name="student_id" value="<?php echo $d['id']; ?>">
                      <button type="submit" class="btn btn-primary btn-sm">Mark Full Paid</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- ================= ADMIN TAB 6: NOTICE BROADCAST ================= -->
  <div id="tab-a-notices" class="tab-pane">
    <div class="grid-2col">
      <div class="content-card">
        <h3>📢 Publish New Notice to All Hostels</h3>
        <p class="sub-text">Notice will immediately appear on the home ticker and student dashboards.</p>

        <form method="POST" action="admin_dashboard.php">
          <input type="hidden" name="action" value="post_notice">
          <div class="form-group">
            <label for="noticeTitle">Notice Title / Subject</label>
            <input type="text" id="noticeTitle" name="title" class="form-control" placeholder="e.g. Mandatory Hostel Inspection this Saturday" required>
          </div>

          <div class="grid-2col-nested">
            <div class="form-group">
              <label for="noticeCategory">Category</label>
              <select id="noticeCategory" name="category" class="form-control" required>
                <option value="General">General Announcement</option>
                <option value="Mess">Mess &amp; Food Timing</option>
                <option value="Discipline">Discipline &amp; Gate Rules</option>
                <option value="Holiday">Vacation / Holiday Notice</option>
                <option value="Maintenance">Maintenance &amp; Power Shutdown</option>
              </select>
            </div>
            <div class="form-group">
              <label for="noticePriority">Urgency Priority</label>
              <select id="noticePriority" name="priority" class="form-control" required>
                <option value="Normal">Normal</option>
                <option value="Important">Important</option>
                <option value="High Alert">High Alert / Mandatory</option>
              </select>
            </div>
          </div>

          <div class="form-group">
            <label for="noticeBody">Notice Content / Instructions</label>
            <textarea id="noticeBody" name="body" class="form-control" rows="4" placeholder="Write instructions for residents..." required></textarea>
          </div>

          <button type="submit" class="btn btn-primary">
            <span>Publish Notice Immediately</span>
          </button>
        </form>
      </div>

      <!-- Active Notices List -->
      <div class="content-card">
        <div class="card-title-row">
          <h3>📜 Active Notices</h3>
          <span class="badge badge-primary"><?php echo count($notices); ?> Active</span>
        </div>
        <div class="active-notices-list">
          <?php foreach ($notices as $n): ?>
            <div class="notice-admin-item">
              <div class="badge-row">
                <span class="badge badge-primary"><?php echo htmlspecialchars($n['category']); ?></span>
                <span class="badge <?php echo $n['priority'] === 'High Alert' ? 'badge-danger' : 'badge-secondary'; ?>"><?php echo htmlspecialchars($n['priority']); ?></span>
                <small style="color:var(--text-muted); margin-left:auto;"><?php echo htmlspecialchars(substr($n['created_at'], 0, 10)); ?></small>
              </div>
              <h4><?php echo htmlspecialchars($n['title']); ?></h4>
              <p><?php echo htmlspecialchars($n['body']); ?></p>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>

</div>

<!-- ================= MODALS & DIALOGS ================= -->

<!-- 1. ADD NEW STUDENT MODAL -->
<dialog id="modalAddStudent" class="app-modal">
  <div class="modal-card">
    <div class="modal-header">
      <div class="modal-title-box">
        <img src="assets/logo.png" alt="Logo" width="40" height="40">
        <div>
          <h3>Admit &amp; Register New Student</h3>
          <p>Allocate a room and create hostel record</p>
        </div>
      </div>
      <button type="button" class="modal-close-btn" onclick="document.getElementById('modalAddStudent').close()">✕</button>
    </div>

    <form method="POST" action="admin_dashboard.php">
      <input type="hidden" name="action" value="add_student">
      <div class="modal-body">
        <div class="grid-2col-nested">
          <div class="form-group">
            <label>Full Name *</label>
            <input type="text" name="name" class="form-control" placeholder="e.g. Pratik Ashok Shinde" required>
          </div>
          <div class="form-group">
            <label>Roll / Registration No *</label>
            <input type="text" name="roll_no" class="form-control" placeholder="e.g. STU-205" required>
          </div>
        </div>

        <div class="grid-3col-nested">
          <div class="form-group">
            <label>Hostel Room No *</label>
            <input type="text" name="room_number" class="form-control" placeholder="e.g. 103, 202" required>
          </div>
          <div class="form-group">
            <label>Bed Allocation *</label>
            <select name="bed" class="form-control" required>
              <option value="Bed A">Bed A</option>
              <option value="Bed B">Bed B</option>
              <option value="Bed C">Bed C</option>
            </select>
          </div>
          <div class="form-group">
            <label>Wing / Block *</label>
            <select name="block" class="form-control" required>
              <option value="Shivaji Boys Wing">Shivaji Boys Wing</option>
              <option value="Jijau Girls Wing">Jijau Girls Wing</option>
              <option value="Sahyadri PG Wing">Sahyadri PG Wing</option>
            </select>
          </div>
        </div>

        <div class="grid-2col-nested">
          <div class="form-group">
            <label>Course &amp; Specialization *</label>
            <input type="text" name="course" class="form-control" placeholder="e.g. B.Tech Mechanical (2nd Year)" required>
          </div>
          <div class="form-group">
            <label>Gender *</label>
            <select name="gender" class="form-control" required>
              <option value="Male">Male</option>
              <option value="Female">Female</option>
              <option value="Other">Other</option>
            </select>
          </div>
        </div>

        <div class="grid-2col-nested">
          <div class="form-group">
            <label>Student Mobile No *</label>
            <input type="tel" name="phone" class="form-control" placeholder="e.g. 98221 23456" required>
          </div>
          <div class="form-group">
            <label>Parent / Guardian Contact *</label>
            <input type="tel" name="parent_phone" class="form-control" placeholder="e.g. 94220 98765" required>
          </div>
        </div>

        <div class="grid-2col-nested">
          <div class="form-group">
            <label>Initial Fee Paid (₹) *</label>
            <input type="number" name="fee_paid" class="form-control" value="30000" required>
          </div>
          <div class="form-group">
            <label>Total Annual Fee (₹) *</label>
            <input type="number" name="fee_total" class="form-control" value="45000" required>
          </div>
        </div>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn btn-outline" onclick="document.getElementById('modalAddStudent').close()">Cancel</button>
        <button type="submit" class="btn btn-primary">Admit Student &amp; Assign Room</button>
      </div>
    </form>
  </div>
</dialog>

<!-- 2. EDIT STUDENT MODAL -->
<dialog id="modalEditStudent" class="app-modal">
  <div class="modal-card">
    <div class="modal-header">
      <div class="modal-title-box">
        <img src="assets/logo.png" alt="Logo" width="40" height="40">
        <div>
          <h3>Edit Student Record</h3>
          <p>Update room, contacts, or fee data</p>
        </div>
      </div>
      <button type="button" class="modal-close-btn" onclick="document.getElementById('modalEditStudent').close()">✕</button>
    </div>

    <form method="POST" action="admin_dashboard.php">
      <input type="hidden" name="action" value="edit_student">
      <input type="hidden" id="editStuId" name="student_id">
      <div class="modal-body">
        <div class="grid-2col-nested">
          <div class="form-group">
            <label>Full Name *</label>
            <input type="text" id="editStuName" name="name" class="form-control" required>
          </div>
          <div class="form-group">
            <label>Roll / Reg No</label>
            <input type="text" id="editStuRoll" class="form-control" readonly style="background:#f1f5f9;">
          </div>
        </div>

        <div class="grid-3col-nested">
          <div class="form-group">
            <label>Room No *</label>
            <input type="text" id="editStuRoom" name="room_number" class="form-control" required>
          </div>
          <div class="form-group">
            <label>Bed Allocation *</label>
            <select id="editStuBed" name="bed" class="form-control" required>
              <option value="Bed A">Bed A</option>
              <option value="Bed B">Bed B</option>
              <option value="Bed C">Bed C</option>
            </select>
          </div>
          <div class="form-group">
            <label>Wing / Block *</label>
            <select id="editStuBlock" name="block" class="form-control" required>
              <option value="Shivaji Boys Wing">Shivaji Boys Wing</option>
              <option value="Jijau Girls Wing">Jijau Girls Wing</option>
              <option value="Sahyadri PG Wing">Sahyadri PG Wing</option>
            </select>
          </div>
        </div>

        <div class="grid-2col-nested">
          <div class="form-group">
            <label>Course *</label>
            <input type="text" id="editStuCourse" name="course" class="form-control" required>
          </div>
          <div class="form-group">
            <label>Fee Status *</label>
            <select id="editStuFeeStatus" name="fee_status" class="form-control" required>
              <option value="Paid">Fully Paid</option>
              <option value="Pending">Pending Dues</option>
            </select>
          </div>
        </div>

        <div class="grid-2col-nested">
          <div class="form-group">
            <label>Student Phone *</label>
            <input type="tel" id="editStuPhone" name="phone" class="form-control" required>
          </div>
          <div class="form-group">
            <label>Parent Phone *</label>
            <input type="tel" id="editStuParentPhone" name="parent_phone" class="form-control" required>
          </div>
        </div>

        <div class="grid-2col-nested">
          <div class="form-group">
            <label>Amount Paid (₹) *</label>
            <input type="number" id="editStuFeePaid" name="fee_paid" class="form-control" required>
          </div>
          <div class="form-group">
            <label>Total Fee (₹) *</label>
            <input type="number" id="editStuFeeTotal" name="fee_total" class="form-control" required>
          </div>
        </div>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn btn-outline" onclick="document.getElementById('modalEditStudent').close()">Cancel</button>
        <button type="submit" class="btn btn-primary">Save Changes</button>
      </div>
    </form>
  </div>
</dialog>

<!-- 3. VIEW STUDENT FULL DOSSIER MODAL -->
<dialog id="modalViewStudent" class="app-modal">
  <div class="modal-card modal-lg">
    <div class="modal-header">
      <div class="modal-title-box">
        <img src="assets/logo.png" alt="Logo" width="40" height="40">
        <div>
          <h3>Resident Student Dossier</h3>
          <p>Complete Profile &amp; Residency Details</p>
        </div>
      </div>
      <button type="button" class="modal-close-btn" onclick="document.getElementById('modalViewStudent').close()">✕</button>
    </div>

    <div class="modal-body" id="viewStudentDossierBody">
      <!-- Injected by JavaScript -->
    </div>

    <div class="modal-footer">
      <button type="button" class="btn btn-outline" onclick="document.getElementById('modalViewStudent').close()">Close</button>
      <button type="button" class="btn btn-primary" onclick="window.print()">Print Dossier</button>
    </div>
  </div>
</dialog>

<script>
  function switchAdminTab(tabName) {
    document.querySelectorAll('#view-admin-dashboard .dash-tab, .dash-tab').forEach(t => t.classList.remove('active'));
    document.querySelectorAll('#view-admin-dashboard .tab-pane, .tab-pane').forEach(p => p.classList.remove('active'));
    const btn = document.querySelector(`.dash-tab[data-tab="${tabName}"]`);
    const pane = document.getElementById('tab-' + tabName);
    if (btn) btn.classList.add('active');
    if (pane) pane.classList.add('active');
  }

  // Handle URL hash tab
  if (window.location.hash) {
    const tabName = window.location.hash.replace('#tab-', '');
    switchAdminTab(tabName);
  }

  // Real-time table filter
  function filterPhpStudentsTable() {
    const query = document.getElementById('adminSearchInput').value.trim().toLowerCase();
    const roomFilter = document.getElementById('filterRoomSelect').value;
    const blockFilter = document.getElementById('filterBlockSelect').value;
    const feeFilter = document.getElementById('filterFeeSelect').value;

    const btnClear = document.getElementById('btnClearSearch');
    if (query.length > 0) btnClear.classList.remove('hidden');
    else btnClear.classList.add('hidden');

    const rows = document.querySelectorAll('.student-table-row');
    let visibleCount = 0;

    rows.forEach(row => {
      const name = row.getAttribute('data-name');
      const roll = row.getAttribute('data-roll');
      const room = row.getAttribute('data-room');
      const block = row.getAttribute('data-block');
      const fee = row.getAttribute('data-fee');
      const phone = row.getAttribute('data-phone');
      const course = row.getAttribute('data-course');

      let matches = true;

      if (query) {
        if (!name.includes(query) && !roll.includes(query) && !room.includes(query) && !phone.includes(query) && !course.includes(query)) {
          matches = false;
        }
      }

      if (roomFilter && room !== roomFilter) matches = false;
      if (blockFilter && block !== blockFilter) matches = false;
      if (feeFilter && fee !== feeFilter) matches = false;

      if (matches) {
        row.style.display = '';
        visibleCount++;
      } else {
        row.style.display = 'none';
      }
    });

    document.getElementById('showingCount').textContent = visibleCount;
  }

  function clearPhpSearch() {
    document.getElementById('adminSearchInput').value = '';
    filterPhpStudentsTable();
  }

  function resetPhpFilters() {
    document.getElementById('filterRoomSelect').value = '';
    document.getElementById('filterBlockSelect').value = '';
    document.getElementById('filterFeeSelect').value = '';
    document.getElementById('adminSearchInput').value = '';
    filterPhpStudentsTable();
  }

  function filterTableByRoom(roomNo) {
    switchAdminTab('a-students');
    document.getElementById('filterRoomSelect').value = roomNo;
    filterPhpStudentsTable();
    showToast(`Filtered to show Room ${roomNo} residents`, 'info');
  }

  function openEditStudentModal(stu) {
    document.getElementById('editStuId').value = stu.id;
    document.getElementById('editStuName').value = stu.name;
    document.getElementById('editStuRoll').value = stu.roll_no;
    document.getElementById('editStuRoom').value = stu.room_number;
    document.getElementById('editStuBed').value = stu.bed;
    document.getElementById('editStuBlock').value = stu.block;
    document.getElementById('editStuCourse').value = stu.course;
    document.getElementById('editStuPhone').value = stu.phone;
    document.getElementById('editStuParentPhone').value = stu.parent_phone;
    document.getElementById('editStuFeePaid').value = stu.fee_paid;
    document.getElementById('editStuFeeTotal').value = stu.fee_total;
    document.getElementById('editStuFeeStatus').value = stu.fee_status;

    document.getElementById('modalEditStudent').showModal();
  }

  function viewStudentDossier(stu) {
    const initials = stu.name.split(' ').map(n => n[0]).join('').slice(0, 2).toUpperCase();
    const balance = Math.max(0, stu.fee_total - stu.fee_paid);

    const body = document.getElementById('viewStudentDossierBody');
    body.innerHTML = `
      <div class="dossier-hero">
        <div class="dossier-avatar">${initials}</div>
        <div>
          <h3 style="font-size:1.35rem; font-weight:800; color:var(--text-main);">${stu.name}</h3>
          <p style="font-size:0.85rem; color:var(--text-muted);">
            Roll No: <strong>${stu.roll_no}</strong> • Course: <strong>${stu.course}</strong>
          </p>
          <div class="badge-row mt-2">
            <span class="room-badge-table" style="font-size:0.95rem;">🚪 Assigned Room: <strong>${stu.room_number}</strong> (${stu.bed})</span>
            <span class="badge ${balance <= 0 ? 'badge-success' : 'badge-danger'}">
              Fee: ${balance <= 0 ? 'Fully Paid' : 'Due ₹' + balance.toLocaleString('en-IN')}
            </span>
          </div>
        </div>
      </div>

      <div class="dossier-grid">
        <div class="dossier-section">
          <h4>📋 Residency &amp; Room Details</h4>
          <div class="detail-list">
            <div class="detail-row"><span class="d-label">Room Number:</span><span class="d-val strong-val">Room ${stu.room_number}</span></div>
            <div class="detail-row"><span class="d-label">Bed Allocation:</span><span class="d-val">${stu.bed}</span></div>
            <div class="detail-row"><span class="d-label">Hostel Wing:</span><span class="d-val">${stu.block}</span></div>
            <div class="detail-row"><span class="d-label">Floor:</span><span class="d-val">${stu.floor}</span></div>
            <div class="detail-row"><span class="d-label">Admission Date:</span><span class="d-val">${stu.join_date}</span></div>
            <div class="detail-row"><span class="d-label">Resident Status:</span><span class="d-val text-success">Active Enrolled</span></div>
          </div>
        </div>

        <div class="dossier-section">
          <h4>📞 Personal &amp; Guardian Contacts</h4>
          <div class="detail-list">
            <div class="detail-row"><span class="d-label">Student Mobile:</span><span class="d-val">${stu.phone}</span></div>
            <div class="detail-row"><span class="d-label">Parent / Guardian:</span><span class="d-val">${stu.guardian_name || 'Guardian'}</span></div>
            <div class="detail-row"><span class="d-label">Parent Mobile:</span><span class="d-val">${stu.parent_phone}</span></div>
            <div class="detail-row"><span class="d-label">Native Address:</span><span class="d-val">${stu.address || 'Ahmednagar'}</span></div>
            <div class="detail-row"><span class="d-label">Blood Group:</span><span class="d-val">${stu.blood_group || 'O+'}</span></div>
          </div>
        </div>
      </div>

      <div class="dossier-section mt-4">
        <h4>💳 Financial &amp; Fee Status</h4>
        <div class="fee-summary-box">
          <div class="fee-stat"><span class="fee-lbl">Total Annual Fee</span><span class="fee-amt">₹${parseInt(stu.fee_total).toLocaleString('en-IN')}</span></div>
          <div class="fee-stat"><span class="fee-lbl">Amount Paid</span><span class="fee-amt text-success">₹${parseInt(stu.fee_paid).toLocaleString('en-IN')}</span></div>
          <div class="fee-stat"><span class="fee-lbl">Outstanding</span><span class="fee-amt text-danger">₹${balance.toLocaleString('en-IN')}</span></div>
        </div>
      </div>
    `;

    document.getElementById('modalViewStudent').showModal();
  }
</script>

<?php require_once __DIR__ . '/footer.php'; ?>
