<?php
session_start();
include '../core/db.php';

if (isset($_POST['update_settings'])) {
    // 1. Basic Info
    $name = $_POST['school_name'];
    $phone = $_POST['school_phone'];
    $email = $_POST['school_email'];
    $address = $_POST['school_address'];
    $session = $_POST['current_session'];
    
    // 2. Geofencing Info
    $lat = $_POST['school_lat'];
    $lng = $_POST['school_lng'];
    $radius = $_POST['allowed_radius'];

    // 3. Time & Fine Settings (NEW)
    $start = $_POST['start_time'];
    $buffer = $_POST['late_buffer_min'];
    $deadline = $_POST['check_in_deadline'];
    $checkout = $_POST['check_out_open'];
    $late_fine = $_POST['late_fine']; // ဒဏ်ကြေးငွေ

    // 4. Logo Handling
    $logo_path = $_POST['old_logo'];
    if (isset($_FILES['school_logo']) && $_FILES['school_logo']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        $filename = $_FILES['school_logo']['name'];
        $ext = pathinfo($filename, PATHINFO_EXTENSION);

        if (in_array(strtolower($ext), $allowed)) {
            if (!empty($logo_path) && file_exists("../" . $logo_path) && $logo_path != 'assets/img/logo.png') {
                unlink("../" . $logo_path);
            }
            $new_filename = "logo_" . time() . "_" . rand(100,999) . "." . $ext;
            $upload_dir = "../assets/img/";
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
            
            if (move_uploaded_file($_FILES['school_logo']['tmp_name'], $upload_dir . $new_filename)) {
                $logo_path = "assets/img/" . $new_filename;
            }
        }
    }

    // 5. Update Database
    $sql = "UPDATE settings SET 
            school_name=?, school_phone=?, school_email=?, school_address=?, current_session=?, school_logo=?, 
            school_lat=?, school_lng=?, allowed_radius=?,
            start_time=?, late_buffer_min=?, check_in_deadline=?, check_out_open=?,
            late_fine=? 
            WHERE id=1";

    $stmt = $conn->prepare($sql);
    
    // Total 14 params: ssssssssisissi
    $stmt->bind_param(
        "ssssssssisissi", 
        $name, $phone, $email, $address, $session, $logo_path, 
        $lat, $lng, $radius, 
        $start, $buffer, $deadline, $checkout,
        $late_fine
    );

    if ($stmt->execute()) {
        $_SESSION['success'] = "Settings & Rules Updated Successfully!";
    } else {
        $_SESSION['error'] = "Error updating settings: " . $conn->error;
    }
    
    header("Location: ../settings.php");
    exit();
}
?>