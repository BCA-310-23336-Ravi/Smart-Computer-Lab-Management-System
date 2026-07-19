<?php

require_once '../includes/auth.php';
require_once '../includes/db.php';

$msg = '';
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action   = $_POST['action'] ?? '';
    $student_id = trim($_POST['student_id'] ?? '');
    $old_student_id = trim($_POST['old_student_id'] ?? '');
    $name     = trim($_POST['name'] ?? '');
    $class_roll_no = strtoupper(trim($_POST['class_roll_no'] ?? ''));
    $course   = trim($_POST['course'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $batch_id = (int)($_POST['batch_id'] ?? 0);
    $errors   = [];

    // VALIDATION
    

    if (in_array($action, ['add', 'edit'])) {

        // Name Validatiom
        if (empty($name)) {
            $errors[] = 'Student Name is required.';
        } elseif (strlen($name) < 2) {
            $errors[] = 'Student Name must be at least 2 characters.';
        } elseif (strlen($name) > 50) {
            $errors[] = 'Student Name must not exceed 50 characters.';
        } elseif (!preg_match('/^[A-Za-z\s]+$/', $name)) {
            $errors[] = 'Student Name can only contain letters and spaces.';
        }

        // Student ID Validation
        if (empty($student_id)) {
            $errors[] = 'Student ID is required.';
        } elseif (!preg_match('/^\d{3}-\d{4,6}$/', $student_id)) {
            $errors[] = 'Student ID must be in format: 3-digit College Code - 4-6 digit Student ID No (e.g. 101-0001).';
        }

        // Course Validation
        if (empty($course)) {
            $errors[] = 'Course is required.';
        } elseif (strlen($course) < 2) {
            $errors[] = 'Course must be at least 2 characters.';
        } elseif (strlen($course) > 100) {
            $errors[] = 'Course must not exceed 100 characters.';
        } elseif (!preg_match('/^[A-Za-z]+$/', $course)) {
            $errors[] = 'Course can only contain letters (no spaces, numbers or special characters).';
        }

        // Email Validation
        if (empty($email)) {
            $errors[] = 'Email is required.';
        } elseif (strlen($email) > 100) {
            $errors[] = 'Email must not exceed 100 characters.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        }

        // Password Validation
        if (empty($password)) {
            $errors[] = 'Password is required.';
        } elseif (strlen($password) < 6) {
            $errors[] = 'Password must be at least 6 characters.';
        } elseif (strlen($password) > 50) {
            $errors[] = 'Password must not exceed 50 characters.';
        }

        // Batch Validation
        if (empty($batch_id) || $batch_id <= 0) {
            $errors[] = 'Please select a valid batch.';
        }

        // Class Roll No Validation
        if (empty($class_roll_no)) {
            $errors[] = 'Class Roll No is required.';
        } elseif (!preg_match('/^[A-Z]-\d+$/', $class_roll_no)) {
            $errors[] = 'Class Roll No must be in format: Uppercase Letter - Digits (e.g. A-24).';
        }

        //  duplicate student_id 
        if (empty($errors)) {
            if ($action === 'add') {
                $stmt = mysqli_prepare($conn, 
                    "SELECT student_id FROM students WHERE student_id = ?"
                );
                mysqli_stmt_bind_param($stmt, "s", $student_id);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_store_result($stmt);
                
                if (mysqli_stmt_num_rows($stmt) > 0) {
                    $errors[] = 'A student with this Student ID already exists.';
                }
                mysqli_stmt_close($stmt);
                
            } elseif ($action === 'edit') {
                $stmt = mysqli_prepare($conn, 
                    "SELECT student_id FROM students WHERE student_id = ? AND student_id != ?"
                );
                mysqli_stmt_bind_param($stmt, "ss", $student_id, $old_student_id);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_store_result($stmt);
                
                if (mysqli_stmt_num_rows($stmt) > 0) {
                    $errors[] = 'Another student with this Student ID already exists.';
                }
                mysqli_stmt_close($stmt);
            }

            // duplicate email
            if (empty($errors)) {
                if ($action === 'add') {
                    $stmt = mysqli_prepare($conn, 
                        "SELECT student_id FROM students WHERE email = ?"
                    );
                    mysqli_stmt_bind_param($stmt, "s", $email);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_store_result($stmt);
                    
                    if (mysqli_stmt_num_rows($stmt) > 0) {
                        $errors[] = 'A student with this email already exists.';
                    }
                    mysqli_stmt_close($stmt);
                    
                } elseif ($action === 'edit') {
                    $stmt = mysqli_prepare($conn, 
                        "SELECT student_id FROM students WHERE email = ? AND student_id != ?"
                    );
                    mysqli_stmt_bind_param($stmt, "ss", $email, $old_student_id);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_store_result($stmt);
                    
                    if (mysqli_stmt_num_rows($stmt) > 0) {
                        $errors[] = 'Another student with this email already exists.';
                    }
                    mysqli_stmt_close($stmt);
                }
            }
        }

        //  error message database operation
        if (!empty($errors)) {
            $err = implode('<br>', $errors);
        } else {
            $hashed_password = hash('sha256', $password);

            if ($action === 'add') {
                $stmt = mysqli_prepare($conn,
                    "INSERT INTO students (student_id, name, course, email, password, batch_id, class_roll_no) 
                     VALUES (?, ?, ?, ?, ?, ?, ?)"
                );
                mysqli_stmt_bind_param($stmt, 'sssssis',
                    $student_id, $name, $course, $email, $hashed_password, $batch_id, $class_roll_no
                );

                if (mysqli_stmt_execute($stmt)) {
                    $msg = 'Student added successfully!';
                } else {
                    $err = 'Database Error: Unable to add student.';
                    error_log("Add Student Error: " . mysqli_error($conn));
                }
                mysqli_stmt_close($stmt);
                
            } elseif ($action === 'edit') {
                $stmt = mysqli_prepare($conn,
                    "UPDATE students 
                     SET student_id = ?, name = ?, course = ?, email = ?, password = ?, batch_id = ?, class_roll_no = ?
                     WHERE student_id = ?"
                );
                mysqli_stmt_bind_param($stmt, 'sssssiss',
                    $student_id, $name, $course, $email, $hashed_password, $batch_id, $class_roll_no, $old_student_id
                );

                if (mysqli_stmt_execute($stmt)) {
                    $msg = 'Student updated successfully!';
                } else {
                    $err = 'Database Error: Unable to update student.';
                    error_log("Edit Student Error: " . mysqli_error($conn));
                }
                mysqli_stmt_close($stmt);
            }
        }
    }

    // delete

    elseif ($action === 'delete') {
        $student_id = trim($_POST['student_id'] ?? '');
        
        if (empty($student_id)) {
            $err = 'Invalid student ID.';
        } else {
            $stmt = mysqli_prepare($conn, "DELETE FROM students WHERE student_id = ?");
            mysqli_stmt_bind_param($stmt, "s", $student_id);
            
            if (mysqli_stmt_execute($stmt)) {
                $msg = 'Student deleted successfully!';
            } else {
                $err = 'Database Error: Unable to delete student.';
                error_log("Delete Student Error: " . mysqli_error($conn));
            }
            mysqli_stmt_close($stmt);
        }
    } else {
        $err = 'Invalid action.';
    }
}

// batch filter

$filter_batch = (int)($_GET['batch_id'] ?? 0);

$where = $filter_batch ? "WHERE s.batch_id = $filter_batch" : '';

$students = mysqli_query($conn,
    "SELECT s.*, b.batch_name,
       COALESCE(s.face_registered, 0) AS face_registered
FROM students s
JOIN batches b ON s.batch_id = b.id
     $where
     ORDER BY s.student_id DESC"
);

$batches = mysqli_query($conn, "SELECT * FROM batches ORDER BY batch_name");

$batches_arr = [];
while ($b = mysqli_fetch_assoc($batches)) {
    $batches_arr[] = $b;
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Students — Lab Management</title>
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
                <span class="topbar-title">Student Management</span>
            </div>
            <div class="topbar-right">
                <span class="topbar-date" id="topbar-date"></span>
            </div>
        </div>

        <!-- PAGE BODY -->
        <div class="page-body">
            <div class="page-header">
                <div>
                    <div class="page-title">Students</div>
                    <div class="page-subtitle">Manage students and login accounts</div>
                </div>
                <button class="btn btn-primary" onclick="openModal('add-modal')">+ Add Student</button>
            </div>

            <?php if ($msg): ?>
            <div class="alert alert-success">✓ <?= htmlspecialchars($msg) ?></div>
            <?php endif; ?>

            <?php if ($err): ?>
            <div class="alert alert-danger">⚠ <?= $err ?></div>
            <?php endif; ?>

            <!-- TABLE -->
            <div class="table-wrap">
                <div class="table-toolbar">
                    <div class="d-flex align-center gap-2" style="flex-wrap:wrap;">
                        <span class="card-title">All Students</span>
                        <form method="GET" style="display:flex;gap:8px;align-items:center;">
                            <select name="batch_id" class="form-control" style="min-width:180px;" onchange="this.form.submit()">
                                <option value="0">All Batches</option>
                                <?php foreach ($batches_arr as $b): ?>
                                <option value="<?= $b['id'] ?>" <?= $filter_batch == $b['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($b['batch_name']) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </form>
                    </div>
                    <div class="search-box">
                        <span class="search-icon">⌕</span>
                        <input type="text" id="search-input" class="form-control" placeholder="Search students…">
                    </div>
                </div>

                <div class="table-scroll">
                    <table class="data-table" id="main-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Student Name</th>
                                <th>Student ID</th>
                                <th>Class Roll No.</th>
                                <th>Course</th>
                                <th>Email</th>
                                <th>Attendance %</th>
                                <th>Batch</th>
                                <th>Face</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($students) > 0): ?>
                                <?php $i = 1; while ($s = mysqli_fetch_assoc($students)): ?>
                                <tr>
                                    <td class="mono text-muted"><?= $i++ ?></td>
                                    <td class="fw-bold"><?= htmlspecialchars($s['name']) ?></td>
                                    <td class="mono"><?= htmlspecialchars($s['student_id']) ?></td>
                                    <td class="mono fw-bold"><?= htmlspecialchars($s['class_roll_no'] ?? '—') ?></td>
                                    <td><?= htmlspecialchars($s['course']) ?></td>
                                    <td><?= htmlspecialchars($s['email']) ?></td>
                                    <td>
                                        <span class="badge badge-green">
                                            <?= $s['attendance_percentage'] ?? 0 ?>%
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge badge-blue">
                                            <?= htmlspecialchars($s['batch_name']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($s['face_registered']): ?>
                                            <span class="badge badge-green">
                                                ✓ Registered
                                            </span>
                                        <?php else: ?>
                                            <span class="badge badge-danger">
                                                ✕ Not Registered
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="table-actions">
                                           <button
                                            class="btn btn-primary btn-sm"
                                            onclick="registerFace(
                                                '<?= addslashes($s['student_id']) ?>',
                                                '<?= addslashes($s['name']) ?>'
                                            )">

                                            📷 Face
                                        </button>
                                            <button class="btn btn-secondary btn-sm" 
                                                    onclick="openEdit(
                                                        '<?= addslashes($s['student_id']) ?>',
                                                        '<?= addslashes($s['name']) ?>',
                                                        '<?= addslashes($s['course']) ?>',
                                                        '<?= addslashes($s['email']) ?>',
                                                        <?= $s['batch_id'] ?>,
                                                        '<?= addslashes($s['class_roll_no'] ?? '') ?>'
                                                    )">
                                                ✎ Edit
                                            </button>
                                            <form method="POST" style="display:inline" 
                                                  onsubmit="return confirm('Delete this student?')">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="student_id" value="<?= htmlspecialchars($s['student_id']) ?>">
                                                <button class="btn btn-danger btn-sm" type="submit">✕</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="10" class="text-center empty-state">
                                        <div class="empty-icon">👨‍🎓</div>
                                        <div class="empty-title">No students found</div>
                                        <div class="empty-text">Click "Add Student" to get started</div>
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

<!-- add studdent -->
<div class="modal-overlay" id="add-modal">
    <div class="modal-box">
        <div class="modal-header">
            <h2>Add Student</h2>
            <button onclick="closeModal('add-modal')">✕</button>
        </div>
        <form method="POST" id="add-student-form" onsubmit="return validateStudentForm('add-student-form')">
            <input type="hidden" name="action" value="add">
            
            <!-- Name - Characters and spaces only -->
            <div class="form-group">
                <label>Name *</label>
                <input type="text" 
                       name="name" 
                       id="add-name"
                       class="form-control" 
                       placeholder="e.g. John Doe"
                       required 
                       minlength="2" 
                       maxlength="50" 
                       pattern="[A-Za-z\s]+"
                       title="Only letters and spaces allowed">
                
            </div>

            <div class="form-group">
                                <label>Student ID *</label>
                                <input type="text" 
                                       name="student_id" 
                                       id="add-roll"
                                       class="form-control" 
                                       placeholder="e.g. 101-0001"
                                       required 
                                       pattern="\d{3}-\d{4,6}"
                                       title="Must be: 3-digit College Code - 4-6 digit Student ID No (e.g. 101-0001)">
                                
                            </div>

                            <div class="form-group">
                                <label>Class Roll No. *</label>
                                <input type="text" 
                                       name="class_roll_no" 
                                       id="add-class-roll-no"
                                       class="form-control" 
                                       placeholder="e.g. A-24"
                                       required 
                                       pattern="[A-Z]-\d+"
                                       title="Must be in format: Uppercase Letter - Digits (e.g. A-24)">
                            </div>
            <div class="form-group">
                <label>Course *</label>
                <input type="text" 
                       name="course" 
                       id="add-course"
                       class="form-control" 
                       placeholder="e.g. BCA"
                       required 
                       minlength="2" 
                       maxlength="100" 
                       pattern="[A-Za-z]+"
                       title="Only letters allowed (no spaces)">
                
            </div>

            <div class="form-group">
                <label>Email *</label>
                <input type="email" 
                       name="email" 
                       id="add-email"
                       class="form-control" 
                       placeholder="e.g. student@example.com"
                       required 
                       maxlength="100">
            </div>

            <div class="form-group">
                <label>Password *</label>
                <input type="password" 
                       name="password" 
                       id="add-password"
                       class="form-control" 
                       placeholder="Min 6 characters"
                       required 
                       minlength="6" 
                       maxlength="50">
            </div>

            <div class="form-group">
                <label>Batch *</label>
                <select name="batch_id" class="form-control" required>
                    <option value="">Select Batch</option>
                    <?php foreach($batches_arr as $b): ?>
                    <option value="<?= $b['id'] ?>">
                        <?= htmlspecialchars($b['batch_name']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="modal-footer" style="margin-top: 20px;">
                <button type="button" class="btn btn-secondary" onclick="closeModal('add-modal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Add Student</button>
            </div>
        </form>
    </div>
</div>

<!-- EDIT STUDENT MODAL -->
<div class="modal-overlay" id="edit-modal">
    <div class="modal-box">
        <div class="modal-header">
            <h2>Edit Student</h2>
            <button onclick="closeModal('edit-modal')">✕</button>
        </div>
        <form method="POST" id="edit-student-form" onsubmit="return validateStudentForm('edit-student-form')">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="old_student_id" id="edit-old-student-id">
            
            
            <div class="form-group">
                <label>Name *</label>
                <input type="text" 
                       name="name" 
                       id="edit-name" 
                       class="form-control" 
                       required 
                       minlength="2" 
                       maxlength="50" 
                       pattern="[A-Za-z\s]+"
                       title="Only letters and spaces allowed">
                
            </div>

            
            <div class="form-group">
                <label>Student ID *</label>
                <input type="text" 
                       name="student_id" 
                       id="edit-student-id" 
                       class="form-control" 
                       required 
                       pattern="\d{3}-\d{4,6}"
                       title="Must be: 3-digit College Code - 4-6 digit Student ID No (e.g. 101-0001)">
                
            </div>

            <div class="form-group">
                <label>Class Roll No. *</label>
                <input type="text" 
                       name="class_roll_no" 
                       id="edit-class-roll-no" 
                       class="form-control" 
                       required 
                       pattern="[A-Z]-\d+"
                       title="Must be in format: Uppercase Letter - Digits (e.g. A-24)">
            </div>

            
            <div class="form-group">
                <label>Course *</label>
                <input type="text" 
                       name="course" 
                       id="edit-course" 
                       class="form-control" 
                       required 
                       minlength="2" 
                       maxlength="100" 
                       pattern="[A-Za-z]+"
                       title="Only letters allowed (no spaces)">
                
            </div>

            <div class="form-group">
                <label>Email *</label>
                <input type="email" 
                       name="email" 
                       id="edit-email" 
                       class="form-control" 
                       required 
                       maxlength="100">
            </div>

            <div class="form-group">
                <label>Password *</label>
                <input type="password" 
                       name="password" 
                       id="edit-password" 
                       class="form-control" 
                       placeholder="Min 6 characters"
                       required 
                       minlength="6" 
                       maxlength="50">
            </div>

            <div class="form-group">
                <label>Batch *</label>
                <select name="batch_id" id="edit-batch" class="form-control" required>
                    <?php foreach($batches_arr as $b): ?>
                    <option value="<?= $b['id'] ?>">
                        <?= htmlspecialchars($b['batch_name']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="modal-footer" style="margin-top: 20px;">
                <button type="button" class="btn btn-secondary" onclick="closeModal('edit-modal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Update Student</button>
            </div>
        </form>
    </div>
</div>
<div class="modal-overlay" id="face-modal">

    <div class="modal-box">

        <div class="modal-header">

            <h2>Register Face</h2>

            <button onclick="closeFaceModal()">
                ✕
            </button>

        </div>

        <input
            type="hidden"
            id="face-student-id">

        <div id="face-student-name"
             style="margin-bottom:15px;
                    font-weight:bold;">
        </div>

        <iframe
    id="face-frame"
    src=""
    width="700"
    height="650"
    style="border:none;">
</iframe>

    </div>

</div>
<script src="../js/main.js"></script>

<script>
// real time validation


function filterName(input) {
    input.value = input.value.replace(/[^A-Za-z\s]/g, '');
}


function filterStudentID(input) {
    input.value = input.value.replace(/[^0-9\-]/g, '');
}


function filterCourse(input) {
    input.value = input.value.replace(/[^A-Za-z]/g, '');
}

// form validation


function validateStudentForm(formId) {
    const form = document.getElementById(formId);
    const name = form.querySelector('[name="name"]').value.trim();
    const studentId = form.querySelector('[name="student_id"]').value.trim();
    const classRollNo = form.querySelector('[name="class_roll_no"]').value.trim();
    const course = form.querySelector('[name="course"]').value.trim();
    const email = form.querySelector('[name="email"]').value.trim();
    const password = form.querySelector('[name="password"]').value.trim();
    const batchId = form.querySelector('[name="batch_id"]').value;
    const errors = [];

    // Class Roll No validation
    if (!classRollNo) {
        errors.push('✓ Class Roll No is required');
    } else if (!/^[A-Z]-\d+$/.test(classRollNo)) {
        errors.push('✓ Class Roll No must be in format: Uppercase Letter - Digits (e.g. A-24)');
    }

    // Name validation - Letters and spaces only
    if (!name) {
        errors.push('✓ Student Name is required');
    } else if (name.length < 2) {
        errors.push('✓ Student Name must be at least 2 characters');
    } else if (name.length > 50) {
        errors.push('✓ Student Name must not exceed 50 characters');
    } else if (!/^[A-Za-z\s]+$/.test(name)) {
        errors.push('✓ Student Name: Only letters and spaces allowed');
    }

    // Student ID validation
    if (!studentId) {
        errors.push('✓ Student ID is required');
    } else if (!/^\d{3}-\d{4,6}$/.test(studentId)) {
        errors.push('✓ Student ID must be in format: 3-digit College Code - 4-6 digit Student ID No (e.g. 101-0001)');
    }

    // Course validation - Alphabet only
    if (!course) {
        errors.push('✓ Course is required');
    } else if (course.length < 2) {
        errors.push('✓ Course must be at least 2 characters');
    } else if (course.length > 100) {
        errors.push('✓ Course must not exceed 100 characters');
    } else if (!/^[A-Za-z]+$/.test(course)) {
        errors.push('✓ Course: Only letters allowed (no spaces, numbers, or special characters)');
    }

    // Email validation
    if (!email) {
        errors.push('✓ Email is required');
    } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
        errors.push('✓ Please enter a valid email address');
    }

    // Password validation
    if (!password) {
        errors.push('✓ Password is required');
    } else if (password.length < 6) {
        errors.push('✓ Password must be at least 6 characters');
    } else if (password.length > 50) {
        errors.push('✓ Password must not exceed 50 characters');
    }

    // Batch validation
    if (!batchId || batchId === '0') {
        errors.push('✓ Please select a batch');
    }

    // Show errors or submit
    if (errors.length > 0) {
        alert('Please fix the following errors:\n\n' + errors.join('\n'));
        return false;
    }
    
    return true;
}

// edit
function closeFaceModal() {
    document.getElementById(
        'face-frame'
    ).src = '';

    closeModal('face-modal');
}

// Listen for message from iframe (face registration completion)
window.addEventListener('message', function(event) {
    if (event.data && event.data.type === 'face_registered') {
        if (event.data.success) {
            closeFaceModal();
            if (typeof showToast === 'function') {
                showToast(event.data.message || 'Face registered successfully!', 'success');
            }
            setTimeout(() => {
                window.location.reload();
            }, 1000);
        }
    }
});

function filterClassRollNo(input) {
    let val = input.value.toUpperCase();
    val = val.replace(/[^A-Z0-9\-]/g, '');
    input.value = val;
}

function openEdit(studentId, name, course, email, batch, classRollNo) {
    document.getElementById('edit-old-student-id').value = studentId;
    document.getElementById('edit-name').value = name;
    document.getElementById('edit-student-id').value = studentId;
    document.getElementById('edit-course').value = course;
    document.getElementById('edit-email').value = email;
    document.getElementById('edit-batch').value = batch;
    document.getElementById('edit-class-roll-no').value = classRollNo || '';
    openModal('edit-modal');
}

// event listeners
function registerFace(studentId, name) {

    document.getElementById(
        'face-student-id'
    ).value = studentId;

    document.getElementById(
        'face-student-name'
    ).innerHTML =
        'Student: ' + name;

    document.getElementById(
        'face-frame'
    ).src =
        '../test_face_detection.php?student_id='
        + encodeURIComponent(studentId);

    openModal('face-modal');
}

document.addEventListener('DOMContentLoaded', function() {
    
    // ADD Modal - Real-time input filtering
    const addName = document.getElementById('add-name');
    const addRoll = document.getElementById('add-roll');
    const addClassRoll = document.getElementById('add-class-roll-no');
    const addCourse = document.getElementById('add-course');

    if (addName) {
        addName.addEventListener('input', function() { filterName(this); });
    }
    if (addRoll) {
        addRoll.addEventListener('input', function() { filterStudentID(this); });
    }
    if (addClassRoll) {
        addClassRoll.addEventListener('input', function() { filterClassRollNo(this); });
    }
    if (addCourse) {
        addCourse.addEventListener('input', function() { filterCourse(this); });
    }

    // EDIT Modal - Real-time input filtering
    const editName = document.getElementById('edit-name');
    const editRoll = document.getElementById('edit-student-id');
    const editClassRoll = document.getElementById('edit-class-roll-no');
    const editCourse = document.getElementById('edit-course');

    if (editName) {
        editName.addEventListener('input', function() { filterName(this); });
    }
    if (editRoll) {
        editRoll.addEventListener('input', function() { filterStudentID(this); });
    }
    if (editClassRoll) {
        editClassRoll.addEventListener('input', function() { filterClassRollNo(this); });
    }
    if (editCourse) {
        editCourse.addEventListener('input', function() { filterCourse(this); });
    }
});
</script>

</body>
</html>