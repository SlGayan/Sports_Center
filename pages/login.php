<?php
/**
 * Login Page
 * Sport Center Management System
 * 
 * This page handles user authentication and login
 */

// Start session
//if (session_status() === PHP_SESSION_NONE) {
//    session_start();
//}

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

// Include database and user class
require_once "../config/database.php";
require_once '../classes/User.php';

// Initialize variables
$username = $password = "";
$username_err = $password_err = $login_err = "";

// Process form data when submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Validate username
    if (empty(trim($_POST["username"]))) {
        $username_err = "Please enter username.";
    } else {
        $username = trim($_POST["username"]);
    }
    
    // Validate password
    if (empty(trim($_POST["password"]))) {
        $password_err = "Please enter your password.";
    } else {
        $password = trim($_POST["password"]);
    }
    
    // Check input errors before authenticating
    if (empty($username_err) && empty($password_err)) {
        try {
            // Create database connection
           
            $db = $pdo;
           
            
            // Initialize user object
            $user = new User($db);
            $user->username = $username;
            $user->password = $password;
            
            // Attempt login
            if ($user->login()) {
                // Password is correct, start new session
                session_regenerate_id(true);
                
                // Store data in session variables
                $_SESSION["user_id"] = $user->id;
                $_SESSION["username"] = $user->username;
                $_SESSION["full_name"] = $user->full_name;
                $_SESSION["role"] = $user->role;
                $_SESSION["loggedin"] = true;
                
                // Log login activity
                $user->logUserActivity("User logged in", "Successful login from IP: " . $_SERVER['REMOTE_ADDR']);
                
                // Redirect to appropriate page based on role
                if (isset($_SESSION['redirect_url'])) {
                    $redirect_url = $_SESSION['redirect_url'];
                    unset($_SESSION['redirect_url']);
                    header("Location: " . $redirect_url);
                } else {
                    header("Location: dashboard.php");
                }
                exit();
                
            } else {
                // Password is not valid
                $login_err = "Invalid username or password.";
                
                // Log failed login attempt
                error_log("Failed login attempt for username: " . $username . " from IP: " . $_SERVER['REMOTE_ADDR']);
            }
            
        } catch (Exception $e) {
            $login_err = "Something went wrong. Please try again later.";
            error_log("Login error: " . $e->getMessage());
        }
    }
}

// Set page variables for header
$pageTitle = "Login";
$pageDescription = "Access your Sport Center Management System account";
$pageIcon = "fas fa-sign-in-alt";

// Include header
require_once '../includes/header.php';
?>

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card shadow-lg">
                <div class="card-header bg-primary text-white text-center">
                    <h3 class="mb-0">
                        <i class="fas fa-volleyball-ball me-2"></i>
                        Sport Center Login
                    </h3>
                </div>
                <div class="card-body p-4">
                    <?php if (!empty($login_err)): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="fas fa-exclamation-circle me-2"></i>
                            <?php echo $login_err; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    <?php endif; ?>
                    
                    <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post" id="loginForm">
                        <div class="mb-3">
                            <label for="username" class="form-label">
                                <i class="fas fa-user me-1"></i>Username
                            </label>
                            <input type="text" name="username" class="form-control <?php echo (!empty($username_err)) ? 'is-invalid' : ''; ?>" 
                                   id="username" value="<?php echo $username; ?>" placeholder="Enter your username" required>
                            <div class="invalid-feedback">
                                <?php echo $username_err; ?>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="password" class="form-label">
                                <i class="fas fa-lock me-1"></i>Password
                            </label>
                            <div class="input-group">
                                <input type="password" name="password" class="form-control <?php echo (!empty($password_err)) ? 'is-invalid' : ''; ?>" 
                                       id="password" placeholder="Enter your password" required>
                                <button type="button" class="btn btn-outline-secondary" id="togglePassword">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <div class="invalid-feedback">
                                    <?php echo $password_err; ?>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3 form-check">
                            <input type="checkbox" class="form-check-input" id="rememberMe" name="rememberMe">
                            <label class="form-check-label" for="rememberMe">Remember me</label>
                        </div>
                        
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="fas fa-sign-in-alt me-2"></i>Login
                            </button>
                        </div>
                    </form>
                    
                    <div class="text-center mt-3">
                        <a href="#" class="text-decoration-none" data-bs-toggle="modal" data-bs-target="#forgotPasswordModal">
                            <i class="fas fa-question-circle me-1"></i>Forgot Password?
                        </a>
                    </div>
                    
                    <hr class="my-4">
                    
                    <div class="text-center">
                        <p class="mb-2">Demo Accounts:</p>
                        <div class="row">
                            <div class="col-6">
                                <div class="card bg-light mb-2">
                                    <div class="card-body py-2">
                                        <small class="d-block"><strong>Manager</strong></small>
                                        <small class="d-block">Username: <code>manager</code></small>
                                        <small class="d-block">Password: <code>password</code></small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="card bg-light mb-2">
                                    <div class="card-body py-2">
                                        <small class="d-block"><strong>Student</strong></small>
                                        <small class="d-block">Username: <code>student</code></small>
                                        <small class="d-block">Password: <code>password</code></small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card-footer text-center bg-light">
                    <small class="text-muted">
                        <i class="fas fa-info-circle me-1"></i>
                        Don't have an account? Please contact the sports center administrator.
                    </small>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Forgot Password Modal -->
<div class="modal fade" id="forgotPasswordModal" tabindex="-1" aria-labelledby="forgotPasswordModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="forgotPasswordModalLabel">
                    <i class="fas fa-key me-2"></i>Reset Password
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p>Please contact the sports center administrator to reset your password.</p>
                <div class="alert alert-info">
                    <i class="fas fa-envelope me-2"></i>
                    <strong>Email:</strong> support@sportcenter.edu<br>
                    <i class="fas fa-phone me-2"></i>
                    <strong>Phone:</strong> (123) 456-7890
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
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
        padding: 1.5rem;
    }
    
    .btn-primary {
        background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
        border: none;
        border-radius: 8px;
        padding: 12px;
        font-weight: 600;
    }
    
    .btn-primary:hover {
        background: linear-gradient(135deg, #2980b9 0%, #2573a7 100%);
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
    }
    
    .form-control {
        border-radius: 8px;
        padding: 12px;
        border: 2px solid #e9ecef;
        transition: all 0.3s ease;
    }
    
    .form-control:focus {
        border-color: #3498db;
        box-shadow: 0 0 0 0.2rem rgba(52, 152, 219, 0.25);
    }
    
    .input-group-text {
        border-radius: 0 8px 8px 0;
    }
    
    body {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        min-height: 100vh;
        display: flex;
        align-items: center;
    }
    
    .container {
        padding-bottom: 2rem;
    }
    
    .demo-card {
        transition: transform 0.3s ease;
    }
    
    .demo-card:hover {
        transform: translateY(-2px);
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Toggle password visibility
        const togglePassword = document.getElementById('togglePassword');
        const passwordInput = document.getElementById('password');
        
        togglePassword.addEventListener('click', function() {
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            
            // Toggle eye icon
            const eyeIcon = this.querySelector('i');
            if (type === 'password') {
                eyeIcon.classList.remove('fa-eye-slash');
                eyeIcon.classList.add('fa-eye');
            } else {
                eyeIcon.classList.remove('fa-eye');
                eyeIcon.classList.add('fa-eye-slash');
            }
        });
        
        // Form validation
        const loginForm = document.getElementById('loginForm');
        loginForm.addEventListener('submit', function(e) {
            let isValid = true;
            
            // Validate username
            const username = document.getElementById('username');
            if (username.value.trim() === '') {
                username.classList.add('is-invalid');
                isValid = false;
            } else {
                username.classList.remove('is-invalid');
            }
            
            // Validate password
            const password = document.getElementById('password');
            if (password.value === '') {
                password.classList.add('is-invalid');
                isValid = false;
            } else {
                password.classList.remove('is-invalid');
            }
            
            if (!isValid) {
                e.preventDefault();
                
                // Show error message if not already shown
                if (!document.querySelector('.alert-danger')) {
                    const alertDiv = document.createElement('div');
                    alertDiv.className = 'alert alert-danger alert-dismissible fade show';
                    alertDiv.innerHTML = `
                        <i class="fas fa-exclamation-circle me-2"></i>
                        Please fill in all required fields.
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    `;
                    loginForm.prepend(alertDiv);
                }
            }
        });
        
        // Clear validation on input
        const inputs = document.querySelectorAll('input');
        inputs.forEach(input => {
            input.addEventListener('input', function() {
                this.classList.remove('is-invalid');
            });
        });
        
        // Auto-focus on username field
        document.getElementById('username').focus();
        
        // Check for remember me functionality
        const rememberMe = document.getElementById('rememberMe');
        const savedUsername = localStorage.getItem('rememberedUsername');
        
        if (savedUsername) {
            document.getElementById('username').value = savedUsername;
            rememberMe.checked = true;
        }
        
        rememberMe.addEventListener('change', function() {
            if (this.checked) {
                localStorage.setItem('rememberedUsername', document.getElementById('username').value);
            } else {
                localStorage.removeItem('rememberedUsername');
            }
        });
    });
</script>

<?php
// Include footer
require_once './includes/footer.php';
?>