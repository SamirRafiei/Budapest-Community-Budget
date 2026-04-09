<?php
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/guard.php';
require_once __DIR__ . '/includes/utils.php';

require_login();

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    header('Location: projects-own.php');
    exit;
}

/* fetch project */
$stmt = db()->prepare("
    SELECT *
    FROM projects
    WHERE id = :id
");
$stmt->execute([':id' => $id]);
$project = $stmt->fetch();

if (!$project) {
    header('Location: projects-own.php');
    exit;
}

/* only owner + rework status */
if (
    $project['owner_id'] != current_user_id() ||
    $project['status'] !== 'rework'
) {
    header('Location: projects-own.php');
    exit;
}

/* fetch rework comments */
$stmt = db()->prepare("
    SELECT rc.comment, rc.created_at, u.username
    FROM rework_comments rc
    JOIN users u ON u.id = rc.admin_id
    WHERE rc.project_id = :pid
    ORDER BY rc.created_at ASC
");
$stmt->execute([':pid' => $id]);
$comments = $stmt->fetchAll();
?>

<h1>Edit Project (Rework)</h1>

<?php if ($comments): ?>
    <h2>Admin Feedback</h2>

    <?php foreach ($comments as $c): ?>
        <div class="card admin-comment">
            <p><?= nl2br(h($c['comment'])) ?></p>
            <small>
                By <?= h($c['username']) ?> at <?= h($c['created_at']) ?>
            </small>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

<form method="post" action="project-update.php">
    <input type="hidden" name="id" value="<?= (int)$project['id'] ?>">

    <label>Title</label>
    <input
        name="title"
        value="<?= h($project['title']) ?>"
        minlength="10"
        required
    >

    <label>Description</label>
    <textarea
        name="description"
        minlength="150"
        required
    ><?= h($project['description']) ?></textarea>

    <label>Category</label>
    <select name="category" required>
        <?php
        $config = require __DIR__ . '/includes/config.php';
        foreach ($config['categories'] as $cat):
        ?>
            <option
                value="<?= h($cat) ?>"
                <?= $project['category'] === $cat ? 'selected' : '' ?>
            >
                <?= h($cat) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <label>Postal Code</label>
    <input
        name="postal_code"
        value="<?= h($project['postal_code']) ?>"
        required
    >

    <label>Image URL (optional)</label>
    <input
        name="image_url"
        value="<?= h($project['image_url']) ?>"
    >

    <button type="submit">Resubmit for Approval</button>
</form>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
