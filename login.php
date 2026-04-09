<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';

if (is_logged_in()) {
    header('Location: projects-own.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $pw = $_POST['password'] ?? '';

    $pdo = db();
    $stmt = $pdo->prepare("
        SELECT id, username, password_hash, is_admin 
        FROM users 
        WHERE username = ? 
        LIMIT 1
    ");
    $stmt->execute([$username]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user || !password_verify($pw, $user['password_hash'])) {
        $error = 'Invalid username or password.';
    } else {
       
        $_SESSION['user'] = [
            'id'       => $user['id'],
            'username' => $user['username'],
            'is_admin' => (int)$user['is_admin']
        ];

        header('Location: ' . ($user['is_admin'] ? 'admin.php' : 'projects-own.php'));
        exit;
    }
}

render_header('Login');
?>

<h1>Login</h1>

<?php if ($msg = flash_get('ok')): ?>
  <div class="alert"><?= h($msg) ?></div>
<?php endif; ?>

<?php if ($error): ?>
  <div class="alert alert--err"><?= h($error) ?></div>
<?php endif; ?>

<div class="card">
  <form method="post">
    <label>Username</label>
    <input name="username" placeholder="Enter your username" required>

    <label>Password</label>
    <input name="password" type="password" placeholder="Enter your password" required>

    <div style="margin-top:14px">
      <button class="btn" type="submit">Login</button>
      <a class="btn btn--ghost" href="register.php" style="margin-left:10px">
        Create account
      </a>
    </div>
  </form>
</div>

<?php render_footer(); ?>
