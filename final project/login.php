<?php
session_start();
require_once 'db_connect.php'; 

// --- Redirect logged-in users ---
if (isset($_SESSION['role'])) {
    if ($_SESSION['role'] === 'admin') {
        header("Location: admin_dashboard.php");
        exit();
    } elseif ($_SESSION['role'] === 'user') {
        header("Location: user_dashboard.php");
        exit();
    }
}

$error_message = "";
// Determine login type from GET param or default to 'user'
$login_type = (isset($_GET['type']) && $_GET['type'] === 'admin') ? 'admin' : 'user';

// --- Handle form submission ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);
    $submitted_type = $_POST['login_type']; 

    if (empty($email) || empty($password)) {
        $error_message = "Please fill in all fields";
    } else {
        $table = 'users';
        $role_to_check = $submitted_type; 
        
        // MODIFIED QUERY: Select the new is_banned column
        $stmt = $conn->prepare("SELECT id, username, password, role, is_banned FROM {$table} WHERE email = ? AND role = ?");
        $stmt->bind_param("ss", $email, $role_to_check);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $account = $result->fetch_assoc();
            
            if (password_verify($password, $account['password'])) {
                
                // --- NEW BAN CHECK ---
                if ($account['is_banned'] == 1) {
                    $error_message = "Your account has been suspended. Please contact support.";
                } else {
                    // --- User is valid, not banned ---
                    // Set session variables
                    $_SESSION['user_id'] = $account['id'];
                    $_SESSION['username'] = $account['username'];
                    $_SESSION['role'] = $account['role'];
                    
                    // Redirect based on role
                    if ($account['role'] === 'admin') {
                        header("Location: admin_dashboard.php");
                    } else {
                        header("Location: user_dashboard.php");
                    }
                    exit();
                }
                // --- END NEW BAN CHECK ---

            } else {
                $error_message = "Invalid email or password";
            }
        } else {
            $error_message = "Invalid email or password";
        }
        $stmt->close();
    }
    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - KindBite</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 20px;
            position: relative;
        }
        .bg-animation {
            position: fixed; top: 0; left: 0; width: 100%; height: 100%;
            overflow: hidden; z-index: 0;
        }
        .bg-animation span {
            position: absolute; display: block; background: rgba(255, 255, 255, 0.1);
            animation: float 25s infinite; bottom: -150px;
        }
        .bg-animation span:nth-child(1) { left: 25%; width: 80px; height: 80px; animation-delay: 0s; }
        .bg-animation span:nth-child(2) { left: 10%; width: 20px; height: 20px; animation-delay: 2s; animation-duration: 12s; }
        .bg-animation span:nth-child(3) { left: 70%; width: 20px; height: 20px; animation-delay: 4s; }
        .bg-animation span:nth-child(4) { left: 40%; width: 60px; height: 60px; animation-delay: 0s; animation-duration: 18s; }
        @keyframes float {
            0% { transform: translateY(0) rotate(0deg); opacity: 1; border-radius: 0; }
            100% { transform: translateY(-120vh) rotate(720deg); opacity: 0; border-radius: 50%; }
        }
        .login-container {
            background: white; border-radius: 20px; box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            max-width: 450px; width: 100%; padding: 50px 40px;
            position: relative; z-index: 10; animation: slideIn 0.5s ease;
        }
        @keyframes slideIn { from { opacity: 0; transform: translateY(30px); } to { opacity: 1; transform: translateY(0); } }
        .logo-section { text-align: center; margin-bottom: 30px; }
        .logo-text { font-size: 32px; font-weight: 800; background: linear-gradient(135deg, #FF6B6B, #4ECDC4); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        .login-type-switcher { display: flex; background: #f5f6fa; border-radius: 12px; padding: 5px; margin-bottom: 30px; position: relative; }
        .type-option {
            flex: 1;
            padding: 12px;
            text-align: center;
            cursor: pointer;
            border-radius: 8px;
            font-weight: 600;
            transition: color 0.3s ease;
            position: relative;
            z-index: 2;
            color: #333;
            text-decoration: none;
        }
        .type-option.active { color: white; }
        .type-slider { position: absolute; top: 5px; left: 5px; width: calc(50% - 5px); height: calc(100% - 10px); background: linear-gradient(135deg, #FF6B6B, #4ECDC4); border-radius: 8px; transition: transform 0.3s ease; z-index: 1; }
        .type-slider.admin { transform: translateX(calc(100% + 5px)); background: linear-gradient(135deg, #667eea, #764ba2); }
        .form-group { margin-bottom: 25px; }
        .input-wrapper { position: relative; }
        .input-icon { position: absolute; left: 15px; top: 50%; transform: translateY(-50%); color: #999; }
        .form-group input { width: 100%; padding: 14px 45px; border: 2px solid #e0e0e0; border-radius: 10px; font-size: 15px; outline: none; transition: all 0.3s ease; }
        .form-group input:focus { border-color: #FF6B6B; box-shadow: 0 0 0 3px rgba(255, 107, 107, 0.1); }
        body.admin-mode .form-group input:focus { border-color: #667eea; box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1); }
        .password-toggle { position: absolute; right: 15px; top: 50%; transform: translateY(-50%); cursor: pointer; color: #999; user-select: none; }
        .extra-links {
            text-align: right;
            margin-top: -15px;
            margin-bottom: 20px;
            font-size: 14px;
        }
        .extra-links a {
            color: #FF6B6B;
            text-decoration: none;
            font-weight: 600;
        }
        body.admin-mode .extra-links a {
             color: #667eea;
        }
        .btn-login { width: 100%; padding: 15px; background: linear-gradient(135deg, #FF6B6B, #4ECDC4); color: white; border: none; border-radius: 10px; font-size: 16px; font-weight: 600; cursor: pointer; transition: all 0.3s ease; }
        body.admin-mode .btn-login { background: linear-gradient(135deg, #667eea, #764ba2); }
        .btn-login:hover { transform: translateY(-2px); }
        .error-message { background: #ffe6e6; color: #d32f2f; padding: 12px; border-radius: 8px; margin-bottom: 20px; font-size: 14px; border-left: 4px solid #d32f2f; animation: shake 0.5s ease; }
        @keyframes shake { 0%, 100% { transform: translateX(0); } 25% { transform: translateX(-8px); } 75% { transform: translateX(8px); } }
        .signup-link { text-align: center; color: #666; font-size: 15px; margin-top: 30px; }
        .signup-link a { color: #FF6B6B; text-decoration: none; font-weight: 600; }
        .signup-link.hide { display: none; }
    </style>
</head>
<body class="<?php echo $login_type === 'admin' ? 'admin-mode' : ''; ?>">
    <div class="bg-animation">
        <span></span><span></span><span></span><span></span>
    </div>

    <div class="login-container">
        <div class="logo-section">
            <div class="logo-text">🍽 KindBite</div>
        </div>

        <div class="login-type-switcher">
            <div class="type-slider <?php echo $login_type === 'admin' ? 'admin' : ''; ?>"></div>
            <a href="?type=user" class="type-option <?php echo $login_type === 'user' ? 'active' : ''; ?>">👤 User Login</a>
            <a href="?type=admin" class="type-option <?php echo $login_type === 'admin' ? 'active' : ''; ?>">🛡 Admin Login</a>
        </div>

        <?php if (!empty($error_message)): ?>
            <div class="error-message">⚠ <?php echo htmlspecialchars($error_message); ?></div>
        <?php endif; ?>

        <form method="POST" action="login.php?type=<?php echo $login_type; ?>">
            <input type="hidden" name="login_type" value="<?php echo $login_type; ?>">
            
            <div class="form-group">
                <div class="input-wrapper">
                    <span class="input-icon">✉️</span>
                    <input type="email" name="email" placeholder="Enter your email" required>
                </div>
            </div>

            <div class="form-group">
                <div class="input-wrapper">
                    <span class="input-icon">🔒</span>
                    <input type="password" id="password" name="password" placeholder="Enter your password" required>
                    <span class="password-toggle" onclick="togglePassword()">👁️</span>
                </div>
            </div>
            
            <div class="extra-links">
                <a href="forgot_password.php?type=<?php echo $login_type; ?>">Forgot Password?</a>
            </div>

            <button type="submit" class="btn-login">
                <?php echo $login_type === 'admin' ? 'Login to Dashboard' : 'Login'; ?>
            </button>
        </form>

        <div class="signup-link <?php echo $login_type === 'admin' ? 'hide' : ''; ?>">
            Don't have an account? <a href="register.php">Sign Up</a>
        </div>
    </div>

    <script>
        function togglePassword() {
            const passwordInput = document.getElementById('password');
            const toggle = document.querySelector('.password-toggle');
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