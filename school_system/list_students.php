<?php
session_start();
include 'core/db.php';

// Login Check
if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit(); }

// Filter Logic
$search = $_GET['search'] ?? '';
$sql = "SELECT s.*, c.class_name, c.section 
        FROM students s 
        LEFT JOIN classes c ON s.class_id = c.id 
        WHERE s.full_name LIKE '%$search%' OR s.admission_no LIKE '%$search%' 
        ORDER BY s.id DESC";
$result = $conn->query($sql);

// Avatar Colors (Offline Logic)
$bg_colors = ['#f1c40f', '#e67e22', '#e74c3c', '#9b59b6', '#3498db', '#2ecc71', '#1abc9c', '#34495e'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Student Directory</title>
    
    <link href="assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/vendor/fontawesome/css/all.min.css" rel="stylesheet">
    
    <style>
        /* --- PREMIUM THEME CSS --- */
        :root {
            --primary: #00d2d3;
            --secondary: #5f27cd;
            --dark-bg: #0f172a;
            --glass-bg: rgba(30, 41, 59, 0.4);
            --glass-border: 1px solid rgba(255, 255, 255, 0.08);
        }

        body {
            background-color: var(--dark-bg);
            /* Gradient Background */
            background-image: radial-gradient(at 0% 0%, hsla(253,16%,7%,1) 0, transparent 50%), radial-gradient(at 50% 0%, hsla(225,39%,30%,1) 0, transparent 50%);
            color: #fff;
            /* Offline Font Stack (No Internet Needed) */
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            min-height: 100vh;
            overflow-x: hidden;
        }

        /* Header */
        .page-header {
            padding: 30px 0;
            display: flex; justify-content: space-between; align-items: center;
        }
        .page-title {
            font-weight: 700; font-size: 1.8rem;
            background: linear-gradient(90deg, #fff, #94a3b8);
            -webkit-background-clip: text; -webkit-text-fill-color: transparent;
        }

        /* Search Bar */
        .search-container { position: relative; width: 300px; }
        .search-input {
            width: 100%; background: rgba(0,0,0,0.3);
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 50px; padding: 12px 20px 12px 45px;
            color: #fff; transition: 0.3s;
        }
        .search-input:focus {
            background: rgba(0,0,0,0.5); border-color: var(--primary);
            box-shadow: 0 0 15px rgba(0, 210, 211, 0.2); outline: none;
        }
        .search-icon {
            position: absolute; left: 15px; top: 50%; transform: translateY(-50%);
            color: var(--primary);
            z-index: 10; /* Ensure icon is on top */
        }

        /* Floating Table */
        .table-container { margin-top: 20px; }
        .premium-table { width: 100%; border-collapse: separate; border-spacing: 0 12px; }
        
        .premium-table thead th {
            color: #94a3b8; font-weight: 600; text-transform: uppercase;
            font-size: 0.75rem; letter-spacing: 1px; padding: 0 15px 10px; border: none;
        }

        .premium-table tbody tr {
            background: rgba(30, 41, 59, 0.6);
            backdrop-filter: blur(10px);
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .premium-table tbody tr:hover {
            transform: translateY(-3px);
            background: rgba(30, 41, 59, 0.9);
            box-shadow: 0 10px 20px rgba(0,0,0,0.2);
            border: 1px solid var(--primary);
        }

        .premium-table td {
            padding: 15px;
            border-top: 1px solid rgba(255,255,255,0.05);
            border-bottom: 1px solid rgba(255,255,255,0.05);
            vertical-align: middle;
        }
        .premium-table td:first-child { border-radius: 12px 0 0 12px; border-left: 1px solid rgba(255,255,255,0.05); }
        .premium-table td:last-child { border-radius: 0 12px 12px 0; border-right: 1px solid rgba(255,255,255,0.05); }

        /* Student Info Cells */
        .student-info { display: flex; align-items: center; gap: 15px; }
        .avatar-box {
            width: 45px; height: 45px; border-radius: 50%;
            padding: 2px; background: linear-gradient(45deg, var(--primary), #5f27cd);
        }
        .avatar-img { width: 100%; height: 100%; border-radius: 50%; object-fit: cover; border: 2px solid #1e293b; }
        
        /* CSS Avatar for No Image */
        .avatar-css-small {
            width: 100%; height: 100%; border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-weight: 700; color: #fff; font-size: 1.2rem;
            border: 2px solid #1e293b; text-shadow: 0 1px 3px rgba(0,0,0,0.3);
        }
        
        .name-text { font-weight: 600; color: #fff; font-size: 0.95rem; }
        .id-text { color: var(--primary); font-size: 0.8rem; font-weight: 500; }
        
        .badge-premium {
            padding: 6px 12px; border-radius: 20px; font-size: 0.75rem; font-weight: 600;
            background: rgba(16, 185, 129, 0.1); color: #10b981; border: 1px solid rgba(16, 185, 129, 0.2);
        }

        .btn-view {
            background: linear-gradient(135deg, var(--primary), #00b894);
            border: none; color: #000; font-weight: 600;
            padding: 8px 20px; border-radius: 30px; font-size: 0.85rem;
            box-shadow: 0 4px 15px rgba(0, 210, 211, 0.3); transition: 0.3s; text-decoration: none;
            display: inline-block;
        }
        .btn-view:hover { box-shadow: 0 6px 20px rgba(0, 210, 211, 0.5); transform: scale(1.05); color: #000; }

        .btn-back {
            background: rgba(255,255,255,0.1); color: #fff; width: 40px; height: 40px;
            border-radius: 12px; display: flex; align-items: center; justify-content: center;
            text-decoration: none; transition: 0.3s;
        }
        .btn-back:hover { background: rgba(255,255,255,0.2); color: #fff; }
    </style>
</head>
<body>

<div class="container py-4">
    
    <div class="page-header">
        <div class="d-flex align-items-center gap-3">
            <a href="dashboard.php" class="btn-back"><i class="fas fa-arrow-left"></i></a>
            <div>
                <h2 class="page-title mb-0">Student Directory</h2>
                <p class="text-white-50 mb-0 small"><?php echo $result->num_rows; ?> active students</p>
            </div>
        </div>
        
        <form method="GET" class="search-container">
            <i class="fas fa-search search-icon"></i>
            <input type="text" name="search" class="search-input" placeholder="Search student..." value="<?php echo htmlspecialchars($search); ?>">
        </form>
    </div>

    <div class="table-container table-responsive">
        <table class="premium-table">
            <thead>
                <tr>
                    <th>Student Profile</th>
                    <th>Class</th>
                    <th>Parent / Contact</th>
                    <th>Status</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php while($row = $result->fetch_assoc()): 
                    // --- FAST AVATAR LOGIC (Offline Safe) ---
                    // 1. Local file ရှိမှ ပုံပြမယ်
                    $has_photo = (!empty($row['photo']) && file_exists($row['photo']));
                    
                    // 2. ပုံမရှိရင် နာမည်ရှေ့ဆုံးစာလုံးယူမယ်
                    $initials = strtoupper(mb_substr($row['full_name'], 0, 1));
                    
                    // 3. အရောင် Random ရွေးမယ်
                    $bg_color = $bg_colors[rand(0, count($bg_colors)-1)];
                ?>
                <tr>
                    <td>
                        <div class="student-info">
                            <div class="avatar-box">
                                <?php if($has_photo): ?>
                                    <img src="<?php echo $row['photo']; ?>" class="avatar-img">
                                <?php else: ?>
                                    <div class="avatar-css-small" style="background: <?php echo $bg_color; ?>">
                                        <?php echo $initials; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div>
                                <div class="name-text"><?php echo $row['full_name']; ?></div>
                                <div class="id-text">ID: <?php echo $row['admission_no']; ?></div>
                            </div>
                        </div>
                    </td>
                    <td>
                        <span class="text-white"><?php echo $row['class_name'] ?? 'Unassigned'; ?></span>
                        <div class="text-white-50 small">Sec: <?php echo $row['section']; ?></div>
                    </td>
                    <td>
                        <div class="text-white small mb-1">
                            <i class="fas fa-user me-2 text-white-50"></i> <?php echo $row['parent_name']; ?>
                        </div>
                        <div class="text-white-50 small">
                            <i class="fas fa-phone me-2"></i> <?php echo $row['parent_phone']; ?>
                        </div>
                    </td>
                    <td>
                        <?php if($row['status'] == 'active'): ?>
                            <span class="badge-premium">Active Student</span>
                        <?php else: ?>
                            <span class="badge bg-secondary text-dark" style="border-radius:20px; padding:6px 12px; font-size:0.75rem;">Inactive</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-end">
                        <a href="student_profile.php?id=<?php echo $row['id']; ?>" class="btn-view">View Details</a>
                    </td>
                </tr>
                <?php endwhile; ?>
                
                <?php if($result->num_rows == 0): ?>
                    <tr><td colspan="5" class="text-center py-5 text-white-50">No students found matching your search.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

</div>

<script src="assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>

</body>
</html>