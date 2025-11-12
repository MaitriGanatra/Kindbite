<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "kindbite");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$user_id = $_SESSION['user_id'];
$message = "";

// --- OpenWeatherMap GEOCODING FUNCTION ---
function get_coordinates_from_location($location_name) {
    $api_key = '98c84102d13896ccd97050715f2a866e'; 

    $query = urlencode($location_name);
    $api_url = "http://api.openweathermap.org/geo/1.0/direct?q={$query}&limit=1&appid={$api_key}";

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $api_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_USERAGENT, 'KindBiteApp'); 
    $json_response = curl_exec($ch);
    curl_close($ch);

    $response = json_decode($json_response, true);

    if (isset($response[0]['lat']) && isset($response[0]['lon'])) {
        $latitude = $response[0]['lat'];
        $longitude = $response[0]['lon'];
        return [$latitude, $longitude];
    } else {
        return [null, null]; 
    }
}
// --- END NEW FUNCTION ---


if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $food_name = $_POST['food_name'];
    $quantity = $_POST['quantity'];
    $food_type = $_POST['food_type'];
    $expiry_date = $_POST['expiry_date'];
    $pickup_location = $_POST['pickup_location'];
    $description = $_POST['description'];
    $contact = $_POST['contact'];

    list($latitude, $longitude) = get_coordinates_from_location($pickup_location);

    $image_path = NULL;
    if (isset($_FILES['food_image']) && $_FILES['food_image']['error'] == 0) {
        $target_dir = "uploads/";
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        $file_name = time() . "_" . basename($_FILES["food_image"]["name"]);
        $target_file = $target_dir . $file_name;
        $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
        $allowed_types = ['jpg', 'jpeg', 'png', 'gif'];
        if (in_array($imageFileType, $allowed_types)) {
            if (move_uploaded_file($_FILES["food_image"]["tmp_name"], $target_file)) {
                $image_path = $target_file;
            }
        }
    }

    $stmt = $conn->prepare("
        INSERT INTO donations 
        (donor_id, food_name, quantity, food_type, expiry_date, pickup_location, description, contact, image, status, created_at, latitude, longitude)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'active', NOW(), ?, ?)
    ");
    $stmt->bind_param("issssssssdd", $user_id, $food_name, $quantity, $food_type, $expiry_date, $pickup_location, $description, $contact, $image_path, $latitude, $longitude);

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
<title>Donate Food - KindBite</title>
<style>
/* --- (your existing CSS) --- */
* { margin: 0; padding: 0; box-sizing: border-box; }
body {
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    background: linear-gradient(180deg, #fff 0%, #f8f9fa 100%);
    min-height: 100vh;
}
nav {
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(10px);
    box-shadow: 0 2px 20px rgba(0, 0, 0, 0.1);
    position: sticky; top: 0; z-index: 1000;
}
.nav-container {
    max-width: 1400px; margin: 0 auto; padding: 20px 40px;
    display: flex; justify-content: space-between; align-items: center;
}
.logo {
    font-size: 28px; font-weight: 800;
    background: linear-gradient(135deg, #FF6B6B, #4ECDC4);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    text-decoration: none;
}
.nav-links { display: flex; gap: 30px; align-items: center; }
.nav-links a {
    text-decoration: none; color: #333; font-weight: 500; transition: 0.3s;
}
.nav-links a:hover { color: #FF6B6B; }
.logout-btn {
    padding: 8px 20px; background: white; color: #FF6B6B;
    border: 2px solid #FF6B6B; border-radius: 20px; font-weight: 600;
    text-decoration: none; transition: 0.3s;
}
.logout-btn:hover { background: #FF6B6B; color: white; }

.container { max-width: 800px; margin: 40px auto; padding: 0 20px; }
.page-header {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border-radius: 20px; padding: 40px; color: white; margin-bottom: 40px;
    box-shadow: 0 10px 30px rgba(102, 126, 234, 0.3);
}
.page-header h1 { font-size: 36px; margin-bottom: 10px; }
.page-header p { font-size: 18px; opacity: 0.9; }

.form-container {
    background: white; padding: 40px; border-radius: 20px;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
}
.form-group { margin-bottom: 25px; }
.form-group label { display: block; margin-bottom: 8px; font-weight: 600; font-size: 14px; }
.form-group input, .form-group select, .form-group textarea {
    width: 100%; padding: 12px 15px;
    border: 2px solid #e0e0e0; border-radius: 10px;
    font-size: 15px; transition: all 0.3s ease;
}
.form-group input:focus, .form-group select:focus, .form-group textarea:focus {
    border-color: #FF6B6B; box-shadow: 0 0 0 3px rgba(255,107,107,0.1);
}
.form-group textarea { min-height: 100px; resize: vertical; }
.form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }

.image-preview {
    display: flex; flex-direction: column; align-items: center; margin-top: 10px;
}
.image-preview img {
    max-width: 200px; border-radius: 10px; margin-top: 10px; display: none;
    box-shadow: 0 4px 10px rgba(0,0,0,0.15);
}

.submit-btn {
    width: 100%; padding: 15px;
    background: linear-gradient(135deg, #FF6B6B, #4ECDC4);
    color: white; border: none; border-radius: 10px;
    font-size: 16px; font-weight: 600; cursor: pointer;
    transition: 0.3s; box-shadow: 0 4px 15px rgba(255,107,107,0.3);
}
.submit-btn:hover { transform: translateY(-2px); }

.alert {
    padding: 15px 20px; border-radius: 10px; margin-bottom: 20px;
    font-weight: 500; animation: slideDown 0.5s ease;
}
.alert-success { background: #d4edda; color: #155724; }
.alert-error { background: #f8d7da; color: #721c24; }

/* --- NEW CSS --- */
.alert-info {
    background: #d1ecf1;
    color: #0c5460;
    border: 1px solid #bee5eb;
}
.alert-info a {
    color: #0c5460;
    font-weight: 600;
    text-decoration: underline;
}
/* --- END NEW --- */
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
        <h1>Donate Food 🍱</h1>
        <p>Share your surplus food and make someone's day brighter</p>
    </div>

    <?php if ($message == "success"): ?>
        <div class="alert alert-success">✓ Donation posted successfully!</div>
    <?php elseif ($message == "error"): ?>
        <div class="alert alert-error">✗ Something went wrong. Try again.</div>
    <?php endif; ?>

    <div class="alert alert-info">
        <strong>Important:</strong> Your safety and the safety of others is our top priority. Please read our <a href="food_safety.php" target="_blank">Food Safety Guidelines</a> before posting a donation.
    </div>
    <div class="form-container">
        <form method="POST" enctype="multipart/form-data">
            <div class="form-group">
                <label>Food Name *</label>
                <input type="text" name="food_name" required>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Quantity *</label>
                    <input type="text" name="quantity" required>
                </div>
                <div class="form-group">
                    <label>Food Type *</label>
                    <select name="food_type" required>
                        <option value="">Select type</option>
                        <option value="Cooked Meals">Cooked Meals</option>
                        <option value="Packaged Food">Packaged Food</option>
                        <option value="Fruits & Vegetables">Fruits & Vegetables</option>
                        <option value="Bakery Items">Bakery Items</option>
                        <option value="Beverages">Beverages</option>
                        <option value="Other">Other</option>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label>Expiry Date *</label>
                <input type="datetime-local" name="expiry_date" required>
            </div>

            <div class="form-group">
                <label>Pickup Location *</label>
                <input type="text" name="pickup_location" placeholder="e.g., Copenhagen, Denmark or Toronto, Canada" required>
            </div>

            <div class="form-group">
                <label>Contact Number *</label>
                <input type="tel" name="contact" required>
            </div>

            <div class="form-group">
                <label>Upload Food Image</label>
                <input type="file" name="food_image" accept="image/*" onchange="previewImage(event)">
                <div class="image-preview">
                    <img id="preview" src="#" alt="Preview">
                </div>
            </div>

            <div class="form-group">
                <label>Description</label>
                <textarea name="description" placeholder="Add details about the food..."></textarea>
            </div>

            <button type="submit" class="submit-btn">Post Donation 🍲</button>
        </form>
    </div>
</div>

<script>
function previewImage(event){
    const reader = new FileReader();
    reader.onload = function(){
        const output = document.getElementById('preview');
        output.src = reader.result;
        output.style.display = 'block';
    }
    reader.readAsDataURL(event.target.files[0]);
}
</script>

</body>
</html>