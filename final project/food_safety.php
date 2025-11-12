<?php
// We don't need a session, as this page is public
include 'db_connect.php'; 
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Food Safety Guidelines - KindBite</title>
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

        /* Page Header */
        .page-header {
            padding: 80px 40px 60px;
            background: linear-gradient(135deg, #FF6B6B 0%, #d32f2f 100%);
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
        
        /* Content Container */
        .content-container {
            max-width: 900px;
            margin: 40px auto;
            padding: 0 40px;
        }
        
        .safety-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
            padding: 40px;
        }
        
        .safety-card h2 {
            font-size: 24px;
            font-weight: 700;
            color: #d32f2f;
            margin-top: 30px;
            margin-bottom: 15px;
        }
        
        .safety-card p {
            font-size: 16px;
            line-height: 1.7;
            color: #555;
            margin-bottom: 15px;
        }
        
        .safety-card ul {
            list-style: none;
            padding-left: 0;
        }
        
        .safety-card li {
            position: relative;
            padding-left: 35px;
            font-size: 16px;
            line-height: 1.7;
            color: #333;
            margin-bottom: 15px;
        }
        
        .safety-card li::before {
            content: '✔'; /* Checkmark */
            position: absolute;
            left: 0;
            top: 0;
            font-size: 20px;
            color: #28a745; /* Green */
        }

        .safety-card li.warning::before {
            content: '✖'; /* X-mark */
            color: #d32f2f; /* Red */
        }
        
    </style>
</head>
<body>
    
    <nav>
        <div class="nav-container">
            <a href="home1.php" class="logo">🍽 KindBite</a>
            <div class="nav-links">
                <a href="home1.php">Home</a>
                <a href="login.php" style="font-weight: 600;">Login or Sign Up</a>
            </div>
        </div>
    </nav>
    
    <header class="page-header">
        <h1>Food Safety Guidelines</h1>
        <p>Your safety is our top priority. Please follow these guidelines to ensure all food shared on KindBite is safe for everyone.</p>
    </header>
    
    <main class="content-container">
        <div class="safety-card">
            <p>By donating or receiving food through KindBite, you agree to follow these essential safety rules. This platform is based on community trust, and safety is a shared responsibility.</p>
            
            <h2>For Donors: What You Can Share</h2>
            
            <ul>
                <li>
                    <strong>Label Everything:</strong> Please label all food with the name of the item, the date it was prepared, and a list of major allergens (like nuts, dairy, gluten).
                </li>
                <li>
                    <strong>Cooked Food:</strong> All cooked meals must be properly cooled and then stored in a refrigerator (below 5°C or 41°F) until pickup. Food should be no more than 2 days old.
                </li>
                <li>
                    <strong>Packaged Food:</strong> You can share non-perishable packaged items (cans, pasta, rice) that are unopened and within their "Best By" or "Use By" date.
                </li>
                <li>
                    <strong>Fresh Produce:</strong> Fruits and vegetables are great to share! Please ensure they are fresh, clean, and not spoiled.
                </li>
            </ul>

            <h2>For Donors: What NOT to Share</h2>
            <ul>
                <li class="warning">
                    <strong>Expired Food:</strong> Do NOT donate any item that is past its "Use By" date.
                </li>
                <li class="warning">
                    <strong>Leftovers:</strong> Do NOT donate food that has already been served on a plate (e.g., leftovers from someone's dinner plate).
                </li>
                <li class="warning">
                    <strong>Raw Meat/Fish:</strong> For safety, we do not allow the donation of raw meat, fish, or poultry.
                </li>
                <li class="warning">
                    <strong>Homemade Canned Goods:</strong> Due to risks of botulism, homemade canned or jarred items are not permitted.
                </li>
            </ul>

            <h2>For Requesters: Be Safe</h2>
            <ul>
                <li>
                    <strong>Inspect All Food:</strong> Before consuming, always inspect the food. Check the smell, texture, and look for any signs of spoilage.
                </li>
                <li>
                    <strong>Reheat Thoroughly:</strong> Reheat all cooked meals to be steaming hot (above 75°C or 165°F) to kill any potential bacteria.
                </li>
                <li>
                    <strong>When in Doubt, Throw it Out:</strong> If you have any reason to believe the food is not safe, do not eat it. Your health is more important.
                </li>
            </ul>
        </div>
    </main>

</body>
</html>