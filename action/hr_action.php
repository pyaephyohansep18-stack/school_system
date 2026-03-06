<?php
session_start();
include '../core/db.php';
date_default_timezone_set('Asia/Yangon');

// --- 1. NEW: GET ATTENDANCE STATS (AJAX Call) ---
// HR Page ကနေ ဝန်ထမ်းရွေးလိုက်ရင် ဒီအကွက်က အလုပ်လုပ်ပြီး ပျက်ကွက်စာရင်း တွက်ပေးမယ်
if (isset($_POST['get_attendance_stats'])) {
    $uid = $_POST['user_id'];
    $month = date('m'); // လက်ရှိလ
    $year = date('Y');  // လက်ရှိနှစ်

    // Count Absents (ခွင့်မဲ့ ပျက်ကွက်အရေအတွက်)
    $absent_sql = "SELECT COUNT(*) as c FROM staff_attendance WHERE user_id=$uid AND status='Absent' AND MONTH(date)='$month' AND YEAR(date)='$year'";
    $absent = $conn->query($absent_sql)->fetch_assoc()['c'];
    
    // Count Lates (နောက်ကျအရေအတွက်)
    $late_sql = "SELECT COUNT(*) as c FROM staff_attendance WHERE user_id=$uid AND status='Late' AND MONTH(date)='$month' AND YEAR(date)='$year'";
    $late = $conn->query($late_sql)->fetch_assoc()['c'];

    // Send data back to hr.php as JSON
    echo json_encode(['absent' => $absent, 'late' => $late]);
    exit();
}

// --- 2. UPDATE STAFF PROFILE ---
if (isset($_POST['update_staff'])) {
    $user_id = $_POST['user_id'];
    $designation = $_POST['designation'];
    $salary = $_POST['basic_salary'];
    $join_date = $_POST['join_date'];

    $stmt = $conn->prepare("UPDATE users SET designation=?, basic_salary=?, join_date=? WHERE id=?");
    $stmt->bind_param("sdsi", $designation, $salary, $join_date, $user_id);
    $stmt->execute();

    $_SESSION['success'] = "Staff Profile Updated!";
    header("Location: ../hr.php"); exit();
}

// --- 3. PAY SALARY (With Auto-Deduction Logic from Form) ---
if (isset($_POST['pay_salary'])) {
    $user_id = $_POST['user_id'];
    $month = date('F Y'); // e.g., "October 2025"
    $basic = $_POST['basic_salary'];
    $bonus = $_POST['bonus'];
    $deduct = $_POST['deductions']; // JS ကနေ တွက်ပေးလိုက်တဲ့ ဒဏ်ကြေးစုစုပေါင်း
    
    $net = $basic + $bonus - $deduct; // အသားတင် လစာ
    $date = date('Y-m-d');

    // ဒီလအတွက် ထုတ်ပြီးပြီလား စစ်မယ်
    $check = $conn->query("SELECT id FROM payroll WHERE user_id=$user_id AND month_year='$month'");
    if ($check->num_rows > 0) {
        $_SESSION['error'] = "Salary already paid for this month!";
        header("Location: ../hr.php"); exit();
    }

    // Insert into Payroll Table
    $conn->query("INSERT INTO payroll (user_id, month_year, basic_salary, bonus, deductions, net_salary, payment_date) VALUES ($user_id, '$month', '$basic', '$bonus', '$deduct', '$net', '$date')");

    // Record as Expense (Finance Module နဲ့ ချိတ်ဆက်ခြင်း)
    $admin_id = $_SESSION['user_id'];
    $staff_name = $_POST['staff_name'];
    $desc = "Salary Payment for $staff_name ($month)";
    
    // 'Staff Salary' Category ရှိမရှိ စစ်၊ မရှိရင် အသစ်ဆောက်
    $cat_res = $conn->query("SELECT id FROM expense_categories WHERE name LIKE '%Salary%' LIMIT 1");
    if ($cat_res->num_rows > 0) {
        $cat_id = $cat_res->fetch_assoc()['id'];
    } else {
        $conn->query("INSERT INTO expense_categories (name) VALUES ('Staff Salary')");
        $cat_id = $conn->insert_id;
    }

    $stmt = $conn->prepare("INSERT INTO expenses (category_id, amount, description, expense_date, added_by) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("idssi", $cat_id, $net, $desc, $date, $admin_id);
    $stmt->execute();

    $_SESSION['success'] = "Salary Paid & Expense Recorded!";
    header("Location: ../hr.php"); exit();
}

// --- 4. LEAVE REQUESTS ---
if (isset($_POST['submit_leave'])) {
    $user_id = $_SESSION['user_id'];
    $type = $_POST['leave_type'];
    $start = $_POST['start_date'];
    $end = $_POST['end_date'];
    $reason = $_POST['reason'];

    $stmt = $conn->prepare("INSERT INTO leave_requests (user_id, leave_type, start_date, end_date, reason) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("issss", $user_id, $type, $start, $end, $reason);
    $stmt->execute();

    $_SESSION['success'] = "Leave Request Submitted!";
    header("Location: ../hr.php"); exit();
}

// Approve Leave
if (isset($_GET['approve_leave'])) {
    $id = $_GET['approve_leave'];
    $conn->query("UPDATE leave_requests SET status='approved' WHERE id=$id");
    
    // Note: ခွင့်ပြုလိုက်ရင် Attendance Table မှာ 'Leave' ဆိုပြီး နေ့ရက်အလိုက် ပြန်ထည့်ပေးတဲ့ Logic လိုချင်ရင် ဒီမှာ ထပ်ရေးလို့ရပါတယ်
    
    header("Location: ../hr.php"); exit();
}

// Reject Leave
if (isset($_GET['reject_leave'])) {
    $id = $_GET['reject_leave'];
    $conn->query("UPDATE leave_requests SET status='rejected' WHERE id=$id");
    header("Location: ../hr.php"); exit();
}
?>