<?php
session_start();
unset($_SESSION['admin_logged_in']);
unset($_SESSION['username']);
header('Location: index.php');
exit;
