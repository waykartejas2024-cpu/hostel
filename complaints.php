<?php
/**
 * AJMVPS CENTRAL HOSTEL MANAGEMENT SYSTEM
 * Maintenance & Complaints Management (complaints.php)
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

// Handle Student Submitting Complaint (POST)
if ($isStudent && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'file_complaint') {
    $stuId = $_SESSION['student_id'];
    $category = trim($_POST['category'] ?? 'Other');
    $subject = trim($_POST['subject'] ?? '');
    $desc = trim($_POST['description'] ?? '');
    $priority = trim($_POST['priority'] ?? 'Normal');

    $stu = $pdo->query("SELECT name, room_number FROM `students` WHERE id = $stuId")->fetch();
    if ($stu && !empty($subject) && !empty($desc)) {
        $stmt = $pdo->prepare("INSERT INTO `complaints` (`student_id`, `student_name`, `room_number`, `category`, `subject`, `description`, `priority`, `status`, `filed_date`) VALUES (?, ?, ?, ?, ?, ?, ?, 'Pending', CURDATE())");
        $stmt->execute([$stuId, $stu['name'], $stu['room_number'], $category, $subject, $desc, $priority]);
        $flashMessage = "Maintenance ticket submitted successfully! Chief Warden will review your request.";
    }
}

// Handle Admin Updating Complaint Status (POST)
if ($isAdmin && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_ticket') {
    $ticketId = intval($_POST['ticket_id'] ?? 0);
    $status = trim($_POST['status'] ?? 'Pending');
    $remarks = trim($_POST['warden_remarks'] ?? '');
    $resDate = ($status === 'Resolved') ? date('Y-m-d') : null;

    $stmt = $pdo->prepare("UPDATE `complaints` SET `status` = ?, `warden_remarks` = ?, `resolved_date` = ? WHERE `id` = ?");
    $stmt->execute([$status, $remarks, $resDate, $ticketId]);
    $flashMessage = "Ticket #$ticketId updated to '$status'!";
}

// Student View Logic
$studentComplaints = [];
if ($isStudent) {
    $studentId = $_SESSION['student_id'];
    $studentComplaints = $pdo->query("SELECT * FROM `complaints` WHERE student_id = $studentId ORDER BY id DESC")->fetchAll();
}

// Admin View Logic
$filterStatus = $_GET['status'] ?? '';
$adminQuery = "SELECT * FROM `complaints`";
if (!empty($filterStatus)) {
    $adminQuery .= " WHERE status = '$filterStatus'";
}
$adminQuery .= " ORDER BY FIELD(status, 'Pending', 'In Progress', 'Resolved'), id DESC";
$adminComplaints = $pdo->query($adminQuery)->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Complaints &amp; Maintenance | HOSTEL SYSTEM</title>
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
          <h1 class="portal-main-title fs-5 mb-0">HOSTEL SYSTEM • COMPLAINTS &amp; MAINTENANCE</h1>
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

    <!-- STUDENT COMPLAINT FILING & LIST -->
    <?php if ($isStudent): ?>
      <div class="row g-4">
        <!-- FORM -->
        <div class="col-lg-5">
          <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
            <span class="badge bg-gold text-dark px-3 py-1 rounded-pill mb-2 fw-bold text-uppercase" style="width:fit-content;">Service Request</span>
            <h4 class="fw-bold text-navy mb-1">Report Room Issue</h4>
            <p class="text-muted small mb-3">Submit electrical, plumbing, Wi-Fi, or carpentry requests.</p>

            <form method="POST" action="complaints.php">
              <input type="hidden" name="action" value="file_complaint">
              <div class="mb-3">
                <label class="form-label fw-bold text-navy small">Category *</label>
                <select name="category" class="form-select" required>
                  <option value="Electrical">⚡ Electrical (Fan, Light, Switch)</option>
                  <option value="Plumbing">🚰 Plumbing (Tap, Flush, Leakage)</option>
                  <option value="Wi-Fi / Internet">📶 Wi-Fi &amp; Internet Connectivity</option>
                  <option value="Carpentry">🪑 Carpentry &amp; Furniture (Bed, Door)</option>
                  <option value="Cleaning / Washroom">🧹 Housekeeping &amp; Washroom</option>
                  <option value="Mess / Food">🍲 Mess &amp; Food Quality</option>
                  <option value="Other">🛠️ Other Maintenance</option>
                </select>
              </div>

              <div class="mb-3">
                <label class="form-label fw-bold text-navy small">Urgency Level *</label>
                <select name="priority" class="form-select" required>
                  <option value="Normal">Normal (Within 24-48 Hours)</option>
                  <option value="Urgent">Urgent (Within 12 Hours)</option>
                  <option value="Emergency">Emergency (Immediate)</option>
                </select>
              </div>

              <div class="mb-3">
                <label class="form-label fw-bold text-navy small">Subject / Title *</label>
                <input type="text" name="subject" class="form-control" placeholder="e.g. Fan making clicking sound" required>
              </div>

              <div class="mb-3">
                <label class="form-label fw-bold text-navy small">Detailed Description *</label>
                <textarea name="description" class="form-control" rows="3" placeholder="Provide details to help technician..." required></textarea>
              </div>

              <button type="submit" class="btn btn-primary rounded-pill w-100 fw-bold shadow-sm py-2">
                <i class="bi bi-send-fill me-1"></i> Submit Ticket to Warden
              </button>
            </form>
          </div>
        </div>

        <!-- TICKETS LIST -->
        <div class="col-lg-7">
          <div class="card border-0 shadow-sm rounded-4 p-4 bg-white h-100">
            <h5 class="fw-bold text-navy mb-3"><i class="bi bi-ticket-detailed text-primary me-2"></i>My Reported Maintenance Tickets</h5>
            
            <?php if (empty($studentComplaints)): ?>
              <div class="text-center py-5 text-muted">
                <i class="bi bi-patch-check fs-1 text-success d-block mb-2"></i>
                <p class="mb-0">No complaints reported. Everything in your room is in good order!</p>
              </div>
            <?php else: ?>
              <div class="d-flex flex-column gap-3">
                <?php foreach ($studentComplaints as $c): 
                  $badge = $c['status'] === 'Resolved' ? 'bg-success' : ($c['status'] === 'In Progress' ? 'bg-info text-dark' : 'bg-warning text-dark');
                ?>
                  <div class="p-3 border rounded-3 bg-light">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                      <span class="badge <?php echo $badge; ?> rounded-pill px-3"><?php echo htmlspecialchars($c['status']); ?></span>
                      <small class="text-muted">Filed: <?php echo htmlspecialchars($c['filed_date']); ?></small>
                    </div>
                    <h6 class="fw-bold text-navy mb-1"><?php echo htmlspecialchars($c['subject']); ?></h6>
                    <p class="small text-muted mb-2"><?php echo htmlspecialchars($c['description']); ?></p>
                    
                    <?php if (!empty($c['warden_remarks'])): ?>
                      <div class="p-2 bg-white rounded border small text-primary mb-2">
                        <strong>Warden Note:</strong> <?php echo htmlspecialchars($c['warden_remarks']); ?>
                      </div>
                    <?php endif; ?>

                    <div class="d-flex justify-content-between small text-muted">
                      <span>Category: <strong><?php echo htmlspecialchars($c['category']); ?></strong></span>
                      <span>Priority: <strong><?php echo htmlspecialchars($c['priority']); ?></strong></span>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </div>
    <?php endif; ?>

    <!-- ADMIN COMPLAINT MANAGEMENT DESK -->
    <?php if ($isAdmin): ?>
      <div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3 pb-3 border-bottom">
          <div>
            <h4 class="fw-bold text-navy mb-1"><i class="bi bi-tools text-primary me-2"></i>Hostel Complaints Resolution Desk</h4>
            <p class="text-muted small mb-0">Review all room maintenance requests, assign technicians, and update status</p>
          </div>
          <div class="d-flex gap-2">
            <a href="complaints.php" class="btn btn-outline-secondary btn-sm rounded-pill <?php echo empty($filterStatus) ? 'active' : ''; ?>">All</a>
            <a href="complaints.php?status=Pending" class="btn btn-outline-warning btn-sm rounded-pill <?php echo $filterStatus === 'Pending' ? 'active' : ''; ?>">Pending</a>
            <a href="complaints.php?status=In Progress" class="btn btn-outline-info btn-sm rounded-pill <?php echo $filterStatus === 'In Progress' ? 'active' : ''; ?>">In Progress</a>
            <a href="complaints.php?status=Resolved" class="btn btn-outline-success btn-sm rounded-pill <?php echo $filterStatus === 'Resolved' ? 'active' : ''; ?>">Resolved</a>
          </div>
        </div>

        <div class="table-responsive">
          <table class="table table-hover align-middle small mb-0">
            <thead class="table-light">
              <tr>
                <th>Ticket #</th>
                <th>Room No</th>
                <th>Resident</th>
                <th>Category</th>
                <th>Subject &amp; Details</th>
                <th>Priority</th>
                <th>Status</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($adminComplaints as $c): 
                $badge = $c['status'] === 'Resolved' ? 'bg-success' : ($c['status'] === 'In Progress' ? 'bg-info text-dark' : 'bg-warning text-dark');
              ?>
                <tr>
                  <td><strong>#<?php echo $c['id']; ?></strong></td>
                  <td><span class="badge bg-primary">Room <?php echo htmlspecialchars($c['room_number']); ?></span></td>
                  <td><?php echo htmlspecialchars($c['student_name']); ?></td>
                  <td><?php echo htmlspecialchars($c['category']); ?></td>
                  <td>
                    <div class="fw-bold text-navy"><?php echo htmlspecialchars($c['subject']); ?></div>
                    <small class="text-muted"><?php echo htmlspecialchars($c['description']); ?></small>
                    <?php if (!empty($c['warden_remarks'])): ?>
                      <div class="text-primary small mt-1"><em>Warden: <?php echo htmlspecialchars($c['warden_remarks']); ?></em></div>
                    <?php endif; ?>
                  </td>
                  <td><span class="badge <?php echo $c['priority'] === 'Emergency' ? 'bg-danger' : 'bg-secondary'; ?>"><?php echo htmlspecialchars($c['priority']); ?></span></td>
                  <td><span class="badge <?php echo $badge; ?>"><?php echo htmlspecialchars($c['status']); ?></span></td>
                  <td>
                    <button type="button" class="btn btn-outline-primary btn-sm rounded-pill" onclick="openResolveModal(<?php echo htmlspecialchars(json_encode($c)); ?>)">
                      Update
                    </button>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

      <!-- MODAL: UPDATE COMPLAINT STATUS -->
      <div class="modal fade" id="modalResolveComplaint" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
          <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header bg-navy text-white p-4">
              <h5 class="modal-title fw-bold"><i class="bi bi-wrench-adjustable me-2"></i>Update Ticket Status</h5>
              <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="complaints.php">
              <input type="hidden" name="action" value="update_ticket">
              <input type="hidden" name="ticket_id" id="edit_ticket_id">
              <div class="modal-body p-4">
                <div class="mb-3">
                  <label class="form-label fw-bold text-navy small">Select Status *</label>
                  <select name="status" id="edit_ticket_status" class="form-select" required>
                    <option value="Pending">Pending</option>
                    <option value="In Progress">In Progress (Technician Assigned)</option>
                    <option value="Resolved">Resolved (Work Completed)</option>
                    <option value="Rejected">Rejected</option>
                  </select>
                </div>
                <div class="mb-3">
                  <label class="form-label fw-bold text-navy small">Warden Remarks / Resolution Notes *</label>
                  <textarea name="warden_remarks" id="edit_ticket_remarks" class="form-control" rows="3" placeholder="Enter remarks to notify the student..." required></textarea>
                </div>
              </div>
              <div class="modal-footer p-3 bg-light">
                <button type="button" class="btn btn-secondary rounded-pill" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold">Update Ticket</button>
              </div>
            </form>
          </div>
        </div>
      </div>
    <?php endif; ?>

  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
  <script src="script.js"></script>
  <script>
    function openResolveModal(c) {
      document.getElementById('edit_ticket_id').value = c.id;
      document.getElementById('edit_ticket_status').value = c.status;
      document.getElementById('edit_ticket_remarks').value = c.warden_remarks || '';
      new bootstrap.Modal(document.getElementById('modalResolveComplaint')).show();
    }
  </script>
</body>
</html>
