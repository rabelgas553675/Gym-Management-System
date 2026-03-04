<?php
// index.php — Entry Point
require_once 'includes/db.php';
require_once 'includes/auth.php';
startSession();
if (isLoggedIn()) {
    header('Location: dashboard.php');
} else {
    header('Location: login.php');
}
exit();
