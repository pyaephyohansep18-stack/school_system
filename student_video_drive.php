<?php
session_start();
include 'core/db.php';

// --- 1. SETTINGS & SESSION ---
date_default_timezone_set('Asia/Yangon');
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'student') {
    header("Location: index.php"); exit();
}

$student_id = $_SESSION['user_id'];
$today = date('Y-m-d');

// Get Student's Class ID
$stu_info = $conn->query("SELECT class_id FROM students WHERE id = $student_id")->fetch_assoc();
$my_class_id = !empty($stu_info['class_id']) ? $stu_info['class_id'] : 0;

$active_vol = isset($_GET['volume_id']) ? intval($_GET['volume_id']) : 0;
$active_folder = isset($_GET['folder_id']) ? intval($_GET['folder_id']) : 0;

// --- 2. PERMISSION LOGIC ---
function getPermissionLevel($conn, $vol_id, $stu_id, $cls_id, $today) {
    // Check Root Access
    $sql = "SELECT * FROM drive_permissions WHERE volume_id = $vol_id AND folder_id = 0 
            AND ( (access_type='student' AND target_id=$stu_id) OR (access_type='class' AND target_id=$cls_id) )
            AND (expiry_date IS NULL OR expiry_date >= '$today')";
    $res = $conn->query($sql);
    if($res->num_rows > 0) return ($res->fetch_assoc()['permission_scope'] == 1) ? 'FULL' : 'PARTIAL';
    
    // Check Folder Access
    $sql_f = "SELECT id FROM drive_permissions WHERE volume_id = $vol_id AND folder_id > 0
              AND ( (access_type='student' AND target_id=$stu_id) OR (access_type='class' AND target_id=$cls_id) )
              AND (expiry_date IS NULL OR expiry_date >= '$today')";
    return ($conn->query($sql_f)->num_rows > 0) ? 'PARTIAL' : 'NONE';
}

function getAllowedFolders($conn, $vol_id, $stu_id, $cls_id, $today) {
    $ids = [];
    $sql = "SELECT folder_id FROM drive_permissions WHERE volume_id = $vol_id AND folder_id > 0
            AND ( (access_type='student' AND target_id=$stu_id) OR (access_type='class' AND target_id=$cls_id) )
            AND (expiry_date IS NULL OR expiry_date >= '$today')";
    $res = $conn->query($sql);
    while($row = $res->fetch_assoc()) $ids[] = $row['folder_id'];
    return $ids;
}

// --- 3. FETCH DATA ---
$vol_data = null;
$folder_data = null;
$access_level = 'NONE';
$allowed_folders = [];

// Fetch All Volumes (For Sidebar/List)
$vol_query = "SELECT DISTINCT v.* FROM drive_volumes v 
              JOIN drive_permissions p ON v.id = p.volume_id 
              WHERE ( (p.access_type='student' AND p.target_id=$student_id) OR (p.access_type='class' AND p.target_id=$my_class_id) )
              AND (p.expiry_date IS NULL OR p.expiry_date >= '$today')
              ORDER BY v.created_at DESC";
$volumes_list = $conn->query($vol_query);

if($active_vol > 0) {
    $vol_data = $conn->query("SELECT * FROM drive_volumes WHERE id=$active_vol")->fetch_assoc();
    $access_level = getPermissionLevel($conn, $active_vol, $student_id, $my_class_id, $today);
    
    if($access_level == 'NONE') { header("Location: student_video_drive.php"); exit(); }
    if($access_level == 'PARTIAL') $allowed_folders = getAllowedFolders($conn, $active_vol, $student_id, $my_class_id, $today);

    if($active_folder > 0) {
        if($access_level == 'PARTIAL' && !in_array($active_folder, $allowed_folders)) {
            header("Location: student_video_drive.php?volume_id=$active_vol"); exit();
        }
        $folder_data = $conn->query("SELECT * FROM drive_folders WHERE id=$active_folder")->fetch_assoc();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Telegram Drive</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --tg-bg: #0e1621;
            --tg-header: #17212b;
            --tg-hover: #202b36;
            --tg-accent: #5288c1;
            --tg-text: #f5f5f5;
            --tg-text-meta: #7f91a4;
            --tg-bubble: #182533;
            --tg-border: #0e1621;
        }
        body { background-color: var(--tg-bg); color: var(--tg-text); font-family: 'Roboto', sans-serif; overflow: hidden; height: 100vh; margin: 0; }
        
        /* LAYOUT */
        .app-container { display: flex; height: 100vh; }
        
        /* SIDEBAR (Volumes List) */
        .sidebar { width: 350px; background: var(--tg-header); border-right: 1px solid #000; display: flex; flex-direction: column; }
        .sidebar-header { padding: 10px 15px; display: flex; gap: 15px; align-items: center; }
        .search-box { background: #242f3d; border: none; border-radius: 20px; color: #fff; padding: 8px 15px; width: 100%; font-size: 0.9rem; }
        .search-box:focus { outline: none; background: #242f3d; }
        
        .chat-list { overflow-y: auto; flex-grow: 1; }
        .chat-item { display: flex; padding: 10px 15px; cursor: pointer; transition: 0.2s; border-radius: 10px; margin: 2px 5px; }
        .chat-item:hover { background: var(--tg-hover); }
        .chat-item.active { background: var(--tg-accent); }
        .chat-avatar { width: 50px; height: 50px; border-radius: 50%; background: linear-gradient(45deg, #ff7675, #d63031); color: #fff; display: flex; align-items: center; justify-content: center; font-size: 1.2rem; font-weight: bold; flex-shrink: 0; }
        .chat-info { margin-left: 10px; flex-grow: 1; overflow: hidden; }
        .chat-name { font-weight: 500; margin-bottom: 3px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .chat-meta { font-size: 0.85rem; color: var(--tg-text-meta); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .chat-item.active .chat-meta { color: rgba(255,255,255,0.8); }

        /* MAIN CONTENT (Files) */
        .main-view { flex-grow: 1; display: flex; flex-direction: column; background-image: url('https://web.telegram.org/img/bg_0.png'); background-size: cover; position: relative; }
        .main-view::before { content: ""; position: absolute; top:0; left:0; width:100%; height:100%; background: rgba(14, 22, 33, 0.9); z-index: 0; }
        
        .top-bar { background: var(--tg-header); padding: 10px 20px; display: flex; align-items: center; justify-content: space-between; z-index: 10; cursor: pointer; border-bottom: 1px solid #000; }
        .back-btn { color: var(--tg-text-meta); font-size: 1.2rem; margin-right: 15px; display: none; cursor: pointer; }
        .chat-title h5 { margin: 0; font-size: 1rem; font-weight: 600; }
        .chat-title span { font-size: 0.8rem; color: var(--tg-text-meta); }

        .message-area { flex-grow: 1; overflow-y: auto; padding: 20px; z-index: 1; display: flex; flex-direction: column; gap: 10px; }
        
        /* BUBBLES */
        .bubble { background: var(--tg-bubble); border-radius: 10px; padding: 10px; max-width: 400px; position: relative; box-shadow: 0 1px 2px rgba(0,0,0,0.3); align-self: flex-start; }
        
        /* Folder Bubble */
        .folder-bubble { display: flex; align-items: center; cursor: pointer; padding: 12px; min-width: 250px; transition: 0.2s; }
        .folder-bubble:hover { background: var(--tg-hover); }
        .f-icon { width: 40px; height: 40px; background: rgba(82, 136, 193, 0.2); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: var(--tg-accent); font-size: 1.2rem; margin-right: 15px; }
        
        /* Media Grid */
        .media-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 5px; }
        .media-item { position: relative; aspect-ratio: 1; border-radius: 5px; overflow: hidden; cursor: pointer; background: #000; }
        .media-item img, .media-item video { width: 100%; height: 100%; object-fit: cover; }
        .play-icon { position: absolute; top:50%; left:50%; transform: translate(-50%,-50%); color: #fff; font-size: 2rem; opacity: 0.8; text-shadow: 0 0 10px rgba(0,0,0,0.5); }
        .duration-badge { position: absolute; bottom: 5px; right: 5px; background: rgba(0,0,0,0.6); color: #fff; font-size: 0.7rem; padding: 2px 5px; border-radius: 3px; }

        /* File Bubble */
        .file-bubble { display: flex; align-items: center; gap: 15px; }
        .file-icon-circle { width: 45px; height: 45px; background: var(--tg-accent); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #fff; font-size: 1.5rem; flex-shrink: 0; }
        .file-info h6 { margin: 0; font-size: 0.95rem; color: var(--tg-accent); }
        .file-info span { font-size: 0.8rem; color: var(--tg-text-meta); }

        /* MOBILE RESPONSIVE */
        @media (max-width: 768px) {
            .sidebar { width: 100%; position: absolute; z-index: 100; height: 100%; transition: 0.3s; }
            .sidebar.hidden { transform: translateX(-100%); }
            .back-btn { display: block; }
            .bubble { max-width: 85%; }
        }

        /* Modal */
        .modal-content { background: var(--tg-header); color: #fff; border-radius: 15px; }
        .modal-header { border-bottom: 1px solid rgba(0,0,0,0.2); }
        .btn-close { filter: invert(1); }
    </style>
</head>
<body>

<div class="app-container">
    
    <div class="sidebar <?php echo ($active_vol > 0) ? 'hidden' : ''; ?>" id="sidebar">
        <div class="sidebar-header">
            <a href="student_portal.php?tab=home" class="text-secondary"><i class="fas fa-arrow-left"></i></a>
            <input type="text" class="search-box" placeholder="Search" onkeyup="filterChats(this)">
        </div>
        <div class="chat-list" id="chatList">
            <?php if($volumes_list->num_rows > 0): while($v = $volumes_list->fetch_assoc()): 
                $isActive = ($v['id'] == $active_vol) ? 'active' : '';
                // Random Gradient for Avatar
                $colors = ['#3498db', '#9b59b6', '#e67e22', '#2ecc71', '#e74c3c'];
                $bg = $colors[$v['id'] % count($colors)];
            ?>
                <div class="chat-item <?php echo $isActive; ?>" onclick="window.location.href='student_video_drive.php?volume_id=<?php echo $v['id']; ?>'">
                    <div class="chat-avatar" style="background: <?php echo $bg; ?>"><?php echo strtoupper(substr($v['volume_name'], 0, 1)); ?></div>
                    <div class="chat-info">
                        <div class="d-flex justify-content-between">
                            <div class="chat-name"><?php echo htmlspecialchars($v['volume_name']); ?></div>
                            <div class="chat-meta"><?php echo date('H:i', strtotime($v['created_at'])); ?></div>
                        </div>
                        <div class="chat-meta"><?php echo htmlspecialchars($v['description']); ?></div>
                    </div>
                </div>
            <?php endwhile; else: ?>
                <div class="text-center p-4 text-white-50"><small>No channels found.</small></div>
            <?php endif; ?>
        </div>
    </div>

    <div class="main-view">
        
        <?php if($active_vol > 0): ?>
            <div class="top-bar">
                <div class="d-flex align-items-center">
                    <?php 
                        $back_link = ($active_folder > 0) ? "?volume_id=$active_vol" : "student_video_drive.php";
                    ?>
                    <div class="back-btn" onclick="window.location.href='<?php echo $back_link; ?>'"><i class="fas fa-arrow-left"></i></div>
                    
                    <div class="chat-title">
                        <h5><?php echo ($active_folder > 0) ? htmlspecialchars($folder_data['folder_name']) : htmlspecialchars($vol_data['volume_name']); ?></h5>
                        <span><?php echo ($active_folder > 0) ? 'Folder' : 'Channel'; ?> • <?php echo ($access_level == 'FULL') ? 'Full Access' : 'Limited Access'; ?></span>
                    </div>
                </div>
                <div><i class="fas fa-search text-secondary"></i></div>
            </div>

            <div class="message-area">
                
                <?php if($active_folder == 0): 
                    $f_sql = "SELECT * FROM drive_folders WHERE volume_id=$active_vol";
                    $f_res = $conn->query($f_sql);
                    if($f_res->num_rows > 0):
                ?>
                    <div class="bubble p-0 overflow-hidden" style="width: 100%; max-width: 100%; background: transparent; box-shadow: none;">
                        <h6 class="text-info small px-2 mb-2">FOLDERS</h6>
                        <?php while($fd = $f_res->fetch_assoc()):
                            if( ($access_level == 'FULL') || in_array($fd['id'], $allowed_folders) ):
                        ?>
                            <div class="bubble folder-bubble mb-2" onclick="window.location.href='student_video_drive.php?volume_id=<?php echo $active_vol; ?>&folder_id=<?php echo $fd['id']; ?>'">
                                <div class="f-icon"><i class="fas fa-folder"></i></div>
                                <div>
                                    <div class="text-white fw-bold"><?php echo htmlspecialchars($fd['folder_name']); ?></div>
                                    <small class="text-white-50">Folder</small>
                                </div>
                            </div>
                        <?php endif; endwhile; ?>
                    </div>
                <?php endif; endif; ?>

                <?php 
                    $file_sql = "SELECT * FROM drive_files WHERE volume_id=$active_vol" . (($active_folder > 0) ? " AND folder_id=$active_folder" : " AND folder_id IS NULL");
                    $files = $conn->query($file_sql);
                    
                    if(($access_level == 'FULL' || $active_folder > 0) && $files->num_rows > 0): 
                ?>
                    <div class="text-center"><span class="badge bg-secondary bg-opacity-50 rounded-pill mb-3"><?php echo date('F d'); ?></span></div>
                    
                    <div class="bubble p-1" style="max-width: 100%; background: transparent; box-shadow: none;">
                        <div class="media-grid">
                            <?php 
                            // First Pass: Images & Videos
                            while($f = $files->fetch_assoc()):
                                $ftype = isset($f['file_type']) ? $f['file_type'] : 'file';
                                if($ftype == 'video' || $ftype == 'image'):
                            ?>
                                <div class="media-item" onclick="<?php echo ($ftype=='video') ? "playVideo('".$f['file_path']."')" : "viewImage('".$f['file_path']."')"; ?>">
                                    <?php if($ftype == 'video'): ?>
                                        <video src="<?php echo $f['file_path']; ?>#t=1.0" preload="metadata"></video>
                                        <div class="play-icon"><i class="fas fa-play-circle"></i></div>
                                        <div class="duration-badge"><?php echo $f['file_size']; ?></div>
                                    <?php else: ?>
                                        <img src="<?php echo $f['file_path']; ?>">
                                    <?php endif; ?>
                                </div>
                            <?php endif; endwhile; ?>
                        </div>
                    </div>

                    <?php 
                        $files->data_seek(0); // Reset pointer
                        while($f = $files->fetch_assoc()):
                            $ftype = isset($f['file_type']) ? $f['file_type'] : 'file';
                            $ext = strtolower(pathinfo($f['file_name'], PATHINFO_EXTENSION));
                            if($ftype == 'file'):
                                $icon = 'fa-file';
                                if($ext == 'pdf') $icon = 'fa-file-pdf';
                                elseif(in_array($ext, ['doc','docx'])) $icon = 'fa-file-word';
                                elseif(in_array($ext, ['xls','xlsx'])) $icon = 'fa-file-excel';
                                elseif(in_array($ext, ['zip','rar'])) $icon = 'fa-file-archive';
                    ?>
                        <div class="bubble file-bubble mb-2 cursor-pointer" onclick="window.open('<?php echo $f['file_path']; ?>', '_blank')">
                            <div class="file-icon-circle"><i class="fas <?php echo $icon; ?>"></i></div>
                            <div class="file-info">
                                <h6><?php echo htmlspecialchars($f['file_name']); ?></h6>
                                <span><?php echo $f['file_size']; ?> • <?php echo date('h:i A', strtotime($f['created_at'])); ?></span>
                            </div>
                            <div class="ms-auto text-info"><i class="fas fa-download"></i></div>
                        </div>
                    <?php endif; endwhile; ?>

                <?php elseif($active_folder > 0 || $f_res->num_rows == 0): ?>
                    <div class="text-center py-5">
                        <div style="width: 100px; height: 100px; background: rgba(255,255,255,0.05); border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; margin-bottom: 10px;">
                            <i class="fas fa-ghost fa-3x text-secondary"></i>
                        </div>
                        <p class="text-white-50">No files here yet...</p>
                    </div>
                <?php endif; ?>

            </div>

        <?php else: ?>
            <div class="d-none d-md-flex align-items-center justify-content-center h-100 flex-column">
                <div style="background: #242f3d; padding: 20px; border-radius: 50%; margin-bottom: 20px;">
                    <i class="fas fa-comments fa-3x text-secondary"></i>
                </div>
                <h5 class="text-white-50">Select a channel to start learning</h5>
            </div>
        <?php endif; ?>

    </div>
</div>

<div class="modal fade" id="videoModal" tabindex="-1">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content bg-black border-0">
            <div class="modal-body p-0 text-center position-relative">
                <button type="button" class="btn-close btn-close-white position-absolute top-0 end-0 m-3" data-bs-dismiss="modal" onclick="stopVideo()" style="z-index:10;"></button>
                <video id="mainPlayer" controls style="width:100%; max-height:90vh; outline:none;"><source src="" type="video/mp4"></video>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="imgModal" tabindex="-1">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content bg-transparent border-0 shadow-none">
            <div class="modal-body p-0 text-center position-relative">
                <button type="button" class="btn-close btn-close-white position-absolute top-0 end-0 m-3" data-bs-dismiss="modal"></button>
                <img id="previewImg" src="" style="max-width:100%; max-height:95vh; border-radius: 5px;">
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    function filterChats(input) {
        let val = input.value.toLowerCase();
        document.querySelectorAll('.chat-item').forEach(el => {
            let name = el.querySelector('.chat-name').innerText.toLowerCase();
            el.style.display = name.includes(val) ? "flex" : "none";
        });
    }

    const vModal = new bootstrap.Modal(document.getElementById('videoModal'));
    const iModal = new bootstrap.Modal(document.getElementById('imgModal'));
    const player = document.getElementById('mainPlayer');

    function playVideo(src) { player.src = src; vModal.show(); player.play(); }
    function stopVideo() { player.pause(); player.src = ""; }
    function viewImage(src) { document.getElementById('previewImg').src = src; iModal.show(); }
    
    document.getElementById('videoModal').addEventListener('hidden.bs.modal', stopVideo);
</script>
</body>
</html>