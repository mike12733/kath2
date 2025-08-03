<?php
require_once '../config/database.php';
require_once '../config/session.php';

requireLogin();

$database = new Database();
$conn = $database->getConnection();

$current_user = getCurrentUser();

// Get all user's requests with pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$records_per_page = 10;
$offset = ($page - 1) * $records_per_page;

$requests_query = "SELECT dr.*, dt.name as document_name, dt.price, dt.processing_days
                   FROM document_requests dr
                   JOIN document_types dt ON dr.document_type_id = dt.id
                   WHERE dr.user_id = ?
                   ORDER BY dr.requested_at DESC
                   LIMIT ? OFFSET ?";
$requests_stmt = $conn->prepare($requests_query);
$requests_stmt->execute([$current_user['id'], $records_per_page, $offset]);
$requests = $requests_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get total count for pagination
$count_query = "SELECT COUNT(*) as total FROM document_requests WHERE user_id = ?";
$count_stmt = $conn->prepare($count_query);
$count_stmt->execute([$current_user['id']]);
$total_records = $count_stmt->fetch(PDO::FETCH_ASSOC)['total'];
$total_pages = ceil($total_records / $records_per_page);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Request History - LNHS Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(180deg, #667eea 0%, #764ba2 100%);
        }
        .status-badge {
            font-size: 0.75rem;
        }
        .request-card {
            transition: transform 0.2s;
            border: none;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .request-card:hover {
            transform: translateY(-2px);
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
                            <a href="dashboard.php" class="nav-link text-white">
                                <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                            </a>
                        </li>
                        <li>
                            <a href="request.php" class="nav-link text-white">
                                <i class="fas fa-plus-circle me-2"></i>New Request
                            </a>
                        </li>
                        <li>
                            <a href="history.php" class="nav-link text-white active">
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
                            <h2><i class="fas fa-history me-2"></i>Request History</h2>
                            <p class="text-muted mb-0">View all your document requests</p>
                        </div>
                        <a href="request.php" class="btn btn-primary">
                            <i class="fas fa-plus me-2"></i>New Request
                        </a>
                    </div>
                    
                    <?php if (!empty($requests)): ?>
                    <div class="row">
                        <?php foreach ($requests as $request): ?>
                        <div class="col-lg-6 mb-4">
                            <div class="request-card card">
                                <div class="card-header d-flex justify-content-between align-items-center">
                                    <h6 class="mb-0">Request #<?php echo $request['id']; ?></h6>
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
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-8">
                                            <h6 class="card-title"><?php echo htmlspecialchars($request['document_name']); ?></h6>
                                            <p class="card-text text-muted small mb-2">
                                                <strong>Purpose:</strong> <?php echo htmlspecialchars($request['purpose']); ?>
                                            </p>
                                            <?php if ($request['additional_notes']): ?>
                                            <p class="card-text text-muted small mb-2">
                                                <strong>Notes:</strong> <?php echo htmlspecialchars($request['additional_notes']); ?>
                                            </p>
                                            <?php endif; ?>
                                            <?php if ($request['admin_notes']): ?>
                                            <p class="card-text text-warning small mb-2">
                                                <strong>Admin Notes:</strong> <?php echo htmlspecialchars($request['admin_notes']); ?>
                                            </p>
                                            <?php endif; ?>
                                        </div>
                                        <div class="col-4 text-end">
                                            <p class="text-success fw-bold mb-1">₱<?php echo number_format($request['price'], 2); ?></p>
                                            <p class="text-muted small mb-1"><?php echo $request['processing_days']; ?> days</p>
                                        </div>
                                    </div>
                                    
                                    <div class="row mt-3">
                                        <div class="col-6">
                                            <small class="text-muted">
                                                <i class="fas fa-calendar me-1"></i>
                                                Requested: <?php echo date('M d, Y', strtotime($request['requested_at'])); ?>
                                            </small>
                                        </div>
                                        <div class="col-6 text-end">
                                            <small class="text-muted">
                                                <i class="fas fa-clock me-1"></i>
                                                Updated: <?php echo date('M d, Y', strtotime($request['updated_at'])); ?>
                                            </small>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-footer bg-transparent">
                                    <div class="d-flex justify-content-between">
                                        <button type="button" class="btn btn-sm btn-outline-primary" 
                                                data-bs-toggle="modal" data-bs-target="#detailModal"
                                                onclick="showRequestDetails(<?php echo htmlspecialchars(json_encode($request)); ?>)">
                                            <i class="fas fa-eye me-1"></i>View Details
                                        </button>
                                        
                                        <?php if ($request['status'] === 'completed'): ?>
                                        <a href="../admin/generate_pdf.php?id=<?php echo $request['id']; ?>" 
                                           class="btn btn-sm btn-success" target="_blank">
                                            <i class="fas fa-download me-1"></i>Download
                                        </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <!-- Pagination -->
                    <?php if ($total_pages > 1): ?>
                    <nav aria-label="Request history pagination">
                        <ul class="pagination justify-content-center">
                            <?php if ($page > 1): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=<?php echo $page - 1; ?>">Previous</a>
                            </li>
                            <?php endif; ?>
                            
                            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                            <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                            </li>
                            <?php endfor; ?>
                            
                            <?php if ($page < $total_pages): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=<?php echo $page + 1; ?>">Next</a>
                            </li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                    <?php endif; ?>
                    
                    <?php else: ?>
                    <div class="text-center py-5">
                        <i class="fas fa-inbox fa-5x text-muted mb-4"></i>
                        <h4 class="text-muted">No Requests Found</h4>
                        <p class="text-muted">You haven't made any document requests yet.</p>
                        <a href="request.php" class="btn btn-primary">
                            <i class="fas fa-plus me-2"></i>Make Your First Request
                        </a>
                    </div>
                    <?php endif; ?>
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
                        <p><strong>Request ID:</strong> #${request.id}</p>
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