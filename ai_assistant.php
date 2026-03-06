<style>
    /* --- AI CHAT WIDGET STYLES --- */
    :root {
        --ai-primary: #00d2d3;
        --ai-bg: rgba(15, 23, 42, 0.95);
        --ai-glass: rgba(255, 255, 255, 0.1);
        --ai-border: rgba(255, 255, 255, 0.15);
    }

    /* Floating Action Button (FAB) */
    .ai-fab {
        position: fixed;
        bottom: 30px;
        right: 30px;
        width: 60px;
        height: 60px;
        background: linear-gradient(135deg, #00d2d3, #0097e6);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        box-shadow: 0 0 20px rgba(0, 210, 211, 0.6);
        z-index: 9999;
        transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        animation: float 3s ease-in-out infinite;
    }

    .ai-fab:hover {
        transform: scale(1.1) rotate(10deg);
        box-shadow: 0 0 30px rgba(0, 210, 211, 0.8);
    }

    .ai-fab i {
        font-size: 28px;
        color: #fff;
    }

    /* Chat Box Container */
    .ai-chat-box {
        position: fixed;
        bottom: 100px;
        right: 30px;
        width: 380px;
        height: 550px;
        background: var(--ai-bg);
        backdrop-filter: blur(15px);
        -webkit-backdrop-filter: blur(15px);
        border: 1px solid var(--ai-border);
        border-radius: 20px;
        display: none; /* Hidden by default */
        flex-direction: column;
        box-shadow: 0 20px 50px rgba(0, 0, 0, 0.5);
        z-index: 9999;
        overflow: hidden;
        opacity: 0;
        transform: translateY(20px);
        transition: opacity 0.3s, transform 0.3s;
    }

    .ai-chat-box.active {
        display: flex;
        opacity: 1;
        transform: translateY(0);
    }

    /* Header */
    .ai-header {
        background: linear-gradient(90deg, #00d2d3, #0097e6);
        padding: 15px 20px;
        color: white;
        display: flex;
        justify-content: space-between;
        align-items: center;
        box-shadow: 0 4px 15px rgba(0,0,0,0.2);
    }

    .ai-title {
        font-family: 'Orbitron', sans-serif;
        font-weight: bold;
        letter-spacing: 1px;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    /* Chat Body */
    .ai-body {
        flex: 1;
        padding: 20px;
        overflow-y: auto;
        display: flex;
        flex-direction: column;
        gap: 15px;
        background-image: 
            radial-gradient(at 0% 0%, rgba(0, 210, 211, 0.05) 0, transparent 50%), 
            radial-gradient(at 100% 100%, rgba(0, 151, 230, 0.05) 0, transparent 50%);
    }

    /* Messages */
    .msg {
        max-width: 80%;
        padding: 12px 16px;
        border-radius: 12px;
        font-size: 0.9rem;
        line-height: 1.5;
        position: relative;
        word-wrap: break-word;
    }

    .msg-ai {
        background: rgba(255, 255, 255, 0.1);
        color: #e2e8f0;
        border-bottom-left-radius: 2px;
        align-self: flex-start;
        border: 1px solid rgba(255,255,255,0.05);
    }

    .msg-user {
        background: linear-gradient(135deg, #00d2d3, #0097e6);
        color: #fff;
        border-bottom-right-radius: 2px;
        align-self: flex-end;
        box-shadow: 0 4px 15px rgba(0, 210, 211, 0.2);
    }

    /* Typing Indicator */
    .typing {
        display: none;
        align-self: flex-start;
        background: rgba(255, 255, 255, 0.05);
        padding: 10px 15px;
        border-radius: 20px;
        font-size: 0.8rem;
        color: #94a3b8;
        margin-bottom: 10px;
        margin-left: 20px;
    }
    .dot {
        display: inline-block; width: 6px; height: 6px;
        border-radius: 50%; background: #94a3b8;
        margin-right: 3px; animation: bounce 1.4s infinite ease-in-out both;
    }
    .dot:nth-child(1) { animation-delay: -0.32s; }
    .dot:nth-child(2) { animation-delay: -0.16s; }

    /* Footer */
    .ai-footer {
        padding: 15px;
        background: rgba(0, 0, 0, 0.2);
        border-top: 1px solid var(--ai-border);
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .ai-input {
        flex: 1;
        background: rgba(255, 255, 255, 0.05);
        border: 1px solid var(--ai-border);
        border-radius: 25px;
        padding: 10px 20px;
        color: white;
        outline: none;
        transition: 0.3s;
    }
    .ai-input:focus {
        background: rgba(255, 255, 255, 0.1);
        border-color: var(--ai-primary);
    }

    .btn-send {
        background: transparent;
        border: none;
        color: var(--ai-primary);
        font-size: 1.2rem;
        cursor: pointer;
        transition: 0.2s;
    }
    .btn-send:hover { color: #fff; transform: scale(1.1); }

    /* Animations */
    @keyframes float {
        0% { transform: translateY(0px); }
        50% { transform: translateY(-10px); }
        100% { transform: translateY(0px); }
    }
    @keyframes bounce {
        0%, 80%, 100% { transform: scale(0); }
        40% { transform: scale(1); }
    }

    /* Scrollbar */
    .ai-body::-webkit-scrollbar { width: 5px; }
    .ai-body::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.2); border-radius: 10px; }
</style>

<div class="ai-fab" onclick="toggleAIChat()">
    <i class="fas fa-robot"></i>
</div>

<div class="ai-chat-box" id="aiChatBox">
    
    <div class="ai-header">
        <div class="ai-title">
            <i class="fas fa-brain"></i> SCHOOL AI
        </div>
        <div style="cursor: pointer;" onclick="toggleAIChat()">
            <i class="fas fa-times"></i>
        </div>
    </div>

    <div class="ai-body" id="aiMessages">
        <div class="msg msg-ai">
            <i class="fas fa-robot me-2 text-info"></i>
            <strong>မင်္ဂလာပါ!</strong><br>
            ကျွန်တော်က ကျောင်းစီမံခန့်ခွဲမှု AI Assistant ပါ။<br>
            <br>
            <span class="small text-white-50">
                Data တွေကို မေးမြန်းနိုင်သလို၊ စာရင်းဇယားတွေကိုလည်း ရှာခိုင်းနိုင်ပါတယ်။<br>
                <em>(ဥပမာ - "Grade 10 ကျောင်းသားစာရင်း ပြပါ" သို့မဟုတ် "ဒီလ ဝင်ငွေ ဘယ်လောက်လဲ")</em>
            </span>
        </div>
    </div>

    <div class="typing" id="aiTyping">
        AI is thinking <div class="dot"></div><div class="dot"></div><div class="dot"></div>
    </div>

    <div class="ai-footer">
        <button class="btn-send text-white-50 me-2" title="Voice Input (Coming Soon)">
            <i class="fas fa-microphone"></i>
        </button>
        <input type="text" id="aiInput" class="ai-input" placeholder="မေးချင်တာ ရေးလိုက်ပါ..." onkeypress="handleEnter(event)">
        <button class="btn-send" onclick="sendAIMessage()">
            <i class="fas fa-paper-plane"></i>
        </button>
    </div>
</div>

<script>
    // Toggle Chat Box
    function toggleAIChat() {
        const box = document.getElementById('aiChatBox');
        if (box.classList.contains('active')) {
            box.classList.remove('active');
            setTimeout(() => box.style.display = 'none', 300); // Wait for transition
        } else {
            box.style.display = 'flex';
            setTimeout(() => box.classList.add('active'), 10); // Trigger transition
            document.getElementById('aiInput').focus();
        }
    }

    // Handle Enter Key
    function handleEnter(e) {
        if (e.key === 'Enter') sendAIMessage();
    }

    // Send Message Logic
    function sendAIMessage() {
        const input = document.getElementById('aiInput');
        const msg = input.value.trim();
        const chatBody = document.getElementById('aiMessages');
        const typingIndicator = document.getElementById('aiTyping');

        if (!msg) return;

        // 1. Add User Message
        appendMessage(msg, 'user');
        input.value = '';

        // 2. Show Typing Indicator
        typingIndicator.style.display = 'block';
        chatBody.scrollTop = chatBody.scrollHeight; // Auto scroll

        // 3. Send to Backend (ai_core.php)
        fetch('action/ai_core.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'message=' + encodeURIComponent(msg)
        })
        .then(response => response.json())
        .then(data => {
            // Hide Typing
            typingIndicator.style.display = 'none';
            
            if (data.status === 'success') {
                // Typewriter Effect for AI Reply
                appendMessage(data.answer, 'ai');
            } else {
                appendMessage("⚠️ Error: " + data.answer, 'ai');
            }
        })
        .catch(err => {
            console.error(err);
            typingIndicator.style.display = 'none';
            appendMessage("⚠️ Connection Failed. Please check ai_core.php setup.", 'ai');
        });
    }

    // Helper: Append Message to Chat
    function appendMessage(text, sender) {
        const chatBody = document.getElementById('aiMessages');
        const div = document.createElement('div');
        div.className = 'msg msg-' + sender;
        
        // Convert Newlines to <br> for AI formatting
        div.innerHTML = text.replace(/\n/g, '<br>');
        
        chatBody.appendChild(div);
        chatBody.scrollTop = chatBody.scrollHeight;
    }
</script>