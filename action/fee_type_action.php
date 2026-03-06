<?php
include '../core/db.php';

if (isset($_POST['save_fee_type'])) {
    $name = $_POST['name'];
    $amount = $_POST['amount'];
    $description = $_POST['description'];

    $stmt = $conn->prepare("INSERT INTO fee_types (name, amount, description) VALUES (?, ?, ?)");
    $stmt->bind_param("sds", $name, $amount, $description);

    if ($stmt->execute()) {
        header("Location: ../fee_types.php?msg=Fee Type Added Successfully");
    } else {
        echo "Error: " . $conn->error;
    }
}
?>