<?php
require_once 'config.php';
require_once 'auth.php';

// Handle form submissions
if ($_POST) {
    if (isset($_POST['add_student'])) {
        $first_name = $_POST['first_name'];
        $last_name = $_POST['last_name'];
        $phone = $_POST['phone'];
        $address = $_POST['address'];
        $course_ids = $_POST['courses'] ?? [];
        
        // Insert student
        $stmt = $connection->prepare("INSERT INTO students (first_name, last_name, phone, address) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $first_name, $last_name, $phone, $address);
        $stmt->execute();
        $student_id = $connection->insert_id;
        
        // Get settings for payment calculation
        $settings = fetchOne("SELECT prepayment_percentage FROM settings LIMIT 1");
        $prepayment_percentage = $settings['prepayment_percentage'] / 100;
        
        // Enroll in selected courses
        foreach ($course_ids as $course_id) {
            $course = fetchOne("SELECT price, duration_days FROM courses WHERE id = ?", [$course_id]);
            $start_date = date('Y-m-d');
            $end_date = date('Y-m-d', strtotime("+$course[duration_days] days"));
            $prepayment = $course['price'] * $prepayment_percentage;
            $balance = $course['price'] - $prepayment;
            
            $stmt = $connection->prepare("INSERT INTO student_courses (student_id, course_id, start_date, end_date, prepayment_amount, balance_amount, payment_status) VALUES (?, ?, ?, ?, ?, ?, 'partial')");
            $stmt->bind_param("iissss", $student_id, $course_id, $start_date, $end_date, $prepayment, $balance);
            $stmt->execute();
        }
        
        redirect('students.php?success=Student added successfully');
    }
    
    if (isset($_POST['edit_student'])) {
        $id = $_POST['id'];
        $first_name = $_POST['first_name'];
        $last_name = $_POST['last_name'];
        $phone = $_POST['phone'];
        $address = $_POST['address'];
        
        $stmt = $connection->prepare("UPDATE students SET first_name = ?, last_name = ?, phone = ?, address = ? WHERE id = ?");
        $stmt->bind_param("ssssi", $first_name, $last_name, $phone, $address, $id);
        $stmt->execute();
        
        redirect('students.php?success=Student updated successfully');
    }
    
    if (isset($_POST['delete_student'])) {
        $student_id = $_POST['student_id'];
        executeQuery("DELETE FROM students WHERE id = ?", [$student_id]);
        redirect('students.php?success=Student deleted successfully');
    }
    
    if (isset($_POST['mark_attendance'])) {
        $student_id = $_POST['student_id'];
        $course_id = $_POST['course_id'];
        $date = $_POST['attendance_date'];
        $status = $_POST['status'];
        
        // Validate inputs
        if (empty($student_id) || empty($course_id) || empty($date) || empty($status)) {
            redirect('students.php?error=Missing required attendance information');
        }
        
        // Verify student is enrolled in this course
        $enrolled = fetchOne("SELECT id FROM student_courses WHERE student_id = ? AND course_id = ?", [$student_id, $course_id]);
        if (!$enrolled) {
            redirect('students.php?error=Student is not enrolled in this course');
        }
        
        // Check if attendance record exists
        $existing = fetchOne("SELECT id FROM attendance WHERE student_id = ? AND course_id = ? AND attendance_date = ?", [$student_id, $course_id, $date]);
        
        if ($existing) {
            // Update existing record
            executeQuery("UPDATE attendance SET status = ? WHERE id = ?", [$status, $existing['id']]);
        } else {
            // Insert new record
            executeQuery("INSERT INTO attendance (student_id, course_id, attendance_date, status) VALUES (?, ?, ?, ?)", [$student_id, $course_id, $date, $status]);
        }
        
        // Update days attended count
        $present_count = fetchOne("SELECT COUNT(*) as count FROM attendance WHERE student_id = ? AND course_id = ? AND status = 'present'", [$student_id, $course_id]);
        executeQuery("UPDATE student_courses SET days_attended = ? WHERE student_id = ? AND course_id = ?", [$present_count['count'], $student_id, $course_id]);
        
        redirect('students.php?success=Attendance updated successfully');
    }
    
    if (isset($_POST['add_course_to_student'])) {
        $student_id = $_POST['student_id'];
        $course_id = $_POST['course_id'];
        
        // Check if student is already enrolled in this course
        $existing = fetchOne("SELECT id FROM student_courses WHERE student_id = ? AND course_id = ?", [$student_id, $course_id]);
        if ($existing) {
            redirect('students.php?error=Student is already enrolled in this course');
        }
        
        // Get settings for payment calculation
        $settings = fetchOne("SELECT prepayment_percentage FROM settings LIMIT 1");
        $prepayment_percentage = $settings['prepayment_percentage'] / 100;
        
        // Get course details
        $course = fetchOne("SELECT price, duration_days FROM courses WHERE id = ?", [$course_id]);
        $start_date = date('Y-m-d');
        $end_date = date('Y-m-d', strtotime("+$course[duration_days] days"));
        $prepayment = $course['price'] * $prepayment_percentage;
        $balance = $course['price'] - $prepayment;
        
        $stmt = $connection->prepare("INSERT INTO student_courses (student_id, course_id, start_date, end_date, prepayment_amount, balance_amount, payment_status) VALUES (?, ?, ?, ?, ?, ?, 'partial')");
        $stmt->bind_param("iissss", $student_id, $course_id, $start_date, $end_date, $prepayment, $balance);
        $stmt->execute();
        
        redirect('students.php?success=Course added to student successfully');
    }
}

// Handle search
$search = $_GET['search'] ?? '';
if ($search) {
    $students = fetchAll("
        SELECT s.*, 
               GROUP_CONCAT(c.name SEPARATOR ', ') as courses,
               COUNT(sc.id) as course_count,
               SUM(CASE WHEN sc.payment_status = 'overdue' THEN 1 ELSE 0 END) as overdue_count
        FROM students s
        LEFT JOIN student_courses sc ON s.id = sc.student_id
        LEFT JOIN courses c ON sc.course_id = c.id
        WHERE s.first_name LIKE ? OR s.last_name LIKE ? OR s.phone LIKE ?
        GROUP BY s.id
        ORDER BY s.created_at DESC
    ", ["%$search%", "%$search%", "%$search%"]);
} else {
    $students = fetchAll("
        SELECT s.*, 
               GROUP_CONCAT(c.name SEPARATOR ', ') as courses,
               COUNT(sc.id) as course_count,
               SUM(CASE WHEN sc.payment_status = 'overdue' THEN 1 ELSE 0 END) as overdue_count
        FROM students s
        LEFT JOIN student_courses sc ON s.id = sc.student_id
        LEFT JOIN courses c ON sc.course_id = c.id
        GROUP BY s.id
        ORDER BY s.created_at DESC
    ");
}

$courses = fetchAll("SELECT id, name, price, duration_days FROM courses");
$settings = fetchOne("SELECT payment_due_days, prepayment_percentage FROM settings");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Students | Classic Beauty Halaba</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #ff7aa2;
            --primary-dark: #ff5a8c;
            --secondary: #6c5ce7;
            --dark: #2d3436;
            --light: #f7f9fc;
            --success: #00b894;
            --warning: #fdcb6e;
            --danger: #ff7675;
            --gray: #636e72;
            --light-gray: #dfe6e9;
            --card-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            --transition: all 0.3s ease;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f8f9fa;
            color: var(--dark);
            line-height: 1.6;
        }

        /* Header & Navigation */
        .header {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            padding: 1rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 1.5rem;
            font-weight: 700;
        }

        .logo i {
            font-size: 2rem;
        }

        .nav-links {
            display: flex;
            gap: 1.5rem;
        }

        .nav-links a {
            color: white;
            text-decoration: none;
            font-weight: 500;
            padding: 0.5rem 1rem;
            border-radius: 30px;
            transition: var(--transition);
        }

        .nav-links a:hover, .nav-links a.active {
            background: rgba(255, 255, 255, 0.2);
        }

        .mobile-toggle {
            display: none;
            background: none;
            border: none;
            color: white;
            font-size: 1.5rem;
            cursor: pointer;
        }

        /* Main Content */
        .container {
            display: flex;
            min-height: calc(100vh - 80px);
        }

        /* Sidebar */
        .sidebar {
            width: 250px;
            background: white;
            box-shadow: var(--card-shadow);
            display: flex;
            flex-direction: column;
            padding: 1.5rem 0;
            z-index: 90;
        }

        .sidebar-nav {
            list-style: none;
        }

        .sidebar-nav li {
            margin-bottom: 0.5rem;
        }

        .sidebar-nav a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 0.8rem 1.5rem;
            color: var(--dark);
            text-decoration: none;
            font-weight: 500;
            transition: var(--transition);
            border-left: 3px solid transparent;
        }

        .sidebar-nav a:hover, .sidebar-nav a.active {
            background: rgba(255, 122, 162, 0.1);
            color: var(--primary-dark);
            border-left: 3px solid var(--primary);
        }

        .sidebar-nav a i {
            width: 24px;
            text-align: center;
        }

        /* Main Content Area */
        .main-content {
            flex: 1;
            padding: 2rem;
            overflow-y: auto;
        }

        .page-title {
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid var(--light-gray);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .search-container {
            display: flex;
            gap: 0.5rem;
            width: 100%;
            max-width: 400px;
        }

        .form-control {
            width: 100%;
            padding: 0.8rem 1rem;
            border: 1px solid var(--light-gray);
            border-radius: 8px;
            font-family: 'Poppins', sans-serif;
            font-size: 1rem;
            transition: var(--transition);
        }

        .btn {
            padding: 0.6rem 1.2rem;
            border: none;
            border-radius: 30px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-primary {
            background: var(--primary);
            color: white;
        }

        .btn-primary:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
        }

        .btn-success {
            background: var(--success);
            color: white;
        }

        .btn-warning {
            background: var(--warning);
            color: var(--dark);
        }

        .btn-danger {
            background: var(--danger);
            color: white;
        }

        .btn-outline {
            background: transparent;
            border: 1px solid var(--primary);
            color: var(--primary);
        }

        /* Tables */
        .table-container {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: var(--card-shadow);
            margin-bottom: 2rem;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 1rem 1.2rem;
            text-align: left;
            border-bottom: 1px solid var(--light-gray);
        }

        th {
            background: rgba(108, 92, 231, 0.05);
            font-weight: 600;
            color: var(--secondary);
        }

        tr:last-child td {
            border-bottom: none;
        }

        tr:hover td {
            background: rgba(255, 122, 162, 0.03);
        }

        .status-badge {
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .status-active {
            background: rgba(0, 184, 148, 0.2);
            color: var(--success);
        }

        .status-pending {
            background: rgba(253, 203, 110, 0.2);
            color: var(--warning);
        }

        .status-overdue {
            background: rgba(255, 118, 117, 0.2);
            color: var(--danger);
        }

        .status-advance {
            background: rgba(108, 92, 231, 0.2);
            color: var(--secondary);
        }

        /* Forms */
        .form-container {
            background: white;
            border-radius: 12px;
            padding: 2rem;
            box-shadow: var(--card-shadow);
            margin-bottom: 2rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: var(--dark);
        }

        .form-row {
            display: flex;
            gap: 1.5rem;
            margin-bottom: 1.5rem;
        }

        .form-row .form-group {
            flex: 1;
            margin-bottom: 0;
        }

        /* Modals */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1000;
            justify-content: center;
            align-items: center;
            padding: 1rem;
        }

        .modal-content {
            background: white;
            border-radius: 12px;
            width: 100%;
            max-width: 800px;
            padding: 2rem;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            position: relative;
            max-height: 90vh;
            overflow-y: auto;
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid var(--light-gray);
        }

        .close-modal {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: var(--gray);
            width: 30px;
            height: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            transition: var(--transition);
        }

        .close-modal:hover {
            background: var(--light-gray);
            color: var(--dark);
        }

        /* Attendance Calendar */
        .calendar {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 5px;
            margin-top: 1rem;
        }

        .calendar-day {
            aspect-ratio: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 8px;
            background: var(--light);
            cursor: pointer;
            transition: var(--transition);
            font-weight: 500;
            font-size: 0.9rem;
            position: relative;
        }

        .calendar-day:hover {
            background: var(--light-gray);
        }

        .calendar-day.present {
            background: rgba(0, 184, 148, 0.2);
            color: var(--success);
        }

        .calendar-day.absent {
            background: rgba(255, 118, 117, 0.2);
            color: var(--danger);
        }

        .calendar-day.today {
            border: 2px solid var(--primary);
        }

        .calendar-day.weekend {
            background: rgba(108, 92, 231, 0.1);
        }

        .calendar-day.outside {
            opacity: 0.3;
            cursor: not-allowed;
        }

        .calendar-day.outside:hover {
            background: var(--light);
        }

        .calendar-header {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 5px;
            margin-bottom: 10px;
            text-align: center;
            font-weight: 600;
            color: var(--secondary);
            font-size: 0.9rem;
        }

        /* Payment Breakdown */
        .payment-breakdown {
            margin-top: 1rem;
            padding: 1rem;
            background: var(--light);
            border-radius: 8px;
        }

        .payment-item {
            display: flex;
            justify-content: space-between;
            padding: 0.5rem 0;
            border-bottom: 1px solid var(--light-gray);
        }

        .payment-item:last-child {
            border-bottom: none;
        }

        .payment-total {
            font-weight: 600;
            color: var(--success);
        }

        /* Progress Bars */
        .progress-container {
            height: 8px;
            background: var(--light-gray);
            border-radius: 4px;
            overflow: hidden;
            margin: 0.5rem 0;
        }

        .progress-bar {
            height: 100%;
            border-radius: 4px;
        }

        .progress-primary {
            background: var(--primary);
        }

        .progress-success {
            background: var(--success);
        }

        /* Course Attendance */
        .course-attendance {
            margin-top: 1rem;
        }

        .course-item {
            padding: 1rem;
            border: 1px solid var(--light-gray);
            border-radius: 8px;
            margin-bottom: 1rem;
            background: white;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        }

        .course-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 1rem;
            align-items: center;
        }

        .course-info {
            display: flex;
            gap: 1rem;
            align-items: center;
        }

        .course-badge {
            background: rgba(108, 92, 231, 0.1);
            color: var(--secondary);
            padding: 0.2rem 0.6rem;
            border-radius: 12px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .course-actions {
            display: flex;
            gap: 0.5rem;
        }

        .attendance-stats {
            display: flex;
            gap: 1.5rem;
            margin-top: 1rem;
            padding-top: 1rem;
            border-top: 1px solid var(--light-gray);
        }

        .stat-item {
            text-align: center;
        }

        .stat-value {
            font-size: 1.2rem;
            font-weight: 700;
            color: var(--primary);
        }

        .stat-label {
            font-size: 0.85rem;
            color: var(--gray);
        }

        /* Attendance Calendar Container */
        .attendance-calendar-container {
            margin-top: 2rem;
        }

        .attendance-calendar-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .navigation-btn {
            background: var(--light);
            border: 1px solid var(--light-gray);
            border-radius: 50%;
            width: 36px;
            height: 36px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: var(--transition);
            font-weight: bold;
        }

        .navigation-btn:hover {
            background: var(--light-gray);
        }

        .course-selector {
            margin-bottom: 1.5rem;
        }

        .course-selector label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
        }

        .course-selector select {
            width: 100%;
            padding: 0.8rem;
            border: 1px solid var(--light-gray);
            border-radius: 8px;
            font-family: 'Poppins', sans-serif;
            font-size: 1rem;
        }

        /* Legend */
        .attendance-legend {
            display: flex;
            gap: 1.5rem;
            margin-top: 1rem;
            padding-top: 1rem;
            border-top: 1px solid var(--light-gray);
        }

        .legend-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .legend-color {
            width: 16px;
            height: 16px;
            border-radius: 4px;
        }

        .legend-present {
            background: rgba(0, 184, 148, 0.2);
        }

        .legend-absent {
            background: rgba(255, 118, 117, 0.2);
        }

        .legend-today {
            border: 2px solid var(--primary);
        }

        /* Responsive Design */
        @media (max-width: 992px) {
            .container {
                flex-direction: column;
            }
            
            .sidebar {
                width: 100%;
                position: fixed;
                top: 80px;
                left: -100%;
                height: calc(100vh - 80px);
                transition: var(--transition);
                overflow-y: auto;
            }
            
            .sidebar.active {
                left: 0;
            }
            
            .main-content {
                padding: 1.5rem;
            }
            
            .mobile-toggle {
                display: block;
            }
            
            .page-title {
                flex-direction: column;
                align-items: stretch;
            }
            
            .search-container {
                width: 100%;
            }
            
            .modal-content {
                max-width: 100%;
                padding: 1.5rem;
            }
        }

        @media (max-width: 768px) {
            .form-row {
                flex-direction: column;
                gap: 0;
            }
            
            .attendance-stats {
                flex-direction: column;
                gap: 0.5rem;
            }
            
            .attendance-legend {
                flex-direction: column;
                gap: 0.5rem;
            }
        }

        /* Animations */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .animate {
            animation: fadeIn 0.5s ease forwards;
        }

        /* Custom Checkbox */
        .checkbox-container {
            display: flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
        }

        .checkbox-container input {
            display: none;
        }

        .checkbox-custom {
            width: 18px;
            height: 18px;
            border: 2px solid var(--light-gray);
            border-radius: 4px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: var(--transition);
        }

        .checkbox-container input:checked + .checkbox-custom {
            background: var(--primary);
            border-color: var(--primary);
        }

        .checkbox-custom::after {
            content: "✓";
            color: white;
            font-size: 12px;
            display: none;
        }

        .checkbox-container input:checked + .checkbox-custom::after {
            display: block;
        }

        /* Success/Error Messages */
        .message {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .message.success {
            background: rgba(0, 184, 148, 0.2);
            color: var(--success);
        }

        .message.error {
            background: rgba(255, 118, 117, 0.2);
            color: var(--danger);
        }

        .message .close-btn {
            background: none;
            border: none;
            font-size: 1.2rem;
            cursor: pointer;
            color: inherit;
            width: 24px;
            height: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
        }

        .message .close-btn:hover {
            background: rgba(0, 0, 0, 0.1);
        }

        /* Real-time Search */
        .search-results {
            position: absolute;
            background: white;
            border: 1px solid var(--light-gray);
            border-radius: 8px;
            width: 100%;
            max-height: 200px;
            overflow-y: auto;
            z-index: 10;
            display: none;
        }

        .search-result-item {
            padding: 0.8rem 1rem;
            cursor: pointer;
            transition: var(--transition);
        }

        .search-result-item:hover {
            background: var(--light);
        }

        /* Loading indicator */
        .loading {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(255, 255, 255, 0.3);
            border-radius: 50%;
            border-top-color: white;
            animation: spin 1s ease-in-out infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="logo">
            <i class="fas fa-spa"></i>
            <span>Classic Beauty Halaba</span>
        </div>
        <div class="nav-links">
            <a href="index.php">Dashboard</a>
            <a href="students.php" class="active">Students</a>
            <a href="teachers.php">Teachers</a>
            <a href="courses.php">Courses</a>
            <a href="billing.php">Billing</a>
        </div>
        <button class="mobile-toggle" id="mobileToggle">
            <i class="fas fa-bars"></i>
        </button>
    </header>

    <!-- Main Content -->
    <div class="container">
        <!-- Sidebar -->
        <aside class="sidebar" id="sidebar">
            <ul class="sidebar-nav">
                <li><a href="index.php"><i class="fas fa-home"></i> Dashboard</a></li>
                <li><a href="students.php" class="active"><i class="fas fa-user-graduate"></i> Students</a></li>
                <li><a href="teachers.php"><i class="fas fa-chalkboard-teacher"></i> Teachers</a></li>
                <li><a href="courses.php"><i class="fas fa-book-open"></i> Courses</a></li>
                <li><a href="billing.php"><i class="fas fa-file-invoice-dollar"></i> Billing</a></li>
                <li><a href="reports.php"><i class="fas fa-chart-bar"></i> Reports</a></li>
                <li><a href="settings.php"><i class="fas fa-cog"></i> Settings</a></li>
            </ul>
        </aside>

        <!-- Main Content Area -->
        <main class="main-content">
            <div class="page-title">
                <h1>Students Management</h1>
                <div style="display: flex; gap: 10px; width: 100%; max-width: 500px;">
                    <div class="search-container" style="position: relative;">
                        <input type="text" id="searchInput" class="form-control" placeholder="Search by name or phone..." value="<?php echo htmlspecialchars($search); ?>">
                        <div class="search-results" id="searchResults"></div>
                        <button class="btn" id="searchBtn">
                            <i class="fas fa-search"></i>
                        </button>
                    </div>
                    <button class="btn btn-primary" id="addStudentBtn">
                        <i class="fas fa-plus"></i> Add Student
                    </button>
                </div>
            </div>

            <!-- Success Message -->
            <?php if (isset($_GET['success'])): ?>
            <div class="message success">
                <span><?php echo htmlspecialchars($_GET['success']); ?></span>
                <button class="close-btn">&times;</button>
            </div>
            <?php endif; ?>
            
            <?php if (isset($_GET['error'])): ?>
            <div class="message error">
                <span><?php echo htmlspecialchars($_GET['error']); ?></span>
                <button class="close-btn">&times;</button>
            </div>
            <?php endif; ?>

            <!-- Students Table -->
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Student ID</th>
                            <th>Name</th>
                            <th>Phone</th>
                            <th>Courses</th>
                            <th>Attendance</th>
                            <th>Payment Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($students as $student): ?>
                        <tr>
                            <td>STU-<?php echo str_pad($student['id'], 3, '0', STR_PAD_LEFT); ?></td>
                            <td><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></td>
                            <td><?php echo htmlspecialchars($student['phone']); ?></td>
                            <td>
                                <?php if ($student['course_count'] > 0): ?>
                                    <?php echo htmlspecialchars($student['courses']); ?>
                                <?php else: ?>
                                    <span style="color: var(--gray);">No courses</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php 
                                // Get attendance stats for each student
                                $stats = fetchOne("SELECT 
                                    COUNT(*) as total_days,
                                    SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) as present_days
                                    FROM student_courses sc
                                    JOIN courses c ON sc.course_id = c.id
                                    LEFT JOIN attendance a ON sc.student_id = a.student_id AND sc.course_id = a.course_id
                                    WHERE sc.student_id = ?
                                    GROUP BY sc.student_id", [$student['id']]);
                                
                                $total_days = $stats ? $stats['total_days'] : 0;
                                $present_days = $stats ? $stats['present_days'] : 0;
                                $attendance_rate = $total_days > 0 ? round(($present_days / $total_days) * 100) : 0;
                                ?>
                                <div class="progress-container">
                                    <div class="progress-bar progress-success" style="width: <?php echo $attendance_rate; ?>%"></div>
                                </div>
                                <small><?php echo $attendance_rate; ?>% (<?php echo $present_days; ?>/<?php echo $total_days; ?> days)</small>
                            </td>
                            <td>
                                <?php 
                                // Get payment details
                                $payment = fetchOne("SELECT 
                                    SUM(prepayment_amount) as prepayment,
                                    SUM(balance_amount) as balance,
                                    SUM(CASE WHEN payment_status = 'overdue' THEN 1 ELSE 0 END) as overdue_count
                                    FROM student_courses 
                                    WHERE student_id = ?", [$student['id']]);
                                
                                $prepayment = $payment['prepayment'] ?? 0;
                                $balance = $payment['balance'] ?? 0;
                                $overdue_count = $payment['overdue_count'] ?? 0;
                                
                                if ($overdue_count > 0): ?>
                                    <span class="status-badge status-overdue">Overdue</span>
                                <?php else: ?>
                                    <span class="status-badge status-active">Paid <?php echo $settings['prepayment_percentage']; ?>%</span>
                                    <div style="margin-top: 5px; font-size: 0.85rem;">
                                        <strong><?php echo number_format($prepayment, 0); ?> Birr</strong> paid
                                    </div>
                                    <div style="font-size: 0.85rem; color: var(--gray);">
                                        <?php echo number_format($balance, 0); ?> Birr remaining
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <button class="btn attendance-btn" style="background: transparent; color: var(--primary);" data-id="<?php echo $student['id']; ?>">
                                    <i class="fas fa-calendar-check"></i>
                                </button>
                                <button class="btn edit-btn" style="background: transparent; color: var(--secondary);" data-id="<?php echo $student['id']; ?>" data-name="<?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?>" data-phone="<?php echo htmlspecialchars($student['phone']); ?>" data-address="<?php echo htmlspecialchars($student['address']); ?>">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button class="btn delete-btn" style="background: transparent; color: var(--danger);" data-id="<?php echo $student['id']; ?>">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>

    <!-- Add Student Modal -->
    <div class="modal" id="addStudentModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Add New Student</h2>
                <button class="close-modal">&times;</button>
            </div>
            <form method="POST" id="addStudentForm">
                <div class="form-row">
                    <div class="form-group">
                        <label for="first_name">First Name</label>
                        <input type="text" name="first_name" id="first_name" class="form-control" placeholder="Enter first name" required>
                    </div>
                    <div class="form-group">
                        <label for="last_name">Last Name</label>
                        <input type="text" name="last_name" id="last_name" class="form-control" placeholder="Enter last name" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="phone">Phone Number</label>
                        <input type="text" name="phone" id="phone" class="form-control" placeholder="Enter phone number" required>
                    </div>
                    <div class="form-group">
                        <label for="address">Address</label>
                        <input type="text" name="address" id="address" class="form-control" placeholder="Enter address">
                    </div>
                </div>
                <div class="form-group">
                    <label>Select Courses</label>
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 10px; margin-top: 0.5rem;">
                        <?php foreach ($courses as $course): ?>
                        <label class="checkbox-container">
                            <input type="checkbox" name="courses[]" value="<?php echo $course['id']; ?>" data-price="<?php echo $course['price']; ?>" data-name="<?php echo htmlspecialchars($course['name']); ?>" data-duration="<?php echo $course['duration_days']; ?>">
                            <span class="checkbox-custom"></span>
                            <?php echo htmlspecialchars($course['name']); ?> (<?php echo number_format($course['price']); ?> Birr)
                        </label>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="payment-breakdown">
                    <h4>Payment Breakdown (<?php echo $settings['prepayment_percentage']; ?>% Prepayment)</h4>
                    <div id="paymentDetails">
                        <!-- Will be populated by JavaScript -->
                    </div>
                </div>
                <div class="form-group" style="text-align: right;">
                    <input type="hidden" name="add_student" value="1">
                    <button type="button" class="btn" id="cancelStudentBtn" style="background: var(--light-gray); color: var(--dark);">
                        Cancel
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Save Student
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Student Modal -->
    <div class="modal" id="editStudentModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Edit Student</h2>
                <button class="close-modal">&times;</button>
            </div>
            <form method="POST" id="editStudentForm">
                <input type="hidden" name="edit_student" value="1">
                <input type="hidden" name="id" id="editStudentId">
                <div class="form-row">
                    <div class="form-group">
                        <label for="edit_first_name">First Name</label>
                        <input type="text" name="first_name" id="edit_first_name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label for="edit_last_name">Last Name</label>
                        <input type="text" name="last_name" id="edit_last_name" class="form-control" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="edit_phone">Phone Number</label>
                        <input type="text" name="phone" id="edit_phone" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label for="edit_address">Address</label>
                        <input type="text" name="address" id="edit_address" class="form-control">
                    </div>
                </div>
                <div class="form-group">
                    <label>Add Additional Courses</label>
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 10px; margin-top: 0.5rem;">
                        <?php foreach ($courses as $course): ?>
                        <label class="checkbox-container">
                            <input type="checkbox" name="new_courses[]" value="<?php echo $course['id']; ?>">
                            <span class="checkbox-custom"></span>
                            <?php echo htmlspecialchars($course['name']); ?> (<?php echo number_format($course['price']); ?> Birr)
                        </label>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="form-group" style="text-align: right;">
                    <button type="button" class="btn" id="cancelEditStudentBtn" style="background: var(--light-gray); color: var(--dark);">
                        Cancel
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Update Student
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Attendance Modal -->
    <div class="modal" id="attendanceModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Mark Attendance</h2>
                <button class="close-modal">&times;</button>
            </div>
            <form method="POST" id="attendanceForm">
                <input type="hidden" name="mark_attendance" value="1">
                <input type="hidden" name="student_id" id="attendanceStudentId">
                
                <div class="form-group">
                    <label for="attendanceStudent">Student</label>
                    <div class="form-control" id="attendanceStudentName" style="background: var(--light);"></div>
                </div>
                
                <div class="course-selector">
                    <label for="attendanceCourseSelect">Select Course</label>
                    <select name="course_id" id="attendanceCourseSelect" class="form-control" required>
                        <option value="">Select an enrolled course</option>
                        <!-- Will be populated by JavaScript -->
                    </select>
                </div>
                
                <div id="courseDetailsContainer" style="display: none;">
                    <!-- Course details will be shown here -->
                </div>
                
                <div class="attendance-calendar-container">
                    <div class="attendance-calendar-header">
                        <h3 id="calendarMonthYear">December 2025</h3>
                        <div>
                            <button type="button" class="navigation-btn" id="prevMonth">&lt;</button>
                            <button type="button" class="navigation-btn" id="nextMonth">&gt;</button>
                        </div>
                    </div>
                    <div class="calendar-header">
                        <div>Sun</div>
                        <div>Mon</div>
                        <div>Tue</div>
                        <div>Wed</div>
                        <div>Thu</div>
                        <div>Fri</div>
                        <div>Sat</div>
                    </div>
                    <div class="calendar" id="attendanceCalendar">
                        <!-- Calendar will be generated by JavaScript -->
                    </div>
                    <div class="attendance-legend">
                        <div class="legend-item">
                            <div class="legend-color legend-present"></div>
                            <span>Present</span>
                        </div>
                        <div class="legend-item">
                            <div class="legend-color legend-absent"></div>
                            <span>Absent</span>
                        </div>
                        <div class="legend-item">
                            <div class="legend-color legend-today" style="background: transparent;"></div>
                            <span>Today</span>
                        </div>
                    </div>
                </div>
                
                <input type="hidden" name="attendance_date" id="selectedDate">
                <input type="hidden" name="status" id="selectedStatus" value="present">
                
                <div class="form-group" style="text-align: right; margin-top: 2rem;">
                    <button type="button" class="btn" id="cancelAttendanceBtn" style="background: var(--light-gray); color: var(--dark);">
                        Cancel
                    </button>
                    <button type="button" class="btn btn-danger" id="markAbsentBtn" style="display: none;">
                        <i class="fas fa-times"></i> Mark Absent
                    </button>
                    <button type="submit" class="btn btn-success" id="saveAttendanceBtn" style="display: none;">
                        <i class="fas fa-check"></i> Mark Present
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div class="modal" id="deleteModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Confirm Deletion</h3>
                <button class="close-modal">&times;</button>
            </div>
            <p>Are you sure you want to delete this student? This action cannot be undone.</p>
            <form method="POST" id="deleteForm">
                <input type="hidden" name="delete_student" value="1">
                <input type="hidden" name="student_id" id="deleteStudentId">
                <div style="text-align: right; margin-top: 1.5rem;">
                    <button type="button" class="btn" id="cancelDeleteBtn" style="background: var(--light-gray); color: var(--dark);">Cancel</button>
                    <button type="submit" class="btn btn-danger">Delete</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Mobile Toggle
        document.getElementById('mobileToggle').addEventListener('click', function() {
            document.getElementById('sidebar').classList.toggle('active');
        });

        // Modal Management
        function openModal(modalId) {
            document.getElementById(modalId).style.display = 'flex';
        }
        
        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }
        
        // Close modals when clicking outside or on close button
        document.querySelectorAll('.modal, .close-modal, .close-btn').forEach(element => {
            element.addEventListener('click', function(e) {
                if (e.target === this || e.target.classList.contains('close-modal') || e.target.classList.contains('close-btn')) {
                    const modal = this.closest('.modal');
                    if (modal) {
                        closeModal(modal.id);
                    } else if (this.classList.contains('message')) {
                        this.style.display = 'none';
                    }
                }
            });
        });
        
        // Add Student
        document.getElementById('addStudentBtn').addEventListener('click', function() {
            // Reset payment details
            document.getElementById('paymentDetails').innerHTML = '<div style="color: var(--gray);">Select courses to see payment breakdown</div>';
            openModal('addStudentModal');
        });
        
        document.getElementById('cancelStudentBtn').addEventListener('click', function() {
            closeModal('addStudentModal');
        });
        
        // Real-time Payment Calculation
        document.querySelectorAll('input[name="courses[]"]').forEach(checkbox => {
            checkbox.addEventListener('change', function() {
                updatePaymentBreakdown();
            });
        });
        
        function updatePaymentBreakdown() {
            const checkboxes = document.querySelectorAll('input[name="courses[]"]:checked');
            const prepaymentPercentage = <?php echo $settings['prepayment_percentage']; ?>;
            
            if (checkboxes.length === 0) {
                document.getElementById('paymentDetails').innerHTML = '<div style="color: var(--gray);">Select courses to see payment breakdown</div>';
                return;
            }
            
            let totalPrepayment = 0;
            let totalBalance = 0;
            let html = '';
            
            checkboxes.forEach(checkbox => {
                const courseName = checkbox.getAttribute('data-name');
                const coursePrice = parseFloat(checkbox.getAttribute('data-price'));
                const prepayment = coursePrice * (prepaymentPercentage / 100);
                const balance = coursePrice - prepayment;
                
                totalPrepayment += prepayment;
                totalBalance += balance;
                
                html += `
                    <div class="payment-item">
                        <div>${courseName}</div>
                        <div>
                            <span style="color: var(--success);">${prepayment.toLocaleString()} Birr</span> / 
                            <span style="color: var(--gray);">${balance.toLocaleString()} Birr</span>
                        </div>
                    </div>
                `;
            });
            
            html += `
                <div class="payment-item payment-total">
                    <div>Total</div>
                    <div>
                        <span>${totalPrepayment.toLocaleString()} Birr</span> / 
                        <span>${totalBalance.toLocaleString()} Birr</span>
                    </div>
                </div>
                <div style="margin-top: 10px; font-size: 0.9rem; color: var(--gray);">
                    ${prepaymentPercentage}% prepayment (${totalPrepayment.toLocaleString()} Birr) due now<br>
                    ${100 - prepaymentPercentage}% balance (${totalBalance.toLocaleString()} Birr) due during course
                </div>
            `;
            
            document.getElementById('paymentDetails').innerHTML = html;
        }
        
        // Edit Student
        document.querySelectorAll('.edit-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const studentId = this.getAttribute('data-id');
                const name = this.getAttribute('data-name');
                const phone = this.getAttribute('data-phone');
                const address = this.getAttribute('data-address');
                
                // Split name into first and last
                const nameParts = name.split(' ');
                const firstName = nameParts[0];
                const lastName = nameParts.slice(1).join(' ');
                
                document.getElementById('editStudentId').value = studentId;
                document.getElementById('edit_first_name').value = firstName;
                document.getElementById('edit_last_name').value = lastName;
                document.getElementById('edit_phone').value = phone;
                document.getElementById('edit_address').value = address;
                openModal('editStudentModal');
            });
        });
        
        document.getElementById('cancelEditStudentBtn').addEventListener('click', function() {
            closeModal('editStudentModal');
        });
        
        // Attendance System
        let currentMonth = new Date().getMonth();
        let currentYear = new Date().getFullYear();
        let selectedDate = null;
        let selectedCourseId = null;
        let courseData = null;
        let attendanceData = {};
        
        document.querySelectorAll('.attendance-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const studentId = this.getAttribute('data-id');
                document.getElementById('attendanceStudentId').value = studentId;
                const studentName = this.closest('tr').querySelector('td:nth-child(2)').textContent;
                document.getElementById('attendanceStudentName').textContent = studentName;
                openModal('attendanceModal');
                
                // Load enrolled courses for this student
                loadEnrolledCourses(studentId);
            });
        });
        
        function loadEnrolledCourses(studentId) {
            fetch(`get_student_courses.php?id=${studentId}`)
                .then(response => response.json())
                .then(courses => {
                    const selectEl = document.getElementById('attendanceCourseSelect');
                    selectEl.innerHTML = '<option value="">Select an enrolled course</option>';
                    
                    if (courses.length === 0) {
                        selectEl.innerHTML = '<option value="">No enrolled courses</option>';
                        selectEl.disabled = true;
                        document.getElementById('courseDetailsContainer').style.display = 'none';
                        return;
                    }
                    
                    courses.forEach(course => {
                        const option = document.createElement('option');
                        option.value = course.course_id;
                        option.textContent = `${course.course_name} (${course.duration_days} days)`;
                        selectEl.appendChild(option);
                    });
                    
                    selectEl.disabled = false;
                    selectEl.addEventListener('change', function() {
                        if (this.value) {
                            loadCourseDetails(studentId, this.value);
                        } else {
                            document.getElementById('courseDetailsContainer').style.display = 'none';
                            document.getElementById('saveAttendanceBtn').style.display = 'none';
                            document.getElementById('markAbsentBtn').style.display = 'none';
                        }
                    });
                })
                .catch(error => {
                    console.error('Error loading courses:', error);
                    document.getElementById('attendanceCourseSelect').innerHTML = '<option value="">Error loading courses</option>';
                });
        }
        
        function loadCourseDetails(studentId, courseId) {
            selectedCourseId = courseId;
            
            // In a real app, we would fetch course details and attendance data
            // For this demo, we'll simulate the data based on our PHP data structure
            fetch(`get_course_attendance.php?student_id=${studentId}&course_id=${courseId}`)
                .then(response => response.json())
                .then(data => {
                    courseData = data.course;
                    attendanceData = data.attendance || {};
                    
                    // Display course details
                    const container = document.getElementById('courseDetailsContainer');
                    container.innerHTML = `
                        <div class="course-item">
                            <div class="course-header">
                                <div class="course-info">
                                    <h3>${courseData.name}</h3>
                                    <span class="course-badge">${courseData.duration_days} days</span>
                                </div>
                                <div class="course-actions">
                                    <span class="status-badge status-active">Active</span>
                                </div>
                            </div>
                            <div class="attendance-stats">
                                <div class="stat-item">
                                    <div class="stat-value">${courseData.days_attended}</div>
                                    <div class="stat-label">Days Attended</div>
                                </div>
                                <div class="stat-item">
                                    <div class="stat-value">${courseData.duration_days}</div>
                                    <div class="stat-label">Total Days</div>
                                </div>
                                <div class="stat-item">
                                    <div class="stat-value">${Math.round((courseData.days_attended / courseData.duration_days) * 100)}%</div>
                                    <div class="stat-label">Attendance Rate</div>
                                </div>
                            </div>
                        </div>
                    `;
                    container.style.display = 'block';
                    
                    // Render calendar with attendance data
                    renderCalendar(currentYear, currentMonth);
                    
                    // Show action buttons
                    document.getElementById('saveAttendanceBtn').style.display = 'inline-flex';
                    document.getElementById('markAbsentBtn').style.display = 'inline-flex';
                })
                .catch(error => {
                    console.error('Error loading course details:', error);
                    document.getElementById('courseDetailsContainer').innerHTML = '<div style="color: var(--danger); padding: 1rem;">Error loading course details</div>';
                    document.getElementById('courseDetailsContainer').style.display = 'block';
                });
        }
        
        function renderCalendar(year, month) {
            if (!courseData) return;
            
            const firstDay = new Date(year, month, 1);
            const lastDay = new Date(year, month + 1, 0);
            const startDate = new Date(firstDay);
            startDate.setDate(startDate.getDate() - firstDay.getDay());
            
            const calendarEl = document.getElementById('attendanceCalendar');
            calendarEl.innerHTML = '';
            document.getElementById('calendarMonthYear').textContent = firstDay.toLocaleDateString('en-US', { month: 'long', year: 'numeric' });
            
            const today = new Date();
            const courseStartDate = new Date(courseData.start_date);
            const courseEndDate = new Date(courseData.end_date);
            
            let date = new Date(startDate);
            
            for (let i = 0; i < 42; i++) {
                const dayEl = document.createElement('div');
                dayEl.className = 'calendar-day';
                dayEl.textContent = date.getDate();
                dayEl.dataset.date = date.toISOString().split('T')[0];
                
                // Check if date is within course duration
                const isWithinCourse = date >= courseStartDate && date <= courseEndDate;
                
                if (!isWithinCourse) {
                    dayEl.classList.add('outside');
                } else {
                    // Check if there's attendance data for this date
                    const dateStr = dayEl.dataset.date;
                    if (attendanceData[dateStr]) {
                        dayEl.classList.add(attendanceData[dateStr]);
                    }
                }
                
                // Style weekends
                if (date.getDay() === 0 || date.getDay() === 6) {
                    dayEl.classList.add('weekend');
                }
                
                // Highlight today
                if (date.toDateString() === today.toDateString()) {
                    dayEl.classList.add('today');
                }
                
                // Add click event only for dates within course duration
                if (isWithinCourse) {
                    dayEl.addEventListener('click', function() {
                        // Remove previous selection
                        document.querySelectorAll('.calendar-day.selected').forEach(el => {
                            el.classList.remove('selected');
                            el.style.borderColor = '';
                        });
                        
                        // Add selection
                        this.classList.add('selected');
                        this.style.borderColor = 'var(--primary)';
                        this.style.borderWidth = '2px';
                        
                        selectedDate = this.dataset.date;
                        document.getElementById('selectedDate').value = selectedDate;
                    });
                }
                
                calendarEl.appendChild(dayEl);
                date.setDate(date.getDate() + 1);
            }
        }
        
        document.getElementById('prevMonth').addEventListener('click', function() {
            currentMonth--;
            if (currentMonth < 0) {
                currentMonth = 11;
                currentYear--;
            }
            if (courseData) {
                renderCalendar(currentYear, currentMonth);
            }
        });
        
        document.getElementById('nextMonth').addEventListener('click', function() {
            currentMonth++;
            if (currentMonth > 11) {
                currentMonth = 0;
                currentYear++;
            }
            if (courseData) {
                renderCalendar(currentYear, currentMonth);
            }
        });
        
        // Mark Present
        document.getElementById('saveAttendanceBtn').addEventListener('click', function() {
            if (!selectedDate) {
                alert('Please select a date to mark attendance');
                return;
            }
            
            document.getElementById('selectedStatus').value = 'present';
            document.getElementById('attendanceForm').submit();
        });
        
        // Mark Absent
        document.getElementById('markAbsentBtn').addEventListener('click', function() {
            if (!selectedDate) {
                alert('Please select a date to mark attendance');
                return;
            }
            
            document.getElementById('selectedStatus').value = 'absent';
            document.getElementById('attendanceForm').submit();
        });
        
        document.getElementById('cancelAttendanceBtn').addEventListener('click', function() {
            closeModal('attendanceModal');
        });
        
        // Delete
        document.querySelectorAll('.delete-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const studentId = this.getAttribute('data-id');
                document.getElementById('deleteStudentId').value = studentId;
                openModal('deleteModal');
            });
        });
        
        document.getElementById('cancelDeleteBtn').addEventListener('click', function() {
            closeModal('deleteModal');
        });
        
        // Real-time Search
        let searchTimeout;
        document.getElementById('searchInput').addEventListener('input', function() {
            clearTimeout(searchTimeout);
            const query = this.value.trim();
            
            if (query.length < 2) {
                document.getElementById('searchResults').style.display = 'none';
                return;
            }
            
            searchTimeout = setTimeout(() => {
                fetch(`search_students.php?q=${encodeURIComponent(query)}`)
                    .then(response => response.json())
                    .then(results => {
                        const container = document.getElementById('searchResults');
                        if (results.length > 0) {
                            let html = '';
                            results.forEach(student => {
                                html += `<div class="search-result-item" data-id="${student.id}">${student.first_name} ${student.last_name} - ${student.phone}</div>`;
                            });
                            container.innerHTML = html;
                            container.style.display = 'block';
                            
                            // Add click handlers
                            document.querySelectorAll('.search-result-item').forEach(item => {
                                item.addEventListener('click', function() {
                                    const studentId = this.getAttribute('data-id');
                                    window.location.href = `students.php?search=${this.textContent}`;
                                });
                            });
                        } else {
                            container.innerHTML = '<div class="search-result-item" style="color: var(--gray);">No results found</div>';
                            container.style.display = 'block';
                        }
                    })
                    .catch(error => {
                        document.getElementById('searchResults').style.display = 'none';
                    });
            }, 300);
        });
        
        // Close search results when clicking outside
        document.addEventListener('click', function(e) {
            if (!e.target.closest('.search-container')) {
                document.getElementById('searchResults').style.display = 'none';
            }
        });
        
        // Search button
        document.getElementById('searchBtn').addEventListener('click', function() {
            const searchValue = document.getElementById('searchInput').value.trim();
            if (searchValue) {
                window.location.href = `students.php?search=${encodeURIComponent(searchValue)}`;
            } else {
                window.location.href = 'students.php';
            }
        });
        
        document.getElementById('searchInput').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                document.getElementById('searchBtn').click();
            }
        });
        
        // Initialize
        document.addEventListener('DOMContentLoaded', function() {
            // Auto-hide messages after 5 seconds
            document.querySelectorAll('.message').forEach(message => {
                setTimeout(() => {
                    message.style.display = 'none';
                }, 5000);
            });
        });
    </script>
</body>
</html>