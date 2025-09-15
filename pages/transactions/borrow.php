<?php
/**
 * Borrow Item Page
 * Sport Center Management System
 * 
 * This page allows users to borrow sport equipment items
 */

// Include authentication check
require_once '../../includes/auth_check.php';

// Include database and classes
require_once '../../config/database.php';
require_once '../../classes/Item.php';
require_once '../../classes/Transaction.php';
require_once '../../classes/User.php';

// Create database connection
$database = new Database();
$db = $database->getConnection();

// Initialize objects
$item = new Item($db);
$transaction = new Transaction($db);
$user = new User($db);

// Check if user can borrow items
if (!$user->canBorrowItems()) {
    $_SESSION['error_message'] = "You are not authorized to borrow items.";
    header("Location: ../dashboard.php");
    exit();
}

// Get user's current borrowings count
$currentBorrowings = $user->getCurrentBorrowingsCount();

// Check if user has reached borrowing limit
$maxBorrowings = 5; // Maximum items per user
if ($currentBorrowings >= $maxBorrowings) {
    $_SESSION['error_message'] = "You have reached the maximum borrowing limit of $maxBorrowings items.";
    header("Location: ../items/view.php");
    exit();
}

// Initialize variables
$item_id = isset($_GET['item_id']) ? $_GET['item_id'] : '';
$quantity = 1;
$due_date = date('Y-m-d', strtotime('+7 days')); // Default 7 days from now
$notes = '';

$item_err = $quantity_err = $due_date_err = '';

// If item_id is provided, load the item
if (!empty($item_id)) {
    $item->id = $item_id;
    if (!$item->readOne()) {
        $_SESSION['error_message'] = "Item not found.";
        header("Location: ../items/view.php");
        exit();
    }
    
    // Check if item is available
    if ($item->available_quantity < 1) {
        $_SESSION['error_message'] = "This item is currently out of stock.";
        header("Location: ../items/view.php?id=" . $item_id);
        exit();
    }
}

// Get available items for dropdown
$availableItems = $item->readAvailable();
$availableItems = $availableItems->fetchAll(PDO::FETCH_ASSOC);

// Process form data when submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Validate item
    if (empty($_POST["item_id"])) {
        $item_err = "Please select an item to borrow.";
    } else {
        $item_id = $_POST["item_id"];
        $item->id = $item_id;
        
        if (!$item->readOne()) {
            $item_err = "Selected item not found.";
        } elseif ($item->available_quantity < 1) {
            $item_err = "This item is currently out of stock.";
        }
    }
    
    // Validate quantity
    if (empty($_POST["quantity"]) || !is_numeric($_POST["quantity"]) || $_POST["quantity"] < 1) {
        $quantity_err = "Please enter a valid quantity (minimum 1).";
    } else {
        $quantity = $_POST["quantity"];
        
        if ($item->available_quantity !== null && $quantity > $item->available_quantity) {
            $quantity_err = "Only {$item->available_quantity} items available. You requested {$quantity}.";
        }
        
        if ($quantity > 10) {
            $quantity_err = "Maximum 10 items per transaction.";
        }
        
        // Check if this would exceed user's borrowing limit
        $remainingSlots = $maxBorrowings - $currentBorrowings;
        if ($quantity > $remainingSlots) {
            $quantity_err = "You can only borrow $remainingSlots more items (limit: $maxBorrowings).";
        }
    }
    
    // Validate due date
    if (empty($_POST["due_date"])) {
        $due_date_err = "Please select a due date.";
    } else {
        $due_date = $_POST["due_date"];
        
        $minDate = date('Y-m-d', strtotime('+1 day'));
        $maxDate = date('Y-m-d', strtotime('+30 days'));
        
        if ($due_date < $minDate) {
            $due_date_err = "Due date must be at least 1 day from today.";
        } elseif ($due_date > $maxDate) {
            $due_date_err = "Due date cannot be more than 30 days from today.";
        }
    }
    
    // Get notes
    $notes = trim($_POST["notes"]);
    
    // Check input errors before creating transaction
    if (empty($item_err) && empty($quantity_err) && empty($due_date_err)) {
        
        // Set transaction properties
        $transaction->item_id = $item_id;
        $transaction->user_id = $_SESSION['user_id'];
        $transaction->quantity = $quantity;
        $transaction->due_date = $due_date;
        $transaction->notes = $notes;
        
        // Attempt to create transaction
        try {
            if ($transaction->create()) {
                $_SESSION['success_message'] = "Successfully borrowed {$quantity} " . ($quantity > 1 ? 'items' : 'item') . ". Due date: " . date('M j, Y', strtotime($due_date));
                
                // Log the activity
                $user->logUserActivity("Borrowed item", "Item: {$item->name}, Quantity: {$quantity}, Due: {$due_date}");
                
                header("Location: history.php");
                exit();
            }
        } catch (Exception $e) {
            $_SESSION['error_message'] = $e->getMessage();
        }
    }
}

// Set page variables for header
$pageTitle = "Borrow Item";
$pageDescription = "Borrow sport equipment from inventory";
$pageIcon = "fas fa-hand-holding";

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
                    
                    <!-- User Status Card -->
                    <div class="card mb-4 bg-light">
                        <div class="card-body">
                            <div class="row text-center">
                                <div class="col-md-4">
                                    <h4 class="text-primary mb-0"><?php echo $currentBorrowings; ?></h4>
                                    <small class="text-muted">Currently Borrowed</small>
                                </div>
                                <div class="col-md-4">
                                    <h4 class="text-success mb-0"><?php echo $maxBorrowings - $currentBorrowings; ?></h4>
                                    <small class="text-muted">Can Still Borrow</small>
                                </div>
                                <div class="col-md-4">
                                    <h4 class="text-info mb-0"><?php echo $maxBorrowings; ?></h4>
                                    <small class="text-muted">Maximum Limit</small>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post" id="borrowForm">
                        <div class="row">
                            <!-- Left Column -->
                            <div class="col-md-6">
                                <!-- Item Selection -->
                                <div class="mb-3">
                                    <label for="item_id" class="form-label">
                                        <i class="fas fa-basketball me-1 text-primary"></i>Select Item *
                                    </label>
                                    <select class="form-select <?php echo (!empty($item_err)) ? 'is-invalid' : ''; ?>" 
                                            id="item_id" name="item_id" required>
                                        <option value="">Choose an item...</option>
                                        <?php foreach ($availableItems as $availableItem): ?>
                                            <option value="<?php echo $availableItem['id']; ?>" 
                                                <?php echo ($item_id == $availableItem['id']) ? 'selected' : ''; ?>
                                                data-quantity="<?php echo $availableItem['available_quantity']; ?>">
                                                <?php echo htmlspecialchars($availableItem['name']); ?> 
                                                (<?php echo $availableItem['available_quantity']; ?> available)
                                                - <?php echo htmlspecialchars($availableItem['category_name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <div class="invalid-feedback">
                                        <?php echo $item_err; ?>
                                    </div>
                                </div>
                                
                                <!-- Quantity -->
                                <div class="mb-3">
                                    <label for="quantity" class="form-label">
                                        <i class="fas fa-boxes me-1 text-primary"></i>Quantity *
                                    </label>
                                    <input type="number" class="form-control <?php echo (!empty($quantity_err)) ? 'is-invalid' : ''; ?>" 
                                           id="quantity" name="quantity" value="<?php echo $quantity; ?>" 
                                           min="1" max="10" placeholder="How many items?" required>
                                    <div class="invalid-feedback">
                                        <?php echo $quantity_err; ?>
                                    </div>
                                    <div class="form-text">Maximum 10 items per transaction</div>
                                </div>
                            </div>
                            
                            <!-- Right Column -->
                            <div class="col-md-6">
                                <!-- Due Date -->
                                <div class="mb-3">
                                    <label for="due_date" class="form-label">
                                        <i class="fas fa-calendar-day me-1 text-primary"></i>Due Date *
                                    </label>
                                    <input type="date" class="form-control <?php echo (!empty($due_date_err)) ? 'is-invalid' : ''; ?>" 
                                           id="due_date" name="due_date" value="<?php echo $due_date; ?>" 
                                           min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>"
                                           max="<?php echo date('Y-m-d', strtotime('+30 days')); ?>" required>
                                    <div class="invalid-feedback">
                                        <?php echo $due_date_err; ?>
                                    </div>
                                    <div class="form-text">Items must be returned by this date</div>
                                </div>
                                
                                <!-- Notes -->
                                <div class="mb-3">
                                    <label for="notes" class="form-label">
                                        <i class="fas fa-sticky-note me-1 text-primary"></i>Notes (Optional)
                                    </label>
                                    <textarea class="form-control" id="notes" name="notes" rows="3" 
                                              placeholder="Any special instructions or reasons for borrowing..."><?php echo htmlspecialchars($notes); ?></textarea>
                                </div>
                                
                                <!-- Item Preview -->
                                <?php if (!empty($item_id) && $item->readOne()): ?>
                                <div class="card mt-3">
                                    <div class="card-header bg-light py-2">
                                        <h6 class="m-0">
                                            <i class="fas fa-eye me-2"></i>Selected Item
                                        </h6>
                                    </div>
                                    <div class="card-body py-2">
                                        <div class="d-flex align-items-center">
                                            <div class="item-icon bg-primary text-white rounded-circle me-2">
                                                <i class="fas fa-basketball"></i>
                                            </div>
                                            <div>
                                                <div class="fw-bold"><?php echo htmlspecialchars($item->name); ?></div>
                                                <small class="text-muted">
                                                    <?php echo $item->available_quantity; ?> available • 
                                                    <span class="badge bg-secondary"><?php echo htmlspecialchars($item->category_name); ?></span>
                                                </small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <!-- Terms and Conditions -->
                        <div class="row mt-3">
                            <div class="col-12">
                                <div class="form-check">
                                    <input class="form-check-input <?php echo (!empty($terms_err)) ? 'is-invalid' : ''; ?>" 
                                           type="checkbox" id="terms" name="terms" required>
                                    <label class="form-check-label" for="terms">
                                        I agree to the <a href="#" data-bs-toggle="modal" data-bs-target="#termsModal">Terms and Conditions</a> *
                                    </label>
                                    <div class="invalid-feedback">
                                        You must agree to the terms and conditions
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Form Actions -->
                        <div class="row mt-4">
                            <div class="col-12">
                                <div class="d-flex justify-content-between">
                                    <a href="<?php echo !empty($item_id) ? '../items/view.php?id=' . $item_id : '../items/view.php'; ?>" class="btn btn-secondary">
                                        <i class="fas fa-arrow-left me-2"></i>Back
                                    </a>
                                    <div>
                                        <button type="reset" class="btn btn-outline-secondary me-2">
                                            <i class="fas fa-redo me-2"></i>Reset
                                        </button>
                                        <button type="submit" class="btn btn-success">
                                            <i class="fas fa-check me-2"></i>Confirm Borrow
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Terms Modal -->
<div class="modal fade" id="termsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-file-contract me-2"></i>Borrowing Terms and Conditions
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="terms-content">
                    <h6>1. Borrowing Period</h6>
                    <p>Items must be returned by the specified due date. The maximum borrowing period is 30 days.</p>
                    
                    <h6>2. Responsibility</h6>
                    <p>You are responsible for the care and safe return of all borrowed equipment. Any damage or loss will be charged to your account.</p>
                    
                    <h6>3. Late Returns</h6>
                    <p>Late returns may result in temporary suspension of borrowing privileges. Repeated late returns may lead to permanent restrictions.</p>
                    
                    <h6>4. Quantity Limits</h6>
                    <p>Maximum 5 items total per user. Maximum 10 items per transaction.</p>
                    
                    <h6>5. Condition</h6>
                    <p>Equipment must be returned in the same condition as when borrowed, normal wear and tear excepted.</p>
                    
                    <h6>6. Liability</h6>
                    <p>The sports center is not liable for any injuries resulting from the use of borrowed equipment.</p>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary" data-bs-dismiss="modal">I Understand</button>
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
    
    .item-icon {
        width: 40px;
        height: 40px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.9rem;
    }
    
    .terms-content h6 {
        color: #3498db;
        margin-top: 1rem;
        margin-bottom: 0.5rem;
    }
    
    .terms-content p {
        color: #666;
        margin-bottom: 1rem;
    }
    
    .form-check-input {
        margin-top: 0.2rem;
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const form = document.getElementById('borrowForm');
        const itemSelect = document.getElementById('item_id');
        const quantityInput = document.getElementById('quantity');
        const dueDateInput = document.getElementById('due_date');
        
        // Update quantity max based on selected item
        itemSelect.addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            const availableQuantity = selectedOption.getAttribute('data-quantity');
            const userRemainingSlots = <?php echo $maxBorrowings - $currentBorrowings; ?>;
            
            if (availableQuantity) {
                const maxQuantity = Math.min(availableQuantity, userRemainingSlots, 10);
                quantityInput.setAttribute('max', maxQuantity);
                
                // Update help text
                const helpText = quantityInput.nextElementSibling;
                if (helpText && helpText.classList.contains('form-text')) {
                    helpText.textContent = `Maximum ${maxQuantity} items available for borrowing`;
                }
            }
        });
        
        // Initialize quantity limit
        if (itemSelect.value) {
            itemSelect.dispatchEvent(new Event('change'));
        }
        
        // Form validation
        form.addEventListener('submit', function(e) {
            let isValid = true;
            
            // Validate item selection
            if (!itemSelect.value) {
                itemSelect.classList.add('is-invalid');
                isValid = false;
            }
            
            // Validate quantity
            if (!quantityInput.value || quantityInput.value < 1 || quantityInput.value > quantityInput.max) {
                quantityInput.classList.add('is-invalid');
                isValid = false;
            }
            
            // Validate due date
            if (!dueDateInput.value) {
                dueDateInput.classList.add('is-invalid');
                isValid = false;
            }
            
            // Validate terms
            const termsCheckbox = document.getElementById('terms');
            if (!termsCheckbox.checked) {
                termsCheckbox.classList.add('is-invalid');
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
        
        // Terms checkbox validation
        document.getElementById('terms').addEventListener('change', function() {
            this.classList.remove('is-invalid');
        });
        
        // Set minimum due date to tomorrow
        const tomorrow = new Date();
        tomorrow.setDate(tomorrow.getDate() + 1);
        dueDateInput.min = tomorrow.toISOString().split('T')[0];
        
        // Set maximum due date to 30 days from now
        const maxDate = new Date();
        maxDate.setDate(maxDate.getDate() + 30);
        dueDateInput.max = maxDate.toISOString().split('T')[0];
    });
</script>

<?php
// Include footer
require_once '../../includes/footer.php';
?>