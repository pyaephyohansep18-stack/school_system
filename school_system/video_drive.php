<?php
session_start();
include 'core/db.php';

// --- AJAX API ---
if (isset($_GET['action']) && $_GET['action'] == 'get_access_list') {
    $vol_id = intval($_GET['vol_id']);
    $folder_id = isset($_GET['folder_id']) ? intval($_GET['folder_id']) : 0;
    
    $html = '<div class="list-group list-group-flush" style="background: transparent;">';
    
    $sql = "";
    if ($folder_id > 0) {
        $sql = "SELECT * FROM drive_permissions WHERE (volume_id=$vol_id AND folder_id=0 AND permission_scope=1) OR (volume_id=$vol_id AND folder_id=$folder_id)";
    } else {
        $sql = "SELECT * FROM drive_permissions WHERE volume_id=$vol_id AND folder_id=0";
    }

    $res = $conn->query($sql);

    if ($res->num_rows > 0) {
        while ($row = $res->fetch_assoc()) {
            $name = ""; $sub = ""; $icon = ""; $badge = ""; $date_badge = "";

            if ($row['access_type'] == 'class') {
                $c = $conn->query("SELECT class_name FROM classes WHERE id=" . $row['target_id'])->fetch_assoc();
                $name = htmlspecialchars($c['class_name']);
                $sub = "Class";
                $icon = '<div class="avatar-circle bg-info text-dark"><i class="fas fa-users"></i></div>';
            } else {
                $s = $conn->query("SELECT full_name, admission_no, photo FROM students WHERE id=" . $row['target_id'])->fetch_assoc();
                $name = htmlspecialchars($s['full_name']);
                $sub = htmlspecialchars($s['admission_no']);
                $photo = !empty($s['photo']) ? $s['photo'] : "assets/img/default_user.png";
                $icon = '<img src="'.$photo.'" class="avatar-circle">';
            }

            if ($row['permission_scope'] == 1) {
                $badge = '<span class="badge bg-success bg-opacity-25 text-success border border-success border-opacity-25 rounded-pill me-1">Full</span>';
            } else {
                $badge = '<span class="badge bg-warning bg-opacity-25 text-warning border border-warning border-opacity-25 rounded-pill me-1">Folder</span>';
            }

            if($row['expiry_date'] == NULL) {
                $date_badge = '<span class="badge bg-primary bg-opacity-25 text-primary border border-primary border-opacity-25 rounded-pill">Forever</span>';
            } else {
                $date_badge = '<span class="badge bg-danger bg-opacity-25 text-danger border border-danger border-opacity-25 rounded-pill">Until: '.$row['expiry_date'].'</span>';
            }

            $html .= '
            <div class="list-group-item d-flex align-items-center justify-content-between px-2 py-3" style="background-color: transparent !important; border-bottom: 1px solid rgba(255,255,255,0.1) !important; color: white !important;">
                <div class="d-flex align-items-center">
                    '.$icon.'
                    <div class="ms-3">
                        <h6 class="mb-0 text-white fw-bold">'.$name.'</h6>
                        <small class="text-white-50">'.$sub.'</small>
                    </div>
                </div>
                <div class="text-end">'.$badge.'<div class="mt-1">'.$date_badge.'</div></div>
            </div>';
        }
    } else {
        $html .= '<div class="text-center py-5 text-white-50"><i class="fas fa-user-slash fa-2x mb-3"></i><p>No members found.</p></div>';
    }
    $html .= '</div>';
    echo $html; exit(); 
}

// --- MAIN PAGE ---
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'teacher'])) { header("Location: index.php"); exit(); }
$page = 'video_drive'; 
$active_vol = isset($_GET['volume_id']) ? intval($_GET['volume_id']) : 0;
$active_folder = isset($_GET['folder_id']) ? intval($_GET['folder_id']) : 0;
$volumes = $conn->query("SELECT * FROM drive_volumes ORDER BY created_at DESC");
$classes = $conn->query("SELECT * FROM classes ORDER BY class_name ASC");
$students = $conn->query("SELECT * FROM students WHERE status='active' ORDER BY full_name ASC");
$vol_data = ($active_vol > 0) ? $conn->query("SELECT * FROM drive_volumes WHERE id=$active_vol")->fetch_assoc() : null;
$folder_data = ($active_folder > 0) ? $conn->query("SELECT * FROM drive_folders WHERE id=$active_folder")->fetch_assoc() : null;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Video Drive</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/@sweetalert2/theme-dark@4/dark.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <style>
        :root { --bg-dark: #0f172a; --card-bg: rgba(30, 41, 59, 0.7); --neon-blue: #00d2d3; }
        body { font-family: 'Outfit', sans-serif; background: var(--bg-dark); color: #fff; }
        .drive-card { background: var(--card-bg); border: 1px solid rgba(255,255,255,0.08); border-radius: 16px; padding: 20px; transition: 0.3s; position: relative; overflow: hidden; height: 100%; cursor: pointer; }
        .drive-card:hover { transform: translateY(-5px); border-color: var(--neon-blue); box-shadow: 0 10px 30px rgba(0, 210, 211, 0.15); }
        .icon-box { width: 50px; height: 50px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; margin-bottom: 15px; }
        .vol-icon { background: rgba(0, 210, 211, 0.1); color: var(--neon-blue); }
        .folder-icon { background: rgba(255, 193, 7, 0.1); color: #ffc107; }
        .file-icon-box { font-size: 3rem; margin-bottom: 10px; }
        .f-pdf { color: #ff7675; } .f-xls { color: #2ecc71; } .f-doc { color: #3498db; } .f-zip { color: #f1c40f; } .f-file { color: #95a5a6; }
        .img-preview { width: 100%; height: 150px; object-fit: cover; border-radius: 10px; opacity: 0.8; transition: 0.3s; }
        .drive-card:hover .img-preview { opacity: 1; transform: scale(1.05); }
        .search-input { background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.1); color: #fff; border-radius: 30px; padding: 10px 20px; width: 250px; }
        /* Modal Fixes */
        .modal-content { background: #1e293b !important; border: 1px solid rgba(255,255,255,0.1); color: #fff; }
        .modal-header, .modal-footer { border-color: rgba(255,255,255,0.1) !important; }
        .form-control, .form-select { background: #0f172a; border: 1px solid rgba(255,255,255,0.1); color: #fff; }
        .checkbox-list { max-height: 250px; overflow-y: auto; background: rgba(0,0,0,0.2); border-radius: 8px; padding: 10px; }
        .nav-tabs .nav-link { color: rgba(255,255,255,0.6); border: none; }
        .nav-tabs .nav-link.active { background: transparent !important; color: var(--neon-blue) !important; border-bottom: 2px solid var(--neon-blue); }
        .avatar-circle { width: 40px; height: 40px; border-radius: 50%; object-fit: cover; display: flex; align-items: center; justify-content: center; font-size: 1.2rem; }
        .video-wrapper { position: relative; border-radius: 10px; overflow: hidden; aspect-ratio: 16/9; background: #000; }
        .play-btn { position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); width: 40px; height: 40px; background: rgba(255,255,255,0.2); border-radius: 50%; display: flex; align-items: center; justify-content: center; backdrop-filter: blur(5px); }
    </style>
</head>
<body>

<div class="wrapper d-flex">
    <?php include 'includes/sidebar.php'; ?>
    <div id="content" class="flex-grow-1">
        <?php include 'includes/header.php'; ?>

        <div class="container-fluid p-4">
            <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-0 align-items-center">
                        <li class="breadcrumb-item"><a href="video_drive.php" class="text-white-50 text-decoration-none"><i class="fas fa-hdd me-2"></i>Drive</a></li>
                        <?php if($active_vol > 0): ?><li class="breadcrumb-item"><a href="video_drive.php?volume_id=<?php echo $active_vol; ?>" class="text-info text-decoration-none"><?php echo htmlspecialchars($vol_data['volume_name']); ?></a></li><?php endif; ?>
                        <?php if($active_folder > 0): ?><li class="breadcrumb-item active text-white"><?php echo htmlspecialchars($folder_data['folder_name']); ?></li><?php endif; ?>
                    </ol>
                </nav>
                <div class="d-flex gap-2">
                    <input type="text" id="globalSearch" class="search-input me-2" placeholder="Search..." onkeyup="filterGrid()">
                    <?php if($active_vol == 0): ?>
                        <button class="btn btn-info fw-bold" data-bs-toggle="modal" data-bs-target="#newVolModal"><i class="fas fa-plus"></i> Vol</button>
                    <?php else: ?>
                        <?php if($active_folder == 0): ?>
                            <button class="btn btn-outline-warning" data-bs-toggle="modal" data-bs-target="#permModal"><i class="fas fa-user-lock"></i> Access</button>
                            <button class="btn btn-outline-light" data-bs-toggle="modal" data-bs-target="#newFolderModal"><i class="fas fa-folder-plus"></i> Folder</button>
                        <?php endif; ?>
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#uploadModal"><i class="fas fa-cloud-upload-alt"></i> Upload</button>
                    <?php endif; ?>
                </div>
            </div>

            <div class="row g-4" id="driveGrid">
                <?php if($active_vol == 0): ?>
                    <?php if($volumes->num_rows > 0): while($v = $volumes->fetch_assoc()): ?>
                        <div class="col-xl-3 col-lg-4 col-md-6 grid-item">
                            <div class="drive-card" onclick="window.location.href='video_drive.php?volume_id=<?php echo $v['id']; ?>'">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div class="icon-box vol-icon"><i class="fas fa-box-open"></i></div>
                                    <div class="d-flex gap-2">
                                        <button class="btn btn-sm btn-dark text-info border-0 rounded-circle" onclick="event.stopPropagation(); showMembers(<?php echo $v['id']; ?>, 0, '<?php echo htmlspecialchars($v['volume_name']); ?>')"><i class="fas fa-users"></i></button>
                                        <button class="btn btn-sm btn-dark text-danger border-0 rounded-circle" onclick="confirmDelete(event, 'action/drive_action.php?delete_vol=<?php echo $v['id']; ?>')"><i class="fas fa-trash"></i></button>
                                    </div>
                                </div>
                                <h5 class="fw-bold mb-1 item-name"><?php echo htmlspecialchars($v['volume_name']); ?></h5>
                                <p class="text-white-50 small text-truncate"><?php echo $v['description']; ?></p>
                            </div>
                        </div>
                    <?php endwhile; else: ?><div class="col-12 text-center text-white-50 py-5">No volumes found.</div><?php endif; ?>

                <?php else: ?>
                    <?php if($active_folder == 0): $folders = $conn->query("SELECT * FROM drive_folders WHERE volume_id=$active_vol"); while($fd = $folders->fetch_assoc()): ?>
                        <div class="col-xl-3 col-lg-4 col-md-6 grid-item">
                            <div class="drive-card p-3" onclick="window.location.href='video_drive.php?volume_id=<?php echo $active_vol; ?>&folder_id=<?php echo $fd['id']; ?>'">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <div class="icon-box folder-icon mb-0 me-3" style="width:40px;height:40px;font-size:1.2rem;"><i class="fas fa-folder"></i></div>
                                    <div class="d-flex gap-1">
                                        <button class="btn btn-sm btn-dark text-warning border-0 rounded-circle" onclick="event.stopPropagation(); showMembers(<?php echo $active_vol; ?>, <?php echo $fd['id']; ?>, '<?php echo htmlspecialchars($fd['folder_name']); ?>')"><i class="fas fa-users"></i></button>
                                        <button class="btn btn-sm btn-dark text-danger border-0 rounded-circle" onclick="confirmDelete(event, 'action/drive_action.php?delete_folder=<?php echo $fd['id']; ?>&vol=<?php echo $active_vol; ?>')"><i class="fas fa-trash"></i></button>
                                    </div>
                                </div>
                                <h6 class="mb-0 fw-bold item-name"><?php echo htmlspecialchars($fd['folder_name']); ?></h6>
                            </div>
                        </div>
                    <?php endwhile; endif; ?>

                    <?php 
                    $query_file = "SELECT * FROM drive_files WHERE volume_id=$active_vol" . (($active_folder > 0) ? " AND folder_id=$active_folder" : " AND folder_id IS NULL");
                    $files = $conn->query($query_file);
                    if($files->num_rows > 0): while($f = $files->fetch_assoc()): 
                        $ftype = isset($f['file_type']) ? $f['file_type'] : 'file';
                        $ext = strtolower(pathinfo($f['file_name'], PATHINFO_EXTENSION));
                    ?>
                        <div class="col-xl-3 col-lg-4 col-md-6 grid-item">
                            <div class="drive-card p-0">
                                <?php if($ftype == 'video'): ?>
                                    <div class="p-2 pb-0 position-relative"><div class="video-wrapper"><video src="<?php echo $f['file_path']; ?>#t=1.0" preload="metadata"></video><div class="play-btn" onclick="playVideo('<?php echo htmlspecialchars($f['file_name']); ?>', '<?php echo $f['file_path']; ?>')"><i class="fas fa-play text-white"></i></div></div></div>
                                <?php elseif($ftype == 'image'): ?>
                                    <div class="p-2 pb-0 text-center"><div style="overflow:hidden;border-radius:10px;"><img src="<?php echo $f['file_path']; ?>" class="img-preview" onclick="viewImage('<?php echo $f['file_path']; ?>')"></div></div>
                                <?php else: 
                                    $ic = 'fa-file f-file';
                                    if(in_array($ext, ['pdf'])) $ic='fa-file-pdf f-pdf'; elseif(in_array($ext, ['xls','xlsx'])) $ic='fa-file-excel f-xls'; elseif(in_array($ext, ['doc','docx'])) $ic='fa-file-word f-doc';
                                ?>
                                    <div class="p-4 pb-0 text-center cursor-pointer" onclick="window.open('<?php echo $f['file_path']; ?>','_blank')"><i class="far <?php echo $ic; ?> file-icon-box"></i></div>
                                <?php endif; ?>
                                
                                <button class="btn btn-sm btn-dark bg-opacity-75 text-danger rounded-circle position-absolute top-0 end-0 m-3" style="z-index:10" onclick="confirmDelete(event, 'action/drive_action.php?delete_file=<?php echo $f['id']; ?>&vol=<?php echo $active_vol; ?>&folder=<?php echo $active_folder; ?>')"><i class="fas fa-trash"></i></button>
                                <div class="p-3"><h6 class="text-white mb-1 text-truncate item-name"><?php echo htmlspecialchars($f['file_name']); ?></h6></div>
                            </div>
                        </div>
                    <?php endwhile; endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/drive_modals.php'; // Or paste modals directly here ?>
<div class="modal fade" id="permModal" tabindex="-1"><div class="modal-dialog modal-lg modal-dialog-centered"><div class="modal-content"><div class="modal-header"><h5 class="modal-title">Grant Access</h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div><div class="modal-body">
    <ul class="nav nav-tabs mb-3"><li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#byClass" onclick="setAccessType('class')">By Class</button></li><li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#byStudent" onclick="setAccessType('student')">By Student</button></li></ul>
    <form method="POST" action="action/drive_action.php" id="permForm"><input type="hidden" name="volume_id" value="<?php echo $active_vol; ?>"><input type="hidden" name="access_type" id="accessTypeInput" value="class">
        <div class="tab-content">
            <div class="tab-pane fade show active" id="byClass"><input type="text" class="form-control mb-2 form-control-sm" placeholder="Search..." onkeyup="filterList('classSearch', 'classList')"><div class="checkbox-list" id="classList"><?php $classes->data_seek(0); while($cls = $classes->fetch_assoc()): ?><div class="checkbox-item"><input class="form-check-input me-2" type="checkbox" name="target_ids[]" value="<?php echo $cls['id']; ?>"><label class="text-white small"><?php echo htmlspecialchars($cls['class_name']); ?></label></div><?php endwhile; ?></div></div>
            <div class="tab-pane fade" id="byStudent"><input type="text" id="studentSearch" class="form-control mb-2 form-control-sm" placeholder="Search..." onkeyup="filterList('studentSearch', 'studentList')"><div class="checkbox-list" id="studentList"><?php $students->data_seek(0); while($std = $students->fetch_assoc()): ?><div class="checkbox-item"><input class="form-check-input me-2" type="checkbox" name="target_ids[]" value="<?php echo $std['id']; ?>"><label class="text-white small"><?php echo htmlspecialchars($std['full_name']); ?></label></div><?php endwhile; ?></div></div>
        </div>
        <div class="row mt-3"><div class="col-6"><h6 class="text-info small fw-bold">SCOPE</h6><div class="form-check"><input class="form-check-input" type="radio" name="permission_scope" id="sAll" value="1" checked onchange="toggleFolder(false)"><label class="text-white small" for="sAll">Full Volume</label></div><div class="form-check"><input class="form-check-input" type="radio" name="permission_scope" id="sSel" value="0" onchange="toggleFolder(true)"><label class="text-white small" for="sSel">Folders Only</label></div><div id="folderArea" style="display:none;" class="checkbox-list mt-2" style="height:100px"><?php $vol_folders = $conn->query("SELECT * FROM drive_folders WHERE volume_id=$active_vol"); while($vf = $vol_folders->fetch_assoc()): ?><div class="checkbox-item"><input class="form-check-input me-2" type="checkbox" name="folder_ids[]" value="<?php echo $vf['id']; ?>"><small class="text-white"><?php echo $vf['folder_name']; ?></small></div><?php endwhile; ?></div></div>
        <div class="col-6"><h6 class="text-warning small fw-bold">DURATION</h6><div class="form-check"><input class="form-check-input" type="radio" name="access_duration" id="dPerm" value="permanent" checked onchange="toggleDate(false)"><label class="text-white small" for="dPerm">Permanent</label></div><div class="form-check"><input class="form-check-input" type="radio" name="access_duration" id="dLim" value="limited" onchange="toggleDate(true)"><label class="text-white small" for="dLim">Set Expiry</label></div><div id="dateArea" style="display:none;"><input type="date" name="expiry_date" class="form-control form-control-sm mt-2"></div></div></div>
        <div class="mt-3 text-end"><button type="submit" name="assign_permission" class="btn btn-primary btn-sm">Grant</button></div>
    </form>
</div></div></div></div>

<div class="modal fade" id="uploadModal" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><form class="modal-content" method="POST" action="action/drive_action.php" enctype="multipart/form-data"><input type="hidden" name="volume_id" value="<?php echo $active_vol; ?>"><input type="hidden" name="folder_id" value="<?php echo $active_folder; ?>"><div class="modal-header"><h5 class="modal-title">Upload File</h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div><div class="modal-body"><input type="file" name="drive_file" class="form-control" required></div><div class="modal-footer"><button type="submit" name="upload_file" class="btn btn-primary">Upload</button></div></form></div></div>
<div class="modal fade" id="newVolModal" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><form class="modal-content" method="POST" action="action/drive_action.php"><div class="modal-header"><h5 class="modal-title">New Volume</h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div><div class="modal-body"><input type="text" name="volume_name" class="form-control mb-3" placeholder="Name" required><textarea name="description" class="form-control" placeholder="Desc"></textarea></div><div class="modal-footer"><button type="submit" name="create_volume" class="btn btn-info">Create</button></div></form></div></div>
<div class="modal fade" id="newFolderModal" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><form class="modal-content" method="POST" action="action/drive_action.php"><input type="hidden" name="volume_id" value="<?php echo $active_vol; ?>"><div class="modal-header"><h5 class="modal-title">New Folder</h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div><div class="modal-body"><input type="text" name="folder_name" class="form-control" placeholder="Name" required></div><div class="modal-footer"><button type="submit" name="create_folder" class="btn btn-warning">Create</button></div></form></div></div>
<div class="modal fade" id="membersModal" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><div class="modal-content"><div class="modal-header"><h5 class="modal-title">Access List</h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div><div class="modal-body p-0" id="membersListBody"></div></div></div></div>
<div class="modal fade" id="videoPreviewModal" tabindex="-1"><div class="modal-dialog modal-xl modal-dialog-centered"><div class="modal-content bg-black"><div class="modal-header border-0 py-1"><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" onclick="stopVideo()"></button></div><div class="modal-body p-0 text-center"><video id="mainPlayer" controls style="width:100%;max-height:80vh;"></video></div></div></div></div>
<div class="modal fade" id="imgPreviewModal" tabindex="-1"><div class="modal-dialog modal-xl modal-dialog-centered"><div class="modal-content bg-transparent border-0"><div class="modal-body p-0 text-center"><img id="previewImg" src="" style="max-width:100%;max-height:90vh;border-radius:10px;"></div></div></div></div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // --- SweetAlert Logic ---
    <?php if(isset($_SESSION['success'])): ?>
        Swal.fire({ icon: 'success', title: 'Success!', text: '<?php echo $_SESSION['success']; ?>', background: '#1e293b', color: '#fff', confirmButtonColor: '#00d2d3' });
        <?php unset($_SESSION['success']); ?>
    <?php endif; ?>
    
    <?php if(isset($_SESSION['error'])): ?>
        Swal.fire({ icon: 'error', title: 'Error!', text: '<?php echo $_SESSION['error']; ?>', background: '#1e293b', color: '#fff', confirmButtonColor: '#ff7675' });
        <?php unset($_SESSION['error']); ?>
    <?php endif; ?>

    function confirmDelete(e, url) {
        e.stopPropagation(); e.preventDefault();
        Swal.fire({
            title: 'Are you sure?', text: "You won't be able to revert this!", icon: 'warning',
            showCancelButton: true, confirmButtonColor: '#d33', cancelButtonColor: '#3085d6',
            confirmButtonText: 'Yes, delete it!', background: '#1e293b', color: '#fff'
        }).then((result) => { if (result.isConfirmed) { window.location.href = url; } });
    }

    // --- Other Logic ---
    const memberModal = new bootstrap.Modal(document.getElementById('membersModal'));
    function showMembers(volId, folderId, name) {
        document.getElementById('membersListBody').innerHTML = '<div class="text-center py-5 text-white-50">Loading...</div>';
        memberModal.show();
        fetch(`video_drive.php?action=get_access_list&vol_id=${volId}&folder_id=${folderId}`)
            .then(res => res.text()).then(html => { document.getElementById('membersListBody').innerHTML = html; });
    }
    
    function setAccessType(type) { document.getElementById('accessTypeInput').value = type; }
    function toggleFolder(show) { document.getElementById('folderArea').style.display = show ? 'block' : 'none'; }
    function toggleDate(show) { document.getElementById('dateArea').style.display = show ? 'block' : 'none'; }
    function filterList(inp, lst) { let v = document.getElementById(inp).value.toLowerCase(); document.querySelectorAll('#'+lst+' .checkbox-item').forEach(el=>{ el.style.display = el.innerText.toLowerCase().includes(v) ? 'block' : 'none'; }); }
    function filterGrid() { let v = document.getElementById('globalSearch').value.toLowerCase(); document.querySelectorAll('.grid-item').forEach(el=>{ el.style.display = el.querySelector('.item-name').innerText.toLowerCase().includes(v) ? 'block' : 'none'; }); }
    
    function playVideo(t, s) { document.getElementById('mainPlayer').src = s; new bootstrap.Modal(document.getElementById('videoPreviewModal')).show(); }
    function stopVideo() { document.getElementById('mainPlayer').pause(); }
    function viewImage(s) { document.getElementById('previewImg').src = s; new bootstrap.Modal(document.getElementById('imgPreviewModal')).show(); }
</script>
</body>
</html>