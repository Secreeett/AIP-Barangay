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

require_once '../../Database/connection.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <meta name="description" content="Audit Logs - AIP Barangay Management System" />
    <meta name="author" content="AIP Barangay" />
    <title>Audit Logs - AIP Barangay Management System</title>
    
    <link href="../../Template/Bootstrap-Dashboard/css/styles.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/simple-datatables@7.1.2/dist/style.min.css" rel="stylesheet" />
    <script src="https://use.fontawesome.com/releases/v6.3.0/js/all.js" crossorigin="anonymous"></script>
    
    <style>
        /* Light blue accent */
        body.sb-nav-fixed { background: #eef3fb; }
        #layoutSidenav_content main { background: transparent; }
        .stats-card { border-radius: 10px; transition: transform 0.2s, box-shadow 0.2s; }
        .stats-card:hover { transform: translateY(-5px); box-shadow: 0 5px 15px rgba(0,0,0,0.1); }
        .stats-icon { font-size: 2rem; opacity: 0.8; }
        .card.stats-card.bg-primary { background: #dbeafe !important; border: 1px solid #bfdbfe; color: #0f172a !important; }
        .card.stats-card.bg-primary .text-white-50 { color: rgba(15,23,42,0.7) !important; }
        .card.stats-card.bg-success { background: #e0f2fe !important; border: 1px solid #bae6fd; color: #0f172a !important; }
        .card.stats-card.bg-success .text-white-50 { color: rgba(15,23,42,0.7) !important; }
        .card.stats-card.bg-info { background: #ecfeff !important; border: 1px solid #bae6fd; color: #0f172a !important; }
        .card.stats-card.bg-info .text-white-50 { color: rgba(15,23,42,0.7) !important; }
        .card.stats-card.bg-warning { background: #e2e8f0 !important; border: 1px solid #cbd5e1; color: #0f172a !important; }
        .card.stats-card.bg-warning .text-white-50 { color: rgba(15,23,42,0.7) !important; }
        .live-indicator { display: inline-flex; align-items: center; gap: 5px; font-weight: 500; color: #0f172a; }
        .live-indicator::before { content: ''; width: 8px; height: 8px; background-color: #3b82f6; border-radius: 50%; animation: pulse 2s infinite; }
        @keyframes pulse { 0%, 100% { opacity: 1; } 50% { opacity: 0.5; } }
        .filter-section { background: #f8fafc; padding: 20px; border-radius: 10px; margin-bottom: 20px; border: 1px solid #dbe5f2; }
        .action-type-tabs { display: flex; gap: 10px; margin-bottom: 20px; flex-wrap: wrap; }
        .action-type-tab {
            padding: 8px 20px; border: none; border-radius: 20px;
            background: #e2e8f0; color: #334155; cursor: pointer; transition: all 0.3s; font-size: 0.9rem;
        }
        .action-type-tab:hover { background: #cbd5e1; color: #1e293b; }
        .action-type-tab.active { background: #3b82f6; color: #ffffff; }
        .badge-session { background-color: #e0f2fe; color: #075985; }
        .badge-authentication { background-color: #dbeafe; color: #1e3a8a; }
        .badge-create { background-color: #dcfce7; color: #166534; }
        .badge-update { background-color: #fef3c7; color: #92400e; }
        .badge-delete { background-color: #dc3545; color: #fff; }
        .badge-export { background-color: #e0e7ff; color: #3730a3; }
        .badge-import { background-color: #f3e8ff; color: #6b21a8; }
        .badge-read { background-color: #f1f5f9; color: #334155; }
        .auto-refresh-toggle { display: flex; align-items: center; gap: 10px; }
        .switch { position: relative; display: inline-block; width: 50px; height: 24px; }
        .switch input { opacity: 0; width: 0; height: 0; }
        .slider { position: absolute; cursor: pointer; top: 0; left: 0; right: 0; bottom: 0; background-color: #cbd5e1; transition: 0.4s; border-radius: 24px; }
        .slider:before { position: absolute; content: ""; height: 18px; width: 18px; left: 3px; bottom: 3px; background-color: #ffffff; transition: 0.4s; border-radius: 50%; }
        input:checked + .slider { background-color: #3b82f6; }
        input:checked + .slider:before { transform: translateX(26px); }
        .table-responsive { background: #ffffff; border-radius: 10px; padding: 20px; border: 1px solid #dbe5f2; }
        .log-table { width: 100%; margin-top: 20px; }
        .log-table th {
            background: #eff6ff; font-weight: 700; border-bottom: 1px solid #dbeafe; padding: 12px; color: #1e3a8a;
        }
        .log-table td { padding: 12px; border-bottom: 1px solid #e2e8f0; color: #334155; }
        .log-table tr:hover { background-color: #f8fafc; }
        .filter-controls { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-top: 15px; }
        .form-control, .form-select { border-radius: 8px; border-color: #cbd5e1; background: #ffffff; }
        .form-control:focus, .form-select:focus { border-color: #60a5fa; box-shadow: 0 0 0 2px rgba(96,165,250,0.2); }
        .btn-apply { background-color: #3b82f6; color: #ffffff; border: none; padding: 10px 25px; border-radius: 8px; cursor: pointer; transition: all 0.3s; }
        .btn-apply:hover { background-color: #2563eb; color: #ffffff; }
        .btn-reset { background-color: #64748b; color: #ffffff; border: none; padding: 10px 25px; border-radius: 8px; cursor: pointer; transition: all 0.3s; }
        .btn-reset:hover { background-color: #475569; color: #ffffff; }
        .loading { text-align: center; padding: 20px; color: #666; }
        .card.mb-4 { background: #ffffff; border: 1px solid #dbe5f2; }
        .card.mb-4 .card-header { background: #eff6ff; color: #1e3a8a; border-bottom: 1px solid #dbeafe; }
        .card.mb-4 .card-body { background: #ffffff; color: #334155; }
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
                    <h1 class="mt-4">Audit Logs</h1>
                    <ol class="breadcrumb mb-4">
                        <li class="breadcrumb-item"><a href="landing.php"><i class="fas fa-home"></i> Home</a></li>
                        <li class="breadcrumb-item active">Audit Logs</li>
                    </ol>
                    
                    <!-- Statistics Cards -->
                    <div class="row mb-4">
                        <div class="col-xl-3 col-md-6">
                            <div class="card stats-card bg-primary text-white mb-4">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <div class="small text-white-50 mb-1">Total Activities</div>
                                            <div class="h4 mb-0" id="total-activities">0</div>
                                        </div>
                                        <div class="stats-icon">
                                            <i class="fas fa-clipboard-list"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-xl-3 col-md-6">
                            <div class="card stats-card bg-success text-white mb-4">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <div class="small text-white-50 mb-1">Today's Activities</div>
                                            <div class="h4 mb-0" id="today-activities">0</div>
                                        </div>
                                        <div class="stats-icon">
                                            <i class="fas fa-calendar-check"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-xl-3 col-md-6">
                            <div class="card stats-card bg-info text-white mb-4">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <div class="small text-white-50 mb-1">Creates (Today)</div>
                                            <div class="h4 mb-0" id="creates-today">0</div>
                                        </div>
                                        <div class="stats-icon">
                                            <i class="fas fa-user-plus"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-xl-3 col-md-6">
                            <div class="card stats-card bg-warning text-white mb-4">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <div class="small text-white-50 mb-1">Online Users</div>
                                            <div class="h4 mb-0" id="online-users">0</div>
                                        </div>
                                        <div class="stats-icon">
                                            <i class="fas fa-user-check"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Activity Logs Section -->
                    <div class="card mb-4">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <div>
                                <i class="fas fa-list me-1"></i>
                                <strong>Activity Logs</strong>
                            </div>
                            <div class="auto-refresh-toggle">
                                <span class="live-indicator" id="live-indicator">Live (5s)</span>
                                <label class="switch">
                                    <input type="checkbox" id="auto-refresh-toggle" checked>
                                    <span class="slider"></span>
                                </label>
                                <span class="text-muted">Auto-refresh</span>
                            </div>
                        </div>
                        <div class="card-body">
                            <!-- Activity Type Tabs -->
                            <div class="action-type-tabs">
                                <button class="action-type-tab active" data-type="all">All Activities</button>
                                <button class="action-type-tab" data-type="authentication">Authentication</button>
                                <button class="action-type-tab" data-type="create">Data Operations</button>
                                <button class="action-type-tab" data-type="export">Exports</button>
                            </div>
                            
                            <!-- Filter Section -->
                            <div class="filter-section">
                                <div class="filter-controls">
                                    <div>
                                        <label class="form-label">Show Entries</label>
                                        <input type="number" class="form-control" id="entries-limit" value="10" min="5" max="100">
                                    </div>
                                    <div>
                                        <label class="form-label">Filter Type</label>
                                        <select class="form-select" id="filter-type">
                                            <option value="all">All Types</option>
                                            <option value="session">Session</option>
                                            <option value="authentication">Authentication</option>
                                            <option value="create">Create</option>
                                            <option value="update">Update</option>
                                            <option value="delete">Delete</option>
                                            <option value="read">Read</option>
                                            <option value="export">Export</option>
                                            <option value="import">Import</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="form-label">Search User</label>
                                        <input type="text" class="form-control" id="search-user" placeholder="e.g., john, jdoe">
                                    </div>
                                    <div>
                                        <label class="form-label">Date From</label>
                                        <input type="date" class="form-control" id="date-from">
                                    </div>
                                    <div>
                                        <label class="form-label">Date To</label>
                                        <input type="date" class="form-control" id="date-to">
                                    </div>
                                    <div class="d-flex align-items-end gap-2">
                                        <button class="btn-apply" onclick="applyFilters()">
                                            <i class="fas fa-filter"></i> Apply
                                        </button>
                                        <button class="btn-reset" onclick="resetFilters()">
                                            <i class="fas fa-redo"></i> Reset
                                        </button>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Logs Table -->
                            <div class="table-responsive">
                                <div class="loading" id="loading-indicator">
                                    <i class="fas fa-spinner fa-spin"></i> Loading activity logs...
                                </div>
                                <table class="log-table" id="logs-table" style="display:none;">
                                    <thead>
                                        <tr>
                                            <th>TIMESTAMP</th>
                                            <th>USER</th>
                                            <th>ACTION</th>
                                            <th>TYPE</th>
                                            <th>DETAILS</th>
                                        </tr>
                                    </thead>
                                    <tbody id="logs-tbody">
                                        <!-- Logs will be loaded here -->
                                    </tbody>
                                </table>
                            </div>
                            
                            <!-- Pagination -->
                            <div class="d-flex justify-content-between align-items-center mt-3">
                                <div class="text-muted" id="pagination-info">Showing 0 of 0 entries</div>
                                <div>
                                    <button class="btn btn-sm btn-outline-primary" id="prev-page" onclick="previousPage()" disabled>
                                        <i class="fas fa-chevron-left"></i> Previous
                                    </button>
                                    <button class="btn btn-sm btn-outline-primary" id="next-page" onclick="nextPage()">
                                        Next <i class="fas fa-chevron-right"></i>
                                    </button>
                                </div>
                            </div>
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
    
    <script>
        let currentPage = 0;
        let totalRecords = 0;
        let autoRefreshInterval = null;
        let currentFilters = {
            limit: 10,
            offset: 0,
            action_type: 'all',
            search_user: '',
            date_from: '',
            date_to: ''
        };

        function escapeHtml(value) {
            const div = document.createElement('div');
            div.textContent = value == null ? '' : String(value);
            return div.innerHTML;
        }

        function normalizeActionType(value) {
            const allowed = ['session', 'authentication', 'create', 'update', 'delete', 'read', 'export', 'import'];
            const normalized = String(value || '').toLowerCase();
            return allowed.includes(normalized) ? normalized : 'read';
        }
        
        // Load statistics
        function loadStatistics() {
            fetch('../../Controllers/AuditLogsController.php?action=get_statistics')
                .then(response => response.json())
                .then(result => {
                    if (result.success) {
                        document.getElementById('total-activities').textContent = result.data.total_activities;
                        document.getElementById('today-activities').textContent = result.data.today_activities;
                        document.getElementById('creates-today').textContent = result.data.creates_today;
                        document.getElementById('online-users').textContent = result.data.online_users;
                    }
                })
                .catch(error => console.error('Error loading statistics:', error));
        }
        
        // Load audit logs
        function loadAuditLogs() {
            const params = new URLSearchParams({
                action: 'get_logs',
                ...currentFilters
            });
            
            fetch('../../Controllers/AuditLogsController.php?' + params)
                .then(response => response.json())
                .then(result => {
                    if (result.success) {
                        totalRecords = result.total;
                        displayLogs(result.data);
                        updatePagination();
                    } else {
                        console.error('Error:', result.error);
                    }
                })
                .catch(error => {
                    console.error('Error loading logs:', error);
                    document.getElementById('loading-indicator').innerHTML = 
                        '<i class="fas fa-exclamation-triangle text-warning"></i> Failed to load activity logs';
                });
        }
        
        // Display logs in table
        function displayLogs(logs) {
            const tbody = document.getElementById('logs-tbody');
            const loadingIndicator = document.getElementById('loading-indicator');
            const table = document.getElementById('logs-table');
            
            if (logs.length === 0) {
                loadingIndicator.innerHTML = '<i class="fas fa-info-circle text-info"></i> No activity logs found';
                loadingIndicator.style.display = 'block';
                table.style.display = 'none';
                return;
            }
            
            loadingIndicator.style.display = 'none';
            table.style.display = 'table';
            
            tbody.innerHTML = logs.map(log => {
                const timestamp = new Date(log.created_at).toLocaleString('en-US', {
                    month: '2-digit',
                    day: '2-digit',
                    year: 'numeric',
                    hour: '2-digit',
                    minute: '2-digit',
                    hour12: true
                });
                
                const userInfo = log.full_name || log.username || 'System';
                const office = log.barangay_name ? ` (${log.barangay_name})` : '';
                
                const actionType = normalizeActionType(log.action_type);
                const badgeClass = `badge-${actionType}`;
                
                return `
                    <tr>
                        <td>${timestamp}</td>
                        <td><strong>${escapeHtml(userInfo + office)}</strong></td>
                        <td>${escapeHtml(log.action || '-')}</td>
                        <td><span class="badge ${badgeClass}">${escapeHtml(actionType.toUpperCase())}</span></td>
                        <td>${escapeHtml(log.description || '-')}</td>
                    </tr>
                `;
            }).join('');
        }
        
        // Update pagination info and buttons
        function updatePagination() {
            const start = totalRecords > 0 ? currentFilters.offset + 1 : 0;
            const end = Math.min(currentFilters.offset + currentFilters.limit, totalRecords);
            
            document.getElementById('pagination-info').textContent = 
                `Showing ${start} to ${end} of ${totalRecords} entries`;
            
            document.getElementById('prev-page').disabled = currentFilters.offset === 0;
            document.getElementById('next-page').disabled = end >= totalRecords;
        }
        
        // Apply filters
        function applyFilters() {
            currentFilters.limit = parseInt(document.getElementById('entries-limit').value) || 10;
            currentFilters.action_type = document.getElementById('filter-type').value;
            currentFilters.search_user = document.getElementById('search-user').value;
            currentFilters.date_from = document.getElementById('date-from').value;
            currentFilters.date_to = document.getElementById('date-to').value;
            currentFilters.offset = 0;
            currentPage = 0;
            
            loadAuditLogs();
        }
        
        // Reset filters
        function resetFilters() {
            document.getElementById('entries-limit').value = 10;
            document.getElementById('filter-type').value = 'all';
            document.getElementById('search-user').value = '';
            document.getElementById('date-from').value = '';
            document.getElementById('date-to').value = '';
            
            // Reset active tab
            document.querySelectorAll('.action-type-tab').forEach(tab => {
                tab.classList.remove('active');
            });
            document.querySelector('.action-type-tab[data-type="all"]').classList.add('active');
            
            currentFilters = {
                limit: 10,
                offset: 0,
                action_type: 'all',
                search_user: '',
                date_from: '',
                date_to: ''
            };
            currentPage = 0;
            
            loadAuditLogs();
        }
        
        // Pagination
        function nextPage() {
            if (currentFilters.offset + currentFilters.limit < totalRecords) {
                currentFilters.offset += currentFilters.limit;
                currentPage++;
                loadAuditLogs();
            }
        }
        
        function previousPage() {
            if (currentFilters.offset > 0) {
                currentFilters.offset = Math.max(0, currentFilters.offset - currentFilters.limit);
                currentPage--;
                loadAuditLogs();
            }
        }
        
        // Activity type tabs
        document.querySelectorAll('.action-type-tab').forEach(tab => {
            tab.addEventListener('click', function() {
                document.querySelectorAll('.action-type-tab').forEach(t => t.classList.remove('active'));
                this.classList.add('active');
                
                const type = this.getAttribute('data-type');
                currentFilters.action_type = type;
                currentFilters.offset = 0;
                currentPage = 0;
                
                loadAuditLogs();
            });
        });
        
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
                loadStatistics();
                loadAuditLogs();
            }, 5000); // Refresh every 5 seconds
        }
        
        function stopAutoRefresh() {
            if (autoRefreshInterval) {
                clearInterval(autoRefreshInterval);
                autoRefreshInterval = null;
            }
        }
        
        // Initial load
        document.addEventListener('DOMContentLoaded', function() {
            loadStatistics();
            loadAuditLogs();
            startAutoRefresh();
        });
    </script>
</body>
</html>

