<?php
session_start();
include 'core/db.php';

// 1. LOGIN CHECK
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php"); exit();
}

// Role Validation
$role = isset($_SESSION['role']) ? strtolower($_SESSION['role']) : '';
if ($role != 'staff' && $role != 'driver') {
    if($role == 'admin') header("Location: dashboard.php");
    elseif($role == 'teacher') header("Location: teacher_portal.php");
    else header("Location: index.php");
    exit();
}

$driver_id = $_SESSION['user_id'];
$driver_name = $_SESSION['username']; 
$driver_photo = isset($_SESSION['photo']) ? $_SESSION['photo'] : "assets/img/default_user.png";

// Demo Bus ID (In real app, fetch assigned bus from DB)
$bus_id = 1; 
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Driver App - School ERP</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">

    <style>
        :root {
            --bg-dark: #0f172a;
            --card-bg: rgba(30, 41, 59, 0.85);
            --accent: #00f2c3;
            --accent-glow: rgba(0, 242, 195, 0.4);
            --danger: #ff4757;
            --danger-glow: rgba(255, 71, 87, 0.4);
            --text-main: #f8fafc;
            --text-muted: #94a3b8;
        }

        body {
            background-color: var(--bg-dark);
            color: var(--text-main);
            font-family: 'Poppins', sans-serif;
            overflow-x: hidden;
            height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* --- Header --- */
        .premium-header {
            padding: 20px;
            background: linear-gradient(180deg, rgba(15, 23, 42, 0.95) 0%, rgba(15, 23, 42, 0) 100%);
            display: flex; justify-content: space-between; align-items: center;
            border-bottom: 1px solid rgba(255,255,255,0.05);
        }
        
        .profile-pic {
            width: 50px; height: 50px;
            border-radius: 50%;
            border: 2px solid var(--accent);
            object-fit: cover;
            box-shadow: 0 0 10px var(--accent-glow);
        }

        /* --- Glass Cards --- */
        .glass-card {
            background: var(--card-bg);
            backdrop-filter: blur(15px);
            -webkit-backdrop-filter: blur(15px);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 24px;
            padding: 30px 20px;
            margin: 20px;
            text-align: center;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
        }

        /* --- Big Action Button --- */
        .action-btn {
            width: 180px; height: 180px;
            border-radius: 50%;
            background: linear-gradient(145deg, #1e293b, #0f172a);
            border: 2px solid rgba(255,255,255,0.1);
            box-shadow: 0 10px 30px rgba(0,0,0,0.3), inset 0 0 20px rgba(0,0,0,0.5);
            display: flex; flex-direction: column; align-items: center; justify-content: center;
            margin: 0 auto;
            transition: all 0.3s ease;
            cursor: pointer;
            position: relative;
            user-select: none;
            -webkit-tap-highlight-color: transparent;
        }
        
        .action-btn i { font-size: 3.5rem; color: var(--text-muted); transition: 0.3s; }
        .action-btn span { margin-top: 10px; font-weight: 600; color: var(--text-muted); letter-spacing: 1px; }

        /* Start State */
        .action-btn.active { 
            border-color: var(--accent); 
            box-shadow: 0 0 50px var(--accent-glow); 
        }
        .action-btn.active i { color: var(--accent); text-shadow: 0 0 20px var(--accent); }
        .action-btn.active span { color: var(--accent); }

        /* Stop State */
        .action-btn.stop-mode {
            border-color: var(--danger);
            box-shadow: 0 0 50px var(--danger-glow);
            animation: pulse-red 2s infinite;
        }
        .action-btn.stop-mode i { color: var(--danger); text-shadow: 0 0 20px var(--danger); }
        .action-btn.stop-mode span { color: var(--danger); }

        @keyframes pulse-red {
            0% { box-shadow: 0 0 0 0 rgba(255, 71, 87, 0.4); }
            70% { box-shadow: 0 0 0 20px rgba(255, 71, 87, 0); }
            100% { box-shadow: 0 0 0 0 rgba(255, 71, 87, 0); }
        }

        .status-badge {
            display: inline-flex; align-items: center; gap: 8px;
            padding: 8px 20px;
            border-radius: 50px;
            background: rgba(255,255,255,0.05);
            font-size: 0.85rem;
            margin-top: 25px;
            color: var(--text-muted);
            border: 1px solid rgba(255,255,255,0.1);
            transition: 0.3s;
        }
        
        .status-badge.live { background: rgba(0, 242, 195, 0.1); color: #00f2c3; border-color: #00f2c3; }
        .status-badge.error { background: rgba(255, 71, 87, 0.1); color: #ff4757; border-color: #ff4757; }

        .connection-dot {
            height: 10px; width: 10px; background-color: #64748b;
            border-radius: 50%; display: inline-block;
        }
        .status-badge.live .connection-dot { background-color: #00f2c3; box-shadow: 0 0 10px #00f2c3; animation: blink 1s infinite; }
        .status-badge.error .connection-dot { background-color: #ff4757; }

        @keyframes blink { 50% { opacity: 0.5; } }

        /* --- Footer --- */
        .footer-info {
            margin-top: auto; padding: 20px;
            text-align: center; color: var(--text-muted); font-size: 0.8rem;
        }
    </style>
</head>
<body>

    <div class="premium-header">
        <div class="d-flex align-items-center gap-3">
            <img src="<?php echo $driver_photo; ?>" class="profile-pic">
            <div>
                <small class="text-muted d-block text-uppercase" style="font-size: 0.7rem; letter-spacing: 1px;">Driver</small>
                <h6 class="fw-bold text-white mb-0"><?php echo htmlspecialchars($driver_name); ?></h6>
            </div>
        </div>
        <button onclick="confirmLogout()" class="btn btn-outline-danger btn-sm rounded-circle d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
            <i class="fas fa-power-off"></i>
        </button>
    </div>

    <div class="container mt-4">
        
        <div class="glass-card">
            <h6 class="text-white-50 text-uppercase mb-5" style="letter-spacing: 2px;">Route Control Center</h6>
            
            <div id="gpsBtn" class="action-btn" onclick="toggleTrip()">
                <i class="fas fa-play" id="btnIcon"></i>
                <span id="btnText">START TRIP</span>
            </div>

            <div id="statusBadge" class="status-badge">
                <span class="connection-dot"></span>
                <span id="statusText">System Idle</span>
            </div>
            
            <div class="mt-3">
                <small class="text-white-50 font-monospace" id="lastSentTime">--:--:--</small>
            </div>

            <div class="mt-4 pt-4 border-top border-secondary">
                <div class="row text-center">
                    <div class="col-6 border-end border-secondary">
                        <small class="text-muted d-block text-uppercase" style="font-size:0.7rem;">Vehicle No</small>
                        <h4 class="text-white fw-bold mb-0">BUS-<?php echo str_pad($bus_id, 2, '0', STR_PAD_LEFT); ?></h4>
                    </div>
                    <div class="col-6">
                        <small class="text-muted d-block text-uppercase" style="font-size:0.7rem;">Status</small>
                        <h4 class="text-white fw-bold mb-0" id="routeStatus">Standby</h4>
                    </div>
                </div>
            </div>
        </div>

        <div class="glass-card mt-3 py-3 d-flex justify-content-between align-items-center">
            <span class="text-white-50 small"><i class="fas fa-satellite-dish me-2"></i>GPS Signal</span>
            <small class="text-accent font-monospace" id="coords">Waiting...</small>
        </div>

    </div>

    <div class="footer-info">
        Safe Driving • School ERP System v2.0
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

   <script>
        let watchId = null;
        let isRunning = false;
        let busId = <?php echo $bus_id; ?>;
        let wakeLock = null;

        // --- 1. INITIALIZATION ---
        document.addEventListener("DOMContentLoaded", function() {
            // Check HTTPS
            if (location.protocol !== 'https:' && location.hostname !== 'localhost') {
                Swal.fire({
                    icon: 'warning',
                    title: 'Security Warning',
                    text: 'GPS requires HTTPS. Location might be blocked on this connection.',
                    background: '#1e293b', color: '#fff'
                });
            }
            checkTripStatus();
        });

        function checkTripStatus() {
            fetch('action/bus_action.php?get_bus_location=1&bus_id=' + busId)
            .then(res => res.json())
            .then(data => {
                if (data.is_active == 1) {
                    resumeTrip(); 
                }
            })
            .catch(err => console.log("Status check failed"));
        }

        // --- 2. TOGGLE LOGIC ---
        function toggleTrip() {
            if (!isRunning) {
                // START
                if (navigator.geolocation) {
                    Swal.fire({
                        title: 'Start Journey?',
                        text: "Students will see your location live.",
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonColor: '#00f2c3',
                        confirmButtonText: 'Yes, Start',
                        cancelButtonColor: '#3085d6',
                        background: '#1e293b', color: '#fff'
                    }).then((result) => {
                        if (result.isConfirmed) startTracking();
                    });
                } else {
                    Swal.fire("Error", "GPS not supported on this device.", "error");
                }
            } else {
                // STOP
                Swal.fire({
                    title: 'End Journey?',
                    text: "Stop location sharing?",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#ff4757',
                    confirmButtonText: 'Yes, Stop',
                    background: '#1e293b', color: '#fff'
                }).then((result) => {
                    if (result.isConfirmed) stopTracking();
                });
            }
        }

        function startTracking() {
            updateUI(true);
            requestWakeLock(); 
            
            // High Accuracy Mode
            const options = { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 };
            watchId = navigator.geolocation.watchPosition(sendLocation, showError, options);
            isRunning = true;
        }

        function resumeTrip() {
            if(isRunning) return;
            updateUI(true);
            requestWakeLock();
            const options = { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 };
            watchId = navigator.geolocation.watchPosition(sendLocation, showError, options);
            isRunning = true;
            const Toast = Swal.mixin({ toast: true, position: 'top-end', showConfirmButton: false, timer: 3000 });
            Toast.fire({ icon: 'success', title: 'Trip Resumed Automatically' });
        }

        function stopTracking() {
            updateUI(false);
            if (watchId !== null) navigator.geolocation.clearWatch(watchId);
            releaseWakeLock(); 
            
            // Notify Server
            fetch('action/bus_action.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'stop_trip=1&bus_id=' + busId
            });
            isRunning = false;
        }

        // --- 3. CORE GPS LOGIC ---
        function sendLocation(position) {
            const lat = position.coords.latitude;
            const lng = position.coords.longitude;
            
            document.getElementById('coords').innerText = lat.toFixed(5) + ", " + lng.toFixed(5);
            document.getElementById('statusText').innerText = "Broadcasting Live";
            document.getElementById('statusBadge').classList.remove('error');
            document.getElementById('statusBadge').classList.add('live');
            
            const formData = new URLSearchParams();
            formData.append('update_location', '1');
            formData.append('bus_id', busId);
            formData.append('lat', lat);
            formData.append('lng', lng);

            fetch('action/bus_action.php', { method: 'POST', body: formData })
            .then(response => response.json())
            .then(data => {
                const now = new Date();
                document.getElementById('lastSentTime').innerText = "Last Update: " + now.toLocaleTimeString();
            })
            .catch(error => {
                console.error('Connection Error:', error);
                document.getElementById('statusText').innerText = "Syncing..."; // Weak connection handling
            });
        }

        // [FIXED] Better Error Handling
        function showError(error) {
            let msg = "GPS Error";
            let desc = "Please check your device settings.";
            
            switch(error.code) {
                case error.PERMISSION_DENIED:
                    msg = "Location Access Denied";
                    desc = "Please Enable Location Permission in Browser Settings (Click the Lock icon 🔒 in address bar).";
                    break;
                case error.POSITION_UNAVAILABLE:
                    msg = "Signal Lost";
                    desc = "GPS signal is weak. Please move to an open area.";
                    break;
                case error.TIMEOUT:
                    msg = "Request Timeout";
                    desc = "Taking too long to get location. Retrying...";
                    break;
            }

            document.getElementById('statusText').innerText = msg;
            document.getElementById('statusBadge').classList.add('error');
            document.getElementById('statusBadge').classList.remove('live');

            // Show Popup only for critical errors
            if(error.code == error.PERMISSION_DENIED) {
                Swal.fire({
                    title: '🚫 ' + msg,
                    text: desc,
                    icon: 'error',
                    confirmButtonText: 'OK, I will enable it',
                    background: '#1e293b', color: '#fff'
                });
            }
        }

        // --- 4. UI HELPERS ---
        function updateUI(active) {
            const btn = document.getElementById('gpsBtn');
            const icon = document.getElementById('btnIcon');
            const text = document.getElementById('btnText');
            const badge = document.getElementById('statusBadge');
            const routeStatus = document.getElementById('routeStatus');

            if (active) {
                btn.classList.add('stop-mode');
                btn.classList.add('active');
                icon.className = 'fas fa-stop';
                text.innerText = 'END TRIP';
                badge.classList.add('live');
                document.getElementById('statusText').innerText = "Starting...";
                routeStatus.innerText = "Running";
                routeStatus.className = "text-accent fw-bold mb-0";
            } else {
                btn.classList.remove('stop-mode');
                btn.classList.remove('active');
                icon.className = 'fas fa-play';
                text.innerText = 'START TRIP';
                badge.classList.remove('live');
                badge.classList.remove('error');
                document.getElementById('statusText').innerText = "System Idle";
                document.getElementById('coords').innerText = "Waiting...";
                routeStatus.innerText = "Standby";
                routeStatus.className = "text-white fw-bold mb-0";
            }
        }

        // --- 5. WAKE LOCK ---
        async function requestWakeLock() {
            try {
                if ('wakeLock' in navigator) {
                    wakeLock = await navigator.wakeLock.request('screen');
                }
            } catch (err) { console.log('Wake Lock Error:', err); }
        }

        async function releaseWakeLock() {
            if (wakeLock !== null) {
                await wakeLock.release();
                wakeLock = null;
            }
        }

        // --- 6. LOGOUT ---
        function confirmLogout() {
            if(isRunning) {
                Swal.fire({
                    title: 'Trip is Active!',
                    text: "Stop trip before logging out?",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    confirmButtonText: 'Stop & Logout',
                    background: '#1e293b', color: '#fff'
                }).then((result) => {
                    if (result.isConfirmed) {
                        stopTracking();
                        setTimeout(() => { window.location.href = 'logout.php'; }, 500);
                    }
                });
            } else {
                window.location.href = 'logout.php';
            }
        }
    </script>
</body>
</html>