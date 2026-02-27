<?php
session_start();
require_once __DIR__ . '/../../Database/connection.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../Pages/Login.php');
    exit();
}

$conn = getDB();
$is_admin = (($_SESSION['user_role'] ?? 'user') === 'admin');
$available_years = [];
$barangays = [];
$user_barangay_id = null;
$user_barangay_name = '';

try {
    $stmt_years = $conn->query("SELECT DISTINCT YEAR(start_date) AS year FROM all_projects WHERE start_date IS NOT NULL ORDER BY year DESC");
    $available_years = array_filter($stmt_years->fetchAll(PDO::FETCH_COLUMN));

    if ($is_admin) {
        $stmt_barangays = $conn->query("SELECT id, barangay_name FROM all_barangay ORDER BY barangay_name ASC");
        $barangays = $stmt_barangays->fetchAll();
    } else {
        $stmt_user = $conn->prepare("SELECT u.barangay_id, b.barangay_name FROM users u LEFT JOIN all_barangay b ON u.barangay_id = b.id WHERE u.id = ? LIMIT 1");
        $stmt_user->execute([$_SESSION['user_id']]);
        $row_user = $stmt_user->fetch();
        $user_barangay_id = $row_user['barangay_id'] ?? null;
        $user_barangay_name = $row_user['barangay_name'] ?? '';
    }
} catch (Exception $e) {
    error_log('Export page load error: ' . $e->getMessage());
}

$should_download = isset($_GET['download']) && $_GET['download'] === '1';
if ($should_download) {
    ob_start();
    require_once __DIR__ . '/../../vendor/autoload.php';
    require_once __DIR__ . '/../../Controllers/ExportController.php';
    require_once __DIR__ . '/../../Controllers/AuditLogger.php';

    try {
        $year = isset($_GET['year']) && $_GET['year'] !== '' ? intval($_GET['year']) : null;

        if (ob_get_level()) {
            ob_end_clean();
        }

        $exportController = new ExportController();

        if ($is_admin) {
            $exportController->exportAllProjects($year);
        } else {
            if (!$user_barangay_id) {
                http_response_code(403);
                exit('Your account is not linked to a barangay.');
            }
            $exportController->exportBarangayAIP((int)$user_barangay_id, $year);
        }
        exit();
    } catch (Exception $e) {
        error_log('Export projects download error: ' . $e->getMessage());
        http_response_code(500);
        exit('Failed to export projects. Please try again.');
    }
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
    <title>Export Projects - AIP Digital System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="../../Template/Bootstrap-Dashboard/css/styles.css" rel="stylesheet" />
    <script src="https://use.fontawesome.com/releases/v6.3.0/js/all.js" crossorigin="anonymous"></script>
    <style>
        body.sb-nav-fixed { background: #f5f8fe; }
        main {
            padding: 14px;
        }

        .export-page {
            max-width: 1100px;
            margin: 0 auto;
        }

        .export-card {
            background: #ffffff;
            border: 1px solid #dce7f7;
            border-radius: 16px;
            box-shadow: 0 8px 20px rgba(30, 58, 138, 0.08);
            padding: 22px;
        }

        .export-title {
            font-size: 1.85rem;
            font-weight: 800;
            color: #1e293b;
            margin-bottom: 6px;
        }

        .export-sub {
            color: #64748b;
            margin-bottom: 16px;
            font-weight: 600;
        }

        .option-box {
            border: 1px solid #dbe5f2;
            border-radius: 12px;
            padding: 16px;
            background: #f8fbff;
            margin-bottom: 14px;
        }

        .option-box h5 {
            margin: 0 0 10px;
            color: #1e3a8a;
            font-size: 1rem;
            font-weight: 800;
        }

        .muted-help {
            font-size: 0.9rem;
            color: #64748b;
            margin-bottom: 12px;
        }

        .btn-export-main {
            background: linear-gradient(180deg, #74a9fb 0%, #5f9af7 100%);
            border: 1px solid #5f9af7;
            color: #ffffff;
            font-weight: 700;
        }

        .btn-export-main:hover {
            background: linear-gradient(180deg, #5f9af7 0%, #4a89ee 100%);
            color: #ffffff;
        }
    </style>
</head>
<body class="sb-nav-fixed">
    <?php include __DIR__ . '/../Admin/Layouts/navbar.php'; ?>

    <main>
        <div class="export-page">
            <div class="export-card">
                <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                    <div>
                        <div class="export-title">Export Projects</div>
                        <div class="export-sub">Download AIP project data as Excel file.</div>
                    </div>
                    <a href="landing.php" class="btn btn-outline-secondary btn-sm"><i class="fas fa-arrow-left me-1"></i> Back to Home</a>
                </div>

                <?php if ($is_admin): ?>
                    <div class="option-box">
                        <h5><i class="fas fa-file-excel me-2"></i>Export All Projects</h5>
                        <div class="muted-help">Optional: select a year filter, or leave as all years.</div>
                        <form method="GET" action="">
                            <input type="hidden" name="download" value="1">
                            <div class="row g-2 align-items-end">
                                <div class="col-md-4">
                                    <label class="form-label fw-bold">Year</label>
                                    <select name="year" class="form-select">
                                        <option value="">All Years</option>
                                        <?php foreach ($available_years as $year): ?>
                                            <option value="<?php echo (int)$year; ?>"><?php echo (int)$year; ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <button type="submit" class="btn btn-export-main w-100"><i class="fas fa-download me-1"></i> Download All Projects</button>
                                </div>
                            </div>
                        </form>
                    </div>

                    <div class="option-box">
                        <h5><i class="fas fa-map-marker-alt me-2"></i>Export Per Barangay</h5>
                        <div class="muted-help">Choose a barangay and year, then download its AIP export.</div>
                        <form method="GET" action="export_barangay.php">
                            <div class="row g-2 align-items-end">
                                <div class="col-md-4">
                                    <label class="form-label fw-bold">Barangay</label>
                                    <select name="id" class="form-select" required>
                                        <option value="">Select Barangay</option>
                                        <?php foreach ($barangays as $barangay): ?>
                                            <option value="<?php echo (int)$barangay['id']; ?>"><?php echo htmlspecialchars($barangay['barangay_name']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label fw-bold">Year</label>
                                    <select name="year" class="form-select">
                                        <option value="">All Years</option>
                                        <?php foreach ($available_years as $year): ?>
                                            <option value="<?php echo (int)$year; ?>"><?php echo (int)$year; ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <button type="submit" class="btn btn-export-main w-100"><i class="fas fa-download me-1"></i> Download Barangay Export</button>
                                </div>
                            </div>
                        </form>
                    </div>
                <?php else: ?>
                    <div class="option-box">
                        <h5><i class="fas fa-file-excel me-2"></i>Export My Barangay Projects</h5>
                        <div class="muted-help">
                            <?php if ($user_barangay_name): ?>
                                Barangay: <strong><?php echo htmlspecialchars($user_barangay_name); ?></strong>
                            <?php else: ?>
                                Your account is not linked to a barangay.
                            <?php endif; ?>
                        </div>

                        <?php if ($user_barangay_id): ?>
                            <form method="GET" action="">
                                <input type="hidden" name="download" value="1">
                                <div class="row g-2 align-items-end">
                                    <div class="col-md-4">
                                        <label class="form-label fw-bold">Year</label>
                                        <select name="year" class="form-select">
                                            <option value="">All Years</option>
                                            <?php foreach ($available_years as $year): ?>
                                                <option value="<?php echo (int)$year; ?>"><?php echo (int)$year; ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <button type="submit" class="btn btn-export-main w-100"><i class="fas fa-download me-1"></i> Download My Export</button>
                                    </div>
                                </div>
                            </form>
                        <?php else: ?>
                            <div class="alert alert-warning mb-0">Cannot export because no barangay is assigned to your account.</div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <?php include __DIR__ . '/../Admin/Layouts/footer.php'; ?>
</body>
</html>

