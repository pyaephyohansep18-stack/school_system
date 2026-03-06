<?php
session_start();
include 'core/db.php';

if (!isset($_SESSION['user_id']) || !isset($_GET['exam_id'])) {
    header("Location: exams.php");
    exit();
}

$user_role = $_SESSION['role']; 
$username = $_SESSION['username'];
$exam_id = $_GET['exam_id'];

// Get Exam Details
$exam_sql = "SELECT * FROM exams WHERE id = $exam_id";
$exam = $conn->query($exam_sql)->fetch_assoc();

// Get Students who have marks for this exam
// Group by student to calculate totals
$sql = "SELECT em.student_id, s.full_name, s.admission_no, s.photo,
        SUM(em.marks_obtained) as total_score,
        AVG(em.marks_obtained) as avg_score,
        MIN(em.grade) as min_grade -- To check if F exists
        FROM exam_marks em
        JOIN students s ON em.student_id = s.id
        WHERE em.exam_id = $exam_id
        GROUP BY em.student_id
        ORDER BY total_score DESC"; // Rank by Total Score
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Results - <?php echo $exam['exam_name']; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <style>
        .table-glass tbody tr {
            background: rgba(21, 46, 53, 0.7) !important;
            color: #fff !important;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        }
        .table-glass tbody tr:hover {
            background: rgba(0, 210, 211, 0.15) !important;
        }
        .table-glass td {
            color: #fff !important;
            vertical-align: middle;
        }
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
                        <a href="exams.php" class="text-white-50 text-decoration-none small"><i class="fas fa-arrow-left"></i> Back to Exams</a>
                        <h3 class="fw-bold text-white mt-1">Result Sheet: <span class="text-info"><?php echo $exam['exam_name']; ?></span></h3>
                    </div>
                    <button class="btn btn-outline-light" onclick="window.print()">
                        <i class="fas fa-print me-2"></i> Print Summary
                    </button>
                </div>

                <div class="table-responsive">
                    <table class="table table-glass">
                        <thead>
                            <tr>
                                <th>Rank</th>
                                <th>Student</th>
                                <th>Total Score</th>
                                <th>Average</th>
                                <th>Result</th>
                                <th class="text-end">Report Card</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $rank = 1;
                            if ($result->num_rows > 0): 
                                while($row = $result->fetch_assoc()): 
                                    // Simple logic: If any subject is 'F', result is Fail. Else Pass.
                                    // In our logic, calculating 'F' from AVG might be tricky, so let's assume > 40 avg is Pass for now
                                    $status = ($row['avg_score'] >= 40) ? 'PASS' : 'FAIL';
                                    $status_badge = ($status == 'PASS') ? 'bg-success' : 'bg-danger';
                            ?>
                                <tr>
                                    <td>
                                        <div class="avatar-circle bg-dark d-flex justify-content-center align-items-center text-warning fw-bold border-secondary">
                                            #<?php echo $rank++; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <img src="<?php echo !empty($row['photo']) ? $row['photo'] : 'assets/img/default_student.png'; ?>" style="width: 40px; height: 40px; border-radius: 50%; object-fit: cover;" class="me-3">
                                            <div>
                                                <div class="fw-bold text-white"><?php echo htmlspecialchars($row['full_name']); ?></div>
                                                <div class="small text-white-50"><?php echo $row['admission_no']; ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="fw-bold text-info h5 mb-0"><?php echo $row['total_score']; ?></td>
                                    <td class="text-white"><?php echo number_format($row['avg_score'], 1); ?></td>
                                    <td>
                                        <span class="badge <?php echo $status_badge; ?>"><?php echo $status; ?></span>
                                    </td>
                                    <td class="text-end">
                                        <a href="print_report_card.php?exam_id=<?php echo $exam_id; ?>&student_id=<?php echo $row['student_id']; ?>" target="_blank" class="btn btn-sm btn-info fw-bold text-dark">
                                            <i class="fas fa-file-alt me-1"></i> Report Card
                                        </a>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="6" class="text-center text-white-50 py-5">No marks entered for this exam yet.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

            </div>
            
            <?php include 'includes/footer.php'; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById('sidebarCollapse').addEventListener('click', function () {
            document.getElementById('sidebar').classList.toggle('active');
        });
    </script>
</body>
</html>