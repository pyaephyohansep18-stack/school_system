<?php
session_start();
include 'core/db.php';

// Check Login
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

// Check ID Parameter
if (!isset($_GET['id'])) {
    header("Location: users.php");
    exit();
}

$staff_id = intval($_GET['id']);

// Fetch Staff Data with Department & Designation Names
$sql = "SELECT u.*, d.name as dept_name, deg.title as desig_title 
        FROM users u 
        LEFT JOIN departments d ON u.department_id = d.id 
        LEFT JOIN designations deg ON u.designation_id = deg.id 
        WHERE u.id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $staff_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    echo "<script>alert('Staff not found!'); window.location='users.php';</script>";
    exit();
}

$staff = $result->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo $staff['full_name']; ?> - Profile</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <style>
        .profile-header { background: linear-gradient(135deg, #152e35 0%, #0d1b1e 100%); padding: 30px; border-radius: 15px; border: 1px solid rgba(255,255,255,0.1); }
        .profile-img { width: 150px; height: 150px; object-fit: cover; border: 4px solid #00f2c3; border-radius: 50%; box-shadow: 0 0 20px rgba(0, 242, 195, 0.3); }
        .info-card { background: rgba(255,255,255,0.05); border-radius: 12px; padding: 20px; border: 1px solid rgba(255,255,255,0.05); height: 100%; }
        .label-text { color: #94a3b8; font-size: 0.85rem; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 5px; }
        .value-text { color: #fff; font-weight: 600; font-size: 1.1rem; margin-bottom: 15px; }
    </style>
</head>
<body>

    <div class="wrapper">
        <?php include 'includes/sidebar.php'; ?>

        <div id="content">
            <?php include 'includes/header.php'; ?>

            <div class="container-fluid p-4">
                
                <div class="mb-4">
                    <a href="users.php" class="btn btn-outline-secondary btn-sm"><i class="fas fa-arrow-left me-2"></i> Back to List</a>
                </div>

                <div class="row">
                    <div class="col-md-4 mb-4">
                        <div class="profile-header text-center">
                            <img src="<?php echo !empty($staff['avatar']) ? $staff['avatar'] : 'assets/img/default_user.png'; ?>" class="profile-img mb-3">
                            <h3 class="text-white fw-bold mb-1"><?php echo $staff['full_name']; ?></h3>
                            <p class="text-info mb-2"><?php echo $staff['desig_title']; ?></p>
                            <span class="badge bg-dark border border-secondary text-light px-3 py-2"><?php echo $staff['username']; ?></span>
                            
                            <hr class="border-secondary my-4">
                            
                            <div class="text-start px-3">
                                <div class="mb-3">
                                    <div class="label-text"><i class="fas fa-envelope me-2"></i> Email</div>
                                    <div class="value-text"><?php echo $staff['email']; ?></div>
                                </div>
                                <div class="mb-3">
                                    <div class="label-text"><i class="fas fa-phone me-2"></i> Phone</div>
                                    <div class="value-text"><?php echo $staff['phone'] ?? '-'; ?></div>
                                </div>
                                <div class="mb-3">
                                    <div class="label-text"><i class="fas fa-map-marker-alt me-2"></i> Address</div>
                                    <div class="value-text small"><?php echo $staff['address'] ?? '-'; ?></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-8">
                        <div class="row g-3">
                            <div class="col-12">
                                <h5 class="text-white border-bottom border-secondary pb-2 mb-3">Employment Details</h5>
                            </div>

                            <div class="col-md-6">
                                <div class="info-card">
                                    <div class="label-text">Department</div>
                                    <div class="value-text text-warning"><?php echo $staff['dept_name']; ?></div>

                                    <div class="label-text">System Role</div>
                                    <div class="value-text"><?php echo ucfirst($staff['role']); ?></div>

                                    <div class="label-text">Join Date</div>
                                    <div class="value-text"><?php echo date('d M, Y', strtotime($staff['join_date'])); ?></div>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="info-card">
                                    <div class="label-text">Employment Type</div>
                                    <div class="value-text">
                                        <?php if($staff['employment_type'] == 'Full Time'): ?>
                                            <span class="badge bg-success">Full Time</span>
                                        <?php else: ?>
                                            <span class="badge bg-warning text-dark">Part Time</span>
                                        <?php endif; ?>
                                    </div>

                                    <div class="label-text">Current Status</div>
                                    <div class="value-text">
                                        <?php if($staff['status'] == 'active'): ?>
                                            <span class="text-success"><i class="fas fa-circle small me-1"></i> Active</span>
                                        <?php else: ?>
                                            <span class="text-danger"><i class="fas fa-circle small me-1"></i> Inactive</span>
                                        <?php endif; ?>
                                    </div>

                                    <div class="label-text">Length of Service (Tenure)</div>
                                    <?php 
                                        $join_date = new DateTime($staff['join_date']);
                                        $today = new DateTime();
                                        $diff = $today->diff($join_date);
                                        
                                        $duration_str = [];
                                        if($diff->y > 0) $duration_str[] = $diff->y . " Year" . ($diff->y > 1 ? "s" : "");
                                        if($diff->m > 0) $duration_str[] = $diff->m . " Month" . ($diff->m > 1 ? "s" : "");
                                        if($diff->d > 0) $duration_str[] = $diff->d . " Day" . ($diff->d > 1 ? "s" : "");
                                        
                                        $service_text = empty($duration_str) ? "First Day" : implode(", ", $duration_str);
                                    ?>
                                    <div class="value-text text-info fw-bold"><?php echo $service_text; ?></div>
                                    <small class="text-white-50">Since: <?php echo $join_date->format('d M, Y'); ?></small>
                                </div>
                            </div>

                            <div class="col-12 mt-4">
                                <h5 class="text-white border-bottom border-secondary pb-2 mb-3">Personal & Payroll</h5>
                            </div>

                            <div class="col-md-4">
                                <div class="info-card">
                                    <div class="label-text">NRC Number</div>
                                    <div class="value-text"><?php echo $staff['nrc_no'] ?? '-'; ?></div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="info-card">
                                    <div class="label-text">Date of Birth</div>
                                    <div class="value-text"><?php echo $staff['dob'] ? date('d M, Y', strtotime($staff['dob'])) : '-'; ?></div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="info-card">
                                    <div class="label-text">Basic Salary / Rate</div>
                                    <div class="value-text text-success"><?php echo number_format($staff['pay_rate']); ?> Ks</div>
                                    <small class="text-white-50">Basis: <?php echo $staff['pay_basis']; ?></small>
                                </div>
                            </div>

                        </div>
                    </div>
                </div>

            </div>
            <?php include 'includes/footer.php'; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById('sidebarCollapse').addEventListener('click', function () {
            document.getElementById('sidebar').classList.toggle('active');
        });
    </script>
</body>
</html>