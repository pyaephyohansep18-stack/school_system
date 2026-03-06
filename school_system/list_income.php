<?php
session_start();
include 'core/db.php';
if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit(); }

$search = $_GET['search'] ?? '';
$sql = "SELECT p.*, i.description, s.full_name, s.admission_no, s.photo 
        FROM payments p 
        JOIN invoices i ON p.invoice_id = i.id 
        JOIN students s ON i.student_id = s.id 
        WHERE s.full_name LIKE '%$search%' OR p.id LIKE '%$search%' 
        ORDER BY p.transaction_date DESC";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Income Report</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        /* (Use the SAME CSS as list_students.php above, plus these extras) */
        :root { --primary: #00d2d3; --dark-bg: #0f172a; }
        body { background-color: var(--dark-bg); color: #fff; font-family: 'Poppins', sans-serif; background-image: radial-gradient(at 100% 0%, hsla(158, 46%, 17%, 1) 0, transparent 50%), radial-gradient(at 0% 100%, hsla(225,39%,30%,1) 0, transparent 50%); min-height: 100vh; }
        
        .page-header { padding: 30px 0; display: flex; justify-content: space-between; align-items: center; }
        .page-title { font-weight: 700; font-size: 1.8rem; background: linear-gradient(90deg, #fff, #10b981); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        .search-input { width: 300px; background: rgba(0,0,0,0.3); border: 1px solid rgba(255,255,255,0.1); border-radius: 50px; padding: 12px 20px; color: #fff; }
        
        .premium-table { width: 100%; border-collapse: separate; border-spacing: 0 12px; margin-top: 20px; }
        .premium-table thead th { color: #94a3b8; text-transform: uppercase; font-size: 0.75rem; padding: 0 15px 10px; border: none; }
        .premium-table tbody tr { background: rgba(30, 41, 59, 0.6); backdrop-filter: blur(10px); transition: 0.2s; }
        .premium-table tbody tr:hover { transform: translateY(-3px); background: rgba(30, 41, 59, 0.9); border: 1px solid #10b981; }
        .premium-table td { padding: 15px; border-top: 1px solid rgba(255,255,255,0.05); border-bottom: 1px solid rgba(255,255,255,0.05); vertical-align: middle; }
        .premium-table td:first-child { border-radius: 12px 0 0 12px; }
        .premium-table td:last-child { border-radius: 0 12px 12px 0; }

        .amount-badge {
            font-size: 1rem; font-weight: 700; color: #10b981;
            background: rgba(16, 185, 129, 0.1); padding: 8px 15px; border-radius: 12px; border: 1px solid rgba(16, 185, 129, 0.2); display: inline-block;
        }
        .btn-back { width: 40px; height: 40px; border-radius: 12px; background: rgba(255,255,255,0.1); color: #fff; display: flex; align-items: center; justify-content: center; text-decoration: none; }
    </style>
</head>
<body>

<div class="container py-4">
    <div class="page-header">
        <div class="d-flex align-items-center gap-3">
            <a href="dashboard.php" class="btn-back"><i class="fas fa-arrow-left"></i></a>
            <div>
                <h2 class="page-title mb-0">Income Report</h2>
                <p class="text-white-50 mb-0 small">Transaction History</p>
            </div>
        </div>
        <form method="GET"><input type="text" name="search" class="search-input" placeholder="Search receipt..." value="<?php echo htmlspecialchars($search); ?>"></form>
    </div>

    <table class="premium-table">
        <thead>
            <tr>
                <th>Receipt ID</th>
                <th>Payer Info</th>
                <th>Description</th>
                <th>Date</th>
                <th class="text-end">Amount</th>
            </tr>
        </thead>
        <tbody>
            <?php while($row = $result->fetch_assoc()): ?>
            <tr>
                <td><span class="text-white-50">#<?php echo $row['id']; ?></span></td>
                <td>
                    <div class="d-flex align-items-center gap-3">
                        <img src="<?php echo !empty($row['photo'])?$row['photo']:'assets/img/default_student.png'; ?>" style="width:35px;height:35px;border-radius:50%;object-fit:cover;">
                        <div>
                            <div class="fw-bold text-white"><?php echo $row['full_name']; ?></div>
                            <small class="text-white-50"><?php echo $row['admission_no']; ?></small>
                        </div>
                    </div>
                </td>
                <td><span class="text-info"><?php echo $row['description']; ?></span></td>
                <td>
                    <div class="text-white"><?php echo date('d M, Y', strtotime($row['transaction_date'])); ?></div>
                    <small class="text-white-50"><?php echo date('h:i A', strtotime($row['transaction_date'])); ?></small>
                </td>
                <td class="text-end">
                    <div class="amount-badge">+ <?php echo number_format($row['amount_paid']); ?> Ks</div>
                    <div class="small text-white-50 mt-1"><?php echo $row['payment_method']; ?></div>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

</body>
</html>