<?php
session_start();

// If the user is not logged in, redirect them to the login page.
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

include 'db_connect.php';

$user_id = $_SESSION['user_id'];

// --- 1. Fetch user details for the navigation header ---
$stmt = $conn->prepare("SELECT username, email FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

// --- 2. Fetch the user's donation history ---
$donations = [];
$stmt = $conn->prepare("SELECT food_name, image, status, created_at FROM donations WHERE donor_id = ? ORDER BY created_at DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $donations[] = $row;
}
$stmt->close();

// --- 3. Fetch the user's request history ---
$requests = [];
$stmt = $conn->prepare("SELECT food_type, status, created_at FROM requests WHERE requester_id = ? ORDER BY created_at DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $requests[] = $row;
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
    <title>Activity History - KindBite</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            color: #333;
        }  
        .container {
            max-width: 1200px;
            margin: 40px auto;
            padding: 0 40px;
        }
        .container {
                padding: 0 20px;
            }
        /* Navigation */
        nav {
            background: rgba(255, 255, 255, 0.85);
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
        .profile-area { position: relative; }
        .profile-icon {
            width: 45px; height: 45px; border-radius: 50%;
            background: linear-gradient(135deg, #FF6B6B, #4ECDC4);
            display: flex; align-items: center; justify-content: center;
            font-size: 22px; color: white; cursor: pointer;
            transition: transform 0.2s ease;
        }
        .profile-icon:hover { transform: scale(1.1); }
        .profile-dropdown {
            display: none; position: absolute; top: 60px; right: 0;
            background: white; border-radius: 10px; box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            width: 220px; overflow: hidden; z-index: 1001; animation: fadeIn 0.2s ease;
        }
        .profile-dropdown.active { display: block; }
        .dropdown-header { padding: 15px 20px; border-bottom: 1px solid #eee; }
        .dropdown-header h4, .dropdown-header p { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .profile-dropdown a { display: flex; align-items: center; gap: 10px; padding: 12px 20px; text-decoration: none; color: #333; font-size: 15px; }
        .profile-dropdown a:hover { background-color: #f5f5f5; }
        .logout-link { border-top: 1px solid #eee; }
        
        /* Main Content */
        main {
            padding: 80px 40px 40px;
            max-width: 1200px;
            margin: 0 auto;
        }
        main h1 {
            font-size: 36px;
            margin-bottom: 40px;
            text-align: center;
            font-weight: 700;
            background: linear-gradient(135deg, #667eea, #764ba2);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .history-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 40px;
        }
        .history-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.08);
            padding: 30px;
            animation: fadeInUp 0.5s ease-out;
        }
        .history-card h2 {
            font-size: 24px;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid #eee;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .history-list { list-style: none; }
        .history-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 18px 0;
            border-bottom: 1px solid #f5f5f5;
        }
        .history-item:last-child { border-bottom: none; }
        .item-details p { font-weight: 600; margin-bottom: 4px; font-size: 16px; }
        .item-details .date { font-size: 14px; color: #777; }
        .item-status {
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 700;
            text-transform: capitalize;
            letter-spacing: 0.5px;
        }
        .status-completed, .status-fulfilled { background-color: #d4edda; color: #155724; }
        .status-active, .status-pending, .status-approved { background-color: #fff3cd; color: #856404; }
        .status-claimed { background-color: #cce5ff; color: #004085; }
        .status-cancelled, .status-rejected { background-color: #f8d7da; color: #721c24; }
        .no-history {
            text-align: center;
            color: #777;
            padding: 40px 0;
            font-style: italic;
        }

        @keyframes fadeIn { from { opacity: 0; transform: translateY(-10px); } to { opacity: 1; transform: translateY(0); } }
        @keyframes fadeInUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }

        @media (max-width: 992px) {
            .history-grid {
                grid-template-columns: 1fr;
            }
        }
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
        </div>
        <a href="user_dashboard.php" class="back-btn"><-Back to Home</a>
    </div>
        <h1>Your Activity History</h1>
        <div class="history-grid">
            <div class="history-card">
                <h2>🎁 My Donations</h2>
                <ul class="history-list">
    <?php if (!empty($donations)): ?>
        <?php foreach($donations as $donation): ?>
            <li class="history-item">
                <div class="item-details" style="display:flex; align-items:center; gap:15px;">
                    <?php if (!empty($donation['image'])): ?>
                        <img src="<?php echo htmlspecialchars($donation['image']); ?>" 
                             alt="Food Image" 
                             style="width:80px; height:80px; object-fit:cover; border-radius:10px; border:1px solid #ddd;">
                    <?php else: ?>
                        <div style="width:80px; height:80px; background:#f0f0f0; border-radius:10px; display:flex; align-items:center; justify-content:center; color:#999; font-size:14px;">
                            No Image
                        </div>
                    <?php endif; ?>
                    <div>
                        <p><?php echo htmlspecialchars($donation['food_name']); ?></p>
                        <span class="date"><?php echo date("F j, Y, g:i a", strtotime($donation['created_at'])); ?></span>
                    </div>
                </div>
                <span class="item-status status-<?php echo htmlspecialchars($donation['status']); ?>">
                    <?php echo htmlspecialchars($donation['status']); ?>
                </span>
            </li>
        <?php endforeach; ?>
    <?php else: ?>
        <p class="no-history">You have not made any donations yet.</p>
    <?php endif; ?>
</ul>
            </div>
            <div class="history-card">
                <h2>🤲 My Requests</h2>
                <ul class="history-list">
                    <?php if (!empty($requests)): ?>
                        <?php foreach($requests as $request): ?>
                            <li class="history-item">
                                <div class="item-details">
                                    <p><?php echo htmlspecialchars($request['food_type']); ?></p>
                                    <span class="date"><?php echo date("F j, Y, g:i a", strtotime($request['created_at'])); ?></span>
                                </div>
                                <span class="item-status status-<?php echo htmlspecialchars($request['status']); ?>"><?php echo htmlspecialchars($request['status']); ?></span>
                            </li>
                        <?php endforeach; ?>
                    <?php else: ?>
                         <p class="no-history">You have not made any requests yet.</p>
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

            window.addEventListener('click', (event) => {
                if (profileDropdown && !profileDropdown.contains(event.target) && !profileIcon.contains(event.target)) {
                    profileDropdown.classList.remove('active');
                }
            });
        }
    </script>
</body>
</html>

