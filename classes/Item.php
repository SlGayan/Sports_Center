<?php
/**
 * Item Class
 * Sport Center Management System
 * 
 * This class handles sport equipment management including CRUD operations,
 * inventory tracking, and quality management
 */

class Item {
    // Database connection and table name
    private $conn;
    private $table_name = "items";
    
    // Item properties
    public $id;
    public $name;
    public $description;
    public $category_id;
    public $category_name;
    public $quantity;
    public $available_quantity;
    public $quality;
    public $last_check_date;
    public $created_at;
    public $updated_at;
    
    // Constructor with database connection
    public function __construct($db) {
        $this->conn = $db;
    }
    
    // Create new item
    public function create() {
        try {
            // Check if item name already exists in the same category
            if ($this->itemExists()) {
                throw new Exception("Item with this name already exists in this category.");
            }
            
            // Insert query
            $query = "INSERT INTO " . $this->table_name . " 
                     (name, description, category_id, quantity, available_quantity, quality, last_check_date, created_at) 
                     VALUES (:name, :description, :category_id, :quantity, :available_quantity, :quality, :last_check_date, NOW())";
            
            // Prepare statement
            $stmt = $this->conn->prepare($query);
            
            // Sanitize inputs
            $this->name = htmlspecialchars(strip_tags($this->name));
            $this->description = htmlspecialchars(strip_tags($this->description));
            $this->category_id = htmlspecialchars(strip_tags($this->category_id));
            $this->quantity = htmlspecialchars(strip_tags($this->quantity));
            $this->available_quantity = htmlspecialchars(strip_tags($this->available_quantity));
            $this->quality = htmlspecialchars(strip_tags($this->quality));
            $this->last_check_date = htmlspecialchars(strip_tags($this->last_check_date));
            
            // Set available quantity same as total quantity for new items
            if ($this->available_quantity === null) {
                $this->available_quantity = $this->quantity;
            }
            
            // Bind parameters
            $stmt->bindParam(":name", $this->name);
            $stmt->bindParam(":description", $this->description);
            $stmt->bindParam(":category_id", $this->category_id);
            $stmt->bindParam(":quantity", $this->quantity);
            $stmt->bindParam(":available_quantity", $this->available_quantity);
            $stmt->bindParam(":quality", $this->quality);
            $stmt->bindParam(":last_check_date", $this->last_check_date);
            
            // Execute query
            if ($stmt->execute()) {
                $this->id = $this->conn->lastInsertId();
                return true;
            }
            
            return false;
            
        } catch (Exception $e) {
            throw new Exception("Item creation failed: " . $e->getMessage());
        }
    }
    
    // Check if item exists
    public function itemExists() {
        $query = "SELECT id FROM " . $this->table_name . " 
                 WHERE name = :name AND category_id = :category_id 
                 LIMIT 1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":name", $this->name);
        $stmt->bindParam(":category_id", $this->category_id);
        $stmt->execute();
        
        return $stmt->rowCount() > 0;
    }
    
    // Get item by ID
    public function readOne() {
        $query = "SELECT i.*, c.name as category_name 
                 FROM " . $this->table_name . " i 
                 LEFT JOIN categories c ON i.category_id = c.id 
                 WHERE i.id = :id 
                 LIMIT 1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $this->id);
        $stmt->execute();
        
        if ($stmt->rowCount() == 1) {
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Set item properties
            $this->name = $row['name'];
            $this->description = $row['description'];
            $this->category_id = $row['category_id'];
            $this->category_name = $row['category_name'];
            $this->quantity = $row['quantity'];
            $this->available_quantity = $row['available_quantity'];
            $this->quality = $row['quality'];
            $this->last_check_date = $row['last_check_date'];
            $this->created_at = $row['created_at'];
            $this->updated_at = $row['updated_at'];
            
            return true;
        }
        
        return false;
    }
    
    // Update item information
    public function update() {
        try {
            $query = "UPDATE " . $this->table_name . " 
                     SET name = :name, description = :description, category_id = :category_id, 
                         quantity = :quantity, available_quantity = :available_quantity, 
                         quality = :quality, last_check_date = :last_check_date, updated_at = NOW() 
                     WHERE id = :id";
            
            $stmt = $this->conn->prepare($query);
            
            // Sanitize inputs
            $this->name = htmlspecialchars(strip_tags($this->name));
            $this->description = htmlspecialchars(strip_tags($this->description));
            $this->category_id = htmlspecialchars(strip_tags($this->category_id));
            $this->quantity = htmlspecialchars(strip_tags($this->quantity));
            $this->available_quantity = htmlspecialchars(strip_tags($this->available_quantity));
            $this->quality = htmlspecialchars(strip_tags($this->quality));
            $this->last_check_date = htmlspecialchars(strip_tags($this->last_check_date));
            $this->id = htmlspecialchars(strip_tags($this->id));
            
            // Bind parameters
            $stmt->bindParam(":name", $this->name);
            $stmt->bindParam(":description", $this->description);
            $stmt->bindParam(":category_id", $this->category_id);
            $stmt->bindParam(":quantity", $this->quantity);
            $stmt->bindParam(":available_quantity", $this->available_quantity);
            $stmt->bindParam(":quality", $this->quality);
            $stmt->bindParam(":last_check_date", $this->last_check_date);
            $stmt->bindParam(":id", $this->id);
            
            return $stmt->execute();
            
        } catch (Exception $e) {
            throw new Exception("Item update failed: " . $e->getMessage());
        }
    }
    
    // Delete item
    public function delete() {
        try {
            $query = "DELETE FROM " . $this->table_name . " WHERE id = :id";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":id", $this->id);
            
            return $stmt->execute();
            
        } catch (Exception $e) {
            throw new Exception("Item deletion failed: " . $e->getMessage());
        }
    }
    
    // Get all items
    public function readAll() {
        $query = "SELECT i.*, c.name as category_name 
                 FROM " . $this->table_name . " i 
                 LEFT JOIN categories c ON i.category_id = c.id 
                 ORDER BY i.name ASC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        
        return $stmt;
    }
    
    // Get items by category
    public function readByCategory($category_id) {
        $query = "SELECT i.*, c.name as category_name 
                 FROM " . $this->table_name . " i 
                 LEFT JOIN categories c ON i.category_id = c.id 
                 WHERE i.category_id = :category_id 
                 ORDER BY i.name ASC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":category_id", $category_id);
        $stmt->execute();
        
        return $stmt;
    }
    
    // Get available items (with stock)
    public function readAvailable() {
        $query = "SELECT i.*, c.name as category_name 
                 FROM " . $this->table_name . " i 
                 LEFT JOIN categories c ON i.category_id = c.id 
                 WHERE i.available_quantity > 0 
                 ORDER BY i.name ASC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        
        return $stmt;
    }
    
    // Search items
    public function search($search_term) {
        $query = "SELECT i.*, c.name as category_name 
                 FROM " . $this->table_name . " i 
                 LEFT JOIN categories c ON i.category_id = c.id 
                 WHERE i.name LIKE :search_term OR i.description LIKE :search_term OR c.name LIKE :search_term 
                 ORDER BY i.name ASC";
        
        $stmt = $this->conn->prepare($query);
        
        // Add wildcards to search term
        $search_term = "%{$search_term}%";
        $stmt->bindParam(":search_term", $search_term);
        $stmt->execute();
        
        return $stmt;
    }
    
    // Update item quantity
    public function updateQuantity($new_quantity) {
        try {
            // Calculate the difference in quantity
            $difference = $new_quantity - $this->quantity;
            
            // Update both total quantity and available quantity
            $this->quantity = $new_quantity;
            $this->available_quantity += $difference;
            
            // Ensure available quantity doesn't go negative
            if ($this->available_quantity < 0) {
                $this->available_quantity = 0;
            }
            
            return $this->update();
            
        } catch (Exception $e) {
            throw new Exception("Quantity update failed: " . $e->getMessage());
        }
    }
    
    // Update item quality
    public function updateQuality($new_quality, $check_date = null) {
        try {
            $this->quality = $new_quality;
            
            if ($check_date) {
                $this->last_check_date = $check_date;
            } else {
                $this->last_check_date = date('Y-m-d');
            }
            
            return $this->update();
            
        } catch (Exception $e) {
            throw new Exception("Quality update failed: " . $e->getMessage());
        }
    }
    
    // Borrow item (reduce available quantity)
    public function borrow($quantity = 1) {
        try {
            if ($this->available_quantity < $quantity) {
                throw new Exception("Not enough items available. Only {$this->available_quantity} left.");
            }
            
            $this->available_quantity -= $quantity;
            return $this->update();
            
        } catch (Exception $e) {
            throw new Exception("Borrow operation failed: " . $e->getMessage());
        }
    }
    
    // Return item (increase available quantity)
    public function return($quantity = 1) {
        try {
            if (($this->available_quantity + $quantity) > $this->quantity) {
                throw new Exception("Cannot return more items than the total quantity.");
            }
            
            $this->available_quantity += $quantity;
            return $this->update();
            
        } catch (Exception $e) {
            throw new Exception("Return operation failed: " . $e->getMessage());
        }
    }
    
    // Get item statistics
    public function getStats() {
        $stats = [
            'total_items' => 0,
            'total_quantity' => 0,
            'available_quantity' => 0,
            'by_category' => [],
            'by_quality' => [
                'excellent' => 0,
                'good' => 0,
                'fair' => 0,
                'poor' => 0
            ]
        ];
        
        try {
            // Total items count
            $query = "SELECT COUNT(*) as count FROM " . $this->table_name;
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            $stats['total_items'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
            
            // Total quantity
            $query = "SELECT SUM(quantity) as total FROM " . $this->table_name;
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            $stats['total_quantity'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
            
            // Available quantity
            $query = "SELECT SUM(available_quantity) as total FROM " . $this->table_name;
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            $stats['available_quantity'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
            
            // Items by category
            $query = "SELECT c.name, COUNT(i.id) as count 
                     FROM " . $this->table_name . " i 
                     LEFT JOIN categories c ON i.category_id = c.id 
                     GROUP BY i.category_id 
                     ORDER BY count DESC";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $stats['by_category'][$row['name']] = $row['count'];
            }
            
            // Items by quality
            $query = "SELECT quality, COUNT(*) as count 
                     FROM " . $this->table_name . " 
                     GROUP BY quality";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                if (isset($stats['by_quality'][$row['quality']])) {
                    $stats['by_quality'][$row['quality']] = $row['count'];
                }
            }
            
        } catch (Exception $e) {
            // Silently fail and return empty stats
        }
        
        return $stats;
    }
    
    // Get low stock items (less than 5 available)
    public function getLowStock() {
        $query = "SELECT i.*, c.name as category_name 
                 FROM " . $this->table_name . " i 
                 LEFT JOIN categories c ON i.category_id = c.id 
                 WHERE i.available_quantity < 5 
                 ORDER BY i.available_quantity ASC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        
        return $stmt;
    }
    
    // Get items that need quality check (not checked in last 30 days)
    public function getNeedQualityCheck() {
        $query = "SELECT i.*, c.name as category_name 
                 FROM " . $this->table_name . " i 
                 LEFT JOIN categories c ON i.category_id = c.id 
                 WHERE i.last_check_date IS NULL OR i.last_check_date < DATE_SUB(NOW(), INTERVAL 30 DAY) 
                 ORDER BY i.last_check_date ASC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        
        return $stmt;
    }
    
    // Validate item data
    public function validate() {
        $errors = [];
        
        // Validate name
        if (empty($this->name)) {
            $errors[] = "Item name is required.";
        } elseif (strlen($this->name) < 2) {
            $errors[] = "Item name must be at least 2 characters.";
        }
        
        // Validate category
        if (empty($this->category_id)) {
            $errors[] = "Category is required.";
        }
        
        // Validate quantity
        if ($this->quantity === null || $this->quantity < 0) {
            $errors[] = "Quantity must be a positive number.";
        }
        
        // Validate available quantity
        if ($this->available_quantity !== null && $this->available_quantity < 0) {
            $errors[] = "Available quantity cannot be negative.";
        }
        
        if ($this->available_quantity !== null && $this->available_quantity > $this->quantity) {
            $errors[] = "Available quantity cannot exceed total quantity.";
        }
        
        // Validate quality
        if (!empty($this->quality) && !in_array($this->quality, ['excellent', 'good', 'fair', 'poor'])) {
            $errors[] = "Invalid quality value. Must be: excellent, good, fair, or poor.";
        }
        
        return $errors;
    }
}
?>