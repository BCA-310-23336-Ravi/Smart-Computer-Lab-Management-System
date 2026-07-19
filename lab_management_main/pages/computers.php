<?php

require_once '../includes/auth.php';
require_once '../includes/db.php';
require_once '../includes/cookie_helper.php';

$msg = $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action     = $_POST['action'] ?? '';
    $pc_number  = strtoupper(trim($_POST['pc_number'] ?? ''));
    $status     = $_POST['status'] ?? 'working';

    if (in_array($action, ['add', 'edit'])) {

        if (empty($pc_number)) {
            $err = 'PC Number is required.';
        }
        elseif (!in_array($status, ['working','maintenance','not_working'])) {
            $err = 'Invalid status.';
        }

        // add computer
        elseif ($action === 'add') {

            $stmt = mysqli_prepare(
                $conn,
                "INSERT INTO computers (pc_number, status) VALUES (?,?)"
            );

            mysqli_stmt_bind_param(
                $stmt,
                'ss',
                $pc_number,
                $status
            );

            if (mysqli_stmt_execute($stmt)) {
                $msg = 'Computer added.';
            } else {
                $err = 'PC number already exists or error: '
                     . mysqli_error($conn);
            }
        }

        // edit computer
        else {

            $id = (int)$_POST['id'];

            $stmt = mysqli_prepare(
                $conn,
                "UPDATE computers SET pc_number=?, status=? WHERE id=?"
            );

            mysqli_stmt_bind_param(
                $stmt,
                'ssi',
                $pc_number,
                $status,
                $id
            );

            if (mysqli_stmt_execute($stmt)) {
                $msg = 'Computer updated.';
            } else {
                $err = mysqli_error($conn);
            }
        }
    }

    // delete computer
    elseif ($action === 'delete') {

        $id = (int)$_POST['id'];

        if (mysqli_query($conn, "DELETE FROM computers WHERE id=$id")) {
            $msg = 'Computer deleted.';
        } else {
            $err = mysqli_error($conn);
        }
    }
}

// information

$today = date('Y-m-d');

$computers = mysqli_query(
    $conn,
    "SELECT
        c.*,
        COUNT(a.id) as usage_count,
        s.name as assigned_student,
        s.student_id,
        b.batch_name
     FROM computers c
     LEFT JOIN attendance a ON c.id = a.computer_id
     LEFT JOIN attendance ta ON c.id = ta.computer_id AND ta.attendance_date='$today'
     LEFT JOIN students s ON ta.student_id = s.student_id
     LEFT JOIN batches b ON s.batch_id = b.id
     GROUP BY c.id
     ORDER BY c.pc_number ASC"
);

// stats

$stats = mysqli_fetch_assoc(
    mysqli_query(
        $conn,
        "SELECT
            SUM(status='working') as working,
            SUM(status='maintenance') as maintenance,
            SUM(status='not_working') as not_working
         FROM computers"
    )
);

// additional stats

$assigned_today = mysqli_fetch_assoc(
    mysqli_query(
        $conn,
        "SELECT COUNT(DISTINCT computer_id) as c
         FROM attendance
         WHERE attendance_date='$today'
         AND computer_id IS NOT NULL"
    )
)['c'];

$free_today = ($stats['working'] ?? 0) - $assigned_today;

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Computers — Lab Management</title>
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
                <span class="topbar-title">Computer Management</span>
            </div>
            <div class="topbar-right">
                <span class="topbar-date" id="topbar-date"></span>
            </div>
        </div>

        <!-- PAGE BODY -->
        <div class="page-body">
            <div class="page-header">
                <div>
                    <div class="page-title">Computers / Systems</div>
                    <div class="page-subtitle">
                        Manage lab computers and system allocation. To register a lab PC, open 
                        <a href="../register_device.php" target="_blank" style="color: var(--accent); font-weight: 600; text-decoration: underline;">register_device.php</a> 
                        on that computer's browser and enter the unique token shown below.
                    </div>
                </div>
                <button class="btn btn-primary" onclick="openModal('add-modal')">+ Add Computer</button>
            </div>

            <?php if ($msg): ?>
            <div class="alert alert-success">✓ <?= htmlspecialchars($msg) ?></div>
            <?php endif; ?>

            <?php if ($err): ?>
            <div class="alert alert-danger">⚠ <?= htmlspecialchars($err) ?></div>
            <?php endif; ?>

            <!-- QUICK STATS -->
            <div class="stat-grid" style="grid-template-columns: repeat(5,1fr); margin-bottom:24px;">
                <div class="stat-card green">
                    <div class="stat-icon">✓</div>
                    <div class="stat-value"><?= $stats['working'] ?? 0 ?></div>
                    <div class="stat-label">Working</div>
                </div>
                <div class="stat-card yellow">
                    <div class="stat-icon">⚙</div>
                    <div class="stat-value"><?= $stats['maintenance'] ?? 0 ?></div>
                    <div class="stat-label">Maintenance</div>
                </div>
                <div class="stat-card red">
                    <div class="stat-icon">✕</div>
                    <div class="stat-value"><?= $stats['not_working'] ?? 0 ?></div>
                    <div class="stat-label">Not Working</div>
                </div>
                <div class="stat-card blue">
                    <div class="stat-icon">👨‍💻</div>
                    <div class="stat-value"><?= $assigned_today ?></div>
                    <div class="stat-label">Assigned Today</div>
                </div>
                <div class="stat-card teal">
                    <div class="stat-icon">🖥</div>
                    <div class="stat-value"><?= $free_today ?></div>
                    <div class="stat-label">Free Systems</div>
                </div>
            </div>

            <!-- TABLE -->
            <div class="table-wrap">
                <div class="table-toolbar">
                    <span class="card-title">All Computers</span>
                    <div class="search-box">
                        <span class="search-icon">⌕</span>
                        <input type="text" id="search-input" class="form-control" placeholder="Search…">
                    </div>
                </div>

                <div class="table-scroll">
                    <table class="data-table" id="main-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>PC Number</th>
                                <th>Registration Token</th>
                                <th>Status</th>
                                <th>Assigned To</th>
                                <th>Batch</th>
                                <th>Usage Count</th>
                                <th>Added On</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($computers) > 0): ?>
                                <?php $i = 1; while ($c = mysqli_fetch_assoc($computers)): ?>
                                <tr>
                                    <td class="mono text-muted"><?= $i++ ?></td>
                                    <td class="fw-bold mono"><?= htmlspecialchars($c['pc_number']) ?></td>
                                    <td class="mono fw-bold" style="color: var(--accent); letter-spacing: 0.5px;"><?= htmlspecialchars(getPCRegistrationToken($c['id'])) ?></td>
                                    <td>
                                        <?php
                                        $badges = [
                                            'working'      => 'badge-green',
                                            'maintenance'  => 'badge-yellow',
                                            'not_working'  => 'badge-red'
                                        ];
                                        $labels = [
                                            'working'      => 'Working',
                                            'maintenance'  => 'Maintenance',
                                            'not_working'  => 'Not Working'
                                        ];
                                        $s = $c['status'];
                                        ?>
                                        <span class="badge <?= $badges[$s] ?>"><?= $labels[$s] ?></span>
                                    </td>
                                    <td>
                                        <?php if ($c['assigned_student']): ?>
                                            <span class="badge badge-blue"><?= htmlspecialchars($c['assigned_student']) ?></span>
                                        <?php else: ?>
                                            <span class="text-muted">Available</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?= $c['batch_name']
                                            ? '<span class="badge badge-teal">' . htmlspecialchars($c['batch_name']) . '</span>'
                                            : '—'
                                        ?>
                                    </td>
                                    <td>
                                        <span class="badge badge-green"><?= $c['usage_count'] ?></span>
                                    </td>
                                    <td class="text-muted mono"><?= date('d M Y', strtotime($c['created_at'])) ?></td>
                                    <td>
                                        <div class="table-actions">
                                            <button class="btn btn-secondary btn-sm" 
                                                    onclick="openEdit(
                                                        <?= $c['id'] ?>,
                                                        '<?= addslashes($c['pc_number']) ?>',
                                                        '<?= $c['status'] ?>'
                                                    )">
                                                ✎ Edit
                                            </button>
                                            <form method="POST" style="display:inline" onsubmit="return confirmDelete()">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="id" value="<?= $c['id'] ?>">
                                                <button class="btn btn-danger btn-sm" type="submit">✕</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="9" class="text-center" style="padding:40px;">
                                        <div class="empty-state">
                                            <div class="empty-icon">▣</div>
                                            <div class="empty-title">No computers added</div>
                                            <div class="empty-text">Click "Add Computer" to add systems</div>
                                        </div>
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

<!-- add modal -->
<div class="modal-overlay" id="add-modal">
    <div class="modal">
        <div class="modal-header">
            <span class="modal-title">Add Computer</span>
            <button class="modal-close" onclick="closeModal('add-modal')">✕</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="add">
            <div class="modal-body">
                <div class="form-grid" style="grid-template-columns:1fr;">
                    <div class="form-group">
                        <label class="form-label">PC Number *</label>
                        <input type="text" 
                               name="pc_number" 
                               id="add-pc-number"
                               class="form-control" 
                               placeholder="e.g. PC-21" 
                               required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Status *</label>
                        <select name="status" class="form-control">
                            <option value="working">Working</option>
                            <option value="maintenance">Under Maintenance</option>
                            <option value="not_working">Not Working</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('add-modal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Add</button>
            </div>
        </form>
    </div>
</div>

<!-- EDIT MODAL -->
<div class="modal-overlay" id="edit-modal">
    <div class="modal">
        <div class="modal-header">
            <span class="modal-title">Edit Computer</span>
            <button class="modal-close" onclick="closeModal('edit-modal')">✕</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" id="edit-id">
            <div class="modal-body">
                <div class="form-grid" style="grid-template-columns:1fr;">
                    <div class="form-group">
                        <label class="form-label">PC Number *</label>
                        <input type="text" 
                               name="pc_number" 
                               id="edit-pc-number"
                               class="form-control" 
                               required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Status *</label>
                        <select name="status" id="edit-status" class="form-control">
                            <option value="working">Working</option>
                            <option value="maintenance">Under Maintenance</option>
                            <option value="not_working">Not Working</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('edit-modal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Save</button>
            </div>
        </form>
    </div>
</div>

<script src="../js/main.js"></script>

<script>
// real time validation

function filterPCNumber(input) {
    // Remove any character that is NOT letter, number, or hyphen
    input.value = input.value.replace(/[^A-Za-z0-9\-]/g, '');
    
    input.value = input.value.toUpperCase();
}

// Open Edit Modal
function openEdit(id, pc, status) {
    document.getElementById('edit-id').value = id;
    document.getElementById('edit-pc-number').value = pc;
    document.getElementById('edit-status').value = status;
    openModal('edit-modal');
}

// event listeners

document.addEventListener('DOMContentLoaded', function() {
    
    // ADD Modal - Real-time PC Number filtering
    const addPCNumber = document.getElementById('add-pc-number');
    if (addPCNumber) {
        addPCNumber.addEventListener('input', function() { 
            filterPCNumber(this); 
        });
    }

    
    const editPCNumber = document.getElementById('edit-pc-number');
    if (editPCNumber) {
        editPCNumber.addEventListener('input', function() { 
            filterPCNumber(this); 
        });
    }
});
</script>

</body>
</html>