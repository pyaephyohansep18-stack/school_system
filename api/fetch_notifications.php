<?php
session_start();
include '../core/db.php';

// Set Header to JSON
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['count' => 0, 'messages' => []]);
    exit();
}

$user_id = $_SESSION['user_id'];

// 1. Unread Message Count (စာမဖတ်ရသေးသော အရေအတွက်)
$count_sql = "SELECT COUNT(*) as unread FROM messages WHERE receiver_id = ? AND is_read = 0";
$stmt = $conn->prepare($count_sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$count_res = $stmt->get_result()->fetch_assoc();
$unread_count = $count_res['unread'];

// 2. Latest 5 Unread Messages (Dropdown မှာပြဖို့ နောက်ဆုံး ၅ စောင်)
$msg_sql = "SELECT m.id, m.message, m.created_at, u.full_name, u.avatar 
            FROM messages m 
            JOIN users u ON m.sender_id = u.id 
            WHERE m.receiver_id = ? AND m.is_read = 0 
            ORDER BY m.created_at DESC LIMIT 5";
$stmt = $conn->prepare($msg_sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$messages = [];
while ($row = $result->fetch_assoc()) {
    // Time Ago Logic (e.g. 5 mins ago)
    $time_ago = humanTiming(strtotime($row['created_at']));
    
    $messages[] = [
        'sender' => $row['full_name'],
        'avatar' => !empty($row['avatar']) ? $row['avatar'] : 'assets/img/default_user.png',
        'message' => mb_strimwidth($row['message'], 0, 30, "..."), // စာရှည်ရင် ဖြတ်မယ်
        'time' => $time_ago
    ];
}

echo json_encode([
    'count' => $unread_count, 
    'messages' => $messages
]);

// Helper Function for Time
function humanTiming ($time) {
    $time = time() - $time; 
    $tokens = array (
        31536000 => 'yr',
        2592000 => 'mo',
        604800 => 'wk',
        86400 => 'day',
        3600 => 'hr',
        60 => 'min',
        1 => 'sec'
    );
    foreach ($tokens as $unit => $text) {
        if ($time < $unit) continue;
        $numberOfUnits = floor($time / $unit);
        return $numberOfUnits.' '.$text.(($numberOfUnits>1)?'s':'').' ago';
    }
    return 'Just now';
}
?>