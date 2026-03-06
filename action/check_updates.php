<?php
include '../core/db.php';

if(isset($_GET['type']) && $_GET['type'] == 'post') {
    $current_id = intval($_GET['current_id']);
    
    $check = $conn->query("SELECT MAX(id) as max_id FROM newsfeed");
    $row = $check->fetch_assoc();
    $db_max_id = $row['max_id'] ?? 0;
    
    $response = ['new_posts' => false];
    
    if($db_max_id > $current_id) {
        $response['new_posts'] = true;
    }
    
    header('Content-Type: application/json');
    echo json_encode($response);
}
?>