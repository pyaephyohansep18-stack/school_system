<?php
session_start();
include 'core/db.php';

// Check Permission (Only Admin, HR, Manager, Teacher allowed)
if (!isset($_SESSION['user_id']) || in_array($_SESSION['role'], ['student', 'parent'])) {
    header("Location: dashboard.php"); exit();
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];
$page = 'leave_management';

// --- 1. TEACHER LOGIC (Fetch Student Leaves) ---
$student_leaves = [];
if ($role == 'teacher' || $role == 'admin') {
    // Find Class assigned to this Teacher
    $class_q = $conn->query("SELECT id, class_name FROM classes WHERE class_teacher_id = $user_id");
    
    // Admin sees all student leaves, Teacher sees only their class
    if ($role == 'admin') {
        $sql = "SELECT lr.*, s.full_name, s.admission_no, c.class_name 
                FROM leave_requests lr 
                JOIN students s ON lr.student_id = s.id 
                JOIN classes c ON s.class_id = c.id 
                ORDER BY lr.created_at DESC";
    } elseif ($class_q->num_rows > 0) {
        $class_id = $class_q->fetch_assoc()['id'];
        $sql = "SELECT lr.*, s.full_name, s.admission_no, c.class_name 
                FROM leave_requests lr 
                JOIN students s ON lr.student_id = s.id 
                JOIN classes c ON s.class_id = c.id 
                WHERE s.class_id = $class_id 
                ORDER BY lr.created_at DESC";
    } else {
        $sql = ""; // No class assigned
    }

    if(!empty($sql)) {
        $res = $conn->query($sql);
        while($row = $res->fetch_assoc()) {
            $student_leaves[] = $row;
        }
    }
}

// --- 2. MANAGER & HR LOGIC (Fetch Staff Leaves) ---
$staff_leaves = [];
if ($role == 'manager' || $role == 'hr' || $role == 'admin') {
    $sql = "SELECT lr.*, u.full_name, u.designation, u.avatar 
            FROM leave_requests lr 
            JOIN users u ON lr.user_id = u.id 
            WHERE lr.student_id IS NULL "; // Ensure it's staff leave

    // Filter by Workflow
    if ($role == 'manager') {
        // Manager sees Pending requests
        $sql .= " AND lr.manager_status = 'Pending'"; 
    } elseif ($role == 'hr') {
        // HR sees Approved by Manager (or auto-approved ones)
        $sql .= " AND lr.manager_status = 'Approved' AND lr.hr_status = 'Pending'";
    }
    // Admin sees everything
    
    $sql .= " ORDER BY lr.created_at DESC";
    
    $res = $conn->query($sql);
    while($row = $res->fetch_assoc()) {
        $staff_leaves[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Leave Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
</head>
<body>
    <div class="wrapper">
        <?php include 'includes/sidebar.php'; ?>

        <div id="content">
            <?php include 'includes/header.php'; ?>

            <div class="container-fluid">
                <div class="row mb-4">
                    <div class="col-12">
                        <h3 class="text-white fw-bold"><i class="fas fa-tasks me-2"></i> Leave Management</h3>
                        <p class="text-white-50">Review and approve leave requests.</p>
                    </div>
                </div>

                <ul class="nav nav-pills mb-4" id="leaveTabs" role="tablist">
                    <?php if($role == 'teacher' || $role == 'admin'): ?>
                    <li class="nav-item">
                        <button class="nav-link active fw-bold" id="tab-student-btn" data-bs-toggle="pill" data-bs-target="#tab-student">
                            <i class="fas fa-user-graduate me-2"></i> Student Requests
                            <?php if(count($student_leaves) > 0): ?>
                                <span class="badge bg-danger ms-2"><?php echo count($student_leaves); ?></span>
                            <?php endif; ?>
                        </button>
                    </li>
                    <?php endif; ?>

                    <?php if($role == 'manager' || $role == 'hr' || $role == 'admin'): ?>
                    <li class="nav-item">
                        <button class="nav-link <?php echo ($role!='teacher')?'active':''; ?> fw-bold" id="tab-staff-btn" data-bs-toggle="pill" data-bs-target="#tab-staff">
                            <i class="fas fa-briefcase me-2"></i> Staff Requests
                            <?php if(count($staff_leaves) > 0): ?>
                                <span class="badge bg-danger ms-2"><?php echo count($staff_leaves); ?></span>
                            <?php endif; ?>
                        </button>
                    </li>
                    <?php endif; ?>
                </ul>

                <div class="tab-content">
                    
                    <?php if($role == 'teacher' || $role == 'admin'): ?>
                    <div class="tab-pane fade show active" id="tab-student">
                        <div class="card-custom p-0">
                            <div class="table-responsive">
                                <table class="table table-glass mb-0 align-middle">
                                    <thead>
                                        <tr>
                                            <th>Student</th>
                                            <th>Date & Type</th>
                                            <th>Reason</th>
                                            <th>Proof</th>
                                            <th>Status</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if(count($student_leaves) > 0): foreach($student_leaves as $lv): ?>
                                        <tr>
                                            <td>
                                                <div class="fw-bold text-white"><?php echo $lv['full_name']; ?></div>
                                                <small class="text-white-50"><?php echo $lv['admission_no']; ?></small>
                                            </td>
                                            <td>
                                                <span class="d-block text-info"><?php echo $lv['leave_type']; ?></span>
                                                <small class="text-white-50">
                                                    <?php echo date('d M', strtotime($lv['start_date'])); ?> - <?php echo date('d M', strtotime($lv['end_date'])); ?>
                                                </small>
                                            </td>
                                            <td>
                                                <span class="text-white small fst-italic">"<?php echo substr($lv['reason'], 0, 50); ?>..."</span>
                                            </td>
                                            <td>
                                                <?php if($lv['attachment']): ?>
                                                    <a href="<?php echo $lv['attachment']; ?>" target="_blank" class="btn btn-sm btn-outline-light"><i class="fas fa-paperclip"></i></a>
                                                <?php else: ?> - <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php 
                                                    $st = $lv['teacher_status'];
                                                    $badge = ($st=='Approved')?'bg-success':(($st=='Rejected')?'bg-danger':'bg-warning text-dark');
                                                ?>
                                                <span class="badge <?php echo $badge; ?>"><?php echo $st; ?></span>
                                            </td>
                                            <td>
                                                <?php if($lv['teacher_status'] == 'Pending'): ?>
                                                    <a href="action/leave_action.php?action=approve&id=<?php echo $lv['id']; ?>&by=teacher" class="btn btn-success btn-sm rounded-circle"><i class="fas fa-check"></i></a>
                                                    <a href="action/leave_action.php?action=reject&id=<?php echo $lv['id']; ?>&by=teacher" class="btn btn-danger btn-sm rounded-circle"><i class="fas fa-times"></i></a>
                                                <?php else: ?>
                                                    <i class="fas fa-check-double text-white-50"></i>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <?php endforeach; else: ?>
                                            <tr><td colspan="6" class="text-center py-5 text-white-50">No pending student requests.</td></tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <?php if($role == 'manager' || $role == 'hr' || $role == 'admin'): ?>
                    <div class="tab-pane fade <?php echo ($role!='teacher')?'show active':''; ?>" id="tab-staff">
                        <div class="card-custom p-0">
                            <div class="table-responsive">
                                <table class="table table-glass mb-0 align-middle">
                                    <thead>
                                        <tr>
                                            <th>Staff</th>
                                            <th>Leave Details</th>
                                            <th>Workflow</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if(count($staff_leaves) > 0): foreach($staff_leaves as $sl): ?>
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <img src="<?php echo $sl['avatar'] ?? 'assets/img/default_user.png'; ?>" class="avatar-circle me-2" style="width:35px;height:35px;">
                                                    <div>
                                                        <div class="fw-bold text-white"><?php echo $sl['full_name']; ?></div>
                                                        <small class="text-white-50"><?php echo $sl['designation']; ?></small>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge bg-info text-dark mb-1"><?php echo $sl['leave_type']; ?></span><br>
                                                <small class="text-white">
                                                    <i class="far fa-calendar me-1"></i> <?php echo date('d M', strtotime($sl['start_date'])); ?> - <?php echo date('d M', strtotime($sl['end_date'])); ?>
                                                </small>
                                                <div class="mt-1 small text-white-50 fst-italic">Reason: <?php echo $sl['reason']; ?></div>
                                            </td>
                                            <td>
                                                <div class="d-flex align-items-center gap-2 small">
                                                    <span class="badge <?php echo ($sl['manager_status']=='Approved')?'bg-success':'bg-warning text-dark'; ?>">
                                                        Manager: <?php echo $sl['manager_status']; ?>
                                                    </span>
                                                    <i class="fas fa-arrow-right text-white-50"></i>
                                                    <span class="badge <?php echo ($sl['hr_status']=='Approved')?'bg-success':(($sl['hr_status']=='Rejected')?'bg-danger':'bg-secondary'); ?>">
                                                        HR: <?php echo $sl['hr_status']; ?>
                                                    </span>
                                                </div>
                                            </td>
                                            <td>
                                                <?php 
                                                    // Determine who is acting
                                                    $actor = ($role == 'manager') ? 'manager' : 'hr';
                                                    $can_act = false;

                                                    if ($role == 'manager' && $sl['manager_status'] == 'Pending') $can_act = true;
                                                    if ($role == 'hr' && $sl['manager_status'] == 'Approved' && $sl['hr_status'] == 'Pending') $can_act = true;
                                                    if ($role == 'admin') $can_act = true; 
                                                ?>

                                                <?php if($can_act): ?>
                                                    <a href="action/leave_action.php?action=approve&id=<?php echo $sl['id']; ?>&by=<?php echo $actor; ?>" class="btn btn-success btn-sm fw-bold px-3 shadow">Approve</a>
                                                    <a href="action/leave_action.php?action=reject&id=<?php echo $sl['id']; ?>&by=<?php echo $actor; ?>" class="btn btn-outline-danger btn-sm fw-bold px-3">Reject</a>
                                                <?php else: ?>
                                                    <span class="text-white-50 small"><i class="fas fa-check"></i> Processed</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <?php endforeach; else: ?>
                                            <tr><td colspan="4" class="text-center py-5 text-white-50">No requests requiring your attention.</td></tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                </div>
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
        <?php if(isset($_SESSION['success'])): ?>
            Swal.fire({
                icon: 'success', title: 'Done!', text: '<?php echo $_SESSION['success']; ?>',
                background: '#152e35', color: '#fff', timer: 1500, showConfirmButton: false
            });
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>
    </script>
</body>
</html>