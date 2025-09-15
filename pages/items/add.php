<?php
/**
 * Add Item Page
 * Sport Center Management System
 * 
 * This page allows managers to add new sport equipment items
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

// Initialize variables
$name = $description = $category_id = $quantity = $quality = $last_check_date = '';
$name_err = $description_err = $category_id_err = $quantity_err = $quality_err = '';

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

// Process form data when submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Validate name
    if (empty(trim($_POST["name"]))) {
        $name_err = "Please enter item name.";
    } else {
        $name = trim($_POST["name"]);
        $item->name = $name;
        
        // Check if item already exists (we'll check with category later)
        if ($item->itemExists()) {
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
        $quantity = $_POST["quantity"];
    }
    
    // Validate quality
    if (empty($_POST["quality"])) {
        $quality_err = "Please select quality status.";
    } else {
        $quality = $_POST["quality"];
    }
    
    // Validate last check date
    $last_check_date = $_POST["last_check_date"] ?: date('Y-m-d');
    
    // Check input errors before inserting
    if (empty($name_err) && empty($description_err) && empty($category_id_err) && empty($quantity_err) && empty($quality_err)) {
        
        // Set item properties
        $item->name = $name;
        $item->description = $description;
        $item->category_id = $category_id;
        $item->quantity = $quantity;
        $item->available_quantity = $quantity; // New items are fully available
        $item->quality = $quality;
        $item->last_check_date = $last_check_date;
        
        // Attempt to create item
        if ($item->create()) {
            $_SESSION['success_message'] = "Item '$name' added successfully!";
            header("Location: manage.php");
            exit();
        } else {
            $_SESSION['error_message'] = "Something went wrong. Please try again.";
        }
    }
}

// Set page variables for header
$pageTitle = "Add New Item";
$pageDescription = "Add new sport equipment to inventory";
$pageIcon = "fas fa-plus-circle";

// Include header
require_once '../../includes/header.php';
?>

<div class="container-fluid">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card shadow">
                <div class="card-header bg-primary text-white py-3">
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
                    
                    <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post" id="addItemForm">
                        <div class="row">
                            <!-- Left Column -->
                            <div class="col-md-6">
                                <!-- Item Name -->
                                <div class="mb-3">
                                    <label for="name" class="form-label">
                                        <i class="fas fa-tag me-1 text-primary"></i>Item Name *
                                    </label>
                                    <input type="text" class="form-control <?php echo (!empty($name_err)) ? 'is-invalid' : ''; ?>" 
                                           id="name" name="name" value="<?php echo $name; ?>" 
                                           placeholder="e.g., Basketball, Volleyball Net" required>
                                    <div class="invalid-feedback">
                                        <?php echo $name_err; ?>
                                    </div>
                                    <div class="form-text">Enter a descriptive name for the item</div>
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
                                        <i class="fas fa-boxes me-1 text-primary"></i>Quantity *
                                    </label>
                                    <input type="number" class="form-control <?php echo (!empty($quantity_err)) ? 'is-invalid' : ''; ?>" 
                                           id="quantity" name="quantity" value="<?php echo $quantity; ?>" 
                                           min="1" max="1000" placeholder="Enter quantity" required>
                                    <div class="invalid-feedback">
                                        <?php echo $quantity_err; ?>
                                    </div>
                                    <div class="form-text">Total number of this item in inventory</div>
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
                                           value="<?php echo $last_check_date ?: date('Y-m-d'); ?>">
                                    <div class="form-text">Date when item was last inspected</div>
                                </div>
                                
                                <!-- Preview Card -->
                                <div class="card mt-4">
                                    <div class="card-header bg-light">
                                        <h6 class="m-0">
                                            <i class="fas fa-eye me-2"></i>Item Preview
                                        </h6>
                                    </div>
                                    <div class="card-body">
                                        <div id="itemPreview" class="text-center">
                                            <div class="item-preview-icon mb-2">
                                                <i class="fas fa-basketball fa-2x text-muted"></i>
                                            </div>
                                            <p class="text-muted mb-0">Fill the form to see preview</p>
                                        </div>
                                    </div>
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
                                              required><?php echo $description; ?></textarea>
                                    <div class="invalid-feedback">
                                        <?php echo $description_err; ?>
                                    </div>
                                    <div class="form-text">Maximum 500 characters</div>
                                    <div class="text-end">
                                        <span id="charCount">0</span>/500 characters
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
                                        <button type="reset" class="btn btn-outline-secondary me-2">
                                            <i class="fas fa-redo me-2"></i>Reset
                                        </button>
                                        <button type="submit" class="btn btn-success">
                                            <i class="fas fa-save me-2"></i>Add Item
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Quick Tips Card -->
            <div class="card shadow mt-4">
                <div class="card-header bg-info text-white">
                    <h6 class="m-0">
                        <i class="fas fa-lightbulb me-2"></i>Quick Tips
                    </h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <ul class="list-unstyled">
                                <li class="mb-2">
                                    <i class="fas fa-check-circle text-success me-2"></i>
                                    Use descriptive names for easy searching
                                </li>
                                <li class="mb-2">
                                    <i class="fas fa-check-circle text-success me-2"></i>
                                    Select the most appropriate category
                                </li>
                                <li class="mb-2">
                                    <i class="fas fa-check-circle text-success me-2"></i>
                                    Be accurate with quantity counts
                                </li>
                            </ul>
                        </div>
                        <div class="col-md-6">
                            <ul class="list-unstyled">
                                <li class="mb-2">
                                    <i class="fas fa-check-circle text-success me-2"></i>
                                    Update quality status regularly
                                </li>
                                <li class="mb-2">
                                    <i class="fas fa-check-circle text-success me-2"></i>
                                    Include detailed descriptions
                                </li>
                                <li class="mb-2">
                                    <i class="fas fa-check-circle text-success me-2"></i>
                                    Set realistic check dates
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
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
    
    .item-preview-icon {
        width: 60px;
        height: 60px;
        background-color: #f8f9fa;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto;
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
        const form = document.getElementById('addItemForm');
        const description = document.getElementById('description');
        const charCount = document.getElementById('charCount');
        const itemPreview = document.getElementById('itemPreview');
        const categorySelect = document.getElementById('category_id');
        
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
        
        // Update preview based on form inputs
        function updatePreview() {
            const name = document.getElementById('name').value;
            const category = categorySelect.options[categorySelect.selectedIndex].text;
            const quality = document.getElementById('quality').value;
            
            if (name) {
                let html = `
                    <div class="text-start">
                        <h6 class="fw-bold">${name}</h6>
                        <div class="mb-2">
                            <span class="badge bg-secondary">${category || 'No category'}</span>
                `;
                
                if (quality) {
                    const qualityClass = {
                        'excellent': 'success',
                        'good': 'primary',
                        'fair': 'warning',
                        'poor': 'danger'
                    }[quality] || 'secondary';
                    
                    html += `<span class="badge bg-${qualityClass} ms-2">${quality.charAt(0).toUpperCase() + quality.slice(1)}</span>`;
                }
                
                html += `</div><p class="text-muted small">Preview will update as you type</p></div>`;
                itemPreview.innerHTML = html;
            } else {
                itemPreview.innerHTML = `
                    <div class="item-preview-icon mb-2">
                        <i class="fas fa-basketball fa-2x text-muted"></i>
                    </div>
                    <p class="text-muted mb-0">Fill the form to see preview</p>
                `;
            }
        }
        
        // Add event listeners for preview updates
        document.getElementById('name').addEventListener('input', updatePreview);
        categorySelect.addEventListener('change', updatePreview);
        document.getElementById('quality').addEventListener('change', updatePreview);
        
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
            const quantity = document.getElementById('quantity');
            if (!quantity.value || quantity.value < 1) {
                quantity.classList.add('is-invalid');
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
        
        // Set today's date as default for last check date
        if (!document.getElementById('last_check_date').value) {
            document.getElementById('last_check_date').valueAsDate = new Date();
        }
        
        // Initialize character count
        charCount.textContent = description.value.length;
    });
</script>

<?php
// Include footer
require_once '../../includes/footer.php';
?>