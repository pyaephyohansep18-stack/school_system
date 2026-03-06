<?php
session_start();
include '../core/db.php';

// 1. ADD NEW INQUIRY
if (isset($_POST['add_inquiry'])) {
    $full_name = $_POST['full_name'];
    $dob = $_POST['dob'];
    $gender = $_POST['gender'];
    $parent_name = $_POST['parent_name'];
    $phone = $_POST['phone'];
    $address = $_POST['address'];
    $class_id = !empty($_POST['class_id']) ? $_POST['class_id'] : NULL;
    $deposit = !empty($_POST['deposit_amount']) ? $_POST['deposit_amount'] : 0;
    $pay_status = (isset($_POST['is_paid']) && $_POST['is_paid'] == 1) ? 'paid' : 'unpaid';

    $stmt = $conn->prepare("INSERT INTO inquiries (full_name, dob, gender, parent_name, phone, address, class_id, deposit_amount, payment_status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssssids", $full_name, $dob, $gender, $parent_name, $phone, $address, $class_id, $deposit, $pay_status);

    if ($stmt->execute()) {
        $_SESSION['success'] = "Inquiry registered successfully!";
    } else {
        $_SESSION['error'] = "Error: " . $conn->error;
    }
    header("Location: ../inquiry_list.php");
    exit();
}

// 2. CONFIRM ADMISSION (Move to Students Table)
if (isset($_GET['confirm_id'])) {
    $id = $_GET['confirm_id'];

    // Get Inquiry Data
    $iq_res = $conn->query("SELECT * FROM inquiries WHERE id = $id");
    if ($iq_res->num_rows == 0) { header("Location: ../inquiry_list.php"); exit(); }
    $iq = $iq_res->fetch_assoc();

    // --- Generate Admission No (Auto) ---
    $year = date('Y');
    $prefix = $year . "-";
    $sql_last = "SELECT admission_no FROM students WHERE admission_no LIKE '$prefix%' ORDER BY id DESC LIMIT 1";
    $res_last = $conn->query($sql_last);
    $next_no = $prefix . "0001";
    
    if ($res_last->num_rows > 0) {
        $last_no = $res_last->fetch_assoc()['admission_no'];
        $parts = explode('-', $last_no);
        if (isset($parts[1])) {
            $next_seq = intval($parts[1]) + 1;
            $next_no = $prefix . str_pad($next_seq, 4, '0', STR_PAD_LEFT);
        }
    }

    // Default Password
    $password = password_hash('123456', PASSWORD_DEFAULT);
    $photo = 'assets/img/default_student.png';
    $status = 'active';

    // Insert into Students
    $stmt = $conn->prepare("INSERT INTO students (admission_no, class_id, full_name, dob, gender, parent_name, parent_phone, address, photo, status, password, parent_password) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sissssssssss", $next_no, $iq['class_id'], $iq['full_name'], $iq['dob'], $iq['gender'], $iq['parent_name'], $iq['phone'], $iq['address'], $photo, $status, $password, $password);

    if ($stmt->execute()) {
        $new_student_id = $conn->insert_id;

        // If Deposit was Paid, Create Invoice Record
        if ($iq['deposit_amount'] > 0 && $iq['payment_status'] == 'paid') {
            $inv_title = "Admission Deposit / Fee";
            $amount = $iq['deposit_amount'];
            $date = date('Y-m-d');
            
            // invoices table ရှိရင် ထည့်မယ် (မင်း database ပုံစံအတိုင်း)
            $inv_sql = "INSERT INTO invoices (student_id, title, amount, paid_amount, status, created_at) VALUES ('$new_student_id', '$inv_title', '$amount', '$amount', 'paid', NOW())";
            $conn->query($inv_sql);
        }

        // Update Inquiry Status to Admitted
        $conn->query("UPDATE inquiries SET status = 'admitted' WHERE id = $id");

        $_SESSION['success'] = "Student Admission Confirmed! ID: $next_no";
    } else {
        $_SESSION['error'] = "Error confirming admission: " . $conn->error;
    }
    header("Location: ../students.php"); // Go to main student list
    exit();
}

// 3. DELETE INQUIRY
if (isset($_GET['delete_id'])) {
    $id = $_GET['delete_id'];
    $conn->query("DELETE FROM inquiries WHERE id = $id");
    header("Location: ../inquiry_list.php");
    exit();
}
?>