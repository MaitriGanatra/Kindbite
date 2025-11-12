<?php
session_start();
require_once '../db_connect.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

$donor_id = $_SESSION['user_id'];
$request_id = $_GET['id'] ?? 0;

if ($request_id > 0) {
    // Update donor_id when donor accepts the request
    $stmt = $conn->prepare("UPDATE requests SET donor_id = ? WHERE id = ?");
    $stmt->bind_param("ii", $donor_id, $request_id);

    if ($stmt->execute()) {
        echo "<script>alert('You have successfully accepted the request!'); window.location.href='view_requests.php';</script>";
    } else {
        echo "<script>alert('Error while accepting request.'); window.history.back();</script>";
    }

    $stmt->close();
}
$conn->close();
?>