<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Budapest Community Budget</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>

<header class="navbar">
    <div class="nav-left">
        <a href="index.php" class="nav-link">Home</a>
    </div>

    <div class="nav-right">
        <?php if (!empty($_SESSION['admin_logged_in'])): ?>
            <!-- ADMIN -->
            <a href="admin.php" class="btn btn-admin">Admin panel</a>
            <a href="admin-logout.php" class="btn">Logout</a>

        <?php elseif (!empty($_SESSION['user_id'])): ?>
            <!-- NORMAL USER -->
            <a href="projects-own.php" class="btn">My projects</a>
            <span class="nav-user">Hello, <?= htmlspecialchars($_SESSION['username']) ?></span>
            <a href="logout.php" class="btn">Logout</a>

        <?php else: ?>
            <!-- GUEST -->
            <a href="login.php" class="btn">Login</a>
            <a href="register.php" class="btn btn-primary">Register</a>
            <a href="admin-login.php" class="btn btn-admin">Admin</a>
        <?php endif; ?>
    </div>
</header>

<main>
