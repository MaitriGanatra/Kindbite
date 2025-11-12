<?php
// Include the database connection file.
// This file should be in the same directory.
require_once 'db_connect.php';

// Prepare an array to hold the team member data
$team_members = [];

// Write the SQL query to select all team members
$sql = "SELECT name, role, description, image_url FROM team_members ORDER BY id";
$result = $conn->query($sql);

// Check if the query was successful and returned any rows
if ($result && $result->num_rows > 0) {
    // Loop through each row of the result and add it to the team_members array
    while ($row = $result->fetch_assoc()) {
        $team_members[] = $row;
    }
}

// Close the database connection
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About KindBite - Our Story & Mission</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            overflow-x: hidden;
            background: #fff;
        }

        /* Navigation */
        nav {
            position: fixed;
            width: 100%;
            top: 0;
            z-index: 1000;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            box-shadow: 0 2px 20px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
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

        .cta-buttons {
            display: flex;
            gap: 15px;
        }

        .btn {
            padding: 12px 30px;
            border-radius: 30px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            border: none;
            font-size: 15px;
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

        .btn-secondary {
            background: white;
            color: #FF6B6B;
            border: 2px solid #FF6B6B;
        }

        .btn-secondary:hover {
            background: #FF6B6B;
            color: white;
        }

        /* Page Header */
        .page-header {
            margin-top: 80px;
            padding: 120px 40px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            text-align: center;
            color: white;
        }

        .page-header h1 { font-size: 52px; margin-bottom: 20px; }
        .page-header p { font-size: 20px; max-width: 800px; margin: 0 auto; opacity: 0.9; }

        /* General Section Styling */
        .content-section { padding: 100px 40px; }
        .section-container { max-width: 1200px; margin: 0 auto; }
        .section-title { text-align: center; font-size: 42px; margin-bottom: 20px; color: #333; }
        .section-subtitle { text-align: center; font-size: 18px; color: #666; margin-bottom: 60px; max-width: 700px; margin-left: auto; margin-right: auto; }

        /* Mission Section */
        .mission-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 60px; align-items: center; }
        .mission-image img { width: 100%; border-radius: 20px; box-shadow: 0 20px 60px rgba(0, 0, 0, 0.1); }
        .mission-content h2 { font-size: 38px; margin-bottom: 25px; color: #333; }
        .mission-content p { color: #666; line-height: 1.8; margin-bottom: 20px; font-size: 17px; }
        
        /* Team Section */
        .team-section { background: linear-gradient(180deg, #fff 0%, #f8f9fa 100%); }
        .team-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 40px; }
        .team-card { background: white; padding: 30px; border-radius: 20px; text-align: center; transition: all 0.3s ease; box-shadow: 0 5px 20px rgba(0, 0, 0, 0.05); }
        .team-card:hover { transform: translateY(-10px); box-shadow: 0 15px 40px rgba(0, 0, 0, 0.1); }
        .team-card img { width: 150px; height: 150px; border-radius: 50%; object-fit: cover; margin-bottom: 20px; border: 5px solid #fff; box-shadow: 0 5px 20px rgba(0,0,0,0.1); }
        .team-card h3 { font-size: 22px; margin-bottom: 8px; color: #333; }
        .team-card .role { font-size: 16px; color: #FF6B6B; font-weight: 600; margin-bottom: 15px; }
        .team-card p { color: #666; line-height: 1.6; font-size: 15px; }

        /* CTA Section */
        .cta-section { padding: 100px 40px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); text-align: center; color: white; }
        .cta-section h2 { font-size: 42px; margin-bottom: 20px; }
        .cta-section p { font-size: 20px; margin-bottom: 40px; opacity: 0.9; }

        /* Footer */
        footer { background: #1a1a1a; color: white; padding: 60px 40px 30px; }
        .footer-bottom { text-align: center; padding-top: 30px; border-top: 1px solid #333; color: #aaa; }
    </style>
</head>
<body>
    <nav id="navbar">
        <div class="nav-container">
            <a href="home.php" class="logo">🍽️ KindBite</a>
            <div class="nav-links">
                <a href="home1.php">Home</a>
                <a href="how-it-works.html">How It Works</a>
                <a href="features.html">Features</a>
                <a href="about.php" class="active">About</a>
            </div>
           <div class="cta-buttons">
                <a href="login.php" class="btn btn-secondary">Login</a>
                <a href="register.php" class="btn btn-primary">Sign Up</a>
            </div>
        </div>
    </nav>

    <main>
        <header class="page-header">
            <h1>About KindBite</h1>
            <p>We're a passionate team dedicated to connecting communities, reducing food waste, and ensuring everyone has access to a meal.</p>
        </header>

        <section class="content-section">
            <div class="section-container">
                <div class="mission-grid">
                    <div class="mission-content">
                        <h2>Our Story & Mission</h2>
                        <p>KindBite started with a simple observation: so much good food goes to waste while people in the very same neighborhoods go hungry. We knew technology could bridge this gap.</p>
                        <p>Our mission is to create a seamless, safe, and kind platform where surplus food can easily be shared with those who need it most. We believe in the power of community to create a world where every meal matters and every person feels supported.</p>
                    </div>
                    <div class="mission-image">
                        <img src="https://images.unsplash.com/photo-1532629345422-7515f3d16bb6?w=800&h=600&fit=crop" alt="Volunteers working together">
                    </div>
                </div>
            </div>
        </section>
        
        <section class="content-section team-section">
            <div class="section-container">
                <h2 class="section-title">Meet Our Team</h2>
                <p class="section-subtitle">The passionate individuals behind the KindBite movement.</p>
                <div class="team-grid">
                    <?php if (!empty($team_members)): ?>
                        <?php foreach ($team_members as $member): ?>
                            <div class="team-card">
                                <img src="<?php echo htmlspecialchars($member['image_url']); ?>" alt="Photo of <?php echo htmlspecialchars($member['name']); ?>">
                                <h3><?php echo htmlspecialchars($member['name']); ?></h3>
                                <div class="role"><?php echo htmlspecialchars($member['role']); ?></div>
                                <p><?php echo htmlspecialchars($member['description']); ?></p>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p style="text-align:center; grid-column: 1 / -1;">Our team is growing! Check back soon.</p>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <section class="cta-section">
            <h2>Join Our Journey</h2>
            <p>Be a part of the solution. Help us build a kinder, more sustainable world.</p>
            <a href="register.php" class="btn btn-primary" style="font-size: 18px; padding: 16px 40px;">Get Started Today</a>
        </section>
    </main>
    
    <footer>
        <div class="footer-bottom">
            <p>&copy; <?php echo date("Y"); ?> KindBite. All rights reserved.</p>
        </div>
    </footer>
</body>
</html>

