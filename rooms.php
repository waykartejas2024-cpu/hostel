<?php
/**
 * AJMVPS CENTRAL HOSTEL MANAGEMENT SYSTEM
 * Room Management & Roommate Information (rooms.php)
 */
require_once __DIR__ . '/database.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check authentication
$isAdmin = isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
$isStudent = isset($_SESSION['student_logged_in']) && $_SESSION['student_logged_in'] === true;

if (!$isAdmin && !$isStudent) {
    header("Location: index.php");
    exit;
}

$pdo = getDB();
$flashMessage = '';

// Handle Admin Room Actions: Add Room, Update Room, Allocate Bed
if ($isAdmin && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_room') {
        $roomNo = trim($_POST['room_number'] ?? '');
        $block = trim($_POST['block_name'] ?? 'Shivaji Boys Wing');
        $floor = trim($_POST['floor'] ?? '1st Floor');
        $capacity = intval($_POST['capacity'] ?? 2);
        $type = trim($_POST['room_type'] ?? 'Double Sharing AC');
        $rent = intval($_POST['monthly_rent'] ?? 4000);

        try {
            $stmt = $pdo->prepare("INSERT INTO `rooms` (`room_number`, `block_name`, `floor`, `capacity`, `room_type`, `monthly_rent`, `status`) VALUES (?, ?, ?, ?, ?, ?, 'Available')");
            $stmt->execute([$roomNo, $block, $floor, $capacity, $type, $rent]);
            $flashMessage = "Room $roomNo added successfully!";
        } catch (PDOException $e) {
            $flashMessage = "Error: " . $e->getMessage();
        }
    }

    if ($action === 'allocate_room') {
        $stuId = intval($_POST['student_id'] ?? 0);
        $roomNo = trim($_POST['room_number'] ?? '');
        $bedNo = trim($_POST['bed_number'] ?? 'Bed A');

        $rId = $pdo->query("SELECT id FROM `rooms` WHERE room_number = '$roomNo'")->fetchColumn();
        if ($stuId && $rId) {
            // Update student room
            $pdo->prepare("UPDATE `students` SET room_number = ?, bed_number = ? WHERE id = ?")->execute([$roomNo, $bedNo, $stuId]);
            // Insert allocation record
            $pdo->prepare("INSERT INTO `room_allocations` (`student_id`, `room_id`, `room_number`, `bed_number`, `allocation_date`) VALUES (?, ?, ?, ?, CURDATE())")->execute([$stuId, $rId, $roomNo, $bedNo]);
            // Recalculate occupied beds
            $occ = $pdo->query("SELECT COUNT(*) FROM `students` WHERE room_number = '$roomNo'")->fetchColumn();
            $pdo->query("UPDATE `rooms` SET occupied_beds = $occ WHERE id = $rId");

            $flashMessage = "Student allocated to Room $roomNo ($bedNo) successfully!";
        }
    }
}

// Student View Details
$myRoom = null;
$myRoommates = [];
if ($isStudent) {
    $studentId = $_SESSION['student_id'];
    $stu = $pdo->query("SELECT * FROM `students` WHERE id = $studentId")->fetch();
    if ($stu) {
        $rNo = $stu['room_number'];
        $myRoom = $pdo->query("SELECT * FROM `rooms` WHERE room_number = '$rNo'")->fetch();
        $myRoommates = $pdo->query("SELECT * FROM `students` WHERE room_number = '$rNo' ORDER BY bed_number ASC")->fetchAll();
    }
}

// Fetch all rooms & unallocated students for Admin
$allRooms = $pdo->query("SELECT r.*, (r.capacity - r.occupied_beds) AS vacant_beds FROM `rooms` r ORDER BY r.room_number ASC")->fetchAll();
$allStudents = $pdo->query("SELECT id, student_id, name, room_number, bed_number FROM `students` ORDER BY name ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Room Management | HOSTEL SYSTEM</title>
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
          <h1 class="portal-main-title fs-5 mb-0">HOSTEL SYSTEM • ROOM MANAGEMENT</h1>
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

    <!-- STUDENT VIEW: MY ROOM & ROOMMATES -->
    <?php if ($isStudent && $myRoom): ?>
      <div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4">
        <div class="row align-items-center">
          <div class="col-md-8">
            <span class="badge bg-gold text-dark px-3 py-1 rounded-pill mb-2 fw-bold text-uppercase">My Registered Room</span>
            <h3 class="fw-bold text-navy mb-1">Room <?php echo htmlspecialchars($myRoom['room_number']); ?> Details</h3>
            <p class="text-muted small mb-0"><?php echo htmlspecialchars($myRoom['block_name']); ?> • <?php echo htmlspecialchars($myRoom['floor']); ?> • <?php echo htmlspecialchars($myRoom['room_type']); ?></p>
          </div>
          <div class="col-md-4 text-md-end mt-3 mt-md-0">
            <span class="badge bg-navy px-3 py-2 fs-6 rounded-pill">Capacity: <?php echo htmlspecialchars($myRoom['capacity']); ?> Beds</span>
          </div>
        </div>
      </div>

      <div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4">
        <h5 class="fw-bold text-navy mb-3"><i class="bi bi-people-fill text-primary me-2"></i>My Roommates (Allocated in Room <?php echo htmlspecialchars($myRoom['room_number']); ?>)</h5>
        <div class="row g-3">
          <?php foreach ($myRoommates as $rm): 
            $isMe = ($rm['id'] == $_SESSION['student_id']);
          ?>
            <div class="col-md-6">
              <div class="p-3 border rounded-3 bg-light d-flex align-items-center justify-content-between h-100 <?php echo $isMe ? 'border-primary' : ''; ?>">
                <div class="d-flex align-items-center gap-3">
                  <div class="avatar-mini-circle" style="<?php echo $isMe ? 'background:var(--navy);' : 'background:#64748b;'; ?>"><?php echo strtoupper(substr($rm['name'], 0, 1)); ?></div>
                  <div>
                    <h6 class="fw-bold text-navy mb-0"><?php echo htmlspecialchars($rm['name']); ?> <?php if ($isMe) echo '<span class="badge bg-primary ms-1">You</span>'; ?></h6>
                    <small class="text-muted d-block"><?php echo htmlspecialchars($rm['course']); ?> (<?php echo htmlspecialchars($rm['year_of_study']); ?>)</small>
                    <small class="text-muted d-block">📞 <a href="tel:<?php echo htmlspecialchars($rm['mobile']); ?>" class="text-navy text-decoration-none"><?php echo htmlspecialchars($rm['mobile']); ?></a></small>
                  </div>
                </div>
                <span class="badge bg-navy px-3 py-2 rounded-pill"><?php echo htmlspecialchars($rm['bed_number']); ?></span>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>

    <!-- ADMIN VIEW: FULL ROOM MATRIX & MANAGEMENT -->
    <?php if ($isAdmin): ?>
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
          <h3 class="fw-bold text-navy mb-1"><i class="bi bi-door-closed-fill text-primary me-2"></i>Hostel Room Management Matrix</h3>
          <p class="text-muted small mb-0">Add rooms, allocate vacant beds to students, and monitor real-time occupancy</p>
        </div>
        <div class="d-flex gap-2">
          <button type="button" class="btn btn-primary rounded-pill px-4 fw-bold shadow-sm" data-bs-toggle="modal" data-bs-target="#modalAddRoom">
            <i class="bi bi-plus-circle me-1"></i> Add New Room
          </button>
          <button type="button" class="btn btn-gold rounded-pill px-4 fw-bold shadow-sm" data-bs-toggle="modal" data-bs-target="#modalAllocateBed">
            <i class="bi bi-person-check-fill me-1"></i> Allocate Student Bed
          </button>
        </div>
      </div>

      <!-- ROOM MATRIX GRID -->
      <div class="row g-4 mb-4">
        <?php foreach ($allRooms as $r): 
          $isFull = ($r['occupied_beds'] >= $r['capacity']);
          $occupants = $pdo->query("SELECT name, bed_number FROM `students` WHERE room_number = '{$r['room_number']}'")->fetchAll();
        ?>
          <div class="col-md-6 col-lg-4">
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white h-100 border-top border-4 <?php echo $isFull ? 'border-danger' : 'border-success'; ?>">
              <div class="d-flex justify-content-between align-items-center mb-2">
                <h5 class="fw-bold text-navy mb-0">🚪 Room <?php echo htmlspecialchars($r['room_number']); ?></h5>
                <span class="badge <?php echo $isFull ? 'bg-danger' : 'bg-success'; ?> px-3 py-1 rounded-pill">
                  <?php echo $isFull ? 'Full (0 Vacant)' : ($r['vacant_beds'] . ' Bed(s) Available'); ?>
                </span>
              </div>
              <small class="text-muted d-block mb-3"><?php echo htmlspecialchars($r['block_name']); ?> • <?php echo htmlspecialchars($r['floor']); ?> • <?php echo htmlspecialchars($r['room_type']); ?></small>

              <!-- Occupants list -->
              <div class="p-2 bg-light rounded-3 mb-3 small">
                <span class="fw-bold text-navy d-block mb-1">Current Occupants:</span>
                <?php if (empty($occupants)): ?>
                  <span class="text-muted fst-italic">No residents allocated yet (Vacant room)</span>
                <?php else: ?>
                  <?php foreach ($occupants as $occ): ?>
                    <div class="d-flex justify-content-between mb-1">
                      <span><?php echo htmlspecialchars($occ['name']); ?></span>
                      <strong class="text-navy"><?php echo htmlspecialchars($occ['bed_number']); ?></strong>
                    </div>
                  <?php endforeach; ?>
                <?php endif; ?>
              </div>

              <div class="d-flex justify-content-between align-items-center small text-muted">
                <span>Rent: ₹<?php echo number_format($r['monthly_rent']); ?> / mo</span>
                <span>Capacity: <?php echo $r['capacity']; ?> Beds</span>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

  </div>

  <!-- ADMIN MODAL: ADD ROOM -->
  <?php if ($isAdmin): ?>
  <div class="modal fade" id="modalAddRoom" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content rounded-4 border-0 shadow">
        <div class="modal-header bg-navy text-white p-4">
          <h5 class="modal-title fw-bold"><i class="bi bi-door-open-fill me-2"></i>Add New Hostel Room</h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
        </div>
        <form method="POST" action="rooms.php">
          <input type="hidden" name="action" value="add_room">
          <div class="modal-body p-4">
            <div class="mb-3">
              <label class="form-label fw-bold text-navy small">Room Number *</label>
              <input type="text" name="room_number" class="form-control" placeholder="e.g. 105 or 205" required>
            </div>
            <div class="mb-3">
              <label class="form-label fw-bold text-navy small">Hostel Wing / Block *</label>
              <select name="block_name" class="form-select" required>
                <option value="Shivaji Boys Wing">Shivaji Boys Wing</option>
                <option value="Jijau Girls Wing">Jijau Girls Wing</option>
                <option value="Sahyadri PG Wing">Sahyadri PG Wing</option>
              </select>
            </div>
            <div class="mb-3">
              <label class="form-label fw-bold text-navy small">Floor *</label>
              <select name="floor" class="form-select" required>
                <option value="Ground Floor">Ground Floor</option>
                <option value="1st Floor">1st Floor</option>
                <option value="2nd Floor">2nd Floor</option>
                <option value="3rd Floor">3rd Floor</option>
              </select>
            </div>
            <div class="row g-2 mb-3">
              <div class="col-6">
                <label class="form-label fw-bold text-navy small">Capacity (Beds) *</label>
                <input type="number" name="capacity" class="form-control" value="2" min="1" max="5" required>
              </div>
              <div class="col-6">
                <label class="form-label fw-bold text-navy small">Monthly Rent (₹) *</label>
                <input type="number" name="monthly_rent" class="form-control" value="4500" required>
              </div>
            </div>
            <div class="mb-3">
              <label class="form-label fw-bold text-navy small">Room Type *</label>
              <select name="room_type" class="form-select" required>
                <option value="Double Sharing AC">Double Sharing AC</option>
                <option value="Double Sharing Non-AC">Double Sharing Non-AC</option>
                <option value="Triple Sharing Non-AC">Triple Sharing Non-AC</option>
                <option value="Single Deluxe AC">Single Deluxe AC</option>
              </select>
            </div>
          </div>
          <div class="modal-footer p-3 bg-light">
            <button type="button" class="btn btn-secondary rounded-pill" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold">Create Room</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- ADMIN MODAL: ALLOCATE BED -->
  <div class="modal fade" id="modalAllocateBed" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content rounded-4 border-0 shadow">
        <div class="modal-header bg-navy text-white p-4">
          <h5 class="modal-title fw-bold"><i class="bi bi-person-check-fill me-2"></i>Allocate Bed to Student</h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
        </div>
        <form method="POST" action="rooms.php">
          <input type="hidden" name="action" value="allocate_room">
          <div class="modal-body p-4">
            <div class="mb-3">
              <label class="form-label fw-bold text-navy small">Select Student *</label>
              <select name="student_id" class="form-select" required>
                <option value="">-- Choose Student --</option>
                <?php foreach ($allStudents as $st): ?>
                  <option value="<?php echo $st['id']; ?>"><?php echo htmlspecialchars($st['name']); ?> (<?php echo htmlspecialchars($st['student_id']); ?>) - Current: Room <?php echo htmlspecialchars($st['room_number']); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="mb-3">
              <label class="form-label fw-bold text-navy small">Target Room *</label>
              <select name="room_number" class="form-select" required>
                <?php foreach ($allRooms as $r): ?>
                  <option value="<?php echo htmlspecialchars($r['room_number']); ?>">Room <?php echo htmlspecialchars($r['room_number']); ?> (<?php echo htmlspecialchars($r['block_name']); ?>) - <?php echo $r['vacant_beds']; ?> Vacant</option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="mb-3">
              <label class="form-label fw-bold text-navy small">Bed Allocation *</label>
              <select name="bed_number" class="form-select" required>
                <option value="Bed A">Bed A</option>
                <option value="Bed B">Bed B</option>
                <option value="Bed C">Bed C</option>
              </select>
            </div>
          </div>
          <div class="modal-footer p-3 bg-light">
            <button type="button" class="btn btn-secondary rounded-pill" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold">Confirm Allocation</button>
          </div>
        </form>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
  <script src="script.js"></script>
</body>
</html>
