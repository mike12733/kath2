<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in and is not admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] === 'admin') {
    header('Location: ../index.php');
    exit();
}

$pdo = getDBConnection();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $document_type_id = $_POST['document_type_id'];
    $purpose = trim($_POST['purpose']);
    $quantity = (int)$_POST['quantity'];
    
    $errors = [];
    
    // Validation
    if (empty($document_type_id)) {
        $errors[] = 'Please select a document type.';
    }
    
    if (empty($purpose)) {
        $errors[] = 'Please specify the purpose of your request.';
    }
    
    if ($quantity < 1 || $quantity > 10) {
        $errors[] = 'Quantity must be between 1 and 10.';
    }
    
    if (empty($errors)) {
        try {
            $sql = "INSERT INTO document_requests (user_id, document_type_id, purpose, quantity) VALUES (?, ?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$_SESSION['user_id'], $document_type_id, $purpose, $quantity]);
            
            // Create notification for admin
            $notif_sql = "INSERT INTO notifications (user_id, title, message) VALUES (1, 'New Document Request', 'A new document request has been submitted by " . $_SESSION['full_name'] . "')";
            $notif_stmt = $pdo->prepare($notif_sql);
            $notif_stmt->execute();
            
            $success = 'Document request submitted successfully! You will be notified once it is reviewed.';
        } catch (PDOException $e) {
            $errors[] = 'Error submitting request. Please try again.';
        }
    }
}

// Get available document types
$doc_sql = "SELECT * FROM document_types WHERE is_active = 1 ORDER BY name";
$doc_stmt = $pdo->prepare($doc_sql);
$doc_stmt->execute();
$document_types = $doc_stmt->fetchAll();

// Get user's recent requests
$recent_sql = "SELECT dr.*, dt.name as document_name, dt.processing_fee 
               FROM document_requests dr 
               JOIN document_types dt ON dr.document_type_id = dt.id 
               WHERE dr.user_id = ? 
               ORDER BY dr.request_date DESC 
               LIMIT 5";
$recent_stmt = $pdo->prepare($recent_sql);
$recent_stmt->execute([$_SESSION['user_id']]);
$recent_requests = $recent_stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Request Document - LNHS Documents Request Portal</title>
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
        .document-option {
            border: 2px solid #e9ecef;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 10px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .document-option:hover {
            border-color: #667eea;
            background: #f8f9ff;
        }
        .document-option.selected {
            border-color: #667eea;
            background: #667eea;
            color: white;
        }
        .document-option.selected .text-muted {
            color: rgba(255, 255, 255, 0.8) !important;
        }
        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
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
                        <a class="nav-link active" href="request_document.php">
                            <i class="fas fa-plus-circle me-2"></i> New Request
                        </a>
                        <a class="nav-link" href="my_requests.php">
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
                        <h2><i class="fas fa-plus-circle"></i> Request Document</h2>
                        <a href="my_requests.php" class="btn btn-secondary">
                            <i class="fas fa-list"></i> View My Requests
                        </a>
                    </div>
                    
                    <?php if (isset($success)): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="fas fa-exclamation-triangle"></i> 
                            <ul class="mb-0">
                                <?php foreach ($errors as $error): ?>
                                    <li><?php echo htmlspecialchars($error); ?></li>
                                <?php endforeach; ?>
                            </ul>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <div class="row">
                        <!-- Request Form -->
                        <div class="col-lg-8">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="mb-0"><i class="fas fa-file-alt"></i> New Document Request</h5>
                                </div>
                                <div class="card-body">
                                    <form method="POST" action="">
                                        <div class="mb-4">
                                            <label class="form-label fw-bold">1. Select Document Type</label>
                                            <div class="document-options">
                                                <?php foreach ($document_types as $doc): ?>
                                                    <div class="document-option" onclick="selectDocument(<?php echo $doc['id']; ?>, '<?php echo htmlspecialchars($doc['name']); ?>', <?php echo $doc['processing_fee']; ?>, <?php echo $doc['processing_days']; ?>)">
                                                        <div class="d-flex justify-content-between align-items-start">
                                                            <div>
                                                                <h6 class="mb-1"><?php echo htmlspecialchars($doc['name']); ?></h6>
                                                                <p class="text-muted mb-2"><?php echo htmlspecialchars($doc['description']); ?></p>
                                                                <small class="text-muted">
                                                                    <i class="fas fa-clock"></i> Processing: <?php echo $doc['processing_days']; ?> days
                                                                </small>
                                                            </div>
                                                            <div class="text-end">
                                                                <strong class="text-primary">₱<?php echo number_format($doc['processing_fee'], 2); ?></strong>
                                                            </div>
                                                        </div>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                            <input type="hidden" name="document_type_id" id="selected_document_id" required>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label for="purpose" class="form-label fw-bold">2. Purpose of Request</label>
                                            <textarea class="form-control" id="purpose" name="purpose" rows="4" 
                                                      placeholder="Please specify the purpose of your request (e.g., for employment, scholarship application, etc.)..." 
                                                      required><?php echo isset($_POST['purpose']) ? htmlspecialchars($_POST['purpose']) : ''; ?></textarea>
                                        </div>
                                        
                                        <div class="mb-4">
                                            <label for="quantity" class="form-label fw-bold">3. Quantity</label>
                                            <input type="number" class="form-control" id="quantity" name="quantity" 
                                                   value="<?php echo isset($_POST['quantity']) ? $_POST['quantity'] : '1'; ?>" 
                                                   min="1" max="10" required>
                                            <small class="text-muted">Maximum 10 copies per request</small>
                                        </div>
                                        
                                        <div class="d-grid">
                                            <button type="submit" class="btn btn-primary btn-lg">
                                                <i class="fas fa-paper-plane"></i> Submit Request
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Summary and Recent Requests -->
                        <div class="col-lg-4">
                            <!-- Request Summary -->
                            <div class="card mb-4">
                                <div class="card-header">
                                    <h6 class="mb-0"><i class="fas fa-info-circle"></i> Request Summary</h6>
                                </div>
                                <div class="card-body">
                                    <div id="request-summary">
                                        <p class="text-muted">Select a document type to see details</p>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Recent Requests -->
                            <div class="card">
                                <div class="card-header">
                                    <h6 class="mb-0"><i class="fas fa-history"></i> Recent Requests</h6>
                                </div>
                                <div class="card-body">
                                    <?php if (empty($recent_requests)): ?>
                                        <p class="text-muted">No recent requests</p>
                                    <?php else: ?>
                                        <?php foreach ($recent_requests as $request): ?>
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <div>
                                                    <small class="fw-bold"><?php echo htmlspecialchars($request['document_name']); ?></small><br>
                                                    <small class="text-muted"><?php echo date('M d, Y', strtotime($request['request_date'])); ?></small>
                                                </div>
                                                <span class="badge bg-<?php 
                                                    switch ($request['status']) {
                                                        case 'pending': echo 'warning'; break;
                                                        case 'approved': echo 'info'; break;
                                                        case 'processing': echo 'primary'; break;
                                                        case 'completed': echo 'success'; break;
                                                        case 'rejected': echo 'danger'; break;
                                                    }
                                                ?>"><?php echo ucfirst($request['status']); ?></span>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function selectDocument(id, name, fee, days) {
            // Remove previous selection
            document.querySelectorAll('.document-option').forEach(option => {
                option.classList.remove('selected');
            });
            
            // Add selection to clicked option
            event.currentTarget.classList.add('selected');
            
            // Update hidden input
            document.getElementById('selected_document_id').value = id;
            
            // Update summary
            const summary = document.getElementById('request-summary');
            summary.innerHTML = `
                <div class="mb-2">
                    <strong>Document:</strong><br>
                    ${name}
                </div>
                <div class="mb-2">
                    <strong>Processing Fee:</strong><br>
                    ₱${fee.toLocaleString()}
                </div>
                <div class="mb-2">
                    <strong>Processing Time:</strong><br>
                    ${days} days
                </div>
                <div class="alert alert-info">
                    <small>
                        <i class="fas fa-info-circle"></i> 
                        Your request will be reviewed by the school administration. 
                        You will be notified of any updates.
                    </small>
                </div>
            `;
        }
    </script>
</body>
</html>