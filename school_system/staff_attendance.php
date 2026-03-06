<?php
session_start();
include 'core/db.php';
date_default_timezone_set('Asia/Yangon');

// Login မဝင်ရသေးရင် ပြန်မောင်းမယ်
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php"); exit();
}

$page = 'attendance';
$user_id = $_SESSION['user_id'];
$today = date('Y-m-d');
$role = $_SESSION['role'];

// --- 1. FETCH TIME SETTINGS (NEW) ---
// Admin သတ်မှတ်ထားတဲ့ အချိန်တွေကို လှမ်းခေါ်မယ်
$settings_q = $conn->query("SELECT check_in_deadline, check_out_open FROM settings WHERE id=1");
$settings = $settings_q->fetch_assoc();

// Default Values (Settings မရှိရင်)
$deadline = $settings['check_in_deadline'] ?? '10:00:00'; 
$open_time = $settings['check_out_open'] ?? '17:00:00';
$now_time = date('H:i:s');

// Button Control Logic
$can_check_in = ($now_time <= $deadline); // ၁၀ နာရီမကျော်ခင်မှ Check-in ရမယ်
$can_check_out = ($now_time >= $open_time); // ညနေ ၅ နာရီကျော်မှ Check-out ရမယ်

// --- 2. MY ATTENDANCE DATA ---
$my_att_q = $conn->query("SELECT * FROM staff_attendance WHERE user_id = $user_id AND date = '$today'");
$my_att = $my_att_q->fetch_assoc();

$is_checked_in = ($my_att_q->num_rows > 0);
$is_checked_out = ($is_checked_in && !empty($my_att['check_out']));
$check_in_time = $is_checked_in ? date('h:i A', strtotime($my_att['check_in'])) : '-';
$check_out_time = $is_checked_out ? date('h:i A', strtotime($my_att['check_out'])) : '-';

// --- 3. ADMIN MANAGE DATA ---
$depts = $conn->query("SELECT * FROM departments");

// Filter Logic for Admin View
$filter_dept = isset($_GET['dept']) ? $_GET['dept'] : '';
$staff_sql = "SELECT u.*, d.name as dept_name, s.status as att_status 
              FROM users u 
              LEFT JOIN departments d ON u.department_id = d.id 
              LEFT JOIN staff_attendance s ON u.id = s.user_id AND s.date = '$today'
              WHERE u.role != 'student' AND u.role != 'parent'";

if ($filter_dept) {
    $staff_sql .= " AND u.department_id = $filter_dept";
}
$staff_sql .= " ORDER BY u.full_name ASC";
$staff_list = $conn->query($staff_sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Staff Attendance - School ERP</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    
    <style>
        /* Digital Clock Card */
        .clock-card {
            background: linear-gradient(135deg, #152e35 0%, #0f2027 100%);
            border: 2px solid #00d2d3;
            border-radius: 20px;
            padding: 40px;
            text-align: center;
            box-shadow: 0 0 20px rgba(0, 210, 211, 0.2);
            position: relative;
            overflow: hidden;
        }
        .digital-clock {
            font-size: 3.5rem; font-weight: bold; color: #fff;
            font-family: 'Courier New', monospace; text-shadow: 0 0 10px #00d2d3;
            letter-spacing: 2px;
        }
        .date-display { 
            color: rgba(255,255,255,0.7); font-size: 1.2rem; margin-bottom: 30px; 
            text-transform: uppercase; letter-spacing: 1px;
        }
        
        /* Big Action Buttons */
        .btn-checkin, .btn-checkout {
            width: 180px; height: 180px; 
            border-radius: 50%; 
            font-size: 1.4rem; font-weight: bold;
            display: flex; flex-direction: column; justify-content: center; align-items: center;
            border: 8px solid rgba(255,255,255,0.1);
            transition: all 0.3s ease;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
            text-decoration: none;
            cursor: pointer;
        }
        
        /* Check In Button Styles */
        .btn-checkin { background: linear-gradient(145deg, #27ae60, #2ecc71); color: white; text-shadow: 0 2px 5px rgba(0,0,0,0.2); }
        .btn-checkin:hover:not(:disabled) { transform: scale(1.05) translateY(-5px); box-shadow: 0 15px 35px rgba(39, 174, 96, 0.5); border-color: rgba(255,255,255,0.3); }
        .btn-checkin:disabled { background: #2c3e50; color: #95a5a6; cursor: not-allowed; border-color: #34495e; box-shadow: none; opacity: 0.7; }

        /* Check Out Button Styles */
        .btn-checkout { background: linear-gradient(145deg, #c0392b, #e74c3c); color: white; }
        .btn-checkout:hover:not(:disabled) { transform: scale(1.05) translateY(-5px); box-shadow: 0 15px 35px rgba(192, 57, 43, 0.5); border-color: rgba(255,255,255,0.3); }
        .btn-checkout:disabled { background: #2c3e50; color: #95a5a6; cursor: not-allowed; border-color: #34495e; box-shadow: none; opacity: 0.7; }

        /* Status Pills in Table */
        .status-radio { display: none; }
        .status-label {
            padding: 6px 15px; border-radius: 50px; cursor: pointer; font-size: 0.85rem; 
            border: 1px solid rgba(255,255,255,0.2); margin-right: 5px; color: #fff;
            transition: 0.2s; font-weight: 500;
        }
        .status-radio:checked + .status-label.present { background: #27ae60; border-color: #27ae60; box-shadow: 0 0 10px rgba(39, 174, 96, 0.4); }
        .status-radio:checked + .status-label.late { background: #f39c12; border-color: #f39c12; color: #000; box-shadow: 0 0 10px rgba(243, 156, 18, 0.4); }
        .status-radio:checked + .status-label.absent { background: #c0392b; border-color: #c0392b; box-shadow: 0 0 10px rgba(192, 57, 43, 0.4); }
        .status-radio:checked + .status-label.leave { background: #3498db; border-color: #3498db; box-shadow: 0 0 10px rgba(52, 152, 219, 0.4); }

        /* Animation */
        @keyframes pulse-ring {
            0% { transform: scale(0.33); opacity: 1; }
            80%, 100% { opacity: 0; }
        }
        .gps-active::before {
            content: ''; position: absolute; width: 100px; height: 100px;
            background: rgba(0, 210, 211, 0.4); border-radius: 50%; z-index: -1;
            opacity: 0; animation: pulse-ring 1.5s cubic-bezier(0.215, 0.61, 0.355, 1) infinite;
        }
    </style>
</head>
<body>

    <div class="wrapper">
        <?php include 'includes/sidebar.php'; ?>

        <div id="content">
            <?php include 'includes/header.php'; ?>

            <div class="container-fluid">
                
                <div class="row mb-4">
                    <div class="col-12">
                        <h3 class="fw-bold text-white"><i class="fas fa-fingerprint me-2"></i> Staff Attendance</h3>
                        <p class="text-white-50">Manage daily check-ins and attendance records.</p>
                    </div>
                </div>

                <ul class="nav nav-pills mb-4" id="pills-tab" role="tablist">
                    <li class="nav-item">
                        <button class="nav-link active fw-bold" data-bs-toggle="pill" data-bs-target="#tab-my-att">
                            <i class="fas fa-user-clock me-2"></i> My Attendance
                        </button>
                    </li>
                    <?php if($role == 'admin' || $role == 'hr'): ?>
                    <li class="nav-item">
                        <button class="nav-link fw-bold" data-bs-toggle="pill" data-bs-target="#tab-manage-att">
                            <i class="fas fa-users-cog me-2"></i> Mark Staff Attendance
                        </button>
                    </li>
                    <?php endif; ?>
                </ul>

                <div class="tab-content">
                    
                    <div class="tab-pane fade show active" id="tab-my-att">
                        <div class="row justify-content-center">
                            <div class="col-lg-6 col-md-8">
                                <div class="clock-card">
                                    <div class="digital-clock" id="clock">00:00:00</div>
                                    <div class="date-display"><?php echo date('l, d F Y'); ?></div>
                                    
                                    <form action="action/staff_attendance_action.php" method="POST" id="checkinForm">
                                        <input type="hidden" name="latitude" id="lat_input">
                                        <input type="hidden" name="longitude" id="lng_input">
                                        
                                        <div class="d-flex justify-content-center mt-4 position-relative">
                                            
                                            <?php if (!$is_checked_in): ?>
                                                
                                                <?php if($can_check_in): ?>
                                                    <div class="text-center">
                                                        <div id="locMsg" class="mb-3 text-warning small fw-bold">
                                                            <i class="fas fa-satellite-dish me-1"></i> Waiting for Location...
                                                        </div>
                                                        <button type="button" onclick="getLocation()" id="btnCheckIn" class="btn-checkin" disabled>
                                                            <i class="fas fa-map-marker-alt fa-2x mb-2"></i> CHECK IN
                                                        </button>
                                                        <input type="hidden" name="self_check_in" value="1">
                                                    </div>
                                                <?php else: ?>
                                                    <div class="text-center">
                                                        <div class="alert alert-danger bg-dark border-danger text-danger mb-3 fw-bold">
                                                            <i class="fas fa-lock me-2"></i> Check-in closed at <?php echo date('h:i A', strtotime($deadline)); ?>
                                                        </div>
                                                        <button type="button" class="btn-checkin" disabled>
                                                            <i class="fas fa-ban fa-2x mb-2"></i> CLOSED
                                                        </button>
                                                    </div>
                                                <?php endif; ?>

                                            <?php elseif (!$is_checked_out): ?>
                                                
                                                <div class="text-center w-100">
                                                    <div class="alert alert-info bg-dark border-info text-info mb-4">
                                                        <i class="fas fa-check-circle me-1"></i> You clocked in at <b><?php echo $check_in_time; ?></b>
                                                    </div>
                                                    
                                                    <?php if($can_check_out): ?>
                                                        <div class="d-flex justify-content-center">
                                                            <button type="submit" name="self_check_out" class="btn-checkout">
                                                                <i class="fas fa-sign-out-alt fa-2x mb-2"></i> CHECK OUT
                                                            </button>
                                                        </div>
                                                    <?php else: ?>
                                                        <div class="d-flex justify-content-center flex-column align-items-center">
                                                            <div class="alert alert-warning bg-dark border-warning text-warning mb-2 w-100">
                                                                Check-out opens at <?php echo date('h:i A', strtotime($open_time)); ?>
                                                            </div>
                                                            <button type="button" class="btn-checkout" disabled>
                                                                <i class="fas fa-lock fa-2x mb-2"></i> LOCKED
                                                            </button>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>

                                            <?php else: ?>
                                                
                                                <div class="alert alert-success bg-success bg-opacity-25 border-success text-white w-100 py-4">
                                                    <h3 class="fw-bold"><i class="fas fa-check-double me-2"></i> Completed!</h3>
                                                    <p class="mb-3">You have completed your work day.</p>
                                                    <hr>
                                                    <div class="d-flex justify-content-around mt-3">
                                                        <div>
                                                            <small class="text-uppercase text-white-50">Check In</small><br>
                                                            <strong class="fs-5"><?php echo $check_in_time; ?></strong>
                                                        </div>
                                                        <div>
                                                            <small class="text-uppercase text-white-50">Check Out</small><br>
                                                            <strong class="fs-5"><?php echo $check_out_time; ?></strong>
                                                        </div>
                                                    </div>
                                                </div>

                                            <?php endif; ?>
                                            
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>

                    <?php if($role == 'admin' || $role == 'hr'): ?>
                    <div class="tab-pane fade" id="tab-manage-att">
                        <div class="card-custom p-0">
                            <div class="p-3 border-bottom border-secondary d-flex justify-content-between align-items-center flex-wrap gap-2">
                                <h5 class="text-white fw-bold mb-0">Attendance Log <span class="text-info">(<?php echo date('d M Y'); ?>)</span></h5>
                                
                                <form method="GET" class="d-flex align-items-center">
                                    <label class="text-white-50 me-2 small">Department:</label>
                                    <select name="dept" class="form-select form-select-sm bg-dark text-white border-secondary" onchange="this.form.submit()">
                                        <option value="">Show All</option>
                                        <?php 
                                            $depts->data_seek(0);
                                            while($d = $depts->fetch_assoc()): 
                                        ?>
                                            <option value="<?php echo $d['id']; ?>" <?php echo ($filter_dept == $d['id'])?'selected':''; ?>>
                                                <?php echo $d['name']; ?>
                                            </option>
                                        <?php endwhile; ?>
                                    </select>
                                </form>
                            </div>

                            <form action="action/staff_attendance_action.php" method="POST">
                                <div class="table-responsive">
                                    <table class="table table-glass mb-0">
                                        <thead>
                                            <tr>
                                                <th>Staff Name</th>
                                                <th>Department</th>
                                                <th>Mark Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if($staff_list->num_rows > 0): ?>
                                                <?php while($st = $staff_list->fetch_assoc()): 
                                                    $current_status = $st['att_status'] ?? 'Absent';
                                                ?>
                                                <tr>
                                                    <td>
                                                        <input type="hidden" name="staff_ids[]" value="<?php echo $st['id']; ?>">
                                                        <div class="d-flex align-items-center">
                                                            <img src="<?php echo !empty($st['avatar']) ? $st['avatar'] : 'assets/img/default_user.png'; ?>" class="avatar-circle me-3" style="width:40px; height:40px;">
                                                            <div>
                                                                <div class="fw-bold"><?php echo $st['full_name']; ?></div>
                                                                <small class="text-white-50"><?php echo ucfirst($st['role']); ?></small>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <span class="badge bg-dark border border-secondary text-white-50">
                                                            <?php echo $st['dept_name'] ?? '-'; ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <div class="d-flex flex-wrap gap-2">
                                                            <label>
                                                                <input type="radio" name="status[<?php echo $st['id']; ?>]" value="Present" class="status-radio" <?php echo ($current_status=='Present')?'checked':''; ?>>
                                                                <span class="status-label present"><i class="fas fa-check me-1"></i> P</span>
                                                            </label>
                                                            <label>
                                                                <input type="radio" name="status[<?php echo $st['id']; ?>]" value="Late" class="status-radio" <?php echo ($current_status=='Late')?'checked':''; ?>>
                                                                <span class="status-label late"><i class="fas fa-clock me-1"></i> L</span>
                                                            </label>
                                                            <label>
                                                                <input type="radio" name="status[<?php echo $st['id']; ?>]" value="Absent" class="status-radio" <?php echo ($current_status=='Absent')?'checked':''; ?>>
                                                                <span class="status-label absent"><i class="fas fa-times me-1"></i> A</span>
                                                            </label>
                                                            <label>
                                                                <input type="radio" name="status[<?php echo $st['id']; ?>]" value="Leave" class="status-radio" <?php echo ($current_status=='Leave')?'checked':''; ?>>
                                                                <span class="status-label leave"><i class="fas fa-envelope-open-text me-1"></i> Leave</span>
                                                            </label>
                                                        </div>
                                                    </td>
                                                </tr>
                                                <?php endwhile; ?>
                                            <?php else: ?>
                                                <tr><td colspan="3" class="text-center text-white-50 py-5">No staff found in this department.</td></tr>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                                
                                <div class="p-3 border-top border-secondary text-end bg-dark bg-opacity-25">
                                    <button type="submit" name="bulk_attendance" class="btn btn-success fw-bold px-4 shadow">
                                        <i class="fas fa-save me-2"></i> Save Attendance Log
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                    <?php endif; ?>

                </div>
            </div>
            
            <?php include 'includes/footer.php'; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        document.getElementById('sidebarCollapse').addEventListener('click', function () {
            document.getElementById('sidebar').classList.toggle('active');
        });

        // --- 1. Digital Clock Logic ---
        function updateClock() {
            const now = new Date();
            let hours = now.getHours();
            const minutes = String(now.getMinutes()).padStart(2, '0');
            const seconds = String(now.getSeconds()).padStart(2, '0');
            const ampm = hours >= 12 ? 'PM' : 'AM';
            
            hours = hours % 12;
            hours = hours ? hours : 12; 
            hours = String(hours).padStart(2, '0');

            document.getElementById('clock').innerText = `${hours}:${minutes}:${seconds} ${ampm}`;
        }
        setInterval(updateClock, 1000);
        updateClock();

        // --- 2. GPS Location Logic ---
        function getLocation() {
            if (navigator.geolocation) {
                // Change UI to loading state
                const msgBox = document.getElementById('locMsg');
                const btn = document.getElementById('btnCheckIn');
                
                msgBox.innerHTML = '<span class="spinner-border spinner-border-sm text-info"></span> <span class="text-white">Acquiring Satellite Lock...</span>';
                btn.disabled = true;

                navigator.geolocation.getCurrentPosition(showPosition, showError, {
                    enableHighAccuracy: true, timeout: 10000, maximumAge: 0
                });
            } else {
                document.getElementById('locMsg').innerHTML = "Geolocation is not supported.";
            }
        }

        function showPosition(position) {
            document.getElementById('lat_input').value = position.coords.latitude;
            document.getElementById('lng_input').value = position.coords.longitude;
            
            // Auto Submit Form
            document.getElementById('checkinForm').submit();
        }

        function showError(error) {
            let msg = "";
            switch(error.code) {
                case error.PERMISSION_DENIED: msg = "User denied location request."; break;
                case error.POSITION_UNAVAILABLE: msg = "Location unavailable."; break;
                case error.TIMEOUT: msg = "Location request timed out."; break;
                case error.UNKNOWN_ERROR: msg = "An unknown error occurred."; break;
            }
            document.getElementById('locMsg').innerHTML = "<span class='text-danger'><i class='fas fa-exclamation-triangle'></i> " + msg + "</span>";
        }

        // --- 3. Pre-check Permission on Load ---
        window.onload = function() {
            if (navigator.geolocation) {
                navigator.permissions.query({name:'geolocation'}).then(function(result) {
                    if (result.state === 'granted') {
                        enableCheckInBtn();
                    } else if (result.state === 'prompt') {
                        var btn = document.getElementById('btnCheckIn');
                        if(btn && !btn.disabled) { // Only enable if not disabled by time limit
                             btn.onclick = function() { getLocation(); };
                             document.getElementById('locMsg').innerHTML = "Click button to allow GPS access.";
                        }
                    }
                });
            }
        };

        function enableCheckInBtn() {
            var btn = document.getElementById('btnCheckIn');
            // Check if the button is disabled by TIME LIMIT (if so, don't enable it via JS)
            if(btn && !btn.innerHTML.includes('CLOSED')) {
                btn.disabled = false;
                btn.style.cursor = "pointer";
                btn.onclick = function() { getLocation(); };
                
                btn.classList.add('gps-active');
                document.getElementById('locMsg').innerHTML = "<i class='fas fa-satellite-dish text-success'></i> GPS Signal Ready";
            }
        }

        // --- 4. Alerts ---
        <?php if(isset($_SESSION['success'])): ?>
            Swal.fire({
                icon: 'success',
                title: 'Success',
                text: '<?php echo $_SESSION['success']; ?>',
                background: '#152e35', color: '#fff', timer: 1500, showConfirmButton: false
            });
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>

        <?php if(isset($_SESSION['error'])): ?>
            Swal.fire({
                icon: 'error',
                title: 'Access Denied',
                text: '<?php echo $_SESSION['error']; ?>',
                background: '#152e35', color: '#fff'
            });
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>
    </script>
</body>
</html>