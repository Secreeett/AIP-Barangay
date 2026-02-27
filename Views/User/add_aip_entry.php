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
$has_subsector_column = false;
try {
    $stmt_col = $conn->query("SHOW COLUMNS FROM all_projects LIKE 'subsector'");
    $has_subsector_column = (bool)$stmt_col->fetch();
} catch (PDOException $e) {
    $has_subsector_column = false;
}

// Initialize variables
$success = false;
$error = '';
$show_duplicate_alert = false;

// Get logged-in user's barangay_id
$barangay_id = null;
$user_barangay_name = '';
try {
    $stmt = $conn->prepare("SELECT barangay_id FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    
    if ($user && $user['barangay_id']) {
        $barangay_id = $user['barangay_id'];
        
        // Get barangay name for display
        $stmt2 = $conn->prepare("SELECT barangay_name FROM all_barangay WHERE id = ?");
        $stmt2->execute([$barangay_id]);
        $barangay = $stmt2->fetch();
        $user_barangay_name = $barangay ? $barangay['barangay_name'] : '';
    } else {
        $error = "Your account is not associated with a barangay. Please contact administrator.";
    }
} catch (PDOException $e) {
    error_log('add_aip_entry user load error: ' . $e->getMessage());
    $error = 'Error loading user information. Please try again.';
}

// Generate AIP Reference Code
function generateAIPReferenceCode($conn) {
    // Format: SECTOR-SUBSECTOR-PROGRAM-PROJECT-ACTIVITY
    // Example: 1000-000-001-001-001
    
    // For now, return a placeholder format that will be updated when form is submitted
    return 'XXXX-000-XXX-XXX-XXX';
}

$auto_generated_code = generateAIPReferenceCode($conn);

$available_funding_sources = [
    'General Fund - GF',
    '20% development fund - DF',
    'Local Disaster Risk Reduction Management Fund - LDRRMF'
];

$selected_funding_sources_form = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['funding_source']) && is_array($_POST['funding_source'])) {
    $selected_funding_sources_form = array_values(array_intersect($available_funding_sources, $_POST['funding_source']));
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Get form data
        $sector_category = $_POST['sector_category'] ?? '';
        $project_title = $_POST['project_title'] ?? '';
        $sector = $_POST['sector'] ?? '';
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
        
        // Get barangay_id from logged-in user (not from form)
        $barangay_id = isset($_SESSION['barangay_id']) ? $_SESSION['barangay_id'] : null;
        
        // If not in session, get from database
        if (!$barangay_id) {
            $stmt_user = $conn->prepare("SELECT barangay_id FROM users WHERE id = ?");
            $stmt_user->execute([$_SESSION['user_id']]);
            $user_data = $stmt_user->fetch();
            $barangay_id = $user_data ? $user_data['barangay_id'] : null;
        }
        
        if (!$barangay_id) {
            throw new Exception("Your account is not associated with a barangay. Please contact administrator.");
        }
        
        // Calculate total budget
        $total = $personal_services + $mooe + $capital_outlay + $financial_expences;
        
        // Generate AIP Reference Code
        $subsector_code = '000';
        $sector_code = substr($sector, 0, 4); // Get first 4 digits (e.g., "1000")
        $program_code = str_pad($program, 3, '0', STR_PAD_LEFT);
        $project_code = str_pad($project, 3, '0', STR_PAD_LEFT);
        $activity_code = str_pad($activity, 3, '0', STR_PAD_LEFT);
        $aip_reference_code = $sector_code . '-' . $subsector_code . '-' . $program_code . '-' . $project_code . '-' . $activity_code;
        
        // Validate required fields
        if (empty($sector_category) || empty($project_title)) {
            throw new Exception("Please fill in all required fields.");
        }
        
        if (!$barangay_id) {
            throw new Exception("Your account is not associated with a barangay. Please contact administrator.");
        }

        // Prevent duplicate AIP reference code for the same user
        $stmt_duplicate = $conn->prepare("SELECT id FROM all_projects WHERE aip_reference_code = ? AND created_by = ? LIMIT 1");
        $stmt_duplicate->execute([$aip_reference_code, $_SESSION['user_id']]);
        if ($stmt_duplicate->fetch()) {
            $show_duplicate_alert = true;
            throw new Exception("Duplicate AIP Reference Code. You cannot submit the same AIP Reference Code twice.");
        }
        
        // Insert into database (table name lowercase to match schema: all_projects)
                if ($has_subsector_column) {
                    $stmt = $conn->prepare("\n                INSERT INTO all_projects (\n                    aip_reference_code, subsector, sector_category, ppa_description, implementing_office,\n                    barangay_id, start_date, completion_date, expected_output, funding_source,\n                    personal_services, mooe, capital_outlay, financial_expences, total, created_by\n                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)\n            ");

                    $stmt->execute([
                        $aip_reference_code,
                        $subsector_code,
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
                        $_SESSION['user_id']
                    ]);
                } else {
                    $stmt = $conn->prepare("\n                INSERT INTO all_projects (\n                    aip_reference_code, sector_category, ppa_description, implementing_office,\n                    barangay_id, start_date, completion_date, expected_output, funding_source,\n                    personal_services, mooe, capital_outlay, financial_expences, total, created_by\n                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)\n            ");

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
                        $_SESSION['user_id']
                    ]);
                }
        
        $success = true;
        $error = '';
        
        // Reset form or redirect
        header('Location: all_projects.php?success=1');
        exit();
        
    } catch (Exception $e) {
        $error = $e->getMessage();
    } catch (PDOException $e) {
        error_log('add_aip_entry save error: ' . $e->getMessage());
        $error = 'Database error occurred while saving. Please try again.';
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
    <title>Add New AIP Entry - AIP Barangay Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/simple-datatables@7.1.2/dist/style.min.css" rel="stylesheet" />
    <link href="../../Template/Bootstrap-Dashboard/css/styles.css" rel="stylesheet" />
    <script src="https://use.fontawesome.com/releases/v6.3.0/js/all.js" crossorigin="anonymous"></script>
    <style>
        body.sb-nav-fixed { background: #f5f8fe; }
        main { background: transparent; }

        h2.mb-0 {
            color: #1e293b;
            letter-spacing: 0.2px;
        }

        .breadcrumb .breadcrumb-item,
        .breadcrumb .breadcrumb-item a {
            color: #64748b;
        }
        
        .form-container {
            background: #ffffff;
            padding: 28px;
            border-radius: 16px;
            box-shadow: 0 10px 24px rgba(30, 58, 138, 0.08);
            margin-bottom: 30px;
            border: 1px solid #dce7f7;
        }
        
        .form-section {
            margin-bottom: 28px;
            padding: 20px;
            background: #f8fbff;
            border-radius: 14px;
            border: 1px solid #dbe7f9;
        }
        
        .section-header {
            background: linear-gradient(180deg, #eff6ff 0%, #e5efff 100%);
            color: #1e3a8a;
            padding: 12px 16px;
            margin: -20px -20px 20px -20px;
            border-radius: 14px 14px 0 0;
            font-weight: 800;
            font-size: 1rem;
            border-bottom: 1px solid #dbeafe;
        }

        .section-subtitle {
            margin: -8px 0 16px;
            color: #64748b;
            font-size: 0.86rem;
        }

        .form-guide {
            background: #f8fbff;
            border: 1px solid #dbeafe;
            color: #334155;
            border-radius: 10px;
            padding: 10px 12px;
            margin-bottom: 18px;
            font-size: 0.9rem;
        }

        .form-guide strong {
            color: #1e3a8a;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 16px;
            margin-bottom: 0;
        }
        
        .form-group {
            margin-bottom: 16px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 700;
            color: #334155;
            font-size: 0.9rem;
        }
        
        .form-group .form-control,
        .form-group select.form-control {
            width: 100%;
            padding: 11px 13px;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            font-size: 0.95rem;
            font-weight: 700;
            color: #334155;
            background: #ffffff;
            transition: border-color 0.2s, box-shadow 0.2s;
        }
        
        .form-group .form-control:focus,
        .form-group select.form-control:focus {
            outline: none;
            border-color: #60a5fa;
            box-shadow: 0 0 0 3px rgba(96, 165, 250, 0.2);
        }
        
        .form-group textarea.form-control {
            resize: vertical;
            min-height: 110px;
            padding: 12px 15px;
            font-weight: 700;
        }
        
        .form-group input[type="number"] {
            text-align: right;
        }
        
        .form-group small.text-muted {
            display: block;
            margin-top: 5px;
            font-size: 0.85rem;
            color: #64748b;
        }

        .funding-source-list {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 8px;
            margin-top: 4px;
        }

        .field-note {
            margin-top: 6px;
            color: #64748b;
            font-size: 0.84rem;
        }

        .funding-source-item {
            display: flex;
            align-items: center;
            gap: 10px;
            background: #ffffff;
            border: 1px solid #d6e2f3;
            border-radius: 10px;
            padding: 10px 12px;
            transition: background 0.2s, border-color 0.2s;
        }

        .funding-source-item:hover {
            background: #f0f7ff;
            border-color: #bfdbfe;
        }

        .funding-source-item input[type="checkbox"] {
            width: 16px;
            height: 16px;
            accent-color: #3b82f6;
        }
        
        .btn-submit {
            background: linear-gradient(180deg, #74a9fb 0%, #5f9af7 100%);
            color: #ffffff;
            padding: 12px 35px;
            border: 1px solid #5f9af7;
            border-radius: 10px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.2s;
            font-size: 1rem;
            box-shadow: 0 8px 20px rgba(59, 130, 246, 0.25);
        }
        
        .btn-submit:hover {
            background: linear-gradient(180deg, #5f9af7 0%, #4a89ee 100%);
            color: #ffffff;
            transform: translateY(-1px);
        }
        
        .btn-cancel {
            background: #64748b;
            color: #ffffff;
            padding: 12px 35px;
            border: none;
            border-radius: 10px;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            transition: background 0.2s;
            font-size: 1rem;
        }
        
        .btn-cancel:hover {
            background: #475569;
            color: #ffffff;
        }
        
        .form-actions {
            display: flex;
            gap: 15px;
            justify-content: flex-end;
            margin-top: 28px;
            padding-top: 20px;
            border-top: 1px solid #dbe5f2;
        }
        
        @media (max-width: 768px) {
            .form-container {
                padding: 18px;
                border-radius: 12px;
            }

            .form-section {
                padding: 16px;
            }
            
            .form-row {
                grid-template-columns: 1fr;
                gap: 14px;
            }
            
            .form-group {
                margin-bottom: 14px;
            }

            .form-actions {
                flex-direction: column-reverse;
            }

            .btn-submit,
            .btn-cancel {
                width: 100%;
                text-align: center;
            }
        }
        
        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 10px;
        }
        
        .alert-danger {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .alert-success {
            background: #dcfce7;
            color: #166534;
            border: 1px solid #bbf7d0;
        }
        
        .auto-generated {
            background: #eef4ff !important;
            color: #475569;
            border-color: #dbeafe !important;
            cursor: not-allowed;
        }

        /* Force bold text for readability (exclude icon glyphs) */
        body.sb-nav-fixed *:not(i):not(svg):not(path) {
            font-weight: 700 !important;
        }
    </style>
</head>
<body class="sb-nav-fixed">
    <?php include __DIR__ . '/../Admin/Layouts/navbar.php'; ?>

    <main>
        <div class="container-fluid px-3 px-md-4">
                    <!-- Page Title and Breadcrumbs -->
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div>
                            <h2 class="mb-0" style="font-size: 2rem; font-weight: 700;">Add New AIP Entry</h2>
                        </div>
                        <nav aria-label="breadcrumb">
                            <ol class="breadcrumb mb-0">
                                <li class="breadcrumb-item"><a href="landing.php"><i class="fas fa-home"></i></a></li>
                                <li class="breadcrumb-item"><a href="landing.php">Home</a></li>
                                <li class="breadcrumb-item active">Add AIP Entry</li>
                            </ol>
                        </nav>
                    </div>

                    <!-- Form Container -->
                    <div class="form-container">
                        <div class="form-guide">
                            <strong>Quick Guide:</strong> Fill out the form from top to bottom. Fields with <span style="color:#dc2626;">*</span> are required.
                        </div>

                        <?php if ($error): ?>
                            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                        <?php endif; ?>
                        
                        <?php if ($success): ?>
                            <div class="alert alert-success">AIP Entry added successfully!</div>
                        <?php endif; ?>
                        
                        <form method="POST" action="" id="aipForm">
                            <!-- Basic Information Section -->
                            <div class="form-section">
                                <div class="section-header">Step 1: Basic Information</div>
                                <p class="section-subtitle">Set the project identity and code parts first.</p>
                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="aip_reference_code">AIP Reference Code</label>
                                        <input type="text" class="form-control auto-generated" id="aip_reference_code" name="aip_reference_code" value="<?php echo htmlspecialchars($auto_generated_code); ?>" readonly>
                                        <small class="text-muted">Auto-generated from Sector + Subsector + Program + Project + Activity</small>
                                    </div>
                                    <div class="form-group">
                                        <label for="project_title">Project Title <span style="color: red;">*</span></label>
                                        <input type="text" class="form-control" id="project_title" name="project_title" placeholder="Enter Project Title" required>
                                    </div>
                                </div>
                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="sector">Sector <span style="color: red;">*</span></label>
                                        <select class="form-control" id="sector" name="sector" required>
                                            <option value="">Select Sector</option>
                                            <option value="1000 - General Public Services Sector">1000 - General Public Services Sector</option>
                                            <option value="3000 - Social Services Sector">3000 - Social Services Sector</option>
                                            <option value="8000 - Economic Services Sector">8000 - Economic Services Sector</option>
                                            <option value="9000 - Other Services">9000 - Other Services</option>
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label for="subsector">Subsector</label>
                                        <input type="text" class="form-control auto-generated" id="subsector" name="subsector" value="000" readonly>
                                        <small class="text-muted">Fixed value</small>
                                    </div>
                                    <div class="form-group">
                                        <label for="program">Program (3 digits) <span style="color: red;">*</span></label>
                                        <input type="text" class="form-control" id="program" name="program" placeholder="Type program" maxlength="3" pattern="[0-9]{3}" list="code-options" required>
                                        <small class="text-muted">Quick options: 001-020 (you can also type any number).</small>
                                    </div>
                                </div>
                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="sector_category">Sector Category <span style="color: red;">*</span></label>
                                        <select class="form-control" id="sector_category" name="sector_category" required>
                                            <option value="">-- Select Sector Category --</option>
                                        </select>
                                        <small class="text-muted">Choose a sector first to display available categories.</small>
                                    </div>
                                </div>
                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="project">Project (3 digits) <span style="color: red;">*</span></label>
                                        <input type="text" class="form-control" id="project" name="project" placeholder="Type project" maxlength="3" pattern="[0-9]{3}" list="code-options" required>
                                    </div>
                                    <div class="form-group">
                                        <label for="activity">Activity (3 digits) <span style="color: red;">*</span></label>
                                        <input type="text" class="form-control" id="activity" name="activity" placeholder="Type activity" maxlength="3" pattern="[0-9]{3}" list="code-options" required>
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
                                <?php if ($user_barangay_name): ?>
                                <div class="form-row">
                                    <div class="form-group">
                                        <label>Barangay</label>
                                        <input type="text" class="form-control auto-generated" value="<?php echo htmlspecialchars($user_barangay_name); ?>" readonly>
                                        <small class="text-muted">Automatically set based on your account</small>
                                    </div>
                                </div>
                                <?php endif; ?>
                            </div>

                            <!-- Implementation Details Section -->
                            <div class="form-section">
                                <div class="section-header">Step 2: Implementation Details</div>
                                <p class="section-subtitle">Add office, funding source, schedule, and expected output.</p>
                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="implementing_office">Implementing Office</label>
                                        <select class="form-control" id="implementing_office" name="implementing_office">
                                            <option value="">Select Implementing Office</option>
                                            <option value="Barangay Chairman">Barangay Chairman</option>
                                            <option value="SK Chairman">SK Chairman</option>
                                            <option value="Secretary">Secretary</option>
                                            <option value="Barangay Tanod">Barangay Tanod</option>
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label for="funding_source">Funding Source</label>
                                        <div class="field-note">You may select multiple funding sources.</div>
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
                                        <input type="date" class="form-control" id="start_date" name="start_date">
                                    </div>
                                    <div class="form-group">
                                        <label for="end_date">End Date</label>
                                        <input type="date" class="form-control" id="end_date" name="end_date">
                                    </div>
                                </div>
                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="expected_outputs">Expected Outputs</label>
                                        <textarea class="form-control" id="expected_outputs" name="expected_outputs" placeholder="Describe expected outputs"></textarea>
                                    </div>
                                </div>
                            </div>

                            <!-- Budget Breakdown Section -->
                            <div class="form-section">
                                <div class="section-header">Step 3: Budget Breakdown</div>
                                <p class="section-subtitle">Enter amounts per cost type; Total updates automatically.</p>
                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="personal_services">Personal Services (P)</label>
                                        <input type="number" class="form-control" id="personal_services" name="personal_services" value="0" step="0.01" min="0">
                                    </div>
                                    <div class="form-group">
                                        <label for="mooe">MOOE (P)</label>
                                        <input type="number" class="form-control" id="mooe" name="mooe" value="0" step="0.01" min="0">
                                    </div>
                                    <div class="form-group">
                                        <label for="capital_outlay">Capital Outlay (P)</label>
                                        <input type="number" class="form-control" id="capital_outlay" name="capital_outlay" value="0" step="0.01" min="0">
                                    </div>
                                    <div class="form-group">
                                        <label for="financial_expences">Financial Expenses (P)</label>
                                        <input type="number" class="form-control" id="financial_expences" name="financial_expences" value="0" step="0.01" min="0">
                                    </div>
                                    <div class="form-group">
                                        <label for="total_budget">Total (P)</label>
                                        <input type="number" class="form-control" id="total_budget" name="total_budget" value="0" step="0.01" min="0" readonly>
                                    </div>
                                </div>
                            </div>

                            <!-- Form Actions -->
                            <div class="form-actions">
                                <a href="all_projects.php" class="btn-cancel">Cancel</a>
                                <button type="submit" class="btn-submit">Submit</button>
                            </div>
                        </form>
                    </div>
        </div>
    </main>

    <?php include __DIR__ . '/../Admin/Layouts/footer.php'; ?>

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

        const initialSector = <?php echo json_encode($_POST['sector'] ?? ''); ?>;
        const initialSectorCategory = <?php echo json_encode($_POST['sector_category'] ?? ''); ?>;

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

        // Ensure sector categories reflect the selected sector on load (including post-back scenarios)
        populateSectorCategories(sectorSelect.value, initialSectorCategory);
    </script>
</body>
</html>

