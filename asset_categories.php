<?php
session_start();
include 'core/db.php';

// Check Permissions (Admin & Manager only)
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] != 'admin' && $_SESSION['role'] != 'manager')) {
    header("Location: index.php"); exit();
}

$page = 'asset_categories';

// --- ADD CATEGORY ---
if (isset($_POST['add_category'])) {
    $name = trim($_POST['name']);
    if (!empty($name)) {
        $stmt = $conn->prepare("INSERT INTO asset_categories (name) VALUES (?)");
        $stmt->bind_param("s", $name);
        if ($stmt->execute()) {
            $_SESSION['success'] = "Category '$name' added successfully!";
        } else {
            $_SESSION['error'] = "Category already exists or error occurred.";
        }
    }
    header("Location: asset_categories.php"); exit();
}

// --- DELETE CATEGORY ---
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    // Check if used in assets table before delete (Optional logic)
    $conn->query("DELETE FROM asset_categories WHERE id = $id");
    $_SESSION['success'] = "Category deleted.";
    header("Location: asset_categories.php"); exit();
}

// Fetch Categories
$categories = $conn->query("SELECT * FROM asset_categories ORDER BY name ASC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Categories - GA</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <style>
        .glass-card {
            background: rgba(30, 41, 59, 0.7);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.3);
        }
        .table-custom { color: #fff; vertical-align: middle; }
        .table-custom th { background: rgba(0, 210, 211, 0.15); color: #00d2d3; border-bottom: 1px solid rgba(0, 210, 211, 0.3); }
        .table-custom td { border-bottom: 1px solid rgba(255, 255, 255, 0.05); }
        .btn-delete { color: #ff6b6b; cursor: pointer; transition: 0.2s; }
        .btn-delete:hover { color: #ff4757; transform: scale(1.2); }
    </style>
</head>
<body>

    <div class="wrapper">
        <?php include 'includes/sidebar.php'; ?>

        <div id="content">
            <?php include 'includes/header.php'; ?>

            <div class="container-fluid">
                
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h3 class="fw-bold text-white">Category Management</h3>
                        <p class="text-white-50 mb-0">Manage asset categories for General Admin</p>
                    </div>
                    <a href="assets.php" class="btn btn-outline-light"><i class="fas fa-arrow-left me-2"></i> Back to Assets</a>
                </div>

                <div class="row">
                    <div class="col-md-4 mb-4">
                        <div class="glass-card">
                            <h5 class="text-white fw-bold mb-3"><i class="fas fa-plus-circle text-info me-2"></i> Add New Category</h5>
                            <form method="POST">
                                <div class="mb-3">
                                    <label class="text-white-50 small mb-1">Category Name</label>
                                    <input type="text" name="name" class="form-control bg-dark text-white border-secondary" placeholder="e.g. Laboratory Equipment" required>
                                </div>
                                <button type="submit" name="add_category" class="btn btn-info fw-bold w-100">
                                    <i class="fas fa-save me-2"></i> Save Category
                                </button>
                            </form>
                        </div>
                    </div>

                    <div class="col-md-8">
                        <div class="glass-card p-0 overflow-hidden">
                            <table class="table table-custom mb-0">
                                <thead>
                                    <tr>
                                        <th class="ps-4">Category Name</th>
                                        <th class="text-end pe-4">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if($categories->num_rows > 0): ?>
                                        <?php while($row = $categories->fetch_assoc()): ?>
                                        <tr>
                                            <td class="ps-4 fw-bold"><?php echo htmlspecialchars($row['name']); ?></td>
                                            <td class="text-end pe-4">
                                                <i class="fas fa-trash-alt btn-delete" onclick="confirmDelete(<?php echo $row['id']; ?>)"></i>
                                            </td>
                                        </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr><td colspan="2" class="text-center py-4 text-white-50">No categories found.</td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

            </div>
            <?php include 'includes/footer.php'; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        document.getElementById('sidebarCollapse').addEventListener('click', function () {
            document.getElementById('sidebar').classList.toggle('active');
        });

        function confirmDelete(id) {
            Swal.fire({
                title: 'Delete Category?', text: "This action cannot be undone!", icon: 'warning',
                showCancelButton: true, confirmButtonColor: '#d33', confirmButtonText: 'Yes, delete!', background: '#152e35', color: '#fff'
            }).then((result) => {
                if (result.isConfirmed) { window.location.href = "asset_categories.php?delete=" + id; }
            })
        }

        <?php if(isset($_SESSION['success'])): ?>
            Swal.fire({ icon: 'success', title: 'Success', text: '<?php echo $_SESSION['success']; ?>', background: '#152e35', color: '#fff', timer: 2000, showConfirmButton: false });
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>
        
        <?php if(isset($_SESSION['error'])): ?>
            Swal.fire({ icon: 'error', title: 'Oops...', text: '<?php echo $_SESSION['error']; ?>', background: '#152e35', color: '#fff' });
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>
    </script>
</body>
</html>