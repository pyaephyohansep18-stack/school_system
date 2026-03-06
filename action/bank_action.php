<?php
session_start();
include '../core/db.php';

if (!isset($_SESSION['user_id'])) { header("Location: ../index.php"); exit(); }

// --- ADD NEW BANK ---
if (isset($_POST['add_bank'])) {
    $bank_name = $_POST['bank_name'];
    $acc_name  = $_POST['account_name'];
    $acc_num   = $_POST['account_number'];
    $rm_name   = $_POST['rm_name'];
    $rm_phone  = $_POST['rm_phone'];
    
    // Image Upload
    $logo_path = '';
    if (isset($_FILES['bank_logo']) && $_FILES['bank_logo']['error'] == 0) {
        $target_dir = "../assets/uploads/";
        if (!file_exists($target_dir)) { mkdir($target_dir, 0777, true); }
        
        $file_ext = strtolower(pathinfo($_FILES["bank_logo"]["name"], PATHINFO_EXTENSION));
        $new_name = "bank_" . time() . "." . $file_ext;
        $target_file = $target_dir . $new_name;
        
        if (move_uploaded_file($_FILES["bank_logo"]["tmp_name"], $target_file)) {
            $logo_path = "assets/uploads/" . $new_name; // Path to save in DB
        }
    }

    $stmt = $conn->prepare("INSERT INTO bank_info (bank_name, account_name, account_number, bank_logo, rm_name, rm_phone) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssss", $bank_name, $acc_name, $acc_num, $logo_path, $rm_name, $rm_phone);
    
    if ($stmt->execute()) {
        $_SESSION['success'] = "New bank account added successfully!";
    } else {
        $_SESSION['error'] = "Error adding bank info.";
    }
    header("Location: ../bank_info.php"); exit();
}

// --- DELETE BANK ---
if (isset($_GET['delete_id'])) {
    $id = intval($_GET['delete_id']);
    
    // Delete image file first (Optional clean up)
    $res = $conn->query("SELECT bank_logo FROM bank_info WHERE id = $id");
    if($row = $res->fetch_assoc()) {
        if(!empty($row['bank_logo']) && file_exists("../" . $row['bank_logo'])) {
            unlink("../" . $row['bank_logo']);
        }
    }

    $conn->query("DELETE FROM bank_info WHERE id = $id");
    $_SESSION['success'] = "Bank info deleted.";
    header("Location: ../bank_info.php"); exit();
}
?>