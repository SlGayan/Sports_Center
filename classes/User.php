<?php
/**
 * User Class
 * Sport Center Management System
 * 
 * This class handles user authentication, management, and role-based operations
 */

class User {
    // Database connection and table name
    private $conn;
    private $table_name = "users";
    
    // User properties
    public $id;
    public $username;
    public $password;
    public $full_name;
    public $email;
    public $role;
    public $created_at;
    public $is_active;
    public $last_login;
    
    // Constructor with database connection
    public function __construct($db) {
        $this->conn = $db;
    }
    
    // Create new user
    public function create() {
        try {
            // Check if username already exists
            if ($this->usernameExists()) {
                throw new Exception("Username already exists.");
            }
            
            // Check if email already exists
            if ($this->emailExists()) {
                throw new Exception("Email already exists.");
            }
            
            // Hash password
            $hashed_password = password_hash($this->password, PASSWORD_DEFAULT);
            
            // Insert query
            $query = "INSERT INTO " . $this->table_name . " 
                     (username, password, full_name, email, role, is_active, created_at) 
                     VALUES (:username, :password, :full_name, :email, :role, :is_active, NOW())";
            
            // Prepare statement
            $stmt = $this->conn->prepare($query);
            
            // Sanitize inputs
            $this->username = htmlspecialchars(strip_tags($this->username));
            $this->full_name = htmlspecialchars(strip_tags($this->full_name));
            $this->email = htmlspecialchars(strip_tags($this->email));
            $this->role = htmlspecialchars(strip_tags($this->role));
            $this->is_active = htmlspecialchars(strip_tags($this->is_active));
            
            // Bind parameters
            $stmt->bindParam(":username", $this->username);
            $stmt->bindParam(":password", $hashed_password);
            $stmt->bindParam(":full_name", $this->full_name);
            $stmt->bindParam(":email", $this->email);
            $stmt->bindParam(":role", $this->role);
            $stmt->bindParam(":is_active", $this->is_active);
            
            // Execute query
            if ($stmt->execute()) {
                $this->id = $this->conn->lastInsertId();
                return true;
            }
            
            return false;
            
        } catch (Exception $e) {
            throw new Exception("User creation failed: " . $e->getMessage());
        }
    }
    
    // Check if username exists
    public function usernameExists() {
        $query = "SELECT id FROM " . $this->table_name . " WHERE username = :username LIMIT 1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":username", $this->username);
        $stmt->execute();
        
        return $stmt->rowCount() > 0;
    }
    
    // Check if email exists
    public function emailExists() {
        $query = "SELECT id FROM " . $this->table_name . " WHERE email = :email LIMIT 1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":email", $this->email);
        $stmt->execute();
        
        return $stmt->rowCount() > 0;
    }
    
    // User login
    public function login() {
        try {
            $query = "SELECT id, username, password, full_name, email, role, is_active, last_login 
                     FROM " . $this->table_name . " 
                     WHERE username = :username AND is_active = 1 LIMIT 1";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":username", $this->username);
            $stmt->execute();
            
            if ($stmt->rowCount() == 1) {
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                
                // Verify password
                if (password_verify($this->password, $row['password'])) {
                    // Password is correct, update last login
                    $this->updateLastLogin($row['id']);
                    
                    // Set user properties
                    $this->id = $row['id'];
                    $this->full_name = $row['full_name'];
                    $this->email = $row['email'];
                    $this->role = $row['role'];
                    $this->is_active = $row['is_active'];
                    $this->last_login = $row['last_login'];
                    
                    return true;
                }
            }
            
            return false;
            
        } catch (Exception $e) {
            throw new Exception("Login failed: " . $e->getMessage());
        }
    }
    
    // Update last login timestamp
    private function updateLastLogin($user_id) {
        $query = "UPDATE " . $this->table_name . " SET last_login = NOW() WHERE id = :id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $user_id);
        $stmt->execute();
    }
    
    // Get user by ID
    public function readOne() {
        $query = "SELECT id, username, full_name, email, role, is_active, created_at, last_login 
                 FROM " . $this->table_name . " 
                 WHERE id = :id LIMIT 1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $this->id);
        $stmt->execute();
        
        if ($stmt->rowCount() == 1) {
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Set user properties
            $this->username = $row['username'];
            $this->full_name = $row['full_name'];
            $this->email = $row['email'];
            $this->role = $row['role'];
            $this->is_active = $row['is_active'];
            $this->created_at = $row['created_at'];
            $this->last_login = $row['last_login'];
            
            return true;
        }
        
        return false;
    }
    
    // Update user information
    public function update() {
        try {
            $query = "UPDATE " . $this->table_name . " 
                     SET full_name = :full_name, email = :email, role = :role, is_active = :is_active 
                     WHERE id = :id";
            
            $stmt = $this->conn->prepare($query);
            
            // Sanitize inputs
            $this->full_name = htmlspecialchars(strip_tags($this->full_name));
            $this->email = htmlspecialchars(strip_tags($this->email));
            $this->role = htmlspecialchars(strip_tags($this->role));
            $this->is_active = htmlspecialchars(strip_tags($this->is_active));
            $this->id = htmlspecialchars(strip_tags($this->id));
            
            // Bind parameters
            $stmt->bindParam(":full_name", $this->full_name);
            $stmt->bindParam(":email", $this->email);
            $stmt->bindParam(":role", $this->role);
            $stmt->bindParam(":is_active", $this->is_active);
            $stmt->bindParam(":id", $this->id);
            
            return $stmt->execute();
            
        } catch (Exception $e) {
            throw new Exception("User update failed: " . $e->getMessage());
        }
    }
    
    // Update user password
    public function updatePassword() {
        try {
            // Hash new password
            $hashed_password = password_hash($this->password, PASSWORD_DEFAULT);
            
            $query = "UPDATE " . $this->table_name . " SET password = :password WHERE id = :id";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":password", $hashed_password);
            $stmt->bindParam(":id", $this->id);
            
            return $stmt->execute();
            
        } catch (Exception $e) {
            throw new Exception("Password update failed: " . $e->getMessage());
        }
    }
    
    // Delete user
    public function delete() {
        try {
            $query = "DELETE FROM " . $this->table_name . " WHERE id = :id";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":id", $this->id);
            
            return $stmt->execute();
            
        } catch (Exception $e) {
            throw new Exception("User deletion failed: " . $e->getMessage());
        }
    }
    
    // Get all users
    public function readAll() {
        $query = "SELECT id, username, full_name, email, role, is_active, created_at, last_login 
                 FROM " . $this->table_name . " 
                 ORDER BY created_at DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        
        return $stmt;
    }
    
    // Get users by role
    public function readByRole($role) {
        $query = "SELECT id, username, full_name, email, role, is_active, created_at, last_login 
                 FROM " . $this->table_name . " 
                 WHERE role = :role 
                 ORDER BY full_name";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":role", $role);
        $stmt->execute();
        
        return $stmt;
    }
    
    // Search users
    public function search($search_term) {
        $query = "SELECT id, username, full_name, email, role, is_active, created_at, last_login 
                 FROM " . $this->table_name . " 
                 WHERE username LIKE :search_term OR full_name LIKE :search_term OR email LIKE :search_term 
                 ORDER BY full_name";
        
        $stmt = $this->conn->prepare($query);
        
        // Add wildcards to search term
        $search_term = "%{$search_term}%";
        $stmt->bindParam(":search_term", $search_term);
        $stmt->execute();
        
        return $stmt;
    }
    
    // Get user statistics
    public function getStats() {
        $stats = [
            'total_users' => 0,
            'active_users' => 0,
            'managers' => 0,
            'students' => 0
        ];
        
        try {
            // Total users
            $query = "SELECT COUNT(*) as count FROM " . $this->table_name;
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            $stats['total_users'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
            
            // Active users
            $query = "SELECT COUNT(*) as count FROM " . $this->table_name . " WHERE is_active = 1";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            $stats['active_users'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
            
            // Managers
            $query = "SELECT COUNT(*) as count FROM " . $this->table_name . " WHERE role = 'manager'";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            $stats['managers'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
            
            // Students
            $query = "SELECT COUNT(*) as count FROM " . $this->table_name . " WHERE role = 'student'";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            $stats['students'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
            
        } catch (Exception $e) {
            // Silently fail and return empty stats
        }
        
        return $stats;
    }
    
    // Check if user can borrow items
    public function canBorrow() {
        // In a real implementation, you might check if user has any restrictions
        // For now, just check if user is active
        return $this->is_active == 1;
    }
    
    // Get user's current borrowings count
    public function getCurrentBorrowingsCount() {
        $query = "SELECT COUNT(*) as count FROM transactions 
                 WHERE user_id = :user_id AND status = 'borrowed'";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $this->id);
        $stmt->execute();
        
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['count'] ?? 0;
    }
    
    // Get user's borrow history
    public function getBorrowHistory($limit = 10) {
        $query = "SELECT t.*, i.name as item_name 
                 FROM transactions t 
                 JOIN items i ON t.item_id = i.id 
                 WHERE t.user_id = :user_id 
                 ORDER BY t.borrow_date DESC 
                 LIMIT :limit";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $this->id);
        $stmt->bindParam(":limit", $limit, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt;
    }
    
    // Validate user data
    public function validate() {
        $errors = [];
        
        // Validate username
        if (empty($this->username)) {
            $errors[] = "Username is required.";
        } elseif (strlen($this->username) < 3) {
            $errors[] = "Username must be at least 3 characters.";
        } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $this->username)) {
            $errors[] = "Username can only contain letters, numbers, and underscores.";
        }
        
        // Validate password (only if creating new user or changing password)
        if (empty($this->id)) {
            if (empty($this->password)) {
                $errors[] = "Password is required.";
            } elseif (strlen($this->password) < 6) {
                $errors[] = "Password must be at least 6 characters.";
            }
        }
        
        // Validate full name
        if (empty($this->full_name)) {
            $errors[] = "Full name is required.";
        } elseif (strlen($this->full_name) < 2) {
            $errors[] = "Full name must be at least 2 characters.";
        }
        
        // Validate email
        if (empty($this->email)) {
            $errors[] = "Email is required.";
        } elseif (!filter_var($this->email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Invalid email format.";
        }
        
        // Validate role
        if (empty($this->role)) {
            $errors[] = "Role is required.";
        } elseif (!in_array($this->role, ['student', 'manager'])) {
            $errors[] = "Invalid role specified.";
        }
        
        return $errors;
    }
}
?>