<?php
session_start();
include 'core/db.php';

// Access Control
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] != 'admin' && $_SESSION['role'] != 'hr' && $_SESSION['role'] != 'finance')) {
    header("Location: index.php"); exit();
}

// Configuration
$current_month = date('m');
$current_year = date('Y');
$month_label = date('F Y');

// Get System Settings (Logo/Name)
$setting = $conn->query("SELECT * FROM settings WHERE id=1")->fetch_assoc();

// Fetch All Active Staff
$staffs = $conn->query("SELECT u.*, d.name as dept_name 
                        FROM users u 
                        LEFT JOIN departments d ON u.department_id = d.id 
                        WHERE u.role != 'student' AND u.role != 'parent' AND u.status = 'active' 
                        ORDER BY u.department_id ASC, u.full_name ASC");

$grand_total = 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Payroll Report - <?php echo $month_label; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: #525659; /* Grey background for viewer */
            padding: 30px;
            font-family: 'Times New Roman', serif;
        }
        .paper {
            background: #fff;
            width: 210mm; /* A4 Width */
            min-height: 297mm; /* A4 Height */
            margin: 0 auto;
            padding: 15mm 20mm;
            box-shadow: 0 0 15px rgba(0,0,0,0.5);
            position: relative;
            display: flex;
            flex-direction: column;
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #000;
            padding-bottom: 10px;
            margin-bottom: 20px;
        }
        .logo { width: 70px; height: 70px; object-fit: contain; margin-bottom: 5px; }
        
        .report-title {
            text-align: center;
            text-transform: uppercase;
            font-weight: bold;
            font-size: 1.2rem;
            margin-bottom: 5px;
            text-decoration: underline;
        }
        
        /* Table Styling */
        .table-custom { font-size: 0.85rem; border-color: #000 !important; }
        .table-custom th { background-color: #f0f0f0 !important; text-transform: uppercase; font-weight: bold; border: 1px solid #000; }
        .table-custom td { border: 1px solid #000; vertical-align: middle; padding: 5px 8px; }
        
        /* Footer & Signatures */
        .footer-section {
            margin-top: auto; /* Push to bottom */
            padding-top: 20px;
        }
        
        .signature-section {
            margin-top: 50px;
            display: flex;
            justify-content: space-between;
            page-break-inside: avoid;
        }
        .sign-box {
            width: 200px;
            text-align: center;
        }
        .sign-line {
            border-top: 1px solid #000;
            margin-top: 60px; /* More space for signature */
            padding-top: 10px;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 0.9rem;
        }

        /* Print Controls */
        @media print {
            body { background: #fff; padding: 0; }
            .paper { width: 100%; box-shadow: none; margin: 0; padding: 0; min-height: auto; }
            .no-print { display: none !important; }
            .table-custom th { background-color: #f0f0f0 !important; -webkit-print-color-adjust: exact; }
        }
    </style>
</head>
<body>

    <div class="text-center mb-4 no-print">
        <button onclick="window.print()" class="btn btn-primary fw-bold px-4 shadow">
            🖨️ Print Report for MD Approval
        </button>
        <button onclick="window.close()" class="btn btn-secondary px-4 ms-2">
            Close
        </button>
    </div>

    <div class="paper">
        
        <div class="header">
            <?php if(!empty($setting['school_logo'])): ?>
                <img src="<?php echo $setting['school_logo']; ?>" class="logo"><br>
            <?php endif; ?>
            <span style="font-size: 1.5rem; font-weight: bold; text-transform: uppercase;">
                <?php echo $setting['school_name'] ?? 'SCHOOL ERP'; ?>
            </span><br>
            <span style="font-size: 0.9rem;"><?php echo $setting['school_address']; ?></span>
        </div>

        <div class="report-title">Monthly Salary Disbursement Request</div>
        <div class="text-center fw-bold mb-4">Period: <?php echo $month_label; ?></div>

        <table class="table table-custom table-bordered">
            <thead>
                <tr>
                    <th width="5%" class="text-center">No</th>
                    <th width="25%">Employee Name</th>
                    <th width="15%">Dept / Role</th>
                    <th width="10%">Type</th>
                    <th width="15%" class="text-end">Basic Rate</th>
                    <th width="12%" class="text-center">Attendance</th>
                    <th width="18%" class="text-end">Net Payable</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $no = 1;
                if ($staffs->num_rows > 0):
                    while($s = $staffs->fetch_assoc()): 
                        // --- CALCULATION LOGIC ---
                        $sid = $s['id'];
                        $rate = $s['pay_rate']; // Ensure this column exists in DB or use basic_salary
                        $basis = $s['pay_basis'];
                        
                        // Count Attendance
                        $att_q = $conn->query("SELECT status FROM staff_attendance WHERE user_id=$sid AND MONTH(date)='$current_month' AND YEAR(date)='$current_year'");
                        $absent = 0; 
                        $present = 0; 
                        $late = 0;

                        while($row = $att_q->fetch_assoc()){
                            if($row['status'] == 'Absent') $absent++;
                            if($row['status'] == 'Present') $present++;
                            if($row['status'] == 'Late') { $late++; $present++; } 
                        }

                        // Calculate Net Salary (Simplified Estimate for Report)
                        $net_salary = 0;
                        $remark = "";

                        // Basic Salary fallback logic
                        $base_salary = ($rate > 0) ? $rate : $s['basic_salary'];

                        if ($basis == 'Monthly') {
                            $daily_deduct = $base_salary / 30;
                            $deduction_amount = $absent * $daily_deduct;
                            $net_salary = $base_salary - $deduction_amount;
                            $remark = ($absent > 0) ? "-{$absent} Days" : "Full";
                        } else {
                            $net_salary = $present * $base_salary;
                            $remark = "{$present} Days";
                        }

                        $grand_total += $net_salary;
                ?>
                <tr>
                    <td class="text-center"><?php echo $no++; ?></td>
                    <td>
                        <b><?php echo $s['full_name']; ?></b><br>
                        <span style="font-size:0.75rem; color:#555;"><?php echo $s['username']; ?></span>
                    </td>
                    <td>
                        <?php echo $s['dept_name']; ?><br>
                        <span style="font-size:0.75rem;"><?php echo ucfirst($s['role']); ?></span>
                    </td>
                    <td><?php echo $basis; ?></td>
                    <td class="text-end"><?php echo number_format($base_salary); ?></td>
                    <td class="text-center">
                        <?php echo $remark; ?>
                    </td>
                    <td class="text-end fw-bold">
                        <?php echo number_format(round($net_salary)); ?>
                    </td>
                </tr>
                <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="7" class="text-center p-3">No staff data available.</td></tr>
                <?php endif; ?>
            </tbody>
            <tfoot>
                <tr style="background-color: #e9ecef;">
                    <td colspan="6" class="text-end text-uppercase fw-bold pt-2 pb-2">Total Amount Requested:</td>
                    <td class="text-end fw-bold text-decoration-underline pt-2 pb-2" style="font-size: 1.1rem;">
                        <?php echo number_format(round($grand_total)); ?> MMK
                    </td>
                </tr>
            </tfoot>
        </table>

        <div class="mt-3 text-muted" style="font-size: 0.8rem; font-style: italic;">
            * This report is a calculated estimate based on attendance records. Final payment may include manual adjustments for bonuses or fines.
        </div>

        <div class="footer-section">
            <p style="margin-bottom: 0; font-weight: bold;">Approval Request:</p>
            <p style="margin-top: 0; font-size: 0.9rem;">
                We hereby request approval to disburse the salaries for the month of <b><?php echo $month_label; ?></b> as detailed above.
            </p>

            <div class="signature-section">
                <div class="sign-box">
                    <br>
                    <div class="sign-line">Prepared By (HR Dept)</div>
                    <div style="font-size: 0.8rem; margin-top: 5px;">Date: .......................</div>
                </div>
                
                <div class="sign-box">
                    <br>
                    <div class="sign-line">Verified By (Finance)</div>
                    <div style="font-size: 0.8rem; margin-top: 5px;">Date: .......................</div>
                </div>

                <div class="sign-box">
                    <br>
                    <div class="sign-line">Approved By (Managing Director)</div>
                    <div style="font-size: 0.8rem; margin-top: 5px;">Date: .......................</div>
                </div>
            </div>
        </div>

    </div>

</body>
</html>