<?php
session_start();
include 'db_connect.php';

$user_id = $_SESSION['user_id'] ?? 0;
if ($user_id === 0) {
    header('Location: login.php');
    exit();
}

// Fetch user details
$stmt = $conn->prepare("SELECT username, email FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

// --- MODIFIED SQL QUERY ---
// We now LEFT JOIN the ratings table to see if a rating already exists
// We select r.donor_id (to know who to rate) and rt.id (to see if it's rated)
$stmt = $conn->prepare("SELECT r.*, u.username as donor_name, u.phone as donor_phone, rt.id as rating_id
                        FROM requests r 
                        LEFT JOIN users u ON r.donor_id = u.id 
                        LEFT JOIN ratings rt ON r.id = rt.request_id
                        WHERE r.requester_id = ? 
                        ORDER BY r.created_at DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$requests = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Request Tracker | KindBite</title>
<style>
/* ===================== FULL ORIGINAL THEME CSS ===================== */
* { margin:0; padding:0; box-sizing:border-box; }
body { font-family:'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background:linear-gradient(135deg,#667eea 0%,#764ba2 100%); min-height:100vh; }
nav { background: rgba(255,255,255,0.95); backdrop-filter: blur(10px); box-shadow:0 2px 20px rgba(0,0,0,0.1); padding:20px 40px; display:flex; justify-content:space-between; align-items:center; }
.logo { font-size:28px; font-weight:800; background:linear-gradient(135deg,#FF6B6B,#4ECDC4); -webkit-background-clip:text; -webkit-text-fill-color:transparent; background-clip:text; }
.user-info { display:flex; align-items:center; gap:20px; }
.user-name { font-weight:600; color:#333; }
.btn { padding:10px 25px; border-radius:25px; text-decoration:none; font-weight:600; transition:all 0.3s ease; cursor:pointer; border:none; }
.btn-logout { background:linear-gradient(135deg,#FF6B6B,#4ECDC4); color:white; box-shadow:0 4px 15px rgba(255,107,107,0.3); }
.btn-logout:hover { transform:translateY(-2px); box-shadow:0 6px 25px rgba(255,107,107,0.4); }
.btn-back { background:#667eea; color:white; margin-bottom:30px; display:inline-block; }
.btn-back:hover { background:#5568d3; transform:translateY(-2px); }
.container { max-width:1200px; margin:40px auto; padding:0 40px; }
.page-header { background:white; border-radius:20px; padding:40px; margin-bottom:30px; box-shadow:0 20px 60px rgba(0,0,0,0.1); animation:fadeInUp 0.6s ease; }
.page-header h1 { font-size:42px; background:linear-gradient(135deg,#FF6B6B,#4ECDC4); -webkit-background-clip:text; -webkit-text-fill-color:transparent; margin-bottom:10px; }
.page-header p { font-size:16px; color:#666; }
.requests-grid { display:grid; gap:25px; }
.request-card { background:white; border-radius:20px; padding:30px; box-shadow:0 10px 30px rgba(0,0,0,0.1); transition:all 0.3s ease; animation:fadeInUp 0.6s ease; border-left:5px solid transparent; }
.request-card:hover { transform:translateY(-5px); box-shadow:0 15px 45px rgba(0,0,0,0.15); }
.request-card.pending { border-left-color:#FFA500; }
.request-card.rejected, .request-card.cancelled { border-left-color:#dc3545; }
.request-card.fulfilled { border-left-color:#28a745; }
.request-header { display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:20px; }
.request-title { font-size:24px; font-weight:700; color:#333; margin-bottom:8px; }
.status-badge { padding:8px 20px; border-radius:20px; font-size:14px; font-weight:600; text-transform:uppercase; }
.status-badge.pending { background:linear-gradient(135deg,#FFA500,#FFB84D); color:white; }
.status-badge.rejected, .status-badge.cancelled { background:linear-gradient(135deg,#dc3545,#e74c3c); color:white; }
.status-badge.fulfilled { background:linear-gradient(135deg,#28a745,#34ce57); color:white; }
.request-details { display:grid; grid-template-columns:repeat(auto-fit,minmax(200px,1fr)); gap:20px; margin-bottom:20px; }
.detail-item { display:flex; align-items:center; gap:10px; }
.detail-icon { font-size:24px; }
.detail-content { flex:1; }
.detail-label { font-size:12px; color:#999; text-transform:uppercase; font-weight:600; }
.detail-value { font-size:16px; color:#333; font-weight:600; }
.request-description { background:#f9f9f9; padding:20px; border-radius:15px; margin-top:20px; }
.request-description h4 { font-size:14px; color:#666; margin-bottom:10px; text-transform:uppercase; font-weight:600; }
.request-description p { color:#333; line-height:1.6; }
.donor-info { background:linear-gradient(135deg,#667eea 0%,#764ba2 100%); padding:20px; border-radius:15px; margin-top:20px; color:white; }
.donor-info h4 { font-size:16px; margin-bottom:10px; font-weight:600; }
.donor-info p { font-size:14px; opacity:0.9; }
.empty-state { background:white; border-radius:20px; padding:80px 40px; text-align:center; box-shadow:0 10px 30px rgba(0,0,0,0.1); }
.empty-state-icon { font-size:80px; margin-bottom:20px; }
.empty-state h3 { font-size:28px; color:#333; margin-bottom:10px; }
.empty-state p { font-size:16px; color:#666; margin-bottom:30px; }
.status-update { margin-top: 20px; }
.status-update button, .status-update a { 
    padding:10px 20px; 
    border-radius:25px; 
    font-weight:600; 
    cursor:pointer; 
    background:linear-gradient(135deg,#FF6B6B,#4ECDC4); 
    color:white; border:none; 
    transition:all 0.3s ease;
    text-decoration: none;
    font-size: 14px;
    display: inline-block;
}
.status-update button:hover, .status-update a:hover { transform:translateY(-2px); box-shadow:0 6px 15px rgba(255,107,107,0.3); }

/* === NEW: Rate Button Style === */
.status-update a.btn-rate {
    background: #ffc107;
    color: #333;
}
.status-update a.btn-rated {
    background: #e9ecef;
    color: #6c757d;
    cursor: not-allowed;
    opacity: 0.7;
}
/* === END NEW === */

@keyframes fadeInUp { from {opacity:0; transform:translateY(30px);} to {opacity:1; transform:translateY(0);} }
@media (max-width:768px){ nav{padding:15px 20px;} .container{padding:0 20px;} .page-header{padding:25px;} .request-header{flex-direction:column; gap:15px;} .request-details{grid-template-columns:1fr;} }
</style>
</head>
<body>

<nav>
    <div class="logo">🍽 KindBite</div>
    <div class="user-info">
        <span class="user-name">Hello, <?php echo htmlspecialchars($user['username']); ?>!</span>
        <a href="logout.php" class="btn btn-logout">Logout</a>
    </div>
</nav>

<div class="container">
    <a href="user_dashboard.php" class="btn btn-back">← Back to Dashboard</a>
    <div class="page-header">
        <h1>Request Tracker 📝</h1>
        <p>Track all your food requests and their current status</p>
    </div>

    <div class="requests-grid">
        <?php if($requests->num_rows>0): ?>
            <?php while($request=$requests->fetch_assoc()): ?>
                <?php $statusLower = trim(strtolower($request['status'])); ?>
                <div class="request-card <?php echo $statusLower; ?>">
                    <div class="request-header">
                        <div><div class="request-title"><?php echo htmlspecialchars($request['food_type']); ?></div></div>
                        <span class="status-badge <?php echo $statusLower; ?>"><?php echo htmlspecialchars($request['status']); ?></span>
                    </div>

                    <div class="request-details">
                        <div class="detail-item"><span class="detail-icon">👥</span>
                            <div class="detail-content">
                                <div class="detail-label">Quantity</div>
                                <div class="detail-value"><?php echo htmlspecialchars($request['quantity']); ?></div>
                            </div>
                        </div>
                        <div class="detail-item"><span class="detail-icon">📅</span>
                            <div class="detail-content">
                                <div class="detail-label">Requested On</div>
                                <div class="detail-value"><?php echo date('M d, Y', strtotime($request['created_at'])); ?></div>
                            </div>
                        </div>
                        <div class="detail-item"><span class="detail-icon">📍</span>
                            <div class="detail-content">
                                <div class="detail-label">Location</div>
                                <div class="detail-value"><?php echo htmlspecialchars($request['delivery_location']); ?></div>
                            </div>
                        </div>
                    </div>

                    <?php if(!empty($request['notes'])): ?>
                        <div class="request-description">
                            <h4>Notes</h4>
                            <p><?php echo htmlspecialchars($request['notes']); ?></p>
                        </div>
                    <?php endif; ?>

                    <?php if($statusLower=='fulfilled' && $request['donor_name']): ?>
                        <div class="donor-info">
                            <h4>🤝 Donor Information</h4>
                            <p><strong>Name:</strong> <?php echo htmlspecialchars($request['donor_name']); ?></p>
                            <p><strong>Phone:</strong> <?php echo htmlspecialchars($request['donor_phone'] ?? 'N/A'); ?></p>
                        </div>
                    <?php endif; ?>
                    
                    <div class="status-update">
                        <?php if($statusLower == 'pending'): ?>
                            <button onclick="markFulfilled(<?php echo $request['id']; ?>, this)">Mark as Fulfilled</button>
                        
                        <?php elseif($statusLower == 'fulfilled'): ?>
                            <?php if ($request['rating_id']): ?>
                                <a href="#" class="btn-rated" onclick="return false;">⭐ Rated</a>
                            <?php else: ?>
                                <a href="rate_user.php?request_id=<?php echo $request['id']; ?>" class="btn-rate">⭐ Rate Donor</a>
                            <?php endif; ?>
                            <?php endif; ?>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-state-icon">📭</div>
                <h3>No Requests Yet</h3>
                <p>You haven't made any food requests. Start by requesting food from available donors!</p>
                <a href="view_donations.php" class="btn btn-logout">Browse Available Food</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
function markFulfilled(requestId, btn){
    if (!confirm('Are you sure you have received this food?')) {
        return;
    }
    
    fetch('update_status.php',{
        method:'POST',
        headers:{'Content-Type':'application/x-www-form-urlencoded'},
        body:'request_id='+requestId+'&status=fulfilled'
    }).then(res=>res.text()).then(data=>{
        if(data==='success'){
            // Reload the page to show the new "Rate Donor" button
            location.reload(); 
        } else alert('Failed to update status: '+data);
    });
}
</script>
</body>
</html>