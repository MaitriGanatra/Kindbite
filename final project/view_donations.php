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

// This $user_id is the ID of the person *viewing* the page
$user_id = $_SESSION['user_id']; 

$search_type = $_GET['food_type'] ?? '';
$search_location = $_GET['location'] ?? '';

// SQL query now also selects d.image and d.donor_id
$sql_base = "SELECT d.*, u.username AS donor_name, u.email AS donor_email, d.image, d.donor_id 
             FROM donations d 
             JOIN users u ON d.donor_id = u.id 
             WHERE d.status = 'active'";

$conditions = []; 
$params = [];     
$types = "";      

if (!empty($search_type)) {
    $conditions[] = "d.food_type = ?";
    $params[] = $search_type;
    $types .= "s";
}

if (!empty($search_location)) {
    $conditions[] = "d.pickup_location LIKE ?";
    $params[] = "%" . $search_location . "%";
    $types .= "s";
}

if (count($conditions) > 0) {
    $sql = $sql_base . " AND " . implode(" AND ", $conditions);
} else {
    $sql = $sql_base;
}

$sql .= " ORDER BY d.created_at DESC";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$donations = $stmt->get_result();

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Available Donations | KindBite</title>
<style>
* { margin:0; padding:0; box-sizing:border-box; }
body {
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    min-height:100vh;
    background: linear-gradient(135deg,#667eea 0%,#764ba2 100%);
}
nav {
    background: rgba(255,255,255,0.95);
    backdrop-filter: blur(10px);
    padding:20px 40px;
    display:flex;
    justify-content:space-between;
    align-items:center;
    box-shadow:0 2px 20px rgba(0,0,0,0.1);
}
.logo {
    font-size:28px;
    font-weight:800;
    background: linear-gradient(135deg,#FF6B6B,#4ECDC4);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
}
.dashboard-container {
    max-width:1200px;
    margin:40px auto;
    padding:0 40px;
}
h1 {
    color:white;
    text-align:center;
    margin-bottom:30px;
}

/* Search Form CSS */
.search-container {
    background: white;
    padding: 25px 30px;
    border-radius: 15px;
    margin-bottom: 30px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.1);
}
.search-form {
    display: grid;
    grid-template-columns: 1fr 1fr 1fr auto;
    gap: 20px;
    align-items: center;
}
.search-form .form-group {
    display: flex;
    flex-direction: column;
}
.search-form label {
    font-weight: 600;
    font-size: 14px;
    margin-bottom: 8px;
    color: #333;
}
.search-form input,
.search-form select {
    width: 100%;
    padding: 12px 15px;
    border: 2px solid #e0e0e0;
    border-radius: 10px;
    font-size: 15px;
    font-family: inherit;
}
.search-form .btn-search {
    padding: 12px 25px;
    border: none;
    border-radius: 10px;
    background: linear-gradient(135deg,#FF6B6B,#4ECDC4);
    color: white;
    font-weight: 600;
    cursor: pointer;
    font-size: 15px;
    margin-top: 27px;
}
.clear-search-link {
    display: block;
    text-align: right;
    margin-top: 15px;
    color: #4ECDC4;
    font-weight: 600;
    text-decoration: none;
}

/* Donation Card CSS */
.donation-card {
    background:white;
    border-radius:15px;
    margin-bottom:20px;
    box-shadow:0 10px 30px rgba(0,0,0,0.1);
    transition: transform 0.2s ease;
    overflow: hidden;
}
.donation-card:hover {
    transform: translateY(-5px);
}
.donation-image {
    width: 100%;
    height: 220px;
    object-fit: cover;
    border-bottom: 1px solid #f0f0f0;
}
.donation-content {
    padding: 20px;
}
.donation-content h3 {
    color:#333;
    margin-bottom:10px;
}
.donation-content p {
    color:#555;
    margin:5px 0;
}

/* --- MODIFIED: Button Group --- */
.button-group {
    margin-top: 15px;
    display: flex;
    gap: 10px;
}
.request-btn, .message-btn {
    padding:10px 20px;
    border:none;
    border-radius:20px;
    font-weight:600;
    cursor:pointer;
    color:white;
    background: linear-gradient(135deg,#FF6B6B,#4ECDC4);
    transition: all 0.3s ease;
    text-decoration: none;
    font-size: 14px;
}
.message-btn {
    background: #6c757d;
}
.request-btn:hover {
    opacity:0.9;
}
.message-btn:hover {
    background: #5a6268;
}
/* --- END MODIFICATION --- */

.btn-back {
    display:inline-block;
    margin:20px 0;
    padding:12px 25px;
    border-radius:25px;
    text-decoration:none;
    font-weight:600;
    background:white;
    color:#FF6B6B;
    border:2px solid #FF6B6B;
    transition: all 0.3s ease;
}
.btn-back:hover {
    background:#FF6B6B;
    color:white;
}

/* Responsive Styles */
@media (max-width: 768px) {
    .search-form {
        grid-template-columns: 1fr;
    }
    .search-form .btn-search {
        margin-top: 0;
    }
}
</style>
</head>
<body>
<nav>
    <div class="logo">🍽 KindBite</div>
    <div class="user-info">
        <a href="user_dashboard.php" class="btn-back">Back to Dashboard</a>
    </div>
</nav>

<div class="dashboard-container">
    <h1>🍱 Available Donations</h1>

    <div class="search-container">
        <form method="GET" action="view_donations.php" class="search-form">
            <div class="form-group">
                <label for="food_type">Food Type</label>
                <select name="food_type" id="food_type">
                    <option value="">All Types</option>
                    <option value="Cooked Meals" <?php echo ($search_type == 'Cooked Meals') ? 'selected' : ''; ?>>Cooked Meals</option>
                    <option value="Packaged Food" <?php echo ($search_type == 'Packaged Food') ? 'selected' : ''; ?>>Packaged Food</option>
                    <option value="Fruits & Vegetables" <?php echo ($search_type == 'Fruits & Vegetables') ? 'selected' : ''; ?>>Fruits & Vegetables</option>
                    <option value="Bakery Items" <?php echo ($search_type == 'Bakery Items') ? 'selected' : ''; ?>>Bakery Items</option>
                    <option value="Beverages" <?php echo ($search_type == 'Beverages') ? 'selected' : ''; ?>>Beverages</option>
                    <option value="Other" <?php echo ($search_type == 'Other') ? 'selected' : ''; ?>>Other</option>
                </select>
            </div>
            
            <div class="form-group">
                <label for="location">Location</label>
                <input type="text" name="location" id="location" placeholder="e.g., thaltej" value="<?php echo htmlspecialchars($search_location); ?>">
            </div>

            <button type="submit" class="btn-search">Search</button>
        </form>
        
        <?php if (!empty($search_type) || !empty($search_location)): ?>
            <a href="view_donations.php" class="clear-search-link">Clear Search Results</a>
        <?php endif; ?>
    </div>

    <?php if ($donations && $donations->num_rows > 0): ?>
        <?php while ($donation = $donations->fetch_assoc()): ?>
            <div class="donation-card">
            
                <?php if (!empty($donation['image'])): ?>
                    <img src="<?php echo htmlspecialchars($donation['image']); ?>" alt="<?php echo htmlspecialchars($donation['food_name']); ?>" class="donation-image">
                <?php endif; ?>
                
                <div class="donation-content">
                    <h3><?php echo htmlspecialchars($donation['food_name']); ?></h3>
                    <p><strong>Type:</strong> <?php echo htmlspecialchars($donation['food_type']); ?></p>
                    <p><strong>Quantity:</strong> <?php echo htmlspecialchars($donation['quantity']); ?></p>
                    <p><strong>Location:</strong> <?php echo htmlspecialchars($donation['pickup_location']); ?></p>
                    <p><strong>Donor:</strong> <?php echo htmlspecialchars($donation['donor_name']); ?></p>

                    <?php if ($user_id == $donation['donor_id']): ?>
                        <p style="margin-top: 10px; font-weight: 600; color: #764ba2;">This is your donation. 👋</p>
                    <?php else: ?>
                        <div class="button-group">
                            <form action="request_action.php" method="POST">
                                <input type="hidden" name="donation_id" value="<?php echo $donation['id']; ?>">
                                <button type="submit" class="request-btn">Request 🤝</button>
                            </form>
                            
                            <a href="start_conversation.php?receiver_id=<?php echo $donation['donor_id']; ?>" class="message-btn">
                                Message Donor 💬
                            </a>
                        </div>
                        <?php endif; ?>
                </div>
                
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <p style="text-align:center; color:white; font-size:18px; background: rgba(0,0,0,0.2); padding: 30px; border-radius: 15px;">
            No donations found matching your search. Try broadening your criteria.
        </p>
    <?php endif; ?>
</div>
</body>
</html>