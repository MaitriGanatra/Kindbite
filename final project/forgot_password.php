<?php
session_start();
require_once 'db_connect.php';

$message = "";
$message_type = ""; // "success" or "error"
$show_link = false;
$reset_link = "";

// Get login type (user or admin) to style the page
$login_type = (isset($_GET['type']) && $_GET['type'] === 'admin') ? 'admin' : 'user';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $conn->real_escape_string($_POST['email']);
    $role = $conn->real_escape_string($_POST['login_type']);

    // Check if user exists with that email and role
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? AND role = ?");
    $stmt->bind_param("ss", $email, $role);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        // User found, generate token
        $token = bin2hex(random_bytes(32)); // 64-character token
// --- THIS IS THE NEW, FIXED CODE ---
// Store token in database and let MySQL calculate the expiry time
// This avoids all timezone problems.
$stmt_update = $conn->prepare("UPDATE users SET reset_token = ?, reset_token_expires = DATE_ADD(NOW(), INTERVAL 1 HOUR) WHERE email = ?");
$stmt_update->bind_param("ss", $token, $email);
        $stmt_update->execute();

        // --- THIS IS THE "DEMO MODE" PART ---
        // In a real app, you would email this link. We will display it.
        $reset_link = "http://localhost/final project/reset_password.php?token=" . $token;
        $show_link = true;
        $message_type = "success";
        $message = "Success! (Demo Mode) Please copy the link below to reset your password.";

    } else {
        // To prevent "email-fishing", we show a generic message
        // even if the email doesn't exist.
        $message_type = "success";
        $message = "If an account with that email exists, a reset link has been generated.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - KindBite</title>
    <style>
        /* (Using the same styles as login.php) */
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', sans-serif; min-height: 100vh; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); display: flex; align-items: center; justify-content: center; padding: 40px 20px; }
        .login-container { background: white; border-radius: 20px; box-shadow: 0 20px 60px rgba(0,0,0,0.3); max-width: 450px; width: 100%; padding: 50px 40px; z-index: 10; }
        .logo-section { text-align: center; margin-bottom: 30px; }
        .logo-text { font-size: 32px; font-weight: 800; background: linear-gradient(135deg, #FF6B6B, #4ECDC4); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        h2 { text-align: center; margin-bottom: 10px; color: #333; }
        .message { padding: 12px; border-radius: 8px; margin-bottom: 20px; font-size: 14px; border-left: 4px solid; }
        .message.success { background: #d4edda; color: #155724; border-color: #155724; }
        .message.error { background: #f8d7da; color: #721c24; border-color: #721c24; }
        .form-group { margin-bottom: 25px; }
        .input-wrapper { position: relative; }
        .input-icon { position: absolute; left: 15px; top: 50%; transform: translateY(-50%); color: #999; }
        .form-group input { width: 100%; padding: 14px 45px; border: 2px solid #e0e0e0; border-radius: 10px; font-size: 15px; }
        .btn-login { width: 100%; padding: 15px; background: linear-gradient(135deg, #FF6B6B, #4ECDC4); color: white; border: none; border-radius: 10px; font-size: 16px; font-weight: 600; cursor: pointer; }
        .login-link { text-align: center; color: #666; font-size: 15px; margin-top: 30px; }
        .login-link a { color: #FF6B6B; text-decoration: none; font-weight: 600; }
        .link-box { word-wrap: break-word; background: #f1f1f1; padding: 10px; border-radius: 8px; margin-top: 10px; }
        .link-box a { color: #FF6B6B; font-weight: 600; }
        
        /* Admin theme styles */
        body.admin-mode { background: linear-gradient(135deg, #667eea, #764ba2); }
        body.admin-mode .btn-login { background: linear-gradient(135deg, #667eea, #764ba2); }
        body.admin-mode .login-link a { color: #667eea; }
        body.admin-mode .link-box a { color: #667eea; }
    </style>
</head>
<body class="<?php echo $login_type === 'admin' ? 'admin-mode' : ''; ?>">
    <div class="login-container">
        <div class="logo-section">
            <div class="logo-text">🍽 KindBite</div>
        </div>
        <h2>Reset Password</h2>
        <p style="text-align:center; color:#666; margin-bottom:20px;">
            Enter your email to receive a password reset link.
        </p>

        <?php if ($message): ?>
            <div class="message <?php echo $message_type; ?>">
                <?php echo $message; ?>
                <?php if ($show_link): ?>
                    <div class="link-box">
                        <a href="<?php echo $reset_link; ?>" target="_blank"><?php echo $reset_link; ?></a>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <input type="hidden" name="login_type" value="<?php echo $login_type; ?>">
            <div class="form-group">
                <div class="input-wrapper">
                    <span class="input-icon">✉️</span>
                    <input type="email" name="email" placeholder="Enter your email" required>
                </div>
            </div>
            <button type="submit" class="btn-login">Send Reset Link</button>
        </form>

        <div class="login-link">
            Remembered your password? <a href="login.php?type=<?php echo $login_type; ?>">Login</a>
        </div>
    </div>
</body>
</html>