<?php
session_start();
include 'core/db.php';

// 1. Permission Check (Student မဟုတ်မှ ဝင်လို့ရမယ်)
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] == 'student')) {
    header("Location: index.php");
    exit();
}

$page = 'assignments'; // Sidebar Active ဖြစ်ဖို့
$teacher_id = $_SESSION['user_id'];

// --- 2. DATA FETCHING ---
// Create လုပ်ဖို့ Class စာရင်းယူမယ်
$classes = $conn->query("SELECT * FROM classes ORDER BY class_name ASC");

// Assignment List ကို ဆွဲထုတ်မယ် (Submission Count တွေနဲ့တွဲပြီး)
$sql = "SELECT a.*, c.class_name, 
        (SELECT COUNT(*) FROM assignment_submissions s WHERE s.assignment_id = a.id) as total_submitted,
        (SELECT COUNT(*) FROM assignment_submissions s WHERE s.assignment_id = a.id AND s.status = 'Graded') as total_graded
        FROM assignments a 
        LEFT JOIN classes c ON a.class_id = c.id 
        ORDER BY a.created_at DESC";
$assignments = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Assignment Management - School ERP</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    
    <style>
        /* Card Design */
        .assign-card {
            background: rgba(21, 46, 53, 0.85);
            border: 1px solid rgba(0, 210, 211, 0.2);
            border-radius: 12px;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
            backdrop-filter: blur(5px);
        }
        .assign-card:hover {
            transform: translateY(-5px);
            border-color: #00d2d3;
            box-shadow: 0 10px 20px rgba(0, 210, 211, 0.15);
        }
        .assign-card::before {
            content: ''; 
            position: absolute; left: 0; top: 0; 
            height: 100%; width: 4px; 
            background: #00d2d3;
        }
        
        /* Badges & Text */
        .stat-box {
            background: rgba(255,255,255,0.05);
            padding: 6px 12px; 
            border-radius: 8px; 
            font-size: 0.85rem;
            display: flex; align-items: center;
        }
        .text-neon { color: #00d2d3; }
        
        /* Modal Style */
        .modal-content {
            background: #152e35;
            border: 1px solid rgba(0, 210, 211, 0.3);
            color: white;
        }
    </style>
</head>
<body class="bg-dark text-white">

<div class="d-flex">
    <?php include 'includes/sidebar.php'; ?>

    <div id="content" class="flex-grow-1 transition-all" style="min-height: 100vh;">
        <?php include 'includes/header.php'; ?>

        <div class="container-fluid p-4">
            
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h4 class="mb-1 fw-bold"><i class="fas fa-tasks me-2 text-info"></i>Assignment Manager</h4>
                    <p class="text-white-50 small mb-0">Manage tasks, review submissions & grading</p>
                </div>
                <button class="btn btn-info fw-bold text-dark shadow-lg" data-bs-toggle="modal" data-bs-target="#createAssignModal">
                    <i class="fas fa-plus-circle me-2"></i> Create New
                </button>
            </div>

            <div class="row g-4">
                <?php if ($assignments->num_rows > 0): ?>
                    <?php while($row = $assignments->fetch_assoc()): ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="assign-card p-4 h-100 d-flex flex-column">
                            
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <span class="badge bg-secondary text-uppercase spacing-1">
                                    <?php echo htmlspecialchars($row['class_name']); ?>
                                </span>
                                <?php 
                                    $due = strtotime($row['due_date']);
                                    $is_expired = time() > $due;
                                ?>
                                <small class="<?php echo $is_expired ? 'text-danger' : 'text-warning'; ?>">
                                    <i class="far fa-clock me-1"></i> Due: <?php echo date('M d', $due); ?>
                                </small>
                            </div>
                            
                            <h5 class="fw-bold text-white mb-2"><?php echo htmlspecialchars($row['title']); ?></h5>
                            <p class="text-white-50 small flex-grow-1">
                                <?php echo htmlspecialchars(substr($row['description'], 0, 90)) . '...'; ?>
                            </p>
                            
                            <div class="d-flex gap-2 mb-3 mt-2">
                                <div class="stat-box text-info border border-info border-opacity-25 flex-fill justify-content-center">
                                    <i class="fas fa-upload me-2"></i> <?php echo $row['total_submitted']; ?> Recieved
                                </div>
                                <div class="stat-box text-success border border-success border-opacity-25 flex-fill justify-content-center">
                                    <i class="fas fa-check-circle me-2"></i> <?php echo $row['total_graded']; ?> Graded
                                </div>
                            </div>

                            <div class="border-top border-secondary pt-3 mt-auto d-flex justify-content-between align-items-center">
                                <a href="assignment_details.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-warning w-100 me-2 fw-bold">
                                    <i class="fas fa-eye me-1"></i> View Details
                                </a>
                                
                                <a href="action/assignment_action.php?delete=<?php echo $row['id']; ?>" class="btn btn-sm btn-dark text-danger border-secondary" onclick="return confirm('Are you sure you want to delete this assignment? All submissions will be lost.')" title="Delete">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="col-12 text-center text-white-50 py-5">
                        <i class="fas fa-clipboard-list fa-4x mb-3 text-secondary opacity-50"></i>
                        <h5>No assignments active.</h5>
                        <p class="small">Click "Create New" to post homework.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <?php include 'includes/footer.php'; ?>
    </div>
</div>

<div class="modal fade" id="createAssignModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header border-secondary">
                <h5 class="modal-title fw-bold"><i class="fas fa-pen-fancy me-2 text-info"></i>Create Assignment</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="action/assignment_action.php" method="POST" enctype="multipart/form-data">
                <div class="modal-body">
                    
                    <div class="mb-3">
                        <label class="small text-white-50">Title</label>
                        <input type="text" name="title" class="form-control bg-dark text-white border-secondary" required placeholder="e.g. Physics Chapter 5 Report">
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="small text-white-50">Target Class</label>
                            <select name="class_id" class="form-select bg-dark text-white border-secondary" required>
                                <option value="">-- Select Class --</option>
                                <?php foreach($classes as $c): ?>
                                    <option value="<?php echo $c['id']; ?>"><?php echo $c['class_name']; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="small text-white-50">Due Date</label>
                            <input type="date" name="due_date" class="form-control bg-dark text-white border-secondary" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="small text-white-50">Instructions / Description</label>
                        <textarea name="description" class="form-control bg-dark text-white border-secondary" rows="3" placeholder="Enter details..."></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label class="small text-white-50">Attachment (PDF/Image/Doc) - Optional</label>
                        <input type="file" name="attachment" class="form-control bg-dark text-white border-secondary">
                    </div>
                    
                    <input type="hidden" name="create_assignment" value="1">
                </div>
                <div class="modal-footer border-0">
                    <button type="submit" class="btn btn-info w-100 fw-bold">Publish to Students</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    // Sidebar Toggle
    document.getElementById('sidebarCollapse')?.addEventListener('click', function () {
        document.getElementById('sidebar').classList.toggle('active');
    });

    // Alert Messages
    <?php if(isset($_SESSION['success'])): ?>
        Swal.fire({
            icon: 'success',
            title: 'Success',
            text: '<?php echo $_SESSION['success']; ?>',
            background: '#152e35',
            color: '#fff',
            confirmButtonColor: '#00d2d3',
            timer: 2000,
            showConfirmButton: false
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