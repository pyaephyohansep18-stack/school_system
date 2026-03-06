<?php
session_start();
include '../core/db.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] != 'admin' && $_SESSION['role'] != 'hr')) {
    header("Location: ../index.php"); exit();
}

if (isset($_GET['promote'])) {
    $id = intval($_GET['promote']);
    $check = $conn->query("SELECT username FROM users WHERE id = $id");
    if ($check->num_rows > 0) {
        $user = $check->fetch_assoc();
        $current_id = $user['username'];
        if (strpos($current_id, 'PRO-') === 0) {
            $new_id = str_replace("PRO-", "YM-", $current_id);
            if ($conn->query("UPDATE users SET username = '$new_id' WHERE id = $id")) {
                $_SESSION['success'] = "Staff Promoted! ID Changed: $current_id -> $new_id";
            } else {
                $_SESSION['error'] = "Promotion Failed: " . $conn->error;
            }
        }
    }
    header("Location: ../users.php"); exit();
}

if (isset($_GET['convert_pt'])) {
    $id = intval($_GET['convert_pt']);
    
    $last_q = $conn->query("SELECT username FROM users WHERE username REGEXP '^(YM|PRO)-[0-9]+$' ORDER BY id DESC LIMIT 1");
    $next_number = 150; 
    if ($last_q->num_rows > 0) {
        $last_username = $last_q->fetch_assoc()['username'];
        if (preg_match('/-(\d+)$/', $last_username, $matches)) {
            $last_num = intval($matches[1]);
            if ($last_num >= 150) {
                $next_number = $last_num + 1;
            }
        }
    }
    $new_ft_id = "PRO-" . str_pad($next_number, 3, "0", STR_PAD_LEFT);

    $sql = "UPDATE users SET username = '$new_ft_id', employment_type = 'Full Time' WHERE id = $id";
    
    if ($conn->query($sql)) {
        $_SESSION['success'] = "Part Time Staff Converted to Full Time ($new_ft_id)";
    } else {
        $_SESSION['error'] = "Conversion Failed: " . $conn->error;
    }
    header("Location: ../users.php"); exit();
}

if (isset($_POST['add_user'])) {
    $username = $_POST['username'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $full_name = $_POST['full_name'];
    $email = !empty($_POST['email']) ? $_POST['email'] : '';
    $phone = !empty($_POST['phone']) ? $_POST['phone'] : '';
    $nrc = !empty($_POST['nrc_no']) ? $_POST['nrc_no'] : '';
    $dob = !empty($_POST['dob']) ? $_POST['dob'] : NULL;
    $address = !empty($_POST['address']) ? $_POST['address'] : '';
    $role = $_POST['role'];
    $dept_id = $_POST['department_id'];
    $desig_id = $_POST['designation_id'];
    $emp_type = $_POST['employment_type'];
    $pay_basis = isset($_POST['pay_basis']) ? $_POST['pay_basis'] : 'Monthly';
    $pay_rate = !empty($_POST['pay_rate']) ? $_POST['pay_rate'] : 0.00;
    $join_date = $_POST['join_date'];
    $leave = 14; 

    $avatar = "assets/img/default_user.png";
    if (isset($_FILES['photo']) && $_FILES['photo']['error'] == 0) {
        $ext = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
        $new_name = "USER_" . time() . "." . $ext;
        if(move_uploaded_file($_FILES['photo']['tmp_name'], "../assets/uploads/users/" . $new_name)){
            $avatar = "assets/uploads/users/" . $new_name;
        }
    }

    $sql = "INSERT INTO users (
                username, password, full_name, email, phone, nrc_no, dob, address, 
                role, department_id, designation_id, employment_type, pay_basis, pay_rate, 
                join_date, leave_balance, avatar, status
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active')";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sssssssssiissdsis", 
        $username, $password, $full_name, $email, $phone, $nrc, $dob, $address,
        $role, $dept_id, $desig_id, $emp_type, $pay_basis, $pay_rate, 
        $join_date, $leave, $avatar
    );
    
    if ($stmt->execute()) {
        $_SESSION['success'] = "New Staff ($username) added successfully!";
    } else {
        $_SESSION['error'] = "Error: " . $stmt->error;
    }
    header("Location: ../users.php"); exit();
}

if (isset($_POST['update_user'])) {
    $id = $_POST['user_id'];
    $full_name = $_POST['full_name'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $nrc = $_POST['nrc_no'];
    $dob = !empty($_POST['dob']) ? $_POST['dob'] : NULL;
    $address = $_POST['address'];
    $role = $_POST['role'];
    $dept_id = $_POST['department_id'];
    $desig_id = $_POST['designation_id'];
    $pay_rate = $_POST['pay_rate'];
    
    $pass_sql = "";
    if (!empty($_POST['password'])) {
        $hashed = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $pass_sql = ", password='$hashed'";
    }

    $photo_sql = "";
    if (isset($_FILES['photo']) && $_FILES['photo']['error'] == 0) {
        $ext = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
        $new_name = "USER_" . time() . "." . $ext;
        if(move_uploaded_file($_FILES['photo']['tmp_name'], "../assets/uploads/users/" . $new_name)){
            $photo_sql = ", avatar='assets/uploads/users/$new_name'";
        }
    }

    $sql = "UPDATE users SET 
            full_name=?, email=?, phone=?, nrc_no=?, dob=?, address=?,
            role=?, department_id=?, designation_id=?, pay_rate=?
            $pass_sql $photo_sql 
            WHERE id=?";
            
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sssssssiidi", 
        $full_name, $email, $phone, $nrc, $dob, $address, 
        $role, $dept_id, $desig_id, $pay_rate, $id
    );

    if ($stmt->execute()) {
        $_SESSION['success'] = "Employee profile updated!";
    } else {
        $_SESSION['error'] = "Update failed: " . $conn->error;
    }
    header("Location: ../users.php"); exit();
}

if (isset($_GET['toggle_status'])) {
    $id = intval($_GET['toggle_status']);
    if($id != $_SESSION['user_id']) { 
        $check = $conn->query("SELECT status FROM users WHERE id=$id");
        $row = $check->fetch_assoc();
        $new_status = ($row['status'] == 'active') ? 'inactive' : 'active';
        
        $conn->query("UPDATE users SET status='$new_status' WHERE id=$id");
        $_SESSION['success'] = "User status changed to $new_status.";
    } else {
        $_SESSION['error'] = "You cannot deactivate yourself!";
    }
    header("Location: ../users.php"); exit();
}
?>