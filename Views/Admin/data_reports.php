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

$year = isset($_GET['year']) && $_GET['year'] !== '' ? (int)$_GET['year'] : null;
$barangay_id = isset($_GET['barangay_id']) && $_GET['barangay_id'] !== '' ? (int)$_GET['barangay_id'] : null;
$sector = isset($_GET['sector']) ? trim($_GET['sector']) : '';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$do_export = (isset($_GET['export']) && $_GET['export'] === 'csv');

$where = [];
$params = [];

if ($year) {
    $where[] = 'YEAR(p.created_at) = ?';
    $params[] = $year;
}
if ($barangay_id) {
    $where[] = 'p.barangay_id = ?';
    $params[] = $barangay_id;
}
if ($sector !== '') {
    $where[] = 'p.sector_category = ?';
    $params[] = $sector;
}
if ($search !== '') {
    $where[] = '(p.aip_reference_code LIKE ? OR p.ppa_description LIKE ? OR p.implementing_office LIKE ?)';
    $searchParam = '%' . $search . '%';
    $params[] = $searchParam;
    $params[] = $searchParam;
    $params[] = $searchParam;
}

$whereSql = !empty($where) ? ('WHERE ' . implode(' AND ', $where)) : '';

$summary = ['count' => 0, 'budget' => 0, 'avg' => 0];
$rows = [];
$years = [];
$barangays = [];
$sectors = [];

try {
    $stmt = $conn->query('SELECT DISTINCT YEAR(created_at) AS year FROM all_projects ORDER BY year DESC');
    $years = $stmt->fetchAll(PDO::FETCH_COLUMN);

    $stmt = $conn->query('SELECT id, barangay_name FROM all_barangay ORDER BY barangay_name ASC');
    $barangays = $stmt->fetchAll();

    $stmt = $conn->query("SELECT DISTINCT sector_category FROM all_projects WHERE sector_category IS NOT NULL AND sector_category != '' ORDER BY sector_category ASC");
    $sectors = $stmt->fetchAll(PDO::FETCH_COLUMN);

    $stmt = $conn->prepare(" 
        SELECT
            COUNT(*) AS count,
            COALESCE(SUM(p.total), 0) AS budget,
            COALESCE(AVG(p.total), 0) AS avg
        FROM all_projects p
        $whereSql
    ");
    $stmt->execute($params);
    $summary = $stmt->fetch() ?: $summary;

    $stmt = $conn->prepare(" 
        SELECT
            p.id,
            p.aip_reference_code,
            p.sector_category,
            p.ppa_description,
            p.implementing_office,
            p.start_date,
            p.completion_date,
            p.total,
            b.barangay_name,
            p.created_at
        FROM all_projects p
        LEFT JOIN all_barangay b ON b.id = p.barangay_id
        $whereSql
        ORDER BY p.created_at DESC
        LIMIT 500
    ");
    $stmt->execute($params);
    $rows = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log('data_reports.php error: ' . $e->getMessage());
}

if ($do_export) {
    $filename = 'data_reports_' . date('Ymd_His') . '.csv';
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=' . $filename);

    $output = fopen('php://output', 'w');
    fputcsv($output, ['AIP Code', 'Sector', 'Description', 'Implementing Office', 'Barangay', 'Start Date', 'Completion Date', 'Total Budget', 'Created At']);

    foreach ($rows as $row) {
        fputcsv($output, [
            $row['aip_reference_code'],
            $row['sector_category'],
            $row['ppa_description'],
            $row['implementing_office'],
            $row['barangay_name'],
            $row['start_date'],
            $row['completion_date'],
            $row['total'],
            $row['created_at'],
        ]);
    }

    fclose($output);
    exit();
}

$queryParams = $_GET;
unset($queryParams['export']);
$baseQuery = http_build_query($queryParams);
$exportLink = 'data_reports.php' . ($baseQuery ? ('?' . $baseQuery . '&export=csv') : '?export=csv');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <meta name="description" content="Data Reports - AIP Barangay Management System" />
    <meta name="author" content="AIP Barangay" />
    <title>Data Reports - AIP Barangay Management System</title>

    <link href="../../Template/Bootstrap-Dashboard/css/styles.css" rel="stylesheet" />
    <script src="https://use.fontawesome.com/releases/v6.3.0/js/all.js" crossorigin="anonymous"></script>

    <style>
        .filter-panel { background: #fff; border: 1px solid #dce7f7; border-radius: 12px; padding: 14px; margin-bottom: 16px; }
        .summary-grid { display: grid; grid-template-columns: repeat(3, minmax(180px, 1fr)); gap: 14px; margin-bottom: 16px; }
        .summary-box { background: #fff; border: 1px solid #dce7f7; border-radius: 12px; padding: 14px; }
        .summary-label { color: #64748b; font-size: 0.85rem; }
        .summary-value { color: #0f172a; font-size: 1.4rem; font-weight: 800; }
        .report-table-wrap { background: #fff; border: 1px solid #dce7f7; border-radius: 12px; padding: 12px; }
        @media (max-width: 992px) { .summary-grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body class="sb-nav-fixed">
    <?php include __DIR__ . '/Layouts/navbar.php'; ?>

    <div id="layoutSidenav">
        <?php include __DIR__ . '/Layouts/sidebar.php'; ?>

        <div id="layoutSidenav_content">
            <main>
                <div class="container-fluid px-4">
                    <h1 class="mt-4">Data Reports</h1>
                    <ol class="breadcrumb mb-4">
                        <li class="breadcrumb-item"><a href="landing.php">Home</a></li>
                        <li class="breadcrumb-item active">Data Reports</li>
                    </ol>

                    <form method="GET" class="filter-panel">
                        <div class="row g-3 align-items-end">
                            <div class="col-lg-2 col-md-4">
                                <label class="form-label">Year</label>
                                <select name="year" class="form-select">
                                    <option value="">All</option>
                                    <?php foreach ($years as $item): ?>
                                        <option value="<?php echo (int)$item; ?>" <?php echo ($year === (int)$item) ? 'selected' : ''; ?>><?php echo (int)$item; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-lg-3 col-md-4">
                                <label class="form-label">Barangay</label>
                                <select name="barangay_id" class="form-select">
                                    <option value="">All</option>
                                    <?php foreach ($barangays as $item): ?>
                                        <option value="<?php echo (int)$item['id']; ?>" <?php echo ($barangay_id === (int)$item['id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($item['barangay_name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-lg-3 col-md-4">
                                <label class="form-label">Sector</label>
                                <select name="sector" class="form-select">
                                    <option value="">All</option>
                                    <?php foreach ($sectors as $item): ?>
                                        <option value="<?php echo htmlspecialchars($item); ?>" <?php echo ($sector === $item) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($item); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-lg-2 col-md-6">
                                <label class="form-label">Search</label>
                                <input type="text" class="form-control" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="AIP code or keyword">
                            </div>
                            <div class="col-lg-2 col-md-6 d-grid">
                                <button type="submit" class="btn btn-primary"><i class="fas fa-filter me-1"></i>Apply</button>
                            </div>
                        </div>
                        <div class="row mt-3">
                            <div class="col-md-6 d-grid">
                                <a href="data_reports.php" class="btn btn-secondary"><i class="fas fa-rotate-left me-1"></i>Reset Filters</a>
                            </div>
                            <div class="col-md-6 d-grid">
                                <a href="<?php echo htmlspecialchars($exportLink); ?>" class="btn btn-primary"><i class="fas fa-file-csv me-1"></i>Export CSV</a>
                            </div>
                        </div>
                    </form>

                    <div class="summary-grid">
                        <div class="summary-box">
                            <div class="summary-label">Matched Projects</div>
                            <div class="summary-value"><?php echo number_format((int)$summary['count']); ?></div>
                        </div>
                        <div class="summary-box">
                            <div class="summary-label">Total Budget</div>
                            <div class="summary-value">₱<?php echo number_format((float)$summary['budget'], 2); ?></div>
                        </div>
                        <div class="summary-box">
                            <div class="summary-label">Average Budget</div>
                            <div class="summary-value">₱<?php echo number_format((float)$summary['avg'], 2); ?></div>
                        </div>
                    </div>

                    <div class="report-table-wrap">
                        <div class="table-responsive">
                            <table class="table table-sm align-middle">
                                <thead>
                                    <tr>
                                        <th>AIP Code</th>
                                        <th>Sector</th>
                                        <th>Description</th>
                                        <th>Office</th>
                                        <th>Barangay</th>
                                        <th>Dates</th>
                                        <th>Total Budget</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($rows)): ?>
                                        <tr><td colspan="7" class="text-center">No matching records found</td></tr>
                                    <?php else: ?>
                                        <?php foreach ($rows as $row): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($row['aip_reference_code'] ?? 'N/A'); ?></td>
                                                <td><?php echo htmlspecialchars($row['sector_category'] ?? 'N/A'); ?></td>
                                                <td><?php echo htmlspecialchars($row['ppa_description'] ?? 'N/A'); ?></td>
                                                <td><?php echo htmlspecialchars($row['implementing_office'] ?? 'N/A'); ?></td>
                                                <td><?php echo htmlspecialchars($row['barangay_name'] ?? 'N/A'); ?></td>
                                                <td>
                                                    <?php echo $row['start_date'] ? htmlspecialchars($row['start_date']) : '-'; ?>
                                                    to
                                                    <?php echo $row['completion_date'] ? htmlspecialchars($row['completion_date']) : '-'; ?>
                                                </td>
                                                <td>₱<?php echo number_format((float)$row['total'], 2); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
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
