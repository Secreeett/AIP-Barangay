<?php
/**
 * AuditLogger Class
 * Handles automatic logging of all user activities and system events
 */

class AuditLogger {
    private $conn;
    private $user_id;
    private $username;
    
    public function __construct($db_connection) {
        $this->conn = $db_connection;
        
        // Get user info from session if available
        if (isset($_SESSION['user_id'])) {
            $this->user_id = $_SESSION['user_id'];
            $this->username = $_SESSION['username'] ?? null;
        }
    }
    
    /**
     * Log any activity
     * 
     * @param string $action The action performed
     * @param string $action_type Type: authentication, create, read, update, delete, export, import, session
     * @param string $description Detailed description of the action
     * @param array $additional_data Optional additional data (table_name, record_id, old_values, new_values)
     * @return bool Success status
     */
    public function log($action, $action_type, $description, $additional_data = []) {
        try {
            $stmt = $this->conn->prepare("
                INSERT INTO audit_logs 
                (user_id, username, action, action_type, table_name, record_id, description, old_values, new_values, ip_address, user_agent) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            $table_name = $additional_data['table_name'] ?? null;
            $record_id = $additional_data['record_id'] ?? null;
            $old_values = isset($additional_data['old_values']) ? json_encode($additional_data['old_values']) : null;
            $new_values = isset($additional_data['new_values']) ? json_encode($additional_data['new_values']) : null;
            
            $ip_address = $this->getIPAddress();
            $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
            
            $stmt->execute([
                $this->user_id,
                $this->username,
                $action,
                $action_type,
                $table_name,
                $record_id,
                $description,
                $old_values,
                $new_values,
                $ip_address,
                $user_agent
            ]);
            
            return true;
        } catch (PDOException $e) {
            error_log("Audit Log Error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Log user login
     */
    public function logLogin($user_id, $username, $success = true) {
        $this->user_id = $user_id;
        $this->username = $username;
        
        $action = $success ? 'User Login' : 'Failed Login Attempt';
        $description = $success 
            ? "User logged in successfully" 
            : "Failed login attempt for user: " . $username;
        
        return $this->log(
            $action,
            'authentication',
            $description
        );
    }
    
    /**
     * Log user logout
     */
    public function logLogout() {
        return $this->log(
            'User Logout',
            'authentication',
            "User logged out successfully"
        );
    }
    
    /**
     * Start user session tracking
     */
    public function startSession($user_id) {
        try {
            $stmt = $this->conn->prepare("
                INSERT INTO user_sessions 
                (user_id, session_id, ip_address, user_agent, status) 
                VALUES (?, ?, ?, ?, 'active')
            ");
            
            $session_id = session_id();
            $ip_address = $this->getIPAddress();
            $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
            
            $stmt->execute([
                $user_id,
                $session_id,
                $ip_address,
                $user_agent
            ]);
            
            $_SESSION['current_session_id'] = $this->conn->lastInsertId();
            
            return true;
        } catch (PDOException $e) {
            error_log("Session Start Error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * End user session tracking
     */
    public function endSession() {
        try {
            if (isset($_SESSION['current_session_id'])) {
                $stmt = $this->conn->prepare("
                    UPDATE user_sessions 
                    SET logout_time = NOW(), status = 'logged_out' 
                    WHERE id = ?
                ");
                $stmt->execute([$_SESSION['current_session_id']]);
            } else if (isset($_SESSION['user_id'])) {
                // Fallback: close all active sessions for this user
                $stmt = $this->conn->prepare("
                    UPDATE user_sessions 
                    SET logout_time = NOW(), status = 'logged_out' 
                    WHERE user_id = ? AND status = 'active'
                ");
                $stmt->execute([$_SESSION['user_id']]);
            }
            
            return true;
        } catch (PDOException $e) {
            error_log("Session End Error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Log CRUD operations
     */
    public function logCreate($table_name, $record_id, $description, $new_values = null) {
        return $this->log(
            'Create Record',
            'create',
            $description,
            [
                'table_name' => $table_name,
                'record_id' => $record_id,
                'new_values' => $new_values
            ]
        );
    }
    
    public function logUpdate($table_name, $record_id, $description, $old_values = null, $new_values = null) {
        return $this->log(
            'Update Record',
            'update',
            $description,
            [
                'table_name' => $table_name,
                'record_id' => $record_id,
                'old_values' => $old_values,
                'new_values' => $new_values
            ]
        );
    }
    
    public function logDelete($table_name, $record_id, $description, $old_values = null) {
        return $this->log(
            'Delete Record',
            'delete',
            $description,
            [
                'table_name' => $table_name,
                'record_id' => $record_id,
                'old_values' => $old_values
            ]
        );
    }
    
    public function logRead($table_name, $description) {
        return $this->log(
            'View Record',
            'read',
            $description,
            [
                'table_name' => $table_name
            ]
        );
    }
    
    /**
     * Log export operations
     */
    public function logExport($export_type, $description) {
        return $this->log(
            'Export Data',
            'export',
            $description,
            [
                'table_name' => $export_type
            ]
        );
    }
    
    /**
     * Log import operations
     */
    public function logImport($import_type, $description, $records_count = null) {
        return $this->log(
            'Import Data',
            'import',
            $description,
            [
                'table_name' => $import_type,
                'new_values' => ['records_imported' => $records_count]
            ]
        );
    }
    
    /**
     * Get real IP address
     */
    private function getIPAddress() {
        if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            return $_SERVER['HTTP_CLIENT_IP'];
        } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            return $_SERVER['HTTP_X_FORWARDED_FOR'];
        } else {
            return $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
        }
    }
    
    /**
     * Get online users count
     */
    public function getOnlineUsersCount() {
        try {
            // Consider users active if they have activity in the last 15 minutes
            $stmt = $this->conn->query("
                SELECT COUNT(DISTINCT user_id) as count 
                FROM user_sessions 
                WHERE status = 'active' 
                AND last_activity >= DATE_SUB(NOW(), INTERVAL 15 MINUTE)
            ");
            $result = $stmt->fetch();
            return $result['count'] ?? 0;
        } catch (PDOException $e) {
            return 0;
        }
    }
    
    /**
     * Update session activity timestamp
     */
    public function updateSessionActivity() {
        try {
            if (isset($_SESSION['current_session_id'])) {
                $stmt = $this->conn->prepare("
                    UPDATE user_sessions 
                    SET last_activity = NOW() 
                    WHERE id = ?
                ");
                $stmt->execute([$_SESSION['current_session_id']]);
            }
        } catch (PDOException $e) {
            error_log("Session Activity Update Error: " . $e->getMessage());
        }
    }
    
    /**
     * Clean up expired sessions (older than 24 hours with no logout)
     */
    public function cleanExpiredSessions() {
        try {
            $stmt = $this->conn->query("
                UPDATE user_sessions 
                SET status = 'expired' 
                WHERE status = 'active' 
                AND last_activity < DATE_SUB(NOW(), INTERVAL 24 HOUR)
            ");
            return true;
        } catch (PDOException $e) {
            error_log("Session Cleanup Error: " . $e->getMessage());
            return false;
        }
    }
}
?>

