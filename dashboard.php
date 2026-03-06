<?php
session_start();
include 'core/db.php';

// Login Check
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// --- 0. CHECK PERMISSIONS (ROLE & DESIGNATION) ---
$user_query = $conn->query("SELECT u.role, d.title as designation 
                            FROM users u 
                            LEFT JOIN designations d ON u.designation_id = d.id 
                            WHERE u.id = $user_id");
$user_data = $user_query->fetch_assoc();

$my_role = $user_data['role'];
$my_designation = $user_data['designation'];

// ငွေကြေးကြည့်ခွင့်ရှိမရှိ (Admin သို့မဟုတ် MD ဖြစ်မှရမည်)
$show_financials = ($my_role == 'admin' || $my_designation == 'Managing Director');


// --- 1. KEY METRICS (People) ---
$total_students = $conn->query("SELECT id FROM students WHERE status='active'")->num_rows;
$total_teachers = $conn->query("SELECT id FROM users WHERE role = 'teacher' AND status='active'")->num_rows;
$total_staff    = $conn->query("SELECT id FROM users WHERE (role = 'staff' OR role = 'driver') AND status='active'")->num_rows;


// --- 2. FINANCIAL SUMMARY (Restricted) ---
$total_income = 0; $total_expense = 0; $total_profit = 0;
$income_data = array_fill(0, 12, 0);
$expense_data = array_fill(0, 12, 0);
$profit_data = array_fill(0, 12, 0);
$selected_year = date('Y');

if ($show_financials) {
    // Total Stats
    $income_query = $conn->query("SELECT SUM(paid_amount) as total FROM invoices");
    $total_income = $income_query->fetch_assoc()['total'] ?? 0;

    $expense_query = $conn->query("SELECT SUM(amount) as total FROM expenses");
    $total_expense = ($expense_query) ? ($expense_query->fetch_assoc()['total'] ?? 0) : 0;

    $total_profit = $total_income - $total_expense;

    // Chart Data Logic
    $selected_year = isset($_GET['year']) ? intval($_GET['year']) : date('Y');
    $months = [1,2,3,4,5,6,7,8,9,10,11,12];
    $income_data = []; $expense_data = []; $profit_data = []; 

    foreach($months as $m) {
        // Income
        $inc_sql = "SELECT SUM(paid_amount) as total FROM invoices WHERE MONTH(created_at)='$m' AND YEAR(created_at)='$selected_year'";
        $inc_res = $conn->query($inc_sql)->fetch_assoc();
        $monthly_inc = $inc_res['total'] ?? 0;
        $income_data[] = $monthly_inc;

        // Expense
        $monthly_exp = 0;
        $exp_sql = "SELECT SUM(amount) as total FROM expenses WHERE MONTH(expense_date)='$m' AND YEAR(expense_date)='$selected_year'";
        $exp_res = $conn->query($exp_sql)->fetch_assoc();
        $monthly_exp = $exp_res['total'] ?? 0;
        $expense_data[] = $monthly_exp;

        // Profit
        $profit_data[] = $monthly_inc - $monthly_exp;
    }
}

// --- 3. ATTENDANCE STATS ---
$today = date('Y-m-d');
$att_present = $conn->query("SELECT COUNT(*) as c FROM attendance WHERE date='$today' AND status='present'")->fetch_assoc()['c'];
$att_late = $conn->query("SELECT COUNT(*) as c FROM attendance WHERE date='$today' AND status='late'")->fetch_assoc()['c'];
$att_absent = $conn->query("SELECT COUNT(*) as c FROM attendance WHERE date='$today' AND status='absent'")->fetch_assoc()['c'];
$att_total_marked = $att_present + $att_late + $att_absent;

// --- 4. PROBATION ALERT LOGIC ---
// Join Date + 3 Months = Probation End Date
// ၇ ရက်အလိုကနေ ရက်ကျော်သွားတဲ့အထိ (-30 to 7) ပြပေးမယ်
$probation_sql = "SELECT id, full_name, username, join_date, 
                  DATEDIFF(DATE_ADD(join_date, INTERVAL 3 MONTH), '$today') as days_left 
                  FROM users 
                  WHERE status='active' 
                  AND username LIKE 'PRO-%' 
                  HAVING days_left BETWEEN -30 AND 7 
                  ORDER BY days_left ASC";
$probation_result = $conn->query($probation_sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Executive Dashboard</title>
    
    <link href="assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/vendor/fontawesome/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        :root { --card-bg: rgba(30, 41, 59, 0.7); --border-color: rgba(255, 255, 255, 0.1); }
        .stat-card { background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 16px; padding: 20px; transition: 0.3s; display: block; backdrop-filter: blur(10px); height: 100%; position: relative; text-decoration: none; }
        .stat-card:hover { transform: translateY(-5px); box-shadow: 0 10px 20px rgba(0,0,0,0.3); border-color: rgba(255,255,255,0.2); }
        .icon-box { width: 50px; height: 50px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; color: #fff; margin-bottom: 15px; }
        
        /* Gradients */
        .bg-grad-students { background: linear-gradient(135deg, #3b82f6, #2563eb); }
        .bg-grad-teachers { background: linear-gradient(135deg, #f59e0b, #d97706); }
        .bg-grad-staff    { background: linear-gradient(135deg, #8b5cf6, #6d28d9); }
        .bg-grad-income   { background: linear-gradient(135deg, #10b981, #059669); }
        .bg-grad-expense  { background: linear-gradient(135deg, #ef4444, #dc2626); }
        .bg-grad-profit   { background: linear-gradient(135deg, #00d2d3, #0abde3); }

        .stat-value { font-size: 1.8rem; font-weight: 700; color: #fff; }
        .stat-label { color: #94a3b8; font-size: 0.9rem; font-weight: 500; }
        .chart-container { background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 16px; padding: 20px; backdrop-filter: blur(10px); height: 100%; }
        .shortcut-btn { background: rgba(255,255,255,0.05); border: 1px solid var(--border-color); color: #fff; transition: 0.3s; }
        .shortcut-btn:hover { background: rgba(255,255,255,0.1); color: #fff; transform: scale(1.02); }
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
                        <h3 class="fw-bold text-white mb-0">Management Dashboard</h3>
                        <p class="text-white-50 small mb-0">Overview & Financial Health</p>
                    </div>
                    <span class="badge bg-dark border border-secondary p-2">
                        <i class="far fa-clock me-1"></i> <?php echo date('d M Y'); ?>
                    </span>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <a href="list_students.php" class="stat-card">
                            <div class="icon-box bg-grad-students"><i class="fas fa-user-graduate"></i></div>
                            <div class="stat-value"><?php echo number_format($total_students); ?></div>
                            <div class="stat-label">Active Students</div>
                        </a>
                    </div>
                    <div class="col-md-4">
                        <a href="list_teachers.php" class="stat-card">
                            <div class="icon-box bg-grad-teachers"><i class="fas fa-chalkboard-teacher"></i></div>
                            <div class="stat-value"><?php echo number_format($total_teachers); ?></div>
                            <div class="stat-label">Active Teachers</div>
                        </a>
                    </div>
                    <div class="col-md-4">
                        <a href="users.php" class="stat-card">
                            <div class="icon-box bg-grad-staff"><i class="fas fa-id-badge"></i></div>
                            <div class="stat-value"><?php echo number_format($total_staff); ?></div>
                            <div class="stat-label">Support Staff & Drivers</div>
                        </a>
                    </div>
                </div>

                <?php if($probation_result->num_rows > 0): ?>
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="alert alert-warning border-0 shadow-lg" role="alert" style="background: rgba(245, 158, 11, 0.15); border: 1px solid rgba(245, 158, 11, 0.3); backdrop-filter: blur(5px);">
                            <div class="d-flex align-items-center mb-2">
                                <i class="fas fa-exclamation-circle fa-2x text-warning me-3"></i>
                                <div>
                                    <h5 class="alert-heading fw-bold text-white mb-0">Probation Ending Soon!</h5>
                                    <p class="mb-0 text-white-50">Staff members completing 3-month probation within 7 days.</p>
                                </div>
                                <a href="list_probation.php" class="btn btn-warning fw-bold ms-auto text-dark btn-sm">
                                    View Full List <i class="fas fa-arrow-right ms-1"></i>
                                </a>
                            </div>
                            <hr class="border-secondary">
                            <div class="d-flex flex-wrap gap-3">
                                <?php while($staff = $probation_result->fetch_assoc()): ?>
                                    <div class="bg-dark rounded p-2 border border-secondary d-flex align-items-center" style="min-width: 250px;">
                                        <div class="me-3">
                                            <div class="fw-bold text-white"><?php echo $staff['full_name']; ?></div>
                                            <div class="small text-warning"><?php echo $staff['username']; ?></div>
                                        </div>
                                        <div class="ms-auto text-end">
                                            <?php if($staff['days_left'] < 0): ?>
                                                <span class="badge bg-danger mb-1">Overdue</span>
                                            <?php else: ?>
                                                <span class="badge bg-info text-dark mb-1"><?php echo $staff['days_left']; ?> Days Left</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endwhile; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <?php if ($show_financials): ?>
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <a href="list_income.php" class="stat-card">
                            <div class="icon-box bg-grad-income"><i class="fas fa-wallet"></i></div>
                            <div class="stat-value"><?php echo number_format($total_income); ?> <small class="fs-6 text-white-50">Ks</small></div>
                            <div class="stat-label text-success">Total Income</div>
                        </a>
                    </div>
                    <div class="col-md-4">
                        <a href="list_expenses.php" class="stat-card">
                            <div class="icon-box bg-grad-expense"><i class="fas fa-file-invoice-dollar"></i></div>
                            <div class="stat-value"><?php echo number_format($total_expense); ?> <small class="fs-6 text-white-50">Ks</small></div>
                            <div class="stat-label text-danger">Total Expenses</div>
                        </a>
                    </div>
                    <div class="col-md-4">
                        <div class="stat-card" style="border-color: #00d2d3;">
                            <div class="icon-box bg-grad-profit"><i class="fas fa-chart-line"></i></div>
                            <div class="stat-value" style="color: #00d2d3;"><?php echo number_format($total_profit); ?> <small class="fs-6 text-white-50">Ks</small></div>
                            <div class="stat-label text-info">Net Profit</div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <div class="row g-3 mb-4">
                    <?php if ($show_financials): ?>
                    <div class="col-lg-8">
                        <div class="chart-container">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h5 class="text-white fw-bold"><i class="fas fa-chart-bar me-2 text-info"></i>Profit & Loss Overview</h5>
                                <select class="form-select form-select-sm bg-dark text-white border-secondary" style="width:auto;" onchange="window.location.href='dashboard.php?year='+this.value">
                                    <?php
                                        $curr_y = date('Y');
                                        for($y = $curr_y; $y >= $curr_y - 5; $y--) {
                                            $sel = ($y == $selected_year) ? 'selected' : '';
                                            echo "<option value='$y' $sel>$y</option>";
                                        }
                                    ?>
                                </select>
                            </div>
                            <canvas id="financeChart" height="130"></canvas>
                        </div>
                    </div>
                    <?php endif; ?>

                    <div class="<?php echo $show_financials ? 'col-lg-4' : 'col-lg-12'; ?>">
                        <div class="chart-container">
                            <h5 class="text-white fw-bold mb-3"><i class="fas fa-user-check me-2 text-warning"></i>Attendance Today</h5>
                            <div style="height: 200px; display:flex; justify-content:center;">
                                <?php if($att_total_marked > 0): ?>
                                    <canvas id="attendanceChart"></canvas>
                                <?php else: ?>
                                    <div class="text-center text-white-50 align-self-center">
                                        <i class="fas fa-bed fa-3x mb-2 opacity-50"></i><br>
                                        No attendance data yet.
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="mt-3 text-center small">
                                <span class="text-success me-2"><i class="fas fa-circle"></i> Present: <?php echo $att_present; ?></span>
                                <span class="text-warning me-2"><i class="fas fa-circle"></i> Late: <?php echo $att_late; ?></span>
                                <span class="text-danger"><i class="fas fa-circle"></i> Absent: <?php echo $att_absent; ?></span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-md-3">
                        <a href="student_add.php" class="btn shortcut-btn w-100 p-3 text-start rounded-3">
                            <i class="fas fa-user-plus fa-lg me-2 text-info"></i> Add New Student
                        </a>
                    </div>
                    
                    <?php if ($show_financials): ?>
                    <div class="col-md-3">
                        <a href="fees.php" class="btn shortcut-btn w-100 p-3 text-start rounded-3">
                            <i class="fas fa-receipt fa-lg me-2 text-success"></i> Collect Fees
                        </a>
                    </div>
                    <?php endif; ?>

                    <div class="col-md-3">
                        <a href="marketing.php" class="btn shortcut-btn w-100 p-3 text-start rounded-3">
                            <i class="fas fa-bullhorn fa-lg me-2 text-warning"></i> Post Announcement
                        </a>
                    </div>
                    <div class="col-md-3">
                        <a href="users.php" class="btn shortcut-btn w-100 p-3 text-start rounded-3">
                            <i class="fas fa-user-shield fa-lg me-2 text-danger"></i> Manage Users
                        </a>
                    </div>
                </div>

            </div>
            
            <?php include 'includes/footer.php'; ?>
        </div>
    </div>

    <script src="assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
    
    <script>
    document.getElementById('sidebarCollapse').addEventListener('click', function () {
        document.getElementById('sidebar').classList.toggle('active');
    });

    // --- 1. FINANCE CHART (Only Initialize if Element Exists) ---
    <?php if ($show_financials): ?>
    const financeCanvas = document.getElementById('financeChart');
    if (financeCanvas) {
        const ctxFinance = financeCanvas.getContext('2d');
        
        // Gradients
        let gradientIncome = ctxFinance.createLinearGradient(0, 0, 0, 400);
        gradientIncome.addColorStop(0, 'rgba(16, 185, 129, 0.4)'); 
        gradientIncome.addColorStop(1, 'rgba(16, 185, 129, 0.0)'); 

        let gradientExpense = ctxFinance.createLinearGradient(0, 0, 0, 400);
        gradientExpense.addColorStop(0, 'rgba(239, 68, 68, 0.4)'); 
        gradientExpense.addColorStop(1, 'rgba(239, 68, 68, 0.0)'); 

        new Chart(ctxFinance, {
            type: 'line',
            data: {
                labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
                datasets: [
                    {
                        label: 'Income', data: <?php echo json_encode($income_data); ?>,
                        backgroundColor: gradientIncome, borderColor: '#10b981',
                        borderWidth: 2, fill: true, tension: 0.4, pointRadius: 0
                    },
                    {
                        label: 'Expenses', data: <?php echo json_encode($expense_data); ?>,
                        backgroundColor: gradientExpense, borderColor: '#ef4444',
                        borderWidth: 2, fill: true, tension: 0.4, pointRadius: 0
                    },
                    {
                        label: 'Net Profit', data: <?php echo json_encode($profit_data); ?>,
                        borderColor: '#00d2d3', borderWidth: 2, borderDash: [5, 5], 
                        tension: 0.4, pointRadius: 0
                    }
                ]
            },
            options: {
                responsive: true,
                interaction: { mode: 'index', intersect: false },
                plugins: { legend: { labels: { color: '#cbd5e1' } } },
                scales: {
                    y: { grid: { color: 'rgba(255,255,255,0.05)' }, ticks: { color: '#94a3b8' } },
                    x: { grid: { display: false }, ticks: { color: '#94a3b8' } }
                }
            }
        });
    }
    <?php endif; ?>

    // --- 2. ATTENDANCE CHART ---
    <?php if($att_total_marked > 0): ?>
    const attCanvas = document.getElementById('attendanceChart');
    if (attCanvas) {
        new Chart(attCanvas.getContext('2d'), {
            type: 'doughnut',
            data: {
                labels: ['Present', 'Late', 'Absent'],
                datasets: [{
                    data: [<?php echo $att_present; ?>, <?php echo $att_late; ?>, <?php echo $att_absent; ?>],
                    backgroundColor: ['#10b981', '#f59e0b', '#ef4444'],
                    borderWidth: 0, hoverOffset: 4
                }]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: { legend: { display: false } }, cutout: '75%' 
            }
        });
    }
    <?php endif; ?>
    </script>
</body>
</html>