<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit();
}
$conn = new mysqli('localhost', 'root', '', 'kindbite');

// Handle request actions
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'delete') {
            $request_id = intval($_POST['request_id']);
            $conn->query("DELETE FROM requests WHERE id = $request_id");
            $message = "Request deleted successfully!";
        } elseif ($_POST['action'] === 'update_status') {
            $request_id = intval($_POST['request_id']);
            $status = $conn->real_escape_string($_POST['status']);
            $conn->query("UPDATE requests SET status='$status', updated_at=NOW() WHERE id=$request_id");
            $message = "Request status updated!";
        }
    }
}

// Pagination
$per_page = 10;
$current_page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$offset = ($current_page - 1) * $per_page;

// Fetch total requests
$total_requests = $conn->query("SELECT COUNT(*) AS total FROM requests")->fetch_assoc()['total'];
$total_pages = ceil($total_requests / $per_page);

// Fetch requests with user info
$requests = $conn->query("
    SELECT r.*, u.username, u.email
    FROM requests r
    JOIN users u ON r.requester_id = u.id
    ORDER BY r.created_at DESC
    LIMIT $offset, $per_page
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manage Requests | KindBite Admin</title>
<style>
*{margin:0;padding:0;box-sizing:border-box;font-family:'Segoe UI',sans-serif;}
body{display:flex;min-height:100vh;background:linear-gradient(135deg,#FFDEE9,#B5FFFC);}
.sidebar{
    width:220px;
    background:linear-gradient(180deg,#FFDEE9,#B5FFFC);
    padding:20px;
    flex-shrink:0;
    border-radius:15px;
    margin:20px;
    box-shadow:0 8px 20px rgba(0,0,0,0.1);
}
.sidebar .logo{
    text-align:center;
    font-weight:700;
    font-size:1.5rem;
    margin-bottom:30px;
    color:#333;
}
.nav-menu{list-style:none;}
.nav-menu li{margin:12px 0;}
.nav-menu a{
    display:block;
    text-decoration:none;
    padding:10px 15px;
    border-radius:12px;
    transition:0.3s;
    color:#333;
}
.nav-menu a:hover,.nav-menu a.active{background:rgba(255,255,255,0.5);}

/* Main Content */
.main-content{flex:1;padding:30px;display:flex;flex-direction:column;gap:20px;}
.header{display:flex;justify-content:space-between;align-items:center;background:rgba(255,255,255,0.8);padding:20px;border-radius:12px;box-shadow:0 4px 20px rgba(0,0,0,0.1);}
.header h1{font-size:2rem;background:linear-gradient(135deg,#FF6B6B,#4ECDC4);-webkit-background-clip:text;-webkit-text-fill-color:transparent;}
.message{background:#c8e6c9;color:#2e7d32;padding:15px;border-radius:8px;border-left:4px solid #2e7d32;}
.table-container{background:white;padding:20px;border-radius:15px;box-shadow:0 10px 30px rgba(0,0,0,0.1);overflow-x:auto;}
table{width:100%;border-collapse:collapse;}
th,td{padding:12px 15px;text-align:left;border-bottom:1px solid #eee;}
thead{background:#FFFAF0;}
tbody tr:hover{background:#f9f9f9;}
.btn{padding:8px 12px;border:none;border-radius:6px;cursor:pointer;font-weight:600;font-size:0.85rem;transition:0.3s;}
.btn-view{background:linear-gradient(135deg,#FF6B6B,#4ECDC4);color:white;}
.btn-view:hover{opacity:0.9;}
.btn-delete{background:#f44336;color:white;}
.btn-delete:hover{opacity:0.9;}
.badge{padding:5px 12px;border-radius:20px;font-size:0.75rem;font-weight:600;text-transform:capitalize;}
.badge-pending{background:#fff9c4;color:#f57f17;}
.badge-approved{background:#c8e6c9;color:#2e7d32;}
.badge-fulfilled{background:#bbdefb;color:#1565c0;}
.badge-rejected{background:#ffccbc;color:#d84315;}
.badge-cancelled{background:#f8bbd0;color:#c2185b;}
.pagination{margin-top:20px;display:flex;justify-content:center;gap:10px;flex-wrap:wrap;}
.pagination a,.pagination span{padding:8px 12px;border:1px solid #ccc;border-radius:6px;color:#333;text-decoration:none;transition:0.3s;}
.pagination a:hover{background:#ddd;}
.pagination .current{background:#FF6B6B;color:white;border:none;}

/* Modal */
.modal{display:none;position:fixed;z-index:2000;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.5);}
.modal-content{background:white;margin:5% auto;padding:25px;border-radius:15px;width:90%;max-width:600px;max-height:80vh;overflow-y:auto;box-shadow:0 10px 40px rgba(0,0,0,0.3);}
.modal-header{margin-bottom:15px;border-bottom:2px solid #FF6B6B;padding-bottom:10px;}
.modal-header h2{color:#333;}
.detail-row{margin-bottom:10px;display:flex;justify-content:space-between;}
.detail-label{font-weight:600;color:#555;}
.detail-value{color:#333;word-break:break-word;}
.form-group{margin-bottom:15px;}
.form-group label{display:block;margin-bottom:5px;color:#333;font-weight:600;}
.form-group select{width:100%;padding:10px;border:1px solid #ddd;border-radius:6px;font-family:'Segoe UI',sans-serif;}
.btn-submit{background:linear-gradient(135deg,#FF6B6B,#4ECDC4);color:white;width:100%;padding:12px;border:none;border-radius:6px;font-weight:600;cursor:pointer;margin-top:15px;}
.btn-close{background:#FF6B6B;color:white;padding:10px 20px;border:none;border-radius:6px;cursor:pointer;float:right;margin-top:10px;}
@media(max-width:768px){.sidebar{width:auto;margin:10px;}.main-content{margin:10px;padding:15px;}}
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
    <li><a href="manage_messages.php">💬 Manage Messages</a></li> <li><a href="admin_actions.php">⚙️ Activity Logs</a></li>
    <li><a href="admin_reports.php">📈 Reports</a></li>
</ul>
</aside>

<div class="main-content">
    <div class="header"><h1>Manage Requests</h1></div>
    <?php if($message): ?><div class="message"><?php echo $message;?></div><?php endif; ?>
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Requester</th>
                    <th>Food Type</th>
                    <th>Quantity</th>
                    <th>Urgency</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php while($request=$requests->fetch_assoc()): ?>
                <tr>
                    <td><?php echo $request['id'];?></td>
                    <td><strong><?php echo htmlspecialchars($request['username']);?></strong><br><small><?php echo htmlspecialchars($request['email']);?></small></td>
                    <td><?php echo htmlspecialchars($request['food_type']);?></td>
                    <td><?php echo htmlspecialchars($request['quantity']);?></td>
                    <td><span class="badge badge-<?php echo strtolower($request['urgency']);?>"><?php echo $request['urgency'];?></span></td>
                    <td><span class="badge badge-<?php echo $request['status'];?>"><?php echo ucfirst($request['status']);?></span></td>
                    <td>
                        <button class="btn btn-view" onclick='viewRequest(<?php echo htmlspecialchars(json_encode($request));?>)'>View</button>
                        <form method="POST" style="display:inline;" onsubmit="return confirm('Are you sure?');">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="request_id" value="<?php echo $request['id'];?>">
                            <button type="submit" class="btn btn-delete">Delete</button>
                        </form>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
        <div class="pagination">
            <?php if($current_page>1): ?><a href="?page=<?php echo $current_page-1;?>">← Previous</a><?php endif;?>
            <?php for($i=1;$i<=$total_pages;$i++): ?>
                <?php if($i==$current_page): ?><span class="current"><?php echo $i;?></span>
                <?php else: ?><a href="?page=<?php echo $i;?>"><?php echo $i;?></a><?php endif;?>
            <?php endfor;?>
            <?php if($current_page<$total_pages): ?><a href="?page=<?php echo $current_page+1;?>">Next →</a><?php endif;?>
        </div>
    </div>
</div>

<div id="viewModal" class="modal">
    <div class="modal-content">
        <div class="modal-header"><h2>Request Details</h2></div>
        <div id="requestDetails"></div>
        <form method="POST">
            <div class="form-group">
                <label>Update Status</label>
                <select name="status" id="statusSelect" required>
                    <option value="pending">Pending</option>
                    <option value="rejected">Rejected</option>
                    <option value="cancelled">Cancelled</option>
                </select>
            </div>
            <input type="hidden" name="action" value="update_status">
            <input type="hidden" name="request_id" id="requestId">
            <button type="submit" class="btn-submit">Update Status</button>
            <button type="button" class="btn-close" onclick="closeModal()">Close</button>
        </form>
    </div>
</div>

<script>
function viewRequest(request){
    document.getElementById('requestId').value=request.id;
    document.getElementById('statusSelect').value=request.status;
    let details='';
    for(const key in request){
        if(['id','username','email','food_type','quantity','urgency','reason','delivery_location','notes','status','created_at'].includes(key)){
            details+=`<div class="detail-row"><span class="detail-label">${key.replace('_',' ')}:</span><span class="detail-value">${request[key] || 'N/A'}</span></div>`;
        }
    }
    document.getElementById('requestDetails').innerHTML=details;
    document.getElementById('viewModal').style.display='block';
}
function closeModal(){document.getElementById('viewModal').style.display='none';}
window.onclick=function(e){if(e.target===document.getElementById('viewModal')) closeModal();}
</script>

</body>
</html>
