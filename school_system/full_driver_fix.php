<?php
include 'core/db.php';

echo "<h3>🛠️ Driver Account Fixing...</h3>";

// ၁။ Database Schema ပြင်မယ် (Driver Role လက်ခံအောင်လုပ်မယ်)
$sql_alter = "ALTER TABLE users MODIFY COLUMN role ENUM('admin','teacher','student','parent','staff','driver') DEFAULT 'staff'";
if ($conn->query($sql_alter)) {
    echo "✅ Database Role Structure Fixed.<br>";
} else {
    echo "⚠️ Role Structure Warning: " . $conn->error . "<br>";
}

// ၂။ driver1 အကောင့်အဟောင်းတွေ အကုန်ဖျက်မယ် (Duplicate ရှင်းရန်)
$conn->query("DELETE FROM users WHERE username = 'driver1'");
echo "✅ Old/Duplicate 'driver1' accounts deleted.<br>";

// ၃။ အကောင့်အသစ် ပြန်ဆောက်မယ်
$password = password_hash('password', PASSWORD_DEFAULT); // Pass: password
$sql_insert = "INSERT INTO users (username, full_name, email, password, role, designation, status) 
               VALUES ('driver1', 'Ko Maung (Driver)', 'driver@school.com', '$password', 'driver', 'Driver', 'active')";

if ($conn->query($sql_insert)) {
    echo "<h1>✅ Driver Account Created Successfully!</h1>";
    echo "<hr>";
    echo "<p>Please login with:</p>";
    echo "<ul>";
    echo "<li>Username: <b>driver1</b></li>";
    echo "<li>Password: <b>password</b></li>";
    echo "</ul>";
    echo "<br><a href='index.php' style='padding: 10px 20px; background: #00d2d3; color: #fff; text-decoration: none; border-radius: 5px;'>Go to Login</a>";
} else {
    echo "<h1>❌ Error:</h1> " . $conn->error;
}
?>