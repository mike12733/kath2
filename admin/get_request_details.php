<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    http_response_code(403);
    exit('Unauthorized');
}

if (!isset($_GET['id'])) {
    http_response_code(400);
    exit('Request ID required');
}

$pdo = getDBConnection();

try {
    $sql = "SELECT dr.*, u.full_name, u.email, u.student_id, u.graduation_year, u.contact_number, u.address, u.user_type,
                   dt.name as document_name, dt.description, dt.processing_fee, dt.processing_days
            FROM document_requests dr 
            JOIN users u ON dr.user_id = u.id 
            JOIN document_types dt ON dr.document_type_id = dt.id 
            WHERE dr.id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$_GET['id']]);
    $request = $stmt->fetch();
    
    if (!$request) {
        http_response_code(404);
        exit('Request not found');
    }
} catch (PDOException $e) {
    http_response_code(500);
    exit('Database error');
}
?>

<div class="row">
    <div class="col-md-6">
        <h6 class="text-primary">Requester Information</h6>
        <table class="table table-sm">
            <tr>
                <td><strong>Name:</strong></td>
                <td><?php echo htmlspecialchars($request['full_name']); ?></td>
            </tr>
            <tr>
                <td><strong>Email:</strong></td>
                <td><?php echo htmlspecialchars($request['email']); ?></td>
            </tr>
            <tr>
                <td><strong>Type:</strong></td>
                <td><?php echo ucfirst($request['user_type']); ?></td>
            </tr>
            <?php if ($request['student_id']): ?>
            <tr>
                <td><strong>Student ID:</strong></td>
                <td><?php echo htmlspecialchars($request['student_id']); ?></td>
            </tr>
            <?php endif; ?>
            <?php if ($request['graduation_year']): ?>
            <tr>
                <td><strong>Graduation Year:</strong></td>
                <td><?php echo $request['graduation_year']; ?></td>
            </tr>
            <?php endif; ?>
            <?php if ($request['contact_number']): ?>
            <tr>
                <td><strong>Contact:</strong></td>
                <td><?php echo htmlspecialchars($request['contact_number']); ?></td>
            </tr>
            <?php endif; ?>
            <?php if ($request['address']): ?>
            <tr>
                <td><strong>Address:</strong></td>
                <td><?php echo htmlspecialchars($request['address']); ?></td>
            </tr>
            <?php endif; ?>
        </table>
    </div>
    
    <div class="col-md-6">
        <h6 class="text-primary">Document Information</h6>
        <table class="table table-sm">
            <tr>
                <td><strong>Document:</strong></td>
                <td><?php echo htmlspecialchars($request['document_name']); ?></td>
            </tr>
            <tr>
                <td><strong>Description:</strong></td>
                <td><?php echo htmlspecialchars($request['description']); ?></td>
            </tr>
            <tr>
                <td><strong>Processing Fee:</strong></td>
                <td>₱<?php echo number_format($request['processing_fee'], 2); ?></td>
            </tr>
            <tr>
                <td><strong>Processing Days:</strong></td>
                <td><?php echo $request['processing_days']; ?> days</td>
            </tr>
            <tr>
                <td><strong>Quantity:</strong></td>
                <td><?php echo $request['quantity']; ?></td>
            </tr>
            <tr>
                <td><strong>Purpose:</strong></td>
                <td><?php echo htmlspecialchars($request['purpose']); ?></td>
            </tr>
        </table>
    </div>
</div>

<hr>

<div class="row">
    <div class="col-md-6">
        <h6 class="text-primary">Request Timeline</h6>
        <table class="table table-sm">
            <tr>
                <td><strong>Request Date:</strong></td>
                <td><?php echo date('F d, Y g:i A', strtotime($request['request_date'])); ?></td>
            </tr>
            <?php if ($request['processed_date']): ?>
            <tr>
                <td><strong>Processed Date:</strong></td>
                <td><?php echo date('F d, Y g:i A', strtotime($request['processed_date'])); ?></td>
            </tr>
            <?php endif; ?>
            <?php if ($request['completed_date']): ?>
            <tr>
                <td><strong>Completed Date:</strong></td>
                <td><?php echo date('F d, Y g:i A', strtotime($request['completed_date'])); ?></td>
            </tr>
            <?php endif; ?>
        </table>
    </div>
    
    <div class="col-md-6">
        <h6 class="text-primary">Status Information</h6>
        <table class="table table-sm">
            <tr>
                <td><strong>Current Status:</strong></td>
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
                    <span class="badge <?php echo $status_class; ?>">
                        <?php echo ucfirst($request['status']); ?>
                    </span>
                </td>
            </tr>
            <?php if ($request['admin_notes']): ?>
            <tr>
                <td><strong>Admin Notes:</strong></td>
                <td><?php echo nl2br(htmlspecialchars($request['admin_notes'])); ?></td>
            </tr>
            <?php endif; ?>
        </table>
    </div>
</div>

<?php if ($request['status'] === 'completed'): ?>
<div class="mt-3">
    <div class="alert alert-success">
        <i class="fas fa-check-circle"></i> This document has been completed and is ready for pickup or download.
    </div>
</div>
<?php endif; ?>