<?php
include '../core/db.php';

$user_id = $_GET['user_id'];
$month = date('m'); 
$year = date('Y');

// 1. Get User Info
$user = $conn->query("SELECT * FROM users WHERE id = $user_id")->fetch_assoc();
$basis = $user['pay_basis']; // Monthly, Daily
$rate = $user['pay_rate'];

// 2. Count Attendance
$att_q = $conn->query("SELECT status FROM staff_attendance WHERE user_id = $user_id AND MONTH(date) = '$month' AND YEAR(date) = '$year'");

$present = 0;
$absent = 0;
$late = 0;

while($row = $att_q->fetch_assoc()){
    if($row['status'] == 'Present') $present++;
    if($row['status'] == 'Late') $late++;
    if($row['status'] == 'Absent') $absent++;
}

// 3. Calculate Salary
$basic_salary = 0;
$deduction = 0;
$note = "";

if ($basis == 'Monthly') {
    // လစားသမား (လစာအပြည့် - ပျက်ကွက်ရက်)
    $basic_salary = $rate;
    // တစ်ရက်ပျက်ရင် ဖြတ်မယ့်နှုန်း (လစာ / ၃၀)
    $daily_rate = $rate / 30;
    $deduction = ($absent * $daily_rate); 
    $note = "Monthly Fixed";
} else {
    // နေ့စားသမား (ရက်မှန် x နှုန်းထား)
    $basic_salary = ($present * $rate);
    $deduction = 0;
    $note = "Daily Rate ($present days)";
}

// Result Return
echo json_encode([
    'full_name' => $user['full_name'],
    'basis' => $basis,
    'rate' => $rate,
    'present' => $present,
    'absent' => $absent,
    'late' => $late,
    'basic_salary' => round($basic_salary),
    'suggested_deduction' => round($deduction),
    'note' => $note
]);
?>