<?php
require_once 'config.php';
require_once 'auth.php';

if ($_POST) {
    $teacher_id = $_POST['teacher_id'];
    $amount = $_POST['amount'];
    $reason = $_POST['reason'];
    
    // Validate amount (should be <= 30% of salary)
    $teacher = fetchOne("SELECT monthly_salary FROM teachers WHERE id = ?", [$teacher_id]);
    $max_amount = $teacher['monthly_salary'] * 0.3;
    
    if ($amount > $max_amount) {
        redirect('teachers.php?error=Advance amount exceeds 30% of your salary');
    }
    
    // Insert advance request
    $stmt = $connection->prepare("INSERT INTO salary_advances (teacher_id, amount, reason) VALUES (?, ?, ?)");
    $stmt->bind_param("ids", $teacher_id, $amount, $reason);
    $stmt->execute();
    
    redirect('teachers.php?success=Advance request submitted successfully');
} else {
    redirect('teachers.php');
}
?>