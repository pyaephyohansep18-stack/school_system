<?php
session_start();
include '../core/db.php';

if (!isset($_SESSION['user_id'])) { header("Location: ../index.php"); exit(); }

if (isset($_POST['pay_generate'])) {
    $student_id = intval($_POST['student_id']);
    $month = $_POST['billing_month']; // e.g. 2026-03
    $selected_fees = isset($_POST['fees']) ? $_POST['fees'] : [];
    
    // Inputs
    $discount_input = floatval($_POST['discount_amount']);
    $paid_input = floatval($_POST['paid_amount']);
    $usd_rate = floatval($_POST['usd_rate']) ?: 1;
    $gbp_rate = floatval($_POST['gbp_rate']) ?: 1;

    if (empty($selected_fees)) {
        $_SESSION['error'] = "No fees selected!";
        header("Location: ../fees.php"); exit();
    }

    // 1. Get Join Date for Offset Calculation
    $std_q = $conn->query("SELECT join_date FROM students WHERE id = $student_id");
    $std = $std_q->fetch_assoc();
    $join_date = $std['join_date'];

    // Calculate Months Passed
    $d1 = new DateTime($join_date);
    $d2 = new DateTime($month . '-01');
    $months_passed = (($d2->format('Y') - $d1->format('Y')) * 12) + ($d2->format('m') - $d1->format('m'));

    // 2. Prepare Data
    $fee_data_list = [];
    $total_converted_mmk = 0;

    foreach ($selected_fees as $fee_id) {
        $f_res = $conn->query("SELECT * FROM fee_structures WHERE id = $fee_id");
        if ($f = $f_res->fetch_assoc()) {
            
            // Identify Installment Number
            $offset = (int)$f['due_offset'];
            $inst_suffix = "";
            $amount = 0;

            if ($f['payment_plan'] == 'Installment') {
                $total_months = ($f['installment_months'] > 0) ? $f['installment_months'] : 1;
                $current_inst = ($months_passed - $offset) + 1;
                
                // Safety: Limit installment number label
                if($current_inst < 1) $current_inst = 1;
                if($current_inst > $total_months) $current_inst = $total_months;

                $inst_suffix = " ($current_inst/$total_months)";
                $amount = ($f['total_fee'] - $f['down_payment']) / $total_months;
            } else {
                $amount = $f['total_fee'] - $f['full_payment_discount'];
            }

            // Convert to MMK
            $currency = trim(strtoupper($f['currency']));
            $rate_used = 1;
            if ($currency == 'USD') $rate_used = $usd_rate;
            if ($currency == 'GBP') $rate_used = $gbp_rate;

            $amount_mmk = $amount * $rate_used;
            $total_converted_mmk += $amount_mmk;
            
            $fee_data_list[] = [
                'structure_id' => $f['id'],
                'fee_type' => $f['fee_type'],
                'description' => $f['fee_type'] . $inst_suffix . " (" . number_format($amount) . " $currency @ $rate_used)",
                'currency' => 'MMK', 
                'amount_mmk' => $amount_mmk
            ];
        }
    }

    // 3. Process Generation
    $remaining_payment = $paid_input;
    $success_count = 0;

    foreach ($fee_data_list as $fee) {
        // Pro-rate Discount
        $ratio = ($total_converted_mmk > 0) ? ($fee['amount_mmk'] / $total_converted_mmk) : 0;
        $item_discount = $discount_input * $ratio;
        
        $final_amount = round($fee['amount_mmk'] - $item_discount); 
        if($final_amount < 0) $final_amount = 0;

        // Payment Distribution
        $this_payment = 0;
        $status = 'unpaid';

        if ($remaining_payment > 0) {
            if ($remaining_payment >= $final_amount) {
                $this_payment = $final_amount;
                $remaining_payment -= $final_amount;
                $status = 'paid';
            } else {
                $this_payment = $remaining_payment;
                $remaining_payment = 0;
                $status = ($this_payment > 0) ? 'partial' : 'unpaid';
            }
        }

        // Insert Invoice
        $due_date = date('Y-m-25', strtotime($month . '-01'));
        
        $ins_sql = "INSERT INTO invoices (student_id, fee_type_id, description, amount, paid_amount, status, billing_month, currency, due_date, created_at) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, 'MMK', ?, NOW())";
        $ins_stmt = $conn->prepare($ins_sql);
        
        $ins_stmt->bind_param("iisdssss", 
            $student_id, 
            $fee['structure_id'], 
            $fee['description'], 
            $final_amount, 
            $this_payment, 
            $status, 
            $month, 
            $due_date
        );

        if ($ins_stmt->execute()) {
            $new_invoice_id = $ins_stmt->insert_id;
            $success_count++;

            // Payment Record
            if ($this_payment > 0) {
                $pay_stmt = $conn->prepare("INSERT INTO payments (invoice_id, amount_paid, payment_method, transaction_date) VALUES (?, ?, 'Cash', NOW())");
                $pay_stmt->bind_param("id", $new_invoice_id, $this_payment);
                $pay_stmt->execute();
            }
        }
    }

    if ($success_count > 0) {
        $_SESSION['success'] = "Generated $success_count Invoices (Converted to MMK)!";
        header("Location: ../invoice_list.php");
    } else {
        $_SESSION['error'] = "Failed to generate invoices.";
        header("Location: ../fees.php");
    }
    exit();
}
?>