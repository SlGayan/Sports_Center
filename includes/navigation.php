<?php
/**
 * Navigation File
 * Sport Center Management System
 * 
 * This file contains the navigation menu that changes based on user role
 * and highlights the current active page.
 */

// Start session if not already started
//if (session_status() === PHP_SESSION_NONE) {
//    session_start();
//}

// Check if user is logged in
$isLoggedIn = isset($_SESSION['user_id']);
$userRole = $isLoggedIn ? $_SESSION['role'] : 'guest';
$username = $isLoggedIn ? $_SESSION['username'] : 'Guest';
$fullName = $isLoggedIn ? $_SESSION['full_name'] : '';

// Get current page for active navigation highlighting
$currentPage = basename($_SERVER['PHP_SELF']);
$currentDir = basename(dirname($_SERVER['PHP_SELF']));
$fullPath = $currentDir === 'pages' ? $currentPage : $currentDir . '/' . $currentPage;

// Define navigation items based on user role
$navItems = [
    'guest' => [
        [
            'title' => 'Home', 
            'url' => '../index.php', 
            'icon' => 'fas fa-home',
            'active' => ($currentPage === 'index.php')
        ],
        [
            'title' => 'Login', 
            'url' => 'login.php', 
            'icon' => 'fas fa-sign-in-alt',
            'active' => ($currentPage === 'login.php')
        ]
    ],
    'student' => [
        [
            'title' => 'Dashboard', 
            'url' => 'dashboard.php', 
            'icon' => 'fas fa-tachometer-alt',
            'active' => ($currentPage === 'dashboard.php')
        ],
        [
            'title' => 'Browse Items', 
            'url' => 'items/view.php', 
            'icon' => 'fas fa-basketball',
            'active' => ($fullPath === 'items/view.php')
        ],
        [
            'title' => 'My Borrowings', 
            'url' => 'transactions/history.php', 
            'icon' => 'fas fa-history',
            'active' => ($fullPath === 'transactions/history.php'),
            'badge' => 'borrowings'
        ]
    ],
    'manager' => [
        [
            'title' => 'Dashboard', 
            'url' => 'dashboard.php', 
            'icon' => 'fas fa-tachometer-alt',
            'active' => ($currentPage === 'dashboard.php')
        ],
        [
            'title' => 'Inventory', 
            'url' => '#', 
            'icon' => 'fas fa-warehouse',
            'active' => (strpos($fullPath, 'items/') === 0 && $currentPage !== 'view.php'),
            'submenu' => [
                [
                    'title' => 'Manage Items', 
                    'url' => 'items/manage.php', 
                    'icon' => 'fas fa-list',
                    'active' => ($fullPath === 'items/manage.php')
                ],
                [
                    'title' => 'Add New Item', 
                    'url' => 'items/add.php', 
                    'icon' => 'fas fa-plus-circle',
                    'active' => ($fullPath === 'items/add.php')
                ],
                [
                    'title' => 'View Inventory', 
                    'url' => 'items/view.php', 
                    'icon' => 'fas fa-eye',
                    'active' => ($fullPath === 'items/view.php')
                ]
            ]
        ],
        [
            'title' => 'Transactions', 
            'url' => '#', 
            'icon' => 'fas fa-exchange-alt',
            'active' => (strpos($fullPath, 'transactions/') === 0),
            'submenu' => [
                [
                    'title' => 'Borrow Items', 
                    'url' => 'transactions/borrow.php', 
                    'icon' => 'fas fa-hand-holding',
                    'active' => ($fullPath === 'transactions/borrow.php')
                ],
                [
                    'title' => 'Return Items', 
                    'url' => 'transactions/return.php', 
                    'icon' => 'fas fa-undo',
                    'active' => ($fullPath === 'transactions/return.php')
                ],
                [
                    'title' => 'Transaction History', 
                    'url' => 'transactions/history.php', 
                    'icon' => 'fas fa-history',
                    'active' => ($fullPath === 'transactions/history.php')
                ]
            ]
        ],
        [
            'title' => 'Reports', 
            'url' => '#', 
            'icon' => 'fas fa-chart-bar',
            'active' => (strpos($fullPath, 'reports/') === 0),
            'submenu' => [
                [
                    'title' => 'Inventory Report', 
                    'url' => 'reports/inventory.php', 
                    'icon' => 'fas fa-boxes',
                    'active' => ($fullPath === 'reports/inventory.php')
                ],
                [
                    'title' => 'Usage Report', 
                    'url' => 'reports/usage.php', 
                    'icon' => 'fas fa-chart-line',
                    'active' => ($fullPath === 'reports/usage.php')
                ],
                [
                    'title' => 'Quality Report', 
                    'url' => 'reports/quality.php', 
                    'icon' => 'fas fa-clipboard-check',
                    'active' => ($fullPath === 'reports/quality.php')
                ]
            ]
        ],
        [
            'title' => 'Admin', 
            'url' => '#', 
            'icon' => 'fas fa-cogs',
            'active' => (strpos($fullPath, 'admin/') === 0 || $currentDir === 'admin'),
            'submenu' => [
                [
                    'title' => 'User Management', 
                    'url' => '../admin/users.php', 
                    'icon' => 'fas fa-users',
                    'active' => ($currentPage === 'users.php' && $currentDir === 'admin')
                ],
                [
                    'title' => 'System Settings', 
                    'url' => '../admin/settings.php', 
                    'icon' => 'fas fa-sliders-h',
                    'active' => ($currentPage === 'settings.php' && $currentDir === 'admin')
                ]
            ]
        ]
    ]
];

// Function to get badge count (placeholder - would be implemented with real data)
function getBadgeCount($badgeType) {
    // In a real implementation, you would fetch these counts from the database
    $counts = [
        'borrowings' => 3, // Example count of current borrowings
        'pending' => 5,    // Example count of pending approvals
        'lowstock' => 2    // Example count of low stock items
    ];
    
    return $counts[$badgeType] ?? 0;
}

// Function to determine if a nav item should be active
function isNavItemActive($item, $currentPath) {
    if (isset($item['active'])) {
        return $item['active'];
    }
    
    if (isset($item['url']) && $item['url'] === $currentPath) {
        return true;
    }
    
    if (isset($item['submenu'])) {
        foreach ($item['submenu'] as $subItem) {
            if (isNavItemActive($subItem, $currentPath)) {
                return true;
            }
        }
    }
    
    return false;
}
?>

<!-- Navigation Sidebar -->
<nav id="sidebar" class="sidebar">
    <div class="sidebar-header">
        <a href="../index.php" class="sidebar-brand">
            <i class="fas fa-volleyball-ball"></i>
            <span>Sport Center</span>
        </a>
        <button type="button" id="sidebarCollapse" class="btn btn-sm btn-secondary">
            <i class="fas fa-bars"></i>
        </button>
    </div>

    <div class="sidebar-content">
        <?php if ($isLoggedIn): ?>
        <div class="user-info">
            <div class="user-avatar">
                <i class="fas fa-user-circle"></i>
            </div>
            <div class="user-details">
                <div class="user-name"><?php echo htmlspecialchars($fullName); ?></div>
                <div class="user-role badge bg-<?php echo $userRole === 'manager' ? 'warning' : 'info'; ?>">
                    <?php echo ucfirst($userRole); ?>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <ul class="sidebar-nav">
            <?php foreach ($navItems[$userRole] as $item): ?>
                <?php $isActive = isNavItemActive($item, $fullPath); ?>
                <li class="sidebar-item <?php echo $isActive ? 'active' : ''; ?> <?php echo isset($item['submenu']) ? 'has-submenu' : ''; ?>">
                    <a href="<?php echo isset($item['submenu']) ? '#' : $item['url']; ?>" class="sidebar-link">
                        <i class="<?php echo $item['icon']; ?>"></i>
                        <span><?php echo $item['title']; ?></span>
                        <?php if (isset($item['badge'])): ?>
                            <span class="badge bg-danger float-end"><?php echo getBadgeCount($item['badge']); ?></span>
                        <?php endif; ?>
                        <?php if (isset($item['submenu'])): ?>
                            <i class="fas fa-chevron-down dropdown-icon"></i>
                        <?php endif; ?>
                    </a>
                    
                    <?php if (isset($item['submenu'])): ?>
                        <ul class="sidebar-submenu">
                            <?php foreach ($item['submenu'] as $subItem): ?>
                                <?php $isSubActive = isNavItemActive($subItem, $fullPath); ?>
                                <li class="sidebar-subitem <?php echo $isSubActive ? 'active' : ''; ?>">
                                    <a href="<?php echo $subItem['url']; ?>" class="sidebar-sublink">
                                        <i class="<?php echo $subItem['icon']; ?>"></i>
                                        <span><?php echo $subItem['title']; ?></span>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>

    <div class="sidebar-footer">
        <?php if ($isLoggedIn): ?>
            <a href="../logout.php" class="sidebar-link logout-link">
                <i class="fas fa-sign-out-alt"></i>
                <span>Logout</span>
            </a>
        <?php else: ?>
            <a href="login.php" class="sidebar-link">
                <i class="fas fa-sign-in-alt"></i>
                <span>Login</span>
            </a>
        <?php endif; ?>
    </div>
</nav>

<!-- Overlay for mobile when sidebar is open -->
<div class="overlay"></div>

<style>
    /* Sidebar Styles */
    .sidebar {
        position: fixed;
        top: 0;
        left: 0;
        height: 100vh;
        width: 250px;
        background: linear-gradient(135deg, #2c3e50 0%, #34495e 100%);
        color: white;
        transition: all 0.3s ease;
        z-index: 1000;
        box-shadow: 3px 0 10px rgba(0, 0, 0, 0.2);
        transform: translateX(-250px);
    }
    
    .sidebar.active {
        transform: translateX(0);
    }
    
    .sidebar-header {
        padding: 1rem;
        border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    
    .sidebar-brand {
        color: white;
        text-decoration: none;
        font-weight: bold;
        font-size: 1.2rem;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }
    
    .sidebar-content {
        padding: 1rem 0;
        height: calc(100vh - 120px);
        overflow-y: auto;
    }
    
    .user-info {
        padding: 1rem;
        display: flex;
        align-items: center;
        gap: 1rem;
        border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        margin-bottom: 1rem;
    }
    
    .user-avatar {
        font-size: 2rem;
        color: #3498db;
    }
    
    .user-name {
        font-weight: bold;
    }
    
    .sidebar-nav {
        list-style: none;
        padding: 0;
        margin: 0;
    }
    
    .sidebar-item {
        margin-bottom: 0.2rem;
    }
    
    .sidebar-link {
        display: flex;
        align-items: center;
        padding: 0.8rem 1rem;
        color: rgba(255, 255, 255, 0.8);
        text-decoration: none;
        transition: all 0.3s ease;
        position: relative;
    }
    
    .sidebar-link:hover {
        color: white;
        background-color: rgba(52, 152, 219, 0.2);
    }
    
    .sidebar-item.active > .sidebar-link {
        color: white;
        background-color: #3498db;
    }
    
    .sidebar-link i:first-child {
        width: 1.5rem;
        margin-right: 0.5rem;
    }
    
    .dropdown-icon {
        margin-left: auto;
        transition: transform 0.3s ease;
    }
    
    .sidebar-item.has-submenu.active .dropdown-icon {
        transform: rotate(180deg);
    }
    
    .sidebar-submenu {
        list-style: none;
        padding: 0;
        margin: 0;
        background-color: rgba(0, 0, 0, 0.2);
        overflow: hidden;
        max-height: 0;
        transition: max-height 0.3s ease;
    }
    
    .sidebar-item.has-submenu.active .sidebar-submenu {
        max-height: 500px;
    }
    
    .sidebar-sublink {
        display: flex;
        align-items: center;
        padding: 0.7rem 1rem 0.7rem 2.5rem;
        color: rgba(255, 255, 255, 0.7);
        text-decoration: none;
        transition: all 0.3s ease;
    }
    
    .sidebar-sublink:hover {
        color: white;
        background-color: rgba(52, 152, 219, 0.2);
    }
    
    .sidebar-subitem.active .sidebar-sublink {
        color: white;
        background-color: rgba(52, 152, 219, 0.3);
    }
    
    .sidebar-footer {
        border-top: 1px solid rgba(255, 255, 255, 0.1);
        padding: 1rem;
    }
    
    .logout-link {
        color: #e74c3c !important;
    }
    
    .logout-link:hover {
        background-color: rgba(231, 76, 60, 0.2) !important;
    }
    
    .overlay {
        position: fixed;
        top: 0;
        left: 0;
        width: 100vw;
        height: 100vh;
        background-color: rgba(0, 0, 0, 0.5);
        z-index: 999;
        display: none;
    }
    
    /* Badge styles */
    .badge {
        font-size: 0.7rem;
        padding: 0.25rem 0.5rem;
    }
    
    /* Responsive styles */
    @media (min-width: 992px) {
        .sidebar {
            transform: translateX(0);
        }
        
        .main-content {
            margin-left: 250px;
        }
        
        #sidebarCollapse {
            display: none;
        }
    }
    
    @media (max-width: 991.98px) {
        .overlay.active {
            display: block;
        }
        
        .main-content {
            margin-left: 0;
        }
    }
</style>

<script>
    // Sidebar functionality
    document.addEventListener('DOMContentLoaded', function() {
        const sidebar = document.getElementById('sidebar');
        const sidebarCollapse = document.getElementById('sidebarCollapse');
        const overlay = document.querySelector('.overlay');
        
        // Toggle sidebar on button click
        if (sidebarCollapse) {
            sidebarCollapse.addEventListener('click', function() {
                sidebar.classList.toggle('active');
                overlay.classList.toggle('active');
            });
        }
        
        // Close sidebar when clicking on overlay
        if (overlay) {
            overlay.addEventListener('click', function() {
                sidebar.classList.remove('active');
                overlay.classList.remove('active');
            });
        }
        
        // Handle submenu toggle
        const hasSubmenuItems = document.querySelectorAll('.sidebar-item.has-submenu');
        hasSubmenuItems.forEach(item => {
            const link = item.querySelector('.sidebar-link');
            
            link.addEventListener('click', function(e) {
                if (window.innerWidth < 992) {
                    // On mobile, prevent default only for items with submenus
                    if (item.classList.contains('has-submenu')) {
                        e.preventDefault();
                        item.classList.toggle('active');
                    }
                } else {
                    // On desktop, always prevent default for items with submenus
                    if (item.classList.contains('has-submenu')) {
                        e.preventDefault();
                        item.classList.toggle('active');
                    }
                }
            });
        });
        
        // Auto-expand active submenus
        const activeSubitems = document.querySelectorAll('.sidebar-subitem.active');
        activeSubitems.forEach(item => {
            const parent = item.closest('.sidebar-item.has-submenu');
            if (parent) {
                parent.classList.add('active');
            }
        });
        
        // Close sidebar when clicking on a link (on mobile)
        if (window.innerWidth < 992) {
            const sidebarLinks = document.querySelectorAll('.sidebar-link:not([href="#"])');
            sidebarLinks.forEach(link => {
                link.addEventListener('click', function() {
                    sidebar.classList.remove('active');
                    overlay.classList.remove('active');
                });
            });
        }
    });
</script>