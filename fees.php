<?php
session_start();
include 'core/db.php';

$allowed_roles = ['admin', 'manager', 'finance', 'staff'];
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], $allowed_roles)) {
    header("Location: index.php"); exit();
}
$page = 'fees';
$classes = $conn->query("SELECT * FROM classes ORDER BY class_name ASC");
$months = [
    date('Y').'-01' => 'January '.date('Y'), date('Y').'-02' => 'February '.date('Y'), 
    date('Y').'-03' => 'March '.date('Y'),   date('Y').'-04' => 'April '.date('Y'), 
    date('Y').'-05' => 'May '.date('Y'),     date('Y').'-06' => 'June '.date('Y'),
    date('Y').'-07' => 'July '.date('Y'),    date('Y').'-08' => 'August '.date('Y'), 
    date('Y').'-09' => 'September '.date('Y'), date('Y').'-10' => 'October '.date('Y'), 
    date('Y').'-11' => 'November '.date('Y'), date('Y').'-12' => 'December '.date('Y')
];
$current_month = date('Y-m');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Collect Fees</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/vendor/fontawesome/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <style>
        body { background-color: #0f172a; color: #fff; font-family: 'Inter', sans-serif; }
        .glass-card {
            background: rgba(30, 41, 59, 0.95);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 4px 30px rgba(0,0,0,0.2);
        }
        .form-control, .form-select {
            background: rgba(0,0,0,0.3); border: 1px solid rgba(255,255,255,0.2);
            color: #fff; border-radius: 8px;
        }
        .form-control:focus, .form-select:focus {
            background: rgba(0,0,0,0.5); border-color: #00d2d3; color: #fff; box-shadow: none;
        }
        .calc-box { 
            background: rgba(0,0,0,0.4); 
            padding: 15px; 
            border-radius: 8px; 
            border: 1px dashed rgba(255,255,255,0.1); 
        }
        .rate-box {
            background: rgba(255, 193, 7, 0.1);
            border: 1px solid rgba(255, 193, 7, 0.3);
            padding: 10px;
            border-radius: 8px;
            margin-bottom: 15px;
        }
        .table-custom { color: #fff; --bs-table-bg: transparent; }
        .table-custom td, .table-custom th { border-bottom: 1px solid rgba(255,255,255,0.1); vertical-align: middle; }
    </style>
</head>
<body>
    <div class="wrapper">
        <?php include 'includes/sidebar.php'; ?>
        <div id="content">
            <?php include 'includes/header.php'; ?>
            <div class="container-fluid p-4">
                
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h3 class="fw-bold text-white"><i class="fas fa-cash-register text-success me-2"></i> Collect Fees</h3>
                    <a href="invoice_list.php" class="btn btn-outline-light btn-sm rounded-pill"><i class="fas fa-list me-2"></i> History</a>
                </div>

                <div class="row">
                    <div class="col-md-4 mb-4">
                        <div class="glass-card h-100">
                            <h5 class="text-white border-bottom border-secondary pb-2 mb-3">1. Payment Details</h5>
                            <form id="invoiceForm" action="action/generate_invoice.php" method="POST">
                                <div class="mb-3">
                                    <label class="text-white-50 small">Class</label>
                                    <select id="class_select" class="form-select" required>
                                        <option value="">-- Select Class --</option>
                                        <?php while($c = $classes->fetch_assoc()): ?>
                                            <option value="<?php echo $c['id']; ?>"><?php echo $c['class_name'] . " (" . $c['section'] . ")"; ?></option>
                                        <?php endwhile; ?>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label class="text-white-50 small">Student</label>
                                    <select name="student_id" id="student_select" class="form-select" required disabled>
                                        <option value="">-- First Select Class --</option>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label class="text-white-50 small">Billing Month</label>
                                    <select name="billing_month" id="billing_month" class="form-select">
                                        <?php foreach($months as $key => $val): ?>
                                            <option value="<?php echo $key; ?>" <?php echo ($key == $current_month) ? 'selected' : ''; ?>>
                                                <?php echo $val; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div id="generate_btn_area" style="display:none;">
                                    
                                    <div class="rate-box">
                                        <label class="small text-warning fw-bold mb-1"><i class="fas fa-exchange-alt me-1"></i> Today's Exchange Rate</label>
                                        <div class="row g-2">
                                            <div class="col-6">
                                                <div class="input-group input-group-sm">
                                                    <span class="input-group-text bg-dark text-white border-secondary">USD</span>
                                                    <input type="number" name="usd_rate" id="usd_rate" class="form-control bg-dark text-white border-secondary text-end" value="3500">
                                                </div>
                                            </div>
                                            <div class="col-6">
                                                <div class="input-group input-group-sm">
                                                    <span class="input-group-text bg-dark text-white border-secondary">GBP</span>
                                                    <input type="number" name="gbp_rate" id="gbp_rate" class="form-control bg-dark text-white border-secondary text-end" value="4500">
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="calc-box mb-3">
                                        <div class="d-flex justify-content-between mb-1">
                                            <span class="text-white-50">Subtotal (MMK):</span>
                                            <span class="fw-bold text-white" id="sub_total_display">0</span>
                                        </div>
                                        
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <span class="text-white-50 small">Discount (MMK):</span>
                                            <input type="number" name="discount_amount" id="discount_amount" class="form-control form-control-sm text-end bg-dark text-warning border-secondary" style="width: 100px;" value="0" placeholder="0">
                                        </div>

                                        <div class="d-flex justify-content-between mb-2 border-top border-secondary pt-2">
                                            <span class="text-info fw-bold">Net Payable:</span>
                                            <span class="fw-bold text-info" id="net_total_display">0</span>
                                        </div>

                                        <div class="mb-2">
                                            <label class="text-success small fw-bold">Paid Amount (MMK)</label>
                                            <input type="number" name="paid_amount" id="paid_amount" class="form-control bg-dark text-success fw-bold border-success" placeholder="Enter Amount">
                                        </div>

                                        <div class="d-flex justify-content-between mt-2">
                                            <span class="text-white-50 small">Balance Due:</span>
                                            <span class="fw-bold text-danger" id="balance_display">0</span>
                                        </div>
                                    </div>

                                    <button type="submit" name="pay_generate" class="btn btn-success w-100 fw-bold rounded-pill py-2 shadow">
                                        <i class="fas fa-check-circle me-2"></i> Pay & Generate
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <div class="col-md-8">
                        <div class="glass-card h-100">
                            <h5 class="text-white border-bottom border-secondary pb-2 mb-3">2. Fee Status</h5>
                            <div id="fee_status_area">
                                <div class="text-center text-muted py-5">
                                    <i class="fas fa-user-graduate fa-3x mb-3 opacity-25"></i>
                                    <p>Select a student to check fees.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <script src="assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
    <script>
        $(document).ready(function() {
            
            // 1. Fetch Students
            $('#class_select').change(function() {
                var classId = $(this).val();
                if (classId) {
                    $.ajax({
                        url: 'action/get_students_by_class.php',
                        type: 'POST',
                        data: { class_id: classId },
                        success: function(data) {
                            $('#student_select').html(data).prop('disabled', false);
                            $('#fee_status_area').html('<p class="text-center text-muted py-5">Select a student...</p>');
                            $('#generate_btn_area').hide();
                        }
                    });
                }
            });

            // 2. Fetch Fee Status
            $('#student_select, #billing_month').change(function() {
                var studentId = $('#student_select').val();
                var month = $('#billing_month').val();
                if (studentId && month) {
                    $.ajax({
                        url: 'action/get_student_fee_status.php',
                        type: 'POST',
                        data: { student_id: studentId, month: month },
                        success: function(response) {
                            $('#fee_status_area').html(response);
                            calculate();
                        }
                    });
                }
            });

            // 3. Calculation Logic (Currency Conversion Added)
            $(document).on('change', '.fee-checkbox', function() { calculate(); });
            $('#discount_amount, #paid_amount, #usd_rate, #gbp_rate').on('keyup change', function() { calculate(); });

            function calculate() {
                let totalMMK = 0;
                let count = 0;
                
                // Get Rates
                let usdRate = parseFloat($('#usd_rate').val()) || 1;
                let gbpRate = parseFloat($('#gbp_rate').val()) || 1;

                $('.fee-checkbox:checked').each(function() {
                    let amount = parseFloat($(this).data('amount')) || 0;
                    let currency = $(this).data('currency'); // USD, GBP, MMK

                    // Convert to MMK
                    let convertedAmount = amount;
                    if(currency === 'USD') convertedAmount = amount * usdRate;
                    if(currency === 'GBP') convertedAmount = amount * gbpRate;

                    totalMMK += convertedAmount;
                    count++;
                });

                // Display
                let discount = parseFloat($('#discount_amount').val()) || 0;
                let paid = parseFloat($('#paid_amount').val()) || 0;

                let netPayable = totalMMK - discount;
                if(netPayable < 0) netPayable = 0;

                let balance = netPayable - paid;
                if(balance < 0) balance = 0; 

                $('#sub_total_display').text(Math.round(totalMMK).toLocaleString());
                $('#net_total_display').text(Math.round(netPayable).toLocaleString());
                $('#balance_display').text(Math.round(balance).toLocaleString());

                if(count > 0) $('#generate_btn_area').fadeIn();
                else $('#generate_btn_area').hide();
            }
        });
        
        const sidebarCollapse = document.getElementById('sidebarCollapse');
        if(sidebarCollapse){
            sidebarCollapse.addEventListener('click', function () {
                document.getElementById('sidebar').classList.toggle('active');
            });
        }
    </script>
</body>
</html>