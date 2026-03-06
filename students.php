<?php
session_start();
include 'core/db.php';

// Login Check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: index.php"); exit();
}

$user_role = $_SESSION['role']; 
$username = $_SESSION['username'];
$page = 'students'; 

// --- CONFIGURATION ---
$limit = 20; 
$page_num = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$start = ($page_num - 1) * $limit;

// --- FILTERS ---
$search_query = isset($_GET['search']) ? trim($_GET['search']) : '';
$class_filter = isset($_GET['class_id']) ? $_GET['class_id'] : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'active';
$bus_filter   = isset($_GET['bus_id']) ? $_GET['bus_id'] : '';

// --- FETCH DROPDOWNS ---
$classes_result = $conn->query("SELECT * FROM classes WHERE type='Main' ORDER BY class_name ASC");
$bus_result = $conn->query("SELECT * FROM school_buses ORDER BY route_name ASC");

// --- BUILD QUERY ---
$where_sql = "WHERE 1=1";
if (!empty($search_query)) {
    $where_sql .= " AND (s.full_name LIKE '%$search_query%' OR s.admission_no LIKE '%$search_query%' OR s.parent_phone LIKE '%$search_query%' OR s.student_phone LIKE '%$search_query%')";
}
if (!empty($class_filter)) { $where_sql .= " AND s.class_id = '$class_filter'"; }
if (!empty($status_filter) && $status_filter != 'all') { $where_sql .= " AND s.status = '$status_filter'"; }
if (!empty($bus_filter)) { $where_sql .= " AND s.bus_id = '$bus_filter'"; }

// Pagination Count
$count_sql = "SELECT COUNT(s.id) as total FROM students s $where_sql";
$total_records = $conn->query($count_sql)->fetch_assoc()['total'];
$total_pages = ceil($total_records / $limit);

// Main Data Query
$sql = "SELECT s.*, 
               c.class_name, c.section, 
               b.route_name, b.bus_number,
               GROUP_CONCAT(tc.class_name SEPARATOR ', ') as training_courses
        FROM students s 
        LEFT JOIN classes c ON s.class_id = c.id 
        LEFT JOIN school_buses b ON s.bus_id = b.id 
        LEFT JOIN student_courses sc ON s.id = sc.student_id 
        LEFT JOIN classes tc ON sc.class_id = tc.id AND tc.type = 'Course'
        $where_sql
        GROUP BY s.id
        ORDER BY s.created_at DESC 
        LIMIT $start, $limit";

$result = $conn->query($sql);
$export_url = "action/export_students.php?search=$search_query&class_id=$class_filter&status=$status_filter&bus_id=$bus_filter";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Management - School ERP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <style>
        .image-upload-wrap {
            border: 2px dashed rgba(255,255,255,0.2); position: relative;
            background: rgba(0,0,0,0.1); border-radius: 10px; padding: 20px;
            text-align: center; transition: all 0.3s; cursor: pointer;
        }
        .image-upload-wrap:hover { border-color: #00d2d3; background: rgba(0, 210, 211, 0.05); }
        .student-avatar-lg { width: 50px; height: 50px; border-radius: 50%; object-fit: cover; border: 2px solid #00d2d3; }
        
        .table-glass tbody tr { background: rgba(21, 46, 53, 0.7) !important; color: #fff !important; border-bottom: 1px solid rgba(255, 255, 255, 0.05); }
        .table-glass tbody tr:hover { background: rgba(0, 210, 211, 0.15) !important; }
        .table-glass td { color: #fff !important; vertical-align: middle; }
        
        .page-link { background: #152e35; border-color: #00d2d3; color: #fff; }
        .page-item.active .page-link { background: #00d2d3; color: #000; border-color: #00d2d3; }
        .page-link:hover { background: #006266; color: #fff; }
    </style>
</head>
<body>

    <div class="wrapper">
        <?php include 'includes/sidebar.php'; ?>

        <div id="content">
            <?php include 'includes/header.php'; ?>

            <div class="container-fluid">
                
                <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
                    <div>
                        <h3 class="fw-bold text-white">Student Management</h3>
                        <p class="text-white-50 mb-0">
                            Total Students: <span class="text-info fw-bold"><?php echo number_format($total_records); ?></span>
                            <span class="small text-muted ms-2">(Page <?php echo $page_num; ?> of <?php echo $total_pages; ?>)</span>
                        </p>
                    </div>
                    <div class="d-flex gap-2">
                        <button class="btn btn-primary fw-bold shadow-sm" data-bs-toggle="modal" data-bs-target="#importStudentModal">
                            <i class="fas fa-file-import me-2"></i> Import CSV
                        </button>

                        <button onclick="exportPDF()" class="btn btn-outline-danger fw-bold shadow-sm">
                            <i class="fas fa-file-pdf me-2"></i> PDF
                        </button>

                        <a href="<?php echo $export_url; ?>" class="btn btn-success fw-bold shadow-sm">
                            <i class="fas fa-file-csv me-2"></i> CSV
                        </a>
                        <a href="class_assign.php" class="btn btn-outline-info">
                            <i class="fas fa-random me-2"></i> Assign
                        </a>
                        <a href="student_add.php" class="btn btn-login-premium shadow-sm" data-bs-toggle="modal" data-bs-target="#addStudentModal" style="background: #00d2d3; color: #000; font-weight:600;">
                            <i class="fas fa-user-plus me-2"></i> Admission
                        </a>
                    </div>
                </div>

                <div class="card bg-dark border-secondary mb-4">
                    <div class="card-body p-3">
                        <form method="GET" class="row g-2 align-items-center">
                            <div class="col-md-3">
                                <select name="class_id" class="form-select bg-secondary text-white border-0">
                                    <option value="">-- All Classes --</option>
                                    <?php 
                                        if ($classes_result->num_rows > 0) {
                                            $classes_result->data_seek(0);
                                            while($c = $classes_result->fetch_assoc()) {
                                                $selected = ($class_filter == $c['id']) ? 'selected' : '';
                                                echo '<option value="'.$c['id'].'" '.$selected.'>'.$c['class_name'].' ('.$c['section'].')</option>';
                                            }
                                        }
                                    ?>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <select name="bus_id" class="form-select bg-secondary text-white border-0">
                                    <option value="">-- Transport --</option>
                                    <?php 
                                        if ($bus_result->num_rows > 0) {
                                            $bus_result->data_seek(0);
                                            while($b = $bus_result->fetch_assoc()) {
                                                $selected = ($bus_filter == $b['id']) ? 'selected' : '';
                                                echo '<option value="'.$b['id'].'" '.$selected.'>'.$b['route_name'].'</option>';
                                            }
                                        }
                                    ?>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <select name="status" class="form-select bg-secondary text-white border-0">
                                    <option value="active" <?php echo ($status_filter == 'active') ? 'selected' : ''; ?>>Active Only</option>
                                    <option value="all" <?php echo ($status_filter == 'all') ? 'selected' : ''; ?>>All Status</option>
                                    <option value="inactive" <?php echo ($status_filter == 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <div class="input-group">
                                    <span class="input-group-text bg-secondary border-0 text-white-50"><i class="fas fa-search"></i></span>
                                    <input type="text" name="search" class="form-control bg-secondary text-white border-0" placeholder="Name, ID or Phone..." value="<?php echo htmlspecialchars($search_query); ?>">
                                </div>
                            </div>
                            <div class="col-md-2">
                                <button type="submit" class="btn btn-info w-100 fw-bold">Filter</button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="card-custom p-0 table-responsive" style="min-height: 400px;">
                    <table class="table table-glass mb-0" id="studentTable">
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Class</th>
                                <th>Admission No</th>
                                <th>Join Date</th> 
                                <th>Transport</th> 
                                <th>Status</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($result->num_rows > 0): ?>
                                <?php while($row = $result->fetch_assoc()): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <img src="<?php echo !empty($row['photo']) ? $row['photo'] : 'assets/img/default_student.png'; ?>" class="student-avatar-lg me-3" alt="Student">
                                            <div>
                                                <div class="fw-bold text-white"><?php echo htmlspecialchars($row['full_name']); ?></div>
                                                <div class="small text-white-50 mt-1" style="font-size: 0.8rem;">
                                                    <?php if(!empty($row['student_phone'])): ?>
                                                        <div><i class="fas fa-mobile-alt me-2 text-info"></i> <?php echo htmlspecialchars($row['student_phone']); ?></div>
                                                    <?php endif; ?>
                                                    <div><i class="fas fa-user-friends me-2 text-warning"></i> <?php echo htmlspecialchars($row['parent_name']); ?> (<?php echo htmlspecialchars($row['parent_phone']); ?>)</div>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <?php if($row['class_name']): ?>
                                            <span class="badge bg-info text-dark"><?php echo $row['class_name']; ?></span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary text-white-50">Unassigned</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><span class="text-info font-monospace"><?php echo $row['admission_no']; ?></span></td>
                                    
                                    <td>
                                        <?php echo !empty($row['join_date']) ? date('d M Y', strtotime($row['join_date'])) : '<span class="text-muted">-</span>'; ?>
                                    </td>

                                    <td>
                                        <?php if(!empty($row['route_name'])): ?>
                                            <div class="badge bg-dark border border-secondary text-warning mb-1">
                                                <i class="fas fa-bus me-1"></i> <?php echo $row['route_name']; ?>
                                            </div>
                                        <?php else: ?>
                                            <span class="text-white-50 small">-</span>
                                        <?php endif; ?>
                                    </td>

                                    <td>
                                        <?php 
                                            $status_class = 'bg-secondary';
                                            if($row['status'] == 'active') $status_class = 'bg-success';
                                            if($row['status'] == 'inactive') $status_class = 'bg-warning text-dark';
                                            if($row['status'] == 'blacklist') $status_class = 'bg-danger';
                                            if($row['status'] == 'graduated') $status_class = 'bg-primary';
                                        ?>
                                        <span class="badge <?php echo $status_class; ?> text-uppercase" style="font-size: 0.7rem;">
                                            <?php echo $row['status']; ?>
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        <button class="btn btn-sm btn-dark me-1" 
                                            onclick="openLoginModal(<?php echo $row['id']; ?>, '<?php echo $row['admission_no']; ?>', '<?php echo addslashes($row['full_name']); ?>')"
                                            data-bs-toggle="modal" data-bs-target="#loginSetupModal" title="Setup Passwords">
                                            <i class="fas fa-key"></i>
                                        </button>

                                        <div class="dropdown d-inline-block">
                                            <button class="btn btn-sm btn-outline-light" type="button" data-bs-toggle="dropdown">
                                                <i class="fas fa-ellipsis-v"></i>
                                            </button>
                                            
                                            <ul class="dropdown-menu dropdown-menu-dark dropdown-menu-end shadow">
                                                <li>
                                                    <a class="dropdown-item" href="#" onclick='openEditModal(<?php echo json_encode($row); ?>)' data-bs-toggle="modal" data-bs-target="#editStudentModal">
                                                        <i class="fas fa-edit me-2 text-warning"></i> Edit Details
                                                    </a>
                                                </li>
                                                <li>
                                                    <a class="dropdown-item" href="print_id_card.php?id=<?php echo $row['id']; ?>" target="_blank">
                                                        <i class="fas fa-id-card me-2 text-info"></i> Generate ID Card
                                                    </a>
                                                </li>
                                                <li><hr class="dropdown-divider border-secondary"></li>
                                                <li><a class="dropdown-item" href="action/student_action.php?status_change=active&id=<?php echo $row['id']; ?>"><i class="fas fa-check-circle me-2 text-success"></i> Mark Active</a></li>
                                                <li><a class="dropdown-item" href="action/student_action.php?status_change=inactive&id=<?php echo $row['id']; ?>"><i class="fas fa-pause-circle me-2 text-warning"></i> Mark Inactive</a></li>
                                                <li><hr class="dropdown-divider border-secondary"></li>
                                                <li>
                                                    <a class="dropdown-item text-danger" href="#" onclick="confirmDelete(<?php echo $row['id']; ?>)">
                                                        <i class="fas fa-trash me-2"></i> Delete Permanently
                                                    </a>
                                                </li>
                                            </ul>
                                        </div>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="7" class="text-center text-white-50 py-5">No students found matching your filters.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <?php if ($total_pages > 1): ?>
                <nav aria-label="Page navigation" class="mt-4">
                    <ul class="pagination justify-content-center">
                        <li class="page-item <?php if($page_num <= 1) echo 'disabled'; ?>">
                            <a class="page-link" href="?page=<?php echo $page_num - 1; ?>&search=<?php echo $search_query; ?>&class_id=<?php echo $class_filter; ?>&status=<?php echo $status_filter; ?>&bus_id=<?php echo $bus_filter; ?>">Previous</a>
                        </li>
                        
                        <?php for($i = 1; $i <= $total_pages; $i++): ?>
                            <li class="page-item <?php if($page_num == $i) echo 'active'; ?>">
                                <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo $search_query; ?>&class_id=<?php echo $class_filter; ?>&status=<?php echo $status_filter; ?>&bus_id=<?php echo $bus_filter; ?>"><?php echo $i; ?></a>
                            </li>
                        <?php endfor; ?>
                        
                        <li class="page-item <?php if($page_num >= $total_pages) echo 'disabled'; ?>">
                            <a class="page-link" href="?page=<?php echo $page_num + 1; ?>&search=<?php echo $search_query; ?>&class_id=<?php echo $class_filter; ?>&status=<?php echo $status_filter; ?>&bus_id=<?php echo $bus_filter; ?>">Next</a>
                        </li>
                    </ul>
                </nav>
                <?php endif; ?>

            </div>
            
            <?php include 'includes/footer.php'; ?>
        </div>
    </div>

    <div class="modal fade" id="addStudentModal" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content" style="background: #152e35; color: #fff; border: 1px solid rgba(255,255,255,0.1);">
                <div class="modal-header border-0"><h5 class="modal-title fw-bold text-info">New Student Admission</h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
                <form action="action/student_action.php" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="add_student" value="1">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3"><label>Full Name</label><input type="text" name="full_name" class="form-control bg-dark text-white border-secondary" required></div>
                            <div class="col-md-6 mb-3"><label>Admission No</label><input type="text" name="admission_no" class="form-control bg-dark text-white border-secondary" required></div>
                            <div class="col-md-6 mb-3">
                                <label>Class</label>
                                <select name="class_id" class="form-select bg-dark text-white border-secondary">
                                    <option value="">-- Select Class --</option>
                                    <?php if ($classes_result->num_rows > 0) { $classes_result->data_seek(0); while($c = $classes_result->fetch_assoc()) { echo '<option value="'.$c['id'].'">'.$c['class_name'].'</option>'; } } ?>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label>Join Date</label>
                                <input type="date" name="join_date" class="form-control bg-dark text-white border-secondary" value="<?php echo date('Y-m-d'); ?>">
                            </div>
                            <div class="col-md-6 mb-3"><label>Date of Birth</label><input type="date" name="dob" class="form-control bg-dark text-white border-secondary"></div>
                            <div class="col-md-6 mb-3">
                                <label>Gender</label>
                                <select name="gender" class="form-select bg-dark text-white border-secondary">
                                    <option value="Male">Male</option><option value="Female">Female</option>
                                </select>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label>Payment Plan</label>
                                <select name="payment_plan" class="form-select bg-dark text-white border-secondary">
                                    <option value="installment">Installment (အရစ်ကျ)</option>
                                    <option value="full">Full Payment (အပြေ)</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label>Learning Mode</label>
                                <select name="learning_mode" class="form-select bg-dark text-white border-secondary">
                                    <option value="On-Campus">On-Campus</option>
                                    <option value="Online">Online</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3"><label>Student Phone</label><input type="text" name="student_phone" class="form-control bg-dark text-white border-secondary"></div>
                            <div class="col-md-6 mb-3"><label>Bus</label><select name="bus_id" class="form-select bg-dark text-white border-secondary"><option value="">-- No Bus --</option><?php if ($bus_result->num_rows > 0) { $bus_result->data_seek(0); while($b = $bus_result->fetch_assoc()) { echo '<option value="'.$b['id'].'">'.$b['route_name'].'</option>'; } } ?></select></div>
                            
                            <div class="col-md-6 mb-3"><label>Parent Name</label><input type="text" name="parent_name" class="form-control bg-dark text-white border-secondary" required></div>
                            <div class="col-md-6 mb-3"><label>Parent Phone</label><input type="text" name="parent_phone" class="form-control bg-dark text-white border-secondary" required></div>
                            <div class="col-md-12 mb-3"><label>Photo</label><input type="file" name="student_photo" class="form-control bg-dark text-white border-secondary"></div>
                            <div class="col-md-12 mb-3"><label>Address</label><textarea name="address" class="form-control bg-dark text-white border-secondary" rows="2"></textarea></div>
                        </div>
                    </div>
                    <div class="modal-footer border-0"><button type="submit" class="btn btn-info fw-bold w-100">Confirm Admission</button></div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="editStudentModal" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content" style="background: #152e35; color: #fff; border: 1px solid rgba(255,255,255,0.1);">
                <div class="modal-header border-0"><h5 class="modal-title fw-bold text-warning">Edit Student</h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
                <form action="action/student_action.php" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="update_student" value="1">
                    <input type="hidden" name="student_id" id="edit_id">
                    <input type="hidden" name="old_photo" id="edit_old_photo">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3"><label>Full Name</label><input type="text" name="full_name" id="edit_full_name" class="form-control bg-dark text-white border-secondary" required></div>
                            <div class="col-md-6 mb-3"><label>Admission No</label><input type="text" name="admission_no" id="edit_admission_no" class="form-control bg-dark text-white border-secondary" required></div>
                            <div class="col-md-6 mb-3">
                                <label>Class</label>
                                <select name="class_id" id="edit_class_id" class="form-select bg-dark text-white border-secondary">
                                    <option value="">-- Select Class --</option>
                                    <?php if ($classes_result->num_rows > 0) { $classes_result->data_seek(0); while($c = $classes_result->fetch_assoc()) { echo '<option value="'.$c['id'].'">'.$c['class_name'].'</option>'; } } ?>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label>Join Date</label>
                                <input type="date" name="join_date" id="edit_join_date" class="form-control bg-dark text-white border-secondary">
                            </div>
                            <div class="col-md-6 mb-3"><label>DOB</label><input type="date" name="dob" id="edit_dob" class="form-control bg-dark text-white border-secondary"></div>
                            <div class="col-md-6 mb-3"><label>Gender</label><select name="gender" id="edit_gender" class="form-select bg-dark text-white border-secondary"><option value="Male">Male</option><option value="Female">Female</option></select></div>
                            
                            <div class="col-md-6 mb-3">
                                <label>Payment Plan</label>
                                <select name="payment_plan" id="edit_payment_plan" class="form-select bg-dark text-white border-secondary">
                                    <option value="installment">Installment</option>
                                    <option value="full">Full Payment</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label>Learning Mode</label>
                                <select name="learning_mode" id="edit_learning_mode" class="form-select bg-dark text-white border-secondary">
                                    <option value="On-Campus">On-Campus</option>
                                    <option value="Online">Online</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3"><label>Student Phone</label><input type="text" name="student_phone" id="edit_student_phone" class="form-control bg-dark text-white border-secondary"></div>
                            
                            <div class="col-md-6 mb-3"><label>Parent Name</label><input type="text" name="parent_name" id="edit_parent_name" class="form-control bg-dark text-white border-secondary"></div>
                            <div class="col-md-6 mb-3"><label>Parent Phone</label><input type="text" name="parent_phone" id="edit_phone" class="form-control bg-dark text-white border-secondary"></div>
                            <div class="col-md-6 mb-3"><label>Status</label><select name="status" id="edit_status" class="form-select bg-dark text-white border-secondary"><option value="active">Active</option><option value="inactive">Inactive</option><option value="graduated">Graduated</option><option value="blacklist">Blacklist</option></select></div>
                            <div class="col-md-6 mb-3"><label>Bus</label><select name="bus_id" id="edit_bus_id" class="form-select bg-dark text-white border-secondary"><option value="">-- No Bus --</option><?php if ($bus_result->num_rows > 0) { $bus_result->data_seek(0); while($b = $bus_result->fetch_assoc()) { echo '<option value="'.$b['id'].'">'.$b['route_name'].'</option>'; } } ?></select></div>
                            <div class="col-md-12 mb-3"><label>Address</label><textarea name="address" id="edit_address" class="form-control bg-dark text-white border-secondary" rows="2"></textarea></div>
                            <div class="col-md-12 mb-3"><label>Change Photo</label><input type="file" name="student_photo" class="form-control bg-dark text-white border-secondary"></div>
                            <div class="col-md-12 text-center">
                                <img id="editPreviewImg" src="" style="width: 80px; height: 80px; border-radius: 50%; border: 2px solid #ffc107;">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-0"><button type="submit" class="btn btn-warning fw-bold w-100">Update Changes</button></div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="loginSetupModal" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><div class="modal-content" style="background: #152e35; color: #fff; border: 1px solid rgba(255,255,255,0.1);"><div class="modal-header border-bottom-0"><h5 class="modal-title fw-bold"><i class="fas fa-user-lock text-warning me-2"></i> Account Security</h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div><form method="POST" action="action/student_action.php"><input type="hidden" name="student_id" id="login_student_id"><input type="hidden" name="update_login" value="1"><div class="modal-body"><div class="mb-3 text-center"><input type="text" id="login_student_name" class="form-control-plaintext text-white fw-bold text-center" disabled><input type="text" id="login_admission_no" class="form-control-plaintext text-info small text-center" disabled></div><div class="mb-3"><label>Student Password</label><input type="text" name="password" class="form-control bg-dark text-white border-secondary" placeholder="Enter new password"></div><div class="mb-3"><label>Parent Password</label><input type="text" name="parent_password" class="form-control bg-dark text-white border-secondary" placeholder="Enter new password"></div></div><div class="modal-footer border-top-0"><button type="submit" class="btn btn-warning btn-sm fw-bold">Update Passwords</button></div></form></div></div></div>
    
    <div class="modal fade" id="importStudentModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content" style="background: #152e35; color: #fff; border: 1px solid rgba(255,255,255,0.1);">
                <div class="modal-header border-bottom-0">
                    <h5 class="modal-title fw-bold"><i class="fas fa-file-upload text-info me-2"></i> Import CSV</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form action="action/import_students.php" method="POST" enctype="multipart/form-data">
                    <div class="modal-body">
                        <div class="alert alert-info small bg-dark border-secondary text-info">
                            Format: <b>Admission No, Name, Class, Gender, DOB, Parent Name, Parent Phone, Student Phone, Address, Join Date, Payment Plan, Learning Mode</b>
                        </div>
                        <div class="mb-3">
                            <input type="file" name="csv_file" class="form-control bg-dark text-white border-secondary" accept=".csv" required>
                        </div>
                    </div>
                    <div class="modal-footer border-top-0 d-flex justify-content-between">
                        <button type="submit" name="download_template" class="btn btn-success btn-sm fw-bold" formnovalidate>
                            <i class="fas fa-download"></i> Download Template
                        </button>
                        <button type="submit" name="import_csv" class="btn btn-primary btn-sm fw-bold">
                            <i class="fas fa-upload"></i> Upload & Import
                        </button>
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
        document.getElementById('sidebarCollapse').addEventListener('click', function () { document.getElementById('sidebar').classList.toggle('active'); });
        function readURL(input, imgId) { if (input.files && input.files[0]) { var reader = new FileReader(); reader.onload = function(e) { document.getElementById(imgId).src = e.target.result; }; reader.readAsDataURL(input.files[0]); } }
        function openLoginModal(id, admissionNo, name) { document.getElementById('login_student_id').value = id; document.getElementById('login_admission_no').value = admissionNo; document.getElementById('login_student_name').value = name; }
        
        function openEditModal(data) {
            document.getElementById('edit_id').value = data.id;
            document.getElementById('edit_admission_no').value = data.admission_no;
            document.getElementById('edit_class_id').value = data.class_id; 
            document.getElementById('edit_full_name').value = data.full_name;
            document.getElementById('edit_dob').value = data.dob;
            document.getElementById('edit_join_date').value = data.join_date;
            document.getElementById('edit_gender').value = data.gender;
            
            // Populate Student Phone & Parent Name
            document.getElementById('edit_student_phone').value = data.student_phone;
            document.getElementById('edit_parent_name').value = data.parent_name;
            document.getElementById('edit_phone').value = data.parent_phone;
            
            // Populate New Fields (Payment & Learning Mode)
            document.getElementById('edit_payment_plan').value = data.payment_plan ? data.payment_plan : 'installment';
            document.getElementById('edit_learning_mode').value = data.learning_mode ? data.learning_mode : 'On-Campus';

            document.getElementById('edit_address').value = data.address;
            document.getElementById('edit_status').value = data.status;
            document.getElementById('edit_bus_id').value = data.bus_id;
            document.getElementById('edit_old_photo').value = data.photo;
            document.getElementById('editPreviewImg').src = data.photo ? data.photo : 'assets/img/default_student.png';
            
            // *** FIXED MODAL BACKDROP ISSUE ***
            // Instead of 'new bootstrap.Modal', use 'getOrCreateInstance'
            const modalElement = document.getElementById('editStudentModal');
            const modal = bootstrap.Modal.getOrCreateInstance(modalElement);
            modal.show();
        }

        function confirmDelete(id) { Swal.fire({ title: 'Are you sure?', text: "Permanent Delete!", icon: 'warning', showCancelButton: true, confirmButtonColor: '#d33', confirmButtonText: 'Yes, delete!' }).then((result) => { if (result.isConfirmed) { window.location.href = "action/student_action.php?delete=" + id; } }) }

        // --- Export PDF (Updated) ---
        function exportPDF() {
            const { jsPDF } = window.jspdf;
            const doc = new jsPDF();
            let table = document.getElementById("studentTable");
            let rows = table.querySelectorAll("tbody tr");
            let data = [];
            
            rows.forEach((row, index) => {
                let cols = row.querySelectorAll("td");
                if (cols.length > 0) {
                    let name = cols[0].querySelector(".fw-bold").innerText.trim();
                    let phones = cols[0].querySelectorAll(".small div");
                    let stu_phone = (phones.length > 1) ? phones[0].innerText.trim() : "-";
                    let class_name = cols[1].innerText.trim();
                    let admission = cols[2].innerText.trim();
                    let join_date = cols[3].innerText.trim();
                    data.push([index + 1 + ".", admission, name, class_name, stu_phone, join_date]);
                }
            });

            doc.setFontSize(16);
            doc.setTextColor(255, 0, 0); 
            doc.setFont("helvetica", "bold");
            doc.text("Y-Max College – Student List", 105, 30, null, null, "center");

            doc.autoTable({
                head: [['No.', 'Admission No', 'Student Name', 'Class', 'Stu. Phone', 'Join Date']],
                body: data,
                startY: 40,
                theme: 'grid',
                headStyles: { fillColor: [255, 255, 0], textColor: [0, 0, 0], fontStyle: 'bold', halign: 'center', lineWidth: 0.5, lineColor: [0, 0, 0] },
                bodyStyles: { textColor: [0, 0, 0], halign: 'center', lineWidth: 0.5, lineColor: [0, 0, 0] },
                columnStyles: { 0: { cellWidth: 10 }, 1: { cellWidth: 30 }, 2: { cellWidth: 50, halign: 'left' }, 3: { cellWidth: 30 }, 4: { cellWidth: 35 }, 5: { cellWidth: 'auto' } },
                styles: { font: 'helvetica', fontSize: 10 }
            });
            doc.save("Student_List.pdf");
        }

        <?php if(isset($_SESSION['success'])): ?> Swal.fire({ icon: 'success', title: 'Success', text: '<?php echo $_SESSION['success']; ?>', background: '#152e35', color: '#fff', timer: 2000, showConfirmButton: false }); <?php unset($_SESSION['success']); ?> <?php endif; ?>
        <?php if(isset($_SESSION['error'])): ?> Swal.fire({ icon: 'error', title: 'Oops...', text: '<?php echo $_SESSION['error']; ?>', background: '#152e35', color: '#fff' }); <?php unset($_SESSION['error']); ?> <?php endif; ?>
    </script>
</body>
</html>