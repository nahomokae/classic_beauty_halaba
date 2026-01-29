<?php
require_once 'config.php';
require_once 'auth.php';

// Get settings
$settings = fetchOne("SELECT * FROM settings LIMIT 1");

// Dashboard statistics
$stats = [
    'students' => fetchOne("SELECT COUNT(*) as total FROM students")['total'],
    'teachers' => fetchOne("SELECT COUNT(*) as total FROM teachers")['total'],
    'courses' => fetchOne("SELECT COUNT(*) as total FROM courses")['total'],
    'revenue' => fetchOne("SELECT COALESCE(SUM(prepayment_amount + balance_amount), 0) as total FROM student_courses WHERE payment_status IN ('partial', 'paid')")['total'],
    'overdue' => fetchOne("SELECT COUNT(*) as total FROM student_courses WHERE payment_status = 'overdue'")['total']
];

// Recent activities
$activities = [];
$student_regs = fetchAll("SELECT 'New student registration' as activity, CONCAT(first_name, ' ', last_name) as user, created_at as date FROM students ORDER BY created_at DESC LIMIT 2");
foreach ($student_regs as $reg) {
    $activities[] = $reg;
}

$attendance_logs = fetchAll("SELECT 'Attendance recorded' as activity, 'Makeup Course' as user, attendance_date as date FROM attendance ORDER BY attendance_date DESC LIMIT 2");
foreach ($attendance_logs as $log) {
    $activities[] = $log;
}

$advance_requests = fetchAll("SELECT 'Salary advance requested' as activity, CONCAT(t.first_name, ' ', t.last_name) as user, sa.requested_at as date FROM salary_advances sa JOIN teachers t ON sa.teacher_id = t.id ORDER BY sa.requested_at DESC LIMIT 2");
foreach ($advance_requests as $req) {
    $activities[] = $req;
}

// Sort activities by date
usort($activities, function($a, $b) {
    return strtotime($b['date']) - strtotime($a['date']);
});
$activities = array_slice($activities, 0, 5);

// Revenue data for chart
$revenue_data = [];
for ($i = 5; $i >= 0; $i--) {
    $month = date('Y-m', strtotime("-$i months"));
    $revenue = fetchOne("SELECT COALESCE(SUM(prepayment_amount + balance_amount), 0) as total FROM student_courses WHERE payment_status IN ('partial', 'paid') AND MONTH(created_at) = MONTH('$month-01') AND YEAR(created_at) = YEAR('$month-01')")['total'];
    $revenue_data[] = [
        'month' => date('M', strtotime($month)),
        'revenue' => (float)$revenue
    ];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Classic Beauty Halaba | Dashboard</title>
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

        /* Dashboard Cards */
        .dashboard-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: var(--card-shadow);
            transition: var(--transition);
            position: relative;
            overflow: hidden;
        }

        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 6px 25px rgba(0, 0, 0, 0.1);
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }

        .card-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }

        .bg-primary {
            background: rgba(255, 122, 162, 0.2);
            color: var(--primary);
        }

        .bg-secondary {
            background: rgba(108, 92, 231, 0.2);
            color: var(--secondary);
        }

        .bg-success {
            background: rgba(0, 184, 148, 0.2);
            color: var(--success);
        }

        .bg-warning {
            background: rgba(253, 203, 110, 0.2);
            color: var(--warning);
        }

        .bg-danger {
            background: rgba(255, 118, 117, 0.2);
            color: var(--danger);
        }

        .card-value {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }

        .card-title {
            color: var(--gray);
            font-size: 0.9rem;
        }

        .card-change {
            font-size: 0.9rem;
            font-weight: 600;
        }

        .positive {
            color: var(--success);
        }

        .negative {
            color: var(--danger);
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

        /* Charts */
        .chart-container {
            height: 300px;
            margin: 1.5rem 0;
            position: relative;
        }

        .chart-bar {
            position: absolute;
            bottom: 0;
            width: 40px;
            background: var(--primary);
            border-radius: 4px 4px 0 0;
            display: flex;
            flex-direction: column;
            justify-content: flex-end;
            align-items: center;
            padding-bottom: 5px;
            color: white;
            font-weight: 600;
            font-size: 0.8rem;
        }

        .chart-label {
            position: absolute;
            bottom: -25px;
            font-size: 0.8rem;
            color: var(--gray);
            text-align: center;
            width: 60px;
            left: 50%;
            transform: translateX(-50%);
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
            
            .dashboard-cards {
                grid-template-columns: 1fr;
            }
            
            .page-title {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }
            
            .chart-container {
                height: 200px;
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
            <a href="index.php" class="active">Dashboard</a>
            <a href="students.php">Students</a>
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
                <li><a href="index.php" class="active"><i class="fas fa-home"></i> Dashboard</a></li>
                <li><a href="students.php"><i class="fas fa-user-graduate"></i> Students</a></li>
                <li><a href="teachers.php"><i class="fas fa-chalkboard-teacher"></i> Teachers</a></li>
                <li><a href="courses.php"><i class="fas fa-book-open"></i> Courses</a></li>
                <li><a href="billing.php"><i class="fas fa-file-invoice-dollar"></i> Billing</a></li>
                <li><a href="reports.php"><i class="fas fa-chart-bar"></i> Reports</a></li>
                <li><a href="settings.php"><i class="fas fa-cog"></i> Settings</a></li>
            </ul>
        </aside>

        <!-- Main Content Area -->
        <main class="main-content">
            <!-- Dashboard Page -->
            <div id="dashboardPage">
                <div class="page-title">
                    <h1>Dashboard</h1>
                    <div style="display: flex; gap: 10px;">
                        <button class="btn btn-outline">
                            <i class="fas fa-download"></i> Export
                        </button>
                        <button class="btn btn-primary" onclick="location.reload()">
                            <i class="fas fa-sync"></i> Refresh
                        </button>
                    </div>
                </div>

                <!-- Dashboard Cards -->
                <div class="dashboard-cards">
                    <div class="card animate">
                        <div class="card-header">
                            <div>
                                <div class="card-value"><?php echo $stats['students']; ?></div>
                                <div class="card-title">Active Students</div>
                            </div>
                            <div class="card-icon bg-primary">
                                <i class="fas fa-user-graduate"></i>
                            </div>
                        </div>
                        <div class="card-change positive">
                            <i class="fas fa-arrow-up"></i> 12% from last month
                        </div>
                    </div>

                    <div class="card animate">
                        <div class="card-header">
                            <div>
                                <div class="card-value"><?php echo $stats['teachers']; ?></div>
                                <div class="card-title">Teachers</div>
                            </div>
                            <div class="card-icon bg-secondary">
                                <i class="fas fa-chalkboard-teacher"></i>
                            </div>
                        </div>
                        <div class="card-change positive">
                            <i class="fas fa-arrow-up"></i> 2 new teachers
                        </div>
                    </div>

                    <div class="card animate">
                        <div class="card-header">
                            <div>
                                <div class="card-value"><?php echo number_format($stats['revenue'], 0); ?> Birr</div>
                                <div class="card-title">Total Revenue</div>
                            </div>
                            <div class="card-icon bg-success">
                                <i class="fas fa-sack-dollar"></i>
                            </div>
                        </div>
                        <div class="card-change positive">
                            <i class="fas fa-arrow-up"></i> 18% from last month
                        </div>
                    </div>

                    <div class="card animate">
                        <div class="card-header">
                            <div>
                                <div class="card-value"><?php echo $stats['overdue']; ?></div>
                                <div class="card-title">Payment Overdue</div>
                            </div>
                            <div class="card-icon bg-warning">
                                <i class="fas fa-exclamation-triangle"></i>
                            </div>
                        </div>
                        <div class="card-change negative">
                            <i class="fas fa-arrow-down"></i> 2 resolved today
                        </div>
                    </div>
                </div>

                <!-- Revenue Chart -->
                <div class="card animate">
                    <h2 style="margin-bottom: 1.5rem;">Revenue Overview</h2>
                    <div class="chart-container" id="revenueChart">
                        <!-- Bars will be generated by JS -->
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-top: 10px;">
                        <?php foreach ($revenue_data as $data): ?>
                            <span><?php echo $data['month']; ?></span>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Recent Activities -->
                <div class="table-container animate">
                    <h2 style="padding: 1.5rem 1.5rem 0.5rem; font-size: 1.3rem;">Recent Activities</h2>
                    <table>
                        <thead>
                            <tr>
                                <th>Activity</th>
                                <th>User</th>
                                <th>Date</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($activities as $activity): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($activity['activity']); ?></td>
                                <td><?php echo htmlspecialchars($activity['user']); ?></td>
                                <td><?php echo date('M j, Y', strtotime($activity['date'])); ?></td>
                                <td>
                                    <?php if (strpos($activity['activity'], 'advance') !== false): ?>
                                        <span class="status-badge status-advance">Approved</span>
                                    <?php elseif (strpos($activity['activity'], 'Attendance') !== false): ?>
                                        <span class="status-badge status-active">Present</span>
                                    <?php else: ?>
                                        <span class="status-badge status-active">Completed</span>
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

        // Initialize dashboard
        document.addEventListener('DOMContentLoaded', function() {
            // Animate cards on load
            setTimeout(() => {
                document.querySelectorAll('.animate').forEach(el => {
                    el.style.opacity = '1';
                    el.style.transform = 'translateY(0)';
                });
            }, 300);
            
            // Generate revenue chart
            const chartContainer = document.getElementById('revenueChart');
            const revenueData = <?php echo json_encode(array_column($revenue_data, 'revenue')); ?>;
            const maxValue = Math.max(...revenueData);
            
            chartContainer.innerHTML = '';
            revenueData.forEach((value, index) => {
                if (maxValue === 0) maxValue = 1;
                const height = (value / maxValue) * 250;
                const bar = document.createElement('div');
                bar.className = 'chart-bar';
                bar.style.height = `${height}px`;
                bar.style.left = `${(index * 15) + 10}%`;
                bar.innerHTML = `<span>${Math.round(value)}</span>`;
                chartContainer.appendChild(bar);
            });
        });
    </script>
</body>
</html>