<?php
session_start();
include 'core/db.php';

// 1. ACCESS CONTROL
$allowed_roles = ['admin', 'manager', 'hr', 'ga', 'teacher'];
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], $allowed_roles)) {
    header("Location: index.php");
    exit();
}

$page = 'report_student_status';

// 2. FILTER INPUTS
$class_id = isset($_GET['class_id']) ? $_GET['class_id'] : 'all';
$status   = isset($_GET['status']) ? $_GET['status'] : 'active';
$gender   = isset($_GET['gender']) ? $_GET['gender'] : 'all';

// 3. BUILD QUERY
$sql = "SELECT s.*, c.class_name 
        FROM students s 
        LEFT JOIN classes c ON s.class_id = c.id 
        WHERE 1=1";

if ($class_id != 'all') {
    $sql .= " AND s.class_id = '$class_id'";
}
if ($status != 'all') {
    $sql .= " AND s.status = '$status'";
}
if ($gender != 'all') {
    $sql .= " AND s.gender = '$gender'";
}

$sql .= " ORDER BY c.class_name ASC, s.admission_no ASC";
$result = $conn->query($sql);

// 4. STATS CALCULATION
$stats_sql = "SELECT 
                COUNT(*) as total,
                COUNT(CASE WHEN gender = 'Male' THEN 1 END) as male,
                COUNT(CASE WHEN gender = 'Female' THEN 1 END) as female,
                COUNT(CASE WHEN status = 'active' THEN 1 END) as active,
                COUNT(CASE WHEN status = 'inactive' OR status = 'graduated' THEN 1 END) as inactive
              FROM students WHERE 1=1";

if ($class_id != 'all') {
    $stats_sql .= " AND class_id = '$class_id'";
}
$stats = $conn->query($stats_sql)->fetch_assoc();

// 5. CSV EXPORT
if (isset($_GET['export']) && $_GET['export'] == 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=Student_Status_Report_' . date('Ymd') . '.csv');
    
    $output = fopen('php://output', 'w');
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF)); // BOM
    
    fputcsv($output, ['Admission No', 'Student Name', 'Class', 'Gender', 'Date of Birth', 'Parent Name', 'Phone', 'Status']);
    
    while ($row = $result->fetch_assoc()) {
        // ✅ FIXED: Changed 'phone' to 'parent_phone'
        fputcsv($output, [
            $row['admission_no'],
            $row['full_name'],
            $row['class_name'],
            $row['gender'],
            $row['dob'],
            $row['parent_name'],
            $row['parent_phone'], 
            ucfirst($row['status'])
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
    <title>Student Status Report</title>
    <link href="assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/vendor/fontawesome/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    
    <style>
        .table-glass { background: rgba(255,255,255,0.05); backdrop-filter: blur(10px); color: #fff; }
        .table-glass th { background: rgba(255,255,255,0.1); color: #00d2d3; border-bottom: 2px solid rgba(255,255,255,0.1); }
        .table-glass td { border-bottom: 1px solid rgba(255,255,255,0.05); vertical-align: middle; }
        
        .stat-card-mini {
            background: rgba(30, 41, 59, 0.7); border: 1px solid rgba(255,255,255,0.1);
            border-radius: 12px; padding: 15px; color: white; text-align: center;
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
                    <h4>Student Status Report</h4>
                    <p>Generated on: <?php echo date('d M Y'); ?></p>
                </div>

                <div class="d-flex justify-content-between align-items-center mb-4 no-print">
                    <div>
                        <h3 class="fw-bold text-white mb-0"><i class="fas fa-users-cog me-2 text-primary"></i> Student Status</h3>
                        <p class="text-white-50 small mb-0">Enrollment & Demographics Overview</p>
                    </div>
                    <div>
                        <button onclick="window.print()" class="btn btn-outline-light me-2">
                            <i class="fas fa-print me-2"></i> Print List
                        </button>
                        <a href="?export=csv&class_id=<?php echo $class_id; ?>&status=<?php echo $status; ?>&gender=<?php echo $gender; ?>" class="btn btn-success fw-bold">
                            <i class="fas fa-file-csv me-2"></i> Export CSV
                        </a>
                    </div>
                </div>

                <div class="row g-3 mb-4 no-print">
                    <div class="col-6 col-md-3">
                        <div class="stat-card-mini border-primary">
                            <h3 class="mb-0 fw-bold text-primary"><?php echo $stats['total']; ?></h3>
                            <small class="text-white-50">Total Students</small>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="stat-card-mini border-success">
                            <h3 class="mb-0 fw-bold text-success"><?php echo $stats['active']; ?></h3>
                            <small class="text-white-50">Active Enrolled</small>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="stat-card-mini border-info">
                            <h3 class="mb-0 fw-bold text-info">
                                <i class="fas fa-male"></i> <?php echo $stats['male']; ?> / <i class="fas fa-female"></i> <?php echo $stats['female']; ?>
                            </h3>
                            <small class="text-white-50">Boy / Girl Ratio</small>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="stat-card-mini border-secondary">
                            <h3 class="mb-0 fw-bold text-white-50"><?php echo $stats['inactive']; ?></h3>
                            <small class="text-white-50">Inactive / Left</small>
                        </div>
                    </div>
                </div>

                <div class="card bg-dark border-secondary mb-4 no-print">
                    <div class="card-body p-3">
                        <form method="GET" class="row g-3 align-items-end">
                            <div class="col-md-3">
                                <label class="text-white-50 small mb-1">Class</label>
                                <select name="class_id" class="form-select bg-secondary text-white border-0">
                                    <option value="all">All Classes</option>
                                    <?php while($c = $classes->fetch_assoc()): ?>
                                        <option value="<?php echo $c['id']; ?>" <?php echo ($class_id == $c['id']) ? 'selected' : ''; ?>>
                                            <?php echo $c['class_name']; ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="text-white-50 small mb-1">Status</label>
                                <select name="status" class="form-select bg-secondary text-white border-0">
                                    <option value="all" <?php echo ($status == 'all') ? 'selected' : ''; ?>>All Status</option>
                                    <option value="active" <?php echo ($status == 'active') ? 'selected' : ''; ?>>Active</option>
                                    <option value="inactive" <?php echo ($status == 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                                    <option value="graduated" <?php echo ($status == 'graduated') ? 'selected' : ''; ?>>Graduated</option>
                                    <option value="suspended" <?php echo ($status == 'suspended') ? 'selected' : ''; ?>>Suspended</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="text-white-50 small mb-1">Gender</label>
                                <select name="gender" class="form-select bg-secondary text-white border-0">
                                    <option value="all" <?php echo ($gender == 'all') ? 'selected' : ''; ?>>All Genders</option>
                                    <option value="Male" <?php echo ($gender == 'Male') ? 'selected' : ''; ?>>Male</option>
                                    <option value="Female" <?php echo ($gender == 'Female') ? 'selected' : ''; ?>>Female</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <button type="submit" class="btn btn-primary w-100 fw-bold"><i class="fas fa-filter me-2"></i> Filter</button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="card bg-transparent border-0">
                    <div class="table-responsive">
                        <table class="table table-glass table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Admission No</th>
                                    <th>Student Info</th>
                                    <th>Class</th>
                                    <th>Gender</th>
                                    <th>Parent / Contact</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if($result->num_rows > 0): ?>
                                    <?php while($row = $result->fetch_assoc()): 
                                        $status_color = 'bg-secondary';
                                        if($row['status'] == 'active') $status_color = 'bg-success';
                                        if($row['status'] == 'inactive') $status_color = 'bg-danger';
                                        if($row['status'] == 'graduated') $status_color = 'bg-info text-dark';
                                    ?>
                                    <tr>
                                        <td><span class="fw-bold text-info"><?php echo $row['admission_no']; ?></span></td>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <img src="<?php echo !empty($row['photo']) ? $row['photo'] : 'assets/img/default_student.png'; ?>" class="rounded-circle me-2" width="35" height="35" style="object-fit:cover;">
                                                <div>
                                                    <div class="fw-bold"><?php echo $row['full_name']; ?></div>
                                                    <small class="text-white-50"><?php echo date('d M Y', strtotime($row['dob'])); ?></small>
                                                </div>
                                            </div>
                                        </td>
                                        <td><?php echo $row['class_name']; ?></td>
                                        <td><?php echo $row['gender']; ?></td>
                                        <td>
                                            <div class="small"><?php echo $row['parent_name']; ?></div>
                                            <a href="tel:<?php echo $row['parent_phone']; ?>" class="text-white-50 text-decoration-none small">
                                                <i class="fas fa-phone me-1"></i> <?php echo $row['parent_phone']; ?>
                                            </a>
                                        </td>
                                        <td>
                                            <span class="badge <?php echo $status_color; ?>"><?php echo ucfirst($row['status']); ?></span>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="6" class="text-center py-5 text-white-50">No students found matching the criteria.</td></tr>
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