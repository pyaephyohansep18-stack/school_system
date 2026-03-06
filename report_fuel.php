<?php
session_start();
include 'core/db.php';

$page = 'report_fuel.php';

// 1. ACCESS CONTROL (GA, Finance, Admin)
// GA (General Admin), Finance, Admin စသည်တို့ ကြည့်ခွင့်ရှိသည်။
$allowed_roles = ['admin', 'manager', 'finance', 'ga'];
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], $allowed_roles)) {
    header("Location: index.php");
    exit();
}

$page = 'report_fuel';

// 2. FILTER LOGIC
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01'); // Default: 1st of month
$end_date   = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');     // Default: Today
$vehicle_id = isset($_GET['vehicle_id']) ? $_GET['vehicle_id'] : 'all';

// Build Query
$sql = "SELECT f.*, v.license_plate, v.vehicle_model, u.full_name as filled_by_name 
        FROM vehicle_fuel_logs f 
        LEFT JOIN school_buses v ON f.vehicle_id = v.id 
        LEFT JOIN users u ON f.filled_by = u.id 
        WHERE f.fill_date BETWEEN '$start_date 00:00:00' AND '$end_date 23:59:59'";

if ($vehicle_id != 'all') {
    $sql .= " AND f.vehicle_id = '$vehicle_id'";
}

$sql .= " ORDER BY f.fill_date DESC";
$result = $conn->query($sql);

// 3. CSV EXPORT LOGIC (Must be before any HTML output)
if (isset($_GET['export']) && $_GET['export'] == 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=Fuel_Report_' . date('Ymd') . '.csv');
    
    $output = fopen('php://output', 'w');
    // Add BOM for Excel UTF-8 compatibility
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    
    // CSV Headers
    fputcsv($output, ['Date', 'Vehicle', 'Model', 'Fuel Type', 'Liters', 'Price/L (Ks)', 'Total Cost (Ks)', 'Odometer', 'Station', 'Filled By']);
    
    // CSV Data
    while ($row = $result->fetch_assoc()) {
        fputcsv($output, [
            date('d-M-Y', strtotime($row['fill_date'])),
            $row['license_plate'],
            $row['vehicle_model'],
            $row['fuel_type'],
            $row['liters'],
            $row['price_per_liter'],
            $row['cost'],
            $row['odometer_reading'],
            $row['station_name'],
            $row['filled_by_name']
        ]);
    }
    fclose($output);
    exit();
}

// Fetch Vehicles for Filter Dropdown
$vehicles = $conn->query("SELECT id, license_plate, vehicle_model FROM school_buses ORDER BY license_plate ASC");

// Calculate Totals for Display
$total_liters = 0;
$total_cost = 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Fuel Consumption Report</title>
    <link href="assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/vendor/fontawesome/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    
    <style>
        /* Table Styles */
        .table-glass {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(10px);
            color: #fff;
        }
        .table-glass th { background: rgba(255,255,255,0.1); color: #00d2d3; border-bottom: 2px solid rgba(255,255,255,0.1); }
        .table-glass td { border-bottom: 1px solid rgba(255,255,255,0.05); vertical-align: middle; }
        
        /* Print Styles */
        @media print {
            body { background: #fff !important; color: #000 !important; }
            #sidebar, #sci-fi-loader, .no-print { display: none !important; }
            .wrapper { width: 100% !important; margin: 0 !important; padding: 0 !important; }
            #content { width: 100% !important; margin: 0 !important; }
            .table-glass { color: #000 !important; background: none !important; }
            .table-glass th { color: #000 !important; border-bottom: 2px solid #000 !important; }
            .table-glass td { border-bottom: 1px solid #ddd !important; }
            .badge { border: 1px solid #000 !important; color: #000 !important; }
            .print-header { display: block !important; margin-bottom: 20px; text-align: center; }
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
                    <h4>Fuel Consumption Report</h4>
                    <p>From: <?php echo date('d-M-Y', strtotime($start_date)); ?> To: <?php echo date('d-M-Y', strtotime($end_date)); ?></p>
                </div>

                <div class="d-flex justify-content-between align-items-center mb-4 no-print">
                    <div>
                        <h3 class="fw-bold text-white mb-0"><i class="fas fa-gas-pump me-2 text-warning"></i> Fuel Report</h3>
                        <p class="text-white-50 small mb-0">Monitor fuel usage and expenses</p>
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
                        <table class="table table-glass table-hover">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Vehicle Info</th>
                                    <th>Fuel Type</th>
                                    <th class="text-center">Liters</th>
                                    <th class="text-end">Price/L</th>
                                    <th class="text-end">Total Cost</th>
                                    <th>Station</th>
                                    <th>Filled By</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                if ($result->num_rows > 0):
                                    while($row = $result->fetch_assoc()): 
                                        $total_liters += $row['liters'];
                                        $total_cost += $row['cost'];
                                ?>
                                <tr>
                                    <td><?php echo date('d M Y', strtotime($row['fill_date'])); ?></td>
                                    <td>
                                        <div class="fw-bold"><?php echo $row['license_plate']; ?></div>
                                        <small class="text-white-50"><?php echo $row['vehicle_model']; ?></small>
                                    </td>
                                    <td><span class="badge bg-secondary"><?php echo $row['fuel_type']; ?></span></td>
                                    <td class="text-center"><?php echo $row['liters']; ?></td>
                                    <td class="text-end"><?php echo number_format($row['price_per_liter']); ?></td>
                                    <td class="text-end fw-bold text-warning"><?php echo number_format($row['cost']); ?></td>
                                    <td><?php echo $row['station_name']; ?></td>
                                    <td class="small"><?php echo $row['filled_by_name']; ?></td>
                                </tr>
                                <?php 
                                    endwhile; 
                                else:
                                ?>
                                    <tr><td colspan="8" class="text-center py-4 text-white-50">No records found for this period.</td></tr>
                                <?php endif; ?>
                            </tbody>
                            <tfoot class="border-top border-white">
                                <tr class="fw-bold" style="background: rgba(255,255,255,0.1);">
                                    <td colspan="3" class="text-end text-uppercase">Total Summary:</td>
                                    <td class="text-center text-info"><?php echo number_format($total_liters, 2); ?> L</td>
                                    <td></td>
                                    <td class="text-end text-warning" style="font-size: 1.1rem;"><?php echo number_format($total_cost); ?> Ks</td>
                                    <td colspan="2"></td>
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