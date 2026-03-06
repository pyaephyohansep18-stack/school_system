<?php
session_start();
include '../core/db.php';

// Login Check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../index.php"); exit();
}

$user_id = $_SESSION['user_id'];

// --- HELPER FUNCTION: SYSTEM LOG ---
// ဘယ်သူ၊ ဘာလုပ်သွားလဲဆိုတာ Database မှာ မှတ်တမ်းတင်မည့် Function
function logActivity($conn, $uid, $action, $desc) {
    $ip = $_SERVER['REMOTE_ADDR'];
    // system_logs table မရှိသေးရင် အလိုအလျောက်ကျော်သွားမည် (Error မတက်စေရန်)
    $check_table = $conn->query("SHOW TABLES LIKE 'system_logs'");
    if($check_table->num_rows > 0) {
        $stmt = $conn->prepare("INSERT INTO system_logs (user_id, action, description, ip_address) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("isss", $uid, $action, $desc, $ip);
        $stmt->execute();
    }
}

// --- 1. ADD NEW FEE TYPE ---
if (isset($_POST['add_fee_type'])) {
    $name = trim($_POST['fee_name']);
    $amount = floatval($_POST['amount']);
    
    if($amount < 0) {
        $_SESSION['error'] = "Amount cannot be negative!";
        header("Location: ../fees.php"); exit();
    }

    $stmt = $conn->prepare("INSERT INTO fee_types (fee_name, amount) VALUES (?, ?)");
    $stmt->bind_param("sd", $name, $amount);
    
    if ($stmt->execute()) {
        logActivity($conn, $user_id, "ADD_FEE_TYPE", "Added new fee '$name' with amount " . number_format($amount));
        $_SESSION['success'] = "New Fee Type added successfully!";
    } else {
        $_SESSION['error'] = "Error adding fee type.";
    }
    header("Location: ../fees.php"); exit();
}

// --- 2. BULK GENERATE INVOICES (AUTO GEN) ---
if (isset($_POST['bulk_generate'])) {
    $class_id = $_POST['class_id'];
    $fee_type_id = $_POST['fee_type_id'];
    $due_date = $_POST['due_date'];
    $billing_month = $_POST['billing_month']; // e.g., '2026-02'
    
    // Get Fee Info
    $std_fee_query = $conn->query("SELECT amount, fee_name FROM fee_types WHERE id = $fee_type_id");
    $std_fee = $std_fee_query->fetch_assoc();
    $standard_amount = $std_fee['amount'];
    $fee_name = $std_fee['fee_name'];

    // Get Class Info for Log & Redirect
    $cls_name = $conn->query("SELECT class_name FROM classes WHERE id = $class_id")->fetch_assoc()['class_name'];

    // Get Active Students
    $students = $conn->query("SELECT id, full_name, custom_tuition_fee FROM students WHERE class_id = $class_id AND status = 'active'");
    
    $count = 0;
    if ($students->num_rows > 0) {
        while ($s = $students->fetch_assoc()) {
            
            // CHECK DUPLICATE: ဒီကျောင်းသားအတွက်၊ ဒီလမှာ၊ ဒီကြေး ထုတ်ပြီးပြီလား
            $check = $conn->query("SELECT id FROM invoices WHERE student_id = '{$s['id']}' AND fee_type_id = '$fee_type_id' AND billing_month = '$billing_month'");
            
            if($check->num_rows == 0) {
                // Custom Fee Logic (Tuition/Monthly fees only)
                $final_amount = $standard_amount;
                if ((stripos($fee_name, 'Tuition') !== false || stripos($fee_name, 'Monthly') !== false) && $s['custom_tuition_fee'] > 0) {
                    $final_amount = $s['custom_tuition_fee'];
                }

                $sql = "INSERT INTO invoices (student_id, fee_type_id, billing_month, amount, paid_amount, status, due_date, created_at) 
                        VALUES ('{$s['id']}', '$fee_type_id', '$billing_month', '$final_amount', 0, 'unpaid', '$due_date', NOW())";
                if($conn->query($sql)) $count++;
            }
        }
        
        if($count > 0) {
            logActivity($conn, $user_id, "BULK_INVOICE", "Generated $count invoices for Class $cls_name ($billing_month)");
            $_SESSION['success'] = "Generated $count invoices successfully!";
        } else {
            $_SESSION['error'] = "No new invoices generated (Duplicates might exist).";
        }
    } else {
        $_SESSION['error'] = "No active students found in this class.";
    }

    // REDIRECT TO INVOICE LIST (Not Fees.php)
    // Generate လုပ်ပြီးတာနဲ့ Invoice List စာမျက်နှာကို တန်းရောက်သွားမယ်၊ Filter လည်း တန်းစစ်ပြီးသားဖြစ်မယ်။
    header("Location: ../invoice_list.php?class_id=$class_id&month=$billing_month"); 
    exit();
}

// --- 3. CREATE SINGLE INVOICE (With Custom Amount) ---
if (isset($_POST['create_invoice'])) {
    $sid = $_POST['student_id'];
    $fid = $_POST['fee_type_id'];
    $due = $_POST['due_date'];
    $b_month = isset($_POST['billing_month']) ? $_POST['billing_month'] : date('Y-m');

    // Default Amount ကို အရင်ယူမယ်
    $fee_data = $conn->query("SELECT amount, fee_name FROM fee_types WHERE id = $fid")->fetch_assoc();
    $amount = $fee_data['amount'];
    
    // LOGIC: User က Custom Amount ရိုက်ထည့်ခဲ့ရင် အဲ့ဒါကို ဦးစားပေးသုံးမယ်
    if (!empty($_POST['custom_amount']) && $_POST['custom_amount'] > 0) {
        $amount = floatval($_POST['custom_amount']);
    } 
    // မရိုက်ခဲ့ရင် ကျောင်းသားရဲ့ Discount (Custom Tuition Fee) ရှိမရှိ ဆက်စစ်မယ်
    else {
        $stu_data = $conn->query("SELECT custom_tuition_fee FROM students WHERE id = $sid")->fetch_assoc();
        if ((stripos($fee_data['fee_name'], 'Tuition') !== false || stripos($fee_data['fee_name'], 'Monthly') !== false) && $stu_data['custom_tuition_fee'] > 0) {
            $amount = $stu_data['custom_tuition_fee'];
        }
    }

    $sql = "INSERT INTO invoices (student_id, fee_type_id, billing_month, amount, paid_amount, status, due_date, created_at) 
            VALUES ('$sid', '$fid', '$b_month', '$amount', 0, 'unpaid', '$due', NOW())";
            
    if ($conn->query($sql)) {
        logActivity($conn, $user_id, "SINGLE_INVOICE", "Created invoice for Student #$sid - " . number_format($amount));
        $_SESSION['success'] = "Single Invoice created with Amount: " . number_format($amount);
    } else {
        $_SESSION['error'] = "Error creating invoice.";
    }
    
    // Redirect logic
    if(isset($_SERVER['HTTP_REFERER'])) {
        header("Location: " . $_SERVER['HTTP_REFERER']);
    } else {
        header("Location: ../invoice_list.php");
    }
    exit();
}


// --- 4. COLLECT PAYMENT (SECURE & LOGGED) ---
if (isset($_POST['collect_payment'])) {
    $inv_id = intval($_POST['invoice_id']);
    $pay_amount = floatval($_POST['pay_amount']);
    $method = $_POST['payment_method'];

    if($pay_amount <= 0) {
        $_SESSION['error'] = "Invalid payment amount.";
        header("Location: ../invoice_list.php"); exit();
    }

    $inv = $conn->query("SELECT amount, paid_amount FROM invoices WHERE id = $inv_id")->fetch_assoc();
    $total_due = floatval($inv['amount']);
    $previous_paid = floatval($inv['paid_amount']);
    $remaining = $total_due - $previous_paid;

    // Prevent Overpayment (ပိုမကောက်မိအောင် ထိန်းချုပ်ခြင်း)
    if($pay_amount > $remaining) {
        $pay_amount = $remaining; 
    }

    $new_paid_total = $previous_paid + $pay_amount;
    $status = ($new_paid_total >= $total_due) ? 'paid' : 'partial';

    // Update Invoice
    $stmt = $conn->prepare("UPDATE invoices SET paid_amount = ?, status = ? WHERE id = ?");
    $stmt->bind_param("dsi", $new_paid_total, $status, $inv_id);
    
    if ($stmt->execute()) {
        // Record Payment History
        $pay_stmt = $conn->prepare("INSERT INTO payments (invoice_id, amount_paid, payment_method, transaction_date) VALUES (?, ?, ?, NOW())");
        $pay_stmt->bind_param("ids", $inv_id, $pay_amount, $method);
        $pay_stmt->execute();

        logActivity($conn, $user_id, "PAYMENT_COLLECT", "Collected " . number_format($pay_amount) . " for Inv #$inv_id via $method");
        $_SESSION['success'] = "Payment recorded successfully!";
    } else {
        $_SESSION['error'] = "Database Error.";
    }

    // Redirect to List Page
    if(isset($_POST['redirect_to']) && $_POST['redirect_to'] == 'invoice_list') {
        header("Location: ../invoice_list.php");
    } else {
        header("Location: ../invoice_list.php"); // Default to list
    }
    exit();
}

// --- 5. DELETE INVOICE (RESTRICTED) ---
if (isset($_GET['delete_invoice'])) {
    $id = intval($_GET['delete_invoice']);
    
    // Security Check: ပိုက်ဆံသွင်းပြီးသား Invoice ကို ဖျက်ခွင့်မပြုပါ
    $check = $conn->query("SELECT paid_amount FROM invoices WHERE id = $id")->fetch_assoc();
    
    if($check['paid_amount'] > 0) {
        $_SESSION['error'] = "Access Denied! Cannot delete invoice that has payments. Please contact Administrator.";
    } else {
        $conn->query("DELETE FROM invoices WHERE id = $id");
        // Payment History ပါ ဖျက်မည် (Clean up)
        $conn->query("DELETE FROM payments WHERE invoice_id = $id");
        
        logActivity($conn, $user_id, "DELETE_INVOICE", "Deleted Invoice #$id");
        $_SESSION['success'] = "Invoice deleted.";
    }
    
    // Return to previous page
    if(isset($_SERVER['HTTP_REFERER'])) {
        header("Location: " . $_SERVER['HTTP_REFERER']);
    } else {
        header("Location: ../invoice_list.php");
    }
    exit();
}
?>