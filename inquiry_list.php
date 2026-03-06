<?php
session_start();
include 'core/db.php';

$page = 'inquiry_list';

if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit(); }

// Fetch Pending Inquiries
$sql = "SELECT i.*, c.class_name FROM inquiries i 
        LEFT JOIN classes c ON i.class_id = c.id 
        WHERE i.status = 'pending' ORDER BY i.created_at DESC";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Inquiry List</title>
    <link href="assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/vendor/fontawesome/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/dashboard.css">
</head>
<body>
    <div class="wrapper">
        <?php include 'includes/sidebar.php'; ?>
        <div id="content">
            <?php include 'includes/header.php'; ?>
            
            <div class="container-fluid p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h3 class="text-white fw-bold">Inquiry / Waiting List</h3>
                    <a href="inquiry_add.php" class="btn btn-outline-warning"><i class="fas fa-plus me-2"></i> New Inquiry</a>
                </div>

                <div class="card-custom p-0 table-responsive">
                    <table class="table table-glass mb-0">
                        <thead>
                            <tr>
                                <th>Student Name</th>
                                <th>Class</th>
                                <th>Parent Info</th>
                                <th>Deposit</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($row = $result->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <div class="fw-bold text-white"><?php echo $row['full_name']; ?></div>
                                    <small class="text-white-50"><?php echo $row['gender']; ?> | <?php echo $row['dob']; ?></small>
                                </td>
                                <td><span class="badge bg-info text-dark"><?php echo $row['class_name'] ?? 'N/A'; ?></span></td>
                                <td>
                                    <div class="text-white"><?php echo $row['parent_name']; ?></div>
                                    <div class="text-white-50 small"><?php echo $row['phone']; ?></div>
                                </td>
                                <td>
                                    <?php if($row['deposit_amount'] > 0): ?>
                                        <div class="text-warning fw-bold"><?php echo number_format($row['deposit_amount']); ?> Ks</div>
                                        <?php if($row['payment_status'] == 'paid'): ?>
                                            <span class="badge bg-success" style="font-size:0.6rem">PAID</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger" style="font-size:0.6rem">UNPAID</span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="text-white-50">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="action/inquiry_action.php?confirm_id=<?php echo $row['id']; ?>" class="btn btn-sm btn-success fw-bold" onclick="return confirm('Confirm this student admission?');">
                                        <i class="fas fa-check-circle me-1"></i> Confirm
                                    </a>
                                    <a href="action/inquiry_action.php?delete_id=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-danger ms-1" onclick="return confirm('Delete this inquiry?');">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <script src="assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
</body>
</html>