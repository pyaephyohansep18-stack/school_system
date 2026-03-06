<?php
session_start();
include 'core/db.php';

if (!isset($_GET['id'])) { header("Location: assets.php"); exit(); }
$asset_id = intval($_GET['id']);

// Fetch Asset Info
$asset = $conn->query("SELECT a.*, u.full_name, u.avatar FROM assets a LEFT JOIN users u ON a.current_holder_id = u.id WHERE a.id = $asset_id")->fetch_assoc();

if (!$asset) { die("Asset not found."); }

// Fetch History
$history = $conn->query("SELECT h.*, u.full_name as user_name, u.avatar as user_photo, admin.username as admin_name 
                         FROM asset_assignments h 
                         LEFT JOIN users u ON h.assigned_to_user_id = u.id 
                         LEFT JOIN users admin ON h.assigned_by = admin.id
                         WHERE h.asset_id = $asset_id 
                         ORDER BY h.assigned_date DESC, h.id DESC");

// Fetch Users for Dropdown
$users_list = $conn->query("SELECT id, full_name, role FROM users WHERE status='active' ORDER BY full_name ASC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo $asset['name']; ?> - Details</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <style>
        .detail-card { background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); border-radius: 15px; padding: 20px; margin-bottom: 20px; }
        .asset-image-lg { width: 100%; height: 300px; object-fit: cover; border-radius: 15px; border: 1px solid rgba(255,255,255,0.1); }
        
        /* Timeline Styles */
        .timeline { border-left: 2px solid rgba(0, 210, 211, 0.3); margin-left: 20px; padding-left: 20px; position: relative; }
        .timeline-item { position: relative; margin-bottom: 30px; }
        .timeline-dot { width: 16px; height: 16px; background: #00d2d3; border-radius: 50%; position: absolute; left: -29px; top: 5px; box-shadow: 0 0 10px #00d2d3; }
        .timeline-content { background: rgba(30, 41, 59, 0.6); padding: 15px; border-radius: 10px; border: 1px solid rgba(255,255,255,0.05); }
        .timeline-date { color: #00d2d3; font-size: 0.85rem; font-weight: bold; margin-bottom: 5px; }
        
        .status-badge-lg { padding: 8px 15px; border-radius: 20px; font-weight: bold; text-transform: uppercase; font-size: 0.9rem; letter-spacing: 1px; }
        .st-available { background: rgba(0, 184, 148, 0.2); color: #00b894; border: 1px solid #00b894; }
        .st-in-use { background: rgba(9, 132, 227, 0.2); color: #74b9ff; border: 1px solid #0984e3; }
    </style>
</head>
<body>

    <div class="wrapper">
        <?php include 'includes/sidebar.php'; ?>

        <div id="content">
            <?php include 'includes/header.php'; ?>

            <div class="container-fluid">
                
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <a href="assets.php" class="btn btn-outline-light"><i class="fas fa-arrow-left me-2"></i> Back to Assets</a>
                    
                    <div>
                        <?php if($asset['status'] == 'Available'): ?>
                            <button class="btn btn-info fw-bold shadow" data-bs-toggle="modal" data-bs-target="#assignModal">
                                <i class="fas fa-hand-holding me-2"></i> Assign Asset
                            </button>
                        <?php elseif($asset['status'] == 'In Use'): ?>
                            <button class="btn btn-warning fw-bold text-dark shadow" data-bs-toggle="modal" data-bs-target="#returnModal">
                                <i class="fas fa-undo me-2"></i> Return Asset
                            </button>
                        <?php endif; ?>
                        <button class="btn btn-outline-danger ms-2" onclick="confirmDelete(<?php echo $asset_id; ?>)"><i class="fas fa-trash"></i></button>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-4">
                        <div class="detail-card text-center">
                            <?php if($asset['photo']): ?>
                                <img src="<?php echo $asset['photo']; ?>" class="asset-image-lg mb-3">
                            <?php else: ?>
                                <div class="asset-image-lg d-flex align-items-center justify-content-center bg-dark">
                                    <i class="fas fa-cube fa-5x text-secondary"></i>
                                </div>
                            <?php endif; ?>
                            
                            <h4 class="text-white fw-bold mt-3"><?php echo $asset['name']; ?></h4>
                            <div class="mb-3">
                                <?php 
                                    $st_class = 'st-available';
                                    if($asset['status'] == 'In Use') $st_class = 'st-in-use';
                                    if($asset['status'] == 'Damaged') $st_class = 'bg-danger text-white border-0';
                                ?>
                                <span class="status-badge-lg <?php echo $st_class; ?>"><?php echo $asset['status']; ?></span>
                            </div>
                            <h5 class="text-info font-monospace"><?php echo $asset['asset_code']; ?></h5>
                        </div>

                        <div class="detail-card">
                            <h6 class="text-white-50 text-uppercase mb-3 small fw-bold">Current Holder</h6>
                            <?php if($asset['status'] == 'In Use'): ?>
                                <div class="d-flex align-items-center">
                                    <?php if($asset['current_holder_id']): ?>
                                        <img src="<?php echo !empty($asset['avatar']) ? $asset['avatar'] : 'assets/img/default_user.png'; ?>" class="rounded-circle me-3" width="50" height="50">
                                        <div>
                                            <h5 class="text-white mb-0"><?php echo $asset['full_name']; ?></h5>
                                            <small class="text-info">Assigned User</small>
                                        </div>
                                    <?php else: ?>
                                        <div class="bg-warning text-dark rounded-circle d-flex align-items-center justify-content-center me-3" style="width:50px; height:50px;"><i class="fas fa-building fa-lg"></i></div>
                                        <div>
                                            <h5 class="text-white mb-0"><?php echo $asset['current_department']; ?></h5>
                                            <small class="text-info">Department</small>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php else: ?>
                                <p class="text-white-50 mb-0">No one is holding this asset.</p>
                            <?php endif; ?>
                        </div>

                        <div class="detail-card">
                            <h6 class="text-white-50 text-uppercase mb-3 small fw-bold">Specifications</h6>
                            <ul class="list-unstyled text-white mb-0">
                                <li class="mb-2 d-flex justify-content-between"><span>Category:</span> <span class="text-info"><?php echo $asset['category']; ?></span></li>
                                <li class="mb-2 d-flex justify-content-between"><span>Brand/Model:</span> <span><?php echo $asset['brand_model']; ?></span></li>
                                <li class="mb-2 d-flex justify-content-between"><span>Serial No:</span> <span class="font-monospace text-white-50"><?php echo $asset['serial_number']; ?></span></li>
                                <li class="mb-2 d-flex justify-content-between"><span>Purchase Date:</span> <span><?php echo $asset['purchase_date']; ?></span></li>
                                <li class="d-flex justify-content-between"><span>Cost:</span> <span class="text-warning"><?php echo number_format($asset['cost']); ?> MMK</span></li>
                            </ul>
                        </div>
                    </div>

                    <div class="col-md-8">
                        <div class="detail-card">
                            <h5 class="text-white fw-bold mb-4"><i class="fas fa-history text-info me-2"></i> Assignment History</h5>
                            
                            <div class="timeline">
                                <?php if($history->num_rows > 0): ?>
                                    <?php while($row = $history->fetch_assoc()): ?>
                                        <div class="timeline-item">
                                            <div class="timeline-dot"></div>
                                            <div class="timeline-content">
                                                <div class="d-flex justify-content-between">
                                                    <div class="timeline-date"><?php echo date('d M Y', strtotime($row['assigned_date'])); ?></div>
                                                    <?php if($row['return_date']): ?>
                                                        <span class="badge bg-secondary">Returned: <?php echo date('d M Y', strtotime($row['return_date'])); ?></span>
                                                    <?php else: ?>
                                                        <span class="badge bg-success">Currently Holding</span>
                                                    <?php endif; ?>
                                                </div>
                                                
                                                <h5 class="text-white mt-2">
                                                    <?php 
                                                        if($row['assigned_to_user_id']) echo $row['user_name'];
                                                        else echo $row['assigned_to_dept'] . " (Dept)";
                                                    ?>
                                                </h5>
                                                
                                                <?php if($row['notes']): ?>
                                                    <p class="text-white-50 small mb-0 mt-2"><i class="fas fa-quote-left me-2"></i><?php echo $row['notes']; ?></p>
                                                <?php endif; ?>
                                                
                                                <div class="mt-2 pt-2 border-top border-secondary border-opacity-25 small text-white-50">
                                                    Action by: <span class="text-info"><?php echo $row['admin_name']; ?></span>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <p class="text-white-50">No history records found.</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
            <?php include 'includes/footer.php'; ?>
        </div>
    </div>

    <div class="modal fade" id="assignModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content" style="background: #152e35; color: #fff;">
                <div class="modal-header border-0"><h5 class="modal-title">Assign Asset</h5><button class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
                <form action="action/asset_action.php" method="POST">
                    <input type="hidden" name="asset_id" value="<?php echo $asset_id; ?>">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="text-white-50 small mb-1">Assign To</label>
                            <select name="target_type" class="form-select bg-dark text-white border-secondary" id="targetType" onchange="toggleAssignType()">
                                <option value="user">Individual Staff</option>
                                <option value="dept">Department</option>
                            </select>
                        </div>
                        
                        <div class="mb-3" id="userSelectDiv">
                            <label class="text-white-50 small mb-1">Select Staff</label>
                            <select name="user_id" class="form-select bg-dark text-white border-secondary">
                                <?php $users_list->data_seek(0); while($u = $users_list->fetch_assoc()){ echo "<option value='".$u['id']."'>".$u['full_name']." (".$u['role'].")</option>"; } ?>
                            </select>
                        </div>

                        <div class="mb-3" id="deptSelectDiv" style="display:none;">
                            <label class="text-white-50 small mb-1">Department Name</label>
                            <input type="text" name="department" class="form-control bg-dark text-white border-secondary" placeholder="e.g. IT Lab, Finance Office">
                        </div>

                        <div class="mb-3">
                            <label class="text-white-50 small mb-1">Date</label>
                            <input type="date" name="assign_date" class="form-control bg-dark text-white border-secondary" value="<?php echo date('Y-m-d'); ?>">
                        </div>
                        <textarea name="notes" class="form-control bg-dark text-white border-secondary" placeholder="Additional notes..."></textarea>
                    </div>
                    <div class="modal-footer border-0">
                        <button type="submit" name="assign_asset" class="btn btn-info fw-bold w-100">Confirm Assignment</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="returnModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content" style="background: #152e35; color: #fff;">
                <div class="modal-header border-0"><h5 class="modal-title">Return Asset</h5><button class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
                <form action="action/asset_action.php" method="POST">
                    <input type="hidden" name="asset_id" value="<?php echo $asset_id; ?>">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="text-white-50 small mb-1">Return Date</label>
                            <input type="date" name="return_date" class="form-control bg-dark text-white border-secondary" value="<?php echo date('Y-m-d'); ?>">
                        </div>
                        <div class="mb-3">
                            <label class="text-white-50 small mb-1">Asset Condition</label>
                            <select name="condition" class="form-select bg-dark text-white border-secondary">
                                <option value="Available">Good (Available for next use)</option>
                                <option value="Maintenance">Needs Repair</option>
                                <option value="Damaged">Damaged / Broken</option>
                            </select>
                        </div>
                        <textarea name="return_notes" class="form-control bg-dark text-white border-secondary" placeholder="Any issues or remarks..."></textarea>
                    </div>
                    <div class="modal-footer border-0">
                        <button type="submit" name="return_asset" class="btn btn-warning text-dark fw-bold w-100">Confirm Return</button>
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

        function toggleAssignType() {
            var type = document.getElementById('targetType').value;
            if(type == 'user') {
                document.getElementById('userSelectDiv').style.display = 'block';
                document.getElementById('deptSelectDiv').style.display = 'none';
            } else {
                document.getElementById('userSelectDiv').style.display = 'none';
                document.getElementById('deptSelectDiv').style.display = 'block';
            }
        }

        function confirmDelete(id) {
            Swal.fire({
                title: 'Delete Asset?', text: "This will remove all history records too!", icon: 'warning',
                showCancelButton: true, confirmButtonColor: '#d33', confirmButtonText: 'Yes, delete!', background: '#1e293b', color: '#fff'
            }).then((result) => {
                if (result.isConfirmed) { window.location.href = "action/asset_action.php?delete=" + id; }
            })
        }

        <?php if(isset($_SESSION['success'])): ?>
            Swal.fire({ icon: 'success', title: 'Success', text: '<?php echo $_SESSION['success']; ?>', background: '#152e35', color: '#fff', timer: 2000, showConfirmButton: false });
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>
    </script>
</body>
</html>