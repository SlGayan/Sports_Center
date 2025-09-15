<?php
/**
 * View Item Page
 * Sport Center Management System
 * 
 * This page allows users to view detailed information about sport equipment items
 */

// Include authentication check
require_once '../../includes/auth_check.php';

// Include database and classes
require_once '../../config/database.php';
require_once '../../classes/Item.php';
require_once '../../classes/Transaction.php';

// Create database connection
$database = new Database();
$db = $database->getConnection();

// Initialize item object
$item = new Item($db);

// Check if item ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    $_SESSION['error_message'] = "Item ID is required.";
    header("Location: manage.php");
    exit();
}

$item_id = $_GET['id'];
$item->id = $item_id;

// Try to read the item
if (!$item->readOne()) {
    $_SESSION['error_message'] = "Item not found.";
    header("Location: " . ($_SESSION['role'] === 'manager' ? 'manage.php' : '../dashboard.php'));
    exit();
}

// Get item statistics and recent transactions
$transaction = new Transaction($db);
$recentTransactions = $transaction->readByItem($item_id);
$recentTransactions->execute();
$recentTransactions = $recentTransactions->fetchAll(PDO::FETCH_ASSOC);

// Get borrowing statistics
$totalBorrows = 0;
$currentBorrows = 0;
foreach ($recentTransactions as $transaction) {
    $totalBorrows++;
    if ($transaction['status'] === 'borrowed') {
        $currentBorrows++;
    }
}

// Set page variables for header
$pageTitle = $item->name;
$pageDescription = "View item details - " . $item->name;
$pageIcon = "fas fa-eye";

// Include header
require_once '../../includes/header.php';
?>

<div class="container-fluid">
    <!-- Breadcrumb -->
    <div class="row mb-4">
        <div class="col-12">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="../dashboard.php">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="manage.php">Manage Items</a></li>
                    <li class="breadcrumb-item active" aria-current="page"><?php echo htmlspecialchars($item->name); ?></li>
                </ol>
            </nav>
        </div>
    </div>

    <div class="row">
        <!-- Main Content -->
        <div class="col-lg-8">
            <!-- Item Details Card -->
            <div class="card shadow mb-4">
                <div class="card-header bg-primary text-white py-3">
                    <h5 class="m-0">
                        <i class="fas fa-info-circle me-2"></i>Item Details
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4 text-center mb-4">
                            <div class="item-icon-large bg-primary text-white rounded-circle mx-auto mb-3">
                                <i class="fas fa-basketball fa-3x"></i>
                            </div>
                            <div class="status-badges">
                                <span class="badge bg-<?php echo $item->available_quantity > 0 ? 'success' : 'danger'; ?> mb-2">
                                    <i class="fas fa-<?php echo $item->available_quantity > 0 ? 'check' : 'times'; ?> me-1"></i>
                                    <?php echo $item->available_quantity > 0 ? 'Available' : 'Out of Stock'; ?>
                                </span>
                                <span class="badge bg-<?php 
                                    echo $item->quality === 'excellent' ? 'success' : 
                                         ($item->quality === 'good' ? 'primary' : 
                                         ($item->quality === 'fair' ? 'warning' : 'danger')); 
                                ?>">
                                    <i class="fas fa-<?php echo $item->quality === 'excellent' ? 'star' : 'check'; ?> me-1"></i>
                                    <?php echo ucfirst($item->quality); ?> Quality
                                </span>
                            </div>
                        </div>
                        <div class="col-md-8">
                            <div class="row">
                                <div class="col-sm-6 mb-3">
                                    <label class="form-label text-muted">Item Name</label>
                                    <p class="fw-bold"><?php echo htmlspecialchars($item->name); ?></p>
                                </div>
                                <div class="col-sm-6 mb-3">
                                    <label class="form-label text-muted">Category</label>
                                    <p class="fw-bold"><?php echo htmlspecialchars($item->category_name); ?></p>
                                </div>
                                <div class="col-sm-6 mb-3">
                                    <label class="form-label text-muted">Total Quantity</label>
                                    <p class="fw-bold"><?php echo $item->quantity; ?> units</p>
                                </div>
                                <div class="col-sm-6 mb-3">
                                    <label class="form-label text-muted">Available Now</label>
                                    <p class="fw-bold text-<?php echo $item->available_quantity > 0 ? 'success' : 'danger'; ?>">
                                        <?php echo $item->available_quantity; ?> units
                                    </p>
                                </div>
                                <div class="col-sm-6 mb-3">
                                    <label class="form-label text-muted">Quality Status</label>
                                    <p class="fw-bold">
                                        <span class="badge bg-<?php 
                                            echo $item->quality === 'excellent' ? 'success' : 
                                                 ($item->quality === 'good' ? 'primary' : 
                                                 ($item->quality === 'fair' ? 'warning' : 'danger')); 
                                        ?>">
                                            <?php echo ucfirst($item->quality); ?>
                                        </span>
                                    </p>
                                </div>
                                <div class="col-sm-6 mb-3">
                                    <label class="form-label text-muted">Last Quality Check</label>
                                    <p class="fw-bold">
                                        <?php echo $item->last_check_date ? date('M j, Y', strtotime($item->last_check_date)) : 'Never checked'; ?>
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Description -->
                    <div class="row mt-3">
                        <div class="col-12">
                            <label class="form-label text-muted">Description</label>
                            <div class="card bg-light">
                                <div class="card-body">
                                    <?php if (!empty($item->description)): ?>
                                        <p class="mb-0"><?php echo nl2br(htmlspecialchars($item->description)); ?></p>
                                    <?php else: ?>
                                        <p class="text-muted mb-0"><i>No description provided</i></p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Usage Statistics Card -->
            <div class="card shadow mb-4">
                <div class="card-header bg-info text-white py-3">
                    <h5 class="m-0">
                        <i class="fas fa-chart-bar me-2"></i>Usage Statistics
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-md-4 mb-3">
                            <div class="stat-box bg-primary text-white p-3 rounded">
                                <h3 class="mb-0"><?php echo $totalBorrows; ?></h3>
                                <p class="mb-0">Total Borrows</p>
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <div class="stat-box bg-warning text-white p-3 rounded">
                                <h3 class="mb-0"><?php echo $currentBorrows; ?></h3>
                                <p class="mb-0">Currently Borrowed</p>
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <div class="stat-box bg-success text-white p-3 rounded">
                                <h3 class="mb-0"><?php echo $item->available_quantity; ?></h3>
                                <p class="mb-0">Available Now</p>
                            </div>
                        </div>
                    </div>

                    <!-- Usage Progress -->
                    <div class="mt-4">
                        <label class="form-label text-muted">Inventory Usage</label>
                        <div class="progress mb-2" style="height: 25px;">
                            <?php 
                                $usage_percentage = $item->quantity > 0 ? (($item->quantity - $item->available_quantity) / $item->quantity) * 100 : 0;
                                $usage_class = $usage_percentage > 75 ? 'danger' : ($usage_percentage > 50 ? 'warning' : 'success');
                            ?>
                            <div class="progress-bar bg-<?php echo $usage_class; ?>" 
                                 role="progressbar" 
                                 style="width: <?php echo $usage_percentage; ?>%"
                                 aria-valuenow="<?php echo $usage_percentage; ?>" 
                                 aria-valuemin="0" 
                                 aria-valuemax="100">
                                <?php echo number_format($usage_percentage, 1); ?>% In Use
                            </div>
                        </div>
                        <small class="text-muted">
                            <?php echo ($item->quantity - $item->available_quantity); ?> of <?php echo $item->quantity; ?> items currently in use
                        </small>
                    </div>
                </div>
            </div>

            <!-- Recent Transactions Card -->
            <div class="card shadow">
                <div class="card-header bg-dark text-white py-3">
                    <h5 class="m-0">
                        <i class="fas fa-history me-2"></i>Recent Transactions
                    </h5>
                </div>
                <div class="card-body">
                    <?php if (count($recentTransactions) > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-hover table-sm">
                                <thead>
                                    <tr>
                                        <th>User</th>
                                        <th>Date</th>
                                        <th>Quantity</th>
                                        <th>Status</th>
                                        <th>Due Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach (array_slice($recentTransactions, 0, 5) as $transaction): ?>
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <div class="user-avatar bg-primary text-white rounded-circle me-2">
                                                        <i class="fas fa-user"></i>
                                                    </div>
                                                    <div>
                                                        <div class="fw-bold"><?php echo htmlspecialchars($transaction['full_name']); ?></div>
                                                        <small class="text-muted"><?php echo htmlspecialchars($transaction['user_name']); ?></small>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <small><?php echo date('M j, Y', strtotime($transaction['borrow_date'])); ?></small>
                                            </td>
                                            <td>
                                                <span class="badge bg-secondary"><?php echo $transaction['quantity']; ?></span>
                                            </td>
                                            <td>
                                                <span class="badge bg-<?php echo $transaction['status'] === 'borrowed' ? 'warning' : 'success'; ?>">
                                                    <?php echo ucfirst($transaction['status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <small class="<?php echo ($transaction['status'] === 'borrowed' && strtotime($transaction['due_date']) < time()) ? 'text-danger' : 'text-muted'; ?>">
                                                    <?php echo date('M j, Y', strtotime($transaction['due_date'])); ?>
                                                    <?php if ($transaction['status'] === 'borrowed' && strtotime($transaction['due_date']) < time()): ?>
                                                        <i class="fas fa-exclamation-triangle ms-1 text-danger"></i>
                                                    <?php endif; ?>
                                                </small>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php if (count($recentTransactions) > 5): ?>
                            <div class="text-center mt-3">
                                <a href="../transactions/history.php?item_id=<?php echo $item_id; ?>" class="btn btn-sm btn-outline-primary">
                                    View All Transactions
                                </a>
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="text-center py-4 text-muted">
                            <i class="fas fa-inbox fa-2x mb-2"></i>
                            <p>No transactions yet for this item</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Sidebar -->
        <div class="col-lg-4">
            <!-- Action Buttons Card -->
            <div class="card shadow mb-4">
                <div class="card-header bg-success text-white py-3">
                    <h5 class="m-0">
                        <i class="fas fa-bolt me-2"></i>Quick Actions
                    </h5>
                </div>
                <div class="card-body">
                    <?php if ($_SESSION['role'] === 'manager'): ?>
                        <div class="d-grid gap-2 mb-3">
                            <a href="edit.php?id=<?php echo $item_id; ?>" class="btn btn-warning">
                                <i class="fas fa-edit me-2"></i>Edit Item
                            </a>
                        </div>
                        <div class="d-grid gap-2 mb-3">
                            <a href="../transactions/borrow.php?item_id=<?php echo $item_id; ?>" class="btn btn-primary">
                                <i class="fas fa-hand-holding me-2"></i>Borrow Item
                            </a>
                        </div>
                        <div class="d-grid gap-2 mb-3">
                            <a href="../transactions/return.php?item_id=<?php echo $item_id; ?>" class="btn btn-info">
                                <i class="fas fa-undo me-2"></i>Return Item
                            </a>
                        </div>
                        <div class="d-grid gap-2">
                            <button class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#deleteModal">
                                <i class="fas fa-trash me-2"></i>Delete Item
                            </button>
                        </div>
                    <?php else: ?>
                        <!-- Student Actions -->
                        <?php if ($item->available_quantity > 0): ?>
                            <div class="d-grid gap-2 mb-3">
                                <a href="../transactions/borrow.php?item_id=<?php echo $item_id; ?>" class="btn btn-primary">
                                    <i class="fas fa-hand-holding me-2"></i>Borrow This Item
                                </a>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-warning">
                                <i class="fas fa-exclamation-triangle me-2"></i>
                                This item is currently out of stock. Please check back later.
                            </div>
                        <?php endif; ?>
                        <div class="d-grid gap-2">
                            <a href="../transactions/history.php?item_id=<?php echo $item_id; ?>" class="btn btn-outline-primary">
                                <i class="fas fa-history me-2"></i>View Borrow History
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Status Card -->
            <div class="card shadow mb-4">
                <div class="card-header bg-secondary text-white py-3">
                    <h5 class="m-0">
                        <i class="fas fa-clipboard-check me-2"></i>Current Status
                    </h5>
                </div>
                <div class="card-body">
                    <div class="status-item mb-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="text-muted">Availability</span>
                            <span class="badge bg-<?php echo $item->available_quantity > 0 ? 'success' : 'danger'; ?>">
                                <?php echo $item->available_quantity > 0 ? 'In Stock' : 'Out of Stock'; ?>
                            </span>
                        </div>
                    </div>
                    <div class="status-item mb-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="text-muted">Stock Level</span>
                            <span class="fw-bold">
                                <?php echo $item->available_quantity; ?> / <?php echo $item->quantity; ?>
                            </span>
                        </div>
                    </div>
                    <div class="status-item mb-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="text-muted">Quality</span>
                            <span class="badge bg-<?php 
                                echo $item->quality === 'excellent' ? 'success' : 
                                     ($item->quality === 'good' ? 'primary' : 
                                     ($item->quality === 'fair' ? 'warning' : 'danger')); 
                            ?>">
                                <?php echo ucfirst($item->quality); ?>
                            </span>
                        </div>
                    </div>
                    <div class="status-item">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="text-muted">Last Updated</span>
                            <span class="fw-bold">
                                <?php echo $item->updated_at ? date('M j, Y', strtotime($item->updated_at)) : 'Never'; ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Related Items Card -->
            <div class="card shadow">
                <div class="card-header bg-warning text-white py-3">
                    <h5 class="m-0">
                        <i class="fas fa-link me-2"></i>Related Items
                    </h5>
                </div>
                <div class="card-body">
                    <?php
                    $relatedItems = $item->readByCategory($item->category_id);
                    $relatedItems->execute();
                    $relatedItems = $relatedItems->fetchAll(PDO::FETCH_ASSOC);
                    $relatedItems = array_filter($relatedItems, function($relatedItem) use ($item_id) {
                        return $relatedItem['id'] != $item_id;
                    });
                    ?>
                    
                    <?php if (count($relatedItems) > 0): ?>
                        <div class="list-group list-group-flush">
                            <?php foreach (array_slice($relatedItems, 0, 3) as $relatedItem): ?>
                                <a href="view.php?id=<?php echo $relatedItem['id']; ?>" class="list-group-item list-group-item-action">
                                    <div class="d-flex align-items-center">
                                        <div class="item-icon-small bg-primary text-white rounded-circle me-2">
                                            <i class="fas fa-basketball"></i>
                                        </div>
                                        <div>
                                            <div class="fw-bold"><?php echo htmlspecialchars($relatedItem['name']); ?></div>
                                            <small class="text-muted">
                                                <?php echo $relatedItem['available_quantity']; ?> available
                                            </small>
                                        </div>
                                    </div>
                                </a>
                            <?php endforeach; ?>
                        </div>
                        <?php if (count($relatedItems) > 3): ?>
                            <div class="text-center mt-3">
                                <a href="manage.php?category=<?php echo $item->category_id; ?>" class="btn btn-sm btn-outline-warning">
                                    View All in Category
                                </a>
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <p class="text-muted mb-0">No related items found in this category.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Delete Modal (for managers) -->
<?php if ($_SESSION['role'] === 'manager'): ?>
<div class="modal fade" id="deleteModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Confirm Delete</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete <strong><?php echo htmlspecialchars($item->name); ?></strong>?</p>
                <?php if (($item->quantity - $item->available_quantity) > 0): ?>
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        Warning: There are <?php echo ($item->quantity - $item->available_quantity); ?> items currently borrowed. 
                        Deleting this item may cause issues with active transactions.
                    </div>
                <?php endif; ?>
                <p class="text-danger">This action cannot be undone.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <form action="delete.php" method="POST">
                    <input type="hidden" name="item_id" value="<?php echo $item_id; ?>">
                    <button type="submit" class="btn btn-danger">Delete Item</button>
                </form>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<style>
    .item-icon-large {
        width: 100px;
        height: 100px;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    
    .item-icon-small {
        width: 30px;
        height: 30px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.8rem;
    }
    
    .user-avatar {
        width: 35px;
        height: 35px;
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
    }
    
    .stat-box {
        transition: transform 0.3s ease;
    }
    
    .stat-box:hover {
        transform: translateY(-2px);
    }
    
    .progress {
        border-radius: 10px;
    }
    
    .list-group-item {
        border: none;
        border-bottom: 1px solid #eee;
        padding: 1rem;
    }
    
    .list-group-item:last-child {
        border-bottom: none;
    }
    
    .status-item {
        padding: 0.5rem 0;
        border-bottom: 1px solid #f8f9fa;
    }
    
    .status-item:last-child {
        border-bottom: none;
    }
    
    .btn {
        border-radius: 8px;
        padding: 12px;
        font-weight: 600;
        transition: all 0.3s ease;
    }
    
    .btn:hover {
        transform: translateY(-1px);
    }
    
    .table th {
        border-top: none;
        font-weight: 600;
        color: #6c757d;
        font-size: 0.8rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        background-color: #f8f9fa;
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Add smooth animations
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
        
        // Add hover effects to stat boxes
        const statBoxes = document.querySelectorAll('.stat-box');
        statBoxes.forEach(box => {
            box.addEventListener('mouseenter', function() {
                this.style.transform = 'scale(1.05)';
            });
            box.addEventListener('mouseleave', function() {
                this.style.transform = 'scale(1)';
            });
        });
    });
</script>

<?php
// Include footer
require_once '../../includes/footer.php';
?>