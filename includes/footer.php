<?php
/**
 * Footer File
 * Sport Center Management System
 * 
 * This file contains the footer section that will be included on all pages.
 * It provides the closing tags for the main content and includes necessary scripts.
 */

// Calculate page generation time (for debugging)
$pageGenerationTime = microtime(true) - $_SERVER["REQUEST_TIME_FLOAT"];
?>

    </div><!-- End of main content container -->
</main>

<!-- Footer -->
<footer class="footer mt-auto py-3 bg-dark text-light">
    <div class="container">
        <div class="row">
            <div class="col-md-4 mb-4 mb-md-0">
                <h5 class="text-primary">
                    <i class="fas fa-volleyball-ball me-2"></i>
                    Sport Center Management
                </h5>
                <p class="mt-3">Streamlining equipment management for educational institutions with our digital solution.</p>
                <div class="social-links mt-3">
                    <a href="#" class="text-light me-2" title="Facebook">
                        <i class="fab fa-facebook-f"></i>
                    </a>
                    <a href="#" class="text-light me-2" title="Twitter">
                        <i class="fab fa-twitter"></i>
                    </a>
                    <a href="#" class="text-light me-2" title="Instagram">
                        <i class="fab fa-instagram"></i>
                    </a>
                    <a href="#" class="text-light" title="LinkedIn">
                        <i class="fab fa-linkedin-in"></i>
                    </a>
                </div>
            </div>
            
            <div class="col-md-2 mb-4 mb-md-0">
                <h5 class="text-primary">Quick Links</h5>
                <ul class="list-unstyled">
                    <li class="mb-2">
                        <a href="../index.php" class="text-light">
                            <i class="fas fa-home me-1"></i> Home
                        </a>
                    </li>
                    <li class="mb-2">
                        <a href="../pages/dashboard.php" class="text-light">
                            <i class="fas fa-tachometer-alt me-1"></i> Dashboard
                        </a>
                    </li>
                    <li class="mb-2">
                        <a href="../pages/items/view.php" class="text-light">
                            <i class="fas fa-basketball me-1"></i> Browse Items
                        </a>
                    </li>
                    <li class="mb-2">
                        <a href="../pages/login.php" class="text-light">
                            <i class="fas fa-sign-in-alt me-1"></i> Login
                        </a>
                    </li>
                </ul>
            </div>
            
            <div class="col-md-3 mb-4 mb-md-0">
                <h5 class="text-primary">Resources</h5>
                <ul class="list-unstyled">
                    <li class="mb-2">
                        <a href="#" class="text-light">
                            <i class="fas fa-question-circle me-1"></i> Help Center
                        </a>
                    </li>
                    <li class="mb-2">
                        <a href="#" class="text-light">
                            <i class="fas fa-book me-1"></i> User Guide
                        </a>
                    </li>
                    <li class="mb-2">
                        <a href="#" class="text-light">
                            <i class="fas fa-video me-1"></i> Tutorials
                        </a>
                    </li>
                    <li class="mb-2">
                        <a href="#" class="text-light">
                            <i class="fas fa-newspaper me-1"></i> Blog
                        </a>
                    </li>
                </ul>
            </div>
            
            <div class="col-md-3">
                <h5 class="text-primary">Contact Us</h5>
                <ul class="list-unstyled">
                    <li class="mb-2">
                        <i class="fas fa-map-marker-alt me-2"></i>
                        Sports Center Building, Campus
                    </li>
                    <li class="mb-2">
                        <i class="fas fa-phone me-2"></i>
                        (123) 456-7890
                    </li>
                    <li class="mb-2">
                        <i class="fas fa-envelope me-2"></i>
                        support@sportcenter.edu
                    </li>
                    <li class="mb-2">
                        <i class="fas fa-clock me-2"></i>
                        Mon-Fri: 8:00 AM - 6:00 PM
                    </li>
                </ul>
            </div>
        </div>
        
        <hr class="my-4 bg-light">
        
        <div class="row align-items-center">
            <div class="col-md-6">
                <p class="mb-0">
                    &copy; <?php echo date('Y'); ?> Sport Center Management System. All rights reserved.
                </p>
            </div>
            <div class="col-md-6 text-md-end">
                <div class="system-info small text-muted">
                    <?php if (isset($_SESSION['user_id'])): ?>
                        Logged in as: <strong><?php echo htmlspecialchars($_SESSION['username']); ?></strong> 
                        (<?php echo ucfirst($_SESSION['role']); ?>)
                    <?php endif; ?>
                    
                    <?php if (isset($pageGenerationTime) && $pageGenerationTime > 0): ?>
                        | Page generated in: <?php echo number_format($pageGenerationTime, 3); ?>s
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</footer>

<!-- Back to Top Button -->
<button type="button" class="btn btn-primary btn-floating btn-lg" id="btn-back-to-top">
    <i class="fas fa-arrow-up"></i>
</button>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<!-- DataTables JS -->
<script src="https://cdn.datatables.net/1.13.5/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.5/js/dataTables.bootstrap5.min.js"></script>

<!-- Chart.js for reports -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<!-- Custom JS -->
<script src="../assets/js/script.js"></script>

<!-- Page-specific JS -->
<?php if (isset($pageScript) && !empty($pageScript)): ?>
    <script src="<?php echo $pageScript; ?>"></script>
<?php endif; ?>

<!-- Initialize components -->
<script>
    // Back to top button
    const backToTopButton = document.getElementById("btn-back-to-top");

    // Show the button when scrolling down
    window.onscroll = function() {
        if (document.body.scrollTop > 100 || document.documentElement.scrollTop > 100) {
            backToTopButton.style.display = "block";
        } else {
            backToTopButton.style.display = "none";
        }
    };

    // Scroll to top when clicked
    backToTopButton.addEventListener("click", function() {
        window.scrollTo({ top: 0, behavior: 'smooth' });
    });

    // Initialize DataTables if table exists on page
    $(document).ready(function() {
        if ($('.data-table').length) {
            $('.data-table').DataTable({
                responsive: true,
                language: {
                    search: "_INPUT_",
                    searchPlaceholder: "Search...",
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
        }
        
        // Auto-dismiss alerts after 5 seconds
        setTimeout(function() {
            $('.alert').alert('close');
        }, 5000);
        
        // Tooltip initialization
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
        var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl)
        });
        
        // Popover initialization
        var popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'))
        var popoverList = popoverTriggerList.map(function (popoverTriggerEl) {
            return new bootstrap.Popover(popoverTriggerEl)
        });
    });
</script>

<!-- Custom styles for footer -->
<style>
    .footer {
        background: linear-gradient(135deg, #2c3e50 0%, #34495e 100%) !important;
        border-top: 1px solid #394b61;
    }
    
    .footer a {
        text-decoration: none;
        transition: all 0.3s ease;
    }
    
    .footer a:hover {
        color: #3498db !important;
        padding-left: 5px;
    }
    
    .social-links a {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 36px;
        height: 36px;
        border-radius: 50%;
        background-color: rgba(255, 255, 255, 0.1);
        transition: all 0.3s ease;
    }
    
    .social-links a:hover {
        background-color: #3498db;
        transform: translateY(-3px);
    }
    
    #btn-back-to-top {
        position: fixed;
        bottom: 20px;
        right: 20px;
        display: none;
        width: 50px;
        height: 50px;
        border-radius: 50%;
        z-index: 1000;
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
    }
    
    .system-info {
        font-family: monospace;
    }
</style>
</body>
</html>