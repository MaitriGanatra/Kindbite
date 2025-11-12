<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

include 'db_connect.php';

$user_id = $_SESSION['user_id'];

// --- 1. Fetch user details ---
$stmt = $conn->prepare("SELECT username, email FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

// --- 2. Fetch user stats (Donations, Requests, Meals) ---
$donations_count = $conn->query("SELECT COUNT(*) as total FROM donations WHERE donor_id = $user_id")->fetch_assoc()['total'];
$requests_count = $conn->query("SELECT COUNT(*) as total FROM requests WHERE requester_id = $user_id")->fetch_assoc()['total'];

$completed_donations_result = $conn->query("SELECT COUNT(id) as total FROM donations WHERE donor_id = $user_id AND (status = 'completed' OR status = 'claimed')")->fetch_assoc();
$completed_donations = $completed_donations_result['total'] ?? 0;

// --- 3. MODIFIED: Fetch Notifications (Includes Messages) ---

// a) Get count of unread general notifications
$unread_notifs_result = $conn->query("SELECT COUNT(*) as unread_count FROM notifications WHERE user_id = $user_id AND is_read = 0")->fetch_assoc();
$notification_count = $unread_notifs_result['unread_count'];

// b) Get count of unread messages
$unread_msgs_result = $conn->query("
    SELECT COUNT(m.id) as unread_count 
    FROM messages m
    JOIN conversations c ON m.conversation_id = c.id
    WHERE (c.user_one_id = $user_id OR c.user_two_id = $user_id)
    AND m.sender_id != $user_id
    AND m.is_read = 0
")->fetch_assoc();
$unread_message_count = $unread_msgs_result['unread_count'];

// c) Add them together for the total red badge
$total_notification_count = $notification_count + $unread_message_count;

// Get the 10 most recent *general* notifications for the dropdown
$notifications = $conn->query("SELECT * FROM notifications WHERE user_id = $user_id ORDER BY created_at DESC LIMIT 10");

// Get the first letter of the username for the profile icon
$profile_initial = strtoupper(substr($user['username'], 0, 1));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | KindBite</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', sans-serif; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        nav { background: rgba(255, 255, 255, 0.95); backdrop-filter: blur(10px); box-shadow: 0 2px 20px rgba(0,0,0,0.1); padding: 20px 40px; display: flex; justify-content: space-between; align-items: center; }
        .logo { font-size: 28px; font-weight: 800; background: linear-gradient(135deg, #FF6B6B, #4ECDC4); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        .user-info { display: flex; align-items: center; gap: 20px; }
        .profile-area, .notification-area { position: relative; }
        .profile-icon { width: 45px; height: 45px; border-radius: 50%; background: linear-gradient(135deg, #FF6B6B, #4ECDC4); display: flex; align-items: center; justify-content: center; font-size: 22px; color: white; cursor: pointer; }
        .notification-bell { font-size: 24px; cursor: pointer; color: #444; }
        .notification-badge { position: absolute; top: -8px; right: -6px; background: #FF6B6B; color: #fff; border-radius: 50%; font-size: 12px; padding: 2px 6px; font-weight: bold; }
        
        /* Dropdown Styles */
        .profile-dropdown, .notification-dropdown { display: none; position: absolute; top: 60px; right: 0; background: white; border-radius: 10px; box-shadow: 0 10px 30px rgba(0,0,0,0.1); width: 240px; overflow: hidden; z-index: 1001; animation: fadeIn 0.2s ease; }
        .notification-dropdown { width: 350px; max-height: 400px; overflow-y: auto; }
        .profile-dropdown.active, .notification-dropdown.active { display: block; }
        .dropdown-header, .notification-header { padding: 15px 20px; border-bottom: 1px solid #eee; font-weight: 600; }
        .notification-header { font-size: 18px; }
        .profile-dropdown a, .notification-item { display: flex; align-items: center; gap: 15px; padding: 12px 20px; text-decoration: none; color: #333; font-size: 15px; transition: background-color 0.2s; }
        
        /* NEW: Style for message link */
        .profile-dropdown a .badge {
            background: #FF6B6B;
            color: white;
            padding: 2px 8px;
            border-radius: 10px;
            font-size: 12px;
            font-weight: 600;
            margin-left: auto; /* Pushes badge to the right */
        }

        .notification-item { flex-direction: column; align-items: flex-start; gap: 5px; cursor: pointer; }
        .profile-dropdown a:hover, .notification-item:hover { background-color: #f5f5f5; }
        .notification-item.unread { background-color: #f0f7ff; }
        .notification-item p { margin: 0; font-size: 14px; }
        .notification-item small { color: #888; }
        .notification-footer {
            padding: 10px 20px;
            text-align: center;
            border-top: 1px solid #eee;
            background: #f8f9fa;
        }
        .notification-footer a {
            font-size: 14px;
            font-weight: 600;
            color: #FF6B6B;
            text-decoration: none;
        }

        .logout-link { border-top: 1px solid #eee; }
        .dashboard-container { max-width: 1400px; margin: 40px auto; padding: 0 40px; }
        .welcome-section { background: white; border-radius: 20px; padding: 50px; margin-bottom: 40px; box-shadow: 0 20px 60px rgba(0,0,0,0.1); }
        .welcome-section h1 { font-size: 42px; background: linear-gradient(135deg, #FF6B6B, #4ECDC4); -webkit-background-clip: text; -webkit-text-fill-color: transparent; margin-bottom: 15px; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 30px; margin-bottom: 40px; }
        .stat-card { background: white; padding: 35px; border-radius: 20px; text-align: center; box-shadow: 0 10px 30px rgba(0,0,0,0.1); }
        .stat-number { font-size: 48px; font-weight: 800; background: linear-gradient(135deg, #FF6B6B, #4ECDC4); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        .stat-label { font-size: 16px; color: #666; font-weight: 500; margin-top: 10px; }
        .quick-actions { background: white; border-radius: 20px; padding: 50px; box-shadow: 0 20px 60px rgba(0,0,0,0.1); }
        .actions-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 25px; }
        .action-card { padding: 35px 25px; border-radius: 15px; text-align: center; color: white; text-decoration: none; transition: transform 0.3s; }
        .action-card:hover { transform: translateY(-8px); }
        .gradient-1 { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .action-icon { font-size: 48px; margin-bottom: 15px; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(-10px); } to { opacity: 1; transform: translateY(0); } }
    </style>
</head>
<body>
    <nav>
        <div class="logo">🍽 KindBite</div>
        <div class="user-info">
            <div class="notification-area">
                <div class="notification-bell" id="notificationBell">
                    🔔
                    <?php if ($total_notification_count > 0): ?>
                        <span class="notification-badge"><?php echo $total_notification_count; ?></span>
                    <?php endif; ?>
                </div>
                <div class="notification-dropdown" id="notificationDropdown">
                    <div class="notification-header">Notifications</div>
                    <?php if ($notifications->num_rows > 0): ?>
                        <?php while ($notif = $notifications->fetch_assoc()): ?>
                            <div class="notification-item <?php echo $notif['is_read'] == 0 ? 'unread' : ''; ?>" onclick="markAsRead(<?php echo $notif['id']; ?>)">
                                <p><?php echo htmlspecialchars($notif['message']); ?></p>
                                <small><?php echo date('M d, Y h:i A', strtotime($notif['created_at'])); ?></small>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="notification-item"><p>No new notifications.</p></div>
                    <?php endif; ?>
                    
                    <div class="notification-footer">
                        <a href="my_messages.php">View All Messages (<?php echo $unread_message_count; ?> new)</a>
                    </div>
                </div>
            </div>

            <div class="profile-area">
                <div class="profile-icon" id="profileIcon"><?php echo htmlspecialchars($profile_initial); ?></div>
                <div class="profile-dropdown" id="profileDropdown">
                    <div class="dropdown-header">
                        <h4><?php echo htmlspecialchars($user['username']); ?></h4>
                    </div>
                    <a href="profile.php"><span>👤</span> Profile</a>
                    
                    <a href="my_messages.php">
                        <span>💬</span>
                        My Messages
                        <?php if ($unread_message_count > 0): ?>
                            <span class="badge"><?php echo $unread_message_count; ?></span>
                        <?php endif; ?>
                    </a>
                    
                    <a href="edit-profile.php"><span>✏️</span> Edit Profile</a>
                    <a href="settings.php"><span>⚙️</span> Settings</a>
                    <a href="logout.php" class="logout-link"><span>🚪</span> Logout</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="dashboard-container">
        <div class="welcome-section"><h1>Welcome Back, <?php echo htmlspecialchars($user['username']); ?>! 🎉</h1></div>
        <div class="stats-grid">
            <div class="stat-card"><div class="stat-number"><?php echo $donations_count; ?></div><div class="stat-label">Total Donations</div></div>
            <div class="stat-card"><div class="stat-number"><?php echo $requests_count; ?></div><div class="stat-label">Total Requests</div></div>
            <div class="stat-card"><div class="stat-number"><?php echo $completed_donations; ?></div><div class="stat-label">Completed Donations</div></div>
        </div>
        <div class="quick-actions">
            <h2>Quick Actions</h2>
            <div class="actions-grid">
                <a href="services.php" class="action-card gradient-1"><div class="action-icon">🎁</div><h3>Services</h3></a>
                <a href="history.php" class="action-card gradient-1"><div class="action-icon">📜</div><h3>My History</h3></a>
                <a href="request_tracker.php" class="action-card gradient-1"><div class="action-icon">📝</div><h3>My Requests</h3></a>
                <a href="view_donations.php" class="action-card gradient-1"><div class="action-icon">👀</div><h3>Available Food</h3></a>
                <a href="my_messages.php" class="action-card gradient-1"><div class="action-icon">💬</div><h3>My Messages</h3></a>
                <a href="view_requests.php" class="action-card gradient-1"><div class="action-icon">🤝</div><h3>Help Others</h3></a>
                <a href="live_feed.php" class="action-card gradient-1"><div class="action-icon">📡</div><h3>Live Feed</h3></a>
            </div>
        </div>
    </div>

    <script>
        // --- Universal Dropdown Logic ---
        function setupDropdown(triggerId, dropdownId) {
            const trigger = document.getElementById(triggerId);
            const dropdown = document.getElementById(dropdownId);
            if (!trigger || !dropdown) return;

            trigger.addEventListener('click', function(event) {
                event.stopPropagation();
                // Close other dropdowns
                if (triggerId === 'profileIcon') {
                    document.getElementById('notificationDropdown').classList.remove('active');
                }
                if (triggerId === 'notificationBell') {
                    document.getElementById('profileDropdown').classList.remove('active');
                }
                // Toggle current
                dropdown.classList.toggle('active');
            });
        }

        setupDropdown('profileIcon', 'profileDropdown');
        setupDropdown('notificationBell', 'notificationDropdown');
        
        // Close dropdowns when clicking outside
        window.addEventListener('click', function(event) {
            document.querySelectorAll('.profile-dropdown, .notification-dropdown').forEach(dropdown => {
                if (dropdown.classList.contains('active')) {
                    dropdown.classList.remove('active');
                }
            });
        });

        // --- Mark Notification as Read Logic ---
        function markAsRead(notificationId) {
            fetch('mark_notification_read.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'notification_id=' + notificationId
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload(); // Reload page to update count and style
                } else {
                    console.error('Failed to mark notification as read:', data.message);
                }
            })
            .catch(error => console.error('Error:', error));
        }
    </script>
</body>
</html>