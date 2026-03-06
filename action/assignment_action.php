<?php
session_start();
include '../core/db.php';

// Login မဝင်ထားရင် အလုပ်မလုပ်ပါ
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

// Folder မရှိရင် အလိုအလျောက် ဆောက်ပေးမည့် Function
if (!file_exists('../uploads/assignments')) {
    mkdir('../uploads/assignments', 0777, true);
}

// ---------------------------------------------------------
// 1. CREATE ASSIGNMENT (Academic Team Only)
// ---------------------------------------------------------
if (isset($_POST['create_assignment'])) {
    // Permission Check
    if ($role == 'student') {
        $_SESSION['error'] = "Unauthorized access.";
        header("Location: ../index.php"); exit();
    }

    $title = $_POST['title'];
    $class_id = $_POST['class_id'];
    $due_date = $_POST['due_date'];
    $description = $_POST['description'];
    
    // File Upload handling (Optional Attachment)
    $file_path = NULL;
    if (!empty($_FILES['attachment']['name'])) {
        $file_name = time() . '_' . basename($_FILES['attachment']['name']);
        $target = '../uploads/assignments/' . $file_name;
        if (move_uploaded_file($_FILES['attachment']['tmp_name'], $target)) {
            $file_path = 'uploads/assignments/' . $file_name;
        }
    }

    $stmt = $conn->prepare("INSERT INTO assignments (title, class_id, due_date, description, teacher_id, file_path) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sissss", $title, $class_id, $due_date, $description, $user_id, $file_path);
    
    if ($stmt->execute()) {
        $_SESSION['success'] = "New assignment published successfully!";
    } else {
        $_SESSION['error'] = "Error posting assignment.";
    }
    
    // ပြန်သွားမယ့်နေရာ (Teacher Portal သို့မဟုတ် Admin Assignment Page)
    if($role == 'teacher') {
        header("Location: ../teacher_portal.php?tab=academic");
    } else {
        header("Location: ../assignments.php");
    }
    exit();
}

// ---------------------------------------------------------
// 2. STUDENT SUBMISSION (Student Only)
// ---------------------------------------------------------
if (isset($_POST['submit_assignment'])) {
    if ($role != 'student') {
        $_SESSION['error'] = "Only students can submit assignments.";
        header("Location: ../index.php"); exit();
    }

    $assignment_id = $_POST['assignment_id'];
    
    if (!empty($_FILES['answer_file']['name'])) {
        // ဖိုင်နာမည်ကို Student ID နဲ့ တွဲပေးလိုက်တယ် (Unique ဖြစ်အောင်)
        $file_name = 'SUB_' . $user_id . '_' . time() . '_' . basename($_FILES['answer_file']['name']);
        $target = '../uploads/assignments/' . $file_name;
        
        if (move_uploaded_file($_FILES['answer_file']['tmp_name'], $target)) {
            $db_path = 'uploads/assignments/' . $file_name;
            
            // အရင်တင်ဖူးလား စစ်မယ် (Update or Insert)
            $check = $conn->query("SELECT id FROM assignment_submissions WHERE assignment_id='$assignment_id' AND student_id='$user_id'");
            
            if ($check->num_rows > 0) {
                // ရှိပြီးသားဆိုရင် ဖိုင်အသစ်နဲ့ အစားထိုးမယ် (Re-submit)
                $stmt = $conn->prepare("UPDATE assignment_submissions SET file_path=?, status='Submitted', submitted_at=NOW() WHERE assignment_id=? AND student_id=?");
                $stmt->bind_param("sii", $db_path, $assignment_id, $user_id);
            } else {
                // မရှိသေးရင် အသစ်ထည့်မယ်
                $stmt = $conn->prepare("INSERT INTO assignment_submissions (assignment_id, student_id, file_path, status) VALUES (?, ?, ?, 'Submitted')");
                $stmt->bind_param("iis", $assignment_id, $user_id, $db_path);
            }
            
            if ($stmt->execute()) {
                $_SESSION['success'] = "Assignment submitted successfully!";
            } else {
                $_SESSION['error'] = "Database error.";
            }
        } else {
            $_SESSION['error'] = "File upload failed.";
        }
    } else {
        $_SESSION['error'] = "Please select a file to upload.";
    }
    
    header("Location: ../student_portal.php?tab=assignments");
    exit();
}

// ---------------------------------------------------------
// 3. GRADING & RELEASE RESULT (Academic Team)
// ---------------------------------------------------------
if (isset($_POST['grade_submission'])) {
    // Permission Check
    if ($role == 'student') { exit(); }

    $submission_id = $_POST['submission_id'];
    $marks = $_POST['marks'];
    $remarks = $_POST['remarks'];
    
    // Status ကို 'Graded' ပြောင်းလိုက်တာနဲ့ ကျောင်းသားက Result မြင်ရပြီ
    $stmt = $conn->prepare("UPDATE assignment_submissions SET marks=?, remarks=?, status='Graded' WHERE id=?");
    $stmt->bind_param("isi", $marks, $remarks, $submission_id);
    
    if ($stmt->execute()) {
        $_SESSION['success'] = "Result released to student.";
    } else {
        $_SESSION['error'] = "Error saving result.";
    }
    
    // ပြန်သွားမယ့်နေရာ
    if($role == 'teacher') {
        header("Location: ../teacher_portal.php?tab=academic");
    } else {
        header("Location: ../assignments.php");
    }
    exit();
}

// ---------------------------------------------------------
// 4. DELETE ASSIGNMENT
// ---------------------------------------------------------
if (isset($_GET['delete'])) {
    if ($role == 'student') { exit(); }

    $id = $_GET['delete'];
    
    // Assignment နဲ့ပတ်သက်တဲ့ Submission တွေပါ ဖျက်မယ် (Foreign Key error မတက်အောင်)
    $conn->query("DELETE FROM assignment_submissions WHERE assignment_id=$id");
    $conn->query("DELETE FROM assignments WHERE id=$id");
    
    $_SESSION['success'] = "Assignment deleted successfully.";
    
    if($role == 'teacher') {
        header("Location: ../teacher_portal.php?tab=academic");
    } else {
        header("Location: ../assignments.php");
    }
    exit();
}
?>