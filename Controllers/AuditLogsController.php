<?php
/**
 * Audit Logs Controller
 * Handles fetching and displaying audit logs
 */

session_start();

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized access']);
    exit();
}

require_once '../Database/connection.php';

class AuditLogsController {
    private $conn;
    
    public function __construct($db_connection) {
        $this->conn = $db_connection;
    }
    
    /**
     * Get audit logs with filters
     */
    public function getAuditLogs($params = []) {
        try {
            $limit = isset($params['limit']) ? intval($params['limit']) : 10;
            $offset = isset($params['offset']) ? intval($params['offset']) : 0;
            $action_type = $params['action_type'] ?? 'all';
            $search_user = $params['search_user'] ?? '';
            $date_from = $params['date_from'] ?? '';
            $date_to = $params['date_to'] ?? '';
            
            // Build WHERE clause
            $where_conditions = [];
            $bind_params = [];
            
            // Filter by action type
            if ($action_type !== 'all') {
                $where_conditions[] = "al.action_type = ?";
                $bind_params[] = $action_type;
            }
            
            // Search by user
            if (!empty($search_user)) {
                $where_conditions[] = "(al.username LIKE ? OR u.first_name LIKE ? OR u.last_name LIKE ?)";
                $search_param = "%$search_user%";
                $bind_params[] = $search_param;
                $bind_params[] = $search_param;
                $bind_params[] = $search_param;
            }
            
            // Filter by date range
            if (!empty($date_from)) {
                $where_conditions[] = "DATE(al.created_at) >= ?";
                $bind_params[] = $date_from;
            }
            
            if (!empty($date_to)) {
                $where_conditions[] = "DATE(al.created_at) <= ?";
                $bind_params[] = $date_to;
            }
            
            $where_clause = !empty($where_conditions) 
                ? 'WHERE ' . implode(' AND ', $where_conditions) 
                : '';
            
            // Get total count
            $count_query = "
                SELECT COUNT(*) as total 
                FROM audit_logs al
                LEFT JOIN Users u ON al.user_id = u.id
                $where_clause
            ";
            
            $count_stmt = $this->conn->prepare($count_query);
            $count_stmt->execute($bind_params);
            $total_records = $count_stmt->fetch()['total'];
            
            // Get logs with user details
            $query = "
                SELECT 
                    al.id,
                    al.user_id,
                    al.username,
                    al.action,
                    al.action_type,
                    al.description,
                    al.table_name,
                    al.record_id,
                    al.ip_address,
                    al.created_at,
                    CONCAT(u.first_name, ' ', u.last_name) as full_name,
                    u.role as user_role,
                    b.barangay_name
                FROM audit_logs al
                LEFT JOIN Users u ON al.user_id = u.id
                LEFT JOIN all_barangay b ON u.barangay_id = b.id
                $where_clause
                ORDER BY al.created_at DESC
                LIMIT ? OFFSET ?
            ";
            
            $stmt = $this->conn->prepare($query);
            
            // Bind all WHERE clause parameters
            foreach ($bind_params as $index => $param) {
                $stmt->bindValue($index + 1, $param);
            }
            
            // Bind LIMIT and OFFSET as integers
            $stmt->bindValue(count($bind_params) + 1, $limit, PDO::PARAM_INT);
            $stmt->bindValue(count($bind_params) + 2, $offset, PDO::PARAM_INT);
            
            $stmt->execute();
            $logs = $stmt->fetchAll();
            
            return [
                'success' => true,
                'data' => $logs,
                'total' => $total_records,
                'limit' => $limit,
                'offset' => $offset
            ];
            
        } catch (PDOException $e) {
            error_log("Audit Logs Fetch Error: " . $e->getMessage());
            return [
                'success' => false,
                'error' => 'Failed to fetch audit logs'
            ];
        }
    }
    
    /**
     * Get audit log statistics
     */
    public function getStatistics() {
        try {
            // Total activities
            $stmt = $this->conn->query("SELECT COUNT(*) as total FROM audit_logs");
            $total_activities = $stmt->fetch()['total'];
            
            // Today's activities
            $stmt = $this->conn->query("
                SELECT COUNT(*) as total 
                FROM audit_logs 
                WHERE DATE(created_at) = CURDATE()
            ");
            $today_activities = $stmt->fetch()['total'];
            
            // Creates (today)
            $stmt = $this->conn->query("
                SELECT COUNT(*) as total 
                FROM audit_logs 
                WHERE action_type = 'create' 
                AND DATE(created_at) = CURDATE()
            ");
            $creates_today = $stmt->fetch()['total'];
            
            // Online users
            $stmt = $this->conn->query("
                SELECT COUNT(DISTINCT user_id) as total 
                FROM user_sessions 
                WHERE status = 'active' 
                AND last_activity >= DATE_SUB(NOW(), INTERVAL 15 MINUTE)
            ");
            $online_users = $stmt->fetch()['total'];
            
            return [
                'success' => true,
                'data' => [
                    'total_activities' => $total_activities,
                    'today_activities' => $today_activities,
                    'creates_today' => $creates_today,
                    'online_users' => $online_users
                ]
            ];
            
        } catch (PDOException $e) {
            error_log("Statistics Fetch Error: " . $e->getMessage());
            return [
                'success' => false,
                'error' => 'Failed to fetch statistics'
            ];
        }
    }
    
    /**
     * Get user sessions with status
     */
    public function getUserSessions($params = []) {
        try {
            $limit = isset($params['limit']) ? intval($params['limit']) : 10;
            $offset = isset($params['offset']) ? intval($params['offset']) : 0;
            
            $query = "
                SELECT 
                    us.id,
                    us.user_id,
                    u.username,
                    CONCAT(u.first_name, ' ', u.last_name) as full_name,
                    b.barangay_name,
                    us.ip_address,
                    us.login_time,
                    us.logout_time,
                    us.last_activity,
                    us.status
                FROM user_sessions us
                LEFT JOIN Users u ON us.user_id = u.id
                LEFT JOIN all_barangay b ON u.barangay_id = b.id
                ORDER BY us.login_time DESC
                LIMIT ? OFFSET ?
            ";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$limit, $offset]);
            $sessions = $stmt->fetchAll();
            
            // Get total count
            $count_stmt = $this->conn->query("SELECT COUNT(*) as total FROM user_sessions");
            $total_records = $count_stmt->fetch()['total'];
            
            return [
                'success' => true,
                'data' => $sessions,
                'total' => $total_records
            ];
            
        } catch (PDOException $e) {
            error_log("Sessions Fetch Error: " . $e->getMessage());
            return [
                'success' => false,
                'error' => 'Failed to fetch sessions'
            ];
        }
    }
}

// Handle API requests
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $conn = getDB();
    $controller = new AuditLogsController($conn);
    
    $action = $_GET['action'] ?? 'get_logs';
    
    header('Content-Type: application/json');
    
    switch ($action) {
        case 'get_logs':
            $params = [
                'limit' => $_GET['limit'] ?? 10,
                'offset' => $_GET['offset'] ?? 0,
                'action_type' => $_GET['action_type'] ?? 'all',
                'search_user' => $_GET['search_user'] ?? '',
                'date_from' => $_GET['date_from'] ?? '',
                'date_to' => $_GET['date_to'] ?? ''
            ];
            echo json_encode($controller->getAuditLogs($params));
            break;
            
        case 'get_statistics':
            echo json_encode($controller->getStatistics());
            break;
            
        case 'get_sessions':
            $params = [
                'limit' => $_GET['limit'] ?? 10,
                'offset' => $_GET['offset'] ?? 0
            ];
            echo json_encode($controller->getUserSessions($params));
            break;
            
        default:
            echo json_encode(['error' => 'Invalid action']);
            break;
    }
}
?>

