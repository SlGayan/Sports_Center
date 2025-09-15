view.p<?php
/**
 * Edit Item Page
 * Sport Center Management System
 * 
 * This page allows managers to edit existing sport equipment items
 */

// Include authentication check - only managers can access this page
require_once '../../includes/auth_check.php';
if ($_SESSION['role'] !== 'manager') {
    header("Location: ../dashboard.php");
    exit();
}

// Include database and item class
require_once '../../config/database.php';
require_once '../../classes/Item.php';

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
    header("Location: manage.php");
    exit();
}

// Initialize variables with current values
$name = $item->name;
$description = $item->description;
$category_id = $item->category_id;
$quantity = $item->quantity;
$available_quantity = $item->available_quantity;
$quality = $item->quality;
$last_check_date = $item->last_check_date;

// Get categories for dropdown
$categories_stmt = $db->query("SELECT * FROM categories ORDER BY name");
$categories = $categories_stmt->fetchAll(PDO::FETCH_ASSOC);

// Quality options
$quality_options = [
    'excellent' => 'Excellent - New condition',
    'good' => 'Good - Lightly used',
    'fair' => 'Fair - Shows wear but functional',
    'poor' => 'Poor - Needs replacement soon'
];

// Initialize error variables
$name_err = $description_err = $category_id_err = $quantity_err = $quality_err = '';

// Process form data when submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Validate name
    if (empty(trim($_POST["name"]))) {
        $name_err = "Please enter item name.";
    } else {
        $name = trim($_POST["name"]);
        // Check if item already exists with different ID
        $check_item = new Item($db);
        $check_item->name = $name;
        $check_item->category_id = $_POST["category_id"];
        if ($check_item->itemExists() && $check_item->id != $item_id) {
            $name_err = "An item with this name already exists in the selected category.";
        }
    }
    
    // Validate description
    if (empty(trim($_POST["description"]))) {
        $description_err = "Please enter item description.";
    } else {
        $description = trim($_POST["description"]);
    }
    
    // Validate category
    if (empty($_POST["category_id"])) {
        $category_id_err = "Please select a category.";
    } else {
        $category_id = $_POST["category_id"];
    }
    
    // Validate quantity
    if (empty($_POST["quantity"]) || !is_numeric($_POST["quantity"]) || $_POST["quantity"] < 1) {
        $quantity_err = "Please enter a valid quantity (minimum 1).";
    } else {
        $new_quantity = $_POST["quantity"];
        // Check if new quantity is less than currently borrowed items
        $borrowed_count = $quantity - $available_quantity;
        if ($new_quantity < $borrowed_count) {
            $quantity_err = "Cannot set quantity to $new_quantity. There are $borrowed_count items currently borrowed.";
        } else {
            $quantity = $new_quantity;
        }
    }
    
    // Validate quality
    if (empty($_POST["quality"])) {
        $quality_err = "Please select quality status.";
    } else {
        $quality = $_POST["quality"];
    }
    
    // Validate last check date
    $last_check_date = $_POST["last_check_date"] ?: date('Y-m-d');
    
    // Check input errors before updating
    if (empty($name_err) && empty($description_err) && empty($category_id_err) && empty($quantity_err) && empty($quality_err)) {
        
        // Set item properties
        $item->name = $name;
        $item->description = $description;
        $item->category_id = $category_id;
        $item->quantity = $quantity;
        $item->quality = $quality;
        $item->last_check_date = $last_check_date;
        
        // Attempt to update item
        if ($item->update()) {
            $_SESSION['success_message'] = "Item '$name' updated successfully!";
            header("Location: manage.php");
            exit();
        } else {
            $_SESSION['error_message'] = "Something went wrong. Please try again.";
        }
    }
}

// Set page variables for header
$pageTitle = "Edit Item";
$pageDescription = "Edit sport equipment details";
$pageIcon = "fas fa-edit";

// Include header
require_once '../../includes/header.php';
?>

<div class="container-fluid">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card shadow">
                <div class="card-header bg-warning text-white py-3">
                    <h5 class="m-0">
                        <i class="<?php echo $pageIcon; ?> me-2"></i><?php echo $pageTitle; ?>
                    </h5>
                </div>
                <div class="card-body">
                    <?php if (isset($_SESSION['error_message'])): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="fas fa-exclamation-circle me-2"></i>
                            <?php echo $_SESSION['error_message']; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                        <?php unset($_SESSION['error_message']); ?>
                    <?php endif; ?>
                    
                    <!-- Item Status Card -->
                    <div class="card mb-4">
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <h6 class="text-muted">Current Status</h6>
                                    <div class="d-flex align-items-center mb-2">
                                        <span class="badge bg-<?php echo $available_quantity > 0 ? 'success' : 'danger'; ?> me-2">
                                            <?php echo $available_quantity; ?> available
                                        </span>
                                        of <?php echo $quantity; ?> total
                                    </div>
                                    <div class="d-flex align-items-center">
                                        <span class="badge bg-<?php 
                                            echo $quality === 'excellent' ? 'success' : 
                                                 ($quality === 'good' ? 'primary' : 
                                                 ($quality === 'fair' ? 'warning' : 'danger')); 
                                        ?> me-2">
                                            <?php echo ucfirst($quality); ?>
                                        </span>
                                        quality
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <h6 class="text-muted">Usage Statistics</h6>
                                    <div class="progress mb-2" style="height: 20px;">
                                        <?php 
                                            $usage_percentage = $quantity > 0 ? (($quantity - $available_quantity) / $quantity) * 100 : 0;
                                            $usage_class = $usage_percentage > 75 ? 'danger' : ($usage_percentage > 50 ? 'warning' : 'success');
                                        ?>
                                        <div class="progress-bar bg-<?php echo $usage_class; ?>" 
                                             role="progressbar" 
                                             style="width: <?php echo $usage_percentage; ?>%"
                                             aria-valuenow="<?php echo $usage_percentage; ?>" 
                                             aria-valuemin="0" 
                                             aria-valuemax="100">
                                            <?php echo number_format($usage_percentage, 1); ?>%
                                        </div>
                                    </div>
                                    <small class="text-muted"><?php echo ($quantity - $available_quantity); ?> items currently borrowed</small>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]) . '?id=' . $item_id; ?>" method="post" id="editItemForm">
                        <div class="row">
                            <!-- Left Column -->
                            <div class="col-md-6">
                                <!-- Item Name -->
                                <div class="mb-3">
                                    <label for="name" class="form-label">
                                        <i class="fas fa-tag me-1 text-primary"></i>Item Name *
                                    </label>
                                    <input type="text" class="form-control <?php echo (!empty($name_err)) ? 'is-invalid' : ''; ?>" 
                                           id="name" name="name" value="<?php echo htmlspecialchars($name); ?>" 
                                           placeholder="e.g., Basketball, Volleyball Net" required>
                                    <div class="invalid-feedback">
                                        <?php echo $name_err; ?>
                                    </div>
                                </div>
                                
                                <!-- Category -->
                                <div class="mb-3">
                                    <label for="category_id" class="form-label">
                                        <i class="fas fa-folder me-1 text-primary"></i>Category *
                                    </label>
                                    <select class="form-select <?php echo (!empty($category_id_err)) ? 'is-invalid' : ''; ?>" 
                                            id="category_id" name="category_id" required>
                                        <option value="">Select Category</option>
                                        <?php foreach ($categories as $category): ?>
                                            <option value="<?php echo $category['id']; ?>" 
                                                <?php echo ($category_id == $category['id']) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($category['name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <div class="invalid-feedback">
                                        <?php echo $category_id_err; ?>
                                    </div>
                                </div>
                                
                                <!-- Quantity -->
                                <div class="mb-3">
                                    <label for="quantity" class="form-label">
                                        <i class="fas fa-boxes me-1 text-primary"></i>Total Quantity *
                                    </label>
                                    <input type="number" class="form-control <?php echo (!empty($quantity_err)) ? 'is-invalid' : ''; ?>" 
                                           id="quantity" name="quantity" value="<?php echo $quantity; ?>" 
                                           min="<?php echo max(1, $quantity - $available_quantity); ?>" 
                                           max="1000" placeholder="Enter quantity" required>
                                    <div class="invalid-feedback">
                                        <?php echo $quantity_err; ?>
                                    </div>
                                    <div class="form-text">
                                        Minimum: <?php echo max(1, $quantity - $available_quantity); ?> 
                                        (<?php echo ($quantity - $available_quantity); ?> currently borrowed)
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Right Column -->
                            <div class="col-md-6">
                                <!-- Quality -->
                                <div class="mb-3">
                                    <label for="quality" class="form-label">
                                        <i class="fas fa-star me-1 text-primary"></i>Quality Condition *
                                    </label>
                                    <select class="form-select <?php echo (!empty($quality_err)) ? 'is-invalid' : ''; ?>" 
                                            id="quality" name="quality" required>
                                        <option value="">Select Quality</option>
                                        <?php foreach ($quality_options as $value => $label): ?>
                                            <option value="<?php echo $value; ?>" 
                                                <?php echo ($quality == $value) ? 'selected' : ''; ?>>
                                                <?php echo $label; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <div class="invalid-feedback">
                                        <?php echo $quality_err; ?>
                                    </div>
                                </div>
                                
                                <!-- Last Check Date -->
                                <div class="mb-3">
                                    <label for="last_check_date" class="form-label">
                                        <i class="fas fa-calendar-check me-1 text-primary"></i>Last Quality Check
                                    </label>
                                    <input type="date" class="form-control" 
                                           id="last_check_date" name="last_check_date" 
                                           value="<?php echo $last_check_date; ?>">
                                    <div class="form-text">Date when item was last inspected</div>
                                </div>
                                
                                <!-- Available Quantity (Readonly) -->
                                <div class="mb-3">
                                    <label class="form-label">
                                        <i class="fas fa-check-circle me-1 text-primary"></i>Available Quantity
                                    </label>
                                    <input type="text" class="form-control" 
                                           value="<?php echo $available_quantity; ?> available" 
                                           readonly>
                                    <div class="form-text">This updates automatically when items are borrowed/returned</div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Description -->
                        <div class="row">
                            <div class="col-12">
                                <div class="mb-3">
                                    <label for="description" class="form-label">
                                        <i class="fas fa-align-left me-1 text-primary"></i>Description *
                                    </label>
                                    <textarea class="form-control <?php echo (!empty($description_err)) ? 'is-invalid' : ''; ?>" 
                                              id="description" name="description" rows="4" 
                                              placeholder="Describe the item, including brand, specifications, or special features..." 
                                              required><?php echo htmlspecialchars($description); ?></textarea>
                                    <div class="invalid-feedback">
                                        <?php echo $description_err; ?>
                                    </div>
                                    <div class="form-text">Maximum 500 characters</div>
                                    <div class="text-end">
                                        <span id="charCount"><?php echo strlen($description); ?></span>/500 characters
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Form Actions -->
                        <div class="row mt-4">
                            <div class="col-12">
                                <div class="d-flex justify-content-between">
                                    <a href="manage.php" class="btn btn-secondary">
                                        <i class="fas fa-arrow-left me-2"></i>Back to Manage
                                    </a>
                                    <div>
                                        <a href="view.php?id=<?php echo $item_id; ?>" class="btn btn-info me-2">
                                            <i class="fas fa-eye me-2"></i>View Item
                                        </a>
                                        <button type="reset" class="btn btn-outline-secondary me-2">
                                            <i class="fas fa-redo me-2"></i>Reset Changes
                                        </button>
                                        <button type="submit" class="btn btn-success">
                                            <i class="fas fa-save me-2"></i>Update Item
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Quick Actions Card -->
            <div class="card shadow mt-4">
                <div class="card-header bg-info text-white">
                    <h6 class="m-0">
                        <i class="fas fa-bolt me-2"></i>Quick Actions
                    </h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <a href="../transactions/borrow.php?item_id=<?php echo $item_id; ?>" class="btn btn-outline-primary w-100">
                                <i class="fas fa-hand-holding me-2"></i>Borrow This Item
                            </a>
                        </div>
                        <div class="col-md-6 mb-3">
                            <a href="../transactions/history.php?item_id=<?php echo $item_id; ?>" class="btn btn-outline-info w-100">
                                <i class="fas fa-history me-2"></i>View Borrow History
                            </a>
                        </div>
                        <div class="col-md-6 mb-3">
                            <a href="../reports/quality.php?item_id=<?php echo $item_id; ?>" class="btn btn-outline-warning w-100">
                                <i class="fas fa-clipboard-check me-2"></i>Quality Reports
                            </a>
                        </div>
                        <div class="col-md-6 mb-3">
                            <button type="button" class="btn btn-outline-danger w-100" data-bs-toggle="modal" data-bs-target="#deleteModal">
                                <i class="fas fa-trash me-2"></i>Delete Item
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Delete Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Confirm Delete</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete <strong><?php echo htmlspecialchars($name); ?></strong>?</p>
                <?php if (($quantity - $available_quantity) > 0): ?>
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        Warning: There are <?php echo ($quantity - $available_quantity); ?> items currently borrowed. 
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

<style>
    .card {
        border: none;
        border-radius: 15px;
    }
    
    .card-header {
        border-radius: 15px 15px 0 0 !important;
    }
    
    .form-label {
        font-weight: 600;
        color: #495057;
        margin-bottom: 0.5rem;
    }
    
    .form-control, .form-select {
        border-radius: 8px;
        padding: 12px;
        border: 2px solid #e9ecef;
        transition: all 0.3s ease;
    }
    
    .form-control:focus, .form-select:focus {
        border-color: #3498db;
        box-shadow: 0 0 0 0.2rem rgba(52, 152, 219, 0.25);
    }
    
    .btn {
        border-radius: 8px;
        padding: 10px 20px;
        font-weight: 600;
        transition: all 0.3s ease;
    }
    
    .btn-success {
        background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
        border: none;
    }
    
    .btn-success:hover {
        background: linear-gradient(135deg, #218838 0%, #1aa179 100%);
        transform: translateY(-2px);
    }
    
    .progress {
        border-radius: 10px;
    }
    
    #charCount {
        font-weight: 600;
        color: #6c757d;
    }
    
    textarea {
        resize: vertical;
        min-height: 120px;
    }
    
    .form-text {
        font-size: 0.85rem;
        color: #6c757d;
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const form = document.getElementById('editItemForm');
        const description = document.getElementById('description');
        const charCount = document.getElementById('charCount');
        const quantityInput = document.getElementById('quantity');
        
        // Character counter for description
        description.addEventListener('input', function() {
            const length = this.value.length;
            charCount.textContent = length;
            
            if (length > 500) {
                charCount.style.color = '#dc3545';
            } else {
                charCount.style.color = '#6c757d';
            }
        });
        
        // Form validation
        form.addEventListener('submit', function(e) {
            let isValid = true;
            
            // Validate name
            const name = document.getElementById('name');
            if (!name.value.trim()) {
                name.classList.add('is-invalid');
                isValid = false;
            }
            
            // Validate category
            const category = document.getElementById('category_id');
            if (!category.value) {
                category.classList.add('is-invalid');
                isValid = false;
            }
            
            // Validate quantity
            if (!quantityInput.value || quantityInput.value < 1) {
                quantityInput.classList.add('is-invalid');
                isValid = false;
            }
            
            // Validate quality
            const quality = document.getElementById('quality');
            if (!quality.value) {
                quality.classList.add('is-invalid');
                isValid = false;
            }
            
            // Validate description
            if (!description.value.trim()) {
                description.classList.add('is-invalid');
                isValid = false;
            }
            
            if (!isValid) {
                e.preventDefault();
                
                // Scroll to first error
                const firstError = form.querySelector('.is-invalid');
                if (firstError) {
                    firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            }
        });
        
        // Clear validation on input
        const inputs = form.querySelectorAll('input, select, textarea');
        inputs.forEach(input => {
            input.addEventListener('input', function() {
                this.classList.remove('is-invalid');
            });
        });
        
        // Set today's date as default for last check date if empty
        const lastCheckDate = document.getElementById('last_check_date');
        if (!lastCheckDate.value) {
            lastCheckDate.valueAsDate = new Date();
        }
    });
</script>

<?php
// Include footer
require_once '../../includes/footer.php';
?>