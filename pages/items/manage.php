<?php
/**
 * Manage Items Page
 * Sport Center Management System
 * 
 * This page allows managers to view, search, and manage sport equipment items
 */

// Include authentication check - only managers can access this page
require_once './../includes/auth_check.php';
if ($_SESSION['role'] !== 'manager') {
    header("Location: ./dashboard.php");
    exit();
}

// Include database and item class
require_once './../config/database.php';
require_once './../classes/Item.php';

// Create database connection
$database = new Database();
$db = $database->getConnection();

// Initialize item object
$item = new Item($db);

// Initialize variables
$search_term = isset($_GET['search']) ? $_GET['search'] : '';
$category_filter = isset($_GET['category']) ? $_GET['category'] : '';
$quality_filter = isset($_GET['quality']) ? $_GET['quality'] : '';

// Get all items with optional filters
if (!empty($search_term) || !empty($category_filter) || !empty($quality_filter)) {
    // Apply filters
    if (!empty($search_term)) {
        $stmt = $item->search($search_term);
    } else {
        $stmt = $item->readAll();
    }
} else {
    $stmt = $item->readAll();
}

// Get filtered results
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Apply additional filters if needed
if (!empty($category_filter) || !empty($quality_filter)) {
    $items = array_filter($items, function($item) use ($category_filter, $quality_filter) {
        $category_match = empty($category_filter) || $item['category_id'] == $category_filter;
        $quality_match = empty($quality_filter) || $item['quality'] == $quality_filter;
        return $category_match && $quality_match;
    });
}

// Get categories for filter dropdown
$categories_stmt = $db->query("SELECT * FROM categories ORDER BY name");
$categories = $categories_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get quality options
$quality_options = ['excellent', 'good', 'fair', 'poor'];

// Handle item deletion
if (isset($_POST['delete_item'])) {
    $item_id = $_POST['item_id'];
    $item->id = $item_id;
    
    if ($item->delete()) {
        $_SESSION['success_message'] = "Item deleted successfully!";
        header("Location: manage.php");
        exit();
    } else {
        $_SESSION['error_message'] = "Failed to delete item.";
    }
}

// Set page variables for header
$pageTitle = "Manage Items";
$pageDescription = "Manage sport equipment inventory";
$pageIcon = "fas fa-warehouse";

// Include header
require_once './../includes/header.php';
?>

<div class="container-fluid">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <h1 class="h3 mb-0 text-gray-800">
                    <i class="<?php echo $pageIcon; ?> me-2"></i><?php echo $pageTitle; ?>
                </h1>
                <a href="add.php" class="btn btn-primary">
                    <i class="fas fa-plus me-2"></i>Add New Item
                </a>
            </div>
            <p class="text-muted">Manage all sport equipment in the inventory</p>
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
                        <div class="col-md-4">
                            <label for="search" class="form-label">Search Items</label>
                            <div class="input-group">
                                <input type="text" class="form-control" id="search" name="search" 
                                       placeholder="Search by name or description..." value="<?php echo htmlspecialchars($search_term); ?>">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-search"></i>
                                </button>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <label for="category" class="form-label">Category</label>
                            <select class="form-select" id="category" name="category">
                                <option value="">All Categories</option>
                                <?php foreach ($categories as $category): ?>
                                    <option value="<?php echo $category['id']; ?>" 
                                        <?php echo ($category_filter == $category['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($category['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="quality" class="form-label">Quality</label>
                            <select class="form-select" id="quality" name="quality">
                                <option value="">All Qualities</option>
                                <?php foreach ($quality_options as $quality): ?>
                                    <option value="<?php echo $quality; ?>" 
                                        <?php echo ($quality_filter == $quality) ? 'selected' : ''; ?>>
                                        <?php echo ucfirst($quality); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label d-block">&nbsp;</label>
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-filter me-2"></i>Apply
                            </button>
                        </div>
                    </form>
                </div>
            </div>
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
                                Total Items
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php echo count($items); ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-basketball fa-2x text-gray-300"></i>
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
                                Available Items
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php 
                                    $available = array_sum(array_column($items, 'available_quantity'));
                                    echo $available;
                                ?>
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
            <div class="card border-left-warning shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                Low Stock Items
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php 
                                    $low_stock = array_filter($items, function($item) {
                                        return $item['available_quantity'] < 5;
                                    });
                                    echo count($low_stock);
                                ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-exclamation-triangle fa-2x text-gray-300"></i>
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
                                Categories
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php echo count($categories); ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-tags fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Items Table -->
    <div class="row">
        <div class="col-12">
            <div class="card shadow">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h6 class="m-0 font-weight-bold text-primary">
                        <i class="fas fa-list me-2"></i>Inventory Items
                    </h6>
                    <span class="badge bg-primary"><?php echo count($items); ?> items</span>
                </div>
                <div class="card-body">
                    <?php if (count($items) > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-hover table-bordered" id="itemsTable">
                                <thead class="thead-light">
                                    <tr>
                                        <th>Item Name</th>
                                        <th>Category</th>
                                        <th>Quantity</th>
                                        <th>Available</th>
                                        <th>Quality</th>
                                        <th>Last Check</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($items as $item): ?>
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <div class="item-icon bg-primary text-white rounded-circle me-2">
                                                        <i class="fas fa-basketball"></i>
                                                    </div>
                                                    <div>
                                                        <div class="fw-bold"><?php echo htmlspecialchars($item['name']); ?></div>
                                                        <small class="text-muted"><?php echo strlen($item['description']) > 50 ? substr($item['description'], 0, 50) . '...' : $item['description']; ?></small>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge bg-secondary"><?php echo htmlspecialchars($item['category_name']); ?></span>
                                            </td>
                                            <td>
                                                <span class="fw-bold"><?php echo $item['quantity']; ?></span>
                                            </td>
                                            <td>
                                                <span class="fw-bold text-<?php echo $item['available_quantity'] > 0 ? 'success' : 'danger'; ?>">
                                                    <?php echo $item['available_quantity']; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php 
                                                    $quality_class = [
                                                        'excellent' => 'success',
                                                        'good' => 'primary',
                                                        'fair' => 'warning',
                                                        'poor' => 'danger'
                                                    ][$item['quality']] ?? 'secondary';
                                                ?>
                                                <span class="badge bg-<?php echo $quality_class; ?>">
                                                    <i class="fas fa-<?php echo $item['quality'] === 'excellent' ? 'star' : 'check'; ?> me-1"></i>
                                                    <?php echo ucfirst($item['quality']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <small><?php echo $item['last_check_date'] ? date('M j, Y', strtotime($item['last_check_date'])) : 'Never'; ?></small>
                                            </td>
                                            <td>
                                                <?php if ($item['available_quantity'] == 0): ?>
                                                    <span class="badge bg-danger">Out of Stock</span>
                                                <?php elseif ($item['available_quantity'] < 5): ?>
                                                    <span class="badge bg-warning">Low Stock</span>
                                                <?php else: ?>
                                                    <span class="badge bg-success">In Stock</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="btn-group" role="group">
                                                    <a href="view.php?id=<?php echo $item['id']; ?>" class="btn btn-sm btn-info" title="View">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                    <a href="edit.php?id=<?php echo $item['id']; ?>" class="btn btn-sm btn-warning" title="Edit">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <button type="button" class="btn btn-sm btn-danger" 
                                                            title="Delete" data-bs-toggle="modal" 
                                                            data-bs-target="#deleteModal<?php echo $item['id']; ?>">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </div>

                                                <!-- Delete Modal -->
                                                <div class="modal fade" id="deleteModal<?php echo $item['id']; ?>" tabindex="-1" aria-hidden="true">
                                                    <div class="modal-dialog">
                                                        <div class="modal-content">
                                                            <div class="modal-header">
                                                                <h5 class="modal-title">Confirm Delete</h5>
                                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                            </div>
                                                            <div class="modal-body">
                                                                <p>Are you sure you want to delete <strong><?php echo htmlspecialchars($item['name']); ?></strong>?</p>
                                                                <p class="text-danger">This action cannot be undone.</p>
                                                            </div>
                                                            <div class="modal-footer">
                                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                                <form method="POST" action="">
                                                                    <input type="hidden" name="item_id" value="<?php echo $item['id']; ?>">
                                                                    <button type="submit" name="delete_item" class="btn btn-danger">Delete</button>
                                                                </form>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-5">
                            <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">No items found</h5>
                            <p class="text-muted">Try adjusting your search filters or add new items.</p>
                            <a href="add.php" class="btn btn-primary mt-3">
                                <i class="fas fa-plus me-2"></i>Add New Item
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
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
    
    .btn-group .btn {
        border-radius: 6px;
        margin-right: 2px;
    }
    
    .border-left-primary {
        border-left: 4px solid #4e73df !important;
    }
    
    .border-left-success {
        border-left: 4px solid #1cc88a !important;
    }
    
    .border-left-warning {
        border-left: 4px solid #f6c23e !important;
    }
    
    .border-left-info {
        border-left: 4px solid #36b9cc !important;
    }
    
    .table-hover tbody tr:hover {
        background-color: #f8f9fa;
        transform: scale(1.01);
        transition: transform 0.2s ease;
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Initialize DataTables
        $('#itemsTable').DataTable({
            responsive: true,
            ordering: true,
            pageLength: 10,
            lengthMenu: [10, 25, 50, 100],
            language: {
                search: "_INPUT_",
                searchPlaceholder: "Search items...",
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
        $('#category, #quality').change(function() {
            $(this).closest('form').submit();
        });
        
        // Clear filters button
        $('#clearFilters').click(function() {
            $('#search').val('');
            $('#category').val('');
            $('#quality').val('');
            $(this).closest('form').submit();
        });
        
        // Confirm delete with sweetalert
        $('.delete-btn').click(function(e) {
            e.preventDefault();
            const itemName = $(this).data('name');
            const form = $(this).closest('form');
            
            Swal.fire({
                title: 'Are you sure?',
                text: `You are about to delete "${itemName}". This action cannot be undone.`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Yes, delete it!',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    form.submit();
                }
            });
        });
    });
</script>

<?php
// Include footer
require_once './includes/footer.php';
?>


