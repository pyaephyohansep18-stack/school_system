<?php
session_start();
include 'core/db.php';

if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit(); }

// Probation Staff Only Query
// Join Date + 3 Months = Probation End Date
$sql = "SELECT *, 
        DATE_ADD(join_date, INTERVAL 3 MONTH) as end_date,
        DATEDIFF(DATE_ADD(join_date, INTERVAL 3 MONTH), CURDATE()) as days_remaining 
        FROM users 
        WHERE username LIKE 'PRO-%' AND status='active' 
        ORDER BY days_remaining ASC";
$users = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Probation List</title>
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
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h3 class="fw-bold text-white"><i class="fas fa-hourglass-half me-2 text-warning"></i>Probation Management</h3>
                        <p class="text-white-50 mb-0">Staff members currently under probation period</p>
                    </div>
                    <a href="users.php" class="btn btn-outline-light btn-sm"><i class="fas fa-arrow-left me-2"></i>Back to All Users</a>
                </div>

                <div class="card-custom p-0">
                    <div class="table-responsive">
                        <table class="table table-glass mb-0">
                            <thead>
                                <tr>
                                    <th>Staff Info</th>
                                    <th>Join Date</th>
                                    <th>Probation Ends</th>
                                    <th>Status</th>
                                    <th class="text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if($users->num_rows > 0): ?>
                                    <?php while($row = $users->fetch_assoc()): 
                                        $days = $row['days_remaining'];
                                        // Status Logic
                                        if ($days < 0) {
                                            $status_badge = '<span class="badge bg-danger blink-anim">Overdue (' . abs($days) . ' days)</span>';
                                            $row_class = 'bg-danger bg-opacity-10';
                                        } elseif ($days <= 7) {
                                            $status_badge = '<span class="badge bg-warning text-dark">Due in ' . $days . ' Days</span>';
                                            $row_class = 'bg-warning bg-opacity-10';
                                        } else {
                                            $status_badge = '<span class="badge bg-info text-dark">' . $days . ' Days Left</span>';
                                            $row_class = '';
                                        }
                                    ?>
                                    <tr class="<?php echo $row_class; ?>">
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <img src="<?php echo !empty($row['avatar']) ? $row['avatar'] : 'assets/img/default_user.png'; ?>" class="avatar-circle me-3">
                                                <div>
                                                    <div class="fw-bold text-white"><?php echo $row['full_name']; ?></div>
                                                    <div class="small text-warning"><?php echo $row['username']; ?></div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="text-white-50"><?php echo date('d M, Y', strtotime($row['join_date'])); ?></td>
                                        <td class="text-white fw-bold"><?php echo date('d M, Y', strtotime($row['end_date'])); ?></td>
                                        <td><?php echo $status_badge; ?></td>
                                        <td class="text-end">
                                            <button class="btn btn-success btn-sm fw-bold shadow-sm" onclick="promoteStaff(<?php echo $row['id']; ?>, '<?php echo $row['username']; ?>')">
                                                <i class="fas fa-user-check me-1"></i> Promote to Permanent
                                            </button>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="5" class="text-center py-5 text-white-50">No probation staff found.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <?php include 'includes/footer.php'; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        document.getElementById('sidebarCollapse').addEventListener('click', function () {
            document.getElementById('sidebar').classList.toggle('active');
        });

        function promoteStaff(id, currentId) {
            Swal.fire({
                title: 'Confirm Promotion?',
                text: "Promote " + currentId + " to Permanent Staff (YM-ID)?",
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#00f2c3',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Yes, Promote!',
                background: '#152e35', color: '#fff'
            }).then((result) => {
                if (result.isConfirmed) window.location.href = 'action/user_action.php?promote=' + id;
            })
        }
    </script>
</body>
</html>