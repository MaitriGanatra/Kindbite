<?php
// --- A more robust way to handle the database ---

// Set default values so the page never breaks
$stats = [
    'meals_shared' => 0,
    'active_donors' => 0,
    'people_helped' => 0,
    'cities_covered' => 0,
];

try {
    // This will attempt to connect to the database
    require_once 'db_connect.php';

    // This will attempt to run the query
    $sql = "SELECT stat_key, stat_value FROM stats";
    $result = $conn->query($sql);

    // If the query is successful, fill the array with real data
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            if (isset($stats[$row['stat_key']])) {
                $stats[$row['stat_key']] = $row['stat_value'];
            }
        }
    }
    
    // Close the database connection
    $conn->close();

} catch (Exception $e) {
    // If anything fails in the 'try' block, the code jumps here.
    // We can log the error for the developer, but the page will still load
    // for the user with the default '0' values.
    // For debugging, you could uncomment the next line:
    // error_log($e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>KindBite - Share Food, Spread Kindness</title>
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

        nav.scrolled {
            padding: 10px 0;
            box-shadow: 0 2px 30px rgba(0, 0, 0, 0.15);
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
            gap: 40px;
            align-items: center;
        }

        .nav-links a {
            text-decoration: none;
            color: #333;
            font-weight: 500;
            transition: all 0.3s ease;
            position: relative;
        }

        .nav-links a:after {
            content: '';
            position: absolute;
            bottom: -5px;
            left: 0;
            width: 0;
            height: 2px;
            background: linear-gradient(135deg, #FF6B6B, #4ECDC4);
            transition: width 0.3s ease;
        }

        .nav-links a:hover:after {
            width: 100%;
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
            cursor: pointer;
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

        /* Hero Section */
        .hero {
            margin-top: 80px;
            min-height: 90vh;
            display: flex;
            align-items: center;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            position: relative;
            overflow: hidden;
        }

        .hero-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 80px 40px;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 60px;
            align-items: center;
            position: relative;
            z-index: 1;
        }

        .hero-content h1 {
            font-size: 58px;
            color: white;
            margin-bottom: 25px;
            line-height: 1.2;
        }

        .hero-content p {
            font-size: 20px;
            color: rgba(255, 255, 255, 0.9);
            margin-bottom: 40px;
            line-height: 1.6;
        }

        .hero-image img {
            width: 100%;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
        }

        /* Stats Section */
        .stats {
            background: white;
            padding: 80px 40px;
            position: relative;
            margin-top: -50px;
            z-index: 10;
        }

        .stats-container {
            max-width: 1400px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 40px;
            background: white;
            padding: 60px;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.1);
        }

        .stat-item {
            text-align: center;
        }

        .stat-number {
            font-size: 48px;
            font-weight: 800;
            background: linear-gradient(135deg, #FF6B6B, #4ECDC4);
            -webkit-background-clip: text;
            background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 10px;
        }

        .stat-label {
            font-size: 16px;
            color: #666;
        }

        /* How It Works */
        .how-it-works {
            padding: 100px 40px;
            background: linear-gradient(180deg, #fff 0%, #f8f9fa 100%);
        }

        .section-title {
            text-align: center;
            font-size: 42px;
            margin-bottom: 20px;
            color: #333;
        }

        .section-subtitle {
            text-align: center;
            font-size: 18px;
            color: #666;
            margin-bottom: 60px;
        }

        .steps-container {
            max-width: 1400px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 40px;
        }

        .step-card {
            background: white;
            padding: 40px;
            border-radius: 20px;
            text-align: center;
            transition: all 0.3s ease;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.05);
        }

        .step-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.1);
        }

        .step-icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #FF6B6B, #4ECDC4);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 25px;
            font-size: 36px;
        }

        .step-card h3 {
            font-size: 24px;
            margin-bottom: 15px;
            color: #333;
        }

        .step-card p {
            color: #666;
            line-height: 1.6;
        }
        
        /* Features */
        .features {
            padding: 100px 40px;
            background: white;
        }

        .features-grid {
            max-width: 1400px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 60px;
            align-items: center;
        }

        .feature-image img {
            width: 100%;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.1);
        }

        .feature-content h2 {
            font-size: 38px;
            margin-bottom: 25px;
            color: #333;
        }

        .feature-list {
            list-style: none;
        }

        .feature-list li {
            padding: 20px 0;
            border-bottom: 1px solid #eee;
            display: flex;
            align-items: start;
            gap: 15px;
        }
        
        .feature-list li:last-child {
            border-bottom: none;
        }

        .feature-icon {
            width: 30px;
            height: 30px;
            background: linear-gradient(135deg, #FF6B6B, #4ECDC4);
            border-radius: 50%;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 16px;
        }
        
        .feature-text h4 {
            font-size: 18px;
            margin-bottom: 8px;
            color: #333;
        }

        .feature-text p {
            color: #666;
            line-height: 1.6;
        }
        
        /* CTA Section */
        .cta-section {
            padding: 100px 40px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            text-align: center;
            color: white;
        }

        .cta-section h2 {
            font-size: 42px;
            margin-bottom: 20px;
        }

        .cta-section p {
            font-size: 20px;
            margin-bottom: 40px;
            opacity: 0.9;
        }

        /* Footer */
        footer {
            background: #1a1a1a;
            color: white;
            padding: 60px 40px 30px;
        }

        .footer-content {
            max-width: 1400px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: 2fr 1fr 1fr;
            gap: 60px;
            margin-bottom: 40px;
        }

        .footer-section h3 {
            margin-bottom: 20px;
            font-size: 20px;
        }
        
        .footer-section p {
            color: #aaa;
            line-height: 1.6;
        }

        .footer-links {
            list-style: none;
            padding: 0;
        }

        .footer-links li {
            margin-bottom: 12px;
        }

        .footer-links a {
            color: #aaa;
            text-decoration: none;
            transition: color 0.3s ease;
        }

        .footer-links a:hover {
            color: #FF6B6B;
        }

        .footer-bottom {
            text-align: center;
            padding-top: 30px;
            border-top: 1px solid #333;
            color: #aaa;
        }

        /* Responsive Design */
        @media (max-width: 968px) {
            .nav-links, .cta-buttons {
                display: none;
            }
            .hero-container, .features-grid, .stats-container, .steps-container {
                grid-template-columns: 1fr;
                gap: 40px;
            }
            .hero-content h1 {
                font-size: 42px;
            }
             .footer-content {
                grid-template-columns: 1fr;
                gap: 40px;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav id="navbar">
        <div class="nav-container">
            <div class="logo">🍽 KindBite</div>
            <div class="nav-links">
                <a href="index.php">Home</a>
                <a href="how-it-works.html">How It Works</a>
                <a href="features.html">Features</a>
                <a href="about.php">About</a>
                <a href="thank_you_wall.php">Thank You Wall</a>
            </div>
            <div class="cta-buttons">
                <a href="login.php" class="btn btn-secondary">Login</a>
                <a href="register.php" class="btn btn-primary">Sign Up</a>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero" id="home">
        <div class="hero-container">
            <div class="hero-content">
                <h1>Share Food, Spread Kindness</h1>
                <p>Connect donors with those in need. Every meal matters, every bite counts. Join our community in fighting food waste and hunger.</p>
            </div>
            <div class="hero-image">
                <img src="https://images.unsplash.com/photo-1488459716781-31db52582fe9?w=800&h=600&fit=crop" alt="Community food sharing">
            </div>
        </div>
    </section>

    <!-- Stats Section -->
    <section class="stats">
        <div class="stats-container">
            <div class="stat-item">
                <div class="stat-number" id="meals" data-target="1200">0+</div>

                <div class="stat-label">Meals Shared</div>
            </div>
            <div class="stat-item">
                <div class="stat-number" id="donors" data-target="<?php echo htmlspecialchars($stats['active_donors']); ?>">0+</div>
                <div class="stat-label">Active Donors</div>
            </div>
            <div class="stat-item">
                <div class="stat-number" id="recipients" data-target="<?php echo htmlspecialchars($stats['people_helped']); ?>">0+</div>
                <div class="stat-label">People Helped</div>
            </div>
            <div class="stat-item">
                <div class="stat-number" id="cities" data-target="<?php echo htmlspecialchars($stats['cities_covered']); ?>">0+</div>
                <div class="stat-label">Cities Covered</div>
            </div>
        </div>
    </section>
    
    <!-- How It Works -->
    <section class="how-it-works" id="how-it-works">
        <h2 class="section-title">How It Works</h2>
        <p class="section-subtitle">Simple steps to make a difference</p>
        <div class="steps-container">
            <div class="step-card">
                <div class="step-icon">📝</div>
                <h3>Create Account</h3>
                <p>Sign up as a donor or recipient in minutes. Verify your profile to start making a difference in your community.</p>
            </div>
            <div class="step-card">
                <div class="step-icon">🍱</div>
                <h3>Post or Request</h3>
                <p>Donors post available food with details. Recipients browse and request what they need from nearby locations.</p>
            </div>
            <div class="step-card">
                <div class="step-icon">🤝</div>
                <h3>Connect & Share</h3>
                <p>Match made! Coordinate pickup or delivery. Share a meal, spread kindness, and build community connections.</p>
            </div>
        </div>
    </section>

    <!-- Features -->
    <section class="features" id="features">
        <div class="features-grid">
            <div class="feature-image">
                <img src="https://images.unsplash.com/photo-1593113598332-cd288d649433?w=800&h=600&fit=crop" alt="Food donation features">
            </div>
            <div class="feature-content">
                <h2>Why Choose KindBite?</h2>
                <ul class="feature-list">
                    <li>
                        <div class="feature-icon">✓</div>
                        <div class="feature-text">
                            <h4>Real-Time Tracking</h4>
                            <p>Track your donations and requests in real-time. Get instant notifications when food is available near you.</p>
                        </div>
                    </li>
                    <li>
                        <div class="feature-icon">✓</div>
                        <div class="feature-text">
                            <h4>Verified Community</h4>
                            <p>Safe and trusted platform with verified users, ratings, and reviews for peace of mind.</p>
                        </div>
                    </li>
                    <li>
                        <div class="feature-icon">✓</div>
                        <div class="feature-text">
                            <h4>Location-Based Matching</h4>
                            <p>Smart algorithm connects you with donors or recipients in your neighborhood for quick exchanges.</p>
                        </div>
                    </li>
                    <li>
                        <div class="feature-icon">✓</div>
                        <div class="feature-text">
                            <h4>Impact Dashboard</h4>
                            <p>See your positive impact with detailed statistics on meals shared and people helped.</p>
                        </div>
                    </li>
                </ul>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="cta-section">
        <h2>Ready to Make a Difference?</h2>
        <p>Join thousands of kind hearts in our community</p>
        <a href="register.php" class="btn btn-primary" style="font-size: 18px; padding: 16px 40px;">Get Started Today</a>
    </section>
    
    <!-- Footer -->
    <footer>
        <div class="footer-content">
            <div class="footer-section">
                <h3>🍽 KindBite</h3>
                <p>Building a world where no food goes to waste and no one goes hungry. Together, we can make every meal matter.</p>
            </div>
            <div class="footer-section">
                <h3>Quick Links</h3>
                <ul class="footer-links">
                    <li><a href="#home">Home</a></li>
                    <li><a href="#how-it-works">How It Works</a></li>
                    <li><a href="#features">Features</a></li>
                    <li><a href="about.html">About Us</a></li>
                </ul>
            </div>
            <div class="footer-section">
                <h3>Support</h3>
                <ul class="footer-links">
                    <li><a href="faq.html">Help Center</a></li>
                    <li><a href="contact.html">Contact Us</a></li>
                    <li><a href="privacy-policy.html">Privacy Policy</a></li>
                    <li><a href="terms-of-service.html">Terms of Service</a></li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
             <p>&copy; <?php echo date("Y"); ?> KindBite. All rights reserved. Made with ❤ for a better world.</p>
        </div>
    </footer>

    <script src="script.js"></script>
</body>
</html>