<?php
session_start();
include 'core/db.php';

// 1. Check Session
if (!isset($_SESSION['child_id']) && $_SESSION['role'] != 'parent') {
    header("Location: index.php"); exit();
}

$child_id = $_SESSION['child_id'];
$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0; 
$today = date('Y-m-d');

// 2. Get Child Info
$child = $conn->query("SELECT s.*, c.class_name, c.section, c.class_teacher_id, 
                       u.full_name as teacher_name, u.avatar as teacher_photo,
                       b.bus_number, b.route_name 
                       FROM students s 
                       LEFT JOIN classes c ON s.class_id = c.id
                       LEFT JOIN users u ON c.class_teacher_id = u.id
                       LEFT JOIN school_buses b ON s.bus_id = b.id 
                       WHERE s.id = $child_id")->fetch_assoc();

$child_class_id = $child['class_id'];
$child_photo = !empty($child['photo']) ? $child['photo'] : "https://ui-avatars.com/api/?name=".urlencode($child['full_name'])."&background=00d2d3&color=fff";

// --- 3. NEWSFEED ---
$news_sql = "SELECT n.*, 
            (SELECT COUNT(*) FROM post_likes WHERE post_id = n.id) as like_count,
            (SELECT COUNT(*) FROM post_comments WHERE post_id = n.id) as comment_count
            FROM newsfeed n 
            WHERE target_audience IN ('all', 'parent') 
            ORDER BY created_at DESC LIMIT 20";
$newsfeed = $conn->query($news_sql);

// --- 4. EXAM ALERT ---
$theme_color = '#00d2d3';
$bg_gradient = 'linear-gradient(180deg, #0f172a 0%, #1e293b 100%)';
$exam_alert = false;
$days_left = 0;
$exam_name = "";

$check_exam = $conn->query("SELECT * FROM exams WHERE class_id = $child_class_id AND exam_date >= '$today' ORDER BY exam_date ASC LIMIT 1");
if ($check_exam->num_rows > 0) {
    $upcoming = $check_exam->fetch_assoc();
    $days_left = ceil((strtotime($upcoming['exam_date']) - strtotime($today)) / (60 * 60 * 24));
    
    if ($days_left <= 7) {
        $theme_color = '#ff4757'; 
        $bg_gradient = 'linear-gradient(180deg, #450a0a 0%, #1e293b 100%)'; 
        $exam_alert = true;
        $exam_name = $upcoming['exam_name'];
    }
}

// --- 5. DATA FETCHING ---
// Attendance
$total_days = $conn->query("SELECT COUNT(*) as c FROM attendance WHERE student_id = $child_id")->fetch_assoc()['c'];
$present = $conn->query("SELECT COUNT(*) as c FROM attendance WHERE student_id = $child_id AND status='present'")->fetch_assoc()['c'];
$p_percent = ($total_days > 0) ? round(($present / $total_days) * 100) : 0;
$att_today = $conn->query("SELECT status, check_in_time FROM attendance WHERE student_id = $child_id AND date = '$today'")->fetch_assoc();
$att_status = $att_today['status'] ?? 'None';

// Invoices (Updated Logic)
$inv_res = $conn->query("SELECT i.*, f.fee_name FROM invoices i JOIN fee_types f ON i.fee_type_id = f.id WHERE i.student_id = $child_id ORDER BY i.due_date ASC");
$invoices = [];
$due_count = 0;
if($inv_res) {
    while($row = $inv_res->fetch_assoc()) {
        $invoices[] = $row;
        if($row['status'] != 'paid') $due_count++;
    }
}

// Timetable
$selected_tt_date = isset($_GET['tt_date']) ? $_GET['tt_date'] : $today;
$day_name = date('l', strtotime($selected_tt_date));
$timetable = $conn->query("SELECT t.*, s.subject_name FROM timetables t JOIN subjects s ON t.subject_id = s.id WHERE t.class_id = $child_class_id AND t.day_of_week = '$day_name' ORDER BY t.start_time ASC");

// Exam Schedules
$exam_schedules = $conn->query("SELECT es.*, s.subject_name, e.exam_name, e.exam_date FROM exam_schedules es JOIN subjects s ON es.subject_id = s.id JOIN exams e ON es.exam_id = e.id WHERE es.class_id = $child_class_id AND e.exam_date >= '$today' ORDER BY e.exam_date ASC, es.start_time ASC");

// Teachers List
$teachers_sql = "SELECT DISTINCT u.id, u.full_name, u.role, u.avatar 
                 FROM users u 
                 JOIN timetables t ON t.teacher_id = u.id 
                 WHERE t.class_id = $child_class_id
                 UNION 
                 SELECT id, full_name, role, avatar FROM users WHERE id = '{$child['class_teacher_id']}'";
$teachers = $conn->query($teachers_sql);

// Chat Unread Count
$unread_msg = 0;
if(isset($_SESSION['user_id'])){
    $msg_check = $conn->query("SHOW TABLES LIKE 'messages'");
    if($msg_check->num_rows > 0) {
        $unread_msg = $conn->query("SELECT COUNT(*) as c FROM messages WHERE receiver_id = $user_id AND is_read = 0")->fetch_assoc()['c'];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Parent Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <style>
        :root { --primary: <?php echo $theme_color; ?>; --bg-glass: rgba(255, 255, 255, 0.05); --border-glass: rgba(255, 255, 255, 0.1); }
        html { overflow-y: scroll; scrollbar-width: thin; scrollbar-color: var(--primary) #0f172a; }
        body { background: <?php echo $bg_gradient; ?>; color: #fff; font-family: 'Segoe UI', sans-serif; min-height: 100vh; padding-bottom: 90px; overflow-x: hidden; transition: background 0.5s ease; }
        
        .glass-header { background: rgba(15, 23, 42, 0.9); backdrop-filter: blur(15px); padding: 15px 20px; position: sticky; top: 0; z-index: 1000; border-bottom: 1px solid var(--border-glass); display: flex; justify-content: space-between; align-items: center; }
        .child-profile { width: 50px; height: 50px; border-radius: 50%; border: 2px solid var(--primary); padding: 2px; object-fit: cover; }
        
        .alert-banner { background: linear-gradient(90deg, #ef4444, #b91c1c); color: white; padding: 12px; margin: 15px; border-radius: 12px; font-weight: bold; display: flex; align-items: center; box-shadow: 0 5px 15px rgba(239, 68, 68, 0.4); animation: pulse 2s infinite; cursor: pointer; }
        @keyframes pulse { 0% { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.7); } 70% { box-shadow: 0 0 0 10px rgba(239, 68, 68, 0); } 100% { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0); } }

        .glass-card { background: var(--bg-glass); border: 1px solid var(--border-glass); border-radius: 20px; padding: 20px; margin-bottom: 20px; backdrop-filter: blur(10px); box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        
        /* FACEBOOK FEED STYLE */
        .feed-card { background: #1e293b; border-radius: 15px; margin-bottom: 20px; overflow: hidden; border: 1px solid rgba(255,255,255,0.05); }
        .feed-header { padding: 15px; display: flex; align-items: center; }
        .feed-avatar { width: 40px; height: 40px; border-radius: 50%; background: var(--primary); color: #000; display: flex; align-items: center; justify-content: center; font-weight: bold; margin-right: 10px; }
        .feed-content { padding: 0 15px 15px 15px; color: #e2e8f0; font-size: 0.95rem; }
        .feed-media img, .feed-media video { width: 100%; max-height: 400px; object-fit: cover; background: #000; }
        .feed-actions { padding: 10px 15px; border-top: 1px solid rgba(255,255,255,0.1); display: flex; gap: 20px; color: #94a3b8; font-size: 0.9rem; }

        /* TEACHER LIST */
        .teacher-item { display: flex; align-items: center; padding: 12px; border-bottom: 1px solid rgba(255,255,255,0.05); cursor: pointer; transition: 0.2s; }
        .teacher-item:last-child { border-bottom: none; }
        .teacher-item:hover { background: rgba(255,255,255,0.05); }
        .t-avatar { width: 45px; height: 45px; border-radius: 50%; object-fit: cover; margin-right: 12px; border: 2px solid var(--primary); }

        .stat-circle { width: 120px; height: 120px; border-radius: 50%; border: 8px solid rgba(255,255,255,0.05); border-top: 8px solid var(--primary); display: flex; flex-direction: column; align-items: center; justify-content: center; margin: 0 auto; box-shadow: 0 0 30px rgba(0,0,0,0.3); }
        
        .floating-nav { position: fixed; bottom: 20px; left: 50%; transform: translateX(-50%); background: rgba(20, 20, 30, 0.95); backdrop-filter: blur(20px); border: 1px solid var(--border-glass); border-radius: 50px; padding: 10px 20px; display: flex; gap: 15px; z-index: 2000; box-shadow: 0 10px 40px rgba(0,0,0,0.6); width: max-content; }
        .nav-btn { color: rgba(255,255,255,0.4); font-size: 1.4rem; background: none; border: none; transition: 0.3s; position: relative; padding: 5px 10px; }
        .nav-btn.active { color: var(--primary); transform: translateY(-5px); text-shadow: 0 0 15px var(--primary); }
        
        .tab-pane { display: none; animation: slideUp 0.4s ease; }
        .tab-pane.active { display: block; }
        @keyframes slideUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
        
        #map-container { position: relative; height: 500px; width: 100%; border-radius: 15px; overflow: hidden; }
        #map { height: 100%; width: 100%; }
        
        /* FEE STYLES */
        .fee-badge { font-size: 0.7rem; padding: 3px 8px; border-radius: 10px; }
    </style>
</head>
<body>

    <div class="glass-header">
        <div class="d-flex align-items-center gap-3">
            <img src="<?php echo $child_photo; ?>" class="child-profile">
            <div>
                <small class="text-white-50 text-uppercase" style="font-size:0.7rem; letter-spacing:1px;">Parent Portal</small>
                <h6 class="fw-bold mb-0"><?php echo $child['full_name']; ?></h6>
                <small style="color:var(--primary)"><?php echo $child['class_name']; ?></small>
            </div>
        </div>
        
        <div class="d-flex gap-3 align-items-center">
            <a href="#" onclick="switchTab('contacts', document.getElementById('btn-contacts'))" class="position-relative text-white-50">
                <i class="fas fa-comment-dots fa-lg"></i>
                <?php if($unread_msg > 0): ?><span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 0.6rem;"><?php echo $unread_msg; ?></span><?php endif; ?>
            </a>
            <a href="logout.php" class="text-white-50"><i class="fas fa-power-off fa-lg"></i></a>
        </div>
    </div>

    <?php if($exam_alert): ?>
        <div class="alert-banner" onclick="switchTab('exam', document.getElementById('btn-exam'))">
            <i class="fas fa-exclamation-triangle fa-2x me-3"></i>
            <div>
                <div class="text-uppercase small" style="opacity:0.8">Exam Alert</div>
                <div>"<?php echo $exam_name; ?>" starts in <?php echo $days_left; ?> days!</div>
            </div>
            <i class="fas fa-chevron-right ms-auto"></i>
        </div>
    <?php endif; ?>

    <div class="container px-3 mt-3">

        <div id="tab-home" class="tab-pane active">
            <div class="glass-card text-center py-5">
                <h6 class="text-white-50 mb-4">TODAY'S ATTENDANCE</h6>
                <?php if($att_status == 'present'): ?>
                    <div class="stat-circle"><i class="fas fa-check fa-3x" style="color:var(--primary)"></i></div>
                    <h3 class="mt-3 fw-bold text-white">Present</h3>
                    <small class="text-white-50">Checked in at <?php echo date('h:i A', strtotime($att_today['check_in_time'])); ?></small>
                <?php else: ?>
                    <div class="stat-circle" style="border-top-color: #666;"><i class="fas fa-user-clock fa-3x text-secondary"></i></div>
                    <h3 class="mt-3 fw-bold text-white-50">Not Marked</h3>
                <?php endif; ?>
                
                <div class="row mt-5 pt-3 border-top border-secondary">
                    <div class="col-6 border-end border-secondary">
                        <h4 class="fw-bold"><?php echo $p_percent; ?>%</h4><small class="text-white-50">Attendance</small>
                    </div>
                    <div class="col-6" onclick="switchTab('fees', document.getElementById('btn-fees'))" style="cursor: pointer;">
                        <h4 class="fw-bold <?php echo ($due_count > 0) ? 'text-danger':'text-success'; ?>"><?php echo $due_count; ?></h4>
                        <small class="text-white-50">Pending Fees</small>
                    </div>
                </div>
            </div>

            <div class="row g-3">
                <div class="col-6">
                    <div class="glass-card p-3 text-center" onclick="switchTab('feed', document.getElementById('btn-feed'))" style="cursor:pointer; background: rgba(59, 130, 246, 0.1);">
                        <i class="fas fa-newspaper fa-2x text-primary mb-2"></i>
                        <h6 class="mb-0 text-white">Newsfeed</h6>
                    </div>
                </div>
                <div class="col-6">
                    <div class="glass-card p-3 text-center" onclick="switchTab('contacts', document.getElementById('btn-contacts'))" style="cursor:pointer; background: rgba(16, 185, 129, 0.1);">
                        <i class="fas fa-comments fa-2x text-success mb-2"></i>
                        <h6 class="mb-0 text-white">Teachers</h6>
                    </div>
                </div>
            </div>
        </div>

        <div id="tab-fees" class="tab-pane">
            <h5 class="fw-bold text-white mb-4">Financial Status 💳</h5>
            
            <?php 
            if(empty($invoices)): 
            ?>
                <div class="text-center py-5 text-white-50">No invoices found.</div>
            <?php 
            else: 
                // Separate Invoices
                $due_now = [];
                $future_schedule = [];
                $history = [];

                foreach($invoices as $inv) {
                    if ($inv['status'] == 'paid') {
                        $history[] = $inv;
                    } elseif ($inv['due_date'] <= $today || date('Y-m', strtotime($inv['due_date'])) == date('Y-m')) {
                        $due_now[] = $inv;
                    } else {
                        $future_schedule[] = $inv;
                    }
                }
            ?>

            <?php if(!empty($due_now)): ?>
                <h6 class="text-warning small fw-bold mb-3"><i class="fas fa-exclamation-circle me-2"></i> ACTION REQUIRED</h6>
                <?php foreach($due_now as $inv): 
                    $is_overdue = ($inv['due_date'] < $today);
                    $balance = $inv['amount'] - $inv['paid_amount'];
                ?>
                <div class="glass-card p-3 mb-3 position-relative" style="border-left: 4px solid <?php echo $is_overdue ? '#eb4d4b' : '#f39c12'; ?>;">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-danger fw-bold small mb-1">
                                <?php echo $is_overdue ? "OVERDUE since ".date('d M', strtotime($inv['due_date'])) : "DUE by ".date('d M', strtotime($inv['due_date'])); ?>
                            </div>
                            <h6 class="text-white mb-1"><?php echo htmlspecialchars($inv['fee_name']); ?></h6>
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
                <div class="glass-card p-0 overflow-hidden">
                    <div class="list-group list-group-flush bg-transparent">
                        <?php foreach($future_schedule as $inv): ?>
                        <div class="list-group-item bg-transparent text-white border-secondary d-flex justify-content-between align-items-center py-3">
                            <div class="d-flex align-items-center">
                                <div class="me-3 text-center" style="width: 50px;">
                                    <span class="d-block small text-white-50"><?php echo date('M', strtotime($inv['due_date'])); ?></span>
                                    <span class="d-block fw-bold fs-5" style="color:var(--primary)"><?php echo date('d', strtotime($inv['due_date'])); ?></span>
                                </div>
                                <div>
                                    <h6 class="mb-0 text-white"><?php echo htmlspecialchars($inv['fee_name']); ?></h6>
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
                                <div class="d-flex justify-content-between align-items-center border-bottom border-secondary py-3 px-2">
                                    <div>
                                        <span class="text-success fw-bold"><i class="fas fa-check-circle me-1"></i> Paid</span>
                                        <div class="text-white-50 small mt-1"><?php echo htmlspecialchars($inv['fee_name']); ?></div>
                                    </div>
                                    <div class="text-end">
                                        <span class="text-white-50 text-decoration-line-through"><?php echo number_format($inv['amount']); ?></span>
                                        <a href="print_receipt.php?invoice_id=<?php echo $inv['id']; ?>" target="_blank" class="btn btn-sm btn-outline-info rounded-pill ms-2"><i class="fas fa-print"></i></a>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <?php endif; ?>
        </div>

        <div id="tab-contacts" class="tab-pane">
            <h5 class="fw-bold text-white mb-4">Chat with Teachers 💬</h5>
            
            <div class="glass-card p-3 mb-4 border border-info">
                <small class="text-info text-uppercase fw-bold mb-2 d-block">Class Teacher</small>
                <?php 
                    $ct_photo = !empty($child['teacher_photo']) ? $child['teacher_photo'] : "assets/img/default_user.png";
                    if($child['class_teacher_id']): 
                ?>
                    <div class="d-flex align-items-center justify-content-between" onclick="window.location.href='chat.php?uid=<?php echo $child['class_teacher_id']; ?>'">
                        <div class="d-flex align-items-center">
                            <img src="<?php echo $ct_photo; ?>" class="t-avatar">
                            <div>
                                <h6 class="text-white mb-0 fw-bold"><?php echo $child['teacher_name']; ?></h6>
                                <small class="text-white-50">Grade Teacher</small>
                            </div>
                        </div>
                        <div class="btn btn-sm btn-info rounded-circle"><i class="fas fa-paper-plane"></i></div>
                    </div>
                <?php else: ?>
                    <p class="text-white-50 small">No class teacher assigned.</p>
                <?php endif; ?>
            </div>

            <h6 class="text-white-50 small mb-2 text-uppercase fw-bold">Subject Teachers</h6>
            <div class="glass-card p-0 overflow-hidden">
                <?php if($teachers->num_rows > 0): while($t = $teachers->fetch_assoc()): 
                    if($t['id'] == $child['class_teacher_id']) continue;
                    $t_photo = !empty($t['avatar']) ? $t['avatar'] : "assets/img/default_user.png";
                ?>
                    <div class="teacher-item" onclick="window.location.href='chat.php?uid=<?php echo $t['id']; ?>'">
                        <img src="<?php echo $t_photo; ?>" class="t-avatar">
                        <div class="flex-grow-1">
                            <h6 class="text-white mb-0 fw-bold"><?php echo $t['full_name']; ?></h6>
                            <small class="text-white-50"><?php echo ucfirst($t['role']); ?></small>
                        </div>
                        <i class="fas fa-comment text-white-50"></i>
                    </div>
                <?php endwhile; endif; ?>
            </div>
        </div>

        <div id="tab-feed" class="tab-pane">
             <div class="text-center py-5 text-white-50">Check Home for quick feed or scroll up.</div>
        </div>
        
        <div id="tab-timetable" class="tab-pane">
            <h5 class="fw-bold text-white mb-3">Schedule</h5>
             <div class="glass-card p-3">
                 <?php if($timetable->num_rows > 0): while($tt = $timetable->fetch_assoc()): ?>
                    <div class="tt-row">
                        <div class="tt-time text-info fw-bold"><?php echo date('h:i A', strtotime($tt['start_time'])); ?></div>
                        <div class="tt-info ps-3 border-start border-secondary ms-3">
                            <span class="d-block fw-bold"><?php echo $tt['subject_name']; ?></span>
                        </div>
                    </div>
                 <?php endwhile; else: echo "<p class='text-white-50'>No class.</p>"; endif; ?>
             </div>
        </div>

        <div id="tab-exam" class="tab-pane">
             <h5 class="fw-bold text-white mb-3">Exams</h5>
             <?php if($exam_schedules->num_rows > 0): while($es = $exam_schedules->fetch_assoc()): ?>
                <div class="glass-card p-3 mb-2">
                    <h6 class="text-warning mb-1"><?php echo date('d M Y', strtotime($es['exam_date'])); ?></h6>
                    <h5 class="text-white"><?php echo $es['subject_name']; ?></h5>
                    <small class="text-white-50"><?php echo date('h:i A', strtotime($es['start_time'])); ?></small>
                </div>
             <?php endwhile; endif; ?>
        </div>

        <div id="tab-bus" class="tab-pane">
             <h5 class="fw-bold text-white mb-3">Live Tracking 🚌</h5>
             <div id="map-container"><div id="map"></div></div>
        </div>

    </div>

    <div class="modal fade" id="payModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content bg-dark text-white border-secondary" style="background: #1e293b;">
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
                            <label class="small text-white-50">Upload Slip/Screenshot</label>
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

    <div class="floating-nav">
        <button class="nav-btn active" onclick="switchTab('home', this)"><i class="fas fa-home"></i></button>
        <button class="nav-btn" id="btn-feed" onclick="switchTab('feed', this)"><i class="fas fa-globe"></i></button> 
        <button class="nav-btn" onclick="switchTab('timetable', this)"><i class="fas fa-calendar-alt"></i></button>
        <button class="nav-btn" id="btn-contacts" onclick="switchTab('contacts', this)"><i class="fas fa-comments"></i></button> 
        <button class="nav-btn position-relative" id="btn-fees" onclick="switchTab('fees', this)">
            <i class="fas fa-wallet"></i>
            <?php if($due_count > 0): ?><span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 0.5rem; border: 1px solid #1e293b;"><?php echo $due_count; ?></span><?php endif; ?>
        </button>
        <button class="nav-btn" onclick="switchTab('bus', this)"><i class="fas fa-bus"></i></button>
        <button class="nav-btn" id="btn-exam" onclick="switchTab('exam', this)"><i class="fas fa-file-alt"></i></button>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        var map, marker, isMapInitialized = false;
        function initMap() { 
            if (isMapInitialized) return; 
            map = L.map('map').setView([16.8409, 96.1735], 13); 
            L.tileLayer('http://{s}.google.com/vt/lyrs=m&x={x}&y={y}&z={z}', { maxZoom: 20, subdomains: ['mt0', 'mt1', 'mt2', 'mt3'] }).addTo(map); 
            isMapInitialized = true; 
        }

        function switchTab(tabName, el) {
            document.querySelectorAll('.tab-pane').forEach(t => t.classList.remove('active'));
            document.getElementById('tab-' + tabName).classList.add('active');
            document.querySelectorAll('.nav-btn').forEach(n => n.classList.remove('active'));
            el.classList.add('active');
            if(tabName === 'bus') { initMap(); setTimeout(() => map.invalidateSize(), 300); }
            
            // Update URL without reload
            const url = new URL(window.location); url.searchParams.set('tab', tabName); window.history.pushState({}, '', url);
        }

        function openPayModal(id, amount) {
            document.getElementById('pay_invoice_id').value = id;
            document.getElementById('pay_amount_display').innerText = amount + ' Ks';
            new bootstrap.Modal(document.getElementById('payModal')).show();
        }

        const params = new URLSearchParams(window.location.search);
        if(params.has('tab')) {
            const tabName = params.get('tab');
            const btn = document.getElementById('btn-' + tabName) || document.querySelector(`button[onclick*="'${tabName}'"]`);
            if(btn) switchTab(tabName, btn);
        }
    </script>
</body>
</html>