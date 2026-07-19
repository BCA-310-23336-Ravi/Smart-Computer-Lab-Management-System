<?php
// ============================================================
// pages/dashboard.php — Main Dashboard
// ============================================================
require_once '../includes/auth.php';
require_once '../includes/db.php';

// — Fetch stats —
$today = date('Y-m-d');

// Total students
$total_students = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM students"))['c'];

// Total batches
$total_batches = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM batches"))['c'];

// Present today
$present_today = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COUNT(*) as c FROM attendance WHERE attendance_date='$today' AND status='present'"))['c'];

// Absent today
$absent_today = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COUNT(*) as c FROM attendance WHERE attendance_date='$today' AND status='absent'"))['c'];

// Total computers
$total_pc = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM computers"))['c'];

// Available (working and not assigned today)
$assigned_today = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COUNT(*) as c FROM attendance WHERE attendance_date='$today' AND computer_id IS NOT NULL AND status='present'"))['c'];

$working_pc = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COUNT(*) as c FROM computers WHERE status='working'"))['c'];

$available_pc = $working_pc - $assigned_today;
// ============================================================
// Student Analytics
// ============================================================

// Students marked attendance today
$student_logged_today = mysqli_fetch_assoc(mysqli_query(
    $conn,
    "SELECT COUNT(DISTINCT student_id) as c
     FROM attendance
     WHERE attendance_date='$today'"
))['c'];

// Average attendance percentage
$avg_attendance = mysqli_fetch_assoc(mysqli_query(
    $conn,
    "SELECT AVG(attendance_percentage) as avg_per
     FROM students"
))['avg_per'];

$avg_attendance = round($avg_attendance ?? 0, 2);

// Recent attendance
$recent_att = mysqli_query($conn,
    "SELECT a.*, s.name as student_name, s.student_id, b.batch_name, c.pc_number
     FROM attendance a
     JOIN students s ON a.student_id = s.student_id
     JOIN batches b  ON a.batch_id   = b.id
     LEFT JOIN computers c ON a.computer_id = c.id
     ORDER BY a.marked_at DESC LIMIT 10");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard — Lab Management</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<div class="app-layout">
    <?php include '../includes/sidebar.php'; ?>

    <div class="main-content">
        <!-- Topbar -->
        <div class="topbar">
            <div class="topbar-left">
                <button class="hamburger-btn" onclick="toggleSidebar()">☰</button>
                <span class="topbar-title">Dashboard</span>
            </div>
            <div class="topbar-right">
                <span class="topbar-date" id="topbar-date"></span>
                <a href="../logout.php" class="btn btn-secondary btn-sm">Logout</a>
            </div>
        </div>

        <div class="page-body">
            <div class="page-header">
                <div>
                    <div class="page-title">Welcome back, <?= htmlspecialchars($admin_name) ?> 👋</div>
                    <div class="page-subtitle">Monitor attendance, student activity, PC allocation and reports in real-time.</div>
                </div>
                <a href="attendance.php" class="btn btn-primary">+ Mark Attendance</a>
                <a href="../index.php"
   class="btn btn-secondary">

   
</a>
            </div>

            <!-- Stats -->
            <div class="stat-grid">
                <div class="stat-card teal">
                    <div class="stat-icon">◉</div>
                    <div class="stat-value"><?= $total_students ?></div>
                    <div class="stat-label">Total Students</div>
                </div>
                <div class="stat-card blue">
                    <div class="stat-icon">◈</div>
                    <div class="stat-value"><?= $total_batches ?></div>
                    <div class="stat-label">Total Batches</div>
                </div>
                <div class="stat-card green">
                    <div class="stat-icon">✓</div>
                    <div class="stat-value"><?= $present_today ?></div>
                    <div class="stat-label">Present Today</div>
                </div>
                <div class="stat-card red">
                    <div class="stat-icon">✕</div>
                    <div class="stat-value"><?= $absent_today ?></div>
                    <div class="stat-label">Absent Today</div>
                </div>
                <div class="stat-card yellow">
                    <div class="stat-icon">▣</div>
                    <div class="stat-value"><?= $available_pc ?></div>
                    <div class="stat-label">Available Systems</div>
                </div>
                <div class="stat-card purple">
                    <div class="stat-icon">▤</div>
                    <div class="stat-value"><?= $assigned_today ?></div>
                    <div class="stat-label">Assigned Today</div>
                </div>
                <div class="stat-card blue">
    <div class="stat-icon">👨‍🎓</div>
    <div class="stat-value"><?= $student_logged_today ?></div>
    <div class="stat-label">Students Logged Today</div>
</div>

<div class="stat-card teal">
    <div class="stat-icon">📊</div>
    <div class="stat-value"><?= $avg_attendance ?>%</div>
    <div class="stat-label">Average Attendance</div>
</div>
            </div>

            <!-- Recent Attendance -->
            <div class="table-wrap">
                <div class="table-toolbar">
                    <span class="card-title">Recent Attendance Activity</span>
                    <a href="attendance.php" class="btn btn-secondary btn-sm">View All →</a>
                </div>
                <div class="table-scroll">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Student</th>
                                <th>Student ID</th>
                                <th>Batch</th>
                                <th>Date</th>
                                <th>Status</th>
                                <th>PC Assigned</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (mysqli_num_rows($recent_att) > 0):
                            $i = 1;
                            while ($row = mysqli_fetch_assoc($recent_att)): ?>
                            <tr>
                                <td class="text-muted mono"><?= $i++ ?></td>
                                <td class="fw-bold"><?= htmlspecialchars($row['student_name']) ?></td>
                                <td class="mono"><?= htmlspecialchars($row['student_id']) ?></td>
                                <td><?= htmlspecialchars($row['batch_name']) ?></td>
                                <td class="mono"><?= $row['attendance_date'] ?></td>
                                <td>
                                    <?php if ($row['status'] === 'present'): ?>
                                        <span class="badge badge-green">Present</span>
                                    <?php else: ?>
                                        <span class="badge badge-red">Absent</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($row['pc_number']): ?>
                                        <span class="badge badge-teal mono"><?= $row['pc_number'] ?></span>
                                    <?php else: ?>
                                        <span class="text-muted">—</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endwhile; else: ?>
                            <tr><td colspan="7" class="text-center text-muted" style="padding:32px;">No attendance records yet.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="../js/main.js"></script>
</body>
</html>
