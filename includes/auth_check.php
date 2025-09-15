<?php
/**
 * Authentication Check File
 * Sport Center Management System
 * 
 * This file checks if a user is logged in and has the required permissions
 * to access a page. It should be included at the top of any page that requires
 * authentication.
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Define required roles for different sections
$requiredRoles = [
    'dashboard.php' => ['student', 'manager'],
    'items/manage.php' => ['manager'],
    'items/add.php' => ['manager'],
    'items/edit.php' => ['manager'],
    'items/view.php' => ['student', 'manager'],
    'transactions/borrow.php' => ['student', 'manager'],
    'transactions/return.php' => ['manager'],
    'transactions/history.php' => ['student', 'manager'],
    'reports/inventory.php' => ['manager'],
    'reports/usage.php' => ['manager'],
    'reports/quality.php' => ['manager'],
    'admin/users.php' => ['manager'],
    'admin/settings.php' => ['manager']
];

// Get current page
$currentPage = basename($_SERVER['PHP_SELF']);
$currentDir = basename(dirname($_SERVER['PHP_SELF']));
$fullPath = $currentDir === 'pages' ? $currentPage : $currentDir . '/' . $currentPage;

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    // Store the requested URL for redirecting after login
    $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
    
    // Set error message
    $_SESSION['error_message'] = "Please log in to access this page.";
    
    // Redirect to login page
    header("Location: login.php");
    exit();
}

// Check if user account is still active (if implemented in database)
// This would require a database check - here's a placeholder implementation
function isUserActive($userId) {
    // In a real implementation, you would check the database
    // For now, we'll assume all users are active
    return true;
}

if (!isUserActive($_SESSION['user_id'])) {
    // Destroy session and redirect if account is not active
    session_unset();
    session_destroy();
    
    $_SESSION['error_message'] = "Your account has been deactivated. Please contact the administrator.";
    header("Location: login.php");
    exit();
}

// Check if user has the required role for the current page
if (isset($requiredRoles[$fullPath])) {
    $allowedRoles = $requiredRoles[$fullPath];
    
    if (!in_array($_SESSION['role'], $allowedRoles)) {
        // User doesn't have required role
        $_SESSION['error_message'] = "You don't have permission to access this page.";
        
        // Redirect to appropriate page based on user role
        if ($_SESSION['role'] === 'manager') {
            header("Location: dashboard.php");
        } else {
            header("Location: ../index.php");
        }
        exit();
    }
}

// Check for session timeout (15 minutes of inactivity)
$sessionTimeout = 15 * 60; // 15 minutes in seconds

if (isset($_SESSION['last_activity'])) {
    $sessionDuration = time() - $_SESSION['last_activity'];
    
    if ($sessionDuration > $sessionTimeout) {
        // Session has expired
        session_unset();
        session_destroy();
        
        $_SESSION['error_message'] = "Your session has expired. Please log in again.";
        header("Location: login.php");
        exit();
    }
}

// Update last activity time
$_SESSION['last_activity'] = time();

// Check for IP address change (basic security measure)
if (isset($_SESSION['ip_address']) && $_SESSION['ip_address'] !== $_SERVER['REMOTE_ADDR']) {
    // IP address has changed - possible session hijacking
    session_unset();
    session_destroy();
    
    $_SESSION['error_message'] = "Security alert: Session validation failed. Please log in again.";
    header("Location: login.php");
    exit();
} else {
    // Store IP address if not already set
    $_SESSION['ip_address'] = $_SERVER['REMOTE_ADDR'];
}

// Check for user agent change (additional security measure)
if (isset($_SESSION['user_agent']) && $_SESSION['user_agent'] !== $_SERVER['HTTP_USER_AGENT']) {
    // User agent has changed - possible session hijacking
    session_unset();
    session_destroy();
    
    $_SESSION['error_message'] = "Security alert: Session validation failed. Please log in again.";
    header("Location: login.php");
    exit();
} else {
    // Store user agent if not already set
    $_SESSION['user_agent'] = $_SERVER['HTTP_USER_AGENT'];
}

// Function to check if current user has a specific role
function hasRole($role) {
    return isset($_SESSION['role']) && $_SESSION['role'] === $role;
}

// Function to check if current user is a manager
function isManager() {
    return hasRole('manager');
}

// Function to check if current user is a student
function isStudent() {
    return hasRole('student');
}

// Function to get current user ID
function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null;
}

// Function to get current username
function getCurrentUsername() {
    return $_SESSION['username'] ?? null;
}

// Function to get current user's full name
function getCurrentUserFullName() {
    return $_SESSION['full_name'] ?? null;
}

// Function to require a specific role
function requireRole($role) {
    if (!isset($_SESSION['role']) || $_SESSION['role'] !== $role) {
        $_SESSION['error_message'] = "You don't have permission to access this resource.";
        
        if (isset($_SESSION['role'])) {
            header("Location: dashboard.php");
        } else {
            header("Location: login.php");
        }
        exit();
    }
}

// Function to require manager role
function requireManager() {
    requireRole('manager');
}

// Function to require student role
function requireStudent() {
    requireRole('student');
}

// Function to check if user can borrow items
function canBorrowItems() {
    // In a real implementation, you might check if the user has any borrowing restrictions
    // For now, we'll assume all active students and managers can borrow
    return isset($_SESSION['role']) && in_array($_SESSION['role'], ['student', 'manager']);
}

// Function to check if user has exceeded borrowing limits
function hasExceededBorrowingLimit($userId) {
    // This would require database implementation
    // For now, return false (not exceeded)
    return false;
}

// Function to log user activity (for auditing)
function logUserActivity($activity, $details = '') {
    // This would be implemented to write to a database log table
    // For now, we'll just error_log it
    $userId = getCurrentUserId();
    $username = getCurrentUsername();
    $timestamp = date('Y-m-d H:i:s');
    $ipAddress = $_SERVER['REMOTE_ADDR'];
    
    $logMessage = "[$timestamp] User $username (ID: $userId, IP: $ipAddress) - $activity";
    if (!empty($details)) {
        $logMessage .= " - Details: $details";
    }
    
    error_log($logMessage);
}

// Log page access
logUserActivity("Accessed page: " . $fullPath);
?>