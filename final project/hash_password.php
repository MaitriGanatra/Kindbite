<?php
$new_hash = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['new_password'])) {
    $new_password = $_POST['new_password'];
    // Generate a secure hash from the new password
    $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Password Hash Generator</title>
    <style>
        body { font-family: sans-serif; padding: 40px; text-align: center; background-color: #f4f4f9; }
        .container { background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); display: inline-block; }
        input { padding: 10px; font-size: 16px; margin: 10px; border: 1px solid #ccc; border-radius: 4px; }
        button { padding: 10px 20px; font-size: 16px; cursor: pointer; background-color: #5c67f2; color: white; border: none; border-radius: 4px; }
        .hash-result { background: #e9ecef; padding: 20px; margin-top: 20px; word-wrap: break-word; border-radius: 4px; border: 1px solid #dee2e6; }
    </style>
</head>
<body>
    <div class="container">
        <h1>Admin Password Reset Tool</h1>
        <form method="POST">
            <label for="new_password">Enter a New, Simple Password:</label><br>
            <input type="text" id="new_password" name="new_password" placeholder="e.g., adminpass123">
            <button type="submit">Generate Hash</button>
        </form>

        <?php if (!empty($new_hash)): ?>
            <div class="hash-result">
                <h2>Your New Password Hash:</h2>
                <p><strong>Please copy this entire string:</strong></p>
                <p><?php echo $new_hash; ?></p>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>