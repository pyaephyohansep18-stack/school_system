<?php
session_start();
include 'core/db.php';

if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit(); }
if (!isset($_GET['id'])) { die("Invalid ID"); }

$std_id = intval($_GET['id']);
$school = $conn->query("SELECT * FROM settings WHERE id=1")->fetch_assoc();
$std = $conn->query("SELECT s.*, c.class_name, c.section, b.route_name 
                     FROM students s 
                     LEFT JOIN classes c ON s.class_id = c.id 
                     LEFT JOIN school_buses b ON s.bus_id = b.id 
                     WHERE s.id = $std_id")->fetch_assoc();

if (!$std) die("Student not found");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admission Form - <?php echo $std['full_name']; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #525659; font-family: 'Times New Roman', serif; padding: 20px; }
        .paper {
            background: #fff; width: 210mm; min-height: 297mm; margin: 0 auto; padding: 20mm;
            box-shadow: 0 0 10px rgba(0,0,0,0.5); position: relative;
        }
        .header { text-align: center; border-bottom: 2px solid #000; padding-bottom: 10px; margin-bottom: 20px; }
        .logo { width: 80px; height: 80px; object-fit: contain; }
        .photo-box {
            width: 35mm; height: 45mm; border: 1px solid #000; position: absolute; top: 35mm; right: 20mm;
            display: flex; align-items: center; justify-content: center;
        }
        .photo-box img { max-width: 100%; max-height: 100%; }
        .field-row { display: flex; margin-bottom: 15px; align-items: baseline; }
        .field-label { width: 160px; font-weight: bold; }
        .field-val { flex: 1; border-bottom: 1px dotted #000; padding-left: 10px; font-weight: 500; }
        
        .section-title {
            background: #000; color: #fff; padding: 5px 10px; font-weight: bold; margin: 20px 0 15px 0; text-transform: uppercase; font-size: 0.9rem;
        }

        .signatures { margin-top: 50px; display: flex; justify-content: space-between; }
        .sign-box { text-align: center; width: 200px; }
        .sign-line { border-top: 1px solid #000; margin-top: 40px; padding-top: 5px; font-weight: bold; }

        @media print {
            body { background: none; padding: 0; }
            .paper { margin: 0; box-shadow: none; width: 100%; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>

    <div class="text-center mb-3 no-print">
        <button onclick="window.print()" class="btn btn-primary fw-bold">🖨️ Print Form</button>
        <button onclick="window.close()" class="btn btn-secondary">Close</button>
    </div>

    <div class="paper">
        <div class="header">
            <div class="d-flex align-items-center justify-content-center gap-3">
                <?php if(!empty($school['school_logo'])): ?>
                    <img src="<?php echo $school['school_logo']; ?>" class="logo">
                <?php endif; ?>
                <div>
                    <h2 class="m-0 fw-bold text-uppercase"><?php echo $school['school_name'] ?? 'SCHOOL ERP'; ?></h2>
                    <p class="m-0"><?php echo $school['school_address']; ?></p>
                    <small>Phone: <?php echo $school['school_phone']; ?></small>
                </div>
            </div>
            <h4 class="mt-3 fw-bold text-decoration-underline">STUDENT ADMISSION FORM</h4>
        </div>

        <div class="photo-box">
            <?php if(!empty($std['photo'])): ?>
                <img src="<?php echo $std['photo']; ?>">
            <?php else: ?>
                <span class="small text-muted">Paste Photo</span>
            <?php endif; ?>
        </div>

        <div class="section-title">1. Student Information</div>
        
        <div class="field-row" style="margin-right: 40mm;">
            <span class="field-label">Admission No:</span>
            <span class="field-val"><?php echo $std['admission_no']; ?></span>
        </div>
        <div class="field-row" style="margin-right: 40mm;">
            <span class="field-label">Full Name:</span>
            <span class="field-val text-uppercase"><?php echo $std['full_name']; ?></span>
        </div>
        <div class="field-row" style="margin-right: 40mm;">
            <span class="field-label">Date of Birth:</span>
            <span class="field-val"><?php echo date('d F Y', strtotime($std['dob'])); ?></span>
        </div>
        <div class="field-row">
            <span class="field-label">Gender:</span>
            <span class="field-val"><?php echo $std['gender']; ?></span>
        </div>
        <div class="field-row">
            <span class="field-label">Class Admitted:</span>
            <span class="field-val"><?php echo $std['class_name'] ?? 'N/A'; ?> (Section: <?php echo $std['section'] ?? '-'; ?>)</span>
        </div>
        <div class="field-row">
            <span class="field-label">Transportation:</span>
            <span class="field-val"><?php echo $std['route_name'] ?? 'None'; ?></span>
        </div>

        <div class="section-title">2. Parent / Guardian Information</div>

        <div class="field-row">
            <span class="field-label">Parent Name:</span>
            <span class="field-val"><?php echo $std['parent_name']; ?></span>
        </div>
        <div class="field-row">
            <span class="field-label">Phone Number:</span>
            <span class="field-val"><?php echo $std['parent_phone']; ?></span>
        </div>
        <div class="field-row">
            <span class="field-label">Address:</span>
            <span class="field-val" style="height: 40px;"><?php echo $std['address']; ?></span>
        </div>

        <div class="section-title">3. For Office Use Only</div>
        <div class="row">
            <div class="col-6">
                <div class="field-row">
                    <span class="field-label">Date of Admission:</span>
                    <span class="field-val"><?php echo date('d M Y'); ?></span>
                </div>
            </div>
            <div class="col-6">
                <div class="field-row">
                    <span class="field-label">Status:</span>
                    <span class="field-val text-uppercase"><?php echo $std['status']; ?></span>
                </div>
            </div>
        </div>

        <div class="mt-4 border p-3 small text-muted">
            <b>Declaration:</b> I hereby declare that the above information provided is true and correct to the best of my knowledge. I agree to abide by the rules and regulations of the school.
        </div>

        <div class="signatures">
            <div class="sign-box">
                <div class="sign-line">Parent's Signature</div>
            </div>
            <div class="sign-box">
                <div class="sign-line">Principal / Admin</div>
            </div>
        </div>

    </div>
</body>
</html>