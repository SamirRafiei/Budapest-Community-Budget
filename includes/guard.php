<?php

function require_login() {
    if (!isset($_SESSION['user'])) {
        header('Location: login.php');
        exit;
    }
}

function is_admin() {
    return isset($_SESSION['user']) && ($_SESSION['user']['is_admin'] ?? 0) == 1;
}
