<?php
// ============================================================
// pages/student_report.php
// ============================================================

require_once '../includes/student_auth.php';
require_once '../includes/db.php';

$student_id = $_SESSION['student_id'];

// ============================================================
// STUDENT INFO
// ============================================================

$student = mysqli_fetch_assoc(

    mysqli_query(

        $conn,

        "SELECT

            s.*,
            b.batch_name,
            b.course,
            b.semester

         FROM students s

         LEFT JOIN batches b
         ON s.batch_id=b.id

         WHERE s.student_id='$student_id'"
    )
);

// ============================================================
// ATTENDANCE DATA
// ============================================================

$attendance = mysqli_query(

    $conn,

    "SELECT

        a.*,
        c.pc_number

     FROM attendance a

     LEFT JOIN computers c
     ON a.computer_id=c.id

     WHERE a.student_id='$student_id'

     ORDER BY a.attendance_date DESC"
);

// ============================================================
// STATS
// ============================================================

$total = mysqli_fetch_assoc(

    mysqli_query(

        $conn,

        "SELECT COUNT(*) as c

         FROM attendance

         WHERE student_id='$student_id'"
    )

)['c'];

$present = mysqli_fetch_assoc(

    mysqli_query(

        $conn,

        "SELECT COUNT(*) as c

         FROM attendance

         WHERE student_id='$student_id'
         AND status='present'"
    )

)['c'];

$absent = mysqli_fetch_assoc(

    mysqli_query(

        $conn,

        "SELECT COUNT(*) as c

         FROM attendance

         WHERE student_id='$student_id'
         AND status='absent'"
    )

)['c'];

$percentage = round(
    $student['attendance_percentage'] ?? 0,
    2
);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Report</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        @media print {
            .sidebar, .topbar, .no-print {
                display: none !important;
            }
            .main-content {
                margin: 0 !important;
                padding: 0 !important;
            }
            .app-layout {
                display: block !important;
            }
            .page-body {
                padding: 0 !important;
            }
        }
    </style>
</head>

<body>

<div class="app-layout">

    <?php include '../includes/student_sidebar.php'; ?>

    <div class="main-content">

        <!-- TOPBAR -->

        <div class="topbar">

            <div class="topbar-left">

                <button class="hamburger-btn"
                        onclick="toggleSidebar()">

                    ☰

                </button>

                <span class="topbar-title">
                    My Reports
                </span>

            </div>

            <div class="topbar-right no-print" style="display: flex; align-items: center; gap: 12px;">
                <button onclick="window.print()" class="btn btn-secondary btn-sm" style="display: flex; align-items: center; gap: 6px; cursor: pointer;">
                    🖨 Print Report
                </button>
                <span class="topbar-date" id="topbar-date"></span>
            </div>

        </div>

        <!-- PAGE BODY -->

        <div class="page-body">

            <!-- HEADER -->

            <div class="page-header">

                <div>

                    <div class="page-title">

                        Attendance Report

                    </div>

                    <div class="page-subtitle">

                        <?= htmlspecialchars($student['name']) ?>

                        •

                        <strong>ID:</strong> <?= htmlspecialchars($student['student_id']) ?>

                        •

                        <strong>Roll No:</strong> <?= htmlspecialchars($student['class_roll_no'] ?? 'N/A') ?>

                        •

                        <?= htmlspecialchars($student['batch_name']) ?>

                    </div>

                </div>

            </div>

            <!-- STATS -->

            <div class="stat-grid">

                <div class="stat-card teal">

                    <div class="stat-icon">
                        📚
                    </div>

                    <div class="stat-value">
                        <?= $total ?>
                    </div>

                    <div class="stat-label">
                        Total Classes
                    </div>

                </div>

                <div class="stat-card green">

                    <div class="stat-icon">
                        ✓
                    </div>

                    <div class="stat-value">
                        <?= $present ?>
                    </div>

                    <div class="stat-label">
                        Present
                    </div>

                </div>

                <div class="stat-card red">

                    <div class="stat-icon">
                        ✕
                    </div>

                    <div class="stat-value">
                        <?= $absent ?>
                    </div>

                    <div class="stat-label">
                        Absent
                    </div>

                </div>

                <div class="stat-card blue">

                    <div class="stat-icon">
                        📊
                    </div>

                    <div class="stat-value">
                        <?= $percentage ?>%
                    </div>

                    <div class="stat-label">
                        Attendance %
                    </div>

                </div>

            </div>

            <!-- REPORT TABLE -->

            <div class="table-wrap">

                <div class="table-toolbar">

                    <span class="card-title">

                        Attendance History

                    </span>

                </div>

                <div class="table-scroll">

                    <table class="data-table">

                        <thead>

                        <tr>

                            <th>#</th>

                            <th>Date</th>

                            <th>Status</th>

                            <th>PC Number</th>

                        </tr>

                        </thead>

                        <tbody>

                        <?php
                        $i = 1;

                        while ($row = mysqli_fetch_assoc($attendance)):
                        ?>

                        <tr>

                            <td class="mono text-muted">
                                <?= $i++ ?>
                            </td>

                            <td class="mono">
                                <?= $row['attendance_date'] ?>
                            </td>

                            <td>

                                <?php if ($row['status'] === 'present'): ?>

                                    <span class="badge badge-green">
                                        Present
                                    </span>

                                <?php else: ?>

                                    <span class="badge badge-red">
                                        Absent
                                    </span>

                                <?php endif; ?>

                            </td>

                            <td>

                                <?= $row['pc_number']
                                    ? '<span class="badge badge-blue">' .
                                      htmlspecialchars($row['pc_number']) .
                                      '</span>'
                                    : '—'
                                ?>

                            </td>

                        </tr>

                        <?php endwhile; ?>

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