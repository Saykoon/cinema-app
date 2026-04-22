<?php
// logout.php - log out the current user
session_start();
// Clear all session data
$_SESSION = [];
// Destroy the server-side session
session_destroy();

setcookie(session_name(), '', time() - 3600);
// Redirect to homepage
header('Location: index.php');
exit;
