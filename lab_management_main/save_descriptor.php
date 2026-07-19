<?php

require_once 'includes/db.php';

$data = json_decode(
    file_get_contents("php://input"),
    true
);

$student_id = mysqli_real_escape_string($conn, $data['student_id']);
$new_descriptor = $data['descriptor'];

if (!is_array($new_descriptor) || count($new_descriptor) !== 128) {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid face descriptor data.'
    ]);
    exit;
}

// ----------------------------------------------------
// DUPLICATE FACE CHECK
// ----------------------------------------------------
function euclidean_distance($a, $b) {
    $sum = 0;
    for ($i = 0; $i < 128; $i++) {
        $sum += pow($a[$i] - $b[$i], 2);
    }
    return sqrt($sum);
}

// Get all other registered students
$query = "SELECT student_id, name, face_descriptor FROM students WHERE face_registered = 1 AND student_id != '$student_id'";
$result = mysqli_query($conn, $query);

if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $existing_descriptor = json_decode($row['face_descriptor'], true);
        if (is_array($existing_descriptor) && count($existing_descriptor) === 128) {
            $dist = euclidean_distance($new_descriptor, $existing_descriptor);
            if ($dist < 0.55) {
                echo json_encode([
                    'success' => false,
                    'message' => 'This face is already registered to student ' . $row['name'] . ' (ID: ' . $row['student_id'] . ').'
                ]);
                exit;
            }
        }
    }
}
// ----------------------------------------------------

$descriptor = json_encode($new_descriptor);

$stmt = mysqli_prepare(
    $conn,
    "UPDATE students
     SET face_descriptor = ?,
         face_registered = 1
     WHERE student_id = ?"
);

mysqli_stmt_bind_param(
    $stmt,
    "ss",
    $descriptor,
    $student_id
);

if (mysqli_stmt_execute($stmt)) {
    echo json_encode([
        'success' => true,
        'message' => 'Face registered successfully.'
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Registration failed.'
    ]);
}
