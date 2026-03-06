<?php
session_start();
include 'core/db.php';

if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit(); }

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];
$page = 'files';

// --- GET CURRENT FOLDER ID ---
$current_folder_id = isset($_GET['folder_id']) ? (int)$_GET['folder_id'] : 0;

// --- 1. HANDLE CREATE FOLDER ---
if (isset($_POST['create_folder'])) {
    $folder_name = $_POST['folder_name'];
    $visibility = $_POST['visibility']; // 1 = Public, 0 = Private

    $stmt = $conn->prepare("INSERT INTO resources (title, is_folder, parent_folder_id, is_public, uploaded_by) VALUES (?, 1, ?, ?, ?)");
    $stmt->bind_param("siii", $folder_name, $current_folder_id, $visibility, $user_id);
    
    if($stmt->execute()) $_SESSION['success'] = "Folder created successfully!";
    header("Location: files.php?folder_id=$current_folder_id"); exit();
}

// --- 2. HANDLE FILE UPLOAD ---
if (isset($_POST['upload_file'])) {
    $title = $_POST['title'];
    $class_id = $_POST['class_id'] ?? 0;
    $subject_id = $_POST['subject_id'] ?? 0;
    $visibility = $_POST['visibility']; // 1 = Public, 0 = Private
    
    if (isset($_FILES['file']) && $_FILES['file']['error'] == 0) {
        $ext = pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION);
        $file_type = strtolower($ext);
        $new_name = "RES_" . time() . "_" . rand(100,999) . "." . $ext;
        $upload_dir = "assets/uploads/resources/";
        
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

        if (move_uploaded_file($_FILES['file']['tmp_name'], $upload_dir . $new_name)) {
            $path = $upload_dir . $new_name;
            $stmt = $conn->prepare("INSERT INTO resources (title, class_id, subject_id, file_path, file_type, uploaded_by, is_folder, parent_folder_id, is_public) VALUES (?, ?, ?, ?, ?, ?, 0, ?, ?)");
            $stmt->bind_param("siissiii", $title, $class_id, $subject_id, $path, $file_type, $user_id, $current_folder_id, $visibility);
            $stmt->execute();
            $_SESSION['success'] = "File uploaded successfully!";
        }
    }
    header("Location: files.php?folder_id=$current_folder_id"); exit();
}

// --- 3. HANDLE DELETE ---
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $check = $conn->query("SELECT * FROM resources WHERE id=$id");
    $res = $check->fetch_assoc();
    
    // Only Admin or Uploader can delete
    if ($role == 'admin' || $res['uploaded_by'] == $user_id) {
        if($res['is_folder'] == 0 && file_exists($res['file_path'])) {
            unlink($res['file_path']); // Delete physical file
        }
        // If folder, we should technically delete children too, but for simplicity just delete the entry
        $conn->query("DELETE FROM resources WHERE id=$id"); 
        $_SESSION['success'] = "Item deleted!";
    }
    header("Location: files.php?folder_id=$current_folder_id"); exit();
}

// --- 4. BREADCRUMB LOGIC (Path Navigation) ---
$breadcrumbs = [];
$temp_id = $current_folder_id;
while($temp_id != 0){
    $f = $conn->query("SELECT id, title, parent_folder_id FROM resources WHERE id=$temp_id")->fetch_assoc();
    if($f) {
        array_unshift($breadcrumbs, $f);
        $temp_id = $f['parent_folder_id'];
    } else {
        $temp_id = 0;
    }
}

// --- 5. FETCH ITEMS (FOLDERS & FILES) ---
// Condition: Parent ID matches AND (Is Public OR Is Mine)
$sql = "SELECT r.*, u.full_name as uploader 
        FROM resources r 
        JOIN users u ON r.uploaded_by = u.id 
        WHERE r.parent_folder_id = $current_folder_id 
        AND (r.is_public = 1 OR r.uploaded_by = $user_id)
        ORDER BY r.is_folder DESC, r.created_at DESC"; // Folders first
$items = $conn->query($sql);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Drive - Resource Center</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <style>
        .item-card {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            padding: 15px;
            transition: 0.3s;
            cursor: pointer;
            height: 100%;
            display: flex;
            align-items: center;
            text-decoration: none !important;
        }
        .item-card:hover {
            background: rgba(255, 255, 255, 0.15);
            transform: translateY(-3px);
            border-color: var(--accent-color);
        }
        .icon-box {
            width: 50px; height: 50px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.8rem; margin-right: 15px;
            border-radius: 10px;
        }
        .folder-icon { color: #f1c40f; background: rgba(241, 196, 15, 0.1); }
        .file-icon { color: #3498db; background: rgba(52, 152, 219, 0.1); }
        
        .breadcrumb-item a { color: #00d2d3; text-decoration: none; }
        .breadcrumb-item.active { color: rgba(255,255,255,0.5); }
        
        .private-badge { font-size: 0.6rem; background: #e74c3c; color: white; padding: 2px 6px; border-radius: 4px; margin-left: 5px; }
        .public-badge { font-size: 0.6rem; background: #2ecc71; color: white; padding: 2px 6px; border-radius: 4px; margin-left: 5px; }
    </style>
</head>
<body>
    <div class="wrapper">
        <?php include 'includes/sidebar.php'; ?>

        <div id="content">
            <?php include 'includes/header.php'; ?>

            <div class="container-fluid">
                
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h3 class="fw-bold text-white mb-0"><i class="fas fa-hdd me-2"></i> File Manager</h3>
                        <p class="text-white-50 small">Manage your private and public resources.</p>
                    </div>
                    <div class="d-flex gap-2">
                        <button class="btn btn-outline-warning fw-bold" data-bs-toggle="modal" data-bs-target="#newFolderModal">
                            <i class="fas fa-folder-plus me-2"></i> New Folder
                        </button>
                        <button class="btn btn-info fw-bold" data-bs-toggle="modal" data-bs-target="#uploadModal">
                            <i class="fas fa-cloud-upload-alt me-2"></i> Upload File
                        </button>
                    </div>
                </div>

                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb bg-dark p-2 rounded border border-secondary">
                        <li class="breadcrumb-item"><a href="files.php?folder_id=0"><i class="fas fa-home"></i> Home</a></li>
                        <?php foreach($breadcrumbs as $bc): ?>
                            <li class="breadcrumb-item"><a href="files.php?folder_id=<?php echo $bc['id']; ?>"><?php echo $bc['title']; ?></a></li>
                        <?php endforeach; ?>
                    </ol>
                </nav>

                <div class="row g-3">
                    <?php if($items->num_rows > 0): ?>
                        <?php while($item = $items->fetch_assoc()): ?>
                            <div class="col-md-6 col-lg-4 col-xl-3">
                                
                                <?php if($item['is_folder'] == 1): ?>
                                    <a href="files.php?folder_id=<?php echo $item['id']; ?>" class="item-card">
                                        <div class="icon-box folder-icon"><i class="fas fa-folder"></i></div>
                                        <div class="w-100 overflow-hidden">
                                            <div class="d-flex justify-content-between">
                                                <h6 class="text-white fw-bold mb-0 text-truncate"><?php echo $item['title']; ?></h6>
                                                <?php if($role == 'admin' || $item['uploaded_by'] == $user_id): ?>
                                                    <object><a href="files.php?delete=<?php echo $item['id']; ?>&folder_id=<?php echo $current_folder_id; ?>" class="text-danger ms-2" onclick="return confirm('Delete this folder?')"><i class="fas fa-trash small"></i></a></object>
                                                <?php endif; ?>
                                            </div>
                                            <div class="mt-1">
                                                <?php if($item['is_public']): ?>
                                                    <span class="public-badge">PUBLIC</span>
                                                <?php else: ?>
                                                    <span class="private-badge">PRIVATE</span>
                                                <?php endif; ?>
                                                <small class="text-white-50 ms-1" style="font-size: 0.7rem;"><?php echo $item['uploader']; ?></small>
                                            </div>
                                        </div>
                                    </a>

                                <?php else: ?>
                                    <div class="item-card position-relative">
                                        <div class="icon-box file-icon">
                                            <?php 
                                                $ft = $item['file_type'];
                                                $icon = "fa-file";
                                                if(in_array($ft, ['pdf'])) $icon = "fa-file-pdf text-danger";
                                                elseif(in_array($ft, ['jpg','png'])) $icon = "fa-file-image text-success";
                                                elseif(in_array($ft, ['doc','docx'])) $icon = "fa-file-word text-primary";
                                            ?>
                                            <i class="fas <?php echo $icon; ?>"></i>
                                        </div>
                                        <div class="w-100 overflow-hidden">
                                            <h6 class="text-white fw-bold mb-0 text-truncate" title="<?php echo $item['title']; ?>">
                                                <?php echo $item['title']; ?>
                                            </h6>
                                            <div class="mt-1 d-flex align-items-center">
                                                <?php if($item['is_public']): ?>
                                                    <span class="public-badge">PUBLIC</span>
                                                <?php else: ?>
                                                    <span class="private-badge">PRIVATE</span>
                                                <?php endif; ?>
                                                <a href="<?php echo $item['file_path']; ?>" download class="ms-auto text-info"><i class="fas fa-download"></i></a>
                                                
                                                <?php if($role == 'admin' || $item['uploaded_by'] == $user_id): ?>
                                                    <a href="files.php?delete=<?php echo $item['id']; ?>&folder_id=<?php echo $current_folder_id; ?>" class="text-danger ms-3" onclick="return confirm('Delete file?')"><i class="fas fa-trash"></i></a>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endif; ?>

                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="col-12 text-center py-5 text-white-50">
                            <i class="fas fa-folder-open fa-3x mb-3 opacity-25"></i>
                            <p>This folder is empty.</p>
                        </div>
                    <?php endif; ?>
                </div>

            </div>
            <?php include 'includes/footer.php'; ?>
        </div>
    </div>

    <div class="modal fade" id="newFolderModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content" style="background: #1e293b; color: #fff; border: 1px solid rgba(255,255,255,0.1);">
                <div class="modal-header border-bottom-0">
                    <h5 class="modal-title">Create New Folder</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label text-white-50 small">Folder Name</label>
                            <input type="text" name="folder_name" class="form-control bg-dark text-white border-secondary" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-white-50 small">Visibility</label>
                            <select name="visibility" class="form-select bg-dark text-white border-secondary">
                                <option value="1">🌏 Public (Everyone can see)</option>
                                <option value="0">🔒 Private (Only Me)</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer border-top-0">
                        <button type="submit" name="create_folder" class="btn btn-warning fw-bold text-dark">Create</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="uploadModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content" style="background: #1e293b; color: #fff; border: 1px solid rgba(255,255,255,0.1);">
                <div class="modal-header border-bottom-0">
                    <h5 class="modal-title">Upload File</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" enctype="multipart/form-data">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label text-white-50 small">File Name</label>
                            <input type="text" name="title" class="form-control bg-dark text-white border-secondary" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-white-50 small">Visibility</label>
                            <select name="visibility" class="form-select bg-dark text-white border-secondary">
                                <option value="1">🌏 Public (Everyone can see)</option>
                                <option value="0">🔒 Private (Only Me)</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-white-50 small">Choose File</label>
                            <input type="file" name="file" class="form-control bg-dark text-white border-secondary" required>
                        </div>
                    </div>
                    <div class="modal-footer border-top-0">
                        <button type="submit" name="upload_file" class="btn btn-info fw-bold">Upload</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>