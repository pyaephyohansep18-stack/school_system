<?php
session_start();
include '../core/db.php';

// --- A. STUDENT LEAVE REQUEST (From Parent Portal) ---
if (isset($_POST['apply_for_student'])) {
    $student_id = $_POST['student_id'];
    $leave_type = $_POST['leave_type'];
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    $reason = $_POST['reason'];
    
    // File Upload (Image)
    $attachment = NULL;
    if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] == 0) {
        $ext = pathinfo($_FILES['attachment']['name'], PATHINFO_EXTENSION);
        $new_name = "LEAVE_STD_" . time() . "." . $ext;
        move_uploaded_file($_FILES['attachment']['tmp_name'], "../assets/uploads/leaves/" . $new_name);
        $attachment = "assets/uploads/leaves/" . $new_name;
    }

    $stmt = $conn->prepare("INSERT INTO leave_requests (user_id, student_id, leave_type, start_date, end_date, reason, attachment, teacher_status) VALUES (?, ?, ?, ?, ?, ?, ?, 'Pending')");
    // Parent's User ID (if logged in) or 0
    $uid = $_SESSION['user_id'] ?? 0; 
    $stmt->bind_param("iisssss", $uid, $student_id, $leave_type, $start_date, $end_date, $reason, $attachment);
    
    if ($stmt->execute()) {
        // Optional: Notify Teacher here
        $_SESSION['success'] = "Leave request submitted to Class Teacher!";
    } else {
        $_SESSION['error'] = "Submission failed.";
    }
    header("Location: ../parent_portal.php?tab=leave");
    exit();
}

// --- B. STAFF LEAVE REQUEST (From Staff Dashboard) ---
if (isset($_POST['apply_for_staff'])) {
    $user_id = $_SESSION['user_id'];
    $leave_type = $_POST['leave_type'];
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    $reason = $_POST['reason'];

    // File Upload
    $attachment = NULL;
    if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] == 0) {
        $ext = pathinfo($_FILES['attachment']['name'], PATHINFO_EXTENSION);
        $new_name = "LEAVE_STAFF_" . time() . "." . $ext;
        move_uploaded_file($_FILES['attachment']['tmp_name'], "../assets/uploads/leaves/" . $new_name);
        $attachment = "assets/uploads/leaves/" . $new_name;
    }

    // Workflow Logic:
    // 1. If Manager/Admin applies -> Auto Approved by Manager, goes to HR
    // 2. If Staff applies -> Pending Manager
    
    $role = $_SESSION['role'];
    $manager_status = ($role == 'admin' || $role == 'manager') ? 'Approved' : 'Pending';

    $stmt = $conn->prepare("INSERT INTO leave_requests (user_id, leave_type, start_date, end_date, reason, attachment, manager_status, hr_status) VALUES (?, ?, ?, ?, ?, ?, ?, 'Pending')");
    $stmt->bind_param("issssss", $user_id, $leave_type, $start_date, $end_date, $reason, $attachment, $manager_status);

    if ($stmt->execute()) {
        $_SESSION['success'] = "Leave request submitted for approval!";
    } else {
        $_SESSION['error'] = "Submission failed.";
    }
    header("Location: ../staff_leaves.php");
    exit();
}

// --- C. APPROVAL ACTIONS (Manager / HR / Teacher) ---
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = $_GET['id'];
    $action = $_GET['action']; // 'approve' or 'reject'
    $by = $_GET['by']; // 'manager', 'hr', 'teacher'
    $status = ($action == 'approve') ? 'Approved' : 'Rejected';
    
    // Check permission
    // ... (You can add deeper role checks here) ...

    if ($by == 'teacher') {
        $sql = "UPDATE leave_requests SET teacher_status = '$status' WHERE id = $id";
    } elseif ($by == 'manager') {
        $sql = "UPDATE leave_requests SET manager_status = '$status' WHERE id = $id";
    } elseif ($by == 'hr') {
        // HR is Final. If Approved, update Leave Balance in Users table (Optional Feature)
        $sql = "UPDATE leave_requests SET hr_status = '$status', status = '$status' WHERE id = $id";
    }

    if ($conn->query($sql)) {
        $_SESSION['success'] = "Request $status successfully!";
    }
    
    // Redirect back to management page
    header("Location: ../leave_management.php");
    exit();
}
?>