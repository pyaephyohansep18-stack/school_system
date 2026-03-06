<?php
session_start();
include 'core/db.php';

// Login Check
if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit(); }

$user_role = $_SESSION['role']; 
$page = 'academics'; 

// --- Filter Logic ---
$search_query = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';
$year_filter = isset($_GET['year']) ? $conn->real_escape_string($_GET['year']) : '';
$level_filter = isset($_GET['level']) ? $conn->real_escape_string($_GET['level']) : '';
$status_filter = isset($_GET['status']) ? $conn->real_escape_string($_GET['status']) : 'active';

// Fetch Distinct Academic Years & Levels
$years_list = $conn->query("SELECT DISTINCT academic_year FROM classes ORDER BY academic_year DESC");
$levels_list = $conn->query("SELECT DISTINCT class_level FROM classes WHERE class_level IS NOT NULL ORDER BY class_level ASC");

// Fetch Teachers
$teachers = $conn->query("SELECT id, full_name FROM users WHERE role = 'teacher' ORDER BY full_name ASC");

// --- Fetch Classes ---
$sql = "SELECT c.*, 
        u.full_name as teacher_name,
        CASE 
            WHEN c.type = 'Main' THEN 
                (SELECT COUNT(*) FROM students WHERE class_id = c.id AND status='active')
            ELSE 
                (SELECT COUNT(*) FROM student_courses sc 
                 JOIN students s ON sc.student_id = s.id 
                 WHERE sc.class_id = c.id AND s.status='active')
        END as student_count
        FROM classes c 
        LEFT JOIN users u ON c.class_teacher_id = u.id 
        WHERE 1=1";

if(!empty($search_query)){
    $sql .= " AND (c.class_name LIKE '%$search_query%' OR c.section LIKE '%$search_query%')";
}
if(!empty($year_filter)){
    $sql .= " AND c.academic_year = '$year_filter'";
}
if(!empty($level_filter)){
    $sql .= " AND c.class_level = '$level_filter'";
}
if($status_filter != 'all'){
    $sql .= " AND c.status = '$status_filter'";
}

$sql .= " ORDER BY c.status ASC, c.academic_year DESC, c.class_level ASC";
$result = $conn->query($sql);

$main_classes = [];
$courses = [];

if($result->num_rows > 0){
    while($row = $result->fetch_assoc()){
        if($row['type'] == 'Main'){
            $main_classes[] = $row;
        } else {
            $courses[] = $row;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Academics - School ERP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <style>
        .class-card {
            background: rgba(21, 46, 53, 0.6); backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 15px;
            padding: 20px; transition: all 0.3s ease; height: 100%; cursor: pointer;
            position: relative; overflow: hidden;
        }
        /* Completed Class Style */
        .class-card.inactive {
            opacity: 0.6; /* Faded look */
            filter: grayscale(0.8); /* Make it black & white */
            border: 1px dashed rgba(255, 255, 255, 0.2);
        }
        .class-card.inactive:hover {
            opacity: 1; filter: grayscale(0); border-color: #00d2d3;
        }
        
        .class-card:hover { transform: translateY(-5px); border-color: #00d2d3; box-shadow: 0 5px 15px rgba(0, 210, 211, 0.2); }
        .progress-xs { height: 6px; border-radius: 10px; background: rgba(255,255,255,0.1); margin: 15px 0; }
        .teacher-badge { background: rgba(0,0,0,0.3); padding: 5px 10px; border-radius: 20px; font-size: 0.8rem; color: #ccc; display: inline-block; }
        .nav-pills .nav-link.active { background-color: #00d2d3; color: #000; font-weight: bold; }
        .nav-pills .nav-link { color: #fff; background: rgba(255,255,255,0.05); margin-right: 10px; border: 1px solid rgba(255,255,255,0.1); }
        
        /* Badges */
        .year-badge { position: absolute; top: 10px; right: 10px; font-size: 0.7rem; background: rgba(255,255,255,0.1); padding: 2px 8px; border-radius: 4px; color: #00d2d3; border: 1px solid #00d2d3; }
        
        .status-badge { position: absolute; top: 10px; left: 10px; font-size: 0.7rem; padding: 2px 8px; border-radius: 4px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.5px; }
        .status-active { background: rgba(25, 135, 84, 0.2); color: #20c997; border: 1px solid #198754; }
        .status-inactive { background: rgba(13, 110, 253, 0.2); color: #6ea8fe; border: 1px solid #0d6efd; } /* Blue for Completed */

        .level-badge { font-size: 0.75rem; padding: 3px 8px; border-radius: 4px; background: rgba(0, 210, 211, 0.2); color: #00d2d3; display: inline-block; margin-bottom: 5px; }
        .date-badge { font-size: 0.75rem; color: #adb5bd; margin-top: 5px; display: block; }
    </style>
</head>
<body>

    <div class="wrapper">
        <?php include 'includes/sidebar.php'; ?>

        <div id="content">
            <?php include 'includes/header.php'; ?>

            <div class="container-fluid">
                
                <div class="row align-items-center mb-4">
                    <div class="col-md-3">
                        <h3 class="fw-bold text-white">Academic Management</h3>
                        <p class="text-white-50 mb-0">Classes & Sessions</p>
                    </div>
                    <div class="col-md-9">
                        <form method="GET" class="d-flex gap-2 justify-content-md-end flex-wrap mt-3 mt-md-0">
                            
                            <select name="status" class="form-select bg-dark text-white border-secondary" style="width: 130px;" onchange="this.form.submit()">
                                <option value="active" <?php if($status_filter == 'active') echo 'selected'; ?>>Ongoing</option>
                                <option value="inactive" <?php if($status_filter == 'inactive') echo 'selected'; ?>>Finished</option>
                                <option value="all" <?php if($status_filter == 'all') echo 'selected'; ?>>All</option>
                            </select>

                            <select name="level" class="form-select bg-dark text-white border-secondary" style="width: 130px;" onchange="this.form.submit()">
                                <option value="">All Levels</option>
                                <?php 
                                    if ($levels_list->num_rows > 0) {
                                        $levels_list->data_seek(0);
                                        while($l = $levels_list->fetch_assoc()): 
                                ?>
                                    <option value="<?php echo $l['class_level']; ?>" <?php if($level_filter == $l['class_level']) echo 'selected'; ?>>
                                        <?php echo $l['class_level']; ?>
                                    </option>
                                <?php endwhile; } ?>
                            </select>

                            <select name="year" class="form-select bg-dark text-white border-secondary" style="width: 130px;" onchange="this.form.submit()">
                                <option value="">All Years</option>
                                <?php 
                                    if ($years_list->num_rows > 0) {
                                        $years_list->data_seek(0);
                                        while($y = $years_list->fetch_assoc()): 
                                ?>
                                    <option value="<?php echo $y['academic_year']; ?>" <?php if($year_filter == $y['academic_year']) echo 'selected'; ?>>
                                        <?php echo $y['academic_year']; ?>
                                    </option>
                                <?php endwhile; } ?>
                            </select>

                            <div class="input-group" style="width: 200px;">
                                <input type="text" name="search" class="form-control bg-dark text-white border-secondary" placeholder="Search..." value="<?php echo htmlspecialchars($search_query); ?>">
                                <button class="btn btn-outline-info" type="submit"><i class="fas fa-search"></i></button>
                            </div>

                            <button type="button" class="btn btn-login-premium shadow-sm text-nowrap" style="background: #00d2d3; color: #000; font-weight:bold;" data-bs-toggle="modal" data-bs-target="#addClassModal">
                                <i class="fas fa-plus-circle me-2"></i> Add New
                            </button>
                        </form>
                    </div>
                </div>

                <ul class="nav nav-pills mb-4" id="pills-tab" role="tablist">
                    <li class="nav-item">
                        <button class="nav-link active" id="tab-main" data-bs-toggle="pill" data-bs-target="#pills-main">
                            <i class="fas fa-school me-2"></i> Main Classes
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link" id="tab-course" data-bs-toggle="pill" data-bs-target="#pills-course">
                            <i class="fas fa-laptop-code me-2"></i> Training Courses
                        </button>
                    </li>
                </ul>

                <div class="tab-content">
                    
                    <div class="tab-pane fade show active" id="pills-main">
                        <div class="row">
                            <?php if (!empty($main_classes)): ?>
                                <?php foreach($main_classes as $row): 
                                    $cap = $row['capacity'] > 0 ? $row['capacity'] : 1;
                                    $percent = ($row['student_count'] / $cap) * 100;
                                    $color = ($percent > 90) ? 'bg-danger' : (($percent > 70) ? 'bg-warning' : 'bg-info');
                                    
                                    $date_display = "";
                                    if (!empty($row['start_date']) && !empty($row['end_date'])) {
                                        $date_display = date('M Y', strtotime($row['start_date'])) . " - " . date('M Y', strtotime($row['end_date']));
                                    }

                                    // ** Logic Change Here **
                                    $is_active = ($row['status'] == 'active');
                                    $status_badge = $is_active 
                                        ? '<span class="status-badge status-active">ONGOING</span>' 
                                        : '<span class="status-badge status-inactive"><i class="fas fa-check-circle me-1"></i> COMPLETED</span>';
                                    $card_class = $is_active ? '' : 'inactive';
                                ?>
                                <div class="col-xl-3 col-lg-4 col-md-6 mb-4">
                                    <div class="class-card <?php echo $card_class; ?>" onclick="window.location.href='class_people.php?id=<?php echo $row['id']; ?>'">
                                        <?php echo $status_badge; ?>
                                        <div class="year-badge"><?php echo $row['academic_year']; ?></div>
                                        
                                        <div class="d-flex justify-content-between align-items-start mt-4 pt-2">
                                            <div>
                                                <?php if($row['class_level']): ?>
                                                    <span class="level-badge"><?php echo $row['class_level']; ?></span>
                                                <?php endif; ?>
                                                <h4 class="fw-bold text-white mb-0"><?php echo $row['class_name']; ?></h4>
                                                <small class="text-info text-uppercase fw-bold"><?php echo $row['section']; ?></small>
                                            </div>
                                            <div class="dropdown" onclick="event.stopPropagation();">
                                                <button class="btn btn-sm btn-link text-white-50" data-bs-toggle="dropdown"><i class="fas fa-ellipsis-v"></i></button>
                                                <ul class="dropdown-menu dropdown-menu-dark shadow">
                                                    <li><a class="dropdown-item" href="class_people.php?id=<?php echo $row['id']; ?>"><i class="fas fa-users me-2 text-success"></i> People</a></li>
                                                    <li><a class="dropdown-item" href="class_details.php?id=<?php echo $row['id']; ?>"><i class="fas fa-book-reader me-2 text-info"></i> Subjects</a></li>
                                                    <li><hr class="dropdown-divider"></li>
                                                    <li><a class="dropdown-item" href="#" onclick='openEditClassModal(<?php echo json_encode($row); ?>); return false;'><i class="fas fa-edit me-2 text-warning"></i> Edit</a></li>
                                                    <li><a class="dropdown-item text-danger" href="action/academic_action.php?delete=<?php echo $row['id']; ?>" onclick="return confirm('Delete this class?')"><i class="fas fa-trash me-2"></i> Delete</a></li>
                                                </ul>
                                            </div>
                                        </div>

                                        <div class="mt-3">
                                            <span class="teacher-badge">
                                                <i class="fas fa-chalkboard-teacher me-2 text-warning"></i> 
                                                <?php echo $row['teacher_name'] ?? 'No Teacher'; ?>
                                            </span>
                                            <?php if($date_display): ?>
                                                <small class="date-badge"><i class="far fa-calendar-alt me-1"></i> <?php echo $date_display; ?></small>
                                            <?php endif; ?>
                                        </div>

                                        <div class="progress progress-xs">
                                            <div class="progress-bar <?php echo $color; ?>" style="width: <?php echo $percent; ?>%"></div>
                                        </div>
                                        
                                        <div class="d-flex justify-content-between text-white-50 small mt-2">
                                            <span><i class="fas fa-user-graduate me-1"></i> <?php echo $row['student_count']; ?> Enrolled</span>
                                            <span>Cap: <?php echo $row['capacity']; ?></span>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="col-12 text-center text-white-50 py-5">
                                    <i class="fas fa-search fa-3x mb-3 opacity-50"></i>
                                    <h5>No classes found</h5>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="pills-course">
                        <div class="row">
                            <?php if (!empty($courses)): ?>
                                <?php foreach($courses as $row): 
                                    $cap = $row['capacity'] > 0 ? $row['capacity'] : 1;
                                    $percent = ($row['student_count'] / $cap) * 100;
                                    
                                    $date_display = "";
                                    if (!empty($row['start_date']) && !empty($row['end_date'])) {
                                        $date_display = date('M Y', strtotime($row['start_date'])) . " - " . date('M Y', strtotime($row['end_date']));
                                    }

                                    $is_active = ($row['status'] == 'active');
                                    $status_badge = $is_active 
                                        ? '<span class="status-badge status-active">ONGOING</span>' 
                                        : '<span class="status-badge status-inactive"><i class="fas fa-check-circle me-1"></i> COMPLETED</span>';
                                    $card_class = $is_active ? '' : 'inactive';
                                ?>
                                <div class="col-xl-3 col-lg-4 col-md-6 mb-4">
                                    <div class="class-card <?php echo $card_class; ?>" style="border-left: 4px solid #ffc107;" onclick="window.location.href='class_people.php?id=<?php echo $row['id']; ?>'">
                                        <?php echo $status_badge; ?>
                                        <div class="year-badge text-warning border-warning"><?php echo $row['academic_year']; ?></div>
                                        
                                        <div class="d-flex justify-content-between align-items-start mt-4 pt-2">
                                            <div>
                                                <?php if($row['class_level']): ?>
                                                    <span class="level-badge text-warning bg-warning bg-opacity-10"><?php echo $row['class_level']; ?></span>
                                                <?php endif; ?>
                                                <h5 class="fw-bold text-white mb-0"><?php echo $row['class_name']; ?></h5>
                                                <span class="badge bg-warning text-dark mt-1"><?php echo $row['section']; ?></span>
                                            </div>
                                            <div class="dropdown" onclick="event.stopPropagation();">
                                                <button class="btn btn-sm btn-link text-white-50" data-bs-toggle="dropdown"><i class="fas fa-ellipsis-v"></i></button>
                                                <ul class="dropdown-menu dropdown-menu-dark shadow">
                                                    <li><a class="dropdown-item" href="class_people.php?id=<?php echo $row['id']; ?>"><i class="fas fa-users me-2 text-success"></i> People</a></li>
                                                    <li><a class="dropdown-item" href="class_details.php?id=<?php echo $row['id']; ?>"><i class="fas fa-book-reader me-2 text-info"></i> Subjects</a></li>
                                                    <li><hr class="dropdown-divider"></li>
                                                    <li><a class="dropdown-item" href="#" onclick='openEditClassModal(<?php echo json_encode($row); ?>); return false;'><i class="fas fa-edit me-2 text-warning"></i> Edit</a></li>
                                                    <li><a class="dropdown-item text-danger" href="action/academic_action.php?delete=<?php echo $row['id']; ?>" onclick="return confirm('Delete this course?')"><i class="fas fa-trash me-2"></i> Delete</a></li>
                                                </ul>
                                            </div>
                                        </div>

                                        <div class="mt-3">
                                            <span class="teacher-badge">
                                                <i class="fas fa-chalkboard-teacher me-2 text-warning"></i> 
                                                <?php echo $row['teacher_name'] ?? 'TBA'; ?>
                                            </span>
                                            <?php if($date_display): ?>
                                                <small class="date-badge"><i class="far fa-calendar-alt me-1"></i> <?php echo $date_display; ?></small>
                                            <?php endif; ?>
                                        </div>

                                        <div class="progress progress-xs">
                                            <div class="progress-bar bg-warning" style="width: <?php echo $percent; ?>%"></div>
                                        </div>
                                        <div class="text-white-50 small text-end mt-2">
                                            <i class="fas fa-users me-1"></i> <?php echo $row['student_count']; ?> / <?php echo $row['capacity']; ?>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="col-12 text-center text-white-50 py-5">
                                    <h5>No courses found</h5>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                </div>
            </div>
            <?php include 'includes/footer.php'; ?>
        </div>
    </div>

    <div class="modal fade" id="addClassModal" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content" style="background: #152e35; color: #fff; border: 1px solid rgba(255,255,255,0.1);">
                <div class="modal-header border-0">
                    <h5 class="modal-title fw-bold">Create New Class / Course</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="action/academic_action.php">
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-3">
                                <label class="small text-white-50">Type</label>
                                <select name="class_type" class="form-select bg-dark text-white border-secondary">
                                    <option value="Main">Main Class</option>
                                    <option value="Course">Training Course</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="small text-white-50">Status</label>
                                <select name="status" class="form-select bg-dark text-white border-secondary">
                                    <option value="active" selected>Ongoing (Active)</option>
                                    <option value="inactive">Finished (Inactive)</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="small text-white-50">Academic Year</label>
                                <input type="text" name="academic_year" class="form-control bg-dark text-white border-secondary" value="<?php echo date('Y') . '-' . (date('Y')+1); ?>" required>
                            </div>
                            <div class="col-md-3">
                                <label class="small text-white-50">Level / Year</label>
                                <input type="text" name="class_level" class="form-control bg-dark text-white border-secondary" placeholder="e.g. First Year">
                            </div>
                            
                            <div class="col-md-6">
                                <label class="small text-white-50">Class Name (Major)</label>
                                <input type="text" name="class_name" class="form-control bg-dark text-white border-secondary" placeholder="e.g. Computer Science" required>
                            </div>
                            <div class="col-md-6">
                                <label class="small text-white-50">Section / Batch</label>
                                <input type="text" name="section" class="form-control bg-dark text-white border-secondary" placeholder="Room A" required>
                            </div>

                            <div class="col-md-6">
                                <label class="small text-white-50">Start Date</label>
                                <input type="date" name="start_date" class="form-control bg-dark text-white border-secondary">
                            </div>
                            <div class="col-md-6">
                                <label class="small text-white-50">End Date</label>
                                <input type="date" name="end_date" class="form-control bg-dark text-white border-secondary">
                            </div>
                            <div class="col-md-6">
                                <label class="small text-white-50">Capacity</label>
                                <input type="number" name="capacity" class="form-control bg-dark text-white border-secondary" value="30">
                            </div>
                            <div class="col-md-6">
                                <label class="small text-warning fw-bold">Class Teacher</label>
                                <select name="class_teacher_id" class="form-select bg-dark text-warning border-warning">
                                    <option value="">-- Select Teacher --</option>
                                    <?php 
                                        if ($teachers->num_rows > 0) {
                                            $teachers->data_seek(0);
                                            while($t = $teachers->fetch_assoc()): 
                                    ?>
                                        <option value="<?php echo $t['id']; ?>"><?php echo $t['full_name']; ?></option>
                                    <?php endwhile; } ?>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-0">
                        <button type="submit" name="add_class" class="btn btn-info w-100 fw-bold">Create Class</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="editClassModal" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content" style="background: #152e35; color: #fff; border: 1px solid rgba(255,255,255,0.1);">
                <div class="modal-header border-0">
                    <h5 class="modal-title fw-bold">Edit Details</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form action="action/academic_action.php" method="POST">
                    <input type="hidden" name="class_id" id="edit_class_id">
                    <input type="hidden" name="update_class" value="1">
                    
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="small text-white-50">Status</label>
                                <select name="status" id="edit_status" class="form-select bg-dark text-white border-secondary">
                                    <option value="active">Ongoing (Active)</option>
                                    <option value="inactive">Finished (Inactive)</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="small text-white-50">Academic Year</label>
                                <input type="text" name="academic_year" id="edit_academic_year" class="form-control bg-dark text-white border-secondary" required>
                            </div>
                            <div class="col-md-4">
                                <label class="small text-white-50">Level / Year</label>
                                <input type="text" name="class_level" id="edit_class_level" class="form-control bg-dark text-white border-secondary">
                            </div>
                            <div class="col-md-4">
                                <label class="small text-white-50">Capacity</label>
                                <input type="number" name="capacity" id="edit_capacity" class="form-control bg-dark text-white border-secondary">
                            </div>

                            <div class="col-md-6">
                                <label class="small text-white-50">Class Name</label>
                                <input type="text" name="class_name" id="edit_class_name" class="form-control bg-dark text-white border-secondary" required>
                            </div>
                            <div class="col-md-6">
                                <label class="small text-white-50">Section</label>
                                <input type="text" name="section" id="edit_section" class="form-control bg-dark text-white border-secondary" required>
                            </div>
                            
                            <div class="col-md-6">
                                <label class="small text-white-50">Start Date</label>
                                <input type="date" name="start_date" id="edit_start_date" class="form-control bg-dark text-white border-secondary">
                            </div>
                            <div class="col-md-6">
                                <label class="small text-white-50">End Date</label>
                                <input type="date" name="end_date" id="edit_end_date" class="form-control bg-dark text-white border-secondary">
                            </div>

                            <div class="col-12">
                                <label class="small text-warning fw-bold">Teacher</label>
                                <select name="class_teacher_id" id="edit_teacher_id" class="form-select bg-dark text-warning border-warning">
                                    <option value="">-- No Teacher Assigned --</option>
                                    <?php 
                                        if ($teachers->num_rows > 0) {
                                            $teachers->data_seek(0); 
                                            while($t = $teachers->fetch_assoc()){ 
                                                echo "<option value='".$t['id']."'>".$t['full_name']."</option>"; 
                                            } 
                                        }
                                    ?>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-0">
                        <button type="submit" class="btn btn-warning fw-bold w-100">Update Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        document.getElementById('sidebarCollapse').addEventListener('click', function () {
            document.getElementById('sidebar').classList.toggle('active');
        });

        function openEditClassModal(data) {
            document.getElementById('edit_class_id').value = data.id;
            document.getElementById('edit_academic_year').value = data.academic_year;
            document.getElementById('edit_class_level').value = data.class_level; 
            document.getElementById('edit_class_name').value = data.class_name;
            document.getElementById('edit_section').value = data.section;
            document.getElementById('edit_capacity').value = data.capacity;
            document.getElementById('edit_teacher_id').value = data.class_teacher_id;
            document.getElementById('edit_start_date').value = data.start_date;
            document.getElementById('edit_end_date').value = data.end_date;
            
            // Populate Status
            document.getElementById('edit_status').value = data.status ? data.status : 'active';
            
            // Fixed Modal Opening
            const modalElement = document.getElementById('editClassModal');
            const modal = bootstrap.Modal.getOrCreateInstance(modalElement);
            modal.show();
        }

        <?php if(isset($_SESSION['success'])): ?>
            Swal.fire({
                icon: 'success', title: 'Success', text: '<?php echo $_SESSION['success']; ?>',
                background: '#152e35', color: '#fff', confirmButtonColor: '#00d2d3'
            });
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>
    </script>
</body>
</html>