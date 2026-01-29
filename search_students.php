<?php
require_once 'config.php';

if (!isset($_GET['q'])) {
    echo json_encode([]);
    exit();
}

$query = $_GET['q'];

if (strlen($query) < 2) {
    echo json_encode([]);
    exit();
}

$students = fetchAll("
    SELECT id, first_name, last_name, phone 
    FROM students 
    WHERE first_name LIKE ? OR last_name LIKE ? OR phone LIKE ?
    ORDER BY created_at DESC
    LIMIT 10
", ["%$query%", "%$query%", "%$query%"]);

echo json_encode($students);
?>