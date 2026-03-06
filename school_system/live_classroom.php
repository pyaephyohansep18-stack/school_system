<?php
session_start();
include 'core/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php"); exit();
}

$user_role = $_SESSION['role']; 
$user_id = $_SESSION['user_id'];
$page = 'live_classroom';

$classes_res = $conn->query("SELECT * FROM classes"); 

// Fetch Logic
if ($user_role == 'student') {
    $std_data = $conn->query("SELECT class_id FROM students WHERE id = $user_id")->fetch_assoc();
    $my_class_id = $std_data['class_id'] ?? 0;

    $sql = "SELECT vc.*, c.class_name, u.full_name as teacher_name 
            FROM virtual_classes vc 
            JOIN classes c ON vc.class_id = c.id 
            JOIN users u ON vc.teacher_id = u.id 
            WHERE vc.class_id = $my_class_id 
            ORDER BY vc.start_time DESC";
} else {
    $sql = "SELECT vc.*, c.class_name, u.full_name as teacher_name 
            FROM virtual_classes vc 
            JOIN classes c ON vc.class_id = c.id 
            JOIN users u ON vc.teacher_id = u.id 
            ORDER BY vc.start_time DESC";
}
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Live Classroom - School ERP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <script src='https://meet.jit.si/external_api.js'></script> 
    <style>
        body { background-color: #0f172a; color: #fff; }
        .live-card {
            background: rgba(30, 41, 59, 0.7);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 16px; padding: 25px; margin-bottom: 25px;
            transition: all 0.3s ease; position: relative; overflow: hidden;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .live-card:hover { transform: translateY(-5px); border-color: #00d2d3; }
        .badge-live { background: #ef4444; color: white; padding: 5px 12px; border-radius: 50px; font-size: 0.75rem; font-weight: bold; animation: pulse-red 2s infinite; }
        @keyframes pulse-red { 0% { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.7); } 70% { box-shadow: 0 0 0 10px rgba(239, 68, 68, 0); } 100% { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0); } }
        .modal-content-dark { background: #1e293b; border: 1px solid rgba(255,255,255,0.1); color: #fff; }
        #jitsi-container { width: 100%; height: 600px; background: #000; border-radius: 0 0 10px 10px; }
    </style>
</head>
<body>

    <div class="wrapper">
        <?php include 'includes/sidebar.php'; ?>

        <div id="content">
            <?php include 'includes/header.php'; ?>

            <div class="container-fluid">
                <div class="d-flex justify-content-between align-items-end mb-4 border-bottom border-secondary pb-3">
                    <div>
                        <h6 class="text-info text-uppercase mb-1">Virtual Learning</h6>
                        <h3 class="fw-bold text-white mb-0"><i class="fas fa-satellite-dish me-2 text-danger"></i> Live Classroom</h3>
                    </div>
                    <?php if($user_role != 'student'): ?>
                    <button class="btn btn-info fw-bold text-dark shadow-lg px-4" data-bs-toggle="modal" data-bs-target="#createClassModal">
                        <i class="fas fa-plus-circle me-2"></i> Create Class
                    </button>
                    <?php endif; ?>
                </div>

                <div class="row">
                    <?php if ($result->num_rows > 0): ?>
                        <?php while($row = $result->fetch_assoc()): 
                            $now = date('Y-m-d H:i:s');
                            $is_live = ($row['start_time'] <= $now);
                            
                            // Platform Icon Logic
                            $icon = "fa-video";
                            $p_color = "text-info";
                            if($row['platform'] == 'Zoom') { $icon = "fa-video"; $p_color = "text-primary"; }
                            elseif($row['platform'] == 'Google Meet') { $icon = "fa-google"; $p_color = "text-warning"; }
                        ?>
                        <div class="col-md-6 col-xl-4">
                            <div class="live-card" style="border-left: 4px solid <?php echo ($row['platform'] == 'Zoom') ? '#2d8cf0' : '#00d2d3'; ?>;">
                                <div class="d-flex justify-content-between align-items-start mb-3">
                                    <span class="badge bg-dark border border-secondary text-info"><?php echo $row['class_name']; ?></span>
                                    <?php if($is_live): ?>
                                        <span class="badge-live">LIVE NOW</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary text-white-50">Upcoming</span>
                                    <?php endif; ?>
                                </div>
                                
                                <h4 class="text-white fw-bold mb-2"><?php echo $row['topic']; ?></h4>
                                <div class="mb-3 text-white-50"><i class="fas fa-chalkboard-teacher me-2 text-warning"></i> <?php echo $row['teacher_name']; ?></div>
                                <div class="mb-4 text-white"><i class="far fa-clock me-2"></i> <?php echo date('d M, h:i A', strtotime($row['start_time'])); ?></div>
                                <div class="mb-3 small text-white-50"><i class="fas <?php echo $icon; ?> me-1 <?php echo $p_color; ?>"></i> Platform: <?php echo $row['platform']; ?></div>

                                <?php if($row['platform'] == 'Jitsi'): ?>
                                    <button onclick="startMeeting('<?php echo $row['meeting_code']; ?>', '<?php echo addslashes($row['topic']); ?>', '<?php echo htmlspecialchars($_SESSION['username']); ?>')" class="btn btn-outline-info w-100 fw-bold rounded-pill">
                                        <i class="fas fa-video me-2"></i> Join Class (In-App)
                                    </button>
                                <?php else: ?>
                                    <a href="<?php echo $row['join_url']; ?>" target="_blank" class="btn btn-primary w-100 fw-bold rounded-pill">
                                        <i class="fas fa-external-link-alt me-2"></i> Join via <?php echo $row['platform']; ?>
                                    </a>
                                <?php endif; ?>

                                <?php if($user_role != 'student'): ?>
                                    <a href="action/virtual_action.php?delete=<?php echo $row['id']; ?>" class="btn btn-sm btn-link text-danger mt-3 w-100 text-decoration-none" onclick="return confirm('End class?')"><i class="fas fa-trash-alt me-1"></i> End Class</a>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="col-12 text-center py-5"><h4 class="text-white-50">No Classes Scheduled</h4></div>
                    <?php endif; ?>
                </div>

            </div>
        </div>
    </div>

    <div class="modal fade" id="createClassModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content modal-content-dark">
                <div class="modal-header border-0"><h5 class="modal-title fw-bold">Schedule Live Class</h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
                <form method="POST" action="action/virtual_action.php">
                    <div class="modal-body pt-0">
                        <div class="mb-3">
                            <label class="form-label text-white-50 small">Topic</label>
                            <input type="text" name="topic" class="form-control bg-dark text-white border-secondary" required placeholder="e.g. Science">
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-white-50 small">Target Class</label>
                            <select name="class_id" class="form-select bg-dark text-white border-secondary" required>
                                <?php $classes_res->data_seek(0); while($c = $classes_res->fetch_assoc()) { echo "<option value='".$c['id']."'>".$c['class_name']."</option>"; } ?>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label text-white-50 small">Platform</label>
                            <select name="platform" class="form-select bg-dark text-white border-secondary" id="platformSelect" onchange="toggleLinkInput()">
                                <option value="Jitsi">Jitsi Meet (In-App Free)</option>
                                <option value="Zoom">Zoom Meeting</option>
                                <option value="Google Meet">Google Meet</option>
                                <option value="Other">Other Link</option>
                            </select>
                        </div>

                        <div class="mb-3" id="linkInputGroup" style="display:none;">
                            <label class="form-label text-white-50 small">Meeting Link (URL)</label>
                            <input type="url" name="join_url" class="form-control bg-dark text-white border-secondary" placeholder="Paste Zoom/Meet link here...">
                        </div>

                        <div class="mb-3"><label class="form-label text-white-50 small">Start Time</label><input type="datetime-local" name="start_time" class="form-control bg-dark text-white border-secondary" required></div>
                    </div>
                    <div class="modal-footer border-0"><button type="submit" name="create_meeting" class="btn btn-info w-100 fw-bold">Schedule</button></div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="videoModal" data-bs-backdrop="static" tabindex="-1">
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content bg-black">
                <div class="modal-header border-0 py-2 bg-dark"><h6 class="modal-title text-white" id="meetingTitle">Live</h6><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" onclick="endCall()"></button></div>
                <div class="modal-body p-0"><div id="jitsi-container"></div></div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById('sidebarCollapse').addEventListener('click', function () { document.getElementById('sidebar').classList.toggle('active'); });

        // Show/Hide Link Input based on Platform
        function toggleLinkInput() {
            var platform = document.getElementById('platformSelect').value;
            var linkGroup = document.getElementById('linkInputGroup');
            if (platform === 'Jitsi') {
                linkGroup.style.display = 'none';
            } else {
                linkGroup.style.display = 'block';
                document.querySelector('input[name="join_url"]').required = true;
            }
        }

        let api = null;
        function startMeeting(roomName, topic, userName) {
            document.getElementById('meetingTitle').innerText = topic;
            var myModal = new bootstrap.Modal(document.getElementById('videoModal'));
            myModal.show();
            const domain = 'meet.jit.si';
            const options = {
                roomName: roomName, width: '100%', height: 600, parentNode: document.querySelector('#jitsi-container'),
                userInfo: { displayName: userName }, configOverwrite: { startWithAudioMuted: true }
            };
            api = new JitsiMeetExternalAPI(domain, options);
            api.addEventListeners({ videoConferenceLeft: function () { myModal.hide(); document.querySelector('#jitsi-container').innerHTML = ""; } });
        }
        function endCall() { if(api) { api.dispose(); document.querySelector('#jitsi-container').innerHTML = ""; } }
    </script>
</body>
</html>