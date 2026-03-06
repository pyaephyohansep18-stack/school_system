<?php
session_start();
include '../core/db.php';

if (!isset($_SESSION['user_id'])) { header("Location: ../index.php"); exit(); }
$admin_id = $_SESSION['user_id'];

// --- ASSIGN ASSET ---
if (isset($_POST['assign_asset'])) {
    $asset_id = $_POST['asset_id'];
    $target_type = $_POST['target_type']; // 'user' or 'dept'
    $assign_date = $_POST['assign_date'];
    $notes = $_POST['notes'];

    $user_id = null;
    $dept_name = null;

    if ($target_type == 'user') {
        $user_id = $_POST['user_id'];
        $sql_update = "UPDATE assets SET status='In Use', current_holder_id='$user_id', current_department=NULL WHERE id='$asset_id'";
    } else {
        $dept_name = $_POST['department'];
        $sql_update = "UPDATE assets SET status='In Use', current_department='$dept_name', current_holder_id=NULL WHERE id='$asset_id'";
    }

    // 1. Update Asset Status
    $conn->query($sql_update);

    // 2. Insert into History
    $stmt = $conn->prepare("INSERT INTO asset_assignments (asset_id, assigned_to_user_id, assigned_to_dept, assigned_date, notes, assigned_by) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("iisssi", $asset_id, $user_id, $dept_name, $assign_date, $notes, $admin_id);
    
    if ($stmt->execute()) {
        $_SESSION['success'] = "Asset Assigned Successfully!";
    } else {
        $_SESSION['error'] = "Assignment Failed.";
    }
    header("Location: ../asset_details.php?id=$asset_id"); exit();
}

// --- RETURN ASSET ---
if (isset($_POST['return_asset'])) {
    $asset_id = $_POST['asset_id'];
    $return_date = $_POST['return_date'];
    $condition = $_POST['condition']; // Available, Damaged, Maintenance
    $notes = $_POST['return_notes'];

    // 1. Update Asset Table (Clear Holder)
    $conn->query("UPDATE assets SET status='$condition', current_holder_id=NULL, current_department=NULL WHERE id='$asset_id'");

    // 2. Update History (Close the open assignment)
    // Find the latest open assignment for this asset
    $conn->query("UPDATE asset_assignments SET return_date='$return_date', notes=CONCAT(notes, ' | Return Note: ', '$notes') WHERE asset_id='$asset_id' AND return_date IS NULL");

    $_SESSION['success'] = "Asset Returned Successfully!";
    header("Location: ../asset_details.php?id=$asset_id"); exit();
}

// --- DELETE ASSET ---
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $conn->query("DELETE FROM assets WHERE id=$id");
    $_SESSION['success'] = "Asset Deleted.";
    header("Location: ../assets.php"); exit();
}
?>