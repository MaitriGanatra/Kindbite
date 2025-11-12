<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

include 'db_connect.php';

$user_id = $_SESSION['user_id'];

// Fetch user's donations
$stmt = $conn->prepare("SELECT * FROM donations WHERE donor_id = ? ORDER BY created_at DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$donations = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Donations | KindBite</title>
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
            padding-bottom: 50px;
        }

        nav {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            box-shadow: 0 2px 20px rgba(0, 0, 0, 0.1);
            padding: 20px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 40px;
        }

        .logo {
            font-size: 28px;
            font-weight: 800;
            background: linear-gradient(135deg, #FF6B6B, #4ECDC4);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .nav-links a {
            margin-left: 25px;
            color: #333;
            text-decoration: none;
            font-weight: 600;
            transition: color 0.3s ease;
        }

        .nav-links a:hover {
            color: #FF6B6B;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 40px;
        }

        .page-header {
            text-align: center;
            color: white;
            margin-bottom: 40px;
        }

        .page-header h1 {
            font-size: 48px;
            margin-bottom: 15px;
        }

        .page-header p {
            font-size: 20px;
            opacity: 0.9;
        }

        .donations-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 30px;
        }

        .donation-card {
            background: white;
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
            transition: all 0.3s ease;
            animation: fadeInUp 0.5s ease;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .donation-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.2);
        }

        .donation-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .donation-card h3 {
            font-size: 24px;
            color: #333;
        }

        .quantity-badge {
            background: linear-gradient(135deg, #FF6B6B, #4ECDC4);
            color: white;
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 14px;
        }

        .donation-info {
            margin-bottom: 20px;
        }

        .info-row {
            display: flex;
            margin-bottom: 12px;
            color: #666;
        }

        .info-label {
            font-weight: 600;
            margin-right: 10px;
            min-width: 120px;
            color: #333;
        }

        .status-badge {
            display: inline-block;
            padding: 6px 16px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
            text-transform: capitalize;
        }

        .status-badge.pending {
            background: #ffc107;
            color: #000;
        }

        .status-badge.accepted {
            background: #17a2b8;
            color: #fff;
        }

        .status-badge.completed {
            background: #28a745;
            color: #fff;
        }

        .status-badge.cancelled {
            background: #dc3545;
            color: #fff;
        }

        .btn-cancel {
            width: 100%;
            padding: 12px;
            background: #dc3545;
            color: white;
            border: none;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 15px;
        }

        .btn-cancel:hover {
            background: #c82333;
            transform: translateY(-2px);
        }

        .no-donations {
            background: white;
            border-radius: 20px;
            padding: 80px;
            text-align: center;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
        }

        .no-donations h2 {
            font-size: 32px;
            color: #333;
            margin-bottom: 15px;
        }

        .no-donations p {
            color: #666;
            margin-bottom: 30px;
            font-size: 18px;
        }

        .btn-primary {
            padding: 15px 35px;
            background: linear-gradient(135deg, #FF6B6B, #4ECDC4);
            color: white;
            text-decoration: none;
            border-radius: 25px;
            font-weight: 600;
            display: inline-block;
            transition: all 0.3s ease;
            box-shadow: 0 8px 20px rgba(255, 107, 107, 0.3);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 30px rgba(255, 107, 107, 0.4);
        }

        @media (max-width: 768px) {
            nav {
                padding: 15px 20px;
            }

            .container {
                padding: 0 20px;
            }

            .donations-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <nav>
        <div class="logo">🍽 KindBite</div>
        <div class="nav-links">
            <a href="user_dashboard.php">Dashboard</a>
            <a href="services.php">Services</a>
            <a href="logout.php">Logout</a>
        </div>
    </nav>

    <div class="container">
        <div class="page-header">
            <h1>My history 📦</h1>
            <p>Track and manage all your food requests</p>
        </div>

        <div class="donations-grid">
            <?php if ($donations->num_rows > 0): ?>
                <?php while ($donation = $donations->fetch_assoc()): ?>
                    <div class="donation-card">
                        <div class="donation-header">
                            <h3><?php echo htmlspecialchars($donation['food_type']); ?></h3>
                            <span class="quantity-badge"><?php echo $donation['quantity']; ?> servings</span>
                        </div>

                        <div class="donation-info">
                            <div class="info-row">
                                <span class="info-label">Expiry Date:</span>
                                <span><?php echo date('M d, Y', strtotime($donation['expiry_date'])); ?></span>
                            </div>
                            <div class="info-row">
                                <span class="info-label">Pickup:</span>
                                <span><?php echo htmlspecialchars($donation['pickup_location']); ?></span>
                            </div>
                            <div class="info-row">
                                <span class="info-label">Contact:</span>
                                <span><?php echo htmlspecialchars($donation['contact']); ?></span>
                            </div>
                            <?php if ($donation['description']): ?>
                                <div class="info-row">
                                    <span class="info-label">Details:</span>
                                    <span><?php echo htmlspecialchars($donation['description']); ?></span>
                                </div>
                            <?php endif; ?>
                            <div class="info-row">
                                <span class="info-label">Status:</span>
                                <span class="status-badge <?php echo $donation['status']; ?>"><?php echo ucfirst($donation['status']); ?></span>
                            </div>
                            <div class="info-row">
                                <span class="info-label">Created:</span>
                                <span><?php echo date('M d, Y h:i A', strtotime($donation['created_at'])); ?></span>
                            </div>
                        </div>

                        <?php if ($donation['status'] == 'pending'): ?>
                            <a href="update_status.php?id=<?php echo $donation['id']; ?>&type=donation&status=cancelled" class="btn-cancel" onclick="return confirm('Cancel this donation?')">Cancel Donation</a>
                        <?php endif; ?>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="no-donations">
                    <h2>No donations yet 🎁</h2>
                    <p>Start making a difference by donating food!</p>
                    <a href="services.php" class="btn-primary">Make Your First Donation</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>