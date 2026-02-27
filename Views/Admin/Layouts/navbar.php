<!-- Top Navigation -->
<?php
// Determine the correct path to dashboard.php based on current file location
$current_file = $_SERVER['PHP_SELF'];
$is_admin_view = (strpos($current_file, '/Views/Admin/') !== false || strpos($current_file, '\\Views\\Admin\\') !== false);
$dashboard_path = $is_admin_view ? 'landing.php' : '../User/landing.php';

// Determine the correct path to Logout.php
// Both Admin and User folders are in Views/, so both need ../Pages/Logout.php
$logout_path = '../Pages/Logout.php';
?>
<style>
    :root {
        --app-bg: #f5f8fe;
        --app-panel: #ffffff;
        --app-panel-soft: #f3f8ff;
        --app-border: #dce7f7;
        --app-text: #334155;
        --app-text-strong: #0f172a;
        --app-muted: #64748b;
        --app-primary: #3b82f6;
        --app-primary-soft: #dce8ff;
        --app-primary-soft-2: #e8f0ff;
    }

    .sb-topnav.navbar { background: linear-gradient(135deg, #eff5ff 0%, #e3eeff 100%) !important; border-bottom: 1px solid #d6e4fb; }
    .sb-topnav .navbar-brand, .sb-topnav .nav-link, .sb-topnav .btn-link { color: #1e3a8a !important; }
    .sb-topnav .btn-link:hover { color: #1d4ed8 !important; }
    .navbar-title {
        color: #1e3a8a;
        font-size: 1.2rem;
        font-weight: 700;
        letter-spacing: 0.02em;
        margin: 0 20px;
        white-space: nowrap;
    }
    
    @media (max-width: 768px) {
        .navbar-title {
            font-size: 1rem;
            margin: 0 10px;
        }
    }

    body.sb-nav-fixed {
        background: var(--app-bg) !important;
        color: var(--app-text);
    }

    #layoutSidenav_content main {
        background: transparent !important;
    }

    #layoutSidenav #layoutSidenav_nav {
        display: none !important;
    }

    #layoutSidenav #layoutSidenav_content {
        margin-left: 0 !important;
        width: 100% !important;
    }

    .sb-nav-fixed #layoutSidenav #layoutSidenav_content {
        padding-left: 0 !important;
        top: 56px;
    }

    .sb-sidenav-toggled #layoutSidenav #layoutSidenav_content:before {
        display: none !important;
    }

    .breadcrumb-item,
    .breadcrumb-item a,
    .text-muted {
        color: var(--app-muted) !important;
    }

    .card {
        background: var(--app-panel) !important;
        border: 1px solid var(--app-border) !important;
        box-shadow: 0 4px 10px rgba(30, 58, 138, 0.05);
        border-radius: 12px;
    }

    .card .card-header {
        background: var(--app-panel-soft) !important;
        color: var(--app-text-strong) !important;
        border-bottom: 1px solid var(--app-border) !important;
        font-weight: 600;
    }

    .card .card-body,
    .card .card-footer {
        background: transparent !important;
        color: var(--app-text) !important;
    }

    .table,
    .table td,
    .table th {
        color: var(--app-text) !important;
        border-color: #e2e8f0 !important;
    }

    .table thead th,
    #datatablesSimple thead th,
    .user-table th,
    .log-table th,
    .projects-table thead,
    .barangay-table thead {
        background: #eff6ff !important;
        color: #1e3a8a !important;
        border-color: var(--app-border) !important;
    }

    .table tbody tr:nth-child(even),
    #datatablesSimple tbody tr:nth-child(even),
    .user-table tbody tr:nth-child(even),
    .log-table tbody tr:nth-child(even) {
        background: #f8fbff !important;
    }

    .table tbody tr:hover,
    #datatablesSimple tbody tr:hover,
    .user-table tbody tr:hover,
    .log-table tbody tr:hover,
    .projects-table tbody tr:hover,
    .barangay-table tbody tr:hover {
        background: #f1f6ff !important;
    }

    .btn-primary,
    .btn-login,
    .btn-register,
    .btn-add,
    .btn-export,
    .btn-all-users,
    .btn-apply {
        background: linear-gradient(180deg, #74a9fb 0%, #5f9af7 100%) !important;
        border-color: #5f9af7 !important;
        color: #ffffff !important;
    }

    .btn-primary:hover,
    .btn-login:hover,
    .btn-register:hover,
    .btn-add:hover,
    .btn-export:hover,
    .btn-all-users:hover,
    .btn-apply:hover {
        background: linear-gradient(180deg, #5f9af7 0%, #4a89ee 100%) !important;
        border-color: #4a89ee !important;
        color: #ffffff !important;
    }

    .btn-secondary,
    .btn-cancel,
    .btn-reset {
        background: #94a3b8 !important;
        border-color: #94a3b8 !important;
        color: #ffffff !important;
    }

    .btn-secondary:hover,
    .btn-cancel:hover,
    .btn-reset:hover {
        background: #7c8da6 !important;
        border-color: #7c8da6 !important;
        color: #ffffff !important;
    }

    .btn-outline-primary {
        border-color: #3b82f6 !important;
        color: #2563eb !important;
    }

    .btn-outline-primary:hover {
        background: #3b82f6 !important;
        color: #ffffff !important;
    }

    .btn-outline-success {
        border-color: #0ea5e9 !important;
        color: #0284c7 !important;
    }

    .btn-outline-success:hover {
        background: #0ea5e9 !important;
        color: #ffffff !important;
    }

    .form-control,
    .form-select,
    .datatable-selector,
    .datatable-input,
    .user-table select,
    .user-table input {
        background: #ffffff !important;
        border-color: #cbd5e1 !important;
        color: var(--app-text) !important;
        border-radius: 8px !important;
    }

    .form-control:focus,
    .form-select:focus,
    .datatable-selector:focus,
    .datatable-input:focus {
        border-color: #60a5fa !important;
        box-shadow: 0 0 0 3px rgba(96, 165, 250, 0.2) !important;
    }

    .status-online,
    .badge-session,
    .badge-authentication,
    .badge-create,
    .badge-export,
    .badge-import,
    .badge-read {
        background-color: var(--app-primary-soft) !important;
        color: #1e3a8a !important;
        border: 1px solid #c7d9ff;
    }

    .switch .slider {
        background: #c7d7f7 !important;
    }

    .switch input:checked + .slider {
        background: #60a5fa !important;
    }

    .modal-content,
    .filter-section,
    .projects-container,
    .barangay-container,
    .form-container,
    .register-card,
    .login-card {
        border-color: var(--app-border) !important;
        background: var(--app-panel) !important;
    }

    .section-header,
    .page-title-section,
    .stats-header {
        background: var(--app-panel-soft) !important;
        border-color: var(--app-border) !important;
        color: var(--app-text-strong) !important;
    }

</style>
<nav class="sb-topnav navbar navbar-expand navbar-light d-flex justify-content-between align-items-center">
    <!-- Left Side: Brand and Sidebar Toggle -->
    <div class="d-flex align-items-center">
        <a class="navbar-brand ps-3" href="<?php echo $dashboard_path; ?>">
            <i class="fas fa-home me-2"></i>AIP Barangay
        </a>
        
    </div>
    
    <!-- Center: Municipality Title -->
    <div class="d-flex align-items-center flex-grow-1 justify-content-center">
        <div class="navbar-title">MUNICIPALITY OF LIAN</div>
    </div>
    
    <!-- Right Side: User Dropdown -->
    <ul class="navbar-nav me-3 me-lg-4">
        <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle" id="navbarDropdown" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                <i class="fas fa-user fa-fw"></i>
            </a>
            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="navbarDropdown">
                <li><a class="dropdown-item" href="#!"><i class="fas fa-cog me-2"></i>Settings</a></li>
                <li><a class="dropdown-item" href="#!"><i class="fas fa-history me-2"></i>Activity Log</a></li>
                <li><hr class="dropdown-divider" /></li>
                <li><a class="dropdown-item" href="<?php echo $logout_path; ?>"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
            </ul>
        </li>
    </ul>
</nav>

