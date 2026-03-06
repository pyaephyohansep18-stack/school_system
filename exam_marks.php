<?php
session_start();
include 'core/db.php';

// Exam ID မပါလာရင် ပြန်လွှတ်မယ်
if (!isset($_GET['exam_id'])) { header("Location: exams.php"); exit(); }
$exam_id = $_GET['exam_id'];

// 1. Get Exam Info & Linked Class Info
$sql_exam = "SELECT e.*, c.id as class_id, c.class_name, c.section 
             FROM exams e 
             LEFT JOIN classes c ON e.class_id = c.id 
             WHERE e.id = $exam_id";
$exam = $conn->query($sql_exam)->fetch_assoc();

if (!$exam['class_id']) {
    echo "<script>alert('Error: This exam is not assigned to any class.'); window.location='exams.php';</script>";
    exit();
}

$class_id = $exam['class_id'];
$class_name = $exam['class_name'] . " (" . $exam['section'] . ")";

// 2. Get ONLY Subjects linked to this Class
$sql_subjects = "SELECT s.subject_name 
                 FROM class_subjects cs 
                 JOIN subjects s ON cs.subject_id = s.id 
                 WHERE cs.class_id = $class_id 
                 ORDER BY s.subject_name ASC";
$subjects = $conn->query($sql_subjects);

// 3. Handle Subject Selection
$selected_subject = isset($_GET['subject']) ? $_GET['subject'] : '';

$students = [];
if ($selected_subject) {
    $sql = "SELECT s.id, s.full_name, s.admission_no, m.marks_obtained, m.grade 
            FROM students s 
            LEFT JOIN exam_marks m ON s.id = m.student_id AND m.exam_id = $exam_id AND m.subject = '$selected_subject'
            WHERE s.class_id = $class_id AND s.status = 'active' 
            ORDER BY s.full_name ASC";
    $res = $conn->query($sql);
    if($res) {
        while($r = $res->fetch_assoc()){ $students[] = $r; }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Marks Entry - <?php echo $exam['exam_name']; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <style>
        body { background-color: #0f172a; color: #fff; }
        
        .input-mark { 
            background: rgba(0,0,0,0.3); 
            border: 1px solid rgba(255,255,255,0.2); 
            color: #fff !important; 
            text-align: center; 
            border-radius: 5px; 
            font-weight: bold;
        }
        .input-mark:focus { 
            background: rgba(0, 210, 211, 0.1); 
            border-color: #00d2d3; 
            outline: none; 
            box-shadow: none;
        }

        .table-custom th { background: #1e293b; color: #00d2d3; padding: 15px; border: none; }
        .table-custom td { 
            background: rgba(30, 41, 59, 0.7); 
            color: #fff; 
            padding: 10px 15px; 
            vertical-align: middle; 
            border-bottom: 1px solid rgba(255,255,255,0.05);
        }
        .student-row:hover td { background: rgba(30, 41, 59, 1); }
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
                        <h4 class="fw-bold mb-0 text-white">Marks Entry</h4>
                        <p class="text-white-50 mb-0">
                            Exam: <span class="text-info"><?php echo $exam['exam_name']; ?></span> | 
                            Class: <span class="text-warning"><?php echo $class_name; ?></span>
                        </p>
                    </div>
                    <a href="exam_details.php?exam_id=<?php echo $exam_id; ?>" class="btn btn-outline-light btn-sm">
                        <i class="fas fa-arrow-left me-2"></i> Back to Schedule
                    </a>
                </div>

                <div class="card bg-dark border-secondary mb-4 p-3">
                    <form method="GET" class="row g-3 align-items-end">
                        <input type="hidden" name="exam_id" value="<?php echo $exam_id; ?>">
                        
                        <div class="col-md-6">
                            <label class="small text-white-50 mb-1">Target Class</label>
                            <input type="text" class="form-control bg-secondary text-white border-0" value="<?php echo $class_name; ?>" disabled readonly>
                        </div>

                        <div class="col-md-6">
                            <label class="small text-white-50 mb-1">Select Subject</label>
                            <select name="subject" class="form-select bg-dark text-white border-secondary" onchange="this.form.submit()">
                                <option value="">-- Choose Subject --</option>
                                <?php 
                                    if ($subjects->num_rows > 0) {
                                        while($s = $subjects->fetch_assoc()): 
                                            $sel = ($selected_subject == $s['subject_name']) ? 'selected' : '';
                                            echo "<option value='".$s['subject_name']."' $sel>".$s['subject_name']."</option>";
                                        endwhile; 
                                    } else {
                                        echo "<option value=''>No subjects assigned</option>";
                                    }
                                ?>
                            </select>
                        </div>
                    </form>
                </div>

                <?php if ($selected_subject): ?>
                    <form action="action/exam_action.php" method="POST">
                        <input type="hidden" name="exam_id" value="<?php echo $exam_id; ?>">
                        <input type="hidden" name="subject" value="<?php echo $selected_subject; ?>">
                        
                        <div class="table-responsive mb-5">
                            <table class="table table-custom">
                                <thead>
                                    <tr>
                                        <th width="15%">No.</th>
                                        <th width="40%">Student Name</th>
                                        <th class="text-center" width="25%">Score</th>
                                        <th class="text-center" width="20%">Grade</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if(count($students) > 0): ?>
                                        <?php foreach($students as $std): ?>
                                        <tr class="student-row">
                                            <td class="text-white-50"><?php echo $std['admission_no']; ?></td>
                                            <td class="fw-bold"><?php echo $std['full_name']; ?></td>
                                            <td>
                                                <input type="number" name="marks[<?php echo $std['id']; ?>]" 
                                                       class="form-control input-mark" 
                                                       value="<?php echo $std['marks_obtained']; ?>" 
                                                       min="0" max="100" placeholder="0"
                                                       oninput="calculateGrade(this)">
                                            </td>
                                            <td class="text-center fw-bold grade-cell <?php echo ($std['grade'] == 'F') ? 'text-danger' : 'text-success'; ?>">
                                                <?php echo $std['grade'] ?? '-'; ?>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr><td colspan="4" class="text-center py-5 text-white-50">No active students found.</td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>

                        <?php if(count($students) > 0): ?>
                        <div class="fixed-bottom p-3 text-end" style="background: linear-gradient(to top, #0f172a, transparent); pointer-events: none;">
                            <button type="submit" name="save_bulk_marks" class="btn btn-success fw-bold px-5 py-3 shadow-lg rounded-pill" style="pointer-events: auto;">
                                <i class="fas fa-check-circle me-2"></i> Save Marks
                            </button>
                        </div>
                        <?php endif; ?>

                    </form>
                <?php else: ?>
                    <div class="text-center py-5 text-white-50">
                        <i class="fas fa-book-open fa-3x mb-3 opacity-25"></i>
                        <h5>Please select a subject above to start grading.</h5>
                    </div>
                <?php endif; ?>

            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        function calculateGrade(input) {
            let score = parseInt(input.value);
            // Find the Grade cell in the same row (input -> td -> tr -> find .grade-cell)
            let row = input.closest('tr');
            let gradeCell = row.querySelector('.grade-cell');
            
            let grade = '-';
            let colorClass = 'text-white';

            if (!isNaN(score)) {
                if (score >= 80) { grade = 'A'; colorClass = 'text-success'; }
                else if (score >= 60) { grade = 'B'; colorClass = 'text-info'; }
                else if (score >= 40) { grade = 'C'; colorClass = 'text-warning'; }
                else if (score >= 20) { grade = 'D'; colorClass = 'text-warning'; }
                else { grade = 'F'; colorClass = 'text-danger'; }
            }

            // Update Text and Color
            gradeCell.textContent = grade;
            gradeCell.className = 'text-center fw-bold grade-cell ' + colorClass;
        }
    </script>
</body>
</html>