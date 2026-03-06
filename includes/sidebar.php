<nav id="sidebar">
    <div class="sidebar-header">
        <div class="logo-text d-flex align-items-center">
            <?php 
                if(!empty($setting['school_logo']) && file_exists($setting['school_logo'])) {
                    echo '<img src="'.$setting['school_logo'].'" style="width: 40px; height: 40px; margin-right: 10px; object-fit: contain;">';
                } else {
                    echo '<i class="fas fa-cube fa-lg me-2" style="color: #00d2d3;"></i>';
                }
            ?>
            <span class="fw-bold" style="letter-spacing: 1px;">
                <?php echo isset($setting['school_name']) ? htmlspecialchars($setting['school_name']) : 'SCHOOL <span class="text-info">ERP</span>'; ?>
            </span>
        </div>
    </div>

    <div class="sidebar-search p-3">
        <div class="input-group">
            <span class="input-group-text bg-dark border-secondary text-white-50"><i class="fas fa-search"></i></span>
            <input type="text" id="menuSearch" class="form-control bg-dark border-secondary text-white shadow-none" placeholder="Search menu..." style="font-size: 0.9rem;">
        </div>
    </div>

    <ul class="list-unstyled components" id="menuList">
        
        <?php 
            $role = isset($_SESSION['role']) ? $_SESSION['role'] : '';
            $page = isset($page) ? $page : '';

            $is_admin    = ($role == 'admin'); 
            $is_hr       = ($role == 'hr');
            $is_finance = ($role == 'finance');
            $is_teacher = ($role == 'teacher');
            $is_manager = ($role == 'manager');
            $is_marketing = ($role == 'marketing');
            $is_staff    = ($role == 'staff');
        ?>

        <li class="menu-item">
            <a href="dashboard.php" class="<?php echo ($page == 'dashboard') ? 'active' : ''; ?>">
                <div class="d-flex align-items-center">
                    <i class="fas fa-home menu-icon"></i> <span>Dashboard</span>
                </div>
            </a>
        </li>

        <li class="menu-item">
            <a href="marketing.php" class="<?php echo ($page == 'marketing') ? 'active' : ''; ?>">
                <div class="d-flex align-items-center">
                    <i class="fas fa-bullhorn menu-icon"></i> <span>Campus Buzz</span>
                </div>
            </a>
        </li>

        <li class="menu-item">
            <a href="chat.php" class="<?php echo ($page == 'chat') ? 'active' : ''; ?>">
                <div class="d-flex align-items-center">
                    <i class="fas fa-comments menu-icon"></i> <span>Messenger</span>
                </div>
            </a>
        </li>
        
        <?php if($is_admin || $is_hr || $is_teacher): ?>
        <li class="menu-item">
            <a href="leave_management.php" class="<?php echo ($page == 'leave_management') ? 'active' : ''; ?>">
                <div class="d-flex align-items-center">
                    <i class="fas fa-envelope-open menu-icon"></i> <span>Leave Requests</span>
                </div>
            </a>
        </li>
        <?php endif; ?>
        
        <?php if($is_admin || $is_teacher || $is_staff): ?>
        <li class="menu-label">Academic</li>
        <?php 
            $academic_pages = ['academics', 'subjects', 'exams', 'live_classroom', 'library', 'video_drive', 'assignments'];
            $is_academic_active = in_array($page, $academic_pages);
        ?>
        <li class="menu-item">
            <a href="#academicSubmenu" data-bs-toggle="collapse" 
               aria-expanded="<?php echo $is_academic_active ? 'true' : 'false'; ?>" 
               class="dropdown-toggle d-flex justify-content-between align-items-center <?php echo $is_academic_active ? 'active' : ''; ?>">
                <div class="d-flex align-items-center">
                    <i class="fas fa-chalkboard menu-icon"></i> <span>Academics</span>
                </div>
                <i class="fas fa-chevron-right dropdown-icon small"></i>
            </a>
            <ul class="collapse list-unstyled <?php echo $is_academic_active ? 'show' : ''; ?>" id="academicSubmenu">
                <li><a href="academics.php" class="<?php echo ($page == 'academics') ? 'sub-active' : ''; ?>">Manage Classes</a></li>
                <li><a href="subjects.php" class="<?php echo ($page == 'subjects') ? 'sub-active' : ''; ?>">Manage Subjects</a></li>
                <li><a href="assignments.php" class="<?php echo ($page == 'assignments') ? 'sub-active' : ''; ?>">Assignments</a></li>
                <li><a href="exams.php" class="<?php echo ($page == 'exams') ? 'sub-active' : ''; ?>">Examinations</a></li>
                <li><a href="live_classroom.php" class="<?php echo ($page == 'live_classroom') ? 'sub-active' : ''; ?>">Live Classroom</a></li>
                <li><a href="library.php" class="<?php echo ($page == 'library') ? 'sub-active' : ''; ?>">Library</a></li>
                <li><a href="video_drive.php" class="<?php echo ($page == 'video_drive') ? 'sub-active' : ''; ?>">Video Drive</a></li>
            </ul>
        </li>
        <?php endif; ?>

        <li class="menu-item">
            <a href="files.php" class="<?php echo ($page == 'files') ? 'active' : ''; ?>">
                <div class="d-flex align-items-center">
                    <i class="fas fa-folder-open menu-icon"></i> <span>Resource Center</span>
                </div>
            </a>
        </li>
        
        <?php if($is_admin || $is_hr || $is_finance || $is_teacher || $is_staff): ?>
        <?php 
            $student_pages = ['students', 'attendance', 'attendance_take', 'addstudent', 'inquiry_list', 'promote_student'];
            $is_student_active = in_array($page, $student_pages);
        ?>
        <li class="menu-item">
            <a href="#studentSubmenu" data-bs-toggle="collapse" 
               aria-expanded="<?php echo $is_student_active ? 'true' : 'false'; ?>" 
               class="dropdown-toggle d-flex justify-content-between align-items-center <?php echo $is_student_active ? 'active' : ''; ?>">
                <div class="d-flex align-items-center">
                    <i class="fas fa-user-graduate menu-icon"></i> <span>Students</span>
                </div>
                <i class="fas fa-chevron-right dropdown-icon small"></i>
            </a>
            <ul class="collapse list-unstyled <?php echo $is_student_active ? 'show' : ''; ?>" id="studentSubmenu">
                <li><a href="students.php" class="<?php echo ($page == 'students') ? 'sub-active' : ''; ?>">All Students</a></li>
                
                <?php if($is_admin || $is_hr || $is_finance || $is_teacher || $is_staff): ?>
                <li><a href="student_add.php" class="<?php echo ($page == 'addstudent') ? 'sub-active' : ''; ?>">Direct Admission</a></li>
                <li><a href="student_promote.php" class="<?php echo ($page == 'promote_student') ? 'sub-active' : ''; ?>">Promote Student</a></li>
                <li><a href="inquiry_list.php" class="<?php echo ($page == 'inquiry_list') ? 'sub-active' : ''; ?>">Inquiries / Waiting List</a></li>
                <?php endif; ?>

                <li><a href="attendance.php" class="<?php echo ($page == 'attendance') ? 'sub-active' : ''; ?>">Attendance Report</a></li>
                <li><a href="attendance_take.php" class="<?php echo ($page == 'attendance_take') ? 'sub-active' : ''; ?>">Take Attendance</a></li>
            </ul>
        </li>
        <?php endif; ?>

        <li class="menu-label">Administration</li>

        <?php if($is_admin || $is_hr): ?>
        <?php 
            $hr_pages = ['users', 'staff_attendance', 'salary'];
            $is_hr_active = in_array($page, $hr_pages);
        ?>
        <li class="menu-item">
            <a href="#hrSubmenu" data-bs-toggle="collapse" 
               aria-expanded="<?php echo $is_hr_active ? 'true' : 'false'; ?>" 
               class="dropdown-toggle d-flex justify-content-between align-items-center <?php echo $is_hr_active ? 'active' : ''; ?>">
                <div class="d-flex align-items-center">
                    <i class="fas fa-id-card-alt menu-icon"></i> <span>HR Management</span>
                </div>
                <i class="fas fa-chevron-right dropdown-icon small"></i>
            </a>
            <ul class="collapse list-unstyled <?php echo $is_hr_active ? 'show' : ''; ?>" id="hrSubmenu">
                <li><a href="users.php" class="<?php echo ($page == 'users') ? 'sub-active' : ''; ?>">Staff Directory</a></li>
                <li><a href="staff_attendance.php" class="<?php echo ($page == 'staff_attendance') ? 'sub-active' : ''; ?>">Staff Attendance</a></li>
                <li><a href="salary.php" class="<?php echo ($page == 'salary') ? 'sub-active' : ''; ?>">Payroll & Salary</a></li>
            </ul>
        </li>
        <?php endif; ?>

        <?php if($is_admin || $is_finance || $is_staff): ?>
        <?php 
            // Only 'fees' page activates this module
            $collect_pages = ['fees'];
            $is_collect_active = in_array($page, $collect_pages);
        ?>
        <li class="menu-item">
            <a href="#collectionSubmenu" data-bs-toggle="collapse" 
               aria-expanded="<?php echo $is_collect_active ? 'true' : 'false'; ?>" 
               class="dropdown-toggle d-flex justify-content-between align-items-center <?php echo $is_collect_active ? 'active' : ''; ?>">
                <div class="d-flex align-items-center">
                    <i class="fas fa-cash-register menu-icon text-warning"></i> <span class="fw-bold text-white">Fee Collection</span>
                </div>
                <i class="fas fa-chevron-right dropdown-icon small"></i>
            </a>
            <ul class="collapse list-unstyled <?php echo $is_collect_active ? 'show' : ''; ?>" id="collectionSubmenu">
                <li>
                    <a href="fees.php" class="<?php echo ($page == 'fees') ? 'sub-active' : ''; ?>">
                        <i class="fas fa-hand-holding-usd me-2 text-info"></i> Collect Fees
                    </a>
                </li>
            </ul>
        </li>
        <?php endif; ?>

        <?php if($is_admin || $is_finance): ?>
        <?php 
            // Removed 'fees' from this array to prevent double highlight
            $fin_pages = ['finance', 'expenses', 'fee_setup', 'list_income', 'list_expenses', 'deposits', 'invoice_tracker', 'invoice_list', 'bank_info'];
            $is_fin_active = in_array($page, $fin_pages);
        ?>
        <li class="menu-item">
            <a href="#financeSubmenu" data-bs-toggle="collapse" 
               aria-expanded="<?php echo $is_fin_active ? 'true' : 'false'; ?>" 
               class="dropdown-toggle d-flex justify-content-between align-items-center <?php echo $is_fin_active ? 'active' : ''; ?>">
                <div class="d-flex align-items-center">
                    <i class="fas fa-wallet menu-icon"></i> <span>Finance</span>
                </div>
                <i class="fas fa-chevron-right dropdown-icon small"></i>
            </a>
            <ul class="collapse list-unstyled <?php echo $is_fin_active ? 'show' : ''; ?>" id="financeSubmenu">
                <li><a href="fee_setup.php" class="<?php echo ($page == 'fee_setup') ? 'sub-active' : ''; ?>">Fee Structure Setup</a></li>
                <li><a href="invoice_list.php" class="<?php echo ($page == 'invoice_list') ? 'sub-active' : ''; ?>">Invoice List</a></li>
                <li><a href="invoice_tracker.php" class="<?php echo ($page == 'invoice_tracker') ? 'sub-active' : ''; ?>">Invoice Tracker</a></li>
                <li><a href="expenses.php" class="<?php echo ($page == 'expenses') ? 'sub-active' : ''; ?>">Expenses</a></li>
                <li><a href="list_deposits.php" class="<?php echo ($page == 'deposits') ? 'sub-active' : ''; ?>">Deposit Records</a></li>
                <li><a href="bank_info.php" class="<?php echo ($page == 'bank_info') ? 'sub-active' : ''; ?>">Bank Info & RM</a></li>
            </ul>
        </li>
        <?php endif; ?>

        <?php if($is_admin || $is_manager): ?>
        <?php 
            $ga_pages = ['assets', 'asset_categories', 'asset_details'];
            $is_ga_active = in_array($page, $ga_pages);
        ?>
        <li class="menu-item">
            <a href="#gaSubmenu" data-bs-toggle="collapse" 
               aria-expanded="<?php echo $is_ga_active ? 'true' : 'false'; ?>" 
               class="dropdown-toggle d-flex justify-content-between align-items-center <?php echo $is_ga_active ? 'active' : ''; ?>">
                <div class="d-flex align-items-center">
                    <i class="fas fa-cubes menu-icon"></i> <span>General Admin (GA)</span>
                </div>
                <i class="fas fa-chevron-right dropdown-icon small"></i>
            </a>
            <ul class="collapse list-unstyled <?php echo $is_ga_active ? 'show' : ''; ?>" id="gaSubmenu">
                <li><a href="assets.php" class="<?php echo ($page == 'assets' || $page == 'asset_details') ? 'sub-active' : ''; ?>">Assets & Inventory</a></li>
                <li><a href="asset_categories.php" class="<?php echo ($page == 'asset_categories') ? 'sub-active' : ''; ?>">Manage Categories</a></li>
            </ul>
        </li>
        <?php endif; ?>

        <li class="menu-item">
            <a href="transport.php" class="<?php echo ($page == 'transport') ? 'active' : ''; ?>">
                <div class="d-flex align-items-center">
                    <i class="fas fa-bus menu-icon"></i> <span>Fleet & Fuel</span>
                </div>
            </a>
        </li>

        <?php 
            $allowed_reports = ['admin', 'manager', 'finance', 'hr', 'teacher'];
            if(in_array($role, $allowed_reports)): 
            $report_pages = ['report_general', 'report_finance', 'report_outstanding', 'report_fuel', 'report_maintenance', 'report_attendance', 'report_student_status'];
            $is_report_active = in_array($page, $report_pages);
        ?>
        <li class="menu-item">
            <a href="#reportsSubmenu" data-bs-toggle="collapse" 
               aria-expanded="<?php echo $is_report_active ? 'true' : 'false'; ?>" 
               class="dropdown-toggle d-flex justify-content-between align-items-center <?php echo $is_report_active ? 'active' : ''; ?>">
                <div class="d-flex align-items-center">
                    <i class="fas fa-chart-pie menu-icon"></i> <span>Reports & Analytics</span>
                </div>
                <i class="fas fa-chevron-right dropdown-icon small"></i>
            </a>
            <ul class="collapse list-unstyled <?php echo $is_report_active ? 'show' : ''; ?>" id="reportsSubmenu">
                <li><a href="report_general.php" class="<?php echo ($page == 'report_general') ? 'sub-active' : ''; ?>">General Overview</a></li>
                <?php if($is_admin || $is_finance): ?>
                <li><a href="report_finance.php" class="<?php echo ($page == 'report_finance') ? 'sub-active' : ''; ?>">Financial Statement</a></li>
                <?php endif; ?>
                <?php if($is_admin || $role == 'manager'): ?>
                <li><a href="report_maintenance.php" class="<?php echo ($page == 'report_maintenance') ? 'sub-active' : ''; ?>">Vehicle Maintenance</a></li>
                <?php endif; ?>
                <li><a href="report_attendance.php" class="<?php echo ($page == 'report_attendance') ? 'sub-active' : ''; ?>">Attendance Logs</a></li>
            </ul>
        </li>
        <?php endif; ?>

        <?php if($is_admin): ?>
        <li class="menu-label">System</li>
        <?php 
            $sys_pages = ['settings', 'holidays', 'users'];
            $is_sys_active = in_array($page, $sys_pages);
        ?>
        <li class="menu-item">
            <a href="#userSubmenu" data-bs-toggle="collapse" 
               aria-expanded="<?php echo $is_sys_active ? 'true' : 'false'; ?>" 
               class="dropdown-toggle d-flex justify-content-between align-items-center <?php echo $is_sys_active ? 'active' : ''; ?>">
                <div class="d-flex align-items-center">
                    <i class="fas fa-cogs menu-icon"></i> <span>Administration</span>
                </div>
                <i class="fas fa-chevron-right dropdown-icon small"></i>
            </a>
            <ul class="collapse list-unstyled <?php echo $is_sys_active ? 'show' : ''; ?>" id="userSubmenu">
                <li><a href="settings.php" class="<?php echo ($page == 'settings') ? 'sub-active' : ''; ?>">System Settings</a></li>
                <li><a href="users.php" class="<?php echo ($page == 'users') ? 'sub-active' : ''; ?>">User Management</a></li>
                <li><a href="holidays.php" class="<?php echo ($page == 'holidays') ? 'sub-active' : ''; ?>">Holiday Calendar</a></li>
            </ul>
        </li>
        <?php endif; ?>
    </ul>

    <div class="sidebar-footer mt-auto p-3">
        <a href="logout.php" class="btn btn-danger w-100 fw-bold shadow-sm" style="background: linear-gradient(45deg, #ff6b6b, #ee5253); border:none;">
            <i class="fas fa-sign-out-alt me-2"></i> Logout
        </a>
    </div>
</nav>

<style>
    .menu-icon {
        width: 25px;
        text-align: center;
        margin-right: 10px;
        color: rgba(255,255,255,0.7);
    }
    
    #menuList .menu-item {
        margin-bottom: 5px;
    }
    
    #sidebar ul li a.active, 
    #sidebar ul li a.sub-active {
        background: rgba(0, 210, 211, 0.15);
        color: #00d2d3;
        border-right: 3px solid #00d2d3;
    }
    #sidebar ul li a.active .menu-icon {
        color: #00d2d3;
    }

    .menu-label {
        padding: 10px 20px;
        font-size: 0.75rem;
        font-weight: bold;
        text-transform: uppercase;
        color: rgba(255,255,255,0.4);
        letter-spacing: 1px;
        margin-top: 15px;
    }

    #sidebar::-webkit-scrollbar { width: 5px; }
    #sidebar::-webkit-scrollbar-track { background: #0f172a; }
    #sidebar::-webkit-scrollbar-thumb { background: #334155; border-radius: 10px; }
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('menuSearch');
    const menuItems = document.querySelectorAll('#menuList > li.menu-item');
    const labels = document.querySelectorAll('.menu-label');

    if(searchInput) {
        searchInput.addEventListener('keyup', function(e) {
            const searchText = e.target.value.toLowerCase();

            menuItems.forEach(item => {
                let hasMatch = false;
                const divSpan = item.querySelector('a > div > span');
                if (divSpan && divSpan.textContent.toLowerCase().includes(searchText)) {
                    hasMatch = true;
                }
                
                const subMenu = item.querySelector('ul');
                if (subMenu) {
                    const subItems = subMenu.querySelectorAll('li');
                    let subMatch = false;
                    subItems.forEach(sub => {
                        if (sub.textContent.toLowerCase().includes(searchText)) {
                            sub.style.display = ''; 
                            subMatch = true; 
                            hasMatch = true;
                        } else {
                            sub.style.display = searchText ? 'none' : '';
                        }
                    });
                    
                    const collapseElement = item.querySelector('.collapse');
                    if (collapseElement) {
                        if (subMatch) {
                            collapseElement.classList.add('show');
                        } else if (searchText) {
                            collapseElement.classList.remove('show');
                        }
                    }
                }
                item.style.display = hasMatch ? '' : 'none';
            });
            
            labels.forEach(label => { label.style.display = searchText ? 'none' : ''; });
        });
    }

    const sidebar = document.getElementById('sidebar');
    if (sidebar) {
        const scrollPos = sessionStorage.getItem('sidebarScrollPos');
        if (scrollPos) {
            sidebar.scrollTop = scrollPos;
        }

        sidebar.addEventListener('scroll', function() {
            sessionStorage.setItem('sidebarScrollPos', sidebar.scrollTop);
        });
        
        const links = sidebar.querySelectorAll('a');
        links.forEach(link => {
            link.addEventListener('click', function() {
                sessionStorage.setItem('sidebarScrollPos', sidebar.scrollTop);
            });
        });
    }
});
</script>