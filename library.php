<?php
session_start();
include 'core/db.php';

if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit(); }

$user_role = $_SESSION['role']; 
$page = 'library'; 

// --- 1. Fetch Physical Books ---
$books_sql = "SELECT * FROM books ORDER BY title ASC";
$books_res = $conn->query($books_sql);

// --- 2. Fetch Issued Books ---
$issues_sql = "SELECT bi.*, b.title, b.isbn, s.full_name, s.admission_no 
               FROM book_issues bi 
               JOIN books b ON bi.book_id = b.id 
               JOIN students s ON bi.student_id = s.id 
               WHERE bi.status = 'issued' 
               ORDER BY bi.issue_date DESC";
$issues_res = $conn->query($issues_sql);

// --- 3. Fetch E-Books (Grouped by Category) ---
$ebooks_sql = "SELECT * FROM ebooks ORDER BY category ASC, title ASC";
$ebooks_res = $conn->query($ebooks_sql);

$ebook_library = [];
while($row = $ebooks_res->fetch_assoc()) {
    $ebook_library[$row['category']][] = $row;
}

// Fetch Students & Available Books for Issue Modal
$std_res = $conn->query("SELECT id, full_name, admission_no FROM students WHERE status='active'");
$avail_books_res = $conn->query("SELECT id, title FROM books WHERE status='available'");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Library - School ERP</title>
    <link href="assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/vendor/fontawesome/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <style>
        /* Table Styles */
        .table-glass tbody tr { background: rgba(21, 46, 53, 0.7) !important; color: #fff !important; border-bottom: 1px solid rgba(255, 255, 255, 0.05); }
        .table-glass td { color: #fff !important; vertical-align: middle; }
        
        /* Tab Styles */
        .nav-tabs .nav-link { color: rgba(255,255,255,0.6); border: none; background: rgba(0,0,0,0.2); margin-right: 5px; border-radius: 10px 10px 0 0; }
        .nav-tabs .nav-link.active { color: #00d2d3; background: rgba(21, 46, 53, 0.8); border-bottom: 2px solid #00d2d3; font-weight: bold; }
        .nav-tabs { border-bottom: 1px solid rgba(255,255,255,0.1); }

        /* E-Book Card Styles */
        .ebook-section-title { border-left: 4px solid #00d2d3; padding-left: 10px; margin-bottom: 15px; color: #fff; font-size: 1.2rem; font-weight: bold; }
        .ebook-card { background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); border-radius: 10px; transition: 0.3s; overflow: hidden; }
        .ebook-card:hover { transform: translateY(-5px); border-color: #00d2d3; box-shadow: 0 5px 15px rgba(0,0,0,0.3); }
        .ebook-cover { height: 150px; object-fit: cover; width: 100%; opacity: 0.8; }
        .ebook-body { padding: 15px; }
        .ebook-title { font-size: 0.95rem; font-weight: bold; color: #fff; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .ebook-author { font-size: 0.8rem; color: #aaa; margin-bottom: 10px; }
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
                        <h3 class="fw-bold text-white"><i class="fas fa-book-reader me-2 text-warning"></i> Library Management</h3>
                        <p class="text-white-50">Physical Books & Digital E-Library</p>
                    </div>
                </div>

                <ul class="nav nav-tabs mb-4" id="libraryTab" role="tablist">
                    <li class="nav-item">
                        <button class="nav-link active" id="ebooks-tab" data-bs-toggle="tab" data-bs-target="#ebooks" type="button">
                            <i class="fas fa-tablet-alt me-2"></i> E-Library
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link" id="books-tab" data-bs-toggle="tab" data-bs-target="#books" type="button">
                            <i class="fas fa-book me-2"></i> Physical Books
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link" id="issue-tab" data-bs-toggle="tab" data-bs-target="#issue" type="button">
                            <i class="fas fa-exchange-alt me-2"></i> Issue / Return
                        </button>
                    </li>
                </ul>

                <div class="tab-content">
                    
                    <div class="tab-pane fade show active" id="ebooks">
                        <div class="d-flex justify-content-end mb-3">
                            <button class="btn btn-info fw-bold text-dark shadow-sm" data-bs-toggle="modal" data-bs-target="#uploadEbookModal">
                                <i class="fas fa-cloud-upload-alt me-2"></i> Upload E-Book
                            </button>
                        </div>

                        <?php if (!empty($ebook_library)): ?>
                            <?php foreach ($ebook_library as $category => $books): ?>
                                <div class="ebook-section-title text-uppercase">
                                    <i class="fas fa-folder-open me-2 text-warning"></i> <?php echo $category; ?>
                                </div>
                                
                                <div class="row g-3 mb-5">
                                    <?php foreach ($books as $book): ?>
                                    <div class="col-6 col-md-3 col-lg-2">
                                        <div class="ebook-card">
                                            <div class="bg-dark text-center py-4 text-white-50 display-4">
                                                <i class="fas fa-book"></i>
                                            </div>
                                            
                                            <div class="ebook-body">
                                                <div class="ebook-title" title="<?php echo $book['title']; ?>"><?php echo $book['title']; ?></div>
                                                <div class="ebook-author"><?php echo $book['author']; ?></div>
                                                <a href="<?php echo $book['file_path']; ?>" target="_blank" class="btn btn-sm btn-outline-info w-100 rounded-pill">
                                                    <i class="fas fa-book-open me-1"></i> Read
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="text-center py-5 text-white-50">
                                <i class="fas fa-cloud-upload-alt fa-3x mb-3"></i>
                                <p>No E-Books uploaded yet.</p>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="tab-pane fade" id="books">
                        <div class="d-flex justify-content-end mb-3">
                            <button class="btn btn-warning shadow-sm fw-bold text-dark" data-bs-toggle="modal" data-bs-target="#addBookModal">
                                <i class="fas fa-plus me-2"></i> Add Physical Book
                            </button>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-glass">
                                <thead>
                                    <tr>
                                        <th>Book Title</th>
                                        <th>Author</th>
                                        <th>Category</th>
                                        <th>Shelf</th>
                                        <th>Status</th>
                                        <th class="text-end">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while($row = $books_res->fetch_assoc()): ?>
                                    <tr>
                                        <td class="fw-bold"><?php echo $row['title']; ?> <br> <small class="text-white-50"><?php echo $row['isbn']; ?></small></td>
                                        <td><?php echo $row['author']; ?></td>
                                        <td><span class="badge bg-secondary"><?php echo $row['category']; ?></span></td>
                                        <td><?php echo $row['shelf_no']; ?></td>
                                        <td>
                                            <?php echo ($row['status'] == 'available') ? '<span class="badge bg-success">Available</span>' : '<span class="badge bg-warning text-dark">Issued</span>'; ?>
                                        </td>
                                        <td class="text-end">
                                            <a href="action/library_action.php?delete_book=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete?')"><i class="fas fa-trash"></i></a>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="issue">
                        <div class="d-flex justify-content-end mb-3">
                            <button class="btn btn-primary fw-bold shadow-sm" data-bs-toggle="modal" data-bs-target="#issueBookModal">
                                <i class="fas fa-hand-holding me-2"></i> Issue Book
                            </button>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-glass">
                                <thead>
                                    <tr>
                                        <th>Student</th>
                                        <th>Book</th>
                                        <th>Issue Date</th>
                                        <th>Due Date</th>
                                        <th class="text-end">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while($iss = $issues_res->fetch_assoc()): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-bold"><?php echo $iss['full_name']; ?></div>
                                            <small class="text-white-50"><?php echo $iss['admission_no']; ?></small>
                                        </td>
                                        <td><?php echo $iss['title']; ?></td>
                                        <td><?php echo date('d M Y', strtotime($iss['issue_date'])); ?></td>
                                        <td><?php echo date('d M Y', strtotime($iss['return_due_date'])); ?></td>
                                        <td class="text-end">
                                            <a href="action/library_action.php?return_id=<?php echo $iss['id']; ?>" class="btn btn-sm btn-success fw-bold"><i class="fas fa-undo"></i> Return</a>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="uploadEbookModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content" style="background: #152e35; color: #fff; border: 1px solid rgba(255,255,255,0.1);">
                <div class="modal-header border-bottom-0">
                    <h5 class="modal-title">Upload E-Book</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="action/library_action.php" enctype="multipart/form-data">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="small text-white-50">Book Title</label>
                            <input type="text" name="title" class="form-control bg-dark text-white border-secondary" required>
                        </div>
                        <div class="row">
                            <div class="col-6 mb-3">
                                <label class="small text-white-50">Author</label>
                                <input type="text" name="author" class="form-control bg-dark text-white border-secondary">
                            </div>
                            <div class="col-6 mb-3">
                                <label class="small text-white-50">Category (Folder)</label>
                                <input type="text" name="category" class="form-control bg-dark text-white border-secondary" placeholder="e.g. Language, Science" list="cat_list" required>
                                <datalist id="cat_list">
                                    <option value="Language">
                                    <option value="Science">
                                    <option value="History">
                                    <option value="Mathematics">
                                </datalist>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="small text-white-50">PDF File</label>
                            <input type="file" name="ebook_file" class="form-control bg-dark text-white border-secondary" accept=".pdf" required>
                        </div>
                    </div>
                    <div class="modal-footer border-top-0">
                        <button type="submit" name="upload_ebook" class="btn btn-info fw-bold text-dark">Upload</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="addBookModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content" style="background: #152e35; color: #fff; border: 1px solid rgba(255,255,255,0.1);">
                <div class="modal-header border-bottom-0">
                    <h5 class="modal-title">Add Physical Book</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="action/library_action.php">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="small text-white-50">Book Title</label>
                            <input type="text" name="title" class="form-control bg-dark text-white border-secondary" required>
                        </div>
                        <div class="row">
                            <div class="col-6 mb-3">
                                <label class="small text-white-50">Author</label>
                                <input type="text" name="author" class="form-control bg-dark text-white border-secondary">
                            </div>
                            <div class="col-6 mb-3">
                                <label class="small text-white-50">Category</label>
                                <input type="text" name="category" class="form-control bg-dark text-white border-secondary">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-6 mb-3">
                                <label class="small text-white-50">ISBN</label>
                                <input type="text" name="isbn" class="form-control bg-dark text-white border-secondary">
                            </div>
                            <div class="col-6 mb-3">
                                <label class="small text-white-50">Shelf No</label>
                                <input type="text" name="shelf_no" class="form-control bg-dark text-white border-secondary">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-top-0">
                        <button type="submit" name="add_book" class="btn btn-warning fw-bold text-dark">Save</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="issueBookModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content" style="background: #152e35; color: #fff; border: 1px solid rgba(255,255,255,0.1);">
                <div class="modal-header border-bottom-0">
                    <h5 class="modal-title">Issue Book</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="action/library_action.php">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="small text-white-50">Student</label>
                            <select name="student_id" class="form-select bg-dark text-white border-secondary" required>
                                <?php while($s = $std_res->fetch_assoc()): ?>
                                    <option value="<?php echo $s['id']; ?>"><?php echo $s['full_name']; ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="small text-white-50">Book</label>
                            <select name="book_id" class="form-select bg-dark text-white border-secondary" required>
                                <?php while($b = $avail_books_res->fetch_assoc()): ?>
                                    <option value="<?php echo $b['id']; ?>"><?php echo $b['title']; ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="small text-white-50">Due Date</label>
                            <input type="date" name="return_due_date" class="form-control bg-dark text-white border-secondary" required>
                        </div>
                    </div>
                    <div class="modal-footer border-top-0">
                        <button type="submit" name="issue_book" class="btn btn-primary fw-bold">Confirm Issue</button>
                    </div>
                </form>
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