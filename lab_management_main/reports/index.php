<?php
// ============================================================
// reports/index.php — Reports Home (Batch / Daily / Monthly)
// ============================================================
require_once '../includes/auth.php';
require_once '../includes/db.php';

$today = date('Y-m-d');

// — Filter inputs —
$report_type  = $_GET['report_type']  ?? 'daily';
$filter_batch = (int)($_GET['batch_id'] ?? 0);
$filter_date  = $_GET['filter_date']  ?? $today;
$filter_month = $_GET['filter_month'] ?? date('Y-m');

// — Batches for filter —
$batches_res = mysqli_query($conn, "SELECT * FROM batches ORDER BY batch_name");
$batches_arr = [];
while ($b = mysqli_fetch_assoc($batches_res)) $batches_arr[] = $b;

// ============================================================
// Build query based on report type
// ============================================================
$report_data = [];
$report_title = '';
$cols = [];

if ($report_type === 'daily') {
    // Daily: all attendance on a date (optional batch filter)
    $report_title = "Daily Attendance — " . date('d M Y', strtotime($filter_date));
    $where = "a.attendance_date='$filter_date'";
    if ($filter_batch) $where .= " AND s.batch_id=$filter_batch";
    $res = mysqli_query($conn,
        "SELECT s.name, s.student_id, s.course, b.batch_name,
                a.status, c.pc_number, a.attendance_date
         FROM attendance a
         JOIN students s ON a.student_id=s.student_id
         JOIN batches b  ON a.batch_id=b.id
         LEFT JOIN computers c ON a.computer_id=c.id
         WHERE $where ORDER BY b.batch_name, s.name");
    while ($r = mysqli_fetch_assoc($res)) $report_data[] = $r;
    $cols = ['Name','Student ID','Course','Batch','Status','PC Assigned','Date'];

} elseif ($report_type === 'batch') {
    // Batch-wise: all attendance for a specific batch
    if (!$filter_batch) {
        $report_title = "Please select a batch.";
    } else {
        $b_info = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM batches WHERE id=$filter_batch"));
        $report_title = "Batch Report — " . htmlspecialchars($b_info['batch_name'] ?? '');
        $res = mysqli_query($conn,
            "SELECT s.name, s.student_id, a.attendance_date,
                    a.status, c.pc_number,
                    COUNT(*) OVER (PARTITION BY s.student_id) as total_days,
                    SUM(a.status='present') OVER (PARTITION BY s.student_id) as present_days
             FROM attendance a
             JOIN students s ON a.student_id=s.student_id
             LEFT JOIN computers c ON a.computer_id=c.id
             WHERE s.batch_id=$filter_batch
             ORDER BY a.attendance_date DESC, s.name");
        while ($r = mysqli_fetch_assoc($res)) $report_data[] = $r;
        $cols = ['Name','Student ID','Date','Status','PC'];
    }

} elseif ($report_type === 'monthly') {
    // Monthly: attendance in a month, grouped by date
    $year  = substr($filter_month, 0, 4);
    $month = substr($filter_month, 5, 2);
    $report_title = "Monthly Report — " . date('F Y', mktime(0,0,0,$month,1,$year));
    $where = "YEAR(a.attendance_date)=$year AND MONTH(a.attendance_date)=$month";
    if ($filter_batch) $where .= " AND s.batch_id=$filter_batch";
    $res = mysqli_query($conn,
        "SELECT s.name, s.student_id, b.batch_name,
                a.attendance_date, a.status, c.pc_number
         FROM attendance a
         JOIN students s ON a.student_id=s.student_id
         JOIN batches b  ON a.batch_id=b.id
         LEFT JOIN computers c ON a.computer_id=c.id
         WHERE $where ORDER BY a.attendance_date DESC, s.name");
    while ($r = mysqli_fetch_assoc($res)) $report_data[] = $r;
    $cols = ['Name','Student ID','Batch','Date','Status','PC'];
} elseif ($report_type === 'student') {

    $report_title = "Student Attendance Report";

    $res = mysqli_query($conn,

        "SELECT s.name,
                s.student_id,
                b.batch_name,
                a.attendance_date,
                a.status,
                c.pc_number

         FROM attendance a

         JOIN students s
         ON a.student_id=s.student_id

         JOIN batches b
         ON s.batch_id=b.id

         LEFT JOIN computers c
         ON a.computer_id=c.id

         ORDER BY s.name,
                  a.attendance_date DESC"
    );

    while ($r = mysqli_fetch_assoc($res)) {
        $report_data[] = $r;
    }

    $cols = [
        'Student',
        'Student ID',
        'Batch',
        'Date',
        'Status',
        'PC'
    ];
    } elseif ($report_type === 'percentage') {

    $report_title = "Attendance Percentage Report";

    $res = mysqli_query($conn,

        "SELECT name,
                student_id,
                course,
                attendance_percentage

         FROM students

         ORDER BY attendance_percentage DESC"
    );

    while ($r = mysqli_fetch_assoc($res)) {
        $report_data[] = $r;
    }

    $cols = [
        'Student',
        'Student ID',
        'Course',
        'Attendance %'
    ];
    } elseif ($report_type === 'usage') {

    $report_title = "Computer Usage Report";

    $res = mysqli_query($conn,

        "SELECT c.pc_number,
                c.status,
                COUNT(a.id) as usage_count

         FROM computers c

         LEFT JOIN attendance a
         ON c.id=a.computer_id

         GROUP BY c.id

         ORDER BY usage_count DESC"
    );

    while ($r = mysqli_fetch_assoc($res)) {
        $report_data[] = $r;
    }

    $cols = [
        'PC Number',
        'PC Status',
        'Usage Count'
    ];
} elseif ($report_type === 'system') {
    // System allocation report
    $report_title = "System Allocation Report — " . date('d M Y', strtotime($filter_date));
    $res = mysqli_query($conn,
        "SELECT c.pc_number, c.status as pc_status,
                s.name as student_name, s.student_id,
                b.batch_name, a.attendance_date
         FROM computers c
         LEFT JOIN attendance a ON a.computer_id=c.id AND a.attendance_date='$filter_date'
         LEFT JOIN students s ON a.student_id=s.student_id
         LEFT JOIN batches b  ON s.batch_id=b.id
         ORDER BY c.pc_number");
    while ($r = mysqli_fetch_assoc($res)) $report_data[] = $r;
    $cols = ['PC Number','PC Status','Assigned To','Student ID','Batch','Date'];
}

// Summary stats
$total = count($report_data);
$present_count = 0; $absent_count = 0;
foreach ($report_data as $r) {
    if (isset($r['status'])) {
        if ($r['status']==='present') $present_count++;
        else $absent_count++;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports — Lab Management</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .report-type-tabs { display:flex; gap:4px; margin-bottom:24px; flex-wrap:wrap; }
        .report-tab { padding:8px 18px; border-radius:var(--radius); border:1px solid var(--border); font-weight:600; font-size:13px; color:var(--text-secondary); cursor:pointer; transition:var(--transition); }
        .report-tab.active { background:var(--accent-dim); color:var(--accent); border-color:var(--accent); }
        .filter-bar { background:var(--bg-card); border:1px solid var(--border); border-radius:var(--radius-lg); padding:16px 20px; margin-bottom:20px; display:flex; gap:12px; align-items:flex-end; flex-wrap:wrap; }
        @media print { .sidebar, .topbar, .filter-bar, .report-type-tabs, .no-print { display:none!important; } .main-content { margin:0!important; } }
    </style>
</head>
<body>
<div class="app-layout">
    <?php include '../includes/sidebar.php'; ?>
    <div class="main-content">
        <div class="topbar">
            <div class="topbar-left">
                <button class="hamburger-btn" onclick="toggleSidebar()">☰</button>
                <span class="topbar-title">Reports</span>
            </div>
            <div class="topbar-right no-print">
                <button onclick="window.print()" class="btn btn-secondary btn-sm">🖨 Print</button>
            </div>
        </div>
        <div class="page-body">
            <div class="page-header">
                <div>
                    <div class="page-title">Reports & Analytics</div>
                    <div class="page-subtitle">Generate attendance and system reports</div>
                </div>
            </div>

            <!-- Report Type Tabs -->
            <div class="report-type-tabs no-print">
                <?php
                $tabs = [

    'daily'      => '📅 Daily',

    'batch'      => '◈ Batch-wise',

    'monthly'    => '📆 Monthly',

    'system'     => '▣ System Allocation',

    'student'    => '👨‍🎓 Student Report',

    'percentage' => '📊 Attendance %',

    'usage'      => '🖥 Computer Usage'

];
                foreach ($tabs as $k=>$v): ?>
                <a href="?report_type=<?= $k ?>&batch_id=<?= $filter_batch ?>&filter_date=<?= $filter_date ?>&filter_month=<?= $filter_month ?>"
                   class="report-tab <?= $report_type===$k?'active':'' ?>"><?= $v ?></a>
                <?php endforeach; ?>
            </div>

            <!-- Filter Bar -->
            <form method="GET" class="filter-bar no-print">
                <input type="hidden" name="report_type" value="<?= htmlspecialchars($report_type) ?>">

                <?php if (in_array($report_type, ['daily','batch','system'])): ?>
                <div class="form-group" style="margin:0;">
                    <label class="form-label">Batch</label>
                    <select name="batch_id" class="form-control" style="min-width:200px;">
                        <option value="0">All Batches</option>
                        <?php foreach ($batches_arr as $b): ?>
                        <option value="<?= $b['id'] ?>" <?= $filter_batch==$b['id']?'selected':'' ?>>
                            <?= htmlspecialchars($b['batch_name']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>

                <?php if (in_array($report_type, ['daily','system'])): ?>
                <div class="form-group" style="margin:0;">
                    <label class="form-label">Date</label>
                    <input type="date" name="filter_date" class="form-control" value="<?= $filter_date ?>" max="<?= $today ?>">
                </div>
                <?php endif; ?>

                <?php if ($report_type === 'monthly'): ?>
                <div class="form-group" style="margin:0;">
                    <label class="form-label">Month</label>
                    <input type="month" name="filter_month" class="form-control" value="<?= $filter_month ?>">
                </div>
                <div class="form-group" style="margin:0;">
                    <label class="form-label">Batch</label>
                    <select name="batch_id" class="form-control" style="min-width:200px;">
                        <option value="0">All Batches</option>
                        <?php foreach ($batches_arr as $b): ?>
                        <option value="<?= $b['id'] ?>" <?= $filter_batch==$b['id']?'selected':'' ?>>
                            <?= htmlspecialchars($b['batch_name']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>

                <button type="submit" class="btn btn-primary" style="align-self:flex-end;">Generate →</button>
            </form>

            <!-- Summary Cards -->
            <?php if ($report_type !== 'system'): ?>
            <div class="stat-grid" style="grid-template-columns:repeat(3,1fr);margin-bottom:20px;">
                <div class="stat-card teal">
                    <div class="stat-icon">▤</div>
                    <div class="stat-value"><?= $total ?></div>
                    <div class="stat-label">Total Records</div>
                </div>
                <div class="stat-card green">
                    <div class="stat-icon">✓</div>
                    <div class="stat-value"><?= $present_count ?></div>
                    <div class="stat-label">Present</div>
                </div>
                <div class="stat-card red">
                    <div class="stat-icon">✕</div>
                    <div class="stat-value"><?= $absent_count ?></div>
                    <div class="stat-label">Absent</div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Report Table -->
            <div class="report-card">
                <div class="report-header">
                    <span class="card-title"><?= $report_title ?></span>
                    <span class="text-muted mono" style="font-size:12px;">
                        Generated: <?= date('d M Y H:i') ?>
                    </span>
                </div>
                <div class="table-scroll">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <?php foreach ($cols as $col): ?>
                                <th><?= $col ?></th>
                                <?php endforeach; ?>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (!empty($report_data)):
                            $i=1;
                            foreach ($report_data as $row):
                        ?>
                            <tr>
                                <td class="mono text-muted"><?= $i++ ?></td>
                                <?php if ($report_type === 'daily'): ?>
                                    <td class="fw-bold"><?= htmlspecialchars($row['name']) ?></td>
                                    <td class="mono"><?= htmlspecialchars($row['student_id']) ?></td>
                                    <td><?= htmlspecialchars($row['course']) ?></td>
                                    <td><span class="badge badge-blue"><?= htmlspecialchars($row['batch_name']) ?></span></td>
                                    <td><?= $row['status']==='present'?'<span class="badge badge-green">Present</span>':'<span class="badge badge-red">Absent</span>' ?></td>
                                    <td class="mono"><?= $row['pc_number'] ? '<span class="badge badge-teal">'.htmlspecialchars($row['pc_number']).'</span>' : '<span class="text-muted">—</span>' ?></td>
                                    <td class="mono"><?= $row['attendance_date'] ?></td>

                                <?php elseif ($report_type === 'batch'): ?>
                                    <td class="fw-bold"><?= htmlspecialchars($row['name']) ?></td>
                                    <td class="mono"><?= htmlspecialchars($row['student_id']) ?></td>
                                    <td class="mono"><?= $row['attendance_date'] ?></td>
                                    <td><?= $row['status']==='present'?'<span class="badge badge-green">Present</span>':'<span class="badge badge-red">Absent</span>' ?></td>
                                    <td class="mono"><?= $row['pc_number'] ? '<span class="badge badge-teal">'.htmlspecialchars($row['pc_number']).'</span>' : '—' ?></td>

                                <?php elseif ($report_type === 'monthly'): ?>
                                    <td class="fw-bold"><?= htmlspecialchars($row['name']) ?></td>
                                    <td class="mono"><?= htmlspecialchars($row['student_id']) ?></td>
                                    <td><span class="badge badge-blue"><?= htmlspecialchars($row['batch_name']) ?></span></td>
                                    <td class="mono"><?= $row['attendance_date'] ?></td>
                                    <td><?= $row['status']==='present'?'<span class="badge badge-green">Present</span>':'<span class="badge badge-red">Absent</span>' ?></td>
                                    <td class="mono"><?= $row['pc_number'] ? '<span class="badge badge-teal">'.htmlspecialchars($row['pc_number']).'</span>' : '—' ?></td>
                                <?php elseif ($report_type === 'student'): ?>

    <td class="fw-bold">
        <?= htmlspecialchars($row['name']) ?>
    </td>

    <td class="mono">
        <?= htmlspecialchars($row['student_id']) ?>
    </td>

    <td>
        <span class="badge badge-blue">
            <?= htmlspecialchars($row['batch_name']) ?>
        </span>
    </td>

    <td class="mono">
        <?= $row['attendance_date'] ?>
    </td>

    <td>
        <?= $row['status']==='present'
            ? '<span class="badge badge-green">Present</span>'
            : '<span class="badge badge-red">Absent</span>' ?>
    </td>

    <td class="mono">
        <?= $row['pc_number']
            ? '<span class="badge badge-teal">'.$row['pc_number'].'</span>'
            : '—' ?>
    </td>

<?php elseif ($report_type === 'percentage'): ?>

    <td class="fw-bold">
        <?= htmlspecialchars($row['name']) ?>
    </td>

    <td class="mono">
        <?= htmlspecialchars($row['student_id']) ?>
    </td>

    <td>
        <?= htmlspecialchars($row['course']) ?>
    </td>

    <td>
        <span class="badge badge-green">
            <?= $row['attendance_percentage'] ?>%
        </span>
    </td>

<?php elseif ($report_type === 'usage'): ?>

    <td class="mono fw-bold">
        <?= htmlspecialchars($row['pc_number']) ?>
    </td>

    <td>
        <span class="badge badge-blue">
            <?= htmlspecialchars($row['status']) ?>
        </span>
    </td>

    <td>
        <span class="badge badge-teal">
            <?= $row['usage_count'] ?>
        </span>
    </td>
                                <?php elseif ($report_type === 'system'): ?>
                                    <?php
                                    $pc_badge = ['working'=>'badge-green','maintenance'=>'badge-yellow','not_working'=>'badge-red'];
                                    $pc_label = ['working'=>'Working','maintenance'=>'Maintenance','not_working'=>'Not Working'];
                                    ?>
                                    <td class="mono fw-bold"><?= htmlspecialchars($row['pc_number']) ?></td>
                                    <td><span class="badge <?= $pc_badge[$row['pc_status']] ?>"><?= $pc_label[$row['pc_status']] ?></span></td>
                                    <td><?= $row['student_name'] ? htmlspecialchars($row['student_name']) : '<span class="text-muted">Available</span>' ?></td>
                                    <td class="mono"><?= $row['student_id'] ? htmlspecialchars($row['student_id']) : '—' ?></td>
                                    <td><?= $row['batch_name'] ? '<span class="badge badge-blue">'.htmlspecialchars($row['batch_name']).'</span>' : '—' ?></td>
                                    <td class="mono"><?= $row['attendance_date'] ?? '—' ?></td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; else: ?>
                            <tr><td colspan="<?= count($cols)+1 ?>" class="text-center" style="padding:40px;">
                                <div class="empty-state">
                                    <div class="empty-icon">▤</div>
                                    <div class="empty-title">No data found</div>
                                    <div class="empty-text">Try changing your filters or generating attendance first.</div>
                                </div>
                            </td></tr>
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
