<?php
// ============================================================
// includes/student_auth.php
// ============================================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['student_id']) || empty($_SESSION['student_id'])) {
    $redirect_url = 'index.php';
    if (strpos($_SERVER['SCRIPT_NAME'], '/pages/') !== false || strpos($_SERVER['SCRIPT_NAME'], '/reports/') !== false) {
        $redirect_url = '../index.php';
    }
    header("Location: " . $redirect_url);
    exit();
}

$student_id = $_SESSION['student_id'];

$student_name = $_SESSION['student_name'] ?? 'Student';
$student_roll = $_SESSION['student_roll'] ?? '';
$student_batch = $_SESSION['student_batch'] ?? '';
$student_course = $_SESSION['student_course'] ?? '';
$student_semester = $_SESSION['student_semester'] ?? '';
$attendance_percentage = $_SESSION['attendance_percentage'] ?? 0;

function isStudentLoggedIn()
{
    return isset($_SESSION['student_id']);
}
?>
