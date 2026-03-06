<?php
session_start();
include 'core/db.php';

// Check Login
if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit(); }
$page = 'transport';

// --- DATA FETCHING ---

// 1. Fetch Vehicles (With Driver Info)
$vehicles = $conn->query("SELECT v.*, u.full_name as driver_name, u.phone as driver_phone FROM school_buses v LEFT JOIN users u ON v.driver_id = u.id ORDER BY v.id DESC");

// 2. Fetch Drivers for Dropdown (Reset pointer for reuse)
$drivers = $conn->query("SELECT * FROM users WHERE role='driver' OR designation LIKE '%driver%'");

// 3. Fetch Fuel Logs
$fuel_logs = $conn->query("
    SELECT f.*, v.vehicle_model, v.license_plate, v.vehicle_type 
    FROM vehicle_fuel_logs f 
    JOIN school_buses v ON f.vehicle_id = v.id 
    ORDER BY f.fill_date DESC LIMIT 20
");

// 4. Fetch Maintenance Logs
$maint_logs = $conn->query("
    SELECT m.*, v.license_plate, v.vehicle_model 
    FROM vehicle_maintenance m 
    JOIN school_buses v ON m.vehicle_id = v.id 
    ORDER BY m.service_date DESC LIMIT 20
");

// --- STATS CALCULATION ---
$total_cars = $vehicles->num_rows;
$rental_cars = $conn->query("SELECT count(*) as c FROM school_buses WHERE ownership='Rental'")->fetch_assoc()['c'];
$owned_cars = $total_cars - $rental_cars;

// Costs (Current Month)
$month_fuel = $conn->query("SELECT SUM(cost) as total FROM vehicle_fuel_logs WHERE MONTH(fill_date) = MONTH(CURRENT_DATE())")->fetch_assoc()['total'];
$month_maint = $conn->query("SELECT SUM(cost) as total FROM vehicle_maintenance WHERE MONTH(service_date) = MONTH(CURRENT_DATE())")->fetch_assoc()['total'];
$total_cost = $month_fuel + $month_maint;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Transport & Fleet Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <style>
        /* Interactive Stat Boxes */
        .stat-box { 
            cursor: pointer; 
            transition: all 0.3s ease; 
            text-decoration: none; 
            color: inherit; 
            display: block;
            background: rgba(30, 41, 59, 0.7); 
            border-radius: 16px; 
            padding: 20px;
            border: 1px solid rgba(255,255,255,0.1);
            backdrop-filter: blur(10px);
            position: relative;
            overflow: hidden;
        }
        .stat-box::before {
            content: ''; position: absolute; top: 0; left: 0; width: 4px; height: 100%;
            background: var(--accent-color, #00d2d3);
        }
        .stat-box:hover { transform: translateY(-5px); box-shadow: 0 10px 20px rgba(0,0,0,0.2); }
        
        /* Car Card */
        .car-card {
            background: rgba(21, 46, 53, 0.6);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 16px;
            overflow: hidden;
            transition: transform 0.3s;
            margin-bottom: 20px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .car-card:hover { transform: translateY(-5px); border-color: #00d2d3; box-shadow: 0 10px 25px rgba(0, 210, 211, 0.15); }
        
        .car-img-wrapper { position: relative; height: 180px; overflow: hidden; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .car-img-top { width: 100%; height: 100%; object-fit: cover; transition: transform 0.5s; }
        .car-card:hover .car-img-top { transform: scale(1.05); }
        
        .status-badge { position: absolute; top: 10px; right: 10px; padding: 5px 12px; border-radius: 50px; font-size: 0.75rem; font-weight: bold; background: rgba(0,0,0,0.7); color: white; backdrop-filter: blur(5px); }
        
        /* Route Badge */
        .route-badge {
            display: inline-block; padding: 4px 10px; border-radius: 6px;
            background: rgba(0, 210, 211, 0.15); color: #00d2d3; 
            font-size: 0.8rem; font-weight: 600; border: 1px solid rgba(0, 210, 211, 0.3);
        }

        /* Table Styles */
        .table-glass { color: #fff; vertical-align: middle; }
        .table-glass th { background: rgba(255,255,255,0.05); border-bottom: 1px solid rgba(255,255,255,0.1); color: #94a3b8; font-weight: 600; }
        .table-glass td { border-bottom: 1px solid rgba(255,255,255,0.05); }
        
        .nav-pills .nav-link { color: #94a3b8; border-radius: 10px; padding: 10px 20px; transition: 0.3s; }
        .nav-pills .nav-link.active { background: linear-gradient(45deg, #00d2d3, #009798); color: #000; font-weight: bold; box-shadow: 0 0 15px rgba(0, 210, 211, 0.4); }
    </style>
</head>
<body>

    <div class="wrapper">
        <?php include 'includes/sidebar.php'; ?>

        <div id="content">
            <?php include 'includes/header.php'; ?>
            
            <div class="container-fluid">
                
                <div class="d-flex justify-content-between align-items-end mb-4">
                    <div>
                        <h6 class="text-uppercase text-white-50 mb-1" style="letter-spacing: 2px;">Logistics</h6>
                        <h3 class="fw-bold text-white mb-0">Fleet Management</h3>
                    </div>
                    <div class="text-end">
                        <small class="text-white-50">Current Month Cost</small>
                        <h4 class="text-danger fw-bold mb-0"><?php echo number_format($total_cost); ?> Ks</h4>
                    </div>
                </div>

                <div class="row g-4 mb-5">
                    <div class="col-md-3">
                        <a href="vehicle_list.php?filter=all" class="stat-box" style="--accent-color: #3b82f6;">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div class="bg-primary bg-opacity-25 p-3 rounded-circle text-primary"><i class="fas fa-bus fa-lg"></i></div>
                                <span class="badge bg-primary bg-opacity-10 text-primary">All Active</span>
                            </div>
                            <h3 class="text-white fw-bold mb-0"><?php echo $total_cars; ?></h3>
                            <small class="text-white-50">Total Vehicles</small>
                        </a>
                    </div>
                    <div class="col-md-3">
                        <a href="vehicle_list.php?filter=owned" class="stat-box" style="--accent-color: #10b981;">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div class="bg-success bg-opacity-25 p-3 rounded-circle text-success"><i class="fas fa-check-circle fa-lg"></i></div>
                                <span class="badge bg-success bg-opacity-10 text-success">Asset</span>
                            </div>
                            <h3 class="text-white fw-bold mb-0"><?php echo $owned_cars; ?></h3>
                            <small class="text-white-50">School Owned</small>
                        </a>
                    </div>
                    <div class="col-md-3">
                        <a href="vehicle_list.php?filter=rental" class="stat-box" style="--accent-color: #f59e0b;">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div class="bg-warning bg-opacity-25 p-3 rounded-circle text-warning"><i class="fas fa-file-contract fa-lg"></i></div>
                                <span class="badge bg-warning bg-opacity-10 text-warning">External</span>
                            </div>
                            <h3 class="text-white fw-bold mb-0"><?php echo $rental_cars; ?></h3>
                            <small class="text-white-50">Rented Vehicles</small>
                        </a>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-box" style="--accent-color: #ef4444; cursor: default;">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div class="bg-danger bg-opacity-25 p-3 rounded-circle text-danger"><i class="fas fa-tools fa-lg"></i></div>
                                <span class="badge bg-danger bg-opacity-10 text-danger">Alert</span>
                            </div>
                            <h3 class="text-white fw-bold mb-0">2</h3>
                            <small class="text-white-50">Due for Service</small>
                        </div>
                    </div>
                </div>

                <ul class="nav nav-pills mb-4" id="pills-tab" role="tablist">
                    <li class="nav-item">
                        <button class="nav-link active" id="tab-fleet" data-bs-toggle="pill" data-bs-target="#pills-fleet">
                            <i class="fas fa-truck-pickup me-2"></i> Vehicle Fleet
                        </button>
                    </li>
                    <li class="nav-item ms-2">
                        <button class="nav-link" id="tab-fuel" data-bs-toggle="pill" data-bs-target="#pills-fuel">
                            <i class="fas fa-oil-can me-2"></i> Fuel Logs
                        </button>
                    </li>
                    <li class="nav-item ms-2">
                        <button class="nav-link" id="tab-maint" data-bs-toggle="pill" data-bs-target="#pills-maint">
                            <i class="fas fa-tools me-2"></i> Maintenance
                        </button>
                    </li>
                </ul>

                <div class="tab-content">
                    
                    <div class="tab-pane fade show active" id="pills-fleet">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <h5 class="text-white mb-0 border-start border-4 border-info ps-3">Active Vehicles</h5>
                            <button class="btn btn-info fw-bold text-dark shadow-lg px-4 rounded-pill" data-bs-toggle="modal" data-bs-target="#addVehicleModal">
                                <i class="fas fa-plus-circle me-2"></i> Register New Vehicle
                            </button>
                        </div>

                        <div class="row">
                            <?php 
                            $vehicles->data_seek(0); 
                            while($row = $vehicles->fetch_assoc()): 
                                $status_color = ($row['ownership']=='Owned') ? '#10b981' : '#f59e0b';
                            ?>
                            <div class="col-md-6 col-lg-3">
                                <div class="car-card">
                                    <div class="car-img-wrapper">
                                        <img src="<?php echo !empty($row['vehicle_photo']) ? $row['vehicle_photo'] : 'assets/img/default_bus.png'; ?>" class="car-img-top">
                                        <span class="status-badge" style="background: <?php echo $status_color; ?>"><?php echo $row['ownership']; ?></span>
                                    </div>
                                    <div class="p-3">
                                        <h5 class="text-white fw-bold mb-1"><?php echo $row['license_plate']; ?></h5>
                                        <p class="text-white-50 small mb-2"><?php echo $row['vehicle_model']; ?></p>
                                        
                                        <div class="mb-3">
                                            <span class="route-badge">
                                                <i class="fas fa-route me-1"></i> 
                                                <?php echo !empty($row['route_name']) ? $row['route_name'] : 'No Route Assigned'; ?>
                                            </span>
                                        </div>

                                        <div class="d-flex justify-content-between align-items-center pt-3 border-top border-secondary">
                                            <div class="d-flex align-items-center">
                                                <div class="bg-secondary rounded-circle d-flex align-items-center justify-content-center text-white small me-2" style="width:30px;height:30px;">
                                                    <i class="fas fa-user"></i>
                                                </div>
                                                <small class="text-white-50"><?php echo $row['driver_name'] ?? 'No Driver'; ?></small>
                                            </div>
                                            <button class="btn btn-sm text-info p-0" 
                                                onclick="editVehicle(
                                                    '<?php echo $row['id']; ?>',
                                                    '<?php echo $row['license_plate']; ?>',
                                                    '<?php echo $row['vehicle_model']; ?>',
                                                    '<?php echo $row['vehicle_type']; ?>',
                                                    '<?php echo $row['ownership']; ?>',
                                                    '<?php echo $row['rental_name']; ?>',
                                                    '<?php echo $row['driver_id']; ?>',
                                                    '<?php echo $row['seat_capacity']; ?>',
                                                    '<?php echo $row['route_name']; ?>'
                                                )" 
                                                data-bs-toggle="modal" data-bs-target="#editVehicleModal">
                                                <i class="fas fa-cog me-1"></i> Manage
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php endwhile; ?>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="pills-fuel">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <h5 class="text-white mb-0 border-start border-4 border-warning ps-3">Fuel Consumption</h5>
                            <button class="btn btn-warning fw-bold text-dark shadow-lg px-4 rounded-pill" data-bs-toggle="modal" data-bs-target="#addFuelModal">
                                <i class="fas fa-gas-pump me-2"></i> Add Fuel Record
                            </button>
                        </div>

                        <div class="card-custom p-0 bg-transparent border-0">
                            <div class="table-responsive">
                                <table class="table table-glass table-hover mb-0">
                                    <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>Vehicle</th>
                                            <th>Type</th>
                                            <th>Volume / Rate</th>
                                            <th>Total Cost</th>
                                            <th>Station</th>
                                            <th>Receipt</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while($log = $fuel_logs->fetch_assoc()): ?>
                                        <tr>
                                            <td><?php echo date('d M Y', strtotime($log['fill_date'])); ?></td>
                                            <td>
                                                <div class="fw-bold text-white"><?php echo $log['license_plate']; ?></div>
                                                <small class="text-muted"><?php echo $log['vehicle_model']; ?></small>
                                            </td>
                                            <td><span class="badge bg-dark border border-secondary text-info rounded-pill px-3"><?php echo $log['fuel_type']; ?></span></td>
                                            <td>
                                                <div><?php echo $log['liters']; ?> L</div>
                                                <small class="text-muted">@ <?php echo number_format($log['price_per_liter']); ?> Ks</small>
                                            </td>
                                            <td class="text-warning fw-bold"><?php echo number_format($log['cost']); ?> Ks</td>
                                            <td><?php echo $log['station_name']; ?></td>
                                            <td>
                                                <?php if($log['receipt_photo']): ?>
                                                    <a href="<?php echo $log['receipt_photo']; ?>" target="_blank" class="btn btn-sm btn-outline-info rounded-pill"><i class="fas fa-eye me-1"></i> View</a>
                                                <?php else: ?>
                                                    <span class="text-white-50">-</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="pills-maint">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <h5 class="text-white mb-0 border-start border-4 border-danger ps-3">Maintenance & Repairs</h5>
                            <button class="btn btn-danger fw-bold shadow-lg px-4 rounded-pill" data-bs-toggle="modal" data-bs-target="#addMaintModal">
                                <i class="fas fa-tools me-2"></i> Add Service Record
                            </button>
                        </div>

                        <div class="card-custom p-0 bg-transparent border-0">
                            <div class="table-responsive">
                                <table class="table table-glass table-hover mb-0">
                                    <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>Vehicle</th>
                                            <th>Service Type</th>
                                            <th>Workshop</th>
                                            <th>Cost</th>
                                            <th>Receipt</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if($maint_logs->num_rows > 0): ?>
                                            <?php while($mlog = $maint_logs->fetch_assoc()): ?>
                                            <tr>
                                                <td><?php echo date('d M Y', strtotime($mlog['service_date'])); ?></td>
                                                <td>
                                                    <div class="fw-bold text-white"><?php echo $mlog['license_plate']; ?></div>
                                                    <small class="text-muted"><?php echo $mlog['vehicle_model']; ?></small>
                                                </td>
                                                <td><span class="badge bg-secondary rounded-pill px-3"><?php echo $mlog['service_type']; ?></span></td>
                                                <td><?php echo $mlog['workshop_name']; ?></td>
                                                <td class="text-danger fw-bold"><?php echo number_format($mlog['cost']); ?> Ks</td>
                                                <td>
                                                    <?php if($mlog['receipt_photo']): ?>
                                                        <a href="<?php echo $mlog['receipt_photo']; ?>" target="_blank" class="btn btn-sm btn-outline-info rounded-pill"><i class="fas fa-eye me-1"></i> View</a>
                                                    <?php else: ?>
                                                        <span class="text-white-50">-</span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                            <?php endwhile; ?>
                                        <?php else: ?>
                                            <tr><td colspan="6" class="text-center text-white-50 py-5">No maintenance records found.</td></tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="addVehicleModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content" style="background: #152e35; color: #fff; border: 1px solid rgba(255,255,255,0.1);">
                <div class="modal-header border-bottom-0">
                    <h5 class="modal-title fw-bold">Register New Vehicle</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form action="action/transport_action.php" method="POST" enctype="multipart/form-data">
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="small text-white-50">Vehicle Type</label>
                                <select name="vehicle_type" class="form-select bg-dark text-white border-secondary">
                                    <option value="School Ferry">School Ferry</option>
                                    <option value="Office Car">Office Car</option>
                                    <option value="Truck">Logistics / Truck</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="small text-white-50">Ownership</label>
                                <select name="ownership" id="ownership_select" class="form-select bg-dark text-white border-secondary" onchange="toggleRentalField()">
                                    <option value="Owned">School Owned</option>
                                    <option value="Rental">Rental / Hired</option>
                                </select>
                            </div>
                            
                            <div class="col-12" id="rental_field" style="display: none;">
                                <div class="p-3 bg-warning bg-opacity-10 rounded border border-warning">
                                    <label class="small text-warning mb-1">Rental Company / Owner Name</label>
                                    <input type="text" name="rental_name" class="form-control bg-dark text-warning border-warning">
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label class="small text-white-50">License Plate</label>
                                <input type="text" name="license_plate" class="form-control bg-dark text-white border-secondary" required placeholder="YGN-1A-1234">
                            </div>
                            
                            <div class="col-md-6">
                                <label class="small text-info fw-bold">Route Name / Line</label>
                                <input type="text" name="route_name" class="form-control bg-dark text-white border-info" placeholder="e.g. Route A (North Dagon)">
                            </div>

                            <div class="col-md-6">
                                <label class="small text-white-50">Model / Brand</label>
                                <input type="text" name="vehicle_model" class="form-control bg-dark text-white border-secondary" placeholder="Toyota Hiace">
                            </div>
                            <div class="col-md-6">
                                <label class="small text-white-50">Assign Driver</label>
                                <select name="driver_id" class="form-select bg-dark text-white border-secondary">
                                    <option value="0">-- Select Driver --</option>
                                    <?php 
                                        $drivers->data_seek(0);
                                        while($d = $drivers->fetch_assoc()){ 
                                            echo "<option value='".$d['id']."'>".$d['full_name']." (".$d['phone'].")</option>"; 
                                        } 
                                    ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="small text-white-50">Seat Capacity</label>
                                <input type="number" name="seat_capacity" class="form-control bg-dark text-white border-secondary" value="12">
                            </div>
                            <div class="col-md-6">
                                <label class="small text-white-50">Vehicle Photo</label>
                                <input type="file" name="vehicle_photo" class="form-control bg-dark text-white border-secondary">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-top-0">
                        <button type="submit" name="add_vehicle" class="btn btn-info fw-bold w-100 py-2">Save Vehicle Data</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="editVehicleModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content" style="background: #152e35; color: #fff; border: 1px solid rgba(255,255,255,0.1);">
                <div class="modal-header border-bottom-0">
                    <h5 class="modal-title fw-bold">Edit Vehicle Details</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form action="action/transport_action.php" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="vehicle_id" id="edit_vehicle_id">
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="small text-white-50">License Plate</label>
                                <input type="text" name="license_plate" id="edit_plate" class="form-control bg-dark text-white border-secondary" required>
                            </div>
                            <div class="col-md-6">
                                <label class="small text-white-50">Model / Brand</label>
                                <input type="text" name="vehicle_model" id="edit_model" class="form-control bg-dark text-white border-secondary">
                            </div>
                            
                            <div class="col-md-6">
                                <label class="small text-white-50">Vehicle Type</label>
                                <select name="vehicle_type" id="edit_type" class="form-select bg-dark text-white border-secondary">
                                    <option value="School Ferry">School Ferry</option>
                                    <option value="Office Car">Office Car</option>
                                    <option value="Truck">Logistics / Truck</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="small text-white-50">Ownership</label>
                                <select name="ownership" id="edit_ownership" class="form-select bg-dark text-white border-secondary" onchange="toggleRentalFieldEdit()">
                                    <option value="Owned">School Owned</option>
                                    <option value="Rental">Rental / Hired</option>
                                </select>
                            </div>
                            
                            <div class="col-12" id="edit_rental_field" style="display: none;">
                                <label class="small text-warning">Rental Company</label>
                                <input type="text" name="rental_name" id="edit_rental" class="form-control bg-dark text-warning border-warning">
                            </div>

                            <div class="col-md-6">
                                <label class="small text-white-50">Assign Driver</label>
                                <select name="driver_id" id="edit_driver" class="form-select bg-dark text-white border-secondary">
                                    <option value="0">-- Select Driver --</option>
                                    <?php 
                                        $drivers->data_seek(0);
                                        while($d = $drivers->fetch_assoc()){ 
                                            echo "<option value='".$d['id']."'>".$d['full_name']." (".$d['phone'].")</option>"; 
                                        } 
                                    ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="small text-white-50">Seat Capacity</label>
                                <input type="number" name="seat_capacity" id="edit_capacity" class="form-control bg-dark text-white border-secondary">
                            </div>
                            
                            <div class="col-12">
                                <label class="small text-info fw-bold">Route Name</label>
                                <input type="text" name="route_name" id="edit_route" class="form-control bg-dark text-white border-info">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-top-0 d-flex justify-content-between">
                        <a href="#" id="delete_link" class="btn btn-outline-danger" onclick="return confirm('Delete this vehicle permanently?')"><i class="fas fa-trash"></i> Delete</a>
                        <button type="submit" name="update_vehicle" class="btn btn-primary fw-bold px-4">Update Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="addFuelModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content" style="background: #152e35; color: #fff; border: 1px solid rgba(255,255,255,0.1);">
                <div class="modal-header border-bottom-0">
                    <h5 class="modal-title fw-bold">Add Fuel Record</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form action="action/transport_action.php" method="POST" enctype="multipart/form-data">
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="small text-white-50">Select Vehicle</label>
                                <select name="vehicle_id" class="form-select bg-dark text-white border-secondary" required>
                                    <?php 
                                        $vehicles->data_seek(0); 
                                        while($v = $vehicles->fetch_assoc()){ 
                                            echo "<option value='".$v['id']."'>".$v['license_plate']." - ".$v['vehicle_model']."</option>"; 
                                        } 
                                    ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="small text-white-50">Fuel Type</label>
                                <select name="fuel_type" class="form-select bg-dark text-white border-secondary">
                                    <option value="Octane 92">Octane 92</option>
                                    <option value="Octane 95">Octane 95</option>
                                    <option value="Diesel">Diesel</option>
                                    <option value="Premium Diesel">Premium Diesel</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="small text-white-50">Fill Date</label>
                                <input type="date" name="fill_date" class="form-control bg-dark text-white border-secondary" value="<?php echo date('Y-m-d'); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="small text-white-50">Liters</label>
                                <input type="number" step="0.01" name="liters" id="fuel_liters" class="form-control bg-dark text-white border-secondary" required oninput="calculateFuelCost()">
                            </div>
                            <div class="col-md-6">
                                <label class="small text-white-50">Price/L</label>
                                <input type="number" name="price_per_liter" id="fuel_price" class="form-control bg-dark text-white border-secondary" required oninput="calculateFuelCost()">
                            </div>
                            <div class="col-12">
                                <label class="small text-warning">Total Cost (Ks)</label>
                                <input type="number" name="cost" id="fuel_cost" class="form-control bg-dark text-warning border-warning fw-bold fs-5" required>
                            </div>
                            <div class="col-md-6">
                                <label class="small text-white-50">Station</label>
                                <input type="text" name="station_name" class="form-control bg-dark text-white border-secondary">
                            </div>
                            <div class="col-md-6">
                                <label class="small text-white-50">Odometer</label>
                                <input type="number" name="odometer" class="form-control bg-dark text-white border-secondary">
                            </div>
                            <div class="col-12">
                                <label class="small text-white-50">Receipt Photo</label>
                                <input type="file" name="receipt" class="form-control bg-dark text-white border-secondary">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-top-0">
                        <button type="submit" name="add_fuel" class="btn btn-warning fw-bold text-dark w-100">Save Fuel Record</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="addMaintModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content" style="background: #152e35; color: #fff; border: 1px solid rgba(255,255,255,0.1);">
                <div class="modal-header border-bottom-0">
                    <h5 class="modal-title fw-bold">Record Maintenance</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form action="action/transport_action.php" method="POST" enctype="multipart/form-data">
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="small text-white-50">Select Vehicle</label>
                                <select name="vehicle_id" class="form-select bg-dark text-white border-secondary" required>
                                    <?php 
                                        $vehicles->data_seek(0); 
                                        while($v = $vehicles->fetch_assoc()){ 
                                            echo "<option value='".$v['id']."'>".$v['license_plate']." - ".$v['vehicle_model']."</option>"; 
                                        } 
                                    ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="small text-white-50">Service Type</label>
                                <input type="text" name="service_type" class="form-control bg-dark text-white border-secondary" list="service_list" required>
                                <datalist id="service_list">
                                    <option value="Engine Oil Change">
                                    <option value="Tire Replacement">
                                    <option value="Brake Service">
                                    <option value="General Repair">
                                </datalist>
                            </div>
                            <div class="col-md-6">
                                <label class="small text-white-50">Date</label>
                                <input type="date" name="service_date" class="form-control bg-dark text-white border-secondary" value="<?php echo date('Y-m-d'); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="small text-white-50">Workshop</label>
                                <input type="text" name="workshop_name" class="form-control bg-dark text-white border-secondary">
                            </div>
                            <div class="col-md-6">
                                <label class="small text-danger">Cost (Ks)</label>
                                <input type="number" name="cost" class="form-control bg-dark text-danger border-danger fw-bold" required>
                            </div>
                            <div class="col-12">
                                <label class="small text-white-50">Details / Description</label>
                                <textarea name="description" class="form-control bg-dark text-white border-secondary" rows="2"></textarea>
                            </div>
                            <div class="col-12">
                                <label class="small text-white-50">Receipt</label>
                                <input type="file" name="receipt" class="form-control bg-dark text-white border-secondary">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-top-0">
                        <button type="submit" name="add_maintenance" class="btn btn-danger fw-bold w-100">Save Record</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        document.getElementById('sidebarCollapse').addEventListener('click', function () {
            document.getElementById('sidebar').classList.toggle('active');
        });

        function toggleRentalField() {
            var type = document.getElementById('ownership_select').value;
            document.getElementById('rental_field').style.display = (type === 'Rental') ? 'block' : 'none';
        }

        function toggleRentalFieldEdit() {
            var type = document.getElementById('edit_ownership').value;
            document.getElementById('edit_rental_field').style.display = (type === 'Rental') ? 'block' : 'none';
        }

        function calculateFuelCost() {
            var liters = parseFloat(document.getElementById('fuel_liters').value) || 0;
            var price = parseFloat(document.getElementById('fuel_price').value) || 0;
            document.getElementById('fuel_cost').value = (liters * price).toFixed(0);
        }

        // EDIT VEHICLE LOGIC
        function editVehicle(id, plate, model, type, owner, rental, driver, capacity, route) {
            document.getElementById('edit_vehicle_id').value = id;
            document.getElementById('edit_plate').value = plate;
            document.getElementById('edit_model').value = model;
            document.getElementById('edit_type').value = type;
            document.getElementById('edit_ownership').value = owner;
            document.getElementById('edit_rental').value = rental;
            document.getElementById('edit_driver').value = driver;
            document.getElementById('edit_capacity').value = capacity;
            document.getElementById('edit_route').value = route;
            
            // Setup Delete Link
            document.getElementById('delete_link').href = 'action/transport_action.php?delete_vehicle=' + id;

            // Handle Rental Display
            toggleRentalFieldEdit();
        }

        // Tab Persistence
        const urlParams = new URLSearchParams(window.location.search);
        const activeTab = urlParams.get('tab');
        if(activeTab === 'maintenance'){
            new bootstrap.Tab(document.getElementById('tab-maint')).show();
        } else if(activeTab === 'fuel'){
            new bootstrap.Tab(document.getElementById('tab-fuel')).show();
        }

        <?php if(isset($_SESSION['success'])): ?>
            Swal.fire({
                icon: 'success', title: 'Success', text: '<?php echo $_SESSION['success']; ?>',
                background: '#152e35', color: '#fff', timer: 2000, showConfirmButton: false
            });
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>
    </script>
</body>
</html>