<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$conn = new mysqli("localhost", "root", "", "kindbite");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$user_id = $_SESSION['user_id'];

// Handle actions (Accept / Ignore)
if (isset($_POST['action']) && isset($_POST['request_id'])) {
    $request_id = intval($_POST['request_id']);
    $action = $_POST['action'];

    // Get requester info
    $res = $conn->query("SELECT requester_id, food_type FROM requests WHERE id = $request_id");
    $req = $res->fetch_assoc();
    $requester_id = $req['requester_id'];
    $food_type = $req['food_type'];

    if ($action === 'accept') {
        // ✅ Update donor_id and mark status as completed
        $stmt = $conn->prepare("UPDATE requests SET donor_id = ?, status = 'completed' WHERE id = ?");
        $stmt->bind_param("ii", $user_id, $request_id);
        $stmt->execute();

        // ✅ Send notification to requester
        $msg = "Your food request for '$food_type' has been accepted!";
        $stmt = $conn->prepare("INSERT INTO notifications (user_id, message, is_read, created_at) VALUES (?, ?, 0, NOW())");
        $stmt->bind_param("is", $requester_id, $msg);
        $stmt->execute();

    } elseif ($action === 'ignore') {
        $conn->query("UPDATE requests SET status = 'ignored' WHERE id = $request_id");

        $msg = "Your food request for '$food_type' was ignored by the donor.";
        $stmt = $conn->prepare("INSERT INTO notifications (user_id, message, is_read, created_at) VALUES (?, ?, 0, NOW())");
        $stmt->bind_param("is", $requester_id, $msg);
        $stmt->execute();
    }

    header("Location: view_requests.php");
    exit();
}

// ✅ Fetch all requests EXCEPT logged-in user's, and only pending ones
$sql = "SELECT r.id, r.requester_id, r.food_type, r.quantity, r.status, r.created_at, r.donor_id, u.username
        FROM requests r
        JOIN users u ON r.requester_id = u.id
        WHERE r.status = 'pending' AND r.requester_id != ?
        ORDER BY r.created_at DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>View Requests | KindBite</title>
<style>
* { margin:0; padding:0; box-sizing:border-box; }
body {
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    min-height:100vh;
    background: linear-gradient(135deg,#667eea 0%,#764ba2 100%);
}
nav {
    background: rgba(255,255,255,0.95);
    backdrop-filter: blur(10px);
    padding:20px 40px;
    display:flex;
    justify-content:space-between;
    align-items:center;
    box-shadow:0 2px 20px rgba(0,0,0,0.1);
}
.logo {
    font-size:28px;
    font-weight:800;
    background: linear-gradient(135deg,#FF6B6B,#4ECDC4);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
}
.dashboard-container {
    max-width:1200px;
    margin:40px auto;
    padding:0 40px;
}
h1 {
    color:white;
    text-align:center;
    margin-bottom:30px;
}
table {
    width:100%;
    border-collapse:collapse;
    background:white;
    border-radius:15px;
    overflow:hidden;
    box-shadow:0 10px 30px rgba(0,0,0,0.1);
}
th, td {
    padding:15px 20px;
    text-align:left;
}
th {
    background: linear-gradient(135deg,#FF6B6B,#4ECDC4);
    color:white;
}
tr:nth-child(even){background:#f5f5f5;}
tr:hover{background:#e0f7fa;}
.status {
    padding:5px 10px;
    border-radius:12px;
    font-weight:600;
    color:white;
    display:inline-block;
}
.pending {background:#ff9800;}
.completed {background:#4caf50;}
.ignored {background:#9e9e9e;}
.btn-action {
    padding: 6px 15px;
    border-radius: 20px;
    border:none;
    cursor:pointer;
    font-weight:600;
    transition: all 0.3s ease;
}
.btn-accept {background:#4caf50; color:white;}
.btn-accept:hover {background:#45a049;}
.btn-ignore {background:#f44336; color:white;}
.btn-ignore:hover {background:#e53935;}
.btn-back {
    display:inline-block;
    margin:20px 0;
    padding:12px 25px;
    border-radius:25px;
    text-decoration:none;
    font-weight:600;
    background:white;
    color:#FF6B6B;
    border:2px solid #FF6B6B;
    transition: all 0.3s ease;
}
.btn-back:hover {
    background:#FF6B6B;
    color:white;
}
</style>
</head>
<body>
<nav>
    <div class="logo">🍽 KindBite</div>
    <div class="user-info">
        <a href="user_dashboard.php" class="btn-back">Back to Dashboard</a>
    </div>
</nav>

<div class="dashboard-container">
    <h1>Food Requests</h1>
    <table>
        <tr>
            <th>ID</th>
            <th>Requester</th>
            <th>Food Item</th>
            <th>Quantity</th>
            <th>Status</th>
            <th>Requested On</th>
            <th>Action</th>
        </tr>
        <?php if($result->num_rows > 0): ?>
            <?php while($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><?php echo $row['id']; ?></td>
                    <td><?php echo htmlspecialchars($row['username']); ?></td>
                    <td><?php echo htmlspecialchars($row['food_type']); ?></td>
                    <td><?php echo $row['quantity']; ?></td>
                    <td>
                        <span class="status <?php echo strtolower($row['status']); ?>">
                            <?php echo ucfirst($row['status']); ?>
                        </span>
                    </td>
                    <td><?php echo date("d M Y, H:i", strtotime($row['created_at'])); ?></td>
                    <td>
                        <form method="POST" style="display:flex; gap:5px;">
                            <input type="hidden" name="request_id" value="<?php echo $row['id']; ?>">
                            <button type="submit" name="action" value="accept" class="btn-action btn-accept">Accept</button>
                            <button type="submit" name="action" value="ignore" class="btn-action btn-ignore">Ignore</button>
                        </form>
                    </td>
                </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr>
                <td colspan="7" style="text-align:center;">No pending requests from other users.</td>
            </tr>
        <?php endif; ?>
    </table>
</div>
</body>
</html>