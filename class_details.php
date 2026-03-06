<?php
session_start();
include 'core/db.php';

if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit(); }
if (!isset($_GET['id'])) { header("Location: academics.php"); exit(); }

$class_id = $_GET['id'];
$page = 'academics';

$class_info = $conn->query("SELECT * FROM classes WHERE id = $class_id")->fetch_assoc();

$subjects_sql = "SELECT cs.id as link_id, s.subject_name, s.subject_code, s.type, u.full_name as teacher_name, cs.teacher_id 
                 FROM class_subjects cs 
                 JOIN subjects s ON cs.subject_id = s.id 
                 LEFT JOIN users u ON cs.teacher_id = u.id 
                 WHERE cs.class_id = $class_id";
$subjects = $conn->query($subjects_sql);

$timetable_sql = "SELECT t.*, s.subject_name, s.subject_code 
                  FROM timetables t 
                  JOIN subjects s ON t.subject_id = s.id 
                  WHERE t.class_id = $class_id 
                  ORDER BY FIELD(day_of_week, 'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'), t.start_time";
$timetable = $conn->query($timetable_sql);

$teachers = $conn->query("SELECT id, full_name FROM users WHERE role IN ('teacher', 'staff') AND status='active'");

$all_subjects = $conn->query("SELECT * FROM subjects ORDER BY subject_name ASC");

$class_subjects_list = $conn->query("SELECT s.id, s.subject_name FROM class_subjects cs JOIN subjects s ON cs.subject_id = s.id WHERE cs.class_id = $class_id");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo $class_info['class_name']; ?> - Details</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <style>
        .header-card {
            background: linear-gradient(135deg, #152e35 0%, #00d2d3 150%);
            border-radius: 15px; padding: 25px; color: white; margin-bottom: 25px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        .table-glass th { background: rgba(0,210,211,0.15) !important; color: #fff; }
        .table-glass td { color: #ccc; vertical-align: middle; }
        
        .tt-card {
            background: rgba(255,255,255,0.05); border-left: 4px solid #00d2d3;
            margin-bottom: 10px; padding: 10px 15px; border-radius: 5px;
            transition: 0.2s;
            position: relative;
        }
        .tt-card:hover { background: rgba(255,255,255,0.1); transform: translateX(5px); }
        .day-header { color: #00d2d3; font-weight: bold; margin-top: 20px; border-bottom: 1px solid rgba(255,255,255,0.1); padding-bottom: 5px; }
        .action-icon { cursor: pointer; transition: 0.2s; }
        .action-icon:hover { transform: scale(1.2); }
    </style>
</head>
<body>

    <div class="wrapper">
        <?php include 'includes/sidebar.php'; ?>

        <div id="content">
            <?php include 'includes/header.php'; ?>

            <div class="container-fluid">
                
                <div class="header-card d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-white-50 text-uppercase"><?php echo $class_info['type']; ?></h6>
                        <h2 class="fw-bold mb-0"><?php echo $class_info['class_name']; ?> <span class="fs-5 opacity-75">(<?php echo $class_info['section']; ?>)</span></h2>
                        <div class="mt-2"><i class="fas fa-users me-2"></i> Capacity: <?php echo $class_info['capacity']; ?> Students</div>
                    </div>
                    <div>
                        <button class="btn btn-outline-light me-2" onclick='editClass(<?php echo json_encode($class_info); ?>)'>
                            <i class="fas fa-edit me-2"></i> Edit Class
                        </button>
                        <a href="academics.php" class="btn btn-outline-light"><i class="fas fa-arrow-left me-2"></i> Back</a>
                    </div>
                </div>

                <ul class="nav nav-pills mb-4" id="pills-tab" role="tablist">
                    <li class="nav-item">
                        <button class="nav-link active fw-bold" id="tab-subjects" data-bs-toggle="pill" data-bs-target="#pills-subjects">
                            <i class="fas fa-book me-2"></i> Subjects & Teachers
                        </button>
                    </li>
                    <li class="nav-item ms-2">
                        <button class="nav-link fw-bold" id="tab-timetable" data-bs-toggle="pill" data-bs-target="#pills-timetable">
                            <i class="fas fa-calendar-alt me-2"></i> Timetable
                        </button>
                    </li>
                </ul>

                <div class="tab-content">
                    
                    <div class="tab-pane fade show active" id="pills-subjects">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5 class="text-white">Assigned Subjects</h5>
                            <button class="btn btn-info fw-bold text-dark shadow-sm" data-bs-toggle="modal" data-bs-target="#assignSubjectModal">
                                <i class="fas fa-plus me-2"></i> Assign Subject
                            </button>
                        </div>

                        <div class="card-custom p-0 table-responsive">
                            <table class="table table-glass mb-0">
                                <thead>
                                    <tr>
                                        <th>Subject Name</th>
                                        <th>Code</th>
                                        <th>Type</th>
                                        <th>Assigned Teacher</th>
                                        <th class="text-end">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if($subjects->num_rows > 0): ?>
                                        <?php while($sub = $subjects->fetch_assoc()): ?>
                                        <tr>
                                            <td class="fw-bold text-white"><?php echo $sub['subject_name']; ?></td>
                                            <td><span class="badge bg-secondary font-monospace"><?php echo $sub['subject_code']; ?></span></td>
                                            <td><?php echo $sub['type']; ?></td>
                                            <td>
                                                <?php if($sub['teacher_name']): ?>
                                                    <span class="text-info"><i class="fas fa-chalkboard-teacher me-1"></i> <?php echo $sub['teacher_name']; ?></span>
                                                <?php else: ?>
                                                    <span class="text-white-50">Not Assigned</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-end">
                                                <button class="btn btn-sm btn-outline-info me-1" onclick='editSubjectAssignment(<?php echo json_encode($sub); ?>)'>
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <a href="action/academic_action.php?remove_subject=<?php echo $sub['link_id']; ?>&cid=<?php echo $class_id; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Remove subject from this class?')"><i class="fas fa-trash"></i></a>
                                            </td>
                                        </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr><td colspan="5" class="text-center text-white-50 py-4">No subjects assigned yet.</td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="pills-timetable">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5 class="text-white">Weekly Schedule</h5>
                            <button class="btn btn-warning fw-bold text-dark shadow-sm" data-bs-toggle="modal" data-bs-target="#addTimeModal">
                                <i class="fas fa-plus me-2"></i> Add Schedule
                            </button>
                        </div>

                        <div class="row">
                            <?php 
                            $current_day = "";
                            if($timetable->num_rows > 0):
                                while($tt = $timetable->fetch_assoc()): 
                                    if($current_day != $tt['day_of_week']):
                                        if($current_day != "") echo '</div></div>'; 
                                        $current_day = $tt['day_of_week'];
                                        echo '<div class="col-md-6 col-lg-4 mb-4">
                                                <div class="card-custom h-100">
                                                <div class="day-header text-uppercase">'.$current_day.'</div>';
                                    endif;
                            ?>
                                <div class="tt-card d-flex justify-content-between align-items-center">
                                    <div class="flex-grow-1">
                                        <div class="small text-warning font-monospace">
                                            <?php echo date('h:i A', strtotime($tt['start_time'])); ?> - 
                                            <?php echo date('h:i A', strtotime($tt['end_time'])); ?>
                                        </div>
                                        <div class="fw-bold text-white"><?php echo $tt['subject_name']; ?></div>
                                        <div class="small text-white-50"><i class="fas fa-map-marker-alt me-1"></i> <?php echo $tt['room_number']; ?></div>
                                    </div>
                                    <div class="ms-2">
                                        <span class="action-icon text-info me-2" onclick='editTimetable(<?php echo json_encode($tt); ?>)'>
                                            <i class="fas fa-edit"></i>
                                        </span>
                                        <a href="action/academic_action.php?delete_timetable=<?php echo $tt['id']; ?>&cid=<?php echo $class_id; ?>" class="action-icon text-danger" onclick="return confirm('Remove entry?')">
                                            <i class="fas fa-times"></i>
                                        </a>
                                    </div>
                                </div>
                            <?php 
                                endwhile; 
                                echo '</div></div>'; 
                            else:
                            ?>
                                <div class="col-12 text-center text-white-50 py-5">No timetable entries found.</div>
                            <?php endif; ?>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="assignSubjectModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content" style="background: #152e35; color: #fff; border: 1px solid rgba(255,255,255,0.1);">
                <div class="modal-header border-0">
                    <h5 class="modal-title fw-bold">Assign Subject to Class</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form action="action/academic_action.php" method="POST">
                    <input type="hidden" name="class_id" value="<?php echo $class_id; ?>">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="small text-white-50">Select Subject</label>
                            <select name="subject_id" class="form-select bg-dark text-white border-secondary" required>
                                <option value="">-- Choose Subject --</option>
                                <?php while($sb = $all_subjects->fetch_assoc()): ?>
                                    <option value="<?php echo $sb['id']; ?>">
                                        <?php echo $sb['subject_name']; ?> (<?php echo $sb['subject_code']; ?>)
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label class="small text-white-50">Assign Teacher (Optional)</label>
                            <select name="teacher_id" class="form-select bg-dark text-white border-secondary">
                                <option value="">-- No Teacher Yet --</option>
                                <?php 
                                $teachers->data_seek(0);
                                while($t = $teachers->fetch_assoc()): ?>
                                    <option value="<?php echo $t['id']; ?>"><?php echo $t['full_name']; ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer border-0">
                        <button type="submit" name="assign_subject" class="btn btn-info fw-bold w-100">Save Assignment</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="editAssignmentModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content" style="background: #152e35; color: #fff; border: 1px solid rgba(255,255,255,0.1);">
                <div class="modal-header border-0">
                    <h5 class="modal-title fw-bold">Edit Teacher Assignment</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form action="action/academic_action.php" method="POST">
                    <input type="hidden" name="class_id" value="<?php echo $class_id; ?>">
                    <input type="hidden" name="link_id" id="edit_link_id">
                    <input type="hidden" name="update_class_subject" value="1">
                    
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="small text-white-50">Subject</label>
                            <input type="text" id="edit_subject_name" class="form-control bg-dark text-white border-secondary" readonly>
                        </div>
                        <div class="mb-3">
                            <label class="small text-white-50">Change Teacher</label>
                            <select name="teacher_id" id="edit_teacher_id" class="form-select bg-dark text-white border-secondary">
                                <option value="">-- No Teacher --</option>
                                <?php 
                                $teachers->data_seek(0);
                                while($t = $teachers->fetch_assoc()): ?>
                                    <option value="<?php echo $t['id']; ?>"><?php echo $t['full_name']; ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer border-0">
                        <button type="submit" class="btn btn-info fw-bold w-100">Update Assignment</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="addTimeModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content" style="background: #152e35; color: #fff; border: 1px solid rgba(255,255,255,0.1);">
                <div class="modal-header border-0">
                    <h5 class="modal-title fw-bold">Add Schedule Entry</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form action="action/academic_action.php" method="POST">
                    <input type="hidden" name="class_id" value="<?php echo $class_id; ?>">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="small text-white-50">Select Subject</label>
                            <select name="subject_id" class="form-select bg-dark text-white border-secondary" required>
                                <?php 
                                $class_subjects_list->data_seek(0);
                                if($class_subjects_list->num_rows > 0): ?>
                                    <?php while($s = $class_subjects_list->fetch_assoc()): ?>
                                        <option value="<?php echo $s['id']; ?>"><?php echo $s['subject_name']; ?></option>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <option value="">No subjects assigned yet</option>
                                <?php endif; ?>
                            </select>
                        </div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="small text-white-50">Day</label>
                                <select name="day_of_week" class="form-select bg-dark text-white border-secondary">
                                    <option value="Monday">Monday</option>
                                    <option value="Tuesday">Tuesday</option>
                                    <option value="Wednesday">Wednesday</option>
                                    <option value="Thursday">Thursday</option>
                                    <option value="Friday">Friday</option>
                                    <option value="Saturday">Saturday</option>
                                    <option value="Sunday">Sunday</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="small text-white-50">Room No.</label>
                                <input type="text" name="room_number" class="form-control bg-dark text-white border-secondary" placeholder="101">
                            </div>
                            <div class="col-md-6">
                                <label class="small text-white-50">Start Time</label>
                                <input type="time" name="start_time" class="form-control bg-dark text-white border-secondary" required>
                            </div>
                            <div class="col-md-6">
                                <label class="small text-white-50">End Time</label>
                                <input type="time" name="end_time" class="form-control bg-dark text-white border-secondary" required>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-0">
                        <button type="submit" name="add_timetable" class="btn btn-warning fw-bold text-dark w-100">Add to Schedule</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="editTimeModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content" style="background: #152e35; color: #fff; border: 1px solid rgba(255,255,255,0.1);">
                <div class="modal-header border-0">
                    <h5 class="modal-title fw-bold">Edit Schedule</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form action="action/academic_action.php" method="POST">
                    <input type="hidden" name="class_id" value="<?php echo $class_id; ?>">
                    <input type="hidden" name="timetable_id" id="edit_tt_id">
                    <input type="hidden" name="update_timetable" value="1">
                    
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="small text-white-50">Subject</label>
                            <select name="subject_id" id="edit_tt_subject" class="form-select bg-dark text-white border-secondary" required>
                                <?php 
                                $class_subjects_list->data_seek(0);
                                while($s = $class_subjects_list->fetch_assoc()): ?>
                                    <option value="<?php echo $s['id']; ?>"><?php echo $s['subject_name']; ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="small text-white-50">Day</label>
                                <select name="day_of_week" id="edit_tt_day" class="form-select bg-dark text-white border-secondary">
                                    <option value="Monday">Monday</option>
                                    <option value="Tuesday">Tuesday</option>
                                    <option value="Wednesday">Wednesday</option>
                                    <option value="Thursday">Thursday</option>
                                    <option value="Friday">Friday</option>
                                    <option value="Saturday">Saturday</option>
                                    <option value="Sunday">Sunday</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="small text-white-50">Room No.</label>
                                <input type="text" name="room_number" id="edit_tt_room" class="form-control bg-dark text-white border-secondary">
                            </div>
                            <div class="col-md-6">
                                <label class="small text-white-50">Start Time</label>
                                <input type="time" name="start_time" id="edit_tt_start" class="form-control bg-dark text-white border-secondary" required>
                            </div>
                            <div class="col-md-6">
                                <label class="small text-white-50">End Time</label>
                                <input type="time" name="end_time" id="edit_tt_end" class="form-control bg-dark text-white border-secondary" required>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-0">
                        <button type="submit" class="btn btn-warning fw-bold text-dark w-100">Update Schedule</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="editClassModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content" style="background: #152e35; color: #fff; border: 1px solid rgba(255,255,255,0.1);">
                <div class="modal-header border-0">
                    <h5 class="modal-title fw-bold">Edit Class Details</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form action="action/academic_action.php" method="POST">
                    <input type="hidden" name="class_id" value="<?php echo $class_id; ?>">
                    <input type="hidden" name="update_class" value="1">
                    
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="small text-white-50">Class Name</label>
                            <input type="text" name="class_name" id="edit_c_name" class="form-control bg-dark text-white border-secondary" required>
                        </div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="small text-white-50">Section</label>
                                <input type="text" name="section" id="edit_c_section" class="form-control bg-dark text-white border-secondary">
                            </div>
                            <div class="col-md-6">
                                <label class="small text-white-50">Capacity</label>
                                <input type="number" name="capacity" id="edit_c_capacity" class="form-control bg-dark text-white border-secondary">
                            </div>
                            <div class="col-md-12">
                                <label class="small text-white-50">Class Level</label>
                                <input type="text" name="class_level" id="edit_c_level" class="form-control bg-dark text-white border-secondary">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-0">
                        <button type="submit" class="btn btn-info fw-bold w-100">Save Changes</button>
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

        const urlParams = new URLSearchParams(window.location.search);
        const activeTab = urlParams.get('tab');
        if(activeTab === 'timetable'){
            new bootstrap.Tab(document.getElementById('tab-timetable')).show();
        }

        function editClass(data) {
            document.getElementById('edit_c_name').value = data.class_name;
            document.getElementById('edit_c_section').value = data.section;
            document.getElementById('edit_c_capacity').value = data.capacity;
            document.getElementById('edit_c_level').value = data.class_level;
            new bootstrap.Modal(document.getElementById('editClassModal')).show();
        }

        function editSubjectAssignment(data) {
            document.getElementById('edit_link_id').value = data.link_id;
            document.getElementById('edit_subject_name').value = data.subject_name;
            document.getElementById('edit_teacher_id').value = data.teacher_id;
            new bootstrap.Modal(document.getElementById('editAssignmentModal')).show();
        }

        function editTimetable(data) {
            document.getElementById('edit_tt_id').value = data.id;
            document.getElementById('edit_tt_subject').value = data.subject_id;
            document.getElementById('edit_tt_day').value = data.day_of_week;
            document.getElementById('edit_tt_start').value = data.start_time;
            document.getElementById('edit_tt_end').value = data.end_time;
            document.getElementById('edit_tt_room').value = data.room_number;
            new bootstrap.Modal(document.getElementById('editTimeModal')).show();
        }

        <?php if(isset($_SESSION['success'])): ?>
            Swal.fire({
                icon: 'success', title: 'Success', text: '<?php echo $_SESSION['success']; ?>',
                background: '#152e35', color: '#fff', confirmButtonColor: '#00d2d3'
            });
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>

        <?php if(isset($_SESSION['error'])): ?>
            Swal.fire({
                icon: 'error', title: 'Error', text: '<?php echo $_SESSION['error']; ?>',
                background: '#152e35', color: '#fff'
            });
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>
    </script>
</body>
</html>