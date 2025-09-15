<?php
/**
 * Transaction Class
 * Sport Center Management System
 * 
 * This class handles borrowing and returning transactions of sport equipment
 */

class Transaction {
    // Database connection and table name
    private $conn;
    private $table_name = "transactions";
    
    // Transaction properties
    public $id;
    public $item_id;
    public $user_id;
    public $quantity;
    public $borrow_date;
    public $return_date;
    public $due_date;
    public $status;
    public $notes;
    public $created_at;
    
    // Joined properties
    public $item_name;
    public $user_name;
    public $category_name;
    
    // Constructor with database connection
    public function __construct($db) {
        $this->conn = $db;
    }
    
    // Create new transaction (borrow item)
    public function create() {
        try {
            // Check if item is available
            if (!$this->isItemAvailable()) {
                throw new Exception("Item is not available for borrowing.");
            }
            
            // Check if user can borrow more items
            if (!$this->canUserBorrow()) {
                throw new Exception("User has reached borrowing limit.");
            }
            
            // Insert query
            $query = "INSERT INTO " . $this->table_name . " 
                     (item_id, user_id, quantity, borrow_date, due_date, status, notes, created_at) 
                     VALUES (:item_id, :user_id, :quantity, NOW(), :due_date, 'borrowed', :notes, NOW())";
            
            // Prepare statement
            $stmt = $this->conn->prepare($query);
            
            // Sanitize inputs
            $this->item_id = htmlspecialchars(strip_tags($this->item_id));
            $this->user_id = htmlspecialchars(strip_tags($this->user_id));
            $this->quantity = htmlspecialchars(strip_tags($this->quantity));
            $this->due_date = htmlspecialchars(strip_tags($this->due_date));
            $this->notes = htmlspecialchars(strip_tags($this->notes));
            
            // Set default due date (7 days from now) if not provided
            if (empty($this->due_date)) {
                $this->due_date = date('Y-m-d', strtotime('+7 days'));
            }
            
            // Bind parameters
            $stmt->bindParam(":item_id", $this->item_id);
            $stmt->bindParam(":user_id", $this->user_id);
            $stmt->bindParam(":quantity", $this->quantity);
            $stmt->bindParam(":due_date", $this->due_date);
            $stmt->bindParam(":notes", $this->notes);
            
            // Execute query
            if ($stmt->execute()) {
                $this->id = $this->conn->lastInsertId();
                
                // Update item available quantity
                if ($this->updateItemQuantity(-$this->quantity)) {
                    return true;
                } else {
                    // Rollback transaction if item update fails
                    $this->delete();
                    throw new Exception("Failed to update item quantity.");
                }
            }
            
            return false;
            
        } catch (Exception $e) {
            throw new Exception("Transaction creation failed: " . $e->getMessage());
        }
    }
    
    // Check if item is available for borrowing
    private function isItemAvailable() {
        $query = "SELECT available_quantity FROM items WHERE id = :item_id AND available_quantity >= :quantity";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":item_id", $this->item_id);
        $stmt->bindParam(":quantity", $this->quantity);
        $stmt->execute();
        
        return $stmt->rowCount() > 0;
    }
    
    // Check if user can borrow more items
    private function canUserBorrow() {
        // Get user's current borrowings count
        $query = "SELECT COUNT(*) as count FROM " . $this->table_name . " 
                 WHERE user_id = :user_id AND status = 'borrowed'";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $this->user_id);
        $stmt->execute();
        
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $current_borrowings = $result['count'] ?? 0;
        
        // Maximum 5 items per user (configurable)
        $max_borrowings = 5;
        
        return $current_borrowings < $max_borrowings;
    }
    
    // Update item quantity
    private function updateItemQuantity($quantity_change) {
        $query = "UPDATE items SET available_quantity = available_quantity + :change WHERE id = :item_id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":change", $quantity_change);
        $stmt->bindParam(":item_id", $this->item_id);
        
        return $stmt->execute();
    }
    
    // Return item (update transaction status)
    public function returnItem() {
        try {
            // Check if transaction exists and is not already returned
            if (!$this->isValidForReturn()) {
                throw new Exception("Transaction is not valid for return.");
            }
            
            // Update query
            $query = "UPDATE " . $this->table_name . " 
                     SET return_date = NOW(), status = 'returned' 
                     WHERE id = :id AND status = 'borrowed'";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":id", $this->id);
            
            if ($stmt->execute() && $stmt->rowCount() > 0) {
                // Update item available quantity
                if ($this->updateItemQuantity($this->quantity)) {
                    return true;
                } else {
                    // Rollback return status if item update fails
                    $this->revertReturnStatus();
                    throw new Exception("Failed to update item quantity.");
                }
            }
            
            return false;
            
        } catch (Exception $e) {
            throw new Exception("Return operation failed: " . $e->getMessage());
        }
    }
    
    // Check if transaction is valid for return
    private function isValidForReturn() {
        $query = "SELECT quantity FROM " . $this->table_name . " 
                 WHERE id = :id AND status = 'borrowed'";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $this->id);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            $this->quantity = $row['quantity'];
            return true;
        }
        
        return false;
    }
    
    // Revert return status (for rollback)
    private function revertReturnStatus() {
        $query = "UPDATE " . $this->table_name . " 
                 SET return_date = NULL, status = 'borrowed' 
                 WHERE id = :id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $this->id);
        $stmt->execute();
    }
    
    // Get transaction by ID
    public function readOne() {
        $query = "SELECT t.*, i.name as item_name, u.username as user_name, u.full_name, c.name as category_name 
                 FROM " . $this->table_name . " t 
                 LEFT JOIN items i ON t.item_id = i.id 
                 LEFT JOIN users u ON t.user_id = u.id 
                 LEFT JOIN categories c ON i.category_id = c.id 
                 WHERE t.id = :id 
                 LIMIT 1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $this->id);
        $stmt->execute();
        
        if ($stmt->rowCount() == 1) {
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Set transaction properties
            $this->item_id = $row['item_id'];
            $this->user_id = $row['user_id'];
            $this->quantity = $row['quantity'];
            $this->borrow_date = $row['borrow_date'];
            $this->return_date = $row['return_date'];
            $this->due_date = $row['due_date'];
            $this->status = $row['status'];
            $this->notes = $row['notes'];
            $this->created_at = $row['created_at'];
            
            // Set joined properties
            $this->item_name = $row['item_name'];
            $this->user_name = $row['full_name'] ?: $row['user_name'];
            $this->category_name = $row['category_name'];
            
            return true;
        }
        
        return false;
    }
    
    // Get all transactions
    public function readAll() {
        $query = "SELECT t.*, i.name as item_name, u.username as user_name, u.full_name, c.name as category_name 
                 FROM " . $this->table_name . " t 
                 LEFT JOIN items i ON t.item_id = i.id 
                 LEFT JOIN users u ON t.user_id = u.id 
                 LEFT JOIN categories c ON i.category_id = c.id 
                 ORDER BY t.created_at DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        
        return $stmt;
    }
    
    // Get transactions by user
    public function readByUser($user_id) {
        $query = "SELECT t.*, i.name as item_name, u.username as user_name, u.full_name, c.name as category_name 
                 FROM " . $this->table_name . " t 
                 LEFT JOIN items i ON t.item_id = i.id 
                 LEFT JOIN users u ON t.user_id = u.id 
                 LEFT JOIN categories c ON i.category_id = c.id 
                 WHERE t.user_id = :user_id 
                 ORDER BY t.created_at DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $user_id);
        $stmt->execute();
        
        return $stmt;
    }
    
    // Get transactions by item
    public function readByItem($item_id) {
        $query = "SELECT t.*, i.name as item_name, u.username as user_name, u.full_name, c.name as category_name 
                 FROM " . $this->table_name . " t 
                 LEFT JOIN items i ON t.item_id = i.id 
                 LEFT JOIN users u ON t.user_id = u.id 
                 LEFT JOIN categories c ON i.category_id = c.id 
                 WHERE t.item_id = :item_id 
                 ORDER BY t.created_at DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":item_id", $item_id);
        $stmt->execute();
        
        return $stmt;
    }
    
    // Get current borrowings (not returned)
    public function readCurrentBorrowings() {
        $query = "SELECT t.*, i.name as item_name, u.username as user_name, u.full_name, c.name as category_name 
                 FROM " . $this->table_name . " t 
                 LEFT JOIN items i ON t.item_id = i.id 
                 LEFT JOIN users u ON t.user_id = u.id 
                 LEFT JOIN categories c ON i.category_id = c.id 
                 WHERE t.status = 'borrowed' 
                 ORDER BY t.due_date ASC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        
        return $stmt;
    }
    
    // Get overdue transactions
    public function readOverdue() {
        $query = "SELECT t.*, i.name as item_name, u.username as user_name, u.full_name, c.name as category_name 
                 FROM " . $this->table_name . " t 
                 LEFT JOIN items i ON t.item_id = i.id 
                 LEFT JOIN users u ON t.user_id = u.id 
                 LEFT JOIN categories c ON i.category_id = c.id 
                 WHERE t.status = 'borrowed' AND t.due_date < CURDATE() 
                 ORDER BY t.due_date ASC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        
        return $stmt;
    }
    
    // Search transactions
    public function search($search_term) {
        $query = "SELECT t.*, i.name as item_name, u.username as user_name, u.full_name, c.name as category_name 
                 FROM " . $this->table_name . " t 
                 LEFT JOIN items i ON t.item_id = i.id 
                 LEFT JOIN users u ON t.user_id = u.id 
                 LEFT JOIN categories c ON i.category_id = c.id 
                 WHERE i.name LIKE :search_term OR u.username LIKE :search_term OR u.full_name LIKE :search_term 
                 ORDER BY t.created_at DESC";
        
        $stmt = $this->conn->prepare($query);
        
        // Add wildcards to search term
        $search_term = "%{$search_term}%";
        $stmt->bindParam(":search_term", $search_term);
        $stmt->execute();
        
        return $stmt;
    }
    
    // Get transactions by date range
    public function readByDateRange($start_date, $end_date) {
        $query = "SELECT t.*, i.name as item_name, u.username as user_name, u.full_name, c.name as category_name 
                 FROM " . $this->table_name . " t 
                 LEFT JOIN items i ON t.item_id = i.id 
                 LEFT JOIN users u ON t.user_id = u.id 
                 LEFT JOIN categories c ON i.category_id = c.id 
                 WHERE DATE(t.borrow_date) BETWEEN :start_date AND :end_date 
                 ORDER BY t.borrow_date DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":start_date", $start_date);
        $stmt->bindParam(":end_date", $end_date);
        $stmt->execute();
        
        return $stmt;
    }
    
    // Get transaction statistics
    public function getStats() {
        $stats = [
            'total_transactions' => 0,
            'current_borrowings' => 0,
            'overdue_items' => 0,
            'by_month' => [],
            'by_category' => []
        ];
        
        try {
            // Total transactions
            $query = "SELECT COUNT(*) as count FROM " . $this->table_name;
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            $stats['total_transactions'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
            
            // Current borrowings
            $query = "SELECT COUNT(*) as count FROM " . $this->table_name . " WHERE status = 'borrowed'";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            $stats['current_borrowings'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
            
            // Overdue items
            $query = "SELECT COUNT(*) as count FROM " . $this->table_name . " 
                     WHERE status = 'borrowed' AND due_date < CURDATE()";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            $stats['overdue_items'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
            
            // Transactions by month (last 6 months)
            $query = "SELECT DATE_FORMAT(borrow_date, '%Y-%m') as month, COUNT(*) as count 
                     FROM " . $this->table_name . " 
                     WHERE borrow_date >= DATE_SUB(NOW(), INTERVAL 6 MONTH) 
                     GROUP BY DATE_FORMAT(borrow_date, '%Y-%m') 
                     ORDER BY month DESC";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $stats['by_month'][$row['month']] = $row['count'];
            }
            
            // Transactions by category
            $query = "SELECT c.name, COUNT(t.id) as count 
                     FROM " . $this->table_name . " t 
                     LEFT JOIN items i ON t.item_id = i.id 
                     LEFT JOIN categories c ON i.category_id = c.id 
                     GROUP BY c.name 
                     ORDER BY count DESC";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $stats['by_category'][$row['name']] = $row['count'];
            }
            
        } catch (Exception $e) {
            // Silently fail and return empty stats
        }
        
        return $stats;
    }
    
    // Extend due date
    public function extendDueDate($new_due_date) {
        try {
            // Check if transaction is still borrowed
            if (!$this->isBorrowed()) {
                throw new Exception("Cannot extend due date for returned or non-existent transaction.");
            }
            
            $query = "UPDATE " . $this->table_name . " SET due_date = :due_date WHERE id = :id";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":due_date", $new_due_date);
            $stmt->bindParam(":id", $this->id);
            
            return $stmt->execute();
            
        } catch (Exception $e) {
            throw new Exception("Due date extension failed: " . $e->getMessage());
        }
    }
    
    // Check if transaction is still borrowed
    private function isBorrowed() {
        $query = "SELECT id FROM " . $this->table_name . " WHERE id = :id AND status = 'borrowed'";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $this->id);
        $stmt->execute();
        
        return $stmt->rowCount() > 0;
    }
    
    // Validate transaction data
    public function validate() {
        $errors = [];
        
        // Validate item ID
        if (empty($this->item_id)) {
            $errors[] = "Item ID is required.";
        }
        
        // Validate user ID
        if (empty($this->user_id)) {
            $errors[] = "User ID is required.";
        }
        
        // Validate quantity
        if (empty($this->quantity) || $this->quantity < 1) {
            $errors[] = "Quantity must be at least 1.";
        }
        
        // Validate due date
        if (!empty($this->due_date)) {
            $due_date = DateTime::createFromFormat('Y-m-d', $this->due_date);
            $today = new DateTime();
            
            if (!$due_date || $due_date < $today) {
                $errors[] = "Due date must be a valid future date.";
            }
        }
        
        return $errors;
    }
    
    // Delete transaction (for rollback purposes)
    private function delete() {
        $query = "DELETE FROM " . $this->table_name . " WHERE id = :id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $this->id);
        $stmt->execute();
    }
}
?>