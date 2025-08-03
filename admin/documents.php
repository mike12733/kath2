<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    header('Location: ../index.php');
    exit();
}

$pdo = getDBConnection();

// Handle document type actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        $action = $_POST['action'];
        
        switch ($action) {
            case 'add_document':
                $name = trim($_POST['name']);
                $description = trim($_POST['description']);
                $processing_fee = (float)$_POST['processing_fee'];
                $processing_days = (int)$_POST['processing_days'];
                
                // Validation
                $errors = [];
                if (empty($name) || empty($description)) {
                    $errors[] = 'Name and description are required.';
                }
                
                if ($processing_fee < 0) {
                    $errors[] = 'Processing fee cannot be negative.';
                }
                
                if ($processing_days < 1) {
                    $errors[] = 'Processing days must be at least 1.';
                }
                
                // Check if document name already exists
                $check_sql = "SELECT id FROM document_types WHERE name = ?";
                $check_stmt = $pdo->prepare($check_sql);
                $check_stmt->execute([$name]);
                if ($check_stmt->fetch()) {
                    $errors[] = 'Document type name already exists.';
                }
                
                if (empty($errors)) {
                    $sql = "INSERT INTO document_types (name, description, processing_fee, processing_days) VALUES (?, ?, ?, ?)";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([$name, $description, $processing_fee, $processing_days]);
                    $success = 'Document type added successfully!';
                }
                break;
                
            case 'update_document':
                $document_id = $_POST['document_id'];
                $name = trim($_POST['name']);
                $description = trim($_POST['description']);
                $processing_fee = (float)$_POST['processing_fee'];
                $processing_days = (int)$_POST['processing_days'];
                $is_active = isset($_POST['is_active']) ? 1 : 0;
                
                // Check if name exists for other documents
                $check_sql = "SELECT id FROM document_types WHERE name = ? AND id != ?";
                $check_stmt = $pdo->prepare($check_sql);
                $check_stmt->execute([$name, $document_id]);
                if ($check_stmt->fetch()) {
                    $error = 'Document type name already exists.';
                } else {
                    $sql = "UPDATE document_types SET name = ?, description = ?, processing_fee = ?, processing_days = ?, is_active = ? WHERE id = ?";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([$name, $description, $processing_fee, $processing_days, $is_active, $document_id]);
                    $success = 'Document type updated successfully!';
                }
                break;
                
            case 'delete_document':
                $document_id = $_POST['document_id'];
                
                // Check if document type is being used
                $check_sql = "SELECT COUNT(*) FROM document_requests WHERE document_type_id = ?";
                $check_stmt = $pdo->prepare($check_sql);
                $check_stmt->execute([$document_id]);
                $request_count = $check_stmt->fetchColumn();
                
                if ($request_count > 0) {
                    $error = 'Cannot delete document type. It is being used by ' . $request_count . ' request(s).';
                } else {
                    $sql = "DELETE FROM document_types WHERE id = ?";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([$document_id]);
                    $success = 'Document type deleted successfully!';
                }
                break;
                
            case 'toggle_status':
                $document_id = $_POST['document_id'];
                $current_status = $_POST['current_status'];
                $new_status = $current_status ? 0 : 1;
                
                $sql = "UPDATE document_types SET is_active = ? WHERE id = ?";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$new_status, $document_id]);
                $success = 'Document type status updated successfully!';
                break;
        }
    }
}

// Get all document types
$sql = "SELECT * FROM document_types ORDER BY name";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$document_types = $stmt->fetchAll();

// Get statistics
$stats_sql = "SELECT 
    COUNT(*) as total_documents,
    SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active_documents,
    SUM(processing_fee) as total_fees,
    AVG(processing_days) as avg_processing_days
    FROM document_types";
$stats_stmt = $pdo->prepare($stats_sql);
$stats_stmt->execute();
$stats = $stats_stmt->fetch();

// Get request counts for each document type
$request_counts = [];
$count_sql = "SELECT document_type_id, COUNT(*) as count FROM document_requests GROUP BY document_type_id";
$count_stmt = $pdo->prepare($count_sql);
$count_stmt->execute();
while ($row = $count_stmt->fetch()) {
    $request_counts[$row['document_type_id']] = $row['count'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Document Types - LNHS Documents Request Portal</title>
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
        .document-card {
            border: 2px solid #e9ecef;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 15px;
            transition: all 0.3s ease;
        }
        .document-card:hover {
            border-color: #667eea;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }
        .document-card.inactive {
            opacity: 0.6;
            background: #f8f9fa;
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
                        <a class="nav-link" href="dashboard.php">
                            <i class="fas fa-tachometer-alt me-2"></i> Dashboard
                        </a>
                        <a class="nav-link" href="users.php">
                            <i class="fas fa-users me-2"></i> Manage Users
                        </a>
                        <a class="nav-link active" href="documents.php">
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
                        <h2><i class="fas fa-file-alt"></i> Manage Document Types</h2>
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addDocumentModal">
                            <i class="fas fa-plus"></i> Add New Document Type
                        </button>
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
                    
                    <!-- Statistics Cards -->
                    <div class="row mb-4">
                        <div class="col-md-3">
                            <div class="card stat-card">
                                <div class="card-body text-center">
                                    <i class="fas fa-file-alt fa-2x mb-2"></i>
                                    <h4><?php echo $stats['total_documents']; ?></h4>
                                    <small>Total Document Types</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card stat-card">
                                <div class="card-body text-center">
                                    <i class="fas fa-check-circle fa-2x mb-2"></i>
                                    <h4><?php echo $stats['active_documents']; ?></h4>
                                    <small>Active Document Types</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card stat-card">
                                <div class="card-body text-center">
                                    <i class="fas fa-peso-sign fa-2x mb-2"></i>
                                    <h4>₱<?php echo number_format($stats['total_fees'], 2); ?></h4>
                                    <small>Total Processing Fees</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card stat-card">
                                <div class="card-body text-center">
                                    <i class="fas fa-clock fa-2x mb-2"></i>
                                    <h4><?php echo round($stats['avg_processing_days'], 1); ?></h4>
                                    <small>Avg Processing Days</small>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Document Types List -->
                    <div class="row">
                        <?php foreach ($document_types as $doc): ?>
                        <div class="col-md-6 col-lg-4">
                            <div class="document-card <?php echo !$doc['is_active'] ? 'inactive' : ''; ?>">
                                <div class="d-flex justify-content-between align-items-start mb-3">
                                    <h5 class="mb-0"><?php echo htmlspecialchars($doc['name']); ?></h5>
                                    <div class="dropdown">
                                        <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                            <i class="fas fa-ellipsis-v"></i>
                                        </button>
                                        <ul class="dropdown-menu">
                                            <li><a class="dropdown-item" href="#" onclick="editDocument(<?php echo htmlspecialchars(json_encode($doc)); ?>)">
                                                <i class="fas fa-edit"></i> Edit
                                            </a></li>
                                            <li><a class="dropdown-item" href="#" onclick="toggleStatus(<?php echo $doc['id']; ?>, <?php echo $doc['is_active']; ?>, '<?php echo htmlspecialchars($doc['name']); ?>')">
                                                <i class="fas fa-<?php echo $doc['is_active'] ? 'eye-slash' : 'eye'; ?>"></i> 
                                                <?php echo $doc['is_active'] ? 'Deactivate' : 'Activate'; ?>
                                            </a></li>
                                            <?php if (($request_counts[$doc['id']] ?? 0) == 0): ?>
                                            <li><hr class="dropdown-divider"></li>
                                            <li><a class="dropdown-item text-danger" href="#" onclick="deleteDocument(<?php echo $doc['id']; ?>, '<?php echo htmlspecialchars($doc['name']); ?>')">
                                                <i class="fas fa-trash"></i> Delete
                                            </a></li>
                                            <?php endif; ?>
                                        </ul>
                                    </div>
                                </div>
                                
                                <p class="text-muted mb-3"><?php echo htmlspecialchars($doc['description']); ?></p>
                                
                                <div class="row text-center mb-3">
                                    <div class="col-6">
                                        <div class="border-end">
                                            <strong class="text-primary">₱<?php echo number_format($doc['processing_fee'], 2); ?></strong>
                                            <br><small class="text-muted">Processing Fee</small>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <strong class="text-info"><?php echo $doc['processing_days']; ?> days</strong>
                                        <br><small class="text-muted">Processing Time</small>
                                    </div>
                                </div>
                                
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="badge <?php echo $doc['is_active'] ? 'bg-success' : 'bg-secondary'; ?> status-badge">
                                        <?php echo $doc['is_active'] ? 'Active' : 'Inactive'; ?>
                                    </span>
                                    <small class="text-muted">
                                        <?php echo $request_counts[$doc['id']] ?? 0; ?> request(s)
                                    </small>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <?php if (empty($document_types)): ?>
                        <div class="text-center text-muted py-5">
                            <i class="fas fa-file-alt fa-3x mb-3"></i>
                            <h5>No document types found</h5>
                            <p>Add your first document type to get started.</p>
                            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addDocumentModal">
                                <i class="fas fa-plus"></i> Add Document Type
                            </button>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Add Document Type Modal -->
    <div class="modal fade" id="addDocumentModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Document Type</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add_document">
                        
                        <div class="mb-3">
                            <label for="name" class="form-label">Document Name *</label>
                            <input type="text" class="form-control" id="name" name="name" 
                                   placeholder="e.g., Transcript of Records" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="description" class="form-label">Description *</label>
                            <textarea class="form-control" id="description" name="description" rows="3" 
                                      placeholder="Describe what this document is and its purpose..." required></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="processing_fee" class="form-label">Processing Fee (₱) *</label>
                                    <input type="number" class="form-control" id="processing_fee" name="processing_fee" 
                                           step="0.01" min="0" placeholder="0.00" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="processing_days" class="form-label">Processing Days *</label>
                                    <input type="number" class="form-control" id="processing_days" name="processing_days" 
                                           min="1" max="30" placeholder="3" required>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Add Document Type</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Edit Document Type Modal -->
    <div class="modal fade" id="editDocumentModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Document Type</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="update_document">
                        <input type="hidden" name="document_id" id="edit_document_id">
                        
                        <div class="mb-3">
                            <label for="edit_name" class="form-label">Document Name *</label>
                            <input type="text" class="form-control" id="edit_name" name="name" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="edit_description" class="form-label">Description *</label>
                            <textarea class="form-control" id="edit_description" name="description" rows="3" required></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="edit_processing_fee" class="form-label">Processing Fee (₱) *</label>
                                    <input type="number" class="form-control" id="edit_processing_fee" name="processing_fee" 
                                           step="0.01" min="0" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="edit_processing_days" class="form-label">Processing Days *</label>
                                    <input type="number" class="form-control" id="edit_processing_days" name="processing_days" 
                                           min="1" max="30" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="edit_is_active" name="is_active">
                                <label class="form-check-label" for="edit_is_active">
                                    Active (available for requests)
                                </label>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update Document Type</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Delete Document Type Modal -->
    <div class="modal fade" id="deleteDocumentModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Delete Document Type</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="delete_document">
                        <input type="hidden" name="document_id" id="delete_document_id">
                        
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-triangle"></i>
                            Are you sure you want to delete document type: <strong id="delete_document_name"></strong>?
                            <br><br>
                            This action cannot be undone.
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger">Delete Document Type</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function editDocument(document) {
            document.getElementById('edit_document_id').value = document.id;
            document.getElementById('edit_name').value = document.name;
            document.getElementById('edit_description').value = document.description;
            document.getElementById('edit_processing_fee').value = document.processing_fee;
            document.getElementById('edit_processing_days').value = document.processing_days;
            document.getElementById('edit_is_active').checked = document.is_active == 1;
            
            new bootstrap.Modal(document.getElementById('editDocumentModal')).show();
        }
        
        function deleteDocument(documentId, documentName) {
            document.getElementById('delete_document_id').value = documentId;
            document.getElementById('delete_document_name').textContent = documentName;
            new bootstrap.Modal(document.getElementById('deleteDocumentModal')).show();
        }
        
        function toggleStatus(documentId, currentStatus, documentName) {
            if (confirm('Are you sure you want to ' + (currentStatus ? 'deactivate' : 'activate') + ' "' + documentName + '"?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="toggle_status">
                    <input type="hidden" name="document_id" value="${documentId}">
                    <input type="hidden" name="current_status" value="${currentStatus}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }
    </script>
</body>
</html>