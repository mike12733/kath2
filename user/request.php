<?php
require_once '../config/database.php';
require_once '../config/session.php';

requireLogin();

$database = new Database();
$conn = $database->getConnection();

$current_user = getCurrentUser();
$error = '';
$success = '';

// Handle form submission
if ($_POST) {
    $document_type_id = $_POST['document_type_id'];
    $purpose = trim($_POST['purpose']);
    $additional_notes = trim($_POST['additional_notes']);
    
    if (empty($document_type_id) || empty($purpose)) {
        $error = 'Please fill in all required fields.';
    } else {
        // Insert the request
        $query = "INSERT INTO document_requests (user_id, document_type_id, purpose, additional_notes) 
                 VALUES (?, ?, ?, ?)";
        $stmt = $conn->prepare($query);
        
        if ($stmt->execute([$current_user['id'], $document_type_id, $purpose, $additional_notes])) {
            $success = 'Your request has been submitted successfully! You will receive updates via notifications.';
            
            // Clear form data on success
            $_POST = array();
        } else {
            $error = 'Failed to submit request. Please try again.';
        }
    }
}

// Get all document types
$doc_types_query = "SELECT * FROM document_types ORDER BY name";
$doc_types_stmt = $conn->prepare($doc_types_query);
$doc_types_stmt->execute();
$document_types = $doc_types_stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>New Request - LNHS Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(180deg, #667eea 0%, #764ba2 100%);
        }
        .document-card {
            transition: all 0.3s;
            cursor: pointer;
            border: 2px solid transparent;
        }
        .document-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }
        .document-card.selected {
            border-color: #667eea;
            background: linear-gradient(45deg, #667eea15, #764ba215);
        }
        .price-tag {
            background: linear-gradient(45deg, #667eea, #764ba2);
            color: white;
            padding: 0.25rem 0.75rem;
            border-radius: 15px;
            font-weight: bold;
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
                            <a href="request.php" class="nav-link text-white active">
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
                            <h2><i class="fas fa-plus-circle me-2"></i>New Document Request</h2>
                            <p class="text-muted mb-0">Request official documents from LNHS</p>
                        </div>
                        <a href="dashboard.php" class="btn btn-outline-secondary">
                            <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                        </a>
                    </div>
                    
                    <?php if ($error): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($success): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" id="requestForm">
                        <div class="row">
                            <!-- Document Selection -->
                            <div class="col-lg-8 mb-4">
                                <div class="card">
                                    <div class="card-header">
                                        <h5 class="card-title mb-0">
                                            <i class="fas fa-file-alt me-2"></i>Select Document Type
                                        </h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="row">
                                            <?php foreach ($document_types as $doc_type): ?>
                                            <div class="col-md-6 mb-3">
                                                <div class="document-card card h-100" 
                                                     onclick="selectDocument(<?php echo $doc_type['id']; ?>, '<?php echo htmlspecialchars($doc_type['name']); ?>', <?php echo $doc_type['price']; ?>, <?php echo $doc_type['processing_days']; ?>)">
                                                    <div class="card-body text-center">
                                                        <i class="fas fa-certificate fa-2x text-primary mb-3"></i>
                                                        <h6 class="card-title"><?php echo htmlspecialchars($doc_type['name']); ?></h6>
                                                        <p class="card-text text-muted small"><?php echo htmlspecialchars($doc_type['description']); ?></p>
                                                        <div class="d-flex justify-content-between align-items-center">
                                                            <span class="price-tag">₱<?php echo number_format($doc_type['price'], 2); ?></span>
                                                            <small class="text-muted"><?php echo $doc_type['processing_days']; ?> days</small>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            <?php endforeach; ?>
                                        </div>
                                        
                                        <input type="hidden" name="document_type_id" id="document_type_id" 
                                               value="<?php echo isset($_POST['document_type_id']) ? $_POST['document_type_id'] : ''; ?>">
                                    </div>
                                </div>
                                
                                <!-- Request Details -->
                                <div class="card mt-4">
                                    <div class="card-header">
                                        <h5 class="card-title mb-0">
                                            <i class="fas fa-edit me-2"></i>Request Details
                                        </h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="mb-3">
                                            <label for="purpose" class="form-label">
                                                <i class="fas fa-bullseye me-2"></i>Purpose of Request *
                                            </label>
                                            <textarea class="form-control" id="purpose" name="purpose" rows="3" 
                                                      placeholder="Please specify the purpose for requesting this document (e.g., Job application, Further studies, etc.)" required><?php echo isset($_POST['purpose']) ? htmlspecialchars($_POST['purpose']) : ''; ?></textarea>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label for="additional_notes" class="form-label">
                                                <i class="fas fa-sticky-note me-2"></i>Additional Notes
                                            </label>
                                            <textarea class="form-control" id="additional_notes" name="additional_notes" rows="2" 
                                                      placeholder="Any additional information or special requests (optional)"><?php echo isset($_POST['additional_notes']) ? htmlspecialchars($_POST['additional_notes']) : ''; ?></textarea>
                                        </div>
                                        
                                        <div class="d-grid">
                                            <button type="submit" class="btn btn-primary btn-lg" id="submitBtn" disabled>
                                                <i class="fas fa-paper-plane me-2"></i>Submit Request
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Request Summary -->
                            <div class="col-lg-4">
                                <div class="card">
                                    <div class="card-header">
                                        <h5 class="card-title mb-0">
                                            <i class="fas fa-clipboard-list me-2"></i>Request Summary
                                        </h5>
                                    </div>
                                    <div class="card-body">
                                        <div id="selectedDocumentInfo" class="d-none">
                                            <h6>Selected Document</h6>
                                            <div class="bg-light p-3 rounded mb-3">
                                                <p class="mb-1"><strong id="selectedDocName">-</strong></p>
                                                <p class="mb-1 text-success"><strong>Price: ₱<span id="selectedDocPrice">0.00</span></strong></p>
                                                <p class="mb-0 text-muted"><small>Processing Time: <span id="selectedDocDays">-</span> days</small></p>
                                            </div>
                                        </div>
                                        
                                        <div class="alert alert-info" id="noSelectionAlert">
                                            <i class="fas fa-info-circle me-2"></i>
                                            <small>Please select a document type to continue</small>
                                        </div>
                                        
                                        <h6>Requester Information</h6>
                                        <div class="bg-light p-3 rounded mb-3">
                                            <p class="mb-1"><strong><?php echo htmlspecialchars($current_user['full_name']); ?></strong></p>
                                            <p class="mb-1 text-muted"><?php echo htmlspecialchars($current_user['email']); ?></p>
                                            <p class="mb-0"><span class="badge bg-secondary"><?php echo ucfirst($current_user['user_type']); ?></span></p>
                                        </div>
                                        
                                        <div class="alert alert-warning">
                                            <h6 class="alert-heading"><i class="fas fa-exclamation-triangle me-2"></i>Important Notes</h6>
                                            <ul class="mb-0 small">
                                                <li>Processing times may vary during peak periods</li>
                                                <li>All requests are subject to verification</li>
                                                <li>You will be notified of status updates</li>
                                                <li>Approved requests require payment before processing</li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function selectDocument(id, name, price, days) {
            // Remove previous selection
            document.querySelectorAll('.document-card').forEach(card => {
                card.classList.remove('selected');
            });
            
            // Add selection to clicked card
            event.currentTarget.classList.add('selected');
            
            // Update form
            document.getElementById('document_type_id').value = id;
            
            // Update summary
            document.getElementById('selectedDocName').textContent = name;
            document.getElementById('selectedDocPrice').textContent = price.toFixed(2);
            document.getElementById('selectedDocDays').textContent = days;
            
            // Show/hide elements
            document.getElementById('selectedDocumentInfo').classList.remove('d-none');
            document.getElementById('noSelectionAlert').classList.add('d-none');
            document.getElementById('submitBtn').disabled = false;
        }
        
        // Form validation
        document.getElementById('requestForm').addEventListener('submit', function(e) {
            const documentId = document.getElementById('document_type_id').value;
            const purpose = document.getElementById('purpose').value.trim();
            
            if (!documentId) {
                e.preventDefault();
                alert('Please select a document type.');
                return false;
            }
            
            if (!purpose) {
                e.preventDefault();
                alert('Please enter the purpose of your request.');
                return false;
            }
        });
        
        // Restore selection if there's an error and form data is preserved
        <?php if (isset($_POST['document_type_id']) && !empty($_POST['document_type_id'])): ?>
        window.addEventListener('load', function() {
            const cards = document.querySelectorAll('.document-card');
            cards.forEach(card => {
                if (card.getAttribute('onclick').includes('<?php echo $_POST['document_type_id']; ?>')) {
                    card.click();
                }
            });
        });
        <?php endif; ?>
    </script>
</body>
</html>