<?php
include 'core/db.php';

if (!isset($_GET['exam_id']) || !isset($_GET['student_id'])) {
    die("Invalid Request");
}

$exam_id = $_GET['exam_id'];
$student_id = $_GET['student_id'];

// Get Student Info
$s_sql = "SELECT s.*, c.class_name, c.section FROM students s LEFT JOIN classes c ON s.class_id = c.id WHERE s.id = $student_id";
$student = $conn->query($s_sql)->fetch_assoc();

// Get Exam Info
$e_sql = "SELECT * FROM exams WHERE id = $exam_id";
$exam = $conn->query($e_sql)->fetch_assoc();

// Get Marks
$m_sql = "SELECT * FROM exam_marks WHERE exam_id = $exam_id AND student_id = $student_id";
$marks_res = $conn->query($m_sql);

$total = 0;
$count = 0;
$subjects = [];
while($m = $marks_res->fetch_assoc()){
    $subjects[] = $m;
    $total += $m['marks_obtained'];
    $count++;
}
$avg = ($count > 0) ? round($total / $count, 2) : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Report Card - <?php echo $student['full_name']; ?></title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap');
        
        body {
            font-family: 'Poppins', sans-serif;
            background: #e0e0e0;
            margin: 0;
            padding: 40px;
            display: flex;
            justify-content: center;
        }

        .report-card {
            width: 210mm; /* A4 Width */
            min-height: 297mm; /* A4 Height */
            background: #fff;
            padding: 40px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            position: relative;
            color: #333;
        }

        .header {
            text-align: center;
            border-bottom: 2px solid #00d2d3;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }

        .school-name {
            font-size: 2rem;
            font-weight: 700;
            color: #134e5e;
            text-transform: uppercase;
            letter-spacing: 2px;
        }

        .exam-title {
            font-size: 1.2rem;
            color: #555;
            margin-top: 5px;
            font-weight: 600;
        }

        .student-info {
            display: flex;
            justify-content: space-between;
            margin-bottom: 30px;
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            border-left: 5px solid #00d2d3;
        }

        .info-group div {
            margin-bottom: 8px;
            font-size: 0.9rem;
        }

        .info-group strong {
            display: inline-block;
            width: 120px;
            color: #555;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
        }

        th, td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }

        th {
            background-color: #134e5e;
            color: #fff;
            text-transform: uppercase;
            font-size: 0.85rem;
        }

        tr:nth-child(even) {
            background-color: #f9f9f9;
        }

        .summary-section {
            display: flex;
            justify-content: flex-end;
            margin-top: 20px;
        }

        .summary-box {
            width: 250px;
            background: #134e5e;
            color: #fff;
            padding: 20px;
            border-radius: 10px;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            font-size: 0.9rem;
        }

        .summary-row.total {
            border-top: 1px solid rgba(255,255,255,0.3);
            padding-top: 10px;
            font-weight: bold;
            font-size: 1.1rem;
        }

        .footer {
            position: absolute;
            bottom: 40px;
            left: 40px;
            right: 40px;
            display: flex;
            justify-content: space-between;
            text-align: center;
        }

        .signature-line {
            width: 200px;
            border-top: 1px solid #333;
            padding-top: 10px;
            font-weight: 600;
            font-size: 0.9rem;
        }

        .print-btn {
            position: fixed;
            bottom: 30px;
            right: 30px;
            background: #00d2d3;
            border: none;
            padding: 15px 30px;
            border-radius: 50px;
            font-weight: bold;
            cursor: pointer;
            box-shadow: 0 5px 15px rgba(0,0,0,0.3);
        }

        @media print {
            body { background: #fff; padding: 0; }
            .report-card { box-shadow: none; width: 100%; min-height: 100vh; }
            .print-btn { display: none; }
        }
    </style>
</head>
<body>

    <div class="report-card">
        <div class="header">
            <div class="school-name"><i class="fas fa-cube me-2"></i> International School ERP</div>
            <div class="exam-title"><?php echo $exam['exam_name']; ?> - Report Card</div>
        </div>

        <div class="student-info">
            <div class="info-group">
                <div><strong>Student Name:</strong> <?php echo $student['full_name']; ?></div>
                <div><strong>Admission No:</strong> <?php echo $student['admission_no']; ?></div>
                <div><strong>Date of Birth:</strong> <?php echo date('d M Y', strtotime($student['dob'])); ?></div>
            </div>
            <div class="info-group">
                <div><strong>Class:</strong> <?php echo $student['class_name'] ?? 'N/A'; ?></div>
                <div><strong>Section:</strong> <?php echo $student['section'] ?? 'N/A'; ?></div>
                <div><strong>Date Issued:</strong> <?php echo date('d M Y'); ?></div>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Subject</th>
                    <th>Max Marks</th>
                    <th>Marks Obtained</th>
                    <th>Grade</th>
                    <th>Result</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($subjects as $sub): ?>
                <tr>
                    <td><?php echo $sub['subject']; ?></td>
                    <td>100</td>
                    <td><?php echo $sub['marks_obtained']; ?></td>
                    <td style="font-weight:bold; color: #134e5e;"><?php echo $sub['grade']; ?></td>
                    <td>
                        <?php if($sub['marks_obtained'] >= 40): ?>
                            <span style="color: green; font-weight:bold;">PASS</span>
                        <?php else: ?>
                            <span style="color: red; font-weight:bold;">FAIL</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="summary-section">
            <div class="summary-box">
                <div class="summary-row">
                    <span>Total Subjects:</span>
                    <span><?php echo $count; ?></span>
                </div>
                <div class="summary-row">
                    <span>Attendance:</span>
                    <span>95%</span> </div>
                <div class="summary-row total">
                    <span>Total Score:</span>
                    <span><?php echo $total; ?></span>
                </div>
                <div class="summary-row">
                    <span>Average:</span>
                    <span><?php echo $avg; ?></span>
                </div>
            </div>
        </div>

        <div class="footer">
            <div class="signature-block">
                <div class="signature-line">Class Teacher</div>
            </div>
            <div class="signature-block">
                <div class="signature-line">Principal</div>
            </div>
        </div>
    </div>

    <button class="print-btn" onclick="window.print()"><i class="fas fa-print"></i> PRINT REPORT</button>

</body>
</html>