<?php
include '../core/db.php';

if (isset($_GET['id']) && isset($_GET['status'])) {
    $id = $_GET['id'];
    $status = $_GET['status'];

    $new_status = ($status == 'active') ? 'inactive' : 'active';

    $stmt = $conn->prepare("UPDATE students SET status = ? WHERE id = ?");
    $stmt->bind_param("si", $new_status, $id);

    if ($stmt->execute()) {
        header("Location: ../students.php?msg=Status Changed Successfully");
    } else {
        echo "Error: " . $conn->error;
    }
}
?>