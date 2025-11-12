<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit();
}
$conn = new mysqli('localhost', 'root', '', 'kindbite');

// Handle Delete Action
$message = '';
if (isset($_POST['action']) && $_POST['action'] === 'delete') {
    $convo_id = intval($_POST['convo_id']);
    
    // Use a transaction to delete from both tables
    $conn->begin_transaction();
    try {
        // 1. Delete all messages in the conversation
        $stmt_del_msg = $conn->prepare("DELETE FROM messages WHERE conversation_id = ?");
        $stmt_del_msg->bind_param("i", $convo_id);
        $stmt_del_msg->execute();
        
        // 2. Delete the conversation itself
        $stmt_del_convo = $conn->prepare("DELETE FROM conversations WHERE id = ?");
        $stmt_del_convo->bind_param("i", $convo_id);
        $stmt_del_convo->execute();
        
        $conn->commit();
        $message = "Conversation (ID: $convo_id) and all its messages have been deleted.";
    } catch (Exception $e) {
        $conn->rollback();
        $message = "Error deleting conversation: " . $e->getMessage();
    }
}

// Fetch all conversations with user details and last message
$conversations = $conn->query("
    SELECT 
        c.id, 
        u1.username as user_one_name, 
        u2.username as user_two_name,
        (SELECT COUNT(*) FROM messages m WHERE m.conversation_id = c.id) as total_messages,
        (SELECT body FROM messages m WHERE m.conversation_id = c.id ORDER BY m.created_at DESC LIMIT 1) as last_message,
        (SELECT created_at FROM messages m WHERE m.conversation_id = c.id ORDER BY m.created_at DESC LIMIT 1) as last_message_time
    FROM conversations c
    JOIN users u1 ON c.user_one_id = u1.id
    JOIN users u2 ON c.user_two_id = u2.id
    ORDER BY last_message_time DESC
");

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manage Messages | KindBite Admin</title>
<style>
/* (Using your standard admin panel CSS) */
* { margin:0; padding:0; box-sizing:border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
body { display:flex; min-height:100vh; background: linear-gradient(135deg,#FFDEE9,#B5FFFC); }
.sidebar {
    width: 220px;
    background: linear-gradient(180deg,#FFDEE9,#B5FFFC);
    padding:20px;
    display:flex;
    flex-direction:column;
    border-radius:15px;
    margin:20px;
    flex-shrink:0;
    box-shadow:0 8px 20px rgba(0,0,0,0.1);
}
.sidebar .logo { font-size:1.5rem; font-weight:700; text-align:center; margin-bottom:30px; color:#333; }
.nav-menu { list-style:none; }
.nav-menu li { margin:12px 0; }
.nav-menu a { color:#333; text-decoration:none; display:block; padding:10px 15px; border-radius:12px; transition:0.3s; }
.nav-menu a:hover, .nav-menu a.active { background: rgba(255,255,255,0.5); }
.main-content { flex:1; padding:30px; display:flex; flex-direction:column; gap:30px; }
.header { display:flex; justify-content: space-between; align-items:center; margin-bottom:30px; background: rgba(255,255,255,0.8); padding:20px; border-radius:12px; box-shadow:0 4px 20px rgba(0,0,0,0.1); }
.header h1 { font-size:2rem; background: linear-gradient(135deg,#FF6B6B,#4ECDC4); -webkit-background-clip:text; -webkit-text-fill-color:transparent; }
.message { padding:15px; margin-bottom:20px; background:#c8e6c9; color:#2e7d32; border-radius:8px; border-left:4px solid #2e7d32; }
.table-container { background:rgba(255,255,255,0.85); padding:20px; border-radius:20px; box-shadow:0 10px 30px rgba(0,0,0,0.1); overflow-x:auto; }
table { width:100%; border-collapse:collapse; }
thead { background:#fffdf5; border-bottom:2px solid #FF6B6B; }
th { padding:15px; text-align:left; color:#8b4513; font-weight:600; }
td { padding:15px; border-bottom:1px solid #f0f0f0; }
tbody tr:hover { background:#fffdf5; }
.btn-group { display:flex; gap:10px; flex-wrap:wrap; }
.btn { padding:8px 15px; border:none; border-radius:6px; cursor:pointer; font-size:0.9rem; font-weight:600; transition:0.3s; text-decoration: none; display: inline-block; }
.btn-view { background:#2196F3; color:white; }
.btn-view:hover { background:#1976D2; }
.btn-delete { background:#f44336; color:white; }
.btn-delete:hover { background:#d32f2f; }
</style>
</head>
<body>

<aside class="sidebar">
    <div class="logo">KindBite Admin</div>
    <ul class="nav-menu">
        <li><a href="admin_dashboard.php">📊 Dashboard</a></li>
        <li><a href="manage_users.php">👥 Manage Users</a></li>
        <li><a href="manage_donations.php">🍔 Manage Donations</a></li>
        <li><a href="manage_requests.php">📋 Manage Requests</a></li>
        <li><a href="manage_messages.php" class="active">💬 Manage Messages</a></li> <li><a href="admin_actions.php">⚙️ Activity Logs</a></li>
        <li><a href="admin_reports.php">📈 Reports</a></li>
    </ul>
</aside>

<div class="main-content">
    <div class="header">
        <h1>Manage Messages</h1>
    </div>

    <?php if ($message): ?>
        <div class="message"><?php echo $message; ?></div>
    <?php endif; ?>

    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Participants</th>
                    <th>Total Msgs</th>
                    <th>Last Message</th>
                    <th>Date</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($convo = $conversations->fetch_assoc()): ?>
                <tr>
                    <td><?php echo $convo['id']; ?></td>
                    <td><strong><?php echo htmlspecialchars($convo['user_one_name']); ?></strong> ↔ <strong><?php echo htmlspecialchars($convo['user_two_name']); ?></strong></td>
                    <td><?php echo $convo['total_messages']; ?></td>
                    <td style="max-width: 300px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;"><?php echo htmlspecialchars($convo['last_message'] ?? 'N/A'); ?></td>
                    <td><?php echo $convo['last_message_time'] ? date('M d, Y H:i', strtotime($convo['last_message_time'])) : 'N/A'; ?></td>
                    <td>
                        <div class="btn-group">
                            <a href="view_conversation.php?id=<?php echo $convo['id']; ?>" class="btn btn-view" target="_blank">View</a>
                            <form method="POST" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this entire conversation?');">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="convo_id" value="<?php echo $convo['id']; ?>">
                                <button type="submit" class="btn btn-delete">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

</body>
</html>