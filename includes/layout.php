<?php
require_once __DIR__ . '/auth.php';

function h(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

function categories(): array {
    return [
        'Local small project',
        'Local large project',
        'Equal opportunity Budapest',
        'Green Budapest'
    ];
}

function render_header(string $title): void {
    $u = current_user();
    ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?= h($title) ?></title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<nav class="nav">
    <div class="nav__left">
        <a class="brand" href="index.php">Community Budget</a>
        <a href="index.php">Home</a>
        <?php if ($u): ?>
            <a href="projects-own.php">My projects</a>
            <?php if (!empty($u['is_admin'])): ?>
                <a href="admin.php">Admin</a>
                <a href="statistics.php">Statistics</a>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <div class="nav__right">
        <?php if ($u): ?>
            <span class="hello">Hello, <?= h($u['username']) ?></span>
            <a class="btn btn--ghost" href="logout.php">Logout</a>
        <?php else: ?>
            <a class="btn btn--ghost" href="login.php">Login</a>
            <a class="btn" href="register.php">Register</a>
        <?php endif; ?>
    </div>
</nav>

<main class="container">
    <?php
}

function render_footer(): void {
    ?>
</main>
<footer class="footer">
    Vanilla PHP • Sessions • SQLite • Fetch (AJAX voting)
</footer>
<script src="assets/app.js"></script>
</body>
</html>
<?php
}

function flash_get(string $key): ?string {
    if (!isset($_SESSION['flash'][$key])) return null;
    $v = $_SESSION['flash'][$key];
    unset($_SESSION['flash'][$key]);
    return $v;
}

function flash_set(string $key, string $msg): void {
    $_SESSION['flash'][$key] = $msg;
}
