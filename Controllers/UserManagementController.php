<?php
/**
 * User Management Controller
 * Handles user CRUD operations and online status tracking
 */

session_start();

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized access']);
    exit();
}

require_once '../Database/connection.php';
require_once 'AuditLogger.php';
require_once 'Security.php';

class UserManagementController {
    private $conn;
    private $auditLogger;
    
    public function __construct($db_connection) {
        $this->conn = $db_connection;
        $this->auditLogger = new AuditLogger($db_connection);
    }
    
    /**
     * Get all users with their online status
     */
    public function getUsers($params = []) {
        try {
            $limit = isset($params['limit']) ? intval($params['limit']) : 10;
            $offset = isset($params['offset']) ? intval($params['offset']) : 0;
            $search = $params['search'] ?? '';
            
            // Build WHERE clause for search
            $where_conditions = [];
            $bind_params = [];
            
            if (!empty($search)) {
                $where_conditions[] = "(u.username LIKE ? OR u.email LIKE ? OR u.first_name LIKE ? OR u.last_name LIKE ?)";
                $search_param = "%$search%";
                $bind_params[] = $search_param;
                $bind_params[] = $search_param;
                $bind_params[] = $search_param;
                $bind_params[] = $search_param;
            }
            
            $where_clause = !empty($where_conditions) 
                ? 'WHERE ' . implode(' AND ', $where_conditions) 
                : '';
            
            // Get total count
            $count_query = "
                SELECT COUNT(*) as total 
                FROM Users u
                $where_clause
            ";
            
            $count_stmt = $this->conn->prepare($count_query);
            if (!empty($bind_params)) {
                $count_stmt->execute($bind_params);
            } else {
                $count_stmt->execute();
            }
            $total_records = $count_stmt->fetch()['total'];
            
            // Get users with online status
            $query = "
                SELECT 
                    u.id,
                    u.username,
                    u.email,
                    u.first_name,
                    u.last_name,
                    u.barangay_id,
                    u.role,
                    u.status,
                    u.last_login,
                    b.barangay_name,
                    CASE 
                        WHEN EXISTS (
                            SELECT 1 
                            FROM user_sessions us 
                            WHERE us.user_id = u.id 
                            AND us.status = 'active' 
                            AND us.last_activity >= DATE_SUB(NOW(), INTERVAL 15 MINUTE)
                        ) THEN 1
                        ELSE 0
                    END as is_online
                FROM Users u
                LEFT JOIN all_barangay b ON u.barangay_id = b.id
                $where_clause
                ORDER BY u.id DESC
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
            $users = $stmt->fetchAll();
            
            return [
                'success' => true,
                'data' => $users,
                'total' => $total_records,
                'limit' => $limit,
                'offset' => $offset
            ];
            
        } catch (PDOException $e) {
            error_log("Get Users Error: " . $e->getMessage());
            return [
                'success' => false,
                'error' => 'Failed to fetch users'
            ];
        }
    }
    
    /**
     * Get all barangays for dropdown
     */
    public function getBarangays() {
        try {
            $stmt = $this->conn->query("
                SELECT id, barangay_name 
                FROM all_barangay 
                ORDER BY barangay_name ASC
            ");
            $barangays = $stmt->fetchAll();
            
            return [
                'success' => true,
                'data' => $barangays
            ];
            
        } catch (PDOException $e) {
            error_log("Get Barangays Error: " . $e->getMessage());
            return [
                'success' => false,
                'error' => 'Failed to fetch barangays'
            ];
        }
    }
    
    /**
     * Create new user
     */
    public function createUser($data) {
        try {
            // Validate required fields
            if (empty($data['username']) || empty($data['email']) || empty($data['password'])) {
                return ['success' => false, 'error' => 'Username, email, and password are required'];
            }
            
            // Check if username already exists
            $stmt = $this->conn->prepare("SELECT id FROM Users WHERE username = ?");
            $stmt->execute([$data['username']]);
            if ($stmt->fetch()) {
                return ['success' => false, 'error' => 'Username already exists'];
            }
            
            // Check if email already exists
            $stmt = $this->conn->prepare("SELECT id FROM Users WHERE email = ?");
            $stmt->execute([$data['email']]);
            if ($stmt->fetch()) {
                return ['success' => false, 'error' => 'Email already exists'];
            }
            
            // Hash password
            $hashed_password = password_hash($data['password'], PASSWORD_DEFAULT);
            
            // Prepare barangay_id (handle "No office assigned" case)
            $barangay_id = !empty($data['barangay_id']) ? intval($data['barangay_id']) : null;
            
            // Insert user
            $stmt = $this->conn->prepare("
                INSERT INTO Users 
                (username, email, password, first_name, last_name, barangay_id, role, status) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([
                $data['username'],
                $data['email'],
                $hashed_password,
                $data['first_name'] ?? null,
                $data['last_name'] ?? null,
                $barangay_id,
                $data['role'] ?? 'user',
                $data['status'] ?? 'active'
            ]);
            
            $new_user_id = $this->conn->lastInsertId();
            
            // Log the action
            $this->auditLogger->logCreate(
                'Users',
                $new_user_id,
                "Created new user: {$data['username']} with role: {$data['role']}"
            );
            
            return [
                'success' => true,
                'message' => 'User created successfully',
                'user_id' => $new_user_id
            ];
            
        } catch (PDOException $e) {
            error_log("Create User Error: " . $e->getMessage());
            return [
                'success' => false,
                'error' => 'Failed to create user'
            ];
        }
    }
    
    /**
     * Update user
     */
    public function updateUser($data) {
        try {
            $user_id = intval($data['user_id']);
            
            // Get old user data for audit log
            $stmt = $this->conn->prepare("SELECT * FROM Users WHERE id = ?");
            $stmt->execute([$user_id]);
            $old_user = $stmt->fetch();
            
            if (!$old_user) {
                return ['success' => false, 'error' => 'User not found'];
            }
            
            // Check if username already exists (excluding current user)
            $stmt = $this->conn->prepare("SELECT id FROM Users WHERE username = ? AND id != ?");
            $stmt->execute([$data['username'], $user_id]);
            if ($stmt->fetch()) {
                return ['success' => false, 'error' => 'Username already exists'];
            }
            
            // Check if email already exists (excluding current user)
            $stmt = $this->conn->prepare("SELECT id FROM Users WHERE email = ? AND id != ?");
            $stmt->execute([$data['email'], $user_id]);
            if ($stmt->fetch()) {
                return ['success' => false, 'error' => 'Email already exists'];
            }
            
            // Prepare barangay_id
            $barangay_id = !empty($data['barangay_id']) ? intval($data['barangay_id']) : null;
            
            // Build update query
            if (!empty($data['password'])) {
                // Update with new password
                $hashed_password = password_hash($data['password'], PASSWORD_DEFAULT);
                $stmt = $this->conn->prepare("
                    UPDATE Users SET 
                    username = ?, 
                    email = ?, 
                    password = ?,
                    first_name = ?, 
                    last_name = ?, 
                    barangay_id = ?, 
                    role = ?, 
                    status = ?
                    WHERE id = ?
                ");
                $stmt->execute([
                    $data['username'],
                    $data['email'],
                    $hashed_password,
                    $data['first_name'] ?? null,
                    $data['last_name'] ?? null,
                    $barangay_id,
                    $data['role'] ?? 'user',
                    $data['status'] ?? 'active',
                    $user_id
                ]);
            } else {
                // Update without changing password
                $stmt = $this->conn->prepare("
                    UPDATE Users SET 
                    username = ?, 
                    email = ?, 
                    first_name = ?, 
                    last_name = ?, 
                    barangay_id = ?, 
                    role = ?, 
                    status = ?
                    WHERE id = ?
                ");
                $stmt->execute([
                    $data['username'],
                    $data['email'],
                    $data['first_name'] ?? null,
                    $data['last_name'] ?? null,
                    $barangay_id,
                    $data['role'] ?? 'user',
                    $data['status'] ?? 'active',
                    $user_id
                ]);
            }
            
            // Get new user data
            $stmt = $this->conn->prepare("SELECT * FROM Users WHERE id = ?");
            $stmt->execute([$user_id]);
            $new_user = $stmt->fetch();
            
            // Log the action
            $this->auditLogger->logUpdate(
                'Users',
                $user_id,
                "Updated user: {$data['username']}",
                [
                    'username' => $old_user['username'],
                    'email' => $old_user['email'],
                    'role' => $old_user['role']
                ],
                [
                    'username' => $new_user['username'],
                    'email' => $new_user['email'],
                    'role' => $new_user['role']
                ]
            );
            
            return [
                'success' => true,
                'message' => 'User updated successfully'
            ];
            
        } catch (PDOException $e) {
            error_log("Update User Error: " . $e->getMessage());
            return [
                'success' => false,
                'error' => 'Failed to update user'
            ];
        }
    }
    
    /**
     * Delete user
     */
    public function deleteUser($user_id) {
        try {
            $user_id = intval($user_id);
            
            // Don't allow deleting yourself
            if ($user_id === $_SESSION['user_id']) {
                return ['success' => false, 'error' => 'You cannot delete your own account'];
            }
            
            // Get user data before deletion
            $stmt = $this->conn->prepare("SELECT * FROM Users WHERE id = ?");
            $stmt->execute([$user_id]);
            $user = $stmt->fetch();
            
            if (!$user) {
                return ['success' => false, 'error' => 'User not found'];
            }
            
            // Delete user
            $stmt = $this->conn->prepare("DELETE FROM Users WHERE id = ?");
            $stmt->execute([$user_id]);
            
            // Log the action
            $this->auditLogger->logDelete(
                'Users',
                $user_id,
                "Deleted user: {$user['username']}",
                [
                    'username' => $user['username'],
                    'email' => $user['email'],
                    'role' => $user['role']
                ]
            );
            
            return [
                'success' => true,
                'message' => 'User deleted successfully'
            ];
            
        } catch (PDOException $e) {
            error_log("Delete User Error: " . $e->getMessage());
            return [
                'success' => false,
                'error' => 'Failed to delete user'
            ];
        }
    }
}

// Handle API requests
$conn = getDB();
$controller = new UserManagementController($conn);

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $action = $_GET['action'] ?? 'get_users';
    
    switch ($action) {
        case 'get_users':
            $params = [
                'limit' => $_GET['limit'] ?? 10,
                'offset' => $_GET['offset'] ?? 0,
                'search' => $_GET['search'] ?? ''
            ];
            echo json_encode($controller->getUsers($params));
            break;
            
        case 'get_barangays':
            echo json_encode($controller->getBarangays());
            break;
            
        default:
            echo json_encode(['error' => 'Invalid action']);
            break;
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isValidCsrfToken($_POST['csrf_token'] ?? '')) {
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => 'Invalid security token']);
        exit();
    }

    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'create_user':
            echo json_encode($controller->createUser($_POST));
            break;
            
        case 'update_user':
            echo json_encode($controller->updateUser($_POST));
            break;
            
        case 'delete_user':
            $user_id = $_POST['user_id'] ?? 0;
            echo json_encode($controller->deleteUser($user_id));
            break;
            
        default:
            echo json_encode(['error' => 'Invalid action']);
            break;
    }
}
?>

