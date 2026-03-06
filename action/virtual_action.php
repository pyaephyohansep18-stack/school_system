<?php
session_start();
include '../core/db.php';

// --- Create New Live Class ---
if (isset($_POST['create_meeting'])) {
    $class_id = $_POST['class_id'];
    $topic = $_POST['topic'];
    $teacher_id = $_SESSION['user_id'];
    $start_time = $_POST['start_time'];
    
    // အသစ်ထပ်တိုးထားတဲ့ Data များ
    $platform = $_POST['platform']; 
    $join_url = isset($_POST['join_url']) ? $_POST['join_url'] : '';
    $meeting_code = '';

    // Logic: Platform ပေါ်မူတည်ပြီး Data သိမ်းပုံပြောင်းမယ်
    if ($platform == 'Jitsi') {
        // Jitsi ဆိုရင် Code အသစ်ထုတ်ပေးမယ်
        $meeting_code = "SchoolERP_Live_" . date('YmdHis') . "_" . uniqid();
    } else {
        // Zoom/Meet ဆိုရင် Code မလိုဘူး၊ Link ပဲလိုတယ် (Link ကို form ကနေ ယူထားပြီးသား)
        $meeting_code = ''; 
    }

    // Database ထဲထည့်မယ် (join_url နဲ့ platform ပါ ထည့်မယ်)
    $stmt = $conn->prepare("INSERT INTO virtual_classes (class_id, teacher_id, topic, meeting_code, join_url, platform, start_time) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("iisssss", $class_id, $teacher_id, $topic, $meeting_code, $join_url, $platform, $start_time);
    
    if ($stmt->execute()) {
        $_SESSION['success'] = "Live Class ($platform) Scheduled Successfully!";
    } else {
        $_SESSION['error'] = "Error creating class: " . $conn->error;
    }
    header("Location: ../live_classroom.php");
    exit();
}

// --- Delete Class ---
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    
    $stmt = $conn->prepare("DELETE FROM virtual_classes WHERE id = ?");
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        $_SESSION['success'] = "Class Removed Successfully!";
    } else {
        $_SESSION['error'] = "Error deleting class.";
    }
    header("Location: ../live_classroom.php");
    exit();
}
?>