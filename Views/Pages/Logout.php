<?php
session_start();

// Log logout before destroying session
if (isset($_SESSION['user_id'])) {
    require_once '../../Database/connection.php';
    require_once '../../Controllers/AuditLogger.php';
    
    try {
        $conn = getDB();
        $auditLogger = new AuditLogger($conn);
        
        // Set user as offline
        $user_id = $_SESSION['user_id'];
        $update_stmt = $conn->prepare("UPDATE Users SET is_online = 0 WHERE id = ?");
        $update_stmt->execute([$user_id]);
        
        // Log the logout
        $auditLogger->logLogout();
        
        // End session tracking
        $auditLogger->endSession();
        
    } catch (Exception $e) {
        // Silently fail if audit logging fails
        error_log("Logout audit log error: " . $e->getMessage());
    }
}

// Destroy session
session_destroy();

// Clear cookies
if (isset($_COOKIE['remember_user'])) {
    $is_https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    setcookie('remember_user', '', [
        'expires' => time() - 3600,
        'path' => '/',
        'secure' => $is_https,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
}

if (isset($_COOKIE['remember_username'])) {
    $is_https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    setcookie('remember_username', '', [
        'expires' => time() - 3600,
        'path' => '/',
        'secure' => $is_https,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
}

// Redirect to login page
header('Location: Login.php');
exit();
?>

