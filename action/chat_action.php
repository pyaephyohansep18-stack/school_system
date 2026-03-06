<?php
session_start();
include '../core/db.php';
date_default_timezone_set('Asia/Yangon');

if (!isset($_SESSION['user_id'])) exit();

$sender_id = $_SESSION['user_id'];

// --- 1. SEND MESSAGE ---
if (isset($_POST['send_message'])) {
    $message = trim($_POST['message']);
    $chat_id = intval($_POST['receiver_id']); 
    $type = $_POST['chat_type']; 
    $msg_type = 'text';
    $file_path = null;

    if (!empty($_FILES['file']['name'])) {
        $ext = pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION);
        $allowed = ['jpg','jpeg','png','gif','mp3','wav','pdf','doc','docx','xlsx'];
        
        if(in_array(strtolower($ext), $allowed)) {
            $type_map = ['jpg'=>'image','png'=>'image','gif'=>'image','mp3'=>'audio','wav'=>'audio'];
            $msg_type = isset($type_map[$ext]) ? $type_map[$ext] : 'file';
            
            $new_name = uniqid() . "." . $ext;
            $upload_dir = "../assets/uploads/chat/";
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
            
            move_uploaded_file($_FILES['file']['tmp_name'], $upload_dir . $new_name);
            $file_path = "assets/uploads/chat/" . $new_name;
        }
    }

    if ($type == 'group') {
        $stmt = $conn->prepare("INSERT INTO messages (sender_id, group_id, message, file_path, msg_type) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("iisss", $sender_id, $chat_id, $message, $file_path, $msg_type);
    } else {
        $stmt = $conn->prepare("INSERT INTO messages (sender_id, receiver_id, message, file_path, msg_type) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("iisss", $sender_id, $chat_id, $message, $file_path, $msg_type);
    }
    
    if($stmt->execute()){
        // စာပို့ပြီးရင် Typing ကို ချက်ချင်းရပ်မယ်
        $conn->query("DELETE FROM chat_typing WHERE user_id = $sender_id");
        echo "success";
    } else {
        echo "error";
    }
    exit();
}

// --- 2. FETCH MESSAGES (With Seen Logic) ---
if (isset($_POST['fetch_messages'])) {
    $chat_id = intval($_POST['chat_id']);
    $type = $_POST['chat_type'];

    if ($type == 'individual') {
        // ငါဖွင့်ကြည့်လိုက်ရင် ဟိုဘက်ကပို့ထားတဲ့စာတွေကို Read ဖြစ်သွားစေမယ်
        $conn->query("UPDATE messages SET is_read = 1 WHERE sender_id = $chat_id AND receiver_id = $sender_id");

        $stmt = $conn->prepare("SELECT * FROM messages 
                                WHERE (sender_id = ? AND receiver_id = ?) 
                                   OR (sender_id = ? AND receiver_id = ?) 
                                ORDER BY created_at ASC");
        $stmt->bind_param("iiii", $sender_id, $chat_id, $chat_id, $sender_id);
    } else {
        $stmt = $conn->prepare("SELECT m.*, u.full_name, u.avatar 
                                FROM messages m 
                                JOIN users u ON m.sender_id = u.id 
                                WHERE m.group_id = ? 
                                ORDER BY m.created_at ASC");
        $stmt->bind_param("i", $chat_id);
    }

    $stmt->execute();
    $result = $stmt->get_result();
    $output = "";

    while($row = $result->fetch_assoc()) {
        $is_me = ($row['sender_id'] == $sender_id);
        $align = $is_me ? 'end' : 'start';
        $bg = $is_me ? 'bg-primary text-white' : 'bg-dark border border-secondary text-white';
        $time = date('h:i A', strtotime($row['created_at']));
        
        // Status Icon (Sent/Seen) Logic
        $status_icon = "";
        if ($is_me && $type == 'individual') {
            if ($row['is_read'] == 1) {
                // Seen (Double Check or Mini Avatar)
                $status_icon = '<i class="fas fa-check-double text-info ms-1" style="font-size: 0.6rem;" title="Seen"></i>'; 
            } else {
                // Delivered (Check)
                $status_icon = '<i class="fas fa-check-circle text-white-50 ms-1" style="font-size: 0.6rem;" title="Delivered"></i>';
            }
        }

        $sender_info = "";
        if ($type == 'group' && !$is_me) {
            $sender_name = htmlspecialchars($row['full_name']);
            $sender_info = "<small class='d-block text-info mb-1' style='font-size:0.7rem; font-weight:bold;'>$sender_name</small>";
        }

        $content = "";
        if ($row['msg_type'] == 'text') {
            $content = "<p class='mb-0'>".htmlspecialchars($row['message'])."</p>";
        } elseif ($row['msg_type'] == 'image') {
            $content = "<img src='{$row['file_path']}' class='img-fluid rounded' style='max-width:200px; cursor:pointer;' onclick='window.open(this.src)'>";
        } elseif ($row['msg_type'] == 'audio') {
            $content = "<audio controls class='mt-1' style='max-width:200px;'><source src='{$row['file_path']}' type='audio/mpeg'></audio>";
        } else {
            $fname = basename($row['file_path']);
            $content = "<a href='{$row['file_path']}' target='_blank' class='text-info text-decoration-none'><i class='fas fa-file-download me-1'></i> $fname</a>";
        }

        $output .= "
        <div class='d-flex justify-content-$align mb-2 msg-row'>
            <div class='d-flex flex-column align-items-$align' style='max-width: 70%;'>
                <div class='msg-bubble $bg p-3 rounded-3 shadow-sm' style='position: relative; min-width: 80px;'>
                    $sender_info
                    $content
                    <div class='d-flex align-items-center justify-content-end mt-1'>
                        <small class='text-white-50' style='font-size: 0.65rem;'>$time</small>
                        $status_icon
                    </div>
                </div>
            </div>
        </div>";
    }
    echo $output;
    exit();
}

// --- 3. TYPING STATUS (Set & Check) ---
if (isset($_POST['typing_action'])) {
    $chat_id = intval($_POST['chat_id']);
    $type = $_POST['chat_type'];
    $action = $_POST['typing_action']; // 'set' or 'check'

    if ($action == 'set') {
        // Insert or Update typing timestamp
        $conn->query("INSERT INTO chat_typing (user_id, chat_id, chat_type, last_typed) 
                      VALUES ($sender_id, $chat_id, '$type', NOW()) 
                      ON DUPLICATE KEY UPDATE last_typed = NOW()");
    } 
    elseif ($action == 'check') {
        // Check if OTHER person typed in the last 5 seconds
        if ($type == 'individual') {
            $sql = "SELECT * FROM chat_typing 
                    WHERE user_id = $chat_id 
                    AND chat_id = $sender_id 
                    AND last_typed > (NOW() - INTERVAL 5 SECOND)";
        } else {
            // Group typing logic (check anyone except me)
            $sql = "SELECT u.full_name FROM chat_typing t 
                    JOIN users u ON t.user_id = u.id
                    WHERE t.chat_id = $chat_id 
                    AND t.chat_type = 'group' 
                    AND t.user_id != $sender_id
                    AND t.last_typed > (NOW() - INTERVAL 5 SECOND) LIMIT 1";
        }
        
        $res = $conn->query($sql);
        if ($res->num_rows > 0) {
            $row = $res->fetch_assoc();
            echo ($type == 'group') ? $row['full_name'] . " is typing..." : "typing";
        } else {
            echo "no";
        }
    }
    exit();
}
?>