<?php
session_start();
// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../Pages/Login.php');
    exit();
}

// Get user role from session
$user_role = isset($_SESSION['user_role']) ? $_SESSION['user_role'] : 'user';
$is_admin = ($user_role === 'admin');

// Connect to database
require_once '../../Database/connection.php';
require_once '../../Controllers/Security.php';
$conn = getDB();
$csrf_token = getCsrfToken();

// Get logged-in user's barangay_id (for barangay users: can only edit own barangay's AIP)
$user_barangay_id = null;
if (!$is_admin && isset($_SESSION['user_id'])) {
    try {
        $stmt_user = $conn->prepare("SELECT barangay_id FROM users WHERE id = ?");
        $stmt_user->execute([$_SESSION['user_id']]);
        $row = $stmt_user->fetch();
        if ($row && !empty($row['barangay_id'])) {
            $user_barangay_id = (int) $row['barangay_id'];
        }
    } catch (PDOException $e) { /* ignore */ }
}
$show_actions_column = $is_admin || $user_barangay_id;

// Get filter parameters
$filter_year = $_GET['year'] ?? '';
$filter_office = $_GET['office'] ?? '';
$search = $_GET['search'] ?? '';

// Build query (barangay user: only their barangay's projects)
$query = "
    SELECT 
        p.*,
        b.barangay_name
    FROM all_projects p
    LEFT JOIN all_barangay b ON p.barangay_id = b.id
    WHERE 1=1
";

$params = [];

if (!$is_admin && $user_barangay_id !== null) {
    $query .= " AND p.barangay_id = ?";
    $params[] = $user_barangay_id;
}

if (!empty($filter_year)) {
    $query .= " AND YEAR(p.start_date) = ?";
    $params[] = $filter_year;
}

if (!empty($filter_office)) {
    $query .= " AND p.implementing_office LIKE ?";
    $params[] = '%' . $filter_office . '%';
}

if (!empty($search)) {
    $query .= " AND (
        p.aip_reference_code LIKE ? OR 
        p.ppa_description LIKE ? OR 
        p.implementing_office LIKE ?
    )";
    $search_param = '%' . $search . '%';
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
}

$query .= " ORDER BY p.created_at DESC";

try {
    $stmt = $conn->prepare($query);
    $stmt->execute($params);
    $projects = $stmt->fetchAll();
    
    // Get distinct years for filter (barangay user: only their barangay's data)
    $years_query = "SELECT DISTINCT YEAR(start_date) as year FROM all_projects WHERE start_date IS NOT NULL";
    $years_params = [];
    if (!$is_admin && $user_barangay_id !== null) {
        $years_query .= " AND barangay_id = ?";
        $years_params[] = $user_barangay_id;
    }
    $years_query .= " ORDER BY year DESC";
    $years_stmt = $conn->prepare($years_query);
    $years_stmt->execute($years_params);
    $years = $years_stmt->fetchAll(PDO::FETCH_COLUMN);
    
    // Get distinct offices for filter (barangay user: only their barangay's data)
    $offices_query = "SELECT DISTINCT implementing_office FROM all_projects WHERE implementing_office IS NOT NULL AND implementing_office != ''";
    $offices_params = [];
    if (!$is_admin && $user_barangay_id !== null) {
        $offices_query .= " AND barangay_id = ?";
        $offices_params[] = $user_barangay_id;
    }
    $offices_query .= " ORDER BY implementing_office";
    $offices_stmt = $conn->prepare($offices_query);
    $offices_stmt->execute($offices_params);
    $offices = $offices_stmt->fetchAll(PDO::FETCH_COLUMN);
    
} catch (PDOException $e) {
    $projects = [];
    $years = [];
    $offices = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <meta name="description" content="AIP Barangay Management System" />
    <meta name="author" content="AIP Barangay" />
    <title>All Projects - AIP Barangay Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/simple-datatables@7.1.2/dist/style.min.css" rel="stylesheet" />
    <link href="../../Template/Bootstrap-Dashboard/css/styles.css" rel="stylesheet" />
    <script src="https://use.fontawesome.com/releases/v6.3.0/js/all.js" crossorigin="anonymous"></script>
    <style>
        /* A5C89E accent */
        :root {
            --primary-color: #A5C89E;
            --primary-dark: #8fb886;
            --primary-light: #ebebeb;
            --success-color: #A5C89E;
            --success-dark: #8fb886;
            --warning-color: #f59e0b;
            --danger-color: #ef4444;
            --info-color: #A5C89E;
            --gray-50: #f9fafb;
            --gray-100: #f3f4f6;
            --gray-200: #e5e7eb;
            --gray-300: #d1d5db;
            --gray-400: #9ca3af;
            --gray-500: #6b7280;
            --gray-600: #4b5563;
            --gray-700: #374151;
            --gray-800: #1f2937;
            --shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
            --shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1), 0 1px 2px 0 rgba(0, 0, 0, 0.06);
            --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
            --shadow-xl: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }
        
        body {
            background: #e8e8e8;
        }
        
        /* Page Title Section */
        .page-title-section {
            background: #f2f2f2;
            padding: 20px 30px;
            border-radius: 12px;
            box-shadow: var(--shadow);
            margin-bottom: 25px;
            border: 1px solid #c4c4c4;
        }
        
        .page-title-section h2 { color: #333; }
        .page-title-section h2 i { color: #5a735c; }
        
        .page-title-section h2 {
            font-size: 2rem;
            font-weight: 700;
            color: var(--gray-800);
            margin: 0;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .page-title-section h2 i {
            color: var(--primary-color);
        }
        
        /* Projects Container */
        .projects-container {
            background: #f2f2f2;
            border-radius: 16px;
            box-shadow: var(--shadow-lg);
            padding: 35px;
            border: 1px solid #c4c4c4;
        }
        
        /* Filters Section */
        .filters-section {
            display: flex;
            gap: 18px;
            margin-bottom: 30px;
            flex-wrap: wrap;
            align-items: flex-end;
            background: #ebebeb;
            padding: 25px;
            border-radius: 12px;
            border: 2px dashed #bdbdbd;
        }
        
        .filter-group {
            flex: 1;
            min-width: 220px;
        }
        
        .filter-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--gray-700);
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        
        .filter-group label i {
            color: var(--primary-color);
            font-size: 0.85rem;
        }
        
        .filter-group select,
        .filter-group input {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid var(--gray-300);
            border-radius: 10px;
            background: white;
            font-size: 0.95rem;
            transition: all 0.3s ease;
            color: var(--gray-700);
        }
        
        .filter-group select:focus,
        .filter-group input:focus {
            border-color: #A5C89E;
            outline: none;
            box-shadow: 0 0 0 3px rgba(165,200,158,0.3);
        }
        
        .filter-group select:hover,
        .filter-group input:hover {
            border-color: var(--primary-light);
        }
        
        .action-buttons {
            display: flex;
            gap: 12px;
            margin-left: auto;
            flex-wrap: wrap;
        }
        
        /* Modern Buttons */
        .btn-add {
            background: #A5C89E;
            color: #1a1a1a;
            border: none;
            padding: 12px 24px;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 10px;
            transition: all 0.3s ease;
            box-shadow: var(--shadow-md);
            text-decoration: none;
        }
        
        .btn-add:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
            color: white;
        }
        
        .btn-add:active {
            transform: translateY(0);
        }
        
        .btn-add i {
            font-size: 1rem;
        }
        
        .btn-export {
            background: #8fb886;
            color: #1a1a1a;
            border: none;
            padding: 12px 24px;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 10px;
            transition: all 0.3s ease;
            box-shadow: var(--shadow-md);
        }
        
        .btn-export:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
            color: white;
        }
        
        .btn-export:active {
            transform: translateY(0);
        }
        
        .btn-export i {
            font-size: 1rem;
        }
        
        .btn-delete-selected {
            align-items: center;
            gap: 8px;
            padding: 12px 24px;
            border-radius: 10px;
            font-weight: 600;
            box-shadow: var(--shadow-md);
        }
        
        .btn-delete-selected:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }
        
        /* Projects Table */
        .projects-table-wrapper {
            overflow-x: auto;
            margin-top: 25px;
            width: 100%;
            border-radius: 12px;
            box-shadow: var(--shadow);
        }
        
        .projects-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            min-width: <?php echo $is_admin ? '2220px' : '2050px'; ?>;
        }
        
        .col-check {
            width: 50px;
            min-width: 50px;
            text-align: center;
            vertical-align: middle;
        }
        
        .col-check input[type="checkbox"] {
            width: 18px;
            height: 18px;
            cursor: pointer;
        }
        
        .projects-table thead {
            background: #A5C89E;
            color: #1a1a1a;
        }
        
        .projects-table thead tr {
            display: table;
            width: 100%;
            table-layout: fixed;
        }
        
        .projects-table tbody {
            display: table;
            width: 100%;
            table-layout: fixed;
        }
        
        .projects-table tbody tr {
            display: table;
            width: 100%;
            table-layout: fixed;
        }
        
        .projects-table th {
            padding: 18px 12px;
            text-align: left;
            font-weight: 700;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            white-space: normal;
            line-height: 1.4;
            word-wrap: break-word;
            vertical-align: middle;
            border-bottom: 3px solid rgba(255, 255, 255, 0.2);
        }
        
        .projects-table th:first-child {
            border-top-left-radius: 12px;
        }
        
        .projects-table th:last-child {
            border-top-right-radius: 12px;
        }
        
        .projects-table td {
            padding: 16px 12px;
            border-bottom: 1px solid var(--gray-200);
            font-size: 0.9rem;
            color: var(--gray-700);
            word-wrap: break-word;
            vertical-align: middle;
        }
        
        .projects-table tbody tr {
            background: #f2f2f2;
            transition: all 0.3s ease;
            color: #333;
        }
        
        .projects-table tbody tr:nth-child(even) {
            background: #ebebeb;
        }
        
        .projects-table tbody tr:hover {
            background: #e0ebe0;
            transform: scale(1.005);
            box-shadow: var(--shadow-md);
            position: relative;
            z-index: 1;
        }
        
        .projects-table tbody tr:last-child td {
            border-bottom: none;
        }
        
        .projects-table tbody tr:last-child td:first-child {
            border-bottom-left-radius: 12px;
        }
        
        .projects-table tbody tr:last-child td:last-child {
            border-bottom-right-radius: 12px;
        }
        
        /* Column Widths */
        .col-reference {
            width: 180px;
            min-width: 180px;
            font-weight: 600;
        }
        
        /* Blue color only for table body cells, not header */
        .projects-table tbody .col-reference {
            color: #5a6268;
        }
        
        .col-description {
            width: 350px;
            min-width: 350px;
        }
        
        .col-office {
            width: 180px;
            min-width: 180px;
        }
        
        .col-barangay {
            width: 150px;
            min-width: 150px;
        }
        
        /* Bold only for table body cells, not header */
        .projects-table tbody .col-barangay {
            font-weight: 600;
        }
        
        .col-date {
            width: 130px;
            min-width: 130px;
        }
        
        /* Gray color only for table body cells, not header */
        .projects-table tbody .col-date {
            color: var(--gray-600);
        }
        
        .col-output {
            width: 280px;
            min-width: 280px;
        }
        
        .col-funding {
            width: 140px;
            min-width: 140px;
        }
        
        .col-money {
            width: 160px;
            min-width: 160px;
        }
        
        .col-total {
            width: 160px;
            min-width: 160px;
        }
        
        /* Background only for table body cells, not header */
        .projects-table tbody .col-total {
            background: #e7f0ff !important;
            color: #1e3a8a !important;
        }
        
        /* Alert Messages */
        .alert {
            padding: 16px 20px;
            margin-bottom: 25px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: 500;
            box-shadow: var(--shadow);
            animation: slideInDown 0.4s ease;
        }
        
        @keyframes slideInDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .alert i {
            font-size: 1.2rem;
        }
        
        .alert-success {
            background: #d1fae5;
            color: #065f46;
            border: 2px solid #6ee7b7;
        }
        
        .alert-danger {
            background: #fee2e2;
            color: #991b1b;
            border: 2px solid #fca5a5;
        }
        
        /* Money Format */
        .money-format {
            text-align: right;
        }
        
        /* Money format styling only for table body cells, not header */
        .projects-table tbody .money-format {
            font-family: 'Courier New', monospace;
            font-weight: 600;
            color: var(--gray-800);
        }
        
        /* Action Buttons in Table */
        .col-actions {
            text-align: center;
        }
        
        .col-actions .btn {
            transition: all 0.3s ease;
            border-radius: 8px;
            padding: 6px 12px;
            box-shadow: var(--shadow-sm);
        }
        
        .col-actions .btn:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }
        
        .col-actions .btn-primary {
            background: var(--info-color);
            border-color: var(--info-color);
        }
        
        .col-actions .btn-danger {
            background: var(--danger-color);
            border-color: var(--danger-color);
        }
        
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 60px 40px;
            color: var(--gray-500);
        }
        
        .empty-state i {
            font-size: 4rem;
            color: var(--gray-300);
            margin-bottom: 20px;
        }
        
        .empty-state h3 {
            font-size: 1.5rem;
            color: var(--gray-600);
            margin-bottom: 10px;
        }
        
        .empty-state p {
            color: var(--gray-500);
        }
        
        /* Loading Animation */
        @keyframes shimmer {
            0% {
                background-position: -1000px 0;
            }
            100% {
                background-position: 1000px 0;
            }
        }
        
        .loading {
            animation: shimmer 2s infinite;
            background: linear-gradient(to right, var(--gray-200) 4%, var(--gray-300) 25%, var(--gray-200) 36%);
            background-size: 1000px 100%;
        }
        
        /* Responsive Design */
        @media (max-width: 768px) {
            .filters-section {
                flex-direction: column;
                padding: 20px;
            }
            
            .filter-group {
                min-width: 100%;
            }
            
            .action-buttons {
                margin-left: 0;
                width: 100%;
            }
            
            .action-buttons button {
                flex: 1;
            }
            
            .projects-table {
                font-size: 0.8rem;
            }
            
            .projects-container {
                padding: 20px;
            }
        }
        
        /* Scrollbar Styling */
        .projects-table-wrapper::-webkit-scrollbar {
            height: 10px;
        }
        
        .projects-table-wrapper::-webkit-scrollbar-track {
            background: var(--gray-100);
            border-radius: 10px;
        }
        
        .projects-table-wrapper::-webkit-scrollbar-thumb {
            background: var(--gray-400);
            border-radius: 10px;
        }
        
        .projects-table-wrapper::-webkit-scrollbar-thumb:hover {
            background: var(--gray-500);
        }

        /* Light theme override (match app-wide palette) */
        :root {
            --primary-color: #dce8ff;
            --primary-dark: #c8d9ff;
            --primary-light: #eef4ff;
            --success-color: #dce8ff;
            --success-dark: #c8d9ff;
            --info-color: #dce8ff;
        }

        body { background: #f5f8fe !important; }

        .page-title-section,
        .projects-container {
            background: #ffffff !important;
            border-color: #dce7f7 !important;
            box-shadow: 0 4px 10px rgba(30, 58, 138, 0.05) !important;
        }

        .page-title-section h2,
        .page-title-section h2 i {
            color: #1e293b !important;
        }

        .filters-section {
            background: #f8fbff !important;
            border: 1px dashed #c8d9ff !important;
        }

        .filter-group label,
        .filter-group label i {
            color: #334155 !important;
        }

        .filter-group select,
        .filter-group input {
            border-color: #cbd5e1 !important;
            background: #ffffff !important;
            color: #334155 !important;
        }

        .filter-group select:focus,
        .filter-group input:focus {
            border-color: #60a5fa !important;
            box-shadow: 0 0 0 3px rgba(96, 165, 250, 0.2) !important;
        }

        .btn-add,
        .btn-export {
            background: linear-gradient(180deg, #74a9fb 0%, #5f9af7 100%) !important;
            border: 1px solid #5f9af7 !important;
            color: #ffffff !important;
        }

        .btn-add:hover,
        .btn-export:hover {
            background: linear-gradient(180deg, #5f9af7 0%, #4a89ee 100%) !important;
            color: #ffffff !important;
        }

        .projects-table {
            background: #ffffff !important;
        }

        .projects-table thead {
            background: #eff6ff !important;
            border-bottom-color: #dce7f7 !important;
            color: #1e3a8a !important;
        }

        .projects-table tbody tr {
            background: #ffffff !important;
        }

        .projects-table tbody tr:nth-child(even) {
            background: #f8fbff !important;
        }

        .projects-table tbody tr:hover {
            background: #f1f6ff !important;
        }

        .projects-table td {
            border-bottom-color: #e2e8f0 !important;
            color: #334155 !important;
        }

        .btn-delete-selected {
            border-color: #fca5a5 !important;
            background: #fee2e2 !important;
            color: #991b1b !important;
        }

        .btn-delete-selected:hover {
            background: #fecaca !important;
            color: #991b1b !important;
        }

        /* Force bold text for readability (exclude icon glyphs) */
        body.sb-nav-fixed *:not(i):not(svg):not(path) {
            font-weight: 700 !important;
        }

        main > .container-fluid {
            padding-left: 8px !important;
            padding-right: 8px !important;
        }

        @media (min-width: 768px) {
            main > .container-fluid {
                padding-left: 14px !important;
                padding-right: 14px !important;
            }
        }
    </style>
</head>
<body class="sb-nav-fixed">
    <?php include __DIR__ . '/../Admin/Layouts/navbar.php'; ?>

    <main>
        <div class="container-fluid px-2 px-md-3">
                    <!-- Page Title and Breadcrumbs -->
                    <div class="d-flex justify-content-between align-items-center mb-4 page-title-section">
                        <div>
                            <h2 class="mb-0">
                                <i class="fas fa-list-alt"></i>
                                AIP Projects List
                            </h2>
                        </div>
                        <nav aria-label="breadcrumb">
                            <ol class="breadcrumb mb-0" style="background: transparent;">
                                <li class="breadcrumb-item"><a href="landing.php"><i class="fas fa-home"></i></a></li>
                                <li class="breadcrumb-item"><a href="landing.php">Home</a></li>
                                <li class="breadcrumb-item active">View AIP Entries</li>
                            </ol>
                        </nav>
                    </div>

                    <!-- Projects Container -->
                    <div class="projects-container">
                        <?php if (isset($_GET['success']) && $_GET['success'] !== '1'): ?>
                            <div class="alert alert-success" role="alert">
                                <i class="fas fa-check-circle"></i>
                                <span><?php echo htmlspecialchars(urldecode($_GET['success'])); ?></span>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (isset($_GET['error'])): ?>
                            <div class="alert alert-danger" role="alert">
                                <i class="fas fa-exclamation-circle"></i>
                                <span><?php echo htmlspecialchars(urldecode($_GET['error'])); ?></span>
                            </div>
                        <?php endif; ?>
                        
                        <!-- Filters and Actions -->
                        <form method="GET" action="" id="filterForm">
                            <div class="filters-section">
                                <div class="filter-group">
                                    <label for="filterYear">
                                        <i class="fas fa-calendar-alt"></i>
                                        Filter by Year
                                    </label>
                                    <select id="filterYear" name="year" class="form-control" onchange="document.getElementById('filterForm').submit();">
                                        <option value="">All Years</option>
                                        <?php foreach ($years as $year): ?>
                                            <option value="<?php echo $year; ?>" <?php echo $filter_year == $year ? 'selected' : ''; ?>>
                                                <?php echo $year; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="filter-group">
                                    <label for="filterOffice">
                                        <i class="fas fa-building"></i>
                                        Filter by Office
                                    </label>
                                    <select id="filterOffice" name="office" class="form-control" onchange="document.getElementById('filterForm').submit();">
                                        <option value="">All Offices</option>
                                        <?php foreach ($offices as $office): ?>
                                            <option value="<?php echo htmlspecialchars($office); ?>" <?php echo $filter_office == $office ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($office); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="filter-group">
                                    <label for="searchProjects">
                                        <i class="fas fa-search"></i>
                                        Search
                                    </label>
                                    <input type="text" id="searchProjects" name="search" class="form-control" placeholder="Search projects..." value="<?php echo htmlspecialchars($search); ?>">
                                </div>
                                
                                <div class="action-buttons">
                                    <?php if ($is_admin): ?>
                                    <button type="button" class="btn btn-danger btn-delete-selected" id="btnDeleteSelected" style="display: none;" onclick="confirmDeleteSelected()">
                                        <i class="fas fa-trash-alt"></i>
                                        Delete Selected
                                    </button>
                                    <?php endif; ?>
                                    <?php if (!$is_admin): ?>
                                    <button type="button" class="btn-add" onclick="addNewRow()">
                                        <i class="fas fa-plus-circle"></i>
                                        Add New Project
                                    </button>
                                    <?php endif; ?>
                                    <button type="button" class="btn-export" onclick="exportToExcel()">
                                        <i class="fas fa-file-excel"></i>
                                        Export to Excel
                                    </button>
                                </div>
                            </div>
                            <button type="submit" style="display: none;"></button>
                        </form>

                        <?php if ($is_admin): ?>
                        <form id="bulkDeleteForm" method="POST" action="delete_projects_bulk.php" style="display: none;">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES); ?>">
                            <input type="hidden" name="ids" id="bulkDeleteIds" value="">
                        </form>
                        <?php endif; ?>

                        <form id="singleDeleteForm" method="POST" action="delete_project.php" style="display: none;">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES); ?>">
                            <input type="hidden" name="id" id="singleDeleteId" value="">
                        </form>
                        
                        <!-- Projects Table -->
                        <div class="projects-table-wrapper">
                            <table class="projects-table">
                                <thead>
                                    <tr>
                                        <?php if ($is_admin): ?>
                                        <th class="col-check" title="Check all">
                                            <input type="checkbox" id="checkAll" title="Check all">
                                        </th>
                                        <?php endif; ?>
                                        <th class="col-reference">AIP<br>REFERENCE<br>CODE</th>
                                        <th class="col-description">PROGRAM/<br>PROJECT/<br>ACTIVITY<br>DESCRIPTION</th>
                                        <th class="col-office">IMPLEMENTING<br>OFFICE/<br>DEPARTMENT</th>
                                        <th class="col-barangay">BARANGAY</th>
                                        <th class="col-date">START<br>DATE</th>
                                        <th class="col-date">COMPLETION<br>DATE</th>
                                        <th class="col-output">EXPECTED<br>OUTPUT</th>
                                        <th class="col-funding">FUNDING<br>SOURCE</th>
                                        <th class="col-money">PERSONAL<br>SERVICES<br>(PS)</th>
                                        <th class="col-money">MOOE</th>
                                        <th class="col-money">CAPITAL<br>OUTLAY</th>
                                        <th class="col-money">FINANCIAL<br>EXPENSES</th>
                                        <th class="col-total">TOTAL</th>
                                        <?php if ($show_actions_column): ?>
                                        <th class="col-actions" style="width: 120px; min-width: 120px;">ACTIONS</th>
                                        <?php endif; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($projects)): ?>
                                        <tr>
                                            <td colspan="<?php echo $is_admin ? '15' : ($show_actions_column ? '14' : '13'); ?>" class="empty-state">
                                                <div>
                                                    <i class="fas fa-folder-open"></i>
                                                    <h3>No Projects Found</h3>
                                                    <p>There are no projects matching your search criteria.</p>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($projects as $project): ?>
                                            <tr>
                                                <?php if ($is_admin): ?>
                                                <td class="col-check">
                                                    <input type="checkbox" class="project-check" name="project_ids[]" value="<?php echo (int)$project['id']; ?>">
                                                </td>
                                                <?php endif; ?>
                                                <td class="col-reference"><?php echo htmlspecialchars($project['aip_reference_code'] ?? 'N/A'); ?></td>
                                                <td class="col-description"><?php echo htmlspecialchars($project['ppa_description'] ?? 'N/A'); ?></td>
                                                <td class="col-office"><?php echo htmlspecialchars($project['implementing_office'] ?? 'N/A'); ?></td>
                                                <td class="col-barangay"><?php echo htmlspecialchars($project['barangay_name'] ?? 'N/A'); ?></td>
                                                <td class="col-date"><?php echo $project['start_date'] ? date('Y-m-d', strtotime($project['start_date'])) : 'N/A'; ?></td>
                                                <td class="col-date"><?php echo $project['completion_date'] ? date('Y-m-d', strtotime($project['completion_date'])) : 'N/A'; ?></td>
                                                <td class="col-output"><?php echo htmlspecialchars($project['expected_output'] ?? 'N/A'); ?></td>
                                                <td class="col-funding"><?php echo htmlspecialchars($project['funding_source'] ?? 'N/A'); ?></td>
                                                <td class="col-money money-format"><?php echo 'P' . number_format($project['personal_services'] ?? 0, 2); ?></td>
                                                <td class="col-money money-format"><?php echo 'P' . number_format($project['mooe'] ?? 0, 2); ?></td>
                                                <td class="col-money money-format"><?php echo 'P' . number_format($project['capital_outlay'] ?? 0, 2); ?></td>
                                                <td class="col-money money-format"><?php echo 'P' . number_format($project['financial_expences'] ?? 0, 2); ?></td>
                                                <td class="col-total money-format"><strong><?php echo 'P' . number_format($project['total'] ?? 0, 2); ?></strong></td>
                                                <?php if ($show_actions_column): ?>
                                                <?php
                                                    $can_edit = $is_admin || ($user_barangay_id && (int)($project['barangay_id'] ?? 0) === $user_barangay_id);
                                                ?>
                                                <td class="col-actions">
                                                    <div style="display: flex; gap: 5px;">
                                                        <?php if ($can_edit): ?>
                                                        <a href="edit_aip_entry.php?id=<?php echo $project['id']; ?>" class="btn btn-sm btn-primary" title="Edit" style="padding: 5px 10px;">
                                                            <i class="fas fa-edit"></i>
                                                        </a>
                                                        <a href="delete_project.php" class="btn btn-sm btn-danger btn-delete-one" title="Delete" data-id="<?php echo (int)$project['id']; ?>" data-title="<?php echo htmlspecialchars($project['ppa_description'] ?? 'AIP', ENT_QUOTES); ?>" style="padding: 5px 10px;">
                                                            <i class="fas fa-trash"></i>
                                                        </a>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                                <?php endif; ?>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
        </div>
    </main>

    <?php include __DIR__ . '/../Admin/Layouts/footer.php'; ?>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
    <script src="../../Template/Bootstrap-Dashboard/js/scripts.js"></script>
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <script>
        const isAdminUser = <?php echo $is_admin ? 'true' : 'false'; ?>;
        const currentUserBarangayId = <?php echo $user_barangay_id !== null ? (int)$user_barangay_id : 'null'; ?>;

        // Show SweetAlert when redirected after submitting AIP entry
        (function() {
            const params = new URLSearchParams(window.location.search);
            if (params.get('success') === '1') {
                Swal.fire({
                    title: 'AIP Submitted',
                    text: 'Your AIP entry has been submitted successfully.',
                    icon: 'success',
                    confirmButtonText: 'OK',
                    confirmButtonColor: '#174A74'
                }).then(function() {
                    // Remove success=1 from URL so refresh doesn't show alert again
                    params.delete('success');
                    const newUrl = params.toString() ? (window.location.pathname + '?' + params.toString()) : window.location.pathname;
                    window.history.replaceState({}, document.title, newUrl);
                });
            }
        })();
        
        // Search functionality
        document.getElementById('searchProjects').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                document.getElementById('filterForm').submit();
            }
        });
        
        const navbarSearch = document.getElementById('navbarSearch');
        if (navbarSearch) {
            navbarSearch.addEventListener('keypress', function(e) {
                if (e.key === 'Enter') {
                    const searchProjects = document.getElementById('searchProjects');
                    if (searchProjects) {
                        searchProjects.value = this.value;
                        const filterForm = document.getElementById('filterForm');
                        if (filterForm) {
                            filterForm.submit();
                        }
                    }
                }
            });
        }
        
        function addNewRow() {
            window.location.href = 'add_aip_entry.php';
        }
        
        // Single AIP delete: confirm with SweetAlert then go to delete_project.php
        document.querySelectorAll('.btn-delete-one').forEach(function(btn) {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                const id = this.getAttribute('data-id');
                const title = this.getAttribute('data-title') || 'this AIP entry';
                Swal.fire({
                    title: 'Delete this AIP entry?',
                    html: 'You are about to delete: <strong>' + (title.length > 50 ? title.substring(0, 50) + '...' : title) + '</strong>. This cannot be undone.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#dc3545',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Yes, delete it'
                }).then(function(result) {
                    if (result.isConfirmed && id) {
                        document.getElementById('singleDeleteId').value = id;
                        document.getElementById('singleDeleteForm').submit();
                    }
                });
            });
        });
        
        <?php if ($is_admin): ?>
        // Check all / Uncheck all
        const checkAll = document.getElementById('checkAll');
        const projectChecks = document.querySelectorAll('.project-check');
        const btnDeleteSelected = document.getElementById('btnDeleteSelected');
        
        if (checkAll) {
            checkAll.addEventListener('change', function() {
                projectChecks.forEach(function(cb) { cb.checked = checkAll.checked; });
                toggleDeleteButton();
            });
        }
        
        projectChecks.forEach(function(cb) {
            cb.addEventListener('change', function() {
                if (checkAll) {
                    checkAll.checked = projectChecks.length === document.querySelectorAll('.project-check:checked').length;
                }
                toggleDeleteButton();
            });
        });
        
        function toggleDeleteButton() {
            const n = document.querySelectorAll('.project-check:checked').length;
            if (btnDeleteSelected) btnDeleteSelected.style.display = n > 0 ? 'inline-flex' : 'none';
        }
        
        function confirmDeleteSelected() {
            const ids = Array.from(document.querySelectorAll('.project-check:checked')).map(function(cb) { return cb.value; });
            if (!ids.length) return;
            Swal.fire({
                title: 'Delete selected AIP entries?',
                html: 'You are about to delete <strong>' + ids.length + '</strong> project(s). This action cannot be undone.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, delete them'
            }).then(function(result) {
                if (result.isConfirmed) {
                    document.getElementById('bulkDeleteIds').value = ids.join(',');
                    document.getElementById('bulkDeleteForm').submit();
                }
            });
        }
        <?php endif; ?>
        
        function exportToExcel() {
            const currentParams = new URLSearchParams(window.location.search);
            const exportParams = new URLSearchParams();

            if (currentParams.get('year')) {
                exportParams.set('year', currentParams.get('year'));
            }

            let exportUrl = '';
            if (isAdminUser) {
                exportParams.set('download', '1');
                exportUrl = 'export_projects.php';
            } else {
                if (!currentUserBarangayId) {
                    Swal.fire({
                        title: 'Export Failed',
                        text: 'Your account is not linked to a barangay.',
                        icon: 'error',
                        confirmButtonColor: '#174A74'
                    });
                    return;
                }
                exportParams.set('id', String(currentUserBarangayId));
                exportUrl = 'export_barangay.php';
            }

            const query = exportParams.toString();
            const finalUrl = query ? (exportUrl + '?' + query) : exportUrl;

            Swal.fire({
                title: 'Generating Excel File',
                text: 'Please wait while your download is starting...',
                icon: 'info',
                allowOutsideClick: false,
                allowEscapeKey: false,
                showConfirmButton: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            setTimeout(() => {
                const downloadLink = document.createElement('a');
                downloadLink.href = finalUrl;
                downloadLink.style.display = 'none';
                document.body.appendChild(downloadLink);
                downloadLink.click();
                document.body.removeChild(downloadLink);

                Swal.close();
            }, 250);
        }
    </script>
</body>
</html>

