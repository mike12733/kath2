<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in and is not admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] === 'admin') {
    header('Location: ../index.php');
    exit();
}

$pdo = getDBConnection();

// Mark notification as read
if (isset($_POST['mark_read']) && isset($_POST['notification_id'])) {
    $sql = "UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$_POST['notification_id'], $_SESSION['user_id']]);
}

// Mark all notifications as read
if (isset($_POST['mark_all_read'])) {
    $sql = "UPDATE notifications SET is_read = 1 WHERE user_id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$_SESSION['user_id']]);
}

// Get user's notifications
$sql = "SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute([$_SESSION['user_id']]);
$notifications = $stmt->fetchAll();

// Count unread notifications
$unread_count = count(array_filter($notifications, function($n) { return !$n['is_read']; }));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications - LNHS Documents Request Portal</title>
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
        .notification-item {
            border-left: 4px solid #007bff;
            background: white;
            margin-bottom: 10px;
            border-radius: 8px;
            transition: all 0.3s ease;
        }
        .notification-item:hover {
            transform: translateX(5px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }
        .notification-item.unread {
            border-left-color: #dc3545;
            background: #fff5f5;
        }
        .notification-item.unread:hover {
            background: #ffe6e6;
        }
        .notification-time {
            font-size: 0.8rem;
            color: #6c757d;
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
                        <a class="nav-link" href="dashboard.php">
                            <i class="fas fa-tachometer-alt me-2"></i> Dashboard
                        </a>
                        <a class="nav-link" href="request_document.php">
                            <i class="fas fa-plus-circle me-2"></i> New Request
                        </a>
                        <a class="nav-link" href="my_requests.php">
                            <i class="fas fa-list me-2"></i> My Requests
                        </a>
                        <a class="nav-link active" href="notifications.php">
                            <i class="fas fa-bell me-2"></i> Notifications
                            <?php if ($unread_count > 0): ?>
                                <span class="notification-badge"><?php echo $unread_count; ?></span>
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
                        <h2><i class="fas fa-bell"></i> Notifications</h2>
                        <?php if ($unread_count > 0): ?>
                            <form method="POST" style="display: inline;">
                                <button type="submit" name="mark_all_read" class="btn btn-secondary">
                                    <i class="fas fa-check-double"></i> Mark All as Read
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Notifications List -->
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">
                                <i class="fas fa-list"></i> All Notifications 
                                <span class="badge bg-primary"><?php echo count($notifications); ?> total</span>
                                <?php if ($unread_count > 0): ?>
                                    <span class="badge bg-danger"><?php echo $unread_count; ?> unread</span>
                                <?php endif; ?>
                            </h5>
                        </div>
                        <div class="card-body">
                            <?php if (empty($notifications)): ?>
                                <div class="text-center text-muted py-5">
                                    <i class="fas fa-bell-slash fa-3x mb-3"></i>
                                    <h5>No notifications</h5>
                                    <p>You don't have any notifications yet.</p>
                                </div>
                            <?php else: ?>
                                <div class="notifications-list">
                                    <?php foreach ($notifications as $notification): ?>
                                        <div class="notification-item p-3 <?php echo !$notification['is_read'] ? 'unread' : ''; ?>">
                                            <div class="d-flex justify-content-between align-items-start">
                                                <div class="flex-grow-1">
                                                    <h6 class="mb-1">
                                                        <?php if (!$notification['is_read']): ?>
                                                            <i class="fas fa-circle text-danger me-2" style="font-size: 0.5rem;"></i>
                                                        <?php endif; ?>
                                                        <?php echo htmlspecialchars($notification['title']); ?>
                                                    </h6>
                                                    <p class="mb-2"><?php echo nl2br(htmlspecialchars($notification['message'])); ?></p>
                                                    <div class="notification-time">
                                                        <i class="fas fa-clock"></i> 
                                                        <?php echo date('F d, Y g:i A', strtotime($notification['created_at'])); ?>
                                                    </div>
                                                </div>
                                                <?php if (!$notification['is_read']): ?>
                                                    <form method="POST" class="ms-3">
                                                        <input type="hidden" name="notification_id" value="<?php echo $notification['id']; ?>">
                                                        <button type="submit" name="mark_read" class="btn btn-sm btn-outline-primary">
                                                            <i class="fas fa-check"></i> Mark Read
                                                        </button>
                                                    </form>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>