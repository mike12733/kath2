<?php
// Session configuration
session_start();

// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

// Check if user is admin
function isAdmin() {
    return isLoggedIn() && $_SESSION['user_type'] === 'admin';
}

// Check if user is student or alumni
function isUser() {
    return isLoggedIn() && ($_SESSION['user_type'] === 'student' || $_SESSION['user_type'] === 'alumni');
}

// Redirect if not logged in
function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: login.php");
        exit();
    }
}

// Redirect if not admin
function requireAdmin() {
    if (!isAdmin()) {
        header("Location: index.php");
        exit();
    }
}

// Get current user info
function getCurrentUser() {
    if (isLoggedIn()) {
        return [
            'id' => $_SESSION['user_id'],
            'username' => $_SESSION['username'],
            'full_name' => $_SESSION['full_name'],
            'user_type' => $_SESSION['user_type'],
            'email' => $_SESSION['email']
        ];
    }
    return null;
}

// Logout function
function logout() {
    session_destroy();
    header("Location: login.php");
    exit();
}
?>