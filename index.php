<?php
//session_start();
include 'core/db.php';

$error = "";

// --- 1. FETCH SYSTEM SETTINGS ---
$setting_q = $conn->query("SELECT * FROM settings WHERE id=1");
$setting = $setting_q->fetch_assoc();

$school_name = $setting['school_name'] ?? 'School ERP';
$school_logo = (!empty($setting['school_logo']) && file_exists($setting['school_logo'])) ? $setting['school_logo'] : null;

// --- 2. LOGIN LOGIC ---
if (isset($_POST['login'])) {
    
    $username = trim($_POST['username']); 
    $password = $_POST['password'];

    // (A) Check for PARENT Login (Starts with 'p')
    if (stripos($username, 'p') === 0) {
        $real_admission_no = substr($username, 1); 
        if (strpos($real_admission_no, '-') === 0) { $real_admission_no = substr($real_admission_no, 1); }
        
        $stmt = $conn->prepare("SELECT * FROM students WHERE admission_no = ?");
        $stmt->bind_param("s", $real_admission_no);
        $stmt->execute();
        $res = $stmt->get_result();

        if ($res->num_rows === 1) {
            $row = $res->fetch_assoc();
            if (password_verify($password, $row['parent_password'])) {
                $_SESSION['child_id'] = $row['id'];
                $_SESSION['username'] = $row['parent_name']; 
                $_SESSION['role'] = 'parent';
                $_SESSION['photo'] = 'assets/img/default_user.png'; 
                header("Location: parent_portal.php"); exit();
            } else {
                $error = "Incorrect Parent Password.";
            }
        } else {
            goto check_users;
        }
    }
    else {
        check_users:
        // (B) Check for STAFF / ADMIN / TEACHER / HR / FINANCE Login
        $stmt = $conn->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
        $stmt->bind_param("ss", $username, $username);
        $stmt->execute();
        $res = $stmt->get_result();

        if ($res->num_rows === 1) {
            $row = $res->fetch_assoc();
            // Password Verify Logic
            if (password_verify($password, $row['password'])) {
                
                if($row['status'] == 'inactive') {
                    $error = "Account is inactive. Contact Admin.";
                } else {
                    $_SESSION['user_id'] = $row['id'];
                    $_SESSION['role'] = $row['role']; 
                    $_SESSION['username'] = $row['full_name'];
                    $_SESSION['photo'] = $row['avatar'];

                    // --- JAVIC FIXED ROUTING LOGIC ---
                    $role = strtolower($row['role']);
                    
                    if ($role == 'driver') {
                        // Driver သီးသန့် Driver App သို့
                        header("Location: driver.php"); 
                    } 
                    elseif ($role == 'teacher') {
                        // Teacher Portal သို့
                        header("Location: teacher_portal.php?tab=home");
                    } 
                    else {
                        // Admin, HR, Finance, Staff အားလုံး Dashboard သို့
                        header("Location: dashboard.php"); 
                    }
                    exit();
                }
            } else {
                $error = "Incorrect Password.";
            }
        } 
        else {
            // (C) Check for STUDENT Login
            $stmt_std = $conn->prepare("SELECT * FROM students WHERE admission_no = ?");
            $stmt_std->bind_param("s", $username);
            $stmt_std->execute();
            $result_std = $stmt_std->get_result();

            if ($result_std->num_rows === 1) {
                $std = $result_std->fetch_assoc();
                if (password_verify($password, $std['password'])) {
                    if($std['status'] != 'active') {
                        $error = "Student account is not active.";
                    } else {
                        $_SESSION['user_id'] = $std['id'];
                        $_SESSION['role'] = 'student';
                        $_SESSION['username'] = $std['full_name'];
                        $_SESSION['photo'] = $std['photo'];
                        header("Location: student_portal.php"); exit();
                    }
                } else {
                    $error = "Incorrect Student Password.";
                }
            } else {
                $error = "Account not found. Please check your ID.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($school_name); ?> - Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/login_style.css">
    <style>
        .splash-logo, .card-logo {
            width: 200px; height: 200px; object-fit: contain;
            filter: drop-shadow(0 0 10px rgba(0,210,211,0.5));
        }
        .splash-logo { width: 320px; height: 320px; margin-bottom: 20px; }
    </style>
</head>
<body>

    <div id="splash-screen">
        <div class="splash-content">
            <?php if($school_logo): ?>
                <img src="<?php echo $school_logo; ?>" class="splash-logo" alt="Logo">
            <?php else: ?>
                <i class="fas fa-graduation-cap fa-5x text-white mb-3"></i>
            <?php endif; ?>
            <h2 class="text-white fw-bold text-uppercase"><?php echo htmlspecialchars($school_name); ?></h2>
            <div class="spinner-border text-info mt-3" role="status"></div>
        </div>
    </div>

    <div class="container-fluid login-container" id="main-content">
        <div class="row login-content-wrapper">
            
            <div class="col-lg-7 p-5 d-none d-lg-flex flex-column justify-content-center">
                <div class="ps-5">
                    <h2 class="fw-bold mb-5 display-5 text-white">
                        <?php if(!$school_logo): ?> <i class="fas fa-cube me-3 text-info"></i> <?php endif; ?>
                        <?php echo htmlspecialchars($school_name); ?>
                    </h2>
                    <h4 class="text-info mb-4" style="letter-spacing: 2px;">School ERP SMART PORTAL ACCESS</h4>
                    
                    <div class="text-white-50 mb-4 fs-5">
                        <div class="mb-3"><i class="fas fa-user-tie me-3 text-warning" style="width:25px"></i> <strong>Staff / Teacher:</strong> Use Username</div>
                        <div class="mb-3"><i class="fas fa-user-graduate me-3 text-info" style="width:25px"></i> <strong>Student:</strong> Use Admission No</div>
                        <div class="mb-3"><i class="fas fa-user-friends me-3 text-success" style="width:25px"></i> <strong>Parent:</strong> Use <b>p</b> + Admission No</div>
                    </div>

                    <p class="text-white-50 lead border-start border-info border-4 ps-3 mt-5">
                        "Empowering Education with Technology."
                    </p>
                </div>
            </div>

            <div class="col-lg-5 col-md-12 p-0 d-flex align-items-center justify-content-center" style="background: rgba(0,0,0,0.1);">
                <div class="glass-login-card">
                    <div class="text-center mb-4">
                        <?php if($school_logo): ?>
                            <img src="<?php echo $school_logo; ?>" class="card-logo mb-3" alt="Logo">
                        <?php else: ?>
                            <i class="fas fa-fingerprint fa-4x text-white mb-3 opacity-75"></i>
                        <?php endif; ?>
                        <h3 class="fw-bold text-white">Secure Login</h3>
                        <p class="text-white-50 small">Enter your credentials to continue</p>
                    </div>

                    <form method="POST" action="">
                        <?php if($error): ?>
                            <div class="alert alert-danger py-2 text-center small rounded-3 border-0 bg-danger text-white fade show shadow-sm mb-4">
                                <i class="fas fa-exclamation-circle me-1"></i> <?php echo $error; ?>
                            </div>
                        <?php endif; ?>

                        <div class="form-floating mb-3">
                            <input type="text" name="username" class="form-control" id="floatingInput" placeholder="ID / Username" required>
                            <label for="floatingInput">User ID / Admission No</label>
                        </div>
                        
                        <div class="form-floating mb-4">
                            <input type="password" name="password" class="form-control" id="floatingPassword" placeholder="Password" required>
                            <label for="floatingPassword">Password</label>
                        </div>
                        
                        <button type="submit" name="login" class="btn btn-login-premium shadow">
                            ACCESS PORTAL <i class="fas fa-arrow-right ms-2"></i>
                        </button>
                    </form>
                    
                    <div class="mt-4 text-center">
                        <p class="small text-white-50 mb-0">&copy; <?php echo date('Y'); ?> <?php echo htmlspecialchars($school_name); ?>. All rights reserved.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener("DOMContentLoaded", function() {
            setTimeout(function() {
                var splash = document.getElementById('splash-screen');
                var mainContent = document.getElementById('main-content');
                splash.style.opacity = '0';
                mainContent.style.opacity = '1';
                setTimeout(function() { splash.style.display = 'none'; }, 1000);
            }, 1500);
        });
    </script>
</body>
</html>