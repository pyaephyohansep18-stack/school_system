<?php
session_start();
include 'core/db.php';

// 1. ACCESS CONTROL
// Admin, Manager, Finance, GA တို့ ကြည့်ခွင့်ရှိသည်
$allowed_roles = ['admin', 'manager', 'finance', 'ga'];
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], $allowed_roles)) {
    header("Location: index.php");
    exit();
}

$page = 'report_finance';

// 2. FILTER INPUTS
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$end_date   = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');
$type_filter = isset($_GET['type']) ? $_GET['type'] : 'all'; // all, income, expense

// 3. FETCH DATA
$data = [];

// --- A. Fetch Income (Payments) ---
if ($type_filter == 'all' || $type_filter == 'income') {
    $sql_inc = "SELECT 
                    p.transaction_date as date, 
                    'Income' as type, 
                    'Student Fees' as category, 
                    CONCAT(s.full_name, ' (', s.admission_no, ')') as description, 
                    p.amount_paid as amount,
                    p.payment_method 
                FROM payments p
                JOIN invoices i ON p.invoice_id = i.id
                JOIN students s ON i.student_id = s.id
                WHERE DATE(p.transaction_date) BETWEEN '$start_date' AND '$end_date'";
    $res_inc = $conn->query($sql_inc);
    while ($row = $res_inc->fetch_assoc()) {
        $data[] = $row;
    }
}

// --- B. Fetch Expenses ---
if ($type_filter == 'all' || $type_filter == 'expense') {
    $sql_exp = "SELECT 
                    e.expense_date as date, 
                    'Expense' as type, 
                    c.name as category, 
                    e.description, 
                    e.amount, 
                    'Cash' as payment_method 
                FROM expenses e
                LEFT JOIN expense_categories c ON e.category_id = c.id
                WHERE e.expense_date BETWEEN '$start_date' AND '$end_date'";
    $res_exp = $conn->query($sql_exp);
    while ($row = $res_exp->fetch_assoc()) {
        $data[] = $row;
    }
}

// Sort by Date DESC
usort($data, function($a, $b) {
    return strtotime($b['date']) - strtotime($a['date']);
});

// 4. CALCULATE TOTALS
$total_income = 0;
$total_expense = 0;
foreach ($data as $row) {
    if ($row['type'] == 'Income') $total_income += $row['amount'];
    else $total_expense += $row['amount'];
}
$net_profit = $total_income - $total_expense;

// 5. CSV EXPORT LOGIC
if (isset($_GET['export']) && $_GET['export'] == 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=Finance_Report_' . date('Ymd') . '.csv');
    
    $output = fopen('php://output', 'w');
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF)); // BOM for Excel
    
    fputcsv($output, ['Date', 'Type', 'Category', 'Description', 'Method', 'Income', 'Expense']);
    
    foreach ($data as $row) {
        $inc = ($row['type'] == 'Income') ? $row['amount'] : 0;
        $exp = ($row['type'] == 'Expense') ? $row['amount'] : 0;
        
        fputcsv($output, [
            date('d-M-Y', strtotime($row['date'])),
            $row['type'],
            $row['category'],
            $row['description'],
            $row['payment_method'],
            $inc,
            $exp
        ]);
    }
    fclose($output);
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Financial Report</title>
    <link href="assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/vendor/fontawesome/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    
    <style>
        .table-glass { background: rgba(255,255,255,0.05); backdrop-filter: blur(10px); color: #fff; }
        .table-glass th { background: rgba(255,255,255,0.1); color: #00d2d3; border-bottom: 2px solid rgba(255,255,255,0.1); }
        .table-glass td { border-bottom: 1px solid rgba(255,255,255,0.05); vertical-align: middle; }
        
        .stat-card-mini {
            background: rgba(30, 41, 59, 0.7); border: 1px solid rgba(255,255,255,0.1);
            border-radius: 12px; padding: 15px; color: white; position: relative; overflow: hidden;
        }
        
        @media print {
            body { background: #fff !important; color: #000 !important; }
            #sidebar, #sci-fi-loader, .no-print { display: none !important; }
            .wrapper { width: 100% !important; margin: 0 !important; padding: 0 !important; }
            #content { width: 100% !important; margin: 0 !important; }
            .table-glass { color: #000 !important; background: none !important; }
            .table-glass th { color: #000 !important; border-bottom: 2px solid #000 !important; }
            .table-glass td { border-bottom: 1px solid #ddd !important; }
            .text-white, .text-white-50 { color: #000 !important; }
            .print-header { display: block !important; margin-bottom: 20px; text-align: center; border-bottom: 2px solid #000; padding-bottom: 10px; }
            .badge { border: 1px solid #000 !important; color: #000 !important; }
        }
        .print-header { display: none; }
    </style>
</head>
<body>

    <div class="wrapper">
        <?php include 'includes/sidebar.php'; ?>

        <div id="content">
            <div class="no-print">
                <?php include 'includes/header.php'; ?>
            </div>
            
            <div class="container-fluid p-4">
                
                <div class="print-header">
                    <h3><?php echo isset($system_settings['school_name']) ? $system_settings['school_name'] : 'School ERP'; ?></h3>
                    <h4>Financial Statement</h4>
                    <p>Period: <?php echo date('d-M-Y', strtotime($start_date)); ?> to <?php echo date('d-M-Y', strtotime($end_date)); ?></p>
                </div>

                <div class="d-flex justify-content-between align-items-center mb-4 no-print">
                    <div>
                        <h3 class="fw-bold text-white mb-0"><i class="fas fa-file-invoice-dollar me-2 text-warning"></i> Financial Report</h3>
                        <p class="text-white-50 small mb-0">Income vs Expense Overview</p>
                    </div>
                    <div>
                        <button onclick="window.print()" class="btn btn-outline-light me-2">
                            <i class="fas fa-print me-2"></i> Print
                        </button>
                        <a href="?export=csv&start_date=<?php echo $start_date; ?>&end_date=<?php echo $end_date; ?>&type=<?php echo $type_filter; ?>" class="btn btn-success fw-bold">
                            <i class="fas fa-file-csv me-2"></i> Export CSV
                        </a>
                    </div>
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <div class="stat-card-mini border-success">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <small class="text-white-50 text-uppercase">Total Income</small>
                                    <h3 class="mb-0 fw-bold text-success"><?php echo number_format($total_income); ?> Ks</h3>
                                </div>
                                <div class="bg-success bg-opacity-25 p-3 rounded-circle text-success"><i class="fas fa-arrow-down"></i></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stat-card-mini border-danger">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <small class="text-white-50 text-uppercase">Total Expense</small>
                                    <h3 class="mb-0 fw-bold text-danger"><?php echo number_format($total_expense); ?> Ks</h3>
                                </div>
                                <div class="bg-danger bg-opacity-25 p-3 rounded-circle text-danger"><i class="fas fa-arrow-up"></i></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stat-card-mini border-info">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <small class="text-white-50 text-uppercase">Net Profit</small>
                                    <h3 class="mb-0 fw-bold text-info"><?php echo number_format($net_profit); ?> Ks</h3>
                                </div>
                                <div class="bg-info bg-opacity-25 p-3 rounded-circle text-info"><i class="fas fa-wallet"></i></div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card bg-dark border-secondary mb-4 no-print">
                    <div class="card-body p-3">
                        <form method="GET" class="row g-3 align-items-end">
                            <div class="col-md-3">
                                <label class="text-white-50 small mb-1">From Date</label>
                                <input type="date" name="start_date" class="form-control bg-secondary text-white border-0" value="<?php echo $start_date; ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="text-white-50 small mb-1">To Date</label>
                                <input type="date" name="end_date" class="form-control bg-secondary text-white border-0" value="<?php echo $end_date; ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="text-white-50 small mb-1">Type</label>
                                <select name="type" class="form-select bg-secondary text-white border-0">
                                    <option value="all" <?php echo ($type_filter == 'all') ? 'selected' : ''; ?>>All Transactions</option>
                                    <option value="income" <?php echo ($type_filter == 'income') ? 'selected' : ''; ?>>Income Only</option>
                                    <option value="expense" <?php echo ($type_filter == 'expense') ? 'selected' : ''; ?>>Expense Only</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <button type="submit" class="btn btn-warning w-100 fw-bold text-dark"><i class="fas fa-filter me-2"></i> Apply Filter</button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="card bg-transparent border-0">
                    <div class="table-responsive">
                        <table class="table table-glass table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Type</th>
                                    <th>Category</th>
                                    <th>Description</th>
                                    <th>Method</th>
                                    <th class="text-end">Amount (Ks)</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(count($data) > 0): ?>
                                    <?php foreach($data as $row): 
                                        $type_badge = ($row['type'] == 'Income') ? 'bg-success' : 'bg-danger';
                                        $text_color = ($row['type'] == 'Income') ? 'text-success' : 'text-danger';
                                        $sign = ($row['type'] == 'Income') ? '+' : '-';
                                    ?>
                                    <tr>
                                        <td><?php echo date('d M Y', strtotime($row['date'])); ?></td>
                                        <td><span class="badge <?php echo $type_badge; ?> rounded-pill px-3"><?php echo $row['type']; ?></span></td>
                                        <td class="fw-bold"><?php echo $row['category']; ?></td>
                                        <td class="small text-white-50"><?php echo $row['description']; ?></td>
                                        <td><?php echo $row['payment_method']; ?></td>
                                        <td class="text-end fw-bold <?php echo $text_color; ?>">
                                            <?php echo $sign . ' ' . number_format($row['amount']); ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td colspan="6" class="text-center py-5 text-white-50">No transactions found for this period.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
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