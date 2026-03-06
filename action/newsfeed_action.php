<?php
session_start();
include '../core/db.php';

// Check Login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php"); exit();
}

$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];
$role = $_SESSION['role']; // admin, marketing, student, teacher

// --- 1. POST NEWSFEED ---
if (isset($_POST['post_news'])) {
    $content = $conn->real_escape_string($_POST['content']);
    $target = $_POST['target_audience'];
    $allow = isset($_POST['allow_comments']) ? 1 : 0;
    
    // Media Upload
    $media_file = "";
    $media_type = "none";
    
    if (isset($_FILES['media']) && $_FILES['media']['error'] == 0) {
        $file_name = $_FILES['media']['name'];
        $file_tmp = $_FILES['media']['tmp_name'];
        $ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        
        $allowed_img = ['jpg', 'jpeg', 'png', 'gif'];
        $allowed_vid = ['mp4', 'mov', 'avi'];
        
        $new_name = "POST_" . time() . "." . $ext;
        $path = "../assets/uploads/feed/" . $new_name;
        $db_path = "assets/uploads/feed/" . $new_name; // Save relative path to DB

        if (in_array($ext, $allowed_img)) {
            $media_type = "image";
            move_uploaded_file($file_tmp, $path);
            $media_file = $db_path;
        } elseif (in_array($ext, $allowed_vid)) {
            $media_type = "video";
            move_uploaded_file($file_tmp, $path);
            $media_file = $db_path;
        }
    }

    $posted_by = ($role == 'admin') ? 'School Admin' : ucfirst($role) . ' Team';

    $stmt = $conn->prepare("INSERT INTO newsfeed (content, media_file, media_type, posted_by, target_audience, allow_comments) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssssi", $content, $media_file, $media_type, $posted_by, $target, $allow);
    
    if($stmt->execute()){
        $_SESSION['success'] = "Post published successfully!";
    } else {
        $_SESSION['error'] = "Error posting news.";
    }
    header("Location: ../marketing.php"); exit();
}

// --- 2. SUBMIT COMMENT (Text OR Sticker) ---
if (isset($_POST['submit_comment'])) {
    $post_id = $_POST['post_id'];
    $text = isset($_POST['comment_text']) ? $conn->real_escape_string($_POST['comment_text']) : '';
    $sticker = isset($_POST['sticker_url']) ? $_POST['sticker_url'] : '';
    $redirect_page = isset($_POST['page']) ? $_POST['page'] : '../student_portal.php?tab=feed';

    // Validation: မန့်မရအောင် ပိတ်ထားလား စစ်မယ်
    $check = $conn->query("SELECT allow_comments FROM newsfeed WHERE id = $post_id")->fetch_assoc();
    if($check['allow_comments'] == 0){
        $_SESSION['error'] = "Comments are turned off for this post.";
        header("Location: ../" . $redirect_page); exit();
    }

    if (!empty($text) || !empty($sticker)) {
        $stmt = $conn->prepare("INSERT INTO post_comments (post_id, user_id, comment_text, sticker_url) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("iiss", $post_id, $user_id, $text, $sticker);
        $stmt->execute();
    }
    
    // Redirect back to where user came from (marketing or student portal)
    header("Location: ../" . $redirect_page . "#post-" . $post_id); 
    exit();
}

// --- 3. TOGGLE COMMENTS (ON/OFF) ---
if (isset($_GET['toggle_comments_id'])) {
    // Admin or Marketing only
    if($role != 'admin' && $role != 'marketing'){
        die("Unauthorized");
    }

    $pid = $_GET['toggle_comments_id'];
    $current = $conn->query("SELECT allow_comments FROM newsfeed WHERE id=$pid")->fetch_assoc()['allow_comments'];
    $new_status = ($current == 1) ? 0 : 1;
    
    $conn->query("UPDATE newsfeed SET allow_comments = $new_status WHERE id=$pid");
    
    $_SESSION['success'] = ($new_status == 1) ? "Comments enabled." : "Comments disabled.";
    header("Location: ../marketing.php"); exit();
}

// --- 4. DELETE COMMENT ---
if (isset($_GET['delete_comment'])) {
    $cid = $_GET['delete_comment'];
    
    // Admin/Marketing can delete ANY comment. Users can delete ONLY their own.
    if($role == 'admin' || $role == 'marketing') {
        $conn->query("DELETE FROM post_comments WHERE id = $cid");
    } else {
        $conn->query("DELETE FROM post_comments WHERE id = $cid AND user_id = $user_id");
    }
    
    // Redirect logic
    if($role == 'student') header("Location: ../student_portal.php?tab=feed");
    elseif($role == 'parent') header("Location: ../parent_portal.php");
    else header("Location: ../marketing.php");
    exit();
}

// --- 5. DELETE POST ---
if (isset($_GET['delete_post'])) {
    if($role != 'admin' && $role != 'marketing') die("Access Denied");
    
    $pid = $_GET['delete_post'];
    // Delete associated media logic could go here (optional)
    
    // Delete from DB (FK constraints usually handle child rows, but manual delete is safer)
    $conn->query("DELETE FROM post_comments WHERE post_id = $pid");
    $conn->query("DELETE FROM post_likes WHERE post_id = $pid");
    $conn->query("DELETE FROM newsfeed WHERE id = $pid");
    
    $_SESSION['success'] = "Post deleted.";
    header("Location: ../marketing.php"); exit();
}

// --- 6. LIKE POST ---
if (isset($_GET['toggle_like'])) {
    $pid = $_GET['toggle_like'];
    $redirect = isset($_GET['page']) ? $_GET['page'] : 'student_portal.php';

    $check = $conn->query("SELECT id FROM post_likes WHERE post_id=$pid AND user_id=$user_id");
    if($check->num_rows > 0){
        $conn->query("DELETE FROM post_likes WHERE post_id=$pid AND user_id=$user_id");
    } else {
        $conn->query("INSERT INTO post_likes (post_id, user_id) VALUES ($pid, $user_id)");
    }
    header("Location: ../" . $redirect . "#post-" . $pid); exit();
}
?>