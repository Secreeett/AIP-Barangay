<?php
session_start();
// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../Pages/Login.php');
    exit();
}

// Check if user is admin
$user_role = isset($_SESSION['user_role']) ? $_SESSION['user_role'] : 'user';
$is_admin = ($user_role === 'admin');

// Connect to database
require_once '../../Database/connection.php';
$conn = getDB();
$has_subsector_column = false;
try {
    $stmt_col = $conn->query("SHOW COLUMNS FROM all_projects LIKE 'subsector'");
    $has_subsector_column = (bool)$stmt_col->fetch();
} catch (PDOException $e) {
    $has_subsector_column = false;
}

// Get logged-in user's barangay_id (barangay users may only edit their own barangay's AIP)
$user_barangay_id = null;
if (!$is_admin && isset($_SESSION['user_id'])) {
    try {
        $stmt_u = $conn->prepare("SELECT barangay_id FROM users WHERE id = ?");
        $stmt_u->execute([$_SESSION['user_id']]);
        $row = $stmt_u->fetch();
        if ($row && !empty($row['barangay_id'])) {
            $user_barangay_id = (int) $row['barangay_id'];
        }
    } catch (PDOException $e) { /* ignore */ }
}

// Initialize variables
$success = false;
$error = '';
$show_duplicate_alert = false;
$project_data = null;
$barangays = [];

// Get project ID from URL
$project_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if (!$project_id) {
    header('Location: all_projects.php');
    exit();
}

// Get all barangays for dropdown (admin can select any barangay)
try {
    $stmt = $conn->query("SELECT id, barangay_name FROM all_barangay ORDER BY barangay_name");
    $barangays = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log('edit_aip_entry barangay load error: ' . $e->getMessage());
    $error = 'Error loading barangays. Please try again.';
}

// Load project data
try {
    $stmt = $conn->prepare("SELECT * FROM all_projects WHERE id = ?");
    $stmt->execute([$project_id]);
    $project_data = $stmt->fetch();
    
    if (!$project_data) {
        header('Location: all_projects.php?error=' . urlencode('Project not found'));
        exit();
    }
    // Barangay user may only edit AIP of their own barangay
    if (!$is_admin) {
        if ($user_barangay_id === null) {
            header('Location: all_projects.php?error=' . urlencode('Your account is not linked to a barangay.'));
            exit();
        }
        if ((int)$project_data['barangay_id'] !== $user_barangay_id) {
            header('Location: all_projects.php?error=' . urlencode('You can only edit AIP entries of your own barangay.'));
            exit();
        }
    }
} catch (PDOException $e) {
    error_log('edit_aip_entry project load error: ' . $e->getMessage());
    $error = 'Error loading project details. Please try again.';
}

$current_barangay_name = '';
if ($project_data) {
    foreach ($barangays as $b) {
        if ((int)$b['id'] === (int)$project_data['barangay_id']) {
            $current_barangay_name = $b['barangay_name'];
            break;
        }
    }
}

// Parse AIP reference code to get sector, subsector, program, project, activity
$aip_parts = explode('-', $project_data['aip_reference_code'] ?? '');
$sector_code = $aip_parts[0] ?? '';
$subsector_code = isset($project_data['subsector']) && $project_data['subsector'] !== ''
    ? str_pad((string)$project_data['subsector'], 3, '0', STR_PAD_LEFT)
    : '000';

if (count($aip_parts) >= 5) {
    $subsector_code = $aip_parts[1] ?: $subsector_code;
    $program_code = $aip_parts[2] ?? '';
    $project_code = $aip_parts[3] ?? '';
    $activity_code = $aip_parts[4] ?? '';
} else {
    // Backward compatibility for old 4-part code format
    $program_code = $aip_parts[1] ?? '';
    $project_code = $aip_parts[2] ?? '';
    $activity_code = $aip_parts[3] ?? '';
}

// Derive human-readable sector label from code
$sector_label = '';
switch ($sector_code) {
    case '1000':
        $sector_label = '1000 - General Public Services Sector';
        break;
    case '3000':
        $sector_label = '3000 - Social Services Sector';
        break;
    case '8000':
        $sector_label = '8000 - Economic Services Sector';
        break;
    case '9000':
        $sector_label = '9000 - Other Services';
        break;
}

$available_funding_sources = [
    'General Fund - GF',
    '20% development fund - DF',
    'Local Disaster Risk Reduction Management Fund - LDRRMF'
];

$selected_funding_sources_form = [];
if (!empty($project_data['funding_source'])) {
    $selected_funding_sources_form = array_map('trim', explode(',', $project_data['funding_source']));
    $selected_funding_sources_form = array_values(array_intersect($available_funding_sources, $selected_funding_sources_form));
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['funding_source']) && is_array($_POST['funding_source'])) {
    $selected_funding_sources_form = array_values(array_intersect($available_funding_sources, $_POST['funding_source']));
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $sector_category = $_POST['sector_category'] ?? '';
        $project_title = $_POST['project_title'] ?? '';
        $sector = $_POST['sector'] ?? '';
        $subsector_code_new = $_POST['subsector'] ?? '000';
        $program = $_POST['program'] ?? '';
        $project = $_POST['project'] ?? '';
        $activity = $_POST['activity'] ?? '';
        $implementing_office = $_POST['implementing_office'] ?? '';
        $selected_funding_sources = $_POST['funding_source'] ?? [];
        if (!is_array($selected_funding_sources)) {
            $selected_funding_sources = [];
        }
        $selected_funding_sources = array_values(array_intersect($available_funding_sources, $selected_funding_sources));
        $funding_source = !empty($selected_funding_sources) ? implode(', ', $selected_funding_sources) : null;
        $start_date = $_POST['start_date'] ?? null;
        $end_date = $_POST['end_date'] ?? null;
        $expected_outputs = $_POST['expected_outputs'] ?? '';
        $personal_services = floatval($_POST['personal_services'] ?? 0);
        $mooe = floatval($_POST['mooe'] ?? 0);
        $capital_outlay = floatval($_POST['capital_outlay'] ?? 0);
        $financial_expences = floatval($_POST['financial_expences'] ?? 0);

        $barangay_id = $is_admin
            ? intval($_POST['barangay_id'] ?? 0)
            : intval($user_barangay_id ?? 0);

        if (empty($sector_category) || empty($project_title) || !$barangay_id) {
            throw new Exception("Please fill in all required fields.");
        }

        $sector_code_new = substr($sector, 0, 4);
        $subsector_code_new = str_pad(preg_replace('/[^0-9]/', '', (string)$subsector_code_new), 3, '0', STR_PAD_LEFT);
        $program_code_new = str_pad($program, 3, '0', STR_PAD_LEFT);
        $project_code_new = str_pad($project, 3, '0', STR_PAD_LEFT);
        $activity_code_new = str_pad($activity, 3, '0', STR_PAD_LEFT);
        $aip_reference_code = $sector_code_new . '-' . $subsector_code_new . '-' . $program_code_new . '-' . $project_code_new . '-' . $activity_code_new;

        $owner_user_id = !empty($project_data['created_by']) ? (int)$project_data['created_by'] : (int)$_SESSION['user_id'];
        $stmt_duplicate = $conn->prepare("SELECT id FROM all_projects WHERE aip_reference_code = ? AND created_by = ? AND id <> ? LIMIT 1");
        $stmt_duplicate->execute([$aip_reference_code, $owner_user_id, $project_id]);
        if ($stmt_duplicate->fetch()) {
            $show_duplicate_alert = true;
            throw new Exception("Duplicate AIP Reference Code. You cannot submit the same AIP Reference Code twice.");
        }

        $total = $personal_services + $mooe + $capital_outlay + $financial_expences;

        if ($has_subsector_column) {
            $stmt = $conn->prepare("
                UPDATE all_projects SET
                    aip_reference_code = ?,
                    subsector = ?,
                    sector_category = ?,
                    ppa_description = ?,
                    implementing_office = ?,
                    barangay_id = ?,
                    start_date = ?,
                    completion_date = ?,
                    expected_output = ?,
                    funding_source = ?,
                    personal_services = ?,
                    mooe = ?,
                    capital_outlay = ?,
                    financial_expences = ?,
                    total = ?,
                    updated_at = NOW()
                WHERE id = ?
            ");

            $stmt->execute([
                $aip_reference_code,
                $subsector_code_new,
                $sector_category,
                $project_title,
                $implementing_office ?: null,
                $barangay_id,
                $start_date ?: null,
                $end_date ?: null,
                $expected_outputs ?: null,
                $funding_source,
                $personal_services,
                $mooe,
                $capital_outlay,
                $financial_expences,
                $total,
                $project_id
            ]);
        } else {
            $stmt = $conn->prepare("
                UPDATE all_projects SET
                    aip_reference_code = ?,
                    sector_category = ?,
                    ppa_description = ?,
                    implementing_office = ?,
                    barangay_id = ?,
                    start_date = ?,
                    completion_date = ?,
                    expected_output = ?,
                    funding_source = ?,
                    personal_services = ?,
                    mooe = ?,
                    capital_outlay = ?,
                    financial_expences = ?,
                    total = ?,
                    updated_at = NOW()
                WHERE id = ?
            ");

            $stmt->execute([
                $aip_reference_code,
                $sector_category,
                $project_title,
                $implementing_office ?: null,
                $barangay_id,
                $start_date ?: null,
                $end_date ?: null,
                $expected_outputs ?: null,
                $funding_source,
                $personal_services,
                $mooe,
                $capital_outlay,
                $financial_expences,
                $total,
                $project_id
            ]);
        }

        $success = true;
        header('Location: all_projects.php?success=1');
        exit();

    } catch (Exception $e) {
        $error = $e->getMessage();
    } catch (PDOException $e) {
        error_log('edit_aip_entry save error: ' . $e->getMessage());
        $error = 'Database error occurred while updating. Please try again.';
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
    <title>Edit AIP Entry - AIP Barangay Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/simple-datatables@7.1.2/dist/style.min.css" rel="stylesheet" />
    <link href="../../Template/Bootstrap-Dashboard/css/styles.css" rel="stylesheet" />
    <script src="https://use.fontawesome.com/releases/v6.3.0/js/all.js" crossorigin="anonymous"></script>
    <style>
        
        body.sb-nav-fixed { background: #e8e8e8; }
        #layoutSidenav_content main { background: transparent; }
        .form-container {
            background: #f2f2f2;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            margin-bottom: 30px;
            border: 1px solid #c4c4c4;
        }
        
        .form-section {
            margin-bottom: 30px;
            padding: 25px;
            background: #ebebeb;
            border-radius: 8px;
            border: 1px solid #c4c4c4;
        }
        
        .section-header {
            background: #A5C89E;
            color: #1a1a1a;
            padding: 12px 20px;
            margin: -30px -30px 20px -30px;
            border-radius: 10px 10px 0 0;
            font-weight: 600;
            font-size: 1.1rem;
            border-bottom: 1px solid #8fb886;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 700;
            color: #333;
        }
        
        .form-group .form-control,
        .form-group select.form-control {
            width: 100%;
            padding: 10px 15px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 0.95rem;
            font-weight: 700;
        }
        
        .form-group .form-control:focus,
        .form-group select.form-control:focus {
            outline: none;
            border-color: #A5C89E;
            box-shadow: 0 0 0 2px rgba(165, 200, 158, 0.35);
        }
        
        .form-group textarea.form-control {
            resize: vertical;
            min-height: 100px;
            font-weight: 700;
        }
        
        .form-group input[type="number"] {
            text-align: right;
        }

        .funding-source-list {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 10px;
            margin-top: 4px;
        }

        .funding-source-item {
            display: flex;
            align-items: center;
            gap: 10px;
            background: #f2f2f2;
            border: 1px solid #ddd;
            border-radius: 6px;
            padding: 10px 12px;
        }

        .funding-source-item input[type="checkbox"] {
            width: 16px;
            height: 16px;
            accent-color: #A5C89E;
        }
        
        .btn-submit {
            background: #A5C89E;
            color: #1a1a1a;
            padding: 12px 30px;
            border: none;
            border-radius: 5px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.3s;
            border: 1px solid #8fb886;
        }
        
        .btn-submit:hover {
            background: #8fb886;
            color: #1a1a1a;
        }
        
        .btn-cancel {
            background: #8a8a8a;
            color: #f2f2f2;
            padding: 12px 30px;
            border: none;
            border-radius: 5px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            transition: background 0.3s;
        }
        
        .btn-cancel:hover {
            background: #6b6b6b;
            color: #f2f2f2;
        }
        
        .form-actions {
            display: flex;
            gap: 15px;
            justify-content: flex-end;
            margin-top: 30px;
        }
        
        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 5px;
        }
        
        .alert-danger {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .auto-generated {
            background: #f8f9fa;
            color: #6c757d;
            cursor: not-allowed;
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
                            <h2 class="mb-0" style="font-size: 2rem; font-weight: 700;">Edit AIP Entry</h2>
                        </div>
                        <nav aria-label="breadcrumb">
                            <ol class="breadcrumb mb-0">
                                <li class="breadcrumb-item"><a href="landing.php"><i class="fas fa-home"></i></a></li>
                                <li class="breadcrumb-item"><a href="landing.php">Home</a></li>
                                <li class="breadcrumb-item"><a href="all_projects.php">All Projects</a></li>
                                <li class="breadcrumb-item active">Edit AIP Entry</li>
                            </ol>
                        </nav>
                    </div>

                    <!-- Form Container -->
                    <div class="form-container">
                        <?php if ($error): ?>
                            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                        <?php endif; ?>
                        
                        <?php if ($success): ?>
                            <div class="alert alert-success">AIP Entry updated successfully!</div>
                        <?php endif; ?>
                        
                        <form method="POST" action="" id="aipForm">
                            <!-- Basic Information Section -->
                            <div class="form-section">
                                <div class="section-header">Basic Information</div>
                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="aip_reference_code">AIP Reference Code</label>
                                        <input type="text" class="form-control auto-generated" id="aip_reference_code" name="aip_reference_code" value="<?php echo htmlspecialchars($project_data['aip_reference_code'] ?? ''); ?>" readonly>
                                        <small class="text-muted">Auto-generated</small>
                                    </div>
                                    <div class="form-group">
                                        <label for="project_title">Project Title <span style="color: red;">*</span></label>
                                        <input type="text" class="form-control" id="project_title" name="project_title" placeholder="Enter Project Title" value="<?php echo htmlspecialchars($project_data['ppa_description'] ?? ''); ?>" required>
                                    </div>
                                </div>
                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="sector">Sector <span style="color: red;">*</span></label>
                                        <select class="form-control" id="sector" name="sector" required>
                                            <option value="">Select Sector</option>
                                            <option value="1000 - General Public Services Sector" <?php echo ($sector_code === '1000') ? 'selected' : ''; ?>>1000 - General Public Services Sector</option>
                                            <option value="3000 - Social Services Sector" <?php echo ($sector_code === '3000') ? 'selected' : ''; ?>>3000 - Social Services Sector</option>
                                            <option value="8000 - Economic Services Sector" <?php echo ($sector_code === '8000') ? 'selected' : ''; ?>>8000 - Economic Services Sector</option>
                                            <option value="9000 - Other Services" <?php echo ($sector_code === '9000') ? 'selected' : ''; ?>>9000 - Other Services</option>
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label for="subsector">Subsector</label>
                                        <input type="text" class="form-control auto-generated" id="subsector" name="subsector" value="000" readonly>
                                        <small class="text-muted">Fixed value</small>
                                    </div>
                                    <div class="form-group">
                                        <label for="program">Program (3 digits) <span style="color: red;">*</span></label>
                                        <input type="text" class="form-control" id="program" name="program" placeholder="Type program" maxlength="3" pattern="[0-9]{3}" list="code-options" value="<?php echo htmlspecialchars($program_code); ?>" required>
                                        <small class="text-muted">Quick options: 001-020 (you can also type any number).</small>
                                    </div>
                                </div>
                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="sector_category">Sector Category <span style="color: red;">*</span></label>
                                        <select class="form-control" id="sector_category" name="sector_category" required>
                                            <option value="">-- Select Sector Category --</option>
                                        </select>
                                        <small class="text-muted">Selecting a sector will filter the category list.</small>
                                    </div>
                                </div>
                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="project">Project (3 digits) <span style="color: red;">*</span></label>
                                        <input type="text" class="form-control" id="project" name="project" placeholder="Type project" maxlength="3" pattern="[0-9]{3}" list="code-options" value="<?php echo htmlspecialchars($project_code); ?>" required>
                                    </div>
                                    <div class="form-group">
                                        <label for="activity">Activity (3 digits) <span style="color: red;">*</span></label>
                                        <input type="text" class="form-control" id="activity" name="activity" placeholder="Type activity" maxlength="3" pattern="[0-9]{3}" list="code-options" value="<?php echo htmlspecialchars($activity_code); ?>" required>
                                    </div>
                                </div>
                                <datalist id="code-options">
                                    <option value="001"></option>
                                    <option value="002"></option>
                                    <option value="003"></option>
                                    <option value="004"></option>
                                    <option value="005"></option>
                                    <option value="006"></option>
                                    <option value="007"></option>
                                    <option value="008"></option>
                                    <option value="009"></option>
                                    <option value="010"></option>
                                    <option value="011"></option>
                                    <option value="012"></option>
                                    <option value="013"></option>
                                    <option value="014"></option>
                                    <option value="015"></option>
                                    <option value="016"></option>
                                    <option value="017"></option>
                                    <option value="018"></option>
                                    <option value="019"></option>
                                    <option value="020"></option>
                                </datalist>
                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="barangay_id">Barangay <span style="color: red;">*</span></label>
                                        <?php if ($is_admin): ?>
                                        <select class="form-control" id="barangay_id" name="barangay_id" required>
                                            <option value="">Select Barangay</option>
                                            <?php foreach ($barangays as $barangay): ?>
                                                <option value="<?php echo $barangay['id']; ?>" <?php echo ($project_data['barangay_id'] == $barangay['id']) ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($barangay['barangay_name']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <?php else: ?>
                                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($current_barangay_name); ?>" readonly>
                                        <input type="hidden" name="barangay_id" value="<?php echo (int)$project_data['barangay_id']; ?>">
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>

                            <!-- Implementation Details Section -->
                            <div class="form-section">
                                <div class="section-header">Implementation Details</div>
                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="implementing_office">Implementing Office</label>
                                        <select class="form-control" id="implementing_office" name="implementing_office">
                                            <option value="">Select Implementing Office</option>
                                            <option value="Barangay Chairman" <?php echo (isset($project_data['implementing_office']) && $project_data['implementing_office'] == 'Barangay Chairman') ? 'selected' : ''; ?>>Barangay Chairman</option>
                                            <option value="SK Chairman" <?php echo (isset($project_data['implementing_office']) && $project_data['implementing_office'] == 'SK Chairman') ? 'selected' : ''; ?>>SK Chairman</option>
                                            <option value="Secretary" <?php echo (isset($project_data['implementing_office']) && $project_data['implementing_office'] == 'Secretary') ? 'selected' : ''; ?>>Secretary</option>
                                            <option value="Barangay Tanod" <?php echo (isset($project_data['implementing_office']) && $project_data['implementing_office'] == 'Barangay Tanod') ? 'selected' : ''; ?>>Barangay Tanod</option>
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label for="funding_source">Funding Source</label>
                                        <div class="funding-source-list" id="funding_source">
                                            <?php foreach ($available_funding_sources as $source): ?>
                                                <label class="funding-source-item">
                                                    <input type="checkbox" name="funding_source[]" value="<?php echo htmlspecialchars($source); ?>" <?php echo in_array($source, $selected_funding_sources_form, true) ? 'checked' : ''; ?>>
                                                    <span><?php echo htmlspecialchars($source); ?></span>
                                                </label>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                </div>
                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="start_date">Start Date</label>
                                        <input type="date" class="form-control" id="start_date" name="start_date" value="<?php echo $project_data['start_date'] ? date('Y-m-d', strtotime($project_data['start_date'])) : ''; ?>">
                                    </div>
                                    <div class="form-group">
                                        <label for="end_date">End Date</label>
                                        <input type="date" class="form-control" id="end_date" name="end_date" value="<?php echo $project_data['completion_date'] ? date('Y-m-d', strtotime($project_data['completion_date'])) : ''; ?>">
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label for="expected_outputs">Expected Outputs</label>
                                    <textarea class="form-control" id="expected_outputs" name="expected_outputs" placeholder="Describe expected outputs"><?php echo htmlspecialchars($project_data['expected_output'] ?? ''); ?></textarea>
                                </div>
                            </div>

                            <!-- Budget Breakdown Section -->
                            <div class="form-section">
                                <div class="section-header">Budget Breakdown</div>
                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="personal_services">Personal Services (P)</label>
                                        <input type="number" class="form-control" id="personal_services" name="personal_services" value="<?php echo number_format($project_data['personal_services'] ?? 0, 2, '.', ''); ?>" step="0.01" min="0">
                                    </div>
                                    <div class="form-group">
                                        <label for="mooe">MOOE (P)</label>
                                        <input type="number" class="form-control" id="mooe" name="mooe" value="<?php echo number_format($project_data['mooe'] ?? 0, 2, '.', ''); ?>" step="0.01" min="0">
                                    </div>
                                    <div class="form-group">
                                        <label for="capital_outlay">Capital Outlay (P)</label>
                                        <input type="number" class="form-control" id="capital_outlay" name="capital_outlay" value="<?php echo number_format($project_data['capital_outlay'] ?? 0, 2, '.', ''); ?>" step="0.01" min="0">
                                    </div>
                                    <div class="form-group">
                                        <label for="financial_expences">Financial Expenses (P)</label>
                                        <input type="number" class="form-control" id="financial_expences" name="financial_expences" value="<?php echo number_format($project_data['financial_expences'] ?? 0, 2, '.', ''); ?>" step="0.01" min="0">
                                    </div>
                                    <div class="form-group">
                                        <label for="total_budget">Total (P)</label>
                                        <input type="number" class="form-control" id="total_budget" name="total_budget" value="<?php echo number_format($project_data['total'] ?? 0, 2, '.', ''); ?>" step="0.01" min="0" readonly>
                                    </div>
                                </div>
                            </div>

                            <!-- Form Actions -->
                            <div class="form-actions">
                                <a href="all_projects.php" class="btn-cancel">Cancel</a>
                                <button type="submit" class="btn-submit">Update</button>
                            </div>
                        </form>
                    </div>
                </div>
            </main>
            
            <?php include __DIR__ . '/../Admin/Layouts/footer.php'; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
    <script src="../../Template/Bootstrap-Dashboard/js/scripts.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        const showDuplicateAlert = <?php echo $show_duplicate_alert ? 'true' : 'false'; ?>;
        if (showDuplicateAlert) {
            Swal.fire({
                icon: 'error',
                title: 'Duplicate AIP Reference Code',
                text: 'May kapareho ka nang AIP Reference Code. Hindi puwedeng i-submit ulit.',
                confirmButtonText: 'OK'
            });
        }

        const sectorSelect = document.getElementById('sector');
        const sectorCategorySelect = document.getElementById('sector_category');

        const sectorCategoryOptions = {
            '1000 - General Public Services Sector': [
                '1000 - General Public Services Sector',
                'Executive Services',
                'Legislative Services',
                'Planning and Development Coordination Services',
                'Budgeting Services',
                'Treasury Services',
                'Accounting Services',
                'Administrative Services',
                'Civil Registry Services',
                'General Services',
                'Assessment of Real Property Services',
                'Auditing Services / Information Services',
                'Legal Services / Prosecution Services',
                'Administration of Justice Services',
                'Land Registration Services',
                'Claim Registration Services',
                'Police Services',
                'Fire Protection Services',
                'Repair and Maintenance of Government Facilities'
            ],
            '3000 - Social Services Sector': [
                '3000 - Social Services Sector',
                'Education and Manpower Development',
                'Public Education Services',
                'Medical Subsidiary Services',
                'Manpower Development Services',
                'Sports Center, Athletic Field, and Playground Maintenance Service',
                'Cultural Project Services',
                'Cultural/Conference/Convention Center Operation Services',
                'Health',
                'Health Services Field Projects (Immunization, Inoculation, Blood Donor Services)',
                'Day Care Clinic',
                'Hospital Services',
                'Chest Clinic',
                'Housing and Community Development',
                'Housing Projects',
                'Sanitary Services',
                'Street Cleaning',
                'Garbage Collection',
                'Sewerage and Drainage',
                'Street Lighting',
                'Community Development Services'
            ],
            '8000 - Economic Services Sector': [
                '8000 - Economic Services Sector',
                'Agricultural Services',
                'Veterinary Services',
                'Natural Resources Services',
                'Architectural Services',
                'Engineering Services',
                'Economic Enterprises and Public Utilities Operation Services',
                'Tourism Services'
            ],
            '9000 - Other Services': [
                '9000 - Other Services',
                'Services that cannot be categorized in any of the sectors identified above shall be under other services.'
            ]
        };

        const initialSector = <?php echo json_encode($_POST['sector'] ?? $sector_label); ?>;
        const initialSectorCategory = <?php echo json_encode($_POST['sector_category'] ?? ($project_data['sector_category'] ?? '')); ?>;

        if (initialSector) {
            sectorSelect.value = initialSector;
        }

        function populateSectorCategories(selectedSector, preselectedCategory = '') {
            sectorCategorySelect.innerHTML = '<option value="">-- Select Sector Category --</option>';

            const options = sectorCategoryOptions[selectedSector] || [];
            options.forEach(category => {
                const optionEl = document.createElement('option');
                optionEl.value = category;
                optionEl.textContent = category;
                if (category === preselectedCategory) {
                    optionEl.selected = true;
                }
                sectorCategorySelect.appendChild(optionEl);
            });

            sectorCategorySelect.disabled = options.length === 0;
        }

        // Auto-calculate total budget
        function calculateTotal() {
            const ps = parseFloat(document.getElementById('personal_services').value) || 0;
            const mooe = parseFloat(document.getElementById('mooe').value) || 0;
            const co = parseFloat(document.getElementById('capital_outlay').value) || 0;
            const fe = parseFloat(document.getElementById('financial_expences').value) || 0;
            const total = ps + mooe + co + fe;
            document.getElementById('total_budget').value = total.toFixed(2);
        }

        document.getElementById('personal_services').addEventListener('input', calculateTotal);
        document.getElementById('mooe').addEventListener('input', calculateTotal);
        document.getElementById('capital_outlay').addEventListener('input', calculateTotal);
        document.getElementById('financial_expences').addEventListener('input', calculateTotal);

        function updateAIPCode() {
            const sector = sectorSelect.value;
            const subsector = document.getElementById('subsector').value || '000';
            const program = document.getElementById('program').value;
            const project = document.getElementById('project').value;
            const activity = document.getElementById('activity').value;

            if (sector && program && project && activity) {
                const sectorCode = sector.substring(0, 4);
                const programCode = program.padStart(3, '0');
                const projectCode = project.padStart(3, '0');
                const activityCode = activity.padStart(3, '0');
                document.getElementById('aip_reference_code').value = sectorCode + '-' + subsector + '-' + programCode + '-' + projectCode + '-' + activityCode;
            }
        }

        sectorSelect.addEventListener('change', function () {
            populateSectorCategories(this.value);
            updateAIPCode();
        });
        function sanitizeCodeInput(inputEl) {
            inputEl.value = inputEl.value.replace(/[^0-9]/g, '').slice(0, 3);
        }

        function padCodeOnBlur(inputEl) {
            if (inputEl.value !== '') {
                inputEl.value = inputEl.value.padStart(3, '0');
            }
        }

        ['program', 'project', 'activity'].forEach((fieldId) => {
            const inputEl = document.getElementById(fieldId);
            inputEl.addEventListener('input', function () {
                sanitizeCodeInput(this);
                updateAIPCode();
            });
            inputEl.addEventListener('blur', function () {
                padCodeOnBlur(this);
                updateAIPCode();
            });
        });

        populateSectorCategories(sectorSelect.value, initialSectorCategory);
    </script>
</body>
</html>

