<?php
session_start();

if (empty($_SESSION['admin_logged_in'])) {
    http_response_code(403);
    exit('Access denied');
}

require_once 'includes/db.php';

$db = db();

$projects = $db->query("
    SELECT projects.*, users.username
    FROM projects
    JOIN users ON users.id = projects.user_id
    ORDER BY projects.created_at DESC
")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Admin Panel</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>

<h1>Admin – Project Moderation</h1>

<table border="1" cellpadding="8">
    <tr>
        <th>ID</th>
        <th>User</th>
        <th>Title</th>
        <th>Category</th>
        <th>Status</th>
        <th>Actions</th>
    </tr>

<?php foreach ($projects as $p): ?>
<tr>
    <td><?= $p['id'] ?></td>
    <td><?= htmlspecialchars($p['username']) ?></td>
    <td><?= htmlspecialchars($p['title']) ?></td>
    <td><?= htmlspecialchars($p['category']) ?></td>
    <td><?= $p['approved'] ? 'Approved' : 'Pending' ?></td>
    <td>
        <?php if (!$p['approved']): ?>
            <a href="admin-action.php?action=approve&id=<?= $p['id'] ?>">Approve</a>
        <?php endif; ?>
        <a href="admin-action.php?action=delete&id=<?= $p['id'] ?>"
           onclick="return confirm('Delete project?')">Delete</a>
    </td>
</tr>
<?php endforeach; ?>

</table>

</body>
</html>
