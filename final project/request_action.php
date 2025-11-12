<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Use the consistent database connection file
require_once 'db_connect.php'; 

// 1. Get Inputs
$requester_id = $_SESSION['user_id']; // This is Hirali's ID

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['donation_id'])) {
    $donation_id = intval($_POST['donation_id']); // The donation's ID

    // Start a transaction to ensure all database changes succeed or fail together
    $conn->begin_transaction();

    try {
        // 2. Fetch Donation Data (including the donor's ID)
        $stmt_select = $conn->prepare("SELECT donor_id, food_name, food_type, quantity, status, pickup_location FROM donations WHERE id = ? AND status = 'active' FOR UPDATE");
        $stmt_select->bind_param("i", $donation_id);
        $stmt_select->execute();
        $result = $stmt_select->get_result();

        if ($result->num_rows === 0) {
            throw new Exception("This donation is not available or does not exist.");
        }
        
        $donation = $result->fetch_assoc();
        $stmt_select->close();

        // Get the data we need
        $donor_id = $donation['donor_id']; // This is Vrunda's ID
        $food_type = $donation['food_type'];
        $quantity = $donation['quantity'];
        $location = $donation['pickup_location'];
        $food_name = $donation['food_name'];


        // ====================================================================
        // ✅ STEP 3: THIS IS THE FIX FOR YOUR PROBLEM
        // This query updates the 'donations' table.
        // It sets the status to 'claimed' so it disappears from the list.
        // It sets the 'requester_id' to Hirali's ID.
        // ====================================================================
        $stmt_update = $conn->prepare("UPDATE donations SET status = 'claimed', requester_id = ? WHERE id = ?");
        $stmt_update->bind_param("ii", $requester_id, $donation_id);
        if (!$stmt_update->execute()) {
            throw new Exception("Failed to update donation status.");
        }
        $stmt_update->close();


        // 4. Insert into 'requests' Table (with both IDs)
        // This creates the new row in the 'requests' table
        $status = 'pending'; 
        $reason = 'Claimed from donation list';
        
        $stmt_insert = $conn->prepare("INSERT INTO requests (requester_id, donor_id, food_type, quantity, status, reason, delivery_location, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
        $stmt_insert->bind_param("iisssss", $requester_id, $donor_id, $food_type, $quantity, $status, $reason, $location);
        if (!$stmt_insert->execute()) {
            throw new Exception("Failed to create request record.");
        }
        $stmt_insert->close();

        // 5. Notify the Donor (Vrunda)
        $notif_msg = "Your donation '$food_name' has been requested!";
        $stmt_notif = $conn->prepare("INSERT INTO notifications (user_id, message, is_read, created_at) VALUES (?, ?, 0, NOW())");
        $stmt_notif->bind_param("is", $donor_id, $notif_msg);
        $stmt_notif->execute();
        $stmt_notif->close();

        // If all steps succeeded, commit the changes
        $conn->commit();
        
        // 6. Redirect to the tracker
        header("Location: request_tracker.php?success=1");
        exit();

    } catch (Exception $e) {
        // Something went wrong, roll back all changes
        $conn->rollback();
        echo "Error: " . $e->getMessage() . " Please go back and try again.";
    }

} else {
    // Not a POST request
    header("Location: view_donations.php");
    exit();
}

$conn->close();
?>

