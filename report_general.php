<?php
session_start();
include 'core/db.php';

// 1. ACCESS CONTROL
$allowed_roles = ['admin', 'manager', 'ga'];
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], $allowed_roles)) {
    header("Location: index.php");
    exit();
}

$page = 'report_general';

// 2. FILTER DATE (For Finance & Attendance Stats)
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$end_date   = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');

// 3. FETCH KEY METRICS

// A. People Counts
$total_students = $conn->query("SELECT COUNT(*) as c FROM students WHERE status='active'")->fetch_assoc()['c'];
$total_staff    = $conn->query("SELECT COUNT(*) as c FROM users WHERE role IN ('teacher', 'staff', 'driver', 'admin') AND status='active'")->fetch_assoc()['c'];
$total_parents  = $conn->query("SELECT COUNT(DISTINCT parent_phone) as c FROM students WHERE parent_phone IS NOT NULL")->fetch_assoc()['c'];

// B. Financials (Based on Date Filter)
$income = $conn->query("SELECT SUM(amount_paid) as total FROM payments WHERE DATE(transaction_date) BETWEEN '$start_date' AND '$end_date'")->fetch_assoc()['total'];
$expense = $conn->query("SELECT SUM(amount) as total FROM expenses WHERE expense_date BETWEEN '$start_date' AND '$end_date'")->fetch_assoc()['total'];
$net_profit = $income - $expense;

// C. Attendance (Today)
$today = date('Y-m-d');
$att_present = $conn->query("SELECT COUNT(*) as c FROM attendance WHERE date='$today' AND status='present'")->fetch_assoc()['c'];
$att_total_marked = $conn->query("SELECT COUNT(*) as c FROM attendance WHERE date='$today'")->fetch_assoc()['c'];
$attendance_pct = ($att_total_marked > 0) ? round(($att_present / $att_total_marked) * 100, 1) : 0;

// D. Assets
$total_buses = $conn->query("SELECT COUNT(*) as c FROM school_buses WHERE status='Active'")->fetch_assoc()['c'];
$total_books = $conn->query("SELECT COUNT(*) as c FROM books")->fetch_assoc()['c'];

// E. Class-wise Student Breakdown
$class_data = [];
$class_res = $conn->query("SELECT c.class_name, COUNT(s.id) as student_count 
                           FROM classes c 
                           LEFT JOIN students s ON c.id = s.class_id AND s.status='active'
                           GROUP BY c.id ORDER BY c.class_name ASC");
while($row = $class_res->fetch_assoc()) {
    $class_data[] = $row;
}

// 4. CSV EXPORT
if (isset($_GET['export']) && $_GET['export'] == 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=General_Report_' . date('Ymd') . '.csv');
    
    $output = fopen('php://output', 'w');
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF)); // BOM
    
    // Summary Section
    fputcsv($output, ['--- GENERAL SUMMARY ---']);
    fputcsv($output, ['Metric', 'Value']);
    fputcsv($output, ['Total Active Students', $total_students]);
    fputcsv($output, ['Total Staff', $total_staff]);
    fputcsv($output, ['Active Buses', $total_buses]);
    fputcsv($output, ['Library Books', $total_books]);
    fputcsv($output, []);
    
    // Finance Section
    fputcsv($output, ['--- FINANCIAL SUMMARY (' . $start_date . ' to ' . $end_date . ') ---']);
    fputcsv($output, ['Total Income', $income]);
    fputcsv($output, ['Total Expense', $expense]);
    fputcsv($output, ['Net Profit', $net_profit]);
    fputcsv($output, []);

    // Class Section
    fputcsv($output, ['--- CLASS ENROLLMENT ---']);
    fputcsv($output, ['Class Name', 'Student Count']);
    foreach ($class_data as $c) {
        fputcsv($output, [$c['class_name'], $c['student_count']]);
    }
    
    fclose($output);
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>General Overview Report</title>
    <link href="assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/vendor/fontawesome/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    
    <style>
        .stat-card-large {
            background: rgba(30, 41, 59, 0.7);
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 15px;
            padding: 25px;
            height: 100%;
            transition: 0.3s;
        }
        .stat-card-large:hover { transform: translateY(-5px); border-color: var(--accent-color); }
        
        .progress-thin { height: 8px; background: rgba(255,255,255,0.1); border-radius: 10px; }
        
        .table-glass { background: rgba(255,255,255,0.05); color: #fff; }
        .table-glass th { background: rgba(255,255,255,0.1); color: #00d2d3; }
        
        @media print {
            body { background: #fff !important; color: #000 !important; }
            #sidebar, #sci-fi-loader, .no-print { display: none !important; }
            .wrapper { width: 100% !important; margin: 0 !important; padding: 0 !important; }
            #content { width: 100% !important; margin: 0 !important; }
            .stat-card-large { border: 1px solid #000 !important; color: #000 !important; background: none !important; }
            .text-white, .text-white-50 { color: #000 !important; }
            .badge { border: 1px solid #000 !important; color: #000 !important; }
            .print-header { display: block !important; margin-bottom: 20px; text-align: center; border-bottom: 2px solid #000; padding-bottom: 10px; }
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
                    <h4>General Overview Report</h4>
                    <p>Report Date: <?php echo date('d M Y'); ?></p>
                </div>

                <div class="d-flex justify-content-between align-items-center mb-4 no-print">
                    <div>
                        <h3 class="fw-bold text-white mb-0"><i class="fas fa-tachometer-alt me-2 text-info"></i> General Overview</h3>
                        <p class="text-white-50 small mb-0">System-wide Statistics & Metrics</p>
                    </div>
                    <div>
                        <button onclick="window.print()" class="btn btn-outline-light me-2">
                            <i class="fas fa-print me-2"></i> Print
                        </button>
                        <a href="?export=csv&start_date=<?php echo $start_date; ?>&end_date=<?php echo $end_date; ?>" class="btn btn-success fw-bold">
                            <i class="fas fa-file-csv me-2"></i> Export Summary
                        </a>
                    </div>
                </div>

                <div class="card bg-dark border-secondary mb-4 no-print">
                    <div class="card-body p-3">
                        <form method="GET" class="row g-3 align-items-end">
                            <div class="col-md-5">
                                <label class="text-white-50 small mb-1">Financial Period Start</label>
                                <input type="date" name="start_date" class="form-control bg-secondary text-white border-0" value="<?php echo $start_date; ?>">
                            </div>
                            <div class="col-md-5">
                                <label class="text-white-50 small mb-1">Financial Period End</label>
                                <input type="date" name="end_date" class="form-control bg-secondary text-white border-0" value="<?php echo $end_date; ?>">
                            </div>
                            <div class="col-md-2">
                                <button type="submit" class="btn btn-primary w-100 fw-bold"><i class="fas fa-sync-alt me-2"></i> Update</button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-md-3">
                        <div class="stat-card-large">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h2 class="fw-bold text-white mb-0"><?php echo $total_students; ?></h2>
                                    <span class="text-white-50">Active Students</span>
                                </div>
                                <i class="fas fa-user-graduate fa-2x text-primary opacity-50"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card-large">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h2 class="fw-bold text-white mb-0"><?php echo $total_staff; ?></h2>
                                    <span class="text-white-50">Total Staff</span>
                                </div>
                                <i class="fas fa-chalkboard-teacher fa-2x text-warning opacity-50"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card-large">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h2 class="fw-bold text-white mb-0"><?php echo $total_buses; ?></h2>
                                    <span class="text-white-50">Active Buses</span>
                                </div>
                                <i class="fas fa-bus fa-2x text-info opacity-50"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card-large">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h2 class="fw-bold text-white mb-0"><?php echo $attendance_pct; ?>%</h2>
                                    <span class="text-white-50">Attendance (Today)</span>
                                </div>
                                <i class="fas fa-clock fa-2x text-success opacity-50"></i>
                            </div>
                            <div class="progress progress-thin mt-3">
                                <div class="progress-bar bg-success" style="width: <?php echo $attendance_pct; ?>%"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row g-4">
                    
                    <div class="col-md-6">
                        <div class="card bg-transparent border border-secondary h-100">
                            <div class="card-header bg-dark border-secondary">
                                <h5 class="text-white mb-0"><i class="fas fa-wallet me-2"></i> Financial Overview</h5>
                                <small class="text-white-50"><?php echo date('d M Y', strtotime($start_date)); ?> - <?php echo date('d M Y', strtotime($end_date)); ?></small>
                            </div>
                            <div class="card-body text-white">
                                <div class="row text-center mb-4">
                                    <div class="col-4 border-end border-secondary">
                                        <small class="text-success text-uppercase fw-bold">Income</small>
                                        <h4 class="mt-2 text-success"><?php echo number_format($income); ?></h4>
                                    </div>
                                    <div class="col-4 border-end border-secondary">
                                        <small class="text-danger text-uppercase fw-bold">Expense</small>
                                        <h4 class="mt-2 text-danger"><?php echo number_format($expense); ?></h4>
                                    </div>
                                    <div class="col-4">
                                        <small class="text-info text-uppercase fw-bold">Net Profit</small>
                                        <h4 class="mt-2 text-info"><?php echo number_format($net_profit); ?></h4>
                                    </div>
                                </div>
                                <hr class="border-secondary">
                                <div class="alert alert-dark border-secondary d-flex align-items-center">
                                    <i class="fas fa-info-circle fa-2x me-3 text-warning"></i>
                                    <div>
                                        <strong>Note:</strong> Income is calculated based on fee collections. Expenses include salary, bills, and maintenance costs within the selected period.
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="card bg-transparent border border-secondary h-100">
                            <div class="card-header bg-dark border-secondary">
                                <h5 class="text-white mb-0"><i class="fas fa-layer-group me-2"></i> Class Enrollment</h5>
                            </div>
                            <div class="card-body p-0">
                                <div class="table-responsive" style="max-height: 300px;">
                                    <table class="table table-glass table-hover mb-0">
                                        <thead class="sticky-top bg-dark">
                                            <tr>
                                                <th>Class Name</th>
                                                <th class="text-end">Student Count</th>
                                                <th class="text-end">Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach($class_data as $c): 
                                                $pct = ($total_students > 0) ? round(($c['student_count'] / $total_students) * 100) : 0;
                                            ?>
                                            <tr>
                                                <td><?php echo $c['class_name']; ?></td>
                                                <td class="text-end fw-bold"><?php echo $c['student_count']; ?></td>
                                                <td class="text-end" style="width: 30%;">
                                                    <div class="progress progress-thin mt-1">
                                                        <div class="progress-bar bg-info" style="width: <?php echo $pct; ?>%"></div>
                                                    </div>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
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