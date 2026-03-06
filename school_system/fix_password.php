<?php
include 'core/db.php';

// Password "password" ကို Hash လုပ်မယ်
$new_password = password_hash('password', PASSWORD_DEFAULT);

// Student ID '2025-001' အတွက် Parent Password ကို Update လုပ်မယ်
$sql = "UPDATE students 
        SET parent_password = '$new_password' 
        WHERE admission_no = '2025-001'";

if ($conn->query($sql) === TRUE) {
    echo "<h1>✅ Success!</h1>";
    echo "<p>Parent password for Student ID <b>2025-001</b> has been reset.</p>";
    echo "<p>Current Password: <b>password</b></p>";
    echo "<a href='index.php'>Go to Login</a>";
} else {
    echo "<h1>❌ Error</h1>";
    echo "Error updating record: " . $conn->error;
}
?>