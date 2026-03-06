<?php
session_start();
include 'core/db.php';

// Login Check & Permission Check
// Admin, Manager, HR, Staff, Teacher, Finance အကုန်ဝင်လို့ရအောင် ပြင်ထားပါတယ်
$allowed_roles = ['admin', 'manager', 'hr', 'staff', 'teacher', 'finance'];

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], $allowed_roles)) {
    header("Location: index.php"); exit();
}

// Fetch Data
$classes = $conn->query("SELECT * FROM classes ORDER BY class_name ASC");
$buses = $conn->query("SELECT * FROM school_buses ORDER BY route_name ASC");

// Auto Admission No Logic
$current_year = date('Y');
$prefix = $current_year . "-"; 
$seq = 1; 
$res_max = $conn->query("SELECT MAX(CAST(SUBSTRING_INDEX(admission_no, '-', -1) AS UNSIGNED)) as max_seq FROM students WHERE admission_no LIKE '$prefix%'");
if ($res_max && $row = $res_max->fetch_assoc()) { if ($row['max_seq']) { $seq = $row['max_seq'] + 1; } }

while (true) {
    $next_admission_no = $prefix . str_pad($seq, 4, '0', STR_PAD_LEFT);
    $check = $conn->query("SELECT id FROM students WHERE admission_no = '$next_admission_no'");
    if ($check->num_rows == 0) break;
    $seq++; 
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>New Admission</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/vendor/fontawesome/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
    <style>
        :root { --primary: #00d2d3; --secondary: #5f27cd; --dark-bg: #0f172a; --glass: rgba(30, 41, 59, 0.95); }
        body { background-color: var(--dark-bg); color: #fff; font-family: 'Inter', sans-serif; padding-bottom: 50px; }

        .form-glass {
            background: var(--glass);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 4px 30px rgba(0,0,0,0.2);
        }
        .form-control, .form-select {
            background: rgba(0,0,0,0.3); border: 1px solid rgba(255,255,255,0.2);
            color: #fff; border-radius: 8px; padding: 10px;
        }
        .form-control:focus, .form-select:focus {
            background: rgba(0,0,0,0.5); border-color: var(--primary); color: #fff; box-shadow: none;
        }
        .image-upload-wrap {
            border: 2px dashed rgba(255,255,255,0.2); text-align: center;
            padding: 20px; border-radius: 10px; cursor: pointer; transition: 0.3s;
        }
        .image-upload-wrap:hover { border-color: var(--primary); background: rgba(255,255,255,0.05); }
        
        .fee-table { width: 100%; font-size: 0.85rem; color: #eee; }
        .fee-table th { color: var(--primary); font-weight: 600; border-bottom: 1px solid rgba(255,255,255,0.2); padding-bottom: 8px; }
        .fee-table td { padding: 10px 0; border-bottom: 1px dashed rgba(255,255,255,0.1); }
        .fee-total-row { border-top: 2px solid rgba(255,255,255,0.3); font-weight: bold; font-size: 1.2rem; color: #ffc107; }
        
        .balance-display {
            background: rgba(239, 68, 68, 0.15); border: 1px dashed #ef4444; color: #fca5a5;
            padding: 12px; border-radius: 8px; text-align: center; margin-top: 15px; display: none;
        }

        /* --- FIXED SCHEDULE BOX CSS --- */
        .schedule-box { 
            background: rgba(0,0,0,0.5) !important; /* Darker Background */
            border-radius: 8px; 
            padding: 15px; 
            margin-top: 20px; 
            display: none; 
            border: 1px solid rgba(255,255,255,0.15); 
        }
        /* Force Remove Bootstrap White Background */
        .schedule-table { 
            --bs-table-bg: transparent !important; 
            background-color: transparent !important;
            color: #fff !important; /* Force Text White */
        }
        .schedule-table th { 
            font-size: 0.75rem; 
            text-transform: uppercase; 
            color: #aaa !important; 
            border-bottom: 1px solid rgba(255,255,255,0.2) !important;
            background-color: transparent !important;
        }
        .schedule-table td { 
            font-size: 0.9rem; 
            padding: 10px 0; 
            border-bottom: 1px solid rgba(255,255,255,0.05) !important; 
            vertical-align: middle; 
            color: #fff !important; 
            background-color: transparent !important;
        }
        .schedule-date { 
            color: #00d2d3 !important; 
            font-family: monospace; 
            font-weight: bold;
        }
    </style>
</head>
<body>

    <div class="wrapper">
        <?php include 'includes/sidebar.php'; ?>

        <div id="content">
            <?php include 'includes/header.php'; ?>

            <div class="container-fluid p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h3 class="fw-bold text-white"><i class="fas fa-user-plus text-info me-2"></i> Student Admission</h3>
                    <a href="students.php" class="btn btn-outline-light btn-sm rounded-pill px-4">Cancel</a>
                </div>

                <form action="action/student_action.php" method="POST" enctype="multipart/form-data" id="admissionForm">
                    <input type="hidden" name="add_student" value="1">
                    
                    <div class="row">
                        <div class="col-lg-7 mb-4">
                            <div class="form-glass h-100">
                                <h5 class="text-white border-bottom border-secondary pb-2 mb-3">Personal Details</h5>
                                
                                <div class="row g-3">
                                    <div class="col-md-4">
                                        <div class="image-upload-wrap h-100 d-flex flex-column justify-content-center align-items-center" onclick="document.getElementById('fileInput').click()">
                                            <input type="file" name="student_photo" id="fileInput" hidden onchange="readURL(this)">
                                            <img id="previewImg" src="assets/img/default_student.png" style="width: 90px; height: 90px; border-radius: 50%; object-fit: cover; margin-bottom: 10px; border: 2px solid #fff;">
                                            <small class="text-info"><i class="fas fa-camera"></i> Upload Photo</small>
                                        </div>
                                    </div>
                                    <div class="col-md-8">
                                        <div class="mb-3">
                                            <label class="text-white-50 small">Admission No</label>
                                            <input type="text" name="admission_no" class="form-control fw-bold text-warning" value="<?php echo $next_admission_no; ?>" readonly>
                                        </div>
                                        <div class="mb-3">
                                            <label class="text-white-50 small">Full Name <span class="text-danger">*</span></label>
                                            <input type="text" name="full_name" class="form-control" required>
                                        </div>
                                    </div>
                                    
                                    <div class="col-md-6">
                                        <label class="text-white-50 small">Date of Birth</label>
                                        <input type="date" name="dob" class="form-control" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="text-white-50 small">Gender</label>
                                        <select name="gender" class="form-select">
                                            <option value="Male">Male</option>
                                            <option value="Female">Female</option>
                                        </select>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="text-white-50 small">Parent Name</label>
                                        <input type="text" name="parent_name" class="form-control" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="text-white-50 small">Parent Phone</label>
                                        <input type="text" name="parent_phone" class="form-control" required>
                                    </div>
                                    
                                    <div class="col-12">
                                        <label class="text-white-50 small">Address</label>
                                        <textarea name="address" class="form-control" rows="2"></textarea>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="text-white-50 small">Learning Mode</label>
                                        <select name="learning_mode" id="learningMode" class="form-select" onchange="toggleTransport()">
                                            <option value="On-Campus">On-Campus</option>
                                            <option value="Online">Online Learning</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="text-white-50 small">Transport</label>
                                        <select name="bus_id" id="busSelect" class="form-select">
                                            <option value="">-- No Transport --</option>
                                            <?php while($b = $buses->fetch_assoc()): ?>
                                                <option value="<?php echo $b['id']; ?>"><?php echo $b['route_name']; ?></option>
                                            <?php endwhile; ?>
                                        </select>
                                    </div>
                                    
                                    <div class="col-md-6">
                                        <label class="text-white-50 small">Join Date</label>
                                        <input type="date" name="join_date" id="join_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" onchange="calculateTotal()">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-5 mb-4">
                            <div class="form-glass border border-warning h-100">
                                <h5 class="text-warning border-bottom border-secondary pb-2 mb-3">
                                    <i class="fas fa-file-invoice-dollar me-2"></i> Fee & Payment
                                </h5>

                                <div class="mb-3">
                                    <label class="text-white small fw-bold">Select Class <span class="text-danger">*</span></label>
                                    <select name="class_id" id="class_select" class="form-select form-select-lg fw-bold bg-dark text-warning border-warning" required>
                                        <option value="">-- Choose Class --</option>
                                        <?php while($c = $classes->fetch_assoc()): ?>
                                            <option value="<?php echo $c['id']; ?>">
                                                <?php echo $c['class_name'] . " (" . $c['section'] . ")"; ?>
                                            </option>
                                        <?php endwhile; ?>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label class="text-white-50 small">Payment Plan</label>
                                    <select name="payment_plan" id="payment_plan" class="form-select bg-dark text-white">
                                        <option value="installment">Installment (Down Payment)</option>
                                        <option value="full">Full Payment (100%)</option>
                                    </select>
                                </div>

                                <div class="row g-2 mb-3 p-2 bg-dark rounded border border-secondary">
                                    <div class="col-12"><small class="text-muted d-block mb-1">Today's Exchange Rate</small></div>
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

                                <div class="card bg-dark mb-3">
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
                                                <tr><td colspan="3" class="text-center text-muted py-3">Select a Class first...</td></tr>
                                            </tbody>
                                            <tfoot>
                                                <tr>
                                                    <td colspan="2" class="text-end pt-3 text-white-50">TOTAL PAYABLE NOW:</td>
                                                    <td class="text-end pt-3 fee-total-row"><span id="grand_total">0</span> Ks</td>
                                                </tr>
                                            </tfoot>
                                        </table>
                                    </div>
                                </div>

                                <div class="mb-3 p-3 rounded" style="background: rgba(16, 185, 129, 0.1); border: 1px solid #10b981;">
                                    <label class="text-success small fw-bold">Cash Received (Deposit)</label>
                                    <input type="number" name="deposit_amount" id="deposit_amount" class="form-control fw-bold text-success fs-5" placeholder="0" required onkeyup="updateBalance()">
                                    <small class="text-white-50" style="font-size: 0.7rem;">Enter actual amount paid today.</small>
                                    
                                    <div id="balance_box" class="balance-display">
                                        Balance Due: <span id="balance_amount" class="fw-bold">0</span> Ks
                                    </div>
                                </div>

                                <div id="schedule_preview_box" class="schedule-box">
                                    <h6 class="text-warning border-bottom border-secondary pb-2 mb-2"><i class="far fa-calendar-alt me-2"></i> Future Payment Schedule</h6>
                                    <div style="max-height: 250px; overflow-y: auto;">
                                        <table class="table table-sm schedule-table mb-0">
                                            <thead>
                                                <tr>
                                                    <th class="text-start">Due Date</th>
                                                    <th class="text-start">Description</th>
                                                    <th class="text-end">Amount</th>
                                                </tr>
                                            </thead>
                                            <tbody id="schedule_rows">
                                                </tbody>
                                        </table>
                                    </div>
                                </div>
                                <button type="submit" class="btn btn-info w-100 fw-bold py-2 shadow-sm rounded-pill mt-3">
                                    <i class="fas fa-check-circle me-2"></i> Confirm Admission
                                </button>
                            </div>
                        </div>
                    </div>
                </form>

            </div>
            <?php include 'includes/footer.php'; ?>
        </div>
    </div>

    <script src="assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
    <script>
    const sidebarCollapse = document.getElementById('sidebarCollapse');
    if(sidebarCollapse){
        sidebarCollapse.addEventListener('click', function () {
            document.getElementById('sidebar').classList.toggle('active');
        });
    }

    function readURL(input) {
        if (input.files && input.files[0]) {
            var reader = new FileReader();
            reader.onload = function(e) { document.getElementById('previewImg').src = e.target.result; }
            reader.readAsDataURL(input.files[0]);
        }
    }

    function toggleTransport() {
        var mode = document.getElementById('learningMode').value;
        var busSelect = document.getElementById('busSelect');
        if(mode === 'Online') {
            busSelect.value = ""; 
            busSelect.setAttribute('disabled', 'disabled'); 
        } else {
            busSelect.removeAttribute('disabled');
        }
    }

    // --- FEE & SCHEDULE LOGIC ---
    let feeData = [];
    let currentTotal = 0;

    $('#class_select').change(function(){
        let classId = $(this).val();
        if(classId){
            $('#fee_rows').html('<tr><td colspan="3" class="text-center text-info">Loading fees...</td></tr>');
            
            $.ajax({
                url: 'action/get_fees.php', 
                type: 'POST',
                data: {class_id: classId},
                dataType: 'json',
                success: function(response){
                    feeData = response;
                    if(feeData.length === 0){
                        $('#fee_rows').html('<tr><td colspan="3" class="text-center text-danger">No fees setup for this class.</td></tr>');
                        updateGrandTotal(0);
                    } else {
                        calculateTotal();
                    }
                },
                error: function(xhr, status, error){
                    $('#fee_rows').html('<tr><td colspan="3" class="text-center text-danger">Error fetching fees.</td></tr>');
                }
            });
        } else {
            feeData = [];
            updateGrandTotal(0);
        }
    });

    $('#payment_plan, #usd_rate, #gbp_rate').on('change keyup', function(){
        calculateTotal();
    });

    function calculateTotal() {
        let tbody = $('#fee_rows');
        tbody.empty();
        $('#schedule_preview_box').hide(); 

        if(feeData.length === 0) {
            tbody.html('<tr><td colspan="3" class="text-center text-muted py-3">Select a Class first.</td></tr>');
            updateGrandTotal(0);
            return;
        }

        let plan = $('#payment_plan').val();
        let usd = parseFloat($('#usd_rate').val()) || 1;
        let gbp = parseFloat($('#gbp_rate').val()) || 1;
        let totalPayable = 0;
        let scheduleHtml = '';

        feeData.forEach(fee => {
            let originalAmount = parseFloat(fee.total_fee) || 0;
            let currency = fee.currency;
            let feeName = fee.fee_type;
            let offset = parseInt(fee.due_offset) || 0;
            
            let amountMMK = originalAmount;
            let symbol = 'Ks';
            let currentRate = 1;

            if(currency === 'USD') { amountMMK = originalAmount * usd; symbol = '$'; currentRate = usd; }
            else if(currency === 'GBP') { amountMMK = originalAmount * gbp; symbol = '£'; currentRate = gbp; }

            let payAmount = 0;
            let note = '';
            let rowClass = '';

            // --- IMMEDIATE PAYMENT CALCULATION ---
            if (offset > 0 && plan !== 'full') {
                payAmount = 0;
                note = `<span class="text-warning">Due later (Month ${offset})</span>`;
                rowClass = 'text-white-50'; 
                
                // Add to Schedule (One-time Deferred)
                let joinDate = new Date($('#join_date').val());
                joinDate.setMonth(joinDate.getMonth() + offset);
                let dateStr = joinDate.toISOString().split('T')[0];
                let deferredMMK = originalAmount * currentRate;
                
                scheduleHtml += `<tr>
                    <td class="schedule-date">${dateStr}</td>
                    <td>${feeName}</td>
                    <td class="text-end text-white fw-bold">
                        ${symbol}${originalAmount.toLocaleString()}
                        <div class="small text-white-50" style="font-size:0.75rem;">~ ${Math.round(deferredMMK).toLocaleString()} Ks</div>
                    </td>
                </tr>`;
            } 
            else {
                if (fee.payment_plan === 'Full' || feeName.toLowerCase().includes('register') || feeName.toLowerCase().includes('uniform')) {
                    // Full Type Fee (Always pay now)
                    payAmount = amountMMK;
                    note = 'One-time Full';
                } else {
                    // Installment Type Fee
                    if (plan === 'full') {
                        let discountVal = parseFloat(fee.full_payment_discount) || 0;
                        let discountMMK = discountVal * currentRate;
                        payAmount = amountMMK - discountMMK;
                        note = 'Full (Disc: -' + Math.round(discountMMK).toLocaleString() + ')';
                    } else {
                        // Plan is Installment
                        let downPayment = parseFloat(fee.down_payment) || 0;
                        let monthlyOriginal = 0;
                        let totalMonths = parseInt(fee.installment_months) || 1;

                        if(downPayment > 0) {
                            // Pay Down Payment Now
                            payAmount = downPayment * currentRate;
                            note = 'Down Payment';
                            
                            // Calculate remaining for schedule
                            let remainingOriginal = originalAmount - downPayment;
                            if(remainingOriginal > 0 && totalMonths > 1) {
                                monthlyOriginal = remainingOriginal / (totalMonths - 1);
                            }
                        } else {
                            // Pay 1st Month Now
                            payAmount = amountMMK / totalMonths;
                            monthlyOriginal = originalAmount / totalMonths;
                            note = '1st Installment';
                        }

                        // --- GENERATE SCHEDULE FOR REMAINING MONTHS ---
                        if (monthlyOriginal > 0 && totalMonths > 1) {
                            let count = (downPayment > 0) ? (totalMonths - 1) : (totalMonths - 1);
                            let monthlyMMK = monthlyOriginal * currentRate;
                            let joinDateObj = new Date($('#join_date').val());
                            
                            for(let i = 0; i < count; i++) {
                                let nextDate = new Date(joinDateObj);
                                nextDate.setMonth(joinDateObj.getMonth() + i + 1); 
                                let dateStr = nextDate.toISOString().split('T')[0];
                                
                                scheduleHtml += `<tr>
                                    <td class="schedule-date">${dateStr}</td>
                                    <td>${feeName} (${i+2}/${totalMonths})</td>
                                    <td class="text-end text-white fw-bold">
                                        ${symbol}${Math.round(monthlyOriginal).toLocaleString()}
                                        <div class="small text-white-50" style="font-size:0.75rem;">~ ${Math.round(monthlyMMK).toLocaleString()} Ks</div>
                                    </td>
                                </tr>`;
                            }
                        }
                    }
                }
            }
            totalPayable += payAmount;

            let row = `
                <tr class="${rowClass}">
                    <td>
                        <span class="d-block text-white">${feeName}</span>
                        <small class="text-white-50" style="font-size:0.75rem;">${note}</small>
                    </td>
                    <td class="text-end text-white-50">${symbol}${originalAmount.toLocaleString()}</td>
                    <td class="text-end text-info fw-bold">${Math.round(payAmount).toLocaleString()} Ks</td>
                </tr>`;
            tbody.append(row);
        });

        if(plan === 'installment' && scheduleHtml !== '') {
            $('#schedule_rows').html(scheduleHtml);
            $('#schedule_preview_box').fadeIn();
        }

        updateGrandTotal(totalPayable);
    }

    function updateGrandTotal(amount) {
        currentTotal = Math.round(amount);
        $('#grand_total').text(currentTotal.toLocaleString());
        $('#deposit_amount').val(currentTotal);
        updateBalance();
    }

    function updateBalance() {
        let deposit = parseFloat($('#deposit_amount').val()) || 0;
        let balance = currentTotal - deposit;
        let balanceBox = $('#balance_box');

        if (balance > 0) {
            $('#balance_amount').text(balance.toLocaleString());
            balanceBox.show();
        } else {
            balanceBox.hide();
        }
    }
    </script>
</body>
</html>