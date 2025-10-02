<?php
require_once 'auth.php';

// Logout user
$auth->logout();

// Redirect to login page
header('Location: login.php?logged_out=1');
exit;
?>
