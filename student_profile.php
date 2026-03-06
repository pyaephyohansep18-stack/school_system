<?php
session_start();
ini_set('display_errors', 0); 
error_reporting(E_ALL);
include 'core/db.php';

if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit(); }
if (!isset($_GET['id'])) { header("Location: students.php"); exit(); }
$std_id = intval($_GET['id']);

// --- 1. FETCH STUDENT INFO ---
$sql = "SELECT s.*, c.class_name, c.section, b.route_name 
        FROM students s 
        LEFT JOIN classes c ON s.class_id = c.id 
        LEFT JOIN school_buses b ON s.bus_id = b.id 
        WHERE s.id = $std_id";
$std_res = $conn->query($sql);
$std = $std_res->fetch_assoc();

if (!$std) { die("<h3 class='text-white text-center mt-5'>Student not found.</h3>"); }

$std_class = trim($std['class_name'] ?? '');
$std_plan  = strtolower($std['payment_plan'] ?? 'installment');

// Date Fix: Join date မရှိရင် ယနေ့ရက်စွဲကို ယူမယ် (1970 မဖြစ်အောင်)
$raw_join_date = $std['join_date'] ?? '';
$join_date = (!empty($raw_join_date) && $raw_join_date != '0000-00-00') ? $raw_join_date : date('Y-m-d');

// Currency Formatter
function formatCurrency($amount, $currency) {
    if ($currency == 'USD') return '$ ' . number_format($amount);
    if ($currency == 'GBP') return '&pound; ' . number_format($amount);
    return number_format($amount) . ' Ks';
}

// --- 2. CALCULATE SUMMARIES BY CURRENCY ---
$payables = ['MMK' => 0, 'USD' => 0, 'GBP' => 0];
$payment_schedule = [];

if (!empty($std_class)) {
    $safe_class = $conn->real_escape_string($std_class);
    $safe_plan = ($std_plan == 'full') ? 'Full' : 'Installment';

    $setup_sql = "SELECT * FROM fee_structures 
                  WHERE TRIM(class_level) = '$safe_class' 
                  AND payment_plan = '$safe_plan'";
    $setup_q = $conn->query($setup_sql);

    if($setup_q && $setup_q->num_rows > 0) {
        while($fee = $setup_q->fetch_assoc()) {
            $base_amount = (float)$fee['total_fee'];
            $curr = $fee['currency'];
            $f_type = $fee['fee_type'];

            if($std_plan == 'full') {
                $discount = (float)$fee['full_payment_discount'];
                $net = $base_amount - $discount;
                $payables[$curr] += $net;
                $payment_schedule[] = ['date' => 'Immediate', 'desc' => $f_type . " (Full Pay)", 'amount' => $net, 'curr' => $curr];
            } else {
                $payables[$curr] += $base_amount;
                if(stripos($f_type, 'Course') !== false || stripos($f_type, 'Tuition') !== false) {
                    $down = (float)$fee['down_payment'];
                    $months = (int)$fee['installment_months'];
                    $remaining = $base_amount - $down;
                    $monthly = ($months > 1) ? ($remaining / ($months - 1)) : 0;
                    
                    $payment_schedule[] = ['date' => 'Month 1', 'desc' => $f_type . " (Down Payment)", 'amount' => $down, 'curr' => $curr];
                    for($m = 1; $m < $months; $m++) {
                        $due_label = date('M Y', strtotime($join_date . " +$m months"));
                        $payment_schedule[] = ['date' => $due_label, 'desc' => $f_type . " (Installment $m)", 'amount' => $monthly, 'curr' => $curr];
                    }
                } else {
                    $payment_schedule[] = ['date' => 'Immediate', 'desc' => $f_type, 'amount' => $base_amount, 'curr' => $curr];
                }
            }
        }
    }
}

// --- 3. FETCH PAID AMOUNT FROM DB (Usually recorded in MMK) ---
$inv_sum_sql = "SELECT SUM(paid_amount) as total_paid FROM invoices WHERE student_id = $std_id";
$inv_sum_res = $conn->query($inv_sum_sql)->fetch_assoc();
$total_paid_mmk = (float)($inv_sum_res['total_paid'] ?? 0);

// Calculate Balance per Currency
$balances = $payables;
$balances['MMK'] -= $total_paid_mmk;
if($balances['MMK'] < 0) $balances['MMK'] = 0;

$has_photo = (!empty($std['photo']) && file_exists($std['photo']));
$initials = strtoupper(mb_substr($std['full_name'] ?? 'S', 0, 1));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Profile - <?php echo htmlspecialchars($std['full_name']); ?></title>
    <link href="assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/vendor/fontawesome/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <style>
        body { background-color: #0f172a; color: #fff; font-family: 'Inter', sans-serif; }
        .form-glass { background: rgba(21, 46, 53, 0.95); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 12px; padding: 20px; box-shadow: 0 4px 30px rgba(0,0,0,0.2); }
        .profile-img-box { width: 110px; height: 110px; border-radius: 50%; border: 4px solid #00d2d3; margin: 0 auto 15px; overflow: hidden; display: flex; align-items: center; justify-content: center; background: #1e293b; }
        .stats-label { font-size: 0.7rem; color: #94a3b8; text-transform: uppercase; letter-spacing: 1px; display: block; margin-bottom: 2px; }
        .info-row { display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid rgba(255,255,255,0.05); font-size: 0.9rem; }
        .currency-line { display: flex; justify-content: space-between; font-size: 0.95rem; margin-bottom: 2px; }
        .table-custom { color: #fff !important; background: transparent !important; width: 100%; }
        .table-custom thead th { background: rgba(0,0,0,0.4) !important; color: #00d2d3; border: none; font-size: 0.75rem; text-transform: uppercase; padding: 12px; }
        .table-custom td { border-bottom: 1px solid rgba(255,255,255,0.05) !important; padding: 12px; vertical-align: middle; }
        .nav-pills .nav-link { color: #adb5bd; background: rgba(255,255,255,0.05); margin-right: 10px; border: 1px solid rgba(255,255,255,0.1); }
        .nav-pills .nav-link.active { background-color: #00d2d3; color: #000; font-weight: bold; }
    </style>
</head>
<body>
    <div class="wrapper">
        <?php include 'includes/sidebar.php'; ?>
        <div id="content">
            <?php include 'includes/header.php'; ?>
            <div class="container-fluid p-4">
                
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h4 class="fw-bold mb-0 text-white">Student Profile Dashboard</h4>
                    <a href="students.php" class="btn btn-outline-light btn-sm rounded-pill px-3"><i class="fas fa-arrow-left me-1"></i> Back</a>
                </div>

                <div class="row">
                    <div class="col-lg-3 mb-4">
                        <div class="form-glass text-center h-100">
                            <div class="profile-img-box">
                                <?php if($has_photo): ?><img src="<?php echo $std['photo']; ?>" style="width:100%; height:100%; object-fit:cover;"><?php else: ?><span style="font-size:2.5rem; font-weight:bold;"><?php echo $initials; ?></span><?php endif; ?>
                            </div>
                            <h5 class="fw-bold"><?php echo htmlspecialchars($std['full_name']); ?></h5>
                            <p class="text-info small mb-3"><?php echo $std['admission_no']; ?></p>
                            <span class="badge bg-<?php echo ($std['status']=='active')?'success':'danger'; ?> mb-4 px-3 py-2"><?php echo strtoupper($std['status']); ?></span>

                            <div class="text-start mt-2">
                                <div class="info-row"><span>Class</span><span class="text-white fw-bold"><?php echo $std_class ?: 'Unassigned'; ?></span></div>
                                <div class="info-row"><span>Plan</span><span class="badge bg-<?php echo ($std_plan=='full')?'success':'info'; ?>"><?php echo ucfirst($std_plan); ?></span></div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-9">
                        <div class="row g-3 mb-4">
                            <div class="col-md-4">
                                <div class="form-glass h-100">
                                    <span class="stats-label">Total Payable</span>
                                    <div class="mt-2">
                                        <?php foreach($payables as $c => $amt): if($amt > 0): ?>
                                            <div class="currency-line">
                                                <span class="text-white-50 small"><?php echo $c; ?>:</span>
                                                <span class="fw-bold text-white"><?php echo formatCurrency($amt, $c); ?></span>
                                            </div>
                                        <?php endif; endforeach; ?>
                                        <?php if(array_sum($payables) == 0): ?><h3 class="fw-bold text-white">0 Ks</h3><?php endif; ?>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="form-glass h-100">
                                    <span class="stats-label text-success">Total Paid (MMK)</span>
                                    <h3 class="fw-bold text-success mt-2"><?php echo number_format($total_paid_mmk); ?> Ks</h3>
                                    <small class="text-white-50 small">Confirmed in MMK</small>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="form-glass h-100 border-secondary" style="background: rgba(220, 53, 69, 0.1);">
                                    <span class="stats-label text-warning">Balance Due</span>
                                    <div class="mt-2">
                                        <?php foreach($balances as $c => $amt): if($amt > 0): ?>
                                            <div class="currency-line">
                                                <span class="text-white-50 small"><?php echo $c; ?>:</span>
                                                <span class="fw-bold text-danger"><?php echo formatCurrency($amt, $c); ?></span>
                                            </div>
                                        <?php endif; endforeach; ?>
                                        <?php if(array_sum($balances) == 0): ?><span class="badge bg-success w-100 py-2">Clear</span><?php endif; ?>
                                    </div>
                                    <?php if(array_sum($balances) > 0): ?>
                                        <a href="fees.php" class="btn btn-warning btn-sm w-100 mt-2 fw-bold">Pay Now</a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <div class="form-glass p-0 overflow-hidden">
                            <ul class="nav nav-pills p-3 border-bottom border-secondary bg-dark bg-opacity-50" role="tablist">
                                <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#schedule"><i class="fas fa-calendar-alt me-2"></i> Payment Schedule</button></li>
                                <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#history"><i class="fas fa-history me-2"></i> History</button></li>
                            </ul>
                            
                            <div class="tab-content p-3">
                                <div class="tab-pane fade show active" id="schedule">
                                    <div class="table-responsive">
                                        <table class="table table-custom mb-0">
                                            <thead><tr><th>Due Period</th><th>Description</th><th class="text-end">Amount</th></tr></thead>
                                            <tbody>
                                                <?php if(!empty($payment_schedule)): foreach($payment_schedule as $item): ?>
                                                <tr>
                                                    <td class="fw-bold text-info"><?php echo $item['date']; ?></td>
                                                    <td><?php echo $item['desc']; ?></td>
                                                    <td class="text-end fw-bold text-white"><?php echo formatCurrency($item['amount'], $item['curr']); ?></td>
                                                </tr>
                                                <?php endforeach; else: ?>
                                                    <tr><td colspan="3" class="text-center py-5 text-white-50">No Fee Setup found.</td></tr>
                                                <?php endif; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>

                                <div class="tab-pane fade" id="history">
                                    <div class="table-responsive">
                                        <table class="table table-custom mb-0">
                                            <thead><tr><th>Date</th><th>Description</th><th class="text-end">Amount Paid</th></tr></thead>
                                            <tbody>
                                                <?php 
                                                $trans_sql = "SELECT p.*, i.description FROM payments p JOIN invoices i ON p.invoice_id = i.id WHERE i.student_id = $std_id ORDER BY p.transaction_date DESC";
                                                $trans_q = $conn->query($trans_sql);
                                                if($trans_q && $trans_q->num_rows > 0): while($txn = $trans_q->fetch_assoc()): ?>
                                                <tr>
                                                    <td><?php echo date('d M Y', strtotime($txn['transaction_date'])); ?></td>
                                                    <td><?php echo $txn['description']; ?></td>
                                                    <td class="text-end text-success fw-bold">+ <?php echo number_format($txn['amount_paid']); ?> Ks</td>
                                                </tr>
                                                <?php endwhile; else: ?>
                                                    <tr><td colspan="3" class="text-center py-5 text-white-50">No transactions recorded.</td></tr>
                                                <?php endif; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php include 'includes/footer.php'; ?>
        </div>
    </div>
    <script src="assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
</body>
</html>