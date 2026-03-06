<?php
session_start();
include 'core/db.php';

// Login Check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'teacher') {
    header("Location: index.php"); exit();
}

$teacher_id = $_SESSION['user_id'];

// Fetch Users (Students & Staff to chat with)
$users = $conn->query("SELECT id, full_name, role, avatar FROM users WHERE id != $teacher_id ORDER BY role ASC, full_name ASC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Teacher Messenger</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        /* --- RESET & LAYOUT --- */
        body { 
            background-color: #0f172a; 
            color: #fff; 
            font-family: 'Segoe UI', sans-serif;
            height: 100vh;
            overflow: hidden; /* Prevent body scroll */
            display: flex;
            flex-direction: column;
        }

        :root {
            --primary: #00d2d3;
            --primary-grad: linear-gradient(135deg, #00d2d3 0%, #009798 100%);
            --sidebar-bg: #1e293b;
            --chat-bg: #0f172a;
            --border-color: rgba(255, 255, 255, 0.1);
        }

        /* --- MAIN CONTAINER --- */
        .chat-container {
            display: flex;
            flex: 1;
            height: 100%;
            position: relative;
            overflow: hidden;
        }

        /* --- LEFT: SIDEBAR (Contacts) --- */
        .contact-list {
            width: 350px;
            background: var(--sidebar-bg);
            border-right: 1px solid var(--border-color);
            display: flex;
            flex-direction: column;
            z-index: 20;
        }

        .sidebar-header {
            padding: 15px;
            border-bottom: 1px solid var(--border-color);
            background: rgba(0,0,0,0.2);
            display: flex; align-items: center; justify-content: space-between;
        }

        .search-box { padding: 10px 15px; }

        .contacts-scroll {
            flex: 1;
            overflow-y: auto;
            padding: 10px;
        }

        .contact-item {
            display: flex;
            align-items: center;
            padding: 12px;
            margin-bottom: 5px;
            border-radius: 12px;
            cursor: pointer;
            transition: 0.2s;
            border: 1px solid transparent;
        }
        .contact-item:hover { background: rgba(255,255,255,0.05); }
        .contact-item.active { 
            background: rgba(0, 210, 211, 0.15); 
            border-left: 3px solid var(--primary);
        }

        .avatar {
            width: 45px; height: 45px; border-radius: 50%;
            object-fit: cover; border: 2px solid var(--border-color);
            background: #333;
        }
        
        .role-badge {
            font-size: 0.65rem; padding: 2px 6px; border-radius: 4px;
            background: rgba(255,255,255,0.1); color: var(--primary);
            text-transform: uppercase; letter-spacing: 0.5px;
        }

        .badge-count {
            background: #ff4757; color: white;
            font-size: 0.7rem; padding: 2px 6px;
            border-radius: 10px; margin-left: auto;
        }

        /* --- RIGHT: CHAT AREA --- */
        .chat-area {
            flex: 1;
            display: flex;
            flex-direction: column;
            background: radial-gradient(circle at center, #1e293b 0%, #0f172a 100%);
            position: relative;
            width: 100%;
        }

        .chat-header {
            height: 65px;
            padding: 0 20px;
            background: rgba(15, 23, 42, 0.95);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid var(--border-color);
            display: flex; align-items: center; justify-content: space-between;
            flex-shrink: 0;
        }

        .messages-box {
            flex: 1;
            padding: 20px;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            gap: 15px;
            scroll-behavior: smooth;
        }

        .chat-input-area {
            padding: 15px;
            background: rgba(15, 23, 42, 0.95);
            border-top: 1px solid var(--border-color);
            flex-shrink: 0;
        }

        /* BUBBLES */
        .msg-bubble {
            max-width: 75%;
            padding: 12px 16px;
            border-radius: 18px;
            font-size: 0.95rem;
            line-height: 1.5;
            word-wrap: break-word;
            position: relative;
        }
        .msg-sent {
            align-self: flex-end;
            background: var(--primary-grad);
            color: #000;
            border-bottom-right-radius: 4px;
            font-weight: 500;
        }
        .msg-received {
            align-self: flex-start;
            background: rgba(255,255,255,0.1);
            color: #fff;
            border: 1px solid var(--border-color);
            border-bottom-left-radius: 4px;
        }
        .msg-time { font-size: 0.65rem; opacity: 0.7; margin-top: 4px; display: block; text-align: right; }

        /* --- MOBILE RESPONSIVE --- */
        .back-btn { display: none; }
        
        @media (max-width: 768px) {
            .contact-list { width: 100%; position: absolute; height: 100%; top: 0; left: 0; }
            .chat-area { 
                width: 100%; position: absolute; height: 100%; top: 0; left: 0;
                transform: translateX(100%); transition: transform 0.3s ease-in-out;
                z-index: 50;
            }
            .chat-area.show { transform: translateX(0); }
            .back-btn { display: block; }
        }

        /* SCROLLBAR */
        ::-webkit-scrollbar { width: 5px; }
        ::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.2); border-radius: 10px; }
    </style>
</head>
<body>

<div class="chat-container">
    
    <div class="contact-list" id="contactPanel">
        <div class="sidebar-header">
            <div class="d-flex align-items-center gap-2" onclick="window.location.href='teacher_portal.php'" style="cursor:pointer">
                <div class="bg-dark rounded-circle d-flex align-items-center justify-content-center text-white border border-secondary" style="width:35px;height:35px;">
                    <i class="fas fa-arrow-left"></i>
                </div>
                <h5 class="fw-bold text-white mb-0">Messages</h5>
            </div>
            <audio id="noti-sound" src="assets/sounds/notification.mp3" preload="auto"></audio>
        </div>
        
        <div class="search-box">
            <input type="text" class="form-control bg-dark text-white border-secondary rounded-pill form-control-sm" placeholder="Search students or staff..." id="searchContact">
        </div>

        <div class="contacts-scroll">
            <?php 
            if($users->num_rows > 0):
                while($u = $users->fetch_assoc()): 
                    // --- SMART AVATAR LOGIC ---
                    $uid = $u['id'];
                    $name_encoded = urlencode($u['full_name']);
                    $default_avatar = "https://ui-avatars.com/api/?name={$name_encoded}&background=random&color=fff&size=128";
                    
                    $db_photo = $u['avatar'];
                    $display_photo = (!empty($db_photo)) ? $db_photo : $default_avatar;

                    // Unread Count
                    $unread = $conn->query("SELECT COUNT(*) as c FROM messages WHERE sender_id = $uid AND receiver_id = $teacher_id AND is_read = 0")->fetch_assoc()['c'];
            ?>
                <div class="contact-item" onclick="openChat(<?php echo $uid; ?>, '<?php echo addslashes($u['full_name']); ?>', '<?php echo $display_photo; ?>', '<?php echo $default_avatar; ?>')">
                    <img src="<?php echo $display_photo; ?>" class="avatar" onerror="this.src='<?php echo $default_avatar; ?>'">
                    <div class="ms-3 flex-grow-1">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <h6 class="mb-0 fw-bold text-white" style="font-size:0.95rem;"><?php echo $u['full_name']; ?></h6>
                            <?php if($unread > 0): ?>
                                <span class="badge-count"><?php echo $unread; ?></span>
                            <?php endif; ?>
                        </div>
                        <span class="role-badge"><?php echo $u['role']; ?></span>
                    </div>
                </div>
            <?php 
                endwhile; 
            else: ?>
                <div class="text-center text-white-50 p-4">No contacts found.</div>
            <?php endif; ?>
        </div>
    </div>

    <div class="chat-area" id="chatPanel">
        
        <div id="emptyState" class="d-flex flex-column align-items-center justify-content-center h-100 text-center p-4">
            <div class="bg-dark p-4 rounded-circle mb-4 shadow" style="border: 1px solid var(--border-color);">
                <i class="fas fa-paper-plane fa-3x" style="color: var(--primary);"></i>
            </div>
            <h4 class="fw-bold text-white">Teacher Messenger</h4>
            <p class="text-white-50">Select a student or colleague to start chatting.</p>
        </div>

        <div id="activeChat" class="d-none flex-column h-100 w-100">
            <div class="chat-header">
                <div class="d-flex align-items-center gap-3">
                    <button class="btn btn-sm btn-dark rounded-circle back-btn text-white" onclick="closeChat()"><i class="fas fa-chevron-left"></i></button>
                    <img src="" id="headerImg" class="avatar" style="width:40px;height:40px;">
                    <div>
                        <h6 class="mb-0 fw-bold text-white" id="headerName">User</h6>
                        <small class="text-success"><i class="fas fa-circle fa-xs me-1"></i> Active Now</small>
                    </div>
                </div>
                <div>
                    <button class="btn btn-link text-white-50"><i class="fas fa-phone"></i></button>
                    <button class="btn btn-link text-white-50"><i class="fas fa-video"></i></button>
                </div>
            </div>

            <div class="messages-box" id="msgBox">
                </div>

            <div class="chat-input-area">
                <form id="chatForm" class="d-flex align-items-center gap-2">
                    <input type="hidden" name="receiver_id" id="receiverInput">
                    
                    <label class="btn btn-dark border border-secondary rounded-circle text-white-50" title="Attach">
                        <i class="fas fa-paperclip"></i>
                        <input type="file" name="file" id="fileInput" hidden>
                    </label>

                    <input type="text" name="message" id="msgInput" class="form-control bg-dark border-secondary text-white rounded-pill" placeholder="Type a message..." autocomplete="off">
                    
                    <button type="submit" class="btn fw-bold rounded-circle shadow" style="background:var(--primary); color:#000;">
                        <i class="fas fa-paper-plane"></i>
                    </button>
                </form>
            </div>
        </div>

    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    let currentReceiver = null;
    let poller = null;

    // 1. OPEN CHAT
    function openChat(id, name, img, defaultImg) {
        currentReceiver = id;
        document.getElementById('receiverInput').value = id;
        document.getElementById('headerName').innerText = name;
        
        const hImg = document.getElementById('headerImg');
        hImg.src = img;
        hImg.onerror = function() { this.src = defaultImg; }; // Fallback

        // UI Transition
        document.getElementById('emptyState').classList.add('d-none');
        document.getElementById('activeChat').classList.remove('d-none');
        document.getElementById('activeChat').classList.add('d-flex');
        
        // Mobile Animation
        if(window.innerWidth <= 768) {
            document.getElementById('chatPanel').classList.add('show');
        }

        // Highlight Active Contact
        document.querySelectorAll('.contact-item').forEach(el => el.classList.remove('active'));
        event.currentTarget.classList.add('active');

        // Load Messages
        fetchMessages(true);
        if(poller) clearInterval(poller);
        poller = setInterval(() => fetchMessages(false), 3000);
    }

    // 2. CLOSE CHAT (Mobile)
    function closeChat() {
        document.getElementById('chatPanel').classList.remove('show');
    }

    // 3. FETCH MESSAGES
    function fetchMessages(forceScroll) {
        if(!currentReceiver) return;
        const fd = new FormData();
        fd.append('fetch_messages', true);
        fd.append('receiver_id', currentReceiver);

        fetch('action/chat_action.php', { method: 'POST', body: fd })
        .then(r => r.text())
        .then(html => {
            const box = document.getElementById('msgBox');
            // Auto scroll logic
            const isAtBottom = box.scrollHeight - box.scrollTop <= box.clientHeight + 150;
            
            if (box.innerHTML !== html) {
                box.innerHTML = html;
                if (forceScroll || isAtBottom) {
                    box.scrollTop = box.scrollHeight;
                    if(!forceScroll) {
                        const audio = document.getElementById('noti-sound');
                        if(audio) audio.play().catch(e => {});
                    }
                }
            }
        });
    }

    // 4. SEND MESSAGE
    document.getElementById('chatForm').addEventListener('submit', function(e) {
        e.preventDefault();
        const msg = document.getElementById('msgInput').value;
        const file = document.getElementById('fileInput').files[0];

        if(!msg.trim() && !file) return;

        const fd = new FormData(this);
        fd.append('send_message', true);

        // Optimistic UI
        document.getElementById('msgInput').value = "";
        document.getElementById('fileInput').value = "";

        fetch('action/chat_action.php', { method: 'POST', body: fd })
        .then(() => {
            fetchMessages(true);
        });
    });

    // 5. SEARCH
    document.getElementById('searchContact').addEventListener('keyup', function() {
        const val = this.value.toLowerCase();
        document.querySelectorAll('.contact-item').forEach(item => {
            const name = item.querySelector('h6').innerText.toLowerCase();
            item.style.display = name.includes(val) ? 'flex' : 'none';
        });
    });
</script>
</body>
</html>