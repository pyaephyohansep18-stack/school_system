<?php
session_start();
include 'core/db.php';

$page = 'deposits';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: index.php");
    exit();
}

// Fetch Deposit Records
$sql = "SELECT i.*, s.full_name, s.admission_no, s.photo 
        FROM invoices i 
        JOIN students s ON i.student_id = s.id 
        WHERE i.description = 'Admission Deposit' 
        ORDER BY i.created_at DESC";
$result = $conn->query($sql);

// Calculate Total
$total_sql = "SELECT SUM(paid_amount) as total FROM invoices WHERE description = 'Admission Deposit'";
$total_deposit = $conn->query($total_sql)->fetch_assoc()['total'] ?? 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Deposit Records</title>
    <link href="assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/vendor/fontawesome/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <style>
        .table-glass td { vertical-align: middle; }
        .avatar-sm { width: 40px; height: 40px; border-radius: 50%; object-fit: cover; border: 2px solid #00d2d3; }
        .card-total { background: linear-gradient(135deg, #059669 0%, #10b981 100%); color: white; border:none; }
    </style>
</head>
<body>

    <div class="wrapper">
        <?php include 'includes/sidebar.php'; ?>

        <div id="content">
            <?php include 'includes/header.php'; ?>

            <div class="container-fluid p-4">
                
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h3 class="fw-bold text-white mb-0">Admission Deposits</h3>
                        <p class="text-white-50 mb-0">List of all collected security deposits</p>
                    </div>
                    <div class="card card-total p-3 rounded-3 shadow">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-wallet fa-2x me-3 opacity-50"></i>
                            <div>
                                <small class="text-uppercase fw-bold opacity-75" style="font-size:0.7rem;">Total Collected</small>
                                <h4 class="mb-0 fw-bold"><?php echo number_format($total_deposit); ?> Ks</h4>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card-custom p-0">
                    <div class="table-responsive">
                        <table class="table table-glass mb-0">
                            <thead>
                                <tr class="text-white-50">
                                    <th>Student</th>
                                    <th>Admission No</th>
                                    <th>Date</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th class="text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if($result->num_rows > 0): ?>
                                    <?php while($row = $result->fetch_assoc()): ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <img src="<?php echo !empty($row['photo']) ? $row['photo'] : 'assets/img/default_student.png'; ?>" class="avatar-sm me-3">
                                                <span class="fw-bold text-white"><?php echo $row['full_name']; ?></span>
                                            </div>
                                        </td>
                                        <td class="text-info fw-bold"><?php echo $row['admission_no']; ?></td>
                                        <td class="text-white-50"><?php echo date('d M, Y', strtotime($row['created_at'])); ?></td>
                                        <td class="text-success fw-bold">+ <?php echo number_format($row['paid_amount']); ?> Ks</td>
                                        <td><span class="badge bg-success bg-opacity-25 text-success border border-success">Secured</span></td>
                                        <td class="text-end">
                                            <a href="invoice_print.php?id=<?php echo $row['id']; ?>" target="_blank" class="btn btn-sm btn-outline-light"><i class="fas fa-print"></i> Receipt</a>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="6" class="text-center py-5 text-white-50">No deposits found.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
            <?php include 'includes/footer.php'; ?>
        </div>
    </div>

    <script src="assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById('sidebarCollapse').addEventListener('click', function () {
            document.getElementById('sidebar').classList.toggle('active');
        });
    </script>
</body>
</html>