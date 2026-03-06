<?php
session_start();
include 'core/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: index.php"); exit();
}
$page = 'expenses'; // For Sidebar Active State

// Fetch Data
$categories = $conn->query("SELECT * FROM expense_categories");
$expenses = $conn->query("SELECT e.*, c.name as category_name, u.username 
                          FROM expenses e 
                          JOIN expense_categories c ON e.category_id = c.id 
                          LEFT JOIN users u ON e.added_by = u.id 
                          ORDER BY e.expense_date DESC");

// Calculate Total Expense
$total_exp = $conn->query("SELECT SUM(amount) as total FROM expenses")->fetch_assoc()['total'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Expenses - School ERP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
</head>
<body>

    <div class="wrapper">
        <?php include 'includes/sidebar.php'; ?>

        <div id="content">
            <?php include 'includes/header.php'; ?>

            <div class="container-fluid">
                
                <div class="row mb-4">
                    <div class="col-md-8">
                        <h3 class="fw-bold text-white">Expenses Management</h3>
                        <p class="text-white-50">Track school expenditures and bills.</p>
                    </div>
                    <div class="col-md-4">
                        <div class="card-custom p-3 d-flex justify-content-between align-items-center">
                            <div>
                                <small class="text-white-50 text-uppercase">Total Spent</small>
                                <h3 class="fw-bold text-danger mb-0"><?php echo number_format($total_exp); ?> MMK</h3>
                            </div>
                            <i class="fas fa-hand-holding-usd fa-3x text-danger opacity-50"></i>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-lg-4 mb-4">
                        <div class="card-custom">
                            <h5 class="text-white fw-bold mb-3 border-bottom border-secondary pb-2">
                                <i class="fas fa-plus-circle text-info me-2"></i>Add New Expense
                            </h5>
                            
                            <form action="action/expenses_action.php" method="POST">
                                <div class="mb-3">
                                    <label class="text-white-50 small mb-1">Category</label>
                                    <div class="input-group">
                                        <select name="category_id" class="form-select bg-dark text-white border-secondary" required>
                                            <option value="">-- Select --</option>
                                            <?php while($cat = $categories->fetch_assoc()): ?>
                                                <option value="<?php echo $cat['id']; ?>"><?php echo $cat['name']; ?></option>
                                            <?php endwhile; ?>
                                        </select>
                                        <button type="button" class="btn btn-outline-info" data-bs-toggle="modal" data-bs-target="#addCatModal">+</button>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="text-white-50 small mb-1">Amount (MMK)</label>
                                    <input type="number" name="amount" class="form-control bg-dark text-white border-secondary" placeholder="0.00" required>
                                </div>

                                <div class="mb-3">
                                    <label class="text-white-50 small mb-1">Date</label>
                                    <input type="date" name="expense_date" class="form-control bg-dark text-white border-secondary" value="<?php echo date('Y-m-d'); ?>" required>
                                </div>

                                <div class="mb-3">
                                    <label class="text-white-50 small mb-1">Description</label>
                                    <textarea name="description" class="form-control bg-dark text-white border-secondary" rows="2" placeholder="Details..."></textarea>
                                </div>

                                <button type="submit" name="add_expense" class="btn btn-info w-100 fw-bold shadow-sm" style="background: var(--accent-color); color: #000; border: none;">
                                    <i class="fas fa-save me-2"></i> Save Record
                                </button>
                            </form>
                        </div>
                    </div>

                    <div class="col-lg-8">
                        <div class="card-custom p-0">
                            <div class="p-3 border-bottom border-secondary">
                                <h5 class="text-white fw-bold mb-0">Recent Expenses</h5>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-glass mb-0">
                                    <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>Category</th>
                                            <th>Description</th>
                                            <th class="text-end">Amount</th>
                                            <th class="text-center">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if($expenses->num_rows > 0): ?>
                                            <?php while($row = $expenses->fetch_assoc()): ?>
                                            <tr>
                                                <td><span class="badge bg-dark border border-secondary"><?php echo $row['expense_date']; ?></span></td>
                                                <td class="text-info fw-bold"><?php echo $row['category_name']; ?></td>
                                                <td class="small text-white-50"><?php echo $row['description']; ?></td>
                                                <td class="text-end fw-bold text-danger">
                                                    - <?php echo number_format($row['amount']); ?>
                                                </td>
                                                <td class="text-center">
                                                    <a href="action/expenses_action.php?delete=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-danger border-0" onclick="return confirm('Are you sure?')">
                                                        <i class="fas fa-trash"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                            <?php endwhile; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="5" class="text-center text-white-50 py-4">No records found.</td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
            
            <?php include 'includes/footer.php'; ?>
        </div>
    </div>

    <div class="modal fade" id="addCatModal" tabindex="-1">
        <div class="modal-dialog modal-sm">
            <div class="modal-content" style="background: #152e35; border: 1px solid rgba(255,255,255,0.1);">
                <div class="modal-header border-0">
                    <h6 class="modal-title text-white">Add New Category</h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form action="action/expenses_action.php" method="POST">
                    <div class="modal-body">
                        <input type="text" name="name" class="form-control bg-dark text-white border-secondary" placeholder="e.g. Bus Fuel" required>
                    </div>
                    <div class="modal-footer border-0">
                        <button type="submit" name="add_category" class="btn btn-sm btn-info fw-bold">Add</button>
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
                icon: 'success',
                title: 'Success',
                text: '<?php echo $_SESSION['success']; ?>',
                background: '#152e35', color: '#fff', timer: 1500, showConfirmButton: false
            });
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>
    </script>
</body>
</html>