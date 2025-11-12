<?php
session_start();

// If the user is not logged in, redirect them to the login page for security.
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Include the database connection file.
include 'db_connect.php';

$user_id = $_SESSION['user_id'];

// --- 1. Fetch the user's main profile details ---
$stmt = $conn->prepare("SELECT username, email, phone, created_at FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user_result = $stmt->get_result();
$user = $user_result->fetch_assoc();
$stmt->close();

if (!$user) {
    die("Error: Could not find user data.");
}


// --- 2. Fetch the user's total number of donations ---
$total_donations = 0;
$stmt = $conn->prepare("SELECT COUNT(id) as total FROM donations WHERE donor_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$donations_result = $stmt->get_result()->fetch_assoc();
if ($donations_result) {
    $total_donations = $donations_result['total'];
}
$stmt->close();


// --- 3. Fetch the user's recent donation history (last 3) ---
$recent_activities = [];
$stmt = $conn->prepare("SELECT food_name, created_at FROM donations WHERE donor_id = ? ORDER BY created_at DESC LIMIT 3");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$activity_result = $stmt->get_result();
while ($row = $activity_result->fetch_assoc()) {
    $recent_activities[] = $row;
}
$stmt->close();

// --- 4. Fetch the user's dynamic community rank ---
$community_rank = "Unranked"; // Default value if user has no donations
if ($total_donations > 0) {
    $stmt_rank = $conn->prepare("
        SELECT user_rank FROM (
            SELECT
                donor_id,
                RANK() OVER (ORDER BY COUNT(id) DESC) as user_rank
            FROM donations
            GROUP BY donor_id
        ) as ranked_users
        WHERE donor_id = ?
    ");
    $stmt_rank->bind_param("i", $user_id);
    $stmt_rank->execute();
    $rank_result = $stmt_rank->get_result();
    if ($rank_row = $rank_result->fetch_assoc()) {
        $community_rank = "#" . $rank_row['user_rank'];
    }
    $stmt_rank->close();
}

// --- 5. NEW: Fetch User's Average Rating ---
$avg_rating = 0;
$total_ratings = 0;
$stmt_rating = $conn->prepare("SELECT AVG(rating_value) as avg_rating, COUNT(id) as total_ratings FROM ratings WHERE ratee_id = ?");
$stmt_rating->bind_param("i", $user_id); // Get ratings where this user was the one BEING rated
$stmt_rating->execute();
$rating_result = $stmt_rating->get_result()->fetch_assoc();

if ($rating_result) {
    $avg_rating = round($rating_result['avg_rating'] ?? 0, 1);
    $total_ratings = $rating_result['total_ratings'] ?? 0;
}
$stmt_rating->close();
// --- END NEW RATING SQL ---


$conn->close();

// --- 6. DETERMINE BADGE ---
$rank_name = "New Member";
$rank_badge = "🌱"; // Seedling emoji
$rank_color = "#aaa";

if ($total_donations >= 1) {
    $rank_name = "Kind Heart";
    $rank_badge = "💖";
    $rank_color = "#FF6B6B";
}
if ($total_donations >= 10) {
    $rank_name = "Bronze Donor";
    $rank_badge = "🥉";
    $rank_color = "#cd7f32";
}
if ($total_donations >= 25) {
    $rank_name = "Silver Donor";
    $rank_badge = "🥈";
    $rank_color = "#c0c0c0";
}
if ($total_donations >= 50) {
    $rank_name = "Gold Donor";
    $rank_badge = "🥇";
    $rank_color = "#ffd700";
}
// --- END NEW PHP ---


// --- Prepare data for display ---
$profile_initial = strtoupper(substr($user['username'], 0, 1));
$join_date = date("F Y", strtotime($user['created_at']));

// Placeholder calculation for 'People Helped'
$people_helped = $total_donations * 4; // Example: assuming 4 people are helped per donation
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Profile - KindBite</title>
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
            width: 45px;
            height: 45px;
            border-radius: 50%;
            background: linear-gradient(135deg, #FF6B6B, #4ECDC4);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            color: white;
            cursor: pointer;
            transition: transform 0.2s ease;
        }
        .profile-icon:hover { transform: scale(1.1); }
        .profile-dropdown {
            display: none;
            position: absolute;
            top: 60px;
            right: 0;
            background: white;
            border-radius: 10px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            width: 220px;
            overflow: hidden;
            animation: fadeIn 0.2s ease;
        }
        .profile-dropdown.active { display: block; }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .dropdown-header {
            padding: 15px 20px;
            border-bottom: 1px solid #eee;
        }
        .dropdown-header h4, .dropdown-header p {
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .profile-dropdown a {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px 20px;
            text-decoration: none;
            color: #333;
            font-size: 15px;
            transition: background-color 0.2s ease;
        }
        .profile-dropdown a:hover { background-color: #f5f5f5; }
        .logout-link { border-top: 1px solid #eee; }
        .logout-link:hover {
             background-color: #fff5f5 !important;
             color: #FF6B6B !important;
        }
        
        /* Main Content */
        main {
            padding: 120px 40px 40px;
            max-width: 1400px;
            margin: 0 auto;
        }
        .profile-grid {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 30px;
            align-items: start;
        }
        .profile-card, .details-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 25px rgba(0,0,0,0.05);
            padding: 30px;
        }
        .profile-header {
            text-align: center;
            padding-bottom: 25px;
            border-bottom: 1px solid #eee;
            margin-bottom: 25px;
        }
        .profile-avatar {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            margin: 0 auto 15px;
            background: linear-gradient(135deg, #FF6B6B, #4ECDC4);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 50px;
            color: white;
            border: 4px solid white;
            box-shadow: 0 0 15px rgba(0,0,0,0.1);
        }
        .profile-header h2 {
            font-size: 26px;
            margin-bottom: 5px;
        }
        .profile-header p {
            color: #777;
        }
        .profile-info-list { list-style: none; }
        .profile-info-list li {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid #f5f5f5;
            font-size: 15px;
        }
        .profile-info-list li:last-child {
            border-bottom: none;
        }
        .profile-info-list .label { font-weight: 600; color: #555; }
        .profile-info-list .value { color: #333; }
        .btn {
            padding: 10px 25px;
            border-radius: 30px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            cursor: pointer;
            border: none;
            font-size: 14px;
            display: inline-block;
            text-align: center;
            margin-top: 20px;
        }
        .btn-primary {
            background: linear-gradient(135deg, #FF6B6B, #4ECDC4);
            color: white;
            box-shadow: 0 4px 15px rgba(255, 107, 107, 0.3);
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 25px rgba(255, 107, 107, 0.4);
        }
        .details-card h3 {
            font-size: 22px;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid #eee;
        }
        .stats-grid {
             display: grid;
             grid-template-columns: repeat(3, 1fr);
             gap: 20px;
             margin-bottom: 30px;
        }
        .stat-item {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 12px;
            text-align: center;
        }
        .stat-item .stat-number {
            font-size: 28px;
            font-weight: 700;
            background: linear-gradient(135deg, #667eea, #764ba2);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .stat-item .stat-label {
            font-size: 14px;
            color: #666;
            margin-top: 5px;
        }
        .activity-list { list-style: none; }
        .activity-item { padding: 15px 0; border-bottom: 1px solid #f5f5f5; }
        .activity-item:last-child { border-bottom: none; }
        .activity-item p { margin-bottom: 5px; }
        .activity-item .date { font-size: 13px; color: #888; }
        
        .badge-section {
            text-align: center;
            margin-top: 25px;
        }
        .badge-title {
            font-weight: 600;
            color: #555;
            margin-bottom: 15px;
        }
        .badge-display {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            background: #f8f9fa;
            border-radius: 12px;
            padding: 20px;
        }
        .badge-icon {
            font-size: 40px;
            line-height: 1;
        }
        .badge-name {
            font-size: 18px;
            font-weight: 700;
            margin-top: 10px;
        }
        
        /* === NEW CSS FOR RATING STARS === */
        .rating-section {
            text-align: center;
            margin-top: 25px;
            padding-top: 25px;
            border-top: 1px solid #eee;
        }
        .rating-title {
            font-weight: 600;
            color: #555;
            margin-bottom: 15px;
        }
        .star-display {
            font-size: 28px;
            color: #ffd700; /* Gold color */
        }
        .star-display .empty-star {
            color: #e0e0e0; /* Light gray for empty stars */
        }
        .rating-avg-text {
            font-size: 24px;
            font-weight: 700;
            color: #333;
            margin-right: 10px;
        }
        .rating-total-text {
            font-size: 15px;
            color: #777;
        }
        /* === END NEW CSS === */

        @media (max-width: 992px) {
            .profile-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <nav>
        <div class="nav-container">
            <a class="logo">🍽️ KindBite</a>
           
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
        <div class="profile-grid">
            <div class="profile-card">
                <div class="profile-header">
                    <div class="profile-avatar"><?php echo htmlspecialchars($profile_initial); ?></div>
                    <h2><?php echo htmlspecialchars($user['username']); ?></h2>
                    <p>Joined <?php echo htmlspecialchars($join_date); ?></p>
                    <a href="edit-profile.php" class="btn btn-primary">Edit Profile</a>
                </div>
                
                <div class="badge-section">
                    <h4 class="badge-title">Your Rank</h4>
                    <div class="badge-display">
                        <div class="badge-icon"><?php echo $rank_badge; ?></div>
                        <div class="badge-name" style="color: <?php echo $rank_color; ?>;">
                            <?php echo $rank_name; ?>
                        </div>
                    </div>
                </div>
                
                <div class="rating-section">
                    <h4 class="rating-title">User Rating</h4>
                    <div>
                        <span class="rating-avg-text"><?php echo $avg_rating; ?></span>
                        <span class="star-display">
                            <?php
                            // Show filled stars
                            for ($i = 1; $i <= 5; $i++) {
                                if ($i <= $avg_rating) {
                                    echo '★';
                                } else {
                                    echo '<span class="empty-star">★</span>';
                                }
                            }
                            ?>
                        </span>
                    </div>
                    <div class="rating-total-text">(Based on <?php echo $total_ratings; ?> ratings)</div>
                </div>
                <ul class="profile-info-list" style="margin-top: 25px;">
                    <li><span class="label">Email</span> <span class="value"><?php echo htmlspecialchars($user['email']); ?></span></li>
                    <li><span class="label">Phone</span> <span class="value"><?php echo htmlspecialchars($user['phone']); ?></span></li>
                </ul>
            </div>
            
            <div class="details-card">
                <h3>Your Impact</h3>
                <div class="stats-grid">
                    <div class="stat-item">
                        <div class="stat-number"><?php echo $total_donations; ?></div>
                        <div class="stat-label">Total Donations</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-number"><?php echo $people_helped; ?></div>
                        <div class="stat-label">People Helped</div>
                    </div>
                   <div class="stat-item">
                        <div class="stat-number"><?php echo $community_rank; ?></div>
                        <div class->stat-label">Community Rank</div>
                    </div>
                </div>

                <h3>Recent History</h3>
                <ul class="activity-list">
                    <?php if (!empty($recent_activities)): ?>
                        <?php foreach($recent_activities as $activity): ?>
                            <li class="activity-item">
                                <p><strong>Donated:</strong> <?php echo htmlspecialchars($activity['food_name']); ?></p>
                                <div class="date"><?php echo date("F j, Y", strtotime($activity['created_at'])); ?></div>
                            </li>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <li class="activity-item">
                            <p>You have no recent donation history.</p>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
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
        }

        window.addEventListener('click', (event) => {
            if (profileDropdown && !profileDropdown.contains(event.target) && !profileIcon.contains(event.target)) {
                profileDropdown.classList.remove('active');
            }
        });
    </script>
</body>
</html>