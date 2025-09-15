<?php
/**
 * Transaction History Page
 * Sport Center Management System
 * 
 * This page displays borrowing history for users and managers
 */

// Include authentication check
require_once '../../includes/auth_check.php';

// Include database and classes
require_once '../../config/database.php';
require_once '../../classes/Transaction.php';
require_once '../../classes/Item.php';
require_once '../../classes/User.php';

// Create database connection
$database = new Database();
$db = $database->getConnection();

// Initialize transaction object
$transaction = new Transaction($db);

// Initialize variables
$search_term = isset($_GET['search']) ? $_GET['search'] : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';
$item_id = isset($_GET['item_id']) ? $_GET['item_id'] : '';
$user_id = isset($_GET['user_id']) ? $_GET['user_id'] : '';

// Determine which transactions to show
if ($_SESSION['role'] === 'manager') {
    // Managers can see all transactions
    if (!empty($search_term)) {
        $stmt = $transaction->search($search_term);
    } elseif (!empty($item_id)) {
        $stmt = $transaction->readByItem($item_id);
    } elseif (!empty($user_id)) {
        $stmt = $transaction->readByUser($user_id);
    } else {
        $stmt = $transaction->readAll();
    }
} else {
    // Students can only see their own transactions
    $stmt = $transaction->readByUser($_SESSION['user_id']);
}

// Get all transactions
$transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Apply additional filters if needed
if (!empty($status_filter) || !empty($date_from) || !empty($date_to)) {
    $transactions = array_filter($transactions, function($transaction) use ($status_filter, $date_from, $date_to) {
        $status_match = empty($status_filter) || $transaction['status'] === $status_filter;
        $date_match = true;
        
        if (!empty($date_from)) {
            $borrow_date = strtotime($transaction['borrow_date']);
            $date_from_ts = strtotime($date_from);
            $date_match = $date_match && ($borrow_date >= $date_from_ts);
        }
        
        if (!empty($date_to)) {
            $borrow_date = strtotime($transaction['borrow_date']);
            $date_to_ts = strtotime($date_to . ' 23:59:59');
            $date_match = $date_match && ($borrow_date <= $date_to_ts);
        }
        
        return $status_match && $date_match;
    });
}

// Get statistics
$totalTransactions = count($transactions);
$borrowedCount = array_sum(array_map(function($t) { 
    return $t['status'] === 'borrowed' ? 1 : 0; 
}, $transactions));
$returnedCount = $totalTransactions - $borrowedCount;

// For managers: get users for filter dropdown
if ($_SESSION['role'] === 'manager') {
    $user = new User($db);
    $users = $user->readAll();
    $users = $users->fetchAll(PDO::FETCH_ASSOC);
}

// For managers: get items for filter dropdown
if ($_SESSION['role'] === 'manager') {
    $item = new Item($db);
    $items = $item->readAll();
    $items = $items->fetchAll(PDO::FETCH_ASSOC);
}

// Set page variables for header
$pageTitle = "Transaction History";
$pageDescription = $_SESSION['role'] === 'manager' ? "View all borrowing transactions" : "Your borrowing history";
$pageIcon = "fas fa-history";

// Include header
require_once '../../includes/header.php';
?>

<div class="container-fluid">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <h1 class="h3 mb-0 text-gray-800">
                    <i class="<?php echo $pageIcon; ?> me-2"></i><?php echo $pageTitle; ?>
                </h1>
                <?php if ($_SESSION['role'] === 'manager'): ?>
                <a href="../reports/usage.php" class="btn btn-primary">
                    <i class="fas fa-chart-bar me-2"></i>View Reports
                </a>
                <?php endif; ?>
            </div>
            <p class="text-muted"><?php echo $pageDescription; ?></p>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                Total Transactions
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php echo $totalTransactions; ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-exchange-alt fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-warning shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                Currently Borrowed
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php echo $borrowedCount; ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-hand-holding fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                Returned Items
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php echo $returnedCount; ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-check-circle fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-info shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                Your Role
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php echo ucfirst($_SESSION['role']); ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-user-shield fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters Card -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card shadow">
                <div class="card-header bg-white py-3">
                    <h6 class="m-0 font-weight-bold text-primary">
                        <i class="fas fa-filter me-2"></i>Filters
                    </h6>
                </div>
                <div class="card-body">
                    <form method="GET" action="" class="row g-3">
                        <?php if ($_SESSION['role'] === 'manager'): ?>
                        <div class="col-md-3">
                            <label for="search" class="form-label">Search</label>
                            <input type="text" class="form-control" id="search" name="search" 
                                   placeholder="Search items or users..." value="<?php echo htmlspecialchars($search_term); ?>">
                        </div>
                        <div class="col-md-2">
                            <label for="user_id" class="form-label">User</label>
                            <select class="form-select" id="user_id" name="user_id">
                                <option value="">All Users</option>
                                <?php foreach ($users as $user): ?>
                                    <option value="<?php echo $user['id']; ?>" 
                                        <?php echo ($user_id == $user['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($user['username']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label for="item_id" class="form-label">Item</label>
                            <select class="form-select" id="item_id" name="item_id">
                                <option value="">All Items</option>
                                <?php foreach ($items as $item): ?>
                                    <option value="<?php echo $item['id']; ?>" 
                                        <?php echo ($item_id == $item['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($item['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php endif; ?>
                        
                        <div class="col-md-2">
                            <label for="status" class="form-label">Status</label>
                            <select class="form-select" id="status" name="status">
                                <option value="">All Status</option>
                                <option value="borrowed" <?php echo ($status_filter === 'borrowed') ? 'selected' : ''; ?>>Borrowed</option>
                                <option value="returned" <?php echo ($status_filter === 'returned') ? 'selected' : ''; ?>>Returned</option>
                            </select>
                        </div>
                        
                        <div class="col-md-2">
                            <label for="date_from" class="form-label">From Date</label>
                            <input type="date" class="form-control" id="date_from" name="date_from" 
                                   value="<?php echo $date_from; ?>">
                        </div>
                        
                        <div class="col-md-2">
                            <label for="date_to" class="form-label">To Date</label>
                            <input type="date" class="form-control" id="date_to" name="date_to" 
                                   value="<?php echo $date_to; ?>">
                        </div>
                        
                        <div class="col-md-1">
                            <label class="form-label d-block">&nbsp;</label>
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-filter me-2"></i>Apply
                            </button>
                        </div>
                        
                        <div class="col-md-1">
                            <label class="form-label d-block">&nbsp;</label>
                            <a href="history.php" class="btn btn-outline-secondary w-100">
                                <i class="fas fa-redo me-2"></i>Clear
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Transactions Table -->
    <div class="row">
        <div class="col-12">
            <div class="card shadow">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h6 class="m-0 font-weight-bold text-primary">
                        <i class="fas fa-list me-2"></i>Transaction History
                    </h6>
                    <span class="badge bg-primary"><?php echo $totalTransactions; ?> transactions</span>
                </div>
                <div class="card-body">
                    <?php if ($totalTransactions > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-hover table-bordered" id="transactionsTable">
                                <thead class="thead-light">
                                    <tr>
                                        <?php if ($_SESSION['role'] === 'manager'): ?>
                                        <th>User</th>
                                        <?php endif; ?>
                                        <th>Item</th>
                                        <th>Quantity</th>
                                        <th>Borrow Date</th>
                                        <th>Due Date</th>
                                        <th>Return Date</th>
                                        <th>Status</th>
                                        <th>Days</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($transactions as $transaction): ?>
                                        <tr class="<?php echo $transaction['status'] === 'borrowed' && strtotime($transaction['due_date']) < time() ? 'table-danger' : ''; ?>">
                                            <?php if ($_SESSION['role'] === 'manager'): ?>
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
                                            <?php endif; ?>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <div class="item-icon bg-primary text-white rounded-circle me-2">
                                                        <i class="fas fa-basketball"></i>
                                                    </div>
                                                    <div>
                                                        <div class="fw-bold"><?php echo htmlspecialchars($transaction['item_name']); ?></div>
                                                        <small class="text-muted"><?php echo htmlspecialchars($transaction['category_name']); ?></small>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge bg-secondary"><?php echo $transaction['quantity']; ?></span>
                                            </td>
                                            <td>
                                                <small><?php echo date('M j, Y', strtotime($transaction['borrow_date'])); ?></small>
                                                <br>
                                                <small class="text-muted"><?php echo date('g:i A', strtotime($transaction['borrow_date'])); ?></small>
                                            </td>
                                            <td>
                                                <small class="<?php echo $transaction['status'] === 'borrowed' && strtotime($transaction['due_date']) < time() ? 'text-danger fw-bold' : 'text-muted'; ?>">
                                                    <?php echo date('M j, Y', strtotime($transaction['due_date'])); ?>
                                                    <?php if ($transaction['status'] === 'borrowed' && strtotime($transaction['due_date']) < time()): ?>
                                                        <i class="fas fa-exclamation-triangle ms-1 text-danger"></i>
                                                    <?php endif; ?>
                                                </small>
                                            </td>
                                            <td>
                                                <?php if ($transaction['return_date']): ?>
                                                    <small><?php echo date('M j, Y', strtotime($transaction['return_date'])); ?></small>
                                                    <br>
                                                    <small class="text-muted"><?php echo date('g:i A', strtotime($transaction['return_date'])); ?></small>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <span class="badge bg-<?php echo $transaction['status'] === 'borrowed' ? 'warning' : 'success'; ?>">
                                                    <?php echo ucfirst($transaction['status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if ($transaction['status'] === 'borrowed'): ?>
                                                    <?php 
                                                    $days_remaining = floor((strtotime($transaction['due_date']) - time()) / (60 * 60 * 24));
                                                    if ($days_remaining >= 0) {
                                                        echo "<span class='text-success'>$days_remaining days left</span>";
                                                    } else {
                                                        echo "<span class='text-danger'>" . abs($days_remaining) . " days overdue</span>";
                                                    }
                                                    ?>
                                                <?php else: ?>
                                                    <?php
                                                    $days_borrowed = floor((strtotime($transaction['return_date']) - strtotime($transaction['borrow_date'])) / (60 * 60 * 24));
                                                    echo "<span class='text-muted'>$days_borrowed days</span>";
                                                    ?>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="btn-group" role="group">
                                                    <a href="../items/view.php?id=<?php echo $transaction['item_id']; ?>" class="btn btn-sm btn-info" title="View Item">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                    <?php if ($_SESSION['role'] === 'manager' && $transaction['status'] === 'borrowed'): ?>
                                                        <a href="return.php?id=<?php echo $transaction['id']; ?>" class="btn btn-sm btn-success" title="Return Item">
                                                            <i class="fas fa-undo"></i>
                                                        </a>
                                                    <?php endif; ?>
                                                    <?php if ($_SESSION['role'] === 'manager'): ?>
                                                        <button type="button" class="btn btn-sm btn-warning" title="View Details" data-bs-toggle="modal" data-bs-target="#detailsModal<?php echo $transaction['id']; ?>">
                                                            <i class="fas fa-info-circle"></i>
                                                        </button>
                                                    <?php endif; ?>
                                                </div>

                                                <!-- Details Modal -->
                                                <?php if ($_SESSION['role'] === 'manager'): ?>
                                                <div class="modal fade" id="detailsModal<?php echo $transaction['id']; ?>" tabindex="-1" aria-hidden="true">
                                                    <div class="modal-dialog">
                                                        <div class="modal-content">
                                                            <div class="modal-header">
                                                                <h5 class="modal-title">Transaction Details</h5>
                                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                            </div>
                                                            <div class="modal-body">
                                                                <div class="row">
                                                                    <div class="col-6">
                                                                        <strong>User:</strong><br>
                                                                        <?php echo htmlspecialchars($transaction['full_name']); ?><br>
                                                                        <small class="text-muted"><?php echo htmlspecialchars($transaction['user_name']); ?></small>
                                                                    </div>
                                                                    <div class="col-6">
                                                                        <strong>Item:</strong><br>
                                                                        <?php echo htmlspecialchars($transaction['item_name']); ?><br>
                                                                        <small class="text-muted"><?php echo htmlspecialchars($transaction['category_name']); ?></small>
                                                                    </div>
                                                                </div>
                                                                <hr>
                                                                <div class="row">
                                                                    <div class="col-6">
                                                                        <strong>Quantity:</strong><br>
                                                                        <?php echo $transaction['quantity']; ?>
                                                                    </div>
                                                                    <div class="col-6">
                                                                        <strong>Status:</strong><br>
                                                                        <span class="badge bg-<?php echo $transaction['status'] === 'borrowed' ? 'warning' : 'success'; ?>">
                                                                            <?php echo ucfirst($transaction['status']); ?>
                                                                        </span>
                                                                    </div>
                                                                </div>
                                                                <hr>
                                                                <div class="row">
                                                                    <div class="col-6">
                                                                        <strong>Borrow Date:</strong><br>
                                                                        <?php echo date('M j, Y g:i A', strtotime($transaction['borrow_date'])); ?>
                                                                    </div>
                                                                    <div class="col-6">
                                                                        <strong>Due Date:</strong><br>
                                                                        <?php echo date('M j, Y', strtotime($transaction['due_date'])); ?>
                                                                    </div>
                                                                </div>
                                                                <?php if ($transaction['return_date']): ?>
                                                                <hr>
                                                                <div class="row">
                                                                    <div class="col-12">
                                                                        <strong>Return Date:</strong><br>
                                                                        <?php echo date('M j, Y g:i A', strtotime($transaction['return_date'])); ?>
                                                                    </div>
                                                                </div>
                                                                <?php endif; ?>
                                                                <?php if (!empty($transaction['notes'])): ?>
                                                                <hr>
                                                                <div class="row">
                                                                    <div class="col-12">
                                                                        <strong>Notes:</strong><br>
                                                                        <?php echo nl2br(htmlspecialchars($transaction['notes'])); ?>
                                                                    </div>
                                                                </div>
                                                                <?php endif; ?>
                                                            </div>
                                                            <div class="modal-footer">
                                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-5">
                            <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">No transactions found</h5>
                            <p class="text-muted">Try adjusting your search filters or borrow some items.</p>
                            <a href="../items/view.php" class="btn btn-primary mt-3">
                                <i class="fas fa-basketball me-2"></i>Browse Items
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    .user-avatar {
        width: 35px;
        height: 35px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.9rem;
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
        background-color: #f8f9fa;
    }
    
    .table-hover tbody tr:hover {
        background-color: #f8f9fa;
        transform: scale(1.01);
        transition: transform 0.2s ease;
    }
    
    .table-danger {
        background-color: rgba(220, 53, 69, 0.05);
    }
    
    .btn-group .btn {
        border-radius: 6px;
        margin-right: 2px;
    }
    
    .border-left-primary {
        border-left: 4px solid #4e73df !important;
    }
    
    .border-left-warning {
        border-left: 4px solid #f6c23e !important;
    }
    
    .border-left-success {
        border-left: 4px solid #1cc88a !important;
    }
    
    .border-left-info {
        border-left: 4px solid #36b9cc !important;
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Initialize DataTables
        $('#transactionsTable').DataTable({
            responsive: true,
            ordering: true,
            pageLength: 10,
            lengthMenu: [10, 25, 50, 100],
            order: [[3, 'desc']], // Sort by borrow date descending
            language: {
                search: "_INPUT_",
                searchPlaceholder: "Search transactions...",
                lengthMenu: "Show _MENU_ entries",
                info: "Showing _START_ to _END_ of _TOTAL_ entries",
                infoEmpty: "Showing 0 to 0 of 0 entries",
                infoFiltered: "(filtered from _MAX_ total entries)",
                paginate: {
                    first: "First",
                    last: "Last",
                    next: "Next",
                    previous: "Previous"
                }
            }
        });
        
        // Auto-submit form when filter changes
        $('#status, #user_id, #item_id').change(function() {
            $(this).closest('form').submit();
        });
        
        // Set date range limits
        const dateFrom = document.getElementById('date_from');
        const dateTo = document.getElementById('date_to');
        
        if (dateFrom && dateTo) {
            dateFrom.max = new Date().toISOString().split('T')[0];
            dateTo.max = new Date().toISOString().split('T')[0];
            
            dateFrom.addEventListener('change', function() {
                dateTo.min = this.value;
            });
            
            dateTo.addEventListener('change', function() {
                dateFrom.max = this.value;
            });
        }
        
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
    });
</script>

<?php
// Include footer
require_once '../../includes/footer.php';
?>