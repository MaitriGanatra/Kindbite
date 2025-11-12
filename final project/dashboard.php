<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Database connection
$conn = new mysqli("localhost", "root", "", "kindbite");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$user_id = $_SESSION['user_id'];

// Fetch user data
$user_query = "SELECT * FROM users WHERE id = ?";
$stmt = $conn->prepare($user_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

// Fetch user stats
$donations_count = $conn->query("SELECT COUNT(*) as count FROM donations WHERE user_id = $user_id")->fetch_assoc()['count'];
$requests_count = $conn->query("SELECT COUNT(*) as count FROM requests WHERE user_id = $user_id")->fetch_assoc()['count'];
$completed_donations = $conn->query("SELECT COUNT(*) as count FROM donations WHERE user_id = $user_id AND status = 'completed'")->fetch_assoc()['count'];
$pending_requests = $conn->query("SELECT COUNT(*) as count FROM requests WHERE user_id = $user_id AND status = 'pending'")->fetch_assoc()['count'];

// Fetch recent activity
$recent_donations = $conn->query("SELECT * FROM donations WHERE user_id = $user_id ORDER BY created_at DESC LIMIT 5");
$recent_requests = $conn->query("SELECT * FROM requests WHERE user_id = $user_id ORDER BY created_at DESC LIMIT 5");

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - KindBite</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(180deg, #fff 0%, #f8f9fa 100%);
            min-height: 100vh;
        }

        /* Navigation */
        nav {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            box-shadow: 0 2px 20px rgba(0, 0, 0, 0.1);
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
            background-clip: text;
            cursor: pointer;
        }

        .nav-links {
            display: flex;
            gap: 30px;
            align-items: center;
        }

        .nav-links a {
            text-decoration: none;
            color: #333;
            font-weight: 500;
            transition: all 0.3s ease;
            position: relative;
        }

        .nav-links a:hover {
            color: #FF6B6B;
        }

        .user-menu {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, #FF6B6B, #4ECDC4);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            cursor: pointer;
        }

        .logout-btn {
            padding: 8px 20px;
            background: white;
            color: #FF6B6B;
            border: 2px solid #FF6B6B;
            border-radius: 20px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .logout-btn:hover {
            background: #FF6B6B;
            color: white;
        }

        /* Main Container */
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 40px;
        }

        .welcome-section {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 20px;
            padding: 40px;
            color: white;
            margin-bottom: 40px;
            box-shadow: 0 10px 30px rgba(102, 126, 234, 0.3);
        }

        .welcome-section h1 {
            font-size: 36px;
            margin-bottom: 10px;
        }

        .welcome-section p {
            font-size: 18px;
            opacity: 0.9;
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }

        .stat-card {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
            transition: all 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.12);
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, #FF6B6B, #4ECDC4);
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            margin-bottom: 15px;
        }

        .stat-number {
            font-size: 32px;
            font-weight: 700;
            color: #333;
            margin-bottom: 5px;
        }

        .stat-label {
            font-size: 14px;
            color: #666;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        /* Quick Actions */
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }

        .action-btn {
            background: white;
            padding: 30px;
            border-radius: 15px;
            text-decoration: none;
            color: #333;
            text-align: center;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
        }

        .action-btn:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.12);
        }

        .action-btn.primary {
            background: linear-gradient(135deg, #FF6B6B, #4ECDC4);
            color: white;
        }

        .action-icon {
            font-size: 36px;
            margin-bottom: 10px;
        }

        .action-label {
            font-weight: 600;
            font-size: 16px;
        }

        /* Recent Activity */
        .activity-section {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
            margin-bottom: 30px;
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0f0f0;
        }

        .section-title {
            font-size: 24px;
            color: #333;
            font-weight: 700;
        }

        .view-all {
            color: #FF6B6B;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .view-all:hover {
            color: #4ECDC4;
        }

        .activity-list {
            list-style: none;
        }

        .activity-item {
            padding: 20px;
            border-bottom: 1px solid #f0f0f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: all 0.3s ease;
        }

        .activity-item:last-child {
            border-bottom: none;
        }

        .activity-item:hover {
            background: #f8f9fa;
            border-radius: 10px;
        }

        .activity-info h4 {
            font-size: 16px;
            color: #333;
            margin-bottom: 5px;
        }

        .activity-info p {
            font-size: 14px;
            color: #666;
        }

        .status-badge {
            padding: 6px 15px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
        }

        .status-pending {
            background: #fff3cd;
            color: #856404;
        }

        .status-active {
            background: #d1ecf1;
            color: #0c5460;
        }

        .status-completed {
            background: #d4edda;
            color: #155724;
        }

        .status-cancelled {
            background: #f8d7da;
            color: #721c24;
        }

        .no-activity {
            text-align: center;
            padding: 40px;
            color: #999;
        }

        @media (max-width: 768px) {
            .container {
                padding: 20px;
            }

            .welcome-section h1 {
                font-size: 28px;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .nav-links {
                display: none;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav>
        <div class="nav-container">
            <div class="logo">🍽 KindBite</div>
            <div class="nav-links">
                <a href="dashboard.php">Dashboard</a>
                <a href="donate.php">Donate Food</a>
                <a href="request.php">Request Food</a>
                <a href="live_feed.php">Live Feed</a>
            </div>
            <div class="user-menu">
                <div class="user-avatar"><?php echo strtoupper(substr($user['name'], 0, 1)); ?></div>
                <a href="logout.php" class="logout-btn">Logout</a>
            </div>
        </div>
    </nav>

    <!-- Main Container -->
    <div class="container">
        <!-- Welcome Section -->
        <div class="welcome-section">
            <h1>Welcome back, <?php echo htmlspecialchars($user['name']); ?>! 👋</h1>
            <p>Thank you for being part of our community. Together, we're making a difference!</p>
        </div>

        <!-- Stats Grid -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">📦</div>
                <div class="stat-number"><?php echo $donations_count; ?></div>
                <div class="stat-label">Total Donations</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">🙏</div>
                <div class="stat-number"><?php echo $requests_count; ?></div>
                <div class="stat-label">Total Requests</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">✅</div>
                <div class="stat-number"><?php echo $completed_donations; ?></div>
                <div class="stat-label">Completed</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">⏳</div>
                <div class="stat-number"><?php echo $pending_requests; ?></div>
                <div class="stat-label">Pending</div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="quick-actions">
            <a href="donate.php" class="action-btn primary">
                <div class="action-icon">🍱</div>
                <div class="action-label">Donate Food</div>
            </a>
            <a href="request.php" class="action-btn">
                <div class="action-icon">🙏</div>
                <div class="action-label">Request Food</div>
            </a>
            <a href="view_donations.php" class="action-btn">
                <div class="action-icon">👀</div>
                <div class="action-label">View Donations</div>
            </a>
            <a href="view_requests.php" class="action-btn">
                <div class="action-icon">📋</div>
                <div class="action-label">View Requests</div>
            </a>
        </div>

        <!-- Recent Donations -->
        <div class="activity-section">
            <div class="section-header">
                <h2 class="section-title">Recent Donations</h2>
                <a href="my_donations.php" class="view-all">View All →</a>
            </div>
            <ul class="activity-list">
                <?php if ($recent_donations->num_rows > 0): ?>
                    <?php while ($donation = $recent_donations->fetch_assoc()): ?>
                        <li class="activity-item">
                            <div class="activity-info">
                                <h4><?php echo htmlspecialchars($donation['food_name']); ?></h4>
                                <p><?php echo htmlspecialchars($donation['quantity']); ?> portions • <?php echo date('M d, Y', strtotime($donation['created_at'])); ?></p>
                            </div>
                            <span class="status-badge status-<?php echo $donation['status']; ?>">
                                <?php echo ucfirst($donation['status']); ?>
                            </span>
                        </li>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="no-activity">
                        <p>No donations yet. Share your first meal today! 🍽️</p>
                    </div>
                <?php endif; ?>
            </ul>
        </div>

        <!-- Recent Requests -->
        <div class="activity-section">
            <div class="section-header">
                <h2 class="section-title">Recent Requests</h2>
                <a href="my_requests.php" class="view-all">View All →</a>
            </div>
            <ul class="activity-list">
                <?php if ($recent_requests->num_rows > 0): ?>
                    <?php while ($request = $recent_requests->fetch_assoc()): ?>
                        <li class="activity-item">
                            <div class="activity-info">
                                <h4><?php echo htmlspecialchars($request['food_type']); ?></h4>
                                <p><?php echo htmlspecialchars($request['quantity']); ?> portions needed • <?php echo date('M d, Y', strtotime($request['created_at'])); ?></p>
                            </div>
                            <span class="status-badge status-<?php echo $request['status']; ?>">
                                <?php echo ucfirst($request['status']); ?>
                            </span>
                        </li>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="no-activity">
                        <p>No requests yet. Let the community know what you need! 🙏</p>
                    </div>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</body>
</html>