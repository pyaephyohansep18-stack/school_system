<?php
session_start();
include 'core/db.php';

// Login Check
if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit(); }

// Fetch Classes
$classes_result = $conn->query("SELECT * FROM classes ORDER BY class_name ASC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>New Inquiry / Pre-Admission</title>
    <link href="assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/vendor/fontawesome/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/dashboard.css">
</head>
<body>
    <div class="wrapper">
        <?php include 'includes/sidebar.php'; ?>
        <div id="content">
            <?php include 'includes/header.php'; ?>
            
            <div class="container-fluid p-4">
                <h3 class="text-white fw-bold mb-4"><i class="fas fa-user-clock me-2 text-warning"></i> Pre-Admission Registration</h3>
                
                <div class="card-custom p-4">
                    <form action="action/inquiry_action.php" method="POST">
                        <input type="hidden" name="add_inquiry" value="1">
                        
                        <div class="row">
                            <div class="col-md-6">
                                <h5 class="text-info border-bottom border-secondary pb-2 mb-3">Student Info</h5>
                                <div class="mb-3">
                                    <label class="text-white-50">Full Name</label>
                                    <input type="text" name="full_name" class="form-control bg-dark text-white border-secondary" required>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="text-white-50">Date of Birth</label>
                                        <input type="date" name="dob" class="form-control bg-dark text-white border-secondary">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="text-white-50">Gender</label>
                                        <select name="gender" class="form-select bg-dark text-white border-secondary">
                                            <option value="Male">Male</option>
                                            <option value="Female">Female</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="text-white-50">Interested Class</label>
                                    <select name="class_id" class="form-select bg-dark text-white border-secondary">
                                        <option value="">-- Select Class --</option>
                                        <?php while($c = $classes_result->fetch_assoc()): ?>
                                            <option value="<?php echo $c['id']; ?>"><?php echo $c['class_name']; ?></option>
                                        <?php endwhile; ?>
                                    </select>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <h5 class="text-warning border-bottom border-secondary pb-2 mb-3">Parent & Payment</h5>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="text-white-50">Parent Name</label>
                                        <input type="text" name="parent_name" class="form-control bg-dark text-white border-secondary" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="text-white-50">Phone</label>
                                        <input type="text" name="phone" class="form-control bg-dark text-white border-secondary" required>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="text-white-50">Address</label>
                                    <textarea name="address" class="form-control bg-dark text-white border-secondary" rows="2"></textarea>
                                </div>
                                
                                <div class="p-3 rounded border border-warning bg-opacity-10 bg-warning">
                                    <label class="text-warning fw-bold mb-2">Deposit / Registration Fee (Optional)</label>
                                    <div class="input-group mb-2">
                                        <span class="input-group-text bg-secondary border-secondary text-white">Ks</span>
                                        <input type="number" name="deposit_amount" class="form-control bg-dark text-white border-secondary" placeholder="0">
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="is_paid" value="1" id="paidCheck">
                                        <label class="form-check-label text-white" for="paidCheck">Payment Received?</label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="text-end mt-4">
                            <button type="submit" class="btn btn-warning fw-bold px-4">
                                <i class="fas fa-save me-2"></i> Save Inquiry
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <script src="assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
</body>
</html>