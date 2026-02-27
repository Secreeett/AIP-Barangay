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

// Get barangay ID from URL
$barangay_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if (!$barangay_id) {
    header('Location: all_barangay.php');
    exit();
}

// Get logged-in user's barangay_id
$user_barangay_id = null;
try {
    $stmt = $conn->prepare("SELECT barangay_id FROM Users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user_data = $stmt->fetch();
    $user_barangay_id = $user_data ? $user_data['barangay_id'] : null;
} catch (PDOException $e) {
    $user_barangay_id = null;
}

// Check if user can edit (admin or own barangay)
$can_edit = $is_admin || ($user_barangay_id && $user_barangay_id == $barangay_id);

// Get barangay information
$barangay_name = '';
try {
    $stmt = $conn->prepare("SELECT barangay_name FROM all_barangay WHERE id = ?");
    $stmt->execute([$barangay_id]);
    $barangay = $stmt->fetch();
    $barangay_name = $barangay ? $barangay['barangay_name'] : 'Unknown';
} catch (PDOException $e) {
    header('Location: all_barangay.php?error=Barangay not found');
    exit();
}

// Get filter parameters
$filter_year = $_GET['year'] ?? '';
$filter_office = $_GET['office'] ?? '';
$search = $_GET['search'] ?? '';

// Build query for projects of this barangay
$query = "
    SELECT 
        p.*,
        b.barangay_name
    FROM All_projects p
    LEFT JOIN all_barangay b ON p.barangay_id = b.id
    WHERE p.barangay_id = ?
";

$params = [$barangay_id];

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
    
    // Get distinct years for filter
    $years_stmt = $conn->prepare("SELECT DISTINCT YEAR(start_date) as year FROM All_projects WHERE barangay_id = ? AND start_date IS NOT NULL ORDER BY year DESC");
    $years_stmt->execute([$barangay_id]);
    $years = $years_stmt->fetchAll(PDO::FETCH_COLUMN);
    
    // Get distinct offices for filter
    $offices_stmt = $conn->prepare("SELECT DISTINCT implementing_office FROM All_projects WHERE barangay_id = ? AND implementing_office IS NOT NULL AND implementing_office != '' ORDER BY implementing_office");
    $offices_stmt->execute([$barangay_id]);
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
    <title>View Barangay - <?php echo htmlspecialchars($barangay_name); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/simple-datatables@7.1.2/dist/style.min.css" rel="stylesheet" />
    <link href="../../Template/Bootstrap-Dashboard/css/styles.css" rel="stylesheet" />
    <script src="https://use.fontawesome.com/releases/v6.3.0/js/all.js" crossorigin="anonymous"></script>
    <style>
        body.sb-nav-fixed { background: #e8e8e8; }
        #layoutSidenav_content main { background: transparent; }
        .projects-container {
            background: #f2f2f2;
            border-radius: 10px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            padding: 30px;
            border: 1px solid #c4c4c4;
        }
        
        .filters-section {
            display: flex;
            gap: 15px;
            margin-bottom: 25px;
            flex-wrap: wrap;
            align-items: center;
            background: #ebebeb;
            padding: 20px;
            border-radius: 10px;
            border: 1px solid #c4c4c4;
        }
        
        .filter-group {
            flex: 1;
            min-width: 200px;
        }
        
        .filter-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
            color: #374151;
            font-size: 0.9rem;
        }
        
        .filter-group select,
        .filter-group input {
            width: 100%;
            padding: 10px 15px;
            border: 1px solid #bdbdbd;
            border-radius: 5px;
            background: #f2f2f2;
        }
        .filter-group select:focus,
        .filter-group input:focus { border-color: #A5C89E; outline: none; }
        
        .projects-table-wrapper {
            overflow-x: auto;
            margin-top: 20px;
            width: 100%;
        }
        
        .projects-table {
            width: 100%;
            border-collapse: collapse;
            min-width: <?php echo $can_edit ? '2170px' : '2050px'; ?>;
        }
        
        .projects-table thead {
            background: #A5C89E;
            color: #1a1a1a;
            border-bottom: 2px solid #8fb886;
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
            padding: 15px 10px;
            text-align: left;
            font-weight: 600;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            white-space: normal;
            line-height: 1.3;
            word-wrap: break-word;
            vertical-align: middle;
        }
        
        .projects-table td {
            padding: 15px 10px;
            border-bottom: 1px solid #c4c4c4;
            font-size: 0.9rem;
            color: #333;
            word-wrap: break-word;
        }
        
        .projects-table tbody tr {
            background: #f2f2f2;
            transition: background 0.2s;
        }
        
        .projects-table tbody tr:nth-child(even) { background: #ebebeb; }
        
        .projects-table tbody tr:hover {
            background: #e0ebe0;
        }
        
        .btn-primary { background: #A5C89E !important; border-color: #8fb886 !important; color: #1a1a1a !important; }
        .btn-primary:hover { background: #8fb886 !important; border-color: #8fb886 !important; color: #1a1a1a !important; }
        
        .projects-table tbody tr:last-child td {
            border-bottom: none;
        }
        
        .col-reference {
            width: 180px;
            min-width: 180px;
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
        
        .col-date {
            width: 130px;
            min-width: 130px;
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
        
        .col-actions {
            width: 120px;
            min-width: 120px;
        }
        
        .money-format {
            text-align: right;
            font-family: 'Courier New', monospace;
        }
        
        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 5px;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-danger {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .read-only-notice {
            background: #fff3cd;
            color: #856404;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            border: 1px solid #ffeaa7;
        }
        
        @media (max-width: 768px) {
            
            .filters-section {
                flex-direction: column;
            }
            
            .projects-table {
                font-size: 0.8rem;
            }
        }
    </style>
</head>
<body class="sb-nav-fixed">
    <?php include __DIR__ . '/../Admin/Layouts/navbar.php'; ?>

    <div id="layoutSidenav">
        <?php include __DIR__ . '/../Admin/Layouts/sidebar.php'; ?>

        <!-- Main Content -->
        <div id="layoutSidenav_content">
            <main>
                <div class="container-fluid px-4">
                    <!-- Page Title and Breadcrumbs -->
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div>
                            <h2 class="mb-0" style="font-size: 2rem; font-weight: 700;"><?php echo htmlspecialchars($barangay_name); ?> - Projects</h2>
                        </div>
                        <nav aria-label="breadcrumb">
                            <ol class="breadcrumb mb-0">
                                <li class="breadcrumb-item"><a href="landing.php"><i class="fas fa-home"></i></a></li>
                                <li class="breadcrumb-item"><a href="landing.php">Home</a></li>
                                <li class="breadcrumb-item"><a href="all_barangay.php">All Barangay</a></li>
                                <li class="breadcrumb-item active"><?php echo htmlspecialchars($barangay_name); ?></li>
                            </ol>
                        </nav>
                    </div>

                    <!-- Projects Container -->
                    <div class="projects-container">
                        <?php if (isset($_GET['success'])): ?>
                            <div class="alert alert-success" role="alert">
                                <?php echo htmlspecialchars($_GET['success'] == '1' ? 'Operation completed successfully!' : urldecode($_GET['success'])); ?>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (isset($_GET['error'])): ?>
                            <div class="alert alert-danger" role="alert">
                                <?php echo htmlspecialchars(urldecode($_GET['error'])); ?>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (!$can_edit): ?>
                            <div class="read-only-notice">
                                <i class="fas fa-info-circle"></i> <strong>Read-Only View:</strong> You are viewing another barangay's projects. This is a read-only view.
                            </div>
                        <?php endif; ?>
                        
                        <!-- Filters and Actions -->
                        <form method="GET" action="" id="filterForm">
                            <input type="hidden" name="id" value="<?php echo $barangay_id; ?>">
                            <div class="filters-section">
                                <div class="filter-group">
                                    <label for="filterYear">Filter by Year</label>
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
                                    <label for="filterOffice">Filter by Office</label>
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
                                    <label for="searchProjects">Search</label>
                                    <input type="text" id="searchProjects" name="search" class="form-control" placeholder="Search projects..." value="<?php echo htmlspecialchars($search); ?>">
                                </div>
                            </div>
                            <button type="submit" style="display: none;"></button>
                        </form>

                        <form id="singleDeleteForm" method="POST" action="delete_project.php" style="display: none;">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES); ?>">
                            <input type="hidden" name="id" id="singleDeleteId" value="">
                        </form>

                        <!-- Projects Table -->
                        <div class="projects-table-wrapper">
                            <table class="projects-table">
                                <thead>
                                    <tr>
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
                                        <?php if ($can_edit): ?>
                                        <th class="col-actions">ACTIONS</th>
                                        <?php endif; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($projects)): ?>
                                        <tr>
                                            <td colspan="<?php echo $can_edit ? '14' : '13'; ?>" style="text-align: center; padding: 40px; color: #6c757d;">
                                                No projects found
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($projects as $project): ?>
                                            <tr>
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
                                                <?php if ($can_edit): ?>
                                                <td class="col-actions">
                                                    <div style="display: flex; gap: 5px;">
                                                        <a href="edit_aip_entry.php?id=<?php echo $project['id']; ?>" class="btn btn-sm btn-primary" title="Edit" style="padding: 5px 10px;">
                                                            <i class="fas fa-edit"></i>
                                                        </a>
                                                        <a href="delete_project.php" class="btn btn-sm btn-danger btn-delete-one" title="Delete" data-id="<?php echo (int)$project['id']; ?>" data-title="<?php echo htmlspecialchars($project['ppa_description'] ?? 'AIP', ENT_QUOTES); ?>" style="padding: 5px 10px;">
                                                            <i class="fas fa-trash"></i>
                                                        </a>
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
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
    <script src="../../Template/Bootstrap-Dashboard/js/scripts.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <script>
        // Delete confirmation with SweetAlert
        document.querySelectorAll('.btn-delete-one').forEach(function(btn) {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                var id = this.getAttribute('data-id');
                var title = this.getAttribute('data-title') || 'this AIP entry';
                if (title.length > 50) title = title.substring(0, 50) + '...';
                Swal.fire({
                    title: 'Delete this AIP entry?',
                    html: 'You are about to delete: <strong>' + title + '</strong>. This cannot be undone.',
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
    </script>
</body>
</html>

