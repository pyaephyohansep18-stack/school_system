<?php
session_start();
include '../core/db.php';

// Admin ???????????
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../index.php"); exit();
}

// --- 1. DOWNLOAD TEMPLATE SECTION (??????????????) ---
if (isset($_POST['download_template'])) {
    $filename = "student_import_template_" . date('Ymd') . ".csv";
    
    // Send Headers to force download
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    // Create File Pointer
    $output = fopen('php://output', 'w');

    // 1. Column Headers (???????????????????)
    $headers = array(
        'Admission No', 
        'Full Name', 
        'Class Name', 
        'Gender', 
        'DOB (dd/mm/yyyy)', 
        'Parent Name', 
        'Parent Phone', 
        'Student Phone', 
        'Address', 
        'Join Date', 
        'Payment Plan', 
        'Learning Mode'
    );
    fputcsv($output, $headers);

    // 2. Sample Data (????? ?????????? ???????????????)
    $sample_data = array(
        'YMC-001', 
        'Mg Ba', 
        'Grade-10', 
        'Male', 
        '25/12/2005', 
        'U Mya', 
        '0912345678', 
        '0987654321', 
        'Yangon', 
        date('d/m/Y'), 
        'installment', 
        'On-Campus'
    );
    fputcsv($output, $sample_data);

    fclose($output);
    exit(); // Download ??????? Script ??? ???????????
}

// --- 2. IMPORT CSV SECTION ---
if (isset($_POST['import_csv'])) {
    
    if (isset($_FILES['csv_file']) && $_FILES['csv_file']['error'] == 0) {
        
        $fileName = $_FILES['csv_file']['name'];
        $fileTmp = $_FILES['csv_file']['tmp_name'];
        $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        if ($fileExt === 'csv') {
            
            $handle = fopen($fileTmp, "r");
            $row = 0;
            $success = 0;
            $skipped = 0;
            $default_pass = password_hash('123456', PASSWORD_DEFAULT);

            while (($data = fgetcsv($handle, 10000, ",")) !== FALSE) {
                $row++;
                if ($row == 1) continue; // Skip Header

                // Mapping Data
                $admission = $conn->real_escape_string(trim($data[0] ?? ''));
                $name = $conn->real_escape_string(trim($data[1] ?? ''));
                
                if (empty($admission) || empty($name)) { $skipped++; continue; }

                // Duplicate Check
                $check = $conn->query("SELECT id FROM students WHERE admission_no = '$admission'");
                if ($check->num_rows > 0) { $skipped++; continue; }

                // Class Check
                $class_name = trim($data[2] ?? '');
                $class_id = 'NULL'; 
                if (!empty($class_name)) {
                    $class_name_safe = $conn->real_escape_string($class_name);
                    $q = $conn->query("SELECT id FROM classes WHERE class_name = '$class_name_safe' LIMIT 1");
                    if ($res = $q->fetch_assoc()) $class_id = $res['id'];
                }

                $gender = $conn->real_escape_string(trim($data[3] ?? 'Male'));
                
                // DOB
                $dob = 'NULL';
                if (!empty($data[4])) {
                    $d = DateTime::createFromFormat('d/m/Y', $data[4]);
                    if ($d) $dob = "'" . $d->format('Y-m-d') . "'";
                }

                $parent_name = $conn->real_escape_string(trim($data[5] ?? ''));
                $parent_phone = $conn->real_escape_string(trim($data[6] ?? ''));
                $student_phone = $conn->real_escape_string(trim($data[7] ?? ''));
                $address = $conn->real_escape_string(trim($data[8] ?? ''));

                // Join Date
                $join_date = "'" . date('Y-m-d') . "'";
                if (!empty($data[9])) {
                    $jd = DateTime::createFromFormat('d/m/Y', $data[9]);
                    if ($jd) $join_date = "'" . $jd->format('Y-m-d') . "'";
                }

                $payment_plan = strtolower(trim($data[10] ?? 'installment'));
                if (!in_array($payment_plan, ['full', 'installment'])) $payment_plan = 'installment';

                $learning_mode = trim($data[11] ?? 'On-Campus');
                
                $sql = "INSERT INTO students (
                            admission_no, full_name, class_id, gender, dob, 
                            parent_name, parent_phone, student_phone, address, join_date,
                            password, parent_password, status, payment_plan, learning_mode
                        ) VALUES (
                            '$admission', '$name', $class_id, '$gender', $dob,
                            '$parent_name', '$parent_phone', '$student_phone', '$address', $join_date,
                            '$default_pass', '$default_pass', 'active', '$payment_plan', '$learning_mode'
                        )";

                if ($conn->query($sql)) { $success++; } else { $skipped++; }
            }
            fclose($handle);
            $_SESSION['success'] = "Import Complete! Added: $success, Skipped: $skipped";
        } else {
            $_SESSION['error'] = "Invalid File Format! Please upload CSV.";
        }
    } else {
        $_SESSION['error'] = "Please select a CSV file.";
    }
    header("Location: ../students.php"); exit();
}
?>