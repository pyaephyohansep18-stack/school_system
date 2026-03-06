<?php
session_start();
include 'core/db.php';

// Check Permissions
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'teacher') { header("Location: index.php"); exit(); }
if (!isset($_GET['class_id'])) { header("Location: teacher_portal.php?tab=academic"); exit(); }

$teacher_id = $_SESSION['user_id'];
$class_id = intval($_GET['class_id']);
$date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');

// Verify Class Ownership
$check = $conn->query("SELECT * FROM classes WHERE id = $class_id AND class_teacher_id = $teacher_id");
if($check->num_rows == 0) { die("Access Denied: Not your class."); }
$class = $check->fetch_assoc();

// --- FETCH STUDENTS ---
if ($class['type'] == 'Main') {
    $sql = "SELECT id, full_name, photo, admission_no FROM students WHERE class_id = $class_id AND status = 'active' ORDER BY full_name ASC";
} else {
    $sql = "SELECT s.id, s.full_name, s.photo, s.admission_no FROM students s JOIN student_courses sc ON s.id = sc.student_id WHERE sc.class_id = $class_id AND s.status = 'active' ORDER BY full_name ASC";
}
$students = $conn->query($sql);

// Check existing data
$existing = [];
$att_q = $conn->query("SELECT student_id, status FROM attendance WHERE class_id = $class_id AND date = '$date'");
while($r = $att_q->fetch_assoc()) { $existing[$r['student_id']] = $r['status']; }

// --- SAVE LOGIC ---
if (isset($_POST['save'])) {
    $statuses = $_POST['status'];
    $conn->query("DELETE FROM attendance WHERE class_id = $class_id AND date = '$date'");
    $stmt = $conn->prepare("INSERT INTO attendance (student_id, class_id, date, status, check_in_time) VALUES (?, ?, ?, ?, NOW())");
    foreach($statuses as $sid => $val) {
        $stmt->bind_param("iiss", $sid, $class_id, $date, $val);
        $stmt->execute();
    }
    $_SESSION['success'] = "Attendance Saved!";
    header("Location: teacher_portal.php?tab=academic"); exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Mark Attendance</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background: #0f172a; color: #fff; font-family: 'Segoe UI', sans-serif; padding-bottom: 80px; }
        .glass-header { position: sticky; top: 0; z-index: 1000; background: rgba(15,23,42,0.95); backdrop-filter: blur(10px); padding: 15px; border-bottom: 1px solid rgba(255,255,255,0.1); display: flex; align-items: center; justify-content: space-between; }
        
        /* Mobile Card Style */
        .std-card { background: rgba(30,41,59,0.7); border: 1px solid rgba(255,255,255,0.08); border-radius: 15px; padding: 15px; margin-bottom: 15px; display: flex; flex-direction: column; gap: 10px; }
        .std-info { display: flex; align-items: center; gap: 15px; }
        .std-img { width: 50px; height: 50px; border-radius: 50%; object-fit: cover; border: 2px solid #00d2d3; }
        
        /* Big Buttons for Mobile */
        .btn-group-custom { display: flex; width: 100%; border-radius: 10px; overflow: hidden; border: 1px solid rgba(255,255,255,0.2); }
        .btn-option { flex: 1; padding: 12px; border: none; background: rgba(255,255,255,0.05); color: #ccc; font-weight: bold; font-size: 0.9rem; border-right: 1px solid rgba(255,255,255,0.1); transition: 0.2s; }
        .btn-option:last-child { border-right: none; }
        
        /* Active States */
        .btn-check:checked + .btn-option.present { background: #10b981; color: white; }
        .btn-check:checked + .btn-option.late { background: #f59e0b; color: black; }
        .btn-check:checked + .btn-option.absent { background: #ef4444; color: white; }
        .btn-check:checked + .btn-option.leave { background: #3b82f6; color: white; }
        
        .floating-save { position: fixed; bottom: 20px; left: 20px; right: 20px; z-index: 1000; }
        .save-btn { width: 100%; padding: 15px; border-radius: 50px; background: #00d2d3; color: #000; font-weight: bold; font-size: 1.1rem; border: none; box-shadow: 0 10px 25px rgba(0,210,211,0.3); }
    </style>
</head>
<body>

    <div class="glass-header">
        <a href="teacher_portal.php?tab=academic" class="text-white text-decoration-none"><i class="fas fa-arrow-left fa-lg"></i></a>
        <div class="text-center">
            <h6 class="m-0 fw-bold"><?php echo $class['class_name']; ?></h6>
            <small class="text-white-50"><?php echo date('d M Y', strtotime($date)); ?></small>
        </div>
        <div style="width: 24px;"></div> </div>

    <form method="POST">
        <div class="container mt-3">
            <?php if($students->num_rows > 0): ?>
                <?php while($s = $students->fetch_assoc()): 
                    $sid = $s['id'];
                    $st = isset($existing[$sid]) ? $existing[$sid] : 'present'; // Default Present
                ?>
                <div class="std-card">
                    <div class="std-info">
                        <img src="<?php echo !empty($s['photo'])?$s['photo']:'assets/img/default_student.png'; ?>" class="std-img">
                        <div>
                            <div class="fw-bold"><?php echo $s['full_name']; ?></div>
                            <small class="text-white-50"><?php echo $s['admission_no']; ?></small>
                        </div>
                    </div>
                    
                    <div class="btn-group-custom">
                        <input type="radio" class="btn-check" name="status[<?php echo $sid; ?>]" value="present" id="p_<?php echo $sid; ?>" <?php if($st=='present') echo 'checked'; ?>>
                        <label class="btn-option present" for="p_<?php echo $sid; ?>">P</label>

                        <input type="radio" class="btn-check" name="status[<?php echo $sid; ?>]" value="late" id="l_<?php echo $sid; ?>" <?php if($st=='late') echo 'checked'; ?>>
                        <label class="btn-option late" for="l_<?php echo $sid; ?>">L</label>

                        <input type="radio" class="btn-check" name="status[<?php echo $sid; ?>]" value="absent" id="a_<?php echo $sid; ?>" <?php if($st=='absent') echo 'checked'; ?>>
                        <label class="btn-option absent" for="a_<?php echo $sid; ?>">A</label>

                        <input type="radio" class="btn-check" name="status[<?php echo $sid; ?>]" value="leave" id="le_<?php echo $sid; ?>" <?php if($st=='leave') echo 'checked'; ?>>
                        <label class="btn-option leave" for="le_<?php echo $sid; ?>">Leave</label>
                    </div>
                </div>
                <?php endwhile; ?>
                
                <div class="floating-save">
                    <button type="submit" name="save" class="save-btn">
                        <i class="fas fa-check-circle me-2"></i> Save Attendance
                    </button>
                </div>

            <?php else: ?>
                <div class="text-center text-white-50 mt-5">No students found in this class.</div>
            <?php endif; ?>
        </div>
    </form>

</body>
</html>