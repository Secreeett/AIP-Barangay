<!-- Sidebar Navigation -->
<?php
// Determine the correct path to dashboard.php based on current file location
$current_file = $_SERVER['PHP_SELF'];
$is_in_admin_folder = (strpos($current_file, '/Views/Admin/') !== false || strpos($current_file, '\\Views\\Admin\\') !== false);

$dashboard_path = $is_in_admin_folder ? 'dashboard.php' : '../Admin/dashboard.php';
$audit_logs_path = $is_in_admin_folder ? 'audit_logs.php' : '../Admin/audit_logs.php';
$manage_users_path = $is_in_admin_folder ? 'manage_users.php' : '../Admin/manage_users.php';
$statistics_path = $is_in_admin_folder ? 'statistics.php' : '../Admin/statistics.php';
$data_reports_path = $is_in_admin_folder ? 'data_reports.php' : '../Admin/data_reports.php';
$current_page = basename($_SERVER['PHP_SELF']);

$is_dashboard_page = ($current_page === 'dashboard.php');
$is_all_projects_page = in_array($current_page, ['all_projects.php', 'add_aip_entry.php', 'edit_aip_entry.php', 'delete_project.php', 'delete_projects_bulk.php']);
$is_add_aip_page = in_array($current_page, ['add_aip_entry.php']);
$is_all_barangay_page = in_array($current_page, ['all_barangay.php', 'view_barangay.php']);
$is_audit_logs_page = ($current_page === 'audit_logs.php');
$is_manage_users_page = ($current_page === 'manage_users.php');
$is_statistics_page = ($current_page === 'statistics.php');
$is_data_reports_page = ($current_page === 'data_reports.php');

// Display name in footer: Admin = "Admin", Barangay user = barangay name
$sidebar_display_name = isset($is_admin) && $is_admin ? 'Admin' : ucfirst($user_role ?? 'User');
if (isset($is_admin) && !$is_admin && !empty($_SESSION['user_id'])) {
    if (file_exists(__DIR__ . '/../../../Database/connection.php')) {
        require_once __DIR__ . '/../../../Database/connection.php';
        try {
            $conn_sidebar = getDB();
            $stmt_sb = $conn_sidebar->prepare("SELECT b.barangay_name FROM users u LEFT JOIN all_barangay b ON u.barangay_id = b.id WHERE u.id = ?");
            $stmt_sb->execute([$_SESSION['user_id']]);
            $row_sb = $stmt_sb->fetch();
            if ($row_sb && !empty($row_sb['barangay_name'])) {
                $sidebar_display_name = $row_sb['barangay_name'];
            }
        } catch (Exception $e) { /* keep default */ }
    }
}
?>
<style>
    .sb-sidenav-dark {
        background: linear-gradient(180deg, #f6f9ff 0%, #eef4ff 100%) !important;
        color: #334155;
        border-right: 1px solid #dbe5f2;
    }

    .sb-sidenav-dark .sb-sidenav-menu .sb-sidenav-menu-heading {
        color: #64748b;
        font-weight: 700;
        letter-spacing: 0.04em;
        font-size: 0.72rem;
    }

    .sb-sidenav-dark .sb-sidenav-menu .nav-link {
        color: #334155;
        border-radius: 8px;
        margin: 2px 10px;
        padding: 0.72rem 0.95rem;
        transition: all 0.2s ease;
    }

    .sb-sidenav-dark .sb-sidenav-menu .nav-link .sb-nav-link-icon {
        color: #64748b;
    }

    .sb-sidenav-dark .sb-sidenav-menu .nav-link:hover {
        color: #1e293b;
        background: #e8f0ff;
    }

    .sb-sidenav-dark .sb-sidenav-menu .nav-link.active {
        color: #1e3a8a;
        background: #dce8ff;
        box-shadow: inset 0 0 0 1px #c8d9ff;
    }

    .sb-sidenav-dark .sb-sidenav-menu .nav-link.active .sb-nav-link-icon {
        color: #1d4ed8;
    }

    .sb-sidenav-dark .sb-sidenav-footer {
        background: #eaf1ff;
        color: #334155;
        border-top: 1px solid #d5e3fb;
    }
</style>
<div id="layoutSidenav_nav">
    <nav class="sb-sidenav accordion sb-sidenav-dark" id="sidenavAccordion">
        <div class="sb-sidenav-menu">
            <div class="nav">
                <div class="sb-sidenav-menu-heading">Core</div>
                <a class="nav-link <?php echo $is_dashboard_page ? 'active' : ''; ?>" href="<?php echo $dashboard_path; ?>">
                    <div class="sb-nav-link-icon"><i class="fas fa-tachometer-alt"></i></div>
                    Dashboard
                </a>
                
                <div class="sb-sidenav-menu-heading">All Projects</div>
                <a class="nav-link <?php echo $is_all_projects_page ? 'active' : ''; ?>" href="../User/all_projects.php">
                    <div class="sb-nav-link-icon"><i class="fas fa-file-alt"></i></div>
                    All Projects
                </a>
                
                <?php if (!$is_admin): ?>
                <div class="sb-sidenav-menu-heading">Add AIP</div>
                <a class="nav-link collapsed <?php echo $is_add_aip_page ? 'active' : ''; ?>" href="#" data-bs-toggle="collapse" data-bs-target="#collapseAddAIP" aria-expanded="<?php echo $is_add_aip_page ? 'true' : 'false'; ?>" aria-controls="collapseAddAIP">
                    <div class="sb-nav-link-icon"><i class="fas fa-plus-circle"></i></div>
                    Add AIP
                    <div class="sb-sidenav-collapse-arrow"><i class="fas fa-angle-down"></i></div>
                </a>
                <div class="collapse <?php echo $is_add_aip_page ? 'show' : ''; ?>" id="collapseAddAIP" aria-labelledby="headingOne" data-bs-parent="#sidenavAccordion">
                    <nav class="sb-sidenav-menu-nested nav">
                        <a class="nav-link <?php echo $is_add_aip_page ? 'active' : ''; ?>" href="../User/add_aip_entry.php">Add entries</a>
                    </nav>
                </div>
                <?php endif; ?>
                
                <div class="sb-sidenav-menu-heading">All Barangay</div>
                <a class="nav-link <?php echo $is_all_barangay_page ? 'active' : ''; ?>" href="../User/all_barangay.php">
                    <div class="sb-nav-link-icon"><i class="fas fa-map-marker-alt"></i></div>
                    All Barangay
                </a>
                
                <?php if ($is_admin): ?>
                <div class="sb-sidenav-menu-heading">Reports</div>
                <a class="nav-link <?php echo $is_statistics_page ? 'active' : ''; ?>" href="<?php echo $statistics_path; ?>">
                    <div class="sb-nav-link-icon"><i class="fas fa-chart-area"></i></div>
                    Statistics
                </a>
                <a class="nav-link <?php echo $is_data_reports_page ? 'active' : ''; ?>" href="<?php echo $data_reports_path; ?>">
                    <div class="sb-nav-link-icon"><i class="fas fa-table"></i></div>
                    Data Reports
                </a>
                
                <div class="sb-sidenav-menu-heading">System</div>
                <a class="nav-link <?php echo $is_audit_logs_page ? 'active' : ''; ?>" href="<?php echo $audit_logs_path; ?>">
                    <div class="sb-nav-link-icon"><i class="fas fa-clipboard-list"></i></div>
                    Audit Logs
                </a>
                <a class="nav-link <?php echo $is_manage_users_page ? 'active' : ''; ?>" href="<?php echo $manage_users_path; ?>">
                    <div class="sb-nav-link-icon"><i class="fas fa-users-cog"></i></div>
                    Manage Users
                </a>
                <?php endif; ?>
            </div>
        </div>
        <div class="sb-sidenav-footer">
            <div class="small">Logged in as:</div>
            <?php echo htmlspecialchars($sidebar_display_name); ?>
        </div>
    </nav>
</div>

