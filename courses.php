<?php
require_once 'config.php';
require_once 'auth.php';

// Handle form submissions
if ($_POST) {
    if (isset($_POST['add_course'])) {
        $name = $_POST['name'];
        $price = $_POST['price'];
        $duration = $_POST['duration'];
        
        $stmt = $connection->prepare("INSERT INTO courses (name, price, duration_days) VALUES (?, ?, ?)");
        $stmt->bind_param("sdi", $name, $price, $duration);
        $stmt->execute();
        
        redirect('courses.php?success=Course added successfully');
    }
    
    if (isset($_POST['update_course'])) {
        $id = $_POST['id'];
        $name = $_POST['name'];
        $price = $_POST['price'];
        $duration = $_POST['duration'];
        
        $stmt = $connection->prepare("UPDATE courses SET name = ?, price = ?, duration_days = ? WHERE id = ?");
        $stmt->bind_param("sdii", $name, $price, $duration, $id);
        $stmt->execute();
        
        redirect('courses.php?success=Course updated successfully');
    }
    
    if (isset($_POST['delete_course'])) {
        $id = $_POST['id'];
        executeQuery("DELETE FROM courses WHERE id = ?", [$id]);
        redirect('courses.php?success=Course deleted successfully');
    }
}

// Get courses
$courses = fetchAll("SELECT * FROM courses ORDER BY name");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Courses | Classic Beauty Halaba</title>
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
            <a href="courses.php" class="active">Courses</a>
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
                <li><a href="courses.php" class="active"><i class="fas fa-book-open"></i> Courses</a></li>
                <li><a href="billing.php"><i class="fas fa-file-invoice-dollar"></i> Billing</a></li>
                <li><a href="reports.php"><i class="fas fa-chart-bar"></i> Reports</a></li>
                <li><a href="settings.php"><i class="fas fa-cog"></i> Settings</a></li>
            </ul>
        </aside>

        <!-- Main Content Area -->
        <main class="main-content">
            <div class="page-title">
                <h1>Courses Management</h1>
                <button class="btn btn-primary" id="addCourseBtn">
                    <i class="fas fa-plus"></i> Add New Course
                </button>
            </div>

            <!-- Success/Error Messages -->
            <?php if (isset($_GET['success'])): ?>
            <div style="background: rgba(0, 184, 148, 0.2); color: var(--success); padding: 1rem; border-radius: 8px; margin-bottom: 1.5rem;">
                <?php echo htmlspecialchars($_GET['success']); ?>
            </div>
            <?php endif; ?>
            
            <?php if (isset($_GET['error'])): ?>
            <div style="background: rgba(255, 118, 117, 0.2); color: var(--danger); padding: 1rem; border-radius: 8px; margin-bottom: 1.5rem;">
                <?php echo htmlspecialchars($_GET['error']); ?>
            </div>
            <?php endif; ?>

            <!-- Add Course Form -->
            <div class="form-container" id="courseForm" style="display: none;">
                <h2 style="margin-bottom: 1.5rem;">Add New Course</h2>
                <form method="POST">
                    <div class="form-group">
                        <label for="courseName">Course Name</label>
                        <input type="text" name="name" id="courseName" class="form-control" placeholder="Enter course name" required>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="coursePrice">Price (Birr)</label>
                            <input type="number" name="price" id="coursePrice" class="form-control" placeholder="Enter price" required min="0" step="100">
                        </div>
                        <div class="form-group">
                            <label for="courseDuration">Duration (Days)</label>
                            <input type="number" name="duration" id="courseDuration" class="form-control" placeholder="Enter duration" required min="1">
                        </div>
                    </div>
                    <div class="form-group" style="text-align: right;">
                        <input type="hidden" name="add_course" value="1">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Add Course
                        </button>
                        <button type="button" class="btn" id="cancelCourseBtn" style="background: var(--light-gray); color: var(--dark);">
                            Cancel
                        </button>
                    </div>
                </form>
            </div>

            <!-- Courses Table -->
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Course</th>
                            <th>Price (Birr)</th>
                            <th>Duration</th>
                            <th>Students Enrolled</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($courses as $course): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($course['name']); ?></td>
                            <td><?php echo number_format($course['price'], 0); ?></td>
                            <td><?php echo $course['duration_days']; ?> days</td>
                            <td>
                                <?php 
                                $enrollment = fetchOne("SELECT COUNT(*) as total FROM student_courses WHERE course_id = ?", [$course['id']]);
                                echo $enrollment['total'];
                                ?>
                            </td>
                            <td>
                                <button class="btn edit-btn" style="background: transparent; color: var(--secondary);" data-id="<?php echo $course['id']; ?>" data-name="<?php echo htmlspecialchars($course['name']); ?>" data-price="<?php echo $course['price']; ?>" data-duration="<?php echo $course['duration_days']; ?>">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button class="btn delete-btn" style="background: transparent; color: var(--danger);" data-id="<?php echo $course['id']; ?>">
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

    <!-- Edit Course Modal -->
    <div class="modal" id="editCourseModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; justify-content: center; align-items: center;">
        <div style="background: white; border-radius: 12px; width: 90%; max-width: 500px; padding: 2rem; box-shadow: 0 10px 30px rgba(0,0,0,0.2);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; padding-bottom: 1rem; border-bottom: 1px solid var(--light-gray);">
                <h2>Edit Course</h2>
                <button style="background: none; border: none; font-size: 1.5rem; cursor: pointer; color: var(--gray);" onclick="document.getElementById('editCourseModal').style.display='none'">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="update_course" value="1">
                <input type="hidden" name="id" id="editCourseId">
                <div class="form-group">
                    <label for="editCourseName">Course Name</label>
                    <input type="text" name="name" id="editCourseName" class="form-control" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="editCoursePrice">Price (Birr)</label>
                        <input type="number" name="price" id="editCoursePrice" class="form-control" required min="0" step="100">
                    </div>
                    <div class="form-group">
                        <label for="editCourseDuration">Duration (Days)</label>
                        <input type="number" name="duration" id="editCourseDuration" class="form-control" required min="1">
                    </div>
                </div>
                <div style="text-align: right; margin-top: 1.5rem;">
                    <button type="button" class="btn" onclick="document.getElementById('editCourseModal').style.display='none'" style="background: var(--light-gray); color: var(--dark);">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Course</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div class="modal" id="deleteModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; justify-content: center; align-items: center;">
        <div style="background: white; border-radius: 12px; width: 90%; max-width: 400px; padding: 2rem; box-shadow: 0 10px 30px rgba(0,0,0,0.2);">
            <h3 style="margin-bottom: 1rem;">Confirm Deletion</h3>
            <p>Are you sure you want to delete this course? This action cannot be undone.</p>
            <form method="POST">
                <input type="hidden" name="delete_course" value="1">
                <input type="hidden" name="id" id="deleteCourseId">
                <div style="text-align: right; margin-top: 1.5rem;">
                    <button type="button" class="btn" onclick="document.getElementById('deleteModal').style.display='none'" style="background: var(--light-gray); color: var(--dark);">Cancel</button>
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

        // Course Form Toggle
        document.getElementById('addCourseBtn').addEventListener('click', function() {
            document.getElementById('courseForm').style.display = 'block';
        });

        document.getElementById('cancelCourseBtn').addEventListener('click', function() {
            document.getElementById('courseForm').style.display = 'none';
        });

        // Edit functionality
        document.querySelectorAll('.edit-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const id = this.getAttribute('data-id');
                const name = this.getAttribute('data-name');
                const price = this.getAttribute('data-price');
                const duration = this.getAttribute('data-duration');
                
                document.getElementById('editCourseId').value = id;
                document.getElementById('editCourseName').value = name;
                document.getElementById('editCoursePrice').value = price;
                document.getElementById('editCourseDuration').value = duration;
                
                document.getElementById('editCourseModal').style.display = 'flex';
            });
        });

        // Delete functionality
        document.querySelectorAll('.delete-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const courseId = this.getAttribute('data-id');
                document.getElementById('deleteCourseId').value = courseId;
                document.getElementById('deleteModal').style.display = 'flex';
            });
        });
    </script>
</body>
</html>