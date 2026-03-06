<?php
session_start();
include 'core/db.php';

// 1. ACCESS CONTROL
$allowed_roles = ['admin', 'manager', 'finance', 'ga'];
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], $allowed_roles)) {
    header("Location: index.php");
    exit();
}

$page = 'report_outstanding';

// 2. FILTER INPUTS
$class_id = isset($_GET['class_id']) ? $_GET['class_id'] : 'all';

// 3. QUERY LOGIC
$sql = "SELECT i.*, 
               s.full_name, s.admission_no, s.parent_name, s.parent_phone, s.photo,
               c.class_name,
               (SELECT IFNULL(SUM(amount_paid), 0) FROM payments WHERE invoice_id = i.id) as total_paid
        FROM invoices i
        JOIN students s ON i.student_id = s.id
        LEFT JOIN classes c ON s.class_id = c.id
        WHERE i.status != 'paid'";

if ($class_id != 'all') {
    $sql .= " AND s.class_id = '$class_id'";
}

$sql .= " ORDER BY c.class_name ASC, s.full_name ASC";
$result = $conn->query($sql);

// Prepare Data for Display & Calculation
$report_data = [];
$total_outstanding = 0;
$total_students = 0;

if ($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $balance = $row['amount'] - $row['total_paid'];
        if ($balance > 0) {
            $row['balance'] = $balance;
            $report_data[] = $row;
            $total_outstanding += $balance;
        }
    }
}
$total_students = count($report_data);

// 4. CSV EXPORT
if (isset($_GET['export']) && $_GET['export'] == 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=Outstanding_Report_' . date('Ymd') . '.csv');
    
    $output = fopen('php://output', 'w');
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF)); // BOM
    
    fputcsv($output, ['Admission No', 'Student Name', 'Class', 'Invoice Title', 'Due Date', 'Total Amount', 'Paid', 'Balance (Due)', 'Parent Phone']);
    
    foreach ($report_data as $row) {
        // ✅ FIXED: Changed $row['title'] to $row['description']
        fputcsv($output, [
            $row['admission_no'],
            $row['full_name'],
            $row['class_name'],
            $row['description'], 
            $row['due_date'],
            $row['amount'],
            $row['total_paid'],
            $row['balance'],
            $row['parent_phone']
        ]);
    }
    fclose($output);
    exit();
}

// Fetch Classes for Filter
$classes = $conn->query("SELECT * FROM classes ORDER BY class_name ASC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Outstanding Fees Report</title>
    <link href="assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/vendor/fontawesome/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    
    <style>
        .table-glass { background: rgba(255,255,255,0.05); backdrop-filter: blur(10px); color: #fff; }
        .table-glass th { background: rgba(255,255,255,0.1); color: #00d2d3; border-bottom: 2px solid rgba(255,255,255,0.1); }
        .table-glass td { border-bottom: 1px solid rgba(255,255,255,0.05); vertical-align: middle; }
        
        .stat-card-mini {
            background: rgba(30, 41, 59, 0.7); border: 1px solid rgba(255,255,255,0.1);
            border-radius: 12px; padding: 20px; color: white; position: relative; overflow: hidden;
        }

        @media print {
            body { background: #fff !important; color: #000 !important; }
            #sidebar, #sci-fi-loader, .no-print { display: none !important; }
            .wrapper { width: 100% !important; margin: 0 !important; padding: 0 !important; }
            #content { width: 100% !important; margin: 0 !important; }
            .table-glass { color: #000 !important; background: none !important; }
            .table-glass th { color: #000 !important; border-bottom: 2px solid #000 !important; }
            .table-glass td { border-bottom: 1px solid #ddd !important; }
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
                    <h4>Outstanding Fees Report</h4>
                    <p>Generated on: <?php echo date('d M Y'); ?></p>
                </div>

                <div class="d-flex justify-content-between align-items-center mb-4 no-print">
                    <div>
                        <h3 class="fw-bold text-white mb-0"><i class="fas fa-file-invoice me-2 text-danger"></i> Outstanding Dues</h3>
                        <p class="text-white-50 small mb-0">Unpaid Student Invoices</p>
                    </div>
                    <div>
                        <button onclick="window.print()" class="btn btn-outline-light me-2">
                            <i class="fas fa-print me-2"></i> Print List
                        </button>
                        <a href="?export=csv&class_id=<?php echo $class_id; ?>" class="btn btn-success fw-bold">
                            <i class="fas fa-file-csv me-2"></i> Export CSV
                        </a>
                    </div>
                </div>

                <div class="row g-3 mb-4 no-print">
                    <div class="col-md-6">
                        <div class="stat-card-mini border-danger">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <small class="text-white-50 text-uppercase">Total Outstanding Amount</small>
                                    <h2 class="mb-0 fw-bold text-danger"><?php echo number_format($total_outstanding); ?> Ks</h2>
                                </div>
                                <div class="bg-danger bg-opacity-25 p-3 rounded-circle text-danger">
                                    <i class="fas fa-hand-holding-usd fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="stat-card-mini border-warning">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <small class="text-white-50 text-uppercase">Students with Dues</small>
                                    <h2 class="mb-0 fw-bold text-warning"><?php echo $total_students; ?></h2>
                                </div>
                                <div class="bg-warning bg-opacity-25 p-3 rounded-circle text-warning">
                                    <i class="fas fa-users fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card bg-dark border-secondary mb-4 no-print">
                    <div class="card-body p-3">
                        <form method="GET" class="row g-3 align-items-end">
                            <div class="col-md-4">
                                <label class="text-white-50 small mb-1">Filter by Class</label>
                                <select name="class_id" class="form-select bg-secondary text-white border-0">
                                    <option value="all">All Classes</option>
                                    <?php 
                                    if ($classes && $classes->num_rows > 0) {
                                        while($c = $classes->fetch_assoc()) {
                                            $selected = ($class_id == $c['id']) ? 'selected' : '';
                                            echo '<option value="'.$c['id'].'" '.$selected.'>'.$c['class_name'].'</option>';
                                        }
                                    }
                                    ?>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <button type="submit" class="btn btn-info w-100 fw-bold"><i class="fas fa-filter me-2"></i> Filter</button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="card bg-transparent border-0">
                    <div class="table-responsive">
                        <table class="table table-glass table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Student Info</th>
                                    <th>Class</th>
                                    <th>Invoice Details</th>
                                    <th class="text-end">Total Amount</th>
                                    <th class="text-end">Paid</th>
                                    <th class="text-end">Balance (Due)</th>
                                    <th class="text-center no-print">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(count($report_data) > 0): ?>
                                    <?php foreach($report_data as $row): 
                                        // Due Date Check
                                        $is_overdue = (strtotime($row['due_date']) < time());
                                        $date_color = $is_overdue ? 'text-danger fw-bold' : 'text-white-50';
                                    ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <img src="<?php echo !empty($row['photo']) ? $row['photo'] : 'assets/img/default_student.png'; ?>" class="rounded-circle me-2" width="35" height="35" style="object-fit:cover;">
                                                <div>
                                                    <div class="fw-bold"><?php echo $row['full_name']; ?></div>
                                                    <small class="text-white-50"><?php echo $row['admission_no']; ?></small>
                                                </div>
                                            </div>
                                        </td>
                                        <td><span class="badge bg-dark border border-secondary"><?php echo $row['class_name']; ?></span></td>
                                        <td>
                                            <div class="fw-bold text-info"><?php echo $row['description']; ?></div>
                                            <small class="<?php echo $date_color; ?>">Due: <?php echo date('d M Y', strtotime($row['due_date'])); ?></small>
                                            <?php if($is_overdue): ?><span class="badge bg-danger ms-1" style="font-size:0.6rem">OVERDUE</span><?php endif; ?>
                                        </td>
                                        <td class="text-end"><?php echo number_format($row['amount']); ?></td>
                                        <td class="text-end text-success"><?php echo number_format($row['total_paid']); ?></td>
                                        <td class="text-end text-danger fw-bold" style="font-size: 1.1rem;"><?php echo number_format($row['balance']); ?></td>
                                        
                                        <td class="text-center no-print">
                                            <?php if(!empty($row['parent_phone'])): ?>
                                                <a href="https://wa.me/<?php echo $row['parent_phone']; ?>?text=Dear Parent, please note that an amount of <?php echo number_format($row['balance']); ?> Ks is outstanding for <?php echo $row['full_name']; ?> (<?php echo $row['description']; ?>). Please clear it at your earliest convenience." 
                                                   target="_blank" 
                                                   class="btn btn-sm btn-outline-success" 
                                                   title="Send WhatsApp Reminder">
                                                    <i class="fab fa-whatsapp"></i> Remind
                                                </a>
                                            <?php else: ?>
                                                <span class="text-white-50 small">-</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td colspan="7" class="text-center py-5 text-white-50">No outstanding dues found! Great job! 🎉</td></tr>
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