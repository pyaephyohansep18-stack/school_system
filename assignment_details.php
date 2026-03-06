<?php
session_start();
include 'core/db.php';

// Teacher/Admin Only
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] == 'student')) {
    header("Location: index.php"); exit();
}

if (!isset($_GET['id'])) { header("Location: assignments.php"); exit(); }
$assign_id = intval($_GET['id']);

// 1. Get Assignment Details
$assign = $conn->query("SELECT a.*, c.class_name FROM assignments a JOIN classes c ON a.class_id = c.id WHERE a.id = $assign_id")->fetch_assoc();
$class_id = $assign['class_id'];

// 2. Fetch All Students & Merge with Submissions
// (ကျောင်းသားအားလုံးကို ဆွဲထုတ်ပြီး Submission ရှိမရှိ Left Join နဲ့ စစ်မယ်)
$sql = "SELECT s.id as student_id, s.full_name, s.photo, 
        sub.id as sub_id, sub.file_path, sub.marks, sub.remarks, sub.status, sub.submitted_at
        FROM students s 
        LEFT JOIN assignment_submissions sub ON s.id = sub.student_id AND sub.assignment_id = $assign_id
        WHERE s.class_id = $class_id 
        ORDER BY s.full_name ASC";
$res = $conn->query($sql);

$submitted_list = [];
$missing_list = [];

while($row = $res->fetch_assoc()) {
    if (!empty($row['sub_id']) && ($row['status'] == 'Submitted' || $row['status'] == 'Graded')) {
        $submitted_list[] = $row;
    } else {
        $missing_list[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Assignment Details</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <style>
        .detail-header { background: rgba(21, 46, 53, 0.9); border-bottom: 1px solid rgba(0, 210, 211, 0.3); padding: 20px; }
        .nav-tabs .nav-link { color: #fff; border: none; border-bottom: 2px solid transparent; }
        .nav-tabs .nav-link.active { background: transparent; color: #00d2d3; border-bottom: 2px solid #00d2d3; font-weight: bold; }
        .student-row { background: rgba(255,255,255,0.05); border-radius: 10px; margin-bottom: 10px; transition: 0.3s; }
        .student-row:hover { background: rgba(255,255,255,0.1); }
        .avatar { width: 40px; height: 40px; border-radius: 50%; object-fit: cover; }
    </style>
</head>
<body class="bg-dark text-white">

<div class="d-flex">
    <?php include 'includes/sidebar.php'; ?>

    <div id="content" class="flex-grow-1" style="min-height: 100vh;">
        <div class="detail-header d-flex justify-content-between align-items-center">
            <div>
                <a href="assignments.php" class="text-white-50 text-decoration-none small"><i class="fas fa-arrow-left me-1"></i> Back to List</a>
                <h4 class="mt-2 mb-1 fw-bold text-white"><?php echo htmlspecialchars($assign['title']); ?></h4>
                <span class="badge bg-secondary"><?php echo $assign['class_name']; ?></span>
                <span class="text-warning small ms-2"><i class="far fa-clock"></i> Due: <?php echo date('d M, Y', strtotime($assign['due_date'])); ?></span>
            </div>
            <div class="d-flex gap-3 text-center">
                <div class="bg-dark p-2 rounded border border-secondary" style="min-width: 100px;">
                    <h4 class="mb-0 text-success"><?php echo count($submitted_list); ?></h4>
                    <small class="text-white-50">Submitted</small>
                </div>
                <div class="bg-dark p-2 rounded border border-secondary" style="min-width: 100px;">
                    <h4 class="mb-0 text-danger"><?php echo count($missing_list); ?></h4>
                    <small class="text-white-50">Missing</small>
                </div>
            </div>
        </div>

        <div class="container-fluid p-4">
            <div class="alert alert-dark border-secondary mb-4">
                <h6 class="text-info fw-bold">Instructions:</h6>
                <p class="mb-0 text-white-50 small"><?php echo nl2br(htmlspecialchars($assign['description'])); ?></p>
                <?php if(!empty($assign['file_path'])): ?>
                    <a href="<?php echo $assign['file_path']; ?>" class="btn btn-sm btn-outline-light mt-2" download><i class="fas fa-paperclip"></i> Download Resource</a>
                <?php endif; ?>
            </div>

            <ul class="nav nav-tabs mb-4" id="myTab" role="tablist">
                <li class="nav-item">
                    <button class="nav-link active" id="submitted-tab" data-bs-toggle="tab" data-bs-target="#submitted" type="button">
                        <i class="fas fa-check-circle me-2"></i> Submitted Work (<?php echo count($submitted_list); ?>)
                    </button>
                </li>
                <li class="nav-item">
                    <button class="nav-link" id="missing-tab" data-bs-toggle="tab" data-bs-target="#missing" type="button">
                        <i class="fas fa-times-circle me-2"></i> Missing / Pending (<?php echo count($missing_list); ?>)
                    </button>
                </li>
            </ul>

            <div class="tab-content" id="myTabContent">
                
                <div class="tab-pane fade show active" id="submitted">
                    <?php if(count($submitted_list) > 0): ?>
                        <?php foreach($submitted_list as $std): 
                            $photo = !empty($std['photo']) ? $std['photo'] : "https://ui-avatars.com/api/?name=".urlencode($std['full_name'])."&background=random";
                        ?>
                        <div class="student-row p-3 border border-secondary border-opacity-25">
                            <div class="row align-items-center">
                                <div class="col-md-3 d-flex align-items-center">
                                    <img src="<?php echo $photo; ?>" class="avatar me-3">
                                    <div>
                                        <h6 class="mb-0 fw-bold"><?php echo htmlspecialchars($std['full_name']); ?></h6>
                                        <small class="text-white-50">ID: <?php echo $std['student_id']; ?></small>
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <small class="d-block text-white-50">Submitted on</small>
                                    <span class="text-info small"><?php echo date('M d, H:i A', strtotime($std['submitted_at'])); ?></span>
                                </div>
                                <div class="col-md-2 text-center">
                                    <a href="<?php echo $std['file_path']; ?>" target="_blank" class="btn btn-sm btn-outline-light rounded-pill px-3">
                                        <i class="fas fa-eye me-1"></i> View File
                                    </a>
                                </div>
                                <div class="col-md-5">
                                    <form action="action/assignment_action.php" method="POST" class="d-flex gap-2 align-items-center">
                                        <input type="hidden" name="submission_id" value="<?php echo $std['sub_id']; ?>">
                                        <input type="hidden" name="grade_submission" value="1">
                                        
                                        <input type="number" name="marks" class="form-control form-control-sm bg-dark text-white border-secondary" style="width: 80px;" placeholder="Marks" value="<?php echo $std['marks']; ?>" required>
                                        <input type="text" name="remarks" class="form-control form-control-sm bg-dark text-white border-secondary" placeholder="Remarks..." value="<?php echo $std['remarks']; ?>">
                                        <button type="submit" class="btn btn-sm btn-success"><i class="fas fa-save"></i></button>
                                    </form>
                                    <?php if($std['status'] == 'Graded'): ?>
                                        <small class="text-success d-block mt-1 text-end"><i class="fas fa-check-double"></i> Graded</small>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="text-center py-5 text-white-50">No submissions yet.</div>
                    <?php endif; ?>
                </div>

                <div class="tab-pane fade" id="missing">
                    <?php if(count($missing_list) > 0): ?>
                        <div class="row">
                        <?php foreach($missing_list as $std): 
                            $photo = !empty($std['photo']) ? $std['photo'] : "https://ui-avatars.com/api/?name=".urlencode($std['full_name'])."&background=333&color=fff";
                        ?>
                            <div class="col-md-4 mb-3">
                                <div class="p-3 bg-dark border border-danger border-opacity-25 rounded d-flex align-items-center">
                                    <img src="<?php echo $photo; ?>" class="avatar me-3" style="filter: grayscale(100%);">
                                    <div>
                                        <h6 class="mb-0 text-white-50"><?php echo htmlspecialchars($std['full_name']); ?></h6>
                                        <span class="badge bg-danger bg-opacity-25 text-danger small">Missing</span>
                                    </div>
                                    <button class="btn btn-sm btn-outline-secondary ms-auto rounded-circle" title="Remind Student"><i class="fas fa-bell"></i></button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-5 text-success">
                            <i class="fas fa-check-circle fa-3x mb-3"></i>
                            <p>Great! Everyone has submitted.</p>
                        </div>
                    <?php endif; ?>
                </div>

            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>