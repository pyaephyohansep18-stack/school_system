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
        <h2>Add Fee Structure</h2>
        <a href="fee_types.php" class="btn btn-secondary btn-sm">Back</a>
    </div>

    <div class="card shadow-sm" style="max-width: 600px;">
        <div class="card-body">
            <form action="action/fee_type_action.php" method="POST">
                
                <div class="mb-3">
                    <label class="form-label">Fee Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control" placeholder="e.g. Grade 1 Monthly Tuition" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Amount (MMK) <span class="text-danger">*</span></label>
                    <input type="number" name="amount" class="form-control" placeholder="e.g. 150000" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Description</label>
                    <textarea name="description" class="form-control" rows="3"></textarea>
                </div>

                <button type="submit" name="save_fee_type" class="btn btn-success">Save Fee Type</button>
            </form>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>