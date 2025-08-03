<?php
require_once '../config/database.php';
require_once '../config/session.php';

requireLogin();

$database = new Database();
$conn = $database->getConnection();

$current_user = getCurrentUser();

// Get user's requests
$requests_query = "SELECT dr.*, dt.name as document_name, dt.price, dt.processing_days
                   FROM document_requests dr
                   JOIN document_types dt ON dr.document_type_id = dt.id
                   WHERE dr.user_id = ?
                   ORDER BY dr.requested_at DESC";
$requests_stmt = $conn->prepare($requests_query);
$requests_stmt->execute([$current_user['id']]);
$requests = $requests_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get statistics for user
$stats_query = "SELECT 
    COUNT(*) as total_requests,
    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
    SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved,
    SUM(CASE WHEN status = 'processing' THEN 1 ELSE 0 END) as processing,
    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
    SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected
    FROM document_requests WHERE user_id = ?";
$stats_stmt = $conn->prepare($stats_query);
$stats_stmt->execute([$current_user['id']]);
$stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);

// Get notifications
$notif_query = "SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 5";
$notif_stmt = $conn->prepare($notif_query);
$notif_stmt->execute([$current_user['id']]);
$notifications = $notif_stmt->fetchAll(PDO::FETCH_ASSOC);

// Mark notifications as read
$mark_read_query = "UPDATE notifications SET is_read = 1 WHERE user_id = ?";
$mark_read_stmt = $conn->prepare($mark_read_query);
$mark_read_stmt->execute([$current_user['id']]);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - LNHS Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(180deg, #667eea 0%, #764ba2 100%);
        }
        .stats-card {
            transition: transform 0.2s;
            border: none;
            border-radius: 15px;
        }
        .stats-card:hover {
            transform: translateY(-5px);
        }
        .status-badge {
            font-size: 0.75rem;
        }
        .notification-item {
            border-left: 4px solid #667eea;
            background: #f8f9fa;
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
                        <small><?php echo ucfirst($current_user['user_type']); ?> Panel</small>
                    </div>
                    
                    <ul class="nav nav-pills flex-column mb-auto">
                        <li class="nav-item">
                            <a href="dashboard.php" class="nav-link text-white active">
                                <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                            </a>
                        </li>
                        <li>
                            <a href="request.php" class="nav-link text-white">
                                <i class="fas fa-plus-circle me-2"></i>New Request
                            </a>
                        </li>
                        <li>
                            <a href="history.php" class="nav-link text-white">
                                <i class="fas fa-history me-2"></i>Request History
                            </a>
                        </li>
                        <li>
                            <a href="profile.php" class="nav-link text-white">
                                <i class="fas fa-user me-2"></i>Profile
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
                            <li><a class="dropdown-item" href="profile.php">Profile</a></li>
                            <li><hr class="dropdown-divider"></li>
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
                        <div>
                            <h2>Welcome, <?php echo htmlspecialchars($current_user['full_name']); ?>!</h2>
                            <p class="text-muted mb-0">Manage your document requests</p>
                        </div>
                        <div class="text-muted">
                            <i class="fas fa-calendar me-2"></i><?php echo date('F d, Y'); ?>
                        </div>
                    </div>
                    
                    <!-- Statistics Cards -->
                    <div class="row mb-4">
                        <div class="col-md-6 col-xl-3 mb-3">
                            <div class="card stats-card shadow-sm">
                                <div class="card-body text-center">
                                    <i class="fas fa-file-alt fa-2x text-primary mb-2"></i>
                                    <h4 class="fw-bold"><?php echo $stats['total_requests']; ?></h4>
                                    <p class="text-muted mb-0">Total Requests</p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-6 col-xl-3 mb-3">
                            <div class="card stats-card shadow-sm">
                                <div class="card-body text-center">
                                    <i class="fas fa-clock fa-2x text-warning mb-2"></i>
                                    <h4 class="fw-bold text-warning"><?php echo $stats['pending']; ?></h4>
                                    <p class="text-muted mb-0">Pending</p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-6 col-xl-3 mb-3">
                            <div class="card stats-card shadow-sm">
                                <div class="card-body text-center">
                                    <i class="fas fa-cog fa-2x text-info mb-2"></i>
                                    <h4 class="fw-bold text-info"><?php echo $stats['processing']; ?></h4>
                                    <p class="text-muted mb-0">Processing</p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-6 col-xl-3 mb-3">
                            <div class="card stats-card shadow-sm">
                                <div class="card-body text-center">
                                    <i class="fas fa-check-circle fa-2x text-success mb-2"></i>
                                    <h4 class="fw-bold text-success"><?php echo $stats['completed']; ?></h4>
                                    <p class="text-muted mb-0">Completed</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <!-- Recent Requests -->
                        <div class="col-lg-8 mb-4">
                            <div class="card">
                                <div class="card-header d-flex justify-content-between align-items-center">
                                    <h5 class="card-title mb-0">
                                        <i class="fas fa-list me-2"></i>Recent Requests
                                    </h5>
                                    <a href="request.php" class="btn btn-primary btn-sm">
                                        <i class="fas fa-plus me-2"></i>New Request
                                    </a>
                                </div>
                                <div class="card-body">
                                    <?php if (!empty($requests)): ?>
                                    <div class="table-responsive">
                                        <table class="table table-hover">
                                            <thead>
                                                <tr>
                                                    <th>Document</th>
                                                    <th>Status</th>
                                                    <th>Date</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach (array_slice($requests, 0, 5) as $request): ?>
                                                <tr>
                                                    <td>
                                                        <div>
                                                            <strong><?php echo htmlspecialchars($request['document_name']); ?></strong>
                                                            <br><small class="text-success">₱<?php echo number_format($request['price'], 2); ?></small>
                                                        </div>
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
                                                        <button type="button" class="btn btn-sm btn-outline-primary" 
                                                                data-bs-toggle="modal" data-bs-target="#detailModal"
                                                                onclick="showRequestDetails(<?php echo htmlspecialchars(json_encode($request)); ?>)">
                                                            <i class="fas fa-eye"></i>
                                                        </button>
                                                    </td>
                                                </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                    <?php if (count($requests) > 5): ?>
                                    <div class="text-center mt-3">
                                        <a href="history.php" class="btn btn-outline-primary">View All Requests</a>
                                    </div>
                                    <?php endif; ?>
                                    <?php else: ?>
                                    <div class="text-center py-4">
                                        <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                                        <h5 class="text-muted">No requests yet</h5>
                                        <p class="text-muted">Start by requesting your first document</p>
                                        <a href="request.php" class="btn btn-primary">
                                            <i class="fas fa-plus me-2"></i>Make a Request
                                        </a>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Notifications -->
                        <div class="col-lg-4 mb-4">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="card-title mb-0">
                                        <i class="fas fa-bell me-2"></i>Notifications
                                    </h5>
                                </div>
                                <div class="card-body">
                                    <?php if (!empty($notifications)): ?>
                                    <div class="notification-list">
                                        <?php foreach ($notifications as $notification): ?>
                                        <div class="notification-item p-3 mb-2 rounded">
                                            <p class="mb-1"><?php echo htmlspecialchars($notification['message']); ?></p>
                                            <small class="text-muted">
                                                <i class="fas fa-clock me-1"></i>
                                                <?php echo date('M d, Y h:i A', strtotime($notification['created_at'])); ?>
                                            </small>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                    <?php else: ?>
                                    <div class="text-center py-3">
                                        <i class="fas fa-bell-slash fa-2x text-muted mb-2"></i>
                                        <p class="text-muted mb-0">No notifications</p>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Request Details Modal -->
    <div class="modal fade" id="detailModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Request Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="requestDetailsContent">
                    <!-- Content will be populated by JavaScript -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function showRequestDetails(request) {
            const statusColors = {
                'pending': 'warning',
                'approved': 'info',
                'processing': 'primary',
                'completed': 'success',
                'rejected': 'danger'
            };
            
            const color = statusColors[request.status] || 'secondary';
            
            const content = `
                <div class="row">
                    <div class="col-md-6">
                        <h6>Document Information</h6>
                        <p><strong>Document:</strong> ${request.document_name}</p>
                        <p><strong>Price:</strong> ₱${parseFloat(request.price).toFixed(2)}</p>
                        <p><strong>Processing Time:</strong> ${request.processing_days} days</p>
                    </div>
                    <div class="col-md-6">
                        <h6>Request Information</h6>
                        <p><strong>Status:</strong> <span class="badge bg-${color}">${request.status.charAt(0).toUpperCase() + request.status.slice(1)}</span></p>
                        <p><strong>Requested:</strong> ${new Date(request.requested_at).toLocaleDateString()}</p>
                        <p><strong>Last Updated:</strong> ${new Date(request.updated_at).toLocaleDateString()}</p>
                    </div>
                </div>
                <div class="row">
                    <div class="col-12">
                        <h6>Purpose</h6>
                        <p class="bg-light p-3 rounded">${request.purpose}</p>
                        ${request.additional_notes ? `
                        <h6>Additional Notes</h6>
                        <p class="bg-light p-3 rounded">${request.additional_notes}</p>
                        ` : ''}
                        ${request.admin_notes ? `
                        <h6>Admin Notes</h6>
                        <p class="bg-warning bg-opacity-10 p-3 rounded">${request.admin_notes}</p>
                        ` : ''}
                    </div>
                </div>
            `;
            
            document.getElementById('requestDetailsContent').innerHTML = content;
        }
    </script>
</body>
</html>