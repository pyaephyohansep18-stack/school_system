<?php
session_start();
include 'core/db.php';

// Login Check
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$school_name = "SCHOOL ERP SYSTEM";
$version = "2.0 (Grand Master Edition)";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Official User Manual - <?php echo $school_name; ?></title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@600&family=Rajdhani:wght@500;600&family=Padauk:wght@400;700&display=swap" rel="stylesheet">

    <style>
        /* --- CORE VARIABLES --- */
        :root {
            --primary: #00d2d3;      /* Neon Cyan */
            --secondary: #54a0ff;    /* Blue */
            --dark-bg: #0f172a;      /* Dark Blue Screen */
            --glass: rgba(15, 23, 42, 0.7);
            --border: 1px solid rgba(0, 210, 211, 0.3);
            --text-main: #e2e8f0;
        }

        body {
            background-color: var(--dark-bg) !important;
            color: var(--text-main) !important;
            font-family: 'Rajdhani', 'Padauk', sans-serif;
            font-size: 1.15rem; /* Increased Base Font Size */
            line-height: 1.8;   /* Better Readability */
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        /* --- SCREEN ONLY UI --- */
        @media screen {
            #sidebar { position: fixed; height: 100vh; width: 250px; background: #0b1120; border-right: var(--border); z-index: 1000; }
            .content-wrapper { margin-left: 250px; padding: 30px; }
            .control-bar {
                background: rgba(15, 23, 42, 0.9); backdrop-filter: blur(10px);
                border-bottom: var(--border); padding: 15px; position: sticky; top: 0; z-index: 999;
                display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;
            }
        }

        /* --- SHARED STYLES --- */
        .manual-card {
            border: 1px solid #00d2d3 !important;
            border-radius: 15px;
            padding: 50px; /* More Padding */
            margin-bottom: 40px;
            background-color: #1e293b !important;
            color: #fff !important;
            break-inside: avoid;
            box-shadow: 0 0 15px rgba(0, 210, 211, 0.2);
        }

        /* Typography Updates */
        h1 { font-family: 'Orbitron', sans-serif; font-size: 2.5rem !important; color: #00d2d3 !important; border-bottom: 3px solid #00d2d3 !important; padding-bottom: 15px; margin-bottom: 30px; }
        h2 { font-family: 'Orbitron', sans-serif; font-size: 2rem !important; color: #00d2d3 !important; border-bottom: 2px solid #00d2d3 !important; padding-bottom: 10px; margin-bottom: 25px; margin-top: 40px; }
        h3 { font-size: 1.5rem !important; color: #54a0ff !important; margin-top: 35px; border-left: 6px solid #00d2d3 !important; padding-left: 20px; font-weight: bold; }
        
        p, li { font-size: 1.15rem !important; color: #cbd5e1 !important; margin-bottom: 15px; }
        strong { color: #fff !important; font-weight: 700; }

        .role-badge {
            background-color: #00d2d3 !important; color: #000 !important;
            padding: 8px 20px; border-radius: 30px; font-weight: bold; font-size: 1rem;
            display: inline-block; margin-bottom: 20px; border: 1px solid #fff;
        }

        /* Full Width Images */
        .screenshot-frame {
            border: 2px dashed #54a0ff !important;
            border-radius: 10px;
            padding: 5px;
            margin: 30px 0;
            background: rgba(84, 160, 255, 0.1) !important;
            text-align: center;
            overflow: hidden;
        }
        .screenshot-frame img { 
            width: 100% !important; 
            max-width: 100% !important; 
            height: auto; 
            border-radius: 5px; 
            border: 1px solid #555; 
            display: block; 
        }
        .caption { color: #94a3b8 !important; font-size: 1rem; margin-top: 10px; font-style: italic; }

        /* Feature Grid */
        .feature-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 30px; margin-top: 30px; }
        .feature-item { border: 1px solid var(--border); padding: 25px; border-radius: 12px; background: rgba(0,0,0,0.2) !important; }
        .feature-item h4 { font-size: 1.3rem !important; margin-bottom: 10px; }

        /* --- PRINT SPECIFIC (Large Text for Paper) --- */
        @media print {
            @page { size: A4; margin: 10mm; }
            body { margin: 0; padding: 0; background-color: #0f172a !important; font-size: 14pt !important; }
            
            #sidebar, .control-bar, .no-print { display: none !important; }
            .content-wrapper { margin: 0 !important; padding: 0 !important; width: 100% !important; }
            
            .manual-card { page-break-inside: avoid; background-color: #1e293b !important; padding: 40px !important; }
            .cover-page { height: 98vh; display: flex; flex-direction: column; justify-content: center; align-items: center; border: 8px double #00d2d3 !important; }
            .page-break { page-break-before: always; }
            
            /* Text Sizes for Print */
            h1 { font-size: 32pt !important; }
            h2 { font-size: 24pt !important; }
            h3 { font-size: 18pt !important; }
            p, li, td, th { font-size: 14pt !important; line-height: 1.6 !important; }
            .role-badge { font-size: 12pt !important; }
            
            a { text-decoration: none; color: #54a0ff !important; }
        }

        .mm-text { display: none; line-height: 2; text-align: justify; }
        .en-text { display: block; line-height: 1.8; text-align: justify; }
        body.show-mm .mm-text { display: block; }
        body.show-mm .en-text { display: none; }
    </style>
</head>
<body>

    <div id="sidebar" class="no-print">
        <?php include 'includes/sidebar.php'; ?>
    </div>

    <div class="content-wrapper">
        
        <div class="control-bar no-print">
            <h4 class="mb-0 text-white"><i class="fas fa-book-reader me-2 text-info"></i> User Manual</h4>
            <div class="d-flex gap-2">
                <button class="btn btn-outline-light btn-sm" onclick="toggleLang('en')">English</button>
                <button class="btn btn-outline-warning btn-sm" onclick="toggleLang('mm')">Myanmar</button>
                <button class="btn btn-info btn-sm fw-bold" onclick="window.print()"><i class="fas fa-print me-2"></i> Print (Big Font)</button>
            </div>
        </div>

        <div class="manual-card cover-page text-center">
            <div class="mb-5">
                <i class="fas fa-school fa-7x" style="color: var(--primary);"></i>
            </div>
            <h1><?php echo $school_name; ?></h1>
            <h2 style="border:none; font-size: 2rem !important; color: #94a3b8 !important;">ENTERPRISE RESOURCE PLANNING</h2>
            <div style="margin-top: 100px;">
                <h3 style="border:none; text-align: center; color: #fff !important; font-size: 24pt !important;">OFFICIAL DOCUMENTATION</h3>
                <p style="font-size: 16pt !important;"><strong>System Version:</strong> 2.0.1</p>
                <p style="font-size: 16pt !important;"><strong>Developed By:</strong> Pyi Phyoe Han</p>
                <p style="font-size: 16pt !important;"><strong>Date:</strong> <?php echo date('F d, Y'); ?></p>
            </div>
            <div style="margin-top: auto; font-size: 12pt; color: #555;">CONFIDENTIAL DOCUMENT &copy; <?php echo date('Y'); ?></div>
        </div>

        <div class="page-break"></div>

        <div class="manual-card">
            <h2 class="text-center mb-4">TABLE OF CONTENTS</h2>
            <ul class="list-group list-group-flush bg-transparent">
                <li class="list-group-item bg-transparent d-flex justify-content-between text-reset border-secondary py-3"><span>1. System Overview & Architecture</span> <span>Pg. 3</span></li>
                <li class="list-group-item bg-transparent d-flex justify-content-between text-reset border-secondary py-3"><span>2. Parent Portal (Mobile App)</span> <span>Pg. 5</span></li>
                <li class="list-group-item bg-transparent d-flex justify-content-between text-reset border-secondary py-3"><span>3. Student Portal (LMS)</span> <span>Pg. 8</span></li>
                <li class="list-group-item bg-transparent d-flex justify-content-between text-reset border-secondary py-3"><span>4. Teacher Portal & Grading</span> <span>Pg. 12</span></li>
                <li class="list-group-item bg-transparent d-flex justify-content-between text-reset border-secondary py-3"><span>5. Finance & Accounting</span> <span>Pg. 16</span></li>
                <li class="list-group-item bg-transparent d-flex justify-content-between text-reset border-secondary py-3"><span>6. GA & Transport (Driver App)</span> <span>Pg. 20</span></li>
                <li class="list-group-item bg-transparent d-flex justify-content-between text-reset border-secondary py-3"><span>7. Security: QR & ID Cards</span> <span>Pg. 24</span></li>
            </ul>
        </div>

        <div class="page-break"></div>

        <div id="overview" class="manual-card">
            <h2>1. System Overview</h2>
            <div class="en-text">
                <p>The School ERP is a centralized platform connecting all stakeholders: Admins, Teachers, Students, Parents, and Drivers.</p>
                <div class="screenshot-frame">
                    <img src="assets/img/manual/admin_dashboard.png" alt="Dashboard Screenshot" onerror="this.style.display='none'; this.parentNode.innerHTML='[ Screenshot Placeholder: assets/img/manual/admin_dashboard.png ]';">
                    <div class="caption">Figure 1.1: The Admin Command Center Dashboard</div>
                </div>
                <h4>Key Features:</h4>
                <ul>
                    <li><strong>Role-Based Security:</strong> Strict access control for different user types.</li>
                    <li><strong>Real-Time Data:</strong> Changes in the Admin panel reflect instantly on Student/Parent portals.</li>
                </ul>
            </div>
            <div class="mm-text">
                <p>School ERP စနစ်သည် ကျောင်း၏ အဓိက အခန်းကဏ္ဍများဖြစ်သော စီမံခန့်ခွဲသူ၊ ဆရာ၊ ကျောင်းသား၊ မိဘနှင့် ယာဉ်မောင်းများကို တစ်နေရာတည်းတွင် ချိတ်ဆက်ပေးထားသော စနစ်ဖြစ်သည်။</p>
                <div class="screenshot-frame">
                    <img src="assets/img/manual/admin_dashboard.png" alt="Dashboard Screenshot" onerror="this.style.display='none'; this.parentNode.innerHTML='[ ပုံထည့်ရန်နေရာ: assets/img/manual/admin_dashboard.png ]';">
                    <div class="caption">ပုံ ၁.၁ - စီမံခန့်ခွဲသူ၏ ပင်မ Dashboard</div>
                </div>
                <h4>အဓိက အချက်များ:</h4>
                <ul>
                    <li><strong>လုံခြုံရေး:</strong> User Role အလိုက် လုပ်ပိုင်ခွင့်များကို တိကျစွာ ခွဲခြားထားသည်။</li>
                    <li><strong>Real-Time:</strong> Admin မှ ဒေတာသွင်းလိုက်သည်နှင့် မိဘ/ကျောင်းသားများ ချက်ချင်းမြင်ရသည်။</li>
                </ul>
            </div>
        </div>

        <div class="page-break"></div>

        <div id="parent" class="manual-card">
            <h2>2. Parent Portal Guide</h2>
            <div class="role-badge"><i class="fas fa-mobile-alt"></i> MOBILE OPTIMIZED</div>

            <div class="en-text">
                <h3>2.1 Live GPS Tracking</h3>
                <p>Parents can track the school bus in real-time using Leaflet Maps.</p>
                <ul>
                    <li><strong>Online:</strong> Bus is moving (Green Marker).</li>
                    <li><strong>Offline:</strong> If data stops for >10 mins, status changes to <span class="text-danger fw-bold">OFFLINE</span>.</li>
                </ul>
                <div class="screenshot-frame">
                    <img src="assets/img/manual/parent_map.png" alt="Map Screenshot" onerror="this.style.display='none'; this.parentNode.innerHTML='[ Screenshot Placeholder: assets/img/manual/parent_map.png ]';">
                    <div class="caption">Figure 2.1: Live Bus Tracking Interface</div>
                </div>
                <h3>2.2 Academic Monitoring</h3>
                <p>Parents can check Exam Results (with Grades) and Daily Attendance percentages.</p>
            </div>

            <div class="mm-text">
                <h3>၂.၁ ယာဉ်လမ်းကြောင်းကြည့်ခြင်း (GPS)</h3>
                <p>မိဘများသည် ကျောင်းကား ရွေ့လျားနေပုံကို မြေပုံပေါ်တွင် တိုက်ရိုက်ကြည့်နိုင်သည်။</p>
                <ul>
                    <li><strong>Online:</strong> ကားမောင်းနေသည် (အစိမ်းရောင်)။</li>
                    <li><strong>Offline:</strong> ၁၀ မိနစ်ကျော် Data မရပါက <span class="text-danger fw-bold">OFFLINE</span> ဟု ပြသမည်။</li>
                </ul>
                <div class="screenshot-frame">
                    <img src="assets/img/manual/parent_map.png" alt="Map Screenshot" onerror="this.style.display='none'; this.parentNode.innerHTML='[ ပုံထည့်ရန်နေရာ: assets/img/manual/parent_map.png ]';">
                    <div class="caption">ပုံ ၂.၁ - ယာဉ်လမ်းကြောင်းကြည့်ရှုမှု မျက်နှာပြင်</div>
                </div>
                <h3>၂.၂ ပညာရေးစောင့်ကြည့်ခြင်း</h3>
                <p>စာမေးပွဲရမှတ်များ၊ အဆင့် (Grade) နှင့် ကျောင်းတက်နှုန်းများကို နေ့စဉ်ကြည့်ရှုနိုင်သည်။</p>
            </div>
        </div>

        <div class="page-break"></div>

        <div id="student" class="manual-card">
            <h2>3. Student Portal</h2>
            <div class="role-badge"><i class="fas fa-user-graduate"></i> LMS SYSTEM</div>

            <div class="en-text">
                <h3>3.1 Virtual Classroom</h3>
                <p>Students can join online classes via Jitsi/Zoom integration directly.</p>
                <div class="screenshot-frame">
                    <img src="assets/img/manual/student_class.png" alt="Class Screenshot" onerror="this.style.display='none'; this.parentNode.innerHTML='[ Screenshot Placeholder: assets/img/manual/student_class.png ]';">
                    <div class="caption">Figure 3.1: Virtual Class "Join" Button</div>
                </div>
                <h3>3.2 E-Library & Resources</h3>
                <p>Access digital textbooks (PDF) and teacher-uploaded assignments.</p>
            </div>

            <div class="mm-text">
                <h3>၃.၁ အွန်လိုင်းစာသင်ခန်း</h3>
                <p>ကျောင်းသားများသည် Zoom သို့မဟုတ် Jitsi ဖြင့်သင်မည့် အတန်းများကို စနစ်ထဲမှ တိုက်ရိုက်တက်ရောက်နိုင်သည်။</p>
                <div class="screenshot-frame">
                    <img src="assets/img/manual/student_class.png" alt="Class Screenshot" onerror="this.style.display='none'; this.parentNode.innerHTML='[ ပုံထည့်ရန်နေရာ: assets/img/manual/student_class.png ]';">
                    <div class="caption">ပုံ ၃.၁ - စာသင်ခန်းသို့ ဝင်ရောက်သည့် ခလုတ်</div>
                </div>
                <h3>၃.၂ စာကြည့်တိုက်နှင့် ဖိုင်များ</h3>
                <p>သင်ခန်းစာ PDF များနှင့် ဆရာပေးလိုက်သော အိမ်စာများကို ဒေါင်းလုတ်ရယူနိုင်သည်။</p>
            </div>
        </div>

        <div class="page-break"></div>

        <div id="teacher" class="manual-card">
            <h2>4. Teacher Portal</h2>
            <div class="role-badge"><i class="fas fa-chalkboard-teacher"></i> ACADEMIC STAFF</div>

            <div class="feature-grid">
                <div class="feature-item">
                    <h4><i class="fas fa-check-circle text-success"></i> Attendance</h4>
                    <p class="text-white">Take digital roll-call. Auto-syncs with parents.</p>
                </div>
                <div class="feature-item">
                    <h4><i class="fas fa-star text-warning"></i> Grading</h4>
                    <p class="text-white">Enter marks. System calculates A-F grades.</p>
                </div>
            </div>

            <div class="en-text mt-4">
                <h3>4.1 Grading System Logic</h3>
                <p>The system uses the following logic to calculate grades automatically:</p>
                <table class="table table-dark table-bordered text-center w-75" style="font-size: 1.1rem;">
                    <thead><tr><th>Score</th><th>Grade</th></tr></thead>
                    <tbody>
                        <tr><td>80-100</td><td class="text-success fw-bold">A (Distinction)</td></tr>
                        <tr><td>60-79</td><td class="text-info fw-bold">B (Good)</td></tr>
                        <tr><td>40-59</td><td class="text-warning fw-bold">C (Pass)</td></tr>
                        <tr><td>0-39</td><td class="text-danger fw-bold">F (Fail)</td></tr>
                    </tbody>
                </table>
            </div>

            <div class="mm-text mt-4">
                <h3>၄.၁ အမှတ်ပေးစည်းမျဉ်း</h3>
                <p>အမှတ်သွင်းလိုက်သည်နှင့် Grade များကို အလိုအလျောက် တွက်ချက်ပေးသည်။</p>
                <table class="table table-dark table-bordered text-center w-75" style="font-size: 1.1rem;">
                    <thead><tr><th>ရမှတ်</th><th>အဆင့် (Grade)</th></tr></thead>
                    <tbody>
                        <tr><td>၈၀-၁၀၀</td><td class="text-success fw-bold">A (ဂုဏ်ထူး)</td></tr>
                        <tr><td>၆၀-၇၉</td><td class="text-info fw-bold">B (ကောင်း)</td></tr>
                        <tr><td>၄၀-၅၉</td><td class="text-warning fw-bold">C (အောင်)</td></tr>
                        <tr><td>၀-၃၉</td><td class="text-danger fw-bold">F (ကျရှုံး)</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="page-break"></div>

        <div id="finance" class="manual-card">
            <h2>5. Finance Department</h2>
            <div class="role-badge"><i class="fas fa-coins"></i> ACCOUNTING</div>

            <div class="en-text">
                <h3>5.1 Bulk Invoicing</h3>
                <p><strong>Feature:</strong> Create invoices for 500+ students in one click.</p>
                <ol>
                    <li>Go to Finance > Fee Invoices.</li>
                    <li>Select Class (e.g., Grade 10) and Fee Type.</li>
                    <li>Click <strong>Generate</strong>.</li>
                </ol>
                <div class="screenshot-frame">
                    <img src="assets/img/manual/finance_report.png" alt="Finance Screenshot" onerror="this.style.display='none'; this.parentNode.innerHTML='[ Screenshot Placeholder: assets/img/manual/finance_report.png ]';">
                    <div class="caption">Figure 5.1: Bulk Invoice Generation</div>
                </div>
                <h3>5.2 Profit & Loss</h3>
                <p>Real-time calculation: <code>Total Income - (Expenses + Salaries) = Net Profit</code>.</p>
            </div>

            <div class="mm-text">
                <h3>၅.၁ အစုလိုက် ဘောက်ချာထုတ်ခြင်း</h3>
                <p><strong>လုပ်ဆောင်ချက်:</strong> ကျောင်းသား ၅၀၀ ကျော်အတွက် ဘောက်ချာများကို ခလုတ်တစ်ချက်နှိပ်ရုံဖြင့် ထုတ်ပေးနိုင်သည်။</p>
                <ol>
                    <li>Finance > Invoices သို့သွားပါ။</li>
                    <li>အတန်းနှင့် လစာခေါင်းစဉ် ရွေးပါ။</li>
                    <li><strong>Generate</strong> ကိုနှိပ်ပါ။</li>
                </ol>
                <div class="screenshot-frame">
                    <img src="assets/img/manual/finance_report.png" alt="Finance Screenshot" onerror="this.style.display='none'; this.parentNode.innerHTML='[ ပုံထည့်ရန်နေရာ: assets/img/manual/finance_report.png ]';">
                    <div class="caption">ပုံ ၅.၁ - ငွေစာရင်းရှင်းတမ်း မျက်နှာပြင်</div>
                </div>
                <h3>၅.၂ အရှုံး/အမြတ်</h3>
                <p>တွက်ချက်ပုံ: <code>ဝင်ငွေစုစုပေါင်း - (ကုန်ကျစရိတ် + လစာ) = အသားတင်အမြတ်</code></p>
            </div>
        </div>

        <div class="page-break"></div>

        <div id="ga" class="manual-card">
            <h2>6. General Affairs (GA) & Transport</h2>
            
            <div class="en-text">
                <h3>6.1 General Affairs (GA)</h3>
                <p>Manages school infrastructure and assets.</p>
                <ul>
                    <li><strong>Asset Tracking:</strong> Desks, Computers, Projectors.</li>
                    <li><strong>Hostels:</strong> Room allocation and student capacity.</li>
                </ul>
                <h3>6.2 Transport Management</h3>
                <p><strong>Driver App (Wake Lock):</strong> The driver's phone screen stays ON during trips to ensure uninterrupted GPS signal.</p>
                <ul>
                    <li><strong>Maintenance Logs:</strong> Track service dates, workshop costs, and upload receipt photos.</li>
                    <li><strong>Fuel Logs:</strong> Monitor fuel consumption per vehicle.</li>
                </ul>
            </div>

            <div class="mm-text">
                <h3>၆.၁ အထွေထွေ စီမံခန့်ခွဲမှု (GA)</h3>
                <p>ကျောင်း၏ ပိုင်ဆိုင်မှုပစ္စည်းများနှင့် အဆောက်အဦးများကို စီမံခန့်ခွဲသည်။</p>
                <ul>
                    <li><strong>ပစ္စည်းစာရင်း:</strong> ခုံ၊ ကွန်ပျူတာနှင့် ရုံးသုံးပစ္စည်းများကို မှတ်တမ်းတင်ခြင်း။</li>
                    <li><strong>အဆောင်များ:</strong> အခန်းနေရာချထားမှုနှင့် လူဦးရေစာရင်း။</li>
                </ul>
                <h3>၆.၂ ယာဉ်ထိန်းသိမ်းမှုနှင့် ယာဉ်မောင်း</h3>
                <p><strong>Wake Lock စနစ်:</strong> ယာဉ်မောင်း App သုံးနေစဉ် ဖုန်း Screen ပိတ်မသွားအောင် ထိန်းထားပေးသဖြင့် GPS လိုင်းပြတ်တောက်မှု မရှိစေပါ။</p>
                <ul>
                    <li><strong>ပြင်ဆင်မှုမှတ်တမ်း:</strong> ဝပ်ရှော့စရိတ်နှင့် ဘောက်ချာဓာတ်ပုံများကို သိမ်းဆည်းခြင်း။</li>
                    <li><strong>ဆီစာရင်း:</strong> ယာဉ်တစ်စီးချင်းစီ၏ ဆီသုံးစွဲမှုကို စောင့်ကြည့်ခြင်း။</li>
                </ul>
            </div>
        </div>

        <div class="page-break"></div>

        <div id="security" class="manual-card">
            <h2>7. Security System</h2>
            <div class="en-text">
                <h3>7.1 QR Code Verification</h3>
                <p>Every ID card has a secure QR code. Scanning it reveals the Public Profile.</p>
                <ul>
                    <li><strong>Safe:</strong> Hides sensitive data (Grades/Address).</li>
                    <li><strong>Useful:</strong> Shows Emergency Contact & Blood Type.</li>
                </ul>
                <div class="text-center mt-4">
                    <i class="fas fa-qrcode fa-5x text-secondary"></i>
                    <p class="small mt-2">Secure Verification System</p>
                </div>
            </div>
            <div class="mm-text">
                <h3>၇.၁ QR Code စနစ်</h3>
                <p>ID Card တိုင်းတွင် QR Code ပါဝင်သည်။ Scan ဖတ်ပါက အရေးပေါ်အချက်အလက်များသာ ပေါ်မည်။</p>
                <ul>
                    <li><strong>လုံခြုံမှု:</strong> လိပ်စာနှင့် အမှတ်စာရင်းများကို ဖျောက်ထားသည်။</li>
                    <li><strong>အသုံးဝင်မှု:</strong> အရေးပေါ်ဖုန်းနံပါတ်နှင့် သွေးအမျိုးအစားကို ပြသသည်။</li>
                </ul>
                <div class="text-center mt-4">
                    <i class="fas fa-qrcode fa-5x text-secondary"></i>
                    <p class="small mt-2">လုံခြုံရေး စိစစ်ခြင်းစနစ်</p>
                </div>
            </div>
        </div>

        <div class="text-center mt-5 pt-5 border-top border-secondary no-print">
            <p class="text-muted small">System Developed by <strong>Pyi Phyoe Han</strong> | School ERP Enterprise Edition</p>
        </div>

    </div>

    <script>
        function toggleLang(lang) {
            if (lang === 'mm') {
                document.body.classList.add('show-mm');
            } else {
                document.body.classList.remove('show-mm');
            }
        }
        toggleLang('en'); // Default
    </script>
</body>
</html>