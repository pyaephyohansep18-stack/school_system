<?php
include 'core/db.php';

// Login Check မထည့်တော့ပါ (Public View ဖြစ်လို့ပါ)

if (!isset($_GET['id'])) { die("Student ID Required"); }
$std_id = intval($_GET['id']);

// --- FETCH STUDENT INFO ---
$sql = "SELECT s.*, c.class_name, c.section, b.route_name, b.bus_number 
        FROM students s 
        LEFT JOIN classes c ON s.class_id = c.id 
        LEFT JOIN school_buses b ON s.bus_id = b.id 
        WHERE s.id = $std_id";
$std = $conn->query($sql)->fetch_assoc();

if (!$std) { die("Student not found."); }

// --- ATTENDANCE STATS (Simplified for Public) ---
$att_q = $conn->query("SELECT status, COUNT(*) as count FROM attendance WHERE student_id = $std_id GROUP BY status");
$att_data = ['present' => 0, 'late' => 0, 'absent' => 0];
while($row = $att_q->fetch_assoc()) {
    $att_data[$row['status']] = $row['count'];
}
$total_days = array_sum($att_data);
$attendance_score = ($total_days > 0) ? round((($att_data['present'] + ($att_data['late'] * 0.5)) / $total_days) * 100) : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $std['full_name']; ?> - Public Profile</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root { --primary: #00d2d3; --dark-bg: #0f172a; --glass: rgba(30, 41, 59, 0.85); }
        
        body {
            background-color: var(--dark-bg);
            color: #fff; font-family: 'Poppins', sans-serif; min-height: 100vh;
            display: flex; justify-content: center; align-items: center; padding: 20px;
        }

        .profile-card {
            background: var(--glass); backdrop-filter: blur(15px);
            border: 1px solid rgba(255,255,255,0.1); border-radius: 20px;
            padding: 30px; width: 100%; max-width: 400px;
            text-align: center; box-shadow: 0 20px 50px rgba(0,0,0,0.3);
        }

        .profile-img {
            width: 120px; height: 120px; border-radius: 50%; object-fit: cover;
            border: 4px solid var(--primary); padding: 3px; margin-bottom: 15px;
        }

        .info-badge {
            background: rgba(255,255,255,0.1); padding: 5px 15px; border-radius: 20px;
            font-size: 0.85rem; color: #94a3b8; display: inline-block; margin-bottom: 20px;
        }

        .info-row {
            display: flex; justify-content: space-between; padding: 12px 0;
            border-bottom: 1px solid rgba(255,255,255,0.05); font-size: 0.95rem;
        }
        .info-label { color: #94a3b8; }
        .info-val { font-weight: 600; color: #fff; }

        .status-active { color: #10b981; font-weight: bold; }
        .status-inactive { color: #ef4444; font-weight: bold; }

        .verified-icon { color: #00d2d3; margin-left: 5px; }
    </style>
</head>
<body>

<div class="profile-card">
    <?php 
        $fallback = "https://ui-avatars.com/api/?name=".urlencode($std['full_name'])."&background=random";
        $img = !empty($std['photo']) ? $std['photo'] : $fallback;
    ?>
    <img src="<?php echo $img; ?>" class="profile-img" onerror="this.src='<?php echo $fallback; ?>'">

    <h3 class="fw-bold mb-1">
        <?php echo $std['full_name']; ?> 
        <i class="fas fa-check-circle verified-icon" title="Verified Student"></i>
    </h3>
    <div class="info-badge"><?php echo $std['admission_no']; ?></div>

    <div class="text-start">
        <div class="info-row">
            <span class="info-label">Status</span>
            <span class="info-val <?php echo ($std['status']=='active')?'status-active':'status-inactive'; ?>">
                <?php echo ucfirst($std['status']); ?>
            </span>
        </div>
        <div class="info-row">
            <span class="info-label">Class</span>
            <span class="info-val"><?php echo $std['class_name'] ?? '-'; ?> (<?php echo $std['section']; ?>)</span>
        </div>
        <div class="info-row">
            <span class="info-label">Parent</span>
            <span class="info-val"><?php echo $std['parent_name']; ?></span>
        </div>
        <div class="info-row">
            <span class="info-label">Emergency</span>
            <span class="info-val text-warning"><?php echo $std['parent_phone']; ?></span>
        </div>
        <div class="info-row">
            <span class="info-label">Attendance</span>
            <span class="info-val"><?php echo $attendance_score; ?>%</span>
        </div>
        <?php if($std['route_name']): ?>
        <div class="info-row">
            <span class="info-label">Transport</span>
            <span class="info-val"><?php echo $std['route_name']; ?></span>
        </div>
        <?php endif; ?>
    </div>

    <div class="mt-4 pt-3 border-top border-secondary">
        <small class="text-white-50">Authorized Student ID Card</small><br>
        <small class="text-info fw-bold">International School ERP</small>
    </div>
</div>

</body>
</html>