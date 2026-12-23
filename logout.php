
<?php

session_start();

// Remove all session data
$_SESSION = array();

// Destroy the login session
session_destroy();

// Return to the login page
header("Location: login.php");
exit();

?>
