<?php
session_start();
include '../core/db.php';

if (isset($_POST['add_fee_type'])) {
    $name = $_POST['fee_name'];
    $amount = $_POST['amount'];
    $desc = $_POST['description'];

    $stmt = $conn->prepare("INSERT INTO fee_types (fee_name, amount, description) VALUES (?, ?, ?)");
    $stmt->bind_param("sds", $name, $amount, $desc);
    
    if ($stmt->execute()) {
        $_SESSION['success'] = "Fee Type Created Successfully!";
    } else {
        $_SESSION['error'] = "Error creating fee type.";
    }
    header("Location: ../finance.php");
    exit();
}

if (isset($_POST['generate_bulk_invoice'])) {
    $fee_type_id = $_POST['fee_type_id'];
    $due_date = $_POST['due_date'];

    $fee_sql = "SELECT * FROM fee_types WHERE id = $fee_type_id";
    $fee_res = $conn->query($fee_sql);
    $fee = $fee_res->fetch_assoc();
    $amount = $fee['amount'];

    $students_sql = "SELECT id FROM students WHERE status = 'active'";
    $students_res = $conn->query($students_sql);

    $count = 0;
    if ($students_res->num_rows > 0) {
        while($std = $students_res->fetch_assoc()) {
            $invoice_no = "INV-" . date('Ymd') . "-" . $std['id'] . "-" . rand(100,999);
            
            $stmt = $conn->prepare("INSERT INTO invoices (invoice_no, student_id, fee_type_id, amount, due_date) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("siids", $invoice_no, $std['id'], $fee_type_id, $amount, $due_date);
            $stmt->execute();
            $count++;
        }
        $_SESSION['success'] = "Generated $count invoices successfully!";
    } else {
        $_SESSION['error'] = "No active students found.";
    }
    header("Location: ../finance.php");
    exit();
}

if (isset($_POST['collect_payment'])) {
    $invoice_id = $_POST['invoice_id'];
    $method = $_POST['payment_method'];
    $paid_date = date('Y-m-d');

    $stmt = $conn->prepare("UPDATE invoices SET status = 'paid', paid_date = ?, payment_method = ? WHERE id = ?");
    $stmt->bind_param("ssi", $paid_date, $method, $invoice_id);

    if ($stmt->execute()) {
        $_SESSION['success'] = "Payment Collected Successfully!";
    } else {
        $_SESSION['error'] = "Error collecting payment.";
    }
    header("Location: ../finance.php");
    exit();
}
?>