<?php
// ============================================================
// register_device.php — Public Lab Device Registration
// ============================================================

require_once 'includes/db.php';
require_once 'includes/cookie_helper.php';

$msg = $err = '';
$registered_pc_name = '';

// Check if a cookie is already set
$current_pc_number = '';
if (isset($_COOKIE['lab_pc_token'])) {
    $pc_id = verifyPCToken($_COOKIE['lab_pc_token']);
    if ($pc_id !== false) {
        $check_stmt = mysqli_query($conn, "SELECT pc_number FROM computers WHERE id = $pc_id");
        if ($check_stmt && mysqli_num_rows($check_stmt) > 0) {
            $current_pc_number = mysqli_fetch_assoc($check_stmt)['pc_number'];
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = strtoupper(trim($_POST['token'] ?? ''));
    
    if (empty($token)) {
        $err = 'Please enter a registration token.';
    } else {
        // Fetch all computers
        $query = mysqli_query($conn, "SELECT id, pc_number, status FROM computers");
        $found = false;
        
        if ($query) {
            while ($row = mysqli_fetch_assoc($query)) {
                $derived = strtoupper(getPCRegistrationToken($row['id']));
                if ($derived === $token) {
                    $found = true;
                    $pc_id = $row['id'];
                    $registered_pc_name = $row['pc_number'];
                    
                    // Generate signed token and set cookie (valid for 1 year)
                    $signed_cookie_token = generatePCToken($pc_id);
                    setcookie('lab_pc_token', $signed_cookie_token, time() + (365 * 24 * 60 * 60), '/');
                    
                    $msg = "This device has been successfully registered as " . htmlspecialchars($registered_pc_name) . "!";
                    $current_pc_number = $registered_pc_name; // update current registered PC display
                    break;
                }
            }
        }
        
        if (!$found) {
            $err = 'Invalid registration token. Please verify the code in the Admin Panel.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register Lab Device</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        body {
            background: linear-gradient(135deg, #0f172a 0%, #1e1b4b 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            margin: 0;
            padding: 20px;
            font-family: system-ui, -apple-system, sans-serif;
            color: #f1f5f9;
        }
        
        .register-container {
            background: rgba(30, 41, 59, 0.7);
            backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 24px;
            width: 100%;
            max-width: 460px;
            padding: 40px 30px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.4);
            box-sizing: border-box;
        }

        .header {
            text-align: center;
            margin-bottom: 30px;
        }

        .header h1 {
            font-size: 24px;
            font-weight: 700;
            margin: 10px 0 5px 0;
            background: linear-gradient(135deg, #38bdf8, #818cf8);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .header p {
            color: #94a3b8;
            font-size: 14px;
            margin: 0;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            font-size: 13px;
            color: #cbd5e1;
        }

        .form-control {
            width: 100% !important;
            padding: 12px 16px !important;
            background: rgba(15, 23, 42, 0.95) !important;
            border: 1px solid rgba(255, 255, 255, 0.2) !important;
            border-radius: 12px !important;
            color: #ffffff !important;
            font-size: 16px !important;
            font-family: monospace !important;
            letter-spacing: 1px !important;
            box-sizing: border-box !important;
            transition: all 0.2s !important;
            text-align: center !important;
        }

        .form-control:focus {
            outline: none !important;
            border-color: #38bdf8 !important;
            box-shadow: 0 0 0 2px rgba(56, 189, 248, 0.3) !important;
        }

        .btn-submit {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, #0284c7, #4f46e5);
            border: none;
            border-radius: 12px;
            color: #fff;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
            box-shadow: 0 4px 12px rgba(79, 70, 229, 0.3);
        }

        .btn-submit:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 16px rgba(79, 70, 229, 0.4);
        }

        .alert {
            padding: 12px 16px;
            border-radius: 12px;
            font-size: 14px;
            margin-bottom: 20px;
            line-height: 1.4;
        }

        .alert-success {
            background: rgba(16, 185, 129, 0.15);
            border: 1px solid rgba(16, 185, 129, 0.3);
            color: #34d399;
        }

        .alert-danger {
            background: rgba(239, 68, 68, 0.15);
            border: 1px solid rgba(239, 68, 68, 0.3);
            color: #f87171;
        }

        .current-badge {
            background: rgba(56, 189, 248, 0.1);
            border: 1px dashed rgba(56, 189, 248, 0.3);
            border-radius: 12px;
            padding: 12px;
            text-align: center;
            font-size: 13px;
            color: #38bdf8;
            margin-bottom: 24px;
        }
        
        .footer-link {
            text-align: center;
            margin-top: 25px;
            font-size: 13px;
        }
        
        .footer-link a {
            color: #94a3b8;
            text-decoration: none;
            transition: color 0.2s;
        }
        
        .footer-link a:hover {
            color: #38bdf8;
        }

        .icon {
            font-size: 40px;
            margin-bottom: 10px;
            display: inline-block;
        }
    </style>
</head>
<body>

<div class="register-container">
    <div class="header">
        <span class="icon">🖥</span>
        <h1>Register Lab Device</h1>
        <p>Associate this system with a designated lab computer number</p>
    </div>

    <?php if ($msg): ?>
        <div class="alert alert-success">
            <strong>Success!</strong> <?= $msg ?>
        </div>
    <?php endif; ?>

    <?php if ($err): ?>
        <div class="alert alert-danger">
            <strong>Error:</strong> <?= $err ?>
        </div>
    <?php endif; ?>

    <?php if ($current_pc_number): ?>
        <div class="current-badge">
            🟢 Currently registered as <strong><?= htmlspecialchars($current_pc_number) ?></strong>
        </div>
    <?php endif; ?>

    <form method="POST">
        <div class="form-group">
            <label class="form-label" for="token">Enter Device Registration Token</label>
            <input type="text" 
                   name="token" 
                   id="token" 
                   class="form-control" 
                   placeholder="e.g. 5C28EF" 
                   maxlength="8" 
                   required 
                   autocomplete="off">
        </div>
        <button type="submit" class="btn-submit">Register Device</button>
    </form>
    
    <div class="footer-link">
        <a href="index.php">← Back to Portal Home</a>
    </div>
</div>

</body>
</html>
