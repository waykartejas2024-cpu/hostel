<?php
/**
 * AJMVPS Hostel Management System - Database Configuration & Auto-Migration
 * Ahmednagar Jilha Maratha Vidya Prasarak Samaj
 */

define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'hostel_management');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_PORT', 3306);

function getDBConnection() {
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    try {
        // Connect to server (without db first to ensure db exists)
        $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";charset=utf8mb4";
        $tmp = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]);
        $tmp->exec("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;");

        // Connect to the specific database
        $pdo = new PDO("mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]);

        // Auto-run schema migrations and default seeds
        initDatabaseSchema($pdo);

        return $pdo;
    } catch (PDOException $e) {
        // Fallback: If MySQL is unavailable, use local SQLite database so app never fails
        $sqlitePath = __DIR__ . '/../hostel.sqlite';
        try {
            $pdo = new PDO("sqlite:" . $sqlitePath, null, null, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
            ]);
            initDatabaseSchema($pdo, true);
            return $pdo;
        } catch (Exception $sqliteEx) {
            die("<div style='font-family:sans-serif; padding:2rem; background:#fef2f2; border:1px solid #dc2626; border-radius:8px; max-width:600px; margin:2rem auto;'>
                <h3 style='color:#dc2626; margin-top:0;'>Database Connection Error</h3>
                <p>Could not connect to MySQL server at <code>" . DB_HOST . "</code> or create local fallback.</p>
                <p><strong>Details:</strong> " . htmlspecialchars($e->getMessage()) . "</p>
                <p>Please make sure the MySQL service in XAMPP is started.</p>
            </div>");
        }
    }
}

function initDatabaseSchema($pdo, $isSqlite = false) {
    $autoInc = $isSqlite ? "INTEGER PRIMARY KEY AUTOINCREMENT" : "INT AUTO_INCREMENT PRIMARY KEY";

    // 1. Users table (if not exists or missing role)
    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id $autoInc,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(254) NOT NULL UNIQUE,
        password_hash VARCHAR(255) NOT NULL,
        role VARCHAR(20) NOT NULL DEFAULT 'user',
        account_status VARCHAR(20) NOT NULL DEFAULT 'active',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    );");

    // 2. Rooms table
    $pdo->exec("CREATE TABLE IF NOT EXISTS rooms (
        id $autoInc,
        room_number VARCHAR(20) NOT NULL UNIQUE,
        block VARCHAR(50) NOT NULL,
        floor VARCHAR(20) NOT NULL,
        capacity INT NOT NULL DEFAULT 2,
        type VARCHAR(50) NOT NULL DEFAULT 'Double Sharing AC',
        status VARCHAR(20) NOT NULL DEFAULT 'Partial'
    );");

    // 3. Students table
    $pdo->exec("CREATE TABLE IF NOT EXISTS students (
        id $autoInc,
        user_id INT NULL,
        roll_no VARCHAR(50) NOT NULL UNIQUE,
        name VARCHAR(100) NOT NULL,
        room_number VARCHAR(20) NOT NULL,
        bed VARCHAR(20) NOT NULL DEFAULT 'Bed A',
        block VARCHAR(50) NOT NULL,
        floor VARCHAR(20) NOT NULL,
        course VARCHAR(120) NOT NULL,
        gender VARCHAR(10) NOT NULL DEFAULT 'Male',
        phone VARCHAR(30) NOT NULL,
        parent_phone VARCHAR(30) NOT NULL,
        fee_total INT NOT NULL DEFAULT 45000,
        fee_paid INT NOT NULL DEFAULT 30000,
        fee_status VARCHAR(20) NOT NULL DEFAULT 'Pending',
        join_date VARCHAR(30) NOT NULL,
        blood_group VARCHAR(10) DEFAULT 'O+',
        address VARCHAR(200) DEFAULT 'Ahmednagar',
        guardian_name VARCHAR(100) DEFAULT 'Guardian',
        password VARCHAR(100) NOT NULL DEFAULT 'pass123'
    );");

    // 4. Complaints table
    $pdo->exec("CREATE TABLE IF NOT EXISTS complaints (
        id $autoInc,
        ticket_id VARCHAR(30) NOT NULL UNIQUE,
        student_id INT NULL,
        student_name VARCHAR(100) NOT NULL,
        room_number VARCHAR(20) NOT NULL,
        category VARCHAR(50) NOT NULL,
        title VARCHAR(150) NOT NULL,
        description TEXT NOT NULL,
        priority VARCHAR(20) NOT NULL DEFAULT 'Normal',
        status VARCHAR(20) NOT NULL DEFAULT 'Pending',
        remarks TEXT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    );");

    // 5. Leaves table
    $pdo->exec("CREATE TABLE IF NOT EXISTS leaves (
        id $autoInc,
        pass_id VARCHAR(30) NOT NULL UNIQUE,
        student_id INT NULL,
        student_name VARCHAR(100) NOT NULL,
        room_number VARCHAR(20) NOT NULL,
        leave_type VARCHAR(50) NOT NULL,
        from_date VARCHAR(50) NOT NULL,
        to_date VARCHAR(50) NOT NULL,
        destination VARCHAR(150) NOT NULL,
        reason TEXT NOT NULL,
        parent_phone VARCHAR(30) NOT NULL,
        status VARCHAR(20) NOT NULL DEFAULT 'Pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    );");

    // 6. Notices table
    $pdo->exec("CREATE TABLE IF NOT EXISTS notices (
        id $autoInc,
        title VARCHAR(150) NOT NULL,
        category VARCHAR(50) NOT NULL DEFAULT 'General',
        priority VARCHAR(20) NOT NULL DEFAULT 'Normal',
        body TEXT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    );");

    // 7. Fee payments history table
    $pdo->exec("CREATE TABLE IF NOT EXISTS fee_payments (
        id $autoInc,
        student_id INT NOT NULL,
        room_number VARCHAR(20) NOT NULL,
        amount INT NOT NULL,
        receipt_no VARCHAR(50) NOT NULL UNIQUE,
        payment_method VARCHAR(50) NOT NULL DEFAULT 'UPI',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    );");

    // SEED INITIAL DATA IF EMPTY
    seedInitialData($pdo);
}

function seedInitialData($pdo) {
    // 1. Ensure admin exists
    $adminCheck = $pdo->query("SELECT COUNT(*) FROM users WHERE email = 'admin@ajmvps.edu' OR role = 'admin'")->fetchColumn();
    if ($adminCheck == 0) {
        $stmt = $pdo->prepare("INSERT INTO users (name, email, password_hash, role, account_status) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([
            'Hostel Chief Warden',
            'admin@ajmvps.edu',
            password_hash('admin123', PASSWORD_DEFAULT),
            'admin',
            'active'
        ]);
    }

    // 2. Ensure rooms exist
    $roomsCheck = $pdo->query("SELECT COUNT(*) FROM rooms")->fetchColumn();
    if ($roomsCheck == 0) {
        $rooms = [
            ['101', 'Shivaji Boys Wing', '1st Floor', 2, 'Double Sharing AC', 'Full'],
            ['102', 'Shivaji Boys Wing', '1st Floor', 2, 'Double Sharing AC', 'Full'],
            ['103', 'Shivaji Boys Wing', '1st Floor', 3, 'Triple Sharing Non-AC', 'Partial'],
            ['104', 'Shivaji Boys Wing', '1st Floor', 3, 'Triple Sharing Non-AC', 'Partial'],
            ['201', 'Jijau Girls Wing', '2nd Floor', 2, 'Double Sharing AC', 'Full'],
            ['202', 'Jijau Girls Wing', '2nd Floor', 2, 'Double Sharing AC', 'Full'],
            ['203', 'Jijau Girls Wing', '2nd Floor', 3, 'Triple Sharing Non-AC', 'Partial'],
            ['204', 'Jijau Girls Wing', '2nd Floor', 2, 'Double Sharing Non-AC', 'Full'],
            ['301', 'Sahyadri PG Wing', '3rd Floor', 2, 'Double Sharing AC', 'Partial'],
            ['302', 'Sahyadri PG Wing', '3rd Floor', 2, 'Double Sharing AC', 'Empty']
        ];
        $stmt = $pdo->prepare("INSERT INTO rooms (room_number, block, floor, capacity, type, status) VALUES (?, ?, ?, ?, ?, ?)");
        foreach ($rooms as $r) {
            $stmt->execute($r);
        }
    }

    // 3. Ensure students exist
    $studentsCheck = $pdo->query("SELECT COUNT(*) FROM students")->fetchColumn();
    if ($studentsCheck == 0) {
        $students = [
            [
                'STU-101', 'Rohan Patil', '101', 'Bed A', 'Shivaji Boys Wing', '1st Floor',
                'B.Tech Computer Engg (3rd Year)', 'Male', '+91 98221 23456', '+91 94220 98765',
                45000, 30000, 'Pending', '12 Aug 2024', 'O+', 'Sangamner, Dist. Ahmednagar', 'Balasaheb Patil', 'pass123'
            ],
            [
                'STU-101B', 'Aditya Deshmukh', '101', 'Bed B', 'Shivaji Boys Wing', '1st Floor',
                'B.Tech IT (3rd Year)', 'Male', '+91 98224 56789', '+91 94221 34567',
                45000, 45000, 'Paid', '15 Aug 2024', 'B+', 'Rahuri, Dist. Ahmednagar', 'Vilas Deshmukh', 'pass123'
            ],
            [
                'STU-102', 'Saurabh Pawar', '102', 'Bed A', 'Shivaji Boys Wing', '1st Floor',
                'B.Tech Mechanical (2nd Year)', 'Male', '+91 98230 11223', '+91 94230 44556',
                45000, 45000, 'Paid', '10 Aug 2024', 'A+', 'Shrirampur, Dist. Ahmednagar', 'Sambhaji Pawar', 'pass123'
            ],
            [
                'STU-102B', 'Aniket Gaikwad', '102', 'Bed B', 'Shivaji Boys Wing', '1st Floor',
                'B.Tech Civil Engg (2nd Year)', 'Male', '+91 98235 66778', '+91 94235 88990',
                45000, 25000, 'Pending', '10 Aug 2024', 'AB+', 'Shevgaon, Dist. Ahmednagar', 'Dattatraya Gaikwad', 'pass123'
            ],
            [
                'STU-103', 'Pratik Shinde', '103', 'Bed A', 'Shivaji Boys Wing', '1st Floor',
                'B.Tech Electronics (1st Year)', 'Male', '+91 98212 99887', '+91 94212 66554',
                40000, 40000, 'Paid', '20 Aug 2024', 'O+', 'Parner, Dist. Ahmednagar', 'Ashok Shinde', 'pass123'
            ],
            [
                'STU-103B', 'Omkar Kadam', '103', 'Bed B', 'Shivaji Boys Wing', '1st Floor',
                'B.Tech Electronics (1st Year)', 'Male', '+91 98219 44332', '+91 94219 11223',
                40000, 20000, 'Pending', '22 Aug 2024', 'B+', 'Nevasa, Dist. Ahmednagar', 'Ramesh Kadam', 'pass123'
            ],
            [
                'STU-201', 'Sneha Shinde', '201', 'Bed A', 'Jijau Girls Wing', '2nd Floor',
                'B.Tech Computer Engg (3rd Year)', 'Female', '+91 97654 32100', '+91 94222 11223',
                45000, 45000, 'Paid', '12 Aug 2024', 'A+', 'Kopargaon, Dist. Ahmednagar', 'Sudhakar Shinde', 'pass123'
            ],
            [
                'STU-201B', 'Pooja More', '201', 'Bed B', 'Jijau Girls Wing', '2nd Floor',
                'B.Tech AI & Data Science (3rd Year)', 'Female', '+91 97651 88776', '+91 94228 55443',
                45000, 35000, 'Pending', '14 Aug 2024', 'O+', 'Karjat, Dist. Ahmednagar', 'Pandurang More', 'pass123'
            ],
            [
                'STU-202', 'Rutuja Jagtap', '202', 'Bed A', 'Jijau Girls Wing', '2nd Floor',
                'MCA (1st Year)', 'Female', '+91 97659 44332', '+91 94229 88776',
                45000, 45000, 'Paid', '18 Aug 2024', 'B+', 'Jamkhed, Dist. Ahmednagar', 'Babasaheb Jagtap', 'pass123'
            ],
            [
                'STU-202B', 'Aishwarya Thorat', '202', 'Bed B', 'Jijau Girls Wing', '2nd Floor',
                'MCA (1st Year)', 'Female', '+91 97652 33445', '+91 94225 66778',
                45000, 45000, 'Paid', '18 Aug 2024', 'O+', 'Akole, Dist. Ahmednagar', 'Bhausaheb Thorat', 'pass123'
            ],
            [
                'STU-204', 'Tanvi Kale', '204', 'Bed A', 'Jijau Girls Wing', '2nd Floor',
                'B.Pharmacy (Final Year)', 'Female', '+91 97658 11229', '+91 94226 77889',
                42000, 42000, 'Paid', '05 Aug 2024', 'A+', 'Pathardi, Dist. Ahmednagar', 'Kishor Kale', 'pass123'
            ],
            [
                'STU-301', 'Digvijay Bhapkar', '301', 'Bed A', 'Sahyadri PG Wing', '3rd Floor',
                'M.Tech Design Engg (2nd Year)', 'Male', '+91 98228 77665', '+91 94227 44332',
                50000, 50000, 'Paid', '02 Aug 2024', 'O+', 'Nagar City, Ahmednagar', 'Shivajirao Bhapkar', 'pass123'
            ]
        ];

        $stmt = $pdo->prepare("INSERT INTO students (
            roll_no, name, room_number, bed, block, floor,
            course, gender, phone, parent_phone,
            fee_total, fee_paid, fee_status, join_date, blood_group, address, guardian_name, password
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

        foreach ($students as $s) {
            $stmt->execute($s);
        }
    }

    // 4. Ensure complaints exist
    $complaintsCheck = $pdo->query("SELECT COUNT(*) FROM complaints")->fetchColumn();
    if ($complaintsCheck == 0) {
        $complaints = [
            ['TCK-1001', 1, 'Rohan Patil', '101', 'Electrical', 'Ceiling fan making clicking noise at speed 4', 'The fan in room 101 vibrates and makes noise since yesterday evening.', 'Normal', 'In Progress', 'Electrician assigned (Mr. Shinde) for inspection today afternoon.'],
            ['TCK-1002', 7, 'Sneha Shinde', '201', 'Plumbing', 'Washroom tap dripping slowly', 'Cold water tap in bathroom 201 has minor washer leakage.', 'Normal', 'Resolved', 'Washer replaced by hostel plumber. Leak fixed.'],
            ['TCK-1003', 4, 'Aniket Gaikwad', '102', 'Wi-Fi / Internet', 'Weak Wi-Fi signal in corner of Room 102', 'Access point 1st-floor disconnects frequently inside room 102.', 'Urgent', 'Pending', 'Pending IT department router reboot.']
        ];
        $stmt = $pdo->prepare("INSERT INTO complaints (ticket_id, student_id, student_name, room_number, category, title, description, priority, status, remarks) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        foreach ($complaints as $c) {
            $stmt->execute($c);
        }
    }

    // 5. Ensure leaves exist
    $leavesCheck = $pdo->query("SELECT COUNT(*) FROM leaves")->fetchColumn();
    if ($leavesCheck == 0) {
        $leaves = [
            ['PASS-201', 1, 'Rohan Patil', '101', 'Weekend Home Visit', '2026-12-05 17:00', '2026-12-07 21:00', 'Sangamner, Home', 'Family wedding ceremony attendance', '+91 94220 98765', 'Approved'],
            ['PASS-202', 8, 'Pooja More', '201', 'Night-Out', '2026-11-30 18:00', '2026-12-01 08:00', 'Savedi, Ahmednagar', 'Staying with maternal uncle for academic exam prep', '+91 94228 55443', 'Pending']
        ];
        $stmt = $pdo->prepare("INSERT INTO leaves (pass_id, student_id, student_name, room_number, leave_type, from_date, to_date, destination, reason, parent_phone, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        foreach ($leaves as $l) {
            $stmt->execute($l);
        }
    }

    // 6. Ensure notices exist
    $noticesCheck = $pdo->query("SELECT COUNT(*) FROM notices")->fetchColumn();
    if ($noticesCheck == 0) {
        $notices = [
            ['Mandatory Semester Room Inspection', 'Discipline', 'Important', 'All residents are informed that the chief warden along with the inspection committee will conduct the quarterly room hygiene, electrical safety, and inventory audit this Saturday from 10:00 AM onwards. Keep your rooms orderly.'],
            ['Hostel Fee Semester Installment Due Date', 'General', 'High Alert', 'Students with pending hostel dues must clear their remaining balance before the 10th of next month via the online portal to avoid a late fee penalty.'],
            ['Special Sunday Feast & Feedback Session', 'Mess', 'Normal', 'This Sunday special lunch features traditional Puran Poli and Katachi Amti. The Mess Committee feedback register will be available at the counter for resident suggestions.']
        ];
        $stmt = $pdo->prepare("INSERT INTO notices (title, category, priority, body) VALUES (?, ?, ?, ?)");
        foreach ($notices as $n) {
            $stmt->execute($n);
        }
    }
}
