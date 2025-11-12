<?php
session_start();
include 'db_connect.php';

$user_id = $_SESSION['user_id'] ?? 0;
if ($user_id === 0) {
    header('Location: login.php');
    exit();
}

// Fetch user details for the header
$stmt_user = $conn->prepare("SELECT username, email FROM users WHERE id = ?");
$stmt_user->bind_param("i", $user_id);
$stmt_user->execute();
$user = $stmt_user->get_result()->fetch_assoc();
$profile_initial = strtoupper(substr($user['username'], 0, 1));

// Fetch all conversations for the current user
// This is a complex query. It joins 3 tables:
// 1. conversations (to find chats)
// 2. users (to get the *other* person's name)
// 3. messages (to get the *last message* and check for unread)
$stmt_convos = $conn->prepare("
    SELECT 
        c.id as conversation_id,
        u.username as other_user_name,
        (SELECT body FROM messages m WHERE m.conversation_id = c.id ORDER BY m.created_at DESC LIMIT 1) as last_message,
        (SELECT created_at FROM messages m WHERE m.conversation_id = c.id ORDER BY m.created_at DESC LIMIT 1) as last_message_time,
        (SELECT COUNT(*) FROM messages m WHERE m.conversation_id = c.id AND m.is_read = 0 AND m.sender_id != ?) as unread_count
    FROM conversations c
    JOIN users u ON u.id = IF(c.user_one_id = ?, c.user_two_id, c.user_one_id)
    WHERE c.user_one_id = ? OR c.user_two_id = ?
    ORDER BY last_message_time DESC
");
$stmt_convos->bind_param("iiii", $user_id, $user_id, $user_id, $user_id);
$stmt_convos->execute();
$conversations = $stmt_convos->get_result();

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Messages | KindBite</title>
<style>
    * { margin:0; padding:0; box-sizing:border-box; }
    body { 
        font-family:'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
        background:linear-gradient(135deg,#667eea 0%,#764ba2 100%); 
        min-height: 100vh;
    }
    nav { 
        background: rgba(255,255,255,0.95); 
        backdrop-filter: blur(10px); 
        box-shadow:0 2px 20px rgba(0,0,0,0.1); 
        padding:20px 40px; 
        display:flex; 
        justify-content:space-between; 
        align-items:center; 
        z-index: 10;
    }
    .logo { 
        font-size:28px; 
        font-weight:800; 
        background:linear-gradient(135deg,#FF6B6B,#4ECDC4); 
        -webkit-background-clip:text; -webkit-text-fill-color:transparent; 
        background-clip:text; 
    }
    .profile-area { position: relative; }
    .profile-icon {
        width: 45px; height: 45px; border-radius: 50%;
        background: linear-gradient(135deg, #FF6B6B, #4ECDC4);
        display: flex; align-items: center; justify-content: center;
        font-size: 22px; color: white; cursor: pointer;
    }
    /* (You can add your profile dropdown CSS/JS here if you like) */

    .container {
        max-width: 900px;
        margin: 40px auto;
        padding: 0 20px;
    }
    .inbox-container {
        background: white;
        border-radius: 20px;
        box-shadow: 0 20px 60px rgba(0,0,0,0.1);
        overflow: hidden;
    }
    .inbox-header {
        padding: 30px;
        border-bottom: 1px solid #eee;
    }
    .inbox-header h1 {
        font-size: 32px;
        color: #333;
    }
    
    .convo-list {
        list-style: none;
    }
    .convo-item {
        display: block;
        text-decoration: none;
        color: #333;
    }
    .convo-item-content {
        display: flex;
        align-items: center;
        padding: 20px 30px;
        border-bottom: 1px solid #eee;
        transition: background-color 0.2s ease;
    }
    .convo-item:hover .convo-item-content {
        background-color: #f8f9fa;
    }
    
    .convo-avatar {
        width: 50px;
        height: 50px;
        border-radius: 50%;
        background: linear-gradient(135deg, #FF6B6B, #4ECDC4);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
        color: white;
        font-weight: 600;
        margin-right: 20px;
        flex-shrink: 0;
    }
    
    .convo-details {
        flex-grow: 1;
        overflow: hidden;
    }
    .convo-details h3 {
        font-size: 18px;
        font-weight: 600;
        margin-bottom: 5px;
    }
    .convo-last-message {
        font-size: 15px;
        color: #666;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    
    .convo-meta {
        flex-shrink: 0;
        text-align: right;
        display: flex;
        flex-direction: column;
        align-items: flex-end;
        gap: 8px;
    }
    .convo-time {
        font-size: 12px;
        color: #999;
    }
    .unread-badge {
        background: #FF6B6B;
        color: white;
        font-size: 12px;
        font-weight: 600;
        padding: 4px 10px;
        border-radius: 20px;
    }
    
    .empty-state {
        padding: 60px 30px;
        text-align: center;
    }
    .empty-state h3 { font-size: 22px; color: #333; margin-bottom: 10px; }
    .empty-state p { font-size: 16px; color: #777; }

</style>
</head>
<body>

<nav>
    <div class="logo">🍽 KindBite</div>
    <div class="profile-area">
        <a href="user_dashboard.php">
            <div class="profile-icon"><?php echo htmlspecialchars($profile_initial); ?></div>
        </a>
    </div>
</nav>

<div class="container">
    <div class="inbox-container">
        <div class="inbox-header">
            <h1>My Messages</h1>
        </div>
        
        <ul class="convo-list">
            <?php if ($conversations->num_rows > 0): ?>
                <?php while($convo = $conversations->fetch_assoc()): ?>
                    <a href="messages.php?id=<?php echo $convo['conversation_id']; ?>" class="convo-item">
                        <div class="convo-item-content">
                            <div class="convo-avatar">
                                <?php echo strtoupper(substr($convo['other_user_name'], 0, 1)); ?>
                            </div>
                            <div class="convo-details">
                                <h3><?php echo htmlspecialchars($convo['other_user_name']); ?></h3>
                                <p class="convo-last-message"><?php echo htmlspecialchars($convo['last_message'] ?? 'No messages yet'); ?></p>
                            </div>
                            <div class="convo-meta">
                                <span class="convo-time">
                                    <?php echo $convo['last_message_time'] ? date('M d, Y', strtotime($convo['last_message_time'])) : ''; ?>
                                </span>
                                <?php if ($convo['unread_count'] > 0): ?>
                                    <span class="unread-badge"><?php echo $convo['unread_count']; ?> New</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </a>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="empty-state">
                    <h3>No Conversations Yet</h3>
                    <p>Start a conversation by messaging a donor from a donation page.</p>
                </div>
            <?php endif; ?>
        </ul>
    </div>
</div>

</body>
</html>