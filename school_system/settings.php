<?php
session_start();
include 'core/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: dashboard.php"); 
    exit();
}

$page = 'settings';

// Fetch Current Settings
$sql = "SELECT * FROM settings WHERE id = 1";
$res = $conn->query($sql);
$set = $res->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Settings - School ERP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <style>
        .settings-card {
            background: rgba(21, 46, 53, 0.6);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 15px;
            padding: 30px;
        }
        .logo-preview-box {
            width: 150px; height: 150px;
            border: 2px dashed rgba(255,255,255,0.2);
            border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            overflow: hidden; margin-bottom: 10px; background: rgba(0,0,0,0.2);
        }
        .logo-preview-box img { max-width: 100%; max-height: 100%; object-fit: contain; }
    </style>
</head>
<body>

    <div class="wrapper">
        <?php include 'includes/sidebar.php'; ?>

        <div id="content">
            <?php include 'includes/header.php'; ?>

            <div class="container-fluid">
                
                <div class="row mb-4">
                    <div class="col-12">
                        <h3 class="fw-bold text-white"><i class="fas fa-cogs me-2"></i> System Settings</h3>
                        <p class="text-white-50">Configure school details, attendance rules, and payroll fines.</p>
                    </div>
                </div>

                <form method="POST" action="action/setting_action.php" enctype="multipart/form-data">
                    <div class="row">
                        <div class="col-md-8">
                            
                            <div class="settings-card mb-4">
                                <h5 class="text-info border-bottom border-secondary pb-2 mb-4">
                                    <i class="fas fa-school me-2"></i> General Information
                                </h5>
                                <div class="mb-3">
                                    <label class="form-label text-white-50">School Name</label>
                                    <input type="text" name="school_name" class="form-control bg-dark text-white border-secondary" value="<?php echo htmlspecialchars($set['school_name']); ?>" required>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label text-white-50">Phone Number</label>
                                        <input type="text" name="school_phone" class="form-control bg-dark text-white border-secondary" value="<?php echo htmlspecialchars($set['school_phone']); ?>">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label text-white-50">Email Address</label>
                                        <input type="email" name="school_email" class="form-control bg-dark text-white border-secondary" value="<?php echo htmlspecialchars($set['school_email']); ?>">
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label text-white-50">Address</label>
                                    <textarea name="school_address" class="form-control bg-dark text-white border-secondary" rows="3"><?php echo htmlspecialchars($set['school_address']); ?></textarea>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label text-white-50">Current Academic Session</label>
                                    <input type="text" name="current_session" class="form-control bg-dark text-white border-secondary" value="<?php echo htmlspecialchars($set['current_session']); ?>" placeholder="e.g. 2025-2026">
                                </div>
                            </div>

                            <div class="settings-card mb-4">
                                <h5 class="text-warning fw-bold border-bottom border-secondary pb-2 mb-4">
                                    <i class="fas fa-clock me-2"></i> Attendance & Fines
                                </h5>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="text-white-50 small">School Start Time</label>
                                        <input type="time" name="start_time" class="form-control bg-dark text-white border-secondary" value="<?php echo $set['start_time'] ?? '09:00'; ?>">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="text-white-50 small">Late Buffer (Minutes)</label>
                                        <input type="number" name="late_buffer_min" class="form-control bg-dark text-white border-secondary" value="<?php echo $set['late_buffer_min'] ?? 15; ?>">
                                        <small class="text-white-50" style="font-size: 0.7rem;">Late marked after: Start Time + Buffer</small>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="text-white-50 small">Check-in Cutoff Time</label>
                                        <input type="time" name="check_in_deadline" class="form-control bg-dark text-white border-secondary" value="<?php echo $set['check_in_deadline'] ?? '10:00'; ?>">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="text-white-50 small">Check-out Open Time</label>
                                        <input type="time" name="check_out_open" class="form-control bg-dark text-white border-secondary" value="<?php echo $set['check_out_open'] ?? '17:00'; ?>">
                                    </div>
                                    
                                    <div class="col-12 border-top border-secondary my-3"></div>

                                    <div class="col-md-6 mb-3">
                                        <label class="text-white-50 small">Late Fine Amount (Per Time)</label>
                                        <div class="input-group">
                                            <input type="number" name="late_fine" class="form-control bg-dark text-white border-secondary" value="<?php echo $set['late_fine'] ?? 2000; ?>">
                                            <span class="input-group-text bg-secondary border-secondary text-white">MMK</span>
                                        </div>
                                        <small class="text-warning" style="font-size: 0.7rem;">Auto-deducted from salary for each late.</small>
                                    </div>
                                </div>
                            </div>

                            <div class="settings-card mb-4">
                                <h5 class="text-danger fw-bold border-bottom border-secondary pb-2 mb-4">
                                    <i class="fas fa-map-marked-alt me-2"></i> Attendance Geofencing
                                </h5>
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="text-white-50 small">Latitude</label>
                                        <input type="text" name="school_lat" id="lat" class="form-control bg-dark text-white border-secondary" value="<?php echo $set['school_lat']; ?>" readonly>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="text-white-50 small">Longitude</label>
                                        <input type="text" name="school_lng" id="lng" class="form-control bg-dark text-white border-secondary" value="<?php echo $set['school_lng']; ?>" readonly>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="text-white-50 small">Allowed Radius (m)</label>
                                        <input type="number" name="allowed_radius" class="form-control bg-dark text-white border-secondary" value="<?php echo $set['allowed_radius'] ?? 100; ?>" required>
                                    </div>
                                </div>
                                <button type="button" onclick="getCurrentLocation()" class="btn btn-outline-warning btn-sm">
                                    <i class="fas fa-crosshairs me-1"></i> Set Current Location as School
                                </button>
                                <span id="locStatus" class="ms-2 small text-white-50"></span>
                            </div>

                        </div>

                        <div class="col-md-4">
                            <div class="settings-card">
                                <h5 class="text-warning border-bottom border-secondary pb-2 mb-4">Branding</h5>
                                <label class="form-label text-white-50">School Logo</label>
                                <div class="d-flex flex-column align-items-center">
                                    <div class="logo-preview-box">
                                        <img id="logoPreview" src="<?php echo !empty($set['school_logo']) ? $set['school_logo'] : 'assets/img/logo.png'; ?>" alt="School Logo">
                                    </div>
                                    <input type="hidden" name="old_logo" value="<?php echo $set['school_logo']; ?>">
                                    <input type="file" name="school_logo" class="form-control bg-dark text-white border-secondary mt-2" onchange="previewImage(this)">
                                </div>
                                <hr class="border-secondary my-4">
                                <button type="submit" name="update_settings" class="btn btn-info w-100 fw-bold py-2 shadow">
                                    <i class="fas fa-save me-2"></i> Save All Changes
                                </button>
                            </div>
                        </div>
                    </div>
                </form>

            </div>
            <?php include 'includes/footer.php'; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        document.getElementById('sidebarCollapse').addEventListener('click', function () {
            document.getElementById('sidebar').classList.toggle('active');
        });

        function previewImage(input) {
            if (input.files && input.files[0]) {
                var reader = new FileReader();
                reader.onload = function(e) { document.getElementById('logoPreview').src = e.target.result; }
                reader.readAsDataURL(input.files[0]);
            }
        }

        function getCurrentLocation() {
            if (navigator.geolocation) {
                document.getElementById('locStatus').innerHTML = '<span class="spinner-border spinner-border-sm"></span> Fetching...';
                navigator.geolocation.getCurrentPosition(function(position) {
                    document.getElementById('lat').value = position.coords.latitude;
                    document.getElementById('lng').value = position.coords.longitude;
                    document.getElementById('locStatus').innerHTML = '<i class="fas fa-check text-success"></i> Captured!';
                }, function(error) {
                    alert("Error: " + error.message);
                }, { enableHighAccuracy: true });
            } else { alert("Geolocation not supported."); }
        }

        <?php if(isset($_SESSION['success'])): ?>
            Swal.fire({
                icon: 'success', title: 'Saved!', text: '<?php echo $_SESSION['success']; ?>',
                background: '#152e35', color: '#fff', confirmButtonColor: '#00d2d3'
            });
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>
    </script>
</body>
</html>