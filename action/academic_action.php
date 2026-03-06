<?php
session_start();
include '../core/db.php';

// Login Check
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php"); exit();
}

// ====================================================
// 1. CLASS MANAGEMENT (အတန်းများ စီမံခန့်ခွဲခြင်း)
// ====================================================

// --- Add New Class ---
if (isset($_POST['add_class'])) {
    $name = $_POST['class_name'];
    $type = $_POST['class_type'];
    $section = $_POST['section'];
    $capacity = $_POST['capacity'];
    $teacher_id = !empty($_POST['class_teacher_id']) ? $_POST['class_teacher_id'] : NULL;
    
    // New Fields (Year, Dates, Level & STATUS)
    $academic_year = $_POST['academic_year'];
    $class_level = !empty($_POST['class_level']) ? $_POST['class_level'] : NULL;
    $start_date = !empty($_POST['start_date']) ? $_POST['start_date'] : NULL;
    $end_date = !empty($_POST['end_date']) ? $_POST['end_date'] : NULL;
    
    // *** NEW STATUS FIELD ***
    $status = !empty($_POST['status']) ? $_POST['status'] : 'active';

    // Check Duplicate (Class Name + Section + Year)
    $check = $conn->prepare("SELECT id FROM classes WHERE class_name = ? AND section = ? AND type = ? AND academic_year = ?");
    $check->bind_param("ssss", $name, $section, $type, $academic_year);
    $check->execute();
    
    if ($check->get_result()->num_rows > 0) {
        $_SESSION['error'] = "This Class already exists in this academic year!";
    } else {
        // SQL Insert Query (Added status)
        $stmt = $conn->prepare("INSERT INTO classes (class_name, type, section, capacity, class_teacher_id, academic_year, class_level, start_date, end_date, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        // bind_param type string increased to "sssiisssss"
        $stmt->bind_param("sssiisssss", $name, $type, $section, $capacity, $teacher_id, $academic_year, $class_level, $start_date, $end_date, $status);
        
        if ($stmt->execute()) $_SESSION['success'] = "Class Created Successfully!";
        else $_SESSION['error'] = "Error: " . $conn->error;
    }
    header("Location: ../academics.php"); exit();
}

// --- Update Class Info ---
if (isset($_POST['update_class'])) {
    $id = $_POST['class_id'];
    $name = $_POST['class_name'];
    $section = $_POST['section'];
    $capacity = $_POST['capacity'];
    $teacher_id = !empty($_POST['class_teacher_id']) ? $_POST['class_teacher_id'] : NULL;
    
    // New Fields
    $academic_year = $_POST['academic_year'];
    $class_level = !empty($_POST['class_level']) ? $_POST['class_level'] : NULL;
    $start_date = !empty($_POST['start_date']) ? $_POST['start_date'] : NULL;
    $end_date = !empty($_POST['end_date']) ? $_POST['end_date'] : NULL;
    
    // *** NEW STATUS FIELD ***
    $status = !empty($_POST['status']) ? $_POST['status'] : 'active';

    // SQL Update Query (Added status=?)
    $stmt = $conn->prepare("UPDATE classes SET class_name=?, section=?, capacity=?, class_teacher_id=?, academic_year=?, class_level=?, start_date=?, end_date=?, status=? WHERE id=?");
    // bind_param type string increased to "ssiisssssi"
    $stmt->bind_param("ssiisssssi", $name, $section, $capacity, $teacher_id, $academic_year, $class_level, $start_date, $end_date, $status, $id);

    if ($stmt->execute()) $_SESSION['success'] = "Class details updated!";
    else $_SESSION['error'] = "Update failed: " . $conn->error;

    header("Location: ../academics.php"); exit();
}

// --- Delete Class ---
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    
    // Check Students in Main Class
    $check_std = $conn->query("SELECT count(*) as total FROM students WHERE class_id = $id")->fetch_assoc()['total'];
    
    // Check Students in Training Course
    $check_course = $conn->query("SELECT count(*) as total FROM student_courses WHERE class_id = $id")->fetch_assoc()['total'];

    if($check_std > 0 || $check_course > 0){
        $_SESSION['error'] = "Cannot delete! There are students enrolled in this class.";
    } else {
        $conn->query("DELETE FROM classes WHERE id = $id");
        $_SESSION['success'] = "Classroom deleted successfully!";
    }
    header("Location: ../academics.php"); exit();
}


// ====================================================
// 2. SUBJECT ASSIGNMENT (ဘာသာရပ် တွဲဖက်ခြင်း)
// ====================================================

// --- Assign Subject ---
if (isset($_POST['assign_subject'])) {
    $class_id = $_POST['class_id'];
    $subject_id = $_POST['subject_id'];
    $teacher_id = !empty($_POST['teacher_id']) ? $_POST['teacher_id'] : NULL;

    // Check Duplicate
    $check = $conn->query("SELECT id FROM class_subjects WHERE class_id=$class_id AND subject_id=$subject_id");
    
    if($check->num_rows > 0) {
        $_SESSION['error'] = "This subject is already assigned to this class!";
    } else {
        $stmt = $conn->prepare("INSERT INTO class_subjects (class_id, subject_id, teacher_id) VALUES (?, ?, ?)");
        $stmt->bind_param("iii", $class_id, $subject_id, $teacher_id);
        
        if ($stmt->execute()) $_SESSION['success'] = "Subject Assigned!";
        else $_SESSION['error'] = "Error assigning subject.";
    }
    header("Location: ../class_details.php?id=$class_id"); exit();
}

// --- Remove Subject ---
if (isset($_GET['remove_subject'])) {
    $id = $_GET['remove_subject'];
    $cid = $_GET['cid'];
    $conn->query("DELETE FROM class_subjects WHERE id=$id");
    $_SESSION['success'] = "Subject Removed!";
    header("Location: ../class_details.php?id=$cid"); exit();
}


// ====================================================
// 3. TIMETABLE MANAGEMENT (အချိန်ဇယား)
// ====================================================

// --- Add Schedule ---
if (isset($_POST['add_timetable'])) {
    $class_id = $_POST['class_id'];
    $subject_id = $_POST['subject_id'];
    $day = $_POST['day_of_week'];
    $room = $_POST['room_number'];
    $start = $_POST['start_time'];
    $end = $_POST['end_time'];

    $stmt = $conn->prepare("INSERT INTO timetables (class_id, subject_id, day_of_week, start_time, end_time, room_number) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("iissss", $class_id, $subject_id, $day, $start, $end, $room);

    if ($stmt->execute()) $_SESSION['success'] = "Schedule Added!";
    else $_SESSION['error'] = "Error adding schedule.";

    header("Location: ../class_details.php?id=$class_id&tab=timetable"); exit();
}

// --- Delete Schedule ---
if (isset($_GET['delete_timetable'])) {
    $id = $_GET['delete_timetable'];
    $cid = $_GET['cid'];
    $conn->query("DELETE FROM timetables WHERE id=$id");
    $_SESSION['success'] = "Schedule Removed!";
    header("Location: ../class_details.php?id=$cid&tab=timetable"); exit();
}


// ====================================================
// 4. STUDENT ASSIGNMENT (Bulk & Single) - WITH CAPACITY CHECK
// ====================================================

if (isset($_POST['bulk_assign']) || isset($_POST['assign_student'])) {
    
    $class_id = $_POST['class_id'];
    
    // Collect Student IDs (Single or Array)
    $student_ids = [];
    if (isset($_POST['student_ids']) && is_array($_POST['student_ids'])) {
        $student_ids = $_POST['student_ids']; 
    } elseif (isset($_POST['student_id']) && !empty($_POST['student_id'])) {
        $student_ids[] = $_POST['student_id'];
    }

    if(empty($student_ids)){
        $_SESSION['error'] = "Please select at least one student.";
        header("Location: ../class_assign.php?class_id=$class_id"); exit();
    }

    // ----------------------------------------------------
    // START: CAPACITY VALIDATION
    // ----------------------------------------------------
    
    // 1. Get Class Info
    $c_qry = $conn->query("SELECT type, capacity FROM classes WHERE id = $class_id");
    $class_info = $c_qry->fetch_assoc();
    $class_type = $class_info['type'];
    $capacity = $class_info['capacity'];

    // 2. Count CURRENT students
    if ($class_type == 'Main') {
        // For Main Class, count from 'students' table
        $current_count = $conn->query("SELECT COUNT(*) as total FROM students WHERE class_id = $class_id AND status='active'")->fetch_assoc()['total'];
    } else {
        // For Training Course, count from 'student_courses' table
        $current_count = $conn->query("SELECT COUNT(*) as total FROM student_courses WHERE class_id = $class_id")->fetch_assoc()['total'];
    }

    // 3. Count NEW students attempting to join
    $adding_count = count($student_ids);

    // 4. Check Limit
    if (($current_count + $adding_count) > $capacity) {
        $available = $capacity - $current_count;
        $available = ($available < 0) ? 0 : $available; // Prevent negative number display
        $_SESSION['error'] = "Capacity Full! Available spots: " . $available . ". You tried to add: " . $adding_count;
        header("Location: ../class_assign.php?class_id=$class_id"); exit();
    }
    // ----------------------------------------------------
    // END: CAPACITY VALIDATION
    // ----------------------------------------------------

    $count = 0;

    foreach($student_ids as $student_id) {
        if ($class_type == 'Main') {
            // --- MAIN CLASS: Move Student (Update) ---
            $stmt = $conn->prepare("UPDATE students SET class_id = ? WHERE id = ?");
            $stmt->bind_param("ii", $class_id, $student_id);
            if($stmt->execute()) $count++;
        } else {
            // --- TRAINING COURSE: Add to Course (Insert) ---
            // Check existing enrollment
            $check = $conn->query("SELECT id FROM student_courses WHERE student_id = $student_id AND class_id = $class_id");
            
            if ($check->num_rows == 0) {
                $stmt = $conn->prepare("INSERT INTO student_courses (student_id, class_id) VALUES (?, ?)");
                $stmt->bind_param("ii", $student_id, $class_id);
                if($stmt->execute()) $count++;
            }
        }
    }

    $_SESSION['success'] = "Successfully assigned $count student(s)!";
    header("Location: ../class_people.php?id=$class_id"); exit();
}


// ====================================================
// 5. REMOVE STUDENT FROM CLASS
// ====================================================

// --- Remove from Main Class ---
if (isset($_GET['remove_student'])) {
    $student_id = $_GET['remove_student'];
    $cid = $_GET['cid'];

    // Set class_id to NULL
    $conn->query("UPDATE students SET class_id = NULL WHERE id = $student_id");
    
    $_SESSION['success'] = "Student removed from Main Class.";
    header("Location: ../class_people.php?id=$cid"); exit();
}

// --- Remove from Training Course ---
if (isset($_GET['remove_course_student'])) {
    $sid = $_GET['sid'];
    $cid = $_GET['cid'];

    // Delete from join table
    $conn->query("DELETE FROM student_courses WHERE student_id=$sid AND class_id=$cid");
    
    $_SESSION['success'] = "Student removed from Course.";
    header("Location: ../class_people.php?id=$cid"); exit();
}
?>