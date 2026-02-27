<?php
/**
 * export_barangay.php
 * Export AIP data for a specific barangay to Excel
 */

// Start output buffering IMMEDIATELY to catch any stray output
ob_start();

session_start();
require_once __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/../../Database/connection.php';
require_once __DIR__ . '/../../Controllers/ExportController.php';
require_once __DIR__ . '/../../Controllers/AuditLogger.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../Pages/Login.php');
    exit();
}

try {
    // Get barangay ID from query string
    $barangay_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
    
    if (!$barangay_id) {
        http_response_code(400);
        exit('Barangay ID is required.');
    }

    $is_admin = (($_SESSION['user_role'] ?? 'user') === 'admin');
    if (!$is_admin) {
        $stmt = getDB()->prepare('SELECT barangay_id FROM Users WHERE id = ?');
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();
        $user_barangay_id = $user['barangay_id'] ?? null;

        if (!$user_barangay_id || (int)$user_barangay_id !== (int)$barangay_id) {
            http_response_code(403);
            exit('Unauthorized export request.');
        }
    }
    
    // Get year filter from query string (optional)
    $year = isset($_GET['year']) ? intval($_GET['year']) : null;
    
    // Clear any output buffer before exporting
    if (ob_get_level()) {
        ob_end_clean();
    }
    
    // Initialize export controller and export
    // (Audit logging is done inside the controller)
    $exportController = new ExportController();
    $exportController->exportBarangayAIP($barangay_id, $year);
    
} catch (Exception $e) {
    error_log('Export barangay error: ' . $e->getMessage());
    http_response_code(500);
    exit('Failed to export barangay data. Please try again.');
}

