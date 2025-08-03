<?php
require_once '../config/database.php';
require_once '../config/session.php';

requireLogin();

$database = new Database();
$conn = $database->getConnection();

$current_user = getCurrentUser();
$error = '';
$success = '';

// Handle profile update
if ($_POST) {
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $student_id = trim($_POST['student_id']);
    $contact_number = trim($_POST['contact_number']);
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Validation
    if (empty($full_name) || empty($email)) {
        $error = 'Please fill in all required fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        // Check if email is already used by another user
        $email_check_query = "SELECT id FROM users WHERE email = ? AND id != ?";
        $email_check_stmt = $conn->prepare($email_check_query);
        $email_check_stmt->execute([$email, $current_user['id']]);
        
        if ($email_check_stmt->fetch()) {
            $error = 'Email address is already in use by another account.';
        } else {
            // Update basic info
            $update_query = "UPDATE users SET full_name = ?, email = ?, student_id = ?, contact_number = ? WHERE id = ?";
            $update_stmt = $conn->prepare($update_query);
            
            if ($update_stmt->execute([$full_name, $email, $student_id, $contact_number, $current_user['id']])) {
                // Update session data
                $_SESSION['full_name'] = $full_name;
                $_SESSION['email'] = $email;
                
                // Handle password change
                if (!empty($new_password)) {
                    if (empty($current_password)) {
                        $error = 'Please enter your current password to change it.';
                    } elseif ($new_password !== $confirm_password) {
                        $error = 'New passwords do not match.';
                    } elseif (strlen($new_password) < 6) {
                        $error = 'New password must be at least 6 characters long.';
                    } else {
                        // Verify current password
                        $pwd_check_query = "SELECT password FROM users WHERE id = ?";
                        $pwd_check_stmt = $conn->prepare($pwd_check_query);
                        $pwd_check_stmt->execute([$current_user['id']]);
                        $user_data = $pwd_check_stmt->fetch(PDO::FETCH_ASSOC);
                        
                        if (!password_verify($current_password, $user_data['password'])) {
                            $error = 'Current password is incorrect.';
                        } else {
                            // Update password
                            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                            $pwd_update_query = "UPDATE users SET password = ? WHERE id = ?";
                            $pwd_update_stmt = $conn->prepare($pwd_update_query);
                            
                            if ($pwd_update_stmt->execute([$hashed_password, $current_user['id']])) {
                                $success = 'Profile and password updated successfully!';
                            } else {
                                $error = 'Failed to update password.';
                            }
                        }
                    }
                } else {
                    $success = 'Profile updated successfully!';
                }
            } else {
                $error = 'Failed to update profile. Please try again.';
            }
        }
    }
}

// Get current user data
$user_query = "SELECT * FROM users WHERE id = ?";
$user_stmt = $conn->prepare($user_query);
$user_stmt->execute([$current_user['id']]);
$user_data = $user_stmt->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - LNHS Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(180deg, #667eea 0%, #764ba2 100%);
        }
        .profile-avatar {
            width: 120px;
            height: 120px;
            background: linear-gradient(45deg, #667eea, #764ba2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 48px;
            margin: 0 auto 20px;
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
                            <a href="history.php" class="nav-link text-white">
                                <i class="fas fa-history me-2"></i>Request History
                            </a>
                        </li>
                        <li>
                            <a href="profile.php" class="nav-link text-white active">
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
                            <h2><i class="fas fa-user me-2"></i>Profile Settings</h2>
                            <p class="text-muted mb-0">Manage your account information</p>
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
                    
                    <div class="row">
                        <!-- Profile Overview -->
                        <div class="col-lg-4 mb-4">
                            <div class="card">
                                <div class="card-body text-center">
                                    <div class="profile-avatar">
                                        <i class="fas fa-user"></i>
                                    </div>
                                    <h5><?php echo htmlspecialchars($user_data['full_name']); ?></h5>
                                    <p class="text-muted"><?php echo htmlspecialchars($user_data['email']); ?></p>
                                    <span class="badge bg-primary"><?php echo ucfirst($user_data['user_type']); ?></span>
                                    
                                    <hr>
                                    
                                    <div class="text-start">
                                        <p class="mb-2"><strong>Username:</strong> <?php echo htmlspecialchars($user_data['username']); ?></p>
                                        <?php if ($user_data['student_id']): ?>
                                        <p class="mb-2"><strong>Student ID:</strong> <?php echo htmlspecialchars($user_data['student_id']); ?></p>
                                        <?php endif; ?>
                                        <?php if ($user_data['contact_number']): ?>
                                        <p class="mb-2"><strong>Contact:</strong> <?php echo htmlspecialchars($user_data['contact_number']); ?></p>
                                        <?php endif; ?>
                                        <p class="mb-0"><strong>Member Since:</strong> <?php echo date('F Y', strtotime($user_data['created_at'])); ?></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Profile Form -->
                        <div class="col-lg-8">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="card-title mb-0">
                                        <i class="fas fa-edit me-2"></i>Edit Profile
                                    </h5>
                                </div>
                                <div class="card-body">
                                    <form method="POST">
                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <label for="full_name" class="form-label">
                                                    <i class="fas fa-id-card me-2"></i>Full Name *
                                                </label>
                                                <input type="text" class="form-control" id="full_name" name="full_name" 
                                                       value="<?php echo htmlspecialchars($user_data['full_name']); ?>" required>
                                            </div>
                                            
                                            <div class="col-md-6 mb-3">
                                                <label for="email" class="form-label">
                                                    <i class="fas fa-envelope me-2"></i>Email Address *
                                                </label>
                                                <input type="email" class="form-control" id="email" name="email" 
                                                       value="<?php echo htmlspecialchars($user_data['email']); ?>" required>
                                            </div>
                                        </div>
                                        
                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <label for="student_id" class="form-label">
                                                    <i class="fas fa-id-badge me-2"></i>Student ID
                                                </label>
                                                <input type="text" class="form-control" id="student_id" name="student_id" 
                                                       value="<?php echo htmlspecialchars($user_data['student_id'] ?? ''); ?>">
                                            </div>
                                            
                                            <div class="col-md-6 mb-3">
                                                <label for="contact_number" class="form-label">
                                                    <i class="fas fa-phone me-2"></i>Contact Number
                                                </label>
                                                <input type="text" class="form-control" id="contact_number" name="contact_number" 
                                                       value="<?php echo htmlspecialchars($user_data['contact_number'] ?? ''); ?>">
                                            </div>
                                        </div>
                                        
                                        <hr>
                                        
                                        <h6><i class="fas fa-lock me-2"></i>Change Password (Optional)</h6>
                                        <p class="text-muted small">Leave blank to keep current password</p>
                                        
                                        <div class="row">
                                            <div class="col-md-4 mb-3">
                                                <label for="current_password" class="form-label">Current Password</label>
                                                <input type="password" class="form-control" id="current_password" name="current_password">
                                            </div>
                                            
                                            <div class="col-md-4 mb-3">
                                                <label for="new_password" class="form-label">New Password</label>
                                                <input type="password" class="form-control" id="new_password" name="new_password">
                                                <small class="text-muted">Minimum 6 characters</small>
                                            </div>
                                            
                                            <div class="col-md-4 mb-3">
                                                <label for="confirm_password" class="form-label">Confirm New Password</label>
                                                <input type="password" class="form-control" id="confirm_password" name="confirm_password">
                                            </div>
                                        </div>
                                        
                                        <div class="d-grid">
                                            <button type="submit" class="btn btn-primary">
                                                <i class="fas fa-save me-2"></i>Update Profile
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Password confirmation validation
        document.getElementById('confirm_password').addEventListener('input', function() {
            const newPassword = document.getElementById('new_password').value;
            const confirmPassword = this.value;
            
            if (newPassword && confirmPassword) {
                if (newPassword !== confirmPassword) {
                    this.setCustomValidity('Passwords do not match');
                } else {
                    this.setCustomValidity('');
                }
            }
        });
        
        // Require current password if new password is entered
        document.getElementById('new_password').addEventListener('input', function() {
            const currentPassword = document.getElementById('current_password');
            const confirmPassword = document.getElementById('confirm_password');
            
            if (this.value) {
                currentPassword.required = true;
                confirmPassword.required = true;
            } else {
                currentPassword.required = false;
                confirmPassword.required = false;
            }
        });
    </script>
</body>
</html>