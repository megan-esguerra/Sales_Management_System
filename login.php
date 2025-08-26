<?php
session_start();
require_once 'config.php';

// Check if user is already logged in
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

$error_message = "";
$success_message = "";

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $remember_me = isset($_POST['remember']);
    
    // Basic validation
    if (empty($email) || empty($password)) {
        $error_message = "Please fill in all fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "Please enter a valid email address.";
    } else {
        try {
            // Use the database connection from config.php
            $pdo = getDatabaseConnection();
            
            // Check user credentials
            $stmt = $pdo->prepare("SELECT id, email, password, first_name, last_name, role FROM users WHERE email = ? AND active = 1");
            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Check password - handle both hashed and plain text passwords
            $password_valid = false;
            
            if ($user) {
                // First try hashed password verification
                if (password_verify($password, $user['password'])) {
                    $password_valid = true;
                } 
                // If that fails, try plain text comparison (for legacy data)
                elseif ($password === $user['password']) {
                    $password_valid = true;
                    
                    // Update to hashed password for security
                    try {
                        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                        $update_stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                        $update_stmt->execute([$hashed_password, $user['id']]);
                    } catch (Exception $e) {
                        // Log error but don't break login
                        error_log("Failed to update password hash: " . $e->getMessage());
                    }
                }
            }
            
            if ($user && $password_valid) {
                // Login successful
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];
                $_SESSION['user_role'] = $user['role'];
                
                // Handle remember me
                if ($remember_me) {
                    $token = bin2hex(random_bytes(32));
                    setcookie('remember_token', $token, time() + (86400 * 30), '/'); // 30 days
                    
                    // Store token in database
                    $stmt = $pdo->prepare("UPDATE users SET remember_token = ? WHERE id = ?");
                    $stmt->execute([$token, $user['id']]);
                }
                
                // Log the login activity
                logActivity($user['id'], 'login', 'User logged in successfully');
                
                // Store login log if table exists
                try {
                    $stmt = $pdo->prepare("INSERT INTO login_logs (user_id, ip_address, user_agent) VALUES (?, ?, ?)");
                    $stmt->execute([$user['id'], $_SERVER['REMOTE_ADDR'], $_SERVER['HTTP_USER_AGENT'] ?? '']);
                } catch (Exception $e) {
                    // Login logs table might not exist, continue without error
                }
                
                showAlert("Welcome back, " . $user['first_name'] . "!", 'success');
                redirect('dashboard.php');
            } else {
                $error_message = "Invalid email or password.";
            }
        } catch (Exception $e) {
            // Check if this is a demo login attempt
            if ($email === 'demo@sales.com' && $password === 'demo123') {
                $_SESSION['user_id'] = 1;
                $_SESSION['user_email'] = $email;
                $_SESSION['user_name'] = 'Demo User';
                $_SESSION['user_role'] = 'admin';
                
                showAlert("Welcome to the demo!", 'success');
                redirect('dashboard.php');
            } else {
                // Log the actual error for debugging
                error_log("Login database error: " . $e->getMessage());
                $error_message = "Unable to connect to the database. Please ensure the database is set up properly or try the demo login.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sales Management System - Login</title>
    <link rel="stylesheet" href="styles.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
</head>
<body>
    <div class="login-container">
        <div class="login-card">
            <div class="login-header">
                <h1>Welcome Back</h1>
                <p>Sign in to your Sales Management System</p>
            </div>
            
            <?php if (!empty($error_message)): ?>
                <div class="alert alert-error">
                    <i class="icon-error">⚠</i>
                    <?php echo htmlspecialchars($error_message); ?>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($success_message)): ?>
                <div class="alert alert-success">
                    <i class="icon-success">✓</i>
                    <?php echo htmlspecialchars($success_message); ?>
                </div>
            <?php endif; ?>
            
            <form class="login-form" method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" placeholder="Enter your email" 
                           value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" placeholder="Enter your password" required>
                    <div class="password-toggle" onclick="togglePassword()">
                        <i id="password-icon">👁</i>
                    </div>
                </div>
                
                <div class="form-options">
                    <label class="checkbox-container">
                        <input type="checkbox" id="remember" name="remember" 
                               <?php echo isset($_POST['remember']) ? 'checked' : ''; ?>>
                        <span class="checkmark"></span>
                        Remember me
                    </label>
                    <a href="forgot-password.php" class="forgot-password">Forgot password?</a>
                </div>
                
                <button type="submit" class="login-button">
                    <span class="button-text">Sign In</span>
                    <span class="button-loader" style="display: none;">
                        <i class="spinner">⟳</i> Signing In...
                    </span>
                </button>
            </form>
          
            <!-- <div class="demo-info">
                <small>
                    <strong>Demo Credentials:</strong><br>
                    Email: demo@sales.com<br>
                    Password: demo123
                </small>
            </div> -->
        </div>
        
        <div class="background-decoration">
            <div class="circle circle-1"></div>
            <div class="circle circle-2"></div>
            <div class="circle circle-3"></div>
        </div>
    </div>

    <script>
        // Form submission handling
        document.querySelector('.login-form').addEventListener('submit', function(e) {
            const button = document.querySelector('.login-button');
            const buttonText = document.querySelector('.button-text');
            const buttonLoader = document.querySelector('.button-loader');
            
            buttonText.style.display = 'none';
            buttonLoader.style.display = 'inline-flex';
            button.disabled = true;
        });

        // Password toggle functionality
        function togglePassword() {
            const passwordInput = document.getElementById('password');
            const passwordIcon = document.getElementById('password-icon');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                passwordIcon.textContent = '🙈';
            } else {
                passwordInput.type = 'password';
                passwordIcon.textContent = '👁';
            }
        }

        // Add input validation
        document.getElementById('email').addEventListener('blur', function() {
            const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (this.value && !emailPattern.test(this.value)) {
                this.style.borderColor = '#f56565';
                this.style.boxShadow = '0 0 0 3px rgba(245, 101, 101, 0.1)';
            } else if (this.value) {
                this.style.borderColor = '#48bb78';
                this.style.boxShadow = '0 0 0 3px rgba(72, 187, 120, 0.1)';
            }
        });

        document.getElementById('password').addEventListener('blur', function() {
            if (this.value && this.value.length < 6) {
                this.style.borderColor = '#f56565';
                this.style.boxShadow = '0 0 0 3px rgba(245, 101, 101, 0.1)';
            } else if (this.value) {
                this.style.borderColor = '#48bb78';
                this.style.boxShadow = '0 0 0 3px rgba(72, 187, 120, 0.1)';
            }
        });

        // Reset input styling on focus
        document.querySelectorAll('input').forEach(input => {
            input.addEventListener('focus', function() {
                this.style.borderColor = '#667eea';
                this.style.boxShadow = '0 0 0 3px rgba(102, 126, 234, 0.1)';
            });
        });

        // Auto-hide alerts after 5 seconds
        setTimeout(() => {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                alert.style.opacity = '0';
                alert.style.transform = 'translateY(-10px)';
                setTimeout(() => alert.remove(), 300);
            });
        }, 5000);
    </script>
</body>
</html>
