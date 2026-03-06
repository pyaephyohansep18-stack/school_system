<?php
session_start();
include 'core/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: index.php"); exit();
}
$page = 'bank_info';

$banks = $conn->query("SELECT * FROM bank_info ORDER BY created_at DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Bank Information</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <style>
        .card-dark { 
            background: rgba(21, 46, 53, 0.9); 
            border: 1px solid rgba(255,255,255,0.1); 
            border-radius: 16px; 
            backdrop-filter: blur(10px);
        }
        
        /* BANK CARD DESIGN */
        .bank-card {
            background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 20px;
            padding: 25px;
            position: relative;
            overflow: hidden;
            transition: transform 0.3s ease;
            min-height: 220px;
        }
        .bank-card:hover { transform: translateY(-5px); border-color: #00d2d3; }
        
        .bank-logo {
            width: 60px; height: 60px;
            object-fit: contain;
            background: #fff;
            border-radius: 12px;
            padding: 5px;
            position: absolute;
            top: 20px; right: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.3);
        }
        
        .acc-number {
            font-family: 'Courier New', monospace;
            font-size: 1.4rem;
            letter-spacing: 2px;
            color: #fff;
            margin: 20px 0;
            text-shadow: 0 2px 4px rgba(0,0,0,0.5);
        }
        
        .chip {
            width: 50px; height: 35px;
            background: linear-gradient(135deg, #f1c40f 0%, #f39c12 100%);
            border-radius: 6px;
            margin-bottom: 20px;
            position: relative;
        }
        .chip::before {
            content: ''; position: absolute;
            top: 50%; left: 0; right: 0; height: 1px; background: rgba(0,0,0,0.3);
        }
        
        .rm-info {
            border-top: 1px dashed rgba(255,255,255,0.2);
            padding-top: 15px;
            margin-top: 15px;
            font-size: 0.85rem;
            color: rgba(255,255,255,0.7);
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
                        <h3 class="fw-bold text-white mb-0">Bank Accounts</h3>
                        <p class="text-white-50 mb-0">Manage school bank accounts for payments.</p>
                    </div>
                    <button class="btn btn-info fw-bold rounded-pill px-4" data-bs-toggle="modal" data-bs-target="#addBankModal">
                        <i class="fas fa-plus-circle me-2"></i> Add New Bank
                    </button>
                </div>

                <div class="row g-4">
                    <?php if($banks->num_rows > 0): ?>
                        <?php while($row = $banks->fetch_assoc()): ?>
                            <div class="col-md-6 col-lg-4">
                                <div class="bank-card shadow-lg">
                                    <img src="<?php echo !empty($row['bank_logo']) ? $row['bank_logo'] : 'assets/img/default_bank.png'; ?>" class="bank-logo">
                                    
                                    <div class="chip"></div>
                                    
                                    <h5 class="text-white-50 mb-1 text-uppercase small"><?php echo $row['bank_name']; ?></h5>
                                    <h4 class="text-white fw-bold mb-0"><?php echo $row['account_name']; ?></h4>
                                    
                                    <div class="acc-number">
                                        <?php echo chunk_split($row['account_number'], 4, ' '); ?>
                                    </div>

                                    <div class="rm-info d-flex justify-content-between align-items-center">
                                        <div>
                                            <i class="fas fa-user-tie text-info me-1"></i> RM: <?php echo $row['rm_name']; ?><br>
                                            <i class="fas fa-phone text-success me-1"></i> <?php echo $row['rm_phone']; ?>
                                        </div>
                                        <a href="action/bank_action.php?delete_id=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-danger rounded-circle" onclick="return confirm('Delete this bank info?')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="col-12 text-center py-5 text-white-50">
                            <i class="fas fa-university fa-3x mb-3 opacity-50"></i>
                            <p>No bank accounts added yet.</p>
                        </div>
                    <?php endif; ?>
                </div>

            </div>
        </div>
    </div>

    <div class="modal fade" id="addBankModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content bg-dark text-white border-secondary">
                <div class="modal-header border-bottom border-secondary">
                    <h5 class="modal-title fw-bold"><i class="fas fa-university text-warning me-2"></i> Add Bank Info</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form action="action/bank_action.php" method="POST" enctype="multipart/form-data">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="text-white-50 small">Bank Name</label>
                            <input type="text" name="bank_name" class="form-control bg-dark text-white border-secondary" placeholder="e.g. KBZ Bank" required>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="text-white-50 small">Account Name</label>
                                <input type="text" name="account_name" class="form-control bg-dark text-white border-secondary" placeholder="e.g. Y MAX COLLEGE" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="text-white-50 small">Account Number</label>
                                <input type="number" name="account_number" class="form-control bg-dark text-white border-secondary" placeholder="xxx-xxx-xxx" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="text-white-50 small">Bank Logo</label>
                            <input type="file" name="bank_logo" class="form-control bg-dark text-white border-secondary" accept="image/*" required>
                        </div>

                        <hr class="border-secondary">
                        <h6 class="text-info small fw-bold mb-3">Relationship Manager (RM) Info</h6>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="text-white-50 small">RM Name</label>
                                <input type="text" name="rm_name" class="form-control bg-dark text-white border-secondary" placeholder="Optional">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="text-white-50 small">RM Phone</label>
                                <input type="text" name="rm_phone" class="form-control bg-dark text-white border-secondary" placeholder="09-xxxxxxxxx">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-top border-secondary">
                        <button type="submit" name="add_bank" class="btn btn-info fw-bold w-100">Save Bank Info</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        document.getElementById('sidebarCollapse').addEventListener('click', function () {
            document.getElementById('sidebar').classList.toggle('active');
        });

        <?php if(isset($_SESSION['success'])): ?>
            Swal.fire({
                icon: 'success', title: 'Saved!', text: '<?php echo $_SESSION['success']; ?>',
                background: '#152e35', color: '#fff', timer: 1500, showConfirmButton: false
            });
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>
    </script>
</body>
</html>