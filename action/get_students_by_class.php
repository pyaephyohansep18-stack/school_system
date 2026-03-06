<?php
include '../core/db.php';

if (isset($_POST['class_id'])) {
    $class_id = intval($_POST['class_id']);
    
    $sql = "SELECT id, full_name, admission_no FROM students WHERE class_id = $class_id AND status = 'active' ORDER BY full_name ASC";
    $result = $conn->query($sql);

    echo '<option value="">-- Select Student --</option>';
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            echo '<option value="'.$row['id'].'">'.$row['full_name'].' ('.$row['admission_no'].')</option>';
        }
    } else {
        echo '<option value="">No students found</option>';
    }
}
?>