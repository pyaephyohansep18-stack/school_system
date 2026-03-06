<?php
session_start();
include 'core/db.php';

if (!isset($_SESSION['user_id'])) { exit(); }

if (!isset($_GET['id'])) { die("Invalid Request"); }
$pay_id = $_GET['id'];

// Fetch Payment Details
$sql = "SELECT p.*, u.full_name, u.role, u.designation, d.name as dept_name 
        FROM payroll p 
        JOIN users u ON p.user_id = u.id 
        LEFT JOIN departments d ON u.department_id = d.id
        WHERE p.id = $pay_id";
$res = $conn->query($sql);

if($res->num_rows == 0) { die("Record not found"); }
$data = $res->fetch_assoc();

// Fetch System Info
$sys = $conn->query("SELECT * FROM settings WHERE id=1")->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Payslip - <?php echo $data['full_name']; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #e0e0e0; font-family: 'Arial', sans-serif; }
        .payslip-card {
            max-width: 800px; margin: 30px auto; background: #fff; padding: 0;
            box-shadow: 0 0 20px rgba(0,0,0,0.1); border: 1px solid #ccc;
        }
        .header-bg { background: #152e35; color: #fff; padding: 20px; }
        .watermark {
            position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%) rotate(-30deg);
            font-size: 5rem; color: rgba(0,0,0,0.05); font-weight: bold; pointer-events: none;
        }
        .table-clean th { width: 50%; color: #666; font-weight: 500; }
        .table-clean td { font-weight: bold; text-align: right; }
        
        @media print {
            body { background: #fff; }
            .payslip-card { box-shadow: none; border: 1px solid #000; margin: 0; width: 100%; }
            .no-print { display: none !important; }
            .header-bg { background: #eee !important; color: #000 !important; border-bottom: 2px solid #000; -webkit-print-color-adjust: exact; }
        }
    </style>
</head>
<body>

    <div class="container text-center mt-3 no-print">
        <button onclick="window.print()" class="btn btn-primary fw-bold">🖨️ Print Payslip</button>
        <button onclick="window.close()" class="btn btn-dark">Close</button>
    </div>

    <div class="payslip-card position-relative">
        <div class="watermark">PAID</div>

        <div class="header-bg d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center gap-3">
                <?php if(!empty($sys['school_logo'])): ?>
                    <img src="<?php echo $sys['school_logo']; ?>" style="width: 60px; height: 60px; background:#fff; border-radius:50%; padding:2px;">
                <?php endif; ?>
                <div>
                    <h4 class="m-0 fw-bold"><?php echo $sys['school_name']; ?></h4>
                    <small style="opacity:0.8;">Payslip for <?php echo $data['month_year']; ?></small>
                </div>
            </div>
            <div class="text-end">
                <h5 class="m-0">PAYSLIP #<?php echo str_pad($data['id'], 5, '0', STR_PAD_LEFT); ?></h5>
                <small><?php echo date('d M, Y', strtotime($data['payment_date'])); ?></small>
            </div>
        </div>

        <div class="p-4">
            <div class="row mb-4 border-bottom pb-3">
                <div class="col-6">
                    <small class="text-muted">EMPLOYEE NAME</small>
                    <h5 class="fw-bold text-uppercase"><?php echo $data['full_name']; ?></h5>
                    <small class="text-muted">Designation: <?php echo $data['designation']; ?></small>
                </div>
                <div class="col-6 text-end">
                    <small class="text-muted">DEPARTMENT</small>
                    <h5 class="fw-bold"><?php echo $data['dept_name'] ?? 'General'; ?></h5>
                    <small class="text-muted">Role: <?php echo ucfirst($data['role']); ?></small>
                </div>
            </div>

            <div class="row">
                <div class="col-6 border-end">
                    <h6 class="fw-bold text-success mb-3">EARNINGS</h6>
                    <table class="table table-borderless table-clean table-sm">
                        <tr>
                            <th>Basic Salary</th>
                            <td><?php echo number_format($data['basic_salary']); ?></td>
                        </tr>
                        <tr>
                            <th>Bonus / Allowance</th>
                            <td><?php echo number_format($data['bonus']); ?></td>
                        </tr>
                        <tr><td><br></td><td></td></tr>
                        <tr class="border-top">
                            <th>Total Earnings</th>
                            <td><?php echo number_format($data['basic_salary'] + $data['bonus']); ?></td>
                        </tr>
                    </table>
                </div>
                <div class="col-6">
                    <h6 class="fw-bold text-danger mb-3">DEDUCTIONS</h6>
                    <table class="table table-borderless table-clean table-sm">
                        <tr>
                            <th>Late / Absent Fines</th>
                            <td><?php echo number_format($data['deductions']); ?></td>
                        </tr>
                        <tr>
                            <th>Tax</th>
                            <td>0</td>
                        </tr>
                        <tr><td><br></td><td></td></tr>
                        <tr class="border-top">
                            <th>Total Deductions</th>
                            <td><?php echo number_format($data['deductions']); ?></td>
                        </tr>
                    </table>
                </div>
            </div>

            <div class="alert alert-success mt-3 d-flex justify-content-between align-items-center" style="background-color: #e8f5e9; border: 1px solid #c8e6c9;">
                <span class="fw-bold text-success">NET PAYABLE AMOUNT</span>
                <h3 class="m-0 fw-bold text-success"><?php echo number_format($data['net_salary']); ?> <small class="fs-6">MMK</small></h3>
            </div>
            
            <p class="text-center text-muted small fst-italic mt-2">** This is a computer-generated document. No signature is required. **</p>

            <div class="row mt-5">
                <div class="col-6 text-center">
                    <div class="border-top border-secondary w-50 mx-auto pt-2">Employer Signature</div>
                </div>
                <div class="col-6 text-center">
                    <div class="border-top border-secondary w-50 mx-auto pt-2">Employee Signature</div>
                </div>
            </div>
        </div>
    </div>

</body>
</html>