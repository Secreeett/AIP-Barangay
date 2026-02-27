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
$conn = getDB();

// Get all barangays with project counts
try {
    $stmt = $conn->query("
        SELECT 
            b.id,
            b.barangay_name,
            COUNT(p.id) as project_count
        FROM all_barangay b
        LEFT JOIN All_projects p ON b.id = p.barangay_id
        GROUP BY b.id, b.barangay_name
        ORDER BY b.barangay_name ASC
    ");
    $barangays = $stmt->fetchAll();
} catch (PDOException $e) {
    $barangays = [];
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
    <title>All Barangay - AIP Barangay Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/simple-datatables@7.1.2/dist/style.min.css" rel="stylesheet" />
    <link href="../../Template/Bootstrap-Dashboard/css/styles.css" rel="stylesheet" />
    <script src="https://use.fontawesome.com/releases/v6.3.0/js/all.js" crossorigin="anonymous"></script>
    <style>
        /* A5C89E accent */
        :root {
            --barangay-light: #f2f2f2;
            --barangay-accent: #A5C89E;
            --barangay-accent-dark: #8fb886;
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
        
        .page-title-section h2 {
            font-size: 2rem;
            font-weight: 700;
            color: #333;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .page-title-section h2 i {
            color: #333;
        }
        
        /* Barangay Cards Container */
        .barangay-container {
            background: #f2f2f2;
            border-radius: 16px;
            box-shadow: var(--shadow-lg);
            padding: 35px;
            border: 1px solid #c4c4c4;
        }
        
        /* View Toggle Buttons */
        .view-toggle {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            justify-content: flex-end;
        }
        
        .view-btn {
            padding: 10px 20px;
            border: 2px solid #A5C89E;
            background: #f2f2f2;
            color: #000;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .view-btn:hover {
            background: #A5C89E;
            color: #1a1a1a;
            border-color: #A5C89E;
        }
        
        .view-btn.active {
            background: #8fb886;
            color: #1a1a1a;
            border-color: #8fb886;
        }
        
        .view-btn i {
            font-size: 1.1rem;
        }
        
        /* Stats Header */
        .stats-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px;
            background: linear-gradient(135deg, #A5C89E 0%, #ebebeb 100%);
            border-radius: 12px;
            margin-bottom: 30px;
            color: #333;
            box-shadow: var(--shadow-md);
            border: 1px solid #8fb886;
        }
        
        .stats-item {
            text-align: center;
        }
        
        .stats-number {
            font-size: 2.5rem;
            font-weight: 800;
            margin-bottom: 5px;
        }
        
        .stats-label {
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            opacity: 0.9;
        }
        
        /* Barangay Grid */
        .barangay-grid {
            display: none;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 25px;
            margin-top: 25px;
        }
        
        .barangay-grid.active {
            display: grid;
        }
        
        /* List View */
        .barangay-list {
            display: none;
            margin-top: 25px;
        }
        
        .barangay-list.active {
            display: block;
        }
        
        .barangay-list-item {
            background: #f2f2f2;
            border: 2px solid #A5C89E;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 15px;
            transition: all 0.3s ease;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: var(--shadow);
        }
        
        .barangay-list-item:hover {
            transform: translateX(5px);
            box-shadow: var(--shadow-lg);
            border-color: #A5C89E;
            background: #f2f2f2;
        }
        
        .list-item-left {
            display: flex;
            align-items: center;
            gap: 20px;
            flex: 1;
        }
        
        .list-item-icon {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, #A5C89E 0%, #f2f2f2 100%);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #374151;
            font-size: 20px;
        }
        
        .list-item-info h3 {
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--gray-800);
            margin: 0;
        }
        
        .list-item-info p {
            font-size: 0.85rem;
            color: var(--gray-500);
            margin: 5px 0 0 0;
        }
        
        .list-item-badge {
            padding: 8px 16px;
            background: linear-gradient(135deg, var(--success-color) 0%, var(--success-dark) 100%);
            color: white;
            border-radius: 20px;
            font-weight: 600;
            font-size: 1.1rem;
        }
        
        .list-item-actions {
            display: flex;
            gap: 10px;
        }
        
        /* Table View */
        .barangay-table-view {
            display: none;
            margin-top: 25px;
        }
        
        .barangay-table-view.active {
            display: block;
        }
        
        .table-responsive {
            overflow-x: auto;
            border-radius: 12px;
            box-shadow: var(--shadow);
        }
        
        .barangay-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            background: #f2f2f2;
        }
        
        .barangay-table thead {
            background: linear-gradient(135deg, #A5C89E 0%, #f2f2f2 100%);
            color: #374151;
        }
        
        .barangay-table th {
            padding: 15px;
            text-align: left;
            font-weight: 700;
            font-size: 0.9rem;
            text-transform: uppercase;
        }
        
        .barangay-table th:first-child {
            border-top-left-radius: 12px;
        }
        
        .barangay-table th:last-child {
            border-top-right-radius: 12px;
        }
        
        .barangay-table td {
            padding: 15px;
            border-bottom: 1px solid #A5C89E;
        }
        
        .barangay-table tbody tr {
            transition: all 0.3s ease;
        }
        
        .barangay-table tbody tr:hover {
            background: #f2f2f2;
        }
        
        .barangay-table tbody tr:last-child td:first-child {
            border-bottom-left-radius: 12px;
        }
        
        .barangay-table tbody tr:last-child td:last-child {
            border-bottom-right-radius: 12px;
        }
        
        .table-actions {
            display: flex;
            gap: 8px;
        }
        
        .table-actions button {
            padding: 6px 12px;
            border-radius: 6px;
            border: none;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .table-actions .btn-view {
            background: #8a8a8a;
            color: #f2f2f2;
            padding: 8px 16px;
            border: 1px solid #6b6b6b;
        }
        
        .table-actions .btn-view:hover {
            background: #6b6b6b;
            color: #f2f2f2;
        }
        
        .table-actions .btn-export {
            background: var(--success-color);
            color: white;
            padding: 8px 16px;
        }
        
        /* Barangay Card */
        .barangay-card {
            background: #f2f2f2;
            border: 2px solid #A5C89E;
            border-radius: 16px;
            padding: 25px;
            transition: all 0.3s ease;
            box-shadow: var(--shadow);
            position: relative;
            overflow: hidden;
        }
        
        .barangay-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 4px;
            background: linear-gradient(90deg, #A5C89E 0%, #f2f2f2 100%);
        }
        
        .barangay-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-xl);
            border-color: #A5C89E;
        }
        
        .card-header {
            display: flex;
            align-items: center;
            gap: 20px;
            margin-bottom: 20px;
        }
        
        .barangay-icon {
            width: 70px;
            height: 70px;
            background: linear-gradient(135deg, #A5C89E 0%, #f2f2f2 100%);
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #374151;
            font-size: 28px;
            box-shadow: var(--shadow-md);
            flex-shrink: 0;
        }
        
        .barangay-details {
            flex: 1;
        }
        
        .barangay-name {
            font-weight: 700;
            font-size: 1.25rem;
            color: var(--gray-800);
            margin-bottom: 5px;
        }
        
        .barangay-id {
            font-size: 0.85rem;
            color: var(--gray-500);
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .barangay-id i {
            color: #5a6268;
        }
        
        /* Project Count Badge */
        .project-count-badge {
            background: linear-gradient(135deg, var(--success-color) 0%, var(--success-dark) 100%);
            color: white;
            padding: 15px 20px;
            border-radius: 12px;
            text-align: center;
            margin-bottom: 20px;
            box-shadow: var(--shadow-md);
        }
        
        .project-number {
            font-size: 2.5rem;
            font-weight: 800;
            line-height: 1;
            margin-bottom: 5px;
        }
        
        .project-label {
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            opacity: 0.9;
        }
        
        /* Card Actions */
        .card-actions {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }
        
        .btn-view {
            flex: 1;
            background: #8a8a8a;
            color: #f2f2f2;
            border: 1px solid #6b6b6b;
            padding: 12px 20px;
            border-radius: 10px;
            font-size: 0.9rem;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: all 0.3s ease;
            box-shadow: var(--shadow-sm);
        }
        
        .btn-view:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
            background: #6b6b6b;
            color: #f2f2f2;
            border-color: #5a5a5a;
        }
        
        .btn-export {
            flex: 1;
            background: linear-gradient(135deg, var(--success-color) 0%, var(--success-dark) 100%);
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 10px;
            font-size: 0.9rem;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: all 0.3s ease;
            box-shadow: var(--shadow-sm);
        }
        
        .btn-export:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
            color: white;
        }
        
        .btn-export:disabled {
            opacity: 0.5;
            cursor: not-allowed;
            transform: none;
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
        
        /* Responsive Design */
        @media (max-width: 768px) {
            .barangay-container {
                padding: 20px;
            }
            
            .barangay-grid {
                grid-template-columns: 1fr;
            }
            
            .stats-header {
                flex-direction: column;
                gap: 20px;
            }
            
            .view-toggle {
                flex-wrap: wrap;
                justify-content: center;
            }
            
            .view-btn {
                flex: 1;
                min-width: 120px;
                justify-content: center;
            }
            
            .barangay-list-item {
                flex-direction: column;
                gap: 15px;
            }
            
            .list-item-actions {
                width: 100%;
            }
            
            .list-item-actions button {
                flex: 1;
            }
        }
        
        /* Animation */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .barangay-card {
            animation: fadeInUp 0.5s ease;
        }
        
        .barangay-card:nth-child(1) { animation-delay: 0.05s; }
        .barangay-card:nth-child(2) { animation-delay: 0.1s; }
        .barangay-card:nth-child(3) { animation-delay: 0.15s; }
        .barangay-card:nth-child(4) { animation-delay: 0.2s; }
        .barangay-card:nth-child(5) { animation-delay: 0.25s; }
        .barangay-card:nth-child(6) { animation-delay: 0.3s; }

        /* Light theme override (match dashboard/sidebar palette) */
        :root {
            --barangay-light: #ffffff;
            --barangay-accent: #dce8ff;
            --barangay-accent-dark: #c8d9ff;
            --primary-color: #dce8ff;
            --primary-dark: #c8d9ff;
            --primary-light: #eef4ff;
            --success-color: #dce8ff;
            --success-dark: #c8d9ff;
            --info-color: #dce8ff;
        }

        body { background: #f5f8fe !important; }

        .page-title-section,
        .barangay-container {
            background: #ffffff !important;
            border-color: #dce7f7 !important;
            box-shadow: 0 4px 10px rgba(30, 58, 138, 0.05) !important;
        }

        .view-btn {
            border-color: #c8d9ff !important;
            background: #ffffff !important;
            color: #1e3a8a !important;
        }

        .view-btn:hover,
        .view-btn.active {
            background: #dce8ff !important;
            border-color: #c8d9ff !important;
            color: #1e3a8a !important;
        }

        .stats-header {
            background: linear-gradient(135deg, #eef4ff 0%, #f7faff 100%) !important;
            border-color: #dce7f7 !important;
            color: #334155 !important;
        }

        .barangay-list-item,
        .barangay-card {
            background: #ffffff !important;
            border-color: #dce7f7 !important;
        }

        .barangay-card::before {
            background: linear-gradient(90deg, #dce8ff 0%, #eef4ff 100%) !important;
        }

        .list-item-icon,
        .barangay-icon {
            background: linear-gradient(135deg, #eef4ff 0%, #dce8ff 100%) !important;
            color: #1e3a8a !important;
        }

        .project-count-badge,
        .list-item-badge {
            background: linear-gradient(135deg, #dce8ff 0%, #c8d9ff 100%) !important;
            color: #1e3a8a !important;
        }

        .barangay-table {
            background: #ffffff !important;
        }

        .barangay-table thead {
            background: #eff6ff !important;
            color: #1e3a8a !important;
        }

        .barangay-table td {
            border-bottom-color: #e2e8f0 !important;
        }

        .table-actions .btn-export,
        .btn-export {
            background: linear-gradient(180deg, #74a9fb 0%, #5f9af7 100%) !important;
            border-color: #5f9af7 !important;
            color: #ffffff !important;
        }

        .table-actions .btn-view,
        .btn-view {
            background: #94a3b8 !important;
            border-color: #94a3b8 !important;
            color: #ffffff !important;
        }

        .btn-view:hover,
        .btn-export:hover,
        .table-actions .btn-view:hover,
        .table-actions .btn-export:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 10px rgba(30, 58, 138, 0.12) !important;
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
                                <i class="fas fa-map-marked-alt"></i>
                                All Barangays
                            </h2>
                        </div>
                        <nav aria-label="breadcrumb">
                            <ol class="breadcrumb mb-0" style="background: transparent;">
                                <li class="breadcrumb-item"><a href="landing.php"><i class="fas fa-home"></i></a></li>
                                <li class="breadcrumb-item"><a href="landing.php">Home</a></li>
                                <li class="breadcrumb-item active">Barangays</li>
                            </ol>
                        </nav>
                    </div>

                    <!-- Barangays Container -->
                    <div class="barangay-container">
                        <?php if (!empty($barangays)): ?>
                            <?php
                            // Calculate totals
                            $total_barangays = count($barangays);
                            $total_projects = array_sum(array_column($barangays, 'project_count'));
                            $avg_projects = $total_barangays > 0 ? round($total_projects / $total_barangays, 1) : 0;
                            ?>
                            
                            <!-- Stats Header -->
                            <div class="stats-header">
                                <div class="stats-item">
                                    <div class="stats-number"><?php echo $total_barangays; ?></div>
                                    <div class="stats-label">Total Barangays</div>
                                </div>
                                <div class="stats-item">
                                    <div class="stats-number"><?php echo $total_projects; ?></div>
                                    <div class="stats-label">Total Projects</div>
                                </div>
                                <div class="stats-item">
                                    <div class="stats-number"><?php echo $avg_projects; ?></div>
                                    <div class="stats-label">Avg Projects/Barangay</div>
                                </div>
                            </div>
                            
                            <!-- View Toggle -->
                            <div class="view-toggle">
                                <button class="view-btn active" onclick="switchView('grid')" id="gridViewBtn">
                                    <i class="fas fa-th-large"></i>
                                    <span>Card View</span>
                                </button>
                                <button class="view-btn" onclick="switchView('list')" id="listViewBtn">
                                    <i class="fas fa-list"></i>
                                    <span>List View</span>
                                </button>
                                <button class="view-btn" onclick="switchView('table')" id="tableViewBtn">
                                    <i class="fas fa-table"></i>
                                    <span>Table View</span>
                                </button>
                            </div>
                        <?php endif; ?>

                        <!-- Barangay Views -->
                        <?php if (empty($barangays)): ?>
                            <div class="empty-state">
                                <i class="fas fa-map-marked-alt"></i>
                                <h3>No Barangays Found</h3>
                                <p>There are no barangays in the system yet.</p>
                            </div>
                        <?php else: ?>
                            <!-- Card/Grid View -->
                            <div class="barangay-grid active" id="gridView">
                                <?php foreach ($barangays as $barangay): ?>
                                    <div class="barangay-card">
                                        <div class="card-header">
                                            <div class="barangay-icon">
                                                <i class="fas fa-map-marker-alt"></i>
                                            </div>
                                            <div class="barangay-details">
                                                <div class="barangay-name"><?php echo htmlspecialchars($barangay['barangay_name']); ?></div>
                                                <div class="barangay-id">
                                                    <i class="fas fa-hashtag"></i>
                                                    ID: <?php echo $barangay['id']; ?>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="project-count-badge">
                                            <div class="project-number"><?php echo $barangay['project_count']; ?></div>
                                            <div class="project-label">Projects</div>
                                        </div>
                                        
                                        <div class="card-actions">
                                            <button class="btn-view" onclick="viewBarangay(<?php echo $barangay['id']; ?>)">
                                                <i class="fas fa-eye"></i>
                                                View Details
                                            </button>
                                            <?php if ($barangay['project_count'] > 0): ?>
                                                <button class="btn-export" onclick="exportBarangay(<?php echo $barangay['id']; ?>)">
                                                    <i class="fas fa-file-export"></i>
                                                    Export
                                                </button>
                                            <?php else: ?>
                                                <button class="btn-export" disabled>
                                                    <i class="fas fa-file-export"></i>
                                                    No Data
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            
                            <!-- List View -->
                            <div class="barangay-list" id="listView">
                                <?php foreach ($barangays as $barangay): ?>
                                    <div class="barangay-list-item">
                                        <div class="list-item-left">
                                            <div class="list-item-icon">
                                                <i class="fas fa-map-marker-alt"></i>
                                            </div>
                                            <div class="list-item-info">
                                                <h3><?php echo htmlspecialchars($barangay['barangay_name']); ?></h3>
                                                <p><i class="fas fa-hashtag"></i> ID: <?php echo $barangay['id']; ?></p>
                                            </div>
                                        </div>
                                        <div class="list-item-badge">
                                            <?php echo $barangay['project_count']; ?> Projects
                                        </div>
                                        <div class="list-item-actions">
                                            <button class="btn-view" onclick="viewBarangay(<?php echo $barangay['id']; ?>)">
                                                <i class="fas fa-eye"></i>
                                                View
                                            </button>
                                            <?php if ($barangay['project_count'] > 0): ?>
                                                <button class="btn-export" onclick="exportBarangay(<?php echo $barangay['id']; ?>)">
                                                    <i class="fas fa-file-export"></i>
                                                    Export
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            
                            <!-- Table View -->
                            <div class="barangay-table-view" id="tableView">
                                <div class="table-responsive">
                                    <table class="barangay-table">
                                        <thead>
                                            <tr>
                                                <th>ID</th>
                                                <th>Barangay Name</th>
                                                <th style="text-align: center;">Projects</th>
                                                <th style="text-align: center;">Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($barangays as $barangay): ?>
                                                <tr>
                                                    <td><strong><?php echo $barangay['id']; ?></strong></td>
                                                    <td>
                                                        <div style="display: flex; align-items: center; gap: 10px;">
                                                            <i class="fas fa-map-marker-alt" style="color: var(--primary-color);"></i>
                                                            <strong><?php echo htmlspecialchars($barangay['barangay_name']); ?></strong>
                                                        </div>
                                                    </td>
                                                    <td style="text-align: center;">
                                                        <span style="background: var(--success-color); color: white; padding: 5px 15px; border-radius: 20px; font-weight: 600;">
                                                            <?php echo $barangay['project_count']; ?>
                                                        </span>
                                                    </td>
                                                    <td style="text-align: center;">
                                                        <div class="table-actions">
                                                            <button class="btn-view" onclick="viewBarangay(<?php echo $barangay['id']; ?>)">
                                                                <i class="fas fa-eye"></i>
                                                                View
                                                            </button>
                                                            <?php if ($barangay['project_count'] > 0): ?>
                                                                <button class="btn-export" onclick="exportBarangay(<?php echo $barangay['id']; ?>)">
                                                                    <i class="fas fa-file-export"></i>
                                                                    Export
                                                                </button>
                                                            <?php endif; ?>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        <?php endif; ?>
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
        // View Switching Function
        function switchView(viewType) {
            // Hide all views
            document.getElementById('gridView').classList.remove('active');
            document.getElementById('listView').classList.remove('active');
            document.getElementById('tableView').classList.remove('active');
            
            // Remove active from all buttons
            document.getElementById('gridViewBtn').classList.remove('active');
            document.getElementById('listViewBtn').classList.remove('active');
            document.getElementById('tableViewBtn').classList.remove('active');
            
            // Show selected view
            if (viewType === 'grid') {
                document.getElementById('gridView').classList.add('active');
                document.getElementById('gridViewBtn').classList.add('active');
            } else if (viewType === 'list') {
                document.getElementById('listView').classList.add('active');
                document.getElementById('listViewBtn').classList.add('active');
            } else if (viewType === 'table') {
                document.getElementById('tableView').classList.add('active');
                document.getElementById('tableViewBtn').classList.add('active');
            }
            
            // Save preference to localStorage
            localStorage.setItem('barangayViewPreference', viewType);
        }
        
        // Load saved view preference on page load
        window.addEventListener('DOMContentLoaded', function() {
            const savedView = localStorage.getItem('barangayViewPreference');
            if (savedView) {
                switchView(savedView);
            }
        });
        
        // Search functionality
        const navbarSearch = document.getElementById('navbarSearch');
        if (navbarSearch) {
            navbarSearch.addEventListener('input', function(e) {
            const searchTerm = e.target.value.toLowerCase();
            
            // Search in grid view
            const cards = document.querySelectorAll('.barangay-card');
            let visibleCount = 0;
            
            cards.forEach(card => {
                const barangayName = card.querySelector('.barangay-name');
                if (barangayName) {
                    const name = barangayName.textContent.toLowerCase();
                    if (name.includes(searchTerm)) {
                        card.style.display = 'block';
                        visibleCount++;
                    } else {
                        card.style.display = 'none';
                    }
                }
            });
            
            // Search in list view
            const listItems = document.querySelectorAll('.barangay-list-item');
            listItems.forEach(item => {
                const barangayName = item.querySelector('.list-item-info h3');
                if (barangayName) {
                    const name = barangayName.textContent.toLowerCase();
                    if (name.includes(searchTerm)) {
                        item.style.display = 'flex';
                        visibleCount++;
                    } else {
                        item.style.display = 'none';
                    }
                }
            });
            
            // Search in table view
            const tableRows = document.querySelectorAll('.barangay-table tbody tr');
            tableRows.forEach(row => {
                const barangayName = row.cells[1].textContent.toLowerCase();
                if (barangayName.includes(searchTerm)) {
                    row.style.display = 'table-row';
                    visibleCount++;
                } else {
                    row.style.display = 'none';
                }
            });
            
            // Show/hide empty state message
            const emptyState = document.querySelector('.empty-state');
            const grid = document.querySelector('.barangay-grid');
            const list = document.querySelector('.barangay-list');
            const table = document.querySelector('.barangay-table-view');
            
            if (visibleCount === 0) {
                if (!document.querySelector('.search-empty-state')) {
                    const searchEmpty = document.createElement('div');
                    searchEmpty.className = 'empty-state search-empty-state';
                    searchEmpty.innerHTML = '<i class="fas fa-search"></i><h3>No Results Found</h3><p>No barangays match your search: "' + searchTerm + '"</p>';
                    
                    if (grid && grid.classList.contains('active')) {
                        grid.parentNode.insertBefore(searchEmpty, grid);
                        grid.style.display = 'none';
                    } else if (list && list.classList.contains('active')) {
                        list.parentNode.insertBefore(searchEmpty, list);
                        list.style.display = 'none';
                    } else if (table && table.classList.contains('active')) {
                        table.parentNode.insertBefore(searchEmpty, table);
                        table.style.display = 'none';
                    }
                }
            } else {
                const searchEmpty = document.querySelector('.search-empty-state');
                if (searchEmpty) {
                    searchEmpty.remove();
                }
                if (grid) grid.style.display = 'grid';
                if (list) list.style.display = 'block';
                if (table) table.style.display = 'block';
            }
        });
        }
        
        function viewBarangay(barangayId) {
            window.location.href = 'view_barangay.php?id=' + barangayId;
        }
        
        function exportBarangay(barangayId) {
            // Show loading alert
            Swal.fire({
                title: 'Generating Excel File',
                text: 'Please wait while we prepare your export...',
                icon: 'info',
                allowOutsideClick: false,
                allowEscapeKey: false,
                showConfirmButton: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });
            
            // Create a hidden iframe to trigger download
            const iframe = document.createElement('iframe');
            iframe.style.display = 'none';
            iframe.src = 'export_barangay.php?id=' + barangayId;
            document.body.appendChild(iframe);
            
            // Show success message after a short delay
            setTimeout(() => {
                Swal.fire({
                    title: 'Export Successful!',
                    text: 'Your Excel file is being downloaded.',
                    icon: 'success',
                    confirmButtonText: 'OK',
                    confirmButtonColor: '#174A74'
                }).then(() => {
                    document.body.removeChild(iframe);
                });
            }, 1500);
        }
    </script>
</body>
</html>

