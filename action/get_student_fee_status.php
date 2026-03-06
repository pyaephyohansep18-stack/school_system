<?php
include '../core/db.php';

// Error Reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (isset($_POST['student_id']) && isset($_POST['month'])) {
    $student_id = intval($_POST['student_id']);
    $month_str = $_POST['month']; 
    
    // 1. Get Student Info
    $std_q = $conn->query("SELECT s.id, s.join_date, c.class_name 
                           FROM students s 
                           LEFT JOIN classes c ON s.class_id = c.id 
                           WHERE s.id = $student_id");
    
    if($std_q->num_rows == 0){ echo '<div class="alert alert-danger text-white">Student not found.</div>'; exit(); }
    
    $std = $std_q->fetch_assoc();
    
    // *** DATE FIX: Handle 0000-00-00 or NULL ***
    $raw_date = $std['join_date'];
    if (empty($raw_date) || $raw_date == '0000-00-00' || $raw_date == '1970-01-01') {
        $join_date = date('Y-m-d'); 
    } else {
        $join_date = $raw_date;
    }

    $student_class_full = trim($std['class_name']);
    // Remove (Batch X) for matching
    $clean_class_name = trim(preg_replace('/\s*\(.*\)/', '', $student_class_full));

    // 2. Calculate Months Passed
    $d1 = new DateTime($join_date);
    $d2 = new DateTime($month_str . '-01');
    $months_passed = (($d2->format('Y') - $d1->format('Y')) * 12) + ($d2->format('m') - $d1->format('m'));
    
    // 3. Fetch Fees
    $sql = "SELECT * FROM fee_structures 
            WHERE ('$student_class_full' LIKE CONCAT('%', class_level, '%') 
            OR class_level = '$clean_class_name')";
            
    $fees = $conn->query($sql);

    // --- DARK MODE CSS ---
    echo '<style>
            .fee-container { 
                background-color: #152e35; 
                border-radius: 8px; 
                padding: 20px; 
                border: 1px solid rgba(255,255,255,0.1); 
            }
            .table-dark-custom { 
                --bs-table-bg: transparent; 
                --bs-table-color: #e0e0e0; 
                border-color: rgba(255,255,255,0.1);
            }
            .table-dark-custom th { 
                color: #00d2d3 !important; 
                border-bottom: 1px solid rgba(255,255,255,0.2) !important; 
                font-weight: bold; 
                text-transform: uppercase; 
                font-size: 0.75rem; 
                letter-spacing: 1px;
            }
            .table-dark-custom td {
                vertical-align: middle;
                padding-top: 15px; 
                padding-bottom: 15px;
                border-bottom: 1px solid rgba(255,255,255,0.05);
            }
            .table-dark-custom tbody tr:hover {
                background-color: rgba(0, 210, 211, 0.05) !important;
            }
            .badge-curr { 
                font-size: 0.7rem; 
                border-radius: 4px; 
                padding: 3px 6px; 
                border: 1px solid rgba(255,255,255,0.2); 
            }
          </style>';

    echo '<div class="fee-container">'; 

    // Header Info
    echo '<div class="d-flex justify-content-between align-items-center mb-3 border-bottom border-secondary pb-2">
            <h6 class="text-white mb-0"><i class="fas fa-list-ul text-warning me-2"></i> Payable Fees</h6>
            <div class="text-end">
                <span class="badge bg-dark border border-secondary text-white-50">Join: '.$join_date.'</span>
                <span class="badge bg-info text-dark ms-1">Month: '.$months_passed.'</span>
            </div>
          </div>';
    
    echo '<div class="table-responsive">
            <table class="table table-dark-custom mb-0">
                <thead>
                    <tr>
                        <th width="50" class="text-center">Select</th>
                        <th>Description</th>
                        <th>Plan</th>
                        <th class="text-end">Amount</th>
                        <th class="text-center">Status</th>
                    </tr>
                </thead>
                <tbody>';

    $has_payable = false;
    $has_paid = false;
    $paid_rows = "";

    if ($fees && $fees->num_rows > 0) {
        while ($f = $fees->fetch_assoc()) {
            $fee_type = $f['fee_type'];
            $plan = $f['payment_plan']; 
            $offset = (int)$f['due_offset'];
            $currency = trim(strtoupper($f['currency']));
            
            $down_payment = (float)$f['down_payment'];
            $total_fee = (float)$f['total_fee'];
            $install_months = ($f['installment_months'] > 0) ? (int)$f['installment_months'] : 1;

            // --- LOGIC START ---
            $amount_to_pay = 0;
            $display_type = ""; 
            $show_this_row = false;

            if ($plan == 'Installment') {
                // Month 0 (Join Month)
                if ($months_passed == 0) {
                    if ($down_payment > 0) {
                        // Priority: Show Down Payment ONLY
                        $amount_to_pay = $down_payment;
                        $display_type = " (Down Payment)";
                        $show_this_row = true;
                    } else {
                        // No Down Payment -> Check Offset
                        if ($offset == 0) {
                            $amount_to_pay = $total_fee / $install_months;
                            $display_type = " (Inst 1/$install_months)";
                            $show_this_row = true;
                        }
                    }
                } 
                // Month 1+ (Future Months)
                else {
                    // If Down Payment existed, Inst 1 starts at Month 1.
                    // If NO Down Payment, Inst 1 started at Month 0 (so Month 1 is Inst 2).
                    if ($down_payment > 0) {
                        $current_inst = $months_passed; 
                    } else {
                        $current_inst = ($months_passed - $offset) + 1;
                    }

                    if ($current_inst >= 1 && $current_inst <= $install_months) {
                        $remaining_total = $total_fee - $down_payment;
                        $amount_to_pay = $remaining_total / $install_months;
                        $display_type = " (Inst $current_inst/$install_months)";
                        $show_this_row = true;
                    }
                }
            } else {
                // Full Payment
                if ($months_passed >= $offset) {
                    $amount_to_pay = $total_fee - $f['full_payment_discount'];
                    $show_this_row = true;
                }
            }

            // Skip if logic says not due
            if (!$show_this_row) continue;

            // --- CHECK INVOICE ---
            $chk_sql = "";
            // Special check for Down Payment to distinguish from monthly fees
            if (strpos($display_type, 'Down Payment') !== false) {
                $chk_sql = "SELECT id, status FROM invoices WHERE student_id = $student_id AND description LIKE '%$fee_type%' AND description LIKE '%Down Payment%' LIMIT 1";
            } elseif ($plan == 'Installment') {
                $chk_sql = "SELECT id, status FROM invoices WHERE student_id = $student_id AND description LIKE '%$fee_type%' AND billing_month = '$month_str' LIMIT 1";
            } else {
                $chk_sql = "SELECT id, status FROM invoices WHERE student_id = $student_id AND description LIKE '%$fee_type%' LIMIT 1";
            }
            
            $chk = $conn->query($chk_sql);
            $inv = ($chk) ? $chk->fetch_assoc() : null;
            
            // --- RENDER ROWS ---
            if ($inv && $inv['status'] == 'paid') {
                // ---> PAID LIST (Store in variable)
                $has_paid = true;
                $paid_rows .= '<tr>
                                <td class="text-center"><i class="fas fa-check-circle text-success"></i></td>
                                <td class="text-white-50">'.$fee_type.$display_type.' <span class="badge bg-dark border border-secondary ms-1">'.$currency.'</span></td>
                                <td><span class="badge bg-success bg-opacity-25 text-success border border-success">PAID</span></td>
                                <td class="text-end text-white-50">'.number_format($amount_to_pay).'</td>
                               </tr>';
            } else {
                // ---> PAYABLE LIST (Echo directly)
                $has_payable = true;
                $status_html = '<span class="text-info fw-bold small">Pay Now</span>';
                if ($inv && $inv['status'] == 'partial') $status_html = '<span class="badge bg-warning text-dark">Partial</span>';

                // IMPORTANT: The 'fee-checkbox' class triggers the Generate button in fees.php
                $checkbox = '<div class="form-check d-flex justify-content-center">
                                <input type="checkbox" name="fees[]" value="'.$f['id'].'" class="form-check-input fee-checkbox" 
                                data-amount="'.$amount_to_pay.'" 
                                data-currency="'.$currency.'" 
                                checked style="cursor:pointer; transform: scale(1.2); border-color:#00d2d3; background-color: #1e293b;">
                             </div>';

                echo '<tr>
                        <td class="py-3">'.$checkbox.'</td>
                        <td>
                            <div>
                                <span class="fw-bold text-white">'.$fee_type.'</span>
                                <span class="text-warning small fst-italic">'.$display_type.'</span>
                                <span class="badge-curr ms-2 text-info border border-info bg-dark">'.$currency.'</span>
                            </div>
                        </td>
                        <td><span class="text-white-50 small text-uppercase">'.$plan.'</span></td>
                        <td class="text-end fw-bold text-warning" style="font-family: monospace; font-size: 1rem;">'.number_format($amount_to_pay).'</td>
                        <td class="text-center">'.$status_html.'</td>
                      </tr>';
            }
        }
    }

    // Empty State
    if (!$has_payable) {
        echo '<tr><td colspan="5" class="text-center py-5">
                <div class="d-inline-block p-3 rounded-circle bg-success bg-opacity-10 mb-2" style="border:1px solid #198754;">
                    <i class="fas fa-check text-success fa-2x"></i>
                </div>
                <h6 class="text-success fw-bold mt-2">All Clear!</h6>
                <p class="text-white-50 small mb-0">No pending payments for this month.</p>
              </td></tr>';
    }

    if ($fees->num_rows == 0) {
         echo '<tr><td colspan="5" class="text-center py-4 text-white-50">No fee structure found for <b>'.$clean_class_name.'</b></td></tr>';
    }

    echo '</tbody></table></div>'; 

    // --- PAID HISTORY SECTION ---
    if ($has_paid) {
        echo '<div class="mt-4 pt-3 border-top border-secondary">
                <p class="text-white-50 small mb-2 fw-bold"><i class="fas fa-history me-1 text-info"></i> Paid History (This Month)</p>
                <div class="table-responsive">
                    <table class="table table-dark-custom table-sm mb-0" style="font-size: 0.85rem;">
                        <tbody>'.$paid_rows.'</tbody>
                    </table>
                </div>
              </div>';
    }

    echo '</div>'; // End Fee Container
}
?>