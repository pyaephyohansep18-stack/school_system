<?php
session_start();
include '../core/db.php';

// --- ADD HOLIDAY ---
if (isset($_POST['add_holiday'])) {
    $title = $_POST['title'];
    $start = $_POST['start_date'];
    $end = $_POST['end_date'];
    $type = $_POST['type'];
    $desc = $_POST['description'];

    $stmt = $conn->prepare("INSERT INTO holidays (title, start_date, end_date, type, description) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("sssss", $title, $start, $end, $type, $desc);

    if ($stmt->execute()) {
        $_SESSION['success'] = "Holiday Added Successfully!";
    } else {
        $_SESSION['error'] = "Error adding holiday.";
    }
    header("Location: ../holidays.php"); exit();
}

// --- DELETE HOLIDAY ---
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $conn->query("DELETE FROM holidays WHERE id = $id");
    $_SESSION['success'] = "Holiday Deleted!";
    header("Location: ../holidays.php"); exit();
}
?>