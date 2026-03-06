<?php
session_start();
include '../core/db.php';
date_default_timezone_set('Asia/Yangon');

$today = date('Y-m-d');
$now = date('Y-m-d H:i:s');
$current_time_only = date('H:i:s');

// --- Helper Function: Calculate Distance (Haversine Formula) ---
function getDistance($lat1, $lon1, $lat2, $lon2) {
    $earthRadius = 6371000; // Earth radius in meters

    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);

    $a = sin($dLat / 2) * sin($dLat / 2) +
         cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
         sin($dLon / 2) * sin($dLon / 2);
    
    $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
    return $earthRadius * $c; // Returns distance in meters
}

// --- FETCH SYSTEM SETTINGS ---
// Admin သတ်မှတ်ထားတဲ့ Location နဲ့ Time Rules တွေကို လှမ်းခေါ်မယ်
$settings = $conn->query("SELECT * FROM settings WHERE id=1")->fetch_assoc();

$school_lat = $settings['school_lat'];
$school_lng = $settings['school_lng'];
$radius = $settings['allowed_radius'];

$start_time = $settings['start_time'];          // 09:00:00
$buffer_min = $settings['late_buffer_min'];     // 15
$check_in_deadline = $settings['check_in_deadline']; // 10:00:00
$check_out_open = $settings['check_out_open'];  // 17:00:00


// --- 1. SELF CHECK-IN LOGIC ---
if (isset($_POST['self_check_in'])) {
    $user_id = $_SESSION['user_id'];
    $user_lat = $_POST['latitude'];
    $user_lng = $_POST['longitude'];

    // (A) Check Deadline (အချိန်ကျော်သွားပြီလား?)
    if ($current_time_only > $check_in_deadline) {
        $_SESSION['error'] = "Check-in Closed! The cutoff time was " . date('h:i A', strtotime($check_in_deadline));
        header("Location: ../staff_attendance.php"); exit();
    }

    // (B) Check Geofencing (ကျောင်းဧရိယာထဲ ရောက်လား?)
    if (!empty($school_lat) && !empty($school_lng)) {
        $distance = getDistance($user_lat, $user_lng, $school_lat, $school_lng);
        
        if ($distance > $radius) {
            $_SESSION['error'] = "You are outside the School Zone! Distance: " . round($distance) . "m (Allowed: $radius m)";
            header("Location: ../staff_attendance.php"); exit();
        }
    } else {
        // Location မသတ်မှတ်ရသေးရင် Error ပြမယ်
        $_SESSION['error'] = "School location not set by Admin yet.";
        header("Location: ../staff_attendance.php"); exit();
    }

    // (C) Duplicate Check (ဒီနေ့ဝင်ပြီးပြီလား?)
    $check = $conn->query("SELECT id FROM staff_attendance WHERE user_id = $user_id AND date = '$today'");
    if($check->num_rows > 0) {
        $_SESSION['error'] = "You have already checked in today.";
        header("Location: ../staff_attendance.php"); exit();
    }

    // (D) Late Calculation (နောက်ကျလား?)
    // Late Cutoff = Start Time + Buffer (e.g., 09:00 + 15 mins = 09:15)
    $late_threshold = date('H:i:s', strtotime("$start_time +$buffer_min minutes"));
    $status = ($current_time_only <= $late_threshold) ? 'Present' : 'Late';

    // (E) Insert Data
    $stmt = $conn->prepare("INSERT INTO staff_attendance (user_id, date, check_in, status, location_lat, location_lng) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("isssss", $user_id, $today, $now, $status, $user_lat, $user_lng);
    
    if ($stmt->execute()) {
        $msg = ($status == 'Late') ? "Checked In (LATE)" : "Checked In Successfully!";
        $_SESSION['success'] = $msg;
    } else {
        $_SESSION['error'] = "Database Error.";
    }
    header("Location: ../staff_attendance.php"); exit();
}


// --- 2. SELF CHECK-OUT LOGIC ---
if (isset($_POST['self_check_out'])) {
    $user_id = $_SESSION['user_id'];
    
    // (A) Check Open Time (ရုံးဆင်းချိန် ရောက်ပြီလား?)
    if ($current_time_only < $check_out_open) {
        $_SESSION['error'] = "Cannot Check-out yet! Button opens at " . date('h:i A', strtotime($check_out_open));
        header("Location: ../staff_attendance.php"); exit();
    }

    // (B) Update Check-out Time
    $stmt = $conn->prepare("UPDATE staff_attendance SET check_out = ? WHERE user_id = ? AND date = ?");
    $stmt->bind_param("sis", $now, $user_id, $today);
    
    if ($stmt->execute()) {
        $_SESSION['success'] = "Checked Out Successfully! Have a good rest.";
    } else {
        $_SESSION['error'] = "Error recording check-out.";
    }
    header("Location: ../staff_attendance.php"); exit();
}


// --- 3. ADMIN BULK ATTENDANCE (For HR/Admin) ---
if (isset($_POST['bulk_attendance'])) {
    if(!empty($_POST['staff_ids'])) {
        $staff_ids = $_POST['staff_ids'];
        $statuses = $_POST['status'];
        
        foreach ($staff_ids as $uid) {
            $st = isset($statuses[$uid]) ? $statuses[$uid] : 'Absent';
            
            // Admin က Manual ထည့်ရင် Start Time ကိုပဲ Default Check-in အနေနဲ့ ယူမယ်
            $check_in_default = ($st == 'Present' || $st == 'Late') ? "$today $start_time" : NULL;

            // ရှိပြီးသားလား စစ်မယ်
            $check = $conn->query("SELECT id FROM staff_attendance WHERE user_id = $uid AND date = '$today'");
            
            if ($check->num_rows == 0) {
                // အသစ်ထည့်မယ်
                $stmt = $conn->prepare("INSERT INTO staff_attendance (user_id, date, check_in, status) VALUES (?, ?, ?, ?)");
                $stmt->bind_param("isss", $uid, $today, $check_in_default, $st);
                $stmt->execute();
            } else {
                // Update လုပ်မယ်
                $conn->query("UPDATE staff_attendance SET status = '$st' WHERE user_id = $uid AND date = '$today'");
            }
        }
        $_SESSION['success'] = "Attendance Log Updated!";
    }
    header("Location: ../staff_attendance.php"); exit();
}
?>