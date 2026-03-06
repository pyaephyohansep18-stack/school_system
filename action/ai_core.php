<?php
session_start();
include '../core/db.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $raw_msg = $_POST['message'];
    
    // ၁။ Input Cleaning
    $msg = strtolower($raw_msg);
    $msg = preg_replace('/\s+/', ' ', $msg); // Remove double spaces
    $msg = trim($msg);
    
    $reply = "";

    // --- 1. GREETINGS (နှုတ်ဆက်ခြင်း) ---
    if (in_array($msg, ['hi', 'hello', 'mingalarbar', 'မင်္ဂလာပါ', 'hey'])) {
        $reply = "မင်္ဂလာပါခင်ဗျာ! 👋\nကျောင်းသားနာမည် ရိုက်ပြီး ရှာနိုင်ပါတယ် (ဥပမာ - Mg Mg)";
    }

    // --- 2. FINANCE (ငွေကြေး) ---
    elseif (strpos($msg, 'income') !== false || strpos($msg, 'ဝင်ငွေ') !== false) {
        $total = $conn->query("SELECT SUM(paid_amount) as t FROM invoices")->fetch_assoc()['t'] ?? 0;
        $reply = "💰 ကျောင်းရဲ့ ဝင်ငွေ စုစုပေါင်း: **" . number_format($total) . " Ks**";
    }
    elseif (strpos($msg, 'expense') !== false || strpos($msg, 'ထွက်ငွေ') !== false) {
        $total = $conn->query("SELECT SUM(amount) as t FROM expenses")->fetch_assoc()['t'] ?? 0;
        $reply = "📉 စရိတ် စုစုပေါင်း: **" . number_format($total) . " Ks**";
    }

    // --- 3. COUNT STUDENTS ---
    elseif (strpos($msg, 'student count') !== false || strpos($msg, 'ကျောင်းသားဦးရေ') !== false || strpos($msg, 'ဘယ်နှယောက်') !== false) {
        $count = $conn->query("SELECT COUNT(*) as c FROM students WHERE status='active'")->fetch_assoc()['c'];
        $reply = "👨‍🎓 လက်ရှိ Active ကျောင်းသားဦးရေ **{$count}** ယောက် ရှိပါတယ်။";
    }

    // --- 4. SMART STUDENT SEARCH (Fallback Logic) ---
    // အပေါ်က Command တွေမဟုတ်ရင်၊ ဒါကို "နာမည်ရှာတာ" လို့ သတ်မှတ်မယ်
    else {
        // "Search", "Find" စတဲ့ စကားလုံးတွေပါရင် ဖယ်ထုတ်မယ် (နာမည်သီးသန့်ယူဖို့)
        $remove_words = ['search', 'find', 'profile', 'info', 'about', 'student', 'ရှာ', 'အကြောင်း', 'ရဲ့', 'for', 'please', 'give', 'me', 'detail'];
        $search_name = $msg;
        foreach($remove_words as $word) {
            $search_name = str_replace($word, '', $search_name);
        }
        $search_name = trim($search_name);

        // နာမည်က တိုလွန်းရင် (ဥပမာ "a" လောက်ပဲရိုက်ရင်) မရှာဘူး
        if(strlen($search_name) < 2) {
            $reply = "🤖 နားမလည်ပါဘူးခင်ဗျာ။\nကျေးဇူးပြုပြီး ကျောင်းသားနာမည် အနည်းဆုံး ၂ လုံး ရိုက်ထည့်ပေးပါ။";
        } else {
            // DATABASE SEARCH
            $sql = "SELECT s.*, c.class_name, c.section 
                    FROM students s 
                    LEFT JOIN classes c ON s.class_id = c.id 
                    WHERE LOWER(s.full_name) LIKE '%$search_name%' 
                    OR LOWER(s.admission_no) LIKE '%$search_name%' 
                    LIMIT 5";
            
            $result = $conn->query($sql);

            if ($result->num_rows == 0) {
                // Not found
                $reply = "❌ **'$search_name'** ဆိုတဲ့ ကျောင်းသားကို ရှာမတွေ့ပါဘူး။\nနာမည်ပေါင်းပုံ မှန်ရဲ့လား ပြန်စစ်ပေးပါဦး။";
            } 
            elseif ($result->num_rows == 1) {
                // Exact Match (၁ ယောက်တည်း တွေ့ရင် Profile တန်းပြ)
                $std = $result->fetch_assoc();
                $sid = $std['id'];

                // Get Fees
                $inv_q = $conn->query("SELECT status FROM invoices WHERE student_id = $sid ORDER BY id DESC LIMIT 1");
                $fee_status = ($inv_q->num_rows > 0) ? $inv_q->fetch_assoc()['status'] : 'unpaid';
                $fee_badge = ($fee_status == 'paid') ? "✅ Paid" : "❌ Unpaid";

                // Get Attendance
                $today = date('Y-m-d');
                $att_q = $conn->query("SELECT status FROM attendance WHERE student_id = $sid AND date = '$today'");
                $att_status = ($att_q->num_rows > 0) ? ucfirst($att_q->fetch_assoc()['status']) : 'Not Marked';

                $reply = "🔍 **Found Student:**<br>" .
                         "👤 **Name:** " . htmlspecialchars($std['full_name']) . "<br>" .
                         "🆔 **ID:** " . $std['admission_no'] . "<br>" .
                         "🎓 **Class:** " . $std['class_name'] . " (" . $std['section'] . ")<br>" .
                         "👪 **Parent:** " . htmlspecialchars($std['parent_name']) . "<br>" .
                         "📞 **Phone:** " . $std['phone'] . "<br>" .
                         "💰 **Fees:** " . $fee_badge . "<br>" .
                         "📅 **Today:** " . $att_status;
            } 
            else {
                // Multiple Matches (ဆင်တူတွေတွေ့ရင် List ထုတ်ပြ)
                $reply = "🔍 **'$search_name'** နဲ့ ဆင်တူတဲ့ ကျောင်းသား **" . $result->num_rows . "** ယောက် တွေ့ပါတယ် -<br><br>";
                while($row = $result->fetch_assoc()) {
                    $reply .= "🔹 **" . htmlspecialchars($row['full_name']) . "** (" . $row['admission_no'] . ") - " . $row['class_name'] . "<br>";
                }
                $reply .= "<br>👉 ကျေးဇူးပြုပြီး နာမည်အပြည့်အစုံ (သို့) ID ရိုက်ပြီး ပြန်ရှာပေးပါ။";
            }
        }
    }

    echo json_encode(['status' => 'success', 'answer' => $reply]);
}
?>