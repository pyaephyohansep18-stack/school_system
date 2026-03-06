<?php
include '../core/db.php';

if (isset($_POST['update_teacher'])) {
    $id = $_POST['id'];
    $name = $_POST['name'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $subject = $_POST['subject'];

    $stmt = $conn->prepare("UPDATE teachers SET name=?, email=?, phone=?, subject=? WHERE id=?");
    $stmt->bind_param("ssssi", $name, $email, $phone, $subject, $id);

    if ($stmt->execute()) {
        header("Location: ../teachers.php?msg=Teacher Updated Successfully");
    } else {
        echo "Error: " . $conn->error;
    }
}
?>