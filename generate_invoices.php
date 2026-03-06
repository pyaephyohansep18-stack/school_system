<?php
session_start();
include 'core/db.php';

if (!isset($_SESSION['user_id'])) { exit(); }

if (isset($_POST['generate'])) {
    $student_id = $_POST['student_id'];
    $payment_plan = $_POST['payment_plan']; 

    $student_q = $conn->query("SELECT s.*, c.class_level FROM students s JOIN classes c ON s.class_id = c.id WHERE s.id = '$student_id'");
    $student = $student_q->fetch_assoc();
    $level = $student['class_level'];

    $struct_q = $conn->query("SELECT * FROM fee_structures WHERE class_level = '$level' ORDER BY id DESC LIMIT 1");
    $struct = $struct_q->fetch_assoc();

    if (!$struct) {
        $_SESSION['error'] = "No Fee Structure found for $level";
        header("Location: fees.php");
        exit();
    }

    $conn->query("UPDATE students SET payment_plan = '$payment_plan' WHERE id = '$student_id'");

    if ($payment_plan == 'full') {
        $amount = $struct['total_fee'] - $struct['full_payment_discount'];
        $title = "Full Course Fee ($level)";
        
        $stmt = $conn->prepare("INSERT INTO invoices (student_id, fee_type_id, amount, due_date, status, billing_month) VALUES (?, 1, ?, CURDATE(), 'unpaid', DATE_FORMAT(NOW(), '%Y-%m'))");
        $stmt->bind_param("id", $student_id, $amount);
        $stmt->execute();

    } else {
        $months = $struct['installment_months'];
        $monthly_amount = $struct['total_fee'] / $months;

        for ($i = 1; $i <= $months; $i++) {
            $due_date = date('Y-m-d', strtotime("+$i month"));
            $month_name = date('F', strtotime("+$i month"));
            
            $stmt = $conn->prepare("INSERT INTO invoices (student_id, fee_type_id, amount, due_date, status, billing_month) VALUES (?, 1, ?, ?, 'unpaid', ?)");
            $stmt->bind_param("idss", $student_id, $monthly_amount, $due_date, $month_name);
            $stmt->execute();
        }
    }

    $_SESSION['success'] = "Invoices Generated Successfully!";
    header("Location: student_finance_view.php?student_id=$student_id");
}
?>