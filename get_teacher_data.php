<?php
require_once 'config.php';

if (!isset($_GET['id'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Teacher ID is required']);
    exit();
}

$teacherId = $_GET['id'];

// Get teacher details including salary_date
$teacher = fetchOne("SELECT first_name, last_name, phone, address, specialization, monthly_salary, COALESCE(salary_date, 15) as salary_date FROM teachers WHERE id = ?", [$teacherId]);
if (!$teacher) {
    http_response_code(404);
    echo json_encode(['error' => 'Teacher not found']);
    exit();
}

// Get teacher courses
$courses = fetchAll("SELECT course_id FROM teacher_courses WHERE teacher_id = ?", [$teacherId]);
$courseIds = array_column($courses, 'course_id');

// Get advance history
$advances = getAdvanceHistory($teacherId);

echo json_encode([
    'teacher' => $teacher,
    'courses' => $courseIds,
    'advances' => $advances
]);
?>