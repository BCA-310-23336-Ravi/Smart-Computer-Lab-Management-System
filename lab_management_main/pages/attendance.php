<?php
// ============================================================
// pages/attendance.php — Batch-wise Attendance + PC Assignment
// This is the CORE feature of the system.
// ============================================================
require_once '../includes/auth.php';
require_once '../includes/db.php';
// ============================================================
// Detect Student Login
// ============================================================

$is_student = isset($_SESSION['student_id']);

$msg = $err = '';
$today = date('Y-m-d');
// ============================================================
// Update Student Attendance Percentage
// ============================================================

function updateAttendancePercentage($conn, $student_id) {

    $student_id = mysqli_real_escape_string($conn, $student_id);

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

    $percentage = 0;

    if ($total > 0) {
        $percentage = ($present / $total) * 100;
    }

    $percentage = round($percentage, 2);

    mysqli_query(
        $conn,
        "UPDATE students
         SET attendance_percentage='$percentage'
         WHERE student_id='$student_id'"
    );
}
  // ============================================================
// Prevent duplicate student attendance
// ============================================================

if ($is_student) {

    $sid = mysqli_real_escape_string($conn, $_SESSION['student_id']);

    $already = mysqli_fetch_assoc(
        mysqli_query(
            $conn,
            "SELECT COUNT(*) as c
             FROM attendance
             WHERE student_id='$sid'
             AND attendance_date='$today'"
        )
    )['c'];

    if ($already > 0) {
        $err = 'You have already marked attendance today.';
    }
}
// — Handle attendance form submission —
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_attendance'])) {
    $batch_id = (int)($_POST['batch_id'] ?? 0);
    $att_date = $_POST['att_date'] ?? $today;
    $statuses = $_POST['status'] ?? [];       // [student_id => 'present'|'absent']
    $pcs      = $_POST['computer_id'] ?? [];  // [student_id => computer_id]

    if (!$batch_id) {
        $err = 'Please select a batch.';
    } else {
        // Check if attendance already exists for this batch on this date
        $check = mysqli_query($conn,
    "SELECT COUNT(*) as c
     FROM attendance
     WHERE batch_id=$batch_id
     AND attendance_date='$att_date'");

$existing = mysqli_fetch_assoc($check)['c'];
        if ($existing > 0 && !isset($_POST['overwrite'])) {
            $err = "Attendance for this batch on $att_date already exists. 
                    <form method='POST' style='display:inline;margin-left:8px;'>
                        <input type='hidden' name='save_attendance' value='1'>
                        <input type='hidden' name='batch_id' value='$batch_id'>
                        <input type='hidden' name='att_date' value='$att_date'>
                        <input type='hidden' name='overwrite' value='1'>
                        " . buildHiddenInputs($statuses, $pcs) . "
                        <button type='submit' class='btn btn-warning btn-sm'>Overwrite</button>
                    </form>";
        } else {
            // Delete existing records for this batch & date, then re-insert
            mysqli_query($conn,
                "DELETE a FROM attendance a
                 JOIN students s ON a.student_id=s.student_id
                 WHERE s.batch_id=$batch_id AND a.attendance_date='$att_date'");

            // Track used PCs to prevent duplicates
            $used_pcs = [];
            $saved = 0;

            foreach ($statuses as $student_id => $status) {
                $student_id = mysqli_real_escape_string($conn, $student_id);
                $status = in_array($status, ['present','absent']) ? $status : 'absent';
                $computer_id = null;

                if ($status === 'present') {
                    $pc = (int)($pcs[$student_id] ?? 0);
                    if ($pc > 0 && !in_array($pc, $used_pcs)) {
                        $computer_id = $pc;
                        $used_pcs[] = $pc;
                    }
                }

                $stmt = mysqli_prepare($conn,
                    "INSERT INTO attendance (student_id, batch_id, computer_id, attendance_date, status)
                     VALUES (?,?,?,?,?)");
                $null_pc = $computer_id; // handles null correctly via bind
                mysqli_stmt_bind_param($stmt, 'siiss', $student_id, $batch_id, $null_pc, $att_date, $status);
                mysqli_stmt_execute($stmt);
                updateAttendancePercentage($conn, $student_id);
                $saved++;
            }
            $msg = "Attendance saved for $saved students on $att_date.";
        }
    }
}

// Helper to rebuild hidden inputs for overwrite form
function buildHiddenInputs($statuses, $pcs) {
    $html = '';
    foreach ($statuses as $sid => $s) {
        $html .= "<input type='hidden' name='status[$sid]' value='$s'>";
    }
    foreach ($pcs as $sid => $pc) {
        if ($pc) $html .= "<input type='hidden' name='computer_id[$sid]' value='$pc'>";
    }
    return $html;
}

// — Get batch list —
$batches_res = mysqli_query($conn, "SELECT * FROM batches ORDER BY batch_name");
$batches_arr = [];
while ($b = mysqli_fetch_assoc($batches_res)) $batches_arr[] = $b;

// — Selected batch & date —
$sel_batch_id = (int)($_GET['batch_id'] ?? ($_POST['batch_id'] ?? 0));
$sel_date     = $_GET['att_date'] ?? $today;

$students    = [];
$batch_info  = null;
$existing_att= [];   // student_id => [status, computer_id]
$available_pcs = []; // list of working PCs not assigned on sel_date

if ($sel_batch_id) {
    // Get batch info
    $r = mysqli_query($conn, "SELECT * FROM batches WHERE id=$sel_batch_id");
    $batch_info = mysqli_fetch_assoc($r);

    // Get students of this batch
    $res = mysqli_query($conn, "SELECT * FROM students WHERE batch_id=$sel_batch_id ORDER BY name");
    while ($s = mysqli_fetch_assoc($res)) $students[] = $s;

    // Get existing attendance for this batch/date
    $res2 = mysqli_query($conn,
        "SELECT a.student_id, a.status, a.computer_id FROM attendance a
         JOIN students s ON a.student_id=s.student_id
         WHERE s.batch_id=$sel_batch_id AND a.attendance_date='$sel_date'");
    while ($a = mysqli_fetch_assoc($res2)) {
        $existing_att[$a['student_id']] = $a;
    }

    // Get working PCs not already assigned to someone ELSE on this date
    // (exclude PCs assigned to students of OTHER batches on this date)
    $res3 = mysqli_query($conn,
        "SELECT c.id, c.pc_number FROM computers c
         WHERE c.status='working'
         AND c.id NOT IN (
             SELECT COALESCE(a.computer_id, 0) FROM attendance a
             JOIN students s ON a.student_id=s.student_id
             WHERE a.attendance_date='$sel_date'
             AND s.batch_id != $sel_batch_id
             AND a.computer_id IS NOT NULL
         )
         ORDER BY c.pc_number");
    while ($p = mysqli_fetch_assoc($res3)) $available_pcs[] = $p;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance — Lab Management</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<div class="app-layout">
    <?php include '../includes/sidebar.php'; ?>
    <div class="main-content">
        <div class="topbar">
            <div class="topbar-left">
                <button class="hamburger-btn" onclick="toggleSidebar()">☰</button>
                <span class="topbar-title">Attendance Management</span>
            </div>
            <div class="topbar-right"><span class="topbar-date" id="topbar-date"></span></div>
        </div>
        <div class="page-body">
            <div class="page-header">
                <div>
                    <div class="page-title">Mark Attendance</div>
                    <div class="page-subtitle">Select a batch → mark present/absent → assign PC</div>
                </div>
                <a href="../reports/index.php" class="btn btn-secondary">▤ View Reports</a>
            </div>

            <?php if ($msg): ?><div class="alert alert-success">✓ <?= $msg ?></div><?php endif; ?>
            <?php if ($err): ?><div class="alert alert-warning"><?= $err ?></div><?php endif; ?>

            <!-- Step 1: Batch & Date selector -->
            <div class="batch-selector-bar">
                <label>📋 Select Batch:</label>
                <form method="GET" style="display:flex;align-items:center;gap:12px;flex:1;flex-wrap:wrap;">
                    <select name="batch_id" class="form-control" style="max-width:240px;" required>
                        <option value="">-- Choose Batch --</option>
                        <?php foreach ($batches_arr as $b): ?>
                        <option value="<?= $b['id'] ?>" <?= $sel_batch_id==$b['id']?'selected':'' ?>>
                            <?= htmlspecialchars($b['batch_name']) ?> — <?= htmlspecialchars($b['semester']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                    <label style="font-weight:600;color:var(--text-secondary);">📅 Date:</label>
                    <input type="date" name="att_date" class="form-control" style="max-width:180px;"
                           value="<?= htmlspecialchars($sel_date) ?>" max="<?= $today ?>">
                    <button type="submit" class="btn btn-primary">Load Students →</button>
                </form>
            </div>

            <?php if ($sel_batch_id && $batch_info): ?>
            <!-- Step 2: Attendance Form -->
            <form method="POST">
                <input type="hidden" name="save_attendance" value="1">
                <input type="hidden" name="batch_id" value="<?= $sel_batch_id ?>">
                <input type="hidden" name="att_date" value="<?= htmlspecialchars($sel_date) ?>">

                <div class="attendance-table-wrap">
                    <div class="attendance-toolbar">
                        <div>
                            <span class="fw-bold"><?= htmlspecialchars($batch_info['batch_name']) ?></span>
                            <span class="text-muted" style="margin-left:8px;">
                                — <?= count($students) ?> students — <?= date('d M Y', strtotime($sel_date)) ?>
                            </span>
                            <?php if (!empty($existing_att)): ?>
                                <span class="badge badge-yellow" style="margin-left:8px;">⚠ Attendance exists — editing</span>
                            <?php endif; ?>
                        </div>
                        <div style="display:flex;gap:8px;flex-wrap:wrap;">
                            <button type="button" id="mark-all-present" class="btn btn-success btn-sm">✓ Mark All Present</button>
                            <button type="button" id="auto-assign-pcs"  class="btn btn-blue btn-sm">⊞ Auto-Assign PCs</button>
                            <button type="submit" class="btn btn-primary">💾 Save Attendance</button>
                        </div>
                    </div>

                    <?php if (empty($students)): ?>
                    <div class="empty-state" style="padding:48px;">
                        <div class="empty-icon">◉</div>
                        <div class="empty-title">No students in this batch</div>
                        <div class="empty-text">
                            <a href="students.php">Add students</a> to this batch first.
                        </div>
                    </div>
                    <?php else: ?>
                    <div class="table-scroll">
                        <table class="data-table">
                            <thead><tr>
                                <th>#</th>
                                <th>Student Name</th>
                                <th>Student ID</th>
                                <th>Status</th>
                                <th>Assign PC</th>
                            </tr></thead>
                            <tbody>
                            <?php foreach ($students as $i => $s):
                                $sid = $s['student_id'];
                                $prev = $existing_att[$sid] ?? null;
                                $cur_status = $prev['status'] ?? 'absent';
                                $cur_pc     = $prev['computer_id'] ?? '';
                                $row_class  = $cur_status === 'present' ? 'att-row-present' : 'att-row-absent';
                            ?>
                            <tr class="<?= $row_class ?>">
                                <td class="mono text-muted"><?= $i+1 ?></td>
                                <td class="fw-bold"><?= htmlspecialchars($s['name']) ?></td>
                                <td class="mono"><?= htmlspecialchars($s['student_id']) ?></td>
                                <td>
                                    <!-- Present/Absent Toggle -->
                                    <div class="status-toggle status-radio-group">
                                        <input type="radio" name="status[<?= $sid ?>]"
                                               id="p_<?= $sid ?>" value="present"
                                               <?= $cur_status==='present'?'checked':'' ?>>
                                        <label for="p_<?= $sid ?>">Present</label>

                                        <input type="radio" name="status[<?= $sid ?>]"
                                               id="a_<?= $sid ?>" value="absent"
                                               <?= $cur_status==='absent'?'checked':'' ?>>
                                        <label for="a_<?= $sid ?>">Absent</label>
                                    </div>
                                </td>
                                <td>
                                    <!-- PC Dropdown: only active when Present -->
                                    <select name="computer_id[<?= $sid ?>]"
                                            class="form-control pc-select"
                                            <?= $cur_status==='absent'?'disabled':'' ?>>
                                        <option value="">-- No PC --</option>
                                        <?php foreach ($available_pcs as $pc): ?>
                                        <option value="<?= $pc['id'] ?>"
                                            <?= ($cur_pc == $pc['id'] ? 'selected' : '') ?>>
                                            <?= htmlspecialchars($pc['pc_number']) ?>
                                        </option>
                                        <?php endforeach; ?>
                                        <?php
                                        // If student had a PC assigned from another batch's slot,
                                        // still show it as selected
                                        if ($cur_pc && !in_array($cur_pc, array_column($available_pcs, 'id'))):
                                            $pcr = mysqli_fetch_assoc(mysqli_query($conn, "SELECT pc_number FROM computers WHERE id=$cur_pc"));
                                            if ($pcr): ?>
                                            <option value="<?= $cur_pc ?>" selected>
                                                <?= htmlspecialchars($pcr['pc_number']) ?> (current)
                                            </option>
                                        <?php endif; endif; ?>
                                    </select>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Summary Bar -->
                    <div style="padding:14px 20px;border-top:1px solid var(--border);display:flex;gap:20px;align-items:center;flex-wrap:wrap;">
                        <span class="text-muted" style="font-size:13px;">
                            Available PCs: <strong class="text-accent"><?= count($available_pcs) ?></strong>
                        </span>
                        <span class="text-muted" style="font-size:13px;">
                            Total Students: <strong><?= count($students) ?></strong>
                        </span>
                        <span style="font-size:12px;color:var(--text-muted);">
                            💡 Tip: Select "Present" to enable PC assignment. Use "Mark All Present" + "Auto-Assign PCs" for quick setup.
                        </span>
                        <div style="flex:1;"></div>
                        <button type="submit" class="btn btn-primary">💾 Save Attendance</button>
                    </div>
                    <?php endif; ?>
                </div>
            </form>

            <?php elseif (!$sel_batch_id): ?>
            <!-- Placeholder before batch is selected -->
            <div class="card" style="text-align:center;padding:60px 20px;">
                <div style="font-size:48px;margin-bottom:16px;">✦</div>
                <div class="page-title" style="font-size:18px;margin-bottom:8px;">Select a Batch to Begin</div>
                <p class="text-muted">Choose a batch and date above, then click "Load Students" to mark attendance.</p>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script src="../js/main.js"></script>
</body>
</html>
