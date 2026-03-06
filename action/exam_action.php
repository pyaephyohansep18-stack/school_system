<?php
session_start();
include '../core/db.php';

// Enable Error Reporting
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    // --- ၁။ စာမေးပွဲအသစ် ဖန်တီးခြင်း (Add New Exam) ---
    if (isset($_POST['add_exam'])) {
        $name = $_POST['exam_name'];
        $class_id = $_POST['class_id'];
        $date = $_POST['exam_date'];
        $desc = $_POST['description'];

        $stmt = $conn->prepare("INSERT INTO exams (exam_name, class_id, exam_date, description) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("siss", $name, $class_id, $date, $desc);
        $stmt->execute();

        $_SESSION['success'] = "စာမေးပွဲအသစ် ဖန်တီးပြီးပါပြီ။";
        header("Location: ../exams.php");
        exit();
    }

    // --- ၂။ စာမေးပွဲ ဖျက်ခြင်း ---
    if (isset($_GET['delete'])) {
        $id = $_GET['delete'];
        $conn->query("DELETE FROM exams WHERE id = $id");
        $conn->query("DELETE FROM exam_schedules WHERE exam_id = $id");
        $conn->query("DELETE FROM exam_marks WHERE exam_id = $id");
        
        $_SESSION['success'] = "စာမေးပွဲကို ဖျက်လိုက်ပါပြီ။";
        header("Location: ../exams.php");
        exit();
    }

    // --- ၃။ အတန်းလိုက် အချိန်ဇယား သိမ်းခြင်း (Bulk Schedule Save) ---
    if (isset($_POST['bulk_schedule_save'])) {
        $exam_id = $_POST['exam_id'];
        $class_id = $_POST['class_id'];
        $schedules = $_POST['schedules']; 

        $saved_count = 0;

        foreach ($schedules as $item) {
            $subject_id = $item['subject_id'];
            $date = $item['date'];
            $start = $item['start'];
            $end = $item['end'];

            if (!empty($date) && !empty($start) && !empty($end)) {
                $check = $conn->query("SELECT id FROM exam_schedules WHERE exam_id='$exam_id' AND class_id='$class_id' AND subject_id='$subject_id'");
                
                if ($check->num_rows > 0) {
                    $stmt = $conn->prepare("UPDATE exam_schedules SET exam_date=?, start_time=?, end_time=? WHERE exam_id=? AND class_id=? AND subject_id=?");
                    $stmt->bind_param("sssiii", $date, $start, $end, $exam_id, $class_id, $subject_id);
                } else {
                    $stmt = $conn->prepare("INSERT INTO exam_schedules (exam_id, class_id, subject_id, exam_date, start_time, end_time) VALUES (?, ?, ?, ?, ?, ?)");
                    $stmt->bind_param("iiisss", $exam_id, $class_id, $subject_id, $date, $start, $end);
                }
                $stmt->execute();
                $saved_count++;
            }
        }
        $_SESSION['success'] = "အချိန်ဇယား ($saved_count) ခု သိမ်းဆည်းပြီးပါပြီ။";
        header("Location: ../exam_details.php?exam_id=$exam_id");
        exit();
    }

    // --- ၄။ အမှတ်များ အစုလိုက် သိမ်းဆည်းခြင်း (Save Bulk Marks) ---
    // ဒီအပိုင်း မပါရင် အမှတ်ထည့်ပြီး Save နှိပ်လို့ရမှာ မဟုတ်ဘူး
    if (isset($_POST['save_bulk_marks'])) {
        $exam_id = $_POST['exam_id'];
        $subject = $_POST['subject']; // Subject Name
        $marks_array = $_POST['marks']; // Array [student_id => score]

        foreach ($marks_array as $std_id => $score) {
            // အမှတ်က Blank ဖြစ်နေရင် (သို့) မရိုက်ထားရင် ကျော်မယ် (0 ဆိုရင်တော့ သိမ်းမယ်)
            if ($score === '') continue;

            // Backend Grade Calculation (Frontend JS နဲ့ တူအောင်ထားရမယ်)
            $grade = 'F';
            if ($score >= 80) $grade = 'A';
            elseif ($score >= 60) $grade = 'B';
            elseif ($score >= 40) $grade = 'C';
            elseif ($score >= 20) $grade = 'D';

            // Check if exists
            $check = $conn->query("SELECT id FROM exam_marks WHERE exam_id='$exam_id' AND student_id='$std_id' AND subject='$subject'");
            
            if($check->num_rows > 0){
                // Update
                $conn->query("UPDATE exam_marks SET marks_obtained='$score', grade='$grade' WHERE exam_id='$exam_id' AND student_id='$std_id' AND subject='$subject'");
            } else {
                // Insert
                $conn->query("INSERT INTO exam_marks (exam_id, student_id, subject, marks_obtained, grade) VALUES ('$exam_id', '$std_id', '$subject', '$score', '$grade')");
            }
        }

        $_SESSION['success'] = "အမှတ်စာရင်းများ သိမ်းဆည်းပြီးပါပြီ။";
        // User ရောက်နေတဲ့နေရာ (Subject Filter) အတိုင်း ပြန်ပို့ပေးမယ်
        header("Location: " . $_SERVER['HTTP_REFERER']);
        exit();
    }

    // --- ၅။ Schedule တစ်ခုချင်း ဖျက်ခြင်း ---
    if (isset($_GET['delete_schedule'])) {
        $id = $_GET['delete_schedule'];
        $exam_id = $_GET['exam_id'];
        $conn->query("DELETE FROM exam_schedules WHERE id = $id");
        $_SESSION['success'] = "အချိန်ဇယား ဖျက်ပြီးပါပြီ။";
        header("Location: ../exam_details.php?exam_id=$exam_id");
        exit();
    }

} catch (Exception $e) {
    $_SESSION['error'] = "System Error: " . $e->getMessage();
    header("Location: " . $_SERVER['HTTP_REFERER']);
    exit();
}
?>