<?php
require_once 'config.php';
require_once 'auth.php';

// Handle form submissions
if ($_POST) {
    if (isset($_POST['pay_student'])) {
        $student_course_id = $_POST['student_course_id'];
        executeQuery("UPDATE student_courses SET payment_status = 'paid' WHERE id = ?", [$student_course_id]);
        redirect('billing.php?success=Payment recorded successfully');
    }
    
    if (isset($_POST['pay_teacher'])) {
        $teacher_id = $_POST['teacher_id'];
        // In a real system, we would process payment and update records
        // For demo, we'll just mark advances as deducted
        executeQuery("UPDATE salary_advances SET deducted = TRUE, deducted_at = NOW() WHERE teacher_id = ? AND deducted = FALSE", [$teacher_id]);
        redirect('billing.php?success=Salary paid successfully');
    }
}

// Get student payments
$student_payments = fetchAll("
    SELECT sc.id, s.first_name, s.last_name, c.name as course_name, 
           sc.prepayment_amount, sc.balance_amount, 
           (sc.prepayment_amount + sc.balance_amount) as total_amount,
           sc.payment_status, sc.end_date
    FROM student_courses sc
    JOIN students s ON sc.student_id = s.id
    JOIN courses c ON sc.course_id = c.id
    ORDER BY sc.created_at DESC
");

// Get teacher salaries
$teacher_salaries = fetchAll("
    SELECT t.id, t.first_name, t.last_name, t.monthly_salary,
           COALESCE(SUM(sa.amount), 0) as advance_taken,
           (t.monthly_salary - COALESCE(SUM(sa.amount), 0)) as net_salary
    FROM teachers t
    LEFT JOIN salary_advances sa ON t.id = sa.teacher_id AND sa.deducted = FALSE
    GROUP BY t.id
    ORDER BY t.created_at DESC
");

// Get salary advances
$salary_advances = fetchAll("
    SELECT sa.id, t.first_name, t.last_name, sa.amount, sa.reason, 
           sa.status, sa.requested_at, sa.approved_at
    FROM salary_advances sa
    JOIN teachers t ON sa.teacher_id = t.id
    ORDER BY sa.requested_at DESC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Billing | Classic Beauty Halaba</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* Same CSS as previous files */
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

        .form-control {
            width: 100%;
            padding: 0.8rem 1rem;
            border: 1px solid var(--light-gray);
            border-radius: 8px;
            font-family: 'Poppins', sans-serif;
            font-size: 1rem;
            transition: var(--transition);
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(255, 122, 162, 0.2);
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

        /* Tabs */
        .tabs {
            display: flex;
            margin-bottom: 1.5rem;
            border-bottom: 1px solid var(--light-gray);
        }

        .tab {
            padding: 0.8rem 1.5rem;
            cursor: pointer;
            font-weight: 500;
            color: var(--gray);
            border-bottom: 3px solid transparent;
        }

        .tab.active {
            color: var(--primary);
            border-bottom: 3px solid var(--primary);
        }

        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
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
        }

        @media (max-width: 768px) {
            .form-row {
                flex-direction: column;
                gap: 0;
            }
            
            .page-title {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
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
            <a href="students.php">Students</a>
            <a href="teachers.php">Teachers</a>
            <a href="courses.php">Courses</a>
            <a href="billing.php" class="active">Billing</a>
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
                <li><a href="students.php"><i class="fas fa-user-graduate"></i> Students</a></li>
                <li><a href="teachers.php"><i class="fas fa-chalkboard-teacher"></i> Teachers</a></li>
                <li><a href="courses.php"><i class="fas fa-book-open"></i> Courses</a></li>
                <li><a href="billing.php" class="active"><i class="fas fa-file-invoice-dollar"></i> Billing</a></li>
                <li><a href="reports.php"><i class="fas fa-chart-bar"></i> Reports</a></li>
                <li><a href="settings.php"><i class="fas fa-cog"></i> Settings</a></li>
            </ul>
        </aside>

        <!-- Main Content Area -->
        <main class="main-content">
            <div class="page-title">
                <h1>Billing & Payments</h1>
                <button class="btn btn-primary">
                    <i class="fas fa-plus"></i> New Payment
                </button>
            </div>

            <!-- Success Message -->
            <?php if (isset($_GET['success'])): ?>
            <div style="background: rgba(0, 184, 148, 0.2); color: var(--success); padding: 1rem; border-radius: 8px; margin-bottom: 1.5rem;">
                <?php echo htmlspecialchars($_GET['success']); ?>
            </div>
            <?php endif; ?>

            <!-- Tabs -->
            <div class="tabs">
                <div class="tab active" data-tab="student-payments">Student Payments</div>
                <div class="tab" data-tab="teacher-salaries">Teacher Salaries</div>
                <div class="tab" data-tab="advances">Salary Advances</div>
            </div>

            <!-- Student Payments Tab -->
            <div class="tab-content active" id="student-payments">
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Course</th>
                                <th>Total Amount</th>
                                <th>Paid</th>
                                <th>Balance</th>
                                <th>Due Date</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($student_payments as $payment): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($payment['first_name'] . ' ' . $payment['last_name']); ?></td>
                                <td><?php echo htmlspecialchars($payment['course_name']); ?></td>
                                <td><?php echo number_format($payment['total_amount'], 0); ?> Birr</td>
                                <td><?php echo number_format($payment['prepayment_amount'], 0); ?> Birr</td>
                                <td><?php echo number_format($payment['balance_amount'], 0); ?> Birr</td>
                                <td><?php echo date('M j, Y', strtotime($payment['end_date'])); ?></td>
                                <td>
                                    <?php if ($payment['payment_status'] == 'paid'): ?>
                                        <span class="status-badge status-active">Paid</span>
                                    <?php elseif ($payment['payment_status'] == 'overdue'): ?>
                                        <span class="status-badge status-overdue">Overdue</span>
                                    <?php else: ?>
                                        <span class="status-badge status-pending">Partial</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($payment['payment_status'] != 'paid'): ?>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="pay_student" value="1">
                                        <input type="hidden" name="student_course_id" value="<?php echo $payment['id']; ?>">
                                        <button type="submit" class="btn btn-success">
                                            <i class="fas fa-money-bill"></i> Pay Now
                                        </button>
                                    </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Teacher Salaries Tab -->
            <div class="tab-content" id="teacher-salaries">
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Teacher</th>
                                <th>Salary</th>
                                <th>Advance Taken</th>
                                <th>Net Salary</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($teacher_salaries as $salary): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($salary['first_name'] . ' ' . $salary['last_name']); ?></td>
                                <td><?php echo number_format($salary['monthly_salary'], 0); ?> Birr</td>
                                <td><?php echo number_format($salary['advance_taken'], 0); ?> Birr</td>
                                <td><?php echo number_format($salary['net_salary'], 0); ?> Birr</td>
                                <td>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="pay_teacher" value="1">
                                        <input type="hidden" name="teacher_id" value="<?php echo $salary['id']; ?>">
                                        <button type="submit" class="btn btn-success">
                                            <i class="fas fa-money-bill"></i> Pay Salary
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Salary Advances Tab -->
            <div class="tab-content" id="advances">
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Teacher</th>
                                <th>Advance Amount</th>
                                <th>Requested Date</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($salary_advances as $advance): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($advance['first_name'] . ' ' . $advance['last_name']); ?></td>
                                <td><?php echo number_format($advance['amount'], 0); ?> Birr</td>
                                <td><?php echo date('M j, Y', strtotime($advance['requested_at'])); ?></td>
                                <td>
                                    <?php if ($advance['status'] == 'approved'): ?>
                                        <span class="status-badge status-advance">Approved</span>
                                    <?php elseif ($advance['status'] == 'pending'): ?>
                                        <span class="status-badge status-pending">Pending</span>
                                    <?php else: ?>
                                        <span class="status-badge status-overdue">Rejected</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($advance['status'] == 'pending'): ?>
                                    <button class="btn btn-success">
                                        <i class="fas fa-check"></i> Approve
                                    </button>
                                    <button class="btn btn-danger">
                                        <i class="fas fa-times"></i> Reject
                                    </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <script>
        // Mobile Toggle
        document.getElementById('mobileToggle').addEventListener('click', function() {
            document.getElementById('sidebar').classList.toggle('active');
        });

        // Tabs
        document.querySelectorAll('.tab').forEach(tab => {
            tab.addEventListener('click', function() {
                // Remove active class from all tabs
                document.querySelectorAll('.tab').forEach(t => {
                    t.classList.remove('active');
                });
                
                // Add active class to clicked tab
                this.classList.add('active');
                
                // Hide all tab content
                document.querySelectorAll('.tab-content').forEach(content => {
                    content.classList.remove('active');
                });
                
                // Show corresponding content
                const tabId = this.getAttribute('data-tab');
                document.getElementById(tabId).classList.add('active');
            });
        });
    </script>
</body>
</html>