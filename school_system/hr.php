<?php
session_start();
include 'core/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: index.php"); exit();
}
$page = 'hr';

// --- FETCH SETTINGS FOR FINE CALCULATION ---
$setting_q = $conn->query("SELECT late_fine FROM settings WHERE id=1");
$sys_set = $setting_q->fetch_assoc();
$late_fine_amt = $sys_set['late_fine'] ?? 2000; // Default 2000 if not set

// --- DATA FETCHING ---
$staffs = $conn->query("SELECT * FROM users WHERE role != 'student' AND role != 'parent'");
$leaves = $conn->query("SELECT l.*, u.username, u.role FROM leave_requests l JOIN users u ON l.user_id = u.id ORDER BY l.created_at DESC");
$payroll = $conn->query("SELECT p.*, u.username FROM payroll p JOIN users u ON p.user_id = u.id ORDER BY p.created_at DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>HR Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
</head>
<body>

    <div class="wrapper">
        <?php include 'includes/sidebar.php'; ?>
        <div id="content">
            <?php include 'includes/header.php'; ?>

            <div class="container-fluid">
                <div class="row mb-4">
                    <div class="col-12">
                        <h3 class="fw-bold text-white">HR Management</h3>
                        <p class="text-white-50">Staff, Payroll & Leave Management</p>
                    </div>
                </div>

                <ul class="nav nav-pills mb-3" id="pills-tab" role="tablist">
                    <li class="nav-item"><button class="nav-link active fw-bold" data-bs-toggle="pill" data-bs-target="#tab-staff"><i class="fas fa-users me-2"></i> Staff List</button></li>
                    <li class="nav-item"><button class="nav-link fw-bold" data-bs-toggle="pill" data-bs-target="#tab-payroll"><i class="fas fa-money-check-alt me-2"></i> Payroll</button></li>
                    <li class="nav-item"><button class="nav-link fw-bold" data-bs-toggle="pill" data-bs-target="#tab-leave"><i class="fas fa-calendar-minus me-2"></i> Leave Requests</button></li>
                </ul>

                <div class="tab-content">
                    
                    <div class="tab-pane fade show active" id="tab-staff">
                        <div class="card-custom">
                            <h5 class="text-white fw-bold mb-3">Employee Directory</h5>
                            <div class="table-responsive">
                                <table class="table table-glass mb-0">
                                    <thead>
                                        <tr>
                                            <th>Name</th>
                                            <th>Role</th>
                                            <th>Designation</th>
                                            <th>Basic Salary</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php $staffs->data_seek(0); while($s = $staffs->fetch_assoc()): ?>
                                        <tr>
                                            <td class="fw-bold"><?php echo $s['username']; ?></td>
                                            <td><span class="badge bg-info text-dark"><?php echo ucfirst($s['role']); ?></span></td>
                                            <td><?php echo $s['designation']; ?></td>
                                            <td class="text-success fw-bold"><?php echo number_format($s['basic_salary']); ?> MMK</td>
                                            <td>
                                                <button class="btn btn-sm btn-outline-warning" onclick="editStaff(<?php echo $s['id']; ?>, '<?php echo $s['designation']; ?>', '<?php echo $s['basic_salary']; ?>', '<?php echo $s['join_date']; ?>')"><i class="fas fa-edit"></i> Edit</button>
                                            </td>
                                        </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="tab-payroll">
                        <div class="row">
                            <div class="col-md-5 mb-3">
                                <div class="card-custom">
                                    <h5 class="text-white fw-bold mb-3">Generate Salary</h5>
                                    <form action="action/hr_action.php" method="POST">
                                        <div class="mb-3">
                                            <label class="text-white-50 small">Select Staff</label>
                                            <select name="user_id" id="pay_staff_select" class="form-select bg-dark text-white border-secondary" required onchange="calculatePayroll()">
                                                <option value="">-- Select Staff --</option>
                                                <?php 
                                                    $staffs->data_seek(0);
                                                    while($s = $staffs->fetch_assoc()){
                                                        echo "<option value='".$s['id']."' data-salary='".$s['basic_salary']."' data-name='".$s['username']."'>".$s['username']." (".$s['role'].")</option>";
                                                    }
                                                ?>
                                            </select>
                                            <input type="hidden" name="staff_name" id="hidden_staff_name">
                                        </div>

                                        <div id="att_summary" class="alert alert-dark border border-secondary p-2 mb-3 d-none">
                                            <div class="d-flex justify-content-between text-white-50 small">
                                                <span><i class="fas fa-times-circle text-danger"></i> Absent: <strong id="val_absent" class="text-white">0</strong> days</span>
                                                <span><i class="fas fa-clock text-warning"></i> Late: <strong id="val_late" class="text-white">0</strong> times</span>
                                            </div>
                                            <hr class="my-1 border-secondary">
                                            <small class="text-info" style="font-size: 0.7rem;">
                                                * Late Fine Rate: <strong><?php echo number_format($late_fine_amt); ?> MMK</strong>/time
                                            </small>
                                        </div>

                                        <div class="mb-3">
                                            <label class="text-white-50 small">Basic Salary</label>
                                            <input type="number" name="basic_salary" id="pay_basic" class="form-control bg-dark text-white border-secondary" readonly>
                                        </div>
                                        <div class="row">
                                            <div class="col-6 mb-3">
                                                <label class="text-white-50 small">Bonus (+)</label>
                                                <input type="number" name="bonus" class="form-control bg-dark text-white border-secondary" value="0">
                                            </div>
                                            <div class="col-6 mb-3">
                                                <label class="text-white-50 small">Deductions (-)</label>
                                                <input type="number" name="deductions" id="pay_deduct" class="form-control bg-dark text-white border-secondary" value="0">
                                            </div>
                                        </div>
                                        <button type="submit" name="pay_salary" class="btn btn-success w-100 fw-bold">Process Payment</button>
                                    </form>
                                </div>
                            </div>
                            <div class="col-md-7">
                                <div class="card-custom">
                                    <h5 class="text-white fw-bold mb-3">Payment History</h5>
                                    <div class="table-responsive">
                                        <table class="table table-glass mb-0">
                                            <thead>
                                                <tr>
                                                    <th>Staff</th>
                                                    <th>Month</th>
                                                    <th>Net Salary</th>
                                                    <th>Status</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php while($p = $payroll->fetch_assoc()): ?>
                                                <tr>
                                                    <td><?php echo $p['username']; ?></td>
                                                    <td><?php echo $p['month_year']; ?></td>
                                                    <td class="fw-bold text-success"><?php echo number_format($p['net_salary']); ?></td>
                                                    <td><span class="badge bg-success">PAID</span></td>
                                                </tr>
                                                <?php endwhile; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="tab-leave">
                        <div class="card-custom">
                            <h5 class="text-white fw-bold mb-3">Leave Requests</h5>
                            <div class="table-responsive">
                                <table class="table table-glass mb-0">
                                    <thead>
                                        <tr>
                                            <th>Staff</th>
                                            <th>Type</th>
                                            <th>Dates</th>
                                            <th>Reason</th>
                                            <th>Status</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while($l = $leaves->fetch_assoc()): ?>
                                        <tr>
                                            <td class="fw-bold"><?php echo $l['username']; ?></td>
                                            <td><?php echo ucfirst($l['leave_type']); ?></td>
                                            <td><small><?php echo $l['start_date']; ?> to <?php echo $l['end_date']; ?></small></td>
                                            <td class="small text-white-50"><?php echo $l['reason']; ?></td>
                                            <td>
                                                <?php if($l['status'] == 'approved'): ?>
                                                    <span class="badge bg-success">Approved</span>
                                                <?php elseif($l['status'] == 'rejected'): ?>
                                                    <span class="badge bg-danger">Rejected</span>
                                                <?php else: ?>
                                                    <span class="badge bg-warning text-dark">Pending</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if($l['status'] == 'pending'): ?>
                                                    <a href="action/hr_action.php?approve_leave=<?php echo $l['id']; ?>" class="btn btn-sm btn-outline-success"><i class="fas fa-check"></i></a>
                                                    <a href="action/hr_action.php?reject_leave=<?php echo $l['id']; ?>" class="btn btn-sm btn-outline-danger"><i class="fas fa-times"></i></a>
                                                <?php else: ?> - <?php endif; ?>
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
    </div>

    <div class="modal fade" id="editStaffModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content" style="background:#152e35; color:#fff;">
                <div class="modal-header border-0">
                    <h5 class="modal-title">Update Staff Info</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form action="action/hr_action.php" method="POST">
                    <input type="hidden" name="user_id" id="edit_uid">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label>Designation</label>
                            <input type="text" name="designation" id="edit_desig" class="form-control bg-dark text-white border-secondary">
                        </div>
                        <div class="mb-3">
                            <label>Basic Salary (MMK)</label>
                            <input type="number" name="basic_salary" id="edit_salary" class="form-control bg-dark text-white border-secondary">
                        </div>
                        <div class="mb-3">
                            <label>Join Date</label>
                            <input type="date" name="join_date" id="edit_join" class="form-control bg-dark text-white border-secondary">
                        </div>
                    </div>
                    <div class="modal-footer border-0">
                        <button type="submit" name="update_staff" class="btn btn-primary fw-bold">Update</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        function editStaff(id, desig, salary, join) {
            document.getElementById('edit_uid').value = id;
            document.getElementById('edit_desig').value = desig;
            document.getElementById('edit_salary').value = salary;
            document.getElementById('edit_join').value = join;
            new bootstrap.Modal(document.getElementById('editStaffModal')).show();
        }

        // --- AUTO PAYROLL CALCULATION ---
        function calculatePayroll() {
            var select = document.getElementById('pay_staff_select');
            var user_id = select.value;
            
            if(!user_id) return;

            var option = select.options[select.selectedIndex];
            var basic = parseFloat(option.getAttribute('data-salary')) || 0;
            var name = option.getAttribute('data-name');

            document.getElementById('pay_basic').value = basic;
            document.getElementById('hidden_staff_name').value = name;

            // Call AJAX to get attendance stats
            var fd = new FormData();
            fd.append('get_attendance_stats', true);
            fd.append('user_id', user_id);

            fetch('action/hr_action.php', { method: 'POST', body: fd })
            .then(response => response.json())
            .then(data => {
                // Show Summary
                document.getElementById('att_summary').classList.remove('d-none');
                document.getElementById('val_absent').innerText = data.absent;
                document.getElementById('val_late').innerText = data.late;

                // --- CALCULATION FORMULA ---
                // 1. Absent: Daily Rate (Salary / 30)
                // 2. Late: Dynamic Fine from Settings
                
                var daily_rate = basic / 30;
                var late_fine_amount = <?php echo $late_fine_amt; ?>; // Use value from DB

                var deduct_absent = data.absent * daily_rate;
                var deduct_late = data.late * late_fine_amount;
                
                var total_deduct = deduct_absent + deduct_late;

                document.getElementById('pay_deduct').value = Math.round(total_deduct);
            })
            .catch(error => console.error('Error:', error));
        }

        <?php if(isset($_SESSION['success'])): ?>
            Swal.fire({icon: 'success', title: 'Success', text: '<?php echo $_SESSION['success']; ?>', background: '#152e35', color: '#fff', timer: 1500, showConfirmButton: false});
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>
        <?php if(isset($_SESSION['error'])): ?>
            Swal.fire({icon: 'error', title: 'Oops', text: '<?php echo $_SESSION['error']; ?>', background: '#152e35', color: '#fff'});
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>
    </script>
</body>
</html>