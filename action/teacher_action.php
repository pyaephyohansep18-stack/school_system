<?php
include '../core/db.php';

if (isset($_POST['save_teacher'])) {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $subject = $_POST['subject'];

    $stmt = $conn->prepare("INSERT INTO teachers (name, email, phone, subject) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $name, $email, $phone, $subject);

    if ($stmt->execute()) {
        header("Location: ../teachers.php?msg=Teacher Added Successfully");
    } else {
        echo "Error: " . $conn->error;
    }
}
?>