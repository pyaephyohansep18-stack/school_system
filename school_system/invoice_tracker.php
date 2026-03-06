<?php
session_start();
include 'core/db.php';

// Login Check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: index.php"); exit();
}
$page = 'invoice_tracker';

// Defaults
$selected_class = isset($_GET['class_id']) ? $_GET['class_id'] : '';
$selected_month = isset($_GET['month']) ? $_GET['month'] : date('Y-m');

// Fetch Classes for Dropdown
$classes = $conn->query("SELECT * FROM classes ORDER BY class_name ASC");
// Fetch Fee Types for Modal
$fee_types = $conn->query("SELECT * FROM fee_types");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Invoice Tracker</title>
    <link href="assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/vendor/fontawesome/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <style>
        .card-dark { 
            background: rgba(21, 46, 53, 0.9); 
            border: 1px solid rgba(255,255,255,0.1); 
            border-radius: 12px; 
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
        }
        .table-tracker th { background: #0f172a; color: #00d2d3; border:none; padding: 15px; }
        .table-tracker td { 
            background: rgba(0,0,0,0.2); 
            color: #ddd; 
            border-bottom: 1px solid rgba(255,255,255,0.05); 
            vertical-align: middle; 
            padding: 10px 15px; 
        }
        .status-badge { font-size: 0.75rem; padding: 5px 10px; border-radius: 20px; letter-spacing: 0.5px; }
    </style>
</head>
<body>
    <div class="wrapper">
        <?php include 'includes/sidebar.php'; ?>
        <div id="content">
            <?php include 'includes/header.php'; ?>
            
            <div class="container-fluid p-4">
                
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h3 class="fw-bold text-white mb-0">Invoice Tracker</h3>
                        <p class="text-white-50 mb-0">Track monthly billing status for each student.</p>
                    </div>
                </div>

                <div class="card card-dark mb-4">
                    <div class="card-body py-3">
                        <form method="GET" class="row align-items-end g-2">
                            <div class="col-md-4">
                                <label class="text-white-50 small mb-1">Select Class</label>
                                <select name="class_id" class="form-select bg-dark text-white border-secondary" required>
                                    <option value="">-- Choose Class --</option>
                                    <?php 
                                        while($c = $classes->fetch_assoc()){
                                            $sel = ($selected_class == $c['id']) ? 'selected' : '';
                                            echo "<option value='".$c['id']."' $sel>".$c['class_name']." (".$c['section'].")</option>";
                                        }
                                    ?>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="text-white-50 small mb-1">Billing Month</label>
                                <input type="month" name="month" class="form-control bg-dark text-white border-secondary" value="<?php echo $selected_month; ?>">
                            </div>
                            <div class="col-md-2">
                                <button type="submit" class="btn btn-info fw-bold w-100"><i class="fas fa-search me-2"></i> Check</button>
                            </div>
                        </form>
                    </div>
                </div>

                <?php if($selected_class): ?>
                    
                    <?php 
                        // MAIN LOGIC: 
                        // Get all Active Students in Class -> LEFT JOIN Invoices (matching student & month)
                        $sql = "SELECT s.id as student_id, s.full_name, s.admission_no, s.photo, s.custom_tuition_fee,
                                       i.id as invoice_id, i.amount, i.status, i.fee_type_id
                                FROM students s
                                LEFT JOIN invoices i ON s.id = i.student_id AND i.billing_month = '$selected_month'
                                WHERE s.class_id = '$selected_class' AND s.status = 'active'
                                ORDER BY s.admission_no ASC";
                        $result = $conn->query($sql);
                        
                        $total_students = $result->num_rows;
                        $generated_count = 0;
                    ?>

                    <div class="card card-dark p-0 overflow-hidden">
                        <div class="table-responsive">
                            <table class="table table-tracker mb-0">
                                <thead>
                                    <tr>
                                        <th>Student Info</th>
                                        <th>Status (<?php echo date('M Y', strtotime($selected_month)); ?>)</th>
                                        <th class="text-end">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if($total_students > 0): ?>
                                        <?php while($row = $result->fetch_assoc()): ?>
                                            <?php 
                                                $is_generated = !empty($row['invoice_id']);
                                                if($is_generated) $generated_count++;
                                            ?>
                                            <tr>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <img src="<?php echo !empty($row['photo']) ? $row['photo'] : 'assets/img/default_student.png'; ?>" class="rounded-circle border border-secondary me-3" style="width: 40px; height: 40px; object-fit: cover;">
                                                        <div>
                                                            <div class="fw-bold text-white"><?php echo $row['full_name']; ?></div>
                                                            <small class="text-white-50"><?php echo $row['admission_no']; ?></small>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <?php if($is_generated): ?>
                                                        <span class="badge bg-success bg-opacity-25 text-success border border-success status-badge">
                                                            <i class="fas fa-check-circle me-1"></i> Generated
                                                        </span>
                                                        <div class="small text-white-50 mt-1">Inv #<?php echo str_pad($row['invoice_id'], 5, '0', STR_PAD_LEFT); ?></div>
                                                    <?php else: ?>
                                                        <span class="badge bg-danger bg-opacity-25 text-danger border border-danger status-badge">
                                                            <i class="fas fa-times-circle me-1"></i> Not Generated
                                                        </span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="text-end">
                                                    <?php if($is_generated): ?>
                                                        <a href="print_receipt.php?invoice_id=<?php echo $row['invoice_id']; ?>" target="_blank" class="btn btn-sm btn-outline-light">
                                                            <i class="fas fa-print"></i>
                                                        </a>
                                                    <?php else: ?>
                                                        <button class="btn btn-sm btn-warning fw-bold" 
                                                            onclick="openGenModal('<?php echo $row['student_id']; ?>', '<?php echo addslashes($row['full_name']); ?>', '<?php echo $row['custom_tuition_fee']; ?>')">
                                                            <i class="fas fa-plus me-1"></i> Create
                                                        </button>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr><td colspan="3" class="text-center py-5 text-white-50">No active students found in this class.</td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <?php if($total_students > 0): ?>
                        <div class="p-3 border-top border-secondary bg-black bg-opacity-25 d-flex justify-content-between text-white-50 small">
                            <span>Total Students: <strong class="text-white"><?php echo $total_students; ?></strong></span>
                            <span>Generated: <strong class="text-success"><?php echo $generated_count; ?></strong></span>
                            <span>Pending: <strong class="text-danger"><?php echo $total_students - $generated_count; ?></strong></span>
                        </div>
                        <?php endif; ?>

                    </div>
                <?php else: ?>
                    <div class="text-center py-5 text-white-50">
                        <i class="fas fa-filter fa-3x mb-3 opacity-25"></i>
                        <p>Please select a Class and Month to track invoices.</p>
                    </div>
                <?php endif; ?>

            </div>
        </div>
    </div>

    <div class="modal fade" id="quickGenModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content" style="background:#1e293b; color:#fff;">
                <div class="modal-header border-bottom border-secondary">
                    <h5 class="modal-title fw-bold text-warning">Create Invoice</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form action="action/fees_action.php" method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="student_id" id="modal_student_id">
                        <input type="hidden" name="billing_month" value="<?php echo $selected_month; ?>">
                        
                        <div class="mb-3 text-center">
                            <h5 id="modal_student_name" class="text-white mb-0"></h5>
                            <small class="text-white-50">For <?php echo date('F, Y', strtotime($selected_month)); ?></small>
                        </div>

                        <div class="mb-3">
                            <label class="small text-white-50">Fee Type</label>
                            <select name="fee_type_id" class="form-select bg-dark text-white border-secondary" required>
                                <?php 
                                    $fee_types->data_seek(0);
                                    while($f = $fee_types->fetch_assoc()) {
                                        echo "<option value='".$f['id']."'>".$f['fee_name']." (".number_format($f['amount']).")</option>";
                                    }
                                ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="small text-white-50 text-info">Custom Amount (Optional)</label>
                            <input type="number" name="custom_amount" id="modal_custom_amount" class="form-control bg-dark text-white border-secondary" placeholder="Leave empty for default fee">
                            <div class="form-text text-white-50 small" style="font-size: 0.7rem;">
                                * Student's custom tuition fee: <span id="display_custom_fee" class="text-warning">0</span> MMK
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="small text-white-50">Due Date</label>
                            <input type="date" name="due_date" class="form-control bg-dark text-white border-secondary" value="<?php echo date('Y-m-t'); ?>" required>
                        </div>
                    </div>
                    <div class="modal-footer border-top border-secondary">
                        <button type="submit" name="create_invoice" class="btn btn-warning w-100 fw-bold">Confirm & Generate</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        document.getElementById('sidebarCollapse').addEventListener('click', function () {
            document.getElementById('sidebar').classList.toggle('active');
        });

        // Open Modal with Data
        function openGenModal(id, name, customFee) {
            document.getElementById('modal_student_id').value = id;
            document.getElementById('modal_student_name').innerText = name;
            
            // Show custom fee hint
            document.getElementById('display_custom_fee').innerText = (customFee > 0) ? new Intl.NumberFormat().format(customFee) : 'None';
            
            // Reset input
            document.getElementById('modal_custom_amount').value = ''; 

            new bootstrap.Modal(document.getElementById('quickGenModal')).show();
        }

        // Alerts
        <?php if(isset($_SESSION['success'])): ?>
            Swal.fire({
                icon: 'success', title: 'Success', text: '<?php echo $_SESSION['success']; ?>',
                background: '#152e35', color: '#fff', timer: 1500, showConfirmButton: false
            });
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>
    </script>
</body>
</html>