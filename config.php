<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'classic_beauty_halaba');

// Create connection
$connection = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if ($connection->connect_error) {
    die("Connection failed: " . $connection->connect_error);
}

// Set charset to UTF-8
$connection->set_charset("utf8");

// Helper functions
function executeQuery($sql, $params = []) {
    global $connection;
    $stmt = $connection->prepare($sql);
    if (!empty($params)) {
        $types = str_repeat('s', count($params));
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    return $stmt;
}

function fetchAll($sql, $params = []) {
    $result = executeQuery($sql, $params)->get_result();
    return $result->fetch_all(MYSQLI_ASSOC);
}

function fetchOne($sql, $params = []) {
    $result = executeQuery($sql, $params)->get_result();
    return $result->fetch_assoc();
}

function redirect($url) {
    header("Location: $url");
    exit();
}

// Calculate days until salary (with teacher-specific date)
function daysUntilSalary($salaryDate) {
    $today = new DateTime();
    $salaryDay = new DateTime($today->format('Y-m') . '-' . str_pad($salaryDate, 2, '0', STR_PAD_LEFT));
    
    // If salary day has passed this month, set to next month
    if ($salaryDay < $today) {
        $salaryDay->modify('+1 month');
    }
    
    $interval = $today->diff($salaryDay);
    return $interval->days;
}

// Calculate countdown for student payment
function daysUntilPaymentDue($endDate) {
    $today = new DateTime();
    $dueDate = new DateTime($endDate);
    $interval = $today->diff($dueDate);
    
    if ($dueDate < $today) {
        return -1 * $interval->days; // Overdue
    }
    return $interval->days;
}

// Calculate total advance for teacher
function getTotalAdvance($teacherId) {
    $result = fetchOne("SELECT COALESCE(SUM(amount), 0) as total FROM salary_advances WHERE teacher_id = ? AND status = 'approved'", [$teacherId]);
    return $result['total'];
}

// Calculate remaining advance limit
function getRemainingAdvanceLimit($teacherId, $maxPercentage) {
    $teacher = fetchOne("SELECT monthly_salary FROM teachers WHERE id = ?", [$teacherId]);
    if (!$teacher) {
        return 0;
    }
    $totalAdvance = getTotalAdvance($teacherId);
    $maxAdvance = $teacher['monthly_salary'] * ($maxPercentage / 100);
    $remaining = $maxAdvance - $totalAdvance;
    return $remaining > 0 ? $remaining : 0;
}

// Get advance history for teacher
function getAdvanceHistory($teacherId) {
    return fetchAll("SELECT amount, reason, requested_at FROM salary_advances WHERE teacher_id = ? ORDER BY requested_at DESC", [$teacherId]);
}
?>