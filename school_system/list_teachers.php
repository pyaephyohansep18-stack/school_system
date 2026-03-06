<?php
session_start();
include 'core/db.php';

// Login Check
if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit(); }

// Search Logic
$search = $_GET['search'] ?? '';
$sql = "SELECT * FROM users 
        WHERE role = 'teacher' 
        AND (full_name LIKE '%$search%' OR email LIKE '%$search%' OR phone LIKE '%$search%') 
        ORDER BY created_at DESC";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Teacher Directory</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        /* --- PREMIUM THEME CSS --- */
        :root { --primary: #00d2d3; --secondary: #5f27cd; --dark-bg: #0f172a; }
        
        body {
            background-color: var(--dark-bg);
            background-image: radial-gradient(at 0% 0%, hsla(253,16%,7%,1) 0, transparent 50%), radial-gradient(at 50% 0%, hsla(225,39%,30%,1) 0, transparent 50%);
            color: #fff; font-family: 'Poppins', sans-serif; min-height: 100vh; overflow-x: hidden;
        }

        .page-header { padding: 30px 0; display: flex; justify-content: space-between; align-items: center; }
        .page-title { font-weight: 700; font-size: 1.8rem; background: linear-gradient(90deg, #fff, #a29bfe); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        
        .search-container { position: relative; width: 300px; }
        .search-input { width: 100%; background: rgba(0,0,0,0.3); border: 1px solid rgba(255,255,255,0.1); border-radius: 50px; padding: 12px 20px 12px 45px; color: #fff; transition: 0.3s; }
        .search-input:focus { background: rgba(0,0,0,0.5); border-color: var(--primary); outline: none; box-shadow: 0 0 15px rgba(0, 210, 211, 0.2); }
        .search-icon { position: absolute; left: 15px; top: 50%; transform: translateY(-50%); color: var(--primary); }

        /* Floating Table */
        .premium-table { width: 100%; border-collapse: separate; border-spacing: 0 12px; margin-top: 20px; }
        .premium-table thead th { color: #94a3b8; text-transform: uppercase; font-size: 0.75rem; letter-spacing: 1px; padding: 0 15px 10px; border: none; }
        .premium-table tbody tr { background: rgba(30, 41, 59, 0.6); backdrop-filter: blur(10px); transition: 0.2s; }
        .premium-table tbody tr:hover { transform: translateY(-3px); background: rgba(30, 41, 59, 0.9); box-shadow: 0 10px 20px rgba(0,0,0,0.2); border: 1px solid var(--secondary); }
        .premium-table td { padding: 15px; border-top: 1px solid rgba(255,255,255,0.05); border-bottom: 1px solid rgba(255,255,255,0.05); vertical-align: middle; }
        .premium-table td:first-child { border-radius: 12px 0 0 12px; border-left: 1px solid rgba(255,255,255,0.05); }
        .premium-table td:last-child { border-radius: 0 12px 12px 0; border-right: 1px solid rgba(255,255,255,0.05); }

        /* Cells */
        .avatar-box { width: 45px; height: 45px; border-radius: 50%; padding: 2px; background: linear-gradient(45deg, var(--secondary), #00d2d3); }
        .avatar-img { width: 100%; height: 100%; border-radius: 50%; object-fit: cover; border: 2px solid #1e293b; }
        
        .role-badge { 
            padding: 5px 10px; border-radius: 8px; font-size: 0.7rem; font-weight: 600; letter-spacing: 0.5px;
            background: rgba(95, 39, 205, 0.15); color: #a29bfe; border: 1px solid rgba(95, 39, 205, 0.3);
        }

        .status-dot { height: 10px; width: 10px; background-color: #10b981; border-radius: 50%; display: inline-block; box-shadow: 0 0 5px #10b981; margin-right: 5px; }
        .btn-action { width: 35px; height: 35px; border-radius: 10px; display: flex; align-items: center; justify-content: center; color: #fff; background: rgba(255,255,255,0.1); transition: 0.2s; text-decoration: none; }
        .btn-action:hover { background: var(--primary); color: #000; }
        
        .btn-back { width: 40px; height: 40px; border-radius: 12px; background: rgba(255,255,255,0.1); color: #fff; display: flex; align-items: center; justify-content: center; text-decoration: none; transition: 0.3s; }
        .btn-back:hover { background: rgba(255,255,255,0.2); color: #fff; }
    </style>
</head>
<body>

<div class="container py-4">
    
    <div class="page-header">
        <div class="d-flex align-items-center gap-3">
            <a href="dashboard.php" class="btn-back"><i class="fas fa-arrow-left"></i></a>
            <div>
                <h2 class="page-title mb-0">Teachers</h2>
                <p class="text-white-50 mb-0 small"><?php echo $result->num_rows; ?> active staff members</p>
            </div>
        </div>
        
        <form method="GET" class="search-container">
            <i class="fas fa-search search-icon"></i>
            <input type="text" name="search" class="search-input" placeholder="Find teacher..." value="<?php echo htmlspecialchars($search); ?>">
        </form>
    </div>

    <div class="table-responsive">
        <table class="premium-table">
            <thead>
                <tr>
                    <th>Profile Info</th>
                    <th>Contact Details</th>
                    <th>Designation</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php while($row = $result->fetch_assoc()): 
                    // Auto Avatar Logic
                    $name_enc = urlencode($row['full_name']);
                    $default_img = "https://ui-avatars.com/api/?name={$name_enc}&background=random&color=fff";
                    $photo = !empty($row['avatar']) ? $row['avatar'] : $default_img;
                ?>
                <tr>
                    <td>
                        <div class="d-flex align-items-center gap-3">
                            <div class="avatar-box">
                                <img src="<?php echo $photo; ?>" class="avatar-img" onerror="this.src='<?php echo $default_img; ?>'">
                            </div>
                            <div>
                                <div class="fw-bold text-white"><?php echo $row['full_name']; ?></div>
                                <small class="text-white-50" style="font-size:0.75rem;">Joined: <?php echo date('M Y', strtotime($row['created_at'])); ?></small>
                            </div>
                        </div>
                    </td>
                    <td>
                        <div class="text-white small mb-1"><i class="fas fa-envelope me-2 text-info"></i> <?php echo $row['email']; ?></div>
                        <div class="text-white-50 small"><i class="fas fa-phone me-2 text-success"></i> <?php echo $row['phone']; ?></div>
                    </td>
                    <td>
                        <span class="role-badge">ACADEMIC STAFF</span>
                    </td>
                    <td>
                        <div class="d-flex align-items-center">
                            <span class="status-dot"></span>
                            <span class="text-white small">Active</span>
                        </div>
                    </td>
                    <td>
                        <div class="d-flex justify-content-end gap-2">
                            <a href="users.php?edit=<?php echo $row['id']; ?>" class="btn-action" title="Edit"><i class="fas fa-pen fa-xs"></i></a>
                            <a href="teacher_profile.php?id=<?php echo $row['id']; ?>" class="btn-action" title="View Profile"><i class="fas fa-eye fa-xs"></i></a>
                        </div>
                    </td>
                </tr>
                <?php endwhile; ?>

                <?php if($result->num_rows == 0): ?>
                    <tr><td colspan="5" class="text-center py-5 text-white-50">No teachers found matching criteria.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

</body>
</html>