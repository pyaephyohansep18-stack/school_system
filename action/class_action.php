<?php
session_start();
include '../core/db.php';

// Login မ၀င်ရသေးရင် မလုပ်ဆောင်ဘူး
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php"); exit();
}

// --- ADD CLASS ---
if (isset($_POST['add_class'])) {
    $name = $_POST['class_name'];
    $section = $_POST['section'];
    $type = $_POST['type'];
    // Teacher ID က အလွတ်ဖြစ်နေရင် NULL ထည့်မယ်
    $teacher_id = !empty($_POST['class_teacher_id']) ? $_POST['class_teacher_id'] : NULL;
    $capacity = $_POST['capacity'];

    $sql = "INSERT INTO classes (class_name, section, type, class_teacher_id, capacity) VALUES (?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sssii", $name, $section, $type, $teacher_id, $capacity);
    
    if ($stmt->execute()) {
        $_SESSION['success'] = "Class created successfully!";
    } else {
        $_SESSION['error'] = "Error: " . $conn->error;
    }
    header("Location: ../classes.php"); exit();
}

// --- UPDATE CLASS ---
if (isset($_POST['update_class'])) {
    $id = $_POST['class_id'];
    $name = $_POST['class_name'];
    $section = $_POST['section'];
    $type = $_POST['type'];
    $teacher_id = !empty($_POST['class_teacher_id']) ? $_POST['class_teacher_id'] : NULL;
    $capacity = $_POST['capacity'];

    $sql = "UPDATE classes SET class_name=?, section=?, type=?, class_teacher_id=?, capacity=? WHERE id=?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sssiii", $name, $section, $type, $teacher_id, $capacity, $id);

    if ($stmt->execute()) {
        $_SESSION['success'] = "Class updated successfully!";
    } else {
        $_SESSION['error'] = "Update failed.";
    }
    header("Location: ../classes.php"); exit();
}

// --- DELETE CLASS ---
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $conn->query("DELETE FROM classes WHERE id=$id");
    $_SESSION['success'] = "Class deleted successfully.";
    header("Location: ../classes.php"); exit();
}
?>