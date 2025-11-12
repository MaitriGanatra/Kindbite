<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit();
}

$conn = new mysqli('localhost', 'root', '', 'kindbite');

// Handle donation actions
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'delete') {
            $donation_id = intval($_POST['donation_id']);
            $conn->query("DELETE FROM donations WHERE id = $donation_id");
            $message = "Donation deleted successfully!";
        } elseif ($_POST['action'] === 'update_status') {
            $donation_id = intval($_POST['donation_id']);
            $status = $conn->real_escape_string($_POST['status']);
            $conn->query("UPDATE donations SET status='$status', updated_at=NOW() WHERE id=$donation_id");
            $message = "Donation status updated!";
        }
    }
}

// Fetch all donations with donor info
$donations_result = $conn->query("
    SELECT d.*, u.username, u.email 
    FROM donations d 
    JOIN users u ON d.donor_id = u.id 
    ORDER BY d.created_at DESC
");
$total_donations = $donations_result->num_rows;

// Pagination
$per_page = 10;
$current_page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$offset = ($current_page - 1) * $per_page;
$total_pages = ceil($total_donations / $per_page);

$donations = $conn->query("
    SELECT d.*, u.username, u.email 
    FROM donations d 
    JOIN users u ON d.donor_id = u.id 
    ORDER BY d.created_at DESC 
    LIMIT $offset, $per_page
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manage Donations - KindBite Admin</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
<style>
/* ===== Admin Dashboard Theme ===== */
*{margin:0;padding:0;box-sizing:border-box;font-family:'Poppins',sans-serif;}
body{background:linear-gradient(135deg,#FFDEE9,#B5FFFC);min-height:100vh;display:flex;}
.sidebar{
    width:220px;
    background:linear-gradient(180deg,#FFDEE9,#B5FFFC);
    padding:20px;
    display:flex;
    flex-direction:column;
    border-radius:15px;
    margin:20px;
    flex-shrink:0;
    box-shadow:0 8px 20px rgba(0,0,0,0.1);
}
.sidebar .logo{font-size:1.5rem;font-weight:700;text-align:center;margin-bottom:30px;color:#333;}
.nav-menu{list-style:none;}
.nav-menu li{margin:12px 0;}
.nav-menu a{
    color:#333;
    text-decoration:none;
    display:block;
    padding:10px 15px;
    border-radius:12px;
    transition:0.3s;
}
.nav-menu a:hover,.nav-menu a.active{background: rgba(255,255,255,0.5);}

/* Main content */
.main-content{flex:1;padding:30px;display:flex;flex-direction:column;gap:30px;}
.header{display:flex;justify-content: space-between;align-items:center;margin-bottom:30px;background: rgba(255,255,255,0.8);padding:20px;border-radius:12px;box-shadow:0 4px 20px rgba(0,0,0,0.1);}
.header h1{font-size:2rem;background: linear-gradient(135deg, #FF6B6B, #4ECDC4);-webkit-background-clip:text;-webkit-text-fill-color:transparent;}
.message{padding:15px;background:#c8e6c9;color:#2e7d32;border-radius:8px;border-left:4px solid #2e7d32;}

/* Table */
.table-container{background:white;padding:20px;border-radius:20px;box-shadow:0 10px 30px rgba(0,0,0,0.1);overflow-x:auto;}
table{width:100%;border-collapse:collapse;}
thead{background:#FFDEE9;}
th,td{padding:12px;text-align:left;color:#333;}
tbody tr:hover{background:#f8f8f8;}
.btn-group{display:flex;gap:10px;}
.btn{padding:8px 12px;border:none;border-radius:6px;cursor:pointer;font-size:0.85rem;font-weight:600;transition:0.3s;}
.btn-view{background:#FF6B6B;color:white;}
.btn-view:hover{background:#ff4757;}
.btn-delete{background:#d32f2f;color:white;}
.btn-delete:hover{background:#b71c1c;}
.badge{padding:5px 12px;border-radius:20px;font-size:0.75rem;font-weight:600;text-transform:capitalize;}
.badge-active{background:#c8e6c9;color:#2e7d32;}
.badge-claimed{background:#fff9c4;color:#f57f17;}
.badge-completed{background:#bbdefb;color:#1565c0;}
.badge-cancelled{background:#ffccbc;color:#d84315;}

/* Modal */
.modal{display:none;position:fixed;z-index:2000;left:0;top:0;width:100%;height:100%;background:rgba(0,0,0,0.5);}
.modal-content{background:white;margin:5% auto;padding:30px;border-radius:12px;width:90%;max-width:600px;max-height:80vh;overflow-y:auto;box-shadow:0 10px 40px rgba(0,0,0,0.3);}
.modal-header{margin-bottom:20px;border-bottom:2px solid #FF6B6B;padding-bottom:15px;}
.modal-header h2{color:#333;}
.detail-row{margin-bottom:15px;display:flex;justify-content:space-between;padding:10px 0;border-bottom:1px solid #f0f0f0;}
.detail-label{font-weight:600;color:#333;}
.detail-value{color:#555;}
.form-group{margin-bottom:15px;}
.form-group label{display:block;margin-bottom:8px;color:#333;font-weight:600;}
.form-group select{width:100%;padding:10px;border:1px solid #ddd;border-radius:6px;}
.btn-submit{background:#FF6B6B;color:white;width:100%;padding:12px;border:none;border-radius:6px;font-weight:600;cursor:pointer;margin-top:20px;transition:0.3s;}
.btn-submit:hover{background:#ff4757;}
.btn-close{background:#999;color:white;padding:10px 20px;border:none;border-radius:6px;cursor:pointer;margin-top:15px;float:right;}

/* Pagination */
.pagination{margin-top:30px;display:flex;justify-content:center;gap:10px;flex-wrap:wrap;}
.pagination a,.pagination span{padding:10px 15px;border:1px solid #FF6B6B;border-radius:6px;color:#333;text-decoration:none;transition:0.3s;}
.pagination a:hover{background:#FF6B6B;color:white;}
.pagination .current{background:#FF6B6B;color:white;}

@media(max-width:768px){
    .sidebar{width:auto;margin:10px;}
    .main-content{margin:10px;padding:15px;}
    .btn-group{flex-direction:column;}
    .detail-row{flex-direction:column;}
}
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
    <div class="header">
        <h1>Manage Donations</h1>
    </div>
    <?php if($message): ?><div class="message"><?php echo $message;?></div><?php endif; ?>
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Food Name</th>
                    <th>Donor</th>
                    <th>Quantity</th>
                    <th>Type</th>
                    <th>Expiry</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php while($donation = $donations->fetch_assoc()): ?>
                <tr>
                    <td><?php echo $donation['id'];?></td>
                    <td><?php echo htmlspecialchars($donation['food_name']);?></td>
                    <td><strong><?php echo htmlspecialchars($donation['username']);?></strong><br><small><?php echo htmlspecialchars($donation['email']);?></small></td>
                    <td><?php echo htmlspecialchars($donation['quantity']);?></td>
                    <td><?php echo htmlspecialchars($donation['food_type']);?></td>
                    <td><?php echo date('M d, Y', strtotime($donation['expiry_date']));?></td>
                    <td><span class="badge badge-<?php echo $donation['status'];?>"><?php echo ucfirst($donation['status']);?></span></td>
                    <td>
                        <div class="btn-group">
                            <button class="btn btn-view" onclick='viewDonation(<?php echo htmlspecialchars(json_encode($donation));?>)'>View</button>
                            <form method="POST" style="display:inline;" onsubmit="return confirm('Are you sure?');">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="donation_id" value="<?php echo $donation['id'];?>">
                                <button type="submit" class="btn btn-delete">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endwhile;?>
            </tbody>
        </table>
        <div class="pagination">
            <?php if($current_page>1):?><a href="?page=<?php echo $current_page-1;?>">← Previous</a><?php endif;?>
            <?php for($i=1;$i<=$total_pages;$i++):?>
                <?php if($i==$current_page):?><span class="current"><?php echo $i;?></span>
                <?php else:?><a href="?page=<?php echo $i;?>"><?php echo $i;?></a><?php endif;?>
            <?php endfor;?>
            <?php if($current_page<$total_pages):?><a href="?page=<?php echo $current_page+1;?>">Next →</a><?php endif;?>
        </div>
    </div>
</div>

<!-- Modal -->
<div id="viewModal" class="modal">
    <div class="modal-content">
        <div class="modal-header"><h2>Donation Details</h2></div>
        <div id="donationDetails"></div>
        <form method="POST">
            <div class="form-group">
                <label>Update Status</label>
                <select name="status" id="statusSelect" required>
                    <option value="active">Active</option>
                    <option value="claimed">Claimed</option>
                    <option value="completed">Completed</option>
                    <option value="cancelled">Cancelled</option>
                </select>
            </div>
            <input type="hidden" name="action" value="update_status">
            <input type="hidden" name="donation_id" id="donationId">
            <button type="submit" class="btn-submit">Update Status</button>
            <button type="button" class="btn-close" onclick="closeModal()">Close</button>
        </form>
    </div>
</div>

<script>
function viewDonation(donation){
    document.getElementById('donationId').value=donation.id;
    document.getElementById('statusSelect').value=donation.status;
    let details='';
    for(const key in donation){
        if(['id','food_name','username','email','quantity','food_type','expiry_date','description','status','pickup_location','contact'].includes(key)){
            details+=`<div class="detail-row"><span class="detail-label">${key.replace('_',' ')}:</span><span class="detail-value">${donation[key] || 'N/A'}</span></div>`;
        }
    }
    document.getElementById('donationDetails').innerHTML=details;
    document.getElementById('viewModal').style.display='block';
}
function closeModal(){document.getElementById('viewModal').style.display='none';}
window.onclick=function(e){if(e.target===document.getElementById('viewModal')) closeModal();}
</script>

</body>
</html>
