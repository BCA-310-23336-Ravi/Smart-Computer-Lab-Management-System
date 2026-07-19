<?php
//  Database Connection
define('DB_HOST', 'localhost');
define('DB_USER', 'root');       // XAMPP default
define('DB_PASS', '');           // XAMPP default (empty)
define('DB_NAME', 'lab_management');

$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if (!$conn) {
    die("<div style='font-family:monospace;padding:20px;background:#1a1a1a;color:#ff4444;'>
        <h2>⚠ Database Connection Failed</h2>
        <p>Error: " . mysqli_connect_error() . "</p>
        <p>Make sure XAMPP MySQL is running and the database <strong>lab_management</strong> is imported.</p>
    </div>");
}
mysqli_set_charset($conn, 'utf8');
?>
