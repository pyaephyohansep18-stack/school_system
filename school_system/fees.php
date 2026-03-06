<?php
session_start();
include 'core/db.php';

// Login Check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: index.php"); exit();
}
$page = 'fees';

// Fetch Data for Dropdowns & Lists
$types = $conn->query("SELECT * FROM fee_types ORDER BY id DESC");
$classes = $conn->query("SELECT * FROM classes ORDER BY class_name ASC");
$students = $conn->query("SELECT * FROM students WHERE status='active' ORDER BY full_name ASC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Fee Setup & Generation</title>
    <link href="assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/vendor/fontawesome/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <style>
        .card-dark { 
            background: rgba(21, 46, 53, 0.9); 
            border: 1px solid rgba(255,255,255,0.1); 
            border-radius: 12px; 
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        .list-group-item { 
            border-bottom: 1px dashed rgba(255,255,255,0.1) !important; 
        }
        .form-label-sm {
            font-size: 0.8rem;
            color: rgba(255,255,255,0.6);
            margin-bottom: 5px;
        }
    </style>
</head>
<body>
    <div class="wrapper">
        <?php include 'includes/sidebar.php'; ?>
        <div id="content">
            <?php include 'includes/header.php'; ?>
            
            <div class="container-fluid p-4">
                
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h3 class="fw-bold text-white mb-0">Fee Configuration</h3>
                        <p class="text-white-50 mb-0">Setup fees and generate monthly invoices.</p>
                    </div>
                    <a href="invoice_list.php" class="btn btn-info fw-bold shadow">
                        <i class="fas fa-list-ul me-2"></i> View Invoice List
                    </a>
                </div>

                <div class="row">
                    
                    <div class="col-lg-4 mb-4">
                        <div class="card card-dark h-100">
                            <div class="card-header bg-transparent border-bottom border-secondary p-3">
                                <h5 class="text-white fw-bold mb-0"><i class="fas fa-tags text-warning me-2"></i> Fee Settings</h5>
                            </div>
                            <div class="card-body">
                                <form action="action/fees_action.php" method="POST" class="mb-4">
                                    <div class="mb-3">
                                        <label class="form-label-sm">Fee Name</label>
                                        <input type="text" name="fee_name" class="form-control bg-dark text-white border-secondary" placeholder="e.g. Monthly Tuition" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label-sm">Default Amount</label>
                                        <div class="input-group">
                                            <span class="input-group-text bg-secondary border-secondary text-white">Ks</span>
                                            <input type="number" name="amount" class="form-control bg-dark text-white border-secondary" placeholder="0" required>
                                        </div>
                                    </div>
                                    <button type="submit" name="add_fee_type" class="btn btn-warning w-100 fw-bold btn-sm">
                                        <i class="fas fa-plus-circle me-1"></i> Add Fee Type
                                    </button>
                                </form>

                                <hr class="border-secondary opacity-50">

                                <h6 class="text-info small fw-bold text-uppercase mb-3">Active Fee Types</h6>
                                <div style="max-height: 400px; overflow-y: auto;">
                                    <ul class="list-group list-group-flush bg-transparent">
                                        <?php if($types->num_rows > 0): ?>
                                            <?php while($t = $types->fetch_assoc()): ?>
                                                <li class="list-group-item bg-transparent text-white d-flex justify-content-between px-0">
                                                    <span><?php echo $t['fee_name']; ?></span>
                                                    <span class="fw-bold text-success"><?php echo number_format($t['amount']); ?> Ks</span>
                                                </li>
                                            <?php endwhile; ?>
                                        <?php else: ?>
                                            <li class="text-center text-white-50 small">No fees added yet.</li>
                                        <?php endif; ?>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-8">
                        <div class="row">
                            
                            <div class="col-md-12 mb-4">
                                <div class="card card-dark border-start border-4 border-primary">
                                    <div class="card-body p-4">
                                        <div class="d-flex align-items-center mb-4">
                                            <div class="bg-primary bg-opacity-25 p-3 rounded-circle me-3 text-primary shadow">
                                                <i class="fas fa-magic fa-2x"></i>
                                            </div>
                                            <div>
                                                <h4 class="text-white fw-bold mb-0">Auto Generate Invoices</h4>
                                                <p class="text-white-50 mb-0 small">Generate invoices for all active students in a class.</p>
                                            </div>
                                        </div>
                                        
                                        <form action="action/fees_action.php" method="POST">
                                            <div class="row g-3">
                                                <div class="col-md-6">
                                                    <label class="form-label-sm">Target Class</label>
                                                    <select name="class_id" class="form-select bg-dark text-white border-secondary" required>
                                                        <option value="">-- Select Class --</option>
                                                        <?php 
                                                            $classes->data_seek(0); // Reset pointer
                                                            while($c = $classes->fetch_assoc()) {
                                                                echo "<option value='".$c['id']."'>".$c['class_name']." (".$c['section'].")</option>";
                                                            }
                                                        ?>
                                                    </select>
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label-sm">Fee Type</label>
                                                    <select name="fee_type_id" class="form-select bg-dark text-white border-secondary" required>
                                                        <option value="">-- Select Fee --</option>
                                                        <?php 
                                                            $types->data_seek(0);
                                                            while($f = $types->fetch_assoc()) {
                                                                echo "<option value='".$f['id']."'>".$f['fee_name']." (".number_format($f['amount']).")</option>";
                                                            }
                                                        ?>
                                                    </select>
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label-sm">Billing Month</label>
                                                    <input type="month" name="billing_month" class="form-control bg-dark text-white border-secondary" value="<?php echo date('Y-m'); ?>" required>
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label-sm">Due Date</label>
                                                    <input type="date" name="due_date" class="form-control bg-dark text-white border-secondary" required>
                                                </div>
                                            </div>
                                            
                                            <div class="mt-4 text-end">
                                                <button type="submit" name="bulk_generate" class="btn btn-primary fw-bold px-4">
                                                    <i class="fas fa-bolt me-2"></i> Generate & Go to List
                                                </button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-12">
                                <div class="card card-dark border-start border-4 border-success">
                                    <div class="card-body p-4">
                                        <div class="d-flex align-items-center mb-3">
                                            <div class="bg-success bg-opacity-25 p-2 rounded-circle me-3 text-success">
                                                <i class="fas fa-user-plus fa-lg"></i>
                                            </div>
                                            <h5 class="text-white fw-bold mb-0">Single Invoice Creation</h5>
                                        </div>

                                        <form action="action/fees_action.php" method="POST">
                                            <div class="row g-3 align-items-end">
                                                
                                                <div class="col-md-6">
                                                    <label class="form-label-sm">Student</label>
                                                    <select name="student_id" class="form-select bg-dark text-white border-secondary" required>
                                                        <option value="">-- Select Student --</option>
                                                        <?php 
                                                            $students->data_seek(0);
                                                            while($s = $students->fetch_assoc()) {
                                                                echo "<option value='".$s['id']."'>".$s['full_name']." (".$s['admission_no'].")</option>";
                                                            }
                                                        ?>
                                                    </select>
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label-sm">Fee Type</label>
                                                    <select name="fee_type_id" class="form-select bg-dark text-white border-secondary" required>
                                                        <?php 
                                                            $types->data_seek(0);
                                                            while($f = $types->fetch_assoc()) {
                                                                echo "<option value='".$f['id']."'>".$f['fee_name']."</option>";
                                                            }
                                                        ?>
                                                    </select>
                                                </div>

                                                <div class="col-md-6">
                                                    <label class="form-label-sm">Billing Month</label>
                                                    <input type="month" name="billing_month" class="form-control bg-dark text-white border-secondary" value="<?php echo date('Y-m'); ?>">
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label-sm text-info">Custom Amount (Optional)</label>
                                                    <input type="number" name="custom_amount" class="form-control bg-dark text-white border-secondary" placeholder="Default Fee">
                                                </div>

                                                <div class="col-md-6">
                                                    <label class="form-label-sm">Due Date</label>
                                                    <input type="date" name="due_date" class="form-control bg-dark text-white border-secondary" value="<?php echo date('Y-m-t'); ?>" required>
                                                </div>

                                                <div class="col-md-6">
                                                    <button type="submit" name="create_invoice" class="btn btn-success w-100 fw-bold">
                                                        Create Invoice
                                                    </button>
                                                </div>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>

                        </div>
                    </div> </div>
            </div>
        </div>
    </div>

    <script src="assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        // Sidebar Toggle
        document.getElementById('sidebarCollapse').addEventListener('click', function () {
            document.getElementById('sidebar').classList.toggle('active');
        });

        // SweetAlert for Messages
        <?php if(isset($_SESSION['success'])): ?>
            Swal.fire({
                icon: 'success', title: 'Success', text: '<?php echo $_SESSION['success']; ?>',
                background: '#152e35', color: '#fff', timer: 1500, showConfirmButton: false
            });
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>

        <?php if(isset($_SESSION['error'])): ?>
            Swal.fire({
                icon: 'error', title: 'Error', text: '<?php echo $_SESSION['error']; ?>',
                background: '#152e35', color: '#fff'
            });
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>
    </script>
</body>
</html>