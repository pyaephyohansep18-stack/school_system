<?php
include 'core/db.php';

// Default Password for everyone: "password"
$password = password_hash('password', PASSWORD_DEFAULT);

echo "<h3>Creating Test Accounts...</h3>";

// 1. Create ADMIN (Username: admin)
$check = $conn->query("SELECT * FROM users WHERE username='admin'");
if ($check->num_rows == 0) {
    $sql = "INSERT INTO users (full_name, username, email, password, role, status) 
            VALUES ('System Admin', 'admin', 'admin@school.com', '$password', 'admin', 'active')";
    if ($conn->query($sql)) echo "✅ Admin Account Created (User: <b>admin</b> | Pass: <b>password</b>)<br>";
    else echo "❌ Error creating Admin: " . $conn->error . "<br>";
} else {
    echo "⚠️ Admin account already exists. (Pass might be different if you changed it)<br>";
}

// 2. Create TEACHER (Username: teacher1)
$check = $conn->query("SELECT * FROM users WHERE username='teacher1'");
if ($check->num_rows == 0) {
    $sql = "INSERT INTO users (full_name, username, email, password, role, status) 
            VALUES ('U Ba (Teacher)', 'teacher1', 'teacher1@school.com', '$password', 'teacher', 'active')";
    if ($conn->query($sql)) echo "✅ Teacher Account Created (User: <b>teacher1</b> | Pass: <b>password</b>)<br>";
}

// 3. Create STAFF/DRIVER (Username: driver1)
$check = $conn->query("SELECT * FROM users WHERE username='driver1'");
if ($check->num_rows == 0) {
    $sql = "INSERT INTO users (full_name, username, email, password, role, status) 
            VALUES ('Ko Maung (Driver)', 'driver1', 'driver@school.com', '$password', 'staff', 'active')";
    if ($conn->query($sql)) echo "✅ Driver Account Created (User: <b>driver1</b> | Pass: <b>password</b>)<br>";
}

// 4. Create STUDENT & PARENT (ID: 2025-001)
$check = $conn->query("SELECT * FROM students WHERE admission_no='2025-001'");
if ($check->num_rows == 0) {
    $sql = "INSERT INTO students (admission_no, full_name, password, parent_name, parent_phone, parent_password, status) 
            VALUES ('2025-001', 'Mg Mg', '$password', 'U Hla (Father)', '09123456789', '$password', 'active')";
    if ($conn->query($sql)) {
        echo "✅ Student Account Created (ID: <b>2025-001</b> | Pass: <b>password</b>)<br>";
        echo "✅ Parent Account Created (ID: <b>p2025-001</b> | Pass: <b>password</b>)<br>";
    }
} else {
    echo "⚠️ Student '2025-001' already exists.<br>";
}

echo "<hr><a href='index.php'>Go to Login Page</a>";
?>