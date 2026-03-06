<?php
session_start();
include 'core/db.php';

// Login Check
if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit(); }

if (!isset($_GET['id'])) { header("Location: students.php"); exit(); }
$std_id = intval($_GET['id']);

// --- 1. FETCH STUDENT INFO ---
$sql = "SELECT s.*, c.class_name, c.section, b.route_name, b.bus_number 
        FROM students s 
        LEFT JOIN classes c ON s.class_id = c.id 
        LEFT JOIN school_buses b ON s.bus_id = b.id 
        WHERE s.id = $std_id";
$std = $conn->query($sql)->fetch_assoc();

if (!$std) { echo "<h3 class='text-white text-center mt-5'>Student not found.</h3>"; exit(); }

// --- 2. FETCH INVOICES & CALCULATE BALANCE ---
$inv_q = $conn->query("SELECT * FROM invoices WHERE student_id = $std_id ORDER BY created_at DESC, due_date ASC");

$grouped_invoices = [];
// Summary Variables
$financial_summary = ['total_paid' => 0, 'total_balance' => 0, 'pending_invoices' => 0];

if($inv_q->num_rows > 0) {
    while($row = $inv_q->fetch_assoc()) {
        // Grouping Key: "University Foundation (2026-2027)"
        $year = $row['academic_year'] ? $row['academic_year'] : 'Unknown Year';
        $cls_name = $row['class_name'] ? $row['class_name'] : 'General Fees';
        
        $key = $cls_name;
        if($year) {
            $key .= " <span class='badge bg-warning text-dark ms-2'>$year</span>";
        }
        
        $grouped_invoices[$key][] = $row;

        // *** CALCULATION LOGIC ***
        // Only sum up MMK for the overview (to keep it simple)
        if($row['currency'] == 'MMK') {
            $financial_summary['total_paid'] += $row['paid_amount'];
            
            // Calculate Remaining Balance for this invoice
            $balance = $row['amount'] - $row['paid_amount'];
            $financial_summary['total_balance'] += $balance;
        }
        
        if($row['status'] != 'paid') {
            $financial_summary['pending_invoices']++;
        }
    }
}

// --- 3. ATTENDANCE STATS ---
$att_q = $conn->query("SELECT status, COUNT(*) as count FROM attendance WHERE student_id = $std_id GROUP BY status");
$att_data = ['present' => 0, 'late' => 0, 'absent' => 0];
while($row = $att_q->fetch_assoc()) { $att_data[$row['status']] = $row['count']; }
$total_days = array_sum($att_data);
$att_percent = ($total_days > 0) ? round((($att_data['present'] + ($att_data['late'] * 0.5)) / $total_days) * 100) : 0;

$has_photo = (!empty($std['photo']) && file_exists($std['photo']));
$initials = strtoupper(mb_substr($std['full_name'], 0, 1));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($std['full_name']); ?> - Profile</title>
    <link href="assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/vendor/fontawesome/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <script src="assets/vendor/chartjs/chart.js"></script>
    
    <style>
        /* --- CSS STYLES --- */
        body { background-color: #0f172a; color: #fff; } 

        .form-glass {
            background: rgba(21, 46, 53, 0.95);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 4px 30px rgba(0,0,0,0.2);
        }
        
        /* Profile Image */
        .profile-img-box {
            width: 120px; height: 120px; border-radius: 50%; margin: 0 auto 15px;
            border: 4px solid #00d2d3; overflow: hidden; background: #1e293b;
            display: flex; align-items: center; justify-content: center;
        }
        .profile-img { width: 100%; height: 100%; object-fit: cover; }
        .profile-initials { font-size: 3rem; color: #fff; font-weight: bold; }

        /* Accordion Customization */
        .accordion-item { 
            background-color: transparent !important; 
            border: 1px solid rgba(255,255,255,0.1); 
            margin-bottom: 15px; 
            border-radius: 8px; 
            overflow: hidden; 
        }
        .accordion-button { 
            background-color: rgba(30, 41, 59, 0.9) !important; 
            color: #fff !important; 
            font-weight: bold; 
            box-shadow: none !important;
        }
        .accordion-button:not(.collapsed) { 
            background-color: rgba(0, 210, 211, 0.15) !important; 
            color: #00d2d3 !important; 
        }
        .accordion-button::after { filter: invert(1); }
        
        .accordion-body { 
            background-color: rgba(15, 23, 42, 0.8) !important; 
            color: #fff;
            padding: 0; 
        }
        .accordion-collapse { background-color: transparent !important; }

        /* Table */
        .table-custom { 
            --bs-table-bg: transparent; 
            margin-bottom: 0;
            color: #fff;
        }
        .table-custom th { 
            background: rgba(0,0,0,0.3) !important; 
            color: #94a3b8; 
            font-size: 0.8rem; 
            text-transform: uppercase; 
            border: none; 
            padding: 12px 20px; 
        }
        .table-custom td { 
            border-bottom: 1px dashed rgba(255,255,255,0.1); 
            padding: 15px 20px; 
            color: #e2e8f0; 
            vertical-align: middle; 
        }
        .table-custom tr:hover td { background-color: rgba(255,255,255,0.05); }
        .table-custom tr:last-child td { border-bottom: none; }

        .info-row { display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid rgba(255,255,255,0.05); font-size: 0.9rem; }
        .info-label { color: #94a3b8; }
        .info-val { color: #fff; font-weight: 500; text-align: right; }
    </style>
</head>
<body>

    <div class="wrapper">
        <?php include 'includes/sidebar.php'; ?>

        <div id="content">
            <?php include 'includes/header.php'; ?>

            <div class="container-fluid p-4">
                
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div class="d-flex align-items-center gap-3">
                        <a href="students.php" class="btn btn-outline-light btn-sm rounded-pill"><i class="fas fa-arrow-left"></i> Back</a>
                        <h3 class="mb-0 fw-bold text-white">Student Profile</h3>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="student_edit.php?id=<?php echo $std_id; ?>" class="btn btn-outline-warning btn-sm fw-bold">
                            <i class="fas fa-edit me-1"></i> Edit
                        </a>
                    </div>
                </div>

                <div class="row">
                    <div class="col-lg-4 mb-4">
                        <div class="form-glass text-center h-100">
                            <div class="profile-img-box">
                                <?php if($has_photo): ?>
                                    <img src="<?php echo $std['photo']; ?>" class="profile-img">
                                <?php else: ?>
                                    <span class="profile-initials"><?php echo $initials; ?></span>
                                <?php endif; ?>
                            </div>
                            
                            <h4 class="fw-bold text-white mb-1"><?php echo htmlspecialchars($std['full_name']); ?></h4>
                            <p class="text-info mb-3"><?php echo $std['admission_no']; ?></p>
                            
                            <span class="badge bg-<?php echo ($std['status']=='active')?'success':'danger'; ?> mb-4 px-3 py-2">
                                <?php echo ucfirst($std['status']); ?>
                            </span>

                            <div class="text-start mb-4">
                                <div class="info-row"><span class="info-label">Class</span><span class="info-val"><?php echo $std['class_name']; ?></span></div>
                                <div class="info-row"><span class="info-label">Section</span><span class="info-val"><?php echo $std['section']; ?></span></div>
                                <div class="info-row"><span class="info-label">Join Date</span><span class="info-val"><?php echo date('d M Y', strtotime($std['join_date'])); ?></span></div>
                                <div class="info-row"><span class="info-label">Gender</span><span class="info-val"><?php echo $std['gender']; ?></span></div>
                                <div class="info-row"><span class="info-label">DOB</span><span class="info-val"><?php echo $std['dob']; ?></span></div>
                            </div>

                            <h6 class="text-white border-bottom border-secondary pb-2 mb-3 text-start">Guardian Info</h6>
                            <div class="text-start mb-4">
                                <div class="info-row"><span class="info-label">Name</span><span class="info-val"><?php echo $std['parent_name']; ?></span></div>
                                <div class="info-row"><span class="info-label">Phone</span><span class="info-val"><?php echo $std['parent_phone']; ?></span></div>
                            </div>

                            <div class="d-grid gap-2">
                                <a href="print_id_card.php?id=<?php echo $std_id; ?>" target="_blank" class="btn btn-primary btn-sm rounded-pill">Generate ID Card</a>
                                <a href="print_admission.php?id=<?php echo $std_id; ?>" target="_blank" class="btn btn-outline-light btn-sm rounded-pill">Admission Form</a>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-8">
                        
                        <div class="row mb-4">
                            <div class="col-md-8">
                                <div class="form-glass d-flex align-items-center justify-content-between h-100">
                                    <div>
                                        <h5 class="text-white fw-bold mb-1">Fee Status Overview</h5>
                                        <div class="text-white-50 small mt-2">
                                            <div class="d-flex justify-content-between gap-4">
                                                <span>Total Paid:</span>
                                                <span class="text-success fw-bold"><?php echo number_format($financial_summary['total_paid']); ?> Ks</span>
                                            </div>
                                            
                                            <div class="d-flex justify-content-between gap-4 mt-1">
                                                <span>Balance Due:</span>
                                                <span class="text-danger fw-bold"><?php echo number_format($financial_summary['total_balance']); ?> Ks</span>
                                            </div>

                                            <div class="d-flex justify-content-between gap-4 mt-1">
                                                <span>Pending Inv:</span>
                                                <span class="text-warning fw-bold"><?php echo $financial_summary['pending_invoices']; ?></span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="text-end border-start border-secondary ps-4">
                                        <h2 class="text-white mb-0 fw-bold"><?php echo $att_percent; ?>%</h2>
                                        <small class="text-white-50">Attendance</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-glass h-100 d-flex flex-column justify-content-center text-center">
                                    <h6 class="text-white-50">Current Plan</h6>
                                    <h4 class="text-info fw-bold"><?php echo ucfirst($std['payment_plan']); ?></h4>
                                </div>
                            </div>
                        </div>

                        <div class="form-glass p-0 overflow-hidden">
                            <div class="p-3 border-bottom border-secondary bg-dark bg-opacity-50">
                                <h5 class="mb-0 fw-bold text-white"><i class="fas fa-history me-2 text-warning"></i> Payment History</h5>
                            </div>
                            
                            <div class="accordion accordion-flush" id="invAccordion">
                                <?php 
                                if (!empty($grouped_invoices)): 
                                    $i = 0;
                                    foreach($grouped_invoices as $group_title => $invoices): 
                                        $i++;
                                        $show = ($i == 1) ? 'show' : ''; // Open first group
                                ?>
                                <div class="accordion-item">
                                    <h2 class="accordion-header">
                                        <button class="accordion-button <?php echo ($i!=1)?'collapsed':''; ?>" type="button" data-bs-toggle="collapse" data-bs-target="#flush<?php echo $i; ?>">
                                            <?php echo $group_title; ?>
                                        </button>
                                    </h2>
                                    <div id="flush<?php echo $i; ?>" class="accordion-collapse collapse <?php echo $show; ?>" data-bs-parent="#invAccordion">
                                        <div class="accordion-body">
                                            <div class="table-responsive">
                                                <table class="table table-custom mb-0">
                                                    <thead>
                                                        <tr>
                                                            <th>Due Date</th>
                                                            <th>Description</th>
                                                            <th>Amount</th>
                                                            <th>Paid</th>
                                                            <th>Status</th>
                                                            <th class="text-end">Action</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <?php foreach($invoices as $inv): 
                                                            $balance = $inv['amount'] - $inv['paid_amount'];
                                                            $is_paid = ($inv['status'] == 'paid');
                                                            
                                                            // Badge Logic
                                                            if ($is_paid) $badge = '<span class="badge bg-success">Paid</span>';
                                                            elseif ($inv['status'] == 'partial') $badge = '<span class="badge bg-warning text-dark">Partial</span>';
                                                            elseif ($inv['due_date'] < date('Y-m-d')) $badge = '<span class="badge bg-danger">Overdue</span>';
                                                            else $badge = '<span class="badge bg-secondary">Unpaid</span>';
                                                        ?>
                                                        <tr>
                                                            <td>
                                                                <span class="text-white fw-bold"><?php echo date('M Y', strtotime($inv['due_date'])); ?></span><br>
                                                                <small class="text-white-50"><?php echo date('d/m', strtotime($inv['due_date'])); ?></small>
                                                            </td>
                                                            <td><?php echo $inv['description']; ?></td>
                                                            <td class="fw-bold text-info">
                                                                <?php echo number_format($inv['amount']); ?> <span class="small"><?php echo $inv['currency']; ?></span>
                                                            </td>
                                                            <td>
                                                                <?php if($inv['paid_amount'] > 0): ?>
                                                                    <span class="text-success"><?php echo number_format($inv['paid_amount']); ?></span>
                                                                    <?php if($balance > 0): ?>
                                                                        <br><small class="text-danger">Bal: <?php echo number_format($balance); ?></small>
                                                                    <?php endif; ?>
                                                                <?php else: ?>
                                                                    -
                                                                <?php endif; ?>
                                                            </td>
                                                            <td><?php echo $badge; ?></td>
                                                            <td class="text-end">
                                                                <?php if($is_paid): ?>
                                                                    <a href="print_receipt.php?invoice_id=<?php echo $inv['id']; ?>" target="_blank" class="btn btn-sm btn-outline-light rounded-pill px-3">
                                                                        <i class="fas fa-print"></i> Receipt
                                                                    </a>
                                                                <?php else: ?>
                                                                    <a href="payment_collect.php?invoice_id=<?php echo $inv['id']; ?>" class="btn btn-sm btn-info fw-bold rounded-pill px-3">
                                                                        <i class="fas fa-money-bill-wave me-1"></i> Pay
                                                                    </a>
                                                                <?php endif; ?>
                                                            </td>
                                                        </tr>
                                                        <?php endforeach; ?>
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; else: ?>
                                    <div class="p-4 text-center text-white-50">No invoice history found.</div>
                                <?php endif; ?>
                            </div>
                        </div>

                    </div>
                </div>

            </div>
            <?php include 'includes/footer.php'; ?>
        </div>
    </div>

    <script src="assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
    <script>
        // Sidebar Toggle
        const sidebarCollapse = document.getElementById('sidebarCollapse');
        if(sidebarCollapse){
            sidebarCollapse.addEventListener('click', function () {
                document.getElementById('sidebar').classList.toggle('active');
            });
        }
    </script>
</body>
</html>