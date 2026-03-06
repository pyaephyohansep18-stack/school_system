<?php
session_start();
include 'core/db.php';

// Login Check
if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit(); }

$page = 'expenses'; // Sidebar Active

// Search Logic
$search = $_GET['search'] ?? '';
$search_param = "%$search%";

// --- ADVANCED UNION QUERY ---
// 1. General Expenses (with Salary Grouping)
// 2. Fuel Logs (as Transport Fuel)
// 3. Maintenance Logs (as Vehicle Maintenance)

$sql = "SELECT * FROM (
            -- 1. GENERAL EXPENSES
            SELECT 
                MAX(e.expense_date) as expense_date, 
                IF(c.name LIKE '%Salary%', 'Staff Salary', c.name) as category_name,
                IF(c.name LIKE '%Salary%', DATE_FORMAT(e.expense_date, 'Staff Salary Total (%M %Y)'), e.description) as description,
                SUM(e.amount) as amount
            FROM expenses e 
            LEFT JOIN expense_categories c ON e.category_id = c.id 
            WHERE (e.description LIKE ? OR c.name LIKE ?)
            GROUP BY 
                CASE 
                    WHEN c.name LIKE '%Salary%' THEN CONCAT('SALARY_GRP_', DATE_FORMAT(e.expense_date, '%Y-%m'))
                    ELSE e.id 
                END

            UNION ALL

            -- 2. FUEL LOGS
            SELECT 
                f.fill_date as expense_date,
                'Transport Fuel' as category_name,
                CONCAT('Fuel: ', IFNULL(b.license_plate, 'Unknown'), ' - ', IFNULL(f.station_name, 'Station')) as description,
                f.cost as amount
            FROM vehicle_fuel_logs f
            LEFT JOIN school_buses b ON f.vehicle_id = b.id
            WHERE (CONCAT('Fuel: ', IFNULL(b.license_plate, ''), ' - ', IFNULL(f.station_name, '')) LIKE ? OR 'Transport Fuel' LIKE ?)

            UNION ALL

            -- 3. MAINTENANCE LOGS
            SELECT 
                m.service_date as expense_date,
                'Vehicle Maintenance' as category_name,
                CONCAT('Service: ', IFNULL(b.license_plate, 'Unknown'), ' - ', m.service_type) as description,
                m.cost as amount
            FROM vehicle_maintenance m
            LEFT JOIN school_buses b ON m.vehicle_id = b.id
            WHERE (CONCAT('Service: ', IFNULL(b.license_plate, ''), ' - ', m.service_type) LIKE ? OR 'Vehicle Maintenance' LIKE ?)

        ) AS combined_data
        ORDER BY expense_date DESC";

// Prepare & Bind (6 parameters because of 3 sub-queries using search)
$stmt = $conn->prepare($sql);
$stmt->bind_param("ssssss", $search_param, $search_param, $search_param, $search_param, $search_param, $search_param);
$stmt->execute();
$result = $stmt->get_result();

// Calculate Total Filtered Amount
$total_shown = 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Expense Report</title>
    <link href="assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/vendor/fontawesome/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    
    <style>
        /* --- PREMIUM THEME OVERRIDES --- */
        :root { --primary: #ff4757; }
        
        /* Apply background to the content area only */
        .premium-bg {
            background-image: radial-gradient(at 100% 0%, hsla(350, 46%, 17%, 0.4) 0, transparent 50%), 
                              radial-gradient(at 0% 100%, hsla(225,39%,30%,0.4) 0, transparent 50%);
            border-radius: 15px;
            padding: 20px;
            min-height: 85vh;
        }

        .page-title { font-weight: 700; font-size: 1.8rem; background: linear-gradient(90deg, #fff, #ff6b81); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        
        .search-input { width: 300px; background: rgba(0,0,0,0.3); border: 1px solid rgba(255,255,255,0.1); border-radius: 50px; padding: 10px 20px; color: #fff; transition:0.3s;}
        .search-input:focus { border-color: var(--primary); outline: none; box-shadow: 0 0 10px rgba(255, 71, 87, 0.3); }

        .premium-table { width: 100%; border-collapse: separate; border-spacing: 0 12px; margin-top: 10px; }
        .premium-table thead th { color: #94a3b8; text-transform: uppercase; font-size: 0.75rem; padding: 0 15px 10px; border: none; }
        .premium-table tbody tr { background: rgba(30, 41, 59, 0.6); backdrop-filter: blur(10px); transition: 0.2s; }
        .premium-table tbody tr:hover { transform: translateY(-3px); background: rgba(30, 41, 59, 0.9); border: 1px solid var(--primary); }
        .premium-table td { padding: 15px; border-top: 1px solid rgba(255,255,255,0.05); border-bottom: 1px solid rgba(255,255,255,0.05); vertical-align: middle; }
        .premium-table td:first-child { border-radius: 12px 0 0 12px; }
        .premium-table td:last-child { border-radius: 0 12px 12px 0; }

        .date-box { 
            background: rgba(255,255,255,0.05); border-radius: 8px; padding: 5px 10px; text-align: center; width: 60px;
            border: 1px solid rgba(255,255,255,0.1);
        }
        .day { font-size: 1.2rem; font-weight: 700; display: block; line-height: 1; color: #fff; }
        .month { font-size: 0.65rem; text-transform: uppercase; color: #94a3b8; }

        .cat-badge {
            background: rgba(255,255,255,0.1); color: #fff; font-size: 0.75rem; padding: 4px 10px; border-radius: 6px; border: 1px solid rgba(255,255,255,0.1);
        }

        .amount-text { font-size: 1.1rem; font-weight: 700; color: #ff4757; text-shadow: 0 0 10px rgba(255, 71, 87, 0.2); }
    </style>
</head>
<body>

    <div class="wrapper">
        <?php include 'includes/sidebar.php'; ?>

        <div id="content">
            <?php include 'includes/header.php'; ?>
            
            <div class="container-fluid p-4">
                
                <div class="premium-bg">
                    
                    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
                        <div class="d-flex align-items-center gap-3">
                            <div>
                                <h2 class="page-title mb-0">Expense List</h2>
                                <p class="text-white-50 mb-0 small">Consolidated view of school expenditures</p>
                            </div>
                        </div>
                        
                        <div class="d-flex gap-2">
                            <form method="GET" class="d-flex">
                                <input type="text" name="search" class="search-input" placeholder="Search expenses..." value="<?php echo htmlspecialchars($search); ?>">
                            </form>
                            <a href="expenses.php" class="btn btn-outline-danger rounded-pill px-4 fw-bold">
                                <i class="fas fa-plus me-2"></i> New
                            </a>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="premium-table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Category</th>
                                    <th>Description</th>
                                    <th class="text-end">Amount</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if($result->num_rows > 0): ?>
                                    <?php while($row = $result->fetch_assoc()): 
                                        $total_shown += $row['amount'];
                                        
                                        // Dynamic Icon based on Category
                                        $icon_html = '<i class="fas fa-file-invoice-dollar me-2 text-white-50"></i>';
                                        if($row['category_name'] == 'Transport Fuel') $icon_html = '<i class="fas fa-gas-pump me-2 text-warning"></i>';
                                        if($row['category_name'] == 'Vehicle Maintenance') $icon_html = '<i class="fas fa-tools me-2 text-info"></i>';
                                        if($row['category_name'] == 'Staff Salary') $icon_html = '<i class="fas fa-money-bill-wave me-2 text-success"></i>';
                                    ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center gap-3">
                                                <div class="date-box">
                                                    <span class="day"><?php echo date('d', strtotime($row['expense_date'])); ?></span>
                                                    <span class="month"><?php echo date('M', strtotime($row['expense_date'])); ?></span>
                                                </div>
                                                <span class="text-white-50 small"><?php echo date('Y', strtotime($row['expense_date'])); ?></span>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="cat-badge"><?php echo htmlspecialchars($row['category_name']); ?></span>
                                        </td>
                                        <td>
                                            <span class="text-white"><?php echo $icon_html . htmlspecialchars($row['description']); ?></span>
                                        </td>
                                        <td class="text-end">
                                            <div class="amount-text">- <?php echo number_format($row['amount']); ?> Ks</div>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="4" class="text-center py-5 text-white-50">No expenses found matching your search.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <?php if($result->num_rows > 0): ?>
                    <div class="d-flex justify-content-end mt-4">
                        <div class="bg-dark p-3 rounded-4 border border-secondary d-flex align-items-center gap-3 shadow-lg">
                            <span class="text-white-50">Total Shown:</span>
                            <h4 class="mb-0 text-white fw-bold"><?php echo number_format($total_shown); ?> Ks</h4>
                        </div>
                    </div>
                    <?php endif; ?>

                </div>
            </div>
        </div>
    </div>

    <script src="assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById('sidebarCollapse').addEventListener('click', function () {
            document.getElementById('sidebar').classList.toggle('active');
        });
    </script>
</body>
</html>