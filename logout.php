<?php
session_start();
require_once 'config/auth.php';
require_once 'config/functions.php';

logoutUser();
setFlashMessage('You have been logged out successfully.', 'success');
redirect('/index.php');
?>
