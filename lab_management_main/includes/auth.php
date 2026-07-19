<?php
// ============================================================
// auth.php — Session Authentication Guard
// Include at the top of every protected page
// ============================================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// If admin is not logged in, redirect to login page
if (!isset($_SESSION['admin_id'])) {
    header('Location: ../index.php');
    exit();
}

// Helper: get logged-in admin's name
$admin_name = $_SESSION['admin_name'] ?? 'Admin';
?>
