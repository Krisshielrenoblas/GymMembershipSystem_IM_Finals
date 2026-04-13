<?php
require_once 'auth.php';
require_once __DIR__ . '/../classes/Member.php';

// Require authentication
$auth = new AdminAuth();
$auth->requireAuth();
$auth->checkSessionTimeout();

// Get current admin info
$admin = $auth->getCurrentAdmin();

// Initialize member class
$member = new Member();

// Handle pagination
$page = max(1, intval($_GET['page'] ?? 1));
$limit = 10;
$offset = ($page - 1) * $limit;

// Get members and statistics
$members = $member->readAll('', '', '', $limit, $offset);
$total_members = $member->getCount('', '', '');
$total_pages = ceil($total_members / $limit);
$statistics = $member->getStatistics();


// Get messages from session
$success_message = $_SESSION['success_message'] ?? '';
$error_message = $_SESSION['error_message'] ?? '';

// Clear messages from session
unset($_SESSION['success_message']);
unset($_SESSION['error_message']);

// Handle member actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $member_id = intval($_POST['member_id'] ?? 0);
    
    switch ($_POST['action']) {
        case 'delete':
            $result = $member->delete($member_id);
            if ($result['success']) {
                $_SESSION['success_message'] = 'Member deleted successfully';
                header('Location: dashboard.php');
                exit();
            } else {
                $_SESSION['error_message'] = $result['message'] ?? 'Failed to delete member';
                header('Location: dashboard.php');
                exit();
            }
            break;
            
        case 'update_status':
            $new_status = $_POST['status'] ?? '';
            $member_data = $member->readOne($member_id);
            if ($member_data) {
                $member_data['status'] = $new_status;
                if ($member->update($member_id, $member_data)) {
                    $success_message = 'Member status updated successfully';
                } else {
                    $error_message = 'Failed to update member status';
                }
            }
            break;
    }
    
    // Redirect to prevent form resubmission
    header('Location: dashboard.php?' . http_build_query([
        'search' => $search,
        'status' => $status,
        'membership_type' => $membership_type,
        'page' => $page
    ]));
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Gym Membership System</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f5f5;
            min-height: 100vh;
        }
        
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1rem 2rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            max-width: 1400px;
            margin: 0 auto;
        }
        
        .header h1 {
            font-size: 1.5rem;
        }
        
        .header-actions {
            display: flex;
            gap: 1rem;
            align-items: center;
        }
        
        .btn {
            padding: 0.5rem 1rem;
            background: rgba(255,255,255,0.2);
            color: white;
            border: 1px solid rgba(255,255,255,0.3);
            border-radius: 5px;
            text-decoration: none;
            font-size: 0.9rem;
            transition: background 0.3s;
        }
        
        .btn:hover {
            background: rgba(255,255,255,0.3);
        }
        
        .container {
            max-width: 1400px;
            margin: 2rem auto;
            padding: 0 2rem;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-align: center;
        }
        
        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            color: #667eea;
            margin-bottom: 0.5rem;
        }
        
        .stat-label {
            color: #666;
            font-size: 0.9rem;
        }
        
        .controls {
            background: white;
            padding: 1.5rem;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }
        
        .controls-grid {
            display: grid;
            grid-template-columns: 1fr auto auto auto;
            gap: 1rem;
            align-items: end;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
        }
        
        .form-group label {
            margin-bottom: 0.5rem;
            color: #333;
            font-weight: 500;
        }
        
        .form-group input,
        .form-group select {
            padding: 0.5rem;
            border: 2px solid #e1e1e1;
            border-radius: 5px;
            font-size: 0.9rem;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 0.5rem 1.5rem;
            border-radius: 5px;
            cursor: pointer;
            font-size: 0.9rem;
        }
        
        .btn-success {
            background: #28a745;
            color: white;
            border: none;
            padding: 0.5rem 1.5rem;
            border-radius: 5px;
            cursor: pointer;
            font-size: 0.9rem;
        }
        
        .table-container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        .table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .table th,
        .table td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid #e1e1e1;
        }
        
        .table th {
            background: #f8f9fa;
            font-weight: 600;
            color: #333;
        }
        
        .table tr:hover {
            background: #f8f9fa;
        }
        
        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
        }
        
        .status-active {
            background: #d4edda;
            color: #155724;
        }
        
        .status-expired {
            background: #f8d7da;
            color: #721c24;
        }
        
        .status-suspended {
            background: #fff3cd;
            color: #856404;
        }
        
        .membership-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 5px;
            font-size: 0.8rem;
            font-weight: 500;
        }
        
        .membership-basic {
            background: #e3f2fd;
            color: #1565c0;
        }
        
        .membership-premium {
            background: #f3e5f5;
            color: #7b1fa2;
        }
        
        .membership-vip {
            background: #fff3e0;
            color: #e65100;
        }
        
        .action-buttons {
            display: flex;
            gap: 0.5rem;
        }
        
        .btn-sm {
            padding: 0.25rem 0.5rem;
            font-size: 0.8rem;
            border: none;
            border-radius: 3px;
            cursor: pointer;
        }
        
        .btn-edit {
            background: #007bff;
            color: white;
        }
        
        .btn-delete {
            background: #dc3545;
            color: white;
        }
        
        .pagination {
            display: flex;
            justify-content: center;
            gap: 0.5rem;
            margin-top: 2rem;
        }
        
        .pagination a,
        .pagination span {
            padding: 0.5rem 0.75rem;
            border: 1px solid #e1e1e1;
            border-radius: 5px;
            text-decoration: none;
            color: #333;
        }
        
        .pagination a:hover {
            background: #f8f9fa;
        }
        
        .pagination .current {
            background: #667eea;
            color: white;
            border-color: #667eea;
        }
        
        .alert {
            padding: 1rem;
            border-radius: 5px;
            margin-bottom: 1rem;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .empty-state {
            text-align: center;
            padding: 3rem;
            color: #666;
        }
        
        .alert {
            padding: 1rem;
            margin-bottom: 1rem;
            border-radius: 5px;
            font-weight: 500;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .search-indicator {
            background: #e3f2fd;
            color: #1565c0;
            padding: 0.75rem 1rem;
            border-radius: 5px;
            margin-bottom: 1rem;
            border: 1px solid #bbdefb;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .clear-search {
            color: #1565c0;
            text-decoration: none;
            font-weight: 500;
            padding: 0.25rem 0.75rem;
            border: 1px solid #1565c0;
            border-radius: 3px;
            transition: all 0.3s;
        }
        
        .clear-search:hover {
            background: #1565c0;
            color: white;
        }
        
        .dashboard-header {
            background: linear-gradient(135deg, #2c3e50 0%, #8b5cf6 100%);
            color: white;
            padding: 1rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-radius: 10px 10px 0 0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .dashboard-header h1 {
            margin: 0;
            font-size: 1.5rem;
        }
        
        .admin-info {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .btn-logout {
            background: rgba(255,255,255,0.2);
            color: white;
            border: 1px solid rgba(255,255,255,0.3);
            padding: 0.5rem 1rem;
            border-radius: 5px;
            text-decoration: none;
            transition: background 0.3s;
        }
        
        .btn-logout:hover {
            background: rgba(255,255,255,0.3);
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <div class="dashboard-header">
            <h1>Admin Dashboard</h1>
            <div class="admin-info">
                <span>Welcome, <?php echo htmlspecialchars($admin['username']); ?></span>
                <a href="../index.php" class="btn-logout">View Site</a>
                <a href="logout.php" class="btn-logout">Logout</a>
            </div>
        </div>
        
        <!-- Messages -->
        <?php if ($success_message): ?>
            <div class="alert alert-success">
                <?php echo htmlspecialchars($success_message); ?>
            </div>
        <?php endif; ?>
        
        <?php if ($error_message): ?>
            <div class="alert alert-error">
                <?php echo htmlspecialchars($error_message); ?>
            </div>
        <?php endif; ?>
        
        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?php echo number_format($statistics['total_members']); ?></div>
                <div class="stat-label">Total Members</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo number_format($statistics['active_members']); ?></div>
                <div class="stat-label">Active Members</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo number_format($statistics['expired_members']); ?></div>
                <div class="stat-label">Expired Members</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo number_format($statistics['premium_members']); ?></div>
                <div class="stat-label">Premium Members</div>
            </div>
        </div>
        
        <!-- Member List Header -->
        <div class="controls">
            <div class="search-indicator" style="background: #f0f8ff; color: #1976d2; border: 1px solid #b3d9ff;">
                <div>
                    <strong>All Members</strong>
                    <br>
                    <small>Showing <?php echo min(count($members), $limit); ?> of <?php echo $total_members; ?> total member(s)</small>
                </div>
            </div>
        </div>
        
        <!-- Members Table -->
        <div class="table-container">
            <?php if (!empty($members)): ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Address</th>
                            <th>Membership</th>
                            <th>Status</th>
                            <th>Start Date</th>
                            <th>End Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($members as $m): ?>
                            <tr>
                                <td><?php echo $m['id']; ?></td>
                                <td><?php echo htmlspecialchars($m['first_name'] . ' ' . $m['last_name']); ?></td>
                                <td><?php echo htmlspecialchars($m['email']); ?></td>
                                <td><?php echo htmlspecialchars($m['phone'] ?? 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($m['address'] ?? 'N/A'); ?></td>
                                <td>
                                    <span class="membership-badge membership-<?php echo $m['membership_type']; ?>">
                                        <?php echo ucfirst($m['membership_type']); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="status-badge status-<?php echo $m['status']; ?>">
                                        <?php echo ucfirst($m['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo date('M j, Y', strtotime($m['membership_start_date'])); ?></td>
                                <td><?php echo date('M j, Y', strtotime($m['membership_end_date'])); ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <button class="btn-sm btn-edit" onclick="editMember(<?php echo $m['id']; ?>)">Edit</button>
                                        <button class="btn-sm btn-delete" onclick="deleteMember(<?php echo $m['id']; ?>)">Delete</button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">
                    <p>No members found in the system.</p>
                    <p><a href="../register.php">Add your first member</a> to get started.</p>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
            <div class="pagination">
                <?php if ($page > 1): ?>
                    <a href="?page=<?php echo $page - 1; ?>">« Previous</a>
                <?php endif; ?>
                
                <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                    <?php if ($i == $page): ?>
                        <span class="current"><?php echo $i; ?></span>
                    <?php else: ?>
                        <a href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                    <?php endif; ?>
                <?php endfor; ?>
                
                <?php if ($page < $total_pages): ?>
                    <a href="?page=<?php echo $page + 1; ?>">Next »</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
    
    <script>
        function deleteMember(id) {
            if (confirm('Are you sure you want to delete this member? This action cannot be undone.')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="member_id" value="${id}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }
        
        function editMember(id) {
            // Redirect to edit page (you can create this page)
            window.location.href = `edit_member.php?id=${id}`;
        }
    </script>
</body>
</html>
