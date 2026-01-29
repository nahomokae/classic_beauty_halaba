<?php
require_once 'config.php';
require_once 'auth.php';

// Handle form submissions
if ($_POST) {
    if (isset($_POST['update_settings'])) {
        $school_name = $_POST['school_name'];
        $school_address = $_POST['school_address'];
        $school_phone = $_POST['school_phone'];
        $school_email = $_POST['school_email'];
        $prepayment_percentage = $_POST['prepayment_percentage'];
        $payment_due_days = $_POST['payment_due_days'];
        $salary_date = $_POST['salary_date'];
        $max_advance_percentage = $_POST['max_advance_percentage'];
        
        // Update settings
        $stmt = $connection->prepare("UPDATE settings SET 
            school_name = ?, school_address = ?, school_phone = ?, school_email = ?,
            prepayment_percentage = ?, payment_due_days = ?, salary_date = ?, max_advance_percentage = ?
            WHERE id = 1");
        $stmt->bind_param("ssssiiii", $school_name, $school_address, $school_phone, $school_email,
            $prepayment_percentage, $payment_due_days, $salary_date, $max_advance_percentage);
        $stmt->execute();
        
        redirect('settings.php?success=Settings updated successfully');
    }
}

// Get current settings
$settings = fetchOne("SELECT * FROM settings LIMIT 1");
$courses = fetchAll("SELECT * FROM courses ORDER BY name");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings | Classic Beauty Halaba</title>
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

        /* Settings Group */
        .settings-group {
            margin-bottom: 2rem;
            padding-bottom: 1.5rem;
            border-bottom: 1px solid var(--light-gray);
        }

        .settings-group h3 {
            margin-bottom: 1rem;
            color: var(--secondary);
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
                <li><a href="students.php"><i class="fas fa-user-graduate"></i> Students</a></li>
                <li><a href="teachers.php"><i class="fas fa-chalkboard-teacher"></i> Teachers</a></li>
                <li><a href="courses.php"><i class="fas fa-book-open"></i> Courses</a></li>
                <li><a href="billing.php"><i class="fas fa-file-invoice-dollar"></i> Billing</a></li>
                <li><a href="reports.php"><i class="fas fa-chart-bar"></i> Reports</a></li>
                <li><a href="settings.php" class="active"><i class="fas fa-cog"></i> Settings</a></li>
            </ul>
        </aside>

        <!-- Main Content Area -->
        <main class="main-content">
            <div class="page-title">
                <h1>System Settings</h1>
                <button class="btn btn-primary" id="saveSettingsBtn">
                    <i class="fas fa-save"></i> Save Changes
                </button>
            </div>

            <!-- Success Message -->
            <?php if (isset($_GET['success'])): ?>
            <div style="background: rgba(0, 184, 148, 0.2); color: var(--success); padding: 1rem; border-radius: 8px; margin-bottom: 1.5rem;">
                <?php echo htmlspecialchars($_GET['success']); ?>
            </div>
            <?php endif; ?>

            <div class="form-container">
                <form method="POST" id="settingsForm">
                    <!-- School Information -->
                    <div class="settings-group">
                        <h3>School Information</h3>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="school_name">School Name</label>
                                <input type="text" name="school_name" id="school_name" class="form-control" value="<?php echo htmlspecialchars($settings['school_name']); ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="school_address">Address</label>
                                <input type="text" name="school_address" id="school_address" class="form-control" value="<?php echo htmlspecialchars($settings['school_address']); ?>" required>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="school_phone">Phone</label>
                                <input type="text" name="school_phone" id="school_phone" class="form-control" value="<?php echo htmlspecialchars($settings['school_phone']); ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="school_email">Email</label>
                                <input type="email" name="school_email" id="school_email" class="form-control" value="<?php echo htmlspecialchars($settings['school_email']); ?>" required>
                            </div>
                        </div>
                    </div>

                    <!-- Payment Settings -->
                    <div class="settings-group">
                        <h3>Payment Settings</h3>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="prepayment_percentage">Prepayment Percentage</label>
                                <input type="number" name="prepayment_percentage" id="prepayment_percentage" class="form-control" value="<?php echo $settings['prepayment_percentage']; ?>" min="0" max="100" required>
                                <small>Percentage students must pay upfront</small>
                            </div>
                            <div class="form-group">
                                <label for="payment_due_days">Payment Due Days</label>
                                <input type="number" name="payment_due_days" id="payment_due_days" class="form-control" value="<?php echo $settings['payment_due_days']; ?>" min="1" required>
                                <small>Days after course start to pay balance</small>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="salary_date">Teacher Salary Date</label>
                                <input type="number" name="salary_date" id="salary_date" class="form-control" value="<?php echo $settings['salary_date']; ?>" min="1" max="31" required>
                                <small>Day of month for teacher salary payment</small>
                            </div>
                            <div class="form-group">
                                <label for="max_advance_percentage">Max Advance Percentage</label>
                                <input type="number" name="max_advance_percentage" id="max_advance_percentage" class="form-control" value="<?php echo $settings['max_advance_percentage']; ?>" min="0" max="100" required>
                                <small>Maximum advance as percentage of salary</small>
                            </div>
                        </div>
                    </div>

                    <!-- Course Settings -->
                    <div class="settings-group">
                        <h3>Course Settings</h3>
                        <div class="table-container">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Course</th>
                                        <th>Price (Birr)</th>
                                        <th>Duration (Days)</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($courses as $course): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($course['name']); ?></td>
                                        <td><input type="number" name="course_price[<?php echo $course['id']; ?>]" class="form-control" value="<?php echo $course['price']; ?>" min="0" step="100"></td>
                                        <td><input type="number" name="course_duration[<?php echo $course['id']; ?>]" class="form-control" value="<?php echo $course['duration_days']; ?>" min="1"></td>
                                        <td>
                                            <button type="button" class="btn btn-danger" onclick="deleteCourse(<?php echo $course['id']; ?>)">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <button type="button" class="btn btn-primary" style="margin-top: 1rem;" onclick="addNewCourse()">
                            <i class="fas fa-plus"></i> Add New Course
                        </button>
                    </div>

                    <input type="hidden" name="update_settings" value="1">
                </form>
            </div>
        </main>
    </div>

    <!-- Delete Course Modal -->
    <div class="modal" id="deleteCourseModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; justify-content: center; align-items: center;">
        <div style="background: white; border-radius: 12px; width: 90%; max-width: 400px; padding: 2rem; box-shadow: 0 10px 30px rgba(0,0,0,0.2);">
            <h3 style="margin-bottom: 1rem;">Confirm Deletion</h3>
            <p>Are you sure you want to delete this course? This action cannot be undone.</p>
            <form method="POST" action="courses.php">
                <input type="hidden" name="delete_course" value="1">
                <input type="hidden" name="id" id="deleteCourseId">
                <div style="text-align: right; margin-top: 1.5rem;">
                    <button type="button" class="btn" onclick="document.getElementById('deleteCourseModal').style.display='none'" style="background: var(--light-gray); color: var(--dark);">Cancel</button>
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

        // Save Settings
        document.getElementById('saveSettingsBtn').addEventListener('click', function() {
            document.getElementById('settingsForm').submit();
        });

        // Delete Course
        function deleteCourse(courseId) {
            document.getElementById('deleteCourseId').value = courseId;
            document.getElementById('deleteCourseModal').style.display = 'flex';
        }

        // Add New Course
        function addNewCourse() {
            alert('In a full implementation, this would open a form to add a new course.');
            // Redirect to courses.php for adding new course
            window.location.href = 'courses.php';
        }
    </script>
</body>
</html>