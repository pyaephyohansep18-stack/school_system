<?php
include '../core/db.php';

if (isset($_POST['update_student'])) {
    $id = $_POST['id'];
    $admission_no = $_POST['admission_no'];
    $name = $_POST['name'];
    $dob = $_POST['dob'];
    $gender = $_POST['gender'];
    $parent_phone = $_POST['parent_phone'];
    $address = $_POST['address'];

    $stmt = $conn->prepare("UPDATE students SET admission_no=?, name=?, dob=?, gender=?, parent_phone=?, address=? WHERE id=?");
    $stmt->bind_param("ssssssi", $admission_no, $name, $dob, $gender, $parent_phone, $address, $id);

    if ($stmt->execute()) {
        header("Location: ../students.php?msg=Updated Successfully");
    } else {
        echo "Error: " . $conn->error;
    }
}
?>