<?php
session_start();
include '../core/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php"); exit();
}

// --- ADD SUBJECT ---
if (isset($_POST['add_subject'])) {
    $name = $_POST['subject_name'];
    $code = $_POST['subject_code'];
    $type = $_POST['type'];

    $sql = "INSERT INTO subjects (subject_name, subject_code, type) VALUES (?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sss", $name, $code, $type);
    
    if ($stmt->execute()) {
        $_SESSION['success'] = "Subject added successfully!";
    } else {
        $_SESSION['error'] = "Error: " . $conn->error;
    }
    header("Location: ../subjects.php"); exit();
}

// --- UPDATE SUBJECT ---
if (isset($_POST['update_subject'])) {
    $id = $_POST['subject_id'];
    $name = $_POST['subject_name'];
    $code = $_POST['subject_code'];
    $type = $_POST['type'];

    $sql = "UPDATE subjects SET subject_name=?, subject_code=?, type=? WHERE id=?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sssi", $name, $code, $type, $id);

    if ($stmt->execute()) {
        $_SESSION['success'] = "Subject updated successfully!";
    } else {
        $_SESSION['error'] = "Update failed.";
    }
    header("Location: ../subjects.php"); exit();
}

// --- DELETE SUBJECT ---
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $conn->query("DELETE FROM subjects WHERE id=$id");
    $_SESSION['success'] = "Subject deleted.";
    header("Location: ../subjects.php"); exit();
}
?>