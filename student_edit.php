<?php
session_start();
include 'core/db.php';

// Login Check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: index.php"); exit();
}

if (!isset($_GET['id'])) { header("Location: students.php"); exit(); }
$id = intval($_GET['id']);

// 1. Fetch Student Data
$stmt = $conn->prepare("SELECT * FROM students WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$std = $stmt->get_result()->fetch_assoc();

if (!$std) { echo "<h3 class='text-white text-center mt-5'>Student not found.</h3>"; exit(); }

// 2. Fetch Dropdown Data
$classes = $conn->query("SELECT * FROM classes ORDER BY class_name ASC");
$buses = $conn->query("SELECT * FROM school_buses ORDER BY route_name ASC");

// Photo Logic
$has_photo = (!empty($std['photo']) && file_exists($std['photo']));
$photo_url = $has_photo ? $std['photo'] : 'assets/img/default_student.png';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Student - <?php echo htmlspecialchars($std['full_name']); ?></title>
    <link href="assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/vendor/fontawesome/css/all.min.css" rel="stylesheet">
    
    <style>
        :root { --primary: #00d2d3; --secondary: #5f27cd; --dark-bg: #0f172a; --glass: rgba(30, 41, 59, 0.95); }
        body { background-color: var(--dark-bg); color: #fff; font-family: 'Inter', sans-serif; min-height: 100vh; padding-bottom: 50px; }
        
        .glass-card {
            background: var(--glass); backdrop-filter: blur(15px);
            border: 1px solid rgba(255,255,255,0.1); border-radius: 16px;
            padding: 30px; box-shadow: 0 4px 30px rgba(0, 0, 0, 0.1);
        }

        .form-control, .form-select {
            background-color: rgba(0,0,0,0.3); border: 1px solid rgba(255,255,255,0.2);
            color: #fff; padding: 12px; border-radius: 10px;
        }
        .form-control:focus, .form-select:focus {
            background-color: rgba(0,0,0,0.5); border-color: var(--primary); color: #fff; box-shadow: none;
        }
        label { font-size: 0.85rem; color: #94a3b8; margin-bottom: 5px; }

        /* Image Upload */
        .img-upload-box {
            position: relative; width: 150px; height: 150px; margin: 0 auto;
            border-radius: 50%; border: 3px dashed rgba(255,255,255,0.2);
            overflow: hidden; cursor: pointer; transition: 0.3s;
        }
        .img-upload-box:hover { border-color: var(--primary); }
        .img-preview { width: 100%; height: 100%; object-fit: cover; }
        .upload-overlay {
            position: absolute; bottom: 0; left: 0; width: 100%; background: rgba(0,0,0,0.6);
            color: #fff; font-size: 0.8rem; text-align: center; padding: 5px;
        }
    </style>
</head>
<body>

<div class="container mt-5">
    
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="fw-bold text-white"><i class="fas fa-user-edit text-warning me-2"></i> Edit Student Profile</h3>
        <a href="student_profile.php?id=<?php echo $id; ?>" class="btn btn-outline-light btn-sm px-4" style="border-radius: 20px;">
            <i class="fas fa-times me-2"></i> Cancel
        </a>
    </div>

    <form action="action/student_action.php" method="POST" enctype="multipart/form-data">
        <input type="hidden" name="update_student" value="1">
        <input type="hidden" name="student_id" value="<?php echo $id; ?>">
        <input type="hidden" name="old_photo" value="<?php echo $std['photo']; ?>">

        <div class="row">
            
            <div class="col-lg-4 mb-4">
                <div class="glass-card text-center h-100">
                    <label class="d-block mb-3 text-warning">Profile Photo</label>
                    <div class="img-upload-box" onclick="document.getElementById('fileInput').click()">
                        <img src="<?php echo $photo_url; ?>" id="previewImg" class="img-preview">
                        <div class="upload-overlay"><i class="fas fa-camera"></i> Change</div>
                    </div>
                    <input type="file" name="student_photo" id="fileInput" hidden onchange="readURL(this)">
                    
                    <div class="mt-4 text-start">
                        <div class="mb-3">
                            <label>Admission No (Readonly)</label>
                            <input type="text" name="admission_no" class="form-control text-white-50" value="<?php echo $std['admission_no']; ?>" readonly>
                        </div>
                        
                        <div class="mb-3">
                            <label class="text-info fw-bold">Class / Grade</label>
                            <select name="class_id" class="form-select border-info text-info fw-bold">
                                <option value="">-- Unassigned --</option>
                                <?php while($c = $classes->fetch_assoc()): ?>
                                    <option value="<?php echo $c['id']; ?>" <?php if($c['id'] == $std['class_id']) echo 'selected'; ?>>
                                        <?php echo $c['class_name']; ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label>Status</label>
                            <select name="status" class="form-select">
                                <option value="active" <?php if($std['status']=='active') echo 'selected'; ?> style="color:#10b981;">Active</option>
                                <option value="suspended" <?php if($std['status']=='suspended') echo 'selected'; ?> style="color:#f59e0b;">Suspended</option>
                                <option value="left" <?php if($std['status']=='left') echo 'selected'; ?> style="color:#ef4444;">Left (Alumni)</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="glass-card">
                    <h5 class="text-white border-bottom border-secondary pb-2 mb-4">Personal Information</h5>
                    
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label>Full Name <span class="text-danger">*</span></label>
                            <input type="text" name="full_name" class="form-control" value="<?php echo htmlspecialchars($std['full_name']); ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label>Date of Birth</label>
                            <input type="date" name="dob" class="form-control" value="<?php echo $std['dob']; ?>">
                        </div>
                        <div class="col-md-6">
                            <label>Gender</label>
                            <select name="gender" class="form-select">
                                <option value="Male" <?php if($std['gender']=='Male') echo 'selected'; ?>>Male</option>
                                <option value="Female" <?php if($std['gender']=='Female') echo 'selected'; ?>>Female</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label>Student Phone</label>
                            <input type="text" name="student_phone" class="form-control" value="<?php echo htmlspecialchars($std['student_phone']); ?>">
                        </div>
                        
                        <div class="col-md-6">
                            <label>Payment Plan</label>
                            <select name="payment_plan" class="form-select">
                                <option value="installment" <?php if($std['payment_plan']=='installment') echo 'selected'; ?>>Installment</option>
                                <option value="full" <?php if($std['payment_plan']=='full') echo 'selected'; ?>>Full Payment</option>
                            </select>
                        </div>
                        
                        <div class="col-md-6">
                            <label>Join Date</label>
                            <input type="date" name="join_date" class="form-control" value="<?php echo $std['join_date']; ?>">
                        </div>
                    </div>

                    <h5 class="text-white border-bottom border-secondary pb-2 mt-4 mb-4">Parent & Contact</h5>
                    
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label>Parent Name</label>
                            <input type="text" name="parent_name" class="form-control" value="<?php echo htmlspecialchars($std['parent_name']); ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label>Parent Phone</label>
                            <input type="text" name="parent_phone" class="form-control" value="<?php echo htmlspecialchars($std['parent_phone']); ?>" required>
                        </div>
                        <div class="col-12">
                            <label>Address</label>
                            <textarea name="address" class="form-control" rows="2"><?php echo htmlspecialchars($std['address']); ?></textarea>
                        </div>
                    </div>

                    <h5 class="text-white border-bottom border-secondary pb-2 mt-4 mb-4">Transport & Mode</h5>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label>Learning Mode</label>
                            <select name="learning_mode" id="learningMode" class="form-select" onchange="toggleTransport()">
                                <option value="On-Campus" <?php if($std['learning_mode']=='On-Campus') echo 'selected'; ?>>On-Campus</option>
                                <option value="Online" <?php if($std['learning_mode']=='Online') echo 'selected'; ?>>Online Learning</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label>Bus Route</label>
                            <select name="bus_id" id="busSelect" class="form-select" <?php if($std['learning_mode']=='Online') echo 'disabled'; ?>>
                                <option value="">-- No Transport --</option>
                                <?php while($b = $buses->fetch_assoc()): ?>
                                    <option value="<?php echo $b['id']; ?>" <?php if($b['id'] == $std['bus_id']) echo 'selected'; ?>>
                                        <?php echo $b['route_name']; ?> (<?php echo $b['bus_number']; ?>)
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                    </div>

                    <div class="mt-5 d-flex gap-3">
                        <a href="student_profile.php?id=<?php echo $id; ?>" class="btn btn-secondary w-50 py-2 fw-bold">Cancel</a>
                        <button type="submit" class="btn btn-warning w-50 py-2 fw-bold">Update Information</button>
                    </div>

                </div>
            </div>
        </div>
    </form>
</div>

<script>
    function readURL(input) {
        if (input.files && input.files[0]) {
            var reader = new FileReader();
            reader.onload = function(e) { document.getElementById('previewImg').src = e.target.result; }
            reader.readAsDataURL(input.files[0]);
        }
    }

    function toggleTransport() {
        var mode = document.getElementById('learningMode').value;
        var busSelect = document.getElementById('busSelect');
        if(mode === 'Online') {
            busSelect.value = ""; 
            busSelect.setAttribute('disabled', 'disabled'); 
        } else {
            busSelect.removeAttribute('disabled');
        }
    }
</script>

</body>
</html>