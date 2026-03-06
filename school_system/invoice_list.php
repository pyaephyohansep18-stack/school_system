<?php
session_start();
include 'core/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: index.php"); exit();
}
$page = 'invoice_list';

// --- TAB SETTINGS ---
$current_tab = isset($_GET['tab']) ? $_GET['tab'] : 'installment';

// --- SEARCH & FILTER ---
$search = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';

// --- HELPER FUNCTION ---
function getStudentsByClass($conn, $class_id, $tab, $search) {
    $today = date('Y-m-d');
    
    // Base Query: Calculate summary from invoices directly
    $sql = "SELECT s.*, c.class_name, 
            (SELECT COUNT(*) FROM invoices i WHERE i.student_id = s.id AND i.status != 'paid') as remaining_count,
            (SELECT MIN(due_date) FROM invoices i WHERE i.student_id = s.id AND i.status != 'paid') as next_due_date,
            (SELECT SUM(amount) FROM invoices i WHERE i.student_id = s.id) as total_bill,
            (SELECT SUM(paid_amount) FROM invoices i WHERE i.student_id = s.id) as total_paid
            FROM students s 
            LEFT JOIN classes c ON s.class_id = c.id 
            WHERE s.class_id = '$class_id'";

    // Filter by Tab Logic
    if ($tab == 'installment') {
        $sql .= " AND s.payment_plan = 'installment'";
    } elseif ($tab == 'full') {
        $sql .= " AND s.payment_plan = 'full'";
    } elseif ($tab == 'overdue') {
        // Show students who have ANY overdue invoice
        $sql .= " AND EXISTS (SELECT 1 FROM invoices i WHERE i.student_id = s.id AND i.due_date < '$today' AND i.status != 'paid')";
    }

    // Filter by Search
    if ($search) {
        $sql .= " AND (s.full_name LIKE '%$search%' OR s.admission_no LIKE '%$search%')";
    }

    $sql .= " ORDER BY s.full_name ASC";

    return $conn->query($sql);
}

$classes_q = $conn->query("SELECT * FROM classes ORDER BY class_name ASC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Invoice Management</title>
    <link href="assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/vendor/fontawesome/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <style>
        /* --- CSS FIXES --- */
        body { background-color: #0f172a; color: #fff; } 
        
        .card-dark { background: rgba(21, 46, 53, 0.9); border: 1px solid rgba(255,255,255,0.1); border-radius: 12px; }
        
        /* Tabs Styling */
        .nav-tabs .nav-link { color: #94a3b8; border: none; font-weight: bold; padding: 12px 20px; transition: 0.3s; }
        .nav-tabs .nav-link:hover { color: #fff; }
        .nav-tabs .nav-link.active { background: transparent; color: #00d2d3; border-bottom: 3px solid #00d2d3; }
        
        /* Accordion Styling */
        .accordion-item { 
            background: transparent; 
            border: 1px solid rgba(255,255,255,0.1); 
            margin-bottom: 10px; 
            border-radius: 8px; 
            overflow: hidden; 
        }
        
        .accordion-button { 
            background: rgba(30, 41, 59, 0.8); 
            color: #fff; 
            font-weight: bold; 
            box-shadow: none !important;
        }
        
        .accordion-button:not(.collapsed) { 
            background: rgba(0, 210, 211, 0.15); 
            color: #00d2d3; 
        }
        
        .accordion-button::after { filter: invert(1); } 

        .accordion-body {
            background-color: rgba(15, 23, 42, 0.6); 
            color: #fff;
            padding: 0; 
        }

        /* Table Styling */
        .table-inner { 
            margin-bottom: 0; 
            color: #fff; 
            --bs-table-bg: transparent; 
        }
        .table-inner th { 
            background: rgba(0,0,0,0.4); 
            color: #94a3b8; 
            font-size: 0.8rem; 
            text-transform: uppercase;
            padding: 12px 15px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        .table-inner td { 
            vertical-align: middle; 
            font-size: 0.9rem; 
            padding: 12px 15px;
            border-bottom: 1px solid rgba(255,255,255,0.05);
            color: #e2e8f0;
        }
        .table-inner tr:last-child td { border-bottom: none; }
    </style>
</head>
<body>
    <div class="wrapper">
        <?php include 'includes/sidebar.php'; ?>
        <div id="content">
            <?php include 'includes/header.php'; ?>
            
            <div class="container-fluid p-4">
                
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h3 class="fw-bold text-white"><i class="fas fa-file-invoice-dollar me-2 text-warning"></i> Fee Management</h3>
                    
                    <form method="GET" class="d-flex">
                        <input type="hidden" name="tab" value="<?php echo $current_tab; ?>">
                        <div class="input-group">
                            <input type="text" name="search" class="form-control bg-dark text-white border-secondary" placeholder="Search Student..." value="<?php echo htmlspecialchars($search); ?>">
                            <button class="btn btn-secondary"><i class="fas fa-search"></i></button>
                        </div>
                    </form>
                </div>

                <ul class="nav nav-tabs mb-4 border-bottom-0">
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($current_tab == 'installment') ? 'active' : ''; ?>" href="?tab=installment">
                            <i class="fas fa-clock me-2"></i> Installment Plan
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($current_tab == 'full') ? 'active' : ''; ?>" href="?tab=full">
                            <i class="fas fa-check-circle me-2"></i> Full Payment
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($current_tab == 'overdue') ? 'active text-danger' : 'text-danger'; ?>" href="?tab=overdue">
                            <i class="fas fa-exclamation-circle me-2"></i> Overdue List
                        </a>
                    </li>
                </ul>

                <div class="accordion" id="classAccordion">
                    <?php 
                    if($classes_q->num_rows > 0):
                        while($cls = $classes_q->fetch_assoc()):
                            $students = getStudentsByClass($conn, $cls['id'], $current_tab, $search);
                            $std_count = $students->num_rows;
                            
                            if($std_count > 0):
                    ?>
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse<?php echo $cls['id']; ?>">
                                <?php echo $cls['class_name']; ?> 
                                <span class="badge bg-info text-dark ms-3 rounded-pill"><?php echo $std_count; ?> Students</span>
                            </button>
                        </h2>
                        <div id="collapse<?php echo $cls['id']; ?>" class="accordion-collapse collapse" data-bs-parent="#classAccordion">
                            <div class="accordion-body">
                                <div class="table-responsive">
                                    <table class="table table-inner align-middle">
                                        <thead>
                                            <tr>
                                                <th>Student Name</th>
                                                <th>Total Fee</th>
                                                <th>Paid</th>
                                                <th>Balance</th>
                                                
                                                <?php if($current_tab != 'full'): ?>
                                                <th class="text-center">Remaining Invoices</th>
                                                <th>Next Due Date</th>
                                                <?php endif; ?>
                                                
                                                <th class="text-end">Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php while($std = $students->fetch_assoc()): 
                                                // Calculations
                                                $total_bill = $std['total_bill'] ? $std['total_bill'] : 0;
                                                $total_paid = $std['total_paid'] ? $std['total_paid'] : 0;
                                                $balance = $total_bill - $total_paid;
                                                
                                                $next_date_str = $std['next_due_date'];
                                                $is_completed = ($std['remaining_count'] == 0 && $balance <= 0);
                                                
                                                // Date Display Logic
                                                $date_display = '<span class="text-success"><i class="fas fa-check"></i> Completed</span>';
                                                $date_class = '';
                                                
                                                if (!$is_completed && $next_date_str) {
                                                    $due_dt = strtotime($next_date_str);
                                                    $today_dt = strtotime(date('Y-m-d'));
                                                    
                                                    if ($due_dt < $today_dt) {
                                                        $date_display = '<i class="fas fa-exclamation-triangle me-1"></i> ' . date('d M, Y', $due_dt);
                                                        $date_class = 'text-danger fw-bold';
                                                    } else {
                                                        $date_display = date('d M, Y', $due_dt);
                                                        $date_class = 'text-info';
                                                    }
                                                }
                                            ?>
                                            <tr>
                                                <td>
                                                    <div class="fw-bold text-white"><?php echo $std['full_name']; ?></div>
                                                    <small class="text-white-50"><?php echo $std['admission_no']; ?></small>
                                                </td>
                                                <td><?php echo number_format($total_bill); ?></td>
                                                <td class="text-success"><?php echo number_format($total_paid); ?></td>
                                                <td class="text-warning fw-bold"><?php echo number_format($balance); ?></td>
                                                
                                                <?php if($current_tab != 'full'): ?>
                                                <td class="text-center">
                                                    <?php if($std['remaining_count'] > 0): ?>
                                                        <span class="badge bg-dark border border-secondary"><?php echo $std['remaining_count']; ?></span>
                                                    <?php else: ?>
                                                        <i class="fas fa-check-circle text-success"></i>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="<?php echo $date_class; ?>">
                                                    <?php echo $date_display; ?>
                                                </td>
                                                <?php endif; ?>

                                                <td class="text-end">
                                                    <a href="student_profile.php?id=<?php echo $std['id']; ?>" class="btn btn-sm btn-info fw-bold rounded-pill px-3">
                                                        <i class="fas fa-eye me-1"></i> View
                                                    </a>
                                                </td>
                                            </tr>
                                            <?php endwhile; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php 
                            endif; 
                        endwhile; 
                    else:
                    ?>
                        <div class="text-center text-white-50 mt-5">No classes found.</div>
                    <?php endif; ?>
                </div>

            </div>
        </div>
    </div>

    <script src="assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
    <script>
        const sidebarCollapse = document.getElementById('sidebarCollapse');
        if(sidebarCollapse){
            sidebarCollapse.addEventListener('click', function () {
                document.getElementById('sidebar').classList.toggle('active');
            });
        }
    </script>
</body>
</html>