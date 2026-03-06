<?php
session_start();
include 'core/db.php';

// --- 1. Permission Check ---
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] != 'marketing' && $_SESSION['role'] != 'admin')) {
    header("Location: dashboard.php"); 
    exit();
}

$page = 'marketing';
$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];

// --- 2. Fetch Posts ---
$posts = $conn->query("
    SELECT n.*, 
    (SELECT COUNT(*) FROM post_likes WHERE post_id = n.id) as like_count,
    (SELECT COUNT(*) FROM post_comments WHERE post_id = n.id) as comment_count
    FROM newsfeed n 
    ORDER BY created_at DESC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Marketing & Feed Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <style>
        body { background-color: #0f172a; color: #fff; }
        .feed-card, .create-post-card { 
            background: rgba(30, 41, 59, 0.7); /* Consistent Glass Effect */
            backdrop-filter: blur(12px); 
            border: 1px solid rgba(255,255,255,0.1); 
            border-radius: 16px; 
            margin-bottom: 25px; 
            overflow: hidden; 
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
        }
        .create-post-card { border-color: rgba(0, 210, 211, 0.3); }
        
        .admin-comment-box { 
            background: rgba(0,0,0,0.3); 
            padding: 10px 15px; 
            border-radius: 10px; 
            margin-top: 8px; 
            font-size: 0.85rem; 
            display: flex; align-items: center; justify-content: space-between;
            border-left: 3px solid #00d2d3;
        }
        .sticker-mini { width: 40px; height: auto; }
        .sticker-icon { width: 40px; height: 40px; cursor: pointer; transition: transform 0.2s; margin-right: 8px; }
        .sticker-icon:hover { transform: scale(1.2); }
        .scroll-stickers { overflow-x: auto; white-space: nowrap; padding-bottom: 5px; }
        
        /* Select Box Styling */
        select option { background: #152e35; color: #fff; }
    </style>
</head>
<body>

    <div class="wrapper">
        <?php include 'includes/sidebar.php'; ?>

        <div id="content">
            <?php include 'includes/header.php'; ?>
            
            <div class="container-fluid">
                <div class="row justify-content-center">
                    <div class="col-md-8 col-lg-7">
                        
                        <div class="create-post-card p-4">
                            <h5 class="mb-3 text-white fw-bold"><i class="fas fa-bullhorn text-warning me-2"></i>Create New Post</h5>
                            
                            <form action="action/newsfeed_action.php" method="POST" enctype="multipart/form-data">
                                <textarea name="content" class="form-control bg-dark text-white border-secondary mb-3" rows="3" placeholder="What's happening at school today?" required style="resize: none;"></textarea>
                                
                                <div class="row mb-3">
                                    <div class="col-md-7 mb-2">
                                        <div class="input-group">
                                            <span class="input-group-text bg-dark border-secondary text-white-50"><i class="fas fa-image"></i></span>
                                            <input type="file" name="media" class="form-control bg-dark text-white border-secondary" accept="image/*,video/*">
                                        </div>
                                    </div>
                                    
                                    <div class="col-md-5">
                                        <select name="target_audience" class="form-select bg-dark text-white border-secondary fw-bold text-center" style="cursor: pointer;">
                                            <option value="all">🌍 Everyone</option>
                                            <option value="student">🎓 Students Only</option>
                                            <option value="teacher">👨‍🏫 Teachers Only</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="d-flex justify-content-between align-items-center pt-2 border-top border-secondary">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" name="allow_comments" id="ac" checked style="cursor: pointer;">
                                        <label class="form-check-label text-white-50 small user-select-none" for="ac">Allow Comments</label>
                                    </div>

                                    <button type="submit" name="post_news" class="btn btn-info fw-bold px-4 rounded-pill shadow-sm">
                                        Publish Post <i class="fas fa-paper-plane ms-2"></i>
                                    </button>
                                </div>
                            </form>
                        </div>

                        <h5 class="text-white-50 mb-3 ps-2 border-start border-4 border-info"> &nbsp;Recent Posts & Moderation</h5>

                        <?php while($row = $posts->fetch_assoc()): ?>
                            <div class="feed-card" id="post-<?php echo $row['id']; ?>">
                                
                                <div class="p-3 d-flex align-items-center border-bottom border-secondary bg-dark bg-opacity-25">
                                    <div class="bg-info rounded-circle d-flex align-items-center justify-content-center fw-bold text-dark" style="width:45px; height:45px; border:2px solid #fff;">
                                        <?php echo substr($row['posted_by'],0,1); ?>
                                    </div>
                                    <div class="ms-3">
                                        <h6 class="text-white mb-0 fw-bold">
                                            <?php echo htmlspecialchars($row['posted_by']); ?>
                                            <i class="fas fa-check-circle text-info small ms-1" title="Verified"></i>
                                        </h6>
                                        <small class="text-white-50" style="font-size: 0.75rem;">
                                            <?php echo date('d M Y, h:i A', strtotime($row['created_at'])); ?> 
                                            • <span class="badge bg-secondary text-light rounded-pill ms-1"><?php echo ucfirst($row['target_audience']); ?></span>
                                        </small>
                                    </div>
                                    
                                    <div class="ms-auto d-flex gap-2">
                                        <a href="action/newsfeed_action.php?toggle_comments_id=<?php echo $row['id']; ?>" class="btn btn-sm <?php echo ($row['allow_comments']) ? 'btn-outline-warning' : 'btn-outline-success'; ?> rounded-pill" title="Toggle Comments">
                                            <i class="fas <?php echo ($row['allow_comments']) ? 'fa-comment-slash' : 'fa-comment'; ?>"></i>
                                        </a>

                                        <a href="#" onclick="confirmDeletePost(<?php echo $row['id']; ?>)" class="btn btn-sm btn-outline-danger rounded-circle" title="Delete Post">
                                            <i class="fas fa-trash-alt"></i>
                                        </a>
                                    </div>
                                </div>

                                <div class="p-3 text-white">
                                    <?php echo nl2br(htmlspecialchars($row['content'])); ?>
                                </div>
                                
                                <?php if($row['media_type'] != 'none'): ?>
                                    <div class="bg-black text-center">
                                        <?php if($row['media_type'] == 'image'): ?>
                                            <img src="<?php echo $row['media_file']; ?>" class="img-fluid" style="max-height:450px; width: auto;">
                                        <?php else: ?>
                                            <video controls class="w-100" style="max-height:450px;">
                                                <source src="<?php echo $row['media_file']; ?>" type="video/mp4">
                                            </video>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>

                                <div class="px-3 py-2 text-white-50 small border-top border-secondary d-flex gap-3">
                                    <span><i class="fas fa-heart text-danger"></i> <?php echo $row['like_count']; ?> Likes</span>
                                    <span><i class="fas fa-comment text-info"></i> <?php echo $row['comment_count']; ?> Comments</span>
                                    <span class="ms-auto text-warning">
                                        <i class="fas <?php echo ($row['allow_comments']) ? 'fa-lock-open' : 'fa-lock'; ?>"></i>
                                        <?php echo ($row['allow_comments']) ? 'Comments On' : 'Off'; ?>
                                    </span>
                                </div>

                                <div class="p-3 bg-black bg-opacity-25 border-top border-secondary">
                                    <div class="mb-3" style="max-height: 300px; overflow-y: auto;">
                                        <?php 
                                            $pid = $row['id'];
                                            $comments = $conn->query("SELECT c.*, u.username, u.role FROM post_comments c JOIN users u ON c.user_id = u.id WHERE post_id = $pid ORDER BY created_at ASC");
                                            
                                            if($comments->num_rows > 0):
                                                while($com = $comments->fetch_assoc()):
                                        ?>
                                            <div class="admin-comment-box">
                                                <div class="text-white">
                                                    <span class="badge bg-secondary me-1" style="font-size:0.6rem;"><?php echo ucfirst($com['role']); ?></span>
                                                    <strong class="text-info"><?php echo $com['username']; ?>:</strong> 
                                                    
                                                    <?php if($com['sticker_url']): ?>
                                                        <br><img src="<?php echo $com['sticker_url']; ?>" class="sticker-mini mt-1" title="Sticker">
                                                    <?php else: ?>
                                                        <span class="text-white-50 ms-1"><?php echo htmlspecialchars($com['comment_text']); ?></span>
                                                    <?php endif; ?>
                                                </div>
                                                <a href="action/newsfeed_action.php?delete_comment=<?php echo $com['id']; ?>" class="text-danger opacity-75 hover-opacity-100" onclick="return confirm('Remove this comment?')"><i class="fas fa-times"></i></a>
                                            </div>
                                        <?php endwhile; else: ?>
                                            <p class="text-white-50 small fst-italic ms-2 mb-0">No comments yet.</p>
                                        <?php endif; ?>
                                    </div>

                                    <?php if($row['allow_comments']): ?>
                                        <form action="action/newsfeed_action.php" method="POST">
                                            <input type="hidden" name="post_id" value="<?php echo $row['id']; ?>">
                                            <input type="hidden" name="page" value="marketing.php">
                                            <input type="hidden" name="sticker_url" id="sticker-input-<?php echo $row['id']; ?>">

                                            <div class="collapse mb-2" id="stickers-<?php echo $row['id']; ?>">
                                                <div class="card card-body bg-dark border-secondary p-2">
                                                    <div class="scroll-stickers">
                                                        <img src="https://cdn-icons-png.flaticon.com/128/742/742751.png" class="sticker-icon" onclick="selectSticker(this, <?php echo $row['id']; ?>)">
                                                        <img src="https://cdn-icons-png.flaticon.com/128/742/742752.png" class="sticker-icon" onclick="selectSticker(this, <?php echo $row['id']; ?>)">
                                                        <img src="https://cdn-icons-png.flaticon.com/128/742/742920.png" class="sticker-icon" onclick="selectSticker(this, <?php echo $row['id']; ?>)">
                                                        <img src="https://cdn-icons-png.flaticon.com/128/725/725107.png" class="sticker-icon" onclick="selectSticker(this, <?php echo $row['id']; ?>)">
                                                        <img src="https://cdn-icons-png.flaticon.com/128/478/478544.png" class="sticker-icon" onclick="selectSticker(this, <?php echo $row['id']; ?>)">
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="input-group">
                                                <button type="button" class="btn btn-dark border-secondary text-warning" data-bs-toggle="collapse" data-bs-target="#stickers-<?php echo $row['id']; ?>">
                                                    <i class="far fa-smile"></i>
                                                </button>
                                                <input type="text" name="comment_text" class="form-control bg-dark text-white border-secondary small" placeholder="Write a reply..." id="text-input-<?php echo $row['id']; ?>">
                                                <button type="submit" name="submit_comment" class="btn btn-info btn-sm fw-bold"><i class="fas fa-paper-plane"></i></button>
                                            </div>
                                        </form>
                                    <?php else: ?>
                                        <div class="text-center text-white-50 small"><i class="fas fa-lock me-1"></i> Comments locked.</div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endwhile; ?>

                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        document.getElementById('sidebarCollapse').addEventListener('click', function () {
            document.getElementById('sidebar').classList.toggle('active');
        });

        function confirmDeletePost(id) {
            Swal.fire({
                title: 'Delete Post?', text: "Cannot be undone!", icon: 'warning',
                showCancelButton: true, confirmButtonColor: '#d33', confirmButtonText: 'Yes, delete it!', background: '#152e35', color: '#fff'
            }).then((result) => {
                if (result.isConfirmed) { window.location.href = "action/newsfeed_action.php?delete_post=" + id; }
            })
        }

        function selectSticker(img, postId) {
            document.getElementById('sticker-input-' + postId).value = img.src;
            var textInput = document.getElementById('text-input-' + postId);
            textInput.value = ""; textInput.placeholder = "Sticker selected!"; textInput.disabled = true; 
            img.style.border = "2px solid #00d2d3"; img.style.borderRadius = "50%";
        }

        <?php if(isset($_SESSION['success'])): ?>
            Swal.fire({ icon: 'success', title: 'Success', text: '<?php echo $_SESSION['success']; ?>', background: '#152e35', color: '#fff', timer: 2000, showConfirmButton: false });
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>
    </script>
</body>
</html>