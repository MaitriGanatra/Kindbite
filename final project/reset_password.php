<?php
session_start();
require_once 'db_connect.php';

$message = "";
$message_type = ""; // "success" or "error"
$token = $_GET['token'] ?? '';
$show_form = false;

if (empty($token)) {
    $message = "No reset token provided. The link is invalid.";
    $message_type = "error";
} else {
    // Check if token is valid and not expired
    $stmt = $conn->prepare("SELECT id FROM users WHERE reset_token = ? AND reset_token_expires > NOW()");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        // Token is valid, show the password reset form
        $show_form = true;
    } else {
        $message = "This password reset link is invalid or has expired.";
        $message_type = "error";
    }
}

// Handle form submission (when user enters new password)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $show_form) {
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $posted_token = $_POST['token'];

    if ($password !== $confirm_password) {
        $message = "Passwords do not match.";
        $message_type = "error";
    } elseif (strlen($password) < 8) {
        $message = "Password must be at least 8 characters long.";
        $message_type = "error";
    } else {
        // All good, update the password
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        // Update password and NULL the token so it can't be reused
        $stmt_update = $conn->prepare("UPDATE users SET password = ?, reset_token = NULL, reset_token_expires = NULL WHERE reset_token = ?");
        $stmt_update->bind_param("ss", $hashed_password, $posted_token);
        $stmt_update->execute();

        $message = "Password reset successfully! You can now log in with your new password.";
        $message_type = "success";
        $show_form = false; // Hide form after success
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - KindBite</title>
    <style>
        /* (Using the same styles as login.php) */
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', sans-serif; min-height: 100vh; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); display: flex; align-items: center; justify-content: center; padding: 40px 20px; }
        .login-container { background: white; border-radius: 20px; box-shadow: 0 20px 60px rgba(0,0,0,0.3); max-width: 450px; width: 100%; padding: 50px 40px; z-index: 10; }
        .logo-section { text-align: center; margin-bottom: 30px; }
        .logo-text { font-size: 32px; font-weight: 800; background: linear-gradient(135deg, #FF6B6B, #4ECDC4); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        h2 { text-align: center; margin-bottom: 20px; color: #333; }
        .message { padding: 12px; border-radius: 8px; margin-bottom: 20px; font-size: 14px; border-left: 4px solid; }
        .message.success { background: #d4edda; color: #155724; border-color: #155724; }
        .message.error { background: #f8d7da; color: #721c24; border-color: #721c24; }
        .form-group { margin-bottom: 25px; }
        .input-wrapper { position: relative; }
        .input-icon { position: absolute; left: 15px; top: 50%; transform: translateY(-50%); color: #999; }
        .form-group input { width: 100%; padding: 14px 45px; border: 2px solid #e0e0e0; border-radius: 10px; font-size: 15px; }
        .password-toggle { position: absolute; right: 15px; top: 50%; transform: translateY(-50%); cursor: pointer; color: #999; user-select: none; }
        .btn-login { width: 100%; padding: 15px; background: linear-gradient(135deg, #FF6B6B, #4ECDC4); color: white; border: none; border-radius: 10px; font-size: 16px; font-weight: 600; cursor: pointer; }
        .login-link { text-align: center; color: #666; font-size: 15px; margin-top: 30px; }
        .login-link a { color: #FF6B6B; text-decoration: none; font-weight: 600; }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="logo-section">
            <div class="logo-text">🍽 KindBite</div>
        </div>
        <h2>Set Your New Password</h2>

        <?php if ($message): ?>
            <div class="message <?php echo $message_type; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <?php if ($show_form): ?>
            <form method="POST" action="">
                <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
                
                <div class="form-group">
                    <div class="input-wrapper">
                        <span class="input-icon">🔒</span>
                        <input type="password" id="password" name="password" placeholder="Enter new password" required>
                        <span class="password-toggle" onclick="togglePassword('password')">👁️</span>
                    </div>
                </div>
                <div class="form-group">
                    <div class="input-wrapper">
                        <span class="input-icon">🔒</span>
                        <input type="password" id="confirm_password" name="confirm_password" placeholder="Confirm new password" required>
                        <span class="password-toggle" onclick="togglePassword('confirm_password')">👁️</span>
                    </div>
                </div>
                <button type="submit" class="btn-login">Update Password</button>
            </form>
        <?php else: ?>
            <div class="login-link">
                <a href="login.php">Back to Login</a>
            </div>
        <?php endif; ?>
    </div>

    <script>
        function togglePassword(inputId) {
            const passwordInput = document.getElementById(inputId);
            const toggle = passwordInput.nextElementSibling;
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggle.textContent = '🙈';
            } else {
                passwordInput.type = 'password';
                toggle.textContent = '👁️';
            }
        }
    </script>
</body>
</html>