<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: ../Pages/Login.php');
    exit();
}

if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin') {
    header('Location: ../Admin/landing.php');
    exit();
}

$username = $_SESSION['username'] ?? 'User';
$userRole = $_SESSION['user_role'] ?? 'user';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <meta name="description" content="AIP Barangay Management System" />
    <meta name="author" content="AIP Barangay" />
    <title>AIP User Home</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
    <script src="https://use.fontawesome.com/releases/v6.3.0/js/all.js" crossorigin="anonymous"></script>
    <style>
        body {
            min-height: 100vh;
            background: linear-gradient(135deg, #eef4ff 0%, #dfe9ff 45%, #eaf2ff 100%);
            color: #0f172a;
            font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
        }

        .landing-wrap {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 32px 16px;
        }

        .landing-card {
            width: 100%;
            max-width: 1180px;
            background: #ffffff;
            border: 1px solid #dce7f7;
            border-radius: 18px;
            box-shadow: 0 10px 24px rgba(30, 58, 138, 0.08);
            padding: 24px;
        }

        .hero {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 12px;
            margin-bottom: 18px;
        }

        .hero h1 {
            margin: 0;
            font-size: 2rem;
            font-weight: 800;
            color: #1e293b;
        }

        .hero p {
            margin: 4px 0 0;
            color: #64748b;
            font-weight: 600;
        }

        .action-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(220px, 1fr));
            gap: 14px;
            margin-top: 16px;
        }

        .action-btn {
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            min-height: 64px;
            border-radius: 12px;
            border: 1px solid #dbeafe;
            background: #f8fbff;
            color: #1e3a8a;
            font-weight: 700;
            text-decoration: none;
            transition: all 0.2s ease;
        }

        .action-btn:hover {
            background: #eaf2ff;
            color: #1d4ed8;
            transform: translateY(-1px);
        }

        .logout-btn {
            border-radius: 10px;
            font-weight: 700;
        }

        @media (max-width: 768px) {
            .landing-card {
                padding: 18px;
            }

            .hero {
                flex-direction: column;
            }

            .action-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="landing-wrap">
        <section class="landing-card">
            <div class="hero">
                <div>
                    <h1>AIP Digital System</h1>
                    <p>Welcome, <?php echo htmlspecialchars($username); ?>. Piliin ang action na gusto mong gawin.</p>
                </div>
                <a class="btn btn-outline-danger logout-btn" href="../Pages/Logout.php">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>

            <div class="action-grid">
                <a href="add_aip_entry.php" class="action-btn"><i class="fas fa-plus-circle"></i> Add New AIP Entry</a>
                <a href="all_projects.php" class="action-btn"><i class="fas fa-folder-open"></i> View All Projects</a>
                <a href="all_barangay.php" class="action-btn"><i class="fas fa-map-marker-alt"></i> View Barangays</a>
                <a href="export_projects.php" class="action-btn"><i class="fas fa-file-export"></i> Export Projects</a>
            </div>

            
        </section>
    </div>
</body>
</html>
