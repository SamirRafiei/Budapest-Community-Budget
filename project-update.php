<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/utils.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/guard.php';

require_login();

$id = (int)($_POST['id'] ?? 0);
if ($id <= 0) {
    header('Location: projects-own.php');
    exit;
}

$stmt = db()->prepare("SELECT * FROM projects WHERE id = :id");
$stmt->execute([':id' => $id]);
$project = $stmt->fetch();

if (!$project || $project['owner_id'] !== current_user_id() || $project['status'] !== 'rework') {
    header('Location: projects-own.php');
    exit;
}

$config = require __DIR__ . '/includes/config.php';
$categories = $config['categories'];

$title = trim($_POST['title'] ?? '');
$description = trim($_POST['description'] ?? '');
$category = $_POST['category'] ?? '';
$postal = trim($_POST['postal_code'] ?? '');
$image = trim($_POST['image_url'] ?? '');

$errors = [];

if (strlen($title) < 10) $errors[] = 'Title too short';
if (strlen($description) < 150) $errors[] = 'Description too short';
if (!in_array($category, $categories, true)) $errors[] = 'Invalid category';
if (!valid_postal_code($postal)) $errors[] = 'Invalid postal code';
if ($image && !filter_var($image, FILTER_VALIDATE_URL)) $errors[] = 'Invalid image URL';

if ($errors) {
    echo '<h3>Error</h3><ul>';
    foreach ($errors as $e) echo '<li>' . h($e) . '</li>';
    echo '</ul><a href="project-edit.php?id=' . $id . '">Back</a>';
    exit;
}

/* store old/new values */
$before = json_encode([
    'title' => $project['title'],
    'description' => $project['description'],
    'category' => $project['category'],
    'postal_code' => $project['postal_code'],
    'image_url' => $project['image_url']
]);

$after = json_encode([
    'title' => $title,
    'description' => $description,
    'category' => $category,
    'postal_code' => $postal,
    'image_url' => $image ?: null
]);

$stmt = db()->prepare("
    INSERT INTO project_changes (project_id, old_data, new_data, created_at)
    VALUES (:pid, :old, :new, :t)
");
$stmt->execute([
    ':pid' => $id,
    ':old' => $before,
    ':new' => $after,
    ':t' => date('Y-m-d H:i:s')
]);

$stmt = db()->prepare("
    UPDATE projects SET
        title = :title,
        description = :descr,
        category = :cat,
        postal_code = :postal,
        image_url = :img,
        status = 'pending'
    WHERE id = :id
");
$stmt->execute([
    ':title' => $title,
    ':descr' => $description,
    ':cat' => $category,
    ':postal' => $postal,
    ':img' => $image ?: null,
    ':id' => $id
]);

header('Location: projects-own.php');
exit;
