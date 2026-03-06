<?php
session_start();
include 'core/db.php';

// Login Check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: index.php"); exit();
}
$page = 'fee_setup';

// --- SAVE HANDLER ---
if (isset($_POST['save_fee'])) {
    $year = $_POST['academic_year'];
    
    if (!empty($_POST['new_class_level'])) {
        $level = trim($_POST['new_class_level']); 
    } else {
        $level = $_POST['existing_class_level']; 
    }

    if(empty($level)) {
        $_SESSION['error'] = "Please select or type a Class Name!";
    } else {
        $success_count = 0;
        $mode = $_POST['mode']; // 'installment' or 'full'
        
        $fee_types = $_POST['fee_type']; 
        $currencies = $_POST['currency']; 
        $amounts = $_POST['amount'];
        $offsets = $_POST['due_offset'];
        
        $downs = isset($_POST['down_payment']) ? $_POST['down_payment'] : [];
        $months_arr = isset($_POST['months']) ? $_POST['months'] : [];
        $discounts = isset($_POST['discount']) ? $_POST['discount'] : [];

        $stmt = $conn->prepare("INSERT INTO fee_structures (class_level, currency, fee_type, total_fee, down_payment, full_payment_discount, payment_plan, installment_months, due_offset, academic_year) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

        for ($i = 0; $i < count($fee_types); $i++) {
            $f_type = $fee_types[$i];
            $f_currency = $currencies[$i]; 
            $f_amount = $amounts[$i];
            $f_offset = !empty($offsets[$i]) ? $offsets[$i] : 0;
            
            // Default Values
            $f_down = 0; $f_months = 1; $f_discount = 0; $f_plan = 'Full';

            if ($mode == 'installment') {
                $f_plan = 'Installment';
                $f_down = !empty($downs[$i]) ? $downs[$i] : 0;
                $f_months = !empty($months_arr[$i]) ? $months_arr[$i] : 10;
                // *** FIXED: Allow Discount in Installment Mode ***
                $f_discount = !empty($discounts[$i]) ? $discounts[$i] : 0; 
            } else {
                $f_plan = 'Full';
                $f_discount = !empty($discounts[$i]) ? $discounts[$i] : 0;
            }

            if(empty($f_amount) || $f_amount == 0) continue;

            $check = $conn->query("SELECT id FROM fee_structures WHERE academic_year='$year' AND class_level='$level' AND fee_type='$f_type'");
            if($check->num_rows == 0){
                $stmt->bind_param("sssddssiis", $level, $f_currency, $f_type, $f_amount, $f_down, $f_discount, $f_plan, $f_months, $f_offset, $year);
                if($stmt->execute()) $success_count++;
            }
        }
        
        if($success_count > 0) $_SESSION['success'] = "Successfully added " . ucfirst($mode) . " Fees!";
        else $_SESSION['error'] = "No fees added (Check for duplicates).";
    }
    header("Location: fee_setup.php"); exit();
}

// --- UPDATE HANDLER ---
if (isset($_POST['update_structure'])) {
    $id = $_POST['structure_id'];
    $year = $_POST['academic_year'];
    $level = $_POST['class_level'];
    $currency = $_POST['currency'];
    $fee_type = $_POST['fee_type'];
    $payment_plan = $_POST['payment_plan'];
    $fee = $_POST['total_fee'];
    $down = $_POST['down_payment'];
    $discount = $_POST['discount'];
    $months = ($payment_plan == 'Full') ? 1 : $_POST['months'];
    $offset = $_POST['due_offset'];

    $check = $conn->query("SELECT id FROM fee_structures WHERE academic_year='$year' AND class_level='$level' AND fee_type='$fee_type' AND id != '$id'");
    
    if($check->num_rows > 0){
        $_SESSION['error'] = "Cannot Update! Duplicate Fee Type.";
    } else {
        $stmt = $conn->prepare("UPDATE fee_structures SET class_level=?, currency=?, fee_type=?, total_fee=?, down_payment=?, full_payment_discount=?, payment_plan=?, installment_months=?, due_offset=?, academic_year=? WHERE id=?");
        $stmt->bind_param("sssddssiisi", $level, $currency, $fee_type, $fee, $down, $discount, $payment_plan, $months, $offset, $year, $id);
        if($stmt->execute()) $_SESSION['success'] = "Fee Structure Updated!";
        else $_SESSION['error'] = "Update Failed!";
    }
    header("Location: fee_setup.php"); exit();
}

// --- DELETE HANDLER ---
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $conn->query("DELETE FROM fee_structures WHERE id='$id'");
    $_SESSION['success'] = "Fee deleted!";
    header("Location: fee_setup.php"); exit();
}

// --- DATA PREPARATION ---
$class_options = [];
$q = $conn->query("SELECT DISTINCT class_name FROM classes WHERE class_name != '' ORDER BY class_name ASC");
while($row = $q->fetch_assoc()){ $class_options[] = trim($row['class_name']); }
$class_options = array_unique($class_options);

$academic_years = [];
$current_y = date('Y');
for ($i = 0; $i < 3; $i++) { $academic_years[] = ($current_y + $i) . "-" . ($current_y + $i + 1); }

$fees_grouped = []; 
$raw_fees = $conn->query("SELECT * FROM fee_structures ORDER BY academic_year DESC, class_level ASC");
if($raw_fees) {
    while($row = $raw_fees->fetch_assoc()) {
        $fees_grouped[$row['academic_year']][$row['class_level']][] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Fee Structure Setup</title>
    <link href="assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/vendor/fontawesome/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <style>
        .card-dark { background: rgba(21, 46, 53, 0.9); border: 1px solid rgba(255,255,255,0.1); border-radius: 12px; }
        .form-control, .form-select { background-color: #212529 !important; color: #fff !important; border: 1px solid #6c757d; }
        
        .nav-tabs .nav-link { color: #aaa; border: none; font-weight: bold; padding: 15px 25px; background: rgba(0,0,0,0.2); margin-right: 5px; border-radius: 10px 10px 0 0; }
        .nav-tabs .nav-link.active { background: #0f172a; color: #00d2d3; border-top: 3px solid #00d2d3; }
        .tab-content { background: #0f172a; border: 1px solid rgba(255,255,255,0.1); border-top: none; padding: 20px; border-radius: 0 0 12px 12px; }
        
        .table-input { background: transparent; border: 1px solid rgba(255,255,255,0.1); color: #fff; width: 100%; padding: 5px; text-align: center; border-radius: 4px; }
        .table-input:focus { border-color: #00d2d3; outline: none; background: rgba(0,0,0,0.2); }
        
        select.table-input { appearance: none; -webkit-appearance: none; cursor: pointer; }
        select.table-input option { background-color: #1e293b; color: white; }

        .accordion-item { background: transparent; border: 1px solid rgba(255,255,255,0.1); margin-bottom: 10px; }
        .accordion-button { background: rgba(255,255,255,0.05); color: #fff; }
        .accordion-button:not(.collapsed) { background: rgba(0, 210, 211, 0.1); color: #00d2d3; }
        .btn-toggle-input { cursor: pointer; color: #ffc107; font-size: 0.8rem; text-decoration: underline; display: block; margin-top: 5px; }
    </style>
</head>
<body>
    <div class="wrapper">
        <?php include 'includes/sidebar.php'; ?>
        
        <div id="content">
            <?php include 'includes/header.php'; ?>
            
            <div class="container-fluid p-4">
                <h3 class="fw-bold text-white mb-4">Fee Structure Setup</h3>

                <ul class="nav nav-tabs" id="createTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="tab-install" data-bs-toggle="tab" data-bs-target="#create-install" type="button"><i class="fas fa-clock me-2"></i> Create Installment Fee</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="tab-full" data-bs-toggle="tab" data-bs-target="#create-full" type="button"><i class="fas fa-check-circle me-2"></i> Create Full Payment Fee</button>
                    </li>
                </ul>

                <div class="tab-content mb-5">
                    
                    <div class="tab-pane fade show active" id="create-install" role="tabpanel">
                        <form method="POST">
                            <input type="hidden" name="mode" value="installment">
                            <div class="row g-3 mb-4">
                                <div class="col-md-4">
                                    <label class="text-white-50 small">Academic Year</label>
                                    <select name="academic_year" class="form-select" required>
                                        <?php foreach ($academic_years as $ay): ?><option value="<?php echo $ay; ?>"><?php echo $ay; ?></option><?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="text-white-50 small">Class Name</label>
                                    <div id="select-mode-1">
                                        <select name="existing_class_level" class="form-select class-select">
                                            <option value="" selected disabled>-- Select Class --</option>
                                            <?php foreach($class_options as $cls): ?><option value="<?php echo $cls; ?>"><?php echo $cls; ?></option><?php endforeach; ?>
                                        </select>
                                        <span onclick="toggleInput(1, 'input')" class="btn-toggle-input">Type New?</span>
                                    </div>
                                    <div id="input-mode-1" style="display:none;">
                                        <input type="text" name="new_class_level" class="form-control" placeholder="e.g. Grade 10">
                                        <span onclick="toggleInput(1, 'select')" class="btn-toggle-input">Select Existing?</span>
                                    </div>
                                </div>
                                <div class="col-md-4 d-flex align-items-end">
                                    <button type="button" onclick="addRow('instBody')" class="btn btn-outline-info w-100"><i class="fas fa-plus"></i> Add Row</button>
                                </div>
                            </div>

                            <table class="table table-bordered table-dark">
                                <thead>
                                    <tr class="text-info small text-center">
                                        <th style="width: 20%">Fee Type</th>
                                        <th>Currency</th>
                                        <th>Total Amount</th>
                                        <th>Down Payment</th>
                                        <th>Months</th>
                                        <th>Collect After</th>
                                        <th>Discount (For Full)</th> 
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody id="instBody">
                                    <tr>
                                        <td>
                                            <select name="fee_type[]" class="table-input">
                                                <option value="Course Fee">Course Fee</option>
                                                <option value="Material Fee">Material Fee</option>
                                                <option value="Uniform Fee">Uniform Fee</option>
                                                <option value="Tuition Fee">Tuition Fee</option>
                                                <option value="Activity Fee">Activity Fee</option>
                                                <option value="Register Fee">Register Fee</option>
                                                <option value="Exam Fee">Exam Fee</option>
                                            </select>
                                        </td>
                                        <td>
                                            <select name="currency[]" class="table-input">
                                                <option value="MMK">MMK</option><option value="USD">USD</option><option value="GBP">GBP</option>
                                            </select>
                                        </td>
                                        <td><input type="number" name="amount[]" class="table-input" placeholder="0" required></td>
                                        <td><input type="number" name="down_payment[]" class="table-input" placeholder="0"></td>
                                        <td><input type="number" name="months[]" class="table-input" value="10"></td>
                                        <td><input type="number" name="due_offset[]" class="table-input" value="0" placeholder="Month"></td>
                                        <td><input type="number" name="discount[]" class="table-input" placeholder="0"></td>
                                        <td class="text-center"><button type="button" class="btn btn-sm btn-danger remove-row" disabled><i class="fas fa-times"></i></button></td>
                                    </tr>
                                </tbody>
                            </table>
                            <button type="submit" name="save_fee" class="btn btn-info w-100 fw-bold mt-3">Save Installment Fees</button>
                        </form>
                    </div>

                    <div class="tab-pane fade" id="create-full" role="tabpanel">
                        <form method="POST">
                            <input type="hidden" name="mode" value="full">
                            <div class="row g-3 mb-4">
                                <div class="col-md-4">
                                    <label class="text-white-50 small">Academic Year</label>
                                    <select name="academic_year" class="form-select" required>
                                        <?php foreach ($academic_years as $ay): ?><option value="<?php echo $ay; ?>"><?php echo $ay; ?></option><?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="text-white-50 small">Class Name</label>
                                    <div id="select-mode-2">
                                        <select name="existing_class_level" class="form-select class-select">
                                            <option value="" selected disabled>-- Select Class --</option>
                                            <?php foreach($class_options as $cls): ?><option value="<?php echo $cls; ?>"><?php echo $cls; ?></option><?php endforeach; ?>
                                        </select>
                                        <span onclick="toggleInput(2, 'input')" class="btn-toggle-input">Type New?</span>
                                    </div>
                                    <div id="input-mode-2" style="display:none;">
                                        <input type="text" name="new_class_level" class="form-control" placeholder="e.g. Grade 10">
                                        <span onclick="toggleInput(2, 'select')" class="btn-toggle-input">Select Existing?</span>
                                    </div>
                                </div>
                                <div class="col-md-4 d-flex align-items-end">
                                    <button type="button" onclick="addRow('fullBody')" class="btn btn-outline-success w-100"><i class="fas fa-plus"></i> Add Row</button>
                                </div>
                            </div>

                            <table class="table table-bordered table-dark">
                                <thead>
                                    <tr class="text-success small text-center">
                                        <th style="width: 20%">Fee Type</th>
                                        <th>Currency</th>
                                        <th>Total Amount</th>
                                        <th>Discount (Optional)</th>
                                        <th>Collect After (Month)</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody id="fullBody">
                                    <tr>
                                        <td>
                                            <select name="fee_type[]" class="table-input">
                                                <option value="Register Fee">Register Fee</option>
                                                <option value="Exam Fee">Exam Fee</option>
                                                <option value="Material Fee">Material Fee</option>
                                                <option value="Uniform Fee">Uniform Fee</option>
                                                <option value="Course Fee">Course Fee</option>
                                            </select>
                                        </td>
                                        <td>
                                            <select name="currency[]" class="table-input">
                                                <option value="GBP">GBP</option><option value="USD">USD</option><option value="MMK">MMK</option>
                                            </select>
                                        </td>
                                        <td><input type="number" name="amount[]" class="table-input" placeholder="0" required></td>
                                        <td><input type="number" name="discount[]" class="table-input" placeholder="0"></td>
                                        <td>
                                            <input type="number" name="due_offset[]" class="table-input" value="0" placeholder="0 = Immediate">
                                        </td>
                                        <td class="text-center"><button type="button" class="btn btn-sm btn-danger remove-row" disabled><i class="fas fa-times"></i></button></td>
                                    </tr>
                                </tbody>
                            </table>
                            <button type="submit" name="save_fee" class="btn btn-success w-100 fw-bold mt-3">Save Full Payment Fees</button>
                        </form>
                    </div>

                </div>

                <h5 class="text-white fw-bold mb-3"><i class="fas fa-list me-2"></i> Existing Fee Structures</h5>
                <?php if(empty($fees_grouped)): ?>
                    <div class="alert alert-dark border-secondary text-center text-white-50">No existing fees found.</div>
                <?php else: ?>
                    <?php foreach($fees_grouped as $year => $classes): ?>
                        <div class="mb-4">
                            <h6 class="text-white-50 border-bottom border-secondary pb-2">Academic Year: <span class="text-warning"><?php echo $year; ?></span></h6>
                            <div class="accordion" id="acc_<?php echo str_replace('-','', $year); ?>">
                                <?php foreach($classes as $class_name => $fees): $uid = md5($year.$class_name); ?>
                                <div class="accordion-item">
                                    <h2 class="accordion-header">
                                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#c_<?php echo $uid; ?>">
                                            <?php echo $class_name; ?> <span class="badge bg-secondary ms-2"><?php echo count($fees); ?> Fees</span>
                                        </button>
                                    </h2>
                                    <div id="c_<?php echo $uid; ?>" class="accordion-collapse collapse" data-bs-parent="#acc_<?php echo str_replace('-','', $year); ?>">
                                        <div class="accordion-body p-0">
                                            <table class="table table-dark table-hover mb-0 align-middle small">
                                                <thead>
                                                    <tr class="text-white-50">
                                                        <th class="ps-3">Type</th><th>Amount</th><th>Plan</th><th>Detail</th><th>Start</th><th class="text-end pe-3">Action</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach($fees as $f): ?>
                                                    <tr>
                                                        <td class="ps-3 fw-bold text-white"><?php echo $f['fee_type']; ?></td>
                                                        <td>
                                                            <span class="text-warning fw-bold"><?php echo number_format($f['total_fee']); ?></span> 
                                                            <span class="text-muted"><?php echo $f['currency']; ?></span>
                                                        </td>
                                                        <td>
                                                            <?php if($f['payment_plan']=='Installment'): ?>
                                                                <span class="badge bg-info bg-opacity-25 text-info">Installment</span>
                                                            <?php else: ?>
                                                                <span class="badge bg-success bg-opacity-25 text-success">Full Pay</span>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td>
                                                            <?php if($f['payment_plan']=='Installment'): ?>
                                                                Down: <?php echo number_format($f['down_payment']); ?> | <?php echo $f['installment_months']; ?> Mos 
                                                                <?php if($f['full_payment_discount']>0): ?>
                                                                    <br><small class="text-success">(Disc: -<?php echo number_format($f['full_payment_discount']); ?>)</small>
                                                                <?php endif; ?>
                                                            <?php else: ?>
                                                                Disc: <?php echo number_format($f['full_payment_discount']); ?>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td><?php echo ($f['due_offset']==0)?'Immed.':'Mo '.$f['due_offset']; ?></td>
                                                        <td class="text-end pe-3">
                                                            <button onclick='openEditModal(<?php echo json_encode($f); ?>)' class="btn btn-sm text-info"><i class="fas fa-pen"></i></button>
                                                            <a href="fee_setup.php?delete=<?php echo $f['id']; ?>" class="text-danger ms-2" onclick="return confirm('Delete?')"><i class="fas fa-trash"></i></a>
                                                        </td>
                                                    </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>

            </div>
        </div>
    </div>

    <div class="modal fade" id="editModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content" style="background: #1e293b; color: #fff; border: 1px solid rgba(255,255,255,0.1);">
                <div class="modal-header border-bottom border-secondary">
                    <h5 class="modal-title fw-bold text-warning">Edit Fee</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="structure_id" id="edit_id">
                        <div class="row g-3 mb-3">
                            <div class="col-6"><label class="small text-white-50">Academic Year</label><select name="academic_year" id="edit_year" class="form-select"><?php foreach ($academic_years as $ay): ?><option value="<?php echo $ay; ?>"><?php echo $ay; ?></option><?php endforeach; ?></select></div>
                            <div class="col-6"><label class="small text-white-50">Class Name</label><input type="text" name="class_level" id="edit_level" class="form-control" required></div>
                        </div>
                        <div class="row g-3 mb-3">
                            <div class="col-4"><label class="small text-white-50">Currency</label><select name="currency" id="edit_currency" class="form-select"><option value="MMK">MMK</option><option value="USD">USD</option><option value="GBP">GBP</option></select></div>
                            <div class="col-8">
                                <label class="small text-white-50">Fee Type</label>
                                <select name="fee_type" id="edit_fee_type" class="form-select">
                                    <option value="Course Fee">Course Fee</option>
                                    <option value="Register Fee">Register Fee</option>
                                    <option value="Exam Fee">Exam Fee</option>
                                    <option value="Material Fee">Material Fee</option>
                                    <option value="Uniform Fee">Uniform Fee</option>
                                </select>
                            </div>
                        </div>
                        <div class="mb-3"><label class="small text-white-50">Total Amount</label><input type="number" name="total_fee" id="edit_fee" class="form-control" required></div>
                        <div class="row g-3 mb-3">
                            <div class="col-6"><label class="small text-white-50">Plan</label><select name="payment_plan" id="edit_payment_plan" class="form-select" onchange="toggleEditPlan(this.value)"><option value="Installment">Installment</option><option value="Full">Full Payment</option></select></div>
                            <div class="col-6"><label class="small text-white-50">Months</label><input type="number" name="months" id="edit_months" class="form-control"></div>
                        </div>
                        <div class="row g-3">
                            <div class="col-4"><label class="small text-white-50">Down Pay</label><input type="number" name="down_payment" id="edit_down" class="form-control"></div>
                            <div class="col-4"><label class="small text-white-50">Discount</label><input type="number" name="discount" id="edit_discount" class="form-control"></div>
                            <div class="col-4"><label class="small text-white-50">Offset</label><input type="number" name="due_offset" id="edit_offset" class="form-control"></div>
                        </div>
                    </div>
                    <div class="modal-footer border-top border-secondary">
                        <button type="submit" name="update_structure" class="btn btn-info w-100 fw-bold">Update</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        function toggleInput(id, type) {
            if(type === 'input') { document.getElementById('select-mode-'+id).style.display = 'none'; document.getElementById('input-mode-'+id).style.display = 'block'; } 
            else { document.getElementById('select-mode-'+id).style.display = 'block'; document.getElementById('input-mode-'+id).style.display = 'none'; }
        }

        function addRow(tbodyId) {
            let tbody = document.getElementById(tbodyId);
            let newRow = tbody.rows[0].cloneNode(true);
            newRow.querySelectorAll('input').forEach(i => i.value = (i.name.includes('months'))?10:(i.name.includes('due_offset')?0:''));
            newRow.querySelector('.remove-row').disabled = false;
            newRow.querySelector('.remove-row').onclick = function() { this.closest('tr').remove(); };
            tbody.appendChild(newRow);
        }

        function openEditModal(data) {
            document.getElementById('edit_id').value = data.id;
            document.getElementById('edit_year').value = data.academic_year;
            document.getElementById('edit_level').value = data.class_level;
            document.getElementById('edit_currency').value = data.currency;
            document.getElementById('edit_fee_type').value = data.fee_type;
            document.getElementById('edit_payment_plan').value = data.payment_plan;
            document.getElementById('edit_fee').value = data.total_fee;
            document.getElementById('edit_down').value = data.down_payment;
            document.getElementById('edit_discount').value = data.full_payment_discount;
            document.getElementById('edit_months').value = data.installment_months;
            document.getElementById('edit_offset').value = data.due_offset;
            toggleEditPlan(data.payment_plan);
            new bootstrap.Modal(document.getElementById('editModal')).show();
        }

        function toggleEditPlan(plan) {
            const m = document.getElementById('edit_months');
            const d = document.getElementById('edit_down');
            const disc = document.getElementById('edit_discount');
            
            // In Edit Modal, we allow changing discount for both, 
            // but restrict Month/Down for Full Plan
            if(plan === 'Full') {
                m.value=1; m.readOnly=true; d.value=0; d.readOnly=true;
            } else {
                m.readOnly=false; d.readOnly=false;
            }
        }

        <?php if(isset($_SESSION['success'])): ?>
            Swal.fire({ icon: 'success', title: 'Done', text: '<?php echo $_SESSION['success']; ?>', background: '#1e293b', color: '#fff', timer: 1500, showConfirmButton: false });
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>
    </script>
</body>
</html>