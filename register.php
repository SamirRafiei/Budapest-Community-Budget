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
    $email = trim($_POST['email'] ?? '');
    $pw = $_POST['password'] ?? '';
    $pw2 = $_POST['password2'] ?? '';

    if ($username === '' || preg_match('/\s/', $username)) {
        $error = 'Username is required and cannot contain spaces.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email format.';
    } elseif ($pw !== $pw2) {
        $error = 'Passwords do not match.';
    } elseif (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,}$/', $pw)) {
        $error = 'Password must be at least 8 chars and include lowercase, uppercase, and a number.';
    } else {
        try {
            $pdo = db();
            $stmt = $pdo->prepare("INSERT INTO users (username,email,password_hash,is_admin,created_at) VALUES (?,?,?,?,?)");
            $stmt->execute([$username, $email, password_hash($pw, PASSWORD_DEFAULT), 0, now_iso()]);

            flash_set('ok', 'Registration successful. You can log in now.');
            header('Location: login.php');
            exit;
        } catch (Throwable $t) {
            $error = 'Username already exists.';
        }
    }
}

render_header('Register');
?>
<h1>Register</h1>

<?php if ($msg = flash_get('ok')): ?>
  <div class="alert"><?= h($msg) ?></div>
<?php endif; ?>

<?php if ($error): ?>
  <div class="alert alert--err"><?= h($error) ?></div>
<?php endif; ?>

<div class="card">
  <form method="post" class="form">
    <label>Username</label>
    <input name="username" placeholder="Choose a username" required>

    <label>Email</label>
    <input name="email" type="email" placeholder="you@example.com" required>

    <label>Password</label>
    <input name="password" type="password" placeholder="Min 8 chars, Aa1..." required>
    <small>Password must include lowercase, uppercase, and a number.</small>

    <label>Password again</label>
    <input name="password2" type="password" placeholder="Repeat password" required>

    <div style="margin-top:14px">
      <button class="btn" type="submit">Register</button>
      <a class="btn btn--ghost" href="login.php" style="margin-left:10px">Go to login</a>
    </div>
  </form>
</div>
<?php render_footer(); ?>
