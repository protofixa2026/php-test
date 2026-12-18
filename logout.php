<?php
$AUTH_PUBLIC = true;
error_reporting(E_ALL);
ini_set('display_errors', 1);

include 'db.php';

clearPendingAuth();
logoutUser();
header('Location: login.php?msg=' . urlencode('You have been logged out.'));
exit;
