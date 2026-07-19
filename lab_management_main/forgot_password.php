<?php
// ============================================================
// forgot_password.php — Request Password Reset
// ============================================================

session_start();

require_once 'includes/db.php';
require_once 'includes/email_config.php';

// Ensure the password resets table exists
$create_table_query = "CREATE TABLE IF NOT EXISTS `password_resets` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `email` VARCHAR(150) NOT NULL,
  `user_type` VARCHAR(50) NOT NULL,
  `otp_code` VARCHAR(6) NOT NULL,
  `expiry` INT NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";
mysqli_query($conn, $create_table_query);

require 'includes/PHPMailer/Exception.php';
require 'includes/PHPMailer/PHPMailer.php';
require 'includes/PHPMailer/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');

    if (empty($email)) {
        $error = 'Please enter your registered email address.';
    } else {
        $user_type = '';
        $user_id = 0;
        $pass_hash = '';

        // 1. Try Admin Lookup
        $stmt = mysqli_prepare($conn, "SELECT id, password FROM admin WHERE email=?");
        mysqli_stmt_bind_param($stmt, 's', $email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        if ($admin = mysqli_fetch_assoc($result)) {
            $user_type = 'admin';
            $user_id = $admin['id'];
            $pass_hash = $admin['password'];
        } else {
            // 2. Try Student Lookup
            $stmt = mysqli_prepare($conn, "SELECT id, password FROM students WHERE email=?");
            mysqli_stmt_bind_param($stmt, 's', $email);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            
            if ($student = mysqli_fetch_assoc($result)) {
                $user_type = 'student';
                $user_id = $student['id'];
                $pass_hash = $student['password'];
            }
        }

        if (empty($user_type)) {
            $error = 'No account is registered with this email address.';
        } else {
            // Generate a secure 6-digit numeric OTP
            $otp = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
            $expiry = time() + 600; // Expires in 10 minutes

            // Delete any existing OTP entries for this email
            $delete_stmt = mysqli_prepare($conn, "DELETE FROM password_resets WHERE email=?");
            mysqli_stmt_bind_param($delete_stmt, 's', $email);
            mysqli_stmt_execute($delete_stmt);

            // Store the new OTP in database
            $insert_stmt = mysqli_prepare($conn, "INSERT INTO password_resets (email, user_type, otp_code, expiry) VALUES (?, ?, ?, ?)");
            mysqli_stmt_bind_param($insert_stmt, 'sssi', $email, $user_type, $otp, $expiry);
            mysqli_stmt_execute($insert_stmt);

            // Instantiate PHPMailer
            $mail = new PHPMailer(true);

            try {
                // Server settings
                $mail->isSMTP();
                $mail->Host       = SMTP_HOST;
                $mail->SMTPAuth   = true;
                $mail->Username   = SMTP_USER;
                $mail->Password   = SMTP_PASS;
                $mail->Port       = SMTP_PORT;
                $mail->SMTPSecure = (SMTP_SECURE === 'ssl') ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;

                // Recipients
                $mail->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
                $mail->addAddress($email);

                // Content
                $mail->isHTML(true);
                $mail->Subject = 'Your OTP Code - Smart Computer Lab';
                
                $mail->Body = "
                <div style=\"font-family: sans-serif; max-width: 500px; margin: 0 auto; padding: 30px; border: 1px solid #e2e8f0; border-radius: 16px; background-color: #ffffff; box-shadow: 0 4px 12px rgba(0,0,0,0.05);\">
                    <div style=\"text-align: center; margin-bottom: 24px;\">
                        <span style=\"font-size: 40px;\">🔑</span>
                        <h2 style=\"color: #0f766e; margin-top: 10px; margin-bottom: 5px; font-weight: 700;\">Verification Code</h2>
                        <p style=\"color: #64748b; font-size: 14px; margin: 0;\">Smart Computer Lab Management System</p>
                    </div>
                    <p style=\"color: #1e293b; font-size: 15px; line-height: 1.6;\">Hello,</p>
                    <p style=\"color: #475569; font-size: 15px; line-height: 1.6;\">We received a request to reset your password. Use the verification code below to authorize this request:</p>
                    
                    <div style=\"text-align: center; margin: 32px 0;\">
                        <div style=\"display: inline-block; background-color: #f1f5f9; border: 1px dashed #cbd5e1; border-radius: 12px; padding: 16px 32px; font-size: 32px; font-weight: 700; color: #0f766e; letter-spacing: 6px; font-family: Courier, monospace;\">
                            " . htmlspecialchars($otp) . "
                        </div>
                    </div>
                    
                    <p style=\"color: #f85149; font-size: 13px; font-weight: 600; text-align: center; margin-bottom: 24px;\">⚠️ This code is valid for 10 minutes and can only be used once.</p>
                    
                    <hr style=\"border: 0; border-top: 1px solid #e2e8f0; margin: 24px 0;\">
                    <p style=\"font-size: 12px; color: #94a3b8; text-align: center; line-height: 1.5;\">If you did not request a password reset, you can safely ignore this email.</p>
                </div>
                ";

                $mail->send();
                
                // Redirect directly to reset page with parameters
                header("Location: reset_password.php?email=" . urlencode($email) . "&type=" . urlencode($user_type) . "&sent=1");
                exit();
            } catch (Exception $e) {
                $error = 'Failed to send recovery email. Mailer Error: ' . $mail->ErrorInfo;
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password — Lab Management System</title>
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
            <span class="login-logo-icon">🔑</span>
            <div class="login-logo-title">Recover Password</div>
            <div class="login-logo-sub">Enter your email and we'll send you an OTP code</div>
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

        <form method="POST" class="login-form">
            <div class="form-group">
                <label class="form-label" for="email">Registered Email Address</label>
                <input type="email"
                       id="email"
                       name="email"
                       class="form-control"
                       placeholder="yourname@domain.com"
                       required
                       autocomplete="email"
                       value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>">
            </div>

            <button type="submit" class="login-btn">
                Send OTP Code →
            </button>
        </form>
        
        <a href="index.php" class="back-link">← Back to Login</a>
    </div>
</div>

</body>
</html>
