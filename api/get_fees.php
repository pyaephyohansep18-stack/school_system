<?php
include '../core/db.php';
header('Content-Type: application/json');

if (isset($_POST['class_id'])) {
    $class_id = $_POST['class_id'];
    
    // 1. Get Class Info
    $q = $conn->query("SELECT class_name, academic_year FROM classes WHERE id = '$class_id'");
    
    if($q->num_rows > 0){
        $class_data = $q->fetch_assoc();
        $name = $class_data['class_name']; // 'University Foundation Program ' (with space)
        $year = $class_data['academic_year'];

        // 2. Get Fees Structure using TRIM() to ignore spaces
        // TRIM(class_level) = TRIM(?) will match 'Name ' with 'Name'
        $sql = "SELECT * FROM fee_structures 
                WHERE TRIM(class_level) = TRIM(?) 
                AND academic_year = ?";
                
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $name, $year);
        $stmt->execute();
        $result = $stmt->get_result();

        $fees = [];
        while($row = $result->fetch_assoc()) {
            $fees[] = $row;
        }
        
        echo json_encode($fees);
    } else {
        echo json_encode([]);
    }
}
?>