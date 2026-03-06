<?php
session_start();
include 'core/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') { header("Location: index.php"); exit(); }
if (!isset($_GET['invoice_id'])) { die("<h3 class='text-center text-white mt-5'>Invoice ID Missing</h3>"); }

$inv_id = intval($_GET['invoice_id']);

// 1. Fetch Info
$sql = "SELECT i.*, s.full_name, s.admission_no, f.fee_name, s.id as student_id 
        FROM invoices i 
        JOIN students s ON i.student_id = s.id 
        JOIN fee_types f ON i.fee_type_id = f.id 
        WHERE i.id = $inv_id";
$res = $conn->query($sql);
if($res->num_rows == 0) { die("Invoice Not Found"); }
$inv = $res->fetch_assoc();

$balance = $inv['amount'] - $inv['paid_amount'];
$currency = $inv['currency']; 
$student_id = $inv['student_id'];

// --- 2. HANDLE PAYMENT ---
if (isset($_POST['confirm_payment'])) {
    $pay_amount = floatval($_POST['pay_amount']); 
    $method = $_POST['payment_method'];
    
    // *** NEW: Rate Capture ***
    $rate = isset($_POST['exchange_rate']) ? floatval($_POST['exchange_rate']) : 1;
    
    // Save Rate in Payment Method String if Foreign Currency
    // Example: "Cash (Rate: 4500)"
    if ($currency != 'MMK' && $rate > 1) {
        $method .= " (Rate: " . $rate . ")";
    }

    if ($pay_amount > $balance + 0.1) { // 0.1 tolerance
        $error = "Payment amount exceeds balance!";
    } elseif ($pay_amount <= 0) {
        $error = "Invalid amount!";
    } else {
        // Insert with updated Method string
        $stmt = $conn->prepare("INSERT INTO payments (invoice_id, amount_paid, payment_method, transaction_date) VALUES (?, ?, ?, NOW())");
        $stmt->bind_param("ids", $inv_id, $pay_amount, $method);
        
        if ($stmt->execute()) {
            $new_paid = $inv['paid_amount'] + $pay_amount;
            $new_status = ($new_paid >= ($inv['amount'] - 0.1)) ? 'paid' : 'partial';
            
            $upd = $conn->prepare("UPDATE invoices SET paid_amount = ?, status = ? WHERE id = ?");
            $upd->bind_param("dsi", $new_paid, $new_status, $inv_id);
            $upd->execute();

            $_SESSION['success'] = "Payment collected successfully!";
            header("Location: student_profile.php?id=$student_id"); 
            exit();
        } else {
            $error = "Database Error: " . $stmt->error;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Collect Payment</title>
    <link href="assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/vendor/fontawesome/css/all.min.css" rel="stylesheet">
    <style>
        :root { --primary: #00d2d3; --dark-bg: #0f172a; --glass: rgba(30, 41, 59, 0.95); }
        body { background-color: var(--dark-bg); color: #fff; font-family: 'Inter', sans-serif; min-height: 100vh; display: flex; align-items: center; justify-content: center; }
        .collect-card { background: var(--glass); backdrop-filter: blur(15px); border: 1px solid rgba(255,255,255,0.1); border-radius: 20px; padding: 40px; width: 100%; max-width: 500px; box-shadow: 0 10px 40px rgba(0,0,0,0.5); }
        .form-control, .form-select { background: rgba(0,0,0,0.3); border: 1px solid rgba(255,255,255,0.2); color: #fff; border-radius: 10px; padding: 12px; }
        .form-control:focus { background: rgba(0,0,0,0.5); color: #fff; border-color: var(--primary); box-shadow: none; }
        .amount-display { background: rgba(0, 210, 211, 0.1); border: 1px dashed var(--primary); padding: 15px; border-radius: 12px; text-align: center; margin-bottom: 20px; }
        .total-mmk-box { background: #198754; color: #fff; padding: 15px; border-radius: 12px; text-align: center; margin-top: 20px; display: none; border: 1px solid #20c997; }
    </style>
</head>
<body>

<div class="collect-card">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="fw-bold mb-0"><i class="fas fa-cash-register text-warning me-2"></i> Collect Payment</h4>
        <a href="student_profile.php?id=<?php echo $student_id; ?>" class="btn btn-sm btn-outline-light rounded-pill"><i class="fas fa-times"></i></a>
    </div>

    <div class="mb-4 text-center">
        <h5 class="fw-bold"><?php echo htmlspecialchars($inv['full_name']); ?></h5>
        <span class="badge bg-secondary mb-2"><?php echo $inv['admission_no']; ?></span>
        <p class="text-info mb-0"><?php echo $inv['fee_name']; ?></p>
        <small class="text-white-50">Due: <?php echo date('d M, Y', strtotime($inv['due_date'])); ?></small>
    </div>

    <div class="amount-display">
        <small class="text-white-50 text-uppercase">Remaining Balance</small>
        <h2 class="fw-bold mb-0 text-white"><?php echo number_format($balance); ?> <span class="fs-6"><?php echo $currency; ?></span></h2>
    </div>

    <?php if(isset($error)): ?><div class="alert alert-danger py-2"><?php echo $error; ?></div><?php endif; ?>

    <form method="POST">
        <div class="mb-3">
            <label class="text-white-50 small mb-1">Payment Amount (<?php echo $currency; ?>)</label>
            <input type="number" step="0.01" name="pay_amount" id="payAmount" class="form-control fw-bold text-warning" value="<?php echo $balance; ?>" max="<?php echo $balance; ?>" required onkeyup="calculateTotal()">
        </div>

        <?php if($currency != 'MMK'): ?>
        <div class="mb-3">
            <label class="text-white-50 small mb-1">Exchange Rate (1 <?php echo $currency; ?> = ? MMK)</label>
            <input type="number" step="1" name="exchange_rate" id="exchangeRate" class="form-control" placeholder="Enter Rate (e.g. 4500)" required onkeyup="calculateTotal()">
        </div>
        <div class="total-mmk-box" id="mmkBox">
            <small class="d-block text-white-50">Total Collection (MMK)</small>
            <h3 class="fw-bold mb-0" id="mmkTotal">0 Ks</h3>
        </div>
        <?php endif; ?>

        <div class="mb-4 mt-3">
            <label class="text-white-50 small mb-1">Payment Method</label>
            <select name="payment_method" class="form-select">
                <option value="Cash">Cash</option><option value="KBZPay">KBZPay</option><option value="WavePay">WavePay</option><option value="Bank Transfer">Bank Transfer</option>
            </select>
        </div>

        <button type="submit" name="confirm_payment" class="btn btn-primary w-100 py-3 fw-bold rounded-pill"><i class="fas fa-check-circle me-2"></i> Confirm Payment</button>
    </form>
</div>

<script>
    function calculateTotal() {
        const currency = "<?php echo $currency; ?>";
        if (currency === "MMK") return;
        const amount = parseFloat(document.getElementById('payAmount').value) || 0;
        const rate = parseFloat(document.getElementById('exchangeRate').value) || 0;
        const mmkBox = document.getElementById('mmkBox');
        if (amount > 0 && rate > 0) {
            const total = Math.round(amount * rate);
            document.getElementById('mmkTotal').innerText = total.toLocaleString('en-US') + " Ks";
            mmkBox.style.display = "block";
        } else {
            mmkBox.style.display = "none";
        }
    }
</script>
</body>
</html>