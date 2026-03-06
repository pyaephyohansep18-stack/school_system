<div id="sci-fi-loader">
    <div class="scan-line"></div>
    <div class="loader-content">
        <div class="hologram-text" data-text="SYSTEM INITIALIZING">SYSTEM INITIALIZING</div>
        <div class="system-status">
            [ <span class="status-blink">CONNECTING</span> ] SECURE SERVER ...
        </div>
    </div>
</div>

<audio id="notiSound" src="assets/sounds/notification.mp3" preload="auto"></audio>

<div class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index: 9999;">
  <div id="msgToast" class="toast bg-dark text-white border-info" role="alert" aria-live="assertive" aria-atomic="true">
    <div class="toast-header bg-info text-dark">
      <i class="fas fa-bell me-2"></i>
      <strong class="me-auto" id="toastTitle">Notification</strong>
      <small>Just now</small>
      <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Close"></button>
    </div>
    <div class="toast-body" id="toastBody">New update available.</div>
  </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const loader = document.getElementById('sci-fi-loader');
    if (sessionStorage.getItem('introShown') === 'true') {
        loader.style.display = 'none';
    } else {
        setTimeout(() => {
            loader.classList.add('loader-hidden');
            setTimeout(() => {
                loader.style.display = 'none';
                sessionStorage.setItem('introShown', 'true');
            }, 500);
        }, 2500); 
    }
});
</script>

<nav class="navbar navbar-expand-lg" style="position: relative; z-index: 1050;">
    <div class="container-fluid">
        <button type="button" id="sidebarCollapse" class="btn btn-toggle me-3"><i class="fas fa-bars"></i></button>

        <div class="d-flex align-items-center">
            <?php if(!empty($system_settings['school_logo']) && file_exists($system_settings['school_logo'])): ?>
                <img src="<?php echo $system_settings['school_logo']; ?>" alt="Logo" style="height: 40px; width: auto; object-fit: contain;" class="me-2 shadow-sm rounded">
            <?php else: ?>
                <i class="fas fa-cube text-info fa-lg me-2"></i>
            <?php endif; ?>
            <span class="fw-bold text-white d-none d-md-block" style="font-size: 1.1rem; letter-spacing: 0.5px;">
                <?php echo isset($system_settings['school_name']) ? htmlspecialchars($system_settings['school_name']) : 'School ERP'; ?>
            </span>
        </div>
        
        <div class="d-none d-lg-block ms-4">
            <span class="badge bg-dark border border-secondary text-warning p-2" style="font-size: 0.8rem;">
                <i class="fas fa-clock me-1"></i> Session: <?php echo isset($system_settings['current_session']) ? htmlspecialchars($system_settings['current_session']) : date('Y') . '-' . (date('Y')+1); ?>
            </span>
        </div>

        <div class="ms-auto d-flex align-items-center">
            
            <div class="dropdown me-3">
                <a href="#" class="text-white position-relative" id="msgDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="fas fa-envelope fa-lg" id="msgIcon"></i>
                    <span id="msgBadge" class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="display: none;">0</span>
                </a>
                <ul class="dropdown-menu dropdown-menu-dark dropdown-menu-end mt-3 shadow border-0" aria-labelledby="msgDropdown" style="background: #152e35; width: 320px;">
                    <li><h6 class="dropdown-header text-uppercase text-white-50"><i class="fas fa-comments me-2"></i> Recent Messages</h6></li>
                    <div id="msgList"><li><a class="dropdown-item text-center small text-muted" href="#">No new messages</a></li></div>
                    <li><hr class="dropdown-divider border-secondary"></li>
                    <li><a class="dropdown-item text-center small text-info" href="chat.php">Go to Messenger</a></li>
                </ul>
            </div>

            <div class="dropdown me-4">
                <a href="#" class="text-white position-relative" id="notiDropdown" data-bs-toggle="dropdown" aria-expanded="false" onclick="markAllRead()">
                    <i class="fas fa-bell fa-lg" id="bellIcon"></i>
                    <span id="bellBadge" class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="display: none;">0</span>
                </a>
                <ul class="dropdown-menu dropdown-menu-dark dropdown-menu-end mt-3 shadow border-0" aria-labelledby="notiDropdown" style="background: #152e35; width: 350px; max-height: 400px; overflow-y: auto;">
                    <li><h6 class="dropdown-header text-uppercase text-white-50 d-flex justify-content-between align-items-center">
                        <span><i class="fas fa-bell me-2"></i> Notifications</span>
                        <small style="cursor:pointer;" class="text-info" onclick="markAllRead(true)">Mark all read</small>
                    </h6></li>
                    <div id="notiList">
                        <li><a class="dropdown-item text-center small text-muted py-3" href="#">No notifications</a></li>
                    </div>
                </ul>
            </div>
            
            <div class="dropdown">
                <a class="text-white text-decoration-none dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                    <i class="fas fa-user-circle fa-lg me-2 text-info"></i> 
                    <span class="fw-bold me-1"><?php echo isset($_SESSION['username']) ? htmlspecialchars($_SESSION['username']) : 'User'; ?></span>
                </a>
                <ul class="dropdown-menu dropdown-menu-dark dropdown-menu-end mt-3 shadow border-0" style="background: #152e35;">
                    <li><a class="dropdown-item" href="staff_profile.php?id=<?php echo isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0; ?>"><i class="fas fa-user me-2"></i> Profile</a></li>
                    <?php if(isset($_SESSION['role']) && $_SESSION['role'] == 'admin'): ?>
                        <li><a class="dropdown-item" href="settings.php"><i class="fas fa-cog me-2"></i> System Settings</a></li>
                    <?php endif; ?>
                    <li><hr class="dropdown-divider border-secondary"></li>
                    <li><a class="dropdown-item text-danger" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i> Logout</a></li>
                </ul>
            </div>
        </div>
    </div>
</nav>

<script>
document.addEventListener('DOMContentLoaded', function() {
    let oldMsgCount = 0; 
    let oldNotiCount = 0;
    const notiSound = document.getElementById('notiSound');

    // --- 1. MESSENGER POLLING ---
    function checkMessages() {
        fetch('api/fetch_notifications.php')
            .then(response => response.json())
            .then(data => {
                let newCount = parseInt(data.count);
                const msgBadge = document.getElementById('msgBadge');
                const msgIcon = document.getElementById('msgIcon');
                
                if (newCount > 0) {
                    msgBadge.style.display = 'inline-block';
                    msgBadge.innerText = newCount;
                    msgIcon.classList.add('text-warning', 'fa-bounce');
                } else {
                    msgBadge.style.display = 'none';
                    msgIcon.classList.remove('text-warning', 'fa-bounce');
                }

                // Update List
                let html = '';
                if (data.messages.length > 0) {
                    data.messages.forEach(msg => {
                        html += `<li><a class="dropdown-item d-flex align-items-center py-2 border-bottom border-secondary" href="chat.php"><img src="${msg.avatar}" class="rounded-circle me-3 border border-info" style="width: 35px; height: 35px; object-fit: cover;"><div style="flex:1;"><div class="d-flex justify-content-between"><span class="fw-bold small text-white">${msg.sender}</span><span class="text-white-50 extra-small" style="font-size: 0.65rem;">${msg.time}</span></div><div class="text-info small text-truncate" style="max-width: 180px;">${msg.message}</div></div></a></li>`;
                    });
                    document.getElementById('msgList').innerHTML = html;
                }

                if (newCount > oldMsgCount) { playSound(); showToast('New Message', 'You have a new message.'); }
                oldMsgCount = newCount;
            });
    }

    // --- 2. SYSTEM ALERTS POLLING ---
    function checkAlerts() {
        fetch('api/fetch_alerts.php')
            .then(response => response.json())
            .then(data => {
                let newCount = parseInt(data.count);
                const bellBadge = document.getElementById('bellBadge');
                const bellIcon = document.getElementById('bellIcon');

                if (newCount > 0) {
                    bellBadge.style.display = 'inline-block';
                    bellBadge.innerText = newCount;
                    bellIcon.classList.add('text-warning', 'fa-shake');
                } else {
                    bellBadge.style.display = 'none';
                    bellIcon.classList.remove('text-warning', 'fa-shake');
                }

                let html = '';
                if (data.alerts && data.alerts.length > 0) {
                    data.alerts.forEach(al => {
                        let bgClass = (al.is_read == 0) ? 'bg-info bg-opacity-10' : '';
                        let icon = '<div class="bg-dark rounded-circle p-2 me-3 text-info"><i class="fas fa-info-circle"></i></div>';
                        
                        html += `
                        <li>
                            <a class="dropdown-item d-flex align-items-start py-3 border-bottom border-secondary ${bgClass}" href="#" onclick="readAndGo(${al.id}, '${al.link}')">
                                ${icon}
                                <div style="flex:1;">
                                    <div class="d-flex justify-content-between">
                                        <span class="fw-bold small text-white">${al.title}</span>
                                        <span class="text-white-50 extra-small" style="font-size: 0.65rem;">${al.time}</span>
                                    </div>
                                    <div class="text-white-50 small text-wrap" style="line-height:1.4;">${al.message}</div>
                                </div>
                            </a>
                        </li>`;
                    });
                    document.getElementById('notiList').innerHTML = html;
                } else {
                    document.getElementById('notiList').innerHTML = '<li><a class="dropdown-item text-center small text-muted py-3" href="#">No notifications</a></li>';
                }

                if (newCount > oldNotiCount) { playSound(); showToast('New Notification', 'Check your alerts.'); }
                oldNotiCount = newCount;
            });
    }

    function playSound() { if(notiSound) notiSound.play().catch(e => {}); }
    function showToast(title, body) {
        document.getElementById('toastTitle').innerText = title;
        document.getElementById('toastBody').innerText = body;
        new bootstrap.Toast(document.getElementById('msgToast')).show();
    }

    // Init Loops
    checkMessages(); setInterval(checkMessages, 3000);
    checkAlerts(); setInterval(checkAlerts, 5000);
});

// Mark Notification as Read & Redirect
function readAndGo(id, link) {
    const fd = new FormData();
    fd.append('id', id);
    fetch('api/mark_read.php', { method: 'POST', body: fd })
    .then(() => { if(link && link !== '#') window.location.href = link; });
}

// Mark All Read (When Bell Clicked or Link Clicked)
function markAllRead(force = false) {
    if(force) {
        const fd = new FormData();
        fd.append('mark_all', true);
        fetch('api/mark_read.php', { method: 'POST', body: fd });
        document.getElementById('bellBadge').style.display = 'none';
    }
}
</script>