<?php
session_start();

if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'admin') {
    header('Location: ../Pages/Login.php');
    exit();
}

$user_role = $_SESSION['user_role'] ?? 'user';
$is_admin = ($user_role === 'admin');

require_once '../../Database/connection.php';
$conn = getDB();

$filter_year = isset($_GET['year']) && $_GET['year'] !== '' ? (int)$_GET['year'] : null;
$where = '';
$params = [];
if ($filter_year) {
    $where = ' WHERE YEAR(p.created_at) = ? ';
    $params[] = $filter_year;
}

$stats = [
    'total_projects' => 0,
    'total_budget' => 0,
    'avg_budget' => 0,
    'active_barangays' => 0,
];
$sector_rows = [];
$barangay_rows = [];
$available_years = [];

try {
    $stmt = $conn->query('SELECT DISTINCT YEAR(created_at) AS year FROM all_projects ORDER BY year DESC');
    $available_years = $stmt->fetchAll(PDO::FETCH_COLUMN);

    $stmt = $conn->prepare(" 
        SELECT
            COUNT(*) AS total_projects,
            COALESCE(SUM(total), 0) AS total_budget,
            COALESCE(AVG(total), 0) AS avg_budget,
            COUNT(DISTINCT barangay_id) AS active_barangays
        FROM all_projects p
        $where
    ");
    $stmt->execute($params);
    $stats = $stmt->fetch() ?: $stats;

    $stmt = $conn->prepare(" 
        SELECT
            COALESCE(NULLIF(p.sector_category, ''), 'Uncategorized') AS sector,
            COUNT(*) AS project_count,
            COALESCE(SUM(p.total), 0) AS total_budget
        FROM all_projects p
        $where
        GROUP BY sector
        ORDER BY total_budget DESC
    ");
    $stmt->execute($params);
    $sector_rows = $stmt->fetchAll();

    $stmt = $conn->prepare(" 
        SELECT
            b.barangay_name,
            COUNT(p.id) AS project_count,
            COALESCE(SUM(p.total), 0) AS total_budget
        FROM all_barangay b
        LEFT JOIN all_projects p ON b.id = p.barangay_id
        " . ($filter_year ? ' AND YEAR(p.created_at) = ? ' : '') . "
        GROUP BY b.id, b.barangay_name
        ORDER BY total_budget DESC, project_count DESC
        LIMIT 10
    ");
    $stmt->execute($filter_year ? [$filter_year] : []);
    $barangay_rows = $stmt->fetchAll();

} catch (PDOException $e) {
    error_log('statistics.php error: ' . $e->getMessage());
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <meta name="description" content="Statistics - AIP Barangay Management System" />
    <meta name="author" content="AIP Barangay" />
    <title>Statistics - AIP Barangay Management System</title>

    <link href="../../Template/Bootstrap-Dashboard/css/styles.css" rel="stylesheet" />
    <script src="https://use.fontawesome.com/releases/v6.3.0/js/all.js" crossorigin="anonymous"></script>

    <style>
        .stats-grid { display: grid; grid-template-columns: repeat(4, minmax(180px, 1fr)); gap: 14px; margin-bottom: 20px; }
        .stat-box { background: #fff; border: 1px solid #dce7f7; border-radius: 12px; padding: 16px; }
        .stat-label { color: #64748b; font-size: 0.85rem; margin-bottom: 6px; }
        .stat-value { color: #0f172a; font-size: 1.55rem; font-weight: 800; }
        .filter-bar { background: #fff; border: 1px solid #dce7f7; border-radius: 12px; padding: 14px; margin-bottom: 18px; }
        .card { border-radius: 12px; }
        @media (max-width: 992px) { .stats-grid { grid-template-columns: repeat(2, minmax(180px, 1fr)); } }
        @media (max-width: 576px) { .stats-grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body class="sb-nav-fixed">
    <?php include __DIR__ . '/Layouts/navbar.php'; ?>

    <div id="layoutSidenav">
        <?php include __DIR__ . '/Layouts/sidebar.php'; ?>

        <div id="layoutSidenav_content">
            <main>
                <div class="container-fluid px-4">
                    <h1 class="mt-4">Statistics</h1>
                    <ol class="breadcrumb mb-4">
                        <li class="breadcrumb-item"><a href="landing.php">Home</a></li>
                        <li class="breadcrumb-item active">Statistics</li>
                    </ol>

                    <form method="GET" class="filter-bar">
                        <div class="row g-3 align-items-end">
                            <div class="col-md-4">
                                <label class="form-label">Filter Year</label>
                                <select name="year" class="form-select">
                                    <option value="">All Years</option>
                                    <?php foreach ($available_years as $year): ?>
                                        <option value="<?php echo (int)$year; ?>" <?php echo ($filter_year === (int)$year) ? 'selected' : ''; ?>>
                                            <?php echo (int)$year; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <button type="submit" class="btn btn-primary w-100"><i class="fas fa-filter me-1"></i>Apply</button>
                            </div>
                            <div class="col-md-3">
                                <a href="statistics.php" class="btn btn-secondary w-100"><i class="fas fa-rotate-left me-1"></i>Reset</a>
                            </div>
                        </div>
                    </form>

                    <div class="stats-grid">
                        <div class="stat-box">
                            <div class="stat-label">Total Projects</div>
                            <div class="stat-value"><?php echo number_format((int)$stats['total_projects']); ?></div>
                        </div>
                        <div class="stat-box">
                            <div class="stat-label">Total Budget</div>
                            <div class="stat-value">₱<?php echo number_format((float)$stats['total_budget'], 2); ?></div>
                        </div>
                        <div class="stat-box">
                            <div class="stat-label">Average Project Budget</div>
                            <div class="stat-value">₱<?php echo number_format((float)$stats['avg_budget'], 2); ?></div>
                        </div>
                        <div class="stat-box">
                            <div class="stat-label">Active Barangays</div>
                            <div class="stat-value"><?php echo number_format((int)$stats['active_barangays']); ?></div>
                        </div>
                    </div>

                    <div class="card mb-4">
                        <div class="card-header"><i class="fas fa-list me-1"></i>Top Barangays by Budget</div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-sm align-middle">
                                    <thead>
                                        <tr>
                                            <th>Barangay</th>
                                            <th>Projects</th>
                                            <th>Total Budget</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($barangay_rows)): ?>
                                            <tr><td colspan="3" class="text-center">No data available</td></tr>
                                        <?php else: ?>
                                            <?php foreach ($barangay_rows as $row): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($row['barangay_name']); ?></td>
                                                    <td><?php echo number_format((int)$row['project_count']); ?></td>
                                                    <td>₱<?php echo number_format((float)$row['total_budget'], 2); ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </main>

            <?php include __DIR__ . '/Layouts/footer.php'; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
    <script src="../../Template/Bootstrap-Dashboard/js/scripts.js"></script>
</body>
</html>
