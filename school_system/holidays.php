<?php
session_start();
include 'core/db.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] != 'admin' && $_SESSION['role'] != 'hr')) {
    header("Location: dashboard.php"); exit();
}

$page = 'holidays';
$list = $conn->query("SELECT * FROM holidays ORDER BY start_date ASC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Holiday Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">
</head>
<body>
    <div class="wrapper">
        <?php include 'includes/sidebar.php'; ?>

        <div id="content">
            <?php include 'includes/header.php'; ?>

            <div class="container-fluid">
                <div class="row mb-4">
                    <div class="col-md-8">
                        <h3 class="fw-bold text-white"><i class="fas fa-calendar-alt me-2"></i> Holiday Calendar</h3>
                        <p class="text-white-50">Manage public and school holidays.</p>
                    </div>
                    <div class="col-md-4 text-end">
                        <button class="btn btn-info fw-bold" data-bs-toggle="modal" data-bs-target="#addHolidayModal">
                            <i class="fas fa-plus me-2"></i> Add Holiday
                        </button>
                    </div>
                </div>

                <div class="row">
                    <div class="col-12">
                        <div class="card-custom p-0">
                            <div class="table-responsive">
                                <table class="table table-glass mb-0">
                                    <thead>
                                        <tr>
                                            <th>Holiday Title</th>
                                            <th>Type</th>
                                            <th>Date Range</th>
                                            <th>Days</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if($list->num_rows > 0): ?>
                                            <?php while($row = $list->fetch_assoc()): 
                                                $start = new DateTime($row['start_date']);
                                                $end = new DateTime($row['end_date']);
                                                $days = $start->diff($end)->days + 1;
                                                
                                                // Check if holiday is passed
                                                $is_past = ($row['end_date'] < date('Y-m-d'));
                                                $row_class = $is_past ? 'opacity-50' : '';
                                            ?>
                                            <tr class="<?php echo $row_class; ?>">
                                                <td>
                                                    <span class="fw-bold"><?php echo htmlspecialchars($row['title']); ?></span><br>
                                                    <small class="text-white-50"><?php echo $row['description']; ?></small>
                                                </td>
                                                <td>
                                                    <?php if($row['type'] == 'Public Holiday'): ?>
                                                        <span class="badge bg-danger">Public</span>
                                                    <?php elseif($row['type'] == 'Emergency'): ?>
                                                        <span class="badge bg-warning text-dark">Emergency</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-info text-dark">School</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php echo date('d M Y', strtotime($row['start_date'])); ?> 
                                                    <?php if($row['start_date'] != $row['end_date']): ?>
                                                        <i class="fas fa-arrow-right mx-2 text-white-50"></i> 
                                                        <?php echo date('d M Y', strtotime($row['end_date'])); ?>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?php echo $days; ?> Day(s)</td>
                                                <td>
                                                    <a href="action/holiday_action.php?delete=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this holiday?')"><i class="fas fa-trash"></i></a>
                                                </td>
                                            </tr>
                                            <?php endwhile; ?>
                                        <?php else: ?>
                                            <tr><td colspan="5" class="text-center py-5 text-white-50">No holidays added yet.</td></tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <?php include 'includes/footer.php'; ?>
        </div>
    </div>

    <div class="modal fade" id="addHolidayModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content" style="background: #152e35; border: 1px solid rgba(255,255,255,0.1); color: #fff;">
                <div class="modal-header border-bottom-0">
                    <h5 class="modal-title">Add New Holiday</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form action="action/holiday_action.php" method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label text-white-50">Holiday Title</label>
                            <input type="text" name="title" class="form-control bg-dark text-white border-secondary" required placeholder="e.g. Thadingyut Festival">
                        </div>
                        <div class="row">
                            <div class="col-6 mb-3">
                                <label class="form-label text-white-50">Start Date</label>
                                <input type="date" name="start_date" class="form-control bg-dark text-white border-secondary" required>
                            </div>
                            <div class="col-6 mb-3">
                                <label class="form-label text-white-50">End Date</label>
                                <input type="date" name="end_date" class="form-control bg-dark text-white border-secondary" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-white-50">Type</label>
                            <select name="type" class="form-select bg-dark text-white border-secondary">
                                <option value="Public Holiday">Public Holiday (Red)</option>
                                <option value="School Holiday">School Holiday (Blue)</option>
                                <option value="Emergency">Emergency (Yellow)</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-white-50">Description (Optional)</label>
                            <textarea name="description" class="form-control bg-dark text-white border-secondary" rows="2"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer border-top-0">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" name="add_holiday" class="btn btn-info fw-bold">Save Holiday</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        document.getElementById('sidebarCollapse').addEventListener('click', function () {
            document.getElementById('sidebar').classList.toggle('active');
        });
        <?php if(isset($_SESSION['success'])): ?>
            Swal.fire({ icon: 'success', title: 'Success', text: '<?php echo $_SESSION['success']; ?>', background: '#152e35', color: '#fff', timer: 1500, showConfirmButton: false });
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>
    </script>
</body>
</html>