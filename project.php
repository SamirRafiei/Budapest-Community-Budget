<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';

$pdo = db();
$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) { header('Location: index.php'); exit; }

$stmt = $pdo->prepare("
    SELECT p.*,
           u.username AS owner_name,
           (SELECT COUNT(*) FROM votes v WHERE v.project_id=p.id) AS vote_count
    FROM projects p
    JOIN users u ON u.id = p.owner_id
    WHERE p.id = ?
");
$stmt->execute([$id]);
$p = $stmt->fetch();
if (!$p) { header('Location: index.php'); exit; }

// Access control: if not approved -> only owner or admin
$u = current_user();
if ($p['status'] !== 'approved') {
    $isOwner = $u && (int)$u['id'] === (int)$p['owner_id'];
    if (!$isOwner && !is_admin()) {
        header('Location: index.php');
        exit;
    }
}

// Admin actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && is_admin() && $p['status'] === 'pending') {
    $action = $_POST['action'] ?? '';
    if ($action === 'approve') {
        $upd = $pdo->prepare("UPDATE projects SET status='approved', approved_at=? WHERE id=?");
        $upd->execute([now_iso(), $id]);
        flash_set('ok', 'Project approved.');
        header("Location: project.php?id=$id");
        exit;
    } elseif ($action === 'reject') {
        $upd = $pdo->prepare("UPDATE projects SET status='rejected' WHERE id=?");
        $upd->execute([$id]);
        flash_set('ok', 'Project rejected.');
        header("Location: project.php?id=$id");
        exit;
    }
}

render_header('Project');
?>
<?php if ($msg = flash_get('ok')): ?>
  <div class="alert"><?= h($msg) ?></div>
<?php endif; ?>

<div class="card">
  <h1><?= h($p['title']) ?></h1>
  <div class="row">
    <div>
      <div class="item__meta">
        <strong>Status:</strong> <?= h($p['status']) ?><br>
        <strong>Category:</strong> <?= h($p['category']) ?><br>
        <strong>Postal code:</strong> <?= h($p['postal_code']) ?><br>
        <strong>Owner:</strong> <?= h($p['owner_name']) ?><br>
        <strong>Submitted:</strong> <?= h($p['submitted_at']) ?><br>
        <strong>Published:</strong> <?= h($p['approved_at'] ?? '-') ?><br>
        <strong>Votes:</strong> <?= (int)$p['vote_count'] ?>
      </div>
    </div>
    <div>
      <?php if ($p['image_url']): ?>
        <img src="<?= h($p['image_url']) ?>" alt="Project image" style="width:100%; border-radius:14px; border:1px solid var(--line)">
      <?php else: ?>
        <div class="card" style="margin:0; padding:14px;">
          <strong>No image</strong>
          <div class="item__meta">Image URL is optional.</div>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <hr>
  <h2>Description</h2>
  <p><?= nl2br(h($p['description'])) ?></p>

  <?php if (is_admin() && $p['status'] === 'pending'): ?>
    <hr>
    <h2>Admin actions</h2>
    <form method="post" class="row" style="align-items:center">
      <button class="btn" name="action" value="approve" type="submit">Approve</button>
      <button class="btn btn--ghost" name="action" value="reject" type="submit">Reject</button>
    </form>
  <?php endif; ?>
</div>

<?php render_footer(); ?>
