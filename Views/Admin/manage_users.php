<?php
session_start();

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: ../Pages/Login.php');
    exit();
}

// Get user role from session
$user_role = $_SESSION['user_role'] ?? 'user';
$is_admin = ($user_role === 'admin');
$current_user_id = $_SESSION['user_id'];

require_once '../../Database/connection.php';
require_once '../../Controllers/Security.php';
$csrf_token = getCsrfToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <meta name="description" content="User Management - AIP Barangay Management System" />
    <meta name="author" content="AIP Barangay" />
    <title>User Management - AIP Barangay Management System</title>
    
    <link href="../../Template/Bootstrap-Dashboard/css/styles.css" rel="stylesheet" />
    <script src="https://use.fontawesome.com/releases/v6.3.0/js/all.js" crossorigin="anonymous"></script>
    
    <style>
        /* Light blue accent */
        body.sb-nav-fixed { background: #eef3fb; }
        #layoutSidenav_content main { background: transparent; }
        .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .action-buttons { display: flex; gap: 10px; }
        .btn-all-users {
            background: #3b82f6;
            color: #ffffff;
            border: 1px solid #2563eb;
            padding: 10px 20px;
            border-radius: 8px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .btn-all-users:hover { color: #ffffff; background: #2563eb; }
        .btn-add-user {
            background: #ffffff;
            color: #1e293b;
            border: 2px solid #3b82f6;
            padding: 10px 20px;
            border-radius: 8px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
        }
        .btn-add-user:hover {
            background: #3b82f6;
            color: #ffffff;
            border-color: #3b82f6;
        }
        .table-controls { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 15px; }
        .table-controls-left, .table-controls-right { display: flex; align-items: center; gap: 10px; }
        .table-controls-right { gap: 15px; }
        .live-indicator { display: inline-flex; align-items: center; gap: 5px; font-weight: 500; color: #0f172a; }
        .live-indicator::before { content: ''; width: 8px; height: 8px; background-color: #3b82f6; border-radius: 50%; animation: pulse 2s infinite; }
        @keyframes pulse { 0%, 100% { opacity: 1; } 50% { opacity: 0.5; } }
        .switch { position: relative; display: inline-block; width: 50px; height: 24px; }
        .switch input { opacity: 0; width: 0; height: 0; }
        .slider { position: absolute; cursor: pointer; top: 0; left: 0; right: 0; bottom: 0; background: #cbd5e1; transition: 0.4s; border-radius: 24px; }
        .slider:before { position: absolute; content: ""; height: 18px; width: 18px; left: 3px; bottom: 3px; background: #ffffff; transition: 0.4s; border-radius: 50%; }
        input:checked + .slider { background: #3b82f6; }
        input:checked + .slider:before { transform: translateX(26px); }
        .user-table { width: 100%; background: #ffffff; border-radius: 10px; border: 1px solid #dbe5f2; }
        .user-table th {
            background: #eff6ff;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.85rem;
            padding: 15px 12px;
            border-bottom: 1px solid #dbeafe;
            cursor: pointer;
            user-select: none;
            color: #1e3a8a;
        }
        .user-table th:hover { background: #dbeafe; color: #1e3a8a; }
        .user-table td { padding: 15px 12px; border-bottom: 1px solid #e2e8f0; vertical-align: middle; color: #334155; }
        .user-table tr:hover { background: #f8fafc; }
        .status-badge { padding: 4px 12px; border-radius: 12px; font-size: 0.8rem; font-weight: 500; text-transform: uppercase; }
        .status-online { background: #dbeafe; color: #1e3a8a; border: 1px solid #bfdbfe; }
        .status-offline { background: #e2e8f0; color: #334155; border: 1px solid #cbd5e1; }
        .role-badge { padding: 4px 12px; border-radius: 12px; font-size: 0.8rem; font-weight: 500; text-transform: uppercase; }
        .role-admin { background: #fee2e2; color: #991b1b; }
        .role-user { background: #f1f5f9; color: #334155; }
        .office-button {
            background: #f8fafc;
            color: #334155;
            border: 1px solid #cbd5e1;
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 0.85rem;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .action-icons { display: flex; gap: 10px; }
        .action-icon { cursor: pointer; color: #334155; transition: color 0.3s; font-size: 1.1rem; }
        .action-icon:hover { color: #1e293b; }
        .action-icon.delete:hover { color: #dc3545; }
        .you-badge { color: #334155; font-style: italic; }
        .pagination-container { display: flex; justify-content: space-between; align-items: center; margin-top: 20px; }
        .pagination-info { color: #334155; }
        .pagination-buttons { display: flex; gap: 5px; }
        .pagination-buttons button {
            padding: 6px 12px;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            cursor: pointer;
            border-radius: 4px;
            transition: all 0.3s;
            color: #334155;
        }
        .pagination-buttons button:hover:not(:disabled) { background: #dbeafe; color: #1e3a8a; border-color: #bfdbfe; }
        .pagination-buttons button.active { background: #3b82f6; color: #ffffff; border-color: #3b82f6; }
        .pagination-buttons button:disabled { opacity: 0.5; cursor: not-allowed; }
        .loading { text-align: center; padding: 40px; color: #666; }
        .modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.4); overflow: auto; }
        .modal-content { background: #ffffff; margin: 5% auto; padding: 0; border-radius: 10px; width: 90%; max-width: 600px; box-shadow: 0 5px 15px rgba(0,0,0,0.3); border: 1px solid #dbe5f2; }
        .modal-header { padding: 20px; border-bottom: 1px solid #dbeafe; background: #eff6ff; color: #1e3a8a; }
        .modal-header h3 { margin: 0; }
        .close { color: #1e3a8a; font-size: 28px; font-weight: bold; cursor: pointer; }
        .close:hover { color: #1d4ed8; }
        .modal-body { padding: 20px; background: #ffffff; color: #334155; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: 500; color: #334155; }
        .form-group input, .form-group select { width: 100%; padding: 10px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 1rem; background: #ffffff; color: #334155; }
        .form-group input:focus, .form-group select:focus { outline: none; border-color: #60a5fa; box-shadow: 0 0 0 2px rgba(96,165,250,0.2); }
        .modal-footer { padding: 20px; border-top: 1px solid #e2e8f0; display: flex; justify-content: flex-end; gap: 10px; background: #ffffff; }
        .btn { padding: 10px 20px; border: none; border-radius: 6px; cursor: pointer; font-size: 1rem; transition: all 0.3s; }
        .btn-primary { background: #3b82f6; color: #ffffff; }
        .btn-primary:hover { background: #2563eb; color: #ffffff; }
        .btn-secondary { background: #64748b; color: #ffffff; }
        .btn-secondary:hover { background: #475569; color: #ffffff; }
        .alert { padding: 12px 20px; border-radius: 6px; margin-bottom: 20px; }
        .alert-success { background: #dcfce7; color: #166534; border: 1px solid #bbf7d0; }
        .alert-danger { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .card { background: #ffffff !important; border: 1px solid #dbe5f2 !important; }
        .card .card-header { background: #eff6ff !important; color: #1e3a8a !important; border-bottom: 1px solid #dbeafe !important; }
        .card .card-body { background: #ffffff !important; color: #334155 !important; }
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
                    <h1 class="mt-4">User Management</h1>
                    <ol class="breadcrumb mb-4">
                        <li class="breadcrumb-item"><a href="landing.php"><i class="fas fa-home"></i> Home</a></li>
                        <li class="breadcrumb-item active">User Management</li>
                    </ol>
                    
                    <!-- Action Buttons -->
                    <div class="page-header">
                        <div class="action-buttons">
                            <button class="btn-all-users">
                                <i class="fas fa-users"></i> All Users
                            </button>
                            <button class="btn-add-user" onclick="openAddUserModal()">
                                <i class="fas fa-user-plus"></i> Add New User
                            </button>
                        </div>
                    </div>

                    <!-- User Table Card -->
                    <div class="card mb-4">
                        <div class="card-body">
                            <!-- Table Controls -->
                            <div class="table-controls">
                                <div class="table-controls-left">
                                    <label>Show 
                                        <select id="entries-limit" onchange="loadUsers()">
                                            <option value="10">10</option>
                                            <option value="25">25</option>
                                            <option value="50">50</option>
                                            <option value="100">100</option>
                                        </select>
                                        entries
                                    </label>
                                </div>
                                <div class="table-controls-right">
                                    <span class="live-indicator" id="live-indicator">Live (5s)</span>
                                    <label class="switch">
                                        <input type="checkbox" id="auto-refresh-toggle" checked>
                                        <span class="slider"></span>
                                    </label>
                                    <span class="text-muted">Auto-refresh</span>
                                    <label>Search: 
                                        <input type="text" id="search-input" placeholder="" onkeyup="searchUsers()" />
                                    </label>
                                </div>
                            </div>
                            
                            <!-- Loading Indicator -->
                            <div class="loading" id="loading-indicator">
                                <i class="fas fa-spinner fa-spin"></i> Loading users...
                            </div>
                            
                            <!-- Users Table -->
                            <div class="table-responsive" style="display:none;" id="table-container">
                                <table class="user-table">
                                    <thead>
                                        <tr>
                                            <th onclick="sortTable('status')">STATUS <i class="fas fa-sort"></i></th>
                                            <th onclick="sortTable('username')">USERNAME <i class="fas fa-sort"></i></th>
                                            <th onclick="sortTable('name')">NAME <i class="fas fa-sort"></i></th>
                                            <th onclick="sortTable('email')">EMAIL <i class="fas fa-sort"></i></th>
                                            <th onclick="sortTable('office')">OFFICE <i class="fas fa-sort"></i></th>
                                            <th onclick="sortTable('role')">ROLE <i class="fas fa-sort"></i></th>
                                            <th onclick="sortTable('last_login')">LAST LOGIN <i class="fas fa-sort"></i></th>
                                            <th>ACTIONS</th>
                                        </tr>
                                    </thead>
                                    <tbody id="users-tbody">
                                        <!-- Users will be loaded here -->
                                    </tbody>
                                </table>
                            </div>
                            
                            <!-- Pagination -->
                            <div class="pagination-container">
                                <div class="pagination-info" id="pagination-info">Showing 0 of 0 entries</div>
                                <div class="pagination-buttons">
                                    <button id="prev-page" onclick="previousPage()" disabled>Previous</button>
                                    <button class="active">1</button>
                                    <button id="next-page" onclick="nextPage()" disabled>Next</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
            
            <?php include __DIR__ . '/Layouts/footer.php'; ?>
        </div>
    </div>

    <!-- Add/Edit User Modal -->
    <div id="userModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="modal-title">Add New User</h3>
                <span class="close" onclick="closeUserModal()">&times;</span>
            </div>
            <div class="modal-body">
                <div id="modal-alert"></div>
                <form id="user-form">
                    <input type="hidden" id="user-id" />
                    
                    <div class="form-group">
                        <label for="username">Username *</label>
                        <input type="text" id="username" name="username" required />
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email *</label>
                        <input type="email" id="email" name="email" required />
                    </div>
                    
                    <div class="form-group">
                        <label for="password">Password * <small>(Leave blank to keep current)</small></label>
                        <input type="password" id="password" name="password" />
                    </div>
                    
                    <div class="form-group">
                        <label for="first-name">First Name *</label>
                        <input type="text" id="first-name" name="first_name" required />
                    </div>
                    
                    <div class="form-group">
                        <label for="last-name">Last Name *</label>
                        <input type="text" id="last-name" name="last_name" required />
                    </div>
                    
                    <div class="form-group">
                        <label for="barangay">Office/Barangay</label>
                        <select id="barangay" name="barangay_id">
                            <option value="">No office assigned</option>
                            <!-- Barangays will be loaded here -->
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="role">Role *</label>
                        <select id="role" name="role" required>
                            <option value="user">User</option>
                            <option value="admin">Admin</option>
                            <option value="viewer">Viewer</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="status">Status *</label>
                        <select id="status" name="status" required>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                            <option value="suspended">Suspended</option>
                        </select>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeUserModal()">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="saveUser()">Save User</button>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
    <script src="../../Template/Bootstrap-Dashboard/js/scripts.js"></script>
    
    <script>
        let currentPage = 0;
        let totalRecords = 0;
        let autoRefreshInterval = null;
        let currentFilters = {
            limit: 10,
            offset: 0,
            search: ''
        };
        let currentUserId = <?php echo (int)$current_user_id; ?>;
        const csrfToken = <?php echo json_encode($csrf_token); ?>;
        let allUsers = [];

        function escapeHtml(value) {
            const div = document.createElement('div');
            div.textContent = value == null ? '' : String(value);
            return div.innerHTML;
        }
        
        // Load users
        function loadUsers() {
            currentFilters.limit = parseInt(document.getElementById('entries-limit').value);
            
            fetch('../../Controllers/UserManagementController.php?action=get_users&' + new URLSearchParams(currentFilters))
                .then(response => response.json())
                .then(result => {
                    if (result.success) {
                        allUsers = result.data;
                        totalRecords = result.total;
                        displayUsers(result.data);
                        updatePagination();
                    } else {
                        console.error('Error:', result.error);
                    }
                })
                .catch(error => {
                    console.error('Error loading users:', error);
                    document.getElementById('loading-indicator').innerHTML = 
                        '<i class="fas fa-exclamation-triangle text-warning"></i> Failed to load users';
                });
        }
        
        // Display users in table
        function displayUsers(users) {
            const tbody = document.getElementById('users-tbody');
            const loadingIndicator = document.getElementById('loading-indicator');
            const tableContainer = document.getElementById('table-container');
            
            if (users.length === 0) {
                loadingIndicator.innerHTML = '<i class="fas fa-info-circle text-info"></i> No users found';
                loadingIndicator.style.display = 'block';
                tableContainer.style.display = 'none';
                return;
            }
            
            loadingIndicator.style.display = 'none';
            tableContainer.style.display = 'block';
            
            tbody.innerHTML = users.map(user => {
                const isOnline = user.is_online === '1' || user.is_online === 1;
                const statusBadge = isOnline 
                    ? '<span class="status-badge status-online">Online</span>'
                    : '<span class="status-badge status-offline">Offline</span>';

                const safeRole = escapeHtml(user.role || 'user');
                const safeUsername = escapeHtml(user.username || '');
                const safeFirstName = escapeHtml(user.first_name || '');
                const safeLastName = escapeHtml(user.last_name || '');
                const safeEmail = escapeHtml(user.email || '');
                const usernameForJs = String(user.username || '').replace(/\\/g, '\\\\').replace(/'/g, "\\'");
                
                const roleBadge = user.role === 'admin'
                    ? '<span class="role-badge role-admin">Admin</span>'
                    : '<span class="role-badge role-user">' + safeRole.charAt(0).toUpperCase() + safeRole.slice(1) + '</span>';
                
                const officeName = user.barangay_name || 'No office assigned';
                const officeButton = `<div class="office-button"><i class="fas fa-building"></i> ${escapeHtml(officeName)}</div>`;
                
                const lastLogin = user.last_login 
                    ? new Date(user.last_login).toLocaleString('en-US', {
                        month: '2-digit',
                        day: '2-digit',
                        year: 'numeric',
                        hour: '2-digit',
                        minute: '2-digit',
                        hour12: true
                    })
                    : 'Never';
                
                const isCurrentUser = parseInt(user.id) === currentUserId;
                const actions = isCurrentUser
                    ? '<span class="you-badge">You</span>'
                    : `<div class="action-icons">
                        <i class="fas fa-user-cog action-icon" onclick="editUser(${user.id})" title="Edit User"></i>
                        <i class="fas fa-times-circle action-icon delete" onclick="deleteUser(${user.id}, '${usernameForJs}')" title="Delete User"></i>
                    </div>`;
                
                return `
                    <tr>
                        <td>${statusBadge}</td>
                        <td><strong>${safeUsername}</strong></td>
                        <td>${safeFirstName} ${safeLastName}</td>
                        <td>${safeEmail}</td>
                        <td>${officeButton}</td>
                        <td>${roleBadge}</td>
                        <td>${lastLogin}</td>
                        <td>${actions}</td>
                    </tr>
                `;
            }).join('');
        }
        
        // Update pagination
        function updatePagination() {
            const start = totalRecords > 0 ? currentFilters.offset + 1 : 0;
            const end = Math.min(currentFilters.offset + currentFilters.limit, totalRecords);
            
            document.getElementById('pagination-info').textContent = 
                `Showing ${start} to ${end} of ${totalRecords} entries`;
            
            document.getElementById('prev-page').disabled = currentFilters.offset === 0;
            document.getElementById('next-page').disabled = end >= totalRecords;
        }
        
        // Search users
        function searchUsers() {
            currentFilters.search = document.getElementById('search-input').value;
            currentFilters.offset = 0;
            currentPage = 0;
            loadUsers();
        }
        
        // Pagination
        function nextPage() {
            if (currentFilters.offset + currentFilters.limit < totalRecords) {
                currentFilters.offset += currentFilters.limit;
                currentPage++;
                loadUsers();
            }
        }
        
        function previousPage() {
            if (currentFilters.offset > 0) {
                currentFilters.offset = Math.max(0, currentFilters.offset - currentFilters.limit);
                currentPage--;
                loadUsers();
            }
        }
        
        // Sort table (placeholder)
        function sortTable(column) {
            console.log('Sorting by:', column);
            // Implement sorting logic here
        }
        
        // Modal functions
        function openAddUserModal() {
            document.getElementById('modal-title').textContent = 'Add New User';
            document.getElementById('user-form').reset();
            document.getElementById('user-id').value = '';
            document.getElementById('password').required = true;
            document.getElementById('modal-alert').innerHTML = '';
            loadBarangays();
            document.getElementById('userModal').style.display = 'block';
        }
        
        function editUser(userId) {
            document.getElementById('modal-title').textContent = 'Edit User';
            document.getElementById('password').required = false;
            document.getElementById('modal-alert').innerHTML = '';
            loadBarangays();
            
            // Find user from allUsers array
            const user = allUsers.find(u => parseInt(u.id) === userId);
            if (user) {
                document.getElementById('user-id').value = user.id;
                document.getElementById('username').value = user.username;
                document.getElementById('email').value = user.email;
                document.getElementById('first-name').value = user.first_name || '';
                document.getElementById('last-name').value = user.last_name || '';
                document.getElementById('barangay').value = user.barangay_id || '';
                document.getElementById('role').value = user.role;
                document.getElementById('status').value = user.status;
                document.getElementById('password').value = '';
                
                document.getElementById('userModal').style.display = 'block';
            }
        }
        
        function closeUserModal() {
            document.getElementById('userModal').style.display = 'none';
        }
        
        function loadBarangays() {
            fetch('../../Controllers/UserManagementController.php?action=get_barangays')
                .then(response => response.json())
                .then(result => {
                    if (result.success) {
                        const select = document.getElementById('barangay');
                        select.innerHTML = '<option value="">No office assigned</option>';
                        result.data.forEach(barangay => {
                            const option = document.createElement('option');
                            option.value = barangay.id;
                            option.textContent = barangay.barangay_name;
                            select.appendChild(option);
                        });
                    }
                })
                .catch(error => console.error('Error loading barangays:', error));
        }
        
        function saveUser() {
            const form = document.getElementById('user-form');
            const formData = new FormData(form);
            const userId = document.getElementById('user-id').value;
            
            formData.append('action', userId ? 'update_user' : 'create_user');
            formData.append('csrf_token', csrfToken);
            if (userId) {
                formData.append('user_id', userId);
            }
            
            fetch('../../Controllers/UserManagementController.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    closeUserModal();
                    loadUsers();
                    showAlert('success', result.message || 'User saved successfully!');
                } else {
                    document.getElementById('modal-alert').innerHTML = 
                        `<div class="alert alert-danger">${escapeHtml(result.error || 'Failed to save user')}</div>`;
                }
            })
            .catch(error => {
                document.getElementById('modal-alert').innerHTML = 
                    `<div class="alert alert-danger">Failed to save user. Please try again.</div>`;
                console.error('Error:', error);
            });
        }
        
        function deleteUser(userId, username) {
            if (confirm(`Are you sure you want to delete user "${username}"? This action cannot be undone.`)) {
                const formData = new FormData();
                formData.append('action', 'delete_user');
                formData.append('user_id', userId);
                formData.append('csrf_token', csrfToken);
                
                fetch('../../Controllers/UserManagementController.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(result => {
                    if (result.success) {
                        loadUsers();
                        showAlert('success', 'User deleted successfully!');
                    } else {
                        showAlert('danger', result.error || 'Failed to delete user');
                    }
                })
                .catch(error => {
                    showAlert('danger', 'Failed to delete user. Please try again.');
                    console.error('Error:', error);
                });
            }
        }
        
        function showAlert(type, message) {
            // You can implement a toast notification here
            console.log(`${type}: ${message}`);
        }
        
        // Auto-refresh toggle
        document.getElementById('auto-refresh-toggle').addEventListener('change', function() {
            if (this.checked) {
                startAutoRefresh();
            } else {
                stopAutoRefresh();
            }
        });
        
        function startAutoRefresh() {
            autoRefreshInterval = setInterval(() => {
                loadUsers();
            }, 5000);
        }
        
        function stopAutoRefresh() {
            if (autoRefreshInterval) {
                clearInterval(autoRefreshInterval);
                autoRefreshInterval = null;
            }
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('userModal');
            if (event.target === modal) {
                closeUserModal();
            }
        }
        
        // Initial load
        document.addEventListener('DOMContentLoaded', function() {
            loadUsers();
            startAutoRefresh();
        });
    </script>
</body>
</html>

