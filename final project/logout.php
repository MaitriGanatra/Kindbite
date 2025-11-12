<?php
// Start the session so we can access session variables.
session_start();

// Unset all of the session variables.
$_SESSION = array();

// Destroy the session completely.
session_destroy();

// Redirect the user to the login page with a logged-out message.
// Note: We'll add the message display on the login page next.
header("Location: login.php");
exit();
?>