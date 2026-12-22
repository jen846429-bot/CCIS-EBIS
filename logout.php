
<?php
session_start();

// Clear all session variables
$_SESSION = array();

// Destroy the login session
session_destroy();

// Redirect to login page
header("Location: login.php?logout=1");
exit;
?>
