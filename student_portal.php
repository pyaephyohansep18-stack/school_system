<?php
session_start();
include 'core/db.php';

// --- 1. Settings & Session ---
date_default_timezone_set('Asia/Yangon');
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'student') {
    header("Location: index.php"); exit();
}

$student_id = $_SESSION['user_id'];
$username = $_SESSION['username'];
$photo = !empty($_SESSION['photo']) ? $_SESSION['photo'] : "https://ui-avatars.com/api/?name=".urlencode($username)."&background=00d2d3&color=fff";
$today = date('Y-m-d');

// --- 2. Student Info & Class Logic ---
$stu_info = $conn->query("SELECT s.*, c.class_name, c.class_teacher_id 
                          FROM students s 
                          LEFT JOIN classes c ON s.class_id = c.id 
                          WHERE s.id = $student_id")->fetch_assoc();

$my_class_id = !empty($stu_info['class_id']) ? $stu_info['class_id'] : 0;
$class_name = !empty($stu_info['class_name']) ? $stu_info['class_name'] : 'General';
$full_name = $stu_info['full_name'];

// --- 3. Chat Group Logic ---
$class_group_id = 0;
if ($my_class_id > 0) {
    $group_name = "Class: " . $class_name;
    $grp_check = $conn->query("SELECT id FROM chat_groups WHERE group_name = '$group_name' LIMIT 1");
    if ($grp_check->num_rows > 0) {
        $class_group_id = $grp_check->fetch_assoc()['id'];
    }
}

// --- 4. Attendance Logic ---
$check_res = $conn->query("SELECT * FROM attendance WHERE student_id = $student_id AND date = '$today'");
$already_checked_in = ($check_res->num_rows > 0);

if (isset($_POST['mark_attendance'])) {
    $lat = $_POST['latitude'];
    $long = $_POST['longitude'];
    $time = date('H:i:s');
    $status = (date('H:i') <= '09:00') ? 'present' : 'late'; 
    
    $stmt = $conn->prepare("INSERT INTO attendance (student_id, date, check_in_time, status, location_lat, location_long) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("isssss", $student_id, $today, $time, $status, $lat, $long);
    if ($stmt->execute()) { header("Location: student_portal.php?status=success"); exit(); }
}

// --- 5. DATA FETCHING ---

// A. ASSIGNMENTS
$assign_sql = "SELECT a.*, s.status, s.marks, s.remarks, s.file_path as submitted_file
               FROM assignments a 
               LEFT JOIN assignment_submissions s ON a.id = s.assignment_id AND s.student_id = $student_id
               WHERE a.class_id = $my_class_id 
               ORDER BY a.due_date DESC";
$assign_res = $conn->query($assign_sql);

$pending_assignments = [];
$completed_assignments = [];
$pending_count = 0;

if($assign_res) {
    while($row = $assign_res->fetch_assoc()) {
        if(empty($row['status'])) {
            $pending_assignments[] = $row;
            $pending_count++;
        } else {
            $completed_assignments[] = $row;
        }
    }
}

// B. INVOICES (Fees Logic)
// Fetch all invoices for this student
$inv_res = $conn->query("SELECT * FROM invoices WHERE student_id = $student_id ORDER BY due_date ASC");

$due_now = [];       // Overdue or Current Month
$future_schedule = []; // Future Installments
$history = [];       // Paid Invoices
$unpaid_count = 0;   // Notification Badge

if($inv_res) {
    while($row = $inv_res->fetch_assoc()) {
        if ($row['status'] == 'paid') {
            $history[] = $row;
        } else {
            $unpaid_count++;
            // Check if Due Date is <= Today OR within current month
            if ($row['due_date'] <= $today || date('Y-m', strtotime($row['due_date'])) == date('Y-m')) {
                $due_now[] = $row;
            } else {
                $future_schedule[] = $row;
            }
        }
    }
}

// C. Timetable
$schedule_date = isset($_GET['schedule_date']) ? $_GET['schedule_date'] : date('Y-m-d'); 
$day_of_week = date('l', strtotime($schedule_date)); 
$timetable_items = [];
if ($my_class_id > 0) {
    $tt_res = $conn->query("SELECT t.*, s.subject_name FROM timetables t JOIN subjects s ON t.subject_id = s.id WHERE t.class_id = $my_class_id AND t.day_of_week = '$day_of_week' ORDER BY t.start_time ASC");
    if($tt_res) { while($row = $tt_res->fetch_assoc()) $timetable_items[] = $row; }
}

// D. Live Classes
$live_res = $conn->query("SELECT vc.*, u.full_name as teacher FROM virtual_classes vc JOIN users u ON vc.teacher_id = u.id WHERE vc.class_id = $my_class_id AND vc.status != 'ended' ORDER BY vc.start_time DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Student Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&display=swap" rel="stylesheet">
    <script src='https://meet.jit.si/external_api.js'></script>
    <style>
        :root { --bg-dark: #0f172a; --card-bg: rgba(30, 41, 59, 0.7); --neon-blue: #00d2d3; --text-main: #f8fafc; }
        body { background-color: var(--bg-dark); color: var(--text-main); font-family: 'Outfit', sans-serif; padding-bottom: 100px; min-height: 100vh; }
        .glass-header { background: rgba(15, 23, 42, 0.95); padding: 15px 20px; position: sticky; top: 0; z-index: 1000; border-bottom: 1px solid rgba(255,255,255,0.1); display: flex; justify-content: space-between; align-items: center; }
        .profile-img { width: 45px; height: 45px; border-radius: 50%; border: 2px solid var(--neon-blue); object-fit: cover; }
        .premium-card { background: var(--card-bg); border: 1px solid rgba(255,255,255,0.08); border-radius: 16px; padding: 20px; margin-bottom: 15px; backdrop-filter: blur(10px); }
        
        /* Scan Button */
        .scan-container { height: 160px; display: flex; justify-content: center; align-items: center; position: relative; }
        .pulse-ring { position: absolute; width: 100%; height: 100%; border-radius: 50%; border: 1px dashed rgba(0, 210, 211, 0.3); animation: spin 10s linear infinite; z-index: 1; pointer-events: none; }
        .btn-scan { width: 120px; height: 120px; border-radius: 50%; background: radial-gradient(circle, #1e293b, #0f172a); border: 2px solid var(--neon-blue); color: var(--neon-blue); font-size: 2.5rem; display: flex; align-items: center; justify-content: center; box-shadow: 0 0 25px rgba(0, 210, 211, 0.3); z-index: 10; cursor: pointer; position: relative; }
        .btn-scan:active { transform: scale(0.95); }
        @keyframes spin { 100% { transform: rotate(360deg); } }

        /* Navigation */
        .floating-dock { position: fixed; bottom: 20px; left: 50%; transform: translateX(-50%); background: rgba(15, 23, 42, 0.95); border-radius: 25px; padding: 10px 25px; display: flex; gap: 20px; z-index: 2000; box-shadow: 0 10px 40px rgba(0,0,0,0.5); border: 1px solid rgba(255,255,255,0.1); }
        .dock-item { color: rgba(255,255,255,0.4); font-size: 1.5rem; transition: 0.3s; background: none; border: none; }
        .dock-item.active { color: var(--neon-blue); transform: translateY(-5px); }
        .tab-pane { display: none; animation: fadeInUp 0.4s ease; }
        .tab-pane.active { display: block; }
        @keyframes fadeInUp { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }

        /* Chat */
        .chat-container { height: 65vh; display: flex; flex-direction: column; }
        .chat-messages { flex: 1; overflow-y: auto; padding: 10px; background: rgba(0,0,0,0.2); border-radius: 10px; margin-bottom: 10px; }
        .msg-bubble { max-width: 80%; padding: 8px 12px; border-radius: 15px; margin-bottom: 8px; word-wrap: break-word; font-size: 0.9rem; }
        .sent .msg-bubble { background: #00d2d3; color: #000; align-self: flex-end; margin-left: auto; }
        .received .msg-bubble { background: rgba(255,255,255,0.1); color: #fff; }

        /* Status Badges */
        .status-badge { font-size: 0.7rem; padding: 4px 10px; border-radius: 12px; font-weight: bold; }
        .badge-pending { background: rgba(255, 159, 67, 0.2); color: #ff9f43; border: 1px solid rgba(255, 159, 67, 0.4); }
        .badge-success { background: rgba(46, 204, 113, 0.2); color: #2ecc71; border: 1px solid rgba(46, 204, 113, 0.4); }
    </style>
</head>
<body>

    <div class="glass-header">
        <div class="d-flex align-items-center">
            <img src="<?php echo $photo; ?>" class="profile-img me-3">
            <div>
                <h6 class="mb-0 fw-bold text-white"><?php echo htmlspecialchars($full_name); ?></h6>
                <small class="text-white-50" style="font-size:0.75rem;">
                    <?php echo ($my_class_id > 0) ? htmlspecialchars($class_name) : "<span class='text-danger'>No Class</span>"; ?>
                </small>
            </div>
        </div>
        <a href="logout.php" class="text-white-50"><i class="fas fa-power-off fa-lg"></i></a>
    </div>

    <div class="container mt-4 px-3">

        <div id="tab-home" class="tab-pane active">
            <div class="premium-card text-center position-relative overflow-hidden">
                <h6 class="text-white-50 mb-4 fw-bold">DAILY ATTENDANCE</h6>
                <div class="scan-container">
                    <div class="pulse-ring"></div>
                    <?php if($already_checked_in): ?>
                        <div class="btn-scan" style="border-color:#00ff88; color:#00ff88;">
                            <i class="fas fa-check"></i>
                        </div>
                    <?php else: ?>
                        <form method="POST" id="attendanceForm">
                            <input type="hidden" name="latitude" id="lat">
                            <input type="hidden" name="longitude" id="long">
                            <input type="hidden" name="mark_attendance" value="1">
                            <button type="button" onclick="getLocation()" class="btn-scan shadow-lg">
                                <i class="fas fa-fingerprint"></i>
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
                <p class="mt-3 mb-0 fw-bold" id="statusText">
                    <?php echo $already_checked_in ? "<span class='text-success'>You are present today!</span>" : "Tap fingerprint to check-in"; ?>
                </p>
            </div>

            <h6 class="text-white-50 mb-3 small fw-bold">QUICK ACCESS</h6>
            <div class="row g-3 mb-4">
                
                <div class="col-6">
                    <div class="premium-card p-3 text-center h-100 d-flex flex-column justify-content-center" onclick="switchTab('assignments')" style="border-color: #f39c12; cursor: pointer;">
                        <i class="fas fa-clipboard-list fa-2x text-warning mb-2"></i>
                        <h6 class="mb-0 small text-white">Assignments</h6>
                        <?php if($pending_count > 0): ?>
                            <span class="position-absolute top-0 end-0 translate-middle badge rounded-pill bg-danger" style="margin-top: 10px; margin-right: 10px;">
                                <?php echo $pending_count; ?>
                            </span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="col-6">
                    <div class="premium-card p-3 text-center h-100 d-flex flex-column justify-content-center" onclick="switchTab('fees')" style="border-color: #2ecc71; cursor: pointer;">
                        <i class="fas fa-file-invoice-dollar fa-2x text-success mb-2"></i>
                        <h6 class="mb-0 small text-white">My Fees</h6>
                        <?php if($unpaid_count > 0): ?>
                            <span class="position-absolute top-0 end-0 translate-middle badge rounded-pill bg-danger" style="margin-top: 10px; margin-right: 10px;">
                                <?php echo $unpaid_count; ?>
                            </span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="col-6">
                    <div class="premium-card p-3 text-center h-100 d-flex flex-column justify-content-center" onclick="switchTab('chat')" style="border-color: var(--neon-blue); cursor: pointer;">
                        <i class="fas fa-comments fa-2x text-info mb-2"></i>
                        <h6 class="mb-0 small text-info">Class Chat</h6>
                    </div>
                </div>

                <div class="col-6">
                    <a href="student_video_drive.php" class="text-decoration-none">
                        <div class="premium-card p-3 text-center h-100 d-flex flex-column justify-content-center" style="border-color: #e84393;">
                            <i class="fas fa-play-circle fa-2x text-danger mb-2"></i>
                            <h6 class="mb-0 small text-white">Video Drive</h6>
                        </div>
                    </a>
                </div>
            </div>
            
            <?php if($live_res && $live_res->num_rows > 0): $live_res->data_seek(0); $first_live = $live_res->fetch_assoc(); ?>
            <h6 class="text-white-50 mb-3 small fw-bold">LIVE NOW</h6>
            <div class="premium-card p-3 border-danger" style="background: rgba(220, 53, 69, 0.1);">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <span class="badge bg-danger mb-1 blink-anim">● LIVE</span>
                        <h6 class="mb-0 fw-bold text-white"><?php echo htmlspecialchars($first_live['topic']); ?></h6>
                    </div>
                    <button class="btn btn-sm btn-light rounded-pill px-3 fw-bold text-danger" onclick="switchTab('live')">Join</button>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <div id="tab-fees" class="tab-pane">
            <h5 class="fw-bold text-white mb-4">Fee Management 💳</h5>
            
            <?php if(empty($due_now) && empty($future_schedule) && empty($history)): ?>
                <div class="text-center py-5 text-white-50">No invoice records found.</div>
            <?php else: ?>

                <?php if(!empty($due_now)): ?>
                    <h6 class="text-warning small fw-bold mb-3"><i class="fas fa-exclamation-circle me-2"></i> ACTION REQUIRED</h6>
                    <?php foreach($due_now as $inv): 
                        $is_overdue = ($inv['due_date'] < $today);
                        $balance = $inv['amount'] - $inv['paid_amount'];
                        $status_badge = ($inv['status']=='partial') ? '<span class="badge bg-warning text-dark">Partial</span>' : '';
                    ?>
                    <div class="premium-card p-3 mb-3 position-relative" style="border-left: 4px solid <?php echo $is_overdue ? '#eb4d4b' : '#f39c12'; ?>; background: rgba(255, 255, 255, 0.05);">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <div class="text-danger fw-bold small mb-1">
                                    <?php echo $is_overdue ? "OVERDUE since ".date('d M', strtotime($inv['due_date'])) : "DUE by ".date('d M', strtotime($inv['due_date'])); ?>
                                </div>
                                <h6 class="text-white mb-1"><?php echo htmlspecialchars($inv['description']); ?> <?php echo $status_badge; ?></h6>
                                <h4 class="text-white fw-bold"><?php echo number_format($balance); ?> <small class="fs-6 text-white-50"><?php echo $inv['currency']; ?></small></h4>
                            </div>
                            <button onclick="openPayModal(<?php echo $inv['id']; ?>, '<?php echo number_format($balance); ?>')" class="btn btn-warning fw-bold rounded-pill shadow-sm px-4">
                                Pay Now
                            </button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>

                <?php if(!empty($future_schedule)): ?>
                    <h6 class="text-info small fw-bold mb-3 mt-4"><i class="fas fa-calendar-alt me-2"></i> UPCOMING SCHEDULE</h6>
                    <div class="premium-card p-0 overflow-hidden mb-4">
                        <div class="list-group list-group-flush bg-transparent">
                            <?php foreach($future_schedule as $inv): ?>
                            <div class="list-group-item bg-transparent text-white border-secondary d-flex justify-content-between align-items-center py-3">
                                <div class="d-flex align-items-center">
                                    <div class="me-3 text-center" style="width: 50px;">
                                        <span class="d-block small text-white-50"><?php echo date('M', strtotime($inv['due_date'])); ?></span>
                                        <span class="d-block fw-bold fs-5"><?php echo date('d', strtotime($inv['due_date'])); ?></span>
                                    </div>
                                    <div>
                                        <h6 class="mb-0 text-white"><?php echo htmlspecialchars($inv['description']); ?></h6>
                                        <small class="text-info">Upcoming</small>
                                    </div>
                                </div>
                                <div class="text-end">
                                    <span class="fw-bold"><?php echo number_format($inv['amount']); ?></span>
                                    <small class="text-white-50 d-block"><?php echo $inv['currency']; ?></small>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if(!empty($history)): ?>
                    <div class="accordion mt-4" id="historyAcc">
                        <div class="accordion-item" style="border: 1px solid rgba(255,255,255,0.1); background: transparent;">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed bg-transparent text-white-50" type="button" data-bs-toggle="collapse" data-bs-target="#collapseHistory">
                                    <i class="fas fa-history me-2"></i> View Payment History
                                </button>
                            </h2>
                            <div id="collapseHistory" class="accordion-collapse collapse" data-bs-parent="#historyAcc">
                                <div class="accordion-body">
                                    <?php foreach($history as $inv): ?>
                                    <div class="d-flex justify-content-between align-items-center border-bottom border-secondary py-2 px-3">
                                        <div>
                                            <span class="text-success"><i class="fas fa-check-circle me-1"></i> Paid</span>
                                            <small class="text-white-50 ms-2"><?php echo htmlspecialchars($inv['description']); ?></small>
                                        </div>
                                        <span class="text-white-50 text-decoration-line-through"><?php echo number_format($inv['amount']); ?> <?php echo $inv['currency']; ?></span>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

            <?php endif; ?>
        </div>

        <div id="tab-assignments" class="tab-pane">
            <h5 class="fw-bold text-white mb-4">Assignments 📝</h5>
            <h6 class="text-warning mb-3 small fw-bold border-bottom border-secondary pb-2">PENDING (<?php echo $pending_count; ?>)</h6>
            <?php if(count($pending_assignments) > 0): foreach($pending_assignments as $asg): ?>
                <div class="premium-card p-3">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <h6 class="fw-bold text-white mb-1"><?php echo htmlspecialchars($asg['title']); ?></h6>
                            <small class="text-white-50 d-block mb-2"><?php echo htmlspecialchars(substr($asg['description'], 0, 80)); ?>...</small>
                            <small class="text-danger"><i class="far fa-clock me-1"></i> Due: <?php echo date('M d', strtotime($asg['due_date'])); ?></small>
                        </div>
                        <span class="status-badge badge-pending">To Do</span>
                    </div>
                    <div class="d-flex gap-2 mt-3">
                        <?php if(!empty($asg['file_path'])): ?>
                            <a href="<?php echo $asg['file_path']; ?>" class="btn btn-sm btn-outline-light flex-grow-1" download><i class="fas fa-download"></i> File</a>
                        <?php endif; ?>
                        <button onclick="openSubmitModal(<?php echo $asg['id']; ?>, '<?php echo addslashes($asg['title']); ?>')" class="btn btn-sm btn-info flex-grow-1 fw-bold"><i class="fas fa-upload"></i> Upload</button>
                    </div>
                </div>
            <?php endforeach; else: ?>
                <p class="text-white-50 text-center py-3 small">No pending assignments.</p>
            <?php endif; ?>
        </div>

        <div id="tab-timetable" class="tab-pane">
            <h5 class="fw-bold text-white mb-3">Schedule 📅</h5>
            <div class="premium-card p-3 mb-3 d-flex justify-content-between align-items-center">
                <div>
                    <h5 class="text-info mb-0 fw-bold"><?php echo strtoupper($day_of_week); ?></h5>
                    <small class="text-white-50"><?php echo date('d M Y', strtotime($schedule_date)); ?></small>
                </div>
                <input type="date" class="form-control bg-dark text-white border-secondary w-auto" value="<?php echo $schedule_date; ?>" onchange="window.location.href='?tab=timetable&schedule_date='+this.value">
            </div>
            <?php if(count($timetable_items) > 0): foreach($timetable_items as $tt): ?>
                <div class="premium-card p-3 d-flex align-items-center">
                    <div class="text-center me-3 pe-3 border-end border-secondary">
                        <span class="d-block fw-bold text-white"><?php echo date('h:i', strtotime($tt['start_time'])); ?></span>
                        <small class="text-white-50"><?php echo date('A', strtotime($tt['start_time'])); ?></small>
                    </div>
                    <div>
                        <h6 class="fw-bold text-white mb-1"><?php echo htmlspecialchars($tt['subject_name']); ?></h6>
                        <small class="text-info"><i class="fas fa-door-open me-1"></i> Room <?php echo htmlspecialchars($tt['room_number']); ?></small>
                    </div>
                </div>
            <?php endforeach; else: ?>
                <div class="text-center py-5 text-white-50">No classes scheduled.</div>
            <?php endif; ?>
        </div>

        <div id="tab-live" class="tab-pane">
            <h5 class="fw-bold text-white mb-4">Live Classes 🔴</h5>
            <?php $live_res->data_seek(0); if($live_res && $live_res->num_rows > 0): while($vc = $live_res->fetch_assoc()): ?>
                <div class="premium-card p-3">
                    <div class="d-flex justify-content-between mb-2">
                        <span class="badge bg-primary">Jitsi Meet</span>
                        <span class="text-white-50 small"><?php echo date('h:i A', strtotime($vc['start_time'])); ?></span>
                    </div>
                    <h5 class="fw-bold text-white mb-1"><?php echo htmlspecialchars($vc['topic']); ?></h5>
                    <button onclick="startJitsi('<?php echo $vc['meeting_code']; ?>')" class="btn btn-outline-info w-100 rounded-pill fw-bold mt-3">Join Class</button>
                </div>
            <?php endwhile; else: ?>
                <div class="text-center py-5 text-white-50">No live classes active.</div>
            <?php endif; ?>
            <div id="jitsi-container" style="display:none; margin-bottom:20px; border-radius:10px; overflow:hidden;"></div>
        </div>

        <div id="tab-chat" class="tab-pane">
            <h5 class="fw-bold text-white mb-3"><i class="fas fa-users me-2 text-info"></i> <?php echo htmlspecialchars($class_name); ?></h5>
            <?php if($class_group_id > 0): ?>
                <div class="chat-container">
                    <div class="chat-messages" id="portalMsgBox"></div>
                    <form id="portalChatForm" class="d-flex gap-2">
                        <input type="hidden" name="receiver_id" value="<?php echo $class_group_id; ?>">
                        <input type="hidden" name="chat_type" value="group">
                        <input type="text" name="message" id="portalMsgInput" class="form-control bg-dark text-white border-secondary rounded-pill" placeholder="Type..." required autocomplete="off">
                        <button type="submit" class="btn btn-info rounded-circle"><i class="fas fa-paper-plane"></i></button>
                    </form>
                </div>
            <?php else: ?>
                <div class="text-center py-5 text-white-50">Group chat not available.</div>
            <?php endif; ?>
        </div>

    </div>

    <div class="modal fade" id="payModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content bg-dark text-white border-secondary">
                <div class="modal-header border-secondary">
                    <h5 class="modal-title text-success"><i class="fas fa-money-bill-wave me-2"></i> Submit Payment</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form action="action/payment_upload_action.php" method="POST" enctype="multipart/form-data">
                    <div class="modal-body">
                        <input type="hidden" name="invoice_id" id="pay_invoice_id">
                        <div class="mb-3 text-center">
                            <label class="small text-white-50">Amount to Pay</label>
                            <h3 class="text-white fw-bold" id="pay_amount_display">0</h3>
                        </div>
                        <div class="mb-3">
                            <label class="small text-white-50">Payment Method</label>
                            <select name="payment_method" class="form-select bg-dark text-white border-secondary">
                                <option value="Kpay">KBZ Pay</option>
                                <option value="Wave">Wave Money</option>
                                <option value="Bank">Bank Transfer</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="small text-white-50">Transaction ID (Last 6 digits)</label>
                            <input type="text" name="transaction_id" class="form-control bg-dark text-white border-secondary" placeholder="e.g. 123456" required>
                        </div>
                        <div class="mb-3">
                            <label class="small text-white-50">Upload Screenshot</label>
                            <input type="file" name="payment_slip" class="form-control bg-dark text-white border-secondary" required>
                        </div>
                    </div>
                    <div class="modal-footer border-0">
                        <button type="submit" name="submit_payment" class="btn btn-success w-100 fw-bold">Submit Slip</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="submitModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content bg-dark text-white border-secondary">
                <div class="modal-header border-secondary">
                    <h5 class="modal-title">Submit Assignment</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form action="action/assignment_action.php" method="POST" enctype="multipart/form-data">
                    <div class="modal-body">
                        <input type="hidden" name="assignment_id" id="sub_assign_id">
                        <p class="text-info mb-3" id="sub_assign_title"></p>
                        <div class="mb-3">
                            <label class="small text-white-50">Upload Your Work (PDF/Img)</label>
                            <input type="file" name="answer_file" class="form-control bg-dark text-white border-secondary" required>
                        </div>
                    </div>
                    <div class="modal-footer border-0">
                        <button type="submit" name="submit_assignment" class="btn btn-success w-100 fw-bold">Submit Now</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="floating-dock">
        <button class="dock-item active" onclick="switchTab('home')" id="dock-home"><i class="fas fa-home"></i></button>
        <button class="dock-item" onclick="switchTab('assignments')" id="dock-assignments"><i class="fas fa-clipboard-list"></i></button>
        <button class="dock-item" onclick="switchTab('fees')" id="dock-fees"><i class="fas fa-file-invoice-dollar"></i></button>
        <button class="dock-item" onclick="switchTab('timetable')" id="dock-timetable"><i class="fas fa-calendar-alt"></i></button>
        <button class="dock-item" onclick="switchTab('chat')" id="dock-chat"><i class="fas fa-comments"></i></button>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function switchTab(tab) {
            document.querySelectorAll('.tab-pane').forEach(t => t.classList.remove('active'));
            document.getElementById('tab-' + tab).classList.add('active');
            
            document.querySelectorAll('.dock-item').forEach(n => n.classList.remove('active'));
            let dockId = 'dock-' + tab;
            if(document.getElementById(dockId)) document.getElementById(dockId).classList.add('active');

            const url = new URL(window.location); url.searchParams.set('tab', tab); window.history.pushState({}, '', url);
            if(tab === 'chat') { startChatPolling(); } else { stopChatPolling(); }
        }

        const params = new URLSearchParams(window.location.search);
        if(params.has('tab')) switchTab(params.get('tab'));

        // Modals
        function openSubmitModal(id, title) {
            document.getElementById('sub_assign_id').value = id;
            document.getElementById('sub_assign_title').innerText = title;
            new bootstrap.Modal(document.getElementById('submitModal')).show();
        }

        function openPayModal(id, amount) {
            document.getElementById('pay_invoice_id').value = id;
            document.getElementById('pay_amount_display').innerText = amount + ' Ks';
            new bootstrap.Modal(document.getElementById('payModal')).show();
        }

        // Standard Functions
        function getLocation() {
            const btn = document.querySelector(".btn-scan");
            if (!navigator.geolocation) { alert("Geolocation not supported"); return; }
            btn.innerHTML = '<div class="spinner-border text-info spinner-border-sm" role="status"></div>';
            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    document.getElementById("lat").value = pos.coords.latitude;
                    document.getElementById("long").value = pos.coords.longitude;
                    document.getElementById("attendanceForm").submit();
                },
                (err) => { btn.innerHTML = '<i class=\"fas fa-fingerprint\"></i>'; document.getElementById("statusText").innerText = "Location required!"; }
            );
        }

        // Chat Polling
        let chatInterval = null;
        const classGroupId = <?php echo $class_group_id; ?>;
        function fetchPortalMessages() {
            if(classGroupId === 0) return;
            const fd = new FormData();
            fd.append('fetch_messages', true); fd.append('chat_id', classGroupId); fd.append('chat_type', 'group');
            fetch('action/chat_action.php', { method: 'POST', body: fd })
            .then(r => r.text()).then(html => {
                const box = document.getElementById('portalMsgBox');
                if(box.innerHTML !== html) { box.innerHTML = html; box.scrollTop = box.scrollHeight; }
            });
        }
        function startChatPolling() { fetchPortalMessages(); if(!chatInterval) chatInterval = setInterval(fetchPortalMessages, 3000); }
        function stopChatPolling() { if(chatInterval) { clearInterval(chatInterval); chatInterval = null; } }

        const chatForm = document.getElementById('portalChatForm');
        if(chatForm) {
            chatForm.addEventListener('submit', function(e) {
                e.preventDefault();
                const input = document.getElementById('portalMsgInput');
                if(!input.value.trim()) return;
                const fd = new FormData(this); fd.append('send_message', true);
                input.value = "";
                fetch('action/chat_action.php', { method: 'POST', body: fd }).then(() => fetchPortalMessages());
            });
        }

        function startJitsi(room) {
            const container = document.getElementById('jitsi-container');
            container.innerHTML = ""; container.style.display = 'block';
            new JitsiMeetExternalAPI('meet.jit.si', {
                roomName: room, width: '100%', height: 450, parentNode: container,
                userInfo: { displayName: '<?php echo htmlspecialchars($username); ?>' },
                configOverwrite: { startWithAudioMuted: true }
            });
        }
    </script>
</body>
</html>