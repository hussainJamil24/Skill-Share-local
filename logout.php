<?php
// Logout Script

require_once 'includes/config.php';
require_once 'includes/functions.php';

// Destroy all session data
session_unset();
session_destroy();

// Redirect to homepage with success message
header('Location: ' . SITE_URL . '/index.php?logout=success');
exit;
?>