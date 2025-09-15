<?php
/**
 * Header File
 * Sport Center Management System
 * 
 * This file contains the header section that will be included on all pages.
 * It handles session management, user authentication, and provides navigation.
 */

// Start session if not already started
//if (session_status() === PHP_SESSION_NONE) {
//    session_start();
//}

// Check if user is logged in
$isLoggedIn = isset($_SESSION['user_id']);
$userRole = $isLoggedIn ? $_SESSION['role'] : 'guest';
$username = $isLoggedIn ? $_SESSION['username'] : 'Guest';

// Define navigation items based on user role
$navItems = [
    'guest' => [
        ['title' => 'Home', 'url' => '../index.php'],
        ['title' => 'Login', 'url' => 'login.php'],
    ],
    'student' => [
        ['title' => 'Dashboard', 'url' => 'dashboard.php'],
        ['title' => 'Browse Items', 'url' => 'items/view.php'],
        ['title' => 'My Borrowings', 'url' => 'transactions/history.php'],
        ['title' => 'Logout', 'url' => '../logout.php'],
    ],
    'manager' => [
        ['title' => 'Dashboard', 'url' => 'dashboard.php'],
        ['title' => 'Manage Items', 'url' => 'items/manage.php'],
        ['title' => 'Transactions', 'url' => 'transactions/history.php'],
        ['title' => 'Reports', 'url' => 'reports/inventory.php'],
        ['title' => 'Admin', 'url' => '../admin/users.php'],
        ['title' => 'Logout', 'url' => '../logout.php'],
    ]
];

// Get current page for active navigation highlighting
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? $pageTitle . ' - ' : ''; ?>Sport Center Management System</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../assets/css/style.css">
    
    <!-- DataTables CSS (for tables) -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.5/css/dataTables.bootstrap5.min.css">
    
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
</head>
<body>
    <!-- Header Navigation -->
    <header>
        <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
            <div class="container">
                <a class="navbar-brand" href="../index.php">
                    <i class="fas fa-volleyball-ball me-2"></i>
                    <strong>Sport Center Management</strong>
                </a>
                
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" 
                        aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                    <span class="navbar-toggler-icon"></span>
                </button>
                
                <div class="collapse navbar-collapse" id="navbarNav">
                    <ul class="navbar-nav me-auto">
                        <?php foreach ($navItems[$userRole] as $item): ?>
                            <li class="nav-item">
                                <a class="nav-link <?php echo ($currentPage === $item['url']) ? 'active' : ''; ?>" 
                                   href="<?php echo $item['url']; ?>">
                                    <?php echo $item['title']; ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    
                    <ul class="navbar-nav ms-auto">
                        <?php if ($isLoggedIn): ?>
                            <li class="nav-item dropdown">
                                <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" 
                                   data-bs-toggle="dropdown" aria-expanded="false">
                                    <i class="fas fa-user-circle me-1"></i>
                                    <?php echo htmlspecialchars($_SESSION['full_name'] ?? $username); ?>
                                    <span class="badge bg-<?php echo $userRole === 'manager' ? 'warning' : 'info'; ?>">
                                        <?php echo ucfirst($userRole); ?>
                                    </span>
                                </a>
                                <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="navbarDropdown">
                                    <li><a class="dropdown-item" href="profile.php">
                                        <i class="fas fa-user me-2"></i>My Profile
                                    </a></li>
                                    <li><hr class="dropdown-divider"></li>
                                    <li><a class="dropdown-item" href="../logout.php">
                                        <i class="fas fa-sign-out-alt me-2"></i>Logout
                                    </a></li>
                                </ul>
                            </li>
                        <?php else: ?>
                            <li class="nav-item">
                                <a class="nav-link" href="login.php">
                                    <i class="fas fa-sign-in-alt me-1"></i>Login
                                </a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
        </nav>
    </header>

    <!-- Main Content Container -->
    <main class="container my-4">
        <!-- Page Title and Breadcrumbs -->
        <div class="row mb-4">
            <div class="col-md-12">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="../index.php">Home</a></li>
                        <?php if (isset($pageTitle) && $currentPage !== 'index.php'): ?>
                            <li class="breadcrumb-item active" aria-current="page"><?php echo $pageTitle; ?></li>
                        <?php endif; ?>
                    </ol>
                </nav>
                
                <?php if (isset($pageTitle)): ?>
                    <h2 class="page-title">
                        <?php if (isset($pageIcon)): ?>
                            <i class="<?php echo $pageIcon; ?> me-2"></i>
                        <?php endif; ?>
                        <?php echo $pageTitle; ?>
                    </h2>
                <?php endif; ?>
                
                <?php if (isset($pageDescription)): ?>
                    <p class="text-muted"><?php echo $pageDescription; ?></p>
                <?php endif; ?>
            </div>
        </div>

        <!-- System Messages/Alerts -->
        <div class="row">
            <div class="col-md-12">
                <?php if (isset($_SESSION['success_message'])): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-2"></i>
                        <?php echo $_SESSION['success_message']; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                    <?php unset($_SESSION['success_message']); ?>
                <?php endif; ?>
                
                <?php if (isset($_SESSION['error_message'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-circle me-2"></i>
                        <?php echo $_SESSION['error_message']; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                    <?php unset($_SESSION['error_message']); ?>
                <?php endif; ?>
                
                <?php if (isset($_SESSION['warning_message'])): ?>
                    <div class="alert alert-warning alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <?php echo $_SESSION['warning_message']; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                    <?php unset($_SESSION['warning_message']); ?>
                <?php endif; ?>
                
                <?php if (isset($_SESSION['info_message'])): ?>
                    <div class="alert alert-info alert-dismissible fade show" role="alert">
                        <i class="fas fa-info-circle me-2"></i>
                        <?php echo $_SESSION['info_message']; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                    <?php unset($_SESSION['info_message']); ?>
                <?php endif; ?>
            </div>
        </div>