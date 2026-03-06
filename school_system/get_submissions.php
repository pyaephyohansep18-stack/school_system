<?php
session_start();
include 'core/db.php';

if (!isset($_SESSION['user_id']) || !isset($_POST['id'])) {
    echo '<div class="alert alert-danger">Invalid Request</div>';
    exit();
}

$assignment_id = $_POST['id'];

// Assignment ခေါင်းစဉ်ကို ဆွဲထုတ်မယ်
$assign_info = $conn->query("SELECT title, class_id FROM assignments WHERE id = $assignment_id")->fetch_assoc();
$class_id = $assign_info['class_id'];

// အတန်းထဲက ကျောင်းသားအားလုံးနဲ့ သူတို့တင်ထားတဲ့ ဖိုင်တွေကို Join ပြီး ထုတ်မယ်
$sql = "SELECT s.id as student_id, s.full_name, s.photo,
        sub.id as submission_id, sub.file_path, sub.marks, sub.remarks, sub.status, sub.submitted_at 
        FROM students s 
        LEFT JOIN assignment_submissions sub ON s.id = sub.student_id AND sub.assignment_id = $assignment_id
        WHERE s.class_id = $class_id 
        ORDER BY s.full_name ASC";
$res = $conn->query($sql);
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h6 class="text-info mb-0">Grading: <?php echo htmlspecialchars($assign_info['title']); ?></h6>
    <span class="badge bg-secondary"><?php echo $res->num_rows; ?> Students</span>
</div>

<div class="table-responsive" style="max-height: 400px; overflow-y: auto;">
    <table class="table table-dark table-hover align-middle">
        <thead class="sticky-top bg-dark text-secondary small text-uppercase">
            <tr>
                <th>Student</th>
                <th>Status</th>
                <th>Uploaded File</th>
                <th width="35%">Marks & Remarks</th>
            </tr>
        </thead>
        <tbody>
            <?php if($res->num_rows > 0): ?>
                <?php while($row = $res->fetch_assoc()): ?>
                <tr>
                    <td>
                        <div class="d-flex align-items-center">
                            <?php 
                                $img = !empty($row['photo']) ? $row['photo'] : "https://ui-avatars.com/api/?name=".urlencode($row['full_name'])."&background=random";
                            ?>
                            <img src="<?php echo $img; ?>" class="rounded-circle me-2" width="30" height="30">
                            <div>
                                <div class="fw-bold text-white" style="font-size: 0.9rem;"><?php echo $row['full_name']; ?></div>
                                <small class="text-white-50" style="font-size: 0.75rem;">ID: <?php echo $row['student_id']; ?></small>
                            </div>
                        </div>
                    </td>

                    <td>
                        <?php if($row['status'] == 'Graded'): ?>
                            <span class="badge bg-success"><i class="fas fa-check-circle"></i> Graded</span>
                        <?php elseif($row['status'] == 'Submitted'): ?>
                            <span class="badge bg-warning text-dark"><i class="fas fa-clock"></i> Submitted</span>
                            <div class="text-white-50" style="font-size: 0.7rem;"><?php echo date('M d, H:i', strtotime($row['submitted_at'])); ?></div>
                        <?php else: ?>
                            <span class="badge bg-danger">Missing</span>
                        <?php endif; ?>
                    </td>

                    <td>
                        <?php if(!empty($row['file_path'])): ?>
                            <a href="<?php echo $row['file_path']; ?>" target="_blank" class="btn btn-sm btn-outline-info rounded-pill px-3">
                                <i class="fas fa-download me-1"></i> View
                            </a>
                        <?php else: ?>
                            <span class="text-white-50 small">- No File -</span>
                        <?php endif; ?>
                    </td>

                    <td>
                        <?php if(!empty($row['submission_id'])): ?>
                            <form action="action/assignment_action.php" method="POST" class="d-flex gap-2">
                                <input type="hidden" name="submission_id" value="<?php echo $row['submission_id']; ?>">
                                <input type="hidden" name="grade_submission" value="1">
                                
                                <div class="d-flex flex-column gap-1 w-100">
                                    <input type="number" name="marks" class="form-control form-control-sm bg-dark text-white border-secondary" placeholder="Score" value="<?php echo $row['marks']; ?>" min="0" max="100" required>
                                    <input type="text" name="remarks" class="form-control form-control-sm bg-dark text-white border-secondary" placeholder="Comment..." value="<?php echo $row['remarks']; ?>">
                                </div>
                                <button type="submit" class="btn btn-sm btn-success h-100 align-self-stretch"><i class="fas fa-save"></i></button>
                            </form>
                        <?php else: ?>
                            <small class="text-white-50 fst-italic">Waiting for upload...</small>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="4" class="text-center py-4 text-white-50">No students in this class.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>