<?php
require_once 'config.php';
require_once 'auth.php';

// Handle form submissions
if ($_POST) {
    if (isset($_POST['add_teacher'])) {
        $first_name = $_POST['first_name'];
        $last_name = $_POST['last_name'];
        $phone = $_POST['phone'];
        $address = $_POST['address'];
        $specialization = $_POST['specialization'];
        $monthly_salary = $_POST['monthly_salary'];
        $salary_date = $_POST['salary_date'] ?? 15;
        $course_ids = $_POST['courses'] ?? [];
        
        // Validate salary date
        if ($salary_date < 1 || $salary_date > 31) {
            $salary_date = 15;
        }
        
        // Validate monthly salary
        if (!is_numeric($monthly_salary)) {
            $monthly_salary = 0;
        }
        
        // Insert teacher - CORRECTED: 7 parameters = 7 type characters
        $stmt = $connection->prepare("INSERT INTO teachers (first_name, last_name, phone, address, specialization, monthly_salary, salary_date) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssssdi", $first_name, $last_name, $phone, $address, $specialization, $monthly_salary, $salary_date);
        $stmt->execute();
        $teacher_id = $connection->insert_id;
        
        // Assign courses
        foreach ($course_ids as $course_id) {
            $stmt = $connection->prepare("INSERT INTO teacher_courses (teacher_id, course_id) VALUES (?, ?)");
            $stmt->bind_param("ii", $teacher_id, $course_id);
            $stmt->execute();
        }
        
        redirect('teachers.php?success=Teacher added successfully');
    }
    
    if (isset($_POST['edit_teacher'])) {
        $id = $_POST['id'];
        $first_name = $_POST['first_name'];
        $last_name = $_POST['last_name'];
        $phone = $_POST['phone'];
        $address = $_POST['address'];
        $specialization = $_POST['specialization'];
        $monthly_salary = $_POST['monthly_salary'];
        $salary_date = $_POST['salary_date'] ?? 15;
        $course_ids = $_POST['courses'] ?? [];
        
        // Validate salary date
        if ($salary_date < 1 || $salary_date > 31) {
            $salary_date = 15;
        }
        
        // Validate monthly salary
        if (!is_numeric($monthly_salary)) {
            $monthly_salary = 0;
        }
        
        // Update teacher - CORRECTED: 8 parameters = 8 type characters
        $stmt = $connection->prepare("UPDATE teachers SET first_name = ?, last_name = ?, phone = ?, address = ?, specialization = ?, monthly_salary = ?, salary_date = ? WHERE id = ?");
        $stmt->bind_param("sssssdii", $first_name, $last_name, $phone, $address, $specialization, $monthly_salary, $salary_date, $id);
        $stmt->execute();
        
        // Update teacher courses
        executeQuery("DELETE FROM teacher_courses WHERE teacher_id = ?", [$id]);
        foreach ($course_ids as $course_id) {
            $stmt = $connection->prepare("INSERT INTO teacher_courses (teacher_id, course_id) VALUES (?, ?)");
            $stmt->bind_param("ii", $id, $course_id);
            $stmt->execute();
        }
        
        redirect('teachers.php?success=Teacher updated successfully');
    }
    
    if (isset($_POST['delete_teacher'])) {
        $teacher_id = $_POST['teacher_id'];
        executeQuery("DELETE FROM teachers WHERE id = ?", [$teacher_id]);
        redirect('teachers.php?success=Teacher deleted successfully');
    }
    
    if (isset($_POST['request_advance'])) {
        $teacher_id = $_POST['teacher_id'];
        $amount = $_POST['amount'];
        $reason = $_POST['reason'];
        
        // Validate amount (should not exceed remaining limit)
        $settings = fetchOne("SELECT max_advance_percentage FROM settings");
        $remaining_limit = getRemainingAdvanceLimit($teacher_id, $settings['max_advance_percentage']);
        
        if ($amount > $remaining_limit) {
            redirect('teachers.php?error=Advance amount exceeds your remaining limit of ' . number_format($remaining_limit, 0) . ' Birr');
        }
        
        if ($amount <= 0) {
            redirect('teachers.php?error=Advance amount must be greater than zero');
        }
        
        // Insert advance request
        $stmt = $connection->prepare("INSERT INTO salary_advances (teacher_id, amount, reason, status) VALUES (?, ?, ?, 'approved')");
        $stmt->bind_param("ids", $teacher_id, $amount, $reason);
        $stmt->execute();
        
        redirect('teachers.php?success=Advance request processed successfully');
    }
}

// Handle search
$search = $_GET['search'] ?? '';
$settings = fetchOne("SELECT salary_date as default_salary_date, max_advance_percentage FROM settings");

if ($search) {
    $teachers = fetchAll("
        SELECT t.*, 
               GROUP_CONCAT(c.name SEPARATOR ', ') as courses,
               COUNT(tc.id) as course_count
        FROM teachers t
        LEFT JOIN teacher_courses tc ON t.id = tc.teacher_id
        LEFT JOIN courses c ON tc.course_id = c.id
        WHERE t.first_name LIKE ? OR t.last_name LIKE ? OR t.phone LIKE ?
        GROUP BY t.id
        ORDER BY t.created_at DESC
    ", ["%$search%", "%$search%", "%$search%"]);
} else {
    $teachers = fetchAll("
        SELECT t.*, 
               GROUP_CONCAT(c.name SEPARATOR ', ') as courses,
               COUNT(tc.id) as course_count
        FROM teachers t
        LEFT JOIN teacher_courses tc ON t.id = tc.teacher_id
        LEFT JOIN courses c ON tc.course_id = c.id
        GROUP BY t.id
        ORDER BY t.created_at DESC
    ");
}

$courses = fetchAll("SELECT id, name FROM courses");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="theme-color" content="#ff7aa2">
    <title>Teachers | Classic Beauty Halaba</title>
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
            -webkit-touch-callout: none;
            -webkit-user-select: none;
            -khtml-user-select: none;
            -moz-user-select: none;
            -ms-user-select: none;
            user-select: none;
        }

        /* Header & Navigation */
        .header {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            padding: 1rem;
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
            gap: 8px;
            font-size: 1.3rem;
            font-weight: 700;
        }

        .logo i {
            font-size: 1.6rem;
        }

        .mobile-toggle {
            background: none;
            border: none;
            color: white;
            font-size: 1.5rem;
            cursor: pointer;
        }

        /* Sidebar for Mobile */
        .sidebar {
            position: fixed;
            top: 0;
            left: -100%;
            width: 80%;
            height: 100vh;
            background: white;
            box-shadow: 0 0 15px rgba(0, 0, 0, 0.1);
            z-index: 999;
            transition: left 0.3s ease;
            overflow-y: auto;
            padding-top: 80px;
        }

        .sidebar.active {
            left: 0;
        }

        .sidebar-nav {
            list-style: none;
            padding: 0 1rem;
        }

        .sidebar-nav li {
            margin-bottom: 0.3rem;
        }

        .sidebar-nav a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 0.8rem 1rem;
            color: var(--dark);
            text-decoration: none;
            font-weight: 500;
            border-radius: 8px;
            transition: var(--transition);
        }

        .sidebar-nav a:hover, .sidebar-nav a.active {
            background: rgba(255, 122, 162, 0.1);
            color: var(--primary-dark);
        }

        .sidebar-nav a i {
            width: 24px;
            text-align: center;
            font-size: 1.1rem;
        }

        .overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 998;
            display: none;
        }

        .overlay.active {
            display: block;
        }

        /* Main Content Area */
        .main-content {
            padding: 1.5rem;
            min-height: calc(100vh - 60px);
        }

        .page-title {
            margin-bottom: 1.2rem;
            padding-bottom: 0.8rem;
            border-bottom: 1px solid var(--light-gray);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 0.8rem;
        }

        .page-title h1 {
            font-size: 1.4rem;
            font-weight: 600;
        }

        .search-container {
            display: flex;
            gap: 0.5rem;
            width: 100%;
            max-width: 350px;
        }

        .form-control {
            width: 100%;
            padding: 0.7rem 1rem;
            border: 1px solid var(--light-gray);
            border-radius: 25px;
            font-family: 'Poppins', sans-serif;
            font-size: 0.95rem;
            transition: var(--transition);
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 2px rgba(255, 122, 162, 0.2);
        }

        .btn {
            padding: 0.6rem 1.2rem;
            border: none;
            border-radius: 25px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 0.95rem;
            min-height: 42px;
        }

        .btn-primary {
            background: var(--primary);
            color: white;
        }

        .btn-primary:hover {
            background: var(--primary-dark);
            transform: translateY(-1px);
        }

        /* Tables - Mobile Optimized */
        .table-container {
            background: white;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: var(--card-shadow);
            margin-bottom: 1.5rem;
        }

        .responsive-table {
            width: 100%;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 600px;
        }

        th, td {
            padding: 0.9rem 0.8rem;
            text-align: left;
            border-bottom: 1px solid var(--light-gray);
            font-size: 0.9rem;
        }

        th {
            background: rgba(108, 92, 231, 0.05);
            font-weight: 600;
            color: var(--secondary);
            position: sticky;
            top: 0;
        }

        tr:last-child td {
            border-bottom: none;
        }

        tr:hover td {
            background: rgba(255, 122, 162, 0.03);
        }

        /* Card View for Mobile */
        .card-view {
            display: none;
        }

        .teacher-card {
            background: white;
            border-radius: 16px;
            padding: 1.2rem;
            margin-bottom: 1rem;
            box-shadow: var(--card-shadow);
            border-left: 4px solid var(--primary);
        }

        .teacher-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.8rem;
            flex-wrap: wrap;
            gap: 0.5rem;
        }

        .teacher-name {
            font-weight: 600;
            font-size: 1.1rem;
            color: var(--dark);
        }

        .teacher-id {
            background: rgba(108, 92, 231, 0.1);
            color: var(--secondary);
            padding: 0.2rem 0.6rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .teacher-info {
            margin-bottom: 0.8rem;
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.4rem;
            font-size: 0.9rem;
        }

        .info-label {
            color: var(--gray);
            font-weight: 500;
        }

        .info-value {
            font-weight: 600;
        }

        .salary-info {
            background: var(--light);
            padding: 0.8rem;
            border-radius: 12px;
            margin: 0.8rem 0;
        }

        .countdown-badge {
            display: inline-block;
            padding: 0.2rem 0.6rem;
            border-radius: 12px;
            font-weight: 600;
            font-size: 0.85rem;
            margin: 0.2rem 0;
        }

        .countdown.urgent {
            background: rgba(255, 118, 117, 0.2);
            color: var(--danger);
        }

        .countdown.warning {
            background: rgba(253, 203, 110, 0.2);
            color: var(--warning);
        }

        .countdown.normal {
            background: rgba(108, 92, 231, 0.1);
            color: var(--secondary);
        }

        .net-salary {
            font-weight: 700;
            color: var(--success);
            font-size: 1.1rem;
        }

        .teacher-actions {
            display: flex;
            gap: 0.6rem;
            flex-wrap: wrap;
        }

        .action-btn {
            flex: 1;
            min-width: 80px;
            padding: 0.5rem;
            border-radius: 12px;
            border: none;
            font-weight: 600;
            font-size: 0.85rem;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.2rem;
            transition: var(--transition);
        }

        .action-btn i {
            font-size: 1.1rem;
        }

        .btn-advance {
            background: rgba(253, 203, 110, 0.2);
            color: var(--warning);
        }

        .btn-edit {
            background: rgba(108, 92, 231, 0.1);
            color: var(--secondary);
        }

        .btn-delete {
            background: rgba(255, 118, 117, 0.1);
            color: var(--danger);
        }

        /* Status Badges */
        .status-badge {
            padding: 0.25rem 0.7rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .status-active {
            background: rgba(0, 184, 148, 0.2);
            color: var(--success);
        }

        .status-overdue {
            background: rgba(255, 118, 117, 0.2);
            color: var(--danger);
        }

        /* Modals - Mobile Optimized */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.6);
            z-index: 1000;
            justify-content: flex-end;
            align-items: flex-end;
        }

        .modal-content {
            background: white;
            width: 100%;
            max-width: none;
            padding: 1.5rem;
            border-radius: 24px 24px 0 0;
            max-height: 90vh;
            overflow-y: auto;
            transform: translateY(20px);
            transition: transform 0.3s ease;
        }

        .modal.active .modal-content {
            transform: translateY(0);
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.2rem;
            padding-bottom: 0.8rem;
            border-bottom: 1px solid var(--light-gray);
        }

        .modal-title {
            font-size: 1.3rem;
            font-weight: 600;
            color: var(--dark);
        }

        .close-modal {
            background: none;
            border: none;
            font-size: 1.4rem;
            cursor: pointer;
            color: var(--gray);
            width: 36px;
            height: 36px;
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

        /* Forms - Mobile Optimized */
        .form-group {
            margin-bottom: 1.2rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: var(--dark);
            font-size: 0.95rem;
        }

        .form-row {
            display: flex;
            gap: 1rem;
            margin-bottom: 1.2rem;
        }

        @media (max-width: 480px) {
            .form-row {
                flex-direction: column;
                gap: 0.8rem;
            }
        }

        /* Editable Salary Date */
        .editable-date {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.25rem 0.6rem;
            border-radius: 12px;
            background: rgba(108, 92, 231, 0.1);
            color: var(--secondary);
            font-weight: 600;
            font-size: 0.85rem;
            cursor: pointer;
            transition: var(--transition);
            min-height: 28px;
        }

        .editable-date:hover {
            background: rgba(108, 92, 231, 0.2);
        }

        .editable-date input {
            width: 45px;
            padding: 0.2rem 0.3rem;
            border: 1px solid var(--light-gray);
            border-radius: 4px;
            text-align: center;
            font-weight: 600;
            font-size: 0.85rem;
            display: none;
        }

        .editable-date.editing input {
            display: inline-block;
        }

        .editable-date.editing .date-display {
            display: none;
        }

        .save-date-btn {
            background: var(--success);
            color: white;
            border: none;
            border-radius: 4px;
            padding: 2px 6px;
            font-size: 0.8rem;
            display: none;
            min-width: auto;
            height: 24px;
        }

        .editable-date.editing .save-date-btn {
            display: inline-block;
        }

        /* Checkbox - Mobile Optimized */
        .checkbox-container {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 0.6rem 0;
        }

        .checkbox-custom {
            width: 22px;
            height: 22px;
            border: 2px solid var(--light-gray);
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .checkbox-container input:checked + .checkbox-custom {
            background: var(--primary);
            border-color: var(--primary);
        }

        .checkbox-custom::after {
            content: "✓";
            color: white;
            font-size: 12px;
            font-weight: bold;
        }

        /* Messages */
        .message {
            padding: 1rem;
            border-radius: 12px;
            margin-bottom: 1.2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 0.95rem;
        }

        .message.success {
            background: rgba(0, 184, 148, 0.15);
            color: var(--success);
        }

        .message.error {
            background: rgba(255, 118, 117, 0.15);
            color: var(--danger);
        }

        .close-btn {
            background: none;
            border: none;
            font-size: 1.2rem;
            cursor: pointer;
            color: inherit;
            width: 28px;
            height: 28px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
        }

        .close-btn:hover {
            background: rgba(0, 0, 0, 0.1);
        }

        /* Floating Action Button */
        .fab {
            position: fixed;
            bottom: 20px;
            right: 20px;
            width: 56px;
            height: 56px;
            border-radius: 50%;
            background: var(--primary);
            color: white;
            border: none;
            box-shadow: 0 4px 12px rgba(255, 122, 162, 0.4);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.4rem;
            z-index: 100;
            transition: var(--transition);
        }

        .fab:hover {
            background: var(--primary-dark);
            transform: scale(1.05);
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .page-title {
                flex-direction: column;
                align-items: stretch;
            }
            
            .search-container {
                width: 100%;
            }
            
            .table-container {
                display: none;
            }
            
            .card-view {
                display: block;
            }
            
            .btn {
                padding: 0.5rem 1rem;
                font-size: 0.9rem;
            }
            
            .modal-content {
                padding: 1.2rem;
            }
        }

        @media (min-width: 769px) {
            .card-view {
                display: none;
            }
            
            .fab {
                display: none;
            }
        }

        /* Animations */
        @keyframes slideUp {
            from { transform: translateY(100%); }
            to { transform: translateY(0); }
        }

        .animate-slide {
            animation: slideUp 0.3s ease forwards;
        }

        /* Pull to Refresh */
        .pull-to-refresh {
            position: absolute;
            top: -50px;
            left: 0;
            width: 100%;
            height: 50px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: var(--light);
            border-radius: 0 0 12px 12px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            transform: translateY(0);
            transition: transform 0.3s ease;
            z-index: 10;
        }

        .pull-to-refresh.active {
            transform: translateY(50px);
        }

        .refresh-icon {
            font-size: 1.2rem;
            color: var(--secondary);
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="logo">
            <i class="fas fa-spa"></i>
            <span>Beauty Halaba</span>
        </div>
        <button class="mobile-toggle" id="mobileToggle">
            <i class="fas fa-bars"></i>
        </button>
    </header>

    <!-- Mobile Sidebar -->
    <div class="sidebar" id="sidebar">
        <ul class="sidebar-nav">
            <li><a href="index.php"><i class="fas fa-home"></i> Dashboard</a></li>
            <li><a href="students.php"><i class="fas fa-user-graduate"></i> Students</a></li>
            <li><a href="teachers.php" class="active"><i class="fas fa-chalkboard-teacher"></i> Teachers</a></li>
            <li><a href="courses.php"><i class="fas fa-book-open"></i> Courses</a></li>
            <li><a href="billing.php"><i class="fas fa-file-invoice-dollar"></i> Billing</a></li>
            <li><a href="reports.php"><i class="fas fa-chart-bar"></i> Reports</a></li>
            <li><a href="settings.php"><i class="fas fa-cog"></i> Settings</a></li>
        </ul>
    </div>

    <div class="overlay" id="overlay"></div>

    <!-- Main Content Area -->
    <main class="main-content">
        <div class="page-title">
            <h1>Teachers Management</h1>
            <div style="display: flex; gap: 10px; width: 100%; max-width: 400px;">
                <div class="search-container">
                    <input type="text" id="searchInput" class="form-control" placeholder="Search teachers..." value="<?php echo htmlspecialchars($search); ?>">
                    <button class="btn" id="searchBtn" style="padding: 0.7rem; min-width: 42px;">
                        <i class="fas fa-search"></i>
                    </button>
                </div>
                <button class="btn btn-primary" id="addTeacherBtn">
                    <i class="fas fa-plus"></i>
                </button>
            </div>
        </div>

        <!-- Success/Error Messages -->
        <?php if (isset($_GET['success'])): ?>
        <div class="message success animate-slide">
            <span><?php echo htmlspecialchars($_GET['success']); ?></span>
            <button class="close-btn">&times;</button>
        </div>
        <?php endif; ?>
        
        <?php if (isset($_GET['error'])): ?>
        <div class="message error animate-slide">
            <span><?php echo htmlspecialchars($_GET['error']); ?></span>
            <button class="close-btn">&times;</button>
        </div>
        <?php endif; ?>

        <!-- Desktop Table View -->
        <div class="table-container">
            <div class="responsive-table">
                <table>
                    <thead>
                        <tr>
                            <th>Teacher ID</th>
                            <th>Name</th>
                            <th>Specialization</th>
                            <th>Salary</th>
                            <th>Salary Due Date</th>
                            <th>Net Salary</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($teachers as $teacher): ?>
                        <tr>
                            <td>TEACH-<?php echo str_pad($teacher['id'], 3, '0', STR_PAD_LEFT); ?></td>
                            <td><?php echo htmlspecialchars($teacher['first_name'] . ' ' . $teacher['last_name']); ?></td>
                            <td><?php echo htmlspecialchars($teacher['specialization'] ?: 'N/A'); ?></td>
                            <td><?php echo number_format($teacher['monthly_salary'], 0); ?> Birr</td>
                            <td>
                                <?php 
                                $salaryDate = isset($teacher['salary_date']) ? $teacher['salary_date'] : $settings['default_salary_date'];
                                $days = daysUntilSalary($salaryDate);
                                $countdownClass = $days <= 2 ? 'urgent' : ($days <= 5 ? 'warning' : 'normal');
                                ?>
                                <div class="editable-date" data-teacher-id="<?php echo $teacher['id']; ?>" data-salary-date="<?php echo $salaryDate; ?>">
                                    <span class="date-display">
                                        <span class="countdown <?php echo $countdownClass; ?>"><?php echo $days; ?> days</span>
                                        <br>
                                        <small>Dec <?php echo $salaryDate; ?></small>
                                    </span>
                                    <input type="number" min="1" max="31" value="<?php echo $salaryDate; ?>" class="salary-date-input">
                                    <button class="save-date-btn">
                                        <i class="fas fa-check"></i>
                                    </button>
                                </div>
                            </td>
                            <td>
                                <?php 
                                $totalAdvance = getTotalAdvance($teacher['id']);
                                $netSalary = $teacher['monthly_salary'] - $totalAdvance;
                                $maxAdvance = $teacher['monthly_salary'] * ($settings['max_advance_percentage'] / 100);
                                $remainingAdvance = $maxAdvance - $totalAdvance;
                                ?>
                                <div class="net-salary"><?php echo number_format($netSalary, 0); ?> Birr</div>
                                <small>Net salary</small>
                                <?php if ($totalAdvance > 0): ?>
                                <div style="color: var(--secondary); margin-top: 4px; font-size: 0.85rem;">
                                    <?php echo number_format($totalAdvance, 0); ?> Birr advance
                                </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div style="display: flex; gap: 0.3rem;">
                                    <button class="btn btn-warning advance-btn" 
                                            data-id="<?php echo $teacher['id']; ?>" 
                                            data-salary="<?php echo $teacher['monthly_salary']; ?>"
                                            data-remaining="<?php echo $remainingAdvance; ?>"
                                            style="padding: 0.4rem 0.6rem; font-size: 0.8rem;">
                                        <i class="fas fa-money-bill-wave"></i>
                                    </button>
                                    <button class="btn edit-btn" style="background: transparent; color: var(--secondary); padding: 0.4rem 0.6rem;">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="btn delete-btn" style="background: transparent; color: var(--danger); padding: 0.4rem 0.6rem;">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Mobile Card View -->
        <div class="card-view">
            <?php foreach ($teachers as $teacher): ?>
            <div class="teacher-card">
                <div class="teacher-header">
                    <div class="teacher-name"><?php echo htmlspecialchars($teacher['first_name'] . ' ' . $teacher['last_name']); ?></div>
                    <div class="teacher-id">TEACH-<?php echo str_pad($teacher['id'], 3, '0', STR_PAD_LEFT); ?></div>
                </div>
                
                <div class="teacher-info">
                    <div class="info-row">
                        <span class="info-label">Specialization:</span>
                        <span class="info-value"><?php echo htmlspecialchars($teacher['specialization'] ?: 'N/A'); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Phone:</span>
                        <span class="info-value"><?php echo htmlspecialchars($teacher['phone']); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Salary:</span>
                        <span class="info-value"><?php echo number_format($teacher['monthly_salary'], 0); ?> Birr</span>
                    </div>
                </div>
                
                <div class="salary-info">
                    <?php 
                    $salaryDate = isset($teacher['salary_date']) ? $teacher['salary_date'] : $settings['default_salary_date'];
                    $days = daysUntilSalary($salaryDate);
                    $countdownClass = $days <= 2 ? 'urgent' : ($days <= 5 ? 'warning' : 'normal');
                    ?>
                    <div class="info-row">
                        <span class="info-label">Salary Due:</span>
                        <span class="countdown-badge countdown <?php echo $countdownClass; ?>"><?php echo $days; ?> days (Dec <?php echo $salaryDate; ?>)</span>
                    </div>
                    
                    <?php 
                    $totalAdvance = getTotalAdvance($teacher['id']);
                    $netSalary = $teacher['monthly_salary'] - $totalAdvance;
                    $maxAdvance = $teacher['monthly_salary'] * ($settings['max_advance_percentage'] / 100);
                    $remainingAdvance = $maxAdvance - $totalAdvance;
                    ?>
                    <div class="info-row">
                        <span class="info-label">Net Salary:</span>
                        <span class="net-salary"><?php echo number_format($netSalary, 0); ?> Birr</span>
                    </div>
                    <?php if ($totalAdvance > 0): ?>
                    <div class="info-row">
                        <span class="info-label">Advance Taken:</span>
                        <span class="info-value" style="color: var(--secondary);"><?php echo number_format($totalAdvance, 0); ?> Birr</span>
                    </div>
                    <?php endif; ?>
                </div>
                
                <div class="teacher-actions">
                    <button class="action-btn btn-advance advance-btn" 
                            data-id="<?php echo $teacher['id']; ?>" 
                            data-salary="<?php echo $teacher['monthly_salary']; ?>"
                            data-remaining="<?php echo $remainingAdvance; ?>">
                        <i class="fas fa-money-bill-wave"></i>
                        <span>Advance</span>
                    </button>
                    <button class="action-btn btn-edit edit-btn" data-id="<?php echo $teacher['id']; ?>">
                        <i class="fas fa-edit"></i>
                        <span>Edit</span>
                    </button>
                    <button class="action-btn btn-delete delete-btn" data-id="<?php echo $teacher['id']; ?>">
                        <i class="fas fa-trash"></i>
                        <span>Delete</span>
                    </button>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Floating Action Button for Mobile -->
        <button class="fab" id="fabBtn">
            <i class="fas fa-plus"></i>
        </button>
    </main>

    <!-- Add Teacher Modal -->
    <div class="modal" id="addTeacherModal">
        <div class="modal-content">
            <div class="modal-header">
                <div class="modal-title">Add New Teacher</div>
                <button class="close-modal">&times;</button>
            </div>
            <form method="POST" id="addTeacherForm">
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
                    <label for="specialization">Specialization</label>
                    <input type="text" name="specialization" id="specialization" class="form-control" placeholder="Enter specialization">
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="monthly_salary">Monthly Salary (Birr)</label>
                        <input type="number" name="monthly_salary" id="monthly_salary" class="form-control" placeholder="Enter salary" required min="0" step="100">
                    </div>
                    <div class="form-group">
                        <label for="salary_date">Salary Due Date</label>
                        <input type="number" name="salary_date" id="salary_date" class="form-control" placeholder="Day of month" value="15" min="1" max="31">
                    </div>
                </div>
                <div class="form-group">
                    <label>Assign Courses</label>
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: 12px; margin-top: 0.5rem;">
                        <?php foreach ($courses as $course): ?>
                        <label class="checkbox-container">
                            <input type="checkbox" name="courses[]" value="<?php echo $course['id']; ?>">
                            <span class="checkbox-custom"></span>
                            <?php echo htmlspecialchars($course['name']); ?>
                        </label>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="form-group" style="text-align: right; margin-top: 1.5rem;">
                    <input type="hidden" name="add_teacher" value="1">
                    <button type="button" class="btn" id="cancelTeacherBtn" style="background: var(--light-gray); color: var(--dark);">
                        Cancel
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Save Teacher
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Teacher Modal -->
    <div class="modal" id="editTeacherModal">
        <div class="modal-content">
            <div class="modal-header">
                <div class="modal-title">Edit Teacher</div>
                <button class="close-modal">&times;</button>
            </div>
            <form method="POST" id="editTeacherForm">
                <input type="hidden" name="edit_teacher" value="1">
                <input type="hidden" name="id" id="editTeacherId">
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
                    <label for="edit_specialization">Specialization</label>
                    <input type="text" name="specialization" id="edit_specialization" class="form-control">
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="edit_monthly_salary">Monthly Salary (Birr)</label>
                        <input type="number" name="monthly_salary" id="edit_monthly_salary" class="form-control" required min="0" step="100">
                    </div>
                    <div class="form-group">
                        <label for="edit_salary_date">Salary Due Date</label>
                        <input type="number" name="salary_date" id="edit_salary_date" class="form-control" placeholder="Day of month" value="15" min="1" max="31">
                    </div>
                </div>
                <div class="form-group">
                    <label>Assign Courses</label>
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: 12px; margin-top: 0.5rem;">
                        <?php foreach ($courses as $course): ?>
                        <label class="checkbox-container">
                            <input type="checkbox" name="courses[]" value="<?php echo $course['id']; ?>" class="course-checkbox">
                            <span class="checkbox-custom"></span>
                            <?php echo htmlspecialchars($course['name']); ?>
                        </label>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="form-group" style="text-align: right; margin-top: 1.5rem;">
                    <button type="button" class="btn" id="cancelEditTeacherBtn" style="background: var(--light-gray); color: var(--dark);">
                        Cancel
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Update Teacher
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Advance Request Modal -->
    <div class="modal" id="advanceModal">
        <div class="modal-content">
            <div class="modal-header">
                <div class="modal-title">Request Salary Advance</div>
                <button class="close-modal">&times;</button>
            </div>
            <form method="POST" id="advanceForm">
                <input type="hidden" name="request_advance" value="1">
                <input type="hidden" name="teacher_id" id="advanceTeacherId">
                <div class="form-group">
                    <label for="advanceAmount">Advance Amount (Birr)</label>
                    <input type="number" name="amount" id="advanceAmount" class="form-control" placeholder="Enter amount" required min="1">
                    <small id="advanceInfo" style="color: var(--gray); margin-top: 0.3rem;">Maximum: <span id="maxAdvanceAmount">0</span> Birr (<?php echo $settings['max_advance_percentage']; ?>% of your salary)</small>
                </div>
                <div class="form-group">
                    <label for="advanceReason">Reason for Advance</label>
                    <textarea name="reason" id="advanceReason" class="form-control" rows="3" placeholder="Please explain why you need this advance..." required></textarea>
                </div>
                <div class="form-group" style="text-align: right; margin-top: 1.5rem;">
                    <button type="button" class="btn" id="cancelAdvanceBtn" style="background: var(--light-gray); color: var(--dark);">
                        Cancel
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-paper-plane"></i> Submit Request
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div class="modal" id="deleteModal">
        <div class="modal-content">
            <div class="modal-header">
                <div class="modal-title">Confirm Deletion</div>
                <button class="close-modal">&times;</button>
            </div>
            <p style="margin-bottom: 1.5rem;">Are you sure you want to delete this teacher? This action cannot be undone.</p>
            <form method="POST" id="deleteForm">
                <input type="hidden" name="delete_teacher" value="1">
                <input type="hidden" name="teacher_id" id="deleteTeacherId">
                <div style="display: flex; gap: 0.8rem;">
                    <button type="button" class="btn" id="cancelDeleteBtn" style="flex: 1; background: var(--light-gray); color: var(--dark);">
                        Cancel
                    </button>
                    <button type="submit" class="btn btn-danger" style="flex: 1;">
                        <i class="fas fa-trash"></i> Delete
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Mobile Toggle
        const mobileToggle = document.getElementById('mobileToggle');
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('overlay');
        
        mobileToggle.addEventListener('click', function() {
            sidebar.classList.add('active');
            overlay.classList.add('active');
        });
        
        overlay.addEventListener('click', function() {
            sidebar.classList.remove('active');
            overlay.classList.remove('active');
        });
        
        // Close sidebar when clicking a link
        document.querySelectorAll('.sidebar-nav a').forEach(link => {
            link.addEventListener('click', function() {
                sidebar.classList.remove('active');
                overlay.classList.remove('active');
            });
        });
        
        // Modal Management
        function openModal(modalId) {
            const modal = document.getElementById(modalId);
            modal.style.display = 'flex';
            setTimeout(() => {
                modal.classList.add('active');
            }, 10);
            document.body.style.overflow = 'hidden';
        }
        
        function closeModal(modalId) {
            const modal = document.getElementById(modalId);
            modal.classList.remove('active');
            setTimeout(() => {
                modal.style.display = 'none';
            }, 300);
            document.body.style.overflow = 'auto';
        }
        
        // Close modals when clicking close button or overlay
        document.querySelectorAll('.close-modal, .overlay').forEach(element => {
            element.addEventListener('click', function(e) {
                if (e.target === this || e.target.classList.contains('close-modal')) {
                    document.querySelectorAll('.modal').forEach(modal => {
                        if (modal.classList.contains('active')) {
                            closeModal(modal.id);
                        }
                    });
                }
            });
        });
        
        // FAB Button
        document.getElementById('fabBtn').addEventListener('click', function() {
            openModal('addTeacherModal');
        });
        
        // Add Teacher
        document.getElementById('addTeacherBtn').addEventListener('click', function() {
            openModal('addTeacherModal');
        });
        
        document.getElementById('cancelTeacherBtn').addEventListener('click', function() {
            closeModal('addTeacherModal');
        });
        
        // Edit Teacher
        document.querySelectorAll('.edit-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const teacherId = this.getAttribute('data-id');
                
                fetch(`get_teacher_data.php?id=${teacherId}`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.error) {
                            alert('Error loading teacher data: ' + data.error);
                            return;
                        }
                        
                        document.getElementById('editTeacherId').value = teacherId;
                        document.getElementById('edit_first_name').value = data.teacher.first_name;
                        document.getElementById('edit_last_name').value = data.teacher.last_name;
                        document.getElementById('edit_phone').value = data.teacher.phone;
                        document.getElementById('edit_address').value = data.teacher.address || '';
                        document.getElementById('edit_specialization').value = data.teacher.specialization || '';
                        document.getElementById('edit_monthly_salary').value = data.teacher.monthly_salary;
                        document.getElementById('edit_salary_date').value = data.teacher.salary_date || 15;
                        
                        // Set course checkboxes
                        document.querySelectorAll('.course-checkbox').forEach(checkbox => {
                            checkbox.checked = data.courses.includes(parseInt(checkbox.value));
                        });
                        
                        openModal('editTeacherModal');
                    })
                    .catch(error => {
                        alert('Error loading teacher data: ' + error);
                    });
            });
        });
        
        document.getElementById('cancelEditTeacherBtn').addEventListener('click', function() {
            closeModal('editTeacherModal');
        });
        
        // Editable Salary Date
        document.querySelectorAll('.editable-date').forEach(dateEl => {
            const input = dateEl.querySelector('.salary-date-input');
            const saveBtn = dateEl.querySelector('.save-date-btn');
            const teacherId = dateEl.getAttribute('data-teacher-id');
            
            dateEl.addEventListener('click', function(e) {
                if (e.target === input || e.target === saveBtn) return;
                
                this.classList.add('editing');
                input.focus();
                saveBtn.style.display = 'inline-block';
            });
            
            saveBtn.addEventListener('click', function() {
                const newDate = parseInt(input.value);
                if (newDate < 1 || newDate > 31) {
                    alert('Salary date must be between 1 and 31');
                    return;
                }
                
                fetch('update_salary_date.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `teacher_id=${teacherId}&salary_date=${newDate}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        dateEl.setAttribute('data-salary-date', newDate);
                        const days = calculateDaysUntilSalary(newDate);
                        const countdownClass = days <= 2 ? 'urgent' : (days <= 5 ? 'warning' : 'normal');
                        
                        dateEl.querySelector('.date-display').innerHTML = `
                            <span class="countdown ${countdownClass}">${days} days</span>
                            <br>
                            <small>Dec ${newDate}</small>
                        `;
                        
                        dateEl.classList.remove('editing');
                        saveBtn.style.display = 'none';
                        showNotification('Salary due date updated successfully', 'success');
                    } else {
                        alert('Error: ' + (data.error || 'Failed to update salary date'));
                    }
                })
                .catch(error => {
                    alert('Error updating salary date: ' + error.message);
                });
            });
            
            input.addEventListener('keypress', function(e) {
                if (e.key === 'Enter') {
                    saveBtn.click();
                }
            });
            
            input.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    dateEl.classList.remove('editing');
                    saveBtn.style.display = 'none';
                    input.value = dateEl.getAttribute('data-salary-date');
                }
            });
        });
        
        function calculateDaysUntilSalary(salaryDate) {
            const today = new Date();
            let salaryDay = new Date(today.getFullYear(), today.getMonth(), salaryDate);
            if (salaryDay < today) {
                salaryDay = new Date(today.getFullYear(), today.getMonth() + 1, salaryDate);
            }
            const diffTime = Math.abs(salaryDay - today);
            return Math.ceil(diffTime / (1000 * 60 * 60 * 24));
        }
        
        // Advance Request
        document.querySelectorAll('.advance-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const teacherId = this.getAttribute('data-id');
                const salary = parseFloat(this.getAttribute('data-salary'));
                const remaining = parseFloat(this.getAttribute('data-remaining'));
                
                document.getElementById('advanceTeacherId').value = teacherId;
                document.getElementById('advanceAmount').max = remaining;
                document.getElementById('advanceAmount').value = '';
                document.getElementById('maxAdvanceAmount').textContent = Math.floor(remaining).toLocaleString();
                openModal('advanceModal');
            });
        });
        
        document.getElementById('cancelAdvanceBtn').addEventListener('click', function() {
            closeModal('advanceModal');
        });
        
        // Delete
        document.querySelectorAll('.delete-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const teacherId = this.getAttribute('data-id');
                document.getElementById('deleteTeacherId').value = teacherId;
                openModal('deleteModal');
            });
        });
        
        document.getElementById('cancelDeleteBtn').addEventListener('click', function() {
            closeModal('deleteModal');
        });
        
        // Search
        document.getElementById('searchBtn').addEventListener('click', function() {
            const searchValue = document.getElementById('searchInput').value.trim();
            if (searchValue) {
                window.location.href = `teachers.php?search=${encodeURIComponent(searchValue)}`;
            } else {
                window.location.href = 'teachers.php';
            }
        });
        
        document.getElementById('searchInput').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                document.getElementById('searchBtn').click();
            }
        });
        
        // Close messages
        document.querySelectorAll('.close-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                this.closest('.message').style.display = 'none';
            });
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
        
        function showNotification(message, type) {
            const notification = document.createElement('div');
            notification.className = `message ${type} animate-slide`;
            notification.innerHTML = `
                <span>${message}</span>
                <button class="close-btn">&times;</button>
            `;
            
            document.querySelector('.main-content').insertAdjacentElement('afterbegin', notification);
            
            notification.querySelector('.close-btn').addEventListener('click', function() {
                notification.style.display = 'none';
            });
            
            setTimeout(() => {
                notification.style.display = 'none';
            }, 5000);
        }
    </script>
</body>
</html>