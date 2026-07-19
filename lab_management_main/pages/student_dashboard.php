<?php
session_start();

require_once __DIR__ . '/../includes/student_auth.php';
require_once __DIR__ . '/../includes/db.php';

$student_id = $_SESSION['student_id'] ?? '';

$today = date('Y-m-d');

// student details

$student_query = mysqli_query(
    $conn,
    "SELECT s.*, b.batch_name, b.course, b.semester
     FROM students s
     LEFT JOIN batches b ON s.batch_id = b.id
     WHERE s.student_id = '$student_id'"
);

$student = mysqli_fetch_assoc($student_query);

if (!$student) {
    die("Student record not found.");
}

//attendence information

$total_result = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total
     FROM attendance
     WHERE student_id = '$student_id'"
);

$total_classes = mysqli_fetch_assoc($total_result)['total'];

$present_result = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS present_count
     FROM attendance
     WHERE student_id = '$student_id'
     AND status='present'"
);

$present_classes = mysqli_fetch_assoc($present_result)['present_count'];

$absent_result = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS absent_count
     FROM attendance
     WHERE student_id = '$student_id'
     AND status='absent'"
);

$absent_classes = mysqli_fetch_assoc($absent_result)['absent_count'];

$attendance_percentage =
    ($total_classes > 0)
    ? round(($present_classes / $total_classes) * 100, 2)
    : 0;

//todays attendence

$today_query = mysqli_query(
    $conn,
    "SELECT a.*, c.pc_number
     FROM attendance a
     LEFT JOIN computers c ON a.computer_id = c.id
     WHERE a.student_id='$student_id'
     AND a.attendance_date='$today'
     LIMIT 1"
);

$today_attendance = mysqli_fetch_assoc($today_query);

// last attendence

$recent_attendance = mysqli_query(
    $conn,
    "SELECT a.*, c.pc_number
     FROM attendance a
     LEFT JOIN computers c ON a.computer_id = c.id
     WHERE a.student_id='$student_id'
     ORDER BY a.attendance_date DESC
     LIMIT 10"
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Student Dashboard</title>

<link rel="stylesheet" href="../css/style.css">
</head>

<body>

<div class="app-layout">

    <?php include __DIR__ . '/../includes/student_sidebar.php'; ?>

    <div class="main-content">

        <div class="topbar">
            <div class="topbar-left">
                <button class="hamburger-btn" onclick="toggleSidebar()">☰</button>
                <span class="topbar-title">Student Dashboard</span>
            </div>

            <div class="topbar-right">
                <span id="topbar-date"></span>
            </div>
        </div>

        <div class="page-body">

            <div class="page-header">
                <div>
                    <h2>
                        Welcome,
                        <?= htmlspecialchars($student['name']); ?> 👋
                    </h2>

                    <p>
                        <strong>ID:</strong> <?= htmlspecialchars($student['student_id']); ?>
                        |
                        <strong>Class Roll No:</strong> <?= htmlspecialchars($student['class_roll_no'] ?? 'N/A'); ?>
                        |
                        <strong>Batch:</strong> <?= htmlspecialchars($student['batch_name'] ?? 'N/A'); ?>
                        |
                        <strong>Semester:</strong> <?= htmlspecialchars($student['semester'] ?? 'N/A'); ?>
                    </p>
                </div>

                <a href="student_attendance.php" class="btn btn-primary">
                    Mark Attendance
                </a>
            </div>

            <div class="stat-grid">

                <div class="stat-card">
                    <h3><?= $total_classes ?></h3>
                    <p>Total Classes</p>
                </div>

                <div class="stat-card">
                    <h3><?= $present_classes ?></h3>
                    <p>Present</p>
                </div>

                <div class="stat-card">
                    <h3><?= $absent_classes ?></h3>
                    <p>Absent</p>
                </div>

                <div class="stat-card">
                    <h3><?= $attendance_percentage ?>%</h3>
                    <p>Attendance</p>
                </div>

            </div>

            <div class="card">

                <div class="card-header">
                    <h3>Today's Attendance</h3>
                </div>

                <div class="card-body">

                    <?php if ($today_attendance) { ?>

                        <p>
                            Status:
                            <strong>
                                <?= ucfirst($today_attendance['status']); ?>
                            </strong>
                        </p>

                        <p>
                            Date:
                            <?= $today_attendance['attendance_date']; ?>
                        </p>

                        <p>
                            PC:
                            <?= $today_attendance['pc_number'] ?? 'N/A'; ?>
                        </p>

                    <?php } else { ?>

                        <p>Attendance not marked today.</p>

                    <?php } ?>

                </div>

            </div>

            <br>

            <div class="table-wrap">

                <h3>Recent Attendance</h3>

                <table border="1" width="100%" cellpadding="10">

                    <tr>
                        <th>#</th>
                        <th>Date</th>
                        <th>Status</th>
                        <th>PC Assigned</th>
                    </tr>

                    <?php
                    $i = 1;

                    while ($row = mysqli_fetch_assoc($recent_attendance)) {
                    ?>
                    <tr>
                        <td><?= $i++; ?></td>

                        <td>
                            <?= htmlspecialchars($row['attendance_date']); ?>
                        </td>

                        <td>
                            <?= ucfirst(htmlspecialchars($row['status'])); ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($row['pc_number'] ?? 'N/A'); ?>
                        </td>
                    </tr>
                    <?php } ?>

                </table>

            </div>

        </div>

    </div>

</div>

<script src="../js/main.js"></script>

</body>
</html>