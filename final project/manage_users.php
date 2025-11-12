<?php
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit();
}

$conn = new mysqli('localhost', 'root', '', 'kindbite');

// Handle user actions
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        
        // --- NEW BAN LOGIC ---
        if ($_POST['action'] === 'ban') {
            $user_id = intval($_POST['user_id']);
            // Prevent admin from banning themselves
            if ($user_id != $_SESSION['user_id']) { 
                $conn->query("UPDATE users SET is_banned = 1 WHERE id = $user_id");
                $message = "User has been banned.";
            } else {
                $message = "Error: You cannot ban yourself.";
            }
        
        // --- NEW UNBAN LOGIC ---
        } elseif ($_POST['action'] === 'unban') {
            $user_id = intval($_POST['user_id']);
            $conn->query("UPDATE users SET is_banned = 0 WHERE id = $user_id");
            $message = "User has been unbanned.";

        // --- Existing Edit/Delete Logic ---
        } elseif ($_POST['action'] === 'delete') {
            $user_id = intval($_POST['user_id']);
            if ($user_id != $_SESSION['user_id']) {
                $conn->query("DELETE FROM users WHERE id = $user_id");
                // We should also delete their messages, ratings, etc. (cascading delete)
                // For now, this is simple delete.
                $message = "User deleted successfully!";
            } else {
                $message = "Error: You cannot delete yourself.";
            }
        } elseif ($_POST['action'] === 'edit') {
            $user_id = intval($_POST['user_id']);
            $username = $conn->real_escape_string($_POST['username']);
            $email = $conn->real_escape_string($_POST['email']);
            $phone = $conn->real_escape_string($_POST['phone']);
            
            $conn->query("UPDATE users SET username='$username', email='$email', phone='$phone' WHERE id=$user_id");
            $message = "User updated successfully!";
        }
    }
}

// Fetch all users
$users_result = $conn->query("SELECT * FROM users ORDER BY created_at DESC");
$total_users = $users_result->num_rows;

// Pagination
$per_page = 10;
$current_page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$offset = ($current_page - 1) * $per_page;
$total_pages = ceil($total_users / $per_page);

// MODIFIED QUERY: Select the new is_banned column
$users = $conn->query("SELECT id, username, email, phone, created_at, is_banned FROM users ORDER BY created_at DESC LIMIT $offset, $per_page");
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manage Users | KindBite Admin</title>
<style>
* { margin:0; padding:0; box-sizing:border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
body { display:flex; min-height:100vh; background: linear-gradient(135deg,#FFDEE9,#B5FFFC); color:#333; }

/* Sidebar */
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

/* Main content */
.main-content { flex:1; padding:30px; display:flex; flex-direction:column; gap:30px; }

/* Header */
.header { display:flex; justify-content: space-between; align-items:center; margin-bottom:30px; background: rgba(255,255,255,0.8); padding:20px; border-radius:12px; box-shadow:0 4px 20px rgba(0,0,0,0.1); }
.header h1 { font-size:2rem; background: linear-gradient(135deg,#FF6B6B,#4ECDC4); -webkit-background-clip:text; -webkit-text-fill-color:transparent; }

/* Message */
.message { padding:15px; margin-bottom:20px; background:#c8e6c9; color:#2e7d32; border-radius:8px; border-left:4px solid #2e7d32; }

/* Table container */
.table-container { background:rgba(255,255,255,0.85); padding:20px; border-radius:20px; box-shadow:0 10px 30px rgba(0,0,0,0.1); overflow-x:auto; }
table { width:100%; border-collapse:collapse; }
thead { background:#fffdf5; border-bottom:2px solid #FF6B6B; }
th { padding:15px; text-align:left; color:#8b4513; font-weight:600; }
td { padding:15px; border-bottom:1px solid #f0f0f0; }
tbody tr:hover { background:#fffdf5; }
.btn-group { display:flex; gap:10px; flex-wrap:wrap; }
.btn { padding:8px 15px; border:none; border-radius:6px; cursor:pointer; font-size:0.9rem; font-weight:600; transition:0.3s; }
.btn-edit { background:#2196F3; color:white; }
.btn-edit:hover { background:#1976D2; }
.btn-delete { background:#f44336; color:white; }
.btn-delete:hover { background:#d32f2f; }

/* --- NEW BUTTON STYLES --- */
.btn-ban { background:#e65100; color:white; }
.btn-ban:hover { background:#d84315; }
.btn-unban { background:#2e7d32; color:white; }
.btn-unban:hover { background:#1b5e20; }
.status-banned { color:#d32f2f; font-weight:600; }
.status-active { color:#2e7d32; }
/* --- END NEW --- */

/* Modal */
.modal { display:none; position:fixed; z-index:2000; left:0; top:0; width:100%; height:100%; background:rgba(0,0,0,0.5); }
.modal-content { background:white; margin:10% auto; padding:30px; border-radius:15px; width:90%; max-width:500px; box-shadow:0 10px 40px rgba(0,0,0,0.3); }
.modal-header { margin-bottom:20px; border-bottom:2px solid #FF6B6B; padding-bottom:15px; }
.modal-header h2 { color:#333; }
.form-group { margin-bottom:15px; }
.form-group label { display:block; margin-bottom:8px; font-weight:600; }
.form-group input { width:100%; padding:10px; border:1px solid #ddd; border-radius:6px; }
.form-group input:focus { outline:none; border-color:#FF6B6B; box-shadow:0 0 5px rgba(255,107,107,0.3); }
.btn-submit { background:#FF6B6B; color:white; width:100%; padding:12px; border:none; border-radius:6px; font-weight:600; cursor:pointer; }
.btn-submit:hover { background:#e04e4e; }
.btn-close { background:#999; color:white; padding:10px 20px; border:none; border-radius:6px; cursor:pointer; margin-top:15px; float:right; }

/* Pagination */
.pagination { margin-top:30px; display:flex; justify-content:center; gap:10px; flex-wrap:wrap; }
.pagination a, .pagination span { padding:10px 15px; border:1px solid #FF6B6B; border-radius:6px; color:#333; text-decoration:none; transition:0.3s; }
.pagination a:hover { background:#FF6B6B; color:white; }
.pagination .current { background:#FF6B6B; color:white; }

@media(max-width:768px){
    body { flex-direction:column; }
    .sidebar{width:auto; margin:10px;}
    .main-content{margin:10px; padding:15px;}
    .btn-group{flex-direction:column;}
}
</style>
</head>
<body>

<aside class="sidebar">
    <div class="logo">KindBite Admin</div>
    <ul class="nav-menu">
        <li><a href="admin_dashboard.php">📊 Dashboard</a></li>
        <li><a href="manage_users.php" class="active">👥 Manage Users</a></li>
        <li><a href="manage_donations.php">🍔 Manage Donations</a></li>
        <li><a href="manage_requests.php">📋 Manage Requests</a></li>
        <li><a href="manage_messages.php">💬 Manage Messages</a></li>
        <li><a href="admin_actions.php">⚙️ Activity Logs</a></li>
        <li><a href="admin_reports.php">📈 Reports</a></li>
    </ul>
</aside>

<div class="main-content">
    <div class="header">
        <h1>Manage Users</h1>
    </div>

    <?php if ($message): ?>
        <div class="message"><?php echo $message; ?></div>
    <?php endif; ?>

    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Username</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Status</th> <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($user = $users->fetch_assoc()): ?>
                <tr>
                    <td><?php echo $user['id']; ?></td>
                    <td><?php echo htmlspecialchars($user['username']); ?></td>
                    <td><?php echo htmlspecialchars($user['email']); ?></td>
                    <td><?php echo htmlspecialchars($user['phone']); ?></td>
                    <td>
                        <?php if ($user['is_banned']): ?>
                            <span class="status-banned">Banned</span>
                        <?php else: ?>
                            <span class="status-active">Active</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div class="btn-group">
                            <button class="btn btn-edit" onclick="openEditModal(<?php echo $user['id']; ?>,'<?php echo htmlspecialchars($user['username']); ?>','<?php echo htmlspecialchars($user['email']); ?>','<?php echo htmlspecialchars($user['phone']); ?>')">Edit</button>
                            
                            <?php if ($user['is_banned']): ?>
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="action" value="unban">
                                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                    <button type="submit" class="btn btn-unban">Unban</button>
                                </form>
                            <?php else: ?>
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="action" value="ban">
                                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                    <button type="submit" class="btn btn-ban">Ban</button>
                                </form>
                            <?php endif; ?>
                            
                            <form method="POST" style="display:inline;" onsubmit="return confirm('Are you sure? This is permanent.');">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                <button type="submit" class="btn btn-delete">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>

        <div class="pagination">
            <?php if ($current_page > 1): ?><a href="?page=<?php echo $current_page-1; ?>">← Previous</a><?php endif; ?>
            <?php for ($i=1;$i<=$total_pages;$i++): ?>
                <?php if($i==$current_page): ?><span class="current"><?php echo $i;?></span>
                <?php else: ?><a href="?page=<?php echo $i;?>"><?php echo $i;?></a><?php endif; ?>
            <?php endfor; ?>
            <?php if($current_page<$total_pages): ?><a href="?page=<?php echo $current_page+1; ?>">Next →</a><?php endif; ?>
        </div>
    </div>
</div>

<div id="editModal" class="modal">
    <div class="modal-content">
        <div class="modal-header"><h2>Edit User</h2></div>
        <form method="POST">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="user_id" id="edit_user_id">
            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" id="edit_username" required>
            </div>
            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" id="edit_email" required>
            </div>
            <div class="form-group">
                <label>Phone</label>
                <input type="tel" name="phone" id="edit_phone" required>
            </div>
            <button type="submit" class="btn-submit">Update User</button>
            <button type="button" class="btn-close" onclick="closeEditModal()">Close</button>
        </form>
    </div>
</div>

<script>
function openEditModal(id, username, email, phone){
    document.getElementById('edit_user_id').value=id;
    document.getElementById('edit_username').value=username;
    document.getElementById('edit_email').value=email;
    document.getElementById('edit_phone').value=phone;
    document.getElementById('editModal').style.display='block';
}
function closeEditModal(){ document.getElementById('editModal').style.display='none'; }
window.onclick = function(event){ if(event.target==document.getElementById('editModal')) closeEditModal(); }
</script>

</body>
</html>