<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in and is not admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] === 'admin') {
    header('Location: ../index.php');
    exit();
}

if (!isset($_GET['id'])) {
    header('Location: dashboard.php');
    exit();
}

$pdo = getDBConnection();

try {
    $sql = "SELECT dr.*, u.full_name, u.email, u.student_id, u.graduation_year, u.contact_number, u.address, u.user_type,
                   dt.name as document_name, dt.description, dt.processing_fee, dt.processing_days
            FROM document_requests dr 
            JOIN users u ON dr.user_id = u.id 
            JOIN document_types dt ON dr.document_type_id = dt.id 
            WHERE dr.id = ? AND dr.user_id = ? AND dr.status = 'completed'";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$_GET['id'], $_SESSION['user_id']]);
    $request = $stmt->fetch();
    
    if (!$request) {
        header('Location: dashboard.php');
        exit();
    }
} catch (PDOException $e) {
    header('Location: dashboard.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($request['document_name']); ?> - Download</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        @media print {
            .no-print { display: none !important; }
            body { margin: 0; padding: 20px; }
            .document-container { box-shadow: none; border: none; }
        }
        
        body {
            background: #f8f9fa;
            font-family: 'Times New Roman', serif;
        }
        
        .document-container {
            background: white;
            max-width: 800px;
            margin: 20px auto;
            padding: 40px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            border-radius: 10px;
        }
        
        .school-header {
            text-align: center;
            border-bottom: 3px solid #333;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }
        
        .school-logo {
            width: 80px;
            height: 80px;
            background: #333;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 2rem;
            margin-bottom: 15px;
        }
        
        .document-title {
            font-size: 2rem;
            font-weight: bold;
            margin: 20px 0;
            text-align: center;
            color: #333;
        }
        
        .document-content {
            line-height: 1.8;
            font-size: 1.1rem;
        }
        
        .signature-section {
            margin-top: 50px;
            display: flex;
            justify-content: space-between;
        }
        
        .signature-box {
            text-align: center;
            flex: 1;
            margin: 0 20px;
        }
        
        .signature-line {
            border-top: 2px solid #333;
            margin-top: 50px;
            padding-top: 10px;
        }
        
        .document-footer {
            margin-top: 40px;
            text-align: center;
            font-size: 0.9rem;
            color: #666;
        }
        
        .action-buttons {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 1000;
        }
    </style>
</head>
<body>
    <div class="no-print action-buttons">
        <button onclick="window.print()" class="btn btn-primary">
            <i class="fas fa-print"></i> Print Document
        </button>
        <a href="dashboard.php" class="btn btn-secondary ms-2">
            <i class="fas fa-arrow-left"></i> Back to Dashboard
        </a>
    </div>
    
    <div class="document-container">
        <!-- School Header -->
        <div class="school-header">
            <div class="school-logo">
                <i class="fas fa-graduation-cap"></i>
            </div>
            <h2>LAGUNA NATIONAL HIGH SCHOOL</h2>
            <p>Republic of the Philippines<br>
            Department of Education<br>
            Region IV-A CALABARZON<br>
            Division of Laguna</p>
        </div>
        
        <!-- Document Title -->
        <div class="document-title">
            <?php echo strtoupper(htmlspecialchars($request['document_name'])); ?>
        </div>
        
        <!-- Document Content -->
        <div class="document-content">
            <p style="text-align: justify; text-indent: 50px;">
                TO WHOM IT MAY CONCERN:
            </p>
            
            <p style="text-align: justify; text-indent: 50px;">
                This is to certify that <strong><?php echo strtoupper(htmlspecialchars($request['full_name'])); ?></strong>
                <?php if ($request['student_id']): ?>
                    with Student ID Number <strong><?php echo htmlspecialchars($request['student_id']); ?></strong>
                <?php endif; ?>
                <?php if ($request['user_type'] === 'student'): ?>
                    is a bonafide student of Laguna National High School.
                <?php elseif ($request['user_type'] === 'alumni'): ?>
                    is a graduate of Laguna National High School, Class of <?php echo $request['graduation_year']; ?>.
                <?php endif; ?>
            </p>
            
            <p style="text-align: justify; text-indent: 50px;">
                This <?php echo strtolower(htmlspecialchars($request['document_name'])); ?> is being issued upon the request of the above-named person for 
                <strong><?php echo htmlspecialchars($request['purpose']); ?></strong>.
            </p>
            
            <p style="text-align: justify; text-indent: 50px;">
                This certification is valid for one (1) year from the date of issuance.
            </p>
            
            <p style="text-align: justify; text-indent: 50px;">
                Issued this <strong><?php echo date('jS'); ?></strong> day of <strong><?php echo date('F Y'); ?></strong> at Laguna National High School, Laguna, Philippines.
            </p>
        </div>
        
        <!-- Signature Section -->
        <div class="signature-section">
            <div class="signature-box">
                <div class="signature-line"></div>
                <strong>School Principal</strong><br>
                <small>Noted by:</small>
            </div>
            
            <div class="signature-box">
                <div class="signature-line"></div>
                <strong>Registrar</strong><br>
                <small>Prepared by:</small>
            </div>
        </div>
        
        <!-- Document Footer -->
        <div class="document-footer">
            <p>
                <strong>Document Reference:</strong> <?php echo strtoupper($request['document_name']); ?>-<?php echo $request['id']; ?><br>
                <strong>Date Issued:</strong> <?php echo date('F d, Y'); ?><br>
                <strong>Processing Fee:</strong> ₱<?php echo number_format($request['processing_fee'], 2); ?><br>
                <strong>Quantity:</strong> <?php echo $request['quantity']; ?> copy/copies
            </p>
            
            <div style="margin-top: 20px; padding: 15px; background: #f8f9fa; border-radius: 5px;">
                <small>
                    <strong>Important Notes:</strong><br>
                    • This document is computer-generated and does not require a wet signature.<br>
                    • For verification, please contact the school registrar.<br>
                    • This document is valid for one (1) year from the date of issuance.<br>
                    • Keep this document in a safe place as replacement may incur additional fees.
                </small>
            </div>
        </div>
    </div>
    
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/js/all.min.js"></script>
</body>
</html>