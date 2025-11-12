<?php
session_start();

// If the user is not logged in, redirect them to the login page.
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Include the database connection file.
include 'db_connect.php';

$user_id = $_SESSION['user_id'];
$update_success_message = '';
$update_error_message = '';

// Handle the form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // --- 1. Handle Personal Information Update ---
    $new_username = $_POST['username'];
    $new_email = $_POST['email'];
    $new_phone = $_POST['phone'];
    
    // Prepare the update statement for user details
    $stmt = $conn->prepare("UPDATE users SET username = ?, email = ?, phone = ? WHERE id = ?");
    $stmt->bind_param("sssi", $new_username, $new_email, $new_phone, $user_id);
    
    if ($stmt->execute()) {
        $update_success_message = "Profile details updated successfully!";
        // Update session username if it changed
        $_SESSION['username'] = $new_username;
    } else {
        $update_error_message = "Error updating profile details. The email or username might already be in use.";
    }
    $stmt->close();

    // --- 2. Handle Password Change (only if new password is provided) ---
    if (!empty($_POST['newPassword'])) {
        $current_password = $_POST['currentPassword'];
        $new_password = $_POST['newPassword'];
        $confirm_password = $_POST['confirmPassword'];

        // First, get the current hashed password from the DB
        $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $user_data = $result->fetch_assoc();
        $stmt->close();

        // Verify the current password
        if (password_verify($current_password, $user_data['password'])) {
            // Check if new passwords match
            if ($new_password === $confirm_password) {
                // Hash the new password and update it in the database
                $new_hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                $stmt->bind_param("si", $new_hashed_password, $user_id);
                if ($stmt->execute()) {
                    $update_success_message .= " Password changed successfully!";
                } else {
                    $update_error_message .= " Error changing password.";
                }
                $stmt->close();
            } else {
                $update_error_message .= " New passwords do not match.";
            }
        } else {
            $update_error_message .= " Incorrect current password.";
        }
    }
}


// --- Fetch the user's latest data to display in the form ---
$stmt = $conn->prepare("SELECT username, email, phone FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user_result = $stmt->get_result();
$user = $user_result->fetch_assoc();
$stmt->close();
$conn->close();

// Prepare data for nav display
$profile_initial = strtoupper(substr($_SESSION['username'], 0, 1));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Profile - KindBite</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: #333;
        }
        /* Navigation */
        nav {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(10px);
            box-shadow: 0 2px 20px rgba(0,0,0,0.08);
            position: sticky;
            top: 0;
            z-index: 1000;
        }
        .nav-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .logo {
            font-size: 28px;
            font-weight: 800;
            background: linear-gradient(135deg, #FF6B6B, #4ECDC4);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            text-decoration: none;
        }
        .nav-links { display: flex; gap: 40px; align-items: center; }
        .nav-links a { text-decoration: none; color: #333; font-weight: 500; }
        .profile-area { position: relative; }
        .profile-icon {
            width: 45px; height: 45px; border-radius: 50%;
            background: linear-gradient(135deg, #FF6B6B, #4ECDC4);
            display: flex; align-items: center; justify-content: center;
            font-size: 22px; color: white; cursor: pointer;
        }
        .profile-dropdown {
            display: none; position: absolute; top: 60px; right: 0;
            background: white; border-radius: 10px; box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            width: 220px; overflow: hidden; animation: fadeIn 0.2s ease;
        }
        .profile-dropdown.active { display: block; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(-10px); } to { opacity: 1; transform: translateY(0); } }
        .dropdown-header { padding: 15px 20px; border-bottom: 1px solid #eee; }
        .dropdown-header h4, .dropdown-header p { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .profile-dropdown a { display: flex; align-items: center; gap: 10px; padding: 12px 20px; text-decoration: none; color: #333; font-size: 15px; }
        .profile-dropdown a:hover { background-color: #f5f5f5; }
        .logout-link { border-top: 1px solid #eee; }
        .logout-link:hover { background-color: #fff5f5 !important; color: #FF6B6B !important; }
        
        /* Main Content */
        main {
            padding: 40px;
            max-width: 900px;
            margin: 0 auto;
        }

        .edit-profile-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 15px 45px rgba(0,0,0,0.1);
            padding: 40px;
            animation: slideIn 0.5s ease;
        }
        
        .edit-profile-card h1 {
            font-size: 28px;
            margin-bottom: 30px;
            text-align: center;
            font-weight: 700;
        }
        .form-section { margin-bottom: 30px; }
        .form-section h3 { font-size: 20px; margin-bottom: 20px; padding-bottom: 10px; border-bottom: 1px solid #eee; }
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 25px; }
        .form-group { display: flex; flex-direction: column; }
        .form-group label { margin-bottom: 8px; font-weight: 600; font-size: 14px; }
        .form-group .input-wrapper { position: relative; }
        .form-group input { width: 100%; padding: 12px 15px; border: 2px solid #e0e0e0; border-radius: 8px; font-size: 15px; transition: all 0.3s ease; outline: none; }
        .form-group input:focus { border-color: #FF6B6B; box-shadow: 0 0 0 3px rgba(255, 107, 107, 0.1); }
        .password-toggle {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #999;
            font-size: 18px;
            user-select: none;
        }
        
        .form-actions { display: flex; justify-content: flex-end; gap: 15px; margin-top: 30px; }
        .btn { padding: 10px 25px; border-radius: 30px; text-decoration: none; font-weight: 600; transition: all 0.3s ease; cursor: pointer; border: none; font-size: 14px; }
        .btn-secondary { background: #e9ecef; color: #333; }
        .btn-secondary:hover { background: #dee2e6; }
        .btn-primary { background: linear-gradient(135deg, #FF6B6B, #4ECDC4); color: white; box-shadow: 0 4px 15px rgba(255, 107, 107, 0.3); }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 6px 25px rgba(255, 107, 107, 0.4); }
        
        .message { padding: 15px; border-radius: 8px; margin-bottom: 20px; font-size: 15px; border-left: 5px solid; }
        .success { background: #d4edda; color: #155724; border-color: #155724; }
        .error { background: #f8d7da; color: #721c24; border-color: #721c24; }
    </style>
</head>
<body>
    <nav>
        <div class="nav-container">
            <a href="index.php" class="logo">🍽️ KindBite</a>
           
            <div class="profile-area">
                <div class="profile-icon" id="profileIcon"><?php echo htmlspecialchars($profile_initial); ?></div>
                <div class="profile-dropdown" id="profileDropdown">
                    <div class="dropdown-header">
                        <h4><?php echo htmlspecialchars($_SESSION['username']); ?></h4>
                        <p><?php echo htmlspecialchars($user['email']); ?></p>
                    </div>
                    <a href="profile.php"><span>👤</span> Profile</a>
                    <a href="edit-profile.php"><span>✏️</span> Edit Profile</a>
                    
                    <a href="settings.php"><span>⚙️</span> Settings</a>
                    <a href="logout.php" class="logout-link"><span>🚪</span> Logout</a>
                </div>
            </div>
        </div>
    </nav>

    <main>
        <div class="edit-profile-card">
            <h1>Edit Profile</h1>

            <?php if (!empty($update_success_message)): ?>
                <div class="message success"><?php echo $update_success_message; ?></div>
            <?php endif; ?>
            <?php if (!empty($update_error_message)): ?>
                <div class="message error"><?php echo $update_error_message; ?></div>
            <?php endif; ?>

            <form id="editProfileForm" method="POST" action="edit-profile.php">
                <div class="form-section">
                    <h3>Personal Information</h3>
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="username">Username</label>
                            <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($user['username']); ?>">
                        </div>
                        <div class="form-group">
                            <label for="email">Email Address</label>
                            <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>">
                        </div>
                        <div class="form-group">
                            <label for="phone">Phone Number</label>
                            <input type="tel" id="phone" name="phone" value="<?php echo htmlspecialchars($user['phone']); ?>">
                        </div>
                    </div>
                </div>

                <div class="form-section">
                    <h3>Change Password</h3>
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="currentPassword">Current Password</label>
                            <div class="input-wrapper">
                                <input type="password" id="currentPassword" name="currentPassword" placeholder="Enter current password">
                                <span class="password-toggle" onclick="togglePassword('currentPassword')">👁️</span>
                            </div>
                        </div>
                        <div></div> <!-- Empty cell for alignment -->
                        <div class="form-group">
                            <label for="newPassword">New Password</label>
                             <div class="input-wrapper">
                                <input type="password" id="newPassword" name="newPassword" placeholder="Enter new password">
                                <span class="password-toggle" onclick="togglePassword('newPassword')">👁️</span>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="confirmPassword">Confirm New Password</label>
                             <div class="input-wrapper">
                                <input type="password" id="confirmPassword" name="confirmPassword" placeholder="Confirm new password">
                                <span class="password-toggle" onclick="togglePassword('confirmPassword')">👁️</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="window.location.href='profile.php'">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </div>
            </form>
        </div>
    </main>

    <script>
        const profileIcon = document.getElementById('profileIcon');
        const profileDropdown = document.getElementById('profileDropdown');

        profileIcon.addEventListener('click', (event) => {
            profileDropdown.classList.toggle('active');
            event.stopPropagation();
        });

        window.addEventListener('click', (event) => {
            if (profileDropdown && !profileDropdown.contains(event.target) && !profileIcon.contains(event.target)) {
                profileDropdown.classList.remove('active');
            }
        });
        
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

