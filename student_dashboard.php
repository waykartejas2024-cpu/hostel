<?php
require_once __DIR__ . '/config/db.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'student') {
    $_SESSION['flash_message'] = "Please enter your Room Number to access your student portal.";
    $_SESSION['flash_type'] = "info";
    header("Location: student_login.php");
    exit;
}

$pdo = getDBConnection();
$studentId = $_SESSION['student_id'];

// Handle POST actions (Complaint, Leave, Fee Payment)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'submit_complaint') {
        $category = trim($_POST['category'] ?? '');
        $priority = trim($_POST['priority'] ?? 'Normal');
        $title = trim($_POST['title'] ?? '');
        $desc = trim($_POST['description'] ?? '');

        // Fetch student current details
        $sStmt = $pdo->prepare("SELECT * FROM students WHERE id = ?");
        $sStmt->execute([$studentId]);
        $curr = $sStmt->fetch();

        if ($curr && !empty($title) && !empty($desc)) {
            $ticketId = 'TCK-' . rand(1000, 9999);
            $cStmt = $pdo->prepare("INSERT INTO complaints (ticket_id, student_id, student_name, room_number, category, title, description, priority, status, remarks) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $cStmt->execute([
                $ticketId, $curr['id'], $curr['name'], $curr['room_number'], $category, $title, $desc, $priority, 'Pending', 'Ticket received. Warden will assign maintenance technician shortly.'
            ]);
            $_SESSION['flash_message'] = "Maintenance ticket #$ticketId submitted successfully!";
            $_SESSION['flash_type'] = "success";
        }
        header("Location: student_dashboard.php#tab-s-complaints");
        exit;
    }

    if ($action === 'submit_leave') {
        $leaveType = trim($_POST['leave_type'] ?? '');
        $from = trim($_POST['from_date'] ?? '');
        $to = trim($_POST['to_date'] ?? '');
        $destination = trim($_POST['destination'] ?? '');
        $reason = trim($_POST['reason'] ?? '');

        $sStmt = $pdo->prepare("SELECT * FROM students WHERE id = ?");
        $sStmt->execute([$studentId]);
        $curr = $sStmt->fetch();

        if ($curr && !empty($destination) && !empty($reason)) {
            $passId = 'PASS-' . rand(200, 999);
            $lStmt = $pdo->prepare("INSERT INTO leaves (pass_id, student_id, student_name, room_number, leave_type, from_date, to_date, destination, reason, parent_phone, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $lStmt->execute([
                $passId, $curr['id'], $curr['name'], $curr['room_number'], $leaveType, $from, $to, $destination, $reason, $curr['parent_phone'], 'Pending'
            ]);
            $_SESSION['flash_message'] = "Leave pass application #$passId submitted! Awaiting warden approval.";
            $_SESSION['flash_type'] = "success";
        }
        header("Location: student_dashboard.php#tab-s-leave");
        exit;
    }

    if ($action === 'pay_fee') {
        $amount = intval($_POST['amount'] ?? 0);
        $sStmt = $pdo->prepare("SELECT * FROM students WHERE id = ?");
        $sStmt->execute([$studentId]);
        $curr = $sStmt->fetch();

        if ($curr && $amount > 0) {
            $newPaid = min($curr['fee_total'], $curr['fee_paid'] + $amount);
            $newStatus = ($newPaid >= $curr['fee_total']) ? 'Paid' : 'Pending';

            $uStmt = $pdo->prepare("UPDATE students SET fee_paid = ?, fee_status = ? WHERE id = ?");
            $uStmt->execute([$newPaid, $newStatus, $studentId]);

            $rcptNo = 'RCPT-' . $curr['room_number'] . '-' . rand(10, 99);
            $pStmt = $pdo->prepare("INSERT INTO fee_payments (student_id, room_number, amount, receipt_no, payment_method) VALUES (?, ?, ?, ?, ?)");
            $pStmt->execute([$studentId, $curr['room_number'], $amount, $rcptNo, $_POST['pay_method'] ?? 'UPI']);

            $_SESSION['flash_message'] = "Payment of ₹" . number_format($amount) . " processed successfully! Receipt: $rcptNo.";
            $_SESSION['flash_type'] = "success";
        }
        header("Location: student_dashboard.php#tab-s-fees");
        exit;
    }
}

// Fetch Student Data
$stmt = $pdo->prepare("SELECT * FROM students WHERE id = ?");
$stmt->execute([$studentId]);
$student = $stmt->fetch();

if (!$student) {
    header("Location: logout.php");
    exit;
}

$roomNumber = $student['room_number'];

// Fetch Roommates
$rmStmt = $pdo->prepare("SELECT * FROM students WHERE room_number = ? ORDER BY bed ASC");
$rmStmt->execute([$roomNumber]);
$roommates = $rmStmt->fetchAll();

// Fetch Room Details
$roomStmt = $pdo->prepare("SELECT * FROM rooms WHERE room_number = ?");
$roomStmt->execute([$roomNumber]);
$room = $roomStmt->fetch() ?: [
    'type' => 'Double Sharing AC',
    'capacity' => 2,
    'block' => $student['block'],
    'floor' => $student['floor']
];

// Fetch Complaints
$compStmt = $pdo->prepare("SELECT * FROM complaints WHERE student_id = ? OR room_number = ? ORDER BY id DESC");
$compStmt->execute([$studentId, $roomNumber]);
$complaints = $compStmt->fetchAll();

// Fetch Leaves
$leaveStmt = $pdo->prepare("SELECT * FROM leaves WHERE student_id = ? ORDER BY id DESC");
$leaveStmt->execute([$studentId]);
$leaves = $leaveStmt->fetchAll();

// Fetch Notices
$notices = $pdo->query("SELECT * FROM notices ORDER BY id DESC LIMIT 10")->fetchAll();

$feeBalance = max(0, $student['fee_total'] - $student['fee_paid']);

$pageTitle = "Student Portal (Room " . htmlspecialchars($roomNumber) . ") | AJMVPS";
require_once __DIR__ . '/header.php';
?>

<div class="dashboard-wrapper container">
  
  <!-- Student Hero Banner -->
  <div class="student-banner-card">
    <div class="student-banner-profile">
      <div class="student-avatar-big"><?php echo strtoupper(substr($student['name'], 0, 2)); ?></div>
      <div class="student-profile-info">
        <div class="badge-row">
          <span class="status-pill status-active">Enrolled Resident</span>
          <span class="block-pill"><?php echo htmlspecialchars($student['block']); ?></span>
        </div>
        <h2><?php echo htmlspecialchars($student['name']); ?></h2>
        <p class="student-meta-line">
          Roll No: <strong><?php echo htmlspecialchars($student['roll_no']); ?></strong> • 
          Course: <strong><?php echo htmlspecialchars($student['course']); ?></strong> • 
          Joined: <strong><?php echo htmlspecialchars($student['join_date']); ?></strong>
        </p>
      </div>
    </div>

    <!-- Highlighted Room Badge Requested by User -->
    <div class="student-room-showcase">
      <span class="room-tag">Assigned Room</span>
      <div class="room-number-display">
        <span class="room-symbol">🚪</span>
        <span class="room-val"><?php echo htmlspecialchars($student['room_number']); ?></span>
      </div>
      <div class="bed-detail">
        Bed: <strong><?php echo htmlspecialchars($student['bed']); ?></strong> (<?php echo htmlspecialchars($room['type']); ?>)
      </div>
    </div>
  </div>

  <!-- Student Portal Tabs Navigation -->
  <div class="dashboard-nav-tabs">
    <button type="button" class="dash-tab active" data-tab="s-room" onclick="switchStudentTab('s-room')">
      <svg class="icon" viewBox="0 0 24 24"><path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/></svg>
      My Room &amp; Roommates
    </button>
    <button type="button" class="dash-tab" data-tab="s-fees" onclick="switchStudentTab('s-fees')">
      <svg class="icon" viewBox="0 0 24 24"><rect x="2" y="4" width="20" height="16" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
      Fees &amp; Payments
    </button>
    <button type="button" class="dash-tab" data-tab="s-complaints" onclick="switchStudentTab('s-complaints')">
      <svg class="icon" viewBox="0 0 24 24"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
      Maintenance Complaints (<?php echo count($complaints); ?>)
    </button>
    <button type="button" class="dash-tab" data-tab="s-leave" onclick="switchStudentTab('s-leave')">
      <svg class="icon" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
      Leave / Gate Pass (<?php echo count($leaves); ?>)
    </button>
    <button type="button" class="dash-tab" data-tab="s-mess" onclick="switchStudentTab('s-mess')">
      <svg class="icon" viewBox="0 0 24 24"><path d="M18 8h1a4 4 0 0 1 0 8h-1"/><path d="M2 8h16v9a4 4 0 0 1-4 4H6a4 4 0 0 1-4-4V8z"/><line x1="6" y1="1" x2="6" y2="4"/><line x1="10" y1="1" x2="10" y2="4"/><line x1="14" y1="1" x2="14" y2="4"/></svg>
      Mess Menu
    </button>
    <button type="button" class="dash-tab" data-tab="s-notices" onclick="switchStudentTab('s-notices')">
      <svg class="icon" viewBox="0 0 24 24"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
      Notice Board
    </button>
  </div>

  <!-- TAB 1: Room Details & Roommates -->
  <div id="tab-s-room" class="tab-pane active">
    <div class="grid-2col">
      <div class="content-card">
        <div class="card-title-row">
          <h3>🚪 Room Information</h3>
          <span class="badge badge-primary">Occupied</span>
        </div>
        <div class="detail-list">
          <div class="detail-row">
            <span class="d-label">Room Number:</span>
            <span class="d-val strong-val">Room <?php echo htmlspecialchars($roomNumber); ?></span>
          </div>
          <div class="detail-row">
            <span class="d-label">Hostel Block / Wing:</span>
            <span class="d-val"><?php echo htmlspecialchars($student['block']); ?></span>
          </div>
          <div class="detail-row">
            <span class="d-label">Floor:</span>
            <span class="d-val"><?php echo htmlspecialchars($student['floor']); ?></span>
          </div>
          <div class="detail-row">
            <span class="d-label">Room Type:</span>
            <span class="d-val"><?php echo htmlspecialchars($room['type']); ?></span>
          </div>
          <div class="detail-row">
            <span class="d-label">Air Conditioning:</span>
            <span class="d-val"><?php echo strpos($room['type'], 'AC') !== false ? 'Enabled (Split AC)' : 'Non-AC'; ?></span>
          </div>
          <div class="detail-row">
            <span class="d-label">Inventory Provided:</span>
            <span class="d-val">Study Table, Ergonomic Chair, Steel Wardrobe, Bed, Mattress, Power Socket</span>
          </div>
        </div>
      </div>

      <!-- Roommates Card -->
      <div class="content-card">
        <div class="card-title-row">
          <h3>👥 Roommates in Room <?php echo htmlspecialchars($roomNumber); ?></h3>
          <span class="badge badge-secondary"><?php echo count($roommates); ?> Resident(s)</span>
        </div>
        <div class="roommates-list">
          <?php foreach ($roommates as $rm): 
            $isMe = ($rm['id'] == $studentId);
            $initials = strtoupper(substr($rm['name'], 0, 2));
          ?>
            <div class="roommate-card <?php echo $isMe ? 'my-card' : ''; ?>">
              <div class="rm-profile">
                <div class="rm-avatar" style="<?php echo $isMe ? 'background:var(--saffron);' : ''; ?>"><?php echo $initials; ?></div>
                <div class="rm-info">
                  <strong><?php echo htmlspecialchars($rm['name']); ?> <?php if ($isMe) echo '<span class="badge badge-primary">You</span>'; ?></strong>
                  <span><?php echo htmlspecialchars($rm['course']); ?> • Roll: <?php echo htmlspecialchars($rm['roll_no']); ?> • 📞 <?php echo htmlspecialchars($rm['phone']); ?></span>
                </div>
              </div>
              <div class="rm-bed-pill"><?php echo htmlspecialchars($rm['bed']); ?></div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>

    <!-- Emergency Contacts Card -->
    <div class="content-card mt-4">
      <h3>📞 Hostel Administration &amp; Emergency Contacts</h3>
      <div class="emergency-grid">
        <div class="em-item">
          <span class="em-icon">👮‍♂️</span>
          <div>
            <strong>Chief Warden Office</strong>
            <p>Prof. S. R. Deshmukh • +91 98220 12345</p>
          </div>
        </div>
        <div class="em-item">
          <span class="em-icon">🚪</span>
          <div>
            <strong>Main Gate Security</strong>
            <p>24x7 Post Desk • Ext: 104 / +91 94220 54321</p>
          </div>
        </div>
        <div class="em-item">
          <span class="em-icon">🏥</span>
          <div>
            <strong>Campus Health Center</strong>
            <p>Dr. Kadam (Medical Officer) • Ext: 205</p>
          </div>
        </div>
        <div class="em-item">
          <span class="em-icon">⚡</span>
          <div>
            <strong>Electrician / Plumber Desk</strong>
            <p>Maintenance Supervisor • Ext: 108</p>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- TAB 2: Fees & Payments -->
  <div id="tab-s-fees" class="tab-pane">
    <div class="grid-2col">
      <div class="content-card">
        <div class="card-title-row">
          <h3>💳 Hostel &amp; Mess Fee Status</h3>
          <span class="badge <?php echo $feeBalance <= 0 ? 'badge-success' : 'badge-danger'; ?>">
            <?php echo $feeBalance <= 0 ? 'Fully Paid' : 'Pending Due'; ?>
          </span>
        </div>
        <div class="fee-summary-box">
          <div class="fee-stat">
            <span class="fee-lbl">Total Annual Fee</span>
            <span class="fee-amt">₹<?php echo number_format($student['fee_total']); ?></span>
          </div>
          <div class="fee-stat">
            <span class="fee-lbl">Amount Paid</span>
            <span class="fee-amt text-success">₹<?php echo number_format($student['fee_paid']); ?></span>
          </div>
          <div class="fee-stat">
            <span class="fee-lbl">Outstanding Due</span>
            <span class="fee-amt text-danger">₹<?php echo number_format($feeBalance); ?></span>
          </div>
        </div>

        <div class="fee-actions mt-3">
          <?php if ($feeBalance > 0): ?>
            <button type="button" class="btn btn-primary" onclick="openPaymentModal(<?php echo $feeBalance; ?>)">
              <svg class="icon" viewBox="0 0 24 24"><rect x="2" y="4" width="20" height="16" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
              Pay Outstanding Fee Online
            </button>
          <?php else: ?>
            <button type="button" class="btn btn-success" disabled>
              ✅ All Fees Cleared
            </button>
          <?php endif; ?>
          <button type="button" class="btn btn-secondary" onclick="window.print()">
            <svg class="icon" viewBox="0 0 24 24"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
            Print Fee Slip
          </button>
        </div>
      </div>

      <div class="content-card">
        <h3>📜 Payment History &amp; Installments</h3>
        <div class="table-responsive">
          <table class="data-table">
            <thead>
              <tr>
                <th>Date</th>
                <th>Description</th>
                <th>Receipt #</th>
                <th>Amount</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              <tr>
                <td><?php echo htmlspecialchars($student['join_date']); ?></td>
                <td>Hostel Admission &amp; Caution Deposit</td>
                <td><code>RCPT-<?php echo htmlspecialchars($roomNumber); ?>-01</code></td>
                <td>₹20,000</td>
                <td><span class="badge badge-success">Completed</span></td>
              </tr>
              <?php if ($student['fee_paid'] > 20000): ?>
                <tr>
                  <td>15 Oct 2024</td>
                  <td>1st Semester Mess &amp; Maintenance Fee</td>
                  <td><code>RCPT-<?php echo htmlspecialchars($roomNumber); ?>-02</code></td>
                  <td>₹<?php echo number_format($student['fee_paid'] - 20000); ?></td>
                  <td><span class="badge badge-success">Completed</span></td>
                </tr>
              <?php endif; ?>
              <?php if ($feeBalance > 0): ?>
                <tr style="background:#fff1f2;">
                  <td>Due by 10th Dec</td>
                  <td>2nd Semester Hostel &amp; Mess Due</td>
                  <td><em>Pending</em></td>
                  <td class="text-danger font-bold">₹<?php echo number_format($feeBalance); ?></td>
                  <td><span class="badge badge-danger">Unpaid</span></td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

  <!-- TAB 3: Maintenance Complaints -->
  <div id="tab-s-complaints" class="tab-pane">
    <div class="grid-2col">
      <!-- Submit Complaint Form -->
      <div class="content-card">
        <h3>🛠️ Submit Room Maintenance Request</h3>
        <p class="sub-text">Report plumbing, electrical, Wi-Fi, carpentry, or cleaning issues for Room <?php echo htmlspecialchars($roomNumber); ?>.</p>
        
        <form method="POST" action="student_dashboard.php">
          <input type="hidden" name="action" value="submit_complaint">
          <div class="form-group">
            <label for="complaintCategory">Issue Category</label>
            <select id="complaintCategory" name="category" class="form-control" required>
              <option value="">-- Select Category --</option>
              <option value="Electrical">Electrical (Light, Fan, Switchboard)</option>
              <option value="Plumbing">Plumbing (Tap leak, Flush, Hot water)</option>
              <option value="Wi-Fi / Internet">Wi-Fi &amp; Internet Connectivity</option>
              <option value="Carpentry / Furniture">Carpentry &amp; Furniture (Bed, Door lock, Table)</option>
              <option value="Housekeeping">Housekeeping &amp; Washroom Cleaning</option>
              <option value="Other">Other Maintenance</option>
            </select>
          </div>

          <div class="form-group">
            <label for="complaintPriority">Urgency Level</label>
            <select id="complaintPriority" name="priority" class="form-control" required>
              <option value="Normal">Normal (Within 24-48 hours)</option>
              <option value="Urgent">Urgent (Within 12 hours)</option>
              <option value="Emergency">Emergency (Immediate)</option>
            </select>
          </div>

          <div class="form-group">
            <label for="complaintTitle">Short Title / Subject</label>
            <input type="text" id="complaintTitle" name="title" class="form-control" placeholder="e.g. Ceiling fan making loud noise" required>
          </div>

          <div class="form-group">
            <label for="complaintDesc">Detailed Description</label>
            <textarea id="complaintDesc" name="description" class="form-control" rows="3" placeholder="Provide details so maintenance staff can bring correct tools..." required></textarea>
          </div>

          <button type="submit" class="btn btn-primary">
            <span>Submit Ticket to Warden</span>
          </button>
        </form>
      </div>

      <!-- Complaint History List -->
      <div class="content-card">
        <div class="card-title-row">
          <h3>📋 My Reported Tickets</h3>
          <span class="badge badge-info"><?php echo count($complaints); ?> Ticket(s)</span>
        </div>
        <div class="complaints-list">
          <?php if (empty($complaints)): ?>
            <div class="sub-text">No maintenance complaints raised yet.</div>
          <?php else: ?>
            <?php foreach ($complaints as $c): 
              $badgeClass = 'badge-warning';
              if ($c['status'] === 'Resolved') $badgeClass = 'badge-success';
              if ($c['status'] === 'In Progress') $badgeClass = 'badge-info';
            ?>
              <div class="ticket-item">
                <div class="ticket-header">
                  <span class="ticket-id">#<?php echo htmlspecialchars($c['ticket_id']); ?> • Room <?php echo htmlspecialchars($c['room_number']); ?></span>
                  <span class="badge <?php echo $badgeClass; ?>"><?php echo htmlspecialchars($c['status']); ?></span>
                </div>
                <h4><?php echo htmlspecialchars($c['title']); ?></h4>
                <p><?php echo htmlspecialchars($c['description']); ?></p>
                <?php if (!empty($c['remarks'])): ?>
                  <div style="font-size:0.8rem; color:var(--primary); margin-top:0.35rem;">
                    <strong>Warden Remark:</strong> <?php echo htmlspecialchars($c['remarks']); ?>
                  </div>
                <?php endif; ?>
                <div class="ticket-meta">
                  <span>Category: <strong><?php echo htmlspecialchars($c['category']); ?></strong> (<?php echo htmlspecialchars($c['priority']); ?>)</span>
                  <span><?php echo htmlspecialchars(substr($c['created_at'] ?? '', 0, 16)); ?></span>
                </div>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>

  <!-- TAB 4: Leave / Gate Pass -->
  <div id="tab-s-leave" class="tab-pane">
    <div class="grid-2col">
      <!-- Apply Leave Form -->
      <div class="content-card">
        <h3>🎫 Apply for Night-Out / Vacation Pass</h3>
        <p class="sub-text">All leaves require warden approval and SMS intimation to registered guardian.</p>

        <form method="POST" action="student_dashboard.php">
          <input type="hidden" name="action" value="submit_leave">
          <div class="form-group">
            <label for="leaveType">Leave Type</label>
            <select id="leaveType" name="leave_type" class="form-control" required>
              <option value="Night-Out">Night-Out (Local with relative)</option>
              <option value="Weekend Home Visit">Weekend Home Visit</option>
              <option value="Academic Project / Tour">Academic Project / Tour</option>
              <option value="Medical Emergency">Medical Leave</option>
              <option value="Semester Break">Semester Vacation</option>
            </select>
          </div>

          <div class="grid-2col-nested">
            <div class="form-group">
              <label for="leaveFrom">Departure Date &amp; Time</label>
              <input type="datetime-local" id="leaveFrom" name="from_date" class="form-control" required>
            </div>
            <div class="form-group">
              <label for="leaveTo">Return Date &amp; Time</label>
              <input type="datetime-local" id="leaveTo" name="to_date" class="form-control" required>
            </div>
          </div>

          <div class="form-group">
            <label for="leaveDestination">Destination Address</label>
            <input type="text" id="leaveDestination" name="destination" class="form-control" placeholder="e.g. Home, Pune / Nashik" required>
          </div>

          <div class="form-group">
            <label for="leaveReason">Reason for Leave</label>
            <textarea id="leaveReason" name="reason" class="form-control" rows="2" placeholder="State reason clearly..." required></textarea>
          </div>

          <div class="form-group">
            <label class="checkbox-label" style="display:flex; align-items:center; gap:0.5rem; font-size:0.85rem;">
              <input type="checkbox" required>
              <span>I confirm my parents/guardian are aware and have approved this leave request.</span>
            </label>
          </div>

          <button type="submit" class="btn btn-primary">
            <span>Submit Leave Request</span>
          </button>
        </form>
      </div>

      <!-- Leave History List -->
      <div class="content-card">
        <div class="card-title-row">
          <h3>📜 Leave Applications &amp; Digital Passes</h3>
          <span class="badge badge-info"><?php echo count($leaves); ?> Pass(es)</span>
        </div>
        <div class="leave-list">
          <?php if (empty($leaves)): ?>
            <div class="sub-text">No leave or outing applications filed yet.</div>
          <?php else: ?>
            <?php foreach ($leaves as $l): 
              $badgeClass = 'badge-warning';
              if ($l['status'] === 'Approved') $badgeClass = 'badge-success';
              if ($l['status'] === 'Rejected') $badgeClass = 'badge-danger';
            ?>
              <div class="ticket-item">
                <div class="ticket-header">
                  <span class="ticket-id">Pass #<?php echo htmlspecialchars($l['pass_id']); ?> • Room <?php echo htmlspecialchars($l['room_number']); ?></span>
                  <span class="badge <?php echo $badgeClass; ?>"><?php echo htmlspecialchars($l['status']); ?></span>
                </div>
                <h4><?php echo htmlspecialchars($l['leave_type']); ?>: <?php echo htmlspecialchars($l['destination']); ?></h4>
                <p><strong>Reason:</strong> <?php echo htmlspecialchars($l['reason']); ?></p>
                <p style="font-size:0.8rem; color:var(--text-muted); margin-top:0.25rem;">
                  Departure: <?php echo htmlspecialchars($l['from_date']); ?> &rarr; Return: <?php echo htmlspecialchars($l['to_date']); ?>
                </p>
                <div class="ticket-meta">
                  <span>Guardian Contact: <?php echo htmlspecialchars($l['parent_phone']); ?></span>
                  <?php if ($l['status'] === 'Approved'): ?>
                    <button type="button" class="gatepass-badge-btn" onclick="openGatePassModal('<?php echo htmlspecialchars($l['pass_id']); ?>', '<?php echo htmlspecialchars($student['name']); ?>', '<?php echo htmlspecialchars($l['room_number']); ?>', '<?php echo htmlspecialchars($l['leave_type']); ?>', '<?php echo htmlspecialchars($l['destination']); ?>', '<?php echo htmlspecialchars($l['from_date']); ?>', '<?php echo htmlspecialchars($l['to_date']); ?>', '<?php echo htmlspecialchars($l['parent_phone']); ?>')">
                      📱 View Gate Pass QR
                    </button>
                  <?php else: ?>
                    <span>Status: <?php echo htmlspecialchars($l['status']); ?></span>
                  <?php endif; ?>
                </div>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>

  <!-- TAB 5: Mess Menu -->
  <div id="tab-s-mess" class="tab-pane">
    <div class="content-card">
      <div class="card-title-row">
        <h3>🍽️ Weekly Mess Schedule &amp; Nutritious Menu</h3>
        <span class="badge badge-success">Pure Vegetarian &amp; Hygienic</span>
      </div>
      <p class="sub-text">Mess Timings: Breakfast: 7:30 - 9:30 AM | Lunch: 12:30 - 2:30 PM | Snacks: 5:00 - 6:30 PM | Dinner: 8:00 - 10:00 PM</p>
      
      <div class="mess-grid">
        <div class="mess-day-card today">
          <div class="day-badge">Today (Monday)</div>
          <div class="meal-slot"><span class="meal-name">🌅 Breakfast</span><p>Pohe, Boiled Sprouts, Tea / Milk</p></div>
          <div class="meal-slot"><span class="meal-name">☀️ Lunch</span><p>Chapati, Shev Bhaji, Dal Tadka, Jeera Rice, Salad, Pickle</p></div>
          <div class="meal-slot"><span class="meal-name">☕ Snacks</span><p>Upma, Chutney, Tea / Coffee</p></div>
          <div class="meal-slot"><span class="meal-name">🌙 Dinner</span><p>Bhakri, Pithla, Thecha, Varan Bhat, Buttermilk</p></div>
        </div>

        <div class="mess-day-card">
          <div class="day-badge">Tuesday</div>
          <div class="meal-slot"><span class="meal-name">🌅 Breakfast</span><p>Idli Sambar, Chutney, Tea / Milk</p></div>
          <div class="meal-slot"><span class="meal-name">☀️ Lunch</span><p>Chapati, Paneer Masala, Moong Dal, Steamed Rice, Gulab Jamun</p></div>
          <div class="meal-slot"><span class="meal-name">☕ Snacks</span><p>Biscuits &amp; Fresh Banana, Tea</p></div>
          <div class="meal-slot"><span class="meal-name">🌙 Dinner</span><p>Roti, Matki Usal, Kadhi, Khichdi, Papad</p></div>
        </div>

        <div class="mess-day-card">
          <div class="day-badge">Wednesday</div>
          <div class="meal-slot"><span class="meal-name">🌅 Breakfast</span><p>Misal Pav, Farsan, Cut Onion, Lemon, Tea</p></div>
          <div class="meal-slot"><span class="meal-name">☀️ Lunch</span><p>Chapati, Bhindi Masala, Mix Dal, Steamed Rice, Curd</p></div>
          <div class="meal-slot"><span class="meal-name">☕ Snacks</span><p>Poha Chivda &amp; Tea</p></div>
          <div class="meal-slot"><span class="meal-name">🌙 Dinner</span><p>Puri, Chole Masala, Veg Pulao, Raita, Kheer</p></div>
        </div>

        <div class="mess-day-card">
          <div class="day-badge">Sunday (Special Feast)</div>
          <div class="meal-slot"><span class="meal-name">🌅 Breakfast</span><p>Aloo Paratha with Curd &amp; Pickle, Tea</p></div>
          <div class="meal-slot"><span class="meal-name">☀️ Lunch (Special)</span><p>Puran Poli with Katachi Amti / Paneer Butter Masala, Roti, Biryani, Shrikhand</p></div>
          <div class="meal-slot"><span class="meal-name">☕ Snacks</span><p>Samosa with Sweet Chutney, Tea</p></div>
          <div class="meal-slot"><span class="meal-name">🌙 Dinner</span><p>Roti, Mixed Veg Kurma, Dal Fry, Jeera Rice, Ice Cream</p></div>
        </div>
      </div>
    </div>
  </div>

  <!-- TAB 6: Notices -->
  <div id="tab-s-notices" class="tab-pane">
    <div class="content-card">
      <div class="card-title-row">
        <h3>📢 Official Hostel Notices &amp; Circulars</h3>
        <span class="badge badge-primary">Published by Rector Office</span>
      </div>
      <div class="notices-feed">
        <?php foreach ($notices as $n): ?>
          <div class="ticket-item">
            <div class="ticket-header">
              <span class="badge <?php echo $n['priority'] === 'High Alert' ? 'badge-danger' : 'badge-primary'; ?>"><?php echo htmlspecialchars($n['priority']); ?></span>
              <span class="ticket-id"><?php echo htmlspecialchars(substr($n['created_at'], 0, 10)); ?></span>
            </div>
            <h4><?php echo htmlspecialchars($n['title']); ?></h4>
            <p><?php echo htmlspecialchars($n['body']); ?></p>
            <div class="ticket-meta">
              <span>Category: <strong><?php echo htmlspecialchars($n['category']); ?></strong></span>
              <span>Issued by: Chief Warden Office</span>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

</div>

<!-- Payment Modal -->
<dialog id="modalPayment" class="app-modal">
  <div class="modal-card">
    <div class="modal-header">
      <div class="modal-title-box">
        <img src="assets/logo.png" alt="Logo" width="40" height="40">
        <div>
          <h3>AJMVPS Hostel Fee Payment</h3>
          <p>Secure Online Fee Payment Gateway</p>
        </div>
      </div>
      <button type="button" class="modal-close-btn" onclick="document.getElementById('modalPayment').close()">✕</button>
    </div>

    <form method="POST" action="student_dashboard.php">
      <input type="hidden" name="action" value="pay_fee">
      <div class="modal-body">
        <div class="payment-alert-box">
          <span>Student: <strong><?php echo htmlspecialchars($student['name']); ?></strong> (Room <?php echo htmlspecialchars($roomNumber); ?>)</span>
          <div class="pay-amount-due">Due: <strong>₹<?php echo number_format($feeBalance); ?></strong></div>
        </div>

        <div class="form-group mt-3">
          <label for="payAmountInput">Payment Amount (₹) *</label>
          <input type="number" id="payAmountInput" name="amount" class="form-control font-bold" min="500" max="<?php echo $feeBalance; ?>" value="<?php echo $feeBalance; ?>" required>
        </div>

        <div class="form-group">
          <label>Select Payment Mode</label>
          <div class="payment-methods-grid">
            <label class="pay-method active">
              <input type="radio" name="pay_method" value="UPI" checked>
              <span>⚡ UPI / QR (GPay, PhonePe, Paytm)</span>
            </label>
            <label class="pay-method">
              <input type="radio" name="pay_method" value="NetBanking">
              <span>🏦 Net Banking (SBI, HDFC, ICICI, BoM)</span>
            </label>
            <label class="pay-method">
              <input type="radio" name="pay_method" value="Card">
              <span>💳 Debit / Credit Card</span>
            </label>
          </div>
        </div>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn btn-outline" onclick="document.getElementById('modalPayment').close()">Cancel</button>
        <button type="submit" class="btn btn-success">Confirm &amp; Generate Official Receipt</button>
      </div>
    </form>
  </div>
</dialog>

<!-- Digital Gate Pass Modal -->
<dialog id="modalGatePass" class="app-modal">
  <div class="modal-card">
    <div class="modal-header">
      <div class="modal-title-box">
        <img src="assets/logo.png" alt="Logo" width="40" height="40">
        <div>
          <h3>Official Digital Gate Pass</h3>
          <p>AJMVPS Hostel Resident Security Clearance</p>
        </div>
      </div>
      <button type="button" class="modal-close-btn" onclick="document.getElementById('modalGatePass').close()">✕</button>
    </div>

    <div class="modal-body" id="gatePassModalContent">
      <!-- Rendered dynamically -->
    </div>

    <div class="modal-footer">
      <button type="button" class="btn btn-outline" onclick="document.getElementById('modalGatePass').close()">Close</button>
      <button type="button" class="btn btn-primary" onclick="window.print()">Print Gate Pass</button>
    </div>
  </div>
</dialog>

<script>
  function switchStudentTab(tabName) {
    document.querySelectorAll('.dash-tab').forEach(t => t.classList.remove('active'));
    document.querySelectorAll('.tab-pane').forEach(p => p.classList.remove('active'));
    const btn = document.querySelector(`.dash-tab[data-tab="${tabName}"]`);
    const pane = document.getElementById('tab-' + tabName);
    if (btn) btn.classList.add('active');
    if (pane) pane.classList.add('active');
  }

  // Handle URL hash tab
  if (window.location.hash) {
    const tabName = window.location.hash.replace('#tab-', '');
    switchStudentTab(tabName);
  }

  function openPaymentModal(due) {
    const dialog = document.getElementById('modalPayment');
    document.getElementById('payAmountInput').value = due;
    dialog.showModal();
  }

  function openGatePassModal(passId, studentName, roomNo, type, destination, fromDate, toDate, parentPhone) {
    const content = document.getElementById('gatePassModalContent');
    content.innerHTML = `
      <div class="gatepass-ticket-view">
        <div class="pass-header">
          <img src="assets/logo.png" alt="AJMVPS Logo">
          <h4>अहमदनगर जिल्हा मराठा विद्या प्रसारक समाज</h4>
          <p style="font-size:0.82rem; font-weight:700; color:var(--primary);">OFFICIAL STUDENT HOSTEL GATE CLEARANCE</p>
          <div class="badge badge-success mt-2" style="font-size:0.85rem;">STATUS: APPROVED BY WARDEN</div>
        </div>

        <div class="detail-list mt-3">
          <div class="detail-row"><span class="d-label">Pass Reference:</span><span class="d-val strong-val">${passId}</span></div>
          <div class="detail-row"><span class="d-label">Resident Student:</span><span class="d-val">${studentName}</span></div>
          <div class="detail-row"><span class="d-label">Hostel Room No:</span><span class="d-val strong-val">Room ${roomNo}</span></div>
          <div class="detail-row"><span class="d-label">Leave Nature:</span><span class="d-val">${type}</span></div>
          <div class="detail-row"><span class="d-label">Approved Destination:</span><span class="d-val">${destination}</span></div>
          <div class="detail-row"><span class="d-label">Out Time:</span><span class="d-val">${fromDate}</span></div>
          <div class="detail-row"><span class="d-label">Return Deadline:</span><span class="d-val">${toDate}</span></div>
          <div class="detail-row"><span class="d-label">Verified Guardian Phone:</span><span class="d-val">${parentPhone}</span></div>
        </div>

        <div class="pass-qr-sim">
          <div class="qr-code-box">
            <div style="text-align:center;">
              <div>■■■ ■■■ ■■■</div>
              <div>■ ${passId} ■</div>
              <div>■ RM-${roomNo} ■</div>
              <div>■■■ ■■■ ■■■</div>
            </div>
          </div>
          <small style="color:var(--text-muted); font-size:0.75rem;">Show this QR code at Security Gate 1 &amp; Gate 2 upon entry/exit.</small>
        </div>
      </div>
    `;
    document.getElementById('modalGatePass').showModal();
  }
</script>

<?php require_once __DIR__ . '/footer.php'; ?>
