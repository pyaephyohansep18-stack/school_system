<?php
session_start();
include 'core/db.php';
if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit(); }

$page = 'transport';
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';

// Build Query based on Filter
$sql = "SELECT v.*, u.full_name as driver_name, u.phone as driver_phone 
        FROM school_buses v 
        LEFT JOIN users u ON v.driver_id = u.id ";

$title = "Fleet Overview";

if ($filter == 'owned') {
    $sql .= " WHERE v.ownership = 'Owned'";
    $title = "School Owned Vehicles";
} elseif ($filter == 'rental') {
    $sql .= " WHERE v.ownership = 'Rental'";
    $title = "Rental / Hired Vehicles";
}

$sql .= " ORDER BY v.id DESC";
$vehicles = $conn->query($sql);

// Fetch Drivers for Edit Modal
$drivers = $conn->query("SELECT * FROM users WHERE role='driver' OR designation LIKE '%driver%'");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo $title; ?> - Fleet List</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <style>
        body { background-color: #0f172a; color: #fff; font-family: 'Segoe UI', sans-serif; }
        
        .card-glass {
            background: rgba(30, 41, 59, 0.7);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 16px;
            overflow: hidden;
        }

        /* Premium Table */
        .table-glass { color: #fff; vertical-align: middle; margin-bottom: 0; }
        .table-glass th { 
            background: rgba(0, 210, 211, 0.15) !important; 
            color: #00d2d3; 
            font-weight: 600; 
            text-transform: uppercase;
            font-size: 0.85rem;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            padding: 15px;
        }
        .table-glass td { 
            border-bottom: 1px solid rgba(255,255,255,0.05); 
            padding: 15px;
            color: #94a3b8;
        }
        .table-glass tr:hover td { background: rgba(255,255,255,0.02); color: #fff; }

        .car-thumb { 
            width: 50px; height: 50px; 
            object-fit: cover; 
            border-radius: 10px; 
            border: 1px solid rgba(255,255,255,0.2); 
        }
        
        .badge-owned { background: rgba(16, 185, 129, 0.2); color: #10b981; border: 1px solid #10b981; }
        .badge-rental { background: rgba(245, 158, 11, 0.2); color: #f59e0b; border: 1px solid #f59e0b; }
        
        .route-pill {
            display: inline-block; padding: 2px 8px; border-radius: 4px;
            background: rgba(59, 130, 246, 0.2); color: #60a5fa;
            font-size: 0.75rem; border: 1px solid rgba(59, 130, 246, 0.4);
        }
    </style>
</head>
<body>

<div class="wrapper">
    <?php include 'includes/sidebar.php'; ?>

    <div id="content">
        <?php include 'includes/header.php'; ?>
        
        <div class="container-fluid">
            
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <a href="transport.php" class="btn btn-outline-light btn-sm mb-2 rounded-pill px-3">
                        <i class="fas fa-arrow-left me-2"></i> Back
                    </a>
                    <h3 class="text-white fw-bold mb-0"><?php echo $title; ?></h3>
                </div>
                <div class="btn-group shadow">
                    <a href="vehicle_list.php?filter=all" class="btn btn-sm <?php echo ($filter=='all')?'btn-info fw-bold':'btn-outline-secondary text-white'; ?>">All</a>
                    <a href="vehicle_list.php?filter=owned" class="btn btn-sm <?php echo ($filter=='owned')?'btn-info fw-bold':'btn-outline-secondary text-white'; ?>">Owned</a>
                    <a href="vehicle_list.php?filter=rental" class="btn btn-sm <?php echo ($filter=='rental')?'btn-info fw-bold':'btn-outline-secondary text-white'; ?>">Rental</a>
                </div>
            </div>

            <div class="card-glass">
                <div class="table-responsive">
                    <table class="table table-glass">
                        <thead>
                            <tr>
                                <th>Vehicle Details</th>
                                <th>Route</th>
                                <th>Ownership</th>
                                <th>Driver</th>
                                <th>Seats</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if($vehicles->num_rows > 0): ?>
                                <?php while($row = $vehicles->fetch_assoc()): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <img src="<?php echo !empty($row['vehicle_photo']) ? $row['vehicle_photo'] : 'assets/img/default_bus.png'; ?>" class="car-thumb me-3">
                                            <div>
                                                <div class="fw-bold text-white"><?php echo $row['license_plate']; ?></div>
                                                <small class="text-white-50"><?php echo $row['vehicle_model']; ?></small>
                                                <br><span class="badge bg-dark border border-secondary" style="font-size: 0.65rem;"><?php echo $row['vehicle_type']; ?></span>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <?php if(!empty($row['route_name'])): ?>
                                            <span class="route-pill"><i class="fas fa-map-signs me-1"></i> <?php echo $row['route_name']; ?></span>
                                        <?php else: ?>
                                            <span class="text-white-50 small">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge <?php echo ($row['ownership']=='Owned')?'badge-owned':'badge-rental'; ?>">
                                            <?php echo $row['ownership']; ?>
                                        </span>
                                        <?php if($row['rental_name']): ?>
                                            <div class="small mt-1 text-warning"><?php echo $row['rental_name']; ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if($row['driver_name']): ?>
                                            <div class="text-white small fw-bold"><?php echo $row['driver_name']; ?></div>
                                            <small class="text-white-50"><i class="fas fa-phone fa-xs"></i> <?php echo $row['driver_phone']; ?></small>
                                        <?php else: ?>
                                            <span class="text-white-50 small fst-italic">Unassigned</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo $row['seat_capacity']; ?></td>
                                    <td class="text-end">
                                        <button class="btn btn-sm btn-outline-info me-1" 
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
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <a href="action/transport_action.php?delete_vehicle=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Are you sure you want to delete this vehicle?')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="6" class="text-center py-5 text-white-50">No vehicles found in this category.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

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
            <form action="action/transport_action.php" method="POST">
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
                <div class="modal-footer border-top-0">
                    <button type="submit" name="update_vehicle" class="btn btn-info fw-bold w-100">Update Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    document.getElementById('sidebarCollapse').addEventListener('click', function () {
        document.getElementById('sidebar').classList.toggle('active');
    });

    function toggleRentalFieldEdit() {
        var type = document.getElementById('edit_ownership').value;
        document.getElementById('edit_rental_field').style.display = (type === 'Rental') ? 'block' : 'none';
    }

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
        
        toggleRentalFieldEdit();
    }
</script>
</body>
</html>