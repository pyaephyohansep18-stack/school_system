<?php
session_start();
include 'core/db.php';

if (!isset($_GET['exam_id'])) { header("Location: exams.php"); exit(); }
$exam_id = $_GET['exam_id'];

// --- (A) Assign Class Logic (For Legacy Data) ---
if (isset($_POST['assign_class'])) {
    $cid = $_POST['class_id'];
    $conn->query("UPDATE exams SET class_id = $cid WHERE id = $exam_id");
    header("Location: exam_details.php?exam_id=$exam_id");
    exit();
}

// --- (B) Get Info ---
$sql = "SELECT e.*, c.class_name, c.section FROM exams e LEFT JOIN classes c ON e.class_id = c.id WHERE e.id = $exam_id";
$exam = $conn->query($sql)->fetch_assoc();

if (!$exam['class_id']) {
    // ... (Class Selection Code - Same as before) ...
    $classes = $conn->query("SELECT * FROM classes ORDER BY class_name ASC");
    echo '<!DOCTYPE html><html lang="en"><head><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"><style>body{background:#0f172a;color:#fff;display:flex;justify-content:center;align-items:center;height:100vh;}</style></head><body><div class="card bg-dark text-white border-secondary p-4"><h5 class="text-warning">⚠️ Class Assignment Required</h5><form method="POST"><select name="class_id" class="form-select my-3" required><option value="">-- Select Class --</option>';
    while($c = $classes->fetch_assoc()){ echo "<option value='".$c['id']."'>".$c['class_name']."</option>"; }
    echo '</select><button type="submit" name="assign_class" class="btn btn-info w-100">Assign</button></form></div></body></html>';
    exit();
}

// --- (C) Fetch Subjects & Schedule ---
$class_id = $exam['class_id'];
$subjects_list = [];
$has_schedule = false; // Schedule ရှိ/မရှိ စစ်မယ်

$sql_sub = "SELECT cs.subject_id, s.subject_name, es.exam_date, es.start_time, es.end_time
        FROM class_subjects cs
        JOIN subjects s ON cs.subject_id = s.id
        LEFT JOIN exam_schedules es ON (es.class_id = cs.class_id AND es.subject_id = cs.subject_id AND es.exam_id = $exam_id)
        WHERE cs.class_id = $class_id
        ORDER BY es.exam_date ASC, es.start_time ASC"; // Date နဲ့ အရင်စီမယ်

$res = $conn->query($sql_sub);
while($row = $res->fetch_assoc()){
    $subjects_list[] = $row;
    if(!empty($row['exam_date'])) $has_schedule = true;
}

// Check Mode: Edit Mode လား View Mode လား
// URL မှာ ?edit=true ပါရင် (သို့) Schedule လုံးဝမရှိသေးရင် Edit Mode ပြမယ်
$edit_mode = isset($_GET['edit']) || !$has_schedule;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo $exam['exam_name']; ?> - Schedule</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <style>
        body { background-color: #0f172a; color: #fff; }
        .glass-card {
            background: rgba(30, 41, 59, 0.7);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px; padding: 25px;
        }
        /* Time Table List Style */
        .time-table-row {
            border-left: 4px solid #00d2d3;
            background: rgba(255,255,255,0.03);
            margin-bottom: 10px;
            padding: 15px;
            border-radius: 0 8px 8px 0;
            transition: 0.3s;
        }
        .time-table-row:hover { transform: translateX(5px); background: rgba(255,255,255,0.08); }
        .date-box { 
            background: #1e293b; color: #00d2d3; 
            padding: 8px 15px; border-radius: 8px; 
            text-align: center; min-width: 80px; font-weight: bold;
        }
        .input-custom { background: rgba(0,0,0,0.3); border: 1px solid #475569; color: #fff; }
        .input-custom:focus { background: #1e293b; border-color: #00d2d3; color: #fff; }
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
                        <div class="d-flex align-items-center gap-2 mb-1">
                            <span class="badge bg-warning text-dark"><i class="fas fa-users me-1"></i> <?php echo $exam['class_name']; ?></span>
                            <?php if($has_schedule): ?>
                                <span class="badge bg-success"><i class="fas fa-check-circle me-1"></i> Scheduled</span>
                            <?php else: ?>
                                <span class="badge bg-danger"><i class="fas fa-exclamation-circle me-1"></i> Not Set</span>
                            <?php endif; ?>
                        </div>
                        <h3 class="fw-bold text-white mb-0"><?php echo $exam['exam_name']; ?></h3>
                    </div>

                    <div class="d-flex gap-2">
                        <?php if(!$edit_mode): ?>
                            <a href="exam_details.php?exam_id=<?php echo $exam_id; ?>&edit=true" class="btn btn-warning fw-bold text-dark">
                                <i class="fas fa-edit me-2"></i> Edit Schedule
                            </a>
                            
                            <?php if (date('Y-m-d') >= $exam['exam_date']): ?>
                                <a href="exam_marks.php?exam_id=<?php echo $exam_id; ?>" class="btn btn-info fw-bold text-dark"><i class="fas fa-pen-alt me-2"></i> Input Marks</a>
                            <?php else: ?>
                                <button class="btn btn-outline-secondary" disabled><i class="fas fa-lock me-2"></i> Marks (Locked)</button>
                            <?php endif; ?>

                        <?php else: ?>
                            <?php if($has_schedule): ?>
                                <a href="exam_details.php?exam_id=<?php echo $exam_id; ?>" class="btn btn-outline-light">Cancel Editing</a>
                            <?php endif; ?>
                        <?php endif; ?>
                        
                        <a href="exams.php" class="btn btn-dark border-secondary">Back</a>
                    </div>
                </div>

                <div class="glass-card">
                    
                    <?php if (!$edit_mode): ?>
                        <h5 class="text-info fw-bold mb-4"><i class="fas fa-list-alt me-2"></i> Time Table</h5>
                        
                        <div class="row">
                            <?php foreach($subjects_list as $sub): 
                                // Schedule မရှိတဲ့ ဘာသာရပ်တွေကို View Mode မှာ မပြဘူး (သို့) မှိန်ပြမယ်
                                if(empty($sub['exam_date'])) continue; 
                            ?>
                            <div class="col-md-6">
                                <div class="time-table-row d-flex align-items-center">
                                    <div class="date-box me-3 shadow-sm">
                                        <div style="font-size: 1.2rem;"><?php echo date('d', strtotime($sub['exam_date'])); ?></div>
                                        <div style="font-size: 0.8rem; text-transform: uppercase;"><?php echo date('M', strtotime($sub['exam_date'])); ?></div>
                                    </div>
                                    <div class="flex-grow-1">
                                        <h5 class="fw-bold text-white mb-1"><?php echo $sub['subject_name']; ?></h5>
                                        <div class="text-white-50 small">
                                            <i class="far fa-clock text-warning me-2"></i>
                                            <?php echo date('h:i A', strtotime($sub['start_time'])); ?> - <?php echo date('h:i A', strtotime($sub['end_time'])); ?>
                                        </div>
                                    </div>
                                    <div class="text-end">
                                        <small class="text-white-50"><?php echo date('l', strtotime($sub['exam_date'])); ?></small>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>

                    <?php else: ?>
                        <form action="action/exam_action.php" method="POST">
                            <input type="hidden" name="exam_id" value="<?php echo $exam_id; ?>">
                            <input type="hidden" name="class_id" value="<?php echo $class_id; ?>">
                            
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h5 class="text-warning fw-bold"><i class="fas fa-tools me-2"></i> Edit Schedule</h5>
                                <span class="text-white-50 small">Fill in dates & times for subjects</span>
                            </div>

                            <div class="table-responsive">
                                <table class="table table-dark table-hover align-middle" style="--bs-table-bg: transparent;">
                                    <thead>
                                        <tr class="text-info border-bottom border-secondary">
                                            <th width="30%">Subject</th>
                                            <th width="25%">Date</th>
                                            <th width="20%">Start Time</th>
                                            <th width="20%">End Time</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach($subjects_list as $index => $sub): ?>
                                            <input type="hidden" name="schedules[<?php echo $index; ?>][subject_id]" value="<?php echo $sub['subject_id']; ?>">
                                            <tr>
                                                <td class="fw-bold"><?php echo $sub['subject_name']; ?></td>
                                                <td><input type="date" name="schedules[<?php echo $index; ?>][date]" class="form-control input-custom" value="<?php echo $sub['exam_date']; ?>"></td>
                                                <td><input type="time" name="schedules[<?php echo $index; ?>][start]" class="form-control input-custom" value="<?php echo $sub['start_time']; ?>"></td>
                                                <td><input type="time" name="schedules[<?php echo $index; ?>][end]" class="form-control input-custom" value="<?php echo $sub['end_time']; ?>"></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            
                            <div class="mt-3 text-end">
                                <button type="submit" name="bulk_schedule_save" class="btn btn-success fw-bold px-4 py-2">
                                    <i class="fas fa-save me-2"></i> Save Changes
                                </button>
                            </div>
                        </form>
                    <?php endif; ?>

                </div>

            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        document.getElementById('sidebarCollapse').addEventListener('click', function () { document.getElementById('sidebar').classList.toggle('active'); });
        <?php if(isset($_SESSION['success'])): ?>
            Swal.fire({ icon: 'success', title: 'Saved!', text: '<?php echo $_SESSION['success']; ?>', background: '#152e35', color: '#fff', confirmButtonColor: '#00d2d3' });
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>
    </script>
</body>
</html>