<?php
require 'includes/db_connect.php';
require 'includes/customer_auth.php';

if (isCustomerLoggedIn()) {
    $cid = currentCustomerId();
    // Log the logout action if we want (optional, admin_action_log is for admins)
    $conn->close();
}

session_destroy();
header('Location: index.php');
exit;
?>
