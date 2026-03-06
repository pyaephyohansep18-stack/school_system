<?php
include 'core/db.php';
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}
include 'includes/header.php';
include 'includes/sidebar.php';

$sql = "SELECT * FROM teachers ORDER BY id DESC";
$result = $conn->query($sql);
?>

<div class="col py-3">
    <div class="d-flex justify-content-between align-items-center mb-3 border-bottom pb-2">
        <h2>Teachers List</h2>
        <a href="teacher_add.php" class="btn btn-primary btn-sm"><i class="fas fa-plus"></i> Add New Teacher</a>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-dark">
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Subject</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($result->num_rows > 0): ?>
                            <?php while($row = $result->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($row['name']); ?></td>
                                    <td><?php echo htmlspecialchars($row['email']); ?></td>
                                    <td><?php echo htmlspecialchars($row['phone']); ?></td>
                                    <td><?php echo htmlspecialchars($row['subject']); ?></td>
                                    <td>
                                        <?php if($row['status'] == 'active'): ?>
                                            <span class="badge bg-success">Active</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger">Inactive</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a href="teacher_edit.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-info text-white" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        
                                        <?php if($row['status'] == 'active'): ?>
                                            <a href="action/teacher_status.php?id=<?php echo $row['id']; ?>&status=active" 
                                               class="btn btn-sm btn-warning text-dark" 
                                               onclick="return confirm('Deactivate this teacher?')" title="Deactivate">
                                                <i class="fas fa-ban"></i>
                                            </a>
                                        <?php else: ?>
                                            <a href="action/teacher_status.php?id=<?php echo $row['id']; ?>&status=inactive" 
                                               class="btn btn-sm btn-success" 
                                               onclick="return confirm('Activate this teacher?')" title="Activate">
                                                <i class="fas fa-check"></i>
                                            </a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="text-center text-muted">No teachers found</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>