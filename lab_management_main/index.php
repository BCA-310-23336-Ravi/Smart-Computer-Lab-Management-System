<?php
// ============================================================
// index.php — Unified Login Page (Admin & Student)
// ============================================================

session_start();

require_once 'includes/db.php';

// Redirect if already logged in
if (isset($_SESSION['admin_id'])) {
    header('Location: pages/dashboard.php');
    exit();
}

if (isset($_SESSION['student_id'])) {
    header('Location: pages/student_dashboard.php');
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login_id = trim($_POST['login_id'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (empty($login_id) || empty($password)) {
        $error = 'Please enter Username/Roll Number and Password.';
    } else {
        $authenticated = false;

        // 1. Try Admin Login First
        $stmt = mysqli_prepare($conn, "SELECT id, password, full_name FROM admin WHERE username=?");
        mysqli_stmt_bind_param($stmt, 's', $login_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        if ($admin = mysqli_fetch_assoc($result)) {
            if ($password === $admin['password'] || hash('sha256', $password) === $admin['password']) {
                $_SESSION['admin_id']   = $admin['id'];
                $_SESSION['admin_name'] = $admin['full_name'];
                
                header('Location: pages/dashboard.php');
                exit();
            }
        }

        // 2. Try Student Login Second
        $stmt = mysqli_prepare(
            $conn,
            "SELECT s.*, b.batch_name, b.course, b.semester
             FROM students s
             LEFT JOIN batches b ON s.batch_id = b.id
             WHERE s.student_id=?"
        );
        mysqli_stmt_bind_param($stmt, 's', $login_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        if ($student = mysqli_fetch_assoc($result)) {
            if ($password === $student['password'] || hash('sha256', $password) === $student['password']) {
                $_SESSION['student_id']    = $student['student_id'];
                $_SESSION['student_name']  = $student['name'];
                $_SESSION['student_roll']  = $student['student_id'];
                $_SESSION['student_email'] = $student['email'];
                $_SESSION['student_batch'] = $student['batch_name'];
                $_SESSION['student_course'] = $student['course'];
                $_SESSION['student_semester'] = $student['semester'];
                $_SESSION['attendance_percentage'] = $student['attendance_percentage'];
                
                header('Location: pages/student_dashboard.php');
                exit();
            }
        }

        $error = 'Invalid Username/Roll Number or Password.';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — Lab Management System</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        /* Modern light minimalist style */
        body {
            background: #f8fafc;
            color: #0f172a;
            overflow-x: hidden;
            font-family: 'Space Grotesk', sans-serif;
            position: relative;
        }

        .login-page {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f1f5f9;
            padding: 20px;
        }

        .login-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            padding: 40px;
            width: 100%;
            max-width: 480px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05), 0 10px 15px -3px rgba(0, 0, 0, 0.08);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .login-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px -3px rgba(0, 0, 0, 0.08), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
        }

        .login-logo {
            text-align: center;
            margin-bottom: 28px;
        }

        .login-logo-icon {
            font-size: 36px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 64px;
            height: 64px;
            background: #0f766e;
            border-radius: 12px;
            margin-bottom: 12px;
            color: white;
        }

        .login-logo-title {
            font-size: 22px;
            font-weight: 700;
            color: #0f172a;
            letter-spacing: -0.5px;
        }

        .login-logo-sub {
            font-size: 13px;
            color: #64748b;
            margin-top: 4px;
        }

        .form-group {
            margin-bottom: 20px;
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .form-label {
            font-size: 12px;
            font-weight: 600;
            color: #475569;
            letter-spacing: 0.3px;
        }

        .form-control {
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            color: #0f172a;
            font-size: 14px;
            padding: 10px 14px;
            transition: all 0.2s ease;
        }

        .form-control:focus {
            outline: none;
            border-color: #0f766e;
            box-shadow: 0 0 0 3px rgba(15, 118, 110, 0.15);
        }

        .form-control::placeholder {
            color: #94a3b8;
        }

        .login-btn {
            width: 100%;
            padding: 11px;
            border: none;
            border-radius: 8px;
            background: #0f766e;
            color: white;
            font-weight: 600;
            font-size: 14.5px;
            cursor: pointer;
            transition: all 0.2s ease;
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 6px;
            margin-top: 8px;
        }

        .login-btn:hover {
            background: #0d615a;
        }

        .login-btn:active {
            transform: translateY(1px);
        }

        .alert {
            padding: 12px 14px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 500;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .alert-danger {
            background: #fef2f2;
            color: #b91c1c;
            border: 1px solid #fee2e2;
        }

        .alert-success {
            background: #f0fdf4;
            color: #15803d;
            border: 1px solid #bbf7d0;
        }

        /* Override global invalid border styles for clean login form */
        .form-control:invalid {
            border-color: #cbd5e1 !important;
            background-color: #ffffff !important;
        }
        
        .footer-info {
            text-align: center;
            font-size: 11px;
            color: #94a3b8;
            margin-top: 20px;
            letter-spacing: 0.1px;
        }
    </style>
</head>
<body>

<div class="login-page">

    <div class="login-card">
        <div class="login-logo">
            <span class="login-logo-icon">🖥</span>
            <div class="login-logo-title">Smart Computer Lab</div>
            <div class="login-logo-sub">Computer Lab Management Portal</div>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger">
                <span>⚠</span>
                <span><?= htmlspecialchars($error) ?></span>
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['reset']) && $_GET['reset'] === 'success'): ?>
            <div class="alert alert-success">
                <span>✓</span>
                <span>Password reset successfully! You can now log in.</span>
            </div>
        <?php endif; ?>

        <form method="POST" class="login-form" autocomplete="off">
            <!-- Fake fields to intercept browser autofill -->
            <div style="opacity: 0; position: absolute; top: 0; left: 0; height: 0; width: 0; z-index: -1; overflow: hidden;">
                <input type="text" name="fake_username_autofill" value="" autocomplete="off" />
                <input type="password" name="fake_password_autofill" value="" autocomplete="off" />
            </div>

            <div class="form-group">
                <label class="form-label" for="login_id">Username or Student ID</label>
                <input type="text"
                       id="login_id"
                       name="login_id"
                       class="form-control"
                       placeholder="Enter Username or Student ID"
                       required
                       autocomplete="off"
                       value="">
            </div>

            <div class="form-group">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <label class="form-label" for="password">Password</label>
                    <a href="forgot_password.php" style="font-size: 11.5px; color: #0f766e; font-weight: 600; text-decoration: none;">Forgot Password?</a>
                </div>
                <!-- Start as type="text" and change to "password" on focus to disable browser autofill completely -->
                <input type="text"
                       id="password"
                       name="password"
                       class="form-control"
                       placeholder="Enter Password"
                       required
                       autocomplete="off"
                       value=""
                       onfocus="this.type='password'">
            </div>

            <button type="submit" class="login-btn">
                Sign In →
            </button>
        </form>
        
        <div class="footer-info">
            Universal portal for students and administrators
        </div>
    </div>
</div>

</body>
</html>