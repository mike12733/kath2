<?php
require_once '../config/database.php';
require_once '../config/session.php';

requireLogin();

$database = new Database();
$conn = $database->getConnection();

// Get request ID
$request_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$request_id) {
    die('Invalid request ID');
}

// Get request details
$query = "SELECT dr.*, u.full_name, u.email, u.user_type, u.student_id, dt.name as document_name
          FROM document_requests dr
          JOIN users u ON dr.user_id = u.id
          JOIN document_types dt ON dr.document_type_id = dt.id
          WHERE dr.id = ? AND dr.status = 'completed'";
$stmt = $conn->prepare($query);
$stmt->execute([$request_id]);
$request = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$request) {
    die('Request not found or not completed');
}

// For this implementation, we'll create a simple HTML-to-PDF using browser print
// In a production environment, you'd want to use a proper PDF library like TCPDF or FPDF

// Set headers for PDF download
header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($request['document_name']); ?> - <?php echo htmlspecialchars($request['full_name']); ?></title>
    <style>
        @media print {
            body { margin: 0; }
            .no-print { display: none; }
        }
        
        body {
            font-family: 'Times New Roman', serif;
            line-height: 1.6;
            margin: 0;
            padding: 20mm;
            background: white;
        }
        
        .document-header {
            text-align: center;
            margin-bottom: 40px;
            border-bottom: 3px solid #333;
            padding-bottom: 20px;
        }
        
        .school-logo {
            width: 80px;
            height: 80px;
            background: #6c757d;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 10px;
            color: white;
            font-size: 24px;
        }
        
        .school-name {
            font-size: 24px;
            font-weight: bold;
            margin: 10px 0;
            color: #333;
        }
        
        .school-address {
            font-size: 14px;
            color: #666;
            margin-bottom: 20px;
        }
        
        .document-title {
            font-size: 28px;
            font-weight: bold;
            text-transform: uppercase;
            margin: 30px 0;
            text-align: center;
            color: #333;
            border: 2px solid #333;
            padding: 15px;
        }
        
        .document-content {
            margin: 40px 0;
            text-align: justify;
            font-size: 16px;
            line-height: 2;
        }
        
        .student-info {
            margin: 30px 0;
            background: #f8f9fa;
            padding: 20px;
            border-left: 5px solid #007bff;
        }
        
        .signatures {
            margin-top: 60px;
            display: flex;
            justify-content: space-between;
        }
        
        .signature-block {
            text-align: center;
            min-width: 200px;
        }
        
        .signature-line {
            border-bottom: 2px solid #333;
            margin-bottom: 10px;
            height: 50px;
        }
        
        .footer {
            margin-top: 50px;
            text-align: center;
            font-size: 12px;
            color: #666;
            border-top: 1px solid #ccc;
            padding-top: 20px;
        }
        
        .document-number {
            position: absolute;
            top: 20px;
            right: 20px;
            font-size: 12px;
            color: #666;
        }
        
        .seal {
            position: absolute;
            bottom: 100px;
            right: 50px;
            width: 100px;
            height: 100px;
            border: 3px solid #007bff;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            text-align: center;
            color: #007bff;
            font-weight: bold;
        }
        
        .print-button {
            position: fixed;
            top: 20px;
            left: 20px;
            padding: 10px 20px;
            background: #007bff;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            z-index: 1000;
        }
    </style>
</head>
<body>
    <button class="print-button no-print" onclick="window.print()">Print Document</button>
    
    <div class="document-number">
        Document #<?php echo $request['id']; ?><br>
        Generated: <?php echo date('F d, Y'); ?>
    </div>
    
    <div class="document-header">
        <div class="school-logo">
            <i class="fas fa-graduation-cap" style="font-size: 24px;"></i>
        </div>
        <div class="school-name">LNHS</div>
        <div class="school-name">Lyceum of the Northern Highlands School</div>
        <div class="school-address">
            [School Address Here]<br>
            Tel: (XXX) XXX-XXXX | Email: info@lnhs.edu.ph
        </div>
    </div>
    
    <div class="document-title">
        <?php echo strtoupper(htmlspecialchars($request['document_name'])); ?>
    </div>
    
    <div class="document-content">
        <?php
        // Generate different content based on document type
        $document_name = $request['document_name'];
        $student_name = $request['full_name'];
        $current_date = date('F d, Y');
        
        if (strpos($document_name, 'Certificate') !== false) {
            echo "<p><strong>TO WHOM IT MAY CONCERN:</strong></p>";
            echo "<p>This is to certify that <strong>" . strtoupper($student_name) . "</strong>";
            
            if ($request['student_id']) {
                echo " with Student ID <strong>" . $request['student_id'] . "</strong>";
            }
            
            if (strpos($document_name, 'Good Moral Character') !== false) {
                echo " is a person of good moral character during his/her stay in this institution.";
            } elseif (strpos($document_name, 'Enrollment') !== false) {
                echo " is currently enrolled as a " . ucfirst($request['user_type']) . " in this institution for the current academic year.";
            } elseif (strpos($document_name, 'Graduation') !== false) {
                echo " has successfully completed the required curriculum and graduated from this institution.";
            } else {
                echo " is/was a " . ucfirst($request['user_type']) . " of this institution.";
            }
            
            echo "</p>";
            echo "<p>This certification is issued for <strong>" . strtolower($request['purpose']) . "</strong> purposes.</p>";
            echo "<p>Issued this <strong>" . $current_date . "</strong> at the Office of the Registrar, LNHS.</p>";
        } 
        elseif (strpos($document_name, 'Transcript') !== false) {
            echo "<p><strong>OFFICIAL TRANSCRIPT OF RECORDS</strong></p>";
            echo "<p>This document certifies the academic record of:</p>";
            echo "<p><strong>Student Name:</strong> " . strtoupper($student_name) . "</p>";
            if ($request['student_id']) {
                echo "<p><strong>Student ID:</strong> " . $request['student_id'] . "</p>";
            }
            echo "<p>The above-named student has completed the following courses with the corresponding grades:</p>";
            echo "<p><em>[Academic records would be listed here]</em></p>";
            echo "<p>This transcript is issued for <strong>" . strtolower($request['purpose']) . "</strong> purposes.</p>";
        }
        elseif (strpos($document_name, 'Diploma') !== false) {
            echo "<p style='text-align: center; font-size: 20px; margin: 40px 0;'>";
            echo "<strong>DIPLOMA</strong>";
            echo "</p>";
            echo "<p style='text-align: center; font-size: 18px;'>";
            echo "This certifies that<br><br>";
            echo "<strong style='font-size: 24px;'>" . strtoupper($student_name) . "</strong><br><br>";
            echo "having satisfactorily completed the prescribed course of study<br>";
            echo "and having fulfilled all requirements<br><br>";
            echo "is hereby awarded this<br>";
            echo "<strong>DIPLOMA</strong><br><br>";
            echo "with all the rights and privileges thereunto pertaining.";
            echo "</p>";
        }
        else {
            echo "<p><strong>TO WHOM IT MAY CONCERN:</strong></p>";
            echo "<p>This is to certify that <strong>" . strtoupper($student_name) . "</strong>";
            if ($request['student_id']) {
                echo " with Student ID <strong>" . $request['student_id'] . "</strong>";
            }
            echo " is/was a " . ucfirst($request['user_type']) . " of this institution.</p>";
            echo "<p>This document is issued for <strong>" . strtolower($request['purpose']) . "</strong> purposes.</p>";
            echo "<p>Issued this <strong>" . $current_date . "</strong>.</p>";
        }
        ?>
    </div>
    
    <div class="student-info">
        <h4>Student Information</h4>
        <p><strong>Full Name:</strong> <?php echo htmlspecialchars($request['full_name']); ?></p>
        <?php if ($request['student_id']): ?>
        <p><strong>Student ID:</strong> <?php echo htmlspecialchars($request['student_id']); ?></p>
        <?php endif; ?>
        <p><strong>Status:</strong> <?php echo ucfirst($request['user_type']); ?></p>
        <p><strong>Email:</strong> <?php echo htmlspecialchars($request['email']); ?></p>
        <p><strong>Request Date:</strong> <?php echo date('F d, Y', strtotime($request['requested_at'])); ?></p>
        <p><strong>Document Issued:</strong> <?php echo date('F d, Y'); ?></p>
    </div>
    
    <div class="signatures">
        <div class="signature-block">
            <div class="signature-line"></div>
            <strong>REGISTRAR</strong><br>
            <small>Office of the Registrar</small>
        </div>
        
        <div class="signature-block">
            <div class="signature-line"></div>
            <strong>PRINCIPAL</strong><br>
            <small>LNHS</small>
        </div>
    </div>
    
    <div class="seal">
        OFFICIAL<br>
        SEAL<br>
        LNHS
    </div>
    
    <div class="footer">
        <p>This document is computer generated and does not require signature when properly sealed.</p>
        <p>Document #<?php echo $request['id']; ?> | Generated on <?php echo date('F d, Y \a\t g:i A'); ?></p>
        <p>© <?php echo date('Y'); ?> Lyceum of the Northern Highlands School. All rights reserved.</p>
    </div>
    
    <script>
        // Auto-print when page loads (optional)
        // window.onload = function() { window.print(); }
        
        // Add Font Awesome for icons
        const link = document.createElement('link');
        link.rel = 'stylesheet';
        link.href = 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css';
        document.head.appendChild(link);
    </script>
</body>
</html>