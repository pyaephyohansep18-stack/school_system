<?php
include 'core/db.php';
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}
include 'includes/header.php';
include 'includes/sidebar.php';

// ဆရာစာရင်းဆွဲထုတ်ခြင်း (Status Active ဖြစ်သူများသာ)
$teachers_sql = "SELECT * FROM teachers WHERE status = 'active'";
$teachers_result = $conn->query($teachers_sql);
?>

<div class="col py-3">
    <div class="d-flex justify-content-between align-items-center mb-3 border-bottom pb-2">
        <h2>Add New Class</h2>
        <a href="classes.php" class="btn btn-secondary btn-sm">Back</a>
    </div>

    <div class="card shadow-sm" style="max-width: 600px;">
        <div class="card-body">
            <form action="action/class_action.php" method="POST">
                <div class="mb-3">
                    <label class="form-label">Class Name</label>
                    <input type="text" name="name" class="form-control" placeholder="e.g. Grade 1-A" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Class Teacher (Homeroom)</label>
                    <select name="teacher_id" class="form-control">
                        <option value="">-- Select Teacher --</option>
                        <?php while($t = $teachers_result->fetch_assoc()): ?>
                            <option value="<?php echo $t['id']; ?>">
                                <?php echo htmlspecialchars($t['name']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <button type="submit" name="save_class" class="btn btn-success">Save Class</button>
            </form>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>