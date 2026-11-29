<?php
/**
 * AJMVPS CENTRAL HOSTEL MANAGEMENT SYSTEM
 * User & Administrator Profile Management (profile.php)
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
$flashSuccess = '';
$flashError = '';

// Handle Student Profile Update
if ($isStudent && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $studentId = $_SESSION['student_user_id'] ?? 0;
    $action = $_POST['action'] ?? '';

    if ($action === 'update_profile') {
        $mobile = trim($_POST['mobile_number'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $bloodGroup = trim($_POST['blood_group'] ?? '');
        $guardianName = trim($_POST['guardian_name'] ?? '');
        $guardianPhone = trim($_POST['guardian_phone'] ?? '');
        $address = trim($_POST['address'] ?? '');

        try {
            $stmt = $pdo->prepare("UPDATE `students` SET `mobile_number` = ?, `email` = ?, `blood_group` = ?, `guardian_name` = ?, `guardian_phone` = ?, `address` = ? WHERE `id` = ?");
            $stmt->execute([$mobile, $email, $bloodGroup, $guardianName, $guardianPhone, $address, $studentId]);
            $_SESSION['student_name'] = $_POST['full_name_ro'] ?? $_SESSION['student_name'];
            $flashSuccess = "Profile details updated successfully!";
        } catch (PDOException $e) {
            $flashError = "Update failed: " . $e->getMessage();
        }
    }

    if ($action === 'change_password') {
        $currentPass = $_POST['current_password'] ?? '';
        $newPass = $_POST['new_password'] ?? '';
        $confirmPass = $_POST['confirm_password'] ?? '';

        if (empty($newPass) || strlen($newPass) < 4) {
            $flashError = "New password must be at least 4 characters long.";
        } elseif ($newPass !== $confirmPass) {
            $flashError = "New password and confirmation do not match.";
        } else {
            $stmt = $pdo->prepare("SELECT `password` FROM `students` WHERE `id` = ?");
            $stmt->execute([$studentId]);
            $hash = $stmt->fetchColumn();

            if ($hash && password_verify($currentPass, $hash)) {
                $newHash = password_hash($newPass, PASSWORD_DEFAULT);
                $upStmt = $pdo->prepare("UPDATE `students` SET `password` = ? WHERE `id` = ?");
                $upStmt->execute([$newHash, $studentId]);
                $flashSuccess = "Password updated successfully!";
            } else {
                $flashError = "Current password is incorrect.";
            }
        }
    }
}

// Handle Admin Profile Update
if ($isAdmin && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $adminId = $_SESSION['admin_user_id'] ?? 0;
    $action = $_POST['action'] ?? '';

    if ($action === 'update_profile') {
        $fullName = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');

        try {
            $stmt = $pdo->prepare("UPDATE `admins` SET `full_name` = ?, `email` = ?, `phone` = ? WHERE `id` = ?");
            $stmt->execute([$fullName, $email, $phone, $adminId]);
            $_SESSION['admin_name'] = $fullName;
            $flashSuccess = "Administrator profile updated successfully!";
        } catch (PDOException $e) {
            $flashError = "Update failed: " . $e->getMessage();
        }
    }

    if ($action === 'change_password') {
        $currentPass = $_POST['current_password'] ?? '';
        $newPass = $_POST['new_password'] ?? '';
        $confirmPass = $_POST['confirm_password'] ?? '';

        if (empty($newPass) || strlen($newPass) < 6) {
            $flashError = "New password must be at least 6 characters long.";
        } elseif ($newPass !== $confirmPass) {
            $flashError = "New password and confirmation do not match.";
        } else {
            $stmt = $pdo->prepare("SELECT `password` FROM `admins` WHERE `id` = ?");
            $stmt->execute([$adminId]);
            $hash = $stmt->fetchColumn();

            if ($hash && password_verify($currentPass, $hash)) {
                $newHash = password_hash($newPass, PASSWORD_DEFAULT);
                $upStmt = $pdo->prepare("UPDATE `admins` SET `password` = ? WHERE `id` = ?");
                $upStmt->execute([$newHash, $adminId]);
                $flashSuccess = "Admin security credentials updated successfully!";
            } else {
                $flashError = "Current password is incorrect.";
            }
        }
    }
}

// Fetch current user data
if ($isStudent) {
    $stmt = $pdo->prepare("SELECT * FROM `students` WHERE `id` = ?");
    $stmt->execute([$_SESSION['student_user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
} else {
    $stmt = $pdo->prepare("SELECT * FROM `admins` WHERE `id` = ?");
    $stmt->execute([$_SESSION['admin_user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile Settings | AJMVPS Central Hostel Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Noto+Sans+Devanagari:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body class="bg-light-surface">

    <!-- Top Navigation Header -->
    <header class="top-nav shadow-sm bg-navy text-white sticky-top">
        <div class="container-fluid px-4 py-2 d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center gap-3">
                <img src="assets/logo.png" alt="AJMVPS Logo" class="brand-logo shadow-sm rounded-circle" style="width: 52px; height: 52px; object-fit: contain; background: #fff; padding: 2px;">
                <div>
                    <div class="marathi-sub text-warning fw-semibold font-devanagari small">अहमदनगर जिल्हा मराठा विद्या प्रसारक समाज, अहमदनगर</div>
                    <div class="h5 mb-0 fw-bold tracking-wide">AJMVPS CENTRAL HOSTEL SYSTEM</div>
                </div>
            </div>
            <div class="d-flex align-items-center gap-3">
                <span class="badge bg-primary px-3 py-2 rounded-pill">
                    <i class="fa fa-user-shield me-1"></i> <?= $isAdmin ? 'Admin Portal' : 'Student Portal' ?>
                </span>
                <a href="<?= $isAdmin ? 'admin-dashboard.php' : 'student-dashboard.php' ?>" class="btn btn-outline-light btn-sm rounded-pill px-3">
                    <i class="fa fa-arrow-left me-1"></i> Back to Dashboard
                </a>
                <a href="logout.php" class="btn btn-danger btn-sm rounded-pill px-3">
                    <i class="fa fa-sign-out-alt me-1"></i> Logout
                </a>
            </div>
        </div>
    </header>

    <div class="container py-4">

        <!-- Breadcrumb & Back -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h3 class="fw-bold text-navy mb-1"><i class="fa fa-id-card text-primary me-2"></i> Account & Profile Settings</h3>
                <p class="text-muted mb-0">View registered records, update contact details, and manage password security.</p>
            </div>
            <div class="btn-group">
                <a href="rooms.php" class="btn btn-outline-secondary btn-sm"><i class="fa fa-bed me-1"></i> Rooms</a>
                <a href="attendance.php" class="btn btn-outline-secondary btn-sm"><i class="fa fa-calendar-check me-1"></i> Attendance</a>
                <a href="mess.php" class="btn btn-outline-secondary btn-sm"><i class="fa fa-utensils me-1"></i> Mess</a>
                <a href="fees.php" class="btn btn-outline-secondary btn-sm"><i class="fa fa-wallet me-1"></i> Fees</a>
                <a href="complaints.php" class="btn btn-outline-secondary btn-sm"><i class="fa fa-exclamation-triangle me-1"></i> Complaints</a>
            </div>
        </div>

        <?php if ($flashSuccess): ?>
            <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
                <i class="fa fa-check-circle me-2"></i> <?= htmlspecialchars($flashSuccess) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($flashError): ?>
            <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
                <i class="fa fa-exclamation-circle me-2"></i> <?= htmlspecialchars($flashError) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($isStudent): ?>
        <!-- ================= STUDENT PROFILE VIEW ================= -->
        <div class="row g-4">
            <!-- Left Column: Identity Card -->
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm rounded-4 text-center p-4 bg-white">
                    <div class="position-relative d-inline-block mx-auto mb-3">
                        <img src="<?= htmlspecialchars($user['photo_url'] ?: 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&w=400&q=80') ?>" 
                             alt="Student Avatar" 
                             class="rounded-circle shadow border border-3 border-primary" 
                             style="width: 130px; height: 130px; object-fit: cover;">
                        <span class="position-absolute bottom-0 end-0 bg-success border border-white border-2 rounded-circle p-2" title="Active Resident"></span>
                    </div>

                    <h4 class="fw-bold text-navy mb-1"><?= htmlspecialchars($user['full_name']) ?></h4>
                    <p class="text-muted small mb-2"><i class="fa fa-graduation-cap me-1"></i> <?= htmlspecialchars($user['course'] . ' (' . $user['year'] . ')') ?></p>
                    
                    <div class="badge bg-navy px-3 py-2 rounded-pill fs-6 mb-3">
                        <i class="fa fa-door-open text-warning me-1"></i> Room <?= htmlspecialchars($user['room_number'] ?? 'Unallocated') ?>
                    </div>

                    <hr class="text-muted my-3">

                    <div class="text-start small">
                        <div class="d-flex justify-content-between py-1 border-bottom">
                            <span class="text-muted"><i class="fa fa-id-badge me-2 text-primary"></i>Student ID:</span>
                            <span class="fw-bold font-monospace"><?= htmlspecialchars($user['student_id']) ?></span>
                        </div>
                        <div class="d-flex justify-content-between py-1 border-bottom">
                            <span class="text-muted"><i class="fa fa-tint me-2 text-danger"></i>Blood Group:</span>
                            <span class="fw-bold text-danger"><?= htmlspecialchars($user['blood_group'] ?: 'Not Specified') ?></span>
                        </div>
                        <div class="d-flex justify-content-between py-1 border-bottom">
                            <span class="text-muted"><i class="fa fa-venus-mars me-2 text-info"></i>Gender:</span>
                            <span class="fw-semibold"><?= htmlspecialchars($user['gender'] ?: 'Male') ?></span>
                        </div>
                        <div class="d-flex justify-content-between py-1 border-bottom">
                            <span class="text-muted"><i class="fa fa-calendar-alt me-2 text-secondary"></i>Admission Date:</span>
                            <span class="fw-semibold"><?= htmlspecialchars($user['admission_date'] ?: '2024-07-01') ?></span>
                        </div>
                        <div class="d-flex justify-content-between py-1">
                            <span class="text-muted"><i class="fa fa-user-shield me-2 text-success"></i>Status:</span>
                            <span class="badge bg-success-subtle text-success border border-success"><?= htmlspecialchars($user['status'] ?: 'Active') ?></span>
                        </div>
                    </div>
                </div>

                <!-- Hostel Details Box -->
                <div class="card border-0 shadow-sm rounded-4 mt-4 p-4 bg-navy text-white">
                    <h6 class="fw-bold text-warning mb-3"><i class="fa fa-hotel me-2"></i> Hostel Allotment Info</h6>
                    <p class="small text-light mb-2"><strong>Hostel:</strong> AJMVPS Central Boys Hostel</p>
                    <p class="small text-light mb-2"><strong>Campus:</strong> Lal Taki Road, Ahmednagar</p>
                    <p class="small text-light mb-2"><strong>Chief Warden Office:</strong> +91 94222 12345</p>
                    <p class="small text-light mb-0"><strong>Emergency Helpline:</strong> 0241-2324567</p>
                </div>
            </div>

            <!-- Right Column: Edit Profile & Password -->
            <div class="col-lg-8">
                <!-- Contact & Guardian Details Card -->
                <div class="card border-0 shadow-sm rounded-4 bg-white p-4 mb-4">
                    <h5 class="fw-bold text-navy mb-3"><i class="fa fa-user-edit text-primary me-2"></i> Update Contact & Emergency Details</h5>
                    <form method="POST" action="profile.php">
                        <input type="hidden" name="action" value="update_profile">
                        <input type="hidden" name="full_name_ro" value="<?= htmlspecialchars($user['full_name']) ?>">

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold text-muted">Full Name (Official Record)</label>
                                <input type="text" class="form-control bg-light" value="<?= htmlspecialchars($user['full_name']) ?>" readonly>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold text-muted">Student ID</label>
                                <input type="text" class="form-control bg-light font-monospace" value="<?= htmlspecialchars($user['student_id']) ?>" readonly>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold text-muted">Mobile Number</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fa fa-phone"></i></span>
                                    <input type="text" name="mobile_number" class="form-control" value="<?= htmlspecialchars($user['mobile_number']) ?>" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold text-muted">Email Address</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fa fa-envelope"></i></span>
                                    <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($user['email']) ?>" required>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold text-muted">Blood Group</label>
                                <select name="blood_group" class="form-select">
                                    <option value="">Select Group</option>
                                    <?php foreach (['A+', 'A-', 'B+', 'B-', 'O+', 'O-', 'AB+', 'AB-'] as $bg): ?>
                                        <option value="<?= $bg ?>" <?= ($user['blood_group'] === $bg) ? 'selected' : '' ?>><?= $bg ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold text-muted">Guardian / Parent Name</label>
                                <input type="text" name="guardian_name" class="form-control" value="<?= htmlspecialchars($user['guardian_name'] ?? '') ?>" placeholder="e.g. Ramesh Patil">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold text-muted">Guardian Phone</label>
                                <input type="text" name="guardian_phone" class="form-control" value="<?= htmlspecialchars($user['guardian_phone'] ?? '') ?>" placeholder="e.g. 9822000000">
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold text-muted">Permanent Home Address</label>
                                <textarea name="address" class="form-control" rows="2" placeholder="Full residential address"><?= htmlspecialchars($user['address'] ?? '') ?></textarea>
                            </div>
                        </div>

                        <div class="mt-4 text-end">
                            <button type="submit" class="btn btn-navy px-4 rounded-pill">
                                <i class="fa fa-save me-1"></i> Save Changes
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Password Change Card -->
                <div class="card border-0 shadow-sm rounded-4 bg-white p-4">
                    <h5 class="fw-bold text-navy mb-3"><i class="fa fa-lock text-warning me-2"></i> Change Account Password</h5>
                    <form method="POST" action="profile.php">
                        <input type="hidden" name="action" value="change_password">

                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold text-muted">Current Password</label>
                                <input type="password" name="current_password" class="form-control" placeholder="••••••••" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold text-muted">New Password</label>
                                <input type="password" name="new_password" class="form-control" placeholder="Min. 4 characters" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold text-muted">Confirm New Password</label>
                                <input type="password" name="confirm_password" class="form-control" placeholder="Repeat new password" required>
                            </div>
                        </div>

                        <div class="mt-4 text-end">
                            <button type="submit" class="btn btn-outline-primary px-4 rounded-pill">
                                <i class="fa fa-key me-1"></i> Update Password
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <?php else: ?>
        <!-- ================= ADMIN PROFILE VIEW ================= -->
        <div class="row g-4">
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm rounded-4 text-center p-4 bg-white">
                    <div class="position-relative d-inline-block mx-auto mb-3">
                        <div class="rounded-circle bg-navy text-white d-flex align-items-center justify-content-center shadow" style="width: 130px; height: 130px; font-size: 3.5rem;">
                            <i class="fa fa-user-tie"></i>
                        </div>
                        <span class="position-absolute bottom-0 end-0 bg-warning border border-white border-2 rounded-circle p-2" title="Hostel Administration"></span>
                    </div>

                    <h4 class="fw-bold text-navy mb-1"><?= htmlspecialchars($user['full_name'] ?? 'Chief Warden') ?></h4>
                    <p class="text-muted small mb-2"><i class="fa fa-shield-alt text-primary me-1"></i> <?= htmlspecialchars($user['designation'] ?? 'Hostel Rector / Admin') ?></p>

                    <div class="badge bg-navy px-3 py-2 rounded-pill fs-6 mb-3">
                        <i class="fa fa-crown text-warning me-1"></i> Master Admin Access
                    </div>

                    <hr class="text-muted my-3">

                    <div class="text-start small">
                        <div class="d-flex justify-content-between py-1 border-bottom">
                            <span class="text-muted"><i class="fa fa-user me-2 text-primary"></i>Username:</span>
                            <span class="fw-bold font-monospace"><?= htmlspecialchars($user['username']) ?></span>
                        </div>
                        <div class="d-flex justify-content-between py-1 border-bottom">
                            <span class="text-muted"><i class="fa fa-envelope me-2 text-info"></i>Email:</span>
                            <span class="fw-semibold"><?= htmlspecialchars($user['email'] ?? 'warden@ajmvps.edu.in') ?></span>
                        </div>
                        <div class="d-flex justify-content-between py-1 border-bottom">
                            <span class="text-muted"><i class="fa fa-phone me-2 text-success"></i>Phone:</span>
                            <span class="fw-semibold"><?= htmlspecialchars($user['phone'] ?? '+91 94222 12345') ?></span>
                        </div>
                        <div class="d-flex justify-content-between py-1">
                            <span class="text-muted"><i class="fa fa-building me-2 text-warning"></i>Institution:</span>
                            <span class="fw-semibold">AJMVPS Ahmednagar</span>
                        </div>
                    </div>
                </div>

                <div class="card border-0 shadow-sm rounded-4 mt-4 p-4 bg-navy text-white">
                    <h6 class="fw-bold text-warning mb-3"><i class="fa fa-info-circle me-2"></i> Administrative Authority</h6>
                    <p class="small text-light mb-2">• Complete control over student records and room allocations.</p>
                    <p class="small text-light mb-2">• Authority to approve fees, resolve complaints, and post circulars.</p>
                    <p class="small text-light mb-0">• Data backup and database integrity management.</p>
                </div>
            </div>

            <div class="col-lg-8">
                <!-- Admin Info Card -->
                <div class="card border-0 shadow-sm rounded-4 bg-white p-4 mb-4">
                    <h5 class="fw-bold text-navy mb-3"><i class="fa fa-user-cog text-primary me-2"></i> Administrator Contact Information</h5>
                    <form method="POST" action="profile.php">
                        <input type="hidden" name="action" value="update_profile">

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold text-muted">Admin Username</label>
                                <input type="text" class="form-control bg-light font-monospace" value="<?= htmlspecialchars($user['username']) ?>" readonly>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold text-muted">Full Name & Title</label>
                                <input type="text" name="full_name" class="form-control" value="<?= htmlspecialchars($user['full_name'] ?? 'Prof. S. R. Deshmukh') ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold text-muted">Official Email</label>
                                <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($user['email'] ?? 'warden@ajmvps.edu.in') ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold text-muted">Official Mobile Number</label>
                                <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($user['phone'] ?? '+91 94222 12345') ?>" required>
                            </div>
                        </div>

                        <div class="mt-4 text-end">
                            <button type="submit" class="btn btn-navy px-4 rounded-pill">
                                <i class="fa fa-save me-1"></i> Update Administrator Details
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Admin Password Change Card -->
                <div class="card border-0 shadow-sm rounded-4 bg-white p-4">
                    <h5 class="fw-bold text-navy mb-3"><i class="fa fa-key text-warning me-2"></i> Change Master Admin Password</h5>
                    <form method="POST" action="profile.php">
                        <input type="hidden" name="action" value="change_password">

                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold text-muted">Current Admin Password</label>
                                <input type="password" name="current_password" class="form-control" placeholder="••••••••" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold text-muted">New Admin Password</label>
                                <input type="password" name="new_password" class="form-control" placeholder="Min. 6 characters" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold text-muted">Confirm New Password</label>
                                <input type="password" name="confirm_password" class="form-control" placeholder="Repeat new password" required>
                            </div>
                        </div>

                        <div class="mt-4 text-end">
                            <button type="submit" class="btn btn-outline-danger px-4 rounded-pill">
                                <i class="fa fa-shield-alt me-1"></i> Update Security Credentials
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <?php endif; ?>

    </div>

    <!-- Footer -->
    <footer class="bg-navy text-white text-center py-4 mt-5">
        <div class="container">
            <p class="mb-1 font-devanagari">॥ तेजो ऽ सि तेजो मे देहि ॥</p>
            <p class="small text-light mb-0">© <?= date('Y') ?> Ahmednagar Jilha Maratha Vidya Prasarak Samaj, Ahmednagar. All Rights Reserved.</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="script.js"></script>
</body>
</html>
