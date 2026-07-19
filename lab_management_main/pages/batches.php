<?php

require_once '../includes/auth.php';
require_once '../includes/db.php';

// Ensure the batch_schedules table exists
$create_schedules_table = "CREATE TABLE IF NOT EXISTS `batch_schedules` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `batch_id` INT NOT NULL,
  `lab_day` VARCHAR(20) NOT NULL,
  `start_time` TIME NOT NULL,
  `end_time` TIME NOT NULL,
  `lab_room` VARCHAR(50) DEFAULT NULL,
  FOREIGN KEY (`batch_id`) REFERENCES `batches` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";
mysqli_query($conn, $create_schedules_table);

$msg = '';
$err = '';


// handle form action


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    $action     = $_POST['action'] ?? '';
    $id         = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    $batch_name = trim($_POST['batch_name'] ?? '');
    $semester   = trim($_POST['semester'] ?? '');
    
    // Read schedule arrays
    $sched_days = $_POST['sched_day'] ?? [];
    $sched_slots = $_POST['sched_slot'] ?? [];
    $sched_custom_starts = $_POST['sched_custom_start'] ?? [];
    $sched_custom_ends = $_POST['sched_custom_end'] ?? [];
    $sched_rooms = $_POST['sched_room'] ?? [];
    
    $errors     = [];

    // add and edit validation
    if (in_array($action, ['add', 'edit'])) {
        
        // Batch Name Validation
        if (empty($batch_name)) {
            $errors[] = 'Batch Name is required.';
        } elseif (strlen($batch_name) < 3) {
            $errors[] = 'Batch Name must be at least 3 characters.';
        } elseif (strlen($batch_name) > 50) {
            $errors[] = 'Batch Name must not exceed 50 characters.';
        } elseif (!preg_match('/^[A-Za-z0-9\s\-]+$/', $batch_name)) {
            $errors[] = 'Batch Name can only contain letters, numbers, spaces and hyphens.';
        }

        // Semester Validation
        if (empty($semester)) {
            $errors[] = 'Semester is required.';
        } else {
            $valid_semesters = [
                '1st Semester', '2nd Semester', '3rd Semester',
                '4th Semester', '5th Semester', '6th Semester'
            ];
            if (!in_array($semester, $valid_semesters)) {
                $errors[] = 'Please select a valid semester.';
            }
        }

        // Validate each schedule row
        $validated_schedules = [];
        $valid_days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
        $seen_schedules = [];

        for ($idx = 0; $idx < count($sched_days); $idx++) {
            $day = trim($sched_days[$idx] ?? '');
            $slot = trim($sched_slots[$idx] ?? '');
            $custom_start = trim($sched_custom_starts[$idx] ?? '');
            $custom_end = trim($sched_custom_ends[$idx] ?? '');
            $room = trim($sched_rooms[$idx] ?? '');

            if (empty($day)) {
                $errors[] = "Schedule row " . ($idx + 1) . ": Lab day is required.";
                continue;
            }
            if (!in_array($day, $valid_days)) {
                $errors[] = "Schedule row " . ($idx + 1) . ": Invalid lab day '$day'.";
                continue;
            }

            // Determine start/end times based on selected slot
            $start_time = '';
            $end_time = '';
            
            if ($slot === 'custom') {
                $start_time = $custom_start;
                $end_time = $custom_end;
            } elseif (!empty($slot) && strpos($slot, '-') !== false) {
                $parts = explode('-', $slot);
                if (count($parts) === 2) {
                    $start_time = trim($parts[0]);
                    $end_time = trim($parts[1]);
                }
            }

            if (empty($start_time) || empty($end_time)) {
                $errors[] = "Schedule row " . ($idx + 1) . ": Both start and end times must be provided.";
                continue;
            }

            if (!preg_match('/^([01][0-9]|2[0-3]):[0-5][0-9]$/', $start_time) && !preg_match('/^([01][0-9]|2[0-3]):[0-5][0-9]:[0-9]{2}$/', $start_time)) {
                $errors[] = "Schedule row " . ($idx + 1) . ": Start time format is invalid.";
                continue;
            }
            if (!preg_match('/^([01][0-9]|2[0-3]):[0-5][0-9]$/', $end_time) && !preg_match('/^([01][0-9]|2[0-3]):[0-5][0-9]:[0-9]{2}$/', $end_time)) {
                $errors[] = "Schedule row " . ($idx + 1) . ": End time format is invalid.";
                continue;
            }
            if (strtotime($start_time) >= strtotime($end_time)) {
                $errors[] = "Schedule row " . ($idx + 1) . ": End time must be after start time.";
                continue;
            }

            // Normalize time format to HH:MM for duplicate key check
            $norm_start = date('H:i', strtotime($start_time));
            $norm_end = date('H:i', strtotime($end_time));
            $time_key = $day . '|' . $norm_start . '|' . $norm_end;
            if (in_array($time_key, $seen_schedules)) {
                $errors[] = "Schedule row " . ($idx + 1) . ": Duplicate schedule entry for $day at this time slot.";
                continue;
            }
            $seen_schedules[] = $time_key;

            if (!empty($room)) {
                if (strlen($room) > 10) {
                    $errors[] = "Schedule row " . ($idx + 1) . ": Lab Room number must not exceed 10 digits.";
                    continue;
                } elseif (!preg_match('/^[0-9]+$/', $room)) {
                    $errors[] = "Schedule row " . ($idx + 1) . ": Lab Room can only contain numbers.";
                    continue;
                }
            }

            $validated_schedules[] = [
                'day' => $day,
                'start_time' => $start_time,
                'end_time' => $end_time,
                'room' => $room
            ];
        }

        if (empty($errors) && empty($validated_schedules)) {
            $errors[] = 'At least one lab schedule row must be configured.';
        }

        // Duplicate Check
        if (empty($errors)) {
            if ($action === 'add') {
                $stmt = mysqli_prepare($conn, 
                    "SELECT id FROM batches WHERE batch_name = ? AND semester = ?"
                );
                mysqli_stmt_bind_param($stmt, "ss", $batch_name, $semester);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_store_result($stmt);
                
                if (mysqli_stmt_num_rows($stmt) > 0) {
                    $errors[] = 'A batch with this name and semester already exists.';
                }
                mysqli_stmt_close($stmt);
                
            } elseif ($action === 'edit') {
                $stmt = mysqli_prepare($conn, 
                    "SELECT id FROM batches WHERE batch_name = ? AND semester = ? AND id != ?"
                );
                mysqli_stmt_bind_param($stmt, "ssi", $batch_name, $semester, $id);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_store_result($stmt);
                
                if (mysqli_stmt_num_rows($stmt) > 0) {
                    $errors[] = 'Another batch with this name and semester already exists.';
                }
                mysqli_stmt_close($stmt);
            }
        }

        // Set error message or execute database operation
        if (!empty($errors)) {
            $err = implode('<br>', $errors);
        } else {
            if ($action === 'add') {
                $stmt = mysqli_prepare($conn,
                    "INSERT INTO batches (batch_name, semester) VALUES (?, ?)"
                );
                mysqli_stmt_bind_param($stmt, "ss", $batch_name, $semester);

                if (mysqli_stmt_execute($stmt)) {
                    $batch_id = mysqli_insert_id($conn);
                    // Insert schedules
                    foreach ($validated_schedules as $s) {
                        $s_stmt = mysqli_prepare($conn, "INSERT INTO batch_schedules (batch_id, lab_day, start_time, end_time, lab_room) VALUES (?, ?, ?, ?, ?)");
                        mysqli_stmt_bind_param($s_stmt, "issss", $batch_id, $s['day'], $s['start_time'], $s['end_time'], $s['room']);
                        mysqli_stmt_execute($s_stmt);
                        mysqli_stmt_close($s_stmt);
                    }
                    $msg = 'Batch added successfully!';
                } else {
                    $err = 'Database Error: Unable to add batch.';
                    error_log("Add Batch Error: " . mysqli_error($conn));
                }
                mysqli_stmt_close($stmt);
                
            } elseif ($action === 'edit') {
                $stmt = mysqli_prepare($conn,
                    "UPDATE batches SET batch_name = ?, semester = ? WHERE id = ?"
                );
                mysqli_stmt_bind_param($stmt, "ssi", $batch_name, $semester, $id);

                if (mysqli_stmt_execute($stmt)) {
                    // Delete old schedules
                    $d_stmt = mysqli_prepare($conn, "DELETE FROM batch_schedules WHERE batch_id = ?");
                    mysqli_stmt_bind_param($d_stmt, "i", $id);
                    mysqli_stmt_execute($d_stmt);
                    mysqli_stmt_close($d_stmt);

                    // Insert updated schedules
                    foreach ($validated_schedules as $s) {
                        $s_stmt = mysqli_prepare($conn, "INSERT INTO batch_schedules (batch_id, lab_day, start_time, end_time, lab_room) VALUES (?, ?, ?, ?, ?)");
                        mysqli_stmt_bind_param($s_stmt, "issss", $id, $s['day'], $s['start_time'], $s['end_time'], $s['room']);
                        mysqli_stmt_execute($s_stmt);
                        mysqli_stmt_close($s_stmt);
                    }
                    $msg = 'Batch updated successfully!';
                } else {
                    $err = 'Database Error: Unable to update batch.';
                    error_log("Edit Batch Error: " . mysqli_error($conn));
                }
                mysqli_stmt_close($stmt);
            }
        }
    }

    // delete validation
    elseif ($action === 'delete') {
        if ($id <= 0) {
            $err = 'Invalid batch ID.';
        } else {
            $stmt = mysqli_prepare($conn, "DELETE FROM batches WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "i", $id);
            
            if (mysqli_stmt_execute($stmt)) {
                $msg = 'Batch deleted successfully!';
            } else {
                $err = 'Database Error: Unable to delete batch.';
                error_log("Delete Batch Error: " . mysqli_error($conn));
            }
            mysqli_stmt_close($stmt);
        }
    } else {
        $err = 'Invalid action.';
    }
}

// find batch details

$today = date('Y-m-d');

$batches = mysqli_query($conn,
    "SELECT 
        b.*,
        COUNT(DISTINCT s.student_id) as student_count,
        AVG(s.attendance_percentage) as avg_attendance,
        SUM(CASE WHEN a.status = 'present' AND a.attendance_date = '$today' THEN 1 ELSE 0 END) as today_present,
        SUM(CASE WHEN a.status = 'absent' AND a.attendance_date = '$today' THEN 1 ELSE 0 END) as today_absent,
        COUNT(DISTINCT CASE WHEN a.attendance_date = '$today' THEN a.computer_id END) as systems_used
     FROM batches b
     LEFT JOIN students s ON s.batch_id = b.id
     LEFT JOIN attendance a ON a.batch_id = b.id
     GROUP BY b.id
     ORDER BY b.id DESC"
);

// Fetch all schedules mapped to batch IDs
$schedules_query = mysqli_query($conn, "SELECT * FROM batch_schedules ORDER BY id ASC");
$batch_schedules = [];
while ($row = mysqli_fetch_assoc($schedules_query)) {
    $batch_schedules[$row['batch_id']][] = $row;
}

// analytics

$total_batches = 0;
$total_students = 0;
$attendance_today = 0;

$result = mysqli_query($conn, "SELECT COUNT(*) as c FROM batches");
if ($row = mysqli_fetch_assoc($result)) {
    $total_batches = $row['c'];
}

$result = mysqli_query($conn, "SELECT COUNT(*) as c FROM students");
if ($row = mysqli_fetch_assoc($result)) {
    $total_students = $row['c'];
}

$stmt = mysqli_prepare($conn, 
    "SELECT COUNT(*) as c FROM attendance WHERE attendance_date = ? AND status = 'present'"
);
mysqli_stmt_bind_param($stmt, "s", $today);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
if ($row = mysqli_fetch_assoc($result)) {
    $attendance_today = $row['c'];
}
mysqli_stmt_close($stmt);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Batches — Lab Management</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>

<div class="app-layout">
    <?php include '../includes/sidebar.php'; ?>

    <div class="main-content">
        <!-- TOPBAR -->
        <div class="topbar">
            <div class="topbar-left">
                <button class="hamburger-btn" onclick="toggleSidebar()">☰</button>
                <span class="topbar-title">Batch Management</span>
            </div>
            <div class="topbar-right">
                <span class="topbar-date" id="topbar-date"></span>
            </div>
        </div>

        <!-- PAGE BODY -->
        <div class="page-body">
            <div class="page-header">
                <div>
                    <div class="page-title">Batches</div>
                    <div class="page-subtitle">Manage batches and attendance analytics</div>
                </div>
                <button class="btn btn-primary" onclick="openAddModal()">+ Add Batch</button>
            </div>

            <!-- Messages -->
            <?php if ($msg): ?>
            <div class="alert alert-success">✓ <?= htmlspecialchars($msg) ?></div>
            <?php endif; ?>

            <?php if ($err): ?>
            <div class="alert alert-danger">⚠ <?= $err ?></div>
            <?php endif; ?>

            <!-- QUICK ANALYTICS -->
            <div class="stat-grid" style="grid-template-columns:repeat(3,1fr);margin-bottom:24px;">
                <div class="stat-card teal">
                    <div class="stat-icon">◈</div>
                    <div class="stat-value"><?= $total_batches ?></div>
                    <div class="stat-label">Total Batches</div>
                </div>
                <div class="stat-card blue">
                    <div class="stat-icon">👨‍🎓</div>
                    <div class="stat-value"><?= $total_students ?></div>
                    <div class="stat-label">Total Students</div>
                </div>
                <div class="stat-card green">
                    <div class="stat-icon">✓</div>
                    <div class="stat-value"><?= $attendance_today ?></div>
                    <div class="stat-label">Present Today</div>
                </div>
            </div>

            <!-- TABLE -->
            <div class="table-wrap">
                <div class="table-toolbar">
                    <span class="card-title">All Batches</span>
                    <div class="search-box">
                        <span class="search-icon">⌕</span>
                        <input type="text" id="search-input" class="form-control" placeholder="Search batches…">
                    </div>
                </div>

                <div class="table-scroll">
                    <table class="data-table" id="main-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Batch Name</th>
                                <th>Semester</th>
                                <th>Lab Schedules</th>
                                <th>Students</th>
                                <th>Attendance %</th>
                                <th>Present Today</th>
                                <th>Absent Today</th>
                                <th>Systems Used</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($batches) > 0): ?>
                                <?php $i = 1; while ($b = mysqli_fetch_assoc($batches)): ?>
                                <tr>
                                    <td class="mono text-muted"><?= $i++ ?></td>
                                    <td class="fw-bold"><?= htmlspecialchars($b['batch_name']) ?></td>
                                    <td>
                                        <span class="badge badge-blue">
                                            <?= htmlspecialchars($b['semester']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php 
                                        $scheds = $batch_schedules[$b['id']] ?? [];
                                        if (!empty($scheds)): 
                                            // Group schedules by time and room
                                            $grouped_scheds = [];
                                            foreach ($scheds as $sch) {
                                                $time_key = $sch['start_time'] . '|' . $sch['end_time'] . '|' . ($sch['lab_room'] ?? '');
                                                if (!isset($grouped_scheds[$time_key])) {
                                                    $grouped_scheds[$time_key] = [
                                                        'days' => [],
                                                        'start_time' => $sch['start_time'],
                                                        'end_time' => $sch['end_time'],
                                                        'lab_room' => $sch['lab_room']
                                                    ];
                                                }
                                                $grouped_scheds[$time_key]['days'][] = $sch['lab_day'];
                                            }

                                            $day_abbrs = [
                                                'Monday' => 'Mon',
                                                'Tuesday' => 'Tue',
                                                'Wednesday' => 'Wed',
                                                'Thursday' => 'Thu',
                                                'Friday' => 'Fri',
                                                'Saturday' => 'Sat',
                                                'Sunday' => 'Sun'
                                            ];

                                            foreach ($grouped_scheds as $group): 
                                                $abbr_days = array_map(function($d) use ($day_abbrs) {
                                                    return $day_abbrs[$d] ?? $d;
                                                }, $group['days']);
                                                $days_str = implode(', ', $abbr_days);
                                                $formatted_time = date('h:i A', strtotime($group['start_time'])) . ' - ' . date('h:i A', strtotime($group['end_time']));
                                        ?>
                                            <div style="margin-bottom: 8px; font-size: 13px; display: flex; flex-direction: column; gap: 4px;">
                                                <div style="display: flex; align-items: center; gap: 6px; white-space: nowrap;">
                                                    <span class="badge badge-teal" style="white-space: nowrap; font-size: 11px; padding: 2px 8px;"><?= htmlspecialchars($days_str) ?></span>
                                                    <?php if (!empty($group['lab_room'])): ?>
                                                        <span class="badge badge-blue" style="white-space: nowrap; font-size: 11px; padding: 2px 8px;">Room <?= htmlspecialchars($group['lab_room']) ?></span>
                                                    <?php endif; ?>
                                                </div>
                                                <div style="font-size: 12px; color: var(--text-secondary); font-weight: 500; padding-left: 2px; white-space: nowrap;">
                                                    <?= htmlspecialchars($formatted_time) ?>
                                                </div>
                                            </div>
                                        <?php 
                                            endforeach;
                                        else: 
                                        ?>
                                            <span class="text-muted">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge badge-teal">
                                            <?= $b['student_count'] ?> students
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge badge-green">
                                            <?= round($b['avg_attendance'] ?? 0, 2) ?>%
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge badge-green">
                                            <?= $b['today_present'] ?? 0 ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge badge-red">
                                            <?= $b['today_absent'] ?? 0 ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge badge-yellow">
                                            <?= $b['systems_used'] ?? 0 ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="table-actions">
                                            <button class="btn btn-secondary btn-sm" 
                                                    data-id="<?= $b['id'] ?>"
                                                    data-name="<?= htmlspecialchars($b['batch_name']) ?>"
                                                    data-sem="<?= htmlspecialchars($b['semester']) ?>"
                                                    data-schedules='<?= json_encode($batch_schedules[$b['id']] ?? []) ?>'
                                                    onclick="openEditNew(this)">
                                                ✎ Edit
                                            </button>
                                            <form method="POST" style="display:inline" 
                                                  onsubmit="return confirm('Delete this batch?')">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="id" value="<?= $b['id'] ?>">
                                                <button type="submit" class="btn btn-danger btn-sm">✕ Delete</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="12" class="text-center empty-state">
                                        <div class="empty-icon">◈</div>
                                        <div class="empty-title">No batches yet</div>
                                        <div class="empty-text">Click "Add Batch" to get started</div>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add modal -->
<div class="modal-overlay" id="add-modal">
    <div class="modal">
        <div class="modal-header">
            <span class="modal-title">Add New Batch</span>
            <button class="modal-close" onclick="closeModal('add-modal')">✕</button>
        </div>
        <form method="POST" id="add-batch-form" onsubmit="return validateBatchForm('add-batch-form')">
            <input type="hidden" name="action" value="add">
            <div class="modal-body">
                <div class="form-grid" style="grid-template-columns:1fr;">
                    
                    <!-- Batch Name -->
                    <div class="form-group">
                        <label class="form-label">Batch Name *</label>
                        <input type="text" 
                               name="batch_name" 
                               id="add-batch-name"
                               class="form-control" 
                               placeholder="e.g. BCA 1st Sem" 
                               required 
                               minlength="3" 
                               maxlength="50" 
                               pattern="[A-Za-z0-9\s\-]+"
                               title="Only letters, numbers, spaces and hyphens">
                    </div>

                    <!-- Semester -->
                    <div class="form-group">
                        <label class="form-label">Semester *</label>
                        <select name="semester" class="form-control" required>
                            <option value="">Select Semester</option>
                            <option value="1st Semester">1st Semester</option>
                            <option value="2nd Semester">2nd Semester</option>
                            <option value="3rd Semester">3rd Semester</option>
                            <option value="4th Semester">4th Semester</option>
                            <option value="5th Semester">5th Semester</option>
                            <option value="6th Semester">6th Semester</option>
                        </select>
                    </div>

                    <!-- Lab Schedules Manager -->
                    <div style="margin-top: 10px; border-top: 1px solid var(--border); padding-top: 15px;">
                        <label class="form-label" style="font-weight:700; color:var(--text-primary); margin-bottom: 8px; display: block;">Configure Lab Schedules *</label>
                        <div id="add-schedules-container">
                            <!-- Rows will be injected here dynamically -->
                        </div>
                        <button type="button" class="btn btn-secondary btn-sm" onclick="addNewScheduleRow('add-schedules-container')" style="margin-top: 8px;">
                            + Add Schedule Row
                        </button>
                    </div>

                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('add-modal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Add Batch</button>
            </div>
        </form>
    </div>
</div>

<!-- edit modal -->
<div class="modal-overlay" id="edit-modal">
    <div class="modal">
        <div class="modal-header">
            <span class="modal-title">Edit Batch</span>
            <button class="modal-close" onclick="closeModal('edit-modal')">✕</button>
        </div>
        <form method="POST" id="edit-batch-form" onsubmit="return validateBatchForm('edit-batch-form')">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" id="edit-id">
            <div class="modal-body">
                <div class="form-grid" style="grid-template-columns:1fr;">
                    
                    <!-- Batch Name -->
                    <div class="form-group">
                        <label class="form-label">Batch Name *</label>
                        <input type="text" 
                               name="batch_name" 
                               id="edit-name" 
                               class="form-control" 
                               required 
                               minlength="3" 
                               maxlength="50" 
                               pattern="[A-Za-z0-9\s\-]+"
                               title="Only letters, numbers, spaces and hyphens">
                    </div>

                    <!-- Semester -->
                    <div class="form-group">
                        <label class="form-label">Semester *</label>
                        <select name="semester" id="edit-sem" class="form-control" required>
                            <option value="">Select Semester</option>
                            <option value="1st Semester">1st Semester</option>
                            <option value="2nd Semester">2nd Semester</option>
                            <option value="3rd Semester">3rd Semester</option>
                            <option value="4th Semester">4th Semester</option>
                            <option value="5th Semester">5th Semester</option>
                            <option value="6th Semester">6th Semester</option>
                        </select>
                    </div>

                    <!-- Lab Schedules Manager -->
                    <div style="margin-top: 10px; border-top: 1px solid var(--border); padding-top: 15px;">
                        <label class="form-label" style="font-weight:700; color:var(--text-primary); margin-bottom: 8px; display: block;">Configure Lab Schedules *</label>
                        <div id="edit-schedules-container">
                            <!-- Rows will be injected here dynamically -->
                        </div>
                        <button type="button" class="btn btn-secondary btn-sm" onclick="addNewScheduleRow('edit-schedules-container')" style="margin-top: 8px;">
                            + Add Schedule Row
                        </button>
                    </div>

                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('edit-modal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<!-- JavaScript -->
<script src="../js/main.js"></script>

<script>
// Generate custom time dropdown options dynamically
function getCustomTimeOptions() {
    let html = '<option value="">Select Time</option>';
    for (let h = 7; h <= 20; h++) {
        ['00', '30'].forEach(m => {
            const val = `${String(h).padStart(2, '0')}:${m}`;
            const ampm = h >= 12 ? 'PM' : 'AM';
            const displayHour = h > 12 ? h - 12 : (h === 0 ? 12 : h);
            const display = `${String(displayHour).padStart(2, '0')}:${m} ${ampm}`;
            html += `<option value="${val}">${display}</option>`;
        });
    }
    return html;
}

// Toggle custom timing selectors inside a specific row
function toggleRowCustomTime(selectEl) {
    const row = selectEl.closest('.schedule-row');
    const customContainer = row.querySelector('.row-custom-time-container');
    const startSelect = row.querySelector('.custom-start-select');
    const endSelect = row.querySelector('.custom-end-select');
    
    if (selectEl.value === 'custom') {
        customContainer.style.display = 'flex';
        startSelect.required = true;
        endSelect.required = true;
    } else {
        customContainer.style.display = 'none';
        startSelect.required = false;
        endSelect.required = false;
        startSelect.value = '';
        endSelect.value = '';
    }
}

// Append a schedule input row dynamically
function addNewScheduleRow(containerId, data = null) {
    const container = document.getElementById(containerId);
    const rowId = 'sched-row-' + Date.now() + Math.random().toString(36).substr(2, 5);
    const timeOptionsHtml = getCustomTimeOptions();
    
    const rowDiv = document.createElement('div');
    rowDiv.className = 'schedule-row';
    rowDiv.id = rowId;
    rowDiv.style.cssText = 'display: flex; gap: 10px; align-items: center; margin-bottom: 12px; background: var(--bg-hover); padding: 12px; border: 1px solid var(--border); border-radius: 8px; flex-wrap: wrap;';
    
    rowDiv.innerHTML = `
        <div style="flex: 1; min-width: 120px;">
            <label class="form-label" style="font-size: 11px; font-weight:600;">Day</label>
            <select name="sched_day[]" class="form-control day-select" required>
                <option value="Monday">Monday</option>
                <option value="Tuesday">Tuesday</option>
                <option value="Wednesday">Wednesday</option>
                <option value="Thursday">Thursday</option>
                <option value="Friday">Friday</option>
                <option value="Saturday">Saturday</option>
            </select>
        </div>
        <div style="flex: 1.5; min-width: 180px;">
            <label class="form-label" style="font-size: 11px; font-weight:600;">Time Slot</label>
            <select name="sched_slot[]" class="form-control slot-select" required onchange="toggleRowCustomTime(this)">
                <option value="08:30-10:30">Slot 1 (08:30 AM - 10:30 AM)</option>
                <option value="10:30-12:30">Slot 2 (10:30 AM - 12:30 PM)</option>
                <option value="13:30-15:30">Slot 3 (01:30 PM - 03:30 PM)</option>
                <option value="15:30-17:30">Slot 4 (03:30 PM - 05:30 PM)</option>
                <option value="custom">Custom Timing...</option>
            </select>
        </div>
        <!-- Custom Times -->
        <div class="row-custom-time-container" style="display: none; gap: 6px; flex-wrap: nowrap;">
            <div>
                <label class="form-label" style="font-size: 11px; font-weight:600;">Start</label>
                <select name="sched_custom_start[]" class="form-control custom-start-select" style="min-width: 95px;">
                    ${timeOptionsHtml}
                </select>
            </div>
            <div>
                <label class="form-label" style="font-size: 11px; font-weight:600;">End</label>
                <select name="sched_custom_end[]" class="form-control custom-end-select" style="min-width: 95px;">
                    ${timeOptionsHtml}
                </select>
            </div>
        </div>
        <div style="width: 80px;">
            <label class="form-label" style="font-size: 11px; font-weight:600;">Room</label>
            <input type="text" name="sched_room[]" class="form-control room-input" placeholder="e.g. 101" maxlength="10" pattern="[0-9]*" oninput="filterLabRoom(this)">
        </div>
        <button type="button" class="btn btn-danger btn-sm" style="margin-top: 18px;" onclick="removeScheduleRow(this)">✕</button>
    `;
    
    container.appendChild(rowDiv);
    
    // Populate row values if editing
    if (data) {
        rowDiv.querySelector('.day-select').value = data.lab_day;
        rowDiv.querySelector('.room-input').value = data.lab_room || '';
        
        const startHMA = data.start_time ? data.start_time.substring(0, 5) : '';
        const endHMA = data.end_time ? data.end_time.substring(0, 5) : '';
        const timeSlotString = (startHMA && endHMA) ? `${startHMA}-${endHMA}` : '';
        
        const slotSelect = rowDiv.querySelector('.slot-select');
        let matched = false;
        for (let i = 0; i < slotSelect.options.length; i++) {
            if (slotSelect.options[i].value === timeSlotString) {
                slotSelect.value = timeSlotString;
                matched = true;
                break;
            }
        }
        
        if (!matched && startHMA && endHMA) {
            slotSelect.value = 'custom';
            const customContainer = rowDiv.querySelector('.row-custom-time-container');
            customContainer.style.display = 'flex';
            rowDiv.querySelector('.custom-start-select').value = startHMA;
            rowDiv.querySelector('.custom-end-select').value = endHMA;
        }
    }
}

// Remove schedule row
function removeScheduleRow(btn) {
    const row = btn.closest('.schedule-row');
    row.remove();
}

// Real-time character filtering
function filterBatchName(input) {
    input.value = input.value.replace(/[^A-Za-z0-9\s\-]/g, '');
}

function filterLabRoom(input) {
    input.value = input.value.replace(/[^0-9]/g, '');
}

// Main form validation
function validateBatchForm(formId) {
    const form = document.getElementById(formId);
    const batchName = form.querySelector('[name="batch_name"]').value.trim();
    const semester = form.querySelector('[name="semester"]').value;
    const errors = [];

    // Batch Name validation
    if (!batchName) {
        errors.push('✓ Batch Name is required');
    } else if (batchName.length < 3) {
        errors.push('✓ Batch Name must be at least 3 characters');
    } else if (batchName.length > 50) {
        errors.push('✓ Batch Name must not exceed 50 characters');
    } else if (!/^[A-Za-z0-9\s\-]+$/.test(batchName)) {
        errors.push('✓ Batch Name: Only letters, numbers, spaces and hyphens allowed');
    }

    // Semester validation
    if (!semester) {
        errors.push('✓ Please select a semester');
    }

    // Validate schedules
    const rows = form.querySelectorAll('.schedule-row');
    if (rows.length === 0) {
        errors.push('✓ Please add at least one Lab Schedule row');
    } else {
        const seen = new Set();
        rows.forEach((row, index) => {
            const day = row.querySelector('.day-select').value;
            const slot = row.querySelector('.slot-select').value;
            const room = row.querySelector('.room-input').value.trim();
            
            if (!day) {
                errors.push(`✓ Schedule Row ${index + 1}: Please select a Day`);
            }
            
            let timeKey = '';
            if (!slot) {
                errors.push(`✓ Schedule Row ${index + 1}: Please select a Time Slot`);
            } else if (slot === 'custom') {
                const startTime = row.querySelector('.custom-start-select').value;
                const endTime = row.querySelector('.custom-end-select').value;
                if (!startTime || !endTime) {
                    errors.push(`✓ Schedule Row ${index + 1}: Both custom start and end times must be selected`);
                } else if (startTime >= endTime) {
                    errors.push(`✓ Schedule Row ${index + 1}: End time must be after start time`);
                } else {
                    timeKey = `${day}|${startTime}|${endTime}`;
                }
            } else {
                timeKey = `${day}|${slot}`;
            }

            if (timeKey) {
                if (seen.has(timeKey)) {
                    errors.push(`✓ Schedule Row ${index + 1}: Duplicate schedule entry for ${day} at this time slot`);
                } else {
                    seen.add(timeKey);
                }
            }

            if (room && !/^[0-9]+$/.test(room)) {
                errors.push(`✓ Schedule Row ${index + 1}: Room number must contain only digits`);
            }
        });
    }

    // Show errors or submit
    if (errors.length > 0) {
        alert('Please fix the following errors:\n\n' + errors.join('\n'));
        return false;
    }
    
    return true;
}

// Open Add modal with 1 default schedule row
function openAddModal() {
    const container = document.getElementById('add-schedules-container');
    container.innerHTML = '';
    addNewScheduleRow('add-schedules-container');
    openModal('add-modal');
}

// Open Edit Modal with dynamically generated schedule rows
function openEditNew(btn) {
    const id = btn.getAttribute('data-id');
    const name = btn.getAttribute('data-name');
    const sem = btn.getAttribute('data-sem');
    const schedules = JSON.parse(btn.getAttribute('data-schedules') || '[]');
    
    document.getElementById('edit-id').value = id;
    document.getElementById('edit-name').value = name;
    document.getElementById('edit-sem').value = sem;
    
    const container = document.getElementById('edit-schedules-container');
    container.innerHTML = '';
    
    if (schedules.length > 0) {
        schedules.forEach(sched => {
            addNewScheduleRow('edit-schedules-container', sched);
        });
    } else {
        addNewScheduleRow('edit-schedules-container');
    }
    
    openModal('edit-modal');
}

// Add real-time filters on load
document.addEventListener('DOMContentLoaded', function() {
    const addBatchName = document.getElementById('add-batch-name');
    const editName = document.getElementById('edit-name');

    if (addBatchName) {
        addBatchName.addEventListener('input', function() { filterBatchName(this); });
    }
    if (editName) {
        editName.addEventListener('input', function() { filterBatchName(this); });
    }
});
</script>

</body>
</html>