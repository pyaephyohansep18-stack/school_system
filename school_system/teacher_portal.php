<?php
session_start();
include 'core/db.php';
date_default_timezone_set('Asia/Yangon');

// 1. Login Check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'teacher') { header("Location: index.php"); exit(); }

$teacher_id = $_SESSION['user_id'];
$today = date('Y-m-d');
$now = date('H:i:s');

// --- 2. EXAM & THEME LOGIC ---
$theme_color = '#00d2d3'; $theme_glow = '0 0 15px rgba(0, 210, 211, 0.4)'; $exam_mode = false; $alert_msg = "";
$check_table = $conn->query("SHOW TABLES LIKE 'exams'");
if($check_table->num_rows > 0) {
    $check_exam = $conn->query("SELECT * FROM exams WHERE exam_date >= '$today' ORDER BY exam_date ASC LIMIT 1");
    if ($check_exam && $check_exam->num_rows > 0) {
        $upcoming = $check_exam->fetch_assoc();
        $days_left = ceil((strtotime($upcoming['exam_date']) - strtotime($today)) / (60 * 60 * 24));
        if ($days_left <= 7) {
            $theme_color = '#ff4757'; $theme_glow = '0 0 20px rgba(255, 71, 87, 0.5)'; $exam_mode = true; $alert_msg = "🔥 EXAM MODE: " . $upcoming['exam_name'] . " starts in " . $days_left . " days!";
        }
    }
}

// --- 3. AUTO CHAT GROUP LOGIC ---
$my_classes = $conn->query("SELECT * FROM classes WHERE class_teacher_id = $teacher_id ORDER BY class_name ASC");
$active_chat_group_id = 0;
$active_class_name = "My Class";

if($my_classes->num_rows > 0) {
    $my_classes->data_seek(0);
    $cls = $my_classes->fetch_assoc(); 
    $active_class_name = $cls['class_name'];
    $group_name = "Class: " . $active_class_name;
    
    $g_check = $conn->query("SELECT id FROM chat_groups WHERE group_name = '$group_name' LIMIT 1");
    if($g_check->num_rows > 0) {
        $active_chat_group_id = $g_check->fetch_assoc()['id'];
    } else {
        $conn->query("INSERT INTO chat_groups (group_name, created_by, is_department) VALUES ('$group_name', 1, 0)");
        $active_chat_group_id = $conn->insert_id;
    }
    
    $mem_chk = $conn->query("SELECT id FROM chat_group_members WHERE group_id = $active_chat_group_id AND user_id = $teacher_id");
    if($mem_chk->num_rows == 0) {
        $conn->query("INSERT INTO chat_group_members (group_id, user_id) VALUES ($active_chat_group_id, $teacher_id)");
    }
}

// --- 4. POST ACTIONS (Added Assignments Logic) ---
// A. Profile & Password
if (isset($_POST['update_profile'])) {
    $phone = $_POST['phone'];
    if (isset($_FILES['photo']) && $_FILES['photo']['error'] == 0) {
        $ext = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
        $new_name = "STAFF_" . $teacher_id . "_" . time() . "." . $ext;
        if(!is_dir("assets/uploads/users/")) mkdir("assets/uploads/users/", 0777, true);
        move_uploaded_file($_FILES['photo']['tmp_name'], "assets/uploads/users/" . $new_name);
        $conn->query("UPDATE users SET avatar='assets/uploads/users/$new_name' WHERE id='$teacher_id'");
    }
    $conn->query("UPDATE users SET phone='$phone' WHERE id='$teacher_id'");
    header("Location: teacher_portal.php?tab=home"); exit();
}

if (isset($_POST['change_password'])) {
    $current = $_POST['current_password'];
    $new = $_POST['new_password'];
    $check = $conn->query("SELECT password FROM users WHERE id = $teacher_id")->fetch_assoc();
    if (password_verify($current, $check['password'])) {
        $hash = password_hash($new, PASSWORD_DEFAULT);
        $conn->query("UPDATE users SET password = '$hash' WHERE id = $teacher_id");
        $_SESSION['success'] = "Password Updated!";
    } else {
        $_SESSION['error'] = "Incorrect Old Password";
    }
    header("Location: teacher_portal.php?tab=home"); exit();
}

// B. Attendance
if (isset($_POST['self_check_in'])) {
    $status = (date('H:i') <= '09:00') ? 'Present' : 'Late';
    $chk = $conn->query("SELECT id FROM staff_attendance WHERE user_id=$teacher_id AND date='$today'");
    if($chk->num_rows == 0){
        $conn->query("INSERT INTO staff_attendance (user_id, date, check_in, status) VALUES ($teacher_id, '$today', '$now', '$status')");
        $_SESSION['success'] = "Checked In Successfully";
    }
    header("Location: teacher_portal.php?tab=checkin"); exit();
}

if (isset($_POST['self_check_out'])) {
    $conn->query("UPDATE staff_attendance SET check_out = '$now' WHERE user_id = $teacher_id AND date = '$today'");
    $_SESSION['success'] = "Checked Out Successfully";
    header("Location: teacher_portal.php?tab=checkin"); exit();
}

// C. Live Class
if (isset($_POST['create_live'])) {
    $code = "LIVE-" . strtoupper(substr(md5(time()), 0, 6));
    $stmt = $conn->prepare("INSERT INTO virtual_classes (class_id, teacher_id, topic, meeting_code, start_time) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("iisss", $_POST['class_id'], $teacher_id, $_POST['topic'], $code, $_POST['start_time']);
    $stmt->execute();
    $_SESSION['success'] = "Live Class Created";
    header("Location: teacher_portal.php?tab=academic"); exit();
}

// D. Leave Requests
if (isset($_POST['apply_leave'])) {
    $stmt = $conn->prepare("INSERT INTO leave_requests (user_id, leave_type, start_date, end_date, reason, manager_status, hr_status) VALUES (?, ?, ?, ?, ?, 'Pending', 'Pending')");
    $stmt->bind_param("issss", $teacher_id, $_POST['leave_type'], $_POST['start_date'], $_POST['end_date'], $_POST['reason']);
    $stmt->execute();
    $_SESSION['success'] = "Leave Request Sent";
    header("Location: teacher_portal.php?tab=leaves"); exit();
}

if (isset($_GET['approve_std_leave']) || isset($_GET['reject_std_leave'])) {
    $lid = isset($_GET['approve_std_leave']) ? intval($_GET['approve_std_leave']) : intval($_GET['reject_std_leave']);
    $status = isset($_GET['approve_std_leave']) ? 'Approved' : 'Rejected';
    $conn->query("UPDATE leave_requests SET teacher_status = '$status' WHERE id = $lid");
    $_SESSION['success'] = "Action Taken";
    header("Location: teacher_portal.php?tab=leaves"); exit();
}

// E. ASSIGNMENTS LOGIC (NEW)
if (isset($_POST['create_assignment'])) {
    $title = $_POST['title'];
    $class_id = $_POST['class_id'];
    $due_date = $_POST['due_date'];
    $desc = $_POST['description'];
    
    $file_path = NULL;
    if (!empty($_FILES['attachment']['name'])) {
        $file_name = time() . '_' . $_FILES['attachment']['name'];
        if(!is_dir("uploads/assignments")) mkdir("uploads/assignments", 0777, true);
        if (move_uploaded_file($_FILES['attachment']['tmp_name'], "uploads/assignments/" . $file_name)) {
            $file_path = 'uploads/assignments/' . $file_name;
        }
    }

    $stmt = $conn->prepare("INSERT INTO assignments (title, class_id, due_date, description, teacher_id, file_path) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sissss", $title, $class_id, $due_date, $desc, $teacher_id, $file_path);
    $stmt->execute();
    $_SESSION['success'] = "Assignment Posted";
    header("Location: teacher_portal.php?tab=academic"); exit();
}

if (isset($_POST['grade_submission'])) {
    $sub_id = $_POST['submission_id'];
    $marks = $_POST['marks'];
    $remarks = $_POST['remarks'];
    $conn->query("UPDATE assignment_submissions SET marks=$marks, remarks='$remarks', status='Graded' WHERE id=$sub_id");
    $_SESSION['success'] = "Grading Saved";
    header("Location: teacher_portal.php?tab=academic"); exit();
}

if (isset($_GET['delete_assign'])) {
    $aid = intval($_GET['delete_assign']);
    $conn->query("DELETE FROM assignments WHERE id=$aid");
    $conn->query("DELETE FROM assignment_submissions WHERE assignment_id=$aid");
    $_SESSION['success'] = "Assignment Deleted";
    header("Location: teacher_portal.php?tab=academic"); exit();
}


// --- 5. DATA FETCHING ---
$user = $conn->query("SELECT * FROM users WHERE id = $teacher_id")->fetch_assoc();
$photo = !empty($user['avatar']) ? $user['avatar'] : "assets/img/default_user.png";
$staff_list = $conn->query("SELECT id, full_name, role, avatar, designation FROM users WHERE role IN ('admin','staff','hr','teacher') AND id != $teacher_id ORDER BY role ASC, full_name ASC");

// Notifications & Feed
$std_leaves = $conn->query("SELECT lr.*, s.full_name, s.photo FROM leave_requests lr JOIN students s ON lr.student_id = s.id JOIN classes c ON s.class_id = c.id WHERE c.class_teacher_id = $teacher_id AND lr.teacher_status = 'Pending'");
$pending_leaves_count = ($std_leaves) ? $std_leaves->num_rows : 0;
$msg_unread = $conn->query("SELECT COUNT(*) as c FROM messages WHERE receiver_id = $teacher_id AND is_read = 0")->fetch_assoc()['c'];

$feed_res = $conn->query("SELECT n.*, u.avatar as user_photo, u.role as user_role, (SELECT COUNT(*) FROM post_likes WHERE post_id = n.id) as like_count, (SELECT COUNT(*) FROM post_comments WHERE post_id = n.id) as comment_count FROM newsfeed n LEFT JOIN users u ON n.posted_by = u.username WHERE n.target_audience IN ('all', 'teacher') ORDER BY n.created_at DESC LIMIT 20");

$timetable_res = $conn->query("SELECT t.*, s.subject_name, c.class_name, c.section FROM timetables t JOIN class_subjects cs ON t.subject_id = cs.subject_id AND t.class_id = cs.class_id JOIN subjects s ON t.subject_id = s.id JOIN classes c ON t.class_id = c.id WHERE cs.teacher_id = $teacher_id AND t.day_of_week = '".date('l')."' ORDER BY t.start_time ASC");

// Leaves & Attendance Data
$leave_total = $user['leave_balance'] ?? 14;
$leave_taken = $conn->query("SELECT count(*) as taken FROM leave_requests WHERE user_id = $teacher_id AND hr_status = 'Approved'")->fetch_assoc()['taken'];
$leave_remaining = $leave_total - $leave_taken;
$my_leaves = $conn->query("SELECT * FROM leave_requests WHERE user_id = $teacher_id ORDER BY created_at DESC LIMIT 5");
$my_att = $conn->query("SELECT * FROM staff_attendance WHERE user_id = $teacher_id AND date = '$today'")->fetch_assoc();
$is_in = !empty($my_att); $is_out = $is_in && !empty($my_att['check_out']);

// Fetch Assignments
$my_assigns = $conn->query("SELECT a.*, c.class_name, (SELECT COUNT(*) FROM assignment_submissions WHERE assignment_id = a.id) as sub_count FROM assignments a JOIN classes c ON a.class_id = c.id WHERE a.teacher_id = $teacher_id ORDER BY created_at DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Teacher Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    
    <style>
        :root { --primary: <?php echo $theme_color; ?>; --glow: <?php echo $theme_glow; ?>; --bg-dark: #000000; }
        body { background-color: var(--bg-dark); color: #fff; font-family: 'Segoe UI', sans-serif; padding-bottom: 100px; overflow-x: hidden; }
        .glass-header { background: rgba(15, 23, 42, 0.95); backdrop-filter: blur(10px); position: sticky; top: 0; z-index: 1000; border-bottom: 1px solid rgba(255,255,255,0.1); padding: 15px 20px; display: flex; justify-content: space-between; align-items: center; }
        .profile-img { width: 42px; height: 42px; border-radius: 50%; object-fit: cover; border: 2px solid var(--primary); }
        .floating-nav { position: fixed; bottom: 20px; left: 50%; transform: translateX(-50%); background: rgba(22, 28, 45, 0.95); backdrop-filter: blur(20px); border: 1px solid rgba(255,255,255,0.1); border-radius: 60px; padding: 12px 25px; display: flex; gap: 20px; z-index: 2000; box-shadow: 0 10px 40px rgba(0,0,0,0.6); }
        .nav-btn { background: none; border: none; color: rgba(255,255,255,0.4); font-size: 1.4rem; position: relative; }
        .nav-btn.active { color: var(--primary); transform: translateY(-5px); text-shadow: var(--glow); }
        .noti-badge { position: absolute; top: 0; right: -5px; width: 10px; height: 10px; background: #ef4444; border-radius: 50%; border: 1px solid #000; animation: pulse 2s infinite; }
        @keyframes pulse { 0% { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.7); } 70% { box-shadow: 0 0 0 6px rgba(239, 68, 68, 0); } 100% { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0); } }
        .tab-pane { display: none; }
        .tab-pane.active { display: block; animation: fadeIn 0.4s ease; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
        .glass-card { background: rgba(30, 41, 59, 0.6); backdrop-filter: blur(15px); border: 1px solid rgba(255,255,255,0.1); border-radius: 20px; box-shadow: 0 8px 32px 0 rgba(0,0,0,0.3); margin-bottom: 20px; overflow: hidden; }
        .action-card { background: rgba(255,255,255,0.05); padding: 15px; border-radius: 15px; text-align: center; border: 1px solid rgba(255,255,255,0.1); }
        
        /* Chat Styles */
        .chat-layout { height: 75vh; display: flex; flex-direction: column; position: relative; }
        .contact-list { flex: 1; overflow-y: auto; }
        .contact-item { display: flex; align-items: center; padding: 12px; border-bottom: 1px solid rgba(255,255,255,0.05); cursor: pointer; }
        .contact-item:hover { background: rgba(255,255,255,0.05); }
        .chat-box-overlay { position: absolute; top: 0; left: 0; width: 100%; height: 100%; background: #0f172a; z-index: 10; display: none; flex-direction: column; }
        .chat-msgs { flex: 1; overflow-y: auto; padding: 15px; background: rgba(0,0,0,0.2); }
        .msg-bubble { max-width: 80%; padding: 10px 15px; border-radius: 15px; margin-bottom: 10px; font-size: 0.9rem; }
        .sent { align-self: flex-end; background: var(--primary); color: #000; border-bottom-right-radius: 2px; }
        .received { align-self: flex-start; background: rgba(255,255,255,0.1); border-bottom-left-radius: 2px; }
    </style>
</head>
<body>

    <div class="glass-header">
        <div><small class="text-white-50 text-uppercase">TEACHER PORTAL</small><h5 class="fw-bold text-white mb-0"><?php echo htmlspecialchars($user['username']); ?></h5></div>
        <div class="d-flex align-items-center gap-3">
            <img src="<?php echo $photo; ?>" class="profile-img" data-bs-toggle="modal" data-bs-target="#profileModal">
        </div>
    </div>

    <div class="container mt-4 mb-5 px-3">
        <?php if($exam_mode): ?>
            <div class="alert alert-danger border-0 shadow-lg fw-bold text-center mb-4" style="background: linear-gradient(90deg, #ef4444, #b91c1c);"><i class="fas fa-exclamation-circle me-2"></i> <?php echo $alert_msg; ?></div>
        <?php endif; ?>

        <div id="tab-home" class="tab-pane active">
            <div class="row g-2 mb-4">
                <div class="col-4"><div class="action-card"><span class="d-block fw-bold fs-4 text-white"><?php echo $leave_remaining; ?></span><span class="text-white-50 small">LEAVES</span></div></div>
                <div class="col-4"><div class="action-card"><span class="d-block fw-bold fs-4 text-warning"><?php echo $pending_leaves_count; ?></span><span class="text-white-50 small">REQUESTS</span></div></div>
                <div class="col-4"><div class="action-card"><span class="d-block fw-bold fs-4 text-info"><?php echo ($timetable_res) ? $timetable_res->num_rows : 0; ?></span><span class="text-white-50 small">CLASSES</span></div></div>
            </div>
            <div class="glass-card p-4">
                <h6 class="text-white fw-bold mb-3">TODAY'S SCHEDULE</h6>
                <?php if($timetable_res && $timetable_res->num_rows > 0): while($tt = $timetable_res->fetch_assoc()): ?>
                    <div class="p-3 mb-2 rounded bg-white bg-opacity-10 border-start border-4 border-info">
                        <span class="d-block fw-bold text-white"><?php echo $tt['subject_name']; ?></span>
                        <div class="d-flex justify-content-between text-white-50 small">
                            <span><i class="far fa-clock text-info me-1"></i> <?php echo date('h:i A', strtotime($tt['start_time'])); ?></span>
                            <span><?php echo $tt['class_name']; ?> (<?php echo $tt['section']; ?>)</span>
                        </div>
                    </div>
                <?php endwhile; else: ?>
                    <div class="text-center py-5 text-white-50"><p>No classes scheduled for today.</p></div>
                <?php endif; ?>
            </div>
        </div>

        <div id="tab-chat" class="tab-pane">
            <div class="glass-card chat-layout">
                <div class="contact-list" id="contactList">
                    <h6 class="text-white-50 px-3 pt-3 pb-1 small fw-bold">MY CLASSES</h6>
                    <?php if($active_chat_group_id > 0): ?>
                        <div class="contact-item" onclick="openChat(<?php echo $active_chat_group_id; ?>, 'group', '<?php echo $active_class_name; ?>')">
                            <div class="bg-info rounded-circle d-flex align-items-center justify-content-center text-dark fw-bold me-3" style="width:40px;height:40px;"><i class="fas fa-users"></i></div>
                            <div>
                                <h6 class="text-white mb-0 fw-bold"><?php echo $active_class_name; ?></h6>
                                <small class="text-white-50">Class Group</small>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="px-3 text-white-50 small">No class assigned.</div>
                    <?php endif; ?>

                    <h6 class="text-white-50 px-3 pt-3 pb-1 small fw-bold">STAFF DIRECTORY</h6>
                    <?php if($staff_list && $staff_list->num_rows > 0): while($stf = $staff_list->fetch_assoc()): 
                        $s_img = !empty($stf['avatar']) ? $stf['avatar'] : "https://ui-avatars.com/api/?name=".urlencode($stf['full_name'])."&background=random&color=fff";
                    ?>
                        <div class="contact-item" onclick="openChat(<?php echo $stf['id']; ?>, 'individual', '<?php echo addslashes($stf['full_name']); ?>')">
                            <img src="<?php echo $s_img; ?>" class="rounded-circle me-3" width="40" height="40" style="object-fit:cover;">
                            <div>
                                <h6 class="text-white mb-0 fw-bold"><?php echo htmlspecialchars($stf['full_name']); ?></h6>
                                <small class="text-white-50"><?php echo ucfirst($stf['role']); ?></small>
                            </div>
                        </div>
                    <?php endwhile; endif; ?>
                </div>

                <div class="chat-box-overlay" id="chatBox">
                    <div class="d-flex align-items-center p-3 border-bottom border-secondary bg-dark">
                        <button class="btn btn-sm btn-dark me-2 rounded-circle" onclick="closeChat()"><i class="fas fa-arrow-left"></i></button>
                        <h6 class="text-white mb-0 fw-bold" id="chatHeaderName">User</h6>
                    </div>
                    <div class="chat-msgs" id="msgContainer">
                        <div class="text-center text-white-50 mt-5"><div class="spinner-border text-info"></div></div>
                    </div>
                    <form id="teacherChatForm" class="p-2 bg-dark border-top border-secondary d-flex gap-2">
                        <input type="hidden" name="receiver_id" id="chatReceiverId">
                        <input type="hidden" name="chat_type" id="chatType">
                        <input type="text" name="message" id="chatInput" class="form-control bg-secondary text-white border-0 rounded-pill" placeholder="Type a message..." required autocomplete="off">
                        <button type="submit" class="btn btn-info rounded-circle"><i class="fas fa-paper-plane"></i></button>
                    </form>
                </div>
            </div>
        </div>

        <div id="tab-academic" class="tab-pane">
            
            <div class="glass-card p-4 mb-3">
                <h6 class="text-white fw-bold mb-3"><i class="fas fa-user-check text-success me-2"></i> ATTENDANCE</h6>
                <?php 
                if($my_classes->num_rows > 0):
                    $my_classes->data_seek(0);
                    while($cls = $my_classes->fetch_assoc()):
                        $cid = $cls['id'];
                        $chk = $conn->query("SELECT count(*) as c FROM attendance WHERE class_id = $cid AND date = '$today'")->fetch_assoc()['c'];
                        $status_icon = ($chk > 0) ? '<i class="fas fa-check-circle text-success"></i>' : '<i class="fas fa-times-circle text-danger"></i>';
                ?>
                    <div class="p-3 mb-2 rounded bg-white bg-opacity-10 d-flex justify-content-between align-items-center" onclick="window.location.href='teacher_attendance.php?class_id=<?php echo $cid; ?>'">
                        <div><h6 class="text-white fw-bold mb-0"><?php echo $cls['class_name']; ?></h6><span class="text-white-50 small"><?php echo $cls['section']; ?></span></div>
                        <div class="fs-4"><?php echo $status_icon; ?></div>
                    </div>
                <?php endwhile; else: ?>
                    <div class="text-center text-white-50 py-3">No assigned classes.</div>
                <?php endif; ?>
            </div>

            <div class="d-flex justify-content-between align-items-center mb-3 mt-4">
                <h6 class="text-white fw-bold"><i class="fas fa-clipboard-list text-warning me-2"></i> ASSIGNMENTS</h6>
                <button class="btn btn-sm btn-outline-warning rounded-pill fw-bold" data-bs-toggle="modal" data-bs-target="#createAssignModal"><i class="fas fa-plus"></i> New</button>
            </div>
            
            <div class="glass-card p-2">
                <?php if($my_assigns && $my_assigns->num_rows > 0): while($asn = $my_assigns->fetch_assoc()): ?>
                    <div class="p-3 mb-2 border-bottom border-white border-opacity-10">
                        <div class="d-flex justify-content-between">
                            <span class="badge bg-secondary mb-1"><?php echo $asn['class_name']; ?></span>
                            <small class="text-white-50">Due: <?php echo date('d/m', strtotime($asn['due_date'])); ?></small>
                        </div>
                        <h6 class="text-white fw-bold"><?php echo htmlspecialchars($asn['title']); ?></h6>
                        <div class="d-flex justify-content-between align-items-end mt-2">
                            <small class="text-info"><i class="fas fa-user-graduate"></i> <?php echo $asn['sub_count']; ?> Submitted</small>
                            <div>
                                <button class="btn btn-sm btn-warning" onclick="loadSubmissions(<?php echo $asn['id']; ?>)">Grade</button>
                                <a href="?delete_assign=<?php echo $asn['id']; ?>&tab=academic" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete?')"><i class="fas fa-trash"></i></a>
                            </div>
                        </div>
                    </div>
                <?php endwhile; else: ?>
                    <div class="text-center py-4 text-white-50">No assignments posted.</div>
                <?php endif; ?>
            </div>

            <div class="row g-3 mt-2">
                <div class="col-6"><div class="action-card" data-bs-toggle="modal" data-bs-target="#liveModal"><i class="fas fa-video fa-2x text-danger mb-2"></i><h6 class="text-white small fw-bold mb-0">Go Live</h6></div></div>
                <div class="col-6"><div class="action-card" onclick="window.location.href='files.php'"><i class="fas fa-folder fa-2x text-success mb-2"></i><h6 class="text-white small fw-bold mb-0">Files</h6></div></div>
            </div>
        </div>

        <div id="tab-feed" class="tab-pane">
            <h5 class="fw-bold text-white mb-3 px-1">Campus Buzz</h5>
            <?php if($feed_res && $feed_res->num_rows > 0): while($row = $feed_res->fetch_assoc()): ?>
                <div class="glass-card mb-3 p-0">
                    <div class="p-3 d-flex align-items-center">
                        <img src="<?php echo !empty($row['user_photo']) ? $row['user_photo'] : 'assets/img/default_user.png'; ?>" class="profile-img me-3">
                        <div><h6 class="fw-bold text-white mb-0"><?php echo htmlspecialchars($row['posted_by']); ?></h6><small class="text-white-50"><?php echo date('d M, h:i A', strtotime($row['created_at'])); ?></small></div>
                    </div>
                    <div class="px-3 pb-2 text-white"><?php echo nl2br(htmlspecialchars($row['content'])); ?></div>
                    <?php if($row['media_type'] == 'image'): ?><img src="<?php echo $row['media_file']; ?>" class="w-100" style="max-height: 400px; object-fit: cover;"><?php endif; ?>
                    <div class="p-3 d-flex gap-4 text-white-50 border-top border-white border-opacity-10">
                        <span><i class="fas fa-heart text-danger"></i> <?php echo $row['like_count']; ?></span>
                        <span><i class="fas fa-comment text-info"></i> <?php echo $row['comment_count']; ?></span>
                    </div>
                </div>
            <?php endwhile; endif; ?>
        </div>

        <div id="tab-leaves" class="tab-pane">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="text-white fw-bold">STUDENT REQUESTS</h6>
                <?php if($pending_leaves_count > 0): ?><span class="badge bg-warning text-dark"><?php echo $pending_leaves_count; ?> New</span><?php endif; ?>
            </div>
            <?php if($std_leaves && $std_leaves->num_rows > 0): ?>
                <div class="glass-card p-2 mb-4">
                    <?php while($req = $std_leaves->fetch_assoc()): ?>
                        <div class="p-3 border-bottom border-secondary border-opacity-25">
                            <div class="d-flex align-items-center mb-2">
                                <div><h6 class="fw-bold text-white mb-0"><?php echo $req['full_name']; ?></h6><small class="text-info"><?php echo $req['leave_type']; ?></small></div>
                                <small class="text-white-50 ms-auto"><?php echo date('d/m', strtotime($req['start_date'])); ?></small>
                            </div>
                            <p class="text-white-50 small mb-2">"<?php echo $req['reason']; ?>"</p>
                            <div class="d-flex gap-2">
                                <a href="?approve_std_leave=<?php echo $req['id']; ?>&tab=leaves" class="btn btn-sm btn-success flex-grow-1">Approve</a>
                                <a href="?reject_std_leave=<?php echo $req['id']; ?>&tab=leaves" class="btn btn-sm btn-outline-danger flex-grow-1">Reject</a>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php endif; ?>
            <div class="d-flex justify-content-between align-items-center mb-3"><h6 class="text-white fw-bold">MY LEAVES</h6><button class="btn btn-sm btn-info fw-bold rounded-pill" data-bs-toggle="modal" data-bs-target="#applyLeaveModal"><i class="fas fa-plus"></i> Apply</button></div>
            <div class="glass-card p-3">
                <?php while($ml = $my_leaves->fetch_assoc()): ?>
                    <div class="d-flex justify-content-between mb-2 pb-2 border-bottom border-white border-opacity-10">
                        <div><span class="d-block fw-bold text-white"><?php echo $ml['leave_type']; ?></span><small class="text-white-50"><?php echo date('d M', strtotime($ml['start_date'])); ?></small></div>
                        <span class="badge <?php echo ($ml['hr_status']=='Approved')?'bg-success':'bg-warning text-dark'; ?>"><?php echo $ml['hr_status']; ?></span>
                    </div>
                <?php endwhile; ?>
            </div>
        </div>

        <div id="tab-checkin" class="tab-pane">
            <div class="text-center mt-5">
                <h6 class="text-info fw-bold letter-spacing-2">STAFF ATTENDANCE</h6>
                <h1 class="display-1 fw-bold text-white my-3" id="clock">00:00</h1>
                <p class="text-white-50 mb-4"><?php echo date('l, F jS'); ?></p>
                <form method="POST">
                    <?php if(!$is_in): ?>
                        <button type="submit" name="self_check_in" class="btn btn-outline-info rounded-circle p-5 fw-bold" style="width:150px;height:150px;border-width:3px;">CHECK IN</button>
                    <?php elseif(!$is_out): ?>
                        <button type="submit" name="self_check_out" class="btn btn-outline-danger rounded-circle p-5 fw-bold" style="width:150px;height:150px;border-width:3px;">CHECK OUT</button>
                    <?php else: ?>
                        <div class="btn btn-outline-success rounded-circle p-5 fw-bold d-flex align-items-center justify-content-center mx-auto" style="width:150px;height:150px;border-width:3px;"><i class="fas fa-check fa-3x"></i></div>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    </div>

    <div class="floating-nav">
        <button class="nav-btn active" onclick="switchTab('home', this)"><i class="fas fa-home"></i></button>
        <button class="nav-btn" onclick="switchTab('academic', this)"><i class="fas fa-graduation-cap"></i></button>
        <button class="nav-btn" onclick="switchTab('chat', this)"><i class="fas fa-comments"></i><?php if($msg_unread>0):?><span class="noti-badge"></span><?php endif; ?></button>
        <button class="nav-btn" onclick="switchTab('feed', this)"><i class="fas fa-bolt"></i></button>
        <button class="nav-btn" onclick="switchTab('leaves', this)"><i class="fas fa-envelope-open-text"></i></button>
        <button class="nav-btn" onclick="switchTab('checkin', this)"><i class="fas fa-fingerprint"></i></button>
    </div>

    <div class="modal fade" id="profileModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content glass-card border-0">
                <div class="modal-header border-bottom border-secondary"><h5 class="modal-title text-white">Profile</h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <form method="POST" enctype="multipart/form-data">
                        <div class="text-center mb-3"><img src="<?php echo $photo; ?>" class="rounded-circle border border-primary" width="80" height="80"><div class="mt-2"><label class="btn btn-sm btn-outline-info">Change Photo <input type="file" name="photo" hidden></label></div></div>
                        <input type="text" name="phone" class="form-control bg-dark text-white border-secondary mb-3" value="<?php echo $user['phone']; ?>" placeholder="Phone Number">
                        <button type="submit" name="update_profile" class="btn btn-primary w-100 fw-bold">Update Profile</button>
                    </form>
                    <hr class="border-secondary">
                    <form method="POST">
                        <input type="password" name="current_password" class="form-control bg-dark text-white border-secondary mb-2" placeholder="Current Password" required>
                        <input type="password" name="new_password" class="form-control bg-dark text-white border-secondary mb-3" placeholder="New Password" required>
                        <button type="submit" name="change_password" class="btn btn-info w-100 fw-bold">Change Password</button>
                    </form>
                    <div class="mt-3 text-center"><a href="logout.php" class="text-danger text-decoration-none fw-bold">Log Out</a></div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="liveModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content glass-card border-0">
                <div class="modal-header border-bottom border-secondary"><h5 class="modal-title text-white">Go Live</h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
                <form method="POST">
                    <div class="modal-body">
                        <select name="class_id" class="form-select bg-dark text-white border-secondary mb-3"><?php $my_classes->data_seek(0); while($c = $my_classes->fetch_assoc()){ echo "<option value='".$c['id']."'>".$c['class_name']."</option>"; } ?></select>
                        <input type="text" name="topic" class="form-control bg-dark text-white border-secondary mb-3" placeholder="Topic" required>
                        <input type="datetime-local" name="start_time" class="form-control bg-dark text-white border-secondary mb-3" required>
                        <button type="submit" name="create_live" class="btn btn-danger w-100 fw-bold">Start Live</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="applyLeaveModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content glass-card border-0">
                <div class="modal-header border-bottom border-secondary"><h5 class="modal-title text-white">Apply Leave</h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
                <form method="POST">
                    <div class="modal-body">
                        <select name="leave_type" class="form-select bg-dark text-white border-secondary mb-3"><option value="Casual">Casual</option><option value="Medical">Medical</option></select>
                        <div class="row mb-3"><div class="col-6"><input type="date" name="start_date" class="form-control bg-dark text-white border-secondary" required></div><div class="col-6"><input type="date" name="end_date" class="form-control bg-dark text-white border-secondary" required></div></div>
                        <textarea name="reason" class="form-control bg-dark text-white border-secondary mb-3" placeholder="Reason..." required></textarea>
                        <button type="submit" name="apply_leave" class="btn btn-info w-100 fw-bold">Submit</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="createAssignModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content glass-card border-0">
                <div class="modal-header border-bottom border-secondary"><h5 class="modal-title text-white">New Assignment</h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
                <form method="POST" enctype="multipart/form-data">
                    <div class="modal-body">
                        <div class="mb-3"><label class="small text-white-50">Title</label><input type="text" name="title" class="form-control bg-dark text-white border-secondary" required></div>
                        <div class="mb-3"><label class="small text-white-50">Class</label><select name="class_id" class="form-select bg-dark text-white border-secondary"><?php $my_classes->data_seek(0); while($c = $my_classes->fetch_assoc()){ echo "<option value='".$c['id']."'>".$c['class_name']."</option>"; } ?></select></div>
                        <div class="mb-3"><label class="small text-white-50">Due Date</label><input type="date" name="due_date" class="form-control bg-dark text-white border-secondary" required></div>
                        <div class="mb-3"><label class="small text-white-50">Description</label><textarea name="description" class="form-control bg-dark text-white border-secondary" rows="2"></textarea></div>
                        <div class="mb-3"><label class="small text-white-50">Attachment</label><input type="file" name="attachment" class="form-control bg-dark text-white border-secondary"></div>
                        <button type="submit" name="create_assignment" class="btn btn-warning w-100 fw-bold">Post Assignment</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="gradingModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content glass-card border-0">
                <div class="modal-header border-bottom border-secondary"><h5 class="modal-title text-white">Student Submissions</h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
                <div class="modal-body" id="gradingContent"></div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        function switchTab(tab, el) {
            document.querySelectorAll('.tab-pane').forEach(t => t.classList.remove('active'));
            document.getElementById('tab-' + tab).classList.add('active');
            document.querySelectorAll('.nav-btn').forEach(n => n.classList.remove('active'));
            if(el) el.classList.add('active');
            const url = new URL(window.location); url.searchParams.set('tab', tab); window.history.pushState({}, '', url);
            if(tab === 'chat') { stopPolling(); startPolling(); } else { stopPolling(); }
        }

        // --- Assignment Grading Logic ---
        function loadSubmissions(assignId) {
            const modal = new bootstrap.Modal(document.getElementById('gradingModal'));
            modal.show();
            document.getElementById('gradingContent').innerHTML = '<div class="text-center py-5"><div class="spinner-border text-info"></div><p class="mt-2 text-white-50">Loading data...</p></div>';
            
            const fd = new FormData();
            fd.append('id', assignId);
            
            fetch('get_submissions.php', { method: 'POST', body: fd })
            .then(response => response.text())
            .then(data => { document.getElementById('gradingContent').innerHTML = data; })
            .catch(error => { document.getElementById('gradingContent').innerHTML = '<p class="text-danger text-center">Error loading data.</p>'; });
        }

        // --- Chat Logic ---
        let chatInterval = null;
        let activeChatId = null;
        let activeChatType = null;

        function openChat(id, type, name) {
            activeChatId = id; activeChatType = type;
            document.getElementById('chatHeaderName').innerText = name;
            document.getElementById('chatReceiverId').value = id;
            document.getElementById('chatType').value = type;
            document.getElementById('contactList').style.display = 'none';
            document.getElementById('chatBox').style.display = 'flex';
            fetchMessages();
        }

        function closeChat() {
            document.getElementById('chatBox').style.display = 'none';
            document.getElementById('contactList').style.display = 'block';
            activeChatId = null;
        }

        function fetchMessages() {
            if(!activeChatId) return;
            const fd = new FormData();
            fd.append('fetch_messages', true); fd.append('chat_id', activeChatId); fd.append('chat_type', activeChatType);
            fetch('action/chat_action.php', { method: 'POST', body: fd })
            .then(r => r.text()).then(html => {
                const box = document.getElementById('msgContainer');
                if(box.innerHTML !== html) { box.innerHTML = html; box.scrollTop = box.scrollHeight; }
            });
        }
        function startPolling() { if(!chatInterval) chatInterval = setInterval(fetchMessages, 3000); }
        function stopPolling() { if(chatInterval) { clearInterval(chatInterval); chatInterval = null; } }

        document.getElementById('teacherChatForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const input = document.getElementById('chatInput');
            if(!input.value.trim()) return;
            const fd = new FormData(this); fd.append('send_message', true);
            input.value = "";
            fetch('action/chat_action.php', { method: 'POST', body: fd }).then(() => fetchMessages());
        });

        // --- Clock & Init ---
        setInterval(() => { const d = new Date(); document.getElementById('clock').innerText = d.getHours().toString().padStart(2,'0') + ":" + d.getMinutes().toString().padStart(2,'0'); }, 1000);
        const params = new URLSearchParams(window.location.search);
        if(params.has('tab')) {
            const t = params.get('tab');
            const b = document.querySelector(`button[onclick="switchTab('${t}', this)"]`);
            if(b) switchTab(t, b);
        }

        <?php if(isset($_SESSION['success'])): ?>
            Swal.fire({icon:'success', title:'Success', text:'<?php echo $_SESSION['success']; ?>', timer:1500, showConfirmButton:false, background:'#1e293b', color:'#fff'});
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>
    </script>
</body>
</html>