<?php
session_start();

// Redirect to login if the user is not authenticated.
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

include 'db_connect.php';

$user_id = $_SESSION['user_id'];
$update_message = '';

// Handle form submission to update settings.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get the values from the form. Use 0 if a checkbox is not checked.
    $email_notifications = isset($_POST['email_notifications']) ? 1 : 0;
    $push_notifications = isset($_POST['push_notifications']) ? 1 : 0;
    $new_request_alerts = isset($_POST['new_request_alerts']) ? 1 : 0;

    // Use an INSERT ... ON DUPLICATE KEY UPDATE query to handle both new and existing users.
    $stmt = $conn->prepare("
        INSERT INTO user_settings (user_id, email_notifications, push_notifications, new_request_alerts) 
        VALUES (?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE 
        email_notifications = VALUES(email_notifications), 
        push_notifications = VALUES(push_notifications), 
        new_request_alerts = VALUES(new_request_alerts)
    ");
    $stmt->bind_param("iiii", $user_id, $email_notifications, $push_notifications, $new_request_alerts);

    if ($stmt->execute()) {
        $update_message = "Settings saved successfully!";
    } else {
        $update_message = "Error: Could not save settings.";
    }
    $stmt->close();
}

// Fetch user details for the navigation header.
$stmt = $conn->prepare("SELECT username, email FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Fetch the user's current settings to display in the form.
$settings = null;
$stmt = $conn->prepare("SELECT * FROM user_settings WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows > 0) {
    $settings = $result->fetch_assoc();
} else {
    // If no settings exist for the user, create a default entry
    $conn->query("INSERT INTO user_settings (user_id) VALUES ($user_id)");
    // And fetch again
    $stmt->execute();
    $settings = $stmt->get_result()->fetch_assoc();
}
$stmt->close();
$conn->close();

// Prepare user initial for the profile icon.
$profile_initial = strtoupper(substr($user['username'], 0, 1));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - KindBite</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f8f9fa;
            color: #333;
        }

        /* Navigation */
        nav {
            background: white;
            box-shadow: 0 2px 20px rgba(0,0,0,0.08);
            position: fixed;
            width: 100%;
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
            width: 220px; overflow: hidden; z-index: 1001;
        }
        
        .profile-dropdown.active { display: block; }

        .dropdown-header { padding: 15px 20px; border-bottom: 1px solid #eee; }
        .dropdown-header h4, .dropdown-header p { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .profile-dropdown a { display: flex; align-items: center; gap: 10px; padding: 12px 20px; text-decoration: none; color: #333; font-size: 15px; }
        .profile-dropdown a:hover { background-color: #f5f5f5; }
        .logout-link { border-top: 1px solid #eee; }
        
        /* Main Content */
        main {
            padding: 120px 40px 40px;
            max-width: 900px;
            margin: 0 auto;
        }

        .settings-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 25px rgba(0,0,0,0.05);
            padding: 40px;
        }
        
        .settings-card h1 { font-size: 28px; margin-bottom: 30px; text-align: center; font-weight: 700; }
        .settings-section { margin-bottom: 35px; }
        .settings-section h3 { font-size: 20px; margin-bottom: 20px; padding-bottom: 15px; border-bottom: 1px solid #eee; }
        .setting-item { display: flex; justify-content: space-between; align-items: center; padding: 15px 0; border-bottom: 1px solid #f5f5f5; }
        .setting-item:last-child { border-bottom: none; }
        .setting-item-label h4 { font-size: 16px; font-weight: 600; }
        .setting-item-label p { font-size: 14px; color: #777; }

        .toggle-switch { position: relative; display: inline-block; width: 50px; height: 28px; }
        .toggle-switch input { opacity: 0; width: 0; height: 0; }
        .slider { position: absolute; cursor: pointer; top: 0; left: 0; right: 0; bottom: 0; background-color: #ccc; transition: .4s; border-radius: 34px; }
        .slider:before { position: absolute; content: ""; height: 20px; width: 20px; left: 4px; bottom: 4px; background-color: white; transition: .4s; border-radius: 50%; }
        input:checked + .slider { background-color: #4ECDC4; }
        input:checked + .slider:before { transform: translateX(22px); }
        
        .btn { padding: 10px 25px; border-radius: 30px; text-decoration: none; font-weight: 600; transition: all 0.3s ease; cursor: pointer; border: none; font-size: 14px; }
        .btn-secondary { background: #e9ecef; color: #333; }
        .btn-danger { background-color: #ffebee; color: #d32f2f; }
        
        .form-actions { display: flex; justify-content: flex-end; margin-top: 30px; }
        .btn-primary { background: linear-gradient(135deg, #FF6B6B, #4ECDC4); color: white; }
        
        .message { padding: 15px; border-radius: 8px; margin-bottom: 20px; }
        .success { background: #d4edda; color: #155724; border-left: 5px solid #155724;}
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
                        <h4><?php echo htmlspecialchars($user['username']); ?></h4>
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
        <div class="settings-card">
            <h1>Settings</h1>
            
            <?php if (!empty($update_message)): ?>
                <div class="message success"><?php echo $update_message; ?></div>
            <?php endif; ?>
            
            <form method="POST" action="settings.php">
                <div class="settings-section">
                    <h3>Notifications</h3>
                    <div class="setting-item">
                        <div class="setting-item-label">
                            <h4>Email Notifications</h4>
                            <p>Receive updates about your account and activity.</p>
                        </div>
                        <label class="toggle-switch">
                            <input type="checkbox" name="email_notifications" <?php echo ($settings['email_notifications'] ?? 1) ? 'checked' : ''; ?>>
                            <span class="slider"></span>
                        </label>
                    </div>
                    <div class="setting-item">
                        <div class="setting-item-label">
                            <h4>Push Notifications</h4>
                            <p>Get real-time alerts on your device.</p>
                        </div>
                        <label class="toggle-switch">
                            <input type="checkbox" name="push_notifications" <?php echo ($settings['push_notifications'] ?? 1) ? 'checked' : ''; ?>>
                            <span class="slider"></span>
                        </label>
                    </div>
                    <div class="setting-item">
                        <div class="setting-item-label">
                            <h4>New Request Alerts</h4>
                            <p>Notify me when new food requests are posted nearby.</p>
                        </div>
                        <label class="toggle-switch">
                            <input type="checkbox" name="new_request_alerts" <?php echo ($settings['new_request_alerts'] ?? 0) ? 'checked' : ''; ?>>
                            <span class="slider"></span>
                        </label>
                    </div>
                </div>
                
                <div class="settings-section">
                    <h3>Help & Support</h3>
                    <div class="setting-item">
                        <div class="setting-item-label">
                            <h4>Frequently Asked Questions</h4>
                            <p>Find answers to common questions about KindBite.</p>
                        </div>
                        <a href="faq.php" class="btn btn-secondary">Visit FAQ</a>
                    </div>
                    <div class="setting-item">
                        <div class="setting-item-label">
                            <h4>Contact Support</h4>
                            <p>Get in touch with our team for assistance.</p>
                        </div>
                        <a href="contact.php" class="btn btn-secondary">Contact</a>
                    </div>
                </div>

                <div class="settings-section">
                    <h3>Account</h3>
                    <div class="setting-item">
                        <div class="setting-item-label">
                            <h4>Change Password</h4>
                            <p>Update the password for your account.</p>
                        </div>
                        <a href="edit-profile.php" class="btn btn-secondary">Change</a>
                    </div>
                    <div class="setting-item">
                        <div class="setting-item-label">
                            <h4>Delete Account</h4>
                            <p>Permanently delete your account and all data.</p>
                        </div>
                        <button type="button" class="btn btn-danger" onclick="confirmDeletion()">Delete</button>
                    </div>
                </div>
                
                <div class="form-actions">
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
        
        function confirmDeletion() {
            // In a real application, you would have a more secure confirmation process.
            // This is a placeholder for demonstration.
            if (confirm("Are you sure you want to permanently delete your account? This action cannot be undone.")) {
                 // You would redirect to a script that handles the deletion logic.
                 // window.location.href = 'delete-account.php';
                 alert("Account deletion functionality is not yet implemented.");
            }
        }
    </script>
</body>
</html>
