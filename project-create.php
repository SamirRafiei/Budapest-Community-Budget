<?php
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/guard.php';
require_login();

$config = require __DIR__ . '/includes/config.php';
?>

<h1>New Project</h1>

<form method="post" action="project-store.php">
    <label>Title</label>
    <input name="title" minlength="10" required>

    <label>Description</label>
    <textarea name="description" minlength="150" required></textarea>

    <label>Category</label>
    <select name="category">
        <?php foreach ($config['categories'] as $c): ?>
            <option><?= h($c) ?></option>
        <?php endforeach; ?>
    </select>

    <label>Postal Code</label>
    <input name="postal_code" required>

    <label>Image URL (optional)</label>
    <input name="image_url">

    <button type="submit">Submit</button>
</form>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
