<?php
session_start();
include 'core/db.php';

// 1. ACCESS CONTROL
// Admin, Manager, Teacher, HR ဝင်ကြည့်ခွင့်ရှိသည်
$allowed_roles = ['admin', 'manager', 'teacher', 'hr'];
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], $allowed_roles)) {
    header("Location: index.php");
    exit();
}

$page = 'report_attendance';

// 2. FILTER LOGIC
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-d');
$end_date   = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');
$class_id   = isset($_GET['class_id']) ? $_GET['class_id'] : 'all';
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';

// Build Query
$sql = "SELECT a.*, s.full_name, s.admission_no, c.class_name, s.photo 
        FROM attendance a 
        JOIN students s ON a.student_id = s.id 
        LEFT JOIN classes c ON s.class_id = c.id 
        WHERE a.date BETWEEN '$start_date' AND '$end_date'";

if ($class_id != 'all') {
    $sql .= " AND s.class_id = '$class_id'";
}
if ($status_filter != 'all') {
    $sql .= " AND a.status = '$status_filter'";
}

$sql .= " ORDER BY a.date DESC, c.class_name ASC, s.full_name ASC";
$result = $conn->query($sql);

// 3. CSV EXPORT
if (isset($_GET['export']) && $_GET['export'] == 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=Attendance_Report_' . date('Ymd') . '.csv');
    
    $output = fopen('php://output', 'w');
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF)); // BOM for Excel
    
    fputcsv($output, ['Date', 'Admission No', 'Student Name', 'Class', 'Time In', 'Status']);
    
    while ($row = $result->fetch_assoc()) {
        fputcsv($output, [
            $row['date'],
            $row['admission_no'],
            $row['full_name'],
            $row['class_name'],
            date('h:i A', strtotime($row['check_in_time'])),
            ucfirst($row['status'])
        ]);
    }
    fclose($output);
    exit();
}

// Fetch Classes for Dropdown
$classes = $conn->query("SELECT * FROM classes ORDER BY class_name ASC");

// Calculate Stats (For Display)
$total_present = 0;
$total_late = 0;
$total_absent = 0;
// We will count inside the loop or use separate query. 
// For efficiency in display loop, we'll just count as we display or use SQL count if needed.
// Let's use a separate summary query for accurate stats based on filters.
$stats_sql = "SELECT 
                COUNT(CASE WHEN a.status='present' THEN 1 END) as present,
                COUNT(CASE WHEN a.status='late' THEN 1 END) as late,
                COUNT(CASE WHEN a.status='absent' THEN 1 END) as absent
              FROM attendance a 
              JOIN students s ON a.student_id = s.id 
              WHERE a.date BETWEEN '$start_date' AND '$end_date'";
if ($class_id != 'all') $stats_sql .= " AND s.class_id = '$class_id'";
$stats = $conn->query($stats_sql)->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Attendance Report</title>
    <link href="assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/vendor/fontawesome/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    
    <style>
        .table-glass { background: rgba(255,255,255,0.05); backdrop-filter: blur(10px); color: #fff; }
        .table-glass th { background: rgba(255,255,255,0.1); color: #00d2d3; border-bottom: 2px solid rgba(255,255,255,0.1); }
        .table-glass td { border-bottom: 1px solid rgba(255,255,255,0.05); vertical-align: middle; }
        
        .stat-card-mini {
            background: rgba(30, 41, 59, 0.7); border: 1px solid rgba(255,255,255,0.1);
            border-radius: 12px; padding: 15px; text-align: center; color: white;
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
                    <h4>Attendance Report</h4>
                    <p><?php echo date('d M Y', strtotime($start_date)); ?> - <?php echo date('d M Y', strtotime($end_date)); ?></p>
                </div>

                <div class="d-flex justify-content-between align-items-center mb-4 no-print">
                    <div>
                        <h3 class="fw-bold text-white mb-0"><i class="fas fa-calendar-check me-2 text-info"></i> Attendance Report</h3>
                        <p class="text-white-50 small mb-0">Student Check-in Logs</p>
                    </div>
                    <div>
                        <button onclick="window.print()" class="btn btn-outline-light me-2">
                            <i class="fas fa-print me-2"></i> Print
                        </button>
                        <a href="?export=csv&start_date=<?php echo $start_date; ?>&end_date=<?php echo $end_date; ?>&class_id=<?php echo $class_id; ?>&status=<?php echo $status_filter; ?>" class="btn btn-success fw-bold">
                            <i class="fas fa-file-csv me-2"></i> CSV
                        </a>
                    </div>
                </div>

                <div class="row g-3 mb-4 no-print">
                    <div class="col-md-4">
                        <div class="stat-card-mini border-success">
                            <h3 class="mb-0 fw-bold text-success"><?php echo $stats['present']; ?></h3>
                            <small class="text-white-50">Present</small>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stat-card-mini border-warning">
                            <h3 class="mb-0 fw-bold text-warning"><?php echo $stats['late']; ?></h3>
                            <small class="text-white-50">Late</small>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stat-card-mini border-danger">
                            <h3 class="mb-0 fw-bold text-danger"><?php echo $stats['absent']; ?></h3>
                            <small class="text-white-50">Absent</small>
                        </div>
                    </div>
                </div>

                <div class="card bg-dark border-secondary mb-4 no-print">
                    <div class="card-body p-3">
                        <form method="GET" class="row g-3 align-items-end">
                            <div class="col-md-2">
                                <label class="text-white-50 small mb-1">Start Date</label>
                                <input type="date" name="start_date" class="form-control bg-secondary text-white border-0" value="<?php echo $start_date; ?>">
                            </div>
                            <div class="col-md-2">
                                <label class="text-white-50 small mb-1">End Date</label>
                                <input type="date" name="end_date" class="form-control bg-secondary text-white border-0" value="<?php echo $end_date; ?>">
                            </div>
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
                                    <option value="all">All Status</option>
                                    <option value="present" <?php echo ($status_filter == 'present') ? 'selected' : ''; ?>>Present</option>
                                    <option value="late" <?php echo ($status_filter == 'late') ? 'selected' : ''; ?>>Late</option>
                                    <option value="absent" <?php echo ($status_filter == 'absent') ? 'selected' : ''; ?>>Absent</option>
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
                                    <th>Date</th>
                                    <th>Student</th>
                                    <th>Class</th>
                                    <th>Time In</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if($result->num_rows > 0): ?>
                                    <?php while($row = $result->fetch_assoc()): 
                                        $status_color = 'bg-secondary';
                                        if($row['status'] == 'present') $status_color = 'bg-success';
                                        if($row['status'] == 'late') $status_color = 'bg-warning text-dark';
                                        if($row['status'] == 'absent') $status_color = 'bg-danger';
                                    ?>
                                    <tr>
                                        <td><?php echo date('d M Y', strtotime($row['date'])); ?></td>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <img src="<?php echo !empty($row['photo']) ? $row['photo'] : 'assets/img/default_student.png'; ?>" class="rounded-circle me-2" width="30" height="30" style="object-fit:cover;">
                                                <div>
                                                    <div class="fw-bold"><?php echo $row['full_name']; ?></div>
                                                    <small class="text-white-50"><?php echo $row['admission_no']; ?></small>
                                                </div>
                                            </div>
                                        </td>
                                        <td><span class="badge bg-dark border border-secondary"><?php echo $row['class_name']; ?></span></td>
                                        <td>
                                            <?php 
                                            if($row['check_in_time']) echo date('h:i A', strtotime($row['check_in_time'])); 
                                            else echo '-';
                                            ?>
                                        </td>
                                        <td><span class="badge <?php echo $status_color; ?>"><?php echo ucfirst($row['status']); ?></span></td>
                                    </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="5" class="text-center py-4 text-white-50">No attendance records found.</td></tr>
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