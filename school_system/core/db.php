<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

date_default_timezone_set('Asia/Yangon');

// Server ပေါ်မှာပဲ Run မှာမို့ localhost သုံးတာ အကောင်းဆုံးပါ
$servername = "localhost";
$username = "school_admin";         
$password = "School@2026!";             
$dbname = "school_db";      

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Database Connection Failed: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");

$settings_sql = "SELECT * FROM settings WHERE id = 1";
$settings_res = $conn->query($settings_sql);
$system_settings = $settings_res->fetch_assoc();

if(!$system_settings) {
    $system_settings = [
        'school_name' => 'School ERP',
        'school_logo' => 'assets/img/logo.png',
        'school_address' => 'Yangon, Myanmar',
        'school_phone' => '',
        'school_email' => ''
    ];
}

$setting = $system_settings; 
?>