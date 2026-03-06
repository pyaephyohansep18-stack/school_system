<?php
session_start();
include 'core/db.php';

// Teacher Login Check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'teacher') {
    header("Location: index.php"); exit();
}

$teacher_id = $_SESSION['user_id'];

// 1. Get Classes taught by this teacher
// ဆရာမ သင်တဲ့ အတန်း ID တွေကို အရင်ယူမယ်
$class_ids = [];
$c_sql = "SELECT DISTINCT class_id FROM class_subjects WHERE teacher_id = $teacher_id";
$c_res = $conn->query($c_sql);
while($row = $c_res->fetch_assoc()) {
    $class_ids[] = $row['class_id'];
}

// Array to CSV string (Example: 4,5,6)
$class_ids_str = implode(',', $class_ids);

// 2. Fetch Exams Linked to these Classes
// အဲ့ဒီအတန်းတွေအတွက် သတ်မှတ်ထားတဲ့ Exam တွေကိုပဲ ဆွဲထုတ်မယ်
$exams = [];
if (!empty($class_ids_str)) {
    $sql = "SELECT e.*, c.class_name, c.section 
            FROM exams e 
            JOIN classes c ON e.class_id = c.id 
            WHERE e.class_id IN ($class_ids_str) 
            ORDER BY e.exam_date DESC";
    $res = $conn->query($sql);
    while($row = $res->fetch_assoc()){
        $exams[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Exam Marks Entry</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background-color: #18191a; color: #e4e6eb; font-family: 'Roboto', sans-serif; }
        .header-bar { background: #242526; padding: 15px 20px; border-bottom: 1px solid #3e4042; display: flex; justify-content: space-between; align-items: center; }
        .exam-card { 
            background: #242526; border: 1px solid #3e4042; border-radius: 10px; 
            padding: 20px; margin-bottom: 20px; transition: 0.2s; 
        }
        .exam-card:hover { border-color: #2e89ff; transform: translateY(-3px); }
        .badge-class { background: rgba(46, 137, 255, 0.15); color: #2e89ff; padding: 5px 12px; border-radius: 20px; font-weight: bold; font-size: 0.85rem; }
        .date-text { color: #b0b3b8; font-size: 0.9rem; }
        .btn-entry { background: #2e89ff; border: none; font-weight: bold; width: 100%; padding: 10px; border-radius: 6px; }
        .btn-entry:hover { background: #1a73e8; }
        .btn-disabled { background: #3e4042; color: #b0b3b8; cursor: not-allowed; }
    </style>
</head>
<body>

    <div class="header-bar">
        <h5 class="fw-bold mb-0"><i class="fas fa-marker me-2 text-warning"></i> Marks Entry</h5>
        <a href="teacher_portal.php?tab=academic" class="btn btn-sm btn-outline-light"><i class="fas fa-arrow-left me-1"></i> Back</a>
    </div>

    <div class="container mt-4">
        
        <?php if (empty($class_ids)): ?>
            <div class="text-center py-5">
                <i class="fas fa-chalkboard-teacher fa-3x mb-3 text-secondary opacity-50"></i>
                <h5 class="text-secondary">No Classes Assigned</h5>
                <p class="text-secondary small">You are not assigned to any classes yet.</p>
            </div>
        <?php elseif (empty($exams)): ?>
            <div class="text-center py-5">
                <i class="fas fa-clipboard-check fa-3x mb-3 text-secondary opacity-50"></i>
                <h5 class="text-secondary">No Active Exams</h5>
                <p class="text-secondary small">There are no upcoming exams for your classes.</p>
            </div>
        <?php else: ?>
            <div class="row">
                <?php foreach($exams as $row): 
                    $is_future = (date('Y-m-d') < $row['exam_date']);
                ?>
                <div class="col-md-6 col-lg-4">
                    <div class="exam-card">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <span class="badge-class"><i class="fas fa-users me-1"></i> <?php echo $row['class_name']; ?></span>
                            <?php if($is_future): ?>
                                <span class="badge bg-secondary text-white"><i class="fas fa-lock me-1"></i> Locked</span>
                            <?php else: ?>
                                <span class="badge bg-success text-white"><i class="fas fa-lock-open me-1"></i> Open</span>
                            <?php endif; ?>
                        </div>
                        
                        <h4 class="fw-bold text-white mb-1"><?php echo $row['exam_name']; ?></h4>
                        <div class="date-text mb-3">
                            <i class="far fa-calendar-alt me-2"></i> <?php echo date('d M Y', strtotime($row['exam_date'])); ?>
                        </div>

                        <?php if($is_future): ?>
                            <button class="btn btn-disabled w-100" disabled>
                                Starts on <?php echo date('d M', strtotime($row['exam_date'])); ?>
                            </button>
                        <?php else: ?>
                            <a href="exam_marks.php?exam_id=<?php echo $row['id']; ?>" class="btn btn-primary btn-entry text-white">
                                <i class="fas fa-pen-alt me-2"></i> Enter Marks
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>