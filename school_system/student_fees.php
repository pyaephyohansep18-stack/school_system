<?php
session_start();
include 'core/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'student') {
    header("Location: index.php"); exit();
}

// student_portal.php နဲ့ တူအောင် user_id ကိုပဲ student_id အဖြစ်သုံးမယ်
$student_id = $_SESSION['user_id']; 
$student_name = $_SESSION['username'];

// 2. Fetch Invoices for THIS Student Only
$sql = "SELECT i.*, f.fee_name 
        FROM invoices i 
        JOIN fee_types f ON i.fee_type_id = f.id 
        WHERE i.student_id = '$student_id' 
        ORDER BY i.created_at DESC";
$invoices = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Fees & Receipts</title>
    <link href="assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/vendor/fontawesome/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <style>
        body { background-color: #1a1a1a; color: #fff; }
        .card-glass {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 15px;
        }
        .table-dark-custom th { background: #0f172a; color: #00d2d3; border:none; padding: 15px; }
        .table-dark-custom td { 
            background: rgba(0,0,0,0.2); 
            color: #ddd; 
            border-bottom: 1px solid rgba(255,255,255,0.05); 
            vertical-align: middle; 
            padding: 15px; 
        }
        .status-badge { padding: 5px 12px; border-radius: 20px; font-size: 0.8rem; letter-spacing: 1px; }
        
        /* Mobile Responsive adjustment */
        @media (max-width: 768px) {
            .table-responsive { font-size: 0.85rem; }
        }
    </style>
</head>
<body>

    <nav class="navbar navbar-dark bg-dark border-bottom border-secondary mb-4">
        <div class="container">
            <a class="navbar-brand fw-bold text-warning" href="student_portal.php">
                <i class="fas fa-graduation-cap me-2"></i> Student Portal
            </a>
            <span class="text-white-50">Welcome, <?php echo htmlspecialchars($student_name); ?></span>
        </div>
    </nav>

    <div class="container">
        
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h3 class="fw-bold mb-0">My Payment History</h3>
                <p class="text-white-50 mb-0">View invoices and download official receipts.</p>
            </div>
            <a href="student_portal.php" class="btn btn-outline-light btn-sm">
                <i class="fas fa-arrow-left me-2"></i> Back to Dashboard
            </a>
        </div>

        <div class="card card-glass">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-dark-custom mb-0">
                        <thead>
                            <tr>
                                <th>Invoice #</th>
                                <th>Description</th>
                                <th>Month</th>
                                <th>Amount</th>
                                <th>Status</th>
                                <th class="text-end">Receipt / Invoice</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if($invoices->num_rows > 0): ?>
                                <?php while($row = $invoices->fetch_assoc()): ?>
                                <tr>
                                    <td>
                                        <span class="text-info fw-bold">#<?php echo str_pad($row['id'], 5, '0', STR_PAD_LEFT); ?></span>
                                        <div class="small text-white-50"><?php echo date('d M Y', strtotime($row['created_at'])); ?></div>
                                    </td>
                                    <td>
                                        <span class="fw-bold"><?php echo $row['fee_name']; ?></span>
                                    </td>
                                    <td>
                                        <span class="badge bg-secondary"><?php echo $row['billing_month']; ?></span>
                                    </td>
                                    <td>
                                        <div class="fw-bold"><?php echo number_format($row['amount']); ?> Ks</div>
                                        <?php if($row['paid_amount'] > 0): ?>
                                            <div class="small text-success">Paid: <?php echo number_format($row['paid_amount']); ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php 
                                            if($row['status'] == 'paid') 
                                                echo '<span class="badge bg-success status-badge"><i class="fas fa-check-circle me-1"></i> PAID</span>';
                                            elseif($row['status'] == 'partial') 
                                                echo '<span class="badge bg-warning text-dark status-badge"><i class="fas fa-adjust me-1"></i> PARTIAL</span>';
                                            else 
                                                echo '<span class="badge bg-danger status-badge"><i class="fas fa-clock me-1"></i> UNPAID</span>';
                                        ?>
                                    </td>
                                    <td class="text-end">
                                        <a href="print_receipt.php?invoice_id=<?php echo $row['id']; ?>" target="_blank" class="btn btn-sm btn-info fw-bold">
                                            <i class="fas fa-file-pdf me-2"></i> View / Download
                                        </a>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="text-center py-5 text-white-50">
                                        <i class="fas fa-file-invoice fa-3x mb-3 opacity-50"></i>
                                        <p>No invoices found for your account yet.</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>

    <script src="assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
</body>
</html>