<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in and is not admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] === 'admin') {
    header('Location: ../index.php');
    exit();
}

$pdo = getDBConnection();

// Handle new document request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_request'])) {
    $document_type_id = $_POST['document_type_id'];
    $purpose = trim($_POST['purpose']);
    $quantity = (int)$_POST['quantity'];
    
    if (empty($purpose)) {
        $error = 'Please specify the purpose of your request.';
    } else {
        try {
            $sql = "INSERT INTO document_requests (user_id, document_type_id, purpose, quantity) VALUES (?, ?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$_SESSION['user_id'], $document_type_id, $purpose, $quantity]);
            
            // Create notification for admin
            $notif_sql = "INSERT INTO notifications (user_id, title, message) VALUES (1, 'New Document Request', 'A new document request has been submitted by " . $_SESSION['full_name'] . "')";
            $notif_stmt = $pdo->prepare($notif_sql);
            $notif_stmt->execute();
            
            $success = 'Document request submitted successfully!';
        } catch (PDOException $e) {
            $error = 'Error submitting request. Please try again.';
        }
    }
}

// Get user's document requests
$sql = "SELECT dr.*, dt.name as document_name, dt.processing_fee, dt.processing_days 
        FROM document_requests dr 
        JOIN document_types dt ON dr.document_type_id = dt.id 
        WHERE dr.user_id = ? 
        ORDER BY dr.request_date DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute([$_SESSION['user_id']]);
$requests = $stmt->fetchAll();

// Get available document types
$doc_sql = "SELECT * FROM document_types WHERE is_active = 1 ORDER BY name";
$doc_stmt = $pdo->prepare($doc_sql);
$doc_stmt->execute();
$document_types = $doc_stmt->fetchAll();

// Get user's unread notifications
$notif_sql = "SELECT * FROM notifications WHERE user_id = ? AND is_read = 0 ORDER BY created_at DESC";
$notif_stmt = $pdo->prepare($notif_sql);
$notif_stmt->execute([$_SESSION['user_id']]);
$notifications = $notif_stmt->fetchAll();

// Get user information
$user_sql = "SELECT * FROM users WHERE id = ?";
$user_stmt = $pdo->prepare($user_sql);
$user_stmt->execute([$_SESSION['user_id']]);
$user_info = $user_stmt->fetch();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Dashboard - LNHS Documents Request Portal</title>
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
        .status-badge {
            font-size: 0.8rem;
            padding: 5px 10px;
        }
        .notification-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background: #dc3545;
            color: white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            font-size: 0.7rem;
            display: flex;
            align-items: center;
            justify-content: center;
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
                        <i class="fas fa-user-graduate fa-2x mb-2"></i>
                        <h5><?php echo ucfirst($_SESSION['user_type']); ?></h5>
                        <small><?php echo htmlspecialchars($_SESSION['full_name']); ?></small>
                    </div>
                    
                    <nav class="nav flex-column">
                        <a class="nav-link active" href="dashboard.php">
                            <i class="fas fa-tachometer-alt me-2"></i> Dashboard
                        </a>
                        <a class="nav-link" href="request_document.php">
                            <i class="fas fa-plus-circle me-2"></i> New Request
                        </a>
                        <a class="nav-link" href="my_requests.php">
                            <i class="fas fa-list me-2"></i> My Requests
                        </a>
                        <a class="nav-link" href="notifications.php">
                            <i class="fas fa-bell me-2"></i> Notifications
                            <?php if (count($notifications) > 0): ?>
                                <span class="notification-badge"><?php echo count($notifications); ?></span>
                            <?php endif; ?>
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
                        <h2><i class="fas fa-tachometer-alt"></i> Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?>!</h2>
                        <div class="text-muted"><?php echo ucfirst($_SESSION['user_type']); ?> Dashboard</div>
                    </div>
                    
                    <?php if (isset($success)): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (isset($error)): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Quick Stats -->
                    <div class="row mb-4">
                        <div class="col-md-3">
                            <div class="card bg-primary text-white">
                                <div class="card-body text-center">
                                    <i class="fas fa-file-alt fa-2x mb-2"></i>
                                    <h4><?php echo count($requests); ?></h4>
                                    <small>Total Requests</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card bg-warning text-white">
                                <div class="card-body text-center">
                                    <i class="fas fa-clock fa-2x mb-2"></i>
                                    <h4><?php echo count(array_filter($requests, function($r) { return $r['status'] === 'pending'; })); ?></h4>
                                    <small>Pending</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card bg-success text-white">
                                <div class="card-body text-center">
                                    <i class="fas fa-check-circle fa-2x mb-2"></i>
                                    <h4><?php echo count(array_filter($requests, function($r) { return $r['status'] === 'completed'; })); ?></h4>
                                    <small>Completed</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card bg-info text-white">
                                <div class="card-body text-center">
                                    <i class="fas fa-bell fa-2x mb-2"></i>
                                    <h4><?php echo count($notifications); ?></h4>
                                    <small>New Notifications</small>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Quick Actions -->
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="mb-0"><i class="fas fa-plus-circle"></i> Quick Request</h5>
                                </div>
                                <div class="card-body">
                                    <form method="POST" action="">
                                        <div class="mb-3">
                                            <label for="document_type_id" class="form-label">Document Type</label>
                                            <select class="form-select" id="document_type_id" name="document_type_id" required>
                                                <option value="">Select document type...</option>
                                                <?php foreach ($document_types as $doc): ?>
                                                    <option value="<?php echo $doc['id']; ?>">
                                                        <?php echo htmlspecialchars($doc['name']); ?> - ₱<?php echo number_format($doc['processing_fee'], 2); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label for="purpose" class="form-label">Purpose</label>
                                            <textarea class="form-control" id="purpose" name="purpose" rows="3" 
                                                      placeholder="Please specify the purpose of your request..." required></textarea>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label for="quantity" class="form-label">Quantity</label>
                                            <input type="number" class="form-control" id="quantity" name="quantity" 
                                                   value="1" min="1" max="10" required>
                                        </div>
                                        
                                        <button type="submit" name="submit_request" class="btn btn-primary">
                                            <i class="fas fa-paper-plane"></i> Submit Request
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="mb-0"><i class="fas fa-user"></i> My Information</h5>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-6">
                                            <strong>Name:</strong><br>
                                            <?php echo htmlspecialchars($user_info['full_name']); ?>
                                        </div>
                                        <div class="col-6">
                                            <strong>Email:</strong><br>
                                            <?php echo htmlspecialchars($user_info['email']); ?>
                                        </div>
                                    </div>
                                    <hr>
                                    <div class="row">
                                        <div class="col-6">
                                            <strong>Student ID:</strong><br>
                                            <?php echo $user_info['student_id'] ? htmlspecialchars($user_info['student_id']) : 'N/A'; ?>
                                        </div>
                                        <div class="col-6">
                                            <strong>Graduation Year:</strong><br>
                                            <?php echo $user_info['graduation_year'] ? $user_info['graduation_year'] : 'N/A'; ?>
                                        </div>
                                    </div>
                                    <hr>
                                    <div class="row">
                                        <div class="col-6">
                                            <strong>Contact:</strong><br>
                                            <?php echo $user_info['contact_number'] ? htmlspecialchars($user_info['contact_number']) : 'N/A'; ?>
                                        </div>
                                        <div class="col-6">
                                            <strong>Type:</strong><br>
                                            <?php echo ucfirst($user_info['user_type']); ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Recent Requests -->
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="mb-0"><i class="fas fa-list"></i> Recent Requests</h5>
                            <a href="my_requests.php" class="btn btn-sm btn-primary">View All</a>
                        </div>
                        <div class="card-body">
                            <?php if (empty($requests)): ?>
                                <div class="text-center text-muted py-4">
                                    <i class="fas fa-file-alt fa-3x mb-3"></i>
                                    <p>No document requests yet.</p>
                                    <a href="request_document.php" class="btn btn-primary">Make Your First Request</a>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Document</th>
                                                <th>Purpose</th>
                                                <th>Status</th>
                                                <th>Request Date</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach (array_slice($requests, 0, 5) as $request): ?>
                                            <tr>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($request['document_name']); ?></strong><br>
                                                    <small class="text-muted">Qty: <?php echo $request['quantity']; ?></small>
                                                </td>
                                                <td><?php echo htmlspecialchars($request['purpose']); ?></td>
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
                                                    <button type="button" class="btn btn-sm btn-info" 
                                                            onclick="viewRequestDetails(<?php echo $request['id']; ?>)">
                                                        <i class="fas fa-eye"></i> View
                                                    </button>
                                                    <?php if ($request['status'] === 'completed'): ?>
                                                        <button type="button" class="btn btn-sm btn-secondary" 
                                                                onclick="downloadDocument(<?php echo $request['id']; ?>)">
                                                            <i class="fas fa-download"></i> Download
                                                        </button>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Request Details Modal -->
    <div class="modal fade" id="requestDetailsModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Request Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="requestDetailsContent">
                    <!-- Content will be loaded here -->
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function viewRequestDetails(requestId) {
            fetch(`get_request_details.php?id=${requestId}`)
                .then(response => response.text())
                .then(html => {
                    document.getElementById('requestDetailsContent').innerHTML = html;
                    new bootstrap.Modal(document.getElementById('requestDetailsModal')).show();
                });
        }
        
        function downloadDocument(requestId) {
            window.open(`download_document.php?id=${requestId}`, '_blank');
        }
    </script>
</body>
</html>