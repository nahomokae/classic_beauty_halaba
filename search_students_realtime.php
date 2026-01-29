<?php
require_once 'config.php';

// Get search query
$query = $_GET['q'] ?? '';

// Return empty array if query is empty
if (empty($query)) {
    echo json_encode([]);
    exit();
}

// Search students with their courses and payment info
$students = fetchAll("
    SELECT 
        s.id,
        s.first_name,
        s.last_name,
        s.phone,
        s.address,
        GROUP_CONCAT(c.name SEPARATOR ', ') as course_names,
        COUNT(sc.id) as course_count,
        SUM(CASE WHEN sc.payment_status = 'overdue' THEN 1 ELSE 0 END) as overdue_count,
        COALESCE(SUM(sc.prepayment_amount), 0) as prepayment,
        COALESCE(SUM(sc.balance_amount), 0) as balance
    FROM students s
    LEFT JOIN student_courses sc ON s.id = sc.student_id
    LEFT JOIN courses c ON sc.course_id = c.id
    WHERE s.first_name LIKE ? OR s.last_name LIKE ? OR s.phone LIKE ?
    GROUP BY s.id
    ORDER BY s.created_at DESC
    LIMIT 50
", ["%$query%", "%$query%", "%$query%"]);

// Add course details for each student
foreach ($students as &$student) {
    if ($student['course_count'] > 0) {
        $student['courses'] = fetchAll("
            SELECT c.name, c.duration_days, sc.days_attended
            FROM student_courses sc
            JOIN courses c ON sc.course_id = c.id
            WHERE sc.student_id = ?
            ORDER BY c.name
        ", [$student['id']]);
    } else {
        $student['courses'] = [];
    }
}

echo json_encode($students);
?>