<?php
// ============================================================
// sidebar.php — Reusable Sidebar Navigation
// ============================================================
$current = basename($_SERVER['PHP_SELF']);
?>
<aside class="sidebar" id="sidebar">
    <div class="sidebar-brand">
        <div class="brand-icon">🖥</div>
        <div class="brand-text">
            <span class="brand-title">LabAdmin</span>
            <span class="brand-sub">Smart Lab System</span>
        </div>
    </div>

    <nav class="sidebar-nav">
        <div class="nav-section-label">MAIN</div>
        <a href="../pages/dashboard.php" class="nav-item <?= $current==='dashboard.php'?'active':'' ?>">
            <span class="nav-icon">⊞</span>
            <span class="nav-label">Dashboard</span>
        </a>

        <div class="nav-section-label">MANAGEMENT</div>
        <a href="../pages/batches.php" class="nav-item <?= $current==='batches.php'?'active':'' ?>">
            <span class="nav-icon">◈</span>
            <span class="nav-label">Batches</span>
        </a>
        <a href="../pages/students.php" class="nav-item <?= $current==='students.php'?'active':'' ?>">
            <span class="nav-icon">◉</span>
            <span class="nav-label">Students</span>
        </a>
        <a href="../pages/computers.php" class="nav-item <?= $current==='computers.php'?'active':'' ?>">
            <span class="nav-icon">▣</span>
            <span class="nav-label">Computers</span>
        </a>

        <div class="nav-section-label">OPERATIONS</div>
        <a href="../pages/attendance.php" class="nav-item <?= $current==='attendance.php'?'active':'' ?>">
            <span class="nav-icon">✦</span>
            <span class="nav-label">Attendance</span>
        </a>

        <div class="nav-section-label">ANALYTICS</div>
        <a href="../reports/index.php" class="nav-item <?= (dirname($_SERVER['PHP_SELF'])=='/lab_management/reports')?'active':'' ?>">
            <span class="nav-icon">▤</span>
            <span class="nav-label">Reports</span>
        </a>
    </nav>

    <div class="sidebar-footer">
        <div class="admin-badge">
            <div class="admin-avatar"><?= strtoupper(substr($admin_name,0,1)) ?></div>
            <div class="admin-info">
                <span class="admin-name"><?= htmlspecialchars($admin_name) ?></span>
                <span class="admin-role">Administrator</span>
            </div>
        </div>
        <a href="../logout.php" class="logout-btn" title="Logout">⏻</a>
    </div>
</aside>
