<?php
session_start();
include 'core/db.php';
date_default_timezone_set('Asia/Yangon');

// --- THEME COLORS ---
$brand_black = '#1a1a1a';
$brand_red   = '#d32f2f';
$brand_gold  = '#d4af37';
$brand_gray  = '#f8f9fa';
$stamp_blue  = '#0d47a1'; 

// Check ID from URL (Accepts both 'id' and 'invoice_id')
if (isset($_GET['id'])) {
    $invoice_id = intval($_GET['id']);
} elseif (isset($_GET['invoice_id'])) {
    $invoice_id = intval($_GET['invoice_id']);
} else {
    die("Invoice ID Missing");
}

// 1. School Info
$settings = $conn->query("SELECT * FROM settings WHERE id = 1")->fetch_assoc();
$school_name = $settings['school_name'] ?? 'Y Max College';
$school_address = $settings['school_address'] ?? 'Yangon, Myanmar';
$school_phone = $settings['school_phone'] ?? '09-123456789';

$custom_logo_path = 'assets/img/receipt_logo.png';
$system_logo = !empty($settings['school_logo']) ? $settings['school_logo'] : 'assets/img/logo.png';
$logo = file_exists($custom_logo_path) ? $custom_logo_path : $system_logo;

// 2. Invoice Data
$sql = "SELECT i.*, s.full_name, s.admission_no, f.fee_name, c.class_name 
        FROM invoices i 
        JOIN students s ON i.student_id = s.id 
        JOIN fee_types f ON i.fee_type_id = f.id 
        LEFT JOIN classes c ON s.class_id = c.id
        WHERE i.id = $invoice_id";
$res = $conn->query($sql);

if($res->num_rows == 0) {
    echo "<h3 style='text-align:center; margin-top:50px; color:red;'>Invoice Not Found!</h3>";
    echo "<div style='text-align:center;'><a href='students.php'>Back to Students</a></div>";
    exit();
}

$inv = $res->fetch_assoc();

// 3. Status & Logic
$is_paid = ($inv['status'] == 'paid');
$balance = $inv['amount'] - $inv['paid_amount'];
$doc_type = $is_paid ? "OFFICIAL RECEIPT" : "INVOICE";

// 4. Payment History
$pay_res = $conn->query("SELECT * FROM payments WHERE invoice_id = $invoice_id ORDER BY transaction_date DESC");
$last_payment_method = "CASH"; 
if($pay_res->num_rows > 0) {
    $pay_row = $pay_res->fetch_assoc();
    $last_payment_method = strtoupper($pay_row['payment_method']); 
    $pay_res->data_seek(0); 
}

// Security Hash
$security_string = $inv['id'] . $inv['amount'] . $inv['created_at'] . $school_name;
$security_hash = strtoupper(substr(md5($security_string), 0, 16)); 
$print_date = date('d M Y');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo $doc_type; ?> #<?php echo str_pad($inv['id'], 5, '0', STR_PAD_LEFT); ?></title>
    <link href="assets/vendor/fontawesome/css/all.min.css" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Cinzel:wght@700&family=Inter:wght@400;500;600;700&display=swap');
        @import url('https://fonts.googleapis.com/css2?family=Courier+Prime:wght@700&display=swap');

        :root {
            --black: <?php echo $brand_black; ?>;
            --red: <?php echo $brand_red; ?>;
            --gold: <?php echo $brand_gold; ?>;
            --gray: <?php echo $brand_gray; ?>;
            --blue-ink: <?php echo $stamp_blue; ?>;
        }

        * { box-sizing: border-box; }
        body { background: #525659; font-family: 'Inter', sans-serif; padding: 30px; margin: 0; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        
        .receipt-box {
            max-width: 850px; margin: 0 auto; background: #fff; padding: 60px;
            box-shadow: 0 20px 50px rgba(0,0,0,0.3); position: relative;
            overflow: hidden; min-height: 1050px; 
            border-top: 8px solid var(--black);
            border-bottom: 8px solid var(--black);
        }

        /* --- SECURITY PATTERN --- */
        .security-bg {
            position: absolute; top: 0; left: 0; width: 100%; height: 100%;
            background-image: radial-gradient(#ccc 1px, transparent 1px), radial-gradient(#ccc 1px, transparent 1px);
            background-size: 20px 20px;
            background-position: 0 0, 10px 10px;
            opacity: 0.2; z-index: 0; pointer-events: none;
        }
        
        /* Secondary Watermark Text */
        .watermark-text {
            position: absolute; top: 45%; left: 50%;
            transform: translate(-50%, -50%) rotate(-30deg);
            z-index: 0; pointer-events: none; text-align: center;
            opacity: 0.05; user-select: none;
            font-family: 'Cinzel', serif; font-size: 5rem; color: var(--black); 
            text-transform: uppercase; border: 5px solid var(--black); padding: 20px;
        }

        /* --- STAMP --- */
        .stamp-container {
            position: absolute; 
            bottom: 60px;
            right: 40px; 
            z-index: 10;
            transform: rotate(-15deg);
            opacity: 0.85;
            pointer-events: none;
            mix-blend-mode: multiply;
        }
        .stamp {
            width: 150px; height: 150px;
            border: 4px solid var(--blue-ink);
            border-radius: 50%;
            color: var(--blue-ink);
            display: flex; justify-content: center; align-items: center;
            font-family: 'Courier Prime', monospace;
            text-transform: uppercase;
            text-align: center;
            background: rgba(255, 255, 255, 0.2); 
        }
        .stamp-inner {
            border: 2px dashed var(--blue-ink);
            width: 130px; height: 130px;
            border-radius: 50%;
            display: flex; flex-direction: column; justify-content: center;
            padding: 5px;
        }
        .stamp-status { font-size: 1.6rem; font-weight: 900; border-top: 2px solid var(--blue-ink); border-bottom: 2px solid var(--blue-ink); margin: 5px 0; }

        /* --- CONTENT --- */
        .content-layer { position: relative; z-index: 5; }

        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 40px; border-bottom: 2px solid var(--gold); padding-bottom: 20px; }
        .logo-img { height: 90px; width: auto; }
        .company-info { text-align: right; }
        .co-name { font-family: 'Cinzel', serif; font-size: 1.8rem; font-weight: 700; color: var(--black); margin: 0; }
        .doc-title { text-align: center; margin-bottom: 40px; font-family: 'Cinzel', serif; font-size: 2rem; color: var(--red); text-transform: uppercase; text-decoration: underline double var(--gold); }

        .grid { display: flex; justify-content: space-between; margin-bottom: 40px; }
        .col-info h4 { font-size: 0.75rem; text-transform: uppercase; color: #888; margin: 0 0 8px 0; }
        .col-info p { margin: 0; font-size: 1rem; color: var(--black); font-weight: 600; }

        /* TABLE */
        table { width: 100%; border-collapse: collapse; margin-bottom: 30px; }
        th { background: var(--black); color: #fff; text-align: left; padding: 15px; text-transform: uppercase; font-size: 0.8rem; border-bottom: 4px solid var(--gold); }
        td { padding: 15px; border-bottom: 1px solid #eee; color: #333; font-weight: 500; }
        .text-end { text-align: right; }

        /* TOTALS */
        .total-area { display: flex; justify-content: flex-end; }
        .total-box { width: 350px; background: var(--gray); padding: 20px; border-radius: 4px; border-left: 5px solid var(--gold); }
        .t-row { display: flex; justify-content: space-between; margin-bottom: 8px; font-size: 0.9rem; color: #555; }
        .t-final { display: flex; justify-content: space-between; margin-top: 15px; padding-top: 15px; border-top: 2px solid #ccc; font-size: 1.2rem; font-weight: 700; color: var(--black); }

        /* PAYMENT HISTORY */
        .history-box { margin-top: 40px; border-top: 2px dashed #ccc; padding-top: 20px; position: relative; z-index: 20; background: rgba(255,255,255,0.8); }

        .footer { margin-top: 80px; display: flex; justify-content: space-between; align-items: flex-end; border-top: 1px solid #eee; padding-top: 20px; }
        .hash { font-family: monospace; font-size: 0.7rem; color: #aaa; }
        .sign-line { width: 200px; border-bottom: 1px solid #000; margin-bottom: 5px; }

        .no-print { position: fixed; bottom: 30px; right: 30px; z-index: 999; display: flex; gap: 10px; }
        .btn-print { background: var(--black); color: var(--gold); border: 2px solid var(--gold); padding: 12px 25px; border-radius: 50px; cursor: pointer; font-weight: 700; text-decoration: none; display: flex; align-items: center; transition: 0.3s; }
        .btn-print:hover { background: var(--gold); color: var(--black); }
        .btn-back { background: #fff; color: var(--black); border: 2px solid var(--black); padding: 12px 25px; border-radius: 50px; cursor: pointer; font-weight: 700; text-decoration: none; display: flex; align-items: center; transition: 0.3s; }
        .btn-back:hover { background: #f0f0f0; }

        @media print {
            body { background: #fff; padding: 0; }
            .receipt-box { box-shadow: none; border: none; width: 100%; max-width: 100%; padding: 40px; }
            .no-print { display: none; }
        }
    </style>
</head>
<body>

    <div class="receipt-box">
        <div class="security-bg"></div>
        <div class="watermark-text"><?php echo htmlspecialchars($school_name); ?></div>

        <div class="content-layer">
            <div class="header">
                <img src="<?php echo $logo; ?>" class="logo-img" onerror="this.src='assets/img/logo.png'">
                <div class="company-info">
                    <h1 class="co-name"><?php echo htmlspecialchars($school_name); ?></h1>
                    <div class="co-sub">
                        <?php echo htmlspecialchars($school_address); ?><br>
                        <?php echo htmlspecialchars($school_phone); ?>
                    </div>
                </div>
            </div>

            <div class="doc-title"><?php echo $doc_type; ?></div>

            <div class="grid">
                <div class="col-info">
                    <h4>Bill To</h4>
                    <p><?php echo $inv['full_name']; ?></p>
                    <p>ID: <?php echo $inv['admission_no']; ?></p>
                    <p>Class: <?php echo $inv['class_name']; ?></p>
                </div>
                <div class="col-info text-end">
                    <h4>Details</h4>
                    <p>No: #<?php echo str_pad($inv['id'], 6, '0', STR_PAD_LEFT); ?></p>
                    <p>Date: <?php echo date('d M Y', strtotime($inv['created_at'])); ?></p>
                    <p>Due: <?php echo date('d M Y', strtotime($inv['due_date'])); ?></p>
                </div>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>Description</th>
                        <th class="text-end">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><?php echo $inv['fee_name']; ?></td>
                        <td class="text-end"><?php echo number_format($inv['amount']); ?> MMK</td>
                    </tr>
                </tbody>
            </table>

            <div class="total-area">
                <div class="total-box">
                    <div class="t-row">
                        <span>Sub Total</span>
                        <span><?php echo number_format($inv['amount']); ?> MMK</span>
                    </div>
                    <?php if($inv['paid_amount'] > 0): ?>
                    <div class="t-row" style="color: #059669;">
                        <span>Total Paid</span>
                        <span><?php echo number_format($inv['paid_amount']); ?> MMK</span>
                    </div>
                    <?php endif; ?>
                    
                    <div class="t-final">
                        <span>Balance Due</span>
                        <?php if($balance <= 0): ?>
                            <span style="color: #059669;">0 MMK</span>
                        <?php else: ?>
                            <span style="color: <?php echo $brand_red; ?>;"><?php echo number_format($balance); ?> MMK</span>
                        <?php endif; ?>
                    </div>
                    <?php if($balance <= 0): ?>
                        <div style="text-align: right; color: #059669; font-size: 0.7rem; font-weight: bold; margin-top: 5px;">(PAID IN FULL)</div>
                    <?php endif; ?>
                </div>
            </div>

            <?php if($pay_res->num_rows > 0): ?>
            <div class="history-box">
                <h4 style="font-size: 0.8rem; text-transform: uppercase; color: #888; margin-bottom: 10px;">Transaction History</h4>
                <?php while($p = $pay_res->fetch_assoc()): ?>
                    <div style="display: flex; justify-content: space-between; font-size: 0.9rem; color: #555; margin-bottom: 5px;">
                        <span><?php echo date('d/m/Y', strtotime($p['transaction_date'])); ?> &bull; <?php echo $p['payment_method']; ?></span>
                        <span style="font-weight: 600;">+ <?php echo number_format($p['amount_paid']); ?> MMK</span>
                    </div>
                <?php endwhile; ?>
            </div>
            <?php endif; ?>

            <div class="footer">
                <div class="hash">SECURE HASH: <?php echo $security_hash; ?></div>
                <div style="text-align: center;">
                    <div class="sign-line"></div>
                    <div style="font-size: 0.7rem; font-weight: 700;">AUTHORIZED SIGNATURE</div>
                </div>
            </div>

            <?php if($is_paid): ?>
            <div class="stamp-container">
                <div class="stamp">
                    <div class="stamp-inner">
                        <div style="font-size: 0.7rem; font-weight: 700;">OFFICIAL</div>
                        <div class="stamp-status">PAID</div>
                        <div style="font-size: 0.65rem; font-weight: 600;">
                            <?php echo $print_date; ?><br>
                            <?php echo $last_payment_method; ?>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

        </div>
    </div>

    <div class="no-print">
        <a href="students.php" class="btn-back"><i class="fas fa-arrow-left" style="margin-right:8px;"></i> Back</a>
        <button onclick="window.print()" class="btn-print"><i class="fas fa-print" style="margin-right:8px;"></i> PRINT</button>
    </div>

</body>
</html>