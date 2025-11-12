<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit();
}
$conn = new mysqli('localhost', 'root', '', 'kindbite');

$reportData = [];
$reportType = '';
$dateFrom = '';
$dateTo = '';

if (isset($_POST['generate_report'])) {
    $reportType = $_POST['report_type'];
    $dateFrom = $_POST['date_from'];
    $dateTo = $_POST['date_to'];
    
    // --- UPDATED SWITCH STATEMENT ---
    switch($reportType) {
        case 'donations':
            $query = "SELECT d.*, u.username, u.email, u.phone 
                     FROM donations d 
                     JOIN users u ON d.donor_id = u.id 
                     WHERE DATE(d.created_at) BETWEEN '$dateFrom' AND '$dateTo' 
                     ORDER BY d.created_at DESC";
            break;
            
        case 'requests':
            $query = "SELECT r.*, u.username, u.email, u.phone 
                     FROM requests r 
                     JOIN users u ON r.requester_id = u.id 
                     WHERE DATE(r.created_at) BETWEEN '$dateFrom' AND '$dateTo' 
                     ORDER BY r.created_at DESC";
            break;
            
        case 'users':
            $query = "SELECT * FROM users 
                     WHERE DATE(created_at) BETWEEN '$dateFrom' AND '$dateTo' 
                     ORDER BY created_at DESC";
            break;
            
        case 'completed_donations':
            // (Your existing query was good)
            $query = "SELECT d.*, u.username, u.email, u.phone 
                     FROM donations d 
                     JOIN users u ON d.donor_id = u.id 
                     WHERE d.status = 'completed' 
                     AND DATE(d.created_at) BETWEEN '$dateFrom' AND '$dateTo' 
                     ORDER BY d.created_at DESC";
            break;
            
        case 'pending_requests':
            // (Your existing query was good)
            $query = "SELECT r.*, u.username, u.email, u.phone 
                     FROM requests r 
                     JOIN users u ON r.requester_id = u.id 
                     WHERE r.status = 'pending' 
                     AND DATE(r.created_at) BETWEEN '$dateFrom' AND '$dateTo' 
                     ORDER BY r.created_at DESC";
            break;

        // --- NEW REPORT CASES ---
        case 'ratings':
            $query = "SELECT r.id, r.request_id, r.rating_value, r.comment, r.created_at, 
                             u_rater.username as rater_name, 
                             u_ratee.username as ratee_name
                      FROM ratings r
                      JOIN users u_rater ON r.rater_id = u_rater.id
                      JOIN users u_ratee ON r.ratee_id = u_ratee.id
                      WHERE DATE(r.created_at) BETWEEN '$dateFrom' AND '$dateTo' 
                      ORDER BY r.created_at DESC";
            break;
            
        case 'messages':
            $query = "SELECT m.id, m.body, m.created_at, m.is_read,
                             u_sender.username as sender_name, 
                             u_receiver.username as receiver_name
                      FROM messages m
                      JOIN users u_sender ON m.sender_id = u_sender.id
                      JOIN conversations c ON m.conversation_id = c.id
                      JOIN users u_receiver ON u_receiver.id = IF(c.user_one_id = m.sender_id, c.user_two_id, c.user_one_id)
                      WHERE DATE(m.created_at) BETWEEN '$dateFrom' AND '$dateTo' 
                      ORDER BY m.created_at DESC";
            break;
        // --- END NEW ---
    }
    
    if(isset($query)) {
        $result = $conn->query($query);
        while($row = $result->fetch_assoc()) {
            $reportData[] = $row;
        }
    }
}

// (Export to Excel logic remains the same, it's perfect)
if (isset($_POST['export_excel']) && !empty($_POST['report_data'])) {
    // ... (Your existing, working Excel export code) ...
    $reportData = json_decode($_POST['report_data'], true);
    $reportType = $_POST['report_type'];
    
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="' . $reportType . '_report_' . date('Y-m-d') . '.xls"');
    
    echo '<table border="1">';
    
    if (!empty($reportData)) {
        // Headers
        echo '<tr>';
        foreach (array_keys($reportData[0]) as $header) {
            echo '<th>' . htmlspecialchars(ucwords(str_replace('_', ' ', $header))) . '</th>';
        }
        echo '</tr>';
        
        // Data
        foreach ($reportData as $row) {
            echo '<tr>';
            foreach ($row as $cell) {
                echo '<td>' . htmlspecialchars($cell) . '</td>';
            }
            echo '</tr>';
        }
    }
    
    echo '</table>';
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Reports | KindBite Admin</title>
<style>
* { margin:0; padding:0; box-sizing:border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
body { background: linear-gradient(135deg,#FFDEE9,#B5FFFC); min-height:100vh; display:flex; }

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
.sidebar .logo {
    font-size:1.5rem;
    font-weight:700;
    text-align:center;
    margin-bottom:30px;
    color:#333;
}
.nav-menu { list-style:none; }
.nav-menu li { margin:12px 0; }
.nav-menu a {
    color:#333;
    text-decoration:none;
    display:block;
    padding:10px 15px;
    border-radius:12px;
    transition:0.3s;
}
.nav-menu a:hover, .nav-menu a.active { background: rgba(255,255,255,0.5); }

/* Main content */
.main-content {
    flex:1;
    padding:30px;
    display:flex;
    flex-direction:column;
    gap:30px;
}

/* Header */
.header {
    display:flex;
    justify-content: space-between;
    align-items:center;
    margin-bottom:30px;
    background: rgba(255,255,255,0.8);
    padding:20px;
    border-radius:12px;
    box-shadow:0 4px 20px rgba(0,0,0,0.1);
}
.header h1 { font-size:2rem; background: linear-gradient(135deg, #FF6B6B, #4ECDC4); -webkit-background-clip:text; -webkit-text-fill-color:transparent; }
.logout-btn {
    padding:10px 25px; border:none; border-radius:25px;
    background: linear-gradient(135deg,#FF6B6B,#4ECDC4);
    color:white; cursor:pointer; transition:0.3s;
}
.logout-btn:hover { transform:translateY(-2px); }

/* Report Filter Section */
.filter-section {
    background:white;
    padding:30px;
    border-radius:20px;
    box-shadow:0 10px 30px rgba(0,0,0,0.1);
    margin-bottom:30px;
}
.filter-form {
    display:flex;
    gap:15px;
    flex-wrap:wrap;
    align-items:end;
}
.form-group {
    display:flex;
    flex-direction:column;
    gap:8px;
}
.form-group label {
    font-weight:600;
    color:#333;
    font-size:0.9rem;
}
.form-group select,
.form-group input[type="date"] {
    padding:12px 15px;
    border:2px solid #e0e0e0;
    border-radius:12px;
    font-size:1rem;
    transition:0.3s;
    background:white;
}
.form-group select {
    min-width:220px;
}
.form-group input[type="date"] {
    min-width:160px;
}
.form-group select:focus,
.form-group input[type="date"]:focus {
    outline:none;
    border-color:#4ECDC4;
}
.search-btn {
    padding:12px 30px;
    border:none;
    border-radius:12px;
    background: linear-gradient(135deg,#FF6B6B,#4ECDC4);
    color:white;
    font-weight:600;
    cursor:pointer;
    transition:0.3s;
    font-size:1rem;
}
.search-btn:hover {
    transform:translateY(-2px);
    box-shadow:0 5px 15px rgba(0,0,0,0.2);
}

/* Report Results */
.report-section {
    background:white;
    padding:30px;
    border-radius:20px;
    box-shadow:0 10px 30px rgba(0,0,0,0.1);
}
.report-section h2 {
    font-size:24px;
    margin-bottom:20px;
    color:#333;
}
.report-info {
    background: linear-gradient(135deg,#FFDEE9,#B5FFFC);
    padding:15px 20px;
    border-radius:12px;
    margin-bottom:20px;
    display:flex;
    justify-content:space-between;
    align-items:center;
}
.export-btn {
    padding:10px 25px;
    border:none;
    border-radius:12px;
    background: linear-gradient(135deg,#28a745,#20c997);
    color:white;
    font-weight:600;
    cursor:pointer;
    transition:0.3s;
}
.export-btn:hover {
    transform:translateY(-2px);
    box-shadow:0 5px 15px rgba(0,0,0,0.2);
}

/* Table */
.report-table {
    width:100%;
    border-collapse:collapse;
    margin-top:20px;
}
.report-table th {
    background: linear-gradient(135deg,#FF6B6B,#4ECDC4);
    color:white;
    padding:15px;
    text-align:left;
    font-weight:600;
}
.report-table td {
    padding:12px 15px;
    border-bottom:1px solid #eee;
}
.report-table tr:hover {
    background:#f8f8f8;
}

/* --- UPDATED BADGES --- */
.badge {
    padding:5px 12px;
    border-radius:20px;
    font-size:0.75rem;
    font-weight:600;
    text-transform:capitalize;
}
.badge-active { background:#c8e6c9; color:#2e7d32; }
.badge-pending { background:#fff9c4; color:#f57f17; }
.badge-completed { background:#bbdefb; color:#1565c0; }
.badge-rejected { background:#ffccbc; color:#d84315; }
.badge-donor { background:#e1bee7; color:#6a1b9a; }
.badge-receiver { background:#ffccbc; color:#e64a19; }
.badge-admin { background:#b3e5fc; color:#01579b; }
.badge-1, .badge-2, .badge-3, .badge-4, .badge-5 {
    background: #e1bee7; color: #6a1b9a;
}
/* --- END NEW --- */

.no-data {
    text-align:center;
    padding:40px;
    color:#999;
    font-size:1.1rem;
}

@media(max-width:768px){
    body { flex-direction:column; }
    .sidebar{width:auto; margin:10px;}
    .main-content{margin:10px; padding:15px;}
    .filter-form { flex-direction:column; }
    .form-group select,
    .form-group input[type="date"] { width:100%; }
    .report-table { font-size:0.85rem; }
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
        <li><a href="admin_reports.php" class="active">📈 Reports</a></li>
    </ul>
</aside>

<div class="main-content">
    <div class="header">
        <h1>Reports</h1>
        <form method="POST" action="logout.php">
            <button type="submit" class="logout-btn">Logout</button>
        </form>
    </div>

    <div class="filter-section">
        <form method="POST" class="filter-form">
            <div class="form-group">
                <label>Report Type</label>
                <select name="report_type" required>
                    <option value="">Select Report Type</option>
                    <option value="donations" <?php echo ($reportType == 'donations') ? 'selected' : ''; ?>>All Donations</option>
                    <option value="completed_donations" <?php echo ($reportType == 'completed_donations') ? 'selected' : ''; ?>>Completed Donations</option>
                    <option value="requests" <?php echo ($reportType == 'requests') ? 'selected' : ''; ?>>All Requests</option>
                    <option value="pending_requests" <?php echo ($reportType == 'pending_requests') ? 'selected' : ''; ?>>Pending Requests</option>
                    <option value="users" <?php echo ($reportType == 'users') ? 'selected' : ''; ?>>Users</option>
                    <option value="ratings" <?php echo ($reportType == 'ratings') ? 'selected' : ''; ?>>All Ratings</option>
                    <option value="messages" <?php echo ($reportType == 'messages') ? 'selected' : ''; ?>>All Messages</option>
                </select>
                </div>
            
            <div class="form-group">
                <label>From Date</label>
                <input type="date" name="date_from" value="<?php echo $dateFrom; ?>" required>
            </div>
            
            <div class="form-group">
                <label>To Date</label>
                <input type="date" name="date_to" value="<?php echo $dateTo; ?>" required>
            </div>
            
            <button type="submit" name="generate_report" class="search-btn">Generate Report</button>
        </form>
    </div>

    <?php if (!empty($reportData)): ?>
    <div class="report-section">
        <div class="report-info">
            <div>
                <h2>Report: <?php echo ucwords(str_replace('_', ' ', $reportType)); ?></h2>
                <p>Period: <?php echo date('M d, Y', strtotime($dateFrom)); ?> - <?php echo date('M d, Y', strtotime($dateTo)); ?></p>
                <p>Total Records: <strong><?php echo count($reportData); ?></strong></p>
            </div>
            <form method="POST">
                <input type="hidden" name="report_data" value='<?php echo json_encode($reportData); ?>'>
                <input type="hidden" name="report_type" value="<?php echo $reportType; ?>">
                <button type="submit" name="export_excel" class="export-btn">📥 Export to Excel</button>
            </form>
        </div>

        <div style="overflow-x:auto;">
            <table class="report-table">
                <thead>
                    <tr>
                        <?php 
                        $headers = array_keys($reportData[0]);
                        foreach($headers as $header): 
                            if($header != 'password'): // Don't show password hash
                        ?>
                            <th><?php echo ucwords(str_replace('_', ' ', $header)); ?></th>
                        <?php 
                            endif;
                        endforeach; 
                        ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($reportData as $row): ?>
                    <tr>
                        <?php foreach($row as $key => $value): 
                            if($key != 'password'):
                        ?>
                            <td>
                                <?php 
                                // --- UPDATED LOGIC for new types ---
                                if($key == 'status' || $key == 'role') {
                                    echo '<span class="badge badge-' . $value . '">' . ucfirst($value) . '</span>';
                                } elseif($key == 'rating_value') {
                                    echo '<span class="badge badge-' . $value . '">' . $value . ' ★</span>';
                                } elseif($key == 'created_at' || $key == 'updated_at') {
                                    echo date('M d, Y H:i', strtotime($value));
                                } elseif($key == 'body') {
                                    // Truncate long messages
                                    echo htmlspecialchars(substr($value, 0, 100)) . (strlen($value) > 100 ? '...' : '');
                                } else {
                                    echo htmlspecialchars($value);
                                }
                                // --- END UPDATE ---
                                ?>
                            </td>
                        <?php 
                            endif;
                        endforeach; 
                        ?>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php elseif(isset($_POST['generate_report'])): ?>
    <div class="report-section">
        <div class="no-data">
            No data found for the selected period
        </div>
    </div>
    <?php endif; ?>
</div>

</body>
</html>