<?php
session_start();
include 'core/db.php';
if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit(); }

$user_id = $_SESSION['user_id'];
$page = 'leaves';
$my_leaves = $conn->query("SELECT * FROM leave_requests WHERE user_id = $user_id ORDER BY created_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>My Leaves</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="wrapper">
        <?php include 'includes/sidebar.php'; ?>
        <div id="content">
            <?php include 'includes/header.php'; ?>
            
            <div class="container-fluid">
                <h3 class="text-white fw-bold mb-4">My Leave Requests</h3>
                
                <div class="row">
                    <div class="col-md-4">
                        <div class="card-custom">
                            <h5 class="text-white mb-3">Apply New Leave</h5>
                            <form action="action/leave_action.php" method="POST" enctype="multipart/form-data">
                                <input type="hidden" name="apply_for_staff" value="1">
                                
                                <div class="mb-3">
                                    <label class="text-white-50 small">Type</label>
                                    <select name="leave_type" class="form-select bg-dark text-white border-secondary">
                                        <option value="Casual Leave">Casual Leave</option>
                                        <option value="Medical Leave">Medical Leave</option>
                                        <option value="Earned Leave">Earned Leave</option>
                                    </select>
                                </div>
                                <div class="row mb-3">
                                    <div class="col-6">
                                        <label class="text-white-50 small">Start</label>
                                        <input type="date" name="start_date" class="form-control bg-dark text-white border-secondary" required>
                                    </div>
                                    <div class="col-6">
                                        <label class="text-white-50 small">End</label>
                                        <input type="date" name="end_date" class="form-control bg-dark text-white border-secondary" required>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <textarea name="reason" class="form-control bg-dark text-white border-secondary" placeholder="Reason..." required></textarea>
                                </div>
                                <div class="mb-3">
                                    <label class="text-white-50 small">Attachment</label>
                                    <input type="file" name="attachment" class="form-control bg-dark text-white border-secondary">
                                </div>
                                <button class="btn btn-info w-100 fw-bold">Submit Request</button>
                            </form>
                        </div>
                    </div>

                    <div class="col-md-8">
                        <div class="card-custom p-0">
                            <table class="table table-glass">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Type</th>
                                        <th>Manager Status</th>
                                        <th>HR Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while($l = $my_leaves->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo date('d M', strtotime($l['start_date'])); ?> - <?php echo date('d M', strtotime($l['end_date'])); ?></td>
                                        <td><?php echo $l['leave_type']; ?></td>
                                        <td>
                                            <?php if($l['manager_status']=='Pending'): ?><span class="badge bg-warning text-dark">Pending</span>
                                            <?php elseif($l['manager_status']=='Approved'): ?><span class="badge bg-success">Approved</span>
                                            <?php else: ?><span class="badge bg-danger">Rejected</span><?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if($l['hr_status']=='Pending'): ?><span class="badge bg-warning text-dark">Pending</span>
                                            <?php elseif($l['hr_status']=='Approved'): ?><span class="badge bg-success">Approved</span>
                                            <?php else: ?><span class="badge bg-danger">Rejected</span><?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>