<?php
session_start();
include 'db_connect.php';

$user_id = $_SESSION['user_id'] ?? 0;

if(!$user_id){
    echo "Unauthorized"; 
    exit;
}

if($_SERVER['REQUEST_METHOD']==='POST'){
    $request_id = $_POST['request_id'] ?? null;
    $status = $_POST['status'] ?? null;

    if(!$request_id || !$status){
        echo "Missing parameters"; 
        exit;
    }

    if($status !== 'fulfilled'){
        echo "Invalid status"; 
        exit;
    }

    // ✅ THE FIX:
    // We update ONLY the status. We also add a security check 
    // to make sure the logged-in user is the one who made the request.
    // We NO LONGER update the donor_id here.
    $stmt = $conn->prepare("UPDATE requests SET status=? WHERE id=? AND requester_id=?");
    $stmt->bind_param("sii", $status, $request_id, $user_id);

    if($stmt->execute()){
        
        // (Optional but good) Notify the donor that the request is complete
        $stmt_get_donor = $conn->prepare("SELECT donor_id, food_type FROM requests WHERE id=?");
        $stmt_get_donor->bind_param("i", $request_id);
        $stmt_get_donor->execute();
        $req_data = $stmt_get_donor->get_result()->fetch_assoc();
        
        if ($req_data && $req_data['donor_id']) {
            $donor_id = $req_data['donor_id'];
            $food_type = $req_data['food_type'];
            $msg = "Your donation for '$food_type' has been marked as fulfilled by the requester.";
            
            $stmt_notif = $conn->prepare("INSERT INTO notifications (user_id, message, created_at) VALUES (?, ?, NOW())");
            $stmt_notif->bind_param("is", $donor_id, $msg);
            $stmt_notif->execute();
        }
        
        echo "success";

    } else {
        echo "DB Error: ".$conn->error;
    }
} else {
    echo "Invalid request";
}
?>