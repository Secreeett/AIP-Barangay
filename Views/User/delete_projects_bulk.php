<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: ../Pages/Login.php');
    exit();
}

$user_role = isset($_SESSION['user_role']) ? $_SESSION['user_role'] : 'user';
$is_admin = ($user_role === 'admin');

if (!$is_admin) {
    header('Location: all_projects.php?error=' . urlencode('Only administrators can delete multiple projects.'));
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_POST['ids'])) {
    header('Location: all_projects.php?error=' . urlencode('No projects selected.'));
    exit();
}

require_once '../../Database/connection.php';
require_once '../../Controllers/Security.php';
$conn = getDB();

if (!requireValidCsrfOrFail($_POST['csrf_token'] ?? '')) {
    header('Location: all_projects.php?error=' . urlencode('Invalid security token. Please refresh and try again.'));
    exit();
}

$ids_raw = trim($_POST['ids']);
$ids = array_filter(array_map('intval', explode(',', $ids_raw)));

if (empty($ids)) {
    header('Location: all_projects.php?error=' . urlencode('No valid project IDs.'));
    exit();
}

$deleted = 0;
$errors = [];
$auditLogger = null;
if (file_exists(__DIR__ . '/../../Controllers/AuditLogger.php')) {
    require_once __DIR__ . '/../../Controllers/AuditLogger.php';
    try {
        $auditLogger = new AuditLogger($conn);
    } catch (Exception $e) {
        error_log("AuditLogger init: " . $e->getMessage());
    }
}

foreach ($ids as $project_id) {
    try {
        $stmt = $conn->prepare("SELECT id, aip_reference_code, ppa_description FROM all_projects WHERE id = ?");
        $stmt->execute([$project_id]);
        $project = $stmt->fetch();

        if (!$project) {
            continue;
        }

        $stmt = $conn->prepare("DELETE FROM all_projects WHERE id = ?");
        $stmt->execute([$project_id]);

        if ($stmt->rowCount() > 0) {
            $deleted++;
            if ($auditLogger) {
                try {
                    $desc = "Deleted AIP entry";
                    if (!empty($project['aip_reference_code'])) {
                        $desc .= ": " . $project['aip_reference_code'];
                        if (!empty($project['ppa_description'])) {
                            $desc .= " - " . $project['ppa_description'];
                        }
                    }
                    $auditLogger->logDelete('all_projects', $project_id, $desc, $project);
                } catch (Exception $e) {
                    error_log("Audit log error: " . $e->getMessage());
                }
            }
        }
    } catch (PDOException $e) {
        $errors[] = "Project ID {$project_id}";
        error_log("Bulk delete error (id {$project_id}): " . $e->getMessage());
    }
}

if ($deleted > 0 && empty($errors)) {
    header('Location: all_projects.php?success=' . urlencode($deleted . ' AIP entry(ies) deleted successfully.'));
} elseif ($deleted > 0 && !empty($errors)) {
    header('Location: all_projects.php?success=' . urlencode($deleted . ' deleted. Some entries could not be deleted.'));
} else {
    header('Location: all_projects.php?error=' . urlencode('No projects were deleted. Please try again.'));
}
exit();
