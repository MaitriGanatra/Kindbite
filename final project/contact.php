<?php
session_start();
include 'db_connect.php';

$message_sent = false;
$user_id = $_SESSION['user_id'] ?? null;
$user = null;

// If a user is logged in, fetch their details to pre-fill the form
if ($user_id) {
    $stmt = $conn->prepare("SELECT username, email FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $message = $_POST['message'];

    // Prepare and execute the SQL to insert the message into the database
    $stmt = $conn->prepare("INSERT INTO contact_messages (user_id, name, email, message) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("isss", $user_id, $name, $email, $message);
    
    if ($stmt->execute()) {
        $message_sent = true;
    }
    $stmt->close();
}
$conn->close();

// Prepare user initial for the profile icon if they are logged in
$profile_initial = $user ? strtoupper(substr($user['username'], 0, 1)) : '👤';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us - KindBite</title>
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
            max-width: 800px;
            margin: 0 auto;
        }

        .contact-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 25px rgba(0,0,0,0.05);
            padding: 40px;
            text-align: center;
        }
        
        .contact-card h1 { font-size: 28px; margin-bottom: 15px; font-weight: 700; }
        .contact-card p { color: #777; margin-bottom: 30px; }

        .form-group { margin-bottom: 20px; text-align: left; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 600; }
        .form-group input, .form-group textarea { width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px; font-size: 16px; }
        .form-group textarea { min-height: 120px; resize: vertical; }

        .btn-primary {
            padding: 12px 30px;
            border-radius: 30px;
            background: linear-gradient(135deg, #FF6B6B, #4ECDC4);
            color: white;
            border: none;
            cursor: pointer;
            font-weight: 600;
            transition: transform 0.2s ease;
        }
        .btn-primary:hover { transform: translateY(-2px); }

        .success-message {
            padding: 20px;
            background: #d4edda;
            color: #155724;
            border-left: 5px solid #155724;
            border-radius: 8px;
            text-align: left;
        }
    </style>
</head>
<body>
    <nav>
        <div class="nav-container">
            <a href="index.php" class="logo">🍽️ KindBite</a>
            <?php if ($user): ?>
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
            <?php endif; ?>
        </div>
    </nav>

    <main>
        <div class="contact-card">
            <h1>Contact Us</h1>
            <p>Have questions? We'd love to hear from you.</p>
            
            <?php if ($message_sent): ?>
                <div class="success-message">
                    <h3>Thank You!</h3>
                    <p>Your message has been received. We'll get back to you shortly.</p>
                </div>
            <?php else: ?>
                <form method="POST" action="contact.php">
                    <div class="form-group">
                        <label for="name">Name</label>
                        <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($user['username'] ?? ''); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="message">Message</label>
                        <textarea id="message" name="message" required></textarea>
                    </div>
                    <button type="submit" class="btn-primary">Send Message</button>
                </form>
            <?php endif; ?>
        </div>
    </main>

    <script>
        const profileIcon = document.getElementById('profileIcon');
        const profileDropdown = document.getElementById('profileDropdown');

        if (profileIcon) {
            profileIcon.addEventListener('click', (event) => {
                profileDropdown.classList.toggle('active');
                event.stopPropagation();
            });

            window.addEventListener('click', (event) => {
                if (profileDropdown && !profileDropdown.contains(event.target) && !profileIcon.contains(event.target)) {
                    profileDropdown.classList.remove('active');
                }
            });
        }
    </script>
</body>
</html>

