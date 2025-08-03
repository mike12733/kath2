<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    header('Location: ../index.php');
    exit();
}

$pdo = getDBConnection();

// Handle status updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $request_id = $_POST['request_id'];
    $action = $_POST['action'];
    $notes = $_POST['notes'] ?? '';
    
    $status_map = [
        'approve' => 'approved',
        'reject' => 'rejected',
        'process' => 'processing',
        'complete' => 'completed'
    ];
    
    if (isset($status_map[$action])) {
        $new_status = $status_map[$action];
        $update_fields = ['status = ?'];
        $params = [$new_status];
        
        if ($new_status === 'processing') {
            $update_fields[] = 'processed_date = NOW()';
        } elseif ($new_status === 'completed') {
            $update_fields[] = 'completed_date = NOW()';
        }
        
        if (!empty($notes)) {
            $update_fields[] = 'admin_notes = ?';
            $params[] = $notes;
        }
        
        $params[] = $request_id;
        
        $sql = "UPDATE document_requests SET " . implode(', ', $update_fields) . " WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        
        // Create notification for user
        $user_sql = "SELECT user_id FROM document_requests WHERE id = ?";
        $user_stmt = $pdo->prepare($user_sql);
        $user_stmt->execute([$request_id]);
        $user_id = $user_stmt->fetchColumn();
        
        $notification_title = "Document Request Update";
        $notification_message = "Your document request has been " . $new_status . ".";
        if (!empty($notes)) {
            $notification_message .= " Notes: " . $notes;
        }
        
        $notif_sql = "INSERT INTO notifications (user_id, title, message) VALUES (?, ?, ?)";
        $notif_stmt = $pdo->prepare($notif_sql);
        $notif_stmt->execute([$user_id, $notification_title, $notification_message]);
    }
}

// Get all document requests with user and document type information
$sql = "SELECT dr.*, u.full_name, u.email, u.student_id, dt.name as document_name, dt.processing_fee 
        FROM document_requests dr 
        JOIN users u ON dr.user_id = u.id 
        JOIN document_types dt ON dr.document_type_id = dt.id 
        ORDER BY dr.request_date DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$requests = $stmt->fetchAll();

// Get statistics
$stats_sql = "SELECT 
    COUNT(*) as total_requests,
    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_requests,
    SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved_requests,
    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_requests
    FROM document_requests";
$stats_stmt = $pdo->prepare($stats_sql);
$stats_stmt->execute();
$stats = $stats_stmt->fetch();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - LNHS Documents Request Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .sidebar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            color: white;
        }
        .sidebar .nav-link {
            color: rgba(255, 255, 255, 0.8);
            padding: 12px 20px;
            border-radius: 8px;
            margin: 2px 0;
        }
        .sidebar .nav-link:hover, .sidebar .nav-link.active {
            color: white;
            background: rgba(255, 255, 255, 0.1);
        }
        .main-content {
            background: #f8f9fa;
            min-height: 100vh;
        }
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
        }
        .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        .table th {
            background: #f8f9fa;
            border-top: none;
            font-weight: 600;
        }
        .status-badge {
            font-size: 0.8rem;
            padding: 5px 10px;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 px-0">
                <div class="sidebar p-3">
                    <div class="text-center mb-4">
                        <i class="fas fa-graduation-cap fa-2x mb-2"></i>
                        <h5>LNHS Admin</h5>
                        <small><?php echo htmlspecialchars($_SESSION['full_name']); ?></small>
                    </div>
                    
                    <nav class="nav flex-column">
                        <a class="nav-link active" href="dashboard.php">
                            <i class="fas fa-tachometer-alt me-2"></i> Dashboard
                        </a>
                        <a class="nav-link" href="users.php">
                            <i class="fas fa-users me-2"></i> Manage Users
                        </a>
                        <a class="nav-link" href="documents.php">
                            <i class="fas fa-file-alt me-2"></i> Document Types
                        </a>
                        <a class="nav-link" href="../logout.php">
                            <i class="fas fa-sign-out-alt me-2"></i> Logout
                        </a>
                    </nav>
                </div>
            </div>
            
            <!-- Main Content -->
            <div class="col-md-9 col-lg-10">
                <div class="main-content p-4">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h2><i class="fas fa-tachometer-alt"></i> Admin Dashboard</h2>
                        <div class="text-muted">Welcome back, <?php echo htmlspecialchars($_SESSION['full_name']); ?>!</div>
                    </div>
                    
                    <!-- Statistics Cards -->
                    <div class="row mb-4">
                        <div class="col-md-3">
                            <div class="card stat-card">
                                <div class="card-body text-center">
                                    <i class="fas fa-file-alt fa-2x mb-2"></i>
                                    <h4><?php echo $stats['total_requests']; ?></h4>
                                    <small>Total Requests</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card stat-card">
                                <div class="card-body text-center">
                                    <i class="fas fa-clock fa-2x mb-2"></i>
                                    <h4><?php echo $stats['pending_requests']; ?></h4>
                                    <small>Pending</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card stat-card">
                                <div class="card-body text-center">
                                    <i class="fas fa-check-circle fa-2x mb-2"></i>
                                    <h4><?php echo $stats['approved_requests']; ?></h4>
                                    <small>Approved</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card stat-card">
                                <div class="card-body text-center">
                                    <i class="fas fa-check-double fa-2x mb-2"></i>
                                    <h4><?php echo $stats['completed_requests']; ?></h4>
                                    <small>Completed</small>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Document Requests Table -->
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="fas fa-list"></i> Document Requests</h5>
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
                                            <th>Quantity</th>
                                            <th>Status</th>
                                            <th>Request Date</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($requests as $request): ?>
                                        <tr>
                                            <td>#<?php echo $request['id']; ?></td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($request['full_name']); ?></strong><br>
                                                <small class="text-muted"><?php echo htmlspecialchars($request['email']); ?></small>
                                                <?php if ($request['student_id']): ?>
                                                    <br><small class="text-muted">ID: <?php echo htmlspecialchars($request['student_id']); ?></small>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($request['document_name']); ?></strong><br>
                                                <small class="text-muted">₱<?php echo number_format($request['processing_fee'], 2); ?></small>
                                            </td>
                                            <td><?php echo htmlspecialchars($request['purpose']); ?></td>
                                            <td><?php echo $request['quantity']; ?></td>
                                            <td>
                                                <?php
                                                $status_class = '';
                                                switch ($request['status']) {
                                                    case 'pending': $status_class = 'bg-warning'; break;
                                                    case 'approved': $status_class = 'bg-info'; break;
                                                    case 'processing': $status_class = 'bg-primary'; break;
                                                    case 'completed': $status_class = 'bg-success'; break;
                                                    case 'rejected': $status_class = 'bg-danger'; break;
                                                }
                                                ?>
                                                <span class="badge <?php echo $status_class; ?> status-badge">
                                                    <?php echo ucfirst($request['status']); ?>
                                                </span>
                                            </td>
                                            <td><?php echo date('M d, Y', strtotime($request['request_date'])); ?></td>
                                            <td>
                                                <div class="btn-group" role="group">
                                                    <?php if ($request['status'] === 'pending'): ?>
                                                        <button type="button" class="btn btn-sm btn-success" 
                                                                onclick="updateStatus(<?php echo $request['id']; ?>, 'approve')">
                                                            <i class="fas fa-check"></i> Approve
                                                        </button>
                                                        <button type="button" class="btn btn-sm btn-danger" 
                                                                onclick="updateStatus(<?php echo $request['id']; ?>, 'reject')">
                                                            <i class="fas fa-times"></i> Reject
                                                        </button>
                                                    <?php elseif ($request['status'] === 'approved'): ?>
                                                        <button type="button" class="btn btn-sm btn-primary" 
                                                                onclick="updateStatus(<?php echo $request['id']; ?>, 'process')">
                                                            <i class="fas fa-cog"></i> Process
                                                        </button>
                                                    <?php elseif ($request['status'] === 'processing'): ?>
                                                        <button type="button" class="btn btn-sm btn-success" 
                                                                onclick="updateStatus(<?php echo $request['id']; ?>, 'complete')">
                                                            <i class="fas fa-check-double"></i> Complete
                                                        </button>
                                                    <?php endif; ?>
                                                    
                                                    <button type="button" class="btn btn-sm btn-info" 
                                                            onclick="viewDetails(<?php echo $request['id']; ?>)">
                                                        <i class="fas fa-eye"></i> View
                                                    </button>
                                                    
                                                    <?php if ($request['status'] === 'completed'): ?>
                                                        <button type="button" class="btn btn-sm btn-secondary" 
                                                                onclick="generateDocument(<?php echo $request['id']; ?>)">
                                                            <i class="fas fa-print"></i> Print
                                                        </button>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Status Update Modal -->
    <div class="modal fade" id="statusModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Update Request Status</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="statusForm" method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="request_id" id="requestId">
                        <input type="hidden" name="action" id="actionType">
                        
                        <div class="mb-3">
                            <label for="notes" class="form-label">Admin Notes (Optional)</label>
                            <textarea class="form-control" id="notes" name="notes" rows="3" 
                                      placeholder="Add any notes or instructions..."></textarea>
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
    
    <!-- Details Modal -->
    <div class="modal fade" id="detailsModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Request Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="detailsContent">
                    <!-- Content will be loaded here -->
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function updateStatus(requestId, action) {
            document.getElementById('requestId').value = requestId;
            document.getElementById('actionType').value = action;
            new bootstrap.Modal(document.getElementById('statusModal')).show();
        }
        
        function viewDetails(requestId) {
            // Load request details via AJAX
            fetch(`get_request_details.php?id=${requestId}`)
                .then(response => response.text())
                .then(html => {
                    document.getElementById('detailsContent').innerHTML = html;
                    new bootstrap.Modal(document.getElementById('detailsModal')).show();
                });
        }
        
        function generateDocument(requestId) {
            window.open(`generate_document.php?id=${requestId}`, '_blank');
        }
    </script>
</body>
</html>