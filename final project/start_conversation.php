<?php
session_start();
include 'db_connect.php';

$user_id = $_SESSION['user_id'] ?? 0;
if ($user_id === 0) {
    header('Location: login.php');
    exit();
}

// 1. Get the ID of the user we want to talk to from the URL
$receiver_id = $_GET['receiver_id'] ?? 0;
if ($receiver_id === 0 || $receiver_id == $user_id) {
    // Can't start a conversation with an invalid user or yourself
    header('Location: view_donations.php?error=InvalidUser');
    exit();
}

// 2. Check if a conversation already exists between these two users
// We must check both combinations (user 1 -> user 2) AND (user 2 -> user 1)
$stmt = $conn->prepare("SELECT id FROM conversations 
                        WHERE (user_one_id = ? AND user_two_id = ?) 
                           OR (user_one_id = ? AND user_two_id = ?)");
$stmt->bind_param("iiii", $user_id, $receiver_id, $receiver_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    // 3. A conversation EXISTS. Get its ID.
    $conversation = $result->fetch_assoc();
    $conversation_id = $conversation['id'];
} else {
    // 4. No conversation. CREATE a new one.
    $stmt_insert = $conn->prepare("INSERT INTO conversations (user_one_id, user_two_id, created_at) 
                                   VALUES (?, ?, NOW())");
    $stmt_insert->bind_param("ii", $user_id, $receiver_id);
    $stmt_insert->execute();
    $conversation_id = $stmt_insert->insert_id; // Get the ID of the new conversation
}

$stmt->close();
$conn->close();

// 5. Redirect the user to the messages page with the correct conversation ID
header("Location: messages.php?id=" . $conversation_id);
exit();
?>