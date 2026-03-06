<?php
session_start();
include '../core/db.php';

if (!isset($_SESSION['user_id'])) { header("Location: ../index.php"); exit(); }

// --- HELPER: Create Folder & Upload Image ---
function uploadFile($file, $folder_name, $prefix) {
    $target_dir = "../assets/uploads/" . $folder_name . "/";
    
    // Folder မရှိရင် ဆောက်ပေးမည်
    if (!file_exists($target_dir)) {
        mkdir($target_dir, 0777, true);
    }

    if (!empty($file['name'])) {
        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $new_name = $prefix . "_" . time() . "." . $ext;
        if(move_uploaded_file($file['tmp_name'], $target_dir . $new_name)) {
            return "assets/uploads/" . $folder_name . "/" . $new_name;
        }
    }
    return "";
}

// --- 1. ADD NEW VEHICLE ---
if (isset($_POST['add_vehicle'])) {
    $plate = $_POST['license_plate'];
    $model = $_POST['vehicle_model'];
    $type = $_POST['vehicle_type']; 
    $owner = $_POST['ownership'];   
    $rental = isset($_POST['rental_name']) ? $_POST['rental_name'] : ''; 
    $driver = $_POST['driver_id'];
    $capacity = $_POST['seat_capacity'];
    $route_name = isset($_POST['route_name']) ? $_POST['route_name'] : 'Unassigned';
    
    // Photo Upload (transport folder ထဲထည့်မည်)
    $photo_path = uploadFile($_FILES['vehicle_photo'], "transport", "CAR");
    if(empty($photo_path)) $photo_path = "assets/img/default_bus.png";

    // Bus Number ကို Auto ထုတ်ပေးမည် (V-123)
    $code = "V-" . rand(100,999);

    $stmt = $conn->prepare("INSERT INTO school_buses (bus_number, vehicle_model, vehicle_type, ownership, rental_name, driver_id, seat_capacity, vehicle_photo, license_plate, route_name) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssssiisss", $code, $model, $type, $owner, $rental, $driver, $capacity, $photo_path, $plate, $route_name);

    if ($stmt->execute()) {
        $_SESSION['success'] = "Vehicle Added Successfully!";
    } else {
        $_SESSION['error'] = "Error adding vehicle: " . $conn->error;
    }
    header("Location: ../transport.php?tab=fleet"); exit();
}

// --- UPDATE VEHICLE ---
if (isset($_POST['update_vehicle'])) {
    $id = $_POST['vehicle_id'];
    $plate = $_POST['license_plate'];
    $model = $_POST['vehicle_model'];
    $type = $_POST['vehicle_type']; 
    $owner = $_POST['ownership'];   
    $rental = ($owner == 'Rental') ? $_POST['rental_name'] : ''; 
    $driver = $_POST['driver_id'];
    $capacity = $_POST['seat_capacity'];
    $route_name = $_POST['route_name'];

    $stmt = $conn->prepare("UPDATE school_buses SET license_plate=?, vehicle_model=?, vehicle_type=?, ownership=?, rental_name=?, driver_id=?, seat_capacity=?, route_name=? WHERE id=?");
    $stmt->bind_param("sssssiisi", $plate, $model, $type, $owner, $rental, $driver, $capacity, $route_name, $id);

    if ($stmt->execute()) {
        $_SESSION['success'] = "Vehicle Updated Successfully!";
    } else {
        $_SESSION['error'] = "Error updating vehicle.";
    }
    header("Location: ../transport.php?tab=fleet"); exit();
}

// --- 2. ADD FUEL LOG ---
if (isset($_POST['add_fuel'])) {
    $vid = $_POST['vehicle_id'];
    $uid = $_SESSION['user_id']; // Database ထဲက filled_by အတွက်
    $fuel_type = $_POST['fuel_type']; 
    $liters = $_POST['liters'];
    $price = $_POST['price_per_liter']; 
    $cost = $_POST['cost']; 
    $odo = $_POST['odometer']; // Database ထဲက odometer_reading အတွက်
    $station = $_POST['station_name'];
    $date = $_POST['fill_date'] . ' ' . date('H:i:s');

    // Receipt Upload (receipts folder ထဲထည့်မည်)
    $receipt_path = uploadFile($_FILES['receipt'], "receipts", "FUEL");

    $stmt = $conn->prepare("INSERT INTO vehicle_fuel_logs (vehicle_id, fuel_type, filled_by, fill_date, liters, price_per_liter, cost, odometer_reading, station_name, receipt_photo) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("isisdddiss", $vid, $fuel_type, $uid, $date, $liters, $price, $cost, $odo, $station, $receipt_path);

    if ($stmt->execute()) {
        $_SESSION['success'] = "Fuel Record Saved!";
    } else {
        $_SESSION['error'] = "Error saving fuel record: " . $conn->error;
    }
    header("Location: ../transport.php?tab=fuel"); exit();
}

// --- 3. DELETE VEHICLE ---
if (isset($_GET['delete_vehicle'])) {
    $id = $_GET['delete_vehicle'];
    // ဆက်စပ်နေတဲ့မှတ်တမ်းတွေပါ ဖျက်မည်
    $conn->query("DELETE FROM vehicle_fuel_logs WHERE vehicle_id=$id");
    $conn->query("DELETE FROM vehicle_maintenance WHERE vehicle_id=$id");
    
    // ယာဉ်ကိုဖျက်မည်
    $conn->query("DELETE FROM school_buses WHERE id=$id");
    $_SESSION['success'] = "Vehicle Removed.";
    header("Location: ../transport.php?tab=fleet"); exit();
}

// --- 4. ADD MAINTENANCE LOG ---
if (isset($_POST['add_maintenance'])) {
    $vid = $_POST['vehicle_id'];
    $s_date = $_POST['service_date'];
    $s_type = $_POST['service_type'];
    $workshop = $_POST['workshop_name'];
    $cost = $_POST['cost'];
    $desc = $_POST['description'];

    // Receipt Upload
    $receipt_path = uploadFile($_FILES['receipt'], "receipts", "SERVICE");

    $stmt = $conn->prepare("INSERT INTO vehicle_maintenance (vehicle_id, service_date, service_type, workshop_name, cost, description, receipt_photo) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("isssiss", $vid, $s_date, $s_type, $workshop, $cost, $desc, $receipt_path);

    if ($stmt->execute()) {
        $_SESSION['success'] = "Maintenance Record Added!";
    } else {
        $_SESSION['error'] = "Error saving maintenance record.";
    }
    header("Location: ../transport.php?tab=maintenance"); exit();
}
?>