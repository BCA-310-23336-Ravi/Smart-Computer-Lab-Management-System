<?php
// ============================================================
// email_config.php — SMTP & Password Recovery Configurations
// ============================================================

// SMTP Server Details
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587); // 587 for TLS, 465 for SSL
define('SMTP_USER', 'atulkumar9113448758@gmail.com');
define('SMTP_PASS', 'hzti wele svsf wjtm'); // Gmail App Password
define('SMTP_SECURE', 'tls'); // 'tls' or 'ssl'

// Sender Details
define('SMTP_FROM_EMAIL', 'atulkumar9113448758@gmail.com');
define('SMTP_FROM_NAME', 'Smart Computer Lab');

// Cryptographic Secret for Stateless Signatures
// WARNING: Keep this secret and change it to a random string in production!
define('RESET_SECRET', 'd87c2b6e14f9a08e3579b2416d8a7c2e9b01d4a8e357c98f02a5d3f81e6b9c74');
?>
