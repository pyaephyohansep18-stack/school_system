<?php
include 'core/db.php';

if (isset($_GET['id'])) {
    $id = $_GET['id'];
    
    // ကျောင်းသားအချက်အလက်နှင့် အတန်းအချက်အလက်ကို ယူမယ်
    $sql = "SELECT s.*, c.class_name 
            FROM students s 
            LEFT JOIN classes c ON s.class_id = c.id 
            WHERE s.id = $id";
            
    $result = $conn->query($sql);
    if($result->num_rows > 0){
        $student = $result->fetch_assoc();
    } else {
        die("Student not found!");
    }
} else {
    die("Invalid Student ID");
}

// --- QR CODE GENERATION ---
// Public Profile URL (သင့်စက် IP သို့မဟုတ် Domain ပြောင်းပါ)
$base_url = "http://150.95.24.202/school_system/"; 
$profile_url = $base_url . "public_profile.php?id=" . $id;
$qr_src = "https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=" . urlencode($profile_url);

// Dates
$issue_date = date('d.m.Y'); 
$expiry_date = date('d.m.Y', strtotime('+3 years'));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>ID Card - <?php echo $student['full_name']; ?></title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Oswald:wght@400;500;700&family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary-red: #D81B26; /* Y-Max Red */
            --text-dark: #000;
            --text-white: #fff;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: #e0e0e0;
            margin: 0;
            padding: 20px;
            display: flex;
            justify-content: center;
            align-items: flex-start;
            min-height: 100vh;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .page-container {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
            justify-content: center;
        }

        /* --- CARD BASE STYLES --- */
        .id-card {
            width: 320px;
            height: 500px;
            background: #fff;
            border-radius: 20px;
            position: relative;
            overflow: hidden;
            box-shadow: 0 10px 25px rgba(0,0,0,0.2);
            flex-shrink: 0;
        }

        /* --- DECORATIVE DIAMONDS --- */
        .diamond-pattern {
            position: absolute;
            width: 150px;
            height: 150px;
            border: 4px solid var(--primary-red);
            transform: rotate(45deg);
            z-index: 1;
        }
        
        .diamond-left { top: 120px; left: -110px; }
        .diamond-left-2 { top: 120px; left: -90px; }
        .diamond-left-3 { top: 120px; left: -70px; }

        .diamond-right { top: 120px; right: -110px; }
        .diamond-right-2 { top: 120px; right: -90px; }
        .diamond-right-3 { top: 120px; right: -70px; }

        /* --- HEADER --- */
        .header {
            text-align: center;
            padding-top: 20px;
            z-index: 2;
            position: relative;
        }
        .logo-img {
            height: 50px; /* Logo Size Adjust */
            margin-bottom: 5px;
            object-fit: contain;
        }
        
        /* --- FRONT CARD CONTENT --- */
        .photo-wrapper {
            display: flex;
            justify-content: center;
            margin-top: 20px;
            position: relative;
            z-index: 2;
        }
        
        .student-photo {
            width: 140px;
            height: 140px;
            border-radius: 50%;
            border: 3px solid var(--primary-red);
            padding: 4px;
            background: #fff;
            object-fit: cover;
        }

        .student-name {
            text-align: center;
            font-family: 'Oswald', sans-serif;
            font-size: 24px;
            font-weight: 700;
            color: #000;
            text-transform: uppercase;
            margin-top: 15px;
            position: relative;
            z-index: 2;
            letter-spacing: 1px;
        }

        /* --- RED BOTTOM SECTION --- */
        .bottom-curve {
            position: absolute;
            bottom: 0;
            left: 0;
            width: 100%;
            height: 40%;
            background: var(--primary-red);
            border-top-left-radius: 40px;
            border-top-right-radius: 40px;
            z-index: 1;
            padding: 20px 25px;
            box-sizing: border-box;
            color: white;
        }

        .info-grid {
            display: grid;
            grid-template-columns: 80px 1fr;
            gap: 8px;
            font-size: 14px;
            font-weight: 500;
            margin-top: 10px;
        }

        .info-label { font-weight: 400; opacity: 0.9; }
        .info-value { font-weight: 600; font-size: 15px; }

        .footer-bar {
            position: absolute;
            bottom: 0;
            left: 0;
            width: 100%;
            height: 30px;
            background: #fff;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 15px;
            font-size: 10px;
            font-weight: 700;
            color: #000;
            font-family: 'Oswald', sans-serif;
        }

        /* --- BACK CARD STYLES --- */
        .disclaimer {
            text-align: center;
            font-size: 11px;
            color: var(--primary-red);
            padding: 0 20px;
            margin-top: 40px;
            line-height: 1.4;
            font-weight: 500;
        }

        .qr-section {
            text-align: center;
            margin-top: 30px;
        }
        .qr-code {
            width: 120px;
            height: 120px;
        }

        .return-text {
            text-align: center;
            font-size: 10px;
            color: #000;
            margin-top: 30px;
            padding: 0 20px;
            font-style: italic;
        }
        
        .back-footer-curve {
            position: absolute;
            bottom: 0;
            left: 0;
            width: 100%;
            height: 50px;
            background: var(--primary-red);
            border-top-left-radius: 50%;
            border-top-right-radius: 50%;
            display: flex;
            justify-content: center;
            align-items: center;
            color: white;
            font-family: 'Poppins', sans-serif;
            font-style: italic;
            font-size: 12px;
            font-weight: 600;
        }

        .btn-print {
            position: fixed; bottom: 30px; right: 30px;
            padding: 15px 30px; background: #333; color: #fff;
            border: none; border-radius: 50px; cursor: pointer;
            box-shadow: 0 5px 15px rgba(0,0,0,0.3); z-index: 100;
        }

        @media print {
            body { background: white; -webkit-print-color-adjust: exact; margin: 0; padding: 0; }
            .btn-print { display: none; }
            .page-container { gap: 10px; }
            .id-card { 
                box-shadow: none; 
                border: 1px solid #ddd; 
                page-break-inside: avoid;
                margin-bottom: 10px;
            }
        }
    </style>
</head>
<body>

    <div class="page-container">
        
        <div class="id-card">
            <div class="diamond-pattern diamond-left"></div>
            <div class="diamond-pattern diamond-left-2"></div>
            <div class="diamond-pattern diamond-right"></div>
            <div class="diamond-pattern diamond-right-2"></div>

            <div class="header">
                <img src="assets/img/receipt_logo.png" alt="Y-MAX Logo" class="logo-img">
                <div style="font-weight:800; color:var(--primary-red); font-size:18px;">Y-MAX COLLEGE</div>
            </div>

            <div class="photo-wrapper">
                <?php 
                    $fallback = "assets/img/default_student.png";
                    $img = !empty($student['photo']) ? $student['photo'] : $fallback;
                ?>
                <img src="<?php echo $img; ?>" class="student-photo" onerror="this.src='<?php echo $fallback; ?>'">
            </div>

            <div class="student-name">
                <?php echo $student['full_name']; ?>
            </div>

            <div class="bottom-curve">
                <div class="info-grid" style="margin-top: 20px;">
                    <div class="info-label">NRC</div>
                    <div class="info-value">: <?php echo $student['nrc_no'] ?? '12/YGN(N)123456'; ?></div>

                    <div class="info-label">D.O.B</div>
                    <div class="info-value">: <?php echo date('d.m.Y', strtotime($student['dob'])); ?></div>

                    <div class="info-label">Course</div>
                    <div class="info-value">: <?php echo $student['class_name'] ?? 'NCC'; ?></div>

                    <div class="info-label">ID</div>
                    <div class="info-value">: <?php echo $student['admission_no']; ?></div>
                </div>
            </div>

            <div class="footer-bar">
                <span>Issue Date : <?php echo $issue_date; ?></span>
                <span>Expiry Date : <?php echo $expiry_date; ?></span>
            </div>
        </div>

        <div class="id-card">
            <div class="diamond-pattern diamond-left" style="top:250px;"></div>
            <div class="diamond-pattern diamond-left-2" style="top:250px;"></div>
            <div class="diamond-pattern diamond-right" style="top:250px;"></div>
            <div class="diamond-pattern diamond-right-2" style="top:250px;"></div>

            <div class="header">
                <img src="assets/img/receipt_logo.png" alt="Y-MAX Logo" class="logo-img">
                <div style="font-weight:800; color:var(--primary-red); font-size:18px;">Y-MAX COLLEGE</div>
            </div>

            <div class="disclaimer">
                This card is your official college ID. It should be carried with you at all times. This Card is 
                <span style="font-weight:800; font-style:italic;">NOT TRANSFERABLE.</span><br>
                Lost or stolen cards must be reported immediately to the Office of Student Affairs.
            </div>

            <div class="qr-section">
                <img src="<?php echo $qr_src; ?>" class="qr-code">
            </div>

            <div class="return-text">
                If found, please return to: <strong>Office of student affairs:</strong><br>
                No(34th), Thiriminglar 5th Street, Pyiyeik Moon Housing (Beside Baho Road), Kamayut Township, Yangon.<br>
                <i class="fas fa-phone-alt"></i> 09-793354330
            </div>

            <div class="back-footer-curve">
                Build Your Bright Future With YMC!
            </div>
        </div>

    </div>

    <button class="btn-print" onclick="window.print()">
        <i class="fas fa-print"></i> Print Cards
    </button>

</body>
</html>