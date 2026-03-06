<?php
session_start();
include 'core/db.php';

if (!isset($_GET['student_id'])) { echo "Student ID Required"; exit(); }
$student_id = $_GET['student_id'];

$student = $conn->query("SELECT full_name, admission_no FROM students WHERE id = '$student_id'")->fetch_assoc();

$summary = $conn->query("SELECT 
    SUM(amount) as total_payable,
    SUM(paid) as total_paid,
    (SUM(amount) - SUM(paid)) as balance
    FROM invoices WHERE student_id = '$student_id'")->fetch_assoc();

$invoices = $conn->query("SELECT * FROM invoices WHERE student_id = '$student_id' ORDER BY due_date ASC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Student Finance Profile</title>
    <link href="assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .card-stat { background: #fff; border-radius: 10px; padding: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); text-align: center; }
        .text-green { color: #2ecc71; }
        .text-red { color: #e74c3c; }
    </style>
</head>
<body class="bg-light">

<div class="container mt-5">
    <h3>Finance Profile: <?php echo $student['full_name']; ?> (<?php echo $student['admission_no']; ?>)</h3>
    
    <div class="row mt-4">
        <div class="col-md-4">
            <div class="card-stat">
                <h5>Total Payable</h5>
                <h3 class="text-primary"><?php echo number_format($summary['total_payable']); ?> MMK</h3>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card-stat">
                <h5>Total Paid</h5>
                <h3 class="text-green"><?php echo number_format($summary['total_paid']); ?> MMK</h3>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card-stat">
                <h5>Remaining Balance</h5>
                <h3 class="text-red"><?php echo number_format($summary['balance']); ?> MMK</h3>
            </div>
        </div>
    </div>

    <div class="card mt-4 p-4 border-0 shadow-sm">
        <h4>Payment History & Schedule</h4>
        <table class="table table-striped mt-3">
            <thead class="table-dark">
                <tr>
                    <th>Invoice ID</th>
                    <th>Billing Month</th>
                    <th>Due Date</th>
                    <th>Amount</th>
                    <th>Paid</th>
                    <th>Balance</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php while($inv = $invoices->fetch_assoc()): ?>
                <tr>
                    <td>#<?php echo $inv['id']; ?></td>
                    <td><?php echo $inv['billing_month']; ?></td>
                    <td><?php echo $inv['due_date']; ?></td>
                    <td><?php echo number_format($inv['amount']); ?></td>
                    <td><?php echo number_format($inv['paid']); ?></td>
                    <td><?php echo number_format($inv['amount'] - $inv['paid']); ?></td>
                    <td>
                        <?php if($inv['status'] == 'paid'): ?>
                            <span class="badge bg-success">Paid</span>
                        <?php elseif($inv['status'] == 'partial'): ?>
                            <span class="badge bg-warning text-dark">Partial</span>
                        <?php else: ?>
                            <span class="badge bg-danger">Unpaid</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

</body>
</html>