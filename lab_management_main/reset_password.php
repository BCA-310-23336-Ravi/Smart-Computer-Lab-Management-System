<?php
// ============================================================
// reset_password.php — Reset Password Form
// ============================================================

session_start();

require_once 'includes/db.php';
require_once 'includes/email_config.php';

$error = '';
$success = '';

// Read inputs from query parameters or POST body
$email = trim($_REQUEST['email'] ?? '');
$type  = trim($_REQUEST['type'] ?? '');
$sent  = isset($_GET['sent']);

if ($sent) {
    $success = 'A verification code (OTP) has been sent to your email address.';
}

$valid_params = true;
if (empty($email) || empty($type)) {
    $error = 'Invalid password recovery parameters. Please request a new OTP code.';
    $valid_params = false;
} elseif ($type !== 'admin' && $type !== 'student') {
    $error = 'Invalid user account type requested.';
    $valid_params = false;
}

// Process OTP and password update
if ($valid_params && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $otp = trim($_POST['otp'] ?? '');
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (empty($otp) || empty($new_password) || empty($confirm_password)) {
        $error = 'Please fill out all fields.';
    } elseif ($new_password !== $confirm_password) {
        $error = 'Passwords do not match.';
    } elseif (strlen($new_password) < 4) {
        $error = 'Password must be at least 4 characters long.';
    } else {
        // Look up the OTP record in the database
        $stmt = mysqli_prepare($conn, "SELECT otp_code, expiry FROM password_resets WHERE email=? AND user_type=?");
        mysqli_stmt_bind_param($stmt, 'ss', $email, $type);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if ($reset_row = mysqli_fetch_assoc($result)) {
            // Check if OTP matches and is not expired
            if ($otp === $reset_row['otp_code'] && time() <= $reset_row['expiry']) {
                $hashed = hash('sha256', $new_password);

                if ($type === 'admin') {
                    $update_stmt = mysqli_prepare($conn, "UPDATE admin SET password=? WHERE email=?");
                    mysqli_stmt_bind_param($update_stmt, 'ss', $hashed, $email);
                    mysqli_stmt_execute($update_stmt);
                } else {
                    $update_stmt = mysqli_prepare($conn, "UPDATE students SET password=? WHERE email=?");
                    mysqli_stmt_bind_param($update_stmt, 'ss', $hashed, $email);
                    mysqli_stmt_execute($update_stmt);
                }

                // Delete the OTP record to prevent reuse
                $delete_stmt = mysqli_prepare($conn, "DELETE FROM password_resets WHERE email=?");
                mysqli_stmt_bind_param($delete_stmt, 's', $email);
                mysqli_stmt_execute($delete_stmt);

                // Successfully updated - redirect back to login page
                header('Location: index.php?reset=success');
                exit();
            } else {
                $error = 'The verification code (OTP) is incorrect or has expired.';
            }
        } else {
            $error = 'No active verification code found for this email. Please request a new one.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password — Lab Management System</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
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

        .otp-input {
            text-align: center;
            font-size: 20px;
            font-weight: 700;
            letter-spacing: 6px;
            font-family: 'JetBrains Mono', monospace;
            color: #0f766e;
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
        
        .back-link {
            display: block;
            text-align: center;
            font-size: 13px;
            color: #0f766e;
            font-weight: 600;
            margin-top: 20px;
            text-decoration: none;
        }

        .back-link:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>

<div class="login-page">
    <div class="login-card">
        <div class="login-logo">
            <span class="login-logo-icon">🔒</span>
            <div class="login-logo-title">Set New Password</div>
            <div class="login-logo-sub">Enter your verification code and choose a new password</div>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger">
                <span>⚠</span>
                <span><?= htmlspecialchars($error) ?></span>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success">
                <span>✓</span>
                <span><?= htmlspecialchars($success) ?></span>
            </div>
        <?php endif; ?>

        <?php if ($valid_params): ?>
            <form method="POST" class="login-form">
                <input type="hidden" name="email" value="<?= htmlspecialchars($email) ?>">
                <input type="hidden" name="type" value="<?= htmlspecialchars($type) ?>">

                <div class="form-group">
                    <label class="form-label" for="otp">Enter 6-Digit OTP</label>
                    <input type="text"
                           id="otp"
                           name="otp"
                           class="form-control otp-input"
                           placeholder="••••••"
                           required
                           maxlength="6"
                           pattern="\d{6}"
                           autocomplete="one-time-code">
                </div>

                <div class="form-group">
                    <label class="form-label" for="new_password">New Password</label>
                    <input type="password"
                           id="new_password"
                           name="new_password"
                           class="form-control"
                           placeholder="••••••••"
                           required
                           minlength="4"
                           autocomplete="new-password">
                </div>

                <div class="form-group">
                    <label class="form-label" for="confirm_password">Confirm New Password</label>
                    <input type="password"
                           id="confirm_password"
                           name="confirm_password"
                           class="form-control"
                           placeholder="••••••••"
                           required
                           minlength="4"
                           autocomplete="new-password">
                </div>

                <button type="submit" class="login-btn">
                    Update Password →
                </button>
            </form>
        <?php else: ?>
            <p style="text-align: center; color: #64748b; font-size: 14px; line-height: 1.6; margin-bottom: 20px;">
                You cannot reset your password without request parameters. Please request a code first.
            </p>
        <?php endif; ?>

        <a href="index.php" class="back-link">← Back to Login</a>
    </div>
</div>

</body>
</html>
