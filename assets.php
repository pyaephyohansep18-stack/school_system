<?php
session_start();
include 'core/db.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] != 'admin' && $_SESSION['role'] != 'manager')) {
    header("Location: index.php"); exit();
}

$page = 'assets';
$admin_id = $_SESSION['user_id'];

// --- AUTO CODE GENERATOR ---
function generateAssetCode($conn, $category) {
    // Prefix based on Category Name
    $prefix = strtoupper(substr($category, 0, 3)); // First 3 letters (e.g., ELE, FUR)
    $year = date('Y');
    $base_code = "GA-$prefix-$year";

    // Find last number
    $last = $conn->query("SELECT asset_code FROM assets WHERE asset_code LIKE '$base_code%' ORDER BY id DESC LIMIT 1");
    
    if ($last->num_rows > 0) {
        $row = $last->fetch_assoc();
        $parts = explode('-', $row['asset_code']);
        $num = intval(end($parts)) + 1;
    } else {
        $num = 1;
    }
    
    return $base_code . "-" . str_pad($num, 4, '0', STR_PAD_LEFT);
}

// --- ADD NEW ASSET ---
if (isset($_POST['add_asset'])) {
    $name = $_POST['name'];
    $category = $_POST['category']; // Value from Dropdown
    $brand = $_POST['brand'];       
    $serial = $_POST['serial'];
    $cost = $_POST['cost'];
    $p_date = $_POST['purchase_date'];
    
    $code = generateAssetCode($conn, $category);
    
    $photo_path = null;
    if(isset($_FILES['photo']) && $_FILES['photo']['error'] == 0){
        $ext = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
        $new_name = "ASSET_" . $code . "." . $ext;
        if(!is_dir("assets/uploads/items/")) mkdir("assets/uploads/items/", 0777, true);
        move_uploaded_file($_FILES['photo']['tmp_name'], "assets/uploads/items/" . $new_name);
        $photo_path = "assets/uploads/items/" . $new_name;
    }

    $stmt = $conn->prepare("INSERT INTO assets (asset_code, name, category, brand_model, serial_number, cost, purchase_date, photo) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssssdss", $code, $name, $category, $brand, $serial, $cost, $p_date, $photo_path);
    
    if ($stmt->execute()) {
        $_SESSION['success'] = "New Asset Added! Code: $code";
    } else {
        $_SESSION['error'] = "Error adding asset.";
    }
    header("Location: assets.php"); exit();
}

// --- FETCH DATA FOR DROPDOWNS ---
// 1. Get Categories from `asset_categories` table (Strict Dropdown)
$cat_res = $conn->query("SELECT * FROM asset_categories ORDER BY name ASC");

// 2. Get Distinct Brands from `assets` table (Smart Datalist)
$brand_list = [];
$brand_q = $conn->query("SELECT DISTINCT brand_model FROM assets WHERE brand_model IS NOT NULL AND brand_model != '' ORDER BY brand_model ASC");
while($r = $brand_q->fetch_assoc()) { $brand_list[] = $r['brand_model']; }

// --- FETCH MAIN ASSETS LIST ---
$sql = "SELECT a.*, u.full_name as holder_name 
        FROM assets a 
        LEFT JOIN users u ON a.current_holder_id = u.id 
        ORDER BY a.created_at DESC";
$result = $conn->query($sql);

// Stats
$total_assets = $conn->query("SELECT COUNT(*) as c FROM assets")->fetch_assoc()['c'];
$in_use = $conn->query("SELECT COUNT(*) as c FROM assets WHERE status='In Use'")->fetch_assoc()['c'];
$maintenance = $conn->query("SELECT COUNT(*) as c FROM assets WHERE status='Maintenance'")->fetch_assoc()['c'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Smart Asset Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <style>
        .asset-card {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            transition: all 0.3s;
            position: relative;
            overflow: hidden;
        }
        .asset-card:hover {
            transform: translateY(-5px);
            border-color: #00d2d3;
            box-shadow: 0 5px 15px rgba(0, 210, 211, 0.2);
        }
        .asset-img-box {
            height: 150px;
            background: rgba(0,0,0,0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            border-bottom: 1px solid rgba(255,255,255,0.05);
        }
        .asset-img { max-height: 100%; max-width: 100%; object-fit: cover; }
        .status-badge {
            position: absolute; top: 10px; right: 10px; font-size: 0.7rem; padding: 5px 10px; border-radius: 20px; font-weight: bold; text-transform: uppercase;
        }
        .st-available { background: #00b894; color: #fff; }
        .st-in-use { background: #0984e3; color: #fff; }
        .st-maintenance { background: #fdcb6e; color: #000; }
        .st-damaged { background: #d63031; color: #fff; }
        .code-badge { background: rgba(0, 0, 0, 0.6); color: #00d2d3; padding: 3px 8px; border-radius: 4px; font-family: monospace; font-size: 0.85rem; border: 1px solid #00d2d3; }
        
        /* Dropdown Styling */
        select.form-select option { background: #152e35; color: #fff; }
        /* Datalist Arrow Fix */
        input::-webkit-calendar-picker-indicator { filter: invert(1); opacity: 0.6; cursor: pointer; }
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
                        <h3 class="fw-bold text-white">Asset Management (GA)</h3>
                        <p class="text-white-50 mb-0">Track, Assign & Maintain School Assets</p>
                    </div>
                    <div>
                        <a href="asset_categories.php" class="btn btn-outline-info me-2">Manage Categories</a>
                        <button class="btn btn-login-premium shadow-sm fw-bold" data-bs-toggle="modal" data-bs-target="#addAssetModal" style="background: #00d2d3; color: #000;">
                            <i class="fas fa-plus-circle me-2"></i> New Asset
                        </button>
                    </div>
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <div class="stat-card-mini bg-dark border border-secondary p-3 rounded d-flex align-items-center">
                            <div class="bg-primary bg-opacity-25 p-3 rounded-circle me-3 text-primary"><i class="fas fa-cubes fa-2x"></i></div>
                            <div><h3 class="fw-bold text-white mb-0"><?php echo $total_assets; ?></h3><small class="text-white-50">Total Assets</small></div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stat-card-mini bg-dark border border-secondary p-3 rounded d-flex align-items-center">
                            <div class="bg-info bg-opacity-25 p-3 rounded-circle me-3 text-info"><i class="fas fa-hand-holding fa-2x"></i></div>
                            <div><h3 class="fw-bold text-white mb-0"><?php echo $in_use; ?></h3><small class="text-white-50">Currently Assigned</small></div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stat-card-mini bg-dark border border-secondary p-3 rounded d-flex align-items-center">
                            <div class="bg-warning bg-opacity-25 p-3 rounded-circle me-3 text-warning"><i class="fas fa-tools fa-2x"></i></div>
                            <div><h3 class="fw-bold text-white mb-0"><?php echo $maintenance; ?></h3><small class="text-white-50">In Maintenance</small></div>
                        </div>
                    </div>
                </div>

                <div class="row g-3">
                    <?php if($result->num_rows > 0): ?>
                        <?php while($row = $result->fetch_assoc()): 
                            $status_class = 'st-available';
                            if($row['status'] == 'In Use') $status_class = 'st-in-use';
                            if($row['status'] == 'Maintenance') $status_class = 'st-maintenance';
                            if($row['status'] == 'Damaged') $status_class = 'st-damaged';
                        ?>
                        <div class="col-md-3 col-sm-6">
                            <div class="asset-card h-100">
                                <span class="status-badge <?php echo $status_class; ?>"><?php echo $row['status']; ?></span>
                                <div class="asset-img-box">
                                    <?php if($row['photo']): ?>
                                        <img src="<?php echo $row['photo']; ?>" class="asset-img">
                                    <?php else: ?>
                                        <i class="fas fa-box-open fa-4x text-secondary"></i>
                                    <?php endif; ?>
                                </div>
                                <div class="p-3">
                                    <div class="mb-2"><span class="code-badge"><?php echo $row['asset_code']; ?></span></div>
                                    <h6 class="text-white fw-bold mb-1 text-truncate"><?php echo $row['name']; ?></h6>
                                    <p class="text-white-50 small mb-2"><?php echo $row['category']; ?> • <?php echo $row['brand_model']; ?></p>
                                    
                                    <hr class="border-secondary my-2">
                                    
                                    <?php if($row['status'] == 'In Use'): ?>
                                        <div class="d-flex align-items-center text-info small">
                                            <i class="fas fa-user-circle me-2"></i> 
                                            <span class="text-truncate">
                                                <?php echo $row['holder_name'] ? $row['holder_name'] : $row['current_department']; ?>
                                            </span>
                                        </div>
                                    <?php else: ?>
                                        <div class="text-success small"><i class="fas fa-check-circle me-1"></i> Ready to Assign</div>
                                    <?php endif; ?>

                                    <div class="mt-3 d-flex gap-2">
                                        <a href="asset_details.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-light flex-grow-1">Details</a>
                                        <?php if($row['status'] == 'Available'): ?>
                                            <button onclick="openAssignModal(<?php echo $row['id']; ?>)" class="btn btn-sm btn-info flex-grow-1 fw-bold">Assign</button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="col-12 text-center py-5 text-white-50">
                            <i class="fas fa-folder-open fa-3x mb-3"></i>
                            <p>No assets registered yet.</p>
                        </div>
                    <?php endif; ?>
                </div>

            </div>
            
            <?php include 'includes/footer.php'; ?>
        </div>
    </div>

    <div class="modal fade" id="addAssetModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content" style="background: #152e35; color: #fff; border: 1px solid rgba(255,255,255,0.1);">
                <div class="modal-header border-bottom-0">
                    <h5 class="modal-title fw-bold"><i class="fas fa-barcode text-info me-2"></i> Register New Asset</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" enctype="multipart/form-data">
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="small text-white-50 mb-1">Asset Name</label>
                                <input type="text" name="name" class="form-control bg-dark text-white border-secondary" required placeholder="e.g. Dell Latitude 3420">
                            </div>
                            
                            <div class="col-md-6">
                                <label class="small text-white-50 mb-1">Category</label>
                                <select name="category" class="form-select bg-dark text-white border-secondary" required>
                                    <option value="" selected disabled>-- Select Category --</option>
                                    <?php 
                                        if($cat_res->num_rows > 0) {
                                            $cat_res->data_seek(0);
                                            while($c = $cat_res->fetch_assoc()){
                                                echo "<option value='".$c['name']."'>".$c['name']."</option>";
                                            }
                                        } else {
                                            echo "<option disabled>No categories found. Please add some.</option>";
                                        }
                                    ?>
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label class="small text-white-50 mb-1">Brand / Model</label>
                                <input list="brand_list" name="brand" class="form-control bg-dark text-white border-secondary" placeholder="Select or Type..." required>
                                <datalist id="brand_list">
                                    <?php foreach($brand_list as $b) echo "<option value='$b'>"; ?>
                                </datalist>
                            </div>

                            <div class="col-md-6">
                                <label class="small text-white-50 mb-1">Serial Number</label>
                                <input type="text" name="serial" class="form-control bg-dark text-white border-secondary" placeholder="S/N...">
                            </div>
                            <div class="col-md-6">
                                <label class="small text-white-50 mb-1">Purchase Date</label>
                                <input type="date" name="purchase_date" class="form-control bg-dark text-white border-secondary">
                            </div>
                            <div class="col-md-6">
                                <label class="small text-white-50 mb-1">Cost (MMK)</label>
                                <input type="number" name="cost" class="form-control bg-dark text-white border-secondary" placeholder="0.00">
                            </div>
                            <div class="col-12">
                                <label class="small text-white-50 mb-1">Photo (Optional)</label>
                                <input type="file" name="photo" class="form-control bg-dark text-white border-secondary">
                            </div>
                        </div>
                        <div class="alert alert-info mt-3 mb-0 small">
                            <i class="fas fa-info-circle me-1"></i> Asset Code will be auto-generated based on Category.
                        </div>
                    </div>
                    <div class="modal-footer border-top-0">
                        <button type="button" class="btn btn-outline-light btn-sm" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="add_asset" class="btn btn-info btn-sm fw-bold">Register Asset</button>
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

        function openAssignModal(id) {
            window.location.href = "asset_details.php?id=" + id;
        }

        <?php if(isset($_SESSION['success'])): ?>
            Swal.fire({ icon: 'success', title: 'Success', text: '<?php echo $_SESSION['success']; ?>', background: '#152e35', color: '#fff', timer: 2000, showConfirmButton: false });
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>
    </script>
</body>
</html>