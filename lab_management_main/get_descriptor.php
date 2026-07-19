<?php
require_once 'includes/student_auth.php';
require_once 'includes/db.php';

header('Content-Type: application/json');

$student_id = $_SESSION['student_id'];

$result = mysqli_query(
    $conn,
    "SELECT face_descriptor
     FROM students
     WHERE student_id = '$student_id'
     AND face_registered = 1"
);

if (!$result || mysqli_num_rows($result) === 0) {
    echo json_encode([
        'success' => false,
        'message' => 'No registered face found.'
    ]);
    exit;
}

$row = mysqli_fetch_assoc($result);

echo json_encode([
    'success' => true,
    'descriptor' => json_decode($row['face_descriptor'])
]);