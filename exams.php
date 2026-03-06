<?php
session_start();
// Database path ကိုတော့ မူလအတိုင်းထားထားပါတယ် (တကယ်လို့ db.php ကလည်း includes ထဲမှာဆိုရင် includes/db.php လို့ပြင်ပါ)
include 'core/db.php'; 

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$page = 'exams';

// --- INSERT LOGIC (Exam အသစ်ထည့်ခြင်း) ---
if (isset($_POST['add_exam'])) {
    $exam_name = $_POST['exam_name'];
    $class_id = $_POST['class_id'];
    $exam_date = $_POST['exam_date'];
    $description = $_POST['description'];

    $stmt = $conn->prepare("INSERT INTO exams (exam_name, class_id, exam_date, description) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("siss", $exam_name, $class_id, $exam_date, $description);
    
    if ($stmt->execute()) {
        $_SESSION['success'] = "New exam scheduled successfully.";
    } else {
        $_SESSION['error'] = "Failed to schedule exam.";
    }
    header("Location: exams.php");
    exit();
}

// --- DELETE LOGIC (Exam ဖျက်ခြင်း) ---
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM exams WHERE id = ?");
    $stmt->bind_param("i", $id);
    if($stmt->execute()){
        $_SESSION['success'] = "Exam deleted successfully.";
    }
    header("Location: exams.php");
    exit();
}

// --- SELECT LOGIC (ဒေတာဆွဲထုတ်ခြင်း) ---
$exams_res = $conn->query("SELECT e.*, c.class_name, c.section 
                           FROM exams e 
                           LEFT JOIN classes c ON e.class_id = c.id 
                           ORDER BY e.exam_date DESC");

$classes = $conn->query("SELECT * FROM classes ORDER BY class_name ASC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Examinations - School ERP</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <style>
        /* Card Design Style */
        .exam-card {
            background: rgba(21, 46, 53, 0.85);
            border: 1px solid rgba(0, 210, 211, 0.2);
            border-radius: 10px;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
            backdrop-filter: blur(10px);
        }
        .exam-card:hover {
            transform: translateY(-5px);
            border-color: #00d2d3;
            box-shadow: 0 5px 15px rgba(0, 210, 211, 0.2);
        }
        .exam-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
            background: #00d2d3;
        }
        .badge-class {
            background: rgba(0, 210, 211, 0.15);
            color: #00d2d3;
            border: 1px solid rgba(0, 210, 211, 0.3);
        }
        .date-box {
            background: rgba(255, 255, 255, 0.05);
            border-radius: 8px;
            padding: 10px;
            text-align: center;
            min-width: 80px;
        }
    </style>
</head>
<body class="bg-dark text-light">

    <div class="d-flex">
        <?php include 'includes/sidebar.php'; ?>

        <div id="content" class="flex-grow-1 transition-all" style="min-height: 100vh;">
            <?php include 'includes/header.php'; ?>

            <div class="container-fluid p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h4 class="mb-1"><i class="fas fa-file-signature me-2 text-info"></i>Examinations</h4>
                        <p class="text-white-50 small mb-0">Manage exam schedules and terms</p>
                    </div>
                    <button class="btn btn-info fw-bold" data-bs-toggle="modal" data-bs-target="#addExamModal">
                        <i class="fas fa-plus me-2"></i>Schedule Exam
                    </button>
                </div>

                <div class="row g-4">
                    <?php if($exams_res->num_rows > 0): ?>
                        <?php while($row = $exams_res->fetch_assoc()): ?>
                            <div class="col-md-6 col-lg-4">
                                <div class="exam-card p-3 h-100">
                                    <div class="d-flex justify-content-between align-items-start mb-3">
                                        <div>
                                            <h5 class="mb-1 text-white"><?php echo htmlspecialchars($row['exam_name']); ?></h5>
                                            <span class="badge badge-class rounded-pill px-3">
                                                <i class="fas fa-chalkboard me-1"></i> 
                                                <?php echo htmlspecialchars($row['class_name'] ?? 'All Classes'); ?>
                                            </span>
                                        </div>
                                        <div class="date-box">
                                            <div class="small text-white-50"><?php echo date('M', strtotime($row['exam_date'])); ?></div>
                                            <div class="h4 mb-0 fw-bold text-info"><?php echo date('d', strtotime($row['exam_date'])); ?></div>
                                        </div>
                                    </div>
                                    
                                    <p class="small text-white-50 mb-3" style="min-height: 40px;">
                                        <?php echo htmlspecialchars(substr($row['description'], 0, 100)); ?>
                                    </p>

                                    <div class="d-flex justify-content-between align-items-center pt-3 border-top border-secondary">
                                        <div class="small">
                                            <?php if(strtotime($row['exam_date']) < time()): ?>
                                                <span class="text-danger"><i class="fas fa-check-circle me-1"></i> Completed</span>
                                            <?php else: ?>
                                                <span class="text-success"><i class="fas fa-clock me-1"></i> Upcoming</span>
                                            <?php endif; ?>
                                        </div>
                                        <div>
                                            <a href="#" class="btn btn-sm btn-outline-light border-0"><i class="fas fa-cog"></i></a>
                                            <a href="exams.php?delete=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-danger border-0" onclick="return confirm('Are you sure you want to delete this exam?')"><i class="fas fa-trash"></i></a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="col-12 text-center py-5">
                            <i class="fas fa-clipboard-list fa-3x text-secondary mb-3"></i>
                            <p class="text-white-50">No exams scheduled yet.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <?php include 'includes/footer.php'; ?>
        </div>
    </div>

    <div class="modal fade" id="addExamModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content bg-dark border border-secondary text-white">
                <div class="modal-header border-secondary">
                    <h5 class="modal-title"><i class="fas fa-calendar-plus me-2 text-info"></i>Schedule New Exam</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="small text-white-50">Exam Name</label>
                            <input type="text" name="exam_name" class="form-control bg-dark text-white border-secondary" placeholder="e.g. Mid-Term 2026" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="small text-white-50">Target Class</label>
                            <select name="class_id" class="form-select bg-dark text-white border-secondary" required>
                                <option value="">Select Class</option>
                                <?php foreach($classes as $c): ?>
                                    <option value="<?php echo $c['id']; ?>"><?php echo $c['class_name']; ?> (<?php echo $c['section']; ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="small text-white-50">Start Date</label>
                            <input type="date" name="exam_date" class="form-control bg-dark text-white border-secondary" required>
                        </div>

                        <div class="mb-3">
                            <label class="small text-white-50">Description</label>
                            <textarea name="description" class="form-control bg-dark text-white border-secondary" rows="2"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer border-0">
                        <button type="submit" name="add_exam" class="btn btn-info fw-bold w-100">Create Exam</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        // Sidebar Toggle Script
        document.getElementById('sidebarCollapse')?.addEventListener('click', function () {
            document.getElementById('sidebar').classList.toggle('active');
        });

        <?php if(isset($_SESSION['success'])): ?>
            Swal.fire({
                icon: 'success',
                title: 'Success',
                text: '<?php echo $_SESSION['success']; ?>',
                background: '#152e35',
                color: '#fff',
                confirmButtonColor: '#00d2d3'
            });
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>

        <?php if(isset($_SESSION['error'])): ?>
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: '<?php echo $_SESSION['error']; ?>',
                background: '#152e35',
                color: '#fff',
                confirmButtonColor: '#ff4757'
            });
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>
    </script>
</body>
</html>