<?php
session_start();
include '../core/db.php';

// Login Check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../index.php"); exit();
}

// --- HELPER: Get Fee Type ID ---
function getFeeTypeId($conn, $name) {
    $name = $conn->real_escape_string($name);
    $q = $conn->query("SELECT id FROM fee_types WHERE fee_name = '$name' LIMIT 1");
    if ($q->num_rows > 0) return $q->fetch_assoc()['id'];
    $conn->query("INSERT INTO fee_types (fee_name, amount) VALUES ('$name', 0)");
    return $conn->insert_id;
}

// --- MAIN LOGIC: Fee Calculation ---
function assignStudentFees($conn, $student_id, $class_id, $selected_plan, $actual_cash_paid = 0, $usd_rate = 1, $gbp_rate = 1) {
    
    // 1. Get Class Info & Student Info
    $class_q = $conn->query("SELECT class_name, academic_year FROM classes WHERE id = '$class_id'");
    if($class_q->num_rows == 0) return null;
    $class_data = $class_q->fetch_assoc();
    
    $class_name = $conn->real_escape_string(trim($class_data['class_name'])); 
    $academic_year = $class_data['academic_year'];

    // Get Join Date
    $std_q = $conn->query("SELECT join_date FROM students WHERE id = $student_id");
    $join_date = ($std_q->num_rows > 0) ? $std_q->fetch_assoc()['join_date'] : date('Y-m-d');

    // 2. Fetch Fees Structure
    $sql = "SELECT * FROM fee_structures 
            WHERE TRIM(class_level) = '$class_name' 
            AND academic_year = '$academic_year'";
    $result = $conn->query($sql);

    // Initial Invoice Variables (For TODAY - MMK)
    $grand_total_initial_mmk = 0;
    $initial_desc_items = [];

    // Future Invoice Variables (For NEXT MONTHS - Original Currency)
    $future_invoices = []; 

    if ($result->num_rows > 0) {
        while ($structure = $result->fetch_assoc()) {
            
            $fee_name = $structure['fee_type'];
            $base_amount = (float)$structure['total_fee'];
            $struct_plan = $structure['payment_plan']; // Full or Installment
            
            // Offset Logic (0 = Immediate, >0 = Deferred)
            $offset_months = isset($structure['due_offset']) ? (int)$structure['due_offset'] : 0; 
            
            $months = (int)$structure['installment_months'];
            $currency = $structure['currency'];
            $down_payment = (float)$structure['down_payment'];

            // Rate Conversion
            $rate_used = 1;
            if ($currency == 'GBP') $rate_used = $gbp_rate;
            elseif ($currency == 'USD') $rate_used = $usd_rate;

            $amount_mmk = $base_amount * $rate_used;
            $down_mmk = $down_payment * $rate_used;

            // --- CALCULATION LOGIC ---

            // PRIORITY 1: Check Offset (Only if plan is NOT Full)
            if ($offset_months > 0 && $selected_plan != 'full') {
                
                // Calculate specific due date (Join Date + Offset Months)
                $due_date = date('Y-m-d', strtotime("+$offset_months month", strtotime($join_date)));
                
                // Add to Future Invoices directly (Original Currency)
                $future_invoices[] = [
                    'amount' => $base_amount, 
                    'currency' => $currency,
                    'date' => $due_date,
                    'desc' => ["$fee_name"],
                    'fee_name_type' => $fee_name 
                ];
                continue; // Skip the rest for this fee
            }
            
            // PRIORITY 2: Immediate Fees (Offset = 0 OR Plan = Full)
            
            // Case 2A: Fee Structure is Full Type (Register/Exam)
            if ($struct_plan == 'Full' || stripos($fee_name, 'Register') !== false) {
                if ($selected_plan == 'full' && stripos($fee_name, 'Register') === false) {
                      // Apply discount only if student selected 'full' plan AND it's not a register fee
                      $discount = (float)$structure['full_payment_discount'] * $rate_used;
                      $pay_now = $amount_mmk - $discount;
                      $grand_total_initial_mmk += $pay_now;
                      $initial_desc_items[] = "$fee_name (Full Paid)";
                } else {
                    // Normal full payment
                    $grand_total_initial_mmk += $amount_mmk;
                    $initial_desc_items[] = "$fee_name";
                }
            } 
            // Case 2B: Fee Structure is Installment Type (Course Fee)
            else {
                if ($selected_plan == 'full') {
                    // Student chose Full Plan -> Convert Installment Fee to Full Payment
                    $discount = (float)$structure['full_payment_discount'] * $rate_used;
                    $pay_now = $amount_mmk - $discount;
                    $grand_total_initial_mmk += $pay_now;
                    $initial_desc_items[] = "$fee_name (Full Paid)";
                } else {
                    // Student chose Installment -> Normal Logic
                    $pay_now_mmk = 0;
                    
                    // 1. Initial Payment (Down Payment)
                    if ($down_payment > 0) {
                        $pay_now_mmk = $down_mmk; 
                        $initial_desc_items[] = "$fee_name (Down Payment)";
                    } else {
                        // If no down payment, take 1st month now
                        $months = ($months > 0) ? $months : 1;
                        $pay_now_mmk = $amount_mmk / $months;
                        $initial_desc_items[] = "$fee_name (1st Installment)";
                    }
                    $grand_total_initial_mmk += $pay_now_mmk;

                    // 2. Future Invoices (Original Currency)
                    $remaining_original = 0;
                    if ($down_payment > 0) {
                        $remaining_original = $base_amount - $down_payment;
                    } else {
                        $remaining_original = $base_amount - ($base_amount / $months);
                    }

                    if ($remaining_original > 0 && $months > 1) {
                        $remaining_months = $months - 1;
                        $monthly_amount_original = $remaining_original / $remaining_months;

                        for ($i = 1; $i <= $remaining_months; $i++) {
                            // Installments start NEXT month
                            $next_due_date = date('Y-m-d', strtotime("+$i month", strtotime($join_date))); 
                            $inst_num = $i + 1;
                            
                            $future_invoices[] = [
                                'amount' => $monthly_amount_original, 
                                'currency' => $currency, // Store Original (USD/GBP)
                                'date' => $next_due_date, 
                                'desc' => ["$fee_name ($inst_num/$months)"],
                                'fee_name_type' => 'Monthly Installment'
                            ];
                        }
                    }
                }
            }
        }
    }

    // 3. DATABASE INSERTION
    $initial_invoice_id = null;

    // (A) Initial Consolidated Invoice (MMK)
    if ($grand_total_initial_mmk > 0) {
        $today = date('Y-m-d');
        $desc_str = implode(", ", $initial_desc_items);
        $ft_id = getFeeTypeId($conn, 'Admission Fees');

        // Check Partial Status
        $status = 'unpaid';
        if ($actual_cash_paid >= ($grand_total_initial_mmk - 100)) { 
            $status = 'paid';
        } elseif ($actual_cash_paid > 0) {
            $status = 'partial'; // Deposit Paid
        }

        // Insert Invoice
        $stmt = $conn->prepare("INSERT INTO invoices (student_id, fee_type_id, amount, paid_amount, currency, status, due_date, description, academic_year, class_name, created_at) VALUES (?, ?, ?, ?, 'MMK', ?, ?, ?, ?, ?, NOW())");
        $stmt->bind_param("iiddsssss", $student_id, $ft_id, $grand_total_initial_mmk, $actual_cash_paid, $status, $today, $desc_str, $academic_year, $class_name);
        
        if ($stmt->execute()) {
            $initial_invoice_id = $conn->insert_id;

            // Record Payment
            if ($actual_cash_paid > 0) {
                $pay_stmt = $conn->prepare("INSERT INTO payments (invoice_id, amount_paid, payment_method, transaction_date) VALUES (?, ?, 'Cash', NOW())");
                $pay_stmt->bind_param("id", $initial_invoice_id, $actual_cash_paid);
                $pay_stmt->execute();
            }
        }
    }

    // (B) Future Invoices (Original Currency)
    if (!empty($future_invoices)) {
        foreach ($future_invoices as $inv) {
            $ft_name = isset($inv['fee_name_type']) ? $inv['fee_name_type'] : 'Monthly Fee';
            $ft_id_future = getFeeTypeId($conn, $ft_name);
            
            $amt = $inv['amount'];
            $curr = $inv['currency'];
            $due = $inv['date'];
            $dsc = implode(", ", $inv['desc']);
            
            if ($amt > 0) {
                $stmt = $conn->prepare("INSERT INTO invoices (student_id, fee_type_id, amount, currency, status, due_date, description, academic_year, class_name, created_at) VALUES (?, ?, ?, ?, 'unpaid', ?, ?, ?, ?, NOW())");
                $stmt->bind_param("iidsssss", $student_id, $ft_id_future, $amt, $curr, $due, $dsc, $academic_year, $class_name);
                $stmt->execute();
            }
        }
    }

    return $initial_invoice_id; 
}


// ==========================================
// --- ACTION HANDLERS ---
// ==========================================

// --- 1. ADD STUDENT ---
if (isset($_POST['add_student'])) {
    $admission = $_POST['admission_no'];
    $name = $_POST['full_name'];
    $class_id = !empty($_POST['class_id']) ? $_POST['class_id'] : NULL;
    $bus_id = !empty($_POST['bus_id']) ? $_POST['bus_id'] : NULL;
    $gender = $_POST['gender'];
    $dob = $_POST['dob'];
    $join_date = !empty($_POST['join_date']) ? $_POST['join_date'] : date('Y-m-d'); 
    
    $learning_mode = isset($_POST['learning_mode']) ? $_POST['learning_mode'] : 'On-Campus';
    $payment_plan = isset($_POST['payment_plan']) ? $_POST['payment_plan'] : 'installment';
    
    // Exchange Rates
    $usd_rate = !empty($_POST['usd_rate']) ? $_POST['usd_rate'] : 1;
    $gbp_rate = !empty($_POST['gbp_rate']) ? $_POST['gbp_rate'] : 1;

    if ($learning_mode == 'Online') { $bus_id = NULL; }

    $student_phone = $_POST['student_phone'];
    $parent = $_POST['parent_name'];
    $phone = $_POST['parent_phone'];
    $address = $_POST['address'];
    $status = 'active'; 
    
    // Deposit Handling
    $deposit_cash = !empty($_POST['deposit_amount']) ? floatval($_POST['deposit_amount']) : 0; 
    
    $custom_fee = !empty($_POST['custom_tuition_fee']) ? $_POST['custom_tuition_fee'] : NULL;
    $default_pass = '123456';
    $hashed_pass = password_hash($default_pass, PASSWORD_DEFAULT);

    // Duplicate Check
    $check = $conn->prepare("SELECT id FROM students WHERE admission_no = ?");
    $check->bind_param("s", $admission);
    $check->execute();
    if ($check->get_result()->num_rows > 0) {
        $_SESSION['error'] = "Admission Number already exists!";
        header("Location: ../student_add.php"); exit();
    }

    // Photo Upload
    $photo_path = 'assets/img/default_student.png';
    if (isset($_FILES['student_photo']) && $_FILES['student_photo']['error'] == 0) {
        $ext = pathinfo($_FILES['student_photo']['name'], PATHINFO_EXTENSION);
        $new_name = "STD_" . time() . "." . $ext;
        if(move_uploaded_file($_FILES['student_photo']['tmp_name'], "../assets/uploads/" . $new_name)){
            $photo_path = "assets/uploads/" . $new_name;
        }
    }

    // Insert Student
    $sql = "INSERT INTO students (admission_no, class_id, bus_id, full_name, dob, join_date, gender, student_phone, parent_name, parent_phone, address, photo, status, password, parent_password, learning_mode, custom_tuition_fee, payment_plan) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("siisssssssssssssss", $admission, $class_id, $bus_id, $name, $dob, $join_date, $gender, $student_phone, $parent, $phone, $address, $photo_path, $status, $hashed_pass, $hashed_pass, $learning_mode, $custom_fee, $payment_plan);

    if ($stmt->execute()) {
        $student_id = $conn->insert_id;
        
        $invoice_id = null;
        if ($class_id && empty($custom_fee)) {
            // Call Fee Function
            $invoice_id = assignStudentFees($conn, $student_id, $class_id, $payment_plan, $deposit_cash, $usd_rate, $gbp_rate);
        }

        $_SESSION['success'] = "Student admitted successfully!";
        
        // Redirect & Set Pop-up Session
        if ($invoice_id) {
            $_SESSION['print_invoice_id'] = $invoice_id; 
            header("Location: ../students.php");
        } else {
            header("Location: ../students.php");
        }
    } else {
        $_SESSION['error'] = "Error: " . $stmt->error;
        header("Location: ../students.php");
    }
    exit();
}

// --- 2. UPDATE STUDENT ---
if (isset($_POST['update_student'])) {
    $id = $_POST['student_id'];
    $admission = $_POST['admission_no'];
    $name = $_POST['full_name'];
    $class_id = !empty($_POST['class_id']) ? $_POST['class_id'] : NULL;
    $bus_id = !empty($_POST['bus_id']) ? $_POST['bus_id'] : NULL;
    $gender = $_POST['gender'];
    $dob = $_POST['dob'];
    $join_date = $_POST['join_date'];
    
    $learning_mode = isset($_POST['learning_mode']) ? $_POST['learning_mode'] : 'On-Campus';
    $payment_plan = isset($_POST['payment_plan']) ? $_POST['payment_plan'] : 'installment';
    
    if ($learning_mode == 'Online') { $bus_id = NULL; }

    $student_phone = $_POST['student_phone'];
    $parent = $_POST['parent_name'];
    $phone = $_POST['parent_phone']; 
    $address = $_POST['address'];
    $status = $_POST['status'];
    $photo_path = $_POST['old_photo'];

    if (isset($_FILES['student_photo']) && $_FILES['student_photo']['error'] == 0) {
        $ext = pathinfo($_FILES['student_photo']['name'], PATHINFO_EXTENSION);
        $new_name = "STD_" . time() . "." . $ext;
        if(move_uploaded_file($_FILES['student_photo']['tmp_name'], "../assets/uploads/" . $new_name)){
            $photo_path = "assets/uploads/" . $new_name;
        }
    }

    $sql = "UPDATE students SET 
            admission_no=?, class_id=?, bus_id=?, full_name=?, dob=?, join_date=?, 
            gender=?, student_phone=?, parent_name=?, parent_phone=?, address=?, status=?, photo=?, learning_mode=?, payment_plan=?
            WHERE id=?";
            
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("siissssssssssssi", $admission, $class_id, $bus_id, $name, $dob, $join_date, $gender, $student_phone, $parent, $phone, $address, $status, $photo_path, $learning_mode, $payment_plan, $id);

    if ($stmt->execute()) {
        $_SESSION['success'] = "Student details updated!";
    } else {
        $_SESSION['error'] = "Update failed: " . $stmt->error;
    }
    header("Location: ../students.php"); exit();
}

// --- 3. PROMOTE STUDENT ---
if (isset($_POST['promote_student'])) {
    $student_id = $_POST['student_id'];
    $new_class_id = $_POST['new_class_id'];
    $new_plan = $_POST['new_payment_plan'];
    
    $stmt = $conn->prepare("UPDATE students SET class_id = ?, payment_plan = ? WHERE id = ?");
    $stmt->bind_param("isi", $new_class_id, $new_plan, $student_id);

    if ($stmt->execute()) {
        // Generate new fees for new class (0 deposit assumed)
        $invoice_id = assignStudentFees($conn, $student_id, $new_class_id, $new_plan, 0); 
        $_SESSION['success'] = "Student promoted successfully!";
        
        if ($invoice_id) {
            $_SESSION['print_invoice_id'] = $invoice_id; 
            header("Location: ../students.php");
        } else {
            header("Location: ../students.php");
        }
    } else {
        $_SESSION['error'] = "Promotion failed: " . $stmt->error;
        header("Location: ../students.php");
    }
    exit();
}

// --- 4. DELETE STUDENT ---
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    if($conn->query("DELETE FROM students WHERE id=$id")){
        $_SESSION['success'] = "Student deleted permanently.";
    } else {
        $_SESSION['error'] = "Delete failed.";
    }
    header("Location: ../students.php"); exit();
}

// --- 5. PASSWORD RESET ---
if (isset($_POST['update_login'])) {
    $id = $_POST['student_id'];
    $stu_pass = $_POST['password'];
    $par_pass = $_POST['parent_password'];
    
    $query = "UPDATE students SET ";
    $params = [];
    $types = "";

    if(!empty($stu_pass)){
        $query .= "password=?, ";
        $params[] = password_hash($stu_pass, PASSWORD_DEFAULT);
        $types .= "s";
    }
    if(!empty($par_pass)){
        $query .= "parent_password=?, ";
        $params[] = password_hash($par_pass, PASSWORD_DEFAULT);
        $types .= "s";
    }

    if(!empty($params)){
        $query = rtrim($query, ", ") . " WHERE id=?";
        $params[] = $id;
        $types .= "i";
        
        $stmt = $conn->prepare($query);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $_SESSION['success'] = "Passwords updated!";
    }
    header("Location: ../students.php"); exit();
}

// --- 6. STATUS CHANGE ---
if (isset($_GET['status_change']) && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $status = $_GET['status_change'];
    $conn->query("UPDATE students SET status='$status' WHERE id=$id");
    $_SESSION['success'] = "Status updated to " . ucfirst($status);
    header("Location: ../students.php"); exit();
}
?>