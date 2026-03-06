<?php
include '../core/db.php';
header('Content-Type: application/json');

if (isset($_GET['class_id'])) {
    $class_id = $_GET['class_id'];
    $sql = "SELECT id, full_name, admission_no FROM students WHERE class_id = $class_id ORDER BY full_name ASC";
    $result = $conn->query($sql);
    
    $students = [];
    while($row = $result->fetch_assoc()) {
        $students[] = $row;
    }
    echo json_encode($students);
} else {
    echo json_encode([]);
}
?>