<?php
session_start();
// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../Pages/Login.php');
    exit();
}

// Connect to database
require_once '../../Database/connection.php';
require_once '../../Controllers/Security.php';
$conn = getDB();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: all_projects.php?error=' . urlencode('Invalid request method'));
    exit();
}

if (!requireValidCsrfOrFail($_POST['csrf_token'] ?? '')) {
    header('Location: all_projects.php?error=' . urlencode('Invalid security token. Please refresh and try again.'));
    exit();
}

// Get user role
$user_role = isset($_SESSION['user_role']) ? $_SESSION['user_role'] : 'user';
$is_admin = ($user_role === 'admin');
$user_id = $_SESSION['user_id'];

// Get logged-in user's barangay_id (barangay users may only delete their barangay's AIP)
$user_barangay_id = null;
if (!$is_admin) {
    try {
        $stmt_u = $conn->prepare("SELECT barangay_id FROM users WHERE id = ?");
        $stmt_u->execute([$user_id]);
        $row = $stmt_u->fetch();
        if ($row && !empty($row['barangay_id'])) {
            $user_barangay_id = (int) $row['barangay_id'];
        }
    } catch (PDOException $e) { /* ignore */ }
}

// Get project ID from POST
$project_id = isset($_POST['id']) ? intval($_POST['id']) : 0;

if (!$project_id) {
    header('Location: all_projects.php?error=' . urlencode('Invalid project ID'));
    exit();
}

// Check if project exists and verify permissions
try {
    // Get full project details before deletion (for logging)
    $stmt = $conn->prepare("SELECT id, created_by, barangay_id, aip_reference_code, ppa_description FROM all_projects WHERE id = ?");
    $stmt->execute([$project_id]);
    $project = $stmt->fetch();
    
    if (!$project) {
        header('Location: all_projects.php?error=' . urlencode('Project not found'));
        exit();
    }
    
    // Permissions: Admin can delete any; barangay user can delete only their barangay's AIP
    if (!$is_admin) {
        if ($user_barangay_id === null || (int)$project['barangay_id'] !== $user_barangay_id) {
            header('Location: all_projects.php?error=' . urlencode('You can only delete AIP entries of your own barangay.'));
            exit();
        }
    }
    
    // Store project details for logging before deletion
    $projectDetails = [
        'aip_reference_code' => $project['aip_reference_code'] ?? null,
        'ppa_description' => $project['ppa_description'] ?? null
    ];
    
    // Delete the project
    $stmt = $conn->prepare("DELETE FROM all_projects WHERE id = ?");
    $stmt->execute([$project_id]);
    
    // Check if deletion was successful
    if ($stmt->rowCount() > 0) {
        // Log the deletion if audit logger is available
        if (file_exists(__DIR__ . '/../../Controllers/AuditLogger.php')) {
            require_once __DIR__ . '/../../Controllers/AuditLogger.php';
            try {
                $auditLogger = new AuditLogger($conn);
                
                $description = "Deleted AIP entry";
                if ($projectDetails['aip_reference_code']) {
                    $description .= ": " . $projectDetails['aip_reference_code'];
                    if ($projectDetails['ppa_description']) {
                        $description .= " - " . $projectDetails['ppa_description'];
                    }
                }
                
                $auditLogger->logDelete(
                    'all_projects',
                    $project_id,
                    $description,
                    $projectDetails
                );
            } catch (Exception $e) {
                // Silently fail audit logging - don't break the delete operation
                error_log("Audit log error: " . $e->getMessage());
            }
        }
        
        header('Location: all_projects.php?success=' . urlencode('AIP entry deleted successfully'));
        exit();
    } else {
        header('Location: all_projects.php?error=' . urlencode('No project was deleted. It may have already been deleted.'));
        exit();
    }
    
} catch (PDOException $e) {
    // Log the actual error for debugging
    error_log("Delete project error: " . $e->getMessage());
    header('Location: all_projects.php?error=' . urlencode('Failed to delete AIP entry. Please try again.'));
    exit();
} catch (Exception $e) {
    error_log("Delete project error: " . $e->getMessage());
    header('Location: all_projects.php?error=' . urlencode('An unexpected error occurred. Please try again.'));
    exit();
}
?>

