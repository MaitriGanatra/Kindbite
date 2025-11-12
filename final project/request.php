<?php
session_start();

$conn = new mysqli("localhost", "root", "", "kindbite");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$user_id = $_SESSION['user_id'];
$message = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $food_type = $_POST['food_type'];
    $quantity = $_POST['quantity'];
    $urgency = $_POST['urgency'];
    $reason = $_POST['reason'];
    $delivery_location = $_POST['delivery_location'];
    $contact = $_POST['contact'];
    $notes = $_POST['notes'];
    
   $stmt = $conn->prepare("
    INSERT INTO requests 
    (requester_id, food_type, quantity, urgency, reason, delivery_location, contact, notes, status, created_at)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW())
    ");

    // ✅ FIX: Removed the duplicate bind_param line that was here.
    $stmt->bind_param("isssssss", $user_id, $food_type, $quantity, $urgency, $reason, $delivery_location, $contact, $notes);
    
    if ($stmt->execute()) {
        $message = "success";
    } else {
        $message = "error";
    }
    $stmt->close();
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Request Food - KindBite</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(180deg, #fff 0%, #f8f9fa 100%);
            min-height: 100vh;
        }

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
            background-clip: text;
            cursor: pointer;
            text-decoration: none;
        }

        .nav-links {
            display: flex;
            gap: 30px;
            align-items: center;
        }

        .nav-links a {
            text-decoration: none;
            color: #333;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .nav-links a:hover {
            color: #FF6B6B;
        }

        .user-menu {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .logout-btn {
            padding: 8px 20px;
            background: white;
            color: #FF6B6B;
            border: 2px solid #FF6B6B;
            border-radius: 20px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .logout-btn:hover {
            background: #FF6B6B;
            color: white;
        }

        .container {
            max-width: 800px;
            margin: 40px auto;
            padding: 0 20px;
        }

        .page-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 20px;
            padding: 40px;
            color: white;
            margin-bottom: 40px;
            box-shadow: 0 10px 30px rgba(102, 126, 234, 0.3);
        }

        .page-header h1 {
            font-size: 36px;
            margin-bottom: 10px;
        }

        .page-header p {
            font-size: 18px;
            opacity: 0.9;
        }

        .form-container {
            background: white;
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
        }

        .form-group {
            margin-bottom: 25px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 600;
            font-size: 14px;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 15px;
            transition: all 0.3s ease;
            font-family: inherit;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #FF6B6B;
            box-shadow: 0 0 0 3px rgba(255, 107, 107, 0.1);
        }

        .form-group textarea {
            min-height: 100px;
            resize: vertical;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .submit-btn {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, #FF6B6B, #4ECDC4);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(255, 107, 107, 0.3);
        }

        .submit-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 25px rgba(255, 107, 107, 0.4);
        }

        .alert {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-weight: 500;
            animation: slideDown 0.5s ease;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .required {
            color: #FF6B6B;
        }

        .help-text {
            font-size: 12px;
            color: #666;
            margin-top: 5px;
        }

        .urgency-options {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
        }

        .urgency-option {
            position: relative;
        }

        .urgency-option input[type="radio"] {
            position: absolute;
            opacity: 0;
        }

        .urgency-option label {
            display: block;
            padding: 12px;
            text-align: center;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-weight: 500;
        }

        .urgency-option input[type="radio"]:checked + label {
            background: linear-gradient(135deg, #FF6B6B, #4ECDC4);
            color: white;
            border-color: transparent;
        }

        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }

            .urgency-options {
                grid-template-columns: 1fr;
            }

            .container {
                padding: 0 15px;
            }

            .form-container {
                padding: 25px;
            }

            .page-header h1 {
                font-size: 28px;
            }

            .nav-links {
                display: none;
            }
        }
    </style>
</head>
<body>
    <nav>
        <div class="nav-container">
            <a href="user_dashboard.php" class="logo">🍽 KindBite</a>
            <div class="nav-links">
                <a href="user_dashboard.php">Dashboard</a>
                <a href="donate.php">Donate Food</a>
                <a href="request.php">Request Food</a>
                <a href="live_feed.php">Live Feed</a>
            </div>
            <div class="user-menu">
                <a href="logout.php" class="logout-btn">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="page-header">
            <h1>Request Food 🙏</h1>
            <p>Let the community know what you need - we're here to help</p>
        </div>

        <?php if ($message == "success"): ?>
            <div class="alert alert-success">
                ✓ Your request has been posted successfully! The community will respond soon.
            </div>
        <?php elseif ($message == "error"): ?>
            <div class="alert alert-error">
                ✗ Something went wrong. Please try again.
            </div>
        <?php endif; ?>

        <div class="form-container">
            <form method="POST" action="">
                <div class="form-group">
                    <label>Food Type Needed <span class="required">*</span></label>
                    <select name="food_type" required>
                        <option value="">Select food type</option>
                        <option value="Cooked Meals">Cooked Meals</option>
                        <option value="Packaged Food">Packaged Food</option>
                        <option value="Fruits & Vegetables">Fruits & Vegetables</option>
                        <option value="Bakery Items">Bakery Items</option>
                        <option value="Beverages">Beverages</option>
                        <option value="Any Food">Any Food</option>
                    </select>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Quantity Needed <span class="required">*</span></label>
                        <input type="text" name="quantity" placeholder="e.g., 5 portions" required>
                    </div>

                    <div class="form-group">
                        <label>Reason for Request <span class="required">*</span></label>
                        <select name="reason" required>
                            <option value="">Select reason</option>
                            <option value="Orphanage">Orphanage</option>
                            <option value="NGOS">NGOS</option>
                            <option value="Poor people">Poor people</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label>Urgency Level <span class="required">*</span></label>
                    <div class="urgency-options">
                        <div class="urgency-option">
                            <input type="radio" id="low" name="urgency" value="Low" required>
                            <label for="low">Low</label>
                        </div>
                        <div class="urgency-option">
                            <input type="radio" id="medium" name="urgency" value="Medium" required>
                            <label for="medium">Medium</label>
                        </div>
                        <div class="urgency-option">
                            <input type="radio" id="high" name="urgency" value="High" required>
                            <label for="high">High</label>
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label>Delivery/Pickup Location <span class="required">*</span></label>
                    <input type="text" name="delivery_location" placeholder="Enter full address" required>
                </div>

                <div class="form-group">
                    <label>Contact Number <span class="required">*</span></label>
                    <input type="tel" name="contact" placeholder="+91 XXXXX XXXXX" required>
                </div>

                <div class="form-group">
                    <label>Additional Notes</label>
                    <textarea name="notes" placeholder="Add any additional details about your needs, dietary restrictions, or special requirements..."></textarea>
                </div>

                <button type="submit" class="submit-btn">Submit Request 📝</button>
            </form>
        </div>
    </div>
</body>
</html>
