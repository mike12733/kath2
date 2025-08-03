<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in and is not admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] === 'admin') {
    header('Location: ../index.php');
    exit();
}

$pdo = getDBConnection();

// Get filter parameters
$status_filter = $_GET['status'] ?? '';
$search = $_GET['search'] ?? '';

// Build query with filters
$where_conditions = ['dr.user_id = ?'];
$params = [$_SESSION['user_id']];

if (!empty($status_filter)) {
    $where_conditions[] = 'dr.status = ?';
    $params[] = $status_filter;
}

if (!empty($search)) {
    $where_conditions[] = '(dt.name LIKE ? OR dr.purpose LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$where_clause = implode(' AND ', $where_conditions);

// Get user's document requests with filters
$sql = "SELECT dr.*, dt.name as document_name, dt.processing_fee, dt.processing_days 
        FROM document_requests dr 
        JOIN document_types dt ON dr.document_type_id = dt.id 
        WHERE $where_clause 
        ORDER BY dr.request_date DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$requests = $stmt->fetchAll();

// Get status counts for filter
$count_sql = "SELECT status, COUNT(*) as count FROM document_requests WHERE user_id = ? GROUP BY status";
$count_stmt = $pdo->prepare($count_sql);
$count_stmt->execute([$_SESSION['user_id']]);
$status_counts = $count_stmt->fetchAll();
$counts = [];
foreach ($status_counts as $count) {
    $counts[$count['status']] = $count['count'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Requests - LNHS Documents Request Portal</title>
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
        .filter-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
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
                        <a class="nav-link" href="dashboard.php">
                            <i class="fas fa-tachometer-alt me-2"></i> Dashboard
                        </a>
                        <a class="nav-link" href="request_document.php">
                            <i class="fas fa-plus-circle me-2"></i> New Request
                        </a>
                        <a class="nav-link active" href="my_requests.php">
                            <i class="fas fa-list me-2"></i> My Requests
                        </a>
                        <a class="nav-link" href="notifications.php">
                            <i class="fas fa-bell me-2"></i> Notifications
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
                        <h2><i class="fas fa-list"></i> My Document Requests</h2>
                        <a href="request_document.php" class="btn btn-primary">
                            <i class="fas fa-plus"></i> New Request
                        </a>
                    </div>
                    
                    <!-- Filters -->
                    <div class="filter-card">
                        <form method="GET" class="row g-3">
                            <div class="col-md-4">
                                <label for="search" class="form-label">Search</label>
                                <input type="text" class="form-control" id="search" name="search" 
                                       value="<?php echo htmlspecialchars($search); ?>" 
                                       placeholder="Search by document name or purpose...">
                            </div>
                            <div class="col-md-3">
                                <label for="status" class="form-label">Status</label>
                                <select class="form-select" id="status" name="status">
                                    <option value="">All Status</option>
                                    <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>
                                        Pending (<?php echo $counts['pending'] ?? 0; ?>)
                                    </option>
                                    <option value="approved" <?php echo $status_filter === 'approved' ? 'selected' : ''; ?>>
                                        Approved (<?php echo $counts['approved'] ?? 0; ?>)
                                    </option>
                                    <option value="processing" <?php echo $status_filter === 'processing' ? 'selected' : ''; ?>>
                                        Processing (<?php echo $counts['processing'] ?? 0; ?>)
                                    </option>
                                    <option value="completed" <?php echo $status_filter === 'completed' ? 'selected' : ''; ?>>
                                        Completed (<?php echo $counts['completed'] ?? 0; ?>)
                                    </option>
                                    <option value="rejected" <?php echo $status_filter === 'rejected' ? 'selected' : ''; ?>>
                                        Rejected (<?php echo $counts['rejected'] ?? 0; ?>)
                                    </option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">&nbsp;</label>
                                <div>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-search"></i> Filter
                                    </button>
                                    <a href="my_requests.php" class="btn btn-secondary">
                                        <i class="fas fa-times"></i> Clear
                                    </a>
                                </div>
                            </div>
                        </form>
                    </div>
                    
                    <!-- Requests Table -->
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">
                                <i class="fas fa-table"></i> Document Requests 
                                <span class="badge bg-primary"><?php echo count($requests); ?> total</span>
                            </h5>
                        </div>
                        <div class="card-body">
                            <?php if (empty($requests)): ?>
                                <div class="text-center text-muted py-5">
                                    <i class="fas fa-file-alt fa-3x mb-3"></i>
                                    <h5>No requests found</h5>
                                    <p>No document requests match your current filters.</p>
                                    <a href="request_document.php" class="btn btn-primary">Make a New Request</a>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>ID</th>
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
                                                    </div>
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