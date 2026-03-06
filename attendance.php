<?php
session_start();
include 'core/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php"); exit();
}

$user_role = $_SESSION['role']; 
$username = $_SESSION['username'];
$page = 'attendance'; 

// --- FILTERS ---
$selected_date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');
$class_filter = isset($_GET['class_id']) ? $_GET['class_id'] : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';

// --- 1. Fetch Classes for Dropdown ---
$classes = $conn->query("SELECT * FROM classes ORDER BY class_name ASC");

// --- 2. Build Query ---
// Note: We join classes based on attendance.class_id to show the specific class attended
$sql = "SELECT a.*, s.full_name, s.admission_no, s.photo, c.class_name, c.section, c.type as class_type
        FROM attendance a
        JOIN students s ON a.student_id = s.id 
        LEFT JOIN classes c ON a.class_id = c.id 
        WHERE a.date = '$selected_date'";

if (!empty($class_filter)) {
    $sql .= " AND a.class_id = '$class_filter'";
}
if (!empty($status_filter)) {
    $sql .= " AND a.status = '$status_filter'";
}

$sql .= " ORDER BY a.check_in_time DESC";
$result = $conn->query($sql);

// --- 3. Calculate Stats ---
$total_present = 0;
$total_late = 0;
$total_absent = 0;

// Helper query for stats (resets pointers or runs separate count)
$count_sql = "SELECT status, COUNT(*) as count FROM attendance WHERE date = '$selected_date' GROUP BY status";
$count_res = $conn->query($count_sql);
while($c = $count_res->fetch_assoc()){
    if($c['status'] == 'present') $total_present = $c['count'];
    if($c['status'] == 'late') $total_late = $c['count'];
    if($c['status'] == 'absent') $total_absent = $c['count'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance Report - School ERP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <style>
        .table-glass tbody tr { background: rgba(21, 46, 53, 0.7) !important; color: #fff !important; border-bottom: 1px solid rgba(255, 255, 255, 0.05); }
        .table-glass tbody tr:hover { background: rgba(0, 210, 211, 0.15) !important; }
        .table-glass td { color: #fff !important; vertical-align: middle; }
        .stat-card-mini { background: rgba(255,255,255,0.05); border-radius: 12px; padding: 15px; display: flex; align-items: center; border: 1px solid rgba(255,255,255,0.1); transition: 0.3s; }
        .stat-card-mini:hover { transform: translateY(-3px); border-color: #00d2d3; }
        .form-select, .form-control { background-color: #212529; border: 1px solid #495057; color: #fff; }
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
                        <h3 class="fw-bold text-white">Daily Attendance</h3>
                        <p class="text-white-50 mb-0">Track student presence & punctuality</p>
                    </div>
                    <div>
                        <a href="attendance_take.php" class="btn btn-login-premium shadow-sm fw-bold" style="background: #00d2d3; color: #000;">
                            <i class="fas fa-edit me-2"></i> Take Attendance
                        </a>
                    </div>
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <div class="stat-card-mini">
                            <div class="me-3 text-success bg-success bg-opacity-25 p-3 rounded-circle"><i class="fas fa-check fa-lg"></i></div>
                            <div>
                                <h3 class="fw-bold text-white mb-0"><?php echo $total_present; ?></h3>
                                <span class="small text-white-50">Present</span>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stat-card-mini">
                            <div class="me-3 text-warning bg-warning bg-opacity-25 p-3 rounded-circle"><i class="fas fa-clock fa-lg"></i></div>
                            <div>
                                <h3 class="fw-bold text-white mb-0"><?php echo $total_late; ?></h3>
                                <span class="small text-white-50">Late Arrivals</span>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stat-card-mini">
                            <div class="me-3 text-danger bg-danger bg-opacity-25 p-3 rounded-circle"><i class="fas fa-times fa-lg"></i></div>
                            <div>
                                <h3 class="fw-bold text-white mb-0"><?php echo $total_absent; ?></h3>
                                <span class="small text-white-50">Absent</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card bg-dark border-secondary mb-4">
                    <div class="card-body p-3">
                        <form method="GET" class="row g-2 align-items-center">
                            <div class="col-md-3">
                                <label class="small text-white-50 mb-1">Date</label>
                                <input type="date" name="date" class="form-control" value="<?php echo $selected_date; ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="small text-white-50 mb-1">Class</label>
                                <select name="class_id" class="form-select">
                                    <option value="">All Classes</option>
                                    <?php 
                                        if ($classes->num_rows > 0) {
                                            $classes->data_seek(0);
                                            while($c = $classes->fetch_assoc()) {
                                                $sel = ($class_filter == $c['id']) ? 'selected' : '';
                                                echo "<option value='".$c['id']."' $sel>".$c['class_name']." (".$c['type'].")</option>";
                                            }
                                        }
                                    ?>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="small text-white-50 mb-1">Status</label>
                                <select name="status" class="form-select">
                                    <option value="">All Status</option>
                                    <option value="present" <?php if($status_filter=='present') echo 'selected'; ?>>Present</option>
                                    <option value="late" <?php if($status_filter=='late') echo 'selected'; ?>>Late</option>
                                    <option value="absent" <?php if($status_filter=='absent') echo 'selected'; ?>>Absent</option>
                                    <option value="leave" <?php if($status_filter=='leave') echo 'selected'; ?>>On Leave</option>
                                </select>
                            </div>
                            <div class="col-md-3 d-flex align-items-end">
                                <button type="submit" class="btn btn-info w-100 fw-bold">Filter Data</button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="table-responsive card-custom p-0" style="min-height: 400px;">
                    <table class="table table-glass mb-0">
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Class / Course</th>
                                <th>Time In</th>
                                <th>Status</th>
                                <th>Location</th>
                                <th>Method</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($result->num_rows > 0): ?>
                                <?php while($row = $result->fetch_assoc()): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <img src="<?php echo !empty($row['photo']) ? $row['photo'] : 'assets/img/default_student.png'; ?>" style="width: 40px; height: 40px; border-radius: 50%; object-fit: cover;" class="me-3">
                                            <div>
                                                <div class="fw-bold text-white"><?php echo htmlspecialchars($row['full_name']); ?></div>
                                                <div class="small text-white-50"><?php echo $row['admission_no']; ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <?php if($row['class_name']): ?>
                                            <?php if($row['class_type'] == 'Main'): ?>
                                                <span class="badge bg-info text-dark"><?php echo $row['class_name']; ?></span>
                                            <?php else: ?>
                                                <span class="badge bg-warning text-dark"><i class="fas fa-laptop-code me-1"></i> <?php echo $row['class_name']; ?></span>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span class="text-white-50">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="fw-bold text-info">
                                        <?php echo $row['check_in_time'] ? date('h:i A', strtotime($row['check_in_time'])) : '-'; ?>
                                    </td>
                                    <td>
                                        <?php 
                                            $st = $row['status'];
                                            $badge = 'bg-secondary';
                                            if($st == 'present') $badge = 'bg-success';
                                            if($st == 'late') $badge = 'bg-warning text-dark';
                                            if($st == 'absent') $badge = 'bg-danger';
                                            if($st == 'leave') $badge = 'bg-primary';
                                        ?>
                                        <span class="badge <?php echo $badge; ?> text-uppercase"><?php echo $st; ?></span>
                                    </td>
                                    <td>
                                        <?php if(!empty($row['location_lat'])): ?>
                                            <button class="btn btn-sm btn-outline-light" onclick="openMap(<?php echo $row['location_lat']; ?>, <?php echo $row['location_long']; ?>)">
                                                <i class="fas fa-map-marker-alt text-danger me-1"></i> Map
                                            </button>
                                        <?php else: ?>
                                            <span class="text-white-50 small">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="small text-white-50">
                                        <?php echo !empty($row['device_info']) ? 'Mobile App' : 'Manual'; ?>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="6" class="text-center text-white-50 py-5">No attendance records found for this selection.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

            </div>
            
            <?php include 'includes/footer.php'; ?>
        </div>
    </div>

    <div class="modal fade" id="mapModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content" style="background: #152e35; border: 1px solid rgba(255,255,255,0.1);">
                <div class="modal-header border-bottom-0">
                    <h5 class="modal-title text-white"><i class="fas fa-map-marked-alt text-info me-2"></i> Check-In Location</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-0">
                    <iframe id="mapFrame" width="100%" height="400" frameborder="0" style="border:0" allowfullscreen></iframe>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById('sidebarCollapse').addEventListener('click', function () {
            document.getElementById('sidebar').classList.toggle('active');
        });

        function openMap(lat, long) {
            // Corrected Google Maps Embed URL
            var url = "https://maps.google.com/maps?q=" + lat + "," + long + "&hl=en&z=15&output=embed";
            document.getElementById('mapFrame').src = url;
            var myModal = new bootstrap.Modal(document.getElementById('mapModal'));
            myModal.show();
        }
    </script>
</body>
</html>