<?php
session_start();
include '../core/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../index.php"); exit();
}

// --- 1. FILTERS ---
$search_query = isset($_GET['search']) ? trim($_GET['search']) : '';
$class_filter = isset($_GET['class_id']) ? $_GET['class_id'] : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'active';
$bus_filter   = isset($_GET['bus_id']) ? $_GET['bus_id'] : '';

$where_sql = "WHERE 1=1";

if (!empty($search_query)) {
    // Student Phone ကိုပါ Search မှာ ထည့်ရှာပေးထားပါတယ်
    $where_sql .= " AND (s.full_name LIKE '%$search_query%' OR s.admission_no LIKE '%$search_query%' OR s.parent_phone LIKE '%$search_query%' OR s.student_phone LIKE '%$search_query%')";
}
if (!empty($class_filter)) {
    $where_sql .= " AND s.class_id = '$class_filter'";
}
if (!empty($status_filter) && $status_filter != 'all') {
    $where_sql .= " AND s.status = '$status_filter'";
}
if (!empty($bus_filter)) {
    $where_sql .= " AND s.bus_id = '$bus_filter'";
}

// Fetch Data (student_phone ပါ ဆွဲထုတ်ထားပါတယ်)
$sql = "SELECT s.admission_no, s.full_name, c.class_name, s.gender, s.student_phone, 
               s.parent_name, s.parent_phone, s.address, s.dob, s.join_date
        FROM students s 
        LEFT JOIN classes c ON s.class_id = c.id 
        $where_sql
        ORDER BY s.admission_no ASC";

$result = $conn->query($sql);

// --- GENERATE CSV ---
$filename = "student_list_" . date('Y-m-d') . ".csv";

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=' . $filename);

$output = fopen('php://output', 'w');

// Header (Student Phone ထပ်ဖြည့်ထားပါတယ်)
fputcsv($output, array('Admission No', 'Full Name', 'Class Name', 'Gender', 'Student Phone', 'Parent Name', 'Parent Phone', 'Address', 'DOB', 'Join Date'));

if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        fputcsv($output, array(
            $row['admission_no'],
            $row['full_name'],
            $row['class_name'], 
            $row['gender'],
            $row['student_phone'], // Added Here
            $row['parent_name'],
            $row['parent_phone'],
            $row['address'],
            $row['dob'],
            $row['join_date']
        ));
    }
}

fclose($output);
exit();
?>