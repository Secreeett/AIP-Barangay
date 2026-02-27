<?php
session_start();
// Check if user is logged in (assuming session contains user info)
// If not logged in, redirect to login page
if (!isset($_SESSION['user_id'])) {
    header('Location: ../Pages/Login.php');
    exit();
}

// Get user role from session (default to 'user' if not set)
$user_role = isset($_SESSION['user_role']) ? $_SESSION['user_role'] : 'user';
$is_admin = ($user_role === 'admin');

// Connect to database
require_once '../../Database/connection.php';
$conn = getDB();

// Debug: Check if connection is successful
if (!$conn) {
    die("Database connection failed!");
}

// Get statistics from database
try {
    // Total Projects
    $stmt = $conn->query("SELECT COUNT(*) as total FROM All_projects");
    $total_projects = $stmt->fetch()['total'];
    
    // Total Barangays
    $stmt = $conn->query("SELECT COUNT(*) as total FROM all_barangay");
    $total_barangays = $stmt->fetch()['total'];
    
    // Total Users
    $stmt = $conn->query("SELECT COUNT(*) as total FROM Users");
    $total_users = $stmt->fetch()['total'];
    
    // Get recent projects for the table
    $stmt = $conn->prepare("
        SELECT p.*, b.barangay_name, u.username as created_by_name 
        FROM All_projects p 
        LEFT JOIN all_barangay b ON p.barangay_id = b.id 
        LEFT JOIN Users u ON p.created_by = u.id 
        ORDER BY p.created_at DESC 
        LIMIT 10
    ");
    $stmt->execute();
    $recent_projects = $stmt->fetchAll();
    
    // Get monthly project count for chart
    $stmt = $conn->query("
        SELECT MONTH(created_at) as month, COUNT(*) as count 
        FROM All_projects 
        WHERE YEAR(created_at) = YEAR(CURDATE())
        GROUP BY MONTH(created_at)
        ORDER BY month
    ");
    $monthly_data = $stmt->fetchAll();
    
    // Get projects by barangay for chart
    $stmt = $conn->query("
        SELECT b.barangay_name, COUNT(p.id) as count 
        FROM all_barangay b 
        LEFT JOIN All_projects p ON b.id = p.barangay_id 
        GROUP BY b.id, b.barangay_name 
        ORDER BY count DESC 
        LIMIT 5
    ");
    $barangay_data = $stmt->fetchAll();
    
} catch (PDOException $e) {
    // Display error message for debugging
    $error_message = $e->getMessage();
    
    // Set default values if database error
    $total_projects = 0;
    $total_barangays = 0;
    $total_users = 0;
    $recent_projects = [];
    $monthly_data = [];
    $barangay_data = [];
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
    <title>Dashboard - AIP Barangay Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/simple-datatables@7.1.2/dist/style.min.css" rel="stylesheet" />
    <link href="../../Template/Bootstrap-Dashboard/css/styles.css" rel="stylesheet" />
    <script src="https://use.fontawesome.com/releases/v6.3.0/js/all.js" crossorigin="anonymous"></script>
    <style>
        body.sb-nav-fixed { background: #f5f8fe; }
        #layoutSidenav_content main { background: transparent; }

        h1.mt-4 {
            color: #0f172a;
            font-weight: 700;
            letter-spacing: -0.02em;
        }

        .breadcrumb-item.active {
            color: #64748b;
        }

        .stats-card {
            border: 1px solid #d7e4fb;
            border-radius: 14px;
            box-shadow: 0 6px 14px rgba(30, 58, 138, 0.08);
            overflow: hidden;
            color: #1e293b !important;
        }

        .stats-project { background: linear-gradient(135deg, #e8f1ff 0%, #dceaff 100%); }
        .stats-barangay { background: linear-gradient(135deg, #e6f7ff 0%, #d9f1ff 100%); }
        .stats-users { background: linear-gradient(135deg, #efeaff 0%, #e5ddff 100%); }

        .stats-card .card-body { background: transparent !important; }
        .stats-card .text-white-50 { color: #475569 !important; }
        .stats-card .h4 { color: #0f172a !important; font-weight: 700; }
        .stats-card .card-footer {
            border-top: 1px solid #d4def4;
            background: rgba(255, 255, 255, 0.55) !important;
        }
        .stats-card .card-footer a,
        .stats-card .card-footer .small { color: #334155 !important; }

        .panel-card {
            background: #ffffff;
            border: 1px solid #dce7f7;
            border-radius: 14px;
            box-shadow: 0 4px 10px rgba(30, 58, 138, 0.05);
        }

        .panel-card .card-header {
            background: #f3f8ff;
            color: #1e293b;
            border-bottom: 1px solid #dce7f7;
            font-weight: 600;
        }

        .panel-card .card-body {
            background: #ffffff;
            color: #334155;
        }

        #datatablesSimple thead th {
            background: #eff6ff !important;
            color: #1e3a8a !important;
            border-color: #dbe5f2 !important;
            font-weight: 700;
        }

        #datatablesSimple tbody tr { background: #ffffff; color: #334155; }
        #datatablesSimple tbody tr:nth-child(even) { background: #f8fbff; }
        #datatablesSimple tbody tr:hover { background: #f1f6ff !important; }
        #datatablesSimple tbody td { border-color: #e2e8f0 !important; }

        .datatable-top, .datatable-bottom {
            color: #475569;
        }

        .datatable-selector, .datatable-input {
            border: 1px solid #cbd5e1 !important;
            border-radius: 8px;
            background: #ffffff;
            color: #334155;
        }

        .btn-outline-primary {
            border-color: #2563eb;
            color: #1d4ed8;
        }

        .btn-outline-primary:hover {
            background: #2563eb;
            border-color: #2563eb;
            color: #fff;
        }

        .btn-outline-success {
            border-color: #0f766e;
            color: #0f766e;
        }

        .btn-outline-success:hover {
            background: #0f766e;
            border-color: #0f766e;
            color: #fff;
        }
    </style>
</head>
<body class="sb-nav-fixed">
    <?php include __DIR__ . '/Layouts/navbar.php'; ?>

    <div id="layoutSidenav">
        <?php include __DIR__ . '/Layouts/sidebar.php'; ?>

        <!-- Main Content -->
        <div id="layoutSidenav_content">
            <main>
                <div class="container-fluid px-4">
                    <h1 class="mt-4">Dashboard</h1>
                    <ol class="breadcrumb mb-4">
                        <li class="breadcrumb-item"><a href="landing.php">Home</a></li>
                        <li class="breadcrumb-item active">Dashboard</li>
                    </ol>
                    
                    <?php if (isset($error_message)): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <strong>Database Error:</strong> <?php echo htmlspecialchars($error_message); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Statistics Cards -->
                    <div class="row">
                        <div class="col-xl-4 col-md-6">
                            <div class="card stats-card stats-project mb-4">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <div class="small text-white-50">Total Projects</div>
                                            <div class="h4"><?php echo number_format($total_projects); ?></div>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="fas fa-project-diagram fa-2x"></i>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-footer d-flex align-items-center justify-content-between">
                                    <a class="small text-white stretched-link" href="../User/all_projects.php">View Details</a>
                                    <div class="small text-white"><i class="fas fa-angle-right"></i></div>
                                </div>
                            </div>
                        </div>
                        <div class="col-xl-4 col-md-6">
                            <div class="card stats-card stats-barangay mb-4">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <div class="small text-white-50">Total Barangays</div>
                                            <div class="h4"><?php echo number_format($total_barangays); ?></div>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="fas fa-map-marker-alt fa-2x"></i>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-footer d-flex align-items-center justify-content-between">
                                    <a class="small text-white stretched-link" href="../User/all_barangay.php">View Details</a>
                                    <div class="small text-white"><i class="fas fa-angle-right"></i></div>
                                </div>
                            </div>
                        </div>
                        <div class="col-xl-4 col-md-6">
                            <div class="card stats-card stats-users mb-4">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <div class="small text-white-50">Total Users</div>
                                            <div class="h4"><?php echo number_format($total_users); ?></div>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="fas fa-users fa-2x"></i>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-footer d-flex align-items-center justify-content-between">
                                    <a class="small text-white stretched-link" href="manage_users.php">View Details</a>
                                    <div class="small text-white"><i class="fas fa-angle-right"></i></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Charts Section -->
                    <div class="row">
                        <div class="col-xl-6">
                            <div class="card panel-card mb-4">
                                <div class="card-header">
                                    <i class="fas fa-chart-area me-1"></i>
                                    Monthly Projects Created
                                </div>
                                <div class="card-body">
                                    <canvas id="myAreaChart" width="100%" height="40"></canvas>
                                </div>
                            </div>
                        </div>
                        <div class="col-xl-6">
                            <div class="card panel-card mb-4">
                                <div class="card-header">
                                    <i class="fas fa-chart-bar me-1"></i>
                                    Projects by Barangay
                                </div>
                                <div class="card-body">
                                    <canvas id="myBarChart" width="100%" height="40"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Recent Activities Table -->
                    <div class="card panel-card mb-4">
                        <div class="card-header">
                            <i class="fas fa-table me-1"></i>
                            Recent Projects
                        </div>
                        <div class="card-body">
                            <table id="datatablesSimple">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>AIP Reference Code</th>
                                        <th>PPA Description</th>
                                        <th>Barangay</th>
                                        <th>Created By</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tfoot>
                                    <tr>
                                        <th>Date</th>
                                        <th>AIP Reference Code</th>
                                        <th>PPA Description</th>
                                        <th>Barangay</th>
                                        <th>Created By</th>
                                        <th>Actions</th>
                                    </tr>
                                </tfoot>
                                <tbody>
                                    <?php if (empty($recent_projects)): ?>
                                        <tr>
                                            <td colspan="6" class="text-center">No projects found</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($recent_projects as $project): ?>
                                            <tr>
                                                <td><?php echo date('Y-m-d', strtotime($project['created_at'])); ?></td>
                                                <td><?php echo htmlspecialchars($project['aip_reference_code'] ?? 'N/A'); ?></td>
                                                <td><?php echo htmlspecialchars(substr($project['ppa_description'] ?? 'N/A', 0, 50)); ?><?php echo strlen($project['ppa_description'] ?? '') > 50 ? '...' : ''; ?></td>
                                                <td><?php echo htmlspecialchars($project['barangay_name'] ?? 'N/A'); ?></td>
                                                <td><?php echo htmlspecialchars($project['created_by_name'] ?? 'N/A'); ?></td>
                                                <td>
                                                    <button class="btn btn-sm btn-outline-primary"><i class="fas fa-eye"></i></button>
                                                    <button class="btn btn-sm btn-outline-success"><i class="fas fa-edit"></i></button>
                                                </td>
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

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
    <script src="../../Template/Bootstrap-Dashboard/js/scripts.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/2.8.0/Chart.min.js" crossorigin="anonymous"></script>
    <script src="../../Template/Bootstrap-Dashboard/assets/demo/chart-area-demo.js"></script>
    <script src="../../Template/Bootstrap-Dashboard/assets/demo/chart-bar-demo.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/simple-datatables@7.1.2/dist/umd/simple-datatables.min.js" crossorigin="anonymous"></script>
    <script src="../../Template/Bootstrap-Dashboard/js/datatables-simple-demo.js"></script>
    
    <!-- Custom Chart Scripts -->
    <script>
        // Prepare monthly data for chart
        <?php
        $month_names = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        $monthly_counts = array_fill(0, 12, 0);
        foreach ($monthly_data as $data) {
            $month_index = intval($data['month']) - 1;
            if ($month_index >= 0 && $month_index < 12) {
                $monthly_counts[$month_index] = intval($data['count']);
            }
        }
        ?>
        
        // Area Chart for Monthly Project Requests
        var ctx = document.getElementById("myAreaChart");
        var myLineChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($month_names); ?>,
                datasets: [{
                    label: "Projects Created",
                    lineTension: 0.3,
                    backgroundColor: "rgba(96,165,250,0.20)",
                    borderColor: "rgba(59,130,246,0.85)",
                    pointRadius: 5,
                    pointBackgroundColor: "rgba(59,130,246,0.85)",
                    pointBorderColor: "rgba(255,255,255,0.95)",
                    pointHoverRadius: 5,
                    pointHoverBackgroundColor: "rgba(37,99,235,1)",
                    pointHitRadius: 50,
                    pointBorderWidth: 2,
                    data: <?php echo json_encode($monthly_counts); ?>,
                }],
            },
            options: {
                scales: {
                    xAxes: [{
                        time: {
                            unit: 'month'
                        },
                        gridLines: {
                            display: false
                        },
                        ticks: {
                            maxTicksLimit: 12
                        }
                    }],
                    yAxes: [{
                        ticks: {
                            min: 0,
                            maxTicksLimit: 5
                        },
                        gridLines: {
                            color: "rgba(0, 0, 0, .125)",
                        }
                    }],
                },
                legend: {
                    display: false
                }
            }
        });

        // Prepare barangay data for chart
        <?php
        $barangay_labels = [];
        $barangay_counts = [];
        foreach ($barangay_data as $data) {
            $barangay_labels[] = $data['barangay_name'];
            $barangay_counts[] = intval($data['count']);
        }
        ?>
        
        // Bar Chart for Projects by Barangay
        var ctx2 = document.getElementById("myBarChart");
        var myBarChart = new Chart(ctx2, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode($barangay_labels); ?>,
                datasets: [{
                    label: "Number of Projects",
                    backgroundColor: "rgba(125,211,252,0.9)",
                    borderColor: "rgba(56,189,248,1)",
                    data: <?php echo json_encode($barangay_counts); ?>,
                }],
            },
            options: {
                scales: {
                    xAxes: [{
                        gridLines: {
                            display: false
                        },
                        ticks: {
                            maxTicksLimit: 6
                        }
                    }],
                    yAxes: [{
                        ticks: {
                            min: 0,
                            maxTicksLimit: 5
                        },
                        gridLines: {
                            display: true
                        }
                    }],
                },
                legend: {
                    display: false
                }
            }
        });
    </script>
</body>
</html>
