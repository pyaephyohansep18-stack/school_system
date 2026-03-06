<?php
session_start();
include 'core/db.php';

// 1. ACCESS CONTROL
$allowed_roles = ['admin', 'manager', 'finance', 'ga'];
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], $allowed_roles)) {
    header("Location: index.php");
    exit();
}

$page = 'report_maintenance';

// 2. FILTER INPUTS
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$end_date   = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');
$vehicle_id = isset($_GET['vehicle_id']) ? $_GET['vehicle_id'] : 'all';

// 3. BUILD QUERY
$sql = "SELECT m.*, v.license_plate, v.vehicle_model 
        FROM vehicle_maintenance m 
        LEFT JOIN school_buses v ON m.vehicle_id = v.id 
        WHERE m.service_date BETWEEN '$start_date' AND '$end_date'";

if ($vehicle_id != 'all') {
    $sql .= " AND m.vehicle_id = '$vehicle_id'";
}

$sql .= " ORDER BY m.service_date DESC";
$result = $conn->query($sql);

// 4. CSV EXPORT
if (isset($_GET['export']) && $_GET['export'] == 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=Maintenance_Report_' . date('Ymd') . '.csv');
    
    $output = fopen('php://output', 'w');
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF)); // BOM for Excel
    
    fputcsv($output, ['Date', 'Vehicle', 'Model', 'Service Type', 'Workshop', 'Cost (Ks)', 'Description']);
    
    while ($row = $result->fetch_assoc()) {
        fputcsv($output, [
            date('d-M-Y', strtotime($row['service_date'])),
            $row['license_plate'],
            $row['vehicle_model'],
            $row['service_type'],
            $row['workshop_name'],
            $row['cost'],
            $row['description']
        ]);
    }
    fclose($output);
    exit();
}

// Fetch Vehicles for Filter
$vehicles = $conn->query("SELECT id, license_plate, vehicle_model FROM school_buses ORDER BY license_plate ASC");

// Calculate Totals
$total_cost = 0;
$total_records = 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Maintenance Report</title>
    <link href="assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/vendor/fontawesome/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    
    <style>
        .table-glass { background: rgba(255,255,255,0.05); backdrop-filter: blur(10px); color: #fff; }
        .table-glass th { background: rgba(255,255,255,0.1); color: #00d2d3; border-bottom: 2px solid rgba(255,255,255,0.1); }
        .table-glass td { border-bottom: 1px solid rgba(255,255,255,0.05); vertical-align: middle; }
        
        .stat-card-mini {
            background: rgba(30, 41, 59, 0.7); border: 1px solid rgba(255,255,255,0.1);
            border-radius: 12px; padding: 15px; color: white;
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
                    <h4>Maintenance & Repair Report</h4>
                    <p>Period: <?php echo date('d-M-Y', strtotime($start_date)); ?> to <?php echo date('d-M-Y', strtotime($end_date)); ?></p>
                </div>

                <div class="d-flex justify-content-between align-items-center mb-4 no-print">
                    <div>
                        <h3 class="fw-bold text-white mb-0"><i class="fas fa-tools me-2 text-danger"></i> Maintenance Report</h3>
                        <p class="text-white-50 small mb-0">Vehicle Repair History & Costs</p>
                    </div>
                    <div>
                        <button onclick="window.print()" class="btn btn-outline-light me-2">
                            <i class="fas fa-print me-2"></i> Print
                        </button>
                        <a href="?export=csv&start_date=<?php echo $start_date; ?>&end_date=<?php echo $end_date; ?>&vehicle_id=<?php echo $vehicle_id; ?>" class="btn btn-success fw-bold">
                            <i class="fas fa-file-csv me-2"></i> Export CSV
                        </a>
                    </div>
                </div>

                <?php 
                    $table_rows = [];
                    while($row = $result->fetch_assoc()) {
                        $table_rows[] = $row;
                        $total_cost += $row['cost'];
                        $total_records++;
                    }
                ?>

                <div class="row g-3 mb-4 no-print">
                    <div class="col-md-6">
                        <div class="stat-card-mini border-danger">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <small class="text-white-50 text-uppercase">Total Maintenance Cost</small>
                                    <h3 class="mb-0 fw-bold text-danger"><?php echo number_format($total_cost); ?> Ks</h3>
                                </div>
                                <div class="bg-danger bg-opacity-25 p-3 rounded-circle text-danger"><i class="fas fa-wrench"></i></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="stat-card-mini border-info">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <small class="text-white-50 text-uppercase">Total Services</small>
                                    <h3 class="mb-0 fw-bold text-info"><?php echo $total_records; ?> Records</h3>
                                </div>
                                <div class="bg-info bg-opacity-25 p-3 rounded-circle text-info"><i class="fas fa-list"></i></div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card bg-dark border-secondary mb-4 no-print">
                    <div class="card-body p-3">
                        <form method="GET" class="row g-3 align-items-end">
                            <div class="col-md-3">
                                <label class="text-white-50 small mb-1">Start Date</label>
                                <input type="date" name="start_date" class="form-control bg-secondary text-white border-0" value="<?php echo $start_date; ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="text-white-50 small mb-1">End Date</label>
                                <input type="date" name="end_date" class="form-control bg-secondary text-white border-0" value="<?php echo $end_date; ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="text-white-50 small mb-1">Vehicle</label>
                                <select name="vehicle_id" class="form-select bg-secondary text-white border-0">
                                    <option value="all">All Vehicles</option>
                                    <?php while($v = $vehicles->fetch_assoc()): ?>
                                        <option value="<?php echo $v['id']; ?>" <?php echo ($vehicle_id == $v['id']) ? 'selected' : ''; ?>>
                                            <?php echo $v['license_plate']; ?> (<?php echo $v['vehicle_model']; ?>)
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <button type="submit" class="btn btn-info w-100 fw-bold"><i class="fas fa-filter me-2"></i> Filter Data</button>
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
                                    <th>Vehicle</th>
                                    <th>Service Type</th>
                                    <th>Workshop</th>
                                    <th>Description</th>
                                    <th class="text-end">Cost (Ks)</th>
                                    <th class="no-print">Receipt</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(count($table_rows) > 0): ?>
                                    <?php foreach($table_rows as $row): ?>
                                    <tr>
                                        <td><?php echo date('d M Y', strtotime($row['service_date'])); ?></td>
                                        <td>
                                            <div class="fw-bold"><?php echo $row['license_plate']; ?></div>
                                            <small class="text-white-50"><?php echo $row['vehicle_model']; ?></small>
                                        </td>
                                        <td><span class="badge bg-secondary"><?php echo $row['service_type']; ?></span></td>
                                        <td><?php echo $row['workshop_name']; ?></td>
                                        <td><small class="text-white-50"><?php echo $row['description']; ?></small></td>
                                        <td class="text-end fw-bold text-danger"><?php echo number_format($row['cost']); ?></td>
                                        <td class="no-print">
                                            <?php if(!empty($row['receipt_photo'])): ?>
                                                <a href="<?php echo $row['receipt_photo']; ?>" target="_blank" class="btn btn-sm btn-outline-info rounded-pill"><i class="fas fa-eye"></i></a>
                                            <?php else: ?>
                                                <span class="text-white-50">-</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td colspan="7" class="text-center py-5 text-white-50">No maintenance records found for this period.</td></tr>
                                <?php endif; ?>
                            </tbody>
                            <tfoot class="border-top border-white">
                                <tr class="fw-bold" style="background: rgba(255,255,255,0.1);">
                                    <td colspan="5" class="text-end text-uppercase">Total Cost:</td>
                                    <td class="text-end text-warning" style="font-size: 1.1rem;"><?php echo number_format($total_cost); ?></td>
                                    <td class="no-print"></td>
                                </tr>
                            </tfoot>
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