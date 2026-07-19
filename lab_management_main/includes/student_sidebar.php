<?php
// ============================================================
// includes/student_sidebar.php
// ============================================================

$current = basename($_SERVER['PHP_SELF']);
?>

<aside class="sidebar" id="sidebar">

    <!-- ===================================================== -->
    <!-- BRAND -->
    <!-- ===================================================== -->

    <div class="sidebar-brand">

        <div class="brand-icon">
            🎓
        </div>

        <div class="brand-text">

            <span class="brand-title">
                Student Panel
            </span>

            <span class="brand-sub">
                Lab Management
            </span>

        </div>

    </div>

    <!-- ===================================================== -->
    <!-- NAVIGATION -->
    <!-- ===================================================== -->

    <nav class="sidebar-nav">

        <div class="nav-section-label">
            MAIN
        </div>

        <a href="student_dashboard.php"
           class="nav-item <?= $current==='student_dashboard.php'?'active':'' ?>">

            <span class="nav-icon">
                ⊞
            </span>

            <span class="nav-label">
                Dashboard
            </span>

        </a>

        <div class="nav-section-label">
            ATTENDANCE
        </div>

        <a href="student_attendance.php"
           class="nav-item <?= $current==='student_attendance.php'?'active':'' ?>">

            <span class="nav-icon">
                ✦
            </span>

            <span class="nav-label">
                Mark Attendance
            </span>

        </a>

        <a href="student_report.php"
           class="nav-item <?= $current==='student_report.php'?'active':'' ?>">

            <span class="nav-icon">
                📊
            </span>

            <span class="nav-label">
                My Reports
            </span>

        </a>

    </nav>

    <!-- ===================================================== -->
    <!-- FOOTER -->
    <!-- ===================================================== -->

    <div class="sidebar-footer">

        <div class="admin-badge">

            <div class="admin-avatar">

                <?= strtoupper(substr($student_name,0,1)) ?>

            </div>

            <div class="admin-info">

                <span class="admin-name">

                    <?= htmlspecialchars($student_name) ?>

                </span>

                <span class="admin-role" style="font-size: 11px; opacity: 0.85; margin-top: 2px;">

                    ID: <?= htmlspecialchars($_SESSION['student_id'] ?? '') ?>

                </span>

            </div>

        </div>

        <a href="../logout.php"
           class="logout-btn"
           title="Logout">

           ⏻

        </a>

    </div>

</aside>