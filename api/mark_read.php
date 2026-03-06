<?php
session_start();
include '../core/db.php';

if (isset($_POST['id'])) {
    $id = intval($_POST['id']);
    $conn->query("UPDATE notifications SET is_read = 1 WHERE id = $id");
} elseif (isset($_POST['mark_all'])) {
    $uid = $_SESSION['user_id'];
    $conn->query("UPDATE notifications SET is_read = 1 WHERE user_id = $uid");
}
?>