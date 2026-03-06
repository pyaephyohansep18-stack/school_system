<?php
include 'core/db.php';
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}
include 'includes/header.php';
include 'includes/sidebar.php';
?>

<div class="col py-3">
    <div class="d-flex justify-content-between align-items-center mb-3 border-bottom pb-2">
        <h2>Add New Teacher</h2>
        <a href="teachers.php" class="btn btn-secondary btn-sm">Back</a>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">
            <form action="action/teacher_action.php" method="POST">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Teacher Name</label>
                        <input type="text" name="name" class="form-control" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Email Address</label>
                        <input type="email" name="email" class="form-control" required>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Phone Number</label>
                        <input type="text" name="phone" class="form-control" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Main Subject</label>
                        <input type="text" name="subject" class="form-control" placeholder="e.g. Mathematics, English">
                    </div>
                </div>

                <button type="submit" name="save_teacher" class="btn btn-success">Save Teacher</button>
            </form>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>