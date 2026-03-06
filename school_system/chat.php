<?php
session_start();
include 'core/db.php';

if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit(); }

$user_id = $_SESSION['user_id'];
$page = 'chat';

// Create Group Logic
if(isset($_POST['create_group'])) {
    $g_name = $_POST['group_name'];
    $conn->query("INSERT INTO chat_groups (group_name, created_by) VALUES ('$g_name', $user_id)");
    $new_gid = $conn->insert_id;
    $conn->query("INSERT INTO chat_group_members (group_id, user_id) VALUES ($new_gid, $user_id)");
    if(!empty($_POST['members'])) {
        foreach($_POST['members'] as $mid) {
            $conn->query("INSERT INTO chat_group_members (group_id, user_id) VALUES ($new_gid, $mid)");
        }
    }
    header("Location: chat.php"); exit();
}

// --- HELPER: TIME FORMATTER ---
function formatChatTime($timestamp) {
    $time_ago = strtotime($timestamp);
    $current_time = time();
    $time_difference = $current_time - $time_ago;
    $seconds = $time_difference;
    $minutes = round($seconds / 60);
    $hours = round($seconds / 3600);
    $days = round($seconds / 86400);

    if ($seconds <= 60) return "Just now";
    else if ($minutes <= 60) return "$minutes m";
    else if ($hours <= 24) return "$hours h";
    else if ($days <= 1) return "Yesterday";
    else return date('d/m', $time_ago);
}

// --- FETCH DATA ---
$departments = $conn->query("SELECT * FROM chat_groups WHERE is_department = 1");
$all_users = $conn->query("SELECT id, full_name, role, avatar FROM users WHERE id != $user_id ORDER BY role ASC, full_name ASC");

// Prepare Users Array for Modal & Search
$users_list = [];
while($row = $all_users->fetch_assoc()) {
    $users_list[] = $row;
}

// --- LOGIC: GET RECENT CHAT HISTORY (Messenger Style) ---
$history = [];

// 1. Get Individual Chats History
foreach($users_list as $u) {
    $uid = $u['id'];
    // Query last message between Me and User
    $last_msg_q = $conn->query("SELECT message, created_at, sender_id, is_read FROM messages 
                                WHERE (sender_id = $user_id AND receiver_id = $uid AND chat_type='individual') 
                                   OR (sender_id = $uid AND receiver_id = $user_id AND chat_type='individual') 
                                ORDER BY created_at DESC LIMIT 1");
    
    if($last_msg_q->num_rows > 0) {
        $msg = $last_msg_q->fetch_assoc();
        $history[] = [
            'id' => $u['id'],
            'type' => 'individual',
            'name' => $u['full_name'],
            'avatar' => !empty($u['avatar']) ? $u['avatar'] : 'assets/img/default_user.png',
            'role' => $u['role'],
            'last_message' => $msg['message'],
            'time' => $msg['created_at'],
            'is_read' => ($msg['sender_id'] != $user_id && $msg['is_read'] == 0) ? false : true, // If I received and not read -> false
            'timestamp' => strtotime($msg['created_at']) // For sorting
        ];
    }
}

// 2. Get Group Chats History
$my_groups = $conn->query("SELECT g.* FROM chat_groups g JOIN chat_group_members m ON g.id = m.group_id WHERE m.user_id = $user_id");
while($g = $my_groups->fetch_assoc()) {
    $gid = $g['id'];
    $last_group_msg = $conn->query("SELECT message, created_at, sender_id FROM messages 
                                    WHERE receiver_id = $gid AND chat_type='group' 
                                    ORDER BY created_at DESC LIMIT 1");
    
    $l_msg = "No messages yet";
    $l_time = $g['created_at']; 
    $ts = strtotime($g['created_at']);

    if($last_group_msg->num_rows > 0) {
        $gm = $last_group_msg->fetch_assoc();
        $l_msg = $gm['message'];
        $l_time = $gm['created_at'];
        $ts = strtotime($gm['created_at']);
    }

    $history[] = [
        'id' => $g['id'],
        'type' => 'group',
        'name' => $g['group_name'],
        'avatar' => ($g['is_department']) ? 'assets/img/dept.png' : 'assets/img/group.png',
        'role' => ($g['is_department']) ? 'Department' : 'Group',
        'last_message' => $l_msg,
        'time' => $l_time,
        'is_read' => true, // Groups don't have simple read receipts in this logic yet
        'timestamp' => $ts
    ];
}

// 3. Sort History by Date DESC
usort($history, function($a, $b) {
    return $b['timestamp'] - $a['timestamp'];
});
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Messenger</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">

    <style>
        #content { padding: 30px !important; height: 100vh; display: flex; flex-direction: column; overflow: hidden; }
        :root { --chat-sidebar-w: 340px; --primary-grad: linear-gradient(135deg, #00d2d3 0%, #009798 100%); --bg-dark: #0f172a; --bg-darker: #1e293b; --border-color: rgba(255, 255, 255, 0.1); }
        .messenger-wrapper { display: flex; flex: 1; overflow: hidden; background: var(--bg-dark); position: relative; border-radius: 20px; border: 1px solid var(--border-color); box-shadow: 0 10px 30px rgba(0,0,0,0.3); }
        
        .chat-sidebar { width: var(--chat-sidebar-w); background: var(--bg-darker); border-right: 1px solid var(--border-color); display: flex; flex-direction: column; z-index: 20; }
        .search-box { padding: 15px; background: rgba(0,0,0,0.2); border-bottom: 1px solid var(--border-color); display: flex; gap: 10px; }
        .user-list-scroll { flex: 1; overflow-y: auto; padding: 10px; }
        
        /* USER ITEM (MESSENGER STYLE) */
        .user-item { display: flex; align-items: center; padding: 12px 15px; margin-bottom: 2px; border-radius: 10px; cursor: pointer; transition: 0.2s; position: relative; }
        .user-item:hover { background: rgba(255,255,255,0.05); }
        .user-item.active { background: rgba(0, 210, 211, 0.15); }
        .u-avatar { width: 48px; height: 48px; border-radius: 50%; object-fit: cover; border: 2px solid var(--border-color); background: #333; flex-shrink: 0; }
        
        .chat-info { flex: 1; margin-left: 12px; overflow: hidden; }
        .chat-name-row { display: flex; justify-content: space-between; align-items: center; margin-bottom: 2px; }
        .chat-name { font-weight: 600; color: #fff; font-size: 0.95rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .chat-time { font-size: 0.7rem; color: rgba(255,255,255,0.5); white-space: nowrap; }
        
        .chat-preview { font-size: 0.8rem; color: rgba(255,255,255,0.5); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .unread .chat-preview, .unread .chat-time { color: #fff; font-weight: 700; }
        .unread .chat-name { color: #00d2d3; }
        .unread-dot { width: 10px; height: 10px; background: #00d2d3; border-radius: 50%; position: absolute; right: 15px; top: 50%; transform: translateY(-50%); }

        .chat-area { flex: 1; display: flex; flex-direction: column; background: radial-gradient(circle at center, #1e293b 0%, #0f172a 100%); position: relative; width: 100%; }
        .chat-header { height: 65px; padding: 0 20px; background: rgba(15, 23, 42, 0.95); border-bottom: 1px solid var(--border-color); display: flex; align-items: center; justify-content: space-between; flex-shrink: 0; }
        .messages-box { flex: 1; padding: 20px; overflow-y: auto; display: flex; flex-direction: column; gap: 10px; scroll-behavior: smooth; }
        .input-box { padding: 15px; background: rgba(15, 23, 42, 0.95); border-top: 1px solid var(--border-color); flex-shrink: 0; }
        .msg { max-width: 75%; padding: 10px 15px; border-radius: 15px; font-size: 0.95rem; }
        .back-btn { display: none; }
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.1); border-radius: 3px; }

        .typing-indicator { display: none; align-self: flex-start; background: rgba(255,255,255,0.1); padding: 10px 15px; border-radius: 20px; margin-bottom: 10px; color: #fff; font-size: 0.8rem; }
        .typing-dots span { display: inline-block; width: 6px; height: 6px; background: #00d2d3; border-radius: 50%; animation: typing 1.4s infinite ease-in-out both; margin-right: 3px; }
        .typing-dots span:nth-child(1) { animation-delay: -0.32s; }
        .typing-dots span:nth-child(2) { animation-delay: -0.16s; }
        @keyframes typing { 0%, 80%, 100% { transform: scale(0); } 40% { transform: scale(1); } }

        @media (max-width: 768px) {
            #content { padding: 0 !important; }
            .messenger-wrapper { border-radius: 0; border: none; }
            .chat-sidebar { width: 100%; position: absolute; height: 100%; }
            .chat-area { position: absolute; width: 100%; height: 100%; transform: translateX(100%); transition: transform 0.3s; z-index: 50; }
            .chat-area.show { transform: translateX(0); }
            .back-btn { display: block; }
        }
    </style>
</head>
<body>

    <div class="wrapper">
        <?php include 'includes/sidebar.php'; ?>

        <div id="content">
            <?php include 'includes/header.php'; ?>
            <audio id="noti-sound" src="assets/sounds/notification.mp3" preload="auto"></audio>

            <div class="messenger-wrapper">
                
                <div class="chat-sidebar">
                    <div class="search-box">
                        <input type="text" id="searchUser" class="form-control bg-dark text-white border-secondary rounded-pill" placeholder="Search Messenger...">
                        <button class="btn btn-outline-info rounded-circle ms-2" data-bs-toggle="modal" data-bs-target="#createGroupModal"><i class="fas fa-edit"></i></button>
                    </div>
                    
                    <div class="user-list-scroll">
                        
                        <?php if(!empty($history)): ?>
                            <div class="p-2 text-white-50 small fw-bold text-uppercase" style="letter-spacing: 1px;">Recent Chats</div>
                            <?php foreach($history as $chat): 
                                $unreadClass = ($chat['is_read'] === false) ? 'unread' : '';
                            ?>
                                <div class="user-item <?php echo $unreadClass; ?>" id="chat-<?php echo $chat['type']; ?>-<?php echo $chat['id']; ?>" 
                                     onclick="openChat(<?php echo $chat['id']; ?>, '<?php echo $chat['type']; ?>', '<?php echo addslashes($chat['name']); ?>', '<?php echo $chat['avatar']; ?>')">
                                    
                                    <img src="<?php echo $chat['avatar']; ?>" class="u-avatar">
                                    
                                    <div class="chat-info">
                                        <div class="chat-name-row">
                                            <div class="chat-name"><?php echo $chat['name']; ?></div>
                                            <div class="chat-time"><?php echo formatChatTime($chat['time']); ?></div>
                                        </div>
                                        <div class="chat-preview">
                                            <?php echo ($chat['type'] == 'group') ? '<i class="fas fa-users text-white-50 me-1" style="font-size:0.7rem;"></i>' : ''; ?>
                                            <?php echo (strlen($chat['last_message']) > 25) ? substr($chat['last_message'], 0, 25) . '...' : $chat['last_message']; ?>
                                        </div>
                                    </div>
                                    <?php if($chat['is_read'] === false): ?>
                                        <div class="unread-dot"></div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                            <hr class="border-secondary my-3 opacity-50">
                        <?php endif; ?>

                        <div class="p-2 text-white-50 small fw-bold text-uppercase" style="letter-spacing: 1px;">All Contacts</div>
                        
                        <?php 
                            $departments->data_seek(0);
                            while($dept = $departments->fetch_assoc()): 
                        ?>
                            <div class="user-item contact-item" onclick="openChat(<?php echo $dept['id']; ?>, 'group', '<?php echo $dept['group_name']; ?>', 'assets/img/dept.png')">
                                <div class="u-avatar d-flex align-items-center justify-content-center bg-secondary text-white"><i class="fas fa-building"></i></div>
                                <div class="ms-3">
                                    <h6 class="mb-0 text-white fw-bold" style="font-size:0.95rem;"><?php echo $dept['group_name']; ?></h6>
                                    <small class="text-white-50">Department</small>
                                </div>
                            </div>
                        <?php endwhile; ?>

                        <?php foreach($users_list as $u): 
                            $display_photo = (!empty($u['avatar'])) ? $u['avatar'] : "assets/img/default_user.png";
                        ?>
                            <div class="user-item contact-item" id="user-<?php echo $u['id']; ?>" onclick="openChat(<?php echo $u['id']; ?>, 'individual', '<?php echo addslashes($u['full_name']); ?>', '<?php echo $display_photo; ?>')">
                                <img src="<?php echo $display_photo; ?>" class="u-avatar">
                                <div class="ms-3">
                                    <h6 class="mb-0 text-white fw-bold" style="font-size:0.95rem;"><?php echo $u['full_name']; ?></h6>
                                    <small class="text-white-50"><?php echo ucfirst($u['role']); ?></small>
                                </div>
                            </div>
                        <?php endforeach; ?>

                    </div>
                </div>

                <div class="chat-area" id="chatPanel">
                    <div id="emptyState" class="d-flex flex-column align-items-center justify-content-center h-100 text-center">
                        <div class="bg-dark p-4 rounded-circle mb-3 shadow">
                            <i class="fas fa-paper-plane fa-3x text-info"></i>
                        </div>
                        <h4 class="text-white fw-bold">Your Messages</h4>
                        <p class="text-white-50">Select a chat to start messaging</p>
                    </div>

                    <div id="activeChat" class="d-none flex-column h-100 w-100">
                        <div class="chat-header">
                            <div class="d-flex align-items-center gap-3">
                                <button class="btn btn-dark btn-sm rounded-circle back-btn text-white" onclick="closeChat()"><i class="fas fa-arrow-left"></i></button>
                                <img src="" id="headerImg" class="u-avatar">
                                <div>
                                    <h6 class="mb-0 text-white fw-bold" id="headerName">Name</h6>
                                    <small class="text-success" id="statusText">Active Now</small>
                                </div>
                            </div>
                        </div>

                        <div class="messages-box" id="msgBox">
                            </div>
                        
                        <div class="px-4">
                            <div id="typingIndicator" class="typing-indicator">
                                <div class="d-flex align-items-center">
                                    <div class="typing-dots me-2"><span></span><span></span><span></span></div>
                                    <span id="typingText" class="small">Typing...</span>
                                </div>
                            </div>
                        </div>

                        <div class="input-box">
                            <form id="chatForm" class="d-flex align-items-center gap-2">
                                <input type="hidden" name="receiver_id" id="receiverInput">
                                <input type="hidden" name="chat_type" id="chatTypeInput">
                                <label class="btn btn-dark border-secondary rounded-circle text-white-50">
                                    <i class="fas fa-paperclip"></i>
                                    <input type="file" name="file" id="fileInput" hidden>
                                </label>
                                <input type="text" name="message" id="msgInput" class="form-control bg-dark border-secondary text-white rounded-pill" placeholder="Type a message..." autocomplete="off">
                                <button type="submit" class="btn rounded-circle text-dark fw-bold shadow" style="background: var(--primary-grad);"><i class="fas fa-paper-plane"></i></button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="createGroupModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content bg-dark text-white border-secondary">
                <form method="POST">
                    <div class="modal-header border-secondary"><h5 class="modal-title">Create Group</h5></div>
                    <div class="modal-body">
                        <input type="text" name="group_name" class="form-control mb-3" placeholder="Group Name" required>
                        <div style="max-height: 200px; overflow-y: auto;">
                            <?php foreach($users_list as $au): ?>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="members[]" value="<?php echo $au['id']; ?>">
                                    <label class="form-check-label"><?php echo $au['full_name']; ?></label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="modal-footer border-secondary"><button type="submit" name="create_group" class="btn btn-info">Create</button></div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Sidebar Toggle
        if(document.getElementById('sidebarCollapse')){
            document.getElementById('sidebarCollapse').addEventListener('click', function () { document.getElementById('sidebar').classList.toggle('active'); });
        }

        // Auto-Open Chat from URL (uid)
        document.addEventListener("DOMContentLoaded", function() {
            const params = new URLSearchParams(window.location.search);
            const uid = params.get('uid'); 
            if(uid) {
                // Try to find in History first (chat-individual-ID), else Contacts (user-ID)
                let item = document.getElementById('chat-individual-' + uid);
                if(!item) item = document.getElementById('user-' + uid);
                
                if(item) {
                    item.click();
                    window.history.replaceState({}, document.title, window.location.pathname);
                }
            }
        });

        let currentId = null, currentType = null, poller = null, typingPoller = null;
        let lastTypingTime = 0;

        function openChat(id, type, name, img) {
            currentId = id;
            currentType = type;
            document.getElementById('receiverInput').value = id;
            document.getElementById('chatTypeInput').value = type;
            document.getElementById('headerName').innerText = name;
            document.getElementById('headerImg').src = img;
            
            document.getElementById('emptyState').classList.add('d-none');
            document.getElementById('activeChat').classList.remove('d-none');
            document.getElementById('activeChat').classList.add('d-flex');
            
            if(window.innerWidth <= 768) { document.getElementById('chatPanel').classList.add('show'); }
            
            // Highlight active
            document.querySelectorAll('.user-item').forEach(el => el.classList.remove('active'));
            if(event.currentTarget) event.currentTarget.classList.add('active');

            fetchMessages(true);
            if(poller) clearInterval(poller);
            poller = setInterval(() => fetchMessages(false), 3000); 

            if(typingPoller) clearInterval(typingPoller);
            typingPoller = setInterval(checkTypingStatus, 2000); 
        }

        function closeChat() { document.getElementById('chatPanel').classList.remove('show'); }

        function fetchMessages(forceScroll) {
            if(!currentId) return;
            const fd = new FormData();
            fd.append('fetch_messages', true);
            fd.append('chat_id', currentId);
            fd.append('chat_type', currentType);

            fetch('action/chat_action.php', { method: 'POST', body: fd })
            .then(r => r.text())
            .then(html => {
                const box = document.getElementById('msgBox');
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

        // Typing & Sending
        const msgInput = document.getElementById('msgInput');
        msgInput.addEventListener('input', function() {
            const now = Date.now();
            if (now - lastTypingTime > 2000) {
                const fd = new FormData();
                fd.append('typing_action', 'set');
                fd.append('chat_id', currentId);
                fd.append('chat_type', currentType);
                fetch('action/chat_action.php', { method: 'POST', body: fd });
                lastTypingTime = now;
            }
        });

        function checkTypingStatus() {
            if(!currentId) return;
            const fd = new FormData();
            fd.append('typing_action', 'check');
            fd.append('chat_id', currentId);
            fd.append('chat_type', currentType);

            fetch('action/chat_action.php', { method: 'POST', body: fd })
            .then(r => r.text())
            .then(res => {
                const indicator = document.getElementById('typingIndicator');
                const text = document.getElementById('typingText');
                if(res.trim() !== 'no') {
                    text.innerText = (res.trim() === 'typing') ? "Typing..." : res + " is typing...";
                    indicator.style.display = 'block';
                    const box = document.getElementById('msgBox');
                    if (box.scrollHeight - box.scrollTop <= box.clientHeight + 100) box.scrollTop = box.scrollHeight;
                } else {
                    indicator.style.display = 'none';
                }
            });
        }

        document.getElementById('chatForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const msg = msgInput.value;
            const file = document.getElementById('fileInput').files[0];
            if(!msg.trim() && !file) return;

            const fd = new FormData(this);
            fd.append('send_message', true);
            msgInput.value = "";
            document.getElementById('fileInput').value = "";

            fetch('action/chat_action.php', { method: 'POST', body: fd }).then(() => fetchMessages(true));
        });

        // Search Filter
        document.getElementById('searchUser').addEventListener('keyup', function() {
            const val = this.value.toLowerCase();
            document.querySelectorAll('.user-item').forEach(el => {
                const name = el.querySelector('.chat-name') ? el.querySelector('.chat-name').innerText.toLowerCase() : el.querySelector('h6').innerText.toLowerCase();
                el.style.display = name.includes(val) ? 'flex' : 'none';
            });
        });
    </script>
</body>
</html>