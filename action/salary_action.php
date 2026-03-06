<?php
session_start();
include '../core/db.php';
date_default_timezone_set('Asia/Yangon');

// 1. PAY SALARY SUBMISSION
if (isset($_POST['pay_salary'])) {
    $user_id = $_POST['user_id'];
    $month_year = date('F Y'); // e.g., "October 2025"
    
    // Form Data
    $basic = $_POST['basic_salary'];
    $bonus = $_POST['bonus'];           // Changed from 'allowance'
    $deductions = $_POST['deductions']; // Changed from 'deduction'
    $method = $_POST['payment_method'];
    
    // Calculation
    $net = $basic + $bonus - $deductions;
    $date = date('Y-m-d');

    // Duplicate Check (ဒီလအတွက် ပေးပြီးပြီလား)
    $chk = $conn->query("SELECT id FROM payroll WHERE user_id=$user_id AND month_year='$month_year'");
    if($chk->num_rows > 0){
        $_SESSION['error'] = "Salary for this month ($month_year) is already paid!";
        header("Location: ../salary.php"); exit();
    }

    // Insert into Payroll Table (Using correct column names: bonus, deductions)
    $stmt = $conn->prepare("INSERT INTO payroll (user_id, month_year, basic_salary, bonus, deductions, net_salary, payment_method, payment_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("isddddss", $user_id, $month_year, $basic, $bonus, $deductions, $net, $method, $date);
    
    if($stmt->execute()) {
        
        // 2. Auto Record Expense (စာရင်းပိုင်းသို့ အလိုအလျောက်ထည့်ခြင်း)
        $staff_name = $_POST['staff_name']; // Hidden field from form
        $desc = "Salary Payment: $staff_name ($month_year)";
        $admin_id = $_SESSION['user_id'];
        
        // 'Staff Salary' Category ရှိမရှိ စစ်၊ မရှိရင် အသစ်ဆောက်
        $cat_res = $conn->query("SELECT id FROM expense_categories WHERE name LIKE '%Salary%' LIMIT 1");
        if($cat_res->num_rows > 0) {
            $cat_id = $cat_res->fetch_assoc()['id'];
        } else {
            $conn->query("INSERT INTO expense_categories (name) VALUES ('Staff Salary')");
            $cat_id = $conn->insert_id;
        }

        // Expense ထဲထည့်မယ်
        $estmt = $conn->prepare("INSERT INTO expenses (category_id, amount, description, expense_date, added_by) VALUES (?, ?, ?, ?, ?)");
        $estmt->bind_param("idssi", $cat_id, $net, $desc, $date, $admin_id);
        $estmt->execute();

        $_SESSION['success'] = "Salary Paid Successfully!";
    } else {
        $_SESSION['error'] = "Database Error: " . $conn->error;
    }

    header("Location: ../salary.php"); exit();
}

// 3. DELETE RECORD
if(isset($_GET['delete'])){
    $id = $_GET['delete'];
    
    // Optional: Expense ထဲကပါ ပြန်ဖျက်ချင်ရင် Logic ထပ်ဖြည့်လို့ရပါတယ်
    // လောလောဆယ် Payroll ကပဲ ဖျက်ပါမယ်
    if($conn->query("DELETE FROM payroll WHERE id=$id")) {
        $_SESSION['success'] = "Payment Record Deleted!";
    } else {
        $_SESSION['error'] = "Error deleting record.";
    }
    header("Location: ../salary.php"); exit();
}
?>