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

if (!isset($_GET['invoice_id'])) { die("Invoice ID Missing"); }
$invoice_id = intval($_GET['invoice_id']);

// 1. SCHOOL INFO
$settings = $conn->query("SELECT * FROM settings WHERE id = 1")->fetch_assoc();
$school_name = $settings['school_name'] ?? 'Y Max College';
$school_address = $settings['school_address'] ?? 'Yangon, Myanmar';
$school_phone = $settings['school_phone'] ?? '09-123456789';
$system_logo = !empty($settings['school_logo']) ? $settings['school_logo'] : 'assets/img/logo.png';
$logo = file_exists('assets/img/receipt_logo.png') ? 'assets/img/receipt_logo.png' : $system_logo;

// 2. FETCH INVOICE DATA
$sql = "SELECT i.*, s.full_name, s.admission_no, s.address, s.student_phone, f.fee_name, c.class_name, i.academic_year
        FROM invoices i 
        JOIN students s ON i.student_id = s.id 
        JOIN fee_types f ON i.fee_type_id = f.id 
        LEFT JOIN classes c ON s.class_id = c.id
        WHERE i.id = $invoice_id";
$res = $conn->query($sql);
if($res->num_rows == 0) die("Invoice Not Found");
$inv = $res->fetch_assoc();

// Base Variables
$currency = $inv['currency']; // GBP, USD, MMK
$display_original_amount = $inv['amount'];
$display_discount = 0;

// --- 3. SMART DISCOUNT LOGIC ---
$class_name_esc = $conn->real_escape_string($inv['class_name']);
$year_esc = $conn->real_escape_string($inv['academic_year']);

// SCENARIO A: "Admission Fees" Bundle
if ($inv['fee_name'] == 'Admission Fees') {
    // Find the 'Course Fee' for this class to get the discount value
    $course_fee_sql = "SELECT full_payment_discount FROM fee_structures 
                       WHERE fee_type LIKE '%Course Fee%' 
                       AND (class_level = '$class_name_esc' OR class_level = '{$inv['class_name']}')
                       AND academic_year = '$year_esc' LIMIT 1";
    $cf_res = $conn->query($course_fee_sql);
    
    if ($cf_res->num_rows > 0) {
        $cf = $cf_res->fetch_assoc();
        // If invoice description implies Full Payment (usually Admission Fees are full bundles)
        if ($cf['full_payment_discount'] > 0) {
            $display_discount = $cf['full_payment_discount'];
            $display_original_amount = $inv['amount'] + $display_discount;
        }
    }
} 
// SCENARIO B: Individual Fees (e.g., Course Fee alone)
else {
    $fee_name_esc = $conn->real_escape_string($inv['fee_name']);
    $struct_sql = "SELECT total_fee, full_payment_discount FROM fee_structures 
                   WHERE fee_type = '$fee_name_esc' 
                   AND (class_level = '$class_name_esc' OR class_level = '{$inv['class_name']}')
                   AND academic_year = '$year_esc' LIMIT 1";
    $struct_res = $conn->query($struct_sql);

    if($struct_res->num_rows > 0) {
        $struct = $struct_res->fetch_assoc();
        // If Invoice Amount < Original Total, assume discount applied
        if($inv['amount'] < $struct['total_fee']) {
            $display_original_amount = $struct['total_fee'];
            $display_discount = $struct['total_fee'] - $inv['amount'];
        }
    }
}

// 4. STATUS
$is_paid = ($inv['status'] == 'paid');
$doc_type = $is_paid ? "OFFICIAL RECEIPT" : "INVOICE";
$balance = $inv['amount'] - $inv['paid_amount'];
$print_date = date('d M Y'); 

// 5. PAYMENT HISTORY
$pay_res = $conn->query("SELECT * FROM payments WHERE invoice_id = $invoice_id ORDER BY transaction_date DESC");
$last_payment_method = "CASH";
if($pay_res->num_rows > 0) {
    $p_check = $conn->query("SELECT payment_method FROM payments WHERE invoice_id = $invoice_id ORDER BY transaction_date DESC LIMIT 1");
    $raw_method = $p_check->fetch_assoc()['payment_method'];
    // Clean method name for stamp
    $last_payment_method = strtoupper(preg_replace('/\(Rate:.*?\)/', '', $raw_method));
    $pay_res->data_seek(0); 
}

$security_hash = strtoupper(substr(md5($inv['id'] . $inv['amount'] . $school_name), 0, 16)); 
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Receipt #<?php echo str_pad($inv['id'], 5, '0', STR_PAD_LEFT); ?></title>
    <link href="assets/vendor/fontawesome/css/all.min.css" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Cinzel:wght@700&family=Inter:wght@400;500;600;700&display=swap');
        @import url('https://fonts.googleapis.com/css2?family=Courier+Prime:wght@700&display=swap');

        :root { --black: <?php echo $brand_black; ?>; --red: <?php echo $brand_red; ?>; --gold: <?php echo $brand_gold; ?>; --gray: <?php echo $brand_gray; ?>; --blue-ink: <?php echo $stamp_blue; ?>; }
        * { box-sizing: border-box; }
        body { background: #525659; font-family: 'Inter', sans-serif; padding: 30px; margin: 0; }
        .receipt-box { max-width: 850px; margin: 0 auto; background: #fff; padding: 60px; box-shadow: 0 20px 50px rgba(0,0,0,0.3); position: relative; overflow: hidden; min-height: 1050px; border-top: 8px solid var(--black); border-bottom: 8px solid var(--black); }
        
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 40px; border-bottom: 2px solid var(--gold); padding-bottom: 20px; }
        .logo-img { height: 90px; width: auto; }
        .company-info { text-align: right; }
        .co-name { font-family: 'Cinzel', serif; font-size: 1.8rem; font-weight: 700; color: var(--black); margin: 0; }
        .doc-title { text-align: center; margin-bottom: 40px; font-family: 'Cinzel', serif; font-size: 2rem; color: var(--red); text-transform: uppercase; text-decoration: underline double var(--gold); }

        .grid { display: flex; justify-content: space-between; margin-bottom: 40px; }
        .col-info h4 { font-size: 0.75rem; text-transform: uppercase; color: #888; margin: 0 0 8px 0; letter-spacing: 1px; }
        .col-info p { margin: 0; font-size: 1rem; color: var(--black); font-weight: 600; }
        .text-end { text-align: right; }

        table { width: 100%; border-collapse: collapse; margin-bottom: 30px; }
        th { background: var(--black); color: #fff; text-align: left; padding: 15px; text-transform: uppercase; font-size: 0.8rem; border-bottom: 4px solid var(--gold); }
        td { padding: 15px; border-bottom: 1px solid #eee; color: #333; font-weight: 500; }
        
        .total-area { display: flex; justify-content: flex-end; }
        .total-box { width: 400px; background: var(--gray); padding: 20px; border-radius: 4px; border-left: 5px solid var(--gold); }
        .t-row { display: flex; justify-content: space-between; margin-bottom: 8px; font-size: 0.9rem; color: #555; }
        .t-final { display: flex; justify-content: space-between; margin-top: 15px; padding-top: 15px; border-top: 2px solid #ccc; font-size: 1.2rem; font-weight: 700; color: var(--black); }

        .history-box { margin-top: 40px; border-top: 2px dashed #ccc; padding-top: 20px; background: rgba(255,255,255,0.8); }
        .footer { margin-top: 80px; display: flex; justify-content: space-between; align-items: flex-end; border-top: 1px solid #eee; padding-top: 20px; }
        
        .stamp-container { position: absolute; bottom: 60px; right: 40px; transform: rotate(-15deg); opacity: 0.85; mix-blend-mode: multiply; }
        .stamp { width: 150px; height: 150px; border: 4px solid var(--blue-ink); border-radius: 50%; color: var(--blue-ink); display: flex; justify-content: center; align-items: center; font-family: 'Courier Prime', monospace; text-transform: uppercase; text-align: center; background: rgba(255, 255, 255, 0.2); }
        .stamp-inner { border: 2px dashed var(--blue-ink); width: 130px; height: 130px; border-radius: 50%; display: flex; flex-direction: column; justify-content: center; padding: 5px; }
        .stamp-status { font-size: 1.6rem; font-weight: 900; border-top: 2px solid var(--blue-ink); border-bottom: 2px solid var(--blue-ink); margin: 5px 0; }

        .no-print { position: fixed; bottom: 30px; right: 30px; z-index: 999; }
        .btn-print { background: var(--black); color: var(--gold); border: 2px solid var(--gold); padding: 12px 25px; border-radius: 50px; cursor: pointer; font-weight: 700; }
        @media print { body { background: #fff; padding: 0; } .receipt-box { box-shadow: none; border: none; width: 100%; padding: 40px; } .no-print { display: none; } }
    </style>
</head>
<body>

    <div class="receipt-box">
        <div class="content-layer">
            <div class="header">
                <img src="<?php echo $logo; ?>" class="logo-img" onerror="this.src='assets/img/logo.png'">
                <div class="company-info">
                    <h1 class="co-name"><?php echo htmlspecialchars($school_name); ?></h1>
                    <div class="co-sub"><?php echo htmlspecialchars($school_address); ?><br><?php echo htmlspecialchars($school_phone); ?></div>
                </div>
            </div>

            <div class="doc-title"><?php echo $doc_type; ?></div>

            <div class="grid">
                <div class="col-info">
                    <h4>Bill To Student</h4>
                    <p style="font-size: 1.2rem;"><?php echo $inv['full_name']; ?></p>
                    <p>ID: <?php echo $inv['admission_no']; ?></p>
                    <p>Class: <?php echo $inv['class_name']; ?> (<?php echo $inv['academic_year']; ?>)</p>
                    <p>Phone: <?php echo $inv['student_phone']; ?></p>
                    <p style="font-size: 0.85rem; color:#666; max-width: 300px;"><?php echo $inv['address'] ? $inv['address'] : '-'; ?></p>
                </div>
                <div class="col-info text-end">
                    <h4>Invoice Details</h4>
                    <p>No: #<?php echo str_pad($inv['id'], 6, '0', STR_PAD_LEFT); ?></p>
                    <p>Date: <?php echo date('d M Y', strtotime($inv['created_at'])); ?></p>
                    <p>Due Date: <?php echo date('d M Y', strtotime($inv['due_date'])); ?></p>
                    <p>Status: <span style="color: <?php echo $is_paid ? '#059669':'#d32f2f'; ?>; text-transform: uppercase;"><?php echo $inv['status']; ?></span></p>
                </div>
            </div>

            <table>
                <thead>
                    <tr>
                        <th style="width: 40%">Description</th>
                        <th class="text-end">Original</th>
                        <th class="text-end">Discount</th>
                        <th class="text-end">Net Total</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>
                            <?php echo $inv['fee_name']; ?><br>
                            <span style="font-size: 0.8rem; color: #777; font-weight: normal;"><?php echo $inv['description']; ?></span>
                        </td>
                        <td class="text-end"><?php echo number_format($display_original_amount); ?> <?php echo $currency; ?></td>
                        <td class="text-end" style="color: var(--red);">
                            <?php echo ($display_discount > 0) ? '- '.number_format($display_discount) . ' ' . $currency : '-'; ?>
                        </td>
                        <td class="text-end" style="font-weight: 700;"><?php echo number_format($inv['amount']); ?> <?php echo $currency; ?></td>
                    </tr>
                </tbody>
            </table>

            <div class="total-area">
                <div class="total-box">
                    <div class="t-row">
                        <span>Sub Total</span>
                        <span><?php echo number_format($display_original_amount); ?> <?php echo $currency; ?></span>
                    </div>
                    <?php if($display_discount > 0): ?>
                    <div class="t-row" style="color: var(--red);">
                        <span>Total Discount</span>
                        <span>- <?php echo number_format($display_discount); ?> <?php echo $currency; ?></span>
                    </div>
                    <?php endif; ?>
                    
                    <div class="t-row" style="border-top: 1px solid #ddd; padding-top: 5px; margin-top: 5px;">
                        <span style="font-weight: 600;">Net Payable</span>
                        <span style="font-weight: 600;"><?php echo number_format($inv['amount']); ?> <?php echo $currency; ?></span>
                    </div>

                    <?php if($inv['paid_amount'] > 0): ?>
                    <div class="t-row" style="color: #059669;">
                        <span>Total Paid</span>
                        <span><?php echo number_format($inv['paid_amount']); ?> <?php echo $currency; ?></span>
                    </div>
                    <?php endif; ?>
                    
                    <div class="t-final">
                        <span>Balance Due</span>
                        <?php if($balance <= 0): ?>
                            <span style="color: #059669;">0 <?php echo $currency; ?></span>
                        <?php else: ?>
                            <span style="color: var(--red);"><?php echo number_format($balance); ?> <?php echo $currency; ?></span>
                        <?php endif; ?>
                    </div>
                    <?php if($balance <= 0): ?>
                        <div style="text-align: right; color: #059669; font-size: 0.7rem; font-weight: bold; margin-top: 5px;">(PAID IN FULL)</div>
                    <?php endif; ?>
                </div>
            </div>

            <?php if($pay_res->num_rows > 0): ?>
            <div class="history-box">
                <h4 style="font-size: 0.8rem; text-transform: uppercase; color: #888; margin-bottom: 10px;">Payment Transaction History</h4>
                <table style="margin-bottom: 0;">
                    <tr style="background: #f0f0f0;">
                        <td style="padding: 8px; font-size: 0.8rem; color:#666;">DATE</td>
                        <td style="padding: 8px; font-size: 0.8rem; color:#666;">METHOD</td>
                        <td style="padding: 8px; font-size: 0.8rem; color:#666;">TRANSACTION ID</td>
                        <td class="text-end" style="padding: 8px; font-size: 0.8rem; color:#666;">AMOUNT (<?php echo $currency; ?>)</td>
                        <td class="text-end" style="padding: 8px; font-size: 0.8rem; color:#666;">MMK EQUIVALENT</td>
                    </tr>
                    <?php 
                    $pay_res->data_seek(0);
                    while($p = $pay_res->fetch_assoc()): 
                        // EXTRACT RATE from string like "Cash (Rate: 4500)"
                        $rate_used = 1;
                        $method_display = $p['payment_method'];
                        if (preg_match('/Rate:\s*([\d\.]+)/', $p['payment_method'], $matches)) {
                            $rate_used = floatval($matches[1]);
                            $method_display = trim(preg_replace('/\(Rate:.*?\)/', '', $p['payment_method']));
                        }
                        
                        $mmk_val = $p['amount_paid'] * $rate_used;
                        $mmk_display = ($currency == 'MMK') ? '-' : number_format($mmk_val) . ' MMK';
                    ?>
                    <tr>
                        <td style="padding: 8px; font-size: 0.9rem;"><?php echo date('d/m/Y', strtotime($p['transaction_date'])); ?></td>
                        <td style="padding: 8px; font-size: 0.9rem;">
                            <?php echo $method_display; ?>
                            <?php if($rate_used > 1): ?>
                                <br><small style="color: #0d47a1;">(Rate: <?php echo $rate_used; ?>)</small>
                            <?php endif; ?>
                        </td>
                        <td style="padding: 8px; font-size: 0.9rem; font-family: monospace;">
                            <?php echo !empty($p['transaction_id']) ? $p['transaction_id'] : '-'; ?>
                        </td>
                        <td class="text-end" style="padding: 8px; font-size: 0.9rem; font-weight: 600;">
                            <?php echo number_format($p['amount_paid']); ?>
                        </td>
                        <td class="text-end" style="padding: 8px; font-size: 0.9rem; font-weight: 600; color: #059669;">
                            <?php echo $mmk_display; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </table>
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
        <button onclick="window.print()" class="btn-print"><i class="fas fa-print"></i> PRINT</button>
    </div>

</body>
</html>