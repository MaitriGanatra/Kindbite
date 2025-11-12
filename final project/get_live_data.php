<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    // Silently exit if not logged in.
    exit();
}

include 'db_connect.php';

// Fetch recent activities (donations and requests) from the last 7 days
$query = "
    (SELECT 'donation' as type, d.id, d.food_type, d.quantity, d.pickup_location, d.status, d.created_at, u.username, u.id as user_id
     FROM donations d
     JOIN users u ON d.donor_id = u.id
     WHERE d.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY))
    UNION
    (SELECT 'request' as type, r.id, r.food_type, r.quantity, r.delivery_location as pickup_location, r.status, r.created_at, u.username, u.id as user_id
     FROM requests r
     JOIN users u ON r.requester_id = u.id
     WHERE r.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY))
    ORDER BY created_at DESC
    LIMIT 50
";
$activities = $conn->query($query);

// Now, we just loop and print the HTML. No <html> or <body> tags.
?>

<?php if ($activities->num_rows > 0): ?>
    <?php while ($activity = $activities->fetch_assoc()): ?>
        <div class="activity-card <?php echo $activity['type']; ?>">
            <div class="activity-icon <?php echo $activity['type']; ?>">
                <?php echo $activity['type'] == 'donation' ? '🎁' : '🙏'; ?>
            </div>
            <div class="activity-content">
                <div class="activity-header">
                    <span class="activity-type <?php echo $activity['type']; ?>">
                        <?php echo $activity['type']; ?>
                    </span>
                    <span class="status-badge <?php echo strtolower($activity['status']); ?>">
                        <?php echo htmlspecialchars($activity['status']); ?>
                    </span>
                </div>
                <div class="activity-title">
                    <span class="activity-user"><?php echo htmlspecialchars($activity['username']); ?></span>
                    <?php if ($activity['type'] == 'donation'): ?>
                        donated <?php echo htmlspecialchars($activity['food_type']); ?>
                    <?php else: ?>
                        requested <?php echo htmlspecialchars($activity['food_type']); ?>
                    <?php endif; ?>
                </div>
                <div class="activity-details">
                    <div class="activity-detail">
                        👥 <span><?php echo htmlspecialchars($activity['quantity']); ?></span>
                    </div>
                    <div class="activity-detail">
                        📍 <span><?php echo htmlspecialchars($activity['pickup_location']); ?></span>
                    </div>
                </div>
                <div class="activity-time">
                    <?php 
                        $time_diff = time() - strtotime($activity['created_at']);
                        if ($time_diff < 60) {
                            echo "Just now";
                        } elseif ($time_diff < 3600) {
                            echo floor($time_diff / 60) . " minutes ago";
                        } elseif ($time_diff < 86400) {
                            echo floor($time_diff / 3600) . " hours ago";
                        } else {
                            echo floor($time_diff / 86400) . " days ago";
                        }
                    ?>
                </div>
            </div>
        </div>
    <?php endwhile; ?>
<?php else: ?>
    <div class="empty-state">
        <div class="empty-state-icon">📭</div>
        <h3>No Recent Activity</h3>
        <p>Be the first to make a donation or request!</p>
    </div>
<?php endif; ?>

<?php $conn->close(); ?>