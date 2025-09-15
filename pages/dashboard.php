<?php
/**
 * Dashboard Page
 * Sport Center Management System
 * 
 * This page provides an overview of the system with statistics and quick actions
 */

// Include authentication check
require_once '../includes/auth_check.php';

// Include database and classes
require_once '../config/database.php';
require_once '../classes/User.php';
require_once '../classes/Item.php';
require_once '../classes/Transaction.php';

// Create database connection
$database = new Database();
$db = $database->getConnection();

// Initialize classes
$user = new User($db);
$item = new Item($db);
$transaction = new Transaction($db);

// Get statistics
$userStats = $user->getStats();
$itemStats = $item->getStats();
$transactionStats = $transaction->getStats();

// Get recent transactions
$recentTransactions = $transaction->readAll();
$recentTransactions->execute();
$recentTransactions = $recentTransactions->fetchAll(PDO::FETCH_ASSOC);
$recentTransactions = array_slice($recentTransactions, 0, 5); // Get only 5 most recent

// Get low stock items
$lowStockItems = $item->getLowStock();
$lowStockItems->execute();
$lowStockItems = $lowStockItems->fetchAll(PDO::FETCH_ASSOC);

// Get overdue items
$overdueItems = $transaction->readOverdue();
$overdueItems->execute();
$overdueItems = $overdueItems->fetchAll(PDO::FETCH_ASSOC);

// Set page variables for header
$pageTitle = "Dashboard";
$pageDescription = "Sport Center Management System Overview";
$pageIcon = "fas fa-tachometer-alt";

// Include header
require_once '../includes/header.php';
?>

<div class="container-fluid">
    <!-- Welcome Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="welcome-card bg-primary text-white p-4 rounded-3 shadow">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <h1 class="h2 mb-2">Welcome back, <?php echo htmlspecialchars($_SESSION['full_name']); ?>!</h1>
                        <p class="mb-0 opacity-75">
                            <i class="fas fa-user-shield me-1"></i>
                            <?php echo ucfirst($_SESSION['role']); ?> Account
                            <?php if ($_SESSION['role'] === 'manager'): ?>
                                | <i class="fas fa-calendar-alt me-1"></i><?php echo date('l, F j, Y'); ?>
                            <?php endif; ?>
                        </p>
                    </div>
                    <div class="col-md-4 text-md-end">
                        <div class="quick-actions">
                            <?php if ($_SESSION['role'] === 'manager'): ?>
                                <a href="items/add.php" class="btn btn-light btn-sm me-2">
                                    <i class="fas fa-plus"></i> Add Item
                                </a>
                            <?php endif; ?>
                            <a href="items/view.php" class="btn btn-outline-light btn-sm">
                                <i class="fas fa-basketball"></i> Browse Items
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="row mb-4">
        <!-- Users Card -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card stat-card border-0 shadow h-100">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-8">
                            <h5 class="card-title text-muted mb-0">Total Users</h5>
                            <h2 class="fw-bold mb-0"><?php echo $userStats['total_users']; ?></h2>
                            <p class="small text-muted mb-0">
                                <span class="text-success">
                                    <i class="fas fa-users me-1"></i>
                                    <?php echo $userStats['active_users']; ?> active
                                </span>
                            </p>
                        </div>
                        <div class="col-4 text-end">
                            <div class="icon-circle bg-primary">
                                <i class="fas fa-users text-white"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Items Card -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card stat-card border-0 shadow h-100">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-8">
                            <h5 class="card-title text-muted mb-0">Total Items</h5>
                            <h2 class="fw-bold mb-0"><?php echo $itemStats['total_items']; ?></h2>
                            <p class="small text-muted mb-0">
                                <span class="text-info">
                                    <i class="fas fa-box-open me-1"></i>
                                    <?php echo $itemStats['available_quantity']; ?> available
                                </span>
                            </p>
                        </div>
                        <div class="col-4 text-end">
                            <div class="icon-circle bg-success">
                                <i class="fas fa-basketball text-white"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Transactions Card -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card stat-card border-0 shadow h-100">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-8">
                            <h5 class="card-title text-muted mb-0">Transactions</h5>
                            <h2 class="fw-bold mb-0"><?php echo $transactionStats['total_transactions']; ?></h2>
                            <p class="small text-muted mb-0">
                                <span class="text-warning">
                                    <i class="fas fa-history me-1"></i>
                                    <?php echo $transactionStats['current_borrowings']; ?> active
                                </span>
                            </p>
                        </div>
                        <div class="col-4 text-end">
                            <div class="icon-circle bg-info">
                                <i class="fas fa-exchange-alt text-white"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Overdue Card -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card stat-card border-0 shadow h-100">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-8">
                            <h5 class="card-title text-muted mb-0">Overdue Items</h5>
                            <h2 class="fw-bold mb-0"><?php echo $transactionStats['overdue_items']; ?></h2>
                            <p class="small text-muted mb-0">
                                <span class="text-danger">
                                    <i class="fas fa-exclamation-triangle me-1"></i>
                                    Needs attention
                                </span>
                            </p>
                        </div>
                        <div class="col-4 text-end">
                            <div class="icon-circle bg-warning">
                                <i class="fas fa-clock text-white"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Recent Transactions -->
        <div class="col-xl-8 col-lg-7 mb-4">
            <div class="card shadow h-100">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h6 class="m-0 font-weight-bold text-primary">
                        <i class="fas fa-history me-2"></i>Recent Transactions
                    </h6>
                    <a href="transactions/history.php" class="btn btn-sm btn-outline-primary">View All</a>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover table-sm">
                            <thead>
                                <tr>
                                    <th>Item</th>
                                    <th>User</th>
                                    <th>Date</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($recentTransactions) > 0): ?>
                                    <?php foreach ($recentTransactions as $transaction): ?>
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <div class="item-icon bg-primary text-white rounded-circle me-2">
                                                        <i class="fas fa-basketball"></i>
                                                    </div>
                                                    <div>
                                                        <div class="fw-bold"><?php echo htmlspecialchars($transaction['item_name']); ?></div>
                                                        <small class="text-muted">Qty: <?php echo $transaction['quantity']; ?></small>
                                                    </div>
                                                </div>
                                            </td>
                                            <td><?php echo htmlspecialchars($transaction['full_name']); ?></td>
                                            <td>
                                                <small><?php echo date('M j, Y', strtotime($transaction['borrow_date'])); ?></small>
                                                <br>
                                                <small class="text-muted">Due: <?php echo date('M j, Y', strtotime($transaction['due_date'])); ?></small>
                                            </td>
                                            <td>
                                                <span class="badge bg-<?php echo $transaction['status'] === 'borrowed' ? 'warning' : 'success'; ?>">
                                                    <?php echo ucfirst($transaction['status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if ($_SESSION['role'] === 'manager' && $transaction['status'] === 'borrowed'): ?>
                                                    <a href="transactions/return.php?id=<?php echo $transaction['id']; ?>" class="btn btn-sm btn-outline-success">
                                                        <i class="fas fa-undo"></i> Return
                                                    </a>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="5" class="text-center py-4 text-muted">
                                            <i class="fas fa-inbox fa-2x mb-2"></i>
                                            <p>No transactions yet</p>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Alerts & Notifications -->
        <div class="col-xl-4 col-lg-5 mb-4">
            <!-- Low Stock Alert -->
            <div class="card shadow mb-4">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h6 class="m-0 font-weight-bold text-danger">
                        <i class="fas fa-exclamation-triangle me-2"></i>Low Stock Alert
                    </h6>
                    <span class="badge bg-danger"><?php echo count($lowStockItems); ?></span>
                </div>
                <div class="card-body">
                    <?php if (count($lowStockItems) > 0): ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($lowStockItems as $item): ?>
                                <div class="list-group-item d-flex justify-content-between align-items-center px-0 border-0">
                                    <div>
                                        <div class="fw-bold"><?php echo htmlspecialchars($item['name']); ?></div>
                                        <small class="text-muted">Only <?php echo $item['available_quantity']; ?> left</small>
                                    </div>
                                    <a href="items/edit.php?id=<?php echo $item['id']; ?>" class="btn btn-sm btn-outline-primary">
                                        <i class="fas fa-edit"></i> Restock
                                    </a>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-3 text-muted">
                            <i class="fas fa-check-circle fa-2x text-success mb-2"></i>
                            <p>All items are well stocked</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Overdue Items -->
            <div class="card shadow">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h6 class="m-0 font-weight-bold text-warning">
                        <i class="fas fa-clock me-2"></i>Overdue Items
                    </h6>
                    <span class="badge bg-warning"><?php echo count($overdueItems); ?></span>
                </div>
                <div class="card-body">
                    <?php if (count($overdueItems) > 0): ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($overdueItems as $item): ?>
                                <div class="list-group-item d-flex justify-content-between align-items-center px-0 border-0">
                                    <div>
                                        <div class="fw-bold"><?php echo htmlspecialchars($item['item_name']); ?></div>
                                        <small class="text-muted">By <?php echo htmlspecialchars($item['full_name']); ?></small>
                                        <br>
                                        <small class="text-danger">
                                            Due: <?php echo date('M j, Y', strtotime($item['due_date'])); ?>
                                        </small>
                                    </div>
                                    <a href="transactions/history.php" class="btn btn-sm btn-outline-warning">
                                        <i class="fas fa-eye"></i> View
                                    </a>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-3 text-muted">
                            <i class="fas fa-check-circle fa-2x text-success mb-2"></i>
                            <p>No overdue items</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Actions Row -->
    <?php if ($_SESSION['role'] === 'manager'): ?>
    <div class="row mt-4">
        <div class="col-12">
            <div class="card shadow">
                <div class="card-header bg-white py-3">
                    <h6 class="m-0 font-weight-bold text-primary">
                        <i class="fas fa-bolt me-2"></i>Quick Actions
                    </h6>
                </div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-md-3 col-6 mb-3">
                            <a href="items/add.php" class="btn btn-primary btn-lg p-3 w-100">
                                <i class="fas fa-plus fa-2x mb-2"></i>
                                <br>
                                <span>Add Item</span>
                            </a>
                        </div>
                        <div class="col-md-3 col-6 mb-3">
                            <a href="transactions/borrow.php" class="btn btn-success btn-lg p-3 w-100">
                                <i class="fas fa-hand-holding fa-2x mb-2"></i>
                                <br>
                                <span>Borrow Item</span>
                            </a>
                        </div>
                        <div class="col-md-3 col-6 mb-3">
                            <a href="reports/inventory.php" class="btn btn-info btn-lg p-3 w-100">
                                <i class="fas fa-chart-bar fa-2x mb-2"></i>
                                <br>
                                <span>View Reports</span>
                            </a>
                        </div>
                        <div class="col-md-3 col-6 mb-3">
                            <a href="admin/users.php" class="btn btn-warning btn-lg p-3 w-100">
                                <i class="fas fa-users fa-2x mb-2"></i>
                                <br>
                                <span>Manage Users</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<style>
    .welcome-card {
        background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
        border: none;
    }
    
    .stat-card {
        transition: transform 0.3s ease, box-shadow 0.3s ease;
        border-radius: 15px;
    }
    
    .stat-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15) !important;
    }
    
    .icon-circle {
        width: 50px;
        height: 50px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.2rem;
    }
    
    .item-icon {
        width: 40px;
        height: 40px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.9rem;
    }
    
    .card {
        border: none;
        border-radius: 15px;
    }
    
    .card-header {
        border-radius: 15px 15px 0 0 !important;
        border-bottom: 1px solid #eee;
    }
    
    .table th {
        border-top: none;
        font-weight: 600;
        color: #6c757d;
        font-size: 0.8rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    
    .list-group-item {
        padding: 1rem 0;
        border-bottom: 1px solid #f8f9fa;
    }
    
    .list-group-item:last-child {
        border-bottom: none;
    }
    
    .btn-lg {
        border-radius: 12px;
        transition: all 0.3s ease;
    }
    
    .btn-lg:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
    }
    
    .quick-actions .btn {
        border-radius: 8px;
        font-weight: 500;
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Update current time every minute
        function updateCurrentTime() {
            const now = new Date();
            const options = { 
                weekday: 'long', 
                year: 'numeric', 
                month: 'long', 
                day: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            };
            const timeElement = document.getElementById('current-time');
            if (timeElement) {
                timeElement.textContent = now.toLocaleDateString('en-US', options);
            }
        }
        
        // Initial update
        updateCurrentTime();
        
        // Update every minute
        setInterval(updateCurrentTime, 60000);
        
        // Add smooth animations to cards
        const cards = document.querySelectorAll('.card');
        cards.forEach((card, index) => {
            card.style.opacity = '0';
            card.style.transform = 'translateY(20px)';
            card.style.transition = 'all 0.5s ease';
            
            setTimeout(() => {
                card.style.opacity = '1';
                card.style.transform = 'translateY(0)';
            }, 100 + (index * 100));
        });
        
        // Refresh data every 5 minutes (optional)
        setInterval(() => {
            // You could add AJAX calls here to refresh data without page reload
            console.log('Data refresh check...');
        }, 300000);
    });
</script>

<?php
// Include footer
require_once '../includes/footer.php';
?>