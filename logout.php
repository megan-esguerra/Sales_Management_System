<?php
session_start();
require_once 'config.php';

// Log the logout activity if user was logged in
if (isLoggedIn()) {
    try {
        logActivity($_SESSION['user_id'], 'logout', 'User logged out');
    } catch (Exception $e) {
        // Continue with logout even if logging fails
    }
}

// Clear remember me cookie if it exists
if (isset($_COOKIE['remember_token'])) {
    setcookie('remember_token', '', time() - 3600, '/');
    
    // Clear remember token from database
    if (isLoggedIn()) {
        try {
            $pdo = getDatabaseConnection();
            $stmt = $pdo->prepare("UPDATE users SET remember_token = NULL WHERE id = ?");
            $stmt->execute([$_SESSION['user_id']]);
        } catch (Exception $e) {
            // Continue with logout even if database update fails
        }
    }
}

// Destroy session
session_destroy();

// Redirect to login page with success message
session_start();
showAlert('You have been successfully logged out.', 'success');

redirect('login.php');
?>
