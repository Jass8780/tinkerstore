<?php
/**
 * Login Page
 * Tinkerstore Quotation Management System
 */

require_once __DIR__ . '/../config/config.php';

// Redirect if already logged in
if (isLoggedIn()) {
    $basePath = getBasePath();
    header('Location: ' . $basePath . 'dashboard.php');
    exit;
}

$error = '';
$success = '';

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitize($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        $error = 'Please enter both username and password.';
    } else {
        $db = getDB();
        $stmt = $db->prepare("SELECT id, username, password, full_name FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['last_activity'] = time();
            
            $basePath = getBasePath();
            header('Location: ' . $basePath . 'dashboard.php?welcome=1');
            exit;
        } else {
            $error = 'Invalid username or password.';
        }
    }
}

// Check for timeout message
if (isset($_GET['timeout'])) {
    $error = 'Your session has expired. Please login again.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="<?php echo getAssetUrl('css/style.css'); ?>">
</head>
<body class="login-page">
    <!-- Full-Screen Welcome Screen - Brand Introduction -->
    <!-- UX Decision: Full-screen welcome creates a calm, professional brand introduction experience -->
    <div class="welcome-screen" id="welcomeScreen">
        <div class="welcome-content">
            <h1 class="welcome-title">Welcome to Tinker Quotation Management</h1>
            <!-- Skip Button - Subtle but accessible -->
            <!-- UX Decision: Positioned bottom-right for easy access without disrupting the welcome message -->
            <button class="welcome-skip-btn" id="skipWelcome" aria-label="Skip welcome screen">
                Skip
            </button>
        </div>
    </div>
    
    <!-- Login Section - Centered and Hidden Initially -->
    <!-- UX Decision: Login section starts hidden, smoothly fades in after welcome screen -->
    <div class="login-section" id="loginSection">
        <div class="login-container">
            <div class="login-box">
                <div class="login-header">
                    <h1>Tinkerstore</h1>
                    <p>Quotation Management System</p>
                </div>
                
                <?php if ($error): ?>
                    <div class="alert alert-error">
                        <span>✕</span>
                        <span><?php echo htmlspecialchars($error); ?></span>
                    </div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <span>✓</span>
                        <span><?php echo htmlspecialchars($success); ?></span>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="" class="login-form">
                    <div class="form-group">
                        <label for="username">Username</label>
                        <input type="text" 
                               id="username" 
                               name="username" 
                               placeholder="Enter your username"
                               required>
                    </div>
                    
                    <div class="form-group">
                        <label for="password">Password</label>
                        <input type="password" 
                               id="password" 
                               name="password" 
                               placeholder="Enter your password"
                               required>
                    </div>
                    
                    <button type="submit" class="btn btn-primary btn-block btn-lg">Sign In</button>
                </form>
            </div>
            
            <!-- Helper Text - Below Login Card -->
            <div class="login-helper">
                <p><small>Default credentials: <strong>admin</strong> / <strong>admin123</strong></small></p>
            </div>
            
            <!-- Footer Copyright - Below Helper Text -->
            <div class="login-copyright">
                <p><small>&copy; <?php echo date('Y'); ?> Tinkerstore. All rights reserved.</small></p>
            </div>
        </div>
    </div>
    <?php 
    $hideAIGuide = true;
    $hideFooter = true;
    include __DIR__ . '/../includes/footer.php'; 
    ?>
    
    <!-- Welcome Screen Transition Logic -->
    <!-- UX Decision: Minimal JavaScript for smooth, non-intrusive transition -->
    <script>
        (function() {
            'use strict';
            
            // Configuration: Timer duration in milliseconds
            // UX Decision: 10 seconds default, easily configurable to 5 seconds later
            const WELCOME_DURATION = 10000; // 10 seconds (change to 5000 for 5 seconds)
            
            const welcomeScreen = document.getElementById('welcomeScreen');
            const loginSection = document.getElementById('loginSection');
            const skipButton = document.getElementById('skipWelcome');
            let transitionTimer = null;
            let hasTransitioned = false;
            
            /**
             * Transition from welcome screen to login section
             * UX Decision: Fade-out welcome, fade-in login for smooth, professional transition
             */
            function transitionToLogin() {
                if (hasTransitioned) return;
                hasTransitioned = true;
                
                // Clear timer if still running
                if (transitionTimer) {
                    clearTimeout(transitionTimer);
                    transitionTimer = null;
                }
                
                // Add fade-out class to welcome screen
                welcomeScreen.classList.add('fade-out');
                
                // After fade-out animation completes, hide welcome and show login
                setTimeout(function() {
                    welcomeScreen.style.display = 'none';
                    loginSection.classList.add('fade-in');
                    
                    // Focus username field for better UX
                    const usernameField = document.getElementById('username');
                    if (usernameField) {
                        setTimeout(function() {
                            usernameField.focus();
                        }, 300);
                    }
                }, 400); // Match CSS transition duration
            }
            
            // Skip button click handler
            // UX Decision: Immediate transition when user chooses to skip
            skipButton.addEventListener('click', function(e) {
                e.preventDefault();
                transitionToLogin();
            });
            
            // Automatic transition after timer
            // UX Decision: Automatic transition provides smooth onboarding without requiring user action
            transitionTimer = setTimeout(transitionToLogin, WELCOME_DURATION);
            
            // Optional: Allow keyboard skip (ESC key)
            // UX Decision: Keyboard accessibility for power users
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape' && !hasTransitioned) {
                    transitionToLogin();
                }
            });
        })();
    </script>
</body>
</html>

