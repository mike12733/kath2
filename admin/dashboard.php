<?php
require_once '../config/database.php';
require_once '../config/session.php';

requireLogin();
requireAdmin();

$database = new Database();
$conn = $database->getConnection();

// Handle actions
if ($_POST) {
    $action = $_POST['action'];
    $request_id = $_POST['request_id'];
    $admin_notes = $_POST['admin_notes'] ?? '';
    
    if ($action && $request_id) {
        $query = "UPDATE document_requests SET status = ?, admin_notes = ?, processed_by = ? WHERE id = ?";
        $stmt = $conn->prepare($query);
        $stmt->execute([$action, $admin_notes, $_SESSION['user_id'], $request_id]);
        
        // Add notification to user
        $user_query = "SELECT user_id FROM document_requests WHERE id = ?";
        $user_stmt = $conn->prepare($user_query);
        $user_stmt->execute([$request_id]);
        $user_data = $user_stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user_data) {
            $message = "Your document request has been " . $action . ".";
            if ($admin_notes) {
                $message .= " Note: " . $admin_notes;
            }
            
            $notif_query = "INSERT INTO notifications (user_id, message) VALUES (?, ?)";
            $notif_stmt = $conn->prepare($notif_query);
            $notif_stmt->execute([$user_data['user_id'], $message]);
        }
        
        header("Location: dashboard.php?success=1");
        exit();
    }
}

// Get statistics
$stats_query = "SELECT 
    COUNT(*) as total_requests,
    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
    SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved,
    SUM(CASE WHEN status = 'processing' THEN 1 ELSE 0 END) as processing,
    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
    SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected
    FROM document_requests";
$stats_stmt = $conn->prepare($stats_query);
$stats_stmt->execute();
$stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);

// Get all requests with user and document type info
$requests_query = "SELECT dr.*, u.full_name, u.email, u.user_type, dt.name as document_name, dt.price
                   FROM document_requests dr
                   JOIN users u ON dr.user_id = u.id
                   JOIN document_types dt ON dr.document_type_id = dt.id
                   ORDER BY dr.requested_at DESC";
$requests_stmt = $conn->prepare($requests_query);
$requests_stmt->execute();
$requests = $requests_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get recent users
$users_query = "SELECT * FROM users WHERE user_type != 'admin' ORDER BY created_at DESC LIMIT 5";
$users_stmt = $conn->prepare($users_query);
$users_stmt->execute();
$recent_users = $users_stmt->fetchAll(PDO::FETCH_ASSOC);

$current_user = getCurrentUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - LNHS Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(180deg, #667eea 0%, #764ba2 100%);
        }
        .stats-card {
            transition: transform 0.2s;
        }
        .stats-card:hover {
            transform: translateY(-5px);
        }
        .status-badge {
            font-size: 0.75rem;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 px-0">
                <div class="sidebar d-flex flex-column p-3 text-white">
                    <div class="text-center mb-4">
                        <i class="fas fa-graduation-cap fa-3x mb-2"></i>
                        <h5>LNHS Portal</h5>
                        <small>Admin Panel</small>
                    </div>
                    
                    <ul class="nav nav-pills flex-column mb-auto">
                        <li class="nav-item">
                            <a href="dashboard.php" class="nav-link text-white active">
                                <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                            </a>
                        </li>
                        <li>
                            <a href="users.php" class="nav-link text-white">
                                <i class="fas fa-users me-2"></i>Users
                            </a>
                        </li>
                        <li>
                            <a href="documents.php" class="nav-link text-white">
                                <i class="fas fa-file-alt me-2"></i>Document Types
                            </a>
                        </li>
                        <li>
                            <a href="reports.php" class="nav-link text-white">
                                <i class="fas fa-chart-bar me-2"></i>Reports
                            </a>
                        </li>
                    </ul>
                    
                    <div class="dropdown">
                        <a href="#" class="d-flex align-items-center text-white text-decoration-none dropdown-toggle" 
                           id="dropdownUser1" data-bs-toggle="dropdown">
                            <i class="fas fa-user-circle me-2"></i>
                            <strong><?php echo htmlspecialchars($current_user['full_name']); ?></strong>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-dark text-small shadow">
                            <li><a class="dropdown-item" href="../logout.php">Sign out</a></li>
                        </ul>
                    </div>
                </div>
            </div>
            
            <!-- Main Content -->
            <div class="col-md-9 col-lg-10">
                <div class="p-4">
                    <!-- Header -->
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h2>Dashboard</h2>
                        <div class="text-muted">
                            <i class="fas fa-calendar me-2"></i><?php echo date('F d, Y'); ?>
                        </div>
                    </div>
                    
                    <?php if (isset($_GET['success'])): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="fas fa-check-circle me-2"></i>Request updated successfully!
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Statistics Cards -->
                    <div class="row mb-4">
                        <div class="col-md-6 col-xl-3 mb-3">
                            <div class="card stats-card bg-primary text-white">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <h4><?php echo $stats['total_requests']; ?></h4>
                                            <p class="mb-0">Total Requests</p>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="fas fa-file-alt fa-2x"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-6 col-xl-3 mb-3">
                            <div class="card stats-card bg-warning text-white">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <h4><?php echo $stats['pending']; ?></h4>
                                            <p class="mb-0">Pending</p>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="fas fa-clock fa-2x"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-6 col-xl-3 mb-3">
                            <div class="card stats-card bg-info text-white">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <h4><?php echo $stats['processing']; ?></h4>
                                            <p class="mb-0">Processing</p>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="fas fa-cog fa-2x"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-6 col-xl-3 mb-3">
                            <div class="card stats-card bg-success text-white">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <h4><?php echo $stats['completed']; ?></h4>
                                            <p class="mb-0">Completed</p>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="fas fa-check-circle fa-2x"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Document Requests Table -->
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-list me-2"></i>Document Requests
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Requester</th>
                                            <th>Document</th>
                                            <th>Purpose</th>
                                            <th>Status</th>
                                            <th>Date</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($requests as $request): ?>
                                        <tr>
                                            <td>#<?php echo $request['id']; ?></td>
                                            <td>
                                                <div>
                                                    <strong><?php echo htmlspecialchars($request['full_name']); ?></strong>
                                                    <br><small class="text-muted"><?php echo htmlspecialchars($request['email']); ?></small>
                                                    <br><span class="badge bg-secondary"><?php echo ucfirst($request['user_type']); ?></span>
                                                </div>
                                            </td>
                                            <td>
                                                <div>
                                                    <?php echo htmlspecialchars($request['document_name']); ?>
                                                    <br><small class="text-success">₱<?php echo number_format($request['price'], 2); ?></small>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="text-truncate" style="max-width: 150px; display: inline-block;" 
                                                      title="<?php echo htmlspecialchars($request['purpose']); ?>">
                                                    <?php echo htmlspecialchars($request['purpose']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php
                                                $status_colors = [
                                                    'pending' => 'warning',
                                                    'approved' => 'info',
                                                    'processing' => 'primary',
                                                    'completed' => 'success',
                                                    'rejected' => 'danger'
                                                ];
                                                $color = $status_colors[$request['status']] ?? 'secondary';
                                                ?>
                                                <span class="badge bg-<?php echo $color; ?> status-badge">
                                                    <?php echo ucfirst($request['status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <small><?php echo date('M d, Y', strtotime($request['requested_at'])); ?></small>
                                            </td>
                                            <td>
                                                <div class="btn-group" role="group">
                                                    <button type="button" class="btn btn-sm btn-outline-primary" 
                                                            data-bs-toggle="modal" data-bs-target="#actionModal"
                                                            onclick="setRequestAction(<?php echo $request['id']; ?>, '<?php echo htmlspecialchars($request['full_name']); ?>', '<?php echo htmlspecialchars($request['document_name']); ?>')">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <?php if ($request['status'] === 'completed'): ?>
                                                    <a href="generate_pdf.php?id=<?php echo $request['id']; ?>" 
                                                       class="btn btn-sm btn-outline-success" target="_blank">
                                                        <i class="fas fa-file-pdf"></i>
                                                    </a>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                        
                                        <?php if (empty($requests)): ?>
                                        <tr>
                                            <td colspan="7" class="text-center text-muted py-4">
                                                <i class="fas fa-inbox fa-2x mb-2"></i>
                                                <br>No requests found
                                            </td>
                                        </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Action Modal -->
    <div class="modal fade" id="actionModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Update Request Status</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="request_id" id="modalRequestId">
                        
                        <div class="mb-3">
                            <label class="form-label">Request Details</label>
                            <div id="requestDetails" class="p-2 bg-light rounded"></div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="action" class="form-label">Status</label>
                            <select class="form-select" name="action" id="action" required>
                                <option value="">Select Status</option>
                                <option value="approved">Approve</option>
                                <option value="processing">Processing</option>
                                <option value="completed">Completed</option>
                                <option value="rejected">Reject</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="admin_notes" class="form-label">Admin Notes</label>
                            <textarea class="form-control" name="admin_notes" id="admin_notes" rows="3" 
                                      placeholder="Optional notes for the user..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update Status</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function setRequestAction(requestId, userName, documentName) {
            document.getElementById('modalRequestId').value = requestId;
            document.getElementById('requestDetails').innerHTML = 
                '<strong>Requester:</strong> ' + userName + '<br>' +
                '<strong>Document:</strong> ' + documentName;
        }
    </script>
</body>
</html>