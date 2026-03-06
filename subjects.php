<?php
session_start();
include 'core/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php"); exit();
}
$page = 'subjects';

$subjects = $conn->query("SELECT * FROM subjects ORDER BY subject_name ASC");
$total_subjects = $subjects->num_rows;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Subject Management - School ERP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">
</head>
<body>

    <div class="wrapper">
        <?php include 'includes/sidebar.php'; ?>

        <div id="content">
            <?php include 'includes/header.php'; ?>

            <div class="container-fluid">
                
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h3 class="fw-bold text-white">
                            Subjects 
                            <span class="badge bg-warning text-dark fs-6 align-middle ms-2 rounded-pill">
                                <?php echo $total_subjects; ?> Total
                            </span>
                        </h3>
                        <p class="text-white-50">Manage Course Subjects</p>
                    </div>
                    <button class="btn btn-info fw-bold shadow-sm" data-bs-toggle="modal" data-bs-target="#addSubjectModal">
                        <i class="fas fa-plus me-2"></i> Add Subject
                    </button>
                </div>

                <div class="row mb-3">
                    <div class="col-md-4 ms-auto">
                        <div class="input-group">
                            <span class="input-group-text bg-dark border-secondary text-white-50">
                                <i class="fas fa-search"></i>
                            </span>
                            <input type="text" id="searchInput" class="form-control bg-dark text-white border-secondary" placeholder="Search by Name, Code or Type...">
                        </div>
                    </div>
                </div>

                <div class="card-custom p-0">
                    <div class="table-responsive">
                        <table class="table table-glass mb-0" id="subjectsTable">
                            <thead>
                                <tr>
                                    <th width="60">No.</th>
                                    <th>Subject Name</th>
                                    <th>Code</th>
                                    <th>Type</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if($total_subjects > 0): ?>
                                    <?php 
                                    $i = 1;
                                    while($row = $subjects->fetch_assoc()): 
                                    ?>
                                    <tr>
                                        <td class="text-white-50 ps-3"><?php echo $i++; ?></td>
                                        <td class="fw-bold text-white"><?php echo $row['subject_name']; ?></td>
                                        <td class="text-info"><?php echo $row['subject_code']; ?></td>
                                        <td>
                                            <?php if($row['type'] == 'Theory'): ?>
                                                <span class="badge bg-primary bg-opacity-75">Theory</span>
                                            <?php else: ?>
                                                <span class="badge bg-success bg-opacity-75">Practical</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end">
                                            <button class="btn btn-sm btn-outline-info border-0" onclick='editSubject(<?php echo json_encode($row); ?>)'>
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <a href="action/subject_action.php?delete=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-danger border-0" onclick="return confirm('Delete this subject?')">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="5" class="text-center py-4 text-white-50">No subjects found.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
            <?php include 'includes/footer.php'; ?>
        </div>
    </div>

    <div class="modal fade" id="addSubjectModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content" style="background: #152e35; color: #fff; border: 1px solid rgba(255,255,255,0.1);">
                <div class="modal-header border-0">
                    <h5 class="modal-title fw-bold">Add New Subject</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form action="action/subject_action.php" method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="small text-white-50">Subject Name (e.g. Mathematics)</label>
                            <input type="text" name="subject_name" class="form-control bg-dark text-white border-secondary" required>
                        </div>
                        <div class="mb-3">
                            <label class="small text-white-50">Subject Code (e.g. MATH-101)</label>
                            <input type="text" name="subject_code" class="form-control bg-dark text-white border-secondary">
                        </div>
                        <div class="mb-3">
                            <label class="small text-white-50">Type</label>
                            <select name="type" class="form-select bg-dark text-white border-secondary">
                                <option value="Theory">Theory</option>
                                <option value="Practical">Practical</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer border-0">
                        <button type="submit" name="add_subject" class="btn btn-info fw-bold w-100">Save Subject</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="editSubjectModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content" style="background: #152e35; color: #fff; border: 1px solid rgba(255,255,255,0.1);">
                <div class="modal-header border-0">
                    <h5 class="modal-title fw-bold">Edit Subject</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form action="action/subject_action.php" method="POST">
                    <input type="hidden" name="subject_id" id="edit_sid">
                    <input type="hidden" name="update_subject" value="1">
                    
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="small text-white-50">Subject Name</label>
                            <input type="text" name="subject_name" id="edit_name" class="form-control bg-dark text-white border-secondary" required>
                        </div>
                        <div class="mb-3">
                            <label class="small text-white-50">Subject Code</label>
                            <input type="text" name="subject_code" id="edit_code" class="form-control bg-dark text-white border-secondary">
                        </div>
                        <div class="mb-3">
                            <label class="small text-white-50">Type</label>
                            <select name="type" id="edit_type" class="form-select bg-dark text-white border-secondary">
                                <option value="Theory">Theory</option>
                                <option value="Practical">Practical</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer border-0">
                        <button type="submit" class="btn btn-warning fw-bold w-100">Update Changes</button>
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

        document.getElementById('searchInput').addEventListener('keyup', function() {
            var value = this.value.toLowerCase();
            var rows = document.querySelectorAll("#subjectsTable tbody tr");
            
            rows.forEach(function(row) {
                var text = row.textContent.toLowerCase();
                if(text.indexOf(value) > -1) {
                    row.style.display = "";
                } else {
                    row.style.display = "none";
                }
            });
        });

        function editSubject(data) {
            document.getElementById('edit_sid').value = data.id;
            document.getElementById('edit_name').value = data.subject_name;
            document.getElementById('edit_code').value = data.subject_code;
            document.getElementById('edit_type').value = data.type;
            
            new bootstrap.Modal(document.getElementById('editSubjectModal')).show();
        }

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