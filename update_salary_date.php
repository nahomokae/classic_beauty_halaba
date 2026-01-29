<?php
require_once 'config.php';
require_once 'auth.php';

// Set proper content type for JSON response
header('Content-Type: application/json');

// Check if it's a POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['error' => 'Invalid request method. POST required']);
    exit();
}

// Get parameters from POST data
$teacher_id = $_POST['teacher_id'] ?? null;
$salary_date = $_POST['salary_date'] ?? null;

// Validate input
if ($teacher_id === null || $salary_date === null) {
    echo json_encode(['error' => 'Missing required parameters: teacher_id and salary_date']);
    exit();
}

if (!is_numeric($teacher_id) || !is_numeric($salary_date)) {
    echo json_encode(['error' => 'Invalid input: teacher_id and salary_date must be numbers']);
    exit();
}

if ($salary_date < 1 || $salary_date > 31) {
    echo json_encode(['error' => 'Salary date must be between 1 and 31']);
    exit();
}

// Update teacher's salary date
$sql = "UPDATE teachers SET salary_date = ? WHERE id = ?";
$stmt = $connection->prepare($sql);
$stmt->bind_param("ii", $salary_date, $teacher_id);

if ($stmt->execute()) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['error' => 'Database error: ' . $stmt->error]);
}

$stmt->close();
?>