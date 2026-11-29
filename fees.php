<?php
/**
 * AJMVPS CENTRAL HOSTEL MANAGEMENT SYSTEM
 * Hostel & Mess Fees Management (fees.php)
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

// Handle Student Online Payment (POST)
if ($isStudent && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'pay_fee') {
    $stuId = $_SESSION['student_id'];
    $payAmt = intval($_POST['amount'] ?? 0);
    $payMethod = $_POST['payment_method'] ?? 'UPI';

    if ($payAmt > 0) {
        $fStmt = $pdo->prepare("SELECT * FROM `fees` WHERE student_id = ?");
        $fStmt->execute([$stuId]);
        $feeRec = $fStmt->fetch();

        if ($feeRec) {
            $newPaid = min($feeRec['total_fee'], $feeRec['paid_amount'] + $payAmt);
            $newDue = max(0, $feeRec['total_fee'] - $newPaid);
            $newStatus = ($newDue <= 0) ? 'Paid' : 'Pending';

            $pdo->prepare("UPDATE `fees` SET `paid_amount` = ?, `due_amount` = ?, `payment_status` = ? WHERE id = ?")->execute([$newPaid, $newDue, $newStatus, $feeRec['id']]);

            $rcptNo = 'RCPT-' . $feeRec['room_number'] . '-' . rand(100, 999);
            $txId = 'TXN' . strtoupper(substr(md5(uniqid()), 0, 10));

            $pdo->prepare("INSERT INTO `payments` (`student_id`, `fee_id`, `receipt_no`, `amount`, `payment_type`, `payment_method`, `transaction_id`, `payment_date`, `status`) VALUES (?, ?, ?, ?, 'Hostel Fee', ?, ?, CURDATE(), 'Success')")->execute([$stuId, $feeRec['id'], $rcptNo, $payAmt, $payMethod, $txId]);

            $flashMessage = "Payment of ₹" . number_format($payAmt) . " completed successfully! Receipt: $rcptNo.";
        }
    }
}

// Handle Admin Fee Update / Mark Paid (POST)
if ($isAdmin && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'mark_paid') {
    $feeId = intval($_POST['fee_id'] ?? 0);
    $fee = $pdo->query("SELECT * FROM `fees` WHERE id = $feeId")->fetch();
    if ($fee) {
        $pdo->prepare("UPDATE `fees` SET `paid_amount` = `total_fee`, `due_amount` = 0, `payment_status` = 'Paid' WHERE id = ?")->execute([$feeId]);
        
        $rcptNo = 'RCPT-' . $fee['room_number'] . '-' . rand(100, 999);
        $txId = 'OFFICE' . strtoupper(substr(md5(uniqid()), 0, 8));
        $pdo->prepare("INSERT INTO `payments` (`student_id`, `fee_id`, `receipt_no`, `amount`, `payment_type`, `payment_method`, `transaction_id`, `payment_date`, `status`) VALUES (?, ?, ?, ?, 'Full Payment', 'Cash', ?, CURDATE(), 'Success')")->execute([$fee['student_id'], $feeId, $rcptNo, $fee['due_amount'], $txId]);

        $flashMessage = "Fee cleared successfully for Room {$fee['room_number']}!";
    }
}

// Student View Logic
$studentFee = null;
$studentPayments = [];
if ($isStudent) {
    $studentId = $_SESSION['student_id'];
    $studentFee = $pdo->query("SELECT * FROM `fees` WHERE student_id = $studentId LIMIT 1")->fetch();
    $studentPayments = $pdo->query("SELECT * FROM `payments` WHERE student_id = $studentId ORDER BY id DESC")->fetchAll();
}

// Admin View Logic
$allFees = $pdo->query("SELECT f.*, s.name AS student_name, s.student_id AS student_code, s.mobile, s.parent_mobile 
                        FROM `fees` f 
                        JOIN `students` s ON f.student_id = s.id 
                        ORDER BY f.payment_status DESC, f.due_amount DESC")->fetchAll();

$totalCollection = $pdo->query("SELECT SUM(paid_amount) FROM `fees`")->fetchColumn() ?: 0;
$totalPending = $pdo->query("SELECT SUM(due_amount) FROM `fees` WHERE payment_status != 'Paid'")->fetchColumn() ?: 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Fees &amp; Payments | HOSTEL SYSTEM</title>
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
          <h1 class="portal-main-title fs-5 mb-0">HOSTEL SYSTEM • FEES &amp; PAYMENTS</h1>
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

    <!-- STUDENT VIEW: FEES & PAYMENTS -->
    <?php if ($isStudent && $studentFee): ?>
      <div class="row g-4 mb-4">
        <div class="col-lg-6">
          <div class="card border-0 shadow-sm rounded-4 p-4 bg-white h-100">
            <span class="badge bg-gold text-dark px-3 py-1 rounded-pill mb-2 fw-bold text-uppercase" style="width:fit-content;">Hostel Fee Dossier</span>
            <h4 class="fw-bold text-navy mb-3">Hostel &amp; Mess Dues Summary</h4>

            <div class="p-3 bg-light rounded-3 mb-3">
              <div class="d-flex justify-content-between mb-2"><span>Hostel Accommodation Fee:</span><strong class="text-navy">₹<?php echo number_format($studentFee['hostel_fee']); ?></strong></div>
              <div class="d-flex justify-content-between mb-2"><span>Annual Mess Meals Fee:</span><strong class="text-navy">₹<?php echo number_format($studentFee['mess_fee']); ?></strong></div>
              <hr>
              <div class="d-flex justify-content-between mb-2"><span>Total Annual Fee:</span><strong class="text-navy fs-5">₹<?php echo number_format($studentFee['total_fee']); ?></strong></div>
              <div class="d-flex justify-content-between mb-2"><span>Amount Paid:</span><strong class="text-success fs-5">₹<?php echo number_format($studentFee['paid_amount']); ?></strong></div>
              <div class="d-flex justify-content-between"><span>Remaining Balance:</span><strong class="text-danger fs-5">₹<?php echo number_format($studentFee['due_amount']); ?></strong></div>
            </div>

            <div class="d-flex gap-2">
              <?php if ($studentFee['due_amount'] > 0): ?>
                <button type="button" class="btn btn-primary rounded-pill px-4 fw-bold" data-bs-toggle="modal" data-bs-target="#modalPayFee">
                  <i class="bi bi-credit-card me-1"></i> Pay Online Now
                </button>
              <?php else: ?>
                <button class="btn btn-success rounded-pill px-4" disabled>✅ All Dues Cleared</button>
              <?php endif; ?>
              <button class="btn btn-outline-secondary rounded-pill px-3" onclick="window.print()"><i class="bi bi-printer me-1"></i> Print Fee Slip</button>
            </div>
          </div>
        </div>

        <div class="col-lg-6">
          <div class="card border-0 shadow-sm rounded-4 p-4 bg-white h-100">
            <h5 class="fw-bold text-navy mb-3"><i class="bi bi-receipt text-primary me-2"></i>My Payment Receipts History</h5>
            <div class="table-responsive">
              <table class="table table-hover align-middle small mb-0">
                <thead class="table-light">
                  <tr>
                    <th>Receipt #</th>
                    <th>Amount</th>
                    <th>Method</th>
                    <th>Date</th>
                    <th>Status</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if (empty($studentPayments)): ?>
                    <tr><td colspan="5" class="text-center text-muted py-3">No payments recorded.</td></tr>
                  <?php else: ?>
                    <?php foreach ($studentPayments as $pay): ?>
                      <tr>
                        <td><code><?php echo htmlspecialchars($pay['receipt_no']); ?></code></td>
                        <td class="fw-bold text-success">₹<?php echo number_format($pay['amount']); ?></td>
                        <td><?php echo htmlspecialchars($pay['payment_method']); ?></td>
                        <td><?php echo htmlspecialchars($pay['payment_date']); ?></td>
                        <td><span class="badge bg-success"><?php echo htmlspecialchars($pay['status']); ?></span></td>
                      </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>

      <!-- MODAL: ONLINE PAYMENT -->
      <div class="modal fade" id="modalPayFee" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
          <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header bg-navy text-white p-4">
              <h5 class="modal-title fw-bold"><i class="bi bi-shield-check me-2"></i>Online Hostel Fee Gateway</h5>
              <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="fees.php">
              <input type="hidden" name="action" value="pay_fee">
              <div class="modal-body p-4">
                <div class="p-3 bg-light rounded-3 mb-3">
                  <span class="text-muted small d-block">Outstanding Balance Due:</span>
                  <h3 class="fw-bold text-danger mb-0">₹<?php echo number_format($studentFee['due_amount']); ?></h3>
                </div>

                <div class="mb-3">
                  <label class="form-label fw-bold text-navy small">Payment Amount (₹) *</label>
                  <input type="number" name="amount" class="form-control form-control-lg fw-bold" min="500" max="<?php echo $studentFee['due_amount']; ?>" value="<?php echo $studentFee['due_amount']; ?>" required>
                </div>

                <div class="mb-3">
                  <label class="form-label fw-bold text-navy small">Payment Method *</label>
                  <select name="payment_method" class="form-select" required>
                    <option value="UPI">⚡ UPI / QR (GPay, PhonePe, Paytm)</option>
                    <option value="Net Banking">🏦 Net Banking (SBI, HDFC, ICICI, BoM)</option>
                    <option value="Debit Card">💳 Debit / Credit Card</option>
                  </select>
                </div>
              </div>
              <div class="modal-footer p-3 bg-light">
                <button type="button" class="btn btn-secondary rounded-pill" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-success rounded-pill px-4 fw-bold">Confirm &amp; Generate Official Receipt</button>
              </div>
            </form>
          </div>
        </div>
      </div>
    <?php endif; ?>

    <!-- ADMIN VIEW: FEE MASTER DASHBOARD -->
    <?php if ($isAdmin): ?>
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
          <h3 class="fw-bold text-navy mb-1"><i class="bi bi-cash-coin text-primary me-2"></i>Hostel Fee Collection &amp; Defaulters Control</h3>
          <p class="text-muted small mb-0">Track all resident fee payments, monitor pending balances, and record office collections</p>
        </div>
        <div class="d-flex gap-3">
          <div class="p-3 bg-white rounded-3 shadow-sm text-center">
            <span class="text-muted small d-block">Total Fees Collected</span>
            <h4 class="fw-bold text-success mb-0">₹<?php echo number_format($totalCollection / 100000, 2); ?> Lakh</h4>
          </div>
          <div class="p-3 bg-white rounded-3 shadow-sm text-center">
            <span class="text-muted small d-block">Pending Dues Balance</span>
            <h4 class="fw-bold text-danger mb-0">₹<?php echo number_format($totalPending / 1000, 0); ?>K Due</h4>
          </div>
        </div>
      </div>

      <div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4">
        <div class="table-responsive">
          <table class="table table-hover align-middle small mb-0">
            <thead class="table-light">
              <tr>
                <th>Student Code</th>
                <th>Resident Name</th>
                <th>Room No</th>
                <th>Total Fee</th>
                <th>Paid Amount</th>
                <th>Outstanding Due</th>
                <th>Parent Contact</th>
                <th>Status</th>
                <th class="text-end">Action</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($allFees as $f): 
                $isPaid = ($f['payment_status'] === 'Paid' || $f['due_amount'] <= 0);
              ?>
                <tr>
                  <td><strong><?php echo htmlspecialchars($f['student_code']); ?></strong></td>
                  <td><strong><?php echo htmlspecialchars($f['student_name']); ?></strong></td>
                  <td><span class="badge bg-primary">Room <?php echo htmlspecialchars($f['room_number']); ?></span></td>
                  <td>₹<?php echo number_format($f['total_fee']); ?></td>
                  <td class="text-success fw-bold">₹<?php echo number_format($f['paid_amount']); ?></td>
                  <td class="<?php echo $f['due_amount'] > 0 ? 'text-danger fw-bold' : 'text-muted'; ?>">
                    ₹<?php echo number_format($f['due_amount']); ?>
                  </td>
                  <td><a href="tel:<?php echo htmlspecialchars($f['parent_mobile']); ?>" class="text-muted text-decoration-none"><?php echo htmlspecialchars($f['parent_mobile']); ?></a></td>
                  <td>
                    <span class="badge <?php echo $isPaid ? 'bg-success' : 'bg-danger'; ?>">
                      <?php echo htmlspecialchars($f['payment_status']); ?>
                    </span>
                  </td>
                  <td class="text-end">
                    <?php if (!$isPaid): ?>
                      <form method="POST" action="fees.php" class="d-inline">
                        <input type="hidden" name="action" value="mark_paid">
                        <input type="hidden" name="fee_id" value="<?php echo $f['id']; ?>">
                        <button type="submit" class="btn btn-outline-success btn-sm rounded-pill">Mark Paid</button>
                      </form>
                    <?php else: ?>
                      <span class="text-success small fw-bold">Cleared</span>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    <?php endif; ?>

  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
  <script src="script.js"></script>
</body>
</html>
