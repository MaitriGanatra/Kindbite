<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit();
}
$conn = new mysqli('localhost', 'root', '', 'kindbite');

// Stats    
$totalDonations = $conn->query("SELECT COUNT(*) as count FROM donations")->fetch_assoc()['count'];
$totalRequests = $conn->query("SELECT COUNT(*) as count FROM requests")->fetch_assoc()['count'];
$activeDonations = $conn->query("SELECT COUNT(*) as count FROM donations WHERE status='active'")->fetch_assoc()['count'];
$pendingRequests = $conn->query("SELECT COUNT(*) as count FROM requests WHERE status='pending'")->fetch_assoc()['count'];
$totalUsers = $conn->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'];
$completedDonations = $conn->query("SELECT COUNT(*) as count FROM donations WHERE status='completed'")->fetch_assoc()['count'];

// --- NEW STATS ---
$totalMessages = $conn->query("SELECT COUNT(*) as count FROM messages")->fetch_assoc()['count'];
$totalRatings = $conn->query("SELECT COUNT(*) as count FROM ratings")->fetch_assoc()['count'];
// --- END NEW STATS ---

// Recent activities
// --- UPDATED QUERY TO INCLUDE RATINGS ---
$recentActivities = $conn->query("
    SELECT 'donation' as type, d.food_name as title, d.created_at, u.username, d.status
    FROM donations d
    JOIN users u ON d.donor_id = u.id
    UNION ALL
    SELECT 'request' as type, CONCAT('Request: ', r.food_type) as title, r.created_at, u.username, r.status
    FROM requests r
    JOIN users u ON r.requester_id = u.id
    UNION ALL
    SELECT 'rating' as type, CONCAT(r.rating_value, ' star rating given') as title, r.created_at, u_rater.username, 'rated' as status
    FROM ratings r
    JOIN users u_rater ON r.rater_id = u_rater.id
    ORDER BY created_at DESC
    LIMIT 10
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Dashboard | KindBite</title>
<style>
* { margin:0; padding:0; box-sizing:border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
body { background: linear-gradient(135deg,#FFDEE9,#B5FFFC); min-height:100vh; display:flex; }

/* Sidebar */
.sidebar {
    width: 220px;
    background: linear-gradient(180deg,#FFDEE9,#B5FFFC);
    padding:20px;
    display:flex;
    flex-direction:column;
    border-radius:15px;
    margin:20px;
    flex-shrink:0;
    box-shadow:0 8px 20px rgba(0,0,0,0.1);
}
.sidebar .logo {
    font-size:1.5rem;
    font-weight:700;
    text-align:center;
    margin-bottom:30px;
    color:#333;
}
.nav-menu { list-style:none; }
.nav-menu li { margin:12px 0; }
.nav-menu a {
    color:#333;
    text-decoration:none;
    display:block;
    padding:10px 15px;
    border-radius:12px;
    transition:0.3s;
}
.nav-menu a:hover, .nav-menu a.active { background: rgba(255,255,255,0.5); }

/* Main content */
.main-content {
    flex:1;
    padding:30px;
    display:flex;
    flex-direction:column;
    gap:30px;
}

/* Header */
.header {
    display:flex;
    justify-content: space-between;
    align-items:center;
    margin-bottom:30px;
    background: rgba(255,255,255,0.8);
    padding:20px;
    border-radius:12px;
    box-shadow:0 4px 20px rgba(0,0,0,0.1);
}
.header h1 { font-size:2rem; background: linear-gradient(135deg, #FF6B6B, #4ECDC4); -webkit-background-clip:text; -webkit-text-fill-color:transparent; }
.logout-btn {
    padding:10px 25px; border:none; border-radius:25px;
    background: linear-gradient(135deg,#FF6B6B,#4ECDC4);
    color:white; cursor:pointer; transition:0.3s;
}
.logout-btn:hover { transform:translateY(-2px); }

/* Stats grid */
.stats-grid {
    display:grid;
    grid-template-columns: repeat(auto-fit,minmax(250px,1fr));
    gap:30px;
    margin-bottom:40px;
}
.stat-card {
    background:white; padding:35px; border-radius:20px;
    text-align:center; box-shadow:0 10px 30px rgba(0,0,0,0.1);
    transition:0.3s; animation:fadeInUp 0.6s ease;
}
.stat-card:hover { transform:translateY(-10px); box-shadow:0 20px 50px rgba(0,0,0,0.15); }
.stat-number { font-size:48px; font-weight:800; background: linear-gradient(135deg,#FF6B6B,#4ECDC4); -webkit-background-clip:text; -webkit-text-fill-color:transparent; margin-bottom:10px; }
.stat-label { font-size:16px; color:#666; font-weight:500; }

/* Recent Activities */
.activities-section {
    background:white; border-radius:20px; padding:30px; box-shadow:0 15px 45px rgba(0,0,0,0.1);
}
.activities-section h2 { font-size:28px; margin-bottom:20px; color:#333; }
.activity-item { display:flex; justify-content:space-between; padding:12px; border-bottom:1px solid #eee; border-radius:10px; margin-bottom:10px; transition:0.3s; }
.activity-item:hover { background:#f8f8f8; }
.activity-info { flex:1; }
.activity-title { font-weight:600; color:#333; }
.activity-user { font-size:0.85rem; color:#555; }
.activity-time { font-size:0.8rem; color:#888; }
.badge { padding:5px 12px; border-radius:20px; font-size:0.75rem; font-weight:600; text-transform:capitalize; }
.badge-active { background:#c8e6c9; color:#2e7d32; }
.badge-pending { background:#fff9c4; color:#f57f17; }
.badge-completed { background:#bbdefb; color:#1565c0; }
.badge-rejected { background:#ffccbc; color:#d84315; }
.badge-rated { background:#e1bee7; color:#6a1b9a; } /* NEW BADGE */

@keyframes fadeInUp { from {opacity:0; transform:translateY(30px);} to {opacity:1; transform:translateY(0);} }

@media(max-width:768px){
    body { flex-direction:column; }
    .sidebar{width:auto; margin:10px;}
    .main-content{margin:10px; padding:15px;}
    .stats-grid{grid-template-columns:1fr;}
}
</style>
</head>
<body>

<aside class="sidebar">
    <div class="logo">KindBite Admin</div>
    <ul class="nav-menu">
        <li><a href="admin_dashboard.php" class="active">📊 Dashboard</a></li>
        <li><a href="manage_users.php">👥 Manage Users</a></li>
        <li><a href="manage_donations.php">🍔 Manage Donations</a></li>
        <li><a href="manage_requests.php">📋 Manage Requests</a></li>
        <li><a href="manage_messages.php">💬 Manage Messages</a></li> <li><a href="admin_actions.php">⚙️ Activity Logs</a></li>
        <li><a href="admin_reports.php">📈 Reports</a></li>
    </ul>
</aside>

<div class="main-content">
    <div class="header">
        <h1>Admin Dashboard</h1>
        <form method="POST" action="logout.php">
            <button type="submit" class="logout-btn">Logout</button>
        </form>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-number"><?php echo $totalDonations; ?></div>
            <div class="stat-label">Total Donations</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?php echo $activeDonations; ?></div>
            <div class="stat-label">Active Donations</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?php echo $totalRequests; ?></div>
            <div class="stat-label">Total Requests</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?php echo $pendingRequests; ?></div>
            <div class="stat-label">Pending Requests</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?php echo $totalUsers; ?></div>
            <div class="stat-label">Total Users</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?php echo $completedDonations; ?></div>
            <div class="stat-label">Completed Donations</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?php echo $totalMessages; ?></div>
            <div class="stat-label">Total Messages</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?php echo $totalRatings; ?></div>
            <div class="stat-label">Total Ratings</div>
        </div>
        </div>

    <div class="activities-section">
        <h2>Recent Activities</h2>
        <?php while($activity = $recentActivities->fetch_assoc()): ?>
            <div class="activity-item">
                <div class="activity-info">
                    <div class="activity-title"><?php echo htmlspecialchars($activity['title']); ?></div>
                    <div class="activity-user">by <?php echo htmlspecialchars($activity['username']); ?></div>
                    <div class="activity-time"><?php echo date('M d, Y H:i', strtotime($activity['created_at'])); ?></div>
                </div>
                <span class="badge badge-<?php echo $activity['status']; ?>"><?php echo ucfirst($activity['status']); ?></span>
            </div>
        <?php endwhile; ?>
    </div>
</div>

</body>
</html>