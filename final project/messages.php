<?php
session_start();
include 'db_connect.php';

$user_id = $_SESSION['user_id'] ?? 0;
if ($user_id === 0) {
    header('Location: login.php');
    exit();
}

// 1. Get the conversation ID from the URL
$conversation_id = $_GET['id'] ?? 0;
if ($conversation_id === 0) {
    die("Invalid conversation.");
}

// 2. Security Check: Verify the logged-in user is part of this conversation
$stmt = $conn->prepare("SELECT * FROM conversations WHERE id = ? AND (user_one_id = ? OR user_two_id = ?)");
$stmt->bind_param("iii", $conversation_id, $user_id, $user_id);
$stmt->execute();
$conversation = $stmt->get_result()->fetch_assoc();

if (!$conversation) {
    die("You do not have permission to view this conversation.");
}
$stmt->close();

// 3. Get the *other* user's details for the chat header
$receiver_id = ($conversation['user_one_id'] == $user_id) ? $conversation['user_two_id'] : $conversation['user_one_id'];
$stmt_user = $conn->prepare("SELECT username FROM users WHERE id = ?");
$stmt_user->bind_param("i", $receiver_id);
$stmt_user->execute();
$receiver = $stmt_user->get_result()->fetch_assoc();
$receiver_name = $receiver['username'] ?? 'User';
$stmt_user->close();

// 4. Handle Sending a New Message (if form is POSTed)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['message_body'])) {
    $message_body = trim($_POST['message_body']);
    if (!empty($message_body)) {
        $stmt_send = $conn->prepare("INSERT INTO messages (conversation_id, sender_id, body, is_read, created_at) VALUES (?, ?, ?, 0, NOW())");
        $stmt_send->bind_param("iis", $conversation_id, $user_id, $message_body);
        $stmt_send->execute();
        $stmt_send->close();
        
        // Refresh the page to show the new message
        header("Location: messages.php?id=" . $conversation_id);
        exit();
    }
}

// 5. Mark all messages in this chat as "read" for the current user
$stmt_read = $conn->prepare("UPDATE messages SET is_read = 1 WHERE conversation_id = ? AND sender_id = ? AND is_read = 0");
$stmt_read->bind_param("ii", $conversation_id, $receiver_id); // Mark messages *from the other user* as read
$stmt_read->execute();
$stmt_read->close();

// 6. Fetch all messages for this conversation (This is only for the *initial* page load)
$messages = [];
$stmt_fetch = $conn->prepare("SELECT * FROM messages WHERE conversation_id = ? ORDER BY created_at ASC");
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
<title>Chat with <?php echo htmlspecialchars($receiver_name); ?> | KindBite</title>
<style>
    * { margin:0; padding:0; box-sizing:border-box; }
    html, body { height: 100%; overflow: hidden; }
    body { 
        font-family:'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
        background:linear-gradient(135deg,#667eea 0%,#764ba2 100%); 
        display: flex;
        flex-direction: column;
    }
    nav { 
        background: rgba(255,255,255,0.95); 
        backdrop-filter: blur(10px); 
        box-shadow:0 2px 20px rgba(0,0,0,0.1); 
        padding:20px 40px; 
        display:flex; 
        justify-content:space-between; 
        align-items:center; 
        flex-shrink: 0;
        z-index: 10;
    }
    .logo { 
        font-size:28px; 
        font-weight:800; 
        background:linear-gradient(135deg,#FF6B6B,#4ECDC4); 
        -webkit-background-clip:text; -webkit-text-fill-color:transparent; 
        background-clip:text; 
    }
    .chat-header {
        color: white;
        text-align: center;
        padding: 15px 0;
        font-size: 20px;
        font-weight: 600;
        background: rgba(0,0,0,0.1);
        flex-shrink: 0;
    }
    .btn-back { 
        background:#667eea; color:white; padding:10px 25px; 
        border-radius:25px; text-decoration:none; 
        font-weight:600; transition:all 0.3s ease; border:none; 
    }
    
    .chat-container {
        display: flex;
        flex-direction: column;
        height: 100%;
        width: 100%;
        max-width: 900px;
        margin: 0 auto;
        background: #f4f7f6;
        box-shadow: 0 10px 40px rgba(0,0,0,0.2);
        flex-grow: 1;
    }
    
    .message-area {
        flex-grow: 1;
        padding: 20px;
        overflow-y: auto;
        display: flex;
        flex-direction: column;
        gap: 15px;
    }
    
    /* Message bubble base style */
    .message-bubble {
        padding: 12px 18px;
        border-radius: 20px;
        max-width: 70%;
        word-wrap: break-word;
        line-height: 1.5;
        font-size: 15px;
    }
    .message-bubble .time {
        display: block;
        font-size: 11px;
        color: rgba(0,0,0,0.4);
        margin-top: 5px;
    }
    
    /* Received messages */
    .message-received {
        background: #ffffff;
        color: #333;
        border-bottom-left-radius: 5px;
        align-self: flex-start;
        box-shadow: 0 1px 3px rgba(0,0,0,0.1);
    }
    .message-received .time {
        text-align: left;
    }

    /* Sent messages */
    .message-sent {
        background: linear-gradient(135deg, #FF6B6B, #4ECDC4);
        color: white;
        border-bottom-right-radius: 5px;
        align-self: flex-end;
    }
    .message-sent .time {
        text-align: right;
        color: rgba(255,255,255,0.7);
    }
    
    /* Send form */
    .message-form {
        display: flex;
        padding: 20px;
        background: #fff;
        border-top: 1px solid #ddd;
        flex-shrink: 0;
    }
    .message-form input[type="text"] {
        flex-grow: 1;
        padding: 12px 15px;
        border: 2px solid #e0e0e0;
        border-radius: 25px;
        font-size: 15px;
        margin-right: 10px;
    }
    .message-form button {
        padding: 12px 25px;
        border-radius: 25px;
        text-decoration: none;
        font-weight: 600;
        background: linear-gradient(135deg, #FF6B6B, #4ECDC4);
        color: white;
        border: none;
        cursor: pointer;
        font-size: 15px;
    }
</style>
</head>
<body>

<nav>
    <div class="logo">🍽 KindBite</div>
    <a href="view_donations.php" class="btn-back">← Back to Donations</a>
</nav>

<div class="chat-container">
    <div class="chat-header">
        Chat with <?php echo htmlspecialchars($receiver_name); ?>
    </div>
    
    <div class="message-area" id="message-area">
        <?php foreach ($messages as $message): ?>
            <?php if ($message['sender_id'] == $user_id): ?>
                <div class="message-bubble message-sent">
                    <?php echo htmlspecialchars($message['body']); ?>
                    <span class="time"><?php echo date('h:i A', strtotime($message['created_at'])); ?></span>
                </div>
            <?php else: ?>
                <div class="message-bubble message-received">
                    <?php echo htmlspecialchars($message['body']); ?>
                    <span class="time"><?php echo date('h:i A', strtotime($message['created_at'])); ?></span>
                </div>
            <?php endif; ?>
        <?php endforeach; ?>
    </div>
    
    <form class="message-form" method="POST" action="">
        <input type="text" name="message_body" placeholder="Type your message..." autocomplete="off">
        <button type="submit">Send</button>
    </form>
</div>

<script>
    const messageArea = document.getElementById('message-area');
    const conversationId = <?php echo $conversation_id; ?>;
    const currentUserId = <?php echo $user_id; ?>;

    // --- 1. Auto-scroll to the bottom ---
    function scrollToBottom() {
        messageArea.scrollTop = messageArea.scrollHeight;
    }
    scrollToBottom(); // Scroll on initial page load

    // --- 2. Auto-refresh messages every 5 seconds ---
    async function fetchNewMessages() {
        try {
            const response = await fetch(`get_messages.php?id=${conversationId}`);
            if (!response.ok) return;
            
            const newHtml = await response.text();
            if (messageArea.innerHTML !== newHtml) {
                messageArea.innerHTML = newHtml;
                scrollToBottom();
            }
        } catch (e) {
            console.error("Error fetching messages:", e);
        }
    }
    
    // Start the auto-refresh loop
    setInterval(fetchNewMessages, 5000); // 5000ms = 5 seconds

</script>
</body>
</html>