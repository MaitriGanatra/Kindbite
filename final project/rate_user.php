<?php
session_start();
include 'db_connect.php';

$user_id = $_SESSION['user_id'] ?? 0;
if ($user_id === 0) {
    header('Location: login.php');
    exit();
}

// 1. Get and validate the request ID from the URL
$request_id = $_GET['request_id'] ?? 0;
if ($request_id === 0) {
    die("Invalid request.");
}

$message = "";
$message_type = "";
$show_rating_form = true; // By default, show the rating form
$show_thanks_form = false; // Don't show thanks form yet

// 3. Fetch request details
// We need this info for both forms
$stmt = $conn->prepare("SELECT r.id, r.food_type, r.donor_id, u.username as donor_name, rt.id as rating_id
                        FROM requests r
                        JOIN users u ON r.donor_id = u.id
                        LEFT JOIN ratings rt ON r.id = rt.request_id
                        WHERE r.id = ? AND r.requester_id = ? AND r.status = 'fulfilled'");
$stmt->bind_param("ii", $request_id, $user_id);
$stmt->execute();
$request = $stmt->get_result()->fetch_assoc();

// 4. Security Check
if (!$request) {
    die("This request is not valid, not fulfilled, or you do not have permission to rate it.");
}
if ($request['rating_id']) {
    // This request is already rated.
    // Let's check if it has a "thanks" message.
    $stmt_thanks = $conn->prepare("SELECT id FROM thanks WHERE request_id = ?");
    $stmt_thanks->bind_param("i", $request_id);
    $stmt_thanks->execute();
    $thanks_result = $stmt_thanks->get_result();
    if ($thanks_result->num_rows > 0) {
        die("You have already rated and thanked this donor. <a href='request_tracker.php'>Go Back</a>");
    } else {
        // Already rated, but not thanked. Show thanks form.
        $show_rating_form = false;
        $show_thanks_form = true;
    }
}

$donor_to_rate = $request['donor_name'];
$donor_id_to_rate = $request['donor_id'];


// 2. Handle ALL form submissions (Rating OR Thanks)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // --- Check if it's a RATING submission ---
    if (isset($_POST['rating'])) {
        $rating_value = $_POST['rating'] ?? 0;
        $comment = $_POST['comment'] ?? '';
        $ratee_id = $_POST['ratee_id'] ?? 0;
        $posted_request_id = $_POST['request_id'] ?? 0;

        if ($rating_value > 0 && $ratee_id > 0 && $posted_request_id == $request_id) {
            // Insert the rating
            $stmt_insert = $conn->prepare("INSERT INTO ratings (request_id, rater_id, ratee_id, rating_value, comment, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
            $stmt_insert->bind_param("iiiis", $request_id, $user_id, $ratee_id, $rating_value, $comment);
            
            if ($stmt_insert->execute()) {
                // Success! Now show the "Thank You" form instead of redirecting
                $message = "Rating submitted successfully! Would you like to add a public thank you?";
                $message_type = "success";
                $show_rating_form = false;
                $show_thanks_form = true;
            } else {
                $message = "You have already rated this transaction.";
                $message_type = "error";
                $show_rating_form = false;
            }
        } else {
            $message = "Please select a star rating.";
            $message_type = "error";
        }
    }
    
    // --- Check if it's a "THANK YOU" submission ---
    if (isset($_POST['thanks_message'])) {
        $thanks_message = trim($_POST['thanks_message']);
        $donor_name = $_POST['donor_name'];
        $requester_name = $_SESSION['username']; // Get logged-in user's name
        
        if (!empty($thanks_message)) {
            // Handle image upload (optional)
            $image_path = NULL;
            if (isset($_FILES['thanks_image']) && $_FILES['thanks_image']['error'] == 0) {
                $target_dir = "uploads/thanks/";
                if (!is_dir($target_dir)) {
                    mkdir($target_dir, 0777, true);
                }
                $file_name = time() . "_" . basename($_FILES["thanks_image"]["name"]);
                $target_file = $target_dir . $file_name;
                if (move_uploaded_file($_FILES["thanks_image"]["tmp_name"], $target_file)) {
                    $image_path = $target_file;
                }
            }
            
            // Insert into 'thanks' table
            $stmt_thanks = $conn->prepare("INSERT INTO thanks (request_id, requester_id, donor_id, requester_name, donor_name, message, image_url, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
            $stmt_thanks->bind_param("iiissss", $request_id, $user_id, $donor_id_to_rate, $requester_name, $donor_name, $thanks_message, $image_path);
            $stmt_thanks->execute();
            
            // All done, now redirect
            header("Location: request_tracker.php?rated=success");
            exit();
            
        } else {
            $message = "Please write a message to say thanks.";
            $message_type = "error";
            $show_rating_form = false;
            $show_thanks_form = true;
        }
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Rate Your Donor | KindBite</title>
<style>
    * { margin:0; padding:0; box-sizing:border-box; }
    body { font-family:'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background:linear-gradient(135deg,#667eea 0%,#764ba2 100%); min-height:100vh; display:flex; align-items:center; justify-content:center; padding:20px; }
    nav { background: rgba(255,255,255,0.95); backdrop-filter: blur(10px); box-shadow:0 2px 20px rgba(0,0,0,0.1); padding:20px 40px; display:flex; justify-content:space-between; align-items:center; position:absolute; top:0; left:0; width:100%; }
    .logo { font-size:28px; font-weight:800; background:linear-gradient(135deg,#FF6B6B,#4ECDC4); -webkit-background-clip:text; -webkit-text-fill-color:transparent; background-clip:text; }
    .btn-back { background:#667eea; color:white; padding:10px 25px; border-radius:25px; text-decoration:none; font-weight:600; transition:all 0.3s ease; border:none; }
    
    .rating-container {
        background: white;
        border-radius: 20px;
        padding: 40px;
        box-shadow: 0 20px 60px rgba(0,0,0,0.1);
        width: 100%;
        max-width: 500px;
        text-align: center;
        animation: fadeInUp 0.5s ease;
    }
    @keyframes fadeInUp { from {opacity:0; transform:translateY(30px);} to {opacity:1; transform:translateY(0);} }

    .rating-container h1 {
        font-size: 28px;
        color: #333;
        margin-bottom: 10px;
    }
    .rating-container p {
        font-size: 16px;
        color: #666;
        margin-bottom: 30px;
    }
    .rating-container p strong {
        color: #FF6B6B;
    }

    /* Star Rating CSS */
    .star-rating {
        display: flex;
        flex-direction: row-reverse; /* This makes the stars fill "backwards" */
        justify-content: center;
        gap: 10px;
        margin-bottom: 25px;
    }
    .star-rating input[type="radio"] {
        display: none; /* Hide the radio button */
    }
    .star-rating label {
        font-size: 40px;
        color: #ccc;
        cursor: pointer;
        transition: color 0.2s ease;
    }
    /* When a star is hovered, color it AND all stars before it */
    .star-rating:hover label {
        color: #FF6B6B;
    }
    .star-rating label:hover ~ label {
        color: #FF6B6B;
    }
    /* When a radio is checked, color its star AND all stars before it */
    .star-rating input[type="radio"]:checked ~ label {
        color: #FF6B6B;
    }

    .form-group {
        text-align: left;
        margin-bottom: 20px;
    }
    .form-group label {
        font-weight: 600;
        color: #333;
        margin-bottom: 8px;
        display: block;
    }
    .form-group textarea, .form-group input[type="file"] {
        width: 100%;
        min-height: 100px;
        padding: 12px;
        border: 2px solid #e0e0e0;
        border-radius: 10px;
        font-size: 15px;
        font-family: inherit;
        resize: vertical;
    }
    .form-group input[type="file"] {
        min-height: auto;
    }
    
    .btn-submit {
        padding: 12px 30px; 
        border-radius: 25px; 
        font-weight: 600; 
        cursor: pointer; 
        background: linear-gradient(135deg,#FF6B6B,#4ECDC4); 
        color: white; 
        border: none; 
        transition: all 0.3s ease;
        font-size: 16px;
        width: 100%;
    }
    .btn-submit:hover { transform: translateY(-2px); box-shadow: 0 6px 15px rgba(255,107,107,0.3); }

    .message {
        padding: 12px;
        border-radius: 8px;
        margin-bottom: 20px;
        font-size: 14px;
        border-left: 4px solid;
    }
    .message.success { background: #d4edda; color: #155724; border-color: #155724; }
    .message.error { background: #f8d7da; color: #721c24; border-color: #721c24; }
    
    .skip-link {
        display: block;
        margin-top: 20px;
        color: #777;
        text-decoration: none;
        font-size: 14px;
    }
    .skip-link:hover { color: #FF6B6B; }
</style>
</head>
<body>

<nav>
    <div class="logo">🍽 KindBite</div>
    <a href="request_tracker.php" class="btn-back">← Back to Tracker</a>
</nav>

<div class="rating-container">
    
    <?php if ($message): ?>
        <div class="message <?php echo $message_type; ?>"><?php echo $message; ?></div>
    <?php endif; ?>

    <?php if ($show_rating_form): ?>
    <h1>Rate Your Experience</h1>
    <p>Please provide a rating for the donor <strong><?php echo htmlspecialchars($donor_to_rate); ?></strong> for the request: "<?php echo htmlspecialchars($request['food_type']); ?>".</p>

    <form method="POST" action="">
        <input type="hidden" name="request_id" value="<?php echo $request_id; ?>">
        <input type="hidden" name="ratee_id" value="<?php echo $donor_id_to_rate; ?>">
        <div class="form-group">
            <div class="star-rating">
                <input type="radio" id="star5" name="rating" value="5"><label for="star5">★</label>
                <input type="radio" id="star4" name="rating" value="4"><label for="star4">★</label>
                <input type="radio" id="star3" name="rating" value="3"><label for="star3">★</label>
                <input type="radio" id="star2" name="rating" value="2"><label for="star2">★</label>
                <input type="radio" id="star1" name="rating" value="1"><label for="star1">★</label>
            </div>
        </div>
        <div class="form-group">
            <label for="comment">Add a comment (optional):</label>
            <textarea id="comment" name="comment" placeholder="How was the experience? Was the donor helpful?"></textarea>
        </div>
        <button type="submit" class="btn-submit">Submit Rating</button>
    </form>
    <?php endif; ?>


    <?php if ($show_thanks_form): ?>
    <h1>Thank Your Donor!</h1>
    <p>Post a public "Thank You" message for <strong><?php echo htmlspecialchars($donor_to_rate); ?></strong>. This will be visible to the community.</p>
    
    <form method="POST" action="" enctype="multipart/form-data">
        <input type="hidden" name="donor_name" value="<?php echo htmlspecialchars($donor_to_rate); ?>">
        
        <div class="form-group">
            <label for="thanks_message">Your Message:</label>
            <textarea id="thanks_message" name="thanks_message" placeholder="e.g., Thank you so much, <?php echo htmlspecialchars($donor_to_rate); ?>! The food was wonderful."></textarea>
        </div>
        <div class="form-group">
            <label for="thanks_image">Add a Photo (optional):</label>
            <input type="file" id="thanks_image" name="thanks_image" accept="image/*">
        </div>
        <button type="submit" class="btn-submit">Post Thank You</button>
        <a href="request_tracker.php" class="skip-link">No thanks, skip this step</a>
    </form>
    <?php endif; ?>

</div>

</body>
</html>