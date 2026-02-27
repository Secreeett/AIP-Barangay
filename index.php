<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    // Redirect to login page if not authenticated
    header('Location: Views/Pages/Login.php');
    exit();
}

// Redirect authenticated users to dashboard
if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin') {
    header('Location: Views/Admin/landing.php');
    exit();
}

header('Location: Views/User/landing.php');
exit();
