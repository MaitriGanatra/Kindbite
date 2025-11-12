<?php
session_start();
include 'db_connect.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit();
}

$conversation_id = $_GET['id'] ?? 0;
if ($conversation_id === 0) {
    die("Invalid conversation.");
}

// Get conversation participants
$stmt = $conn->prepare("
    SELECT c.id, c.user_one_id, u1.username as user_one_name, u2.username as user_two_name
    FROM conversations c
    JOIN users u1 ON c.user_one_id = u1.id
    JOIN users u2 ON c.user_two_id = u2.id
    WHERE c.id = ?
");
$stmt->bind_param("i", $conversation_id);
$stmt->execute();
$conversation = $stmt->get_result()->fetch_assoc();

if (!$conversation) {
    die("Conversation not found.");
}

// Fetch all messages for this conversation
$messages = [];
$stmt_fetch = $conn->prepare("
    SELECT m.*, u.username as sender_name 
    FROM messages m
    JOIN users u ON m.sender_id = u.id
    WHERE m.conversation_id = ? 
    ORDER BY m.created_at ASC
");
$stmt_fetch->bind_param("i", $conversation_id);
$stmt_fetch->execute();
$messages_result = $stmt_fetch->get_result();
while ($row = $messages_result->fetch_assoc()) {
    $messages[] = $row;
}
$stmt_fetch->close();
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>View Chat | Admin</title>
<style>
    * { margin:0; padding:0; box-sizing:border-box; }
    body { 
        font-family:'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
        background: #f4f7f6; 
    }
    .chat-container {
        max-width: 900px;
        margin: 40px auto;
        border: 1px solid #ddd;
        border-radius: 10px;
        overflow: hidden;
        box-shadow: 0 5px 20px rgba(0,0,0,0.1);
    }
    .chat-header {
        padding: 20px;
        background: #333;
        color: white;
        text-align: center;
        /* --- NEW: Added flexbox --- */
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .chat-header h1 {
        font-size: 20px;
        margin: 0;
        /* Make title take up center space */
        flex-grow: 1; 
    }
    
    /* --- NEW: Back Button Style --- */
    .btn-back {
        padding: 8px 16px;
        border: none;
        border-radius: 6px;
        cursor: pointer;
        font-size: 14px;
        font-weight: 600;
        transition: 0.3s;
        text-decoration: none;
        display: inline-block;
        background: #555;
        color: white;
        /* Ensure it doesn't grow */
        flex-shrink: 0; 
    }
    .btn-back:hover {
        background: #777;
    }
    /* --- END NEW --- */

    .message-area {
        padding: 20px;
        height: 70vh;
        overflow-y: auto;
        background: #f9f9f9;
        display: flex;
        flex-direction: column;
        gap: 15px;
    }
    .message-bubble {
        padding: 12px 18px;
        border-radius: 20px;
        max-width: 70%;
        word-wrap: break-word;
        line-height: 1.5;
        font-size: 15px;
    }
    .message-bubble strong {
        display: block;
        margin-bottom: 5px;
        font-size: 12px;
        text-transform: uppercase;
    }
    .message-bubble .time {
        display: block;
        font-size: 11px;
        color: rgba(0,0,0,0.4);
        margin-top: 5px;
        text-align: right;
    }
    
    /* User 1 */
    .message-user-1 {
        background: #ffffff;
        color: #333;
        border-bottom-left-radius: 5px;
        align-self: flex-start;
        border: 1px solid #eee;
    }
    .message-user-1 strong { color: #FF6B6B; }

    /* User 2 */
    .message-user-2 {
        background: #e0f7fa;
        color: #005662;
        border-bottom-right-radius: 5px;
        align-self: flex-end;
    }
    .message-user-2 strong { color: #4ECDC4; }
</style>
</head>
<body>

<div class="chat-container">
    <div class="chat-header">
        <a href="manage_messages.php" class="btn-back">← Back to List</a>
        
        <h1>Conversation between <?php echo htmlspecialchars($conversation['user_one_name']); ?> and <?php echo htmlspecialchars($conversation['user_two_name']); ?></h1>
        
        <span style="width: 110px;"></span>
    </div>
    
    <div class="message-area" id="message-area">
        <?php foreach ($messages as $message): ?>
            <?php 
            $bubble_class = ($message['sender_id'] == $conversation['user_one_id']) ? 'message-user-1' : 'message-user-2';
            ?>
            <div class="message-bubble <?php echo $bubble_class; ?>">
                <strong><?php echo htmlspecialchars($message['sender_name']); ?></strong>
                <?php echo htmlspecialchars($message['body']); ?>
                <span class="time"><?php echo date('M d, Y h:i A', strtotime($message['created_at'])); ?></span>
            </div>
        <?php endforeach; ?>
        <?php if (empty($messages)): ?>
            <p style="text-align: center; color: #999;">No messages in this conversation.</p>
        <?php endif; ?>
    </div>
</div>

<script>
    // Auto-scroll to the bottom
    const messageArea = document.getElementById('message-area');
    messageArea.scrollTop = messageArea.scrollHeight;
</script>

</body>
</html>