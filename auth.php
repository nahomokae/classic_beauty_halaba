<?php
session_start();

// Check if user is logged in (simple session check)
function is_logged_in() {
    return isset($_SESSION['user_id']);
}

// Redirect to login if not logged in
function require_login() {
    if (!is_logged_in()) {
        redirect('login.php');
    }
}

// For this demo, we'll auto-login as admin
if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = 1;
    $_SESSION['username'] = 'admin';
}
?>