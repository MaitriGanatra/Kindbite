<?php
session_start();
include 'db_connect.php';

$user_id = $_SESSION['user_id'] ?? 0;
$conversation_id = $_GET['id'] ?? 0;

if ($user_id === 0 || $conversation_id === 0) {
    exit(); // Silently exit
}

// --- THIS IS THE FIX ---
// We now select all columns (SELECT *) and save the result in the $conversation variable.
$stmt_check = $conn->prepare("SELECT * FROM conversations WHERE id = ? AND (user_one_id = ? OR user_two_id = ?)");
$stmt_check->bind_param("iii", $conversation_id, $user_id, $user_id);
$stmt_check->execute();
$check_result = $stmt_check->get_result();
if ($check_result->num_rows === 0) {
    exit(); // Not their convo
}
// This line was missing:
$conversation = $check_result->fetch_assoc();
$stmt_check->close();
// --- END FIX ---

// Fetch all messages
$messages = [];
$stmt_fetch = $conn->prepare("SELECT * FROM messages WHERE conversation_id = ? ORDER BY created_at ASC");
$stmt_fetch->bind_param("i", $conversation_id);
$stmt_fetch->execute();
$messages_result = $stmt_fetch->get_result();

// Loop and print only the HTML for the messages
while ($message = $messages_result->fetch_assoc()) {
    if ($message['sender_id'] == $user_id) {
        // This is a "sent" message
        echo '<div class="message-bubble message-sent">';
        echo htmlspecialchars($message['body']);
        echo '<span class="time">' . date('h:i A', strtotime($message['created_at'])) . '</span>';
        echo '</div>';
    } else {
        // This is a "received" message
        echo '<div class="message-bubble message-received">';
        echo htmlspecialchars($message['body']);
        echo '<span class="time">' . date('h:i A', strtotime($message['created_at'])) . '</span>';
        echo '</div>';
    }
}
$stmt_fetch->close();

// Mark messages as read *after* fetching them
// This code will now work because $conversation is defined
$receiver_id = ($conversation['user_one_id'] == $user_id) ? $conversation['user_two_id'] : $conversation['user_one_id'];
$stmt_read = $conn->prepare("UPDATE messages SET is_read = 1 WHERE conversation_id = ? AND sender_id = ? AND is_read = 0");
$stmt_read->bind_param("ii", $conversation_id, $receiver_id);
$stmt_read->execute();
$stmt_read->close();

$conn->close();
?>