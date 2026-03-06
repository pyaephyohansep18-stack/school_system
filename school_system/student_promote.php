<?php
session_start();
include 'core/db.php';

if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit(); }
$page = 'promote_student';

// Classes Fetch (Exclude current class later via JS/PHP logic if needed)
$classes = $conn->query("SELECT * FROM classes ORDER BY class_name ASC");

// --- SEARCH LOGIC ---
$student = null;
if (isset($_GET['search_term'])) {
    $term = $conn->real_escape_string($_GET['search_term']);
    $sql = "SELECT s.*, c.class_name, c.section 
            FROM students s 
            LEFT JOIN classes c ON s.class_id = c.id 
            WHERE s.admission_no = '$term' OR s.full_name LIKE '%$term%' LIMIT 1";
    $result = $conn->query($sql);
    if ($result->num_rows > 0) {
        $student = $result->fetch_assoc();
    } else {
        $error = "Student not found!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Promote Student</title>
    <link href="assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/vendor/fontawesome/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <style>
        .card-glass { background: rgba(21, 46, 53, 0.95); border: 1px solid rgba(255,255,255,0.1); border-radius: 12px; }
        .form-control, .form-select { background-color: #212529 !important; color: #fff !important; border: 1px solid #495057; }
        .form-control:focus, .form-select:focus { border-color: #00d2d3; box-shadow: none; }
        
        .fee-table { width: 100%; font-size: 0.85rem; color: #eee; }
        .fee-table th { color: #00d2d3; font-weight: 600; border-bottom: 1px solid rgba(255,255,255,0.2); padding-bottom: 8px; }
        .fee-table td { padding: 8px 0; border-bottom: 1px dashed rgba(255,255,255,0.1); }
        .fee-total-row { border-top: 2px solid rgba(255,255,255,0.3); font-weight: bold; font-size: 1.1rem; color: #ffc107; }
    </style>
</head>
<body>
    <div class="wrapper">
        <?php include 'includes/sidebar.php'; ?>
        <div id="content">
            <?php include 'includes/header.php'; ?>
            
            <div class="container-fluid p-4">
                <h3 class="text-white fw-bold mb-4"><i class="fas fa-level-up-alt me-2 text-warning"></i> Promote Student</h3>

                <div class="card card-glass mb-4">
                    <div class="card-body">
                        <form method="GET" class="row g-2 align-items-center">
                            <div class="col-md-8">
                                <input type="text" name="search_term" class="form-control" placeholder="Enter Admission No or Student Name..." value="<?php echo isset($_GET['search_term']) ? $_GET['search_term'] : ''; ?>" required>
                            </div>
                            <div class="col-md-4">
                                <button type="submit" class="btn btn-info w-100 fw-bold"><i class="fas fa-search me-2"></i> Find Student</button>
                            </div>
                        </form>
                        <?php if(isset($error)): ?>
                            <div class="alert alert-danger mt-3 mb-0 py-2"><?php echo $error; ?></div>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if($student): ?>
                <form action="action/student_action.php" method="POST">
                    <input type="hidden" name="promote_student" value="1">
                    <input type="hidden" name="student_id" value="<?php echo $student['id']; ?>">

                    <div class="row">
                        <div class="col-md-4 mb-4">
                            <div class="card card-glass h-100 text-center p-3">
                                <img src="<?php echo $student['photo']; ?>" class="rounded-circle border border-3 border-info mb-3" width="120" height="120" style="object-fit:cover;">
                                <h4 class="text-white fw-bold"><?php echo $student['full_name']; ?></h4>
                                <p class="text-warning mb-1"><?php echo $student['admission_no']; ?></p>
                                <hr class="border-secondary">
                                <div class="text-start px-3">
                                    <small class="text-white-50">Current Class:</small>
                                    <h5 class="text-info"><?php echo $student['class_name'] . ' (' . $student['section'] . ')'; ?></h5>
                                    
                                    <small class="text-white-50 mt-3 d-block">Current Plan:</small>
                                    <p class="text-white"><?php echo ucfirst($student['payment_plan']); ?></p>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-8">
                            <div class="card card-glass h-100">
                                <div class="card-header bg-transparent border-bottom border-secondary p-3">
                                    <h5 class="text-white mb-0">Re-Enrollment Details</h5>
                                </div>
                                <div class="card-body">
                                    
                                    <div class="row g-3 mb-4">
                                        <div class="col-md-6">
                                            <label class="form-label text-warning small fw-bold">Select Next Class</label>
                                            <select name="new_class_id" id="class_select" class="form-select" required>
                                                <option value="">-- Choose Class --</option>
                                                <?php 
                                                if ($classes->num_rows > 0) {
                                                    $classes->data_seek(0);
                                                    while($c = $classes->fetch_assoc()) {
                                                        // Show all classes (or filter current out)
                                                        echo '<option value="'.$c['id'].'">'.$c['class_name'].' ('.$c['academic_year'].')</option>';
                                                    }
                                                }
                                                ?>
                                            </select>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label text-warning small fw-bold">New Payment Plan</label>
                                            <select name="new_payment_plan" id="payment_plan" class="form-select" required>
                                                <option value="installment">Installment (လစဉ်)</option>
                                                <option value="full">Full Payment (အကျေ)</option>
                                            </select>
                                        </div>
                                    </div>

                                    <div class="row g-2 mb-3 p-2 bg-dark rounded border border-secondary">
                                        <div class="col-6">
                                            <div class="input-group input-group-sm">
                                                <span class="input-group-text bg-secondary text-white">1 USD</span>
                                                <input type="number" name="usd_rate" id="usd_rate" class="form-control" value="3500" onkeyup="calculateTotal()">
                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <div class="input-group input-group-sm">
                                                <span class="input-group-text bg-secondary text-white">1 GBP</span>
                                                <input type="number" name="gbp_rate" id="gbp_rate" class="form-control" value="4500" onkeyup="calculateTotal()">
                                            </div>
                                        </div>
                                    </div>

                                    <div class="card bg-dark mb-4">
                                        <div class="card-body p-3">
                                            <table class="fee-table">
                                                <thead>
                                                    <tr>
                                                        <th class="text-start">Fee Type</th>
                                                        <th class="text-end">Original</th>
                                                        <th class="text-end">Payable (MMK)</th>
                                                    </tr>
                                                </thead>
                                                <tbody id="fee_rows">
                                                    <tr><td colspan="3" class="text-center text-muted py-3">Select a class to view fees...</td></tr>
                                                </tbody>
                                                <tfoot>
                                                    <tr>
                                                        <td colspan="2" class="text-end pt-3 text-white-50">TOTAL DUE NOW:</td>
                                                        <td class="text-end pt-3 fee-total-row"><span id="grand_total">0</span> Ks</td>
                                                    </tr>
                                                </tfoot>
                                            </table>
                                        </div>
                                    </div>

                                    <div class="mb-4">
                                        <label class="form-label text-white small">Deposit Amount (Cash Received)</label>
                                        <input type="number" name="deposit_amount" id="deposit_amount" class="form-control fw-bold text-success" value="0" required>
                                        <div class="form-text text-white-50">Enter '0' if no payment is made today. Invoice will be generated as Unpaid.</div>
                                    </div>

                                    <button type="submit" class="btn btn-success fw-bold w-100 py-2">
                                        <i class="fas fa-check-circle me-2"></i> Confirm Promotion
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
                <?php endif; ?>

            </div>
        </div>
    </div>
    
    <script src="assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
    <script>
    // --- FEE CALCULATION LOGIC (Same as student_add.php) ---
    let feeData = [];

    $('#class_select').change(function(){
        let classId = $(this).val();
        if(classId){
            $('#fee_rows').html('<tr><td colspan="3" class="text-center text-info">Loading fees...</td></tr>');
            
            $.ajax({
                url: 'action/get_fees.php', // Ensure this file exists
                type: 'POST',
                data: {class_id: classId},
                dataType: 'json',
                success: function(response){
                    feeData = response;
                    calculateTotal();
                }
            });
        }
    });

    $('#payment_plan, #usd_rate, #gbp_rate').on('change keyup', function(){
        calculateTotal();
    });

    function calculateTotal() {
        let tbody = $('#fee_rows');
        tbody.empty();

        if(!feeData || feeData.length === 0) {
            tbody.html('<tr><td colspan="3" class="text-center text-muted">No fees found.</td></tr>');
            $('#grand_total').text('0');
            $('#deposit_amount').val(0);
            return;
        }

        let plan = $('#payment_plan').val();
        let usd = parseFloat($('#usd_rate').val()) || 1;
        let gbp = parseFloat($('#gbp_rate').val()) || 1;
        let totalPayable = 0;

        feeData.forEach(fee => {
            let originalAmount = parseFloat(fee.total_fee);
            let currency = fee.currency;
            let feeName = fee.fee_type;
            let offset = parseInt(fee.due_offset) || 0; 
            
            // Rate
            let amountMMK = originalAmount;
            let symbol = 'Ks';
            if(currency === 'USD') { amountMMK = originalAmount * usd; symbol = '$'; }
            else if(currency === 'GBP') { amountMMK = originalAmount * gbp; symbol = '£'; }

            let payAmount = 0;
            let note = '';
            let rowClass = '';

            // --- LOGIC (Matches student_add.php) ---
            if (offset > 0 && plan !== 'full') {
                // Installment + Offset = Pay Later
                payAmount = 0;
                note = `<span class="text-warning">Due later (Month ${offset})</span>`;
                rowClass = 'text-white-50';
            } else {
                // Immediate Payment (or Full Plan Override)
                if (fee.payment_plan === 'Full' || feeName.toLowerCase().includes('register')) {
                    payAmount = amountMMK;
                    note = 'One-time Full';
                } else {
                    // Installment Fee Structure
                    if (plan === 'full') {
                        // Converted to Full
                        let discountVal = parseFloat(fee.full_payment_discount) || 0;
                        let discountMMK = discountVal * (currency==='USD'?usd : (currency==='GBP'?gbp : 1));
                        payAmount = amountMMK - discountMMK;
                        note = 'Full (Disc: -' + Math.round(discountMMK).toLocaleString() + ')';
                    } else {
                        // Normal Installment
                        let downPayment = parseFloat(fee.down_payment) || 0;
                        if(downPayment > 0) {
                            let downMMK = downPayment * (currency==='USD'?usd : (currency==='GBP'?gbp : 1));
                            payAmount = downMMK;
                            note = 'Down Payment';
                        } else {
                            let months = parseInt(fee.installment_months) || 10;
                            payAmount = amountMMK / months;
                            note = '1st Installment';
                        }
                    }
                }
                totalPayable += payAmount;
            }

            let row = `
                <tr class="${rowClass}">
                    <td>
                        <span class="d-block text-white">${feeName}</span>
                        <small class="text-white-50" style="font-size:0.7rem;">${note}</small>
                    </td>
                    <td class="text-end text-white-50">${symbol}${originalAmount.toLocaleString()}</td>
                    <td class="text-end text-info fw-bold">${Math.round(payAmount).toLocaleString()} Ks</td>
                </tr>`;
            tbody.append(row);
        });

        let finalTotal = Math.round(totalPayable);
        $('#grand_total').text(finalTotal.toLocaleString());
        
        // Auto-fill deposit (User can change it)
        $('#deposit_amount').val(finalTotal); 
    }
    </script>
</body>
</html>