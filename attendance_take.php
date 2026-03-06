<?php
session_start();
include 'core/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php"); exit();
}

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'];
$page = 'attendance';

// Default Date = Today
$date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');
$class_id = isset($_GET['class_id']) ? $_GET['class_id'] : '';

// --- LOGIC 1: Fetch Classes based on Role ---
if ($user_role == 'admin' || $user_role == 'hr') {
    // Admin sees ALL classes
    $classes_sql = "SELECT * FROM classes ORDER BY class_name ASC";
} else {
    // Teacher sees ONLY assigned classes
    $classes_sql = "SELECT * FROM classes WHERE class_teacher_id = $user_id ORDER BY class_name ASC";
}
$classes = $conn->query($classes_sql);

// --- LOGIC 2: Fetch Students & Security Check ---
$students = null;
$existing_data = []; 
$error_msg = "";

if (!empty($class_id)) {
    
    // SECURITY CHECK: Is this teacher allowed to view this class?
    if ($user_role == 'teacher') {
        $check_perm = $conn->query("SELECT id FROM classes WHERE id = $class_id AND class_teacher_id = $user_id");
        if ($check_perm->num_rows == 0) {
            // Stop process if teacher tries to access unassigned class
            $error_msg = "Access Denied: You are not the teacher of this class.";
            $class_id = ''; // Reset class_id
        }
    }

    // If no error, proceed to fetch students
    if (empty($error_msg)) {
        $class_info = $conn->query("SELECT * FROM classes WHERE id = $class_id")->fetch_assoc();
        
        if ($class_info['type'] == 'Main') {
            $sql = "SELECT * FROM students WHERE class_id = $class_id AND status = 'active' ORDER BY full_name ASC";
        } else {
            $sql = "SELECT s.* FROM students s 
                    JOIN student_courses sc ON s.id = sc.student_id 
                    WHERE sc.class_id = $class_id AND s.status = 'active' 
                    ORDER BY s.full_name ASC";
        }
        $students = $conn->query($sql);

        // Check existing records
        $att_check = $conn->query("SELECT student_id, status, remarks FROM attendance WHERE date = '$date' AND class_id = $class_id");
        while($row = $att_check->fetch_assoc()){
            $existing_data[$row['student_id']] = $row;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Take Attendance - School ERP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <style>
        /* PREMIUM DARK TABLE STYLES */
        .card-custom {
            background: rgba(21, 46, 53, 0.6);
            backdrop-filter: blur(15px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 15px;
            overflow: hidden;
        }
        .table-premium { width: 100%; margin-bottom: 0; color: #fff; vertical-align: middle; }
        .table-premium thead th {
            background: rgba(0, 210, 211, 0.15); color: #00d2d3;
            font-weight: 600; text-transform: uppercase; letter-spacing: 1px;
            border-bottom: 1px solid rgba(0, 210, 211, 0.3); padding: 15px;
        }
        .table-premium tbody tr { background: transparent; border-bottom: 1px solid rgba(255, 255, 255, 0.05); transition: all 0.3s ease; }
        .table-premium tbody tr:hover { background: rgba(255, 255, 255, 0.05); }
        .table-premium td { padding: 12px 15px; }

        /* Buttons & Inputs */
        .btn-check:checked + .btn-outline-success { background-color: #00b894; color: #fff; border-color: #00b894; }
        .btn-check:checked + .btn-outline-warning { background-color: #fdcb6e; color: #000; border-color: #fdcb6e; }
        .btn-check:checked + .btn-outline-danger { background-color: #d63031; color: #fff; border-color: #d63031; }
        .btn-check:checked + .btn-outline-primary { background-color: #0984e3; color: #fff; border-color: #0984e3; }
        .btn-group .btn { margin: 0 2px; padding: 5px 12px; font-weight: bold; }
        .form-control-dark { background-color: rgba(0, 0, 0, 0.3); border: 1px solid rgba(255, 255, 255, 0.1); color: #fff; }
        .form-control-dark:focus { background-color: rgba(0, 0, 0, 0.5); border-color: #00d2d3; color: #fff; box-shadow: none; }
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
                        <h3 class="fw-bold text-white">Take Attendance</h3>
                        <p class="text-white-50">Mark attendance for <span class="text-info"><?php echo $user_role == 'admin' ? 'All Classes' : 'Your Assigned Classes'; ?></span></p>
                    </div>
                    <a href="attendance.php" class="btn btn-outline-info">
                        <i class="fas fa-list-ul me-2"></i> View Report
                    </a>
                </div>

                <?php if(!empty($error_msg)): ?>
                    <div class="alert alert-danger border-danger text-center mb-4">
                        <i class="fas fa-lock me-2"></i> <?php echo $error_msg; ?>
                    </div>
                <?php endif; ?>

                <div class="card bg-dark border-secondary mb-4 shadow-lg">
                    <div class="card-body p-4">
                        <form method="GET" class="row g-3 align-items-end">
                            <div class="col-md-5">
                                <label class="text-info small fw-bold mb-2">SELECT YOUR CLASS</label>
                                <select name="class_id" class="form-select bg-dark text-white border-secondary py-2" onchange="this.form.submit()">
                                    <option value="">-- Choose Class --</option>
                                    <?php 
                                        if($classes->num_rows > 0){
                                            $classes->data_seek(0);
                                            while($c = $classes->fetch_assoc()){
                                                $sel = ($class_id == $c['id']) ? 'selected' : '';
                                                echo "<option value='".$c['id']."' $sel>".$c['class_name']." (".$c['section'].")</option>";
                                            }
                                        } else {
                                            echo "<option value='' disabled>No classes assigned to you</option>";
                                        }
                                    ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="text-info small fw-bold mb-2">DATE</label>
                                <input type="date" name="date" class="form-control bg-dark text-white border-secondary py-2" value="<?php echo $date; ?>" onchange="this.form.submit()">
                            </div>
                        </form>
                    </div>
                </div>

                <?php if (!empty($class_id) && $students && $students->num_rows > 0): ?>
                    
                    <form action="action/attendance_action.php" method="POST">
                        <input type="hidden" name="class_id" value="<?php echo $class_id; ?>">
                        <input type="hidden" name="date" value="<?php echo $date; ?>">

                        <div class="card-custom">
                            <div class="p-3 d-flex justify-content-between align-items-center border-bottom border-secondary bg-dark bg-opacity-50">
                                <h5 class="text-white mb-0"><i class="fas fa-users me-2 text-warning"></i> Student List</h5>
                                <div>
                                    <span class="text-white-50 small me-2">Quick Actions:</span>
                                    <button type="button" class="btn btn-sm btn-success me-2 fw-bold" onclick="markAll('present')">All Present</button>
                                    <button type="button" class="btn btn-sm btn-danger fw-bold" onclick="markAll('absent')">All Absent</button>
                                </div>
                            </div>
                            
                            <div class="table-responsive">
                                <table class="table table-premium">
                                    <thead>
                                        <tr>
                                            <th>Student Name</th>
                                            <th>ID / Roll No</th>
                                            <th class="text-center" style="width: 250px;">Status</th>
                                            <th>Remarks</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while($std = $students->fetch_assoc()): 
                                            $sid = $std['id'];
                                            $status = isset($existing_data[$sid]) ? $existing_data[$sid]['status'] : 'present'; 
                                            $remark = isset($existing_data[$sid]) ? $existing_data[$sid]['remarks'] : '';
                                        ?>
                                        <tr>
                                            <td>
                                                <input type="hidden" name="students[<?php echo $sid; ?>][id]" value="<?php echo $sid; ?>">
                                                <div class="d-flex align-items-center">
                                                    <img src="<?php echo !empty($std['photo']) ? $std['photo'] : 'assets/img/default_student.png'; ?>" class="rounded-circle me-3" style="width: 35px; height: 35px; border: 1px solid #00d2d3; object-fit: cover;">
                                                    <div class="fw-bold"><?php echo $std['full_name']; ?></div>
                                                </div>
                                            </td>
                                            <td class="text-info fw-bold font-monospace"><?php echo $std['admission_no']; ?></td>
                                            <td class="text-center">
                                                <div class="btn-group" role="group">
                                                    <input type="radio" class="btn-check status-present" name="students[<?php echo $sid; ?>][status]" id="p_<?php echo $sid; ?>" value="present" <?php echo ($status=='present')?'checked':''; ?>>
                                                    <label class="btn btn-outline-success btn-sm" for="p_<?php echo $sid; ?>">P</label>

                                                    <input type="radio" class="btn-check status-late" name="students[<?php echo $sid; ?>][status]" id="l_<?php echo $sid; ?>" value="late" <?php echo ($status=='late')?'checked':''; ?>>
                                                    <label class="btn btn-outline-warning btn-sm" for="l_<?php echo $sid; ?>">L</label>

                                                    <input type="radio" class="btn-check status-absent" name="students[<?php echo $sid; ?>][status]" id="a_<?php echo $sid; ?>" value="absent" <?php echo ($status=='absent')?'checked':''; ?>>
                                                    <label class="btn btn-outline-danger btn-sm" for="a_<?php echo $sid; ?>">A</label>

                                                    <input type="radio" class="btn-check status-leave" name="students[<?php echo $sid; ?>][status]" id="le_<?php echo $sid; ?>" value="leave" <?php echo ($status=='leave')?'checked':''; ?>>
                                                    <label class="btn btn-outline-primary btn-sm" for="le_<?php echo $sid; ?>">Leave</label>
                                                </div>
                                            </td>
                                            <td>
                                                <input type="text" name="students[<?php echo $sid; ?>][remark]" class="form-control form-control-sm form-control-dark" placeholder="Optional note..." value="<?php echo $remark; ?>">
                                            </td>
                                        </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                            
                            <div class="p-3 border-top border-secondary text-end bg-dark bg-opacity-50">
                                <button type="submit" name="save_attendance" class="btn btn-login-premium shadow fw-bold px-5" style="background: #00d2d3; color: #000;">
                                    <i class="fas fa-save me-2"></i> SAVE ATTENDANCE
                                </button>
                            </div>
                        </div>
                    </form>

                <?php elseif(!empty($class_id) && empty($error_msg)): ?>
                    <div class="alert alert-warning text-center mt-5 p-4" style="background: rgba(255, 193, 7, 0.1); border: 1px solid #ffc107; color: #ffc107;">
                        <i class="fas fa-exclamation-triangle fa-2x mb-3"></i><br>
                        <h5>No students found in this class.</h5>
                    </div>
                <?php endif; ?>

            </div>
            
            <?php include 'includes/footer.php'; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById('sidebarCollapse').addEventListener('click', function () {
            document.getElementById('sidebar').classList.toggle('active');
        });

        function markAll(status) {
            var radios = document.querySelectorAll('.status-' + status);
            radios.forEach(function(radio) {
                radio.checked = true;
            });
        }
    </script>
</body>
</html>