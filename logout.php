<?php
require_once 'includes/db.php';
require_once 'includes/auth.php';
logoutUser();
header('Location: login.php?success=You+have+been+logged+out+successfully.');
exit();
