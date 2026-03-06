<?php
session_start();
include 'core/db.php';

// Access Control (Admin, HR, Finance Only)
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] != 'admin' && $_SESSION['role'] != 'hr' && $_SESSION['role'] != 'finance')) {
    header("Location: index.php"); exit();
}
$page = 'salary';

// --- 1. FETCH SETTINGS ---
$set_q = $conn->query("SELECT late_fine FROM settings WHERE id=1");
$settings = $set_q->fetch_assoc();
$late_fine_rate = $settings['late_fine'] ?? 2000;
$current_month = date('F Y'); // e.g., "October 2025"

// --- 2. FETCH ACTIVE STAFF LIST (With Payment Status Check) ---
// ဒီလအတွက် Pay လုပ်ပြီးပြီလားဆိုတာ Payroll table နဲ့ Join ပြီး စစ်ပါမယ်
$staff_sql = "SELECT u.*, d.name as dept_name, p.id as payroll_id, p.net_salary as paid_amount 
              FROM users u 
              LEFT JOIN departments d ON u.department_id = d.id 
              LEFT JOIN payroll p ON u.id = p.user_id AND p.month_year = '$current_month'
              WHERE u.role != 'student' AND u.role != 'parent' AND u.status = 'active'
              ORDER BY u.id DESC";
$staffs = $conn->query($staff_sql);

// --- 3. Fetch Payment History ---
$hist_sql = "SELECT p.*, u.full_name, u.avatar, u.role 
             FROM payroll p 
             JOIN users u ON p.user_id = u.id 
             ORDER BY p.payment_date DESC LIMIT 50";
$history = $conn->query($hist_sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Payroll Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <style>
        .avatar-circle { border: 2px solid #00d2d3; padding: 2px; }
        .table-glass th { background: rgba(0,0,0,0.3) !important; color: #00d2d3; }
        .bg-glass-card { background: rgba(21, 46, 53, 0.6); backdrop-filter: blur(10px); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 15px; }
        
        /* Disabled Button Style */
        .btn-paid {
            background-color: #26a69a !important;
            border-color: #26a69a !important;
            color: white !important;
            cursor: default;
            opacity: 0.8;
        }
    </style>
</head>
<body>

    <div class="wrapper">
        <?php include 'includes/sidebar.php'; ?>

        <div id="content">
            <?php include 'includes/header.php'; ?>

            <div class="container-fluid">
                
                <div class="row mb-4 align-items-center">
                    <div class="col-md-8">
                        <h3 class="fw-bold text-white"><i class="fas fa-money-check-alt me-2"></i> Payroll & Salary</h3>
                        <p class="text-white-50">Manage employee salaries, calculate deductions, and issue payslips.</p>
                    </div>
                    <div class="col-md-4 text-end">
                        <span class="badge bg-dark border border-secondary p-2 text-white-50">
                            <i class="fas fa-calendar-alt me-1"></i> Current Period: <?php echo $current_month; ?>
                        </span>
                    </div>
                </div>

                <ul class="nav nav-pills mb-4" id="pills-tab" role="tablist">
                    <li class="nav-item">
                        <button class="nav-link active fw-bold" data-bs-toggle="pill" data-bs-target="#tab-generate">
                            <i class="fas fa-calculator me-2"></i> Generate Salary
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link fw-bold" data-bs-toggle="pill" data-bs-target="#tab-history">
                            <i class="fas fa-history me-2"></i> Payment History
                        </button>
                    </li>
                </ul>

                <div class="tab-content">
                    
                    <div class="tab-pane fade show active" id="tab-generate">
                        <div class="card-custom">
                            <div class="d-flex justify-content-between align-items-center mb-3 border-bottom border-secondary pb-3">
                                <h5 class="text-white fw-bold mb-0">Active Employee List</h5>
                                <a href="salary_report.php?month=<?php echo urlencode($current_month); ?>" target="_blank" class="btn btn-warning fw-bold text-dark shadow-sm">
                                    <i class="fas fa-print me-2"></i> Print Monthly Report
                                </a>
                            </div>
                            
                            <div class="table-responsive">
                                <table class="table table-glass mb-0 align-middle">
                                    <thead>
                                        <tr>
                                            <th>Employee</th>
                                            <th>Department</th>
                                            <th>Basic Salary</th>
                                            <th class="text-end">Status / Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if($staffs->num_rows > 0): ?>
                                            <?php while($s = $staffs->fetch_assoc()): 
                                                $salary = $s['basic_salary'] ?? 0;
                                                $is_paid = !empty($s['payroll_id']); // Check if payroll ID exists
                                            ?>
                                            <tr>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <img src="<?php echo !empty($s['avatar'])?$s['avatar']:'assets/img/default_user.png'; ?>" class="avatar-circle me-3" style="width:45px;height:45px; object-fit:cover; border-radius:50%;">
                                                        <div>
                                                            <div class="fw-bold text-white"><?php echo $s['full_name']; ?></div>
                                                            <small class="text-white-50"><?php echo ucfirst($s['role']); ?></small>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <span class="badge bg-dark border border-secondary text-info">
                                                        <?php echo $s['dept_name'] ?? 'General'; ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <span class="fw-bold text-success"><?php echo number_format($salary); ?></span> 
                                                    <small class="text-muted">MMK</small>
                                                </td>
                                                <td class="text-end">
                                                    <?php if($is_paid): ?>
                                                        <span class="badge bg-success me-2"><i class="fas fa-check-circle"></i> Paid</span>
                                                        <a href="print_payslip.php?id=<?php echo $s['payroll_id']; ?>" target="_blank" class="btn btn-sm btn-outline-light" title="Print Slip">
                                                            <i class="fas fa-print"></i> Slip
                                                        </a>
                                                    <?php else: ?>
                                                        <button class="btn btn-sm btn-success fw-bold px-3 shadow" 
                                                                onclick="openPayModal(<?php echo $s['id']; ?>, <?php echo $salary; ?>, '<?php echo addslashes($s['full_name']); ?>')">
                                                            <i class="fas fa-hand-holding-usd me-2"></i> Pay Now
                                                        </button>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                            <?php endwhile; ?>
                                        <?php else: ?>
                                            <tr><td colspan="4" class="text-center py-4 text-muted">No active employees found.</td></tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="tab-history">
                        <div class="card-custom">
                            <h5 class="text-white fw-bold mb-3 border-bottom border-secondary pb-3">Transaction Log</h5>
                            <div class="table-responsive">
                                <table class="table table-glass mb-0 align-middle">
                                    <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>Employee</th>
                                            <th>Period</th>
                                            <th>Amount (Net)</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if($history->num_rows > 0): ?>
                                            <?php while($h = $history->fetch_assoc()): ?>
                                            <tr>
                                                <td><small class="text-white-50"><?php echo date('d M Y', strtotime($h['payment_date'])); ?></small></td>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <img src="<?php echo !empty($h['avatar'])?$h['avatar']:'assets/img/default_user.png'; ?>" class="rounded-circle me-2" style="width:30px;height:30px;">
                                                        <span class="fw-bold text-white"><?php echo $h['full_name']; ?></span>
                                                    </div>
                                                </td>
                                                <td><?php echo $h['month_year']; ?></td>
                                                <td>
                                                    <span class="text-success fw-bold"><?php echo number_format($h['net_salary']); ?></span>
                                                </td>
                                                <td>
                                                    <a href="print_payslip.php?id=<?php echo $h['id']; ?>" target="_blank" class="btn btn-sm btn-outline-info me-1" title="Print Slip">
                                                        <i class="fas fa-file-invoice"></i> Slip
                                                    </a>
                                                    <a href="action/salary_action.php?delete=<?php echo $h['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this payment record?')" title="Delete">
                                                        <i class="fas fa-trash"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                            <?php endwhile; ?>
                                        <?php else: ?>
                                            <tr><td colspan="5" class="text-center py-4 text-muted">No payment history available.</td></tr>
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

    <div class="modal fade" id="payModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content" style="background: #152e35; color: #fff; border: 1px solid rgba(255,255,255,0.1);">
                <div class="modal-header border-0">
                    <h5 class="modal-title fw-bold"><i class="fas fa-wallet text-success me-2"></i> Process Salary Payment</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                
                <form action="action/salary_action.php" method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="user_id" id="pay_user_id">
                        <input type="hidden" name="staff_name" id="pay_staff_name">
                        
                        <div class="alert alert-dark border-info text-info small mb-4">
                            <div class="d-flex justify-content-between align-items-center">
                                <div><i class="fas fa-calendar-check me-2"></i> <strong>This Month's Attendance:</strong></div>
                                <div id="att_summary_badges">
                                    <span class="spinner-border spinner-border-sm"></span> Calculating...
                                </div>
                            </div>
                            <div class="mt-2 text-white-50" style="font-size: 0.7rem;">
                                * Late Fine Rate: <strong><?php echo number_format($late_fine_rate); ?> MMK</strong>/time
                            </div>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="small text-white-50 mb-1">Basic Salary</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-dark border-secondary text-white-50">MMK</span>
                                    <input type="number" name="basic_salary" id="pay_basic" class="form-control bg-dark text-white border-secondary fw-bold" readonly>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <label class="small text-white-50 mb-1">Payment Method</label>
                                <select name="payment_method" class="form-select bg-dark text-white border-secondary">
                                    <option value="Cash">Cash</option>
                                    <option value="KBZPay">KBZPay</option>
                                    <option value="WavePay">WavePay</option>
                                    <option value="Bank Transfer">Bank Transfer</option>
                                </select>
                            </div>
                            
                            <div class="col-md-6">
                                <label class="small text-white-50 mb-1">Bonus / Allowance (+)</label>
                                <input type="number" name="bonus" id="pay_bonus" class="form-control bg-dark text-white border-secondary" value="0" oninput="calcNet()">
                            </div>

                            <div class="col-md-6">
                                <label class="small text-white-50 mb-1">Deductions / Fines (-)</label>
                                <input type="number" name="deductions" id="pay_deduction" class="form-control bg-dark text-white border-secondary" value="0" oninput="calcNet()">
                                <small class="text-danger" id="deduction_hint" style="font-size: 0.7rem;">Auto-calculated based on attendance</small>
                            </div>
                        </div>

                        <div class="mt-4 p-3 bg-black bg-opacity-25 rounded border border-secondary text-center">
                            <small class="text-uppercase text-white-50 letter-spacing-1">Net Payable Amount</small>
                            <h1 class="text-success fw-bold mb-0 mt-1" id="net_display">0 <span class="fs-6 text-muted">MMK</span></h1>
                        </div>
                    </div>
                    <div class="modal-footer border-0">
                        <button type="button" class="btn btn-outline-light btn-sm" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="pay_salary" class="btn btn-success fw-bold px-4">
                            <i class="fas fa-check-circle me-2"></i> Confirm Payment
                        </button>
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

        // Get Fine Rate from PHP to JS
        const lateFineRate = <?php echo $late_fine_rate; ?>;

        // Open Modal & Calculate Logic
        function openPayModal(userId, salary, name) {
            // 1. Reset UI
            document.getElementById('pay_user_id').value = userId;
            document.getElementById('pay_staff_name').value = name;
            document.getElementById('pay_basic').value = salary;
            document.getElementById('pay_bonus').value = 0;
            document.getElementById('pay_deduction').value = 0;
            document.getElementById('att_summary_badges').innerHTML = '<span class="spinner-border spinner-border-sm text-info"></span>';
            
            new bootstrap.Modal(document.getElementById('payModal')).show();

            // 2. Call AJAX (Reuse hr_action.php logic because logic is same)
            const fd = new FormData();
            fd.append('get_attendance_stats', true);
            fd.append('user_id', userId);

            // Note: We use hr_action.php here because it contains the 'get_attendance_stats' logic
            fetch('action/hr_action.php', { method: 'POST', body: fd })
            .then(res => res.json())
            .then(data => {
                // Display Stats
                document.getElementById('att_summary_badges').innerHTML = 
                    `<span class="badge bg-danger me-2">Absent: ${data.absent}</span>
                     <span class="badge bg-warning text-dark">Late: ${data.late}</span>`;

                // --- CALCULATION FORMULA ---
                // Absent = (Salary / 30) * Days
                // Late = Fine Rate * Times
                let dailyRate = salary / 30;
                let absentDeduct = data.absent * dailyRate;
                let lateDeduct = data.late * lateFineRate;
                let totalDeduct = Math.round(absentDeduct + lateDeduct);

                // Set Values
                document.getElementById('pay_deduction').value = totalDeduct;
                calcNet(); // Recalculate Total
            })
            .catch(err => {
                console.error(err);
                document.getElementById('att_summary_badges').innerHTML = '<span class="text-danger">Error fetching data</span>';
            });
        }

        // Live Calculation
        function calcNet() {
            let basic = parseFloat(document.getElementById('pay_basic').value) || 0;
            let bonus = parseFloat(document.getElementById('pay_bonus').value) || 0;
            let deduct = parseFloat(document.getElementById('pay_deduction').value) || 0;
            let net = basic + bonus - deduct;
            
            document.getElementById('net_display').innerHTML = net.toLocaleString() + ' <span class="fs-6 text-muted">MMK</span>';
        }

        // Alerts
        <?php if(isset($_SESSION['success'])): ?>
            Swal.fire({
                icon: 'success', title: 'Success', text: '<?php echo $_SESSION['success']; ?>',
                background: '#152e35', color: '#fff', confirmButtonColor: '#00d2d3'
            });
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>

        <?php if(isset($_SESSION['error'])): ?>
            Swal.fire({
                icon: 'error', title: 'Oops...', text: '<?php echo $_SESSION['error']; ?>',
                background: '#152e35', color: '#fff', confirmButtonColor: '#ff4757'
            });
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>
    </script>
</body>
</html>