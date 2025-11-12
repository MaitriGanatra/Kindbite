<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Services | KindBite</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            justify-content: center;
            align-items: center;
        }
        .services-container {
            text-align: center;
            padding: 50px 30px;
            background: rgba(255,255,255,0.95);
            border-radius: 25px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.15);
            max-width: 700px;
            width: 90%;
        }

        .services-container h1 {
            font-size: 36px;
            background: linear-gradient(135deg, #FF6B6B, #4ECDC4);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 30px;
        }

        .options {
            display: flex;
            justify-content: center;
            gap: 40px;
            flex-wrap: wrap;
            margin-top: 20px;
        }

        .option-card {
            flex: 1 1 200px;
            max-width: 250px;
            background: linear-gradient(135deg, #FF6B6B, #4ECDC4);
            color: white;
            padding: 40px 20px;
            border-radius: 20px;
            text-decoration: none;
            font-weight: 600;
            font-size: 18px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.15);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .option-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 50px rgba(0,0,0,0.25);
        }

        .option-icon {
            font-size: 60px;
            margin-bottom: 20px;
        }

        .option-label {
            font-size: 22px;
        }

        @media (max-width: 500px) {
            .options { flex-direction: column; gap: 25px; }
        }

        .back-btn {
            display: inline-block;
            margin-top: 30px;
            padding: 12px 30px;
            border-radius: 25px;
            text-decoration: none;
            font-weight: 600;
            background: white;
            color: #FF6B6B;
            border: 2px solid #FF6B6B;
            transition: all 0.3s ease;
        }

        .back-btn:hover {
            background: #FF6B6B;
            color: white;
        }
    </style>
</head>
<body>
    
    <div class="services-container">
        <h1>Choose Your Role</h1>
        <div class="options">
            <a href="donate.php" class="option-card">
                <div class="option-icon">🍲</div>
                <div class="option-label">I want to Donate</div>
            </a>
            <a href="request.php" class="option-card">
                <div class="option-icon">📝</div>
                <div class="option-label">I need Food</div>
            </a>
        </div>
        <a href="user_dashboard.php" class="back-btn">Back to Home</a>
    </div>
</body>
</html>
