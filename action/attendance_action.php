<?php
session_start();
include '../core/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php"); exit();
}

if (isset($_POST['save_attendance'])) {
    $class_id = $_POST['class_id'];
    $date = $_POST['date'];
    $students = $_POST['students']; // Array of student data

    // Check if attendance already exists for this class/date -> Delete first to allow update
    $conn->query("DELETE FROM attendance WHERE class_id = $class_id AND date = '$date'");

    $count = 0;
    $stmt = $conn->prepare("INSERT INTO attendance (student_id, class_id, date, status, check_in_time, remarks) VALUES (?, ?, ?, ?, ?, ?)");

    foreach ($students as $student) {
        $sid = $student['id'];
        $status = $student['status'];
        $remark = $student['remark'];
        $time = date('H:i:s'); // Current time as check-in time for manual entry

        $stmt->bind_param("iissss", $sid, $class_id, $date, $status, $time, $remark);
        $stmt->execute();
        $count++;
    }

    $_SESSION['success'] = "Attendance saved for $count students!";
    header("Location: ../attendance.php?class_id=$class_id&date=$date");
    exit();
}
?>