<?php
/**
 * AJMVPS CENTRAL HOSTEL MANAGEMENT SYSTEM
 * Organization: अहमदनगर जिल्हा मराठा विद्या प्रसारक समाज, अहमदनगर
 * Database Connection & Auto-Setup (database.php)
 */

if (!defined('DB_HOST')) define('DB_HOST', '127.0.0.1');
if (!defined('DB_NAME')) define('DB_NAME', 'hostel_management');
if (!defined('DB_USER')) define('DB_USER', 'root');
if (!defined('DB_PASS')) define('DB_PASS', '');
if (!defined('DB_PORT')) define('DB_PORT', 3306);

function getDB() {
    static $conn = null;
    if ($conn !== null) {
        return $conn;
    }

    try {
        // Connect to MySQL server
        $conn = new PDO("mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]);

        // Auto initialize tables and data
        initAppTables($conn);

        return $conn;
    } catch (PDOException $e) {
        // Try creating database first if not exists
        try {
            $tmp = new PDO("mysql:host=" . DB_HOST . ";port=" . DB_PORT, DB_USER, DB_PASS);
            $tmp->exec("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            
            $conn = new PDO("mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
            ]);
            initAppTables($conn);
            return $conn;
        } catch (Exception $ex) {
            die("<div style='font-family:Segoe UI,sans-serif; max-width:600px; margin:50px auto; padding:25px; background:#fff1f2; border:1px solid #e11d48; border-radius:10px;'>
                <h3 style='color:#be123c; margin-top:0;'>Database Connection Error</h3>
                <p>Could not connect to MySQL server at <code>" . DB_HOST . "</code>.</p>
                <p><strong>Error:</strong> " . htmlspecialchars($ex->getMessage()) . "</p>
                <p>Please make sure MySQL is running in XAMPP.</p>
            </div>");
        }
    }
}

function initAppTables($pdo) {
    // 1. Admins
    $pdo->exec("CREATE TABLE IF NOT EXISTS `admins` (
      `id` INT AUTO_INCREMENT PRIMARY KEY,
      `username` VARCHAR(50) UNIQUE NOT NULL,
      `email` VARCHAR(100) UNIQUE NOT NULL,
      `password` VARCHAR(255) NOT NULL,
      `full_name` VARCHAR(100) NOT NULL,
      `phone` VARCHAR(20),
      `role` VARCHAR(50) DEFAULT 'Chief Warden',
      `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // 2. Rooms
    $pdo->exec("CREATE TABLE IF NOT EXISTS `rooms` (
      `id` INT AUTO_INCREMENT PRIMARY KEY,
      `room_number` VARCHAR(20) UNIQUE NOT NULL,
      `block_name` VARCHAR(50) NOT NULL,
      `floor` VARCHAR(20) NOT NULL,
      `capacity` INT NOT NULL DEFAULT 2,
      `occupied_beds` INT NOT NULL DEFAULT 0,
      `room_type` VARCHAR(50) NOT NULL DEFAULT 'Double Sharing AC',
      `status` ENUM('Available', 'Full', 'Maintenance') DEFAULT 'Available',
      `monthly_rent` INT NOT NULL DEFAULT 4000,
      `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // 3. Students
    $pdo->exec("CREATE TABLE IF NOT EXISTS `students` (
      `id` INT AUTO_INCREMENT PRIMARY KEY,
      `student_id` VARCHAR(50) UNIQUE NOT NULL,
      `name` VARCHAR(100) NOT NULL,
      `email` VARCHAR(100) UNIQUE NOT NULL,
      `password` VARCHAR(255) NOT NULL,
      `mobile` VARCHAR(20) NOT NULL,
      `parent_name` VARCHAR(100) NOT NULL,
      `parent_mobile` VARCHAR(20) NOT NULL,
      `course` VARCHAR(100) NOT NULL,
      `year_of_study` VARCHAR(20) NOT NULL,
      `gender` ENUM('Male', 'Female', 'Other') NOT NULL DEFAULT 'Male',
      `blood_group` VARCHAR(10) DEFAULT 'O+',
      `address` TEXT,
      `photo` VARCHAR(255) DEFAULT 'assets/avatar-default.png',
      `admission_date` DATE NOT NULL,
      `room_number` VARCHAR(20) NULL,
      `bed_number` VARCHAR(20) NULL,
      `status` ENUM('Active', 'Alumni', 'Suspended') DEFAULT 'Active',
      `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // 4. Room Allocations
    $pdo->exec("CREATE TABLE IF NOT EXISTS `room_allocations` (
      `id` INT AUTO_INCREMENT PRIMARY KEY,
      `student_id` INT NOT NULL,
      `room_id` INT NOT NULL,
      `room_number` VARCHAR(20) NOT NULL,
      `bed_number` VARCHAR(20) NOT NULL,
      `allocation_date` DATE NOT NULL,
      `checkout_date` DATE NULL,
      `status` ENUM('Allocated', 'Vacated') DEFAULT 'Allocated',
      `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE,
      FOREIGN KEY (`room_id`) REFERENCES `rooms`(`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // 5. Attendance
    $pdo->exec("CREATE TABLE IF NOT EXISTS `attendance` (
      `id` INT AUTO_INCREMENT PRIMARY KEY,
      `student_id` INT NOT NULL,
      `room_number` VARCHAR(20) NOT NULL,
      `attendance_date` DATE NOT NULL,
      `status` ENUM('Present', 'Absent', 'On Leave', 'Late') DEFAULT 'Present',
      `remarks` VARCHAR(255) NULL,
      `marked_by` VARCHAR(50) DEFAULT 'Warden',
      `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // 6. Mess
    $pdo->exec("CREATE TABLE IF NOT EXISTS `mess` (
      `id` INT AUTO_INCREMENT PRIMARY KEY,
      `day_of_week` ENUM('Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday') UNIQUE NOT NULL,
      `breakfast` TEXT NOT NULL,
      `lunch` TEXT NOT NULL,
      `snacks` TEXT NOT NULL,
      `dinner` TEXT NOT NULL,
      `mess_timings` VARCHAR(255) DEFAULT 'B: 7:30-9:30 AM | L: 12:30-2:30 PM | S: 5:00-6:30 PM | D: 8:00-10:00 PM',
      `monthly_mess_fee` INT NOT NULL DEFAULT 3500,
      `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // 7. Fees
    $pdo->exec("CREATE TABLE IF NOT EXISTS `fees` (
      `id` INT AUTO_INCREMENT PRIMARY KEY,
      `student_id` INT NOT NULL,
      `room_number` VARCHAR(20) NOT NULL,
      `academic_year` VARCHAR(20) NOT NULL DEFAULT '2024-2025',
      `hostel_fee` INT NOT NULL DEFAULT 45000,
      `mess_fee` INT NOT NULL DEFAULT 35000,
      `total_fee` INT NOT NULL DEFAULT 80000,
      `paid_amount` INT NOT NULL DEFAULT 50000,
      `due_amount` INT NOT NULL DEFAULT 30000,
      `payment_status` ENUM('Paid', 'Pending', 'Overdue') DEFAULT 'Pending',
      `due_date` DATE NOT NULL,
      `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // 8. Payments
    $pdo->exec("CREATE TABLE IF NOT EXISTS `payments` (
      `id` INT AUTO_INCREMENT PRIMARY KEY,
      `student_id` INT NOT NULL,
      `fee_id` INT NULL,
      `receipt_no` VARCHAR(50) UNIQUE NOT NULL,
      `amount` INT NOT NULL,
      `payment_type` ENUM('Hostel Fee', 'Mess Fee', 'Security Deposit', 'Full Payment') DEFAULT 'Hostel Fee',
      `payment_method` ENUM('UPI', 'Net Banking', 'Debit Card', 'Credit Card', 'Cash') DEFAULT 'UPI',
      `transaction_id` VARCHAR(100) NOT NULL,
      `payment_date` DATE NOT NULL,
      `status` ENUM('Success', 'Pending', 'Failed') DEFAULT 'Success',
      `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // 9. Complaints
    $pdo->exec("CREATE TABLE IF NOT EXISTS `complaints` (
      `id` INT AUTO_INCREMENT PRIMARY KEY,
      `student_id` INT NOT NULL,
      `student_name` VARCHAR(100) NOT NULL,
      `room_number` VARCHAR(20) NOT NULL,
      `category` ENUM('Electrical', 'Plumbing', 'Wi-Fi / Internet', 'Carpentry', 'Cleaning / Washroom', 'Mess / Food', 'Other') NOT NULL,
      `subject` VARCHAR(150) NOT NULL,
      `description` TEXT NOT NULL,
      `priority` ENUM('Normal', 'Urgent', 'Emergency') DEFAULT 'Normal',
      `status` ENUM('Pending', 'In Progress', 'Resolved', 'Rejected') DEFAULT 'Pending',
      `warden_remarks` TEXT NULL,
      `filed_date` DATE NOT NULL,
      `resolved_date` DATE NULL,
      `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // 10. Notices
    $pdo->exec("CREATE TABLE IF NOT EXISTS `notices` (
      `id` INT AUTO_INCREMENT PRIMARY KEY,
      `title` VARCHAR(200) NOT NULL,
      `category` VARCHAR(50) DEFAULT 'General',
      `priority` ENUM('Normal', 'Important', 'High Alert') DEFAULT 'Normal',
      `content` TEXT NOT NULL,
      `posted_by` VARCHAR(100) DEFAULT 'Chief Warden Office',
      `posted_date` DATE NOT NULL,
      `expiry_date` DATE NULL,
      `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // Seed master initial records
    seedMasterData($pdo);
}

function seedMasterData($pdo) {
    // 1. Admin
    $adminCount = $pdo->query("SELECT COUNT(*) FROM `admins`")->fetchColumn();
    if ($adminCount == 0) {
        $stmt = $pdo->prepare("INSERT INTO `admins` (`username`, `email`, `password`, `full_name`, `phone`, `role`) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            'admin',
            'admin@ajmvps.edu',
            password_hash('admin123', PASSWORD_BCRYPT),
            'Prof. S. R. Deshmukh',
            '+91 98220 12345',
            'Chief Warden'
        ]);
    }

    // 2. Rooms
    $roomCount = $pdo->query("SELECT COUNT(*) FROM `rooms`")->fetchColumn();
    if ($roomCount == 0) {
        $rooms = [
            ['101', 'Shivaji Boys Wing', '1st Floor', 2, 2, 'Double Sharing AC', 'Full', 4500],
            ['102', 'Shivaji Boys Wing', '1st Floor', 2, 2, 'Double Sharing AC', 'Full', 4500],
            ['103', 'Shivaji Boys Wing', '1st Floor', 3, 2, 'Triple Sharing Non-AC', 'Available', 3500],
            ['104', 'Shivaji Boys Wing', '1st Floor', 3, 1, 'Triple Sharing Non-AC', 'Available', 3500],
            ['201', 'Jijau Girls Wing', '2nd Floor', 2, 2, 'Double Sharing AC', 'Full', 4500],
            ['202', 'Jijau Girls Wing', '2nd Floor', 2, 2, 'Double Sharing AC', 'Full', 4500],
            ['203', 'Jijau Girls Wing', '2nd Floor', 3, 2, 'Triple Sharing Non-AC', 'Available', 3500],
            ['204', 'Jijau Girls Wing', '2nd Floor', 2, 1, 'Double Sharing Non-AC', 'Available', 3800],
            ['301', 'Sahyadri PG Wing', '3rd Floor', 2, 1, 'Double Sharing AC', 'Available', 5000],
            ['302', 'Sahyadri PG Wing', '3rd Floor', 2, 0, 'Double Sharing AC', 'Available', 5000]
        ];
        $stmt = $pdo->prepare("INSERT INTO `rooms` (`room_number`, `block_name`, `floor`, `capacity`, `occupied_beds`, `room_type`, `status`, `monthly_rent`) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        foreach ($rooms as $r) {
            $stmt->execute($r);
        }
    }

    // 3. Students
    $stuCount = $pdo->query("SELECT COUNT(*) FROM `students`")->fetchColumn();
    if ($stuCount == 0) {
        $students = [
            ['STU101', 'Rohan Patil', 'rohan.patil@ajmvps.edu', password_hash('pass123', PASSWORD_BCRYPT), '+91 98221 23456', 'Balasaheb Patil', '+91 94220 98765', 'B.Sc. Computer Science', '3rd Year', 'Male', 'O+', 'Sangamner, Dist. Ahmednagar', '2024-08-10', '101', 'Bed A'],
            ['STU101B', 'Aditya Deshmukh', 'aditya.deshmukh@ajmvps.edu', password_hash('pass123', PASSWORD_BCRYPT), '+91 98224 56789', 'Vilas Deshmukh', '+91 94221 34567', 'B.Sc. Computer Science', '3rd Year', 'Male', 'B+', 'Rahuri, Dist. Ahmednagar', '2024-08-10', '101', 'Bed B'],
            ['STU102', 'Saurabh Pawar', 'saurabh.pawar@ajmvps.edu', password_hash('pass123', PASSWORD_BCRYPT), '+91 98230 11223', 'Sambhaji Pawar', '+91 94230 44556', 'B.Sc. Information Tech', '2nd Year', 'Male', 'A+', 'Shrirampur, Dist. Ahmednagar', '2024-08-12', '102', 'Bed A'],
            ['STU102B', 'Aniket Gaikwad', 'aniket.gaikwad@ajmvps.edu', password_hash('pass123', PASSWORD_BCRYPT), '+91 98235 66778', 'Dattatraya Gaikwad', '+91 94235 88990', 'B.Sc. Computer Science', '2nd Year', 'Male', 'AB+', 'Shevgaon, Dist. Ahmednagar', '2024-08-12', '102', 'Bed B'],
            ['STU103', 'Pratik Shinde', 'pratik.shinde@ajmvps.edu', password_hash('pass123', PASSWORD_BCRYPT), '+91 98212 99887', 'Ashok Shinde', '+91 94212 66554', 'B.Sc. Electronics', '1st Year', 'Male', 'O+', 'Parner, Dist. Ahmednagar', '2024-08-15', '103', 'Bed A'],
            ['STU103B', 'Omkar Kadam', 'omkar.kadam@ajmvps.edu', password_hash('pass123', PASSWORD_BCRYPT), '+91 98219 44332', 'Ramesh Kadam', '+91 94219 11223', 'B.Sc. Electronics', '1st Year', 'Male', 'B+', 'Nevasa, Dist. Ahmednagar', '2024-08-15', '103', 'Bed B'],
            ['STU201', 'Sneha Shinde', 'sneha.shinde@ajmvps.edu', password_hash('pass123', PASSWORD_BCRYPT), '+91 97654 32100', 'Sudhakar Shinde', '+91 94222 11223', 'B.Sc. Computer Science', '3rd Year', 'Female', 'A+', 'Kopargaon, Dist. Ahmednagar', '2024-08-10', '201', 'Bed A'],
            ['STU201B', 'Pooja More', 'pooja.more@ajmvps.edu', password_hash('pass123', PASSWORD_BCRYPT), '+91 97651 88776', 'Pandurang More', '+91 94228 55443', 'B.Sc. Biotechnology', '3rd Year', 'Female', 'O+', 'Karjat, Dist. Ahmednagar', '2024-08-10', '201', 'Bed B'],
            ['STU202', 'Rutuja Jagtap', 'rutuja.jagtap@ajmvps.edu', password_hash('pass123', PASSWORD_BCRYPT), '+91 97659 44332', 'Babasaheb Jagtap', '+91 94229 88776', 'M.Sc. Computer Science', '1st Year', 'Female', 'B+', 'Jamkhed, Dist. Ahmednagar', '2024-08-16', '202', 'Bed A'],
            ['STU202B', 'Aishwarya Thorat', 'aishwarya.thorat@ajmvps.edu', password_hash('pass123', PASSWORD_BCRYPT), '+91 97652 33445', 'Bhausaheb Thorat', '+91 94225 66778', 'M.Sc. Computer Science', '1st Year', 'Female', 'O+', 'Akole, Dist. Ahmednagar', '2024-08-16', '202', 'Bed B'],
            ['STU204', 'Tanvi Kale', 'tanvi.kale@ajmvps.edu', password_hash('pass123', PASSWORD_BCRYPT), '+91 97658 11229', 'Kishor Kale', '+91 94226 77889', 'B.Sc. Mathematics', '3rd Year', 'Female', 'A+', 'Pathardi, Dist. Ahmednagar', '2024-08-11', '204', 'Bed A'],
            ['STU301', 'Digvijay Bhapkar', 'digvijay.b@ajmvps.edu', password_hash('pass123', PASSWORD_BCRYPT), '+91 98228 77665', 'Shivajirao Bhapkar', '+91 94227 44332', 'M.Sc. Physics', '2nd Year', 'Male', 'O+', 'Nagar City, Ahmednagar', '2024-08-05', '301', 'Bed A']
        ];

        $stmt = $pdo->prepare("INSERT INTO `students` (`student_id`, `name`, `email`, `password`, `mobile`, `parent_name`, `parent_mobile`, `course`, `year_of_study`, `gender`, `blood_group`, `address`, `admission_date`, `room_number`, `bed_number`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        foreach ($students as $s) {
            $stmt->execute($s);
        }

        // Room allocations
        $allocStmt = $pdo->prepare("INSERT INTO `room_allocations` (`student_id`, `room_id`, `room_number`, `bed_number`, `allocation_date`) VALUES (?, ?, ?, ?, ?)");
        $stus = $pdo->query("SELECT id, room_number, bed_number FROM `students`")->fetchAll();
        foreach ($stus as $stuRow) {
            $rId = $pdo->query("SELECT id FROM `rooms` WHERE room_number = '{$stuRow['room_number']}'")->fetchColumn();
            if ($rId) {
                $allocStmt->execute([$stuRow['id'], $rId, $stuRow['room_number'], $stuRow['bed_number'], '2024-08-10']);
            }
        }
    }

    // 4. Mess Menu
    $messCount = $pdo->query("SELECT COUNT(*) FROM `mess`")->fetchColumn();
    if ($messCount == 0) {
        $messDays = [
            ['Monday', 'Pohe, Boiled Sprouts, Tea / Milk', 'Chapati, Shev Bhaji, Dal Tadka, Jeera Rice, Salad', 'Upma with Chutney, Tea / Coffee', 'Bhakri, Pithla, Thecha, Varan Bhat, Buttermilk'],
            ['Tuesday', 'Idli Sambar, Coconut Chutney, Tea', 'Chapati, Paneer Masala, Moong Dal, Steamed Rice, Gulab Jamun', 'Fresh Banana, Biscuits, Tea', 'Roti, Matki Usal, Kadhi, Khichdi, Papad'],
            ['Wednesday', 'Misal Pav, Farsan, Cut Onion, Lemon, Tea', 'Chapati, Bhindi Masala, Mix Dal, Steamed Rice, Curd', 'Poha Chivda & Tea', 'Puri, Chole Masala, Veg Pulao, Boondi Raita, Kheer'],
            ['Thursday', 'Upma with Sambar, Tea / Milk', 'Roti, Aloo Gobi, Dal Fry, Jeera Rice, Papad', 'Batata Vada with Green Chutney, Tea', 'Chapati, Baingan Bharta, Varan Bhat, Buttermilk'],
            ['Friday', 'Medu Vada with Sambar & Chutney, Tea', 'Chapati, Soyabean Masala, Dal Makhani, Steamed Rice, Sweet Shira', 'Cream Roll / Biscuits, Tea', 'Bhakri, Methi Sabji, Kadhi Khichdi, Thecha'],
            ['Saturday', 'Sabudana Khichdi with Curd, Tea', 'Roti, Rajma Masala, Dal Fry, Steamed Rice, Salad', 'Sev Murmura, Tea', 'Chapati, Mixed Veg Kurma, Varan Bhat, Buttermilk'],
            ['Sunday', 'Aloo Paratha with Curd & Pickle, Tea', 'Puran Poli with Katachi Amti / Paneer Butter Masala, Roti, Veg Biryani, Shrikhand', 'Hot Samosa with Sweet Tamarind Chutney, Tea', 'Roti, Dal Fry, Jeera Rice, Ice Cream']
        ];
        $mStmt = $pdo->prepare("INSERT INTO `mess` (`day_of_week`, `breakfast`, `lunch`, `snacks`, `dinner`) VALUES (?, ?, ?, ?, ?)");
        foreach ($messDays as $m) {
            $mStmt->execute($m);
        }
    }

    // 5. Fees & Payments
    $feesCount = $pdo->query("SELECT COUNT(*) FROM `fees`")->fetchColumn();
    if ($feesCount == 0) {
        $stus = $pdo->query("SELECT id, room_number FROM `students`")->fetchAll();
        $fStmt = $pdo->prepare("INSERT INTO `fees` (`student_id`, `room_number`, `academic_year`, `hostel_fee`, `mess_fee`, `total_fee`, `paid_amount`, `due_amount`, `payment_status`, `due_date`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $pStmt = $pdo->prepare("INSERT INTO `payments` (`student_id`, `fee_id`, `receipt_no`, `amount`, `payment_type`, `payment_method`, `transaction_id`, `payment_date`, `status`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");

        foreach ($stus as $idx => $s) {
            $hostelFee = 45000;
            $messFee = 35000;
            $totalFee = $hostelFee + $messFee;
            $paid = ($idx % 2 == 0) ? $totalFee : 50000;
            $due = $totalFee - $paid;
            $status = ($due <= 0) ? 'Paid' : 'Pending';

            $fStmt->execute([$s['id'], $s['room_number'], '2024-2025', $hostelFee, $messFee, $totalFee, $paid, $due, $status, '2024-12-15']);
            $feeId = $pdo->lastInsertId();

            $rcptNo = 'RCPT-' . $s['room_number'] . '-' . rand(100, 999);
            $txId = 'TXN' . strtoupper(substr(md5(uniqid()), 0, 10));
            $pStmt->execute([$s['id'], $feeId, $rcptNo, $paid, 'Full Payment', 'UPI', $txId, '2024-08-15', 'Success']);
        }
    }

    // 6. Attendance (Recent 7 days sample)
    $attCount = $pdo->query("SELECT COUNT(*) FROM `attendance`")->fetchColumn();
    if ($attCount == 0) {
        $stus = $pdo->query("SELECT id, room_number FROM `students`")->fetchAll();
        $attStmt = $pdo->prepare("INSERT INTO `attendance` (`student_id`, `room_number`, `attendance_date`, `status`, `remarks`) VALUES (?, ?, ?, ?, ?)");
        for ($d = 0; $d < 5; $d++) {
            $dt = date('Y-m-d', strtotime("-$d days"));
            foreach ($stus as $s) {
                $status = ($s['id'] % 7 == 0 && $d == 1) ? 'Absent' : 'Present';
                $attStmt->execute([$s['id'], $s['room_number'], $dt, $status, ($status == 'Present' ? 'Biometric Verified' : 'Uninformed Absent')]);
            }
        }
    }

    // 7. Complaints
    $compCount = $pdo->query("SELECT COUNT(*) FROM `complaints`")->fetchColumn();
    if ($compCount == 0) {
        $complaints = [
            [1, 'Rohan Patil', '101', 'Electrical', 'Ceiling fan making clicking vibration noise at speed 4', 'The fan in room 101 vibrates and produces noise since yesterday.', 'Normal', 'In Progress', 'Electrician assigned for inspection.', '2024-11-25', NULL],
            [7, 'Sneha Shinde', '201', 'Plumbing', 'Washroom tap dripping water slowly', 'Cold water tap in bathroom 201 has minor washer leakage.', 'Normal', 'Resolved', 'Washer replaced by hostel plumber. Fixed.', '2024-11-22', '2024-11-23'],
            [4, 'Aniket Gaikwad', '102', 'Wi-Fi / Internet', 'Frequent Wi-Fi disconnection in corner of Room 102', 'Access point on 1st floor drops packets inside room 102.', 'Urgent', 'Pending', 'IT router reboot scheduled.', '2024-11-28', NULL]
        ];
        $cStmt = $pdo->prepare("INSERT INTO `complaints` (`student_id`, `student_name`, `room_number`, `category`, `subject`, `description`, `priority`, `status`, `warden_remarks`, `filed_date`, `resolved_date`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        foreach ($complaints as $c) {
            $cStmt->execute($c);
        }
    }

    // 8. Notices
    $noticeCount = $pdo->query("SELECT COUNT(*) FROM `notices`")->fetchColumn();
    if ($noticeCount == 0) {
        $notices = [
            ['Mandatory Semester Room Hygiene & Safety Inspection', 'Discipline', 'Important', 'All residents are hereby informed that the Chief Warden and inspection committee will conduct quarterly room inspections this Saturday from 10:00 AM onwards. Ensure clean beds, no unauthorized heaters, and tidy study desks.', 'Chief Warden Office', date('Y-m-d')],
            ['2nd Semester Hostel & Mess Fee Installment Due Date', 'Fees', 'High Alert', 'Residents with pending fee balances must clear their remaining dues before the 15th of next month via the online payment portal or office desk to avoid late fines.', 'Hostel Accounts Section', date('Y-m-d', strtotime('-2 days'))],
            ['Special Sunday Feast & Feedback Register', 'Mess', 'Normal', 'This Sunday special lunch features traditional Puran Poli with Katachi Amti and Paneer Butter Masala. The Mess Committee suggestion register will be available at the counter.', 'Mess Committee', date('Y-m-d', strtotime('-4 days'))]
        ];
        $nStmt = $pdo->prepare("INSERT INTO `notices` (`title`, `category`, `priority`, `content`, `posted_by`, `posted_date`) VALUES (?, ?, ?, ?, ?, ?)");
        foreach ($notices as $n) {
            $nStmt->execute($n);
        }
    }
}
