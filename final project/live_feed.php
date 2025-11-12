<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

include 'db_connect.php';

$user_id = $_SESSION['user_id'];

// Fetch user details
$stmt = $conn->prepare("SELECT username FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

// Fetch notifications
$stmt = $conn->prepare("SELECT COUNT(*) as unread_count FROM notifications WHERE user_id = ? AND is_read = 0");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$notification_count = $stmt->get_result()->fetch_assoc()['unread_count'];

// NOTE: We have removed the old activity query. It's now in get_live_data.php
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Live Feed | KindBite</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }

        /* ... (All your other CSS from live_feed.php) ... */
        /* ... (It's all the same, so I am omitting it for brevity) ... */
        /* ... (Just paste your original CSS here) ... */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }

        /* Navigation */
        nav {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            box-shadow: 0 2px 20px rgba(0, 0, 0, 0.1);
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
            background-clip: text;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .user-name {
            font-weight: 600;
            color: #333;
        }

        .notification-bell {
            position: relative;
            cursor: pointer;
            font-size: 24px;
            transition: transform 0.3s ease;
        }

        .notification-bell:hover {
            transform: scale(1.1);
        }

        .notification-badge {
            position: absolute;
            top: -8px;
            right: -8px;
            background: linear-gradient(135deg, #FF6B6B, #FF8E8E);
            color: white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            font-size: 12px;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 2px 10px rgba(255, 107, 107, 0.5);
        }

        .notification-dropdown {
            display: none;
            position: absolute;
            top: 60px;
            right: 40px;
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
            width: 350px;
            max-height: 400px;
            overflow-y: auto;
            z-index: 1000;
            animation: slideDown 0.3s ease;
        }

        .notification-dropdown.active {
            display: block;
        }

        .notification-header {
            padding: 20px;
            border-bottom: 2px solid #f0f0f0;
            font-weight: 700;
            font-size: 18px;
            color: #333;
        }

        .notification-item {
            padding: 15px 20px;
            border-bottom: 1px solid #f0f0f0;
            cursor: pointer;
            transition: background 0.2s ease;
        }

        .notification-item:hover {
            background: #f9f9f9;
        }

        .notification-item.unread {
            background: #f0f7ff;
        }

        .notification-item.unread::before {
            content: '';
            display: inline-block;
            width: 8px;
            height: 8px;
            background: #FF6B6B;
            border-radius: 50%;
            margin-right: 10px;
        }

        .notification-text {
            font-size: 14px;
            color: #333;
            margin-bottom: 5px;
        }

        .notification-time {
            font-size: 12px;
            color: #999;
        }

        .btn {
            padding: 10px 25px;
            border-radius: 25px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            cursor: pointer;
            border: none;
        }

        .btn-logout {
            background: linear-gradient(135deg, #FF6B6B, #4ECDC4);
            color: white;
            box-shadow: 0 4px 15px rgba(255, 107, 107, 0.3);
        }

        .btn-logout:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 25px rgba(255, 107, 107, 0.4);
        }

        .btn-back {
            background: #667eea;
            color: white;
            margin-bottom: 30px;
            display: inline-block;
        }

        .btn-back:hover {
            background: #5568d3;
            transform: translateY(-2px);
        }

        /* Container */
        .container {
            max-width: 1200px;
            margin: 40px auto;
            padding: 0 40px;
        }

        .page-header {
            background: white;
            border-radius: 20px;
            padding: 40px;
            margin-bottom: 30px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.1);
            animation: fadeInUp 0.6s ease;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .page-header h1 {
            font-size: 42px;
            background: linear-gradient(135deg, #FF6B6B, #4ECDC4);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 10px;
        }

        .page-header p {
            font-size: 16px;
            color: #666;
        }

        .live-indicator {
            display: flex;
            align-items: center;
            gap: 10px;
            background: linear-gradient(135deg, #FF6B6B, #4ECDC4);
            padding: 12px 25px;
            border-radius: 30px;
            color: white;
            font-weight: 600;
        }

        .pulse {
            width: 12px;
            height: 12px;
            background: white;
            border-radius: 50%;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0%, 100% {
                opacity: 1;
                transform: scale(1);
            }
            50% {
                opacity: 0.5;
                transform: scale(1.3);
            }
        }

        /* Activity Feed */
        .activity-feed {
            display: grid;
            gap: 20px;
        }

        .activity-card {
            background: white;
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            animation: fadeInUp 0.6s ease;
            display: flex;
            gap: 20px;
            border-left: 5px solid transparent;
        }
        
        /* This is a new animation for new items */
        @keyframes slideInNew {
            from {
                opacity: 0;
                transform: translateX(-20px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }
        .activity-card.new-item {
            animation: slideInNew 0.5s ease;
        }


        .activity-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 45px rgba(0, 0, 0, 0.15);
        }

        .activity-card.donation {
            border-left-color: #4ECDC4;
        }

        .activity-card.request {
            border-left-color: #FFA500;
        }

        .activity-icon {
            font-size: 48px;
            width: 60px;
            height: 60px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 15px;
            flex-shrink: 0;
        }

        .activity-icon.donation {
            background: linear-gradient(135deg, #4ECDC4, #44A08D);
        }

        .activity-icon.request {
            background: linear-gradient(135deg, #FFA500, #FFB84D);
        }

        .activity-content {
            flex: 1;
        }

        .activity-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 15px;
        }

        .activity-type {
            display: inline-block;
            padding: 6px 15px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
        }

        .activity-type.donation {
            background: linear-gradient(135deg, #4ECDC4, #44A08D);
            color: white;
        }

        .activity-type.request {
            background: linear-gradient(135deg, #FFA500, #FFB84D);
            color: white;
        }

        .activity-title {
            font-size: 22px;
            font-weight: 700;
            color: #333;
            margin-bottom: 10px;
        }

        .activity-user {
            color: #667eea;
            font-weight: 600;
        }

        .activity-details {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            margin-bottom: 15px;
        }

        .activity-detail {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #666;
            font-size: 14px;
        }

        .activity-detail span {
            font-weight: 600;
        }

        .activity-time {
            font-size: 13px;
            color: #999;
        }

        .status-badge {
            padding: 6px 15px;
            border-radius: 15px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
        }

        .status-badge.pending {
            background: linear-gradient(135deg, #FFA500, #FFB84D);
            color: white;
        }
        .status-badge.active {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
        }

        .status-badge.accepted {
            background: linear-gradient(135deg, #4ECDC4, #44A08D);
            color: white;
        }

        .status-badge.completed, .status-badge.fulfilled {
            background: linear-gradient(135deg, #28a745, #34ce57);
            color: white;
        }
        
        .status-badge.claimed {
            background: #d1ecf1;
            color: #0c5460;
        }
        
        .status-badge.rejected, .status-badge.cancelled {
            background: #f8d7da;
            color: #721c24;
        }


        .empty-state {
            background: white;
            border-radius: 20px;
            padding: 80px 40px;
            text-align: center;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }

        .empty-state-icon {
            font-size: 80px;
            margin-bottom: 20px;
        }

        .empty-state h3 {
            font-size: 28px;
            color: #333;
            margin-bottom: 10px;
        }

        .empty-state p {
            font-size: 16px;
            color: #666;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @media (max-width: 768px) {
            nav {
                padding: 15px 20px;
            }

            .container {
                padding: 0 20px;
            }

            .page-header {
                padding: 25px;
                flex-direction: column;
                gap: 20px;
            }

            .activity-card {
                flex-direction: column;
            }

            .activity-details {
                flex-direction: column;
                gap: 10px;
            }

            .notification-dropdown {
                right: 20px;
                width: calc(100vw - 40px);
            }
        }
    </style>
</head>
<body>
    <nav>
        <div class="logo">🍽 KindBite</div>
        <div class="user-info">
            <span class="user-name">Hello, <?php echo htmlspecialchars($user['username']); ?>!</span>
            <div class="notification-bell" onclick="toggleNotifications()">
                🔔
                <?php if ($notification_count > 0): ?>
                    <span class="notification-badge"><?php echo $notification_count; ?></span>
                <?php endif; ?>
            </div>
            <a href="logout.php" class="btn btn-logout">Logout</a>
        </div>
    </nav>

    <div class="notification-dropdown" id="notificationDropdown">
        <div class="notification-header">Notifications</div>
        <?php
        $stmt = $conn->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 10");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $notifications = $stmt->get_result();
        
        if ($notifications->num_rows > 0):
            while ($notif = $notifications->fetch_assoc()):
        ?>
            <div class="notification-item <?php echo $notif['is_read'] == 0 ? 'unread' : ''; ?>" 
                 onclick="markAsRead(<?php echo $notif['id']; ?>)">
                <div class="notification-text"><?php echo htmlspecialchars($notif['message']); ?></div>
                <div class="notification-time"><?php echo date('M d, Y h:i A', strtotime($notif['created_at'])); ?></div>
            </div>
        <?php 
            endwhile;
        else:
        ?>
            <div class="notification-item">
                <div class="notification-text">No notifications yet</div>
            </div>
        <?php endif; ?>
    </div>

    <div class="container">
        <a href="user_dashboard.php" class="btn btn-back">← Back to Dashboard</a>
        
        <div class="page-header">
            <div>
                <h1>Live Feed 📡</h1>
                <p>Real-time activity from the KindBite community</p>
            </div>
            <div class="live-indicator">
                <span class="pulse"></span>
                LIVE
            </div>
        </div>

        <div class="activity-feed" id="activity-feed-container">
            <div class="empty-state">
                <h3>Loading live feed...</h3>
            </div>
        </div>
    </div>

    <script>
        function toggleNotifications() {
            const dropdown = document.getElementById('notificationDropdown');
            dropdown.classList.toggle('active');
        }

        function markAsRead(notificationId) {
            fetch('mark_notification_read.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'notification_id=' + notificationId
            }).then(() => {
                location.reload(); // Reload to update notification count
            });
        }

        // Close dropdown when clicking outside
        document.addEventListener('click', function(event) {
            const dropdown = document.getElementById('notificationDropdown');
            const bell = document.querySelector('.notification-bell');
            
            if (dropdown && !bell.contains(event.target) && !dropdown.contains(event.target)) {
                dropdown.classList.remove('active');
            }
        });

        // --- NEW AJAX LIVE FEED LOGIC ---
        
        const feedContainer = document.getElementById('activity-feed-container');

        // Function to fetch and update the feed
        async function updateFeed() {
            try {
                const response = await fetch('get_live_data.php');
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                const newHtml = await response.text();
                
                // This is a simple way to update. 
                // It replaces the content but avoids a full page flash.
                feedContainer.innerHTML = newHtml;
                
            } catch (error) {
                console.error('Error fetching live feed:', error);
                feedContainer.innerHTML = '<div class="empty-state"><h3>Error loading feed</h3><p>Could not connect to the server. Please try again later.</p></div>';
            }
        }

        // 1. Update the feed immediately when the page loads
        document.addEventListener('DOMContentLoaded', updateFeed);

        // 2. Set an interval to update the feed every 10 seconds (10000 milliseconds)
        // This is much better than reloading the whole page!
        setInterval(updateFeed, 10000);

    </script>
</body>
</html>