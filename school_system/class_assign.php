<?php
session_start();
include 'core/db.php';

// Login Check
if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit(); }

// ID မပါလာရင် Academic Page ကို ပြန်မောင်းမယ်
if (!isset($_GET['class_id'])) { header("Location: academics.php"); exit(); }

$class_id = $_GET['class_id'];
$page = 'academics';

// 1. Get Class Info (Target Class)
$class_qry = $conn->query("SELECT * FROM classes WHERE id = $class_id");
if($class_qry->num_rows == 0) { header("Location: academics.php"); exit(); } // Invalid ID check
$class = $class_qry->fetch_assoc();

// 2. Fetch Students (Active Only)
$std_sql = "SELECT s.id, s.full_name, s.admission_no, c.class_name 
            FROM students s 
            LEFT JOIN classes c ON s.class_id = c.id 
            WHERE s.status = 'active' 
            ORDER BY s.full_name ASC";
$students_result = $conn->query($std_sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Assign to <?php echo $class['class_name']; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <style>
        .scrollable-list {
            max-height: 60vh;
            overflow-y: auto;
            background: rgba(0,0,0,0.2);
            border-radius: 10px;
            padding: 10px;
            border: 1px solid rgba(255,255,255,0.1);
        }
        .student-item {
            display: flex; align-items: center; padding: 12px;
            border-bottom: 1px solid rgba(255,255,255,0.05);
            transition: 0.2s; border-radius: 5px;
        }
        .student-item:hover { background: rgba(255,255,255,0.05); }
        
        .form-check-input:checked { background-color: #00d2d3; border-color: #00d2d3; }
        .form-check-input { width: 1.3em; height: 1.3em; margin-top: 0.3em; cursor: pointer; }
        
        /* Target Card Design */
        .target-card {
            background: linear-gradient(135deg, #152e35 0%, #006266 100%);
            border: 2px solid #00d2d3; /* Highlighted Border */
            box-shadow: 0 0 15px rgba(0, 210, 211, 0.3);
        }
    </style>
</head>
<body>

    <script>
        document.addEventListener("DOMContentLoaded", function() {
            var loader = document.getElementById('sci-fi-loader');
            if(loader) { loader.style.display = 'none'; }
        });
    </script>

    <div class="wrapper">
        <?php include 'includes/sidebar.php'; ?>

        <div id="content">
            <?php include 'includes/header.php'; ?>

            <div class="container-fluid">
                
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h6 class="text-info text-uppercase fw-bold ls-1 mb-1">Class Assignment</h6>
                        <h2 class="fw-bold text-white">
                            Adding Students to <span class="text-warning border-bottom border-warning pb-1"><?php echo $class['class_name']; ?></span>
                        </h2>
                    </div>
                    <a href="class_people.php?id=<?php echo $class_id; ?>" class="btn btn-outline-light">
                        <i class="fas fa-arrow-left me-2"></i> Back to List
                    </a>
                </div>

                <form method="POST" action="action/academic_action.php">
                    <input type="hidden" name="class_id" value="<?php echo $class_id; ?>">
                    <input type="hidden" name="bulk_assign" value="1">
                    
                    <div class="row">
                        <div class="col-md-8">
                            <div class="card-custom h-100">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <h5 class="text-white mb-0">Select Students from Database</h5>
                                    <button type="button" class="btn btn-sm btn-outline-info" onclick="toggleAll()">
                                        <i class="fas fa-check-double me-1"></i> Select All
                                    </button>
                                </div>

                                <div class="mb-3 position-relative">
                                    <input type="text" id="studentSearch" class="form-control bg-dark text-white border-secondary ps-5" placeholder="Type name or ID to search...">
                                    <i class="fas fa-search position-absolute text-white-50" style="top: 12px; left: 15px;"></i>
                                </div>
                                
                                <div class="scrollable-list" id="studentList">
                                    <?php if ($students_result->num_rows > 0): ?>
                                        <?php while($row = $students_result->fetch_assoc()): ?>
                                            <div class="student-item">
                                                <div class="form-check w-100 m-0">
                                                    <input class="form-check-input student-checkbox" type="checkbox" name="student_ids[]" value="<?php echo $row['id']; ?>" id="std_<?php echo $row['id']; ?>">
                                                    <label class="form-check-label d-flex align-items-center ps-2 w-100" for="std_<?php echo $row['id']; ?>" style="cursor: pointer;">
                                                        <div class="ms-3">
                                                            <span class="text-white fw-bold d-block student-name"><?php echo $row['full_name']; ?></span>
                                                            <span class="text-white-50 small student-id"><?php echo $row['admission_no']; ?></span>
                                                        </div>
                                                        <div class="ms-auto text-end">
                                                            <?php 
                                                                // Logic to show current status
                                                                if(!empty($row['class_name'])) {
                                                                    if($class['type'] == 'Main') {
                                                                        echo '<span class="badge bg-secondary" title="Will be moved">Current: '.$row['class_name'].'</span>';
                                                                    } else {
                                                                        echo '<span class="badge bg-secondary">Main: '.$row['class_name'].'</span>';
                                                                    }
                                                                } else {
                                                                    echo '<span class="badge bg-success bg-opacity-25 text-success">New Student</span>';
                                                                }
                                                            ?>
                                                        </div>
                                                    </label>
                                                </div>
                                            </div>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <p class="text-white-50 text-center py-5">No active students found.</p>
                                    <?php endif; ?>
                                    
                                    <p id="noResults" class="text-white-50 text-center py-4 d-none">No students found.</p>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="card shadow-lg target-card text-white p-4 sticky-top" style="top: 20px; border-radius: 15px;">
                                <div class="text-center mb-4">
                                    <div class="bg-info bg-opacity-25 rounded-circle d-inline-flex p-3 mb-3">
                                        <i class="fas fa-bullseye fa-2x text-info"></i>
                                    </div>
                                    <h6 class="text-white-50 text-uppercase mb-1">Target Destination</h6>
                                    <h3 class="fw-bold mb-0 text-info"><?php echo $class['class_name']; ?></h3>
                                    <span class="badge bg-light text-dark mt-2"><?php echo $class['section']; ?></span>
                                </div>
                                
                                <?php if($class['type'] == 'Main'): ?>
                                    <div class="alert alert-warning small border-0 text-dark mb-4">
                                        <i class="fas fa-exclamation-triangle me-2"></i> 
                                        <strong>Main Class Mode:</strong> <br>
                                        Students selected will be <u>moved</u> from their old class to this one.
                                    </div>
                                <?php else: ?>
                                    <div class="alert alert-info small border-0 bg-info text-dark mb-4">
                                        <i class="fas fa-info-circle me-2"></i> 
                                        <strong>Course Mode:</strong> <br>
                                        Students can join this course even if they are in another Main Class.
                                    </div>
                                <?php endif; ?>

                                <button type="submit" class="btn btn-light fw-bold w-100 py-3 shadow hover-scale">
                                    <i class="fas fa-user-plus me-2"></i> Add Selected Students
                                </button>
                            </div>
                        </div>
                    </div>
                </form>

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

        window.onload = function() {
            var loader = document.getElementById('sci-fi-loader');
            if(loader) { loader.style.display = 'none'; }
        };

        function toggleAll() {
            var checkboxes = document.querySelectorAll('.student-checkbox');
            // Only toggle visible ones
            var visibleCheckboxes = Array.from(checkboxes).filter(cb => cb.closest('.student-item').style.display !== 'none');
            
            if(visibleCheckboxes.length > 0) {
                var firstChecked = visibleCheckboxes[0].checked;
                visibleCheckboxes.forEach(function(checkbox) {
                    checkbox.checked = !firstChecked;
                });
            }
        }

        // Search Logic
        document.getElementById('studentSearch').addEventListener('keyup', function() {
            var filter = this.value.toLowerCase();
            var items = document.querySelectorAll('.student-item');
            var hasVisible = false;

            items.forEach(function(item) {
                var name = item.querySelector('.student-name').innerText.toLowerCase();
                var id = item.querySelector('.student-id').innerText.toLowerCase();
                
                if (name.includes(filter) || id.includes(filter)) {
                    item.style.display = "flex";
                    hasVisible = true;
                } else {
                    item.style.display = "none";
                }
            });

            var noResultsMsg = document.getElementById('noResults');
            if(hasVisible) {
                noResultsMsg.classList.add('d-none');
            } else {
                noResultsMsg.classList.remove('d-none');
            }
        });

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