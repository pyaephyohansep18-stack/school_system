<?php
session_start();
// Path ??? ???????? (api folder ????????????? ../ ??? ??????????????)
include '../core/db.php'; 

header('Content-Type: application/json');

// Login ??????????? ????????????????
if (!isset($_SESSION['user_id'])) { 
    echo json_encode(['count' => 0, 'alerts' => []]); 
    exit(); 
}

$uid = $_SESSION['user_id'];

// ?? ??????????? ???????? (Count Unread)
$count_sql = "SELECT COUNT(*) as c FROM notifications WHERE user_id = $uid AND is_read = 0";
$count_res = $conn->query($count_sql);
$count = ($count_res) ? $count_res->fetch_assoc()['c'] : 0;

// ?? ????????? Notification ?? ????? ??????????
$query = "SELECT * FROM notifications WHERE user_id = $uid ORDER BY created_at DESC LIMIT 10";
$result = $conn->query($query);

$alerts = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $alerts[] = [
            'id' => $row['id'],
            'title' => htmlspecialchars($row['title']),
            'message' => htmlspecialchars($row['message']),
            'link' => $row['link'],
            'is_read' => $row['is_read'],
            'time' => time_elapsed_string($row['created_at'])
        ];
    }
}

echo json_encode(['count' => $count, 'alerts' => $alerts]);

// ????????????? Function (???? - 2 mins ago)
function time_elapsed_string($datetime, $full = false) {
    $now = new DateTime;
    $ago = new DateTime($datetime);
    $diff = $now->diff($ago);

    $diff->w = floor($diff->d / 7);
    $diff->d -= $diff->w * 7;

    $string = array(
        'y' => 'year', 'm' => 'month', 'w' => 'week',
        'd' => 'day', 'h' => 'hour', 'i' => 'min', 's' => 'sec',
    );
    foreach ($string as $k => &$v) {
        if ($diff->$k) {
            $v = $diff->$k . ' ' . $v . ($diff->$k > 1 ? 's' : '');
        } else {
            unset($string[$k]);
        }
    }

    if (!$full) $string = array_slice($string, 0, 1);
    return $string ? implode(', ', $string) . ' ago' : 'just now';
}
?>