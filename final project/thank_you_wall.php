<?php
// We don't need a session_start() here because this page is for the public!
include 'db_connect.php';

// Fetch all "thank you" posts, most recent first
$thanks_posts = $conn->query("
    SELECT requester_name, donor_name, message, image_url, created_at 
    FROM thanks
    ORDER BY created_at DESC
");

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Thank You Wall - KindBite</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f8f9fa;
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
            text-decoration: none;
        }
        .nav-links {
            display: flex;
            gap: 40px;
            align-items: center;
        }
        .nav-links a {
            text-decoration: none;
            color: #333;
            font-weight: 500;
            position: relative;
        }
        .nav-links a.active {
            color: #FF6B6B;
        }

        /* Page Header */
        .page-header {
            padding: 80px 40px 60px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            text-align: center;
            color: white;
        }
        .page-header h1 {
            font-size: 48px;
            margin-bottom: 15px;
        }
        .page-header p {
            font-size: 20px;
            opacity: 0.9;
            max-width: 700px;
            margin: 0 auto;
        }
        
        /* Wall Container */
        .wall-container {
            max-width: 1400px;
            margin: 40px auto;
            padding: 0 40px;
        }
        
        /* Grid for "thanks" cards */
        .thanks-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 30px;
        }
        
        .thanks-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
            overflow: hidden;
            display: flex;
            flex-direction: column;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .thanks-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(0,0,0,0.12);
        }
        
        .thanks-card-image {
            width: 100%;
            height: 240px;
            object-fit: cover;
        }
        .thanks-card-image.placeholder {
            height: 80px;
            padding: 20px;
            background: #f8f9fa;
            object-fit: contain;
            opacity: 0.5;
        }
        
        .thanks-card-content {
            padding: 25px;
            flex-grow: 1;
        }
        .thanks-card-message {
            font-size: 16px;
            color: #333;
            line-height: 1.6;
            margin-bottom: 20px;
            font-style: italic;
        }
        .thanks-card-footer {
            padding: 20px 25px;
            background: #f8f9fa;
            border-top: 1px solid #eee;
        }
        .thanks-card-footer p {
            font-size: 14px;
            font-weight: 600;
            color: #555;
        }
        .thanks-card-footer strong {
            color: #FF6B6B;
        }
        
        .empty-state {
            grid-column: 1 / -1; /* Make it span the full grid */
            text-align: center;
            padding: 80px 40px;
        }
        .empty-state h3 { font-size: 24px; color: #555; }
        
    </style>
</head>
<body>
    
    <nav>
        <div class="nav-container">
            <a href="home1.php" class="logo">🍽 KindBite</a>
            <div class="nav-links">
                <a href="home1.php">Home</a>
                <a href="how-it-works.html">How It Works</a>
                <a href="features.html">Features</a>
                <a href="about.php">About</a>
                <a href="thank_you_wall.php" class="active">Thank You Wall</a>
            </div>
        </div>
    </nav>
    
    <header class="page-header">
        <h1>Thank You Wall</h1>
        <p>See the positive impact our community is making. A collection of "thank yous" from recipients to our amazing donors.</p>
    </header>
    
    <main class="wall-container">
        <div class="thanks-grid">
            <?php if ($thanks_posts && $thanks_posts->num_rows > 0): ?>
                <?php while ($post = $thanks_posts->fetch_assoc()): ?>
                    <div class="thanks-card">
                        <?php if ($post['image_url']): ?>
                            <img src="<?php echo htmlspecialchars($post['image_url']); ?>" alt="Thank you photo" class="thanks-card-image">
                        <?php endif; ?>
                        
                        <div class="thanks-card-content">
                            <p class="thanks-card-message">"<?php echo htmlspecialchars($post['message']); ?>"</p>
                        </div>
                        
                        <div class="thanks-card-footer">
                            <p>
                                <strong><?php echo htmlspecialchars($post['requester_name']); ?></strong>
                                said thank you to
                                <strong><?php echo htmlspecialchars($post['donor_name']); ?></strong>
                            </p>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="empty-state">
                    <h3>The wall is quiet for now...</h3>
                </div>
            <?php endif; ?>
        </div>
    </main>

</body>
</html>