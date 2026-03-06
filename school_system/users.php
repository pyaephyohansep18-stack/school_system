<?php
session_start();
include 'core/db.php';

// Check Login
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php"); exit();
}
$page = 'users';

// --- 1. SMART ID GENERATION LOGIC ---

// A. Logic for Full Time (Starts from 150 -> PRO-150)
$last_q = $conn->query("SELECT username FROM users WHERE username REGEXP '^(YM|PRO)-[0-9]+$' ORDER BY id DESC LIMIT 1");
$next_number = 150; 

if ($last_q->num_rows > 0) {
    $last_username = $last_q->fetch_assoc()['username'];
    if (preg_match('/-(\d+)$/', $last_username, $matches)) {
        $last_num = intval($matches[1]);
        if ($last_num >= 150) {
            $next_number = $last_num + 1;
        }
    }
}
$auto_staff_id = "PRO-" . str_pad($next_number, 3, "0", STR_PAD_LEFT);

// B. Logic for Part Time (Starts from 001 -> PT-001)
$last_pt = $conn->query("SELECT username FROM users WHERE username LIKE 'PT-%' ORDER BY id DESC LIMIT 1");
$next_pt_num = 1;

if ($last_pt->num_rows > 0) {
    $last_pt_user = $last_pt->fetch_assoc()['username'];
    if (preg_match('/PT-(\d+)$/', $last_pt_user, $matches)) {
        $next_pt_num = intval($matches[1]) + 1;
    }
}
$auto_pt_id = "PT-" . str_pad($next_pt_num, 3, "0", STR_PAD_LEFT);

// Default Email Setup
$temp_email = $auto_staff_id . "@school.com"; 

// --- Fetch Data ---
$depts = $conn->query("SELECT * FROM departments");
$desigs = $conn->query("SELECT * FROM designations");
$setting_q = $conn->query("SELECT * FROM settings WHERE id=1");
$setting = $setting_q->fetch_assoc();
$school_logo_url = !empty($setting['school_logo']) ? $setting['school_logo'] : 'assets/img/logo.png';

// --- Filter Logic ---
$filter_dept = isset($_GET['dept']) ? (int)$_GET['dept'] : ''; 

$sql = "SELECT u.*, d.name as dept_name, deg.title as designation_title 
        FROM users u 
        LEFT JOIN departments d ON u.department_id = d.id 
        LEFT JOIN designations deg ON u.designation_id = deg.id 
        WHERE u.role != 'student' AND u.role != 'parent'"; 

if($filter_dept) {
    $sql .= " AND u.department_id = $filter_dept";
}
$sql .= " ORDER BY u.created_at DESC";
$users = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Staff Management - School ERP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <style>
        .blink-anim { animation: blinker 1.5s linear infinite; }
        @keyframes blinker { 50% { opacity: 0.5; } }
        .modal-content { background: #152e35; color: #fff; border: 1px solid rgba(255,255,255,0.1); }
        .form-control, .form-select { background-color: rgba(0,0,0,0.3) !important; color: white !important; border: 1px solid rgba(255,255,255,0.1); }
        .form-control:focus { border-color: #00f2c3; box-shadow: 0 0 10px rgba(0, 242, 195, 0.2); }
        
        /* Custom Styles for Status & Radio */
        .btn-check:checked + .btn-outline-info { background-color: #0dcaf0; color: #000; }
        .btn-check:checked + .btn-outline-warning { background-color: #ffc107; color: #000; }
        .opacity-50 { opacity: 0.5; }
    </style>
</head>
<body>

    <div class="wrapper">
        <?php include 'includes/sidebar.php'; ?>

        <div id="content">
            <?php include 'includes/header.php'; ?>

            <div class="container-fluid">
                
                <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
                    <div>
                        <h3 class="fw-bold text-white"><i class="fas fa-users-cog me-2 text-info"></i>Staff Directory</h3>
                        <p class="text-white-50 mb-0">Manage HR, Access Roles & Payroll</p>
                    </div>
                    
                    <div class="d-flex gap-2">
                        <button onclick="exportCSV()" class="btn btn-outline-success btn-sm fw-bold">
                            <i class="fas fa-file-csv me-1"></i> CSV
                        </button>
                        <button onclick="exportPDF()" class="btn btn-outline-danger btn-sm fw-bold">
                            <i class="fas fa-file-pdf me-1"></i> PDF
                        </button>

                        <form method="GET" class="d-flex">
                            <select name="dept" class="form-select form-select-sm border-secondary me-2 bg-dark text-white" onchange="this.form.submit()">
                                <option value="">All Depts</option>
                                <?php $depts->data_seek(0); while($d = $depts->fetch_assoc()): ?>
                                    <option value="<?php echo $d['id']; ?>" <?php echo ($filter_dept == $d['id'])?'selected':''; ?>>
                                        <?php echo $d['name']; ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </form>
                        
                        <button class="btn btn-info fw-bold shadow-sm btn-sm" data-bs-toggle="modal" data-bs-target="#addUserModal">
                            <i class="fas fa-plus me-2"></i> Add Staff
                        </button>
                    </div>
                </div>

                <div class="card-custom p-0">
                    <div class="table-responsive">
                        <table class="table table-glass mb-0" id="staffTable">
                            <thead>
                                <tr>
                                    <th>Employee</th>
                                    <th>Staff ID</th>
                                    <th>System Role</th> <th>Position / Dept</th>
                                    <th>Status</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if($users->num_rows > 0): ?>
                                    <?php while($row = $users->fetch_assoc()): 
                                        $join_date = new DateTime($row['join_date']);
                                        $today = new DateTime();
                                        $interval = $today->diff($join_date);
                                        $months_worked = ($interval->y * 12) + $interval->m;
                                        
                                        // Logic Checks
                                        $is_probation = (strpos($row['username'], 'PRO-') === 0);
                                        $is_parttime = (strpos($row['username'], 'PT-') === 0);
                                        $is_inactive = ($row['status'] == 'inactive');
                                        
                                        // Role Badge Color
                                        $role_color = 'bg-secondary';
                                        if($row['role'] == 'admin') $role_color = 'bg-danger';
                                        elseif($row['role'] == 'teacher') $role_color = 'bg-info text-dark';
                                        elseif($row['role'] == 'hr') $role_color = 'bg-warning text-dark';
                                        
                                        // Row Opacity for Inactive
                                        $row_style = $is_inactive ? 'opacity-50' : '';
                                    ?>
                                    <tr class="<?php echo $row_style; ?>">
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <img src="<?php echo !empty($row['avatar']) ? $row['avatar'] : 'assets/img/default_user.png'; ?>" class="avatar-circle me-3">
                                                <div>
                                                    <div class="fw-bold text-white"><?php echo $row['full_name']; ?></div>
                                                    <div class="small text-white-50"><?php echo $row['email']; ?></div>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge bg-dark border border-secondary text-light">
                                                <?php echo $row['username']; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge <?php echo $role_color; ?>">
                                                <i class="fas fa-user-shield me-1"></i> <?php echo ucfirst($row['role']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="fw-bold text-info"><?php echo $row['designation_title'] ?? '-'; ?></div>
                                            <small class="text-white-50"><?php echo $row['dept_name']; ?></small>
                                        </td>
                                        <td>
                                            <?php if($is_inactive): ?>
                                                <span class="badge bg-danger">Inactive</span>
                                            <?php elseif($is_parttime): ?>
                                                <span class="badge bg-warning text-dark border border-warning">Part Time</span>
                                            <?php elseif($is_probation): ?>
                                                <?php if($months_worked >= 3): ?>
                                                    <div class="text-danger fw-bold blink-anim" style="font-size: 0.8rem;">
                                                        <i class="fas fa-exclamation-circle"></i> Probation Ended
                                                    </div>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary text-white">Probation</span>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <span class="badge bg-success">Permanent</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end">
    <a href="staff_profile.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-light me-1" title="View Profile">
        <i class="fas fa-eye"></i>
    </a>
                                        <td class="text-end">
                                            <?php if($is_parttime && !$is_inactive): ?>
                                                <button class="btn btn-sm btn-outline-primary me-1" onclick="convertPTtoFT(<?php echo $row['id']; ?>, '<?php echo $row['username']; ?>')" title="Convert to Full Time">
                                                    <i class="fas fa-exchange-alt"></i>
                                                </button>
                                            <?php endif; ?>

                                            <?php if($is_probation && $months_worked >= 3 && !$is_inactive): ?>
                                                <button class="btn btn-sm btn-success me-1" onclick="promoteStaff(<?php echo $row['id']; ?>, '<?php echo $row['username']; ?>')" title="Promote to Permanent">
                                                    <i class="fas fa-user-check"></i>
                                                </button>
                                            <?php endif; ?>
                                            
                                            <button class="btn btn-sm btn-outline-info border-0" onclick='editUser(<?php echo json_encode($row); ?>)'>
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            
                                            <?php if($is_inactive): ?>
                                                <a href="action/user_action.php?toggle_status=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-success border-0" title="Activate User">
                                                    <i class="fas fa-power-off"></i>
                                                </a>
                                            <?php else: ?>
                                                <a href="action/user_action.php?toggle_status=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-danger border-0" onclick="return confirm('Deactivate this user? They will not be able to login.')" title="Deactivate User">
                                                    <i class="fas fa-power-off"></i>
                                                </a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="6" class="text-center py-4 text-white-50">No staff found.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
            <?php include 'includes/footer.php'; ?>
        </div>
    </div>

    <div class="modal fade" id="addUserModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header border-0">
                    <h5 class="modal-title fw-bold text-info">New Staff Entry</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form action="action/user_action.php" method="POST" enctype="multipart/form-data">
                    <div class="modal-body">
                        
                        <div class="alert alert-warning d-flex align-items-center" role="alert" style="background: rgba(255, 193, 7, 0.1); border-color: #ffc107; color: #ffc107;">
                            <i class="fas fa-info-circle me-2"></i>
                            <div id="id_alert_text">ID: <strong><?php echo $auto_staff_id; ?></strong> (Probation)</div>
                        </div>

                        <h6 class="text-warning border-bottom border-secondary pb-2 mb-3">System Access</h6>
                        
                        <div class="mb-3">
                            <label class="small text-white-50 d-block mb-2">Employment Type <span class="text-danger">*</span></label>
                            <div class="btn-group w-100" role="group">
                                <input type="radio" class="btn-check" name="employment_type" id="type_full" value="Full Time" checked onchange="toggleID()">
                                <label class="btn btn-outline-info btn-sm" for="type_full">Full Time (Probation)</label>

                                <input type="radio" class="btn-check" name="employment_type" id="type_part" value="Part Time" onchange="toggleID()">
                                <label class="btn btn-outline-warning btn-sm" for="type_part">Part Time</label>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="small text-white-50">Staff ID (Auto)</label>
                                <input type="text" name="username" id="auto_id_input" class="form-control text-warning fw-bold border-warning" value="<?php echo $auto_staff_id; ?>" readonly required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="small text-white-50">Password <span class="text-danger">*</span></label>
                                <input type="password" name="password" class="form-control" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="small text-white-50">System Role <span class="text-danger">*</span></label>
                                <select name="role" class="form-select" required>
                                    <option value="staff">Staff (Default)</option>
                                    <option value="teacher">Teacher</option>
                                    <option value="driver">Driver</option>
                                    <option value="hr">HR</option>
                                    <option value="finance">Finance</option>
                                    <option value="admin">Admin</option>
                                </select>
                            </div>
                        </div>

                        <h6 class="text-info border-bottom border-secondary pb-2 mb-3 mt-3">Personal Information</h6>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="small text-white-50">Full Name <span class="text-danger">*</span></label>
                                <input type="text" name="full_name" class="form-control" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="small text-white-50">Email (Optional)</label>
                                <input type="email" name="email" id="user_email" class="form-control" value="<?php echo $temp_email; ?>">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="small text-white-50">Phone (Optional)</label>
                                <input type="text" name="phone" class="form-control">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="small text-white-50">NRC No. (Optional)</label>
                                <input type="text" name="nrc_no" class="form-control">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="small text-white-50">DOB (Optional)</label>
                                <input type="date" name="dob" class="form-control">
                            </div>
                            <div class="col-md-12 mb-3">
                                <label class="small text-white-50">Address (Optional)</label>
                                <textarea name="address" class="form-control" rows="2"></textarea>
                            </div>
                             <div class="col-md-12 mb-3">
                                <label class="small text-white-50">Photo (Optional)</label>
                                <input type="file" name="photo" class="form-control" accept="image/*">
                            </div>
                        </div>

                        <h6 class="text-success border-bottom border-secondary pb-2 mb-3 mt-3">HR & Payroll</h6>
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="small text-white-50">Department <span class="text-danger">*</span></label>
                                <select name="department_id" class="form-select" required>
                                    <?php $depts->data_seek(0); while($d = $depts->fetch_assoc()): ?>
                                        <option value="<?php echo $d['id']; ?>"><?php echo $d['name']; ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="small text-white-50">Designation <span class="text-danger">*</span></label>
                                <select name="designation_id" class="form-select" required>
                                    <?php $desigs->data_seek(0); while($dg = $desigs->fetch_assoc()): ?>
                                        <option value="<?php echo $dg['id']; ?>"><?php echo $dg['title']; ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            
                            <div class="col-md-4 mb-3">
                                <label class="small text-white-50">Join Date <span class="text-danger">*</span></label>
                                <input type="date" name="join_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="small text-white-50">Pay Basis (Optional)</label>
                                <select name="pay_basis" class="form-select">
                                    <option value="Monthly">Monthly Salary</option>
                                    <option value="Daily">Daily Rate</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="small text-white-50">Salary Amount (Optional)</label>
                                <input type="number" name="pay_rate" class="form-control" placeholder="0.00">
                            </div>
                        </div>
                        
                    </div>
                    <div class="modal-footer border-0">
                        <button type="submit" name="add_user" class="btn btn-info fw-bold w-100">Create Staff</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="editUserModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header border-0">
                    <h5 class="modal-title fw-bold text-warning">Edit Employee Details</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form action="action/user_action.php" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="user_id" id="edit_uid">
                    <input type="hidden" name="update_user" value="1">
                    
                    <div class="modal-body">
                         <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="small text-white-50">Staff ID</label>
                                <input type="text" id="edit_username" class="form-control bg-dark border-0 text-white fw-bold" readonly>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="small text-white-50">System Role</label>
                                <select name="role" id="edit_role" class="form-select">
                                    <option value="staff">Staff</option>
                                    <option value="teacher">Teacher</option>
                                    <option value="driver">Driver</option>
                                    <option value="hr">HR</option>
                                    <option value="finance">Finance</option>
                                    <option value="admin">Admin</option>
                                </select>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="small text-white-50">Full Name</label>
                                <input type="text" name="full_name" id="edit_name" class="form-control" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="small text-white-50">Email</label>
                                <input type="email" name="email" id="edit_email" class="form-control" required>
                            </div>
                             <div class="col-md-6 mb-3">
                                <label class="small text-white-50">Phone</label>
                                <input type="text" name="phone" id="edit_phone" class="form-control">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="small text-white-50">NRC No.</label>
                                <input type="text" name="nrc_no" id="edit_nrc" class="form-control">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="small text-white-50">DOB</label>
                                <input type="date" name="dob" id="edit_dob" class="form-control">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="small text-white-50">Address</label>
                                <input type="text" name="address" id="edit_address" class="form-control">
                            </div>
                        </div>

                        <hr class="border-secondary">

                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="small text-white-50">Department</label>
                                <select name="department_id" id="edit_dept" class="form-select">
                                    <?php $depts->data_seek(0); while($d = $depts->fetch_assoc()): ?>
                                        <option value="<?php echo $d['id']; ?>"><?php echo $d['name']; ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="small text-white-50">Designation</label>
                                <select name="designation_id" id="edit_desig" class="form-select">
                                    <?php $desigs->data_seek(0); while($dg = $desigs->fetch_assoc()): ?>
                                        <option value="<?php echo $dg['id']; ?>"><?php echo $dg['title']; ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                             <div class="col-md-4 mb-3">
                                <label class="small text-white-50">Salary</label>
                                <input type="number" name="pay_rate" id="edit_pay_rate" class="form-control">
                            </div>
                            <div class="col-md-12 mb-3">
                                <label class="small text-white-50">Status</label>
                                <select name="status" id="edit_status" class="form-select">
                                    <option value="active">Active</option>
                                    <option value="inactive">Inactive</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                             <label class="small text-white-50">Change Photo</label>
                             <input type="file" name="photo" class="form-control">
                        </div>
                    </div>
                    <div class="modal-footer border-0">
                        <button type="submit" class="btn btn-warning fw-bold w-100 text-dark">Update Profile</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.29/jspdf.plugin.autotable.min.js"></script>

    <script>
        document.getElementById('sidebarCollapse').addEventListener('click', function () {
            document.getElementById('sidebar').classList.toggle('active');
        });

        // --- NEW LOGIC: Toggle ID based on Employment Type ---
        const nextFullTimeId = "<?php echo $auto_staff_id; ?>";
        const nextPartTimeId = "<?php echo $auto_pt_id; ?>";

        function toggleID() {
            let isPartTime = document.getElementById('type_part').checked;
            let idInput = document.getElementById('auto_id_input');
            let emailInput = document.getElementById('user_email');
            let alertText = document.getElementById('id_alert_text');

            if (isPartTime) {
                // Switch to PT-00X
                idInput.value = nextPartTimeId;
                if(emailInput && emailInput.value.includes('@school.com')) {
                    emailInput.value = nextPartTimeId + "@school.com";
                }
                alertText.innerHTML = "ID: <strong>" + nextPartTimeId + "</strong> (Part Time Staff)";
            } else {
                // Switch to PRO-15X
                idInput.value = nextFullTimeId;
                if(emailInput && emailInput.value.includes('@school.com')) {
                    emailInput.value = nextFullTimeId + "@school.com";
                }
                alertText.innerHTML = "ID: <strong>" + nextFullTimeId + "</strong> (Probation)";
            }
        }

        // --- Convert PT to FT ---
        function convertPTtoFT(id, currentId) {
            Swal.fire({
                title: 'Convert to Full Time?',
                text: "Staff " + currentId + " will be changed to PRO-ID (Probation).",
                icon: 'info',
                showCancelButton: true,
                confirmButtonColor: '#00f2c3',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Yes, Convert!',
                background: '#152e35', color: '#fff'
            }).then((result) => {
                if (result.isConfirmed) window.location.href = 'action/user_action.php?convert_pt=' + id;
            })
        }

        function promoteStaff(id, currentId) {
            Swal.fire({
                title: 'Confirm Permanent Staff?',
                text: "Staff ID will be upgraded from " + currentId + " to YM-" + currentId.split('-')[1],
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#00f2c3',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Yes, Confirm!',
                background: '#152e35', color: '#fff'
            }).then((result) => {
                if (result.isConfirmed) window.location.href = 'action/user_action.php?promote=' + id;
            })
        }

        function editUser(user) {
            document.getElementById('edit_uid').value = user.id;
            document.getElementById('edit_username').value = user.username;
            document.getElementById('edit_role').value = user.role;
            document.getElementById('edit_name').value = user.full_name;
            document.getElementById('edit_email').value = user.email;
            document.getElementById('edit_phone').value = user.phone;
            document.getElementById('edit_dept').value = user.department_id;
            document.getElementById('edit_desig').value = user.designation_id;
            document.getElementById('edit_nrc').value = user.nrc_no || '';
            document.getElementById('edit_dob').value = user.dob || '';
            document.getElementById('edit_address').value = user.address || '';
            document.getElementById('edit_pay_rate').value = user.pay_rate;
            document.getElementById('edit_status').value = user.status;
            new bootstrap.Modal(document.getElementById('editUserModal')).show();
        }

        // --- Export CSV ---
        function exportCSV() {
            let table = document.getElementById("staffTable");
            let rows = table.querySelectorAll("tr");
            let csv = [];
            
            for (let i = 0; i < rows.length; i++) {
                let row = [], cols = rows[i].querySelectorAll("td, th");
                if(i === 0) {
                    row = ["Staff ID", "Full Name", "Role", "Position", "Department"];
                } else {
                    let id = cols[1].innerText.trim();
                    let name = cols[0].querySelector(".fw-bold").innerText.trim();
                    let role = cols[2].innerText.trim();
                    let pos = cols[3].querySelector(".fw-bold").innerText.trim();
                    let dept = cols[3].querySelector("small").innerText.trim();
                    row = [id, name, role, pos, dept];
                }
                csv.push(row.join(","));
            }
            let csvFile = new Blob([csv.join("\n")], {type: "text/csv"});
            let downloadLink = document.createElement("a");
            downloadLink.download = "staff_list.csv";
            downloadLink.href = window.URL.createObjectURL(csvFile);
            downloadLink.click();
        }

        // --- Export PDF (Y-Max Style) ---
        function exportPDF() {
            const { jsPDF } = window.jspdf;
            const doc = new jsPDF();

            let table = document.getElementById("staffTable");
            let rows = table.querySelectorAll("tbody tr");
            let data = [];
            
            rows.forEach((row, index) => {
                let cols = row.querySelectorAll("td");
                if (cols.length > 0) {
                    let id = cols[1].innerText.trim();
                    let name = cols[0].querySelector(".fw-bold").innerText.trim();
                    let position = cols[3].querySelector(".fw-bold").innerText.trim(); 
                    data.push([index + 1 + ".", id, name, position]);
                }
            });

            doc.setFontSize(16);
            doc.setTextColor(255, 0, 0); 
            doc.setFont("helvetica", "bold");
            
            doc.text("Y-Max College – Employee List", 105, 30, null, null, "center");

            doc.autoTable({
                head: [['No.', 'Employee ID', 'Employee Name', 'Position']],
                body: data,
                startY: 40,
                theme: 'grid',
                headStyles: {
                    fillColor: [255, 255, 0], 
                    textColor: [0, 0, 0],     
                    fontStyle: 'bold',
                    halign: 'center',
                    lineWidth: 0.5,
                    lineColor: [0, 0, 0]
                },
                bodyStyles: {
                    textColor: [0, 0, 0],
                    halign: 'center',
                    lineWidth: 0.5,
                    lineColor: [0, 0, 0]
                },
                columnStyles: {
                    0: { cellWidth: 15 },
                    1: { cellWidth: 40 },
                    2: { cellWidth: 70, halign: 'left' },
                    3: { cellWidth: 'auto', halign: 'left' }
                },
                styles: {
                    font: 'helvetica',
                    fontSize: 11
                }
            });

            doc.save("Y-Max_Employee_List.pdf");
        }

        <?php if(isset($_SESSION['success'])): ?>
            Swal.fire({ icon: 'success', title: 'Success', text: '<?php echo $_SESSION['success']; ?>', background: '#152e35', color: '#fff', timer: 1500, showConfirmButton: false });
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>
    </script>
</body>
</html>