<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit();
}

$conn = new mysqli('localhost', 'root', '', 'kindbite');

// Fetch all activities with filtering
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';

$query = "
    SELECT 'donation' as type, d.id, d.food_name as title, d.created_at, d.updated_at, u.username, d.status, d.quantity, d.food_type
    FROM donations d
    JOIN users u ON d.donor_id = u.id
    UNION ALL
    SELECT 'request' as type, r.id, CONCAT('Request: ', r.food_type) as title, r.created_at, r.updated_at, u.username, r.status, r.quantity, r.food_type
    FROM requests r
    JOIN users u ON r.requester_id = u.id
";

if ($filter === 'donations') {
    $query = "SELECT 'donation' as type, d.id, d.food_name as title, d.created_at, d.updated_at, u.username, d.status, d.quantity, d.food_type
              FROM donations d
              JOIN users u ON d.donor_id = u.id";
} elseif ($filter === 'requests') {
    $query = "SELECT 'request' as type, r.id, CONCAT('Request: ', r.food_type) as title, r.created_at, r.updated_at, u.username, r.status, r.quantity, r.food_type
              FROM requests r
              JOIN users u ON r.requester_id = u.id";
}

$query .= " ORDER BY created_at DESC";

$activities_result = $conn->query($query);
$total_activities = $activities_result->num_rows;

// Pagination
$per_page = 15;
$current_page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$offset = ($current_page - 1) * $per_page;
$total_pages = ceil($total_activities / $per_page);

$query_paginated = $query . " LIMIT $offset, $per_page";
$activities = $conn->query($query_paginated);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Activities | KindBite</title>
<style>
* { margin:0; padding:0; box-sizing:border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
body { display:flex; min-height:100vh; background: linear-gradient(135deg,#FFDEE9,#B5FFFC); }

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
.sidebar .logo { font-size:1.5rem; font-weight:700; text-align:center; margin-bottom:30px; color:#333; }
.nav-menu { list-style:none; }
.nav-menu li { margin:12px 0; }
.nav-menu a { color:#333; text-decoration:none; display:block; padding:10px 15px; border-radius:12px; transition:0.3s; }
.nav-menu a:hover, .nav-menu a.active { background: rgba(255,255,255,0.5); }

/* Main content */
.main-content { flex:1; padding:30px; display:flex; flex-direction:column; gap:30px; }

/* Header */
.header { display:flex; justify-content: space-between; align-items:center; margin-bottom:30px; background: rgba(255,255,255,0.8); padding:20px; border-radius:12px; box-shadow:0 4px 20px rgba(0,0,0,0.1); }
.header h1 { font-size:2rem; background: linear-gradient(135deg,#FF6B6B,#4ECDC4); -webkit-background-clip:text; -webkit-text-fill-color:transparent; }

/* Filter buttons */
.filter-section { background:white; padding:20px; border-radius:15px; box-shadow:0 8px 20px rgba(0,0,0,0.1); }
.filter-buttons { display:flex; gap:15px; flex-wrap:wrap; }
.filter-btn { padding:10px 20px; border:2px solid #FF6B6B; background:white; color:#333; border-radius:25px; font-weight:600; text-decoration:none; transition:0.3s; }
.filter-btn:hover { background:#FF6B6B; color:white; }
.filter-btn.active { background:#FF6B6B; color:white; }

/* Activities container */
.activities-container { background:rgba(255,255,255,0.85); border-radius:20px; padding:30px; box-shadow:0 10px 30px rgba(0,0,0,0.1); }
.activity-item { display:flex; gap:20px; margin-bottom:20px; padding:20px; border-radius:15px; background:white; box-shadow:0 4px 15px rgba(0,0,0,0.05); transition:0.3s; }
.activity-item:hover { transform:translateY(-5px); box-shadow:0 8px 25px rgba(0,0,0,0.1); }
.activity-icon { width:60px; height:60px; border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:1.5rem; flex-shrink:0; }
.activity-icon.donation { background:#c8e6c9; color:#2e7d32; }
.activity-icon.request { background:#bbdefb; color:#1565c0; }
.activity-content { flex:1; }
.activity-header { display:flex; justify-content:space-between; align-items:center; margin-bottom:10px; flex-wrap:wrap; }
.activity-title { font-weight:600; color:#333; }
.badge { padding:6px 12px; border-radius:20px; font-size:0.8rem; font-weight:600; text-transform:capitalize; }
.badge-active, .badge-approved, .badge-fulfilled { background:#c8e6c9; color:#2e7d32; }
.badge-pending, .badge-claimed { background:#fff9c4; color:#f57f17; }
.badge-completed { background:#bbdefb; color:#1565c0; }
.badge-rejected, .badge-cancelled { background:#ffccbc; color:#d84315; }
.activity-meta { display:flex; gap:20px; flex-wrap:wrap; font-size:0.9rem; color:#555; }
.meta-item { display:flex; align-items:center; }
.meta-label { font-weight:600; margin-right:5px; }

/* Pagination */
.pagination { display:flex; justify-content:center; gap:10px; margin-top:30px; flex-wrap:wrap; }
.pagination a, .pagination span { padding:10px 15px; border:1px solid #FF6B6B; border-radius:6px; color:#333; text-decoration:none; transition:0.3s; }
.pagination a:hover { background:#FF6B6B; color:white; }
.pagination .current { background:#FF6B6B; color:white; }

/* Empty state */
.empty-state { text-align:center; padding:60px 20px; color:#555; }
.empty-state-icon { font-size:3rem; margin-bottom:15px; }
.empty-state h3 { color:#333; margin-bottom:10px; }

@media(max-width:768px){
    body { flex-direction:column; }
    .sidebar{width:auto; margin:10px;}
    .main-content{margin:10px; padding:15px;}
    .filter-buttons{flex-direction:column;}
    .filter-btn{width:100%; text-align:center;}
    .activity-item{flex-direction:column;}
    .activity-icon{margin-bottom:15px;}
    .activity-header{flex-direction:column;}
    .activity-meta{flex-direction:column; gap:10px;}
}
</style>
</head>
<body>

<aside class="sidebar">
    <div class="logo">KindBite Admin</div>
    <ul class="nav-menu">
    <li><a href="admin_dashboard.php">📊 Dashboard</a></li>
    <li><a href="manage_users.php">👥 Manage Users</a></li>
    <li><a href="manage_donations.php">🍔 Manage Donations</a></li>
    <li><a href="manage_requests.php">📋 Manage Requests</a></li>
    <li><a href="manage_messages.php">💬 Manage Messages</a></li> <li><a href="admin_actions.php">⚙️ Activity Logs</a></li>
    <li><a href="admin_reports.php">📈 Reports</a></li>
</ul>
</aside>

<div class="main-content">
    <div class="header">
        <h1>Activities & Timeline</h1>
    </div>

    <div class="filter-section">
        <div class="filter-buttons">
            <a href="?filter=all" class="filter-btn <?php echo $filter === 'all' ? 'active' : ''; ?>">All Activities</a>
            <a href="?filter=donations" class="filter-btn <?php echo $filter === 'donations' ? 'active' : ''; ?>">🍔 Donations</a>
            <a href="?filter=requests" class="filter-btn <?php echo $filter === 'requests' ? 'active' : ''; ?>">📋 Requests</a>
        </div>
    </div>

    <div class="activities-container">
        <?php if ($activities->num_rows === 0): ?>
            <div class="empty-state">
                <div class="empty-state-icon">📭</div>
                <h3>No Activities Found</h3>
                <p>There are no activities to display for the selected filter.</p>
            </div>
        <?php else: ?>
            <?php while ($activity = $activities->fetch_assoc()): ?>
                <div class="activity-item">
                    <div class="activity-icon <?php echo $activity['type']; ?>">
                        <?php echo $activity['type'] === 'donation' ? '🍔' : '📋'; ?>
                    </div>
                    <div class="activity-content">
                        <div class="activity-header">
                            <span class="activity-title"><?php echo htmlspecialchars($activity['title']); ?></span>
                            <span class="badge badge-<?php echo $activity['status']; ?>"><?php echo ucfirst($activity['status']); ?></span>
                        </div>
                        <div class="activity-meta">
                            <div class="meta-item"><span class="meta-label">By:</span> <?php echo htmlspecialchars($activity['username']); ?></div>
                            <div class="meta-item"><span class="meta-label">Quantity:</span> <?php echo htmlspecialchars($activity['quantity']); ?></div>
                            <div class="meta-item"><span class="meta-label">Type:</span> <?php echo htmlspecialchars($activity['food_type']); ?></div>
                            <div class="meta-item"><span class="meta-label">Created:</span> <?php echo date('M d, Y - H:i', strtotime($activity['created_at'])); ?></div>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php endif; ?>
    </div>

    <?php if ($total_pages > 1): ?>
        <div class="pagination">
            <?php if ($current_page > 1): ?>
                <a href="?filter=<?php echo $filter; ?>&page=<?php echo $current_page - 1; ?>">← Previous</a>
            <?php endif; ?>

            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                <?php if ($i === $current_page): ?>
                    <span class="current"><?php echo $i; ?></span>
                <?php else: ?>
                    <a href="?filter=<?php echo $filter; ?>&page=<?php echo $i; ?>"><?php echo $i; ?></a>
                <?php endif; ?>
            <?php endfor; ?>

            <?php if ($current_page < $total_pages): ?>
                <a href="?filter=<?php echo $filter; ?>&page=<?php echo $current_page + 1; ?>">Next →</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

</body>
</html>
