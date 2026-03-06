<?php
session_start();
include '../core/db.php';

// ==========================================
// 1. CREATE VOLUME
// ==========================================
if(isset($_POST['create_volume'])) {
    $name = trim($_POST['volume_name']);
    $desc = trim($_POST['description']);
    $by = $_SESSION['user_id'];
    
    $stmt = $conn->prepare("INSERT INTO drive_volumes (volume_name, description, created_by) VALUES (?, ?, ?)");
    $stmt->bind_param("ssi", $name, $desc, $by);
    
    if($stmt->execute()) {
        $_SESSION['success'] = "New Volume Created!";
    } else {
        $_SESSION['error'] = "Error creating volume.";
    }
    header("Location: ../video_drive.php");
    exit();
}

// ==========================================
// 2. CREATE FOLDER
// ==========================================
if(isset($_POST['create_folder'])) {
    $vol_id = $_POST['volume_id'];
    $name = trim($_POST['folder_name']);
    
    $stmt = $conn->prepare("INSERT INTO drive_folders (volume_id, folder_name) VALUES (?, ?)");
    $stmt->bind_param("is", $vol_id, $name);
    
    if($stmt->execute()) {
        $_SESSION['success'] = "Folder Created!";
    }
    header("Location: ../video_drive.php?volume_id=".$vol_id);
    exit();
}

// ==========================================
// 3. UPLOAD FILE
// ==========================================
if(isset($_POST['upload_file'])) {
    $vol_id = $_POST['volume_id'];
    $folder_id = !empty($_POST['folder_id']) ? $_POST['folder_id'] : NULL;
    $by = $_SESSION['user_id'];
    
    if(isset($_FILES['drive_file']) && $_FILES['drive_file']['error'] == 0) {
        $file = $_FILES['drive_file'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $filename = time() . '_' . preg_replace("/[^a-zA-Z0-9.]/", "_", $file['name']);
        
        $type_map = [
            'mp4'=>'video', 'mkv'=>'video', 'avi'=>'video', 'mov'=>'video', 'webm'=>'video',
            'jpg'=>'image', 'jpeg'=>'image', 'png'=>'image', 'gif'=>'image', 'webp'=>'image',
            'pdf'=>'file', 'doc'=>'file', 'docx'=>'file', 'xls'=>'file', 'xlsx'=>'file', 'ppt'=>'file', 'pptx'=>'file', 'txt'=>'file', 'zip'=>'file', 'rar'=>'file'
        ];
        $file_type = isset($type_map[$ext]) ? $type_map[$ext] : 'file';

        $bytes = $file['size'];
        if ($bytes >= 1073741824) { $size = number_format($bytes / 1073741824, 2) . ' GB'; }
        elseif ($bytes >= 1048576) { $size = number_format($bytes / 1048576, 2) . ' MB'; }
        else { $size = number_format($bytes / 1024, 2) . ' KB'; }

        $upload_dir = "../assets/uploads/drive/";
        if(!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
        
        $target = $upload_dir . $filename;
        
        if(move_uploaded_file($file['tmp_name'], $target)) {
            $db_path = "assets/uploads/drive/" . $filename;
            
            if($folder_id) {
                $stmt = $conn->prepare("INSERT INTO drive_files (volume_id, folder_id, file_name, file_path, file_size, file_type, uploaded_by) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("iissssi", $vol_id, $folder_id, $file['name'], $db_path, $size, $file_type, $by);
            } else {
                $stmt = $conn->prepare("INSERT INTO drive_files (volume_id, file_name, file_path, file_size, file_type, uploaded_by) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("issssi", $vol_id, $file['name'], $db_path, $size, $file_type, $by);
            }
            
            if($stmt->execute()) {
                $_SESSION['success'] = "File Uploaded Successfully!";
            } else {
                $_SESSION['error'] = "Database Error: " . $conn->error;
            }
        } else {
            $_SESSION['error'] = "Failed to move uploaded file.";
        }
    }
    header("Location: ../video_drive.php?volume_id=".$vol_id."&folder_id=".$folder_id);
    exit();
}

// ==========================================
// 4. ASSIGN PERMISSIONS (FIXED)
// ==========================================
if(isset($_POST['assign_permission'])) {
    $vol_id = $_POST['volume_id'];
    $access_type = $_POST['access_type']; 
    $target_ids = isset($_POST['target_ids']) ? $_POST['target_ids'] : []; 
    $scope = $_POST['permission_scope']; 
    
    $access_duration = $_POST['access_duration']; 
    $expiry_date = ($access_duration == 'limited' && !empty($_POST['expiry_date'])) ? $_POST['expiry_date'] : NULL;
    $selected_folders = isset($_POST['folder_ids']) ? $_POST['folder_ids'] : [];

    if(!empty($target_ids)) {
        foreach($target_ids as $tid) {
            // A. Root Volume Access
            $check = $conn->query("SELECT id FROM drive_permissions WHERE volume_id=$vol_id AND access_type='$access_type' AND target_id=$tid AND folder_id=0");
            
            if($check->num_rows == 0) {
                $stmt = $conn->prepare("INSERT INTO drive_permissions (volume_id, access_type, target_id, folder_id, permission_scope, expiry_date) VALUES (?, ?, ?, 0, ?, ?)");
                $stmt->bind_param("isiis", $vol_id, $access_type, $tid, $scope, $expiry_date);
                $stmt->execute();
            } else {
                $stmt = $conn->prepare("UPDATE drive_permissions SET permission_scope=?, expiry_date=? WHERE volume_id=? AND access_type=? AND target_id=? AND folder_id=0");
                $stmt->bind_param("isiis", $scope, $expiry_date, $vol_id, $access_type, $tid);
                $stmt->execute();
            }

            // B. Folder Access (FIXED BIND PARAM HERE)
            if($scope == 0 && !empty($selected_folders)) {
                foreach($selected_folders as $fid) {
                    $chk_f = $conn->query("SELECT id FROM drive_permissions WHERE volume_id=$vol_id AND folder_id=$fid AND access_type='$access_type' AND target_id=$tid");
                    if($chk_f->num_rows == 0) {
                        $stmt = $conn->prepare("INSERT INTO drive_permissions (volume_id, folder_id, access_type, target_id, permission_scope, expiry_date) VALUES (?, ?, ?, ?, 0, ?)");
                        // FIX: "iisis" (5 variables)
                        $stmt->bind_param("iisis", $vol_id, $fid, $access_type, $tid, $expiry_date);
                        $stmt->execute();
                    } else {
                        $stmt = $conn->prepare("UPDATE drive_permissions SET expiry_date=? WHERE volume_id=? AND folder_id=? AND access_type=? AND target_id=?");
                        // FIX: "siisi" (5 variables)
                        $stmt->bind_param("siisi", $expiry_date, $vol_id, $fid, $access_type, $tid);
                        $stmt->execute();
                    }
                }
            }
        }
        $_SESSION['success'] = "Permissions Updated Successfully!";
    } else {
        $_SESSION['error'] = "Please select at least one Class or Student.";
    }
    
    header("Location: ../video_drive.php?volume_id=".$vol_id);
    exit();
}

// ... (Delete Code များကို အရင်အတိုင်းထားပါ - အောက်တွင် အတိုချုံးထည့်ပေးထားသည်) ...
if(isset($_GET['delete_perm'])) {
    $id = intval($_GET['delete_perm']); $vol = intval($_GET['vol']);
    $perm = $conn->query("SELECT * FROM drive_permissions WHERE id=$id")->fetch_assoc();
    if($perm) {
        if($perm['folder_id'] == 0) $conn->query("DELETE FROM drive_permissions WHERE volume_id={$perm['volume_id']} AND access_type='{$perm['access_type']}' AND target_id={$perm['target_id']}");
        else $conn->query("DELETE FROM drive_permissions WHERE id=$id");
    }
    header("Location: ../video_drive.php?volume_id=".$vol); exit();
}
if(isset($_GET['delete_file'])) {
    $id = intval($_GET['delete_file']); $vol = intval($_GET['vol']); $folder = isset($_GET['folder']) ? intval($_GET['folder']) : 0;
    $file = $conn->query("SELECT file_path FROM drive_files WHERE id=$id")->fetch_assoc();
    if($file && file_exists("../" . $file['file_path'])) unlink("../" . $file['file_path']);
    $conn->query("DELETE FROM drive_files WHERE id=$id");
    header("Location: ../video_drive.php?volume_id=".$vol."&folder_id=".$folder); exit();
}
if(isset($_GET['delete_folder'])) {
    $id = intval($_GET['delete_folder']); $vol = intval($_GET['vol']);
    $files = $conn->query("SELECT file_path FROM drive_files WHERE folder_id=$id");
    while($f = $files->fetch_assoc()) { if(file_exists("../" . $f['file_path'])) unlink("../" . $f['file_path']); }
    $conn->query("DELETE FROM drive_folders WHERE id=$id"); $conn->query("DELETE FROM drive_permissions WHERE folder_id=$id");
    header("Location: ../video_drive.php?volume_id=".$vol); exit();
}
if(isset($_GET['delete_vol'])) {
    $id = intval($_GET['delete_vol']);
    $files = $conn->query("SELECT file_path FROM drive_files WHERE volume_id=$id");
    while($f = $files->fetch_assoc()) { if(file_exists("../" . $f['file_path'])) unlink("../" . $f['file_path']); }
    $conn->query("DELETE FROM drive_volumes WHERE id=$id"); $conn->query("DELETE FROM drive_folders WHERE volume_id=$id");
    $conn->query("DELETE FROM drive_files WHERE volume_id=$id"); $conn->query("DELETE FROM drive_permissions WHERE volume_id=$id");
    header("Location: ../video_drive.php"); exit();
}
?>