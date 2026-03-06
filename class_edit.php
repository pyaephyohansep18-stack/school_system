<?php
include 'core/db.php';
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}
include 'includes/header.php';
include 'includes/sidebar.php';

// Get Class Info
if (isset($_GET['id'])) {
    $id = $_GET['id'];
    $stmt = $conn->prepare("SELECT * FROM classes WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $class = $stmt->get_result()->fetch_assoc();
}

// Get Teachers List
$teachers_sql = "SELECT * FROM teachers WHERE status = 'active'";
$teachers_result = $conn->query($teachers_sql);
?>

<div class="col py-3">
    <div class="d-flex justify-content-between align-items-center mb-3 border-bottom pb-2">
        <h2>Edit Class</h2>
        <a href="classes.php" class="btn btn-secondary btn-sm">Back</a>
    </div>

    <div class="card shadow-sm" style="max-width: 600px;">
        <div class="card-body">
            <form action="action/class_update.php" method="POST">
                <input type="hidden" name="id" value="<?php echo $class['id']; ?>">
                
                <div class="mb-3">
                    <label class="form-label">Class Name</label>
                    <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($class['name']); ?>" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Class Teacher</label>
                    <select name="teacher_id" class="form-control">
                        <option value="">-- Select Teacher --</option>
                        <?php while($t = $teachers_result->fetch_assoc()): ?>
                            <option value="<?php echo $t['id']; ?>" <?php if($t['id'] == $class['teacher_id']) echo 'selected'; ?>>
                                <?php echo htmlspecialchars($t['name']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <button type="submit" name="update_class" class="btn btn-primary">Update Class</button>
            </form>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>