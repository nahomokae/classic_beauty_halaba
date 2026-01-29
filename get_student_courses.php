<?php
require_once 'config.php';

if (!isset($_GET['id'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Student ID is required']);
    exit();
}

$studentId = $_GET['id'];

// Get student courses with attendance records
$courses = fetchAll("
    SELECT 
        c.id,
        c.name,
        c.duration_days,
        sc.start_date,
        sc.end_date,
        sc.days_attended
    FROM courses c
    JOIN student_courses sc ON c.id = sc.course_id
    WHERE sc.student_id = ?
    ORDER BY c.name
", [$studentId]);

// Add attendance records for each course
foreach ($courses as &$course) {
    $attendance = fetchAll("
        SELECT attendance_date, status 
        FROM attendance 
        WHERE student_id = ? AND course_id = ?
        ORDER BY attendance_date
    ", [$studentId, $course['id']]);
    $course['attendance'] = $attendance;
}

echo json_encode($courses);
?>