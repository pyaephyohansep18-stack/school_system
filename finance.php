<?php
session_start();
include 'core/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$user_role = $_SESSION['role']; 
$username = $_SESSION['username'];
$page = 'finance'; 

$fee_types_sql = "SELECT * FROM fee_types";
$fee_types_res = $conn->query($fee_types_sql);

$invoices_sql = "SELECT invoices.*, students.full_name, students.admission_no, fee_types.fee_name 
                 FROM invoices 
                 JOIN students ON invoices.student_id = students.id 
                 JOIN fee_types ON invoices.fee_type_id = fee_types.id 
                 ORDER BY invoices.id DESC";
$invoices_res = $conn->query($invoices_sql);

$total_collected = 0;
$total_due = 0;
$calc_sql = "SELECT status, amount FROM invoices";
$calc_res = $conn->query($calc_sql);
while($row = $calc_res->fetch_assoc()){
    if($row['status'] == 'paid') $total_collected += $row['amount'];
    else $total_due += $row['amount'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Finance Management - School ERP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <style>
        .table-glass tbody tr {
            background: rgba(21, 46, 53, 0.7) !important;
            color: #fff !important;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        }
        .table-glass tbody tr:hover {
            background: rgba(0, 210, 211, 0.15) !important;
        }
        .table-glass td {
            color: #fff !important;
            vertical-align: middle;
        }
        .money-card {
            background: linear-gradient(135deg, rgba(255,255,255,0.1), rgba(255,255,255,0.05));
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 15px;
            padding: 20px;
            position: relative;
            overflow: hidden;
        }
        .money-icon {
            position: absolute;
            right: 15px;
            bottom: 15px;
            font-size: 3rem;
            opacity: 0.2;
        }
    </style>
</head>
<body>

    <div class="wrapper">
        <?php include 'includes/sidebar.php'; ?>

        <div id="content">
            <?php include 'includes/header.php'; ?>

            <div class="container-fluid">
                
                <div class="row mb-4">
                    <div class="col-md-6">
                        <div class="money-card">
                            <h6 class="text-white-50 text-uppercase">Total Collected</h6>
                            <h2 class="text-success fw-bold">$<?php echo number_format($total_collected); ?></h2>
                            <i class="fas fa-hand-holding-usd money-icon text-success"></i>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="money-card">
                            <h6 class="text-white-50 text-uppercase">Pending Dues</h6>
                            <h2 class="text-warning fw-bold">$<?php echo number_format($total_due); ?></h2>
                            <i class="fas fa-file-invoice-dollar money-icon text-warning"></i>
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h4 class="text-white fw-bold">Invoices & Payments</h4>
                    <div>
                        <button class="btn btn-outline-info me-2" data-bs-toggle="modal" data-bs-target="#addFeeTypeModal">
                            <i class="fas fa-tags me-2"></i> Fee Types
                        </button>
                        <button class="btn btn-login-premium shadow-sm" style="background: #00d2d3; color: #000; font-weight:600;" data-bs-toggle="modal" data-bs-target="#bulkInvoiceModal">
                            <i class="fas fa-file-invoice me-2"></i> Generate Invoices
                        </button>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-glass">
                        <thead>
                            <tr>
                                <th>Invoice No</th>
                                <th>Student</th>
                                <th>Fee Type</th>
                                <th>Amount</th>
                                <th>Status</th>
                                <th>Date</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($invoices_res->num_rows > 0): ?>
                                <?php while($row = $invoices_res->fetch_assoc()): ?>
                                <tr>
                                    <td><span class="text-info font-monospace small"><?php echo $row['invoice_no']; ?></span></td>
                                    <td>
                                        <div class="fw-bold text-white"><?php echo $row['full_name']; ?></div>
                                        <div class="small text-white-50"><?php echo $row['admission_no']; ?></div>
                                    </td>
                                    <td><?php echo $row['fee_name']; ?></td>
                                    <td class="fw-bold">$<?php echo number_format($row['amount']); ?></td>
                                    <td>
                                        <?php if($row['status'] == 'paid'): ?>
                                            <span class="badge bg-success">PAID</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger">UNPAID</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-white-50 small">
                                        Due: <?php echo $row['due_date']; ?>
                                    </td>
                                    <td class="text-end">
                                        <?php if($row['status'] == 'unpaid'): ?>
                                            <button class="btn btn-sm btn-success" onclick="openPayModal(<?php echo $row['id']; ?>, '<?php echo $row['invoice_no']; ?>', '<?php echo $row['amount']; ?>')">
                                                <i class="fas fa-money-bill-wave me-1"></i> Pay
                                            </button>
                                        <?php else: ?>
                                            <button class="btn btn-sm btn-outline-light" disabled><i class="fas fa-check"></i> Done</button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="7" class="text-center text-white-50 py-5">No invoices found.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

            </div>
            
            <?php include 'includes/footer.php'; ?>
        </div>
    </div>

    <div class="modal fade" id="addFeeTypeModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content" style="background: #152e35; color: #fff; border: 1px solid rgba(255,255,255,0.1);">
                <div class="modal-header border-bottom-0">
                    <h5 class="modal-title fw-bold">Create Fee Type</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="action/finance_action.php">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label text-white-50 small">Fee Name</label>
                            <input type="text" name="fee_name" class="form-control bg-dark text-white border-secondary" required placeholder="e.g. Monthly Tuition">
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-white-50 small">Amount ($)</label>
                            <input type="number" name="amount" class="form-control bg-dark text-white border-secondary" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-white-50 small">Description</label>
                            <textarea name="description" class="form-control bg-dark text-white border-secondary"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer border-top-0">
                        <button type="submit" name="add_fee_type" class="btn btn-info fw-bold">Save Fee Type</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="bulkInvoiceModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content" style="background: #152e35; color: #fff; border: 1px solid rgba(255,255,255,0.1);">
                <div class="modal-header border-bottom-0">
                    <h5 class="modal-title fw-bold text-warning"><i class="fas fa-magic me-2"></i> Bulk Invoice Generator</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="action/finance_action.php">
                    <div class="modal-body">
                        <p class="text-white-50 small">This will generate invoices for <b>ALL active students</b>.</p>
                        <div class="mb-3">
                            <label class="form-label text-white-50 small">Select Fee Type</label>
                            <select name="fee_type_id" class="form-select bg-dark text-white border-secondary" required>
                                <?php 
                                    $fee_types_res->data_seek(0); 
                                    while($ft = $fee_types_res->fetch_assoc()) {
                                        echo "<option value='".$ft['id']."'>".$ft['fee_name']." - $".number_format($ft['amount'])."</option>";
                                    }
                                ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-white-50 small">Due Date</label>
                            <input type="date" name="due_date" class="form-control bg-dark text-white border-secondary" required>
                        </div>
                    </div>
                    <div class="modal-footer border-top-0">
                        <button type="submit" name="generate_bulk_invoice" class="btn btn-warning fw-bold text-dark">Generate Invoices</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="payModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content" style="background: #152e35; color: #fff; border: 1px solid rgba(255,255,255,0.1);">
                <div class="modal-header border-bottom-0">
                    <h5 class="modal-title fw-bold text-success"><i class="fas fa-cash-register me-2"></i> Collect Payment</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="action/finance_action.php">
                    <input type="hidden" name="invoice_id" id="pay_invoice_id">
                    <div class="modal-body">
                        <div class="text-center mb-4">
                            <h2 class="text-white fw-bold" id="pay_amount_display">$0.00</h2>
                            <p class="text-white-50 small" id="pay_invoice_no">INV-000</p>
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-white-50 small">Payment Method</label>
                            <select name="payment_method" class="form-select bg-dark text-white border-secondary">
                                <option value="Cash">Cash</option>
                                <option value="KBZ Pay">KBZ Pay</option>
                                <option value="Wave Pay">Wave Pay</option>
                                <option value="Bank Transfer">Bank Transfer</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer border-top-0">
                        <button type="submit" name="collect_payment" class="btn btn-success w-100 fw-bold">Confirm Payment</button>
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

        function openPayModal(id, invoiceNo, amount) {
            document.getElementById('pay_invoice_id').value = id;
            document.getElementById('pay_invoice_no').innerText = invoiceNo;
            document.getElementById('pay_amount_display').innerText = '$' + amount;
            new bootstrap.Modal(document.getElementById('payModal')).show();
        }

        <?php if(isset($_SESSION['success'])): ?>
            Swal.fire({
                icon: 'success',
                title: 'Success',
                text: '<?php echo $_SESSION['success']; ?>',
                background: '#152e35',
                color: '#fff',
                confirmButtonColor: '#00d2d3'
            });
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>
    </script>
</body>
</html>