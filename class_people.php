<?php
session_start();
include 'core/db.php';

// Login Check
if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit(); }
if (!isset($_GET['id'])) { header("Location: academics.php"); exit(); }

$class_id = $_GET['id'];
$page = 'academics';

// 1. Fetch Class Info & Teacher
$sql_class = "SELECT c.*, u.full_name as teacher_name, u.avatar as teacher_photo, u.phone as teacher_phone 
              FROM classes c 
              LEFT JOIN users u ON c.class_teacher_id = u.id 
              WHERE c.id = $class_id";
$class_info = $conn->query($sql_class)->fetch_assoc();

// 2. Fetch Students based on Class Type (JAVIC UPDATED LOGIC)
if ($class_info['type'] == 'Main') {
    // Main Class: Fetch directly from students table
    $sql_students = "SELECT * FROM students WHERE class_id = $class_id AND status = 'active' ORDER BY full_name ASC";
} else {
    // Training Course: Fetch from student_courses join table
    $sql_students = "SELECT s.* FROM students s 
                     JOIN student_courses sc ON s.id = sc.student_id 
                     WHERE sc.class_id = $class_id AND s.status = 'active' 
                     ORDER BY s.full_name ASC";
}

$students = $conn->query($sql_students);

// Count Statistics
$student_count = $students->num_rows;
$capacity = $class_info['capacity'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo $class_info['class_name']; ?> - People</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <style>
        .teacher-card {
            background: linear-gradient(135deg, #152e35 0%, #006266 100%);
            border: 1px solid rgba(0,210,211,0.3);
            border-radius: 15px; padding: 20px; color: white;
            display: flex; align-items: center; margin-bottom: 25px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        .teacher-img {
            width: 80px; height: 80px; border-radius: 50%; object-fit: cover;
            border: 3px solid #00d2d3; margin-right: 20px;
        }
        .student-card {
            background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1);
            border-radius: 10px; padding: 15px; transition: 0.3s; position: relative;
        }
        .student-card:hover { transform: translateY(-5px); background: rgba(255,255,255,0.1); border-color: #00d2d3; }
        .std-avatar { width: 60px; height: 60px; border-radius: 50%; object-fit: cover; border: 2px solid rgba(255,255,255,0.2); }
        .action-dots { position: absolute; top: 10px; right: 10px; cursor: pointer; }
        .dropdown-toggle::after { display: none; }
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
                        <nav aria-label="breadcrumb">
                            <ol class="breadcrumb mb-1">
                                <li class="breadcrumb-item"><a href="academics.php" class="text-info text-decoration-none">Academics</a></li>
                                <li class="breadcrumb-item text-white-50"><?php echo $class_info['type']; ?></li>
                                <li class="breadcrumb-item active text-white" aria-current="page"><?php echo $class_info['class_name']; ?></li>
                            </ol>
                        </nav>
                        <h3 class="fw-bold text-white">Class People</h3>
                    </div>
                    <div>
                        <a href="class_details.php?id=<?php echo $class_id; ?>" class="btn btn-outline-info me-2 shadow-sm">
                            <i class="fas fa-book me-2"></i> Subjects & Schedule
                        </a>
                        <button class="btn btn-primary fw-bold shadow-sm" onclick="window.location.href='class_assign.php?class_id=<?php echo $class_id; ?>'">
                            <i class="fas fa-user-plus me-2"></i> Add Student
                        </button>
                    </div>
                </div>

                <div class="teacher-card">
                    <img src="<?php echo !empty($class_info['teacher_photo']) ? $class_info['teacher_photo'] : 'assets/img/default_user.png'; ?>" class="teacher-img">
                    <div class="flex-grow-1">
                        <small class="text-info text-uppercase fw-bold ls-1">Class Teacher</small>
                        <h3 class="fw-bold mb-1"><?php echo $class_info['teacher_name'] ?? 'Not Assigned'; ?></h3>
                        <div class="text-white-50 small">
                            <i class="fas fa-phone-alt me-2"></i> <?php echo $class_info['teacher_phone'] ?? 'No Phone'; ?>
                        </div>
                    </div>
                    <div class="text-end px-3 border-start border-secondary">
                        <div class="h2 fw-bold text-warning mb-0"><?php echo $student_count; ?></div>
                        <div class="small text-white-50">Students</div>
                    </div>
                    <div class="text-end px-3 border-start border-secondary">
                        <div class="h2 fw-bold text-white mb-0"><?php echo $capacity; ?></div>
                        <div class="small text-white-50">Capacity</div>
                    </div>
                </div>

                <h5 class="text-white mb-3">Enrolled Students</h5>
                <div class="row">
                    <?php if($student_count > 0): ?>
                        <?php while($std = $students->fetch_assoc()): ?>
                        <div class="col-xl-3 col-lg-4 col-md-6 mb-4">
                            <div class="student-card h-100">
                                
                                <div class="dropdown action-dots">
                                    <button class="btn btn-link text-white-50 p-0 dropdown-toggle" data-bs-toggle="dropdown">
                                        <i class="fas fa-ellipsis-v"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-dark shadow">
                                        <li><a class="dropdown-item" href="student_profile.php?id=<?php echo $std['id']; ?>"><i class="fas fa-id-badge me-2 text-info"></i> View Profile</a></li>
                                        <li><hr class="dropdown-divider"></li>
                                        <li>
                                            <a class="dropdown-item text-danger" href="#" 
                                               onclick="confirmRemove(<?php echo $std['id']; ?>, '<?php echo htmlspecialchars($std['full_name'], ENT_QUOTES); ?>', <?php echo $class_id; ?>); return false;">
                                                <i class="fas fa-user-minus me-2"></i> Remove from Class
                                            </a>
                                        </li>
                                    </ul>
                                </div>

                                <div class="d-flex align-items-center mb-3">
                                    <img src="<?php echo !empty($std['photo']) ? $std['photo'] : 'assets/img/default_student.png'; ?>" class="std-avatar me-3">
                                    <div>
                                        <h6 class="fw-bold text-white mb-0"><?php echo $std['full_name']; ?></h6>
                                        <small class="text-info"><?php echo $std['admission_no']; ?></small>
                                    </div>
                                </div>
                                
                                <div class="small text-white-50 border-top border-secondary pt-2 mt-2">
                                    <div class="mb-1"><i class="fas fa-user-friends me-2 text-warning"></i> <?php echo $std['parent_name']; ?></div>
                                    <div><i class="fas fa-phone me-2 text-success"></i> <?php echo $std['parent_phone']; ?></div>
                                </div>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="col-12 text-center py-5">
                            <i class="fas fa-user-graduate fa-3x text-white-50 mb-3 opacity-25"></i>
                            <h5 class="text-white-50">No students enrolled yet.</h5>
                            <button class="btn btn-sm btn-outline-info mt-2" onclick="window.location.href='class_assign.php?class_id=<?php echo $class_id; ?>'">Add Student Now</button>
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

        // --- SMART REMOVE FUNCTION ---
        function confirmRemove(studentId, studentName, classId) {
            Swal.fire({
                title: 'Are you sure?',
                text: "Remove " + studentName + " from this class?",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, remove!',
                background: '#152e35', 
                color: '#fff'
            }).then((result) => {
                if (result.isConfirmed) {
                    // Check Class Type from PHP
                    var classType = '<?php echo $class_info['type']; ?>';
                    
                    if(classType === 'Main') {
                        // Main Class: Just Unassign
                        window.location.href = `action/academic_action.php?remove_student=${studentId}&cid=${classId}`;
                    } else {
                        // Course: Delete from Join Table
                        window.location.href = `action/academic_action.php?remove_course_student=1&sid=${studentId}&cid=${classId}`;
                    }
                }
            });
        }

        <?php if(isset($_SESSION['success'])): ?>
            Swal.fire({
                icon: 'success', title: 'Success', text: '<?php echo $_SESSION['success']; ?>',
                background: '#152e35', color: '#fff', timer: 1500, showConfirmButton: false
            });
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>
    </script>
</body>
</html>